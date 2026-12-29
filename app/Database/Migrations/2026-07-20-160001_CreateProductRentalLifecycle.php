<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Product Rental lifecycle — Domain A (V1.2-003).
 *
 * NAMING: everything here is prefixed `nato_product_*`, never `nato_rental_*`.
 * The codebase already has a `nato_rental_agreements` table belonging to
 * Domain B (the school leasing studio space to rental affiliates). A product
 * loan agreement and a property lease are unrelated, and the existing
 * collision on the word "rental" has already caused confusion — this migration
 * deliberately does not extend it.
 *
 * ADDITIVE ONLY. nato_products and nato_product_assignments keep every existing
 * column; the assignment table gains the settlement fields the return and
 * deposit-refund stages need.
 *
 * Inventory stays quantity-based. Serial numbers, barcodes and per-unit state
 * are explicitly out of scope (Inventory v2).
 */
class CreateProductRentalLifecycle extends Migration
{
    public function up()
    {
        // ── Reservations ─────────────────────────────────────────────────
        // A reservation is a claim on stock before issuance. It does NOT
        // decrement nato_products.quantity — availability is computed as
        // stock minus (issued + approved-but-unfulfilled reservations), so an
        // abandoned reservation can never permanently strand stock.
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'student_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'quantity'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            // Window the student is asking for.
            'requested_from' => ['type' => 'DATE', 'null' => true],
            'requested_to'   => ['type' => 'DATE', 'null' => true],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'approved', 'rejected', 'cancelled', 'expired', 'fulfilled'],
                'default'    => 'pending',
            ],
            // An approved reservation holds stock only until this moment, so a
            // no-show releases the item automatically rather than by hand.
            'expires_at'    => ['type' => 'DATETIME', 'null' => true],
            'decided_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'decided_at'    => ['type' => 'DATETIME', 'null' => true],
            'decision_note' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            // Set once the reservation becomes a real issuance.
            'assignment_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'notes'         => ['type' => 'TEXT', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'status']);
        $this->forge->addKey(['product_id', 'status']);
        $this->forge->addKey('student_id');
        $this->forge->addForeignKey('product_id', 'nato_products', 'id', '', 'CASCADE');
        $this->forge->createTable('nato_product_reservations', true, $this->opts());

        // ── Rental agreements (product loans, NOT studio leases) ─────────
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'assignment_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'student_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            // Human-facing reference, unique per tenant, e.g. RA-2026-000014.
            'agreement_no'  => ['type' => 'VARCHAR', 'constraint' => 40],
            // Snapshot of the terms as they stood when signed. Stored as text,
            // not a join, so later edits to policy never rewrite history.
            'terms'         => ['type' => 'TEXT', 'null' => true],
            'parent_email'  => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'deposit'       => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'expected_return_date' => ['type' => 'DATE', 'null' => true],
            // Signature placeholder: typed name + timestamp. Not a legal
            // e-signature, and deliberately not presented as one.
            'signature_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'signed_at'      => ['type' => 'DATETIME', 'null' => true],
            'status'         => [
                'type'       => 'ENUM',
                'constraint' => ['draft', 'issued', 'signed', 'closed', 'void'],
                'default'    => 'draft',
            ],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'agreement_no']);
        $this->forge->addKey('assignment_id');
        $this->forge->createTable('nato_product_rental_agreements', true, $this->opts());

        // ── Settlement fields on the existing assignment row ─────────────
        // Return, inspection and money-back all belong to the assignment that
        // already tracks the loan — a separate settlement table would split one
        // lifecycle across two rows for no gain.
        $this->forge->addColumn('nato_product_assignments', [
            'reservation_id' => [
                'type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true, 'after' => 'order_id',
            ],
            'return_condition' => [
                'type'       => 'ENUM',
                'constraint' => ['good', 'minor_damage', 'major_damage', 'lost'],
                'null'       => true,
                'after'      => 'returned_date',
            ],
            'return_remarks' => [
                'type' => 'VARCHAR', 'constraint' => 500, 'null' => true, 'after' => 'return_condition',
            ],
            // Optional evidence photo, relative to FCPATH.
            'return_photo' => [
                'type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'return_remarks',
            ],
            'inspected_by' => [
                'type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'return_photo',
            ],
            'inspected_at' => [
                'type' => 'DATETIME', 'null' => true, 'after' => 'inspected_by',
            ],
            // Charges, each stored separately so a receipt can itemise them.
            'late_fee'   => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0, 'after' => 'inspected_at'],
            'damage_fee' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0, 'after' => 'late_fee'],
            'loss_fee'   => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0, 'after' => 'damage_fee'],
            // Deposit actually handed back, after deductions. Null = not settled.
            'deposit_refunded' => [
                'type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true, 'after' => 'loss_fee',
            ],
            'deposit_refunded_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'deposit_refunded'],
            'settled_at'          => ['type' => 'DATETIME', 'null' => true, 'after' => 'deposit_refunded_at'],
        ]);

        // Overdue and dashboard queries filter on these two together.
        $this->db->query('CREATE INDEX idx_pa_rental_status
            ON nato_product_assignments (kind, status, expected_return_date)');
    }

    public function down()
    {
        $this->db->query('DROP INDEX idx_pa_rental_status ON nato_product_assignments');
        $this->forge->dropColumn('nato_product_assignments', [
            'reservation_id', 'return_condition', 'return_remarks', 'return_photo',
            'inspected_by', 'inspected_at', 'late_fee', 'damage_fee', 'loss_fee',
            'deposit_refunded', 'deposit_refunded_at', 'settled_at',
        ]);
        $this->forge->dropTable('nato_product_rental_agreements', true);
        $this->forge->dropTable('nato_product_reservations', true);
    }

    private function opts(): array
    {
        return ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];
    }
}
