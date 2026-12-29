<?php

namespace App\Controllers\Teacher;

use App\Controllers\BaseController;
use App\Models\NatoAttendanceModel;
use App\Models\TeacherModel;

class Attendance extends BaseController
{
    private NatoAttendanceModel $attModel;
    private TeacherModel        $teacherModel;
    private int                 $userId;
    private int                 $tenantId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['teacher', 'asst_teacher'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->attModel     = new NatoAttendanceModel();
        $this->teacherModel = new TeacherModel();
        $this->userId       = (int) session()->get('user_id');
        $this->tenantId     = (int) session()->get('tenant_id');
    }

    // ── Class list — pick a class to mark attendance ──────────────────────

    public function index(): string
    {
        $classes = $this->teacherModel->getSchedule($this->userId);

        return view('teacher/attendance/index', [
            'title'   => 'Mark Attendance',
            'classes' => $classes,
        ]);
    }

    // ── Bulk mark form for one class + date ───────────────────────────────

    // V5.9.101 — returns a redirect for a foreign class / malformed date, so the
    // declared type must allow it (a bare `string` made that path a TypeError).
    public function mark(int $classId): string|\CodeIgniter\HTTP\RedirectResponse
    {
        // Verify teacher owns this class
        $class = \Config\Database::connect()->table('nato_classes')
            ->where('id', $classId)
            ->where(\App\Services\ClassTeacherService::teachesSql($this->userId, 'nato_classes'), null, false)   // V5.7.000: any class-team member
            ->where('tenant_id', $this->tenantId)
            ->get()->getRowArray();

        if (!$class) {
            return redirect()->to(base_url('teacher/attendance'))
                ->with('error', 'Class not found or access denied.');
        }

        // V5.9.101 (S1) — no date means today; a malformed date is refused.
        $raw  = $this->request->getGet('date');
        $date = ($raw === null || $raw === '') ? date('Y-m-d') : NatoAttendanceModel::validDate($raw);
        if ($date === null) {
            return redirect()->to(base_url('teacher/attendance/mark/' . $classId))
                ->with('error', 'Invalid date — use YYYY-MM-DD.');
        }
        $roster  = $this->attModel->getClassRoster($classId, $this->tenantId, $date);
        $dates   = $this->attModel->getMarkedDates($classId);
        $month   = (int) date('m', strtotime($date));
        $year    = (int) date('Y', strtotime($date));
        $stats   = $this->attModel->getClassStats($classId, $month, $year);

        return view('teacher/attendance/mark', [
            'title'   => 'Mark Attendance — ' . $class['name'],
            'class'   => $class,
            'roster'  => $roster,
            'date'    => $date,
            'dates'   => $dates,
            'stats'   => $stats,
            'month'   => $month,
            'year'    => $year,
        ]);
    }

    // ── Save bulk attendance ──────────────────────────────────────────────

    public function save(): \CodeIgniter\HTTP\RedirectResponse
    {
        $classId = (int) $this->request->getPost('class_id');
        $date    = NatoAttendanceModel::validDate($this->request->getPost('date'));   // V5.9.101 (S1): null if malformed

        // Verify teacher owns this class
        $class = \Config\Database::connect()->table('nato_classes')
            ->where('id', $classId)
            ->where(\App\Services\ClassTeacherService::teachesSql($this->userId, 'nato_classes'), null, false)   // V5.7.000: any class-team member
            ->where('tenant_id', $this->tenantId)
            ->get()->getRowArray();

        if (!$class || !$date) {
            return redirect()->back()->with('error', 'Invalid class or date.');
        }

        $statuses = $this->request->getPost('status') ?? [];
        $notes    = $this->request->getPost('note')   ?? [];
        // V5.9.101 (S3) — any posted enrollment_id is ignored: bulkMark() derives it
        // from the class's verified active enrollment.

        $records = [];
        foreach ((array) $statuses as $studentId => $status) {
            $records[] = [
                'student_id' => (int) $studentId,
                'status'     => $status,
                'note'       => $notes[$studentId] ?? null,
            ];
        }

        // V5.9.101 (S2) — students without an active enrollment in THIS class of
        // THIS tenant are skipped inside bulkMark(), never written.
        // V5.9.102 (T1) — bulkMark() is one transaction: on any error nothing is saved.
        try {
            $result = $this->attModel->bulkMark($this->tenantId, $classId, $date, $records);
        } catch (\Throwable $e) {
            log_message('error', '[Attendance] teacher save failed for class #' . $classId . ' on ' . $date . ': ' . $e->getMessage());
            return redirect()->back()->with('error', 'Attendance could not be saved — nothing was changed. Please try again.');
        }

        // V5.8.500 — teacher saves are audited like admin saves (same wording,
        // so the activity feed and the SQL 83 backfill read them the same way).
        \App\Models\AuditModel::record('attendance_changed', [
            'entity_type' => 'attendance',
            'entity_id'   => $classId,
            'description' => $result['saved'] . ' record(s) saved for class #' . $classId . ' on ' . $date,
        ]);

        return redirect()->to(base_url('teacher/attendance/mark/' . $classId . '?date=' . $date))
            ->with('success', 'Attendance saved for ' . date('d M Y', strtotime($date)) . '.'
                . ($result['skipped'] ? ' ' . count($result['skipped']) . ' student(s) skipped — not enrolled in this class.' : ''));
    }
}
