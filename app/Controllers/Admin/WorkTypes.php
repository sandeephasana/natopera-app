<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\WorkType;

class WorkTypes extends BaseController
{
    protected $workTypeModel;

    public function __construct()
    {
        $this->workTypeModel = new WorkType();
    }

    public function index()
    {
        if (!in_array(session()->get('user_role'), ['admin', 'super_admin', 'Super Admin', 'Admin'])) {
             return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $data = [
            'workTypes' => $this->workTypeModel->findAll()
        ];
        return view('admin/work_types/index', $data);
    }

    public function store()
    {
        if (!in_array(session()->get('user_role'), ['admin', 'super_admin', 'Super Admin', 'Admin'])) {
             return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $rules = [
            'name' => 'required|min_length[2]|is_unique[epms_work_types.name]',
            'color_class' => 'required'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name'        => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'color_class' => $this->request->getPost('color_class'),
            'status'      => 'active'
        ];

        $this->workTypeModel->save($data);
        return redirect()->to('admin/work-types')->with('success', 'Work Type added successfully.');
    }

    public function update($id)
    {
        if (!in_array(session()->get('user_role'), ['admin', 'super_admin', 'Super Admin', 'Admin'])) {
             return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $rules = [
            'name' => "required|min_length[2]|is_unique[epms_work_types.name,id,{$id}]",
            'color_class' => 'required'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'id'          => $id,
            'name'        => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'color_class' => $this->request->getPost('color_class'),
            'status'      => $this->request->getPost('status')
        ];

        $this->workTypeModel->save($data);
        return redirect()->to('admin/work-types')->with('success', 'Work Type updated successfully.');
    }

    public function delete($id)
    {
        if (!in_array(session()->get('user_role'), ['admin', 'super_admin', 'Super Admin', 'Admin'])) {
             return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        // Optional: Check usage before delete
        $this->workTypeModel->delete($id);
        return redirect()->to('admin/work-types')->with('success', 'Work Type deleted successfully.');
    }
}
