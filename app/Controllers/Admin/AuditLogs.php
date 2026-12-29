<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditModel;

/**
 * Phase 13 — Step 39 Audit Log viewer.
 * super_admin sees platform-wide; school_admin sees their tenant (+ global).
 */
class AuditLogs extends BaseController
{
    private AuditModel $model;
    private string $role;
    private int    $tenantId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');

        if (!in_array($this->role, ['super_admin', 'school_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model = new AuditModel();
    }

    public function index(): string
    {
        $scope = $this->role === 'super_admin' ? null : $this->tenantId;

        $filters = [
            'action'    => $this->request->getGet('action')    ?: null,
            'search'    => $this->request->getGet('search')    ?: null,
            'date_from' => $this->request->getGet('date_from') ?: null,
            'date_to'   => $this->request->getGet('date_to')   ?: null,
        ];

        $perPage = 50;
        $page    = max(1, (int)($this->request->getGet('page') ?: 1));
        $offset  = ($page - 1) * $perPage;
        $total   = $this->model->countLogs($scope, $filters);

        return view('admin/audit/index', [
            'title'   => 'Audit Logs',
            'role'    => $this->role,
            'logs'    => $this->model->getLogs($scope, $filters, $perPage, $offset),
            'stats'   => $this->model->getStats($scope),
            'actions' => AuditModel::ACTIONS,
            'filters' => $filters,
            'page'    => $page,
            'perPage' => $perPage,
            'total'   => $total,
        ]);
    }
}
