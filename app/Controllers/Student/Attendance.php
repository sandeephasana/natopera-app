<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\StudentModel;

class Attendance extends BaseController
{
    private StudentModel $studentModel;

    public function __construct()
    {
        $this->studentModel = new StudentModel();
    }

    public function index(): string
    {
        $userId = (int) session()->get('user_id');
        $filter = $this->request->getGet('month') ?: date('Y-m');
        [$year, $month] = array_map('intval', explode('-', $filter));

        $history = $this->studentModel->getAttendanceHistory($userId, $month, $year);
        $summary = $this->studentModel->getAttendanceSummary($userId, $month, $year);

        return view('student/attendance', [
            'title'       => 'My Attendance',
            'history'     => $history,
            'summary'     => $summary,
            'filterMonth' => $filter,
        ]);
    }
}
