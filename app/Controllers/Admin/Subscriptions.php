<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\SubscriptionModel;
use App\Models\TenantModel;
use App\Models\PlanModel;

class Subscriptions extends BaseController
{
    private SubscriptionModel $subModel;
    private TenantModel       $tenantModel;
    private PlanModel         $planModel;

    public function __construct()
    {
        $this->subModel    = new SubscriptionModel();
        $this->tenantModel = new TenantModel();
        $this->planModel   = new PlanModel();

        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    public function index(): string
    {
        $filters = [
            'status'  => $this->request->getGet('status'),
            'plan_id' => $this->request->getGet('plan_id'),
        ];
        $db = \Config\Database::connect();
        $overview = $db->query("SELECT
                SUM(t.type='school')    AS schools,
                SUM(t.type='affiliate') AS affiliates,
                SUM(p.price_monthly = 0 OR p.id IS NULL) AS trial
            FROM nato_tenants t LEFT JOIN nato_plans p ON p.id = t.plan_id
            WHERE t.type IN('school','affiliate')")->getRowArray();

        // Upgrade opportunities — tenants at/above 80% of their student limit.
        // E012.1: never surface an archived tenant as an upsell target.
        $opportunities = $db->query("SELECT t.id, t.name, t.type, p.name AS plan_name, p.max_students,
                (SELECT COUNT(*) FROM nato_students s WHERE s.tenant_id=t.id AND s.status='active') AS cur
            FROM nato_tenants t JOIN nato_plans p ON p.id = t.plan_id
            WHERE t.type IN('school','affiliate') AND t.status <> 'archived'
              AND p.max_students IS NOT NULL AND p.max_students > 0
            HAVING cur >= p.max_students * 0.8
            ORDER BY (cur / p.max_students) DESC LIMIT 12")->getResultArray();

        return view('admin/subscriptions/index', [
            'title'  => 'Subscription Management',
            'subs'   => $this->subModel->getAll($filters),
            'stats'  => $this->subModel->getStats(),
            'plans'  => $this->planModel->getActive(),
            'filters'=> $filters,
            'overview'      => $overview,
            'opportunities' => $opportunities,
        ]);
    }

    public function renew(int $subId): \CodeIgniter\HTTP\RedirectResponse
    {
        $sub = $this->subModel->find($subId);
        if (!$sub) return redirect()->to(base_url('admin/subscriptions'))->with('error', 'Subscription not found.');

        $months  = (int)   $this->request->getPost('months') ?: 1;
        $amount  = (float) $this->request->getPost('amount_paid');
        $ref     = $this->request->getPost('payment_ref');

        // Extend from current expiry (or today if already expired)
        $base      = (!empty($sub['expires_at']) && $sub['expires_at'] > date('Y-m-d H:i:s'))
                        ? $sub['expires_at'] : date('Y-m-d H:i:s');
        $newExpiry = date('Y-m-d H:i:s', strtotime($base . " +{$months} months"));

        $this->subModel->renew($subId, $newExpiry, $amount, $ref);
        return redirect()->back()->with('success', "Subscription renewed — new expiry: " . date('d M Y', strtotime($newExpiry)));
    }

    public function expire(int $subId): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->subModel->expire($subId);
        return redirect()->back()->with('success', 'Subscription expired. School downgraded to Free plan.');
    }

    public function cancel(int $subId): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->subModel->update($subId, ['status' => 'cancelled']);
        return redirect()->back()->with('success', 'Subscription cancelled.');
    }

    public function upgrade(int $subId): \CodeIgniter\HTTP\RedirectResponse
    {
        $sub = $this->subModel->find($subId);
        if (!$sub) return redirect()->back()->with('error', 'Subscription not found.');

        $newPlanId = (int)$this->request->getPost('plan_id');
        $cycle     = $this->request->getPost('billing_cycle') ?: $sub['billing_cycle'];
        $amount    = (float)$this->request->getPost('amount_paid');
        $ref       = $this->request->getPost('payment_ref');
        $expires   = $this->request->getPost('expires_at') ? date('Y-m-d H:i:s', strtotime($this->request->getPost('expires_at'))) : $sub['expires_at'];

        $newPlan = $this->planModel->find($newPlanId);
        if (!$newPlan) return redirect()->back()->with('error', 'Plan not found.');

        $oldPlan = $this->planModel->find($sub['plan_id']);
        $this->subModel->assignPlan($sub['tenant_id'], $newPlanId, $cycle, $amount, $ref, date('Y-m-d H:i:s'), $expires);

        \App\Models\AuditModel::record('subscription_changed', [
            'entity_type' => 'tenant', 'entity_id' => $sub['tenant_id'],
            'description' => 'upgrade from "' . ($oldPlan['name'] ?? '?') . '" to "' . $newPlan['name'] . '" by super_admin',
        ]);

        return redirect()->back()->with('success', 'Upgraded to ' . $newPlan['name']);
    }

    public function downgrade(int $subId): \CodeIgniter\HTTP\RedirectResponse
    {
        $sub = $this->subModel->find($subId);
        if (!$sub) return redirect()->back()->with('error', 'Subscription not found.');

        $newPlanId = (int)$this->request->getPost('plan_id');
        $cycle     = $this->request->getPost('billing_cycle') ?: $sub['billing_cycle'];
        $amount    = (float)$this->request->getPost('amount_paid');
        $ref       = $this->request->getPost('payment_ref');
        $expires   = $this->request->getPost('expires_at') ? date('Y-m-d H:i:s', strtotime($this->request->getPost('expires_at'))) : $sub['expires_at'];

        $newPlan = $this->planModel->find($newPlanId);
        if (!$newPlan) return redirect()->back()->with('error', 'Plan not found.');

        $oldPlan = $this->planModel->find($sub['plan_id']);
        $this->subModel->assignPlan($sub['tenant_id'], $newPlanId, $cycle, $amount, $ref, date('Y-m-d H:i:s'), $expires);

        \App\Models\AuditModel::record('subscription_changed', [
            'entity_type' => 'tenant', 'entity_id' => $sub['tenant_id'],
            'description' => 'downgrade from "' . ($oldPlan['name'] ?? '?') . '" to "' . $newPlan['name'] . '" by super_admin',
        ]);

        return redirect()->back()->with('success', 'Downgraded to ' . $newPlan['name']);
    }

    public function invoice(int $subId): string
    {
        $sub = $this->subModel->find($subId);
        if (!$sub) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $tenant = $this->tenantModel->find($sub['tenant_id']);
        $plan   = $this->planModel->find($sub['plan_id']);

        return view('admin/subscriptions/invoice', [
            'title'  => 'Invoice #' . str_pad($subId, 6, '0', STR_PAD_LEFT),
            'sub'    => $sub,
            'tenant' => $tenant,
            'plan'   => $plan,
        ]);
    }
}
