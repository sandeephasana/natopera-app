<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Project;
use App\Models\Employee;
use App\Models\ProjectEmployee;
use App\Models\ProjectExpenditureModel;

class Projects extends BaseController
{
    private $projectModel;
    private $employeeModel;
    private $projectEmployeeModel;
    private $expenditureModel;

    public function __construct()
    {
        $this->projectModel = new Project();
        $this->employeeModel = new Employee();
        $this->projectEmployeeModel = new ProjectEmployee();
        $this->expenditureModel = new ProjectExpenditureModel();
    }

    public function index()
    {
        if (!has_permission('projects_view') && !has_permission('projects_summary') && !has_permission('create_project') && !has_permission('assign_project')) {
             if (!has_permission('projects_view') && !has_permission('projects_summary')) {
                 return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
             }
        }

        $search = $this->request->getGet('search') ?? '';
        $projects = $this->projectModel->getProjectsPaginated(0, 1, $search);
        $statusCounts = $this->projectModel->getStatusCounts();

        $data = [
            'projects'     => $projects,
            'employees'    => $this->employeeModel->getActiveEmployees(),
            'search'       => $search,
            'statusCounts' => $statusCounts,
        ];
        return view('admin/projects', $data);
    }

    public function new()
    {
        if (!has_permission('projects_create')) {
            return redirect()->to('admin/projects')->with('error', 'Access Denied');
        }
        return view('admin/projects/create');
    }

    public function store()
    {
        if (!has_permission('projects_create')) {
             return redirect()->to('admin/projects')->with('error', 'Access Denied');
        }

        $name        = $this->request->getPost('name');
        $type        = $this->request->getPost('type') ?? 'Tech';
        $description = $this->request->getPost('description');
        $status      = $this->request->getPost('status') ?? 'active';
        $client      = $this->request->getPost('client') ?: null;
        $startDate   = $this->request->getPost('start_date') ?: null;
        $createdBy   = session()->get('user_id');

        if ($this->projectModel->create($name, $type, $description, $createdBy, $status, $client, $startDate)) {
            return redirect()->to('admin/projects')->with('success', 'Project created successfully.');
        } else {
            return redirect()->back()->with('error', 'Failed to create project.');
        }
    }

    public function edit(int $id)
    {
        if (!has_permission('projects_create')) {
            return redirect()->to('admin/projects')->with('error', 'Access Denied');
        }
        $project = $this->projectModel->getProjectById($id);
        if (!$project) {
            return redirect()->to('admin/projects')->with('error', 'Project not found.');
        }
        return view('admin/projects/edit', ['project' => $project]);
    }

    public function update(int $id)
    {
        if (!has_permission('projects_create')) {
            return redirect()->to('admin/projects')->with('error', 'Access Denied');
        }

        $data = [
            'name'        => $this->request->getPost('name'),
            'client'      => $this->request->getPost('client') ?: null,
            'type'        => $this->request->getPost('type') ?? 'Tech',
            'description' => $this->request->getPost('description'),
            'start_date'  => $this->request->getPost('start_date') ?: null,
            'status'      => $this->request->getPost('status'),
        ];

        if ($this->projectModel->updateProject($id, $data)) {
            return redirect()->to('admin/projects')->with('success', 'Project updated successfully.');
        } else {
            return redirect()->back()->with('error', 'Failed to update project.');
        }
    }

    public function delete(int $id)
    {
        if (!has_permission('projects_create')) {
            return redirect()->to('admin/projects')->with('error', 'Access Denied');
        }

        $returnFilter = $this->request->getGet('return_filter');
        $returnPage   = (int) $this->request->getGet('return_page');
        $params = [];
        if ($returnFilter !== null) {
            $params['filter'] = $returnFilter;
        }
        if ($returnPage > 0) {
            $params['page'] = $returnPage;
        }
        $returnUrl = 'admin/projects' . (!empty($params) ? '?' . http_build_query($params) : '');

        $project = $this->projectModel->getProjectById($id);
        if (!$project) {
            return redirect()->to($returnUrl)->with('error', 'Project not found.');
        }

        if ($this->projectModel->hasLinkedData($id)) {
            return redirect()->to($returnUrl)->with('error', 'Cannot delete "' . $project['name'] . '" — it has linked reports or tasks. Mark it as Completed instead.');
        }

        if ($this->projectModel->deleteProject($id)) {
            return redirect()->to($returnUrl)->with('success', 'Project "' . $project['name'] . '" deleted successfully.');
        }
        return redirect()->to($returnUrl)->with('error', 'Failed to delete project.');
    }

    public function deleteMultiple()
    {
        if (!has_permission('projects_create')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Access Denied.']);
        }

        $ids = $this->request->getPost('ids');
        if (empty($ids) || !is_array($ids)) {
            return $this->response->setJSON(['success' => false, 'message' => 'No projects selected.']);
        }

        $deleted = [];
        $skipped = [];

        foreach ($ids as $rawId) {
            $id = (int) $rawId;
            if (!$id) continue;

            $project = $this->projectModel->getProjectById($id);
            if (!$project) {
                continue;
            }

            if ($this->projectModel->hasLinkedData($id)) {
                $skipped[] = $project['name'];
                continue;
            }

            if ($this->projectModel->deleteProject($id)) {
                $deleted[] = $id;
            }
        }

        $msg = count($deleted) . ' project(s) deleted successfully.';
        if (!empty($skipped)) {
            $msg .= ' ' . count($skipped) . ' skipped (have linked reports or tasks): ' . implode(', ', $skipped) . '.';
        }

        return $this->response->setJSON([
            'success' => !empty($deleted),
            'deleted' => $deleted,
            'skipped' => $skipped,
            'message' => $msg,
        ]);
    }

    public function updateStatusAjax()
    {
        $projectId = (int) $this->request->getPost('project_id');
        $status    = $this->request->getPost('status');
        $allowed   = ['active', 'on_hold', 'completed'];

        if (!$projectId || !in_array($status, $allowed)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid data.']);
        }

        if ($this->projectModel->updateStatus($projectId, $status)) {
            return $this->response->setJSON(['success' => true, 'message' => 'Status updated.']);
        }
        return $this->response->setJSON(['success' => false, 'message' => 'Failed to update status.']);
    }

    public function assignAjax()
    {
        if (!has_permission('projects_assign')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Access Denied']);
        }
        
        $projectId = $this->request->getPost('project_id');
        $employeeIds = $this->request->getPost('employee_ids'); // Array

        if (!$projectId || empty($employeeIds)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid data provided.']);
        }

        $count = 0;
        foreach ($employeeIds as $empId) {
            if ($this->projectEmployeeModel->assign($projectId, $empId)) {
                $count++;
            }
        }

        if ($count > 0) {
            return $this->response->setJSON(['success' => true, 'message' => "$count employees assigned successfully."]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Selected employees are already assigned.']);
        }
    }

    public function summary($id)
    {
        $selectedMonth = $this->request->getGet('month');
        $selectedYear = $this->request->getGet('year');
        
        // Default to current month and year if filter is applied but these are missing, 
        // OR keep as null for "All Time" if that's preferred.
        // Let's default to null (All Time) unless the user has selected something.
        
        $project = $this->projectModel->getProjectById($id);
        $employees = $this->projectModel->getProjectEmployees($id, $selectedMonth, $selectedYear);
        $summary = $this->projectModel->getProjectWorkSummary($id, $selectedMonth, $selectedYear);
        
        // Fetch Work Types
        $workTypeModel = new \App\Models\WorkType();
        $workTypes = $workTypeModel->getAllWorkTypes();
        
        // Initialize Grouping
        $grouped = [];
        foreach ($workTypes as $wt) {
            $grouped[$wt['name']] = [
                'employees' => [],
                'hours' => 0,
                'count' => 0,
                'color' => $wt['color_class'] ?? 'primary',
                'description' => $wt['description']
            ];
        }
        // Ensure 'Other' exists
        if (!isset($grouped['Other'])) {
             $grouped['Other'] = ['employees' => [], 'hours' => 0, 'count' => 0, 'color' => 'secondary', 'description' => 'Uncategorized'];
        }

        // Fetch Breakdown
        $hoursByType = $this->projectModel->getProjectHoursByType($id, $selectedMonth, $selectedYear);
        
        // Map hours to easier lookup: [emp_id][work_type] = hours
        $empHoursMap = [];
        foreach ($hoursByType as $row) {
            $empHoursMap[$row['employee_id']][$row['work_type']] = $row['hours'];
        }

        foreach ($employees as $emp) {
            $empId = $emp['id'];
            $empHours = $empHoursMap[$empId] ?? [];
            
            $assignedToAny = false;

            // Loop through defined work types to see if they have hours
            foreach ($grouped as $typeName => &$typeData) {
                if (isset($empHours[$typeName]) && $empHours[$typeName] > 0) {
                    $e = $emp;
                    $e['display_hours'] = $empHours[$typeName];
                    $typeData['employees'][] = $e;
                    $typeData['hours'] += $empHours[$typeName];
                    $typeData['count']++;
                    $assignedToAny = true;
                }
            }
            
            // Handle Work Types that might exist in DB but not in our active list
            foreach ($empHours as $typeName => $hours) {
                if (!isset($grouped[$typeName]) && $hours > 0) {
                     $e = $emp;
                     $e['display_hours'] = $hours;
                     $e['work_type_actual'] = $typeName; 
                     
                     $grouped['Other']['employees'][] = $e;
                     $grouped['Other']['hours'] += $hours;
                     $grouped['Other']['count']++;
                     $assignedToAny = true;
                }
            }

        }

        $data = [
            'project' => $project,
            'employees' => $employees,
            'groupedEmployees' => $grouped,
            'summary' => $summary,
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'months' => [
                '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
                '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
                '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'
            ],
            'years' => range(date('Y'), 2024), // Dynamic years from current back to 2024
            'expenditures' => $this->expenditureModel->getExpendituresByProject($id),
            'totalExpenditure' => $this->expenditureModel->getTotalExpenditure($id)
        ];
        return view('admin/project_summary', $data);
    }

    public function getEmployeeReports()
    {
        $projectId  = $this->request->getPost('project_id');
        $employeeId = $this->request->getPost('employee_id');
        $month      = $this->request->getPost('month') ?: null;
        $year       = $this->request->getPost('year')  ?: null;

        if (!$projectId || !$employeeId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Missing parameters']);
        }

        $reports = $this->projectModel->getEmployeeDailyReports($projectId, $employeeId, $month, $year);
        
        helper('time');
        
        foreach ($reports as &$report) {
            $report['formatted_hours'] = convert_decimal_to_time($report['hours_worked']);
            $report['formatted_date'] = date('d M Y', strtotime($report['report_date']));
        }

        return $this->response->setJSON(['status' => 'success', 'data' => $reports]);
    }

    public function saveExpenditureAjax()
    {
        $projectId = $this->request->getPost('project_id');
        $dates = $this->request->getPost('date'); // Array
        $purposes = $this->request->getPost('purpose'); // Array
        $amounts = $this->request->getPost('amount'); // Array

        if (!$projectId || empty($dates)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid data provided.']);
        }

        $data = [];
        $count = count($dates);
        for ($i = 0; $i < $count; $i++) {
            if (!empty($dates[$i]) && !empty($amounts[$i])) {
                $data[] = [
                    'project_id' => $projectId,
                    'date'       => $dates[$i],
                    'purpose'    => $purposes[$i] ?? '',
                    'amount'     => $amounts[$i]
                ];
            }
        }

        if (empty($data)) {
            return $this->response->setJSON(['success' => false, 'message' => 'No valid expenditure entries found.']);
        }

        if ($this->expenditureModel->insertBatch($data)) {
            return $this->response->setJSON(['success' => true, 'message' => 'Expenditures saved successfully.']);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to save expenditures.']);
        }
    }
}
