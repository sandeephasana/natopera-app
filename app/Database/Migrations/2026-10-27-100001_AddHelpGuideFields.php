<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Help Center — optional "Before you start" text and tutorial video per guide.
 *
 * Two nullable columns on nato_help_articles. Same change as
 * database_migration/76_help_guide_fields.sql, which is the form this project
 * actually applies (never `spark migrate` on a populated database).
 */
class AddHelpGuideFields extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('prerequisites', 'nato_help_articles')) {
            $this->db->query('ALTER TABLE `nato_help_articles` ADD COLUMN `prerequisites` TEXT NULL DEFAULT NULL AFTER `when_to_use`');
        }
        if (! $this->db->fieldExists('video_url', 'nato_help_articles')) {
            $this->db->query('ALTER TABLE `nato_help_articles` ADD COLUMN `video_url` VARCHAR(500) NULL DEFAULT NULL AFTER `screenshot_id`');
        }
    }

    public function down()
    {
        foreach (['video_url', 'prerequisites'] as $col) {
            if ($this->db->fieldExists($col, 'nato_help_articles')) {
                $this->db->query("ALTER TABLE `nato_help_articles` DROP COLUMN `{$col}`");
            }
        }
    }
}
