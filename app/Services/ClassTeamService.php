<?php

namespace App\Services;

/**
 * V5.9.603 — the teaching TEAM of a class (lead + co-teachers + assistants,
 * nato_class_teachers), with a session substitute when a date is given.
 * One rule for every page that names a class's teachers: Attendance (day page +
 * roster), the dashboard's Today's Schedule and the Classes page. Same lead rule as
 * AttendanceComplianceService: nato_classes.teacher_id is always the lead.
 */
class ClassTeamService
{
    /**
     * class id → list of [id, name, role (lead|teacher|assistant|substitute), user_role].
     * A teacher_change / makeup override with a teacher ON $date puts that substitute in
     * the lead's place for the session. Pass $date = null for today.
     */
    /**
     * The standing team (lead + nato_class_teachers), no session substitute — for
     * pages that list classes rather than one day's sessions (Classes page).
     */
    public function members(int $tenantId, array $classes): array
    {
        return $this->forDate($tenantId, $classes, null, false);
    }

    public function forDate(int $tenantId, array $classes, ?string $date = null, bool $sessionSubs = true): array
    {
        $ids = array_values(array_filter(array_map(static fn ($c) => (int) ($c['id'] ?? 0), $classes)));
        if (! $ids) {
            return [];
        }
        $db = \Config\Database::connect();
        $date ??= date('Y-m-d');

        $team = [];
        foreach ($classes as $c) {
            $lead = (int) ($c['teacher_id'] ?? 0);
            $team[(int) $c['id']] = $lead > 0 ? [$lead => 'lead'] : [];
        }
        foreach ($db->table('nato_class_teachers')->select('class_id, user_id, role')
                    ->where('tenant_id', $tenantId)->whereIn('class_id', $ids)
                    ->orderBy("FIELD(role, 'lead', 'teacher', 'assistant')", '', false)->orderBy('id')
                    ->get()->getResultArray() as $r) {
            $cid = (int) $r['class_id'];
            $uid = (int) $r['user_id'];
            if ($uid > 0 && ! isset($team[$cid][$uid])) {
                $team[$cid][$uid] = (string) $r['role'];
            }
        }

        // substitute for this one session
        foreach (! $sessionSubs ? [] : $db->table('nato_class_session_overrides')->select('class_id, original_date, makeup_date, action, override_teacher_id')
                    ->where('tenant_id', $tenantId)->where('status', 'active')->whereIn('class_id', $ids)
                    ->where('override_teacher_id >', 0)
                    ->groupStart()
                        ->groupStart()->where('action', 'teacher_change')->where('original_date', $date)->groupEnd()
                        ->orGroupStart()->whereIn('action', ['rescheduled', 'makeup_extra'])->where('makeup_date', $date)->groupEnd()
                    ->groupEnd()
                    ->get()->getResultArray() as $o) {
            $cid  = (int) $o['class_id'];
            $sub  = (int) $o['override_teacher_id'];
            $rest = $team[$cid] ?? [];
            foreach ($rest as $uid => $role) {
                if ($role === 'lead' || $uid === $sub) {
                    unset($rest[$uid]);
                }
            }
            $team[$cid] = [$sub => 'substitute'] + $rest;
        }

        $uids = [];
        foreach ($team as $t) {
            $uids = array_merge($uids, array_keys($t));
        }
        $users = [];
        if ($uids) {
            foreach ($db->table('nato_users')
                        ->select("id, role, archived_at, TRIM(CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,''))) AS name")
                        ->where('tenant_id', $tenantId)->whereIn('id', array_values(array_unique($uids)))
                        ->get()->getResultArray() as $u) {
                $users[(int) $u['id']] = $u;
            }
        }
        $roleLbl = \App\Services\AttendanceComplianceService::ROLE_LABEL;

        $out = [];
        foreach ($team as $cid => $members) {
            foreach ($members as $uid => $role) {
                $u     = $users[$uid] ?? null;
                if ($u === null) {
                    continue;                                   // another tenant's / deleted user: never shown
                }
                $name  = $u['name'] !== '' ? $u['name'] : 'User #' . $uid;
                $urole = (string) $u['role'];
                if (! in_array($urole, ['teacher', 'asst_teacher', ''], true)) {
                    $name .= ' (' . ($roleLbl[$urole] ?? ucfirst($urole)) . ')';
                }
                if ($u['archived_at']) {
                    $name .= ' (archived)';
                }
                $out[$cid][] = ['id' => $uid, 'name' => $name, 'role' => $role, 'user_role' => $urole];
            }
        }
        return $out;
    }

}
