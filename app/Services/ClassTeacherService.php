<?php

namespace App\Services;

/**
 * ClassTeacherService — V5.4.000 multi-instructor class roster.
 *
 * One place that owns nato_class_teachers, so the pivot and the legacy
 * nato_classes.teacher_id mirror can never drift apart.
 *
 * WHY THE MIRROR EXISTS: roughly 25 queries join
 * `nato_users t ON t.id = c.teacher_id` (student lists, attendance, BI,
 * analytics, dashboards, enrolments, reports) and three authorisation gates
 * read it — TeacherModel::teachesStudent(), Teacher\Attendance and
 * QrAttendance. Writing the Class Lead back to that column keeps every one of
 * them working unchanged, so this feature is additive rather than a 25-file
 * rewrite. Drop the mirror only if all of those are migrated first.
 */
class ClassTeacherService
{
    public const ROLES = ['lead', 'teacher', 'assistant'];

    public const ROLE_LABEL = [
        'lead'      => 'Class Lead',
        'teacher'   => 'Teacher / Instructor',
        'assistant' => 'Assistant Teacher',
    ];

    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * V5.7.000 — SQL condition "user $userId teaches class alias $alias".
     *
     * True for EVERY member of the class team (lead, teacher, assistant), not just
     * the lead mirrored into nato_classes.teacher_id — so a class with several
     * instructors shows up in each instructor's portal. teacher_id is kept in the
     * OR as a safety net for any class saved before the team table existed.
     *
     * The user id is cast to int, so the fragment is safe to inline.
     */
    public static function teachesSql(int $userId, string $alias = 'c'): string
    {
        $alias = preg_replace('/[^a-z0-9_]/i', '', $alias) ?: 'c';
        return "({$alias}.teacher_id = {$userId} OR EXISTS (SELECT 1 FROM nato_class_teachers ctx"
             . " WHERE ctx.class_id = {$alias}.id AND ctx.user_id = {$userId}))";
    }

    /** V5.7.000 — is this user on the class team (any role)? */
    public function isOnTeam(int $classId, int $userId): bool
    {
        if ($classId < 1 || $userId < 1) {
            return false;
        }
        return $this->db->table('nato_classes c')
            ->where('c.id', $classId)
            ->where(self::teachesSql($userId), null, false)
            ->countAllResults() > 0;
    }

    /** Roster for one class, lead first. Tenant-scoped. */
    public function forClass(int $classId, int $tenantId): array
    {
        if ($classId < 1) {
            return [];
        }
        return $this->db->table('nato_class_teachers ct')
            ->select("ct.id, ct.user_id, ct.role,
                      TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) AS name,
                      u.email, u.phone, u.avatar, u.designation, u.role AS user_role")
            ->join('nato_users u', 'u.id = ct.user_id')
            ->where('ct.class_id', $classId)
            ->where('ct.tenant_id', $tenantId)
            ->orderBy("FIELD(ct.role,'lead','teacher','assistant')", '', false)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }

    /** Rosters for many classes at once — one query, no N+1. */
    public function forClasses(array $classIds, int $tenantId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $classIds))));
        if (!$ids) {
            return [];
        }
        $rows = $this->db->table('nato_class_teachers ct')
            ->select("ct.class_id, ct.user_id, ct.role,
                      TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) AS name")
            ->join('nato_users u', 'u.id = ct.user_id')
            ->whereIn('ct.class_id', $ids)
            ->where('ct.tenant_id', $tenantId)
            ->orderBy("FIELD(ct.role,'lead','teacher','assistant')", '', false)
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['class_id']][] = $r;
        }
        return $out;
    }

    /**
     * Replace a class's roster.
     *
     * $assignments = [ ['user_id' => 5], … ]  — roles are derived, not passed
     *
     * Every user is re-validated against the tenant here — the caller's list
     * comes from a form, so ids are never trusted. Anything that is not an
     * active instructor of this tenant is dropped silently rather than
     * half-applied. At most ONE lead survives; extra leads are demoted to
     * 'teacher' so the rule cannot be broken by a crafted POST.
     *
     * @return array{ok:bool, msg?:string, lead_id:?int, count:int}
     */
    public function sync(int $classId, int $tenantId, array $assignments): array
    {
        $class = $this->db->table('nato_classes')
            ->where('id', $classId)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$class) {
            return ['ok' => false, 'msg' => 'Class not found.', 'lead_id' => null, 'count' => 0];
        }

        // Whitelist: active staff of THIS tenant, each with the role their own
        // record implies. V5.4.001 — any 'role' the caller passed is IGNORED;
        // the class form no longer asks for one, and trusting a posted role
        // would be a second role system layered on the staff record.
        $valid = [];
        foreach ($this->assignable($tenantId) as $r) {
            $valid[(int) $r['id']] = $r['class_role'];
        }

        $clean = [];
        $leadSeen = false;
        foreach ($assignments as $a) {
            $uid = (int) ($a['user_id'] ?? 0);
            if ($uid < 1 || !isset($valid[$uid]) || isset($clean[$uid])) {
                continue;                       // unknown, foreign tenant, or duplicate
            }
            $role = $valid[$uid];               // derived, not posted
            if ($role === 'lead') {
                if ($leadSeen) {
                    // Two designated Class Leaders on one class: the first keeps
                    // the title, the rest fall back to their base permission
                    // level so the one-lead rule still holds.
                    $role = 'assistant';
                } else {
                    $leadSeen = true;
                }
            }
            $clean[$uid] = $role;
        }

        $leadId = null;
        foreach ($clean as $uid => $role) {
            if ($role === 'lead') { $leadId = $uid; break; }
        }
        // No designated Class Leader on this class → the first staff member fills
        // the legacy nato_classes.teacher_id mirror, WITHOUT being relabelled as
        // lead. Their displayed role stays whatever their staff record says; the
        // mirror only exists so the ~25 legacy teacher_id queries and the three
        // permission gates keep resolving to a real person.
        if ($leadId === null && $clean) {
            $leadId = (int) array_key_first($clean);
        }

        $this->db->transStart();

        $this->db->table('nato_class_teachers')
            ->where('class_id', $classId)->where('tenant_id', $tenantId)->delete();

        if ($clean) {
            $now  = date('Y-m-d H:i:s');
            $rows = [];
            foreach ($clean as $uid => $role) {
                $rows[] = [
                    'tenant_id' => $tenantId, 'class_id' => $classId,
                    'user_id'   => $uid,      'role'     => $role,
                    'created_at' => $now,
                ];
            }
            $this->db->table('nato_class_teachers')->insertBatch($rows);
        }

        // Keep the legacy column in step — this is what every existing query
        // and every teacher-permission check still reads.
        $this->db->table('nato_classes')->where('id', $classId)
            ->update(['teacher_id' => $leadId]);

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return ['ok' => false, 'msg' => 'Could not save the instructors.', 'lead_id' => null, 'count' => 0];
        }
        return ['ok' => true, 'lead_id' => $leadId, 'count' => count($clean)];
    }

    /**
     * V5.7.016 — add ONE person to a class team (teacher profile → Assign class).
     * Built on sync(), so every roster rule (tenant whitelist, derived role,
     * one-lead rule, teacher_id mirror) applies unchanged.
     *
     * @return array{ok:bool, msg:string, lead_id?:?int}
     */
    public function addMember(int $classId, int $tenantId, int $userId): array
    {
        if (!isset($this->assignableIds($tenantId)[$userId])) {
            return ['ok' => false, 'msg' => 'Only active staff of this school can be assigned to a class.'];
        }
        $ids = $this->currentIds($classId, $tenantId);
        if ($ids === null) {
            return ['ok' => false, 'msg' => 'Class not found.'];
        }
        if (in_array($userId, $ids, true)) {
            return ['ok' => false, 'msg' => 'Already on this class.'];
        }
        $ids[] = $userId;
        $r = $this->sync($classId, $tenantId, $this->fromRequest($ids));
        return ['ok' => $r['ok'], 'msg' => $r['msg'] ?? '', 'lead_id' => $r['lead_id'] ?? null];
    }

    /**
     * V5.7.016 — take ONE person off a class team (teacher profile → Remove).
     * The class, its students, attendance and invoices are untouched. If they
     * were the lead, sync() picks the next team member (or leaves no teacher).
     *
     * @return array{ok:bool, msg:string, lead_id?:?int}
     */
    public function removeMember(int $classId, int $tenantId, int $userId): array
    {
        $ids = $this->currentIds($classId, $tenantId);
        if ($ids === null) {
            return ['ok' => false, 'msg' => 'Class not found.'];
        }
        if (!in_array($userId, $ids, true)) {
            return ['ok' => false, 'msg' => 'Not on this class.'];
        }
        $rest = array_values(array_filter($ids, fn ($id) => $id !== $userId));
        $r = $this->sync($classId, $tenantId, $this->fromRequest($rest));
        return ['ok' => $r['ok'], 'msg' => $r['msg'] ?? '', 'lead_id' => $r['lead_id'] ?? null];
    }

    /**
     * Current team ids, legacy lead (nato_classes.teacher_id) FIRST so sync()
     * keeps them as the mirror when nobody is a designated Class Leader. A class
     * saved before the team table existed contributes its teacher_id. Null when
     * the class is not this tenant's.
     */
    private function currentIds(int $classId, int $tenantId): ?array
    {
        $class = $this->db->table('nato_classes')->select('id, teacher_id')
            ->where('id', $classId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$class) {
            return null;
        }
        $ids  = array_map('intval', array_column($this->forClass($classId, $tenantId), 'user_id'));
        $lead = (int) ($class['teacher_id'] ?? 0);
        if ($lead > 0) {
            $ids = array_values(array_diff($ids, [$lead]));
            array_unshift($ids, $lead);
        }
        return array_values(array_unique($ids));
    }

    /**
     * V5.4.001 — the class role is DERIVED from the staff member's own record,
     * never chosen again on the class form.
     *
     * Reuses what Admin\Teachers already stores (see resolveRole() there):
     * a Class Leader is role='asst_teacher' + designation='Class Leader' — a job
     * title on top of assistant-teacher permissions. Nothing about how staff
     * roles are created changes here; this only reads them.
     */
    public function deriveRole(?string $userRole, ?string $designation): string
    {
        if (trim((string) $designation) === 'Class Leader') {
            return 'lead';
        }
        if ($userRole === 'asst_teacher') {
            return 'assistant';
        }
        return 'teacher';
    }

    /** Everyone assignable in this tenant, with the role their record implies. */
    public function assignable(int $tenantId): array
    {
        $rows = $this->db->table('nato_users')
            ->select("id, TRIM(CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,''))) AS name,
                      role, designation")
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->whereIn('role', ['teacher', 'asst_teacher', 'school_admin', 'affiliate_admin', 'staff'])
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['class_role']  = $this->deriveRole($r['role'], $r['designation']);
            $r['role_label']  = self::ROLE_LABEL[$r['class_role']];
        }
        return $rows;
    }

    /** id => name for everyone assignable as an instructor in this tenant. */
    public function assignableIds(int $tenantId): array
    {
        $out = [];
        foreach ($this->assignable($tenantId) as $r) {
            $out[(int) $r['id']] = $r['name'];
        }
        return $out;
    }

    /**
     * Read the roster a form posted, in a shape sync() accepts.
     * Roles arrive keyed by user id, so order in the DOM is irrelevant.
     */
    public function fromRequest(?array $userIds, ?array $roles = null): array
    {
        $out = [];
        foreach ((array) $userIds as $uid) {
            $uid = (int) $uid;
            if ($uid < 1) continue;
            $out[] = ['user_id' => $uid];   // role is derived in sync()
        }
        return $out;
    }
}
