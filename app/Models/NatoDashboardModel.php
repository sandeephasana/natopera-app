<?php

namespace App\Models;

use CodeIgniter\Model;

class NatoDashboardModel extends Model
{
    // ── Platform-level stats (super_admin) ──────────────────────────────

    public function getPlatformStats(): array
    {
        $db = $this->db;

        // Trial = on a free (price_monthly=0) plan
        $trialSchools    = (int)($db->query("SELECT COUNT(*) cnt FROM nato_tenants t JOIN nato_plans p ON p.id=t.plan_id WHERE t.type='school' AND p.price_monthly=0")->getRow()->cnt ?? 0);
        $trialAffiliates = (int)($db->query("SELECT COUNT(*) cnt FROM nato_tenants t JOIN nato_plans p ON p.id=t.plan_id WHERE t.type='affiliate' AND p.price_monthly=0")->getRow()->cnt ?? 0);

        // MRR: monthly subs full amount + yearly subs prorated to monthly
        $mrr = (float)($db->query("SELECT COALESCE(SUM(CASE WHEN billing_cycle='monthly' THEN amount_paid WHEN billing_cycle='yearly' THEN amount_paid/12 ELSE 0 END),0) AS mrr FROM nato_subscriptions WHERE status='active'")->getRow()->mrr ?? 0);
        $arr = $mrr * 12;

        // New subscriptions this month
        $newSubsMonth = $db->table('nato_subscriptions')->where('started_at >=', date('Y-m-01 00:00:00'))->where('started_at <=', date('Y-m-t 23:59:59'))->countAllResults();

        // Upgrades/Downgrades this month from audit log
        $upgrades   = (int)($db->query("SELECT COUNT(*) cnt FROM nato_audit_logs WHERE action='subscription_changed' AND description LIKE '%upgrade%' AND created_at >= ?",[date('Y-m-01')])->getRow()->cnt ?? 0);
        $downgrades = (int)($db->query("SELECT COUNT(*) cnt FROM nato_audit_logs WHERE action='subscription_changed' AND description LIKE '%downgrade%' AND created_at >= ?",[date('Y-m-01')])->getRow()->cnt ?? 0);

        return [
            // Schools
            'total_schools'     => $db->table('nato_tenants')->where('type','school')->countAllResults(),
            'active_schools'    => $db->table('nato_tenants')->where('type','school')->where('status','active')->countAllResults(),
            'trial_schools'     => $trialSchools,
            'suspended_schools' => $db->table('nato_tenants')->where('type','school')->where('status','suspended')->countAllResults(),
            // Affiliates (exclude rental affiliates)
            'total_affiliates'     => $db->table('nato_tenants')->where('type','affiliate')->where('is_rental',0)->countAllResults(),
            'active_affiliates'    => $db->table('nato_tenants')->where('type','affiliate')->where('is_rental',0)->where('status','active')->countAllResults(),
            'trial_affiliates'     => $trialAffiliates,
            'suspended_affiliates' => $db->table('nato_tenants')->where('type','affiliate')->where('is_rental',0)->where('status','suspended')->countAllResults(),
            // Subscriptions
            'active_subs'    => $db->table('nato_subscriptions')->where('status','active')->countAllResults(),
            'expired_subs'   => $db->table('nato_subscriptions')->where('status','expired')->countAllResults(),
            'renewals_due'   => $db->table('nato_subscriptions')->where('status','active')->where('expires_at <=', date('Y-m-d', strtotime('+30 days')))->where('expires_at IS NOT NULL', null, false)->countAllResults(),
            'new_subs_month' => $newSubsMonth,
            // Revenue
            'mrr'        => $mrr,
            'arr'        => $arr,
            'upgrades'   => $upgrades,
            'downgrades' => $downgrades,
            // Legacy keys kept for backward compat
            'total_rental_aff' => $db->table('nato_tenants')->where('type','affiliate')->where('is_rental',1)->countAllResults(),
            'revenue_month'    => (float)($db->table('nato_subscriptions')->select('COALESCE(SUM(amount_paid),0) AS total')->where('started_at >=', date('Y-m-01 00:00:00'))->where('started_at <=', date('Y-m-t 23:59:59'))->get()->getRow()->total ?? 0),
            'revenue_total'    => (float)($db->table('nato_subscriptions')->select('COALESCE(SUM(amount_paid),0) AS total')->get()->getRow()->total ?? 0),
        ];
    }

    public function getSubscriptionGrowth(int $months = 12): array
    {
        return $this->db->query("
            SELECT DATE_FORMAT(started_at,'%b %Y') AS label,
                   DATE_FORMAT(started_at,'%Y-%m') AS period,
                   COUNT(*) AS total
            FROM nato_subscriptions
            WHERE started_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY period, label
            ORDER BY period ASC
        ", [$months])->getResultArray();
    }

    public function getAffiliateGrowth(int $months = 12): array
    {
        return $this->db->query("
            SELECT DATE_FORMAT(created_at,'%b %Y') AS label,
                   DATE_FORMAT(created_at,'%Y-%m') AS period,
                   COUNT(*) AS total
            FROM nato_tenants
            WHERE type='affiliate' AND is_rental=0
              AND created_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY period, label
            ORDER BY period ASC
        ", [$months])->getResultArray();
    }

    public function getActiveVsExpired(): array
    {
        $db = $this->db;
        return [
            'active'    => $db->table('nato_subscriptions')->where('status','active')->countAllResults(),
            'expired'   => $db->table('nato_subscriptions')->where('status','expired')->countAllResults(),
            'cancelled' => $db->table('nato_subscriptions')->where('status','cancelled')->countAllResults(),
        ];
    }

    public function getMonthlyRevenue(int $months = 12): array
    {
        $rows = $this->db->query("
            SELECT DATE_FORMAT(started_at,'%b %Y') AS label,
                   DATE_FORMAT(started_at,'%Y-%m') AS period,
                   COALESCE(SUM(amount_paid),0)    AS total
            FROM nato_subscriptions
            WHERE started_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY period, label
            ORDER BY period ASC
        ", [$months])->getResultArray();
        return $rows;
    }

    public function getSchoolGrowth(int $months = 12): array
    {
        return $this->db->query("
            SELECT DATE_FORMAT(created_at,'%b %Y') AS label,
                   DATE_FORMAT(created_at,'%Y-%m') AS period,
                   COUNT(*) AS total
            FROM nato_tenants
            WHERE type = 'school'
              AND created_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY period, label
            ORDER BY period ASC
        ", [$months])->getResultArray();
    }

    public function getStudentGrowth(int $months = 12): array
    {
        return $this->db->query("
            SELECT DATE_FORMAT(created_at,'%b %Y') AS label,
                   DATE_FORMAT(created_at,'%Y-%m') AS period,
                   COUNT(*) AS total
            FROM nato_students
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY period, label
            ORDER BY period ASC
        ", [$months])->getResultArray();
    }

    public function getRecentSchools(int $limit = 6): array
    {
        return $this->db->table('nato_tenants t')
            ->select('t.id, t.name, t.email, t.logo, t.status, t.created_at,
                      p.name AS plan_name,
                      (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status="active") AS student_count')
            ->join('nato_plans p', 'p.id = t.plan_id', 'left')
            ->where('t.type', 'school')
            ->orderBy('t.created_at', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    public function getTenantPeopleBreakdown(): array
    {
        return $this->db->query("
            SELECT
                t.id, t.name, t.type, t.status,
                (SELECT COUNT(*) FROM nato_students s WHERE s.tenant_id = t.id AND s.status = 'active') AS students,
                (SELECT COUNT(*) FROM nato_users u WHERE u.tenant_id = t.id AND u.role IN ('teacher','asst_teacher') AND u.status = 'active') AS teachers
            FROM nato_tenants t
            WHERE t.status = 'active'
            ORDER BY t.type ASC, t.name ASC
        ")->getResultArray();
    }

    public function getPlanDistribution(): array
    {
        return $this->db->query("
            SELECT p.name AS plan_name, COUNT(t.id) AS tenant_count
            FROM nato_tenants t
            JOIN nato_plans p ON p.id = t.plan_id
            WHERE t.type = 'school' AND t.status = 'active'
            GROUP BY p.id, p.name
            ORDER BY tenant_count DESC
        ")->getResultArray();
    }

    // ── School-level stats (school_admin) ───────────────────────────────

    /**
     * @param int|null $semesterId V2.1.001 — optional, additive. When given,
     *   scopes total_classes/fees_outstanding/att_today to that semester
     *   (via class/enrollment joins). total_students and total_teachers are
     *   NEVER filtered — they remain global counts regardless of $semesterId,
     *   per the dashboard's global-vs-semester widget split. Null (every
     *   pre-existing caller) is byte-identical to before.
     */
    public function getSchoolStats(int $tenantId, ?int $semesterId = null): array
    {
        $db = $this->db;
        // V5.9.000 — active classes = ClassService derived lifecycle (dates +
        // status + archived), the same set the Classes page's Active tab lists.
        $classSummary = (new \App\Services\ClassService())->activeSummary($tenantId, $semesterId);

        // Outstanding dues — same definition (and same query) as the Outstanding
        // invoice list on admin/invoices?status=outstanding, so the KPI a school
        // admin clicks and the list it opens always agree.
        $feesOutstanding = (new InvoiceModel())->getOutstandingTotals($tenantId, $semesterId)['amount'];

        $attQ = $db->table('nato_attendance a')->where('a.tenant_id',$tenantId)->where('a.attended_date', date('Y-m-d'))->whereIn('a.status', \App\Services\MetricRules::ATTENDED_STATUSES);
        if ($semesterId) {
            $attQ->join('nato_classes c', 'c.id = a.class_id')->where('c.semester_id', $semesterId);
        }

        return [
            // V5.9.000 — archived people are excluded, exactly like the Students /
            // Teachers lists the KPIs link to.
            'total_students'  => $db->table('nato_students')->where('tenant_id',$tenantId)->where('status','active')->where('archived_at', null)->countAllResults(),
            'total_teachers'  => $db->table('nato_users')->where('tenant_id',$tenantId)->whereIn('role',['teacher','asst_teacher'])->where('status','active')->where('archived_at', null)->countAllResults(),
            'total_classes'   => $classSummary['count'],
            'upcoming_classes'=> $classSummary['upcoming'],   // V5.9.623
            'avg_class_size'  => $classSummary['avg_size'],
            'revenue_month'   => (float)($db->table('nato_payments p')->select('COALESCE(SUM(p.amount),0) AS total')->join('nato_orders o','o.id = p.order_id')->where('o.tenant_id',$tenantId)->where('p.status','completed')->where('MONTH(p.paid_at)', date('m'))->where('YEAR(p.paid_at)', date('Y'))->get()->getRow()->total ?? 0),
            'fees_outstanding'=> $feesOutstanding,
            'upcoming_events' => $db->table('nato_events')->where('tenant_id',$tenantId)->where('event_date >=', date('Y-m-d'))->whereIn('status',['planning','open'])->countAllResults(),
            'att_today'       => $attQ->countAllResults(),
        ];
    }

    /**
     * @param int|null $semesterId V2.1.001 — optional, additive. Scopes to
     *   attendance rows for classes in that semester. Null = unfiltered
     *   (unchanged from before — the only pre-existing caller, AffiliateReports,
     *   never passes this).
     */
    public function getSchoolAttendanceTrend(int $tenantId, int $days = 30, ?int $semesterId = null): array
    {
        $join = $semesterId ? 'JOIN nato_classes c ON c.id = a.class_id AND c.semester_id = ?' : '';
        $sql = "
            SELECT a.attended_date AS label,
                   SUM(a.status='present') AS present,
                   SUM(a.status='absent')  AS absent
            FROM nato_attendance a
            {$join}
            WHERE a.tenant_id = ?
              AND a.attended_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY a.attended_date
            ORDER BY a.attended_date ASC
        ";
        $params = $semesterId ? [$semesterId, $tenantId, $days] : [$tenantId, $days];
        return $this->db->query($sql, $params)->getResultArray();
    }

    /**
     * Attendance status breakdown (V2.1.001 — dashboard Attendance Summary card).
     *
     * V5.9.000 — the SAME rows and scope as the Attendance Summary page
     * (AttendanceComplianceService::statusTotals: non-archived classes, and for
     * "all semesters" non-archived semesters, dates up to today), plus
     * 'attendance_rate' by the MetricRules rule — so the card, the KPI and the
     * page it links to show one figure.
     */
    public function getAttendanceSummary(int $tenantId, ?int $semesterId = null): array
    {
        $row = (new \App\Services\AttendanceComplianceService())->statusTotals($tenantId, $semesterId);
        return [
            'attendance_rate' => $row['attendance_rate'],
            'present' => (int) ($row['present'] ?? 0),
            'absent'  => (int) ($row['absent'] ?? 0),
            'late'    => (int) ($row['late'] ?? 0),
            'excused' => (int) ($row['excused'] ?? 0),
        ];
    }

    /**
     * @param int|null $semesterId V2.1.001 — optional, additive. Enrollments
     *   already have their own semester_id column, so this filters directly.
     *   Null (every pre-existing caller) is unchanged.
     */
    public function getRecentEnrollments(int $tenantId, int $limit = 8, ?int $semesterId = null): array
    {
        $q = $this->db->table('nato_enrollments e')
            ->select('CONCAT(u.first_name," ",u.last_name) AS student_name, u.photo AS avatar,
                      c.name AS class_name, e.enrolled_at, e.status')
            ->join('nato_students u', 'u.id = e.student_id',  'left')
            ->join('nato_classes c', 'c.id = e.class_id',    'left')
            ->where('e.tenant_id', $tenantId);
        if ($semesterId) { $q->where('e.semester_id', $semesterId); }
        return $q->orderBy('e.enrolled_at', 'DESC')->limit($limit)->get()->getResultArray();
    }

    public function getPendingFees(int $tenantId, int $limit = 6): array
    {
        return $this->db->table('nato_orders o')
            ->select('CONCAT(u.first_name," ",u.last_name) AS student_name, o.due_amount, o.invoice_type, o.due_date, o.status')
            ->join('nato_students u', 'u.id = o.student_id', 'left')
            ->where('o.tenant_id', $tenantId)
            ->whereIn('o.status', ['overdue','pending'])
            ->orderBy('o.due_date', 'ASC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    // ── E012: Platform-wide people + activity ─────────────────────────────

    public function getPlatformPeopleStats(): array
    {
        $db = $this->db;
        return [
            'total_students' => (int) $db->table('nato_students')->where('status', 'active')->countAllResults(),
            'total_teachers' => (int) $db->table('nato_users')->whereIn('role', ['teacher', 'asst_teacher'])->where('status', 'active')->countAllResults(),
            'total_parents'  => (int) $db->table('nato_parent_accounts')->countAllResults(),
            'today_logins'   => (int) $db->table('nato_audit_logs')
                ->where('action', 'login')
                ->where('created_at >=', date('Y-m-d') . ' 00:00:00')
                ->where('created_at <=', date('Y-m-d') . ' 23:59:59')
                ->countAllResults(),
        ];
    }

    public function getRecentPlatformActivity(int $limit = 25): array
    {
        return $this->db->query("
            SELECT a.id, a.tenant_id, a.actor_name, a.action, a.entity_type,
                   a.entity_id, a.description, a.ip_address, a.created_at,
                   t.name AS tenant_name
            FROM nato_audit_logs a
            LEFT JOIN nato_tenants t ON t.id = a.tenant_id
            ORDER BY a.created_at DESC
            LIMIT ?
        ", [$limit])->getResultArray();
    }

    public function getPlatformLoginTrend(int $days = 30): array
    {
        return $this->db->query("
            SELECT DATE(created_at) AS day, COUNT(*) AS logins
            FROM nato_audit_logs
            WHERE action = 'login'
              AND created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY day ORDER BY day ASC
        ", [$days])->getResultArray();
    }

    public function getPlatformStudentGrowth(int $months = 12): array
    {
        return $this->db->query("
            SELECT DATE_FORMAT(created_at,'%b %Y') AS label,
                   DATE_FORMAT(created_at,'%Y-%m') AS period,
                   COUNT(*) AS total
            FROM nato_students
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY period, label
            ORDER BY period ASC
        ", [$months])->getResultArray();
    }

    // ════════════════════════════════════════════════════════════════════
    // AFFILIATE REPORT METHODS (Step 22)
    // ════════════════════════════════════════════════════════════════════

    // ── Student report: per-student summary with attendance rate + fees ──

    public function getAffiliateStudentReport(int $tenantId): array
    {
        return $this->db->query("
            SELECT
                u.id, CONCAT(u.first_name,' ',u.last_name) AS student_name,
                u.student_login_id, u.student_code AS uid, u.photo AS avatar, u.status, u.created_at,
                u.parent_name, u.parent_phone,
                (SELECT COUNT(*) FROM nato_enrollments e WHERE e.student_id=u.id AND e.status='active') AS active_classes,
                /* MetricRules: att_total = counted (excused left out), att_present = attended (present + late) */
                (SELECT COUNT(*) FROM nato_attendance a WHERE a.student_id=u.id AND a.status <> 'excused' AND MONTH(a.attended_date)=MONTH(NOW()) AND YEAR(a.attended_date)=YEAR(NOW())) AS att_total,
                (SELECT COUNT(*) FROM nato_attendance a WHERE a.student_id=u.id AND a.status IN ('present','late') AND MONTH(a.attended_date)=MONTH(NOW()) AND YEAR(a.attended_date)=YEAR(NOW())) AS att_present,
                (SELECT COALESCE(SUM(o.due_amount),0) FROM nato_orders o WHERE o.student_id=u.id AND o.status IN ('pending','overdue','partial')) AS fees_due
            FROM nato_students u
            WHERE u.tenant_id = ?
            ORDER BY u.first_name ASC
        ", [$tenantId])->getResultArray();
    }

    // ── Attendance report: by class, for current month ───────────────────

    public function getAffiliateAttendanceReport(int $tenantId, int $month, int $year): array
    {
        return $this->db->query("
            SELECT
                c.id AS class_id, c.name AS class_name, c.schedule_day,
                CONCAT(t.first_name,' ',t.last_name) AS teacher_name,
                COUNT(DISTINCT a.attended_date)           AS days_marked,
                SUM(a.status='present')                   AS present,
                SUM(a.status='absent')                    AS absent,
                SUM(a.status='late')                      AS late,
                SUM(a.status='excused')                   AS excused,
                COUNT(*)                                  AS total,
                " . \App\Services\MetricRules::rateSql('a.status') . " AS rate
            FROM nato_attendance a
            JOIN nato_classes c ON c.id = a.class_id
            LEFT JOIN nato_users t ON t.id = c.teacher_id
            WHERE a.tenant_id = ?
              AND MONTH(a.attended_date) = ?
              AND YEAR(a.attended_date)  = ?
            GROUP BY c.id
            ORDER BY rate ASC
        ", [$tenantId, $month, $year])->getResultArray();
    }

    // ── Revenue report: monthly trend + class-wise fee collection ────────

    public function getAffiliateRevenueReport(int $tenantId, int $months = 6): array
    {
        $trend = $this->db->query("
            SELECT DATE_FORMAT(p.paid_at,'%b %Y') AS label,
                   DATE_FORMAT(p.paid_at,'%Y-%m') AS period,
                   COALESCE(SUM(p.amount),0)       AS collected,
                   COALESCE(SUM(o.due_amount),0)   AS outstanding
            FROM nato_payments p
            JOIN nato_orders o ON o.id = p.order_id
            WHERE p.status = 'completed' AND o.tenant_id = ?
              AND p.paid_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY period, label
            ORDER BY period ASC
        ", [$tenantId, $months])->getResultArray();

        $classRevenue = $this->db->query("
            SELECT c.name AS class_name,
                   COUNT(DISTINCT e.student_id)        AS enrolled,
                   c.class_fee,
                   c.class_fee * COUNT(DISTINCT e.student_id) AS expected_monthly,
                   COALESCE(SUM(p.amount),0)            AS collected
            FROM nato_classes c
            LEFT JOIN nato_enrollments e ON e.class_id = c.id AND e.status = 'active'
            LEFT JOIN nato_orders o      ON o.tenant_id = c.tenant_id
            LEFT JOIN nato_payments p    ON p.order_id = o.id AND p.status = 'completed'
                                        AND MONTH(p.paid_at)=MONTH(NOW()) AND YEAR(p.paid_at)=YEAR(NOW())
            WHERE c.tenant_id = ? AND c.status = 'active'
            GROUP BY c.id
            ORDER BY collected DESC
        ", [$tenantId])->getResultArray();

        return ['trend' => $trend, 'by_class' => $classRevenue];
    }

    // ── Classes report: enrollment + attendance per class ────────────────

    public function getAffiliateClassReport(int $tenantId): array
    {
        return $this->db->query("
            SELECT
                c.id, c.name AS class_name, c.schedule_day, c.start_time, c.class_fee, c.capacity,
                s.name AS semester_name,
                l.name AS location_name,
                CONCAT(t.first_name,' ',t.last_name) AS teacher_name, t.role AS teacher_role,
                (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id=c.id AND e.status='active') AS enrolled,
                (SELECT COUNT(*) FROM nato_attendance a WHERE a.class_id=c.id AND MONTH(a.attended_date)=MONTH(NOW()) AND YEAR(a.attended_date)=YEAR(NOW())) AS att_total,
                (SELECT " . \App\Services\MetricRules::rateSql('a.status') . " FROM nato_attendance a WHERE a.class_id=c.id AND MONTH(a.attended_date)=MONTH(NOW()) AND YEAR(a.attended_date)=YEAR(NOW())) AS att_rate
            FROM nato_classes c
            LEFT JOIN nato_semesters s ON s.id = c.semester_id
            LEFT JOIN nato_locations l ON l.id = c.location_id
            LEFT JOIN nato_users t     ON t.id = c.teacher_id
            WHERE c.tenant_id = ? AND c.status = 'active'
            ORDER BY c.name ASC
        ", [$tenantId])->getResultArray();
    }

    // ── Cross-affiliate comparison for super_admin ────────────────────────

    public function getAllAffiliatesReport(): array
    {
        return $this->db->query("
            SELECT
                t.id, t.name, t.status, t.created_at,
                pt.name AS parent_school_name,
                (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status='active') AS students,
                (SELECT COUNT(*) FROM nato_users u WHERE u.tenant_id=t.id AND u.role IN ('teacher','asst_teacher') AND u.status='active') AS teachers,
                (SELECT COUNT(*) FROM nato_classes c WHERE c.tenant_id=t.id AND c.status='active') AS classes,
                (SELECT COUNT(*) FROM nato_enrollments e JOIN nato_classes c ON c.id=e.class_id WHERE c.tenant_id=t.id AND e.status='active') AS enrollments,
                (SELECT COALESCE(SUM(p.amount),0) FROM nato_payments p JOIN nato_orders o ON o.id=p.order_id WHERE o.tenant_id=t.id AND p.status='completed' AND MONTH(p.paid_at)=MONTH(NOW()) AND YEAR(p.paid_at)=YEAR(NOW())) AS revenue_month,
                (SELECT COALESCE(SUM(o.due_amount),0) FROM nato_orders o WHERE o.tenant_id=t.id AND o.status IN ('pending','overdue','partial')) AS fees_outstanding,
                (SELECT " . \App\Services\MetricRules::rateSql('a.status') . " FROM nato_attendance a WHERE a.tenant_id=t.id AND MONTH(a.attended_date)=MONTH(NOW()) AND YEAR(a.attended_date)=YEAR(NOW())) AS att_rate
            FROM nato_tenants t
            LEFT JOIN nato_tenants pt ON pt.id = t.parent_tenant_id
            WHERE t.type = 'affiliate'
            ORDER BY t.name ASC
        ")->getResultArray();
    }
}
