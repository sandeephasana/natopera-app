<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\TenantModel;

class Support extends BaseController
{
    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        // returnToSuperAdmin must be reachable while impersonating (role is not super_admin).
        // Allow it when _super_session exists in the session.
        $isSuperAdmin   = session()->get('user_role') === 'super_admin';
        $isReturning    = session()->get('_super_session') !== null;
        $currentMethod  = service('router')->methodName();

        if (!$isSuperAdmin && !($isReturning && $currentMethod === 'returnToSuperAdmin')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->db = \Config\Database::connect();
    }

    public function index(): string
    {
        $search = $this->request->getGet('q') ?: '';
        // E012.1: archived tenants cannot be impersonated (see loginAs), so keep
        // them off the support list rather than offering an action that fails.
        $q = $this->db->table('nato_tenants t')
            ->select('t.id, t.name, t.email, t.type, t.status, t.is_rental,
                      (SELECT COUNT(*) FROM nato_users WHERE tenant_id=t.id AND status="active") AS user_count')
            ->where('t.type IN ("school","affiliate")')
            ->whereNotIn('t.status', \App\Models\TenantModel::BLOCKED_STATUSES)
            ->where('t.is_rental', 0);
        if ($search) $q->groupStart()->like('t.name', $search)->orLike('t.email', $search)->groupEnd();
        $tenants = $q->orderBy('t.name')->get()->getResultArray();

        return view('admin/support/index', [
            'title'   => 'Support Tools',
            'tenants' => $tenants,
            'search'  => $search,
        ]);
    }

    public function loginAs(int $tenantId): \CodeIgniter\HTTP\RedirectResponse
    {
        $tenantModel = new TenantModel();
        $tenant      = $tenantModel->find($tenantId);
        if (!$tenant) return redirect()->back()->with('error', 'Tenant not found.');

        // E012.1: impersonation bypasses the login guard, so it is the one
        // remaining door into an archived tenant — keep it shut.
        if (!$tenantModel->isOperational($tenantId)) {
            \App\Models\AuditModel::record('login_as_denied', [
                'entity_type' => 'tenant',
                'entity_id'   => $tenantId,
                'description' => 'Blocked impersonation of archived tenant "' . $tenant['name'] . '"',
            ]);
            return redirect()->back()->with('error', 'This organization is archived. Unarchive it before signing in as its admin.');
        }

        // Find school_admin or first active user for the tenant
        $admin = $this->db->table('nato_users')
            ->where('tenant_id', $tenantId)
            ->whereIn('role', ['school_admin', 'affiliate_admin', 'staff'])
            ->where('status', 'active')
            ->orderBy('FIELD(role,"school_admin","affiliate_admin","staff")')
            ->limit(1)->get()->getRowArray();

        if (!$admin) return redirect()->back()->with('error', 'No active admin user found for this tenant.');

        // Save the super admin session
        $superSession = session()->get();
        session()->set('_super_session', $superSession);
        session()->set('_impersonating', true);
        session()->set('_impersonate_tenant', $tenant['name']);
        session()->set('_impersonate_return', base_url('admin/support'));
        session()->set('_impersonate_started_at', time());

        // Set the impersonated session
        $avatar = $admin['avatar'] ?? 'assets/images/users/avatar-1.jpg';
        if (empty($avatar) || !file_exists(FCPATH . $avatar)) {
            $avatar = 'assets/images/users/avatar-1.jpg';
        }

        session()->set([
            'user_id'     => $admin['id'],
            'tenant_id'   => $tenant['id'],
            'user_role'   => $admin['role'],
            'user_email'  => $admin['email'],
            'user_name'   => trim($admin['first_name'] . ' ' . $admin['last_name']),
            'user_avatar' => $avatar,
            'tenant_name' => $tenant['name'],
            'tenant_logo' => $tenant['logo'] ?? null,
            'plan_id'     => $tenant['plan_id'] ?? null,
            'is_rental'   => (int)($tenant['is_rental'] ?? 0),
            'isLoggedIn'  => true,
        ]);

        \App\Models\AuditModel::record('login_as', [
            'entity_type' => 'tenant',
            'entity_id'   => $tenantId,
            'description' => 'super_admin impersonated "' . $tenant['name'] . '" (user #' . $admin['id'] . ')',
        ]);

        return redirect()->to(base_url('admin/dashboard'))
            ->with('success', 'Viewing as ' . $tenant['name']);
    }

    public function returnToSuperAdmin(): \CodeIgniter\HTTP\RedirectResponse
    {
        $super = session()->get('_super_session');
        if (!$super) return redirect()->to(base_url('admin/dashboard'));

        $returnTo = session()->get('_impersonate_return') ?: base_url('admin/support');

        session()->destroy();
        session()->start();
        session()->set($super);

        return redirect()->to($returnTo)->with('success', 'Returned to super admin.');
    }

    public function systemLogs(): string
    {
        $logDir = WRITEPATH . 'logs/';
        $files  = glob($logDir . 'log-*.log');
        rsort($files);

        $selectedFile = $this->request->getGet('file');
        $lines        = [];
        $filename     = '';

        if ($selectedFile && in_array($logDir . $selectedFile, $files)) {
            $path     = $logDir . $selectedFile;
            $filename = $selectedFile;
            $all      = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $lines    = array_slice(array_reverse($all), 0, 300);
        } elseif (!empty($files)) {
            $path     = $files[0];
            $filename = basename($path);
            $all      = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $lines    = array_slice(array_reverse($all), 0, 300);
        }

        return view('admin/support/system_logs', [
            'title'    => 'System Logs',
            'files'    => array_map('basename', $files),
            'lines'    => $lines,
            'selected' => $filename,
        ]);
    }

    public function notificationLogs(): string
    {
        $filters = [
            'type'   => $this->request->getGet('type')   ?: '',
            'search' => $this->request->getGet('q')      ?: '',
        ];

        $q = $this->db->table('nato_notifications n')
            ->select('n.*, t.name AS tenant_name')
            ->join('nato_tenants t', 't.id = n.tenant_id', 'left')
            ->orderBy('n.created_at', 'DESC')
            ->limit(200);

        if ($filters['type'])   $q->where('n.type', $filters['type']);
        if ($filters['search']) $q->groupStart()->like('n.title', $filters['search'])->orLike('n.body', $filters['search'])->groupEnd();

        $logs = $q->get()->getResultArray();

        return view('admin/support/notification_logs', [
            'title'   => 'Notification Logs',
            'logs'    => $logs,
            'filters' => $filters,
        ]);
    }
}
