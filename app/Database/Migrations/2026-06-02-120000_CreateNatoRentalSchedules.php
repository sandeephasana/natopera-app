<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNatoRentalSchedules extends Migration
{
    public function up(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `nato_rental_schedules` (
                `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `affiliate_id`  INT UNSIGNED NOT NULL,              -- renting org
                `school_id`     INT UNSIGNED NOT NULL,              -- whose studio
                `location_id`   INT UNSIGNED DEFAULT NULL,          -- which studio/room
                `day_of_week`   TINYINT UNSIGNED NOT NULL,          -- 0=Sun … 6=Sat
                `start_time`    TIME        NOT NULL,
                `end_time`      TIME        NOT NULL,
                `label`         VARCHAR(200) DEFAULT NULL,          -- e.g. 'Bharatanatyam Batch A'
                `status`        ENUM('active','inactive','pending_approval') NOT NULL DEFAULT 'active',
                `notes`         TEXT         DEFAULT NULL,
                `approved_by`   INT UNSIGNED DEFAULT NULL,          -- school_admin who approved
                `approved_at`   DATETIME     DEFAULT NULL,
                `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_affiliate` (`affiliate_id`),
                INDEX `idx_school`    (`school_id`),
                INDEX `idx_day`       (`day_of_week`),
                CONSTRAINT `fk_rs_affiliate` FOREIGN KEY (`affiliate_id`) REFERENCES `nato_tenants`   (`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_rs_school`    FOREIGN KEY (`school_id`)    REFERENCES `nato_tenants`   (`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_rs_location`  FOREIGN KEY (`location_id`)  REFERENCES `nato_locations` (`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(): void
    {
        $this->db->query("DROP TABLE IF EXISTS `nato_rental_schedules`");
    }
}
