<?php

namespace App\Services;

use App\Libraries\Notifier;
use App\Models\ProductAssignmentModel;
use App\Models\ProductModel;
use App\Models\ProductRentalAgreementModel;
use App\Models\ProductReservationModel;
use App\Models\ProductUnitModel;

/**
 * Product rental lifecycle — Domain A (V1.2-003).
 *
 * This is NOT a second rental engine. Issuance still goes through
 * ProductIssueService::issue(), which already creates the assignment, computes
 * the deposit and notifies the student. This class adds only the stages that
 * were missing around it: reservation, approval, agreement, return, inspection,
 * late fees and deposit settlement.
 *
 * Domain B (nato_rental_agreements / RentalBilling / RentalSchedules — studio
 * leasing to affiliates) is untouched and unrelated.
 *
 * Inventory remains quantity-based; per-unit identity is Inventory v2.
 */
class ProductRentalService
{
    private ProductModel $products;
    private ProductAssignmentModel $assignments;
    private ProductReservationModel $reservations;
    private ProductRentalAgreementModel $agreements;

    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->products     = new ProductModel();
        $this->assignments  = new ProductAssignmentModel();
        $this->reservations = new ProductReservationModel();
        $this->agreements   = new ProductRentalAgreementModel();
    }

    // ── Late-fee configuration ───────────────────────────────────────────

    /**
     * Late-fee policy for a tenant.
     *
     * Stored in the nato_tenant_features JSON bag rather than a new table,
     * following the precedent already set by SetupProgressService and the
     * `_usage_bucket_*` keys. Defaults are deliberately conservative: a zero
     * rate means an unconfigured school never surprises a family with a charge.
     *
     * @return array{rate:float, period:string, grace_days:int, max:float}
     */
    public function lateFeePolicy(int $tenantId): array
    {
        $defaults = ['rate' => 0.0, 'period' => 'day', 'grace_days' => 0, 'max' => 0.0];

        try {
            $row = db_connect()->table('nato_tenant_features')
                ->select('features')->where('tenant_id', $tenantId)->get()->getRowArray();

            $bag = $row ? json_decode((string) $row['features'], true) : null;
            $cfg = is_array($bag) ? ($bag['_rental_late_fee'] ?? null) : null;

            if (is_array($cfg)) {
                return [
                    'rate'       => (float) ($cfg['rate'] ?? 0),
                    'period'     => in_array($cfg['period'] ?? 'day', ['day', 'week'], true) ? $cfg['period'] : 'day',
                    'grace_days' => max(0, (int) ($cfg['grace_days'] ?? 0)),
                    'max'        => (float) ($cfg['max'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            log_message('error', 'lateFeePolicy read failed: ' . $e->getMessage());
        }

        return $defaults;
    }

    /** Persist the policy back into the tenant feature bag. */
    public function saveLateFeePolicy(int $tenantId, array $cfg): bool
    {
        try {
            $db  = db_connect();
            $row = $db->table('nato_tenant_features')->select('features')->where('tenant_id', $tenantId)->get()->getRowArray();
            $bag = $row ? (json_decode((string) $row['features'], true) ?: []) : [];

            $bag['_rental_late_fee'] = [
                'rate'       => max(0, (float) ($cfg['rate'] ?? 0)),
                'period'     => in_array($cfg['period'] ?? 'day', ['day', 'week'], true) ? $cfg['period'] : 'day',
                'grace_days' => max(0, (int) ($cfg['grace_days'] ?? 0)),
                'max'        => max(0, (float) ($cfg['max'] ?? 0)),
            ];

            $json = json_encode($bag);
            if ($row) {
                $db->table('nato_tenant_features')->where('tenant_id', $tenantId)->update(['features' => $json]);
            } else {
                $db->table('nato_tenant_features')->insert(['tenant_id' => $tenantId, 'features' => $json]);
            }

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'saveLateFeePolicy failed: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Late fee for an assignment as at a given date.
     *
     * Grace days are subtracted before charging, a week is billed per started
     * week (not pro-rata), and `max` caps the total when non-zero. Returns 0
     * whenever the policy is unconfigured, the item is not late, or the item
     * was never a rental.
     */
    public function lateFee(array $assignment, ?string $asOf = null): float
    {
        if (($assignment['kind'] ?? '') !== 'rental') {
            return 0.0;
        }

        $due = $assignment['expected_return_date'] ?? null;
        if (! $due) {
            return 0.0;
        }

        $policy = $this->lateFeePolicy((int) $assignment['tenant_id']);
        if ($policy['rate'] <= 0) {
            return 0.0;
        }

        // Measure to the actual return date when returned, else to today.
        $end     = $assignment['returned_date'] ?: ($asOf ?: date('Y-m-d'));
        $daysLate = (int) floor((strtotime($end) - strtotime($due)) / 86400);
        $daysLate -= $policy['grace_days'];

        if ($daysLate <= 0) {
            return 0.0;
        }

        $units = $policy['period'] === 'week' ? (int) ceil($daysLate / 7) : $daysLate;
        $fee   = $units * $policy['rate'] * max(1, (int) ($assignment['quantity'] ?? 1));

        if ($policy['max'] > 0) {
            $fee = min($fee, $policy['max']);
        }

        return round($fee, 2);
    }

    // ── Availability ─────────────────────────────────────────────────────

    /**
     * How many units of a product can still be reserved or issued.
     *
     * stock − (currently out on rental) − (held by live reservations)
     *
     * Computed rather than stored: a stored counter would drift whenever a
     * reservation expired or a return was recorded out of band.
     */
    public function availability(int $productId, ?int $exceptReservation = null): int
    {
        $product = $this->products->find($productId);
        if ($product === null) {
            return 0;
        }

        $held = $this->reservations->heldQuantity($productId, $exceptReservation);

        // Inventory v2: for a unit-tracked product, the live unit count is
        // already net of anything issued (issued units leave the in-stock
        // statuses). Subtracting assignment quantities as well would count
        // every issued item twice and understate availability.
        if ((int) ($product['track_units'] ?? 0) === 1) {
            $free = (new ProductUnitModel())->countAvailable($productId);

            return max(0, $free - $held);
        }

        $stock = (int) ($product['quantity'] ?? 0);

        // V7.0.000 — the same "out on rent" expression ProductModel::getForTenant()
        // and the student store use: quantity net of what has come back, for
        // every status in which the item is physically away. 'return_requested'
        // was missing here (and 'issued' is not a real status), so an item the
        // renter had merely ASKED to return counted as available and could be
        // reserved or issued twice.
        $out = (int) ($this->db->query(
            "SELECT COALESCE(SUM(a.quantity - a.returned_qty), 0) AS q FROM nato_product_assignments a
              WHERE a.product_id = ? AND " . ProductAssignmentModel::onLoanSql('a'),
            [$productId]
        )->getRow()->q ?? 0);

        return max(0, $stock - $out - $held);
    }

    // ── Reservation lifecycle ────────────────────────────────────────────

    /**
     * Create a reservation.
     * @return array{ok:bool, message:string, id?:int}
     */
    public function reserve(int $tenantId, int $productId, int $studentId, array $opts = []): array
    {
        $product = $this->products->find($productId);
        if ($product === null || (int) $product['tenant_id'] !== $tenantId) {
            return ['ok' => false, 'message' => 'That product is not available.'];
        }
        if (! in_array($product['kind'] ?? '', ['rental', 'both'], true)) {
            return ['ok' => false, 'message' => 'That product is not offered for rental.'];
        }
        // The student must belong to THIS tenant: a posted student_id from another school would otherwise create a
        // reservation (and, once issued, an assignment) that names that school's student in this school's queue.
        $student = \Config\Database::connect()->table('nato_students')->select('id')
            ->where('id', $studentId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if ($student === null) {
            return ['ok' => false, 'message' => 'That student is not available.'];
        }

        $qty = max(1, (int) ($opts['quantity'] ?? 1));
        if ($this->availability($productId) < $qty) {
            return ['ok' => false, 'message' => 'Not enough stock available for those dates.'];
        }

        $ok = $this->reservations->insert([
            'tenant_id'      => $tenantId,
            'product_id'     => $productId,
            'student_id'     => $studentId,
            'quantity'       => $qty,
            'requested_from' => $opts['from'] ?? date('Y-m-d'),
            'requested_to'   => $opts['to']   ?? date('Y-m-d', strtotime('+30 days')),
            'status'         => ProductReservationModel::S_PENDING,
            'notes'          => $opts['notes'] ?? null,
        ]);

        if (! $ok) {
            return ['ok' => false, 'message' => 'Could not create the reservation.'];
        }

        return ['ok' => true, 'message' => 'Reservation submitted for approval.', 'id' => (int) $this->reservations->getInsertID()];
    }

    /**
     * Approve a reservation, holding stock until $holdHours from now.
     * Re-checks availability: stock may have gone while the request sat pending.
     */
    public function approve(int $id, ?int $userId = null, int $holdHours = 72, string $note = ''): array
    {
        $r = $this->reservations->find($id);
        if ($r === null) {
            return ['ok' => false, 'message' => 'Reservation not found.'];
        }
        if ($r['status'] !== ProductReservationModel::S_PENDING) {
            return ['ok' => false, 'message' => 'Only pending reservations can be approved.'];
        }
        if ($this->availability((int) $r['product_id'], $id) < (int) $r['quantity']) {
            return ['ok' => false, 'message' => 'Stock is no longer available — reject or adjust this reservation.'];
        }

        $this->reservations->update($id, [
            'status'        => ProductReservationModel::S_APPROVED,
            'decided_by'    => $userId,
            'decided_at'    => date('Y-m-d H:i:s'),
            'decision_note' => $note ?: null,
            'expires_at'    => date('Y-m-d H:i:s', strtotime('+' . $holdHours . ' hours')),
        ]);

        $this->notify($r, 'Reservation approved',
            'Your rental reservation has been approved. Please collect the item within '
            . $holdHours . ' hours.');

        return ['ok' => true, 'message' => 'Reservation approved.'];
    }

    public function reject(int $id, ?int $userId = null, string $reason = ''): array
    {
        $r = $this->reservations->find($id);
        if ($r === null || $r['status'] !== ProductReservationModel::S_PENDING) {
            return ['ok' => false, 'message' => 'Only pending reservations can be rejected.'];
        }

        $this->reservations->update($id, [
            'status'        => ProductReservationModel::S_REJECTED,
            'decided_by'    => $userId,
            'decided_at'    => date('Y-m-d H:i:s'),
            'decision_note' => $reason ?: null,
        ]);

        $this->notify($r, 'Reservation declined',
            'Your rental reservation was not approved.' . ($reason ? ' Reason: ' . $reason : ''));

        return ['ok' => true, 'message' => 'Reservation rejected.'];
    }

    public function cancel(int $id, string $reason = ''): array
    {
        $r = $this->reservations->find($id);
        if ($r === null) {
            return ['ok' => false, 'message' => 'Reservation not found.'];
        }
        if (in_array($r['status'], [ProductReservationModel::S_FULFILLED, ProductReservationModel::S_CANCELLED], true)) {
            return ['ok' => false, 'message' => 'That reservation can no longer be cancelled.'];
        }

        $this->reservations->update($id, [
            'status'        => ProductReservationModel::S_CANCELLED,
            'decision_note' => $reason ?: null,
        ]);

        return ['ok' => true, 'message' => 'Reservation cancelled — the stock is available again.'];
    }

    /** Expire approved reservations whose hold has lapsed. Safe to run repeatedly. */
    public function expireLapsed(): int
    {
        $n = 0;
        foreach ($this->reservations->lapsed(date('Y-m-d H:i:s')) as $r) {
            $this->reservations->update((int) $r['id'], ['status' => ProductReservationModel::S_EXPIRED]);
            $n++;
        }

        return $n;
    }

    /**
     * Turn an approved reservation into a real issuance.
     * Issuance itself is delegated to ProductIssueService — this method only
     * links the two records together.
     */
    public function fulfil(int $reservationId, ?int $userId = null): array
    {
        $r = $this->reservations->find($reservationId);
        if ($r === null || $r['status'] !== ProductReservationModel::S_APPROVED) {
            return ['ok' => false, 'message' => 'Only approved reservations can be issued.'];
        }

        $product = $this->products->find((int) $r['product_id']);
        if ($product === null) {
            return ['ok' => false, 'message' => 'That product no longer exists.'];
        }

        $issued = (new ProductIssueService())->issue(
            (int) $r['tenant_id'], $product, (int) $r['student_id'], 'rental',
            [
                'quantity'             => (int) $r['quantity'],
                'expected_return_date' => $r['requested_to'] ?: null,
                'created_by'           => $userId,
                'notes'                => 'Issued from reservation #' . $reservationId,
            ]
        );

        $assignmentId = (int) ($issued['assignment_id'] ?? 0);
        if ($assignmentId <= 0) {
            return ['ok' => false, 'message' => 'Issuance failed.'];
        }

        $this->assignments->update($assignmentId, ['reservation_id' => $reservationId]);
        $this->reservations->update($reservationId, [
            'status'        => ProductReservationModel::S_FULFILLED,
            'assignment_id' => $assignmentId,
        ]);

        // Inventory v2: allocate physical units when the product is tracked.
        // A no-op for quantity-only products, so nothing existing changes.
        $units = (new ProductUnitService())->allocate($assignmentId, $userId);

        $this->createAgreement($assignmentId, $userId);

        return [
            'ok' => true,
            'message' => 'Item issued.' . (! empty($units['units']) ? ' Units: ' . implode(', ', $units['units']) : ''),
            'assignment_id' => $assignmentId,
            'units' => $units['units'] ?? [],
        ];
    }

    // ── Agreement ────────────────────────────────────────────────────────

    /** Create the loan agreement for an issued rental. Idempotent per assignment. */
    public function createAgreement(int $assignmentId, ?int $userId = null): ?array
    {
        if (($existing = $this->agreements->forAssignment($assignmentId)) !== null) {
            return $existing;
        }

        $a = $this->assignments->find($assignmentId);
        if ($a === null || ($a['kind'] ?? '') !== 'rental') {
            return null;
        }

        $product = $this->products->find((int) $a['product_id']);
        $policy  = $this->lateFeePolicy((int) $a['tenant_id']);

        $terms = sprintf(
            "The student agrees to return '%s' (qty %d) by %s in good condition.\n"
            . "A refundable security deposit of $%s is held.\n"
            . "Late returns are charged at $%s per %s%s%s.\n"
            . "Damage or loss is deducted from the deposit; any shortfall is invoiced.",
            $product['name'] ?? 'item',
            (int) $a['quantity'],
            date('d M Y', strtotime((string) $a['expected_return_date'])),
            number_format((float) $a['deposit'], 2),
            number_format($policy['rate'], 2),
            $policy['period'],
            $policy['grace_days'] > 0 ? ' after a ' . $policy['grace_days'] . '-day grace period' : '',
            $policy['max'] > 0 ? ', capped at $' . number_format($policy['max'], 2) : ''
        );

        $this->agreements->insert([
            'tenant_id'            => (int) $a['tenant_id'],
            'assignment_id'        => $assignmentId,
            'student_id'           => (int) $a['student_id'],
            'agreement_no'         => $this->agreements->nextNumber((int) $a['tenant_id']),
            'terms'                => $terms,
            'deposit'              => (float) $a['deposit'],
            'expected_return_date' => $a['expected_return_date'],
            'status'               => ProductRentalAgreementModel::S_ISSUED,
            'created_by'           => $userId,
        ]);

        return $this->agreements->forAssignment($assignmentId);
    }

    /** Record a typed-name signature. Not a legal e-signature. */
    public function signAgreement(int $agreementId, string $name): array
    {
        $name = trim($name);
        if ($name === '') {
            return ['ok' => false, 'message' => 'Enter the name of the person signing.'];
        }

        $this->agreements->update($agreementId, [
            'signature_name' => mb_substr($name, 0, 150),
            'signed_at'      => date('Y-m-d H:i:s'),
            'status'         => ProductRentalAgreementModel::S_SIGNED,
        ]);

        return ['ok' => true, 'message' => 'Agreement signed.'];
    }

    // ── Return, inspection and settlement ────────────────────────────────

    /**
     * Record a return with its inspection outcome, then settle the deposit.
     *
     * Charges are computed here rather than by the caller so the arithmetic
     * lives in one place: late fee from policy, damage as a share of the
     * deposit, loss at the item's full price.
     *
     * @param string $condition good|minor_damage|major_damage|lost
     */
    public function returnItem(int $assignmentId, string $condition, array $opts = []): array
    {
        $a = $this->assignments->find($assignmentId);
        if ($a === null) {
            return ['ok' => false, 'message' => 'Assignment not found.'];
        }
        if (($a['kind'] ?? '') !== 'rental') {
            return ['ok' => false, 'message' => 'Only rentals are returned.'];
        }
        if (! empty($a['returned_date'])) {
            return ['ok' => false, 'message' => 'This item has already been returned.'];
        }
        if (! in_array($condition, ['good', 'minor_damage', 'major_damage', 'lost'], true)) {
            return ['ok' => false, 'message' => 'Unknown inspection result.'];
        }

        $returnedOn = $opts['returned_date'] ?? date('Y-m-d');
        $qty        = max(1, (int) $a['quantity']);
        $deposit    = (float) $a['deposit'];
        $product    = $this->products->find((int) $a['product_id']);
        $unitPrice  = (float) ($product['price'] ?? 0);

        // Late fee is charged even on a lost item — the school was still
        // deprived of the stock for that period.
        $late = $this->lateFee($a + ['returned_date' => $returnedOn]);

        // Damage as a proportion of the deposit; loss at replacement cost.
        $damage = 0.0;
        $loss   = 0.0;
        if ($condition === 'minor_damage') {
            $damage = round($deposit * 0.25, 2);
        } elseif ($condition === 'major_damage') {
            $damage = round($deposit * 0.75, 2);
        } elseif ($condition === 'lost') {
            $loss = round(($unitPrice > 0 ? $unitPrice : $deposit) * $qty, 2);
        }

        $charges = round($late + $damage + $loss, 2);
        $refund  = round(max(0, $deposit - $charges), 2);

        $status = $condition === 'lost' ? 'lost'
            : (in_array($condition, ['minor_damage', 'major_damage'], true) ? 'damaged' : 'returned');

        $this->assignments->update($assignmentId, [
            'returned_date'       => $returnedOn,
            'returned_qty'        => $condition === 'lost' ? 0 : $qty,
            'damaged_qty'         => in_array($condition, ['minor_damage', 'major_damage'], true) ? $qty : 0,
            'lost_qty'            => $condition === 'lost' ? $qty : 0,
            'return_condition'    => $condition,
            'return_remarks'      => $opts['remarks'] ?? null,
            'return_photo'        => $opts['photo'] ?? null,
            'inspected_by'        => $opts['inspected_by'] ?? null,
            'inspected_at'        => date('Y-m-d H:i:s'),
            'late_fee'            => $late,
            'damage_fee'          => $damage,
            'loss_fee'            => $loss,
            'deposit_refunded'    => $refund,
            'deposit_refunded_at' => date('Y-m-d H:i:s'),
            'settled_at'          => date('Y-m-d H:i:s'),
            'status'              => $status,
        ]);

        // Inventory v2: release the physical units and apply the inspection
        // outcome to each. No-op for quantity-only products.
        (new ProductUnitService())->release($assignmentId, $condition, [
            'photo'    => $opts['photo'] ?? null,
            'remarks'  => $opts['remarks'] ?? null,
            'actor_id' => $opts['inspected_by'] ?? null,
        ]);

        // Close the agreement alongside the loan it documents.
        if (($ag = $this->agreements->forAssignment($assignmentId)) !== null) {
            $this->agreements->update((int) $ag['id'], ['status' => ProductRentalAgreementModel::S_CLOSED]);
        }

        $this->notify($a, 'Rental returned',
            sprintf('Return recorded as %s. Charges: $%s. Deposit refunded: $%s.',
                str_replace('_', ' ', $condition), number_format($charges, 2), number_format($refund, 2)));

        return [
            'ok' => true, 'message' => 'Return recorded and deposit settled.',
            'late_fee' => $late, 'damage_fee' => $damage, 'loss_fee' => $loss,
            'charges' => $charges, 'refund' => $refund,
            // Any shortfall beyond the deposit must be invoiced separately.
            'shortfall' => round(max(0, $charges - $deposit), 2),
        ];
    }

    // ── Dashboard ────────────────────────────────────────────────────────

    /**
     * Counts and money for the rental dashboard.
     * issued  = ON LOAN (ProductAssignmentModel::onLoanSql — every item physically out)
     * overdue = ProductAssignmentModel::overdueCount() — the one definition (student rentals)
     * revenue = rental fees COLLECTED (completed payments on product invoices)
     */
    public function dashboard(int $tenantId): array
    {
        $issued = (int) $this->db->table('nato_product_assignments a')
            ->where('a.tenant_id', $tenantId)
            ->where(ProductAssignmentModel::onLoanSql('a'), null, false)
            ->countAllResults();

        $overdue = $this->assignments->overdueCount($tenantId);

        $sum = function (string $col, ?array $statuses = null) use ($tenantId) {
            $b = $this->assignments->selectSum($col, 'v')
                ->where('tenant_id', $tenantId)->where('kind', 'rental');
            if ($statuses !== null) {
                $b->whereIn('status', $statuses);
            }

            return (float) ($b->first()['v'] ?? 0);
        };

        $count = function (?array $statuses) use ($tenantId) {
            $b = $this->assignments->where('tenant_id', $tenantId)->where('kind', 'rental');
            if ($statuses !== null) {
                $b->whereIn('status', $statuses);
            }

            return $b->countAllResults();
        };

        return [
            'issued'         => $issued,
            'overdue'        => $overdue,
            'returned'       => $count(['returned']),
            'damaged'        => $count(['damaged']),
            'lost'           => $count(['lost']),
            'reserved'       => $this->reservations
                                    ->where('tenant_id', $tenantId)
                                    ->whereIn('status', ProductReservationModel::HOLDING)
                                    ->countAllResults(),
            'revenue'        => $this->assignments->productInvoiceTotals($tenantId)['collected_rental'],
            'late_fees'      => $sum('late_fee'),
            'damage_charges' => round($sum('damage_fee') + $sum('loss_fee'), 2),
            // Deposits still held = taken on open rentals, not yet refunded.
            'deposits_held'  => $sum('deposit', ProductAssignmentModel::OUT_STATUSES),
            'deposits_back'  => $sum('deposit_refunded'),
        ];
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /** Notify the student; never let a notification failure break the flow. */
    private function notify(array $row, string $title, string $body): void
    {
        // V7.0.000 — affiliate-held rentals have no student; their notices are
        // sent by AffiliateRentalService, so there is nothing to do here.
        if (empty($row['student_id'])) {
            return;
        }
        try {
            (new Notifier())->notifyStudent(
                (int) $row['tenant_id'], (int) $row['student_id'],
                ['type' => 'product', 'icon' => 'ri-hand-coin-line',
                 'title' => $title, 'body' => $body, 'link' => 'student/store']
            );
        } catch (\Throwable $e) {
            log_message('error', 'ProductRentalService notify failed: ' . $e->getMessage());
        }
    }
}
