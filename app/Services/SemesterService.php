<?php

namespace App\Services;

/**
 * SemesterService — the academic-management brain (V1.4.005).
 *
 * One place that knows: a semester's DERIVED lifecycle status (upcoming → active
 * → completed → archived, computed from dates), its priority, its display order,
 * and its live stats (classes, students, teachers, revenue, attendance, progress).
 * Dashboards, the calendar, reports and the semester screen all read from here so
 * "the current academic term" means the same thing everywhere.
 *
 * Design (backward-compatible):
 *   • The stored `status` column (active/inactive/archived) is left untouched — it
 *     remains the manual/enrollment gate that BusinessRules and existing code use.
 *   • The lifecycle status shown to users is DERIVED from dates on read, so a
 *     semester whose end date has passed reads as "Completed" and drops out of the
 *     default view without any column change.
 *   • `priority` (int) is the drag-&-drop display order. `is_priority` (bool) is
 *     the Priority Semester — one per location — that drives the default context.
 */
class SemesterService
{
    public const UPCOMING  = 'upcoming';
    public const ACTIVE    = 'active';
    public const COMPLETED = 'completed';
    public const ARCHIVED  = 'archived';

    private \CodeIgniter\Database\BaseConnection $db;
    private string $today;

    public function __construct()
    {
        $this->db    = db_connect();
        $this->today = date('Y-m-d');
    }

    // ── Derived lifecycle status ─────────────────────────────────────────

    /**
     * The lifecycle status shown to users, derived from dates.
     * Archived (stored) always wins; otherwise dates decide.
     */
    public function deriveStatus(array $sem): string
    {
        if (($sem['status'] ?? '') === 'archived') {
            return self::ARCHIVED;
        }
        $start = $sem['start_date'] ?? null;
        $end   = $sem['end_date'] ?? null;

        // No dates → fall back to the stored flag (inactive reads as upcoming).
        if (empty($start) && empty($end)) {
            return ($sem['status'] ?? '') === 'active' ? self::ACTIVE : self::UPCOMING;
        }
        if (! empty($start) && $this->today < $start) {
            return self::UPCOMING;
        }
        if (! empty($end) && $this->today > $end) {
            return self::COMPLETED;
        }
        return self::ACTIVE;
    }

    /** Percent of the term elapsed (0–100), or null when undated. */
    public function progress(array $sem): ?int
    {
        $start = $sem['start_date'] ?? null;
        $end   = $sem['end_date'] ?? null;
        if (empty($start) || empty($end)) {
            return null;
        }
        $s = strtotime($start);
        $e = strtotime($end);
        $n = strtotime($this->today);
        if ($e <= $s) {
            return $n >= $e ? 100 : 0;
        }
        return max(0, min(100, (int) round(($n - $s) / ($e - $s) * 100)));
    }

    /** Whole days from today until the term ends (negative if past), or null. */
    public function daysRemaining(array $sem): ?int
    {
        if (empty($sem['end_date'])) {
            return null;
        }
        return (int) floor((strtotime($sem['end_date']) - strtotime($this->today)) / 86400);
    }

    // ── Enriched list ────────────────────────────────────────────────────

    /**
     * Semesters for a tenant, enriched with derived status + all card stats,
     * with optional filters. Stats are batched (≈6 queries total, not N+1).
     *
     * @param array{status?:string,year?:string,location_id?:int,priority?:bool,search?:string} $filters
     * @return array<int,array<string,mixed>>
     */
    public function getForTenant(int $tenantId, array $filters = []): array
    {
        $rows = $this->db->table('nato_semesters s')
            ->select('s.*, l.name AS location_name, l.city AS location_city')
            ->join('nato_locations l', 'l.id = s.location_id', 'left')
            ->where('s.tenant_id', $tenantId)
            ->orderBy('s.priority', 'ASC')->orderBy('s.start_date', 'DESC')
            ->get()->getResultArray();

        if (! $rows) {
            return [];
        }

        $ids   = array_map(static fn ($r) => (int) $r['id'], $rows);
        $stats = $this->batchStats($tenantId, $ids);

        $out = [];
        foreach ($rows as $r) {
            $sid = (int) $r['id'];
            $r['lifecycle']      = $this->deriveStatus($r);
            $r['progress']       = $this->progress($r);
            $r['days_remaining'] = $this->daysRemaining($r);
            $r['academic_year']  = $this->academicYear($r);
            $r['is_priority']    = (int) ($r['is_priority'] ?? 0);
            $r = array_merge($r, $stats[$sid] ?? $this->emptyStats());
            $out[] = $r;
        }

        return $this->applyFilters($out, $filters);
    }

    /** In-memory filter over the enriched list (derived status can't be SQL-filtered). */
    private function applyFilters(array $list, array $filters): array
    {
        $status = $filters['status'] ?? 'default';
        $year   = $filters['year']   ?? '';
        $loc    = (int) ($filters['location_id'] ?? 0);
        $prio   = ! empty($filters['priority']);
        $search = strtolower(trim((string) ($filters['search'] ?? '')));

        return array_values(array_filter($list, function ($s) use ($status, $year, $loc, $prio, $search) {
            // Default view = current academic work only (active + upcoming).
            if ($status === 'default' && ! in_array($s['lifecycle'], [self::ACTIVE, self::UPCOMING], true)) {
                return false;
            }
            if ($status !== 'default' && $status !== 'all' && $s['lifecycle'] !== $status) {
                return false;
            }
            if ($prio && empty($s['is_priority'])) {
                return false;
            }
            if ($year !== '' && (string) $s['academic_year'] !== (string) $year) {
                return false;
            }
            if ($loc > 0 && (int) ($s['location_id'] ?? 0) !== $loc) {
                return false;
            }
            if ($search !== '' && strpos(strtolower($s['name']), $search) === false
                && strpos(strtolower((string) ($s['location_name'] ?? '')), $search) === false) {
                return false;
            }
            return true;
        }));
    }

    /** Batched per-semester stats keyed by semester id. */
    private function batchStats(int $tenantId, array $ids): array
    {
        $in  = implode(',', array_map('intval', $ids));
        $out = [];
        foreach ($ids as $id) {
            $out[(int) $id] = $this->emptyStats();
        }

        // Class breakdown — V5.9.000: each class's DERIVED lifecycle
        // (ClassService::deriveStatus — dates + stored status + archived), the
        // same status the Classes page shows, so a semester card can no longer
        // call a finished class "Active". cls_cancelled keeps the stored flag.
        $classSvc = new ClassService();
        foreach ($this->db->query(
            "SELECT c.id, c.semester_id, c.status, c.start_date, c.end_date, c.archived_at, s.status AS semester_status
             FROM nato_classes c JOIN nato_semesters s ON s.id = c.semester_id
             WHERE c.tenant_id = ? AND c.semester_id IN ($in)",
            [$tenantId]
        )->getResultArray() as $c) {
            $sid = (int) $c['semester_id'];
            $lc  = $classSvc->deriveStatus($c);
            $out[$sid]['cls_total']++;
            if ($lc === ClassService::ARCHIVED)       { $out[$sid]['cls_archived']++; }
            elseif ($lc === ClassService::COMPLETED)  { $out[$sid]['cls_completed']++; }
            elseif ($lc === ClassService::UPCOMING)   { $out[$sid]['cls_upcoming']++; }
            else                                      { $out[$sid]['cls_active']++; }
            if (($c['status'] ?? '') === 'inactive')   { $out[$sid]['cls_cancelled']++; }
        }

        // Teachers (distinct) — V5.9.000: the whole teaching team (lead +
        // nato_class_teachers members, as ClassTeacherService::teachesSql defines
        // "teaches"), not the lead teacher only.
        foreach ($this->db->query(
            "SELECT t.semester_id, COUNT(DISTINCT t.uid) AS n FROM (
                 SELECT semester_id, teacher_id AS uid FROM nato_classes
                  WHERE tenant_id = ? AND semester_id IN ($in) AND teacher_id > 0
                 UNION
                 SELECT c.semester_id, ct.user_id FROM nato_class_teachers ct
                   JOIN nato_classes c ON c.id = ct.class_id
                  WHERE c.tenant_id = ? AND c.semester_id IN ($in)
             ) t GROUP BY t.semester_id",
            [$tenantId, $tenantId]
        )->getResultArray() as $r) {
            $out[(int) $r['semester_id']]['teachers'] = (int) $r['n'];
        }

        // Students (distinct active enrollments)
        foreach ($this->db->query(
            "SELECT semester_id, COUNT(DISTINCT student_id) AS n
             FROM nato_enrollments WHERE semester_id IN ($in) AND status='active' GROUP BY semester_id"
        )->getResultArray() as $r) {
            $out[(int) $r['semester_id']]['students'] = (int) $r['n'];
        }

        // Today's operational classes per semester (canonical rule inline)
        $dow = strtolower(date('D'));
        foreach ($this->db->query(
            "SELECT c.semester_id, COUNT(*) AS n
             FROM nato_classes c
             JOIN nato_locations l ON l.id = c.location_id AND l.status = 1
             WHERE c.tenant_id = ? AND c.semester_id IN ($in) AND " . ClassService::semesterOpenSql('c') . "
               AND c.status='active' AND c.archived_at IS NULL AND c.teacher_id > 0
               AND (c.start_date IS NULL OR c.start_date <= ?)
               AND (c.end_date IS NULL OR c.end_date >= ?)
               AND FIND_IN_SET(?, REPLACE(LOWER(c.schedule_day),' ','')) GROUP BY c.semester_id",
            [$tenantId, $this->today, $this->today, $dow]
        )->getResultArray() as $r) {
            $out[(int) $r['semester_id']]['cls_today'] = (int) $r['n'];
        }

        // Revenue + outstanding (orders → enrollment → semester)
        foreach ($this->db->query(
            "SELECT e.semester_id,
                    COALESCE(SUM(" . \App\Models\InvoiceModel::paymentsOnOrderSql('o') . "),0) AS revenue,
                    COALESCE(SUM(CASE WHEN o.status IN('pending','partial','overdue') AND o.due_amount > 0 THEN o.due_amount ELSE 0 END),0) AS outstanding
             FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id
             WHERE o.tenant_id = ? AND e.semester_id IN ($in) GROUP BY e.semester_id",
            [$tenantId]
        )->getResultArray() as $r) {
            $out[(int) $r['semester_id']]['revenue']     = (float) $r['revenue'];
            $out[(int) $r['semester_id']]['outstanding'] = (float) $r['outstanding'];
        }

        // Attendance % — MetricRules rule (late = attended, excused not counted)
        foreach ($this->db->query(
            "SELECT c.semester_id,
                    ROUND(" . MetricRules::attendedSql('a.status') . " * 100 / NULLIF(" . MetricRules::countedSql('a.status') . ", 0)) AS pct
             FROM nato_attendance a JOIN nato_classes c ON c.id = a.class_id
             WHERE c.tenant_id = ? AND c.semester_id IN ($in) GROUP BY c.semester_id",
            [$tenantId]
        )->getResultArray() as $r) {
            $out[(int) $r['semester_id']]['attendance_pct'] = $r['pct'] === null ? null : (int) $r['pct'];
        }

        return $out;
    }

    private function emptyStats(): array
    {
        return [
            'cls_active' => 0, 'cls_completed' => 0, 'cls_cancelled' => 0, 'cls_archived' => 0,
            'cls_upcoming' => 0, 'cls_today' => 0, 'cls_total' => 0,
            'teachers' => 0, 'students' => 0,
            'revenue' => 0.0, 'outstanding' => 0.0, 'attendance_pct' => null,
        ];
    }

    private function academicYear(array $sem): string
    {
        $d = $sem['start_date'] ?? $sem['end_date'] ?? null;
        return $d ? date('Y', strtotime($d)) : '—';
    }

    // ── Priority Semester ────────────────────────────────────────────────

    /**
     * The Priority Semester for a tenant (optionally a specific location).
     * Falls back to the earliest-display-order semester that is currently Active,
     * then to any semester, so the ERP always has a default academic context.
     */
    /**
     * V3.1.000 — the ONE resolver for "which semester is this screen scoped to".
     *
     * Lifted verbatim out of Admin\Dashboard::resolveDashboardSemesterId() (V2.1.001)
     * so the Dashboard, Invoices and Payments screens share a single implementation
     * and a single session key — switching semester on one carries to the others.
     * Behaviour is unchanged from the Dashboard original: explicit request value
     * (validated + persisted) → session-remembered choice (re-validated, in case of
     * a tenant switch) → the school's Priority Semester. Returns null for
     * "All Semesters", which every consumer already treats as "no filter".
     *
     * @param mixed $requested raw request value: an id, 'all', '' or null.
     */
    public function resolveSelectedId(int $tenantId, $requested = null): ?int
    {
        $semModel = new \App\Models\SemesterModel();

        if ($requested !== null) {
            if ($requested === 'all' || $requested === '') {
                session()->set('dashboard_semester_id', 'all');
                return null;
            }
            $id = (int) $requested;
            if ($id > 0 && $semModel->where('id', $id)->where('tenant_id', $tenantId)->countAllResults() > 0) {
                session()->set('dashboard_semester_id', $id);
                return $id;
            }
            // Invalid/foreign id — ignore and fall through to session/default.
        }

        $stored = session()->get('dashboard_semester_id');
        if ($stored === 'all') {
            return null;
        }
        if (is_numeric($stored) && (int) $stored > 0
            && $semModel->where('id', (int) $stored)->where('tenant_id', $tenantId)->countAllResults() > 0) {
            return (int) $stored;
        }

        $priority = $this->prioritySemester($tenantId);
        $id = $priority['id'] ?? null;
        session()->set('dashboard_semester_id', $id ?: 'all');
        return $id ? (int) $id : null;
    }

    /**
     * V5.7.019 — semesters that are ACTIVE right now, by the same derived
     * lifecycle (deriveStatus) every semester badge uses: not archived and
     * today within start–end (undated → the stored 'active' flag). Feeds the
     * "All Active Semesters" choice on admin/invoices. Latest term first.
     */
    public function activeSemesters(int $tenantId): array
    {
        return array_values(array_filter($this->selectorOptions($tenantId),
            fn (array $s) => $this->deriveStatus($s) === self::ACTIVE));
    }

    /** Selector options for the shared semester dropdown — latest term first. */
    public function selectorOptions(int $tenantId): array
    {
        return (new \App\Models\SemesterModel())
            ->where('tenant_id', $tenantId)->where('status !=', 'archived')
            ->orderBy('start_date', 'DESC')->orderBy('id', 'DESC')
            ->findAll();
    }

    public function prioritySemester(int $tenantId, ?int $locationId = null): ?array
    {
        // V2.0.006: a stale is_priority flag on an ARCHIVED semester must never win —
        // archived semesters can never be the default context (matches context_semester_id).
        $b = $this->db->table('nato_semesters')->where('tenant_id', $tenantId)
            ->where('is_priority', 1)->where('status !=', 'archived');
        if ($locationId !== null) {
            $b->where('location_id', $locationId);
        }
        $row = $b->orderBy('priority', 'ASC')->get()->getRowArray();
        if ($row) {
            return $row;
        }

        // Fallback: first Active (derived) by display order.
        $all = $this->db->table('nato_semesters')->where('tenant_id', $tenantId)
            ->where('status !=', 'archived')->orderBy('priority', 'ASC')->get()->getResultArray();
        foreach ($all as $s) {
            if ($this->deriveStatus($s) === self::ACTIVE) {
                return $s;
            }
        }
        return $all[0] ?? null;
    }

    /** Set is_priority for $id and clear it for every other semester in the same location. */
    public function setPriority(int $id, int $tenantId): bool
    {
        $sem = $this->db->table('nato_semesters')->where('id', $id)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (! $sem) {
            return false;
        }
        $this->db->transStart();
        // Clear others in the same location (NULL location handled explicitly).
        $clear = $this->db->table('nato_semesters')->where('tenant_id', $tenantId);
        if ($sem['location_id'] === null) {
            $clear->where('location_id IS NULL', null, false);
        } else {
            $clear->where('location_id', $sem['location_id']);
        }
        $clear->set('is_priority', 0)->update();
        $this->db->table('nato_semesters')->where('id', $id)->set('is_priority', 1)->update();
        $this->db->transComplete();

        return $this->db->transStatus() !== false;
    }

    // ── Semester Clone Review workflow (V2.0.010 — UI status only) ─────────
    //
    // `setup_status` is a purely cosmetic administrator aid. NOTHING in the
    // lifecycle/scheduling/attendance/payment/report logic reads it — derived
    // status still comes from dates + the `status` column. A cloned class is
    // "reviewed" ONLY after the admin edits and saves it during the workflow
    // (nato_classes.setup_reviewed = 1); it is never auto-marked.

    /** Flag a freshly-cloned semester as awaiting class review (only if it has classes). */
    public function beginSetup(int $tenantId, int $semesterId): void
    {
        $hasClasses = $this->db->table('nato_classes')
            ->where('tenant_id', $tenantId)->where('semester_id', $semesterId)->countAllResults();
        if ($hasClasses > 0) {
            $this->db->table('nato_semesters')
                ->where('id', $semesterId)->where('tenant_id', $tenantId)
                ->update(['setup_status' => 'pending']);
        }
    }

    /**
     * Setup progress for a semester: ['status','reviewed','total','remaining','in_setup','complete'].
     * `in_setup` is true while there is still something to review; used to decide
     * whether to show the Setup Progress card and the Continue-Review button.
     */
    public function setupProgress(int $tenantId, int $semesterId): array
    {
        $sem = $this->db->table('nato_semesters')
            ->select('setup_status')->where('id', $semesterId)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        $status = $sem['setup_status'] ?? null;

        $row = $this->db->query(
            "SELECT COUNT(*) total, COALESCE(SUM(setup_reviewed = 1), 0) reviewed
             FROM nato_classes WHERE tenant_id = ? AND semester_id = ? AND archived_at IS NULL",
            [$tenantId, $semesterId]
        )->getRowArray();   // V5.9.613: archived classes are not in the review list, so not in the count
        $total    = (int) ($row['total'] ?? 0);
        $reviewed = (int) ($row['reviewed'] ?? 0);
        $complete = $status === 'complete' || ($total > 0 && $reviewed >= $total);

        return [
            'status'    => $status,
            'reviewed'  => $reviewed,
            'total'     => $total,
            'remaining' => max(0, $total - $reviewed),
            'in_setup'  => $status === 'pending' && !$complete,
            'complete'  => $status !== null && $complete,
        ];
    }

    /**
     * Mark ONE cloned class reviewed (admin saved it in the workflow), then flip the
     * semester to 'complete' once every class is reviewed. Returns fresh progress.
     * No-op on setup_status when the semester was never in setup.
     *
     * V2.0.014 (Option B): the moment setup flips to 'complete', billing is
     * generated for the WHOLE semester (completeSetupBilling) using each class's
     * final, as-reviewed class_fee/fee_due_day — this is the ONLY place clone-path
     * invoices get created.
     */
    public function markClassReviewed(int $tenantId, int $classId, int $semesterId): array
    {
        $this->db->table('nato_classes')
            ->where('id', $classId)->where('tenant_id', $tenantId)->where('semester_id', $semesterId)
            ->update(['setup_reviewed' => 1]);

        return $this->finalizeSetupIfComplete($tenantId, $semesterId);
    }

    /**
     * V5.9.614 — flip a PENDING semester to complete (and run its deferred billing)
     * once nothing is left to review. Called after a review save, and whenever the
     * last unreviewed class leaves the list another way (archived, or moved to a
     * different semester) — before this, that left the semester pending forever
     * with its invoices never created. No-op unless setup_status is pending.
     */
    public function finalizeSetupIfComplete(int $tenantId, int $semesterId): array
    {
        $progress = $this->setupProgress($tenantId, $semesterId);
        if ($progress['status'] === 'pending' && $progress['remaining'] === 0) {
            $this->db->table('nato_semesters')
                ->where('id', $semesterId)->where('tenant_id', $tenantId)
                ->update(['setup_status' => 'complete']);
            $progress = $this->setupProgress($tenantId, $semesterId);
            $progress['billing'] = $this->completeSetupBilling($tenantId, $semesterId);
        }
        return $progress;
    }

    /**
     * Generate class_fee invoices for every ACTIVE enrollment in a semester's
     * classes (V2.0.014 · Option B — the deferred clone-billing trigger).
     *
     * Reuses the EXISTING InvoiceModel::generateForEnrollment() — no new invoice
     * logic. Because it reads each enrollment's class row fresh, it always uses
     * whatever class_fee/fee_due_day is on the class AT THE TIME THIS RUNS — i.e.
     * the final, admin-reviewed fee, not the fee that existed at clone time.
     *
     * Idempotent: generateForEnrollment() skips any enrollment that already has a
     * live (non-cancelled) class_fee order, so calling this more than once (e.g.
     * once from markClassReviewed() on completion, again as a safety net from
     * notifyParents()) never creates duplicates and never touches an existing order.
     *
     * Manual enrollment is untouched — it still calls generateForEnrollment()
     * directly and immediately (EnrollmentModel::enrollMany), never through here.
     *
     * @return array{created:int, enrollments:int}
     */
    public function completeSetupBilling(int $tenantId, int $semesterId, ?int $classId = null): array
    {
        // V5.9.613 — $classId limits billing to ONE class (single-class copy), so
        // copying a class never bills unrelated, older enrollments of the target term.
        $q = $this->db->table('nato_enrollments e')
                ->select('e.id')
                ->join('nato_classes c', 'c.id = e.class_id')
                ->where('c.tenant_id', $tenantId)->where('c.semester_id', $semesterId)
                ->where('e.status', 'active');
        if ($classId !== null) {
            $q->where('c.id', $classId);
        }
        $enrollmentIds = array_column($q->get()->getResultArray(), 'id');

        $invoices = new \App\Models\InvoiceModel();
        $created = 0;
        foreach ($enrollmentIds as $eid) {
            if ($invoices->generateForEnrollment($tenantId, (int) $eid) !== null) {
                $created++;
            }
        }
        return ['created' => $created, 'enrollments' => count($enrollmentIds)];
    }

    /**
     * Restart the clone-review workflow (V2.0.010 · Option A). Resets ONLY the two
     * review-workflow flags and NOTHING else:
     *   • nato_classes.setup_reviewed → 0 for every class in the semester
     *   • nato_semesters.setup_status → 'pending'
     * It NEVER calls clone logic and NEVER regenerates enrollments, invoices,
     * attendance, products or events — the operational/financial tables are not
     * touched. The state it produces is identical to a fresh clone, so every
     * existing read path (progress card, badge, review filter) resumes with no
     * extra code. Caller enforces the Option-A gate (must currently be 'complete').
     * Returns fresh progress.
     */
    public function restartSetup(int $tenantId, int $semesterId): array
    {
        $this->db->transStart();
        $this->db->table('nato_classes')
            ->where('tenant_id', $tenantId)->where('semester_id', $semesterId)
            ->update(['setup_reviewed' => 0]);
        $this->db->table('nato_semesters')
            ->where('id', $semesterId)->where('tenant_id', $tenantId)
            ->update(['setup_status' => 'pending']);
        $this->db->transComplete();

        return $this->setupProgress($tenantId, $semesterId);
    }

    // ── Academic health (single semester, for the switcher/context header) ──

    public function academicHealth(array $sem): array
    {
        $enriched = $this->getOne((int) $sem['tenant_id'], (int) $sem['id']) ?? $sem;
        return [
            'progress'       => $enriched['progress'] ?? $this->progress($sem),
            'days_remaining' => $enriched['days_remaining'] ?? $this->daysRemaining($sem),
            'cls_total'      => $enriched['cls_total'] ?? 0,
            'cls_completed'  => $enriched['cls_completed'] ?? 0,
            'cls_remaining'  => max(0, (int) ($enriched['cls_total'] ?? 0) - (int) ($enriched['cls_completed'] ?? 0)),
            'attendance_pct' => $enriched['attendance_pct'] ?? null,
            'revenue'        => $enriched['revenue'] ?? 0.0,
            'outstanding'    => $enriched['outstanding'] ?? 0.0,
            'students'       => $enriched['students'] ?? 0,
        ];
    }

    /** One enriched semester by id. */
    public function getOne(int $tenantId, int $id): ?array
    {
        foreach ($this->getForTenant($tenantId, ['status' => 'all']) as $s) {
            if ((int) $s['id'] === $id) {
                return $s;
            }
        }
        return null;
    }

    // ── Completed archive ────────────────────────────────────────────────

    /** Completed (derived) semesters with their stats, newest first. */
    public function completedArchive(int $tenantId): array
    {
        $list = $this->getForTenant($tenantId, ['status' => self::COMPLETED]);
        usort($list, static fn ($a, $b) => strcmp((string) $b['end_date'], (string) $a['end_date']));
        return $list;
    }

    // ── Switcher / context ───────────────────────────────────────────────

    /**
     * Options for the global Semester Switcher: All, each current semester, and
     * a Completed group. Priority semester is marked so the UI can default to it.
     *
     * @return array<int,array{value:string,label:string,priority:bool,lifecycle:string}>
     */
    public function switcherOptions(int $tenantId): array
    {
        $list = $this->getForTenant($tenantId, ['status' => 'all']);
        $opts = [['value' => 'all', 'label' => 'All Semesters', 'priority' => false, 'lifecycle' => 'all']];
        foreach ($list as $s) {
            if ($s['lifecycle'] === self::ARCHIVED) {
                continue;
            }
            $opts[] = [
                'value'     => (string) $s['id'],
                'label'     => $s['name'] . ($s['is_priority'] ? '  ★' : ''),
                'priority'  => (bool) $s['is_priority'],
                'lifecycle' => $s['lifecycle'],
            ];
        }
        $opts[] = ['value' => 'completed', 'label' => 'Completed Semesters', 'priority' => false, 'lifecycle' => 'completed'];
        return $opts;
    }
}
