<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Per-tenant payment gateway credentials (School / Affiliate own gateways for
 * collecting student fees). One row per (tenant, gateway); a single row is the
 * active collector at a time.
 */
class TenantGatewayModel extends Model
{
    protected $table         = 'nato_tenant_gateways';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'gateway', 'mode', 'client_id', 'secret',
        'webhook_id', 'webhook_url', 'is_active', 'created_at', 'updated_at',
    ];

    public const GATEWAYS = ['paypal' => 'PayPal', 'stripe' => 'Stripe', 'razorpay' => 'Razorpay', 'payu' => 'PayU'];

    /** All configured gateways for a tenant. */
    public function forTenant(int $tenantId): array
    {
        return $this->where('tenant_id', $tenantId)->orderBy('gateway', 'ASC')->findAll();
    }

    /** The active gateway used to collect this tenant's fees (or null). */
    public function active(int $tenantId): ?array
    {
        return $this->where('tenant_id', $tenantId)->where('is_active', 1)
            ->where('client_id !=', '')->where('secret !=', '')->first();
    }

    /** Insert/update a gateway's settings (keeps existing secret if left blank). */
    public function saveGateway(int $tenantId, string $gateway, array $data): void
    {
        $existing = $this->where('tenant_id', $tenantId)->where('gateway', $gateway)->first();
        $row = [
            'tenant_id'   => $tenantId,
            'gateway'     => $gateway,
            'mode'        => in_array($data['mode'] ?? '', ['sandbox', 'live'], true) ? $data['mode'] : 'sandbox',
            'client_id'   => trim((string) ($data['client_id'] ?? '')),
            'webhook_id'  => trim((string) ($data['webhook_id'] ?? '')) ?: null,
            'webhook_url' => trim((string) ($data['webhook_url'] ?? '')) ?: null,
            'updated_at'  => date('Y-m-d H:i:s'),
        ];
        // Only overwrite the secret when a new one is supplied (so editing other fields keeps it).
        $newSecret = trim((string) ($data['secret'] ?? ''));
        if ($newSecret !== '') {
            $row['secret'] = $newSecret;
        }

        if ($existing) {
            $this->update($existing['id'], $row);
        } else {
            $row['secret']     = $newSecret;
            $row['is_active']  = 0;
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->insert($row);
        }
    }

    /** Make one gateway active (deactivates the others for this tenant). */
    public function activate(int $tenantId, string $gateway): void
    {
        $this->where('tenant_id', $tenantId)->set('is_active', 0)->update();
        $this->where('tenant_id', $tenantId)->where('gateway', $gateway)->set('is_active', 1)->update();
    }

    public function deactivateAll(int $tenantId): void
    {
        $this->where('tenant_id', $tenantId)->set('is_active', 0)->update();
    }
}
