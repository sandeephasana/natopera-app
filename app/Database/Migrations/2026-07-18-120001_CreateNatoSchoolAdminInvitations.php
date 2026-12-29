<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * V1.1-007 — School-admin activation invitations.
 *
 * A provisioned school admin is created with a random password and
 * must_change_password = 1, so no usable login exists. This table holds the
 * one-time activation tokens that let them set a real password.
 *
 * Only the SHA-256 HASH of the token is stored — the plaintext exists once, in
 * the emailed URL — mirroring the reset/remember-me pattern established in
 * E018. A partial unique index guarantees at most one live invitation per user.
 */
class CreateNatoSchoolAdminInvitations extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            // Who the invitation is for.
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tenant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            // SHA-256 of the activation token; never the plaintext.
            'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            // Lifecycle.
            'expires_at' => ['type' => 'DATETIME'],
            'used_at'    => ['type' => 'DATETIME', 'null' => true],
            // Which registration request produced this (nullable: a resend or a
            // manually provisioned school may have none).
            'registration_request_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            // Super admin who issued/resent it (null when raised automatically
            // by the provisioning event).
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            // Forensics for activation attempts.
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        // Token lookup is the hot path and must be unique.
        $this->forge->addUniqueKey('token_hash');
        // "Latest / live invitation for this user" + resend invalidation.
        $this->forge->addKey(['user_id', 'used_at']);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('expires_at');
        $this->forge->addKey('registration_request_id');

        $this->forge->createTable('nato_school_admin_invitations');
    }

    public function down()
    {
        $this->forge->dropTable('nato_school_admin_invitations');
    }
}
