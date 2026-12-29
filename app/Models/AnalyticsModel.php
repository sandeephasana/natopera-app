<?php

namespace App\Models;

use App\Services\MetricRules;

use CodeIgniter\Model;

/**
 * AnalyticsModel — Phase 10 Reports & Analytics (Steps 33–35)
 *
 * Tenant-scoped aggregate queries for the school Reports & Analytics module:
 *  - Step 33 Student Reports  (age, gender, enrollment, attendance)
 *  - Step 34 Financial Reports (revenue, outstanding, monthly collections)
 *  - Step 35 Affiliate Reports (per child-affiliate revenue & students)
 */
class AnalyticsModel extends Model
{
    protected $table = 'nato_users';

    // ════════════════════════ STEP 33 — STUDENT REPORTS ════════════════════════

    /** Age buckets from nato_user_profiles.dob. */
    /**
     * @param int|null $semesterId V3.2.001 — optional, additive. Scopes to students
     *   holding an enrollment in that term (DISTINCT, since one student may have
     *   several). Null = unfiltered, as before.
     */
    public function getAgeDistribution(int $tenantId, ?int $semesterId = null): array
    {
        $b = $this->db->table('nato_students u')
            ->select($semesterId ? 'DISTINCT u.id, u.dob' : 'u.dob', false)
            ->where('u.tenant_id', $tenantId)
            ->where('u.status', 'active');
        if ($semesterId) {
            $b->join('nato_enrollments en', 'en.student_id = u.id')->where('en.semester_id', $semesterId);
        }
        $rows = $b->get()->getResultArray();

        $buckets = ['Under 8' => 0, '8–12' => 0, '13–17' => 0, '18–25' => 0, '26+' => 0, 'Unknown' => 0];
        $today = new \DateTime();
        foreach ($rows as $r) {
            if (empty($r['dob']) || $r['dob'] === '0000-00-00') { $buckets['Unknown']++; continue; }
            try {
                $age = (int) $today->diff(new \DateTime($r['dob']))->y;
            } catch (\Exception $e) { $buckets['Unknown']++; continue; }
            if     ($age < 8)  $buckets['Under 8']++;
            elseif ($age <= 12) $buckets['8–12']++;
            elseif ($age <= 17) $buckets['13–17']++;
            elseif ($age <= 25) $buckets['18–25']++;
            else                $buckets['26+']++;
        }
        return $buckets;
    }

    /** @param int|null $semesterId V3.2.001 — optional, additive (see getAgeDistribution). */
    public function getGenderDistribution(int $tenantId, ?int $semesterId = null): array
    {
        $b = $this->db->table('nato_students u')
            ->select('COALESCE(u.gender,"unknown") AS gender, COUNT(DISTINCT u.id) AS cnt', false)
            ->where('u.tenant_id', $tenantId)
            ->where('u.status', 'active');
        if ($semesterId) {
            $b->join('nato_enrollments en', 'en.student_id = u.id')->where('en.semester_id', $semesterId);
        }
        $rows = $b->groupBy('gender')->get()->getResultArray();

        $out = ['male' => 0, 'female' => 0, 'other' => 0, 'unknown' => 0];
        foreach ($rows as $r) {
            $g = strtolower($r['gender'] ?: 'unknown');
            if (!isset($out[$g])) $g = 'other';
            $out[$g] += (int) $r['cnt'];
        }
        return $out;
    }

    /** Active enrollments per class with capacity context. */
    /** @param int|null $semesterId V3.2.001 — optional, additive (classes carry semester_id directly). */
    public function getEnrollmentByClass(int $tenantId, ?int $semesterId = null): array
    {
        $b = $this->db->table('nato_classes c')
            ->select('c.name AS class_name, c.capacity,
                      sm.name AS semester_name,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id=c.id AND e.status="active") AS active_enrollments')
            ->join('nato_semesters sm', 'sm.id = c.semester_id', 'left')
            ->where('c.tenant_id', $tenantId);
        if ($semesterId) { $b->where('c.semester_id', $semesterId); }
        return $b->orderBy('active_enrollments', 'DESC')->get()->getResultArray();
    }

    /** @param int|null $semesterId V3.2.001 — optional, additive (enrollments carry semester_id directly). */
    public function getEnrollmentTotals(int $tenantId, ?int $semesterId = null): array
    {
        $b = $this->db->table('nato_enrollments')
            ->select('status, COUNT(*) AS cnt')
            ->where('tenant_id', $tenantId);
        if ($semesterId) { $b->where('semester_id', $semesterId); }
        $rows = $b->groupBy('status')->get()->getResultArray();
        $out = ['active' => 0, 'inactive' => 0, 'dropped' => 0, 'completed' => 0, 'total' => 0];
        foreach ($rows as $r) {
            $out[$r['status']] = (int) $r['cnt'];
            $out['total'] += (int) $r['cnt'];
        }
        return $out;
    }

    /** Attendance breakdown + per-class attendance % over a date range. */
    /**
     * @param int|null $semesterId V3.2.001 — optional, additive. Attendance reaches
     *   a semester through its class (nato_attendance.class_id → nato_classes).
     *   The present/late "attended" rule below is unchanged.
     */
    public function getAttendanceSummary(int $tenantId, string $from, string $to, ?int $semesterId = null): array
    {
        $b = $this->db->table('nato_attendance a')
            ->select('a.status, COUNT(*) AS cnt')
            ->where('a.tenant_id', $tenantId)
            ->where('a.attended_date >=', $from)
            ->where('a.attended_date <=', $to);
        if ($semesterId) {
            $b->join('nato_classes c', 'c.id = a.class_id')->where('c.semester_id', $semesterId);
        }
        $rows = $b->groupBy('a.status')->get()->getResultArray();

        $out = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'total' => 0];
        foreach ($rows as $r) {
            $out[$r['status']] = (int) $r['cnt'];
            $out['total'] += (int) $r['cnt'];
        }
        // MetricRules: late = attended, excused not counted; null when nothing counts.
        $out['rate'] = \App\Services\MetricRules::attendanceRate($out['present'], $out['late'], $out['absent'], $out['excused']);
        return $out;
    }

    /** @param int|null $semesterId V3.2.001 — optional, additive (attendance → class → semester). */
    public function getAttendanceByClass(int $tenantId, string $from, string $to, ?int $semesterId = null): array
    {
        $b = $this->db->table('nato_attendance a')
            ->select('c.name AS class_name,
                      COUNT(*) AS total,
                      SUM(a.status="present") AS present,
                      SUM(a.status="late")    AS late,
                      SUM(a.status="absent")  AS absent,
                      SUM(a.status="excused") AS excused,
                      ' . \App\Services\MetricRules::rateSql('a.status') . ' AS rate')
            ->join('nato_classes c', 'c.id = a.class_id', 'left')
            ->where('a.tenant_id', $tenantId)
            ->where('a.attended_date >=', $from)
            ->where('a.attended_date <=', $to);
        if ($semesterId) { $b->where('c.semester_id', $semesterId); }
        return $b->groupBy('a.class_id')
            ->orderBy('rate', 'DESC')
            ->get()->getResultArray();
    }

    // ════════════════════════ STEP 34 — FINANCIAL REPORTS ═══════════════════════

    /**
     * @param int|null $semesterId V3.2.000 — optional, additive. Scopes via the
     *   enrollment path (nato_orders has no semester column). Null = unfiltered,
     *   byte-identical for every pre-V3.2.000 caller. Also collapsed from five
     *   separate aggregate queries to two; all six returned keys keep their exact
     *   former definitions.
     */
    /**
     * V5.9.000 — Finance / School Reports / BI headline money. Every figure now
     * comes from the metric OWNER (MetricRules):
     *   billed      = InvoiceModel::getStats total_billed (cancelled/refunded excluded)
     *   collected   = PaymentModel::getStats collected (completed payment transactions)
     *   outstanding = InvoiceModel::getOutstandingTotals (balance > 0, all students)
     *   overdue     = InvoiceModel::getStats overdue_amount (overdue with a balance)
     *   rate        = InvoiceModel::getStats collection_rate (payments ÷ billed)
     * Keys are unchanged so every view keeps working.
     */
    public function getRevenueSummary(int $tenantId, ?int $semesterId = null): array
    {
        $inv   = new InvoiceModel();
        $st    = $inv->getStats($tenantId, $semesterId);
        $pay   = (new PaymentModel())->getStats($tenantId, $semesterId);
        $out   = $inv->getOutstandingTotals($tenantId, $semesterId);

        return [
            'billed'      => (float) $st['total_billed'],
            'collected'   => (float) $pay['collected'],
            'outstanding' => (float) $out['amount'],
            'overdue'     => (float) $st['overdue_amount'],
            'month'       => (float) $pay['month_collected'],
            'rate'        => (float) $st['collection_rate'],
        ];
    }

    /**
     * V5.9.000 — like-for-like collections comparison (MetricRules: equal periods).
     *   mtd      = this month, day 1 → today
     *   prev_mtd = last month, day 1 → the same day number (capped at its length)
     *   last_full / prior_full = the last two COMPLETE months
     * Completed payments only, optional semester scope (payment → order → enrollment).
     */
    public function getCollectionsComparison(int $tenantId, ?int $semesterId = null, ?string $today = null): array
    {
        $t        = strtotime($today ?? date('Y-m-d'));
        $day      = (int) date('j', $t);
        $mStart   = date('Y-m-01', $t);
        $pStart   = date('Y-m-01', strtotime($mStart . ' -1 month'));
        $pDays    = (int) date('t', strtotime($pStart));
        $pEnd     = date('Y-m-d', strtotime($pStart . ' +' . (min($day, $pDays) - 1) . ' days'));
        $ppStart  = date('Y-m-01', strtotime($mStart . ' -2 months'));

        $sum = function (string $from, string $to) use ($tenantId, $semesterId): float {
            $b = $this->db->table('nato_payments p')->select('COALESCE(SUM(p.amount),0) AS s')
                ->where('p.tenant_id', $tenantId)->where('p.status', MetricRules::COLLECTED_PAYMENT_STATUS)
                ->where('p.paid_at >=', $from . ' 00:00:00')->where('p.paid_at <=', $to . ' 23:59:59');
            if ($semesterId) {
                $b->join('nato_orders o', 'o.id = p.order_id')
                  ->join('nato_enrollments e', 'e.id = o.enrollment_id')->where('e.semester_id', $semesterId);
            }
            return (float) ($b->get()->getRow()->s ?? 0);
        };

        return [
            'mtd'        => ['from' => $mStart,  'to' => date('Y-m-d', $t), 'total' => $sum($mStart, date('Y-m-d', $t))],
            'prev_mtd'   => ['from' => $pStart,  'to' => $pEnd,             'total' => $sum($pStart, $pEnd)],
            'last_full'  => ['from' => $pStart,  'to' => date('Y-m-t', strtotime($pStart)),  'total' => $sum($pStart, date('Y-m-t', strtotime($pStart)))],
            'prior_full' => ['from' => $ppStart, 'to' => date('Y-m-t', strtotime($ppStart)), 'total' => $sum($ppStart, date('Y-m-t', strtotime($ppStart)))],
        ];
    }

    /**
     * V5.9.503 — the individual payments behind one getCollectionsComparison()
     * period, for the insight logic page. SAME filters as its $sum closure
     * (tenant, MetricRules::COLLECTED_PAYMENT_STATUS, paid_at day range, and —
     * only when a semester is selected — payment → order → enrollment.semester),
     * so these rows always add up to that period's total. Read-only.
     */
    public function getCollectionsInRange(int $tenantId, ?int $semesterId, string $from, string $to): array
    {
        $b = $this->db->table('nato_payments p')
            ->select("p.id, p.amount, p.method, p.payment_type, p.paid_at, p.order_id,
                      o.bill_id, COALESCE(NULLIF(o.invoice_type,''),'unspecified') AS invoice_type,
                      CONCAT(s.first_name,' ',s.last_name) AS student_name", false)
            ->where('p.tenant_id', $tenantId)->where('p.status', MetricRules::COLLECTED_PAYMENT_STATUS)
            ->where('p.paid_at >=', $from . ' 00:00:00')->where('p.paid_at <=', $to . ' 23:59:59');
        if ($semesterId) {
            $b->join('nato_orders o', 'o.id = p.order_id')
              ->join('nato_enrollments e', 'e.id = o.enrollment_id')->where('e.semester_id', $semesterId);
        } else {
            $b->join('nato_orders o', 'o.id = p.order_id', 'left');
        }
        $b->join('nato_students s', 's.id = COALESCE(p.student_id, o.student_id)', 'left', false);
        return $b->orderBy('p.paid_at', 'DESC')->get()->getResultArray();
    }

    /** Collections per month (completed payments) for the last N months. */
    public function getMonthlyCollections(int $tenantId, int $months = 12, ?int $semesterId = null): array
    {
        // V3.2.000 — optional semester scope via payment → order → enrollment.
        $b = $this->db->table('nato_payments p')
            ->select("DATE_FORMAT(p.paid_at,'%Y-%m') AS ym, SUM(p.amount) AS total")
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'completed')
            ->where('p.paid_at >=', date('Y-m-01', strtotime("-" . ($months - 1) . " months")) . ' 00:00:00');
        if ($semesterId) {
            $b->join('nato_orders o', 'o.id = p.order_id')
              ->join('nato_enrollments e', 'e.id = o.enrollment_id')->where('e.semester_id', $semesterId);
        }
        $rows = $b->groupBy('ym')->get()->getResultArray();

        $map = [];
        foreach ($rows as $r) $map[$r['ym']] = (float) $r['total'];

        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-{$i} months"));
            $series[] = ['label' => date('M y', strtotime($ym . '-01')), 'value' => $map[$ym] ?? 0.0, 'ym' => $ym];
        }
        return $series;
    }

    /**
     * Revenue split by invoice type.
     * V5.9.000 — collected = completed payments on each invoice (not paid_amount);
     * billed = payable; due = balances still owed (outstanding statuses, > 0).
     * Cancelled/refunded invoices are not billed. Blank type → 'unspecified'.
     */
    public function getRevenueByType(int $tenantId, ?int $semesterId = null): array
    {
        $b = $this->db->table('nato_orders o')
            ->select("COALESCE(NULLIF(o.invoice_type,''),'unspecified') AS invoice_type,
                      SUM(" . InvoiceModel::paymentsOnOrderSql('o') . ") AS collected,
                      SUM(CASE WHEN o.status IN('pending','partial','overdue') AND o.due_amount > 0 THEN o.due_amount ELSE 0 END) AS due,
                      SUM(o.payable_amount) AS billed, COUNT(*) AS cnt", false)
            ->where('o.tenant_id', $tenantId)
            ->whereNotIn('o.status', MetricRules::NOT_BILLED_STATUSES);
        if ($semesterId) {
            $b->join('nato_enrollments e', 'e.id = o.enrollment_id')->where('e.semester_id', $semesterId);
        }
        return $b->groupBy("COALESCE(NULLIF(o.invoice_type,''),'unspecified')", false)->orderBy('collected', 'DESC')->get()->getResultArray();
    }

    /** Top outstanding balances by student. */
    public function getTopOutstanding(int $tenantId, int $limit = 8, ?int $semesterId = null): array
    {
        $b = $this->db->table('nato_orders o')
            ->select('o.student_id, CONCAT(u.first_name," ",u.last_name) AS student_name,
                      SUM(o.due_amount) AS due, COUNT(*) AS invoices')
            ->join('nato_students u', 'u.id = o.student_id', 'left')
            ->where('o.tenant_id', $tenantId)
            ->whereIn('o.status', InvoiceModel::OUTSTANDING_STATUSES)
            ->where('o.due_amount >', 0);   // V5.9.000 — same rule as getOutstandingTotals
        if ($semesterId) {
            $b->join('nato_enrollments e', 'e.id = o.enrollment_id')->where('e.semester_id', $semesterId);
        }
        return $b->groupBy('o.student_id')
            ->having('due >', 0)
            ->orderBy('due', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    // ════════════════════ STEP 33b — ACADEMIC REPORTS ══════════════════════════
    //
    // Per-semester / per-class / per-teacher reports. Revenue is attributed to a
    // class via nato_orders.enrollment_id → enrollment → class (orders without an
    // enrollment, e.g. memberships, are not class-attributable and are excluded).

    public function getSemesterReports(int $tenantId): array
    {
        $sql = "
            SELECT s.id, s.name, s.status, s.start_date, s.end_date,
              (SELECT COUNT(*) FROM nato_classes c WHERE c.semester_id = s.id) AS class_count,
              /* V5.9.000: students per semester = the ENROLLMENT's semester (app-wide rule
                 for students and money); classes and attendance stay on the class's semester. */
              (SELECT COUNT(DISTINCT e.student_id) FROM nato_enrollments e WHERE e.semester_id = s.id) AS total_students,
              (SELECT COUNT(DISTINCT e.student_id) FROM nato_enrollments e WHERE e.semester_id = s.id AND e.status = 'active') AS active_students,
              (SELECT " . \App\Services\MetricRules::rateSql('a.status') . " FROM nato_attendance a
                 JOIN nato_classes c ON c.id = a.class_id WHERE c.semester_id = s.id) AS att_rate,
              (SELECT COALESCE(SUM(p.amount),0) FROM nato_payments p
                 JOIN nato_orders o ON o.id = p.order_id
                 JOIN nato_enrollments e ON e.id = o.enrollment_id
                 WHERE e.semester_id = s.id AND p.status = 'completed') AS collected,
              (SELECT COALESCE(SUM(o.due_amount),0) FROM nato_orders o
                 JOIN nato_enrollments e ON e.id = o.enrollment_id
                 WHERE e.semester_id = s.id AND o.status IN('pending','partial','overdue') AND o.due_amount > 0) AS outstanding
            FROM nato_semesters s
            WHERE s.tenant_id = ?
            ORDER BY s.priority ASC, s.start_date DESC";
        return $this->db->query($sql, [$tenantId])->getResultArray();
    }

    /** @param int|null $semesterId V3.2.001 — optional, additive; cast to int, never interpolated raw. */
    public function getClassReports(int $tenantId, ?int $semesterId = null): array
    {
        $sql = "
            SELECT c.id, c.name, c.capacity, c.class_fee,
              sm.name AS semester_name,
              CONCAT(t.first_name,' ',t.last_name) AS teacher_name,
              (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id AND e.status = 'active') AS active_enrollments,
              (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id) AS total_enrollments,
              (SELECT " . \App\Services\MetricRules::rateSql('a.status') . "
                 FROM nato_attendance a WHERE a.class_id = c.id) AS att_rate,
              (SELECT COALESCE(SUM(p.amount),0) FROM nato_payments p
                 JOIN nato_orders o ON o.id = p.order_id
                 JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.class_id = c.id AND p.status = 'completed') AS collected,
              (SELECT COALESCE(SUM(o.due_amount),0) FROM nato_orders o
                 JOIN nato_enrollments e ON e.id = o.enrollment_id
                 WHERE e.class_id = c.id AND o.status IN('pending','partial','overdue') AND o.due_amount > 0) AS outstanding
            FROM nato_classes c
            LEFT JOIN nato_semesters sm ON sm.id = c.semester_id
            LEFT JOIN nato_users t ON t.id = c.teacher_id
            WHERE c.tenant_id = ?" . ($semesterId ? ' AND c.semester_id = ' . (int) $semesterId : '') . "
            ORDER BY sm.priority ASC, c.name ASC";
        return $this->db->query($sql, [$tenantId])->getResultArray();
    }

    public function getTeacherReports(int $tenantId): array
    {
        $sql = "
            SELECT t.id, CONCAT(t.first_name,' ',t.last_name) AS teacher_name, t.role, t.avatar, t.email,
              (SELECT COUNT(*) FROM nato_classes c WHERE c.teacher_id = t.id) AS classes_conducted,
              (SELECT COUNT(*) FROM nato_classes c WHERE c.teacher_id = t.id AND c.status = 'active') AS active_classes,
              (SELECT COUNT(DISTINCT e.student_id) FROM nato_enrollments e
                 JOIN nato_classes c ON c.id = e.class_id WHERE c.teacher_id = t.id AND e.status = 'active') AS students_assigned,
              (SELECT " . \App\Services\MetricRules::rateSql('a.status') . " FROM nato_attendance a
                 JOIN nato_classes c ON c.id = a.class_id WHERE c.teacher_id = t.id) AS att_rate
            FROM nato_users t
            WHERE t.tenant_id = ? AND t.role IN('teacher','asst_teacher') AND t.status = 'active'
            ORDER BY classes_conducted DESC, teacher_name ASC";
        return $this->db->query($sql, [$tenantId])->getResultArray();
    }

    // ════════════════════ COMPARATIVE ANALYTICS (year-over-year) ════════════════

    private function pctGrowth(float $curr, float $prev): ?float
    {
        if ($prev <= 0) return $curr > 0 ? 100.0 : null;
        return round(($curr - $prev) / $prev * 100, 1);
    }

    /** Collected revenue per calendar year (completed payments), with YoY growth. */
    public function getYearlyRevenue(int $tenantId, int $years = 5): array
    {
        $rows = $this->db->table('nato_payments')
            ->select("YEAR(paid_at) AS yr, SUM(amount) AS total")
            ->where('tenant_id', $tenantId)->where('status', 'completed')
            ->where('YEAR(paid_at) >=', (int) date('Y') - $years + 1)
            ->groupBy('yr')->get()->getResultArray();
        $map = [];
        foreach ($rows as $r) $map[(int) $r['yr']] = (float) $r['total'];

        $out = []; $prev = null;
        for ($y = (int) date('Y') - $years + 1; $y <= (int) date('Y'); $y++) {
            $val = $map[$y] ?? 0.0;
            $out[] = ['year' => $y, 'value' => $val, 'growth' => $prev === null ? null : $this->pctGrowth($val, $prev)];
            $prev = $val;
        }
        return $out;
    }

    /** New student registrations per year + cumulative total + YoY growth. */
    public function getYearlyStudentGrowth(int $tenantId, int $years = 5): array
    {
        $rows = $this->db->table('nato_students')
            ->select("YEAR(created_at) AS yr, COUNT(*) AS cnt")
            ->where('tenant_id', $tenantId)
            ->groupBy('yr')->get()->getResultArray();
        $byYear = [];
        foreach ($rows as $r) $byYear[(int) $r['yr']] = (int) $r['cnt'];

        $startYear = (int) date('Y') - $years + 1;
        // cumulative total registered before the window start
        $base = 0;
        foreach ($byYear as $yr => $cnt) if ($yr < $startYear) $base += $cnt;

        $out = []; $running = $base; $prevTotal = null;
        for ($y = $startYear; $y <= (int) date('Y'); $y++) {
            $new = $byYear[$y] ?? 0;
            $running += $new;
            $out[] = ['year' => $y, 'new' => $new, 'total' => $running,
                      'growth' => $prevTotal === null ? null : $this->pctGrowth($running, $prevTotal)];
            $prevTotal = $running;
        }
        return $out;
    }

    /** Attendance rate per year — MetricRules rule (late = attended, excused not counted; null = nothing counted). */
    public function getYearlyAttendance(int $tenantId, int $years = 5): array
    {
        $rows = $this->db->table('nato_attendance')
            ->select("YEAR(attended_date) AS yr, COUNT(*) AS total, " . \App\Services\MetricRules::countedSql('status') . " AS counted, " . \App\Services\MetricRules::attendedSql('status') . " AS attended")
            ->where('tenant_id', $tenantId)
            ->where('YEAR(attended_date) >=', (int) date('Y') - $years + 1)
            ->groupBy('yr')->get()->getResultArray();
        $map = [];
        foreach ($rows as $r) $map[(int) $r['yr']] = ['total' => (int) $r['total'], 'counted' => (int) $r['counted'], 'attended' => (int) $r['attended']];

        $out = []; $prev = null;
        for ($y = (int) date('Y') - $years + 1; $y <= (int) date('Y'); $y++) {
            $t = $map[$y]['total'] ?? 0; $c = $map[$y]['counted'] ?? 0; $a = $map[$y]['attended'] ?? 0;
            $rate = $c > 0 ? round($a / $c * 100, 1) : null;
            $out[] = ['year' => $y, 'rate' => $rate, 'total' => $t, 'growth' => ($prev === null || $rate === null) ? null : round($rate - $prev, 1)];
            $prev = $rate;
        }
        return $out;
    }

    /** Headline current-vs-previous-year comparison cards. */
    public function getComparisonHeadline(int $tenantId): array
    {
        $rev = $this->getYearlyRevenue($tenantId, 2);
        // V5.9.000 — equal periods: this year to date vs the SAME dates last year
        // (was a partial year compared with a full one).
        $ytd = function (int $year) use ($tenantId): float {
            $to = $year . date('-m-d');
            if (!checkdate((int) date('m'), (int) date('d'), $year)) { $to = $year . '-02-28'; }
            return (float) ($this->db->table('nato_payments')->select('COALESCE(SUM(amount),0) s')
                ->where('tenant_id', $tenantId)->where('status', 'completed')
                ->where('paid_at >=', $year . '-01-01 00:00:00')->where('paid_at <=', $to . ' 23:59:59')
                ->get()->getRow()->s ?? 0);
        };
        $cy = (int) date('Y');
        if (count($rev) === 2) {
            $curYtd = $ytd($cy); $prevYtd = $ytd($cy - 1);
            $rev[0]['value_full'] = $rev[0]['value'];
            $rev[0]['value']  = $prevYtd;
            $rev[0]['period'] = 'Jan 1 – ' . date('M j') . ', ' . ($cy - 1);
            $rev[1]['value']  = $curYtd;
            $rev[1]['period'] = 'Jan 1 – ' . date('M j') . ', ' . $cy;
            $rev[1]['growth'] = $this->pctGrowth($curYtd, $prevYtd);
        }
        $stu = $this->getYearlyStudentGrowth($tenantId, 2);
        $att = $this->getYearlyAttendance($tenantId, 2);
        $last = fn($a) => end($a) ?: [];
        $prev = fn($a) => $a[0] ?? [];
        return [
            'revenue' => ['curr' => $last($rev), 'prev' => $prev($rev)],
            'students'=> ['curr' => $last($stu), 'prev' => $prev($stu)],
            'attend'  => ['curr' => $last($att), 'prev' => $prev($att)],
        ];
    }

    /** Outstanding balance grouped by class. */
    public function getOutstandingByClass(int $tenantId, int $limit = 10): array
    {
        return $this->db->table('nato_orders o')
            ->select("COALESCE(c.name, 'No class') AS class_name, COALESCE(sm.name, '" . MetricRules::NO_SEMESTER_LABEL . "') AS semester_name, SUM(o.due_amount) AS due, COUNT(*) AS invoices", false)
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_classes c',     'c.id = e.class_id',      'left')
            ->join('nato_semesters sm',  'sm.id = e.semester_id',  'left')   // V5.9.000 — enrollment semester (app-wide scope)
            ->where('o.tenant_id', $tenantId)
            ->whereIn('o.status', InvoiceModel::OUTSTANDING_STATUSES)
            ->where('o.due_amount >', 0)
            ->groupBy('c.id')->having('due >', 0)
            ->orderBy('due', 'DESC')->limit($limit)
            ->get()->getResultArray();
    }

    /** Outstanding balance grouped by semester. */
    public function getOutstandingBySemester(int $tenantId): array
    {
        return $this->db->table('nato_orders o')
            ->select("COALESCE(sm.name, '" . MetricRules::NO_SEMESTER_LABEL . "') AS semester_name, SUM(o.due_amount) AS due, COUNT(*) AS invoices", false)
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_semesters sm',  'sm.id = e.semester_id',  'left')   // V5.9.000 — enrollment semester; none → "No Semester"
            ->where('o.tenant_id', $tenantId)
            ->whereIn('o.status', InvoiceModel::OUTSTANDING_STATUSES)
            ->where('o.due_amount >', 0)
            ->groupBy('sm.id')->having('due >', 0)
            ->orderBy('due', 'DESC')
            ->get()->getResultArray();
    }

    // ════════════════════════ STEP 35 — AFFILIATE REPORTS ═══════════════════════

    /** Per child-affiliate summary for a parent school. */
    /**
     * V6.1.000 — affiliate rollup for the Affiliate Reports tab.
     *
     * Rewritten from a per-affiliate loop that fired FIVE queries each (≈30 for
     * six affiliates) into a fixed set of grouped queries, so the cost no longer
     * scales with the number of affiliates.
     *
     * Semester scoping: student counts, class counts and student billing are
     * scoped to $semesterId through the SAME relationships the rest of the app
     * uses — nato_enrollments.semester_id for students, nato_classes.semester_id
     * for classes, and the order→enrolment→semester chain for money (never
     * created_at). Rental figures are partnership-level and are NOT semester
     * scoped; the view labels them as such rather than pretending otherwise.
     *
     * Money definitions are the app's existing ones: gross billed is
     * SUM(payable_amount) excluding cancelled/refunded; paid is SUM(paid_amount).
     */
    public function getAffiliateSummary(int $schoolId, ?int $semesterId = null): array
    {
        $affiliates = $this->db->table('nato_tenants')
            ->select('id, name, city, status, email')
            ->where('parent_tenant_id', $schoolId)
            ->where('type', 'affiliate')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        if (!$affiliates) {
            return [];
        }
        $ids = array_column($affiliates, 'id');
        $in  = implode(',', array_map('intval', $ids));

        $index = static function (array $rows, string $key = 'tenant_id'): array {
            $out = [];
            foreach ($rows as $r) { $out[(int) $r[$key]] = $r; }
            return $out;
        };

        // ── students (semester-scoped when a semester is selected) ──────────
        $students = $semesterId
            ? $index($this->db->query(
                // V6.2.000 — 'active' means BOTH the enrolment and the student
                // record are active: the same rule
                // AffiliateBillingCalculator::semesterStudents() bills on.
                "SELECT e.tenant_id,
                        COUNT(DISTINCT e.student_id) AS total,
                        COUNT(DISTINCT CASE WHEN s.status='active' AND e.status='active'
                                            THEN e.student_id END) AS active
                   FROM nato_enrollments e
                   JOIN nato_students s ON s.id = e.student_id
                  WHERE e.tenant_id IN ($in) AND e.semester_id = ?
                  GROUP BY e.tenant_id", [$semesterId])->getResultArray())
            : $index($this->db->query(
                "SELECT tenant_id, COUNT(*) AS total,
                        SUM(status='active') AS active
                   FROM nato_students WHERE tenant_id IN ($in) GROUP BY tenant_id")->getResultArray());

        // ── classes ────────────────────────────────────────────────────────
        $classSql = "SELECT tenant_id, COUNT(*) AS total FROM nato_classes
                      WHERE tenant_id IN ($in) AND status='active'"
                  . ($semesterId ? " AND semester_id = " . (int) $semesterId : '')
                  . " GROUP BY tenant_id";
        $classes = $index($this->db->query($classSql)->getResultArray());

        // ── staff (partnership-level: staff are not semester-bound) ─────────
        $staff = $index($this->db->query(
            "SELECT tenant_id, COUNT(*) AS total FROM nato_users
              WHERE tenant_id IN ($in) AND status='active'
                AND role IN ('teacher','asst_teacher','affiliate_admin','staff')
              GROUP BY tenant_id")->getResultArray());

        // ── student billing (order → enrolment → semester) ──────────────────
        $moneySql = "SELECT o.tenant_id,
                            SUM(o.payable_amount) AS billed,
                            SUM(" . \App\Models\InvoiceModel::paymentsOnOrderSql('o') . ")    AS paid,   /* V5.9.000 — completed payments (MetricRules #2) */
                            SUM(CASE WHEN o.status IN('pending','partial','overdue') AND o.due_amount > 0 THEN o.due_amount ELSE 0 END) AS pending,
                            SUM(o.status='overdue' AND o.due_amount > 0) AS overdue_count
                       FROM nato_orders o "
                  . ($semesterId ? "JOIN nato_enrollments e ON e.id = o.enrollment_id AND e.semester_id = " . (int) $semesterId . " " : '')
                  . "WHERE o.tenant_id IN ($in) AND o.status NOT IN('cancelled','refunded')
                      GROUP BY o.tenant_id";
        $money = $index($this->db->query($moneySql)->getResultArray());

        // ── rental billing (partnership-level, not semester scoped) ─────────
        $rental = $index($this->db->query(
            "SELECT affiliate_id AS tenant_id,
                    SUM(CASE WHEN status='paid' THEN amount ELSE 0 END) AS paid,
                    SUM(CASE WHEN status IN('pending','disputed') THEN amount ELSE 0 END) AS pending,
                    SUM(amount) AS total
               FROM nato_rental_payments
              WHERE school_id = ? AND affiliate_id IN ($in)
              GROUP BY affiliate_id", [$schoolId])->getResultArray());

        // ── what the SCHOOL bills the affiliate ────────────────────────────
        $affBill = $index($this->db->query(
            "SELECT affiliate_id AS tenant_id,
                    COUNT(*) AS invoices,
                    SUM(total_amount) AS billed,
                    SUM(amount_paid)  AS paid
               FROM nato_affiliate_billing_invoices
              WHERE tenant_id = ? AND affiliate_id IN ($in) AND status <> 'cancelled'
              GROUP BY affiliate_id", [$schoolId])->getResultArray());

        foreach ($affiliates as &$a) {
            $id = (int) $a['id'];
            $a['students']        = (int)   ($students[$id]['total']   ?? 0);
            $a['students_active'] = (int)   ($students[$id]['active']  ?? 0);
            $a['classes']         = (int)   ($classes[$id]['total']    ?? 0);
            $a['teachers']        = (int)   ($staff[$id]['total']      ?? 0);
            $a['billed']          = (float) ($money[$id]['billed']     ?? 0);
            $a['paid']            = (float) ($money[$id]['paid']       ?? 0);
            $a['pending']         = (float) ($money[$id]['pending']    ?? 0);
            $a['overdue_count']   = (int)   ($money[$id]['overdue_count'] ?? 0);
            $a['rental_paid']     = (float) ($rental[$id]['paid']      ?? 0);
            $a['rental_pending']  = (float) ($rental[$id]['pending']   ?? 0);
            $a['rental_total']    = (float) ($rental[$id]['total']     ?? 0);
            $a['total_revenue']   = round($a['billed'] + $a['rental_total'], 2);
            $a['aff_invoices']    = (int)   ($affBill[$id]['invoices'] ?? 0);
            $a['aff_billed']      = (float) ($affBill[$id]['billed']   ?? 0);
            $a['aff_paid']        = (float) ($affBill[$id]['paid']     ?? 0);
            $a['aff_outstanding'] = round($a['aff_billed'] - $a['aff_paid'], 2);
            // Kept for backward compatibility with the previous view fields.
            $a['revenue_paid']    = $a['rental_paid'];
            $a['revenue_pending'] = $a['rental_pending'];
        }
        unset($a);

        return $affiliates;
    }

    public function getAffiliateTotals(int $schoolId): array
    {
        $aff = $this->getAffiliateSummary($schoolId);
        $t = ['affiliates' => count($aff), 'students' => 0, 'teachers' => 0, 'classes' => 0, 'revenue_paid' => 0.0, 'revenue_pending' => 0.0];
        foreach ($aff as $a) {
            $t['students']        += $a['students'];
            $t['teachers']        += $a['teachers'];
            $t['classes']         += $a['classes'];
            $t['revenue_paid']    += $a['revenue_paid'];
            $t['revenue_pending'] += $a['revenue_pending'];
        }
        return $t;
    }
}
