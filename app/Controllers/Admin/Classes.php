<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ClassModel;
use App\Models\ClassManageModel;
use App\Models\SemesterModel;
use App\Models\LocationModel;
use App\Models\ProductModel;
use App\Models\ProductAssignmentModel;
use App\Models\NatoEventModel;
use App\Models\AuditModel;
use App\Models\EnrollmentModel;
use App\Models\InvoiceModel;
use App\Libraries\Notifier;
use App\Services\ClassService;

class Classes extends BaseController
{
    private ClassModel    $classModel;
    private SemesterModel $semModel;
    private LocationModel $locModel;
    private ClassService  $svc;
    private int           $tenantId;
    private int           $userId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff', 'teacher', 'asst_teacher'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->classModel = new ClassModel();
        $this->semModel   = new SemesterModel();
        $this->locModel   = new LocationModel();
        $this->svc        = new ClassService();
        $this->tenantId   = (int) session()->get('tenant_id');
        $this->userId     = (int) session()->get('user_id');
    }

    public function index(): string
    {
        // Modernized (V2.0.002): default view = current operational work
        // (active + upcoming, derived from dates by ClassService). Same filter
        // vocabulary + business logic as before, presented on the Semester card
        // pattern. Tenant isolation is preserved (all scoped to $this->tenantId).
        $filters = [
            'status'      => self::listStatus($this->request->getGet('status')),
            'semester_id' => (int) ($this->request->getGet('semester_id') ?: 0),
            'teacher_id'  => (int) ($this->request->getGet('teacher_id') ?: 0),
            'location_id' => (int) ($this->request->getGet('location_id') ?: 0),
            'priority'    => false,   // V5.9.621 — Priority tab removed
            'search'      => $this->request->getGet('q') ?: '',
        ];

        // Clone-review mode shows EVERY unreviewed class regardless of derived
        // lifecycle (a cloned class may derive as completed until its dates are
        // updated). Only overrides the display scope — no business logic changes.
        if ($this->request->getGet('review') && $filters['semester_id']) {
            $filters['status'] = 'all';
        }

        $classes = $this->svc->getForTenant($this->tenantId, $filters);
        // V5.9.619 — tab badges use the same filters as the list (not tenant-wide).
        $counts  = $this->svc->statusCounts($this->tenantId, $filters);

        // Clone-review mode (V2.0.010, UI only): ?review=1&semester_id=X shows ONLY
        // the classes in that semester that still need review. Pure display filter —
        // no business logic changes; the underlying class list/rules are untouched.
        $review   = (bool) $this->request->getGet('review');
        $reviewSem = $filters['semester_id'];
        $setup     = null;
        if ($review && $reviewSem) {
            $setup = (new \App\Services\SemesterService())->setupProgress($this->tenantId, $reviewSem);
            $reviewedIds = array_column(
                \Config\Database::connect()->table('nato_classes')
                    ->select('id')->where('tenant_id', $this->tenantId)
                    ->where('semester_id', $reviewSem)->where('setup_reviewed', 1)
                    ->get()->getResultArray(),
                'id'
            );
            if ($reviewedIds) {
                $classes = array_values(array_filter(
                    $classes,
                    static fn ($c) => !in_array((int) $c['id'], array_map('intval', $reviewedIds), true)
                ));
            }
        }

        // KPI strip (V2.0.016): computed from the SAME filtered $classes array the
        // grid renders — not a separate tenant-wide query — so the 5 summary KPIs
        // always match whichever Status tab (+ teacher/semester/location/search) is
        // selected (e.g. Current→22, Completed→21, All→43). Reuses
        // ClassService::getForTenant()'s output; no new filtering logic.
        // ($counts stays tenant-wide — it only feeds the tab badge numbers, e.g.
        // "Completed (21)", which are intentionally NOT filter-scoped.)
        // V5.9.605 — whole teaching team per class (lead / teacher / assistant, from
        // nato_class_teachers via ClassTeamService), and per-semester counts for the
        // semester group headings. "Active" = ClassService active lifecycle, the same
        // rule as the dashboard's Classes KPI, so the numbers reconcile.
        $teams = (new \App\Services\ClassTeamService())->members($this->tenantId, $classes);
        foreach ($classes as &$c) {
            $c['team'] = $teams[(int) $c['id']] ?? [];
        }
        unset($c);
        $semGroups = [];
        foreach ($classes as $c) {
            $sid = (int) ($c['semester_id'] ?? 0);
            $semGroups[$sid] ??= ['total' => 0, 'active' => 0, 'upcoming' => 0];
            $semGroups[$sid]['total']++;
            if (isset($semGroups[$sid][$c['lifecycle']])) $semGroups[$sid][$c['lifecycle']]++;
        }

        $classIds  = array_column($classes, 'id');
        $activeNow = 0; $upcoming = 0; $totFee = 0.0; $totRevenue = 0.0;
        foreach ($classes as $c) {
            if ($c['lifecycle'] === 'active') $activeNow++;
            if ($c['lifecycle'] === 'upcoming') $upcoming++;
            $totFee     += (float) $c['class_fee'];
            $totRevenue += (float) ($c['revenue'] ?? 0);
        }
        $students = 0;
        if ($classIds) {
            $db  = \Config\Database::connect();
            $in  = implode(',', array_map('intval', $classIds));
            $students = (int) ($db->query(
                "SELECT COUNT(DISTINCT e.student_id) n FROM nato_enrollments e WHERE e.class_id IN ($in) AND e.status='active'"
            )->getRow()->n ?? 0);
        }
        $total = count($classes);
        $stats = [
            'total'    => $total,
            'active'   => $activeNow,
            'upcoming' => $upcoming,
            'semesters'=> count(array_filter(array_keys($semGroups))),
            // Active lifecycle within the page's filters, independent of the tab
            // being viewed. With no filter / a semester filter this is the
            // dashboard's Classes KPI; V5.9.619 — it now also respects teacher /
            // location / search, so it always equals the Active tab badge.
            'activeAll'=> (int) $counts['active'],
            'students' => $students,
            'enrollments' => array_sum(array_map(static fn ($c) => (int) ($c['enrolled'] ?? 0), $classes)),   // V5.9.619 — sum of the rows' Students column
            'avgFee'   => $total ? round($totFee / $total) : 0,
            'revenue'  => $totRevenue,
        ];

        return view('admin/classes/index', [
            'title'        => 'Classes',
            'classes'      => $classes,
            'semesters'    => $this->semModel->getForSelect($this->tenantId),
            'locations'    => $this->locModel->getActive($this->tenantId),
            'teachers'     => $this->classModel->getTeachers($this->tenantId),
            'filters'      => $filters,
            'counts'       => $counts,
            'stats'        => $stats,
            'semGroups'    => $semGroups,
            'review'       => $review,
            'reviewSem'    => $reviewSem,
            'setup'        => $setup,
        ]);
    }

    /** Mark ONE class as the Priority Class for its location (V2.0.002). */
    public function setPriority(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $class = $this->classModel->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$class) return redirect()->back();
        $this->svc->setPriority($id, $this->tenantId);
        return redirect()->back()->with('success', "'{$class['name']}' is now the Priority Class.");
    }

    /** Persist drag-&-drop display order (AJAX). Tenant-scoped. */
    public function reorder(): \CodeIgniter\HTTP\ResponseInterface
    {
        $order = $this->request->getPost('order');
        if (is_array($order)) {
            $this->svc->reorder($this->tenantId, array_map('intval', $order));
        }
        return $this->response->setJSON(['success' => true]);
    }

    public function create(): string
    {
        return view('admin/classes/form', [
            'title'     => 'Create Class',
            'class'     => null,
            'semesters' => $this->semesterChoices(null),
            'locations' => $this->locModel->getActive($this->tenantId),
            'teachers'  => $this->classModel->getTeachers($this->tenantId),
            // V5.4.001 — assignable staff WITH the role each record implies, so
            // the form can display a role without ever asking for one.
            'staffList' => (new \App\Services\ClassTeacherService())->assignable($this->tenantId),
            // V5.4.000 — multi-instructor roster; empty on a new class.
            'roster'    => [],
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'name'       => 'required|min_length[2]|max_length[255]',
            'class_fee'  => 'required|numeric',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $gate = (new \App\Libraries\PlanLimitService())->canCreate($this->tenantId, 'classes');
        if (!$gate['allowed']) {
            return redirect()->back()->withInput()->with('error', $gate['reason']);
        }

        // V5.9.100 — a new class may only be placed in one of this school's
        // ACTIVE semesters (or none); anything else is refused, never stored.
        if ($this->resolveSemesterId(null) === false) {
            return redirect()->back()->withInput()->with('error', 'Choose one of the active semesters (or No semester).');
        }

        $id = $this->classModel->insert($this->buildData());

        // V5.4.000 — save the instructor roster. sync() re-validates every id
        // against this tenant and writes the Class Lead back to
        // nato_classes.teacher_id, so all existing teacher queries and
        // permission checks keep working exactly as before.
        $this->syncRoster((int) $id);

        return redirect()->to(base_url('admin/classes/view/' . $id))
            ->with('success', 'Class created successfully.');
    }

    public function view(int $id): string
    {
        $class = $this->classModel->getDetail($id, $this->tenantId);
        if (!$class) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $mgr = new ClassManageModel();
        return view('admin/classes/view', [
            'title'     => $class['name'],
            'class'     => $class,
            'students'  => $mgr->studentsWithStats($id),
            // V1.2.006: mobile card list needs unenrolled students too, so the
            // enrol action has something to act on. Desktop table still uses
            // $students (enrolled only) and is unchanged.
            'roster'    => $mgr->rosterForClass($id, $this->tenantId),
            'overview'  => $mgr->overview($id, $this->tenantId),
            'products'  => (new ProductModel())->getActive($this->tenantId),
            'events'    => (new NatoEventModel())->getEvents($this->tenantId, ['upcoming' => true]),
            'semesters' => $this->semModel->getForSelect($this->tenantId),
            'materials' => $this->classMaterials($id),
            // V5.7.000 — dashboard: team, term, upcoming sessions, attendance
            // trend, fee totals and the class activity feed (read-only).
            'dash'      => (new \App\Services\ClassDashboardService())->build($class, $this->tenantId),
            'staffList' => (new \App\Services\ClassTeacherService())->assignable($this->tenantId),
            'canManageTeam' => $this->canManageTeam(),
            // V5.9.613 — semester still in copy review: banner + honest fee labels.
            'classSetup' => !empty($class['semester_id'])
                ? (new \App\Services\SemesterService())->setupProgress($this->tenantId, (int) $class['semester_id'])
                : null,
            // V5.7.000 — this wide dashboard opens with the second (context)
            // menu closed. Page-only: the user's saved preference is not changed.
            'collapsePanel' => true,
        ]);
    }

    /** V5.7.000 — instructors may view the class hub, but only office roles change the team. */
    private function canManageTeam(): bool
    {
        return in_array(session()->get('user_role'), ['school_admin', 'affiliate_admin', 'staff'], true);
    }

    /**
     * V5.7.000 — replace the class teaching team from the class dashboard (AJAX).
     *
     * Same rules as the class edit form: ClassTeacherService::sync() re-validates
     * every id against this school's active staff, derives each person's role
     * (Class Lead / Teacher / Assistant) from their staff record, keeps at most one
     * lead and mirrors the lead into nato_classes.teacher_id. Every team member
     * then sees the class in their teacher portal.
     */
    public function setTeachers(int $id): \CodeIgniter\HTTP\Response
    {
        if (! $this->canManageTeam()) {
            return $this->json(false, 'Only school admins and staff can change the teaching team.');
        }
        $class = $this->ownClass($id);
        if (! $class) {
            return $this->json(false, 'Class not found.');
        }

        $svc    = new \App\Services\ClassTeacherService();
        $before = array_column($svc->forClass($id, $this->tenantId), 'name', 'user_id');
        $ids    = (array) ($this->request->getPost('instructor_ids') ?? []);
        // Check BEFORE saving: sync() replaces the team, so a post containing only
        // foreign/inactive ids would otherwise wipe the current team.
        if ($ids && ! array_intersect_key($svc->assignableIds($this->tenantId), array_flip(array_map('intval', $ids)))) {
            return $this->json(false, 'None of the selected people can teach in this school. The team was not changed.');
        }
        $r      = $svc->sync($id, $this->tenantId, $svc->fromRequest($ids));
        if (! $r['ok']) {
            return $this->json(false, $r['msg'] ?? 'Could not save the teaching team.');
        }

        $team  = $svc->forClass($id, $this->tenantId);
        $after = array_column($team, 'name', 'user_id');
        $added   = array_values(array_diff_key($after, $before));
        $removed = array_values(array_diff_key($before, $after));
        $desc = [];
        if ($added)   { $desc[] = 'Added ' . implode(', ', $added); }
        if ($removed) { $desc[] = 'Removed ' . implode(', ', $removed); }
        if ($desc) {
            AuditModel::record('class_team_changed', ['entity_type' => 'class', 'entity_id' => $id,
                'description' => implode('. ', $desc) . '.']);
        }

        $n = count($team);
        return $this->json(true, $n === 0
            ? 'Teaching team cleared.'
            : 'Teaching team saved — ' . $n . ' ' . ($n === 1 ? 'person' : 'people') . ' can now see this class in the teacher portal.');
    }

    /** Class materials grouped for the management screen. */
    private function classMaterials(int $classId): array
    {
        $files = \Config\Database::connect()->table('nato_work_files')
            ->select('id, title, file_url, file_type, file_size, created_at')
            ->where('class_id', $classId)->where('status', 1)
            ->orderBy('created_at', 'DESC')->get()->getResultArray();
        $g = ['documents' => [], 'audio' => [], 'video' => [], 'assignments' => [], 'total' => count($files)];
        foreach ($files as $f) {
            $f['external'] = (bool) preg_match('#^https?://#i', (string) $f['file_url']);
            switch ($f['file_type']) {
                case 'audio':    $g['audio'][] = $f; break;
                case 'video':    $g['video'][] = $f; break;
                case 'document': $g['documents'][] = $f; break;
                default:         $g['assignments'][] = $f; break;
            }
        }
        return $g;
    }

    // ════════════════════ Bulk management actions (AJAX/JSON) ════════════════════

    /** Bulk-assign a product to all / selected students of the class. */
    public function assignProduct(int $id): \CodeIgniter\HTTP\Response
    {
        $class = $this->ownClass($id);
        if (!$class) return $this->json(false, 'Class not found.');

        $products  = new ProductModel();
        $mgr       = new ClassManageModel();

        $product = $products->getDetail((int) $this->request->getPost('product_id'), $this->tenantId);
        if (!$product || !$product['status']) return $this->json(false, 'Pick an available product.');

        // E013: the issue rule (rental deposit vs purchase invoice) now lives in
        // ProductIssueService so the bulk framework shares it instead of copying it.
        $issuer = new \App\Services\ProductIssueService();
        $kind   = $issuer->resolveKind($product, $this->request->getPost('issue_as'));

        $targets = $mgr->resolveTargets($id, (string) $this->request->getPost('target'), (array) $this->request->getPost('student_ids'));
        if (!$targets) return $this->json(false, 'No students selected.');

        $qty      = max(1, (int) $this->request->getPost('quantity'));
        $returnDt = $this->request->getPost('expected_return_date') ?: date('Y-m-d', strtotime('+30 days'));
        $count    = 0;

        foreach ($targets as $sid) {
            $issuer->issue($this->tenantId, $product, (int) $sid, $kind, [
                'quantity'             => $qty,
                'expected_return_date' => $returnDt,
                'notes'                => 'Assigned from class: ' . $class['name'],
                'created_by'           => $this->userId,
            ]);
            $count++;
        }

        AuditModel::record('class_bulk_product', ['entity_type' => 'class', 'entity_id' => $id,
            'description' => ucfirst($kind) . ' "' . $product['name'] . '" assigned to ' . $count . ' student(s)']);

        return $this->json(true, ucfirst($kind) . ' "' . $product['name'] . '" assigned to ' . $count . ' student' . ($count === 1 ? '' : 's') . ' — they have been notified.', ['count' => $count]);
    }

    /** Bulk-assign students of the class to an existing event. */
    public function assignEvent(int $id): \CodeIgniter\HTTP\Response
    {
        $class = $this->ownClass($id);
        if (!$class) return $this->json(false, 'Class not found.');

        $events = new NatoEventModel();
        $mgr    = new ClassManageModel();

        $event = $events->getEvent((int) $this->request->getPost('event_id'), $this->tenantId);
        if (!$event) return $this->json(false, 'Pick an event.');

        $targets = $mgr->resolveTargets($id, (string) $this->request->getPost('target'), (array) $this->request->getPost('student_ids'));
        if (!$targets) return $this->json(false, 'No students selected.');

        $db        = \Config\Database::connect();
        $contacts  = $mgr->studentContacts($targets);
        $notifier  = new Notifier();
        $added = 0; $skipped = 0; $addedIds = [];

        foreach ($targets as $sid) {
            $exists = $db->table('nato_event_performers')->where('event_id', $event['id'])->where('student_id', $sid)->countAllResults();
            if ($exists) { $skipped++; continue; }
            $events->addPerformer([
                'event_id' => (int) $event['id'], 'student_id' => $sid,
                'name' => $contacts[$sid]['name'] ?? '', 'status' => 'confirmed',
            ]);
            $addedIds[] = (int) $sid;
            $notifier->notifyStudent($this->tenantId, $sid, [
                'type' => 'event', 'icon' => 'ri-mic-2-line',
                'title' => 'You have been added to an event',
                'body'  => ucfirst($event['type']) . ': ' . $event['name'] . ' on ' . date('d M Y', strtotime($event['event_date']))
                         . ($event['venue'] ? ' at ' . $event['venue'] : '') . '.',
                'link'  => 'student/calendar',
            ]);
            $added++;
        }

        // V1.2.000 — 👍🎉 burst for each newly added student (+ linked parents); duplicates never celebrate.
        if ($addedIds) {
            (new \App\Services\CelebrationService())->eventLineup(
                $this->tenantId, (int) $event['id'], (string) $event['name'], $event['event_date'] ?? null, $addedIds, $event['venue'] ?? null
            );
        }

        AuditModel::record('class_bulk_event', ['entity_type' => 'event', 'entity_id' => (int) $event['id'],
            'description' => $added . ' student(s) from class "' . $class['name'] . '" added to "' . $event['name'] . '"']);

        $msg = $added . ' student' . ($added === 1 ? '' : 's') . ' added to "' . $event['name'] . '".'
             . ($skipped ? ' ' . $skipped . ' already assigned.' : '');
        return $this->json(true, $msg, ['count' => $added, 'skipped' => $skipped]);
    }

    /** Send a free-text notification to all / selected students. */
    public function notifyStudents(int $id): \CodeIgniter\HTTP\Response
    {
        $class = $this->ownClass($id);
        if (!$class) return $this->json(false, 'Class not found.');

        $message = trim((string) $this->request->getPost('message'));
        if ($message === '') return $this->json(false, 'Type a message to send.');
        $titleIn = trim((string) $this->request->getPost('subject')) ?: ('Message regarding ' . $class['name']);

        $mgr     = new ClassManageModel();
        $targets = $mgr->resolveTargets($id, (string) $this->request->getPost('target'), (array) $this->request->getPost('student_ids'));
        if (!$targets) return $this->json(false, 'No students selected.');

        $notifier = new Notifier();
        foreach ($targets as $sid) {
            $notifier->notifyStudent($this->tenantId, $sid, [
                'type' => 'system', 'icon' => 'ri-notification-3-line',
                'title' => $titleIn, 'body' => $message, 'link' => 'student/dashboard',
            ]);
        }
        AuditModel::record('class_notify', ['entity_type' => 'class', 'entity_id' => $id,
            'description' => 'Notified ' . count($targets) . ' student(s): ' . mb_strimwidth($message, 0, 80, '…')]);

        return $this->json(true, 'Notification sent to ' . count($targets) . ' student' . (count($targets) === 1 ? '' : 's') . '.', ['count' => count($targets)]);
    }

    /** Remind targeted students who still owe fees on this class. */
    public function remindFees(int $id): \CodeIgniter\HTTP\Response
    {
        $class = $this->ownClass($id);
        if (!$class) return $this->json(false, 'Class not found.');

        $mgr        = new ClassManageModel();
        $target     = (string) $this->request->getPost('target');
        $studentIds = (array) $this->request->getPost('student_ids');
        $targets    = $mgr->resolveTargets($id, $target, $studentIds);
        if (!$targets) return $this->json(false, 'No active students selected.');

        $db       = \Config\Database::connect();
        $notifier = new Notifier();
        $sent = 0; $skipped = 0;

        foreach ($targets as $sid) {
            $due = (float) ($db->query(
                "SELECT COALESCE(SUM(GREATEST(0, COALESCE(NULLIF(o.due_amount, 0), o.payable_amount - o.paid_amount))), 0) d
                 FROM nato_orders o
                 JOIN nato_enrollments e ON e.id = o.enrollment_id
                 WHERE e.class_id = ? AND o.student_id = ? AND o.status IN ('pending', 'partial', 'overdue')",
                [$id, $sid]
            )->getRow()->d ?? 0);

            if ($due <= 0) {
                // Check via enrollment relationship
                $due = (float) ($db->query(
                    "SELECT COALESCE(SUM(GREATEST(0, COALESCE(NULLIF(o.due_amount, 0), o.payable_amount - o.paid_amount))), 0) d
                     FROM nato_orders o
                     JOIN nato_enrollments e ON e.id = o.enrollment_id
                     WHERE e.class_id = ? AND o.student_id = ? AND o.status IN ('pending', 'partial', 'overdue')",
                    [$id, $sid]
                )->getRow()->d ?? 0);
            }

            if ($due <= 0) { $skipped++; continue; }

            $notifier->notifyStudent($this->tenantId, $sid, [
                'type'  => 'payment',
                'icon'  => 'ri-bill-line',
                'title' => 'Payment reminder — ' . $class['name'],
                'body'  => 'You have $' . number_format($due, 2) . ' due for ' . $class['name'] . '. Please pay at your earliest convenience.',
                'link'  => 'student/fees',
            ]);
            $sent++;
        }

        AuditModel::record('class_fee_reminder', [
            'entity_type' => 'class',
            'entity_id'   => $id,
            'description' => 'Fee reminder sent to ' . $sent . ' student(s)'
        ]);

        if ($sent === 0) {
            $msg = 'No fee reminders sent. ' . ($skipped > 0 ? ($skipped === 1 ? '1 student has' : $skipped . ' students have') . ' no pending dues.' : 'No eligible students found.');
            return $this->json(true, $msg, ['count' => 0, 'skipped' => $skipped]);
        }

        $msg = $sent . ' reminder' . ($sent === 1 ? '' : 's') . ' sent.' . ($skipped ? ' ' . $skipped . ' had no dues.' : '');
        return $this->json(true, $msg, ['count' => $sent, 'skipped' => $skipped]);
    }

    /**
     * Remove ONE student from THIS class (V2.0.015). Deletes the enrollment and
     * ONLY the financial records tied to it (this class's orders/payments/proof
     * files) — via EnrollmentModel::removeWithFinancials(), a brand-new method.
     * Does not touch the student record, other enrollments, attendance, products,
     * events, notifications, or the student's portal account. Transactional —
     * rolls back entirely on any failure.
     */
    public function removeStudent(int $id): \CodeIgniter\HTTP\Response
    {
        $class = $this->ownClass($id);
        if (!$class) return $this->json(false, 'Class not found.');

        $enrollmentId = (int) $this->request->getPost('enrollment_id');
        if (!$enrollmentId) return $this->json(false, 'Missing enrollment.');

        $result = (new EnrollmentModel())->removeWithFinancials($enrollmentId, $this->tenantId, $id);
        if (!$result['ok']) {
            return $this->json(false, $result['msg'] ?? 'Could not remove the student.');
        }

        // Best-effort cleanup of uploaded proof files (filesystem isn't
        // transactional; the DB rows are already safely committed at this point).
        foreach ($result['proof_paths'] as $path) {
            // proofs now live under writable/ (private/payment_proofs/…) or, for legacy rows, public/ — resolvePath()
            // knows both shapes and refuses anything else, so a hostile stored path can never delete another file
            $file = \App\Models\PaymentProofModel::resolvePath((string) $path);
            if ($file !== null) { @unlink($file['path']); }
        }

        AuditModel::record('class_student_removed', [
            'entity_type' => 'class', 'entity_id' => $id,
            'description' => 'Removed student #' . $result['student_id'] . ' from class — deleted '
                . $result['orders'] . ' order(s), ' . $result['payments'] . ' payment(s).',
        ]);

        return $this->json(true, 'Student removed from this class.');
    }

    /**
     * V2.3.000 — "Delete All Classes & Make Inactive" (second button on the same
     * confirmation popup as removeStudent() above). Withdraws the student from every
     * class in this tenant, cancels their unpaid invoices and deactivates them.
     * The student record itself is never deleted and settled money is preserved.
     * removeStudent() above is untouched and remains the "Only This Class" path.
     */
    public function removeStudentAll(int $id): \CodeIgniter\HTTP\Response
    {
        $class = $this->ownClass($id);
        if (!$class) return $this->json(false, 'Class not found.');

        $enrollmentId = (int) $this->request->getPost('enrollment_id');
        if (!$enrollmentId) return $this->json(false, 'Missing enrollment.');

        $result = (new EnrollmentModel())->removeFromAllClassesAndDeactivate($enrollmentId, $this->tenantId, $id);
        if (!$result['ok']) {
            return $this->json(false, $result['msg'] ?? 'Could not remove the student.');
        }

        AuditModel::record('student_withdrawn_all_classes', [
            'entity_type' => 'student', 'entity_id' => $result['student_id'],
            'description' => 'Removed ' . $result['student_name'] . ' from ' . $result['classes']
                . ' class(es), cancelled ' . $result['cancelled'] . ' unpaid invoice(s), kept '
                . $result['kept_paid'] . ' paid invoice(s), and set the student to inactive.',
        ]);

        return $this->json(true, 'Removed from ' . $result['classes'] . ' class(es) — '
            . $result['cancelled'] . ' unpaid invoice(s) cancelled, student set to inactive.');
    }

    /** Download the class roster (with stats) as CSV. */
    public function exportStudents(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $class = $this->ownClass($id);
        if (!$class) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $students = (new ClassManageModel())->studentsWithStats($id);
        $rows = [['Name', 'UID', 'Login ID', 'Parent Phone', 'Enrollment', 'Attendance %', 'Fee Due', 'Products', 'Events']];
        foreach ($students as $s) {
            $rows[] = [
                $s['student_name'], $s['uid'] ?? '', $s['student_login_id'] ?? '', $s['parent_phone'] ?? '',
                ucfirst($s['enrollment_status']),
                $s['att_pct'] === null ? 'n/a' : $s['att_pct'] . '%',
                number_format($s['fee_due'], 2),
                $s['product_count'], $s['event_count'],
            ];
        }
        $out = fopen('php://temp', 'r+');
        foreach ($rows as $r) fputcsv($out, $r);
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        $fname = 'class-' . $id . '-students-' . date('Ymd') . '.csv';
        return $this->response->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $fname . '"')
            ->setBody($csv);
    }

    // ── Class materials (documents / audio / video / practice notes) ─────────

    /** Upload a file OR attach an external link (e.g. a video lesson URL). */
    public function addMaterial(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $class = $this->ownClass($id);
        if (!$class) return redirect()->to(base_url('admin/classes'))->with('error', 'Class not found.');

        if ($oversize = $this->oversizeError()) {
            return redirect()->back()->with('error', $oversize);
        }

        $title = trim((string) $this->request->getPost('title'));
        $type  = (string) $this->request->getPost('file_type');
        $url   = trim((string) $this->request->getPost('file_url'));

        $up = $this->uploadWorkFile('file');
        if ($up) {
            $fileUrl = $up['path']; $size = $up['size']; $ext = $up['ext']; $title = $title ?: $up['name'];
        } elseif ($url !== '' && preg_match('#^https?://#i', $url)) {
            $fileUrl = $url; $size = 0; $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)); $title = $title ?: $url;
            if (preg_match('#youtu\.be|youtube\.com|vimeo\.com#i', $url)) $ext = 'video-link';
        } else {
            return redirect()->back()->with('error', 'Choose a file to upload or paste a valid link (http/https).');
        }

        $resolved = (in_array($type, ['document', 'audio', 'video', 'image', 'other'], true)) ? $type : $this->detectFileType($ext);

        \Config\Database::connect()->table('nato_work_files')->insert([
            'tenant_id'   => $this->tenantId, 'class_id' => $id, 'uploader_id' => $this->userId,
            'title'       => $title ?: 'Material', 'file_url' => $fileUrl, 'file_type' => $resolved,
            'file_size'   => $size, 'status' => 1, 'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Light notice to enrolled students that new material is available.
        $notifier = new Notifier();
        foreach ((new ClassManageModel())->activeStudentIds($id) as $sid) {
            $notifier->notifyStudent($this->tenantId, $sid, [
                'type' => 'class', 'icon' => 'ri-folder-3-line',
                'title' => 'New class material',
                'body'  => '"' . ($title ?: 'Material') . '" was added to ' . $class['name'] . '.',
                'link'  => 'student/classes/view/' . $id,
            ]);
        }
        AuditModel::record('class_material_added', ['entity_type' => 'class', 'entity_id' => $id,
            'description' => $resolved . ' "' . $title . '"']);

        return redirect()->to(base_url('admin/classes/view/' . $id))->with('success', 'Material added.');
    }

    public function deleteMaterial(int $id, int $fileId): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->ownClass($id)) return redirect()->to(base_url('admin/classes'));
        $db  = \Config\Database::connect();
        $row = $db->table('nato_work_files')->where('id', $fileId)->where('class_id', $id)->where('tenant_id', $this->tenantId)->get()->getRowArray();
        if ($row) {
            $db->table('nato_work_files')->where('id', $fileId)->delete();
            // V5.9.618 — a copied class shares the uploaded file with its source: remove the
            // file from disk only when no other class's material still points at it.
            $this->classModel->unlinkMaterialIfUnused((string) $row['file_url']);
        }
        return redirect()->to(base_url('admin/classes/view/' . $id))->with('success', 'Material removed.');
    }

    /** Hardened upload to public/uploads/workfiles (never 500s). */
    /**
     * Extensions accepted for class materials (V1.3.005 QA).
     *
     * Mirrors detectFileType()'s categories, minus SVG. uploads/.htaccess
     * blocks PHP execution but not markup: an .svg or .html served from our own
     * origin can carry script, so neither is accepted for upload. SVG remains
     * in detectFileType() because existing stored files still classify through
     * it — only new uploads are refused.
     */
    private const MATERIAL_ALLOW = [
        'pdf', 'doc', 'docx', 'txt', 'rtf', 'ppt', 'pptx', 'xls', 'xlsx', 'csv',
        'mp3', 'wav', 'm4a', 'aac', 'ogg', 'flac',
        'mp4', 'mov', 'avi', 'webm', 'mkv', 'm4v',
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp',
    ];

    private function uploadWorkFile(string $field): ?array
    {
        $file = $this->request->getFile($field);
        if (!$file || !$file->isValid() || $file->hasMoved()) return null;

        $given = strtolower((string) ($file->getClientExtension() ?: $file->getExtension()));
        if (!in_array($given, self::MATERIAL_ALLOW, true)) {
            log_message('warning', 'Rejected class material upload: ext=' . $given);
            return null;
        }

        try {
            $dir = FCPATH . 'uploads/workfiles/';
            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                log_message('error', 'Workfile upload dir not writable: ' . $dir);
                return null;
            }
            $orig   = $file->getClientName();
            $ext    = strtolower($file->getExtension() ?: ($file->getClientExtension() ?: 'dat'));
            $size   = (int) $file->getSize();
            $stored = 'wf_' . $this->tenantId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            $file->move($dir, $stored);
            return ['path' => 'uploads/workfiles/' . $stored, 'name' => $orig, 'size' => $size, 'ext' => $ext];
        } catch (\Throwable $e) {
            log_message('error', 'Workfile upload failed: ' . $e->getMessage());
            return null;
        }
    }

    private function detectFileType(string $ext): string
    {
        $ext = strtolower($ext);
        if (in_array($ext, ['pdf', 'doc', 'docx', 'txt', 'rtf', 'ppt', 'pptx', 'xls', 'xlsx', 'csv'], true)) return 'document';
        if (in_array($ext, ['mp3', 'wav', 'm4a', 'aac', 'ogg', 'flac'], true)) return 'audio';
        if (in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', 'm4v', 'video-link'], true)) return 'video';
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'], true)) return 'image';
        return 'other';
    }

    private function oversizeError(): ?string
    {
        if (strtoupper($this->request->getMethod()) !== 'POST') return null;
        $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($len > 0 && empty($_POST) && empty($_FILES)) {
            return 'The upload was too large for the server (post_max_size = ' . (ini_get('post_max_size') ?: '?') . '). Use a smaller file or raise the PHP limits.';
        }
        return null;
    }

    // ── helpers ───────────────────────────────────────────────────────────
    private function ownClass(int $id): ?array
    {
        return $this->classModel->where('id', $id)->where('tenant_id', $this->tenantId)->first();
    }

    private function json(bool $ok, string $msg, array $extra = []): \CodeIgniter\HTTP\Response
    {
        return $this->response->setJSON(array_merge(['ok' => $ok, 'msg' => $msg], $extra));
    }

    public function edit(int $id): string
    {
        $class = $this->classModel->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$class) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        return view('admin/classes/form', [
            'title'     => 'Edit — ' . $class['name'],
            'class'     => $class,
            'semesters' => $this->semesterChoices($class),
            'locations' => $this->locModel->getActive($this->tenantId),
            'teachers'  => $this->classModel->getTeachers($this->tenantId),
            // V5.4.001 — assignable staff with their derived roles.
            'staffList' => (new \App\Services\ClassTeacherService())->assignable($this->tenantId),
            // V5.4.000 — existing staff + roles, so Edit preserves them.
            // V5.9.613 — same team rule as the class page: a class with no team rows
            // (e.g. copied before teams were copied) shows its lead teacher_id, so the
            // form is never empty while the class still has a teacher.
            'roster'    => (new \App\Services\ClassDashboardService())->team($class, $this->tenantId),
            // Clone-review context (V2.0.010): when present, Save marks this class
            // reviewed and returns to the review list instead of the class page.
            'reviewSem' => (int) ($this->request->getGet('review_sem') ?: 0),
            // V5.9.610 — first edit of an untouched copy: plain Save only.
            'freshCopy' => $this->isUntouchedCopy($class),
        ]);
    }

    /**
     * V5.9.610 — true when this class was made by a copy and has not been saved
     * since. Read-only; uses only existing data:
     *   • copied on its own  → a 'class_cloned' audit row for this class id
     *   • copied with a term → its semester went through clone setup
     *     (setup_status set) and the class row was created with the semester
     *   • untouched          → updated_at still equals created_at (±60 s;
     *     ClassModel has timestamps on, so any save moves updated_at).
     * The first Save moves updated_at, so "Save & Send Notification" comes back.
     */
    private function isUntouchedCopy(array $class): bool
    {
        $created = strtotime((string) ($class['created_at'] ?? ''));
        $updated = strtotime((string) ($class['updated_at'] ?? ''));
        if (!$created || ($updated && $updated - $created > 60)) {
            return false;
        }
        $db = \Config\Database::connect();
        $copied = $db->table('nato_audit_logs')->where('tenant_id', $this->tenantId)
            ->where('action', 'class_cloned')->where('entity_type', 'class')->where('entity_id', (int) $class['id'])
            ->countAllResults() > 0;
        if (!$copied && !empty($class['semester_id'])) {
            $sem = $db->table('nato_semesters')->select('setup_status, created_at')
                ->where('id', (int) $class['semester_id'])->where('tenant_id', $this->tenantId)->get()->getRowArray();
            $copied = $sem && $sem['setup_status'] !== null && $sem['setup_status'] !== ''
                && abs($created - strtotime((string) $sem['created_at'])) <= 120;
        }
        return $copied;
    }

    /**
     * V5.4.000 — persist the posted instructor roster for a class.
     *
     * The form posts instructor_ids[] only. Ids are untrusted:
     * ClassTeacherService::sync() re-checks each against this tenant's active
     * staff, drops anything foreign, derives the role from the staff record and
     * allows at most one Class Lead. When the form posts nothing at all the roster is left alone,
     * so a save from a screen without the field cannot silently unassign staff.
     */
    private function syncRoster(int $classId): void
    {
        $ids = $this->request->getPost('instructor_ids');
        if ($ids === null) {
            return;                       // field absent — not an empty selection
        }
        // V5.4.001 — only ids are posted; the role comes from each staff record.
        $svc = new \App\Services\ClassTeacherService();
        $svc->sync($classId, $this->tenantId, $svc->fromRequest((array) $ids));
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $class = $this->classModel->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if (!$class) return redirect()->to(base_url('admin/classes'));

        // V5.9.100 — the class keeps its current semester even when that term is
        // archived; a different semester must be an ACTIVE one of this school.
        if ($this->resolveSemesterId($class) === false) {
            return redirect()->back()->withInput()->with('error', 'Choose one of the active semesters, keep the current one, or No semester.');
        }
        $new = $this->buildData($class);
        $this->classModel->update($id, $new);

        // V5.9.614 — a class that moves to another semester or studio takes its
        // enrollments with it. They used to stay filed under the old semester /
        // location, so the students (and their invoices) kept being counted there on
        // the dashboard, finance and semester pages. Only these two link columns
        // change; fees, invoices, payments and attendance are not touched.
        $oldSem = $class['semester_id'] !== null ? (int) $class['semester_id'] : null;
        $newSem = ($new['semester_id'] ?? null) !== null ? (int) $new['semester_id'] : null;
        $oldLoc = $class['location_id'] !== null ? (int) $class['location_id'] : null;
        $newLoc = ($new['location_id'] ?? null) !== null ? (int) $new['location_id'] : null;
        if ($oldSem !== $newSem || $oldLoc !== $newLoc) {
            \Config\Database::connect()->table('nato_enrollments')
                ->where('class_id', $id)->where('tenant_id', $this->tenantId)
                ->update(['semester_id' => $newSem, 'location_id' => $newLoc]);
        }
        // The class left a semester that is in setup review: if it was the last
        // one waiting, that semester's setup (and deferred billing) completes now.
        if ($oldSem !== null && $oldSem !== $newSem) {
            (new \App\Services\SemesterService())->finalizeSetupIfComplete($this->tenantId, $oldSem);
        }

        // V5.4.000 — replace the instructor roster (see syncRoster()).
        $this->syncRoster($id);

        // V2.0.027: propagate a class_fee change to already-generated invoices.
        // Before this, only nato_classes.class_fee changed — every pending/overdue
        // nato_orders row for the class (and everything that reads it: Fee Status,
        // Student 360, invoice listings, reminder emails) kept showing the OLD fee
        // indefinitely. Paid/partial/cancelled invoices are never touched — see
        // InvoiceModel::syncClassFeeForClass().
        $oldFee = (float) $class['class_fee'];
        $newFee = (float) ($new['class_fee'] ?? 0);
        if (abs($newFee - $oldFee) > 0.001) {
            $synced = (new InvoiceModel())->syncClassFeeForClass($this->tenantId, $id, $newFee);
            if ($synced > 0) {
                AuditModel::record('class_fee_synced', ['entity_type' => 'class', 'entity_id' => $id,
                    'description' => 'Class fee changed from $' . number_format($oldFee, 2) . ' to $' . number_format($newFee, 2)
                        . ' — ' . $synced . ' unpaid invoice(s) updated']);
            }
        }

        // V2.0.019: "Save Changes" NEVER emails/notifies. "Save & Send Notification"
        // (notify_students=1) ALWAYS sends the latest class info to every enrolled
        // parent — no schedule-change check. The administrator is explicitly
        // choosing to communicate; whether anything actually changed is irrelevant.
        $notify       = (bool) $this->request->getPost('notify_students');
        $notifyResult = $notify ? $this->notifyClassInfo($id) : null; // 'sent' | 'no_students' | null

        // Clone-review workflow (V2.0.010): "reviewed" is set ONLY here, on an
        // explicit save from the review flow — never auto-marked. Then return to
        // Continue Review (the filtered list) so the admin never loses their place.
        $reviewSem = (int) ($this->request->getPost('review_sem') ?: 0);
        if ($reviewSem > 0 && (int) ($new['semester_id'] ?? $class['semester_id']) === $reviewSem) {
            $progress = (new \App\Services\SemesterService())->markClassReviewed($this->tenantId, $id, $reviewSem);
            // V2.0.011 nav: on the FINAL review, return to the setup page (central
            // workflow hub — Notify Parents / Restart / Summary) instead of the class
            // list; while classes remain, stay in Continue Review. Redirect target
            // only — no business logic / markClassReviewed change.
            // V5.9.615 — owner request (2026-12-21): after a review save, go back to the
            // semester setup review page (replaces the V5.9.613 class-page landing).
            $back = base_url('admin/semesters/setup/' . $reviewSem);
            if ($progress['complete']) {
                $billed = (int) ($progress['billing']['created'] ?? 0);
                return redirect()->to($back)
                    ->with('success', 'Class reviewed. Semester setup complete — all ' . $progress['total'] . ' class(es) reviewed'
                        . ($billed > 0 ? ' and ' . $billed . ' invoice(s) created.' : '.'));
            }
            return redirect()->to($back)
                ->with('success', 'Class reviewed (' . $progress['reviewed'] . '/' . $progress['total'] . '). ' . $progress['remaining'] . ' remaining in semester setup.');
        }

        $msg = 'Class updated successfully.';
        if ($notify) {
            $msg = $notifyResult === 'no_students'
                ? 'Class updated. No enrolled students to notify.'
                : 'Class updated. Notifications sent successfully.';
        }
        return redirect()->to(base_url('admin/classes/view/' . $id))->with('success', $msg);
    }

    /**
     * "Save & Send Notification" (V2.0.019). ALWAYS sends the class's current,
     * just-saved information to every actively-enrolled student's parent — no
     * schedule-change check; the admin is explicitly choosing to communicate.
     * Reuses Notifier::notifyStudent() (in-app + parent email, existing recipient
     * policy — see V2.0.012) and EmailTemplate::build()/classSummaryBlock(); no new
     * notification system. Never generates a password — only ever includes one if
     * a caller explicitly posts a plaintext `temp_password` for this send (none of
     * today's UI does), otherwise it is silently omitted.
     *
     * @return string 'sent' or 'no_students'
     */
    private function notifyClassInfo(int $classId): string
    {
        $db = \Config\Database::connect();

        // The class as it now stands (post-save), joined for display — mirrors the
        // same shape EmailTemplate::classSummaryBlock() already expects.
        $classRow = $db->table('nato_classes c')
            ->select("c.id, c.name AS class_name, c.schedule_day, c.start_time, c.end_time,
                      c.start_date, c.end_date, c.class_fee AS fee, c.fee_due_date AS due_date,
                      sem.name AS semester_name, l.name AS location_name,
                      CONCAT(COALESCE(t.first_name,''),' ',COALESCE(t.last_name,'')) AS teacher_name")
            ->join('nato_semesters sem', 'sem.id = c.semester_id', 'left')
            ->join('nato_locations l', 'l.id = c.location_id', 'left')
            ->join('nato_users t', 't.id = c.teacher_id', 'left')
            ->where('c.id', $classId)->where('c.tenant_id', $this->tenantId)
            ->get()->getRowArray();
        if (!$classRow) return 'no_students';

        $students = $db->table('nato_enrollments e')
            ->select('e.student_id, s.first_name, s.last_name, s.parent_name, s.student_login_id')
            ->join('nato_students s', 's.id = e.student_id')
            ->where('e.class_id', $classId)->where('e.tenant_id', $this->tenantId)->where('e.status', 'active')
            ->get()->getResultArray();
        if (!$students) return 'no_students';

        // Optional, admin-supplied plaintext temp password for THIS send only —
        // never generated here, never read from any hashed credential column.
        $tempPassword = trim((string) ($this->request->getPost('temp_password') ?? ''));

        $brand    = \App\Libraries\EmailTemplate::brandFor($this->tenantId);
        $notifier = new Notifier();
        foreach ($students as $s) {
            $name = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')) ?: 'the student';

            $idRows = array_filter([
                // V3.3.000 — Student Name + Login ID moved into the standard
                // identity block, which Notifier::notifyStudent() appends to this
                // $html below (so it is NOT added here — that would duplicate it).
                'Parent Name'       => !empty($s['parent_name']) ? esc($s['parent_name']) : null,
                'Temporary Password'=> $tempPassword !== '' ? esc($tempPassword) : null,
            ]);

            $html = \App\Libraries\EmailTemplate::build([
                'school'    => $brand,
                'title'     => 'Class information — ' . $classRow['class_name'],
                'greeting'  => 'Hi,',
                'intro'     => 'Here is the latest information for <strong>' . esc($name) . '</strong>\'s class:',
                'rows'      => $idRows,
                'body'      => \App\Libraries\EmailTemplate::classSummaryBlock([$classRow]),
                'cta'       => ['label' => 'View Classes & Fees', 'url' => base_url('student/classes')],
                'preheader' => 'Updated class information for ' . $classRow['class_name'],
            ]);

            $notifier->notifyStudent($this->tenantId, (int) $s['student_id'], [
                'type'  => 'class',
                'icon'  => 'ri-information-line',
                'title' => 'Class information — ' . $classRow['class_name'],
                'body'  => 'The latest information for ' . $classRow['class_name'] . ' is ready.',
                'link'  => 'student/classes',
            ], $html);
        }

        AuditModel::record('class_info_notified', ['entity_type' => 'class', 'entity_id' => $classId,
            'description' => 'Class info sent to ' . count($students) . ' parent(s)']);
        return 'sent';
    }

    /**
     * "Send Class Notification" (V2.0.019A) — the same always-send workflow as
     * "Save & Send Notification" on the Class Edit page, exposed as its own AJAX
     * entry point on the Class View page so the admin never has to open Edit.
     * Calls the EXACT SAME notifyClassInfo() used by update() — no duplicated
     * notification logic, no save/edit side effects here at all.
     */
    public function sendClassNotification(int $id): \CodeIgniter\HTTP\Response
    {
        $class = $this->ownClass($id);
        if (!$class) return $this->json(false, 'Class not found.');

        try {
            $result = $this->notifyClassInfo($id);
        } catch (\Throwable $e) {
            log_message('error', 'sendClassNotification failed: ' . $e->getMessage());
            return $this->json(false, 'Could not send the notification. Please try again.');
        }

        return $result === 'no_students'
            ? $this->json(true, 'No enrolled students to notify.')
            : $this->json(true, 'Notifications sent successfully.');
    }

    /**
     * "Reset Class Fee" (V2.0.021) — per-student admin action on the Class View
     * roster. Re-prices ONE enrollment's class-fee invoice to the class's current
     * fee/discount. Thin controller: tenant/class/enrollment scoping, then a
     * single call to InvoiceModel::resetClassFeeForEnrollment() — the ONLY place
     * the reset/billing logic lives (no duplicated calculation here).
     */
    public function resetStudentFee(int $id): \CodeIgniter\HTTP\Response
    {
        $class = $this->ownClass($id);
        if (!$class) return $this->json(false, 'Class not found.');

        $enrollmentId = (int) $this->request->getPost('enrollment_id');
        if (!$enrollmentId) return $this->json(false, 'Missing enrollment.');

        // Scope: the enrollment must belong to THIS class — never let a forged
        // id reset a different student's fee in a different class.
        $enr = \Config\Database::connect()->table('nato_enrollments')
            ->where('id', $enrollmentId)->where('class_id', $id)->where('tenant_id', $this->tenantId)
            ->get()->getRowArray();
        if (!$enr) return $this->json(false, 'Enrollment not found in this class.');

        $result = (new InvoiceModel())->resetClassFeeForEnrollment($this->tenantId, $enrollmentId);
        if (!$result['ok']) {
            return $this->json(false, $result['msg']);
        }

        AuditModel::record('class_fee_reset', ['entity_type' => 'enrollment', 'entity_id' => $enrollmentId,
            'description' => 'Class fee reset to current rate for enrollment #' . $enrollmentId . ' in class "' . $class['name'] . '"']);

        return $this->json(true, 'Class fee has been reset to the current rate.');
    }

    /**
     * V5.5.003 / V5.6.000 — set ONE student's discount (% or fixed $) from the class
     * hub (AJAX). See App\Services\EnrollmentDiscountService for the invoice rules.
     */
    public function setDiscount(int $id): \CodeIgniter\HTTP\Response
    {
        $class = $this->ownClass($id);
        if (!$class) return $this->json(false, 'Class not found.');

        // V5.6.000 — % or fixed $; all rules live in EnrollmentDiscountService (shared
        // with Student 360). The enrollment is scoped to THIS class and THIS school.
        $r = (new \App\Services\EnrollmentDiscountService())->apply(
            $this->tenantId,
            (int) $this->request->getPost('enrollment_id'),
            $this->request->getPost('discount'),
            $this->request->getPost('discount_type'),
            (string) $this->request->getPost('apply_invoice') === '1',
            $id
        );
        return $this->json($r['ok'], $r['msg']);
    }

    /**
     * V5.9.617 — delete a class that has NO students (owner request).
     *
     * Allowed only when nothing would be lost: no enrollment of any status (past
     * students are history — archive instead), no attendance, no invoice. The
     * teacher-team rows, session notes and date overrides go with the class
     * (database cascade); its materials are removed here. A semester waiting on
     * this class for setup review is completed if it was the last one.
     */
    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $class = $this->ownClass($id);
        if (!$class) return redirect()->to(base_url('admin/classes'))->with('error', 'Class not found.');

        // V5.9.618 — one shared routine (ClassModel::removeClass) does the checks and the delete.
        $r = $this->classModel->removeClass($id, $this->tenantId, false);
        if (!$r['ok']) {
            return redirect()->back()->with('error', $r['msg']);
        }

        AuditModel::record('class_deleted', ['entity_type' => 'class', 'entity_id' => $id,
            'description' => 'Deleted empty class "' . $class['name'] . '" (no students, attendance or invoices).']);

        if (!empty($class['semester_id'])) {
            (new \App\Services\SemesterService())->finalizeSetupIfComplete($this->tenantId, (int) $class['semester_id']);
        }
        // V5.9.620 — the global ListState filter returns the user to the tab + filters they were on.
        return redirect()->to(base_url('admin/classes'))->with('success', "'{$class['name']}' deleted.");
    }

    /**
     * V5.9.619 — the Classes list status vocabulary. 'current' is accepted as the
     * readable name of the default tab (active + upcoming); anything unknown falls
     * back to it instead of silently listing nothing.
     */
    private static function listStatus($raw): string
    {
        $s = strtolower(trim((string) $raw));
        // V5.9.621 — tabs are All (= active + upcoming, the default), Active, Upcoming,
        // Archived. Old ?status=all links open the All tab; 'completed' stays reachable by link.
        if ($s === '' || $s === 'current' || $s === 'all') return 'default';
        return in_array($s, ['default', ClassService::ACTIVE, ClassService::UPCOMING, ClassService::COMPLETED, ClassService::ARCHIVED], true)
            ? $s : 'default';
    }

    public function setStatus(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $status = $this->request->getPost('status');
        $class  = $this->classModel->where('id', $id)->where('tenant_id', $this->tenantId)->first();
        if ($class && in_array($status, ['active', 'completed'])) {
            $this->classModel->update($id, ['status' => $status]);
        }

        // V5.9.605 — Archive / Restore via the existing archived_at column (no schema
        // change). A class that is still running or about to start with students in it
        // cannot be archived — finish it or move the students first.
        if ($class && $status === 'archived') {
            $db       = \Config\Database::connect();
            $life     = $this->svc->deriveStatus($class);
            $enrolled = $db->table('nato_enrollments')
                ->where('class_id', $id)->where('status', 'active')->countAllResults();
            if (in_array($life, [ClassService::ACTIVE, ClassService::UPCOMING], true) && $enrolled > 0) {
                return redirect()->back()->with('error', "'{$class['name']}' still has {$enrolled} enrolled student(s) and is not finished — mark it completed or move the students before archiving.");
            }
            $db->table('nato_classes')->where('id', $id)->where('tenant_id', $this->tenantId)
                ->set(['archived_at' => date('Y-m-d H:i:s'), 'archived_by' => $this->userId ?: null])->update();
            AuditModel::record('class_archived', ['entity_type' => 'class', 'entity_id' => $id, 'description' => 'Archived class "' . $class['name'] . '".']);
            // V5.9.614 — archiving the last class still waiting for review completes
            // the semester's setup (and its deferred billing) instead of leaving it stuck.
            if (!empty($class['semester_id'])) {
                (new \App\Services\SemesterService())->finalizeSetupIfComplete($this->tenantId, (int) $class['semester_id']);
            }
            return redirect()->back()->with('success', "'{$class['name']}' archived. Find it under the Archived tab.");
        }
        if ($class && $status === 'restore') {
            // V5.9.623 — a class of an archived semester stays archived until the semester is restored.
            $sem = empty($class['semester_id']) ? null : $this->semModel
                ->where('id', $class['semester_id'])->where('tenant_id', $this->tenantId)->first();
            if (($sem['status'] ?? '') === 'archived') {
                return redirect()->back()->with('error', "'{$class['name']}' belongs to the archived semester '{$sem['name']}' — restore the semester to bring its classes back.");
            }
            \Config\Database::connect()->table('nato_classes')->where('id', $id)->where('tenant_id', $this->tenantId)
                ->set(['archived_at' => null, 'archived_by' => null])->update();
            AuditModel::record('class_restored', ['entity_type' => 'class', 'entity_id' => $id, 'description' => 'Restored class "' . $class['name'] . '" from the archive.']);
            return redirect()->back()->with('success', "'{$class['name']}' restored from the archive.");
        }
        return redirect()->back()->with('success', 'Class status updated.');
    }

    public function duplicate(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $semId = (int) $this->request->getPost('semester_id');
        // V5.9.100 — a copy is a NEW class: only an active semester of this school.
        if ($semId > 0 && !in_array($semId, array_map('intval', array_column($this->semModel->getForSelect($this->tenantId), 'id')), true)) {
            return redirect()->back()->with('error', 'Choose one of the active semesters for the copy.');
        }
        $newId = $this->classModel->duplicate($id, $this->tenantId, $semId);
        if ($newId) {
            // V5.9.610 — record the copy (same action as the Copy Center) so the
            // edit page knows this is an untouched copy.
            AuditModel::record('class_cloned', ['entity_type' => 'class', 'entity_id' => (int) $newId,
                'description' => 'Copied class #' . $id . ' (Classes page)']);
            return redirect()->to(base_url('admin/classes/edit/' . $newId))
                ->with('success', 'Class duplicated. Review and activate.');
        }
        return redirect()->back()->with('error', 'Could not duplicate class.');
    }

    /**
     * V5.9.100 — semester options for the class form: this school's active
     * semesters, PLUS the class's own current semester when it is not active
     * (e.g. archived). Without it the <select> had no matching option, the
     * browser posted "No semester" and saving silently cleared the link.
     * The extra option is flagged so the form can label it "current".
     */
    private function semesterChoices(?array $class): array
    {
        $list = $this->semModel->getForSelect($this->tenantId);
        $cur  = (int) ($class['semester_id'] ?? 0);
        if ($cur > 0 && !in_array($cur, array_map('intval', array_column($list, 'id')), true)) {
            $row = $this->semModel->where('id', $cur)->where('tenant_id', $this->tenantId)->first();
            if ($row) {
                $row['is_current_only'] = true;
                $list[] = $row;
            }
        }
        return $list;
    }

    /**
     * V5.9.100 — the semester a create/update may store.
     *   field absent → keep the class's current semester (null on create);
     *   ""           → No semester (an explicit choice in the form);
     *   an id        → must be one of this school's ACTIVE semesters, or the
     *                  class's OWN current semester (kept even if archived).
     * Returns false for anything else (another school's id, or an archived
     * semester the class does not already belong to) — the caller refuses.
     */
    private function resolveSemesterId(?array $class): int|null|false
    {
        $raw = $this->request->getPost('semester_id');
        $cur = isset($class['semester_id']) && $class['semester_id'] !== null ? (int) $class['semester_id'] : null;
        if ($raw === null) {
            return $cur;
        }
        if ($raw === '' || $raw === '0') {
            return null;
        }
        if (!ctype_digit((string) $raw)) {
            return false;
        }
        $id = (int) $raw;
        if ($cur !== null && $id === $cur) {
            return $id;
        }
        $active = array_map('intval', array_column($this->semModel->getForSelect($this->tenantId), 'id'));
        return in_array($id, $active, true) ? $id : false;
    }

    private function buildData(?array $class = null): array
    {
        $days = $this->request->getPost('schedule_day');
        $semId = $this->resolveSemesterId($class);
        $data = [
            'tenant_id'   => $this->tenantId,
            'semester_id' => $semId === false ? ($class['semester_id'] ?? null) : $semId,   // V5.9.100 (callers refuse false first)
            'location_id' => $this->request->getPost('location_id') ?: null,
            'teacher_id'  => $this->request->getPost('teacher_id')  ?: null,
            'name'        => trim($this->request->getPost('name')),
            'description' => $this->request->getPost('description'),
            'schedule_day'=> is_array($days) ? implode(',', $days) : null,
            'start_time'  => $this->request->getPost('start_time') ?: null,
            'end_time'    => $this->request->getPost('end_time')   ?: null,
            'capacity'    => $this->request->getPost('capacity')   ?: null,
            'class_fee'   => $this->request->getPost('class_fee')  ?: 0,
            'cc_fee'      => $this->request->getPost('cc_fee')     ?: 0,
            'late_fee'    => $this->request->getPost('late_fee')   ?: 0,
            'start_date'   => $this->request->getPost('start_date') ?: null,
            'end_date'     => $this->request->getPost('end_date')   ?: null,
            'fee_due_date' => $this->request->getPost('fee_due_date') ?: null,
        ];
        // V5.9.613 — the form no longer has a teacher_id field (the lead comes from
        // the staff picker via ClassTeacherService::sync). Writing null here wiped
        // the lead on every edit whenever no instructor_ids were posted. Only a
        // caller that actually posts teacher_id changes it.
        if ($this->request->getPost('teacher_id') === null) {
            unset($data['teacher_id']);
        }
        // Status is no longer chosen on the create/edit form — new classes take
        // the DB default (active) on insert, and edits leave the existing status
        // untouched. Deliberate transitions (Complete / Archive) happen from the
        // class view page. Only honour a posted status for legacy callers.
        $status = $this->request->getPost('status');
        if ($status !== null && $status !== '') {
            $data['status'] = $status;
        }
        return $data;
    }
}
