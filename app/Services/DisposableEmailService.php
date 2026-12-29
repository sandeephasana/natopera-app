<?php

namespace App\Services;

use Config\Registration as RegistrationConfig;

/**
 * Blocks throw-away email providers on the public registration form.
 *
 * The domain list lives in Config\Registration so operations can extend it
 * without a code change. Disabled entirely via REG_DISPOSABLE_ENABLED=false.
 */
class DisposableEmailService
{
    private RegistrationConfig $config;

    public function __construct(?RegistrationConfig $config = null)
    {
        $this->config = $config ?? config('Registration');
    }

    public function isDisposable(?string $email): bool
    {
        if (! $this->config->disposableEnabled) {
            return false;
        }

        $domain = $this->domainOf($email);
        if ($domain === '') {
            return false;
        }

        foreach ($this->config->disposableDomains as $blocked) {
            $blocked = strtolower(trim($blocked));
            // Match the domain itself and any subdomain of it.
            if ($domain === $blocked || str_ends_with($domain, '.' . $blocked)) {
                return true;
            }
        }

        return false;
    }

    private function domainOf(?string $email): string
    {
        $email = strtolower(trim((string) $email));
        $at    = strrpos($email, '@');
        return $at === false ? '' : substr($email, $at + 1);
    }
}
