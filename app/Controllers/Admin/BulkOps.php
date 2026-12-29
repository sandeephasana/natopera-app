<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\BulkOperationService;

/**
 * Bulk Operations endpoint — E013 §1.
 *
 * A single POST target that every list screen can submit a selection to. All
 * rules (permissions, tenant scoping, feature flags, per-row error isolation,
 * the run record and the audit entry) live in BulkOperationService — this
 * controller only unpacks the request and returns JSON.
 */
class BulkOps extends BaseController
{
    private BulkOperationService $svc;
    private string $role;
    private int    $tenantId;

    public function __construct()
    {
        $this->role     = (string) session()->get('user_role');
        $this->tenantId = (int) session()->get('tenant_id');

        // Bulk operations are tenant-scoped; super_admin has no tenant of its own.
        if ($this->tenantId <= 0
            || !in_array($this->role, ['school_admin', 'affiliate_admin', 'staff', 'teacher'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc = new BulkOperationService($this->tenantId, $this->role);
    }

    /** POST admin/bulk/run — { operation, ids[], ...params } */
    public function run(): \CodeIgniter\HTTP\ResponseInterface
    {
        $operation = (string) $this->request->getPost('operation');
        $ids       = (array)  ($this->request->getPost('ids') ?? []);

        $params = $this->request->getPost();
        unset($params['operation'], $params['ids']);

        $result = $this->svc->run($operation, $ids, $params);

        return $this->response
            ->setStatusCode($result['ok'] ? 200 : 422)
            ->setJSON($result);
    }

    /** GET admin/bulk/operations — what this user may actually run (drives the UI). */
    public function operations(): \CodeIgniter\HTTP\ResponseInterface
    {
        $out = [];
        foreach (BulkOperationService::OPERATIONS as $key => [$label, $entity, $roles]) {
            if ($this->svc->can($key)) {
                $out[] = ['key' => $key, 'label' => $label, 'entity' => $entity];
            }
        }
        return $this->response->setJSON(['operations' => $out]);
    }

    /**
     * POST admin/bulk/export — CSV of the current selection.
     *
     * Export deliberately does NOT go through BulkOperationService::run(): run()
     * returns a success/fail tally, while this streams a file. It still honours
     * the same tenant scoping and 500-record limit, and is audited.
     */
    public function export(): \CodeIgniter\HTTP\ResponseInterface
    {
        $entity = (string) ($this->request->getPost('entity_type') ?: 'student');
        $ids    = array_values(array_unique(array_filter(array_map('intval', (array) ($this->request->getPost('ids') ?? [])))));

        if ($ids === []) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Nothing selected.']);
        }
        if (count($ids) > 500) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Too many records selected (max 500).']);
        }
        if ($entity !== 'student') {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Export is only available for students.']);
        }

        $db = \Config\Database::connect();
        // Tenant scoping in the query itself — a forged id simply returns nothing.
        $rows = $db->table('nato_students s')
            ->select("CONCAT(s.first_name,' ',s.last_name) AS name, s.student_code, s.student_login_id, s.phone,
                      s.parent_name, s.parent_email, s.parent_phone, s.status, s.created_at,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.student_id=s.id AND e.status='active') AS classes,
                      (SELECT COALESCE(SUM(o.due_amount),0) FROM nato_orders o
                        WHERE o.student_id=s.id AND o.status IN('pending','overdue','partial')) AS fees_due")
            ->where('s.tenant_id', $this->tenantId)
            ->whereIn('s.id', $ids)
            ->orderBy('s.first_name', 'ASC')
            ->get()->getResultArray();

        if ($rows === []) {
            return $this->response->setStatusCode(422)
                ->setJSON(['ok' => false, 'message' => 'None of the selected records belong to your organization.']);
        }

        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Name', 'Student ID', 'Login ID', 'Phone', 'Parent', 'Parent Email', 'Parent Phone',
                       'Status', 'Joined', 'Active Classes', 'Fees Due']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['name'], $r['student_code'], $r['student_login_id'], $r['phone'],
                $r['parent_name'], $r['parent_email'], $r['parent_phone'],
                ucfirst((string) $r['status']),
                $r['created_at'] ? date('Y-m-d', strtotime($r['created_at'])) : '',
                $r['classes'], number_format((float) $r['fees_due'], 2),
            ]);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        \App\Models\AuditModel::record('bulk_export', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => $entity,
            'description' => 'Exported ' . count($rows) . ' selected student(s) to CSV',
        ]);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="students-selected-' . date('Ymd-His') . '.csv"')
            ->setBody($csv);
    }

    /** GET admin/bulk/history — §5 Bulk Operations History, with filters. */
    public function history(): string
    {
        $filters = [
            'operation' => (string) ($this->request->getGet('operation') ?? ''),
            'status'    => (string) ($this->request->getGet('status') ?? ''),
            'from'      => (string) ($this->request->getGet('from') ?? ''),
            'to'        => (string) ($this->request->getGet('to') ?? ''),
        ];

        return view('admin/bulk/history', [
            'title'      => 'Bulk Operations History',
            'runs'       => $this->svc->history($filters, 200),
            'filters'    => $filters,
            'operations' => BulkOperationService::OPERATIONS,
            'stats'      => $this->svc->historyStats(),
        ]);
    }
}
