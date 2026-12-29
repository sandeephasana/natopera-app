<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * RentalCreditApplicationModel — Business Case 6B (V-RECON-002).
 *
 * nato_rental_credit_applications: one INSERT-ONLY row per "this much credit
 * was applied to this invoice, right now" event. Rows are never updated or
 * deleted — the running total already applied to an invoice, or already
 * drawn from a credit, is always derived by summing these rows, never
 * stored as a single mutable number. This is what lets one credit spread
 * across several later invoices (and, in principle, more than one credit
 * top up the same invoice) with a complete, honest audit trail.
 */
class RentalCreditApplicationModel extends Model
{
    protected $table         = 'nato_rental_credit_applications';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'credit_ledger_id', 'reconciliation_id', 'invoice_id',
        'agreement_id', 'school_id', 'rental_affiliate_id',
        'amount', 'applied_at', 'applied_by',
        'created_at',   // insertApplication() already sets it; without this entry the framework stripped it and rows carried NULL
    ];

    public function insertApplication(array $data): int
    {
        $data['applied_at']  = $data['applied_at']  ?? date('Y-m-d H:i:s');
        $data['created_at']  = date('Y-m-d H:i:s');
        $this->insert($data);
        return (int) $this->getInsertID();
    }

    /** Sum of every application ever recorded against one invoice — the credit portion of its "amount due after credits". */
    public function totalAppliedToInvoice(int $invoiceId): float
    {
        $sum = $this->where('invoice_id', $invoiceId)->selectSum('amount')->get()->getRow('amount');
        return round((float) ($sum ?? 0), 2);
    }

    /** Sum of every application ever drawn from one credit ledger row — used to keep remaining_amount honest/derivable. */
    public function totalAppliedFromCredit(int $creditLedgerId): float
    {
        $sum = $this->where('credit_ledger_id', $creditLedgerId)->selectSum('amount')->get()->getRow('amount');
        return round((float) ($sum ?? 0), 2);
    }

    /**
     * Every application against one invoice, newest first, with enough of
     * the source reconciliation joined in to render "Credit Source:
     * September 2026 Reconciliation #15" — the full invoice -> application
     * -> credit -> reconciliation trace in one query.
     */
    public function applicationsForInvoice(int $invoiceId): array
    {
        return $this->db->table('nato_rental_credit_applications ca')
            ->select('ca.*, r.period_start AS source_period_start, r.period_end AS source_period_end, r.period_key AS source_period_key, r.id AS source_reconciliation_id')
            ->join('nato_rental_reconciliations r', 'r.id = ca.reconciliation_id', 'left')
            ->where('ca.invoice_id', $invoiceId)
            ->orderBy('ca.applied_at', 'DESC')
            ->get()->getResultArray();
    }
}
