<?php

namespace App\Models;

use App\Models\Database;
use PDOException;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class Report {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function submit($employeeId, $projectId, $taskDescription, $hoursWorked, $reportDate, $workType = 'Other', $addedBy = 'employee') {
        // Prevent generic duplicate reports for same Date + Project (Optional stricter check)
        // But per requirement: "Prevent duplicate reports for the same employee and date."
        // Prevent exact duplicate reports (Same Employee, Project, Date, Description, Hours)
        // Prevent exact duplicate reports (Same Employee, Project, Date, Description, Hours)
        // Prevent exact duplicate reports (Same Employee, Project, Date, Description, Hours)
        if ($this->isExactDuplicate($employeeId, $projectId, $reportDate, $taskDescription, $hoursWorked)) {
            return false;
        }

        $sql = "INSERT INTO `epms_daily_reports` (`employee_id`, `project_id`, `task_description`, `hours_worked`, `report_date`, `work_type`, `added_by`) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        try {
            $this->db->query($sql, [$employeeId, $projectId, $taskDescription, $hoursWorked, $reportDate, $workType, $addedBy]);
            return true;
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function checkReportExistsForDate($employeeId, $date) {
        $sql = "SELECT `id`, `added_by` FROM `epms_daily_reports` WHERE `employee_id` = ? AND `report_date` = ?";
        return $this->db->fetch($sql, [$employeeId, $date]);
    }

    public function hasAdminReport($employeeId, $date) {
        $report = $this->checkReportExistsForDate($employeeId, $date);
        return ($report && $report['added_by'] === 'admin');
    }

    public function isExactDuplicate($employeeId, $projectId, $date, $description, $hours) {
        $sql = "SELECT `id` FROM `epms_daily_reports` 
                WHERE `employee_id` = ? AND `project_id` = ? AND `report_date` = ? 
                AND `task_description` = ? AND `hours_worked` = ?";
        return $this->db->fetch($sql, [$employeeId, $projectId, $date, $description, $hours]);
    }
    
    public function getEmployeeReportsByFilter(int $employeeId, array $filters = []): array {
        $sql = "SELECT dr.*, p.`name` as project_name
                FROM `epms_daily_reports` dr
                JOIN `epms_projects` p ON dr.`project_id` = p.`id`
                WHERE dr.`employee_id` = ?";
        $params = [$employeeId];

        if (!empty($filters['date'])) {
            $sql .= " AND dr.`report_date` = ?";
            $params[] = $filters['date'];
        } elseif (!empty($filters['month'])) {
            $sql .= " AND DATE_FORMAT(dr.`report_date`, '%Y-%m') = ?";
            $params[] = $filters['month'];
        }

        $sql .= " ORDER BY dr.`report_date` DESC, dr.`submitted_at` DESC";
        return $this->db->fetchAll($sql, $params);
    }

    public function getEmployeeReports($employeeId, $limit = null) {
        $sql = "SELECT dr.*, p.`name` as project_name 
                FROM `epms_daily_reports` dr 
                JOIN `epms_projects` p ON dr.`project_id` = p.`id` 
                WHERE dr.`employee_id` = ? 
                ORDER BY dr.`report_date` DESC, dr.`submitted_at` DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        return $this->db->fetchAll($sql, [$employeeId]);
    }
    
    public function getAllReports($filters = []) {
        $sql = "SELECT dr.*, e.`empName`, e.`first_name`, e.`last_name`, e.`empEmail`, e.`profile_image` as avatar, 
                p.`name` as project_name 
                FROM `epms_daily_reports` dr 
                JOIN `pc_tbl_employee` e ON dr.`employee_id` = e.`id` 
                JOIN `epms_projects` p ON dr.`project_id` = p.`id` 
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['date'])) {
            $sql .= " AND dr.`report_date` = ?";
            $params[] = $filters['date'];
        }

        if (!empty($filters['month'])) {
            // Expecting YYYY-MM
            $sql .= " AND DATE_FORMAT(dr.`report_date`, '%Y-%m') = ?";
            $params[] = $filters['month'];
        }
        
        if (!empty($filters['employee_id'])) {
            $sql .= " AND dr.`employee_id` = ?";
            $params[] = $filters['employee_id'];
        }
        
        $sql .= " ORDER BY dr.`report_date` DESC, dr.`submitted_at` DESC";
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getMissingReports($date) {
        $currentTime = time();
        $targetDateTs = strtotime($date);
        $todayTs = strtotime(date('Y-m-d'));

        // 1. Future Date Check
        if ($targetDateTs > $todayTs) {
            return [];
        }

        // 2. Today's Cutoff Check (7:00 PM)
        if ($targetDateTs == $todayTs) {
            $cutoffTime = strtotime(date('Y-m-d') . ' 19:00:00');
            if ($currentTime < $cutoffTime) {
                return [];
            }
        }

        // 3. Global Holiday Check
        $holidaySql = "SELECT count(*) as count FROM `epms_public_holidays` WHERE `holiday_date` = ?";
        $isHoliday = $this->db->fetch($holidaySql, [$date]);
        if ($isHoliday['count'] > 0) {
            return [];
        }

        // 4. Fetch Active Employees with Team Holidays
        $sql = "SELECT e.`id`, e.`empName`, e.`empEmail`, e.`empDesignation`, e.`empContact`, t.`weekly_holidays`
                FROM `pc_tbl_employee` e 
                LEFT JOIN `epms_teams` t ON e.`team_id` = t.`id`
                WHERE e.`empStatus` = '1'";
        
        $employees = $this->db->fetchAll($sql);
        $missingEmployees = [];
        $dayOfWeek = date('N', $targetDateTs); // 1 (Mon) - 7 (Sun)

        foreach ($employees as $emp) {
            // Check Team Weekly Offs
            $weeklyOffs = [6, 7]; // Default Sat, Sun
            if (!empty($emp['weekly_holidays'])) {
                $decoded = json_decode($emp['weekly_holidays'], true);
                if (is_array($decoded)) {
                    $weeklyOffs = $decoded;
                }
            }

            if (in_array($dayOfWeek, $weeklyOffs)) {
                continue; // Skip — it's their weekly off
            }

            // 5. Check Approved Leave — skip if employee is on leave on this date
            $leaveSql = "SELECT id FROM `epms_leave_requests`
                         WHERE `employee_id` = ?
                           AND `status` = 'approved'
                           AND `from_date` <= ?
                           AND `to_date` >= ?
                         LIMIT 1";
            $onLeave = $this->db->fetch($leaveSql, [$emp['id'], $date, $date]);
            if ($onLeave) {
                continue; // Skip — employee is on approved leave
            }

            // Check if report submitted
            $reportExists = $this->checkReportExistsForDate($emp['id'], $date);
            if (!$reportExists) {
                $missingEmployees[] = $emp;
            }
        }

        return $missingEmployees;
    }
    
    public function checkReportExists($employeeId, $projectId, $date) {
        $sql = "SELECT `id` FROM `epms_daily_reports`
                WHERE `employee_id` = ? AND `project_id` = ? AND `report_date` = ?";
        return $this->db->fetch($sql, [$employeeId, $projectId, $date]);
    }

    public function getWorkTypeStats(int $month, int $year): array {
        $sql = "SELECT `work_type`, SUM(`hours_worked`) as hours, COUNT(*) as reports
                FROM `epms_daily_reports`
                WHERE MONTH(`report_date`) = ? AND YEAR(`report_date`) = ?
                GROUP BY `work_type`
                ORDER BY hours DESC
                LIMIT 8";
        return $this->db->fetchAll($sql, [$month, $year]);
    }

    public function getMonthlyHoursTrend(int $months = 6): array {
        $sql = "SELECT DATE_FORMAT(`report_date`, '%Y-%m') as month_key,
                       DATE_FORMAT(MIN(`report_date`), '%b %Y') as label,
                       SUM(`hours_worked`) as total_hours,
                       COUNT(DISTINCT `employee_id`) as reporters
                FROM `epms_daily_reports`
                WHERE `report_date` >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL ? MONTH), '%Y-%m-01')
                GROUP BY month_key
                ORDER BY month_key ASC";
        return $this->db->fetchAll($sql, [$months]);
    }
    public function getWeeklyWorkStats() {
        // Get last 7 days dates
        $dates = [];
        for ($i = 6; $i >= 0; $i--) {
            $dates[] = date('Y-m-d', strtotime("-$i days"));
        }
        
        // Fetch aggregated hours
        $sql = "SELECT `report_date`, SUM(`hours_worked`) as total_hours 
                FROM `epms_daily_reports` 
                WHERE `report_date` >= DATE(NOW() - INTERVAL 6 DAY) 
                GROUP BY `report_date` 
                ORDER BY `report_date` ASC";
        $results = $this->db->fetchAll($sql);
        
        // Merge with all dates to ensure 0s for missing days
        $stats = [];
        foreach ($dates as $date) {
            $found = false;
            foreach ($results as $row) {
                if ($row['report_date'] == $date) {
                    $stats[] = [
                        'date' => date('D, M d', strtotime($date)),
                        'hours' => (float)$row['total_hours']
                    ];
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $stats[] = [
                    'date' => date('D, M d', strtotime($date)),
                    'hours' => 0
                ];
            }
        }
        return $stats;
    }

    public function getEmployeeWeeklyHours(int $employeeId): array
    {
        $dates = [];
        for ($i = 6; $i >= 0; $i--) {
            $dates[] = date('Y-m-d', strtotime("-$i days"));
        }

        $sql = "SELECT `report_date`, SUM(`hours_worked`) as total_hours
                FROM `epms_daily_reports`
                WHERE `employee_id` = ? AND `report_date` >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                GROUP BY `report_date`";
        $results = $this->db->fetchAll($sql, [$employeeId]);

        $byDate = [];
        foreach ($results as $r) {
            $byDate[$r['report_date']] = (float)$r['total_hours'];
        }

        $stats = [];
        foreach ($dates as $date) {
            $stats[] = [
                'label' => date('D', strtotime($date)),
                'hours' => $byDate[$date] ?? 0,
            ];
        }
        return $stats;
    }

    public function getEmployeeMonthHours(int $employeeId, int $month, int $year): float
    {
        $sql = "SELECT SUM(`hours_worked`) as total FROM `epms_daily_reports`
                WHERE `employee_id` = ? AND MONTH(`report_date`) = ? AND YEAR(`report_date`) = ?";
        $row = $this->db->fetch($sql, [$employeeId, $month, $year]);
        return (float)($row['total'] ?? 0);
    }
}