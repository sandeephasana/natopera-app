<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\User;

class SystemUsers extends BaseController
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    private function checkSuperAdmin() {
        if (session()->get('user_role') !== 'Super Admin') {
            return false;
        }
        return true;
    }

    public function index()
    {
        if (!has_permission('system_users_view')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied: Permission Required.');
        }

        $data = [
            'users' => $this->userModel->getSystemUsers()
        ];
        return view('admin/system_users/index', $data);
    }

    public function create()
    {
        if (!has_permission('system_users_create')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied.');
        }
        return view('admin/system_users/create');
    }

    public function store()
    {
        if (!has_permission('system_users_create')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied.');
        }

        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');
        $name = $this->request->getPost('name');
        $role = $this->request->getPost('role');
        $permissions = $this->request->getPost('permissions') ?? [];

        // Validation (Basic)
        if (!$email || !$password || !$name || !$role) {
            return redirect()->back()->with('error', 'All fields are required.');
        }

        // Check duplicate email logic could be added here (omitted for brevity)

        $data = [
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'status' => '1',
            'permissions' => json_encode($permissions)
        ];

        $this->userModel->createSystemUser($data);

        return redirect()->to('admin/system-users')->with('success', 'System user created successfully.');
    }

    public function edit($id)
    {
        if (!has_permission('system_users_fullaccess')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied.');
        }
        
        $user = $this->userModel->getSystemUserById($id);
        if (!$user) {
            return redirect()->to('admin/system-users')->with('error', 'User not found');
        }

        return view('admin/system_users/edit', ['user' => $user]);
    }

    public function update($id)
    {
        if (!has_permission('system_users_fullaccess')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied.');
        }

        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');
        $name = $this->request->getPost('name');
        $role = $this->request->getPost('role');
        $permissions = $this->request->getPost('permissions') ?? [];

        $data = [
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'permissions' => json_encode($permissions)
        ];

        if (!empty($password)) {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $this->userModel->updateSystemUser($id, $data);

        return redirect()->to('admin/system-users')->with('success', 'User updated successfully.');
    }

    public function delete($id)
    {
        if (!has_permission('system_users_fullaccess')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied.');
        }
        
        $this->userModel->deleteSystemUser($id);
        return redirect()->to('admin/system-users')->with('success', 'User deleted successfully.');
    }
}
