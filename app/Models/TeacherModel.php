<?php

namespace App\Models;

use CodeIgniter\Model;

class TeacherModel extends Model
{
    protected $table         = 'nato_users';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;

    public function getForTenant(int $tenantId, bool $archived = false): array
    {
        return $this->baseForTenant($tenantId, $archived)
            ->select('u.id, u.first_name, u.last_name, u.email, u.phone, u.avatar,
                      u.role, u.designation, u.status, u.last_login_at, u.created_at,
                      p.specialization, p.experience_years, p.bio, p.profile_pic,
                      (SELECT COUNT(*) FROM nato_classes c WHERE (c.teacher_id = u.id OR EXISTS (SELECT 1 FROM nato_class_teachers ctx WHERE ctx.class_id = c.id AND ctx.user_id = u.id)) AND c.status = "active") AS active_classes,
                      (SELECT COUNT(DISTINCT e.student_id) FROM nato_classes c
                       JOIN nato_enrollments e ON e.class_id = c.id AND e.status = "active"
                       WHERE (c.teacher_id = u.id OR EXISTS (SELECT 1 FROM nato_class_teachers ctx WHERE ctx.class_id = c.id AND ctx.user_id = u.id))) AS student_count')
            ->join('nato_user_profiles p', 'p.user_id = u.id', 'left')
            ->orderBy('u.first_name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * V5.9.000 — DISTINCT students taught by the listed (non-archived) teachers:
     * the same per-teacher rule as getForTenant().student_count (lead or team
     * member, active enrollment), but each student counted once school-wide —
     * summing the per-teacher column double-counted shared students (412 vs 155).
     */
    public function distinctStudentsTaught(int $tenantId, bool $archived = false): int
    {
        $ids = array_map('intval', array_column($this->baseForTenant($tenantId, $archived)->select('u.id')->get()->getResultArray(), 'id'));
        if (!$ids) {
            return 0;
        }
        $in = implode(',', $ids);
        return (int) ($this->db->query(
            "SELECT COUNT(DISTINCT e.student_id) AS n FROM nato_classes c
               JOIN nato_enrollments e ON e.class_id = c.id AND e.status = 'active'
              WHERE c.tenant_id = ? AND (c.teacher_id IN ($in)
                 OR EXISTS (SELECT 1 FROM nato_class_teachers ctx WHERE ctx.class_id = c.id AND ctx.user_id IN ($in)))",
            [$tenantId]
        )->getRow()->n ?? 0);
    }

    /**
     * Tenant + role + archived scoping, shared by the list and by idsForTenant so
     * "Select all" can never return an id the list itself would not show.
     *
     * E013 §3: archived teachers are hidden from the operational list and are the
     * only thing the archived list shows.
     */
    private function baseForTenant(int $tenantId, bool $archived): \CodeIgniter\Database\BaseBuilder
    {
        return $this->db->table('nato_users u')
            ->where('u.tenant_id', $tenantId)
            ->whereIn('u.role', ['teacher', 'asst_teacher'])
            ->where('u.archived_at IS ' . ($archived ? 'NOT NULL' : 'NULL'), null, false);
    }

    /**
     * Ids matching the current list scope — feeds the toolbar's "Select all" (E013.1 §1).
     * Capped at the same 500 records BulkOperationService will accept in one run.
     */
    public function idsForTenant(int $tenantId, bool $archived = false, int $limit = 500): array
    {
        $rows = $this->baseForTenant($tenantId, $archived)
            ->select('u.id')->orderBy('u.first_name', 'ASC')->limit($limit)
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'id'));
    }

    public function getDetail(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_users u')
            ->select('u.*, p.specialization, p.experience_years, p.bio, p.dob,
                      p.gender, p.address, p.city, p.profile_pic,
                      p.certifications, p.emergency_contact, p.id_doc_type, p.id_doc_number')
            ->join('nato_user_profiles p', 'p.user_id = u.id', 'left')
            ->where('u.id', $id)
            ->where('u.tenant_id', $tenantId)
            ->whereIn('u.role', ['teacher', 'asst_teacher'])
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function getSchedule(int $teacherId): array
    {
        return $this->db->table('nato_classes c')
            ->select('c.id, c.name, c.teacher_id, c.schedule_day, c.start_time, c.end_time,
                      c.class_fee, c.status, c.start_date, c.end_date, c.archived_at,
                      (SELECT ct.role FROM nato_class_teachers ct WHERE ct.class_id = c.id AND ct.user_id = ' . (int) $teacherId . ' LIMIT 1) AS my_role,
                      s.name AS semester_name, s.status AS semester_status,
                      l.name AS location_name,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id AND e.status = "active") AS enrolled')
            ->join('nato_semesters s', 's.id = c.semester_id', 'left')
            ->join('nato_locations l', 'l.id = c.location_id', 'left')
            ->where(\App\Services\ClassTeacherService::teachesSql($teacherId), null, false)   // V5.7.000: whole class team
            ->where('c.status', 'active')
            ->orderBy('c.start_time', 'ASC')
            ->get()->getResultArray();
    }

    public function createTeacher(array $user, array $profile): int
    {
        $db = $this->db;
        $db->transStart();

        $user['password'] = password_hash($user['password'], PASSWORD_DEFAULT);
        $user['role']     = $user['role'] ?? 'teacher';
        $user['status']   = $user['status'] ?? 'active';
        $user['email_verified'] = 1;

        $userId = $db->table('nato_users')->insert($user);
        $userId = $db->insertID();

        if (!empty(array_filter($profile))) {
            $profile['user_id'] = $userId;
            $db->table('nato_user_profiles')->insert($profile);
        }

        $db->transComplete();
        return (int) $userId;
    }

    public function updateTeacher(int $id, array $user, array $profile): void
    {
        $db = $this->db;

        if (!empty($user['password'])) {
            $user['password'] = password_hash($user['password'], PASSWORD_DEFAULT);
        } else {
            unset($user['password']);
        }

        $db->table('nato_users')->where('id', $id)->update($user);

        $exists = $db->table('nato_user_profiles')->where('user_id', $id)->countAllResults();
        if ($exists) {
            $db->table('nato_user_profiles')->where('user_id', $id)->update($profile);
        } else {
            $profile['user_id'] = $id;
            $db->table('nato_user_profiles')->insert($profile);
        }
    }

    public function toggleStatus(int $id, int $tenantId): string
    {
        $teacher = $this->db->table('nato_users')
            ->where('id', $id)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$teacher) return 'not found';
        $new = $teacher['status'] === 'active' ? 'inactive' : 'active';
        $this->db->table('nato_users')->where('id', $id)->update(['status' => $new]);
        return $new;
    }

    public function uploadAvatar(int $id, $file): string
    {
        // E014.3: reject non-images before they land in the web-served uploads
        // dir (same allow-list as TenantModel::uploadLogo).
        if (!in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            return '';
        }
        $path = 'uploads/teachers/';
        if (!is_dir(FCPATH . $path)) mkdir(FCPATH . $path, 0777, true);
        $fname = 'teacher_' . $id . '_' . time() . '.' . $file->getExtension();
        $file->move(FCPATH . $path, $fname);
        $filePath = $path . $fname;
        $this->db->table('nato_users')->where('id', $id)->update(['avatar' => $filePath]);
        return $filePath;
    }

    // Today's classes for a teacher
    /**
     * V5.9.100 — the teacher's class sessions held today, using the SAME rule as
     * the admin side (BusinessRules::todaysClasses → heldOnDate): active class
     * inside its own dates, semester not archived and today inside the semester
     * term, active location, cancelled / missed / moved sessions left out and
     * makeups moved onto today added. Then kept to the classes this teacher
     * teaches (lead or co-teacher, ClassTeacherService::teachesSql). "Today" is
     * date('Y-m-d') in the school's timezone (set per request in BaseController).
     */
    public function getTodayClasses(int $teacherId): array
    {
        $tenantId = (int) ($this->db->table('nato_users')->select('tenant_id')->where('id', $teacherId)->get()->getRow()->tenant_id ?? 0);
        if ($tenantId <= 0) {
            return [];
        }
        $mine = array_flip(array_map('intval', array_column($this->db->table('nato_classes c')
            ->select('c.id')
            ->where('c.tenant_id', $tenantId)
            ->where(\App\Services\ClassTeacherService::teachesSql($teacherId), null, false)   // V5.7.000
            ->get()->getResultArray(), 'id')));
        if (! $mine) {
            return [];
        }
        return array_values(array_filter(
            (new \App\Services\BusinessRules())->todaysClasses($tenantId),
            static fn ($c) => isset($mine[(int) $c['id']])
        ));
    }

    public function getAttendanceSummaryForTeacher(int $teacherId, int $month, int $year): array
    {
        $row = $this->db->query("
            SELECT
              SUM(a.status = 'present') AS present,
              SUM(a.status = 'absent')  AS absent,
              SUM(a.status = 'late')    AS late,
              SUM(a.status = 'excused') AS excused,
              COUNT(*)                  AS total
            FROM nato_attendance a
            JOIN nato_classes c ON c.id = a.class_id
            WHERE " . \App\Services\ClassTeacherService::teachesSql($teacherId) . "
              AND MONTH(a.attended_date) = ?
              AND YEAR(a.attended_date)  = ?
        ", [$month, $year])->getRowArray();
        $row = $row ?? ['present'=>0,'absent'=>0,'late'=>0,'excused'=>0,'total'=>0];
        // V5.9.000 — MetricRules rate (late = attended, excused not counted), whole %; null = nothing counted.
        $rate = \App\Services\MetricRules::attendanceRate((int) $row['present'], (int) $row['late'], (int) $row['absent'], (int) $row['excused'], 0);
        $row['attendance_rate'] = $rate === null ? null : (int) $rate;
        return $row;
    }

    /** Students enrolled in this teacher's active classes, with per-class attendance. */
    public function roster(int $teacherId): array
    {
        return $this->db->query("
            SELECT s.id AS student_id, CONCAT(s.first_name,' ',s.last_name) AS student_name,
                   s.photo, s.student_code AS uid, c.id AS class_id, c.name AS class_name,
                   (SELECT COUNT(*) FROM nato_attendance a WHERE a.student_id=s.id AND a.class_id=c.id AND a.status <> 'excused') att_total,
                   (SELECT COUNT(*) FROM nato_attendance a WHERE a.student_id=s.id AND a.class_id=c.id AND a.status IN('present','late')) att_present
            FROM nato_enrollments e
            JOIN nato_students s ON s.id = e.student_id
            JOIN nato_classes  c ON c.id = e.class_id
            WHERE " . \App\Services\ClassTeacherService::teachesSql($teacherId) . " AND e.status = 'active' AND s.status = 'active'
            ORDER BY s.first_name, c.name
        ")->getResultArray();
    }

    /** True if the student is enrolled in one of the teacher's active classes (note authz). */
    public function teachesStudent(int $teacherId, int $studentId): bool
    {
        return $this->db->table('nato_enrollments e')
            ->join('nato_classes c', 'c.id = e.class_id')
            ->where(\App\Services\ClassTeacherService::teachesSql($teacherId), null, false)->where('e.student_id', $studentId)->where('e.status', 'active')
            ->countAllResults() > 0;
    }
}
