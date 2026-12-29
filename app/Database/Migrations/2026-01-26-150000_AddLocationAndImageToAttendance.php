<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLocationAndImageToAttendance extends Migration
{
    public function up()
    {
        $fields = [
            'check_in_latitude' => [
                'type' => 'DECIMAL',
                'constraint' => '10,8',
                'null' => true,
                'after' => 'check_in_time'
            ],
            'check_in_longitude' => [
                'type' => 'DECIMAL',
                'constraint' => '11,8',
                'null' => true,
                'after' => 'check_in_latitude'
            ],
            'check_in_image' => [
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => true,
                'after' => 'check_in_longitude'
            ],
            'check_out_latitude' => [
                'type' => 'DECIMAL',
                'constraint' => '10,8',
                'null' => true,
                'after' => 'check_out_time'
            ],
            'check_out_longitude' => [
                'type' => 'DECIMAL',
                'constraint' => '11,8',
                'null' => true,
                'after' => 'check_out_latitude'
            ],
            'check_out_image' => [
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => true,
                'after' => 'check_out_longitude'
            ],
        ];

        $db = \Config\Database::connect();
        
        foreach ($fields as $column => $attributes) {
            if (!$db->fieldExists($column, 'epms_attendance')) {
                $this->forge->addColumn('epms_attendance', [$column => $attributes]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropColumn('epms_attendance', [
            'check_in_latitude', 
            'check_in_longitude', 
            'check_in_image', 
            'check_out_latitude', 
            'check_out_longitude', 
            'check_out_image'
        ]);
    }
}
