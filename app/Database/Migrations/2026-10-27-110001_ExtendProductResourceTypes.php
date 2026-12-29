<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * School resources — append Material / Audio / Video to nato_products.type.
 * Same change as database_migration/77_resource_media_types.sql (the form this
 * project applies). No existing row is rewritten.
 */
class ExtendProductResourceTypes extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE `nato_products` MODIFY `type` ENUM('class','merchandise','costume','other','material','audio','video') NOT NULL DEFAULT 'class'");
    }

    public function down()
    {
        $this->db->query("UPDATE `nato_products` SET `type` = 'class' WHERE `type` IN ('material','audio','video')");
        $this->db->query("ALTER TABLE `nato_products` MODIFY `type` ENUM('class','merchandise','costume','other') NOT NULL DEFAULT 'class'");
    }
}
