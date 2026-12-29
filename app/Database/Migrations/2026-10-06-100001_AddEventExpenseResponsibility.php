<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * V2.7.000 — Event expense responsibility.
 *
 * A budget line is either a SCHOOL EXPENSE (the school pays the vendor) or
 * SPLIT AMONG PERFORMERS (each student performer is charged a share through the
 * existing invoice system). Purely additive — see
 * database_migration/72_event_expense_responsibility.sql, which is the same
 * change in the form this project actually applies (never `spark migrate` on a
 * populated database — TECH-DEBT D1).
 *
 * No existing budget row, invoice or payment is rewritten and no student charge
 * is created here: charges only come from an admin's explicit action.
 */
class AddEventExpenseResponsibility extends Migration
{
    private const ENUM_BEFORE = "enum('class_fee','cc_fee','late_fee','product','membership','other')";

    public function up()
    {
        // 1. Responsibility on the budget line; existing rows become 'school'.
        if (! $this->db->fieldExists('responsibility', 'nato_event_budget')) {
            $this->db->query(
                "ALTER TABLE `nato_event_budget`
                   ADD COLUMN `responsibility` ENUM('school','split') NOT NULL DEFAULT 'school' AFTER `actual`"
            );
        }

        // 2. Append ONE invoice type. Only when the column is exactly the known
        //    enum — a drifted definition is refused rather than overwritten.
        $type = $this->invoiceTypeDefinition();
        if (strpos($type, "'event_expense'") === false) {
            if ($type !== self::ENUM_BEFORE) {
                throw new \RuntimeException(
                    'nato_orders.invoice_type is not the expected six-value enum (' . $type . ') — append event_expense by hand.'
                );
            }
            $this->db->query(
                "ALTER TABLE `nato_orders`
                   MODIFY COLUMN `invoice_type`
                   ENUM('class_fee','cc_fee','late_fee','product','membership','other','event_expense')
                   CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'class_fee'"
            );
        }

        // 3. Budget line ↔ student ↔ invoice. is_active = 1 (live) or NULL
        //    (history); the unique key therefore allows one LIVE charge per
        //    expense per student and any number of closed ones.
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS `nato_event_budget_allocations` (
               `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
               `tenant_id` int(10) unsigned NOT NULL,
               `event_id` int(10) unsigned NOT NULL,
               `budget_id` int(10) unsigned NOT NULL,
               `student_id` int(10) unsigned NOT NULL,
               `order_id` int(10) unsigned DEFAULT NULL,
               `expense_amount` decimal(10,2) NOT NULL,
               `performer_count` smallint(5) unsigned NOT NULL,
               `share_amount` decimal(10,2) NOT NULL,
               `is_active` tinyint(1) DEFAULT 1,
               `closed_reason` varchar(40) DEFAULT NULL,
               `closed_at` datetime DEFAULT NULL,
               `created_by` int(10) unsigned DEFAULT NULL,
               `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
               PRIMARY KEY (`id`),
               UNIQUE KEY `uq_eba_budget_student_active` (`budget_id`,`student_id`,`is_active`),
               KEY `k_eba_event` (`event_id`),
               KEY `k_eba_order` (`order_id`),
               KEY `k_eba_tenant` (`tenant_id`),
               KEY `k_eba_student` (`student_id`),
               CONSTRAINT `fk_eba_budget` FOREIGN KEY (`budget_id`) REFERENCES `nato_event_budget` (`id`) ON DELETE CASCADE,
               CONSTRAINT `fk_eba_order` FOREIGN KEY (`order_id`) REFERENCES `nato_orders` (`id`) ON DELETE SET NULL
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // 4. School → vendor payments. idem_key makes a double-submit a no-op.
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS `nato_event_budget_payments` (
               `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
               `tenant_id` int(10) unsigned NOT NULL,
               `event_id` int(10) unsigned NOT NULL,
               `budget_id` int(10) unsigned NOT NULL,
               `amount` decimal(10,2) NOT NULL,
               `paid_on` date NOT NULL,
               `method` varchar(30) NOT NULL,
               `paid_to` varchar(200) DEFAULT NULL,
               `reference` varchar(255) DEFAULT NULL,
               `notes` varchar(500) DEFAULT NULL,
               `idem_key` char(32) DEFAULT NULL,
               `recorded_by` int(10) unsigned DEFAULT NULL,
               `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
               PRIMARY KEY (`id`),
               UNIQUE KEY `uq_ebp_idem` (`idem_key`),
               KEY `k_ebp_budget` (`budget_id`),
               KEY `k_ebp_event` (`event_id`),
               KEY `k_ebp_tenant` (`tenant_id`),
               CONSTRAINT `fk_ebp_budget` FOREIGN KEY (`budget_id`) REFERENCES `nato_event_budget` (`id`) ON DELETE CASCADE
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function down()
    {
        // Invoices are financial records: refuse to roll back once any exists.
        $used = (int) ($this->db->query(
            "SELECT COUNT(*) AS n FROM nato_orders WHERE invoice_type = 'event_expense'"
        )->getRowArray()['n'] ?? 0);
        if ($used > 0) {
            throw new \RuntimeException($used . ' event_expense invoice(s) exist — this migration cannot be rolled back.');
        }

        $this->db->query('DROP TABLE IF EXISTS `nato_event_budget_payments`');
        $this->db->query('DROP TABLE IF EXISTS `nato_event_budget_allocations`');

        if ($this->db->fieldExists('responsibility', 'nato_event_budget')) {
            $this->db->query('ALTER TABLE `nato_event_budget` DROP COLUMN `responsibility`');
        }
        if (strpos($this->invoiceTypeDefinition(), "'event_expense'") !== false) {
            $this->db->query(
                "ALTER TABLE `nato_orders`
                   MODIFY COLUMN `invoice_type`
                   ENUM('class_fee','cc_fee','late_fee','product','membership','other')
                   CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'class_fee'"
            );
        }
    }

    private function invoiceTypeDefinition(): string
    {
        return (string) ($this->db->query(
            "SELECT COLUMN_TYPE AS t FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'nato_orders' AND COLUMN_NAME = 'invoice_type'"
        )->getRowArray()['t'] ?? '');
    }
}
