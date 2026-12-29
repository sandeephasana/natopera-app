<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

/** Re-point student_id FKs from nato_users to nato_students.
 *  Run AFTER data has student_id = nato_students.id (see 12_migrate_v2.sql). */
class RepointStudentFksToStudents extends Migration
{
    private array $cascade = ['nato_enrollments'=>'fk_enroll_student','nato_attendance'=>'fk_att_student',
        'nato_orders'=>'fk_order_student','nato_payments'=>'fk_pay_student',
        'nato_reviews'=>'fk_rev_student','nato_payment_proofs'=>'fk_proof_student'];

    public function up()
    {
        foreach ($this->cascade as $t=>$fk) {
            $this->db->query("ALTER TABLE {$t} DROP FOREIGN KEY IF EXISTS {$fk}");
            $this->db->query("ALTER TABLE {$t} ADD CONSTRAINT {$fk} FOREIGN KEY (student_id) REFERENCES nato_students(id) ON DELETE CASCADE");
        }
        $this->db->query("ALTER TABLE nato_event_performers DROP FOREIGN KEY IF EXISTS fk_perf_student");
        $this->db->query("ALTER TABLE nato_event_performers ADD CONSTRAINT fk_perf_student FOREIGN KEY (student_id) REFERENCES nato_students(id) ON DELETE SET NULL");
    }
    public function down()
    {
        foreach ($this->cascade as $t=>$fk) {
            $this->db->query("ALTER TABLE {$t} DROP FOREIGN KEY IF EXISTS {$fk}");
            $this->db->query("ALTER TABLE {$t} ADD CONSTRAINT {$fk} FOREIGN KEY (student_id) REFERENCES nato_users(id) ON DELETE CASCADE");
        }
        $this->db->query("ALTER TABLE nato_event_performers DROP FOREIGN KEY IF EXISTS fk_perf_student");
        $this->db->query("ALTER TABLE nato_event_performers ADD CONSTRAINT fk_perf_student FOREIGN KEY (student_id) REFERENCES nato_users(id) ON DELETE SET NULL");
    }
}
