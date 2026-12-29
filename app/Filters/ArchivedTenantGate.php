<?php

namespace App\Filters;

use App\Models\TenantModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * E012.1 — Archived tenants are out of service.
 *
 * Auth::blockArchivedTenant() stops an archived organization signing in, but a
 * session that was already open when the super admin archived the school would
 * otherwise keep working — and could keep taking payments. This filter closes
 * that window on every request.
 *
 * The status rule itself lives in TenantModel::BLOCKED_STATUSES; nothing here
 * tests status strings of its own.
 *
 * Super admin (no tenant of their own) is unaffected. Support impersonation is
 * handed back to the super admin session rather than destroyed, so they never
 * lose their _super_session — Support::loginAs already refuses to enter an
 * archived tenant, so this only fires if a tenant is archived mid-session.
 */
class ArchivedTenantGate implements FilterInterface
{
    /** Paths that must stay reachable so a blocked session can unwind cleanly. */
    private const ALLOW = [
        'admin/support/return',
        'logout',
        'admin/logout',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('isLoggedIn')) {
            return;
        }
        $tenantId = (int) session()->get('tenant_id');
        if ($tenantId <= 0) {
            return; // super admin / legacy HR roles have no tenant
        }

        $path = trim(uri_string(), '/');
        foreach (self::ALLOW as $allowed) {
            if ($path === $allowed || str_starts_with($path, $allowed . '/')) {
                return;
            }
        }

        if ((new TenantModel())->isOperational($tenantId)) {
            return;
        }

        $msg = 'This organization has been archived and is no longer active.';

        // Impersonating super admin → bounce back to their own session.
        if (session()->get('_impersonating')) {
            return redirect()->to(base_url('admin/support/return'))->with('error', $msg);
        }

        \App\Models\AuditModel::record('session_revoked_archived', [
            'tenant_id'   => $tenantId,
            'entity_type' => 'tenant',
            'entity_id'   => $tenantId,
            'description' => 'Session ended — tenant archived while ' . (session()->get('user_role') ?: 'user') . ' was signed in',
        ]);

        $role = session()->get('user_role');
        session()->destroy();

        $loginUrl = match ($role) {
            'student'                 => 'student/login',
            'teacher', 'asst_teacher' => 'teacher/login',
            'parent'                  => 'parent/login',
            'school_admin', 'staff'   => 'school/login',
            'affiliate_admin'         => 'affiliate/login',
            default                   => 'admin/login',
        };

        if ($request->isAJAX()) {
            return service('response')->setStatusCode(403)
                ->setJSON(['error' => 'tenant_archived', 'message' => $msg, 'redirect' => base_url($loginUrl)]);
        }
        return redirect()->to(base_url($loginUrl))->with('error', $msg);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
