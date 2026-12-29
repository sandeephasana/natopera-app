<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Attendance as AttendanceModel;
use App\Models\Employee;

class Attendance extends BaseController
{
    private $attendanceModel;
    private $employeeModel;

    public function __construct()
    {
        $this->attendanceModel = new AttendanceModel();
        $this->employeeModel = new Employee();
    }

    public function reports()
    {
        $month = $this->request->getGet('month') ?? date('m');
        $year = $this->request->getGet('year') ?? date('Y');
        $employeeId = $this->request->getGet('employee_id');

        $data = [
            'reports' => $this->attendanceModel->getMonthlyReport($month, $year, $employeeId),
            'stats' => $this->attendanceModel->getLateStats($month, $year, $employeeId),
            'employees' => $this->employeeModel->getAllEmployees('active'),
            'holidays' => (new \App\Models\Holiday())->getHolidays($month, $year),
            'selectedMonth' => $month,
            'selectedYear' => $year,
            'selectedEmployee' => $employeeId
        ];
        
        return view('admin/attendance_reports', $data);
    }
    
    public function updateStatus()
    {
        $id = $this->request->getPost('id');
        $status = $this->request->getPost('status');
        $remarks = $this->request->getPost('admin_remarks');
        $adminId = session()->get('user_id');
        
        if ($id && in_array($status, ['Approved', 'Rejected'])) {
            $this->attendanceModel->updateStatus($id, $status, $adminId, $remarks);
            return redirect()->back()->with('success', 'Late login status updated.');
        }
        
        return redirect()->back()->with('error', 'Invalid action.');
    }
}
