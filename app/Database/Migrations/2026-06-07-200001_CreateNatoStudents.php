<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

/** Refactor: students become a business entity (out of nato_users). */
class CreateNatoStudents extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS nato_students (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NOT NULL,
            student_code VARCHAR(20) NULL,
            first_name VARCHAR(100) NULL, last_name VARCHAR(100) NULL,
            gender ENUM('male','female','other') NULL, dob DATE NULL, blood_group VARCHAR(10) NULL,
            email VARCHAR(255) NULL, phone VARCHAR(30) NULL, photo VARCHAR(500) NULL,
            address TEXT NULL, city VARCHAR(100) NULL, state_id INT UNSIGNED NULL,
            country_id INT UNSIGNED NULL, zip VARCHAR(20) NULL,
            parent_name VARCHAR(200) NULL, parent_email VARCHAR(255) NULL, parent_phone VARCHAR(30) NULL,
            emergency_contact VARCHAR(30) NULL,
            status ENUM('pending','active','inactive','suspended') NOT NULL DEFAULT 'active',
            legacy_src VARCHAR(40) NULL, legacy_id BIGINT NULL,
            created_at DATETIME NULL, updated_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_student_code (student_code),
            UNIQUE KEY uq_student_legacy (legacy_src, legacy_id),
            KEY k_student_tenant (tenant_id),
            CONSTRAINT fk_student_tenant FOREIGN KEY (tenant_id) REFERENCES nato_tenants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    public function down() { $this->forge->dropTable('nato_students', true); }
}
