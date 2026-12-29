<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Leave;

class Leaves extends BaseController
{
    private $notificationModel;

    public function __construct()
    {
        $this->leaveModel = new Leave();
        $this->employeeModel = new \App\Models\Employee();
        $this->notificationModel = new \App\Models\Notification();
    }

    public function index()
    {
        if (!has_permission('leave_view') && !has_permission('leave_approve') && !has_permission('leave_adjust') && !has_permission('leave_adjust_balance') && !has_permission('leave_fullaccess')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $status = $this->request->getGet('status');
        $fromDate = $this->request->getGet('from_date');
        $toDate = $this->request->getGet('to_date');
        $logModel = new \App\Models\LeaveLog();
        
        $data = [
            'leaves' => $this->leaveModel->getAllLeaves($status, $fromDate, $toDate),
            'employees' => $this->employeeModel->getActiveEmployees(), // For dropdown
            'logs' => $logModel->getAllLogs(), // New Log Data
            'currentStatus' => $status,
            'fromDate' => $fromDate,
            'toDate' => $toDate
        ];
        return view('admin/leaves', $data);
    }

    public function updateStatus()
    {
        if (!has_permission('leave_approve')) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        $leaveId = $this->request->getPost('leave_id');
        $newStatus = $this->request->getPost('status') ?? 'pending';
        $userId = session()->get('user_id');

        $leave = $this->leaveModel->getLeaveById($leaveId);
        if (!$leave) {
            return redirect()->back()->with('error', 'Leave not found');
        }

        $oldStatus = $leave['status'];
        
        // Use stored Paid Days for balance operations
        $paidDays = $leave['paid_days'];
        
        if ($newStatus === 'approved' && $oldStatus !== 'approved') {
            // Deduct Balance (Paid portion only)
             if ($paidDays > 0) {
                $this->leaveModel->updateBalance($leave['employee_id'], $paidDays, $leave['leave_type']);
             }
             
             // NOTIFICATION
             $this->notificationModel->createNotification(
                 $leave['employee_id'],
                 'leave',
                 "Your leave request for " . date('M d', strtotime($leave['from_date'])) . " has been APPROVED.",
                 'employee/leaves'
             );

        } elseif ($newStatus === 'rejected' && $oldStatus === 'approved') {
            // Restore Balance (Paid portion only)
             if ($paidDays > 0) {
                $this->leaveModel->restoreBalance($leave['employee_id'], $paidDays, $leave['leave_type']);
             }
             
             // NOTIFICATION
             $this->notificationModel->createNotification(
                 $leave['employee_id'],
                 'leave',
                 "Your leave request for " . date('M d', strtotime($leave['from_date'])) . " has been REJECTED.",
                 'employee/leaves'
             );

        } elseif ($newStatus === 'rejected' && $oldStatus !== 'rejected') {
             // Just rejected (no balance restore needed if not previously approved)
             // NOTIFICATION
             $this->notificationModel->createNotification(
                 $leave['employee_id'],
                 'leave',
                 "Your leave request for " . date('M d', strtotime($leave['from_date'])) . " has been REJECTED.",
                 'employee/leaves'
             );

        } elseif ($newStatus === 'pending' && $oldStatus === 'approved') {
             // Admin moved back to pending? Restore.
             if ($paidDays > 0) {
                $this->leaveModel->restoreBalance($leave['employee_id'], $paidDays, $leave['leave_type']);
             }
        }
        
        $this->leaveModel->updateStatus($leaveId, $newStatus, $userId);
        
        return redirect()->to('admin/leaves')->with('success', 'Leave request updated');
    }

    public function adjust() {
        if (!has_permission('leave_adjust_balance')) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        $employeeId = $this->request->getPost('employee_id');
        $type = $this->request->getPost('adjustment_type'); // credit/debit
        $days = $this->request->getPost('days');
        $reason = $this->request->getPost('reason');
        $adminId = session()->get('user_id');
        
        if (!$employeeId || !$type || !$days || !$reason) {
            return redirect()->back()->with('error', 'All fields are required for adjustment.');
        }
        
        $this->leaveModel->adjustBalance($employeeId, $days, $type, $reason, $adminId);
        
        return redirect()->back()->with('message', 'Leave balance adjusted successfully.');
    }

    public function delete($id)
    {
        if (!has_permission('leave_fullaccess')) {
            return redirect()->to('admin/leaves')->with('error', 'Access Denied');
        }
        $leave = $this->leaveModel->getLeaveById($id);
        if ($leave) {
            if ($leave['status'] === 'approved') {
                $paidDays = $leave['paid_days'];
                if ($paidDays > 0) {
                    $this->leaveModel->restoreBalance($leave['employee_id'], $paidDays, $leave['leave_type']);
                }
            }
            $this->leaveModel->deleteLeave($id);
            return redirect()->to('admin/leaves')->with('success', 'Leave request deleted successfully');
        }
        return redirect()->to('admin/leaves')->with('error', 'Leave not found');
    }
}
