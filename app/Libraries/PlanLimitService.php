<?php

namespace App\Libraries;

/**
 * PlanLimitService — Phase 13 Step 41 SaaS Optimization
 *
 * Centralises plan-limit enforcement, subscription expiry checks and
 * per-tenant feature toggles. Backed by nato_tenants (plan_id, plan_expires_at),
 * nato_plans (max_students, features) and nato_tenant_features (overrides).
 */
class PlanLimitService
{
    private \CodeIgniter\Database\BaseConnection $db;

    /**
     * Per-request memo, keyed by tenant id.
     *
     * E013.1A §5: tenant()/features() are hot — usage() calls tenant() five times,
     * and a single Productivity Toolbar render asked featureEnabled() once per
     * flagged operation, each re-reading nato_tenants + nato_tenant_features.
     * The cache lives on the instance, so it cannot outlive the request; writers
     * inside this class invalidate it.
     *
     * @var array<int, array|null>
     */
    private array $tenantCache = [];
    /** @var array<int, array<string, mixed>> */
    private array $featureCache = [];

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function tenant(int $tenantId): ?array
    {
        if (array_key_exists($tenantId, $this->tenantCache)) {
            return $this->tenantCache[$tenantId];
        }
        $row = $this->db->table('nato_tenants t')
            ->select('t.*, p.name AS plan_name, p.audience AS plan_audience, p.max_students, p.max_teachers,
                      p.max_locations, p.max_classes, p.storage_mb, p.features AS plan_features, p.price_monthly')
            ->join('nato_plans p', 'p.id = t.plan_id', 'left')
            ->where('t.id', $tenantId)
            ->get()->getRowArray();

        return $this->tenantCache[$tenantId] = ($row ?: null);
    }

    // ── Student limit ─────────────────────────────────────────────────────

    public function checkStudentLimit(int $tenantId): array
    {
        return $this->checkLimit($tenantId, 'students');
    }

    /** Generic per-resource limit: students | teachers | locations | classes. */
    public function checkLimit(int $tenantId, string $resource): array
    {
        $t = $this->tenant($tenantId);
        $cols = [
            'students'  => 'max_students',
            'teachers'  => 'max_teachers',
            'locations' => 'max_locations',
            'classes'   => 'max_classes',
        ];
        $col     = $cols[$resource] ?? 'max_students';
        $max     = $t[$col] ?? null;
        $current = $this->countResource($tenantId, $resource);
        $unlimited = empty($max);

        return [
            'allowed'   => $unlimited || $current < (int) $max,
            'current'   => $current,
            'max'       => $unlimited ? null : (int) $max,
            'remaining' => $unlimited ? null : max(0, (int) $max - $current),
            'unlimited' => $unlimited,
            'pct'       => $unlimited ? 0 : min(100, (int) round($current / max(1, (int) $max) * 100)),
        ];
    }

    private function countResource(int $tenantId, string $resource): int
    {
        switch ($resource) {
            case 'teachers':
                return $this->db->table('nato_users')->where('tenant_id', $tenantId)
                    ->whereIn('role', ['teacher', 'asst_teacher'])->where('status', 'active')->countAllResults();
            case 'locations':
                return $this->db->table('nato_locations')->where('tenant_id', $tenantId)->countAllResults();
            case 'classes':
                return $this->db->table('nato_classes')->where('tenant_id', $tenantId)->where('status', 'active')->countAllResults();
            case 'students':
            default:
                return $this->db->table('nato_students')->where('tenant_id', $tenantId)->where('status', 'active')->countAllResults();
        }
    }

    /**
     * Can this tenant create a new record of $resource right now?
     * Blocks when the subscription is expired (read-only mode) OR the limit is hit.
     * @return array{allowed:bool, reason:?string, expired:bool}
     */
    public function canCreate(int $tenantId, string $resource): array
    {
        if ($this->isExpired($tenantId)) {
            return ['allowed' => false, 'expired' => true,
                'reason' => 'Your subscription has expired. You can view and edit existing data, but please renew your plan to add new records.'];
        }
        $lim = $this->checkLimit($tenantId, $resource);
        if (!$lim['allowed']) {
            $label = ucfirst($resource);
            return ['allowed' => false, 'expired' => false,
                'reason' => "You have reached your {$resource} limit ({$lim['current']}/{$lim['max']}). Please upgrade your subscription plan."];
        }
        return ['allowed' => true, 'expired' => false, 'reason' => null];
    }

    public function isExpired(int $tenantId): bool
    {
        return $this->subscriptionStatus($tenantId)['status'] === 'expired';
    }

    /** Best-effort tenant storage usage (MB) — from uploaded class materials. */
    public function storageUsageMb(int $tenantId): float
    {
        $bytes = (int) ($this->db->table('nato_work_files')->selectSum('file_size', 's')
            ->where('tenant_id', $tenantId)->get()->getRow()->s ?? 0);
        return round($bytes / 1048576, 1);
    }

    // ── Subscription expiry ───────────────────────────────────────────────

    public function subscriptionStatus(int $tenantId): array
    {
        $t       = $this->tenant($tenantId);
        $expires = $t['plan_expires_at'] ?? null;

        // Fall back to the latest subscription record if the tenant has no inline date
        if (empty($expires)) {
            $sub = $this->db->table('nato_subscriptions')
                ->where('tenant_id', $tenantId)
                ->orderBy('expires_at', 'DESC')->limit(1)
                ->get()->getRowArray();
            $expires = $sub['expires_at'] ?? null;
        }

        if (empty($expires)) {
            return ['status' => 'none', 'expires_at' => null, 'days_left' => null, 'label' => 'No expiry set'];
        }

        $now     = new \DateTime();
        $exp     = new \DateTime($expires);
        $daysLeft = (int) $now->diff($exp)->format('%r%a');

        if ($daysLeft < 0)  $status = 'expired';
        elseif ($daysLeft <= 14) $status = 'expiring';
        else                $status = 'active';

        return [
            'status'     => $status,
            'expires_at' => $expires,
            'days_left'  => $daysLeft,
            'label'      => $status === 'expired' ? 'Expired ' . abs($daysLeft) . ' day(s) ago'
                          : ($status === 'expiring' ? 'Expires in ' . $daysLeft . ' day(s)'
                          : 'Active — ' . $daysLeft . ' days left'),
        ];
    }

    // ── Feature toggles ───────────────────────────────────────────────────

    /** Merged feature map: plan defaults overridden by per-tenant settings. */
    public function features(int $tenantId): array
    {
        if (isset($this->featureCache[$tenantId])) {
            return $this->featureCache[$tenantId];
        }
        $t    = $this->tenant($tenantId);
        $plan = $this->decode($t['plan_features'] ?? null);

        $row = $this->db->table('nato_tenant_features')->where('tenant_id', $tenantId)->get()->getRowArray();
        $tenantOverrides = $this->decode($row['features'] ?? null);

        return $this->featureCache[$tenantId] = array_merge($plan, $tenantOverrides);
    }

    /**
     * Canonical "is this feature on?" rule for a merged feature map.
     *
     * A key that neither the plan nor the tenant overrides mentions is NOT yet
     * governed by a plan, so it stays available — several FEATURE_KEYS (added in
     * E012) have no plan default, and treating "absent" as off would switch off
     * live modules for every tenant. Only an explicit `false` disables.
     *
     * This is the single source of truth: featureEnabled(), the super-admin
     * Feature Flags screen and the tenant Plan & Usage screen all defer to it.
     */
    public static function isOn(array $features, string $key): bool
    {
        return !array_key_exists($key, $features) || (bool) $features[$key];
    }

    public function featureEnabled(int $tenantId, string $key): bool
    {
        return self::isOn($this->features($tenantId), $key);
    }

    /**
     * Does the tenant's PLAN allow this feature, ignoring tenant overrides?
     * Used to stop a tenant self-granting a feature their plan denies.
     */
    public function planAllows(int $tenantId, string $key): bool
    {
        $t = $this->tenant($tenantId);
        return self::isOn($this->decode($t['plan_features'] ?? null), $key);
    }

    public function setFeature(int $tenantId, string $key, bool $on): void
    {
        // Writing invalidates the memo — a later read in the same request (e.g. the
        // Feature Flags screen re-rendering after a toggle) must see the new value.
        unset($this->featureCache[$tenantId], $this->tenantCache[$tenantId]);

        $row = $this->db->table('nato_tenant_features')->where('tenant_id', $tenantId)->get()->getRowArray();
        $features = $this->decode($row['features'] ?? null);
        $features[$key] = $on;

        if ($row) {
            $this->db->table('nato_tenant_features')->where('tenant_id', $tenantId)
                ->update(['features' => json_encode($features), 'updated_at' => date('Y-m-d H:i:s')]);
        } else {
            $this->db->table('nato_tenant_features')->insert([
                'tenant_id' => $tenantId, 'features' => json_encode($features), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    private function decode($json): array
    {
        if (empty($json)) return [];
        $a = json_decode($json, true);
        return is_array($a) ? $a : [];
    }

    // ── Aggregate usage for the Plan Usage page ───────────────────────────

    public function usage(int $tenantId): array
    {
        $t          = $this->tenant($tenantId);
        $storageMax = $t['storage_mb'] ?? null;
        $storageCur = $this->storageUsageMb($tenantId);

        return [
            'plan_name'    => $t['plan_name'] ?? 'No plan',
            'audience'     => $t['plan_audience'] ?? ($t['type'] ?? 'school'),
            'students'     => $this->checkLimit($tenantId, 'students'),
            'teachers'     => $this->checkLimit($tenantId, 'teachers'),
            'locations'    => $this->checkLimit($tenantId, 'locations'),
            'classes'      => $this->checkLimit($tenantId, 'classes'),
            'storage'      => [
                'current'   => $storageCur,
                'max'       => $storageMax ? (int) $storageMax : null,
                'unlimited' => empty($storageMax),
                'pct'       => empty($storageMax) ? 0 : min(100, (int) round($storageCur / max(1, (int) $storageMax) * 100)),
                'label'     => $storageCur . ' MB' . ($storageMax ? ' / ' . $this->fmtMb((int) $storageMax) : ''),
            ],
            'features'     => $this->features($tenantId),
            'subscription' => $this->subscriptionStatus($tenantId),
        ];
    }

    private function fmtMb(int $mb): string
    {
        return $mb >= 1024 ? round($mb / 1024, $mb % 1024 ? 1 : 0) . ' GB' : $mb . ' MB';
    }

    /** Default feature keys surfaced on the toggle UI (E012 expanded). */
    public const FEATURE_KEYS = [
        // Core modules
        'events'           => 'Events & Rangapravesam',
        'rental'           => 'Studio Rental Module',
        'online_payments'  => 'Online Payment Gateways',
        'announcements'    => 'Announcements',
        'reports'          => 'Reports & Analytics',
        'affiliates'       => 'Affiliate Management',
        // E012 additions
        'parent_portal'    => 'Parent Portal',
        'communication'    => 'Communication Center',
        'products'         => 'Products & Inventory',
        'performance'      => 'Student Performance Reviews',
        'bi_center'        => 'Business Intelligence Center',
        'global_search'    => 'Global Command Center (Search)',
        'qr_attendance'    => 'QR Code Attendance',
        'certificates'     => 'Certificates',
    ];

    /** Group labels for the feature flags UI. */
    public const FEATURE_GROUPS = [
        'Core'          => ['events', 'announcements', 'affiliates'],
        'Finance'       => ['online_payments', 'rental'],
        'Operations'    => ['products', 'qr_attendance', 'certificates'],
        'Portals'       => ['parent_portal', 'communication'],
        'Intelligence'  => ['reports', 'performance', 'bi_center', 'global_search'],
    ];
}
