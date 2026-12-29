<?php

namespace App\Services;

use App\Models\AuditModel;
use App\Models\RentalCreditApplicationModel;
use App\Models\RentalCreditLedgerModel;

/**
 * RentalCreditApplicationService — Business Case 6B (V-RECON-002).
 *
 * Applies a rental agreement's open month-end-reconciliation credit to a
 * LATER invoice of that SAME agreement. Deliberately separate from
 * RentalAgreementBillingService — this never touches invoice generation
 * (generate()/generateDueFor()/generateDue()/computeInvoice() are untouched)
 * and never writes to nato_rental_payments.amount. The stored invoice amount
 * is immutable; "amount due" is always (amount - amount_paid - SUM of
 * recorded applications), computed on read, never persisted onto the
 * invoice row itself.
 *
 * apply() is the only method that writes anything, and it is idempotent: it
 * first works out how much MORE this invoice still needs (its own
 * outstanding balance minus whatever has already been recorded against it),
 * and does nothing further once that reaches zero. Calling it again after a
 * prior successful call — or from a page view that runs it opportunistically
 * — is always safe.
 */
class RentalCreditApplicationService
{
    private \CodeIgniter\Database\BaseConnection $db;
    private RentalCreditLedgerModel $ledger;
    private RentalCreditApplicationModel $applications;

    public function __construct()
    {
        $this->db           = \Config\Database::connect();
        $this->ledger       = new RentalCreditLedgerModel();
        $this->applications = new RentalCreditApplicationModel();
    }

    /**
     * Read-only. What is actually owed on this invoice right now, after
     * subtracting real payments AND every credit application already
     * recorded against it — never mutates anything, safe to call from a
     * read-only (e.g. rental-affiliate) request.
     *
     * @return array{amount:float, amount_paid:float, credit_applied:float, amount_due:float, applications:array}
     */
    public function amountDueAfterCredits(array $invoice): array
    {
        $amount       = round((float) $invoice['amount'], 2);
        $amountPaid   = round((float) $invoice['amount_paid'], 2);
        $creditApplied = $this->applications->totalAppliedToInvoice((int) $invoice['id']);
        $amountDue    = round(max(0.0, $amount - $amountPaid - $creditApplied), 2);

        return [
            'amount'         => $amount,
            'amount_paid'    => $amountPaid,
            'credit_applied' => $creditApplied,
            'amount_due'     => $amountDue,
            'applications'   => $this->applications->applicationsForInvoice((int) $invoice['id']),
        ];
    }

    /**
     * Only a STUDIO invoice of an agreement can receive (or display) that agreement's month-end credit. Resource-rental
     * invoices (kind='resource', AffiliateRentalService::approve) reuse agreement_id as a link but are a different
     * rental domain with their own settlement.
     */
    public static function creditEligible(array $invoice): bool
    {
        return !empty($invoice['agreement_id']) && (($invoice['kind'] ?? 'studio') === 'studio');
    }

    /** Sum of the payment submissions of an invoice that are awaiting verification (not yet money, but committed). */
    private function pendingVerificationTotal(int $invoiceId): float
    {
        return round((float) ($this->db->table('nato_rental_payment_submissions')->selectSum('amount')
            ->where('invoice_id', $invoiceId)->where('status', 'pending_verification')->get()->getRowArray()['amount'] ?? 0), 2);
    }

    /**
     * Write path — school-side only (callers must never invoke this from an
     * affiliate-facing request; see RentalBilling::view() for the role gate).
     *
     * Draws down this agreement's oldest eligible open/partially-applied
     * credits (whose SOURCE reconciliation period is strictly before this
     * invoice's own period — a credit never applies backward) to cover as
     * much of this invoice's remaining outstanding as is available, capped
     * at exactly what's owed (never over-applies, never goes negative).
     * Runs inside one transaction with a row lock on every credit it reads,
     * so two concurrent calls cannot double-spend the same credit.
     *
     * @return array{applied_this_call:float, ...amountDueAfterCredits() shape}
     */
    public function apply(int $agreementId, int $invoicePaymentId, ?int $actorUserId = null): array
    {
        $invoice = $this->db->table('nato_rental_payments')->where('id', $invoicePaymentId)->get()->getRowArray();
        if (!$invoice || (int) $invoice['agreement_id'] !== $agreementId || !self::creditEligible($invoice)) {
            // Not a STUDIO agreement invoice, or belongs to a different agreement — never eligible. A resource-rental
            // invoice (kind='resource') carries the studio agreement id only as a link; a studio credit must never
            // settle it, and RentalBilling / RentalAgreements gate on the same rule.
            return ['applied_this_call' => 0.0] + $this->amountDueAfterCredits($invoice ?: ['id' => $invoicePaymentId, 'amount' => 0, 'amount_paid' => 0]);
        }

        $before = $this->amountDueAfterCredits($invoice);
        // A payment the affiliate has submitted but the school has not yet verified is money about to be collected:
        // credit must not be applied to it (approval would then leave payments + credit above the invoice). It is
        // RESERVED here; if the submission is later rejected the amount becomes owed again and the next call
        // applies whatever credit remains. amountDueAfterCredits() (the read-only display) is unchanged.
        $reserved = $this->pendingVerificationTotal($invoicePaymentId);
        if (round($before['amount_due'] - $reserved, 2) <= 0.005) {
            // Already fully covered by payments, prior applications and/or a pending payment — idempotent no-op.
            return ['applied_this_call' => 0.0] + $before;
        }

        $appliedThisCall = 0.0;
        $this->db->transStart();

        $credits = $this->ledger->lockEligibleCredits($agreementId, (string) $invoice['period_start']);
        // Re-check under lock: another request may have consumed credit (or
        // even fully covered this invoice) between the read above and now.
        $reserved  = $this->pendingVerificationTotal($invoicePaymentId);
        $stillOwed = round($before['amount'] - $before['amount_paid'] - $this->applications->totalAppliedToInvoice($invoicePaymentId) - $reserved, 2);
        $stillOwed = max(0.0, $stillOwed);

        foreach ($credits as $credit) {
            if ($stillOwed <= 0.005) break;
            $take = round(min($stillOwed, (float) $credit['remaining_amount']), 2);
            if ($take <= 0) continue;

            $this->applications->insertApplication([
                'credit_ledger_id'    => (int) $credit['id'],
                'reconciliation_id'   => (int) $credit['reconciliation_id'],
                'invoice_id'          => $invoicePaymentId,
                'agreement_id'        => $agreementId,
                'school_id'           => (int) $credit['school_id'],
                'rental_affiliate_id' => (int) $credit['rental_affiliate_id'],
                'amount'              => $take,
                'applied_by'          => $actorUserId,
            ]);
            $this->ledger->decrementRemaining((int) $credit['id'], $take);

            $appliedThisCall += $take;
            $stillOwed = round($stillOwed - $take, 2);

            AuditModel::record('rental_credit_applied', [
                'entity_type' => 'rental_credit_ledger', 'entity_id' => (int) $credit['id'],
                'description' => sprintf(
                    'Credit ledger #%d (from reconciliation #%d) applied $%.2f to invoice #%d (agreement #%d)',
                    $credit['id'], $credit['reconciliation_id'], $take, $invoicePaymentId, $agreementId
                ),
            ]);
        }

        $this->db->transComplete();
        if (!$this->db->transStatus()) {
            // Nothing partial: transComplete() rolls back the whole batch on failure.
            return ['applied_this_call' => 0.0] + $before;
        }

        return ['applied_this_call' => round($appliedThisCall, 2)] + $this->amountDueAfterCredits(
            $this->db->table('nato_rental_payments')->where('id', $invoicePaymentId)->get()->getRowArray()
        );
    }
}
