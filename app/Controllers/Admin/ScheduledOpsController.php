<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\ScheduledOperationService;

/**
 * Scheduled Operations admin screen — E013.5 §1.
 *
 * Thin: every rule (availability, schedule arithmetic, running, audit) lives in
 * ScheduledOperationService. This unpacks the request and renders.
 *
 * Named ScheduledOpsController (not ScheduledOps) because the CLI command
 * app\Commands\ScheduledOps already owns that class name in a different
 * namespace — same word, deliberately not colliding.
 */
class ScheduledOpsController extends BaseController
{
    private ScheduledOperationService $svc;
    private int    $tenantId;
    private string $role;

    public function __construct()
    {
        $this->role     = (string) session()->get('user_role');
        $this->tenantId = (int) session()->get('tenant_id');

        if ($this->tenantId <= 0
            || !in_array($this->role, ['school_admin', 'affiliate_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc = new ScheduledOperationService($this->tenantId, $this->role);
    }

    public function index(): string
    {
        return view('admin/scheduled_ops/index', [
            'title'     => 'Scheduled Operations',
            'jobs'      => $this->svc->available(),
            'schedules' => $this->svc->schedules(),
            'history'   => $this->svc->history(20),
            'canManage' => $this->svc->canManage(),
        ]);
    }

    /** POST admin/scheduled-ops/save/(job_key) */
    public function save(string $key): \CodeIgniter\HTTP\ResponseInterface
    {
        $r = $this->svc->save($key, [
            'enabled'   => (bool) $this->request->getPost('enabled'),
            'frequency' => (string) $this->request->getPost('frequency'),
            'run_at'    => (string) $this->request->getPost('run_at'),
            'run_dow'   => $this->request->getPost('run_dow'),
            'run_dom'   => $this->request->getPost('run_dom'),
            'options'   => (array) ($this->request->getPost('options') ?? []),
        ]);
        return $this->response->setStatusCode($r['ok'] ? 200 : 422)->setJSON($r);
    }

    /** POST admin/scheduled-ops/toggle/(:num) */
    public function toggle(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $r = $this->svc->toggle($id);
        return $this->response->setStatusCode($r['ok'] ? 200 : 422)->setJSON($r);
    }

    /**
     * POST admin/scheduled-ops/run-now/(job_key) — fire a job immediately,
     * outside its schedule. Uses the same ScheduledOperationService::run() a
     * cron tick would, so a manual fire and a scheduled one behave identically
     * and are both audited.
     */
    public function runNow(string $key): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->svc->canManage()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'You do not have access to run this.']);
        }
        if (!isset(ScheduledOperationService::JOBS[$key])) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Unknown job.']);
        }
        $existing = $this->svc->schedules()[$key] ?? null;
        $r = $this->svc->run($key, $existing['options'] ?? [], 'manual', $existing['id'] ?? null);
        return $this->response->setStatusCode($r['ok'] || $r['status'] === 'skipped' ? 200 : 422)->setJSON($r);
    }

    /** GET admin/scheduled-ops/history — JSON, for the Task Center widget. */
    public function history(): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response->setJSON(['ok' => true, 'history' => $this->svc->history(10)]);
    }
}
