<?php

namespace App\Services;

use App\Libraries\Notifier;
use App\Models\AuditModel;
use App\Models\NatoAttendanceModel;
use App\Models\StudentAchievementModel;
use App\Models\StudentGoalModel;

/**
 * BulkOperationService — E013 §1 centralized Bulk Operations framework.
 *
 * One entry point (run()) for every "do this to N records" action. Each handler
 * DELEGATES to the module that already owns the logic — Notifier, ArchiveService,
 * ProductAssignmentModel, StudentGoalModel, StudentAchievementModel,
 * NatoAttendanceModel — so no business rule is reimplemented here. This class
 * only owns what is genuinely cross-cutting: tenant scoping, per-row error
 * isolation, the run record and the audit entry.
 *
 * Guarantees:
 *   - Tenant isolation: ids are re-scoped to the caller's tenant before any
 *     write, so a forged id from another tenant is silently dropped.
 *   - One bad row never aborts the batch; failures are collected per row.
 *   - Every run is written to nato_bulk_operations AND nato_audit_logs (§11).
 */
class BulkOperationService
{
    /**
     * operation => [label, entity, permitted roles].
     * Roles are the NATOPERA session roles; super_admin is excluded because bulk
     * operations are tenant-scoped and super_admin has no tenant of its own.
     */
    public const OPERATIONS = [
        'student_update'     => ['Bulk Student Update',       'student', ['school_admin', 'affiliate_admin', 'staff']],
        'teacher_update'     => ['Bulk Teacher Update',       'teacher', ['school_admin', 'affiliate_admin']],
        'parent_update'      => ['Bulk Parent Update',        'parent',  ['school_admin', 'affiliate_admin']],
        'attendance_update'  => ['Bulk Attendance Update',    'student', ['school_admin', 'affiliate_admin', 'staff', 'teacher']],
        'product_assign'     => ['Bulk Product Assignment',   'student', ['school_admin', 'affiliate_admin', 'staff']],
        'event_assign'       => ['Bulk Event Assignment',     'student', ['school_admin', 'affiliate_admin', 'staff']],
        'notify'             => ['Bulk Notification',         'student', ['school_admin', 'affiliate_admin', 'staff', 'teacher']],
        'payment_reminder'   => ['Bulk Payment Reminder',     'student', ['school_admin', 'affiliate_admin', 'staff']],
        'goal_assign'        => ['Bulk Goal Assignment',      'student', ['school_admin', 'affiliate_admin', 'staff', 'teacher']],
        'achievement_assign' => ['Bulk Achievement Assignment','student', ['school_admin', 'affiliate_admin', 'staff', 'teacher']],
        'archive'            => ['Bulk Archive',              'mixed',   ['school_admin', 'affiliate_admin']],
        'restore'            => ['Bulk Restore',              'mixed',   ['school_admin', 'affiliate_admin']],
    ];

    /** Feature flag required per operation (null = always available). */
    private const FEATURE = [
        'product_assign'     => 'products',
        'event_assign'       => 'events',
        'goal_assign'        => 'performance',
        'achievement_assign' => 'performance',
    ];

    private const MAX_BATCH = 500;

    private \CodeIgniter\Database\BaseConnection $db;
    private int    $tenantId;
    private string $role;
    /**
     * One instance for the whole service — can() is called once per operation
     * when the toolbar builds its menu, and a fresh PlanLimitService each time
     * would re-read the tenant + its flags on every call (E013.1A §5).
     */
    private \App\Libraries\PlanLimitService $plans;
    private ?string $actorName = null;

    /**
     * $actorName lets a caller with no session say who is acting — E013.5's
     * scheduler runs these same operations from cron, where session() is empty
     * and the run would otherwise be recorded against a blank actor.
     */
    public function __construct(int $tenantId, string $role, ?string $actorName = null)
    {
        $this->actorName = $actorName;
        $this->db       = \Config\Database::connect();
        $this->tenantId = $tenantId;
        $this->role     = $role;
        $this->plans    = new \App\Libraries\PlanLimitService();
    }

    /**
     * Operations this user may run against a given entity — the single source the
     * Productivity Toolbar builds its menu from, so the UI can never offer an
     * action that run() would refuse.
     *
     * `mixed` operations (archive/restore) apply to every entity.
     *
     * @return array<int, array{key:string,label:string}>
     */
    public function availableForEntity(string $entity): array
    {
        $out = [];
        foreach (self::OPERATIONS as $key => [$label, $opEntity, $roles]) {
            if ($opEntity !== 'mixed' && $opEntity !== $entity) {
                continue;
            }
            if (!$this->can($key)) {
                continue;
            }
            $out[] = ['key' => $key, 'label' => $label];
        }
        return $out;
    }

    public function can(string $operation): bool
    {
        if (!isset(self::OPERATIONS[$operation])) {
            return false;
        }
        if (!in_array($this->role, self::OPERATIONS[$operation][2], true)) {
            return false;
        }
        $flag = self::FEATURE[$operation] ?? null;
        if ($flag !== null && !$this->plans->featureEnabled($this->tenantId, $flag)) {
            return false;
        }
        return true;
    }

    /**
     * Run a bulk operation.
     *
     * @param string $operation One of OPERATIONS.
     * @param int[]  $ids       Target ids (re-scoped to the tenant internally).
     * @param array  $params    Operation-specific payload.
     * @return array{ok:bool, success:int, failed:int, errors:array<string>, message:string}
     */
    public function run(string $operation, array $ids, array $params = []): array
    {
        $started = microtime(true);

        if (!isset(self::OPERATIONS[$operation])) {
            return $this->fail('Unknown operation.');
        }
        if (!$this->can($operation)) {
            AuditModel::record('bulk_operation_denied', [
                'tenant_id'   => $this->tenantId,
                'description' => 'Blocked bulk "' . self::OPERATIONS[$operation][0] . '" attempted by ' . $this->role,
            ]);
            return $this->fail('You do not have access to this operation.');
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return $this->fail('Nothing selected.');
        }
        if (count($ids) > self::MAX_BATCH) {
            return $this->fail('Too many records selected (max ' . self::MAX_BATCH . ' per run).');
        }

        $entity = $params['entity_type'] ?? self::OPERATIONS[$operation][1];

        // Tenant isolation happens once, here — every handler receives ids that
        // are already proven to belong to this tenant.
        $ids = $this->scopeToTenant($operation, $entity, $ids);
        if ($ids === []) {
            return $this->fail('None of the selected records belong to your organization.');
        }

        $errors  = [];
        $success = 0;
        try {
            [$success, $errors] = $this->dispatch($operation, $entity, $ids, $params);
        } catch (\Throwable $e) {
            log_message('error', '[BulkOps] ' . $operation . ' failed: ' . $e->getMessage());
            $errors[] = 'Unexpected error: ' . $e->getMessage();
        }

        $failed = count($ids) - $success;
        $this->record($operation, $entity, count($ids), $success, $failed, $params, $errors, $started);

        return [
            'ok'      => $success > 0,
            'success' => $success,
            'failed'  => max(0, $failed),
            'errors'  => array_slice($errors, 0, 20),
            'message' => $success . ' of ' . count($ids) . ' record(s) processed'
                . ($failed > 0 ? ', ' . $failed . ' failed.' : '.'),
        ];
    }

    // ── Dispatch — each arm delegates to the owning module ───────────────────

    /** @return array{0:int,1:array<string>} [successCount, errors] */
    private function dispatch(string $op, string $entity, array $ids, array $params): array
    {
        return match ($op) {
            'student_update'     => $this->fieldUpdate('nato_students', $ids, $params, ['status']),
            'teacher_update'     => $this->fieldUpdate('nato_users', $ids, $params, ['status']),
            'parent_update'      => $this->fieldUpdate('nato_parent_accounts', $ids, $params, ['status']),
            'attendance_update'  => $this->attendance($ids, $params),
            'product_assign'     => $this->productAssign($ids, $params),
            'event_assign'       => $this->eventAssign($ids, $params),
            'notify'             => $this->notify($ids, $params),
            'payment_reminder'   => $this->paymentReminder($ids),
            'goal_assign'        => $this->goalAssign($ids, $params),
            'achievement_assign' => $this->achievementAssign($ids, $params),
            'archive'            => $this->archiveOp($entity, $ids, 'archive', $params),
            'restore'            => $this->archiveOp($entity, $ids, 'restore', $params),
            default              => [0, ['Unsupported operation.']],
        };
    }

    /** Whitelisted column update — never lets a caller reach role/tenant/password. */
    private function fieldUpdate(string $table, array $ids, array $params, array $allowed): array
    {
        $set = [];
        foreach ($allowed as $col) {
            if (isset($params[$col]) && $params[$col] !== '') {
                $set[$col] = $params[$col];
            }
        }
        if ($set === []) {
            return [0, ['No changes supplied.']];
        }
        $set['updated_at'] = date('Y-m-d H:i:s');
        $this->db->table($table)->whereIn('id', $ids)->where('tenant_id', $this->tenantId)->update($set);
        $n = $this->db->affectedRows();

        // Keep the Command Center in step with the new status.
        $searchType = $table === 'nato_students' ? 'student' : ($table === 'nato_users' ? 'teacher' : null);
        if ($searchType) {
            foreach ($ids as $id) { SearchIndexService::index($searchType, $id); }
        }
        return [max($n, 0), []];
    }

    /** Reuses NatoAttendanceModel::upsert (the same writer the roster screen uses). */
    private function attendance(array $ids, array $params): array
    {
        $classId = (int) ($params['class_id'] ?? 0);
        $date    = (string) ($params['date'] ?? '');
        $status  = (string) ($params['attendance_status'] ?? '');
        if (!$classId || !$date || !in_array($status, ['present', 'absent', 'late', 'excused'], true)) {
            return [0, ['Class, date and status are required.']];
        }
        if (NatoAttendanceModel::validDate($date) === null) {   // V5.9.102
            return [0, ['Invalid date — use YYYY-MM-DD.']];
        }
        if (!$this->ownsRow('nato_classes', $classId)) {
            return [0, ['That class does not belong to your organization.']];
        }
        // V5.9.102 (B4) — a blank note means "leave each student's existing note
        // alone" (upsert(null) keeps it); only a typed note replaces it.
        $note = trim((string) ($params['note'] ?? ''));
        $note = $note === '' ? null : $note;
        $m = new NatoAttendanceModel();
        $ok = 0; $errors = [];
        foreach ($ids as $sid) {
            try {
                $res = $m->upsert($this->tenantId, $sid, $classId, null, $date, $status, $note);
                // Count only records actually saved: a student not actively enrolled
                // in the class is skipped by the model and reported, not counted.
                if ($res['saved'] > 0) { $ok++; }
                else { $errors[] = 'Student #' . $sid . ': not enrolled in this class — skipped.'; }
            }
            catch (\Throwable $e) { $errors[] = 'Student #' . $sid . ': ' . $e->getMessage(); }
        }
        return [$ok, $errors];
    }

    /**
     * Reuses ProductIssueService — the same rule Admin\Classes uses, so a rental
     * still books its deposit and a purchase still raises its invoice.
     */
    private function productAssign(array $ids, array $params): array
    {
        $productId = (int) ($params['product_id'] ?? 0);
        if (!$productId || !$this->ownsRow('nato_products', $productId)) {
            return [0, ['Select a product from your catalogue.']];
        }
        $product = (new \App\Models\ProductModel())->getDetail($productId, $this->tenantId);
        if (!$product || !$product['status']) {
            return [0, ['That product is not available.']];
        }

        $issuer = new ProductIssueService();
        $kind   = $issuer->resolveKind($product, $params['issue_as'] ?? null);
        $ok = 0; $errors = [];

        foreach ($ids as $sid) {
            try {
                $issuer->issue($this->tenantId, $product, $sid, $kind, [
                    'quantity'             => max(1, (int) ($params['quantity'] ?? 1)),
                    'expected_return_date' => $params['expected_return_date'] ?? null,
                    'notes'                => $params['note'] ?? 'Bulk assignment',
                ]);
                $ok++;
            } catch (\Throwable $e) { $errors[] = 'Student #' . $sid . ': ' . $e->getMessage(); }
        }
        return [$ok, $errors];
    }

    private function eventAssign(array $ids, array $params): array
    {
        $eventId = (int) ($params['event_id'] ?? 0);
        if (!$eventId || !$this->ownsRow('nato_events', $eventId)) {
            return [0, ['Select an event from your organization.']];
        }
        $event    = $this->db->table('nato_events')->where('id', $eventId)->get()->getRowArray();
        $notifier = new Notifier();
        $ok = 0; $errors = [];

        foreach ($ids as $sid) {
            try {
                $exists = $this->db->table('nato_event_performers')
                    ->where('event_id', $eventId)->where('student_id', $sid)->countAllResults() > 0;
                if ($exists) { $errors[] = 'Student #' . $sid . ': already assigned.'; continue; }

                $this->db->table('nato_event_performers')->insert([
                    'event_id' => $eventId, 'student_id' => $sid,
                    'status' => 'confirmed', 'created_at' => date('Y-m-d H:i:s'),
                ]);
                $notifier->notifyStudent($this->tenantId, $sid, [
                    'type'  => 'event', 'icon' => 'ri-star-smile-line',
                    'title' => 'Assigned to: ' . $event['name'],
                    'body'  => 'You have been assigned to participate in ' . $event['name'] . '.',
                    'link'  => 'student/calendar',
                ]);
                $ok++;
            } catch (\Throwable $e) { $errors[] = 'Student #' . $sid . ': ' . $e->getMessage(); }
        }
        return [$ok, $errors];
    }

    /** Reuses Notifier — the same path the rest of the app notifies through. */
    private function notify(array $ids, array $params): array
    {
        $title = trim((string) ($params['title'] ?? ''));
        $body  = trim((string) ($params['body'] ?? ''));
        if ($title === '' || $body === '') {
            return [0, ['Title and message are required.']];
        }
        $notifier = new Notifier();
        $ok = 0; $errors = [];
        foreach ($ids as $sid) {
            try {
                $notifier->notifyStudent($this->tenantId, $sid, [
                    'type' => 'general', 'icon' => 'ri-notification-3-line',
                    'title' => $title, 'body' => $body, 'link' => 'student/dashboard',
                ]);
                $ok++;
            } catch (\Throwable $e) { $errors[] = 'Student #' . $sid . ': ' . $e->getMessage(); }
        }
        return [$ok, $errors];
    }

    /** Mirrors Admin\Reminders::send, scoped to the selected students. */
    private function paymentReminder(array $ids): array
    {
        $rows = $this->db->table('nato_orders o')
            ->select("o.student_id, SUM(o.due_amount) AS due, COUNT(*) AS invoices,
                      CONCAT(s.first_name,' ',s.last_name) AS student_name, s.parent_email")
            ->join('nato_students s', 's.id = o.student_id', 'inner')
            ->where('o.tenant_id', $this->tenantId)
            ->whereIn('o.student_id', $ids)
            ->whereIn('o.status', ['pending', 'overdue', 'partial'])
            ->groupBy('o.student_id')
            ->having('due > 0')
            ->get()->getResultArray();

        if (!$rows) { return [0, ['None of the selected students have an outstanding balance.']]; }

        $school   = $this->tenantName();
        $notifier = new Notifier();
        $ok = 0; $errors = [];
        foreach ($rows as $r) {
            try {
                $due = number_format((float) $r['due'], 2);
                $inv = (int) $r['invoices'];
                $notifier->notifyStudent($this->tenantId, (int) $r['student_id'], [
                    'type'  => 'reminder', 'icon' => 'ri-mail-send-line',
                    'title' => 'Payment reminder — ' . $school,
                    'body'  => 'You have an outstanding balance of $' . $due . ' across ' . $inv
                             . ' invoice' . ($inv === 1 ? '' : 's') . '. Please complete your payment.',
                    'link'  => 'student/fees',
                ], null, array_filter([$r['parent_email'] ?? null]));
                $ok++;
            } catch (\Throwable $e) { $errors[] = ($r['student_name'] ?? '#' . $r['student_id']) . ': ' . $e->getMessage(); }
        }
        // Students with no balance are not failures — narrow the denominator.
        return [$ok, $errors];
    }

    private function goalAssign(array $ids, array $params): array
    {
        $title = trim((string) ($params['title'] ?? ''));
        if ($title === '') { return [0, ['Goal title is required.']]; }
        $m = new StudentGoalModel();
        $ok = 0; $errors = [];
        foreach ($ids as $sid) {
            try {
                $m->add([
                    'tenant_id'   => $this->tenantId,
                    'student_id'  => $sid,
                    'title'       => $title,
                    'description' => $params['description'] ?? null,
                    // `?? ''` first: an optional key that is simply absent must not
                    // raise a warning (CI4 turns those into ErrorException, which the
                    // per-row catch would silently report as a failed row).
                    'target_date' => ($params['target_date'] ?? '') ?: null,
                    'status'      => 'active',
                    'set_by'      => (int) session()->get('user_id'),
                    'set_by_name' => session()->get('user_name'),
                ]);
                $ok++;
            } catch (\Throwable $e) { $errors[] = 'Student #' . $sid . ': ' . $e->getMessage(); }
        }
        return [$ok, $errors];
    }

    private function achievementAssign(array $ids, array $params): array
    {
        $title = trim((string) ($params['title'] ?? ''));
        if ($title === '') { return [0, ['Achievement title is required.']]; }
        $m = new StudentAchievementModel();
        $ok = 0; $errors = [];
        foreach ($ids as $sid) {
            try {
                $achievementId = $m->award([
                    'tenant_id'       => $this->tenantId,
                    'student_id'      => $sid,
                    'title'           => $title,
                    'description'     => $params['description'] ?? null,
                    'badge_icon'      => ($params['badge_icon'] ?? '') ?: 'ri-trophy-line',
                    'awarded_date'    => ($params['awarded_date'] ?? '') ?: date('Y-m-d'),
                    'awarded_by'      => (int) session()->get('user_id'),
                    'awarded_by_name' => session()->get('user_name'),
                ]);
                // V1.2.000 — achievement burst for the student + parents.
                (new \App\Services\CelebrationService())->achievementAwarded(
                    $this->tenantId, (int) $sid, $achievementId, $title, ($params['badge_icon'] ?? '') ?: 'ri-trophy-line', null,
                    trim((string) session()->get('user_name')) ?: null
                );
                $ok++;
            } catch (\Throwable $e) { $errors[] = 'Student #' . $sid . ': ' . $e->getMessage(); }
        }
        return [$ok, $errors];
    }

    /** Bulk archive/restore — delegates each record to ArchiveService (§3). */
    private function archiveOp(string $entity, array $ids, string $action, array $params): array
    {
        if (!ArchiveService::isValidType($entity)) {
            return [0, ['Unknown entity type.']];
        }
        $svc = new ArchiveService();
        $ok = 0; $errors = [];
        foreach ($ids as $id) {
            $r = $action === 'archive'
                ? $svc->archive($entity, $id, $this->tenantId, $params['reason'] ?? null)
                : $svc->restore($entity, $id, $this->tenantId, $params['reason'] ?? null);
            $r['ok'] ? $ok++ : $errors[] = $r['error'];
        }
        return [$ok, $errors];
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /** Drop any id that is not this tenant's. */
    private function scopeToTenant(string $op, string $entity, array $ids): array
    {
        $table = match ($op) {
            'teacher_update' => 'nato_users',
            'parent_update'  => 'nato_parent_accounts',
            'archive', 'restore' => ArchiveService::ENTITIES[$entity]['table'] ?? null,
            default => 'nato_students',
        };
        if ($table === null) { return []; }

        $rows = $this->db->table($table)->select('id')
            ->whereIn('id', $ids)->where('tenant_id', $this->tenantId)
            ->get()->getResultArray();
        return array_map('intval', array_column($rows, 'id'));
    }

    /**
     * The tenant's own name, session or not. session('tenant_name') is only a
     * cache of this; under cron there is no session at all, and a reminder that
     * says "your school" instead of the school's name goes to real recipients.
     */
    private function tenantName(): string
    {
        static $cache = [];
        if (!isset($cache[$this->tenantId])) {
            $row = $this->db->table('nato_tenants')->select('name')
                ->where('id', $this->tenantId)->get()->getRowArray();
            $cache[$this->tenantId] = trim((string) ($row['name'] ?? '')) ?: 'your school';
        }
        return $cache[$this->tenantId];
    }

    private function ownsRow(string $table, int $id): bool
    {
        return $this->db->table($table)->where('id', $id)->where('tenant_id', $this->tenantId)->countAllResults() > 0;
    }

    /** Run record — audit trail (§11) and the Productivity Dashboard feed (§9). */
    private function record(string $op, string $entity, int $target, int $success, int $failed, array $params, array $errors, float $started): void
    {
        // Never persist message bodies verbatim beyond a preview, and never secrets.
        $safe = array_intersect_key($params, array_flip([
            'entity_type', 'status', 'class_id', 'date', 'attendance_status',
            'product_id', 'event_id', 'title', 'target_date', 'awarded_date', 'reason',
        ]));

        $status = $failed === 0 ? 'completed' : ($success === 0 ? 'failed' : 'partial');
        $this->db->table('nato_bulk_operations')->insert([
            'tenant_id'     => $this->tenantId,
            'operation'     => $op,
            'entity_type'   => $entity,
            'target_count'  => $target,
            'success_count' => $success,
            'fail_count'    => max(0, $failed),
            'status'        => $status,
            'params'        => json_encode($safe),
            'errors'        => $errors ? json_encode(array_slice($errors, 0, 50)) : null,
            'actor_id'      => (int) session()->get('user_id') ?: null,
            'actor_name'    => $this->actorName ?? (session()->get('user_name') ?: null),
            'duration_ms'   => (int) round((microtime(true) - $started) * 1000),
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        AuditModel::record('bulk_operation', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => $entity,
            'description' => (self::OPERATIONS[$op][0] ?? $op) . ': ' . $success . '/' . $target
                . ' succeeded' . ($failed > 0 ? ', ' . $failed . ' failed' : '') . ' (by ' . $this->role . ')',
        ]);
    }

    private function fail(string $msg): array
    {
        return ['ok' => false, 'success' => 0, 'failed' => 0, 'errors' => [$msg], 'message' => $msg];
    }

    /** Recent runs — used by the Archive Center and (later) the Productivity Dashboard. */
    public function recentRuns(int $limit = 20): array
    {
        return $this->db->table('nato_bulk_operations')
            ->where('tenant_id', $this->tenantId)
            ->orderBy('created_at', 'DESC')->limit($limit)
            ->get()->getResultArray();
    }

    /**
     * Filterable run history — E013.1 §5.
     *
     * @param array{operation?:string,status?:string,from?:string,to?:string} $filters
     */
    public function history(array $filters = [], int $limit = 200): array
    {
        $b = $this->db->table('nato_bulk_operations')
            ->where('tenant_id', $this->tenantId);

        if (!empty($filters['operation']) && isset(self::OPERATIONS[$filters['operation']])) {
            $b->where('operation', $filters['operation']);
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['completed', 'partial', 'failed'], true)) {
            $b->where('status', $filters['status']);
        }
        if (!empty($filters['from'])) {
            $b->where('created_at >=', $filters['from'] . ' 00:00:00');
        }
        if (!empty($filters['to'])) {
            $b->where('created_at <=', $filters['to'] . ' 23:59:59');
        }

        return $b->orderBy('created_at', 'DESC')->limit($limit)->get()->getResultArray();
    }

    /** Headline counters for the history page — one grouped query, not four. */
    public function historyStats(): array
    {
        $row = $this->db->table('nato_bulk_operations')
            ->select("COUNT(*) AS runs,
                      COALESCE(SUM(success_count),0) AS succeeded,
                      COALESCE(SUM(fail_count),0)    AS failed,
                      COALESCE(SUM(CASE WHEN status<>'completed' THEN 1 ELSE 0 END),0) AS problem_runs")
            ->where('tenant_id', $this->tenantId)
            ->get()->getRowArray();

        return [
            'runs'         => (int) ($row['runs'] ?? 0),
            'succeeded'    => (int) ($row['succeeded'] ?? 0),
            'failed'       => (int) ($row['failed'] ?? 0),
            'problem_runs' => (int) ($row['problem_runs'] ?? 0),
        ];
    }
}
