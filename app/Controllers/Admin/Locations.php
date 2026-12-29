<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\LocationModel;

class Locations extends BaseController
{
    private LocationModel $model;
    private int $tenantId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model    = new LocationModel();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function index(): string
    {
        return view('admin/locations/index', [
            'title'     => 'Locations',
            'locations' => $this->model->getForTenant($this->tenantId),
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = ['name' => 'required|min_length[2]|max_length[200]'];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $gate = (new \App\Libraries\PlanLimitService())->canCreate($this->tenantId, 'locations');
        if (!$gate['allowed']) {
            return redirect()->back()->withInput()->with('error', $gate['reason']);
        }

        $this->model->insert([
            'tenant_id' => $this->tenantId,
            'name'      => trim($this->request->getPost('name')),
            'address'   => $this->request->getPost('address'),
            'city'      => $this->request->getPost('city'),
            'phone'     => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code($this->tenantId),
            'status'    => 1,
        ]);
        return redirect()->back()->with('success', 'Location added.');
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $loc = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$loc) return redirect()->to(base_url('admin/locations'));

        $this->model->update($id, [
            'name'    => trim($this->request->getPost('name')),
            'address' => $this->request->getPost('address'),
            'city'    => $this->request->getPost('city'),
            'phone'   => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code($this->tenantId),
        ]);
        return redirect()->back()->with('success', 'Location updated.');
    }

    public function toggle(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $loc = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if ($loc) {
            $this->model->update($id, ['status' => $loc['status'] ? 0 : 1]);
        }
        return redirect()->back()->with('success', 'Location status updated.');
    }

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $loc = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$loc) return redirect()->back();

        if (!$this->model->canDelete($id)) {
            return redirect()->back()->with('error', 'Cannot delete — classes are assigned to this location. Deactivate it instead.');
        }
        $this->model->delete($id);
        return redirect()->back()->with('success', 'Location deleted.');
    }
}
