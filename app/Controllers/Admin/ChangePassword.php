<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Forced password change after first login / activation.
 *
 * SECURITY (V1.3.001 audit): this controller previously had no authentication
 * check of its own, and its routes carry no filter. Combined with CSRF being
 * globally disabled, that allowed an off-site page to make a signed-in admin's
 * browser POST here and silently set a password of the attacker's choosing —
 * account takeover with no interaction beyond visiting a link.
 *
 * Two guards close that:
 *   • guard() rejects any request without a real user session.
 *   • save() requires the current password unless the account is genuinely in
 *     the forced-change state (must_change_password = 1), which is the only
 *     case where the user legitimately cannot supply it.
 */
class ChangePassword extends BaseController
{
    /** Null when the caller may proceed, otherwise the response to return. */
    private function guard()
    {
        $id = (int) session()->get('user_id');
        if ($id <= 0) {
            return redirect()->to(base_url('admin/login'))->with('error', 'Please sign in first.');
        }

        return null;
    }

    public function index()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        return view('admin/change_password', ['title' => 'Set New Password']);
    }

    public function save(): \CodeIgniter\HTTP\RedirectResponse
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $rules = [
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $userId = (int) session()->get('user_id');
        $db     = \Config\Database::connect();

        $user = $db->table('nato_users')->select('id, password, must_change_password')
            ->where('id', $userId)->get()->getRowArray();

        if ($user === null) {
            return redirect()->to(base_url('admin/login'))->with('error', 'Session no longer valid.');
        }

        // A user in the forced-change state has just activated or been reset and
        // has no password they know. Everyone else must prove the current one,
        // so a stolen session alone cannot lock the owner out of their account.
        if ((int) $user['must_change_password'] !== 1) {
            $current = (string) $this->request->getPost('current_password');

            if ($current === '' || ! password_verify($current, (string) $user['password'])) {
                return redirect()->back()->with('errors', [
                    'current_password' => 'Enter your current password to change it.',
                ]);
            }
        }

        $db->table('nato_users')->where('id', $userId)->update([
            'password'             => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'must_change_password' => 0,
        ]);

        session()->set('must_change_password', 0);

        \App\Models\AuditModel::record('password_changed', [
            'description' => 'User changed their password',
        ]);

        return redirect()->to(base_url('admin/dashboard'))
            ->with('success', 'Password updated. Welcome to NATOPERA!');
    }
}
