<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentModel extends Model
{
    // Refactor: students are now a business entity in nato_students (no longer
    // role='student' rows in nato_users). Personal data lives on this table;
    // enrolment/order/payment/attendance still key on student_id = nato_students.id.
    protected $table      = 'nato_students';
    protected $primaryKey = 'id';
    protected $useTimestamps = true;

    public function getStudentById(int $id): ?array
    {
        return $this->getStudentsByIds([$id])[$id] ?? null;
    }

    /**
     * The same enriched student row as getStudentById(), for many ids in one
     * query — E013.5 §4.
     *
     * getStudentById() delegates here deliberately: this select is not a plain
     * `SELECT *`. It aliases student_code→uid and photo→avatar and joins the
     * school's name/logo, and the report card renders exactly those. A bulk
     * caller that hand-rolled its own student query would lose them silently.
     *
     * @param int[] $ids
     * @param int|null $tenantId when given, rows outside it are dropped
     * @return array<int, array<string,mixed>> keyed by student id
     */
    public function getStudentsByIds(array $ids, ?int $tenantId = null): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }

        $q = $this->db->table('nato_students s')
            ->select('s.id, s.tenant_id, s.student_login_id, s.first_name, s.last_name, s.phone,
                      s.student_code AS uid, s.photo AS avatar, s.photo AS profile_pic, s.status, s.created_at,
                      s.dob, s.grade_level, s.gender, s.blood_group, s.address, s.city,
                      s.parent_name, s.parent_email, s.parent_phone, s.emergency_contact,
                      t.name AS school_name, t.logo AS school_logo,
                      acc.last_login AS last_login_at')
            ->join('nato_tenants t',           't.id = s.tenant_id',     'left')
            ->join('nato_student_accounts acc', 'acc.student_id = s.id',  'left')
            ->whereIn('s.id', $ids);
        if ($tenantId !== null) {
            $q->where('s.tenant_id', $tenantId);
        }

        $out = [];
        foreach ($q->get()->getResultArray() as $r) {
            $out[(int) $r['id']] = $r;
        }
        return $out;
    }

    public function getEnrolledClasses(int $studentId): array
    {
        return $this->enrolledClassesFor([$studentId])[$studentId] ?? [];
    }

    /**
     * Active enrolled classes for many students in one query — E013.5 §4.
     *
     * getEnrolledClasses() delegates here so the (long) SELECT exists once and
     * a bulk caller cannot end up with a subtly different set of columns.
     *
     * @param int[] $studentIds
     * @return array<int, array<int, array<string,mixed>>> keyed by student id
     */
    public function enrolledClassesFor(array $studentIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $studentIds))));
        if (!$ids) {
            return [];
        }

        $rows = $this->db->table('nato_enrollments e')
            ->select('e.student_id,
                      e.id AS enrollment_id, e.status AS enrollment_status, e.enrolled_at, e.discount, e.discount_type,
                      c.id AS class_id, c.name AS class_name, c.schedule_day, c.start_time, c.end_time,
                      c.start_date, c.end_date, c.fee_due_date, c.class_fee, c.cc_fee,
                      s.name AS semester_name,
                      l.name AS location_name,
                      CONCAT(t.first_name," ",t.last_name) AS teacher_name, t.avatar AS teacher_avatar,
                      c.teacher_id AS teacher_id')
            ->join('nato_classes c',   'c.id = e.class_id',       'left')
            ->join('nato_semesters s', 's.id = e.semester_id',    'left')
            ->join('nato_locations l', 'l.id = e.location_id',    'left')
            ->join('nato_users t',     't.id = c.teacher_id',     'left')
            ->whereIn('e.student_id', $ids)
            ->where('e.status', 'active')
            ->orderBy('c.start_time', 'ASC')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $sid = (int) $r['student_id'];
            // student_id is this method's own grouping key, not part of the
            // per-class shape getEnrolledClasses() has always returned.
            unset($r['student_id']);
            $out[$sid][] = $r;
        }
        return $out;
    }

    public function getEnrollmentHistory(int $studentId): array
    {
        return $this->db->table('nato_enrollments e')
            ->select('e.id AS enrollment_id, e.status AS enrollment_status, e.enrolled_at, e.updated_at, e.discount, e.discount_type,
                      c.name AS class_name, c.class_fee, c.schedule_day, c.start_time,
                      s.name AS semester_name,
                      CONCAT(t.first_name," ",t.last_name) AS teacher_name')
            ->join('nato_classes c',   'c.id = e.class_id',    'left')
            ->join('nato_semesters s', 's.id = e.semester_id', 'left')
            ->join('nato_users t',     't.id = c.teacher_id',  'left')
            ->where('e.student_id', $studentId)
            ->orderBy('e.enrolled_at', 'DESC')
            ->get()->getResultArray();
    }

    public function getProfileStats(int $studentId): array
    {
        $db = $this->db;
        return [
            'active_classes'  => $db->table('nato_enrollments')->where('student_id', $studentId)->where('status', 'active')->countAllResults(),
            'total_classes'   => $db->table('nato_enrollments')->where('student_id', $studentId)->countAllResults(),
            'present_month'   => (int)($db->query("SELECT COUNT(*) AS c FROM nato_attendance WHERE student_id=? AND status='present' AND MONTH(attended_date)=MONTH(NOW()) AND YEAR(attended_date)=YEAR(NOW())", [$studentId])->getRow()->c ?? 0),
            'fees_due'        => (float)($db->query("SELECT COALESCE(SUM(due_amount),0) AS t FROM nato_orders WHERE student_id=? AND status IN ('pending','overdue','partial')", [$studentId])->getRow()->t ?? 0),
        ];
    }

    public function getAttendanceSummary(int $studentId, int $month, int $year): array
    {
        $rows = $this->db->table('nato_attendance')
            ->select('status, COUNT(*) AS total')
            ->where('student_id', $studentId)
            ->where('MONTH(attended_date)', $month)
            ->where('YEAR(attended_date)', $year)
            ->groupBy('status')
            ->get()->getResultArray();

        $summary = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'total' => 0];
        foreach ($rows as $r) {
            $summary[$r['status']] = (int) $r['total'];
            $summary['total'] += (int) $r['total'];
        }
        return $summary;
    }

    public function getAttendanceHistory(int $studentId, int $month, int $year): array
    {
        return $this->db->table('nato_attendance a')
            ->select('a.attended_date, a.status, a.note, c.name AS class_name')
            ->join('nato_classes c', 'c.id = a.class_id', 'left')
            ->where('a.student_id', $studentId)
            ->where('MONTH(a.attended_date)', $month)
            ->where('YEAR(a.attended_date)', $year)
            ->orderBy('a.attended_date', 'DESC')
            ->get()->getResultArray();
    }

    public function getOutstandingFees(int $studentId): array
    {
        return $this->db->table('nato_orders o')
            ->select('o.id, o.invoice_type, o.payable_amount, o.paid_amount, o.due_amount, o.status, o.due_date, o.created_at,
                      o.notes, c.name AS class_name')
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_classes c',     'c.id = e.class_id',      'left')
            ->where('o.student_id', $studentId)
            ->whereIn('o.status', ['pending', 'partial', 'overdue'])
            ->orderBy('o.due_date', 'ASC')
            ->get()->getResultArray();
    }

    /** A single invoice (order) that belongs to this student, for the pay screen. */
    public function getOrderForPayment(int $orderId, int $studentId): ?array
    {
        $row = $this->db->table('nato_orders o')
            ->select('o.id, o.bill_id, o.invoice_type, o.payable_amount, o.paid_amount, o.due_amount,
                      o.status, o.due_date, o.tenant_id, o.notes,
                      c.name AS class_name')
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_classes c',     'c.id = e.class_id',      'left')
            ->where('o.id', $orderId)
            ->where('o.student_id', $studentId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function getPaymentHistory(int $studentId, int $limit = 20): array
    {
        return $this->db->table('nato_payments p')
            ->select('p.id, p.amount, p.method, p.status, p.paid_at, p.transaction_ref,
                      o.invoice_type, o.bill_id')
            ->join('nato_orders o', 'o.id = p.order_id', 'left')
            ->where('p.student_id', $studentId)
            ->where('p.status', 'completed')
            ->orderBy('p.paid_at', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    public function getUpcomingEvents(int $tenantId, int $limit = 5): array
    {
        return $this->db->table('nato_events')
            ->select('id, name, type, venue, event_date, start_time, banner_image, status')
            ->where('tenant_id', $tenantId)
            ->where('event_date >=', date('Y-m-d'))
            ->whereIn('status', ['planning', 'open'])
            ->orderBy('event_date', 'ASC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    public function getAnnouncements(int $tenantId, int $limit = 5): array
    {
        return $this->db->table('nato_announcements')
            ->select('id, title, body, published_at, created_at')
            ->where('tenant_id', $tenantId)
            ->where('(FIND_IN_SET("all", audience) OR FIND_IN_SET("students", audience))')
            ->where('(expires_at IS NULL OR expires_at > NOW())')
            ->orderBy('pinned', 'DESC')
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    public function updateProfile(int $studentId, array $data): void
    {
        // avatar / profile_pic both map to the single nato_students.photo column
        if (isset($data['avatar']))      { $data['photo'] = $data['avatar']; }
        if (isset($data['profile_pic'])) { $data['photo'] = $data['profile_pic']; }

        $fields = array_intersect_key($data, array_flip([
            'first_name', 'last_name', 'phone', 'phone_country_code', 'photo', 'dob', 'grade_level', 'gender', 'blood_group',
            'address', 'city', 'parent_name', 'parent_email', 'parent_phone', 'parent_phone_country_code',
            'emergency_contact', 'emergency_contact_country_code',
        ]));

        if ($fields) {
            $this->db->table('nato_students')->where('id', $studentId)->update($fields);
        }
    }
}
