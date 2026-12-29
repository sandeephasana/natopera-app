<?php

namespace App\Controllers\Teacher;

use App\Controllers\BaseController;
use App\Models\TeacherModel;
use App\Models\ClassModel;
use App\Models\ProgressNoteModel;
use App\Models\PerformanceModel;
use App\Models\StudentGoalModel;
use App\Models\StudentAchievementModel;

class Dashboard extends BaseController
{
    private TeacherModel $teacherModel;
    private ClassModel   $classModel;
    private int          $userId;
    private int          $tenantId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['teacher', 'asst_teacher'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->teacherModel = new TeacherModel();
        $this->classModel   = new ClassModel();
        $this->userId       = (int) session()->get('user_id');
        $this->tenantId     = (int) session()->get('tenant_id');
    }

    public function index(): string
    {
        $month = (int) date('m');
        $year  = (int) date('Y');

        // V5.9.000 — "My Classes" = classes whose DERIVED lifecycle is active
        // (ClassService, as the Classes page shows them; finished terms no longer
        // count). "Students" = DISTINCT students on the teacher's roster (the page
        // the KPI opens) instead of summing class sizes (a student in two classes
        // was counted twice).
        $schedule  = $this->teacherModel->getSchedule($this->userId);
        $classSvc  = new \App\Services\ClassService();
        $myClasses = count(array_filter($schedule, static fn ($c) => $classSvc->deriveStatus($c) === \App\Services\ClassService::ACTIVE));
        $myStudents = count(array_unique(array_map('intval', array_column($this->teacherModel->roster($this->userId), 'student_id'))));

        return view('teacher/dashboard', [
            'title'       => 'My Dashboard',
            'myClassCount'   => $myClasses,
            'myStudentCount' => $myStudents,
            'todayClasses'=> $this->teacherModel->getTodayClasses($this->userId),
            'schedule'    => $schedule,
            'attSummary'  => $this->teacherModel->getAttendanceSummaryForTeacher($this->userId, $month, $year),
            'recentNotes' => (new ProgressNoteModel())->recentByTeacher($this->userId, 6),
            'month'       => $month,
            'year'        => $year,
        ]);
    }

    /** Roster across the teacher's classes — Student Notes + Performance Tracking. */
    public function students(): string
    {
        $roster  = $this->teacherModel->roster($this->userId);
        $summary = (new ProgressNoteModel())->summaryForStudents(array_map('intval', array_column($roster, 'student_id')));
        foreach ($roster as &$r) {
            // att_present = present + late, att_total = sessions minus excused (MetricRules)
            $r['att_pct'] = (int) $r['att_total'] > 0 ? (int) round($r['att_present'] / $r['att_total'] * 100) : null;
            $r['note_summary'] = $summary[(int) $r['student_id']] ?? ['notes' => 0, 'avg_rating' => null, 'last_note' => null];
        }
        unset($r);

        return view('teacher/students', [
            'title'   => 'My Students',
            'roster'  => $roster,
            'classes' => $this->teacherModel->getSchedule($this->userId),
            'types'   => ProgressNoteModel::TYPES,
        ]);
    }

    /** View one student's notes + add form (only students the teacher teaches). */
    public function studentNotes(int $studentId): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->teacherModel->teachesStudent($this->userId, $studentId)) {
            return redirect()->to(base_url('teacher/students'))->with('error', 'That student is not in your classes.');
        }
        $student = (new \App\Models\StudentModel())->getStudentById($studentId);
        $perf    = new PerformanceModel();
        $tid     = $this->tenantId;
        return view('teacher/student_notes', [
            'title'        => 'Notes — ' . trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')),
            'student'      => $student,
            'notes'        => (new ProgressNoteModel())->forStudent($studentId),
            'classes'      => $this->teacherModel->getSchedule($this->userId),
            'types'        => ProgressNoteModel::TYPES,
            'reviews'      => $perf->reviews($studentId),
            'latest'       => $perf->latest($studentId),
            'goals'        => (new StudentGoalModel())->forStudent($studentId, $tid),
            'achievements' => (new StudentAchievementModel())->forStudent($studentId, $tid),
            'presets'      => StudentAchievementModel::PRESETS,
        ]);
    }

    /** Save a performance scorecard (teacher must teach the student). */
    public function saveReview(): \CodeIgniter\HTTP\RedirectResponse
    {
        $sid = (int) $this->request->getPost('student_id');
        if (!$this->teacherModel->teachesStudent($this->userId, $sid)) {
            return redirect()->back()->with('error', 'That student is not in your classes.');
        }
        $id = (new PerformanceModel())->addReview([
            'tenant_id'    => $this->tenantId, 'student_id' => $sid,
            'class_id'     => (int) $this->request->getPost('class_id') ?: null,
            'teacher_id'   => $this->userId, 'author_name' => trim((string) session()->get('user_name')) ?: 'Teacher',
            'scale'        => (int) $this->request->getPost('scale'),
            'period_label' => trim((string) $this->request->getPost('period_label')),
            'comments'     => trim((string) $this->request->getPost('comments')),
            'strengths'    => trim((string) $this->request->getPost('strengths')),
            'improvements' => trim((string) $this->request->getPost('improvements')),
        ], (array) $this->request->getPost('score'));

        $latest = (new PerformanceModel())->latest($sid);
        (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, $sid, [
            'type' => 'general', 'icon' => 'ri-medal-line',
            'title' => 'New performance review',
            'body'  => 'Your teacher posted a performance review — overall score ' . ($latest['overall_pct'] ?? 0) . '%.',
            'link'  => 'student/dashboard',
        ]);
        return redirect()->to(base_url('teacher/students/' . $sid))->with('success', 'Performance review saved.');
    }

    /** Create a progress note (teacher must teach the student). */
    public function addNote(): \CodeIgniter\HTTP\RedirectResponse
    {
        $studentId = (int) $this->request->getPost('student_id');
        if (!$this->teacherModel->teachesStudent($this->userId, $studentId)) {
            return redirect()->back()->with('error', 'That student is not in your classes.');
        }
        $body = trim((string) $this->request->getPost('body'));
        if ($body === '') {
            return redirect()->back()->with('error', 'Please write a note.');
        }
        $type   = $this->request->getPost('note_type');
        $type   = array_key_exists($type, ProgressNoteModel::TYPES) ? $type : 'feedback';
        $rating = (int) $this->request->getPost('rating');

        (new ProgressNoteModel())->add([
            'tenant_id'   => $this->tenantId,
            'student_id'  => $studentId,
            'class_id'    => (int) $this->request->getPost('class_id') ?: null,
            'teacher_id'  => $this->userId,
            'author_name' => trim((string) session()->get('user_name')) ?: 'Teacher',
            'note_type'   => $type,
            'title'       => trim((string) $this->request->getPost('title')) ?: null,
            'body'        => $body,
            'rating'      => ($rating >= 1 && $rating <= 5) ? $rating : null,
            'shared'      => $this->request->getPost('shared') !== null ? 1 : 0,
        ]);

        // Notify the student (+ parent via BCC) when the note is shared.
        if ($this->request->getPost('shared') !== null) {
            (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, $studentId, [
                'type'  => 'general', 'icon' => 'ri-feedback-line',
                'title' => 'New teacher ' . strtolower(ProgressNoteModel::TYPES[$type]),
                'body'  => mb_strimwidth($body, 0, 160, '…'),
                'link'  => 'student/dashboard',
            ]);
        }
        return redirect()->back()->with('success', 'Note saved.');
    }

    /** Add a goal for a student (teacher must teach the student). */
    public function addGoal(): \CodeIgniter\HTTP\RedirectResponse
    {
        $sId = (int) $this->request->getPost('student_id');
        if (!$this->teacherModel->teachesStudent($this->userId, $sId)) {
            return redirect()->back()->with('error', 'That student is not in your classes.');
        }
        $title = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            return redirect()->back()->with('error', 'Goal title is required.');
        }
        (new StudentGoalModel())->add([
            'tenant_id'   => $this->tenantId,
            'student_id'  => $sId,
            'class_id'    => (int) $this->request->getPost('class_id') ?: null,
            'set_by'      => $this->userId,
            'set_by_name' => trim((string) session()->get('user_name')) ?: 'Teacher',
            'title'       => $title,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'target_date' => $this->request->getPost('target_date') ?: null,
        ]);
        (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, $sId, [
            'type'  => 'general', 'icon' => 'ri-flag-line',
            'title' => 'New goal set by your teacher',
            'body'  => $title,
            'link'  => 'student/report-card',
        ]);
        return redirect()->to(base_url('teacher/students/' . $sId))->with('success', 'Goal added.');
    }

    /** Update a goal's status (teacher must be the one who set it). */
    public function updateGoal(int $goalId): \CodeIgniter\HTTP\RedirectResponse
    {
        $sId = (int) $this->request->getPost('student_id');
        if (!$sId || !$this->teacherModel->teachesStudent($this->userId, $sId)) {
            return redirect()->to(base_url('teacher/students'))->with('error', 'Access denied.');
        }
        $status = $this->request->getPost('status');
        (new StudentGoalModel())->updateStatus($goalId, $status, $this->userId);
        return redirect()->to(base_url('teacher/students/' . $sId))->with('success', 'Goal updated.');
    }

    /** Award an achievement badge to a student (teacher must teach the student). */
    public function addAchievement(): \CodeIgniter\HTTP\RedirectResponse
    {
        $sId = (int) $this->request->getPost('student_id');
        if (!$this->teacherModel->teachesStudent($this->userId, $sId)) {
            return redirect()->back()->with('error', 'That student is not in your classes.');
        }
        $title = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            return redirect()->back()->with('error', 'Achievement title is required.');
        }
        $am = new StudentAchievementModel();
        if ($am->recentlyAwarded($sId, $this->tenantId, $title)) {
            return redirect()->to(base_url('teacher/students/' . $sId))
                ->with('error', '"' . $title . '" was already awarded to this student within the last 7 days.');
        }
        $achievementId = $am->award([
            'tenant_id'       => $this->tenantId,
            'student_id'      => $sId,
            'awarded_by'      => $this->userId,
            'awarded_by_name' => trim((string) session()->get('user_name')) ?: 'Teacher',
            'title'           => $title,
            'description'     => trim((string) $this->request->getPost('description')) ?: null,
            'badge_icon'      => $this->request->getPost('badge_icon') ?: 'ri-award-line',
            'badge_color'     => $this->request->getPost('badge_color') ?: '#0ea5e9',
            'awarded_date'    => $this->request->getPost('awarded_date') ?: date('Y-m-d'),
        ]);
        (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, $sId, [
            'type'  => 'general', 'icon' => 'ri-trophy-line',
            'title' => 'You earned an achievement: ' . $title,
            'body'  => 'Awarded by your teacher. Keep up the great work!',
            'link'  => 'student/report-card',
        ]);
        // V1.2.000 — achievement burst for the student + parents (engagement).
        (new \App\Services\CelebrationService())->achievementAwarded(
            $this->tenantId, $sId, $achievementId, $title,
            $this->request->getPost('badge_icon') ?: 'ri-award-line', $this->request->getPost('badge_color') ?: '#0ea5e9',
            trim((string) session()->get('user_name')) ?: 'your teacher'
        );
        return redirect()->to(base_url('teacher/students/' . $sId))->with('success', 'Achievement awarded!');
    }

    public function profile(): string
    {
        $teacher = $this->teacherModel->getDetail($this->userId, $this->tenantId);
        return view('teacher/profile', ['title' => 'My Profile', 'teacher' => $teacher]);
    }

    public function updateProfile(): \CodeIgniter\HTTP\RedirectResponse
    {
        $user = [
            'first_name' => $this->request->getPost('first_name'),
            'last_name'  => $this->request->getPost('last_name'),
            'phone'      => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code($this->tenantId),
            'password'   => $this->request->getPost('password'),
        ];
        $profile = [
            'bio'               => $this->request->getPost('bio'),
            'specialization'    => $this->request->getPost('specialization'),
            'city'              => $this->request->getPost('city'),
            'emergency_contact' => $this->request->getPost('emergency_contact'),
        ];
        $this->teacherModel->updateTeacher($this->userId, $user, $profile);

        $file = $this->request->getFile('avatar');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newAvatar = $this->teacherModel->uploadAvatar($this->userId, $file);
            session()->set('user_avatar', $newAvatar);
        }

        return redirect()->back()->with('success', 'Profile updated.');
    }

    public function classes(): string
    {
        return view('teacher/classes', [
            'title'   => 'My Classes',
            'classes' => $this->teacherModel->getSchedule($this->userId),
        ]);
    }
}
