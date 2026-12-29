<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNatoSavedViews extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'module'     => ['type' => 'VARCHAR', 'constraint' => 50],
            'view_name'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'filters'    => ['type' => 'TEXT', 'null' => true], // Stored as JSON
            'is_default' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_pinned'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_shared'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'module']);
        $this->forge->createTable('nato_saved_views');
    }

    public function down()
    {
        $this->forge->dropTable('nato_saved_views');
    }
}
