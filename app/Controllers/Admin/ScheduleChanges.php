<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ScheduleChangeModel;
use App\Models\RentalScheduleModel;
use App\Models\TenantModel;

/**
 * Phase 7A — Step 23E Schedule Change Requests.
 * Affiliates submit a move request; school admins approve/reject.
 * Approval validates conflicts before applying the change to the slot.
 */
class ScheduleChanges extends BaseController
{
    private ScheduleChangeModel $model;
    private string $role;
    private int    $tenantId;
    private int    $userId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');

        if (!in_array($this->role, ['super_admin', 'school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        helper('tenantscope');
        scope_require_tenant($this->role, $this->tenantId, true);   // fail closed: a scoped role with no tenant/parent must never fall through to "all records"
        $this->model = new ScheduleChangeModel();
    }

    private function scope(): array
    {
        if ($this->role === 'affiliate_admin') {
            $parent = \Config\Database::connect()->table('nato_tenants')
                ->select('parent_tenant_id')->where('id', $this->tenantId)->get()->getRowArray();
            return [(int)($parent['parent_tenant_id'] ?? 0), $this->tenantId]; // [schoolId, affiliateId]
        }
        if (in_array($this->role, ['school_admin', 'staff'])) return [$this->tenantId, null];
        return [null, null]; // super_admin
    }

    /**
     * Confirm the caller's tenant owns change request $id (V1.3.012).
     *
     * index() scopes the list via scope(), but approve()/reject() passed the URL
     * id straight to the model — a school_admin could approve or reject another
     * school's schedule-change request by changing the id (cross-tenant IDOR).
     * Shared rule in scope_owns().
     */
    private function ownsChange(int $id): bool
    {
        helper('tenantscope');
        $row = $this->model->find($id);
        if ($row === null) {
            return false;
        }
        [$schoolId, $affiliateId] = $this->scope();

        // Role-aware (an affiliate owns only its own affiliate's rows).
        return scope_owns_for_role($row, $this->role, (int) $schoolId, (int) $affiliateId);
    }

    public function index(): string
    {
        [$schoolId, $affiliateId] = $this->scope();

        return view('admin/schedule_changes/index', [
            'title'      => 'Schedule Change Requests',
            'role'       => $this->role,
            'requests'   => $this->model->getRequests(['school_id' => $schoolId, 'affiliate_id' => $affiliateId, 'status' => $this->request->getGet('status') ?: null]),
            'stats'      => $this->model->getStats($schoolId, $affiliateId),
            'slots'      => $this->model->movableSlots($schoolId, $affiliateId),
            'canReview'  => in_array($this->role, ['super_admin', 'school_admin']),
            'canSubmit'  => in_array($this->role, ['affiliate_admin', 'super_admin', 'school_admin']),
        ]);
    }

    public function submit(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'rental_schedule_id' => 'required|integer',
            'new_day'            => 'required|integer|less_than[7]',
            'start_time'         => 'required',
            'end_time'           => 'required',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->with('error', 'Please complete all required fields.');
        }

        $slot = (new RentalScheduleModel())->find((int) $this->request->getPost('rental_schedule_id'));
        // The posted slot id is untrusted: the slot must belong to the caller's own
        // scope (affiliate → own slots; school → its school's slots; super → any).
        // Without this any affiliate could raise a change request against another
        // affiliate's — or another school's — slot.
        helper('tenantscope');
        [$scopeSchool, $scopeAffiliate] = $this->scope();
        if (!$slot || !scope_owns_for_role($slot, $this->role, (int) $scopeSchool, (int) $scopeAffiliate)) {
            return redirect()->back()->with('error', 'Schedule slot not found.');
        }

        $start = $this->request->getPost('start_time');
        $end   = $this->request->getPost('end_time');
        if ($start >= $end) return redirect()->back()->with('error', 'End time must be after start time.');

        $this->model->create([
            'rental_schedule_id' => (int) $slot['id'],
            'affiliate_id'       => (int) $slot['affiliate_id'],
            'school_id'          => (int) $slot['school_id'],
            'original_day'       => (int) $slot['day_of_week'],
            'new_day'            => (int) $this->request->getPost('new_day'),
            'start_time'         => $start,
            'end_time'           => $end,
            'reason'             => $this->request->getPost('reason'),
            'status'             => 'pending',
        ]);

        return redirect()->to(base_url('admin/schedule-changes'))->with('success', 'Change request submitted for school approval.');
    }

    public function approve(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['super_admin', 'school_admin'])) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        // Ownership first (V1.3.012) — before any of this request's data is read,
        // so another tenant's row is never even loaded here.
        if (!$this->ownsChange($id)) {
            return redirect()->back()->with('error', 'Change request not found.');
        }
        $r = $this->model->getById($id);
        if (!$r) return redirect()->back();

        // 23G conflict check: the target day/time must be free (excluding this slot)
        $conflicts = (new RentalScheduleModel())->getConflicts(
            (int) $r['school_id'], (int) ($r['location_id'] ?? 0) ?: null,
            (int) $r['new_day'], $r['start_time'], $r['end_time'], (int) $r['rental_schedule_id']
        );
        if (!empty($conflicts)) {
            $names = implode(', ', array_column($conflicts, 'affiliate_name'));
            return redirect()->back()->with('error', "Cannot approve — conflicts with: {$names}");
        }

        $this->model->approve($id, $this->userId);
        return redirect()->back()->with('success', 'Change approved and calendar updated.');
    }

    public function reject(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['super_admin', 'school_admin'])) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        if (!$this->ownsChange($id)) {
            return redirect()->back()->with('error', 'Change request not found.');
        }
        $this->model->reject($id, $this->userId);
        return redirect()->back()->with('success', 'Change request rejected.');
    }
}
