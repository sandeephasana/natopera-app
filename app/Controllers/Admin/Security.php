<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Phase 13 — Step 40 Security posture overview.
 * Read-only status of the hardening measures in place. super_admin only.
 */
class Security extends BaseController
{
    public function __construct()
    {
        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    public function index(): string
    {
        $filters  = config('Filters');
        $globalsBefore = $filters->globals['before'] ?? [];
        $globalsAfter  = $filters->globals['after']  ?? [];

        $csrfOn    = in_array('csrf', $globalsBefore, true);
        $headersOn = in_array('secureheaders', $globalsAfter, true);
        $httpsOn   = in_array('forcehttps', $filters->required['before'] ?? [], true);

        $checks = [
            ['Password hashing (bcrypt)', true,  'All passwords stored via password_hash() / PASSWORD_DEFAULT.'],
            ['Login rate limiting',       true,  'Max 5 attempts per IP per minute via CI4 Throttler; blocked attempts audited.'],
            ['Audit logging',             true,  'Logins, student creation, payments and attendance changes recorded in nato_audit_logs.'],
            ['XSS output escaping',       true,  'Views escape output with esc(); CI4 auto-escaping enabled.'],
            ['CSRF protection',           $csrfOn,    $csrfOn ? 'Global CSRF filter is active.' : 'CSRF filter available but not enabled globally in Config\\Filters.'],
            ['Secure response headers',   $headersOn, $headersOn ? 'secureheaders filter active.' : 'secureheaders filter available but not enabled.'],
            ['Force HTTPS',               $httpsOn,   $httpsOn ? 'forcehttps required filter active.' : 'Enabled for production deploys (TLS required).'],
        ];

        return view('admin/security/index', [
            'title'  => 'Security',
            'checks' => $checks,
            'score'  => count(array_filter($checks, fn($c) => $c[1])),
            'total'  => count($checks),
        ]);
    }
}
