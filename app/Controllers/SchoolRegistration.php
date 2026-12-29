<?php

namespace App\Controllers;

use App\Services\SignupPromotionService;
use App\Services\DuplicateDetectionService;
use App\Services\RegistrationOtpService;
use App\Services\RegistrationService;

/**
 * PUBLIC school-registration request submission (V1.1-004).
 *
 * Deliberately thin: display, validate, delegate, respond. All bot/abuse
 * protection runs in the `botprotection` filter before this controller is
 * reached; all persistence happens in RegistrationService.
 *
 * Creates a REQUEST only — no tenant, school, user, or subscription. The school
 * stays "Pending Review" until a Super Admin approves and provisions it.
 *
 * Email OTP: the address must be verified (RegistrationOtpService) before a request
 * can be stored. sendOtp()/verifyOtp() are the two JSON endpoints behind the
 * "Send OTP" / "Verify OTP" buttons; submit() re-checks the verification server-side
 * and spends it exactly once — the form never carries a "verified" flag.
 */
class SchoolRegistration extends BaseController
{
    /** GET /register-school — show the form. */
    public function index()
    {
        $config = config('Registration');

        if (! $config->publicEnabled) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $otp = new RegistrationOtpService();
        $otp->attemptToken(true);   // bind this browser session to a registration attempt

        return view('auth/school_register', [
            'schoolTypes'    => $config->schoolTypes,
            'captchaEnabled' => $config->captchaEnabled(),
            'captchaSiteKey' => $config->captchaSiteKey,
            'captchaProvider' => $config->captchaProvider,
            'honeypotField'  => config('Honeypot')->name ?? 'honeypot',
            // Email OTP UI: the address already proven in this session (server-side truth), plus timings.
            'verifiedEmail'  => $otp->verifiedEmail(),
            'otpTtl'         => $config->otpTtlSeconds,
            'otpCooldown'    => $config->otpResendCooldownSeconds,
            // Campaign banner — display only; provisioning re-decides from the stored created_at.
            'promo'          => $this->promoView(),
        ]);
    }

    /** POST /register-school — validate and hand off. */
    public function submit()
    {
        $config = config('Registration');

        if (! $config->publicEnabled) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate($this->rules(), $this->messages())) {
            return redirect()->back()->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $post  = $this->request->getPost();
        $email = (string) ($post['email'] ?? '');
        $otp   = new RegistrationOtpService();

        // Backstop for the send-time check: an address that is already a request, login or school
        // could never be provisioned, so refuse it before any verification is spent.
        if ((new DuplicateDetectionService())->emailInUse($email)) {
            return redirect()->back()->withInput()->with('error',
                'This email address is already registered. Please sign in, or contact support if you need help.');
        }

        // Email OTP gate — server-side and authoritative. Whatever the browser sent, a request is
        // stored only if THIS session proved THIS address, and the proof is spent exactly once.
        $claim = $otp->claimVerified($email);
        if (! $claim['ok']) {
            return redirect()->back()->withInput()->with('error', $claim['message']);
        }

        $result = (new RegistrationService())->submitRegistration($post, [
            'ip'                => $this->request->getIPAddress(),
            'user_agent'        => (string) $this->request->getUserAgent(),
            'captcha_score'     => $post['__captcha_score'] ?? null,
            'email_verified_at' => $claim['verified_at'],
        ]);

        if (! $result['success']) {
            $otp->releaseClaim((int) $claim['id']);   // nothing was stored — let the applicant correct and retry

            return redirect()->back()->withInput()->with('error', $result['error']);
        }

        $otp->endAttempt();   // the next registration starts from a clean session binding

        // Success page copy only. The entitlement itself is decided at provisioning from created_at.
        session()->setFlashdata('promo_eligible', (new SignupPromotionService())->isOpen());

        // Reference is kept server-side only; the success page exposes no IDs.
        return redirect()->to(base_url('register-school/submitted'));
    }

    /** POST /register-school/otp/send — email a verification code (JSON). */
    public function sendOtp()
    {
        $config = config('Registration');
        if (! $config->publicEnabled) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Same honeypot as the form: a filled trap field is a bot. Deliberately generic reply.
        $trap = config('Honeypot')->name ?? 'honeypot';
        if ($config->honeypotEnabled && trim((string) $this->request->getPost($trap)) !== '') {
            (new \App\Services\SecurityEventService($config))->record(\App\Models\SecurityEventModel::TYPE_HONEYPOT_TRIPPED, [
                'ip' => $this->request->getIPAddress(), 'reason' => 'honeypot field populated (otp send)',
            ]);

            return $this->otpJson(['success' => false, 'code' => 'failed', 'status' => 400,
                'message' => 'We could not process your request. Please try again.']);
        }

        return $this->otpJson((new RegistrationOtpService())->send(
            (string) $this->request->getPost('email'),
            [
                'ip'   => $this->request->getIPAddress(),
                // Greeting only ("Dear …"); length-capped and escaped by the composer.
                'name' => mb_substr(trim((string) $this->request->getPost('contact_name')), 0, 120),
            ]
        ));
    }

    /** POST /register-school/otp/verify — check the code (JSON). */
    public function verifyOtp()
    {
        if (! config('Registration')->publicEnabled) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->otpJson((new RegistrationOtpService())->verify(
            (string) $this->request->getPost('email'),
            (string) $this->request->getPost('otp'),
            ['ip' => $this->request->getIPAddress()]
        ));
    }

    /** Serialise a service result. The result array is built to hold nothing secret. */
    private function otpJson(array $result)
    {
        $status  = (int) ($result['status'] ?? 200);
        $payload = array_diff_key($result, ['status' => true]);

        $response = $this->response->setStatusCode($status)->setHeader('Cache-Control', 'no-store')->setJSON($payload);
        if ($status === 429 && isset($result['retry_after'])) {
            $response->setHeader('Retry-After', (string) (int) $result['retry_after']);
        }

        return $response;
    }

    /** GET /register-school/submitted — confirmation. */
    public function submitted()
    {
        if (! config('Registration')->publicEnabled) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('auth/school_register_success', [
            'promo'         => $this->promoView(),
            'promoEligible' => (bool) session()->getFlashdata('promo_eligible'),
        ]);
    }

    /** Campaign state for the views (server clock, Config\SignupPromotion). */
    private function promoView(): array
    {
        $svc = new SignupPromotionService();

        return [
            'open'     => $svc->isOpen(),
            'ended'    => $svc->hasEnded(),
            'months'   => $svc->months(),
            'deadline' => $svc->deadlineLabel(),
        ];
    }

    // ── Validation (server-side only) ────────────────────────────────────

    private function rules(): array
    {
        return [
            'school_name'      => 'required|min_length[3]|max_length[150]|regex_match[/[A-Za-z]/]',
            'school_type'      => 'permit_empty|max_length[30]',
            'website'          => 'permit_empty|max_length[190]|valid_url_strict[https,http]',
            'admin_first_name' => 'required|min_length[2]|max_length[80]',
            'admin_last_name'  => 'required|min_length[2]|max_length[80]',
            'email'            => 'required|valid_email|max_length[190]',
            'phone'            => 'required|min_length[7]|max_length[40]|regex_match[/^[0-9+\-\s()]+$/]',
            'address'          => 'permit_empty|max_length[255]',
            'country'          => 'required|exact_length[2]|alpha',
            'state'            => 'permit_empty|max_length[100]',
            'city'             => 'permit_empty|max_length[100]',
            'zipcode'          => 'permit_empty|max_length[20]',
            'terms'            => 'required',
        ];
    }

    private function messages(): array
    {
        return [
            'school_name' => [
                'required'    => 'Please enter your school name.',
                'min_length'  => 'School name must be at least 3 characters.',
                'regex_match' => 'Please enter a valid school name.',
            ],
            'admin_first_name' => [
                'required'   => 'Please enter the primary contact\'s first name.',
                'min_length' => 'First name must be at least 2 characters.',
            ],
            'admin_last_name' => [
                'required'   => 'Please enter the primary contact\'s last name.',
                'min_length' => 'Last name must be at least 2 characters.',
            ],
            'website' => ['valid_url_strict' => 'Please enter a valid website URL (including https://).'],
            'email'   => [
                'required'    => 'Please enter your email address.',
                'valid_email' => 'Please enter a valid email address.',
            ],
            'phone' => [
                'required'    => 'Please enter a contact phone number.',
                'min_length'  => 'Please enter a valid phone number.',
                'regex_match' => 'Please enter a valid phone number.',
            ],
            'country' => [
                'required'     => 'Please select your country.',
                'exact_length' => 'Please select your country.',
                'alpha'        => 'Please select your country.',
            ],
            'terms' => ['required' => 'You must accept the Terms & Conditions to continue.'],
        ];
    }
}
