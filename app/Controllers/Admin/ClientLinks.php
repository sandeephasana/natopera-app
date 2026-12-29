<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ClientTaskLink;
use App\Models\Project;
use App\Models\WorkPool;
use App\Models\Notification;

class ClientLinks extends BaseController
{
    private ClientTaskLink $linkModel;
    private Project        $projectModel;
    private WorkPool       $wpModel;
    private Notification   $notifModel;

    public function __construct()
    {
        $this->linkModel    = new ClientTaskLink();
        $this->projectModel = new Project();
        $this->wpModel      = new WorkPool();
        $this->notifModel   = new Notification();
    }

    // ── List all client links ────────────────────────────────────────────────
    public function index()
    {
        if (!has_permission('tasks_create')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $filters = [
            'project_id' => $this->request->getGet('project_id') ?? '',
            'is_active'  => $this->request->getGet('is_active')  ?? '',
        ];

        $links = $this->linkModel->getAll($filters);

        return view('admin/client_links/index', [
            'links'    => $links,
            'projects' => $this->projectModel->getActiveProjects(),
            'filters'  => $filters,
        ]);
    }

    // ── Generate a new link (AJAX POST) ─────────────────────────────────────
    public function store()
    {
        if (!has_permission('tasks_create')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Access Denied'])->setStatusCode(403);
        }

        $projectId = (int)$this->request->getPost('project_id');
        $clientName = trim($this->request->getPost('client_name') ?? '');

        if (!$projectId || !$clientName) {
            return $this->response->setJSON(['success' => false, 'message' => 'Project and client name are required.']);
        }

        $expiresAt = $this->request->getPost('expires_at') ?: null;
        $token     = bin2hex(random_bytes(32));

        $id = $this->linkModel->create([
            'token'        => $token,
            'project_id'   => $projectId,
            'client_name'  => $clientName,
            'client_email' => trim($this->request->getPost('client_email') ?? '') ?: null,
            'label'        => trim($this->request->getPost('label') ?? '')        ?: null,
            'is_active'    => 1,
            'expires_at'   => $expiresAt,
            'created_by'   => (int)session()->get('user_id'),
        ]);

        if ($id) {
            return $this->response->setJSON([
                'success' => true,
                'id'      => $id,
                'token'   => $token,
                'url'     => base_url("work-request/{$token}"),
                'message' => 'Link generated successfully.',
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Failed to generate link.']);
    }

    // ── Toggle active/inactive (AJAX POST) ──────────────────────────────────
    public function toggle(int $id)
    {
        if (!has_permission('tasks_create')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Access Denied'])->setStatusCode(403);
        }

        $result = $this->linkModel->toggle($id);
        return $this->response->setJSON($result);
    }

    // ── Delete a link ────────────────────────────────────────────────────────
    public function delete(int $id)
    {
        if (!has_permission('tasks_create')) {
            return redirect()->to('admin/client-links')->with('error', 'Access Denied');
        }

        $this->linkModel->delete($id);
        return redirect()->to('admin/client-links')->with('success', 'Link deleted successfully.');
    }

    // ── View submissions for a specific link ─────────────────────────────────
    public function submissions(int $id)
    {
        if (!has_permission('tasks_view')) {
            return redirect()->to('admin/client-links')->with('error', 'Access Denied');
        }

        $link = $this->linkModel->getById($id);
        if (!$link) {
            return redirect()->to('admin/client-links')->with('error', 'Link not found.');
        }

        $submissions = $this->wpModel->getByClientLink($id);

        return view('admin/client_links/submissions', [
            'link'        => $link,
            'submissions' => $submissions,
        ]);
    }
}
