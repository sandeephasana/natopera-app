<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * M006 — Advanced Session Management extensions.
 *
 * Adds per-occurrence teacher and room overrides to nato_class_session_overrides
 * without touching the recurring nato_classes row. Also adds action types
 * 'teacher_change' and 'room_change' to the action enum.
 */
class M006_SessionOverrideExtensions extends Migration
{
    public function up(): void
    {
        // Extend the action enum to include teacher_change and room_change
        $this->db->query("ALTER TABLE nato_class_session_overrides
            MODIFY COLUMN action ENUM('rescheduled','cancelled','missed','makeup_extra','teacher_change','room_change')
            NOT NULL DEFAULT 'rescheduled'");

        // Teacher override for a single occurrence (FK to nato_users)
        $this->db->query("ALTER TABLE nato_class_session_overrides
            ADD COLUMN override_teacher_id INT UNSIGNED NULL DEFAULT NULL
                COMMENT 'Teacher override for this occurrence only; NULL = no change'
            AFTER makeup_location_id,
            ADD COLUMN override_room_id INT UNSIGNED NULL DEFAULT NULL
                COMMENT 'Room/location override (dedicated room-only change)'
            AFTER override_teacher_id,
            ADD COLUMN notes VARCHAR(500) NULL DEFAULT NULL
                COMMENT 'Internal notes for this override record'
            AFTER override_room_id");

        // Index for efficient teacher/room conflict queries
        $this->db->query("ALTER TABLE nato_class_session_overrides
            ADD INDEX idx_override_teacher (override_teacher_id),
            ADD INDEX idx_override_room    (override_room_id)");
    }

    public function down(): void
    {
        $this->db->query("ALTER TABLE nato_class_session_overrides
            DROP INDEX idx_override_teacher,
            DROP INDEX idx_override_room");

        $this->db->query("ALTER TABLE nato_class_session_overrides
            DROP COLUMN override_teacher_id,
            DROP COLUMN override_room_id,
            DROP COLUMN notes");

        $this->db->query("ALTER TABLE nato_class_session_overrides
            MODIFY COLUMN action ENUM('rescheduled','cancelled','missed','makeup_extra')
            NOT NULL DEFAULT 'rescheduled'");
    }
}
