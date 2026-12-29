<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EnrollmentModel;
use App\Models\ClassManageModel;
use App\Models\ClassModel;
use App\Models\SemesterModel;
use App\Models\InvoiceModel;

class Enrollments extends BaseController
{
    private EnrollmentModel $model;
    private int             $tenantId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model    = new EnrollmentModel();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    // ── Enroll student in one or more classes ────────────────────────────

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $studentId  = (int)  $this->request->getPost('student_id');
        $classIds   = (array) $this->request->getPost('class_ids');
        $semesterId = (int)   $this->request->getPost('semester_id') ?: null;
        $discount   = (float) $this->request->getPost('discount');

        if (!$studentId || empty($classIds)) {
            return redirect()->back()->with('error', 'Select at least one class.');
        }
        if ($err = $this->discountError($discount)) {
            return redirect()->back()->withInput()->with('error', $err);
        }

        // Capture which classes the student was already active in, so we notify
        // ONLY the newly-created enrollments (no enrollment-logic change).
        $db = \Config\Database::connect();
        $activeBefore = array_column($db->table('nato_enrollments')->select('class_id')
            ->where('student_id', $studentId)->where('status', 'active')->get()->getResultArray(), 'class_id');

        $result = $this->model->enrollMany($this->tenantId, $studentId, $classIds, $semesterId, $discount);

        $activeAfter = array_column($db->table('nato_enrollments')->select('class_id')
            ->where('student_id', $studentId)->where('status', 'active')->get()->getResultArray(), 'class_id');
        $newClassIds = array_map('intval', array_values(array_diff($activeAfter, $activeBefore)));

        // Notify student + parent (rich email) and the assigned teacher(s).
        $this->notifyEnrollment($studentId, $newClassIds);

        $msg = '';
        if (!empty($result['enrolled'])) {
            $msg .= 'Enrolled in: ' . implode(', ', $result['enrolled']) . '. ';
        }
        if (!empty($result['skipped'])) {
            $msg .= 'Already enrolled in: ' . implode(', ', $result['skipped']) . '.';
        }

        return redirect()->to(base_url('admin/students/view/' . $studentId))
            ->with('success', $msg ?: 'Enrollment updated.');
    }

    // ── Enroll students INTO a class (from the class view) ───────────────

    public function create(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $classId = (int) $this->request->getGet('class_id');

        // V5.9.603 — opened without a class (the dashboard's "Enroll Student" quick
        // action): show a class picker instead of bouncing to Classes with
        // "Class not found.". Classes = ClassService's current operational list
        // (active + upcoming), in the semester the dashboard has selected.
        if ($classId === 0) {
            $semService = new \App\Services\SemesterService();
            $semesterId = $semService->resolveSelectedId($this->tenantId, $this->request->getGet('semester_id'));
            return view('admin/enrollments/pick_class', [
                'title'              => 'Enroll Student',
                'classes'            => (new \App\Services\ClassService())->getForTenant($this->tenantId, ['semester_id' => (int) ($semesterId ?? 0)]),
                'semesters'          => $semService->selectorOptions($this->tenantId),
                'selectedSemesterId' => $semesterId,
            ]);
        }

        $class   = (new ClassModel())->getDetail($classId, $this->tenantId);
        if (!$class) {
            return redirect()->to(base_url('admin/classes'))->with('error', 'Class not found.');
        }

        // V1.3.004: reuse the roster the class hub already uses. It returns every
        // active student annotated with is_enrolled, plus parent name, attendance,
        // fees due and product count — exactly what the redesigned rows and cards
        // display. No new query and no new enrolment logic.
        $roster = (new ClassManageModel())->rosterForClass($classId, $this->tenantId);

        $enrolledCount = 0;
        foreach ($roster as $r) {
            if (! empty($r['is_enrolled'])) {
                $enrolledCount++;
            }
        }

        // V4.3.000 — the other classes each student is already committed to, so
        // the admin can see that BEFORE enrolling them here. ONE batched query
        // for the whole roster (not one per student); the class being enrolled
        // into is excluded, and both sides are tenant-scoped.
        $otherClasses = (new ClassManageModel())
            ->otherActiveClassesFor(array_column($roster, 'student_id'), $this->tenantId, $classId);
        // V5.7.002 — flag real TIME CLASHES with this class (a shared day and
        // overlapping start/end), so the admin sees conflicts, not just other classes.
        $myDays = array_filter(explode(',', (string) ($class['schedule_day'] ?? '')));
        $myS = $class['start_time'] ?? null; $myE = $class['end_time'] ?? null;
        foreach ($roster as &$r) {
            $r['other_classes'] = $otherClasses[(int) $r['student_id']] ?? [];
            $r['has_clash'] = false;
            foreach ($r['other_classes'] as &$oc) {
                $days = array_filter(explode(',', (string) ($oc['schedule_day'] ?? '')));
                $oc['clash'] = $myDays && $myS && $myE && !empty($oc['start_time']) && !empty($oc['end_time'])
                    && array_intersect($myDays, $days)
                    && $oc['start_time'] < $myE && $myS < $oc['end_time'];
                if ($oc['clash']) { $r['has_clash'] = true; }
            }
            unset($oc);
        }
        unset($r);

        return view('admin/enrollments/create', [
            'title'         => 'Enroll Students',
            'class'         => $class,
            'roster'        => $roster,
            'enrolledCount' => $enrolledCount,
            // V5.7.002 — redesigned screen: teaching team in the header, and the
            // second (context) menu starts closed like the class dashboard.
            'team'          => (new \App\Services\ClassDashboardService())->team($class, $this->tenantId),
            'collapsePanel' => true,
        ]);
    }

    public function storeForClass(): \CodeIgniter\HTTP\ResponseInterface
    {
        $classId    = (int) $this->request->getPost('class_id');
        $studentIds = (array) $this->request->getPost('student_ids');
        $discount   = (float) $this->request->getPost('discount');
        // V5.7.002 — the redesigned enrol screen can give a % OR a fixed $ discount.
        $discType   = \App\Libraries\EnrollmentDiscount::type($this->request->getPost('discount_type'));

        $class = (new ClassModel())->getDetail($classId, $this->tenantId);
        if (!$class) {
            return redirect()->to(base_url('admin/classes'))->with('error', 'Class not found.');
        }
        if (empty($studentIds)) {
            return redirect()->back()->with('error', 'Select at least one student to enroll.');
        }
        if ($err = \App\Libraries\EnrollmentDiscount::error($discount, $discType, (float) $class['class_fee'])) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['ok' => false, 'message' => $err, 'enrolled' => 0, 'skipped' => 0, 'card' => '']);
            }
            return redirect()->back()->with('error', $err);
        }

        $enrolled = 0; $skipped = 0;
        foreach ($studentIds as $sid) {
            $sid = (int) $sid;
            $r = $this->model->enrollMany($this->tenantId, $sid, [$classId], (int) $class['semester_id'] ?: null, $discount, $discType);
            if (!empty($r['enrolled'])) {
                $enrolled++;
                $this->notifyEnrollment($sid, [$classId]);
            } elseif (!empty($r['skipped'])) {
                $skipped++;
            }
        }

        $msg = "Enrolled {$enrolled} student(s)" . ($skipped ? ", {$skipped} already enrolled." : '.');

        // V1.2.006: the mobile card list posts here so it reuses this exact
        // method — same enrolMany() call, same notification, same rules. Only
        // the response shape differs, and the refreshed card is rendered from
        // the shared partial so it cannot drift from the initial render.
        if ($this->request->isAJAX()) {
            $card = '';
            if (count($studentIds) === 1) {
                $sid  = (int) reset($studentIds);
                $rows = (new ClassManageModel())->rosterForClass($classId, $this->tenantId);
                foreach ($rows as $row) {
                    if ((int) $row['student_id'] === $sid) {
                        $card = view('admin/classes/_student_card', ['s' => $row, 'cid' => $classId]);
                        break;
                    }
                }
            }

            return $this->response->setJSON([
                'ok'       => $enrolled > 0,
                'message'  => $msg,
                'enrolled' => $enrolled,
                'skipped'  => $skipped,
                'card'     => $card,
            ]);
        }

        return redirect()->to(base_url('admin/classes/view/' . $classId))->with('success', $msg);
    }

    // ── Update enrollment status ─────────────────────────────────────────

    public function updateStatus(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $status    = $this->request->getPost('status');
        $studentId = (int) $this->request->getPost('student_id');

        $allowed = ['active', 'inactive', 'dropped', 'completed'];
        if (!in_array($status, $allowed)) {
            return redirect()->back()->with('error', 'Invalid status.');
        }

        $this->model->updateStatus($id, $this->tenantId, $status);

        return redirect()->to(base_url('admin/students/view/' . $studentId))
            ->with('success', 'Enrollment status updated to ' . ucfirst($status) . '.');
    }

    // ── Transfer to a different class ────────────────────────────────────

    public function transfer(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $newClassId = (int) $this->request->getPost('new_class_id');
        $studentId  = (int) $this->request->getPost('student_id');

        if (!$newClassId) {
            return redirect()->back()->with('error', 'Select a class to transfer to.');
        }

        // V2.2.002: capture the CURRENT class name BEFORE the transfer mutates
        // nato_enrollments.class_id — afterwards it is unrecoverable, and the old
        // invoice would otherwise be relabelled with the new class (see
        // InvoiceModel::resetClassFeeForEnrollment()'s $historyNote).
        $oldClass = \Config\Database::connect()->table('nato_enrollments e')
            ->select('c.name')
            ->join('nato_classes c', 'c.id = e.class_id', 'left')
            ->where('e.id', $id)->where('e.tenant_id', $this->tenantId)
            ->get()->getRowArray()['name'] ?? null;

        $ok = $this->model->transfer($id, $this->tenantId, $newClassId);

        if (!$ok) {
            return redirect()->to(base_url('admin/students/view/' . $studentId))
                ->with('error', 'Transfer failed — student may already be in that class.');
        }

        // V2.2.002: the enrollment now points at the new class, but its invoice still
        // carries the OLD class's fee. Re-price it through the SAME method the
        // "Reset Class Fee" action uses — no second billing engine, and it keeps that
        // method's safety rules (never touches an invoice that has a payment or a
        // submission awaiting verification).
        // V4.8.000 — a fully/partly PAID invoice used to make this refuse, leaving
        // the invoice billing the old class forever. repriceForClassTransfer()
        // delegates the unpaid cases to the very same reset method (unchanged) and
        // adds one branch: when money is already on the invoice it re-prices
        // payable_amount in place. paid_amount and nato_payments are never written.
        $sync = (new InvoiceModel())->repriceForClassTransfer(
            $this->tenantId,
            $id,
            'Class transfer — student moved out of ' . ($oldClass ?: 'previous class') . '.'
        );

        // V3.0.001: one row per successful transfer, recorded at ENROLLMENT grain
        // because that is what actually moved. The invoice timeline surfaces it
        // through nato_orders.enrollment_id, so both the cancelled and the newly
        // generated invoice show the transfer that caused them — from one row.
        $newClassName = \Config\Database::connect()->table('nato_classes')
            ->select('name')->where('id', $newClassId)->get()->getRowArray()['name'] ?? 'a new class';
        \App\Models\AuditModel::record('class_transferred', [
            'entity_type' => 'enrollment', 'entity_id' => $id,
            'description' => 'Transferred from ' . ($oldClass ?: 'previous class') . ' to ' . $newClassName . '.',
        ]);

        // Notify the student + parent of the class change (in-app + email).
        $this->notifyEnrollment($studentId, [$newClassId], true);

        // Be explicit when the fee could NOT be re-priced, rather than letting the
        // admin believe the new class fee was billed when it wasn't.
        $msg = !empty($sync['deferred'])
            ? 'Student transferred successfully. ' . $sync['msg']
            : ($sync['ok']
            ? 'Student transferred successfully — invoice updated to the new class fee.'
            : 'Student transferred successfully. Invoice NOT re-priced: ' . ($sync['msg'] ?? 'unknown reason'));

        // V4.8.000 — tell the parent ONLY when the transfer actually created a new
        // amount to pay. Guards, in order: the re-pricing succeeded; it changed the
        // payable (equal fees leave `repriced` false); and a balance is genuinely
        // outstanding. A cheaper new class leaves due <= 0 and sends nothing — no
        // refund or credit is invented here, matching the existing rule that an
        // over-paid invoice simply carries a negative due_amount.
        if (!empty($sync['ok']) && !empty($sync['repriced']) && ($sync['due'] ?? 0) > 0) {
            $this->notifyTransferBalance(
                $studentId,
                (string) ($oldClass ?: 'previous class'),
                $newClassName,
                (float) $sync['payable'],
                (float) $sync['paid'],
                (float) $sync['due'],
                (int)   $sync['invoice_id']
            );
        }

        return redirect()->to(base_url('admin/students/view/' . $studentId))
            ->with($sync['ok'] ? 'success' : 'error', $msg);
    }

    /**
     * V4.8.000 — "additional amount due after transfer" notice to student + parent.
     *
     * Reuses the existing stack end to end: EmailTemplate::build() for the layout,
     * Notifier::notifyStudent() for delivery (it writes the in-app row and emails
     * nato_students.parent_email — a student with no parent email simply gets no
     * email, which is that method's existing behaviour), and the existing
     * student/pay/{invoice} route as the payment link. No new email service, no
     * new route, no new notification type.
     */
    private function notifyTransferBalance(
        int $studentId, string $oldClass, string $newClass,
        float $payable, float $paid, float $due, int $invoiceId
    ): void {
        $db  = \Config\Database::connect();
        $stu = $db->table('nato_students')->select('first_name, last_name')
            ->where('id', $studentId)->where('tenant_id', $this->tenantId)
            ->get()->getRowArray();
        if (!$stu) return;

        $name  = trim(($stu['first_name'] ?? '') . ' ' . ($stu['last_name'] ?? '')) ?: 'Your child';
        $brand = \App\Libraries\EmailTemplate::brandFor($this->tenantId);
        $money = fn(float $v) => '$' . number_format($v, 2);

        $title = 'Additional fee due after class transfer';
        $body  = $name . ' has been transferred from ' . $oldClass . ' to ' . $newClass
               . '. New class fee ' . $money($payable) . ', already paid ' . $money($paid)
               . ', remaining due ' . $money($due) . '.';

        $html = \App\Libraries\EmailTemplate::build([
            'school'   => $brand,
            'title'    => $title,
            'greeting' => 'Hi,',
            'intro'    => esc($name) . ' has been transferred from ' . esc($oldClass)
                        . ' to ' . esc($newClass) . '. The fee for the new class is higher, so a'
                        . ' balance is now outstanding. Your previous payment has been kept in full'
                        . ' and applied to the new class.',
            'rows'     => [
                'Previous class'      => esc($oldClass),
                'New class'           => esc($newClass),
                'New class fee'       => $money($payable),
                'Amount already paid' => $money($paid),
                'Remaining due'       => $money($due),
            ],
            'cta'      => ['label' => 'Pay remaining ' . $money($due), 'url' => base_url('student/pay/' . $invoiceId)],
            'note'     => 'Use the button above to pay the remaining balance from the student portal.',
            'preheader' => $body,
        ]);

        (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, $studentId, [
            'type'  => 'payment',
            'title' => $title,
            'body'  => $body,
            'link'  => 'student/pay/' . $invoiceId,
            'icon'  => 'ri-bill-line',
        ], $html);
    }

    /**
     * Enrollment notification (V2.0.011) — reuses the existing Notifier so each
     * dispatch is in-app + branded email (+ future SMS/WhatsApp) in one call:
     *   • Student + Parent — one rich email (notifyStudent emails student & parent
     *     and writes the in-app student_id row). Enriched with class/semester/
     *     teacher/location/schedule/start date/fee/due via EmailTemplate.
     *   • Assigned teacher(s) — a short "new student added" notice (notifyUser).
     * Takes the newly-enrolled CLASS IDS so details + the just-generated invoice
     * are read straight from the source; it does NOT touch enrollment/invoice logic.
     */
    /**
     * "Enrollment email" — the single email builder for both manual enrollment
     * (store/storeForClass, below) and class-assignment during student creation
     * (Admin\Students::store(), which calls this directly — V2.0.025). Reuses
     * EmailTemplate::classSummaryBlock() for the class details; adds a small
     * identity block (Student Name / Student Login ID / Temporary Password) the
     * same way notifyClassInfo() already does. $tempPassword is OPTIONAL and
     * ONLY ever the plaintext password captured at account-creation time (never
     * generated or read from a hashed column here) — omitted whenever empty.
     */
    public function notifyEnrollment(int $studentId, array $classIds, bool $transfer = false, string $tempPassword = '', bool $notifyTeachers = true): void
    {
        $classIds = array_values(array_unique(array_filter(array_map('intval', $classIds))));
        if (!$studentId || !$classIds) return;

        $db  = \Config\Database::connect();
        $in  = implode(',', array_fill(0, count($classIds), '?'));
        $rows = $db->query(
            "SELECT e.id enrollment_id, c.id class_id, c.name class_name, c.schedule_day, c.start_time, c.end_time,
                    c.start_date, c.class_fee, c.teacher_id,
                    sem.name semester_name, l.name location_name,
                    CONCAT(COALESCE(t.first_name,''),' ',COALESCE(t.last_name,'')) teacher_name,
                    o.payable_amount fee, o.due_date
             FROM nato_enrollments e
             JOIN nato_classes c        ON c.id = e.class_id
             LEFT JOIN nato_semesters sem ON sem.id = c.semester_id
             LEFT JOIN nato_locations l   ON l.id = c.location_id
             LEFT JOIN nato_users t       ON t.id = c.teacher_id
             LEFT JOIN nato_orders o      ON o.enrollment_id = e.id AND o.invoice_type = 'class_fee' AND o.status <> 'cancelled'
             WHERE e.student_id = ? AND e.tenant_id = ? AND e.status = 'active' AND c.id IN ($in)",
            array_merge([$studentId, $this->tenantId], $classIds)
        )->getResultArray();
        if (!$rows) return;

        foreach ($rows as &$r) { if ($r['fee'] === null) { $r['fee'] = $r['class_fee']; } }
        unset($r);

        $stu  = $db->table('nato_students')->select('first_name, last_name, student_login_id')->where('id', $studentId)->get()->getRowArray();
        $name = trim(($stu['first_name'] ?? '') . ' ' . ($stu['last_name'] ?? '')) ?: 'The student';
        $brand  = \App\Libraries\EmailTemplate::brandFor($this->tenantId);
        $school = session()->get('tenant_name') ?: ($brand['name'] ?? 'your school');
        $list   = implode(', ', array_column($rows, 'class_name'));

        $title = $transfer ? 'Your class has been updated' : 'You have been enrolled in a class';
        $body  = $transfer
            ? $name . ' has been moved to ' . $list . '.'
            : $name . ' has been enrolled in ' . $list . ' at ' . $school . '.';

        // V2.0.025 — identity block (Student Name / Login ID / optional temp
        // password), same array_filter+esc pattern as notifyClassInfo().
        // V3.3.000 — Student Name + Login ID moved into the standard identity
        // block below (which also states the registered parent email), so they
        // are stated once. Temporary password handling is unchanged.
        $idRows = array_filter([
            'Temporary Password' => $tempPassword !== '' ? esc($tempPassword) : null,
        ]);

        $html = \App\Libraries\EmailTemplate::build([
            'school'    => $brand,
            'title'     => $title,
            'greeting'  => 'Hi,',
            'intro'     => $transfer
                ? esc($name) . '\'s class has been updated. Here are the latest details:'
                : esc($name) . ' has been enrolled. Here are the class details:',
            'rows'      => $idRows,
            'body'      => \App\Libraries\EmailTemplate::classSummaryBlock($rows),
            'cta'       => ['label' => 'View Classes & Fees', 'url' => base_url('student/classes')],
            // No 'identity' key here on purpose: this $html is handed to
            // Notifier::notifyStudent() below, which appends the identity block
            // itself. Adding it here too would render the block twice.
            'note'      => 'Sign in to the portal any time for the full schedule, teacher and fee details.',
            'preheader' => $body,
        ]);

        $notifier = new \App\Libraries\Notifier();

        // Student + Parent (notifyStudent reaches both; parent_email is read from nato_students).
        $notifier->notifyStudent($this->tenantId, $studentId, [
            'type'  => 'enrollment',
            'title' => $title,
            'body'  => $body,
            'link'  => 'student/classes',
            'icon'  => 'ri-graduation-cap-line',
        ], $html);

        // V1.2.000 — celebration for the student + linked parents (burst; a transfer is a toast).
        // Keyed by the new enrollment ids, so re-running this for the same rows queues nothing twice.
        $semesters = array_values(array_unique(array_filter(array_column($rows, 'semester_name'))));
        (new \App\Services\CelebrationService())->enrollmentConfirmed(
            $this->tenantId, $studentId, array_column($rows, 'enrollment_id'), array_column($rows, 'class_name'), $transfer, (string) $school,
            count($semesters) === 1 ? (string) $semesters[0] : null,
            count($rows) === 1 ? (int) $rows[0]['class_id'] : null
        );

        // Assigned teacher(s) — one concise notice per teacher (skip on transfer).
        // V5.9.606 — Copy Center passes $notifyTeachers=false (one notice per copied
        // student would flood the teacher); manual enrollment is unchanged.
        if (!$transfer && $notifyTeachers) {
            $byTeacher = [];
            foreach ($rows as $r) {
                $tid = (int) ($r['teacher_id'] ?? 0);
                if ($tid > 0) { $byTeacher[$tid][] = $r['class_name']; }
            }
            foreach ($byTeacher as $tid => $classNames) {
                $notifier->notifyUser($this->tenantId, $tid, [
                    'type'  => 'class',
                    'title' => 'New student in your class',
                    'body'  => $name . ' has been added to ' . implode(', ', $classNames) . '.',
                    'link'  => 'teacher/dashboard',
                    'icon'  => 'ri-user-add-line',
                ]);
            }
        }
    }

    // ── Update discount ──────────────────────────────────────────────────

    public function updateDiscount(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        // V5.6.000 — % or fixed $, and the unpaid class-fee invoice is re-priced too
        // (same EnrollmentDiscountService as the class hub). The student id for the
        // redirect comes from the tenant-scoped enrollment, not from the form.
        $studentId = (int) (\Config\Database::connect()->table('nato_enrollments')
            ->select('student_id')->where('id', $id)->where('tenant_id', $this->tenantId)
            ->get()->getRowArray()['student_id'] ?? 0);
        if (!$studentId) {
            return redirect()->back()->with('error', 'Enrollment not found.');
        }

        $r = (new \App\Services\EnrollmentDiscountService())->apply(
            $this->tenantId, $id,
            $this->request->getPost('discount'),
            $this->request->getPost('discount_type'),
            // Student 360 always updated only the %, so a form without the checkbox
            // (an older cached page) keeps that behaviour; the new form posts 1 or 0.
            (string) $this->request->getPost('apply_invoice') === '1'
        );

        if (!$r['ok']) {
            return redirect()->back()->withInput()->with('error', $r['msg']);
        }
        return redirect()->to(base_url('admin/students/view/' . $studentId))
            ->with('success', $r['msg']);
    }

    /**
     * V2.0.020A — shared discount validator for every user-facing entry point that
     * creates or updates nato_enrollments.discount (store, storeForClass,
     * updateDiscount). A discount must be 0–100%; anything outside that range is
     * rejected with an error rather than silently saved or clamped, so the admin
     * always knows their input was refused. Internal copy operations (clone,
     * promotion) are untouched — they are not user input boundaries; corrupted
     * legacy values are instead caught defensively by
     * InvoiceModel::generateForEnrollment()'s own clamp.
     */
    private function discountError(float $discount): ?string
    {
        if ($discount < 0 || $discount > 100) {
            return 'Discount must be between 0% and 100%.';
        }
        return null;
    }

    // ── Remove enrollment ────────────────────────────────────────────────

    public function remove(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        // V2.0.015 redirect fix: the Student 360 "Active Classes" remove form does
        // not submit student_id, so the old `(int) getPost('student_id')` was
        // always 0 → redirected to admin/students/view/0 → 404. Resolve the owning
        // student from the enrollment row itself (must be read BEFORE deleting,
        // since the row — and its student_id — won't exist afterward); a posted
        // student_id (if any caller ever sends one) is only a last-resort fallback.
        // Delete logic (removeEnrollment) is unchanged.
        $enrollment = \Config\Database::connect()->table('nato_enrollments')
            ->select('student_id')->where('id', $id)->where('tenant_id', $this->tenantId)
            ->get()->getRowArray();

        if (!$enrollment) {
            return redirect()->back()->with('error', 'Enrollment not found.');
        }
        $studentId = (int) ($enrollment['student_id'] ?? $this->request->getPost('student_id') ?? 0);

        $ok = $this->model->removeEnrollment($id, $this->tenantId);

        if (!$ok) {
            return redirect()->to(base_url('admin/students/view/' . $studentId))
                ->with('error', 'Could not remove the student from the class.');
        }

        return redirect()->to(base_url('admin/students/view/' . $studentId))
            ->with('success', 'Student removed from the class successfully.');
    }
}
