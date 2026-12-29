<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Step 29 — Payment Gateway Integration
 *
 * Central registry of supported gateways. Credentials are pulled from the
 * environment (.env) so keys never live in source control. A gateway is
 * considered "configured" once its required env keys are present, and
 * "enabled" when GATEWAY.<name>.enabled is true.
 *
 * Live charge calls require the relevant vendor SDK + valid keys; until then
 * the PaymentGatewayService runs in offline/manual mode (see that class).
 */
class PaymentGateways extends BaseConfig
{
    /** Global mode for the synchronous charge() path: 'test' or 'live'. */
    public string $mode = 'test';

    public function __construct()
    {
        parent::__construct();
        $this->mode = (string) (env('PAYMENT_MODE') ?: $this->mode);
    }

    /** PayPal REST base URL — sandbox unless PAYPAL_MODE=live. */
    public function paypalBase(): string
    {
        return strtolower((string) env('PAYPAL_MODE', 'sandbox')) === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    /** Default currency for charges (US-based platform). */
    public string $currency = 'USD';

    /**
     * Gateway definitions. `keys` lists the env vars that must be set for the
     * gateway to be usable. `methods` maps to the nato_payments.method enum.
     */
    public array $gateways = [
        'stripe' => [
            'label'   => 'Stripe',
            'enabled' => true,
            'method'  => 'stripe',
            'icon'    => 'ri-visa-line',
            'keys'    => ['STRIPE_PUBLISHABLE_KEY', 'STRIPE_SECRET_KEY'],
            'currencies' => ['USD', 'CAD', 'GBP', 'EUR'],
        ],
        'paypal' => [
            'label'   => 'PayPal',
            'enabled' => true,
            'method'  => 'paypal',
            'icon'    => 'ri-paypal-line',
            'keys'    => ['PAYPAL_CLIENT_ID', 'PAYPAL_SECRET'],
            'currencies' => ['USD', 'CAD', 'GBP', 'EUR'],
        ],
        // International gateways — available but off by default on the US platform
        'razorpay' => [
            'label'   => 'Razorpay',
            'enabled' => false,
            'method'  => 'razorpay',
            'icon'    => 'ri-bank-card-line',
            'keys'    => ['RAZORPAY_KEY_ID', 'RAZORPAY_KEY_SECRET'],
            'currencies' => ['INR'],
        ],
        'payu' => [
            'label'   => 'PayU',
            'enabled' => false,
            'method'  => 'payu',
            'icon'    => 'ri-secure-payment-line',
            'keys'    => ['PAYU_MERCHANT_KEY', 'PAYU_MERCHANT_SALT'],
            'currencies' => ['INR'],
        ],
        'telr' => [
            'label'   => 'Telr',
            'enabled' => false,
            'method'  => 'telr',
            'icon'    => 'ri-secure-payment-line',
            'keys'    => ['TELR_STORE_ID', 'TELR_AUTH_KEY'],
            'currencies' => ['AED', 'USD'],
        ],
    ];

    /** Offline methods always available for manual recording by staff. */
    public array $manualMethods = [
        'cash'          => 'Cash',
        'bank_transfer' => 'Bank Transfer',
        'cheque'        => 'Cheque',
        'upi'           => 'UPI',
        'card'          => 'Card (POS)',
        'other'         => 'Other',
    ];

    /** True when every required env key for a gateway is present & non-empty. */
    public function isConfigured(string $gateway): bool
    {
        if (!isset($this->gateways[$gateway])) return false;
        foreach ($this->gateways[$gateway]['keys'] as $envKey) {
            if (empty(env($envKey))) return false;
        }
        return true;
    }
}
