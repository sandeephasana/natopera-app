<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * V1.1-003 — School Registration database layer.
 *
 * Holds a PUBLIC school-signup request. A request is deliberately NOT a tenant:
 * nothing here is part of the tenant graph until a super-admin approves it and
 * provisioning runs. That isolation is what keeps bot/spam volume away from
 * nato_tenants and guarantees no orphan tenants.
 *
 * Intentionally NO foreign key to nato_tenants or nato_users — see
 * DATABASE-DESIGN-SCHOOL-REGISTRATION.md §"Why no tenant FK".
 */
class CreateNatoSchoolRegistrationRequests extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            // Human-quotable reference shown to the applicant / used by support.
            'reference_code'   => ['type' => 'VARCHAR', 'constraint' => 20],
            // Lifecycle state — see SchoolRegistrationRequestModel::STATUSES.
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],

            // ── School information (as typed by the applicant) ──────────────
            'school_name'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'email'            => ['type' => 'VARCHAR', 'constraint' => 190],
            'phone'            => ['type' => 'VARCHAR', 'constraint' => 40,  'null' => true],
            'website'          => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'address'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'city'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'state'            => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'zipcode'          => ['type' => 'VARCHAR', 'constraint' => 20,  'null' => true],
            'country'          => ['type' => 'CHAR', 'constraint' => 2, 'null' => true],

            // ── Primary contact (prospective school admin) ──────────────────
            'admin_first_name' => ['type' => 'VARCHAR', 'constraint' => 80,  'null' => true],
            'admin_last_name'  => ['type' => 'VARCHAR', 'constraint' => 80,  'null' => true],
            'admin_email'      => ['type' => 'VARCHAR', 'constraint' => 190],

            // ── Normalized fields (duplicate detection; indexed) ────────────
            // Stored once so matching is deterministic and index-backed rather
            // than normalizing on every query.
            'email_normalized'       => ['type' => 'VARCHAR', 'constraint' => 190],
            'school_name_normalized' => ['type' => 'VARCHAR', 'constraint' => 150],
            'phone_normalized'       => ['type' => 'VARCHAR', 'constraint' => 40,  'null' => true],
            'website_normalized'     => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],

            // ── Review / approval / rejection ───────────────────────────────
            'review_status'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'reviewed_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'reviewed_at'      => ['type' => 'DATETIME', 'null' => true],
            'approved_at'      => ['type' => 'DATETIME', 'null' => true],
            'rejected_at'      => ['type' => 'DATETIME', 'null' => true],
            'rejection_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'review_notes'     => ['type' => 'TEXT', 'null' => true],

            // ── Provisioning reference (plain column, NOT a FK) ─────────────
            'provisioned_tenant_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'provisioned_at'        => ['type' => 'DATETIME', 'null' => true],

            // ── Request forensics (abuse investigation) ─────────────────────
            'ip_address'    => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'captcha_score' => ['type' => 'DECIMAL', 'constraint' => '3,2', 'null' => true],

            // ── Email verification (token stored hashed, never plaintext) ───
            'email_verify_token_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'email_verify_sent_at'    => ['type' => 'DATETIME', 'null' => true],
            'email_verified_at'       => ['type' => 'DATETIME', 'null' => true],

            // ── Audit ──────────────────────────────────────────────────────
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            // Soft delete: abuse/audit evidence must survive a "delete".
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        // A reference code identifies exactly one request.
        $this->forge->addUniqueKey('reference_code');
        // Hard duplicate guard at the DB level — the same org email cannot
        // register twice, regardless of application-layer checks.
        $this->forge->addUniqueKey('email_normalized');

        // Reporting / triage: the super-admin queue is "pending, newest first".
        $this->forge->addKey(['status', 'created_at']);
        $this->forge->addKey('review_status');
        $this->forge->addKey('created_at');
        // Duplicate-detection + search lookups.
        $this->forge->addKey('school_name_normalized');
        $this->forge->addKey('phone_normalized');
        $this->forge->addKey('website_normalized');
        $this->forge->addKey('admin_email');
        // Abuse investigation by source.
        $this->forge->addKey('ip_address');
        // Reverse lookup once provisioned.
        $this->forge->addKey('provisioned_tenant_id');

        $this->forge->createTable('nato_school_registration_requests');
    }

    public function down()
    {
        $this->forge->dropTable('nato_school_registration_requests');
    }
}
