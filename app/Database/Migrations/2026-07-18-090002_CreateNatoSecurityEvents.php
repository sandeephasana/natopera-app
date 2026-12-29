<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * V1.1-003 — School Registration database layer.
 *
 * Append-only abuse/security signal log for the public registration funnel
 * (captcha failures, honeypot trips, rate limiting, duplicates, blocks).
 *
 * Deliberately separate from nato_audit_logs: abuse detection needs fast
 * time-window aggregation per IP ("how many captcha_failed in 10 minutes?")
 * to drive auto-blocking, and mixing that volume into the business audit
 * trail would bloat and slow it. Business lifecycle events (approved /
 * rejected) continue to be written to nato_audit_logs as well.
 */
class CreateNatoSecurityEvents extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            // See SecurityEventModel::TYPES.
            'event_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            // Source of the request — primary abuse-grouping key.
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            // Correlate signals by applicant even across IPs.
            'email'      => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            // Links to the request when one exists (nullable: blocked attempts
            // are recorded even though no request row is ever created).
            'registration_request_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            // Human-readable cause, e.g. "captcha score 0.10 < 0.50".
            'reason'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            // Provider payloads / thresholds hit. JSON stored as TEXT to match
            // the existing project convention (see nato_saved_views.filters).
            'metadata'   => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        // Auto-block evaluation: count events for an IP within a time window.
        $this->forge->addKey(['ip_address', 'created_at']);
        // Reporting: volume per signal type over time.
        $this->forge->addKey(['event_type', 'created_at']);
        // Correlate abuse by applicant email.
        $this->forge->addKey('email');
        $this->forge->addKey('registration_request_id');

        // The only foreign key in this feature: within-feature, and safe
        // because the parent is not tenant data. SET NULL keeps the security
        // signal even if a request row is later purged.
        $this->forge->addForeignKey(
            'registration_request_id',
            'nato_school_registration_requests',
            'id',
            'SET NULL',
            'CASCADE',
            'fk_secevent_regreq'
        );

        $this->forge->createTable('nato_security_events');
    }

    public function down()
    {
        $this->forge->dropTable('nato_security_events');
    }
}
