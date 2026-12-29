<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\BatchCommunicationService;
use App\Services\SavedViewService;
use App\Models\AdminStudentModel;

/**
 * Batch Communication — E013.4 §2/§3.
 *
 * Unpacks the request and hands off to BatchCommunicationService, which resolves
 * recipients and delegates the actual send to CommunicationService::sendBroadcast.
 * No messaging logic here.
 */
class BatchComm extends BaseController
{
    private BatchCommunicationService $svc;
    private int    $tenantId;
    private int    $userId;
    private string $role;

    public function __construct()
    {
        $this->role     = (string) session()->get('user_role');
        $this->userId   = (int) session()->get('user_id');
        $this->tenantId = (int) session()->get('tenant_id');

        if ($this->tenantId <= 0
            || !in_array($this->role, ['school_admin', 'affiliate_admin', 'staff', 'teacher'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc = new BatchCommunicationService($this->tenantId, $this->userId, $this->role);
    }

    /** GET admin/batch-comm/scopes — what this user may send to (drives the UI). */
    public function scopes(): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response->setJSON(['ok' => true, 'scopes' => $this->svc->availableScopes()]);
    }

    /** POST admin/batch-comm/preview — "this will reach N people", before sending. */
    public function preview(): \CodeIgniter\HTTP\ResponseInterface
    {
        $scope  = (string) $this->request->getPost('scope');
        $params = $this->resolveParams($scope);

        $r = $this->svc->resolve($scope, $params);
        return $this->response->setStatusCode($r['ok'] ? 200 : 422)->setJSON([
            'ok'    => $r['ok'],
            'count' => $r['count'],
            'error' => $r['error'],
        ]);
    }

    /** POST admin/batch-comm/send */
    public function send(): \CodeIgniter\HTTP\ResponseInterface
    {
        $scope = (string) $this->request->getPost('scope');
        $r = $this->svc->send(
            $scope,
            (string) $this->request->getPost('title'),
            (string) $this->request->getPost('body'),
            $this->resolveParams($scope)
        );
        return $this->response->setStatusCode($r['ok'] ? 200 : 422)->setJSON($r);
    }

    /**
     * Build the service params from the request.
     *
     * "Filtered results" and "Saved views" are not extra recipient types — they
     * resolve to a concrete student id list using the module's OWN filter code
     * (AdminStudentModel), then send as selected_students. That keeps one
     * definition of what a filter means.
     */
    private function resolveParams(string $scope): array
    {
        $params = [
            'scope_id'        => (int) ($this->request->getPost('scope_id') ?? 0),
            'include_teacher' => (bool) $this->request->getPost('include_teacher'),
            'ids'             => (array) ($this->request->getPost('ids') ?? []),
        ];

        // From a saved view: load its filters, then run the module's own query.
        $viewId = (int) ($this->request->getPost('saved_view_id') ?? 0);
        if ($viewId > 0) {
            $views = new SavedViewService($this->tenantId, $this->userId);
            $v = $views->find($viewId);
            if ($v && $v['module'] === 'students') {
                $params['ids'] = $this->studentIdsForFilters($v['filters']);
            }
            return $params;
        }

        // From the current filter bar: same path, filters straight off the request.
        if ($this->request->getPost('use_filters')) {
            $params['ids'] = $this->studentIdsForFilters([
                'status' => (string) ($this->request->getPost('status') ?? ''),
                'q'      => (string) ($this->request->getPost('q') ?? ''),
            ]);
        }
        return $params;
    }

    /**
     * Reuse AdminStudentModel::idsForTenant — the exact query the roster and
     * "select all" already use, so a filtered send always matches what the admin
     * can see on screen. Capped by the model at 500.
     *
     * @return int[]
     */
    private function studentIdsForFilters(array $filters): array
    {
        $status = (string) ($filters['status'] ?? '');
        return (new AdminStudentModel())->idsForTenant($this->tenantId, [
            'status'   => ($status === '' || $status === 'all' || $status === 'archived') ? null : $status,
            'search'   => $filters['q'] ?? null,
            'archived' => ($status === 'archived'),
        ]);
    }
}
