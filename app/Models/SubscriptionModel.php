<?php

namespace App\Models;

use CodeIgniter\Model;

class SubscriptionModel extends Model
{
    protected $table         = 'nato_subscriptions';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'plan_id', 'billing_cycle',
        'amount_paid', 'started_at', 'expires_at', 'payment_ref', 'status',
    ];

    public function getAll(array $filters = []): array
    {
        $b = $this->db->table('nato_subscriptions s')
            ->select('s.*, t.name AS school_name, t.logo AS school_logo, t.email AS school_email, t.status AS school_status,
                      p.name AS plan_name, p.price_monthly, p.price_yearly')
            ->join('nato_tenants t', 't.id = s.tenant_id', 'left')
            ->join('nato_plans p',   'p.id = s.plan_id',   'left');

        if (!empty($filters['status']))    $b->where('s.status', $filters['status']);
        if (!empty($filters['plan_id']))   $b->where('s.plan_id', $filters['plan_id']);
        if (!empty($filters['tenant_id'])) $b->where('s.tenant_id', $filters['tenant_id']);

        return $b->orderBy('s.started_at', 'DESC')->get()->getResultArray();
    }

    public function getForTenant(int $tenantId): array
    {
        return $this->db->table('nato_subscriptions s')
            ->select('s.*, p.name AS plan_name, p.max_students, p.price_monthly, p.price_yearly, p.features')
            ->join('nato_plans p', 'p.id = s.plan_id', 'left')
            ->where('s.tenant_id', $tenantId)
            ->orderBy('s.started_at', 'DESC')
            ->get()->getResultArray();
    }

    public function getActiveSub(int $tenantId): ?array
    {
        $row = $this->db->table('nato_subscriptions s')
            ->select('s.*, p.name AS plan_name, p.max_students, p.features')
            ->join('nato_plans p', 'p.id = s.plan_id', 'left')
            ->where('s.tenant_id', $tenantId)
            ->where('s.status', 'active')
            ->orderBy('s.expires_at', 'DESC')
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function assignPlan(int $tenantId, int $planId, string $cycle, float $amount, ?string $ref, string $startAt, ?string $expiresAt): int
    {
        $db = $this->db;
        $db->transStart();

        // Cancel any current active subscription
        $db->table('nato_subscriptions')
            ->where('tenant_id', $tenantId)->where('status', 'active')
            ->update(['status' => 'cancelled']);

        // Insert new subscription
        $newId = $this->insert([
            'tenant_id'     => $tenantId,
            'plan_id'       => $planId,
            'billing_cycle' => $cycle,
            'amount_paid'   => $amount,
            'payment_ref'   => $ref,
            'started_at'    => $startAt,
            'expires_at'    => $expiresAt,
            'status'        => 'active',
        ]);

        // Sync plan_id on tenant
        $db->table('nato_tenants')->where('id', $tenantId)->update([
            'plan_id'         => $planId,
            'plan_expires_at' => $expiresAt ? date('Y-m-d', strtotime($expiresAt)) : null,
        ]);

        $db->transComplete();
        return (int) $newId;
    }

    public function renew(int $subId, string $newExpiry, float $amount, ?string $ref): void
    {
        $sub = $this->find($subId);
        if (!$sub) return;

        $this->update($subId, [
            'expires_at'  => $newExpiry,
            'amount_paid' => $sub['amount_paid'] + $amount,
            'payment_ref' => $ref ?: $sub['payment_ref'],
            'status'      => 'active',
        ]);
        $this->db->table('nato_tenants')->where('id', $sub['tenant_id'])
            ->update(['plan_expires_at' => date('Y-m-d', strtotime($newExpiry))]);
    }

    public function expire(int $subId): void
    {
        $sub = $this->find($subId);
        if (!$sub) return;
        $this->update($subId, ['status' => 'expired']);
        // Downgrade tenant to free plan (id=1)
        $this->db->table('nato_tenants')->where('id', $sub['tenant_id'])
            ->update(['plan_id' => 1, 'plan_expires_at' => null]);
    }

    /**
     * E012.1 — Cancel every live subscription for a tenant.
     *
     * Called when a school is archived: the organization is out of service, so
     * it must stop being billed, stop appearing as an active subscriber and stop
     * being chased for renewal. Unlike expire() this does NOT touch the tenant's
     * plan_id — unarchiving should restore the school as it was, with the super
     * admin re-assigning a plan deliberately.
     *
     * @return int Number of subscriptions cancelled.
     */
    public function cancelActiveForTenant(int $tenantId): int
    {
        $live = $this->db->table('nato_subscriptions')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['active'])
            ->countAllResults();

        if ($live > 0) {
            $this->db->table('nato_subscriptions')
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);
        }
        return $live;
    }

    public function getStats(): array
    {
        $db = $this->db;
        return [
            'active'    => $db->table('nato_subscriptions')->where('status','active')->countAllResults(),
            'expiring'  => $db->table('nato_subscriptions')->where('status','active')->where('expires_at <=', date('Y-m-d', strtotime('+30 days')))->where('expires_at >', date('Y-m-d'))->countAllResults(),
            'expired'   => $db->table('nato_subscriptions')->where('status','expired')->countAllResults(),
            'cancelled' => $db->table('nato_subscriptions')->where('status','cancelled')->countAllResults(),
            'mrr'       => (float)($db->query("SELECT COALESCE(SUM(CASE WHEN billing_cycle='monthly' THEN amount_paid WHEN billing_cycle='yearly' THEN amount_paid/12 ELSE 0 END),0) AS mrr FROM nato_subscriptions WHERE status='active'")->getRow()->mrr ?? 0),
        ];
    }
}
