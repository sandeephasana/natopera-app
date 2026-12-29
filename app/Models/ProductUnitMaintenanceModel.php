<?php

namespace App\Models;

use CodeIgniter\Model;

/** Maintenance jobs against a tracked unit — Inventory v2 (V1.2-004). */
class ProductUnitMaintenanceModel extends Model
{
    public const TYPES = ['cleaning', 'repair', 'dry_cleaning', 'alteration', 'general'];

    protected $table         = 'nato_product_unit_maintenance';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'tenant_id', 'unit_id', 'type', 'cost', 'vendor',
        'started_at', 'completed_at', 'notes', 'created_by',
    ];

    /** Jobs still open — the unit is away and cannot be issued. */
    public function open(int $tenantId): array
    {
        return $this->select('nato_product_unit_maintenance.*, u.asset_tag, p.name AS product_name')
            ->join('nato_product_units u', 'u.id = nato_product_unit_maintenance.unit_id', 'left')
            ->join('nato_products p', 'p.id = u.product_id', 'left')
            ->where('nato_product_unit_maintenance.tenant_id', $tenantId)
            ->where('nato_product_unit_maintenance.completed_at IS NULL', null, false)
            ->orderBy('nato_product_unit_maintenance.started_at', 'ASC')
            ->findAll(200);
    }

    public function forUnit(int $unitId): array
    {
        return $this->where('unit_id', $unitId)->orderBy('started_at', 'DESC')->findAll(100);
    }

    public function totalCost(int $tenantId): float
    {
        return (float) ($this->selectSum('cost', 'v')->where('tenant_id', $tenantId)->first()['v'] ?? 0);
    }
}
