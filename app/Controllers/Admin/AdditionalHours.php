<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AdditionalHoursModel;
use App\Models\TenantModel;
use App\Models\LocationModel;
use App\Services\RentalAvailabilityService;
use App\Libraries\Notifier;

class AdditionalHours extends BaseController
{
    private AdditionalHoursModel $model;
    private string $role;
    private int    $tenantId;
    private int    $userId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');

        $allowed = ['super_admin', 'school_admin', 'affiliate_admin', 'staff'];
        if (!in_array($this->role, $allowed)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        helper('tenantscope');
        scope_require_tenant($this->role, $this->tenantId, true);   // fail closed: a scoped role with no tenant/parent must never fall through to "all records"
        $this->model = new AdditionalHoursModel();
    }

    // ── Index ─────────────────────────────────────────────────────────────

    public function index(): string
    {
        [$schoolId, $affiliateId] = $this->getScope();

        $filters = [
            'school_id'    => $schoolId    ?: ((int)($this->request->getGet('school_id')    ?? 0) ?: null),
            'affiliate_id' => $affiliateId ?: ((int)($this->request->getGet('affiliate_id') ?? 0) ?: null),
            'status'       => $this->request->getGet('status')    ?: null,
            'date_from'    => $this->request->getGet('date_from') ?: null,
            'date_to'      => $this->request->getGet('date_to')   ?: null,
        ];

        $requests    = $this->model->getRequests($filters);
        $stats       = $this->model->getStats($filters);
        $tenantModel = new TenantModel();
        $affiliates  = in_array($this->role, ['super_admin', 'school_admin'])
            ? $tenantModel->getRentalAffiliates(['parent_id' => $schoolId ?: null])
            : [];

        return view('admin/additional_hours/index', [
            'title'       => 'Additional Hours Requests',
            'role'        => $this->role,
            'requests'    => $requests,
            'stats'       => $stats,
            'affiliates'  => $affiliates,
            'filters'     => $filters,
            'schoolId'    => $schoolId,
            'affiliateId' => $affiliateId,
        ]);
    }

    // ── View single request ───────────────────────────────────────────────

    public function view(int $id): string
    {
        $req = $this->ownedRequest($id);
        if (!$req) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        return view('admin/additional_hours/view', [
            'title'   => 'Request #' . $id,
            'role'    => $this->role,
            'request' => $req,
        ]);
    }

    // ── Create ────────────────────────────────────────────────────────────

    public function create(): string
    {
        $locModel    = new LocationModel();
        [$schoolId, $affiliateId] = $this->getScope();
        helper('tenantscope');
        [$affiliates, $schools]   = scope_form_options($this->role, (int) $schoolId, (int) $affiliateId);

        return view('admin/additional_hours/form', [
            'title'       => 'Request Additional Hours',
            'role'        => $this->role,
            'request'     => null,
            'affiliates'  => $affiliates,
            'schools'     => $schools,
            'locations'   => $schoolId ? $locModel->getForTenant($schoolId) : [],
            'errors'      => session()->getFlashdata('errors') ?? [],
            'schoolId'    => $schoolId,
            'affiliateId' => $affiliateId,
        ]);
    }

    /**
     * GET /admin/additional-hours/slots — available/occupied ranges for the
     * create-form date+studio picker. school_id/affiliate_id are ALWAYS
     * derived from the session-scoped getScope() (never trusted from the
     * query string), except for super_admin whose scope is already
     * legitimately query-param driven throughout this controller.
     */
    public function slots(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, ] = $this->getScope();
        if (!$schoolId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Select a school first.']);
        }
        $date = (string) $this->request->getGet('date');
        if (!$date || !strtotime($date)) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Select a date first.']);
        }
        $locationId = (int) $this->request->getGet('location_id') ?: null;
        helper('tenantscope');
        if ($locationId && ($locErr = scope_location_bookable($locationId, (int) $schoolId)) !== null) {
            return $this->response->setJSON(['ok' => false, 'msg' => $locErr === 'That studio is not available for rental (inactive).' ? $locErr : 'Unknown studio for this school.']);
        }

        $slots = (new RentalAvailabilityService())->availableSlots($schoolId, $locationId, $date);
        // A rental affiliate sees only "Occupied" (same rule as the rental calendar) — never which
        // other affiliate, class or event holds a slot. The school sees the real reason.
        if ($this->role === 'affiliate_admin') {
            foreach ($slots['occupied'] as &$o) { $o['label'] = 'Occupied'; }
            unset($o);
        }
        return $this->response->setJSON(['ok' => true] + $slots);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'affiliate_id' => 'required|integer',
            'school_id'    => 'required|integer',
            'request_date' => 'required|valid_date',
            'start_time'   => 'required',
            'end_time'     => 'required',
            'reason'       => 'required|min_length[5]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        // The posted affiliate_id / school_id are NEVER trusted for a scoped
        // caller: an affiliate is always itself + its own parent school; a school
        // caller is always its own school (the posted affiliate must belong to it).
        helper('tenantscope');
        $pair = scope_resolve_pair(
            $this->role, $this->tenantId,
            (int) $this->request->getPost('school_id'), (int) $this->request->getPost('affiliate_id')
        );
        if ($pair === null) {
            return redirect()->back()->withInput()
                ->with('errors', ['affiliate_id' => 'That affiliate/school combination is not allowed.']);
        }
        [$schoolId, $affiliateId] = $pair;

        $locationId  = (int)   $this->request->getPost('location_id') ?: null;
        if ($locationId && ($locErr = scope_location_bookable($locationId, $schoolId)) !== null) {
            return redirect()->back()->withInput()->with('errors', ['location_id' => $locErr]);
        }
        $date        = $this->request->getPost('request_date');
        $start       = $this->request->getPost('start_time');
        $end         = $this->request->getPost('end_time');

        if ($start >= $end) {
            return redirect()->back()->withInput()
                ->with('errors', ['end_time' => 'End time must be after start time.']);
        }

        // Never trust the browser's availability check — re-validate here,
        // right before the write, against the same authoritative service the
        // slot picker used to show "available" in the first place.
        $conflicts = (new RentalAvailabilityService())->conflicts($schoolId, $locationId, $date, $start, $end);
        if (!empty($conflicts)) {
            return redirect()->back()->withInput()
                ->with('errors', ['slot' => 'Sorry, this time slot is no longer available.']);
        }

        $status = in_array($this->role, ['super_admin', 'school_admin']) ? 'approved' : 'pending';

        $data = [
            'affiliate_id' => $affiliateId,
            'school_id'    => $schoolId,
            'location_id'  => $locationId,
            'request_date' => $date,
            'start_time'   => $start,
            'end_time'     => $end,
            'reason'       => $this->request->getPost('reason'),
            'status'       => $status,
        ];
        if ($status === 'approved') {
            $data['reviewed_by'] = $this->userId;
            $data['reviewed_at'] = date('Y-m-d H:i:s');
        }

        $this->model->insert($data);
        $id = (int) $this->model->getInsertID();

        if ($status === 'pending') {
            $this->notifySchool($id, $affiliateId, $schoolId, $locationId, $date, $start, $end, $data['reason']);
        }

        $msg = $status === 'pending'
            ? 'Request submitted — pending school approval.'
            : 'Additional hours request approved and recorded.';

        return redirect()->to(base_url('admin/additional-hours'))->with('success', $msg);
    }

    // ── Edit ──────────────────────────────────────────────────────────────

    public function edit(int $id): string
    {
        $req = $this->ownedRequest($id);
        if (!$req) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $locModel    = new LocationModel();
        helper('tenantscope');
        [$affiliates, $schools] = scope_form_options($this->role, (int) $req['school_id'], (int) $req['affiliate_id']);

        return view('admin/additional_hours/form', [
            'title'       => 'Edit Request',
            'role'        => $this->role,
            'request'     => $req,
            'affiliates'  => $affiliates,
            'schools'     => $schools,
            'locations'   => $locModel->getForTenant((int)$req['school_id']),
            'errors'      => session()->getFlashdata('errors') ?? [],
            'schoolId'    => (int) $req['school_id'],
            'affiliateId' => (int) $req['affiliate_id'],
        ]);
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $req = $this->ownedRequest($id);
        if (!$req) return redirect()->to(base_url('admin/additional-hours'))->with('error', 'Request not found.');

        if ($req['status'] !== 'pending' && !in_array($this->role, ['super_admin', 'school_admin'])) {
            return redirect()->back()->with('error', 'Only pending requests can be edited.');
        }

        $rules = [
            'request_date' => 'required|valid_date',
            'start_time'   => 'required',
            'end_time'     => 'required',
            'reason'       => 'required|min_length[5]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $start      = $this->request->getPost('start_time');
        $end        = $this->request->getPost('end_time');
        $date       = $this->request->getPost('request_date');
        $locationId = (int) $this->request->getPost('location_id') ?: null;
        helper('tenantscope');
        if ($locationId && ($locErr = scope_location_bookable($locationId, (int) $req['school_id'])) !== null) {
            return redirect()->back()->withInput()->with('errors', ['location_id' => $locErr]);
        }
        if ($start >= $end) {
            return redirect()->back()->withInput()
                ->with('errors', ['end_time' => 'End time must be after start time.']);
        }

        $conflicts = (new RentalAvailabilityService())->conflicts((int) $req['school_id'], $locationId, $date, $start, $end, $id);
        if (!empty($conflicts)) {
            return redirect()->back()->withInput()
                ->with('errors', ['slot' => 'Sorry, this time slot is no longer available.']);
        }

        $this->model->update($id, [
            'request_date' => $date,
            'start_time'   => $start,
            'end_time'     => $end,
            'location_id'  => $locationId,
            'reason'       => $this->request->getPost('reason'),
        ]);

        return redirect()->to(base_url('admin/additional-hours'))->with('success', 'Request updated.');
    }

    // ── Approve ───────────────────────────────────────────────────────────

    public function approve(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['super_admin', 'school_admin'])) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $req = $this->ownedRequest($id);
        if (!$req) {
            return redirect()->back()->with('error', 'Request not found.');
        }
        if ($req['status'] !== 'pending') {
            return redirect()->back()->with('error', 'This request was already ' . $req['status'] . ' — it cannot be approved again.');
        }

        // Re-check availability right before finalizing — something else may
        // have been approved for the same slot since this request was made.
        // The studio must still be bookable at approval time (it may have been set Inactive after the request).
        helper('tenantscope');
        if (!empty($req['location_id']) && ($locErr = scope_location_bookable((int) $req['location_id'], (int) $req['school_id'])) !== null) {
            return redirect()->back()->with('error', 'Cannot approve: ' . $locErr);
        }
        $conflicts = (new RentalAvailabilityService())->conflicts(
            (int) $req['school_id'], $req['location_id'] ? (int) $req['location_id'] : null,
            $req['request_date'], $req['start_time'], $req['end_time'], $id
        );
        if (!empty($conflicts)) {
            return redirect()->back()->with('error', 'This slot is no longer available — cannot approve.');
        }

        $this->model->approve($id, $this->userId, $this->request->getPost('notes'));
        $this->notifyAffiliate($req, 'approved');
        return redirect()->back()->with('success', 'Request approved.');
    }

    // ── Reject ────────────────────────────────────────────────────────────

    public function reject(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['super_admin', 'school_admin'])) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $req = $this->ownedRequest($id);
        if (!$req) {
            return redirect()->back()->with('error', 'Request not found.');
        }
        if ($req['status'] !== 'pending') {
            return redirect()->back()->with('error', 'This request was already ' . $req['status'] . ' — it cannot be rejected again.');
        }
        $notes = $this->request->getPost('notes') ?: 'Request rejected.';
        $this->model->reject($id, $this->userId, $notes);
        $this->notifyAffiliate($req, 'rejected', $notes);
        return redirect()->back()->with('success', 'Request rejected.');
    }

    // ── Notifications (in-app + email, via the existing Notifier) ─────────

    private function notifySchool(int $requestId, int $affiliateId, int $schoolId, ?int $locationId, string $date, string $start, string $end, string $reason): void
    {
        try {
            $tenants = new TenantModel();
            $affiliateName = $tenants->find($affiliateId)['name'] ?? 'A rental affiliate';
            $locationName  = $locationId ? ((new LocationModel())->find($locationId)['name'] ?? null) : null;

            $hours = round((strtotime($end) - strtotime($start)) / 3600, 2);
            $body = sprintf(
                '%s requested %s (%s) %s–%s (%sh)%s — "%s"',
                $affiliateName, date('M j, Y', strtotime($date)), date('l', strtotime($date)),
                date('g:i A', strtotime($start)), date('g:i A', strtotime($end)),
                rtrim(rtrim(number_format($hours, 2), '0'), '.'),
                $locationName ? ' at ' . $locationName : '', $reason
            );
            (new Notifier())->notifyRoles($schoolId, ['school_admin', 'staff'], [
                'type' => 'request', 'icon' => 'ri-timer-flash-line',
                'title' => 'Rental Affiliate requested additional hours', 'body' => $body,
                'link' => 'admin/additional-hours/view/' . $requestId,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AdditionalHours notifySchool failed: ' . $e->getMessage());
        }
    }

    private function notifyAffiliate(array $req, string $verb, ?string $rejectionReason = null): void
    {
        try {
            $locationName = $req['location_id'] ? ((new LocationModel())->find((int) $req['location_id'])['name'] ?? null) : null;
            $when = sprintf(
                '%s (%s) %s–%s%s',
                date('M j, Y', strtotime($req['request_date'])), date('l', strtotime($req['request_date'])),
                date('g:i A', strtotime($req['start_time'])), date('g:i A', strtotime($req['end_time'])),
                $locationName ? ' at ' . $locationName : ''
            );
            if ($verb === 'approved') {
                $hours = round((strtotime($req['end_time']) - strtotime($req['start_time'])) / 3600, 2);
                $title = 'Additional hours request approved';
                $body  = $when . ' — ' . rtrim(rtrim(number_format($hours, 2), '0'), '.') . 'h approved.';
            } else {
                $title = 'Additional hours request rejected';
                $body  = $when . ' — Reason: ' . ($rejectionReason ?: 'Not specified.');
            }
            (new Notifier())->notifyRoles((int) $req['affiliate_id'], ['affiliate_admin'], [
                'type' => 'request', 'icon' => 'ri-timer-flash-line',
                'title' => $title, 'body' => $body,
                'link' => 'admin/additional-hours/view/' . $req['id'],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AdditionalHours notifyAffiliate failed: ' . $e->getMessage());
        }
    }

    // ── Delete ────────────────────────────────────────────────────────────

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $req = $this->ownedRequest($id);
        if ($req && $req['status'] === 'pending') {
            $this->model->delete($id);
            return redirect()->to(base_url('admin/additional-hours'))->with('success', 'Request deleted.');
        }
        return redirect()->back()->with('error', 'Only pending requests can be deleted.');
    }

    // ── Scope helper ──────────────────────────────────────────────────────

    private function getScope(): array
    {
        if ($this->role === 'affiliate_admin') {
            $parent = \Config\Database::connect()
                ->table('nato_tenants')
                ->select('parent_tenant_id')
                ->where('id', $this->tenantId)
                ->get()->getRowArray();
            return [(int)($parent['parent_tenant_id'] ?? 0), $this->tenantId];
        }
        if (in_array($this->role, ['school_admin', 'staff'])) {
            return [$this->tenantId, 0];
        }
        // super_admin: driven by query params
        return [
            (int)($this->request->getGet('school_id')    ?? 0),
            (int)($this->request->getGet('affiliate_id') ?? 0),
        ];
    }

    /**
     * Confirm the caller's tenant owns request $id (V1.3.011 stabilisation).
     *
     * index() scopes the list to the caller's school/affiliate via getScope(),
     * but the id-methods (view/edit/update/approve/reject/delete) fetched by
     * primary key with no such check — a school_admin could edit, approve or
     * reject another school's additional-hours request just by changing the URL
     * id (cross-tenant IDOR write). This guard re-applies the same boundary.
     *
     * Returns the request row when the caller may act on it, otherwise null.
     * super_admin is unrestricted, which matches getScope()'s query-param model.
     */
    private function ownedRequest(int $id): ?array
    {
        $req = $this->model->getRequestById($id) ?: $this->model->find($id);
        if (!$req) {
            return null;
        }

        // Role-aware rule: an AFFILIATE owns only its own affiliate's rows
        // (scope_owns($req, 0, $affiliateId)); a school caller owns its school's.
        // Passing both ids for an affiliate used to let a sibling affiliate under
        // the same school through (cross-affiliate IDOR).
        helper('tenantscope');
        [$schoolId, $affiliateId] = $this->getScope();

        return scope_owns_for_role($req, $this->role, (int) $schoolId, (int) $affiliateId) ? $req : null;
    }
}
