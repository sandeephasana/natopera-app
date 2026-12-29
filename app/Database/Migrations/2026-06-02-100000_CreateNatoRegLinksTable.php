<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNatoRegLinksTable extends Migration
{
    public function up(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `nato_reg_links` (
                `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id`   INT UNSIGNED NOT NULL,
                `token`       VARCHAR(64)  NOT NULL UNIQUE,
                `label`       VARCHAR(255) DEFAULT NULL,
                `max_uses`    INT UNSIGNED DEFAULT NULL,
                `used_count`  INT UNSIGNED NOT NULL DEFAULT 0,
                `expires_at`  DATETIME     DEFAULT NULL,
                `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
                `created_by`  INT UNSIGNED NOT NULL,
                `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_tenant`  (`tenant_id`),
                INDEX `idx_token`   (`token`),
                INDEX `idx_status`  (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(): void
    {
        $this->db->query("DROP TABLE IF EXISTS `nato_reg_links`");
    }
}
