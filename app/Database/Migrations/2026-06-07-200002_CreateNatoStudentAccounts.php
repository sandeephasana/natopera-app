<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

/** Optional student portal logins (separate from staff nato_users auth). */
class CreateNatoStudentAccounts extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS nato_student_accounts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            student_id INT UNSIGNED NOT NULL,
            username VARCHAR(100) NULL, email VARCHAR(255) NULL, password VARCHAR(255) NULL,
            remember_token VARCHAR(100) NULL, last_login DATETIME NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at DATETIME NULL, updated_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_account_student (student_id),
            UNIQUE KEY uq_account_email (email),
            CONSTRAINT fk_account_student FOREIGN KEY (student_id) REFERENCES nato_students(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    public function down() { $this->forge->dropTable('nato_student_accounts', true); }
}
