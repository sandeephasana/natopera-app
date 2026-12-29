<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class SystemSettings extends BaseController
{
    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->db = \Config\Database::connect();
    }

    public function index(): string
    {
        $rows = $this->db->table('nato_system_settings')
            ->orderBy('group_name')->orderBy('setting_key')
            ->get()->getResultArray();

        $settings = [];
        foreach ($rows as $r) {
            $settings[$r['setting_key']] = $r;
        }

        return view('admin/system_settings/index', [
            'title'    => 'System Settings',
            'settings' => $settings,
        ]);
    }

    public function update(): \CodeIgniter\HTTP\RedirectResponse
    {
        $keys = $this->request->getPost('key') ?? [];
        $vals = $this->request->getPost('value') ?? [];

        foreach ($keys as $i => $key) {
            if (empty($key)) continue;
            $val = $vals[$i] ?? '';
            $exists = $this->db->table('nato_system_settings')->where('setting_key', $key)->countAllResults();
            if ($exists) {
                $this->db->table('nato_system_settings')
                    ->where('setting_key', $key)
                    ->update(['value' => $val, 'updated_at' => date('Y-m-d H:i:s')]);
            } else {
                $this->db->table('nato_system_settings')
                    ->insert(['setting_key' => $key, 'value' => $val, 'updated_at' => date('Y-m-d H:i:s')]);
            }
        }

        \App\Models\AuditModel::record('settings_updated', [
            'description' => 'System settings updated by super_admin',
        ]);

        return redirect()->back()->with('success', 'Settings saved.');
    }
}
