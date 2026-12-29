<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Parent portal — parent role only; ensures an active child is selected. */
class ParentAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('isLoggedIn') || session()->get('user_role') !== 'parent') {
            return redirect()->to(base_url('parent/login'))->with('error', 'Please sign in to the Parent portal.');
        }

        $email    = (string) session()->get('parent_email');
        $tenantId = (int) session()->get('tenant_id');
        $db       = \Config\Database::connect();

        // Active children of this parent
        $kids = array_map('intval', array_column(
            $db->table('nato_students')->select('id')
                ->where('tenant_id', $tenantId)->where('parent_email', $email)->where('status', 'active')
                ->get()->getResultArray(),
            'id'
        ));

        if (!$kids) {
            session()->destroy();
            return redirect()->to(base_url('parent/login'))->with('error', 'No active students are linked to your account.');
        }

        // Keep active_child_id valid (defaults to the first child).
        $active = (int) session()->get('active_child_id');
        if (!in_array($active, $kids, true)) {
            session()->set('active_child_id', $kids[0]);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
