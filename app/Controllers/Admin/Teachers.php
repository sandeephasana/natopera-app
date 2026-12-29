<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\TeacherModel;
use App\Models\AuditModel;

class Teachers extends BaseController
{
    private TeacherModel $model;
    private int $tenantId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model    = new TeacherModel();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function index()
    {
        // status=archived switches to the archived roster (E013.1 §6) — the only
        // place archived teachers are visible, and where Restore is offered.
        $archived = $this->request->getGet('status') === 'archived';

        // "Select all" wants every id in the current scope (§1), not just the page.
        if ($this->request->getGet('ids_only')) {
            return $this->response->setJSON(['ids' => $this->model->idsForTenant($this->tenantId, $archived)]);
        }

        // The toolbar only offers what BulkOperationService would actually run, so
        // role checks and feature flags stay in one place.
        $bulk = new \App\Services\BulkOperationService($this->tenantId, (string) session()->get('user_role'));

        // V5.7.007 — active class names per teacher (lead or team member) for the list.
        $teacherClasses = [];
        foreach (\Config\Database::connect()->query(
            'SELECT x.user_id, c.id, c.name FROM (
                 SELECT c.id AS class_id, c.teacher_id AS user_id FROM nato_classes c WHERE c.tenant_id = ? AND c.teacher_id IS NOT NULL
                 UNION SELECT ct.class_id, ct.user_id FROM nato_class_teachers ct WHERE ct.tenant_id = ?
             ) x JOIN nato_classes c ON c.id = x.class_id AND c.status = "active"
             ORDER BY c.name', [$this->tenantId, $this->tenantId])->getResultArray() as $r) {
            $teacherClasses[(int) $r['user_id']][] = ['id' => (int) $r['id'], 'name' => $r['name']];
        }

        return view('admin/teachers/index', [
            'title'    => 'Teachers',
            'teachers' => $this->model->getForTenant($this->tenantId, $archived),
            'distinctStudents' => $this->model->distinctStudentsTaught($this->tenantId, $archived),   // V5.9.000
            'teacherClasses' => $teacherClasses,
            'canDelete'      => $this->canDelete(),
            'archived' => $archived,
            // ── Productivity Toolbar config (partials/productivity_toolbar) ──
            // Passed from here, not assigned in the view: CI4's $this->include()
            // renders the partial with the CONTROLLER's data array.
            'ptEntity'      => 'teacher',
            'ptOperations'  => $bulk->availableForEntity('teacher'),
            'ptArchived'    => $archived,
            'ptBaseUrl'     => base_url('admin/teachers'),
            'ptImportUrl'   => base_url('admin/import'),
            // E013.4 §3 — Batch Communication from the teacher list. No saved views
            // here: the list has no filters to save.
            'ptBatchScopes' => (new \App\Services\BatchCommunicationService(
                                   $this->tenantId, (int) session()->get('user_id'), (string) session()->get('user_role')))
                                   ->availableScopes(),
            // E013.5 §3 — links to the Teacher Weekly Summary schedule; only
            // shown to whoever can actually manage it.
            'ptScheduledOps' => (new \App\Services\ScheduledOperationService(
                                    $this->tenantId, (string) session()->get('user_role')))
                                    ->canManage(),
        ]);
    }

    public function create(): string
    {
        return view('admin/teachers/form', [
            'title'   => 'Add Staff',
            'teacher' => null,
            'profile' => null,
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'first_name' => 'required|min_length[2]',
            'email'      => 'required|valid_email',
            'password'   => 'required|min_length[8]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $gate = (new \App\Libraries\PlanLimitService())->canCreate($this->tenantId, 'teachers');
        if (!$gate['allowed']) {
            return redirect()->back()->withInput()->with('error', $gate['reason']);
        }

        [$roleVal, $designation] = $this->resolveRole($this->request->getPost('role'), 'teacher');
        $user = [
            'tenant_id'  => $this->tenantId,
            'role'       => $roleVal,
            'designation'=> $designation,
            'first_name' => $this->request->getPost('first_name'),
            'last_name'  => $this->request->getPost('last_name'),
            'email'      => $this->request->getPost('email'),
            'password'   => $this->request->getPost('password'),
            'phone'      => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code($this->tenantId),
            'status'     => $this->request->getPost('status') ?: 'active',
        ];
        $profile = $this->buildProfile();

        $id = $this->model->createTeacher($user, $profile);

        $file = $this->request->getFile('avatar');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $this->model->uploadAvatar($id, $file);
        }

        // Welcome email with login details (branded; no-op until Brevo is configured).
        if (filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            $brand = \App\Libraries\EmailTemplate::brandFor($this->tenantId);
            $html  = \App\Libraries\EmailTemplate::build([
                'school'    => $brand,
                'title'     => 'Your teacher account is ready',
                'greeting'  => 'Hi ' . $user['first_name'] . ',',
                'intro'     => 'A teacher account has been created for you at <strong>' . esc($brand['name']) . '</strong>. Use the details below to sign in.',
                'rows'      => [
                    'Portal'   => '<a href="' . base_url('teacher/login') . '">' . base_url('teacher/login') . '</a>',
                    'Email'    => esc($user['email']),
                    'Password' => esc($user['password']),
                ],
                'cta'       => ['label' => 'Go to Teacher Portal', 'url' => base_url('teacher/login')],
                'note'      => 'For your security, please change your password after the first sign-in.',
                'preheader' => 'Your ' . $brand['name'] . ' teacher login details',
            ]);
            try { (new \App\Libraries\EmailService())->send($user['email'], 'Your teacher account — ' . $brand['name'], $html, ['wrap' => false]); }
            catch (\Throwable $e) { log_message('error', 'Teacher welcome email failed: ' . $e->getMessage()); }
        }

        return redirect()->to(base_url('admin/teachers/view/' . $id))
            ->with('success', 'Teacher added successfully.');
    }

    /**
     * V4.1.000 — send (re)generated login credentials to a teacher.
     *
     * Reuses the existing stack end to end: teachers authenticate with
     * email + password against nato_users (Auth::teacherLoginProcess →
     * NatoUserModel::authenticate → password_verify), so this only rewrites
     * nato_users.password with password_hash(PASSWORD_DEFAULT) — the same
     * mechanism createTeacher() already uses. Email goes through the existing
     * EmailTemplate + EmailService (Brevo); no new auth or mail system.
     *
     * ORDER MATTERS: the mail is sent BEFORE the new hash is stored, and the
     * hash is only written when send() reports success. EmailService::send()
     * returns false when Brevo is unconfigured, so without this the admin could
     * silently invalidate a teacher's password with no way to deliver the new
     * one. The old password keeps working until the new one is actually sent.
     */
    public function sendCredentials(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $back = base_url('admin/teachers');

        // Tenant-scoped resolve — a forged id from another school finds nothing.
        $teacher = $this->model->getDetail($id, $this->tenantId);
        if (!$teacher) {
            return redirect()->to($back)->with('error', 'Teacher not found.');
        }

        // Teachers log in with their email, so an address is mandatory. The edit
        // form makes email read-only once set, so only a MISSING one is accepted
        // from the request — an existing address is never overwritten from here.
        $stored = trim((string) ($teacher['email'] ?? ''));
        $posted = trim((string) $this->request->getPost('email'));
        $email  = $stored !== '' ? $stored : $posted;

        if ($email === '') {
            return redirect()->to($back)->with('error', 'Email address is required to send login credentials.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to($back)->with('error', 'Enter a valid email address to send login credentials.');
        }

        // Refuse up-front when mail is unavailable, so nothing is changed.
        $mailer = new \App\Libraries\EmailService();
        if (!$mailer->isConfigured()) {
            return redirect()->to($back)->with('error',
                'Email is not configured, so credentials cannot be sent. Nothing was changed.');
        }

        // Temporary password — cryptographically random, never fixed, never logged.
        $temp  = $this->generateTempPassword();
        $brand = \App\Libraries\EmailTemplate::brandFor($this->tenantId);
        $name  = trim(($teacher['first_name'] ?? '') . ' ' . ($teacher['last_name'] ?? '')) ?: 'there';
        $login = base_url('teacher/login');

        $html = \App\Libraries\EmailTemplate::build([
            'school'    => $brand,
            'title'     => 'Teacher Login Credentials',
            'greeting'  => 'Hello ' . esc($name) . ',',
            'intro'     => 'Your ' . esc($brand['name']) . ' teacher account has been created/reset. Use the details below to sign in.',
            'rows'      => [
                'Login URL'          => '<a href="' . $login . '">' . $login . '</a>',
                'Username'           => esc($email),
                'Temporary Password' => esc($temp),
            ],
            'cta'       => ['label' => 'Go to Teacher Portal', 'url' => $login],
            'note'      => 'Please log in and change your password after signing in.',
            'preheader' => 'Your ' . $brand['name'] . ' teacher login details',
        ]);

        try {
            $sent = $mailer->send($email, 'Teacher Login Credentials — ' . $brand['name'], $html, ['wrap' => false]);
        } catch (\Throwable $e) {
            // Deliberately logs the failure reason only — never the password.
            log_message('error', 'Teacher credential email failed for user #' . $id . ': ' . $e->getMessage());
            $sent = false;
        }

        if (!$sent) {
            return redirect()->to($back)->with('error',
                'Could not send the email, so the password was left unchanged. Please try again.');
        }

        // Delivered — now commit the new hash (and the email, if it was missing).
        $update = ['password' => password_hash($temp, PASSWORD_DEFAULT)];
        if ($stored === '') {
            $update['email'] = $email;
        }
        \Config\Database::connect()->table('nato_users')
            ->where('id', $id)->where('tenant_id', $this->tenantId)
            ->update($update);

        // Audit records WHO and WHEN — never the credential itself.
        \App\Models\AuditModel::record('teacher_credentials_sent', [
            'entity_type' => 'user', 'entity_id' => $id,
            'description' => 'Login credentials sent to ' . $email . ' (temporary password reset)',
        ]);

        return redirect()->to($back)->with('success', 'Login credentials sent successfully to ' . $email . '.');
    }

    /**
     * Cryptographically secure temporary password: 12 chars from an
     * unambiguous alphabet (no O/0/I/l), guaranteed to contain an upper, a
     * lower, a digit and a symbol. random_int() is CSPRNG-backed.
     */
    private function generateTempPassword(): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digit = '23456789';
        $sym   = '!@#$%*?';
        $all   = $upper . $lower . $digit . $sym;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digit[random_int(0, strlen($digit) - 1)],
            $sym[random_int(0, strlen($sym) - 1)],
        ];
        for ($i = count($chars); $i < 12; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        // Fisher-Yates so the guaranteed characters aren't always in front.
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }

    public function view(int $id): string
    {
        $teacher = $this->model->getDetail($id, $this->tenantId);
        if (!$teacher) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        return view('admin/teachers/view', [
            'title'    => $teacher['first_name'] . ' ' . $teacher['last_name'],
            'teacher'  => $teacher,
            'schedule' => $this->model->getSchedule($id),
            'canDelete'=> $this->canDelete(),   // V5.7.009 — profile ⋮ menu
            'isSelf'   => (int) session()->get('user_id') === $id,
            // V5.7.016 — Assign class picker: active classes this person is not on yet.
            'canAssign'       => $this->canManageClasses(),
            'assignClasses'   => $this->canManageClasses() ? $this->assignableClasses($id) : [],
        ]);
    }

    // ── V5.7.016 — assign / remove a class from the teacher profile ──────────

    /** POST admin/teachers/assign-class/{id}  (class_id) */
    public function assignClass(int $id)
    {
        return $this->changeClass($id, true);
    }

    /** POST admin/teachers/remove-class/{id}  (class_id) — the class itself is kept. */
    public function removeClass(int $id)
    {
        return $this->changeClass($id, false);
    }

    private function changeClass(int $id, bool $add)
    {
        $done = function (bool $ok, string $msg) {
            if ($this->request->isAJAX()) {
                if ($ok) session()->setFlashdata('success', $msg);
                return $this->response->setJSON(['ok' => $ok, 'msg' => $msg, 'csrf' => csrf_hash()]);
            }
            return redirect()->back()->with($ok ? 'success' : 'error', $msg);
        };
        if (!$this->canManageClasses()) {
            return $done(false, 'Only school admins and staff can change class assignments.');
        }
        $teacher = $this->model->getDetail($id, $this->tenantId);
        if (!$teacher) {
            return $done(false, 'Teacher not found.');
        }
        $classId = (int) $this->request->getPost('class_id');
        $class   = \Config\Database::connect()->table('nato_classes')->select('id, name')
            ->where('id', $classId)->where('tenant_id', $this->tenantId)->get()->getRowArray();
        if (!$class) {
            return $done(false, 'Class not found.');
        }

        $svc  = new \App\Services\ClassTeacherService();
        $name = trim($teacher['first_name'] . ' ' . $teacher['last_name']);
        $r    = $add ? $svc->addMember($classId, $this->tenantId, $id) : $svc->removeMember($classId, $this->tenantId, $id);
        if (!$r['ok']) {
            return $done(false, $r['msg'] ?: 'Could not change the class team.');
        }

        $leadName = null;
        if (!empty($r['lead_id'])) {
            $l = \Config\Database::connect()->table('nato_users')->select('first_name, last_name')
                ->where('id', (int) $r['lead_id'])->get()->getRowArray();
            $leadName = $l ? trim($l['first_name'] . ' ' . $l['last_name']) : null;
        }
        AuditModel::record('class_team_changed', ['entity_type' => 'class', 'entity_id' => $classId,
            'description' => ($add ? 'Added ' : 'Removed ') . $name . ($add ? ' to' : ' from') . ' the teaching team (from the teacher profile).']);

        if ($add) {
            return $done(true, $name . ' was assigned to "' . $class['name'] . '".');
        }
        return $done(true, $name . ' was removed from "' . $class['name'] . '". '
            . ($leadName ? $leadName . ' is now the main teacher for this class.' : 'The class has no teacher now — assign one from the class page.'));
    }

    private function canManageClasses(): bool
    {
        return in_array(session()->get('user_role'), ['school_admin', 'affiliate_admin', 'staff'], true);
    }

    /** Active classes of this school the person is not on yet (for the picker). */
    private function assignableClasses(int $userId): array
    {
        return \Config\Database::connect()->table('nato_classes c')
            ->select('c.id, c.name, c.schedule_day, c.start_time, c.end_time, s.name AS semester_name, l.name AS location_name,
                      TRIM(CONCAT(COALESCE(t.first_name,""), " ", COALESCE(t.last_name,""))) AS lead_name,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id AND e.status = "active") AS enrolled')
            ->join('nato_semesters s', 's.id = c.semester_id', 'left')
            ->join('nato_locations l', 'l.id = c.location_id', 'left')
            ->join('nato_users t', 't.id = c.teacher_id', 'left')
            ->where('c.tenant_id', $this->tenantId)
            ->where('c.status', 'active')
            ->where('c.archived_at IS NULL', null, false)
            ->where(\App\Services\ClassService::semesterOpenSql('c'), null, false)   // V5.9.623
            // COALESCE: teacher_id NULL makes the test NULL, and NOT NULL would hide every class without a teacher
            ->where('NOT COALESCE(' . \App\Services\ClassTeacherService::teachesSql($userId) . ', 0)', null, false)
            ->orderBy('s.start_date', 'DESC')->orderBy('c.name', 'ASC')
            ->get()->getResultArray();
    }

    public function edit(int $id): string
    {
        $teacher = $this->model->getDetail($id, $this->tenantId);
        if (!$teacher) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        return view('admin/teachers/form', [
            'title'   => 'Edit — ' . $teacher['first_name'] . ' ' . $teacher['last_name'],
            'teacher' => $teacher,
            'profile' => $teacher,
        ]);
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $teacher = $this->model->getDetail($id, $this->tenantId);
        if (!$teacher) return redirect()->to(base_url('admin/teachers'));

        [$updRole, $updDesignation] = $this->resolveRole(
            $this->request->getPost('role'), $teacher['role'], $teacher['designation'] ?? null);
        $user = [
            'first_name' => $this->request->getPost('first_name'),
            'last_name'  => $this->request->getPost('last_name'),
            'phone'      => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code($this->tenantId),
            'role'       => $updRole,
            'designation'=> $updDesignation,
            'status'     => $this->request->getPost('status') ?: $teacher['status'],
            'password'   => $this->request->getPost('password'),
        ];
        $profile = $this->buildProfile();

        $this->model->updateTeacher($id, $user, $profile);

        $file = $this->request->getFile('avatar');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $this->model->uploadAvatar($id, $file);
        }

        return redirect()->to(base_url('admin/teachers/view/' . $id))
            ->with('success', 'Teacher profile updated.');
    }

    public function toggle(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $new = $this->model->toggleStatus($id, $this->tenantId);
        $msg = $new === 'active' ? 'Teacher reactivated.' : 'Teacher deactivated.';
        return redirect()->back()->with('success', $msg);
    }

    /**
     * V4.0.000 — resolve the Role dropdown into the stored role + designation.
     *
     * "Class Leader" is a job TITLE, not a permission level: a class leader has
     * exactly the same access as an assistant teacher. Storing the role as
     * asst_teacher means every gate, query, dropdown and report that enumerates
     * ['teacher','asst_teacher'] (50 files) keeps working untouched, instead of
     * each one having to remember a third value.
     *
     * An unrecognised or missing value never escalates: it falls back to the
     * caller's current role AND keeps the current designation, so a malformed
     * post can neither grant admin rights nor silently strip someone's title.
     *
     * @return array{0:string,1:?string}  [role, designation]
     */
    /** V5.7.007 — what deleting this teacher would touch (JSON for the confirm dialog). */
    public function deleteImpact(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (! $this->canDelete()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Only school admins can delete teachers.']);
        }
        $impact = (new \App\Services\TeacherDeletionService($this->tenantId))->impact($id);
        if (! $impact['teacher']) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Teacher not found.']);
        }
        if ($id === (int) session()->get('user_id')) {
            return $this->response->setJSON(['ok' => false, 'message' => 'You cannot delete your own account.']);
        }
        $t = $impact['teacher'];
        return $this->response->setJSON([
            'ok'      => true,
            'name'    => trim($t['first_name'] . ' ' . $t['last_name']),
            'classes' => $impact['classes'],
        ]);
    }

    /** V5.7.007 — permanently delete a teacher (after the confirm dialog). */
    public function delete(int $id)
    {
        if (! $this->canDelete()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Only school admins can delete teachers.']);
        }
        $res = (new \App\Services\TeacherDeletionService($this->tenantId))
            ->delete($id, (int) session()->get('user_id'), $this->request->getPost('remove_from_classes') === '1');

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($res + ['csrf' => csrf_hash()]);
        }
        return redirect()->to(base_url('admin/teachers'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    private function canDelete(): bool
    {
        return in_array(session()->get('user_role'), ['school_admin', 'affiliate_admin'], true);
    }

    private function resolveRole(?string $choice, string $fallback = 'teacher', ?string $fallbackDesignation = null): array
    {
        $choice = trim((string) $choice);
        if ($choice === 'class_leader') {
            return ['asst_teacher', 'Class Leader'];
        }
        if (in_array($choice, ['teacher', 'asst_teacher'], true)) {
            return [$choice, null];
        }
        return [$fallback, $fallbackDesignation];
    }

    private function buildProfile(): array
    {
        return [
            'specialization'  => $this->request->getPost('specialization'),
            'experience_years'=> $this->request->getPost('experience_years') ?: null,
            'bio'             => $this->request->getPost('bio'),
            'dob'             => $this->request->getPost('dob') ?: null,
            'gender'          => $this->request->getPost('gender') ?: null,
            'city'            => $this->request->getPost('city'),
            'address'         => $this->request->getPost('address'),
            'certifications'  => $this->request->getPost('certifications'),
            'emergency_contact' => $this->request->getPost('emergency_contact'),
        ];
    }
}
