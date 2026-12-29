<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

/** 3-value tenant_type, public display codes, and legacy tracking columns. */
class AddTenantTypeAndDisplayCodes extends Migration
{
    private array $merged = ['nato_semesters','nato_locations','nato_classes','nato_enrollments',
        'nato_attendance','nato_orders','nato_payments','nato_events','nato_event_calendar'];

    public function up()
    {
        $this->db->query("ALTER TABLE nato_tenants
            ADD COLUMN IF NOT EXISTS code VARCHAR(20) NULL AFTER id,
            ADD COLUMN IF NOT EXISTS tenant_type ENUM('school','affiliate','rental_affiliate') NULL AFTER type,
            ADD COLUMN IF NOT EXISTS legacy_src VARCHAR(40) NULL, ADD COLUMN IF NOT EXISTS legacy_id BIGINT NULL,
            ADD UNIQUE KEY IF NOT EXISTS uq_tenant_code (code),
            ADD UNIQUE KEY IF NOT EXISTS uq_tenant_legacy (legacy_src, legacy_id)");
        $this->db->query("ALTER TABLE nato_users
            ADD COLUMN IF NOT EXISTS code VARCHAR(20) NULL AFTER id,
            ADD COLUMN IF NOT EXISTS legacy_src VARCHAR(40) NULL, ADD COLUMN IF NOT EXISTS legacy_id BIGINT NULL,
            ADD UNIQUE KEY IF NOT EXISTS uq_user_code (code),
            ADD UNIQUE KEY IF NOT EXISTS uq_user_legacy (legacy_src, legacy_id)");
        foreach ($this->merged as $t) {
            $this->db->query("ALTER TABLE {$t}
                ADD COLUMN IF NOT EXISTS legacy_src VARCHAR(40) NULL,
                ADD COLUMN IF NOT EXISTS legacy_id BIGINT NULL,
                ADD UNIQUE KEY IF NOT EXISTS uq_{$t}_legacy (legacy_src, legacy_id)");
        }
    }
    public function down()
    {
        $this->db->query("ALTER TABLE nato_tenants DROP COLUMN IF EXISTS code, DROP COLUMN IF EXISTS tenant_type, DROP COLUMN IF EXISTS legacy_src, DROP COLUMN IF EXISTS legacy_id");
        $this->db->query("ALTER TABLE nato_users DROP COLUMN IF EXISTS code, DROP COLUMN IF EXISTS legacy_src, DROP COLUMN IF EXISTS legacy_id");
        foreach ($this->merged as $t) {
            $this->db->query("ALTER TABLE {$t} DROP COLUMN IF EXISTS legacy_src, DROP COLUMN IF EXISTS legacy_id");
        }
    }
}
