<?php

namespace App\Services;

use App\Models\AuditModel;
use App\Models\SemesterModel;

/**
 * ArchiveService — E013 §3 Archive Center.
 *
 * One place that knows how to archive and restore every archivable entity.
 * Records are NEVER deleted: archiving stamps `archived_at`, restoring clears
 * it, and every transition is appended to nato_archive_history.
 *
 * Two mechanisms, because two already existed and are not worth breaking:
 *   MODE_TIMESTAMP — students/teachers/parents/classes/products/events, via the
 *                    archived_at column added in migration 47. Additive: the
 *                    row's real status (active/suspended/…) is preserved, so a
 *                    restore puts it back exactly as it was.
 *   MODE_STATUS    — semesters, which already archive via status='archived'
 *                    (SemesterModel::archive). Driven through that same path.
 *
 * Tenants are deliberately NOT handled here — Admin\Schools + TenantModel own
 * that workflow (E012.1) and it carries extra consequences (subscription
 * cancellation, session revocation) that must not be duplicated.
 *
 * Archived rows are pulled from the Command Center index via SearchIndexService
 * and re-indexed on restore.
 */
class ArchiveService
{
    public const MODE_TIMESTAMP = 'timestamp';
    public const MODE_STATUS    = 'status';

    /**
     * Every archivable entity. `search` is the SearchIndexService entity type
     * (null when the entity is not indexed).
     */
    public const ENTITIES = [
        'student' => [
            'label' => 'Students',  'table' => 'nato_students', 'mode' => self::MODE_TIMESTAMP,
            'name'  => "CONCAT(t.first_name,' ',t.last_name)", 'search' => 'student', 'icon' => 'ri-user-line',
            'where' => null,
        ],
        'teacher' => [
            'label' => 'Teachers',  'table' => 'nato_users', 'mode' => self::MODE_TIMESTAMP,
            'name'  => "CONCAT(t.first_name,' ',t.last_name)", 'search' => 'teacher', 'icon' => 'ri-user-star-line',
            // Only teaching staff — never let an admin archive themselves out of the system here.
            'where' => "t.role IN ('teacher','asst_teacher')",
        ],
        'parent' => [
            'label' => 'Parents',   'table' => 'nato_parent_accounts', 'mode' => self::MODE_TIMESTAMP,
            'name'  => 't.name',    'search' => 'parent', 'icon' => 'ri-parent-line',
            'where' => null,
        ],
        'class' => [
            'label' => 'Classes',   'table' => 'nato_classes', 'mode' => self::MODE_TIMESTAMP,
            'name'  => 't.name',    'search' => 'class', 'icon' => 'ri-book-open-line',
            'where' => null,
        ],
        'semester' => [
            'label' => 'Semesters', 'table' => 'nato_semesters', 'mode' => self::MODE_STATUS,
            'name'  => 't.name',    'search' => 'semester', 'icon' => 'ri-calendar-2-line',
            'where' => null,
        ],
        'product' => [
            'label' => 'Products',  'table' => 'nato_products', 'mode' => self::MODE_TIMESTAMP,
            'name'  => 't.name',    'search' => 'product', 'icon' => 'ri-box-3-line',
            'where' => null,
        ],
        'event' => [
            'label' => 'Events',    'table' => 'nato_events', 'mode' => self::MODE_TIMESTAMP,
            'name'  => 't.name',    'search' => 'event', 'icon' => 'ri-mic-2-line',
            'where' => null,
        ],
    ];

    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public static function isValidType(string $type): bool
    {
        return array_key_exists($type, self::ENTITIES);
    }

    /**
     * Archive one record.
     *
     * @return array{ok:bool, error:?string}
     */
    public function archive(string $type, int $id, int $tenantId, ?string $reason = null): array
    {
        return $this->transition($type, $id, $tenantId, 'archive', $reason);
    }

    /** Restore one record to exactly the state it had before archiving. */
    public function restore(string $type, int $id, int $tenantId, ?string $reason = null): array
    {
        return $this->transition($type, $id, $tenantId, 'restore', $reason);
    }

    private function transition(string $type, int $id, int $tenantId, string $action, ?string $reason): array
    {
        if (!self::isValidType($type)) {
            return ['ok' => false, 'error' => 'Unknown entity type.'];
        }
        $cfg = self::ENTITIES[$type];

        // Tenant isolation: the row must belong to the caller's tenant.
        $row = $this->find($type, $id, $tenantId);
        if (!$row) {
            return ['ok' => false, 'error' => ucfirst($type) . ' not found.'];
        }

        $isArchived = $this->rowIsArchived($cfg, $row);
        if ($action === 'archive' && $isArchived) {
            return ['ok' => false, 'error' => $row['entity_label'] . ' is already archived.'];
        }
        if ($action === 'restore' && !$isArchived) {
            return ['ok' => false, 'error' => $row['entity_label'] . ' is not archived.'];
        }

        $userId = (int) session()->get('user_id');
        if ($cfg['mode'] === self::MODE_STATUS) {
            // Reuse the module's own archive path rather than writing status here.
            if ($type === 'semester') {
                $sm = new SemesterModel();
                $action === 'archive' ? $sm->archive($id) : $sm->update($id, ['status' => 'inactive']);
            }
        } else {
            $this->db->table($cfg['table'])->where('id', $id)->update(
                $action === 'archive'
                    ? ['archived_at' => date('Y-m-d H:i:s'), 'archived_by' => $userId ?: null]
                    : ['archived_at' => null, 'archived_by' => null]
            );
        }

        // Keep the Command Center honest: archived records must not be findable.
        if (!empty($cfg['search'])) {
            $action === 'archive'
                ? SearchIndexService::remove($cfg['search'], $id)
                : SearchIndexService::index($cfg['search'], $id);
        }

        $this->history($tenantId, $type, $id, $row['entity_label'], $action, $reason);

        AuditModel::record('entity_' . $action . 'd', [
            'tenant_id'   => $tenantId,
            'entity_type' => $type,
            'entity_id'   => $id,
            'description' => ucfirst($action) . 'd ' . $type . ' "' . $row['entity_label'] . '"'
                . ($reason ? ' — ' . $reason : ''),
        ]);

        return ['ok' => true, 'error' => null, 'label' => $row['entity_label']];
    }

    /** Fetch one row scoped to the tenant, with a display label. */
    private function find(string $type, int $id, int $tenantId): ?array
    {
        $cfg = self::ENTITIES[$type];
        $b   = $this->db->table($cfg['table'] . ' t')
            ->select('t.*, ' . $cfg['name'] . ' AS entity_label')
            ->where('t.id', $id)
            ->where('t.tenant_id', $tenantId);
        if ($cfg['where']) {
            $b->where($cfg['where'], null, false);
        }
        return $b->get()->getRowArray() ?: null;
    }

    private function rowIsArchived(array $cfg, array $row): bool
    {
        return $cfg['mode'] === self::MODE_STATUS
            ? (($row['status'] ?? '') === 'archived')
            : !empty($row['archived_at']);
    }

    /** Append-only archive history. */
    private function history(int $tenantId, string $type, int $id, ?string $label, string $action, ?string $reason): void
    {
        $this->db->table('nato_archive_history')->insert([
            'tenant_id'    => $tenantId,
            'entity_type'  => $type,
            'entity_id'    => $id,
            'entity_label' => $label ? mb_substr($label, 0, 255) : null,
            'action'       => $action,
            'reason'       => $reason ? mb_substr($reason, 0, 500) : null,
            'actor_id'     => (int) session()->get('user_id') ?: null,
            'actor_name'   => session()->get('user_name') ?: null,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Archived records of one type for a tenant.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listArchived(string $type, int $tenantId, string $search = '', int $limit = 200): array
    {
        if (!self::isValidType($type)) {
            return [];
        }
        $cfg = self::ENTITIES[$type];

        $b = $this->db->table($cfg['table'] . ' t')
            ->select('t.id, ' . $cfg['name'] . ' AS entity_label, t.status'
                . ($cfg['mode'] === self::MODE_TIMESTAMP ? ', t.archived_at, t.archived_by' : ', NULL AS archived_at, NULL AS archived_by'))
            ->where('t.tenant_id', $tenantId);

        $cfg['mode'] === self::MODE_STATUS
            ? $b->where('t.status', 'archived')
            : $b->where('t.archived_at IS NOT NULL', null, false);

        if ($cfg['where']) {
            $b->where($cfg['where'], null, false);
        }
        if ($search !== '') {
            $b->where('(' . $cfg['name'] . " LIKE " . $this->db->escape('%' . $search . '%') . ')', null, false);
        }

        $rows = $b->orderBy($cfg['mode'] === self::MODE_TIMESTAMP ? 't.archived_at' : 't.id', 'DESC')
                  ->limit($limit)->get()->getResultArray();

        // Who archived it — one extra query for the whole page, not per row (no N+1).
        $ids = array_values(array_filter(array_column($rows, 'archived_by')));
        $names = [];
        if ($ids) {
            foreach ($this->db->table('nato_users')->select("id, CONCAT(first_name,' ',last_name) AS n")
                        ->whereIn('id', $ids)->get()->getResultArray() as $u) {
                $names[(int) $u['id']] = $u['n'];
            }
        }
        foreach ($rows as &$r) {
            $r['archived_by_name'] = $names[(int) ($r['archived_by'] ?? 0)] ?? null;
        }
        return $rows;
    }

    /** Archived counts per entity type — one grouped query per type, cheap. */
    public function counts(int $tenantId): array
    {
        $out = [];
        foreach (self::ENTITIES as $type => $cfg) {
            $b = $this->db->table($cfg['table'] . ' t')->where('t.tenant_id', $tenantId);
            $cfg['mode'] === self::MODE_STATUS
                ? $b->where('t.status', 'archived')
                : $b->where('t.archived_at IS NOT NULL', null, false);
            if ($cfg['where']) {
                $b->where($cfg['where'], null, false);
            }
            $out[$type] = (int) $b->countAllResults();
        }
        return $out;
    }

    /** Archive/restore history for a tenant, newest first. */
    public function historyFor(int $tenantId, ?string $type = null, int $limit = 100): array
    {
        $b = $this->db->table('nato_archive_history')
            ->where('tenant_id', $tenantId);
        if ($type !== null && self::isValidType($type)) {
            $b->where('entity_type', $type);
        }
        return $b->orderBy('created_at', 'DESC')->limit($limit)->get()->getResultArray();
    }
}
