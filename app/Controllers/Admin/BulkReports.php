<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\BulkReportService;

/**
 * Bulk Reports — E013.5 §2.
 *
 * Thin: BulkReportService owns which report + which format; the data itself
 * always comes from ReportModel/PerformanceModel. This unpacks the request,
 * streams the file, and records the run.
 */
class BulkReports extends BaseController
{
    private BulkReportService $svc;
    private int    $tenantId;
    private string $role;

    public function __construct()
    {
        $this->role     = (string) session()->get('user_role');
        $this->tenantId = (int) session()->get('tenant_id');

        if ($this->tenantId <= 0
            || !in_array($this->role, ['school_admin', 'affiliate_admin', 'staff', 'teacher'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc = new BulkReportService($this->tenantId, (int) session()->get('user_id'), $this->role);
    }

    public function index(): string
    {
        return view('admin/reports/bulk', [
            'title'   => 'Bulk Reports',
            'reports' => $this->svc->available(),
            'history' => $this->svc->history(20),
        ]);
    }

    /**
     * POST admin/bulk-reports/generate/(report_key)/(format)
     *
     * Accepts either an explicit selection (ids[]) from a list's "select all",
     * or the module's current filters — the same two shapes Batch
     * Communication accepts, kept consistent rather than inventing a third.
     */
    public function generate(string $key, string $format): \CodeIgniter\HTTP\ResponseInterface
    {
        $ids     = array_map('intval', (array) ($this->request->getPost('ids') ?? []));
        $filters = (array) ($this->request->getPost('filters') ?? []);

        $built = $this->svc->build($key, $filters, $ids);
        if (!$built['ok']) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => $built['error']]);
        }

        $file = $this->svc->render($built, $format);
        $this->svc->record($key, $format, array_merge($filters, ['selection' => count($ids)]), $built['count']);

        $res = $this->response->setBody($file['body']);
        if ($file['content_type']) {
            $res->setHeader('Content-Type', $file['content_type']);
        }
        if (str_ends_with($file['filename'], '.csv') || str_ends_with($file['filename'], '.xls')) {
            $res->setHeader('Content-Disposition', 'attachment; filename="' . $file['filename'] . '"');
        }
        return $res;
    }

    /** POST admin/bulk-reports/preview/(report_key) — row count before generating. */
    public function preview(string $key): \CodeIgniter\HTTP\ResponseInterface
    {
        $ids     = array_map('intval', (array) ($this->request->getPost('ids') ?? []));
        $filters = (array) ($this->request->getPost('filters') ?? []);
        $built   = $this->svc->build($key, $filters, $ids);

        return $this->response->setStatusCode($built['ok'] ? 200 : 422)->setJSON([
            'ok' => $built['ok'], 'count' => $built['count'], 'error' => $built['error'],
        ]);
    }
}
