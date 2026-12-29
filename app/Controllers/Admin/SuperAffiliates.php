<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\TenantModel;
use App\Models\SubscriptionModel;
use App\Models\PlanModel;

/**
 * Super Admin platform-level view of ALL affiliates (not school-owned view).
 * Shows subscription / usage data only — no student payments or business revenue.
 */
class SuperAffiliates extends BaseController
{
    private TenantModel       $tenantModel;
    private SubscriptionModel $subModel;
    private PlanModel         $planModel;

    public function __construct()
    {
        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenantModel = new TenantModel();
        $this->subModel    = new SubscriptionModel();
        $this->planModel   = new PlanModel();
    }

    public function index(): string
    {
        $filters = [
            'status'  => $this->request->getGet('status'),
            'plan_id' => $this->request->getGet('plan_id'),
            'search'  => $this->request->getGet('q'),
        ];

        return view('admin/super_affiliates/index', [
            'title'      => 'Affiliates',
            'affiliates' => $this->tenantModel->getAffiliatesWithUsage($filters),
            'plans'      => $this->planModel->byAudience('affiliate'),
            'filters'    => $filters,
        ]);
    }

    public function view(int $id): string
    {
        $affiliate = $this->tenantModel->find($id);
        if (!$affiliate || $affiliate['type'] !== 'affiliate' || $affiliate['is_rental']) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $usage = (new \App\Libraries\PlanLimitService())->usage($id);

        return view('admin/super_affiliates/view', [
            'title'      => $affiliate['name'],
            'affiliate'  => $affiliate,
            'activeSub'  => $this->subModel->getActiveSub($id),
            'subHistory' => $this->subModel->getForTenant($id),
            'plans'      => $this->planModel->byAudience('affiliate'),
            'usage'      => $usage,
            'parent'     => $affiliate['parent_tenant_id'] ? $this->tenantModel->find((int)$affiliate['parent_tenant_id']) : null,
        ]);
    }

    public function assignPlan(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $affiliate = $this->tenantModel->find($id);
        if (!$affiliate || $affiliate['type'] !== 'affiliate') {
            return redirect()->back()->with('error', 'Affiliate not found.');
        }

        $planId   = (int)   $this->request->getPost('plan_id');
        $cycle    = (string)$this->request->getPost('billing_cycle') ?: 'monthly';
        $amount   = (float) $this->request->getPost('amount_paid');
        $ref      = $this->request->getPost('payment_ref');
        $expiresAt= $this->request->getPost('expires_at');
        $expiresAt= $expiresAt ? date('Y-m-d H:i:s', strtotime($expiresAt)) : null;

        $plan = $this->planModel->find($planId);
        if (!$plan) return redirect()->back()->with('error', 'Plan not found.');

        $this->subModel->assignPlan($id, $planId, $cycle, $amount, $ref, date('Y-m-d H:i:s'), $expiresAt);

        \App\Models\AuditModel::record('subscription_changed', [
            'entity_type' => 'tenant', 'entity_id' => $id,
            'description' => 'Plan changed to "' . $plan['name'] . '" (' . $cycle . ') by super_admin',
        ]);

        return redirect()->to(base_url('admin/super-affiliates/view/' . $id))
            ->with('success', 'Plan assigned: ' . $plan['name']);
    }

    public function suspend(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $affiliate = $this->tenantModel->find($id);
        if (!$affiliate || $affiliate['type'] !== 'affiliate') {
            return redirect()->back()->with('error', 'Affiliate not found.');
        }
        $newStatus = $affiliate['status'] === 'suspended' ? 'active' : 'suspended';
        $this->tenantModel->update($id, ['status' => $newStatus]);

        \App\Models\AuditModel::record('tenant_status_changed', [
            'entity_type' => 'tenant', 'entity_id' => $id,
            'description' => 'Affiliate "' . $affiliate['name'] . '" ' . $newStatus . ' by super_admin',
        ]);

        $label = $newStatus === 'suspended' ? 'Affiliate suspended.' : 'Affiliate reactivated.';
        $back  = $affiliate['is_rental']
            ? base_url('admin/super-rental-affiliates/view/' . $id)
            : base_url('admin/super-affiliates/view/' . $id);
        return redirect()->to($back)->with('success', $label);
    }

    // ── Rental Affiliates ─────────────────────────────────────────────────

    public function rentalIndex(): string
    {
        $filters = [
            'status'    => $this->request->getGet('status'),
            'parent_id' => $this->request->getGet('parent_id'),
            'search'    => $this->request->getGet('q'),
        ];

        $schools = $this->tenantModel->where('type', 'school')->findAll();

        return view('admin/super_affiliates/rental_index', [
            'title'    => 'Rental Affiliates',
            'rentals'  => $this->tenantModel->getRentalAffiliatesWithUsage($filters),
            'schools'  => $schools,
            'filters'  => $filters,
        ]);
    }

    public function rentalView(int $id): string
    {
        $affiliate = $this->tenantModel->find($id);
        if (!$affiliate || $affiliate['type'] !== 'affiliate' || !$affiliate['is_rental']) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $usage  = (new \App\Libraries\PlanLimitService())->usage($id);
        $parent = $affiliate['parent_tenant_id'] ? $this->tenantModel->find((int)$affiliate['parent_tenant_id']) : null;
        $detail = $this->tenantModel->getRentalAffiliateDetail($id);

        $db = \Config\Database::connect();

        $agreements = $db->table('nato_rental_agreements a')
            ->select('a.*, t.name AS school_name')
            ->join('nato_tenants t', 't.id = a.school_id', 'left')
            ->where('a.rental_affiliate_id', $id)
            ->orderBy('a.created_at', 'DESC')
            ->get()->getResultArray();

        $schedules = $db->table('nato_rental_schedules')
            ->where('affiliate_id', $id)
            ->orderBy('day_of_week')->orderBy('start_time')
            ->get()->getResultArray();

        return view('admin/super_affiliates/rental_view', [
            'title'      => $affiliate['name'],
            'affiliate'  => array_merge($affiliate, $detail ?? []),
            'usage'      => $usage,
            'parent'     => $parent,
            'agreements' => $agreements,
            'schedules'  => $schedules,
        ]);
    }
}
