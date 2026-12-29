<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Read-side aggregations that power the admin "Class View" management screen:
 * per-student stats (attendance %, fee status, product & event counts), the
 * class overview cards, and helpers to resolve a target set of students for
 * bulk product/event/notification actions.
 */
class ClassManageModel extends Model
{
    protected $table      = 'nato_enrollments';
    protected $primaryKey = 'id';

    /** Enrolled students + per-student management stats. */
    public function studentsWithStats(int $classId): array
    {
        $rows = $this->db->table('nato_enrollments e')
            ->select("e.id AS enrollment_id, e.status AS enrollment_status, e.discount, e.discount_type,
                      s.id AS student_id, CONCAT(s.first_name,' ',s.last_name) AS student_name,
                      s.student_login_id, s.photo AS avatar, s.student_code AS uid, s.parent_name, s.parent_phone, s.parent_email,
                      s.dob, s.grade_level,
                      (SELECT COUNT(*) FROM nato_attendance a WHERE a.student_id=s.id AND a.class_id=e.class_id AND a.status <> 'excused') AS att_total,
                      (SELECT COUNT(*) FROM nato_attendance a WHERE a.student_id=s.id AND a.class_id=e.class_id AND a.status IN('present','late')) AS att_present,
                      (SELECT COALESCE(SUM(o.due_amount),0) FROM nato_orders o WHERE o.student_id=s.id AND o.enrollment_id=e.id AND o.status IN('pending','partial','overdue')) AS fee_due,
                      (SELECT COUNT(*) FROM nato_orders o WHERE o.enrollment_id=e.id AND o.invoice_type='class_fee' AND o.status != 'cancelled') AS invoice_count,
                      (SELECT COUNT(*) FROM nato_product_assignments pa WHERE pa.student_id=s.id) AS product_count,
                      (SELECT COUNT(*) FROM nato_event_performers ep WHERE ep.student_id=s.id) AS event_count")
            ->join('nato_students s', 's.id = e.student_id')
            ->where('e.class_id', $classId)
            ->orderBy('s.first_name', 'ASC')
            ->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['att_pct'] = (int) $r['att_total'] > 0
                ? (int) round($r['att_present'] / $r['att_total'] * 100) : null;
            $r['fee_due'] = (float) $r['fee_due'];
            // V2.0.028: "Billing Pending" (not "Paid") whenever this enrollment has
            // no class_fee invoice at all (invoice_count===0). A "Paid" badge must
            // never be shown without an actual invoice — this enrollment's own
            // nato_orders rows are the same source Student 360 reads (see
            // StudentProfileModel::invoices()), so a never-invoiced enrollment can
            // never legitimately be "Paid" there either, regardless of whether the
            // semester is still mid setup-review or already complete.
            $r['billing_pending'] = $r['fee_due'] <= 0 && (int) $r['invoice_count'] === 0;
        }
        return $rows;
    }

    /**
     * Every student in the tenant, annotated with their enrolment state for one
     * class (V1.2.006 — mobile card roster).
     *
     * studentsWithStats() INNER JOINs the enrolment table, so it can only ever
     * return students already in the class. The mobile card list also has to
     * show who is NOT enrolled, so this LEFT JOINs instead and exposes
     * `is_enrolled`. Attendance and fee subqueries are scoped to this class /
     * enrolment, so an unenrolled student correctly reports no history rather
     * than another class's numbers.
     */
    /**
     * V4.3.000 — the OTHER classes each of these students is actively enrolled
     * in, for the enrolment screen. One query for the whole roster (keyed by
     * student_id), never one per student — the caller loops the returned map,
     * not the database.
     *
     * "Ongoing" means BOTH of the definitions this app already uses:
     *   • the enrolment is active — nato_enrollments.status = 'active'
     *     (as in ClassModel::enrolled_count / AdminStudentModel::enrolled_classes)
     *   • the class term covers today — start_date <= today <= end_date
     *     (as in AdminStudentModel::getEnrollments' class_display_status)
     * Both are required because an enrolment is never closed when its term ends,
     * so status alone would list finished classes as current. Dropped, completed
     * and inactive enrolments, archived classes, finished terms and not-yet-
     * started terms are all excluded. The class being enrolled into is excluded
     * by $excludeClassId so it never shows up as an existing commitment.
     *
     * Tenant-scoped on BOTH the enrolment and the class.
     *
     * @param  int[] $studentIds
     * @return array<int, array<int, array<string,mixed>>>  student_id => rows
     */
    public function otherActiveClassesFor(array $studentIds, int $tenantId, int $excludeClassId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $studentIds))));
        if (!$ids) {
            return [];
        }
        $today = date('Y-m-d');

        $rows = $this->db->table('nato_enrollments e')
            ->select('e.student_id, c.id AS class_id, c.name AS class_name,
                      c.schedule_day, c.start_time, c.end_time,
                      l.name AS location_name, sem.name AS semester_name')
            ->join('nato_classes c', 'c.id = e.class_id')
            ->join('nato_locations l', 'l.id = c.location_id', 'left')
            ->join('nato_semesters sem', 'sem.id = c.semester_id', 'left')
            ->whereIn('e.student_id', $ids)
            ->where('e.tenant_id', $tenantId)
            ->where('c.tenant_id', $tenantId)
            ->where('e.status', 'active')
            ->where('c.id !=', $excludeClassId)
            ->where('c.archived_at IS NULL', null, false)
            ->where(\App\Services\ClassService::semesterOpenSql('c'), null, false)   // V5.9.623
            // V4.3.002 — ONGOING only, not every class the student was ever
            // actively enrolled in. An enrolment keeps status='active' after its
            // term ends (nothing closes it), so a Jan–May class was still being
            // listed in August. This is the date rule the app already uses for
            // "Active Classes" on Student 360 (AdminStudentModel::getEnrollments:
            // today < start_date = upcoming, today > end_date = completed, else
            // active). NULL dates mean open-ended and stay included.
            // The date comes from PHP so it matches every other date check in
            // the app — this DB server runs a different timezone to PHP.
            ->groupStart()
                ->where('c.start_date IS NULL', null, false)
                ->orWhere('c.start_date <=', $today)
            ->groupEnd()
            ->groupStart()
                ->where('c.end_date IS NULL', null, false)
                ->orWhere('c.end_date >=', $today)
            ->groupEnd()
            ->orderBy('c.name', 'ASC')
            ->get()->getResultArray();

        // V4.3.001 — build the short chip label HERE so the desktop row and the
        // mobile card render the identical string and neither has to re-derive
        // it. Class names in this school embed the day, time and term already,
        // so the chip shows the schedule facts (which is what reveals a clash)
        // and keeps the full name for the tooltip.
        $out = [];
        foreach ($rows as $r) {
            $bits = [];
            if (!empty($r['schedule_day'])) {
                $bits[] = ucfirst(substr(trim(explode(',', (string) $r['schedule_day'])[0]), 0, 3));
            }
            if (!empty($r['start_time'])) {
                $bits[] = date('g:i A', strtotime($r['start_time']));
            }
            if (!empty($r['location_name'])) {
                // "Natyanjali Studio 1" → "Studio 1"; otherwise keep it short.
                $loc = (string) $r['location_name'];
                if (preg_match('/(studio\s*\w+|online)/i', $loc, $m)) { $loc = ucwords(strtolower($m[1])); }
                $bits[] = $loc;
            }
            if (!empty($r['semester_name'])) {
                // "Aug to Dec 2026 Fall Semester Studio 1" → "Aug–Dec 2026"
                $sem = (string) $r['semester_name'];
                if (preg_match('/([A-Za-z]{3})[a-z]*\s*(?:to|-|–)\s*([A-Za-z]{3})[a-z]*\s*(\d{4})/i', $sem, $m)) {
                    $sem = ucfirst(strtolower($m[1])) . '–' . ucfirst(strtolower($m[2])) . ' ' . $m[3];
                } elseif (preg_match('/(\d{4})/', $sem, $m)) {
                    $sem = $m[1];
                }
                $bits[] = $sem;
            }
            $r['short_label'] = implode(' · ', array_filter($bits)) ?: ($r['class_name'] ?: 'Class');
            $out[(int) $r['student_id']][] = $r;
        }
        return $out;
    }

    public function rosterForClass(int $classId, int $tenantId): array
    {
        $rows = $this->db->table('nato_students s')
            ->select("s.id AS student_id, CONCAT(s.first_name,' ',s.last_name) AS student_name,
                      s.student_login_id, s.photo AS avatar, s.student_code AS uid,
                      s.parent_name, s.parent_phone, s.parent_email,
                      s.status AS student_status, s.dob, s.grade_level,
                      e.id AS enrollment_id, e.status AS enrollment_status,
                      (SELECT COUNT(*) FROM nato_attendance a
                        WHERE a.student_id=s.id AND a.class_id={$classId}
                          AND a.status <> 'excused') AS att_total,
                      (SELECT COUNT(*) FROM nato_attendance a
                        WHERE a.student_id=s.id AND a.class_id={$classId}
                          AND a.status IN('present','late')) AS att_present,
                      (SELECT COALESCE(SUM(o.due_amount),0) FROM nato_orders o
                        WHERE o.student_id=s.id AND o.enrollment_id=e.id
                          AND o.status IN('pending','partial','overdue')) AS fee_due,
                      (SELECT COUNT(*) FROM nato_orders o
                        WHERE o.enrollment_id=e.id AND o.invoice_type='class_fee'
                          AND o.status != 'cancelled') AS invoice_count,
                      (SELECT COUNT(*) FROM nato_product_assignments pa
                        WHERE pa.student_id=s.id) AS product_count,
                      (SELECT COUNT(*) FROM nato_event_performers ep
                        WHERE ep.student_id=s.id) AS event_count")
            ->join('nato_enrollments e', 'e.student_id = s.id AND e.class_id = ' . $classId, 'left')
            ->where('s.tenant_id', $tenantId)
            ->orderBy('s.first_name', 'ASC')
            ->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['is_enrolled'] = ! empty($r['enrollment_id']);
            $r['att_pct']     = (int) $r['att_total'] > 0
                ? (int) round($r['att_present'] / $r['att_total'] * 100) : null;
            $r['fee_due']     = (float) $r['fee_due'];
            // V2.0.028: "Billing Pending" (not "Paid") whenever this enrollment has
            // no class_fee invoice at all — same rule as studentsWithStats(), kept
            // in sync since both feed the same /admin/classes/view/{id} page (this
            // one for the <768px mobile card list).
            $r['billing_pending'] = $r['is_enrolled'] && $r['fee_due'] <= 0
                && (int) $r['invoice_count'] === 0;
        }

        return $rows;
    }

    /** Overview cards for the class header. */
    public function overview(int $classId, int $tenantId): array
    {
        $att = $this->db->query(
            "SELECT " . \App\Services\MetricRules::countedSql('status') . " t, " . \App\Services\MetricRules::attendedSql('status') . " p
             FROM nato_attendance WHERE class_id=? AND tenant_id=?", [$classId, $tenantId]
        )->getRowArray();

        return [
            'total_students'  => (int) $this->db->table('nato_enrollments')
                ->where('class_id', $classId)->where('status', 'active')->countAllResults(),
            'attendance_pct'  => ((int) ($att['t'] ?? 0)) > 0 ? (int) round($att['p'] / $att['t'] * 100) : null,
            'pending_fees'    => (float) ($this->db->query(
                "SELECT COALESCE(SUM(o.due_amount),0) d
                 FROM nato_orders o JOIN nato_enrollments e ON e.id=o.enrollment_id
                 WHERE e.class_id=? AND o.status IN('pending','partial','overdue')", [$classId]
            )->getRow()->d ?? 0),
            'assigned_products' => (int) ($this->db->query(
                "SELECT COUNT(*) n FROM nato_product_assignments pa
                 WHERE pa.student_id IN (SELECT student_id FROM nato_enrollments WHERE class_id=?)", [$classId]
            )->getRow()->n ?? 0),
            'upcoming_events' => (int) ($this->db->query(
                "SELECT COUNT(DISTINCT ev.id) n
                 FROM nato_events ev
                 JOIN nato_event_performers ep ON ep.event_id=ev.id
                 WHERE ev.tenant_id=? AND ev.event_date >= CURDATE()
                   AND ep.student_id IN (SELECT student_id FROM nato_enrollments WHERE class_id=?)", [$tenantId, $classId]
            )->getRow()->n ?? 0),
        ];
    }

    /** Active-enrollment student ids for a class. */
    public function activeStudentIds(int $classId): array
    {
        return array_map('intval', array_column(
            $this->db->table('nato_enrollments')->select('student_id')
                ->where('class_id', $classId)->whereNotIn('status', ['cancelled', 'dropped'])
                ->get()->getResultArray(),
            'student_id'
        ));
    }

    /**
     * Resolve the target students for a bulk action: 'all' → every active student,
     * otherwise the posted ids intersected with this class's roster (safety).
     */
    public function resolveTargets(int $classId, string $target, array $postedIds): array
    {
        $valid = $this->activeStudentIds($classId);
        if ($target === 'all') {
            return $valid;
        }
        $ids = array_map('intval', $postedIds);
        return array_values(array_intersect($valid, $ids));
    }

    /** Map of student_id → ['name','email','parent_email'] for a set of ids. */
    public function studentContacts(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $rows = $this->db->table('nato_students')
            ->select("id, CONCAT(first_name,' ',last_name) AS name, email, parent_email")
            ->whereIn('id', $ids)->get()->getResultArray();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id']] = $r;
        }
        return $map;
    }
}
