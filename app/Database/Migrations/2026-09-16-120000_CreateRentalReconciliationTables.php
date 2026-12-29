<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Business Case 6 — Month-End Reconciliation (V-RECON-001).
 *
 * ADDITIVE ONLY. Two new tables; nothing existing is touched. Reconciliation
 * applies only to agreement-based rental invoices (nato_rental_payments rows
 * with agreement_id NOT NULL) — legacy booking invoices, affiliate billing,
 * and product/resource rental are untouched and never referenced here.
 *
 * nato_rental_reconciliations — one immutable row per finalized
 * (agreement_id, period_key). A correction is a NEW row with supersedes_id
 * set, never an UPDATE of a finalized row.
 *
 * nato_rental_credit_ledger — one row per credit issued at finalize time,
 * consumed (remaining_amount -> 0) by a later invoice. Traces every credit
 * back to the reconciliation that produced it.
 *
 * Unlike nato_rental_payments (whose documented agreement_id+period_key
 * uniqueness is application-level only — no DB constraint exists there,
 * confirmed via SHOW INDEX during the Business Case 6 audit), this new table
 * gets a real UNIQUE constraint, since there is no existing behaviour to risk
 * breaking by adding one.
 *
 * DEVIATION FROM SPEC, DELIBERATE — documented per the "stop and explain a
 * conflict" instruction rather than silently diverging: the plan asked for a
 * bare UNIQUE(agreement_id, period_key). Taken literally that would make
 * corrections (V-RECON-001 §15 — a NEW row per correction, original never
 * edited/deleted) impossible: a second row for the same period could never
 * be inserted at all, correction or not. So the unique key here is
 * (agreement_id, period_key, supersedes_id), with supersedes_id a NOT NULL
 * INT DEFAULT 0 (0 = "this is a root reconciliation, not a correction") —
 * NOT nullable, because MySQL treats every NULL in a unique index as
 * distinct from every other NULL, which would have silently defeated the
 * constraint for exactly the root-duplicate case it exists to prevent. With
 * a real 0 sentinel: at most one root row per (agreement_id, period_key),
 * and at most one correction of any given original — an unlimited, safely
 * chainable correction history, each transition still uniquely constrained.
 */
class CreateRentalReconciliationTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'agreement_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'rental_payment_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'school_id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'rental_affiliate_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'period_key'                => ['type' => 'VARCHAR', 'constraint' => 40],
            'period_start'              => ['type' => 'DATE'],
            'period_end'                => ['type' => 'DATE'],
            // Copied from the invoice AT FINALIZE TIME, so this row stays
            // self-explanatory even if the invoice were ever inspected later —
            // never re-read live from nato_rental_payments after finalize.
            'original_amount'           => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'original_scheduled_hours'  => ['type' => 'DECIMAL', 'constraint' => '8,2'],
            'cancelled_hours'           => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 0],
            'rescheduled_net_hours'     => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 0],
            'additional_hours_new'      => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 0],
            'credit_amount'             => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'additional_charge_amount'  => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'net_adjustment'            => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'final_amount'              => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            // Per-occurrence breakdown (cancelled dates, reschedule pairs incl.
            // $0 same-duration ones, additional-hours rows counted) — the same
            // "frozen snapshot" pattern nato_rental_payments.calc_snapshot uses.
            'calculation_snapshot'      => ['type' => 'TEXT', 'null' => true],
            'status'                    => ['type' => 'ENUM', 'constraint' => ['finalized', 'superseded'], 'default' => 'finalized'],
            'finalized_at'              => ['type' => 'DATETIME'],
            'finalized_by'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            // Correction chain: a superseding row points back at the row it
            // corrects (0 = root reconciliation, not a correction — see the
            // class-level note on why this is 0, not NULL). The original row
            // is never edited or deleted.
            'supersedes_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'created_at'                => ['type' => 'DATETIME', 'null' => true],
            'updated_at'                => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['agreement_id', 'period_key', 'supersedes_id']);
        $this->forge->addKey('rental_payment_id');
        $this->forge->addKey('rental_affiliate_id');
        $this->forge->addKey('school_id');
        $this->forge->addKey('supersedes_id');
        $this->forge->addForeignKey('agreement_id', 'nato_rental_agreements', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('rental_payment_id', 'nato_rental_payments', 'id', '', 'CASCADE');
        $this->forge->createTable('nato_rental_reconciliations', true, $this->opts());

        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'reconciliation_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'agreement_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'school_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'rental_affiliate_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'amount'              => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'remaining_amount'    => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            // Set the first time this credit is actually applied against a
            // later invoice's displayed amount-due. Null while still open.
            'applied_invoice_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'status'              => ['type' => 'ENUM', 'constraint' => ['open', 'applied', 'void'], 'default' => 'open'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('reconciliation_id');
        $this->forge->addKey(['rental_affiliate_id', 'status']);
        $this->forge->addKey('applied_invoice_id');
        $this->forge->addForeignKey('reconciliation_id', 'nato_rental_reconciliations', 'id', '', 'CASCADE');
        $this->forge->createTable('nato_rental_credit_ledger', true, $this->opts());
    }

    public function down()
    {
        $this->forge->dropTable('nato_rental_credit_ledger', true);
        $this->forge->dropTable('nato_rental_reconciliations', true);
    }

    private function opts(): array
    {
        return ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];
    }
}
