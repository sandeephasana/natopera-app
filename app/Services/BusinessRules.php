<?php

namespace App\Services;

/**
 * BusinessRules — single source of truth for cross-module lifecycle rules
 * (V1.4.002 audit).
 *
 * Before this service, the same rule ("which classes run today", "who owes fees",
 * "is this agreement active") was re-expressed as inline SQL in every dashboard,
 * calendar and widget — and drifted. Each screen must now call THESE methods so a
 * class/agreement/invoice means the same thing everywhere: expired is expired,
 * archived is archived, cancelled is cancelled — on every screen.
 *
 * Rules confirmed with the product owner (V1.4.002):
 *   • Operational class on date D = active + NOT archived + within its own term
 *     dates + scheduled on D's weekday + teacher assigned (active) + semester
 *     active + location active.
 *   • Outstanding fees = pending/partial/overdue order with a balance, owed by an
 *     ACTIVE, non-archived student. (Cancelled/refunded orders already excluded.)
 *   • Agreement active = status 'active' AND not past its end date (date-aware —
 *     never depends on a cron having run).
 */
class BusinessRules
{
    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    // ── Classes ──────────────────────────────────────────────────────────

    /**
     * The canonical "operational classes on a given date" query. Every
     * Today's-Classes / attendance / calendar-day widget calls this so they can
     * never disagree.
     *
     * @return array<int,array<string,mixed>> full class rows + location_name,
     *   teacher_name, teacher_uid, enrolled
     */
    /**
     * @param int|null $semesterId V2.1.001 — optional, additive. When given, scopes
     *   to that ONE semester's classes explicitly (dropping the "semester must be
     *   currently active" requirement, since the caller already made an explicit
     *   choice). When null (every existing caller — Calendar, attendance, etc.),
     *   behavior is byte-identical to before this parameter was added.
     */
    public function classesOnDate(int $tenantId, string $date, ?int $locationId = null, ?int $semesterId = null, ?array $onlyClassIds = null): array
    {
        if (! strtotime($date)) {
            $date = date('Y-m-d');
        }
        $dow = strtolower(date('D', strtotime($date)));   // mon, tue, …

        // Aliases cover every consumer: `enrolled` (dashboard/calendar) and
        // `enrolled_count` + `semester_name` (attendance list) are both provided
        // so this is a drop-in for all screens.
        // V5.9.000 — "active semester" = SemesterService::deriveStatus (not
        // archived, and the date falls inside the term; undated terms keep the
        // stored 'active' flag), so a finished term's classes never show as held.
        $semesterJoin = $semesterId ? 'JOIN nato_semesters s ON s.id = c.semester_id'
            : "JOIN nato_semesters s ON s.id = c.semester_id AND s.status <> 'archived'
                  AND ( (s.start_date IS NULL AND s.end_date IS NULL AND s.status = 'active')
                     OR ((s.start_date IS NOT NULL OR s.end_date IS NOT NULL)
                         AND (s.start_date IS NULL OR s.start_date <= " . $this->db->escape($date) . ")
                         AND (s.end_date   IS NULL OR s.end_date   >= " . $this->db->escape($date) . ")) )";
        $sql = "SELECT c.*, l.name AS location_name, s.name AS semester_name,
                       CONCAT(t.first_name,' ',t.last_name) AS teacher_name, t.id AS teacher_uid,
                       (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id AND e.status = 'active') AS enrolled,
                       (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id AND e.status = 'active') AS enrolled_count
                FROM nato_classes c
                {$semesterJoin}
                -- nato_locations.status is a tinyint flag (1 = active), NOT the
                -- string 'active' used by class/semester/student tables.
                JOIN nato_locations l ON l.id = c.location_id AND l.status = 1
                JOIN nato_users     t ON t.id = c.teacher_id  AND t.archived_at IS NULL
                WHERE c.tenant_id = ?
                  AND c.status = 'active'
                  AND c.archived_at IS NULL
                  AND c.teacher_id > 0
                  AND (c.start_date IS NULL OR c.start_date <= ?)
                  AND (c.end_date   IS NULL OR c.end_date   >= ?)
                  AND FIND_IN_SET(?, REPLACE(LOWER(c.schedule_day),' ',''))";
        $params = [$tenantId, $date, $date, $dow];

        // V5.9.100 — heldOnDate() asks for specific classes (makeup sessions
        // moved onto this date) regardless of their weekly weekday.
        if ($onlyClassIds !== null) {
            $ids = array_values(array_filter(array_map('intval', $onlyClassIds)));
            if (! $ids) {
                return [];
            }
            $sql = str_replace("AND FIND_IN_SET(?, REPLACE(LOWER(c.schedule_day),' ',''))",
                'AND c.id IN (' . implode(',', $ids) . ')', $sql);
            array_pop($params);
        }

        if ($locationId) {
            $sql .= ' AND c.location_id = ?';
            $params[] = $locationId;
        }
        if ($semesterId) {
            $sql .= ' AND c.semester_id = ?';
            $params[] = $semesterId;
        }
        $sql .= ' ORDER BY c.start_time ASC';

        return $this->db->query($sql, $params)->getResultArray();
    }

    /**
     * V5.9.100 — the class SESSIONS actually held on a date: classesOnDate()
     * with the per-occurrence overrides (nato_class_session_overrides) applied
     * exactly the way AttendanceComplianceService counts due sessions:
     *   - a 'cancelled' / 'missed' / 'rescheduled' (moved away) / 'makeup_extra'
     *     override on original_date removes that date's session,
     *   - a 'rescheduled' / 'makeup_extra' session whose makeup_date is this
     *     date is added (with the makeup times),
     *   - a session that already has attendance on this date stays (it happened).
     * Used for "today's classes" counts, the Attendance page and "attendance
     * not marked". classesOnDate() itself is unchanged (rental studio conflicts
     * keep using the plain weekly schedule).
     */
    public function heldOnDate(int $tenantId, string $date, ?int $locationId = null, ?int $semesterId = null): array
    {
        if (! strtotime($date)) {
            $date = date('Y-m-d');
        }
        $rows = $this->dropCancelledSessions($this->classesOnDate($tenantId, $date, $locationId, $semesterId), $date);

        // Makeup / rescheduled sessions moved ONTO this date.
        $moved = $this->db->query(
            "SELECT class_id, makeup_start, makeup_end, makeup_location_id
               FROM nato_class_session_overrides
              WHERE tenant_id = ? AND status = 'active' AND makeup_date = ?
                AND action IN ('rescheduled','makeup_extra')",
            [$tenantId, $date]
        )->getResultArray();
        if ($moved) {
            $have = array_flip(array_map('intval', array_column($rows, 'id')));
            $ids  = array_values(array_diff(array_unique(array_map('intval', array_column($moved, 'class_id'))), array_keys($have)));
            $base = $ids ? $this->classesOnDate($tenantId, $date, null, $semesterId, $ids) : [];
            $byId = [];
            foreach ($base as $b) { $byId[(int) $b['id']] = $b; }
            foreach ($moved as $m) {
                $cid = (int) $m['class_id'];
                if (isset($have[$cid]) || ! isset($byId[$cid])) {
                    continue;
                }
                $locId = (int) ($m['makeup_location_id'] ?: $byId[$cid]['location_id']);
                if ($locationId && $locId !== (int) $locationId) {
                    continue;
                }
                $r = $byId[$cid];
                if (! empty($m['makeup_start'])) { $r['start_time'] = $m['makeup_start']; }
                if (! empty($m['makeup_end']))   { $r['end_time']   = $m['makeup_end']; }
                $r['is_makeup'] = 1;
                $rows[] = $r;
                $have[$cid] = true;
            }
            usort($rows, static fn ($a, $b) => strcmp((string) $a['start_time'], (string) $b['start_time']));
        }
        return array_values($rows);
    }

    /**
     * V5.9.100 — drop rows (each with an `id` = class id) whose session on
     * $date was cancelled / missed / moved away, unless attendance was already
     * taken for that class on that date. Works on any per-class list
     * ($idKey names the class-id column, e.g. 'class_id' for enrollment rows).
     */
    public function dropCancelledSessions(array $rows, string $date, string $idKey = 'id'): array
    {
        if (! $rows) {
            return $rows;
        }
        $ids = array_values(array_unique(array_map(static fn ($r) => (int) ($r[$idKey] ?? 0), $rows)));
        $off = array_flip(array_map('intval', array_column($this->db->table('nato_class_session_overrides')
            ->select('class_id')->distinct()
            ->whereIn('class_id', $ids)->where('original_date', $date)->where('status', 'active')
            ->whereIn('action', ['cancelled', 'missed', 'rescheduled', 'makeup_extra'])
            ->get()->getResultArray(), 'class_id')));
        if (! $off) {
            return $rows;
        }
        $marked = array_flip(array_map('intval', array_column($this->db->table('nato_attendance')
            ->select('class_id')->distinct()
            ->whereIn('class_id', array_keys($off))->where('attended_date', $date)
            ->get()->getResultArray(), 'class_id')));
        return array_values(array_filter($rows, static fn ($r) => ! isset($off[(int) ($r[$idKey] ?? 0)]) || isset($marked[(int) ($r[$idKey] ?? 0)])));
    }

    /** Operational class sessions held today (V5.9.100: session overrides applied). */
    public function todaysClasses(int $tenantId, ?int $locationId = null, ?int $semesterId = null): array
    {
        return $this->heldOnDate($tenantId, date('Y-m-d'), $locationId, $semesterId);
    }

    // ── Fees / invoices ──────────────────────────────────────────────────

    /**
     * Outstanding fees (balance > 0 on a pending/partial/overdue invoice).
     *
     * V5.9.000 — MetricRules #3: genuine balances of inactive / archived
     * students are INCLUDED (was: active, non-archived only), exactly like
     * InvoiceModel::getOutstandingTotals. Each row carries student_status +
     * student_archived so screens can label those students instead of hiding them.
     *
     * @param int|null $semesterId V2.1.001 — optional, additive. When given,
     *   scopes to orders linked (via enrollment_id) to that semester only.
     *   Orders with no enrollment_id (e.g. product/other fees) are excluded
     *   when a semester filter is active, since they can't be attributed to
     *   one. Null (every existing caller) is byte-identical to before.
     * @param int|null $dueWithinDays V2.2.000 — optional, additive. When given,
     *   narrows to invoices whose due_date falls between today and today+N
     *   (so 0 = "due today"). Orders with a NULL due_date are excluded, since
     *   an undated invoice can't be "due" on any particular day. Null (every
     *   pre-V2.2.000 caller) leaves the result set exactly as before.
     *
     * @return array<int,array<string,mixed>>
     */
    public function outstandingFees(int $tenantId, int $limit = 0, ?int $semesterId = null, ?int $dueWithinDays = null): array
    {
        $join = $semesterId ? 'JOIN nato_enrollments en ON en.id = o.enrollment_id AND en.semester_id = ?' : '';
        $sql = "SELECT o.id AS order_id, o.student_id, o.due_amount, o.invoice_type, o.due_date, o.status,
                       CONCAT(s.first_name,' ',s.last_name) AS student_name,
                       s.status AS student_status, (s.archived_at IS NOT NULL) AS student_archived
                FROM nato_orders o
                JOIN nato_students s ON s.id = o.student_id
                {$join}
                WHERE o.tenant_id = ?
                  AND o.status IN ('overdue','pending','partial') AND o.due_amount > 0";
        $params = $semesterId ? [$semesterId, $tenantId] : [$tenantId];

        if ($dueWithinDays !== null) {
            $sql .= ' AND o.due_date IS NOT NULL
                      AND o.due_date >= CURDATE()
                      AND o.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)';
            $params[] = max(0, $dueWithinDays);
        }

        $sql .= " ORDER BY (o.status = 'overdue') DESC, o.due_date ASC";
        if ($limit > 0) {
            $sql .= ' LIMIT ?';
            $params[] = $limit;
        }

        return $this->db->query($sql, $params)->getResultArray();
    }

    /**
     * Count + total $ of outstanding fees.
     * V5.9.000 — delegates to the owner InvoiceModel::getOutstandingTotals (all
     * students, balance > 0), so the calendar and the dashboard cannot differ.
     */
    public function outstandingFeesSummary(int $tenantId): array
    {
        $t = (new \App\Models\InvoiceModel())->getOutstandingTotals($tenantId);
        return ['count' => $t['count'], 'total' => $t['amount']];
    }

    // ── Rental agreements ────────────────────────────────────────────────

    /**
     * Date-aware "active agreement" test — the authoritative rule. An agreement
     * is operationally active only if its status is 'active' AND today is not
     * past its end date, regardless of whether the markExpired cron has run.
     */
    public static function isAgreementActive(array $agreement, ?string $on = null): bool
    {
        if (($agreement['status'] ?? null) !== 'active') {
            return false;
        }
        $end = $agreement['agreement_end_date'] ?? null;
        if (empty($end)) {
            return true;
        }

        return $end >= ($on ?: date('Y-m-d'));
    }

    /**
     * Apply the date-aware active-agreement filter to a query builder whose
     * agreement table is aliased $alias. Use everywhere a booking/billing/
     * calendar query joins an agreement.
     */
    public function whereAgreementActive(
        \CodeIgniter\Database\BaseBuilder $builder,
        string $alias = 'ag',
        ?string $on = null
    ): \CodeIgniter\Database\BaseBuilder {
        $on = $on ?: date('Y-m-d');

        return $builder->where("{$alias}.status", 'active')
            ->groupStart()
                ->where("{$alias}.agreement_end_date IS NULL", null, false)
                ->orWhere("{$alias}.agreement_end_date >=", $on)
            ->groupEnd();
    }
}
