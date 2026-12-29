<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Product Inventory v2 — optional per-unit asset tracking (V1.2-004).
 *
 * BACKWARD COMPATIBILITY IS THE CONSTRAINT.
 * `nato_products.quantity` remains the source of truth for every existing
 * product. Per-unit tracking is opt-in via `track_units`, which defaults to 0,
 * so nothing already in the system changes behaviour. A tracked product keeps
 * its `quantity` column in sync as a cached count of live units, so any query
 * that reads quantity today keeps working.
 *
 * ADDITIVE ONLY. No existing column is altered or dropped. Domain B
 * (nato_rental_*, studio leasing) is untouched.
 *
 * A junction table links assignments to units rather than putting unit_id on
 * the assignment: one assignment can cover several units (qty 3 costumes), and
 * a single column could not express that.
 */
class CreateProductUnits extends Migration
{
    public function up()
    {
        // ── Opt-in flag ──────────────────────────────────────────────────
        $this->forge->addColumn('nato_products', [
            'track_units' => [
                'type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'quantity',
            ],
        ]);

        // ── Individual units ─────────────────────────────────────────────
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            // Human-facing identifier, unique within a tenant, e.g. AST-000042.
            'asset_tag'  => ['type' => 'VARCHAR', 'constraint' => 40],
            // All three optional: a costume may have none, an instrument a serial.
            'serial_no'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'barcode'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'qr_code'    => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'size'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'color'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'purchase_date' => ['type' => 'DATE', 'null' => true],
            'purchase_cost' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            // Depreciated / assessed worth, used by the asset register.
            'current_value' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'condition'  => [
                'type'       => 'ENUM',
                'constraint' => ['new', 'good', 'fair', 'poor', 'unusable'],
                'default'    => 'good',
            ],
            'status'     => [
                'type'       => 'ENUM',
                'constraint' => ['available', 'reserved', 'issued', 'returned', 'maintenance', 'damaged', 'lost', 'retired'],
                'default'    => 'available',
            ],
            'location'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'notes'      => ['type' => 'TEXT', 'null' => true],
            'retired_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'asset_tag']);
        // Allocation always asks "which units of this product are available".
        $this->forge->addKey(['product_id', 'status']);
        $this->forge->addKey(['tenant_id', 'status']);
        $this->forge->addKey('barcode');
        $this->forge->addForeignKey('product_id', 'nato_products', 'id', '', 'CASCADE');
        $this->forge->createTable('nato_product_units', true, $this->opts());

        // ── Assignment ↔ unit junction ───────────────────────────────────
        // One assignment may cover several units; a unit_id column on the
        // assignment could not represent that.
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'assignment_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'unit_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'released_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        // A unit cannot be on the same assignment twice.
        $this->forge->addUniqueKey(['assignment_id', 'unit_id']);
        $this->forge->addKey('unit_id');
        $this->forge->addForeignKey('unit_id', 'nato_product_units', 'id', '', 'CASCADE');
        $this->forge->createTable('nato_product_assignment_units', true, $this->opts());

        // ── Audit trail ──────────────────────────────────────────────────
        // Append-only. Every status change writes one row, so a unit's whole
        // life is reconstructable even after the assignment is deleted.
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'unit_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'event'      => [
                'type'       => 'ENUM',
                'constraint' => ['purchased', 'reserved', 'issued', 'returned', 'inspected',
                                 'maintained', 'damaged', 'lost', 'retired', 'restored', 'note'],
            ],
            'from_status'   => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'to_status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'condition'     => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'assignment_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'student_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'cost'          => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'photo'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'notes'         => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'actor_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['unit_id', 'created_at']);
        $this->forge->addKey(['tenant_id', 'event']);
        $this->forge->addForeignKey('unit_id', 'nato_product_units', 'id', '', 'CASCADE');
        $this->forge->createTable('nato_product_unit_events', true, $this->opts());

        // ── Maintenance ──────────────────────────────────────────────────
        $this->forge->addField([
            'id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'unit_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'type'      => [
                'type'       => 'ENUM',
                'constraint' => ['cleaning', 'repair', 'dry_cleaning', 'alteration', 'general'],
                'default'    => 'general',
            ],
            'cost'         => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'vendor'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'started_at'   => ['type' => 'DATE', 'null' => true],
            // Null while the item is still away being worked on.
            'completed_at' => ['type' => 'DATE', 'null' => true],
            'notes'        => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['unit_id', 'completed_at']);
        $this->forge->addForeignKey('unit_id', 'nato_product_units', 'id', '', 'CASCADE');
        $this->forge->createTable('nato_product_unit_maintenance', true, $this->opts());
    }

    public function down()
    {
        $this->forge->dropTable('nato_product_unit_maintenance', true);
        $this->forge->dropTable('nato_product_unit_events', true);
        $this->forge->dropTable('nato_product_assignment_units', true);
        $this->forge->dropTable('nato_product_units', true);
        $this->forge->dropColumn('nato_products', 'track_units');
    }

    private function opts(): array
    {
        return ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];
    }
}
