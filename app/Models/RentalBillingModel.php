<?php

namespace App\Models;

use CodeIgniter\Model;

class RentalBillingModel extends Model
{
    protected $table         = 'nato_rental_payments';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'affiliate_id', 'school_id', 'amount', 'amount_paid',
        'period_start', 'period_end', 'due_date', 'payment_ref',
        'status', 'paid_at', 'billing_type', 'notes', 'created_at',
        'invoice_number', 'agreement_id',
        // V7.0.000 — resource-rental invoices (migration 69): kind + the reservation they bill.
        'kind', 'reservation_id',
        // V7.1.000 — calculation snapshot for agreement-generated invoices (migration 70).
        'scheduled_hours', 'extra_hours', 'hourly_rate', 'billing_frequency', 'period_key', 'calc_snapshot',
    ];

    // ── Invoice list with joined tenant names ─────────────────────────────

    public function getInvoices(array $filters = []): array
    {
        $b = $this->db->table('nato_rental_payments rp')
            ->select('rp.*, a.name AS affiliate_name, a.logo AS affiliate_logo, s.name AS school_name')
            ->join('nato_tenants a', 'a.id = rp.affiliate_id', 'left')
            ->join('nato_tenants s', 's.id = rp.school_id',    'left');

        if (!empty($filters['affiliate_id'])) $b->where('rp.affiliate_id',      $filters['affiliate_id']);
        if (!empty($filters['school_id']))    $b->where('rp.school_id',          $filters['school_id']);
        if (!empty($filters['status']))       $b->where('rp.status',             $filters['status']);
        if (!empty($filters['period_start'])) $b->where('rp.period_start >=',   $filters['period_start']);
        if (!empty($filters['period_end']))   $b->where('rp.period_end <=',     $filters['period_end']);

        return $b->orderBy('rp.created_at', 'DESC')->get()->getResultArray();
    }

    // ── Single invoice ────────────────────────────────────────────────────

    public function getInvoiceById(int $id): ?array
    {
        $row = $this->db->table('nato_rental_payments rp')
            ->select('rp.*, a.name AS affiliate_name, a.logo AS affiliate_logo, s.name AS school_name')
            ->join('nato_tenants a', 'a.id = rp.affiliate_id', 'left')
            ->join('nato_tenants s', 's.id = rp.school_id',    'left')
            ->where('rp.id', $id)
            ->get()->getRowArray();
        return $row ?: null;
    }

    // ── Mark paid ─────────────────────────────────────────────────────────

    /**
     * @param float $creditApplied Business Case 6B credit already applied to this invoice. It is not cash, so the
     *                             cash recorded is amount − credit and paid + credit never exceeds the invoice.
     *                             Default 0 = the original behaviour (amount_paid = amount).
     */
    public function markPaid(int $id, string $ref, float $creditApplied = 0.0): void
    {
        $inv = $this->find($id);
        if (!$inv) return;
        $this->db->table('nato_rental_payments')->where('id', $id)->update([
            'status'      => 'paid',
            'amount_paid' => max(0.0, round((float) $inv['amount'] - $creditApplied, 2)),
            'payment_ref' => $ref,
            'paid_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    // ── Mark disputed ─────────────────────────────────────────────────────

    public function markDisputed(int $id, string $notes = ''): void
    {
        $this->db->table('nato_rental_payments')->where('id', $id)->update([
            'status' => 'disputed',
            'notes'  => $notes,
        ]);
    }

    // ── Auto-generate invoice from weekly schedules + approved extra hours ─

    public function generateFromSchedules(
        int    $affiliateId,
        int    $schoolId,
        string $periodStart,
        string $periodEnd,
        float  $hourlyRate
    ): array {
        // Active weekly BOOKING slots. V7.1.001: agreement-schedule rows
        // (origin='agreement', migration 70) are billed by
        // RentalAgreementBillingService and must never be counted here.
        $slots = $this->db->table('nato_rental_schedules')
            ->where('affiliate_id', $affiliateId)
            ->where('school_id',    $schoolId)
            ->where('status',       'active')
            ->where('origin',       'booking')
            ->get()->getResultArray();

        // Approved additional hours within the billing period
        $extras = $this->db->table('nato_additional_hours')
            ->where('affiliate_id',    $affiliateId)
            ->where('school_id',       $schoolId)
            ->where('status',          'approved')
            ->where('request_date >=', $periodStart)
            ->where('request_date <=', $periodEnd)
            ->get()->getResultArray();

        // How many complete weeks span the period?
        $pStart   = new \DateTime($periodStart);
        $pEnd     = new \DateTime($periodEnd);
        $days     = (int) $pStart->diff($pEnd)->days + 1;
        $weeks    = max(1, round($days / 7, 2));

        // Sum weekly regular minutes × weeks
        $regMins = 0;
        foreach ($slots as $s) {
            $diff = strtotime($s['end_time']) - strtotime($s['start_time']);
            if ($diff > 0) $regMins += $diff / 60;
        }
        $regHours = round(($regMins / 60) * $weeks, 2);

        // Sum approved extra minutes
        $extMins = 0;
        foreach ($extras as $e) {
            $diff = strtotime($e['end_time']) - strtotime($e['start_time']);
            if ($diff > 0) $extMins += $diff / 60;
        }
        $extHours = round($extMins / 60, 2);

        $totalHours  = round($regHours + $extHours, 2);
        $totalAmount = round($totalHours * $hourlyRate, 2);

        return [
            'affiliate_id'  => $affiliateId,
            'school_id'     => $schoolId,
            'period_start'  => $periodStart,
            'period_end'    => $periodEnd,
            'amount'        => $totalAmount,
            'billing_type'  => 'auto_hourly',
            // breakdown for the caller's success message / invoice notes
            'regular_hours' => $regHours,
            'extra_hours'   => $extHours,
            'total_hours'   => $totalHours,
            'hourly_rate'   => $hourlyRate,
            'weeks'         => $weeks,
        ];
    }

    // ── Stats for KPI cards ───────────────────────────────────────────────

    public function getStats(array $filters = []): array
    {
        $b = $this->db->table('nato_rental_payments');
        if (!empty($filters['school_id']))    $b->where('school_id',    $filters['school_id']);
        if (!empty($filters['affiliate_id'])) $b->where('affiliate_id', $filters['affiliate_id']);

        $rows = $b->select('status, COUNT(*) AS cnt, SUM(amount) AS total')
                  ->groupBy('status')->get()->getResultArray();

        $stats = [
            'pending'          => 0, 'pending_amount'         => 0.0,
            'paid'             => 0, 'paid_amount'            => 0.0,
            'disputed'         => 0, 'disputed_amount'        => 0.0,
            'partially_paid'   => 0, 'partially_paid_amount'  => 0.0,
            'overdue'          => 0, 'overdue_amount'         => 0.0,
            'cancelled'        => 0, 'cancelled_amount'       => 0.0,
            'total_invoices'   => 0, 'total_amount'           => 0.0,
        ];
        foreach ($rows as $r) {
            $key = $r['status'];
            if (isset($stats[$key])) {
                $stats[$key]              = (int)   $r['cnt'];
                $stats[$key . '_amount']  = (float) $r['total'];
            }
            $stats['total_invoices'] += (int)   $r['cnt'];
            $stats['total_amount']   += (float) $r['total'];
        }
        return $stats;
    }

    // ── Outstanding (Step 5 metrics consistency) ─────────────────────────

    /** Invoice statuses that still owe money. 'disputed' is shown separately, 'paid'/'cancelled' are closed. */
    public const OPEN_STATUSES = ['pending', 'partially_paid', 'overdue'];

    /**
     * THE studio-rental outstanding figure: for every open invoice (OPEN_STATUSES),
     * amount due = RentalCreditApplicationService::amountDueAfterCredits() when the
     * invoice can carry a month-end credit (creditEligible), else amount − amount_paid;
     * never negative. Read-only (amountDueAfterCredits never writes), so it is safe on
     * affiliate-facing pages. Filters: school_id, affiliate_id, kind ('studio'|'resource').
     *
     * @return array{outstanding:float, pending:float, overdue:float, open_invoices:int, overdue_invoices:int,
     *               by_affiliate:array<int,array{outstanding:float, open_invoices:int, overdue:int}>}
     */
    public function outstandingSummary(array $filters = []): array
    {
        $b = $this->db->table('nato_rental_payments')->whereIn('status', self::OPEN_STATUSES);
        if (!empty($filters['school_id']))    $b->where('school_id',    (int) $filters['school_id']);
        if (!empty($filters['affiliate_id'])) $b->where('affiliate_id', (int) $filters['affiliate_id']);
        if (!empty($filters['affiliate_ids'])) $b->whereIn('affiliate_id', array_map('intval', (array) $filters['affiliate_ids']));
        if (!empty($filters['kind']))         $b->where('kind',         $filters['kind']);

        $out = ['outstanding' => 0.0, 'pending' => 0.0, 'overdue' => 0.0, 'open_invoices' => 0, 'overdue_invoices' => 0, 'by_affiliate' => []];
        $credit = null;
        foreach ($b->get()->getResultArray() as $inv) {
            if (\App\Services\RentalCreditApplicationService::creditEligible($inv)) {
                $credit ??= new \App\Services\RentalCreditApplicationService();
                $due = (float) $credit->amountDueAfterCredits($inv)['amount_due'];
            } else {
                $due = max(0.0, round((float) $inv['amount'] - (float) $inv['amount_paid'], 2));
            }
            $isOverdue = $inv['status'] === 'overdue';
            $out['outstanding'] += $due;
            $out[$isOverdue ? 'overdue' : 'pending'] += $due;
            $out['open_invoices']++;
            if ($isOverdue) $out['overdue_invoices']++;

            $aid = (int) $inv['affiliate_id'];
            $out['by_affiliate'][$aid] ??= ['outstanding' => 0.0, 'open_invoices' => 0, 'overdue' => 0];
            $out['by_affiliate'][$aid]['outstanding'] = round($out['by_affiliate'][$aid]['outstanding'] + $due, 2);
            $out['by_affiliate'][$aid]['open_invoices']++;
            if ($isOverdue) $out['by_affiliate'][$aid]['overdue']++;
        }
        foreach (['outstanding', 'pending', 'overdue'] as $k) $out[$k] = round($out[$k], 2);
        return $out;
    }

    // ── Invoice number ────────────────────────────────────────────────────

    public function generateInvoiceNumber(int $affiliateId, int $year, int $month): string
    {
        return sprintf('RBI-%d%02d-%04d', $year, $month, $affiliateId);
    }

    public function alreadyExists(int $schoolId, int $affiliateId, int $year, int $month): bool
    {
        return $this->where('school_id', $schoolId)->where('affiliate_id', $affiliateId)
            ->where('invoice_number', $this->generateInvoiceNumber($affiliateId, $year, $month))
            ->countAllResults() > 0;
    }

    // ── Mark overdue ──────────────────────────────────────────────────────

    public function markOverdue(): int
    {
        $this->db->table('nato_rental_payments')
            ->whereIn('status', ['pending', 'partially_paid'])
            ->where('due_date IS NOT NULL', null, false)
            ->where('due_date <', date('Y-m-d'))
            ->update(['status' => 'overdue']);
        return $this->db->affectedRows();
    }

    // ── Update amount_paid + status after submission approved ─────────────

    public function updateAmountPaid(int $invoiceId): void
    {
        $paid = (float) ($this->db->table('nato_rental_payment_submissions')
            ->selectSum('amount')
            ->where('invoice_id', $invoiceId)
            ->where('status', 'approved')
            ->get()->getRowArray()['amount'] ?? 0);

        $invoice = $this->find($invoiceId);
        if (!$invoice) return;

        $total  = (float) $invoice['amount'];
        $status = $invoice['status'];
        if (!in_array($status, ['cancelled', 'disputed'])) {
            if ($paid >= $total)     $status = 'paid';
            elseif ($paid > 0)       $status = 'partially_paid';
            elseif ($invoice['due_date'] && $invoice['due_date'] < date('Y-m-d')) $status = 'overdue';
            else                     $status = 'pending';
        }
        $this->db->table('nato_rental_payments')
            ->where('id', $invoiceId)
            ->update(['amount_paid' => $paid, 'status' => $status,
                      'paid_at' => ($status === 'paid') ? date('Y-m-d H:i:s') : $invoice['paid_at']]);
    }

    // ── Payment submissions ───────────────────────────────────────────────

    public function getSubmissions(int $invoiceId): array
    {
        return $this->db->table('nato_rental_payment_submissions s')
            ->select('s.*, u.first_name, u.last_name')
            ->join('nato_users u', 'u.id = s.reviewed_by', 'left')
            ->where('s.invoice_id', $invoiceId)
            ->orderBy('s.created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Every payment submission THIS affiliate has made, newest first — the
     * payment-record half of the portal's Billing History tab. Read-only.
     * The inner join on the invoice's own affiliate_id means a record can only
     * appear when the invoice it pays genuinely belongs to the same affiliate.
     */
    public function getSubmissionsForAffiliate(int $affiliateId): array
    {
        return $this->db->table('nato_rental_payment_submissions s')
            ->select('s.*, p.invoice_number, p.period_start, p.period_end')
            ->join('nato_rental_payments p', 'p.id = s.invoice_id AND p.affiliate_id = s.affiliate_id', 'inner')
            ->where('s.affiliate_id', $affiliateId)
            ->orderBy('s.created_at', 'DESC')->orderBy('s.id', 'DESC')
            ->get()->getResultArray();
    }

    public function getPendingSubmissionsForSchool(int $schoolId): array
    {
        return $this->db->table('nato_rental_payment_submissions s')
            ->select('s.*, p.invoice_number, p.amount AS invoice_amount, p.period_start, p.period_end,
                      t.name AS affiliate_name')
            ->join('nato_rental_payments p', 'p.id = s.invoice_id', 'left')
            ->join('nato_tenants t', 't.id = s.affiliate_id', 'left')
            ->where('s.school_id', $schoolId)
            ->where('s.status', 'pending_verification')
            ->orderBy('s.created_at', 'DESC')
            ->get()->getResultArray();
    }

    /** Sum of the APPROVED payment submissions of an invoice (what has really been collected). */
    public function approvedTotal(int $invoiceId): float
    {
        return round((float) ($this->db->table('nato_rental_payment_submissions')->selectSum('amount')
            ->where('invoice_id', $invoiceId)->where('status', 'approved')->get()->getRowArray()['amount'] ?? 0), 2);
    }
    /** A payment proof together with the owning school/affiliate of its submission — for the authorised download. */
    public function findProofWithOwner(int $proofId): ?array
    {
        return $this->db->table('nato_rental_payment_proofs p')
            ->select('p.id, p.file_path, p.file_name, s.school_id, s.affiliate_id')
            ->join('nato_rental_payment_submissions s', 's.id = p.submission_id', 'inner')
            ->where('p.id', $proofId)->get()->getRowArray() ?: null;
    }
    public function addSubmission(array $data): int
    {
        $this->db->table('nato_rental_payment_submissions')->insert($data);
        return (int) $this->db->insertID();
    }

    public function findSubmission(int $id): ?array
    {
        $row = $this->db->table('nato_rental_payment_submissions')->where('id', $id)->get()->getRowArray();
        return $row ?: null;
    }

    public function reviewSubmission(int $id, string $decision, int $reviewerId, string $notes): void
    {
        $this->db->table('nato_rental_payment_submissions')->where('id', $id)->update([
            'status'       => $decision,
            'reviewed_by'  => $reviewerId,
            'reviewed_at'  => date('Y-m-d H:i:s'),
            'review_notes' => $notes,
        ]);
    }

    // ── Payment proofs ────────────────────────────────────────────────────

    public function getProofs(int $submissionId): array
    {
        return $this->db->table('nato_rental_payment_proofs')
            ->where('submission_id', $submissionId)
            ->orderBy('created_at')
            ->get()->getResultArray();
    }

    public function addProof(int $submissionId, string $filePath, string $fileName, int $userId): void
    {
        $this->db->table('nato_rental_payment_proofs')->insert([
            'submission_id' => $submissionId,
            'file_path'     => $filePath,
            'file_name'     => $fileName,
            'uploaded_by'   => $userId,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    // ── Invoice with school rental payment info ───────────────────────────

    public function getInvoiceWithPaymentInfo(int $id): ?array
    {
        $row = $this->db->table('nato_rental_payments rp')
            ->select('rp.*, a.name AS affiliate_name, a.logo AS affiliate_logo,
                      s.name AS school_name, s.rental_payment_url, s.rental_payment_qr,
                      s.rental_bank_details, s.rental_payment_instructions')
            ->join('nato_tenants a', 'a.id = rp.affiliate_id', 'left')
            ->join('nato_tenants s', 's.id = rp.school_id', 'left')
            ->where('rp.id', $id)
            ->get()->getRowArray();
        return $row ?: null;
    }

    // ── Reports ───────────────────────────────────────────────────────────

    public function forReport(int $schoolId, array $filters = [], int $limit = 500): array
    {
        // V7.4.000 — left-joins the generating agreement (NULL for legacy/manual
        // invoices, which have no agreement_id) so the report can show the
        // agreement's own number, its current status, term and billing type
        // alongside each invoice — not just the invoice's own status.
        $b = $this->db->table('nato_rental_payments rp')
            ->select('rp.*, a.name AS affiliate_name, s.name AS school_name,
                      ag.status AS agreement_status, ag.agreement_start_date AS agreement_start,
                      ag.agreement_end_date AS agreement_end, ag.billing_type AS agreement_billing_type')
            ->join('nato_tenants a', 'a.id = rp.affiliate_id', 'left')
            ->join('nato_tenants s', 's.id = rp.school_id', 'left')
            ->join('nato_rental_agreements ag', 'ag.id = rp.agreement_id', 'left')
            ->where('rp.school_id', $schoolId)
            ->orderBy('rp.created_at', 'DESC')
            ->limit($limit);

        if (!empty($filters['affiliate_id'])) $b->where('rp.affiliate_id', $filters['affiliate_id']);
        if (!empty($filters['status']))       $b->where('rp.status', $filters['status']);
        if (!empty($filters['period_start'])) $b->where('rp.period_start >=', $filters['period_start']);
        if (!empty($filters['period_end']))   $b->where('rp.period_end <=', $filters['period_end']);

        return $b->get()->getResultArray();
    }
}
