<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PlanModel;

class Plans extends BaseController
{
    private PlanModel $planModel;
    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->planModel = new PlanModel();
        $this->db = \Config\Database::connect();

        // Only super_admin can manage plans
        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    public function index(): string
    {
        return view('admin/plans/index', [
            'title'    => 'Membership Plans',
            'plans'    => $this->planModel->getWithStats(),
            'featureDefs' => PlanModel::FEATURE_DEFS,
        ]);
    }

    public function create(): string
    {
        return view('admin/plans/form', [
            'title'      => 'Create Plan',
            'plan'       => null,
            'featureDefs'=> PlanModel::FEATURE_DEFS,
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $data = $this->buildData();

        $rules = [
            'name'          => 'required|min_length[2]|max_length[100]',
            'price_monthly' => 'required|numeric',
            'price_yearly'  => 'required|numeric',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->planModel->savePlan($data);
        return redirect()->to(base_url('admin/plans'))->with('success', 'Plan created successfully.');
    }

    public function edit(int $id): string
    {
        $plan = $this->planModel->find($id);
        if (!$plan) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        return view('admin/plans/form', [
            'title'      => 'Edit Plan — ' . $plan['name'],
            'plan'       => $plan,
            'featureDefs'=> PlanModel::FEATURE_DEFS,
        ]);
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $plan = $this->planModel->find($id);
        if (!$plan) return redirect()->to(base_url('admin/plans'))->with('error', 'Plan not found.');

        $data = $this->buildData();

        $rules = [
            'name'          => 'required|min_length[2]|max_length[100]',
            'price_monthly' => 'required|numeric',
            'price_yearly'  => 'required|numeric',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->planModel->savePlan($data, $id);
        return redirect()->to(base_url('admin/plans'))->with('success', 'Plan updated successfully.');
    }

    public function toggleStatus(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->planModel->toggleStatus($id);
        return redirect()->to(base_url('admin/plans'))->with('success', 'Plan status updated.');
    }

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        // Check no active subscriptions
        $active = $this->db->table('nato_subscriptions')
            ->where('plan_id', $id)->where('status', 'active')->countAllResults();

        if ($active > 0) {
            return redirect()->to(base_url('admin/plans'))
                ->with('error', "Cannot delete — {$active} active subscription(s) on this plan. Suspend it instead.");
        }
        $this->planModel->delete($id);
        return redirect()->to(base_url('admin/plans'))->with('success', 'Plan deleted.');
    }

    private function buildData(): array
    {
        return [
            'name'          => $this->request->getPost('name'),
            'description'   => $this->request->getPost('description'),
            'audience'      => $this->request->getPost('audience') ?: 'school',
            'max_students'  => $this->request->getPost('max_students') ?: null,
            'max_teachers'  => $this->request->getPost('max_teachers') ?: null,
            'max_locations' => $this->request->getPost('max_locations') ?: null,
            'max_classes'   => $this->request->getPost('max_classes') ?: null,
            'storage_mb'    => $this->request->getPost('storage_mb') ?: null,
            'trial_days'    => (int)($this->request->getPost('trial_days') ?: 0),
            'grace_days'    => (int)($this->request->getPost('grace_days') ?: 7),
            'price_monthly' => $this->request->getPost('price_monthly'),
            'price_yearly'  => $this->request->getPost('price_yearly'),
            'features'      => $this->request->getPost('features') ?? [],
            'status'        => (int)(bool)$this->request->getPost('status'),
            'is_default'    => (int)(bool)$this->request->getPost('is_default'),
        ];
    }
}
