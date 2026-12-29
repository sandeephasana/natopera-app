<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * NatoEventModel — Phase 9 Events Module (Steps 31 & 32)
 *
 * Primary table nato_events. Also manages the related planning tables used by
 * the Rangapravesam toolkit: performers, org team, checklist, budget, and the
 * event calendar.
 */
class NatoEventModel extends Model
{
    protected $table         = 'nato_events';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'name', 'type', 'description', 'venue',
        'event_date', 'start_time', 'end_time', 'banner_image',
        'status', 'created_by', 'created_at', 'updated_at',
    ];

    public const TYPES = [
        'rangapravesham' => 'Rangapravesam',
        'recital'        => 'Recital',
        'competition'    => 'Competition',
        'workshop'       => 'Workshop',
        'other'          => 'Other',
    ];

    public const STATUSES = ['planning', 'open', 'closed', 'completed', 'cancelled'];

    // ── Events list + counts ──────────────────────────────────────────────

    public function getEvents(int $tenantId, array $filters = []): array
    {
        $b = $this->db->table('nato_events e')
            ->select('e.*,
                      (SELECT COUNT(*) FROM nato_event_performers p WHERE p.event_id=e.id) AS performer_count,
                      (SELECT COUNT(*) FROM nato_event_team t WHERE t.event_id=e.id)       AS team_count,
                      (SELECT COUNT(*) FROM nato_event_checklist k WHERE k.event_id=e.id)  AS task_count,
                      (SELECT COUNT(*) FROM nato_event_checklist k WHERE k.event_id=e.id AND k.is_done=1) AS task_done')
            ->where('e.tenant_id', $tenantId)
            // E013 §3: archived events are hidden from the operational list.
            ->where('e.archived_at IS NULL', null, false);

        if (!empty($filters['status'])) $b->where('e.status', $filters['status']);
        if (!empty($filters['type']))   $b->where('e.type',   $filters['type']);
        if (!empty($filters['search'])) $b->like('e.name', $filters['search']);
        if (!empty($filters['upcoming'])) $b->where('e.event_date >=', date('Y-m-d'));

        return $b->orderBy('e.event_date', 'DESC')->get()->getResultArray();
    }

    public function getEvent(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_events e')
            ->select('e.*, CONCAT(u.first_name," ",u.last_name) AS created_by_name')
            ->join('nato_users u', 'u.id = e.created_by', 'left')
            ->where('e.id', $id)->where('e.tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function createEvent(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_events')->insert($data);
        $id = (int) $this->db->insertID();
        if ($id > 0) { \App\Services\SearchIndexService::index('event', $id); }
        return $id;
    }

    public function updateEvent(int $id, int $tenantId, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $ok = $this->db->table('nato_events')->where('id', $id)->where('tenant_id', $tenantId)->update($data);
        if ($ok) { \App\Services\SearchIndexService::index('event', $id); }
        return $ok;
    }

    public function deleteEvent(int $id, int $tenantId): bool
    {
        \App\Services\SearchIndexService::remove('event', $id);
        return $this->db->table('nato_events')->where('id', $id)->where('tenant_id', $tenantId)->delete();
    }

    // ── Performers (nato_event_performers) ────────────────────────────────

    public function getPerformers(int $eventId): array
    {
        return $this->db->table('nato_event_performers p')
            ->select('p.*, CONCAT(u.first_name," ",u.last_name) AS student_name')
            ->join('nato_students u', 'u.id = p.student_id', 'left')
            ->where('p.event_id', $eventId)
            ->orderBy('p.order_no IS NULL', 'ASC', false)
            ->orderBy('p.order_no', 'ASC')
            ->orderBy('p.id', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * V2.5.000 — Event Costumes. Read helpers only; the WRITE goes through
     * ProductIssueService::issue() exactly like the per-class assignment, so the
     * purchase/rental, invoice and deposit rules are never duplicated here.
     */

    /** Costume/product assignments issued FOR this event. Tenant-scoped. */
    public function costumesForEvent(int $eventId, int $tenantId): array
    {
        return $this->db->table('nato_product_assignments a')
            ->select('a.id, a.student_id, a.product_id, a.kind, a.quantity, a.issue_date,
                      a.expected_return_date, a.returned_date, a.status, a.amount, a.deposit,
                      a.order_id, a.notes,
                      CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.student_code AS student_uid,
                      p.name AS product_name, p.type AS product_type, p.category AS product_category,
                      p.digital_file AS product_digital_file')
            ->join('nato_students u', 'u.id = a.student_id', 'left')
            ->join('nato_products p', 'p.id = a.product_id', 'left')
            ->where('a.event_id', $eventId)
            ->where('a.tenant_id', $tenantId)
            ->orderBy('a.id', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * School resources offerable to an event: costumes, materials, audio and video.
     *
     * Any ACTIVE, non-archived product of THIS tenant. Audio and video used to be
     * excluded because the event screen could only issue physical items; they are
     * now issued as digital media (no stock, no return). Reference books stay out
     * unless the school explicitly typed them as a resource. Each row carries its
     * effective `resource_type` (App\Libraries\ResourceType) for grouping and for
     * the media-only issue rules.
     */
    public function costumeProducts(int $tenantId): array
    {
        $rows = $this->db->table('nato_products')
            ->select('id, name, type, kind, category, price, rental_fee, security_deposit, quantity, digital_file')
            ->where('tenant_id', $tenantId)
            ->where('status', 1)
            ->where('archived_at IS NULL', null, false)
            ->groupStart()
                ->whereIn('type', \App\Libraries\ResourceType::TYPES)
                ->orWhereNotIn('COALESCE(category, "")', self::NON_EVENT_CATEGORIES)
            ->groupEnd()
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['resource_type'] = \App\Libraries\ResourceType::of($r);
            $r['has_file']      = !empty($r['digital_file']);
            unset($r['digital_file']);   // never sent to the page
        }
        unset($r);

        return $rows;
    }

    /** Untyped products in these categories are not event resources. */
    public const NON_EVENT_CATEGORIES = ['Books'];

    /** @deprecated kept for callers outside this file; audio/video are now event resources. */
    public const NON_COSTUME_CATEGORIES = ['Books'];

    /**
     * Is this student a performer on this event? The event itself must already
     * have been resolved against the tenant by the caller — this only proves the
     * student→event link, which is what stops a forged student_id.
     */
    public function isEventPerformer(int $eventId, int $studentId): bool
    {
        return $this->db->table('nato_event_performers')
            ->where('event_id', $eventId)->where('student_id', $studentId)
            ->countAllResults() > 0;
    }

    /** One costume assignment, proven to belong to this event AND tenant. */
    public function eventCostume(int $assignmentId, int $eventId, int $tenantId): ?array
    {
        $row = $this->db->table('nato_product_assignments')
            ->where('id', $assignmentId)->where('event_id', $eventId)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function addPerformer(array $data): void
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_event_performers')->insert($data);
    }

    /**
     * V2.5.001 — filter a POSTed list of student ids down to the ones that really
     * belong to THIS tenant and are active. A forged id from another school
     * simply falls out of the array, so the caller can never write it.
     *
     * Same predicate getStudentsForSelect() uses to build the picker, so what the
     * admin can see and what the server will accept cannot drift apart.
     *
     * @param int[] $ids
     * @return int[]
     */
    public function validStudentIds(array $ids, int $tenantId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $rows = $this->db->table('nato_students')
            ->select('id')
            ->whereIn('id', $ids)
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'id'));
    }

    /**
     * Student ids already registered as performers on this event — used to skip
     * duplicates on a bulk add. Guest performers (student_id NULL) are excluded,
     * so they never block anything.
     *
     * @return int[]
     */
    public function performerStudentIds(int $eventId): array
    {
        $rows = $this->db->table('nato_event_performers')
            ->select('student_id')
            ->where('event_id', $eventId)
            ->where('student_id IS NOT NULL', null, false)
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'student_id'));
    }

    public function updatePerformer(int $id, int $eventId, array $data): void
    {
        $this->db->table('nato_event_performers')->where('id', $id)->where('event_id', $eventId)->update($data);
    }

    public function deletePerformer(int $id, int $eventId): void
    {
        $this->db->table('nato_event_performers')->where('id', $id)->where('event_id', $eventId)->delete();
    }

    // ── Org team (nato_event_team) ────────────────────────────────────────

    public function getTeam(int $eventId): array
    {
        return $this->db->table('nato_event_team t')
            ->select('t.*, CONCAT(u.first_name," ",u.last_name) AS user_name, u.role AS user_role')
            ->join('nato_users u', 'u.id = t.user_id', 'left')
            ->where('t.event_id', $eventId)
            ->orderBy('t.id', 'ASC')
            ->get()->getResultArray();
    }

    public function addTeamMember(array $data): void
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_event_team')->insert($data);
    }

    public function updateTeamMember(int $id, int $eventId, array $data): void
    {
        $this->db->table('nato_event_team')->where('id', $id)->where('event_id', $eventId)->update($data);
    }

    public function deleteTeamMember(int $id, int $eventId): void
    {
        $this->db->table('nato_event_team')->where('id', $id)->where('event_id', $eventId)->delete();
    }

    // ── Checklist (nato_event_checklist) ──────────────────────────────────

    public function getChecklist(int $eventId): array
    {
        return $this->db->table('nato_event_checklist k')
            ->select('k.*, CONCAT(u.first_name," ",u.last_name) AS assignee_name')
            ->join('nato_users u', 'u.id = k.assigned_to', 'left')
            ->where('k.event_id', $eventId)
            ->orderBy('k.is_done', 'ASC')
            ->orderBy('k.due_date IS NULL', 'ASC', false)
            ->orderBy('k.due_date', 'ASC')
            ->get()->getResultArray();
    }

    public function addTask(array $data): void
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_event_checklist')->insert($data);
    }

    public function updateTask(int $id, int $eventId, array $data): void
    {
        $this->db->table('nato_event_checklist')->where('id', $id)->where('event_id', $eventId)->update($data);
    }

    public function toggleTask(int $id, int $eventId): void
    {
        $t = $this->db->table('nato_event_checklist')->where('id', $id)->where('event_id', $eventId)->get()->getRowArray();
        if ($t) {
            $this->db->table('nato_event_checklist')->where('id', $id)->update(['is_done' => $t['is_done'] ? 0 : 1]);
        }
    }

    public function deleteTask(int $id, int $eventId): void
    {
        $this->db->table('nato_event_checklist')->where('id', $id)->where('event_id', $eventId)->delete();
    }

    // ── Budget (nato_event_budget) ────────────────────────────────────────

    public function getBudget(int $eventId): array
    {
        return $this->db->table('nato_event_budget')
            ->where('event_id', $eventId)
            ->orderBy('category', 'ASC')->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }

    public function getBudgetTotals(int $eventId): array
    {
        $row = $this->db->table('nato_event_budget')
            ->select('COALESCE(SUM(estimated),0) AS est, COALESCE(SUM(actual),0) AS act')
            ->where('event_id', $eventId)
            ->get()->getRowArray();
        return [
            'estimated' => (float) ($row['est'] ?? 0),
            'actual'    => (float) ($row['act'] ?? 0),
        ];
    }

    public function addBudgetItem(array $data): void
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_event_budget')->insert($data);
    }

    public function updateBudgetItem(int $id, int $eventId, array $data): void
    {
        $this->db->table('nato_event_budget')->where('id', $id)->where('event_id', $eventId)->update($data);
    }

    public function deleteBudgetItem(int $id, int $eventId): void
    {
        $this->db->table('nato_event_budget')->where('id', $id)->where('event_id', $eventId)->delete();
    }

    // ── Calendar feed (events + calendar entries) ─────────────────────────

    public function getCalendarItems(int $tenantId, string $monthStart, string $monthEnd): array
    {
        // Events with a date in range
        $events = $this->db->table('nato_events')
            ->select("id, name AS title, type, event_date AS date, start_time, status, 'event' AS kind")
            ->where('tenant_id', $tenantId)
            ->where('event_date >=', $monthStart)
            ->where('event_date <=', $monthEnd)
            ->where('event_date IS NOT NULL', null, false)
            ->get()->getResultArray();

        // Extra calendar entries (rehearsals etc.)
        $cal = $this->db->table('nato_event_calendar')
            ->select("id, title, NULL AS type, DATE(start_at) AS date, TIME(start_at) AS start_time, color AS status, 'calendar' AS kind")
            ->where('tenant_id', $tenantId)
            ->where('start_at >=', $monthStart . ' 00:00:00')
            ->where('start_at <=', $monthEnd . ' 23:59:59')
            ->get()->getResultArray();

        return array_merge($events, $cal);
    }

    public function addCalendarEntry(array $data): void
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_event_calendar')->insert($data);
    }

    // ── Dropdown helpers ──────────────────────────────────────────────────

    public function getStudentsForSelect(int $tenantId): array
    {
        return $this->db->table('nato_students')
            ->select('id, CONCAT(first_name," ",last_name) AS name')
            ->where('tenant_id', $tenantId)->where('status', 'active')
            ->orderBy('first_name', 'ASC')->get()->getResultArray();
    }

    public function getStaffForSelect(int $tenantId): array
    {
        return $this->db->table('nato_users')
            ->select('id, CONCAT(first_name," ",last_name) AS name, role')
            ->where('tenant_id', $tenantId)
            ->whereIn('role', ['school_admin', 'teacher', 'asst_teacher', 'staff'])
            ->where('status', 'active')
            ->orderBy('first_name', 'ASC')->get()->getResultArray();
    }

    // ── KPI stats ─────────────────────────────────────────────────────────

    public function getStats(int $tenantId): array
    {
        $db = $this->db;
        return [
            'total'     => $db->table('nato_events')->where('tenant_id', $tenantId)->countAllResults(),
            'upcoming'  => $db->table('nato_events')->where('tenant_id', $tenantId)
                              ->where('event_date >=', date('Y-m-d'))
                              ->whereIn('status', ['planning', 'open'])->countAllResults(),
            'completed' => $db->table('nato_events')->where('tenant_id', $tenantId)->where('status', 'completed')->countAllResults(),
            'rangapravesham' => $db->table('nato_events')->where('tenant_id', $tenantId)->where('type', 'rangapravesham')->countAllResults(),
        ];
    }
}
