<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CertificateModel;
use App\Models\StudentModel;

class Certificates extends BaseController
{
    private CertificateModel $model;
    private int $tenantId;

    public function __construct()
    {
        $this->model    = new CertificateModel();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function index(): string
    {
        $filters = [
            'search' => $this->request->getGet('q')      ?: '',
            'type'   => $this->request->getGet('type')   ?: '',
            'status' => $this->request->getGet('status') ?: '',
            'class'  => $this->request->getGet('class')  ?: '',
        ];
        $perPage = 25;
        $page    = max(1, (int) $this->request->getGet('page'));
        $offset  = ($page - 1) * $perPage;
        $total   = $this->model->countForTenant($this->tenantId, $filters);
        $certs   = $this->model->forTenant($this->tenantId, $filters, $perPage, $offset);

        $db      = \Config\Database::connect();
        $classes = $db->table('nato_classes')
            ->select('id, name')
            ->where('tenant_id', $this->tenantId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get()->getResultArray();

        $students = $db->table('nato_students')
            ->select('id, first_name, last_name, student_code')
            ->where('tenant_id', $this->tenantId)
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get()->getResultArray();

        return view('admin/certificates/index', [
            'title'    => 'Certificates',
            'certs'    => $certs,
            'classes'  => $classes,
            'students' => $students,
            'filters'  => $filters,
            'page'     => $page,
            'perPage'  => $perPage,
            'total'    => $total,
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'student_id'       => 'required|is_natural_no_zero',
            'certificate_type' => 'required|in_list[completion,achievement,participation,excellence,custom]',
            'title'            => 'required|max_length[200]',
            'issued_date'      => 'required|valid_date[Y-m-d]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $issuedBy = session()->get('user_name') ?: 'Admin';

        $this->model->insert([
            'tenant_id'        => $this->tenantId,
            'student_id'       => (int) $this->request->getPost('student_id'),
            'class_id'         => $this->request->getPost('class_id') ?: null,
            'certificate_type' => $this->request->getPost('certificate_type'),
            'title'            => trim($this->request->getPost('title')),
            'subtitle'         => trim($this->request->getPost('subtitle') ?: ''),
            'issued_by_id'     => (int) session()->get('user_id'),
            'issued_by_name'   => $issuedBy,
            'issued_date'      => $this->request->getPost('issued_date'),
            'expiry_date'      => $this->request->getPost('expiry_date') ?: null,
            'notes'            => trim($this->request->getPost('notes') ?: ''),
            'status'           => 'active',
        ]);

        \App\Models\AuditModel::record('certificate_issued', [
            'entity_type' => 'student',
            'entity_id'   => (int) $this->request->getPost('student_id'),
            'description' => 'Certificate issued: ' . trim($this->request->getPost('title')),
        ]);

        return redirect()->to(base_url('admin/certificates'))->with('success', 'Certificate issued successfully.');
    }

    public function revoke(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $cert = $this->model->find($id);
        if (!$cert || (int)$cert['tenant_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Certificate not found.');
        }

        $this->model->update($id, ['status' => 'revoked']);

        \App\Models\AuditModel::record('certificate_revoked', [
            'entity_type' => 'certificate',
            'entity_id'   => $id,
            'description' => 'Certificate revoked: ' . $cert['title'],
        ]);

        return redirect()->back()->with('success', 'Certificate revoked.');
    }

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $cert = $this->model->find($id);
        if (!$cert || (int)$cert['tenant_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Certificate not found.');
        }

        $this->model->delete($id);
        return redirect()->back()->with('success', 'Certificate deleted.');
    }

    public function print(int $id): string
    {
        $cert = $this->model->getWithStudent($id);
        if (!$cert || (int)$cert['tenant_id'] !== $this->tenantId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $tenant = \Config\Database::connect()->table('nato_tenants')
            ->where('id', $this->tenantId)->get()->getRowArray();

        return view('admin/certificates/print', [
            'cert'   => $cert,
            'tenant' => $tenant,
        ]);
    }
}
