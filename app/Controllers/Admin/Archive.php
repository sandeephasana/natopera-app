<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\ArchiveService;
use App\Services\BulkOperationService;

/**
 * Archive Center — E013 §3.
 *
 * One screen to see, restore and audit everything archived across the tenant.
 * All logic lives in ArchiveService; this controller only handles the request.
 * Records are never deleted here — there is no delete action by design.
 */
class Archive extends BaseController
{
    private ArchiveService $svc;
    private int    $tenantId;
    private string $role;

    public function __construct()
    {
        $this->role     = (string) session()->get('user_role');
        $this->tenantId = (int) session()->get('tenant_id');

        // Tenant-scoped screen: super_admin has no tenant of its own, and the
        // platform-level archive for schools lives in Admin\Schools (E012.1).
        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'staff'], true) || $this->tenantId <= 0) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc = new ArchiveService();
    }

    public function index(): string
    {
        $type   = (string) ($this->request->getGet('type') ?? 'student');
        if (!ArchiveService::isValidType($type)) {
            $type = 'student';
        }
        $search = trim((string) ($this->request->getGet('q') ?? ''));

        return view('admin/archive/index', [
            'title'    => 'Archive Center',
            'entities' => ArchiveService::ENTITIES,
            'type'     => $type,
            'search'   => $search,
            'counts'   => $this->svc->counts($this->tenantId),
            'rows'     => $this->svc->listArchived($type, $this->tenantId, $search),
            'history'  => $this->svc->historyFor($this->tenantId, $type, 25),
            // Only these roles may put things back.
            'canWrite' => in_array($this->role, ['school_admin', 'affiliate_admin'], true),
        ]);
    }

    /** Archive one record. */
    public function archive(string $type, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->transition('archive', $type, $id);
    }

    /** Restore one record. */
    public function restore(string $type, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->transition('restore', $type, $id);
    }

    private function transition(string $action, string $type, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['school_admin', 'affiliate_admin'], true)) {
            return redirect()->back()->with('error', 'You do not have access to change archived records.');
        }
        $reason = trim((string) $this->request->getPost('reason')) ?: null;

        $r = $action === 'archive'
            ? $this->svc->archive($type, $id, $this->tenantId, $reason)
            : $this->svc->restore($type, $id, $this->tenantId, $reason);

        return $r['ok']
            ? redirect()->back()->with('success', ($r['label'] ?? ucfirst($type)) . ' ' . $action . 'd.')
            : redirect()->back()->with('error', $r['error']);
    }

    /** Archive/restore history across every entity type. */
    public function history(): string
    {
        return view('admin/archive/history', [
            'title'    => 'Archive History',
            'entities' => ArchiveService::ENTITIES,
            'history'  => $this->svc->historyFor($this->tenantId, null, 200),
            'runs'     => (new BulkOperationService($this->tenantId, $this->role))->recentRuns(20),
        ]);
    }
}
