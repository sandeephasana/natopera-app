<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\NatoDashboardModel;
use App\Models\TenantModel;

class AffiliateReports extends BaseController
{
    private NatoDashboardModel $dashboard;
    private TenantModel        $tenantModel;
    private string             $role;
    private int                $myTenantId;

    public function __construct()
    {
        $this->role       = session()->get('user_role') ?? '';
        $this->myTenantId = (int) session()->get('tenant_id');

        $allowed = ['super_admin', 'school_admin', 'affiliate_admin', 'staff'];
        if (!in_array($this->role, $allowed)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->dashboard   = new NatoDashboardModel();
        $this->tenantModel = new TenantModel();
    }

    // ── Entry point ────────────────────────────────────────────────────────
    // super_admin → cross-affiliate overview
    // affiliate_admin / school_admin → their own report

    public function index(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if ($this->role === 'super_admin') {
            return $this->overview();
        }
        // school_admin/staff → their school-scoped affiliate analytics
        if (in_array($this->role, ['school_admin', 'staff'])) {
            return redirect()->to(base_url('admin/analytics?tab=affiliates'));
        }
        // affiliate_admin goes straight to their own report
        return redirect()->to(base_url('admin/affiliate-reports/' . $this->myTenantId));
    }

    // ── super_admin: all-affiliates comparison table ───────────────────────

    private function overview(): string
    {
        $month = (int) ($this->request->getGet('month') ?: date('m'));
        $year  = (int) ($this->request->getGet('year')  ?: date('Y'));

        return view('admin/affiliates/reports_overview', [
            'title'      => 'Affiliate Reports',
            'affiliates' => $this->dashboard->getAllAffiliatesReport(),
            'month'      => $month,
            'year'       => $year,
        ]);
    }

    // ── Detailed report for one affiliate ─────────────────────────────────

    public function show(int $tenantId): string
    {
        // affiliate_admin can only see their own tenant
        if ($this->role === 'affiliate_admin' && $tenantId !== $this->myTenantId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $affiliate = $this->tenantModel->getAffiliateDetail($tenantId);
        // school_admin viewing their own tenant is also allowed (in case of school staff)
        if (!$affiliate) {
            // Fallback: check if it's a school (for school_admin accessing their own)
            $affiliate = ['name' => session()->get('tenant_name'), 'id' => $tenantId,
                          'status' => 'active', 'parent_school_name' => null];
        }

        $month = (int) ($this->request->getGet('month') ?: date('m'));
        $year  = (int) ($this->request->getGet('year')  ?: date('Y'));

        return view('admin/affiliates/report_detail', [
            'title'          => 'Report — ' . ($affiliate['name'] ?? 'Affiliate'),
            'affiliate'      => $affiliate,
            'stats'          => $this->dashboard->getSchoolStats($tenantId),
            'students'       => $this->dashboard->getAffiliateStudentReport($tenantId),
            'attendance'     => $this->dashboard->getAffiliateAttendanceReport($tenantId, $month, $year),
            'attTrend'       => $this->dashboard->getSchoolAttendanceTrend($tenantId, 30),
            'revenue'        => $this->dashboard->getAffiliateRevenueReport($tenantId, 6),
            'classes'        => $this->dashboard->getAffiliateClassReport($tenantId),
            'pendingFees'    => $this->dashboard->getPendingFees($tenantId, 10),
            'month'          => $month,
            'year'           => $year,
        ]);
    }
}
