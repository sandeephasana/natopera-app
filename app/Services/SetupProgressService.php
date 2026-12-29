<?php

namespace App\Services;

use App\Models\AuditModel;

/**
 * School setup progress (V1.1-008, wizard upgrade V1.4.001).
 *
 * Computes onboarding completion DYNAMICALLY from live data on every request —
 * no percentage or status is ever stored, so the wizard can never drift from
 * reality. Each step links into the module page that already exists; this
 * service creates nothing and owns no CRUD.
 *
 * V1.4.001 adds, without touching the schema, the intelligence the wizard needs:
 *   • per-step WEIGHT (weighted progress, not a row count),
 *   • a dependency graph (what unlocks what) → smart locking + reasons,
 *   • the "next recommended step",
 *   • Enrollment and Attendance as first-class tracked steps,
 *   • sidebar resource usage + recent activity.
 *
 * The only persisted state remains onboarding bookkeeping (first-login,
 * dismissal, last-seen completion set) as underscore-prefixed keys in the
 * existing nato_tenant_features JSON. No new table is introduced.
 */
class SetupProgressService
{
    public const NOT_STARTED = 'not_started';
    public const IN_PROGRESS = 'in_progress';
    public const COMPLETED   = 'completed';

    // Internal bookkeeping keys inside nato_tenant_features.features
    private const K_FIRST_LOGIN = '_setup_first_login_at';
    private const K_DISMISSED   = '_setup_dismissed_at';
    private const K_COMPLETED   = '_setup_completed_at';
    private const K_SEEN_ITEMS  = '_setup_seen_completed';

    /** Phase number → display label. */
    private const PHASES = [
        1 => 'School Foundation',
        2 => 'Enrollment',
        3 => 'Attendance',
        4 => 'Finance',
        5 => 'Communication',
        6 => 'Products',
        7 => 'Events',
        8 => 'Reports',
    ];

    /**
     * Single source of truth for step metadata. Order here IS the wizard order.
     *   weight — contribution to the weighted % (sums to 103 across scored steps;
     *            the % is normalised, so it always reaches 100 when all are done)
     *   deps   — prerequisite step keys; if any is incomplete the step is LOCKED
     *   action — the quick-action "create" route for this step
     *   time   — rough minutes to complete (drives "time remaining")
     */
    private const STEPS = [
        'school_profile' => [
            'phase' => 1, 'weight' => 15, 'deps' => [], 'time' => 5,
            'action' => 'admin/school-settings',
            'why'   => "Your school's name, contact details, timezone and logo appear on invoices, the family portal and every email you send.",
            'after' => 'Unlocks Locations.',
        ],
        'locations' => [
            'phase' => 1, 'weight' => 10, 'deps' => ['school_profile'], 'time' => 3,
            'action' => 'admin/locations',
            'why'   => "Classes have to be held somewhere. At least one active location is required before you can build your academic calendar.",
            'after' => 'Unlocks Semesters & Classes.',
        ],
        'semesters' => [
            'phase' => 1, 'weight' => 10, 'deps' => ['locations'], 'time' => 3,
            'action' => 'admin/semesters',
            'why'   => "Semesters are the terms your classes run in. You can't create a class without a semester to place it in.",
            'after' => 'Unlocks Classes.',
        ],
        'classes' => [
            'phase' => 1, 'weight' => 15, 'deps' => ['semesters'], 'time' => 5,
            'action' => 'admin/classes/create',
            'why'   => "A class ties a location, semester, teacher, schedule and capacity together — the core unit students enrol into.",
            'after' => 'Unlocks Teachers, Students & Enrollment.',
        ],
        'teachers' => [
            'phase' => 1, 'weight' => 10, 'deps' => ['classes'], 'time' => 4,
            'action' => 'admin/teachers/create',
            'why'   => "Teachers run your classes, mark attendance and write progress notes. Create them and assign them to classes.",
            'after' => 'Teachers can be assigned to classes and take attendance.',
        ],
        'students' => [
            'phase' => 1, 'weight' => 15, 'deps' => ['classes'], 'time' => 5,
            'action' => 'admin/students/create',
            'why'   => "Students are the dancers at your school. Add them so you can enrol them into classes and bill their families.",
            'after' => 'Unlocks Enrollment & Payment collection.',
        ],
        'enrollment' => [
            'phase' => 2, 'weight' => 10, 'deps' => ['students'], 'time' => 4,
            'action' => 'admin/enrollments/create',
            'why'   => "Enrolment places a student into a class for a semester — it drives attendance registers and invoices.",
            'after' => 'Unlocks Attendance.',
        ],
        'attendance' => [
            'phase' => 3, 'weight' => 5, 'deps' => ['enrollment'], 'time' => 3,
            'action' => 'admin/school-attendance',
            'why'   => "Once students are enrolled you can take daily attendance. Parents and students see it in their portals.",
            'after' => 'Feeds reports and parent visibility.',
        ],
        'payment' => [
            'phase' => 4, 'weight' => 5, 'deps' => ['students'], 'time' => 5,
            'action' => 'admin/school-settings',
            'why'   => "Set how families pay you — an online gateway or manual details (bank, UPI, Zelle, QR). Required before fees can be collected.",
            'after' => 'Activates Invoicing & Fee Collection.',
        ],
        'communication' => [
            'phase' => 5, 'weight' => 3, 'deps' => [], 'time' => 3,
            'action' => 'admin/communication-settings',
            'why'   => "Fine-tune how staff, students and parents message each other. Optional — sensible platform defaults work out of the box.",
            'after' => 'Tailors your messaging rules.',
        ],
        'products' => [
            'phase' => 6, 'weight' => 3, 'deps' => [], 'time' => 4,
            'action' => 'admin/products',
            'why'   => "Track costumes, items and rentals you sell or lend to families, with inventory and per-student issuance.",
            'after' => 'Enables the store & rental lifecycle.',
        ],
        'events' => [
            'phase' => 7, 'weight' => 2, 'deps' => [], 'time' => 3,
            'action' => 'admin/school-events/create',
            'why'   => "Publish recitals, programs, Rangapravesham and competitions so families can follow along.",
            'after' => 'Families see your event calendar.',
        ],
        'reports' => [
            'phase' => 8, 'weight' => 2, 'deps' => [], 'time' => 1,
            'action' => 'admin/reports-advanced',
            'why'   => "Explore attendance, fees and performance analytics once your data starts flowing.",
            'after' => 'Insights across your whole school.',
        ],
    ];

    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    // ── Checklist ────────────────────────────────────────────────────────

    /**
     * Full, decorated step list for a tenant (wizard order).
     *
     * Each row carries the live status/detail PLUS the static metadata from
     * self::STEPS (phase, weight, deps, action, why, after) so both the wizard
     * and the legacy banner read from one place.
     *
     * @return array<int,array<string,mixed>>
     */
    public function items(int $tenantId): array
    {
        $tenant = $this->tenant($tenantId);

        $base = [
            'school_profile' => $this->schoolProfile($tenant),
            'locations'      => $this->countItem('locations', 'Locations', 'Where your classes are held',
                'ri-map-pin-line', 'admin/locations',
                $this->count('nato_locations', $tenantId, ['status' => 1]), 'active location', true),
            'semesters'      => $this->countItem('semesters', 'Semesters', 'Terms your classes belong to',
                'ri-calendar-2-line', 'admin/semesters',
                $this->count('nato_semesters', $tenantId), 'semester', true),
            'classes'        => $this->countItem('classes', 'Classes', 'Your class schedule',
                'ri-presentation-line', 'admin/classes',
                $this->count('nato_classes', $tenantId), 'class', true),
            'teachers'       => $this->teachers($tenantId),
            'students'       => $this->students($tenantId),
            'enrollment'     => $this->enrollment($tenantId),
            'attendance'     => $this->attendance($tenantId),
            'payment'        => $this->paymentConfig($tenantId, $tenant),
            'communication'  => $this->communicationConfig($tenantId),
            'products'       => $this->countItem('products', 'Products', 'Costumes, items & rentals you offer',
                'ri-shopping-bag-3-line', 'admin/products',
                $this->count('nato_products', $tenantId), 'product', false),
            'events'         => $this->countItem('events', 'Events', 'Recitals, programs & performances',
                'ri-calendar-event-line', 'admin/school-events',
                $this->count('nato_events', $tenantId), 'event', false),
            'reports'        => [
                'key' => 'reports', 'label' => 'Reports', 'desc' => 'Attendance, fees & performance reporting',
                'icon' => 'ri-bar-chart-box-line', 'route' => 'admin/reports-advanced',
                // A destination, not a configuration step — no completion signal
                // to infer, so it stays informational (excluded from scoring).
                'status' => self::NOT_STARTED, 'detail' => 'Optional', 'mandatory' => false,
                'informational' => true,
            ],
        ];

        $out = [];
        foreach (self::STEPS as $key => $meta) {
            $item                = $base[$key];
            $item['phase']       = $meta['phase'];
            $item['phaseLabel']  = self::PHASES[$meta['phase']];
            $item['weight']      = $meta['weight'];
            $item['deps']        = $meta['deps'];
            $item['time']        = $meta['time'];
            $item['action']      = $meta['action'];
            $item['why']         = $meta['why'];
            $item['after']       = $meta['after'];
            $out[] = $item;
        }

        return $out;
    }

    /**
     * Legacy count-based summary — kept intact for the dashboard banner and the
     * progress-audit path. The wizard uses wizard() below.
     *
     * @return array{items:array, done:int, total:int, percent:int,
     *   mandatoryDone:int, mandatoryTotal:int, complete:bool}
     */
    public function summary(int $tenantId): array
    {
        $items  = $this->items($tenantId);
        $scored = array_values(array_filter($items, static fn ($i) => empty($i['informational'])));

        $done      = count(array_filter($scored, static fn ($i) => $i['status'] === self::COMPLETED));
        $total     = count($scored);
        $mandatory = array_values(array_filter($scored, static fn ($i) => $i['mandatory']));
        $mDone     = count(array_filter($mandatory, static fn ($i) => $i['status'] === self::COMPLETED));

        $percent = $total > 0 ? (int) round($done / $total * 100) : 0;

        return [
            'items'          => $items,
            'done'           => $done,
            'total'          => $total,
            'percent'        => $percent,
            'mandatoryDone'  => $mDone,
            'mandatoryTotal' => count($mandatory),
            'complete'       => $mDone === count($mandatory),
        ];
    }

    /**
     * The wizard model: weighted progress, dependency locking, next step,
     * phase grouping and time remaining — everything the wizard view renders.
     *
     * @return array<string,mixed>
     */
    public function wizard(int $tenantId): array
    {
        $items    = $this->items($tenantId);
        $byKey    = [];
        $doneKeys = [];
        foreach ($items as $it) {
            $byKey[$it['key']] = $it;
            if ($it['status'] === self::COMPLETED) {
                $doneKeys[$it['key']] = true;
            }
        }

        // Resolve locking + human-readable reason from the dependency graph.
        // A step that is already completed is never locked — the data exists, so
        // a prerequisite going unsatisfied (e.g. a location later deactivated)
        // must not contradict work already done.
        foreach ($items as &$it) {
            $missing = [];
            if ($it['status'] !== self::COMPLETED) {
                foreach ($it['deps'] as $dep) {
                    if (empty($doneKeys[$dep])) {
                        $missing[] = $byKey[$dep]['label'] ?? $dep;
                    }
                }
            }
            $it['locked']        = $missing !== [];
            $it['blockedReason'] = $missing === []
                ? ''
                : 'Complete ' . $this->humanList($missing) . ' first.';
        }
        unset($it);

        // Weighted progress (informational rows excluded so it can hit 100%).
        $scored     = array_values(array_filter($items, static fn ($i) => empty($i['informational'])));
        $weightAll  = array_sum(array_column($scored, 'weight'));
        $weightDone = array_sum(array_map(
            static fn ($i) => $i['status'] === self::COMPLETED ? $i['weight'] : 0,
            $scored
        ));
        $percent = $weightAll > 0 ? (int) round($weightDone / $weightAll * 100) : 0;

        $doneCount      = count(array_filter($scored, static fn ($i) => $i['status'] === self::COMPLETED));
        $remainingCount = count($scored) - $doneCount;

        // Time remaining = sum of estimates for incomplete scored steps.
        $minutes = array_sum(array_map(
            static fn ($i) => $i['status'] === self::COMPLETED ? 0 : $i['time'],
            $scored
        ));

        // Mandatory completion gate (used for the "ready" state).
        $mandatory = array_values(array_filter($scored, static fn ($i) => $i['mandatory']));
        $mDone     = count(array_filter($mandatory, static fn ($i) => $i['status'] === self::COMPLETED));
        $complete  = $mDone === count($mandatory);

        // Next recommended step: the first actionable (unlocked, incomplete)
        // step — mandatory first, then optional.
        $next = $this->pickNext($scored, true) ?? $this->pickNext($scored, false);

        // Group into phases in declared order.
        $phases = [];
        foreach ($items as $it) {
            $p = $it['phase'];
            if (! isset($phases[$p])) {
                $phases[$p] = ['num' => $p, 'label' => $it['phaseLabel'], 'items' => [],
                    'done' => 0, 'total' => 0];
            }
            $phases[$p]['items'][] = $it;
            if (empty($it['informational'])) {
                $phases[$p]['total']++;
                if ($it['status'] === self::COMPLETED) {
                    $phases[$p]['done']++;
                }
            }
        }

        return [
            'items'          => $items,
            'byKey'          => $byKey,
            'phases'         => array_values($phases),
            'percent'        => $percent,
            'doneCount'      => $doneCount,
            'remainingCount' => $remainingCount,
            'total'          => count($scored),
            'minutes'        => $minutes,
            'mandatoryDone'  => $mDone,
            'mandatoryTotal' => count($mandatory),
            'complete'       => $complete,
            'next'           => $next,
        ];
    }

    /** First unlocked, incomplete step (optionally restricted to mandatory). */
    private function pickNext(array $scored, bool $mandatoryOnly): ?array
    {
        foreach ($scored as $i) {
            if ($i['status'] === self::COMPLETED || ! empty($i['locked'])) {
                continue;
            }
            if ($mandatoryOnly && ! $i['mandatory']) {
                continue;
            }
            return $i;
        }

        return null;
    }

    // ── Individual checks ────────────────────────────────────────────────

    private function schoolProfile(?array $t): array
    {
        // Contact and address are the identity fields shown to families.
        $required = ['phone', 'address', 'city'];
        $filled   = 0;
        foreach ($required as $f) {
            if (! empty($t[$f] ?? null)) {
                $filled++;
            }
        }

        $status = $filled === 0 ? self::NOT_STARTED
                : ($filled < count($required) ? self::IN_PROGRESS : self::COMPLETED);

        return [
            'key' => 'school_profile', 'label' => 'School Profile',
            'desc' => 'Contact details, address, timezone & logo',
            'icon' => 'ri-government-line', 'route' => 'admin/school-settings',
            'status' => $status,
            'detail' => $status === self::COMPLETED ? 'Profile complete' : "{$filled} of " . count($required) . ' key details added',
            'mandatory' => true,
        ];
    }

    private function teachers(int $tenantId): array
    {
        $total = (int) $this->db->table('nato_users')
            ->where('tenant_id', $tenantId)
            ->whereIn('role', ['teacher', 'asst_teacher'])
            ->countAllResults();

        $assigned = (int) $this->db->table('nato_classes')
            ->where('tenant_id', $tenantId)
            ->where('teacher_id >', 0)
            ->distinct()->select('teacher_id')
            ->countAllResults();
        $assigned = min($assigned, $total);

        $item = $this->countItem('teachers', 'Teachers', 'Staff who run your classes',
            'ri-user-star-line', 'admin/teachers', $total, 'teacher', true);
        $item['stats'] = [
            'Total'      => $total,
            'Assigned'   => $assigned,
            'Unassigned' => max(0, $total - $assigned),
        ];

        return $item;
    }

    private function students(int $tenantId): array
    {
        $total    = $this->count('nato_students', $tenantId);
        $active   = $this->count('nato_students', $tenantId, ['status' => 'active']);
        $inactive = max(0, $total - $active);

        $item = $this->countItem('students', 'Students', 'The dancers at your school',
            'ri-team-line', 'admin/students', $total, 'student', true);
        $item['stats'] = ['Total' => $total, 'Active' => $active, 'Inactive' => $inactive];

        return $item;
    }

    private function enrollment(int $tenantId): array
    {
        $total     = $this->count('nato_enrollments', $tenantId);
        $active    = $this->count('nato_enrollments', $tenantId, ['status' => 'active']);
        $completed = $this->count('nato_enrollments', $tenantId, ['status' => 'completed']);

        $item = [
            'key' => 'enrollment', 'label' => 'Enroll Students',
            'desc' => 'Place students into their classes',
            'icon' => 'ri-user-add-line', 'route' => 'admin/enrollments/create',
            'status' => $total > 0 ? self::COMPLETED : self::NOT_STARTED,
            'detail' => $total > 0 ? $total . ' enrolment' . ($total === 1 ? '' : 's') : 'No students enrolled yet',
            'mandatory' => true,
        ];
        $item['stats'] = ['Total' => $total, 'Active' => $active, 'Completed' => $completed];

        return $item;
    }

    private function attendance(int $tenantId): array
    {
        $records  = $this->count('nato_attendance', $tenantId);
        $sessions = 0;
        $last     = null;

        try {
            $row = $this->db->query(
                'SELECT COUNT(DISTINCT CONCAT(class_id, "|", attended_date)) AS sessions,
                        MAX(attended_date) AS last_date
                 FROM nato_attendance WHERE tenant_id = ?',
                [$tenantId]
            )->getRowArray();
            $sessions = (int) ($row['sessions'] ?? 0);
            $last     = $row['last_date'] ?? null;
        } catch (\Throwable $e) {
            log_message('error', 'attendance stats failed: ' . $e->getMessage());
        }

        $item = [
            'key' => 'attendance', 'label' => 'Attendance',
            'desc' => 'Daily registers for your classes',
            'icon' => 'ri-calendar-check-line', 'route' => 'admin/school-attendance',
            'status' => $records > 0 ? self::COMPLETED : self::NOT_STARTED,
            'detail' => $records > 0 ? $sessions . ' session' . ($sessions === 1 ? '' : 's') . ' logged' : 'No attendance taken yet',
            'mandatory' => false,
        ];
        $item['stats'] = [
            'Sessions' => $sessions,
            'Records'  => $records,
            'Last'     => $last ? date('M j', strtotime($last)) : '—',
        ];

        return $item;
    }

    /**
     * Payment is configured either by an active gateway (online) or by the
     * manual payment profile on the tenant (bank / UPI / Zelle / QR / link).
     */
    private function paymentConfig(int $tenantId, ?array $t): array
    {
        $gateway = (int) $this->db->table('nato_tenant_gateways')
            ->where('tenant_id', $tenantId)->where('is_active', 1)->countAllResults();

        $manualFields = ['payment_url', 'payment_qr', 'bank_details', 'zelle_details', 'upi_details', 'payment_instructions'];
        $manual = 0;
        foreach ($manualFields as $f) {
            if (! empty($t[$f] ?? null)) {
                $manual++;
            }
        }

        $status = ($gateway > 0 || $manual > 0) ? self::COMPLETED : self::NOT_STARTED;
        $detail = $gateway > 0 ? 'Online gateway active'
                : ($manual > 0 ? 'Manual payment details set' : 'No payment method yet');

        return [
            'key' => 'payment', 'label' => 'Payment Configuration',
            'desc' => 'How families pay you', 'icon' => 'ri-bank-card-line',
            'route' => $gateway > 0 ? 'admin/payment-gateways' : 'admin/school-settings',
            'status' => $status, 'detail' => $detail, 'mandatory' => true,
        ];
    }

    /**
     * NATOPERA sends email platform-wide (Brevo, via .env) — there is no
     * per-school SMTP setting. The real per-tenant messaging configuration is
     * Communication Settings, so that is what this step tracks.
     */
    private function communicationConfig(int $tenantId): array
    {
        $n = $this->count('nato_communication_settings', $tenantId);

        return [
            'key' => 'communication', 'label' => 'Communication Settings',
            'desc' => 'Messaging rules for staff, students and parents',
            'icon' => 'ri-chat-settings-line', 'route' => 'admin/communication-settings',
            'status' => $n > 0 ? self::COMPLETED : self::NOT_STARTED,
            'detail' => $n > 0 ? 'Configured' : 'Using platform defaults',
            'mandatory' => false,
        ];
    }

    /** Generic "≥1 record" step. */
    private function countItem(string $key, string $label, string $desc, string $icon,
        string $route, int $n, string $noun, bool $mandatory): array
    {
        return [
            'key' => $key, 'label' => $label, 'desc' => $desc, 'icon' => $icon, 'route' => $route,
            'status' => $n > 0 ? self::COMPLETED : self::NOT_STARTED,
            'detail' => $n > 0 ? $n . ' ' . $this->plural($noun, $n) : 'None yet',
            'mandatory' => $mandatory,
        ];
    }

    /** Minimal English pluralisation (handles the -s/-x/-ch endings we use). */
    private function plural(string $noun, int $n): string
    {
        if ($n === 1) {
            return $noun;
        }

        return preg_match('/(s|x|z|ch|sh)$/i', $noun) ? $noun . 'es' : $noun . 's';
    }

    /** "A", "A and B", "A, B and C". */
    private function humanList(array $parts): string
    {
        $parts = array_values($parts);
        $n     = count($parts);
        if ($n <= 1) {
            return $parts[0] ?? '';
        }
        $last = array_pop($parts);

        return implode(', ', $parts) . ' and ' . $last;
    }

    // ── Sidebar: resources & activity ────────────────────────────────────

    /**
     * Plan limits + live usage for the School Status panel. Reads the tenant's
     * plan (if any) and counts current resource use. All counts are cheap.
     *
     * @return array<string,mixed>
     */
    public function resources(int $tenantId): array
    {
        $t    = $this->tenant($tenantId);
        $plan = null;
        if (! empty($t['plan_id'])) {
            $plan = $this->db->table('nato_plans')->where('id', $t['plan_id'])->get()->getRowArray();
        }

        $students  = $this->count('nato_students', $tenantId);
        $teachers  = (int) $this->db->table('nato_users')->where('tenant_id', $tenantId)
            ->whereIn('role', ['teacher', 'asst_teacher'])->countAllResults();
        $locations = $this->count('nato_locations', $tenantId);
        $classes   = $this->count('nato_classes', $tenantId);
        $users     = (int) $this->db->table('nato_users')->where('tenant_id', $tenantId)->countAllResults();

        $limit = static fn ($k) => isset($plan[$k]) && $plan[$k] !== null ? (int) $plan[$k] : null;

        return [
            'planName'  => $plan['name'] ?? null,
            'storageMb' => $limit('storage_mb'),
            'users'     => $users,
            'usage'     => [
                'students'  => ['used' => $students,  'max' => $limit('max_students')],
                'teachers'  => ['used' => $teachers,  'max' => $limit('max_teachers')],
                'locations' => ['used' => $locations, 'max' => $limit('max_locations')],
                'classes'   => ['used' => $classes,   'max' => $limit('max_classes')],
            ],
        ];
    }

    /**
     * Most recent audited activity for this tenant (sidebar feed).
     *
     * @return array<int,array<string,mixed>>
     */
    public function recentActivity(int $tenantId, int $limit = 6): array
    {
        try {
            return $this->db->table('nato_audit_logs')
                ->select('action, description, actor_name, created_at')
                ->where('tenant_id', $tenantId)
                ->orderBy('id', 'DESC')->limit($limit)
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'recentActivity failed: ' . $e->getMessage());

            return [];
        }
    }

    // ── Onboarding state (stored in nato_tenant_features JSON) ───────────

    public function state(int $tenantId): array
    {
        $row = $this->db->table('nato_tenant_features')
            ->select('features')->where('tenant_id', $tenantId)->get()->getRowArray();

        $decoded = json_decode((string) ($row['features'] ?? '{}'), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function saveState(int $tenantId, array $state): void
    {
        $exists = $this->db->table('nato_tenant_features')
            ->where('tenant_id', $tenantId)->countAllResults() > 0;

        $payload = ['features' => json_encode($state), 'updated_at' => date('Y-m-d H:i:s')];

        if ($exists) {
            $this->db->table('nato_tenant_features')->where('tenant_id', $tenantId)->update($payload);
        } else {
            $this->db->table('nato_tenant_features')->insert($payload + ['tenant_id' => $tenantId]);
        }
    }

    public function isDismissed(int $tenantId): bool
    {
        return ! empty($this->state($tenantId)[self::K_DISMISSED]);
    }

    public function hasSeenSetup(int $tenantId): bool
    {
        return ! empty($this->state($tenantId)[self::K_FIRST_LOGIN]);
    }

    /** Mark the first visit to setup (audited once). */
    public function markFirstLogin(int $tenantId, ?int $userId = null): void
    {
        $state = $this->state($tenantId);
        if (! empty($state[self::K_FIRST_LOGIN])) {
            return;
        }

        $state[self::K_FIRST_LOGIN] = date('Y-m-d H:i:s');
        $this->saveState($tenantId, $state);

        AuditModel::record('school_setup_first_login', [
            'tenant_id'   => $tenantId,
            'user_id'     => $userId,
            'entity_type' => 'nato_tenants',
            'entity_id'   => $tenantId,
            'description' => 'School admin signed in for the first time and opened the setup wizard',
        ]);
    }

    public function dismiss(int $tenantId, ?int $userId = null): void
    {
        $state = $this->state($tenantId);
        $state[self::K_DISMISSED] = date('Y-m-d H:i:s');
        $this->saveState($tenantId, $state);

        AuditModel::record('school_setup_dismissed', [
            'tenant_id'   => $tenantId,
            'user_id'     => $userId,
            'entity_type' => 'nato_tenants',
            'entity_id'   => $tenantId,
            'description' => 'Setup wizard dismissed',
        ]);
    }

    public function restore(int $tenantId): void
    {
        $state = $this->state($tenantId);
        unset($state[self::K_DISMISSED]);
        $this->saveState($tenantId, $state);
    }

    /**
     * Audit steps that became complete since the last look, and the moment the
     * whole mandatory set completes. Called when the wizard is viewed, so no
     * existing module needs to be modified to report progress.
     */
    public function recordProgress(int $tenantId, array $summary, ?int $userId = null): void
    {
        $state = $this->state($tenantId);
        $seen  = (array) ($state[self::K_SEEN_ITEMS] ?? []);

        $nowComplete = array_values(array_map(
            static fn ($i) => $i['key'],
            array_filter($summary['items'], static fn ($i) => $i['status'] === self::COMPLETED)
        ));

        $newly = array_values(array_diff($nowComplete, $seen));

        foreach ($newly as $key) {
            AuditModel::record('school_setup_item_completed', [
                'tenant_id'   => $tenantId,
                'user_id'     => $userId,
                'entity_type' => 'nato_tenants',
                'entity_id'   => $tenantId,
                'description' => 'Setup step completed: ' . $key,
            ]);
        }

        $changed = false;
        if ($newly !== []) {
            $state[self::K_SEEN_ITEMS] = $nowComplete;
            $changed = true;
        }

        if ($summary['complete'] && empty($state[self::K_COMPLETED])) {
            $state[self::K_COMPLETED] = date('Y-m-d H:i:s');
            $changed = true;

            AuditModel::record('school_setup_completed', [
                'tenant_id'   => $tenantId,
                'user_id'     => $userId,
                'entity_type' => 'nato_tenants',
                'entity_id'   => $tenantId,
                'description' => 'All mandatory setup steps completed',
            ]);
            // V1.2.000 — onboarding milestone celebration, once per tenant (same first-completion edge as the audit row).
            (new \App\Services\CelebrationService())->onboardingCompleted($tenantId, $userId);
        }

        if ($changed) {
            $this->saveState($tenantId, $state);
        }
    }

    // ── School status panel ──────────────────────────────────────────────

    /** Activation date, subscription and trial remaining for the status card. */
    public function schoolStatus(int $tenantId): array
    {
        $tenant = $this->tenant($tenantId);

        $activation = $this->db->table('nato_school_admin_invitations')
            ->select('used_at')->where('tenant_id', $tenantId)
            ->where('used_at IS NOT NULL')->orderBy('used_at', 'ASC')->get()->getRowArray();

        $sub = $this->db->table('nato_subscriptions s')
            ->select('s.expires_at, s.status, p.name AS plan_name')
            ->join('nato_plans p', 'p.id = s.plan_id', 'left')
            ->where('s.tenant_id', $tenantId)->where('s.status', 'active')
            ->orderBy('s.id', 'DESC')->get()->getRowArray();

        $daysLeft = null;
        if (! empty($sub['expires_at'])) {
            $daysLeft = (int) floor((strtotime($sub['expires_at']) - time()) / 86400);
        }

        return [
            'schoolName'   => $tenant['name'] ?? '',
            'activatedAt'  => $activation['used_at'] ?? null,
            'createdAt'    => $tenant['created_at'] ?? null,
            'planName'     => $sub['plan_name'] ?? null,
            'expiresAt'    => $sub['expires_at'] ?? null,
            'daysLeft'     => $daysLeft,
        ];
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function tenant(int $tenantId): ?array
    {
        return $this->db->table('nato_tenants')->where('id', $tenantId)->get()->getRowArray();
    }

    private function count(string $table, int $tenantId, array $where = []): int
    {
        try {
            $b = $this->db->table($table)->where('tenant_id', $tenantId);
            foreach ($where as $k => $v) {
                $b->where($k, $v);
            }
            return (int) $b->countAllResults();
        } catch (\Throwable $e) {
            log_message('error', 'SetupProgressService count failed for ' . $table . ': ' . $e->getMessage());
            return 0;
        }
    }
}
