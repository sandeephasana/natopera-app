<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Email one-time passcodes for the PUBLIC school-registration form.
 *
 * The OTP is checked BEFORE a registration request exists, so it cannot live
 * on nato_school_registration_requests (its email_verify_* columns are per
 * request and carry no attempt counter / cooldown state). This table holds only
 * short-lived, per-browser-session verification state.
 *
 *  - The OTP itself is NEVER stored: only an HMAC-SHA256 of it. The HMAC key is
 *    the per-session registration-attempt token (kept in the server-side
 *    session, never in this table) + a per-OTP salt, so a database leak alone
 *    cannot be brute-forced back to a 6-digit code.
 *  - attempt_hash is SHA-256 of that session token — it binds a code to one
 *    browser session without storing the token.
 *  - Rows are ephemeral: expired rows are purged opportunistically.
 *
 * Intentionally NO foreign keys: a registration request/tenant does not exist
 * yet when a code is issued.
 */
class CreateNatoRegistrationEmailOtps extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],

            // Binding: which browser session / which address this code belongs to.
            'attempt_hash'      => ['type' => 'CHAR', 'constraint' => 64],
            'email_normalized'  => ['type' => 'VARCHAR', 'constraint' => 190],

            // Secret material — HMAC only, cleared on verify / lock / invalidation.
            'otp_hash'          => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'otp_salt'          => ['type' => 'CHAR', 'constraint' => 32, 'null' => true],

            // Lifecycle.
            'attempts'          => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'sent_at'           => ['type' => 'DATETIME'],
            'expires_at'        => ['type' => 'DATETIME'],
            'verified_at'       => ['type' => 'DATETIME', 'null' => true],
            // Set when the verification was spent on a registration submission.
            'consumed_at'       => ['type' => 'DATETIME', 'null' => true],
            // Set when superseded by a resend, locked (too many attempts) or the send failed.
            'invalidated_at'    => ['type' => 'DATETIME', 'null' => true],
            'invalidated_reason' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],

            // Forensics.
            'ip_address'        => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],

            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        // "Latest code for this browser session" — the hot lookup.
        $this->forge->addKey(['attempt_hash', 'id']);
        // Cooldown / audit by address.
        $this->forge->addKey(['email_normalized', 'created_at']);
        // Opportunistic purge.
        $this->forge->addKey('created_at');

        $this->forge->createTable('nato_registration_email_otps', false, ['ENGINE' => 'InnoDB']);

        // Pin the collation to match nato_users / nato_tenants / nato_school_registration_requests
        // (see DEPLOYMENT-v1.1.md). The forge silently ignores a COLLATE attribute and falls back to the
        // connection default (utf8mb4_general_ci), which a dry-run caught — so it is set explicitly here.
        $this->db->query('ALTER TABLE `nato_registration_email_otps` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }

    public function down()
    {
        $this->forge->dropTable('nato_registration_email_otps');
    }
}
