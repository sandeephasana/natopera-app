<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * V2.7.001 — replay-safe "Add Expense".
 *
 * A split expense now bills its performers when it is added, so a replayed Add
 * would be a second budget line with a second set of invoices. The Add form's
 * one-time token is stored here under a unique key; a replay inserts nothing.
 *
 * One nullable column + one unique index; existing rows keep NULL. Same change
 * as database_migration/73_event_budget_idem_key.sql, which is the form this
 * project actually applies (never `spark migrate` on a populated database).
 */
class AddEventBudgetIdemKey extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('idem_key', 'nato_event_budget')) {
            $this->db->query(
                'ALTER TABLE `nato_event_budget`
                   ADD COLUMN `idem_key` CHAR(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL AFTER `notes`'
            );
        }
        if (! $this->hasIndex()) {
            $this->db->query('ALTER TABLE `nato_event_budget` ADD UNIQUE KEY `uq_event_budget_idem` (`idem_key`)');
        }
    }

    public function down()
    {
        if ($this->hasIndex()) {
            $this->db->query('ALTER TABLE `nato_event_budget` DROP INDEX `uq_event_budget_idem`');
        }
        if ($this->db->fieldExists('idem_key', 'nato_event_budget')) {
            $this->db->query('ALTER TABLE `nato_event_budget` DROP COLUMN `idem_key`');
        }
    }

    private function hasIndex(): bool
    {
        return (int) ($this->db->query(
            "SELECT COUNT(*) AS n FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'nato_event_budget' AND INDEX_NAME = 'uq_event_budget_idem'"
        )->getRowArray()['n'] ?? 0) > 0;
    }
}
