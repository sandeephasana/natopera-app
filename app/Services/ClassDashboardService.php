<?php

namespace App\Services;

/**
 * ClassDashboardService — V5.7.000 class hub dashboard (admin/classes/view/:id).
 *
 * READ-ONLY. Gathers everything the class dashboard shows on top of the existing
 * roster/overview data:
 *
 *   team()        — the class teaching team (lead / teachers / assistants)
 *   term()        — term progress (sessions held vs scheduled)
 *   upcoming()    — the next scheduled sessions, with cancel / reschedule /
 *                   substitute overrides applied
 *   attendance()  — per-session attendance for the most recent sessions
 *   fees()        — billed / collected / outstanding for this class's fee invoices
 *   activity()    — one merged, newest-first feed of everything that happened in
 *                   this class (enrolments, attendance, payments, invoices,
 *                   discounts, materials, notes, schedule changes, admin actions)
 *
 * Every query is scoped by class id AND tenant id. Nothing here writes.
 */
class ClassDashboardService
{
    private const DAY_KEYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    /** Activity feed groups — the filter chips on the page use these keys. */
    public const GROUPS = [
        'students'   => 'Students',
        'attendance' => 'Attendance',
        'fees'       => 'Fees',
        'teaching'   => 'Teaching',
        'admin'      => 'Admin',
    ];

    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /** Everything at once, for the controller. */
    public function build(array $class, int $tenantId): array
    {
        $classId = (int) $class['id'];
        $sessionsHeld = $this->sessionsHeld($classId, $tenantId);

        return [
            'team'       => $this->team($class, $tenantId),
            'term'       => $this->term($class, $sessionsHeld),
            'upcoming'   => $this->upcoming($class, $tenantId, 6),
            'recent'     => $this->recentSessions($class, $tenantId, 8),
            'attendance' => $this->attendance($classId, $tenantId, 8),
            'fees'       => $this->fees($classId, $tenantId),
            'activity'   => $this->activity($classId, $tenantId, 60),
        ];
    }

    // ───────────────────────────── Team ─────────────────────────────

    /**
     * Teaching team, lead first. Falls back to the legacy single teacher when a
     * class has no team rows (classes saved before V5.4.000).
     */
    public function team(array $class, int $tenantId): array
    {
        $rows = (new ClassTeacherService())->forClass((int) $class['id'], $tenantId);
        if (! $rows && ! empty($class['teacher_id'])) {
            $u = $this->db->table('nato_users')
                ->select("id AS user_id, TRIM(CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,''))) AS name,
                          email, phone, avatar, designation, role AS user_role")
                ->where('id', (int) $class['teacher_id'])->where('tenant_id', $tenantId)
                ->get()->getRowArray();
            if ($u) {
                $u['role'] = 'lead';
                $rows = [$u];
            }
        }
        foreach ($rows as &$r) {
            $r['role_label'] = ClassTeacherService::ROLE_LABEL[$r['role']] ?? ucfirst((string) $r['role']);
        }
        return $rows;
    }

    // ───────────────────────────── Term ─────────────────────────────

    private function sessionsHeld(int $classId, int $tenantId): int
    {
        return (int) ($this->db->query(
            'SELECT COUNT(DISTINCT attended_date) n FROM nato_attendance WHERE class_id = ? AND tenant_id = ?',
            [$classId, $tenantId]
        )->getRow()->n ?? 0);
    }

    /** Scheduled occurrences of the class between two dates (inclusive). */
    private function occurrences(array $class, string $from, string $to, int $max = 400): array
    {
        $days = array_filter(explode(',', (string) ($class['schedule_day'] ?? '')));
        if (! $days || $from > $to) {
            return [];
        }
        $out = [];
        $d   = new \DateTime($from);
        $end = new \DateTime($to);
        while ($d <= $end && count($out) < $max) {
            if (in_array(self::DAY_KEYS[(int) $d->format('w')], $days, true)) {
                $out[] = $d->format('Y-m-d');
            }
            $d->modify('+1 day');
        }
        return $out;
    }

    public function term(array $class, int $sessionsHeld): array
    {
        $start = $class['start_date'] ?? null;
        $end   = $class['end_date'] ?? null;
        $today = date('Y-m-d');

        $total = ($start && $end) ? count($this->occurrences($class, $start, $end)) : 0;
        $due   = ($start && $end) ? count($this->occurrences($class, $start, min($today, $end))) : 0;

        $pct = null;
        if ($start && $end && $end >= $start) {
            $span = max(1, (strtotime($end) - strtotime($start)) / 86400);
            $done = (strtotime(min(max($today, $start), $end)) - strtotime($start)) / 86400;
            $pct  = (int) round(max(0, min(1, $done / $span)) * 100);
        }

        $phase = 'unscheduled';
        if ($start && $today < $start) {
            $phase = 'upcoming';
        } elseif ($end && $today > $end) {
            $phase = 'finished';
        } elseif ($start) {
            $phase = 'running';
        }

        return [
            'start'      => $start,
            'end'        => $end,
            'pct'        => $pct,
            'phase'      => $phase,
            'scheduled'  => $total,                       // sessions in the whole term
            'due'        => $due,                         // sessions that should have happened by today
            'held'       => $sessionsHeld,                // sessions with attendance recorded
            'remaining'  => max(0, $total - $due),
            'days_left'  => ($end && $today <= $end) ? (int) ((strtotime($end) - strtotime($today)) / 86400) : 0,
        ];
    }

    /**
     * V5.7.001 — the most recent scheduled sessions up to today (newest first),
     * each flagged with whether attendance exists for it. Feeds the date chips of
     * the in-page Mark Attendance popup; the first unmarked/most recent one is the
     * default date.
     */
    public function recentSessions(array $class, int $tenantId, int $limit = 8): array
    {
        $today = date('Y-m-d');
        $start = (string) ($class['start_date'] ?: date('Y-m-d', strtotime('-120 days')));
        $end   = min($today, (string) ($class['end_date'] ?: $today));
        $from  = max($start, date('Y-m-d', strtotime($end . ' -180 days')));
        $dates = array_slice(array_reverse($this->occurrences($class, $from, $end)), 0, $limit);

        $marked = array_flip(array_column($this->db->query(
            'SELECT DISTINCT attended_date d FROM nato_attendance WHERE class_id = ? AND tenant_id = ?',
            [(int) $class['id'], $tenantId]
        )->getResultArray(), 'd'));

        $out = [];
        foreach ($dates as $d) {
            $out[] = ['date' => $d, 'marked' => isset($marked[$d]), 'today' => $d === $today];
        }
        return $out;
    }

    // ─────────────────────────── Upcoming ───────────────────────────

    public function upcoming(array $class, int $tenantId, int $limit = 6): array
    {
        $today = date('Y-m-d');
        $from  = max($today, (string) ($class['start_date'] ?: $today));
        $to    = $class['end_date'] ?: date('Y-m-d', strtotime('+120 days'));
        if ($to > date('Y-m-d', strtotime($from . ' +180 days'))) {
            $to = date('Y-m-d', strtotime($from . ' +180 days'));
        }
        $dates = array_slice($this->occurrences($class, $from, $to), 0, $limit);
        if (! $dates) {
            return [];
        }

        $ovr = [];
        foreach ($this->db->table('nato_class_session_overrides o')
            ->select("o.original_date, o.action, o.makeup_date, o.makeup_start, o.makeup_end, o.reason,
                      TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) AS sub_teacher,
                      l.name AS makeup_location")
            ->join('nato_users u', 'u.id = o.override_teacher_id', 'left')
            ->join('nato_locations l', 'l.id = o.makeup_location_id', 'left')
            ->where('o.class_id', (int) $class['id'])->where('o.tenant_id', $tenantId)
            ->where('o.status', 'active')->whereIn('o.original_date', $dates)
            ->get()->getResultArray() as $o) {
            $ovr[$o['original_date']][] = $o;
        }

        $out = [];
        foreach ($dates as $d) {
            $row = [
                'date'   => $d,
                'start'  => $class['start_time'] ?? null,
                'end'    => $class['end_time'] ?? null,
                'state'  => 'scheduled',
                'note'   => '',
                'today'  => $d === $today,
            ];
            foreach ($ovr[$d] ?? [] as $o) {
                switch ($o['action']) {
                    case 'cancelled':
                    case 'missed':
                        $row['state'] = 'cancelled';
                        $row['note']  = $o['reason'] ? 'Cancelled — ' . $o['reason'] : 'Cancelled';
                        break;
                    case 'rescheduled':
                        $row['state'] = 'moved';
                        $row['note']  = 'Moved to ' . ($o['makeup_date'] ? date('D, M j', strtotime($o['makeup_date'])) : '—')
                            . ($o['makeup_start'] ? ' ' . date('g:i A', strtotime($o['makeup_start'])) : '')
                            . ($o['makeup_location'] ? ' · ' . $o['makeup_location'] : '');
                        break;
                    case 'teacher_change':
                        $row['note'] = 'Substitute: ' . ($o['sub_teacher'] ?: '—');
                        break;
                    case 'room_change':
                        $row['note'] = 'Room changed';
                        break;
                }
            }
            $out[] = $row;
        }
        return $out;
    }

    // ────────────────────────── Attendance ──────────────────────────

    /** Most recent $limit sessions, oldest → newest (for a left-to-right chart). */
    public function attendance(int $classId, int $tenantId, int $limit = 8): array
    {
        $rows = $this->db->query(
            "SELECT attended_date AS d,
                    " . MetricRules::attendedSql('status') . " AS present,
                    SUM(status = 'absent')            AS absent,
                    " . MetricRules::countedSql('status') . " AS total
             FROM nato_attendance
             WHERE class_id = ? AND tenant_id = ?
             GROUP BY attended_date
             ORDER BY attended_date DESC
             LIMIT " . max(1, $limit),
            [$classId, $tenantId]
        )->getResultArray();

        $rows = array_reverse($rows);
        foreach ($rows as &$r) {
            $r['present'] = (int) $r['present'];
            $r['absent']  = (int) $r['absent'];
            $r['total']   = (int) $r['total'];
            // MetricRules: present = attended (present + late), total = counted (excused left out)
            $r['pct']     = $r['total'] > 0 ? (int) round($r['present'] / $r['total'] * 100) : null;
        }
        return $rows;
    }

    // ───────────────────────────── Fees ─────────────────────────────

    /**
     * Totals for this class's enrolment invoices (class fee, CC fee, late fee —
     * product invoices are not tied to an enrolment). Cancelled invoices are
     * excluded, matching the outstanding rule used elsewhere.
     */
    public function fees(int $classId, int $tenantId): array
    {
        $r = $this->db->query(
            "SELECT COALESCE(SUM(o.payable_amount),0) billed,
                    COALESCE(SUM(" . \App\Models\InvoiceModel::paymentsOnOrderSql('o') . "),0)    collected,   /* V5.9.000 — completed payments (MetricRules #2) */
                    COALESCE(SUM(CASE WHEN o.status IN ('pending','partial','overdue') AND o.due_amount > 0 THEN o.due_amount ELSE 0 END),0) outstanding,
                    COALESCE(SUM(CASE WHEN o.status = 'overdue' AND o.due_amount > 0 THEN o.due_amount ELSE 0 END),0) overdue,
                    COUNT(*) invoices
             FROM nato_orders o
             JOIN nato_enrollments e ON e.id = o.enrollment_id
             WHERE e.class_id = ? AND o.tenant_id = ? AND o.status NOT IN ('cancelled','refunded')",
            [$classId, $tenantId]
        )->getRowArray() ?? [];

        $pending = (int) ($this->db->query(
            "SELECT COUNT(*) n FROM nato_payments p
             JOIN nato_orders o ON o.id = p.order_id
             JOIN nato_enrollments e ON e.id = o.enrollment_id
             WHERE e.class_id = ? AND p.tenant_id = ? AND p.status = 'pending'",
            [$classId, $tenantId]
        )->getRow()->n ?? 0);

        $billed    = (float) ($r['billed'] ?? 0);
        $collected = (float) ($r['collected'] ?? 0);
        return [
            'billed'      => $billed,
            'collected'   => $collected,
            'outstanding' => (float) ($r['outstanding'] ?? 0),
            'overdue'     => (float) ($r['overdue'] ?? 0),
            'invoices'    => (int) ($r['invoices'] ?? 0),
            'awaiting'    => $pending,                      // payments waiting for approval
            'pct'         => $billed > 0 ? (int) min(100, round($collected / $billed * 100)) : null,
        ];
    }

    // ─────────────────────────── Activity ───────────────────────────

    /**
     * One newest-first feed for the class. Each source is capped so a busy
     * source (attendance, reminders) cannot crowd the others out.
     *
     * Item: at, group, icon, tone, title, body, actor
     */
    public function activity(int $classId, int $tenantId, int $limit = 60): array
    {
        $cap   = 40;
        $items = [];
        $money = static fn ($n) => '$' . number_format((float) $n, 2);
        $add   = static function (array &$items, $at, string $group, string $icon, string $tone, string $title, string $body = '', string $actor = '') {
            if (! $at) {
                return;
            }
            $items[] = compact('at', 'group', 'icon', 'tone', 'title', 'body', 'actor');
        };

        // 1 · Enrolments
        foreach ($this->db->query(
            "SELECT e.enrolled_at, e.status, TRIM(CONCAT(s.first_name,' ',s.last_name)) name
             FROM nato_enrollments e JOIN nato_students s ON s.id = e.student_id
             WHERE e.class_id = ? AND e.tenant_id = ?
             ORDER BY e.enrolled_at DESC LIMIT {$cap}", [$classId, $tenantId]
        )->getResultArray() as $r) {
            $add($items, $r['enrolled_at'], 'students', 'ri-user-add-line', 'blue',
                $r['name'] . ' enrolled', $r['status'] !== 'active' ? 'Enrolment is now ' . $r['status'] : '');
        }

        // 2 · Attendance sessions (one item per session date)
        foreach ($this->db->query(
            "SELECT attended_date, MAX(created_at) at,
                    SUM(status IN ('present','late')) p, SUM(status='absent') a, COUNT(*) t
             FROM nato_attendance WHERE class_id = ? AND tenant_id = ?
             GROUP BY attended_date ORDER BY attended_date DESC LIMIT {$cap}", [$classId, $tenantId]
        )->getResultArray() as $r) {
            $add($items, $r['at'] ?: $r['attended_date'] . ' 00:00:00', 'attendance', 'ri-calendar-check-line', 'green',
                'Attendance marked for ' . date('D, M j', strtotime($r['attended_date'])),
                (int) $r['p'] . ' present · ' . (int) $r['a'] . ' absent · ' . (int) $r['t'] . ' marked');
        }

        // 3 · Payments
        foreach ($this->db->query(
            "SELECT p.paid_at, p.amount, p.method, p.status, o.invoice_type,
                    TRIM(CONCAT(s.first_name,' ',s.last_name)) name,
                    TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) actor
             FROM nato_payments p
             JOIN nato_orders o      ON o.id = p.order_id
             JOIN nato_enrollments e ON e.id = o.enrollment_id
             JOIN nato_students s    ON s.id = p.student_id
             LEFT JOIN nato_users u  ON u.id = p.recorded_by
             WHERE e.class_id = ? AND p.tenant_id = ?
             ORDER BY p.paid_at DESC LIMIT {$cap}", [$classId, $tenantId]
        )->getResultArray() as $r) {
            $pending = $r['status'] === 'pending';
            $add($items, $r['paid_at'], 'fees', $pending ? 'ri-time-line' : 'ri-money-dollar-circle-line', $pending ? 'amber' : 'green',
                ($pending ? 'Payment awaiting approval — ' : 'Payment received — ') . $money($r['amount']),
                $r['name'] . ($r['method'] ? ' · ' . ucwords(str_replace('_', ' ', (string) $r['method'])) : ''), trim((string) $r['actor']));
        }

        // 4 · Invoices raised
        foreach ($this->db->query(
            "SELECT o.created_at, o.payable_amount, o.status, o.invoice_type,
                    TRIM(CONCAT(s.first_name,' ',s.last_name)) name
             FROM nato_orders o
             JOIN nato_enrollments e ON e.id = o.enrollment_id
             JOIN nato_students s    ON s.id = o.student_id
             WHERE e.class_id = ? AND o.tenant_id = ?
             ORDER BY o.created_at DESC LIMIT {$cap}", [$classId, $tenantId]
        )->getResultArray() as $r) {
            $kind = ['class_fee' => 'Class fee', 'cc_fee' => 'CC fee', 'late_fee' => 'Late fee'][$r['invoice_type']] ?? 'Invoice';
            $add($items, $r['created_at'], 'fees', 'ri-file-list-3-line', $r['status'] === 'cancelled' ? 'gray' : 'slate',
                $kind . ' invoice ' . $money($r['payable_amount']) . ($r['status'] === 'cancelled' ? ' (cancelled)' : ''),
                $r['name'] . ' · ' . ucfirst((string) $r['status']));
        }

        // 5 · Materials
        foreach ($this->db->query(
            "SELECT w.created_at, w.title, w.file_type,
                    TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) actor
             FROM nato_work_files w LEFT JOIN nato_users u ON u.id = w.uploader_id
             WHERE w.class_id = ? AND w.tenant_id = ? AND w.status = 1
             ORDER BY w.created_at DESC LIMIT {$cap}", [$classId, $tenantId]
        )->getResultArray() as $r) {
            $add($items, $r['created_at'], 'teaching', 'ri-folder-upload-line', 'blue',
                'Material added — ' . ($r['title'] ?: 'Untitled'), ucfirst((string) ($r['file_type'] ?: 'file')), trim((string) $r['actor']));
        }

        // 6 · Progress notes
        foreach ($this->db->query(
            "SELECT n.created_at, n.title, n.note_type, n.author_name,
                    TRIM(CONCAT(s.first_name,' ',s.last_name)) name
             FROM nato_progress_notes n JOIN nato_students s ON s.id = n.student_id
             WHERE n.class_id = ? AND n.tenant_id = ?
             ORDER BY n.created_at DESC LIMIT {$cap}", [$classId, $tenantId]
        )->getResultArray() as $r) {
            $add($items, $r['created_at'], 'teaching', 'ri-sticky-note-line', 'violet',
                'Progress note for ' . $r['name'], (string) ($r['title'] ?: ucfirst((string) $r['note_type'])), (string) $r['author_name']);
        }

        // 7 · Session notes
        foreach ($this->db->query(
            "SELECT n.created_at, n.session_date, n.note,
                    TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) actor
             FROM nato_class_session_notes n LEFT JOIN nato_users u ON u.id = n.created_by
             WHERE n.class_id = ? AND n.tenant_id = ?
             ORDER BY n.created_at DESC LIMIT {$cap}", [$classId, $tenantId]
        )->getResultArray() as $r) {
            $add($items, $r['created_at'], 'teaching', 'ri-chat-1-line', 'slate',
                'Session note — ' . date('D, M j', strtotime($r['session_date'])),
                mb_strimwidth((string) $r['note'], 0, 140, '…'), trim((string) $r['actor']));
        }

        // 8 · Schedule changes
        foreach ($this->db->query(
            "SELECT o.created_at, o.original_date, o.action, o.makeup_date, o.reason, o.status,
                    TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) actor
             FROM nato_class_session_overrides o LEFT JOIN nato_users u ON u.id = o.created_by
             WHERE o.class_id = ? AND o.tenant_id = ?
             ORDER BY o.created_at DESC LIMIT {$cap}", [$classId, $tenantId]
        )->getResultArray() as $r) {
            $label = ['cancelled' => 'cancelled', 'missed' => 'marked missed', 'rescheduled' => 'rescheduled',
                      'teacher_change' => 'given a substitute teacher', 'room_change' => 'moved to another room'][$r['action']] ?? $r['action'];
            $body  = $r['action'] === 'rescheduled' && $r['makeup_date']
                ? 'New date ' . date('D, M j', strtotime($r['makeup_date']))
                : (string) ($r['reason'] ?? '');
            if ($r['status'] !== 'active') {
                $body = trim($body . ' (undone)');
            }
            $add($items, $r['created_at'], 'teaching', 'ri-calendar-event-line', 'amber',
                'Session on ' . date('D, M j', strtotime($r['original_date'])) . ' ' . $label, $body, trim((string) $r['actor']));
        }

        // 9 · Audit trail: class-level actions + per-enrolment actions in this class
        $enrIds = array_map('intval', array_column($this->db->table('nato_enrollments')->select('id')
            ->where('class_id', $classId)->where('tenant_id', $tenantId)->get()->getResultArray(), 'id'));
        $q = $this->db->table('nato_audit_logs')
            ->select('created_at, action, description, actor_name')
            ->where('tenant_id', $tenantId)
            ->groupStart()
                ->groupStart()->where('entity_type', 'class')->where('entity_id', $classId)->groupEnd();
        if ($enrIds) {
            $q->orGroupStart()->where('entity_type', 'enrollment')->whereIn('entity_id', $enrIds)->groupEnd();
        }
        $q->groupEnd()->orderBy('created_at', 'DESC')->limit($cap);
        foreach ($q->get()->getResultArray() as $r) {
            if ($r['action'] === 'class_material_added') {
                continue;                       // already listed from nato_work_files (source 5)
            }
            [$group, $icon, $tone, $title] = $this->auditMeta((string) $r['action']);
            $add($items, $r['created_at'], $group, $icon, $tone, $title, (string) $r['description'], (string) ($r['actor_name'] ?? ''));
        }

        usort($items, static fn ($a, $b) => strcmp((string) $b['at'], (string) $a['at']));
        return array_slice($items, 0, $limit);
    }

    /** [group, icon, tone, title] for an audit action. */
    private function auditMeta(string $action): array
    {
        return match ($action) {
            'class_fee_reminder'    => ['fees', 'ri-mail-send-line', 'amber', 'Fee reminder sent'],
            'class_fee_synced'      => ['fees', 'ri-refresh-line', 'slate', 'Class fee updated on invoices'],
            'class_fee_reset'       => ['fees', 'ri-refresh-line', 'slate', 'Student fee reset'],
            'discount_changed'      => ['fees', 'ri-percent-line', 'green', 'Discount changed'],
            'class_student_removed' => ['students', 'ri-user-unfollow-line', 'red', 'Student removed'],
            'class_transferred'     => ['students', 'ri-arrow-left-right-line', 'blue', 'Student transferred'],
            'class_bulk_product'    => ['admin', 'ri-shopping-bag-3-line', 'blue', 'School resource assigned'],
            'class_bulk_event'      => ['admin', 'ri-mic-2-line', 'slate', 'Students added to an event'],
            'class_notify'          => ['admin', 'ri-notification-3-line', 'blue', 'Notification sent'],
            'class_info_notified'   => ['admin', 'ri-broadcast-line', 'blue', 'Class details sent to parents'],
            'class_material_added'  => ['teaching', 'ri-folder-upload-line', 'blue', 'Material added'],
            'class_rescheduled'     => ['teaching', 'ri-calendar-event-line', 'amber', 'Class rescheduled'],
            'class_cloned'          => ['admin', 'ri-file-copy-line', 'slate', 'Class copied'],
            'class_team_changed'    => ['admin', 'ri-team-line', 'violet', 'Teaching team changed'],
            default                 => ['admin', 'ri-history-line', 'slate', ucfirst(str_replace('_', ' ', preg_replace('/^class_/', '', $action)))],
        };
    }
}
