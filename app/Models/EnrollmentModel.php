<?php

namespace App\Models;

use CodeIgniter\Model;

class EnrollmentModel extends Model
{
    protected $table         = 'nato_enrollments';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'enrolled_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'tenant_id', 'student_id', 'class_id', 'semester_id',
        'location_id', 'discount', 'discount_type', 'status', 'enrolled_at',
    ];

    // ── Enroll student in one or more classes ────────────────────────────

    public function enrollMany(int $tenantId, int $studentId, array $classIds, ?int $semesterId, float $discount = 0, string $discountType = 'percent'): array
    {
        $db      = $this->db;
        $results = ['enrolled' => [], 'skipped' => []];

        foreach ($classIds as $classId) {
            $classId = (int) $classId;

            // Skip if already actively enrolled
            $exists = $db->table('nato_enrollments')
                ->where('student_id', $studentId)
                ->where('class_id', $classId)
                ->where('status', 'active')
                ->countAllResults();

            if ($exists) {
                $class = $db->table('nato_classes')->select('name')->where('id', $classId)->get()->getRowArray();
                $results['skipped'][] = $class['name'] ?? "Class #$classId";
                continue;
            }

            // Get location from class. V5.9.614 — the class must be this school's.
            $class = $db->table('nato_classes')->where('id', $classId)->where('tenant_id', $tenantId)->get()->getRowArray();
            if (!$class) continue;

            $db->table('nato_enrollments')->insert([
                'tenant_id'   => $tenantId,
                'student_id'  => $studentId,
                'class_id'    => $classId,
                // V5.9.614 — an enrollment always belongs to its CLASS's semester. The
                // posted semester (the page filter) used to win, filing enrollments —
                // and so their invoices and dashboard counts — under the wrong term.
                'semester_id' => $class['semester_id'] ?: ($semesterId ?: null),
                'location_id' => $class['location_id'],
                'discount'    => $discount,
                // V5.7.002 — % or fixed $ (EnrollmentDiscount); the invoice below reads it.
                'discount_type' => $discount > 0 ? \App\Libraries\EnrollmentDiscount::type($discountType) : 'percent',
                'status'      => 'active',
                'enrolled_at' => date('Y-m-d H:i:s'),
            ]);
            // Enrollment is the source of truth — auto-generate the class-fee invoice.
            (new InvoiceModel())->generateForEnrollment($tenantId, (int) $db->insertID());
            $results['enrolled'][] = $class['name'];
        }

        return $results;
    }

    // ── Change enrollment status ─────────────────────────────────────────

    public function updateStatus(int $enrollmentId, int $tenantId, string $status): bool
    {
        $row = $this->db->table('nato_enrollments')
            ->where('id', $enrollmentId)
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray();

        if (!$row) return false;

        $this->db->table('nato_enrollments')
            ->where('id', $enrollmentId)
            ->update(['status' => $status]);

        return true;
    }

    // ── Transfer student to a different class ────────────────────────────

    public function transfer(int $enrollmentId, int $tenantId, int $newClassId): bool
    {
        $enrollment = $this->db->table('nato_enrollments')
            ->where('id', $enrollmentId)
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray();

        if (!$enrollment) return false;

        $newClass = $this->db->table('nato_classes')
            ->where('id', $newClassId)
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray();

        if (!$newClass) return false;

        // Check new class not already enrolled
        $exists = $this->db->table('nato_enrollments')
            ->where('student_id', $enrollment['student_id'])
            ->where('class_id', $newClassId)
            ->where('status', 'active')
            ->countAllResults();

        if ($exists) return false;

        $this->db->table('nato_enrollments')
            ->where('id', $enrollmentId)
            ->update([
                'class_id'    => $newClassId,
                'semester_id' => $newClass['semester_id'],
                'location_id' => $newClass['location_id'],
                'status'      => 'active',
            ]);

        return true;
    }

    // ── Remove enrollment ────────────────────────────────────────────────

    public function removeEnrollment(int $enrollmentId, int $tenantId): bool
    {
        $row = $this->db->table('nato_enrollments')
            ->where('id', $enrollmentId)
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray();

        if (!$row) return false;

        $this->db->table('nato_enrollments')->where('id', $enrollmentId)->delete();
        return true;
    }

    /**
     * V2.0.015 — Remove a student from ONE class, deleting ONLY the financial
     * records tied to THIS enrollment. New method; does not alter removeEnrollment()
     * or any other existing enrollment/payment/invoice/attendance/clone/promotion/
     * billing logic above.
     *
     * Deletes (in one transaction, child → parent):
     *   nato_payment_proofs  (scoped to this enrollment's orders)
     *   nato_payments        (scoped to this enrollment's orders)
     *   nato_orders          (invoice_type class_fee/cc_fee/late_fee etc. — this
     *                         schema has no separate order/invoice "line items" table)
     *   nato_enrollments     (this class only)
     *
     * Deliberately NEVER touched: nato_students, nato_parent_accounts, any OTHER
     * enrollment (other class/semester), nato_attendance (historical record — kept
     * exactly like every other NATOPERA flow that treats attendance as immutable),
     * nato_product_assignments (FK is ON DELETE SET NULL — a deleted order un-links
     * but the product/costume assignment itself survives, per the "don't delete
     * products" rule), nato_events/event_performers, nato_notifications, the
     * student's portal account.
     *
     * @return array{ok:bool,msg?:string,student_id?:int,orders?:int,payments?:int,proof_paths?:string[]}
     */
    public function removeWithFinancials(int $enrollmentId, int $tenantId, int $classId): array
    {
        $db = $this->db;

        $enrollment = $db->table('nato_enrollments')
            ->where('id', $enrollmentId)->where('tenant_id', $tenantId)->where('class_id', $classId)
            ->get()->getRowArray();
        if (!$enrollment) {
            return ['ok' => false, 'msg' => 'Enrollment not found in this class.'];
        }

        $orderIds = array_column(
            $db->table('nato_orders')->select('id')
                ->where('enrollment_id', $enrollmentId)->where('tenant_id', $tenantId)
                ->get()->getResultArray(),
            'id'
        );
        // Counts for the caller's confirmation message / audit log (pre-delete,
        // since a plain ->delete() call doesn't hand back an affected-row count).
        $paymentCount = $orderIds ? $db->table('nato_payments')->whereIn('order_id', $orderIds)->countAllResults() : 0;
        $paymentIdsForIndex = $orderIds ? array_column($db->table('nato_payments')->select('id')->whereIn('order_id', $orderIds)->get()->getResultArray(), 'id') : [];
        $proofPaths   = $orderIds ? array_column(
            $db->table('nato_payment_proofs')->select('file_path')->whereIn('order_id', $orderIds)->get()->getResultArray(),
            'file_path'
        ) : [];

        $db->transStart();
        if ($orderIds) {
            $db->table('nato_payment_proofs')->whereIn('order_id', $orderIds)->delete();
            $db->table('nato_payments')->whereIn('order_id', $orderIds)->delete();
            $db->table('nato_orders')->whereIn('id', $orderIds)->delete();
        }
        $db->table('nato_enrollments')->where('id', $enrollmentId)->delete();
        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['ok' => false, 'msg' => 'Could not remove the student — the change was rolled back.'];
        }
        // Keep global search (⌘K) in step with the rows just deleted.
        foreach ($orderIds as $oid)   { \App\Services\SearchIndexService::remove('invoice', (int) $oid); }
        foreach ($paymentIdsForIndex as $pid) { \App\Services\SearchIndexService::remove('payment', (int) $pid); }

        return [
            'ok' => true,
            'student_id'  => (int) $enrollment['student_id'],
            'orders'      => count($orderIds),
            'payments'    => $paymentCount,
            'proof_paths' => $proofPaths,
        ];
    }

    /**
     * V2.3.000 — "Delete All Classes & Make Inactive". Withdraws ONE student from
     * EVERY class in this tenant and deactivates the student, WITHOUT deleting the
     * student record and WITHOUT destroying any settled money.
     *
     * Deliberately different from removeWithFinancials() above (which hard-deletes
     * this class's orders/payments): here paid history must survive, so orders are
     * CANCELLED through the existing InvoiceModel::cancel() — the same soft-cancel
     * the Invoices screen uses, which refuses to touch a 'paid' order and writes its
     * own invoice_cancelled audit row.
     *
     * In one transaction:
     *   nato_orders       → status 'cancelled' for this student's unpaid orders
     *                       (pending/overdue/partial). 'paid' is skipped by cancel().
     *   nato_enrollments  → every row for this student in THIS tenant is deleted
     *                       (same "removed from the class" semantics the single-class
     *                       action already uses — the roster lists every enrollment
     *                       regardless of status, so a status flag would not remove
     *                       them from any class page).
     *   nato_students     → status 'inactive' (row itself is never deleted)
     *
     * Never touched: the nato_students row itself, nato_payments, nato_payment_proofs
     * (settled money and its evidence are preserved), nato_attendance, products,
     * events, notifications, the student's portal account, and anything belonging to
     * another tenant — every statement is tenant-scoped.
     *
     * @return array{ok:bool,msg?:string,student_id?:int,student_name?:string,classes?:int,cancelled?:int,kept_paid?:int}
     */
    public function removeFromAllClassesAndDeactivate(int $enrollmentId, int $tenantId, int $classId): array
    {
        $db = $this->db;

        // Entry point is the class roster, so resolve the student the same way the
        // single-class action does: through an enrollment that is proven to belong
        // to this tenant AND this class. A foreign enrollment_id resolves to nothing.
        $enrollment = $db->table('nato_enrollments')
            ->where('id', $enrollmentId)->where('tenant_id', $tenantId)->where('class_id', $classId)
            ->get()->getRowArray();
        if (!$enrollment) {
            return ['ok' => false, 'msg' => 'Enrollment not found in this class.'];
        }

        $studentId = (int) $enrollment['student_id'];

        // Re-verify tenant ownership of the student itself before anything is written.
        $student = $db->table('nato_students')
            ->select('id, first_name, last_name, status')
            ->where('id', $studentId)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$student) {
            return ['ok' => false, 'msg' => 'Student not found in this school.'];
        }

        // Unpaid orders to cancel, and the settled ones we are explicitly keeping.
        $unpaidIds = array_column(
            $db->table('nato_orders')->select('id')
                ->where('tenant_id', $tenantId)->where('student_id', $studentId)
                ->whereIn('status', ['pending', 'overdue', 'partial'])
                ->get()->getResultArray(),
            'id'
        );
        $keptPaid = (int) $db->table('nato_orders')
            ->where('tenant_id', $tenantId)->where('student_id', $studentId)
            ->where('status', 'paid')->countAllResults();

        $classCount = (int) $db->table('nato_enrollments')
            ->where('tenant_id', $tenantId)->where('student_id', $studentId)->countAllResults();

        $db->transStart();

        $invoices  = new InvoiceModel();
        $cancelled = 0;
        foreach ($unpaidIds as $oid) {
            if ($invoices->cancel((int) $oid, $tenantId)) { $cancelled++; }
        }

        $db->table('nato_enrollments')
            ->where('tenant_id', $tenantId)->where('student_id', $studentId)->delete();

        $db->table('nato_students')
            ->where('id', $studentId)->where('tenant_id', $tenantId)
            ->update(['status' => 'inactive']);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['ok' => false, 'msg' => 'Could not remove the student — the change was rolled back.'];
        }

        return [
            'ok'           => true,
            'student_id'   => $studentId,
            'student_name' => trim($student['first_name'] . ' ' . $student['last_name']),
            'classes'      => $classCount,
            'cancelled'    => $cancelled,
            'kept_paid'    => $keptPaid,
        ];
    }

    // ── Update discount ──────────────────────────────────────────────────

    /** V5.6.000: $type 'percent' (default — the only kind before) or 'amount' (fixed $). */
    public function updateDiscount(int $enrollmentId, int $tenantId, float $discount, string $type = 'percent'): bool
    {
        $row = $this->db->table('nato_enrollments')
            ->where('id', $enrollmentId)
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray();

        if (!$row) return false;

        $this->db->table('nato_enrollments')
            ->where('id', $enrollmentId)
            ->update(['discount' => $discount, 'discount_type' => \App\Libraries\EnrollmentDiscount::type($type)]);

        return true;
    }

    // ── Bulk promote / move students from one class to another ───────────
    //
    // mode 'move' : the student's source enrollment is re-pointed to the target.
    // mode 'copy' : a NEW active enrollment is created in the target; the source
    //               enrollment is marked 'completed' when $completeOld is true.
    // Students already actively enrolled in the target are skipped.
    //
    // @return array{promoted:int, skipped:int}
    public function bulkPromote(int $tenantId, array $studentIds, int $fromClassId, int $toClassId, string $mode = 'copy', bool $completeOld = true): array
    {
        $db     = $this->db;
        $target = $db->table('nato_classes')->where('id', $toClassId)->where('tenant_id', $tenantId)->get()->getRowArray();
        $result = ['promoted' => 0, 'skipped' => 0];
        if (!$target || $fromClassId === $toClassId) return $result;

        $now = date('Y-m-d H:i:s');
        foreach ($studentIds as $sid) {
            $sid = (int) $sid;

            // Source enrollment (active) in the from-class
            $src = $db->table('nato_enrollments')
                ->where('tenant_id', $tenantId)->where('student_id', $sid)
                ->where('class_id', $fromClassId)->where('status', 'active')
                ->get()->getRowArray();
            if (!$src) { $result['skipped']++; continue; }

            // Already actively in target?
            $exists = $db->table('nato_enrollments')
                ->where('student_id', $sid)->where('class_id', $toClassId)
                ->where('status', 'active')->countAllResults();
            if ($exists) { $result['skipped']++; continue; }

            if ($mode === 'move') {
                $db->table('nato_enrollments')->where('id', $src['id'])->update([
                    'class_id'    => $toClassId,
                    'semester_id' => $target['semester_id'],
                    'location_id' => $target['location_id'],
                    'status'      => 'active',
                ]);
            } else { // copy
                $db->table('nato_enrollments')->insert([
                    'tenant_id'   => $tenantId,
                    'student_id'  => $sid,
                    'class_id'    => $toClassId,
                    'semester_id' => $target['semester_id'],
                    'location_id' => $target['location_id'],
                    'discount'    => $src['discount'],
                    'discount_type' => $src['discount_type'] ?? 'percent',   // V5.6.000: keep % vs $
                    'status'      => 'active',
                    'enrolled_at' => $now,
                ]);
                // Promotion into a (paid) class is a new enrollment → new invoice.
                (new InvoiceModel())->generateForEnrollment($tenantId, (int) $db->insertID());
                if ($completeOld) {
                    $db->table('nato_enrollments')->where('id', $src['id'])->update(['status' => 'completed']);
                }
            }
            $result['promoted']++;
        }
        return $result;
    }

    // ── Get enrollments for a student ────────────────────────────────────

    public function getForStudent(int $studentId, int $tenantId): array
    {
        return $this->db->table('nato_enrollments e')
            ->select('e.id, e.status, e.enrolled_at, e.discount, e.discount_type,
                      c.id AS class_id, c.name AS class_name, c.class_fee, c.schedule_day, c.start_time, c.end_time,
                      s.name AS semester_name,
                      l.name AS location_name,
                      CONCAT(t.first_name," ",t.last_name) AS teacher_name')
            ->join('nato_classes c',    'c.id = e.class_id',    'left')
            ->join('nato_semesters s',  's.id = e.semester_id', 'left')
            ->join('nato_locations l',  'l.id = e.location_id', 'left')
            ->join('nato_users t',      't.id = c.teacher_id',  'left')
            ->where('e.student_id', $studentId)
            ->where('e.tenant_id', $tenantId)
            ->orderBy("e.status = 'active'", 'DESC', false)
            ->orderBy('e.enrolled_at', 'DESC')
            ->get()->getResultArray();
    }

    // ── Get enrollments for a class ──────────────────────────────────────

    public function getForClass(int $classId, int $tenantId): array
    {
        return $this->db->table('nato_enrollments e')
            ->select('e.id, e.status, e.enrolled_at, e.discount, e.discount_type,
                      u.id AS student_id, CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.student_login_id, u.photo AS avatar, u.student_code AS uid,
                      u.parent_name, u.parent_phone')
            ->join('nato_students u', 'u.id = e.student_id', 'left')
            ->where('e.class_id', $classId)
            ->where('e.tenant_id', $tenantId)
            ->orderBy("e.status = 'active'", 'DESC', false)
            ->orderBy('u.first_name', 'ASC')
            ->get()->getResultArray();
    }
}
