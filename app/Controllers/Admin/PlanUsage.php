<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\PlanLimitService;
use App\Models\PlanModel;
use App\Models\SubscriptionModel;
use App\Libraries\SubscriptionPaymentService;

/**
 * Phase 13 — Step 41 SaaS Optimization: plan usage, limits, subscription
 * status and per-tenant feature toggles.
 */
class PlanUsage extends BaseController
{
    private PlanLimitService $svc;
    private string $role;
    private int    $tenantId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');

        if (!in_array($this->role, ['super_admin', 'school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc = new PlanLimitService();
    }

    public function index(): string
    {
        return view('admin/plan_usage/index', [
            'title'       => 'Plan & Usage',
            'role'        => $this->role,
            'usage'       => $this->svc->usage($this->tenantId),
            'features'    => $this->svc->features($this->tenantId),
            'featureKeys' => PlanLimitService::FEATURE_KEYS,
            'canToggle'   => in_array($this->role, ['super_admin', 'school_admin']),
        ]);
    }

    /** Plan picker / upgrade page (plans for this tenant's audience). */
    public function plans(): string
    {
        $usage    = $this->svc->usage($this->tenantId);
        $audience = $usage['audience'] ?: 'school';
        return view('admin/plan_usage/upgrade', [
            'title'    => 'Upgrade Plan',
            'plans'    => (new PlanModel())->byAudience($audience),
            'usage'    => $usage,
            // Subscriptions are billed to the NATOPERA (Super Admin) PayPal account only.
            'gateways' => (new SubscriptionPaymentService())->paypalReady() ? ['paypal' => 'PayPal'] : [],
            'audience' => $audience,
        ]);
    }

    /**
     * Start an upgrade. Free → activate instantly. Paid → if PayPal is configured,
     * create an order and send the admin to PayPal to approve (captured on return);
     * otherwise fall back to the simulated gateway.
     */
    public function checkout(): \CodeIgniter\HTTP\RedirectResponse
    {
        $planId = (int) $this->request->getPost('plan_id');
        $cycle  = $this->request->getPost('cycle') === 'yearly' ? 'yearly' : 'monthly';
        $plan   = (new PlanModel())->find($planId);
        if (!$plan || (int) $plan['status'] !== 1) {
            return redirect()->back()->with('error', 'That plan is not available.');
        }

        $amount = (float) ($cycle === 'yearly' ? $plan['price_yearly'] : $plan['price_monthly']);
        if ($amount <= 0) {                       // Free → no payment
            $this->activatePlan($plan, $cycle, 0.0, null);
            return redirect()->to(base_url('admin/plan-usage'))->with('success', 'You are now on the ' . $plan['name'] . ' plan.');
        }

        // Subscription billing → Super Admin platform PayPal ONLY.
        $sub = new SubscriptionPaymentService();
        if (! $sub->paypalReady()) {
            return redirect()->back()->with('error', 'Online subscription payments are not available right now. Please contact NATOPERA support.');
        }

        session()->set('sub_intent', ['plan_id' => $planId, 'cycle' => $cycle, 'amount' => $amount]);
        $cycleLabel = $cycle === 'yearly' ? 'Yearly' : 'Monthly';
        try {
            $order = $sub->createOrder($amount, 'USD',
                base_url('admin/plan-usage/paypal-return'),
                base_url('admin/plan-usage/paypal-cancel'),
                'NATOPERA ' . $plan['name'] . ' Plan — ' . $cycleLabel . ' subscription',
                ['name' => 'NATOPERA ' . $plan['name'] . ' Plan', 'description' => $cycleLabel . ' subscription']);
        } catch (\Throwable $e) {
            log_message('error', 'Subscription PayPal order create failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Could not start PayPal checkout. Please try again.');
        }
        if (empty($order['approveUrl'])) {
            return redirect()->back()->with('error', 'PayPal did not return an approval link.');
        }
        return redirect()->to($order['approveUrl']);   // → PayPal (Super Admin account)
    }

    /** PayPal sends the buyer back here (?token=ORDER_ID) → capture + activate. */
    public function paypalReturn(): \CodeIgniter\HTTP\RedirectResponse
    {
        $orderId = (string) $this->request->getGet('token');
        $intent  = session()->get('sub_intent');
        if ($orderId === '' || !$intent) {
            return redirect()->to(base_url('admin/plan-usage/plans'))->with('error', 'Your payment session expired. Please try again.');
        }
        $plan = (new PlanModel())->find((int) $intent['plan_id']);
        if (!$plan) {
            return redirect()->to(base_url('admin/plan-usage/plans'))->with('error', 'Plan not found.');
        }
        try {
            $cap = (new SubscriptionPaymentService())->capture($orderId);
        } catch (\Throwable $e) {
            log_message('error', 'PayPal capture failed: ' . $e->getMessage());
            return redirect()->to(base_url('admin/plan-usage/plans'))->with('error', 'We could not confirm your PayPal payment. If you were charged, contact support.');
        }
        if (empty($cap['success'])) {
            return redirect()->to(base_url('admin/plan-usage/plans'))->with('error', 'Payment was not completed (status: ' . $cap['status'] . ').');
        }
        session()->remove('sub_intent');
        $exp = $this->activatePlan($plan, $intent['cycle'], (float) $intent['amount'], $cap['reference']);
        return redirect()->to(base_url('admin/plan-usage'))->with('success', 'Payment received — your ' . $plan['name'] . ' plan is active until ' . $exp . '.');
    }

    public function paypalCancel(): \CodeIgniter\HTTP\RedirectResponse
    {
        session()->remove('sub_intent');
        return redirect()->to(base_url('admin/plan-usage/plans'))->with('error', 'PayPal checkout was cancelled.');
    }

    /** Activate a plan on the tenant + notify. Returns the human expiry date (or 'no expiry'). */
    private function activatePlan(array $plan, string $cycle, float $amount, ?string $ref): string
    {
        $isFree  = $amount <= 0;
        $expires = $isFree ? null : date('Y-m-d H:i:s', strtotime($cycle === 'yearly' ? '+1 year' : '+1 month'));

        (new SubscriptionModel())->assignPlan($this->tenantId, (int) $plan['id'], $cycle, $amount, $ref, date('Y-m-d H:i:s'), $expires);

        \App\Models\AuditModel::record('subscription_changed', ['entity_type' => 'tenant', 'entity_id' => $this->tenantId,
            'description' => 'Activated "' . $plan['name'] . '" (' . $cycle . ($isFree ? '' : ', $' . number_format($amount, 2) . ', ref ' . $ref) . ')']);

        $notifier = new \App\Libraries\Notifier();
        $notifier->notifyRoles($this->tenantId, ['school_admin', 'affiliate_admin', 'staff'], [
            'type' => 'system', 'icon' => 'ri-vip-crown-line',
            'title' => 'Subscription updated',
            'body'  => 'Your plan is now "' . $plan['name'] . '"' . ($isFree ? ' (Free).' : ' — $' . number_format($amount, 2) . '/' . ($cycle === 'yearly' ? 'year' : 'month') . '. Active until ' . date('d M Y', strtotime($expires)) . '.'),
            'link'  => 'admin/plan-usage',
        ]);
        $notifier->notifySuperAdmins($this->tenantId, [
            'type' => 'system', 'icon' => 'ri-vip-crown-line',
            'title' => 'Plan change',
            'body'  => (session()->get('tenant_name') ?: 'A tenant') . ' switched to "' . $plan['name'] . '"' . ($isFree ? '.' : ' ($' . number_format($amount, 2) . '/' . $cycle . ').'),
            'link'  => 'admin/subscriptions',
        ]);

        // V1.2.000 — paid activation = CONFIRMED online payment → full-screen celebration for the actor
        // (free plan → burst). Keyed by the PayPal capture reference, so a replayed return queues nothing.
        (new \App\Services\CelebrationService())->subscriptionActivated(
            $this->tenantId, (int) session()->get('user_id'), (string) $plan['name'], $amount, $ref,
            $isFree ? 'no expiry' : date('d M Y', strtotime($expires))
        );

        return $isFree ? 'no expiry' : date('d M Y', strtotime($expires));
    }

    /** Toggle a feature flag for the current tenant. */
    public function toggleFeature(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['super_admin', 'school_admin'])) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $key = $this->request->getPost('key');
        if (!array_key_exists($key, PlanLimitService::FEATURE_KEYS)) {
            return redirect()->back()->with('error', 'Unknown feature.');
        }
        $on = (bool) $this->request->getPost('on');

        // E012.1: tenant overrides win over plan defaults in features(), so without
        // this a school_admin could switch on a feature their plan denies — a
        // self-serve upgrade for free. Only super_admin may override the plan.
        if ($on && $this->role !== 'super_admin' && !$this->svc->planAllows($this->tenantId, $key)) {
            \App\Models\AuditModel::record('feature_flag_denied', [
                'tenant_id'   => $this->tenantId,
                'entity_type' => 'tenant',
                'entity_id'   => $this->tenantId,
                'description' => 'Blocked attempt to enable "' . PlanLimitService::FEATURE_KEYS[$key]
                    . '" not included in the current plan, by ' . $this->role,
            ]);
            return redirect()->to(base_url('admin/plan-usage/plans'))
                ->with('error', PlanLimitService::FEATURE_KEYS[$key] . ' is not included in your current plan. Please upgrade to enable it.');
        }

        $this->svc->setFeature($this->tenantId, $key, $on);

        // Every administrative action stays audited.
        \App\Models\AuditModel::record('feature_flag_changed', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => 'tenant',
            'entity_id'   => $this->tenantId,
            'description' => 'Feature "' . PlanLimitService::FEATURE_KEYS[$key] . '" '
                . ($on ? 'enabled' : 'disabled') . ' by ' . $this->role,
        ]);

        return redirect()->to(base_url('admin/plan-usage'))
            ->with('success', PlanLimitService::FEATURE_KEYS[$key] . ($on ? ' enabled.' : ' disabled.'));
    }
}
