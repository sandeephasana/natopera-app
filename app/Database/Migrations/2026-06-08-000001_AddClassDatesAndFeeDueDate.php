<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

/** Class duration (start/end) + single fee due date.
 *  class_fee is the COMPLETE fee for the whole class — not monthly/yearly. */
class AddClassDatesAndFeeDueDate extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE nato_classes
            ADD COLUMN IF NOT EXISTS start_date DATE NULL AFTER name,
            ADD COLUMN IF NOT EXISTS end_date DATE NULL AFTER start_date,
            ADD COLUMN IF NOT EXISTS fee_due_date DATE NULL AFTER fee_due_day");
    }
    public function down()
    {
        $this->db->query("ALTER TABLE nato_classes
            DROP COLUMN IF EXISTS start_date, DROP COLUMN IF EXISTS end_date, DROP COLUMN IF EXISTS fee_due_date");
    }
}
