<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUpdatedAtToNatoTables extends Migration
{
    public function up(): void
    {
        // nato_locations — add updated_at if missing
        $this->db->query("
            ALTER TABLE `nato_locations`
            ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ");

        // nato_semesters — add updated_at if missing
        $this->db->query("
            ALTER TABLE `nato_semesters`
            ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ");
    }

    public function down(): void
    {
        $this->db->query("ALTER TABLE `nato_locations` DROP COLUMN IF EXISTS `updated_at`");
        $this->db->query("ALTER TABLE `nato_semesters` DROP COLUMN IF EXISTS `updated_at`");
    }
}
