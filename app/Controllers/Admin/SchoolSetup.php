<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\SetupProgressService;

/**
 * School Setup Dashboard (V1.1-008).
 *
 * A read-only progress view that links into the modules that already exist.
 * It creates no records and contains no CRUD — every "Set up" button navigates
 * to the established page for that module.
 *
 * Tenant-scoped roles only (school_admin / staff); the tenant comes from the
 * session, never from input.
 */
class SchoolSetup extends BaseController
{
    private SetupProgressService $setup;
    private int $tenantId;

    public function __construct()
    {
        if (! in_array(session()->get('user_role'), ['school_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->setup    = new SetupProgressService();
        $this->tenantId = (int) session()->get('tenant_id');

        if ($this->tenantId <= 0) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    /** GET admin/school-setup — the setup wizard. */
    public function index(): string
    {
        $userId = (int) session()->get('user_id') ?: null;

        // The wizard model carries weighted progress, dependency locking and the
        // next recommended step. It shares the same underlying items() the audit
        // path reads, so completion is computed once conceptually.
        $wizard = $this->setup->wizard($this->tenantId);

        // First visit is recorded once (audited); progress deltas are audited
        // here so no existing module needs to report into this feature.
        $this->setup->markFirstLogin($this->tenantId, $userId);
        $this->setup->recordProgress(
            $this->tenantId,
            ['items' => $wizard['items'], 'complete' => $wizard['complete']],
            $userId
        );

        return view('admin/school_setup/index', [
            'title'     => 'School Setup',
            'wizard'    => $wizard,
            'status'    => $this->setup->schoolStatus($this->tenantId),
            'resources' => $this->setup->resources($this->tenantId),
            'activity'  => $this->setup->recentActivity($this->tenantId, 6),
            'dismissed' => $this->setup->isDismissed($this->tenantId),
        ]);
    }

    /** POST admin/school-setup/dismiss — hide the banner (skip for now). */
    public function dismiss(): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->setup->dismiss($this->tenantId, (int) session()->get('user_id') ?: null);

        return redirect()->to(base_url('school/dashboard'))
            ->with('success', 'Setup checklist hidden. You can reopen it any time from School Setup.');
    }

    /** POST admin/school-setup/restore — bring the banner back. */
    public function restore(): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->setup->restore($this->tenantId);

        return redirect()->to(base_url('admin/school-setup'))
            ->with('success', 'Setup checklist restored.');
    }
}
