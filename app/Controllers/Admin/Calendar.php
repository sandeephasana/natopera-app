<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\RentalScheduleModel;
use App\Models\ScheduleChangeModel;
use App\Models\AdditionalHoursModel;
use App\Models\RentalSessionOverrideModel;
use App\Models\ClassSessionOverrideModel;
use App\Models\ClassModel;
use App\Models\ClassManageModel;
use App\Models\LocationModel;
use App\Models\TenantModel;

/**
 * Phase 7A — Enhanced Rental Calendar & Scheduling System.
 *
 * One role-scoped FullCalendar:
 *  - school_admin / staff / super_admin → master calendar (everything in the school)
 *  - affiliate_admin                    → their own bookings + free-slot booking
 *
 * Feeds rental schedules + classes (weekly, expanded to dated instances),
 * additional hours + events (dated). Drag-drop moves a rental slot
 * (applied directly by school admin, or raised as a change request by an
 * affiliate). Empty-slot select books additional hours. All writes are
 * conflict-validated.
 */
class Calendar extends BaseController
{
    private string $role;
    private int    $tenantId;
    private int    $userId;

    private const DAY_ABBR = ['sun' => 0, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6];

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');

        if (!in_array($this->role, ['super_admin', 'school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        helper('tenantscope');
        scope_require_tenant($this->role, $this->tenantId, false);   // fail closed: a scoped role with no tenant/parent must never fall through to "all records"
    }

    /** [schoolId, affiliateId|null] for the current user. */
    private function scope(): array
    {
        if ($this->role === 'affiliate_admin') {
            $parent = \Config\Database::connect()->table('nato_tenants')
                ->select('parent_tenant_id')->where('id', $this->tenantId)->get()->getRowArray();
            return [(int)($parent['parent_tenant_id'] ?? 0), $this->tenantId];
        }
        if (in_array($this->role, ['school_admin', 'staff'])) return [$this->tenantId, null];
        // super_admin — optional ?school_id, else first school
        $sid = (int) ($this->request->getGet('school_id') ?? 0);
        if (!$sid) {
            $first = \Config\Database::connect()->table('nato_tenants')->select('id')->where('type', 'school')->orderBy('id')->limit(1)->get()->getRowArray();
            $sid = (int)($first['id'] ?? 0);
        }
        return [$sid, null];
    }

    // ── Calendar page ─────────────────────────────────────────────────────

    /**
     * Strict tenant isolation. Each role sees ONLY its own world; cross-tenant
     * slots are anonymised. Returns ['mode','tenantId','schoolId'].
     *   school          → own school data + rental bookings it manages
     *   affiliate       → own classes/events/attendance only (independent tenant)
     *   rental_affiliate→ own bookings/requests + anonymised studio availability
     */
    private function calendarScope(): array
    {
        $db = \Config\Database::connect();
        if ($this->role === 'affiliate_admin') {
            $t = $db->table('nato_tenants')->select('id, parent_tenant_id, tenant_type, is_rental')
                ->where('id', $this->tenantId)->get()->getRowArray();
            $isRental = ($t['tenant_type'] ?? '') === 'rental_affiliate' || (int) ($t['is_rental'] ?? 0) === 1;
            return ['mode' => $isRental ? 'rental_affiliate' : 'affiliate',
                    'tenantId' => $this->tenantId, 'schoolId' => (int) ($t['parent_tenant_id'] ?? 0)];
        }
        if (in_array($this->role, ['school_admin', 'staff'], true)) {
            return ['mode' => 'school', 'tenantId' => $this->tenantId, 'schoolId' => $this->tenantId];
        }
        // super_admin → acts as a school (optional ?school_id, else first school)
        $sid = (int) ($this->request->getGet('school_id') ?? 0);
        if (!$sid) {
            $first = $db->table('nato_tenants')->select('id')->where('type', 'school')->orderBy('id')->limit(1)->get()->getRowArray();
            $sid = (int) ($first['id'] ?? 0);
        }
        return ['mode' => 'school', 'tenantId' => $sid, 'schoolId' => $sid];
    }

    /** Allowed event types (label + colour) per calendar mode. */
    private function typesFor(string $mode): array
    {
        if ($mode === 'affiliate') {
            return [
                'class'          => ['label' => 'Classes',       'color' => '#22c55e'],
                'event'          => ['label' => 'Events',        'color' => '#0ea5e9'],
                'rangapravesham' => ['label' => 'Rangapravesham','color' => '#64748b'],
                'attendance'     => ['label' => 'Attendance',    'color' => '#06b6d4'],
            ];
        }
        if ($mode === 'rental_affiliate') {
            return [
                'available' => ['label' => 'Available',        'color' => '#22c55e'],
                'occupied'  => ['label' => 'Occupied',         'color' => '#ef4444'],
                'mybooking' => ['label' => 'My Bookings',      'color' => '#3b82f6'],
                'pending'   => ['label' => 'Pending Requests', 'color' => '#f59e0b'],
                'approved'  => ['label' => 'Approved',         'color' => '#16a34a'],
                'blocked'   => ['label' => 'Blocked',          'color' => '#000'],
            ];
        }
        return [ // school
            'class'          => ['label' => 'Classes',          'color' => '#3b82f6'],
            'event'          => ['label' => 'Events',           'color' => '#0ea5e9'],
            'rangapravesham' => ['label' => 'Rangapravesham',   'color' => '#64748b'],
            'rental'         => ['label' => 'Rental Bookings',  'color' => '#ef4444'],
            'availability'   => ['label' => 'Studio Availability','color' => '#f59e0b'],
            'holiday'        => ['label' => 'Holidays',         'color' => '#000'],
            'maintenance'    => ['label' => 'Maintenance',      'color' => '#0ea5e9'],
        ];
    }

    public function index(): string
    {
        $cfg   = $this->calendarScope();
        $mode  = $cfg['mode'];
        $locTenant = $mode === 'rental_affiliate' ? $cfg['schoolId'] : $cfg['tenantId'];
        $locations = $locTenant ? (new LocationModel())->getForTenant($locTenant) : [];
        $title = $mode === 'rental_affiliate' ? 'Rental Booking Calendar'
               : ($mode === 'affiliate' ? 'Affiliate Calendar' : 'School Calendar');

        // V2.0.007: the Calendar is an operational view and no longer auto-scopes to
        // the Priority Semester. The Semester dropdown is the ONLY semester filter —
        // it lists active (non-archived) semesters; "All Semesters" shows everything.
        $semesters = in_array($mode, ['school', 'affiliate'], true)
            ? \Config\Database::connect()->table('nato_semesters')
                ->select('id, name, location_id')
                ->where('tenant_id', $cfg['tenantId'])
                ->where('status !=', 'archived')
                ->orderBy('priority', 'ASC')->orderBy('start_date', 'DESC')
                ->get()->getResultArray()
            : [];

        $viewData = \App\Libraries\CalendarView::build([
            'types'      => $this->typesFor($mode),
            'calBase'    => 'admin/calendar',
            // V4.5.000 — the School Calendar lands on Week (it is an operational
            // screen; the week is the unit staff work in). ?view= still overrides,
            // so Day/Week/Month/Resource all behave exactly as before.
            'defaultView'=> 'week',
            'title'      => $title,
            'mode'       => $mode,
            'locations'  => $locations,
            'semesters'  => $semesters,
            // V3.7.000 — affiliates may create class-related events for their OWN
            // tenant. This flag only surfaces the "create event" FAB, which links
            // to admin/school-events/create; SchoolEvents already admits
            // affiliate_admin and stamps tenant_id from the session, so an
            // affiliate can never create an event for another tenant.
            // rental_affiliate is deliberately excluded — behaviour unchanged.
            'canCreate'  => in_array($mode, ['school', 'affiliate'], true),
            'eventProvider'   => fn ($from, $to, $locId, $semId = null) => $this->collectEvents($cfg, $from, $to, $locId, $semId),
            'revenueResolver' => fn ($date) => (float) (\Config\Database::connect()->query(
                "SELECT COALESCE(SUM(amount),0) t FROM nato_payments WHERE tenant_id=? AND status='completed' AND DATE(paid_at)=?",
                [$cfg['tenantId'], $date])->getRow()->t ?? 0),
        ]);
        // V3.7.000 — the operational right rail (today's classes, 7-day attendance,
        // outstanding fees, upcoming events, notifications) is exactly what an
        // affiliate needs to run its classes. workspaceData() is already fully
        // parameterised by tenant — every query inside is WHERE tenant_id = ? —
        // and it is passed the affiliate's OWN $cfg['tenantId'], so no new query
        // and no widened scope. rental_affiliate is excluded: unchanged.
        if (in_array($mode, ['school', 'affiliate'], true)) {
            $viewData = array_merge($viewData, $this->workspaceData($cfg['tenantId']));
        }
        return view('admin/calendar/index', $viewData);
    }

    /**
     * Operational workspace panels — school mode only.
     * Returns today's classes, 7-day attendance summary, top pending fees,
     * upcoming events, and recent admin notifications for the right rail.
     * All correlated subqueries replaced with JOINs or single-pass counts.
     */
    private function workspaceData(int $tenantId): array
    {
        $db  = \Config\Database::connect();

        // Today's classes — canonical operational rule (shared BusinessRules so
        // the dashboard, attendance and this widget can never disagree).
        $wsTeachers = array_slice((new \App\Services\BusinessRules())->todaysClasses($tenantId), 0, 8);

        // Attendance — past 7 days
        $wsAttRows = $db->query(
            "SELECT status, COUNT(*) AS total FROM nato_attendance
             WHERE tenant_id = ? AND attended_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             GROUP BY status", [$tenantId]
        )->getResultArray();
        $wsAtt = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0];
        foreach ($wsAttRows as $r) {
            if (array_key_exists($r['status'], $wsAtt)) {
                $wsAtt[$r['status']] = (int) $r['total'];
            }
        }

        // Pending fees — active, non-archived students only (BusinessRules).
        $rules  = new \App\Services\BusinessRules();
        $wsFees = $rules->outstandingFees($tenantId, 5);

        // Total pending $ — same rule, single aggregate.
        $wsPendingTotal = $rules->outstandingFeesSummary($tenantId)['total'];

        // Upcoming events — add venue for richer display
        $wsEvents = $db->table('nato_events')
            ->select('id, name, event_date, type, venue')
            ->where('tenant_id', $tenantId)
            ->where('event_date >=', date('Y-m-d'))
            // E013 §3: archived events must not be offered for assignment.
            ->where('archived_at IS NULL', null, false)
            ->whereIn('status', ['planning', 'open'])
            ->orderBy('event_date', 'ASC')
            ->limit(3)->get()->getResultArray();

        // Recent notifications
        $wsNotifs = $db->table('nato_notifications')
            ->select('title, body, type, icon, created_at, is_read')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $this->userId)
            ->orderBy('created_at', 'DESC')
            ->limit(5)->get()->getResultArray();

        // Unread count — shown as badge on the panel header
        $wsUnreadCount = (int) $db->table('nato_notifications')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $this->userId)
            ->where('is_read', 0)
            ->countAllResults();

        return compact(
            'wsTeachers', 'wsAtt',
            'wsFees', 'wsPendingTotal',
            'wsEvents', 'wsNotifs', 'wsUnreadCount'
        );
    }

    /**
     * Role-scoped, tenant-isolated events for [$from,$to]. Cross-tenant slots are
     * anonymised ("Occupied" / "Available", no class/student/teacher/affiliate names).
     *
     * @param array{mode:string,tenantId:int,schoolId:int} $cfg
     * @return array<int,array<string,mixed>>
     */
    /**
     * Gate a rental-booking (nato_rental_schedules `s`) query by its governing
     * agreement's lifecycle (V1.4.002). A booking appears only if it is unlinked
     * (agreement_id NULL — a pre-agreement/ungoverned slot) OR its agreement is
     * date-aware ACTIVE. Expired/terminated/suspended agreements therefore stop
     * their bookings from ever rendering on the calendar.
     */
    private function gateBookingByAgreement(\CodeIgniter\Database\BaseBuilder $b): \CodeIgniter\Database\BaseBuilder
    {
        $today = date('Y-m-d');

        return $b->join('nato_rental_agreements ag', 'ag.id = s.agreement_id', 'left')
            ->groupStart()
                ->where('s.agreement_id IS NULL', null, false)
                ->orGroupStart()
                    ->where('ag.status', 'active')
                    ->groupStart()
                        ->where('ag.agreement_end_date IS NULL', null, false)
                        ->orWhere('ag.agreement_end_date >=', $today)
                    ->groupEnd()
                ->groupEnd()
            ->groupEnd();
    }

    /**
     * Canonical Calendar class-visibility rules applied to a nato_classes builder
     * (aliased `c`). Single source of truth so the school + affiliate + rental-occupied
     * branches never drift (V2.0.007):
     *   • class is active and NOT archived
     *   • class is NOT in an archived semester (a class with no semester still shows)
     *   • optional location narrowing ($locId)
     *   • optional EXPLICIT semester selection from the dropdown ($semId) — this is the
     *     only semester scoping; there is no automatic Priority-Semester filtering.
     * Adds a LEFT JOIN nato_semesters sem; callers must not select sem.* to avoid
     * column collisions with c.*.
     */
    private function scopeCalendarClasses(\CodeIgniter\Database\BaseBuilder $b, int $tenantId, ?int $locId, ?int $semId): \CodeIgniter\Database\BaseBuilder
    {
        $b->join('nato_semesters sem', 'sem.id = c.semester_id', 'left')
          ->where('c.tenant_id', $tenantId)
          ->where('c.status', 'active')
          ->where('c.archived_at IS NULL', null, false)
          ->groupStart()
              ->where('sem.id IS NULL', null, false)
              ->orWhere('sem.status !=', 'archived')
          ->groupEnd();
        if ($locId) { $b->where('c.location_id', $locId); }
        if ($semId) { $b->where('c.semester_id', $semId); }
        return $b;
    }

    private function collectEvents(array $cfg, string $from, string $to, ?int $locId, ?int $semId = null): array
    {
        $db   = \Config\Database::connect();
        $out  = [];
        $mode = $cfg['mode']; $tid = $cfg['tenantId']; $sid = $cfg['schoolId'];

        // V2.0.007: the Calendar is the operational view of EVERYTHING active in the
        // school. It NO LONGER auto-scopes to the Priority Semester — semester
        // filtering is explicit only, via the Semester dropdown ($semId). Archived
        // semesters (and their classes) are always excluded; a class with no semester
        // still shows. context_semester_id()/prioritySemester() are intentionally NOT
        // used here — they remain for modules that genuinely need Priority logic.

        // recurring weekly-class expander; $anon hides names → just "Occupied"
        $pushClasses = function (array $rows, string $type, bool $anon = false) use (&$out, $from, $to) {
            foreach ($rows as $c) {
                if (empty($c['schedule_day']) || empty($c['start_time'])) continue;
                // Only show occurrences inside the class's own scheduled date range.
                [$winFrom, $winTo] = \App\Libraries\CalendarView::clampToRange($from, $to, $c['start_date'] ?? null, $c['end_date'] ?? null);
                if ($winFrom === null) continue;
                foreach (array_filter(array_map('trim', explode(',', strtolower($c['schedule_day'])))) as $abbr) {
                    $d0 = self::DAY_ABBR[$abbr] ?? null;
                    if ($d0 === null) continue;
                    foreach ($this->datesForDow($winFrom, $winTo, $d0) as $d) {
                        $out[] = ['type' => $type, 'date' => $d,
                            'start' => substr($c['start_time'], 0, 5),
                            'end'   => substr((string) ($c['end_time'] ?: $c['start_time']), 0, 5),
                            'title' => $anon ? 'Occupied' : $c['name'],
                            'location' => $c['location_name'] ?? null,
                            'students' => $anon ? null : (int) ($c['enrolled'] ?? 0),
                            'status' => $c['status']];
                    }
                }
            }
        };
        $pushEvents = function (int $tenant) use (&$out, $db, $from, $to) {
            foreach ($db->table('nato_events')->where('tenant_id', $tenant)
                        ->where('event_date >=', $from)->where('event_date <=', $to)
                        // Archived events must not appear on the calendar (matches
                        // the sidebar widget which already excludes them).
                        ->where('archived_at IS NULL', null, false)
                        ->whereIn('status', ['planning', 'open', 'completed'])->get()->getResultArray() as $e) {
                $out[] = ['type' => $e['type'] === 'rangapravesham' ? 'rangapravesham' : 'event',
                    'date' => $e['event_date'], 'start' => $e['start_time'] ? substr($e['start_time'], 0, 5) : '',
                    'end' => $e['end_time'] ? substr($e['end_time'], 0, 5) : '', 'title' => $e['name'],
                    'location' => $e['venue'] ?? null, 'students' => null, 'status' => $e['status']];
            }
        };

        // ===== AFFILIATE — independent tenant: own classes/events/attendance only =====
        if ($mode === 'affiliate') {
            $c = $db->table('nato_classes c')
                ->select('c.*, l.name AS location_name, (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id=c.id AND e.status="active") AS enrolled')
                ->join('nato_locations l', 'l.id = c.location_id', 'left');
            $this->scopeCalendarClasses($c, $tid, $locId, $semId);
            $out = array_merge($out, $this->expandClassSessions($c->get()->getResultArray(), $from, $to));
            $pushEvents($tid);
            // status = attended / counted (MetricRules: late = attended, excused not counted)
            foreach ($db->query("SELECT a.attended_date, COUNT(*) total, " . \App\Services\MetricRules::attendedSql('a.status') . " present, " . \App\Services\MetricRules::countedSql('a.status') . " counted,
                        (SELECT name FROM nato_classes cc WHERE cc.id=a.class_id) cname
                      FROM nato_attendance a WHERE a.tenant_id=? AND a.attended_date BETWEEN ? AND ?
                      GROUP BY a.class_id, a.attended_date", [$tid, $from, $to])->getResultArray() as $a) {
                $out[] = ['type' => 'attendance', 'date' => $a['attended_date'], 'start' => '', 'end' => '',
                    'title' => ($a['cname'] ?: 'Class') . ' attendance', 'location' => null,
                    'students' => (int) $a['total'], 'status' => (int) $a['present'] . '/' . (int) $a['counted']];
            }
            return $out;
        }

        // ===== RENTAL AFFILIATE — own bookings/requests + anonymised studio status =====
        if ($mode === 'rental_affiliate') {
            $mine = $db->table('nato_rental_schedules s')->select('s.*, l.name AS location_name, ag.agreement_start_date, ag.agreement_end_date')
                ->join('nato_locations l', 'l.id = s.location_id', 'left')
                ->where('s.affiliate_id', $tid)->where('s.status !=', 'inactive');
            if ($locId) $mine->where('s.location_id', $locId);
            $this->gateBookingByAgreement($mine);
            $mineRows = $mine->get()->getResultArray();
            foreach ($mineRows as &$r) { $r['base_title'] = $r['label'] ?: 'My booking'; }
            unset($r);
            $out = array_merge($out, $this->expandRentalBookings($mineRows, 'mybooking', $from, $to));
            foreach ($db->table('nato_additional_hours ah')->select('ah.*, l.name AS location_name')
                        ->join('nato_locations l', 'l.id = ah.location_id', 'left')
                        ->where('ah.affiliate_id', $tid)->whereIn('ah.status', ['pending', 'approved'])
                        ->where('ah.request_date >=', $from)->where('ah.request_date <=', $to)->get()->getResultArray() as $h) {
                $out[] = ['type' => $h['status'] === 'approved' ? 'approved' : 'pending', 'date' => $h['request_date'],
                    'start' => substr($h['start_time'], 0, 5), 'end' => substr($h['end_time'], 0, 5),
                    'title' => ucfirst($h['status']) . ' request', 'location' => $h['location_name'] ?? null, 'students' => null, 'status' => $h['status']];
            }
            // anonymised OCCUPIED — school classes + OTHER affiliates' bookings (no names)
            $occ = $db->table('nato_classes c')->select('c.schedule_day, c.start_time, c.end_time, c.start_date, c.end_date, c.status, l.name AS location_name')
                ->join('nato_locations l', 'l.id = c.location_id', 'left');
            $this->scopeCalendarClasses($occ, $sid, $locId, null);
            $pushClasses($occ->get()->getResultArray(), 'occupied', true);
            $oth = $db->table('nato_rental_schedules s')->select('s.*, l.name AS location_name, ag.agreement_start_date, ag.agreement_end_date')
                ->join('nato_locations l', 'l.id = s.location_id', 'left')
                ->where('s.school_id', $sid)->where('s.affiliate_id !=', $tid)->where('s.status !=', 'inactive');
            if ($locId) $oth->where('s.location_id', $locId);
            $this->gateBookingByAgreement($oth);
            foreach ($oth->get()->getResultArray() as $s) {
                [$winFrom, $winTo] = \App\Libraries\CalendarView::clampToRange($from, $to, $s['agreement_start_date'] ?? null, $s['agreement_end_date'] ?? null);
                if ($winFrom === null) continue;   // outside that agreement's term — nothing occupies the studio
                foreach ($this->datesForDow($winFrom, $winTo, (int) $s['day_of_week']) as $d) {
                    $out[] = ['type' => 'occupied', 'date' => $d, 'start' => substr($s['start_time'], 0, 5), 'end' => substr($s['end_time'], 0, 5),
                        'title' => 'Occupied', 'location' => $s['location_name'] ?? null, 'students' => null, 'status' => 'occupied'];
                }
            }
            foreach ($db->table('nato_rental_timings')->where('school_id', $sid)->where('status', 'active')->get()->getResultArray() as $t) {
                foreach ($this->datesForDow($from, $to, (int) $t['day_of_week']) as $d) {
                    $out[] = ['type' => 'available', 'slot' => true, 'date' => $d, 'start' => substr($t['start_time'], 0, 5), 'end' => substr($t['end_time'], 0, 5),
                        'title' => 'Available', 'location' => null, 'students' => null, 'status' => 'available'];
                }
            }
            return $out;
        }

        // ===== SCHOOL — own classes/events + rental bookings it manages =====
        // (NO affiliate classes / students / attendance / payments)
        $sc = $db->table('nato_classes c')
            ->select('c.*, l.name AS location_name, (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id=c.id AND e.status="active") AS enrolled')
            ->join('nato_locations l', 'l.id = c.location_id', 'left');
        $this->scopeCalendarClasses($sc, $sid, $locId, $semId);
        $out = array_merge($out, $this->expandClassSessions($sc->get()->getResultArray(), $from, $to));
        $pushEvents($sid);

        $rs = $db->table('nato_rental_schedules s')->select('s.*, a.name AS affiliate_name, l.name AS location_name, ag.agreement_start_date, ag.agreement_end_date')
            ->join('nato_tenants a', 'a.id = s.affiliate_id', 'left')->join('nato_locations l', 'l.id = s.location_id', 'left')
            ->where('s.school_id', $sid)->where('s.status !=', 'inactive');
        if ($locId) $rs->where('s.location_id', $locId);
        $this->gateBookingByAgreement($rs);
        $rsRows = $rs->get()->getResultArray();
        foreach ($rsRows as &$r) { $r['base_title'] = ($r['affiliate_name'] ?? 'Rental') . ' · ' . ($r['label'] ?: 'Booking'); }
        unset($r);
        $out = array_merge($out, $this->expandRentalBookings($rsRows, 'rental', $from, $to));
        $ah = $db->table('nato_additional_hours ah')->select('ah.*, a.name AS affiliate_name, l.name AS location_name')
            ->join('nato_tenants a', 'a.id = ah.affiliate_id', 'left')->join('nato_locations l', 'l.id = ah.location_id', 'left')
            ->where('ah.school_id', $sid)->where('ah.status !=', 'rejected')
            ->where('ah.request_date >=', $from)->where('ah.request_date <=', $to);
        if ($locId) $ah->where('ah.location_id', $locId);
        foreach ($ah->get()->getResultArray() as $h) {
            $out[] = ['type' => 'rental', 'date' => $h['request_date'], 'start' => substr($h['start_time'], 0, 5), 'end' => substr($h['end_time'], 0, 5),
                'title' => trim(($h['affiliate_name'] ?? '') . ' extra hours'), 'location' => $h['location_name'] ?? null, 'students' => null, 'status' => $h['status']];
        }
        foreach ($db->table('nato_rental_timings t')->select('t.*, a.name AS affiliate_name')
                    ->join('nato_tenants a', 'a.id = t.affiliate_id', 'left')
                    ->where('t.school_id', $sid)->where('t.status', 'active')->get()->getResultArray() as $t) {
            foreach ($this->datesForDow($from, $to, (int) $t['day_of_week']) as $d) {
                $out[] = ['type' => 'availability', 'date' => $d, 'start' => substr($t['start_time'], 0, 5), 'end' => substr($t['end_time'], 0, 5),
                    'title' => 'Available' . (!empty($t['affiliate_name']) ? ' · ' . $t['affiliate_name'] : ''), 'location' => null, 'students' => null, 'status' => 'active'];
            }
        }
        return $out;
    }

    // ── JSON event feed (FullCalendar source) ─────────────────────────────

    public function feed(): \CodeIgniter\HTTP\Response
    {
        // Isolation-safe: same role-scoped, anonymised collection as the page.
        $cfg   = $this->calendarScope();
        $types = $this->typesFor($cfg['mode']);
        $start = substr((string) $this->request->getGet('start'), 0, 10) ?: date('Y-m-01');
        $end   = substr((string) $this->request->getGet('end'),   0, 10) ?: date('Y-m-t');
        $locId = (int) ($this->request->getGet('location_id') ?? 0) ?: null;
        $semId = (int) ($this->request->getGet('semester_id') ?? 0) ?: null;

        $out = [];
        foreach ($this->collectEvents($cfg, $start, $end, $locId, $semId) as $e) {
            $color = $types[$e['type']]['color'] ?? '#000';
            $out[] = [
                'title' => $e['title'],
                'start' => $e['date'] . ($e['start'] ? 'T' . $e['start'] : ''),
                'end'   => $e['date'] . ($e['end'] ? 'T' . $e['end'] : ''),
                'allDay' => empty($e['start']),
                'backgroundColor' => $color, 'borderColor' => $color, 'editable' => false,
                'extendedProps' => ['type' => $e['type'], 'location' => $e['location'] ?? null],
            ];
        }
        return $this->response->setJSON($out);
    }

    /**
     * Expand recurring rental bookings over [$from,$to] WITH per-occurrence overrides.
     * Each $row needs: id, day_of_week, start_time, end_time, base_title, location_name, status.
     * Originals with a 'cancelled'/'missed'/'rescheduled' override are flagged (session=…);
     * 'rescheduled' overrides additionally emit a Makeup event on the makeup date.
     */
    private function expandRentalBookings(array $rows, string $type, string $from, string $to): array
    {
        if (!$rows) return [];
        $ids  = array_column($rows, 'id');
        $ovrs = (new RentalSessionOverrideModel())->forRange($ids, $from, $to);
        $map = [];       // [schedId][original_date] = override
        $makeups = [];
        foreach ($ovrs as $o) {
            $map[$o['rental_schedule_id']][$o['original_date']] = $o;
            if ($o['action'] === 'rescheduled' && $o['makeup_date'] && $o['makeup_date'] >= $from && $o['makeup_date'] <= $to) {
                $makeups[] = $o;
            }
        }
        $rowsById = [];
        foreach ($rows as $r) { $rowsById[(int) $r['id']] = $r; }

        $out = [];
        foreach ($rows as $r) {
            $sid = (int) $r['id'];
            // An agreement schedule only has occurrences inside its agreement's term (same rule as classes and as
            // RentalAgreementBillingService::monthlyActivity); a plain booking (no agreement) is unbounded.
            [$winFrom, $winTo] = \App\Libraries\CalendarView::clampToRange($from, $to, $r['agreement_start_date'] ?? null, $r['agreement_end_date'] ?? null);
            if ($winFrom === null) continue;
            foreach ($this->datesForDow($winFrom, $winTo, (int) $r['day_of_week']) as $d) {
                $base = ['type' => $type, 'ref' => $sid, 'occ' => $d, 'editable' => true, 'date' => $d,
                    'start' => substr($r['start_time'], 0, 5), 'end' => substr($r['end_time'], 0, 5),
                    'location' => $r['location_name'] ?? null, 'students' => null];
                $ovr = $map[$sid][$d] ?? null;
                if ($ovr && in_array($ovr['action'], ['cancelled', 'missed'], true)) {
                    $out[] = array_merge($base, ['title' => 'Missed · ' . $r['base_title'], 'status' => $ovr['action'], 'session' => 'missed']);
                } elseif ($ovr && $ovr['action'] === 'rescheduled') {
                    $out[] = array_merge($base, ['title' => 'Rescheduled · ' . $r['base_title'], 'status' => 'rescheduled', 'session' => 'rescheduled']);
                } else {
                    $out[] = array_merge($base, ['title' => $r['base_title'], 'status' => $r['status'] ?? 'active']);
                }
            }
        }
        foreach ($makeups as $o) {
            $r = $rowsById[(int) $o['rental_schedule_id']] ?? null;
            if (!$r) continue;
            $out[] = ['type' => $type, 'ref' => (int) $o['rental_schedule_id'], 'occ' => $o['makeup_date'], 'editable' => true,
                'date' => $o['makeup_date'], 'start' => substr((string) $o['makeup_start'], 0, 5), 'end' => substr((string) $o['makeup_end'], 0, 5),
                'title' => 'Makeup · ' . $r['base_title'], 'location' => $o['makeup_location_name'] ?? $r['location_name'] ?? null,
                'students' => null, 'status' => 'makeup', 'session' => 'makeup', 'source_date' => $o['original_date']];
        }
        return $out;
    }

    /**
     * Expand recurring CLASSES over [$from,$to] WITH per-occurrence overrides
     * (reschedule/cancel/makeup) — same pattern as expandRentalBookings, but for
     * nato_classes. Bounded to each class's own start_date/end_date (see
     * CalendarView::clampToRange). NEVER touches nato_classes.schedule_day —
     * only annotates or redirects ONE dated occurrence via
     * nato_class_session_overrides.
     * Each $row needs: id, schedule_day, start_time, end_time, start_date,
     * end_date, name, location_name, enrolled, status.
     */
    private function expandClassSessions(array $rows, string $from, string $to): array
    {
        $rows = array_values(array_filter($rows, static fn ($c) => !empty($c['schedule_day']) && !empty($c['start_time'])));
        if (!$rows) return [];

        $ids  = array_column($rows, 'id');
        $ovrs = (new ClassSessionOverrideModel())->forRange($ids, $from, $to);
        $map = [];       // [classId][original_date] = override
        $makeups = [];
        foreach ($ovrs as $o) {
            if ($o['original_date']) $map[$o['class_id']][$o['original_date']] = $o;
            if (in_array($o['action'], ['rescheduled', 'makeup_extra'], true)
                && $o['makeup_date'] && $o['makeup_date'] >= $from && $o['makeup_date'] <= $to) {
                $makeups[] = $o;
            }
        }
        $rowsById = [];
        foreach ($rows as $r) { $rowsById[(int) $r['id']] = $r; }

        $out = [];
        foreach ($rows as $c) {
            $cid = (int) $c['id'];
            [$winFrom, $winTo] = \App\Libraries\CalendarView::clampToRange($from, $to, $c['start_date'] ?? null, $c['end_date'] ?? null);
            if ($winFrom === null) continue;
            foreach (array_filter(array_map('trim', explode(',', strtolower($c['schedule_day'])))) as $abbr) {
                $d0 = self::DAY_ABBR[$abbr] ?? null;
                if ($d0 === null) continue;
                foreach ($this->datesForDow($winFrom, $winTo, $d0) as $d) {
                    $base = ['type' => 'class', 'ref' => $cid, 'occ' => $d, 'date' => $d,
                        'start' => substr($c['start_time'], 0, 5),
                        'end'   => substr((string) ($c['end_time'] ?: $c['start_time']), 0, 5),
                        'location' => $c['location_name'] ?? null, 'students' => (int) ($c['enrolled'] ?? 0)];
                    $ovr = $map[$cid][$d] ?? null;
                    if ($ovr && in_array($ovr['action'], ['cancelled', 'missed'], true)) {
                        $out[] = array_merge($base, ['title' => 'Missed · ' . $c['name'], 'status' => $ovr['action'], 'session' => 'missed']);
                    } elseif ($ovr && $ovr['action'] === 'rescheduled') {
                        $out[] = array_merge($base, ['title' => 'Rescheduled · ' . $c['name'], 'status' => 'rescheduled', 'session' => 'rescheduled']);
                    } elseif ($ovr && $ovr['action'] === 'teacher_change') {
                        $suffix = !empty($ovr['override_teacher_name']) ? ' (' . $ovr['override_teacher_name'] . ')' : '';
                        $out[] = array_merge($base, ['title' => $c['name'] . $suffix, 'status' => 'teacher_change', 'session' => 'teacher_change']);
                    } elseif ($ovr && $ovr['action'] === 'room_change') {
                        $suffix = !empty($ovr['override_room_name']) ? ' @ ' . $ovr['override_room_name'] : '';
                        $out[] = array_merge($base, [
                            'title' => $c['name'] . $suffix, 'status' => 'room_change', 'session' => 'room_change',
                            'location' => $ovr['override_room_name'] ?? $base['location'],
                        ]);
                    } else {
                        // Base session; annotate if teacher or room overrides coexist on a rescheduled/other row
                        $suffix = '';
                        if ($ovr && !empty($ovr['override_teacher_name'])) $suffix .= ' (' . $ovr['override_teacher_name'] . ')';
                        $out[] = array_merge($base, ['title' => $c['name'] . $suffix, 'status' => $c['status'] ?? 'active']);
                    }
                }
            }
        }
        foreach ($makeups as $o) {
            $r = $rowsById[(int) $o['class_id']] ?? null;
            if (!$r) continue;
            $out[] = ['type' => 'class', 'ref' => (int) $o['class_id'], 'occ' => $o['makeup_date'], 'date' => $o['makeup_date'],
                'start' => substr((string) $o['makeup_start'], 0, 5), 'end' => substr((string) $o['makeup_end'], 0, 5),
                'title' => 'Makeup · ' . $r['name'], 'location' => $o['makeup_location_name'] ?? $r['location_name'] ?? null,
                'students' => (int) ($r['enrolled'] ?? 0), 'status' => 'makeup', 'session' => 'makeup', 'source_date' => $o['original_date']];
        }
        return $out;
    }

    /** All Y-m-d dates within [from,to] that fall on $dow (0=Sun..6=Sat). */
    private function datesForDow(string $from, string $to, int $dow): array
    {
        $out = [];
        $cur = strtotime($from);
        $end = strtotime($to);
        // advance to first matching weekday
        while ($cur <= $end && (int) date('w', $cur) !== $dow) {
            $cur = strtotime('+1 day', $cur);
        }
        for (; $cur <= $end; $cur = strtotime('+7 days', $cur)) {
            $out[] = date('Y-m-d', $cur);
        }
        return $out;
    }

    // ── Drag / move a rental slot ─────────────────────────────────────────

    public function move(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $scheduleId = (int) $this->request->getPost('scheduleId');
        $newDate    = substr((string) $this->request->getPost('newDate'), 0, 10);
        $startTime  = $this->request->getPost('startTime');
        $endTime    = $this->request->getPost('endTime');
        $reasonIn   = trim((string) $this->request->getPost('reason'));

        $rsModel = new RentalScheduleModel();
        $slot = $rsModel->find($scheduleId);
        if (!$slot || (int) $slot['school_id'] !== $schoolId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Slot not found.']);
        }
        if ($affiliateId && (int) $slot['affiliate_id'] !== $affiliateId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Not your booking.']);
        }
        if ($startTime >= $endTime) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'End time must be after start time.']);
        }

        $newDow = (int) date('w', strtotime($newDate));
        $newLoc = (int) $this->request->getPost('location_id') ?: ($slot['location_id'] ?: null);
        helper('tenantscope');
        if ($newLoc && ($locErr = scope_location_bookable((int) $newLoc, (int) $schoolId)) !== null) {
            return $this->response->setJSON(['ok' => false, 'msg' => $locErr]);
        }

        // Conflict validation (excluding this slot)
        $conflicts = $rsModel->getConflicts($schoolId, $newLoc ?: null, $newDow, $startTime, $endTime, $scheduleId);
        if (!empty($conflicts)) {
            // An affiliate must not learn which OTHER affiliate holds the slot (calendar shows "Occupied" only).
            $names = $affiliateId ? '' : implode(', ', array_filter(array_column($conflicts, 'affiliate_name')));
            return $this->response->setJSON(['ok' => false, 'msg' => 'Selected time slot is unavailable' . ($names ? ' (conflicts with ' . $names . ')' : '') . '.']);
        }

        // affiliate → change request; school admin → apply directly
        if ($this->role === 'affiliate_admin') {
            (new ScheduleChangeModel())->create([
                'rental_schedule_id' => $scheduleId,
                'affiliate_id'       => (int) $slot['affiliate_id'],
                'school_id'          => $schoolId,
                'original_day'       => (int) $slot['day_of_week'],
                'new_day'            => $newDow,
                'start_time'         => $startTime,
                'end_time'           => $endTime,
                'reason'             => $reasonIn ?: 'Moved via calendar',
                'status'             => 'pending',
            ]);
            return $this->response->setJSON(['ok' => true, 'applied' => false, 'msg' => 'Change request submitted for school approval.']);
        }

        $rsModel->update($scheduleId, ['day_of_week' => $newDow, 'start_time' => $startTime, 'end_time' => $endTime, 'location_id' => $newLoc]);
        $this->notifyAffiliate((int) $slot['affiliate_id'], 'Booking rescheduled',
            'Your "' . ($slot['label'] ?: 'studio') . '" booking has been moved to ' . $this->dowName($newDow) . ' '
            . date('g:i A', strtotime($startTime)) . ' – ' . date('g:i A', strtotime($endTime)) . '.');
        return $this->response->setJSON(['ok' => true, 'applied' => true, 'msg' => 'Booking moved.']);
    }

    // ── Book an additional-hours slot from a free calendar selection ───────

    public function book(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $date    = substr((string) $this->request->getPost('date'), 0, 10);
        $start   = $this->request->getPost('startTime');
        $end     = $this->request->getPost('endTime');
        $locId   = (int) $this->request->getPost('location_id') ?: null;
        $postedAff = $affiliateId ?: ((int) $this->request->getPost('affiliate_id') ?: 0);

        if (!$postedAff) return $this->response->setJSON(['ok' => false, 'msg' => 'Select a rental affiliate first.']);
        // The posted affiliate is never trusted: it must be a rental affiliate OF this school
        // (an affiliate caller is always itself), and the studio must belong to this school.
        helper('tenantscope');
        $pair = scope_resolve_pair($this->role, $this->tenantId, (int) $schoolId, (int) $postedAff);
        if ($pair === null) return $this->response->setJSON(['ok' => false, 'msg' => 'That affiliate is not part of this school.']);
        [$schoolId, $affId] = $pair;
        if ($locId && ($locErr = scope_location_bookable($locId, (int) $schoolId)) !== null) {
            return $this->response->setJSON(['ok' => false, 'msg' => $locErr]);
        }
        if (!$date || !$start || !$end || $start >= $end) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Invalid time range.']);
        }

        // Single authoritative availability check — schedules, session
        // overrides, classes, events and other additional-hours requests,
        // not just other weekly bookings (V-ADDHRS-001).
        $conflicts = (new \App\Services\RentalAvailabilityService())->conflicts($schoolId, $locId, $date, $start, $end);
        if (!empty($conflicts)) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Sorry, this time slot is no longer available.']);
        }

        // school admin booking auto-approves; affiliate request is pending
        $status = in_array($this->role, ['super_admin', 'school_admin', 'staff']) ? 'approved' : 'pending';
        $data = [
            'affiliate_id' => $affId,
            'school_id'    => $schoolId,
            'location_id'  => $locId,
            'request_date' => $date,
            'start_time'   => $start,
            'end_time'     => $end,
            'reason'       => 'Booked from calendar',
            'status'       => $status,
        ];
        if ($status === 'approved') { $data['reviewed_by'] = $this->userId; $data['reviewed_at'] = date('Y-m-d H:i:s'); }
        $id = (new AdditionalHoursModel())->insert($data);

        // Approved hours bill exactly once, through the agreement's normal
        // periodic/reconciliation billing (RentalAgreementBillingService) —
        // no instant ad-hoc invoice here (that used to double-bill the same
        // approved hours: once immediately, once again in the next periodic
        // invoice's extraHoursInPeriod()/reconcile()).
        if ($status === 'pending') {
            $this->notifySchoolOfHoursRequest($schoolId, $affId, (int) $id, $date, $start, $end, $locId, 'Booked from calendar');
        }

        return $this->response->setJSON([
            'ok'  => true,
            'msg' => $status === 'approved' ? 'Hours booked.' : 'Booking request submitted for approval.',
        ]);
    }

    /** Notify the school that a rental affiliate requested additional hours (pending approval). */
    private function notifySchoolOfHoursRequest(int $schoolId, int $affiliateId, int $requestId, string $date, string $start, string $end, ?int $locationId, string $reason): void
    {
        try {
            $db = \Config\Database::connect();
            $affiliateName = $db->table('nato_tenants')->select('name')->where('id', $affiliateId)->get()->getRowArray()['name'] ?? 'A rental affiliate';
            $locationName  = $locationId ? ($db->table('nato_locations')->select('name')->where('id', $locationId)->get()->getRowArray()['name'] ?? null) : null;
            $hours = round((strtotime($end) - strtotime($start)) / 3600, 2);
            $body = sprintf(
                '%s requested %s (%s) %s–%s (%sh)%s — %s',
                $affiliateName, date('M j, Y', strtotime($date)), date('l', strtotime($date)),
                date('g:i A', strtotime($start)), date('g:i A', strtotime($end)),
                rtrim(rtrim(number_format($hours, 2), '0'), '.'),
                $locationName ? ' at ' . $locationName : '', $reason
            );
            (new \App\Libraries\Notifier())->notifyRoles($schoolId, ['school_admin', 'staff'], [
                'type' => 'request', 'icon' => 'ri-timer-flash-line',
                'title' => 'Rental Affiliate requested additional hours', 'body' => $body,
                'link' => 'admin/additional-hours/view/' . $requestId,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Calendar notifySchoolOfHoursRequest failed: ' . $e->getMessage());
        }
    }

    // ── Booking detail for the right-side drawer (own booking only) ───────
    public function bookingDetail(int $id): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $db = \Config\Database::connect();
        $s = $db->table('nato_rental_schedules sc')->select('sc.*, l.name AS location_name')
            ->join('nato_locations l', 'l.id = sc.location_id', 'left')->where('sc.id', $id)->get()->getRowArray();
        if (!$s || (int) $s['school_id'] !== $schoolId)               return $this->response->setJSON(['ok' => false, 'msg' => 'Booking not found.']);
        if ($affiliateId && (int) $s['affiliate_id'] !== $affiliateId) return $this->response->setJSON(['ok' => false, 'msg' => 'Not your booking.']);

        $affId    = (int) $s['affiliate_id'];
        $isSchool = !$affiliateId;
        $agr   = $db->table('nato_rental_agreements')->where('rental_affiliate_id', $affId)->orderBy('id', 'DESC')->get(1)->getRowArray();
        $used  = (float) ($db->query("SELECT COALESCE(SUM(TIME_TO_SEC(end_time)-TIME_TO_SEC(start_time))/3600,0) h FROM nato_rental_schedules WHERE affiliate_id=? AND status<>'inactive'", [$affId])->getRow()->h ?? 0);
        $payRows = $db->table('nato_rental_payments')->where('affiliate_id', $affId)->orderBy('id', 'DESC')->limit($isSchool ? 6 : 1)->get()->getResultArray();
        $pay   = $payRows[0] ?? null;
        $dur   = (strtotime($s['end_time']) - strtotime($s['start_time'])) / 3600;
        $affName = $db->table('nato_tenants')->select('name')->where('id', $affId)->get()->getRowArray()['name'] ?? 'Rental affiliate';
        $chg   = $db->table('nato_schedule_change_requests')->where('rental_schedule_id', $id)->where('status', 'pending')->orderBy('id', 'DESC')->get(1)->getRowArray();

        return $this->response->setJSON([
            'ok' => true,
            'is_school' => $isSchool,
            'affiliate' => $affName,
            'editable' => !$affiliateId || (int) $s['affiliate_id'] === $affiliateId,
            'booking' => [
                'id' => (int) $s['id'], 'label' => $s['label'] ?: 'Rental booking', 'affiliate_id' => $affId,
                'location' => $s['location_name'] ?? 'Studio', 'location_id' => (int) ($s['location_id'] ?? 0),
                'day_of_week' => (int) $s['day_of_week'], 'day_name' => RentalScheduleModel::dayName((int) $s['day_of_week']),
                'start_time' => substr($s['start_time'], 0, 5), 'end_time' => substr($s['end_time'], 0, 5),
                'duration' => round($dur, 2), 'status' => $s['status'],
            ],
            'agreement' => $agr ? [
                'billing_frequency' => $agr['billing_frequency'], 'hourly_rate' => (float) $agr['hourly_rate'],
                'weekly_hours' => $agr['weekly_hours'] !== null ? (float) $agr['weekly_hours'] : null,
                'monthly_hours' => $agr['monthly_hours'] !== null ? (float) $agr['monthly_hours'] : null,
                'used_weekly' => round($used, 2),
                'remaining' => $agr['weekly_hours'] !== null ? round((float) $agr['weekly_hours'] - $used, 2) : null,
                'status' => $agr['status'],
            ] : null,
            'invoice' => $pay ? ['amount' => (float) $pay['amount'], 'status' => $pay['status'], 'paid_at' => $pay['paid_at']] : null,
            'payments' => array_map(static fn ($p) => [
                'amount' => (float) $p['amount'], 'status' => $p['status'],
                'date' => $p['period_start'] ?? substr((string) $p['created_at'], 0, 10), 'type' => $p['billing_type'],
            ], $payRows),
            'pending_change' => $chg ? [
                'id' => (int) $chg['id'], 'new_day' => RentalScheduleModel::dayName((int) $chg['new_day']),
                'start' => substr($chg['start_time'], 0, 5), 'end' => substr($chg['end_time'], 0, 5), 'reason' => $chg['reason'],
            ] : null,
            'makeups' => array_map(static fn ($o) => [
                'original_date' => $o['original_date'], 'action' => $o['action'], 'makeup_date' => $o['makeup_date'],
                'makeup' => $o['makeup_date'] ? substr((string) $o['makeup_start'], 0, 5) . '–' . substr((string) $o['makeup_end'], 0, 5) : null,
                'location' => $o['makeup_location_name'], 'reason' => $o['reason'],
            ], (new RentalSessionOverrideModel())->forSchedule($id)),
        ]);
    }

    // ── Cancel a booking (reason required) ────────────────────────────────
    public function bookingCancel(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $id     = (int) $this->request->getPost('scheduleId');
        $reason = trim((string) $this->request->getPost('reason'));
        if ($reason === '') return $this->response->setJSON(['ok' => false, 'msg' => 'Please give a cancellation reason.']);

        $rsModel = new RentalScheduleModel();
        $s = $rsModel->find($id);
        if (!$s || (int) $s['school_id'] !== $schoolId)               return $this->response->setJSON(['ok' => false, 'msg' => 'Booking not found.']);
        if ($affiliateId && (int) $s['affiliate_id'] !== $affiliateId) return $this->response->setJSON(['ok' => false, 'msg' => 'Not your booking.']);
        // The agreement's recurring schedule drives the billed hours and is school-owned:
        // an affiliate can cancel individual SESSIONS (session-cancel) but not remove the slot.
        if ($affiliateId && ($s['origin'] ?? 'booking') === 'agreement') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'This slot is part of your rental agreement schedule — only the school can change it. You can cancel a single session instead.']);
        }

        $rsModel->update($id, ['status' => 'inactive', 'notes' => trim((string) ($s['notes'] ?? '') . ' · Cancelled: ' . $reason)]);
        return $this->response->setJSON(['ok' => true, 'msg' => 'Booking cancelled.']);
    }

    // ── Approve / reject a pending schedule-change request (school only) ───
    public function changeApprove(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        if ($affiliateId) return $this->response->setJSON(['ok' => false, 'msg' => 'Only the school can approve.']);
        $cm = new ScheduleChangeModel();
        $r  = $cm->getById((int) $this->request->getPost('changeId'));
        if (!$r || (int) $r['school_id'] !== $schoolId || $r['status'] !== 'pending') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Request not found.']);
        }
        // re-validate availability at approval time
        $rsModel = new RentalScheduleModel();
        $slot = $rsModel->find((int) $r['rental_schedule_id']);
        $conflicts = $rsModel->getConflicts($schoolId, $slot['location_id'] ?: null, (int) $r['new_day'], $r['start_time'], $r['end_time'], (int) $r['rental_schedule_id']);
        if (!empty($conflicts)) return $this->response->setJSON(['ok' => false, 'msg' => 'Cannot approve — that slot now conflicts with another booking.']);

        $cm->approve((int) $r['id'], $this->userId);
        $this->notifyAffiliate((int) $r['affiliate_id'], 'Schedule change approved',
            'Your studio booking has been moved to ' . $this->dowName((int) $r['new_day']) . ' '
            . date('g:i A', strtotime($r['start_time'])) . ' – ' . date('g:i A', strtotime($r['end_time'])) . '.');
        return $this->response->setJSON(['ok' => true, 'msg' => 'Change approved and applied to the booking.']);
    }

    public function changeReject(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        if ($affiliateId) return $this->response->setJSON(['ok' => false, 'msg' => 'Only the school can reject.']);
        $cm = new ScheduleChangeModel();
        $r  = $cm->getById((int) $this->request->getPost('changeId'));
        if (!$r || (int) $r['school_id'] !== $schoolId || $r['status'] !== 'pending') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Request not found.']);
        }
        $cm->reject((int) $r['id'], $this->userId);
        return $this->response->setJSON(['ok' => true, 'msg' => 'Change request rejected.']);
    }

    // ── Per-occurrence: reschedule / makeup ONE missed session ────────────
    // Creates an override; the recurring nato_rental_schedules row is NOT touched.
    public function sessionReschedule(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $scheduleId = (int) $this->request->getPost('scheduleId');
        $origDate   = substr((string) $this->request->getPost('originalDate'), 0, 10);
        $makeupDate = substr((string) $this->request->getPost('makeupDate'), 0, 10);
        $start      = $this->request->getPost('startTime');
        $end        = $this->request->getPost('endTime');
        $locId      = (int) $this->request->getPost('location_id') ?: null;
        $reason     = trim((string) $this->request->getPost('reason'));

        $slot = (new RentalScheduleModel())->find($scheduleId);
        if (!$slot || (int) $slot['school_id'] !== $schoolId)               return $this->response->setJSON(['ok' => false, 'msg' => 'Booking not found.']);
        if ($affiliateId && (int) $slot['affiliate_id'] !== $affiliateId)   return $this->response->setJSON(['ok' => false, 'msg' => 'Not your booking.']);
        $validDate = static fn ($d) => is_string($d) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
        $validTime = static fn ($t) => is_string($t) && preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $t) === 1;
        if (!$origDate || !$makeupDate || !$start || !$end || !$validDate($origDate) || !$validDate($makeupDate) || !$validTime($start) || !$validTime($end) || $start >= $end) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Pick a valid makeup date and time.']);
        }
        if ($affiliateId) {
            $err = $this->affiliateOccurrenceError($slot, $origDate);
            if ($err !== null) return $this->response->setJSON(['ok' => false, 'msg' => $err]);
            if ($makeupDate < date('Y-m-d')) return $this->response->setJSON(['ok' => false, 'msg' => 'The makeup date cannot be in the past.']);
        }

        // validate availability at the makeup slot — the ONE availability engine (schedules + overrides/makeups,
        // classes, events, other bookings' additional hours), not the weekday-only schedule check
        $loc       = $locId ?: ($slot['location_id'] ?: null);
        helper('tenantscope');
        if ($loc && ($locErr = scope_location_bookable((int) $loc, (int) $schoolId)) !== null) {
            return $this->response->setJSON(['ok' => false, 'msg' => $locErr]);
        }
        $conflicts = (new \App\Services\RentalAvailabilityService())->conflicts(
            $schoolId, $loc, $makeupDate, $start, $end, null, ['schedule_id' => $scheduleId, 'date' => $origDate]);
        if (!empty($conflicts)) {
            // the school is told what is in the way; an affiliate never learns who or what else holds the slot
            $names = $affiliateId ? '' : implode(', ', array_unique(array_column($conflicts, 'label')));
            return $this->response->setJSON(['ok' => false, 'msg' => 'Makeup slot unavailable' . ($names ? ' (conflicts with ' . $names . ')' : '') . '.']);
        }

        (new RentalSessionOverrideModel())->upsert([
            'rental_schedule_id' => $scheduleId, 'affiliate_id' => (int) $slot['affiliate_id'], 'school_id' => $schoolId,
            'original_date' => $origDate, 'action' => 'rescheduled',
            'makeup_date' => $makeupDate, 'makeup_start' => $start, 'makeup_end' => $end, 'makeup_location_id' => $loc,
            'reason' => $reason ?: 'Makeup for missed session', 'status' => 'active', 'created_by' => $this->userId,
        ]);

        if (!$affiliateId) {   // school scheduled a makeup on the affiliate's booking
            $this->notifyAffiliate((int) $slot['affiliate_id'], 'Makeup class scheduled',
                'A makeup for your "' . ($slot['label'] ?: 'studio') . '" session originally on ' . date('D j M', strtotime($origDate))
                . ' is set for ' . date('D j M', strtotime($makeupDate)) . ' at ' . date('g:i A', strtotime($start)) . ' – ' . date('g:i A', strtotime($end)) . '.');
        }
        return $this->response->setJSON(['ok' => true, 'msg' => 'Makeup session scheduled for ' . date('D j M', strtotime($makeupDate)) . '. The recurring booking is unchanged.']);
    }

    // ── Per-occurrence: mark a single session cancelled / missed (no makeup) ─
    public function sessionCancel(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $scheduleId = (int) $this->request->getPost('scheduleId');
        $origDate   = substr((string) $this->request->getPost('originalDate'), 0, 10);
        $reason     = trim((string) $this->request->getPost('reason'));
        $action     = $this->request->getPost('action') === 'missed' ? 'missed' : 'cancelled';
        if ($reason === '') return $this->response->setJSON(['ok' => false, 'msg' => 'Please give a reason.']);

        $slot = (new RentalScheduleModel())->find($scheduleId);
        if (!$slot || (int) $slot['school_id'] !== $schoolId)               return $this->response->setJSON(['ok' => false, 'msg' => 'Booking not found.']);
        if ($affiliateId && (int) $slot['affiliate_id'] !== $affiliateId)   return $this->response->setJSON(['ok' => false, 'msg' => 'Not your booking.']);
        if (!$origDate) return $this->response->setJSON(['ok' => false, 'msg' => 'Invalid session date.']);
        if ($affiliateId) {
            // An affiliate cancels its OWN, still-changeable session and nothing more. "Missed" is the school's
            // attendance call (billed in full, no credit); a session the school already recorded is not the
            // affiliate's to overwrite (missed → cancelled would turn a no-credit session into a credit).
            if ($action !== 'cancelled') return $this->response->setJSON(['ok' => false, 'msg' => 'Only the school can mark a session missed.']);
            $err = $this->affiliateOccurrenceError($slot, $origDate);
            if ($err !== null) return $this->response->setJSON(['ok' => false, 'msg' => $err]);
            $current = (new RentalSessionOverrideModel())->where('rental_schedule_id', $scheduleId)->where('original_date', $origDate)->first();
            if ($current && ($current['action'] ?? '') === 'missed') {
                return $this->response->setJSON(['ok' => false, 'msg' => 'The school has already recorded this session — contact them to change it.']);
            }
        }

        (new RentalSessionOverrideModel())->upsert([
            'rental_schedule_id' => $scheduleId, 'affiliate_id' => (int) $slot['affiliate_id'], 'school_id' => $schoolId,
            'original_date' => $origDate, 'action' => $action,
            'makeup_date' => null, 'makeup_start' => null, 'makeup_end' => null, 'makeup_location_id' => null,
            'reason' => $reason, 'status' => 'active', 'created_by' => $this->userId,
        ]);

        if (!$affiliateId) {   // school changed the affiliate's booking → tell the affiliate
            $this->notifyAffiliate((int) $slot['affiliate_id'], 'Session ' . $action,
                'Your "' . ($slot['label'] ?: 'studio') . '" session on ' . date('D j M', strtotime($origDate))
                . ' was marked ' . $action . '. Reason: ' . $reason);
        }
        return $this->response->setJSON(['ok' => true, 'msg' => 'This session was marked ' . $action . '. Future sessions are unchanged.']);
    }

    /**
     * For an AFFILIATE caller the occurrence date of a session override must be a real
     * calendar date on the slot's own weekday. Reconciliation credits every 'cancelled'
     * override at full slot hours, so an off-weekday / made-up date would mint credit for
     * a session that never existed. (School callers keep their existing behaviour.)
     */
    /**
     * The rules an AFFILIATE caller must meet to cancel/reschedule one occurrence of its own slot. Every
     * cancelled/rescheduled occurrence feeds Business Case 6 reconciliation (credit at slot hours), so the date has
     * to be a REAL session that is still changeable: an active slot, a real date on the slot's weekday, inside the
     * agreement's term, and today or later — past sessions are the school's to adjust at its month-end review.
     * Returns an error message, or null when acceptable.
     */
    private function affiliateOccurrenceError(array $slot, string $date): ?string
    {
        if (($slot['status'] ?? '') !== 'active') {
            return 'This booking is not active yet, so it has no sessions to change.';
        }
        if (!$this->isScheduledOccurrence($slot, $date)) {
            return 'That date is not one of this booking\'s scheduled sessions.';
        }
        if ($date < date('Y-m-d')) {
            return 'Past sessions can only be changed by the school.';
        }
        if (!empty($slot['agreement_id'])) {
            $ag = (new \App\Models\RentalAgreementModel())->find((int) $slot['agreement_id']);
            if (!$ag || ($ag['status'] ?? '') !== 'active' || $date < $ag['agreement_start_date']
                || (!empty($ag['agreement_end_date']) && $date > $ag['agreement_end_date'])) {
                return 'That date is outside your rental agreement.';
            }
        }
        return null;
    }

    private function isScheduledOccurrence(array $slot, string $date): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return false;
        }
        return (int) date('w', strtotime($date)) === (int) $slot['day_of_week'];
    }

    // ── Notify the affiliate (booking owner) of a schedule change ─────────
    // Rental bookings have no enrolled students; the affected party is the
    // affiliate. When they update their own class to match, that class edit
    // notifies their students (Admin\Classes::update).
    private function notifyAffiliate(int $affiliateId, string $title, string $body): void
    {
        if ($affiliateId <= 0) return;
        (new \App\Libraries\Notifier())->notifyRoles($affiliateId, ['affiliate_admin'], [
            'type'  => 'schedule', 'icon' => 'ri-calendar-event-line',
            'title' => $title, 'body' => $body, 'link' => 'admin/calendar',
        ]);
    }

    private function dowName(int $w): string
    {
        return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$w] ?? '';
    }

    // ════════════════════════════════════════════════════════════════════
    // Class drawer — mini Class-360 panel for the calendar (school/affiliate).
    // Read-only summary + per-occurrence scheduling actions. The recurring
    // nato_classes row (schedule_day/start_time/end_time) is NEVER written
    // to by anything below — only nato_class_session_overrides.
    // ════════════════════════════════════════════════════════════════════

    /** Full detail for the class drawer (teacher/location/semester/schedule, attendance, fees, events, products, activity). */
    public function classDetail(int $id): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $db = \Config\Database::connect();

        $c = $db->table('nato_classes c')
            ->select("c.*, l.name AS location_name, sem.name AS semester_name,
                      CONCAT(t.first_name,' ',t.last_name) AS teacher_name, t.id AS teacher_user_id")
            ->join('nato_locations l', 'l.id = c.location_id', 'left')
            ->join('nato_semesters sem', 'sem.id = c.semester_id', 'left')
            ->join('nato_users t', 't.id = c.teacher_id', 'left')
            ->where('c.id', $id)->get()->getRowArray();
        if (!$c || (int) $c['tenant_id'] !== $tenantId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);
        }

        $ov = (new ClassManageModel())->overview($id, $tenantId);

        // JOIN replaces the IN (subquery) on both — better use of the enrollment index
        $events = $db->query(
            "SELECT DISTINCT ev.id, ev.name, ev.event_date, ev.venue, ev.type
             FROM nato_events ev
             JOIN nato_event_performers ep  ON ep.event_id  = ev.id
             JOIN nato_enrollments enr      ON enr.student_id = ep.student_id
                                           AND enr.class_id   = ? AND enr.status = 'active'
             WHERE ev.tenant_id = ? AND ev.event_date >= CURDATE()
             ORDER BY ev.event_date ASC LIMIT 5", [$id, $tenantId]
        )->getResultArray();

        $products = $db->query(
            "SELECT pa.id, p.name, pa.kind, pa.status, pa.issue_date,
                    CONCAT(s.first_name,' ',s.last_name) AS student_name
             FROM nato_product_assignments pa
             JOIN nato_products p        ON p.id  = pa.product_id
             JOIN nato_students s        ON s.id  = pa.student_id
             JOIN nato_enrollments enr   ON enr.student_id = pa.student_id
                                        AND enr.class_id   = ? AND enr.status = 'active'
             ORDER BY pa.issue_date DESC LIMIT 6", [$id]
        )->getResultArray();

        $activity = $db->table('nato_audit_logs')->where('entity_type', 'class')->where('entity_id', $id)
            ->orderBy('id', 'DESC')->limit(5)->get()->getResultArray();

        // Mini Class 360: roster with per-student attendance rate and fee status.
        // Attendance JOIN groups sessions; overdue kept as correlated sub-select
        // (bounded by LIMIT 15, so at most 15 sub-selects — negligible).
        $roster = $db->query(
            "SELECT s.id, CONCAT(s.first_name,' ',s.last_name) AS name, s.status,
                    ROUND(" . \App\Services\MetricRules::attendedSql('a.status') . " * 100 / NULLIF(" . \App\Services\MetricRules::countedSql('a.status') . ", 0)) AS att_pct,
                    COALESCE((SELECT SUM(o.due_amount) FROM nato_orders o
                              WHERE o.student_id = s.id AND o.tenant_id = ?
                              AND o.status IN ('pending','overdue','partial')), 0) AS overdue
             FROM nato_enrollments e
             JOIN nato_students s ON s.id = e.student_id
             LEFT JOIN nato_attendance a ON a.student_id = s.id AND a.class_id = ?
             WHERE e.class_id = ? AND e.status = 'active'
             GROUP BY s.id, s.first_name, s.last_name, s.status
             ORDER BY s.first_name, s.last_name LIMIT 15", [$tenantId, $id, $id]
        )->getResultArray();

        // Mini Class 360: attendance breakdown for the current calendar month
        $attRows = $db->query(
            "SELECT status, COUNT(*) AS total FROM nato_attendance
             WHERE class_id = ? AND MONTH(attended_date) = MONTH(CURDATE()) AND YEAR(attended_date) = YEAR(CURDATE())
             GROUP BY status", [$id]
        )->getResultArray();
        $attBreakdown = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'total' => 0];
        foreach ($attRows as $row) {
            if (array_key_exists($row['status'], $attBreakdown)) {
                $attBreakdown[$row['status']] = (int) $row['total'];
            }
            $attBreakdown['total'] += (int) $row['total'];
        }
        // MetricRules rate (late = attended, excused not counted); null = nothing counted
        $attBreakdown['rate'] = \App\Services\MetricRules::attendanceRate($attBreakdown['present'], $attBreakdown['late'], $attBreakdown['absent'], $attBreakdown['excused'], 0);

        $schedule = strtoupper(implode('/', array_filter(array_map('trim', explode(',', (string) $c['schedule_day'])))))
            . ' ' . substr((string) $c['start_time'], 0, 5) . '–' . substr((string) $c['end_time'], 0, 5);

        return $this->response->setJSON([
            'ok'       => true,
            'editable' => !$affiliateId || (int) $c['tenant_id'] === $affiliateId,
            'class' => [
                'id' => (int) $c['id'], 'name' => $c['name'], 'status' => $c['status'],
                'teacher' => $c['teacher_name'] ?: '—', 'teacher_id' => $c['teacher_user_id'] ? (int) $c['teacher_user_id'] : null,
                'location' => $c['location_name'] ?: '—', 'location_id' => (int) ($c['location_id'] ?? 0),
                'semester' => $c['semester_name'] ?: '—', 'schedule' => $schedule,
                'start_time' => substr((string) $c['start_time'], 0, 5), 'end_time' => substr((string) $c['end_time'], 0, 5),
            ],
            'students'         => (int) $ov['total_students'],
            'attendance_pct'   => $ov['attendance_pct'],
            'pending_fees'     => (float) $ov['pending_fees'],
            'events' => array_map(static fn ($e) => [
                'id' => (int) $e['id'], 'name' => $e['name'], 'date' => $e['event_date'], 'venue' => $e['venue'], 'type' => $e['type'],
            ], $events),
            'products' => array_map(static fn ($p) => [
                'name' => $p['name'], 'kind' => $p['kind'], 'status' => $p['status'], 'student' => $p['student_name'],
            ], $products),
            'activity' => array_map(static fn ($a) => [
                'action' => $a['action'], 'description' => $a['description'], 'date' => $a['created_at'],
            ], $activity),
            'makeups' => array_map(static fn ($o) => [
                'original_date'   => $o['original_date'],
                'action'          => $o['action'],
                'makeup_date'     => $o['makeup_date'],
                'makeup'          => $o['makeup_date'] ? substr((string) $o['makeup_start'], 0, 5) . '–' . substr((string) $o['makeup_end'], 0, 5) : null,
                'location'        => $o['makeup_location_name'],
                'override_teacher' => $o['override_teacher_name'] ?? null,
                'override_room'    => $o['override_room_name']    ?? null,
                'reason'          => $o['reason'],
            ], (new ClassSessionOverrideModel())->forClass($id)),
            'roster' => array_map(static fn ($s) => [
                'id'      => (int)    $s['id'],
                'name'    =>          $s['name'],
                'status'  =>          $s['status'],
                'att_pct' => isset($s['att_pct']) ? (int) $s['att_pct'] : null,
                'overdue' => (float)  $s['overdue'],
            ], $roster),
            'attendance' => $attBreakdown,
        ]);
    }

    /**
     * Per-occurrence: move/reschedule ONE class session (covers "Reschedule
     * Session", "Change Time Slot" and "Change Location" — all three just set
     * a new date/start/end/location for this one date). Creates an override;
     * nato_classes is NOT touched, so future recurring sessions are unaffected.
     */
    public function classSessionReschedule(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $classId  = (int) $this->request->getPost('classId');
        $origDate = substr((string) $this->request->getPost('originalDate'), 0, 10);
        $newDate  = substr((string) $this->request->getPost('newDate'), 0, 10) ?: $origDate;
        $start    = $this->request->getPost('startTime');
        $end      = $this->request->getPost('endTime');
        $locId    = (int) $this->request->getPost('location_id') ?: null;
        $reason   = trim((string) $this->request->getPost('reason'));

        $class = (new ClassModel())->find($classId);
        if (!$class || (int) $class['tenant_id'] !== $tenantId) return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);
        if (!$origDate || !$newDate || !$start || !$end || $start >= $end) return $this->response->setJSON(['ok' => false, 'msg' => 'Pick a valid date and time.']);

        (new ClassSessionOverrideModel())->upsert([
            'tenant_id' => $tenantId, 'class_id' => $classId, 'original_date' => $origDate, 'action' => 'rescheduled',
            'makeup_date' => $newDate, 'makeup_start' => $start, 'makeup_end' => $end,
            'makeup_location_id' => $locId ?: ($class['location_id'] ?: null),
            'reason' => $reason ?: 'Session moved', 'status' => 'active', 'created_by' => $this->userId,
        ]);

        $this->notifyClassSession($class, 'moved', $origDate, $newDate, $start, $end);
        return $this->response->setJSON(['ok' => true, 'msg' => 'Session moved to ' . date('D j M', strtotime($newDate)) . '. The recurring schedule is unchanged.']);
    }

    /** Add a brand-new makeup session (not tied to any missed date). */
    public function classSessionMakeup(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $classId  = (int) $this->request->getPost('classId');
        $date     = substr((string) $this->request->getPost('date'), 0, 10);
        $start    = $this->request->getPost('startTime');
        $end      = $this->request->getPost('endTime');
        $locId    = (int) $this->request->getPost('location_id') ?: null;
        $reason   = trim((string) $this->request->getPost('reason'));

        $class = (new ClassModel())->find($classId);
        if (!$class || (int) $class['tenant_id'] !== $tenantId) return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);
        if (!$date || !$start || !$end || $start >= $end) return $this->response->setJSON(['ok' => false, 'msg' => 'Pick a valid date and time.']);

        (new ClassSessionOverrideModel())->insertExtra([
            'tenant_id' => $tenantId, 'class_id' => $classId, 'action' => 'makeup_extra',
            'makeup_date' => $date, 'makeup_start' => $start, 'makeup_end' => $end,
            'makeup_location_id' => $locId ?: ($class['location_id'] ?: null),
            'reason' => $reason ?: 'Extra makeup class', 'status' => 'active', 'created_by' => $this->userId,
        ]);

        $this->notifyClassSession($class, 'makeup', null, $date, $start, $end);
        return $this->response->setJSON(['ok' => true, 'msg' => 'Makeup class created for ' . date('D j M', strtotime($date)) . '.']);
    }

    /** Mark a single occurrence cancelled/missed — no makeup. Future sessions are unaffected. */
    public function classSessionCancel(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $classId  = (int) $this->request->getPost('classId');
        $origDate = substr((string) $this->request->getPost('originalDate'), 0, 10);
        $reason   = trim((string) $this->request->getPost('reason'));
        $action   = $this->request->getPost('action') === 'missed' ? 'missed' : 'cancelled';
        if ($reason === '') return $this->response->setJSON(['ok' => false, 'msg' => 'Please give a reason.']);

        $class = (new ClassModel())->find($classId);
        if (!$class || (int) $class['tenant_id'] !== $tenantId) return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);
        if (!$origDate) return $this->response->setJSON(['ok' => false, 'msg' => 'Invalid session date.']);

        (new ClassSessionOverrideModel())->upsert([
            'tenant_id' => $tenantId, 'class_id' => $classId, 'original_date' => $origDate, 'action' => $action,
            'makeup_date' => null, 'makeup_start' => null, 'makeup_end' => null, 'makeup_location_id' => null,
            'reason' => $reason, 'status' => 'active', 'created_by' => $this->userId,
        ]);

        $this->notifyClassSession($class, $action, $origDate, null, null, null);
        return $this->response->setJSON(['ok' => true, 'msg' => 'This session was marked ' . $action . '. Future sessions are unchanged.']);
    }

    // ════════════════════════════════════════════════════════════════════
    // Prompt 5 — Calendar Operational Actions
    // Inline attendance, product/event assignment, session notes.
    // All endpoints are tenant-isolated and audit-logged.
    // ════════════════════════════════════════════════════════════════════

    /** GET: enrolled students with their attendance status for a specific session date. */
    public function attendanceForSession(int $classId): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $date = substr((string) ($this->request->getGet('date') ?? date('Y-m-d')), 0, 10);
        $db   = \Config\Database::connect();

        $class = $db->table('nato_classes')->select('id, name, tenant_id')
            ->where('id', $classId)->get()->getRowArray();
        if (!$class || (int) $class['tenant_id'] !== $tenantId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);
        }

        $rows = $db->query(
            "SELECT s.id, CONCAT(s.first_name,' ',s.last_name) AS name,
                    a.status AS att_status, a.note AS att_note
             FROM nato_enrollments e
             JOIN nato_students s ON s.id = e.student_id
             LEFT JOIN nato_attendance a
               ON a.student_id = s.id AND a.class_id = ? AND a.attended_date = ?
             WHERE e.class_id = ? AND e.status = 'active'
             ORDER BY s.first_name, s.last_name",
            [$classId, $date, $classId]
        )->getResultArray();

        return $this->response->setJSON([
            'ok'         => true,
            'date'       => $date,
            'class_name' => $class['name'],
            'students'   => array_map(static fn ($r) => [
                'id'     => (int) $r['id'],
                'name'   => $r['name'],
                'status' => $r['att_status'] ?? '',
                'note'   => $r['att_note'] ?? '',
            ], $rows),
        ]);
    }

    /** POST: upsert attendance for a class session from the calendar drawer. */
    public function saveAttendance(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $classId  = (int) ($this->request->getPost('class_id') ?? 0);
        $date     = substr((string) ($this->request->getPost('date') ?? ''), 0, 10);
        $rawJson  = (string) ($this->request->getPost('statuses') ?? '');

        if (!$classId || !$date || $rawJson === '') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Missing data.']);
        }
        $statusData = json_decode($rawJson, true);
        if (!is_array($statusData)) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Invalid attendance data.']);
        }

        $db    = \Config\Database::connect();
        $class = $db->table('nato_classes')->select('id, name, tenant_id')
            ->where('id', $classId)->get()->getRowArray();
        if (!$class || (int) $class['tenant_id'] !== $tenantId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);
        }

        // Enrolled student IDs — for tenant-isolation check (avoid forged POST)
        $enrolled = array_flip(array_column(
            $db->table('nato_enrollments')->select('student_id')
                ->where('class_id', $classId)->where('status', 'active')
                ->get()->getResultArray(), 'student_id'
        ));

        $allowed = ['present', 'absent', 'late', 'excused'];
        $saved   = 0;
        $marker  = \App\Models\NatoAttendanceModel::currentMarker();   // V5.8.500
        foreach ($statusData as $row) {
            $sid    = (int) ($row['student_id'] ?? 0);
            $status = in_array($row['status'] ?? '', $allowed, true) ? $row['status'] : null;
            $note   = trim((string) ($row['note'] ?? ''));
            if (!$sid || !$status || !isset($enrolled[$sid])) continue;
            $db->query(
                // marked_by / marked_at are assigned FIRST: MySQL applies the
                // assignments left to right, so the comparison still sees the old
                // status/note and the marker changes only when the record does.
                "INSERT INTO nato_attendance (student_id, class_id, attended_date, status, tenant_id, note, created_at, marked_by, marked_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, NOW())
                 ON DUPLICATE KEY UPDATE
                   marked_by = IF(status <> VALUES(status) OR NOT (note <=> VALUES(note)), VALUES(marked_by), marked_by),
                   marked_at = IF(status <> VALUES(status) OR NOT (note <=> VALUES(note)), VALUES(marked_at), marked_at),
                   status = VALUES(status), note = VALUES(note)",
                [$sid, $classId, $date, $status, $tenantId, $note, $marker]
            );
            $saved++;
        }

        \App\Models\AuditModel::record('attendance_save', [
            'entity_type' => 'class', 'entity_id' => $classId,
            'description' => 'Calendar: attendance for ' . $saved . ' student(s) on ' . $date,
        ]);
        return $this->response->setJSON([
            'ok'    => $saved > 0,
            'msg'   => 'Attendance saved for ' . $saved . ' student(s).',
            'saved' => $saved,
        ]);
    }

    /** GET: active products for the current tenant (calendar product picker). */
    public function tenantProducts(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $rows = \Config\Database::connect()->table('nato_products')
            ->select('id, name, kind, price, rental_fee')
            ->where('tenant_id', $tenantId)->where('status', 1)
            // E013 §3: archived products must not be offered for assignment.
            ->where('archived_at IS NULL', null, false)
            ->orderBy('name')->get()->getResultArray();
        return $this->response->setJSON([
            'ok'       => true,
            'products' => array_map(static fn ($p) => [
                'id'    => (int) $p['id'],
                'name'  => $p['name'],
                'kind'  => $p['kind'],
                'price' => $p['kind'] === 'rental' ? (float) $p['rental_fee'] : (float) $p['price'],
            ], $rows),
        ]);
    }

    /** POST: assign a product to one or all students in a class from the calendar drawer. */
    /**
     * Keep only the ids of students that belong to THIS tenant. A posted student id is never trusted: without this a
     * school could assign a product / event slot to another school's student — and Notifier would then message that
     * student — simply by posting their id.
     */
    private function tenantStudentIds(int $tenantId, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return [];
        $rows = \Config\Database::connect()->table('nato_students')->select('id')
            ->whereIn('id', $ids)->where('tenant_id', $tenantId)->get()->getResultArray();
        return array_map('intval', array_column($rows, 'id'));
    }

    public function assignProductFromCalendar(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId   = $affiliateId ?: $schoolId;
        $classId    = (int) ($this->request->getPost('class_id') ?? 0);
        $productId  = (int) ($this->request->getPost('product_id') ?? 0);
        $target     = $this->request->getPost('target') ?: 'selected';
        $studentIds = (array) ($this->request->getPost('student_ids') ?? []);
        $noteText   = trim((string) ($this->request->getPost('notes') ?? ''));

        if (!$classId || !$productId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Select a product.']);
        }
        $db = \Config\Database::connect();

        $product = $db->table('nato_products')
            ->select('id, name, kind, price, rental_fee, security_deposit')
            ->where('id', $productId)->where('tenant_id', $tenantId)->where('status', 1)
            ->get()->getRowArray();
        if (!$product) return $this->response->setJSON(['ok' => false, 'msg' => 'Product not found.']);

        $class = $db->table('nato_classes')->select('id, name, tenant_id')
            ->where('id', $classId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$class) return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);

        if ($target === 'all') {
            $sids = array_column(
                $db->table('nato_enrollments')->select('student_id')
                    ->where('class_id', $classId)->where('status', 'active')
                    ->get()->getResultArray(), 'student_id'
            );
        } else {
            $sids = array_values(array_filter(array_map('intval', $studentIds)));
        }
        $sids = $this->tenantStudentIds($tenantId, $sids);
        if (empty($sids)) return $this->response->setJSON(['ok' => false, 'msg' => 'No students selected.']);

        $kind     = ($product['kind'] === 'both') ? 'purchase' : $product['kind'];
        $notifier = new \App\Libraries\Notifier();
        $assigned = 0;

        foreach ($sids as $sid) {
            $exists = $db->table('nato_product_assignments')
                ->where('product_id', $productId)->where('student_id', $sid)
                ->whereIn('status', ['active', 'purchased'])->countAllResults();
            if ($exists) continue;

            $db->table('nato_product_assignments')->insert([
                'tenant_id'  => $tenantId, 'product_id' => $productId, 'student_id' => (int) $sid,
                'kind'       => $kind, 'quantity' => 1,
                'issue_date' => date('Y-m-d'),
                'status'     => $kind === 'rental' ? 'active' : 'purchased',
                'amount'     => $kind === 'rental' ? (float) $product['rental_fee'] : (float) $product['price'],
                'deposit'    => (float) ($product['security_deposit'] ?? 0),
                'notes'      => $noteText ?: null,
                'created_by' => $this->userId, 'created_at' => date('Y-m-d H:i:s'),
            ]);

            $notifier->notifyStudent($tenantId, (int) $sid, [
                'type' => 'system', 'icon' => 'ri-shopping-bag-3-line',
                'title' => 'School resource assigned: ' . $product['name'],
                'body'  => '"' . $product['name'] . '" has been assigned to you for class ' . $class['name'] . '.',
                'link'  => 'student/store',
            ]);
            $assigned++;
        }

        \App\Models\AuditModel::record('product_assign', [
            'entity_type' => 'class', 'entity_id' => $classId,
            'description' => 'Calendar: "' . $product['name'] . '" assigned to ' . $assigned . ' student(s)',
        ]);
        return $this->response->setJSON([
            'ok'      => $assigned > 0,
            'msg'     => $assigned > 0
                ? $assigned . ' product assignment(s) created.'
                : 'All selected students already have this product assigned.',
            'assigned' => $assigned,
        ]);
    }

    /** GET: upcoming events for the current tenant (calendar event picker). */
    public function tenantEvents(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $rows = \Config\Database::connect()->table('nato_events')
            ->select('id, name, event_date, type, venue')
            ->where('tenant_id', $tenantId)
            ->where('event_date >=', date('Y-m-d'))
            ->whereIn('status', ['planning', 'open'])
            ->orderBy('event_date', 'ASC')->limit(20)
            ->get()->getResultArray();
        return $this->response->setJSON([
            'ok'     => true,
            'events' => array_map(static fn ($e) => [
                'id'   => (int) $e['id'],
                'name' => $e['name'],
                'date' => $e['event_date'],
                'type' => $e['type'],
            ], $rows),
        ]);
    }

    /** POST: assign students in a class to an event from the calendar drawer. */
    public function assignEventFromCalendar(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId   = $affiliateId ?: $schoolId;
        $classId    = (int) ($this->request->getPost('class_id') ?? 0);
        $eventId    = (int) ($this->request->getPost('event_id') ?? 0);
        $target     = $this->request->getPost('target') ?: 'selected';
        $studentIds = (array) ($this->request->getPost('student_ids') ?? []);

        if (!$classId || !$eventId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Select an event.']);
        }
        $db = \Config\Database::connect();

        $event = $db->table('nato_events')->select('id, name, tenant_id, event_date, venue')
            ->where('id', $eventId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$event) return $this->response->setJSON(['ok' => false, 'msg' => 'Event not found.']);

        $class = $db->table('nato_classes')->select('id, name, tenant_id')
            ->where('id', $classId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$class) return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);

        if ($target === 'all') {
            $sids = array_column(
                $db->table('nato_enrollments')->select('student_id')
                    ->where('class_id', $classId)->where('status', 'active')
                    ->get()->getResultArray(), 'student_id'
            );
        } else {
            $sids = array_values(array_filter(array_map('intval', $studentIds)));
        }
        $sids = $this->tenantStudentIds($tenantId, $sids);
        if (empty($sids)) return $this->response->setJSON(['ok' => false, 'msg' => 'No students selected.']);

        $notifier = new \App\Libraries\Notifier();
        $assigned = 0; $assignedIds = [];
        foreach ($sids as $sid) {
            $exists = $db->table('nato_event_performers')
                ->where('event_id', $eventId)->where('student_id', $sid)->countAllResults();
            if ($exists) continue;

            $db->table('nato_event_performers')->insert([
                'event_id'   => $eventId, 'student_id' => (int) $sid,
                'status'     => 'confirmed', 'created_at' => date('Y-m-d H:i:s'),
            ]);
            $assignedIds[] = (int) $sid;
            $notifier->notifyStudent($tenantId, (int) $sid, [
                'type' => 'event', 'icon' => 'ri-star-smile-line',
                'title' => 'Assigned to: ' . $event['name'],
                'body'  => 'You have been assigned to participate in ' . $event['name'] . '.',
                'link'  => 'student/calendar',
            ]);
            $assigned++;
        }

        // V1.2.000 — 👍🎉 burst for each newly assigned student (+ linked parents); already-assigned never celebrate.
        if ($assignedIds) {
            (new \App\Services\CelebrationService())->eventLineup(
                $tenantId, (int) $eventId, (string) $event['name'], $event['event_date'] ?? null, $assignedIds, $event['venue'] ?? null
            );
        }

        \App\Models\AuditModel::record('event_assign', [
            'entity_type' => 'event', 'entity_id' => $eventId,
            'description' => 'Calendar: ' . $assigned . ' student(s) from "' . $class['name'] . '" assigned to "' . $event['name'] . '"',
        ]);
        return $this->response->setJSON([
            'ok'      => $assigned > 0,
            'msg'     => $assigned > 0
                ? $assigned . ' student(s) assigned to event.'
                : 'All selected students are already assigned to this event.',
            'assigned' => $assigned,
        ]);
    }

    /** GET: internal staff notes for a class session (not shown to students/parents). */
    public function sessionNotes(int $classId): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $date = substr((string) ($this->request->getGet('date') ?? date('Y-m-d')), 0, 10);
        $db   = \Config\Database::connect();

        $class = $db->table('nato_classes')->select('id, tenant_id')
            ->where('id', $classId)->get()->getRowArray();
        if (!$class || (int) $class['tenant_id'] !== $tenantId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);
        }

        $notes = $db->query(
            "SELECT n.id, n.note, n.session_date, n.created_at,
                    CONCAT(u.first_name,' ',u.last_name) AS author
             FROM nato_class_session_notes n
             LEFT JOIN nato_users u ON u.id = n.created_by
             WHERE n.class_id = ? AND n.session_date = ?
             ORDER BY n.created_at ASC",
            [$classId, $date]
        )->getResultArray();

        return $this->response->setJSON([
            'ok'    => true,
            'notes' => array_map(static fn ($n) => [
                'id'         => (int) $n['id'],
                'note'       => $n['note'],
                'author'     => $n['author'] ?: 'Staff',
                'created_at' => substr((string) $n['created_at'], 0, 16),
            ], $notes),
        ]);
    }

    /** POST: save an internal session note (staff-only, never exposed to students/parents). */
    public function saveNote(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $classId  = (int) ($this->request->getPost('class_id') ?? 0);
        $date     = substr((string) ($this->request->getPost('date') ?? ''), 0, 10);
        $note     = trim((string) ($this->request->getPost('note') ?? ''));

        if (!$classId || !$date || $note === '') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Note cannot be empty.']);
        }
        $db    = \Config\Database::connect();
        $class = $db->table('nato_classes')->select('id, tenant_id')
            ->where('id', $classId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$class) return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);

        $db->table('nato_class_session_notes')->insert([
            'tenant_id'    => $tenantId, 'class_id' => $classId,
            'session_date' => $date, 'note' => $note,
            'created_by'   => $this->userId, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        \App\Models\AuditModel::record('session_note_add', [
            'entity_type' => 'class', 'entity_id' => $classId,
            'description' => 'Internal note added for session ' . $date,
        ]);
        return $this->response->setJSON(['ok' => true, 'msg' => 'Note saved.']);
    }

    // ════════════════════════════════════════════════════════════════════
    // M006 — Advanced Session Management
    // Teacher change, room change, session timeline.
    // All endpoints are tenant-isolated and audit-logged.
    // ════════════════════════════════════════════════════════════════════

    /**
     * POST: Replace the teacher for a single class occurrence only.
     * Validates the new teacher belongs to the tenant, is active, and is
     * different from the currently assigned teacher for that occurrence.
     * Does NOT touch nato_classes.teacher_id.
     */
    public function classSessionChangeTeacher(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId  = $affiliateId ?: $schoolId;
        $classId   = (int) $this->request->getPost('classId');
        $origDate  = substr((string) $this->request->getPost('originalDate'), 0, 10);
        $teacherId = (int) $this->request->getPost('teacher_id');
        $reason    = trim((string) $this->request->getPost('reason'));

        $db = \Config\Database::connect();

        $class = $db->table('nato_classes c')
            ->select('c.id, c.name, c.tenant_id, c.teacher_id, c.start_time, c.end_time,
                      CONCAT(t.first_name," ",t.last_name) AS current_teacher_name')
            ->join('nato_users t', 't.id = c.teacher_id', 'left')
            ->where('c.id', $classId)->get()->getRowArray();
        if (!$class || (int) $class['tenant_id'] !== $tenantId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);
        }
        if (!$origDate) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Invalid session date.']);
        }

        // Validate replacement teacher
        $newTeacher = $db->table('nato_users')
            ->select('id, first_name, last_name, status')
            ->where('id', $teacherId)
            ->whereIn('role', ['teacher', 'asst_teacher'])
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$newTeacher) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Teacher not found or does not belong to this school.']);
        }
        if ($newTeacher['status'] !== 'active') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Cannot assign an inactive teacher.']);
        }

        // Check for teacher conflict: same teacher already has a class at the same time on this date
        $dow = (int) date('w', strtotime($origDate));
        $conflict = $db->query(
            "SELECT c.id, c.name FROM nato_classes c
             WHERE c.tenant_id = ? AND c.teacher_id = ? AND c.id != ? AND c.status = 'active'
               AND FIND_IN_SET(?, REPLACE(LOWER(c.schedule_day),' ',''))
               AND NOT (c.end_time <= ? OR c.start_time >= ?)
             LIMIT 1",
            [$tenantId, $teacherId, $classId,
             ['sun'=>'sun','mon'=>'mon','tue'=>'tue','wed'=>'wed','thu'=>'thu','fri'=>'fri','sat'=>'sat'][$this->dowAbbr($dow)],
             $class['start_time'], $class['end_time']]
        )->getRowArray();
        if ($conflict) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Teacher already has "' . $conflict['name'] . '" at that time.']);
        }

        (new \App\Models\ClassSessionOverrideModel())->upsertTeacherChange(
            $tenantId, $classId, $origDate, $teacherId,
            $reason ?: 'Teacher changed for this session', $this->userId
        );

        $teacherName = trim($newTeacher['first_name'] . ' ' . $newTeacher['last_name']);

        // Notify replacement teacher (in-app)
        (new \App\Libraries\Notifier())->notifyUser($tenantId, $teacherId, [
            'type'  => 'schedule',
            'icon'  => 'ri-user-star-line',
            'title' => 'You have been assigned to a class session',
            'body'  => 'You are teaching ' . $class['name'] . ' on ' . date('D j M', strtotime($origDate))
                       . ' ' . substr((string) $class['start_time'], 0, 5) . '–' . substr((string) $class['end_time'], 0, 5) . '.',
            'link'  => 'admin/calendar',
        ]);

        // Notify enrolled students + parent email BCC
        $this->notifyClassSession($class, 'teacher_change', $origDate, null, null, null, $teacherName);

        \App\Models\AuditModel::record('session_teacher_change', [
            'entity_type' => 'class', 'entity_id' => $classId,
            'description' => 'Teacher for session ' . $origDate . ' changed to ' . $teacherName
                             . ($reason ? ' — ' . $reason : ''),
        ]);

        return $this->response->setJSON([
            'ok'  => true,
            'msg' => 'Teacher changed to ' . $teacherName . ' for ' . date('D j M', strtotime($origDate)) . ' only. Recurring schedule unchanged.',
        ]);
    }

    /**
     * POST: Change the room/location for a single class occurrence only.
     * Validates the room belongs to the tenant, detects time conflicts.
     * Does NOT touch nato_classes.location_id.
     */
    public function classSessionChangeRoom(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $classId  = (int) $this->request->getPost('classId');
        $origDate = substr((string) $this->request->getPost('originalDate'), 0, 10);
        $roomId   = (int) $this->request->getPost('room_id');
        $reason   = trim((string) $this->request->getPost('reason'));

        $db = \Config\Database::connect();

        $class = $db->table('nato_classes c')
            ->select('c.id, c.name, c.tenant_id, c.location_id, c.start_time, c.end_time')
            ->where('c.id', $classId)->get()->getRowArray();
        if (!$class || (int) $class['tenant_id'] !== $tenantId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);
        }
        if (!$origDate) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Invalid session date.']);
        }
        if (!$roomId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Select a room.']);
        }

        // Validate room belongs to this tenant (or its parent school)
        $room = $db->table('nato_locations')
            ->select('id, name, tenant_id')
            ->where('id', $roomId)
            ->whereIn('tenant_id', array_filter([$tenantId, $schoolId]))
            ->get()->getRowArray();
        if (!$room) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Room not found or does not belong to this school.']);
        }

        // Detect booking conflict: any OTHER active class in the same room, same date+time
        $dow = (int) date('w', strtotime($origDate));
        $dowAbbr = $this->dowAbbr($dow);
        $conflictClass = $db->query(
            "SELECT c.id, c.name FROM nato_classes c
             WHERE c.location_id = ? AND c.id != ? AND c.status = 'active'
               AND FIND_IN_SET(?, REPLACE(LOWER(c.schedule_day),' ',''))
               AND NOT (c.end_time <= ? OR c.start_time >= ?)
             LIMIT 1",
            [$roomId, $classId, $dowAbbr, $class['start_time'], $class['end_time']]
        )->getRowArray();
        if ($conflictClass) {
            return $this->response->setJSON(['ok' => false, 'msg' => '"' . $room['name'] . '" is already booked by "' . $conflictClass['name'] . '" at that time.']);
        }

        // Also check override conflicts (rescheduled classes moved to this room on this exact date)
        $conflictOverride = $db->query(
            "SELECT o.id FROM nato_class_session_overrides o
             WHERE o.makeup_location_id = ? AND o.class_id != ? AND o.status = 'active'
               AND o.makeup_date = ?
               AND NOT (o.makeup_end <= ? OR o.makeup_start >= ?)
             LIMIT 1",
            [$roomId, $classId, $origDate, $class['start_time'], $class['end_time']]
        )->getRowArray();
        if ($conflictOverride) {
            return $this->response->setJSON(['ok' => false, 'msg' => '"' . $room['name'] . '" has a conflicting session on that date.']);
        }

        (new \App\Models\ClassSessionOverrideModel())->upsertRoomChange(
            $tenantId, $classId, $origDate, $roomId,
            $reason ?: 'Room changed for this session', $this->userId
        );

        // Notify enrolled students + parent email BCC
        $this->notifyClassSession($class, 'room_change', $origDate, null, null, null, $room['name']);

        \App\Models\AuditModel::record('session_room_change', [
            'entity_type' => 'class', 'entity_id' => $classId,
            'description' => 'Room for session ' . $origDate . ' changed to ' . $room['name']
                             . ($reason ? ' — ' . $reason : ''),
        ]);

        return $this->response->setJSON([
            'ok'  => true,
            'msg' => 'Room changed to ' . $room['name'] . ' for ' . date('D j M', strtotime($origDate)) . ' only. Recurring schedule unchanged.',
        ]);
    }

    /**
     * GET: Lazy-load the full timeline for a single class occurrence.
     * Returns chronological list of events: original schedule, overrides,
     * attendance, notes, product/event assignments, notifications, audit log.
     * Accessible from the calendar drawer and Class 360.
     */
    public function sessionTimeline(int $classId): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $date = substr((string) ($this->request->getGet('date') ?? ''), 0, 10);

        $db = \Config\Database::connect();

        $class = $db->table('nato_classes c')
            ->select('c.id, c.name, c.tenant_id, c.schedule_day, c.start_time, c.end_time,
                      c.location_id, l.name AS location_name,
                      c.teacher_id, CONCAT(t.first_name," ",t.last_name) AS teacher_name')
            ->join('nato_locations l', 'l.id = c.location_id', 'left')
            ->join('nato_users t',     't.id = c.teacher_id',  'left')
            ->where('c.id', $classId)->get()->getRowArray();
        if (!$class || (int) $class['tenant_id'] !== $tenantId) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Class not found.']);
        }

        $events = [];

        // 1. Original schedule (anchor event)
        $events[] = [
            'type'  => 'original',
            'icon'  => 'ri-calendar-line',
            'color' => '#000',
            'title' => 'Original Schedule',
            'body'  => $class['name'] . ' · ' . strtoupper($class['schedule_day'])
                       . ' · ' . substr((string) $class['start_time'], 0, 5)
                       . '–' . substr((string) $class['end_time'], 0, 5),
            'meta'  => 'Room: ' . ($class['location_name'] ?? '—')
                       . ' · Teacher: ' . ($class['teacher_name'] ?: '—'),
            'date'  => null,
        ];

        if ($date) {
            // 2. Session overrides for this occurrence
            $override = $db->table('nato_class_session_overrides o')
                ->select('o.*, l.name AS makeup_location_name,
                          CONCAT(u.first_name," ",u.last_name) AS override_teacher_name,
                          lr.name AS override_room_name,
                          CONCAT(cb.first_name," ",cb.last_name) AS created_by_name')
                ->join('nato_locations l',  'l.id = o.makeup_location_id',  'left')
                ->join('nato_users u',      'u.id = o.override_teacher_id', 'left')
                ->join('nato_locations lr', 'lr.id = o.override_room_id',   'left')
                ->join('nato_users cb',     'cb.id = o.created_by',         'left')
                ->where('o.class_id', $classId)
                ->where('o.original_date', $date)
                ->where('o.status', 'active')
                ->orderBy('o.id', 'ASC')
                ->get()->getResultArray();

            foreach ($override as $ov) {
                $actionLabel = match ($ov['action']) {
                    'rescheduled'    => 'Session Rescheduled',
                    'cancelled'      => 'Session Cancelled',
                    'missed'         => 'Session Missed',
                    'teacher_change' => 'Teacher Changed',
                    'room_change'    => 'Room Changed',
                    default          => ucfirst($ov['action']),
                };
                $actionColor = match ($ov['action']) {
                    'rescheduled'    => '#f59e0b',
                    'cancelled'      => '#ef4444',
                    'missed'         => '#dc2626',
                    'teacher_change' => '#0ea5e9',
                    'room_change'    => '#0ea5e9',
                    default          => '#000',
                };
                $body = '';
                if (in_array($ov['action'], ['rescheduled']) && $ov['makeup_date']) {
                    $body = 'Moved to ' . date('D j M', strtotime($ov['makeup_date']))
                          . ' ' . date('g:i A', strtotime((string) $ov['makeup_start']))
                          . ' – ' . date('g:i A', strtotime((string) $ov['makeup_end']));
                    if ($ov['makeup_location_name']) $body .= ' · ' . $ov['makeup_location_name'];
                } elseif ($ov['action'] === 'teacher_change' && $ov['override_teacher_name']) {
                    $body = 'New teacher: ' . $ov['override_teacher_name'];
                } elseif ($ov['action'] === 'room_change' && $ov['override_room_name']) {
                    $body = 'New room: ' . $ov['override_room_name'];
                } elseif (in_array($ov['action'], ['cancelled', 'missed'])) {
                    $body = 'Reason: ' . ($ov['reason'] ?: '—');
                }
                $events[] = [
                    'type'  => 'override',
                    'icon'  => match ($ov['action']) {
                        'rescheduled' => 'ri-calendar-2-line',
                        'cancelled', 'missed' => 'ri-forbid-line',
                        'teacher_change' => 'ri-user-star-line',
                        'room_change'    => 'ri-map-pin-line',
                        default => 'ri-edit-line',
                    },
                    'color' => $actionColor,
                    'title' => $actionLabel,
                    'body'  => $body,
                    'meta'  => ($ov['reason'] && $ov['action'] !== 'cancelled' && $ov['action'] !== 'missed' ? 'Reason: ' . $ov['reason'] . ' · ' : '')
                               . 'By: ' . ($ov['created_by_name'] ?: 'Staff'),
                    'date'  => $ov['created_at'],
                ];
                // Supplemental: teacher/room overrides co-existing with other actions
                if ($ov['action'] !== 'teacher_change' && !empty($ov['override_teacher_name'])) {
                    $events[] = [
                        'type'  => 'override',
                        'icon'  => 'ri-user-star-line',
                        'color' => '#0ea5e9',
                        'title' => 'Teacher Changed',
                        'body'  => 'New teacher: ' . $ov['override_teacher_name'],
                        'meta'  => 'By: ' . ($ov['created_by_name'] ?: 'Staff'),
                        'date'  => $ov['updated_at'] ?: $ov['created_at'],
                    ];
                }
                if ($ov['action'] !== 'room_change' && !empty($ov['override_room_name'])) {
                    $events[] = [
                        'type'  => 'override',
                        'icon'  => 'ri-map-pin-line',
                        'color' => '#0ea5e9',
                        'title' => 'Room Changed',
                        'body'  => 'New room: ' . $ov['override_room_name'],
                        'meta'  => 'By: ' . ($ov['created_by_name'] ?: 'Staff'),
                        'date'  => $ov['updated_at'] ?: $ov['created_at'],
                    ];
                }
            }

            // 3. Attendance for this session date
            $attRows = $db->query(
                "SELECT s.id, CONCAT(s.first_name,' ',s.last_name) AS name,
                        a.status, a.note, a.created_at
                 FROM nato_attendance a
                 JOIN nato_students s ON s.id = a.student_id
                 WHERE a.class_id = ? AND a.attended_date = ? AND a.tenant_id = ?
                 ORDER BY s.first_name, s.last_name",
                [$classId, $date, $tenantId]
            )->getResultArray();
            if ($attRows) {
                // attended / counted — MetricRules (late = attended, excused not counted)
                $present = count(array_filter($attRows, fn ($r) => in_array($r['status'], \App\Services\MetricRules::ATTENDED_STATUSES, true)));
                $total   = count(array_filter($attRows, fn ($r) => ! in_array($r['status'], \App\Services\MetricRules::EXCLUDED_FROM_RATE, true)));
                $events[] = [
                    'type'  => 'attendance',
                    'icon'  => 'ri-calendar-check-line',
                    'color' => '#10b981',
                    'title' => 'Attendance Recorded',
                    'body'  => $present . '/' . $total . ' attended',
                    'meta'  => implode(', ', array_map(fn ($r) => $r['name'] . ' (' . $r['status'] . ')', $attRows)),
                    'date'  => $attRows[0]['created_at'] ?? null,
                ];
            }

            // 4. Session notes
            $notes = $db->query(
                "SELECT n.note, n.created_at, CONCAT(u.first_name,' ',u.last_name) AS author
                 FROM nato_class_session_notes n
                 LEFT JOIN nato_users u ON u.id = n.created_by
                 WHERE n.class_id = ? AND n.session_date = ?
                 ORDER BY n.created_at ASC",
                [$classId, $date]
            )->getResultArray();
            foreach ($notes as $note) {
                $events[] = [
                    'type'  => 'note',
                    'icon'  => 'ri-sticky-note-2-line',
                    'color' => '#f59e0b',
                    'title' => 'Internal Note',
                    'body'  => $note['note'],
                    'meta'  => 'By: ' . ($note['author'] ?: 'Staff'),
                    'date'  => $note['created_at'],
                ];
            }

            // 5. Product assignments issued on/near this session date (±1 day)
            $products = $db->query(
                "SELECT pa.issue_date, p.name AS product_name, pa.kind, pa.status,
                        CONCAT(s.first_name,' ',s.last_name) AS student_name
                 FROM nato_product_assignments pa
                 JOIN nato_products p   ON p.id = pa.product_id
                 JOIN nato_students s   ON s.id = pa.student_id
                 JOIN nato_enrollments e ON e.student_id = pa.student_id AND e.class_id = ? AND e.status = 'active'
                 WHERE pa.issue_date BETWEEN DATE_SUB(?, INTERVAL 1 DAY) AND DATE_ADD(?, INTERVAL 1 DAY)
                   AND pa.tenant_id = ?
                 ORDER BY pa.issue_date ASC LIMIT 10",
                [$classId, $date, $date, $tenantId]
            )->getResultArray();
            foreach ($products as $p) {
                $events[] = [
                    'type'  => 'product',
                    'icon'  => 'ri-shopping-bag-3-line',
                    'color' => '#3b82f6',
                    'title' => 'School Resource Assigned',
                    'body'  => $p['product_name'] . ' (' . $p['kind'] . ') → ' . $p['student_name'],
                    'meta'  => 'Status: ' . $p['status'],
                    'date'  => $p['issue_date'],
                ];
            }

            // 6. Event assignments for students enrolled in this class (around this date)
            $evAssign = $db->query(
                "SELECT ev.name AS event_name, ev.event_date, ep.created_at,
                        CONCAT(s.first_name,' ',s.last_name) AS student_name
                 FROM nato_event_performers ep
                 JOIN nato_events ev    ON ev.id = ep.event_id AND ev.tenant_id = ?
                 JOIN nato_students s   ON s.id = ep.student_id
                 JOIN nato_enrollments e ON e.student_id = ep.student_id AND e.class_id = ? AND e.status = 'active'
                 WHERE ep.created_at BETWEEN DATE_SUB(?, INTERVAL 1 DAY) AND DATE_ADD(?, INTERVAL 1 DAY)
                 ORDER BY ep.created_at ASC LIMIT 6",
                [$tenantId, $classId, $date, $date]
            )->getResultArray();
            foreach ($evAssign as $ea) {
                $events[] = [
                    'type'  => 'event',
                    'icon'  => 'ri-mic-2-line',
                    'color' => '#0ea5e9',
                    'title' => 'Event Assignment',
                    'body'  => $ea['student_name'] . ' → ' . $ea['event_name'],
                    'meta'  => 'Event date: ' . date('M j', strtotime($ea['event_date'])),
                    'date'  => $ea['created_at'],
                ];
            }

            // 7. Notifications sent for this class around this session date
            $notifs = $db->query(
                "SELECT n.title, n.body, n.created_at, n.type
                 FROM nato_notifications n
                 WHERE n.student_id IN (
                   SELECT e.student_id FROM nato_enrollments e WHERE e.class_id = ? AND e.status='active'
                 )
                 AND n.created_at BETWEEN DATE_SUB(?, INTERVAL 1 DAY) AND DATE_ADD(?, INTERVAL 1 DAY)
                 AND n.type = 'schedule'
                 GROUP BY n.title, n.body, DATE(n.created_at)
                 ORDER BY n.created_at DESC LIMIT 5",
                [$classId, $date, $date]
            )->getResultArray();
            foreach ($notifs as $nf) {
                $events[] = [
                    'type'  => 'notification',
                    'icon'  => 'ri-notification-3-line',
                    'color' => '#0ea5e9',
                    'title' => 'Notification Sent',
                    'body'  => $nf['title'],
                    'meta'  => $nf['body'] ?? '',
                    'date'  => $nf['created_at'],
                ];
            }

            // 8. Audit log entries for this class (around this date)
            $audit = $db->table('nato_audit_logs')
                ->select('action, description, created_at')
                ->where('entity_type', 'class')
                ->where('entity_id', $classId)
                ->where('created_at >=', $date . ' 00:00:00')
                ->where('created_at <=', $date . ' 23:59:59')
                ->orderBy('id', 'ASC')
                ->limit(6)
                ->get()->getResultArray();
            foreach ($audit as $a) {
                $events[] = [
                    'type'  => 'audit',
                    'icon'  => 'ri-shield-check-line',
                    'color' => '#000',
                    'title' => ucwords(str_replace('_', ' ', $a['action'])),
                    'body'  => $a['description'],
                    'meta'  => '',
                    'date'  => $a['created_at'],
                ];
            }

            // Sort by date ascending (null dates first as they are the original schedule)
            usort($events, static fn ($a, $b) => strcmp((string) ($a['date'] ?? '0'), (string) ($b['date'] ?? '0')));
        }

        return $this->response->setJSON(['ok' => true, 'timeline' => $events]);
    }

    /**
     * GET: Active teachers in the current tenant (for the teacher picker).
     * Returns only teachers/asst_teachers who are active.
     */
    public function tenantTeachers(): \CodeIgniter\HTTP\Response
    {
        [$schoolId, $affiliateId] = $this->scope();
        $tenantId = $affiliateId ?: $schoolId;
        $rows = \Config\Database::connect()->table('nato_users')
            ->select('id, first_name, last_name, email')
            ->where('tenant_id', $tenantId)
            ->whereIn('role', ['teacher', 'asst_teacher'])
            ->where('status', 'active')
            ->orderBy('first_name')->get()->getResultArray();
        return $this->response->setJSON([
            'ok'       => true,
            'teachers' => array_map(static fn ($t) => [
                'id'   => (int) $t['id'],
                'name' => trim($t['first_name'] . ' ' . $t['last_name']),
            ], $rows),
        ]);
    }

    /** Day-of-week index (0=Sun) → 3-letter abbreviation for FIND_IN_SET queries. */
    private function dowAbbr(int $dow): string
    {
        return ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'][$dow] ?? 'mon';
    }

    /** Notify every enrolled student (+ parent, bcc) of a single-session schedule change. */
    private function notifyClassSession(array $class, string $kind, ?string $origDate, ?string $newDate, ?string $start, ?string $end, ?string $extra = null): void
    {
        $studentIds = (new ClassManageModel())->activeStudentIds((int) $class['id']);
        if (!$studentIds) return;

        $contacts = \Config\Database::connect()->table('nato_students')
            ->select('id, parent_email')->whereIn('id', $studentIds)->get()->getResultArray();
        $parentByStudent = [];
        foreach ($contacts as $row) { $parentByStudent[(int) $row['id']] = $row['parent_email'] ?? null; }

        [$title, $body] = match ($kind) {
            'moved' => ['Class session moved', $class['name'] . ' on ' . date('D j M', strtotime((string) $origDate))
                . ' has been moved to ' . date('D j M', strtotime((string) $newDate))
                . ($start ? ' at ' . date('g:i A', strtotime($start)) . '–' . date('g:i A', strtotime((string) $end)) : '') . '.'],
            'makeup' => ['Makeup class scheduled', 'A makeup session for ' . $class['name'] . ' has been scheduled on '
                . date('D j M', strtotime((string) $newDate)) . ' at ' . date('g:i A', strtotime((string) $start)) . '–' . date('g:i A', strtotime((string) $end)) . '.'],
            'cancelled' => ['Class session cancelled', $class['name'] . ' on ' . date('D j M', strtotime((string) $origDate)) . ' has been cancelled.'],
            'teacher_change' => ['Teacher change for your class', $class['name'] . ' on ' . date('D j M', strtotime((string) $origDate))
                . ' will be taught by ' . ($extra ?: 'a different teacher') . '.'],
            'room_change' => ['Class room change', $class['name'] . ' on ' . date('D j M', strtotime((string) $origDate))
                . ' will be held in ' . ($extra ?: 'a different room') . '.'],
            default     => ['Class session missed', $class['name'] . ' on ' . date('D j M', strtotime((string) $origDate)) . ' was marked missed.'],
        };

        $notifier = new \App\Libraries\Notifier();
        foreach ($studentIds as $sid) {
            $notifier->notifyStudent((int) $class['tenant_id'], $sid, [
                'type' => 'schedule', 'icon' => 'ri-calendar-event-line', 'title' => $title, 'body' => $body, 'link' => 'student/calendar',
            ], null, array_filter([$parentByStudent[$sid] ?? null]));
        }
    }
}
