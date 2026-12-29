<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

/**
 * V2.0.030 — nato_auth_tokens.user_id was left NOT NULL when the polymorphic
 * student_id column was added (2026-06-07-200004_AddPolymorphicStudentRefs),
 * so a student-only token row (no matching nato_users row) could never be
 * inserted. This only relaxes that one constraint — no columns added,
 * removed, or renamed; the fk_token_user FK is untouched (FKs don't apply to
 * NULL values, so existing user_id-based rows/queries are unaffected).
 */
class MakeAuthTokenUserIdNullable extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE nato_auth_tokens MODIFY user_id INT UNSIGNED NULL");
    }

    public function down()
    {
        $this->db->query("ALTER TABLE nato_auth_tokens MODIFY user_id INT UNSIGNED NOT NULL");
    }
}
