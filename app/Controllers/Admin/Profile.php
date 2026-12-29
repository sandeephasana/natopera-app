<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\NatoUserModel;

/**
 * Admin "My Account" page.
 *
 * E012.2: this controller used the legacy HR App\Models\User, which was deleted
 * in the nato_ refactor — every visit fatalled with "Class App\Models\User not
 * found", and the page is linked from the topbar for every admin role. Rewritten
 * onto NatoUserModel / nato_users. It also wrote a `name` column that nato_users
 * does not have (it stores first_name + last_name), so the update path could
 * never have worked either.
 */
class Profile extends BaseController
{
    /** Uploaded avatars live under FCPATH/uploads (public/uploads when served by spark). */
    private const AVATAR_DIR       = 'uploads/admins/';
    private const MAX_AVATAR_BYTES = 4194304; // 4 MB
    private const ALLOWED_MIMES    = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    private NatoUserModel $userModel;

    public function __construct()
    {
        $this->userModel = new NatoUserModel();
    }

    public function index()
    {
        $admin = $this->userModel->getById((int) session()->get('user_id'));
        if (!$admin) {
            return redirect()->to(base_url('admin/dashboard'))->with('error', 'Your profile could not be loaded.');
        }

        // The view shows one "Full Name"; nato_users stores first/last.
        $admin['name'] = NatoUserModel::displayName($admin);

        // getById() already joins nato_tenants — no second query for the org.
        $school = empty($admin['tenant_id']) ? null : [
            'name' => $admin['tenant_name'] ?? null,
            'logo' => $admin['tenant_logo'] ?? null,
            'type' => $admin['tenant_type'] ?? null,
        ];

        return view('admin/profile', [
            'title'  => 'My Profile',
            'admin'  => $admin,
            'school' => $school,
        ]);
    }

    public function update()
    {
        $adminId = (int) session()->get('user_id');
        $admin   = $this->userModel->getById($adminId);
        if (!$admin) {
            return redirect()->to(base_url('admin/dashboard'))->with('error', 'Your profile could not be loaded.');
        }

        $rules    = ['name' => 'required|min_length[2]|max_length[120]'];
        $password = (string) $this->request->getPost('password');
        // Only validate the password when they are actually changing it —
        // same minimum as Admin\ChangePassword.
        if ($password !== '') {
            $rules['password'] = 'min_length[8]';
        }
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $avatar = $this->resolveAvatar($admin['avatar'] ?? null);
        if ($avatar === false) {
            return redirect()->back()->with('error', 'That image could not be read. Please upload a JPG, PNG, WEBP or GIF under 4 MB.');
        }

        // Normalise the phone country code to "+NN" (defaults to +1).
        $cc = trim((string) $this->request->getPost('phone_country_code'));
        if ($cc === '') {
            $cc = '+1';
        } elseif ($cc[0] !== '+') {
            $cc = '+' . ltrim($cc, '+');
        }

        $name = NatoUserModel::splitName((string) $this->request->getPost('name'));
        $this->userModel->updateProfile($adminId, [
            'first_name'         => $name['first_name'],
            'last_name'          => $name['last_name'],
            'avatar'             => $avatar,
            'phone'              => trim((string) $this->request->getPost('phone')) ?: null,
            'phone_country_code' => $cc,
        ]);

        // Keep the shell (topbar name/avatar) in step with what was just saved.
        session()->set('user_name', trim($name['first_name'] . ' ' . $name['last_name']));
        session()->set('user_avatar', $avatar);

        \App\Models\AuditModel::record('profile_updated', [
            'tenant_id'   => $admin['tenant_id'] ?? null,
            'entity_type' => 'user',
            'entity_id'   => $adminId,
            'description' => 'Updated their own profile',
        ]);

        if ($password !== '') {
            // Reuse the model's password writer — it also clears any pending
            // reset tokens, so an old reset link cannot be replayed afterwards.
            $this->userModel->resetPassword($adminId, $password);
            \App\Models\AuditModel::record('password_changed', [
                'tenant_id'   => $admin['tenant_id'] ?? null,
                'entity_type' => 'user',
                'entity_id'   => $adminId,
                'description' => 'Changed their own password from the profile page',
            ]);
        }

        return redirect()->to(base_url('admin/profile'))->with('success', 'Profile updated successfully');
    }

    /**
     * Work out the avatar path to store.
     *
     * @return string|null|false Path to store, or false when the supplied image is invalid.
     */
    private function resolveAvatar(?string $current)
    {
        $dir = FCPATH . self::AVATAR_DIR;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return $current;
        }

        // Priority 1: cropped base64 payload from the cropper widget.
        $base64 = (string) $this->request->getPost('profile_image_base64');
        if ($base64 !== '') {
            $parts = explode(',', $base64, 2);
            if (count($parts) !== 2) {
                return false;
            }
            $bytes = base64_decode($parts[1], true);
            if ($bytes === false || strlen($bytes) > self::MAX_AVATAR_BYTES) {
                return false;
            }
            // Never trust the data URL's own mime — read it back from the bytes.
            $info = @getimagesizefromstring($bytes);
            if ($info === false || !in_array($info['mime'], self::ALLOWED_MIMES, true)) {
                return false;
            }
            $newName = 'cropped_' . time() . '_' . bin2hex(random_bytes(6)) . '.jpg';
            if (@file_put_contents($dir . $newName, $bytes) === false) {
                return $current;
            }
            return self::AVATAR_DIR . $newName;
        }

        // Priority 2: standard file upload.
        $file = $this->request->getFile('profile_image');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            if ($file->getSize() > self::MAX_AVATAR_BYTES
                || !in_array((string) $file->getMimeType(), self::ALLOWED_MIMES, true)) {
                return false;
            }
            $newName = $file->getRandomName();
            $file->move($dir, $newName);
            return self::AVATAR_DIR . $newName;
        }

        return $current;
    }
}
