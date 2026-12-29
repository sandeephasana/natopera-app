<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Overtime as OvertimeModel;
use App\Models\Employee;

class Overtime extends BaseController
{
    private $overtimeModel;
    private $employeeModel;

    public function __construct()
    {
        $this->overtimeModel = new OvertimeModel();
        $this->employeeModel = new \App\Models\Employee();
    }

    public function index()
    {
        if (!has_permission('overtime_view')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $status = $this->request->getGet('status');
        $employeeId = $this->request->getGet('employee_id');
        $month = $this->request->getGet('month');

        $filters = [
            'status' => $status,
            'employee_id' => $employeeId,
            'month' => $month
        ];
        
        $requests = $this->overtimeModel->getAllRequests($filters);
        
        // Calculate Total Hours Sum
        $totalHours = 0;
        foreach ($requests as $req) {
            // Only count Approved or all? User said "Total Sum", usually implied 'Approved' for payout, but let's sum displayed to reflect filter.
            // If filter is specific status, summation is clear. If all, maybe just show all or distinct.
            // Let me sum up ALL displayed rows for now as "Total Hours in List".
            // Actually, for "Working Hours" usually means approved. But I will label it "Total Hours (Filtered)".
            $totalHours += $req['ot_hours'];
        }

        $employees = $this->employeeModel->getActiveEmployees();

        $data = [
            'requests' => $requests,
            'pending_count' => count($this->overtimeModel->getAllRequests(['status' => 'pending'])),
            'employees' => $employees,
            'filters' => $filters,
            'total_hours' => number_format($totalHours, 2)
        ];
        
        return view('admin/overtime/index', $data);
    }

    public function updateStatus()
    {
        if (!has_permission('overtime_fullaccess')) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        $id = $this->request->getPost('id');
        $status = $this->request->getPost('status'); // approved / rejected
        $remarks = $this->request->getPost('admin_remarks');
        $adminId = session()->get('user_id');

        if (!in_array($status, ['approved', 'rejected'])) {
            return redirect()->back()->with('error', 'Invalid status.');
        }

        $this->overtimeModel->updateStatus($id, $status, $adminId, $remarks);
        
        return redirect()->back()->with('message', 'Overtime request ' . ucfirst($status) . ' successfully.');
    }
}
