<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Individual tracked assets — Inventory v2 (V1.2-004).
 *
 * Only exists for products with track_units = 1. Quantity-only products have
 * no rows here and are unaffected by anything in this class.
 */
class ProductUnitModel extends Model
{
    public const ST_AVAILABLE   = 'available';
    public const ST_RESERVED    = 'reserved';
    public const ST_ISSUED      = 'issued';
    public const ST_RETURNED    = 'returned';
    public const ST_MAINTENANCE = 'maintenance';
    public const ST_DAMAGED     = 'damaged';
    public const ST_LOST        = 'lost';
    public const ST_RETIRED     = 'retired';

    /** Statuses that count toward sellable/rentable stock. */
    public const IN_STOCK = [self::ST_AVAILABLE, self::ST_RETURNED];

    /** Statuses a unit can never leave. */
    public const TERMINAL = [self::ST_LOST, self::ST_RETIRED];

    protected $table         = 'nato_product_units';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'tenant_id', 'product_id', 'asset_tag', 'serial_no', 'barcode', 'qr_code',
        'size', 'color', 'purchase_date', 'purchase_cost', 'current_value',
        'condition', 'status', 'location', 'notes', 'retired_at',
    ];

    protected $validationRules = [
        'tenant_id'  => 'required|is_natural_no_zero',
        'product_id' => 'required|is_natural_no_zero',
        'asset_tag'  => 'required|max_length[40]',
    ];

    /** Units of a product that can be allocated right now. */
    public function availableFor(int $productId, int $limit = 50): array
    {
        return $this->where('product_id', $productId)
            ->whereIn('status', self::IN_STOCK)
            ->orderBy('id', 'ASC')
            ->findAll($limit);
    }

    public function countAvailable(int $productId): int
    {
        return $this->where('product_id', $productId)->whereIn('status', self::IN_STOCK)->countAllResults();
    }

    /**
     * Next asset tag for a tenant, e.g. AST-000042.
     * The unique index on (tenant_id, asset_tag) is the real guarantee; on a
     * rare collision the caller retries.
     */
    public function nextTag(int $tenantId): string
    {
        $n = $this->where('tenant_id', $tenantId)->countAllResults() + 1;

        return sprintf('AST-%06d', $n);
    }

    /** Asset register rows with product names joined. */
    public function register(int $tenantId, array $filters = []): array
    {
        $b = $this->select('nato_product_units.*, p.name AS product_name, p.category')
            ->join('nato_products p', 'p.id = nato_product_units.product_id', 'left')
            ->where('nato_product_units.tenant_id', $tenantId);

        if (! empty($filters['status']))     { $b->where('nato_product_units.status', $filters['status']); }
        if (! empty($filters['product_id'])) { $b->where('nato_product_units.product_id', (int) $filters['product_id']); }
        if (! empty($filters['q'])) {
            $q = $filters['q'];
            $b->groupStart()
              ->like('nato_product_units.asset_tag', $q)
              ->orLike('nato_product_units.serial_no', $q)
              ->orLike('nato_product_units.barcode', $q)
              ->orLike('p.name', $q)
              ->groupEnd();
        }

        return $b->orderBy('nato_product_units.asset_tag', 'ASC')->findAll(500);
    }

    /** Status counts for the dashboard, in one grouped query. */
    public function statusCounts(int $tenantId): array
    {
        $out = [];
        foreach ($this->select('status, COUNT(*) AS n')->where('tenant_id', $tenantId)
                     ->groupBy('status')->findAll() as $r) {
            $out[$r['status']] = (int) $r['n'];
        }

        return $out;
    }
}
