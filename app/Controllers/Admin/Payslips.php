<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Payslip;
use App\Models\Employee;

class Payslips extends BaseController
{
    private $payslipModel;
    private $employeeModel;
    private $notificationModel;

    public function __construct()
    {
        $this->payslipModel = new Payslip();
        $this->employeeModel = new Employee();
        $this->notificationModel = new \App\Models\Notification();
    }

    public function index()
    {
        if (!has_permission('payslips_view')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $monthFilter = $this->request->getGet('month');
        
        // Default to latest month if no filter provided
        if (empty($monthFilter)) {
            $monthFilter = $this->payslipModel->getLatestMonthYear();
        }

        $page = (int)($this->request->getGet('page') ?? 1);
        $perPage = 50;
        $offset = ($page - 1) * $perPage;

        $total = $this->payslipModel->getPayslipsCount($monthFilter);
        $payslips = $this->payslipModel->getAllPayslips($monthFilter, $perPage, $offset);
        
        // Manual Pager configuration
        $pager = \Config\Services::pager();
        $pager->makeLinks($page, $perPage, $total, 'default_full');

        $data = [
            'employees' => $this->employeeModel->getAllEmployees('active'),
            'payslips' => $payslips,
            'filterYearMonth' => $monthFilter,
            'pager' => $pager
        ];
        return view('admin/payslips', $data);
    }

    public function upload()
    {
        if (!has_permission('payslips_add')) {
            return redirect()->to('admin/payslips')->with('error', 'Access Denied');
        }

        $employeeId = $this->request->getPost('employee_id');
        $monthYear = $this->request->getPost('month_year');
        $file = $this->request->getFile('payslip_file');

        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newName = $file->getRandomName();
            $file->move(FCPATH . 'uploads/payslips', $newName);
            
            // Adjust path logic depending on where 'uploads' is expected to be served from
            // Current legacy code used __DIR__ . '/../../uploads/payslips/'
            // CI4 public folder is usually the root for uploads unless customized.
            // Using standard CI4 logic here.
            
            $this->payslipModel->upload($employeeId, $newName, $monthYear, session()->get('user_id'));
            
            // NOTIFICATION (Only for Employees, not Admins)
            $emp = $this->employeeModel->getEmployeeById($employeeId);
            $userModel = new \App\Models\User();
            $isAdmin = $userModel->getAdminByEmail($emp['empEmail']);
            
            if (!$isAdmin) {
                $this->notificationModel->createNotification(
                    $employeeId,
                    'payslip',
                    "New payslip uploaded for " . $monthYear,
                    'employee/payslips'
                );
            }

            return redirect()->to('admin/payslips')->with('success', 'Payslip uploaded successfully');
        } else {
             return redirect()->to('admin/payslips')->with('error', 'Failed to upload payslip');
        }
    }

    public function bulkUpload()
    {
        if (!has_permission('payslips_add')) {
            return redirect()->to('admin/payslips')->with('error', 'Access Denied');
        }

        $monthYear = $this->request->getPost('month_year');
        $files = $this->request->getFiles();

        if (empty($files['bulk_payslips'])) {
            return redirect()->to('admin/payslips')->with('error', 'No files selected');
        }

        $successCount = 0;
        $errorCount = 0;
        $errors = [];

        foreach ($files['bulk_payslips'] as $file) {
            if ($file->isValid() && !$file->hasMoved()) {
                $originalName = $file->getClientName();
                $filename = pathinfo($originalName, PATHINFO_FILENAME);
                $parts = preg_split('/[_\.]/', $filename);
                $empCode = $parts[0];

                $employee = $this->employeeModel->getEmployeeByCode($empCode);

                if ($employee) {
                    // Check duplicate
                    if ($this->payslipModel->checkExists($employee['id'], $monthYear)) {
                        $errorCount++;
                        $errors[] = "Duplicate for $empCode ($originalName)";
                        continue;
                    }

                    $newName = $file->getRandomName();
                    $file->move(FCPATH . 'uploads/payslips', $newName);
                    

                    $this->payslipModel->upload($employee['id'], $newName, $monthYear, session()->get('user_id'));
                    
                    // NOTIFICATION (Only for Employees)
                    $userModel = new \App\Models\User();
                    $isAdmin = $userModel->getAdminByEmail($employee['empEmail']);

                    if (!$isAdmin) {
                        $this->notificationModel->createNotification(
                            $employee['id'],
                            'payslip',
                            "New payslip uploaded for " . $monthYear,
                            'employee/payslips'
                        );
                    }
                    
                    $successCount++;
                } else {
                    $errorCount++;
                    $errors[] = "Employee not found: $empCode ($originalName)";
                }
            } else {
                $errorCount++;
                $errors[] = "Invalid file: " . $file->getErrorString();
            }
        }

        if ($errorCount > 0) {
            $msg = "$successCount uploaded. Errors: " . implode(', ', $errors);
            return redirect()->to('admin/payslips')->with('error', $msg);
        }

        return redirect()->to('admin/payslips')->with('success', "$successCount payslips uploaded successfully");
    }

    public function manual()
    {
        if (!has_permission('payslips_add')) {
            return redirect()->to('admin/payslips')->with('error', 'Access Denied');
        }

        $data = [
            'employees' => $this->employeeModel->getAllEmployees('active')
        ];
        return view('admin/payslips_manual', $data);
    }

    public function processManual()
    {
        if (!has_permission('payslips_add')) {
            return redirect()->to('admin/payslips')->with('error', 'Access Denied');
        }

        $monthYear = $this->request->getPost('month_year');
        $files = $this->request->getFiles();
        
        // files['payslip_files'] will be an array keyed by employee_id if configured correctly in view
        // e.g. <input name="payslip_files[123]">
        
        // CI4 handles array file uploads differently. 
        // We need to iterate carefully.
        
        $count = 0;
        $skipped = 0;
        $invalid = 0;
        $duplicates = 0;
        
        if($files && isset($files['payslip_files'])) {
            foreach($files['payslip_files'] as $empId => $file) {
                // If no file selected for this employee, skip it
                if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($file->isValid() && !$file->hasMoved()) {
                    // Check duplicate
                    if ($this->payslipModel->checkExists($empId, $monthYear)) {
                        $duplicates++;
                        $skipped++;
                        continue;
                    }

                    $newName = $file->getRandomName();
                    $file->move(FCPATH . 'uploads/payslips', $newName);
                    
                    $this->payslipModel->upload($empId, $newName, $monthYear, session()->get('user_id'));
                    
                    // NOTIFICATION (Only for Employees)
                    $emp = $this->employeeModel->getEmployeeById($empId);
                    $userModel = new \App\Models\User();
                    $isAdmin = $userModel->getAdminByEmail($emp['empEmail']);
                    
                    if (!$isAdmin) {
                        $this->notificationModel->createNotification(
                            $empId,
                            'payslip',
                            "New payslip uploaded for " . $monthYear,
                            'employee/payslips'
                        );
                    }
                    
                    $count++;
                } else {
                    $invalid++;
                    $skipped++;
                }
            }
        }
        
        $msg = "$count payslips uploaded via manual assignment.";
        if ($skipped > 0) {
            $msg .= " ($skipped skipped: $duplicates duplicates, $invalid invalid)";
        }

        if ($count === 0 && ($invalid > 0 || $duplicates > 0)) {
            return redirect()->to('admin/payslips')->with('error', $msg);
        }
        
        return redirect()->to('admin/payslips')->with('success', $msg);
    }
}
