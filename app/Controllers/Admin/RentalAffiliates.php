<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\TenantModel;

class RentalAffiliates extends BaseController
{
    private TenantModel $model;
    private int $schoolId;   // the managing school (parent of its rental affiliates)

    public function __construct()
    {
        // Rental affiliates are owned & managed by the School — not the super admin
        if (!in_array(session()->get('user_role'), ['school_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model    = new TenantModel();
        $this->schoolId = (int) session()->get('tenant_id');
    }

    private function ownOr404(?array $rental): void
    {
        if (!$rental || (int) ($rental['parent_tenant_id'] ?? 0) !== $this->schoolId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    // ── List ─────────────────────────────────────────────────────────────

    public function index(): string
    {
        $filters = [
            'status'    => $this->request->getGet('status'),
            'search'    => $this->request->getGet('q'),
            'parent_id' => $this->schoolId,   // only this school's rental affiliates
        ];

        $rentals = $this->model->getRentalAffiliates($filters);
        $ids     = array_map(fn($r) => (int) $r['id'], $rentals);

        return view('admin/rental_affiliates/index', [
            'title'      => 'Rental Affiliates',
            'rentals'    => $rentals,
            'schools'    => [],
            'filters'    => $filters,
            // V7.2.000 card grid — per-affiliate context, three batched queries
            'agreements' => $this->agreementsFor($ids),
            'billing'    => $this->billingFor($ids),
            'ops'        => $this->opsFor($ids),
        ]);
    }

    /**
     * Current agreement per rental affiliate (this school only): the latest
     * active one that has not ended, with its weekly-schedule hours derived
     * from nato_rental_schedules origin='agreement' (V7.1.000). Keyed by
     * affiliate id; affiliates without one are absent.
     */
    private function agreementsFor(array $ids): array
    {
        if (!$ids) return [];
        $db    = \Config\Database::connect();
        $today = date('Y-m-d');
        $rows  = $db->table('nato_rental_agreements a')
            ->select('a.id, a.rental_affiliate_id, a.agreement_start_date, a.agreement_end_date, a.billing_frequency, a.billing_type,
                      a.hourly_rate, a.status,
                      (SELECT COUNT(*) FROM nato_rental_schedules s WHERE s.agreement_id = a.id AND s.origin = "agreement" AND s.status = "active") AS slot_count,
                      (SELECT COALESCE(SUM(TIME_TO_SEC(s.end_time) - TIME_TO_SEC(s.start_time)), 0) / 3600 FROM nato_rental_schedules s WHERE s.agreement_id = a.id AND s.origin = "agreement" AND s.status = "active") AS weekly_hours_calc')
            ->where('a.school_id', $this->schoolId)->whereIn('a.rental_affiliate_id', $ids)
            ->where('a.status', 'active')
            ->groupStart()->where('a.agreement_end_date IS NULL', null, false)->orWhere('a.agreement_end_date >=', $today)->groupEnd()
            ->orderBy('a.agreement_start_date', 'DESC')->orderBy('a.id', 'DESC')
            ->get()->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $aid = (int) $r['rental_affiliate_id'];
            if (isset($out[$aid])) continue;                       // latest wins
            $r['days_to_end'] = $r['agreement_end_date'] ? (int) floor((strtotime($r['agreement_end_date']) - strtotime($today)) / 86400) : null;
            $r['weekly_hours_calc'] = round((float) $r['weekly_hours_calc'], 2);
            $out[$aid] = $r;
        }
        return $out;
    }

    /** Open studio-rental invoices + outstanding balance per affiliate (nato_rental_payments, kind=studio). */
    private function billingFor(array $ids): array
    {
        if (!$ids) return [];
        // Step 5: outstanding after month-end credits — RentalBillingModel::outstandingSummary() owns it.
        return (new \App\Models\RentalBillingModel())->outstandingSummary([
            'school_id' => $this->schoolId, 'affiliate_ids' => $ids, 'kind' => 'studio',
        ])['by_affiliate'];
    }

    /** Operational counters per affiliate: booked slots, slot approvals waiting, resources out, rental requests waiting. */
    private function opsFor(array $ids): array
    {
        if (!$ids) return [];
        $db  = \Config\Database::connect();
        $out = array_fill_keys($ids, ['booked' => 0, 'pending_slots' => 0, 'resources_out' => 0, 'pending_requests' => 0]);
        foreach ($db->table('nato_rental_schedules')->select('affiliate_id, SUM(origin = "booking" AND status = "active") AS booked, SUM(status = "pending_approval") AS pending_slots')
            ->where('school_id', $this->schoolId)->whereIn('affiliate_id', $ids)->groupBy('affiliate_id')->get()->getResultArray() as $r) {
            $out[(int) $r['affiliate_id']]['booked'] = (int) $r['booked'];
            $out[(int) $r['affiliate_id']]['pending_slots'] = (int) $r['pending_slots'];
        }
        foreach ($db->table('nato_product_reservations')->select('affiliate_id, SUM(status IN ("active","overdue","return_requested")) AS resources_out, SUM(status = "pending") AS pending_requests')
            ->whereIn('affiliate_id', $ids)->groupBy('affiliate_id')->get()->getResultArray() as $r) {
            $out[(int) $r['affiliate_id']]['resources_out'] = (int) $r['resources_out'];
            $out[(int) $r['affiliate_id']]['pending_requests'] = (int) $r['pending_requests'];
        }
        return $out;
    }

    // ── Create ────────────────────────────────────────────────────────────

    public function create(): string
    {
        return view('admin/rental_affiliates/form', [
            'title'   => 'Register Rental Affiliate',
            'rental'  => null,
            'schools' => [],   // parent is fixed = the managing school
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'name'            => 'required|min_length[2]',
            'email'           => 'required|valid_email',
            'admin_email'     => 'required|valid_email',
            'admin_password'  => 'required|min_length[6]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name'             => trim($this->request->getPost('name')),
            'email'            => trim($this->request->getPost('email')),
            'phone'            => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code(),
            'address'          => $this->request->getPost('address'),
            'city'             => $this->request->getPost('city'),
            'website'          => $this->request->getPost('website'),
            'timezone'         => $this->request->getPost('timezone') ?: 'America/New_York',
            'currency'         => $this->request->getPost('currency') ?: 'USD',
            'parent_tenant_id' => $this->schoolId,   // always parented to the managing school
            'status'           => $this->request->getPost('status') ?: 'active',
        ];

        $id = $this->model->createRentalAffiliate(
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

        return redirect()->to(base_url('admin/rental-affiliates/view/' . $id))
            ->with('success', 'Rental affiliate registered successfully.');
    }

    // ── View ──────────────────────────────────────────────────────────────

    public function view(int $id): string
    {
        $rental = $this->model->getRentalAffiliateDetail($id);
        $this->ownOr404($rental);

        return view('admin/rental_affiliates/view', [
            'title'    => $rental['name'],
            'rental'   => $rental,
            'admin'    => $this->model->getAffiliateAdmin($id),
            'students' => $this->model->getAffiliateStudents($id, 20),
            'teachers' => $this->model->getAffiliateTeachers($id),
            'classes'  => $this->model->getRentalAffiliateClasses($id),
        ]);
    }

    // ── Edit / Update ─────────────────────────────────────────────────────

    public function edit(int $id): string
    {
        $rental = $this->model->getRentalAffiliateDetail($id);
        $this->ownOr404($rental);

        return view('admin/rental_affiliates/form', [
            'title'   => 'Edit — ' . $rental['name'],
            'rental'  => $rental,
            'schools' => [],
        ]);
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $rental = $this->model->getRentalAffiliateDetail($id);
        $this->ownOr404($rental);

        $this->model->update($id, [
            'name'             => trim($this->request->getPost('name')),
            'email'            => trim($this->request->getPost('email')),
            'phone'            => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code(),
            'address'          => $this->request->getPost('address'),
            'city'             => $this->request->getPost('city'),
            'website'          => $this->request->getPost('website'),
            'status'           => $this->request->getPost('status'),
        ]);

        $file = $this->request->getFile('logo');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $this->model->uploadLogo($id, $file);
        }

        return redirect()->to(base_url('admin/rental-affiliates/view/' . $id))
            ->with('success', 'Rental affiliate updated.');
    }

    // ── Suspend / Activate ────────────────────────────────────────────────

    public function suspend(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $rental = $this->model->getRentalAffiliateDetail($id);
        $this->ownOr404($rental);

        $new = $rental['status'] === 'active' ? 'suspended' : 'active';
        $this->model->toggleStatus($id, $new);

        return redirect()->back()->with('success',
            $new === 'active' ? 'Rental affiliate activated.' : 'Rental affiliate suspended.');
    }
}
