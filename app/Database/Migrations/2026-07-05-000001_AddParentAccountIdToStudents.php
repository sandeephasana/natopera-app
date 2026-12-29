<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds parent_account_id to nato_students as a lazy-link column.
 *
 * Design intent:
 *   - nato_students.parent_email remains the primary identity and claim key.
 *   - parent_account_id is populated ONLY when a parent activates their account
 *     (via the claim flow). It is never auto-created for unclaimed parents.
 *   - All existing email-based queries in ParentModel continue to work unchanged.
 *   - Once populated, parent_account_id enables faster FK-based lookups and
 *     referential integrity without removing the email-based fallback.
 *
 * Backfill: updates any students whose parent_email already matches an existing
 *   nato_parent_accounts row in the same tenant (handles the 1 existing test account).
 */
class AddParentAccountIdToStudents extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('nato_students', [
            'parent_account_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'default'    => null,
                'after'      => 'parent_phone_country_code',
            ],
        ]);

        // Index for FK lookups (admin "all students for this parent" queries)
        $this->db->query('ALTER TABLE nato_students ADD INDEX idx_student_parent_acct (parent_account_id)');

        // FK: ON DELETE SET NULL so removing a parent account never orphans a student row
        $this->db->query('
            ALTER TABLE nato_students
            ADD CONSTRAINT fk_student_parent_account
            FOREIGN KEY (parent_account_id)
            REFERENCES nato_parent_accounts(id)
            ON DELETE SET NULL
            ON UPDATE CASCADE
        ');

        // Backfill: link any students whose parent_email already matches a claimed account.
        // CONVERT both sides to the same charset+collation to avoid collation mismatch errors
        // when nato_students and nato_parent_accounts use different default collations.
        $this->db->query('
            UPDATE nato_students s
            INNER JOIN nato_parent_accounts pa
                ON LOWER(CONVERT(pa.email USING utf8mb4)) = LOWER(CONVERT(s.parent_email USING utf8mb4))
               AND pa.tenant_id = s.tenant_id
            SET s.parent_account_id = pa.id
        ');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE nato_students DROP FOREIGN KEY fk_student_parent_account');
        $this->db->query('ALTER TABLE nato_students DROP INDEX idx_student_parent_acct');
        $this->forge->dropColumn('nato_students', 'parent_account_id');
    }
}
