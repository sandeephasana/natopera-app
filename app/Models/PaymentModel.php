<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * PaymentModel — Step 30 Payment History (nato_payments)
 *
 * Records payments against invoices (nato_orders), keeps the order's
 * paid_amount / status in sync, and handles refunds + failed-payment logging.
 */
class PaymentModel extends Model
{
    protected $table         = 'nato_payments';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'order_id', 'student_id', 'amount', 'payment_type', 'method',
        'transaction_ref', 'status', 'paid_at', 'recorded_by',
        'approved_by', 'approved_at', 'notes', 'review_note',
    ];

    /** Manual methods that require finance verification before settling. */
    public const MANUAL_METHODS = ['cash', 'cheque', 'bank_transfer', 'zelle', 'venmo', 'other'];

    /** Gateway methods that settle immediately on success. */
    public const ONLINE_METHODS = ['stripe', 'paypal', 'razorpay', 'payu', 'telr', 'card'];

    // ── Record a successful payment & sync the invoice ────────────────────

    public function recordPayment(array $data): int
    {
        $data['status']  = $data['status']  ?? 'completed';
        $data['paid_at'] = $data['paid_at'] ?? date('Y-m-d H:i:s');

        $this->db->table('nato_payments')->insert($data);
        $paymentId = (int) $this->db->insertID();

        if ($data['status'] === 'completed') {
            $this->bumpOrderPaid((int) $data['order_id'], (float) $data['amount']);
        }
        if ($paymentId > 0) { \App\Services\SearchIndexService::index('payment', $paymentId); }
        return $paymentId;
    }

    // ── Student-submitted MANUAL payment (awaits verification) ────────────
    //
    // Creates a payment row in `pending_verification` status WITHOUT touching
    // the order's paid_amount — that only happens once finance approves.

    /**
     * Set by submitManual(): true when an existing pending payment was reused
     * instead of a new row being created. Callers read this to skip the
     * side-effects (proof upload, finance notification, receipt email, audit)
     * that must only happen once per real submission.
     */
    public bool $lastSubmitWasDuplicate = false;

    /**
     * Find an existing STILL-PENDING manual payment matching this submission.
     *
     * Deliberately narrow: only `pending_verification` rows count. Once finance
     * approves or rejects a payment it leaves that status, so a genuine second
     * payment on the same invoice later is never blocked. A different amount or
     * a different method is a different payment and is never blocked either.
     */
    public function findPendingDuplicate(
        int $tenantId,
        int $orderId,
        int $studentId,
        float $amount,
        string $method
    ): ?array {
        return $this->db->table('nato_payments')
            ->where('tenant_id', $tenantId)
            ->where('order_id', $orderId)
            ->where('student_id', $studentId)
            ->where('method', $method)
            ->where('amount', round($amount, 2))
            ->where('status', 'pending_verification')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray() ?: null;
    }

    /**
     * Student/parent-submitted MANUAL payment (awaits verification).
     *
     * V3.4.000 — DUPLICATE-SUBMISSION GUARD. A double POST (double-click, mobile
     * double-tap, browser retry) previously created two identical payment rows;
     * finance then approved both and the invoice was overpaid (INV-2026-00047,
     * payments 1242/1243 inserted one second apart).
     *
     * The check is wrapped in a MySQL advisory lock keyed on the submission
     * tuple, so two concurrent requests are serialised and the second one sees
     * the first one's row. A unique index would be the stronger guarantee, but
     * that is a schema change and is deliberately out of scope here.
     *
     * Returns the EXISTING payment id when a duplicate is detected and sets
     * $lastSubmitWasDuplicate — no second row is ever inserted. Nothing about
     * approval, calculation or the order's paid_amount changes: this method
     * still never touches the invoice.
     */
    public function submitManual(array $data): int
    {
        $this->lastSubmitWasDuplicate = false;

        $tenantId  = (int) ($data['tenant_id'] ?? 0);
        $orderId   = (int) ($data['order_id'] ?? 0);
        $studentId = (int) ($data['student_id'] ?? 0);
        $amount    = round((float) ($data['amount'] ?? 0), 2);
        $method    = (string) ($data['method'] ?? '');

        // Advisory lock — serialises concurrent submissions of the same tuple.
        // Key is capped at 64 chars (MySQL limit). Never fatal: if the lock
        // cannot be taken we still run the check, just without the extra
        // serialisation, which is no worse than the previous behaviour.
        $lockKey = substr(
            'natopay_' . $tenantId . '_' . $orderId . '_' . $studentId . '_' . $method . '_' . number_format($amount, 2, '.', ''),
            0,
            64
        );
        $locked = false;
        try {
            $locked = (bool) ($this->db->query('SELECT GET_LOCK(?, 5) AS l', [$lockKey])->getRowArray()['l'] ?? 0);
        } catch (\Throwable $e) {
            log_message('warning', 'submitManual: advisory lock unavailable: ' . $e->getMessage());
        }

        try {
            $existing = $this->findPendingDuplicate($tenantId, $orderId, $studentId, $amount, $method);
            if ($existing) {
                $this->lastSubmitWasDuplicate = true;
                log_message('info', sprintf(
                    'submitManual: duplicate submission blocked (order %d, student %d, $%s via %s) — reusing payment %d',
                    $orderId, $studentId, number_format($amount, 2), $method, (int) $existing['id']
                ));
                return (int) $existing['id'];
            }

            $data['status']       = 'pending_verification';
            $data['paid_at']      = $data['paid_at'] ?? date('Y-m-d H:i:s');
            $data['payment_type'] = $data['payment_type'] ?? 'partial';

            $this->db->table('nato_payments')->insert($data);
            return (int) $this->db->insertID();
        } finally {
            if ($locked) {
                try { $this->db->query('SELECT RELEASE_LOCK(?)', [$lockKey]); } catch (\Throwable $e) { /* lock auto-frees */ }
            }
        }
    }

    // ── Finance verification: list pending submissions ────────────────────

    public function pendingVerifications(int $tenantId, array $filters = []): array
    {
        $b = $this->db->table('nato_payments p')
            ->select('p.*,
                      CONCAT(u.first_name," ",u.last_name) AS student_name, u.student_code AS student_uid,
                      o.bill_id, o.invoice_type, o.payable_amount, o.due_amount,
                      c.name AS class_name,
                      (SELECT COUNT(*) FROM nato_payment_proofs pp WHERE pp.payment_id = p.id) AS proof_count')
            ->join('nato_students u', 'u.id = p.student_id',      'left')
            ->join('nato_orders o',      'o.id = p.order_id',        'left')
            ->join('nato_enrollments e', 'e.id = o.enrollment_id',   'left')
            ->join('nato_classes c',     'c.id = e.class_id',        'left')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'pending_verification');

        if (!empty($filters['search'])) {
            $b->groupStart()
              ->like('u.first_name', $filters['search'])
              ->orLike('u.last_name', $filters['search'])
              ->orLike('o.bill_id', $filters['search'])
              ->orLike('p.transaction_ref', $filters['search'])
              ->groupEnd();
        }
        return $b->orderBy('p.paid_at', 'ASC')->get()->getResultArray();
    }

    /** Count of pending manual payments — for the sidebar badge / dashboard. */
    public function pendingCount(int $tenantId): int
    {
        return $this->db->table('nato_payments')
            ->where('tenant_id', $tenantId)
            ->where('status', 'pending_verification')
            ->countAllResults();
    }

    /** One pending/any payment scoped to a tenant, with order + student context. */
    public function getDetail(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_payments p')
            ->select('p.*,
                      CONCAT(u.first_name," ",u.last_name) AS student_name, u.student_code AS student_uid, u.parent_email AS student_email,
                      o.bill_id, o.invoice_type, o.payable_amount, o.due_amount, o.paid_amount AS order_paid,
                      c.name AS class_name,
                      CONCAT(ab.first_name," ",ab.last_name) AS approved_by_name')
            ->join('nato_students u', 'u.id = p.student_id',    'left')
            ->join('nato_orders o',      'o.id = p.order_id',      'left')
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_classes c',     'c.id = e.class_id',      'left')
            ->join('nato_users ab',      'ab.id = p.approved_by',  'left')
            ->where('p.id', $id)->where('p.tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    // ── Approve a manual payment → settle it against the invoice ──────────

    public function approve(int $id, int $tenantId, int $approverId): ?array
    {
        $p = $this->db->table('nato_payments')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->where('status', 'pending_verification')
            ->get()->getRowArray();
        if (!$p) return null;

        $this->db->table('nato_payments')->where('id', $id)->update([
            'status'      => 'completed',
            'approved_by' => $approverId,
            'approved_at' => date('Y-m-d H:i:s'),
        ]);

        $this->bumpOrderPaid((int) $p['order_id'], (float) $p['amount']);
        return $p;
    }

    // ── Reject a manual payment (reason required) ─────────────────────────

    public function reject(int $id, int $tenantId, int $reviewerId, string $reason): ?array
    {
        $p = $this->db->table('nato_payments')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->where('status', 'pending_verification')
            ->get()->getRowArray();
        if (!$p) return null;

        $this->db->table('nato_payments')->where('id', $id)->update([
            'status'      => 'rejected',
            'approved_by' => $reviewerId,
            'approved_at' => date('Y-m-d H:i:s'),
            'review_note' => $reason,
        ]);
        return $p;
    }

    // ── Request more information (stays pending) ──────────────────────────

    public function requestInfo(int $id, int $tenantId, int $reviewerId, string $message): ?array
    {
        $p = $this->db->table('nato_payments')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->where('status', 'pending_verification')
            ->get()->getRowArray();
        if (!$p) return null;

        $note = trim('[Info requested ' . date('d M Y') . '] ' . $message
            . ($p['review_note'] ? "\n" . $p['review_note'] : ''));
        $this->db->table('nato_payments')->where('id', $id)
            ->update(['review_note' => $note]);
        return $p;
    }

    // ── A student's own submissions (incl. pending / rejected) ────────────

    public function getStudentSubmissions(int $studentId, int $limit = 50): array
    {
        return $this->db->table('nato_payments p')
            ->select('p.id, p.order_id, p.amount, p.payment_type, p.method, p.status, p.paid_at,
                      p.approved_at, p.review_note, p.transaction_ref,
                      o.bill_id, o.invoice_type,
                      (SELECT COUNT(*) FROM nato_payment_proofs pp WHERE pp.payment_id = p.id) AS proof_count')
            ->join('nato_orders o', 'o.id = p.order_id', 'left')
            ->where('p.student_id', $studentId)
            ->orderBy('p.paid_at', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    // ── Log a failed payment attempt (no order mutation) ──────────────────

    public function logFailed(array $data): int
    {
        $data['status']  = 'failed';
        $data['paid_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_payments')->insert($data);
        return (int) $this->db->insertID();
    }

    // ── Refund a completed payment ────────────────────────────────────────

    public function refund(int $paymentId, int $tenantId, ?string $reason = null): bool
    {
        $p = $this->db->table('nato_payments')
            ->where('id', $paymentId)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$p || $p['status'] !== 'completed') return false;

        // Mark the payment as refunded
        $note = trim(($p['notes'] ? $p['notes'] . ' | ' : '') . 'Refunded: ' . ($reason ?: 'no reason given'));
        $this->db->table('nato_payments')->where('id', $paymentId)
            ->update(['status' => 'refunded', 'notes' => $note]);

        // Reverse the amount on the order
        $order = $this->db->table('nato_orders')->where('id', $p['order_id'])->get()->getRowArray();
        if ($order) {
            $newPaid = max(0, (float) $order['paid_amount'] - (float) $p['amount']);
            $newDue  = max(0, round((float) $order['payable_amount'] - $newPaid, 2));
            $status  = $newPaid <= 0 ? 'refunded'
                : ((new InvoiceModel())->computeStatus((float) $order['payable_amount'], $newPaid, $order['due_date']));
            $this->db->table('nato_orders')->where('id', $p['order_id'])
                ->update(['paid_amount' => $newPaid, 'due_amount' => $newDue, 'status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);
        }
        return true;
    }

    // ── Increment order paid_amount + recompute status ────────────────────

    private function bumpOrderPaid(int $orderId, float $amount): void
    {
        $order = $this->db->table('nato_orders')->where('id', $orderId)->get()->getRowArray();
        if (!$order) return;
        $newPaid = (float) $order['paid_amount'] + $amount;
        $newDue  = max(0, round((float) $order['payable_amount'] - $newPaid, 2));
        $status  = (new InvoiceModel())->computeStatus((float) $order['payable_amount'], $newPaid, $order['due_date']);
        $this->db->table('nato_orders')->where('id', $orderId)
            ->update(['paid_amount' => $newPaid, 'due_amount' => $newDue, 'status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);

        // Fulfil a student product purchase once its invoice is fully settled.
        if (($order['invoice_type'] ?? '') === 'product' && $newPaid + 0.001 >= (float) $order['payable_amount']) {
            $this->db->table('nato_product_assignments')
                ->where('order_id', $orderId)->where('fee_collected', 0)
                ->update(['fee_collected' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
        }

        // V3.0.001 timeline instrumentation only — the balance maths above is
        // untouched. Fires strictly on the not-paid → paid edge, so a further
        // payment against an already-settled invoice adds no second row.
        if ($status === 'paid' && ($order['status'] ?? '') !== 'paid') {
            \App\Models\AuditModel::record('invoice_paid', [
                'entity_type' => 'order', 'entity_id' => $orderId,
                'description' => 'Invoice fully settled — $' . number_format((float) $order['payable_amount'], 2) . ' paid.',
            ]);
            // V1.2.000 — same not-paid → paid edge: finance roles get an "invoice settled" burst.
            // Best-effort and dedupe-keyed by order id; never affects the balance maths above.
            (new \App\Services\CelebrationService())->invoiceSettled($orderId, $order);
        }
    }

    // ── List / filters ────────────────────────────────────────────────────

    public function getPayments(int $tenantId, array $filters = [], int $perPage = 0): array
    {
        $this->select('nato_payments.*,
                      CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.dob AS student_dob, u.grade_level AS student_grade,
                      o.bill_id, o.invoice_type,
                      CONCAT(rb.first_name," ",rb.last_name) AS recorded_by_name')
             ->join('nato_students u', 'u.id = nato_payments.student_id',  'left')
             ->join('nato_orders o', 'o.id = nato_payments.order_id',    'left')
             ->join('nato_users rb', 'rb.id = nato_payments.recorded_by','left')
             ->where('nato_payments.tenant_id', $tenantId);

        // V3.1.000 — optional semester scope. A payment inherits its invoice's
        // semester (payment → order → enrollment), so this is the same path the
        // rest of the app uses. Absent from $filters = unfiltered, as before.
        if (!empty($filters['semester_id'])) {
            $this->join('nato_enrollments e', 'e.id = o.enrollment_id')
                 ->where('e.semester_id', (int) $filters['semester_id']);
        }
        if (!empty($filters['status'])) $this->where('nato_payments.status', $filters['status']);
        if (!empty($filters['method'])) $this->where('nato_payments.method', $filters['method']);
        if (!empty($filters['date_from'])) $this->where('nato_payments.paid_at >=', $filters['date_from'] . ' 00:00:00');
        if (!empty($filters['date_to']))   $this->where('nato_payments.paid_at <=', $filters['date_to']   . ' 23:59:59');
        if (!empty($filters['search'])) {
            $this->groupStart()
              ->like('nato_payments.transaction_ref', $filters['search'])
              ->orLike('o.bill_id', $filters['search'])
              ->orLike('u.first_name', $filters['search'])
              ->orLike('u.last_name', $filters['search'])
              ->groupEnd();
        }
        
        $this->orderBy('nato_payments.paid_at', 'DESC');
        
        if ($perPage > 0) {
            return $this->paginate($perPage);
        }
        
        return $this->findAll();
    }

    public function getPayment(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_payments p')
            ->select('p.*, CONCAT(u.first_name," ",u.last_name) AS student_name, o.bill_id')
            ->join('nato_students u', 'u.id = p.student_id', 'left')
            ->join('nato_orders o', 'o.id = p.order_id',   'left')
            ->where('p.id', $id)->where('p.tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    // ── KPI stats ─────────────────────────────────────────────────────────

    /**
     * @param int|null $semesterId V3.1.000 — optional, additive (payment → order →
     *   enrollment). Null (every pre-V3.1.000 caller) returns the same figures as
     *   before under the same keys.
     *
     * Also collapsed from seven separate aggregate queries into two grouped ones.
     * Every pre-existing key keeps its exact former definition; the new keys are
     * extra display KPIs derived from the same rows.
     */
    /**
     * V5.9.624 — the dashboard's "Paid" for All Time: every completed payment
     * except those of ARCHIVED semesters (invoice → enrollment → semester, the
     * same link as every semester filter). Payments with no semester (historical
     * fees, products…) are genuine money received and count.
     * Left joins on primary keys: no payment is dropped or counted twice.
     */
    public function collectedExcludingArchived(int $tenantId): float
    {
        return (float) ($this->db->table('nato_payments p')
            ->select('COALESCE(SUM(p.amount), 0) AS total', false)
            ->join('nato_orders o', 'o.id = p.order_id', 'left')
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_semesters s', 's.id = e.semester_id', 'left')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', \App\Services\MetricRules::COLLECTED_PAYMENT_STATUS)
            ->where("(s.id IS NULL OR s.status <> 'archived')", null, false)
            ->get()->getRow()->total ?? 0);
    }

    public function getStats(int $tenantId, ?int $semesterId = null): array
    {
        $scope = function ($b) use ($tenantId, $semesterId) {
            $b->where('p.tenant_id', $tenantId);
            if ($semesterId) {
                $b->join('nato_orders o', 'o.id = p.order_id')
                  ->join('nato_enrollments e', 'e.id = o.enrollment_id')
                  ->where('e.semester_id', $semesterId);
            }
            return $b;
        };

        $monthStart = date('Y-m-01') . ' 00:00:00';
        $byStatus = $scope($this->db->table('nato_payments p')
            ->select("p.status, COUNT(*) AS cnt, COALESCE(SUM(p.amount),0) AS total,
                      COALESCE(SUM(CASE WHEN p.paid_at >= " . $this->db->escape($monthStart) . " THEN p.amount ELSE 0 END),0) AS month_total"))
            ->groupBy('p.status')->get()->getResultArray();

        $byMethod = $scope($this->db->table('nato_payments p')
            ->select('p.method, COUNT(*) AS cnt'))
            ->where('p.status', 'completed')
            ->groupBy('p.method')->get()->getResultArray();

        $s = ['collected' => 0.0, 'refunded' => 0.0, 'month_collected' => 0.0,
              'transactions' => 0, 'failed' => 0, 'refunds' => 0,
              'pending_verification' => 0, 'avg_payment' => 0.0, 'cash_count' => 0, 'online_count' => 0];

        foreach ($byStatus as $r) {
            switch ($r['status']) {
                case 'completed':
                    $s['collected']       = (float) $r['total'];
                    $s['month_collected'] = (float) $r['month_total'];
                    $s['transactions']    = (int)   $r['cnt'];
                    break;
                case 'refunded':
                    $s['refunded'] = (float) $r['total'];
                    $s['refunds']  = (int)   $r['cnt'];
                    break;
                case 'failed':               $s['failed'] = (int) $r['cnt']; break;
                case 'pending_verification': $s['pending_verification'] = (int) $r['cnt']; break;
            }
        }
        // V5.9.000 — 'completed' already excludes refunded payments (refund() flips
        // the status), so subtracting refunds again double-counted them.
        $s['net']         = $s['collected'];
        $s['avg_payment'] = $s['transactions'] > 0 ? round($s['collected'] / $s['transactions'], 2) : 0.0;

        foreach ($byMethod as $r) {
            if ($r['method'] === 'cash') { $s['cash_count'] += (int) $r['cnt']; }
            if (in_array($r['method'], self::ONLINE_METHODS, true)) { $s['online_count'] += (int) $r['cnt']; }
        }
        return $s;
    }
}
