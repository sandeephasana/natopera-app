<?php

namespace App\Models;

use App\Models\Database;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class Attendance {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    
    public function getMonthlyReport($month, $year, $employeeId = null) {
        $sql = "SELECT a.*, e.empName, e.first_name, e.last_name, e.empDesignation 
                FROM `epms_attendance` a
                JOIN `pc_tbl_employee` e ON a.employee_id = e.id
                WHERE MONTH(a.attendance_date) = ? AND YEAR(a.attendance_date) = ?";
        
        $params = [$month, $year];
        
        if ($employeeId) {
            $sql .= " AND a.employee_id = ?";
            $params[] = $employeeId;
        }
        
        $sql .= " ORDER BY a.attendance_date DESC, e.first_name ASC";
        
        return $this->db->fetchAll($sql, $params);
    }

    public function getLateStats($month, $year, $employeeId = null) {
        $sql = "SELECT 
                    e.id as emp_id,
                    e.empName,
                    e.first_name,
                    e.last_name,
                    e.team_id,
                    e.team_id,
                    t.weekly_holidays,
                    a.id as att_id,
                    a.attendance_date,
                    a.is_late,
                    a.approval_status
                FROM `pc_tbl_employee` e
                LEFT JOIN `epms_teams` t ON e.team_id = t.id
                LEFT JOIN `epms_attendance` a ON e.id = a.employee_id 
                    AND MONTH(a.attendance_date) = ? 
                    AND YEAR(a.attendance_date) = ?
                LEFT JOIN `epms_public_holidays` h ON a.attendance_date = h.holiday_date
                WHERE e.empStatus = '1'";

        $params = [$month, $year];

        if ($employeeId) {
            $sql .= " AND e.id = ?";
            $params[] = $employeeId;
        }

        $sql .= " ORDER BY e.id";
        
        $raw = $this->db->fetchAll($sql, $params);
        
        // Fetch Holidays for checking 'Holiday Work' count overlap if needed, 
        // though the Join above handles fetching attendance. We need to distinguish holiday vs weekend.
        // Actually, let's keep it simpler by fetching public holidays separately or trusting the Join check.
        // Let's refine the logic: Iterate and aggregate.
        
        $stats = [];
        $holModel = new \App\Models\Holiday();
        $publicHolidays = $holModel->getHolidays($month, $year);
        $holidayDates = array_column($publicHolidays, 'holiday_date');

        foreach ($raw as $row) {
            $eid = $row['emp_id'];
            if (!isset($stats[$eid])) {
                $stats[$eid] = [
                    'empName' => $row['first_name'] . ' ' . $row['last_name'],
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'total_present' => 0,
                    'total_late' => 0,
                    'total_justified' => 0,
                    'total_weekend_work' => 0,
                    'total_holiday_work' => 0
                ];
            }
            
            if ($row['attendance_date']) {
                $stats[$eid]['total_present']++;
                
                if ($row['is_late'] == 1) {
                    $stats[$eid]['total_late']++;
                }
                if ($row['approval_status'] == 'Approved') {
                    $stats[$eid]['total_justified']++;
                }

                // Check Type
                $date = $row['attendance_date'];
                // Public Holiday Check
                if (in_array($date, $holidayDates)) {
                    $stats[$eid]['total_holiday_work']++;
                } else {
                    // Check Weekend based on Team
                    $teamOffs = !empty($row['weekly_holidays']) ? json_decode($row['weekly_holidays'], true) : [6, 7];
                    $dayOfWeek = date('N', strtotime($date));
                    if (in_array($dayOfWeek, $teamOffs)) {
                        $stats[$eid]['total_weekend_work']++;
                    }
                }
            }
        }
        
        // Sort by Late DESC
        usort($stats, function($a, $b) {
            return $b['total_late'] <=> $a['total_late'];
        });

        return $stats;
    }

    public function submitReason($id, $reason) {
        $sql = "UPDATE `epms_attendance` SET `late_reason` = ?, `approval_status` = 'Pending' WHERE `id` = ?";
        $this->db->query($sql, [$reason, $id]);
    }

    public function updateStatus($id, $status, $adminId, $remarks) {
        $now = date('Y-m-d H:i:s');
        $isLate = ($status === 'Approved') ? 0 : 1; // Approved = Not Late
        
        $sql = "UPDATE `epms_attendance` SET 
                `approval_status` = ?, 
                `admin_remarks` = ?, 
                `reviewed_by` = ?, 
                `reviewed_at` = ?,
                `is_late` = ?
                WHERE `id` = ?";
        $this->db->query($sql, [$status, $remarks, $adminId, $now, $isLate, $id]);
    }

    public function getEmployeeHistory($employeeId) {
        $sql = "SELECT * FROM `epms_attendance` WHERE `employee_id` = ? ORDER BY `attendance_date` DESC";
        return $this->db->fetchAll($sql, [$employeeId]);
    }

    public function getEmployeeHistoryByMonth(int $employeeId, int $month, int $year): array {
        $sql = "SELECT * FROM `epms_attendance`
                WHERE `employee_id` = ?
                  AND MONTH(`attendance_date`) = ?
                  AND YEAR(`attendance_date`)  = ?
                ORDER BY `attendance_date` DESC";
        return $this->db->fetchAll($sql, [$employeeId, $month, $year]);
    }

    public function getEmployeeMonthlySummary(int $employeeId, int $month, int $year): array {
        $sql = "SELECT
                    COUNT(*) as present_days,
                    SUM(CASE WHEN `is_late` = 1 THEN 1 ELSE 0 END) as late_days,
                    SUM(CASE WHEN `is_late` = 0 THEN 1 ELSE 0 END) as ontime_days,
                    SEC_TO_TIME(SUM(TIME_TO_SEC(`total_hours`))) as total_hours_sum
                FROM `epms_attendance`
                WHERE `employee_id` = ?
                  AND MONTH(`attendance_date`) = ?
                  AND YEAR(`attendance_date`)  = ?";
        $row = $this->db->fetch($sql, [$employeeId, $month, $year]);
        return $row ?: ['present_days' => 0, 'late_days' => 0, 'ontime_days' => 0, 'total_hours_sum' => '00:00:00'];
    }
    public function getAttendanceByDate($date) {
        $sql = "SELECT a.*, e.empName, e.empDesignation
                FROM `epms_attendance` a
                JOIN `pc_tbl_employee` e ON a.employee_id = e.id
                WHERE a.attendance_date = ?";
        return $this->db->fetchAll($sql, [$date]);
    }

    public function getStatusSummary(int $month, int $year): array {
        $sql = "SELECT `status`, COUNT(*) as cnt
                FROM `epms_attendance`
                WHERE MONTH(`attendance_date`) = ? AND YEAR(`attendance_date`) = ?
                GROUP BY `status`";
        $rows = $this->db->fetchAll($sql, [$month, $year]);
        $summary = ['On Time' => 0, 'Grace Period' => 0, 'Late' => 0];
        foreach ($rows as $r) {
            $summary[$r['status']] = (int) $r['cnt'];
        }
        return $summary;
    }

    public function getCheckInHeatmap(int $month, int $year): array {
        $sql = "SELECT HOUR(`check_in_time`) as hour_slot, COUNT(*) as cnt
                FROM `epms_attendance`
                WHERE MONTH(`attendance_date`) = ? AND YEAR(`attendance_date`) = ?
                  AND `check_in_time` IS NOT NULL
                GROUP BY hour_slot
                ORDER BY hour_slot";
        return $this->db->fetchAll($sql, [$month, $year]);
    }
}
