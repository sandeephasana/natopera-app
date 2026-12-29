<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * RentalCreditLedgerModel — Business Case 6 (V-RECON-001).
 *
 * nato_rental_credit_ledger: one row per credit issued by a finalized
 * reconciliation, consumed (remaining_amount -> 0) against a later invoice.
 * Every credit traces back to the reconciliation that produced it via
 * reconciliation_id — nato_rental_payments.amount is never rewritten to
 * reflect a credit; the credit is always a separate, additive record.
 *
 * Rows are never deleted. A correction voids a credit (status='void') rather
 * than removing it, preserving the full financial history.
 *
 * V-RECON-002 (Business Case 6B) — a single credit can now be consumed across
 * SEVERAL later invoices; the per-application trail lives in
 * RentalCreditApplicationModel (nato_rental_credit_applications), not on this
 * row. `applied_invoice_id` is a leftover single-invoice field from before
 * that table existed — no longer written by the application flow, kept only
 * so the column isn't dropped out from under any existing row (none exist
 * yet in production). Read `remaining_amount`/`status` here for "how much of
 * this credit is left"; read the applications table for "which invoices it
 * actually went to."
 */
class RentalCreditLedgerModel extends Model
{
    protected $table         = 'nato_rental_credit_ledger';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'reconciliation_id', 'agreement_id', 'school_id', 'rental_affiliate_id',
        'amount', 'remaining_amount', 'applied_invoice_id', 'status',
    ];

    /** Create the credit issued by one finalized reconciliation (amount = remaining at creation). */
    public function createCredit(int $reconciliationId, int $agreementId, int $schoolId, int $affiliateId, float $amount): int
    {
        $this->insert([
            'reconciliation_id'   => $reconciliationId,
            'agreement_id'        => $agreementId,
            'school_id'           => $schoolId,
            'rental_affiliate_id' => $affiliateId,
            'amount'              => round($amount, 2),
            'remaining_amount'    => round($amount, 2),
            'status'              => 'open',
        ]);
        return (int) $this->getInsertID();
    }

    /** Open OR partially-applied (i.e. still-drawable) credits for one agreement, oldest first — FIFO consumption order. */
    public function openCreditsFor(int $agreementId): array
    {
        return $this->where('agreement_id', $agreementId)
            ->whereIn('status', ['open', 'partially_applied'])
            ->where('remaining_amount >', 0)
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /** Sum of remaining_amount across every still-drawable credit for an agreement — what a NEXT invoice could offset. */
    public function remainingCreditFor(int $agreementId): float
    {
        $sum = $this->where('agreement_id', $agreementId)
            ->whereIn('status', ['open', 'partially_applied'])
            ->selectSum('remaining_amount')
            ->get()->getRow('remaining_amount');
        return round((float) ($sum ?? 0), 2);
    }

    /**
     * Business Case 6B — lock every still-drawable credit of this agreement
     * whose SOURCE reconciliation's period is strictly BEFORE
     * $beforePeriodStart (a credit can only apply forward, never to an
     * earlier invoice — V-RECON-002 §13), oldest reconciliation period first
     * (FIFO). MUST be called inside an open transaction — the `FOR UPDATE`
     * row lock is what makes concurrent applications of the same credit
     * serialize instead of double-spending it (V-RECON-002 §17); CI4's
     * fluent query builder has no FOR UPDATE clause, hence the raw query.
     */
    public function lockEligibleCredits(int $agreementId, string $beforePeriodStart): array
    {
        return $this->db->query(
            'SELECT c.* FROM nato_rental_credit_ledger c
             INNER JOIN nato_rental_reconciliations r ON r.id = c.reconciliation_id
             WHERE c.agreement_id = ?
               AND c.status IN ("open", "partially_applied")
               AND c.remaining_amount > 0
               AND r.period_start < ?
             ORDER BY r.period_start ASC, c.id ASC
             FOR UPDATE',
            [$agreementId, $beforePeriodStart]
        )->getResultArray();
    }

    /**
     * Decrement one credit's remaining_amount by $take (already validated by
     * the caller against both the credit's own remaining balance and the
     * target invoice's outstanding amount) and advance its lifecycle status
     * one-way: open -> partially_applied -> applied. Never reverts to an
     * earlier status. Call only inside the same transaction as
     * lockEligibleCredits().
     */
    public function decrementRemaining(int $creditId, float $take): void
    {
        $credit = $this->find($creditId);
        $newRemaining = round((float) $credit['remaining_amount'] - $take, 2);
        $this->update($creditId, [
            'remaining_amount' => max(0.0, $newRemaining),
            'status'           => $newRemaining <= 0.005 ? 'applied' : 'partially_applied',
        ]);
    }

    /**
     * Void a credit as part of a correction/reversal — the row is kept
     * (never deleted), its remaining_amount is zeroed so it can no longer be
     * drawn on, and its history (amount, applied_invoice_id, timestamps) is
     * left intact for audit.
     */
    public function voidCredit(int $creditId): bool
    {
        return (bool) $this->update($creditId, ['status' => 'void', 'remaining_amount' => 0]);
    }

    /** Single row by id, scoped to the rental affiliate it belongs to — never trust a bare URL id. */
    public function findByIdForAffiliate(int $id, int $affiliateId): ?array
    {
        $row = $this->where('id', $id)->where('rental_affiliate_id', $affiliateId)->first();
        return $row ?: null;
    }
}
