<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * V1.2.000 — nato_celebrations: per-principal queue of celebration moments
 * (confirmed payment → full-screen confetti, enrollment → burst, submission →
 * toast). Mirror of database_migration/74_celebrations.sql, which is the
 * controlled way to apply schema on this database (TECH-DEBT D1).
 */
class CreateNatoCelebrations extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'user_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'student_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'parent_account_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'kind'              => ['type' => 'VARCHAR', 'constraint' => 40],
            'level'             => ['type' => 'ENUM', 'constraint' => ['full', 'burst', 'toast'], 'default' => 'toast'],
            'title'             => ['type' => 'VARCHAR', 'constraint' => 160],
            'message'           => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'amount'            => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'link'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'link_label'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'icon'              => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'meta'              => ['type' => 'LONGTEXT', 'null' => true],
            'dedupe_key'        => ['type' => 'VARCHAR', 'constraint' => 140],
            'shown_at'          => ['type' => 'DATETIME', 'null' => true],
            'acknowledged_at'   => ['type' => 'DATETIME', 'null' => true],
            'expires_at'        => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => false, 'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('dedupe_key', 'uq_celebration_dedupe');
        $this->forge->addKey(['user_id', 'acknowledged_at'], false, false, 'idx_cel_user');
        $this->forge->addKey(['student_id', 'acknowledged_at'], false, false, 'idx_cel_student');
        $this->forge->addKey(['parent_account_id', 'acknowledged_at'], false, false, 'idx_cel_parent');
        $this->forge->addKey(['tenant_id', 'created_at'], false, false, 'idx_cel_tenant');
        $this->forge->addForeignKey('tenant_id', 'nato_tenants', 'id', 'CASCADE', 'CASCADE', 'fk_cel_tenant');
        $this->forge->addForeignKey('user_id', 'nato_users', 'id', 'CASCADE', 'CASCADE', 'fk_cel_user');
        $this->forge->addForeignKey('student_id', 'nato_students', 'id', 'CASCADE', 'CASCADE', 'fk_cel_student');
        $this->forge->addForeignKey('parent_account_id', 'nato_parent_accounts', 'id', 'CASCADE', 'CASCADE', 'fk_cel_parent');
        $this->forge->createTable('nato_celebrations', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('nato_celebrations', true);
    }
}
