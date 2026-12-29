<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class Auth implements FilterInterface
{
    // Roles allowed through this filter (non-admin portals)
    private const ALLOWED_ROLES = ['student', 'teacher', 'asst_teacher', 'staff'];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('isLoggedIn')) {
            $role = session()->get('user_role');
            if ($role === 'student') {
                return redirect()->to(base_url('student/login'))->with('error', 'Please login first.');
            }
            if (in_array($role, ['teacher', 'asst_teacher'])) {
                return redirect()->to(base_url('teacher/login'))->with('error', 'Please login first.');
            }
            return redirect()->to(base_url('admin/login'))->with('error', 'Please login first.');
        }

        $role = session()->get('user_role');

        if (!in_array($role, self::ALLOWED_ROLES)) {
            return redirect()->to(base_url('admin/login'))->with('error', 'Access denied.');
        }

        // Verify account is still active
        $userId = session()->get('user_id');
        if ($userId) {
            $row = \Config\Database::connect()
                ->table('nato_users')
                ->select('status')
                ->where('id', (int) $userId)
                ->get()->getRowArray();

            if (!$row || $row['status'] !== 'active') {
                session()->destroy();
                $loginUrl = $role === 'student' ? 'student/login' : 'teacher/login';
                return redirect()->to(base_url($loginUrl))
                    ->with('error', 'Your account has been deactivated.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing here
    }
}
