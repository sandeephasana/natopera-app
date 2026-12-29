<?php

namespace App\Services;

use App\Models\ProductAssignmentModel;
use App\Models\ProductModel;
use App\Models\ProductUnitEventModel;
use App\Models\ProductUnitMaintenanceModel;
use App\Models\ProductUnitModel;

/**
 * Per-unit asset tracking — Inventory v2 (V1.2-004).
 *
 * OPT-IN. Every method here is a no-op for products with track_units = 0, so
 * the existing quantity-based flow is untouched. Callers may invoke these
 * unconditionally; the service decides whether the product is tracked.
 *
 * This does NOT reimplement rental. Issuance still runs through
 * ProductIssueService and the rental lifecycle through ProductRentalService;
 * this class only allocates and releases the physical units behind them, and
 * keeps nato_products.quantity in step so quantity-based readers keep working.
 */
class ProductUnitService
{
    private ProductModel $products;
    private ProductUnitModel $units;
    private ProductUnitEventModel $events;
    private ProductUnitMaintenanceModel $maintenance;
    private ProductAssignmentModel $assignments;

    public function __construct()
    {
        $this->products    = new ProductModel();
        $this->units       = new ProductUnitModel();
        $this->events      = new ProductUnitEventModel();
        $this->maintenance = new ProductUnitMaintenanceModel();
        $this->assignments = new ProductAssignmentModel();
    }

    /** Is this product tracked per unit? */
    public function isTracked(int $productId): bool
    {
        $p = $this->products->find($productId);

        return $p !== null && (int) ($p['track_units'] ?? 0) === 1;
    }

    // ── Creating units ───────────────────────────────────────────────────

    /**
     * Add a unit to a product, enabling tracking on first use.
     *
     * Turning tracking on does not invalidate the product's existing quantity —
     * syncQuantity() recomputes it from live units, so the two stay consistent.
     */
    public function addUnit(int $tenantId, int $productId, array $data = [], ?int $actorId = null): array
    {
        $p = $this->products->find($productId);
        if ($p === null || (int) $p['tenant_id'] !== $tenantId) {
            return ['ok' => false, 'message' => 'Product not found.'];
        }

        $tag = trim((string) ($data['asset_tag'] ?? '')) ?: $this->units->nextTag($tenantId);

        $ok = $this->units->insert([
            'tenant_id'     => $tenantId,
            'product_id'    => $productId,
            'asset_tag'     => $tag,
            'serial_no'     => $data['serial_no'] ?? null,
            'barcode'       => $data['barcode'] ?? null,
            'qr_code'       => $data['qr_code'] ?? null,
            'size'          => $data['size'] ?? null,
            'color'         => $data['color'] ?? null,
            'purchase_date' => $data['purchase_date'] ?? date('Y-m-d'),
            'purchase_cost' => $data['purchase_cost'] ?? ($p['price'] ?? null),
            'current_value' => $data['current_value'] ?? ($data['purchase_cost'] ?? ($p['price'] ?? null)),
            'condition'     => $data['condition'] ?? 'new',
            'status'        => ProductUnitModel::ST_AVAILABLE,
            'location'      => $data['location'] ?? null,
            'notes'         => $data['notes'] ?? null,
        ]);

        if (! $ok) {
            return ['ok' => false, 'message' => implode(' ', $this->units->errors()) ?: 'Could not add the unit.'];
        }

        $unitId = (int) $this->units->getInsertID();

        $this->events->record([
            'tenant_id' => $tenantId, 'unit_id' => $unitId, 'event' => 'purchased',
            'to_status' => ProductUnitModel::ST_AVAILABLE, 'condition' => $data['condition'] ?? 'new',
            'cost' => $data['purchase_cost'] ?? null, 'actor_id' => $actorId,
            'notes' => 'Unit added to the asset register',
        ]);

        // First unit flips the product into tracked mode.
        if ((int) ($p['track_units'] ?? 0) !== 1) {
            $this->products->update($productId, ['track_units' => 1]);
        }
        $this->syncQuantity($productId);

        return ['ok' => true, 'message' => 'Unit ' . $tag . ' added.', 'id' => $unitId, 'asset_tag' => $tag];
    }

    /**
     * Recompute nato_products.quantity from live units.
     *
     * This is what preserves backward compatibility: every existing query that
     * reads `quantity` keeps returning a truthful number once a product becomes
     * tracked, without those callers knowing units exist.
     */
    public function syncQuantity(int $productId): void
    {
        if (! $this->isTracked($productId)) {
            return;
        }

        $this->products->update($productId, ['quantity' => $this->units->countAvailable($productId)]);
    }

    // ── Allocation ───────────────────────────────────────────────────────

    /**
     * Allocate units to an assignment.
     *
     * No-op (returns an empty allocation, ok = true) for untracked products, so
     * the caller need not branch.
     */
    public function allocate(int $assignmentId, ?int $actorId = null): array
    {
        $a = $this->assignments->find($assignmentId);
        if ($a === null) {
            return ['ok' => false, 'message' => 'Assignment not found.', 'units' => []];
        }

        $productId = (int) $a['product_id'];
        if (! $this->isTracked($productId)) {
            return ['ok' => true, 'message' => 'Product is not unit-tracked.', 'units' => [], 'tracked' => false];
        }

        $need      = max(1, (int) $a['quantity']);
        $available = $this->units->availableFor($productId, $need);

        if (count($available) < $need) {
            return [
                'ok' => false, 'tracked' => true, 'units' => [],
                'message' => sprintf('Only %d unit(s) available but %d needed.', count($available), $need),
            ];
        }

        $db        = db_connect();
        $allocated = [];
        $now       = date('Y-m-d H:i:s');

        foreach ($available as $u) {
            $db->table('nato_product_assignment_units')->insert([
                'assignment_id' => $assignmentId,
                'unit_id'       => (int) $u['id'],
                'created_at'    => $now,
            ]);

            $this->transition((int) $u['id'], ProductUnitModel::ST_ISSUED, 'issued', [
                'assignment_id' => $assignmentId,
                'student_id'    => (int) $a['student_id'],
                'actor_id'      => $actorId,
                'notes'         => 'Issued on assignment #' . $assignmentId,
            ]);

            $allocated[] = $u['asset_tag'];
        }

        $this->syncQuantity($productId);

        return ['ok' => true, 'tracked' => true, 'units' => $allocated,
                'message' => 'Allocated: ' . implode(', ', $allocated)];
    }

    /**
     * Release units when an assignment is returned, applying the inspection
     * outcome to each unit.
     *
     * @param string $condition good|minor_damage|major_damage|lost
     */
    public function release(int $assignmentId, string $condition = 'good', array $opts = []): array
    {
        $rows = db_connect()->table('nato_product_assignment_units')
            ->select('unit_id')->where('assignment_id', $assignmentId)
            ->where('released_at IS NULL', null, false)->get()->getResultArray();

        if ($rows === []) {
            return ['ok' => true, 'released' => 0, 'tracked' => false];
        }

        // Map the assignment-level inspection result onto unit state.
        [$status, $unitCondition, $event] = match ($condition) {
            'lost'         => [ProductUnitModel::ST_LOST, 'unusable', 'lost'],
            'major_damage' => [ProductUnitModel::ST_MAINTENANCE, 'poor', 'damaged'],
            'minor_damage' => [ProductUnitModel::ST_MAINTENANCE, 'fair', 'damaged'],
            default        => [ProductUnitModel::ST_AVAILABLE, null, 'returned'],
        };

        $now       = date('Y-m-d H:i:s');
        $productId = 0;

        foreach ($rows as $r) {
            $unitId = (int) $r['unit_id'];
            $unit   = $this->units->find($unitId);
            if ($unit === null) {
                continue;
            }
            $productId = (int) $unit['product_id'];

            db_connect()->table('nato_product_assignment_units')
                ->where('assignment_id', $assignmentId)->where('unit_id', $unitId)
                ->update(['released_at' => $now]);

            $this->transition($unitId, $status, $event, [
                'assignment_id' => $assignmentId,
                'condition'     => $unitCondition,
                'photo'         => $opts['photo'] ?? null,
                'notes'         => $opts['remarks'] ?? null,
                'actor_id'      => $opts['actor_id'] ?? null,
            ]);

            // Damaged units go straight into a maintenance job so they can't be
            // re-issued while still broken.
            if (in_array($condition, ['minor_damage', 'major_damage'], true)) {
                $this->maintenance->insert([
                    'tenant_id'  => (int) $unit['tenant_id'],
                    'unit_id'    => $unitId,
                    'type'       => $condition === 'major_damage' ? 'repair' : 'cleaning',
                    'started_at' => date('Y-m-d'),
                    'notes'      => 'Raised automatically on return: ' . str_replace('_', ' ', $condition),
                    'created_by' => $opts['actor_id'] ?? null,
                ]);
            }
        }

        if ($productId > 0) {
            $this->syncQuantity($productId);
        }

        return ['ok' => true, 'tracked' => true, 'released' => count($rows)];
    }

    // ── Maintenance ──────────────────────────────────────────────────────

    public function startMaintenance(int $unitId, array $data, ?int $actorId = null): array
    {
        $u = $this->units->find($unitId);
        if ($u === null) {
            return ['ok' => false, 'message' => 'Unit not found.'];
        }
        if (in_array($u['status'], ProductUnitModel::TERMINAL, true)) {
            return ['ok' => false, 'message' => 'Lost or retired units cannot be sent for maintenance.'];
        }

        $type = in_array($data['type'] ?? '', ProductUnitMaintenanceModel::TYPES, true) ? $data['type'] : 'general';

        $this->maintenance->insert([
            'tenant_id'  => (int) $u['tenant_id'],
            'unit_id'    => $unitId,
            'type'       => $type,
            'cost'       => (float) ($data['cost'] ?? 0),
            'vendor'     => $data['vendor'] ?? null,
            'started_at' => $data['started_at'] ?? date('Y-m-d'),
            'notes'      => $data['notes'] ?? null,
            'created_by' => $actorId,
        ]);

        $this->transition($unitId, ProductUnitModel::ST_MAINTENANCE, 'maintained', [
            'actor_id' => $actorId,
            'notes'    => 'Sent for ' . str_replace('_', ' ', $type),
            'cost'     => $data['cost'] ?? null,
        ]);
        $this->syncQuantity((int) $u['product_id']);

        return ['ok' => true, 'message' => 'Maintenance job opened.'];
    }

    /** Close a maintenance job and return the unit to stock. */
    public function completeMaintenance(int $jobId, array $data = [], ?int $actorId = null): array
    {
        $job = $this->maintenance->find($jobId);
        if ($job === null) {
            return ['ok' => false, 'message' => 'Maintenance job not found.'];
        }
        if ($job['completed_at'] !== null) {
            return ['ok' => false, 'message' => 'That job is already closed.'];
        }

        $this->maintenance->update($jobId, [
            'completed_at' => $data['completed_at'] ?? date('Y-m-d'),
            'cost'         => (float) ($data['cost'] ?? $job['cost']),
            'vendor'       => $data['vendor'] ?? $job['vendor'],
            'notes'        => $data['notes'] ?? $job['notes'],
        ]);

        $unitId = (int) $job['unit_id'];
        $this->transition($unitId, ProductUnitModel::ST_AVAILABLE, 'restored', [
            'condition' => $data['condition'] ?? 'good',
            'cost'      => $data['cost'] ?? $job['cost'],
            'actor_id'  => $actorId,
            'notes'     => 'Maintenance completed',
        ]);

        if (! empty($data['condition'])) {
            $this->units->update($unitId, ['condition' => $data['condition']]);
        }

        $u = $this->units->find($unitId);
        if ($u !== null) {
            $this->syncQuantity((int) $u['product_id']);
        }

        return ['ok' => true, 'message' => 'Unit returned to stock.'];
    }

    // ── Retirement / loss ────────────────────────────────────────────────

    public function retire(int $unitId, string $reason = '', ?int $actorId = null): array
    {
        $u = $this->units->find($unitId);
        if ($u === null) {
            return ['ok' => false, 'message' => 'Unit not found.'];
        }
        if ($u['status'] === ProductUnitModel::ST_ISSUED) {
            return ['ok' => false, 'message' => 'This unit is currently issued — record its return first.'];
        }

        $this->units->update($unitId, ['retired_at' => date('Y-m-d H:i:s')]);
        $this->transition($unitId, ProductUnitModel::ST_RETIRED, 'retired', [
            'actor_id' => $actorId, 'notes' => $reason ?: 'Retired from service',
        ]);
        $this->syncQuantity((int) $u['product_id']);

        return ['ok' => true, 'message' => 'Unit retired.'];
    }

    public function markLost(int $unitId, string $reason = '', ?int $actorId = null): array
    {
        $u = $this->units->find($unitId);
        if ($u === null) {
            return ['ok' => false, 'message' => 'Unit not found.'];
        }

        $this->transition($unitId, ProductUnitModel::ST_LOST, 'lost', [
            'actor_id' => $actorId, 'notes' => $reason ?: 'Reported lost',
        ]);
        $this->syncQuantity((int) $u['product_id']);

        return ['ok' => true, 'message' => 'Unit marked lost.'];
    }

    // ── History and reporting ────────────────────────────────────────────

    public function history(int $unitId): array
    {
        return $this->events->forUnit($unitId);
    }

    /** Asset-register summary for the inventory dashboard. */
    public function summary(int $tenantId): array
    {
        $counts = $this->units->statusCounts($tenantId);

        $value = (float) (db_connect()->table('nato_product_units')
            ->selectSum('current_value', 'v')
            ->where('tenant_id', $tenantId)
            ->whereNotIn('status', ProductUnitModel::TERMINAL)
            ->get()->getRowArray()['v'] ?? 0);

        return [
            'total'       => array_sum($counts),
            'available'   => (int) ($counts[ProductUnitModel::ST_AVAILABLE] ?? 0),
            'issued'      => (int) ($counts[ProductUnitModel::ST_ISSUED] ?? 0),
            'maintenance' => (int) ($counts[ProductUnitModel::ST_MAINTENANCE] ?? 0),
            'damaged'     => (int) ($counts[ProductUnitModel::ST_DAMAGED] ?? 0),
            'lost'        => (int) ($counts[ProductUnitModel::ST_LOST] ?? 0),
            'retired'     => (int) ($counts[ProductUnitModel::ST_RETIRED] ?? 0),
            'asset_value' => round($value, 2),
            'maint_cost'  => $this->maintenance->totalCost($tenantId),
            'open_jobs'   => count($this->maintenance->open($tenantId)),
        ];
    }

    // ── Internals ────────────────────────────────────────────────────────

    /**
     * Move a unit to a new status and write the audit row.
     * Terminal states are honoured: a lost or retired unit never moves again.
     */
    private function transition(int $unitId, string $to, string $event, array $meta = []): bool
    {
        $u = $this->units->find($unitId);
        if ($u === null) {
            return false;
        }

        $from = (string) $u['status'];
        if (in_array($from, ProductUnitModel::TERMINAL, true) && $to !== $from) {
            log_message('warning', "Refused unit transition {$from}->{$to} on unit {$unitId}");

            return false;
        }

        $this->units->update($unitId, ['status' => $to]);

        $this->events->record([
            'tenant_id'     => (int) $u['tenant_id'],
            'unit_id'       => $unitId,
            'event'         => $event,
            'from_status'   => $from,
            'to_status'     => $to,
            'condition'     => $meta['condition'] ?? null,
            'assignment_id' => $meta['assignment_id'] ?? null,
            'student_id'    => $meta['student_id'] ?? null,
            'cost'          => $meta['cost'] ?? null,
            'photo'         => $meta['photo'] ?? null,
            'notes'         => isset($meta['notes']) ? mb_substr((string) $meta['notes'], 0, 500) : null,
            'actor_id'      => $meta['actor_id'] ?? null,
        ]);

        return true;
    }
}
