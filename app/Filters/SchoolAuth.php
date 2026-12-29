<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** School portal — admits school_admin + staff only. */
class SchoolAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('isLoggedIn')
            || !in_array(session()->get('user_role'), ['school_admin', 'staff'], true)) {
            return redirect()->to(base_url('school/login'))->with('error', 'Please sign in to the School portal.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
