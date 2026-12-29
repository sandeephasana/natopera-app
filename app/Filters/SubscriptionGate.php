<?php

namespace App\Filters;

use App\Libraries\PlanLimitService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Subscription hard-lock. When a School/Affiliate subscription has EXPIRED, the
 * admin portal is frozen — every action bounces to the upgrade page. Only the
 * plan / upgrade / checkout flow (and logout) stays reachable so they can pay.
 *
 * Super Admin and legacy HR admin roles are never gated (no tenant subscription),
 * and Free / never-expiring plans are not "expired", so they pass through.
 */
class SubscriptionGate implements FilterInterface
{
    /** Path prefixes that stay reachable while expired (so the school can renew). */
    private const ALLOW = [
        'admin/plan-usage',   // usage page + upgrade picker + checkout + paypal return/cancel + feature toggle
        'logout',
        'admin/logout',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        $role = session()->get('user_role');
        // Only the tenant owner / staff are subject to subscription expiry.
        if (! in_array($role, ['school_admin', 'affiliate_admin', 'staff'], true)) {
            return;
        }
        $tenantId = (int) session()->get('tenant_id');
        if ($tenantId <= 0) {
            return;
        }
        if (! (new PlanLimitService())->isExpired($tenantId)) {
            return; // active / expiring / free / no-expiry → no gate
        }

        // Expired → only the renew/upgrade flow and logout are allowed.
        $path = trim(uri_string(), '/');
        foreach (self::ALLOW as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return;
            }
        }

        $msg = 'Your subscription has expired. Renew or upgrade your plan to continue using NATOPERA.';
        if ($request->isAJAX()) {
            return service('response')->setStatusCode(403)
                ->setJSON(['error' => 'subscription_expired', 'message' => $msg, 'redirect' => base_url('admin/plan-usage/plans')]);
        }
        return redirect()->to(base_url('admin/plan-usage/plans'))->with('error', $msg);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
