<?php

namespace App\Filters;

use App\Services\SetupProgressService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * First-login redirect to the School Setup Dashboard (V1.1-008).
 *
 * Mapped ONLY to the school dashboard route. When a freshly activated school
 * admin lands on their dashboard for the very first time, they are sent to the
 * setup checklist once. After that (or once dismissed) this never fires again.
 *
 * Implemented as a filter so no existing controller or the authentication flow
 * has to change — the same approach AdminAuth already uses for the forced
 * password change.
 */
class SetupGate implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('isLoggedIn')) {
            return null;
        }

        // Only the tenant owner roles have a setup checklist.
        if (! in_array(session()->get('user_role'), ['school_admin', 'staff'], true)) {
            return null;
        }

        $tenantId = (int) session()->get('tenant_id');
        if ($tenantId <= 0) {
            return null;
        }

        try {
            $setup = new SetupProgressService();

            // Fire once: never after the first visit, never once dismissed.
            if ($setup->hasSeenSetup($tenantId) || $setup->isDismissed($tenantId)) {
                return null;
            }

            return redirect()->to(base_url('admin/school-setup'));
        } catch (\Throwable $e) {
            // A problem here must never block someone reaching their dashboard.
            log_message('error', 'SetupGate failed: ' . $e->getMessage());
            return null;
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
