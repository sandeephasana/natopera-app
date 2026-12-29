<?php

namespace App\Services;

use App\Models\AuditModel;

/**
 * V5.7.007 — permanently delete a teacher / assistant teacher.
 *
 * impact()  → what the delete would touch (classes they are on, with the
 *             colleague who would take over as lead), shown in the confirm
 *             dialog before anything happens.
 * delete()  → one transaction:
 *   1. classes they LEAD: the next team member (lead › teacher › assistant)
 *      becomes lead (nato_classes.teacher_id mirrors it); no one left → the
 *      class is left without a teacher (teacher_id NULL), never deleted.
 *   2. removed from every class team, substitute slot, event team/checklist.
 *   3. their search-index rows and tour state go; they leave conversations.
 *   4. the nato_users row is deleted (FKs: profiles/tokens/notifications
 *      cascade; notes/reviews/session notes keep their rows with NULL author).
 *   History is kept: attendance, payments they recorded, messages, audit log.
 */
class TeacherDeletionService
{
    public const TEACHER_ROLES = ['teacher', 'asst_teacher'];
    private const ROLE_RANK    = ['lead' => 0, 'teacher' => 1, 'assistant' => 2];

    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct(private int $tenantId)
    {
        $this->db = \Config\Database::connect();
    }

    /** The teacher row (tenant + role scoped) or null. */
    public function teacher(int $userId): ?array
    {
        $row = $this->db->table('nato_users')
            ->select('id, first_name, last_name, email, role, designation, status')
            ->where('id', $userId)->where('tenant_id', $this->tenantId)
            ->whereIn('role', self::TEACHER_ROLES)
            ->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Classes the teacher is on, with their role there, the student count and —
     * for classes they lead — who would take over.
     */
    public function impact(int $userId): array
    {
        $teacher = $this->teacher($userId);
        if (! $teacher) {
            return ['teacher' => null, 'classes' => []];
        }

        $rows = $this->db->query(
            'SELECT c.id, c.name, c.status, c.teacher_id,
                    ct.role AS team_role,
                    (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id AND e.status = "active") AS students
               FROM nato_classes c
          LEFT JOIN nato_class_teachers ct ON ct.class_id = c.id AND ct.user_id = ?
              WHERE c.tenant_id = ?
                AND (c.teacher_id = ? OR ct.id IS NOT NULL)
           ORDER BY c.status = "active" DESC, c.name ASC',
            [$userId, $this->tenantId, $userId]
        )->getResultArray();

        $classes = [];
        foreach ($rows as $r) {
            $isLead    = (int) $r['teacher_id'] === $userId;
            $successor = $isLead ? $this->successor((int) $r['id'], $userId) : null;
            $classes[] = [
                'id'        => (int) $r['id'],
                'name'      => (string) $r['name'],
                'status'    => (string) $r['status'],
                'role'      => $isLead ? 'lead' : ($r['team_role'] ?: 'teacher'),
                'students'  => (int) $r['students'],
                'successor' => $successor ? trim($successor['first_name'] . ' ' . $successor['last_name']) : null,
            ];
        }

        return ['teacher' => $teacher, 'classes' => $classes];
    }

    /**
     * Delete the teacher. $confirmClasses must be true when they are still on a
     * class — the UI only sends it after the admin agreed to remove them.
     *
     * @return array{ok:bool, message:string}
     */
    public function delete(int $userId, int $actorId, bool $confirmClasses): array
    {
        if ($userId === $actorId) {
            return ['ok' => false, 'message' => 'You cannot delete your own account.'];
        }
        $impact  = $this->impact($userId);
        $teacher = $impact['teacher'];
        if (! $teacher) {
            return ['ok' => false, 'message' => 'Teacher not found.'];
        }
        $classes = $impact['classes'];
        if ($classes && ! $confirmClasses) {
            return ['ok' => false, 'message' => 'This teacher is still assigned to classes. Confirm removing them from those classes first.'];
        }

        $name = trim($teacher['first_name'] . ' ' . $teacher['last_name']);
        $this->db->transStart();

        // 1. hand over the classes they lead
        $handover = [];
        foreach ($classes as $c) {
            if ($c['role'] !== 'lead') {
                continue;
            }
            $next = $this->successor($c['id'], $userId);
            $this->db->table('nato_classes')->where('id', $c['id'])->where('tenant_id', $this->tenantId)
                ->update(['teacher_id' => $next ? (int) $next['user_id'] : null]);
            if ($next) {
                $this->db->table('nato_class_teachers')
                    ->where('class_id', $c['id'])->where('user_id', (int) $next['user_id'])
                    ->update(['role' => 'lead']);
            }
            $handover[] = $c['name'] . ' → ' . ($next ? trim($next['first_name'] . ' ' . $next['last_name']) : 'no teacher');
        }

        // 2. off every team / substitute / event slot
        $this->db->table('nato_class_teachers')->where('tenant_id', $this->tenantId)->where('user_id', $userId)->delete();
        $this->db->query(
            'UPDATE nato_class_session_overrides o JOIN nato_classes c ON c.id = o.class_id
                SET o.override_teacher_id = NULL
              WHERE c.tenant_id = ? AND o.override_teacher_id = ?', [$this->tenantId, $userId]);
        $this->db->query(
            'UPDATE nato_event_team t JOIN nato_events e ON e.id = t.event_id
                SET t.user_id = NULL
              WHERE e.tenant_id = ? AND t.user_id = ?', [$this->tenantId, $userId]);
        $this->db->query(
            'UPDATE nato_event_checklist k JOIN nato_events e ON e.id = k.event_id
                SET k.assigned_to = NULL
              WHERE e.tenant_id = ? AND k.assigned_to = ?', [$this->tenantId, $userId]);

        // 3. search, tours, conversations
        $this->db->table('nato_search_index')->where('tenant_id', $this->tenantId)
            ->groupStart()->groupStart()->where('entity_type', 'teacher')->where('entity_id', $userId)->groupEnd()
            ->orWhere('owner_id', $userId)->groupEnd()->delete();
        $this->db->table('nato_help_tour_seen')->where('user_id', $userId)->delete();
        $this->db->table('nato_conversation_participants')
            ->where('participant_type', 'user')->where('participant_id', $userId)->where('left_at IS NULL', null, false)
            ->update(['left_at' => date('Y-m-d H:i:s')]);

        // 4. the account itself
        $this->db->table('nato_users')->where('id', $userId)->where('tenant_id', $this->tenantId)
            ->whereIn('role', self::TEACHER_ROLES)->delete();

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            return ['ok' => false, 'message' => 'Could not delete the teacher. Nothing was changed — please try again.'];
        }

        $desc = 'Deleted teacher ' . $name . ($teacher['email'] ? ' (' . $teacher['email'] . ')' : '') . '.';
        if ($classes) {
            $desc .= ' Removed from ' . count($classes) . ' class' . (count($classes) === 1 ? '' : 'es') . '.';
        }
        if ($handover) {
            $desc .= ' Lead handed over: ' . implode('; ', $handover) . '.';
        }
        AuditModel::record('teacher_deleted', ['entity_type' => 'teacher', 'entity_id' => $userId, 'description' => $desc]);

        return ['ok' => true, 'message' => $name . ' was deleted' . ($classes ? ' and removed from ' . count($classes) . ' class' . (count($classes) === 1 ? '' : 'es') : '') . '.'];
    }

    /** Next team member to lead a class (lead › teacher › assistant, oldest first). */
    private function successor(int $classId, int $excludeUserId): ?array
    {
        $rows = $this->db->table('nato_class_teachers ct')
            ->select('ct.user_id, ct.role, u.first_name, u.last_name')
            ->join('nato_users u', 'u.id = ct.user_id')
            ->where('ct.class_id', $classId)->where('ct.user_id !=', $excludeUserId)
            ->where('u.status', 'active')->where('u.archived_at IS NULL', null, false)
            ->orderBy('ct.id', 'ASC')->get()->getResultArray();
        if (! $rows) {
            return null;
        }
        usort($rows, fn ($a, $b) => (self::ROLE_RANK[$a['role']] ?? 9) <=> (self::ROLE_RANK[$b['role']] ?? 9));

        return $rows[0];
    }
}
