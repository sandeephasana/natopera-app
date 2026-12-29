<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * V5.8.500 — who marked each attendance record.
 *
 * Same change as database_migration/83_attendance_marked_by.sql, which is the
 * form this project actually applies (never `spark migrate` on a populated
 * database). That file also backfills from the audit log; this one does not.
 */
class AddAttendanceMarkedBy extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('marked_by', 'nato_attendance')) {
            $this->db->query('ALTER TABLE `nato_attendance` ADD COLUMN `marked_by` INT(10) UNSIGNED NULL DEFAULT NULL AFTER `note`');
        }
        if (! $this->db->fieldExists('marked_at', 'nato_attendance')) {
            $this->db->query('ALTER TABLE `nato_attendance` ADD COLUMN `marked_at` DATETIME NULL DEFAULT NULL AFTER `marked_by`');
        }
        if (! $this->exists('STATISTICS', 'INDEX_NAME', 'idx_att_marked_by')) {
            $this->db->query('ALTER TABLE `nato_attendance` ADD KEY `idx_att_marked_by` (`marked_by`)');
        }
        if (! $this->exists('TABLE_CONSTRAINTS', 'CONSTRAINT_NAME', 'fk_att_marked_by')) {
            $this->db->query('ALTER TABLE `nato_attendance` ADD CONSTRAINT `fk_att_marked_by` FOREIGN KEY (`marked_by`) REFERENCES `nato_users` (`id`) ON DELETE SET NULL');
        }
    }

    public function down()
    {
        if ($this->exists('TABLE_CONSTRAINTS', 'CONSTRAINT_NAME', 'fk_att_marked_by')) {
            $this->db->query('ALTER TABLE `nato_attendance` DROP FOREIGN KEY `fk_att_marked_by`');
        }
        if ($this->exists('STATISTICS', 'INDEX_NAME', 'idx_att_marked_by')) {
            $this->db->query('ALTER TABLE `nato_attendance` DROP INDEX `idx_att_marked_by`');
        }
        foreach (['marked_at', 'marked_by'] as $col) {
            if ($this->db->fieldExists($col, 'nato_attendance')) {
                $this->db->query("ALTER TABLE `nato_attendance` DROP COLUMN `{$col}`");
            }
        }
    }

    private function exists(string $view, string $col, string $name): bool
    {
        return (int) ($this->db->query(
            "SELECT COUNT(*) AS n FROM information_schema.{$view}
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'nato_attendance' AND {$col} = ?", [$name]
        )->getRowArray()['n'] ?? 0) > 0;
    }
}
