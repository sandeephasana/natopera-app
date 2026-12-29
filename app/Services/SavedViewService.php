<?php

namespace App\Services;

use App\Models\AuditModel;

/**
 * SavedViewService — E013.4 §1.
 *
 * A saved view is a NAMED FILTER SET, nothing more. It stores the same filter
 * keys the module's own list screen already accepts on the querystring, so:
 *   - no filtering logic is duplicated (the module keeps owning its filters);
 *   - a saved view can never drift from what the module actually does;
 *   - applying one is just a redirect to the module's list URL + querystring.
 *
 * Views are personal (tenant + user + module). At most one default per
 * (user, module) — enforced here, not by the schema, because "clear the other
 * defaults" is a rule rather than a constraint.
 */
class SavedViewService
{
    /**
     * Modules that can own a view => [label, list route, allowed filter keys].
     *
     * The key whitelist is what stops a saved view from smuggling arbitrary
     * query params into a module (e.g. ids_only, or another tenant's id).
     *
     * Each key MUST be the GET parameter that module's index() actually reads —
     * applying a view is just a link to `route?key=value`, so a key the module
     * does not read is a filter that silently does nothing. They are not
     * consistent across modules (students take `q`, events take `search`), so
     * these mirror the controllers rather than a house style.
     */
    public const MODULES = [
        'students' => [
            'label'   => 'Students',
            'route'   => 'admin/students',
            'filters' => ['status', 'q'],
        ],
        'attendance' => [
            'label'   => 'Attendance',
            'route'   => 'admin/school-attendance',
            'filters' => ['date'],
        ],
        'payments' => [
            'label'   => 'Payments',
            'route'   => 'admin/invoices',
            'filters' => ['status', 'invoice_type', 'search', 'date_from', 'date_to'],
        ],
        'products' => [
            'label'   => 'Products',
            'route'   => 'admin/products',
            'filters' => ['kind', 'category', 'status', 'q'],
        ],
        'events' => [
            'label'   => 'Events',
            'route'   => 'admin/school-events',
            'filters' => ['status', 'type', 'search'],
        ],
        'tasks' => [
            'label'   => 'Task Center',
            'route'   => 'admin/task-center',
            'filters' => ['priority', 'type', 'teacher_id', 'class_id', 'semester_id', 'student_id'],
        ],
    ];

    private const MAX_PER_MODULE = 30;

    private \CodeIgniter\Database\BaseConnection $db;
    private int $tenantId;
    private int $userId;

    public function __construct(int $tenantId, int $userId)
    {
        $this->db       = \Config\Database::connect();
        $this->tenantId = $tenantId;
        $this->userId   = $userId;
    }

    public static function isValidModule(string $m): bool
    {
        return array_key_exists($m, self::MODULES);
    }

    /** Keep only the filter keys this module actually understands. */
    public function sanitiseFilters(string $module, array $filters): array
    {
        $allowed = self::MODULES[$module]['filters'] ?? [];
        $out = [];
        foreach ($allowed as $k) {
            if (isset($filters[$k]) && $filters[$k] !== '' && $filters[$k] !== null) {
                $out[$k] = is_scalar($filters[$k]) ? (string) $filters[$k] : '';
            }
        }
        return array_filter($out, static fn ($v) => $v !== '');
    }

    /**
     * @return array{ok:bool, id:?int, error:?string}
     */
    public function save(string $module, string $name, array $filters): array
    {
        if (!self::isValidModule($module)) {
            return ['ok' => false, 'id' => null, 'error' => 'Unknown module.'];
        }
        $name = trim($name);
        if ($name === '') {
            return ['ok' => false, 'id' => null, 'error' => 'Give the view a name.'];
        }
        if (mb_strlen($name) > 120) {
            $name = mb_substr($name, 0, 120);
        }

        $clean = $this->sanitiseFilters($module, $filters);
        if ($clean === []) {
            return ['ok' => false, 'id' => null, 'error' => 'Set at least one filter before saving a view.'];
        }
        if ($this->countFor($module) >= self::MAX_PER_MODULE) {
            return ['ok' => false, 'id' => null, 'error' => 'You already have ' . self::MAX_PER_MODULE . ' saved views for this module.'];
        }
        if ($this->nameTaken($module, $name)) {
            return ['ok' => false, 'id' => null, 'error' => 'You already have a view called “' . $name . '”.'];
        }

        $this->db->table('nato_saved_views')->insert([
            'tenant_id'  => $this->tenantId,
            'user_id'    => $this->userId,
            'module'     => $module,
            'name'       => $name,
            'filters'    => json_encode($clean),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insertID();

        AuditModel::record('saved_view_created', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => 'saved_view',
            'entity_id'   => $id,
            'description' => 'Saved "' . $name . '" view on ' . (self::MODULES[$module]['label']),
        ]);
        return ['ok' => true, 'id' => $id, 'error' => null];
    }

    public function rename(int $id, string $name): array
    {
        $v = $this->find($id);
        if (!$v) return ['ok' => false, 'error' => 'View not found.'];

        $name = trim($name);
        if ($name === '') return ['ok' => false, 'error' => 'Give the view a name.'];
        if ($this->nameTaken($v['module'], $name, $id)) {
            return ['ok' => false, 'error' => 'You already have a view called “' . $name . '”.'];
        }

        $this->db->table('nato_saved_views')->where('id', $id)
            ->update(['name' => mb_substr($name, 0, 120), 'updated_at' => date('Y-m-d H:i:s')]);

        AuditModel::record('saved_view_renamed', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => 'saved_view',
            'entity_id'   => $id,
            'description' => 'Renamed view "' . $v['name'] . '" → "' . $name . '"',
        ]);
        return ['ok' => true, 'error' => null];
    }

    public function delete(int $id): array
    {
        $v = $this->find($id);
        if (!$v) return ['ok' => false, 'error' => 'View not found.'];

        $this->db->table('nato_saved_views')->where('id', $id)->delete();

        AuditModel::record('saved_view_deleted', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => 'saved_view',
            'entity_id'   => $id,
            'description' => 'Deleted view "' . $v['name'] . '"',
        ]);
        return ['ok' => true, 'error' => null];
    }

    /** Toggle pin. */
    public function pin(int $id): array
    {
        $v = $this->find($id);
        if (!$v) return ['ok' => false, 'error' => 'View not found.', 'pinned' => false];

        $now = ((int) $v['is_pinned']) === 1 ? 0 : 1;
        $this->db->table('nato_saved_views')->where('id', $id)
            ->update(['is_pinned' => $now, 'updated_at' => date('Y-m-d H:i:s')]);
        return ['ok' => true, 'error' => null, 'pinned' => (bool) $now];
    }

    /** Set (or clear) the default view for this user + module. At most one. */
    public function setDefault(int $id): array
    {
        $v = $this->find($id);
        if (!$v) return ['ok' => false, 'error' => 'View not found.', 'default' => false];

        $makeDefault = ((int) $v['is_default']) !== 1;

        // Clear any other default for this (user, module) first — one rule, one place.
        $this->db->table('nato_saved_views')
            ->where('tenant_id', $this->tenantId)->where('user_id', $this->userId)
            ->where('module', $v['module'])
            ->update(['is_default' => 0]);

        if ($makeDefault) {
            $this->db->table('nato_saved_views')->where('id', $id)->update(['is_default' => 1]);
        }
        return ['ok' => true, 'error' => null, 'default' => $makeDefault];
    }

    /** Record a use — powers "most used" ordering and last_used_at. */
    public function touch(int $id): void
    {
        $this->db->query(
            "UPDATE nato_saved_views SET use_count = use_count + 1, last_used_at = ?
             WHERE id = ? AND tenant_id = ? AND user_id = ?",
            [date('Y-m-d H:i:s'), $id, $this->tenantId, $this->userId]
        );
    }

    /** One row, scoped to this tenant AND this user (views are personal). */
    public function find(int $id): ?array
    {
        $r = $this->db->table('nato_saved_views')
            ->where('id', $id)
            ->where('tenant_id', $this->tenantId)
            ->where('user_id', $this->userId)
            ->get()->getRowArray();
        if (!$r) return null;
        $r['filters'] = json_decode((string) $r['filters'], true) ?: [];
        return $r;
    }

    /** @return array<int, array<string,mixed>> */
    public function forModule(string $module): array
    {
        if (!self::isValidModule($module)) return [];

        $rows = $this->db->table('nato_saved_views')
            ->where('tenant_id', $this->tenantId)
            ->where('user_id', $this->userId)
            ->where('module', $module)
            ->orderBy('is_pinned', 'DESC')
            ->orderBy('use_count', 'DESC')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['filters'] = json_decode((string) $r['filters'], true) ?: [];
            $r['url']     = $this->urlFor($module, $r['filters']);
        }
        return $rows;
    }

    /** The module's own list URL + the saved querystring. */
    public function urlFor(string $module, array $filters): string
    {
        $route = self::MODULES[$module]['route'] ?? '';
        $qs    = http_build_query($filters);
        return base_url($route . ($qs !== '' ? '?' . $qs : ''));
    }

    /** The user's default view for a module, if any. */
    public function defaultFor(string $module): ?array
    {
        $r = $this->db->table('nato_saved_views')
            ->where('tenant_id', $this->tenantId)->where('user_id', $this->userId)
            ->where('module', $module)->where('is_default', 1)
            ->get()->getRowArray();
        if (!$r) return null;
        $r['filters'] = json_decode((string) $r['filters'], true) ?: [];
        $r['url']     = $this->urlFor($module, $r['filters']);
        return $r;
    }

    private function countFor(string $module): int
    {
        return $this->db->table('nato_saved_views')
            ->where('tenant_id', $this->tenantId)->where('user_id', $this->userId)
            ->where('module', $module)->countAllResults();
    }

    private function nameTaken(string $module, string $name, ?int $exceptId = null): bool
    {
        $b = $this->db->table('nato_saved_views')
            ->where('tenant_id', $this->tenantId)->where('user_id', $this->userId)
            ->where('module', $module)->where('name', $name);
        if ($exceptId) $b->where('id !=', $exceptId);
        return $b->countAllResults() > 0;
    }
}
