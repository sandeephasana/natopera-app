<?php

namespace App\Models;

use CodeIgniter\Model;

class AffiliateBillingSettingsModel extends Model
{
    protected $table         = 'nato_affiliate_billing_settings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'tenant_id', 'affiliate_id', 'billing_type',
        'rate_per_student', 'fixed_amount', 'billing_cycle',
        'due_day', 'currency', 'notes', 'is_active',
        // V5.6.000 — Percentage-of-Revenue inputs, Fixed mode and the contract
        // window. Without these in allowedFields CI4 silently drops them on save.
        'revenue_amount', 'percent_rate', 'fixed_mode',
        'contract_months', 'contract_start', 'contract_end',
        // V5.7.000 — explicit recurring-generation switch.
        'auto_generate',
    ];
    protected $useTimestamps = true;

    public function forSchool(int $tenantId): array
    {
        return $this->db->table('nato_affiliate_billing_settings s')
            ->select('s.*, t.name AS affiliate_name, t.email AS affiliate_email,
                      (SELECT COUNT(*) FROM nato_students WHERE tenant_id=s.affiliate_id AND status="active") AS active_students')
            ->join('nato_tenants t', 't.id = s.affiliate_id', 'left')
            ->where('s.tenant_id', $tenantId)
            ->orderBy('t.name')
            ->get()->getResultArray();
    }

    public function getForPair(int $tenantId, int $affiliateId): ?array
    {
        return $this->where('tenant_id', $tenantId)
            ->where('affiliate_id', $affiliateId)
            ->first();
    }

    public function upsert(int $tenantId, int $affiliateId, array $data): void
    {
        $existing = $this->getForPair($tenantId, $affiliateId);
        if ($existing) {
            $this->update($existing['id'], $data);
        } else {
            $this->insert(array_merge($data, [
                'tenant_id'    => $tenantId,
                'affiliate_id' => $affiliateId,
            ]));
        }
    }

    public function getActiveForSchool(int $tenantId): array
    {
        return $this->where('tenant_id', $tenantId)
            ->where('is_active', 1)
            ->findAll();
    }
}
