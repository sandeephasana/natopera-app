<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPeriodLeavesColumn extends Migration
{
    public function up()
    {
        $fields = [
            'period_leaves' => [
                'type' => 'DECIMAL',
                'constraint' => '4,1',
                'default' => 0.0,
                'after' => 'remaining_leaves'
            ],
        ];
        $this->forge->addColumn('epms_leave_balances', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('epms_leave_balances', 'period_leaves');
    }
}
