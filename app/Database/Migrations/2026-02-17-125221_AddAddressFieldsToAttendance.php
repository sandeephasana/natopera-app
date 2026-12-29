<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAddressFieldsToAttendance extends Migration
{
    public function up()
    {
        $fields = [
            'check_in_address' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'check_in_longitude'
            ],
            'check_out_address' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'check_out_longitude'
            ],
        ];
        $this->forge->addColumn('epms_attendance', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('epms_attendance', 'check_in_address');
        $this->forge->dropColumn('epms_attendance', 'check_out_address');
    }
}
