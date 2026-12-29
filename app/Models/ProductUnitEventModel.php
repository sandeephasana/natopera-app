<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Append-only audit trail for tracked units — Inventory v2 (V1.2-004).
 *
 * Rows are never updated or deleted: a unit's history must remain
 * reconstructable even after the assignment that caused an event is gone.
 */
class ProductUnitEventModel extends Model
{
    protected $table         = 'nato_product_unit_events';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'tenant_id', 'unit_id', 'event', 'from_status', 'to_status', 'condition',
        'assignment_id', 'student_id', 'cost', 'photo', 'notes', 'actor_id', 'created_at',
    ];

    /**
     * Record an event. Never throws — losing an audit row must not roll back
     * the operation it describes, but it is logged loudly.
     */
    public function record(array $data): bool
    {
        try {
            $data['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');

            return (bool) $this->insert($data);
        } catch (\Throwable $e) {
            log_message('error', 'ProductUnitEventModel::record failed: ' . $e->getMessage());

            return false;
        }
    }

    public function forUnit(int $unitId, int $limit = 200): array
    {
        return $this->where('unit_id', $unitId)->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->findAll($limit);
    }
}
