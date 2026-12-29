<?php

namespace App\Services;

use App\Libraries\Notifier;
use App\Models\AuditModel;
use App\Models\ProductAssignmentModel;
use App\Models\ProductModel;
use App\Models\ProductReservationModel;
use App\Models\RentalAgreementModel;
use App\Models\RentalBillingModel;

/**
 * AffiliateRentalService — V7.0.000 Rental Affiliate Phase 1.
 *
 * The complete lifecycle of a rental AFFILIATE renting one of the school's
 * rental resources:
 *
 *   pending → approved(payment_pending | partially_paid | paid) → active
 *           → return_requested → completed          (or rejected / cancelled)
 *
 * NOTHING here is a second architecture. Each stage is one of the records the
 * application already uses for rentals, linked together:
 *
 *   request    nato_product_reservations   (affiliate_id set, student_id NULL)
 *   invoice    nato_rental_payments        (kind='resource') — the rental
 *              affiliate's EXISTING billing: partial payments, references,
 *              proofs, affiliate submission + school approval, amount_paid
 *   payments   nato_rental_payment_submissions (status='approved' rows)
 *   issued     nato_product_assignments    (affiliate_id set, status active …)
 *   inventory  ProductRentalService::availability() — the one calculation
 *   return     ProductRentalService::returnItem()   — the one inspection path
 *
 * Every stored status keeps its existing vocabulary; the ONE logical state a
 * screen shows is DERIVED from the three records by stateOf(), and every
 * transition validates that derived state server-side (TRANSITIONS) before
 * touching anything.
 *
 * SECURITY: every method takes the caller's scope (the school tenant, or the
 * rental affiliate tenant) and re-reads the reservation WITH that scope. Ids
 * posted by a browser are only ever looked up inside that scope, never
 * trusted; an affiliate's school is read from the affiliate's own tenant row.
 */
class AffiliateRentalService
{
    /** Logical states (derived). */
    public const STATES = [
        'pending', 'rejected', 'cancelled', 'expired',
        'payment_pending', 'partially_paid', 'paid',
        'active', 'overdue', 'return_requested', 'completed',
    ];

    public const LABELS = [
        'pending'          => 'Pending Review',
        'rejected'         => 'Rejected',
        'cancelled'        => 'Cancelled',
        'expired'          => 'Expired',
        'payment_pending'  => 'Payment Pending',
        'partially_paid'   => 'Partially Paid',
        'paid'             => 'Paid — Ready to Issue',
        'active'           => 'Active',
        'overdue'          => 'Active — Overdue',
        'return_requested' => 'Return Requested',
        'completed'        => 'Completed',
    ];

    /** Which derived states each transition may start from. Enforced server-side. */
    public const TRANSITIONS = [
        'approve'        => ['pending'],
        'reject'         => ['pending'],
        'cancel'         => ['pending', 'payment_pending', 'paid'],   // 'paid' only while nothing was actually paid (free resource) — see cancel()
        'record_payment' => ['payment_pending', 'partially_paid'],
        'issue'          => ['paid'],
        'request_return' => ['active', 'overdue'],
        'accept_return'  => ['return_requested'],
    ];

    /** States in which the resource is physically with the affiliate (unavailable). */
    public const OUT_STATES = ['active', 'overdue', 'return_requested'];

    private \CodeIgniter\Database\BaseConnection $db;
    private ProductRentalService $rentals;
    private ProductReservationModel $reservations;
    private ProductAssignmentModel $assignments;
    private RentalBillingModel $billing;
    private ProductModel $products;

    public function __construct()
    {
        $this->db           = \Config\Database::connect();
        $this->rentals      = new ProductRentalService();
        $this->reservations = new ProductReservationModel();
        $this->assignments  = new ProductAssignmentModel();
        $this->billing      = new RentalBillingModel();
        $this->products     = new ProductModel();
    }

    // ── Ownership ────────────────────────────────────────────────────────────

    /** The school a RENTAL affiliate belongs to — from its own tenant row, never the request. */
    public function schoolOf(int $affiliateId): ?int
    {
        if ($affiliateId < 1) {
            return null;
        }
        $row = $this->db->table('nato_tenants')->select('parent_tenant_id')
            ->where('id', $affiliateId)->where('type', 'affiliate')->where('is_rental', 1)
            ->get()->getRowArray();
        $school = (int) ($row['parent_tenant_id'] ?? 0);
        return $school > 0 ? $school : null;
    }

    /** One rental affiliate — only if it belongs to $schoolId. */
    public function affiliateRow(int $schoolId, int $affiliateId): ?array
    {
        if ($schoolId < 1 || $affiliateId < 1) {
            return null;
        }
        return $this->db->table('nato_tenants')->select('id, name, status, email, parent_tenant_id')
            ->where('id', $affiliateId)->where('type', 'affiliate')->where('is_rental', 1)
            ->where('parent_tenant_id', $schoolId)
            ->get()->getRowArray() ?: null;
    }

    /** The EXISTING studio agreement mechanism decides whether an affiliate may rent at all. */
    public function activeAgreement(int $affiliateId, int $schoolId): ?array
    {
        $ag = (new RentalAgreementModel())->activeFor($affiliateId, $schoolId);
        return ($ag && BusinessRules::isAgreementActive($ag)) ? $ag : null;
    }

    // ── Reads ────────────────────────────────────────────────────────────────

    /** Base select: reservation + product + affiliate + invoice + assignment, affiliate-owned rows only. */
    private function base(): \CodeIgniter\Database\BaseBuilder
    {
        return $this->db->table('nato_product_reservations r')
            ->select("r.*,
                      p.name AS product_name, p.category AS product_category, p.image AS product_image,
                      p.rental_fee AS unit_fee, p.security_deposit AS unit_deposit, p.quantity AS stock, p.track_units,
                      t.name AS affiliate_name, t.status AS affiliate_status,
                      i.id AS invoice_id, i.invoice_number, i.amount AS invoice_amount, i.amount_paid AS invoice_paid,
                      i.status AS invoice_status, i.due_date AS invoice_due, i.paid_at AS invoice_paid_at,
                      a.id AS assign_id, a.status AS assign_status, a.issue_date, a.expected_return_date,
                      a.returned_date, a.return_condition, a.returned_qty, a.deposit AS assign_deposit,
                      a.late_fee, a.damage_fee, a.loss_fee, a.deposit_refunded, a.return_remarks,
                      CONCAT(du.first_name, ' ', du.last_name) AS decided_by_name")
            ->join('nato_products p', 'p.id = r.product_id', 'left')
            ->join('nato_tenants t', 't.id = r.affiliate_id', 'left')
            ->join('nato_rental_payments i', 'i.id = r.rental_invoice_id', 'left')
            ->join('nato_product_assignments a', 'a.id = r.assignment_id', 'left')
            ->join('nato_users du', 'du.id = r.decided_by', 'left')
            ->where('r.affiliate_id IS NOT NULL', null, false);
    }

    /** Decorate a joined row with its derived state, money and allowed actions. */
    private function decorate(array $r): array
    {
        $r['state']     = self::stateOf($r);
        $r['label']     = self::LABELS[$r['state']] ?? $r['state'];
        $r['fee_total'] = (float) ($r['rental_fee'] ?? 0);
        $r['paid']      = $r['invoice_id'] ? (float) $r['invoice_paid'] : 0.0;
        $r['balance']   = max(0.0, round($r['fee_total'] - $r['paid'], 2));
        $r['deposit_total'] = (float) ($r['unit_deposit'] ?? 0) * (int) $r['quantity'];
        $r['admin_actions']     = self::adminActions($r['state']);
        $r['affiliate_actions'] = self::affiliateActions($r['state'], $r['balance'], $r['paid']);
        return $r;
    }

    /**
     * One affiliate rental, scoped. Pass the SCHOOL id (admin side) and/or the
     * AFFILIATE id (portal side); a row outside that scope is simply not found.
     */
    public function get(int $reservationId, ?int $schoolId = null, ?int $affiliateId = null): ?array
    {
        if ($reservationId < 1 || ($schoolId === null && $affiliateId === null)) {
            return null;
        }
        $b = $this->base()->where('r.id', $reservationId);
        if ($schoolId !== null)    $b->where('r.tenant_id', $schoolId);
        if ($affiliateId !== null) $b->where('r.affiliate_id', $affiliateId);
        $row = $b->get()->getRowArray();
        return $row ? $this->decorate($row) : null;
    }

    /** Every affiliate rental of a school (optionally one affiliate / one state), newest first. */
    public function listForSchool(int $schoolId, array $filters = []): array
    {
        if ($schoolId < 1) {
            return [];
        }
        $b = $this->base()->where('r.tenant_id', $schoolId);
        if (!empty($filters['affiliate_id'])) $b->where('r.affiliate_id', (int) $filters['affiliate_id']);
        $rows = array_map([$this, 'decorate'], $b->orderBy('r.created_at', 'DESC')->get()->getResultArray());
        if (!empty($filters['state'])) {
            $rows = array_values(array_filter($rows, fn($r) => $r['state'] === $filters['state']));
        }
        return $rows;
    }

    /** Every rental of ONE affiliate — its own rows only. */
    public function listForAffiliate(int $affiliateId): array
    {
        if ($affiliateId < 1) {
            return [];
        }
        return array_map([$this, 'decorate'],
            $this->base()->where('r.affiliate_id', $affiliateId)->orderBy('r.created_at', 'DESC')->get()->getResultArray());
    }

    /** Payment history for a rental's invoice (approved AND pending/rejected submissions). */
    public function payments(?int $invoiceId): array
    {
        return $invoiceId ? $this->billing->getSubmissions($invoiceId) : [];
    }

    /** Rental resources of the school an affiliate may request, with live availability. */
    public function availableProducts(int $schoolId): array
    {
        $rows = $this->db->table('nato_products')
            ->where('tenant_id', $schoolId)->whereIn('kind', ['rental', 'both'])
            ->where('status', 1)->where('archived_at IS NULL', null, false)
            ->orderBy('name')->get()->getResultArray();
        foreach ($rows as &$p) {
            $p['available'] = $this->rentals->availability((int) $p['id']);
        }
        unset($p);
        return $rows;
    }

    // ── Derived state ────────────────────────────────────────────────────────

    /** The ONE logical state of a rental, from its three records. */
    public static function stateOf(array $r): string
    {
        if (!empty($r['assign_id'])) {
            $as = (string) ($r['assign_status'] ?? '');
            if (!empty($r['returned_date']) || in_array($as, ['returned', 'damaged', 'lost'], true)) {
                return 'completed';
            }
            if ($as === 'return_requested') {
                return 'return_requested';
            }
            if (!empty($r['expected_return_date']) && $r['expected_return_date'] < date('Y-m-d')) {
                return 'overdue';
            }
            return 'active';
        }
        switch ((string) ($r['status'] ?? '')) {
            case 'pending':   return 'pending';
            case 'rejected':  return 'rejected';
            case 'cancelled': return 'cancelled';
            case 'expired':   return 'expired';
            case 'approved':
            case 'fulfilled':
                if ((float) ($r['rental_fee'] ?? 0) <= 0.005) {
                    return 'paid';                      // nothing owed
                }
                switch ((string) ($r['invoice_status'] ?? '')) {
                    case 'paid':           return 'paid';
                    case 'partially_paid': return 'partially_paid';
                    case 'cancelled':      return 'cancelled';
                    default:               return 'payment_pending';   // pending / overdue / disputed
                }
        }
        return 'pending';
    }

    /** Actions the SCHOOL may take in a state — nothing else is rendered or accepted. */
    public static function adminActions(string $state): array
    {
        return match ($state) {
            'pending'          => ['approve', 'reject'],
            'payment_pending', 'partially_paid' => ['record_payment'],
            'paid'             => ['issue'],
            'active', 'overdue' => ['request_return'],
            'return_requested' => ['accept_return'],
            default            => [],
        };
    }

    /** Actions the AFFILIATE may take in a state. */
    public static function affiliateActions(string $state, float $balance = 0.0, float $paid = 0.0): array
    {
        return match ($state) {
            'pending'          => ['cancel'],
            'payment_pending'  => $balance > 0 ? ['pay', 'cancel'] : [],
            'partially_paid'   => ['pay'],
            'paid'             => $paid <= 0.005 ? ['cancel'] : [],   // approved free resource, not yet issued
            'active', 'overdue' => ['request_return'],
            default            => [],
        };
    }

    private function allowed(string $action, string $state): bool
    {
        return in_array($state, self::TRANSITIONS[$action] ?? [], true);
    }

    // ── Transitions ──────────────────────────────────────────────────────────

    /**
     * Affiliate requests a resource. Everything is validated against the
     * affiliate's OWN school: the product must be that school's active rental
     * resource, dates must be sane, stock must be available, and the affiliate
     * must hold an active studio agreement with the school.
     *
     * @return array{ok:bool, msg:string, id?:int}
     */
    public function request(int $affiliateId, int $productId, int $qty, ?string $from, ?string $to, ?string $notes = null): array
    {
        $schoolId = $this->schoolOf($affiliateId);
        if (!$schoolId) {
            return ['ok' => false, 'msg' => 'Your account is not a rental affiliate of a school.'];
        }
        $aff = $this->affiliateRow($schoolId, $affiliateId);
        if (!$aff || $aff['status'] !== 'active') {
            return ['ok' => false, 'msg' => 'Your affiliate account is not active.'];
        }
        if (!$this->activeAgreement($affiliateId, $schoolId)) {
            return ['ok' => false, 'msg' => 'An active rental agreement with the school is required before requesting resources. Please contact the school.'];
        }
        $p = $this->db->table('nato_products')->where('id', $productId)->where('tenant_id', $schoolId)->get()->getRowArray();
        if (!$p || !in_array($p['kind'], ['rental', 'both'], true) || (int) $p['status'] !== 1 || !empty($p['archived_at'])) {
            return ['ok' => false, 'msg' => 'That resource is not available for rental.'];
        }
        $qty = max(0, $qty);
        if ($qty < 1) {
            return ['ok' => false, 'msg' => 'Quantity must be at least 1.'];
        }
        $from = $from ? date('Y-m-d', strtotime($from)) : date('Y-m-d');
        $to   = $to   ? date('Y-m-d', strtotime($to))   : date('Y-m-d', strtotime($from . ' +30 days'));
        if ($from < date('Y-m-d')) {
            return ['ok' => false, 'msg' => 'The rental start date cannot be in the past.'];
        }
        if ($to < $from) {
            return ['ok' => false, 'msg' => 'The rental end date must be on or after the start date.'];
        }
        $avail = $this->rentals->availability($productId);
        if ($avail < $qty) {
            return ['ok' => false, 'msg' => 'Only ' . $avail . ' of "' . $p['name'] . '" ' . ($avail === 1 ? 'is' : 'are') . ' available right now.'];
        }
        // One live request per resource per affiliate — a second one would double-hold stock.
        $open = $this->base()->where('r.affiliate_id', $affiliateId)->where('r.product_id', $productId)
            ->whereIn('r.status', ['pending', 'approved'])->countAllResults();
        if ($open > 0) {
            return ['ok' => false, 'msg' => 'You already have an open request for "' . $p['name'] . '".'];
        }

        $fee = round((float) $p['rental_fee'] * $qty, 2);
        $ok  = $this->reservations->insert([
            'tenant_id'      => $schoolId,
            'product_id'     => $productId,
            'student_id'     => null,
            'affiliate_id'   => $affiliateId,
            'quantity'       => $qty,
            'rental_fee'     => $fee,                     // snapshot: later price edits never change a request
            'requested_from' => $from,
            'requested_to'   => $to,
            'status'         => ProductReservationModel::S_PENDING,
            'notes'          => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
        ]);
        if (!$ok) {
            return ['ok' => false, 'msg' => 'Could not save the request: ' . implode(' ', $this->reservations->errors() ?: ['unknown error'])];
        }
        $id = (int) ($this->db->table('nato_product_reservations')->select('id')
            ->where('affiliate_id', $affiliateId)->where('product_id', $productId)->where('status', 'pending')
            ->orderBy('id', 'DESC')->get()->getRow()->id ?? 0);

        $this->notifySchool($schoolId, 'Resource rental request',
            $aff['name'] . ' requested ' . $qty . ' × "' . $p['name'] . '" (' . $from . ' – ' . $to . ')'
            . ($fee > 0 ? ' · $' . number_format($fee, 2) : '') . '. Review it in Rentals.',
            'admin/product-rentals/affiliate/' . $id);
        $this->audit('affiliate_rental_requested', $id, sprintf('Affiliate #%d requested %d × product #%d (%s – %s) $%.2f', $affiliateId, $qty, $productId, $from, $to, $fee), $schoolId);

        return ['ok' => true, 'msg' => 'Request submitted — the school will review it.', 'id' => $id];
    }

    /** School approves: stock re-checked, invoice raised (unless free), state → payment_pending / paid. */
    public function approve(int $schoolId, int $reservationId, int $userId, string $note = ''): array
    {
        $r = $this->get($reservationId, $schoolId);
        if (!$r) return ['ok' => false, 'msg' => 'Rental request not found.'];
        if (!$this->allowed('approve', $r['state'])) return $this->refuse('approve', $r);

        $avail = $this->rentals->availability((int) $r['product_id'], $reservationId);
        if ($avail < (int) $r['quantity']) {
            return ['ok' => false, 'msg' => 'Only ' . $avail . ' available — the requested quantity of ' . (int) $r['quantity'] . ' can no longer be approved.'];
        }

        $this->db->transBegin();
        try {
            $invoiceId = null;
            $fee = (float) $r['rental_fee'];
            if ($fee > 0.005) {
                $agreement = $this->activeAgreement((int) $r['affiliate_id'], $schoolId);
                $due = max($r['requested_from'] ?: date('Y-m-d'), date('Y-m-d'));
                $this->billing->insert([
                    'invoice_number' => 'RRI-' . date('Ym') . '-' . str_pad((string) $reservationId, 5, '0', STR_PAD_LEFT),
                    'affiliate_id'   => (int) $r['affiliate_id'],
                    'school_id'      => $schoolId,
                    'agreement_id'   => $agreement['id'] ?? null,
                    'reservation_id' => $reservationId,
                    'kind'           => 'resource',
                    'amount'         => $fee,
                    'amount_paid'    => 0,
                    'period_start'   => $r['requested_from'] ?: date('Y-m-d'),
                    'period_end'     => $r['requested_to'] ?: date('Y-m-d'),
                    'due_date'       => $due,
                    'status'         => 'pending',
                    'billing_type'   => 'manual',
                    'notes'          => 'Resource rental: ' . (int) $r['quantity'] . ' × ' . $r['product_name'],
                    'created_at'     => date('Y-m-d H:i:s'),
                ]);
                $invoiceId = (int) ($this->db->table('nato_rental_payments')->select('id')
                    ->where('reservation_id', $reservationId)->orderBy('id', 'DESC')->get()->getRow()->id ?? 0);
                if ($invoiceId < 1) {
                    throw new \RuntimeException('invoice not created');
                }
            }
            $this->reservations->update($reservationId, [
                'status'            => ProductReservationModel::S_APPROVED,
                'decided_by'        => $userId,
                'decided_at'        => date('Y-m-d H:i:s'),
                'decision_note'     => $note !== '' ? $note : null,
                'expires_at'        => null,          // paid-first flow: an approved request never lapses
                'rental_invoice_id' => $invoiceId,
            ]);
            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('transaction failed');
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return ['ok' => false, 'msg' => 'Could not approve the request.'];
        }

        $this->notifyAffiliate((int) $r['affiliate_id'], 'Rental request approved',
            'Your request for ' . (int) $r['quantity'] . ' × "' . $r['product_name'] . '" was approved'
            . ($fee > 0.005 ? '. Invoice $' . number_format($fee, 2) . ' is due before pickup.' : '. No fee is due — the school will issue it.'),
            'rental-affiliate/rentals/' . $reservationId);
        $this->audit('affiliate_rental_approved', $reservationId, sprintf('Approved; invoice #%s for $%.2f', $invoiceId ?: 'none', $fee), $schoolId);

        return ['ok' => true, 'msg' => $fee > 0.005 ? 'Approved — invoice raised for $' . number_format($fee, 2) . '.' : 'Approved — no fee, ready to issue.'];
    }

    public function reject(int $schoolId, int $reservationId, int $userId, string $reason = ''): array
    {
        $r = $this->get($reservationId, $schoolId);
        if (!$r) return ['ok' => false, 'msg' => 'Rental request not found.'];
        if (!$this->allowed('reject', $r['state'])) return $this->refuse('reject', $r);

        $this->reservations->update($reservationId, [
            'status' => ProductReservationModel::S_REJECTED, 'decided_by' => $userId,
            'decided_at' => date('Y-m-d H:i:s'), 'decision_note' => $reason !== '' ? $reason : null,
        ]);
        $this->notifyAffiliate((int) $r['affiliate_id'], 'Rental request declined',
            'Your request for "' . $r['product_name'] . '" was not approved.' . ($reason !== '' ? ' Reason: ' . $reason : ''),
            'rental-affiliate/rentals/' . $reservationId);
        $this->audit('affiliate_rental_rejected', $reservationId, 'Rejected' . ($reason !== '' ? ': ' . $reason : ''), $schoolId);
        return ['ok' => true, 'msg' => 'Request rejected.'];
    }

    /** Affiliate withdraws an unpaid request; an unpaid invoice is cancelled with it. */
    public function cancel(int $affiliateId, int $reservationId): array
    {
        $r = $this->get($reservationId, null, $affiliateId);
        if (!$r) return ['ok' => false, 'msg' => 'Rental request not found.'];
        if (!$this->allowed('cancel', $r['state'])) return $this->refuse('cancel', $r);
        if ($r['paid'] > 0.005) return ['ok' => false, 'msg' => 'A payment has already been made — ask the school to cancel this rental.'];

        $this->reservations->update($reservationId, ['status' => ProductReservationModel::S_CANCELLED, 'decision_note' => 'Cancelled by affiliate']);
        if (!empty($r['invoice_id'])) {
            $this->db->table('nato_rental_payments')->where('id', (int) $r['invoice_id'])->update(['status' => 'cancelled']);
        }
        $this->notifySchool((int) $r['tenant_id'], 'Rental request cancelled',
            $r['affiliate_name'] . ' cancelled the request for "' . $r['product_name'] . '".', 'admin/product-rentals/affiliate/' . $reservationId);
        $this->audit('affiliate_rental_cancelled', $reservationId, 'Cancelled by affiliate', (int) $r['tenant_id']);
        return ['ok' => true, 'msg' => 'Request cancelled.'];
    }

    /**
     * School records a payment against the rental invoice — the SAME
     * submission table the affiliate's own portal payments land in, stored
     * already approved, so both paths produce one history and one balance.
     */
    public function recordPayment(int $schoolId, int $reservationId, float $amount, array $opts, int $userId): array
    {
        $r = $this->get($reservationId, $schoolId);
        if (!$r) return ['ok' => false, 'msg' => 'Rental request not found.'];
        if (!$this->allowed('record_payment', $r['state'])) return $this->refuse('record_payment', $r);
        if (empty($r['invoice_id'])) return ['ok' => false, 'msg' => 'This rental has no invoice to pay.'];
        $amount = round($amount, 2);
        if ($amount <= 0) return ['ok' => false, 'msg' => 'Enter an amount greater than zero.'];
        if ($amount > $r['balance'] + 0.005) {
            return ['ok' => false, 'msg' => 'Amount $' . number_format($amount, 2) . ' exceeds the balance due of $' . number_format($r['balance'], 2) . '.'];
        }

        $this->billing->addSubmission([
            'invoice_id'     => (int) $r['invoice_id'],
            'affiliate_id'   => (int) $r['affiliate_id'],
            'school_id'      => $schoolId,
            'amount'         => $amount,
            'payment_method' => trim((string) ($opts['method'] ?? '')) ?: 'recorded by school',
            'transaction_id' => trim((string) ($opts['reference'] ?? '')) ?: null,
            'payment_date'   => !empty($opts['date']) ? date('Y-m-d', strtotime($opts['date'])) : date('Y-m-d'),
            'notes'          => trim((string) ($opts['notes'] ?? '')) ?: null,
            'status'         => 'approved',
            'reviewed_by'    => $userId,
            'reviewed_at'    => date('Y-m-d H:i:s'),
            'review_notes'   => 'Recorded by the school',
        ]);
        $this->billing->updateAmountPaid((int) $r['invoice_id']);   // existing: amount_paid + pending/partially_paid/paid

        $after = $this->get($reservationId, $schoolId);
        $this->notifyAffiliate((int) $r['affiliate_id'], 'Payment recorded',
            '$' . number_format($amount, 2) . ' was recorded against your rental of "' . $r['product_name'] . '". '
            . ($after['balance'] > 0.005 ? 'Balance due: $' . number_format($after['balance'], 2) . '.' : 'Paid in full — the school can now issue it.'),
            'rental-affiliate/rentals/' . $reservationId);
        $this->audit('affiliate_rental_payment_recorded', $reservationId, sprintf('$%.2f recorded by user #%d; balance now $%.2f', $amount, $userId, $after['balance']), $schoolId);

        return ['ok' => true, 'msg' => 'Payment of $' . number_format($amount, 2) . ' recorded. '
            . ($after['balance'] > 0.005 ? 'Balance due $' . number_format($after['balance'], 2) . '.' : 'Invoice paid in full.')];
    }

    /**
     * School issues the resource: only when paid (or free), stock is available
     * and the rental dates are still valid. Creates the assignment (the same
     * record every issued rental uses), links it to the request and invoice,
     * allocates tracked units through the existing inventory service.
     */
    public function issue(int $schoolId, int $reservationId, int $userId): array
    {
        $r = $this->get($reservationId, $schoolId);
        if (!$r) return ['ok' => false, 'msg' => 'Rental request not found.'];
        if (!$this->allowed('issue', $r['state'])) return $this->refuse('issue', $r);

        $p = $this->db->table('nato_products')->where('id', (int) $r['product_id'])->where('tenant_id', $schoolId)->get()->getRowArray();
        if (!$p || (int) $p['status'] !== 1 || !empty($p['archived_at'])) {
            return ['ok' => false, 'msg' => 'This resource is no longer active in the catalogue.'];
        }
        if (!empty($r['requested_to']) && $r['requested_to'] < date('Y-m-d')) {
            return ['ok' => false, 'msg' => 'The requested rental period (' . $r['requested_from'] . ' – ' . $r['requested_to'] . ') has already ended.'];
        }
        $avail = $this->rentals->availability((int) $r['product_id'], $reservationId);
        if ($avail < (int) $r['quantity']) {
            return ['ok' => false, 'msg' => 'Only ' . $avail . ' available — cannot issue ' . (int) $r['quantity'] . '.'];
        }

        $qty = (int) $r['quantity'];
        $this->db->transBegin();
        try {
            $this->assignments->insert([
                'tenant_id'            => $schoolId,
                'product_id'           => (int) $r['product_id'],
                'student_id'           => null,
                'affiliate_id'         => (int) $r['affiliate_id'],
                'order_id'             => null,
                'rental_invoice_id'    => $r['invoice_id'] ? (int) $r['invoice_id'] : null,
                'reservation_id'       => $reservationId,
                'kind'                 => 'rental',
                'quantity'             => $qty,
                'issue_date'           => date('Y-m-d'),
                'expected_return_date' => $r['requested_to'] ?: date('Y-m-d', strtotime('+30 days')),
                'status'               => 'active',
                'amount'               => (float) $r['rental_fee'],
                'deposit'              => round((float) $p['security_deposit'] * $qty, 2),
                'fee_collected'        => $r['balance'] <= 0.005 ? 1 : 0,
                'notes'                => 'Issued to rental affiliate from request #' . $reservationId,
                'created_by'           => $userId,
                'created_at'           => date('Y-m-d H:i:s'),
            ]);
            $assignmentId = (int) ($this->db->table('nato_product_assignments')->select('id')
                ->where('reservation_id', $reservationId)->orderBy('id', 'DESC')->get()->getRow()->id ?? 0);
            if ($assignmentId < 1) {
                throw new \RuntimeException('assignment not created');
            }
            $this->reservations->update($reservationId, [
                'status' => ProductReservationModel::S_FULFILLED, 'assignment_id' => $assignmentId,
            ]);
            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('transaction failed');
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return ['ok' => false, 'msg' => 'Could not issue the resource.'];
        }

        // Inventory v2: physical units for tracked products — the existing service; no-op otherwise.
        $units = (new ProductUnitService())->allocate($assignmentId, $userId);

        $this->notifyAffiliate((int) $r['affiliate_id'], 'Resource issued',
            $qty . ' × "' . $r['product_name'] . '" has been issued to you. Please return it by ' . date('M d, Y', strtotime($r['requested_to'] ?: '+30 days')) . '.',
            'rental-affiliate/rentals/' . $reservationId);
        $this->audit('affiliate_rental_issued', $reservationId, sprintf('Issued as assignment #%d (%d units)', $assignmentId, $qty), $schoolId);

        return ['ok' => true, 'msg' => 'Resource issued — rental is now active.' . (!empty($units['units']) ? ' Units: ' . implode(', ', $units['units']) : ''), 'assignment_id' => $assignmentId];
    }

    /**
     * Return requested — by the affiliate (portal) or the school on its behalf.
     * The item stays UNAVAILABLE: it is still physically with the affiliate.
     */
    public function requestReturn(int $reservationId, ?int $affiliateId, ?int $schoolId, string $by = 'affiliate'): array
    {
        $r = $this->get($reservationId, $schoolId, $affiliateId);
        if (!$r) return ['ok' => false, 'msg' => 'Rental not found.'];
        if (!$this->allowed('request_return', $r['state'])) return $this->refuse('request_return', $r);

        $this->assignments->update((int) $r['assign_id'], ['status' => 'return_requested', 'updated_at' => date('Y-m-d H:i:s')]);
        if ($by === 'affiliate') {
            $this->notifySchool((int) $r['tenant_id'], 'Rental return requested',
                $r['affiliate_name'] . ' wants to return ' . (int) $r['quantity'] . ' × "' . $r['product_name'] . '". Accept the return once you have it back.',
                'admin/product-rentals/affiliate/' . $reservationId);
        } else {
            $this->notifyAffiliate((int) $r['affiliate_id'], 'Return requested',
                'The school has asked for the return of "' . $r['product_name'] . '".', 'rental-affiliate/rentals/' . $reservationId);
        }
        $this->audit('affiliate_rental_return_requested', $reservationId, 'Return requested by ' . $by, (int) $r['tenant_id']);
        return ['ok' => true, 'msg' => 'Return requested — the resource stays reserved to the affiliate until the school accepts it.'];
    }

    /**
     * School accepts the return: the EXISTING inspection path
     * (ProductRentalService::returnItem) records the return date, condition,
     * fees and deposit, releases units, and frees the quantity. History stays.
     */
    public function acceptReturn(int $schoolId, int $reservationId, string $condition, array $opts, int $userId): array
    {
        $r = $this->get($reservationId, $schoolId);
        if (!$r) return ['ok' => false, 'msg' => 'Rental not found.'];
        if (!$this->allowed('accept_return', $r['state'])) return $this->refuse('accept_return', $r);

        $res = $this->rentals->returnItem((int) $r['assign_id'], $condition ?: 'good', [
            'remarks'       => $opts['remarks'] ?? null,
            'photo'         => $opts['photo'] ?? null,
            'inspected_by'  => $userId,
            'returned_date' => !empty($opts['returned_date']) ? date('Y-m-d', strtotime($opts['returned_date'])) : date('Y-m-d'),
        ]);
        if (!$res['ok']) {
            return ['ok' => false, 'msg' => $res['message']];
        }
        $this->notifyAffiliate((int) $r['affiliate_id'], 'Return accepted',
            'The return of "' . $r['product_name'] . '" was accepted (' . str_replace('_', ' ', $condition ?: 'good') . '). This rental is complete.',
            'rental-affiliate/rentals/' . $reservationId);
        $this->audit('affiliate_rental_completed', $reservationId, sprintf('Return accepted as %s; late $%.2f damage $%.2f loss $%.2f refund $%.2f',
            $condition ?: 'good', $res['late_fee'], $res['damage_fee'], $res['loss_fee'], $res['refund']), $schoolId);

        return ['ok' => true, 'msg' => 'Return accepted — rental completed. Resource is available again.', 'charges' => $res];
    }

    // ── Internals ────────────────────────────────────────────────────────────

    private function refuse(string $action, array $r): array
    {
        $needs = self::TRANSITIONS[$action] ?? [];
        return ['ok' => false, 'msg' => 'Cannot ' . str_replace('_', ' ', $action) . ' — this rental is "' . $r['label'] . '"'
            . ($needs ? ' (allowed only when ' . implode(' / ', array_map(fn($s) => self::LABELS[$s] ?? $s, $needs)) . ').' : '.')];
    }

    private function notifySchool(int $schoolId, string $title, string $body, string $link): void
    {
        try {
            (new Notifier())->notifyRoles($schoolId, ['school_admin', 'staff'], [
                'type' => 'system', 'icon' => 'ri-hand-coin-line', 'title' => $title, 'body' => $body, 'link' => $link,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AffiliateRentalService notifySchool failed: ' . $e->getMessage());
        }
    }

    private function notifyAffiliate(int $affiliateId, string $title, string $body, string $link): void
    {
        try {
            (new Notifier())->notifyRoles($affiliateId, ['affiliate_admin'], [
                'type' => 'system', 'icon' => 'ri-hand-coin-line', 'title' => $title, 'body' => $body, 'link' => $link,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AffiliateRentalService notifyAffiliate failed: ' . $e->getMessage());
        }
    }

    private function audit(string $action, int $reservationId, string $description, int $tenantId): void
    {
        try {
            AuditModel::record($action, ['entity_type' => 'product_reservation', 'entity_id' => $reservationId,
                'description' => $description, 'tenant_id' => $tenantId]);
        } catch (\Throwable $e) {
            log_message('error', 'AffiliateRentalService audit failed: ' . $e->getMessage());
        }
    }
}
