<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

/**
 * DemoSchoolSeeder
 *
 * Creates:
 *  - 1 demo school tenant  (Nataraja Dance Academy)
 *  - 1 school_admin        principal@nataraja.com   / demo123
 *  - 1 teacher             ravi.kumar@nataraja.com  / demo123
 *  - 1 assistant teacher   lakshmi.v@nataraja.com   / demo123
 *  - 1 location            Main Studio
 *  - 1 semester            2024-25 Annual Batch
 *  - 3 classes             Bharatanatyam Beginners, Kuchipudi Intermediate, Fusion Contemporary
 *  - 3 students            priya / ananya / kiran    / demo123
 *  - enrollments           each student in 2 classes
 *
 * Run with:  php spark db:seed DemoSchoolSeeder
 */
class DemoSchoolSeeder extends Seeder
{
    public function run(): void
    {
        $db = $this->db;
        $db->transStart();

        // ── 1. Tenant ────────────────────────────────────────────────────
        $db->table('nato_tenants')->insert([
            'type'     => 'school',
            'name'     => 'Nataraja Dance Academy',
            'slug'     => 'nataraja-academy',
            'email'    => 'info@nataraja.com',
            'phone'    => '+91 98765 00001',
            'address'  => '12, Jubilee Hills Road No. 36',
            'city'     => 'Hyderabad',
            'timezone' => 'America/New_York',
            'currency' => 'USD',
            'status'   => 'active',
        ]);
        $tenantId = (int) $db->insertID();

        // ── 2. School admin ──────────────────────────────────────────────
        $db->table('nato_users')->insert([
            'tenant_id'      => $tenantId,
            'role'           => 'school_admin',
            'email'          => 'principal@nataraja.com',
            'password'       => password_hash('demo123', PASSWORD_DEFAULT),
            'first_name'     => 'Anand',
            'last_name'      => 'Krishnamurthy',
            'phone'          => '+91 98765 00002',
            'status'         => 'active',
            'email_verified' => 1,
        ]);
        $adminId = (int) $db->insertID();
        $db->table('nato_user_profiles')->insert(['user_id' => $adminId, 'city' => 'Hyderabad']);

        // ── 3. Teacher ───────────────────────────────────────────────────
        $db->table('nato_users')->insert([
            'tenant_id'      => $tenantId,
            'role'           => 'teacher',
            'email'          => 'ravi.kumar@nataraja.com',
            'password'       => password_hash('demo123', PASSWORD_DEFAULT),
            'first_name'     => 'Ravi',
            'last_name'      => 'Kumar',
            'phone'          => '+91 98765 00003',
            'status'         => 'active',
            'email_verified' => 1,
        ]);
        $teacherId = (int) $db->insertID();
        $db->table('nato_user_profiles')->insert([
            'user_id'          => $teacherId,
            'specialization'   => 'Bharatanatyam, Kuchipudi',
            'experience_years' => 12,
            'city'             => 'Hyderabad',
        ]);

        // ── 4. Assistant Teacher ─────────────────────────────────────────
        $db->table('nato_users')->insert([
            'tenant_id'      => $tenantId,
            'role'           => 'asst_teacher',
            'email'          => 'lakshmi.v@nataraja.com',
            'password'       => password_hash('demo123', PASSWORD_DEFAULT),
            'first_name'     => 'Lakshmi',
            'last_name'      => 'Venkataraman',
            'phone'          => '+91 98765 00004',
            'status'         => 'active',
            'email_verified' => 1,
        ]);
        $asstTeacherId = (int) $db->insertID();
        $db->table('nato_user_profiles')->insert([
            'user_id'          => $asstTeacherId,
            'specialization'   => 'Fusion & Contemporary',
            'experience_years' => 5,
        ]);

        // ── 5. Location ──────────────────────────────────────────────────
        $db->table('nato_locations')->insert([
            'tenant_id' => $tenantId,
            'name'      => 'Main Studio',
            'address'   => '12, Jubilee Hills Road No. 36',
            'city'      => 'Hyderabad',
            'phone'     => '+91 98765 00001',
            'status'    => 1,
        ]);
        $locationId = (int) $db->insertID();

        // ── 6. Semester ──────────────────────────────────────────────────
        $db->table('nato_semesters')->insert([
            'tenant_id'  => $tenantId,
            'name'       => '2024-25 Annual Batch',
            'start_date' => '2024-06-01',
            'end_date'   => '2025-05-31',
            'status'     => 'active',
            'priority'   => 1,
        ]);
        $semesterId = (int) $db->insertID();

        // ── 7. Classes ───────────────────────────────────────────────────
        $classes = [
            [
                'name'         => 'Bharatanatyam Beginners',
                'description'  => 'Foundation course in Bharatanatyam — adavus, mudras, and basic compositions.',
                'schedule_day' => 'mon,wed,fri',
                'start_time'   => '17:00:00',
                'end_time'     => '18:00:00',
                'capacity'     => 20,
                'class_fee'    => 1500.00,
                'teacher_id'   => $teacherId,
            ],
            [
                'name'         => 'Kuchipudi Intermediate',
                'description'  => 'Intermediate Kuchipudi repertoire — jatiswaram, shabdam, varnams.',
                'schedule_day' => 'tue,thu,sat',
                'start_time'   => '18:00:00',
                'end_time'     => '19:15:00',
                'capacity'     => 15,
                'class_fee'    => 2000.00,
                'teacher_id'   => $teacherId,
            ],
            [
                'name'         => 'Fusion Contemporary',
                'description'  => 'Contemporary dance blending classical Indian styles with modern choreography.',
                'schedule_day' => 'sat,sun',
                'start_time'   => '10:00:00',
                'end_time'     => '11:30:00',
                'capacity'     => 25,
                'class_fee'    => 1200.00,
                'teacher_id'   => $asstTeacherId,
            ],
        ];

        $classIds = [];
        foreach ($classes as $cls) {
            $db->table('nato_classes')->insert(array_merge($cls, [
                'tenant_id'   => $tenantId,
                'semester_id' => $semesterId,
                'location_id' => $locationId,
                'status'      => 'active',
            ]));
            $classIds[] = (int) $db->insertID();
        }

        // ── 8. Students ──────────────────────────────────────────────────
        $students = [
            [
                'user' => [
                    'email'      => 'priya.sharma@demo.com',
                    'first_name' => 'Priya',
                    'last_name'  => 'Sharma',
                    'phone'      => '+91 99001 00011',
                    'uid'        => 'NDA2024001',
                ],
                'profile' => [
                    'dob'          => '2010-03-15',
                    'gender'       => 'female',
                    'blood_group'  => 'B+',
                    'address'      => '45, Banjara Hills, Road No. 12',
                    'city'         => 'Hyderabad',
                    'parent_name'  => 'Sunita Sharma',
                    'parent_email' => 'sunita.sharma@demo.com',
                    'parent_phone' => '+91 99001 00010',
                ],
                'enroll_classes' => [0, 2],  // Bharatanatyam Beginners + Fusion Contemporary
            ],
            [
                'user' => [
                    'email'      => 'ananya.rao@demo.com',
                    'first_name' => 'Ananya',
                    'last_name'  => 'Rao',
                    'phone'      => '+91 99001 00021',
                    'uid'        => 'NDA2024002',
                ],
                'profile' => [
                    'dob'          => '2009-07-22',
                    'gender'       => 'female',
                    'blood_group'  => 'O+',
                    'address'      => '8, Madhapur Colony',
                    'city'         => 'Hyderabad',
                    'parent_name'  => 'Venkat Rao',
                    'parent_email' => 'venkat.rao@demo.com',
                    'parent_phone' => '+91 99001 00020',
                ],
                'enroll_classes' => [0, 1],  // Bharatanatyam Beginners + Kuchipudi Intermediate
            ],
            [
                'user' => [
                    'email'      => 'kiran.mehta@demo.com',
                    'first_name' => 'Kiran',
                    'last_name'  => 'Mehta',
                    'phone'      => '+91 99001 00031',
                    'uid'        => 'NDA2024003',
                ],
                'profile' => [
                    'dob'          => '2011-11-05',
                    'gender'       => 'male',
                    'blood_group'  => 'A+',
                    'address'      => '22, Kondapur Main Road',
                    'city'         => 'Hyderabad',
                    'parent_name'  => 'Deepak Mehta',
                    'parent_email' => 'deepak.mehta@demo.com',
                    'parent_phone' => '+91 99001 00030',
                ],
                'enroll_classes' => [1, 2],  // Kuchipudi Intermediate + Fusion Contemporary
            ],
        ];

        foreach ($students as $s) {
            $db->table('nato_users')->insert([
                'tenant_id'      => $tenantId,
                'role'           => 'student',
                'email'          => $s['user']['email'],
                'password'       => password_hash('demo123', PASSWORD_DEFAULT),
                'first_name'     => $s['user']['first_name'],
                'last_name'      => $s['user']['last_name'],
                'phone'          => $s['user']['phone'],
                'uid'            => $s['user']['uid'],
                'status'         => 'active',
                'email_verified' => 1,
            ]);
            $studentId = (int) $db->insertID();

            $db->table('nato_user_profiles')->insert(array_merge(
                $s['profile'],
                ['user_id' => $studentId]
            ));

            foreach ($s['enroll_classes'] as $idx) {
                $db->table('nato_enrollments')->insert([
                    'tenant_id'   => $tenantId,
                    'student_id'  => $studentId,
                    'class_id'    => $classIds[$idx],
                    'semester_id' => $semesterId,
                    'location_id' => $locationId,
                    'status'      => 'active',
                    'enrolled_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            CLI::error('DemoSchoolSeeder failed — check your database for errors.');
            return;
        }

        CLI::write('');
        CLI::write('✅  Demo data inserted successfully!', 'green');
        CLI::write('');
        CLI::write('  School    : Nataraja Dance Academy', 'yellow');
        CLI::write('  Admin     : principal@nataraja.com   / demo123', 'yellow');
        CLI::write('  Teacher   : ravi.kumar@nataraja.com  / demo123', 'yellow');
        CLI::write('  Asst.     : lakshmi.v@nataraja.com   / demo123', 'yellow');
        CLI::write('  Students  : priya.sharma@demo.com    / demo123', 'yellow');
        CLI::write('              ananya.rao@demo.com       / demo123', 'yellow');
        CLI::write('              kiran.mehta@demo.com      / demo123', 'yellow');
        CLI::write('');
        CLI::write('  ⚠  Change passwords after first login!', 'red');
        CLI::write('');
    }
}
