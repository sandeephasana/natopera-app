<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Brevo (formerly Sendinblue) transactional-email settings.
 *
 * Values come from .env so the API key never lives in source control:
 *   BREVO_API_KEY      = xkeysib-...
 *   BREVO_SENDER_EMAIL = support@natopera.com   (optional)
 *   BREVO_SENDER_NAME  = NATOPERA               (optional)
 *   BREVO_ENABLED      = true|false             (optional; defaults on when a key is present)
 *
 * Ported from the legacy CI3 helper `old code/helpers/mailjet_helper.php`.
 */
class Brevo extends BaseConfig
{
    public string $apiKey;
    public string $senderEmail;
    public string $senderName;
    public bool   $enabled;
    public string $endpoint = 'https://api.brevo.com/v3/smtp/email';
    public int    $timeout  = 8;   // seconds — email is best-effort, don't stall the request

    public function __construct()
    {
        parent::__construct();
        $this->apiKey      = (string) (env('BREVO_API_KEY')      ?: '');
        $this->senderEmail = (string) (env('BREVO_SENDER_EMAIL') ?: 'support@natopera.com');
        $this->senderName  = (string) (env('BREVO_SENDER_NAME')  ?: 'NATOPERA');

        $envEnabled = env('BREVO_ENABLED');
        $this->enabled = $envEnabled === null
            ? ($this->apiKey !== '')
            : filter_var($envEnabled, FILTER_VALIDATE_BOOLEAN);
    }

    /** True only when a real (non-placeholder) key is present and email is enabled. */
    public function isConfigured(): bool
    {
        return $this->enabled
            && $this->apiKey !== ''
            && stripos($this->apiKey, 'xxxx') === false;
    }
}
