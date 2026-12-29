<?php

namespace App\Models;

use App\Models\Database;
use PDOException;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class WorkPool
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── Active Work Pool list (Pending + Assigned + In Progress only) ─────────
    public function getActiveList(): array
    {
        $sql = "SELECT wp.*,
                       p.name  AS project_name,
                       e.empName AS assigned_emp_name,
                       e.profile_image AS assigned_emp_img
                FROM `work_pool` wp
                JOIN `epms_projects` p ON wp.project_id = p.id
                LEFT JOIN `pc_tbl_employee` e ON e.id = wp.assigned_employee_id
                WHERE wp.assignment_status IN ('pending','assigned','in_progress')
                  AND wp.status = 'active'
                ORDER BY p.name ASC, wp.title ASC";
        return $this->db->fetchAll($sql, []);
    }

    // ── Completed Work Pool tasks ─────────────────────────────────────────────
    public function getCompletedList(): array
    {
        $sql = "SELECT wp.*,
                       p.name  AS project_name,
                       e.empName AS assigned_emp_name
                FROM `work_pool` wp
                JOIN `epms_projects` p ON wp.project_id = p.id
                LEFT JOIN `pc_tbl_employee` e ON e.id = wp.assigned_employee_id
                WHERE wp.assignment_status = 'completed'
                ORDER BY wp.completed_date DESC";
        return $this->db->fetchAll($sql, []);
    }

    // ── All tasks (admin management, includes all statuses) ───────────────────
    public function getAll(): array
    {
        $sql = "SELECT wp.*,
                       p.name  AS project_name,
                       e.empName AS assigned_emp_name
                FROM `work_pool` wp
                JOIN `epms_projects` p ON wp.project_id = p.id
                LEFT JOIN `pc_tbl_employee` e ON e.id = wp.assigned_employee_id
                ORDER BY p.name ASC, wp.title ASC";
        return $this->db->fetchAll($sql, []);
    }

    // ── Get only pending tasks for a project (for task assignment picker) ─────
    public function getByProject(int $projectId): array
    {
        $sql = "SELECT * FROM `work_pool`
                WHERE `project_id` = ?
                  AND `status` = 'active'
                  AND `assignment_status` = 'pending'
                ORDER BY `title` ASC";
        return $this->db->fetchAll($sql, [$projectId]);
    }

    public function getById(int $id): array|false
    {
        $sql = "SELECT wp.*, p.name AS project_name,
                       e.empName AS assigned_emp_name
                FROM `work_pool` wp
                JOIN `epms_projects` p ON wp.project_id = p.id
                LEFT JOIN `pc_tbl_employee` e ON e.id = wp.assigned_employee_id
                WHERE wp.id = ?";
        return $this->db->fetch($sql, [$id]);
    }

    public function create(int $projectId, string $title, string $description, int $createdBy): int|false
    {
        $sql = "INSERT INTO `work_pool` (`project_id`, `title`, `description`, `created_by`)
                VALUES (?, ?, ?, ?)";
        try {
            $this->db->query($sql, [$projectId, $title, $description, $createdBy]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE `work_pool`
                SET `project_id` = ?, `title` = ?, `description` = ?, `status` = ?
                WHERE `id` = ?";
        try {
            $this->db->query($sql, [
                $data['project_id'],
                $data['title'],
                $data['description'],
                $data['status'],
                $id,
            ]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function delete(int $id): void
    {
        $this->db->query("DELETE FROM `work_pool` WHERE `id` = ?", [$id]);
    }

    public function toggleStatus(int $id): void
    {
        $sql = "UPDATE `work_pool`
                SET `status` = IF(`status` = 'active', 'inactive', 'active')
                WHERE `id` = ?";
        $this->db->query($sql, [$id]);
    }

    // ── Mark a work-pool task as Assigned ─────────────────────────────────────
    public function markAssigned(int $id, int $employeeId): bool
    {
        // Do not allow re-assignment if already completed
        $task = $this->db->fetch("SELECT assignment_status FROM work_pool WHERE id = ?", [$id]);
        if (!$task || $task['assignment_status'] === 'completed') {
            return false;
        }
        $sql = "UPDATE `work_pool`
                SET `assignment_status`    = 'assigned',
                    `assigned_employee_id` = ?,
                    `assigned_at`          = NOW()
                WHERE `id` = ?";
        try {
            $this->db->query($sql, [$employeeId, $id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // ── Sync assignment_status from the linked task's latest status ───────────
    // Called after task status changes so Work Pool stays in sync
    public function syncFromTask(int $workPoolId): void
    {
        // Get the most recent non-completed task first, else look at completed
        $row = $this->db->fetch(
            "SELECT status, employee_id, completed_date
             FROM tasks
             WHERE work_pool_id = ?
             ORDER BY FIELD(status,'progress','todo','done'), created_at DESC
             LIMIT 1",
            [$workPoolId]
        );

        if (!$row) return;

        $map    = ['todo' => 'assigned', 'progress' => 'in_progress', 'done' => 'completed'];
        $newSt  = $map[$row['status']] ?? 'assigned';
        $compDt = $newSt === 'completed' ? ($row['completed_date'] ?? date('Y-m-d H:i:s')) : null;

        $this->db->query(
            "UPDATE work_pool
             SET assignment_status    = ?,
                 assigned_employee_id = ?,
                 completed_date       = ?
             WHERE id = ? AND assignment_status != 'completed'",
            [$newSt, $row['employee_id'], $compDt, $workPoolId]
        );
    }

    // ── Manually reset a completed task back to pending ───────────────────────
    public function resetToPending(int $id): bool
    {
        try {
            $this->db->query(
                "UPDATE work_pool
                 SET assignment_status    = 'pending',
                     assigned_employee_id = NULL,
                     assigned_at          = NULL,
                     completed_date       = NULL
                 WHERE id = ?",
                [$id]
            );
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // ── Group only active (non-completed) tasks by project ────────────────────
    public function getGroupedByProject(): array
    {
        $rows = $this->getActiveList();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['project_name']][] = $row;
        }
        return $grouped;
    }

    // ── Group completed tasks by project ─────────────────────────────────────
    public function getCompletedGroupedByProject(): array
    {
        $rows = $this->getCompletedList();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['project_name']][] = $row;
        }
        return $grouped;
    }

    // ── Create a work pool entry from a public client submission ──────────────
    public function createFromClientRequest(array $data): int|false
    {
        // Check if priority column exists (added via ALTER after initial migration)
        $cols = $this->db->fetchAll("SHOW COLUMNS FROM work_pool LIKE 'priority'", []);
        $hasPriority = !empty($cols);

        if ($hasPriority) {
            $sql = "INSERT INTO work_pool
                        (project_id, title, description, priority, source_type,
                         client_link_id, submitted_by, contact_email, contact_phone,
                         reference_url, tracking_id, deadline, attachment,
                         assignment_status, status)
                    VALUES (?, ?, ?, ?, 'client_request',
                            ?, ?, ?, ?,
                            ?, ?, ?, ?,
                            'pending', 'active')";
            $params = [
                $data['project_id'],
                $data['title'],
                $data['description']   ?? '',
                $data['priority']      ?? 'medium',
                $data['client_link_id'],
                $data['submitted_by']  ?? null,
                $data['contact_email'] ?? null,
                $data['contact_phone'] ?? null,
                $data['reference_url'] ?? null,
                $data['tracking_id'],
                $data['deadline']      ?? null,
                $data['attachment']    ?? null,
            ];
        } else {
            $sql = "INSERT INTO work_pool
                        (project_id, title, description, source_type,
                         client_link_id, submitted_by, contact_email, contact_phone,
                         reference_url, tracking_id, deadline, attachment,
                         assignment_status, status)
                    VALUES (?, ?, ?, 'client_request',
                            ?, ?, ?, ?,
                            ?, ?, ?, ?,
                            'pending', 'active')";
            $params = [
                $data['project_id'],
                $data['title'],
                $data['description']   ?? '',
                $data['client_link_id'],
                $data['submitted_by']  ?? null,
                $data['contact_email'] ?? null,
                $data['contact_phone'] ?? null,
                $data['reference_url'] ?? null,
                $data['tracking_id'],
                $data['deadline']      ?? null,
                $data['attachment']    ?? null,
            ];
        }

        try {
            $this->db->query($sql, $params);
            return (int)$this->db->lastInsertId();
        } catch (\PDOException $e) {
            log_message('error', '[createFromClientRequest] ' . $e->getMessage());
            return false;
        }
    }

    // ── Get a task by its public tracking ID ─────────────────────────────────
    public function getByTrackingId(string $trackingId): array|false
    {
        return $this->db->fetch(
            "SELECT wp.*, p.name AS project_name
             FROM work_pool wp
             JOIN epms_projects p ON wp.project_id = p.id
             WHERE wp.tracking_id = ?",
            [$trackingId]
        );
    }

    // ── Get all submissions for a given client link ───────────────────────────
    public function getByClientLink(int $linkId): array
    {
        return $this->db->fetchAll(
            "SELECT wp.*, p.name AS project_name,
                    e.empName AS assigned_emp_name
             FROM work_pool wp
             JOIN epms_projects p ON wp.project_id = p.id
             LEFT JOIN pc_tbl_employee e ON e.id = wp.assigned_employee_id
             WHERE wp.client_link_id = ?
             ORDER BY wp.id DESC",
            [$linkId]
        );
    }

    // ── Paginated submissions for a client link ───────────────────────────────
    public function getByClientLinkPaginated(int $linkId, int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;
        $rows = $this->db->fetchAll(
            "SELECT wp.*, p.name AS project_name,
                    e.empName AS assigned_emp_name
             FROM work_pool wp
             JOIN epms_projects p ON wp.project_id = p.id
             LEFT JOIN pc_tbl_employee e ON e.id = wp.assigned_employee_id
             WHERE wp.client_link_id = ?
             ORDER BY wp.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            [$linkId]
        );
        $total = (int)($this->db->fetch(
            "SELECT COUNT(*) AS cnt FROM work_pool WHERE client_link_id = ?",
            [$linkId]
        )['cnt'] ?? 0);
        return ['rows' => $rows, 'total' => $total, 'pages' => (int)ceil($total / $perPage)];
    }

    // ── Filtered list for admin work pool view (supports source_type etc.) ────
    public function getActiveListFiltered(array $filters = []): array
    {
        $where  = ["wp.assignment_status IN ('pending','assigned','in_progress')", "wp.status = 'active'"];
        $params = [];

        if (!empty($filters['project_id'])) {
            $where[]  = 'wp.project_id = ?';
            $params[] = (int)$filters['project_id'];
        }
        if (!empty($filters['source_type'])) {
            $where[]  = 'wp.source_type = ?';
            $params[] = $filters['source_type'];
        }
        if (!empty($filters['priority'])) {
            $where[]  = 'wp.priority = ?';
            $params[] = $filters['priority'];
        }

        $sql = "SELECT wp.*,
                       p.name AS project_name,
                       e.empName AS assigned_emp_name,
                       e.profile_image AS assigned_emp_img
                FROM work_pool wp
                JOIN epms_projects p ON wp.project_id = p.id
                LEFT JOIN pc_tbl_employee e ON e.id = wp.assigned_employee_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY p.name ASC, wp.title ASC";
        return $this->db->fetchAll($sql, $params);
    }
}
