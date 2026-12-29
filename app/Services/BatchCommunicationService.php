<?php

namespace App\Services;

use App\Libraries\CommunicationService;
use App\Libraries\PlanLimitService;
use App\Models\AuditModel;

/**
 * BatchCommunicationService — E013.4 §2.
 *
 * This class contains NO messaging logic. It does exactly two things:
 *   1. RESOLVE a scope (class / semester / event / product / all teachers / an
 *      explicit selection) into a concrete recipient list;
 *   2. hand that list to CommunicationService::sendBroadcast(), which already
 *      writes nato_broadcast_messages, audits, and dispatches through Notifier.
 *
 * Everything that actually delivers a message stays in CommunicationService and
 * Notifier, so batch sends behave identically to a broadcast typed by hand — the
 * epic's "do not create new messaging logic" in the strictest sense.
 *
 * Where a recipient scope already had a resolver, it is reused:
 *   class / semester → CommunicationService::resolveGroupParticipants()
 * The scopes it did not cover (event performers, product holders, an explicit
 * teacher subset) are resolved here and expressed through the SAME broadcast
 * target_type contract.
 *
 * "Filtered results" and "saved views" are deliberately NOT scopes of their own.
 * Both are just a set of filters, so BatchComm::resolveParams runs the module's
 * OWN query (AdminStudentModel::idsForTenant — the same one the roster and its
 * Select-all use) and passes the result in as selected_students. Re-resolving a
 * module's filters in here would duplicate logic that list already owns, and
 * would drift from what the admin can actually see on screen.
 *
 * Parents: nato_notifications has no parent_account_id — parents read their
 * child's feed (see CommunicationService's own parent branch and the E011.1
 * parent-auth architecture). "Selected parents" therefore notifies the child's
 * feed with a parent link and BCCs the parent's email; it does not invent a
 * parent notification channel.
 */
class BatchCommunicationService
{
    /** Hard cap per send — mirrors the bulk framework's 500-record limit. */
    public const MAX_RECIPIENTS = 500;

    /**
     * scope => [label, needs a scope id?, roles allowed].
     * These map onto nato_broadcast_messages.target_type values.
     */
    public const SCOPES = [
        'selected_students' => ['Selected students',  false, ['school_admin', 'affiliate_admin', 'staff', 'teacher']],
        'selected_parents'  => ['Parents of selected', false, ['school_admin', 'affiliate_admin', 'staff', 'teacher']],
        'selected_teachers' => ['Selected teachers',  false, ['school_admin', 'affiliate_admin']],
        'class'             => ['Entire class',        true,  ['school_admin', 'affiliate_admin', 'staff', 'teacher']],
        'semester'          => ['Entire semester',     true,  ['school_admin', 'affiliate_admin', 'staff']],
        'event'             => ['Event participants',  true,  ['school_admin', 'affiliate_admin', 'staff']],
        'product'           => ['Product assignees',   true,  ['school_admin', 'affiliate_admin', 'staff']],
        'teachers'          => ['All teachers',        false, ['school_admin', 'affiliate_admin']],
    ];

    /** Scopes that require a module feature to be enabled. */
    private const FEATURE = ['event' => 'events', 'product' => 'products'];

    private \CodeIgniter\Database\BaseConnection $db;
    private int    $tenantId;
    private int    $userId;
    private string $role;
    private PlanLimitService $plans;

    public function __construct(int $tenantId, int $userId, string $role)
    {
        $this->db       = \Config\Database::connect();
        $this->tenantId = $tenantId;
        $this->userId   = $userId;
        $this->role     = $role;
        $this->plans    = new PlanLimitService();
    }

    public function can(string $scope): bool
    {
        if (!isset(self::SCOPES[$scope])) return false;
        if (!in_array($this->role, self::SCOPES[$scope][2], true)) return false;
        // Batch communication itself rides the Communication Center's flag.
        if (!$this->plans->featureEnabled($this->tenantId, 'communication')) return false;

        $flag = self::FEATURE[$scope] ?? null;
        return $flag === null || $this->plans->featureEnabled($this->tenantId, $flag);
    }

    /** Scopes this user may actually use — drives the UI. */
    public function availableScopes(): array
    {
        $out = [];
        foreach (self::SCOPES as $k => [$label, $needsId, $roles]) {
            if ($this->can($k)) $out[$k] = ['label' => $label, 'needs_id' => $needsId];
        }
        return $out;
    }

    /**
     * Resolve a scope to recipient ids WITHOUT sending — powers the "this will
     * reach N people" preview, using the same code path as the real send.
     *
     * @return array{ok:bool, student_ids:int[], user_ids:int[], count:int, error:?string}
     */
    public function resolve(string $scope, array $params = []): array
    {
        if (!$this->can($scope)) {
            return $this->none('That recipient group is not available to you.');
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($params['ids'] ?? [])))));

        switch ($scope) {
            case 'selected_students':
            case 'selected_parents':
                if (!$ids) return $this->none('No students selected.');
                return $this->ok($this->scopeStudents($ids), []);

            case 'selected_teachers':
                if (!$ids) return $this->none('No teachers selected.');
                return $this->ok([], $this->scopeTeachers($ids));

            case 'class':
                $classId = (int) ($params['scope_id'] ?? 0);
                if (!$classId || !$this->owns('nato_classes', $classId)) {
                    return $this->none('Pick a class from your organization.');
                }
                // Reuse the Communication Center's own class resolver.
                $parts = (new CommunicationService())->resolveGroupParticipants($this->tenantId, 'class', $classId);
                return $this->ok(
                    $this->pluck($parts, 'student'),
                    // Only notify the class's teacher when explicitly asked.
                    !empty($params['include_teacher']) ? $this->pluck($parts, 'user') : []
                );

            case 'semester':
                $semId = (int) ($params['scope_id'] ?? 0);
                if (!$semId || !$this->owns('nato_semesters', $semId)) {
                    return $this->none('Pick a semester from your organization.');
                }
                $parts = (new CommunicationService())->resolveGroupParticipants($this->tenantId, 'semester', $semId);
                return $this->ok($this->pluck($parts, 'student'), []);

            case 'event':
                $eventId = (int) ($params['scope_id'] ?? 0);
                if (!$eventId || !$this->owns('nato_events', $eventId)) {
                    return $this->none('Pick an event from your organization.');
                }
                $rows = $this->db->query(
                    "SELECT DISTINCT p.student_id FROM nato_event_performers p
                     JOIN nato_students s ON s.id = p.student_id
                     WHERE p.event_id = ? AND p.status <> 'cancelled'
                       AND s.tenant_id = ? AND s.archived_at IS NULL",
                    [$eventId, $this->tenantId]
                )->getResultArray();
                return $this->ok(array_map('intval', array_column($rows, 'student_id')), []);

            case 'product':
                $productId = (int) ($params['scope_id'] ?? 0);
                if (!$productId || !$this->owns('nato_products', $productId)) {
                    return $this->none('Pick a product from your catalogue.');
                }
                $rows = $this->db->query(
                    "SELECT DISTINCT a.student_id FROM nato_product_assignments a
                     JOIN nato_students s ON s.id = a.student_id
                     WHERE a.product_id = ? AND a.tenant_id = ?
                       AND a.status IN ('active','overdue','purchased')
                       AND s.archived_at IS NULL",
                    [$productId, $this->tenantId]
                )->getResultArray();
                return $this->ok(array_map('intval', array_column($rows, 'student_id')), []);

            case 'teachers':
                $rows = $this->db->table('nato_users')->select('id')
                    ->where('tenant_id', $this->tenantId)
                    ->whereIn('role', ['teacher', 'asst_teacher'])
                    ->where('status', 'active')
                    ->where('archived_at IS NULL', null, false)
                    ->get()->getResultArray();
                return $this->ok([], array_map('intval', array_column($rows, 'id')));
        }
        return $this->none('Unknown recipient group.');
    }

    /**
     * Send. Delegates to CommunicationService::sendBroadcast — which records the
     * broadcast, audits it, and dispatches via Notifier.
     *
     * @return array{ok:bool, sent:int, error:?string, message:string}
     */
    public function send(string $scope, string $title, string $body, array $params = []): array
    {
        $title = trim($title);
        $body  = trim($body);
        if ($title === '' || $body === '') {
            return ['ok' => false, 'sent' => 0, 'error' => 'Title and message are required.', 'message' => 'Title and message are required.'];
        }

        $r = $this->resolve($scope, $params);
        if (!$r['ok']) {
            return ['ok' => false, 'sent' => 0, 'error' => $r['error'], 'message' => $r['error']];
        }
        if ($r['count'] === 0) {
            return ['ok' => false, 'sent' => 0, 'error' => 'That group has no one in it right now.', 'message' => 'That group has no one in it right now.'];
        }
        if ($r['count'] > self::MAX_RECIPIENTS) {
            $msg = 'That would reach ' . $r['count'] . ' people (limit ' . self::MAX_RECIPIENTS . '). Narrow the selection.';
            return ['ok' => false, 'sent' => 0, 'error' => $msg, 'message' => $msg];
        }

        // Hand the resolved ids to the existing broadcast path. target_ids carries
        // the concrete recipients, so the dispatcher never re-resolves.
        $broadcastId = (new CommunicationService())->sendBroadcast($this->tenantId, $this->userId, [
            'title'       => $title,
            'body'        => $body,
            'target_type' => $scope,
            'target_ids'  => $scope === 'selected_teachers' || $scope === 'teachers'
                                ? $r['user_ids'] : $r['student_ids'],
            // Resolved recipients, passed through so dispatch does no second lookup.
            '_resolved'   => $r,
        ]);

        AuditModel::record('batch_communication_sent', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => 'broadcast',
            'entity_id'   => $broadcastId,
            'description' => 'Batch message "' . mb_substr($title, 0, 60) . '" sent to ' . $r['count']
                           . ' recipient(s) via ' . (self::SCOPES[$scope][0] ?? $scope),
        ]);

        return [
            'ok'      => true,
            'sent'    => $r['count'],
            'error'   => null,
            'message' => 'Sent to ' . $r['count'] . ' recipient' . ($r['count'] === 1 ? '' : 's') . '.',
        ];
    }

    // ── helpers ─────────────────────────────────────────────────────────────

    /** @param array<int,array{id:mixed,type:string}> $parts */
    private function pluck(array $parts, string $type): array
    {
        return array_values(array_unique(array_map(
            static fn ($p) => (int) $p['id'],
            array_filter($parts, static fn ($p) => ($p['type'] ?? '') === $type)
        )));
    }

    /** Re-scope caller-supplied student ids to this tenant. */
    private function scopeStudents(array $ids): array
    {
        $rows = $this->db->table('nato_students')->select('id')
            ->whereIn('id', $ids)->where('tenant_id', $this->tenantId)
            ->where('archived_at IS NULL', null, false)
            ->get()->getResultArray();
        return array_map('intval', array_column($rows, 'id'));
    }

    private function scopeTeachers(array $ids): array
    {
        $rows = $this->db->table('nato_users')->select('id')
            ->whereIn('id', $ids)->where('tenant_id', $this->tenantId)
            ->whereIn('role', ['teacher', 'asst_teacher'])
            ->where('archived_at IS NULL', null, false)
            ->get()->getResultArray();
        return array_map('intval', array_column($rows, 'id'));
    }

    private function owns(string $table, int $id): bool
    {
        return $this->db->table($table)->where('id', $id)
            ->where('tenant_id', $this->tenantId)->countAllResults() > 0;
    }

    private function ok(array $studentIds, array $userIds): array
    {
        return [
            'ok' => true, 'student_ids' => $studentIds, 'user_ids' => $userIds,
            'count' => count($studentIds) + count($userIds), 'error' => null,
        ];
    }

    private function none(string $error): array
    {
        return ['ok' => false, 'student_ids' => [], 'user_ids' => [], 'count' => 0, 'error' => $error];
    }
}
