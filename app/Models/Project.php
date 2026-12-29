<?php

namespace App\Models;

use App\Models\Database; // Legacy support if needed, but we should move to CI4 Model if possible. 
// However, sticking to existing style for consistency if mostly using raw queries?
// The user requested CodeIgniter 4 Model structure.
// Let's refactor this to extend CodeIgniter\Model for better practice, or keep it compatible.
// The existing file uses `Database::getInstance()` which suggests a custom wrapper.
// Refactoring to CI4 Model might break existing calls if not careful.
// But the user explicitly asked for "Models: ProjectModel".
// I will keep the existing class name `Project` but add new methods, 
// OR simpler: I will assume the `Project` class is what's used.
// The existing `Project` class is NOT extending `CodeIgniter\Model`. 
// I will just add the necessary methods to it to avoid breaking changes to other parts of the app.
// I will add `createProject` matching the new requirement.

use PDOException;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class Project {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function create($name, $type, $description, $createdBy, $status = 'active', $client = null, $startDate = null) {
        $sql = "INSERT INTO `epms_projects` (`name`, `client`, `type`, `description`, `start_date`, `created_by`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?)";
        try {
            $this->db->query($sql, [$name, $client, $type, $description, $startDate, $createdBy, $status]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateProject(int $id, array $data): bool {
        $sql = "UPDATE `epms_projects`
                SET `name`       = ?,
                    `client`     = ?,
                    `type`       = ?,
                    `description`= ?,
                    `start_date` = ?,
                    `status`     = ?
                WHERE `id` = ?";
        try {
            $this->db->query($sql, [
                $data['name'],
                $data['client'] ?? null,
                $data['type'] ?? 'Tech',
                $data['description'] ?? null,
                $data['start_date'] ?? null,
                $data['status'],
                $id,
            ]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateStatus(int $id, string $status): bool {
        try {
            $this->db->query("UPDATE `epms_projects` SET `status` = ? WHERE `id` = ?", [$status, $id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getStatusCounts(): array {
        $sql = "SELECT `status`, COUNT(*) as cnt FROM `epms_projects` GROUP BY `status`";
        $rows = $this->db->fetchAll($sql);
        $counts = ['active' => 0, 'on_hold' => 0, 'completed' => 0, 'all' => 0];
        foreach ($rows as $r) {
            $counts[$r['status']] = (int) $r['cnt'];
            $counts['all'] += (int) $r['cnt'];
        }
        return $counts;
    }

    public function getActiveProjects(): array {
        return $this->db->fetchAll(
            "SELECT * FROM `epms_projects` WHERE `status` = 'active' ORDER BY `name` ASC"
        );
    }

    public function insert($data) {
        $keys = array_keys($data);
        $fields = implode('`, `', $keys);
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));
        
        $sql = "INSERT INTO `epms_projects` (`{$fields}`) VALUES ({$placeholders})";
        try {
            $this->db->query($sql, array_values($data));
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function getAllProjects(string $status = '') {
        $where  = $status ? "WHERE `status` = '" . addslashes($status) . "'" : '';
        $projects = $this->db->fetchAll("SELECT * FROM `epms_projects` $where ORDER BY `created_at` DESC");
        
        if (empty($projects)) {
            return [];
        }

        // Fetch all assignments with employee details using project_employees as source of truth
        $sql = "SELECT pe.project_id, e.first_name, e.last_name, 
                       CONCAT(IFNULL(e.first_name,''), ' ', IFNULL(e.last_name,'')) as empName, 
                       e.profile_image as avatar 
                FROM `project_employees` pe 
                JOIN `pc_tbl_employee` e ON pe.employee_id = e.id 
                WHERE e.empStatus = '1'";
                
        $assignments = $this->db->fetchAll($sql);
        
        // Group assignments by project_id
        $membersByProject = [];
        if ($assignments) {
            foreach ($assignments as $item) {
                $membersByProject[$item['project_id']][] = $item;
            }
        }
        
        // Attach members to projects
        foreach ($projects as &$p) {
            $p['members'] = $membersByProject[$p['id']] ?? [];
        }
        
        return $projects;
    }
    
    public function getProjectById($id) {
        return $this->db->fetch("SELECT * FROM `epms_projects` WHERE `id` = ?", [$id]);
    }

    // Retaining legacy method for backward compatibility if used elsewhere
    public function assignToEmployee($projectId, $employeeId, $assignedDate = null) {
        // We should proxy this to the new table if we want to migrate everything, 
        // but for now let's just keep the old one or update it to use new table?
        // Let's rely on the new ProjectEmployee model for the new feature.
        // But for completeness, let's update this to also write to project_employees?
        // Or better, let's just leave it as legacy `epms_project_assignments` support if needed.
        // Actually, the prompt implies we are building the "Assign" feature now.
        
        $assignedDate = $assignedDate ?? date('Y-m-d');
        // New table insert
        $sql = "INSERT INTO `project_employees` (`project_id`, `employee_id`, `assigned_at`) VALUES (?, ?, ?)";
        $this->db->query($sql, [$projectId, $employeeId, $assignedDate . ' 00:00:00']);

        // Legacy table insert (mirroring) just in case
        $sqlLegacy = "INSERT INTO `epms_project_assignments` (`project_id`, `employee_id`, `assigned_date`) VALUES (?, ?, ?)";
        try {
            $this->db->query($sqlLegacy, [$projectId, $employeeId, $assignedDate]);
            return true;
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function getProjectEmployees($projectId, $month = null, $year = null) {
        $reportFilter = "dr.`project_id` = ?";
        $reportParams = [$projectId];
        if ($month) {
            $reportFilter .= " AND MONTH(dr.report_date) = ?";
            $reportParams[] = $month;
        }
        if ($year) {
            $reportFilter .= " AND YEAR(dr.report_date) = ?";
            $reportParams[] = $year;
        }

        $sql = "SELECT e.`id`, e.`empName`, e.`first_name`, e.`last_name`, e.`empEmail`, e.`empDesignation`, 
                       e.`profile_image` as avatar,
                       COALESCE(SUM(dr.`hours_worked`), 0) as total_hours,
                       COUNT(DISTINCT dr.`report_date`) as days_worked
                FROM `pc_tbl_employee` e 
                LEFT JOIN `project_employees` pe ON e.`id` = pe.`employee_id` AND pe.`project_id` = ?
                LEFT JOIN `epms_daily_reports` dr ON e.`id` = dr.`employee_id` AND $reportFilter
                WHERE pe.`project_id` IS NOT NULL OR dr.`project_id` IS NOT NULL
                GROUP BY e.`id`";
        
        $params = array_merge([$projectId], $reportParams);
        return $this->db->fetchAll($sql, $params);
    }

    public function getProjectHoursByType($projectId, $month = null, $year = null) {
        $where = "dr.project_id = ?";
        $params = [$projectId];
        if ($month) {
            $where .= " AND MONTH(dr.report_date) = ?";
            $params[] = $month;
        }
        if ($year) {
            $where .= " AND YEAR(dr.report_date) = ?";
            $params[] = $year;
        }

        $sql = "SELECT dr.employee_id, dr.work_type, SUM(dr.hours_worked) as hours
                FROM `epms_daily_reports` dr
                WHERE $where
                GROUP BY dr.employee_id, dr.work_type";
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getProjectWorkSummary($projectId, $month = null, $year = null) {
        $where = "dr.`project_id` = ?";
        $params = [$projectId];
        if ($month) {
            $where .= " AND MONTH(dr.report_date) = ?";
            $params[] = $month;
        }
        if ($year) {
            $where .= " AND YEAR(dr.report_date) = ?";
            $params[] = $year;
        }

        $sql = "SELECT 
                COUNT(DISTINCT dr.`employee_id`) as total_employees,
                SUM(dr.`hours_worked`) as total_hours,
                COUNT(DISTINCT dr.`report_date`) as total_days
                FROM `epms_daily_reports` dr
                WHERE $where";
        return $this->db->fetch($sql, $params);
    }

    public function getEmployeeDailyReports($projectId, $employeeId, $month = null, $year = null) {
        $params = [$projectId, $employeeId];
        $dateFilter = '';
        if ($month && $year) {
            $dateFilter = 'AND MONTH(dr.report_date) = ? AND YEAR(dr.report_date) = ?';
            $params[] = $month;
            $params[] = $year;
        }
        $sql = "SELECT dr.report_date, dr.task_description, dr.hours_worked, dr.work_type
                FROM `epms_daily_reports` dr
                WHERE dr.project_id = ? AND dr.employee_id = ?
                $dateFilter
                ORDER BY dr.report_date ASC";
        return $this->db->fetchAll($sql, $params);
    }

    public function getTopByHours(int $month, int $year, int $limit = 7): array {
        $sql = "SELECT p.`name`, SUM(dr.`hours_worked`) as hours,
                       COUNT(DISTINCT dr.`employee_id`) as emp_count
                FROM `epms_daily_reports` dr
                JOIN `epms_projects` p ON dr.`project_id` = p.`id`
                WHERE MONTH(dr.`report_date`) = ? AND YEAR(dr.`report_date`) = ?
                GROUP BY p.`id`
                ORDER BY hours DESC
                LIMIT $limit";
        return $this->db->fetchAll($sql, [$month, $year]);
    }

    /**
     * Returns project hours broken down by team.
     * Result: [ 'Tech Team' => [ ['name'=>..,'hours'=>..,'emp_count'=>..], ... ], ... ]
     */
    public function getTopByHoursTeamWise(int $month, int $year, int $limitPerTeam = 8): array {
        $sql = "SELECT t.`team_name`, p.`name` AS project_name,
                       SUM(dr.`hours_worked`) AS hours,
                       COUNT(DISTINCT dr.`employee_id`) AS emp_count
                FROM `epms_daily_reports` dr
                JOIN `pc_tbl_employee` e  ON dr.`employee_id` = e.`id`
                JOIN `epms_teams` t       ON e.`team_id`      = t.`id`
                JOIN `epms_projects` p    ON dr.`project_id`  = p.`id`
                WHERE MONTH(dr.`report_date`) = ? AND YEAR(dr.`report_date`) = ?
                GROUP BY t.`id`, p.`id`
                ORDER BY t.`team_name` ASC, hours DESC";

        $rows   = $this->db->fetchAll($sql, [$month, $year]);
        $result = [];

        foreach ($rows as $row) {
            $team = $row['team_name'];
            if (!isset($result[$team])) {
                $result[$team] = [];
            }
            // Apply per-team limit
            if (count($result[$team]) < $limitPerTeam) {
                $result[$team][] = [
                    'name'      => $row['project_name'],
                    'hours'     => (float) $row['hours'],
                    'emp_count' => (int)   $row['emp_count'],
                ];
            }
        }

        return $result;
    }

    public $pager;

    public function getProjectsPaginated($perPage = 10, $page = 1, $search = '') {
        $db = \Config\Database::connect();
        $builder = $db->table('epms_projects');
        
        if (!empty($search)) {
            $builder->groupStart();
            $builder->like('name', $search);
            $builder->orLike('type', $search);
            $builder->orLike('description', $search);
            $builder->groupEnd();
        }
        
        $builder->orderBy('created_at', 'DESC');
        
        // Pager setup
        $this->pager = \Config\Services::pager();
        
        // Clone for count
        $countBuilder = clone $builder;
        $total = $countBuilder->countAllResults();
        
        // Fetch results
        if ($perPage > 0) {
            $offset = ($page - 1) * $perPage;
            $projects = $builder->get($perPage, $offset)->getResultArray();
             // Create links only if paginating
            $this->pager->makeLinks($page, $perPage, $total, 'default_full');
        } else {
             // Fetch ALL
            $projects = $builder->get()->getResultArray();
        }
        
        if (empty($projects)) {
            return [];
        }

        // Fetch assignments for these projects
        $projectIds = array_column($projects, 'id');
        
        if (!empty($projectIds)) {
             $sql = "SELECT pe.project_id, e.first_name, e.last_name, 
                           CONCAT(IFNULL(e.first_name,''), ' ', IFNULL(e.last_name,'')) as empName, 
                           e.profile_image as avatar 
                    FROM `project_employees` pe 
                    JOIN `pc_tbl_employee` e ON pe.employee_id = e.id 
                    WHERE e.empStatus = '1' AND pe.project_id IN (" . implode(',', $projectIds) . ")";
                    
            $assignments = $this->db->fetchAll($sql);
            
            // Group assignments by project_id
            $membersByProject = [];
            if ($assignments) {
                foreach ($assignments as $item) {
                    $membersByProject[$item['project_id']][] = $item;
                }
            }
            
            // Attach members to projects
            foreach ($projects as &$p) {
                $p['members'] = $membersByProject[$p['id']] ?? [];
            }
        }
        
        return $projects;
    }

    public function hasLinkedData(int $id): bool {
        $reports = $this->db->fetch("SELECT id FROM `epms_daily_reports` WHERE `project_id` = ? LIMIT 1", [$id]);
        if ($reports) return true;
        $tasks = $this->db->fetch("SELECT id FROM `tasks` WHERE `project_id` = ? LIMIT 1", [$id]);
        return (bool) $tasks;
    }

    public function deleteProject(int $id): bool {
        try {
            $this->db->query("DELETE FROM `project_employees` WHERE `project_id` = ?", [$id]);
            $this->db->query("DELETE FROM `epms_project_assignments` WHERE `project_id` = ?", [$id]);
            $this->db->query("DELETE FROM `epms_projects` WHERE `id` = ?", [$id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}