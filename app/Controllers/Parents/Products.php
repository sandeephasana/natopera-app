<?php

namespace App\Controllers\Parents;

use App\Models\ProductAssignmentModel;

/**
 * Parent Products (V1.6.001). A family-wide, read-only view of every product
 * (costume / rental / purchase) assigned to this parent's children. Pure reuse
 * of ProductAssignmentModel::forStudent() — the same source Student 360 uses —
 * aggregated across the parent's children. No new business logic.
 */
class Products extends BaseParent
{
    public function index(): string
    {
        $children = $this->pm->children($this->pEmail, $this->pTenant);
        $assign   = new ProductAssignmentModel();

        $items       = [];
        $outstanding = 0.0;
        $rentals     = 0;
        $overdue     = 0;

        foreach ($children as $c) {
            foreach ($assign->forStudent((int) $c['id']) as $row) {
                $row['child_id']   = (int) $c['id'];
                $row['child_name'] = $c['name'] ?? trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')) ?: 'Child';
                $items[] = $row;

                if (($row['kind'] ?? '') === 'rental') {
                    $rentals++;
                }
            }
        }

        // Step 5 metrics: money + overdue come from the ProductAssignmentModel owners, not a per-item
        // sum — each product invoice once (an invoice with several lines was counted per line),
        // cancelled/refunded invoices excluded, balance = due_amount > 0; overdue = overdueSql.
        $childIds    = array_map(static fn ($c) => (int) $c['id'], $children);
        $outstanding = $assign->productInvoiceTotals((int) $this->pTenant, $childIds)['outstanding'];
        $overdue     = $assign->overdueCount((int) $this->pTenant, $childIds);

        return view('parent/products', [
            'title'       => 'School Resources',
            'items'       => $items,
            'children'    => $children,
            'outstanding' => $outstanding,
            'rentals'     => $rentals,
            'overdue'     => $overdue,
        ]);
    }
}
