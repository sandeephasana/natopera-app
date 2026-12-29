<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * NATOPERA V2.0.020A — one-time data repair for corrupted discount/payable data.
 *
 * Finds every nato_enrollments row with discount outside 0–100%, and every
 * nato_orders row with a negative payable_amount (the two symptoms traced in
 * the V2.0.020 investigation — see project_billing_automation_review memory).
 *
 * DEFAULT (no flags): REPORT ONLY. Prints every affected row — no data is
 * touched. This is safe to run anytime, including in production, to see the
 * current extent of the problem.
 *
 * Usage:
 *   php spark billing:discount-repair                → report only (default, safe)
 *   php spark billing:discount-repair --repair        → after the report, asks for
 *                                                        typed confirmation, then:
 *       1) clamps each bad nato_enrollments.discount to [0,100]
 *       2) cancels the corrupted order (status='cancelled' — never deleted, so
 *          the bad figure stays visible/auditable in history)
 *       3) calls the EXISTING InvoiceModel::generateForEnrollment() to create a
 *          fresh, correct invoice using the now-clamped discount — no new
 *          invoice-generation logic; fully reuses the already-fixed method.
 *   php spark billing:discount-repair --repair --yes   → skip the confirmation
 *                                                        prompt (for scripted use)
 *
 * Every repair runs inside one DB transaction; the whole command rolls back on
 * any failure. Does not touch: clone logic, setup review, manual enrollment,
 * payments, attendance, products, events, notifications.
 */
class DiscountBillingRepair extends BaseCommand
{
    protected $group       = 'NATOPERA';
    protected $name        = 'billing:discount-repair';
    protected $description = 'Report (and optionally repair) enrollments/orders corrupted by an out-of-range discount.';
    protected $usage       = 'billing:discount-repair [--repair] [--yes]';

    public function run(array $params)
    {
        $db = \Config\Database::connect();

        // ── 1. Bad enrollments: discount < 0, or a PERCENT discount > 100 ──
        // V5.6.000: a fixed-$ discount ('amount') is legitimately above 100 (e.g. $500
        // off) — it must never be reported or "clamped" to 100 by this repair.
        $badEnrollments = $db->query(
            "SELECT e.id AS enrollment_id, e.student_id, e.class_id, e.semester_id, e.discount,
                    c.name AS class_name, c.class_fee
             FROM nato_enrollments e
             JOIN nato_classes c ON c.id = e.class_id
             WHERE e.discount < 0 OR (e.discount_type <> 'amount' AND e.discount > 100)
             ORDER BY e.semester_id, e.class_id, e.id"
        )->getResultArray();

        // ── 2. Bad orders: negative payable_amount (whatever produced them) ─
        $badOrders = $db->query(
            "SELECT o.id AS order_id, o.enrollment_id, o.student_id, o.payable_amount, o.paid_amount,
                    o.due_amount, o.status, e.class_id, e.semester_id
             FROM nato_orders o
             LEFT JOIN nato_enrollments e ON e.id = o.enrollment_id
             WHERE o.payable_amount < 0
             ORDER BY o.id"
        )->getResultArray();

        CLI::write("=== V2.0.020A Discount/Billing Corruption Report ===\n", 'yellow');

        CLI::write('Enrollments with discount outside 0-100%: ' . count($badEnrollments), count($badEnrollments) ? 'red' : 'green');
        if ($badEnrollments) {
            CLI::write(str_pad('enrollment_id', 14) . str_pad('student_id', 12) . str_pad('class_id', 10)
                . str_pad('semester_id', 13) . str_pad('discount', 10) . 'class_name');
            foreach ($badEnrollments as $r) {
                CLI::write(str_pad($r['enrollment_id'], 14) . str_pad($r['student_id'], 12) . str_pad($r['class_id'], 10)
                    . str_pad($r['semester_id'], 13) . str_pad($r['discount'], 10) . $r['class_name']);
            }
        }

        CLI::write("\nOrders with negative payable_amount: " . count($badOrders), count($badOrders) ? 'red' : 'green');
        if ($badOrders) {
            CLI::write(str_pad('order_id', 10) . str_pad('enrollment_id', 15) . str_pad('student_id', 12)
                . str_pad('class_id', 10) . str_pad('semester_id', 13) . str_pad('payable', 12) . 'status');
            foreach ($badOrders as $r) {
                CLI::write(str_pad($r['order_id'], 10) . str_pad($r['enrollment_id'] ?? '—', 15) . str_pad($r['student_id'], 12)
                    . str_pad($r['class_id'] ?? '—', 10) . str_pad($r['semester_id'] ?? '—', 13)
                    . str_pad(number_format($r['payable_amount'], 2), 12) . $r['status']);
            }
        }

        if (!$badEnrollments && !$badOrders) {
            CLI::write("\nNothing to repair.", 'green');
            return;
        }

        $doRepair = array_key_exists('repair', $params) || in_array('--repair', $_SERVER['argv'] ?? [], true);
        if (!$doRepair) {
            CLI::write("\nReport only — no data was changed. Re-run with --repair to fix these records.", 'yellow');
            return;
        }

        $skipConfirm = array_key_exists('yes', $params) || in_array('--yes', $_SERVER['argv'] ?? [], true);
        if (!$skipConfirm) {
            CLI::write("\nThis will modify production data:", 'yellow');
            CLI::write('  • Clamp ' . count($badEnrollments) . ' enrollment discount(s) to the 0-100% range.');
            CLI::write('  • Cancel ' . count($badOrders) . ' corrupted order(s) (kept in history, never deleted).');
            CLI::write('  • Regenerate a correct invoice for each affected enrollment via the existing InvoiceModel::generateForEnrollment().');
            $answer = CLI::prompt('Type YES to proceed');
            if ($answer !== 'YES') {
                CLI::write('Aborted — no data changed.', 'yellow');
                return;
            }
        }

        $db->transStart();

        // Clamp every out-of-range discount.
        foreach ($badEnrollments as $r) {
            $clamped = max(0.0, min(100.0, (float) $r['discount']));
            $db->table('nato_enrollments')->where('id', $r['enrollment_id'])->update(['discount' => $clamped]);
        }

        // Cancel every corrupted order (audit trail preserved), then regenerate
        // via the EXISTING (now-fixed) generator — no duplicated invoice logic.
        $invoices = new \App\Models\InvoiceModel();
        $regenerated = 0;
        foreach ($badOrders as $r) {
            $db->table('nato_orders')->where('id', $r['order_id'])
                ->update(['status' => 'cancelled', 'notes' => 'Cancelled by V2.0.020A discount-repair — replaced by a corrected invoice.']);
            if ($r['enrollment_id']) {
                $tenantId = (int) ($db->table('nato_enrollments')->select('tenant_id')->where('id', $r['enrollment_id'])->get()->getRowArray()['tenant_id'] ?? 0);
                if ($tenantId && $invoices->generateForEnrollment($tenantId, (int) $r['enrollment_id']) !== null) {
                    $regenerated++;
                }
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            CLI::error("\nRepair FAILED — transaction rolled back. No data was changed.");
            return;
        }

        CLI::write("\n✓ Repaired " . count($badEnrollments) . ' enrollment discount(s), cancelled ' . count($badOrders)
            . ' corrupted order(s), regenerated ' . $regenerated . ' correct invoice(s).', 'green');
    }
}
