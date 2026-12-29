<?php

namespace App\Libraries;

/**
 * EmailService — transactional email via the Brevo (Sendinblue) HTTP API.
 *
 * CI4 port of the legacy `mailjet_mail()` helper (which, despite the name,
 * already used Brevo). Safe no-op when no API key is configured, so callers
 * can fire-and-forget without guarding every call site.
 *
 *   (new EmailService())->send('a@b.com', 'Subject', '<p>Hi</p>');
 *   (new EmailService())->send(['a@b.com','c@d.com'], $subj, $html, ['bcc' => [...]]);
 */
class EmailService
{
    private \Config\Brevo $config;

    public function __construct()
    {
        $this->config = config('Brevo');
    }

    public function isConfigured(): bool
    {
        return $this->config->isConfigured();
    }

    /**
     * Send an email.
     *
     * @param string|string[] $to     One address or a list of addresses.
     * @param array $opts  bcc[], cc[], replyTo, replyToName, fromName, text, wrap(bool)
     * @return bool  true on a 2xx Brevo response; false on no-op / failure.
     */
    public function send($to, string $subject, string $html, array $opts = []): bool
    {
        if (!$this->isConfigured()) {
            log_message('info', 'Brevo not configured — email skipped: ' . $subject);
            return false;
        }

        $recipients = $this->validEmails($to);
        if (empty($recipients)) {
            log_message('error', 'EmailService: no valid recipient for "' . $subject . '"');
            return false;
        }

        if ($opts['wrap'] ?? true) {
            $html = $this->wrap($subject, $html, $opts['school'] ?? null, $opts['preheader'] ?? '');
        }

        $sender = ['email' => $this->config->senderEmail, 'name' => $opts['fromName'] ?? $this->config->senderName];

        $payload = [
            'sender'      => $sender,
            'to'          => array_map(fn($e) => ['email' => $e], $recipients),
            'subject'     => $subject,
            'htmlContent' => html_entity_decode($html, ENT_QUOTES, 'UTF-8'),
            'textContent' => $opts['text'] ?? trim(strip_tags($html)),
        ];

        if (!empty($opts['cc']))  $payload['cc']  = array_map(fn($e) => ['email' => $e], $this->validEmails($opts['cc']));
        if (!empty($opts['bcc'])) $payload['bcc'] = array_map(fn($e) => ['email' => $e], $this->validEmails($opts['bcc']));
        if (!empty($opts['replyTo']) && filter_var($opts['replyTo'], FILTER_VALIDATE_EMAIL)) {
            $payload['replyTo'] = array_filter([
                'email' => $opts['replyTo'],
                'name'  => $opts['replyToName'] ?? null,
            ]);
        }

        return $this->post($payload, $subject);
    }

    // ── HTTP POST to Brevo ────────────────────────────────────────────────

    private function post(array $payload, string $subject): bool
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->config->endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => $this->config->timeout,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/json',
                'api-key: ' . $this->config->apiKey,
            ],
        ]);

        $response = curl_exec($ch);
        $code     = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err      = curl_error($ch);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            log_message('info', 'Brevo email sent: ' . $subject);
            return true;
        }
        log_message('error', "Brevo send failed ({$code}) for \"{$subject}\": " . ($err ?: $response));
        return false;
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    /** Normalise + validate a single address or list into a clean array. */
    private function validEmails($to): array
    {
        $list = is_array($to) ? $to : [$to];
        $out  = [];
        foreach ($list as $e) {
            $e = trim((string) $e);
            if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL) && !in_array($e, $out, true)) {
                $out[] = $e;
            }
        }
        return $out;
    }

    /**
     * Wrap body HTML in the branded, school-aware, responsive template.
     * Delegates to EmailTemplate (the single source of branding); $school is the
     * brandFor() array, defaulting to the NATOPERA brand when not supplied.
     */
    public function wrap(string $title, string $bodyHtml, ?array $school = null, string $preheader = ''): string
    {
        return EmailTemplate::wrap($school ?? EmailTemplate::brandFor(null), $title, $bodyHtml, $preheader);
    }
}
