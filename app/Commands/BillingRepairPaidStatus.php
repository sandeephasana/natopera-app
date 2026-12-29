<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * NATOPERA V2.0.020B — one-time data repair for corrupted "paid" order status.
 *
 * Some legacy/test nato_orders rows have paid_amount > 0 and status='paid'
 * with ZERO matching nato_payments rows and ZERO nato_payment_proofs rows —
 * i.e. they were marked paid outside the application (no code path in this
 * app can set paid_amount without also writing a nato_payments row; see
 * PaymentModel::bumpOrderPaid(), the only writer). This corrupted paid_amount
 * is what makes InvoiceModel::resetClassFeeForEnrollment() falsely refuse to
 * reset the class fee ("a payment has already been made") on these orders.
 *
 * This tool ONLY repairs the corrupted paid_amount/status fields on orders
 * that have zero payment evidence. It does NOT touch InvoiceModel,
 * PaymentModel, payment approval/recording, clone, enrollment, or any other
 * financial workflow — those are all byte-for-byte unmodified by this task.
 *
 * DEFAULT (no flags): REPORT ONLY. Prints every affected row — no data is
 * touched. Safe to run anytime, including in production.
 *
 * Usage:
 *   php spark billing:repair-paid-status                → report only (default, safe)
 *   php spark billing:repair-paid-status --repair        → after the report, asks for
 *                                                          typed confirmation, then:
 *       for every corrupted order (zero nato_payments AND zero nato_payment_proofs):
 *         paid_amount = 0, status = 'pending' (due_amount recalculates automatically
 *         — it's a MySQL GENERATED column: payable_amount - paid_amount)
 *   php spark billing:repair-paid-status --repair --yes   → skip the confirmation
 *                                                          prompt (for scripted use)
 *
 * Orders with even ONE nato_payments row, or any nato_payment_proofs row, are
 * SKIPPED unconditionally — those are real payments/submissions and are never
 * touched. No order/enrollment/student/class row is ever deleted. No invoice
 * is ever regenerated — this is a pure status-field repair, nothing else.
 *
 * Every repair runs inside one DB transaction; the whole command rolls back
 * on any failure.
 */
class BillingRepairPaidStatus extends BaseCommand
{
    protected $group       = 'NATOPERA';
    protected $name        = 'billing:repair-paid-status';
    protected $description = 'Report (and optionally repair) nato_orders rows marked paid with zero backing payment evidence.';
    protected $usage       = 'billing:repair-paid-status [--repair] [--yes]';

    public function run(array $params)
    {
        $db = \Config\Database::connect();

        // Corrupted: paid_amount > 0, AND zero nato_payments rows for this
        // order, AND zero nato_payment_proofs rows for this order.
        $corrupted = $db->query(
            "SELECT o.id AS order_id, o.enrollment_id, o.student_id, o.tenant_id,
                    e.class_id, o.payable_amount, o.paid_amount, o.due_amount, o.status
             FROM nato_orders o
             LEFT JOIN nato_enrollments e ON e.id = o.enrollment_id
             WHERE o.paid_amount > 0
               AND NOT EXISTS (SELECT 1 FROM nato_payments p WHERE p.order_id = o.id)
               AND NOT EXISTS (SELECT 1 FROM nato_payment_proofs pp WHERE pp.order_id = o.id)
             ORDER BY o.id"
        )->getResultArray();

        CLI::write("=== V2.0.020B Corrupted Paid-Status Report ===\n", 'yellow');
        CLI::write('Orders with paid_amount > 0 and ZERO payment evidence: ' . count($corrupted), count($corrupted) ? 'red' : 'green');

        if ($corrupted) {
            CLI::write(str_pad('order_id', 10) . str_pad('enrollment_id', 15) . str_pad('student_id', 12)
                . str_pad('class_id', 10) . str_pad('payable', 12) . str_pad('paid', 12) . str_pad('due', 12) . 'status');
            foreach ($corrupted as $r) {
                CLI::write(str_pad($r['order_id'], 10) . str_pad($r['enrollment_id'] ?? '—', 15) . str_pad($r['student_id'], 12)
                    . str_pad($r['class_id'] ?? '—', 10) . str_pad(number_format($r['payable_amount'], 2), 12)
                    . str_pad(number_format($r['paid_amount'], 2), 12) . str_pad(number_format($r['due_amount'], 2), 12) . $r['status']);
            }
        }

        if (!$corrupted) {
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
            CLI::write('  • Set paid_amount = 0 and status = pending on ' . count($corrupted) . ' corrupted order(s).');
            CLI::write('  • due_amount will recalculate automatically (generated column).');
            CLI::write('  • No order/enrollment/student/class row is deleted. No invoice is regenerated.');
            $answer = CLI::prompt('Type YES to proceed');
            if ($answer !== 'YES') {
                CLI::write('Aborted — no data changed.', 'yellow');
                return;
            }
        }

        $db->transStart();

        $repaired = [];
        $skipped  = [];

        foreach ($corrupted as $r) {
            // Re-check at repair time (not just report time) — skip if even one
            // payment or proof exists now. Guards against a race between the
            // report and the repair for a long-running/manual invocation.
            $hasPayment = $db->table('nato_payments')->where('order_id', $r['order_id'])->countAllResults() > 0;
            $hasProof   = $db->table('nato_payment_proofs')->where('order_id', $r['order_id'])->countAllResults() > 0;
            if ($hasPayment || $hasProof) {
                $skipped[] = $r;
                continue;
            }

            $db->table('nato_orders')->where('id', $r['order_id'])->update([
                'paid_amount' => 0,
                'status'      => 'pending',
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);

            $after = $db->table('nato_orders')->where('id', $r['order_id'])->get()->getRowArray();
            $repaired[] = ['before' => $r, 'after' => $after];
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            CLI::error("\nRepair FAILED — transaction rolled back. No data was changed.");
            return;
        }

        CLI::write("\n=== Verification Report ===", 'yellow');
        CLI::write('Records found:    ' . count($corrupted));
        CLI::write('Records repaired: ' . count($repaired), 'green');
        CLI::write('Records skipped:  ' . count($skipped), count($skipped) ? 'yellow' : 'green');

        if ($repaired) {
            CLI::write("\nBefore / After:");
            CLI::write(str_pad('order_id', 10) . str_pad('paid(before)', 15) . str_pad('paid(after)', 14)
                . str_pad('status(before)', 17) . str_pad('status(after)', 16) . 'due(after)');
            foreach ($repaired as $r) {
                CLI::write(str_pad($r['before']['order_id'], 10)
                    . str_pad(number_format($r['before']['paid_amount'], 2), 15)
                    . str_pad(number_format($r['after']['paid_amount'], 2), 14)
                    . str_pad($r['before']['status'], 17)
                    . str_pad($r['after']['status'], 16)
                    . number_format($r['after']['due_amount'], 2));
            }
        }

        if ($skipped) {
            CLI::write("\nSkipped (payment/proof appeared since report — real, not touched):", 'yellow');
            foreach ($skipped as $r) {
                CLI::write('  order_id ' . $r['order_id']);
            }
        }
    }
}
