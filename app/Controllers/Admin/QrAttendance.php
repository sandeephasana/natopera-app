<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ClassModel;
use App\Models\NatoAttendanceModel;
use App\Models\TeacherModel;

/**
 * QR Attendance — quick check-in by scanning a student's QR code.
 * Each student's QR encodes their student_code; staff/teachers select a class +
 * date, scan, and the student is marked present (must be enrolled in that class).
 */
class QrAttendance extends BaseController
{
    private string $role;
    private int $tenantId;
    private int $userId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'staff', 'teacher', 'asst_teacher'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');
    }

    public function index(): string
    {
        // Teachers see only their classes; admins/staff see all active classes.
        $classes = in_array($this->role, ['teacher', 'asst_teacher'], true)
            ? (new TeacherModel())->getSchedule($this->userId)
            : (new ClassModel())->getForTenant($this->tenantId, ['status' => 'active']);

        return view('admin/qr_attendance', [
            'title'   => 'QR Attendance',
            'classes' => $classes,
        ]);
    }

    /** AJAX: check a scanned student into a class for a date. */
    public function checkin(): \CodeIgniter\HTTP\Response
    {
        $classId = (int) $this->request->getPost('class_id');
        $rawDate = $this->request->getPost('date');
        $date    = ($rawDate === null || $rawDate === '') ? date('Y-m-d') : NatoAttendanceModel::validDate($rawDate);   // V5.9.102
        $code    = trim((string) $this->request->getPost('code'));
        $code    = preg_replace('/^NATO:/i', '', $code);

        if (!$classId || $code === '') {
            return $this->json(false, 'Pick a class and scan a code.');
        }
        if ($date === null) {
            return $this->json(false, 'Invalid date — use YYYY-MM-DD.');
        }

        $class = (new ClassModel())->getDetail($classId, $this->tenantId);
        if (!$class) {
            return $this->json(false, 'Class not found.');
        }
        if (in_array($this->role, ['teacher', 'asst_teacher'], true) && ! (new \App\Services\ClassTeacherService())->isOnTeam($classId, $this->userId)) {   // V5.7.000
            return $this->json(false, 'That class is not yours.');
        }

        $db = \Config\Database::connect();
        $student = $db->table('nato_students')
            ->select("id, CONCAT(first_name,' ',last_name) AS name, student_code, photo")
            ->where('tenant_id', $this->tenantId)->where('status', 'active')
            ->groupStart()->where('student_code', $code)->orWhere('id', is_numeric($code) ? (int) $code : 0)->groupEnd()
            ->get()->getRowArray();
        if (!$student) {
            return $this->json(false, 'Student not recognised.');
        }

        $enr = $db->table('nato_enrollments')
            ->select('id')->where('student_id', $student['id'])->where('class_id', $classId)->where('status', 'active')
            ->get()->getRowArray();
        if (!$enr) {
            return $this->json(false, $student['name'] . ' is not enrolled in this class.', ['name' => $student['name']]);
        }

        $existing = $db->table('nato_attendance')
            ->where('class_id', $classId)->where('student_id', $student['id'])->where('attended_date', $date)
            ->get()->getRowArray();
        $extra = [
            'name'    => $student['name'],
            'code'    => $student['student_code'],
            'photo'   => (!empty($student['photo']) && is_file(FCPATH . $student['photo'])) ? base_url($student['photo']) : null,
        ];

        // V5.9.102 (B3) — a scan never silently overwrites what staff recorded:
        //  • present / late  → already checked in; nothing is written (the note stays).
        //  • excused         → left as excused; staff change it on the roster if needed.
        //  • absent          → becomes present; an existing note is kept.
        //  • no record       → created as present with the note "QR check-in".
        if ($existing && in_array($existing['status'], ['present', 'late'], true)) {
            return $this->json(true, $student['name'] . ' was already marked ' . $existing['status'] . '.', $extra + ['already' => true]);
        }
        if ($existing && $existing['status'] === 'excused') {
            return $this->json(true, $student['name'] . ' is marked excused for this date — not changed. Update it on the attendance roster if they attended.', $extra + ['already' => true]);
        }

        $keepNote = $existing && trim((string) $existing['note']) !== '';
        try {
            (new NatoAttendanceModel())->upsert($this->tenantId, (int) $student['id'], $classId, null, $date, 'present', $keepNote ? null : 'QR check-in');
        } catch (\Throwable $e) {
            log_message('error', '[Attendance] QR check-in failed for student #' . $student['id'] . ': ' . $e->getMessage());
            return $this->json(false, 'Check-in could not be saved — please scan again.', $extra);
        }

        return $this->json(true, $student['name'] . ' checked in ✓', $extra + ['already' => false]);
    }

    private function json(bool $ok, string $msg, array $extra = []): \CodeIgniter\HTTP\Response
    {
        return $this->response->setJSON(array_merge(['ok' => $ok, 'msg' => $msg], $extra));
    }
}
