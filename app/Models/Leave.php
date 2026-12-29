<?php

namespace App\Models;

use App\Models\Database;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class Leave {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function request($employeeId, $leaveType, $fromDate, $toDate, $reason, $paidDays, $excessDays, $totalDays, $isHalfDay = 0, $halfDaySession = null) {
        $sql = "INSERT INTO `epms_leave_requests`
                    (`employee_id`, `leave_type`, `from_date`, `to_date`, `reason`, `paid_days`, `excess_days`, `total_days`, `is_half_day`, `half_day_session`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $this->db->query($sql, [$employeeId, $leaveType, $fromDate, $toDate, $reason, $paidDays, $excessDays, $totalDays, (int) $isHalfDay, $halfDaySession]);
        return $this->db->lastInsertId();
    }
    
    public function calculateSplit($employeeId, $daysRequested, $leaveType = null) {
        $year = date('Y');
        // Ensure balance exists
        $this->createBalance($employeeId, $year);
        $balance = $this->getBalance($employeeId, $year);
        
        $available = 0.0;
        
        if ($leaveType && (stripos($leaveType, 'Period') !== false)) {
            $available = $balance['period_leaves'] ?? 0.0;
        } else {
            $available = $balance['remaining_leaves'] ?? 0.0;
        }
        
        if ($available >= $daysRequested) {
            return [
                'paid' => $daysRequested,
                'excess' => 0.0
            ];
        } else {
            // Partial or Full Excess
            $paid = ($available > 0) ? $available : 0.0;
            $excess = $daysRequested - $paid;
            return [
                'paid' => $paid,
                'excess' => $excess
            ];
        }
    }
    
    public function getBalance($employeeId, $year) {
        $sql = "SELECT * FROM `epms_leave_balances` WHERE `employee_id` = ? AND `year` = ?";
        return $this->db->fetch($sql, [$employeeId, $year]);
    }

    public function createBalance($employeeId, $year) {
        // Calculate initial accrual (Pro-rated from Start of Year or Joining Date)
        $empModel = new \App\Models\Employee();
        $emp = $empModel->getEmployeeById($employeeId);
        
        $initialLeaves = 0.0;
        
        if ($emp) {
            try {
                $joinString = $emp['empJoin'] ?? $emp['addedOn'] ?? 'now';
                // Handle 0000-00-00 case
                if ($joinString === '0000-00-00') $joinString = 'now';
                $joinDate = new \DateTime($joinString);
            } catch (\Exception $e) {
                $joinDate = new \DateTime();
            }

            $currentDate = new \DateTime(); // Now
            $startOfYear = new \DateTime("$year-01-01");
            
            // Start counting from whichever is later: Joining Date or Start of Year
            // Ensure objects are valid
            $startDate = ($joinDate > $startOfYear) ? $joinDate : $startOfYear;
            
            // Only if start date is in the past or today (and within this year)
            if ($startDate <= $currentDate && $startDate->format('Y') == $year) {
                // Number of months to credit = (MonthDiff) + 1 (for current month)
                // Logic: If joined Jan 15, gets Jan credit? Usually yes.
                $startMonth = (int)$startDate->format('m');
                $currentMonth = (int)$currentDate->format('m');
                
                $months = $currentMonth - $startMonth + 1;
                if ($months > 0) {
                    $initialLeaves = $months * 1.5;
                }
            }
        }
        
        // Ensure max 18 cap (optional, but good practice)
        if ($initialLeaves > 18) $initialLeaves = 18;

        // Ensure balance exists
        // INSERT IGNORE ensures we don't overwrite if exists.
        // It relies on (employee_id, year) being UNIQUE KEY.
        $sql = "INSERT IGNORE INTO `epms_leave_balances` (`employee_id`, `year`, `total_leaves`, `remaining_leaves`) 
                VALUES (?, ?, ?, ?)";
        $this->db->query($sql, [$employeeId, $year, $initialLeaves, $initialLeaves]);
    }

    public function calculateLeaveDuration($employeeId, $fromDate, $toDate) {
        $start = new \DateTime($fromDate);
        $end = new \DateTime($toDate);
        $end->modify('+1 day'); // Include end date

        $interval = new \DateInterval('P1D');
        $period = new \DatePeriod($start, $interval, $end);

        // Get Team Holidays
        $empModel = new \App\Models\Employee();
        $holidays = $empModel->getTeamHolidays($employeeId); // Returns array like [6, 7]

        $days = 0;
        foreach ($period as $dt) {
            $currDate = $dt->format('Y-m-d');
            
            // Check Team Holidays (Weekly Offs)
            $dayOfWeek = $dt->format('N'); // 1 (Mon) - 7 (Sun)
            if (in_array($dayOfWeek, $holidays)) continue;

            // Check Public Holiday
            $sql = "SELECT count(*) as count FROM `epms_public_holidays` WHERE `holiday_date` = ?";
            $res = $this->db->fetch($sql, [$currDate]);
            if ($res['count'] > 0) continue;

            $days++;
        }
        return $days;
    }

    public function updateBalance($employeeId, $daysToDeduct, $leaveType = null) {
        $year = date('Y');
        
        // Handle Period Leave Deduction
        if ($leaveType && (stripos($leaveType, 'Period') !== false)) {
             $sql = "UPDATE `epms_leave_balances` 
                SET `period_leaves` = `period_leaves` - ? 
                WHERE `employee_id` = ? AND `year` = ?";
             $this->db->query($sql, [$daysToDeduct, $employeeId, $year]);
             
             // Also update used? Usually separated. If period leave is "extra" entitlement, maybe doesn't count against regular used?
             // But for consistency let's just deduct from period bucket.
             
        } else {
            // Default (Regular) Deduction
            $sql = "UPDATE `epms_leave_balances` 
                    SET `used_leaves` = `used_leaves` + ?, 
                        `remaining_leaves` = `remaining_leaves` - ? 
                    WHERE `employee_id` = ? AND `year` = ?";
            $this->db->query($sql, [$daysToDeduct, $daysToDeduct, $employeeId, $year]);
        }
    }

    public function restoreBalance($employeeId, $daysToRestore, $leaveType = null) {
        $year = date('Y');
        
        if ($leaveType && (stripos($leaveType, 'Period') !== false)) {
            $sql = "UPDATE `epms_leave_balances` 
                   SET `period_leaves` = `period_leaves` + ? 
                   WHERE `employee_id` = ? AND `year` = ?";
            $this->db->query($sql, [$daysToRestore, $employeeId, $year]);
        } else {
            $sql = "UPDATE `epms_leave_balances` 
                    SET `used_leaves` = `used_leaves` - ?, 
                        `remaining_leaves` = `remaining_leaves` + ? 
                    WHERE `employee_id` = ? AND `year` = ?";
            $this->db->query($sql, [$daysToRestore, $daysToRestore, $employeeId, $year]);
        }
    }
    
    public function getEmployeeLeaves($employeeId, $fromDate = null, $toDate = null) {
        $sql = "SELECT * FROM `epms_leave_requests` 
                WHERE `employee_id` = ?";
        $params = [$employeeId];

        if ($fromDate) {
            $sql .= " AND `from_date` >= ?";
            $params[] = $fromDate;
        }
        if ($toDate) {
            $sql .= " AND `to_date` <= ?";
            $params[] = $toDate;
        }

        $sql .= " ORDER BY `submitted_at` DESC";
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getAllLeaves($status = null, $fromDate = null, $toDate = null) {
        $sql = "SELECT lr.*, e.`empName`, e.`empEmail`, e.`empDesignation` 
                FROM `epms_leave_requests` lr 
                JOIN `pc_tbl_employee` e ON lr.`employee_id` = e.`id`
                WHERE 1=1";
        
        $params = [];

        if ($status) {
            $sql .= " AND lr.`status` = ?";
            $params[] = $status;
        }

        if ($fromDate) {
            $sql .= " AND lr.`from_date` >= ?";
            $params[] = $fromDate;
        }

        if ($toDate) {
            $sql .= " AND lr.`to_date` <= ?";
            $params[] = $toDate;
        }
        
        $sql .= " ORDER BY lr.`submitted_at` DESC";
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getLeaveById($id) {
        $sql = "SELECT * FROM `epms_leave_requests` WHERE `id` = ?";
        return $this->db->fetch($sql, [$id]);
    }

    public function getApprovedLeaves($month, $year, $employeeId = null) {
        // Construct start and end dates for the month
        $startDate = "$year-$month-01";
        $endDate = date('Y-m-t', strtotime($startDate));

        $sql = "SELECT * FROM `epms_leave_requests` 
                WHERE `status` = 'Approved' 
                AND `from_date` <= ? 
                AND `to_date` >= ?";
        
        $params = [$endDate, $startDate]; // Overlap logic: Start <= EndOfMonth AND End >= StartOfMonth

        if ($employeeId) {
            $sql .= " AND `employee_id` = ?";
            $params[] = $employeeId;
        }

        return $this->db->fetchAll($sql, $params);
    }

    public function updateStatus($leaveId, $status, $reviewedBy) {
        $sql = "UPDATE `epms_leave_requests` 
                SET `status` = ?, `reviewed_by` = ?, `reviewed_at` = NOW() 
                WHERE `id` = ?";
        $this->db->query($sql, [$status, $reviewedBy, $leaveId]);
    }

    public function deleteLeave($id) {
        $sql = "DELETE FROM `epms_leave_requests` WHERE `id` = ?";
        $this->db->query($sql, [$id]);
    }

    public function adjustBalance($employeeId, $days, $type, $reason, $adminId = null) {
        $year = date('Y');
        // Ensure balance record exists
        $this->createBalance($employeeId, $year);

        if ($type === 'credit' || $type === 'accrual') {
            // max leaves check could be here, but usually business logic might override special grants.
            // For now, simple addition.
            $sql = "UPDATE `epms_leave_balances` 
                    SET `remaining_leaves` = `remaining_leaves` + ?,
                        `total_leaves` = `total_leaves` + ? 
                    WHERE `employee_id` = ? AND `year` = ?";
            // Note: Increasing total_leaves too? If it's extra entitlement, yes. If it's just restoring used, no.
            // User: "Admin can Add extra leaves". Implies entitlement increases.
            // Accrual: "Monthly credit... Max 18 leaves per year".
            // So for credit/accrual we add to both remaining and total (or just remaining if total is fixed 18 but earned incrementally).
            // "Each employee is entitled to 18 leaves per year... credited monthly".
            // Implementation: total_leaves starts at 0 or 18?
            // Existing createBalance sets 18.0.
            // If we start with 18, then accrual isn't adding *new* entitlement logic, it's just unlocking it?
            // "Monthly leave credit: 1.5 leaves per month".
            // "Leave balance should accumulate... Max 18".
            // Interpretation: Start with 0 (or low), add 1.5/mo.
            // BUT `createBalance` currently sets 18.
            // PROPOSAL: Change `createBalance` to set 0 for new year, or assume 18 is the target cap.
            // User says "Leaves must be credited monthly, not yearly".
            // So `createBalance` should probably init with 0 for new employees/years?
            // Re-reading code: `INSERT IGNORE ... VALUES (?, ?, 18.0, 18.0)`.
            // This grants full 18 upfront.
            // I should probably CHANGE createBalance to 0 if I am strictly following "Credit monthly".
            // However, changing existing logic might break things if not careful.
            // Let's assume for MANUAL adjustment (extra), we add to both.
            // For ACCRUAL, we add to remaining.
            
            // Wait, "Extra leave can be granted for ... Saturday work".
            // This suggests increasing the available balance.
            $this->db->query($sql, [$days, $days, $employeeId, $year]);

        } elseif ($type === 'debit') {
            $sql = "UPDATE `epms_leave_balances` 
                    SET `remaining_leaves` = `remaining_leaves` - ? 
                    WHERE `employee_id` = ? AND `year` = ?";
            $this->db->query($sql, [$days, $employeeId, $year]);
        }

        // Log it
        $logModel = new LeaveLog();
        $logModel->log($employeeId, $type, $days, $reason, $adminId);
    }
    // ...
    
    public function getTypeDistribution(): array {
        $sql = "SELECT `leave_type`, COUNT(*) as cnt,
                       SUM(CASE WHEN `status`='approved' THEN 1 ELSE 0 END) as approved,
                       SUM(CASE WHEN `status`='pending'  THEN 1 ELSE 0 END) as pending
                FROM `epms_leave_requests`
                GROUP BY `leave_type`
                ORDER BY cnt DESC";
        return $this->db->fetchAll($sql);
    }

    public function getMonthlyTrend(int $months = 6): array {
        $sql = "SELECT DATE_FORMAT(`submitted_at`, '%Y-%m') as month_key,
                       DATE_FORMAT(MIN(`submitted_at`), '%b') as label,
                       COUNT(*) as total,
                       SUM(status='approved') as approved,
                       SUM(status='pending')  as pending,
                       SUM(status='rejected') as rejected
                FROM `epms_leave_requests`
                WHERE `submitted_at` >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL ? MONTH), '%Y-%m-01')
                GROUP BY month_key
                ORDER BY month_key ASC";
        return $this->db->fetchAll($sql, [$months]);
    }

    public function processMonthlyAccrual($employeeId) {
        $leaveLogModel = new LeaveLog();
        $month = date('n');
        $year = date('Y');
        
        // 1. Check if already accrued for this month
        if ($leaveLogModel->checkIfAccrualRanForEmployee($employeeId, $month, $year)) {
            return false; // Already done
        }
        
        // 2. Get Employee Details (for gender check)
        $empModel = new \App\Models\Employee();
        $emp = $empModel->getEmployeeById($employeeId);
        
        if (!$emp) return false;

        // 3. Ensure Balance Record
        $this->createBalance($employeeId, $year);
        
        // 4. Accrue 1.5 Regular Leaves
        $monthName = date('F');
        $this->adjustBalance(
            $employeeId, 
            1.5, 
            'accrual', 
            "Monthly Accrual for {$monthName} {$year}", 
            0 // System
        );
        
        // 5. Period Leave Logic (Females only)
        $gender = strtoupper(trim($emp['empGender'] ?? ''));
        if (in_array($gender, ['F', 'FEMALE', 'WOMAN'])) {
            // Reset to 1.0 (No Carry Forward)
            $sql = "UPDATE `epms_leave_balances` 
                    SET `period_leaves` = 1.0 
                    WHERE `employee_id` = ? AND `year` = ?";
            $this->db->query($sql, [$employeeId, $year]);
            
            // Log it
            $leaveLogModel->log($employeeId, 'period_credit', 1.0, "Monthly Women Wellness Leave Reset for {$monthName}", 0);
        }
        
        return true;
    }
}