<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\RentalScheduleModel;
use App\Models\TenantModel;
use App\Models\LocationModel;
use App\Services\RentalAvailabilityService;

class RentalSchedules extends BaseController
{
    /** Operating window drawn on the Studio Availability page (6 AM – 10 PM); occupants outside it are still listed. */
    private const AVAIL_DAY_START = '06:00';
    private const AVAIL_DAY_END   = '22:00';

    private RentalScheduleModel $model;
    private string $role;
    private int    $tenantId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');

        $allowed = ['super_admin', 'school_admin', 'affiliate_admin', 'staff'];
        if (!in_array($this->role, $allowed)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        helper('tenantscope');
        scope_require_tenant($this->role, $this->tenantId, true);   // fail closed: a scoped role with no tenant/parent must never fall through to "all records"
        $this->model = new RentalScheduleModel();
    }

    // ── Index: weekly grid view ───────────────────────────────────────────

    public function index(): string
    {
        $locModel     = new LocationModel();
        $tenantModel  = new TenantModel();
        $db           = \Config\Database::connect();

        // Determine scope
        [$schoolId, $affiliateId] = $this->getScope();

        $filters = [
            'affiliate_id' => $affiliateId ?: ($this->request->getGet('affiliate_id') ?: null),
            'school_id'    => $schoolId,
            'location_id'  => $this->request->getGet('location_id') ?: null,
            'status'       => $this->request->getGet('status') ?: null,
        ];

        $schedules  = $this->model->getSchedules($filters);
        $weeklyGrid = $this->model->getWeeklyGrid($schoolId, $affiliateId ?: (int)($filters['affiliate_id'] ?? 0) ?: null);

        // Dropdowns
        $locations  = $schoolId ? $locModel->getForTenant($schoolId) : [];
        $affiliates = ($this->role === 'super_admin' || $this->role === 'school_admin')
            ? $tenantModel->getRentalAffiliates(['parent_id' => $schoolId ?: null])
            : [];

        $stats = $affiliateId
            ? $this->model->getAffiliateStats($affiliateId)
            : ($schoolId ? $this->model->getSchoolStats($schoolId) : []);

        return view('admin/rental_schedules/index', [
            'title'      => 'Rental Schedules',
            'schedules'  => $schedules,
            'weeklyGrid' => $weeklyGrid,
            'locations'  => $locations,
            'affiliates' => $affiliates,
            'filters'    => $filters,
            'stats'      => $stats,
            'schoolId'   => $schoolId,
            'affiliateId'=> $affiliateId,
        ]);
    }

    // ── Availability checker ──────────────────────────────────────────────

    public function availability(): string
    {
        $locModel    = new LocationModel();
        [$schoolId, $affiliateId] = $this->getScope();

        $day       = (int) ($this->request->getGet('day') ?? date('w'));
        if ($day < 0 || $day > 6) $day = (int) date('w');
        $locations = $schoolId ? $locModel->getForTenant($schoolId) : [];
        $grid      = $schoolId ? $this->model->getStudioAvailability($schoolId, $day) : [];

        // Studio Availability = the SCHOOL's locations offered to rental affiliates. A location is available for
        // rental when the school has it Active (nato_locations.status = 1, the existing Locations toggle); an
        // Inactive one is not — it must never be presented as "free". Date/time availability inside a studio stays
        // with RentalAvailabilityService / the schedule grid. Default = every location; ?filter narrows the list.
        $filter = $this->request->getGet('filter');   // may be an array (?filter[]=x) — never cast blindly
        if (!is_string($filter) || !in_array($filter, ['available', 'unavailable'], true)) $filter = 'all';
        foreach ($locations as &$l) { $l['rental_available'] = (int) ($l['status'] ?? 0) === 1; }
        unset($l);
        $counts = [
            'all'         => count($locations),
            'available'   => count(array_filter($locations, static fn ($l) => $l['rental_available'])),
            'unavailable' => count(array_filter($locations, static fn ($l) => !$l['rental_available'])),
        ];
        if ($filter !== 'all') {
            $locations = array_values(array_filter($locations, static fn ($l) => $l['rental_available'] === ($filter === 'available')));
        }

        // A rental affiliate may see WHEN the studio is taken, never WHO holds it: another affiliate's name and
        // booking label belong to that affiliate (the calendar and the slot picker already show only "Occupied").
        // Real occupancy per studio. The weekday is resolved to its next calendar date (today when today is that
        // weekday) so the ONE existing occupancy engine can answer: RentalAvailabilityService::conflicts() already
        // knows every occupant of a studio — recurring rental bookings with their date overrides and makeups,
        // school classes via BusinessRules::classesOnDate() (exact location match, so a class in Studio 1 never
        // blocks Studio 2), school events and additional-hours requests. Nothing here re-derives occupancy; the
        // engine's answer is only laid out as a timeline of occupied / available ranges.
        $dayNames = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        $date     = $day >= 0 && $day <= 6 ? date('Y-m-d', strtotime($dayNames[$day], strtotime('today'))) : date('Y-m-d');

        // Additional-hours requests read a second time, for their OWN location_id: conflicts() (below) intentionally
        // reports a location-less request against every studio it is asked about (the same "no location = blocks
        // everywhere" rule events use), so the raw rows are the only way to tell which studio (if any) a request
        // really belongs to. A location-less one joins the "No studio assigned" bucket, exactly like a location-less
        // rental schedule already does, instead of falsely occupying every studio; a located one lets studioTimeline()
        // attach it to that one studio, with its real status (not guessed).
        $ahRows = $schoolId ? \Config\Database::connect()->table('nato_additional_hours a')
            ->select('a.location_id, a.start_time, a.end_time, a.status, a.affiliate_id, t.name AS affiliate_name')
            ->join('nato_tenants t', 't.id = a.affiliate_id', 'left')
            ->where('a.school_id', $schoolId)
            ->where('a.request_date', $date)
            ->whereIn('a.status', ['approved', 'pending'])
            ->get()->getResultArray() : [];
        foreach ($ahRows as $a) {
            if (empty($a['location_id'])) {
                $grid[0]['name']    ??= 'General Studio';
                $grid[0]['slots'][]   = ['affiliate_id' => (int) $a['affiliate_id'], 'affiliate_name' => $a['affiliate_name'],
                    'label' => 'Additional hours request', 'status' => $a['status'], 'start_time' => $a['start_time'], 'end_time' => $a['end_time']];
            }
        }

        if ($this->role === 'affiliate_admin') {
            foreach ($grid as $locKey => $locData) {
                foreach ($locData['slots'] ?? [] as $i => $slot) {
                    if ((int) ($slot['affiliate_id'] ?? 0) !== $affiliateId) {
                        $grid[$locKey]['slots'][$i]['affiliate_name'] = 'Booked';
                        $grid[$locKey]['slots'][$i]['label']          = '';
                        $grid[$locKey]['slots'][$i]['status']         = null;   // another affiliate's approval status is theirs to know, not a sibling's
                    }
                }
            }
            foreach ($ahRows as $i => $a) {
                if ((int) ($a['affiliate_id'] ?? 0) !== $affiliateId) {
                    $ahRows[$i]['detail'] = 'Booked';
                    $ahRows[$i]['status'] = null;
                }
            }
        }
        foreach ($ahRows as $i => $a) {
            $ahRows[$i]['detail'] ??= trim(($a['affiliate_name'] ?? '') . ' · Additional hours');
        }

        $svc       = new RentalAvailabilityService();
        $occupancy = [];
        foreach ($locations as $l) {
            $lid = (int) $l['id'];
            $ahHere = array_values(array_filter($ahRows, static fn ($a) => (int) ($a['location_id'] ?? 0) === $lid));
            $occupancy[$lid] = $this->studioTimeline($svc, (int) $schoolId, $lid, $date, $grid[$lid]['slots'] ?? [], $ahHere, $l['rental_available']);
        }

        return view('admin/rental_schedules/availability', [
            'title'     => 'Studio Availability',
            'grid'      => $grid,
            'locations' => $locations,
            'filter'    => $filter,
            'counts'    => $counts,
            'day'       => $day,
            'date'      => $date,
            'occupancy' => $occupancy,
            'window'    => [self::AVAIL_DAY_START, self::AVAIL_DAY_END],
            'schoolId'  => $schoolId,
        ]);
    }

    /**
     * One studio's day as the engine sees it: its occupants (School Class / Rental Booking / Event, sorted) plus
     * the free ranges between them inside the operating window. Rental rows are taken back through the schedule
     * grid (same table, same weekday) because it is per-studio exact and already carries the name / status /
     * anonymised fields this page shows: the engine treats a booking with NO studio as blocking every studio,
     * whereas this page lists those under "No studio assigned" rather than against each location.
     */
    private function studioTimeline(RentalAvailabilityService $svc, int $schoolId, int $locationId, string $date, array $gridSlots, array $ahSlots, bool $rentalAvailable): array
    {
        $anon     = $this->role === 'affiliate_admin';   // class, event and other affiliates' names belong to the school
        $occupied = [];
        foreach ($svc->conflicts($schoolId, $locationId, $date, '00:00:00', '24:00:00') as $c) {
            if ($c['type'] === 'schedule') {
                foreach ($gridSlots as $i => $s) {
                    if (substr($s['start_time'], 0, 5) === $c['start'] && substr($s['end_time'], 0, 5) === $c['end']) {
                        $occupied[] = ['category' => 'rental', 'label' => 'Rental Booking', 'start' => $c['start'], 'end' => $c['end'],
                            'detail' => trim(($s['affiliate_name'] ?? '') . (!empty($s['label']) ? ' · ' . $s['label'] : '')), 'status' => $s['status']];
                        unset($gridSlots[$i]);
                        break;
                    }
                }
                continue;   // no twin in this studio's grid = a booking with no studio assigned
            }
            if ($c['type'] === 'additional_hours') {
                foreach ($ahSlots as $i => $a) {
                    if (substr($a['start_time'], 0, 5) === $c['start'] && substr($a['end_time'], 0, 5) === $c['end']) {
                        $occupied[] = ['category' => 'rental', 'label' => 'Rental Booking', 'start' => $c['start'], 'end' => $c['end'],
                            'detail' => $a['detail'], 'status' => $a['status']];
                        unset($ahSlots[$i]);
                        break;
                    }
                }
                continue;   // no twin at THIS studio's own location = a location-less request, already in "No studio assigned"
            }
            [$category, $label] = match ($c['type']) {
                'class' => ['class', 'School Class'],
                'event' => ['event', 'Event'],
                default => ['rental', 'Rental Booking'],   // makeup session (its own override row is always 'active')
            };
            $occupied[] = ['category' => $category, 'label' => $label, 'start' => $c['start'], 'end' => $c['end'],
                'detail' => $anon ? '' : (string) preg_replace('/^(Class|Event): /', '', $c['label']), 'status' => $category === 'rental' ? 'active' : null];
        }
        usort($occupied, static fn ($a, $b) => [$a['start'], $a['end']] <=> [$b['start'], $b['end']]);

        // Lanes: two occupants overlapping in time (e.g. a class and an event, or two approved bookings) get
        // different lanes so their bars stack instead of visually colliding; the common non-overlapping case is
        // untouched (every entry lane 0, same single-row bar as before).
        $laneEnds = [];
        foreach ($occupied as $i => $o) {
            $lane = 0;
            while (($laneEnds[$lane] ?? '00:00') > $o['start']) { $lane++; }
            $occupied[$i]['lane'] = $lane;
            $laneEnds[$lane] = $o['end'];
        }
        $lanes = count($laneEnds) ?: 1;

        // Free ranges = the gaps between occupants inside the operating window — only for a studio the school
        // offers for rental; an inactive one lists its occupants but is never "Available".
        $timeline = [];
        $cursor   = self::AVAIL_DAY_START;
        foreach ($occupied as $o) {
            $gapEnd = min($o['start'], self::AVAIL_DAY_END);   // an occupant starting after the window must not stretch "Available" past it
            if ($rentalAvailable && $gapEnd > $cursor) {
                $timeline[] = ['category' => 'available', 'label' => 'Available', 'start' => $cursor, 'end' => $gapEnd, 'detail' => '', 'status' => null];
            }
            $timeline[] = $o;
            $cursor = max($cursor, $o['end']);
        }
        if ($rentalAvailable && $cursor < self::AVAIL_DAY_END) {
            $timeline[] = ['category' => 'available', 'label' => 'Available', 'start' => $cursor, 'end' => self::AVAIL_DAY_END, 'detail' => '', 'status' => null];
        }

        return ['date' => $date, 'occupied' => $occupied, 'timeline' => $timeline, 'lanes' => $lanes];
    }

    // ── Add slot form ─────────────────────────────────────────────────────

    public function create(): string
    {
        $locModel    = new LocationModel();
        [$schoolId, $affiliateId] = $this->getScope();
        helper('tenantscope');
        [$affiliateOpts, $schoolOpts] = scope_form_options($this->role, (int) $schoolId, (int) $affiliateId);

        return view('admin/rental_schedules/form', [
            'title'      => 'Add Schedule Slot',
            'slot'       => null,
            'affiliates' => $affiliateOpts,
            'schools'    => $schoolOpts,
            'locations'  => $schoolId ? $locModel->getForTenant($schoolId) : [],
            'schoolId'   => $schoolId,
            'affiliateId'=> $affiliateId,
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'affiliate_id' => 'required|integer',
            'school_id'    => 'required|integer',
            'day_of_week'  => 'required|integer|less_than[7]',
            'start_time'   => 'required',
            'end_time'     => 'required',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Posted affiliate_id/school_id are never trusted for a scoped caller.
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
        $locationId  = (int) $this->request->getPost('location_id') ?: null;
        if ($locationId && ($locErr = scope_location_bookable($locationId, $schoolId)) !== null) {
            return redirect()->back()->withInput()->with('errors', ['location_id' => $locErr]);
        }
        $day         = (int) $this->request->getPost('day_of_week');
        $start       = $this->request->getPost('start_time');
        $end         = $this->request->getPost('end_time');

        // End must be after start
        if ($start >= $end) {
            return redirect()->back()->withInput()
                ->with('errors', ['end_time' => 'End time must be after start time.']);
        }

        // Check conflicts
        $conflicts = $this->model->getConflicts($schoolId, $locationId, $day, $start, $end);
        if (!empty($conflicts)) {
            $names = $this->role === 'affiliate_admin'
                ? 'an existing booking'                       // never name another affiliate to an affiliate
                : implode(', ', array_column($conflicts, 'affiliate_name'));
            return redirect()->back()->withInput()
                ->with('errors', ['conflict' => "Time conflict with: $names"]);
        }

        // Governing agreement (V1.4.002): a booking is tied to the rental
        // agreement for this school↔affiliate pair. An expired/terminated/
        // suspended agreement must NOT generate new bookings. If the pair has an
        // agreement but none is currently active, block. If they have no
        // agreement at all, the booking is ungoverned (agreement_id NULL).
        $agreementModel = new \App\Models\RentalAgreementModel();
        $activeAgreement = $agreementModel->activeFor($affiliateId, $schoolId);
        $agreementId = $activeAgreement['id'] ?? null;
        if ($agreementId === null) {
            $hasAny = ! empty($agreementModel->getAgreements(['school_id' => $schoolId, 'affiliate_id' => $affiliateId]));
            if ($hasAny) {
                return redirect()->back()->withInput()->with('errors', [
                    'agreement' => 'No active rental agreement for this affiliate — the agreement is expired, terminated or suspended. Renew it before adding bookings.',
                ]);
            }
        }

        // school_admin auto-approves; affiliate_admin submits as pending
        $status = ($this->role === 'school_admin' || $this->role === 'super_admin')
            ? 'active' : 'pending_approval';

        $this->model->insert([
            'affiliate_id' => $affiliateId,
            'school_id'    => $schoolId,
            'agreement_id' => $agreementId,
            'location_id'  => $locationId,
            'day_of_week'  => $day,
            'start_time'   => $start,
            'end_time'     => $end,
            'label'        => $this->request->getPost('label'),
            'notes'        => $this->request->getPost('notes'),
            'status'       => $status,
            'approved_by'  => $status === 'active' ? (int) session()->get('user_id') : null,
            'approved_at'  => $status === 'active' ? date('Y-m-d H:i:s') : null,
        ]);

        $msg = $status === 'pending_approval'
            ? 'Slot submitted — pending school approval.'
            : 'Schedule slot added.';

        return redirect()->to(base_url('admin/rental-schedules'))->with('success', $msg);
    }

    // ── Edit / Update ─────────────────────────────────────────────────────

    public function edit(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->ownsSlot($id)) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $slot = $this->model->find($id);
        if ($this->agreementLockedForCaller($slot)) {
            return redirect()->to(base_url('admin/rental-schedules'))->with('error', self::AGREEMENT_LOCK_MSG);
        }

        $locModel    = new LocationModel();
        helper('tenantscope');
        [$affiliateOpts, $schoolOpts] = scope_form_options($this->role, (int) $slot['school_id'], (int) $slot['affiliate_id']);

        return view('admin/rental_schedules/form', [
            'title'      => 'Edit Schedule Slot',
            'slot'       => $slot,
            'affiliates' => $affiliateOpts,
            'schools'    => $schoolOpts,
            'locations'  => $locModel->getForTenant((int)$slot['school_id']),
            'schoolId'   => (int)$slot['school_id'],
            'affiliateId'=> (int)$slot['affiliate_id'],
        ]);
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->ownsSlot($id)) return redirect()->to(base_url('admin/rental-schedules'))->with('error', 'Slot not found.');
        $slot = $this->model->find($id);
        if (!$slot) return redirect()->to(base_url('admin/rental-schedules'));
        if ($this->agreementLockedForCaller($slot)) {
            return redirect()->to(base_url('admin/rental-schedules'))->with('error', self::AGREEMENT_LOCK_MSG);
        }

        $day   = (int) $this->request->getPost('day_of_week');
        $start = $this->request->getPost('start_time');
        $end   = $this->request->getPost('end_time');
        $locId = (int) $this->request->getPost('location_id') ?: null;
        helper('tenantscope');
        if ($locId && ($locErr = scope_location_bookable($locId, (int) $slot['school_id'])) !== null) {
            return redirect()->back()->withInput()->with('errors', ['location_id' => $locErr]);
        }

        // Only the school (super_admin / school_admin — the same roles that may
        // approve()) can change a slot's status. An affiliate keeps the current
        // status, so it can no longer self-approve by picking "Active".
        $status = $slot['status'];
        $posted = (string) $this->request->getPost('status');
        if (in_array($this->role, ['super_admin', 'school_admin'], true)
            && in_array($posted, ['active', 'pending_approval', 'inactive'], true)) {
            $status = $posted;
        }

        // End must be after start
        if ($start >= $end) {
            return redirect()->back()->withInput()
                ->with('errors', ['end_time' => 'End time must be after start time.']);
        }

        $conflicts = $this->model->getConflicts((int)$slot['school_id'], $locId, $day, $start, $end, $id);
        if (!empty($conflicts)) {
            $names = $this->role === 'affiliate_admin'
                ? 'an existing booking'                       // never name another affiliate to an affiliate
                : implode(', ', array_column($conflicts, 'affiliate_name'));
            return redirect()->back()->withInput()
                ->with('errors', ['conflict' => "Time conflict with: $names"]);
        }

        $this->model->update($id, [
            'day_of_week' => $day,
            'start_time'  => $start,
            'end_time'    => $end,
            'location_id' => $locId,
            'label'       => $this->request->getPost('label'),
            'notes'       => $this->request->getPost('notes'),
            'status'      => $status,
        ]);

        return redirect()->to(base_url('admin/rental-schedules'))->with('success', 'Slot updated.');
    }

    // ── Approve (school_admin / super_admin only) ─────────────────────────

    public function approve(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['super_admin', 'school_admin'])) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        if (!$this->ownsSlot($id)) {
            return redirect()->back()->with('error', 'Slot not found.');
        }
        // Approval completes the booking: the studio must still be bookable NOW, not just when the slot was
        // requested (it may have been set Inactive in between).
        $slot = $this->model->find($id);
        helper('tenantscope');
        if (!empty($slot['location_id']) && ($locErr = scope_location_bookable((int) $slot['location_id'], (int) $slot['school_id'])) !== null) {
            return redirect()->back()->with('error', 'Cannot approve: ' . $locErr);
        }
        $this->model->approve($id, (int) session()->get('user_id'));
        return redirect()->back()->with('success', 'Slot approved.');
    }

    // ── Delete ────────────────────────────────────────────────────────────

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->ownsSlot($id)) {
            return redirect()->back()->with('error', 'Slot not found.');
        }
        if ($this->agreementLockedForCaller($this->model->find($id) ?? [])) {
            return redirect()->back()->with('error', self::AGREEMENT_LOCK_MSG);
        }
        $this->model->delete($id);
        return redirect()->back()->with('success', 'Slot removed.');
    }

    // ── AJAX: get locations for a school ─────────────────────────────────

    public function locationsForSchool(int $schoolId): \CodeIgniter\HTTP\Response
    {
        // Another school's studios (names/addresses/phones) are that school's data.
        if ($this->role !== 'super_admin' && $schoolId !== (int) ($this->getScope()[0] ?? 0)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $locations = (new LocationModel())->getForTenant($schoolId);
        return $this->response->setJSON($locations);
    }

    // ── Helper: determine school/affiliate from role ──────────────────────

    private function getScope(): array
    {
        if ($this->role === 'affiliate_admin') {
            // affiliate knows their own tenant and parent school
            $parent = \Config\Database::connect()
                ->table('nato_tenants')
                ->select('parent_tenant_id')
                ->where('id', $this->tenantId)
                ->get()->getRowArray();
            return [(int)($parent['parent_tenant_id'] ?? 0), $this->tenantId];
        }
        if ($this->role === 'school_admin' || $this->role === 'staff') {
            return [$this->tenantId, 0];
        }
        // super_admin — uses query params
        return [
            (int) ($this->request->getGet('school_id') ?? 0),
            (int) ($this->request->getGet('affiliate_id') ?? 0),
        ];
    }

    /**
     * Confirm the caller's tenant owns slot $id before acting on it (V1.3.012).
     *
     * index() scopes the list via getScope(), but approve()/delete() passed the
     * URL id straight to the model — a school_admin could approve or delete
     * another school's studio slot by changing the id (cross-tenant IDOR).
     * Returns true when the caller may act. Shared rule in scope_owns().
     */
    private function ownsSlot(int $id): bool
    {
        helper('tenantscope');
        $row = $this->model->find($id);
        if ($row === null) {
            return false;
        }
        [$schoolId, $affiliateId] = $this->getScope();

        // Role-aware: an AFFILIATE owns only its own affiliate's rows. Feeding an
        // affiliate both ids let a sibling affiliate under the same school edit or
        // delete this slot (cross-affiliate IDOR).
        return scope_owns_for_role($row, $this->role, (int) $schoolId, (int) $affiliateId);
    }

    /**
     * An affiliate may not change or remove a slot that is part of its rental
     * AGREEMENT schedule (origin='agreement'): that recurring schedule drives the
     * billed hours and is owned by the school (agreement builder), not the renter.
     */
    private function agreementLockedForCaller(array $slot): bool
    {
        return $this->role === 'affiliate_admin' && ($slot['origin'] ?? 'booking') === 'agreement';
    }

    private const AGREEMENT_LOCK_MSG = 'This slot is part of your rental agreement schedule — only the school can change it.';
}
