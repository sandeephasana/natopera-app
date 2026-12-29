<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AnnouncementModel;
use App\Models\NotificationModel;

/**
 * Phase 11 — Step 36 Announcements (+ fan-out to Step 37 notifications)
 */
class Announcements extends BaseController
{
    private AnnouncementModel $model;
    private string $role;
    private int    $tenantId;
    private int    $userId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');

        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'staff', 'super_admin'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model = new AnnouncementModel();
    }

    public function index(): string
    {
        return view('admin/announcements/index', [
            'title'        => 'Announcements',
            'role'         => $this->role,
            'announcements'=> $this->model->getForTenant($this->tenantId, [
                'audience' => $this->request->getGet('audience') ?: null,
                'search'   => $this->request->getGet('search') ?: null,
            ]),
            'stats'        => $this->model->getStats($this->tenantId),
            'classes'      => $this->model->getClassesForSelect($this->tenantId),
            'audiences'    => AnnouncementModel::AUDIENCES,
            'errors'       => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'title' => 'required|min_length[3]|max_length[255]',
            'body'  => 'required|min_length[3]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $audience = $this->request->getPost('audience');
        $audience = is_array($audience) ? implode(',', $audience) : ($audience ?: 'all');
        $classId  = (int) $this->request->getPost('class_id') ?: null;

        $id = $this->model->createAnnouncement([
            'tenant_id'    => $this->tenantId,
            'author_id'    => $this->userId,
            'title'        => trim($this->request->getPost('title')),
            'body'         => $this->request->getPost('body'),
            'audience'     => $audience,
            'class_id'     => $classId,
            'pinned'       => $this->request->getPost('pinned') ? 1 : 0,
            'published_at' => date('Y-m-d H:i:s'),
            'expires_at'   => $this->request->getPost('expires_at') ?: null,
        ]);

        // Fan-out: in-app bell notification to every targeted user and student
        $recipients = $this->model->resolveRecipients($this->tenantId, $audience, $classId);
        $notifBase  = [
            'tenant_id' => $this->tenantId,
            'type'      => 'announcement',
            'title'     => trim($this->request->getPost('title')),
            'body'      => mb_substr(strip_tags($this->request->getPost('body')), 0, 240),
            'icon'      => 'ri-megaphone-line',
        ];
        $nm   = new NotificationModel();
        $sent = $nm->pushBulk($recipients['users'], array_merge($notifBase, ['link' => 'admin/announcements']))
                 + $nm->pushBulkStudents($recipients['students'], array_merge($notifBase, ['link' => 'student/dashboard']));

        return redirect()->to(base_url('admin/announcements'))
            ->with('success', "Announcement posted. {$sent} notification(s) sent.");
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->model->getById($id, $this->tenantId)) {
            return redirect()->to(base_url('admin/announcements'))->with('error', 'Not found.');
        }
        $rules = ['title' => 'required|min_length[3]|max_length[255]', 'body' => 'required|min_length[3]'];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $audience = $this->request->getPost('audience');
        $audience = is_array($audience) ? implode(',', $audience) : ($audience ?: 'all');

        $this->model->updateAnnouncement($id, $this->tenantId, [
            'title'      => trim($this->request->getPost('title')),
            'body'       => $this->request->getPost('body'),
            'audience'   => $audience,
            'class_id'   => (int) $this->request->getPost('class_id') ?: null,
            'pinned'     => $this->request->getPost('pinned') ? 1 : 0,
            'expires_at' => $this->request->getPost('expires_at') ?: null,
        ]);
        return redirect()->to(base_url('admin/announcements'))->with('success', 'Announcement updated.');
    }

    public function togglePin(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->model->togglePin($id, $this->tenantId);
        return redirect()->to(base_url('admin/announcements'))->with('success', 'Pin updated.');
    }

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->model->deleteAnnouncement($id, $this->tenantId);
        return redirect()->to(base_url('admin/announcements'))->with('success', 'Announcement deleted.');
    }
}
