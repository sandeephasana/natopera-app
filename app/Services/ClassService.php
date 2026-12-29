<?php

namespace App\Services;

/**
 * ClassService — the class-management brain (V2.0.002).
 *
 * The operational parallel to SemesterService: it knows a class's DERIVED
 * lifecycle (upcoming → active → completed / archived, from dates),
 * its priority, its display order, and its live OPERATIONAL stats — enrolment vs
 * capacity, attendance %, revenue, week-of-term progress, days remaining, today's
 * & next session, and products/events touching its students. The class screen (and
 * anything else) reads from here so a class means the same thing everywhere.
 *
 * Reuse, not duplication:
 *   • the same date-derivation shape as SemesterService (mirrored, not copied for
 *     semesters);
 *   • the canonical "operational class" definition matches BusinessRules
 *     (active + not archived + teacher + active semester/location + within dates +
 *     weekday) — today/next session are computed from the class's own schedule;
 *   • the stored `status` column + `archived_at` are LEFT UNTOUCHED (the enrolment
 *     gate BusinessRules uses); lifecycle is derived on read.
 *   • `display_order` (int) = drag-&-drop order; `is_priority` (bool) = the Priority
 *     Class, one per location (migration 55).
 */
class ClassService
{
    public const UPCOMING  = 'upcoming';
    public const ACTIVE    = 'active';
    public const COMPLETED = 'completed';
    public const ARCHIVED  = 'archived';

    private const DAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    private \CodeIgniter\Database\BaseConnection $db;
    private string $today;

    public function __construct()
    {
        $this->db    = db_connect();
        $this->today = date('Y-m-d');
    }

    // ── Derived lifecycle status ─────────────────────────────────────────

    /**
     * V5.9.623 — SQL twin of the "semester archived ⇒ class archived" rule below,
     * for queries that build their own list of current classes. $alias = nato_classes.
     */
    public static function semesterOpenSql(string $alias = 'c'): string
    {
        return "NOT EXISTS (SELECT 1 FROM nato_semesters sarch WHERE sarch.id = {$alias}.semester_id AND sarch.status = 'archived')";
    }

    /**
     * Lifecycle shown to users, derived from dates + stored status. Archived wins.
     *
     * V5.9.623 — a class is archived when it was archived itself (archived_at) OR
     * when its SEMESTER is archived (`semester_status` on the row). Derived, never
     * stamped on the class, so restoring the semester brings back exactly its own
     * classes and leaves independently archived ones archived — and enrollments,
     * attendance, invoices and the class rows themselves are never written.
     */
    public function deriveStatus(array $c): string
    {
        if (! empty($c['archived_at']) || ($c['semester_status'] ?? '') === 'archived') {
            return self::ARCHIVED;
        }
        $start = $c['start_date'] ?? null;
        $end   = $c['end_date'] ?? null;

        if (($c['status'] ?? '') === 'completed' || (! empty($end) && $this->today > $end)) {
            return self::COMPLETED;
        }
        if (! empty($start) && $this->today < $start) {
            return self::UPCOMING;
        }
        return self::ACTIVE;
    }

    /** Week-of-term progress: ['week'=>X,'total'=>Y,'pct'=>0-100] or null when undated. */
    public function weeks(array $c): ?array
    {
        $start = $c['start_date'] ?? null;
        $end   = $c['end_date'] ?? null;
        if (empty($start) || empty($end)) {
            return null;
        }
        $s = strtotime($start);
        $e = strtotime($end);
        $n = strtotime($this->today);
        if ($e <= $s) {
            return ['week' => 1, 'total' => 1, 'pct' => $n >= $e ? 100 : 0];
        }
        $total = max(1, (int) ceil(($e - $s) / (7 * 86400)));
        $week  = (int) floor(($n - $s) / (7 * 86400)) + 1;
        $week  = max(1, min($total, $week));
        $pct   = max(0, min(100, (int) round(($n - $s) / ($e - $s) * 100)));
        return ['week' => $week, 'total' => $total, 'pct' => $pct];
    }

    /** Whole days until the class ends (negative if past), or null. */
    public function daysRemaining(array $c): ?int
    {
        if (empty($c['end_date'])) {
            return null;
        }
        return (int) floor((strtotime($c['end_date']) - strtotime($this->today)) / 86400);
    }

    /** Scheduled weekday abbreviations for a class, e.g. ['mon','wed','fri']. */
    private function scheduleDays(array $c): array
    {
        return array_values(array_filter(array_map(
            static fn ($d) => strtolower(trim($d)),
            explode(',', (string) ($c['schedule_day'] ?? ''))
        )));
    }

    /** Today's session slot for a class, or null (only for a live class meeting today). */
    public function todaySession(array $c): ?array
    {
        if ($this->deriveStatus($c) !== self::ACTIVE) {
            return null;
        }
        if (! in_array(strtolower(date('D')), $this->scheduleDays($c), true)) {
            return null;
        }
        return ['start' => substr((string) $c['start_time'], 0, 5), 'end' => substr((string) $c['end_time'], 0, 5)];
    }

    /** Next upcoming session date+time from the class's own schedule, or null. */
    public function nextSession(array $c): ?array
    {
        $days = $this->scheduleDays($c);
        if (! $days || empty($c['start_time'])) {
            return null;
        }
        $end = $c['end_date'] ?? null;
        for ($i = 0; $i <= 13; $i++) {
            $ts   = strtotime("+{$i} day", strtotime($this->today));
            $date = date('Y-m-d', $ts);
            if (! empty($c['start_date']) && $date < $c['start_date']) {
                continue;
            }
            if (! empty($end) && $date > $end) {
                break;
            }
            $dow = strtolower(date('D', $ts));
            if (! in_array($dow, $days, true)) {
                continue;
            }
            // Skip today's slot once its end time has passed.
            if ($i === 0 && ! empty($c['end_time']) && date('H:i') > substr((string) $c['end_time'], 0, 5)) {
                continue;
            }
            return [
                'date'  => $date,
                'label' => ($i === 0 ? 'Today' : ($i === 1 ? 'Tomorrow' : date('D, M j', $ts))),
                'start' => substr((string) $c['start_time'], 0, 5),
                'end'   => substr((string) $c['end_time'], 0, 5),
            ];
        }
        return null;
    }

    // ── Enriched list ────────────────────────────────────────────────────

    /**
     * Classes for a tenant, enriched with derived status + operational stats.
     * Its own query (includes archived so the Archived tab works); stats batched.
     *
     * @param array{status?:string,semester_id?:int,teacher_id?:int,location_id?:int,priority?:bool,search?:string} $filters
     * @return array<int,array<string,mixed>>
     */
    public function getForTenant(int $tenantId, array $filters = []): array
    {
        $rows = $this->db->table('nato_classes c')
            ->select('c.*,
                      s.name AS semester_name, s.status AS semester_status,
                      l.name AS location_name, l.status AS location_status,
                      CONCAT(t.first_name," ",t.last_name) AS teacher_name, t.avatar AS teacher_avatar')
            ->join('nato_semesters s', 's.id = c.semester_id', 'left')
            ->join('nato_locations l', 'l.id = c.location_id', 'left')
            ->join('nato_users     t', 't.id = c.teacher_id',  'left')
            ->where('c.tenant_id', $tenantId)
            ->orderBy('c.display_order', 'ASC')->orderBy('c.start_time', 'ASC')
            ->get()->getResultArray();

        if (! $rows) {
            return [];
        }

        $ids   = array_map(static fn ($r) => (int) $r['id'], $rows);
        $stats = $this->batchStats($tenantId, $ids);

        $out = [];
        foreach ($rows as $r) {
            $cid = (int) $r['id'];
            $r['lifecycle']      = $this->deriveStatus($r);
            $r['weeks']          = $this->weeks($r);
            $r['progress']       = $r['weeks']['pct'] ?? null;
            $r['days_remaining'] = $this->daysRemaining($r);
            $r['today_session']  = $this->todaySession($r);
            $r['next_session']   = $this->nextSession($r);
            $r['is_priority']    = (int) ($r['is_priority'] ?? 0);
            $r = array_merge($r, $stats[$cid] ?? $this->emptyStats());
            $out[] = $r;
        }

        return $this->applyFilters($out, $filters);
    }

    /** In-memory filter over the enriched list (derived lifecycle can't be SQL-filtered). */
    private function applyFilters(array $list, array $filters): array
    {
        $status = $filters['status'] ?? 'default';
        $sem    = (int) ($filters['semester_id'] ?? 0);
        $tch    = (int) ($filters['teacher_id'] ?? 0);
        $loc    = (int) ($filters['location_id'] ?? 0);
        $prio   = ! empty($filters['priority']);
        $search = strtolower(trim((string) ($filters['search'] ?? '')));

        return array_values(array_filter($list, function ($c) use ($status, $sem, $tch, $loc, $prio, $search) {
            // Default view = current operational work (active + upcoming).
            if ($status === 'default' && ! in_array($c['lifecycle'], [self::ACTIVE, self::UPCOMING], true)) {
                return false;
            }
            if ($status !== 'default' && $status !== 'all' && $c['lifecycle'] !== $status) {
                return false;
            }
            if ($prio && empty($c['is_priority']))                        return false;
            if ($sem > 0 && (int) ($c['semester_id'] ?? 0) !== $sem)      return false;
            if ($tch > 0 && (int) ($c['teacher_id'] ?? 0) !== $tch)       return false;
            if ($loc > 0 && (int) ($c['location_id'] ?? 0) !== $loc)      return false;
            if ($search !== ''
                && strpos(strtolower($c['name']), $search) === false
                && strpos(strtolower((string) ($c['teacher_name'] ?? '')), $search) === false
                && strpos(strtolower((string) ($c['semester_name'] ?? '')), $search) === false
                && strpos(strtolower((string) ($c['location_name'] ?? '')), $search) === false) {
                return false;
            }
            return true;
        }));
    }

    /** Batched per-class operational stats keyed by class id (≈5 queries total). */
    private function batchStats(int $tenantId, array $ids): array
    {
        $in  = implode(',', array_map('intval', $ids));
        $out = [];
        foreach ($ids as $id) {
            $out[(int) $id] = $this->emptyStats();
        }

        // Enrolment (active)
        foreach ($this->db->query(
            "SELECT class_id, COUNT(*) AS n FROM nato_enrollments
             WHERE class_id IN ($in) AND status='active' GROUP BY class_id"
        )->getResultArray() as $r) {
            $out[(int) $r['class_id']]['enrolled'] = (int) $r['n'];
        }

        // Attendance % — MetricRules rule (late = attended, excused not counted),
        // all-time, same figure as the Class 360 header (ClassManageModel::overview).
        foreach ($this->db->query(
            "SELECT class_id, ROUND(" . MetricRules::attendedSql('status') . " * 100 / NULLIF(" . MetricRules::countedSql('status') . ", 0)) AS pct
             FROM nato_attendance WHERE tenant_id = ? AND class_id IN ($in) GROUP BY class_id",
            [$tenantId]
        )->getResultArray() as $r) {
            $out[(int) $r['class_id']]['attendance_pct'] = $r['pct'] === null ? null : (int) $r['pct'];
        }

        // Revenue + outstanding (orders → enrollment → class)
        foreach ($this->db->query(
            "SELECT e.class_id,
                    COALESCE(SUM(" . \App\Models\InvoiceModel::paymentsOnOrderSql('o') . "),0) AS revenue,
                    COALESCE(SUM(CASE WHEN o.status IN('pending','partial','overdue') AND o.due_amount > 0 THEN o.due_amount ELSE 0 END),0) AS outstanding
             FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id
             WHERE o.tenant_id = ? AND e.class_id IN ($in) GROUP BY e.class_id",
            [$tenantId]
        )->getResultArray() as $r) {
            $out[(int) $r['class_id']]['revenue']     = (float) $r['revenue'];
            $out[(int) $r['class_id']]['outstanding'] = (float) $r['outstanding'];
        }

        // Active products among the class's students (reuses nato_product_assignments)
        foreach ($this->db->query(
            "SELECT e.class_id, COUNT(DISTINCT pa.id) AS n
             FROM nato_product_assignments pa
             JOIN nato_enrollments e ON e.student_id = pa.student_id AND e.status='active'
             WHERE pa.tenant_id = ? AND e.class_id IN ($in)
               AND pa.status IN ('active','purchased','overdue') GROUP BY e.class_id",
            [$tenantId]
        )->getResultArray() as $r) {
            $out[(int) $r['class_id']]['products'] = (int) $r['n'];
        }

        // Upcoming events the class's students perform in (reuses nato_event_performers)
        foreach ($this->db->query(
            "SELECT e.class_id, COUNT(DISTINCT ep.event_id) AS n
             FROM nato_event_performers ep
             JOIN nato_enrollments e ON e.student_id = ep.student_id AND e.status='active'
             JOIN nato_events ev ON ev.id = ep.event_id AND ev.event_date >= CURDATE() AND ev.archived_at IS NULL
             WHERE ev.tenant_id = ? AND e.class_id IN ($in) GROUP BY e.class_id",
            [$tenantId]
        )->getResultArray() as $r) {
            $out[(int) $r['class_id']]['events'] = (int) $r['n'];
        }

        return $out;
    }

    private function emptyStats(): array
    {
        return [
            'enrolled' => 0, 'attendance_pct' => null,
            'revenue' => 0.0, 'outstanding' => 0.0,
            'products' => 0, 'events' => 0,
        ];
    }

    // ── Priority Class ───────────────────────────────────────────────────

    /** Set is_priority for $id and clear it for every other class in the same location. */
    public function setPriority(int $id, int $tenantId): bool
    {
        $cls = $this->db->table('nato_classes')->where('id', $id)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (! $cls) {
            return false;
        }
        $this->db->transStart();
        $clear = $this->db->table('nato_classes')->where('tenant_id', $tenantId);
        if ($cls['location_id'] === null) {
            $clear->where('location_id IS NULL', null, false);
        } else {
            $clear->where('location_id', $cls['location_id']);
        }
        $clear->set('is_priority', 0)->update();
        $this->db->table('nato_classes')->where('id', $id)->set('is_priority', 1)->update();
        $this->db->transComplete();

        return $this->db->transStatus() !== false;
    }

    /** Persist a new drag-&-drop order for a set of class ids (tenant-scoped). */
    public function reorder(int $tenantId, array $orderedIds): void
    {
        foreach (array_values($orderedIds) as $pos => $id) {
            $this->db->table('nato_classes')
                ->where('id', (int) $id)->where('tenant_id', $tenantId)
                ->set('display_order', $pos + 1)->update();
        }
    }

    // ── Lifecycle counts for the filter-bar badges ───────────────────────

    /**
     * V5.9.000 — the ONE "active classes" figure for dashboards: classes whose
     * DERIVED lifecycle is active (dates + stored status + archived — exactly
     * what the Classes page's Active tab lists), optionally in one semester.
     * avg_size = mean active enrollment over those classes that have students
     * (the same 'enrolled' column the Classes page shows).
     *
     * V5.9.623 — 'upcoming' = classes the Upcoming tab lists, from the same read.
     *
     * @return array{count:int, upcoming:int, avg_size:float, enrolled:int}
     */
    public function activeSummary(int $tenantId, ?int $semesterId = null): array
    {
        $all   = $this->getForTenant($tenantId, ['status' => 'all', 'semester_id' => (int) ($semesterId ?? 0)]);
        $list  = array_values(array_filter($all, static fn ($c) => $c['lifecycle'] === self::ACTIVE));
        $sized = array_values(array_filter($list, static fn ($c) => (int) ($c['enrolled'] ?? 0) > 0));
        $sum   = array_sum(array_map(static fn ($c) => (int) $c['enrolled'], $sized));
        return [
            'count'    => count($list),
            'upcoming' => count(array_filter($all, static fn ($c) => $c['lifecycle'] === self::UPCOMING)),
            'avg_size' => $sized ? round($sum / count($sized), 1) : 0.0,
            'enrolled' => $sum,
        ];
    }

    /**
     * Tab badge counts. V5.9.619 — counted with the SAME rules as the list
     * (applyFilters): the semester / teacher / location / search filters the
     * page has applied are honoured, only the status tab itself is left open,
     * so "Completed (N)" is exactly the number of rows the Completed tab lists.
     * 'current' = active + upcoming (the default tab). 'priority' = priority
     * classes in the Current scope — what the Priority tab actually shows.
     *
     * @return array<string,int>
     */
    public function statusCounts(int $tenantId, array $filters = []): array
    {
        $scope = array_merge($filters, ['status' => 'all', 'priority' => false]);
        $all = $this->getForTenant($tenantId, $scope);
        $c = ['all' => count($all), 'current' => 0, 'active' => 0, 'upcoming' => 0, 'completed' => 0,
              'archived' => 0, 'priority' => 0];
        foreach ($all as $x) {
            $c[$x['lifecycle']] = ($c[$x['lifecycle']] ?? 0) + 1;
            $isCurrent = in_array($x['lifecycle'], [self::ACTIVE, self::UPCOMING], true);
            if ($isCurrent) { $c['current']++; }
            if ($isCurrent && ! empty($x['is_priority'])) { $c['priority']++; }
        }
        return $c;
    }
}
