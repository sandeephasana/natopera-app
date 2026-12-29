<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Task;
use App\Models\Employee;
use App\Models\WorkPool as WorkPoolModel;

class Kanban extends BaseController
{
    private $taskModel;
    private $employeeModel;

    public function __construct()
    {
        $this->taskModel = new Task();
        $this->employeeModel = new Employee();
    }

    public function index()
    {
        if (!has_permission('kanban_view')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        // Filters
        $filterType = $this->request->getGet('filter_type') ?? 'all';
        $selectedDate = $this->request->getGet('date') ?? date('Y-m-d');
        $selectedMonth = $this->request->getGet('month') ?? date('Y-m');
        $selectedEmployee = $this->request->getGet('employee_id');

        $filters = [
            'employee_id' => $selectedEmployee
        ];

        if ($filterType === 'month') {
            $filters['month'] = $selectedMonth;
        } elseif ($filterType === 'day') {
            $filters['date'] = $selectedDate;
        }
        // If 'all', filters['date'] and filters['month'] remain not set, fetching all tasks.

        // Fetch tasks
        $allTasks = $this->taskModel->getAllTasks($filters);

        // Group by status
        $kanban = [
            'todo' => [],
            'progress' => [],
            'on_hold' => [],
            'done' => []
        ];

        foreach ($allTasks as $task) {
            $status = $task['status'];
            // Map 'completed' to 'done' if necessary, or ensure consistency. 
            // Assuming 'done' is the status for completed based on previous employee view.
            // If DB uses 'completed', we might need to map it.
            // Let's assume standard values: todo, progress, on_hold, done.
            
            if (isset($kanban[$status])) {
                $kanban[$status][] = $task;
            } else {
                // Fallback for unknown statuses, or add to a default
                $kanban['todo'][] = $task; 
            }
        }

        $data = [
            'kanban' => $kanban,
            'employees' => $this->employeeModel->getAllEmployees('active'),
            'selectedDate' => $selectedDate,
            'selectedMonth' => $selectedMonth,
            'filterType' => $filterType,
            'selectedEmployee' => $selectedEmployee
        ];

        return view('admin/kanban', $data);
    }

    public function updateStatus()
    {
        if ($this->request->isAJAX()) {
            if (!has_permission('kanban_create') && !has_permission('kanban_fullaccess')) {
                 return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Access Denied']);
            }
 
            $taskId = $this->request->getPost('task_id');
            $status = $this->request->getPost('status');
            $position = $this->request->getPost('position'); 

            if (!$taskId || !$status) {
                 return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Invalid data']);
            }

            // Update task status
            $this->taskModel->updateStatus($taskId, $status, $position);

            // Sync work pool assignment_status if this task originated from a work pool item
            $task = $this->taskModel->getTaskById($taskId);
            if ($task && !empty($task['work_pool_id'])) {
                (new WorkPoolModel())->syncFromTask((int)$task['work_pool_id']);
            }

            return $this->response->setJSON(['status' => 'success']);
        }
        return $this->response->setStatusCode(400);
    }
}
