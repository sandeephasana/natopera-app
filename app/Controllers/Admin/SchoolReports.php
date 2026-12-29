<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AnalyticsModel;

/**
 * Phase 10 — Reports & Analytics (school-level)
 *  Step 33: Student Reports  (age, gender, enrollment, attendance)
 *  Step 34: Financial Reports (revenue, outstanding, monthly collections)
 *  Step 35: Affiliate Reports (per child-affiliate revenue & students)
 *
 * Routed at admin/analytics (admin/reports is the legacy HR controller).
 */
class SchoolReports extends BaseController
{
    private AnalyticsModel $model;
    private string $role;
    private int    $tenantId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');

        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'staff', 'super_admin'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model = new AnalyticsModel();
    }

    /**
     * V6.1.000 — Affiliate Analytics detail: /admin/analytics/affiliate/{id}
     *
     * Every figure is delegated to the service or model that already owns it —
     * AffiliateBillingCalculator for billing, InvoiceModel::getStats() for
     * student money, SemesterService for the period — so analytics never becomes
     * a second definition of anything.
     */
    public function affiliate(int $id)
    {
        // Tenant isolation: the affiliate must be a child of THIS school.
        $aff = $this->db()->table('nato_tenants')
            ->where('id', $id)
            ->where('parent_tenant_id', $this->tenantId)
            ->where('type', 'affiliate')
            ->get()->getRowArray();
        if (!$aff) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $calc     = new \App\Services\AffiliateBillingCalculator();
        $semSvc   = new \App\Services\SemesterService();
        $semester = $semSvc->prioritySemester($id);
        $semId    = $semester['id'] ?? null;

        // Money — the same source the affiliate page and invoices page use.
        $finance = (new \App\Models\InvoiceModel())->getStats($id, $semId);

        // What the school bills this affiliate.
        $setting = (new \App\Models\AffiliateBillingSettingsModel())->getForPair($this->tenantId, $id);
        $breakdown = null;
        if ($setting && in_array($setting['billing_type'], \App\Services\AffiliateBillingCalculator::SEMESTER_TYPES, true)) {
            $breakdown = $calc->semesterBreakdown($setting + ['affiliate_id' => $id]);
        }

        $db = $this->db();

        return view('admin/analytics/affiliate_detail', [
            'title'     => 'Affiliate Report — ' . $aff['name'],
            'aff'       => $aff,
            'semester'  => $semester,
            'finance'   => $finance,
            'setting'   => $setting,
            'breakdown' => $breakdown,
            'students'  => $db->query(
                "SELECT COUNT(*) total, SUM(status='active') active, SUM(status<>'active') inactive
                   FROM nato_students WHERE tenant_id = ?", [$id])->getRowArray(),
            'classes'   => $db->query(
                "SELECT c.id, c.name, c.status, c.class_fee,
                        (SELECT COUNT(*) FROM nato_enrollments e
                          WHERE e.class_id = c.id AND e.status='active') AS students
                   FROM nato_classes c
                  WHERE c.tenant_id = ?" . ($semId ? " AND c.semester_id = " . (int) $semId : '') . "
                  ORDER BY c.name", [$id])->getResultArray(),
            'staff'     => $db->query(
                "SELECT u.id, TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) AS name,
                        u.role, u.designation, u.status, u.email,
                        (SELECT COUNT(*) FROM nato_classes c WHERE c.teacher_id = u.id) AS classes
                   FROM nato_users u
                  WHERE u.tenant_id = ? AND u.role IN ('teacher','asst_teacher','affiliate_admin','staff')
                  ORDER BY FIELD(u.role,'affiliate_admin','teacher','asst_teacher','staff'), name", [$id])->getResultArray(),
            'invoices'  => $db->query(
                "SELECT * FROM nato_affiliate_billing_invoices
                  WHERE tenant_id = ? AND affiliate_id = ?
                  ORDER BY billing_year DESC, billing_month DESC LIMIT 24",
                [$this->tenantId, $id])->getResultArray(),
            'rentals'   => $db->query(
                "SELECT invoice_number, period_start, period_end, amount, amount_paid, status, due_date
                   FROM nato_rental_payments
                  WHERE school_id = ? AND affiliate_id = ?
                  ORDER BY period_start DESC LIMIT 24", [$this->tenantId, $id])->getResultArray(),
            'monthly'   => $this->monthlyBreakdown($id, $semester),
        ]);
    }

    /** Per-month student billing across the selected semester. */
    private function monthlyBreakdown(int $affiliateId, ?array $semester): array
    {
        if (!$semester || empty($semester['start_date']) || empty($semester['end_date'])) {
            return [];
        }
        return $this->db()->query(
            "SELECT DATE_FORMAT(o.created_at,'%Y-%m') AS ym,
                    SUM(o.payable_amount) AS billed, SUM(" . \App\Models\InvoiceModel::paymentsOnOrderSql('o') . ") AS paid   /* V5.9.000 — completed payments */
               FROM nato_orders o
               JOIN nato_enrollments e ON e.id = o.enrollment_id
              WHERE o.tenant_id = ? AND e.semester_id = ?
                AND o.status NOT IN('cancelled','refunded')
              GROUP BY ym ORDER BY ym",
            [$affiliateId, (int) $semester['id']]
        )->getResultArray();
    }

    private function db(): \CodeIgniter\Database\BaseConnection
    {
        return \Config\Database::connect();
    }

    public function index(): string
    {
        $tab = $this->request->getGet('tab') ?: 'students';
        if (!in_array($tab, ['students', 'academic', 'financial', 'affiliates', 'comparison'])) $tab = 'students';

        // Attendance date range (default last 30 days)
        $from = $this->request->getGet('from') ?: date('Y-m-d', strtotime('-30 days'));
        $to   = $this->request->getGet('to')   ?: date('Y-m-d');

        // V3.2.001 — shared resolver + session key (SemesterService), identical to
        // Dashboard / Invoices / Payments / Finance. No second resolver.
        $sem        = new \App\Services\SemesterService();
        $semesterId = $sem->resolveSelectedId($this->tenantId, $this->request->getGet('semester_id'));
        $allSem     = $sem->selectorOptions($this->tenantId);

        $data = [
            'title'    => 'Reports & Analytics',
            'role'     => $this->role,
            'tab'      => $tab,
            'from'     => $from,
            'to'       => $to,
            'semesters'          => $allSem,
            'selectedSemesterId' => $semesterId,
            // The Comparison tab is deliberately NOT single-semester scoped — see below.
            'semDisabled'        => $tab === 'comparison',
            'semNote'            => $tab === 'comparison'
                ? 'Comparison spans semesters by design — pick the two terms below.'
                : '',
        ];

        if ($tab === 'students') {
            $data['ageDist']       = $this->model->getAgeDistribution($this->tenantId, $semesterId);
            $data['genderDist']    = $this->model->getGenderDistribution($this->tenantId, $semesterId);
            $data['enrollByClass'] = $this->model->getEnrollmentByClass($this->tenantId, $semesterId);
            $data['enrollTotals']  = $this->model->getEnrollmentTotals($this->tenantId, $semesterId);
            $data['attSummary']    = $this->model->getAttendanceSummary($this->tenantId, $from, $to, $semesterId);
            $data['attByClass']    = $this->model->getAttendanceByClass($this->tenantId, $from, $to, $semesterId);
        } elseif ($tab === 'financial') {
            $data['revenue']    = $this->model->getRevenueSummary($this->tenantId, $semesterId);
            $data['monthly']    = $this->model->getMonthlyCollections($this->tenantId, 12, $semesterId);
            $data['byType']     = $this->model->getRevenueByType($this->tenantId, $semesterId);
            $data['outstanding']= $this->model->getTopOutstanding($this->tenantId, 8, $semesterId);
        } elseif ($tab === 'academic') {
            // getSemesterReports() is a per-semester breakdown BY DESIGN — scoping it
            // to one term would empty the very table it exists to show, so it stays
            // cross-semester. Class/teacher rollups do scope.
            $data['semReports']     = $this->model->getSemesterReports($this->tenantId);
            $data['classReports']   = $this->model->getClassReports($this->tenantId, $semesterId);
            $data['teacherReports'] = $this->model->getTeacherReports($this->tenantId);
        } elseif ($tab === 'comparison') {
            // V3.2.001 — the selected semester becomes the PRIMARY term; the user
            // picks what to compare against, defaulting to the previous semester in
            // display order. Cross-semester series below are left untouched.
            $ids     = array_map(static fn ($s) => (int) $s['id'], $allSem);
            $primary = $semesterId ?: ($ids[0] ?? null);
            $idx     = $primary !== null ? array_search($primary, $ids, true) : false;
            $prev    = ($idx !== false && isset($ids[$idx + 1])) ? $ids[$idx + 1] : null;
            $against = (int) ($this->request->getGet('compare_to') ?: 0) ?: $prev;

            $data['primarySemesterId'] = $primary;
            $data['compareToId']       = $against;
            $data['primaryStats']      = $primary ? $this->model->getRevenueSummary($this->tenantId, $primary) : null;
            $data['compareStats']      = $against ? $this->model->getRevenueSummary($this->tenantId, $against) : null;
            $data['headline']     = $this->model->getComparisonHeadline($this->tenantId);
            $data['yearRevenue']  = $this->model->getYearlyRevenue($this->tenantId, 5);
            $data['yearStudents'] = $this->model->getYearlyStudentGrowth($this->tenantId, 5);
            $data['yearAttend']   = $this->model->getYearlyAttendance($this->tenantId, 5);
            $data['monthly']      = $this->model->getMonthlyCollections($this->tenantId, 12);
            $data['outByClass']   = $this->model->getOutstandingByClass($this->tenantId);
            $data['outBySemester']= $this->model->getOutstandingBySemester($this->tenantId);
        } else { // affiliates
            // V6.1.000 — semester-aware and batched (see AnalyticsModel).
            $data['affiliates'] = $this->model->getAffiliateSummary($this->tenantId, $semesterId);
            $data['affTotals']  = $this->model->getAffiliateTotals($this->tenantId);
        }

        return view('admin/analytics/index', $data);
    }
}
