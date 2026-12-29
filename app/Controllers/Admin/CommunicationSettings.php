<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\MessageModel;
use App\Models\AuditModel;

class CommunicationSettings extends BaseController
{
    private MessageModel $msgModel;
    private string $role;
    private int    $tenantId;

    public function __construct()
    {
        $this->role     = (string) session()->get('user_role');
        $this->tenantId = (int)    session()->get('tenant_id');

        if (!in_array($this->role, ['school_admin', 'affiliate_admin'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->msgModel = new MessageModel();
    }

    public function index(): string
    {
        return view('admin/communication_settings/index', [
            'title'    => 'Communication Settings',
            'role'     => $this->role,
            'settings' => $this->msgModel->getSettings($this->tenantId),
            'errors'   => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function update(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'edit_window_minutes'   => 'required|integer|greater_than[0]',
            'delete_window_minutes' => 'required|integer|greater_than[0]',
            'max_attachment_mb'     => 'required|integer|greater_than[0]|less_than[201]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'edit_window_minutes'      => (int) $this->request->getPost('edit_window_minutes'),
            'delete_window_minutes'    => (int) $this->request->getPost('delete_window_minutes'),
            'max_attachment_mb'        => (int) $this->request->getPost('max_attachment_mb'),
            'allow_student_to_student' => $this->request->getPost('allow_student_to_student') ? 1 : 0,
            'allow_student_to_teacher' => $this->request->getPost('allow_student_to_teacher') ? 1 : 0,
            'allow_student_to_admin'   => $this->request->getPost('allow_student_to_admin')   ? 1 : 0,
            'allow_parent_messaging'   => $this->request->getPost('allow_parent_messaging')   ? 1 : 0,
            'allow_teacher_broadcast'  => $this->request->getPost('allow_teacher_broadcast')  ? 1 : 0,
        ];

        $this->msgModel->saveSettings($this->tenantId, $data);

        AuditModel::record('communication_settings_updated', [
            'entity_type' => 'tenant',
            'entity_id'   => $this->tenantId,
            'description' => 'Communication settings updated',
        ]);

        return redirect()->to(base_url('admin/communication-settings'))
            ->with('success', 'Communication settings saved.');
    }
}
