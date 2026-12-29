<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CommTemplateModel;

/**
 * Phase 11 — Step 38 Email / Communication Templates
 */
class EmailTemplates extends BaseController
{
    private CommTemplateModel $model;
    private string $role;
    private int    $tenantId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');

        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'staff', 'super_admin'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model = new CommTemplateModel();
    }

    public function index(): string
    {
        return view('admin/email_templates/index', [
            'title'        => 'Email Templates',
            'role'         => $this->role,
            'templates'    => $this->model->getForTenant($this->tenantId),
            'channels'     => CommTemplateModel::CHANNELS,
            'placeholders' => CommTemplateModel::PLACEHOLDERS,
            'errors'       => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function seed(): \CodeIgniter\HTTP\RedirectResponse
    {
        $n = $this->model->seedDefaults($this->tenantId);
        return redirect()->to(base_url('admin/email-templates'))
            ->with('success', $n > 0 ? "Added {$n} default templates." : 'Templates already exist.');
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'name'    => 'required|min_length[2]|max_length[200]',
            'subject' => 'required|max_length[255]',
            'body'    => 'required',
            'channel' => 'required|in_list[email,sms,push,all]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $this->model->createTemplate([
            'tenant_id' => $this->tenantId,
            'name'      => trim($this->request->getPost('name')),
            'subject'   => trim($this->request->getPost('subject')),
            'body'      => $this->request->getPost('body'),
            'channel'   => $this->request->getPost('channel'),
        ]);
        return redirect()->to(base_url('admin/email-templates'))->with('success', 'Template created.');
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->model->getById($id, $this->tenantId)) {
            return redirect()->to(base_url('admin/email-templates'))->with('error', 'Not found.');
        }
        $rules = [
            'name'    => 'required|min_length[2]|max_length[200]',
            'subject' => 'required|max_length[255]',
            'body'    => 'required',
            'channel' => 'required|in_list[email,sms,push,all]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $this->model->updateTemplate($id, $this->tenantId, [
            'name'    => trim($this->request->getPost('name')),
            'subject' => trim($this->request->getPost('subject')),
            'body'    => $this->request->getPost('body'),
            'channel' => $this->request->getPost('channel'),
        ]);
        return redirect()->to(base_url('admin/email-templates'))->with('success', 'Template updated.');
    }

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->model->deleteTemplate($id, $this->tenantId);
        return redirect()->to(base_url('admin/email-templates'))->with('success', 'Template deleted.');
    }

    /** Live preview: render subject + body with sample placeholder values (JSON). */
    public function preview(): \CodeIgniter\HTTP\Response
    {
        $subject = (string) $this->request->getPost('subject');
        $body    = (string) $this->request->getPost('body');
        return $this->response->setJSON([
            'subject' => $this->model->render($subject),
            'body'    => $this->model->render($body),
        ]);
    }
}
