<?php

namespace App\Models;

use CodeIgniter\Model;

class AffiliateBillingPaymentModel extends Model
{
    protected $table         = 'nato_affiliate_billing_payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'invoice_id', 'tenant_id', 'affiliate_id',
        'amount', 'payment_method', 'transaction_id',
        'payment_date', 'notes', 'status',
        'reviewed_by', 'reviewed_at', 'review_notes',
    ];
    protected $useTimestamps = true;

    /**
     * Set by submitPayment(): true when an existing pending payment was reused
     * instead of a new row being created. The controller reads this to skip the
     * side-effects (proof upload, school notification, audit) that must happen
     * only once per real submission.
     */
    public bool $lastSubmitWasDuplicate = false;

    /**
     * Find an existing STILL-PENDING payment matching this submission.
     *
     * Deliberately narrow, mirroring PaymentModel::findPendingDuplicate():
     * only `pending_verification` rows count. Once the school approves or
     * rejects a payment it leaves that status, so a genuine later payment on
     * the same invoice is never blocked. A different amount or a different
     * method is a different payment and is never blocked either.
     */
    public function findPendingDuplicate(
        int $invoiceId,
        int $affiliateId,
        float $amount,
        string $method
    ): ?array {
        return $this->db->table('nato_affiliate_billing_payments')
            ->where('invoice_id', $invoiceId)
            ->where('affiliate_id', $affiliateId)
            ->where('amount', round($amount, 2))
            ->where('payment_method', $method)
            ->where('status', 'pending_verification')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray() ?: null;
    }

    /**
     * Affiliate → School payment submission, guarded against double POSTs.
     *
     * V4.1.000 — same proven pattern as PaymentModel::submitManual(): a MySQL
     * advisory lock keyed on the submission tuple wraps the ENTIRE check-and-
     * insert, so two concurrent requests are serialised and the second sees the
     * first one's row. No schema change; a UNIQUE index would be stronger but is
     * out of scope here.
     *
     * Returns the EXISTING payment id when a duplicate is detected and sets
     * $lastSubmitWasDuplicate — no second row is ever inserted. Nothing about
     * approval, rejection or updateAmountPaid() changes: this method still only
     * ever writes a `pending_verification` row.
     */
    public function submitPayment(array $data): int
    {
        $this->lastSubmitWasDuplicate = false;

        $invoiceId   = (int) ($data['invoice_id'] ?? 0);
        $affiliateId = (int) ($data['affiliate_id'] ?? 0);
        $amount      = round((float) ($data['amount'] ?? 0), 2);
        $method      = (string) ($data['payment_method'] ?? '');

        // Deterministic key: affiliate + invoice + method + amount. Capped at the
        // 64-char MySQL limit. Never fatal — if the lock cannot be taken we still
        // run the duplicate check, which is no worse than the previous behaviour.
        $lockKey = substr(
            'natoaffpay_' . $affiliateId . '_' . $invoiceId . '_' . $method . '_' . number_format($amount, 2, '.', ''),
            0,
            64
        );
        $locked = false;
        try {
            $locked = (bool) ($this->db->query('SELECT GET_LOCK(?, 5) AS l', [$lockKey])->getRowArray()['l'] ?? 0);
        } catch (\Throwable $e) {
            log_message('warning', 'submitPayment: advisory lock unavailable: ' . $e->getMessage());
        }

        try {
            $existing = $this->findPendingDuplicate($invoiceId, $affiliateId, $amount, $method);
            if ($existing) {
                $this->lastSubmitWasDuplicate = true;
                log_message('info', sprintf(
                    'submitPayment: duplicate blocked (invoice %d, affiliate %d, $%s via %s) — reusing payment %d',
                    $invoiceId, $affiliateId, number_format($amount, 2), $method, (int) $existing['id']
                ));
                return (int) $existing['id'];
            }

            $data['status'] = 'pending_verification';
            return (int) $this->insert($data);
        } finally {
            if ($locked) {
                try { $this->db->query('SELECT RELEASE_LOCK(?)', [$lockKey]); } catch (\Throwable $e) { /* auto-frees */ }
            }
        }
    }

    public function forInvoice(int $invoiceId): array
    {
        return $this->db->table('nato_affiliate_billing_payments p')
            ->select('p.*, u.first_name, u.last_name')
            ->join('nato_users u', 'u.id = p.reviewed_by', 'left')
            ->where('p.invoice_id', $invoiceId)
            ->orderBy('p.created_at', 'DESC')
            ->get()->getResultArray();
    }

    public function proofsFor(int $paymentId): array
    {
        return $this->db->table('nato_affiliate_billing_payment_proofs')
            ->where('payment_id', $paymentId)
            ->orderBy('created_at')
            ->get()->getResultArray();
    }

    public function addProof(int $paymentId, string $filePath, string $fileName, int $userId): void
    {
        $this->db->table('nato_affiliate_billing_payment_proofs')->insert([
            'payment_id'  => $paymentId,
            'file_path'   => $filePath,
            'file_name'   => $fileName,
            'uploaded_by' => $userId,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function pendingForSchool(int $tenantId): array
    {
        return $this->db->table('nato_affiliate_billing_payments p')
            ->select('p.*, i.invoice_number, i.billing_year, i.billing_month, i.total_amount,
                      t.name AS affiliate_name')
            ->join('nato_affiliate_billing_invoices i', 'i.id = p.invoice_id', 'left')
            ->join('nato_tenants t', 't.id = p.affiliate_id', 'left')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'pending_verification')
            ->orderBy('p.created_at', 'DESC')
            ->get()->getResultArray();
    }
}
