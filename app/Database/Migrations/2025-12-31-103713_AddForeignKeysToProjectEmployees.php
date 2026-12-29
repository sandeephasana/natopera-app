<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddForeignKeysToProjectEmployees extends Migration
{
    public function up()
    {
        // Using raw SQL to ensure compatibility with existing tables
        $this->db->query('ALTER TABLE `project_employees` ADD CONSTRAINT `fk_project_employees_project` FOREIGN KEY (`project_id`) REFERENCES `epms_projects`(`id`) ON DELETE CASCADE ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE `project_employees` ADD CONSTRAINT `fk_project_employees_employee` FOREIGN KEY (`employee_id`) REFERENCES `pc_tbl_employee`(`id`) ON DELETE CASCADE ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `project_employees` DROP FOREIGN KEY `fk_project_employees_project`');
        $this->db->query('ALTER TABLE `project_employees` DROP FOREIGN KEY `fk_project_employees_employee`');
    }
}
