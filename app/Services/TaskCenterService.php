<?php

namespace App\Services;

use App\Libraries\PlanLimitService;
use App\Models\ProductAssignmentModel;

/**
 * TaskCenterService — E013.3 Task Center & Productivity Dashboard.
 *
 * STRICTLY READ-ONLY. Tasks are DERIVED from data other modules already own —
 * nothing is stored, scheduled or duplicated, so a task disappears the moment
 * the underlying work is done in its home module. Every "quick action" is a
 * plain link into the module that owns the work (Attendance, Invoices,
 * Payment Approvals, Events, Products, Student 360, Messages, Import Wizard,
 * Bulk History) — this service never writes, so nothing here needs auditing;
 * the destination module's own audit trail fires when the work happens.
 *
 * Sources and the rules they mirror (never invent policy — reuse the module's):
 *   attendance    — BusinessRules::classesOnDate(today) (the Attendance page's
 *                   list) minus classes already marked for today
 *   payment       — nato_orders with money still owed (pending/partial/overdue)
 *   verification  — nato_payments status='pending_verification' (the Finance
 *                   Verification Center's own definition)
 *   event         — nato_events planning/open in the next 14 days
 *   product_return— ProductAssignmentModel::overdue() verbatim
 *   goal          — active goals due within 7 days or overdue
 *   achievement   — goals achieved in the last 14 days (worth acknowledging)
 *   message       — BIModel's unread pattern (receiver_id + is_read=0)
 *   import        — validated-but-uncommitted batches; failed/partial runs
 *   bulk          — failed/partial bulk runs in the last 7 days
 *
 * Per-source feature-flag gating uses the same PlanLimitService the FeatureGate
 * filter uses, so a module that is off for the tenant contributes no tasks.
 *
 * Performance (§): one bounded query per source (LIMIT per source), each
 * tenant-scoped and shaped like the owning module's own query so it rides the
 * same indexes. Filters are applied to the bounded set in PHP — no per-row SQL.
 */
class TaskCenterService
{
    /** Cap per source, so the page stays bounded no matter the data. */
    private const PER_SOURCE = 25;

    /** type => [label, icon, feature flag (null = ungated)] */
    public const TYPES = [
        'attendance'     => ['Pending Attendance',    'ri-calendar-check-line',  null],
        'payment'        => ['Pending Payment',       'ri-bill-line',            null],
        'verification'   => ['Payment Verification',  'ri-secure-payment-line',  null],
        'event'          => ['Upcoming Event',        'ri-mic-2-line',           'events'],
        'product_return' => ['School Resource Return',        'ri-arrow-go-back-line',   'products'],
        'goal'           => ['Goal Review',           'ri-flag-line',            'performance'],
        'achievement'    => ['Achievement Review',    'ri-trophy-line',          'performance'],
        'message'        => ['Unread Messages',       'ri-message-3-line',       'communication'],
        'import'         => ['Import Follow-up',      'ri-upload-2-line',        null],
        'bulk'           => ['Bulk Operation Review', 'ri-stack-line',           null],
        'profile_incomplete' => ['Student Profile Incomplete', 'ri-user-search-line', null],
    ];

    private \CodeIgniter\Database\BaseConnection $db;
    private int    $tenantId;
    private int    $userId;
    private PlanLimitService $plans;

    public function __construct(int $tenantId, int $userId)
    {
        $this->db       = \Config\Database::connect();
        $this->tenantId = $tenantId;
        $this->userId   = $userId;
        $this->plans    = new PlanLimitService();
    }

    private function enabled(string $type): bool
    {
        $flag = self::TYPES[$type][2] ?? null;
        return $flag === null || $this->plans->featureEnabled($this->tenantId, $flag);
    }

    /**
     * The full derived task list, filtered and sorted.
     *
     * @param array{priority?:string,type?:string,teacher_id?:int,class_id?:int,
     *              semester_id?:int,student_id?:int} $filters
     * @return array<int, array<string,mixed>>
     */
    public function tasks(array $filters = []): array
    {
        $tasks = array_merge(
            $this->attendanceTasks(),
            $this->paymentTasks(),
            $this->verificationTasks(),
            $this->eventTasks(),
            $this->productReturnTasks(),
            $this->goalTasks(),
            $this->achievementTasks(),
            $this->messageTasks(),
            $this->importTasks(),
            $this->bulkTasks(),
            $this->profileIncompleteTasks(),
        );

        $tasks = $this->applyFilters($tasks, $filters);

        // overdue → today → upcoming, then high → medium → low, then due date.
        $bucketRank   = ['overdue' => 0, 'today' => 1, 'upcoming' => 2];
        $priorityRank = ['high' => 0, 'medium' => 1, 'low' => 2];
        usort($tasks, static function ($a, $b) use ($bucketRank, $priorityRank) {
            return [$bucketRank[$a['bucket']] ?? 9, $priorityRank[$a['priority']] ?? 9, $a['due'] ?? '9999']
               <=> [$bucketRank[$b['bucket']] ?? 9, $priorityRank[$b['priority']] ?? 9, $b['due'] ?? '9999'];
        });
        return $tasks;
    }

    /**
     * Filter an ALREADY-DERIVED task list.
     *
     * Public so a caller that already holds the derived set (the dashboard) can
     * filter the feed without paying for a second derivation — the ten source
     * queries run once per request, and filtering is pure PHP.
     */
    public function filter(array $tasks, array $filters): array
    {
        return $this->applyFilters($tasks, $filters);
    }

    private function applyFilters(array $tasks, array $f): array
    {
        return array_values(array_filter($tasks, static function ($t) use ($f) {
            if (!empty($f['priority']) && $t['priority'] !== $f['priority']) return false;
            if (!empty($f['type'])     && $t['type']     !== $f['type'])     return false;
            foreach (['teacher_id', 'class_id', 'semester_id', 'student_id'] as $k) {
                if (!empty($f[$k]) && (int) ($t[$k] ?? 0) !== (int) $f[$k]) return false;
            }
            return true;
        }));
    }

    /** One task row. Metadata ids are what the filters bite on. */
    private function task(string $type, string $priority, string $bucket, string $title,
                          string $desc, string $link, string $linkLabel, ?string $due = null,
                          array $meta = []): array
    {
        return [
            'type'       => $type,
            'label'      => self::TYPES[$type][0],
            'icon'       => self::TYPES[$type][1],
            'priority'   => $priority,
            'bucket'     => $bucket,
            'title'      => $title,
            'desc'       => $desc,
            'link'       => $link,
            'link_label' => $linkLabel,
            'due'        => $due,
            'student_id' => $meta['student_id'] ?? null,
            'class_id'   => $meta['class_id'] ?? null,
            'teacher_id' => $meta['teacher_id'] ?? null,
            'semester_id'=> $meta['semester_id'] ?? null,
        ];
    }

    // ── Sources ─────────────────────────────────────────────────────────────

    /**
     * Classes held today with no attendance marked yet.
     *
     * "Held today" = BusinessRules::classesOnDate() — the canonical rule the
     * Attendance page (admin/school-attendance) lists: active, not archived,
     * within class dates, active semester + location, teacher assigned, scheduled
     * on today's weekday. "Marked" = at least one nato_attendance row for the
     * class today (the page's getDateStats()['marked'] > 0). Uncapped.
     *
     * @param int|null $semesterId optional: keep only classes of that semester
     *   (filtered from the same list, so it always equals the filtered task rows).
     */
    public function attendancePendingClasses(?int $semesterId = null): array
    {
        $today   = date('Y-m-d');
        $classes = (new BusinessRules())->heldOnDate($this->tenantId, $today);   // V5.9.100 — cancelled sessions excluded
        if ($semesterId) {
            $classes = array_values(array_filter($classes, static fn ($c) => (int) $c['semester_id'] === $semesterId));
        }
        if (! $classes) {
            return [];
        }
        $ids    = array_map(static fn ($c) => (int) $c['id'], $classes);
        $marked = array_flip(array_map('intval', array_column($this->db->table('nato_attendance')
            ->select('class_id')->distinct()
            ->whereIn('class_id', $ids)->where('attended_date', $today)
            ->get()->getResultArray(), 'class_id')));
        return array_values(array_filter($classes, static fn ($c) => ! isset($marked[(int) $c['id']])));
    }

    /**
     * The REAL number of classes held today with no attendance yet (not capped
     * by PER_SOURCE) — what the dashboard "attendance not marked" figure shows.
     */
    public function attendancePendingCount(?int $semesterId = null): int
    {
        return count($this->attendancePendingClasses($semesterId));
    }

    /** Classes held today with no attendance marked yet (task rows, capped per source). */
    private function attendanceTasks(): array
    {
        $today = date('Y-m-d');
        $rows  = array_slice($this->attendancePendingClasses(), 0, self::PER_SOURCE);

        $out = [];
        foreach ($rows as $r) {
            $out[] = $this->task('attendance', 'high', 'today',
                'Take attendance — ' . $r['name'],
                ($r['start_time'] ? date('g:ia', strtotime($r['start_time'])) . ' · ' : '')
                    . (int) $r['enrolled'] . ' student(s)'
                    . ($r['teacher_name'] ? ' · ' . $r['teacher_name'] : ''),
                base_url('admin/school-attendance?date=' . $today . '&open=' . $r['id']),
                'Take attendance', $today,
                ['class_id' => (int) $r['id'], 'teacher_id' => (int) $r['teacher_id'] ?: null,
                 'semester_id' => (int) $r['semester_id'] ?: null]);
        }
        return $out;
    }

    /** Orders that still owe money — the oldest and the overdue first. */
    private function paymentTasks(): array
    {
        $rows = $this->db->query(
            "SELECT o.id, o.bill_id, o.due_amount, o.status, o.created_at, o.student_id,
                    CONCAT(s.first_name,' ',s.last_name) AS student_name
             FROM nato_orders o
             JOIN nato_students s ON s.id = o.student_id
             WHERE o.tenant_id = ? AND o.due_amount > 0
               AND o.status IN ('pending','partial','overdue')
               AND s.archived_at IS NULL
             ORDER BY (o.status = 'overdue') DESC, o.created_at ASC
             LIMIT " . self::PER_SOURCE,
            [$this->tenantId]
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $overdue = $r['status'] === 'overdue';
            $out[] = $this->task('payment', $overdue ? 'high' : 'medium', $overdue ? 'overdue' : 'upcoming',
                '$' . number_format((float) $r['due_amount'], 2) . ' due — ' . $r['student_name'],
                'Invoice ' . ($r['bill_id'] ?: '#' . $r['id']) . ' · ' . ucfirst($r['status'])
                    . ' since ' . date('M j', strtotime($r['created_at'])),
                base_url('admin/invoices/view/' . $r['id']), 'Open invoice',
                null, ['student_id' => (int) $r['student_id']]);
        }
        return $out;
    }

    /**
     * V2.4.000 — students missing a mandatory profile field (DOB and/or Grade).
     *
     * Derived exactly like every other source: nothing is stored, so the task
     * disappears by itself the moment an admin saves the missing value. The
     * "missing" test is student_incomplete_sql(), the SQL twin of
     * student_profile_incomplete() in format_helper, and the same predicate
     * AdminStudentModel::applyStudentFilters() uses for ?incomplete=1, so the
     * card count, the filtered roster and the per-student rows always agree.
     *
     * Archived students are excluded (they are off the roster). Pending
     * self-registrations ARE included, so this feed and the ?incomplete=1 roster
     * describe exactly the same set of students — registrations created from
     * V2.4.000 onward always carry both fields, so only the pre-existing backlog
     * can appear here.
     */
    private function profileIncompleteTasks(): array
    {
        $rows = $this->db->query(
            "SELECT s.id, s.first_name, s.last_name, s.student_code,
                    s.dob, s.grade_level
             FROM nato_students s
             WHERE s.tenant_id = ?
               AND s.archived_at IS NULL
               AND " . student_incomplete_sql('s') . "
             ORDER BY s.first_name ASC, s.last_name ASC
             LIMIT " . self::PER_SOURCE,
            [$this->tenantId]
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $missing = student_profile_incomplete($r);
            if (!$missing) { continue; }   // defensive; the WHERE already guarantees one
            $name = trim($r['first_name'] . ' ' . $r['last_name']);
            $out[] = $this->task('profile_incomplete', 'medium', 'today',
                $name . ' — profile incomplete',
                'Missing ' . implode(' and ', $missing)
                    . ($r['student_code'] ? ' · ' . $r['student_code'] : ''),
                base_url('admin/students/edit/' . $r['id']), 'Update profile',
                null, ['student_id' => (int) $r['id']]);
        }
        return $out;
    }

    /**
     * The REAL number of students with an incomplete profile — not the capped
     * task-row count. profileIncompleteTasks() is bounded by PER_SOURCE so the
     * page stays fast, which means count($tasks) saturates at 25; the dashboard
     * attention card needs the true backlog, so it reads this instead. One
     * indexed COUNT(*), same tenant scope and same predicate as the task query.
     */
    public function profileIncompleteCount(): int
    {
        return (int) ($this->db->query(
            "SELECT COUNT(*) AS c FROM nato_students s
             WHERE s.tenant_id = ? AND s.archived_at IS NULL
               AND " . student_incomplete_sql('s'),
            [$this->tenantId]
        )->getRow()->c ?? 0);
    }

    /** Manual payments waiting in the Finance Verification Center. */
    private function verificationTasks(): array
    {
        $rows = $this->db->query(
            "SELECT p.id, p.amount, p.paid_at, p.student_id,
                    CONCAT(s.first_name,' ',s.last_name) AS student_name
             FROM nato_payments p
             JOIN nato_students s ON s.id = p.student_id
             WHERE p.tenant_id = ? AND p.status = 'pending_verification'
             ORDER BY p.paid_at ASC
             LIMIT " . self::PER_SOURCE,
            [$this->tenantId]
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $out[] = $this->task('verification', 'high', 'today',
                'Verify $' . number_format((float) $r['amount'], 2) . ' — ' . $r['student_name'],
                'Manual payment submitted ' . date('M j', strtotime($r['paid_at'])) . ', awaiting approval',
                base_url('admin/payment-approvals'), 'Review payment',
                date('Y-m-d'), ['student_id' => (int) $r['student_id']]);
        }
        return $out;
    }

    /** Events in the next 14 days. */
    private function eventTasks(): array
    {
        if (!$this->enabled('event')) return [];

        $rows = $this->db->query(
            "SELECT id, name, event_date, type, status,
                    (SELECT COUNT(*) FROM nato_event_performers ep WHERE ep.event_id = nato_events.id) AS performers,
                    (SELECT COUNT(*) FROM nato_event_checklist k WHERE k.event_id = nato_events.id AND k.is_done = 0) AS open_tasks
             FROM nato_events
             WHERE tenant_id = ? AND archived_at IS NULL
               AND status IN ('planning','open')
               AND event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)
             ORDER BY event_date ASC
             LIMIT " . self::PER_SOURCE,
            [$this->tenantId]
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $days    = (int) floor((strtotime($r['event_date']) - strtotime(date('Y-m-d'))) / 86400);
            $isToday = $days === 0;
            $out[] = $this->task('event', $days <= 7 ? ($isToday ? 'high' : 'medium') : 'low',
                $isToday ? 'today' : 'upcoming',
                ($isToday ? 'Today: ' : 'In ' . $days . ' day' . ($days === 1 ? '' : 's') . ': ') . $r['name'],
                ucfirst((string) $r['type']) . ' · ' . (int) $r['performers'] . ' performer(s)'
                    . ((int) $r['open_tasks'] > 0 ? ' · ' . (int) $r['open_tasks'] . ' checklist item(s) open' : ''),
                base_url('admin/school-events/view/' . $r['id']), 'Open event',
                $r['event_date']);
        }
        return $out;
    }

    /** Rentals past their expected return — ProductAssignmentModel's own rule. */
    private function productReturnTasks(): array
    {
        if (!$this->enabled('product_return')) return [];

        $out = [];
        foreach ((new ProductAssignmentModel())->overdue($this->tenantId, self::PER_SOURCE) as $r) {
            $out[] = $this->task('product_return', 'high', 'overdue',
                'Collect ' . $r['product_name'] . ' — ' . $r['student_name'],
                (int) $r['days_late'] . ' day(s) late · due ' . date('M j', strtotime($r['expected_return_date'])),
                base_url('admin/products'), 'Manage rentals',
                $r['expected_return_date'], ['student_id' => (int) ($r['sid'] ?? 0) ?: null]);
        }
        return $out;
    }

    /** Active goals due within 7 days, or already past their target. */
    private function goalTasks(): array
    {
        if (!$this->enabled('goal')) return [];

        $rows = $this->db->query(
            "SELECT g.id, g.title, g.target_date, g.student_id, g.class_id,
                    CONCAT(s.first_name,' ',s.last_name) AS student_name,
                    c.teacher_id, c.semester_id
             FROM nato_student_goals g
             JOIN nato_students s ON s.id = g.student_id AND s.archived_at IS NULL
             LEFT JOIN nato_classes c ON c.id = g.class_id
             WHERE g.tenant_id = ? AND g.status = 'active'
               AND g.target_date IS NOT NULL
               AND g.target_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
             ORDER BY g.target_date ASC
             LIMIT " . self::PER_SOURCE,
            [$this->tenantId]
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $past = $r['target_date'] < date('Y-m-d');
            $out[] = $this->task('goal', $past ? 'high' : 'medium', $past ? 'overdue' : 'upcoming',
                'Review goal — ' . $r['student_name'],
                '"' . $r['title'] . '" · target ' . date('M j', strtotime($r['target_date'])),
                base_url('admin/students/view/' . $r['student_id']), 'Open Student 360',
                $r['target_date'],
                ['student_id' => (int) $r['student_id'], 'class_id' => (int) $r['class_id'] ?: null,
                 'teacher_id' => (int) ($r['teacher_id'] ?? 0) ?: null,
                 'semester_id' => (int) ($r['semester_id'] ?? 0) ?: null]);
        }
        return $out;
    }

    /** Goals achieved in the last 14 days — worth acknowledging. */
    private function achievementTasks(): array
    {
        if (!$this->enabled('achievement')) return [];

        $rows = $this->db->query(
            "SELECT g.id, g.title, g.achieved_at, g.student_id, g.class_id,
                    CONCAT(s.first_name,' ',s.last_name) AS student_name,
                    c.teacher_id, c.semester_id
             FROM nato_student_goals g
             JOIN nato_students s ON s.id = g.student_id AND s.archived_at IS NULL
             LEFT JOIN nato_classes c ON c.id = g.class_id
             WHERE g.tenant_id = ? AND g.status = 'achieved'
               AND g.achieved_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
             ORDER BY g.achieved_at DESC
             LIMIT " . self::PER_SOURCE,
            [$this->tenantId]
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $out[] = $this->task('achievement', 'low', 'upcoming',
                'Celebrate — ' . $r['student_name'] . ' achieved a goal',
                '"' . $r['title'] . '" · ' . date('M j', strtotime($r['achieved_at']))
                    . ' — consider awarding an achievement',
                base_url('admin/students/view/' . $r['student_id']), 'Open Student 360',
                null,
                ['student_id' => (int) $r['student_id'], 'class_id' => (int) $r['class_id'] ?: null,
                 'teacher_id' => (int) ($r['teacher_id'] ?? 0) ?: null,
                 'semester_id' => (int) ($r['semester_id'] ?? 0) ?: null]);
        }
        return $out;
    }

    /** One rollup task when the signed-in admin has unread messages. */
    private function messageTasks(): array
    {
        if (!$this->enabled('message')) return [];

        // Same pattern BIModel::executiveSummary uses.
        $n = (int) $this->db->table('nato_messages')
            ->where('tenant_id', $this->tenantId)
            ->where('receiver_id', $this->userId)->where('receiver_type', 'user')
            ->where('is_read', 0)->where('is_deleted_all', 0)
            ->countAllResults();
        if ($n === 0) return [];

        return [$this->task('message', 'medium', 'today',
            $n . ' unread message' . ($n === 1 ? '' : 's'),
            'Waiting in your Communication Center inbox',
            base_url('admin/messages'), 'Open messages', date('Y-m-d'))];
    }

    /** Validated-but-uncommitted imports, and recent problem runs. */
    private function importTasks(): array
    {
        $rows = $this->db->query(
            "SELECT id, file_name, entity_type, status, valid_rows, failed_rows, created_at
             FROM nato_import_batches
             WHERE tenant_id = ?
               AND (status = 'validated'
                    OR (status IN ('partial','failed') AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)))
             ORDER BY created_at DESC
             LIMIT " . self::PER_SOURCE,
            [$this->tenantId]
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            if ($r['status'] === 'validated') {
                $out[] = $this->task('import', 'medium', 'today',
                    'Finish import — ' . $r['file_name'],
                    (int) $r['valid_rows'] . ' validated row(s) waiting to be imported',
                    base_url('admin/import/preview/' . $r['id']), 'Resume import', date('Y-m-d'));
            } else {
                $out[] = $this->task('import', 'medium', 'today',
                    'Review import issues — ' . $r['file_name'],
                    (int) $r['failed_rows'] . ' row(s) failed · ' . date('M j', strtotime($r['created_at'])),
                    base_url('admin/import/summary/' . $r['id']), 'View report', date('Y-m-d'));
            }
        }
        return $out;
    }

    /** Bulk runs that did not fully complete, last 7 days. */
    private function bulkTasks(): array
    {
        $rows = $this->db->query(
            "SELECT id, operation, entity_type, fail_count, created_at
             FROM nato_bulk_operations
             WHERE tenant_id = ? AND status IN ('partial','failed')
               AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
             ORDER BY created_at DESC
             LIMIT " . self::PER_SOURCE,
            [$this->tenantId]
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $label = BulkOperationService::OPERATIONS[$r['operation']][0] ?? $r['operation'];
            $out[] = $this->task('bulk', 'medium', 'today',
                'Review — ' . $label,
                (int) $r['fail_count'] . ' record(s) failed · ' . date('M j, g:ia', strtotime($r['created_at'])),
                base_url('admin/bulk/history'), 'Open history', date('Y-m-d'));
        }
        return $out;
    }

    // ── Productivity Dashboard (§) ───────────────────────────────────────────

    /**
     * Everything the dashboard shows in one call: bucketed tasks + the recent
     * activity feeds, each a single bounded query against an existing table.
     */
    public function dashboard(): array
    {
        $tasks = $this->tasks();

        $byBucket = ['overdue' => [], 'today' => [], 'upcoming' => []];
        $byType   = [];
        $high     = [];
        foreach ($tasks as $t) {
            $byBucket[$t['bucket']][] = $t;
            $byType[$t['type']] = ($byType[$t['type']] ?? 0) + 1;
            if ($t['priority'] === 'high') $high[] = $t;
        }

        return [
            'tasks'      => $tasks,
            'buckets'    => $byBucket,
            'by_type'    => $byType,
            'high'       => $high,
            'counts'     => [
                'total'   => count($tasks),
                'overdue' => count($byBucket['overdue']),
                'today'   => count($byBucket['today']),
                'upcoming'=> count($byBucket['upcoming']),
                'high'    => count($high),
            ],
            'recent_imports' => $this->db->table('nato_import_batches')
                ->select('id, file_name, entity_type, status, total_rows, imported_rows, created_at')
                ->where('tenant_id', $this->tenantId)
                ->orderBy('created_at', 'DESC')->limit(6)->get()->getResultArray(),
            'recent_bulk' => $this->db->table('nato_bulk_operations')
                ->select('id, operation, status, target_count, success_count, fail_count, actor_name, created_at')
                ->where('tenant_id', $this->tenantId)
                ->orderBy('created_at', 'DESC')->limit(6)->get()->getResultArray(),
            'recent_archive' => $this->db->table('nato_archive_history')
                ->select('entity_type, entity_label, action, actor_name, created_at')
                ->where('tenant_id', $this->tenantId)
                ->orderBy('created_at', 'DESC')->limit(6)->get()->getResultArray(),
            'recent_notifications' => $this->db->table('nato_notifications')
                ->select('id, type, title, is_read, created_at')
                ->where('tenant_id', $this->tenantId)
                ->where('user_id', $this->userId)
                ->orderBy('created_at', 'DESC')->limit(6)->get()->getResultArray(),
            // E013.5 §3 — reuses ScheduledOperationService::history() rather than
            // a fifth raw query here, so there is one definition of a job run's shape.
            'recent_scheduled' => (new \App\Services\ScheduledOperationService($this->tenantId))->history(6),
        ];
    }
}
