<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * E011 — Global Command Center search endpoint for Admin portal.
 * Queries ONLY nato_search_index (no N+1, no multi-table scans).
 * Tenant-isolated; returns grouped JSON results.
 */
class CommandSearch extends BaseController
{
    private int  $tenantId;
    private bool $isSuperAdmin;

    public function __construct()
    {
        $role = (string) session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'rental_affiliate_admin', 'staff', 'super_admin'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenantId     = (int) session()->get('tenant_id');
        $this->isSuperAdmin = ($role === 'super_admin');
    }

    public function search(): \CodeIgniter\HTTP\ResponseInterface
    {
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        if (strlen($q) < 1) {
            return $this->response->setJSON(['results' => [], 'total' => 0]);
        }

        $db = \Config\Database::connect();

        // Super admin searches ALL tenants (no tenant_id filter)
        $b = $db->table('nato_search_index si')
            ->where('si.searchable', 1)
            ->groupStart()
                ->like('si.title',    $q)
                ->orLike('si.subtitle', $q)
                ->orLike('si.keywords', $q)
            ->groupEnd();

        if ($this->isSuperAdmin) {
            // Cross-tenant: join tenant name for display
            $b->select('si.*, t.name AS tenant_name')
              ->join('nato_tenants t', 't.id = si.tenant_id', 'left');
        } else {
            $b->select('si.*')
              ->where('si.tenant_id', $this->tenantId);
        }

        $rows = $b->orderBy('si.entity_type', 'ASC')
                  ->orderBy('si.title',       'ASC')
                  ->limit($this->isSuperAdmin ? 80 : 50)
                  ->get()->getResultArray();

        return $this->response->setJSON([
            'results' => $this->groupResults($rows),
            'total'   => count($rows),
        ]);
    }

    private function groupResults(array $rows): array
    {
        $order = ['student', 'teacher', 'parent', 'class', 'semester', 'location', 'product', 'event', 'invoice', 'payment', 'conversation', 'goal', 'achievement', 'affiliate'];
        $groups = [];
        foreach ($rows as $r) {
            $t = $r['entity_type'];
            $groups[$t][] = $r;
        }
        $sorted = [];
        foreach ($order as $type) {
            if (!empty($groups[$type])) {
                $sorted[$type] = $groups[$type];
            }
        }
        foreach ($groups as $type => $items) {
            if (!isset($sorted[$type])) { $sorted[$type] = $items; }
        }
        return $sorted;
    }
}
