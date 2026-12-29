<?php

namespace App\Services;

/**
 * AttendanceComplianceService — V5.8.400 "is attendance actually being taken?"
 *
 * READ-ONLY. For a semester (or every non-archived semester), works out every
 * class session that should have happened up to NOW and whether attendance was
 * recorded for it, then rolls that up per class and per teacher.
 *
 * A session is "due" when:
 *   - the date is one of the class's schedule days,
 *   - it falls inside the class term AND the semester term,
 *   - it is not after today (today counts only once the class start time passed),
 *   - it has no active 'cancelled' / 'missed' override (those never needed marking),
 * plus every active makeup / rescheduled date inside that window.
 *
 * A session is "marked" when nato_attendance has at least one row for that
 * class + date. Any date that has attendance but no scheduled session (an extra
 * class someone marked) is counted as a marked session too, so nothing marked
 * is ever lost from the totals.
 *
 * The responsible teachers of a session are the class TEAM (V5.9.600): the lead
 * (nato_classes.teacher_id) plus every co-teacher and assistant in
 * nato_class_teachers — all of them can mark attendance. A 'teacher_change'
 * substitute takes the lead's place for that date. The class figures count each
 * session once; each teacher's figures count every session of every class they
 * are on, so per-teacher numbers overlap by design.
 * V5.8.500 — the person who MARKED a session is nato_attendance.marked_by of
 * its most recently changed record (SQL 83). Records saved before that column
 * existed, and not recoverable from the audit log, count as "not recorded".
 *
 * V5.9.000 — attendance_rate follows MetricRules (late = attended, excused not
 * counted; null when nothing counts). The dashboard Attendance Summary card reads
 * statusTotals() (same class scope, same rows), so the two always agree.
 * present_pct is kept as an alias of attendance_rate for older consumers.
 */
class AttendanceComplianceService
{
    private const DAY_KEYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    private \CodeIgniter\Database\BaseConnection $db;

    /** @var array<int,string> user id → nato_users.role, filled by userNames() */
    private array $roles = [];

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * @return array{totals: array, classes: list<array>, teachers: list<array>, markers: list<array>, empty: list<array>, asOf: string}
     */
    public function build(int $tenantId, ?int $semesterId): array
    {
        $today = date('Y-m-d');
        $now   = date('H:i:s');

        $classes = $this->classes($tenantId, $semesterId);
        $ids     = array_map(static fn ($c) => (int) $c['id'], $classes);

        $overrides = $ids ? $this->overrides($tenantId, $ids) : [];
        $marks     = $ids ? $this->marks($tenantId, $ids, $today) : [];
        $teams     = $ids ? $this->teams($tenantId, $classes) : [];
        $markerIds = [];
        foreach ($marks as $byDate) {
            foreach ($byDate as $m) {
                if ($m['marked_by']) {
                    $markerIds[] = $m['marked_by'];
                }
            }
        }
        foreach ($teams as $team) {
            foreach ($team as $uid => $_) {
                $markerIds[] = $uid;
            }
        }
        $users     = $this->userNames($tenantId, $classes, $overrides, $markerIds);
        $markers   = [];   // marker id (0 = not recorded) → tallies

        $classRows = [];
        $teachers  = [];
        $empty     = [];

        foreach ($classes as $c) {
            $cid  = (int) $c['id'];
            $lead = (int) $c['teacher_id'];
            // V5.9.600 — the class TEAM (lead + co-teachers + assistants, nato_class_teachers):
            // every member can mark attendance, so every member is responsible for the session.
            $team = $teams[$cid] ?? [];                    // user id => lead|teacher|assistant
            $base = array_keys($team) ?: [0];              // 0 = no teacher assigned
            // a substitute takes the LEAD's place for that one session; the rest of the team stays
            $withSub = static function (int $sub) use ($base, $lead): array {
                if ($sub <= 0) {
                    return $base;
                }
                $set = array_values(array_filter($base, static fn ($u) => $u !== $lead && $u !== 0));
                return array_values(array_unique(array_merge([$sub], $set)));
            };

            // window = class term ∩ semester term, capped at today
            $from = max(array_filter([$c['start_date'], $c['sem_start']]) ?: ['']);
            $to   = min(array_filter([$c['end_date'], $c['sem_end'], $today]));

            // date => responsible teacher ids
            $due  = [];
            $subs = [];                                    // date => substitute id
            if ($from !== '' && $from <= $to) {
                foreach ($this->occurrences((string) $c['schedule_day'], $from, $to) as $d) {
                    $due[$d] = $base;
                }
            }

            $cancelled = 0;
            foreach ($overrides[$cid] ?? [] as $o) {
                $orig = (string) ($o['original_date'] ?? '');
                switch ($o['action']) {
                    case 'cancelled':
                    case 'missed':
                        if (isset($due[$orig])) {
                            unset($due[$orig]);
                            $cancelled++;
                        }
                        break;
                    case 'rescheduled':
                    case 'makeup_extra':
                        unset($due[$orig]);
                        $md = (string) ($o['makeup_date'] ?? '');
                        if ($md !== '' && $from !== '' && $md >= $from && $md <= $to) {
                            $due[$md] = $withSub((int) $o['override_teacher_id']);
                            if ((int) $o['override_teacher_id'] > 0) {
                                $subs[$md] = (int) $o['override_teacher_id'];
                            }
                        }
                        break;
                    case 'teacher_change':
                        if (isset($due[$orig]) && (int) $o['override_teacher_id'] > 0) {
                            $due[$orig]  = $withSub((int) $o['override_teacher_id']);
                            $subs[$orig] = (int) $o['override_teacher_id'];
                        }
                        break;
                }
            }

            // today's session only counts once the class has started
            if (isset($due[$today]) && ! empty($c['start_time']) && $now < (string) $c['start_time']) {
                unset($due[$today]);
            }

            // a marked date with no scheduled session still happened — count it
            $classMarks = $marks[$cid] ?? [];
            foreach ($classMarks as $d => $_) {
                if (! isset($due[$d])) {
                    $due[$d] = $base;
                }
            }

            if (! $classMarks && (int) $c['enrolled'] === 0) {
                // no students and nothing ever marked: there is no roster to mark,
                // so it is listed separately instead of counting as a gap
                $empty[] = ['id' => $cid, 'name' => $c['name']];
                continue;
            }

            krsort($due);
            $rec = ['records' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
            $missing      = [];
            $markedN      = 0;
            $lastMarked   = null;
            $lastMarkedBy = null;
            $lastMarkedId = null;
            foreach ($due as $d => $resp) {
                $isMarked = isset($classMarks[$d]);
                $who      = $isMarked ? $classMarks[$d]['marked_by'] : null;

                // ── the class (counted once per session) ──
                if ($isMarked) {
                    $markedN++;
                    if ($lastMarked === null) {
                        $lastMarked   = $d;
                        $lastMarkedBy = $who ? $this->who($who, $users) : 'not recorded';
                        $lastMarkedId = $who ?: 0;
                    }
                    foreach ($rec as $k => $_) {
                        $rec[$k] += $classMarks[$d][$k];
                    }
                    $mk = $who ?: 0;
                    $markers[$mk] ??= ['id' => $mk, 'name' => $mk ? ($users[$mk] ?? 'User #' . $mk) : 'Not recorded',
                                       'role' => $mk ? ($this->roles[$mk] ?? '') : '', 'sessions' => 0,
                                       'own' => 0, 'covering' => 0, 'classes' => [], 'last_at' => null];
                    $markers[$mk]['sessions']++;
                    // "own" = the marker is on this session's responsible team
                    $markers[$mk][$mk && in_array($mk, $resp, true) ? 'own' : 'covering']++;
                    $markers[$mk]['classes'][$cid] = true;
                    $at = $classMarks[$d]['marked_at'];
                    if ($at && ($markers[$mk]['last_at'] === null || $at > $markers[$mk]['last_at'])) {
                        $markers[$mk]['last_at'] = $at;
                    }
                } else {
                    $missing[] = $d;
                }

                // ── every responsible team member (a session counts for each of them) ──
                foreach ($resp as $tid) {
                    $tid = (int) $tid;
                    if (! isset($teachers[$tid])) {
                        $teachers[$tid] = [
                            // non-teacher accounts carry their role ("Jane Smith (School Admin)")
                            'id' => $tid, 'name' => $tid ? $this->who($tid, $users) : 'No teacher assigned',
                            'role' => $tid ? ($this->roles[$tid] ?? '') : '',
                            'classes' => [], 'due' => 0, 'marked' => 0, 'missing' => [],
                            'records' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0,
                            'by_self' => 0, 'by_other' => 0, 'by_unknown' => 0, 'others' => [],
                        ];
                    }
                    $cRole = ($subs[$d] ?? 0) === $tid && ! isset($team[$tid]) ? 'substitute' : ($team[$tid] ?? 'lead');
                    $teachers[$tid]['classes'][$cid] ??= ['id' => $cid, 'name' => $c['name'], 'role' => $cRole,
                                                         'schedule' => $this->scheduleLabel((string) $c['schedule_day'], $c['start_time'] ?? null),
                                                         'due' => 0, 'marked' => 0];
                    $teachers[$tid]['classes'][$cid]['due']++;
                    $teachers[$tid]['due']++;
                    if ($isMarked) {
                        $teachers[$tid]['classes'][$cid]['marked']++;
                        $teachers[$tid]['marked']++;
                        if (! $who) {
                            $teachers[$tid]['by_unknown']++;
                        } elseif ($who === $tid) {
                            $teachers[$tid]['by_self']++;
                        } else {
                            $teachers[$tid]['by_other']++;
                            $teachers[$tid]['others'][$who] = $this->who($who, $users);
                        }
                        $teachers[$tid]['records'] += $classMarks[$d]['records'];
                        foreach (['present', 'late', 'absent', 'excused'] as $k) {
                            $teachers[$tid][$k] += $classMarks[$d][$k];
                        }
                    } else {
                        $teachers[$tid]['missing'][] = ['date' => $d, 'class_id' => $cid, 'class' => $c['name']];
                    }
                }
            }

            $teamRows = [];
            foreach ($team as $uid => $role) {
                $teamRows[] = ['id' => $uid, 'name' => $this->who($uid, $users), 'role' => $role, 'user_role' => $this->roles[$uid] ?? ''];
            }

            $dueN = count($due);
            $classRows[] = [
                'id'           => $cid,
                'name'         => $c['name'],
                'semester'     => $c['semester_name'],
                'schedule'     => $this->scheduleLabel((string) $c['schedule_day'], $c['start_time'] ?? null),
                'teacher_id'   => $lead,
                'teacher'      => $users[$lead] ?? ($teamRows[0]['name'] ?? 'No teacher assigned'),
                'team'         => $teamRows,                  // V5.9.600 — lead first, then teachers, then assistants
                'last_marked_by_id' => $lastMarkedId,
                'enrolled'     => (int) $c['enrolled'],
                'due'          => $dueN,
                'marked'       => $markedN,
                'missing'      => $missing,
                'cancelled'    => $cancelled,
                'pct'          => $dueN > 0 ? round($markedN / $dueN * 100, 1) : null,
                'attendance_rate' => ($cRate = MetricRules::attendanceRate($rec['present'], $rec['late'], $rec['absent'], $rec['excused'])),
                'present_pct'  => $cRate,
                'last_marked'  => $lastMarked,
                'last_marked_by' => $lastMarkedBy,
            ] + $rec;
        }

        $teacherRows = [];
        $roleOrder = ['lead' => 0, 'teacher' => 1, 'substitute' => 2, 'assistant' => 3];
        foreach ($teachers as $t) {
            $t['class_count'] = count($t['classes']);
            $t['others']      = array_values($t['others']);
            // V5.9.600 — the classes this person is on, with their role in each
            $list = array_values($t['classes']);
            foreach ($list as &$cl) {
                $cl['pct'] = $cl['due'] > 0 ? round($cl['marked'] / $cl['due'] * 100, 1) : null;
            }
            unset($cl);
            usort($list, static fn ($a, $b) => [$roleOrder[$a['role']] ?? 9, $a['pct'] ?? 101] <=> [$roleOrder[$b['role']] ?? 9, $b['pct'] ?? 101]);
            $t['class_list']  = $list;
            $t['role_counts'] = array_count_values(array_column($list, 'role'));
            unset($t['classes']);
            usort($t['missing'], static fn ($a, $b) => strcmp($b['date'], $a['date']));
            $t['pct']         = $t['due'] > 0 ? round($t['marked'] / $t['due'] * 100, 1) : null;
            $t['attendance_rate'] = MetricRules::attendanceRate($t['present'], $t['late'], $t['absent'], $t['excused']);
            $t['present_pct']     = $t['attendance_rate'];
            $teacherRows[]    = $t;
        }

        // worst first: lowest marking %, then most sessions missing
        $worst = static fn ($a, $b) => [($a['pct'] ?? 101), -count($a['missing'])] <=> [($b['pct'] ?? 101), -count($b['missing'])];
        usort($classRows, $worst);
        usort($teacherRows, $worst);

        $tot = ['due' => 0, 'marked' => 0, 'records' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0, 'cancelled' => 0];
        foreach ($classRows as $r) {
            foreach ($tot as $k => $_) {
                $tot[$k] += (int) $r[$k];
            }
        }
        $tot['missing']       = $tot['due'] - $tot['marked'];
        $tot['pct']           = $tot['due'] > 0 ? round($tot['marked'] / $tot['due'] * 100, 1) : null;
        $tot['attendance_rate'] = MetricRules::attendanceRate($tot['present'], $tot['late'], $tot['absent'], $tot['excused']);
        $tot['present_pct']   = $tot['attendance_rate'];
        $tot['classes']       = count($classRows);
        $tot['classes_full']  = count(array_filter($classRows, static fn ($r) => $r['due'] > 0 && ! $r['missing']));
        $tot['teachers']      = count(array_filter($teacherRows, static fn ($t) => $t['id'] > 0));
        $tot['teachers_full'] = count(array_filter($teacherRows, static fn ($t) => $t['id'] > 0 && $t['due'] > 0 && ! $t['missing']));

        // "Marked by": real people first (most sessions first), "not recorded" last
        foreach ($markers as &$m) {
            $m['class_count'] = count($m['classes']);
            unset($m['classes']);
        }
        unset($m);
        $markerRows = array_values($markers);
        usort($markerRows, static fn ($a, $b) => [$a['id'] === 0, -$a['sessions']] <=> [$b['id'] === 0, -$b['sessions']]);
        $tot['marked_unknown'] = $markers[0]['sessions'] ?? 0;

        return ['totals' => $tot, 'classes' => $classRows, 'teachers' => $teacherRows, 'markers' => $markerRows,
                'empty' => $empty, 'asOf' => $today];
    }

    /**
     * Attendance status totals over EXACTLY the rows build() counts: classes in
     * this service's scope (non-archived classes; for "all semesters" also
     * non-archived semesters) and dates up to today. One aggregate query — for the
     * dashboard Attendance Summary card, so its figures equal the Summary page's.
     *
     * @return array{present:int,absent:int,late:int,excused:int,records:int,attendance_rate:?float}
     */
    public function statusTotals(int $tenantId, ?int $semesterId): array
    {
        $ids = array_map(static fn ($c) => (int) $c['id'], $this->classes($tenantId, $semesterId));
        $row = $ids ? $this->db->table('nato_attendance')
            ->select("SUM(status='present') AS present, SUM(status='absent') AS absent,
                      SUM(status='late') AS late, SUM(status='excused') AS excused, COUNT(*) AS records", false)
            ->where('tenant_id', $tenantId)->whereIn('class_id', $ids)
            ->where('attended_date <=', date('Y-m-d'))
            ->get()->getRowArray() : [];
        $out = [];
        foreach (['present', 'absent', 'late', 'excused', 'records'] as $k) {
            $out[$k] = (int) ($row[$k] ?? 0);
        }
        $out['attendance_rate'] = MetricRules::attendanceRate($out['present'], $out['late'], $out['absent'], $out['excused']);
        return $out;
    }

    // ───────────────────────────── queries ─────────────────────────────

    private function classes(int $tenantId, ?int $semesterId): array
    {
        $sql = "SELECT c.id, c.name, c.teacher_id, c.schedule_day, c.start_time, c.start_date, c.end_date,
                       s.name AS semester_name, s.start_date AS sem_start, s.end_date AS sem_end,
                       (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id AND e.status = 'active') AS enrolled
                  FROM nato_classes c
                  JOIN nato_semesters s ON s.id = c.semester_id AND s.tenant_id = c.tenant_id
                 WHERE c.tenant_id = ?
                   AND c.archived_at IS NULL
                   AND c.status IN ('active','completed')";
        $params = [$tenantId];
        if ($semesterId) {
            $sql     .= ' AND c.semester_id = ?';
            $params[] = $semesterId;
        } else {
            $sql .= " AND s.status <> 'archived'";
        }
        return $this->db->query($sql . ' ORDER BY c.name', $params)->getResultArray();
    }

    /**
     * V5.9.600 — each class's teaching team from nato_class_teachers (the same table
     * ClassTeacherService::teachesSql() uses to let a teacher mark attendance),
     * ordered lead → teacher → assistant. nato_classes.teacher_id is always on the
     * team as lead, even for a class whose team rows were never created.
     *
     * @return array<int, array<int,string>> class id → [user id => lead|teacher|assistant]
     */
    private function teams(int $tenantId, array $classes): array
    {
        $ids  = array_map(static fn ($c) => (int) $c['id'], $classes);
        $rows = $this->db->table('nato_class_teachers')
            ->select('class_id, user_id, role')
            ->where('tenant_id', $tenantId)->whereIn('class_id', $ids)
            ->orderBy("FIELD(role, 'lead', 'teacher', 'assistant')", '', false)->orderBy('id')
            ->get()->getResultArray();
        $out = [];
        foreach ($classes as $c) {
            $lead = (int) $c['teacher_id'];
            $out[(int) $c['id']] = $lead > 0 ? [$lead => 'lead'] : [];
        }
        foreach ($rows as $r) {
            $cid = (int) $r['class_id'];
            $uid = (int) $r['user_id'];
            if ($uid > 0 && ! isset($out[$cid][$uid])) {
                $out[$cid][$uid] = (string) $r['role'];
            }
        }
        return $out;
    }

    /** @return array<int, list<array>> active overrides by class id */
    private function overrides(int $tenantId, array $classIds): array
    {
        $rows = $this->db->table('nato_class_session_overrides')
            ->select('class_id, original_date, action, makeup_date, override_teacher_id')
            ->where('tenant_id', $tenantId)->where('status', 'active')
            ->whereIn('class_id', $classIds)
            ->get()->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['class_id']][] = $r;
        }
        return $out;
    }

    /** @return array<int, array<string, array>> class id → date → status counts */
    private function marks(int $tenantId, array $classIds, string $today): array
    {
        $rows = $this->db->table('nato_attendance')
            ->select("class_id, attended_date AS d, COUNT(*) AS records,
                      SUM(status='present') AS present, SUM(status='late') AS late,
                      SUM(status='absent') AS absent, SUM(status='excused') AS excused,
                      SUBSTRING_INDEX(GROUP_CONCAT(marked_by ORDER BY marked_at DESC, id DESC), ',', 1) AS marked_by,
                      MAX(marked_at) AS marked_at", false)
            ->where('tenant_id', $tenantId)->whereIn('class_id', $classIds)
            ->where('attended_date <=', $today)
            ->groupBy('class_id, attended_date')
            ->get()->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['class_id']][$r['d']] = [
                'records' => (int) $r['records'], 'present' => (int) $r['present'], 'late' => (int) $r['late'],
                'absent'  => (int) $r['absent'],  'excused' => (int) $r['excused'],
                'marked_by' => $r['marked_by'] !== null && $r['marked_by'] !== '' ? (int) $r['marked_by'] : null,
                'marked_at' => $r['marked_at'],
            ];
        }
        return $out;
    }

    /** @return array<int,string> user id → display name (lead teachers + substitutes) */
    private function userNames(int $tenantId, array $classes, array $overrides, array $extra = []): array
    {
        $ids = array_merge(array_map(static fn ($c) => (int) $c['teacher_id'], $classes), $extra);
        foreach ($overrides as $list) {
            foreach ($list as $o) {
                $ids[] = (int) $o['override_teacher_id'];
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (! $ids) {
            return [];
        }
        $out = [];
        foreach ($this->db->table('nato_users')
            ->select("id, role, TRIM(CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,''))) AS name, archived_at")
            ->where('tenant_id', $tenantId)->whereIn('id', $ids)->get()->getResultArray() as $u) {
            $this->roles[(int) $u['id']] = (string) $u['role'];
            $out[(int) $u['id']] = ($u['name'] !== '' ? $u['name'] : 'User #' . $u['id']) . ($u['archived_at'] ? ' (archived)' : '');
        }
        return $out;
    }

    // ───────────────────────────── helpers ─────────────────────────────

    public const ROLE_LABEL = [
        'school_admin' => 'School Admin', 'staff' => 'Staff', 'teacher' => 'Teacher',
        'asst_teacher' => 'Assistant Teacher', 'affiliate_admin' => 'Affiliate Admin', 'super_admin' => 'Super Admin',
    ];

    /** Marker display name; non-teachers carry their role, since an admin can share a teacher's name. */
    private function who(int $id, array $users): string
    {
        $name = $users[$id] ?? 'User #' . $id;
        $role = $this->roles[$id] ?? '';
        return in_array($role, ['teacher', 'asst_teacher'], true) || $role === ''
            ? $name : $name . ' (' . (self::ROLE_LABEL[$role] ?? ucfirst($role)) . ')';
    }

    private function days(string $scheduleDay): array
    {
        return array_values(array_intersect(
            array_map('trim', explode(',', strtolower(str_replace(' ', '', $scheduleDay)))),
            self::DAY_KEYS
        ));
    }

    /** @return list<string> Y-m-d dates in [from, to] on the schedule days */
    private function occurrences(string $scheduleDay, string $from, string $to): array
    {
        $days = $this->days($scheduleDay);
        if (! $days) {
            return [];
        }
        $out = [];
        $d   = new \DateTime($from);
        $end = new \DateTime($to);
        for ($guard = 0; $d <= $end && $guard < 800; $guard++) {
            if (in_array(self::DAY_KEYS[(int) $d->format('w')], $days, true)) {
                $out[] = $d->format('Y-m-d');
            }
            $d->modify('+1 day');
        }
        return $out;
    }

    private function scheduleLabel(string $scheduleDay, ?string $startTime): string
    {
        $days = array_map('ucfirst', $this->days($scheduleDay));
        $time = $startTime ? date('g:i A', strtotime($startTime)) : '';
        return trim(implode(', ', $days) . ($time ? ' · ' . $time : ''));
    }
}
