<?php

namespace App\Models;

use App\Models\Database;
use PDOException;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class Task
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── Create a single task ─────────────────────────────────────────────────
    public function create(
        int    $projectId,
        int    $employeeId,
        string $title,
        string $description,
        string $taskDate,
        string $priority,
        int    $createdBy,
        ?int   $workPoolId = null,
        ?string $endDate   = null
    ): int|false {
        $sql = "INSERT INTO `tasks`
                    (`project_id`, `work_pool_id`, `employee_id`, `title`, `description`,
                     `task_date`, `end_date`, `priority`, `created_by`, `status`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'todo')";
        try {
            $this->db->query($sql, [
                $projectId, $workPoolId, $employeeId, $title, $description,
                $taskDate, $endDate, $priority, $createdBy,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    // ── Bulk-create from work-pool selections ────────────────────────────────
    public function bulkCreate(array $tasks): array
    {
        $ids = [];
        foreach ($tasks as $t) {
            $id = $this->create(
                $t['project_id'],
                $t['employee_id'],
                $t['title'],
                $t['description'] ?? '',
                $t['task_date'],
                $t['priority'] ?? 'medium',
                $t['created_by'],
                $t['work_pool_id'] ?? null,
                $t['end_date'] ?? null,
            );
            if ($id) $ids[] = $id;
        }
        return $ids;
    }

    // ── Status update (sets completed_date when done) ────────────────────────
    public function updateStatus(int $taskId, string $status, ?int $position = null): void
    {
        $completedDate = $status === 'done' ? date('Y-m-d H:i:s') : null;

        if ($position !== null) {
            $sql = "UPDATE `tasks` SET `status` = ?, `position` = ?, `completed_date` = ? WHERE `id` = ?";
            $this->db->query($sql, [$status, $position, $completedDate, $taskId]);
        } else {
            $sql = "UPDATE `tasks` SET `status` = ?, `completed_date` = ? WHERE `id` = ?";
            $this->db->query($sql, [$status, $completedDate, $taskId]);
        }
    }

    // ── Full task update ─────────────────────────────────────────────────────
    public function updateTask(int $id, array $data): bool
    {
        $sql = "UPDATE `tasks`
                SET `project_id`  = ?,
                    `employee_id` = ?,
                    `title`       = ?,
                    `description` = ?,
                    `task_date`   = ?,
                    `end_date`    = ?,
                    `priority`    = ?
                WHERE `id` = ?";
        try {
            $this->db->query($sql, [
                $data['project_id'],
                $data['employee_id'],
                $data['title'],
                $data['description'],
                $data['task_date'],
                $data['end_date'] ?? null,
                $data['priority'],
                $id,
            ]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function delete(int $taskId): void
    {
        $this->db->query("DELETE FROM `tasks` WHERE `id` = ?", [$taskId]);
    }

    // ── Tasks for an employee with optional date/month/status filters ────────
    public function getEmployeeTasks(int $employeeId, ?string $date = null, ?string $month = null, ?string $status = null): array
    {
        $sql = "SELECT t.*, p.name AS project_name
                FROM `tasks` t
                JOIN `epms_projects` p ON t.project_id = p.id
                WHERE t.employee_id = ?";

        $params = [$employeeId];

        if ($date) {
            // Exact date: task spans this day
            $sql .= " AND t.task_date <= ? AND (t.end_date IS NULL OR t.end_date >= ?)";
            $params[] = $date;
            $params[] = $date;
        } elseif ($month) {
            // Month (YYYY-MM): task starts or ends within the month
            $sql .= " AND (DATE_FORMAT(t.task_date, '%Y-%m') = ? OR (t.end_date IS NOT NULL AND DATE_FORMAT(t.end_date, '%Y-%m') = ?))";
            $params[] = $month;
            $params[] = $month;
        }

        if ($status && $status !== 'all') {
            $sql .= " AND t.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY t.task_date DESC, t.created_at DESC";
        return $this->db->fetchAll($sql, $params);
    }

    // ── Kanban tasks for an employee on a date (respects ranges + carry-over) ─
    // Done tasks older than $recentDays are excluded (shown separately as archive).
    public function getEmployeeKanbanTasks(int $employeeId, string $date, int $recentDays = 2): array
    {
        $previousDate = date('Y-m-d', strtotime('-1 day', strtotime($date)));

        $sql = "SELECT t.*, p.name AS project_name
                FROM `tasks` t
                JOIN `epms_projects` p ON t.project_id = p.id
                WHERE t.employee_id = ?
                AND (
                    (t.task_date <= ? AND (t.end_date IS NULL OR t.end_date >= ?))
                    OR (t.task_date = ? AND t.end_date IS NULL AND t.status != 'done')
                )
                AND NOT (
                    t.status = 'done'
                    AND (t.completed_date IS NULL OR t.completed_date < DATE_SUB(NOW(), INTERVAL ? DAY))
                )
                ORDER BY t.task_date DESC, t.created_at DESC";

        return $this->db->fetchAll($sql, [$employeeId, $date, $date, $previousDate, $recentDays]);
    }

    // ── Older done tasks for the kanban archive section ───────────────────────
    public function getOlderDoneTasks(int $employeeId, int $recentDays = 2, int $limit = 30): array
    {
        $sql = "SELECT t.*, p.name AS project_name
                FROM `tasks` t
                JOIN `epms_projects` p ON t.project_id = p.id
                WHERE t.employee_id = ?
                AND t.status = 'done'
                AND (t.completed_date IS NULL OR t.completed_date < DATE_SUB(NOW(), INTERVAL ? DAY))
                ORDER BY t.completed_date DESC, t.task_date DESC
                LIMIT " . (int)$limit;

        return $this->db->fetchAll($sql, [$employeeId, $recentDays]);
    }

    // ── Filtered task list for admin views ───────────────────────────────────
    public function getAllTasks(array $filters = []): array
    {
        $sql = "SELECT t.*, p.name AS project_name, e.empName, e.profile_image
                FROM `tasks` t
                JOIN `epms_projects` p ON t.project_id = p.id
                JOIN `pc_tbl_employee` e ON t.employee_id = e.id
                WHERE 1=1";

        $params = [];

        if (!empty($filters['exact_date'])) {
            // Exact match: task was assigned on this specific date
            $sql .= " AND t.task_date = ?";
            $params[] = $filters['exact_date'];
        } elseif (!empty($filters['date'])) {
            // Include date-range tasks that cover the selected date
            $sql .= " AND t.task_date <= ? AND (t.end_date IS NULL OR t.end_date >= ?)";
            $params[] = $filters['date'];
            $params[] = $filters['date'];
        } elseif (!empty($filters['month'])) {
            $sql .= " AND (t.task_date LIKE ? OR (t.end_date IS NOT NULL AND t.end_date LIKE ?))";
            $params[] = $filters['month'] . '%';
            $params[] = $filters['month'] . '%';
        }

        if (!empty($filters['employee_id'])) {
            $sql .= " AND t.employee_id = ?";
            $params[] = $filters['employee_id'];
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            if ($filters['status'] === 'active') {
                $sql .= " AND t.status != 'done'";
            } else {
                $sql .= " AND t.status = ?";
                $params[] = $filters['status'];
            }
        }

        $sql .= " ORDER BY t.task_date DESC, t.created_at DESC";
        return $this->db->fetchAll($sql, $params);
    }

    // ── Default board: today's tasks that are not yet completed ─────────────
    public function getDefaultBoardTasks(string $today): array
    {
        $sql = "SELECT t.*, p.name AS project_name, e.empName, e.profile_image
                FROM `tasks` t
                JOIN `epms_projects` p ON t.project_id = p.id
                JOIN `pc_tbl_employee` e ON t.employee_id = e.id
                WHERE t.task_date <= ?
                  AND (t.end_date IS NULL OR t.end_date >= ?)
                  AND t.status != 'done'
                ORDER BY t.task_date ASC, t.created_at DESC";

        return $this->db->fetchAll($sql, [$today, $today]);
    }

    public function getTaskById(int $id): array|false
    {
        $sql = "SELECT t.*, p.name AS project_name, e.empName, e.profile_image
                FROM `tasks` t
                JOIN `epms_projects` p ON t.project_id = p.id
                JOIN `pc_tbl_employee` e ON t.employee_id = e.id
                WHERE t.id = ?";
        return $this->db->fetch($sql, [$id]);
    }
}
