<?php

namespace App\Services;

use App\Models\InvoiceModel;
use App\Models\NotificationModel;
use App\Models\AuditModel;

/**
 * PromotionService — Student Promotion & Batch Transition (V1.4.007).
 *
 * Moves students between semesters/classes WITHOUT destroying history. Promotion
 * creates a NEW nato_enrollments row (active) and CLOSES the old one (its status
 * becomes completed/inactive/dropped) — the original enrollment keeps all its
 * attendance, invoices and payments. Every action is written to the promotion
 * ledger (nato_enrollment_promotions) for Student-360 history and reports.
 *
 * Reuses: EnrollmentModel's create+invoice pattern, InvoiceModel, SemesterService
 * (target validation), NotificationModel, AuditModel. No Student/Enrollment schema
 * change — the ledger is additive.
 *
 * Actions:
 *   promote  → new enrollment in target (active) + invoice; source → completed
 *   transfer → new enrollment in target (active) + invoice; source → inactive
 *   graduate → source → completed;  no target  (student finished the programme)
 *   archive  → source → inactive;   no target
 *   drop     → source → dropped;    no target
 */
class PromotionService
{
    public const ACTIONS = ['promote', 'transfer', 'graduate', 'archive', 'drop'];

    /** Terminal status applied to the SOURCE enrollment per action. */
    private const SOURCE_CLOSE = [
        'promote'  => 'completed',
        'transfer' => 'inactive',
        'graduate' => 'completed',
        'archive'  => 'inactive',
        'drop'     => 'dropped',
    ];

    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** Whether an action creates a target enrollment. */
    public static function needsTarget(string $action): bool
    {
        return in_array($action, ['promote', 'transfer'], true);
    }

    // ── Eligible students ────────────────────────────────────────────────

    /** Actively-enrolled students in a source class (promotion candidates). */
    public function eligibleStudents(int $tenantId, int $sourceClassId): array
    {
        return $this->db->table('nato_enrollments e')
            ->select('e.id AS enrollment_id, e.student_id, e.discount, e.discount_type,
                      CONCAT(s.first_name," ",s.last_name) AS name, s.student_code AS uid,
                      s.photo AS avatar, s.status AS student_status')
            ->join('nato_students s', 's.id = e.student_id', 'left')
            ->where('e.tenant_id', $tenantId)->where('e.class_id', $sourceClassId)
            ->where('e.status', 'active')
            ->orderBy('s.first_name', 'ASC')->get()->getResultArray();
    }

    // ── Target validation ────────────────────────────────────────────────

    /**
     * Validate a promotion/transfer target. Returns ['' if OK, or an error string].
     * Blocks: inactive/archived/deleted class, completed/archived/deleted semester,
     * and target class not belonging to the chosen target semester.
     */
    public function validateTarget(int $tenantId, int $targetSemesterId, int $targetClassId): string
    {
        $sem = $this->db->table('nato_semesters')->where('id', $targetSemesterId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (! $sem) {
            return 'Target semester no longer exists.';
        }
        $life = (new SemesterService())->deriveStatus($sem);
        if ($life === SemesterService::COMPLETED) {
            return 'Cannot promote into a completed semester.';
        }
        if ($life === SemesterService::ARCHIVED) {
            return 'Cannot promote into an archived semester.';
        }

        $cls = $this->db->table('nato_classes')->where('id', $targetClassId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (! $cls) {
            return 'Target class no longer exists.';
        }
        if ($cls['archived_at'] !== null) {
            return 'Cannot promote into an archived class.';
        }
        if ($cls['status'] !== 'active') {
            return 'Cannot promote into an inactive class.';
        }
        if ((int) $cls['semester_id'] !== $targetSemesterId) {
            return 'Target class does not belong to the target semester.';
        }
        return '';
    }

    /** Capacity snapshot for a target class. */
    public function capacity(int $tenantId, int $targetClassId, int $adding): array
    {
        $cls = $this->db->table('nato_classes')->select('capacity')
            ->where('id', $targetClassId)->where('tenant_id', $tenantId)->get()->getRowArray();
        $cap    = (int) ($cls['capacity'] ?? 0);
        $before = (int) $this->db->table('nato_enrollments')
            ->where('class_id', $targetClassId)->where('status', 'active')->countAllResults();
        $after  = $before + $adding;
        return [
            'capacity' => $cap, 'before' => $before, 'after' => $after,
            'over'     => $cap > 0 && $after > $cap,
        ];
    }

    // ── Preview ──────────────────────────────────────────────────────────

    /**
     * Dry-run: per-student outcome + capacity, WITHOUT writing anything.
     *
     * @return array{ok:bool,error:string,rows:array,capacity:array,warnings:array}
     */
    public function preview(int $tenantId, array $studentIds, string $action, array $t): array
    {
        $studentIds = array_values(array_unique(array_map('intval', $studentIds)));
        $out = ['ok' => true, 'error' => '', 'rows' => [], 'capacity' => [], 'warnings' => []];

        if (! in_array($action, self::ACTIONS, true)) {
            return ['ok' => false, 'error' => 'Unknown promotion action.', 'rows' => [], 'capacity' => [], 'warnings' => []];
        }
        if (! $studentIds) {
            return ['ok' => false, 'error' => 'Select at least one student.', 'rows' => [], 'capacity' => [], 'warnings' => []];
        }

        $needsTarget = self::needsTarget($action);
        if ($needsTarget) {
            if (empty($t['target_class_id']) || empty($t['target_semester_id'])) {
                return ['ok' => false, 'error' => 'Select a target semester and class.', 'rows' => [], 'capacity' => [], 'warnings' => []];
            }
            if ((int) ($t['target_class_id']) === (int) ($t['source_class_id'] ?? 0)) {
                return ['ok' => false, 'error' => 'Target class must differ from the source class.', 'rows' => [], 'capacity' => [], 'warnings' => []];
            }
            $err = $this->validateTarget($tenantId, (int) $t['target_semester_id'], (int) $t['target_class_id']);
            if ($err !== '') {
                return ['ok' => false, 'error' => $err, 'rows' => [], 'capacity' => [], 'warnings' => []];
            }
        }

        $willAdd = 0;
        foreach ($studentIds as $sid) {
            $src = $this->activeSource($tenantId, $sid, (int) ($t['source_class_id'] ?? 0));
            $name = $this->studentName($tenantId, $sid);

            if (! $src) {
                $out['rows'][] = ['student_id' => $sid, 'name' => $name, 'result' => 'skip', 'reason' => 'Not actively enrolled in the source class'];
                continue;
            }
            if ($needsTarget && $this->alreadyActive($sid, (int) $t['target_class_id'])) {
                $out['rows'][] = ['student_id' => $sid, 'name' => $name, 'result' => 'skip', 'reason' => 'Already enrolled in the target class'];
                continue;
            }
            $out['rows'][] = ['student_id' => $sid, 'name' => $name, 'result' => 'ok', 'reason' => ''];
            if ($needsTarget) {
                $willAdd++;
            }
        }

        if ($needsTarget) {
            $out['capacity'] = $this->capacity($tenantId, (int) $t['target_class_id'], $willAdd);
            if ($out['capacity']['over']) {
                $out['warnings'][] = "Target class exceeds capacity: {$out['capacity']['after']} / {$out['capacity']['capacity']}. An authorised override is required.";
            }
        }
        return $out;
    }

    // ── Execute ──────────────────────────────────────────────────────────

    /**
     * Perform the promotion. Each student is processed independently; a failure on
     * one never rolls back the others. Returns a rich summary for the results page.
     *
     * @return array<string,mixed>
     */
    public function execute(int $tenantId, array $studentIds, string $action, array $t, int $performedBy, string $performerName, bool $override = false): array
    {
        $pre = $this->preview($tenantId, $studentIds, $action, $t);
        if (! $pre['ok']) {
            return ['ok' => false, 'error' => $pre['error']];
        }
        if (! empty($pre['capacity']['over']) && ! $override) {
            return ['ok' => false, 'error' => $pre['capacity']['after'] . '/' . $pre['capacity']['capacity']
                . ' exceeds class capacity. Enable override to proceed.', 'capacity' => $pre['capacity']];
        }

        $needsTarget = self::needsTarget($action);
        $now = date('Y-m-d H:i:s');
        $summary = ['ok' => true, 'action' => $action, 'promoted' => 0, 'skipped' => 0, 'failed' => 0,
            'details' => [], 'warnings' => $pre['warnings'], 'promoted_ids' => []];

        // Only act on the students the preview marked OK.
        $okIds = array_column(array_filter($pre['rows'], static fn ($r) => $r['result'] === 'ok'), 'student_id');
        $skipRows = array_filter($pre['rows'], static fn ($r) => $r['result'] === 'skip');
        foreach ($skipRows as $r) {
            $summary['skipped']++;
            $summary['details'][] = $r;
        }

        $target = $needsTarget
            ? $this->db->table('nato_classes')->where('id', (int) $t['target_class_id'])->get()->getRowArray()
            : null;

        foreach ($okIds as $sid) {
            $sid = (int) $sid;
            $src = $this->activeSource($tenantId, $sid, (int) ($t['source_class_id'] ?? 0));
            if (! $src) { // changed since preview
                $summary['skipped']++;
                $summary['details'][] = ['student_id' => $sid, 'name' => $this->studentName($tenantId, $sid), 'result' => 'skip', 'reason' => 'Source enrollment changed'];
                continue;
            }

            $this->db->transStart();
            try {
                $targetEnrollmentId = null;
                if ($needsTarget && $target) {
                    $this->db->table('nato_enrollments')->insert([
                        'tenant_id'   => $tenantId,
                        'student_id'  => $sid,
                        'class_id'    => (int) $target['id'],
                        'semester_id' => (int) $target['semester_id'],
                        'location_id' => $target['location_id'],
                        'discount'    => $src['discount'],
                        'discount_type' => $src['discount_type'] ?? 'percent',   // V5.6.000: keep % vs $
                        'status'      => 'active',
                        'enrolled_at' => $now,
                    ]);
                    $targetEnrollmentId = (int) $this->db->insertID();
                    // New enrollment in a (paid) class → new invoice, exactly like bulkPromote.
                    (new InvoiceModel())->generateForEnrollment($tenantId, $targetEnrollmentId);
                }

                // Close the source enrollment (history stays attached to this row).
                $this->db->table('nato_enrollments')->where('id', $src['id'])
                    ->update(['status' => self::SOURCE_CLOSE[$action]]);

                // Ledger entry (lineage + action).
                $this->db->table('nato_enrollment_promotions')->insert([
                    'tenant_id'            => $tenantId,
                    'student_id'           => $sid,
                    'action'               => $action,
                    'source_enrollment_id' => (int) $src['id'],
                    'source_semester_id'   => (int) $src['semester_id'],
                    'source_class_id'      => (int) $src['class_id'],
                    'target_enrollment_id' => $targetEnrollmentId,
                    'target_semester_id'   => $needsTarget ? (int) $t['target_semester_id'] : null,
                    'target_class_id'      => $needsTarget ? (int) $t['target_class_id'] : null,
                    'performed_by'         => $performedBy ?: null,
                    'performer_name'       => $performerName,
                    'notes'                => $t['notes'] ?? null,
                    'created_at'           => $now,
                ]);

                $this->db->transComplete();
                if ($this->db->transStatus() === false) {
                    throw new \RuntimeException('transaction failed');
                }

                $summary['promoted']++;
                $summary['promoted_ids'][] = $sid;
                $summary['details'][] = ['student_id' => $sid, 'name' => $this->studentName($tenantId, $sid), 'result' => 'ok', 'reason' => ucfirst($action) . 'd'];
            } catch (\Throwable $e) {
                $this->db->transRollback();
                log_message('error', 'promotion failed for student ' . $sid . ': ' . $e->getMessage());
                $summary['failed']++;
                $summary['details'][] = ['student_id' => $sid, 'name' => $this->studentName($tenantId, $sid), 'result' => 'fail', 'reason' => 'A system error occurred'];
            }
        }

        $this->afterPromotion($tenantId, $action, $t, $summary, $performedBy, $performerName);
        return $summary;
    }

    // ── Notifications + audit ────────────────────────────────────────────

    private function afterPromotion(int $tenantId, string $action, array $t, array $summary, int $performedBy, string $performerName): void
    {
        if ($summary['promoted'] === 0 && $summary['failed'] === 0) {
            return; // nothing happened
        }

        $targetName = '';
        if (self::needsTarget($action) && ! empty($t['target_class_id'])) {
            $c = $this->db->table('nato_classes')->select('name')->where('id', (int) $t['target_class_id'])->get()->getRowArray();
            $targetName = $c['name'] ?? '';
        }
        $verb = ucfirst($action) . 'd';

        // Audit (who/when/source/target/affected).
        AuditModel::record('students_promoted', [
            'tenant_id'   => $tenantId,
            'user_id'     => $performedBy ?: null,
            'entity_type' => 'nato_enrollments',
            'entity_id'   => (int) ($t['target_class_id'] ?? $t['source_class_id'] ?? 0),
            'description' => sprintf('%s %d student(s) from class #%s%s (%d skipped, %d failed)',
                $verb, $summary['promoted'], $t['source_class_id'] ?? '?',
                $targetName ? " into {$targetName}" : '', $summary['skipped'], $summary['failed']),
        ]);

        if ($summary['promoted'] === 0) {
            return;
        }
        $notif = new NotificationModel();

        // Students affected (if their portal notifications matter).
        $notif->pushBulkStudents($summary['promoted_ids'], [
            'tenant_id' => $tenantId, 'type' => 'enrollment',
            'title'     => $targetName ? "You've been {$verb} to {$targetName}" : "Your enrolment was {$verb}",
            'body'      => 'Your school updated your class enrolment.',
            'link'      => 'student/classes', 'icon' => 'ri-arrow-up-circle-line',
        ]);

        // Target class teacher.
        if (self::needsTarget($action) && ! empty($t['target_class_id'])) {
            $teacher = $this->db->table('nato_classes')->select('teacher_id')
                ->where('id', (int) $t['target_class_id'])->get()->getRowArray();
            if (! empty($teacher['teacher_id'])) {
                $notif->push([
                    'tenant_id' => $tenantId, 'user_id' => (int) $teacher['teacher_id'], 'type' => 'enrollment',
                    'title'     => "{$summary['promoted']} student(s) {$verb} into {$targetName}",
                    'body'      => 'New students joined your class.',
                    'link'      => 'teacher/classes', 'icon' => 'ri-group-line',
                ]);
            }
        }

        // School admins / staff.
        $admins = $this->db->table('nato_users')->select('id')
            ->where('tenant_id', $tenantId)->whereIn('role', ['school_admin', 'staff'])
            ->where('archived_at IS NULL', null, false)->get()->getResultArray();
        $notif->pushBulk(array_column($admins, 'id'), [
            'tenant_id' => $tenantId, 'type' => 'enrollment',
            'title'     => "{$summary['promoted']} student(s) {$verb}",
            'body'      => ($performerName ?: 'A staff member') . ' completed a promotion' . ($targetName ? " into {$targetName}" : '') . '.',
            'link'      => 'admin/promotions/history', 'icon' => 'ri-arrow-up-circle-line',
        ]);
    }

    // ── History + reports ────────────────────────────────────────────────

    /** Chronological promotion history for a student (Student 360). */
    public function historyForStudent(int $studentId): array
    {
        return $this->db->table('nato_enrollment_promotions p')
            ->select('p.*,
                      ss.name AS source_semester, sc.name AS source_class,
                      ts.name AS target_semester, tc.name AS target_class')
            ->join('nato_semesters ss', 'ss.id = p.source_semester_id', 'left')
            ->join('nato_classes  sc', 'sc.id = p.source_class_id', 'left')
            ->join('nato_semesters ts', 'ts.id = p.target_semester_id', 'left')
            ->join('nato_classes  tc', 'tc.id = p.target_class_id', 'left')
            ->where('p.student_id', $studentId)
            ->orderBy('p.created_at', 'ASC')->get()->getResultArray();
    }

    /**
     * Promotion report for a tenant, filterable by action + date range.
     *
     * @return array<int,array<string,mixed>>
     */
    public function report(int $tenantId, array $filters = []): array
    {
        $b = $this->db->table('nato_enrollment_promotions p')
            ->select('p.*, CONCAT(s.first_name," ",s.last_name) AS student_name, s.student_code AS uid,
                      ss.name AS source_semester, sc.name AS source_class,
                      ts.name AS target_semester, tc.name AS target_class')
            ->join('nato_students s', 's.id = p.student_id', 'left')
            ->join('nato_semesters ss', 'ss.id = p.source_semester_id', 'left')
            ->join('nato_classes  sc', 'sc.id = p.source_class_id', 'left')
            ->join('nato_semesters ts', 'ts.id = p.target_semester_id', 'left')
            ->join('nato_classes  tc', 'tc.id = p.target_class_id', 'left')
            ->where('p.tenant_id', $tenantId);

        if (! empty($filters['action']) && in_array($filters['action'], self::ACTIONS, true)) {
            $b->where('p.action', $filters['action']);
        }
        if (! empty($filters['from'])) { $b->where('p.created_at >=', $filters['from'] . ' 00:00:00'); }
        if (! empty($filters['to']))   { $b->where('p.created_at <=', $filters['to'] . ' 23:59:59'); }
        if (! empty($filters['semester_id'])) {
            $b->groupStart()->where('p.source_semester_id', (int) $filters['semester_id'])
              ->orWhere('p.target_semester_id', (int) $filters['semester_id'])->groupEnd();
        }

        return $b->orderBy('p.created_at', 'DESC')->limit((int) ($filters['limit'] ?? 500))->get()->getResultArray();
    }

    /** Action counts for the report header. */
    public function reportCounts(int $tenantId): array
    {
        $out = array_fill_keys(self::ACTIONS, 0);
        foreach ($this->db->table('nato_enrollment_promotions')
            ->select('action, COUNT(*) AS n')->where('tenant_id', $tenantId)
            ->groupBy('action')->get()->getResultArray() as $r) {
            $out[$r['action']] = (int) $r['n'];
        }
        return $out;
    }

    // ── Small helpers ────────────────────────────────────────────────────

    private function activeSource(int $tenantId, int $studentId, int $sourceClassId): ?array
    {
        return $this->db->table('nato_enrollments')
            ->where('tenant_id', $tenantId)->where('student_id', $studentId)
            ->where('class_id', $sourceClassId)->where('status', 'active')
            ->get()->getRowArray() ?: null;
    }

    private function alreadyActive(int $studentId, int $targetClassId): bool
    {
        return $this->db->table('nato_enrollments')
            ->where('student_id', $studentId)->where('class_id', $targetClassId)
            ->where('status', 'active')->countAllResults() > 0;
    }

    private function studentName(int $tenantId, int $studentId): string
    {
        $r = $this->db->table('nato_students')->select('first_name, last_name')
            ->where('id', $studentId)->where('tenant_id', $tenantId)->get()->getRowArray();
        return $r ? trim($r['first_name'] . ' ' . $r['last_name']) : ('Student #' . $studentId);
    }
}
