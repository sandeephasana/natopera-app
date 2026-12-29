<?php

namespace App\Controllers\Parents;

/**
 * Parent Profile (V1.6.001). Self-service account management for a parent:
 * update contact details, change password, review communication channels.
 * Operates only on the signed-in parent's own nato_parent_accounts row — no new
 * table, no student/academic data written here.
 */
class Profile extends BaseParent
{
    public function index(): string
    {
        $db  = \Config\Database::connect();
        $pid = (int) session()->get('parent_account_id');
        $account = $db->table('nato_parent_accounts')->where('id', $pid)->get()->getRowArray();

        return view('parent/profile', [
            'title'    => 'My Profile',
            'account'  => $account,
            'children' => $this->pm->children($this->pEmail, $this->pTenant),
        ]);
    }

    /** Update the parent's own contact details (name + phone). */
    public function update(): \CodeIgniter\HTTP\RedirectResponse
    {
        $pid = (int) session()->get('parent_account_id');
        if ($pid <= 0) {
            return redirect()->to(base_url('parent/profile'))->with('error', 'Session expired — please sign in again.');
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Name is required.');
        }

        \Config\Database::connect()->table('nato_parent_accounts')->where('id', $pid)->update([
            'name'               => $name,
            'phone'              => trim((string) $this->request->getPost('phone')) ?: null,
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: null,
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);

        // Keep the display name in session fresh.
        session()->set('user_name', $name);

        return redirect()->to(base_url('parent/profile'))->with('success', 'Profile updated.');
    }

    /** Change the parent's password (verifies the current one first). */
    public function changePassword(): \CodeIgniter\HTTP\RedirectResponse
    {
        $pid = (int) session()->get('parent_account_id');
        $db  = \Config\Database::connect();
        $account = $db->table('nato_parent_accounts')->where('id', $pid)->get()->getRowArray();
        if (! $account) {
            return redirect()->to(base_url('parent/profile'))->with('error', 'Session expired — please sign in again.');
        }

        $current = (string) $this->request->getPost('current_password');
        $new     = (string) $this->request->getPost('new_password');
        $confirm = (string) $this->request->getPost('confirm_password');

        if (! password_verify($current, (string) $account['password'])) {
            return redirect()->back()->with('error', 'Your current password is incorrect.');
        }
        if (strlen($new) < 8) {
            return redirect()->back()->with('error', 'New password must be at least 8 characters.');
        }
        if ($new !== $confirm) {
            return redirect()->back()->with('error', 'New passwords do not match.');
        }

        $db->table('nato_parent_accounts')->where('id', $pid)->update([
            'password'   => password_hash($new, PASSWORD_DEFAULT),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('parent/profile'))->with('success', 'Password changed.');
    }
}
