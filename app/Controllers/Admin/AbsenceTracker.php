<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\NatoAttendanceModel;

class AbsenceTracker extends BaseController
{
    private NatoAttendanceModel $attModel;
    private int                 $tenantId;
    private int                 $userId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->attModel = new NatoAttendanceModel();
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');
    }

    // ── Main tracker dashboard ────────────────────────────────────────────

    public function index(): string
    {
        $date  = $this->request->getGet('date') ?: date('Y-m-d');
        $month = (int) ($this->request->getGet('month') ?: date('m'));
        $year  = (int) ($this->request->getGet('year')  ?: date('Y'));

        return view('admin/absence/index', [
            'title'       => 'Absence Tracker',
            'absentToday' => $this->attModel->getAbsentToday($this->tenantId, $date),
            'consecutive' => $this->attModel->getConsecutiveAbsences($this->tenantId, 3),
            'atRisk'      => $this->attModel->getAtRiskStudents($this->tenantId),   // MetricRules AT_RISK_* defaults (same list as the dashboard)
            'monthly'     => $this->attModel->getMonthlyAbsenceSummary($this->tenantId, $month, $year),
            'date'        => $date,
            'month'       => $month,
            'year'        => $year,
        ]);
    }

    // ── Per-student absence detail ────────────────────────────────────────

    public function student(int $studentId): string
    {
        $student = \Config\Database::connect()
            ->table('nato_students u')
            ->select('u.id, CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.photo AS avatar, u.student_code AS uid, u.student_login_id,
                      u.parent_name, u.parent_phone, u.parent_email')
            ->where('u.id', $studentId)
            ->where('u.tenant_id', $this->tenantId)
            ->get()->getRowArray();

        if (!$student) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        return view('admin/absence/student', [
            'title'     => 'Absences — ' . $student['student_name'],
            'student'   => $student,
            'absences'  => $this->attModel->getStudentAbsenceHistory($studentId, $this->tenantId, 50),
            'notifLog'  => $this->attModel->getNotificationHistory($studentId, $this->tenantId),
        ]);
    }

    // ── Log notification (AJAX or form POST) ─────────────────────────────

    public function notify(): \CodeIgniter\HTTP\RedirectResponse
    {
        $studentId = (int)   $this->request->getPost('student_id');
        $classId   = (int)   $this->request->getPost('class_id')   ?: null;
        $date      =         $this->request->getPost('absence_date') ?: date('Y-m-d');
        $method    =         $this->request->getPost('method')      ?: 'manual';
        $message   =         $this->request->getPost('message');

        $this->attModel->logNotification(
            $this->tenantId, $studentId, $classId ?: null,
            $date, $this->userId, $method, $message
        );

        // Redirect back to the student detail if the notification was for a specific student,
        // otherwise back to the main tracker. Never use a POST-supplied redirect path.
        $returnUrl = $studentId
            ? base_url('admin/absence-tracker/student/' . $studentId)
            : base_url('admin/absence-tracker');

        return redirect()->to($returnUrl)
            ->with('success', 'Notification logged successfully.');
    }
}
