<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * FeeModel — Step 27 Fee Structure
 *
 * Primary table is nato_products (reusable fee items / merchandise).
 * Also exposes helpers for nato_discounts and a read-only overview of
 * per-class fees stored on nato_classes.
 */
class FeeModel extends Model
{
    protected $table         = 'nato_products';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'name', 'description', 'price', 'type', 'status', 'created_at',
    ];

    // ── Fee items (products) ──────────────────────────────────────────────

    public function getFeeItems(int $tenantId, ?string $type = null): array
    {
        $b = $this->db->table('nato_products')->where('tenant_id', $tenantId);
        if ($type) $b->where('type', $type);
        return $b->orderBy('type', 'ASC')->orderBy('name', 'ASC')->get()->getResultArray();
    }

    public function getFeeItem(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_products')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function createFeeItem(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_products')->insert($data);
        return (int) $this->db->insertID();
    }

    public function updateFeeItem(int $id, int $tenantId, array $data): bool
    {
        return $this->db->table('nato_products')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->update($data);
    }

    public function deleteFeeItem(int $id, int $tenantId): bool
    {
        // Block delete if referenced by any order
        $used = $this->db->table('nato_orders')->where('product_id', $id)->countAllResults();
        if ($used > 0) return false;
        return $this->db->table('nato_products')
            ->where('id', $id)->where('tenant_id', $tenantId)->delete();
    }

    // ── Discounts (nato_discounts) ────────────────────────────────────────

    public function getDiscounts(int $tenantId): array
    {
        return $this->db->table('nato_discounts')
            ->where('tenant_id', $tenantId)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }

    public function getDiscount(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_discounts')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function createDiscount(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_discounts')->insert($data);
        return (int) $this->db->insertID();
    }

    public function updateDiscount(int $id, int $tenantId, array $data): bool
    {
        return $this->db->table('nato_discounts')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->update($data);
    }

    public function deleteDiscount(int $id, int $tenantId): bool
    {
        return $this->db->table('nato_discounts')
            ->where('id', $id)->where('tenant_id', $tenantId)->delete();
    }

    // ── Class fee overview (read-only, from nato_classes) ─────────────────

    public function getClassFees(int $tenantId): array
    {
        return $this->db->table('nato_classes c')
            ->select('c.id, c.name, c.class_fee, c.cc_fee, c.late_fee, c.fee_due_day, c.status,
                      l.name AS location_name,
                      sm.name AS semester_name,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id=c.id AND e.status="active") AS active_students')
            ->join('nato_locations l',  'l.id = c.location_id',  'left')
            ->join('nato_semesters sm', 'sm.id = c.semester_id', 'left')
            ->where('c.tenant_id', $tenantId)
            ->orderBy('c.name', 'ASC')
            ->get()->getResultArray();
    }

    // ── Summary stats for KPI cards ───────────────────────────────────────

    public function getStats(int $tenantId): array
    {
        $db = $this->db;
        return [
            'fee_items'      => $db->table('nato_products')->where('tenant_id', $tenantId)->where('status', 1)->countAllResults(),
            'discounts'      => $db->table('nato_discounts')->where('tenant_id', $tenantId)->where('status', 1)->countAllResults(),
            'classes_priced' => $db->table('nato_classes')->where('tenant_id', $tenantId)->where('class_fee >', 0)->countAllResults(),
            'avg_class_fee'  => round((float) ($db->table('nato_classes')->selectAvg('class_fee', 'a')->where('tenant_id', $tenantId)->where('class_fee >', 0)->get()->getRow()->a ?? 0), 2),
        ];
    }
}
