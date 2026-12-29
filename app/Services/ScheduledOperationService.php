<?php

namespace App\Services;

use App\Libraries\EmailTemplate;
use App\Libraries\Notifier;
use App\Libraries\PlanLimitService;
use App\Models\AuditModel;

/**
 * ScheduledOperationService — E013.5 §1.
 *
 * There is exactly ONE scheduler in NATOPERA: `spark ops:run` asks this class
 * what is due and tells it to run. This class owns the schedule arithmetic and
 * the run record; it owns none of the work itself. Every handler below is a
 * dozen lines that hands off to the service that already does that job:
 *
 *   fee_reminders        → BulkOperationService::run('payment_reminder') — the
 *                          same operation the Student List's bulk menu runs, so
 *                          a scheduled reminder and a hand-fired one are the
 *                          same code, the same $-formatting, the same audit.
 *   event_reminders      → BatchCommunicationService::send('event') → which in
 *                          turn delegates to CommunicationService::sendBroadcast.
 *   attendance / goal /
 *   achievement /
 *   product_return       → TaskCenterService's derived feed (E013.3). Those ten
 *                          sources already define "unmarked attendance", "goal
 *                          due review", "rental overdue". Re-querying them here
 *                          would be a second, drifting definition.
 *   parent_monthly /
 *   teacher_weekly       → Notifier + EmailTemplate, the same pair every other
 *                          digest in the app uses.
 *
 * The TaskCenter feed is derived AT MOST ONCE per tenant per tick and shared by
 * the four jobs that read it (§4: no duplicate SQL), using the public tasks() +
 * filter() pair E013.3 exposed for exactly this reason.
 *
 * Times: run_at is the tenant's own wall clock (nato_tenants.timezone). It is
 * converted to app time for storage, because everything else in this codebase
 * timestamps with PHP date() under Config\App::$appTimezone — MySQL NOW() is on
 * a different clock here and is deliberately never used for these.
 */
class ScheduledOperationService
{
    /**
     * job_key => [label, description, default frequency, feature flag or null,
     *             who it reaches].
     *
     * A job appears in the UI only when its feature flag is on for the tenant,
     * and refuses to run if the flag is turned off later (§5).
     */
    public const JOBS = [
        'fee_reminders' => [
            'Fee Reminders', 'Reminds students with an outstanding balance, and copies their parent.',
            'weekly', null, 'Students + parents',
        ],
        'attendance_summary' => [
            'Attendance Summary', 'Tells admins which classes still have unmarked attendance.',
            'daily', null, 'Admins',
        ],
        'parent_monthly_summary' => [
            'Parent Monthly Summary', 'A monthly digest per child: attendance, balance and what is coming up.',
            'monthly', 'parent_portal', 'Parents',
        ],
        'teacher_weekly_summary' => [
            'Teacher Weekly Summary', 'A weekly digest per teacher: their classes, roster and anything unmarked.',
            'weekly', null, 'Teachers',
        ],
        'goal_review_reminders' => [
            'Goal Review Reminders', 'Flags goals at or past their target date to the admins.',
            'weekly', 'performance', 'Admins',
        ],
        'achievement_review_reminders' => [
            'Achievement Review Reminders', 'Flags achievements awaiting review to the admins.',
            'weekly', 'performance', 'Admins',
        ],
        'product_return_reminders' => [
            'Product Return Reminders', 'Reminds students holding an overdue rental to return it.',
            'weekly', 'products', 'Students + parents',
        ],
        'event_reminders' => [
            'Event Reminders', 'Reminds confirmed performers about an upcoming event.',
            'daily', 'events', 'Event performers',
        ],
        'rental_agreement_expiry' => [
            'Rental Agreement Expiry', 'Alerts admins when a studio-rental agreement is within 30 days of expiring.',
            'weekly', null, 'Admins',
        ],
        // V7.1.000 — automatic hourly invoices from each agreement's weekly schedule
        'rental_agreement_billing' => [
            'Rental Agreement Billing', 'Generates weekly/monthly studio-rental invoices from each active agreement\'s weekly schedule (actual scheduled days in the period × hourly rate). One invoice per period; never duplicates.',
            'daily', null, 'Affiliates',
        ],
    ];

    /** Roles allowed to manage schedules and fire a job by hand. */
    public const MANAGE_ROLES = ['school_admin', 'affiliate_admin'];

    private \CodeIgniter\Database\BaseConnection $db;
    private int    $tenantId;
    private string $role;
    private PlanLimitService $plans;
    private Notifier $notifier;

    /** Memoised TaskCenter derivation — one per tenant per tick (§4). */
    private ?array $taskCache = null;

    public function __construct(int $tenantId, string $role = 'school_admin')
    {
        $this->db       = \Config\Database::connect();
        $this->tenantId = $tenantId;
        $this->role     = $role;
        $this->plans    = new PlanLimitService();
        $this->notifier = new Notifier();
    }

    // ── Availability ──────────────────────────────────────────────────────

    public function can(string $key): bool
    {
        if (!isset(self::JOBS[$key])) {
            return false;
        }
        $flag = self::JOBS[$key][3];
        return $flag === null || $this->plans->featureEnabled($this->tenantId, $flag);
    }

    /** Jobs this tenant may actually use — drives the UI and the runner. */
    public function available(): array
    {
        $out = [];
        foreach (self::JOBS as $k => [$label, $desc, $freq, $flag, $audience]) {
            if ($this->can($k)) {
                $out[$k] = ['label' => $label, 'description' => $desc,
                            'frequency' => $freq, 'audience' => $audience];
            }
        }
        return $out;
    }

    public function canManage(): bool
    {
        return in_array($this->role, self::MANAGE_ROLES, true);
    }

    // ── Schedules ─────────────────────────────────────────────────────────

    /** Every configured schedule for this tenant, keyed by job. */
    public function schedules(): array
    {
        $rows = $this->db->table('nato_scheduled_jobs')
            ->where('tenant_id', $this->tenantId)->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $r['options'] = json_decode((string) $r['options'], true) ?: [];
            $out[$r['job_key']] = $r;
        }
        return $out;
    }

    public function find(int $id): ?array
    {
        $r = $this->db->table('nato_scheduled_jobs')
            ->where('id', $id)->where('tenant_id', $this->tenantId)
            ->get()->getRowArray();
        if (!$r) {
            return null;
        }
        $r['options'] = json_decode((string) $r['options'], true) ?: [];
        return $r;
    }

    /**
     * Create or update the schedule for one job (upsert on tenant+job).
     *
     * @return array{ok:bool, id:?int, error:?string}
     */
    public function save(string $key, array $in): array
    {
        if (!$this->canManage()) {
            return ['ok' => false, 'id' => null, 'error' => 'You do not have access to scheduled operations.'];
        }
        if (!isset(self::JOBS[$key])) {
            return ['ok' => false, 'id' => null, 'error' => 'Unknown job.'];
        }
        if (!$this->can($key)) {
            return ['ok' => false, 'id' => null, 'error' => 'That job needs a module your plan does not include.'];
        }

        $freq = in_array($in['frequency'] ?? '', ['daily', 'weekly', 'monthly'], true)
            ? $in['frequency'] : self::JOBS[$key][2];

        $runAt = $this->normaliseTime((string) ($in['run_at'] ?? '08:00'));
        // Only the field its frequency uses is stored; the others would be dead
        // data that silently disagrees with the schedule shown in the UI.
        $dow = $freq === 'weekly'  ? max(0, min(6, (int) ($in['run_dow'] ?? 1))) : null;
        // Capped at 28: "the 31st" would skip February entirely.
        $dom = $freq === 'monthly' ? max(1, min(28, (int) ($in['run_dom'] ?? 1))) : null;

        $enabled = !empty($in['enabled']) ? 1 : 0;
        $row = [
            'tenant_id'   => $this->tenantId,
            'job_key'     => $key,
            'enabled'     => $enabled,
            'frequency'   => $freq,
            'run_at'      => $runAt,
            'run_dow'     => $dow,
            'run_dom'     => $dom,
            'options'     => json_encode($this->sanitiseOptions($key, (array) ($in['options'] ?? []))),
            'updated_at'  => date('Y-m-d H:i:s'),
        ];
        // A disabled job has no next run; leaving a stale one would make the
        // schedules screen advertise a run that will never happen.
        $row['next_run_at'] = $enabled
            ? $this->computeNextRun($freq, $runAt, $dow, $dom)
            : null;

        $existing = $this->db->table('nato_scheduled_jobs')
            ->where('tenant_id', $this->tenantId)->where('job_key', $key)
            ->get()->getRowArray();

        if ($existing) {
            $this->db->table('nato_scheduled_jobs')->where('id', $existing['id'])->update($row);
            $id = (int) $existing['id'];
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $row['created_by'] = (int) session()->get('user_id') ?: null;
            $this->db->table('nato_scheduled_jobs')->insert($row);
            $id = (int) $this->db->insertID();
        }

        AuditModel::record('scheduled_job_saved', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => 'scheduled_job',
            'entity_id'   => $id,
            'description' => self::JOBS[$key][0] . ' — ' . ($enabled ? 'enabled' : 'disabled')
                           . ', ' . $this->describe($freq, $runAt, $dow, $dom),
        ]);

        return ['ok' => true, 'id' => $id, 'error' => null];
    }

    public function toggle(int $id): array
    {
        if (!$this->canManage()) {
            return ['ok' => false, 'error' => 'You do not have access to scheduled operations.'];
        }
        $j = $this->find($id);
        if (!$j) {
            return ['ok' => false, 'error' => 'Schedule not found.'];
        }

        $enabled = ((int) $j['enabled']) === 1 ? 0 : 1;
        $this->db->table('nato_scheduled_jobs')->where('id', $id)->update([
            'enabled'     => $enabled,
            'next_run_at' => $enabled
                ? $this->computeNextRun($j['frequency'], $j['run_at'], $j['run_dow'], $j['run_dom'])
                : null,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        AuditModel::record('scheduled_job_toggled', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => 'scheduled_job',
            'entity_id'   => $id,
            'description' => (self::JOBS[$j['job_key']][0] ?? $j['job_key']) . ' — ' . ($enabled ? 'enabled' : 'disabled'),
        ]);
        return ['ok' => true, 'enabled' => (bool) $enabled, 'error' => null];
    }

    // ── Schedule arithmetic ───────────────────────────────────────────────

    private function normaliseTime(string $t): string
    {
        return preg_match('/^([01]\d|2[0-3]):([0-5]\d)/', trim($t), $m)
            ? $m[1] . ':' . $m[2] . ':00'
            : '08:00:00';
    }

    private function tz(): \DateTimeZone
    {
        static $cache = [];
        if (!isset($cache[$this->tenantId])) {
            $row = $this->db->table('nato_tenants')->select('timezone')
                ->where('id', $this->tenantId)->get()->getRowArray();
            try {
                $cache[$this->tenantId] = new \DateTimeZone((string) ($row['timezone'] ?? '') ?: date_default_timezone_get());
            } catch (\Throwable $e) {
                $cache[$this->tenantId] = new \DateTimeZone(date_default_timezone_get());
            }
        }
        return $cache[$this->tenantId];
    }

    /**
     * The next moment this schedule should fire, in APP time (what date() and
     * every other timestamp column in this database use).
     *
     * Computed in the TENANT's timezone: "08:00 weekly" means 08:00 where the
     * school is, not where the server happens to sit.
     */
    public function computeNextRun(string $freq, string $runAt, ?int $dow, ?int $dom, ?\DateTimeInterface $after = null): string
    {
        $tz    = $this->tz();
        $now   = $after ? \DateTime::createFromFormat('U', (string) $after->getTimestamp()) : new \DateTime('now');
        $now->setTimezone($tz);

        [$h, $i] = array_map('intval', explode(':', substr($runAt, 0, 5)));
        $next = (clone $now)->setTime($h, $i, 0);

        if ($freq === 'daily') {
            if ($next <= $now) {
                $next->modify('+1 day');
            }
        } elseif ($freq === 'weekly') {
            $target = $dow ?? 1;
            // (target - current + 7) % 7 lands on the next matching weekday;
            // 0 means today, which is only valid if the time has not passed.
            $delta = ($target - (int) $now->format('w') + 7) % 7;
            $next->modify('+' . $delta . ' day');
            if ($next <= $now) {
                $next->modify('+7 day');
            }
        } else { // monthly
            $target = $dom ?? 1;
            $next->setDate((int) $now->format('Y'), (int) $now->format('n'), $target);
            if ($next <= $now) {
                $next->modify('first day of next month')->setDate(
                    (int) $next->format('Y'), (int) $next->format('n'), $target
                )->setTime($h, $i, 0);
            }
        }

        // Store in app time so the due-check can compare against date().
        $next->setTimezone(new \DateTimeZone(date_default_timezone_get()));
        return $next->format('Y-m-d H:i:s');
    }

    public function describe(string $freq, string $runAt, ?int $dow, ?int $dom): string
    {
        $t = date('g:i A', strtotime($runAt));
        return match ($freq) {
            'weekly'  => 'every ' . ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$dow ?? 1] . ' at ' . $t,
            'monthly' => 'on day ' . ($dom ?? 1) . ' of each month at ' . $t,
            default   => 'daily at ' . $t,
        };
    }

    private function sanitiseOptions(string $key, array $o): array
    {
        // Only the knobs a job actually reads, clamped. Anything else would be
        // stored, shown, and silently ignored.
        return match ($key) {
            'event_reminders'          => ['days_ahead' => max(1, min(30, (int) ($o['days_ahead'] ?? 7)))],
            'fee_reminders'            => ['min_due' => max(0, (float) ($o['min_due'] ?? 0))],
            default                    => [],
        };
    }

    // ── Due list (the scheduler's only query) ─────────────────────────────

    /**
     * Every enabled schedule across all tenants whose time has come.
     *
     * Static because the runner works across tenants: one indexed range scan
     * instead of instantiating a service per tenant to ask "anything due?".
     * Archived / blocked tenants are excluded — E012.1 put them out of service,
     * and that must include stopping their outbound mail.
     */
    public static function due(?string $now = null): array
    {
        $db  = \Config\Database::connect();
        $now = $now ?: date('Y-m-d H:i:s');

        return $db->table('nato_scheduled_jobs j')
            ->select('j.*, t.name AS tenant_name')
            ->join('nato_tenants t', 't.id = j.tenant_id', 'inner')
            ->whereNotIn('t.status', \App\Models\TenantModel::BLOCKED_STATUSES)
            ->where('j.enabled', 1)
            ->where('j.next_run_at IS NOT NULL', null, false)
            ->where('j.next_run_at <=', $now)
            ->orderBy('j.next_run_at', 'ASC')
            ->get()->getResultArray();
    }

    // ── Running ───────────────────────────────────────────────────────────

    /**
     * Run one job now.
     *
     * Always records a run row and an audit entry — including when it is skipped
     * or fails, because "the reminder never went out" is precisely what someone
     * will need to reconstruct later.
     *
     * @return array{ok:bool, status:string, affected:int, message:string, errors:string[]}
     */
    public function run(string $key, array $options = [], string $trigger = 'cron', ?int $jobId = null): array
    {
        $started = microtime(true);

        if (!isset(self::JOBS[$key])) {
            return $this->finish($key, $jobId, 'failed', 0, 'Unknown job.', [], $started, $trigger);
        }
        // A flag switched off after the schedule was made must stop the job, not
        // just hide it from the UI.
        if (!$this->can($key)) {
            return $this->finish($key, $jobId, 'skipped', 0,
                'Skipped — ' . self::JOBS[$key][0] . ' needs a module this organization does not have enabled.',
                [], $started, $trigger);
        }

        try {
            [$affected, $message, $errors] = match ($key) {
                'fee_reminders'                => $this->feeReminders($options),
                'attendance_summary'           => $this->attendanceSummary(),
                'parent_monthly_summary'       => $this->parentMonthlySummary(),
                'teacher_weekly_summary'       => $this->teacherWeeklySummary(),
                'goal_review_reminders'        => $this->reviewReminders('goal'),
                'achievement_review_reminders' => $this->reviewReminders('achievement'),
                'product_return_reminders'     => $this->productReturnReminders(),
                'event_reminders'              => $this->eventReminders($options),
                'rental_agreement_expiry'      => $this->rentalAgreementExpiry(),
                'rental_agreement_billing'     => $this->rentalAgreementBilling($options),
            };
        } catch (\Throwable $e) {
            log_message('error', 'Scheduled job ' . $key . ' failed: ' . $e->getMessage());
            return $this->finish($key, $jobId, 'failed', 0, 'Failed: ' . $e->getMessage(), [], $started, $trigger);
        }

        $status = $errors === [] ? 'completed' : ($affected === 0 ? 'failed' : 'partial');
        return $this->finish($key, $jobId, $status, $affected, $message, $errors, $started, $trigger);
    }

    private function finish(string $key, ?int $jobId, string $status, int $affected,
                            string $message, array $errors, float $started, string $trigger): array
    {
        $ms = (int) round((microtime(true) - $started) * 1000);

        $this->db->table('nato_job_runs')->insert([
            'tenant_id'   => $this->tenantId,
            'job_id'      => $jobId,
            'job_key'     => $key,
            'status'      => $status,
            'affected'    => $affected,
            'message'     => mb_substr($message, 0, 255),
            'errors'      => $errors ? json_encode(array_slice($errors, 0, 50)) : null,
            'duration_ms' => $ms,
            'trigger'     => $trigger,
            'created_by'  => (int) session()->get('user_id') ?: null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        if ($jobId) {
            $j = $this->find($jobId);
            $this->db->table('nato_scheduled_jobs')->where('id', $jobId)->update([
                'last_run_at' => date('Y-m-d H:i:s'),
                'last_status' => $status,
                // Recomputed from NOW, not from the missed slot: a cron that was
                // down for a day must not then fire the same job repeatedly to
                // "catch up" on reminders nobody wants twice.
                'next_run_at' => $j && (int) $j['enabled'] === 1
                    ? $this->computeNextRun($j['frequency'], $j['run_at'], $j['run_dow'], $j['run_dom'])
                    : null,
            ]);
        }

        AuditModel::record('scheduled_job_run', [
            'tenant_id'   => $this->tenantId,
            'actor_name'  => $trigger === 'cron' ? 'System (scheduled)' : null,
            'entity_type' => 'scheduled_job',
            'entity_id'   => $jobId,
            'description' => (self::JOBS[$key][0] ?? $key) . ' [' . $trigger . '] — ' . $status
                           . ', ' . $affected . ' reached. ' . mb_substr($message, 0, 120),
        ]);

        return ['ok' => in_array($status, ['completed', 'partial'], true),
                'status' => $status, 'affected' => $affected, 'message' => $message, 'errors' => $errors];
    }

    // ── The TaskCenter feed, derived once per tenant (§4) ─────────────────

    private function tasksOfType(string $type): array
    {
        if ($this->taskCache === null) {
            // One derivation, shared by every task-derived job in this tick.
            $svc = new TaskCenterService($this->tenantId, 0);
            $this->taskCache = $svc->tasks();
        }
        return array_values(array_filter($this->taskCache, static fn ($t) => ($t['type'] ?? '') === $type));
    }

    /** The tenant's admins/staff — the audience for the internal digests. */
    private function adminIds(): array
    {
        $rows = $this->db->table('nato_users')->select('id')
            ->where('tenant_id', $this->tenantId)
            ->whereIn('role', ['school_admin', 'affiliate_admin', 'staff'])
            ->where('status', 'active')
            ->where('archived_at IS NULL', null, false)
            ->get()->getResultArray();
        return array_map('intval', array_column($rows, 'id'));
    }

    private function tenantName(): string
    {
        $row = $this->db->table('nato_tenants')->select('name')
            ->where('id', $this->tenantId)->get()->getRowArray();
        return trim((string) ($row['name'] ?? '')) ?: 'your school';
    }

    /**
     * A real user id to act as "sender" for tenant-wide sends made under cron.
     *
     * nato_broadcast_messages.sender_id is NOT NULL with a FK to nato_users, so
     * a scheduled event reminder cannot pass 0 or null the way TaskCenterService
     * tolerates (it never touches userId). This picks the tenant's own oldest
     * active school_admin — a real record the broadcast can legitimately be
     * attributed to. Falls back to affiliate_admin/staff if a tenant has none.
     */
    private function systemActorId(): int
    {
        static $cache = [];
        if (isset($cache[$this->tenantId])) {
            return $cache[$this->tenantId];
        }
        $row = $this->db->table('nato_users')->select('id')
            ->where('tenant_id', $this->tenantId)
            ->whereIn('role', ['school_admin', 'affiliate_admin', 'staff'])
            ->where('status', 'active')
            ->where('archived_at IS NULL', null, false)
            ->orderBy('id', 'ASC')->limit(1)
            ->get()->getRowArray();
        return $cache[$this->tenantId] = (int) ($row['id'] ?? 0);
    }

    // ── Handlers ──────────────────────────────────────────────────────────

    /**
     * Fee Reminders → BulkOperationService's own payment_reminder.
     *
     * It already finds the outstanding balance, formats the $ amount, notifies
     * the student, copies the parent, skips anyone who owes nothing, and writes
     * the bulk-operation record. Reimplementing any of that here would give the
     * school two "payment reminder" behaviours that drift apart.
     */
    private function feeReminders(array $options): array
    {
        $minDue = (float) ($options['min_due'] ?? 0);

        $q = $this->db->table('nato_orders o')
            ->select('o.student_id')
            ->join('nato_students s', 's.id = o.student_id', 'inner')
            ->where('o.tenant_id', $this->tenantId)
            ->whereIn('o.status', ['pending', 'overdue', 'partial'])
            ->where('s.status', 'active')
            ->where('s.archived_at IS NULL', null, false)
            ->groupBy('o.student_id')
            ->having('SUM(o.due_amount) >', $minDue);

        $ids = array_map('intval', array_column($q->get()->getResultArray(), 'student_id'));
        if (!$ids) {
            return [0, 'Nobody has an outstanding balance.', []];
        }

        $bulk = new BulkOperationService($this->tenantId, 'school_admin', 'System (scheduled)');
        $r = $bulk->run('payment_reminder', $ids, ['entity_type' => 'student']);

        return [(int) ($r['success'] ?? 0),
                ($r['success'] ?? 0) . ' student(s) reminded of an outstanding balance.',
                $r['ok'] ? [] : [(string) ($r['message'] ?? 'Reminder run failed.')]];
    }

    /** Attendance Summary → the TaskCenter's own "pending attendance" source. */
    private function attendanceSummary(): array
    {
        $tasks = $this->tasksOfType('attendance');
        if (!$tasks) {
            return [0, 'All attendance is up to date — nothing to report.', []];
        }
        $admins = $this->adminIds();
        if (!$admins) {
            return [0, 'No admin to send the summary to.', []];
        }

        $lines = array_map(static fn ($t) => $t['title'] . ' — ' . $t['desc'], array_slice($tasks, 0, 12));
        $n     = count($tasks);
        $body  = $n . ' class session' . ($n === 1 ? '' : 's') . ' still need attendance marked.';

        $html = EmailTemplate::build([
            'school'   => EmailTemplate::brandFor($this->tenantId),
            'title'    => 'Attendance summary',
            'greeting' => 'Hello,',
            'intro'    => $body,
            'rows'     => $this->rowsFrom($lines),
            'cta'      => ['label' => 'Open Attendance', 'url' => base_url('admin/school-attendance')],
        ]);

        return $this->toUsers($admins, [
            'type' => 'reminder', 'icon' => 'ri-calendar-check-line',
            'title' => 'Attendance summary — ' . $this->tenantName(),
            'body' => $body, 'link' => 'admin/school-attendance',
        ], $html, 'admin(s) sent the attendance summary.');
    }

    /** Goal / Achievement review reminders → the TaskCenter's own sources. */
    private function reviewReminders(string $type): array
    {
        $tasks = $this->tasksOfType($type);
        $label = $type === 'goal' ? 'goal' : 'achievement';
        if (!$tasks) {
            return [0, 'No ' . $label . 's are awaiting review.', []];
        }
        $admins = $this->adminIds();
        if (!$admins) {
            return [0, 'No admin to send the reminder to.', []];
        }

        $n    = count($tasks);
        $body = $n . ' ' . $label . ($n === 1 ? '' : 's') . ' need a review.';
        $html = EmailTemplate::build([
            'school'   => EmailTemplate::brandFor($this->tenantId),
            'title'    => ucfirst($label) . ' reviews due',
            'greeting' => 'Hello,',
            'intro'    => $body,
            'rows'     => $this->rowsFrom(array_map(
                static fn ($t) => $t['title'] . ' — ' . $t['desc'], array_slice($tasks, 0, 12))),
            'cta'      => ['label' => 'Open Task Center', 'url' => base_url('admin/task-center?type=' . $type)],
        ]);

        return $this->toUsers($admins, [
            'type' => 'reminder', 'icon' => $type === 'goal' ? 'ri-flag-line' : 'ri-trophy-line',
            'title' => ucfirst($label) . ' reviews due — ' . $this->tenantName(),
            'body' => $body, 'link' => 'admin/task-center?type=' . $type,
        ], $html, 'admin(s) reminded about ' . $label . ' reviews.');
    }

    /**
     * Rental Agreement Expiry (V1.5.001). Alerts this tenant's admins about any
     * studio-rental agreement it is a party to (as school OR affiliate) expiring
     * within 30 days. Read-only against nato_rental_agreements — no business
     * logic changed; reuses adminIds()/toUsers()/EmailTemplate like every other
     * job. When both parties have the job scheduled, each is notified about its
     * own side (per-tenant, no cross-tenant writes).
     */
    /**
     * V7.1.000 — Rental Agreement Billing. The SCHOOL side of an agreement
     * generates the invoices (they are the payee), so a rental-affiliate tenant
     * running this job is a no-op. Delegates to RentalAgreementBillingService,
     * which is idempotent: UNIQUE (agreement_id, period_key) — a second run the
     * same day, or a manual "Generate" in between, can never duplicate.
     */
    private function rentalAgreementBilling(array $options = []): array
    {
        $isRental = (int) ($this->db->table('nato_tenants')->select('is_rental')
            ->where('id', $this->tenantId)->get()->getRowArray()['is_rental'] ?? 0) === 1;
        if ($isRental) {
            return [0, 'Rental affiliates receive agreement invoices; only the school generates them.', []];
        }
        $asOf = $options['as_of'] ?? date('Y-m-d');
        if (! empty($options['dry_run'])) {
            $svc = new \App\Services\RentalAgreementBillingService();
            $due = 0; $lines = [];
            foreach ($this->db->table('nato_rental_agreements')->where('school_id', $this->tenantId)->where('status', 'active')
                ->where('agreement_start_date <=', $asOf)->get()->getResultArray() as $ag) {
                if ($svc->notBillableReason($ag) || ! $svc->slotsFor((int) $ag['id'])) continue;
                $have = $svc->invoicesFor((int) $ag['id']);
                foreach ($svc->periods($ag, $asOf) as $p) {
                    if ($p['start'] > $asOf) break;
                    if (! isset($have[$p['key']])) { $due++; $lines[] = 'Agreement #' . $ag['id'] . ' ' . $p['label']; }
                }
            }
            return [$due, 'Dry run: ' . $due . ' invoice(s) would be generated.' . ($lines ? ' ' . implode('; ', $lines) : ''), []];
        }
        $r = (new \App\Services\RentalAgreementBillingService())->generateDue($this->tenantId, $asOf, 'cron');
        $msg = $r['created'] . ' rental invoice(s) generated'
            . ($r['skipped'] ? ', ' . $r['skipped'] . ' period(s)/agreement(s) already invoiced or not billable' : '') . '.';
        return [$r['created'], $msg, $r['errors']];
    }

    private function rentalAgreementExpiry(): array
    {
        $days  = 30;
        $today = date('Y-m-d');
        $limit = date('Y-m-d', strtotime("+{$days} days"));

        $rows = $this->db->table('nato_rental_agreements a')
            ->select('a.id, a.agreement_end_date, a.school_id, a.rental_affiliate_id,
                      s.name AS school_name, af.name AS affiliate_name')
            ->join('nato_tenants s',  's.id = a.school_id',            'left')
            ->join('nato_tenants af', 'af.id = a.rental_affiliate_id', 'left')
            ->where('a.status', 'active')
            ->where('a.agreement_end_date IS NOT NULL', null, false)
            ->where('a.agreement_end_date >=', $today)
            ->where('a.agreement_end_date <=', $limit)
            ->groupStart()
                ->where('a.school_id', $this->tenantId)
                ->orWhere('a.rental_affiliate_id', $this->tenantId)
            ->groupEnd()
            ->orderBy('a.agreement_end_date', 'ASC')->get()->getResultArray();

        if (! $rows) {
            return [0, 'No rental agreements expiring in the next ' . $days . ' days.', []];
        }
        $admins = $this->adminIds();
        if (! $admins) {
            return [0, 'No admin to notify.', []];
        }

        $lines = [];
        foreach ($rows as $r) {
            $other = ((int) $r['school_id'] === $this->tenantId)
                ? ($r['affiliate_name'] ?? 'affiliate') : ($r['school_name'] ?? 'school');
            $d = (int) floor((strtotime($r['agreement_end_date']) - strtotime($today)) / 86400);
            $lines[] = 'Agreement with ' . $other . ' — expires in ' . $d . ' day(s) ('
                . date('M j, Y', strtotime($r['agreement_end_date'])) . ')';
        }
        $n    = count($rows);
        $body = $n . ' rental agreement' . ($n === 1 ? '' : 's') . ' expiring within ' . $days . ' days.';

        $isRental = (int) ($this->db->table('nato_tenants')->select('is_rental')
            ->where('id', $this->tenantId)->get()->getRowArray()['is_rental'] ?? 0) === 1;
        $link = $isRental ? 'rental-affiliate/dashboard' : 'admin/rental-agreements';

        $html = EmailTemplate::build([
            'school'   => EmailTemplate::brandFor($this->tenantId),
            'title'    => 'Rental agreement expiring soon',
            'greeting' => 'Hello,',
            'intro'    => $body,
            'rows'     => $this->rowsFrom($lines),
            'cta'      => ['label' => 'View rental details', 'url' => base_url($link)],
        ]);

        return $this->toUsers($admins, [
            'type'  => 'reminder', 'icon' => 'ri-file-warning-line',
            'title' => 'Rental agreement expiring — ' . $this->tenantName(),
            'body'  => $body, 'link' => $link,
        ], $html, 'admin(s) alerted about expiring rental agreement(s).');
    }

    /**
     * Product Return Reminders → the TaskCenter's own overdue-rental source,
     * which is ProductAssignmentModel::overdue() — the same list the products
     * dashboard alerts on.
     */
    private function productReturnReminders(): array
    {
        $tasks = $this->tasksOfType('product_return');
        if (!$tasks) {
            return [0, 'No rentals are overdue.', []];
        }

        // One notification per student, however many items they hold.
        $byStudent = [];
        foreach ($tasks as $t) {
            $sid = (int) ($t['student_id'] ?? 0);
            if ($sid > 0) {
                $byStudent[$sid][] = $t['title'];
            }
        }
        if (!$byStudent) {
            return [0, 'Overdue rentals found, but none is linked to a student.', []];
        }

        $emails = $this->parentEmails(array_keys($byStudent));
        $school = $this->tenantName();
        $ok = 0; $errors = [];
        foreach ($byStudent as $sid => $items) {
            try {
                $n = count($items);
                $this->notifier->notifyStudent($this->tenantId, $sid, [
                    'type' => 'reminder', 'icon' => 'ri-arrow-go-back-line',
                    'title' => 'Please return your rental — ' . $school,
                    'body'  => 'You have ' . $n . ' overdue rental item' . ($n === 1 ? '' : 's')
                             . '. Please return ' . ($n === 1 ? 'it' : 'them') . ' to the studio.',
                    // student/store is the student-facing product page; there is
                    // no student/products route, and an unroutable notification
                    // link is the exact defect E011.1 went through the app to fix.
                    'link'  => 'student/store',
                ], null, array_filter([$emails[$sid] ?? null]));
                $ok++;
            } catch (\Throwable $e) {
                $errors[] = 'Student #' . $sid . ': ' . $e->getMessage();
            }
        }
        return [$ok, $ok . ' student(s) reminded to return an overdue rental.', $errors];
    }

    /**
     * Event Reminders → BatchCommunicationService's 'event' scope, which resolves
     * confirmed performers and sends through CommunicationService::sendBroadcast.
     * No recipient resolution or sending happens here.
     */
    private function eventReminders(array $options): array
    {
        $days = max(1, min(30, (int) ($options['days_ahead'] ?? 7)));

        $events = $this->db->table('nato_events')
            ->select('id, name, event_date')
            ->where('tenant_id', $this->tenantId)
            ->where('archived_at IS NULL', null, false)
            ->where('event_date >=', date('Y-m-d'))
            ->where('event_date <=', date('Y-m-d', strtotime('+' . $days . ' day')))
            ->orderBy('event_date', 'ASC')
            ->get()->getResultArray();

        if (!$events) {
            return [0, 'No events in the next ' . $days . ' day(s).', []];
        }

        $actor = $this->systemActorId();
        if ($actor === 0) {
            return [0, 'No admin user exists to send as — nothing sent.', []];
        }

        $batch = new BatchCommunicationService($this->tenantId, $actor, 'school_admin');
        $sent = 0; $errors = []; $named = [];
        foreach ($events as $e) {
            $when = date('l j F', strtotime((string) $e['event_date']));
            $r = $batch->send('event',
                'Reminder: ' . $e['name'] . ' — ' . $when,
                'This is a reminder that ' . $e['name'] . ' takes place on ' . $when . '. Please be on time.',
                ['scope_id' => (int) $e['id']]
            );
            if ($r['ok']) {
                $sent += (int) $r['sent'];
                $named[] = $e['name'];
            } elseif (!str_contains((string) ($r['error'] ?? ''), 'no one in it')) {
                // An event with no confirmed performers is normal, not an error.
                $errors[] = $e['name'] . ': ' . $r['error'];
            }
        }
        return [$sent, $sent . ' performer(s) reminded across ' . count($named) . ' event(s).', $errors];
    }

    /**
     * Teacher Weekly Summary — one digest per teacher.
     *
     * Built from two set-based queries (roster counts, unmarked sessions) rather
     * than a per-teacher lookup, so the cost is flat in the number of teachers.
     */
    private function teacherWeeklySummary(): array
    {
        $teachers = $this->db->table('nato_users')->select('id, first_name, email')
            ->where('tenant_id', $this->tenantId)
            ->whereIn('role', ['teacher', 'asst_teacher'])
            ->where('status', 'active')
            ->where('archived_at IS NULL', null, false)
            ->get()->getResultArray();
        if (!$teachers) {
            return [0, 'No active teachers.', []];
        }

        // Classes + distinct students per teacher, in one pass.
        $stats = [];
        foreach ($this->db->query(
            "SELECT c.teacher_id,
                    COUNT(DISTINCT c.id) AS classes,
                    COUNT(DISTINCT e.student_id) AS students
             FROM nato_classes c
             LEFT JOIN nato_enrollments e ON e.class_id = c.id AND e.status = 'active'
             WHERE c.tenant_id = ? AND c.status = 'active' AND c.teacher_id IS NOT NULL
             GROUP BY c.teacher_id", [$this->tenantId])->getResultArray() as $r) {
            $stats[(int) $r['teacher_id']] = $r;
        }

        // Unmarked sessions this week, per teacher — reuses the same definition
        // the TaskCenter's attendance source uses (a scheduled class with no
        // attendance rows for that date).
        $unmarked = [];
        foreach ($this->tasksOfType('attendance') as $t) {
            $tid = (int) ($t['teacher_id'] ?? 0);
            if ($tid > 0) {
                $unmarked[$tid] = ($unmarked[$tid] ?? 0) + 1;
            }
        }

        $school = $this->tenantName();
        $brand  = EmailTemplate::brandFor($this->tenantId);
        $ok = 0; $errors = [];
        foreach ($teachers as $t) {
            $tid = (int) $t['id'];
            $s   = $stats[$tid] ?? ['classes' => 0, 'students' => 0];
            $u   = $unmarked[$tid] ?? 0;
            $body = (int) $s['classes'] . ' active class' . (((int) $s['classes']) === 1 ? '' : 'es')
                  . ' · ' . (int) $s['students'] . ' student' . (((int) $s['students']) === 1 ? '' : 's')
                  . ($u > 0 ? ' · ' . $u . ' session' . ($u === 1 ? '' : 's') . ' still unmarked' : ' · attendance up to date');
            try {
                $html = EmailTemplate::build([
                    'school'   => $brand,
                    'title'    => 'Your week at ' . $school,
                    'greeting' => 'Hi ' . $t['first_name'] . ',',
                    'intro'    => 'Here is your weekly summary.',
                    'rows'     => [
                        'Active classes'   => (string) (int) $s['classes'],
                        'Students taught'  => (string) (int) $s['students'],
                        'Unmarked sessions' => (string) $u,
                    ],
                    'cta'      => ['label' => 'Open your dashboard', 'url' => base_url('teacher/dashboard')],
                ]);
                $this->notifier->notifyUser($this->tenantId, $tid, [
                    'type' => 'system', 'icon' => 'ri-calendar-week-line',
                    'title' => 'Your weekly summary — ' . $school,
                    'body' => $body, 'link' => 'teacher/dashboard',
                ], $html);
                $ok++;
            } catch (\Throwable $e) {
                $errors[] = 'Teacher #' . $tid . ': ' . $e->getMessage();
            }
        }
        return [$ok, $ok . ' teacher(s) sent their weekly summary.', $errors];
    }

    /**
     * Parent Monthly Summary — one digest per child.
     *
     * Parents have no notification channel of their own (nato_notifications has
     * no parent_account_id — see the E011.1 parent-auth architecture and
     * CommunicationService's parent branch). So this notifies the CHILD's feed
     * with a parent link and emails the parent, exactly as batch communication's
     * "selected parents" does.
     */
    private function parentMonthlySummary(): array
    {
        $students = $this->db->table('nato_students')
            ->select('id, first_name, last_name, parent_email')
            ->where('tenant_id', $this->tenantId)
            ->where('status', 'active')
            ->where('archived_at IS NULL', null, false)
            ->where("parent_email IS NOT NULL AND parent_email <> ''", null, false)
            ->get()->getResultArray();
        if (!$students) {
            return [0, 'No active student has a parent email on file.', []];
        }
        $ids = array_map('intval', array_column($students, 'id'));

        // Attendance and balance for every child in two queries, not two per child.
        $att = [];
        foreach ($this->db->query(
            "SELECT student_id, " . MetricRules::countedSql('status') . " t, " . MetricRules::attendedSql('status') . " a
             FROM nato_attendance WHERE student_id IN (" . implode(',', $ids) . ")
               AND attended_date >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
             GROUP BY student_id")->getResultArray() as $r) {
            $att[(int) $r['student_id']] = ((int) $r['t']) > 0
                ? (int) round(((int) $r['a']) / ((int) $r['t']) * 100) : null;
        }
        $due = [];
        foreach ($this->db->query(
            "SELECT student_id, COALESCE(SUM(due_amount),0) due
             FROM nato_orders WHERE tenant_id = ? AND student_id IN (" . implode(',', $ids) . ")
               AND status IN ('pending','overdue','partial')
             GROUP BY student_id", [$this->tenantId])->getResultArray() as $r) {
            $due[(int) $r['student_id']] = (float) $r['due'];
        }

        $school = $this->tenantName();
        $brand  = EmailTemplate::brandFor($this->tenantId);
        $month  = date('F Y', strtotime('first day of last month'));
        $ok = 0; $errors = [];
        foreach ($students as $s) {
            $sid  = (int) $s['id'];
            $name = trim($s['first_name'] . ' ' . $s['last_name']);
            $pct  = $att[$sid] ?? null;
            $bal  = $due[$sid] ?? 0.0;
            $body = $name . ': ' . ($pct === null ? 'no attendance recorded' : $pct . '% attendance')
                  . ($bal > 0 ? ' · $' . number_format($bal, 2) . ' outstanding' : ' · nothing outstanding');
            try {
                $html = EmailTemplate::build([
                    'school'   => $brand,
                    'title'    => 'Monthly summary — ' . $name,
                    'greeting' => 'Hello,',
                    'intro'    => 'Here is how ' . $name . ' got on over the last month.',
                    'rows'     => [
                        'Attendance'   => $pct === null ? 'No sessions recorded' : $pct . '%',
                        'Balance due'  => '$' . number_format($bal, 2),
                        'Period'       => $month,
                    ],
                    'cta'      => ['label' => 'Open Parent Portal', 'url' => base_url('parent/dashboard')],
                ]);
                $this->notifier->notifyStudent($this->tenantId, $sid, [
                    'type' => 'system', 'icon' => 'ri-parent-line',
                    'title' => 'Monthly summary — ' . $school,
                    'body' => $body, 'link' => 'parent/dashboard',
                ], $html, array_filter([$s['parent_email'] ?? null]));
                $ok++;
            } catch (\Throwable $e) {
                $errors[] = $name . ': ' . $e->getMessage();
            }
        }
        return [$ok, $ok . ' parent summary/summaries sent.', $errors];
    }

    // ── Small shared helpers ──────────────────────────────────────────────

    /** parent_email per student id, in one query. */
    private function parentEmails(array $studentIds): array
    {
        if (!$studentIds) {
            return [];
        }
        $rows = $this->db->table('nato_students')->select('id, parent_email')
            ->whereIn('id', $studentIds)->where('tenant_id', $this->tenantId)
            ->get()->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            if (!empty($r['parent_email'])) {
                $out[(int) $r['id']] = $r['parent_email'];
            }
        }
        return $out;
    }

    private function rowsFrom(array $lines): array
    {
        $rows = [];
        foreach ($lines as $i => $l) {
            $rows[(string) ($i + 1)] = esc($l);
        }
        return $rows;
    }

    private function toUsers(array $userIds, array $notif, string $html, string $suffix): array
    {
        $ok = 0; $errors = [];
        foreach ($userIds as $uid) {
            try {
                $this->notifier->notifyUser($this->tenantId, (int) $uid, $notif, $html);
                $ok++;
            } catch (\Throwable $e) {
                $errors[] = 'User #' . $uid . ': ' . $e->getMessage();
            }
        }
        return [$ok, $ok . ' ' . $suffix, $errors];
    }

    // ── History (Task Center + schedules screen read this back) ───────────

    public function history(int $limit = 30, ?string $jobKey = null): array
    {
        $q = $this->db->table('nato_job_runs')
            ->where('tenant_id', $this->tenantId)
            ->orderBy('created_at', 'DESC')->limit($limit);
        if ($jobKey) {
            $q->where('job_key', $jobKey);
        }
        $rows = $q->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['label']  = self::JOBS[$r['job_key']][0] ?? $r['job_key'];
            $r['errors'] = json_decode((string) $r['errors'], true) ?: [];
        }
        return $rows;
    }
}
