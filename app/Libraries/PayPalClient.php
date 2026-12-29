<?php

namespace App\Libraries;

/**
 * PayPalClient — credential-injected PayPal Orders v2 client (no globals).
 * The SAME class is reused by two completely separate services:
 *   • SubscriptionPaymentService  → Super Admin platform creds (.env)
 *   • TenantPaymentGatewayService → each School/Affiliate's own creds (DB)
 * so subscription billing and student-fee collection never share an account.
 */
class PayPalClient
{
    private string $clientId;
    private string $secret;
    private string $base;

    public function __construct(string $clientId, string $secret, string $mode = 'sandbox')
    {
        $this->clientId = $clientId;
        $this->secret   = $secret;
        $this->base     = strtolower($mode) === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    public function ready(): bool
    {
        return $this->clientId !== '' && $this->secret !== '';
    }

    private function token(): string
    {
        $res = $this->curl('POST', '/v1/oauth2/token', 'grant_type=client_credentials',
            ['Content-Type: application/x-www-form-urlencoded'], $this->clientId . ':' . $this->secret);
        if (empty($res['body']['access_token'])) {
            throw new \RuntimeException('PayPal auth failed (' . $res['code'] . '): ' . json_encode($res['body']));
        }
        return $res['body']['access_token'];
    }

    /**
     * Create an order. Pass $item = ['name' => ..., 'description' => ...] to show a
     * clean, branded line in the PayPal cart; otherwise the line name falls back to
     * $description. A breakdown is always sent so the Grand Total renders correctly.
     *
     * @return array{id:string, approveUrl:string}
     */
    public function createOrder(float $amount, string $currency, string $returnUrl, string $cancelUrl, string $description = 'NATOPERA', ?array $item = null): array
    {
        $value = number_format($amount, 2, '.', '');
        $unit  = ['currency_code' => $currency, 'value' => $value];

        $line = [
            'name'        => mb_substr((string) ($item['name'] ?? $description), 0, 127),
            'quantity'    => '1',
            'unit_amount' => $unit,
            'category'    => 'DIGITAL_GOODS',   // subscriptions / fees → no shipping
        ];
        if (!empty($item['description'])) {
            $line['description'] = mb_substr((string) $item['description'], 0, 127);
        }

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'description' => mb_substr($description, 0, 127),
                'amount'      => $unit + ['breakdown' => ['item_total' => $unit]],
                'items'       => [$line],
            ]],
            'application_context' => [
                'brand_name'          => 'NATOPERA',
                'user_action'         => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
                'return_url'          => $returnUrl,
                'cancel_url'          => $cancelUrl,
            ],
        ];
        $res = $this->curl('POST', '/v2/checkout/orders', json_encode($payload),
            ['Content-Type: application/json', 'Authorization: Bearer ' . $this->token()]);
        if (empty($res['body']['id'])) {
            throw new \RuntimeException('PayPal order create failed (' . $res['code'] . '): ' . json_encode($res['body']));
        }
        $approve = '';
        foreach ($res['body']['links'] ?? [] as $l) {
            if (($l['rel'] ?? '') === 'approve') { $approve = $l['href']; break; }
        }
        return ['id' => $res['body']['id'], 'approveUrl' => $approve];
    }

    /** @return array{success:bool, reference:?string, status:string, raw:array} */
    public function capture(string $orderId): array
    {
        $res = $this->curl('POST', '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture', '{}',
            ['Content-Type: application/json', 'Authorization: Bearer ' . $this->token()]);
        $status = $res['body']['status'] ?? 'FAILED';
        $capId  = $res['body']['purchase_units'][0]['payments']['captures'][0]['id'] ?? ($res['body']['id'] ?? null);
        return [
            'success'   => $status === 'COMPLETED',
            'reference' => $capId ? 'PAYPAL-' . $capId : null,
            'status'    => $status,
            'raw'       => $res['body'],
        ];
    }

    private function curl(string $method, string $path, string $body, array $headers, ?string $basicAuth = null): array
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->base . $path,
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
