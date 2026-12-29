<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateAdjustmentTypeEnum extends Migration
{
    public function up()
    {
        $fields = [
            'adjustment_type' => [
                'type' => 'VARCHAR',
                'constraint' => '50',
                'null' => false,
                // 'default' => 'credit' // Optional
            ],
        ];
        $this->forge->modifyColumn('epms_leave_logs', $fields);
    }

    public function down()
    {
        // Revert to ENUM (This might lose data if not careful, but strictly for rollback)
        $fields = [
            'adjustment_type' => [
                'type' => 'ENUM',
                'constraint' => ['credit', 'debit', 'accrual'],
                'null' => false,
            ],
        ];
        $this->forge->modifyColumn('epms_leave_logs', $fields);
    }
}
