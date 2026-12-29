<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\NatoUserModel;
use App\Models\StudentAccountModel;
use App\Models\AuditModel;

class Auth extends BaseController
{
    private NatoUserModel $natoUser;
    private StudentAccountModel $studentAccount;

    /**
     * Branded admin-side login portals. Each authenticates against nato_users
     * and only admits its own role(s); rentals are split from regular affiliates
     * by the tenant's is_rental flag. (super_admin uses /admin/login.)
     */
    private const PORTALS = [
        'school' => [
            'roles' => ['school_admin', 'staff'], 'rental' => null,
            'title' => 'School Portal', 'desc' => "Sign in to manage your school's students, classes, finance and events.",
        ],
        'affiliate' => [
            'roles' => ['affiliate_admin'], 'rental' => 0,
            'title' => 'Affiliate Portal', 'desc' => 'Sign in to manage your affiliate students, classes and payments.',
        ],
        'rental-affiliate' => [
            'roles' => ['affiliate_admin'], 'rental' => 1,
            'title' => 'Rental Affiliate Portal', 'desc' => 'Sign in to manage your studio rentals, scheduling and billing.',
        ],
    ];

    public function __construct()
    {
        $this->natoUser = new NatoUserModel();
        $this->studentAccount = new StudentAccountModel();
        helper('cookie');
    }

    // ─── Admin / School / Affiliate Login ──────────────────────────────

    public function adminLogin(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $this->tryRememberMe();
        if ($this->isLoggedIn()) return $this->redirectByRole();
        return view('auth/admin_login');
    }

    public function adminLoginProcess(): \CodeIgniter\HTTP\RedirectResponse
    {
        $email    = trim($this->request->getPost('email'));
        $password = $this->request->getPost('password');
        $remember = (bool) $this->request->getPost('remember');

        // Step 40: rate-limit login attempts per IP
        if (!$this->loginThrottle()) {
            AuditModel::record('login_failed', ['email' => $email, 'description' => 'Rate limit exceeded for ' . $email]);
            return redirect()->back()->with('error', 'Too many attempts. Please wait a minute and try again.');
        }

        $user = $this->natoUser->authenticate($email, $password, null, ['super_admin', 'school_admin', 'affiliate_admin', 'staff', 'teacher']);

        if (!$user) {
            AuditModel::record('login_failed', ['email' => $email, 'description' => 'Invalid credentials for ' . $email]);
            return redirect()->back()->with('error', 'Invalid email or password.');
        }

        // Admin panel is for super_admin, school_admin, affiliate_admin, staff, teacher
        if (!in_array($user['role'], ['super_admin', 'school_admin', 'affiliate_admin', 'staff', 'teacher'])) {
            AuditModel::record('login_failed', ['email' => $email, 'user_id' => $user['id'], 'tenant_id' => $user['tenant_id'] ?? null, 'description' => 'Wrong portal for role ' . $user['role']]);
            return redirect()->back()->with('error', 'Access denied for this login portal.');
        }

        if ($blocked = $this->blockArchivedTenant((int) ($user['tenant_id'] ?? 0), $email, 'admin')) {
            return $blocked;
        }

        $this->setNatoSession($user);
        AuditModel::record('login', ['description' => $user['role'] . ' signed in via admin portal']);

        $redirect = redirect()->to(base_url($this->dashboardFor($user)));

        if ($remember) {
            $token = $this->makeRememberToken($user['id']);
            $redirect->setCookie('nato_remember', $token, 86400 * 30);
            $redirect->setCookie('remember_email', $email, 86400 * 30);
        }

        return $redirect;
    }

    // ─── School / Affiliate / Rental-Affiliate branded portals ─────────

    public function portalLogin(string $portal): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $cfg = self::PORTALS[$portal] ?? null;
        if (!$cfg) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $this->tryRememberMe();
        if ($this->isLoggedIn()) return $this->redirectByRole();

        return view('auth/admin_login', [
            'loginAction' => $portal . '/login',
            'portalTitle' => $cfg['title'],
            'portalDesc'  => $cfg['desc'],
        ]);
    }

    public function portalLoginProcess(string $portal): \CodeIgniter\HTTP\RedirectResponse
    {
        $cfg = self::PORTALS[$portal] ?? null;
        if (!$cfg) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $email    = trim($this->request->getPost('email'));
        $password = $this->request->getPost('password');
        $remember = (bool) $this->request->getPost('remember');

        if (!$this->loginThrottle()) {
            AuditModel::record('login_failed', ['email' => $email, 'description' => 'Rate limit exceeded (' . $portal . ') for ' . $email]);
            return redirect()->back()->with('error', 'Too many attempts. Please wait a minute and try again.');
        }

        $user = $this->natoUser->authenticate($email, $password, null, $cfg['roles']);
        if (!$user) {
            AuditModel::record('login_failed', ['email' => $email, 'description' => 'Invalid ' . $portal . ' login for ' . $email]);
            return redirect()->back()->with('error', 'Invalid email or password.');
        }

        // Role must match the portal.
        if (!in_array($user['role'], $cfg['roles'], true)) {
            AuditModel::record('login_failed', ['email' => $email, 'user_id' => $user['id'], 'tenant_id' => $user['tenant_id'] ?? null, 'description' => 'Wrong portal (' . $portal . ') for role ' . $user['role']]);
            return redirect()->back()->with('error', 'This portal isn\'t for your account. Please use your correct login page.');
        }

        // Affiliate vs Rental-Affiliate split by the tenant's is_rental flag.
        if ($cfg['rental'] !== null && (int) ($user['is_rental'] ?? 0) !== $cfg['rental']) {
            $correct = !empty($user['is_rental']) ? 'rental-affiliate/login' : 'affiliate/login';
            return redirect()->to(base_url($correct))
                ->with('error', 'Please use the ' . (!empty($user['is_rental']) ? 'Rental Affiliate' : 'Affiliate') . ' login.');
        }

        if ($blocked = $this->blockArchivedTenant((int) ($user['tenant_id'] ?? 0), $email, $portal)) {
            return $blocked;
        }

        $this->setNatoSession($user);
        AuditModel::record('login', ['description' => $user['role'] . ' signed in via ' . $portal . ' portal']);

        $redirect = redirect()->to(base_url($this->dashboardFor($user)));
        if ($remember) {
            $token = $this->makeRememberToken($user['id']);
            $redirect->setCookie('nato_remember', $token, 86400 * 30);
            $redirect->setCookie('remember_email', $email, 86400 * 30);
        }
        return $redirect;
    }

    // ─── Student Login ─────────────────────────────────────────────────

    public function studentLogin(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $this->tryRememberMe();
        if ($this->isLoggedIn() && session()->get('user_role') === 'student') {
            return redirect()->to(base_url('student/dashboard'));
        }
        return view('auth/student_login');
    }

    public function studentLoginProcess(): \CodeIgniter\HTTP\RedirectResponse
    {
        // V2.0.012: students sign in with their Student Login ID (accounts.username),
        // not an email. Accept `login_id` (fallback to legacy `email` field name).
        $email    = trim($this->request->getPost('login_id') ?? $this->request->getPost('email') ?? '');
        $password = $this->request->getPost('password');
        $remember = (bool) $this->request->getPost('remember');

        if (!$this->loginThrottle()) {
            AuditModel::record('login_failed', ['email' => $email, 'description' => 'Rate limit exceeded (student) for ' . $email]);
            return redirect()->back()->with('error', 'Too many attempts. Please wait a minute and try again.');
        }

        // Students authenticate against nato_student_accounts (not nato_users)
        $loginInfo = $this->studentAccount->authenticate($email, $password);

        if (!$loginInfo) {
            AuditModel::record('login_failed', ['email' => $email, 'description' => 'Invalid student login for ' . $email]);
            return redirect()->back()->with('error', 'Invalid Login ID or password.');
        }

        if ($blocked = $this->blockArchivedTenant((int) ($loginInfo['tenant_id'] ?? 0), $email, 'student')) {
            return $blocked;
        }

        $this->setStudentSession($loginInfo);
        AuditModel::record('login', ['tenant_id' => $loginInfo['tenant_id'], 'description' => 'student signed in']);

        
        $redirect = redirect()->to(base_url('student/dashboard'));

        if ($remember) {
            // $loginInfo['id'] is nato_students.id — what nato_auth_tokens.student_id
            // stores and what tryRememberMe() resolves via getByStudentId().
            $token = $this->makeStudentRememberToken((int) $loginInfo['id']);
            $redirect->setCookie('nato_remember', $token, 86400 * 30);
            $redirect->setCookie('remember_email', $email, 86400 * 30);
        }

        return $redirect;
    }

    // ─── Teacher Login ─────────────────────────────────────────────────

    public function teacherLogin(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $this->tryRememberMe();
        if ($this->isLoggedIn() && in_array(session()->get('user_role'), ['teacher', 'asst_teacher'])) {
            return redirect()->to(base_url('teacher/dashboard'));
        }
        return view('auth/teacher_login');
    }

    public function teacherLoginProcess(): \CodeIgniter\HTTP\RedirectResponse
    {
        $email    = trim($this->request->getPost('email'));
        $password = $this->request->getPost('password');
        $remember = (bool) $this->request->getPost('remember');

        if (!$this->loginThrottle()) {
            AuditModel::record('login_failed', ['email' => $email, 'description' => 'Rate limit exceeded (teacher) for ' . $email]);
            return redirect()->back()->with('error', 'Too many attempts. Please wait a minute and try again.');
        }

        $user = $this->natoUser->authenticate($email, $password, null, ['teacher', 'asst_teacher']);

        if (!$user || !in_array($user['role'], ['teacher', 'asst_teacher'])) {
            AuditModel::record('login_failed', ['email' => $email, 'description' => 'Invalid teacher login for ' . $email]);
            return redirect()->back()->with('error', 'Invalid email or password.');
        }

        if ($blocked = $this->blockArchivedTenant((int) ($user['tenant_id'] ?? 0), $email, 'teacher')) {
            return $blocked;
        }

        $this->setNatoSession($user);
        AuditModel::record('login', ['description' => $user['role'] . ' signed in']);

        $redirect = redirect()->to(base_url('teacher/dashboard'));

        if ($remember) {
            $token = $this->makeRememberToken($user['id']);
            $redirect->setCookie('nato_remember', $token, 86400 * 30);
            $redirect->setCookie('remember_email', $email, 86400 * 30);
        }

        return $redirect;
    }

    // ─── Parent Portal Login ───────────────────────────────────────────

    public function parentLogin(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if ($this->isLoggedIn() && session()->get('user_role') === 'parent') {
            return redirect()->to(base_url('parent/dashboard'));
        }
        return view('auth/parent_login');
    }

    public function parentLoginProcess(): \CodeIgniter\HTTP\RedirectResponse
    {
        $email    = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');

        if (!$this->loginThrottle()) {
            return redirect()->back()->with('error', 'Too many attempts. Please wait a minute and try again.');
        }

        $pm       = new \App\Models\ParentModel();
        $accounts = $pm->authenticateAll($email, $password);
        if (empty($accounts)) {
            AuditModel::record('login_failed', ['email' => $email, 'description' => 'Invalid parent login for ' . $email]);
            return redirect()->back()->with('error', 'Invalid email or password.');
        }

        // E012.1: a parent may hold accounts at several schools, so drop the
        // individual accounts that are archived or have the portal switched off
        // rather than refusing the whole sign-in.
        $tenants  = new \App\Models\TenantModel();
        $pls      = new \App\Libraries\PlanLimitService();
        $usable   = array_values(array_filter(
            $accounts,
            static fn ($a) => $tenants->isOperational((int) $a['tenant_id'])
                && $pls->featureEnabled((int) $a['tenant_id'], 'parent_portal')
        ));
        if (empty($usable)) {
            AuditModel::record('login_failed', [
                'tenant_id'   => (int) ($accounts[0]['tenant_id'] ?? 0),
                'email'       => $email,
                'description' => 'Parent login blocked — archived tenant or parent_portal disabled for ' . $email,
            ]);
            return redirect()->back()->with('error', 'The Parent Portal is not available for your school. Please contact your school.');
        }
        $accounts = $usable;

        if (count($accounts) === 1) {
            $acct = $accounts[0];
            $this->setParentSession($acct, $pm->children($acct['email'], (int) $acct['tenant_id']));
            AuditModel::record('login', ['tenant_id' => $acct['tenant_id'], 'description' => 'parent signed in']);
            return redirect()->to(base_url('parent/dashboard'));
        }

        // Parent has accounts at multiple schools — let them choose.
        $safe = array_map(fn($a) => [
            'id'          => (int) $a['id'],
            'tenant_id'   => (int) $a['tenant_id'],
            'email'       => $a['email'],
            'name'        => $a['name'],
            'tenant_name' => $a['tenant_name'],
            'tenant_logo' => $a['tenant_logo'],
        ], $accounts);
        session()->setFlashdata('parent_picker_accounts', $safe);
        return redirect()->to(base_url('parent/school-picker'));
    }

    /** First-time: a parent sets a password using their on-file parent email. */
    public function parentClaim(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if ($this->isLoggedIn() && session()->get('user_role') === 'parent') {
            return redirect()->to(base_url('parent/dashboard'));
        }
        return view('auth/parent_claim');
    }

    public function parentClaimProcess(): \CodeIgniter\HTTP\RedirectResponse
    {
        $email    = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');
        $name     = trim((string) $this->request->getPost('name'));

        if (strlen($password) < 6) {
            return redirect()->back()->withInput()->with('error', 'Password must be at least 6 characters.');
        }
        $pm  = new \App\Models\ParentModel();
        $res = $pm->claim($email, $password, $name ?: null);
        if (!$res['ok']) {
            return redirect()->back()->withInput()->with('error', $res['msg']);
        }
        // auto-login — scope to the tenant we just created the account in
        $acct = $pm->authenticate($email, $password, (int) $res['tenant_id']);
        if ($acct) {
            $children = $pm->children($acct['email'], (int) $acct['tenant_id']);

            // Branded welcome email (best-effort; no-op without Brevo).
            try {
                $brand = \App\Libraries\EmailTemplate::brandFor((int) $acct['tenant_id']);
                $kids  = array_map(fn ($c) => $c['name'], $children);
                $html  = \App\Libraries\EmailTemplate::build([
                    'school'    => $brand,
                    'title'     => 'Your parent account is ready',
                    'greeting'  => 'Hi ' . ($acct['name'] ?: 'there') . ',',
                    'intro'     => 'Welcome to the <strong>' . esc($brand['name']) . '</strong> parent portal. You can follow your '
                                 . (count($kids) === 1 ? 'child\'s' : 'children\'s') . ' classes, attendance, fees, performance and notifications — and pay fees online — all from one login.',
                    'rows'      => array_filter([
                        'Children' => $kids ? esc(implode(', ', $kids)) : null,
                        'Portal'   => '<a href="' . base_url('parent/login') . '">' . base_url('parent/login') . '</a>',
                        'Login'    => esc($acct['email']),
                    ]),
                    'cta'       => ['label' => 'Open Parent Portal', 'url' => base_url('parent/dashboard')],
                    'note'      => 'You will also receive updates here whenever your school posts something for your child.',
                    'preheader' => 'Welcome to the ' . $brand['name'] . ' parent portal',
                ]);
                (new \App\Libraries\EmailService())->send($acct['email'], 'Welcome to ' . $brand['name'] . ' — Parent Portal', $html, ['wrap' => false]);
            } catch (\Throwable $e) { log_message('error', 'Parent welcome email failed: ' . $e->getMessage()); }

            $this->setParentSession($acct, $children);
            return redirect()->to(base_url('parent/dashboard'));
        }
        return redirect()->to(base_url('parent/login'))->with('success', 'Account created — please sign in.');
    }

    /** School picker — shown when the same email+password matches accounts at multiple tenants. */
    public function parentSchoolPicker(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if ($this->isLoggedIn() && session()->get('user_role') === 'parent') {
            return redirect()->to(base_url('parent/dashboard'));
        }
        $options = session()->getFlashdata('parent_picker_accounts');
        if (!$options) {
            return redirect()->to(base_url('parent/login'))->with('error', 'Session expired — please sign in again.');
        }
        session()->setFlashdata('parent_picker_accounts', $options); // keep alive for the POST
        return view('auth/parent_school_picker', ['options' => $options]);
    }

    public function parentSchoolSelect(): \CodeIgniter\HTTP\RedirectResponse
    {
        $options  = session()->getFlashdata('parent_picker_accounts');
        $tenantId = (int) $this->request->getPost('tenant_id');
        if (!$options || !$tenantId) {
            return redirect()->to(base_url('parent/login'))->with('error', 'Session expired — please sign in again.');
        }
        $acct = null;
        foreach ($options as $opt) {
            if ((int) $opt['tenant_id'] === $tenantId) { $acct = $opt; break; }
        }
        if (!$acct) {
            return redirect()->to(base_url('parent/login'))->with('error', 'Invalid selection.');
        }
        $pm = new \App\Models\ParentModel();
        $this->setParentSession($acct, $pm->children($acct['email'], $tenantId));
        AuditModel::record('login', ['tenant_id' => $tenantId, 'description' => 'parent signed in via school picker']);
        return redirect()->to(base_url('parent/dashboard'));
    }

    private function setParentSession(array $acct, array $children): void
    {
        // Session-fixation defense (V1.9.001): issue a fresh session ID at the
        // moment of authentication; regenerateDestroy=true drops the old one.
        session()->regenerate(true);
        session()->set([
            'user_id'         => null,
            'parent_account_id' => (int) $acct['id'],
            'parent_email'    => $acct['email'],
            'tenant_id'       => (int) $acct['tenant_id'],
            'user_role'       => 'parent',
            'user_email'      => $acct['email'],
            'user_name'       => $acct['name'] ?: 'Parent',
            'user_avatar'     => 'assets/images/users/avatar-1.jpg',
            'tenant_name'     => $acct['tenant_name'] ?? null,
            'tenant_logo'     => $acct['tenant_logo'] ?? null,
            'active_child_id' => (int) ($children[0]['id'] ?? 0),
            'isLoggedIn'      => true,
        ]);
    }

    // ─── Self-Registration via token ──────────────────────────────────

    public function studentRegister(string $token): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $model = new \App\Models\AdminStudentModel();
        $link  = $model->getRegLinkByToken($token);

        if (!$link) {
            return redirect()->to(base_url('student/login'))
                ->with('error', 'This registration link is invalid or has expired.');
        }

        // Load school name for display
        $tenant = \Config\Database::connect()->table('nato_tenants')->where('id', $link['tenant_id'])->get()->getRowArray();

        return view('auth/student_register', [
            'token'  => $token,
            'link'   => $link,
            'tenant' => $tenant,
        ]);
    }

    // ─── Permanent school registration URL (V1.2.0) ────────────────────
    // /school/{slug}/register — every active school has one automatically.
    // No token, no expiry, no usage limit. Renders the SAME view and runs the
    // SAME registration logic as a generated link; only tenant resolution
    // differs (slug → tenant instead of token → tenant).

    /** GET /school/{slug}/register */
    public function schoolRegister(string $slug): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $svc    = new \App\Services\PublicSchoolService();
        $tenant = $svc->resolve($slug);

        // Unknown / inactive / suspended / archived / opted-out → standard 404.
        if ($tenant === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('auth/student_register', [
            'token'  => null,
            'slug'   => $tenant['slug'],
            'link'   => $svc->virtualLink($tenant),
            'tenant' => $tenant,
            'brand'  => $svc->brand($tenant),
            'canonical' => $svc->registrationUrl($tenant['slug']),
        ]);
    }

    /**
     * V4.7.001 — PUBLIC school documents for PROSPECTIVE students.
     *
     * GET /school/{slug}/terms-conditions
     * GET /school/{slug}/waiver-form
     *
     * The registration form requires agreement to these documents, but the person
     * filling it in has no account yet, so the signed-in /student/... routes are
     * unreachable for them. These twins are resolved by SLUG through the same
     * PublicSchoolService::resolve() that gates the registration page itself, so
     * there is no tenant_id in the URL to forge and the visibility rules
     * (active, non-rental, registration-enabled, not archived) are identical.
     *
     * Content still comes from nato_tenants via ConsentService — no second store.
     */
    public function schoolTerms(string $slug)
    {
        return $this->publicDocument($slug, 'terms');
    }

    public function schoolWaiver(string $slug)
    {
        return $this->publicDocument($slug, 'waiver');
    }

    private function publicDocument(string $slug, string $type): string
    {
        $svc    = new \App\Services\PublicSchoolService();
        $tenant = $svc->resolve($slug);

        // Unknown / inactive / suspended / archived / rental / opted-out → 404,
        // exactly as the registration page treats the same slug.
        if ($tenant === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // The tenant comes ONLY from the resolved slug — never from the request.
        $body = (new \App\Libraries\ConsentService())->document((int) $tenant['id'], $type);
        if ($body === null) {
            // Empty-document rule: a document the school never wrote has no page.
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('auth/school_document', [
            'heading'     => \App\Libraries\ConsentService::label($type),
            'body'        => $body,
            'schoolName'  => $tenant['name'] ?? 'Your school',
            'registerUrl' => $svc->registrationUrl($tenant['slug']),
        ]);
    }

    /** POST /school/{slug}/register */
    public function schoolRegisterProcess(string $slug): \CodeIgniter\HTTP\RedirectResponse
    {
        // Public endpoint — throttle before doing any work.
        if (service('throttler')->check('pubreg_' . md5($this->request->getIPAddress()), 10, MINUTE) === false) {
            return redirect()->back()->withInput()
                ->with('error', 'Too many attempts. Please wait a moment and try again.');
        }

        $svc    = new \App\Services\PublicSchoolService();
        $tenant = $svc->resolve($slug);

        if ($tenant === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // The tenant always comes from the resolved slug — never from the form.
        return $this->completeStudentRegistration($svc->virtualLink($tenant), null);
    }

    public function studentRegisterProcess(): \CodeIgniter\HTTP\RedirectResponse
    {
        $token = $this->request->getPost('token');
        $model = new \App\Models\AdminStudentModel();
        $link  = $model->getRegLinkByToken($token);

        if (!$link) {
            return redirect()->to(base_url('student/login'))
                ->with('error', 'Registration link expired or invalid.');
        }

        return $this->completeStudentRegistration($link, $token);
    }

    /**
     * The single implementation of student self-registration.
     *
     * Both public entry points end here, differing only in how the school was
     * resolved:
     *   • generated link      — token  → nato_reg_links → $link
     *   • permanent school URL — slug  → tenant         → virtual $link
     *
     * @param array       $link  a reg-link row, or the virtual link built from a slug
     * @param string|null $token null for the permanent URL (nothing to meter)
     */
    private function completeStudentRegistration(array $link, ?string $token): \CodeIgniter\HTTP\RedirectResponse
    {
        $model = new \App\Models\AdminStudentModel();

        // Plan student-limit / expiry guard — block self-registration when the school is full or expired.
        $gate = (new \App\Libraries\PlanLimitService())->canCreate((int) $link['tenant_id'], 'students');
        if (!$gate['allowed']) {
            return redirect()->back()->withInput()->with('error',
                $gate['expired'] ?? false
                    ? 'Registration is temporarily unavailable. Please contact your school.'
                    : 'This school has reached its student capacity. Please contact your school to be added.');
        }

        // V2.0.012: students have no email — the parent email is the required contact.
        // The Student Login ID defaults to the generated student code (changeable later).
        $rules = [
            'first_name'   => 'required|min_length[2]',
            'parent_email' => 'required|valid_email',
            'password'     => 'required|min_length[6]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $user = [
            'tenant_id'  => $link['tenant_id'],
            'first_name' => trim($this->request->getPost('first_name')),
            'last_name'  => trim($this->request->getPost('last_name')),
            'password'   => $this->request->getPost('password'),
            'phone'      => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code((int) $link['tenant_id']),
            'status'     => 'pending',   // self-registered → awaits school approval before login
        ];
        $rawDob = trim((string) $this->request->getPost('dob'));
        $parsedDob = null;
        if ($rawDob !== '') {
            if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $rawDob, $m)) {
                $parsedDob = sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[1], (int)$m[2]);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDob)) {
                $parsedDob = $rawDob;
            } else {
                $ts = strtotime($rawDob);
                if ($ts !== false) {
                    $parsedDob = date('Y-m-d', $ts);
                }
            }
        }

        // V2.4.000 — DOB and Grade/Class are now mandatory. DOB arrives as free
        // text (mm/dd/yyyy) on this public form, so it is validated on the PARSED
        // value above rather than through a CI rule: unparseable input lands here
        // as null. student_age() also rejects a future date, and checkdate()
        // rejects impossible calendar dates such as 02/31/2015.
        $gradeRaw = trim((string) $this->request->getPost('grade_level'));
        $profileErrors = [];
        if ($parsedDob === null) {
            $profileErrors['dob'] = 'Date of Birth is required (mm/dd/yyyy).';
        } else {
            [$py, $pm, $pd] = array_map('intval', explode('-', $parsedDob));
            if (!checkdate($pm, $pd, $py) || student_age($parsedDob) === null) {
                $profileErrors['dob'] = 'Enter a valid Date of Birth (mm/dd/yyyy).';
            }
        }
        if (!valid_grade_level($gradeRaw)) {
            $profileErrors['grade_level'] = 'Grade / Class is required — please select a valid option.';
        }

        // V4.7.000 — Terms & Waiver consent, validated SERVER-SIDE. A document is
        // only required when this tenant actually has one (empty-document rule),
        // and the two are independent. The tenant comes from $link, which the
        // caller resolved from the URL slug — never from the form.
        $consentSvc = new \App\Libraries\ConsentService();
        $consentReq = $consentSvc->requirements((int) $link['tenant_id']);
        $consentNow = date('Y-m-d H:i:s');
        $consentIp  = $this->request->getIPAddress();
        $consent    = [];

        if ($consentReq['terms']) {
            if ($this->request->getPost('accept_terms')) {
                $consent['terms_accepted_at'] = $consentNow;
            } else {
                $profileErrors['accept_terms'] = 'You must agree to the Terms & Conditions to register.';
            }
        }
        if ($consentReq['waiver']) {
            if ($this->request->getPost('accept_waiver')) {
                $consent['waiver_accepted_at'] = $consentNow;
            } else {
                $profileErrors['accept_waiver'] = 'You must agree to the Waiver Form to register.';
            }
        }
        if ($this->request->getPost('email_consent')) {
            $consent['email_consent']    = 1;
            $consent['email_consent_at'] = $consentNow;
        }
        if ($consent) {
            $consent['consent_ip'] = $consentIp;
        }

        if ($profileErrors) {
            return redirect()->back()->withInput()->with('errors', $profileErrors);
        }

        $profile = [
            'dob'          => $parsedDob,
            'grade_level'  => (int) $gradeRaw,
            'gender'       => $this->request->getPost('gender')        ?: null,
            'parent_name'  => $this->request->getPost('parent_name'),
            'parent_email' => $this->request->getPost('parent_email'),
            'parent_phone' => $this->request->getPost('parent_phone'),
            'parent_phone_country_code' => $this->request->getPost('parent_phone_country_code') ?: default_country_code((int) $link['tenant_id']),
        ] + $consent;   // V4.7.000 — consent timestamps recorded with the student row

        // V2.0.029: duplicate-registration prevention — same first name + last
        // name (case-insensitive, trimmed) + DOB already registered at this
        // school, regardless of pending/approved status.
        // V2.4.000: DOB is mandatory above, so this now runs for EVERY
        // registration. The null-guard is kept as a belt-and-braces safety net;
        // the rule itself is unchanged.
        if ($parsedDob !== null && $model->hasDuplicateRegistration((int) $link['tenant_id'], $user['first_name'], $user['last_name'], $parsedDob)) {
            return redirect()->back()->withInput()->with('errors',
                ['Your registration is being processed. Please wait for the registration approval email.']);
        }

        $studentId = $model->createStudent($user, $profile);

        // Usage is only metered for generated links. The permanent school URL
        // has no token, no expiry and no usage cap, so there is nothing to count.
        if ($token !== null && $token !== '') {
            $model->incrementRegLinkUsage($token);
        }

        // Notify the school (in-app + email) and welcome the student.
        $fullName = trim($user['first_name'] . ' ' . $user['last_name']);
        $tenant   = \Config\Database::connect()->table('nato_tenants')
            ->select('name')->where('id', $link['tenant_id'])->get()->getRowArray();
        $schoolName = $tenant['name'] ?? 'your school';

        // V4.6.000 — affiliate_admin added. Affiliates are their own tenant and
        // their administrator holds role 'affiliate_admin', so a registration on
        // an affiliate's public URL resolved to ZERO recipients here and
        // Notifier::dispatch() returned silently (`if (!$users) return 0;`).
        // Schools are unaffected: they have no affiliate_admin users, so the
        // recipient set for a school tenant is byte-identical to before.
        (new \App\Libraries\Notifier())->notifyRoles($link['tenant_id'], ['school_admin', 'staff', 'affiliate_admin'], [
            'type'  => 'enrollment',
            'title' => 'New student — approval needed',
            'body'  => $fullName . ' registered via your link and is awaiting approval'
                . (!empty($profile['parent_email']) ? ' (parent: ' . $profile['parent_email'] . ')' : '') . '.',
            'link'  => 'admin/students?status=pending',
            'icon'  => 'ri-user-add-line',
        ]);

        // Registration-received email to the PARENT (V2.0.026: no login details here —
        // the account isn't active until the school approves it). Best-effort; no-op w/o Brevo.
        try {
            $brand       = \App\Libraries\EmailTemplate::brandFor((int) $link['tenant_id']);
            $parentEmail = $profile['parent_email'] ?? null;
            if ($parentEmail) {
                $html = \App\Libraries\EmailTemplate::build([
                    'school'    => $brand,
                    'title'     => 'Welcome to ' . $brand['name'],
                    'greeting'  => 'Hi,',
                    'intro'     => 'Thank you for registering <strong>' . esc($user['first_name']) . '</strong> with <strong>' . esc($schoolName) . '</strong>.'
                        . ' Your registration has been received successfully and is currently awaiting school approval.',
                    'panel'     => '<strong style="color:#d97706;">⏳ Pending approval</strong> — once the school approves the registration, you will receive another email containing your child\'s Student Login ID and instructions to access the NATOPERA Student Portal.',
                    'preheader' => 'Registration at ' . $schoolName . ' was received',
                ]);
                (new \App\Libraries\EmailService())->send($parentEmail, 'Welcome to ' . $schoolName, $html, ['wrap' => false]);
            }
        } catch (\Throwable $e) { log_message('error', 'Student registration email failed: ' . $e->getMessage()); }

        // V1.2.000 — school-side 👏 celebration (non-blocking burst for the school's administrators,
        // name + "Pending approval" + Review action). Duplicates were refused above, so this is a
        // genuinely new registration; keyed by the new student id.
        (new \App\Services\CelebrationService())->registrationReceived(
            (int) $link['tenant_id'], (int) $studentId, $fullName, $profile['parent_email'] ?? null, (string) $schoolName
        );

        // V1.2.000 — one-shot public celebration on the login page for the registrant (flash only; nothing stored).
        \App\Services\CelebrationService::flashPublic([
            'kind'    => 'registration_submitted', 'level' => 'burst', 'icon' => 'ri-mail-check-line',
            'title'   => 'Registration submitted!',
            'message' => $fullName . '\'s registration was sent to ' . $schoolName . '. You can sign in as soon as the school approves it — watch the parent inbox for the Student Login ID.',
            'meta'    => ['theme' => 'mini', 'chip' => 'Pending approval', 'chip_tone' => 'pending'],
        ]);

        // Pending school approval — NO auto-login until the school activates them.
        return redirect()->to(base_url('student/login'))
            ->with('success', 'Thanks! Your registration was submitted to ' . esc($schoolName)
                . ' and is awaiting approval. You can sign in once your school activates your account.');
    }

    // ─── Forgot Password ──────────────────────────────────────────────

    public function forgotPassword(): string
    {
        return view('auth/forgot_password');
    }

    public function forgotPasswordProcess(): \CodeIgniter\HTTP\RedirectResponse
    {
        $email = trim($this->request->getPost('email'));
        $user  = $this->natoUser->getByEmail($email);

        // Always show success to prevent email enumeration
        if ($user) {
            $token    = $this->natoUser->createPasswordReset((int) $user['id']);
            $resetUrl = base_url('reset-password/' . $token);

            // Branded reset email (best-effort; no-op without Brevo).
            try {
                $brand = \App\Libraries\EmailTemplate::brandFor(isset($user['tenant_id']) ? (int) $user['tenant_id'] : null);
                $html  = \App\Libraries\EmailTemplate::build([
                    'school'    => $brand,
                    'title'     => 'Reset your password',
                    'greeting'  => 'Hi ' . esc($user['name'] ?? 'there') . ',',
                    'intro'     => 'We received a request to reset the password for your <strong>' . esc($brand['name'])
                                 . '</strong> account. Click the button below to choose a new password. '
                                 . 'This link expires in 1 hour and can be used once.',
                    'cta'       => ['label' => 'Reset Password', 'url' => $resetUrl],
                    'note'      => 'If you did not request this, you can safely ignore this email — your password will not change.',
                    'preheader' => 'Reset your ' . $brand['name'] . ' password',
                ]);
                (new \App\Libraries\EmailService())->send($user['email'], 'Reset your ' . $brand['name'] . ' password', $html, ['wrap' => false]);
            } catch (\Throwable $e) {
                log_message('error', 'Password reset email failed: ' . $e->getMessage());
            }

            // SECURITY: never write the reset token to logs in production — it
            // is a live credential. Dev-only convenience for local testing.
            if (ENVIRONMENT !== 'production') {
                log_message('debug', "[dev] Password reset URL for {$email}: {$resetUrl}");
            }
        }

        return redirect()->back()->with('success', 'If that email exists, a reset link has been sent.');
    }

    public function resetPassword(string $token): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $record = $this->natoUser->getValidResetToken($token);
        if (!$record) {
            return redirect()->to(base_url('admin/login'))->with('error', 'Invalid or expired reset link.');
        }
        return view('auth/reset_password', ['token' => $token]);
    }

    public function resetPasswordProcess(): \CodeIgniter\HTTP\RedirectResponse
    {
        $token    = $this->request->getPost('token');
        $password = $this->request->getPost('password');
        $confirm  = $this->request->getPost('confirm_password');

        if ($password !== $confirm) {
            return redirect()->back()->with('error', 'Passwords do not match.');
        }
        if (strlen($password) < 8) {
            return redirect()->back()->with('error', 'Password must be at least 8 characters.');
        }

        $record = $this->natoUser->getValidResetToken($token);
        if (!$record) {
            return redirect()->to(base_url('admin/login'))->with('error', 'Invalid or expired reset link.');
        }

        $this->natoUser->resetPassword((int) $record['user_id'], $password);
        return redirect()->to(base_url('admin/login'))->with('success', 'Password updated. Please login.');
    }

    // ─── Student Forgot Password (V2.0.030) ─────────────────────────────
    // Same flow/shape as forgotPassword()/resetPassword() above, but looks
    // students up by student_login_id (they have no email of their own —
    // V2.0.012) and emails the reset link to the registered parent_email.
    // Token generation, hashing, expiry, and password hashing all reuse the
    // identical pattern via StudentAccountModel's mirrored methods.

    public function studentForgotPassword(): string
    {
        return view('auth/student_forgot_password');
    }

    public function studentForgotPasswordProcess(): \CodeIgniter\HTTP\RedirectResponse
    {
        $loginId = trim((string) $this->request->getPost('student_login_id'));
        $model   = new \App\Models\StudentAccountModel();
        $student = $loginId !== '' ? $model->getByLoginId($loginId) : null;

        // Always show the same message to prevent Student Login ID enumeration.
        if ($student && !empty($student['parent_email'])) {
            $token    = $model->createPasswordReset((int) $student['id']);
            $resetUrl = base_url('student/reset-password/' . $token);

            try {
                $brand = \App\Libraries\EmailTemplate::brandFor((int) $student['tenant_id']);
                $name  = trim($student['first_name'] . ' ' . $student['last_name']);
                $html  = \App\Libraries\EmailTemplate::build([
                    'school'    => $brand,
                    'title'     => 'Reset your password',
                    'greeting'  => 'Hi,',
                    'intro'     => 'We received a request to reset the password for <strong>' . esc($name)
                                 . '</strong>\'s <strong>' . esc($brand['name'])
                                 . '</strong> student portal account. Click the button below to choose a new password. '
                                 . 'This link expires in 1 hour and can be used once.',
                    'cta'       => ['label' => 'Reset Password', 'url' => $resetUrl],
                    // V3.3.000 — standard identity block. No token, no password.
                    'identity'  => (int) $student['id'],
                    'note'      => 'If you did not request this, you can safely ignore this email — the password will not change.',
                    'preheader' => 'Reset your ' . $brand['name'] . ' student portal password',
                ]);
                (new \App\Libraries\EmailService())->send($student['parent_email'], 'Reset your ' . $brand['name'] . ' password', $html, ['wrap' => false]);
            } catch (\Throwable $e) {
                log_message('error', 'Student password reset email failed: ' . $e->getMessage());
            }

            if (ENVIRONMENT !== 'production') {
                log_message('debug', "[dev] Student password reset URL for {$loginId}: {$resetUrl}");
            }
        }

        return redirect()->back()->with('success', 'If the details are valid, a password reset link has been sent to the registered parent email address.');
    }

    public function studentResetPassword(string $token): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $model  = new \App\Models\StudentAccountModel();
        $record = $model->getValidResetToken($token);
        if (!$record) {
            return redirect()->to(base_url('student/login'))->with('error', 'Invalid or expired reset link.');
        }
        return view('auth/student_reset_password', ['token' => $token]);
    }

    public function studentResetPasswordProcess(): \CodeIgniter\HTTP\RedirectResponse
    {
        $token    = $this->request->getPost('token');
        $password = $this->request->getPost('password');
        $confirm  = $this->request->getPost('confirm_password');

        if ($password !== $confirm) {
            return redirect()->back()->with('error', 'Passwords do not match.');
        }
        if (strlen($password) < 8) {
            return redirect()->back()->with('error', 'Password must be at least 8 characters.');
        }

        $model  = new \App\Models\StudentAccountModel();
        $record = $model->getValidResetToken($token);
        if (!$record) {
            return redirect()->to(base_url('student/login'))->with('error', 'Invalid or expired reset link.');
        }

        $model->resetPassword((int) $record['student_id'], $password);
        return redirect()->to(base_url('student/login'))->with('success', 'Password updated. Please login.');
    }

    // ─── Logout ───────────────────────────────────────────────────────

    public function logout(): \CodeIgniter\HTTP\RedirectResponse
    {
        $cookie = get_cookie('nato_remember');
        if ($cookie) {
            $parts = explode(':', $cookie, 2);
            if (!empty($parts[0])) {
                $this->natoUser->deleteRememberToken($parts[0]);
            }
        }
        delete_cookie('nato_remember');

        $role   = session()->get('user_role');
        $rental = (int) session()->get('is_rental');
        AuditModel::record('logout', ['description' => ($role ?: 'user') . ' signed out']);
        session()->destroy();

        $loginUrl = match($role) {
            'student'                 => 'student/login',
            'teacher', 'asst_teacher' => 'teacher/login',
            'school_admin', 'staff'   => 'school/login',
            'affiliate_admin'         => $rental ? 'rental-affiliate/login' : 'affiliate/login',
            'parent'                  => 'parent/login',
            default                   => 'admin/login',
        };
        return redirect()->to(base_url($loginUrl));
    }

    // ─── Helpers ──────────────────────────────────────────────────────

    /**
     * Step 40: allow at most 5 login attempts per IP per minute.
     * Returns false when the bucket is empty (too many attempts).
     */
    /**
     * E012.1 — Refuse sign-in for an archived organization.
     *
     * authenticate() only ever checked the *user's* status, so staff, teachers,
     * students and parents of an archived school could all still sign in. Every
     * login process funnels through here; the status rule itself lives in
     * TenantModel so nothing duplicates it.
     *
     * @return \CodeIgniter\HTTP\RedirectResponse|null Redirect to send back, or null to continue.
     */
    private function blockArchivedTenant(?int $tenantId, string $email, string $portal)
    {
        if ((new \App\Models\TenantModel())->isOperational($tenantId)) {
            return null;
        }
        AuditModel::record('login_failed', [
            'tenant_id'   => $tenantId,
            'email'       => $email,
            'description' => 'Login blocked — archived tenant (' . $portal . ') for ' . $email,
        ]);
        return redirect()->back()->with('error', 'This organization is no longer active. Please contact support.');
    }

    private function loginThrottle(): bool
    {
        $throttler = service('throttler');
        return $throttler->check(md5('login_' . $this->request->getIPAddress()), 5, MINUTE) !== false;
    }

    private function setNatoSession(array $user): void
    {
        $avatar = $user['avatar'] ?? '';
        if (empty($avatar) || !file_exists(FCPATH . $avatar)) {
            $avatar = 'assets/images/users/avatar-1.jpg';
        }

        // Session-fixation defense (V1.9.001): issue a fresh session ID at the
        // moment of authentication; regenerateDestroy=true drops the old one.
        session()->regenerate(true);
        session()->set([
            'user_id'              => $user['id'],
            'tenant_id'            => $user['tenant_id'],
            'user_role'            => $user['role'],
            'user_email'           => $user['email'],
            'user_name'            => trim($user['first_name'] . ' ' . $user['last_name']),
            'user_avatar'          => $avatar,
            'tenant_name'          => $user['tenant_name'] ?? null,
            'tenant_logo'          => $user['tenant_logo'] ?? null,
            'plan_id'              => $user['plan_id'] ?? null,
            'is_rental'            => (int) ($user['is_rental'] ?? 0),
            'must_change_password' => (int) ($user['must_change_password'] ?? 0),
            'isLoggedIn'           => true,
        ]);
    }

    /**
     * Student session. NOTE: user_id is set to the nato_students.id so the
     * portal's WHERE student_id = session('user_id') queries keep working.
     */
    private function setStudentSession(array $student): void
    {
        $avatar = $student['photo'] ?? '';
        if (empty($avatar) || !file_exists(FCPATH . $avatar)) {
            $avatar = 'assets/images/users/avatar-1.jpg';
        }
        // Session-fixation defense (V1.9.001): issue a fresh session ID at the
        // moment of authentication; regenerateDestroy=true drops the old one.
        session()->regenerate(true);
        session()->set([
            'user_id'     => $student['id'],          // = nato_students.id (FK target for enrol/orders/etc.)
            'student_id'  => $student['id'],
            'account_id'  => $student['account_id'] ?? null,
            'tenant_id'   => $student['tenant_id'],
            'user_role'   => 'student',
            // Students have no email (V2.0.012); their identity is the Student Login ID.
            'user_email'   => null,
            'user_login_id' => $student['student_login_id'] ?? null,
            'user_name'   => trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')),
            'user_avatar' => $avatar,
            'tenant_name' => $student['tenant_name'] ?? null,
            'tenant_logo' => $student['tenant_logo'] ?? null,
            'is_rental'   => (int) ($student['is_rental'] ?? 0),
            'isLoggedIn'  => true,
        ]);
    }

    private function isLoggedIn(): bool
    {
        return (bool) session()->get('isLoggedIn');
    }

    private function redirectByRole(): \CodeIgniter\HTTP\RedirectResponse
    {
        return redirect()->to(base_url($this->dashboardFor()));
    }

    /**
     * Landing dashboard for a role (each portal has its own). Reads from the
     * given $user, falling back to the session. Affiliates split by is_rental.
     */
    private function dashboardFor(?array $user = null): string
    {
        $role   = $user['role']      ?? session()->get('user_role');
        $rental = $user['is_rental'] ?? session()->get('is_rental');

        switch ($role) {
            case 'school_admin':
            case 'staff':            return 'school/dashboard';
            case 'affiliate_admin':  return !empty($rental) ? 'rental-affiliate/dashboard' : 'affiliate/dashboard';
            case 'teacher':
            case 'asst_teacher':     return 'teacher/dashboard';
            case 'student':          return 'student/dashboard';
            case 'super_admin':
            default:                 return 'admin/dashboard';
        }
    }

    private function tryRememberMe(): void
    {
        if ($this->isLoggedIn()) return;

        $cookie = get_cookie('nato_remember');
        if (!$cookie) return;

        [$selector, $validator] = array_pad(explode(':', $cookie, 2), 2, '');
        if (!$selector || !$validator) return;

        // token may belong to a staff user OR a student (polymorphic auth_tokens)
        $record = $this->natoUser->getRememberToken($selector) ?? $this->studentAccount->getRememberToken($selector);
        if (!$record) return;

        [, $storedHash] = explode('.', $record['token'], 2);
        if (!hash_equals($storedHash, hash('sha256', $validator))) return;

        if (!empty($record['student_id'])) {
            $student = $this->studentAccount->getByStudentId((int) $record['student_id']);
            if ($student) $this->setStudentSession($student);
        } elseif (!empty($record['user_id'])) {
            $user = $this->natoUser->getById((int) $record['user_id']);
            if ($user) $this->setNatoSession($user);
        }
    }

    private function makeStudentRememberToken(int $studentId): string
    {
        $selector  = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $expiry    = date('Y-m-d H:i:s', time() + 86400 * 30);
        $this->studentAccount->storeRememberToken($studentId, $selector, hash('sha256', $validator), $expiry);
        return $selector . ':' . $validator;
    }

    private function makeRememberToken(int $userId): string
    {
        $selector  = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $expiry    = date('Y-m-d H:i:s', time() + 86400 * 30);

        $this->natoUser->storeRememberToken($userId, $selector, hash('sha256', $validator), $expiry);
        return $selector . ':' . $validator;
    }
}
