<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\SavedViewService;

/**
 * Saved Views — E013.4 §1.
 *
 * Thin: every rule lives in SavedViewService. Applying a view is a redirect to
 * the module's own list URL, so the module keeps owning its filtering.
 */
class SavedViews extends BaseController
{
    private SavedViewService $svc;
    private int    $tenantId;
    private string $role;

    public function __construct()
    {
        $this->role     = (string) session()->get('user_role');
        $this->tenantId = (int) session()->get('tenant_id');

        if ($this->tenantId <= 0 || !in_array($this->role, ['school_admin', 'affiliate_admin', 'staff', 'teacher'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc = new SavedViewService($this->tenantId, (int) session()->get('user_id'));
    }

    /** POST admin/views/save — { module, name, filters[] } */
    public function save(): \CodeIgniter\HTTP\ResponseInterface
    {
        $module  = (string) $this->request->getPost('module');
        $name    = (string) $this->request->getPost('name');
        $filters = (array) ($this->request->getPost('filters') ?? []);

        $r = $this->svc->save($module, $name, $filters);
        return $this->response->setStatusCode($r['ok'] ? 200 : 422)->setJSON($r);
    }

    /** GET admin/views/(:alpha) — this user's views for a module. */
    public function forModule(string $module): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!SavedViewService::isValidModule($module)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Unknown module.']);
        }
        return $this->response->setJSON(['ok' => true, 'views' => $this->svc->forModule($module)]);
    }

    /** GET admin/views/apply/(:num) — record the use, then hand off to the module. */
    public function apply(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $v = $this->svc->find($id);
        if (!$v) {
            return redirect()->to(base_url('admin/dashboard'))->with('error', 'That saved view no longer exists.');
        }
        $this->svc->touch($id);
        return redirect()->to($this->svc->urlFor($v['module'], $v['filters']));
    }

    public function rename(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $r = $this->svc->rename($id, (string) $this->request->getPost('name'));
        return $this->response->setStatusCode($r['ok'] ? 200 : 422)->setJSON($r);
    }

    public function delete(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $r = $this->svc->delete($id);
        return $this->response->setStatusCode($r['ok'] ? 200 : 422)->setJSON($r);
    }

    public function pin(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $r = $this->svc->pin($id);
        return $this->response->setStatusCode($r['ok'] ? 200 : 422)->setJSON($r);
    }

    public function setDefault(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $r = $this->svc->setDefault($id);
        return $this->response->setStatusCode($r['ok'] ? 200 : 422)->setJSON($r);
    }
}
