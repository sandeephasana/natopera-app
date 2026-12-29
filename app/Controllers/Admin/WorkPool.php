<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\WorkPool as WorkPoolModel;
use App\Models\Project;
use App\Models\Employee;

class WorkPool extends BaseController
{
    private WorkPoolModel $wpModel;
    private Project $projectModel;

    public function __construct()
    {
        $this->wpModel      = new WorkPoolModel();
        $this->projectModel = new Project();
    }

    // ── List active work-pool tasks grouped by project ───────────────────────
    public function index()
    {
        if (!has_permission('tasks_view')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        // Load employees for the assign dropdown
        $empModel = new Employee();

        $data = [
            'grouped'           => $this->wpModel->getGroupedByProject(),
            'completedGrouped'  => $this->wpModel->getCompletedGroupedByProject(),
            'projects'          => $this->projectModel->getAllProjects(),
            'employees'         => $empModel->getAllEmployees(),
        ];

        return view('admin/work_pool/index', $data);
    }

    // ── AJAX: store a new work-pool task ─────────────────────────────────────
    public function store()
    {
        if (!has_permission('tasks_create')) {
            return $this->json(false, 'Access Denied', 403);
        }

        $projectId   = (int) $this->request->getPost('project_id');
        $title       = trim($this->request->getPost('title') ?? '');
        $description = trim($this->request->getPost('description') ?? '');

        if (!$projectId || $title === '') {
            return $this->json(false, 'Project and title are required.');
        }

        $id = $this->wpModel->create($projectId, $title, $description, (int) session()->get('user_id'));

        if ($id) {
            return $this->json(true, 'Task added to Work Pool.', 200, ['id' => $id]);
        }

        return $this->json(false, 'Failed to save. Please try again.');
    }

    // ── AJAX: update an existing work-pool task ──────────────────────────────
    public function update(int $id)
    {
        if (!has_permission('tasks_create')) {
            return $this->json(false, 'Access Denied', 403);
        }

        $data = [
            'project_id'  => (int) $this->request->getPost('project_id'),
            'title'       => trim($this->request->getPost('title') ?? ''),
            'description' => trim($this->request->getPost('description') ?? ''),
            'status'      => $this->request->getPost('status') ?? 'active',
        ];

        if (!$data['project_id'] || $data['title'] === '') {
            return $this->json(false, 'Project and title are required.');
        }

        $ok = $this->wpModel->update($id, $data);
        return $this->json($ok, $ok ? 'Work Pool task updated.' : 'Update failed.');
    }

    // ── AJAX: toggle active/inactive ─────────────────────────────────────────
    public function toggle(int $id)
    {
        if (!has_permission('tasks_create')) {
            return $this->json(false, 'Access Denied', 403);
        }

        $this->wpModel->toggleStatus($id);
        return $this->json(true, 'Status updated.');
    }

    // ── Delete a work-pool task ───────────────────────────────────────────────
    public function delete(int $id)
    {
        if (!has_permission('tasks_fullaccess')) {
            return redirect()->to('admin/work-pool')->with('error', 'Access Denied');
        }

        $this->wpModel->delete($id);
        return redirect()->to('admin/work-pool')->with('success', 'Work Pool task deleted.');
    }

    // ── AJAX: return pending work-pool tasks for a project (for task create) ─
    public function getByProject(int $projectId)
    {
        $tasks = $this->wpModel->getByProject($projectId);
        return $this->response->setJSON(['success' => true, 'tasks' => $tasks]);
    }

    // ── AJAX: assign a work-pool task to an employee ─────────────────────────
    public function assign(int $id)
    {
        if (!has_permission('tasks_create')) {
            return $this->json(false, 'Access Denied', 403);
        }

        $task = $this->wpModel->getById($id);
        if (!$task) {
            return $this->json(false, 'Work Pool task not found.', 404);
        }

        if ($task['assignment_status'] === 'completed') {
            return $this->json(false, 'This task is already completed and cannot be reassigned.');
        }

        $employeeId = (int) $this->request->getPost('employee_id');
        if (!$employeeId) {
            return $this->json(false, 'Please select an employee.');
        }

        $ok = $this->wpModel->markAssigned($id, $employeeId);
        return $this->json($ok, $ok ? 'Task assigned successfully.' : 'Assignment failed.');
    }

    // ── AJAX: reset a completed task back to pending ──────────────────────────
    public function reset(int $id)
    {
        if (!has_permission('tasks_create')) {
            return $this->json(false, 'Access Denied', 403);
        }

        $ok = $this->wpModel->resetToPending($id);
        return $this->json($ok, $ok ? 'Task reset to pending.' : 'Reset failed.');
    }

    // ── AJAX: sync work pool status from the task's current status ───────────
    // Called internally after task status updates; also available as an endpoint
    public function sync(int $workPoolId)
    {
        if (!has_permission('tasks_view')) {
            return $this->json(false, 'Access Denied', 403);
        }

        $this->wpModel->syncFromTask($workPoolId);
        return $this->json(true, 'Synced.');
    }

    // ── Helper ────────────────────────────────────────────────────────────────
    private function json(bool $success, string $message, int $status = 200, array $extra = [])
    {
        return $this->response
            ->setStatusCode($status)
            ->setJSON(array_merge(['success' => $success, 'message' => $message], $extra));
    }
}
