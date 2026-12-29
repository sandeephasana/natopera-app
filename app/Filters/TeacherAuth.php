<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Teacher portal — teacher + asst_teacher only, with active-account check. */
class TeacherAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('isLoggedIn')
            || !in_array(session()->get('user_role'), ['teacher', 'asst_teacher'], true)) {
            return redirect()->to(base_url('teacher/login'))->with('error', 'Please sign in to the Teacher portal.');
        }

        $userId = (int) session()->get('user_id');
        if ($userId) {
            $row = \Config\Database::connect()->table('nato_users')
                ->select('status')->where('id', $userId)->get()->getRowArray();
            if (!$row || $row['status'] !== 'active') {
                session()->destroy();
                return redirect()->to(base_url('teacher/login'))->with('error', 'Your account has been deactivated.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
