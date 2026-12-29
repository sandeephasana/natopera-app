<?php

namespace App\Services;

use App\Libraries\EmailService;
use App\Models\AuditModel;
use App\Models\RegistrationEmailOtpModel;
use App\Models\SecurityEventModel;

/**
 * Email one-time passcode (OTP) for the PUBLIC school-registration form.
 *
 * An address must be proven before a registration request can be submitted.
 * Verification alone activates nothing — the request still goes to the Super
 * Admin review queue exactly as before.
 *
 * Security model
 *  - 6 digits from random_int() (CSPRNG). Valid for Config\Registration::$otpTtlSeconds (600 s by default).
 *  - Only an HMAC-SHA256 of the code is stored. The HMAC key is the per-browser-session
 *    registration-attempt token (server-side session only; the table holds just its
 *    SHA-256) plus a per-code salt — a database leak alone cannot be brute-forced.
 *  - Bound to (browser session, normalized email). A code is useless from another session
 *    or for another address.
 *  - At most $otpMaxAttempts entries per code; the counter is incremented by an atomic
 *    conditional UPDATE *before* the comparison, so parallel guesses cannot exceed it.
 *  - A new code invalidates the previous one; verification clears the hash, so a code can
 *    never be replayed; the verification itself is single-use (consumed by the submission).
 *  - Send: per-IP and per-address hourly limits + a per-address cooldown. Verify: per-IP limit.
 *  - The plaintext code exists only in memory and in the outgoing email. It is never
 *    returned to the browser, never written to a log, audit row, security event or DB.
 *
 * Every public method returns a plain array — see ok()/fail() — that the controller
 * serialises. Nothing secret is ever placed in it.
 */
class RegistrationOtpService
{
    public const SUBJECT = 'NATOPERA School Registration - Email Verification OTP';

    private const SESSION_KEY = 'reg_otp_attempt';

    private RegistrationEmailOtpModel $otps;
    private SecurityEventService $events;
    private \Config\Registration $config;

    public function __construct(?\Config\Registration $config = null)
    {
        $this->config = $config ?? config('Registration');
        $this->otps   = new RegistrationEmailOtpModel();
        $this->events = new SecurityEventService($this->config);
    }

    // ── Browser-session binding ──────────────────────────────────────────

    /** The registration-attempt token for this browser session (created on demand). */
    public function attemptToken(bool $create = false): ?string
    {
        $t = session()->get(self::SESSION_KEY);
        if (is_string($t) && preg_match('/^[a-f0-9]{32}$/', $t) === 1) {
            return $t;
        }
        if (! $create) {
            return null;
        }
        $t = bin2hex(random_bytes(16));
        session()->set(self::SESSION_KEY, $t);

        return $t;
    }

    /** Forget this attempt (after a successful submission) so the next one starts clean. */
    public function endAttempt(): void
    {
        session()->remove(self::SESSION_KEY);
    }

    // ── Send ─────────────────────────────────────────────────────────────

    /**
     * Issue and email a new code.
     *
     * @param array{ip?:string} $ctx
     */
    public function send(string $email, array $ctx = []): array
    {
        $cfg    = $this->config;
        $now    = time();
        $ip     = (string) ($ctx['ip'] ?? '');
        $emailN = DuplicateDetectionService::normalizeEmail($email);

        if ($emailN === '' || strlen($emailN) > 190 || filter_var($emailN, FILTER_VALIDATE_EMAIL) === false) {
            return $this->fail('invalid_email', 'Please enter a valid email address.', 422);
        }

        if ($this->events->isBlocked($ip)) {
            $this->events->record(SecurityEventModel::TYPE_IP_BLOCKED, ['ip' => $ip, 'email' => $emailN, 'reason' => 'IP over abuse threshold (otp send)']);

            return $this->fail('blocked', 'Too many attempts from this network. Please try again later.', 429);
        }

        $throttler = service('throttler');

        // Every send request counts against the IP, including ones rejected below.
        if ($throttler->check('otp_send_ip_' . md5($ip), $cfg->otpSendPerIpPerHour, HOUR) === false) {
            $this->events->record(SecurityEventModel::TYPE_RATE_LIMITED, [
                'ip' => $ip, 'email' => $emailN, 'reason' => 'otp send: IP limit ' . $cfg->otpSendPerIpPerHour . '/hour exceeded',
            ]);

            return $this->fail('rate_limited', 'Too many code requests. Please try again later.', 429,
                ['retry_after' => (int) $throttler->getTokenTime()]);
        }

        if ((new DisposableEmailService($cfg))->isDisposable($emailN)) {
            $this->events->record(SecurityEventModel::TYPE_DISPOSABLE_BLOCKED, ['ip' => $ip, 'email' => $emailN, 'reason' => 'disposable email domain (otp send)']);

            return $this->fail('disposable', 'Please use a permanent business email address.', 422);
        }

        if ((new DuplicateDetectionService($cfg))->emailInUse($emailN)) {
            $this->events->record(SecurityEventModel::TYPE_DUPLICATE_ATTEMPT, ['ip' => $ip, 'email' => $emailN, 'reason' => 'otp requested for an address that is already registered']);

            return $this->fail('already_registered',
                'This email address is already registered. Please sign in, or contact support if you need help.', 409);
        }

        $token        = (string) $this->attemptToken(true);
        $attemptHash  = hash('sha256', $token);
        $latest       = $this->otps->latestForAttempt($attemptHash);

        if ($latest !== null && $latest['email_normalized'] === $emailN) {
            // Already proven for this address in this session — never destroy a good verification by resending.
            if ($this->isUsableVerification($latest, $now)) {
                return $this->ok('Your email address is already verified.', [
                    'code' => 'already_verified', 'verified' => true, 'email' => $emailN,
                ]);
            }

            $wait = $cfg->otpResendCooldownSeconds - ($now - strtotime((string) $latest['sent_at']));
            if ($wait > 0) {
                return $this->fail('cooldown', 'Please wait ' . $wait . ' second' . ($wait === 1 ? '' : 's') . ' before requesting another code.', 429,
                    ['retry_after' => $wait]);
            }
        }

        if ($throttler->check('otp_send_em_' . md5($emailN), $cfg->otpSendPerEmailPerHour, HOUR) === false) {
            $this->events->record(SecurityEventModel::TYPE_RATE_LIMITED, [
                'ip' => $ip, 'email' => $emailN, 'reason' => 'otp send: address limit ' . $cfg->otpSendPerEmailPerHour . '/hour exceeded',
            ]);

            return $this->fail('rate_limited', 'Too many codes have been requested for this address. Please try again later.', 429,
                ['retry_after' => (int) $throttler->getTokenTime()]);
        }

        // ── Issue ────────────────────────────────────────────────────────
        $otp       = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $salt      = bin2hex(random_bytes(16));
        $sentAt    = date('Y-m-d H:i:s', $now);
        $expiresAt = date('Y-m-d H:i:s', $now + $cfg->otpTtlSeconds);

        $request = service('request');
        $agent   = $request instanceof \CodeIgniter\HTTP\IncomingRequest ? substr((string) $request->getUserAgent(), 0, 255) : '';

        $id = $this->otps->insert([
            'attempt_hash'     => $attemptHash,
            'email_normalized' => $emailN,
            'otp_hash'         => $this->hash($otp, $salt, $emailN, $token),
            'otp_salt'         => $salt,
            'attempts'         => 0,
            'sent_at'          => $sentAt,
            'expires_at'       => $expiresAt,
            'ip_address'       => $ip !== '' ? $ip : null,
            'user_agent'       => $agent !== '' ? $agent : null,
        ], true);

        if ($id === false) {
            log_message('error', 'RegistrationOtpService: could not store a code — ' . json_encode($this->otps->errors()));

            return $this->fail('server_error', 'We could not send a code right now. Please try again shortly.', 500);
        }

        $sent = $this->deliver(trim($email), $otp, (string) ($ctx['name'] ?? ''));
        unset($otp);   // the plaintext must not outlive delivery

        if (! $sent) {
            // Nothing was delivered: drop the row so it neither blocks a retry nor supersedes a good earlier code.
            $this->otps->delete($id);
            $this->events->record(SecurityEventModel::TYPE_OTP_SEND_FAILED, ['ip' => $ip, 'email' => $emailN, 'reason' => 'verification email could not be delivered']);

            return $this->fail('send_failed', 'We could not send the verification email right now. Please try again in a few minutes.', 503);
        }

        // Delivered — only now retire this session's earlier codes ("new OTP invalidates the previous one").
        $this->otps->builder()
            ->where('attempt_hash', $attemptHash)->where('id <', $id)->where('invalidated_at', null)
            ->update(['invalidated_at' => $sentAt, 'invalidated_reason' => 'resent', 'otp_hash' => null, 'otp_salt' => null, 'updated_at' => $sentAt]);

        $this->purgeStale($now);

        $this->events->record(SecurityEventModel::TYPE_OTP_SENT, [
            'ip' => $ip, 'email' => $emailN, 'reason' => 'verification code sent',
            'metadata' => ['otp_id' => (int) $id, 'ttl_seconds' => $cfg->otpTtlSeconds],
        ]);
        AuditModel::record('registration_otp_sent', [
            'entity_type' => 'registration_email_otp', 'entity_id' => (int) $id, 'email' => $emailN,
            'description' => 'Registration email verification code sent to ' . $emailN,
        ]);

        return $this->ok('We sent a 6-digit code to ' . $this->mask($emailN) . '.', [
            'masked_email' => $this->mask($emailN),
            'expires_in'   => $cfg->otpTtlSeconds,
            'resend_in'    => $cfg->otpResendCooldownSeconds,
        ]);
    }

    // ── Verify ───────────────────────────────────────────────────────────

    public function verify(string $email, string $otp, array $ctx = []): array
    {
        $cfg    = $this->config;
        $now    = time();
        $ip     = (string) ($ctx['ip'] ?? '');
        $emailN = DuplicateDetectionService::normalizeEmail($email);
        $otp    = trim($otp);

        if (service('throttler')->check('otp_ver_ip_' . md5($ip), $cfg->otpVerifyPerIpPerHour, HOUR) === false) {
            $this->events->record(SecurityEventModel::TYPE_RATE_LIMITED, [
                'ip' => $ip, 'email' => $emailN, 'reason' => 'otp verify: IP limit ' . $cfg->otpVerifyPerIpPerHour . '/hour exceeded',
            ]);

            return $this->fail('rate_limited', 'Too many verification attempts. Please try again later.', 429,
                ['retry_after' => (int) service('throttler')->getTokenTime()]);
        }

        if (preg_match('/^\d{6}$/', $otp) !== 1) {
            return $this->fail('invalid_format', 'Enter the 6-digit code from your email.', 422);
        }

        $token = $this->attemptToken(false);
        if ($token === null) {
            return $this->fail('session_expired', 'Your session has expired. Please refresh the page and request a new code.', 410);
        }

        $row = $this->otps->latestForAttempt(hash('sha256', $token));
        if ($row === null) {
            return $this->fail('not_found', 'No code has been requested yet. Please send a code first.', 422);
        }
        if ($row['email_normalized'] !== $emailN) {
            return $this->fail('email_mismatch', 'That code was sent to a different address. Please request a new code for the email you entered.', 422);
        }
        if (! empty($row['consumed_at']) || ! empty($row['verified_at'])) {
            return $this->fail('already_used', 'This code has already been used.', 409);
        }
        if (! empty($row['invalidated_at'])) {
            return ($row['invalidated_reason'] ?? '') === 'locked'
                ? $this->fail('locked', 'Too many incorrect attempts. Please request a new code.', 429)
                : $this->fail('not_found', 'This code is no longer valid. Please request a new one.', 422);
        }
        if (strtotime((string) $row['expires_at']) < $now) {
            return $this->fail('expired', 'This code has expired. Please request a new one.', 410);
        }
        if ((int) $row['attempts'] >= $cfg->otpMaxAttempts) {
            $this->lock((int) $row['id'], $ip, $emailN);

            return $this->fail('locked', 'Too many incorrect attempts. Please request a new code.', 429);
        }

        // Claim an attempt ATOMICALLY before comparing, so parallel guesses cannot exceed the limit.
        $stamp = date('Y-m-d H:i:s', $now);
        $this->otps->builder()->set('attempts', 'attempts + 1', false)->set('updated_at', $stamp)
            ->where('id', $row['id'])->where('attempts <', $cfg->otpMaxAttempts)
            ->where('verified_at', null)->where('invalidated_at', null)->where('consumed_at', null)
            ->update();

        if (db_connect()->affectedRows() !== 1) {
            $fresh = $this->otps->find($row['id']);

            return ! empty($fresh['verified_at']) || ! empty($fresh['consumed_at'])
                ? $this->fail('already_used', 'This code has already been used.', 409)
                : $this->fail('locked', 'Too many incorrect attempts. Please request a new code.', 429);
        }

        $fresh    = $this->otps->find($row['id']);
        $used     = (int) ($fresh['attempts'] ?? $cfg->otpMaxAttempts);
        $expected = (string) ($row['otp_hash'] ?? '');

        if ($expected === '' || ! hash_equals($expected, $this->hash($otp, (string) $row['otp_salt'], $emailN, $token))) {
            $left = $cfg->otpMaxAttempts - $used;
            $this->events->record(SecurityEventModel::TYPE_OTP_FAILED, [
                'ip' => $ip, 'email' => $emailN, 'reason' => 'incorrect code',
                'metadata' => ['otp_id' => (int) $row['id'], 'attempts' => $used],
            ]);

            if ($left <= 0) {
                $this->lock((int) $row['id'], $ip, $emailN);

                return $this->fail('locked', 'Too many incorrect attempts. Please request a new code.', 429);
            }

            return $this->fail('invalid', 'That code is incorrect. ' . $left . ' attempt' . ($left === 1 ? '' : 's') . ' remaining.', 422,
                ['attempts_left' => $left]);
        }

        // Correct — flip to verified and destroy the hash in ONE conditional statement (no replay, no double-spend).
        $this->otps->builder()
            ->where('id', $row['id'])->where('verified_at', null)->where('invalidated_at', null)->where('consumed_at', null)
            ->update(['verified_at' => $stamp, 'otp_hash' => null, 'otp_salt' => null, 'updated_at' => $stamp]);

        if (db_connect()->affectedRows() !== 1) {
            return $this->fail('already_used', 'This code has already been used.', 409);
        }

        $this->events->record(SecurityEventModel::TYPE_EMAIL_VERIFIED, [
            'ip' => $ip, 'email' => $emailN, 'reason' => 'registration email verified by OTP',
            'metadata' => ['otp_id' => (int) $row['id'], 'attempts' => $used],
        ]);
        AuditModel::record('registration_email_verified', [
            'entity_type' => 'registration_email_otp', 'entity_id' => (int) $row['id'], 'email' => $emailN,
            'description' => 'Registration email verified by OTP for ' . $emailN,
        ]);

        return $this->ok('Email verified.', ['verified' => true, 'email' => $emailN]);
    }

    // ── Submission gate ──────────────────────────────────────────────────

    /**
     * Spend this session's verification on a registration submission — atomically,
     * exactly once, and only for the address that was proven.
     *
     * @return array{ok:bool, code:string, message:string, id:?int, verified_at:?string}
     */
    public function claimVerified(string $email): array
    {
        $now    = time();
        $emailN = DuplicateDetectionService::normalizeEmail($email);
        $no     = static fn (string $code, string $msg): array => ['ok' => false, 'code' => $code, 'message' => $msg, 'id' => null, 'verified_at' => null];

        $token = $this->attemptToken(false);
        if ($token === null) {
            return $no('session_expired', 'Your session has expired. Please verify your email address again.');
        }

        $row = $this->otps->latestForAttempt(hash('sha256', $token));
        if ($row === null || empty($row['verified_at']) || ! empty($row['consumed_at']) || ! empty($row['invalidated_at'])) {
            return $no('not_verified', 'Please verify your email address with the one-time code before submitting.');
        }
        if ($row['email_normalized'] !== $emailN) {
            return $no('email_mismatch', 'The email address was changed after it was verified. Please verify the new address.');
        }
        if (! $this->isUsableVerification($row, $now)) {
            return $no('verification_expired', 'Your email verification has expired. Please verify your email address again.');
        }

        $stamp = date('Y-m-d H:i:s', $now);
        $this->otps->builder()
            ->where('id', $row['id'])->where('consumed_at', null)->where('invalidated_at', null)->where('verified_at IS NOT NULL', null, false)
            ->update(['consumed_at' => $stamp, 'updated_at' => $stamp]);

        if (db_connect()->affectedRows() !== 1) {
            return $no('not_verified', 'Please verify your email address with the one-time code before submitting.');
        }

        return ['ok' => true, 'code' => 'ok', 'message' => '', 'id' => (int) $row['id'], 'verified_at' => (string) $row['verified_at']];
    }

    /** The submission failed after claiming — hand the verification back so the user can correct and retry. */
    public function releaseClaim(int $id): void
    {
        $this->otps->builder()->where('id', $id)->update(['consumed_at' => null, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /** The address proven in this browser session and still usable, for re-rendering the form. */
    public function verifiedEmail(): ?string
    {
        $token = $this->attemptToken(false);
        if ($token === null) {
            return null;
        }
        $row = $this->otps->latestForAttempt(hash('sha256', $token));

        return ($row !== null && $this->isUsableVerification($row, time())) ? (string) $row['email_normalized'] : null;
    }

    // ── Internals ────────────────────────────────────────────────────────

    /** Verified, unspent, not invalidated, and inside the verified-address window. */
    private function isUsableVerification(array $row, int $now): bool
    {
        return ! empty($row['verified_at'])
            && empty($row['consumed_at'])
            && empty($row['invalidated_at'])
            && strtotime((string) $row['verified_at']) + ($this->config->otpVerifiedTtlMinutes * 60) >= $now;
    }

    private function lock(int $id, string $ip, string $emailN): void
    {
        $stamp = date('Y-m-d H:i:s');
        $this->otps->builder()->where('id', $id)->where('verified_at', null)
            ->update(['invalidated_at' => $stamp, 'invalidated_reason' => 'locked', 'otp_hash' => null, 'otp_salt' => null, 'updated_at' => $stamp]);

        $this->events->record(SecurityEventModel::TYPE_OTP_LOCKED, [
            'ip' => $ip, 'email' => $emailN, 'reason' => 'too many incorrect codes',
            'metadata' => ['otp_id' => $id],
        ]);
        AuditModel::record('registration_otp_locked', [
            'entity_type' => 'registration_email_otp', 'entity_id' => $id, 'email' => $emailN,
            'description' => 'Registration email code locked after too many incorrect attempts (' . $emailN . ')',
        ]);
    }

    /** Keyed HMAC of the code. The key never touches the database. */
    private function hash(string $otp, string $salt, string $emailN, string $token): string
    {
        return hash_hmac('sha256', $otp . '|' . $emailN, $token . '|' . $salt);
    }

    /** Expired codes are worthless — drop anything older than two days. */
    private function purgeStale(int $now): void
    {
        try {
            $this->otps->where('created_at <', date('Y-m-d H:i:s', $now - 2 * DAY))->delete();
        } catch (\Throwable $e) {
            log_message('error', 'RegistrationOtpService::purgeStale failed: ' . $e->getMessage());
        }
    }

    private function mask(string $email): string
    {
        $at = strrpos($email, '@');
        if ($at === false) {
            return '***';
        }
        $local = substr($email, 0, $at);

        return substr($local, 0, 1) . str_repeat('*', max(2, min(6, strlen($local) - 1))) . substr($email, $at);
    }

    /**
     * Send the code through the EXISTING email service. Returns false — never throws —
     * when the message could not be handed off.
     */
    private function deliver(string $to, string $otp, string $contactName = ''): bool
    {
        try {
            $mail = new EmailService();
            if (! $mail->isConfigured()) {
                log_message('error', 'RegistrationOtpService: email service is not configured — verification code not sent.');

                return false;
            }

            $minutes = max(1, (int) ceil($this->config->otpTtlSeconds / 60));
            // Shared registration-email composer (template text, NATOPERA brand, escaping, plain-text part).
            $msg = RegistrationNotificationService::composeOtp(mb_substr($contactName, 0, 120), $otp, $minutes);

            return $mail->send($to, $msg['subject'], $msg['html'], ['wrap' => false, 'text' => $msg['text']]);
        } catch (\Throwable $e) {
            // Class only — the message could carry request detail; never the code.
            log_message('error', 'RegistrationOtpService::deliver failed (' . get_class($e) . ')');

            return false;
        }
    }
    // ── Result shape ─────────────────────────────────────────────────────

    private function ok(string $message, array $extra = []): array
    {
        return array_merge(['success' => true, 'code' => 'ok', 'message' => $message, 'status' => 200], $extra);
    }

    private function fail(string $code, string $message, int $status, array $extra = []): array
    {
        return array_merge(['success' => false, 'code' => $code, 'message' => $message, 'status' => $status], $extra);
    }
}
