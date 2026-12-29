<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProjectExpendituresTable extends Migration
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
            'date' => [
                'type' => 'DATE',
            ],
            'purpose' => [
                'type'       => 'VARCHAR',
                'constraint' => '255',
            ],
            'amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('project_id');
        $this->forge->createTable('epms_project_expenditures', true);
    }

    public function down()
    {
        $this->forge->dropTable('epms_project_expenditures');
    }
}
