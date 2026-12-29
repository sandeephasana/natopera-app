<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ClientTaskModule extends Migration
{
    public function up(): void
    {
        // ── 1. client_task_links ──────────────────────────────────────────────
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `client_task_links` (
                `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `token`            VARCHAR(64)  NOT NULL UNIQUE,
                `project_id`       INT UNSIGNED NOT NULL,
                `client_name`      VARCHAR(200) NOT NULL,
                `client_email`     VARCHAR(200) DEFAULT NULL,
                `label`            VARCHAR(255) DEFAULT NULL,
                `is_active`        TINYINT(1)   NOT NULL DEFAULT 1,
                `expires_at`       DATETIME     DEFAULT NULL,
                `submission_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_by`       INT UNSIGNED NOT NULL,
                `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_token`      (`token`),
                INDEX `idx_project_id` (`project_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // ── 2. client_task_comments ───────────────────────────────────────────
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `client_task_comments` (
                `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `work_pool_id` INT UNSIGNED NOT NULL,
                `author_name`  VARCHAR(200) NOT NULL,
                `author_type`  ENUM('admin','employee','client') NOT NULL DEFAULT 'admin',
                `comment`      TEXT         NOT NULL,
                `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_work_pool_id` (`work_pool_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // ── 3. Extend work_pool (only add columns if not already there) ───────
        $cols = $this->db->query("SHOW COLUMNS FROM `work_pool`")->getResultArray();
        $existing = array_column($cols, 'Field');

        $toAdd = [
            'source_type'    => "ADD COLUMN `source_type`    ENUM('manual','client_request') NOT NULL DEFAULT 'manual' AFTER `status`",
            'client_link_id' => "ADD COLUMN `client_link_id` INT UNSIGNED DEFAULT NULL AFTER `source_type`",
            'submitted_by'   => "ADD COLUMN `submitted_by`   VARCHAR(150) DEFAULT NULL AFTER `client_link_id`",
            'contact_email'  => "ADD COLUMN `contact_email`  VARCHAR(200) DEFAULT NULL AFTER `submitted_by`",
            'contact_phone'  => "ADD COLUMN `contact_phone`  VARCHAR(20)  DEFAULT NULL AFTER `contact_email`",
            'reference_url'  => "ADD COLUMN `reference_url`  TEXT         DEFAULT NULL AFTER `contact_phone`",
            'tracking_id'    => "ADD COLUMN `tracking_id`    VARCHAR(32)  DEFAULT NULL AFTER `reference_url`",
            'deadline'       => "ADD COLUMN `deadline`        DATE         DEFAULT NULL AFTER `tracking_id`",
            'attachment'     => "ADD COLUMN `attachment`      VARCHAR(500) DEFAULT NULL AFTER `deadline`",
            'internal_notes' => "ADD COLUMN `internal_notes`  TEXT         DEFAULT NULL AFTER `attachment`",
        ];

        foreach ($toAdd as $col => $ddl) {
            if (!in_array($col, $existing)) {
                $this->db->query("ALTER TABLE `work_pool` {$ddl}");
            }
        }

        // Unique index on tracking_id (ignore if already exists)
        try {
            $this->db->query("ALTER TABLE `work_pool` ADD UNIQUE INDEX `idx_tracking_id` (`tracking_id`)");
        } catch (\Throwable $e) {
            // Index already exists — safe to ignore
        }
    }

    public function down(): void
    {
        $this->db->query("DROP TABLE IF EXISTS `client_task_comments`");
        $this->db->query("DROP TABLE IF EXISTS `client_task_links`");

        $dropCols = ['source_type','client_link_id','submitted_by','contact_email',
                     'contact_phone','reference_url','tracking_id','deadline',
                     'attachment','internal_notes'];
        $cols     = $this->db->query("SHOW COLUMNS FROM `work_pool`")->getResultArray();
        $existing = array_column($cols, 'Field');
        $toDrop   = array_intersect($dropCols, $existing);
        if ($toDrop) {
            $ddl = implode(', ', array_map(fn($c) => "DROP COLUMN `{$c}`", $toDrop));
            $this->db->query("ALTER TABLE `work_pool` {$ddl}");
        }
    }
}
