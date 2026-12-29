<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to(base_url('admin/login'))->with('error', 'Please login first');
        }

        $allowed = ['Super Admin', 'Admin', 'Manager', 'Team Lead', 'super_admin', 'school_admin', 'affiliate_admin', 'staff'];
        if (!in_array(session()->get('user_role'), $allowed)) {
            return redirect()->to(base_url('login'))->with('error', 'Access denied. Admin only.');
        }

        // Force password change for newly provisioned admin accounts
        if (session()->get('must_change_password')) {
            $path = trim(uri_string(), '/');
            $allowed = ['admin/change-password', 'admin/logout', 'logout'];
            foreach ($allowed as $a) {
                if ($path === $a || str_starts_with($path, $a . '/')) return;
            }
            return redirect()->to(base_url('admin/change-password'))
                ->with('error', 'You must set a new password before continuing.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing here
    }
}
