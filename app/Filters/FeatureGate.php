<?php

namespace App\Filters;

use App\Libraries\PlanLimitService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * E012.1 — Feature flag enforcement.
 *
 * Feature flags were toggleable (Admin\FeatureFlags) and readable
 * (PlanLimitService::featureEnabled) but nothing ever enforced them, so
 * disabling a feature had no effect. This filter is the single enforcement
 * point: it maps a route prefix to a feature key and defers the decision to
 * PlanLimitService, so no controller duplicates the check.
 *
 * Deliberately NOT gated:
 *   - super_admin (no tenant of their own; they administer the flags)
 *   - the flag / plan surfaces themselves, so a tenant is never locked out of
 *     the page that would let them see or restore access
 *   - student payment flows, which also carry manual payments — the
 *     'online_payments' flag governs the gateway configuration screen only
 *
 * A route must satisfy EVERY flag that matches it, not just the most specific
 * one: 'parent/messages' sits under both 'parent' (parent_portal) and
 * 'parent/messages' (communication), and switching the parent portal off has to
 * close it even while communication stays on.
 */
class FeatureGate implements FilterInterface
{
    /**
     * Route prefix => feature key (keys must exist in PlanLimitService::FEATURE_KEYS).
     * Only modules that already have a flag are listed; see the E012.1 report for
     * the modules that have no flag defined yet.
     */
    private const MAP = [
        // Events
        'admin/school-events'        => 'events',

        // Studio rental
        'admin/rental-schedules'     => 'rental',
        'admin/rental-billing'       => 'rental',
        'admin/rental-affiliates'    => 'rental',
        'admin/rental-agreements'    => 'rental',
        'admin/additional-hours'     => 'rental',
        'admin/schedule-changes'     => 'rental',

        // Finance
        'admin/payment-gateways'     => 'online_payments',

        // Announcements
        'admin/announcements'        => 'announcements',

        // Reports & analytics
        'admin/reports-advanced'     => 'reports',
        'admin/reports/consolidated' => 'reports',
        'admin/analytics'            => 'reports',
        // E013.5: bulk reports sit on the same Reports & Analytics flag; the
        // per-report flag (events, performance) is enforced again inside
        // BulkReportService::can(), same pattern as Batch Communication's scopes.
        'admin/bulk-reports'         => 'reports',

        // Affiliates
        'admin/affiliates'           => 'affiliates',
        'admin/affiliate-reports'    => 'affiliates',
        'admin/affiliate-billing'    => 'affiliates',

        // Parent portal
        'parent'                     => 'parent_portal',

        // Communication Center
        'admin/messages'             => 'communication',
        'admin/communication-settings' => 'communication',
        'teacher/messages'           => 'communication',
        'student/messages'           => 'communication',
        'parent/messages'            => 'communication',

        // Products & inventory
        'admin/products'             => 'products',
        'student/store'              => 'products',

        // Student performance
        'admin/students/report-card' => 'performance',
        'student/report-card'        => 'performance',
        'parent/child/report-card'   => 'performance',

        // BI Center
        'admin/bi'                   => 'bi_center',

        // Global Command Center
        'admin/command-search'       => 'global_search',
        'teacher/command-search'     => 'global_search',
        'student/command-search'     => 'global_search',
        'parent/command-search'      => 'global_search',

        // QR attendance
        'admin/qr-attendance'        => 'qr_attendance',
        'student/qr'                 => 'qr_attendance',

        // Certificates
        'admin/certificates'         => 'certificates',
    ];

    /** Roles that are never feature-gated. */
    private const UNGATED_ROLES = ['super_admin', 'Super Admin', 'Admin', 'Manager', 'Team Lead'];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('isLoggedIn')) {
            return; // auth filters own this
        }
        if (in_array(session()->get('user_role'), self::UNGATED_ROLES, true)) {
            return;
        }
        $tenantId = (int) session()->get('tenant_id');
        if ($tenantId <= 0) {
            return;
        }

        $keys = $this->featuresFor(trim(uri_string(), '/'));
        if ($keys === []) {
            return; // route not governed by a flag
        }

        $pls     = new PlanLimitService();
        $blocked = null;
        foreach ($keys as $key) {
            if (! $pls->featureEnabled($tenantId, $key)) { $blocked = $key; break; }
        }
        if ($blocked === null) {
            return;
        }

        $label = PlanLimitService::FEATURE_KEYS[$blocked] ?? $blocked;
        $msg   = $label . ' is not enabled for your organization. Please contact your administrator.';

        if ($request->isAJAX()) {
            return service('response')->setStatusCode(403)
                ->setJSON(['error' => 'feature_disabled', 'feature' => $blocked, 'message' => $msg]);
        }
        return redirect()->to(base_url($this->fallbackFor()))->with('error', $msg);
    }

    /**
     * Every feature key whose prefix matches this path. A nested route answers to
     * its own flag AND to any parent prefix's flag.
     *
     * @return list<string>
     */
    private function featuresFor(string $path): array
    {
        $keys = [];
        foreach (self::MAP as $prefix => $key) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                $keys[] = $key;
            }
        }
        return array_values(array_unique($keys));
    }

    /**
     * Somewhere the current principal can definitely land, that will actually
     * show them the message.
     *
     * Admin-side roles go to Plan & Usage: it renders flash errors (the school
     * dashboard does not, so the redirect would be silent) and it is the page
     * that lists which features the tenant has — the same destination
     * SubscriptionGate uses. It is never feature-gated, so this cannot loop.
     *
     * Parents get 'logout': with parent_portal off they have no reachable page,
     * and bouncing them to parent/login would loop (Auth::parentLogin sends a
     * logged-in parent straight back to the gated dashboard). Auth::parentLoginProcess
     * refuses the login up front with a proper message, so this only catches
     * sessions that were already open when the flag was switched off.
     */
    private function fallbackFor(): string
    {
        return match (session()->get('user_role')) {
            'teacher', 'asst_teacher' => 'teacher/dashboard',
            'student'                 => 'student/dashboard',
            'parent'                  => 'logout',
            default                   => 'admin/plan-usage',
        };
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
