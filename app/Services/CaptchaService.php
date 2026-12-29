<?php

namespace App\Services;

use Config\Registration as RegistrationConfig;

/**
 * Provider-agnostic CAPTCHA verification for the public registration form.
 *
 * Providers are selected by REG_CAPTCHA_PROVIDER so they can be switched
 * without code changes:
 *   turnstile → Cloudflare Turnstile (recommended: invisible, privacy-first)
 *   recaptcha → Google reCAPTCHA v3 (score-based)
 *   none      → verification skipped (development / not yet configured)
 */
class CaptchaService
{
    private const ENDPOINTS = [
        'turnstile' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        'recaptcha' => 'https://www.google.com/recaptcha/api/siteverify',
    ];

    private RegistrationConfig $config;

    public function __construct(?RegistrationConfig $config = null)
    {
        $this->config = $config ?? config('Registration');
    }

    /**
     * @return array{success:bool, score:?float, reason:?string}
     */
    public function verify(?string $token, string $ip = ''): array
    {
        if (! $this->config->captchaEnabled()) {
            return ['success' => true, 'score' => null, 'reason' => 'captcha disabled'];
        }

        if (empty($token)) {
            return ['success' => false, 'score' => null, 'reason' => 'missing captcha token'];
        }

        $endpoint = self::ENDPOINTS[$this->config->captchaProvider] ?? null;
        if ($endpoint === null) {
            // Unknown provider is a misconfiguration, not a visitor's fault.
            log_message('error', 'CaptchaService: unknown provider ' . $this->config->captchaProvider);
            return ['success' => true, 'score' => null, 'reason' => 'unknown provider — skipped'];
        }

        $payload = [
            'secret'   => $this->config->captchaSecret,
            'response' => $token,
        ];
        if ($ip !== '') {
            $payload['remoteip'] = $ip;
        }

        $body = $this->post($endpoint, $payload);
        if ($body === null) {
            // Provider unreachable. Fail OPEN so an outage at Cloudflare/Google
            // cannot take the signup page down; the other layers still apply.
            log_message('error', 'CaptchaService: provider unreachable, failing open');
            return ['success' => true, 'score' => null, 'reason' => 'provider unreachable — skipped'];
        }

        $ok    = (bool) ($body['success'] ?? false);
        $score = isset($body['score']) ? (float) $body['score'] : null;

        if (! $ok) {
            $codes = implode(',', (array) ($body['error-codes'] ?? []));
            return ['success' => false, 'score' => $score, 'reason' => 'captcha rejected' . ($codes !== '' ? " ({$codes})" : '')];
        }

        // reCAPTCHA v3 returns a score; Turnstile does not.
        if ($score !== null && $score < $this->config->captchaMinScore) {
            return [
                'success' => false,
                'score'   => $score,
                'reason'  => sprintf('score %.2f < %.2f', $score, $this->config->captchaMinScore),
            ];
        }

        return ['success' => true, 'score' => $score, 'reason' => null];
    }

    /** POST form-encoded and decode JSON. Returns null on transport failure. */
    private function post(string $url, array $payload): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($payload),
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $code !== 200) {
            return null;
        }

        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
