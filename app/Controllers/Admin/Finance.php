<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AnalyticsModel;
use App\Models\ProductAssignmentModel;
use App\Models\RentalBillingModel;

/**
 * Finance Dashboard — one place for revenue, collections, pending fees and the
 * money flowing through products, rentals and (future) events. Read-only;
 * aggregates the real sources (nato_orders/nato_payments, product assignments,
 * studio-rental billing).
 */
class Finance extends BaseController
{
    private int $tenantId;

    public function __construct()
    {
        if (!in_array(session()->get('user_role'), ['school_admin', 'affiliate_admin', 'staff', 'super_admin'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function index(): string
    {
        // V3.2.000 — same resolver + session key as Dashboard / Invoices / Payments.
        $sem        = new \App\Services\SemesterService();
        $semesterId = $sem->resolveSelectedId($this->tenantId, $this->request->getGet('semester_id'));

        $a       = new AnalyticsModel();
        $summary = $a->getRevenueSummary($this->tenantId, $semesterId);
        $byType  = $a->getRevenueByType($this->tenantId, $semesterId);
        $trend   = $a->getMonthlyCollections($this->tenantId, 6, $semesterId);
        $top     = $a->getTopOutstanding($this->tenantId, 8, $semesterId);
        $prod    = (new ProductAssignmentModel())->stats($this->tenantId);
        $studio  = (new RentalBillingModel())->getStats(['school_id' => $this->tenantId]);

        // Recent completed payments
        $recentQ = \Config\Database::connect()->table('nato_payments p')
            ->select("p.amount, p.method, p.paid_at, o.invoice_type, o.bill_id,
                      CONCAT(s.first_name,' ',s.last_name) AS student_name")
            ->join('nato_orders o', 'o.id = p.order_id', 'left')
            ->join('nato_students s', 's.id = p.student_id', 'left')
            ->where('p.tenant_id', $this->tenantId)->where('p.status', 'completed');
        if ($semesterId) {
            // Same payment → order → enrollment path used everywhere else.
            $recentQ->join('nato_enrollments e', 'e.id = o.enrollment_id')->where('e.semester_id', $semesterId);
        }
        $recent = $recentQ->orderBy('p.paid_at', 'DESC')->limit(10)->get()->getResultArray();

        // Build a unified "revenue by source" list
        $typeLabels = [
            'class_fee' => 'Class Fees', 'cc_fee' => 'Costume / CC Fees', 'late_fee' => 'Late Fees',
            'product' => 'Products (purchase)', 'membership' => 'Membership', 'other' => 'Other',
        ];
        $sources = [];
        foreach ($byType as $r) {
            $sources[] = [
                'label'     => $typeLabels[$r['invoice_type']] ?? ucfirst((string) $r['invoice_type']),
                'collected' => (float) $r['collected'],
                'due'       => (float) $r['due'],
            ];
        }
        // Studio (affiliate) rental income is billed separately (nato_rental_payments)
        if (($studio['paid_amount'] ?? 0) > 0 || ($studio['pending_amount'] ?? 0) > 0) {
            $sources[] = ['label' => 'Studio Rentals (affiliates)', 'collected' => (float) $studio['paid_amount'], 'due' => (float) $studio['pending_amount']];
        }
        usort($sources, fn ($x, $y) => $y['collected'] <=> $x['collected']);

        return view('admin/finance', [
            'title'    => 'Finance Dashboard',
            'summary'  => $summary,
            // V5.9.625 — the dashboard's Paid figure, to explain why Total Collected is larger.
            'dashboardPaid' => $semesterId ? null : (new \App\Models\PaymentModel())->collectedExcludingArchived($this->tenantId),
            'sources'  => $sources,
            'trend'    => $trend,
            'top'      => $top,
            'prod'     => $prod,
            'studio'   => $studio,
            'recent'   => $recent,
            'semesters'          => $sem->selectorOptions($this->tenantId),
            'selectedSemesterId' => $semesterId,
        ]);
    }
}
