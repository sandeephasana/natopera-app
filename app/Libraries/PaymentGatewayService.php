<?php

namespace App\Libraries;

use Config\PaymentGateways;

/**
 * Step 29 — Payment Gateway Service
 *
 * Thin abstraction over the configured gateways. In `test` mode (or when a
 * gateway's keys are not yet set) it runs in OFFLINE mode: charges are
 * simulated and return a synthetic transaction reference so the end-to-end
 * payment flow is fully exercisable without live credentials.
 *
 * To go live: add the vendor SDK (e.g. razorpay/razorpay, stripe/stripe-php)
 * via composer, set the keys in .env, flip PaymentGateways::$mode to 'live',
 * and implement the real call inside chargeLive().
 */
class PaymentGatewayService
{
    private PaymentGateways $config;

    public function __construct()
    {
        $this->config = config('PaymentGateways');
    }

    /** Gateways that are turned on, annotated with their configured status. */
    public function availableGateways(): array
    {
        $out = [];
        foreach ($this->config->gateways as $key => $g) {
            if (empty($g['enabled'])) continue;
            $out[$key] = $g + [
                'key'        => $key,
                'configured' => $this->config->isConfigured($key),
            ];
        }
        return $out;
    }

    /** Full method list for the record-payment dropdown (manual + live gateways). */
    public function paymentMethods(): array
    {
        $methods = $this->config->manualMethods;
        foreach ($this->availableGateways() as $key => $g) {
            $methods[$g['method']] = $g['label'] . ($g['configured'] ? '' : ' (test mode)');
        }
        return $methods;
    }

    public function mode(): string
    {
        return $this->config->mode;
    }

    /**
     * Charge through a gateway.
     *
     * @return array{success:bool, reference:string, mode:string, message:string}
     */
    public function charge(string $gateway, float $amount, array $meta = []): array
    {
        $currency = $meta['currency'] ?? $this->config->currency;

        // Live mode with configured keys → real SDK call (not yet wired).
        if ($this->config->mode === 'live' && $this->config->isConfigured($gateway)) {
            return $this->chargeLive($gateway, $amount, $currency, $meta);
        }

        // Offline / test mode → simulate a successful authorisation.
        return [
            'success'   => true,
            'reference' => strtoupper($gateway) . '-TEST-' . strtoupper(bin2hex(random_bytes(5))),
            'mode'      => 'test',
            'message'   => 'Simulated payment (test mode). Configure ' . $gateway . ' keys and set mode=live for real charges.',
        ];
    }

    /**
     * Real gateway call. Implement per-vendor once SDK + keys are available.
     * Throws by default so a misconfigured "live" attempt fails loudly rather
     * than silently pretending to charge.
     */
    private function chargeLive(string $gateway, float $amount, string $currency, array $meta): array
    {
        //   stripe   → \Stripe\Charge::create([...])
        //   PayPal uses the redirect flow below (paypalCreateOrder/paypalCapture), not a sync charge.
        throw new \RuntimeException(
            "Live charge for '{$gateway}' is not implemented yet. Add the vendor SDK and complete chargeLive()."
        );
    }

    // ══════════════════════ PayPal (Orders v2, redirect flow) ══════════════════════

    /** True when PayPal client id + secret are present in .env. */
    public function paypalReady(): bool
    {
        return $this->config->isConfigured('paypal');
    }

    /** OAuth2 client-credentials access token. */
    private function paypalToken(): string
    {
        $res = $this->paypalCurl(
            'POST', '/v1/oauth2/token', 'grant_type=client_credentials',
            ['Content-Type: application/x-www-form-urlencoded'],
            (string) env('PAYPAL_CLIENT_ID') . ':' . (string) env('PAYPAL_SECRET')
        );
        if (empty($res['body']['access_token'])) {
            throw new \RuntimeException('PayPal auth failed (' . $res['code'] . '): ' . json_encode($res['body']));
        }
        return $res['body']['access_token'];
    }

    /**
     * Create a CAPTURE order and return its id + the buyer approval URL.
     * @return array{id:string, approveUrl:string}
     */
    public function paypalCreateOrder(float $amount, string $currency, string $returnUrl, string $cancelUrl, string $description = 'NATOPERA'): array
    {
        $token = $this->paypalToken();
        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'amount'      => ['currency_code' => $currency, 'value' => number_format($amount, 2, '.', '')],
                'description' => mb_substr($description, 0, 127),
            ]],
            'application_context' => [
                'brand_name'  => 'NATOPERA',
                'user_action' => 'PAY_NOW',
                'return_url'  => $returnUrl,
                'cancel_url'  => $cancelUrl,
            ],
        ];
        $res = $this->paypalCurl('POST', '/v2/checkout/orders', json_encode($payload),
            ['Content-Type: application/json', 'Authorization: Bearer ' . $token]);

        if (empty($res['body']['id'])) {
            throw new \RuntimeException('PayPal order create failed (' . $res['code'] . '): ' . json_encode($res['body']));
        }
        $approve = '';
        foreach ($res['body']['links'] ?? [] as $l) {
            if (($l['rel'] ?? '') === 'approve') { $approve = $l['href']; break; }
        }
        return ['id' => $res['body']['id'], 'approveUrl' => $approve];
    }

    /**
     * Capture an approved order.
     * @return array{success:bool, reference:?string, status:string, raw:array}
     */
    public function paypalCapture(string $orderId): array
    {
        $token = $this->paypalToken();
        $res   = $this->paypalCurl('POST', '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture', '{}',
            ['Content-Type: application/json', 'Authorization: Bearer ' . $token]);

        $status = $res['body']['status'] ?? 'FAILED';
        $capId  = $res['body']['purchase_units'][0]['payments']['captures'][0]['id'] ?? ($res['body']['id'] ?? null);
        return [
            'success'   => $status === 'COMPLETED',
            'reference' => $capId ? 'PAYPAL-' . $capId : null,
            'status'    => $status,
            'raw'       => $res['body'],
        ];
    }

    /** Minimal curl to the PayPal REST API. $basicAuth = "client:secret" or null. */
    private function paypalCurl(string $method, string $path, string $body, array $headers, ?string $basicAuth = null): array
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->config->paypalBase() . $path,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 20,
        ]);
        if ($basicAuth !== null) {
            curl_setopt($ch, CURLOPT_USERPWD, $basicAuth);
        }
        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            throw new \RuntimeException('PayPal connection error: ' . $err);
        }
        return ['code' => $code, 'body' => json_decode($raw, true) ?: []];
    }
}
