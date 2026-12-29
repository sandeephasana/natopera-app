<?php

namespace App\Models;

use CodeIgniter\Model;

class AffiliateBillingInvoiceModel extends Model
{
    protected $table         = 'nato_affiliate_billing_invoices';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'tenant_id', 'affiliate_id', 'invoice_number',
        'billing_year', 'billing_month', 'billing_type',
        'student_count', 'rate_per_student', 'fixed_amount',
        'total_amount', 'amount_paid', 'due_date', 'status',
        'generated_by', 'notes',
        // V4.8.000 — Phase 2.8 additional/manual invoices.
        // recurring_period_key is GENERATED — never write to it.
        'invoice_kind', 'description',
        // V5.6.000 — derivation snapshot: how this invoice's amount was worked
        // out, so a historical invoice is never re-explained from today's
        // settings. Without these in allowedFields CI4 silently drops them.
        'revenue_amount', 'percent_rate', 'contract_months', 'period_index',
        // V6.8.000 — exact billing semester + immutable snapshot (migration 68).
        'semester_id', 'semester_name', 'semester_start_date', 'semester_end_date',
    ];
    protected $useTimestamps = true;

    public function forSchool(int $tenantId, array $filters = [], int $perPage = 50, int $offset = 0): array
    {
        $q = $this->db->table('nato_affiliate_billing_invoices i')
            // V6.4.000 — payment_count feeds deletableReason() in the list view
            // (one correlated COUNT, no per-row query). Purely additive: the
            // reports/export callers of forSchool() simply ignore the extra key.
            ->select('i.*, t.name AS affiliate_name,
                      (SELECT COUNT(*) FROM nato_affiliate_billing_payments p WHERE p.invoice_id = i.id) AS payment_count')
            ->join('nato_tenants t', 't.id = i.affiliate_id', 'left')
            ->where('i.tenant_id', $tenantId)
            ->orderBy('i.billing_year', 'DESC')
            ->orderBy('i.billing_month', 'DESC')
            ->limit($perPage, $offset);

        $this->applyFilters($q, $filters);
        return $q->get()->getResultArray();
    }

    public function countForSchool(int $tenantId, array $filters = []): int
    {
        $q = $this->db->table('nato_affiliate_billing_invoices i')
            ->join('nato_tenants t', 't.id = i.affiliate_id', 'left')
            ->where('i.tenant_id', $tenantId);
        $this->applyFilters($q, $filters);
        return $q->countAllResults();
    }

    private function applyFilters($q, array $filters): void
    {
        if (!empty($filters['affiliate_id'])) $q->where('i.affiliate_id', $filters['affiliate_id']);
        if (!empty($filters['status']))       $q->where('i.status', $filters['status']);
        if (!empty($filters['year']))         $q->where('i.billing_year', $filters['year']);
        if (!empty($filters['month']))        $q->where('i.billing_month', $filters['month']);
    }

    public function forAffiliate(int $affiliateId): array
    {
        return $this->db->table('nato_affiliate_billing_invoices i')
            ->select('i.*, t.name AS school_name')
            ->join('nato_tenants t', 't.id = i.tenant_id', 'left')
            ->where('i.affiliate_id', $affiliateId)
            ->orderBy('i.billing_year', 'DESC')
            ->orderBy('i.billing_month', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * One billing invoice with school + affiliate names and the school's payment
     * details. Return structure is unchanged.
     *
     * V4.2.000 — DEFENCE IN DEPTH. This used to be `WHERE i.id = ?` with no
     * ownership scope: every caller happened to re-check ownership afterwards,
     * but a future caller that forgot would have had an IDOR.
     *
     * Scoping mirrors the two idioms this model already uses, rather than
     * inventing a third:
     *   $tenantId    → WHERE i.tenant_id    (school side, as getInvoices())
     *   $affiliateId → WHERE i.affiliate_id (affiliate side, as forAffiliate())
     *
     * When neither is supplied the scope is derived from the AUTHENTICATED
     * SESSION using the same role split the controllers already apply — never
     * from request data. super_admin and CLI stay unscoped, preserving existing
     * behaviour for platform-level and batch callers.
     *
     * Callers keep their own post-fetch ownership checks; this is an additional
     * layer, not a replacement.
     */
    public function getDetail(int $id, ?int $tenantId = null, ?int $affiliateId = null): ?array
    {
        if ($tenantId === null && $affiliateId === null) {
            try {
                $role = (string) session()->get('user_role');
                $sess = (int) session()->get('tenant_id');
                if ($sess > 0) {
                    if ($role === 'affiliate_admin') {
                        $affiliateId = $sess;
                    } elseif ($role === 'school_admin' || $role === 'staff') {
                        $tenantId = $sess;
                    }
                    // super_admin → unscoped (platform-wide view), as before.
                }
            } catch (\Throwable $e) {
                // No session (CLI / batch) — leave unscoped, as before.
            }
        }

        $q = $this->db->table('nato_affiliate_billing_invoices i')
            ->select('i.*, sch.name AS school_name, aff.name AS affiliate_name,
                      sch.affiliate_payment_url, sch.aff_bank_details,
                      sch.aff_payment_instructions, sch.aff_payment_qr')
            ->join('nato_tenants sch', 'sch.id = i.tenant_id', 'left')
            ->join('nato_tenants aff', 'aff.id = i.affiliate_id', 'left')
            ->where('i.id', $id);

        if ($tenantId !== null) {
            $q->where('i.tenant_id', $tenantId);
        }
        if ($affiliateId !== null) {
            $q->where('i.affiliate_id', $affiliateId);
        }

        $row = $q->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * V4.8.000 — scoped to RECURRING invoices only.
     *
     * This guard exists to stop the scheduler double-billing a period. Manual
     * (additional) invoices share the same period but are a separate charge, so
     * without this filter a $500 Joining Fee raised in August would make the
     * generator report "invoice already exists" and SILENTLY SKIP August's real
     * recurring invoice. Behaviour for recurring invoices is unchanged — every
     * pre-existing row is invoice_kind='recurring'.
     */
    public function alreadyExists(int $tenantId, int $affiliateId, int $year, int $month): bool
    {
        return $this->where('tenant_id', $tenantId)
            ->where('affiliate_id', $affiliateId)
            ->where('billing_year', $year)
            ->where('billing_month', $month)
            ->where('invoice_kind', 'recurring')
            ->countAllResults() > 0;
    }

    /** Recurring invoice number — unchanged: ABI-YYYYMM-AAAA */
    public function generateNumber(int $tenantId, int $affiliateId, int $year, int $month): string
    {
        return sprintf('ABI-%d%02d-%04d', $year, $month, $affiliateId);
    }

    /**
     * V4.8.000 — next MANUAL invoice number: ABI-YYYYMM-AAAA-M01, -M02, …
     *
     * MAX+1, never COUNT: deleting a manual invoice must not cause the next one
     * to reuse a number (the same defect fixed in Bill ID generation). The
     * `-M##` suffix means a manual number can never collide with a recurring one,
     * and uq_invoice_number remains the hard backstop.
     *
     * Wrapped in the project's established MySQL advisory lock so two concurrent
     * creations cannot claim the same sequence.
     */
    public function nextManualNumber(int $tenantId, int $affiliateId, int $year, int $month): string
    {
        $base    = sprintf('ABI-%d%02d-%04d', $year, $month, $affiliateId);
        $lockKey = substr('natoabiman_' . $tenantId . '_' . $affiliateId . '_' . $year . '_' . $month, 0, 64);

        $locked = false;
        try {
            $locked = (bool) ($this->db->query('SELECT GET_LOCK(?, 5) AS l', [$lockKey])->getRowArray()['l'] ?? 0);
        } catch (\Throwable $e) {
            log_message('warning', 'nextManualNumber: advisory lock unavailable: ' . $e->getMessage());
        }

        try {
            for ($attempt = 1; $attempt <= 5; $attempt++) {
                $row = $this->db->query(
                    'SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(invoice_number, "-M", -1) AS UNSIGNED)), 0) AS mx
                       FROM nato_affiliate_billing_invoices
                      WHERE tenant_id = ? AND affiliate_id = ? AND billing_year = ? AND billing_month = ?
                        AND invoice_kind = "manual"',
                    [$tenantId, $affiliateId, $year, $month]
                )->getRowArray();

                $candidate = sprintf('%s-M%02d', $base, ((int) ($row['mx'] ?? 0)) + $attempt);

                $taken = $this->db->table('nato_affiliate_billing_invoices')
                    ->where('invoice_number', $candidate)->countAllResults() > 0;
                if (! $taken) {
                    return $candidate;
                }
                log_message('warning', 'nextManualNumber: ' . $candidate . ' taken — retrying');
            }
            return sprintf('%s-M%02d', $base, 99);
        } finally {
            if ($locked) {
                try { $this->db->query('SELECT RELEASE_LOCK(?)', [$lockKey]); } catch (\Throwable $e) { /* auto-frees */ }
            }
        }
    }

    public function dashboardStats(int $tenantId): array
    {
        $rows = $this->db->query("
            SELECT
              SUM(status='pending')                              AS pending_count,
              SUM(status='partially_paid')                       AS partial_count,
              SUM(status='overdue')                              AS overdue_count,
              SUM(status='paid')                                 AS paid_count,
              COALESCE(SUM(CASE WHEN status IN('pending','partially_paid','overdue') THEN total_amount - amount_paid END), 0) AS outstanding,
              COALESCE(SUM(CASE WHEN YEAR(due_date)=YEAR(CURDATE()) AND MONTH(due_date)=MONTH(CURDATE()) AND status='paid' THEN amount_paid END), 0) AS paid_this_month,
              COALESCE(SUM(CASE WHEN billing_year=YEAR(CURDATE()) AND billing_month=MONTH(CURDATE()) THEN total_amount END), 0) AS invoiced_this_month
            FROM nato_affiliate_billing_invoices
            WHERE tenant_id = ?
        ", [$tenantId])->getRowArray();
        return $rows ?: [];
    }

    public function updateAmountPaid(int $invoiceId): void
    {
        $paid = (float) $this->db->table('nato_affiliate_billing_payments')
            ->selectSum('amount')
            ->where('invoice_id', $invoiceId)
            ->where('status', 'approved')
            ->get()->getRowArray()['amount'] ?? 0;

        $invoice = $this->find($invoiceId);
        if (!$invoice) return;

        $total  = (float) $invoice['total_amount'];
        $status = $invoice['status'];
        if ($status !== 'cancelled') {
            if ($paid >= $total)      $status = 'paid';
            elseif ($paid > 0)        $status = 'partially_paid';
            elseif (strtotime($invoice['due_date']) < time()) $status = 'overdue';
            else                      $status = 'pending';
        }

        $this->update($invoiceId, ['amount_paid' => $paid, 'status' => $status]);
    }

    public function markOverdue(): int
    {
        return $this->db->table($this->table)
            ->set('status', 'overdue')
            ->where('status', 'pending')
            ->where('due_date <', date('Y-m-d'))
            ->update() ? $this->db->affectedRows() : 0;
    }
    // ── Delete (V6.4.000) ───────────────────────────────────────────────────

    /**
     * Why an invoice may NOT be deleted — or null when it may.
     *
     * ONE rule, read by both the list view (show / disable the button, with
     * this text as the tooltip) and deleteIfUnpaid() (refuse), so the two
     * can never disagree. Mirrors InvoiceModel::deleteIfPending(), widened to
     * 'overdue' because that is only a pending invoice past its due date.
     *
     * Payment history is the hard line: fk_abp_invoice is ON DELETE CASCADE,
     * so a raw delete would silently wipe the payments. Any payment row —
     * pending, approved OR rejected — therefore blocks deletion outright.
     */
    public static function deletableReason(array $inv): ?string
    {
        $status = (string) ($inv['status'] ?? '');
        if (!in_array($status, ['pending', 'overdue'], true)) {
            return 'Only pending or overdue invoices can be deleted — this one is '
                 . str_replace('_', ' ', $status ?: 'unknown') . '.';
        }
        if ((float) ($inv['amount_paid'] ?? 0) > 0) {
            return 'A payment has already been recorded against this invoice.';
        }
        if ((int) ($inv['payment_count'] ?? 0) > 0) {
            return 'Payment history exists for this invoice (including pending or rejected submissions).';
        }
        return null;
    }

    /**
     * Hard-delete an invoice with no payment history. Tenant-scoped: the id is
     * only honoured if the row belongs to $tenantId. The payment count is
     * re-read here — never trusted from the caller.
     *
     * @return array{ok:bool, msg:string, invoice?:array}
     */
    public function deleteIfUnpaid(int $id, int $tenantId): array
    {
        $inv = $this->db->table('nato_affiliate_billing_invoices')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$inv) {
            return ['ok' => false, 'msg' => 'Invoice not found.'];
        }
        $inv['payment_count'] = $this->db->table('nato_affiliate_billing_payments')
            ->where('invoice_id', $id)->countAllResults();

        if ($reason = self::deletableReason($inv)) {
            return ['ok' => false, 'msg' => 'Cannot delete — ' . lcfirst($reason)];
        }

        $this->db->table('nato_affiliate_billing_invoices')
            ->where('id', $id)->where('tenant_id', $tenantId)->delete();

        return ['ok' => true, 'msg' => 'Invoice ' . $inv['invoice_number'] . ' deleted.', 'invoice' => $inv];
    }
}
