<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProjectEmployeesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'project_id' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'employee_id' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'assigned_at' => [
                'type' => 'DATETIME',
                'null' => true,
                'default' => null, // Let DB handle default if needed, or set in model
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['project_id', 'employee_id']);
        $this->forge->createTable('project_employees', true);
    }

    public function down()
    {
        $this->forge->dropTable('project_employees');
    }
}
