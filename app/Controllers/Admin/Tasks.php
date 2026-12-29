<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Task;
use App\Models\Employee;
use App\Models\Project;
use App\Models\WorkPool;

class Tasks extends BaseController
{
    private Task     $taskModel;
    private Employee $employeeModel;
    private Project  $projectModel;
    private WorkPool $wpModel;

    public function __construct()
    {
        $this->taskModel     = new Task();
        $this->employeeModel = new Employee();
        $this->projectModel  = new Project();
        $this->wpModel       = new WorkPool();
    }

    // ── Task list with filters ────────────────────────────────────────────────
    public function index()
    {
        if (!has_permission('tasks_view')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $date       = $this->request->getGet('date') ?? '';
        $month      = $this->request->getGet('month') ?? '';
        $employeeId = $this->request->getGet('employee_id') ?? '';

        $hasExplicitFilter = $this->request->getGet('_f') !== null;
        $status = $this->request->getGet('status') ?? ($hasExplicitFilter ? 'all' : 'active');

        $baseFilters = ['date' => $date, 'month' => $month, 'employee_id' => $employeeId];

        $allTasksForStats = $this->taskModel->getAllTasks($baseFilters);
        $stats = ['total' => count($allTasksForStats), 'todo' => 0, 'progress' => 0, 'on_hold' => 0, 'done' => 0];
        foreach ($allTasksForStats as $task) {
            if (isset($stats[$task['status']])) $stats[$task['status']]++;
        }

        $viewFilters = array_merge($baseFilters, ['status' => $status === 'active' ? 'active' : $status]);
        $viewTasks   = $this->taskModel->getAllTasks($viewFilters);

        return view('admin/tasks/index', [
            'tasks'     => $viewTasks,
            'employees' => $this->employeeModel->getActiveEmployees(),
            'filters'   => array_merge($baseFilters, ['status' => $status]),
            'stats'     => $stats,
        ]);
    }

    // ── Assigned-tasks board ─────────────────────────────────────────────────
    public function assignedTasks()
    {
        if (!has_permission('tasks_view')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $today        = date('Y-m-d');
        $dateParam    = $this->request->getGet('date');   // null when no ?date= in URL
        $isDateFilter = $dateParam !== null && $dateParam !== '';
        $date         = $isDateFilter ? $dateParam : $today;

        // Fetch tasks based on mode
        if ($isDateFilter) {
            // Explicit date selected → show only tasks for that date
            $allTasks = $this->taskModel->getAllTasks(['date' => $date]);
        } else {
            // Default view → today's tasks + carry-forward incomplete past tasks
            $allTasks = $this->taskModel->getDefaultBoardTasks($today);
        }

        $activeEmployees  = $this->employeeModel->getAllEmployees('active');
        $employeeTeamMap  = [];
        $groupedTasks     = [];

        foreach ($activeEmployees as $emp) {
            $teamName = !empty($emp['team_name']) ? $emp['team_name'] : 'Others';
            $employeeTeamMap[$emp['id']] = $teamName;
            $groupedTasks[$teamName][$emp['id']] = [
                'employee_id'   => $emp['id'],
                'empName'       => $emp['empName'],
                'first_name'    => $emp['first_name'],
                'profile_image' => $emp['profile_image'],
                'tasks'         => [],
            ];
        }

        foreach ($allTasks as $task) {
            $empId    = $task['employee_id'];
            $teamName = $employeeTeamMap[$empId] ?? 'Others';

            if (isset($groupedTasks[$teamName][$empId])) {
                $groupedTasks[$teamName][$empId]['tasks'][] = $task;
            } else {
                $groupedTasks[$teamName][$empId] = [
                    'employee_id'   => $empId,
                    'empName'       => $task['empName'] ?? 'Unknown Employee',
                    'first_name'    => $task['empName'] ?? 'Unknown Employee',
                    'profile_image' => $task['profile_image'] ?? null,
                    'tasks'         => [$task],
                ];
            }
        }

        foreach ($groupedTasks as $teamName => $employees) {
            foreach ($employees as $empId => $data) {
                if (empty($data['tasks'])) {
                    $groupedTasks[$teamName][$empId]['tasks'][] = [
                        'project_name' => '-',
                        'status'       => 'not_assigned',
                        'title'        => 'No Tasks Assigned Today',
                        'description'  => '',
                    ];
                }
            }
        }

        ksort($groupedTasks);
        if (isset($groupedTasks['Others'])) {
            $others = $groupedTasks['Others'];
            unset($groupedTasks['Others']);
            $groupedTasks['Others'] = $others;
        }

        return view('admin/tasks/assigned_list', [
            'title'          => 'Assigned Tasks List',
            'groupedTasks'   => $groupedTasks,
            'selectedDate'   => $date,
            'isDateFilter'   => $isDateFilter,
            'projects'       => $this->projectModel->getActiveProjects(),
        ]);
    }

    // ── Create task form ─────────────────────────────────────────────────────
    public function create()
    {
        if (!has_permission('tasks_create')) {
            return redirect()->to('admin/tasks')->with('error', 'Access Denied');
        }

        return view('admin/tasks/create', [
            'employees' => $this->employeeModel->getActiveEmployees(),
            'projects'  => $this->projectModel->getActiveProjects(),
        ]);
    }

    // ── Store task(s) — supports work pool bulk-assign + date range ──────────
    public function store()
    {
        if (!has_permission('tasks_create')) {
            return redirect()->to('admin/tasks')->with('error', 'Access Denied');
        }

        $projectId   = (int)  $this->request->getPost('project_id');
        $employeeIds = $this->request->getPost('employee_ids'); // array from multi-select
        $taskDate    = $this->request->getPost('task_date');
        $endDate     = $this->request->getPost('end_date') ?: null;
        $priority    = $this->request->getPost('priority') ?? 'medium';
        $createdBy   = (int) session()->get('user_id');
        $workPoolIds = $this->request->getPost('work_pool_ids'); // array or null

        if (!is_array($employeeIds) || empty($employeeIds)) {
            return redirect()->back()->withInput()->with('error', 'Please select at least one employee.');
        }

        if (!empty($workPoolIds) && is_array($workPoolIds)) {
            // Create one task per employee × per work-pool item
            $rows = [];
            foreach ($employeeIds as $employeeId) {
                $employeeId = (int) $employeeId;
                foreach ($workPoolIds as $wpId) {
                    $wpTask = $this->wpModel->getById((int)$wpId);
                    if (!$wpTask) continue;
                    if ($wpTask['assignment_status'] === 'completed') continue;
                    $rows[] = [
                        'project_id'   => $projectId,
                        'employee_id'  => $employeeId,
                        'title'        => $wpTask['title'],
                        'description'  => $wpTask['description'] ?? '',
                        'task_date'    => $taskDate,
                        'end_date'     => $endDate,
                        'priority'     => $priority,
                        'created_by'   => $createdBy,
                        'work_pool_id' => (int)$wpId,
                    ];
                }
            }
            if (!empty($rows)) {
                $this->taskModel->bulkCreate($rows);
            }
            foreach ($workPoolIds as $wpId) {
                foreach ($employeeIds as $employeeId) {
                    $this->wpModel->markAssigned((int)$wpId, (int)$employeeId);
                }
            }
        } else {
            // Custom task — create one per employee
            $title       = trim($this->request->getPost('title') ?? '');
            $description = trim($this->request->getPost('description') ?? '');
            foreach ($employeeIds as $employeeId) {
                $this->taskModel->create($projectId, (int)$employeeId, $title, $description, $taskDate, $priority, $createdBy, null, $endDate);
            }
        }

        return redirect()->to('admin/tasks')->with('success', 'Task(s) assigned successfully.');
    }

    // ── AJAX quick-store from assigned-tasks modal ───────────────────────────
    public function quickStore()
    {
        if (!has_permission('tasks_create')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Access Denied'])->setStatusCode(403);
        }

        $projectId   = (int)   $this->request->getPost('project_id');
        $employeeId  = (int)   $this->request->getPost('employee_id');
        $taskDate    = $this->request->getPost('task_date');
        $endDate     = $this->request->getPost('end_date') ?: null;
        $priority    = $this->request->getPost('priority') ?? 'medium';
        $createdBy   = (int)  session()->get('user_id');
        $workPoolIds = $this->request->getPost('work_pool_ids'); // JSON string or array

        if (is_string($workPoolIds)) {
            $workPoolIds = json_decode($workPoolIds, true);
        }

        if (empty($projectId) || empty($employeeId) || empty($taskDate)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Project, Employee and Date are required.']);
        }

        if (!empty($workPoolIds) && is_array($workPoolIds)) {
            $rows = [];
            foreach ($workPoolIds as $wpId) {
                $wpTask = $this->wpModel->getById((int)$wpId);
                if (!$wpTask) continue;
                $rows[] = [
                    'project_id'   => $projectId,
                    'employee_id'  => $employeeId,
                    'title'        => $wpTask['title'],
                    'description'  => $wpTask['description'] ?? '',
                    'task_date'    => $taskDate,
                    'end_date'     => $endDate,
                    'priority'     => $priority,
                    'created_by'   => $createdBy,
                    'work_pool_id' => (int)$wpId,
                ];
            }
            $ids = $this->taskModel->bulkCreate($rows);
            // Mark each work-pool item as assigned immediately
            foreach ($workPoolIds as $wpId) {
                $this->wpModel->markAssigned((int)$wpId, $employeeId);
            }
            if (!empty($ids)) {
                return $this->response->setJSON(['success' => true, 'message' => count($ids) . ' task(s) assigned from Work Pool.']);
            }
            return $this->response->setJSON(['success' => false, 'message' => 'No valid work pool tasks found.']);
        }

        // Custom task fallback
        $title       = trim($this->request->getPost('title') ?? '');
        $description = trim($this->request->getPost('description') ?? '');

        if (empty($title)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Task title is required for custom tasks.']);
        }

        $taskId = $this->taskModel->create($projectId, $employeeId, $title, $description, $taskDate, $priority, $createdBy, null, $endDate);

        if ($taskId) {
            return $this->response->setJSON(['success' => true, 'message' => 'Task assigned successfully!', 'task_id' => $taskId]);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Failed to save the task. Please try again.']);
    }

    // ── Edit form ────────────────────────────────────────────────────────────
    public function edit(int $id)
    {
        if (!has_permission('tasks_fullaccess')) {
            return redirect()->to('admin/tasks')->with('error', 'Access Denied');
        }

        $task = $this->taskModel->getTaskById($id);
        if (!$task) {
            return redirect()->to('admin/tasks')->with('error', 'Task not found');
        }

        return view('admin/tasks/edit', [
            'task'      => $task,
            'employees' => $this->employeeModel->getActiveEmployees(),
            'projects'  => $this->projectModel->getActiveProjects(),
        ]);
    }

    // ── Update ────────────────────────────────────────────────────────────────
    public function update(int $id)
    {
        if (!has_permission('tasks_fullaccess')) {
            return redirect()->to('admin/tasks')->with('error', 'Access Denied');
        }

        $this->taskModel->updateTask($id, [
            'project_id'  => $this->request->getPost('project_id'),
            'employee_id' => $this->request->getPost('employee_id'),
            'title'       => $this->request->getPost('title'),
            'description' => $this->request->getPost('description'),
            'task_date'   => $this->request->getPost('task_date'),
            'end_date'    => $this->request->getPost('end_date') ?: null,
            'priority'    => $this->request->getPost('priority'),
        ]);

        return redirect()->to('admin/tasks')->with('success', 'Task updated successfully.');
    }

    // ── Delete ────────────────────────────────────────────────────────────────
    public function delete(int $id)
    {
        if (!has_permission('tasks_fullaccess')) {
            return redirect()->to('admin/tasks')->with('error', 'Access Denied');
        }

        $this->taskModel->delete($id);
        return redirect()->to('admin/tasks')->with('success', 'Task deleted successfully.');
    }
}
