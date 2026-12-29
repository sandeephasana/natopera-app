<?php

namespace App\Libraries;

use App\Models\TenantGatewayModel;

/**
 * TenantPaymentGatewayService — student / parent FEE collection ONLY.
 *
 * Loads the active gateway configured by a School/Affiliate (nato_tenant_gateways)
 * and collects fees into THAT tenant's own account. Money never touches the
 * Super Admin's PayPal — that belongs to SubscriptionPaymentService.
 *
 * For an affiliate's students, pass the affiliate's tenant id so the funds land
 * in the affiliate's gateway.
 *
 * Currently PayPal is wired for real (redirect flow). Stripe / Razorpay / PayU
 * fall back to the simulated success path until their SDK flows are added — the
 * routing & storage are already gateway-agnostic.
 */
class TenantPaymentGatewayService
{
    private int $tenantId;
    private ?array $gw;

    public function __construct(int $tenantId)
    {
        $this->tenantId = $tenantId;
        $this->gw = (new TenantGatewayModel())->active($tenantId);
    }

    /** The active gateway type (paypal|stripe|...) or null when none configured. */
    public function gatewayType(): ?string
    {
        return $this->gw['gateway'] ?? null;
    }

    /** True when this tenant has a usable, real online gateway (currently PayPal). */
    public function isLive(): bool
    {
        return ($this->gw['gateway'] ?? null) === 'paypal'
            && ! empty($this->gw['client_id']) && ! empty($this->gw['secret']);
    }

    /** True when ANY active gateway exists (real or simulated stand-in). */
    public function isConfigured(): bool
    {
        return $this->gw !== null;
    }

    private function paypal(): PayPalClient
    {
        if (! $this->isLive()) {
            throw new \RuntimeException('This school has no live PayPal gateway configured.');
        }
        return new PayPalClient($this->gw['client_id'], $this->gw['secret'], $this->gw['mode'] ?? 'sandbox');
    }

    /** @return array{id:string, approveUrl:string} */
    public function createOrder(float $amount, string $currency, string $returnUrl, string $cancelUrl, string $description = 'NATOPERA Fee', ?array $item = null): array
    {
        return $this->paypal()->createOrder($amount, $currency, $returnUrl, $cancelUrl, $description, $item);
    }

    /** @return array{success:bool, reference:?string, status:string, raw:array} */
    public function capture(string $orderId): array
    {
        return $this->paypal()->capture($orderId);
    }

    /**
     * Simulated synchronous charge for gateways without a wired redirect flow
     * (Stripe/Razorpay/PayU) or when no gateway is configured (sandbox/dev).
     * Returns the same shape used by the legacy PaymentGatewayService::charge().
     * @return array{success:bool, reference:string, gateway:string}
     */
    public function simulateCharge(string $method, float $amount): array
    {
        $gateway = $this->gatewayType() ?: $method;
        return [
            'success'   => true,
            'reference' => strtoupper($gateway) . '-SIM-' . strtoupper(bin2hex(random_bytes(5))),
            'gateway'   => $gateway,
        ];
    }
}
