<?php

namespace App\Filters;

use App\Models\SecurityEventModel;
use App\Services\CaptchaService;
use App\Services\DisposableEmailService;
use App\Services\DuplicateDetectionService;
use App\Services\SecurityEventService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Layered bot/abuse protection for the PUBLIC school-registration POST.
 *
 * Mapped to POST /register-school only — no other route is affected.
 * Evaluation is cheapest-reject-first:
 *
 *   0. IP auto-block  (already-known abuser)
 *   1. Honeypot       (free)
 *   2. Rate limit     (in-memory/cache)
 *   3. CAPTCHA        (network call)
 *   4. Duplicates     (DB)
 *   5. Disposable     (list)
 *   6. Country        (list)
 *
 * Every rejection records a security event and returns a friendly message —
 * never an internal reason. All thresholds come from Config\Registration.
 */
class BotProtection implements FilterInterface
{
    private const GENERIC_ERROR = 'We could not process your registration. Please try again.';

    public function before(RequestInterface $request, $arguments = null)
    {
        /** @var \Config\Registration $config */
        $config = config('Registration');
        $events = new SecurityEventService($config);

        $ip    = $request->getIPAddress();
        $email = trim((string) $request->getPost('email'));

        // ── 0. Already-blocked IP ────────────────────────────────────────
        if ($events->isBlocked($ip)) {
            $events->record(SecurityEventModel::TYPE_IP_BLOCKED, [
                'ip' => $ip, 'email' => $email, 'reason' => 'IP over abuse threshold',
            ]);
            return $this->reject('Too many attempts from this network. Please try again later.');
        }

        // ── 1. Honeypot ──────────────────────────────────────────────────
        if ($config->honeypotEnabled) {
            $honeypotField = config('Honeypot')->name ?? 'honeypot';
            if (trim((string) $request->getPost($honeypotField)) !== '') {
                $events->record(SecurityEventModel::TYPE_HONEYPOT_TRIPPED, [
                    'ip' => $ip, 'email' => $email, 'reason' => 'honeypot field populated',
                ]);
                // Deliberately generic — do not teach the bot what happened.
                return $this->reject(self::GENERIC_ERROR);
            }
        }

        // ── 2. Rate limiting (per IP and per email) ──────────────────────
        $throttler = service('throttler');

        if ($config->rateIpPerHour > 0
            && $throttler->check('reg_ip_' . md5($ip), $config->rateIpPerHour, HOUR) === false) {
            $events->record(SecurityEventModel::TYPE_RATE_LIMITED, [
                'ip' => $ip, 'email' => $email,
                'reason' => 'IP limit ' . $config->rateIpPerHour . '/hour exceeded',
            ]);
            return $this->reject('Too many registration attempts. Please try again later.');
        }

        if ($email !== '' && $config->rateEmailPerDay > 0
            && $throttler->check('reg_em_' . md5(strtolower($email)), $config->rateEmailPerDay, DAY) === false) {
            $events->record(SecurityEventModel::TYPE_RATE_LIMITED, [
                'ip' => $ip, 'email' => $email,
                'reason' => 'email limit ' . $config->rateEmailPerDay . '/day exceeded',
            ]);
            return $this->reject('Too many registration attempts for this email address. Please try again later.');
        }

        // ── 3. CAPTCHA ───────────────────────────────────────────────────
        if ($config->captchaEnabled()) {
            $token = (string) ($request->getPost('cf-turnstile-response')
                ?? $request->getPost('g-recaptcha-response') ?? '');

            $result = (new CaptchaService($config))->verify($token, $ip);

            if (! $result['success']) {
                $events->record(SecurityEventModel::TYPE_CAPTCHA_FAILED, [
                    'ip' => $ip, 'email' => $email, 'reason' => $result['reason'],
                    'metadata' => ['score' => $result['score']],
                ]);
                return $this->reject('Verification failed. Please refresh the page and try again.');
            }

            $events->record(SecurityEventModel::TYPE_CAPTCHA_PASSED, [
                'ip' => $ip, 'email' => $email, 'metadata' => ['score' => $result['score']],
            ]);
            // Hand the score to the controller/service without re-verifying.
            $request->setGlobal('post', array_merge(
                $request->getPost() ?? [],
                ['__captcha_score' => $result['score']]
            ));
        }

        // ── 4. Duplicate detection ───────────────────────────────────────
        $duplicates = (new DuplicateDetectionService($config))->check([
            'email'       => $email,
            'phone'       => $request->getPost('phone'),
            'website'     => $request->getPost('website'),
            'school_name' => $request->getPost('school_name'),
        ]);

        if ($duplicates['matches'] !== []) {
            $events->record(SecurityEventModel::TYPE_DUPLICATE_ATTEMPT, [
                'ip' => $ip, 'email' => $email, 'reason' => $duplicates['reason'],
                'metadata' => ['matches' => $duplicates['matches'], 'mode' => $config->duplicateMode],
            ]);

            if ($duplicates['hardBlock']) {
                return $this->reject('A registration for this school already exists. Please contact support if you believe this is an error.');
            }
        }

        // ── 5. Disposable email ──────────────────────────────────────────
        if ((new DisposableEmailService($config))->isDisposable($email)) {
            $events->record(SecurityEventModel::TYPE_DISPOSABLE_BLOCKED, [
                'ip' => $ip, 'email' => $email, 'reason' => 'disposable email domain',
            ]);
            return $this->reject('Please use a permanent business email address.');
        }

        // ── 6. Country restriction ───────────────────────────────────────
        if ($config->countryMode !== 'off' && $config->countryList !== []) {
            $country = strtoupper(trim((string) $request->getPost('country')));
            $inList  = in_array($country, $config->countryList, true);

            $blocked = $config->countryMode === 'allow' ? ! $inList : $inList;

            if ($country !== '' && $blocked) {
                $events->record(SecurityEventModel::TYPE_COUNTRY_BLOCKED, [
                    'ip' => $ip, 'email' => $email,
                    'reason' => 'country ' . $country . ' not permitted (' . $config->countryMode . ' mode)',
                ]);
                return $this->reject('Registrations are not currently open in your region.');
            }
        }

        // All layers passed — continue to the controller.
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    /** Friendly redirect-back with the visitor's input preserved. */
    private function reject(string $message)
    {
        return redirect()->back()->withInput()->with('error', $message);
    }
}
