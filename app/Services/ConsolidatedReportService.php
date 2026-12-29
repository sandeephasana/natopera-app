<?php

namespace App\Services;

/**
 * ConsolidatedReportService — School Consolidated Report (read-only).
 *
 * One query pipeline for the screen (server-side DataTables), the summary tiles and every export,
 * so the numbers on screen, in the totals and in the files are always the same dataset.
 *
 * Grain
 *   E  enrollment grain: nato_enrollments × student × class × semester × location × teacher,
 *      with ONE pre-aggregated row each from invoices, payments and attendance (derived tables
 *      grouped by enrollment / by (student, class)) — so multiple invoices, payments or attendance
 *      records can never multiply rows or inflate totals.
 *   view 'class'   → one row per enrollment (E as is)
 *   view 'student' → one row per student (E grouped by student; financial sums are safe because each
 *                    enrollment's invoice aggregate is disjoint)
 *
 * Sources of truth
 *   Class fee ............ nato_classes.class_fee (configured fee)
 *   Discount ............. nato_enrollments.discount + discount_type (% or fixed $), the value InvoiceModel::generateForEnrollment() applies
 *   Final payable ........ SUM(nato_orders.payable_amount) of the enrollment's live invoices (not cancelled / refunded)
 *   Additional charges ... payable of the enrollment's non-class_fee invoices (cc_fee, late_fee …)
 *   Amount paid .......... SUM(nato_orders.paid_amount) — PaymentModel only bumps it for COMPLETED payments
 *   Balance .............. SUM(nato_orders.due_amount) (generated column payable − paid), never negative
 *   Awaiting verification  SUM(nato_payments.amount) WHERE status = 'pending_verification' (NOT counted as paid)
 *   Attendance ........... nato_attendance rows for (student, class): sessions = recorded sessions,
 *                          attended = present + late, counted = sessions − excused; % = attended ÷ counted (MetricRules)
 *
 * Every query is bound to the session tenant; every filter id is re-validated against that tenant.
 */
class ConsolidatedReportService
{
    public const VIEWS = ['student' => 'Consolidated — one row per student', 'class' => 'Class-wise — one row per enrollment'];

    public const STATUSES = [
        'all'           => 'All',
        'enr:active'    => 'Enrollment: Active',
        'enr:inactive'  => 'Enrollment: Inactive',
        'enr:completed' => 'Enrollment: Completed',
        'enr:dropped'   => 'Enrollment: Dropped',
        'stu:active'    => 'Student: Active',
        'stu:pending'   => 'Student: Pending approval',
        'stu:inactive'  => 'Student: Inactive',
        'stu:suspended' => 'Student: Suspended',
    ];

    public const PAGE_SIZES = [10, 25, 50, 100, 250, 500];
    public const EXPORT_MAX = 50000;   // csv / xlsx / copy
    public const HTML_MAX   = 5000;    // pdf / print

    private \CodeIgniter\Database\BaseConnection $db;
    private int $tenantId;

    public function __construct(int $tenantId)
    {
        $this->db       = \Config\Database::connect();
        $this->tenantId = $tenantId;
    }

    // ══════════════════════════════════════════════════════════════════════
    //  Column catalogue (key => [label, group, type, views])
    // ══════════════════════════════════════════════════════════════════════

    public static function columns(string $view): array
    {
        $all = [
            'sn'                   => ['#', 'Student', 'int', 'both', false],
            'student_code'         => ['Student ID', 'Student', 'text', 'both', true],
            'full_name'            => ['Full Name', 'Student', 'text', 'both', true],
            // Requested order (2026-10-27): where / when / what / who right after the name.
            'location'             => ['Location', 'Academic', 'text', 'both', true],
            'semester'             => ['Semester', 'Academic', 'text', 'both', true],
            'sem_start'            => ['Semester Start Date', 'Academic', 'date', 'both', true],
            'sem_end'              => ['Semester End Date', 'Academic', 'date', 'both', true],
            'class_name'           => ['Class', 'Academic', 'text', 'both', true],
            'class_start'          => ['Class Start Date', 'Academic', 'date', 'both', true],
            'class_end'            => ['Class End Date', 'Academic', 'date', 'both', true],
            'class_start_time'     => ['Class Start Time', 'Academic', 'text', 'both', true],
            'class_end_time'       => ['Class End Time', 'Academic', 'text', 'both', true],
            'teacher'              => ['Teacher', 'Academic', 'text', 'both', true],
            'login_id'             => ['Login ID', 'Student', 'text', 'both', true],
            'first_name'           => ['First Name', 'Student', 'text', 'both', true],
            'last_name'            => ['Last Name', 'Student', 'text', 'both', true],
            'dob'                  => ['Date of Birth', 'Student', 'date', 'both', true],
            'age'                  => ['Age', 'Student', 'int', 'both', true],
            'gender'               => ['Gender', 'Student', 'text', 'both', true],
            'student_phone'        => ['Student Phone', 'Student', 'text', 'both', true],
            'student_status'       => ['Student Status', 'Student', 'text', 'both', true],
            'date_joined'          => ['Date Joined', 'Student', 'date', 'both', true],
            'parent_name'          => ['Parent / Guardian', 'Parent', 'text', 'both', true],
            'parent_email'         => ['Parent Email', 'Parent', 'text', 'both', true],
            'parent_phone'         => ['Parent Phone', 'Parent', 'text', 'both', true],
            'emergency_contact'    => ['Emergency Contact', 'Parent', 'text', 'both', true],
            'enr_count'            => ['Classes', 'Academic', 'int', 'student', true],
            'enr_status'           => ['Enrollment Status', 'Academic', 'text', 'both', true],
            'enrolled_at'          => ['Enrolled On', 'Academic', 'date', 'both', true],
            'grade'                => ['Grade / Level', 'Academic', 'text', 'both', true],
            'class_fee'            => ['Class Fee', 'Financial', 'money', 'both', true],
            'extra_charges'        => ['Additional Charges', 'Financial', 'money', 'both', true],
            'discount'             => ['Discount', 'Financial', 'text', 'both', true],
            'payable'              => ['Final Payable', 'Financial', 'money', 'both', true],
            'paid'                 => ['Amount Paid', 'Financial', 'money', 'both', true],
            'balance'              => ['Outstanding', 'Financial', 'money', 'both', true],
            'pending_verification' => ['Awaiting Verification', 'Financial', 'money', 'both', true],
            'payment_status'       => ['Payment Status', 'Financial', 'text', 'both', true],
            'payment_method'       => ['Last Payment Method', 'Financial', 'text', 'both', true],
            'payment_type'         => ['Last Payment Type', 'Financial', 'text', 'both', true],
            'last_paid_at'         => ['Last Payment Date', 'Financial', 'date', 'both', true],
            'payment_ref'          => ['Last Payment Ref.', 'Financial', 'text', 'both', true],
            'due_date'             => ['Next Due Date', 'Financial', 'date', 'both', true],
            'invoices'             => ['Invoice No(s).', 'Financial', 'text', 'both', true],
            'other_outstanding'    => ['Other Outstanding (not class-linked)', 'Financial', 'money', 'student', true],
            'sessions'             => ['Sessions Recorded', 'Attendance', 'int', 'both', true],
            'attended'             => ['Attended', 'Attendance', 'int', 'both', true],
            'absent'               => ['Absent', 'Attendance', 'int', 'both', true],
            'attendance_pct'       => ['Attendance %', 'Attendance', 'pct', 'both', true],
            'last_attendance'      => ['Last Attendance', 'Attendance', 'date', 'both', true],
        ];
        $out = [];
        foreach ($all as $k => [$label, $group, $type, $views, $sortable]) {
            if ($views === 'both' || $views === $view) {
                $out[$k] = ['label' => $label, 'group' => $group, 'type' => $type, 'sortable' => $sortable];
            }
        }
        return $out;
    }

    // ══════════════════════════════════════════════════════════════════════
    //  Filters
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Validate raw input against the tenant. Returns normalised filters + 'invalid' (true when a
     * supplied id does not belong to this school — the caller then returns no rows).
     */
    public function normaliseFilters(array $in): array
    {
        $f = [
            'status'      => array_key_exists((string) ($in['status'] ?? 'all'), self::STATUSES) ? (string) ($in['status'] ?? 'all') : 'all',
            'location_ids' => [],
            'semester_ids' => [],
            'class_ids'   => [],
            'view'        => array_key_exists((string) ($in['view'] ?? 'student'), self::VIEWS) ? (string) ($in['view'] ?? 'student') : 'student',
            'invalid'     => false,
        ];
        // Multi-select (location_ids / semester_ids as CSV or array); the old single
        // location_id / semester_id links keep working. Every id is re-checked against this school.
        $f['location_ids'] = $this->ownedIds('nato_locations', $in['location_ids'] ?? ($in['location_id'] ?? []), $f['invalid']);
        $f['semester_ids'] = $this->ownedIds('nato_semesters', $in['semester_ids'] ?? ($in['semester_id'] ?? []), $f['invalid']);
        $raw = $in['class_ids'] ?? [];
        if (is_string($raw)) $raw = explode(',', $raw);
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $raw), static fn ($i) => $i > 0)));
        if ($ids) {
            $own = array_map('intval', array_column($this->db->table('nato_classes')->select('id')
                ->where('tenant_id', $this->tenantId)->whereIn('id', array_slice($ids, 0, 500))->get()->getResultArray(), 'id'));
            if (count($own) !== count($ids)) $f['invalid'] = true;
            $f['class_ids'] = $own;
        }
        return $f;
    }

    /**
     * Ids from a CSV / array / single value that belong to this school. Any id that does not
     * belong sets $invalid (the report then shows no rows rather than silently widening).
     * @return list<int>
     */
    private function ownedIds(string $table, $raw, bool &$invalid): array
    {
        if (is_string($raw) || is_int($raw)) $raw = explode(',', (string) $raw);
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $raw), static fn ($i) => $i > 0)));
        if (!$ids) return [];
        $own = array_map('intval', array_column($this->db->table($table)->select('id')
            ->where('tenant_id', $this->tenantId)->whereIn('id', array_slice($ids, 0, 200))->get()->getResultArray(), 'id'));
        if (count($own) !== count($ids)) $invalid = true;
        sort($own);
        return $own;
    }

    /**
     * Dropdown options for the filter bar. Semesters offered = ACTIVE semesters only (of the chosen
     * locations, when any); classes depend on the chosen locations + semesters.
     * @param list<int> $locationIds
     * @param list<int> $semesterIds
     */
    public function options(array $locationIds = [], array $semesterIds = []): array
    {
        $t = $this->tenantId;
        $locationIds = array_values(array_filter(array_map('intval', $locationIds)));
        $semesterIds = array_values(array_filter(array_map('intval', $semesterIds)));
        $locations = $this->db->table('nato_locations')->select('id, name, status')
            ->where('tenant_id', $t)->orderBy('name')->get()->getResultArray();

        $sb = $this->db->table('nato_semesters')->select('id, name, start_date, end_date, status')
            ->where('tenant_id', $t)->where('status', 'active');
        if ($locationIds) {
            $in = implode(',', $locationIds);
            $sb->groupStart()->whereIn('location_id', $locationIds)
               ->orWhere("id IN (SELECT DISTINCT semester_id FROM nato_classes WHERE tenant_id = {$t} AND location_id IN ({$in}) AND semester_id IS NOT NULL)", null, false)
               ->groupEnd();
        }
        $semesters = $sb->orderBy('start_date', 'DESC')->orderBy('name')->get()->getResultArray();

        $cb = $this->db->table('nato_classes')->select('id, name, status, archived_at')->where('tenant_id', $t);
        if ($locationIds) $cb->whereIn('location_id', $locationIds);
        if ($semesterIds) $cb->whereIn('semester_id', $semesterIds);
        $classes = $cb->orderBy('name')->get()->getResultArray();

        return [
            'locations' => array_map(static fn ($l) => ['id' => (int) $l['id'], 'name' => $l['name'] . ((int) $l['status'] === 1 ? '' : ' (inactive)')], $locations),
            'semesters' => array_map(static fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name'] . ($s['status'] === 'active' ? '' : ' (' . $s['status'] . ')')], $semesters),
            'classes'   => array_map(static fn ($c) => ['id' => (int) $c['id'], 'name' => $c['name'] . ($c['archived_at'] ? ' (archived)' : ($c['status'] !== 'active' ? ' (' . $c['status'] . ')' : ''))], $classes),
        ];
    }

    // ══════════════════════════════════════════════════════════════════════
    //  Query pipeline
    // ══════════════════════════════════════════════════════════════════════

    /** @return array{0:string,1:array} the report relation R (one row per output row) */
    private function relation(array $f): array
    {
        $t = $this->tenantId;
        $b = [];

        $where = ['e.tenant_id = ?'];
        $b[] = $t;
        if ($f['invalid'])          { $where[] = '1 = 0'; }
        if ($f['location_ids'])     { $where[] = 'COALESCE(e.location_id, c.location_id) IN (' . implode(',', array_fill(0, count($f['location_ids']), '?')) . ')'; array_push($b, ...$f['location_ids']); }
        if ($f['semester_ids'])     { $where[] = 'COALESCE(e.semester_id, c.semester_id) IN (' . implode(',', array_fill(0, count($f['semester_ids']), '?')) . ')'; array_push($b, ...$f['semester_ids']); }
        if ($f['class_ids'])        { $where[] = 'e.class_id IN (' . implode(',', array_fill(0, count($f['class_ids']), '?')) . ')'; array_push($b, ...$f['class_ids']); }
        if (str_starts_with($f['status'], 'enr:')) { $where[] = 'e.status = ?'; $b[] = substr($f['status'], 4); }
        if (str_starts_with($f['status'], 'stu:')) { $where[] = 's.status = ?'; $b[] = substr($f['status'], 4); }

        // Derived aggregates — each grouped to the join grain, all tenant-bound.
        $tch = "SELECT ct.class_id, GROUP_CONCAT(DISTINCT TRIM(CONCAT(COALESCE(tu.first_name,''),' ',COALESCE(tu.last_name,'')))
                       ORDER BY FIELD(ct.role,'lead','teacher','assistant') SEPARATOR ', ') AS names
                FROM nato_class_teachers ct JOIN nato_users tu ON tu.id = ct.user_id
                WHERE ct.tenant_id = ? GROUP BY ct.class_id";
        $inv = "SELECT enrollment_id, COUNT(*) AS inv_count,
                       SUM(payable_amount) AS payable,
                       SUM(CASE WHEN invoice_type <> 'class_fee' THEN payable_amount ELSE 0 END) AS extra_charges,
                       SUM(paid_amount) AS paid,
                       SUM(GREATEST(COALESCE(due_amount, 0), 0)) AS balance,
                       SUM(status = 'overdue' OR (due_date < CURDATE() AND due_amount > 0)) AS overdue_n,
                       MIN(CASE WHEN due_amount > 0 THEN due_date END) AS next_due,
                       GROUP_CONCAT(COALESCE(bill_id, CONCAT('#', id)) ORDER BY id SEPARATOR ', ') AS invoices
                FROM nato_orders
                WHERE tenant_id = ? AND enrollment_id IS NOT NULL AND status NOT IN ('cancelled','refunded')
                GROUP BY enrollment_id";
        $pay = "SELECT o.enrollment_id,
                       MAX(CASE WHEN p.status = 'completed' THEN CONCAT(DATE_FORMAT(p.paid_at, '%Y-%m-%d %H:%i:%s'), '|', LPAD(p.id, 10, '0')) END) AS last_pay_key,
                       SUM(CASE WHEN p.status = 'pending_verification' THEN p.amount ELSE 0 END) AS pending_verification
                FROM nato_payments p JOIN nato_orders o ON o.id = p.order_id AND o.tenant_id = p.tenant_id
                WHERE p.tenant_id = ? AND o.enrollment_id IS NOT NULL AND o.status NOT IN ('cancelled','refunded')
                GROUP BY o.enrollment_id";
        $att = "SELECT student_id, class_id, COUNT(*) AS sessions,
                       " . MetricRules::attendedSql('status') . " AS attended, SUM(status = 'absent') AS absent,
                       " . MetricRules::countedSql('status') . " AS counted,
                       MAX(attended_date) AS last_attendance
                FROM nato_attendance WHERE tenant_id = ? GROUP BY student_id, class_id";

        $E = "SELECT e.id AS enrollment_id, e.student_id, e.status AS enr_status, e.discount, e.discount_type, e.enrolled_at,
                     s.student_code, s.student_login_id AS login_id, s.first_name, s.last_name,
                     TRIM(CONCAT(COALESCE(s.first_name,''),' ',COALESCE(s.last_name,''))) AS full_name,
                     s.dob, TIMESTAMPDIFF(YEAR, s.dob, CURDATE()) AS age, s.gender,
                     NULLIF(TRIM(CONCAT(COALESCE(s.phone_country_code,''),' ',COALESCE(s.phone,''))), COALESCE(s.phone_country_code,'')) AS student_phone,
                     s.status AS student_status, s.created_at AS date_joined, s.grade_level,
                     s.parent_name, s.parent_email,
                     NULLIF(TRIM(CONCAT(COALESCE(s.parent_phone_country_code,''),' ',COALESCE(s.parent_phone,''))), COALESCE(s.parent_phone_country_code,'')) AS parent_phone,
                     NULLIF(TRIM(CONCAT(COALESCE(s.emergency_contact_country_code,''),' ',COALESCE(s.emergency_contact,''))), COALESCE(s.emergency_contact_country_code,'')) AS emergency_contact,
                     loc.name AS location, sem.name AS semester, sem.start_date AS sem_start, sem.end_date AS sem_end,
                     c.name AS class_name, c.class_fee,
                     c.start_date AS class_start, c.end_date AS class_end, c.start_time AS class_start_time, c.end_time AS class_end_time,
                     COALESCE(tch.names, NULLIF(TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))), '')) AS teacher,
                     COALESCE(inv.inv_count, 0) AS inv_count, COALESCE(inv.payable, 0) AS payable,
                     COALESCE(inv.extra_charges, 0) AS extra_charges, COALESCE(inv.paid, 0) AS paid,
                     COALESCE(inv.balance, 0) AS balance, COALESCE(inv.overdue_n, 0) AS overdue_n,
                     inv.next_due, inv.invoices,
                     pay.last_pay_key, COALESCE(pay.pending_verification, 0) AS pending_verification,
                     COALESCE(att.sessions, 0) AS sessions, COALESCE(att.attended, 0) AS attended, COALESCE(att.counted, 0) AS counted,
                     COALESCE(att.absent, 0) AS absent, att.last_attendance
              FROM nato_enrollments e
              JOIN nato_students s  ON s.id = e.student_id AND s.tenant_id = e.tenant_id AND s.archived_at IS NULL
              JOIN nato_classes  c  ON c.id = e.class_id   AND c.tenant_id = e.tenant_id
              LEFT JOIN nato_semesters sem ON sem.id = COALESCE(e.semester_id, c.semester_id) AND sem.tenant_id = e.tenant_id
              LEFT JOIN nato_locations loc ON loc.id = COALESCE(e.location_id, c.location_id) AND loc.tenant_id = e.tenant_id
              LEFT JOIN nato_users u ON u.id = c.teacher_id
              LEFT JOIN ($tch) tch ON tch.class_id = c.id
              LEFT JOIN ($inv) inv ON inv.enrollment_id = e.id
              LEFT JOIN ($pay) pay ON pay.enrollment_id = e.id
              LEFT JOIN ($att) att ON att.student_id = e.student_id AND att.class_id = e.class_id
              WHERE " . implode(' AND ', $where);
        // Binding order follows the placeholders' order in the SQL text: tch, inv, pay, att, then WHERE.
        $Eb = array_merge([$t, $t, $t, $t], $b);

        $statusExpr = "CASE WHEN X.inv_count = 0 THEN 'Not invoiced' WHEN X.balance <= 0 THEN 'Paid'
                            WHEN X.overdue_n > 0 THEN 'Overdue' WHEN X.paid > 0 THEN 'Partial' ELSE 'Unpaid' END";
        // V5.6.000 — "20%" for a percent discount, "$500" for a fixed-amount one.
        $discNum = "TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST(X.discount AS CHAR)))";
        $discTxt = "CASE WHEN X.discount_type = 'amount' THEN CONCAT('\$', $discNum) ELSE CONCAT($discNum, '%') END";

        if ($f['view'] === 'class') {
            $R = "SELECT X.*, NULL AS enr_count, NULL AS other_outstanding,
                         X.class_start_time AS class_start_time_sort, X.class_end_time AS class_end_time_sort,
                         $discTxt AS discount_txt,
                         $statusExpr AS payment_status,
                         lp.method AS payment_method, lp.payment_type, lp.transaction_ref AS payment_ref, lp.paid_at AS last_paid_at,
                         X.next_due AS due_date
                  FROM ($E) X
                  LEFT JOIN nato_payments lp ON lp.id = CAST(SUBSTRING_INDEX(X.last_pay_key, '|', -1) AS UNSIGNED) AND lp.tenant_id = ?";
            return [$R, array_merge($Eb, [$t])];
        }

        // Student view: group E by student.
        $G = "SELECT X.student_id, MIN(X.enrollment_id) AS enrollment_id,
                     MAX(X.student_code) AS student_code, MAX(X.login_id) AS login_id, MAX(X.first_name) AS first_name,
                     MAX(X.last_name) AS last_name, MAX(X.full_name) AS full_name, MAX(X.dob) AS dob, MAX(X.age) AS age,
                     MAX(X.gender) AS gender, MAX(X.student_phone) AS student_phone, MAX(X.student_status) AS student_status,
                     MAX(X.date_joined) AS date_joined, MAX(X.grade_level) AS grade_level,
                     MAX(X.parent_name) AS parent_name, MAX(X.parent_email) AS parent_email, MAX(X.parent_phone) AS parent_phone,
                     MAX(X.emergency_contact) AS emergency_contact,
                     GROUP_CONCAT(DISTINCT X.location ORDER BY X.location SEPARATOR ', ') AS location,
                     GROUP_CONCAT(DISTINCT X.semester ORDER BY X.semester SEPARATOR ', ') AS semester,
                     MIN(X.sem_start) AS sem_start, MAX(X.sem_end) AS sem_end,
                     GROUP_CONCAT(DISTINCT X.class_name ORDER BY X.class_name SEPARATOR ', ') AS class_name,
                     MIN(X.class_start) AS class_start, MAX(X.class_end) AS class_end,
                     GROUP_CONCAT(DISTINCT TRIM(TIME_FORMAT(X.class_start_time, '%l:%i %p')) ORDER BY X.class_start_time SEPARATOR ', ') AS class_start_time,
                     GROUP_CONCAT(DISTINCT TRIM(TIME_FORMAT(X.class_end_time, '%l:%i %p')) ORDER BY X.class_end_time SEPARATOR ', ') AS class_end_time,
                     MIN(X.class_start_time) AS class_start_time_sort, MIN(X.class_end_time) AS class_end_time_sort,
                     COUNT(*) AS enr_count,
                     GROUP_CONCAT(DISTINCT X.enr_status ORDER BY X.enr_status SEPARATOR ', ') AS enr_status,
                     MIN(X.enrolled_at) AS enrolled_at,
                     GROUP_CONCAT(DISTINCT X.teacher ORDER BY X.teacher SEPARATOR ', ') AS teacher,
                     SUM(X.class_fee) AS class_fee, SUM(X.extra_charges) AS extra_charges,
                     GROUP_CONCAT(DISTINCT $discTxt ORDER BY X.discount SEPARATOR ', ') AS discount_txt,
                     SUM(X.inv_count) AS inv_count, SUM(X.payable) AS payable, SUM(X.paid) AS paid, SUM(X.balance) AS balance,
                     SUM(X.overdue_n) AS overdue_n, MIN(X.next_due) AS next_due,
                     GROUP_CONCAT(X.invoices ORDER BY X.enrollment_id SEPARATOR ', ') AS invoices,
                     MAX(X.last_pay_key) AS last_pay_key, SUM(X.pending_verification) AS pending_verification,
                     SUM(X.sessions) AS sessions, SUM(X.attended) AS attended, SUM(X.counted) AS counted, SUM(X.absent) AS absent,
                     MAX(X.last_attendance) AS last_attendance
              FROM ($E) X GROUP BY X.student_id";
        // Invoices that cannot be attributed to a current enrollment (products, events, manual, or the
        // enrollment was removed). Informational only — never mixed into the enrollment-linked totals.
        $oth = "SELECT o.student_id, SUM(GREATEST(COALESCE(o.due_amount, 0), 0)) AS other_outstanding
                FROM nato_orders o LEFT JOIN nato_enrollments oe ON oe.id = o.enrollment_id
                WHERE o.tenant_id = ? AND o.status NOT IN ('cancelled','refunded') AND (o.enrollment_id IS NULL OR oe.id IS NULL)
                GROUP BY o.student_id";
        $R = "SELECT X.*, $statusExpr AS payment_status, COALESCE(oth.other_outstanding, 0) AS other_outstanding,
                     lp.method AS payment_method, lp.payment_type, lp.transaction_ref AS payment_ref, lp.paid_at AS last_paid_at,
                     X.next_due AS due_date
              FROM ($G) X
              LEFT JOIN nato_payments lp ON lp.id = CAST(SUBSTRING_INDEX(X.last_pay_key, '|', -1) AS UNSIGNED) AND lp.tenant_id = ?
              LEFT JOIN ($oth) oth ON oth.student_id = X.student_id";
        return [$R, array_merge($Eb, [$t, $t])];
    }

    /** Free-text search over the visible identity / academic columns. */
    private function searchClause(string $q): array
    {
        $q = trim(mb_substr($q, 0, 100));
        if ($q === '') return ['', []];
        $like = '%' . $this->db->escapeLikeString($q) . '%';
        $cols = ['R.student_code', 'R.login_id', 'R.full_name', 'R.parent_name', 'R.parent_email', 'R.parent_phone',
                 'R.student_phone', 'R.class_name', 'R.location', 'R.semester', 'R.teacher', 'R.invoices', 'R.payment_status'];
        $parts = array_map(static fn ($c) => "$c LIKE ? ESCAPE '!'", $cols);
        return [' WHERE (' . implode(' OR ', $parts) . ')', array_fill(0, count($cols), $like)];
    }

    /**
     * Rows for screen or export.
     * @param array $opt  search, order_key, order_dir, start, length (length 0 = all, capped by $cap)
     */
    public function fetch(array $f, array $opt = [], int $cap = self::EXPORT_MAX): array
    {
        [$R, $b] = $this->relation($f);
        [$sw, $sb] = $this->searchClause((string) ($opt['search'] ?? ''));
        $cols = self::columns($f['view']);

        $key = (string) ($opt['order_key'] ?? 'full_name');
        if (!isset($cols[$key]) || !$cols[$key]['sortable']) $key = 'full_name';
        $sortExpr = match ($key) {
            'grade'          => 'R.grade_level',
            'class_start_time' => 'R.class_start_time_sort',
            'class_end_time'   => 'R.class_end_time_sort',
            'discount'       => 'R.discount_txt',
            'attendance_pct' => 'CASE WHEN R.counted > 0 THEN R.attended / R.counted END',
            default          => 'R.' . $key,
        };
        $dir = strtolower((string) ($opt['order_dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

        $start  = max(0, (int) ($opt['start'] ?? 0));
        $length = (int) ($opt['length'] ?? 0);
        $length = $length > 0 ? min($length, $cap) : $cap;

        $sql = "SELECT R.* FROM ($R) R $sw ORDER BY ($sortExpr IS NULL), $sortExpr $dir, R.full_name ASC, R.enrollment_id ASC LIMIT $length OFFSET $start";
        $q = $this->db->query($sql, array_merge($b, $sb));
        return $q ? $q->getResultArray() : [];
    }

    /** Totals over the SAME filtered (+ searched) relation as the rows. */
    public function summary(array $f, string $search = ''): array
    {
        [$R, $b] = $this->relation($f);
        [$sw, $sb] = $this->searchClause($search);
        $enr = $f['view'] === 'student' ? 'SUM(R.enr_count)' : 'COUNT(*)';
        $sql = "SELECT COUNT(*) AS row_count, COUNT(DISTINCT R.student_id) AS students, $enr AS enrollments,
                       COALESCE(SUM(R.payable),0) AS payable, COALESCE(SUM(R.paid),0) AS paid, COALESCE(SUM(R.balance),0) AS balance,
                       COALESCE(SUM(R.pending_verification),0) AS pending_verification,
                       COALESCE(SUM(R.sessions),0) AS sessions, COALESCE(SUM(R.attended),0) AS attended, COALESCE(SUM(R.counted),0) AS counted
                FROM ($R) R $sw";
        $q = $this->db->query($sql, array_merge($b, $sb));
        $r = $q ? ($q->getRowArray() ?: []) : [];
        $sessions = (int) ($r['sessions'] ?? 0);
        return [
            'rows'                 => (int) ($r['row_count'] ?? 0),
            'students'             => (int) ($r['students'] ?? 0),
            'enrollments'          => (int) ($r['enrollments'] ?? 0),
            'payable'              => round((float) ($r['payable'] ?? 0), 2),
            'paid'                 => round((float) ($r['paid'] ?? 0), 2),
            'balance'              => round((float) ($r['balance'] ?? 0), 2),
            'pending_verification' => round((float) ($r['pending_verification'] ?? 0), 2),
            'attendance_pct'       => (int) ($r['counted'] ?? 0) > 0 ? round((int) $r['attended'] / (int) $r['counted'] * 100, 1) : null,
        ];
    }

    /** Row count before search (DataTables recordsTotal). */
    public function total(array $f): int
    {
        [$R, $b] = $this->relation($f);
        $q = $this->db->query("SELECT COUNT(*) AS n FROM ($R) R", $b);
        return $q ? (int) ($q->getRowArray()['n'] ?? 0) : 0;
    }

    // ══════════════════════════════════════════════════════════════════════
    //  Formatting
    // ══════════════════════════════════════════════════════════════════════

    /**
     * One output row. $mode 'display' → strings for the screen/print; 'raw' → numbers stay numeric
     * (money as float, pct as float) for CSV/XLSX.
     */
    public static function format(array $r, string $view, int $sn, string $mode = 'display'): array
    {
        helper('format');
        $d = static function ($v) {
            if (!$v || str_starts_with((string) $v, '0000')) return '';
            $ts = strtotime((string) $v);
            return $ts ? date('m/d/Y', $ts) : '';
        };
        $money = static fn ($v) => $mode === 'raw' ? round((float) $v, 2) : '$' . number_format((float) $v, 2);
        $sessions = (int) ($r['sessions'] ?? 0);
        $pct = (int) ($r['counted'] ?? 0) > 0 ? round((int) $r['attended'] / (int) $r['counted'] * 100, 1) : null;
        $methodLabels = ['cash' => 'Cash', 'cheque' => 'Check', 'bank_transfer' => 'Bank Transfer', 'zelle' => 'Zelle', 'venmo' => 'Venmo',
                         'upi' => 'UPI', 'card' => 'Card', 'stripe' => 'Card (Stripe)', 'paypal' => 'PayPal', 'razorpay' => 'Razorpay',
                         'payu' => 'PayU', 'telr' => 'Telr', 'other' => 'Other'];
        $grade = function_exists('grade_label') ? grade_label($r['grade_level'] ?? null, '') : (string) ($r['grade_level'] ?? '');

        $out = [
            'sn'                   => $sn,
            'student_code'         => (string) ($r['student_code'] ?? ''),
            'login_id'             => (string) ($r['login_id'] ?? ''),
            'first_name'           => (string) ($r['first_name'] ?? ''),
            'last_name'            => (string) ($r['last_name'] ?? ''),
            'full_name'            => (string) ($r['full_name'] ?? ''),
            'dob'                  => $d($r['dob'] ?? null),
            'age'                  => $r['age'] !== null && ($r['dob'] ?? null) ? (int) $r['age'] : '',
            'gender'               => ucfirst((string) ($r['gender'] ?? '')),
            'student_phone'        => (string) ($r['student_phone'] ?? ''),
            'student_status'       => ucfirst((string) ($r['student_status'] ?? '')),
            'date_joined'          => $d($r['date_joined'] ?? null),
            'parent_name'          => (string) ($r['parent_name'] ?? ''),
            'parent_email'         => (string) ($r['parent_email'] ?? ''),
            'parent_phone'         => (string) ($r['parent_phone'] ?? ''),
            'emergency_contact'    => (string) ($r['emergency_contact'] ?? ''),
            'location'             => (string) ($r['location'] ?? ''),
            'semester'             => (string) ($r['semester'] ?? ''),
            'sem_start'            => $d($r['sem_start'] ?? null),
            'sem_end'              => $d($r['sem_end'] ?? null),
            'class_name'           => (string) ($r['class_name'] ?? ''),
            'class_start'          => $d($r['class_start'] ?? null),
            'class_end'            => $d($r['class_end'] ?? null),
            'class_start_time'     => self::clock($r['class_start_time'] ?? null),
            'class_end_time'       => self::clock($r['class_end_time'] ?? null),
            'enr_count'            => (int) ($r['enr_count'] ?? 0),
            'enr_status'           => ucwords((string) ($r['enr_status'] ?? '')),
            'enrolled_at'          => $d($r['enrolled_at'] ?? null),
            'grade'                => $grade,
            'teacher'              => (string) ($r['teacher'] ?? ''),
            'class_fee'            => $money($r['class_fee'] ?? 0),
            'extra_charges'        => $money($r['extra_charges'] ?? 0),
            'discount'             => (string) ($r['discount_txt'] ?? ''),
            'payable'              => $money($r['payable'] ?? 0),
            'paid'                 => $money($r['paid'] ?? 0),
            'balance'              => $money($r['balance'] ?? 0),
            'pending_verification' => $money($r['pending_verification'] ?? 0),
            'payment_status'       => (string) ($r['payment_status'] ?? ''),
            'payment_method'       => $r['payment_method'] ? ($methodLabels[$r['payment_method']] ?? ucfirst((string) $r['payment_method'])) : '',
            'payment_type'         => ucfirst((string) ($r['payment_type'] ?? '')),
            'last_paid_at'         => $d($r['last_paid_at'] ?? null),
            'payment_ref'          => (string) ($r['payment_ref'] ?? ''),
            'due_date'             => $d($r['due_date'] ?? null),
            'invoices'             => (string) ($r['invoices'] ?? ''),
            'other_outstanding'    => $money($r['other_outstanding'] ?? 0),
            'sessions'             => $sessions,
            'attended'             => (int) ($r['attended'] ?? 0),
            'absent'               => (int) ($r['absent'] ?? 0),
            'attendance_pct'       => $pct === null ? ($mode === 'raw' ? '' : '—') : ($mode === 'raw' ? $pct : $pct . '%'),
            'last_attendance'      => $d($r['last_attendance'] ?? null),
        ];
        return array_intersect_key($out, self::columns($view));
    }

    /** Human-readable description of the applied filters (export headers). */
    /** "17:00:00" → "5:00 PM" (US); already-formatted lists (student view) pass through. */
    private static function clock($v): string
    {
        $v = trim((string) $v);
        if ($v === '') return '';
        return preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $v) ? date('g:i A', strtotime('2000-01-01 ' . $v)) : $v;
    }

    public function describeFilters(array $f): array
    {
        $name = fn (string $table, array $ids) => $ids
            ? implode(', ', array_column($this->db->table($table)->select('name')->where('tenant_id', $this->tenantId)
                ->whereIn('id', $ids)->orderBy('name')->get()->getResultArray(), 'name'))
            : 'All';
        $classes = 'All';
        if ($f['class_ids']) {
            $names = array_column($this->db->table('nato_classes')->select('name')->where('tenant_id', $this->tenantId)
                ->whereIn('id', $f['class_ids'])->orderBy('name')->get()->getResultArray(), 'name');
            $classes = implode(', ', $names);
        }
        return [
            'Status'          => self::STATUSES[$f['status']] ?? 'All',
            'Location(s)'     => $name('nato_locations', $f['location_ids']),
            'Semester(s)'     => $name('nato_semesters', $f['semester_ids']),
            'Class(es)'       => $classes,
            'View'            => self::VIEWS[$f['view']],
        ];
    }
}
