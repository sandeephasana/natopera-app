<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AdminStudentModel;
use App\Models\ClassModel;
use App\Models\AuditModel;
use App\Libraries\PlanLimitService;

class Students extends BaseController
{
    private AdminStudentModel $model;
    private int               $tenantId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model    = new AdminStudentModel();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    // ── List ──────────────────────────────────────────────────────────────

    public function index()
    {
        // Default view is Active students. "all" shows every status.
        // status=archived switches to the archived roster (E013.1 §6) — that is the
        // only place archived students are visible, and where Restore is offered.
        $status   = $this->request->getGet('status') ?: 'active';
        $search   = $this->request->getGet('q');
        $archived = ($status === 'archived');

        // V2.4.000 — ?incomplete=1 is where the dashboard "Profiles Incomplete"
        // card lands: the same roster, narrowed to students missing DOB/Grade.
        $incomplete = (bool) $this->request->getGet('incomplete');

        $filters = [
            'status'     => ($status === 'all' || $archived) ? null : $status,
            'search'     => $search,
            'archived'   => $archived,
            'incomplete' => $incomplete,
        ];

        // "Select all" asks for every id matching the current filter (§1), so the
        // selection can span pages without shipping the whole roster to the client.
        if ($this->request->getGet('ids_only')) {
            return $this->response->setJSON([
                'ids' => $this->model->idsForTenant($this->tenantId, $filters),
            ]);
        }

        $perPage = 15;
        $page    = max(1, (int) $this->request->getGet('page'));
        $total   = $this->model->countForTenant($this->tenantId, $filters);

        // The toolbar only offers what BulkOperationService would actually run,
        // so permissions and feature flags are honoured in one place.
        $bulk = new \App\Services\BulkOperationService($this->tenantId, (string) session()->get('user_role'));

        return view('admin/students/index', [
            'title'    => 'Students',
            'students' => $this->model->getForTenant($this->tenantId, $filters, $perPage, $page),
            'stats'    => $this->model->getStats($this->tenantId),
            'filters'  => ['status' => $status, 'search' => $search, 'incomplete' => $incomplete],
            'archived' => $archived,
            'page'     => $page,
            'perPage'  => $perPage,
            'total'    => $total,
            'pages'    => (int) ceil($total / $perPage),
            // ── Productivity Toolbar config (partials/productivity_toolbar) ──
            // Passed from here, not assigned in the view: CI4's $this->include()
            // renders the partial with the CONTROLLER's data array, so variables
            // set inside the parent view are not visible to it.
            'ptEntity'     => 'student',
            'ptOperations' => $bulk->availableForEntity('student'),
            'ptArchived'   => $archived,
            'ptExportUrl'  => base_url('admin/bulk/export'),
            'ptImportUrl'  => base_url('admin/import'), // E013.2 Import Wizard
            'ptSearch'     => $search,
            'ptBaseUrl'    => base_url('admin/students'),
            // ── E013.4: Saved Views + Batch Communication on this list ──
            'ptViewModule' => 'students',
            'ptViews'      => (new \App\Services\SavedViewService($this->tenantId, (int) session()->get('user_id')))
                                  ->forModule('students'),
            // The CURRENT filters, so "Save current filters" stores what's on screen.
            'ptFilters'    => array_filter(['status' => $status, 'q' => (string) $search, 'incomplete' => $incomplete ? '1' : '']),
            'ptBatchScopes'=> (new \App\Services\BatchCommunicationService(
                                  $this->tenantId, (int) session()->get('user_id'), (string) session()->get('user_role')))
                                  ->availableScopes(),
            // E013.5 §3 — Report Cards straight from a selection on this list.
            'ptBulkReports'=> (new \App\Services\BulkReportService(
                                  $this->tenantId, (int) session()->get('user_id'), (string) session()->get('user_role')))
                                  ->can('report_cards'),
        ]);
    }

    // ── Create (admin-created student) ────────────────────────────────────

    public function create(): string
    {
        $classModel = new ClassModel();
        return view('admin/students/form', [
            'title'   => 'Add Student',
            'student' => null,
            'classes' => $classModel->getForSelect($this->tenantId, true),
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        // V2.0.012: students have no email — the login is a Student Login ID (optional
        // on create; auto-generated from the student code when blank).
        $rules = [
            'first_name' => 'required|min_length[2]',
            'password'   => 'required|min_length[6]',
        ] + $this->profileRules();
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $loginId = trim((string) $this->request->getPost('student_login_id'));
        if ($err = $this->loginIdError($loginId)) {
            return redirect()->back()->withInput()->with('error', $err);
        }

        // Plan limit + subscription expiry enforcement
        $gate = (new PlanLimitService())->canCreate($this->tenantId, 'students');
        if (!$gate['allowed']) {
            AuditModel::record('plan_limit_blocked', ['entity_type' => 'user', 'description' => 'Student creation blocked — ' . $gate['reason']]);
            return redirect()->back()->withInput()->with('error', $gate['reason']);
        }

        $user = [
            'tenant_id'  => $this->tenantId,
            'first_name' => $this->request->getPost('first_name'),
            'last_name'  => $this->request->getPost('last_name'),
            'student_login_id' => $loginId ?: null,
            'password'   => $this->request->getPost('password'),
            'phone'      => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code($this->tenantId),
            'uid'        => $this->request->getPost('uid') ?: null,
            'status'     => 'active',
        ];
        $profile = $this->buildProfile();

        $id = $this->model->createStudent($user, $profile);

        AuditModel::record('student_created', [
            'entity_type' => 'user',
            'entity_id'   => $id,
            'description' => 'Created student ' . trim($user['first_name'] . ' ' . $user['last_name']),
        ]);

        $file = $this->request->getFile('avatar');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $this->model->uploadAvatar($id, $file);
        }

        // Welcome email with login details → PARENT ONLY (V2.0.012: students have no
        // email). Shows the Student Login ID + password; branded; no-op w/o Brevo.
        $pEmail = trim((string) $this->request->getPost('parent_email'));
        if (filter_var($pEmail, FILTER_VALIDATE_EMAIL)) {
            $brand   = \App\Libraries\EmailTemplate::brandFor($this->tenantId);
            $loginId = \Config\Database::connect()->table('nato_students')
                ->select('student_login_id')->where('id', $id)->get()->getRowArray()['student_login_id'] ?? '';
            $html = \App\Libraries\EmailTemplate::build([
                'school'    => $brand,
                'title'     => 'Welcome to ' . $brand['name'],
                'greeting'  => 'Hi,',
                'intro'     => esc($user['first_name']) . '\'s student account is ready. They can sign in any time to see classes, schedule, attendance and fees.',
                'rows'      => [
                    'Portal'           => '<a href="' . base_url('student/login') . '">' . base_url('student/login') . '</a>',
                    'Password'         => esc($user['password']),
                ],
                'cta'       => ['label' => 'Go to Student Portal', 'url' => base_url('student/login')],
                // V3.3.000 — standard identity block (name / login ID / registered
                // parent email). The Login ID row above moved into it, so it is
                // stated once. Recipient ($pEmail) is unchanged.
                'identity'  => $id,
                'note'      => 'For security, please change the password after the first sign-in.',
                'preheader' => 'Your ' . $brand['name'] . ' login details',
            ]);
            try { (new \App\Libraries\EmailService())->send($pEmail, 'Welcome to ' . $brand['name'], $html, ['wrap' => false]); }
            catch (\Throwable $e) { log_message('error', 'Student welcome email failed: ' . $e->getMessage()); }
        }

        // Auto-enroll in selected classes
        $classIds = $this->request->getPost('class_ids') ?? [];
        if (!empty($classIds)) {
            $db = \Config\Database::connect();
            $invoiceModel = new \App\Models\InvoiceModel();
            foreach ((array) $classIds as $classId) {
                // V5.7.019 — the enrollment takes its CLASS's semester + location (as
                // EnrollmentModel::enrollMany does). It used to be stored with no
                // semester, so the invoice vanished from every semester-filtered view.
                // The class must belong to this school.
                $cls = $db->table('nato_classes')->select('id, semester_id, location_id')
                    ->where('id', (int) $classId)->where('tenant_id', $this->tenantId)->get()->getRowArray();
                if (!$cls) continue;
                $db->table('nato_enrollments')->insert([
                    'tenant_id'   => $this->tenantId,
                    'student_id'  => $id,
                    'class_id'    => (int) $cls['id'],
                    'semester_id' => $cls['semester_id'] ?: null,
                    'location_id' => $cls['location_id'] ?: null,
                    'status'      => 'active',
                    'enrolled_at' => date('Y-m-d H:i:s'),
                ]);
                // Auto-generate the class-fee invoice for the new enrollment.
                $invoiceModel->generateForEnrollment($this->tenantId, (int) $db->insertID());
            }

            // Notify the student of the classes they were allotted (in-app + email).
            // V2.0.025: reuses Enrollments::notifyEnrollment() — the SAME rich,
            // classSummaryBlock()-based enrollment email manual enrollment sends
            // (Semester/Teacher/Location/Schedule/Fee/Due-date + Student
            // Name/Login ID), instead of a separately hand-rolled one. Passes the
            // plaintext password captured above at account-creation time (never
            // regenerated, never read from the hashed column) as the "Temporary
            // Password" row — omitted automatically when empty.
            (new Enrollments())->notifyEnrollment($id, array_map('intval', (array) $classIds), false, (string) ($user['password'] ?? ''));
        }

        return redirect()->to(base_url('admin/students/view/' . $id))
            ->with('success', 'Student added successfully.');
    }

    // ── View ──────────────────────────────────────────────────────────────

    public function view(int $id): string
    {
        $data = $this->gather360($id);

        $classModel    = new ClassModel();
        $semesterModel = new \App\Models\SemesterModel();

        // Events this student can be registered into (for the Register Event quick action).
        $registerableEvents = \Config\Database::connect()->table('nato_events')
            ->select('id, name, type, event_date')
            ->where('tenant_id', $this->tenantId)
            ->whereIn('status', ['planning', 'open'])
            ->orderBy('event_date', 'ASC')->get()->getResultArray();

        return view('admin/students/view', $data + [
            'title'              => $data['student']['first_name'] . ' ' . $data['student']['last_name'],
            'allClasses'         => $classModel->getForSelect($this->tenantId, true),
            'semesters'          => $semesterModel->getForSelect($this->tenantId),
            'registerableEvents' => $registerableEvents,
            'payMethods'         => (new \App\Libraries\PaymentGatewayService())->paymentMethods(),
            'products'           => (new \App\Models\ProductAssignmentModel())->forStudent($id),
            'sellable'           => (new \App\Models\ProductModel())->getActive($this->tenantId),
            'progressNotes'      => (new \App\Models\ProgressNoteModel())->forStudent($id),
            'noteTypes'          => \App\Models\ProgressNoteModel::TYPES,
            'performance'        => (new \App\Models\PerformanceModel())->card($id),
            'certificates'       => (new \App\Models\CertificateModel())->forStudent($id),
            'collapsePanel'      => true, // V5.7.004 — dashboard page: start with the second menu closed
        ]);
    }

    /** Add a progress note to a student (admin/staff side). */
    public function addProgressNote(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $student = $this->model->getDetail($id, $this->tenantId);
        if (!$student) {
            return redirect()->to(base_url('admin/students'))->with('error', 'Student not found.');
        }
        $body = trim((string) $this->request->getPost('body'));
        if ($body === '') {
            return redirect()->back()->with('error', 'Please write a note.');
        }
        $type   = $this->request->getPost('note_type');
        $type   = array_key_exists($type, \App\Models\ProgressNoteModel::TYPES) ? $type : 'feedback';
        $rating = (int) $this->request->getPost('rating');
        $shared = $this->request->getPost('shared') !== null;

        (new \App\Models\ProgressNoteModel())->add([
            'tenant_id'   => $this->tenantId,
            'student_id'  => $id,
            'class_id'    => (int) $this->request->getPost('class_id') ?: null,
            'teacher_id'  => null,
            'author_name' => trim((string) session()->get('user_name')) ?: 'School',
            'note_type'   => $type,
            'title'       => trim((string) $this->request->getPost('title')) ?: null,
            'body'        => $body,
            'rating'      => ($rating >= 1 && $rating <= 5) ? $rating : null,
            'shared'      => $shared ? 1 : 0,
        ]);
        if ($shared) {
            (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, $id, [
                'type'  => 'general', 'icon' => 'ri-feedback-line',
                'title' => 'New ' . strtolower(\App\Models\ProgressNoteModel::TYPES[$type]) . ' from your school',
                'body'  => mb_strimwidth($body, 0, 160, '…'),
                'link'  => 'student/dashboard',
            ]);
        }
        return redirect()->to(base_url('admin/students/view/' . $id))->with('success', 'Progress note added.');
    }

    /** Save a performance scorecard for a student (admin/staff side). */
    public function addReview(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $student = $this->model->getDetail($id, $this->tenantId);
        if (!$student) {
            return redirect()->to(base_url('admin/students'))->with('error', 'Student not found.');
        }
        (new \App\Models\PerformanceModel())->addReview([
            'tenant_id'    => $this->tenantId, 'student_id' => $id,
            'class_id'     => (int) $this->request->getPost('class_id') ?: null,
            'teacher_id'   => null, 'author_name' => trim((string) session()->get('user_name')) ?: 'School',
            'scale'        => (int) $this->request->getPost('scale'),
            'period_label' => trim((string) $this->request->getPost('period_label')),
            'comments'     => trim((string) $this->request->getPost('comments')),
            'strengths'    => trim((string) $this->request->getPost('strengths')),
            'improvements' => trim((string) $this->request->getPost('improvements')),
        ], (array) $this->request->getPost('score'));

        $latest = (new \App\Models\PerformanceModel())->latest($id);
        (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, $id, [
            'type' => 'general', 'icon' => 'ri-medal-line',
            'title' => 'New performance review',
            'body'  => 'A new performance review is available — overall score ' . ($latest['overall_pct'] ?? 0) . '%.',
            'link'  => 'student/dashboard',
        ]);
        return redirect()->to(base_url('admin/students/view/' . $id))->with('success', 'Performance review saved.');
    }

    /** Printable performance report card. */
    public function reportCard(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->model->getDetail($id, $this->tenantId)) {
            return redirect()->to(base_url('admin/students'));
        }
        return view('performance/report_card', (new \App\Models\PerformanceModel())->card($id) + ['backUrl' => 'admin/students/view/' . $id]);
    }

    /** Quick action: send a payment reminder to one student (notification + parent email). */
    public function remind(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $student = $this->model->getDetail($id, $this->tenantId);
        if (!$student) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $back = redirect()->to(base_url('admin/students/view/' . $id));

        $fin = (new \App\Models\StudentProfileModel())->financials($id);
        if ($fin['due'] <= 0) return $back->with('error', 'This student has no outstanding balance.');

        $school = session()->get('tenant_name') ?: 'your school';
        $due    = number_format($fin['due'], 2);
        $name   = trim($student['first_name'] . ' ' . $student['last_name']);
        $emailHtml = '<p>Dear ' . esc($name) . ' / Parent,</p>'
            . '<p>This is a friendly reminder from <strong>' . esc($school) . '</strong>. Your account has an outstanding '
            . 'balance of <strong style="color:#dc2626;">$' . $due . '</strong>.</p>'
            . '<p><a href="' . base_url('student/fees') . '" style="display:inline-block;background:#111111;color:#fff;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:700;">Pay / View Fees</a></p>';
        $bcc = array_filter([$student['parent_email'] ?? null, $student['email'] ?? null]);

        (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, $id, [
            'type'  => 'payment',
            'title' => 'Payment reminder — ' . $school,
            'body'  => 'You have an outstanding balance of $' . $due . '. Please complete your payment.',
            'link'  => 'student/fees',
        ], $emailHtml, array_filter([$student['parent_email'] ?? null]));

        AuditModel::record('reminder_sent', ['entity_type' => 'student', 'entity_id' => $id,
            'description' => 'Sent payment reminder ($' . $due . ')']);
        return $back->with('success', 'Payment reminder sent to ' . $name . '.');
    }

    /** Quick action: log an attendance note for a student (one session). */
    public function attendanceNote(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $student = $this->model->getDetail($id, $this->tenantId);
        if (!$student) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $back = redirect()->to(base_url('admin/students/view/' . $id));

        // V5.9.102 (B1/S4) — an attendance note always belongs to one class session:
        // the class must be one this student is actively enrolled in (in this
        // tenant), the date must be real, and an existing record for that session
        // is updated instead of a duplicate insert. All of that — plus marked_by,
        // the transaction and the concurrency lock — is NatoAttendanceModel::bulkMark().
        $classId = (int) $this->request->getPost('class_id');
        $rawDate = $this->request->getPost('date');
        $date    = ($rawDate === null || $rawDate === '') ? date('Y-m-d') : \App\Models\NatoAttendanceModel::validDate($rawDate);
        $status  = in_array($this->request->getPost('status'), ['present', 'absent', 'late', 'excused'], true)
                   ? $this->request->getPost('status') : 'present';
        $note    = mb_substr(trim((string) $this->request->getPost('note')), 0, 255);
        if ($note === '')    return $back->with('error', 'Please enter a note.');
        if ($classId <= 0)   return $back->with('error', 'Choose the class this attendance note is for.');
        if ($date === null)  return $back->with('error', 'Invalid date — use YYYY-MM-DD.');

        try {
            $result = (new \App\Models\NatoAttendanceModel())->bulkMark($this->tenantId, $classId, $date, [
                ['student_id' => $id, 'status' => $status, 'note' => $note],
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[Attendance] note save failed for student #' . $id . ': ' . $e->getMessage());
            return $back->with('error', 'The attendance note could not be saved — nothing was changed.');
        }
        if ($result['saved'] === 0) {
            return $back->with('error', 'This student is not actively enrolled in that class, so no attendance was recorded.');
        }
        $created = in_array($id, $result['created'], true);
        AuditModel::record('attendance_note', ['entity_type' => 'student', 'entity_id' => $id,
            'description' => ($created ? 'Added' : 'Updated') . ' attendance note (' . $status . ') for class #' . $classId . ' on ' . $date]);
        return $back->with('success', $created ? 'Attendance note added.'
            : 'Attendance for that class and date already existed — it was updated with this status and note.');
    }

    /** Gather the complete 360° bundle (shared by the profile + exports). */
    private function gather360(int $id): array
    {
        $student = $this->model->getDetail($id, $this->tenantId);
        if (!$student) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $profile = new \App\Models\StudentProfileModel();
        return [
            'student'     => $student,
            'enrollments' => $this->model->getEnrollments($id),
            'attendance'  => $profile->attendance($id),
            'invoices'    => $profile->invoices($id),
            'financials'  => $profile->financials($id),
            'payments'    => $profile->payments($id),
            'events'      => $profile->events($id),
            'rangas'      => $profile->rangapravesham($id),
            'documents'   => $profile->documents($id),
            'timeline'    => $profile->timeline($id),
            'performance' => (new \App\Models\PerformanceModel())->card($id),
            'promotions'  => (new \App\Services\PromotionService())->historyForStudent($id),
        ];
    }

    // ── Student 360° Export ─────────────────────────────────────────────────

    /** Excel (.xls) — multi-section workbook of the full profile. */
    public function exportExcel(int $id): \CodeIgniter\HTTP\Response
    {
        $data = $this->gather360($id);
        AuditModel::record('student_exported', [
            'entity_type' => 'user', 'entity_id' => $id, 'description' => 'Exported 360° profile to Excel',
        ]);

        $html  = view('admin/students/export_excel', $data);
        $name  = $this->exportName($data['student']) . '.xls';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->setHeader('Cache-Control', 'no-store, no-cache')
            ->setBody($html);
    }

    /** Print-optimized HTML (browser → Save as PDF). */
    public function exportPdf(int $id): string
    {
        $data = $this->gather360($id);
        AuditModel::record('student_exported', [
            'entity_type' => 'user', 'entity_id' => $id, 'description' => 'Opened 360° profile PDF view',
        ]);
        return view('admin/students/export_pdf', $data);
    }

    private function exportName(array $student): string
    {
        $base = trim(($student['uid'] ?? '') . '_' . $student['first_name'] . '_' . $student['last_name']);
        $base = preg_replace('/[^A-Za-z0-9_\-]/', '_', $base) ?: ('student_' . $student['id']);
        return 'Student360_' . trim($base, '_');
    }

    // ── Edit / Update ─────────────────────────────────────────────────────

    public function edit(int $id): string
    {
        $student = $this->model->getDetail($id, $this->tenantId);
        if (!$student) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $classModel = new ClassModel();
        return view('admin/students/form', [
            'title'   => 'Edit — ' . $student['first_name'] . ' ' . $student['last_name'],
            'student' => $student,
            'classes' => $classModel->getForSelect($this->tenantId, true),
        ]);
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $student = $this->model->getDetail($id, $this->tenantId);
        if (!$student) return redirect()->to(base_url('admin/students'));

        // V2.4.000 — DOB and Grade/Class are mandatory on every save, so an edit
        // can never leave (or re-create) an incomplete profile. Checked first, so
        // a rejected save writes nothing at all.
        if (!$this->validate($this->profileRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Student Login ID change (V2.0.012): validate + keep accounts.username in sync.
        $loginId = trim((string) $this->request->getPost('student_login_id'));
        if ($loginId !== '' && $loginId !== (string) ($student['student_login_id'] ?? '')) {
            if ($err = $this->loginIdError($loginId, $id)) {
                return redirect()->back()->withInput()->with('error', $err);
            }
        }

        $user = [
            'first_name' => $this->request->getPost('first_name'),
            'last_name'  => $this->request->getPost('last_name'),
            'phone'      => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code($this->tenantId),
            'uid'        => $this->request->getPost('uid') ?: $student['uid'],
            'status'     => $this->request->getPost('status') ?: $student['status'],
            'password'   => $this->request->getPost('password'),
        ];
        if ($loginId !== '') { $user['student_login_id'] = $loginId; }
        $profile = $this->buildProfile();

        $this->model->updateStudent($id, $user, $profile);

        // Mirror the login id onto the canonical login (nato_student_accounts.username).
        if ($loginId !== '' && $loginId !== (string) ($student['student_login_id'] ?? '')) {
            \Config\Database::connect()->table('nato_student_accounts')
                ->where('student_id', $id)->update(['username' => $loginId]);
        }

        $file = $this->request->getFile('avatar');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $this->model->uploadAvatar($id, $file);
        }

        return redirect()->to(base_url('admin/students/view/' . $id))
            ->with('success', 'Student profile updated.');
    }

    public function toggle(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $before = $this->model->getDetail($id, $this->tenantId);
        $new    = $this->model->toggleStatus($id, $this->tenantId);
        if ($new === '') {
            return redirect()->back()->with('error', 'Student not found.');
        }

        // Approving a pending registration → tell them they can now sign in.
        if ($before && $before['status'] === 'pending' && $new === 'active') {
            AuditModel::record('student_approved', ['entity_type' => 'student', 'entity_id' => $id,
                'description' => 'Approved student ' . trim($before['first_name'] . ' ' . $before['last_name'])]);
            // V2.0.012: students have no email — notify the PARENT that the account is approved.
            // V2.0.026A: now includes the Student Login ID so the parent can actually sign in.
            $studentRow = \Config\Database::connect()->table('nato_students')
                ->select('parent_email, student_login_id')->where('id', $id)->get()->getRowArray();
            $parentEmail = $studentRow['parent_email'] ?? null;
            if (!empty($parentEmail)) {
                try {
                    $brand      = \App\Libraries\EmailTemplate::brandFor($this->tenantId);
                    $studentName = trim($before['first_name'] . ' ' . $before['last_name']);
                    $portalUrl  = base_url('student/login');
                    $html = \App\Libraries\EmailTemplate::build([
                        'school'    => $brand,
                        'title'     => 'Approved!',
                        'greeting'  => 'Hi,',
                        'intro'     => 'Your child\'s registration has been approved by <strong>' . esc($brand['name']) . '</strong>.'
                            . ' Your child can now access the NATOPERA Student Portal using the Student Login ID below.',
                        'rows'      => [
                            'Student Portal'   => '<a href="' . $portalUrl . '">' . $portalUrl . '</a>',
                            'School Name'      => esc($brand['name']),
                        ],
                        'cta'       => ['label' => 'Student Portal Login', 'url' => $portalUrl],
                        // V3.3.000 — Student Name + Login ID moved into the standard
                        // identity block, which also states the registered parent
                        // email. Recipient ($parentEmail) is unchanged.
                        'identity'  => $id,
                        'preheader' => 'Your child\'s registration at ' . $brand['name'] . ' has been approved',
                    ]);
                    (new \App\Libraries\EmailService())->send($parentEmail, 'Account approved', $html, ['wrap' => false]);
                } catch (\Throwable $e) { log_message('error', 'Student approval email failed: ' . $e->getMessage()); }
            }
            // V1.2.000 — in-app "Registration approved" alert for the student (and so the parent inbox,
            // which is the union of the children's rows). In-app ONLY: the approval email above is
            // already sent to the parent, so Notifier::notifyStudent() would double-email.
            try {
                (new \App\Models\NotificationModel())->pushBulkStudents([$id], [
                    'tenant_id' => $this->tenantId, 'type' => 'enrollment', 'icon' => 'ri-user-follow-line',
                    'title'     => 'Registration approved — welcome!',
                    'body'      => 'Your registration at ' . (session()->get('tenant_name') ?: 'your school') . ' has been approved. You can now sign in to the Student Portal.',
                    'link'      => 'student/dashboard',
                ]);
            } catch (\Throwable $e) { log_message('error', 'Approval notification failed: ' . $e->getMessage()); }
            // V1.2.000 — approval celebration: parent burst now, student welcome burst on first sign-in, admin toast.
            (new \App\Services\CelebrationService())->registrationApproved(
                $this->tenantId, $id, trim($before['first_name'] . ' ' . $before['last_name']),
                (string) (session()->get('tenant_name') ?: (\App\Libraries\EmailTemplate::brandFor($this->tenantId)['name'] ?? 'your school')),
                (int) session()->get('user_id')   // this controller has no $userId property (the audit's R5 run caught the notice → 500)
            );
            return redirect()->back()->with('success', 'Student approved — they can now sign in.');
        }

        return redirect()->back()->with('success', $new === 'active' ? 'Student activated.' : 'Student deactivated.');
    }

    /**
     * "Delete Pending Registration" (V2.0.022) — permanently removes ONE
     * pending student registration. Thin controller: all safety checks and
     * the actual delete live in AdminStudentModel::deleteIfPending() (the
     * only place this logic exists), mirroring how Invoices::delete() defers
     * to InvoiceModel::deleteIfPending().
     */
    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $result = $this->model->deleteIfPending($id, $this->tenantId);
        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['msg']);
        }

        AuditModel::record('student_registration_deleted', ['entity_type' => 'student', 'entity_id' => $id,
            'description' => 'Deleted pending student registration #' . $id]);

        return redirect()->back()->with('success', $result['msg']);
    }

    // ── Registration links ────────────────────────────────────────────────

    public function regLinks(): string
    {
        // V1.2.0 — surface the school's permanent registration URL alongside the
        // generated links. Read-only: the URL is derived from the slug, so there
        // is nothing to create or store here.
        $svc       = new \App\Services\PublicSchoolService();
        $tenant    = db_connect()->table('nato_tenants')
            ->select('slug, status')->where('id', $this->tenantId)->get()->getRowArray();

        $permanentUrl     = null;
        $permanentEnabled = false;

        if (! empty($tenant['slug']) && ($tenant['status'] ?? '') === 'active') {
            $permanentEnabled = $svc->registrationEnabled($this->tenantId);
            $permanentUrl     = $svc->registrationUrl($tenant['slug']);
        }

        return view('admin/students/reg_links', [
            'title'            => 'Registration Links',
            'links'            => $this->model->getRegLinks($this->tenantId),
            'permanentUrl'     => $permanentUrl,
            'permanentEnabled' => $permanentEnabled,
        ]);
    }

    public function generateLink(): \CodeIgniter\HTTP\RedirectResponse
    {
        $label    = $this->request->getPost('label');
        $maxUses  = (int) $this->request->getPost('max_uses') ?: null;
        $expiresAt = $this->request->getPost('expires_at')
            ? date('Y-m-d 23:59:59', strtotime($this->request->getPost('expires_at')))
            : null;

        $this->model->createRegLink(
            $this->tenantId,
            (int) session()->get('user_id'),
            $label, $maxUses, $expiresAt
        );
        return redirect()->back()->with('success', 'Registration link created.');
    }

    public function revokeLink(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->model->revokeRegLink($id, $this->tenantId);
        return redirect()->back()->with('success', 'Link revoked.');
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    /**
     * Validate a Student Login ID (V2.0.012). Empty is allowed (auto-generates from
     * the student code on create). Returns an error message, or null when OK.
     * Enforces 4–30 [A-Za-z0-9_-] and uniqueness per tenant + against account usernames.
     */
    private function loginIdError(string $loginId, int $excludeStudentId = 0): ?string
    {
        if ($loginId === '') {
            return null;
        }
        if (!preg_match('/^[A-Za-z0-9_-]{4,30}$/', $loginId)) {
            return 'Login ID must be 4–30 characters using only letters, numbers, _ or -.';
        }
        $db = \Config\Database::connect();
        $dupTenant = $db->table('nato_students')->where('tenant_id', $this->tenantId)
            ->where('student_login_id', $loginId)->where('id !=', $excludeStudentId)->countAllResults();
        $dupLogin = $db->table('nato_student_accounts')->where('username', $loginId)
            ->where('student_id !=', $excludeStudentId)->countAllResults();
        return ($dupTenant > 0 || $dupLogin > 0)
            ? 'This Login ID is already in use. Please choose another one.'
            : null;
    }

    /**
     * V2.4.000 — the mandatory student-profile pair, shared by store() and
     * update() so create and edit can never drift apart.
     *   dob         → required, real calendar date, not in the future
     *   grade_level → required, and valid per valid_grade_level(): a whole number
     *                 1–50 or one of the reserved choices (V2.8.000 — College
     *                 Grad, University Grad, Housewife, Self Employed). The rule
     *                 defers to the helper, as the dob rule defers to student_age(),
     *                 so this form cannot drift from Registration, the Student
     *                 Profile, CSV Import or the Profiles Incomplete predicate.
     *
     * V2.4.002 — the dob rule gained a closure (CI 4.3+) that defers to
     * student_age(): a date the age helper cannot turn into an age — i.e. a
     * FUTURE date — is rejected here too. That makes this path agree exactly
     * with Student Registration and CSV Import, which already rejected future
     * dates, and with the Profiles Incomplete predicate. The rule is not
     * reimplemented anywhere; student_age() remains the only definition.
     *
     * A closure cannot live in a `const`, so this is a method returning the same
     * array the constant used to hold. Both callers (store + update) are
     * unchanged apart from the call.
     */
    private function profileRules(): array
    {
        return [
            'dob' => [
                'rules'  => ['required', 'valid_date[Y-m-d]',
                    static function ($value, $data, &$error): bool {
                        if (student_age($value) !== null) {
                            return true;
                        }
                        $error = 'Date of Birth cannot be in the future.';
                        return false;
                    },
                ],
                'errors' => [
                    'required'   => 'Date of Birth is required.',
                    'valid_date' => 'Enter a valid Date of Birth.',
                ],
            ],
            'grade_level' => [
                'rules'  => ['required',
                    static function ($value, $data, &$error): bool {
                        if (valid_grade_level($value)) {
                            return true;
                        }
                        $error = 'Please select a valid Grade / Class.';
                        return false;
                    },
                ],
                'errors' => [
                    'required' => 'Grade / Class is required.',
                ],
            ],
        ];
    }

    private function buildProfile(): array
    {
        return [
            'dob'              => $this->request->getPost('dob')          ?: null,
            // V2.4.000 — Grade / Class (1–50, or a reserved choice). Already validated by profileRules()
            // on both create and update; null-guarded so any other caller cannot
            // write an out-of-range value.
            'grade_level'      => valid_grade_level($this->request->getPost('grade_level'))
                                      ? (int) $this->request->getPost('grade_level') : null,
            'gender'           => $this->request->getPost('gender')        ?: null,
            'blood_group'      => $this->request->getPost('blood_group')   ?: null,
            'address'          => $this->request->getPost('address'),
            'city'             => $this->request->getPost('city'),
            'parent_name'      => $this->request->getPost('parent_name'),
            'parent_email'     => $this->request->getPost('parent_email'),
            'parent_phone'     => $this->request->getPost('parent_phone'),
            'parent_phone_country_code'      => $this->request->getPost('parent_phone_country_code') ?: default_country_code($this->tenantId),
            'emergency_contact'=> $this->request->getPost('emergency_contact'),
            'emergency_contact_country_code' => $this->request->getPost('emergency_contact_country_code') ?: default_country_code($this->tenantId),
        ];
    }
}
