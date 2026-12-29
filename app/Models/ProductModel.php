<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Product catalogue (purchase + rental). Schools sell or rent products to students;
 * issuance/lifecycle lives in nato_product_assignments (ProductAssignmentModel).
 */
class ProductModel extends Model
{
    protected $table         = 'nato_products';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'kind', 'category', 'sku', 'quantity', 'name', 'description',
        'price', 'rental_fee', 'security_deposit', 'image', 'digital_file', 'digital_name',
        'status', 'created_at', 'updated_at',
     'track_units', 'type',];

    protected $afterInsert = ['syncSearchIndex'];
    protected $afterUpdate = ['syncSearchIndex'];
    protected $afterDelete = ['dropSearchIndex'];

    protected function syncSearchIndex(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) { \App\Services\SearchIndexService::index('product', $id); }
        return $data;
    }

    protected function dropSearchIndex(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) { \App\Services\SearchIndexService::remove('product', $id); }
        return $data;
    }

    public const CATEGORIES = [
        'purchase' => ['Costumes', 'Dance Accessories', 'Books', 'Audio Files', 'Video Courses', 'Merchandise'],
        'rental'   => ['Costumes', 'Jewelry', 'Props', 'Instruments', 'Event Materials'],
    ];

    /** Catalogue with live "out on rent" + assignment counts. */
    public function getForTenant(int $tenantId, array $filters = []): array
    {
        $b = $this->db->table('nato_products p')
            ->select("p.*,
                (SELECT COALESCE(SUM(a.quantity - a.returned_qty),0) FROM nato_product_assignments a
                   WHERE a.product_id = p.id AND " . ProductAssignmentModel::onLoanSql('a') . ") AS out_qty,
                (SELECT COUNT(*) FROM nato_product_assignments a WHERE a.product_id = p.id) AS assign_count")
            ->where('p.tenant_id', $tenantId);

        // E013 §3: archived products are hidden unless the Archive Center asks.
        $b->where(empty($filters['archived']) ? 'p.archived_at IS NULL' : 'p.archived_at IS NOT NULL', null, false);

        if (!empty($filters['kind']))     $b->where('p.kind', $filters['kind']);
        if (!empty($filters['category'])) $b->where('p.category', $filters['category']);
        if (isset($filters['status']) && $filters['status'] !== '') $b->where('p.status', (int) $filters['status']);
        if (!empty($filters['search']))   $b->groupStart()->like('p.name', $filters['search'])->orLike('p.sku', $filters['search'])->groupEnd();

        return $b->orderBy('p.created_at', 'DESC')->get()->getResultArray();
    }

    public function getActive(int $tenantId, ?string $kind = null): array
    {
        // E013 §3: archived products never appear in pickers or the store.
        $b = $this->where('tenant_id', $tenantId)->where('status', 1)
                  ->where('archived_at IS NULL', null, false);
        if ($kind) $b->where('kind', $kind);
        return $b->orderBy('name', 'ASC')->findAll();
    }

    public function getDetail(int $id, int $tenantId): ?array
    {
        return $this->where('id', $id)->where('tenant_id', $tenantId)->first();
    }

    /** Catalogue KPIs for the inventory header. */
    public function inventoryStats(int $tenantId): array
    {
        $r = $this->db->query("SELECT
                COUNT(*) total,
                SUM(kind='purchase') purchase,
                SUM(kind='rental') rental,
                COALESCE(SUM(quantity),0) stock
            FROM nato_products WHERE tenant_id=?", [$tenantId])->getRowArray();
        return [
            'total' => (int) $r['total'], 'purchase' => (int) $r['purchase'],
            'rental' => (int) $r['rental'], 'stock' => (int) $r['stock'],
        ];
    }

    public function adjustStock(int $id, int $delta): void
    {
        $this->db->query("UPDATE nato_products SET quantity = GREATEST(0, quantity + ?) WHERE id=?", [$delta, $id]);
    }
}
