<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\ImportService;
use App\Services\SpreadsheetReader;

/**
 * Import Wizard — E013.2.
 *
 * Upload → Validate → Preview → Resolve → Import → Summary.
 *
 * All rules live in ImportService; this controller only moves the request
 * through the steps. Uploaded files are parsed and discarded — nothing is
 * written to disk, so there is nothing to clean up or leak.
 */
class ImportWizard extends BaseController
{
    private ImportService $svc;
    private int    $tenantId;
    private string $role;

    public function __construct()
    {
        $this->role     = (string) session()->get('user_role');
        $this->tenantId = (int) session()->get('tenant_id');

        // Tenant-scoped: super_admin has no tenant of its own to import into.
        if ($this->tenantId <= 0 || !in_array($this->role, ['school_admin', 'affiliate_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc = new ImportService($this->tenantId, $this->role);
    }

    /** Step 1 — pick a module and upload. */
    public function index(): string
    {
        return view('admin/import/index', [
            'title'   => 'Import Wizard',
            'types'   => $this->svc->availableTypes(),
            'history' => $this->svc->history(10),
            'maxMb'   => round(SpreadsheetReader::MAX_BYTES / 1048576),
            'maxRows' => SpreadsheetReader::MAX_ROWS,
        ]);
    }

    /** Step 2 — validate the upload, then hand off to the preview. */
    public function upload(): \CodeIgniter\HTTP\RedirectResponse
    {
        $type = (string) $this->request->getPost('entity_type');
        if (!ImportService::isValidType($type) || !$this->svc->can($type)) {
            return redirect()->to(base_url('admin/import'))->with('error', 'That import type is not available to you.');
        }

        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid()) {
            $msg = $file ? $file->getErrorString() : 'Please choose a file to upload.';
            // PHP rejects oversize uploads before we see them — say so plainly.
            if ($file && in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                $msg = 'That file is larger than the server upload limit.';
            }
            return redirect()->to(base_url('admin/import'))->with('error', $msg);
        }
        if ($file->getSize() > SpreadsheetReader::MAX_BYTES) {
            return redirect()->to(base_url('admin/import'))
                ->with('error', 'File is larger than ' . round(SpreadsheetReader::MAX_BYTES / 1048576) . ' MB.');
        }

        // Parse straight from the temp upload; the reader validates the real
        // format from the file's bytes, not its name or the client's mime.
        $res = $this->svc->validateFile($type, $file->getTempName(), $file->getClientName());
        if (!$res['ok']) {
            return redirect()->to(base_url('admin/import'))->with('error', $res['error']);
        }
        return redirect()->to(base_url('admin/import/preview/' . $res['batch_id']));
    }

    /** Step 3/4 — preview + resolve. */
    public function preview(int $batchId): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $summary = $this->svc->summary($batchId);
        if (!$summary) {
            return redirect()->to(base_url('admin/import'))->with('error', 'Import batch not found.');
        }
        return view('admin/import/preview', [
            'title'   => 'Import Preview',
            'summary' => $summary,
            'batch'   => $summary['batch'],
            'rows'    => $this->svc->rows($batchId, null, 200),
            'types'   => ImportService::TYPES,
        ]);
    }

    /** Step 5 — commit the valid rows. */
    public function run(int $batchId): \CodeIgniter\HTTP\RedirectResponse
    {
        $r = $this->svc->import($batchId);
        // V1.2.000 — compact success burst with the VERIFIED imported count (only when at least one row imported).
        if (!empty($r['ok']) && (int) ($r['imported'] ?? 0) > 0) {
            $b = $this->svc->batch($batchId) ?: [];
            (new \App\Services\CelebrationService())->importCompleted(
                (int) session()->get('tenant_id'), (int) session()->get('user_id'), $batchId, (int) $r['imported'],
                (string) ($b['type'] ?? $b['import_type'] ?? 'records')
            );
        }
        return redirect()->to(base_url('admin/import/summary/' . $batchId))
            ->with($r['ok'] ? 'success' : 'error', $r['message']);
    }

    /** Step 6 — summary. */
    public function summary(int $batchId): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $summary = $this->svc->summary($batchId);
        if (!$summary) {
            return redirect()->to(base_url('admin/import'))->with('error', 'Import batch not found.');
        }
        return view('admin/import/summary', [
            'title'   => 'Import Summary',
            'summary' => $summary,
            'batch'   => $summary['batch'],
            'rows'    => $this->svc->rows($batchId, null, 200),
            'types'   => ImportService::TYPES,
        ]);
    }

    /** §7 — import history. */
    public function history(): string
    {
        return view('admin/import/history', [
            'title'   => 'Import History',
            'history' => $this->svc->history(100),
            'types'   => ImportService::TYPES,
        ]);
    }

    /** §8 — failed rows + error + suggested fix, as CSV. */
    public function errors(int $batchId): \CodeIgniter\HTTP\ResponseInterface
    {
        $csv = $this->svc->errorReport($batchId);
        if ($csv === null) {
            return redirect()->to(base_url('admin/import'))->with('error', 'No error rows for that import.');
        }
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="import-errors-' . $batchId . '.csv"')
            ->setBody($csv);
    }

    /** §3 — downloadable sample template. */
    public function template(string $type): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->svc->can($type)) {
            return redirect()->to(base_url('admin/import'))->with('error', 'That import type is not available to you.');
        }
        $csv = $this->svc->template($type);
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $type . '-import-template.csv"')
            ->setBody((string) $csv);
    }
}
