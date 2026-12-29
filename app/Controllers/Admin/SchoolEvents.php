<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\NatoEventModel;

/**
 * Phase 9 — Events Module
 *  Step 31: Event Management (events, calendar, teams, performers)
 *  Step 32: Rangapravesam toolkit (checklist, budget, team assignment)
 *
 * Routed at admin/school-events to avoid colliding with the legacy HR
 * Admin\Events controller still mapped to admin/events.
 */
class SchoolEvents extends BaseController
{
    private NatoEventModel $model;
    private string $role;
    private int    $tenantId;
    private int    $userId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');

        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'staff', 'super_admin'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model = new NatoEventModel();
    }

    // ── Index ─────────────────────────────────────────────────────────────

    public function index(): string
    {
        $filters = [
            'status' => $this->request->getGet('status') ?: null,
            'type'   => $this->request->getGet('type')   ?: null,
            'search' => $this->request->getGet('search') ?: null,
        ];
        return view('admin/school_events/index', [
            'title'   => 'Events',
            'role'    => $this->role,
            'events'  => $this->model->getEvents($this->tenantId, $filters),
            'stats'   => $this->model->getStats($this->tenantId),
            'types'   => NatoEventModel::TYPES,
            'filters' => $filters,
            // E013.4 §1 — Saved Views.
            'ptViewModule' => 'events',
            'ptViews'      => (new \App\Services\SavedViewService($this->tenantId, (int) session()->get('user_id')))
                                  ->forModule('events'),
            'ptFilters'    => array_filter($filters),
        ]);
    }

    // ── Calendar (month grid) ─────────────────────────────────────────────

    public function calendar(): string
    {
        $month = $this->request->getGet('m') ?: date('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');

        $start = $month . '-01';
        $end   = date('Y-m-t', strtotime($start));

        $items = $this->model->getCalendarItems($this->tenantId, $start, $end);
        $byDay = [];
        foreach ($items as $it) {
            $byDay[(int) date('j', strtotime($it['date']))][] = $it;
        }

        return view('admin/school_events/calendar', [
            'title'  => 'Event Calendar',
            'role'   => $this->role,
            'month'  => $month,
            'byDay'  => $byDay,
            'types'  => NatoEventModel::TYPES,
        ]);
    }

    // ── Create / Store ────────────────────────────────────────────────────

    public function create(): string
    {
        return view('admin/school_events/form', [
            'title'  => 'Create Event',
            'role'   => $this->role,
            'event'  => null,
            'types'  => NatoEventModel::TYPES,
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'name' => 'required|min_length[2]|max_length[255]',
            'type' => 'required|in_list[rangapravesham,recital,competition,workshop,other]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Expired subscriptions are read-only — no new events.
        if ((new \App\Libraries\PlanLimitService())->isExpired($this->tenantId)) {
            return redirect()->back()->withInput()->with('error', 'Your subscription has expired. Renew your plan to create new events.');
        }

        $id = $this->model->createEvent([
            'tenant_id'   => $this->tenantId,
            'name'        => trim($this->request->getPost('name')),
            'type'        => $this->request->getPost('type'),
            'description' => $this->request->getPost('description'),
            'venue'       => $this->request->getPost('venue'),
            'event_date'  => $this->request->getPost('event_date') ?: null,
            'start_time'  => $this->request->getPost('start_time') ?: null,
            'end_time'    => $this->request->getPost('end_time')   ?: null,
            'status'      => $this->request->getPost('status') ?: 'planning',
            'created_by'  => $this->userId,
        ]);
        // V1.2.000 — small burst for the creator (dedupe by event id).
        (new \App\Services\CelebrationService())->eventCreated($this->tenantId, (int) $id, trim((string) $this->request->getPost('name')), $this->userId);

        return redirect()->to(base_url('admin/school-events/view/' . $id))->with('success', 'Event created.');
    }

    // ── View (tabbed detail: overview/performers/team/checklist/budget) ───

    public function view(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $event = $this->model->getEvent($id, $this->tenantId);
        if (!$event) return redirect()->to(base_url('admin/school-events'))->with('error', 'Event not found.');

        $tab = $this->request->getGet('tab') ?: 'overview';

        // Students & Costumes list (Overview) and the event-scoped reminder dialog (Overview + Performers).
        $report = in_array($tab, ['overview', 'performers'], true)
            ? (new \App\Services\EventReportService($this->tenantId))->build($id) : null;

        return view('admin/school_events/view', [
            'eventReport' => $report,
            'remind'      => $report ? $this->eventRemindData($event, $report) : null,
            'title'      => $event['name'],
            'role'       => $this->role,
            'event'      => $event,
            'tab'        => $tab,
            // V2.7.000 — Budget tab: each line's responsibility + payment state.
            // Read-only, and only computed for the tab that shows it.
            'expense'    => $tab === 'budget'
                ? (new \App\Services\EventExpenseService())->budgetView($id, $this->tenantId) : null,
            'canExpense' => $this->canManageExpenses(),
            'performers' => $this->model->getPerformers($id),
            'team'       => $this->model->getTeam($id),
            'checklist'  => $this->model->getChecklist($id),
            'budget'     => $this->model->getBudget($id),
            'budgetTotals' => $this->model->getBudgetTotals($id),
            'students'   => $this->model->getStudentsForSelect($this->tenantId),
            // V2.5.000 — Costumes tab. Read-only lists; the write path is
            // assignCostume() above.
            'costumes'        => $this->model->costumesForEvent($id, $this->tenantId),
            'costumeProducts' => $this->model->costumeProducts($this->tenantId),
            'canCostume'      => $this->canManageCostumes(),
            'staff'      => $this->model->getStaffForSelect($this->tenantId),
            'types'      => NatoEventModel::TYPES,
            'statuses'   => NatoEventModel::STATUSES,
        ]);
    }

    /** partials/remind_dialog data for one event: who still owes for its costumes / event fees. */
    private function eventRemindData(array $event, array $report): array
    {
        $svc  = new \App\Services\PaymentReminderService();
        $rows = (new \App\Services\EventReportService($this->tenantId))->reminderRecipients($report);
        return [
            'students'    => $rows,
            'summary'     => $svc->summary($rows),
            'action'      => base_url('admin/school-events/remind-event/' . (int) $event['id']),
            'scopePrefix' => 'Event:',
            'scopeLabel'  => $event['name'],
            'note'        => 'Each reminder lists only this event’s unpaid costume / resource invoices and event-fee shares.',
            'emailReady'  => (new \App\Libraries\EmailService())->isConfigured(),
            'lastSent'    => $svc->lastSent($this->tenantId),
        ];
    }

    /**
     * POST admin/school-events/remind-event/{id} — payment reminder for THIS event's dues only
     * (unpaid costume/resource invoices + event-fee shares). The recipient set is re-read here,
     * never trusted from the form; delivery is the shared PaymentReminderService.
     */
    public function remindEvent(int $eventId): \CodeIgniter\HTTP\RedirectResponse
    {
        $event = $this->model->getEvent($eventId, $this->tenantId);
        if (!$event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $rep  = new \App\Services\EventReportService($this->tenantId);
        $rows = $rep->reminderRecipients($rep->build($eventId) ?? []);
        if (!$rows) {
            return redirect()->back()->with('error', 'Nobody owes anything for this event right now.');
        }
        $svc  = new \App\Services\PaymentReminderService();
        $rows = $svc->select($rows, \App\Services\PaymentReminderService::postedSelection($this->request));
        if (!$rows) {
            return redirect()->back()->with('error', 'No students were selected — tick at least one student and try again.');
        }
        $res = $svc->send($this->tenantId, $rows, 'the event "' . $event['name'] . '"');

        return redirect()->back()->with('success',
            'Payment reminders sent to ' . $res['sent'] . ' student' . ($res['sent'] === 1 ? '' : 's') . ' for ' . $event['name'] . ' — '
            . $res['emailed'] . ' parent email' . ($res['emailed'] === 1 ? '' : 's') . ' plus in-app notifications.');
    }

    // ── Edit / Update ─────────────────────────────────────────────────────

    public function edit(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $event = $this->model->getEvent($id, $this->tenantId);
        if (!$event) return redirect()->to(base_url('admin/school-events'));

        return view('admin/school_events/form', [
            'title'  => 'Edit Event',
            'role'   => $this->role,
            'event'  => $event,
            'types'  => NatoEventModel::TYPES,
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->model->getEvent($id, $this->tenantId)) {
            return redirect()->to(base_url('admin/school-events'));
        }
        $rules = [
            'name' => 'required|min_length[2]|max_length[255]',
            'type' => 'required|in_list[rangapravesham,recital,competition,workshop,other]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->updateEvent($id, $this->tenantId, [
            'name'        => trim($this->request->getPost('name')),
            'type'        => $this->request->getPost('type'),
            'description' => $this->request->getPost('description'),
            'venue'       => $this->request->getPost('venue'),
            'event_date'  => $this->request->getPost('event_date') ?: null,
            'start_time'  => $this->request->getPost('start_time') ?: null,
            'end_time'    => $this->request->getPost('end_time')   ?: null,
            'status'      => $this->request->getPost('status'),
        ]);
        return redirect()->to(base_url('admin/school-events/view/' . $id))->with('success', 'Event updated.');
    }

    public function setStatus(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $status = $this->request->getPost('status');
        if (in_array($status, NatoEventModel::STATUSES)) {
            $this->model->updateEvent($id, $this->tenantId, ['status' => $status]);
        }
        return redirect()->back()->with('success', 'Event status updated.');
    }

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        // V2.7.000 — deleting an event cascades to its budget lines, which would
        // orphan live student invoices from the expense they were raised for.
        $live = (new \App\Services\EventExpenseService())->eventLiveChargeCount($id, $this->tenantId);
        if ($live > 0) {
            return redirect()->to(base_url('admin/school-events/view/' . $id . '?tab=budget'))
                ->with('error', 'This event has ' . $live . ' student expense charge' . ($live === 1 ? '' : 's')
                    . ' and cannot be deleted. Cancel the unpaid invoices first, or set the event status to Cancelled/Completed instead.');
        }
        $this->model->deleteEvent($id, $this->tenantId);
        return redirect()->to(base_url('admin/school-events'))->with('success', 'Event deleted.');
    }

    // ── Guard: ensure event belongs to this tenant before sub-actions ─────

    private function ownEventOr404(int $eventId): void
    {
        if (!$this->model->getEvent($eventId, $this->tenantId)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    // ── Performers ────────────────────────────────────────────────────────

    /**
     * Add performer(s).
     *
     * V2.5.001 — accepts a LIST of students (student_ids[]) so several can be
     * added in one action. The two pre-existing shapes are untouched and still
     * work exactly as before:
     *   • student_id  → one student   (single-select / older form posts)
     *   • name        → one guest     (guest workflow, unchanged)
     * Performance / Order / Status are applied to every student created in the
     * batch, which is what the shared form already implies.
     *
     * Duplicates are skipped rather than rejected, so adding a mixed selection
     * still succeeds for the students who are not yet on the lineup. Existing
     * performer rows are never touched.
     */
    public function addPerformer(int $eventId): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $back = base_url('admin/school-events/view/' . $eventId . '?tab=performers');

        $performance = $this->request->getPost('performance');
        $orderNo     = (int) $this->request->getPost('order_no') ?: null;
        // New performers default to Confirmed (active). Pending stays available as an explicit choice.
        $status      = in_array($this->request->getPost('status'), ['confirmed', 'pending'], true)
                         ? $this->request->getPost('status') : 'confirmed';

        // Multi-select first; fall back to the original single student_id so an
        // older form post (or a bookmarked one) behaves precisely as it used to.
        $posted = (array) ($this->request->getPost('student_ids') ?? []);
        if (!$posted && $this->request->getPost('student_id')) {
            $posted = [$this->request->getPost('student_id')];
        }

        $name = trim($this->request->getPost('name') ?? '');

        if (!$posted && $name === '') {
            return redirect()->back()->with('error', 'Pick a student or enter a guest name.');
        }

        // Guest performer — unchanged single-row behaviour.
        if (!$posted) {
            $this->model->addPerformer([
                'event_id'    => $eventId,
                'student_id'  => null,
                'name'        => $name,
                'performance' => $performance,
                'order_no'    => $orderNo,
                'status'      => $status,
            ]);
            return redirect()->to($back)->with('success', 'Performer added.');
        }

        // Every id is re-resolved against this tenant before anything is written,
        // so a forged student_id from another school resolves to nothing.
        $valid    = $this->model->validStudentIds($posted, $this->tenantId);
        $rejected = count(array_unique(array_map('intval', array_filter($posted)))) - count($valid);

        $already  = $this->model->performerStudentIds($eventId);
        $dupes    = array_values(array_intersect($valid, $already));
        $toAdd    = array_values(array_diff($valid, $already));

        if (!$toAdd) {
            $msg = $dupes
                ? 'Already on the lineup — no new performers added.'
                : 'Those students are not available for this school.';
            return redirect()->to($back)->with('error', $msg);
        }

        foreach ($toAdd as $sid) {
            $this->model->addPerformer([
                'event_id'    => $eventId,
                'student_id'  => (int) $sid,
                'name'        => null,
                'performance' => $performance,
                'order_no'    => $orderNo,
                'status'      => $status,
            ]);
        }

        // V1.2.000 — each newly added student (+ linked parents) gets a "you're on the lineup" burst.
        // Only the rows actually written above ($toAdd) — duplicates and rejected ids never celebrate.
        $ev = $this->model->getEvent($eventId, $this->tenantId) ?: [];
        (new \App\Services\CelebrationService())->eventLineup(
            $this->tenantId, $eventId, (string) ($ev['name'] ?? 'the event'), $ev['event_date'] ?? null, $toAdd, $ev['venue'] ?? null
        );

        $count = count($toAdd);
        $msg   = $count . ' performer' . ($count === 1 ? '' : 's') . ' added.';
        if ($dupes)    { $msg .= ' ' . count($dupes) . ' already on the lineup.'; }
        if ($rejected) { $msg .= ' ' . $rejected . ' skipped (not available for this school).'; }

        return redirect()->to($back)->with('success', $msg);
    }

    // ── Costumes (V2.5.000) ───────────────────────────────────────────────
    //
    // Costumes for an event reuse nato_product_assignments and
    // ProductIssueService::issue() — the SAME call Admin\Classes::assignProduct
    // makes — so the purchase-vs-rental rule, the invoice, the deposit and the
    // student notification all keep happening in exactly one place. Nothing is
    // Rangapravesham-specific: every event type reaches this identically.

    /**
     * Assign one product to one or more of THIS event's performers.
     *
     * Every id is re-resolved server-side before anything is written:
     *   event    → getEvent($id, $tenantId)          (tenant ownership)
     *   student  → isEventPerformer($eventId, $sid)  (must perform in THIS event)
     *   product  → getDetail($pid, $tenantId) + status (tenant-owned AND active)
     * A forged event_id, student_id or product_id therefore resolves to nothing.
     */
    public function assignCostume(int $eventId): \CodeIgniter\HTTP\RedirectResponse
    {
        $back = base_url('admin/school-events/view/' . $eventId . '?tab=costumes');
        if (!$this->canManageCostumes()) {
            return redirect()->to($back)->with('error', 'You do not have access to costume assignment.');
        }

        $event = $this->model->getEvent($eventId, $this->tenantId);
        if (!$event) {
            return redirect()->to(base_url('admin/school-events'))->with('error', 'Event not found.');
        }

        $product = (new \App\Models\ProductModel())
            ->getDetail((int) $this->request->getPost('product_id'), $this->tenantId);
        if (!$product || (int) $product['status'] !== 1 || !empty($product['archived_at'])) {
            return redirect()->to($back)->with('error', 'Pick an available product.');
        }

        // Audio / video are digital media: shared once per performer, never stock,
        // never rented, never returned. Refuse a media resource with no file — the
        // performers would be "given" something they cannot open.
        $rtype   = \App\Libraries\ResourceType::of($product);
        $isMedia = \App\Libraries\ResourceType::isMedia($rtype);
        if ($isMedia && !\App\Libraries\ResourceType::filePath($product['digital_file'] ?? null)) {
            return redirect()->to($back)->with('error',
                '"' . $product['name'] . '" has no ' . $rtype . ' file attached. Upload it on School Resources first.');
        }

        $requested = array_map('intval', (array) $this->request->getPost('student_ids'));
        $requested = array_values(array_unique(array_filter($requested)));
        if (!$requested) {
            return redirect()->to($back)->with('error', 'Select at least one performer.');
        }

        // Keep only students who actually perform in THIS event.
        $targets = array_values(array_filter(
            $requested,
            fn ($sid) => $this->model->isEventPerformer($eventId, (int) $sid)
        ));
        $rejected = count($requested) - count($targets);
        if (!$targets) {
            return redirect()->to($back)->with('error', 'Those students are not performers in this event.');
        }

        // Already holding this product for this event → skip rather than
        // stacking a duplicate assignment (and a duplicate invoice).
        $existing = array_column(
            \Config\Database::connect()->table('nato_product_assignments')
                ->select('student_id')
                ->where('event_id', $eventId)->where('tenant_id', $this->tenantId)
                ->where('product_id', (int) $product['id'])
                ->whereNotIn('status', ['returned'])
                ->get()->getResultArray(),
            'student_id'
        );
        $existing = array_map('intval', $existing);
        $dupes    = array_values(array_intersect($targets, $existing));
        $targets  = array_values(array_diff($targets, $existing));

        if (!$targets) {
            return redirect()->to($back)->with('error',
                '"' . $product['name'] . '" is already assigned to the selected performer(s) for this event.');
        }

        $issuer = new \App\Services\ProductIssueService();
        $kind   = $isMedia ? 'purchase' : $issuer->resolveKind($product, $this->request->getPost('issue_as'));
        $qty    = $isMedia ? 1 : max(1, (int) $this->request->getPost('quantity'));
        $return = $isMedia ? null : ($this->request->getPost('expected_return_date') ?: null);
        $label  = \App\Libraries\ResourceType::label($rtype);

        $count = 0;
        foreach ($targets as $sid) {
            $issuer->issue($this->tenantId, $product, (int) $sid, $kind, [
                'quantity'             => $qty,
                'expected_return_date' => $return,
                'notes'                => 'Event ' . strtolower($label) . ': ' . $event['name'],
                'created_by'           => $this->userId,
                'event_id'             => $eventId,
                'media'                => $isMedia,
            ]);
            $count++;
        }

        \App\Models\AuditModel::record('event_costume_assigned', [
            'entity_type' => 'event', 'entity_id' => $eventId,
            'description' => ($isMedia ? $label . ' (shared)' : ucfirst($kind)) . ' "' . $product['name'] . '" assigned to ' . $count
                . ' performer(s) for event "' . $event['name'] . '"',
        ]);

        $msg = ($isMedia ? $label : ucfirst($kind)) . ' "' . $product['name'] . '" ' . ($isMedia ? 'shared with ' : 'assigned to ') . $count
             . ' performer' . ($count === 1 ? '' : 's') . '.';
        if ($dupes)   { $msg .= ' ' . count($dupes) . ' already had it.'; }
        if ($rejected){ $msg .= ' ' . $rejected . ' skipped (not a performer in this event).'; }

        return redirect()->to($back)->with('success', $msg);
    }

    /**
     * Remove ONE costume assignment from this event.
     *
     * Deletes only the nato_product_assignments row, and only after proving it
     * belongs to this event AND this tenant. Any invoice raised for a purchase
     * is deliberately left alone — cancelling money is the Invoices module's
     * job, and this action must not silently destroy a financial record.
     */
    public function removeCostume(int $eventId, int $assignmentId): \CodeIgniter\HTTP\RedirectResponse
    {
        $back = base_url('admin/school-events/view/' . $eventId . '?tab=costumes');
        if (!$this->canManageCostumes()) {
            return redirect()->to($back)->with('error', 'You do not have access to costume assignment.');
        }

        $event = $this->model->getEvent($eventId, $this->tenantId);
        if (!$event) {
            return redirect()->to(base_url('admin/school-events'))->with('error', 'Event not found.');
        }

        $row = $this->model->eventCostume($assignmentId, $eventId, $this->tenantId);
        if (!$row) {
            return redirect()->to($back)->with('error', 'Assignment not found for this event.');
        }

        \Config\Database::connect()->table('nato_product_assignments')
            ->where('id', $assignmentId)->where('event_id', $eventId)->where('tenant_id', $this->tenantId)
            ->delete();

        \App\Models\AuditModel::record('event_costume_removed', [
            'entity_type' => 'event', 'entity_id' => $eventId,
            'description' => 'Costume assignment #' . $assignmentId . ' removed from event "' . $event['name'] . '"'
                . ($row['order_id'] ? ' (invoice #' . $row['order_id'] . ' left intact)' : ''),
        ]);

        return redirect()->to($back)->with('success', 'Costume assignment removed.'
            . ($row['order_id'] ? ' Its invoice was left intact — cancel it from Invoices if needed.' : ''));
    }

    /**
     * Costume actions are school-side only. The class-level constructor also
     * admits affiliate_admin and super_admin for the rest of the event module;
     * that gate is left exactly as it was, and this narrows only these two
     * actions without altering any existing behaviour.
     */
    private function canManageCostumes(): bool
    {
        return in_array($this->role, ['school_admin', 'staff'], true);
    }

    /** Payment reminders to this event's participants who still owe fees. */
    public function remindParticipants(int $eventId): \CodeIgniter\HTTP\RedirectResponse
    {
        $event = $this->model->getEvent($eventId, $this->tenantId);
        if (!$event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $db       = \Config\Database::connect();
        $notifier = new \App\Libraries\Notifier();
        $school   = session()->get('tenant_name') ?: 'your school';
        $sent = 0; $skipped = 0;

        foreach ($this->model->getPerformers($eventId) as $p) {
            $sid = (int) ($p['student_id'] ?? 0);
            if ($sid <= 0) { $skipped++; continue; }            // guest performer — no portal account
            $due = (float) ($db->query(
                "SELECT COALESCE(SUM(due_amount),0) d FROM nato_orders
                 WHERE student_id=? AND tenant_id=? AND status IN('pending','partial','overdue')",
                [$sid, $this->tenantId]
            )->getRow()->d ?? 0);
            if ($due <= 0) { $skipped++; continue; }
            $parent = $db->table('nato_students')->select('parent_email')->where('id', $sid)->get()->getRowArray()['parent_email'] ?? null;
            $notifier->notifyStudent($this->tenantId, $sid, [
                'type'  => 'reminder', 'icon' => 'ri-mail-send-line',
                'title' => 'Payment reminder — ' . $school,
                'body'  => 'You have $' . number_format($due, 2) . ' due. As a participant in "' . $event['name'] . '", please clear your balance before the event.',
                'link'  => 'student/fees',
            ], null, array_filter([$parent]));
            $sent++;
        }
        \App\Models\AuditModel::record('event_fee_reminder', ['entity_type' => 'event', 'entity_id' => $eventId,
            'description' => 'Reminded ' . $sent . ' participant(s)']);

        return redirect()->back()->with('success',
            $sent . ' reminder' . ($sent === 1 ? '' : 's') . ' sent to participants with dues.'
            . ($skipped ? ' ' . $skipped . ' skipped (no dues / guests).' : ''));
    }

    /**
     * V2.6 — edit a single performer's lineup details (performance/order/status).
     * The performer's identity (which student, or guest name) is deliberately
     * not editable here — that mirrors addPerformer's one-row-per-student model
     * and keeps "who is this row" unambiguous; remove + re-add covers that case.
     */
    public function updatePerformer(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $this->model->updatePerformer($id, $eventId, [
            'performance' => $this->request->getPost('performance'),
            'order_no'    => (int) $this->request->getPost('order_no') ?: null,
            'status'      => $this->request->getPost('status') ?: 'pending',
        ]);
        return redirect()->to(base_url('admin/school-events/view/'.$eventId.'?tab=performers'))->with('success', 'Performer updated.');
    }

    public function deletePerformer(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $this->model->deletePerformer($id, $eventId);
        return redirect()->to(base_url('admin/school-events/view/'.$eventId.'?tab=performers'))->with('success', 'Performer removed.');
    }

    // ── Team (assignment) ─────────────────────────────────────────────────

    public function addTeam(int $eventId): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $userId = (int) $this->request->getPost('user_id') ?: null;
        $name   = trim($this->request->getPost('name') ?? '');
        if (!$userId && $name === '') {
            return redirect()->back()->with('error', 'Pick a staff member or enter an external name.');
        }
        $this->model->addTeamMember([
            'event_id' => $eventId,
            'user_id'  => $userId,
            'name'     => $userId ? null : $name,
            'role'     => $this->request->getPost('role'),
            'phone'    => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code(),
        ]);
        return redirect()->to(base_url('admin/school-events/view/'.$eventId.'?tab=team'))->with('success', 'Team member added.');
    }

    public function updateTeam(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $userId = (int) $this->request->getPost('user_id') ?: null;
        $name   = trim($this->request->getPost('name') ?? '');
        if (!$userId && $name === '') {
            return redirect()->back()->with('error', 'Pick a staff member or enter an external name.');
        }
        $this->model->updateTeamMember($id, $eventId, [
            'user_id' => $userId,
            'name'    => $userId ? null : $name,
            'role'    => $this->request->getPost('role'),
            'phone'   => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code(),
        ]);
        return redirect()->to(base_url('admin/school-events/view/'.$eventId.'?tab=team'))->with('success', 'Team member updated.');
    }

    public function deleteTeam(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $this->model->deleteTeamMember($id, $eventId);
        return redirect()->to(base_url('admin/school-events/view/'.$eventId.'?tab=team'))->with('success', 'Team member removed.');
    }

    // ── Checklist ─────────────────────────────────────────────────────────

    public function addTask(int $eventId): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $task = trim($this->request->getPost('task') ?? '');
        if ($task === '') return redirect()->back()->with('error', 'Task description required.');
        $this->model->addTask([
            'event_id'    => $eventId,
            'task'        => $task,
            'assigned_to' => (int) $this->request->getPost('assigned_to') ?: null,
            'due_date'    => $this->request->getPost('due_date') ?: null,
            'is_done'     => 0,
        ]);
        return redirect()->to(base_url('admin/school-events/view/'.$eventId.'?tab=checklist'))->with('success', 'Task added.');
    }

    public function updateTask(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $task = trim($this->request->getPost('task') ?? '');
        if ($task === '') return redirect()->back()->with('error', 'Task description required.');
        $this->model->updateTask($id, $eventId, [
            'task'        => $task,
            'assigned_to' => (int) $this->request->getPost('assigned_to') ?: null,
            'due_date'    => $this->request->getPost('due_date') ?: null,
        ]);
        return redirect()->to(base_url('admin/school-events/view/'.$eventId.'?tab=checklist'))->with('success', 'Task updated.');
    }

    public function toggleTask(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $this->model->toggleTask($id, $eventId);
        return redirect()->to(base_url('admin/school-events/view/'.$eventId.'?tab=checklist'));
    }

    public function deleteTask(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $this->model->deleteTask($id, $eventId);
        return redirect()->to(base_url('admin/school-events/view/'.$eventId.'?tab=checklist'))->with('success', 'Task removed.');
    }

    // ── Budget ────────────────────────────────────────────────────────────

    public function addBudget(int $eventId): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $list    = base_url('admin/school-events/view/'.$eventId.'?tab=budget');
        // A failed add comes back with the Add form reopened and refilled.
        $addForm = $list . '&open=add';

        // V2.7.000 — who pays. Absent (an older form post, or a role that is not
        // offered the choice) means School Expense, i.e. exactly the old behaviour.
        $responsibility = $this->request->getPost('responsibility') === 'split' ? 'split' : 'school';
        if ($responsibility === 'split' && !$this->canManageExpenses()) {
            return redirect()->to($addForm)->withInput()->with('error', 'Only a School Admin can split an expense among performers.');
        }

        // V2.7.001 — one atomic call: the line and, for a split, every student
        // invoice are committed together or not at all; families are notified
        // after the commit. A replayed submit (same idem_key) creates nothing.
        $res = (new \App\Services\EventExpenseService())->createExpense($eventId, $this->tenantId, $this->userId, [
            'item'           => $this->request->getPost('item'),
            'category'       => $this->request->getPost('category'),
            'estimated'      => $this->request->getPost('estimated'),
            'actual'         => $this->request->getPost('actual'),
            'responsibility' => $responsibility,
            'notes'          => $this->request->getPost('notes'),
            'due_date'       => $this->postedDate('due_date'),
            'idem_key'       => $this->request->getPost('idem_key'),
        ]);

        return $res['ok']
            ? redirect()->to($list)->with('success', $res['msg'])
            : redirect()->to($addForm)->withInput()->with('error', $res['msg']);
    }

    public function updateBudget(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $back = base_url('admin/school-events/view/'.$eventId.'?tab=budget');
        $svc  = new \App\Services\EventExpenseService();

        $cur = $svc->getItem($eventId, $id, $this->tenantId);
        if (!$cur) {
            return redirect()->to($back)->with('error', 'Budget item not found.');
        }

        // Changing who pays is a School Admin decision; everything else about the
        // line stays editable by the roles that could always edit it.
        $posted = $this->request->getPost('responsibility');
        if (in_array($posted, \App\Services\EventExpenseService::RESPONSIBILITIES, true)
            && $posted !== $cur['responsibility'] && !$this->canManageExpenses()) {
            return redirect()->to($back)->with('error', 'Only a School Admin can change who pays an expense.');
        }

        // Never rewrites existing invoices. Switching a School Expense to Split
        // bills the performers in the same transaction (or the edit is refused).
        $res = $svc->updateExpense($eventId, $id, $this->tenantId, $this->userId, [
            'item'           => $this->request->getPost('item'),
            'category'       => $this->request->getPost('category'),
            'estimated'      => $this->request->getPost('estimated'),
            'actual'         => $this->request->getPost('actual'),
            'responsibility' => $posted,
            'notes'          => $this->request->getPost('notes'),
            'due_date'       => $this->postedDate('due_date'),
        ]);

        return redirect()->to($back)->with($res['ok'] ? 'success' : 'error', $res['msg']);
    }

    public function deleteBudget(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownEventOr404($eventId);
        $back = base_url('admin/school-events/view/'.$eventId.'?tab=budget');
        $svc  = new \App\Services\EventExpenseService();

        // V2.7.000 — a line with live student charges or recorded school payments
        // is a financial record; it must be unwound first, never silently dropped.
        $cur = $svc->getItem($eventId, $id, $this->tenantId);
        if ($cur && ($why = $svc->deleteBlock($cur))) {
            return redirect()->to($back)->with('error', $why);
        }

        $this->model->deleteBudgetItem($id, $eventId);
        if ($cur) {
            \App\Models\AuditModel::record('event_expense_deleted', [
                'entity_type' => 'event', 'entity_id' => $eventId,
                'description' => 'Budget item "' . $cur['item'] . '" removed (actual $' . number_format((float) $cur['actual'], 2) . ')',
            ]);
        }
        return redirect()->to($back)->with('success', 'Budget item removed.');
    }

    // ── Budget: expense responsibility + payments (V2.7.000) ──────────────
    //
    // All money decisions live in EventExpenseService. Student charges are
    // ordinary invoices (InvoiceModel::createInvoice) — nothing here writes to
    // nato_orders or nato_payments directly.

    /**
     * Charging students and recording vendor payments is School Admin work.
     * The class-level gate (which also admits staff/affiliate_admin for plain
     * budget lines) is left exactly as it was; this narrows only the new actions.
     */
    private function canManageExpenses(): bool
    {
        return in_array($this->role, ['school_admin', 'super_admin'], true);
    }

    /** Shared guard + redirect for the four money actions below. */
    private function expenseAction(int $eventId, int $budgetId, callable $run): \CodeIgniter\HTTP\RedirectResponse
    {
        $list = base_url('admin/school-events/view/' . $eventId . '?tab=budget');
        if (!$this->canManageExpenses()) {
            return redirect()->to($list)->with('error', 'Only a School Admin can manage expense charges and payments.');
        }
        $this->ownEventOr404($eventId);

        $res = $run(new \App\Services\EventExpenseService());

        // On failure, reopen this line's own panel so the message is in context.
        return $res['ok']
            ? redirect()->to($list)->with('success', $res['msg'])
            : redirect()->to($list . '&manage=' . $budgetId)->with('error', $res['msg']);
    }

    private function postedDate(string $field): ?string
    {
        $v = (string) $this->request->getPost($field);
        $d = \DateTime::createFromFormat('Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : null;
    }

    public function issueExpenseCharges(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->expenseAction($eventId, $id, fn ($svc) =>
            $svc->issueMissingCharges($eventId, $id, $this->tenantId, $this->userId, $this->postedDate('due_date')));
    }

    public function adjustExpenseCharges(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->expenseAction($eventId, $id, fn ($svc) =>
            $svc->adjustCharges($eventId, $id, $this->tenantId, $this->userId, $this->postedDate('due_date')));
    }

    public function recordExpensePayment(int $eventId, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->expenseAction($eventId, $id, fn ($svc) =>
            $svc->recordSchoolPayment($eventId, $id, $this->tenantId, $this->userId, [
                'amount'    => $this->request->getPost('amount'),
                'paid_on'   => $this->request->getPost('paid_on'),
                'method'    => $this->request->getPost('method'),
                'paid_to'   => $this->request->getPost('paid_to'),
                'reference' => $this->request->getPost('reference'),
                'notes'     => $this->request->getPost('notes'),
                'idem_key'  => $this->request->getPost('idem_key'),
            ]));
    }

    public function deleteExpensePayment(int $eventId, int $id, int $paymentId): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->expenseAction($eventId, $id, fn ($svc) =>
            $svc->deleteSchoolPayment($eventId, $id, $paymentId, $this->tenantId, $this->userId));
    }
}
