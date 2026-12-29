<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

/** Shared staff/student tables gain a nullable student_id alongside user refs. */
class AddPolymorphicStudentRefs extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE nato_notifications ADD COLUMN IF NOT EXISTS student_id INT UNSIGNED NULL AFTER user_id");
        $this->db->query("ALTER TABLE nato_terms_acceptance ADD COLUMN IF NOT EXISTS student_id INT UNSIGNED NULL AFTER user_id");
        $this->db->query("ALTER TABLE nato_auth_tokens ADD COLUMN IF NOT EXISTS student_id INT UNSIGNED NULL AFTER user_id");
        $this->db->query("ALTER TABLE nato_messages ADD COLUMN IF NOT EXISTS sender_student_id INT UNSIGNED NULL AFTER sender_id, ADD COLUMN IF NOT EXISTS receiver_student_id INT UNSIGNED NULL AFTER receiver_id");
        $this->db->query("ALTER TABLE nato_notifications ADD CONSTRAINT fk_notif_student FOREIGN KEY (student_id) REFERENCES nato_students(id) ON DELETE CASCADE");
        $this->db->query("ALTER TABLE nato_terms_acceptance ADD CONSTRAINT fk_terms_student FOREIGN KEY (student_id) REFERENCES nato_students(id) ON DELETE CASCADE");
        $this->db->query("ALTER TABLE nato_auth_tokens ADD CONSTRAINT fk_token_student FOREIGN KEY (student_id) REFERENCES nato_students(id) ON DELETE CASCADE");
        $this->db->query("ALTER TABLE nato_messages ADD CONSTRAINT fk_msg_sstudent FOREIGN KEY (sender_student_id) REFERENCES nato_students(id) ON DELETE CASCADE, ADD CONSTRAINT fk_msg_rstudent FOREIGN KEY (receiver_student_id) REFERENCES nato_students(id) ON DELETE CASCADE");
    }
    public function down()
    {
        $this->db->query("ALTER TABLE nato_notifications DROP FOREIGN KEY IF EXISTS fk_notif_student, DROP COLUMN IF EXISTS student_id");
        $this->db->query("ALTER TABLE nato_terms_acceptance DROP FOREIGN KEY IF EXISTS fk_terms_student, DROP COLUMN IF EXISTS student_id");
        $this->db->query("ALTER TABLE nato_auth_tokens DROP FOREIGN KEY IF EXISTS fk_token_student, DROP COLUMN IF EXISTS student_id");
        $this->db->query("ALTER TABLE nato_messages DROP FOREIGN KEY IF EXISTS fk_msg_sstudent, DROP FOREIGN KEY IF EXISTS fk_msg_rstudent, DROP COLUMN IF EXISTS sender_student_id, DROP COLUMN IF EXISTS receiver_student_id");
    }
}
