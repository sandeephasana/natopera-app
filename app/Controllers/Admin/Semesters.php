<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\SemesterModel;
use App\Models\LocationModel;
use App\Services\SemesterService;

class Semesters extends BaseController
{
    private SemesterModel $model;
    private SemesterService $svc;
    private int $tenantId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model    = new SemesterModel();
        $this->svc      = new SemesterService();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function index(): string
    {
        $locModel = new LocationModel();

        // Default view shows only current academic work (active + upcoming).
        // V5.9.621 — four tabs only: All (= active + upcoming, the default), Active,
        // Upcoming, Archived. Old links (?status=all, ?priority=1) fall back to All.
        // 'completed' stays reachable by link so finished semesters can be archived.
        $status = (string) ($this->request->getGet('status') ?: 'default');
        if (! in_array($status, ['default', 'active', 'upcoming', 'archived', 'completed'], true)) {
            $status = 'default';
        }
        $filters = [
            'status'      => $status,
            'year'        => $this->request->getGet('year') ?: '',
            'location_id' => (int) ($this->request->getGet('location_id') ?: 0),
            'priority'    => false,
            'search'      => $this->request->getGet('search') ?: '',
        ];

        $semesters = $this->svc->getForTenant($this->tenantId, $filters);

        // Distinct academic years for the year filter (from the full set).
        $allYears = array_values(array_unique(array_map(
            static fn ($s) => $s['academic_year'],
            $this->svc->getForTenant($this->tenantId, ['status' => 'all'])
        )));
        rsort($allYears);

        $priority = $this->svc->prioritySemester($this->tenantId);

        // V5.9.603 — heads-up for every running (not archived) semester that ends
        // within 15 days, whatever tab/filter is showing.
        $endingSoon = array_values(array_filter(
            $this->svc->getForTenant($this->tenantId, ['status' => 'active']),
            static fn ($s) => $s['days_remaining'] !== null && $s['days_remaining'] >= 0 && $s['days_remaining'] <= 15
        ));

        // Setup-review progress per displayed semester (V2.0.010, UI only). One
        // grouped query; only semesters with a setup_status render the badge/button.
        $setupMap = [];
        $semIds   = array_column($semesters, 'id');
        if ($semIds) {
            $rows = \Config\Database::connect()->query(
                'SELECT s.id, s.setup_status,
                        COUNT(c.id) total, COALESCE(SUM(c.setup_reviewed = 1), 0) reviewed
                 FROM nato_semesters s
                 LEFT JOIN nato_classes c ON c.semester_id = s.id
                 WHERE s.id IN (' . implode(',', array_fill(0, count($semIds), '?')) . ')
                 GROUP BY s.id, s.setup_status', $semIds
            )->getResultArray();
            foreach ($rows as $r) {
                $total = (int) $r['total']; $reviewed = (int) $r['reviewed'];
                $setupMap[(int) $r['id']] = [
                    'status'    => $r['setup_status'],
                    'reviewed'  => $reviewed,
                    'total'     => $total,
                    'remaining' => max(0, $total - $reviewed),
                    'complete'  => $r['setup_status'] === 'complete' || ($total > 0 && $reviewed >= $total),
                ];
            }
        }

        return view('admin/semesters/index', [
            'title'      => 'Semester Management',
            'semesters'  => $semesters,
            'setupMap'   => $setupMap,
            'filters'    => $filters,
            'locations'  => $locModel->getForTenant($this->tenantId),
            'years'      => $allYears,
            'priority'   => $priority,
            'health'     => $priority ? $this->svc->academicHealth($priority) : null,
            'switcher'   => $this->svc->switcherOptions($this->tenantId),
            'context'    => semester_context(),
            'counts'     => $this->statusCounts(),
            'endingSoon' => $endingSoon,
        ]);
    }

    /** Lifecycle counts for the filter-bar badges. */
    private function statusCounts(): array
    {
        $all = $this->svc->getForTenant($this->tenantId, ['status' => 'all']);
        $c   = ['all' => count($all), 'active' => 0, 'upcoming' => 0, 'completed' => 0, 'archived' => 0, 'priority' => 0];
        foreach ($all as $s) {
            $c[$s['lifecycle']] = ($c[$s['lifecycle']] ?? 0) + 1;
            if (! empty($s['is_priority'])) { $c['priority']++; }
        }
        $c['current'] = $c['active'] + $c['upcoming'];   // the All tab
        return $c;
    }

    /** Mark ONE semester as the Priority Semester for its location. */
    public function setPriority(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $sem = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$sem) return redirect()->back();

        $this->svc->setPriority($id, $this->tenantId);
        return redirect()->back()->with('success', "'{$sem['name']}' is now the Priority Semester.");
    }

    /** Duplicate a semester (classes, schedules, teachers, fees; students opt-in). */
    public function duplicate(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $sem = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$sem) return redirect()->back();

        $result = $this->model->cloneSemester($id, $this->tenantId, [
            'name'         => trim((string) $this->request->getPost('name')),
            'start_date'   => $this->request->getPost('start_date') ?: null,
            'end_date'     => $this->request->getPost('end_date') ?: null,
            'with_students'=> (bool) $this->request->getPost('with_students'),
        ]);

        if (!$result) {
            return redirect()->back()->with('error', 'Could not copy the semester.');
        }

        // UX (V2.0.010): mark the new semester "Setup Pending" and land the admin on
        // its setup page to review each cloned class. This changes NO business logic.
        $newSemId = (int) $result['semester_id'];
        $this->svc->beginSetup($this->tenantId, $newSemId);
        $this->notifyActingAdminSetup($newSemId, (int) $result['classes']);

        return redirect()->to(base_url('admin/semesters/setup/' . $newSemId))->with('success',
            "Semester copied — {$result['classes']} class(es)" .
            ($result['students'] ? " and {$result['students']} enrolment(s)" : '') .
            ' copied. Please review each class before using the semester.');
    }

    /**
     * Clone Review notification (V2.0.011): tell ONLY the acting administrator that
     * the new semester is awaiting class review. Deliberately NOT all staff/teachers
     * — the semester UI already surfaces the pending state to everyone else. Reuses
     * Notifier (in-app + email) with the existing type='class'.
     */
    private function notifyActingAdminSetup(int $semesterId, int $classCount): void
    {
        $actingUserId = (int) session()->get('user_id');
        if ($actingUserId <= 0) return;
        $sem  = $this->model->where('id', $semesterId)->first();
        $name = $sem['name'] ?? 'the cloned semester';
        (new \App\Libraries\Notifier())->notifyUser($this->tenantId, $actingUserId, [
            'type'  => 'class',
            'title' => 'Semester setup pending review',
            'body'  => '"' . $name . '" was cloned with ' . $classCount . ' class(es). Review and update each class before using the semester.',
            'link'  => 'admin/semesters/setup/' . $semesterId,
            'icon'  => 'ri-play-list-add-line',
        ]);
    }

    /**
     * Semester Details / Setup page (V2.0.010). Central place to resume the
     * clone-review workflow: shows the Setup Progress card + the classes still
     * needing review. Read-only status; never blocks navigation.
     */
    public function setup(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $sem = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$sem) return redirect()->to(base_url('admin/semesters'))->with('error', 'Semester not found.');

        $progress = $this->svc->setupProgress($this->tenantId, $id);
        $db = \Config\Database::connect();

        // Classes still requiring review (only meaningful while in setup).
        $remaining = $db->table('nato_classes')
            ->select('id, name, schedule_day, start_time, end_time, start_date, end_date, location_id, teacher_id')
            ->where('tenant_id', $this->tenantId)->where('semester_id', $id)
            ->where('setup_reviewed', 0)->where('archived_at IS NULL', null, false)
            ->orderBy('display_order', 'ASC')->orderBy('name', 'ASC')
            ->get()->getResultArray();

        // Setup Summary + "Notify Parents" dialog counts (read-only; no logic change).
        $classCount   = $db->table('nato_classes')->where('tenant_id', $this->tenantId)
            ->where('semester_id', $id)->where('archived_at IS NULL', null, false)->countAllResults();
        $studentCount = (int) ($db->query(
            "SELECT COUNT(DISTINCT e.student_id) n FROM nato_enrollments e
             JOIN nato_classes c ON c.id = e.class_id
             WHERE c.semester_id = ? AND e.tenant_id = ? AND e.status = 'active'",
            [$id, $this->tenantId]
        )->getRow()->n ?? 0);
        $teacherCount = (int) ($db->query(
            "SELECT COUNT(DISTINCT teacher_id) n FROM nato_classes
             WHERE tenant_id = ? AND semester_id = ? AND teacher_id > 0 AND archived_at IS NULL",
            [$this->tenantId, $id]
        )->getRow()->n ?? 0);
        $locationName = $sem['location_id']
            ? ($db->table('nato_locations')->select('name')->where('id', (int) $sem['location_id'])->get()->getRowArray()['name'] ?? null)
            : null;
        $lastClassUpd = $db->query(
            "SELECT MAX(updated_at) mu FROM nato_classes WHERE tenant_id = ? AND semester_id = ?",
            [$this->tenantId, $id]
        )->getRow()->mu ?? null;
        $lastUpdated = array_filter([$sem['updated_at'] ?? null, $lastClassUpd]);
        $lastUpdated = $lastUpdated ? max($lastUpdated) : null;

        return view('admin/semesters/setup', [
            'title'        => 'Semester Setup — ' . $sem['name'],
            'semester'     => $sem,
            'progress'     => $progress,
            'remaining'    => $remaining,
            // V5.9.613 — teaching team per class (lead + co-teachers + assistants) for the review list.
            'teams'        => $remaining ? (new \App\Services\ClassTeamService())->members($this->tenantId, $remaining) : [],
            // V5.9.618 — students per class, for the Delete confirmation.
            'classStudents' => array_column($db->query(
                "SELECT e.class_id, COUNT(*) n FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id
                  WHERE c.tenant_id = ? AND c.semester_id = ? GROUP BY e.class_id", [$this->tenantId, $id])->getResultArray(), 'n', 'class_id'),
            'classCount'   => $classCount,
            'studentCount' => $studentCount,
            'teacherCount' => $teacherCount,
            'locationName' => $locationName,
            'lastUpdated'  => $lastUpdated,
        ]);
    }

    /**
     * Notify Parents (V2.0.011). Admin-triggered from the completed setup page.
     * Sends each student enrolled in the reviewed semester ONE branded email +
     * in-app notice (via Notifier → student & parent) with their finalized class
     * details. Reuses Notifier/EmailTemplate only — no clone/enrollment/invoice/
     * operational data is touched. Gated to the Complete state.
     */
    public function notifyParents(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $sem = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$sem) return redirect()->to(base_url('admin/semesters'))->with('error', 'Semester not found.');

        if (($sem['setup_status'] ?? null) !== 'complete') {
            return redirect()->to(base_url('admin/semesters/setup/' . $id))
                ->with('error', 'Finish the setup review before notifying parents.');
        }

        // V2.0.014 safety net: setup completion already generates billing, but this
        // guarantees invoices exist (e.g. a class added/edited after completion)
        // before parents are told their class info is final. Idempotent — reuses
        // InvoiceModel::generateForEnrollment(), never touches an existing order.
        $this->svc->completeSetupBilling($this->tenantId, $id);

        $rows = \Config\Database::connect()->query(
            "SELECT e.student_id, s.first_name, s.last_name,
                    c.id class_id, c.name class_name, c.schedule_day, c.start_time, c.end_time,
                    c.start_date, c.class_fee, c.teacher_id,
                    sem.name semester_name, l.name location_name,
                    CONCAT(COALESCE(t.first_name,''),' ',COALESCE(t.last_name,'')) teacher_name,
                    o.payable_amount fee, o.due_date
             FROM nato_enrollments e
             JOIN nato_students s        ON s.id = e.student_id
             JOIN nato_classes c         ON c.id = e.class_id
             LEFT JOIN nato_semesters sem ON sem.id = c.semester_id
             LEFT JOIN nato_locations l   ON l.id = c.location_id
             LEFT JOIN nato_users t       ON t.id = c.teacher_id
             LEFT JOIN nato_orders o      ON o.enrollment_id = e.id AND o.invoice_type = 'class_fee' AND o.status <> 'cancelled'
             WHERE e.tenant_id = ? AND e.status = 'active' AND c.semester_id = ? AND c.archived_at IS NULL
             ORDER BY e.student_id",
            [$this->tenantId, $id]
        )->getResultArray();

        // Group by student → one email each listing all their classes in this semester.
        $byStudent = [];
        foreach ($rows as $r) { $byStudent[(int) $r['student_id']][] = $r; }

        $brand    = \App\Libraries\EmailTemplate::brandFor($this->tenantId);
        $notifier = new \App\Libraries\Notifier();
        $sent = 0;
        foreach ($byStudent as $sid => $classRows) {
            foreach ($classRows as &$cr) { if ($cr['fee'] === null) { $cr['fee'] = $cr['class_fee']; } }
            unset($cr);
            $name = trim(($classRows[0]['first_name'] ?? '') . ' ' . ($classRows[0]['last_name'] ?? '')) ?: 'Student';

            $html = \App\Libraries\EmailTemplate::build([
                'school'    => $brand,
                'title'     => 'Your classes for ' . $sem['name'],
                'greeting'  => 'Hi,',
                'intro'     => 'Here is the confirmed class information for <strong>' . esc($name)
                    . '</strong> in <strong>' . esc($sem['name']) . '</strong>:',
                'body'      => \App\Libraries\EmailTemplate::classSummaryBlock($classRows),
                'cta'       => ['label' => 'View Classes & Fees', 'url' => base_url('student/classes')],
                'note'      => 'Please sign in to the portal for the full schedule and fee details.',
                'preheader' => 'Class information for ' . $sem['name'],
            ]);

            $notifier->notifyStudent($this->tenantId, $sid, [
                'type'  => 'enrollment',
                'title' => 'Your classes for ' . $sem['name'],
                'body'  => 'Your class information for ' . $sem['name'] . ' is ready.',
                'link'  => 'student/classes',
                'icon'  => 'ri-graduation-cap-line',
            ], $html);
            $sent++;
        }

        \App\Models\AuditModel::record('semester_parents_notified', [
            'entity_type' => 'semester', 'entity_id' => $id,
            'description' => 'Notified ' . $sent . ' student/parent(s) of finalized class info for "' . $sem['name'] . '".',
        ]);

        return redirect()->to(base_url('admin/semesters/setup/' . $id))
            ->with('success', 'Notifications sent to ' . $sent . ' student/parent(s).');
    }

    /**
     * Restart the clone-review workflow (V2.0.010 · Option A). Only a semester whose
     * setup is currently COMPLETE can be restarted. Resets the review flags only —
     * no clone logic, no enrollment/invoice/attendance regeneration.
     */
    public function restartSetup(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $sem = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$sem) return redirect()->to(base_url('admin/semesters'))->with('error', 'Semester not found.');

        // Option A gate: restart is allowed ONLY from the Complete state.
        if (($sem['setup_status'] ?? null) !== 'complete') {
            return redirect()->to(base_url('admin/semesters/setup/' . $id))
                ->with('error', 'Setup can only be restarted once it is complete.');
        }

        $progress = $this->svc->restartSetup($this->tenantId, $id);

        \App\Models\AuditModel::record('semester_setup_restarted', [
            'entity_type' => 'semester',
            'entity_id'   => $id,
            'description' => 'Restarted clone-review setup for "' . $sem['name'] . '" — '
                . $progress['total'] . ' class(es) marked Needs Review (review flags only; no operational data changed).',
        ]);

        return redirect()->to(base_url('admin/semesters/setup/' . $id))->with('success',
            'Setup restarted — all ' . $progress['total'] . ' class(es) marked Needs Review. Progress reset to 0 / ' . $progress['total'] . '.');
    }

    /** Global Semester Switcher — persist the chosen academic context. */
    public function switchContext(): \CodeIgniter\HTTP\RedirectResponse
    {
        $ctx = (string) $this->request->getPost('context') ?: 'priority';
        // Accept only: priority | all | completed | numeric id.
        if (!in_array($ctx, ['priority', 'all', 'completed'], true) && !ctype_digit($ctx)) {
            $ctx = 'priority';
        }
        session()->set('sem_context', $ctx);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => true, 'context' => $ctx]);
        }
        return redirect()->back();
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = ['name' => 'required|min_length[2]|max_length[200]'];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($dateErr = self::dateOrderError($this->request->getPost('start_date'), $this->request->getPost('end_date'))) {
            return redirect()->back()->withInput()->with('error', $dateErr);
        }

        [$locId, $locErr] = $this->resolveLocation();
        if ($locErr !== null) {
            return redirect()->back()->withInput()->with('error', $locErr);
        }

        // Auto-set priority as next highest
        $count = $this->model->where('tenant_id', $this->tenantId)->countAllResults();

        $this->model->insert([
            'tenant_id'   => $this->tenantId,
            'location_id' => $locId,
            'name'        => trim($this->request->getPost('name')),
            'start_date'  => $this->request->getPost('start_date') ?: null,
            'end_date'    => $this->request->getPost('end_date')   ?: null,
            // New semesters default to active (lifecycle stage is still derived
            // from the dates by SemesterService; this only sets the stored gate).
            'status'      => 'active',
            'priority'    => $count + 1,
        ]);
        return redirect()->back()->with('success', 'Semester created.');
    }

    /**
     * V5.9.603 — the semester form's Location: an existing location of THIS school,
     * none, or "__new" + new_location_name to add one on the spot (same plan-limit
     * gate and defaults as Locations::store). Returns [location_id|null, error|null].
     */
    private function resolveLocation(): array
    {
        $raw = (string) $this->request->getPost('location_id');
        if ($raw === '__new') {
            $name = trim((string) $this->request->getPost('new_location_name'));
            if (mb_strlen($name) < 2) {
                return [null, 'Type a name for the new location (at least 2 characters).'];
            }
            $gate = (new \App\Libraries\PlanLimitService())->canCreate($this->tenantId, 'locations');
            if (! $gate['allowed']) {
                return [null, $gate['reason']];
            }
            $locModel = new LocationModel();
            $existing = $locModel->where('tenant_id', $this->tenantId)->where('name', $name)->first();
            if ($existing) {
                return [(int) $existing['id'], null];               // no duplicate location rows
            }
            $locModel->insert([
                'tenant_id' => $this->tenantId,
                'name'      => $name,
                'phone_country_code' => default_country_code($this->tenantId),
                'status'    => 1,
            ]);
            return [(int) $locModel->getInsertID(), null];
        }
        $id = (int) $raw;
        if ($id <= 0) {
            return [null, null];
        }
        $own = (new LocationModel())->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        return $own ? [$id, null] : [null, 'Choose one of your school\'s locations.'];
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $sem = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$sem) return redirect()->to(base_url('admin/semesters'));

        // V5.9.614 — same rules as create: a name, and an end date not before the start.
        if (mb_strlen(trim((string) $this->request->getPost('name'))) < 2) {
            return redirect()->back()->withInput()->with('error', 'Enter a semester name (at least 2 characters).');
        }
        if ($dateErr = self::dateOrderError($this->request->getPost('start_date'), $this->request->getPost('end_date'))) {
            return redirect()->back()->withInput()->with('error', $dateErr);
        }

        [$locId, $locErr] = $this->resolveLocation();
        if ($locErr !== null) {
            return redirect()->back()->withInput()->with('error', $locErr);
        }

        $this->model->update($id, [
            'location_id' => $locId,
            'name'        => trim($this->request->getPost('name')),
            'start_date'  => $this->request->getPost('start_date') ?: null,
            'end_date'    => $this->request->getPost('end_date')   ?: null,
        ]);
        return redirect()->back()->with('success', 'Semester updated.');
    }

    /** V5.9.614 — a semester (new, edited or copied) cannot end before it starts. Null = fine. */
    public static function dateOrderError($start, $end): ?string
    {
        $start = trim((string) $start); $end = trim((string) $end);
        if ($start === '' || $end === '') return null;
        $s = strtotime($start); $e = strtotime($end);
        if ($s === false || $e === false) return 'Enter valid start and end dates.';
        return $e < $s ? 'The end date cannot be before the start date.' : null;
    }

    public function setActive(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $sem = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$sem) return redirect()->back();

        // Overlapping semesters are allowed — activating one leaves others active.
        $this->model->setActive($id, $this->tenantId);
        return redirect()->back()->with('success', ($sem['status'] === 'archived' ? "'{$sem['name']}' restored from the archive." : "'{$sem['name']}' is now active."));
    }

    /**
     * V5.9.618 — Semester Setup Review: delete an unwanted copied class.
     *
     * Only while THIS semester is in setup review, and only a class that belongs to
     * it (so a class of the previous semester, of another semester or of another
     * school can never be removed here). The class's own enrollments go with it;
     * students, their other enrollments, invoices, payments, attendance and School
     * Resources are untouched (ClassModel::removeClass refuses if any invoice or
     * attendance exists). A deleted class no longer counts in the review total, and
     * if it was the last one waiting, setup completes and billing runs.
     */
    public function deleteSetupClass(int $id, int $classId): \CodeIgniter\HTTP\RedirectResponse
    {
        $back = redirect()->to(base_url('admin/semesters/setup/' . $id));
        $sem  = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$sem) return redirect()->to(base_url('admin/semesters'))->with('error', 'Semester not found.');
        if (($sem['setup_status'] ?? null) !== 'pending') {
            return $back->with('error', 'Classes can be deleted here only while the semester is in setup review.');
        }
        $class = \Config\Database::connect()->table('nato_classes')
            ->where('id', $classId)->where('tenant_id', $this->tenantId)->where('semester_id', $id)->get()->getRowArray();
        if (!$class) {
            return $back->with('error', 'That class is not part of this semester.');
        }

        $r = (new \App\Models\ClassModel())->removeClass($classId, $this->tenantId, true);
        if (!$r['ok']) {
            return $back->with('error', $r['msg']);
        }

        \App\Models\AuditModel::record('class_deleted', ['entity_type' => 'class', 'entity_id' => $classId,
            'description' => 'Deleted copied class "' . $class['name'] . '" during setup review of "' . $sem['name'] . '"'
                . ($r['students'] > 0 ? ' — ' . $r['students'] . ' student enrollment(s) in this class removed' : '') . '.']);

        $progress = $this->svc->finalizeSetupIfComplete($this->tenantId, $id);
        $msg = "'{$class['name']}' deleted"
            . ($r['students'] > 0 ? ' (' . $r['students'] . ' student' . ($r['students'] === 1 ? '' : 's') . ' removed from this class only)' : '') . '. ';
        if ((int) $progress['total'] === 0) {
            $msg .= 'No classes are left in this semester.';
        } elseif (($progress['status'] ?? null) === 'complete') {
            $billed = (int) ($progress['billing']['created'] ?? 0);
            $msg .= 'Semester setup complete — all ' . $progress['total'] . ' class(es) reviewed' . ($billed > 0 ? ' and ' . $billed . ' invoice(s) created.' : '.');
        } else {
            $msg .= $progress['reviewed'] . ' / ' . $progress['total'] . ' reviewed, ' . $progress['remaining'] . ' remaining.';
        }
        return $back->with('success', $msg);
    }

    public function archive(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $sem = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$sem) return redirect()->back();

        // V5.9.623 — its classes are archived with it (ClassService::deriveStatus reads
        // the semester's status); no class, enrollment, invoice or payment is written.
        $this->model->archive($id);
        if ((int) session()->get('dashboard_semester_id') === $id) {
            session()->remove('dashboard_semester_id');   // no longer in the semester dropdown
        }
        return redirect()->back()->with('success', "'{$sem['name']}' and its classes are archived. Find them under the Archived tab; Restore brings them back.");
    }

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $sem = $this->model->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$sem) return redirect()->back();

        if (!$this->model->canDelete($id)) {
            return redirect()->back()->with('error', 'Cannot delete — classes exist in this semester. Archive it instead.');
        }
        $this->model->delete($id);
        return redirect()->back()->with('success', 'Semester deleted.');
    }

    public function reorder(): \CodeIgniter\HTTP\RedirectResponse
    {
        $order = $this->request->getPost('order'); // array of IDs
        if (is_array($order)) {
            foreach ($order as $priority => $semId) {
                $this->model->where('id', $semId)->where('tenant_id', $this->tenantId)
                    ->set(['priority' => (int)$priority + 1])->update();
            }
        }
        return $this->response->setJSON(['success' => true]);
    }
}
