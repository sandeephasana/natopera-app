<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditModel;

/**
 * E012 — Global Activity Timeline
 * Platform-wide audit feed: every action across all tenants, filterable.
 */
class ActivityTimeline extends BaseController
{
    public function __construct()
    {
        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    public function index(): string
    {
        $filters = [
            'action'    => $this->request->getGet('action') ?: '',
            'search'    => $this->request->getGet('q')      ?: '',
            'date_from' => $this->request->getGet('date_from') ?: '',
            'date_to'   => $this->request->getGet('date_to')   ?: '',
            'tenant_id' => $this->request->getGet('tenant_id') ? (int) $this->request->getGet('tenant_id') : null,
        ];

        $page    = max(1, (int) ($this->request->getGet('page') ?: 1));
        $perPage = 60;
        $offset  = ($page - 1) * $perPage;

        $auditModel = new AuditModel();
        $db         = \Config\Database::connect();

        // Build query — tenant_id=null means all tenants (super admin view)
        $b = $db->table('nato_audit_logs a')
            ->select('a.id, a.tenant_id, a.user_id, a.actor_name, a.action,
                      a.entity_type, a.entity_id, a.description, a.ip_address,
                      a.created_at, t.name AS tenant_name, t.type AS tenant_type')
            ->join('nato_tenants t', 't.id = a.tenant_id', 'left')
            ->orderBy('a.created_at', 'DESC')
            ->limit($perPage, $offset);

        if (!empty($filters['action']))    { $b->where('a.action', $filters['action']); }
        if (!empty($filters['search']))    {
            $b->groupStart()
              ->like('a.actor_name', $filters['search'])
              ->orLike('a.description', $filters['search'])
              ->orLike('t.name', $filters['search'])
              ->groupEnd();
        }
        if (!empty($filters['date_from'])) { $b->where('a.created_at >=', $filters['date_from'] . ' 00:00:00'); }
        if (!empty($filters['date_to']))   { $b->where('a.created_at <=', $filters['date_to']   . ' 23:59:59'); }
        if (!empty($filters['tenant_id'])) { $b->where('a.tenant_id', $filters['tenant_id']); }

        $logs = $b->get()->getResultArray();

        // Count
        $bc = $db->table('nato_audit_logs a')
            ->join('nato_tenants t', 't.id = a.tenant_id', 'left');
        if (!empty($filters['action']))    { $bc->where('a.action', $filters['action']); }
        if (!empty($filters['search']))    {
            $bc->groupStart()
               ->like('a.actor_name', $filters['search'])
               ->orLike('a.description', $filters['search'])
               ->orLike('t.name', $filters['search'])
               ->groupEnd();
        }
        if (!empty($filters['date_from'])) { $bc->where('a.created_at >=', $filters['date_from'] . ' 00:00:00'); }
        if (!empty($filters['date_to']))   { $bc->where('a.created_at <=', $filters['date_to']   . ' 23:59:59'); }
        if (!empty($filters['tenant_id'])) { $bc->where('a.tenant_id', $filters['tenant_id']); }
        $total = $bc->countAllResults();

        // Summary stats (always platform-wide)
        $stats = [
            'today'   => (int) $db->table('nato_audit_logs')->where('created_at >=', date('Y-m-d') . ' 00:00:00')->countAllResults(),
            'logins'  => (int) $db->table('nato_audit_logs')->where('action', 'login')->where('created_at >=', date('Y-m-d') . ' 00:00:00')->countAllResults(),
            'fails'   => (int) $db->table('nato_audit_logs')->where('action', 'login_failed')->where('created_at >=', date('Y-m-d') . ' 00:00:00')->countAllResults(),
            'total'   => (int) $db->table('nato_audit_logs')->countAllResults(),
        ];

        // Distinct actions for filter dropdown
        $actionList = $db->query("SELECT DISTINCT action FROM nato_audit_logs ORDER BY action")->getResultArray();

        // Tenants for filter dropdown
        $tenants = $db->query("SELECT id, name, type FROM nato_tenants ORDER BY type, name")->getResultArray();

        return view('admin/activity/timeline', [
            'title'      => 'Global Activity Timeline',
            'logs'       => $logs,
            'total'      => $total,
            'stats'      => $stats,
            'filters'    => $filters,
            'page'       => $page,
            'perPage'    => $perPage,
            'pages'      => (int) ceil($total / $perPage),
            'actionList' => $actionList,
            'tenants'    => $tenants,
            'auditMeta'  => AuditModel::ACTIONS,
        ]);
    }
}
