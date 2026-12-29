<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * InvoiceModel — Step 28 Invoice System (nato_orders)
 *
 * Invoices ("orders") belong to a student, optionally linked to an
 * enrollment / class / product. due_amount is a generated column
 * (payable_amount - paid_amount) maintained by MySQL.
 */
class InvoiceModel extends Model
{
    protected $table         = 'nato_orders';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'student_id', 'enrollment_id', 'product_id', 'bill_id',
        'invoice_type', 'payable_amount', 'paid_amount', 'status',
        'due_date', 'notes', 'created_at', 'updated_at',
    ];

    public const TYPES = [
        'class_fee'  => 'Class Fee',
        'cc_fee'     => 'Registration Fee',
        'late_fee'   => 'Late Fee',
        'product'    => 'Product / Costume',
        'membership' => 'Membership',
        'other'      => 'Other',
    ];

    /**
     * Statuses that can carry an outstanding balance. "Outstanding" is then
     * `status IN (these) AND due_amount > 0` — the same status set the School
     * Dashboard's Outstanding KPI has always summed, plus the balance guard so a
     * zero/negative-balance row (a $0 pending invoice, a credit) never counts.
     * paid/cancelled/refunded are excluded by status regardless of balance.
     */
    public const OUTSTANDING_STATUSES = ['pending', 'partial', 'overdue'];

    /** V5.9.000 — "Unpaid Fees" = pending + partial with a balance due (MetricRules). */
    public const UNPAID_STATUSES = \App\Services\MetricRules::UNPAID_STATUSES;

    /**
     * V5.9.000 — semester scope sentinel for invoices with NO semester (no
     * enrollment link, or an enrollment without a semester). Never assigned to a
     * real semester; shown as the "No Semester" group under All Semesters.
     */
    public const NO_SEMESTER = -1;

    // ── List with joins + filters ─────────────────────────────────────────

    public function getInvoices(int $tenantId, array $filters = [], int $perPage = 0): array
    {
        $this->select('nato_orders.*,
                      CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.parent_email AS student_email,
                      u.dob AS student_dob, u.grade_level AS student_grade,
                      c.name AS class_name,
                      c.class_fee AS class_fee, e.discount AS enr_discount, e.discount_type AS enr_discount_type,
                      sem.name AS semester_name, u.student_login_id,
                      (SELECT COUNT(*) FROM nato_payments p WHERE p.order_id = nato_orders.id AND p.status = "pending_verification") AS pending_verify,
                      (SELECT COUNT(*) FROM nato_payments p WHERE p.order_id = nato_orders.id) AS payment_count,
                      (SELECT COUNT(*) FROM nato_payment_proofs pp WHERE pp.order_id = nato_orders.id) AS proof_count')
             ->join('nato_students u', 'u.id = nato_orders.student_id',     'left')
             ->join('nato_enrollments e', 'e.id = nato_orders.enrollment_id',  'left')
             ->join('nato_classes c',     'c.id = e.class_id',       'left')
             ->join('nato_semesters sem', 'sem.id = e.semester_id',  'left')   // V5.7.011 list column
             ->where('nato_orders.tenant_id', $tenantId);

        // V3.1.000 — optional semester scope, via the same enrollment path every
        // other semester-aware query uses (nato_orders has no semester column).
        // Absent from $filters = unfiltered, exactly as before.
        // V5.7.019 — int = one semester, int[] = several (All Active Semesters), empty/null = all.
        if (is_array($filters['semester_id'] ?? null)) {
            $this->whereIn('e.semester_id', array_map('intval', $filters['semester_id']) ?: [0]);
        } elseif ((int) ($filters['semester_id'] ?? 0) === self::NO_SEMESTER) {
            $this->where('e.semester_id IS NULL', null, false);   // V5.9.000 "No Semester" group
        } elseif (!empty($filters['semester_id'])) {
            $this->where('e.semester_id', (int) $filters['semester_id']);
        }
        if (!empty($filters['student_id']))   $this->where('nato_orders.student_id',   $filters['student_id']);
        if ($filters['status'] ?? null) {
            if ($filters['status'] === 'outstanding') {
                // Virtual status (?status=outstanding) — see OUTSTANDING_STATUSES.
                $this->whereIn('nato_orders.status', self::OUTSTANDING_STATUSES)
                     ->where('nato_orders.due_amount >', 0);
            } elseif ($filters['status'] === 'unpaid') {
                // V5.9.000 — virtual status for the dashboard "Unpaid Fees" tile:
                // pending + partial with a balance due (same rule as getStats unpaid_count).
                $this->whereIn('nato_orders.status', self::UNPAID_STATUSES)
                     ->where('nato_orders.due_amount >', 0);
            } elseif ($filters['status'] === 'overdue') {
                // V5.9.000 — an overdue invoice must still owe money (a stale
                // 'overdue' status on a $0 balance is not counted or listed).
                $this->where('nato_orders.status', 'overdue')
                     ->where('nato_orders.due_amount >', 0);
            } else {
                $this->where('nato_orders.status', $filters['status']);
            }
        }
        if (!empty($filters['invoice_type'])) $this->where('nato_orders.invoice_type', $filters['invoice_type']);
        if (!empty($filters['date_from']))    $this->where('nato_orders.created_at >=', $filters['date_from'] . ' 00:00:00');
        if (!empty($filters['date_to']))      $this->where('nato_orders.created_at <=', $filters['date_to']   . ' 23:59:59');
        if (!empty($filters['search'])) {
            $this->groupStart()
              ->like('nato_orders.bill_id', $filters['search'])
              ->orLike('u.first_name', $filters['search'])
              ->orLike('u.last_name', $filters['search'])
              ->groupEnd();
        }

        $this->orderBy('nato_orders.created_at', 'DESC');
        if ($perPage > 0) {
            return $this->paginate($perPage);
        }
        return $this->findAll();
    }

    public function getInvoice(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_orders o')
            ->select('o.*,
                      CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.parent_email AS student_email, u.phone AS student_phone,
                      c.name AS class_name,
                      t.name AS tenant_name,
                      p.name AS product_name')
            ->join('nato_students u', 'u.id = o.student_id',    'left')
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_classes c',     'c.id = e.class_id',      'left')
            ->join('nato_tenants t',     't.id = o.tenant_id',     'left')
            ->join('nato_products p',    'p.id = o.product_id',    'left')
            ->where('o.id', $id)->where('o.tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    // ── Bill number generator ─────────────────────────────────────────────

    /**
     * Highest sequence number issued for a tenant/year, or 0 if none yet.
     *
     * Only strictly well-formed ids count (`INV-YYYY-` followed by digits only),
     * so a hand-edited or imported oddity can never poison the CAST. The
     * SUBSTRING offset is derived from the prefix length rather than hardcoded,
     * so it stays correct if the format ever changes.
     */
    private function maxBillSequence(int $tenantId, string $year): int
    {
        $prefix = 'INV-' . $year . '-';
        $row = $this->db->query(
            'SELECT COALESCE(MAX(CAST(SUBSTRING(bill_id, ?) AS UNSIGNED)), 0) AS max_seq
               FROM nato_orders
              WHERE tenant_id = ? AND bill_id REGEXP ?',
            [strlen($prefix) + 1, $tenantId, '^' . $prefix . '[0-9]+$']
        )->getRowArray();

        return (int) ($row['max_seq'] ?? 0);
    }

    /**
     * Generate the next invoice number: INV-YYYY-00001.
     *
     * V3.5.000 — was `COUNT(*) + 1`, which is not a sequence. Deleting any
     * invoice (deleteIfPending() hard-deletes) dropped the count below the
     * highest number already issued, so the next invoice RE-USED an existing
     * bill number. Live data showed 152 rows but a highest sequence of 157 and
     * only 129 distinct ids — 23 collisions, spanning different students.
     *
     * Now MAX(sequence) + 1, which is immune to deletions, wrapped in the same
     * MySQL advisory-lock pattern proven in PaymentModel::submitManual() so two
     * concurrent creations cannot receive the same number. Each attempt
     * RE-READS the max, so a row inserted by a competing request is picked up.
     *
     * Tenant isolation, the year-based series and the output format are all
     * unchanged. Existing bill numbers are never read for anything but MAX and
     * are never modified.
     */
    public function nextBillId(int $tenantId): string
    {
        $year = date('Y');

        // Serialise concurrent generation for this tenant+year. Never fatal:
        // if the lock is unavailable we still do the max+verify cycle, which is
        // no worse than the previous behaviour.
        $lockKey = substr('natobill_' . $tenantId . '_' . $year, 0, 64);
        $locked  = false;
        try {
            $locked = (bool) ($this->db->query('SELECT GET_LOCK(?, 5) AS l', [$lockKey])->getRowArray()['l'] ?? 0);
        } catch (\Throwable $e) {
            log_message('warning', 'nextBillId: advisory lock unavailable: ' . $e->getMessage());
        }

        try {
            $candidate = '';
            for ($attempt = 1; $attempt <= 5; $attempt++) {
                $candidate = sprintf('INV-%s-%05d', $year, $this->maxBillSequence($tenantId, $year) + 1);

                // Collision check — belt and braces. MAX+1 cannot collide by
                // definition, so this only ever fires if a competing request
                // inserted between the read and here.
                $taken = $this->db->table('nato_orders')
                    ->where('tenant_id', $tenantId)
                    ->where('bill_id', $candidate)
                    ->countAllResults() > 0;

                if (!$taken) {
                    return $candidate;
                }

                log_message('warning', sprintf(
                    'nextBillId: %s already taken (tenant %d, attempt %d) — recomputing',
                    $candidate, $tenantId, $attempt
                ));
                usleep(2000 * $attempt);   // brief backoff, then re-read MAX
            }

            // Exhausted retries — return the last candidate rather than failing
            // the invoice. Logged loudly so it is visible if it ever happens.
            log_message('error', 'nextBillId: exhausted retries for tenant ' . $tenantId . ', returning ' . $candidate);
            return $candidate;
        } finally {
            if ($locked) {
                try { $this->db->query('SELECT RELEASE_LOCK(?)', [$lockKey]); } catch (\Throwable $e) { /* auto-frees */ }
            }
        }
    }

    // ── Create one invoice ────────────────────────────────────────────────

    public function createInvoice(array $data): int
    {
        $payable = (float) ($data['payable_amount'] ?? 0);
        $paid    = (float) ($data['paid_amount'] ?? 0);
        if (!isset($data['due_amount'])) {
            $data['due_amount'] = max(0, round($payable - $paid, 2));
        }
        $data['bill_id']    = $data['bill_id']    ?? $this->nextBillId((int) $data['tenant_id']);
        $data['status']     = $this->computeStatus(
            $payable,
            $paid,
            $data['due_date'] ?? null
        );
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_orders')->insert($data);
        $id = (int) $this->db->insertID();
        if ($id > 0) {
            \App\Services\SearchIndexService::index('invoice', $id);
            // V3.0.001 timeline instrumentation. createInvoice() is the single
            // INSERT choke point for the invoice system, so exactly one row is
            // written per invoice — generateForClass() calling this N times
            // yields N distinct invoices, not N duplicates of one.
            \App\Models\AuditModel::record('invoice_created', [
                'entity_type' => 'order', 'entity_id' => $id,
                'description' => 'Invoice ' . ($data['bill_id'] ?? '#' . $id) . ' created for $'
                    . number_format((float) $payable, 2)
                    . ' (' . str_replace('_', ' ', (string) ($data['invoice_type'] ?? 'other')) . ')',
            ]);
        }
        return $id;
    }

    // ── Bulk-generate class-fee invoices for active enrollments ──────────
    // Returns [created => n, skipped => n]

    public function generateForClass(int $tenantId, int $classId, string $invoiceType, ?string $dueDate): array
    {
        $class = $this->db->table('nato_classes')
            ->where('id', $classId)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$class) return ['created' => 0, 'skipped' => 0];

        $baseAmount = match ($invoiceType) {
            'cc_fee'   => (float) $class['cc_fee'],
            'late_fee' => (float) $class['late_fee'],
            default    => (float) $class['class_fee'],
        };

        $enrollments = $this->db->table('nato_enrollments')
            ->where('class_id', $classId)
            ->where('status', 'active')
            ->get()->getResultArray();

        $created = 0; $skipped = 0; $invoices = [];
        foreach ($enrollments as $e) {
            // Skip if an unsettled invoice of this type already exists for the enrollment
            $exists = $this->db->table('nato_orders')
                ->where('enrollment_id', $e['id'])
                ->where('invoice_type', $invoiceType)
                ->whereIn('status', ['pending', 'partial', 'overdue'])
                ->countAllResults();
            if ($exists > 0) { $skipped++; continue; }

            // Apply per-enrollment discount (percentage). Safety net (V2.0.020A
            // parity): clamp to a valid 0-100% range regardless of what is stored
            // on the enrollment row, so a legacy/corrupted discount can never
            // drive payable_amount negative here either — same protection as
            // generateForEnrollment().
            // V5.6.000: a fixed-$ discount is a discount on the CLASS FEE only — it is
            // not taken off a CC fee or late fee (a % discount still applies to all,
            // exactly as before). One formula: EnrollmentDiscount::payable().
            $dType    = \App\Libraries\EnrollmentDiscount::type($e['discount_type'] ?? null);
            $discount = (float) ($e['discount'] ?? 0);
            if ($dType === \App\Libraries\EnrollmentDiscount::AMOUNT && in_array($invoiceType, ['cc_fee', 'late_fee'], true)) {
                $discount = 0.0;
            }
            $payable  = \App\Libraries\EnrollmentDiscount::payable($baseAmount, $discount, $dType);

            $invId = $this->createInvoice([
                'tenant_id'      => $tenantId,
                'student_id'     => (int) $e['student_id'],
                'enrollment_id'  => (int) $e['id'],
                'invoice_type'   => $invoiceType,
                'payable_amount' => $payable,
                'paid_amount'    => 0,
                'due_date'       => $dueDate,
                'notes'          => \App\Libraries\EnrollmentDiscount::has($discount)
                    ? 'Includes ' . \App\Libraries\EnrollmentDiscount::label($discount, $dType) . ' enrollment discount' : null,
            ]);
            $invoices[] = ['id' => $invId, 'student_id' => (int) $e['student_id'], 'payable' => $payable];
            $created++;
        }
        return ['created' => $created, 'skipped' => $skipped, 'invoices' => $invoices, 'class_name' => $class['name'], 'due_date' => $dueDate];
    }

    // ── Auto-generate the class-fee invoice for ONE enrollment ───────────
    //
    // Enrollment-driven invoicing (the enrollment is the source of truth).
    // Skips when: enrollment is dropped/cancelled, class fee is zero, or a
    // non-cancelled class_fee invoice already exists for this enrollment
    // (duplicate prevention by student+class+semester, encapsulated by the
    // enrollment id). Returns the new invoice id, or null when skipped.
    /** V5.9.614 — true while a copied semester is still in setup review (setup_status = pending). */
    public function semesterInSetup(int $semesterId, int $tenantId): bool
    {
        if ($semesterId < 1) return false;
        $s = $this->db->table('nato_semesters')->select('setup_status')
            ->where('id', $semesterId)->where('tenant_id', $tenantId)->get()->getRowArray();
        return ($s['setup_status'] ?? null) === 'pending';
    }

    public function generateForEnrollment(int $tenantId, int $enrollmentId): ?int
    {
        $e = $this->db->table('nato_enrollments')
            ->where('id', $enrollmentId)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$e || in_array($e['status'], ['cancelled', 'dropped'], true)) return null;

        $class = $this->db->table('nato_classes')
            ->where('id', $e['class_id'])->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$class) return null;

        $base = (float) $class['class_fee'];
        if ($base <= 0) return null;   // zero-fee class → no invoice

        // V5.9.614 — ONE rule for every caller (manual enrollment, promotion,
        // registration approval, fee reset, copy): while the class's semester is in
        // copy-setup review, no invoice is created. Billing runs when the review is
        // complete (SemesterService::completeSetupBilling), at the reviewed fee.
        if ($this->semesterInSetup((int) ($class['semester_id'] ?? 0), $tenantId)) return null;

        // Duplicate prevention — one live class_fee invoice per enrollment.
        $exists = $this->db->table('nato_orders')
            ->where('enrollment_id', $enrollmentId)
            ->where('invoice_type', 'class_fee')
            ->where('status !=', 'cancelled')
            ->countAllResults();
        if ($exists > 0) return null;

        // Safety net (V2.0.020A): clamp to a valid 0–100% range regardless of what
        // is stored on the enrollment row. New writes are now validated at the
        // controller layer, but this protects invoice generation against legacy
        // or corrupted discount values (e.g. copied verbatim by a clone) — a
        // payable_amount can never go negative because of a bad discount.
        // V5.6.000: % or fixed-$ discount through the one shared formula.
        $dType    = \App\Libraries\EnrollmentDiscount::type($e['discount_type'] ?? null);
        $discount = (float) ($e['discount'] ?? 0);
        $payable  = \App\Libraries\EnrollmentDiscount::payable($base, $discount, $dType);

        return $this->createInvoice([
            'tenant_id'      => $tenantId,
            'student_id'     => (int) $e['student_id'],
            'enrollment_id'  => $enrollmentId,
            'invoice_type'   => 'class_fee',
            'payable_amount' => $payable,
            'paid_amount'    => 0,
            'due_date'       => $this->dueDateFor($class),
            'notes'          => \App\Libraries\EnrollmentDiscount::has($discount)
                ? 'Auto-generated on enrollment · ' . \App\Libraries\EnrollmentDiscount::label($discount, $dType) . ' discount'
                : 'Auto-generated on enrollment',
        ]);
    }

    /**
     * "Reset Class Fee" (V2.0.021) — re-price ONE enrollment's class-fee invoice
     * to the class's CURRENT fee/discount. Reuses generateForEnrollment() for the
     * actual calculation + invoice creation — no second billing engine, no
     * duplicated formula.
     *
     * Refuses (returns ok:false) when any payment already exists against the
     * live invoice — completed payments and pending-verification submissions are
     * NEVER modified, deleted, or orphaned. When safe, the old (unpaid) invoice is
     * CANCELLED (status='cancelled' — kept for audit, never deleted) and a fresh
     * one is generated via generateForEnrollment(), which reads the class's
     * CURRENT class_fee and the enrollment's CURRENT discount at call time.
     *
     * @return array{ok:bool, msg?:string, invoice_id?:int}
     */
    /**
     * @param string|null $historyNote V2.2.002 — optional, additive. Recorded on the
     *   CANCELLED invoice so it keeps a permanent record of what it was actually for.
     *   This matters after a class transfer: nato_orders has no class column, so a
     *   invoice's class name is derived at read time through
     *   enrollment_id → nato_enrollments.class_id. Transfer mutates that class_id in
     *   place, which would otherwise retroactively relabel the old cancelled invoice
     *   with the NEW class name. The caller passes the OLD class name (captured before
     *   the transfer) so history stays truthful.
     */
    public function resetClassFeeForEnrollment(int $tenantId, int $enrollmentId, ?string $historyNote = null, bool $deferInSetup = false): array
    {
        $enrollment = $this->db->table('nato_enrollments')
            ->where('id', $enrollmentId)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$enrollment) {
            return ['ok' => false, 'msg' => 'Enrollment not found.'];
        }
        // V5.9.614 — refuse BEFORE cancelling anything: in a semester under setup
        // review no new invoice can be created, so a reset would only cancel.
        $cls = $this->db->table('nato_classes')->select('semester_id')
            ->where('id', (int) $enrollment['class_id'])->where('tenant_id', $tenantId)->get()->getRowArray();
        // $deferInSetup (class transfer only): the unpaid invoice of the class the
        // student LEFT is still cancelled; the new one waits for the setup review.
        $inSetup = $this->semesterInSetup((int) ($cls['semester_id'] ?? 0), $tenantId);
        if ($inSetup && !$deferInSetup) {
            return ['ok' => false, 'msg' => 'This semester is still in setup review — invoices are created when every class is reviewed.'];
        }

        $liveOrder = $this->db->table('nato_orders')
            ->where('enrollment_id', $enrollmentId)->where('invoice_type', 'class_fee')
            ->where('status !=', 'cancelled')
            ->get()->getRowArray();

        if ($liveOrder) {
            if ((float) $liveOrder['paid_amount'] > 0) {
                return ['ok' => false, 'msg' => 'Cannot reset — a payment has already been made for this class fee. Completed payments are never modified or deleted.'];
            }
            $pendingSubmission = $this->db->table('nato_payments')
                ->where('order_id', $liveOrder['id'])->where('status', 'pending_verification')
                ->countAllResults();
            if ($pendingSubmission > 0) {
                return ['ok' => false, 'msg' => 'Cannot reset — a payment submission for this class fee is awaiting verification.'];
            }
        }

        $this->db->transStart();
        if ($liveOrder) {
            // Cancel, never delete — the old (unpaid, unclaimed) invoice stays in
            // history for audit purposes.
            $this->db->table('nato_orders')->where('id', $liveOrder['id'])->update([
                'status'     => 'cancelled',
                'notes'      => trim(($liveOrder['notes'] ? $liveOrder['notes'] . ' | ' : '')
                                . ($historyNote ?: 'Cancelled — class fee reset by admin.')),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            // V3.0.001: ONE row for the old invoice. The enrollment-grain
            // `class_fee_reset` row written by Admin\Classes::resetStudentFee()
            // is a different fact about a different entity and is intentionally
            // left alone — the timeline reads order/enrollment grain separately,
            // so it never renders the same action twice.
            \App\Models\AuditModel::record('invoice_cancelled', [
                'entity_type' => 'order', 'entity_id' => (int) $liveOrder['id'],
                'description' => $historyNote ?: 'Cancelled — class fee reset to the current rate.',
            ]);
        }
        // Duplicate-check inside generateForEnrollment() now sees no live order
        // (the one above was just cancelled, or there never was one), so this
        // creates a fresh invoice at the class's CURRENT fee/discount.
        $newId = $this->generateForEnrollment($tenantId, $enrollmentId);
        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return ['ok' => false, 'msg' => 'Could not reset the class fee — the change was rolled back.'];
        }
        if ($newId === null && $inSetup) {
            return ['ok' => true, 'invoice_id' => null, 'deferred' => true,
                    'msg' => 'The new class is in a semester still in setup review — its invoice is created when every class is reviewed.'];
        }
        if ($newId === null) {
            return ['ok' => false, 'msg' => 'Could not generate a new invoice — this class currently has no fee set.'];
        }

        return ['ok' => true, 'invoice_id' => $newId];
    }

    /**
     * V4.8.000 — CLASS TRANSFER re-pricing.
     *
     * resetClassFeeForEnrollment() protects a paid invoice by REFUSING to touch
     * it, which is right for "Reset Class Fee" (an admin correcting a mistake)
     * but wrong for a transfer: the student genuinely owes the NEW class's fee,
     * so refusing leaves the invoice billing the OLD class forever and Student
     * 360 keeps reporting "fully paid" against a fee that no longer applies.
     *
     * The protection existed to stop payments being destroyed. Re-pricing does
     * not destroy anything: paid_amount is never written, no nato_payments row
     * is touched, and due_amount is a GENERATED column (payable - paid) that
     * re-derives itself. Only payable_amount and the recomputed status change.
     *
     *   Class A 400, paid 400  →  transfer to Class B 1000
     *   payable 400 → 1000 · paid 400 (untouched) · due 600 · status partial
     *
     * Cases that reset already handles correctly are DELEGATED unchanged, so
     * this adds a branch rather than a second billing engine:
     *   • no live invoice          → generate one at the new fee
     *   • live invoice, nothing paid → cancel + regenerate (existing behaviour)
     *   • live invoice WITH money on it → re-price in place (the new path)
     *
     * @return array{ok:bool, msg?:string, invoice_id?:int, repriced?:bool,
     *               old_payable?:float, payable?:float, paid?:float,
     *               due?:float, status?:string}
     */
    public function repriceForClassTransfer(int $tenantId, int $enrollmentId, ?string $historyNote = null): array
    {
        $enrollment = $this->db->table('nato_enrollments')
            ->where('id', $enrollmentId)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$enrollment) {
            return ['ok' => false, 'msg' => 'Enrollment not found.'];
        }

        $liveOrder = $this->db->table('nato_orders')
            ->where('enrollment_id', $enrollmentId)
            ->where('tenant_id', $tenantId)
            ->where('invoice_type', 'class_fee')
            ->where('status !=', 'cancelled')
            ->get()->getRowArray();

        $pendingSubmission = $liveOrder
            ? $this->db->table('nato_payments')
                ->where('order_id', $liveOrder['id'])->where('status', 'pending_verification')
                ->countAllResults()
            : 0;

        // Nothing claimed against this invoice → the existing reset path is
        // already correct and is left in charge, byte for byte.
        if (!$liveOrder || ((float) $liveOrder['paid_amount'] <= 0 && $pendingSubmission === 0)) {
            $res = $this->resetClassFeeForEnrollment($tenantId, $enrollmentId, $historyNote, true);
            $res['repriced'] = false;
            return $res;
        }

        // ── Re-price in place ────────────────────────────────────────────────
        // Tenant-scoped class lookup: the fee can only ever come from a class
        // belonging to the same tenant as the enrollment.
        $class = $this->db->table('nato_classes')
            ->where('id', $enrollment['class_id'])->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$class) {
            return ['ok' => false, 'msg' => 'New class not found for this school.'];
        }

        $base = (float) $class['class_fee'];
        if ($base <= 0) {
            return ['ok' => false, 'msg' => 'The new class has no fee set — invoice left unchanged.'];
        }

        // Same discount formula as generateForEnrollment()/syncClassFeeForClass().
        $dType    = \App\Libraries\EnrollmentDiscount::type($enrollment['discount_type'] ?? null);
        $discount = (float) ($enrollment['discount'] ?? 0);
        $payable  = \App\Libraries\EnrollmentDiscount::payable($base, $discount, $dType);
        $paid     = (float) $liveOrder['paid_amount'];
        $oldPay   = (float) $liveOrder['payable_amount'];

        if (abs($payable - $oldPay) < 0.005) {
            // Same fee → nothing to change. Reported so the caller can stay quiet.
            return ['ok' => true, 'invoice_id' => (int) $liveOrder['id'], 'repriced' => false,
                    'old_payable' => $oldPay, 'payable' => $payable, 'paid' => $paid,
                    'due' => round($oldPay - $paid, 2), 'status' => $liveOrder['status']];
        }

        $status = $this->computeStatus($payable, $paid, $liveOrder['due_date']);

        // paid_amount is deliberately absent from this update: the payment and
        // its history are never rewritten. due_amount is generated and follows.
        $this->db->table('nato_orders')->where('id', $liveOrder['id'])->update([
            'payable_amount' => $payable,
            'status'         => $status,
            'notes'          => trim((($liveOrder['notes'] ?? '') ? $liveOrder['notes'] . ' | ' : '')
                                . ($historyNote ?: 'Re-priced on class transfer.')),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        \App\Models\AuditModel::record('invoice_fee_synced', [
            'entity_type' => 'order', 'entity_id' => (int) $liveOrder['id'],
            'description' => 'Class transfer — invoice re-priced from $' . number_format($oldPay, 2)
                . ' to $' . number_format($payable, 2)
                . ' (paid $' . number_format($paid, 2) . ' preserved)'
                . (\App\Libraries\EnrollmentDiscount::has($discount) ? ' after ' . \App\Libraries\EnrollmentDiscount::label($discount, $dType) . ' discount' : '') . '.',
        ]);

        return [
            'ok' => true, 'invoice_id' => (int) $liveOrder['id'], 'repriced' => true,
            'old_payable' => $oldPay, 'payable' => $payable, 'paid' => $paid,
            'due' => round($payable - $paid, 2), 'status' => $status,
        ];
    }

    /**
     * Class Fee Sync (V2.0.027) — when an admin edits a class's fee on
     * Admin\Classes::update(), only nato_classes.class_fee was being changed;
     * every already-generated invoice kept its old payable_amount forever,
     * so Class Manage → Fee Status, Student 360 → Payment Summary, invoice
     * listings, and reminder emails (all of which read live nato_orders rows,
     * never nato_classes.class_fee — see InvoiceModel class docblock) kept
     * showing the stale fee.
     *
     * Re-prices every LIVE, fully-unpaid class_fee invoice for the class's
     * enrollments to the new fee, preserving each enrollment's discount (same
     * formula as generateForClass()/generateForEnrollment()). Only rows with
     * status IN ('pending','overdue') are touched: computeStatus() guarantees
     * those always have paid_amount = 0 (any paid_amount > 0 is 'partial' or
     * 'paid'), so paid/partial/cancelled/refunded invoices, payments, and
     * payment history are never touched by this — only payable_amount and the
     * recomputed status change; due_amount is a generated column and updates
     * itself.
     *
     * @return int number of invoices updated
     */
    public function syncClassFeeForClass(int $tenantId, int $classId, float $newFee): int
    {
        $rows = $this->db->table('nato_orders o')
            ->select('o.id, o.due_date, e.discount, e.discount_type')
            ->join('nato_enrollments e', 'e.id = o.enrollment_id')
            ->where('e.class_id', $classId)
            ->where('o.tenant_id', $tenantId)
            ->where('o.invoice_type', 'class_fee')
            ->where('o.paid_amount', 0)
            ->whereIn('o.status', ['pending', 'overdue'])
            ->get()->getResultArray();

        $updated = 0;
        foreach ($rows as $r) {
            $dType    = \App\Libraries\EnrollmentDiscount::type($r['discount_type'] ?? null);
            $discount = (float) ($r['discount'] ?? 0);
            $payable  = \App\Libraries\EnrollmentDiscount::payable($newFee, $discount, $dType);
            $status   = $this->computeStatus($payable, 0.0, $r['due_date']);
            $this->db->table('nato_orders')->where('id', $r['id'])->update([
                'payable_amount' => $payable,
                'status'         => $status,
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
            // V3.0.001: one row per invoice ACTUALLY re-priced (the loop only
            // reaches here for rows the WHERE already matched), so a class-wide
            // sync produces one event per affected invoice — never two for one.
            \App\Models\AuditModel::record('invoice_fee_synced', [
                'entity_type' => 'order', 'entity_id' => (int) $r['id'],
                'description' => 'Class fee change applied — invoice re-priced to $'
                    . number_format($payable, 2) . (\App\Libraries\EnrollmentDiscount::has($discount) ? ' (after ' . \App\Libraries\EnrollmentDiscount::label($discount, $dType) . ' discount)' : ''),
            ]);
            $updated++;
        }
        return $updated;
    }

    /** Next due date from the class fee_due_day (this month, or next if past). */
    private function dueDateFor(array $class): ?string
    {
        $day = (int) ($class['fee_due_day'] ?? 0);
        if ($day < 1 || $day > 28) return null;
        $due = new \DateTime(date('Y-m-') . sprintf('%02d', $day));
        if ($due < new \DateTime('today')) $due->modify('+1 month');
        return $due->format('Y-m-d');
    }

    // ── Status helpers ────────────────────────────────────────────────────

    public function computeStatus(float $payable, float $paid, ?string $dueDate): string
    {
        if ($paid >= $payable && $payable > 0) return 'paid';
        if ($paid > 0)                          return 'partial';
        if ($dueDate && $dueDate < date('Y-m-d')) return 'overdue';
        return 'pending';
    }

    /** Recalculate status from current paid_amount (called after a payment). */
    public function refreshStatus(int $id): void
    {
        $o = $this->db->table('nato_orders')->where('id', $id)->get()->getRowArray();
        if (!$o) return;
        $status = $this->computeStatus((float) $o['payable_amount'], (float) $o['paid_amount'], $o['due_date']);
        $this->db->table('nato_orders')->where('id', $id)
            ->update(['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);

        // V3.0.001: fires ONLY on the not-paid → paid edge, so repeated calls on
        // an already-paid invoice add nothing.
        if ($status === 'paid' && $o['status'] !== 'paid') {
            \App\Models\AuditModel::record('invoice_paid', [
                'entity_type' => 'order', 'entity_id' => $id,
                'description' => 'Invoice fully settled — $' . number_format((float) $o['payable_amount'], 2) . ' paid.',
            ]);
        }
    }

    /** Flag all unpaid past-due invoices as overdue. Returns count updated. */
    public function markOverdue(int $tenantId): int
    {
        // V3.0.001: the id list is read first PURELY so each transition can be
        // recorded individually. The UPDATE below is byte-for-byte the same rule
        // and produces the same outcome/return value as before — no behaviour
        // change, only instrumentation. Because the WHERE excludes rows already
        // 'overdue', an invoice can make this transition only once.
        $ids = array_column($this->db->table('nato_orders')
            ->select('id')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'partial'])
            ->where('due_date <', date('Y-m-d'))
            ->where('due_date IS NOT NULL', null, false)
            ->get()->getResultArray(), 'id');

        $this->db->table('nato_orders')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'partial'])
            ->where('due_date <', date('Y-m-d'))
            ->where('due_date IS NOT NULL', null, false)
            ->update(['status' => 'overdue', 'updated_at' => date('Y-m-d H:i:s')]);
        $affected = $this->db->affectedRows();

        foreach ($ids as $oid) {
            \App\Models\AuditModel::record('invoice_overdue', [
                'entity_type' => 'order', 'entity_id' => (int) $oid,
                'description' => 'Invoice passed its due date and was marked overdue.',
            ]);
        }
        return $affected;
    }

    public function cancel(int $id, int $tenantId): bool
    {
        $o = $this->db->table('nato_orders')->where('id', $id)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$o || $o['status'] === 'paid') return false;
        $ok = $this->db->table('nato_orders')->where('id', $id)
            ->update(['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')]);

        // V3.0.001: only when it actually transitioned INTO cancelled, so calling
        // cancel() twice can never write two history rows. This path is disjoint
        // from resetClassFeeForEnrollment(), which cancels by direct UPDATE and
        // records its own row — the two can never both fire for one action.
        if ($ok && $o['status'] !== 'cancelled') {
            \App\Models\AuditModel::record('invoice_cancelled', [
                'entity_type' => 'order', 'entity_id' => $id,
                'description' => 'Invoice ' . ($o['bill_id'] ?: '#' . $id) . ' cancelled (was '
                    . $o['status'] . ', $' . number_format((float) $o['due_amount'], 2) . ' outstanding)',
            ]);
        }
        return $ok;
    }

    /**
     * "Delete Pending Invoice" (V2.0.021) — hard-deletes ONE nato_orders row,
     * but ONLY when it has never received any payment. Unlike cancel() (which
     * soft-cancels any unpaid order, paid or not, for audit history), this
     * permanently removes the row — so the safety checks are intentionally
     * stricter and re-verified here regardless of what the UI already filtered
     * on, since this is a destructive, unrecoverable action.
     *
     * Deletes ONLY the nato_orders row. Never touches nato_students,
     * nato_enrollments, nato_classes, nato_payments, nato_payment_proofs,
     * attendance, products, notifications, or events.
     *
     * @return array{ok:bool, msg:string}
     */
    public function deleteIfPending(int $id, int $tenantId): array
    {
        $o = $this->db->table('nato_orders')->where('id', $id)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$o) {
            return ['ok' => false, 'msg' => 'Invoice not found.'];
        }
        if ($o['invoice_type'] !== 'class_fee') {
            return ['ok' => false, 'msg' => 'Only class fee invoices can be deleted this way.'];
        }
        if ($o['status'] !== 'pending') {
            return ['ok' => false, 'msg' => 'Only pending invoices can be deleted — this invoice is ' . $o['status'] . '.'];
        }
        if ((float) $o['paid_amount'] > 0) {
            return ['ok' => false, 'msg' => 'Cannot delete — a payment has already been made for this invoice.'];
        }
        if ($this->db->table('nato_payments')->where('order_id', $id)->countAllResults() > 0) {
            return ['ok' => false, 'msg' => 'Cannot delete — payment history exists for this invoice.'];
        }
        if ($this->db->table('nato_payment_proofs')->where('order_id', $id)->countAllResults() > 0) {
            return ['ok' => false, 'msg' => 'Cannot delete — a payment proof exists for this invoice.'];
        }

        $this->db->table('nato_orders')->where('id', $id)->delete();
        // Keep global search (⌘K) in step: a deleted invoice must not stay findable (it 404s).
        \App\Services\SearchIndexService::remove('invoice', $id);
        return ['ok' => true, 'msg' => 'Invoice deleted.'];
    }

    // ── KPI stats ─────────────────────────────────────────────────────────

    /**
     * @param int|null $semesterId V3.1.000 — optional, additive. Scopes via the
     *   enrollment path. Null (every pre-V3.1.000 caller) is byte-identical to
     *   before. The six original keys keep their exact former meaning; the new
     *   keys are additional aggregates over the SAME grouped rows — no extra
     *   query and no change to how any existing figure is computed.
     */
    public function getStats(int $tenantId, int|array|null $semesterId = null): array
    {
        $b = $this->db->table('nato_orders o')
            ->select('o.status, COUNT(*) AS cnt, SUM(o.payable_amount) AS billed, SUM(o.paid_amount) AS collected, SUM(o.due_amount) AS due,
                      SUM(o.due_amount > 0) AS open_cnt, SUM(CASE WHEN o.due_amount > 0 THEN o.due_amount ELSE 0 END) AS open_due,
                      SUM(' . self::paymentsOnOrderSql('o') . ') AS received')
            ->where('o.tenant_id', $tenantId);
        $this->scopeSemester($b, $semesterId);
        $rows = $b->groupBy('o.status')->get()->getResultArray();

        $stats = [
            'total_invoices' => 0,
            'total_billed'   => 0.0,
            'total_collected'=> 0.0,
            'total_due'      => 0.0,
            'overdue_count'  => 0,
            'overdue_amount' => 0.0,
            // V3.1.000 additions (display KPIs only)
            'paid_count'     => 0,
            'pending_count'  => 0,
            'collection_rate'=> 0.0,
            // V5.7.016 — per-status counts so each KPI tile shows exactly what
            // its ?status= list shows (existing keys above are unchanged).
            'all_count'      => 0,   // every invoice incl. cancelled/refunded = "All statuses" list
            'by_status'      => [],  // status => count
            // V5.9.000 — MetricRules: money received = completed payment
            // transactions (never invoice paid_amount). invoice_paid keeps the
            // invoice-side figure for reconciliation only.
            'payments_received' => 0.0,   // completed payments on billed (non-cancelled) invoices
            'invoice_paid'      => 0.0,   // SUM(paid_amount) on billed invoices — NOT money received
            'unpaid_count'      => 0,     // pending + partial with a balance (Unpaid Fees)
            'unpaid_amount'     => 0.0,
        ];
        foreach ($rows as $r) {
            $stats['all_count'] += (int) $r['cnt'];
            $stats['by_status'][$r['status']] = (int) $r['cnt'];
            if (in_array($r['status'], ['cancelled', 'refunded'])) continue;
            $stats['total_invoices'] += (int)   $r['cnt'];
            $stats['total_billed']   += (float) $r['billed'];
            $stats['invoice_paid']   += (float) $r['collected'];
            $stats['payments_received'] += (float) $r['received'];
            $stats['total_due']      += (float) $r['due'];
            if ($r['status'] === 'overdue') {
                // V5.9.000 — only overdue invoices that still owe money (same as ?status=overdue).
                $stats['overdue_count']  = (int)   $r['open_cnt'];
                $stats['overdue_amount'] = (float) $r['open_due'];
            }
            if ($r['status'] === 'paid')                             { $stats['paid_count']    += (int) $r['cnt']; }
            if (in_array($r['status'], ['pending', 'partial'], true)) { $stats['pending_count'] += (int) $r['cnt']; }
            if (in_array($r['status'], self::UNPAID_STATUSES, true)) {
                $stats['unpaid_count']  += (int)   $r['open_cnt'];
                $stats['unpaid_amount'] += (float) $r['open_due'];
            }
        }
        // V5.9.000 — Collected = recorded payment transactions (MetricRules #2).
        $stats['total_collected'] = round($stats['payments_received'], 2);
        $stats['collection_rate'] = $stats['total_billed'] > 0
            ? round($stats['payments_received'] / $stats['total_billed'] * 100, 1) : 0.0;

        return $stats;
    }

    /**
     * V5.9.503 — the per-status rows getStats() aggregates (same SELECT, same
     * tenant + semester scope), for the Collection Rate logic page. Each row:
     * status, cnt, billed, received (completed payments), open_due. Cancelled /
     * refunded rows are returned too; the caller marks them "not billed" exactly
     * as getStats() skips them. Read-only.
     */
    public function getStatusBreakdown(int $tenantId, int|array|null $semesterId = null): array
    {
        $b = $this->db->table('nato_orders o')
            ->select('o.status, COUNT(*) AS cnt, SUM(o.payable_amount) AS billed,
                      SUM(CASE WHEN o.due_amount > 0 THEN o.due_amount ELSE 0 END) AS open_due,
                      SUM(' . self::paymentsOnOrderSql('o') . ') AS received')
            ->where('o.tenant_id', $tenantId);
        $this->scopeSemester($b, $semesterId);
        return $b->groupBy('o.status')->get()->getResultArray();
    }

    /** Students with an outstanding balance + contact info — for bulk reminders. */
    /**
     * Active students with a balance due (one row each: summed due + invoice
     * count) — the recipient list for bulk payment reminders.
     * V3.4.000 — optional $semesterId limits it to that term's invoices through
     * the same enrollment join getOutstandingTotals()/getInvoices() use, so the
     * Invoices page reminds exactly the students whose invoices it is showing.
     * null keeps the original whole-school behaviour (admin/reminders).
     */
    public function getOutstandingStudents(int $tenantId, int|array|null $semesterId = null, ?array $statuses = null): array
    {
        $b = $this->db->table('nato_orders o')
            ->select('o.student_id,
                      CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.parent_email,
                      SUM(o.due_amount) AS due, COUNT(*) AS invoices')
            ->join('nato_students u', 'u.id = o.student_id', 'left')
            ->where('o.tenant_id', $tenantId)
            // V5.7.018 — every student who owes money is reminded, active or not
            // (was: active only), using exactly the Outstanding list's definition
            // (status pending/partial/overdue AND a balance due), so the reminder
            // count always equals the students shown in that list.
            ->where('u.id IS NOT NULL')
            ->whereIn('o.status', self::outstandingSubset($statuses))
            ->where('o.due_amount >', 0);
        $this->scopeSemester($b, $semesterId);
        return $b->groupBy('o.student_id')
            ->having('due >', 0)
            ->orderBy('due', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Outstanding count + amount for a tenant (optionally one semester), using
     * exactly the definition getInvoices() applies for ?status=outstanding.
     * The School Dashboard's Outstanding KPI and the Outstanding invoice list
     * both read from here, so the number and the list cannot drift apart.
     */
    public function getOutstandingTotals(int $tenantId, int|array|null $semesterId = null): array
    {
        $b = $this->db->table('nato_orders o')
            ->select('COUNT(*) AS cnt, COUNT(DISTINCT o.student_id) AS students, COALESCE(SUM(o.due_amount), 0) AS amount,
                      COALESCE(SUM(o.payable_amount), 0) AS billed, COALESCE(SUM(o.paid_amount), 0) AS paid')
            ->where('o.tenant_id', $tenantId)
            ->whereIn('o.status', self::OUTSTANDING_STATUSES)
            ->where('o.due_amount >', 0);
        $this->scopeSemester($b, $semesterId);
        $row = $b->get()->getRowArray();
        return ['count' => (int) ($row['cnt'] ?? 0), 'amount' => (float) ($row['amount'] ?? 0),
                'students' => (int) ($row['students'] ?? 0),
                // V5.7.019 — billed / paid ON THE OUTSTANDING INVOICES (never the balance)
                'billed' => (float) ($row['billed'] ?? 0), 'paid' => (float) ($row['paid'] ?? 0)];
    }

    /**
     * V5.7.019 — one line per outstanding invoice for a set of students, in the
     * same scope + definition as getOutstandingStudents(). Used to list the
     * invoices inside each student's payment reminder.
     *
     * @return array<int, string[]> student_id => ["INV-… · Class — $X due", …]
     */
    public function getOutstandingLines(int $tenantId, int|array|null $semesterId = null, ?array $statuses = null): array
    {
        $b = $this->db->table('nato_orders o')
            ->select('o.student_id, o.bill_id, o.id, o.invoice_type, o.due_amount, c.name AS class_name')
            ->where('o.tenant_id', $tenantId)
            ->whereIn('o.status', self::outstandingSubset($statuses))
            ->where('o.due_amount >', 0)
            ->where('o.student_id IS NOT NULL');
        if (!$this->scopeSemester($b, $semesterId)) {
            $b->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left');
        }
        $b->join('nato_classes c', 'c.id = e.class_id', 'left');
        $out = [];
        foreach ($b->orderBy('o.created_at', 'ASC')->get()->getResultArray() as $r) {
            $what = $r['class_name'] ?: (self::TYPES[$r['invoice_type']] ?? ucwords(str_replace('_', ' ', (string) $r['invoice_type'])));
            $out[(int) $r['student_id']][] = ($r['bill_id'] ?: '#' . $r['id']) . ' · ' . $what
                . ' — $' . number_format((float) $r['due_amount'], 2) . ' due';
        }
        return $out;
    }

    /**
     * V5.7.021 — which unpaid statuses a reminder covers. null = all of
     * OUTSTANDING_STATUSES (Outstanding / All statuses list); ['pending'] etc.
     * = only that status (the list is filtered to it); anything outside
     * OUTSTANDING_STATUSES (paid, cancelled…) matches nothing — no one owes on those.
     */
    private static function outstandingSubset(?array $statuses): array
    {
        if ($statuses === null) {
            return self::OUTSTANDING_STATUSES;
        }
        return array_values(array_intersect(self::OUTSTANDING_STATUSES, $statuses)) ?: ['__none__'];
    }

    /**
     * V5.7.019 — the ONE semester scope for invoice aggregates (o = nato_orders):
     * via nato_orders.enrollment_id → nato_enrollments.semester_id.
     * null = no filter; int = that semester; int[] = any of them (All Active
     * Semesters — an empty list matches nothing).
     */
    private function scopeSemester($b, int|array|null $semesterId): bool
    {
        if ($semesterId === null || $semesterId === 0) {
            return false;   // no filter, no join
        }
        if ($semesterId === self::NO_SEMESTER) {
            // V5.9.000 — the "No Semester" group: no enrollment, or one without a semester.
            $b->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')->where('e.semester_id IS NULL', null, false);
            return true;
        }
        $b->join('nato_enrollments e', 'e.id = o.enrollment_id');
        if (is_array($semesterId)) {
            $b->whereIn('e.semester_id', array_map('intval', $semesterId) ?: [0]);
        } else {
            $b->where('e.semester_id', $semesterId);
        }
        return true;
    }

    /**
     * V5.9.000 — SQL for the money actually received on one invoice: the sum of
     * its COMPLETED payment transactions (MetricRules #2). $alias = orders alias.
     */
    public static function paymentsOnOrderSql(string $alias = 'o'): string
    {
        return "(SELECT COALESCE(SUM(pp.amount),0) FROM nato_payments pp WHERE pp.order_id = {$alias}.id AND pp.status = 'completed')";
    }

    // ── Dropdown helpers ──────────────────────────────────────────────────

    public function getStudentsForSelect(int $tenantId): array
    {
        return $this->db->table('nato_students')
            ->select('id, CONCAT(first_name," ",last_name) AS name, student_login_id')
            ->where('tenant_id', $tenantId)->where('status', 'active')
            ->orderBy('first_name', 'ASC')
            ->get()->getResultArray();
    }

    public function getClassesForSelect(int $tenantId): array
    {
        return $this->db->table('nato_classes')
            ->select('id, name, class_fee, cc_fee, late_fee, fee_due_day')
            ->where('tenant_id', $tenantId)->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }

    public function getEnrollmentsForStudent(int $studentId): array
    {
        return $this->db->table('nato_enrollments e')
            ->select('e.id, e.discount, e.discount_type, c.name AS class_name, c.class_fee')
            ->join('nato_classes c', 'c.id = e.class_id', 'left')
            ->where('e.student_id', $studentId)->where('e.status', 'active')
            ->get()->getResultArray();
    }
}
