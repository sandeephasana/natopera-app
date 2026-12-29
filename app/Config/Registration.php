<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Public school-registration settings (V1.1).
 *
 * Every threshold and toggle is driven from .env so the funnel can be tuned in
 * production without a deploy. All keys are optional — the defaults below are
 * safe (feature OFF, protections ON).
 *
 *   REG_PUBLIC_ENABLED        = true|false   master switch for the public page
 *   REG_HONEYPOT_ENABLED      = true|false
 *   REG_RATE_IP_PER_HOUR      = 5
 *   REG_RATE_EMAIL_PER_DAY    = 3
 *   REG_BLOCK_THRESHOLD       = 10           abuse events from one IP ...
 *   REG_BLOCK_WINDOW_MIN      = 60           ... within this window → blocked
 *   REG_CAPTCHA_PROVIDER      = turnstile|recaptcha|none
 *   REG_CAPTCHA_SITE_KEY      = ...
 *   REG_CAPTCHA_SECRET        = ...
 *   REG_CAPTCHA_MIN_SCORE     = 0.5          (reCAPTCHA v3 only)
 *   REG_DUP_MODE              = block|flag
 *   REG_DUP_NAME_SIMILARITY   = 0.90         0–1; school-name similarity
 *   REG_DISPOSABLE_ENABLED    = true|false
 *   REG_COUNTRY_MODE          = off|allow|block
 *   REG_COUNTRY_LIST          = US,CA,GB
 *
 * Email OTP (public registration) — defaults match the approved spec:
 *   REG_OTP_TTL_SECONDS        = 300    code validity (clamped 60–900)
 *   REG_OTP_MAX_ATTEMPTS       = 5      wrong entries before the code is locked (clamped 3–10)
 *   REG_OTP_RESEND_COOLDOWN    = 60     seconds between sends to one address (min 30)
 *   REG_OTP_SEND_IP_PER_HOUR   = 10     send requests per IP per hour
 *   REG_OTP_SEND_EMAIL_PER_HOUR= 5      codes per address per hour
 *   REG_OTP_VERIFY_IP_PER_HOUR = 30     verify requests per IP per hour
 *   REG_OTP_VERIFIED_TTL_MIN   = 30     how long a verified address may be used to submit
 *   REG_REVIEW_NOTIFY_EMAIL    = support@natopera.com   new-registration alert recipient
 */
class Registration extends BaseConfig
{
    /** Master switch — when false the public route returns 404. */
    public bool $publicEnabled;

    // ── Bot protection toggles / thresholds ──────────────────────────────
    public bool $honeypotEnabled;
    public int  $rateIpPerHour;
    public int  $rateEmailPerDay;
    public int  $blockThreshold;
    public int  $blockWindowMinutes;

    // ── CAPTCHA ──────────────────────────────────────────────────────────
    public string $captchaProvider;   // turnstile | recaptcha | none
    public string $captchaSiteKey;
    public string $captchaSecret;
    public float  $captchaMinScore;

    // ── Duplicate detection ──────────────────────────────────────────────
    public string $duplicateMode;     // block | flag
    public float  $nameSimilarity;    // 0–1

    // ── Disposable email / country ───────────────────────────────────────
    public bool   $disposableEnabled;
    public string $countryMode;       // off | allow | block
    public array  $countryList;

    // ── Provisioning (V1.1-006) ──────────────────────────────────────────
    /** Plan assigned when an approved request is provisioned. */
    public int $provisionPlanId;
    /**
     * Trial length in days. 0 = fall back to the plan's own `trial_days`
     * column; if that is also 0 the subscription is created with no expiry
     * (matching the existing Admin → School creation behaviour).
     */
    public int $provisionTrialDays;
    /** Defaults applied to the new tenant when the request carries none. */
    public string $provisionTimezone;
    public string $provisionCurrency;

    // ── Activation invitations (V1.1-007) ────────────────────────────────
    /** Invitation lifetime in hours. */
    public int $invitationExpiryHours;
    /** Minimum password length for activation. */
    public int $invitationMinPasswordLength;
    /** Activation attempts allowed per IP per hour. */
    public int $invitationRatePerHour;
    /** Shown in the welcome email so recipients know who to contact. */
    public string $supportEmail;

    // ── Email OTP (public registration) ──────────────────────────────────
    public int    $otpTtlSeconds;
    public int    $otpMaxAttempts;
    public int    $otpResendCooldownSeconds;
    public int    $otpSendPerIpPerHour;
    public int    $otpSendPerEmailPerHour;
    public int    $otpVerifyPerIpPerHour;
    public int    $otpVerifiedTtlMinutes;
    /** Who is told that a new registration awaits review. Dedicated key: supportEmail's fallback is the mail sender. */
    public string $reviewNotifyEmail;

    // ── Registration emails (submitted / approved / rejected / welcome) ──
    /** Public NATOPERA website shown in email signatures. */
    public string $publicSiteUrl;
    /**
     * Public user-guide URL linked from the welcome email. Empty (default) = there is no
     * standalone public guide; the email then points the admin to the in-app Help Center.
     */
    public string $userGuideUrl;

    // ── Setup dashboard (V1.1-008) ───────────────────────────────────────
    /** Hide the dashboard banner once setup reaches this percentage. */
    public int $setupBannerThreshold;

    /** Disposable domains blocked when $disposableEnabled. */
    public array $disposableDomains = [
        'mailinator.com', 'guerrillamail.com', '10minutemail.com', 'tempmail.com',
        'temp-mail.org', 'throwawaymail.com', 'yopmail.com', 'trashmail.com',
        'sharklasers.com', 'getnada.com', 'dispostable.com', 'fakeinbox.com',
        'maildrop.cc', 'mailnesia.com', 'spamgourmet.com', 'mintemail.com',
    ];

    /** School types offered on the public form. */
    public array $schoolTypes = [
        'dance'     => 'Dance School',
        'music'     => 'Music School',
        'arts'      => 'Performing Arts Academy',
        'cultural'  => 'Cultural Institution',
        'other'     => 'Other',
    ];

    public function __construct()
    {
        parent::__construct();

        $this->publicEnabled     = $this->boolEnv('REG_PUBLIC_ENABLED', false);
        $this->honeypotEnabled   = $this->boolEnv('REG_HONEYPOT_ENABLED', true);

        $this->rateIpPerHour      = (int)   (env('REG_RATE_IP_PER_HOUR')   ?: 5);
        $this->rateEmailPerDay    = (int)   (env('REG_RATE_EMAIL_PER_DAY') ?: 3);
        $this->blockThreshold     = (int)   (env('REG_BLOCK_THRESHOLD')    ?: 10);
        $this->blockWindowMinutes = (int)   (env('REG_BLOCK_WINDOW_MIN')   ?: 60);

        $this->captchaProvider = strtolower((string) (env('REG_CAPTCHA_PROVIDER') ?: 'none'));
        $this->captchaSiteKey  = (string) (env('REG_CAPTCHA_SITE_KEY') ?: '');
        $this->captchaSecret   = (string) (env('REG_CAPTCHA_SECRET')   ?: '');
        $this->captchaMinScore = (float)  (env('REG_CAPTCHA_MIN_SCORE') ?: 0.5);

        $this->duplicateMode  = strtolower((string) (env('REG_DUP_MODE') ?: 'block'));
        $this->nameSimilarity = (float) (env('REG_DUP_NAME_SIMILARITY') ?: 0.90);

        $this->disposableEnabled = $this->boolEnv('REG_DISPOSABLE_ENABLED', true);

        // Provisioning — plan/trial come from configuration, never hardcoded dates.
        $this->provisionPlanId    = (int)    (env('REG_PROVISION_PLAN_ID')  ?: 1);
        $this->provisionTrialDays = (int)    (env('REG_PROVISION_TRIAL_DAYS') ?: 0);
        $this->provisionTimezone  = (string) (env('REG_PROVISION_TIMEZONE') ?: 'America/New_York');
        $this->provisionCurrency  = (string) (env('REG_PROVISION_CURRENCY') ?: 'USD');

        // Activation invitations — 72h default per spec.
        $this->invitationExpiryHours       = (int) (env('REG_INVITE_EXPIRY_HOURS') ?: 72);
        $this->invitationMinPasswordLength = (int) (env('REG_INVITE_MIN_PASSWORD') ?: 10);
        $this->invitationRatePerHour       = (int) (env('REG_INVITE_RATE_PER_HOUR') ?: 10);
        $this->supportEmail                = (string) (env('REG_SUPPORT_EMAIL')
            ?: (env('BREVO_SENDER_EMAIL') ?: 'support@natopera.com'));

        $this->setupBannerThreshold = (int) (env('REG_SETUP_BANNER_THRESHOLD') ?: 80);

        // Email OTP — spec defaults; clamped so a bad .env value can never weaken the control.
        $this->otpTtlSeconds             = max(60, min(900, (int) (env('REG_OTP_TTL_SECONDS') ?: 600)));   // 10 min
        $this->otpMaxAttempts            = max(3, min(10, (int) (env('REG_OTP_MAX_ATTEMPTS') ?: 5)));
        $this->otpResendCooldownSeconds  = max(30, (int) (env('REG_OTP_RESEND_COOLDOWN') ?: 60));
        $this->otpSendPerIpPerHour       = max(1, (int) (env('REG_OTP_SEND_IP_PER_HOUR') ?: 10));
        $this->otpSendPerEmailPerHour    = max(1, (int) (env('REG_OTP_SEND_EMAIL_PER_HOUR') ?: 5));
        $this->otpVerifyPerIpPerHour     = max(5, (int) (env('REG_OTP_VERIFY_IP_PER_HOUR') ?: 30));
        $this->otpVerifiedTtlMinutes     = max(5, min(120, (int) (env('REG_OTP_VERIFIED_TTL_MIN') ?: 30)));
        $this->reviewNotifyEmail         = (string) (env('REG_REVIEW_NOTIFY_EMAIL') ?: 'support@natopera.com');
        $this->publicSiteUrl             = (string) (env('REG_PUBLIC_SITE_URL') ?: 'https://natopera.com');
        $this->userGuideUrl              = (string) (env('REG_USER_GUIDE_URL') ?: '');

        $this->countryMode = strtolower((string) (env('REG_COUNTRY_MODE') ?: 'off'));
        $list = (string) (env('REG_COUNTRY_LIST') ?: '');
        $this->countryList = array_values(array_filter(array_map(
            static fn ($c) => strtoupper(trim($c)),
            explode(',', $list)
        )));
    }

    /** CAPTCHA is only enforced when a provider AND a secret are configured. */
    public function captchaEnabled(): bool
    {
        return $this->captchaProvider !== 'none'
            && $this->captchaProvider !== ''
            && $this->captchaSecret   !== '';
    }

    private function boolEnv(string $key, bool $default): bool
    {
        $v = env($key);
        return $v === null || $v === '' ? $default : filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }
}
