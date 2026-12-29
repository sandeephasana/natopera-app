<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Business Case 6B — Credit Carry-Forward (V-RECON-002).
 *
 * A single `applied_invoice_id` column on nato_rental_credit_ledger cannot
 * represent one credit being consumed across several later invoices (the
 * limitation the Business Case 6 implementation report explicitly flagged).
 * This migration adds the audit trail that fixes that:
 *
 * nato_rental_credit_applications — one INSERT-ONLY row per "this much of
 * this credit was applied to this invoice, at this moment" event. Multiple
 * rows can reference the same credit_ledger_id (spread across several later
 * invoices) or the same invoice_id (topped up by more than one credit) —
 * that is the whole point. Rows are never updated or deleted; a correction
 * is always a new row (mirrors nato_rental_reconciliations' own
 * supersedes_id pattern — additive, never rewritten).
 *
 * nato_rental_credit_ledger.status gains 'partially_applied', matching the
 * OPEN -> PARTIALLY_APPLIED -> APPLIED lifecycle the plan calls for. The
 * table was created empty in the immediately preceding migration and has no
 * rows yet, so widening its enum here is a safe, data-free schema change.
 */
class CreateRentalCreditApplications extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('nato_rental_credit_ledger', [
            'status' => ['type' => 'ENUM', 'constraint' => ['open', 'partially_applied', 'applied', 'void'], 'default' => 'open'],
        ]);

        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'credit_ledger_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'reconciliation_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'invoice_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'agreement_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'school_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'rental_affiliate_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'amount'              => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'applied_at'          => ['type' => 'DATETIME'],
            'applied_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('credit_ledger_id');
        $this->forge->addKey('invoice_id');
        $this->forge->addKey('agreement_id');
        $this->forge->addKey('rental_affiliate_id');
        $this->forge->addForeignKey('credit_ledger_id', 'nato_rental_credit_ledger', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('reconciliation_id', 'nato_rental_reconciliations', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('invoice_id', 'nato_rental_payments', 'id', '', 'CASCADE');
        $this->forge->createTable('nato_rental_credit_applications', true, $this->opts());
    }

    public function down()
    {
        $this->forge->dropTable('nato_rental_credit_applications', true);
        $this->forge->modifyColumn('nato_rental_credit_ledger', [
            'status' => ['type' => 'ENUM', 'constraint' => ['open', 'applied', 'void'], 'default' => 'open'],
        ]);
    }

    private function opts(): array
    {
        return ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];
    }
}
