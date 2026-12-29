<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\PlanLimitService;
use App\Models\TenantModel;

/**
 * E012 — Feature Flags
 * Super admin toggles per-tenant features via PlanLimitService::setFeature().
 * All changes are audited. The backing store is nato_tenant_features (JSON blob).
 */
class FeatureFlags extends BaseController
{
    private PlanLimitService $pls;
    private TenantModel      $tenantModel;

    public function __construct()
    {
        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->pls         = new PlanLimitService();
        $this->tenantModel = new TenantModel();
    }

    public function index(): string
    {
        $q      = $this->request->getGet('q');
        $type   = $this->request->getGet('type');
        $db     = \Config\Database::connect();

        $builder = $db->table('nato_tenants t')
            ->select('t.id, t.name, t.type, t.is_rental, t.status, t.logo, p.name AS plan_name')
            ->join('nato_plans p', 'p.id = t.plan_id', 'left')
            ->whereNotIn('t.status', ['archived'])
            ->orderBy('t.type ASC, t.name ASC');

        if ($q)    { $builder->like('t.name', $q); }
        if ($type) { $builder->where('t.type', $type); }

        $tenants  = $builder->get()->getResultArray();
        $features = [];
        foreach ($tenants as $t) {
            $features[(int) $t['id']] = $this->pls->features((int) $t['id']);
        }

        return view('admin/feature_flags/index', [
            'title'         => 'Feature Flags',
            'tenants'       => $tenants,
            'features'      => $features,
            'featureKeys'   => PlanLimitService::FEATURE_KEYS,
            'featureGroups' => PlanLimitService::FEATURE_GROUPS,
            'filters'       => ['q' => $q, 'type' => $type],
        ]);
    }

    /** AJAX: toggle a single feature for a tenant. */
    public function toggle(int $tenantId): \CodeIgniter\HTTP\Response
    {
        $key     = $this->request->getPost('key');
        $enabled = filter_var($this->request->getPost('enabled'), FILTER_VALIDATE_BOOLEAN);

        if (!array_key_exists($key, PlanLimitService::FEATURE_KEYS)) {
            return $this->response->setJSON(['success' => false, 'error' => 'Unknown feature key']);
        }

        $tenant = $this->tenantModel->find($tenantId);
        if (!$tenant) {
            return $this->response->setJSON(['success' => false, 'error' => 'Tenant not found']);
        }

        $this->pls->setFeature($tenantId, $key, $enabled);

        \App\Models\AuditModel::record('feature_flag_changed', [
            'tenant_id'   => $tenantId,
            'entity_type' => 'tenant',
            'entity_id'   => $tenantId,
            'description' => 'Feature "' . PlanLimitService::FEATURE_KEYS[$key] . '" '
                . ($enabled ? 'enabled' : 'disabled')
                . ' for "' . $tenant['name'] . '" by super_admin',
        ]);

        return $this->response->setJSON([
            'success' => true,
            'enabled' => $enabled,
            'feature' => PlanLimitService::FEATURE_KEYS[$key],
        ]);
    }

    /** Bulk-set all features for a tenant (used by "Enable All / Disable All"). */
    public function bulkSet(int $tenantId): \CodeIgniter\HTTP\Response
    {
        $enabled = filter_var($this->request->getPost('enabled'), FILTER_VALIDATE_BOOLEAN);
        $tenant  = $this->tenantModel->find($tenantId);
        if (!$tenant) {
            return $this->response->setJSON(['success' => false, 'error' => 'Tenant not found']);
        }

        foreach (array_keys(PlanLimitService::FEATURE_KEYS) as $key) {
            $this->pls->setFeature($tenantId, $key, $enabled);
        }

        \App\Models\AuditModel::record('feature_flag_changed', [
            'tenant_id'   => $tenantId,
            'entity_type' => 'tenant',
            'entity_id'   => $tenantId,
            'description' => 'All features ' . ($enabled ? 'enabled' : 'disabled')
                . ' for "' . $tenant['name'] . '" by super_admin',
        ]);

        return $this->response->setJSON(['success' => true, 'enabled' => $enabled]);
    }
}
