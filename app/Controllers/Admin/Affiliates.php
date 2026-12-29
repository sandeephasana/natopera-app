<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\TenantModel;

class Affiliates extends BaseController
{
    private TenantModel $model;
    private int $schoolId;   // the managing school (parent of all its affiliates)

    public function __construct()
    {
        // Affiliates are owned & managed by the School — not the platform super admin
        if (!in_array(session()->get('user_role'), ['school_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model    = new TenantModel();
        $this->schoolId = (int) session()->get('tenant_id');
    }

    /** Block access to an affiliate that isn't under this school. */
    /**
     * V5.5.000 — "Manage all" students for ONE affiliate.
     *
     * The Affiliate View's Manage-all link pointed at
     * admin/students?tenant={id}, but Admin\Students::index() builds its filters
     * from session('tenant_id') and never reads ?tenant — so that link silently
     * showed the SCHOOL's own students instead of the affiliate's.
     *
     * An affiliate is itself a tenant, so its students are exactly
     * nato_students.tenant_id = <affiliate id>. This reuses the very same
     * AdminStudentModel::getForTenant()/countForTenant() the school list uses,
     * passing the affiliate's id — no duplicated query logic, and
     * admin/students is untouched.
     *
     * Isolation: ownOr404() rejects any affiliate that is not a child of the
     * signed-in school, so editing the id in the URL cannot reach another
     * tenant's students.
     */
    public function students(int $id): string
    {
        $affiliate = $this->model->getAffiliateDetail($id);
        $this->ownOr404($affiliate);          // same guard as view()

        $model   = new \App\Models\AdminStudentModel();
        $perPage = 25;
        $page    = max(1, (int) ($this->request->getGet('page') ?: 1));

        $filters = [];
        if ($q = trim((string) $this->request->getGet('q'))) {
            $filters['search'] = $q;
        }
        if ($st = (string) $this->request->getGet('status')) {
            $filters['status'] = $st;
        }

        // Scoped to the AFFILIATE's tenant id — never the session's.
        $total = $model->countForTenant($id, $filters);

        return view('admin/affiliates/students', [
            'title'     => $affiliate['name'] . ' — Students',
            'affiliate' => $affiliate,
            'students'  => $model->getForTenant($id, $filters, $perPage, $page),
            'total'     => $total,
            'page'      => $page,
            'perPage'   => $perPage,
            'pages'     => (int) ceil($total / $perPage),
            'q'         => $q,
            'status'    => $st,
        ]);
    }

    private function ownOr404(?array $affiliate): void
    {
        if (!$affiliate || (int) ($affiliate['parent_tenant_id'] ?? 0) !== $this->schoolId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    // ── List ─────────────────────────────────────────────────────────────

    public function index(): string
    {
        $filters = [
            'status'    => $this->request->getGet('status'),
            'search'    => $this->request->getGet('q'),
            'parent_id' => $this->schoolId,   // only this school's affiliates
        ];

        $affiliates = $this->model->getAffiliates($filters);
        $ids        = array_column($affiliates, 'id');

        // V6.7.000 — per-affiliate billing KPI for the card grid: open invoice
        // count + outstanding balance, ONE grouped query. Same status rule as
        // AffiliateBillingInvoiceModel::dashboardStats() so the two never differ.
        $billing = [];
        if ($ids) {
            $rows = \Config\Database::connect()->table('nato_affiliate_billing_invoices')
                ->select('affiliate_id, COUNT(*) AS open_invoices, COALESCE(SUM(total_amount - amount_paid), 0) AS outstanding')
                ->where('tenant_id', $this->schoolId)
                ->whereIn('status', ['pending', 'partially_paid', 'overdue'])
                ->whereIn('affiliate_id', $ids)
                ->groupBy('affiliate_id')->get()->getResultArray();
            foreach ($rows as $r) {
                $billing[(int) $r['affiliate_id']] = ['open_invoices' => (int) $r['open_invoices'], 'outstanding' => (float) $r['outstanding']];
            }
        }

        return view('admin/affiliates/index', [
            'title'      => 'Affiliates',
            'affiliates' => $affiliates,
            'filters'    => $filters,
            // V6.6.000 — Terms & Conditions acceptance per affiliate, ONE query.
            'terms'      => (new \App\Libraries\AffiliateTermsService())->statusForAffiliates($this->schoolId, $ids),
            'billing'    => $billing,
        ]);
    }

    // ── Create ────────────────────────────────────────────────────────────

    public function create(): string
    {
        return view('admin/affiliates/form', [
            'title'     => 'Register Affiliate',
            'affiliate' => null,
            'schools'   => [],   // parent is fixed = the managing school
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'name'        => 'required|min_length[2]',
            'email'       => 'required|valid_email',
            'admin_email' => 'required|valid_email',
            'admin_password' => 'required|min_length[6]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'email'           => $this->request->getPost('email'),
            'name'            => trim($this->request->getPost('name')),
            'phone'           => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code(),
            'address'         => $this->request->getPost('address'),
            'city'            => $this->request->getPost('city'),
            'website'         => $this->request->getPost('website'),
            'timezone'        => $this->request->getPost('timezone') ?: 'America/New_York',
            'currency'        => $this->request->getPost('currency') ?: 'USD',
            'parent_tenant_id'=> $this->schoolId,   // always parented to the managing school (no orphans)
            'status'          => $this->request->getPost('status') ?: 'active',
        ];

        $id = $this->model->createAffiliate(
            $data,
            trim($this->request->getPost('admin_email')),
            $this->request->getPost('admin_password'),
            trim($this->request->getPost('admin_first')),
            trim($this->request->getPost('admin_last'))
        );

        $file = $this->request->getFile('logo');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $this->model->uploadLogo($id, $file);
        }

        return redirect()->to(base_url('admin/affiliates/view/' . $id))
            ->with('success', 'Affiliate registered successfully.');
    }

    // ── View ──────────────────────────────────────────────────────────────

    public function view(int $id): string
    {
        $affiliate = $this->model->getAffiliateDetail($id);
        $this->ownOr404($affiliate);

        // V5.9.001 — money figures for the affiliate's ONGOING semester, using the
        // two things that already exist rather than a new calculation:
        //   • SemesterService::prioritySemester() — the same "current semester"
        //     resolver the dashboard and finance screens use (priority flag, else
        //     the first derived-Active semester, never an archived one).
        //   • InvoiceModel::getStats($tenantId, $semesterId) — the same method
        //     behind the Invoices page KPIs, so Billed/Collected/Outstanding here
        //     mean exactly what they mean there (cancelled/refunded excluded).
        // An affiliate IS a tenant, so its id is the tenant id for both calls.
        $semester = (new \App\Services\SemesterService())->prioritySemester($id);
        $finance  = (new \App\Models\InvoiceModel())->getStats($id, $semester['id'] ?? null);

        return view('admin/affiliates/view', [
            'title'     => $affiliate['name'],
            'affiliate' => $affiliate,
            'admin'     => $this->model->getAffiliateAdmin($id),
            'students'  => $this->model->getAffiliateStudents($id, 20),
            'teachers'  => $this->model->getAffiliateTeachers($id),
            'finance'   => $finance,
            'semester'  => $semester,
            // V6.6.000 — Terms & Conditions status for the detail card.
            'terms'     => (new \App\Libraries\AffiliateTermsService())->status($id),
        ]);
    }

    // ── Edit / Update ─────────────────────────────────────────────────────

    public function edit(int $id): string
    {
        $affiliate = $this->model->getAffiliateDetail($id);
        $this->ownOr404($affiliate);

        return view('admin/affiliates/form', [
            'title'     => 'Edit — ' . $affiliate['name'],
            'affiliate' => $affiliate,
            'schools'   => [],
        ]);
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $affiliate = $this->model->getAffiliateDetail($id);
        $this->ownOr404($affiliate);

        $this->model->update($id, [
            'name'            => trim($this->request->getPost('name')),
            'email'           => trim($this->request->getPost('email')),
            'phone'           => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code(),
            'address'         => $this->request->getPost('address'),
            'city'            => $this->request->getPost('city'),
            'website'         => $this->request->getPost('website'),
            'status'          => $this->request->getPost('status'),
        ]);

        $file = $this->request->getFile('logo');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $this->model->uploadLogo($id, $file);
        }

        return redirect()->to(base_url('admin/affiliates/view/' . $id))
            ->with('success', 'Affiliate updated.');
    }

    // ── Suspend / Activate ────────────────────────────────────────────────

    public function suspend(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $affiliate = $this->model->getAffiliateDetail($id);
        $this->ownOr404($affiliate);

        $new = $affiliate['status'] === 'active' ? 'suspended' : 'active';
        $this->model->toggleStatus($id, $new);

        $msg = $new === 'active' ? 'Affiliate activated.' : 'Affiliate suspended.';
        return redirect()->back()->with('success', $msg);
    }
}
