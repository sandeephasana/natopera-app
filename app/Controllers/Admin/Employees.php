<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Employee;

class Employees extends BaseController
{
    private $employeeModel;

    public function __construct()
    {
        $this->employeeModel = new Employee();
        $this->documentModel = new \App\Models\EmployeeDocument();
    }

    public function index()
    {
        if (!has_permission('employees_view') && !has_permission('employees_approve') && !has_permission('employees_active') && !has_permission('employees_deactivate')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $status = $this->request->getGet('status');
        $role = $this->request->getGet('role');
        $search = $this->request->getGet('search');

        // Need Team Model
        $teamModel = new \App\Models\Team(); // Ensure this exists

        $data = [
            'employees' => $this->employeeModel->getEmployeesCustom($status, $role, $search, 0), // 0 for no limit
            // 'pager' => $this->employeeModel->pager, // Not needed for DataTables
            'teams' => $teamModel->getAllTeams(),
            'pendingCount' => $this->employeeModel->getPendingCount()
        ];

        return view('admin/employees', $data);
    }

    public function view($id)
    {
        if (!has_permission('manage_employee')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $employee = $this->employeeModel->getEmployeeById($id);
        
        if (!$employee) {
            return redirect()->to('admin/employees')->with('error', 'Employee not found');
        }

        $documents = $this->documentModel->getDocuments($id);
        
        $data = [
            'title' => 'Employee Details',
            'employee' => $employee,
            'documents' => $documents
        ];
        
        return view('admin/employees/view', $data);
    }

    public function updateTeam()
    {
        if (!has_permission('manage_employee')) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        $employeeId = $this->request->getPost('employee_id');
        $teamId = $this->request->getPost('team_id');
        
        $this->employeeModel->updateTeam($employeeId, $teamId);
        
        return redirect()->back()->with('success', 'Employee team updated successfully.');
    }

    public function toggleStatus()
    {
        $id = $this->request->getPost('employee_id');
        if (!$id) {
             return redirect()->to('admin/employees')->with('error', 'Employee ID is missing');
        }

        // Fetch user to determine direction
        $user = $this->employeeModel->getEmployeeById($id);
        if (!$user) {
             return redirect()->to('admin/employees')->with('error', 'Employee not found');
        }

        $targetStatusValue = ($user['empStatus'] == '1') ? '0' : '1';
        $targetStatusLabel = ($targetStatusValue == '1') ? 'active' : 'inactive';
        
        if ($targetStatusValue == '1' && !has_permission('employees_active')) {
             return redirect()->to('admin/employees')->with('error', 'Access Denied: You cannot activate employees.');
        }
        if ($targetStatusValue == '0' && !has_permission('employees_deactivate')) {
             return redirect()->to('admin/employees')->with('error', 'Access Denied: You cannot deactivate employees.');
        }

        $this->employeeModel->updateStatus($id, $targetStatusLabel);

        // When deactivating: purge remember-me tokens so the employee cannot
        // bypass the session check by auto-logging in via a stored cookie.
        if ($targetStatusValue === '0') {
            $loginTokenModel = new \App\Models\LoginToken();
            $loginTokenModel->deleteUserTokens($id, 'employee');
        }

        return redirect()->to('admin/employees')->with('success', 'Employee status updated successfully.');
    }

    public function create()
    {
         // Assuming fullaccess is required since no explicit create permission was listed
         if (!has_permission('employees_fullaccess')) {
             return redirect()->to('admin/employees')->with('error', 'Access Denied');
         }
         return view('admin/employees/create');
    }

    public function ajaxGetNextCode() {
         $prefix = $this->request->getGet('prefix');
         if (!$prefix) {
             return $this->response->setJSON(['success' => false, 'message' => 'Prefix required']);
         }
         
         $code = $this->employeeModel->getNextCode($prefix);
         return $this->response->setJSON(['success' => true, 'code' => $code]);
    }

    public function approve()
    {
        if (!has_permission('employees_approve')) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        $id = $this->request->getPost('employee_id');
        $data = [
            'empEmail' => $this->request->getPost('empEmail'),
            'password' => $this->request->getPost('password'),
            'empCode' => $this->request->getPost('empCode'),
            'empDesignation' => $this->request->getPost('empDesignation'),
            'emCpostToCompany' => $this->request->getPost('emCpostToCompany'),
        ];
        
        $this->employeeModel->approveEmployee($id, $data);
        
        return redirect()->back()->with('success', 'Employee approved and activated successfully.');
    }

    public function uploadDocument()
    {
        if (!has_permission('manage_employee')) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        $employeeId = $this->request->getPost('employee_id');
        $docName = $this->request->getPost('document_name'); // User provided name
        
        $file = $this->request->getFile('document_file');
        
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newName = $file->getRandomName();
            $file->move(FCPATH . 'uploads/documents', $newName);
            
            // Construct relative path
            $filePath = 'uploads/documents/' . $newName;
            
            // Add to dynamic documents table
            $this->documentModel->addDocument($employeeId, $docName, $filePath);
            
            return redirect()->back()->with('success', 'Document uploaded successfully.');
        }
        
        return redirect()->back()->with('error', 'Failed to upload document.');
    }

    public function deleteDocument()
    {
        if (!has_permission('manage_employee')) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        $id = $this->request->getPost('document_id');
        if ($this->documentModel->deleteDocument($id)) {
            return redirect()->back()->with('success', 'Document deleted successfully.');
        }
        return redirect()->back()->with('error', 'Failed to delete document.');
    }

    public function updateExitDetails()
    {
        if (!has_permission('manage_employee')) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        $employeeId = $this->request->getPost('employee_id');
        $data = [
            'last_working_day' => $this->request->getPost('last_working_day'),
            'exit_notes' => $this->request->getPost('exit_notes')
        ];
        
        // Handle empty date
        if (empty($data['last_working_day'])) {
            $data['last_working_day'] = null;
        }

        $this->employeeModel->updateProfile($employeeId, $data);
        
        return redirect()->back()->with('success', 'Exit details updated successfully.');
    }
}
