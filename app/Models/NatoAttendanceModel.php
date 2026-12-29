<?php

namespace App\Models;

use CodeIgniter\Model;

class NatoAttendanceModel extends Model
{
    protected $table         = 'nato_attendance';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'student_id', 'class_id', 'enrollment_id',
        'attended_date', 'status', 'note', 'created_at',
        'marked_by', 'marked_at',   // V5.8.500 — SQL 83
    ];

    /**
     * V5.8.500 — the signed-in staff user (nato_users.id) recording attendance,
     * or null for anything that is not a staff session (student / parent portals,
     * CLI / scheduled jobs). marked_by is a foreign key to nato_users, so a
     * student-account or parent-account id must never land in it.
     */
    public static function currentMarker(): ?int
    {
        if (is_cli()) {
            return null;
        }
        $role = (string) session()->get('user_role');
        $uid  = (int) session()->get('user_id');
        return ($uid > 0 && $role !== '' && ! in_array($role, ['student', 'parent'], true)) ? $uid : null;
    }

    /**
     * V5.9.101 (S1) — a strict calendar date: exactly YYYY-MM-DD and a real day
     * (2026-02-30 is refused). Returns the date, or null for anything else, so
     * callers can reject it before it reaches a query.
     */
    public static function validDate($date): ?string
    {
        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        $dt = \DateTime::createFromFormat('!Y-m-d', $date);
        return ($dt !== false && $dt->format('Y-m-d') === $date) ? $date : null;
    }

    // ── Bulk mark / upsert for one class + date ──────────────────────────
    // $records = [['student_id'=>1,'status'=>'present','note'=>''],...]
    // Any 'enrollment_id' in $records is ignored (V5.9.101, S3).

    /**
     * Save attendance for one class session.
     *
     * V5.9.101 (S2/S3): only students with an ACTIVE enrollment in this class AND
     * this tenant are written; every other submitted id is skipped. The
     * enrollment_id stored is the verified server-side one, never the browser's.
     *
     * V5.9.102 (T1): the whole session is ONE transaction — all records are saved
     * or none (an error rolls everything back and is re-thrown).
     * V5.9.102 (T2): the class row is locked (SELECT … FOR UPDATE) first, so two
     * people saving the same class queue one after the other instead of racing;
     * existing rows are read with a locking (current) read; and the insert is
     * `ON DUPLICATE KEY UPDATE id = id`, so a row another writer (e.g. the
     * Calendar drawer) created in between is re-read and updated, never a 500.
     * V5.9.102 (B4): a record WITHOUT a 'note' key keeps the existing note
     * (new rows get NULL); a record with 'note' => … sets it, as before.
     *
     * @return array{saved:int, skipped:list<int>, created:list<int>, changed:list<array{student_id:int, status:string, note:?string, old_status:?string}>}
     *         saved   = records written or confirmed unchanged
     *         skipped = submitted student ids that are not on this class's active roster
     *         created = student ids whose record was created now
     *         changed = records created now or whose status changed (old_status null = created)
     * @throws \InvalidArgumentException for a date that is not a strict YYYY-MM-DD
     */
    public function bulkMark(int $tenantId, int $classId, string $date, array $records, ?int $markedBy = null): array
    {
        if (self::validDate($date) === null) {
            throw new \InvalidArgumentException('Invalid attendance date.');
        }
        $markedBy ??= self::currentMarker();
        $now        = date('Y-m-d H:i:s');
        $result     = ['saved' => 0, 'skipped' => [], 'created' => [], 'changed' => []];

        $this->db->transBegin();
        try {
            // T2 — serialise saves of this class session. Any other attendance
            // INSERT for this class also waits here (its foreign-key check needs a
            // shared lock on the same class row), so nothing can slip in between
            // our read and our write.
            $this->db->query('SELECT id FROM nato_classes WHERE id = ? AND tenant_id = ? FOR UPDATE', [$classId, $tenantId]);

            // The class's active roster, scoped to the tenant: student_id => enrollment id.
            $roster = [];
            foreach ($this->db->table('nato_enrollments')->select('id, student_id')
                         ->where('class_id', $classId)->where('tenant_id', $tenantId)->where('status', 'active')
                         ->get()->getResultArray() as $e) {
                $roster[(int) $e['student_id']] = (int) $e['id'];
            }

            foreach ($records as $r) {
                $studentId = (int) ($r['student_id'] ?? 0);
                $status    = $r['status'] ?? null;
                $keepNote  = ! array_key_exists('note', $r);      // B4 — no note supplied
                $note      = $keepNote ? null : $r['note'];

                if (!in_array($status, ['present', 'absent', 'late', 'excused'], true)) continue;
                if (!isset($roster[$studentId])) {          // forged, other tenant, or not enrolled
                    $result['skipped'][] = $studentId;
                    continue;
                }
                $enrollmentId = $roster[$studentId];

                $existing = $this->lockedRow($classId, $studentId, $date);
                if (! $existing) {
                    $this->db->query(
                        'INSERT INTO nato_attendance
                            (tenant_id, student_id, class_id, enrollment_id, attended_date, status, note, created_at, marked_by, marked_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE id = id',
                        [$tenantId, $studentId, $classId, $enrollmentId, $date, $status, $note, $now, $markedBy, $now]
                    );
                    if ($this->db->affectedRows() === 1) {
                        $result['created'][] = $studentId;
                        $result['changed'][] = ['student_id' => $studentId, 'status' => $status, 'note' => $note, 'old_status' => null];
                        $result['saved']++;
                        continue;
                    }
                    // Someone else created it a moment ago — treat it as an update.
                    $insertError = (string) ($this->db->error()['message'] ?? '');
                    $existing    = $this->lockedRow($classId, $studentId, $date);
                    if (! $existing) {   // the insert itself failed (inside a transaction CI returns false, it doesn't throw)
                        throw new \RuntimeException('Attendance could not be saved: ' . ($insertError !== '' ? $insertError : 'insert failed'));
                    }
                }

                if ($keepNote) {
                    $note = $existing['note'];
                }
                $upd = ['status' => $status, 'note' => $note];
                // V5.8.500 — credit the marker only when something actually changed,
                // so re-saving an untouched roster keeps who really marked it.
                if ($existing['status'] !== $status || (string) $existing['note'] !== (string) $note) {
                    $upd['marked_by'] = $markedBy;
                    $upd['marked_at'] = $now;
                }
                $this->db->table('nato_attendance')
                    ->where('id', $existing['id'])
                    ->update($upd);
                if ($existing['status'] !== $status) {
                    $result['changed'][] = ['student_id' => $studentId, 'status' => $status, 'note' => $note, 'old_status' => $existing['status']];
                }
                $result['saved']++;
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Attendance could not be saved.');
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
        return $result;
    }

    /** V5.9.102 — one attendance row, read with a row lock (latest committed data). */
    private function lockedRow(int $classId, int $studentId, string $date): ?array
    {
        return $this->db->query(
            'SELECT id, status, note FROM nato_attendance
              WHERE class_id = ? AND student_id = ? AND attended_date = ? FOR UPDATE',
            [$classId, $studentId, $date]
        )->getRowArray();
    }

    // ── Single record upsert ─────────────────────────────────────────────

    /**
     * One student's record for one class session (QR check-in, bulk operations).
     * $enrollmentId is ignored (V5.9.101, S3). V5.9.102 (B4): $note = null keeps
     * the existing note. Returns bulkMark()'s result.
     */
    public function upsert(int $tenantId, int $studentId, int $classId, ?int $enrollmentId, string $date, string $status, ?string $note = null): array
    {
        $record = ['student_id' => $studentId, 'status' => $status];
        if ($note !== null) {
            $record['note'] = $note;
        }
        return $this->bulkMark($tenantId, $classId, $date, [$record]);
    }

    /**
     * V5.8.500 — who recorded attendance for one class session: one row per
     * person (null id = recorded before SQL 83 / by a non-staff path), latest first.
     *
     * @return list<array{user_id:?int, name:string, records:int, last_at:?string}>
     */
    public function markersFor(int $classId, int $tenantId, string $date): array
    {
        $rows = $this->db->query(
            "SELECT a.marked_by AS user_id, COUNT(*) AS records, MAX(a.marked_at) AS last_at, MAX(u.role) AS role,
                    TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) AS name
               FROM nato_attendance a
               LEFT JOIN nato_users u ON u.id = a.marked_by
              WHERE a.class_id = ? AND a.tenant_id = ? AND a.attended_date = ?
              GROUP BY a.marked_by, u.first_name, u.last_name
              ORDER BY (a.marked_by IS NULL), MAX(a.marked_at) DESC",
            [$classId, $tenantId, $date]
        )->getResultArray();
        foreach ($rows as &$r) {
            $r['user_id'] = $r['user_id'] !== null ? (int) $r['user_id'] : null;
            $r['records'] = (int) $r['records'];
            $r['name']    = $r['user_id'] === null ? 'Not recorded' : ($r['name'] !== '' ? $r['name'] : 'User #' . $r['user_id']);
            if ($r['user_id'] !== null && ! in_array($r['role'], ['teacher', 'asst_teacher', null, ''], true)) {
                $r['name'] .= ' (' . (\App\Services\AttendanceComplianceService::ROLE_LABEL[$r['role']] ?? ucfirst((string) $r['role'])) . ')';
            }
        }
        return $rows;
    }

    // ── Get enrolled students for a class with today's status pre-filled ─

    public function getClassRoster(int $classId, int $tenantId, string $date): array
    {
        // V5.9.101 (S1) — strict date + escaped literal; never interpolate raw input.
        if (self::validDate($date) === null) {
            return [];
        }
        $students = $this->db->table('nato_enrollments e')
            ->select('e.id AS enrollment_id, e.student_id,
                      CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.photo AS avatar, u.student_code AS uid,
                      a.id AS att_id, a.status AS att_status, a.note AS att_note')
            ->join('nato_students u', 'u.id = e.student_id', 'left')
            ->join('nato_attendance a',
                   'a.student_id = e.student_id AND a.class_id = e.class_id AND a.attended_date = ' . $this->db->escape($date),
                   'left', false)
            ->where('e.class_id', $classId)
            ->where('e.tenant_id', $tenantId)
            ->where('e.status', 'active')
            ->orderBy('u.first_name', 'ASC')
            ->get()->getResultArray();

        return $students;
    }

    // ── Attendance for a class, grouped by date (for admin report) ────────

    public function getClassReport(int $classId, int $tenantId, int $month, int $year): array
    {
        return $this->db->table('nato_attendance a')
            ->select('a.id, a.attended_date, a.status, a.note,
                      CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.student_code AS uid, u.photo AS avatar')
            ->join('nato_students u', 'u.id = a.student_id', 'left')
            ->where('a.class_id', $classId)
            ->where('a.tenant_id', $tenantId)
            ->where('MONTH(a.attended_date)', $month)
            ->where('YEAR(a.attended_date)', $year)
            ->orderBy('a.attended_date', 'DESC')
            ->orderBy('u.first_name', 'ASC')
            ->get()->getResultArray();
    }

    // ── Date list for a class (distinct attendance dates taken) ──────────

    public function getMarkedDates(int $classId): array
    {
        $rows = $this->db->table('nato_attendance')
            ->select('attended_date, COUNT(DISTINCT student_id) AS count')
            ->where('class_id', $classId)
            ->groupBy('attended_date')
            ->orderBy('attended_date', 'DESC')
            ->limit(60)
            ->get()->getResultArray();
        return $rows;
    }

    // ── Stats for a class in a month ─────────────────────────────────────

    public function getClassStats(int $classId, int $month, int $year): array
    {
        $row = $this->db->query("
            SELECT
                SUM(status = 'present')  AS present,
                SUM(status = 'absent')   AS absent,
                SUM(status = 'late')     AS late,
                SUM(status = 'excused')  AS excused,
                COUNT(*)                 AS total,
                COUNT(DISTINCT attended_date) AS days_marked
            FROM nato_attendance
            WHERE class_id = ?
              AND MONTH(attended_date) = ?
              AND YEAR(attended_date)  = ?
        ", [$classId, $month, $year])->getRowArray();

        return $row ?? ['present'=>0,'absent'=>0,'late'=>0,'excused'=>0,'total'=>0,'days_marked'=>0];
    }

    /** Attendance counts for ONE class on ONE date (for the date-based list). */
    public function getDateStats(int $classId, string $date): array
    {
        $r = $this->db->table('nato_attendance')
            ->select("COUNT(*) AS marked,
                      SUM(status='present') AS present, SUM(status='absent') AS absent,
                      SUM(status='late')    AS late,    SUM(status='excused') AS excused")
            ->where('class_id', $classId)->where('attended_date', $date)
            ->get()->getRowArray();
        return [
            'marked'  => (int) ($r['marked']  ?? 0), 'present' => (int) ($r['present'] ?? 0),
            'absent'  => (int) ($r['absent']  ?? 0), 'late'    => (int) ($r['late']    ?? 0),
            'excused' => (int) ($r['excused'] ?? 0),
        ];
    }

    // ── Student monthly summary (already used by StudentModel) ───────────

    public function getStudentSummary(int $studentId, int $month, int $year): array
    {
        $rows = $this->db->table('nato_attendance')
            ->select('status, COUNT(*) AS cnt')
            ->where('student_id', $studentId)
            ->where('MONTH(attended_date)', $month)
            ->where('YEAR(attended_date)', $year)
            ->groupBy('status')
            ->get()->getResultArray();

        $summary = ['present'=>0,'absent'=>0,'late'=>0,'excused'=>0,'total'=>0];
        foreach ($rows as $r) {
            $summary[$r['status']] = (int)$r['cnt'];
            $summary['total'] += (int)$r['cnt'];
        }
        return $summary;
    }

    // ── Delete single record (admin correction) ───────────────────────────

    public function deleteRecord(int $id, int $tenantId): bool
    {
        $row = $this->db->table('nato_attendance')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$row) return false;
        $this->db->table('nato_attendance')->where('id', $id)->delete();
        return true;
    }

    // ════════════════════════════════════════════════════════════════════
    // ABSENCE TRACKER METHODS (Step 20)
    // ════════════════════════════════════════════════════════════════════

    // ── Students marked absent TODAY ─────────────────────────────────────

    public function getAbsentToday(int $tenantId, string $date = ''): array
    {
        $date = $date ?: date('Y-m-d');

        return $this->db->table('nato_attendance a')
            ->select('a.id AS att_id, a.attended_date, a.class_id, a.status, a.note,
                      u.id AS student_id, CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.photo AS avatar, u.student_code AS uid, u.phone AS student_phone,
                      u.parent_name, u.parent_phone, u.parent_email,
                      c.name AS class_name,
                      CONCAT(t.first_name," ",t.last_name) AS teacher_name,
                      (SELECT notified_at FROM nato_absence_notifications n
                       WHERE n.student_id=u.id AND n.class_id=a.class_id
                         AND n.absence_date=a.attended_date ORDER BY n.id DESC LIMIT 1) AS last_notified')
            ->join('nato_students u', 'u.id = a.student_id',  'left')
            ->join('nato_classes c',        'c.id = a.class_id',    'left')
            ->join('nato_users t',          't.id = c.teacher_id',  'left')
            ->where('a.tenant_id', $tenantId)
            ->where('a.attended_date', $date)
            ->whereIn('a.status', ['absent', 'late'])
            ->orderBy('a.status', 'DESC')
            ->orderBy('u.first_name', 'ASC')
            ->get()->getResultArray();
    }

    // ── Students with N or more consecutive absences ──────────────────────

    public function getConsecutiveAbsences(int $tenantId, int $threshold = 3): array
    {
        // Get each student's recent attendance sorted by date
        $rows = $this->db->query("
            SELECT
                a.student_id, a.class_id, a.attended_date, a.status,
                CONCAT(u.first_name,' ',u.last_name) AS student_name,
                u.photo AS avatar, u.student_code AS uid,
                u.parent_name, u.parent_phone, u.parent_email,
                c.name AS class_name
            FROM nato_attendance a
            JOIN nato_students u ON u.id = a.student_id
            LEFT JOIN nato_classes c ON c.id = a.class_id
            WHERE a.tenant_id = ?
              AND a.attended_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ORDER BY a.student_id, a.class_id, a.attended_date DESC
        ", [$tenantId])->getResultArray();

        // Group by student+class and count consecutive absences from most recent
        $streaks = [];
        $current = null;
        $streak  = 0;

        foreach ($rows as $r) {
            $key = $r['student_id'] . '_' . $r['class_id'];

            if ($current !== $key) {
                $current = $key;
                $streak  = 0;
                $closed  = false;
            }
            if ($closed) {
                continue;   // the current (most recent) streak already ended
            }

            // MetricRules: late counts as attended (breaks a streak); excused is
            // left out entirely (neither extends nor breaks it).
            if ($r['status'] === 'excused') {
                continue;
            }
            if ($r['status'] === 'absent') {
                $streak++;
                if ($streak === 1) {
                    // first absence in streak — save reference row
                    $streaks[$key] = array_merge($r, ['streak' => 0, 'since' => $r['attended_date']]);
                }
                if (isset($streaks[$key])) {
                    $streaks[$key]['streak']++;
                    $streaks[$key]['since'] = $r['attended_date'];
                }
            } else {
                // Streak broken: rows run newest → oldest, so the run counted so
                // far IS the current streak — keep it, ignore older rows.
                $closed = true;
            }
        }

        return array_values(array_filter($streaks, fn($s) => $s['streak'] >= $threshold));
    }

    // ── At-risk students: attendance rate below threshold % ───────────────

    /**
     * Students whose attendance rate (MetricRules: late = attended, excused not
     * counted) is below MetricRules::AT_RISK_THRESHOLD over at least
     * AT_RISK_MIN_SESSIONS counted sessions in the last AT_RISK_WINDOW_DAYS days.
     * The defaults ARE the MetricRules constants; callers may still pass their own.
     */
    public function getAtRiskStudents(int $tenantId, int $minClasses = \App\Services\MetricRules::AT_RISK_MIN_SESSIONS, int $threshold = \App\Services\MetricRules::AT_RISK_THRESHOLD): array
    {
        [$sql, $params] = $this->atRiskSql($tenantId, $minClasses, $threshold);
        return $this->db->query($sql . ' ORDER BY rate ASC', $params)->getResultArray();
    }

    /** Uncapped number of at-risk students — the same query as getAtRiskStudents(). */
    public function countAtRiskStudents(int $tenantId): int
    {
        [$sql, $params] = $this->atRiskSql($tenantId, \App\Services\MetricRules::AT_RISK_MIN_SESSIONS, \App\Services\MetricRules::AT_RISK_THRESHOLD);
        return (int) ($this->db->query("SELECT COUNT(*) AS n FROM ({$sql}) x", $params)->getRow()->n ?? 0);
    }

    /** @return array{0:string,1:array} the one at-risk query (no ORDER BY) */
    private function atRiskSql(int $tenantId, int $minClasses, int $threshold): array
    {
        $R   = \App\Services\MetricRules::class;
        $sql = "
            SELECT
                a.student_id,
                CONCAT(u.first_name,' ',u.last_name) AS student_name,
                u.photo AS avatar, u.student_code AS uid,
                u.parent_name, u.parent_phone, u.parent_email,
                " . $R::countedSql('a.status') . " AS total,
                SUM(a.status = 'present')         AS present,
                SUM(a.status = 'absent')          AS absent,
                SUM(a.status = 'late')            AS late,
                SUM(a.status = 'excused')         AS excused,
                " . $R::rateSql('a.status') . " AS rate
            FROM nato_attendance a
            JOIN nato_students u ON u.id = a.student_id
            WHERE a.tenant_id = ?
              AND a.attended_date >= DATE_SUB(CURDATE(), INTERVAL " . (int) $R::AT_RISK_WINDOW_DAYS . " DAY)
            GROUP BY a.student_id
            HAVING total >= ? AND rate < ?";
        return [$sql, [$tenantId, $minClasses, $threshold]];
    }

    // ── Full absence history for one student ─────────────────────────────

    public function getStudentAbsenceHistory(int $studentId, int $tenantId, int $limit = 30): array
    {
        return $this->db->table('nato_attendance a')
            ->select('a.id, a.attended_date, a.status, a.note,
                      c.name AS class_name,
                      CONCAT(t.first_name," ",t.last_name) AS teacher_name,
                      n.notified_at, n.method AS notify_method')
            ->join('nato_classes c',  'c.id = a.class_id',   'left')
            ->join('nato_users t',    't.id = c.teacher_id', 'left')
            ->join('nato_absence_notifications n',
                   'n.student_id = a.student_id AND n.class_id = a.class_id AND n.absence_date = a.attended_date',
                   'left')
            ->where('a.student_id', $studentId)
            ->where('a.tenant_id', $tenantId)
            ->whereIn('a.status', ['absent', 'late'])
            ->orderBy('a.attended_date', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    // ── Monthly absence summary per student (for overview table) ──────────

    public function getMonthlyAbsenceSummary(int $tenantId, int $month, int $year): array
    {
        return $this->db->query("
            SELECT
                a.student_id,
                CONCAT(u.first_name,' ',u.last_name) AS student_name,
                u.photo AS avatar, u.student_code AS uid,
                u.parent_name, u.parent_phone, u.parent_email,
                SUM(a.status = 'absent') AS absences,
                SUM(a.status = 'late')   AS lates,
                COUNT(*)                 AS total,
                " . \App\Services\MetricRules::rateSql('a.status') . " AS rate
            FROM nato_attendance a
            JOIN nato_students u ON u.id = a.student_id
            WHERE a.tenant_id = ?
              AND MONTH(a.attended_date) = ?
              AND YEAR(a.attended_date)  = ?
            GROUP BY a.student_id
            HAVING absences > 0 OR lates > 0
            ORDER BY absences DESC, lates DESC
        ", [$tenantId, $month, $year])->getResultArray();
    }

    // ── Log a parent notification ────────────────────────────────────────

    public function logNotification(int $tenantId, int $studentId, ?int $classId, string $date, int $notifiedBy, string $method, ?string $message): int
    {
        $this->db->table('nato_absence_notifications')->insert([
            'tenant_id'   => $tenantId,
            'student_id'  => $studentId,
            'class_id'    => $classId,
            'absence_date'=> $date,
            'notified_by' => $notifiedBy,
            'method'      => $method,
            'message'     => $message,
            'notified_at' => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insertID();
    }

    // ── Get notification history for a student ───────────────────────────

    public function getNotificationHistory(int $studentId, int $tenantId): array
    {
        return $this->db->table('nato_absence_notifications n')
            ->select('n.*, CONCAT(u.first_name," ",u.last_name) AS notified_by_name, c.name AS class_name')
            ->join('nato_users u', 'u.id = n.notified_by', 'left')
            ->join('nato_classes c', 'c.id = n.class_id',  'left')
            ->where('n.student_id', $studentId)
            ->where('n.tenant_id', $tenantId)
            ->orderBy('n.notified_at', 'DESC')
            ->limit(20)
            ->get()->getResultArray();
    }
}
