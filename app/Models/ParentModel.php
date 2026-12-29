<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Parent Portal model. A parent is identified by (tenant_id, email); their
 * children are every active nato_students row in that tenant whose parent_email
 * matches. All accessors are scoped to that family so a parent can only ever
 * see / pay for their own children.
 */
class ParentModel extends Model
{
    protected $table         = 'nato_parent_accounts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    // ── Auth ──────────────────────────────────────────────────────────────

    /**
     * Verify credentials scoped to a specific tenant. Returns the account row or null.
     * Pass $tenantId when you already know the school (e.g. post-claim auto-login).
     * For the public login form where the tenant is unknown, use authenticateAll().
     */
    public function authenticate(string $email, string $password, ?int $tenantId = null): ?array
    {
        $q = $this->db->table('nato_parent_accounts a')
            ->select('a.*, t.name AS tenant_name, t.logo AS tenant_logo')
            ->join('nato_tenants t', 't.id = a.tenant_id', 'left')
            ->where('a.email', $email)
            ->where('a.status', 'active');
        if ($tenantId !== null) {
            $q->where('a.tenant_id', $tenantId);
        }
        $row = $q->get()->getRowArray();
        if (!$row || !password_verify($password, $row['password'])) {
            return null;
        }
        $this->db->table('nato_parent_accounts')->where('id', $row['id'])->update(['last_login' => date('Y-m-d H:i:s')]);
        return $row;
    }

    /**
     * Returns every active account that matches this email+password across all tenants.
     * Used by the login form to handle parents enrolled at multiple schools.
     */
    public function authenticateAll(string $email, string $password): array
    {
        $rows = $this->db->table('nato_parent_accounts a')
            ->select('a.*, t.name AS tenant_name, t.logo AS tenant_logo')
            ->join('nato_tenants t', 't.id = a.tenant_id', 'left')
            ->where('a.email', $email)
            ->where('a.status', 'active')
            ->get()->getResultArray();
        $matched = array_values(array_filter($rows, fn($r) => password_verify($password, $r['password'])));
        if ($matched) {
            $this->db->table('nato_parent_accounts')
                ->whereIn('id', array_column($matched, 'id'))
                ->update(['last_login' => date('Y-m-d H:i:s')]);
        }
        return $matched;
    }

    /**
     * First-time account claim: only works if the email is a parent_email on at
     * least one active student. Returns [ok, msg, tenant_id]. Idempotent-safe:
     * refuses if an account already exists (they should log in instead).
     */
    public function claim(string $email, string $password, ?string $name): array
    {
        $kids = $this->db->table('nato_students')
            ->select('tenant_id, parent_name')
            ->where('parent_email', $email)->where('status', 'active')
            ->get()->getResultArray();
        if (!$kids) {
            return ['ok' => false, 'msg' => 'No active student is linked to this parent email. Please contact your school.'];
        }
        $tenantId = (int) $kids[0]['tenant_id'];

        $exists = $this->db->table('nato_parent_accounts')
            ->where('email', $email)->where('tenant_id', $tenantId)->countAllResults();
        if ($exists) {
            return ['ok' => false, 'msg' => 'An account already exists for this email at this school — please sign in.'];
        }

        $this->db->table('nato_parent_accounts')->insert([
            'tenant_id'  => $tenantId,
            'email'      => $email,
            'name'       => $name ?: ($kids[0]['parent_name'] ?? null),
            'password'   => password_hash($password, PASSWORD_DEFAULT),
            'status'     => 'active',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $newId = (int) $this->db->insertID();

        // Link all matching students in this tenant so future lookups can use the FK.
        // Email comparison is case-insensitive at the DB level (utf8mb4_general_ci)
        // but we match on the original stored value to avoid touching unrelated rows.
        if ($newId > 0) {
            $this->db->table('nato_students')
                ->where('tenant_id', $tenantId)
                ->where('parent_email', $email)
                ->update(['parent_account_id' => $newId]);
            \App\Services\SearchIndexService::index('parent', $newId);
        }

        return ['ok' => true, 'msg' => 'Account created.', 'tenant_id' => $tenantId];
    }

    // ── Family ──────────────────────────────────────────────────────────────

    /** Active children of this parent (id, name, code, photo). */
    public function children(string $email, int $tenantId): array
    {
        return $this->db->table('nato_students')
            ->select("id, CONCAT(first_name,' ',last_name) AS name, first_name, last_name, student_code AS uid, photo, status")
            ->where('tenant_id', $tenantId)->where('parent_email', $email)->where('status', 'active')
            ->orderBy('first_name', 'ASC')->get()->getResultArray();
    }

    /** Child ids only. */
    public function childIds(string $email, int $tenantId): array
    {
        return array_map('intval', array_column($this->children($email, $tenantId), 'id'));
    }

    /** True if $studentId is one of this parent's active children. */
    public function ownsChild(string $email, int $tenantId, int $studentId): bool
    {
        return in_array($studentId, $this->childIds($email, $tenantId), true);
    }

    /** Returns the order row IF it belongs to one of this parent's children, else null. */
    public function ownedOrder(string $email, int $tenantId, int $orderId): ?array
    {
        $ids = $this->childIds($email, $tenantId);
        if (!$ids) return null;
        $row = $this->db->table('nato_orders o')
            ->select("o.*, c.name AS class_name, CONCAT(s.first_name,' ',s.last_name) AS student_name, s.parent_email")
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_classes c', 'c.id = e.class_id', 'left')
            ->join('nato_students s', 's.id = o.student_id', 'left')
            ->where('o.id', $orderId)->whereIn('o.student_id', $ids)
            ->get()->getRowArray();
        return $row ?: null;
    }

    /** Per-child outstanding + combined family balance. */
    public function familyFees(string $email, int $tenantId): array
    {
        $children = $this->children($email, $tenantId);
        $perChild = [];
        $combined = 0.0;
        foreach ($children as $c) {
            $due = (float) ($this->db->query(
                "SELECT COALESCE(SUM(due_amount),0) d FROM nato_orders
                 WHERE student_id=? AND status IN('pending','partial','overdue')", [$c['id']]
            )->getRow()->d ?? 0);
            $invoices = (int) $this->db->table('nato_orders')
                ->where('student_id', $c['id'])->whereIn('status', ['pending', 'partial', 'overdue'])->countAllResults();
            $perChild[] = ['student_id' => (int) $c['id'], 'name' => $c['name'], 'photo' => $c['photo'], 'due' => $due, 'invoices' => $invoices];
            $combined += $due;
        }
        return ['children' => $perChild, 'combined' => $combined];
    }

    /** Outstanding invoices for a child (for the pay list). */
    public function childPending(int $studentId): array
    {
        return $this->db->table('nato_orders o')
            ->select('o.id, o.bill_id, o.invoice_type, o.payable_amount, o.paid_amount, o.due_amount, o.status, o.due_date, o.notes, c.name AS class_name')
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_classes c', 'c.id = e.class_id', 'left')
            ->where('o.student_id', $studentId)->whereIn('o.status', ['pending', 'partial', 'overdue'])
            ->orderBy('o.due_date', 'ASC')->get()->getResultArray();
    }

    /** Combined completed-payment history across all children. */
    public function combinedHistory(string $email, int $tenantId, int $limit = 40): array
    {
        $ids = $this->childIds($email, $tenantId);
        if (!$ids) return [];
        return $this->db->table('nato_payments p')
            ->select("p.amount, p.method, p.paid_at, p.transaction_ref, o.invoice_type, o.bill_id,
                      CONCAT(s.first_name,' ',s.last_name) AS student_name")
            ->join('nato_orders o', 'o.id = p.order_id', 'left')
            ->join('nato_students s', 's.id = p.student_id', 'left')
            ->whereIn('p.student_id', $ids)->where('p.status', 'completed')
            ->orderBy('p.paid_at', 'DESC')->limit($limit)->get()->getResultArray();
    }

    /** Aggregated notifications across all children (the parent's inbox). */
    public function notifications(string $email, int $tenantId, int $limit = 20): array
    {
        $ids = $this->childIds($email, $tenantId);
        if (!$ids) return [];
        return $this->db->table('nato_notifications n')
            ->select("n.*, CONCAT(s.first_name,' ',s.last_name) AS student_name")
            ->join('nato_students s', 's.id = n.student_id', 'left')
            ->whereIn('n.student_id', $ids)
            ->orderBy('n.created_at', 'DESC')->limit($limit)->get()->getResultArray();
    }

    /** Count of unread notifications across all children. */
    public function unreadCount(string $email, int $tenantId): int
    {
        $ids = $this->childIds($email, $tenantId);
        if (!$ids) return 0;
        return $this->db->table('nato_notifications')->whereIn('student_id', $ids)->where('is_read', 0)->countAllResults();
    }

    /** Upcoming class sessions (next 7 days) + upcoming events for a child. */
    public function dashboardCounts(string $email, int $tenantId): array
    {
        $children = $this->children($email, $tenantId);
        $childIds = array_column($children, 'id');
        $fees     = $this->familyFees($email, $tenantId);

        $events = 0;
        if ($childIds) {
            $events = (int) ($this->db->query(
                "SELECT COUNT(DISTINCT ev.id) n FROM nato_events ev
                 JOIN nato_event_performers ep ON ep.event_id=ev.id
                 WHERE ev.tenant_id=? AND ev.event_date >= CURDATE() AND ep.student_id IN (" . implode(',', array_fill(0, count($childIds), '?')) . ")",
                array_merge([$tenantId], $childIds)
            )->getRow()->n ?? 0);
        }
        return [
            'total_children'  => count($children),
            'pending_fees'    => $fees['combined'],
            'upcoming_events' => $events,
        ];
    }

    /** This-week class schedule for the active child, with cancellation checks. */
    public function thisWeekSchedule(int $studentId, int $tenantId): array
    {
        if ($studentId < 1) return [];

        $classes = $this->db->query("
            SELECT c.id, c.name, c.schedule_day, c.start_time, c.end_time,
                   CONCAT(u.first_name,' ',u.last_name) AS teacher_name,
                   l.name AS location_name
            FROM nato_enrollments e
            JOIN nato_classes c ON c.id = e.class_id
            LEFT JOIN nato_users u ON u.id = c.teacher_id
            LEFT JOIN nato_locations l ON l.id = c.location_id
            WHERE e.student_id = ? AND c.tenant_id = ? AND e.status = 'active'
        ", [$studentId, $tenantId])->getResultArray();

        $dayMap    = [0=>'sun',1=>'mon',2=>'tue',3=>'wed',4=>'thu',5=>'fri',6=>'sat'];
        $dayLabels = ['sun'=>'Sunday','mon'=>'Monday','tue'=>'Tuesday','wed'=>'Wednesday',
                      'thu'=>'Thursday','fri'=>'Friday','sat'=>'Saturday'];
        $sessions  = [];

        for ($i = 0; $i < 7; $i++) {
            $ts   = strtotime("+$i days");
            $date = date('Y-m-d', $ts);
            $dow  = $dayMap[(int) date('w', $ts)];

            foreach ($classes as $cls) {
                $days = array_map('trim', explode(',', strtolower($cls['schedule_day'] ?? '')));
                if (!in_array($dow, $days, true)) continue;

                $cancelled = $this->db->query(
                    "SELECT id FROM nato_class_session_overrides
                     WHERE class_id = ? AND original_date = ? AND action = 'cancelled' LIMIT 1",
                    [(int)$cls['id'], $date]
                )->getRowArray();
                if ($cancelled) continue;

                $sessions[] = [
                    'date'          => $date,
                    'date_label'    => date('M j', $ts),
                    'day_label'     => $i === 0 ? 'Today' : ($i === 1 ? 'Tomorrow' : $dayLabels[$dow]),
                    'class_id'      => (int)$cls['id'],
                    'class_name'    => $cls['name'],
                    'start_time'    => $cls['start_time'],
                    'end_time'      => $cls['end_time'],
                    'teacher_name'  => $cls['teacher_name'],
                    'location_name' => $cls['location_name'],
                ];
            }
        }

        usort($sessions, fn($a, $b) => strcmp($a['date'].$a['start_time'], $b['date'].$b['start_time']));
        return $sessions;
    }

    /** Upcoming events for all children in the next N days. */
    public function upcomingEvents(string $email, int $tenantId, int $days = 30): array
    {
        $childIds = $this->childIds($email, $tenantId);
        if (!$childIds) return [];

        $ph      = implode(',', array_fill(0, count($childIds), '?'));
        $endDate = date('Y-m-d', strtotime("+$days days"));

        return $this->db->query("
            SELECT ev.id, ev.name AS event_name, ev.event_date, ev.venue AS location,
                   ep.student_id,
                   CONCAT(s.first_name,' ',s.last_name) AS student_name
            FROM nato_events ev
            JOIN nato_event_performers ep ON ep.event_id = ev.id
            JOIN nato_students s ON s.id = ep.student_id
            WHERE ev.tenant_id = ? AND ev.event_date >= CURDATE() AND ev.event_date <= ?
              AND ep.student_id IN ($ph)
            ORDER BY ev.event_date ASC, ev.name ASC
        ", array_merge([$tenantId, $endDate], $childIds))->getResultArray();
    }

    /** Attendance summary per child (present/absent/late/excused counts + rate). */
    public function attendanceSummary(string $email, int $tenantId): array
    {
        $children = $this->children($email, $tenantId);
        if (!$children) return [];

        $childIds = array_map(fn($c) => (int)$c['id'], $children);
        $ph       = implode(',', array_fill(0, count($childIds), '?'));

        $rows = $this->db->query("
            SELECT student_id,
                   COUNT(*) AS total,
                   SUM(status='present') AS present,
                   SUM(status='absent')  AS absent,
                   SUM(status='late')    AS late,
                   SUM(status='excused') AS excused
            FROM nato_attendance
            WHERE student_id IN ($ph) AND tenant_id = ?
            GROUP BY student_id
        ", array_merge($childIds, [$tenantId]))->getResultArray();

        $byId = [];
        foreach ($rows as $r) $byId[(int)$r['student_id']] = $r;

        $result = [];
        foreach ($children as $c) {
            $sid  = (int)$c['id'];
            $r    = $byId[$sid] ?? [];
            $tot  = (int)($r['total']   ?? 0);
            $pres = (int)($r['present'] ?? 0);
            $result[] = [
                'student_id' => $sid,
                'name'       => $c['name'],
                'photo'      => $c['photo'],
                'total'      => $tot,
                'present'    => $pres,
                'absent'     => (int)($r['absent']  ?? 0),
                'late'       => (int)($r['late']    ?? 0),
                'excused'    => (int)($r['excused'] ?? 0),
                // MetricRules (late = attended, excused not counted) — whole percent,
                // the same figure as Child 360 / PerformanceModel::attendancePct().
                'rate'       => ($rt = \App\Services\MetricRules::attendanceRate($pres, (int)($r['late'] ?? 0), (int)($r['absent'] ?? 0), (int)($r['excused'] ?? 0), 0)) === null ? null : (int) $rt,
            ];
        }
        return $result;
    }

    /** Chronological family activity feed across all children. */
    public function familyTimeline(string $email, int $tenantId, int $limit = 20): array
    {
        $childIds = $this->childIds($email, $tenantId);
        if (!$childIds) return [];

        $ph    = implode(',', array_fill(0, count($childIds), '?'));
        $items = [];

        // Attendance
        $rows = $this->db->query("
            SELECT a.attended_date AS ts, a.status,
                   CONCAT(s.first_name,' ',s.last_name) AS child_name, s.id AS student_id,
                   c.name AS class_name
            FROM nato_attendance a
            JOIN nato_students s ON s.id = a.student_id
            JOIN nato_classes c ON c.id = a.class_id
            WHERE a.student_id IN ($ph) AND a.tenant_id = ?
            ORDER BY a.attended_date DESC LIMIT 10
        ", array_merge($childIds, [$tenantId]))->getResultArray();
        foreach ($rows as $r) {
            $items[] = ['ts'=>$r['ts'], 'type'=>'attendance', 'icon'=>'ri-calendar-check-line',
                'status'=>$r['status'], 'child'=>$r['child_name'], 'student_id'=>$r['student_id'],
                'text'=>ucfirst($r['status']).' — '.$r['class_name']];
        }

        // Payments
        $rows = $this->db->query("
            SELECT p.paid_at AS ts, p.amount,
                   CONCAT(s.first_name,' ',s.last_name) AS child_name, s.id AS student_id,
                   o.invoice_type
            FROM nato_payments p
            JOIN nato_students s ON s.id = p.student_id
            JOIN nato_orders o ON o.id = p.order_id
            WHERE p.student_id IN ($ph) AND p.status = 'completed'
            ORDER BY p.paid_at DESC LIMIT 10
        ", $childIds)->getResultArray();
        foreach ($rows as $r) {
            $items[] = ['ts'=>$r['ts'], 'type'=>'payment', 'icon'=>'ri-money-dollar-circle-line',
                'status'=>'payment', 'child'=>$r['child_name'], 'student_id'=>$r['student_id'],
                'text'=>'Paid $'.number_format((float)$r['amount'],2).' — '.str_replace('_',' ',$r['invoice_type'])];
        }

        // Events (last 30 days + upcoming)
        $rows = $this->db->query("
            SELECT ev.event_date AS ts, ev.name AS event_name,
                   CONCAT(s.first_name,' ',s.last_name) AS child_name, s.id AS student_id
            FROM nato_events ev
            JOIN nato_event_performers ep ON ep.event_id = ev.id
            JOIN nato_students s ON s.id = ep.student_id
            WHERE ep.student_id IN ($ph) AND ev.event_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ORDER BY ev.event_date DESC LIMIT 10
        ", $childIds)->getResultArray();
        foreach ($rows as $r) {
            $items[] = ['ts'=>$r['ts'], 'type'=>'event', 'icon'=>'ri-mic-2-line',
                'status'=>'event', 'child'=>$r['child_name'], 'student_id'=>$r['student_id'],
                'text'=>'Event: '.$r['event_name']];
        }

        // Progress notes (shared only)
        $rows = $this->db->query("
            SELECT pn.created_at AS ts, pn.note_type, pn.title, pn.body,
                   CONCAT(s.first_name,' ',s.last_name) AS child_name, s.id AS student_id
            FROM nato_progress_notes pn
            JOIN nato_students s ON s.id = pn.student_id
            WHERE pn.student_id IN ($ph) AND pn.shared = 1
            ORDER BY pn.created_at DESC LIMIT 10
        ", $childIds)->getResultArray();
        foreach ($rows as $r) {
            $label = !empty($r['title']) ? $r['title'] : ucfirst($r['note_type']).' note';
            $items[] = ['ts'=>$r['ts'], 'type'=>'note', 'icon'=>'ri-file-text-line',
                'status'=>'note', 'child'=>$r['child_name'], 'student_id'=>$r['student_id'],
                'text'=>$label];
        }

        usort($items, fn($a, $b) => strcmp($b['ts'], $a['ts']));
        return array_slice($items, 0, $limit);
    }
}
