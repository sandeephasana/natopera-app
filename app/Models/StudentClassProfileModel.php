<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Assembles the student-facing "Class 360°" view — everything a student needs
 * to know about ONE enrolled class on a single page: info, teacher, schedule,
 * attendance, fees, materials (documents/audio/video/assignments), announcements,
 * event participation and upcoming sessions.
 *
 * Access is gated on enrolment: assemble() returns null unless the student is
 * (or was) enrolled in the class.
 */
class StudentClassProfileModel extends Model
{
    protected $table      = 'nato_classes';
    protected $primaryKey = 'id';

    /** Day-set token order used by nato_classes.schedule_day. */
    private const DAY_TOKENS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    /** The enrolment + class header, or null if the student isn't enrolled. */
    public function enrollmentFor(int $studentId, int $classId): ?array
    {
        $row = $this->db->table('nato_enrollments e')
            ->select("e.id AS enrollment_id, e.status AS enrollment_status, e.discount, e.discount_type, e.enrolled_at,
                      c.id AS class_id, c.tenant_id, c.name AS class_name, c.description, c.meeting_url,
                      c.schedule_day, c.start_time, c.end_time, c.start_date, c.end_date,
                      c.class_fee, c.cc_fee, c.late_fee, c.fee_due_date, c.status AS class_status, c.capacity,
                      sem.name AS semester_name, sem.start_date AS sem_start, sem.end_date AS sem_end,
                      COALESCE(el.name, cl.name) AS location_name,
                      COALESCE(el.address, cl.address) AS location_address,
                      COALESCE(el.city, cl.city) AS location_city,
                      COALESCE(el.phone, cl.phone) AS location_phone,
                      c.teacher_id,
                      CONCAT(u.first_name,' ',u.last_name) AS teacher_name,
                      u.email AS teacher_email, u.phone AS teacher_phone, u.avatar AS teacher_avatar")
            ->join('nato_classes c',   'c.id = e.class_id')
            ->join('nato_semesters sem', 'sem.id = e.semester_id', 'left')
            ->join('nato_locations el', 'el.id = e.location_id', 'left')
            ->join('nato_locations cl', 'cl.id = c.location_id', 'left')
            ->join('nato_users u',      'u.id = c.teacher_id', 'left')
            ->where('e.student_id', $studentId)
            ->where('e.class_id', $classId)
            ->orderBy("e.status = 'active'", 'DESC', false) // prefer the active enrolment
            ->get()->getRowArray();

        return $row ?: null;
    }

    /** Everything for the Class 360 page. Null if not enrolled. */
    public function assemble(int $studentId, int $classId): ?array
    {
        $info = $this->enrollmentFor($studentId, $classId);
        if (!$info) {
            return null;
        }
        $tenantId = (int) $info['tenant_id'];

        return [
            'info'         => $info,
            'attendance'   => $this->attendance($studentId, $classId),
            'fees'         => $this->fees($studentId, (int) $info['enrollment_id']),
            'materials'    => $this->materials($classId),
            'announcements'=> $this->announcements($tenantId, $classId),
            'events'       => $this->events($studentId),
            'sessions'     => $this->upcomingSessions($info, 6),
        ];
    }

    /** Attendance summary (%) + recent history for this class. */
    private function attendance(int $studentId, int $classId): array
    {
        $rows = $this->db->table('nato_attendance')
            ->select('status, COUNT(*) AS n')
            ->where('student_id', $studentId)->where('class_id', $classId)
            ->groupBy('status')->get()->getResultArray();

        $sum = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'total' => 0];
        foreach ($rows as $r) {
            $sum[$r['status']] = (int) $r['n'];
            $sum['total'] += (int) $r['n'];
        }
        // MetricRules: late = attended, excused not counted; null when nothing counts.
        $pct = \App\Services\MetricRules::attendanceRate($sum['present'], $sum['late'], $sum['absent'], $sum['excused'], 0);
        $sum['pct'] = $pct === null ? null : (int) $pct;

        $history = $this->db->table('nato_attendance')
            ->select('attended_date, status, note')
            ->where('student_id', $studentId)->where('class_id', $classId)
            ->orderBy('attended_date', 'DESC')->limit(40)
            ->get()->getResultArray();

        return ['summary' => $sum, 'history' => $history];
    }

    /** Invoices for this enrolment — totals, pending list, recent payments. */
    private function fees(int $studentId, int $enrollmentId): array
    {
        $orders = $this->db->table('nato_orders')
            ->select('id, bill_id, invoice_type, payable_amount, paid_amount, due_amount, status, due_date, created_at')
            ->where('student_id', $studentId)->where('enrollment_id', $enrollmentId)
            ->orderBy('created_at', 'DESC')->get()->getResultArray();

        $pending = array_values(array_filter($orders, fn ($o) => in_array($o['status'], ['pending', 'partial', 'overdue'], true)));

        $payments = [];
        $orderIds = array_column($orders, 'id');
        if ($orderIds) {
            $payments = $this->db->table('nato_payments')
                ->select('amount, method, paid_at, status')
                ->whereIn('order_id', $orderIds)->where('status', 'completed')
                ->orderBy('paid_at', 'DESC')->limit(10)->get()->getResultArray();
        }

        return [
            'orders'        => $orders,
            'pending'       => $pending,
            'payments'      => $payments,
            'total_payable' => (float) array_sum(array_column($orders, 'payable_amount')),
            'total_paid'    => (float) array_sum(array_column($orders, 'paid_amount')),
            'total_due'     => (float) array_sum(array_column($pending, 'due_amount')),
        ];
    }

    /** Class materials grouped for the UI (documents / audio / video / assignments). */
    private function materials(int $classId): array
    {
        $files = $this->db->table('nato_work_files')
            ->select('id, title, file_url, file_type, file_size, created_at')
            ->where('class_id', $classId)->where('status', 1)
            ->orderBy('created_at', 'DESC')->get()->getResultArray();

        $g = ['documents' => [], 'audio' => [], 'video' => [], 'assignments' => []];
        foreach ($files as $f) {
            switch ($f['file_type']) {
                case 'audio':              $g['audio'][] = $f; break;
                case 'video':              $g['video'][] = $f; break;
                case 'document':           $g['documents'][] = $f; break;
                default:                   $g['assignments'][] = $f; break; // other / image
            }
        }
        $g['total'] = count($files);
        return $g;
    }

    /** Class-specific + general student announcements. */
    private function announcements(int $tenantId, int $classId): array
    {
        return $this->db->table('nato_announcements')
            ->select('id, title, body, class_id, pinned, published_at, created_at')
            ->where('tenant_id', $tenantId)
            ->groupStart()->where('class_id', $classId)->orWhere('class_id', null)->groupEnd()
            ->where("(audience LIKE '%all%' OR audience LIKE '%students%')")
            ->where('(expires_at IS NULL OR expires_at > NOW())')
            ->orderBy('pinned', 'DESC')->orderBy('COALESCE(published_at, created_at)', 'DESC', false)
            ->limit(8)->get()->getResultArray();
    }

    /** Event participation for this student (rangapravesham flagged via type). */
    private function events(int $studentId): array
    {
        return $this->db->table('nato_event_performers ep')
            ->select('ev.id, ev.name, ev.type, ev.venue, ev.event_date, ev.start_time, ev.status AS event_status,
                      ep.performance, ep.status AS part_status, ep.order_no')
            ->join('nato_events ev', 'ev.id = ep.event_id')
            ->where('ep.student_id', $studentId)
            ->orderBy('ev.event_date', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Next $limit session dates derived from schedule_day + class window.
     * No stored sessions table — computed forward from today.
     */
    public function upcomingSessions(array $info, int $limit = 6): array
    {
        $days = array_filter(array_map('trim', explode(',', (string) ($info['schedule_day'] ?? ''))));
        if (!$days) {
            return [];
        }
        $end = !empty($info['end_date']) ? strtotime($info['end_date'] . ' 23:59:59') : null;
        $out = [];
        for ($i = 0; $i < 90 && count($out) < $limit; $i++) {
            $ts  = strtotime("+$i days");
            if ($end !== null && $ts > $end) {
                break;
            }
            $tok = self::DAY_TOKENS[(int) date('w', $ts)];
            if (in_array($tok, $days, true)) {
                $out[] = [
                    'date'       => date('Y-m-d', $ts),
                    'is_today'   => $i === 0,
                    'start_time' => $info['start_time'] ?? null,
                    'end_time'   => $info['end_time'] ?? null,
                ];
            }
        }
        return $out;
    }
}
