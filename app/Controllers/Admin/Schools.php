<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\TenantModel;
use App\Models\SubscriptionModel;
use App\Models\PlanModel;

class Schools extends BaseController
{
    private TenantModel       $tenantModel;
    private SubscriptionModel $subModel;
    private PlanModel         $planModel;

    public function __construct()
    {
        $this->tenantModel = new TenantModel();
        $this->subModel    = new SubscriptionModel();
        $this->planModel   = new PlanModel();

        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    public function index(): string
    {
        $filters = [
            'status'  => $this->request->getGet('status'),
            'plan_id' => $this->request->getGet('plan_id'),
            'search'  => $this->request->getGet('q'),
        ];
        return view('admin/schools/index', [
            'title'   => 'Schools',
            'schools' => $this->tenantModel->getSchoolsWithUsage($filters),
            'plans'   => $this->planModel->getActive(),
            'filters' => $filters,
        ]);
    }

    public function create(): string
    {
        return view('admin/schools/form', [
            'title'  => 'Register New School',
            'school' => null,
            'plans'  => $this->planModel->getActive(),
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'name'        => 'required|min_length[2]',
            'email'       => 'required|valid_email',
            'admin_email' => 'required|valid_email',
            'admin_password' => 'required|min_length[8]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name'     => $this->request->getPost('name'),
            'email'    => $this->request->getPost('email'),
            'phone'    => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code(),
            'address'  => $this->request->getPost('address'),
            'city'     => $this->request->getPost('city'),
            'zip'      => $this->request->getPost('zip'),
            'website'  => $this->request->getPost('website'),
            'timezone' => $this->request->getPost('timezone') ?: 'America/New_York',
            'currency' => $this->request->getPost('currency') ?: 'USD',
            'plan_id'  => $this->request->getPost('plan_id') ?: 1,
            'status'   => $this->request->getPost('status') ?: 'active',
        ];

        $tenantId = $this->tenantModel->createSchool(
            $data,
            $this->request->getPost('admin_email'),
            $this->request->getPost('admin_password'),
            $this->request->getPost('admin_first_name'),
            $this->request->getPost('admin_last_name')
        );

        // Handle logo upload
        $logo = $this->request->getFile('logo');
        if ($logo && $logo->isValid() && !$logo->hasMoved()) {
            $this->tenantModel->uploadLogo($tenantId, $logo);
        }

        // Assign free plan subscription if plan_id set
        if (!empty($data['plan_id'])) {
            $plan = $this->planModel->find($data['plan_id']);
            if ($plan) {
                $this->subModel->assignPlan(
                    $tenantId, (int)$data['plan_id'], 'monthly', 0,
                    null, date('Y-m-d H:i:s'), null
                );
            }
        }

        // Notify super admins of the new school registration (in-app + email).
        (new \App\Libraries\Notifier())->notifySuperAdmins($tenantId, [
            'type'  => 'system',
            'title' => 'New school registered',
            'body'  => '"' . $data['name'] . '" has been registered on NATOPERA.',
            'link'  => 'admin/schools/view/' . $tenantId,
            'icon'  => 'ri-government-line',
        ]);

        // Welcome email to the new school admin with sign-in details (branded).
        $adminEmail = $this->request->getPost('admin_email');
        $adminName  = trim($this->request->getPost('admin_first_name') . ' ' . $this->request->getPost('admin_last_name'));
        try {
            $brand = \App\Libraries\EmailTemplate::brandFor((int) $tenantId);
            $html  = \App\Libraries\EmailTemplate::build([
                'school'    => $brand,
                'title'     => 'Welcome to NATOPERA',
                'greeting'  => 'Hi ' . ($adminName ?: 'there') . ',',
                'intro'     => 'Your school <strong>' . esc($data['name']) . '</strong> is now set up on NATOPERA. Sign in to add locations, classes, teachers and students.',
                'rows'      => ['Admin portal' => '<a href="' . base_url('admin/login') . '">' . base_url('admin/login') . '</a>', 'Login email' => esc($adminEmail)],
                'cta'       => ['label' => 'Sign in to Admin Portal', 'url' => base_url('admin/login')],
                'note'      => 'Use the password provided at setup, and change it after your first sign-in.',
                'preheader' => 'Your ' . $data['name'] . ' school is ready on NATOPERA',
            ]);
            (new \App\Libraries\EmailService())->send($adminEmail, 'Welcome to NATOPERA — ' . $data['name'], $html, ['wrap' => false]);
        } catch (\Throwable $e) { log_message('error', 'School welcome email failed: ' . $e->getMessage()); }

        return redirect()->to(base_url('admin/schools/view/' . $tenantId))
            ->with('success', 'School registered successfully.');
    }

    public function view(int $id): string
    {
        $school = $this->tenantModel->getSchoolDetail($id);
        if (!$school) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $usage = (new \App\Libraries\PlanLimitService())->usage($id);

        return view('admin/schools/view', [
            'title'     => $school['name'],
            'school'    => $school,
            'admin'     => $this->tenantModel->getSchoolAdmin($id),
            'activeSub' => $this->subModel->getActiveSub($id),
            'subHistory'=> $this->subModel->getForTenant($id),
            'plans'     => $this->planModel->getActive(),
            'usage'     => $usage,
        ]);
    }

    public function edit(int $id): string
    {
        $school = $this->tenantModel->find($id);
        if (!$school || $school['type'] !== 'school') throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        return view('admin/schools/form', [
            'title'  => 'Edit — ' . $school['name'],
            'school' => $school,
            'plans'  => $this->planModel->getActive(),
        ]);
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $data = [
            'name'     => $this->request->getPost('name'),
            'email'    => $this->request->getPost('email'),
            'phone'    => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code(),
            'address'  => $this->request->getPost('address'),
            'city'     => $this->request->getPost('city'),
            'zip'      => $this->request->getPost('zip'),
            'website'  => $this->request->getPost('website'),
            'timezone' => $this->request->getPost('timezone'),
            'currency' => $this->request->getPost('currency'),
        ];
        $this->tenantModel->update($id, $data);

        $logo = $this->request->getFile('logo');
        if ($logo && $logo->isValid() && !$logo->hasMoved()) {
            $this->tenantModel->uploadLogo($id, $logo);
        }

        return redirect()->to(base_url('admin/schools/view/' . $id))
            ->with('success', 'School profile updated.');
    }

    public function suspend(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $school = $this->tenantModel->find($id);
        if (!$school) return redirect()->to(base_url('admin/schools'));

        $newStatus = $school['status'] === 'suspended' ? 'active' : 'suspended';
        $this->tenantModel->toggleStatus($id, $newStatus);

        // Notify the school admin that their account was approved/suspended.
        $admin = $this->tenantModel->getSchoolAdmin($id);
        if ($admin && !empty($admin['id'])) {
            $approved = $newStatus === 'active';
            (new \App\Libraries\Notifier())->notifyUser($id, (int) $admin['id'], [
                'type'  => 'system',
                'title' => $approved ? 'School account approved' : 'School account suspended',
                'body'  => 'Your school "' . $school['name'] . '" has been '
                    . ($approved ? 'approved and is now active' : 'suspended') . ' by the NATOPERA team.',
                'link'  => 'admin/dashboard',
                'icon'  => $approved ? 'ri-checkbox-circle-line' : 'ri-pause-circle-line',
            ]);
        }

        $msg = $newStatus === 'suspended' ? 'School suspended.' : 'School reactivated.';
        return redirect()->back()->with('success', $msg);
    }

    public function archive(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $school = $this->tenantModel->find($id);
        if (!$school || $school['type'] !== 'school') {
            return redirect()->to(base_url('admin/schools'));
        }

        $newStatus = $school['status'] === 'archived' ? 'inactive' : 'archived';
        $this->tenantModel->update($id, ['status' => $newStatus]);

        // E012.1: archiving takes the school out of service, so it must stop
        // being an active subscriber too — otherwise it keeps counting toward
        // subscription stats and the reminder job keeps chasing it to renew.
        // Unarchiving restores it as 'inactive'; the plan is re-assigned
        // deliberately by the super admin rather than silently reactivated.
        $cancelled = 0;
        if ($newStatus === 'archived') {
            $cancelled = $this->subModel->cancelActiveForTenant($id);
        }

        \App\Models\AuditModel::record('tenant_' . $newStatus, [
            'tenant_id'   => $id,
            'entity_type' => 'tenant',
            'entity_id'   => $id,
            'description' => '"' . $school['name'] . '" ' . ($newStatus === 'archived' ? 'archived' : 'unarchived')
                . ' by super_admin' . ($cancelled > 0 ? ' (' . $cancelled . ' subscription(s) cancelled)' : ''),
        ]);

        return redirect()->back()->with('success', 'School ' . ($newStatus === 'archived' ? 'archived' : 'unarchived') . '.');
    }

    public function loginHistory(int $id): string
    {
        $school = $this->tenantModel->find($id);
        if (!$school || $school['type'] !== 'school') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $db   = \Config\Database::connect();
        $logs = $db->query("
            SELECT a.actor_name, a.action, a.ip_address, a.user_agent, a.created_at,
                   u.role
            FROM nato_audit_logs a
            LEFT JOIN nato_users u ON u.id = a.user_id
            WHERE a.tenant_id = ? AND a.action IN ('login','login_failed','logout')
            ORDER BY a.created_at DESC
            LIMIT 100
        ", [$id])->getResultArray();

        return view('admin/schools/login_history', [
            'title'  => 'Login History — ' . $school['name'],
            'school' => $school,
            'logs'   => $logs,
        ]);
    }

    public function assignPlan(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $planId  = (int) $this->request->getPost('plan_id');
        $cycle   = $this->request->getPost('billing_cycle') ?: 'monthly';
        $amount  = (float) $this->request->getPost('amount_paid');
        $ref     = $this->request->getPost('payment_ref');
        $expires = $this->request->getPost('expires_at') ?: null;

        if ($expires) {
            $expires = date('Y-m-d H:i:s', strtotime($expires));
        }

        $this->subModel->assignPlan($id, $planId, $cycle, $amount, $ref, date('Y-m-d H:i:s'), $expires);
        return redirect()->back()->with('success', 'Plan assigned successfully.');
    }
}
