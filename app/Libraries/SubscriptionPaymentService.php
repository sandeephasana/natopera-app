<?php

namespace App\Libraries;

use Config\PaymentGateways;

/**
 * SubscriptionPaymentService — SaaS subscription billing ONLY.
 *
 * Uses the Super Admin's platform PayPal account (from .env: PAYPAL_CLIENT_ID /
 * PAYPAL_SECRET / PAYPAL_MODE). Money collected here belongs to NATOPERA.
 *
 * Used by: Admin\PlanUsage (School/Affiliate plan upgrades & renewals).
 * MUST NOT be used for student fee collection — see TenantPaymentGatewayService.
 */
class SubscriptionPaymentService
{
    private PaymentGateways $cfg;
    private ?PayPalClient $paypal = null;

    public function __construct()
    {
        $this->cfg = config('PaymentGateways');
        $cid    = (string) (env('PAYPAL_CLIENT_ID') ?: '');
        $secret = (string) (env('PAYPAL_SECRET') ?: '');
        $mode   = strtolower((string) (env('PAYPAL_MODE') ?: 'sandbox'));
        if ($cid !== '' && $secret !== '') {
            $this->paypal = new PayPalClient($cid, $secret, $mode);
        }
    }

    /** True when the platform PayPal account is configured (live or sandbox). */
    public function paypalReady(): bool
    {
        return $this->paypal !== null && $this->paypal->ready();
    }

    /** @return array{id:string, approveUrl:string} */
    public function createOrder(float $amount, string $currency, string $returnUrl, string $cancelUrl, string $description = 'NATOPERA Subscription', ?array $item = null): array
    {
        if (! $this->paypalReady()) {
            throw new \RuntimeException('Platform PayPal is not configured.');
        }
        return $this->paypal->createOrder($amount, $currency, $returnUrl, $cancelUrl, $description, $item);
    }

    /** @return array{success:bool, reference:?string, status:string, raw:array} */
    public function capture(string $orderId): array
    {
        if (! $this->paypalReady()) {
            throw new \RuntimeException('Platform PayPal is not configured.');
        }
        return $this->paypal->capture($orderId);
    }
}
