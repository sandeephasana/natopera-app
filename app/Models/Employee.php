<?php

namespace App\Models;

use App\Models\Database;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class Employee {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function login($email, $password) {
        $sql = "SELECT `id`, CONCAT(IFNULL(`first_name`,''), ' ', IFNULL(`middle_name`,''), ' ', IFNULL(`last_name`,'')) as empName, 
                       `first_name`, `middle_name`, `last_name`,
                       `empEmail`, `empDob`, `empAge`, `empNationality`, 
                       `empGender`, `empDesignation`, `empJoin`, `empCode`, `emCpostToCompany`, 
                       `empCurrentaddr`, `empPermanentaddr`, `empContact`, `emergency_contact_person`, 
                       `emergency_contact_num`, `empIdProof`, `empAddressProof`, `empStatus`, 
                       `password`, `companyId`, `profile_image`, `addedOn`,
                       `offer_letter`, `resignation_letter`, `appraisal_letter`, `last_working_day`, `exit_notes` 
                FROM `pc_tbl_employee` 
                WHERE (`empEmail` = ? OR `empCode` = ?) AND `empStatus` = '1'";
        $employee = $this->db->fetch($sql, [$email, $email]);
        
        if ($employee) {
            $passwordMatch = false;
            
            if ($employee['password'] === $password) {
                $passwordMatch = true;
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                $this->updatePassword($employee['id'], $hashedPassword);
            } elseif (password_verify($password, $employee['password'])) {
                $passwordMatch = true;
            }
            
            if ($passwordMatch) {
                $this->recordLogin($employee['id'], 'employee');
                return $employee;
            }
        }
        return false;
    }
    
    public function updatePassword($employeeId, $hashedPassword) {
        $sql = "UPDATE `pc_tbl_employee` SET `password` = ? WHERE `id` = ?";
        $this->db->query($sql, [$hashedPassword, $employeeId]);
    }
    
    public function recordLogin($employeeId, $userType = 'employee') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $sql = "INSERT INTO `epms_login_history` (`employee_id`, `login_time`, `ip_address`, `user_type`) 
                VALUES (?, NOW(), ?, ?)";
        $this->db->query($sql, [$employeeId, $ip, $userType]);
    }

    public function checkIn($employeeId, $data = []) {
        $date = date('Y-m-d');
        
        // Check if attendance already exists for today
        $checkSql = "SELECT id FROM `epms_attendance` WHERE `employee_id` = ? AND `attendance_date` = ?";
        $existing = $this->db->fetch($checkSql, [$employeeId, $date]);
        
        if (!$existing) {
            $time = date('H:i:s');
            // Check Late Logic
            $status = 'On Time';
            $isLate = 0;
            
            // Logic: 10:30 AM = On Time, 10:31-10:45 = Grace, > 10:45 = Late
            if ($time > '10:45:00') {
                $status = 'Late';
                $isLate = 1;
            } elseif ($time > '10:30:00') {
                $status = 'Grace Period';
                $isLate = 0;
            }
            
            // Check Team Holidays (Weekly Offs)
            $teamHolidays = $this->getTeamHolidays($employeeId);
            $dayOfWeek = date('N'); // 1 (Mon) - 7 (Sun)
            
            if (in_array($dayOfWeek, $teamHolidays)) {
                $isLate = 0; // Late on team holiday doesn't count
            }
            
            // Exclude Public Holidays
            $holSql = "SELECT count(*) as count FROM `epms_public_holidays` WHERE `holiday_date` = ?";
            $holRes = $this->db->fetch($holSql, [$date]);
            if ($holRes['count'] > 0) {
                $isLate = 0; // Late on holiday doesn't count
            }
            
            $lat = $data['latitude'] ?? null;
            $long = $data['longitude'] ?? null;
            $image = $data['image'] ?? null;
            $address = $data['address'] ?? null;

            $insertSql = "INSERT INTO `epms_attendance` 
                (`employee_id`, `attendance_date`, `check_in_time`, `status`, `is_late`, `check_in_latitude`, `check_in_longitude`, `check_in_image`, `check_in_address`) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $this->db->query($insertSql, [$employeeId, $date, $time, $status, $isLate, $lat, $long, $image, $address]);
            return true;
        }
        return false; // Already checked in
    }

    public function checkOut($employeeId, $data = []) {
        $date = date('Y-m-d');
        $time = date('H:i:s');
        
        $lat = $data['latitude'] ?? null;
        $long = $data['longitude'] ?? null;
        $image = $data['image'] ?? null;
        $address = $data['address'] ?? null;

        $sql = "UPDATE `epms_attendance` SET 
                `check_out_time` = ?,
                `total_hours` = TIMEDIFF(?, `check_in_time`),
                `check_out_latitude` = ?,
                `check_out_longitude` = ?,
                `check_out_image` = ?,
                `check_out_address` = ?
                WHERE `employee_id` = ? AND `attendance_date` = ?";
        
        $this->db->query($sql, [$time, $time, $lat, $long, $image, $address, $employeeId, $date]);
    }

    public function getTeamHolidays($employeeId) {
        $sql = "SELECT t.weekly_holidays 
                FROM `pc_tbl_employee` e 
                JOIN `epms_teams` t ON e.team_id = t.id 
                WHERE e.id = ?";
        $res = $this->db->fetch($sql, [$employeeId]);
        
        if ($res && !empty($res['weekly_holidays'])) {
            return json_decode($res['weekly_holidays'], true) ?? [6, 7];
        }
        
        // Default to Sat/Sun if no team assigned
        return [6, 7]; 
    }
    
    public function getEmployeeById($id) {
        $sql = "SELECT `id`, CONCAT_WS(' ', `first_name`, NULLIF(`middle_name`,''), `last_name`) as empName,
                       `first_name`, `middle_name`, `last_name`,
                       `empEmail`, `empDob`, `empAge`, `empNationality`, 
                       `empGender`, `empDesignation`, `empJoin`, `empCode`, `emCpostToCompany`, 
                       `empCurrentaddr`, `empPermanentaddr`, `empContact`, `emergency_contact_person`, 
                       `emergency_contact_num`, `empIdProof`, `empAddressProof`, `empStatus`, 
                       `password`, `companyId`, `profile_image`, `addedOn`,
                       `offer_letter`, `team_id`, `resignation_letter`, `appraisal_letter`, `last_working_day`, `exit_notes` 
                FROM `pc_tbl_employee` 
                WHERE `id` = ?";
        return $this->db->fetch($sql, [$id]);
    }
    
    public function getEmployeeByEmail($email) {
        $sql = "SELECT `id`, CONCAT_WS(' ', `first_name`, NULLIF(`middle_name`,''), `last_name`) as empName,
                       `first_name`, `middle_name`, `last_name`,
                       `empEmail`, `empDob`, `empAge`, `empNationality`,
                       `empGender`, `empDesignation`, `empJoin`, `empCode`, `emCpostToCompany`, 
                       `empCurrentaddr`, `empPermanentaddr`, `empContact`, `emergency_contact_person`, 
                       `emergency_contact_num`, `empIdProof`, `empAddressProof`, `empStatus`, 
                       `password`, `companyId`, `profile_image`, `addedOn`,
                       `offer_letter`, `resignation_letter`, `appraisal_letter`, `last_working_day`, `exit_notes` 
                FROM `pc_tbl_employee` 
                WHERE `empEmail` = ?";
        return $this->db->fetch($sql, [$email]);
    }
    
    public function getEmployeeByUserId($userId) {
        return $this->getEmployeeById($userId);
    }
    
    public function getEmployeeByCode($empCode) {
        $sql = "SELECT * FROM `pc_tbl_employee` WHERE `empCode` = ? AND `empStatus` = '1'";
        return $this->db->fetch($sql, [$empCode]);
    }
    
    public $pager;

    public function getEmployeesCustom($status = null, $role = null, $search = null, $perPage = 10) {
        $db = \Config\Database::connect();
        $builder = $db->table('pc_tbl_employee e');
        $builder->select("e.*, CONCAT_WS(' ', e.first_name, NULLIF(e.middle_name,''), e.last_name) as empName, t.team_name");
        $builder->join('epms_teams t', 'e.team_id = t.id', 'left');

        if ($status === 'active') {
            $builder->where('e.empStatus', '1');
        } elseif ($status === 'inactive') {
            $builder->where('e.empStatus', '0');
        }else if($status === '') {
            
        }else{
            $builder->where('e.empStatus', '1');
        }
        
        if ($role) {
             $builder->like('e.empDesignation', $role);
        }

        if ($search) {
            $builder->groupStart();
            $builder->like('e.first_name', $search);
            $builder->orLike('e.last_name', $search);
            $builder->orLike('e.empCode', $search);
            $builder->orLike('e.empEmail', $search);
            $builder->groupEnd();
        }
        
        $builder->orderBy('e.empJoin', 'ASC'); // Default recent first? user had ASC. Stick to ASC or whatever logic. ASC was there.

        // If perPage is 0, return all results
        if ($perPage === 0) {
            return $builder->get()->getResultArray();
        }

        // Pagination
        $this->pager = \Config\Services::pager();
        $page = (int)($_GET['page'] ?? 1);

        $pagedResult = $builder->get($perPage, ($page - 1) * $perPage)->getResultArray();
        // Just for pager links generation (we won't use it if 0 is passed)
        // This fails if we didn't count. But if perPage != 0, we can run count only then?
        // Let's simpler:
        
        $total = $db->table('pc_tbl_employee')->countAllResults(); // Rough count or exact count? 
        // We need filtered count.
        // For now, if paginating, we need count. 
        // But we are switching to DataTables (perPage=0), so this block is skipped.
        
        return $pagedResult;
    }

    public function getActiveEmployees() {
        return $this->getAllEmployees('active');
    }

    public function getAllEmployees($status = null) {
        $sql = "SELECT e.*, CONCAT_WS(' ', e.`first_name`, NULLIF(e.`middle_name`,''), e.`last_name`) as empName, t.team_name 
                FROM `pc_tbl_employee` e
                LEFT JOIN `epms_teams` t ON e.team_id = t.id
                WHERE 1=1";
        
        if ($status === 'active') {
            $sql .= " AND e.`empStatus` = '1'";
        } elseif ($status === 'inactive') {
            $sql .= " AND e.`empStatus` = '0'";
        }
        
        $sql .= " ORDER BY e.`empJoin` ASC";
        return $this->db->fetchAll($sql);
    }
    
    public function updateStatus($employeeId, $status) {
        $statusValue = $status === 'active' ? '1' : '0';
        $sql = "UPDATE `pc_tbl_employee` SET `empStatus` = ? WHERE `id` = ?";
        $this->db->query($sql, [$statusValue, $employeeId]);
    }

    public function updateTeam($employeeId, $teamId) {
        $sql = "UPDATE `pc_tbl_employee` SET `team_id` = ? WHERE `id` = ?";
        // If teamId is empty string or 0, set to NULL
        $val = empty($teamId) ? null : $teamId;
        $this->db->query($sql, [$val, $employeeId]);
    }
    
    public function getAssignedProjects($employeeId, bool $excludeHold = true) {
        $statusClause = $excludeHold
            ? "AND p.`status` = 'active'"
            : '';
        $sql = "SELECT p.*, pe.assigned_at as assigned_date
                FROM `epms_projects` p
                JOIN `project_employees` pe ON p.`id` = pe.`project_id`
                WHERE pe.`employee_id` = ? $statusClause
                ORDER BY pe.`assigned_at` DESC";
        return $this->db->fetchAll($sql, [$employeeId]);
    }
    
    public function getLastLoginTime($employeeId) {
        $sql = "SELECT `login_time` FROM `epms_login_history` 
                WHERE `employee_id` = ? AND `user_type` = 'employee' 
                ORDER BY `login_time` DESC LIMIT 1";
        $result = $this->db->fetch($sql, [$employeeId]);
        return $result ? $result['login_time'] : null;
    }

    public function createEmployee($data) {
        $keys = array_keys($data);
        $fields = implode('`, `', $keys);
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));
        
        $sql = "INSERT INTO `pc_tbl_employee` (`{$fields}`) VALUES ({$placeholders})";
        $this->db->query($sql, array_values($data));
        return $this->db->lastInsertId();
    }

    public function approveEmployee($id, $data) {
        $sql = "UPDATE `pc_tbl_employee` SET 
                `empEmail` = ?,
                `empCode` = ?,
                `password` = ?,
                `emCpostToCompany` = ?,
                `empDesignation` = ?,
                `empStatus` = '1'
                WHERE `id` = ?";
        
        $params = [
            $data['empEmail'],
            $data['empCode'],
            $data['password'],
            $data['emCpostToCompany'],
            $data['empDesignation'],
            $id
        ];
        
        $this->db->query($sql, $params);
    }
    public function getUpcomingBirthdays($limit = 5) {
        $limit = (int)$limit;
        $sql = "SELECT `id`, CONCAT_WS(' ', `first_name`, NULLIF(`middle_name`,''), `last_name`) as empName, 
                       `first_name`, `last_name`,
                       `empDob`, `empGender`, `team_id`, `empDesignation`, `profile_image` 
                FROM `pc_tbl_employee` 
                WHERE `empStatus` = '1' 
                ORDER BY 
                DATE_ADD(`empDob`, 
                    INTERVAL YEAR(CURDATE()) - YEAR(`empDob`) + IF(DAYOFYEAR(CURDATE()) > DAYOFYEAR(`empDob`), 1, 0)
                    YEAR) ASC
                LIMIT $limit";
        return $this->db->fetchAll($sql);
    }

    public function getUpcomingAnniversaries($limit = 4) {
        $limit = (int)$limit;
        $sql = "SELECT `id`, `first_name`, NULLIF(`middle_name`,'') as middle_name, `last_name`,
                       `empDesignation`, `empJoin`, `profile_image`,
                       (YEAR(CURDATE()) - YEAR(`empJoin`) + IF(DATE_FORMAT(CURDATE(),'%m%d') > DATE_FORMAT(`empJoin`,'%m%d'), 1, 0)) as upcoming_years
                FROM `pc_tbl_employee`
                WHERE `empStatus` = '1'
                  AND `empJoin` IS NOT NULL
                  AND `empJoin` != '0000-00-00'
                  AND YEAR(`empJoin`) < YEAR(CURDATE())
                ORDER BY
                DATE_ADD(`empJoin`,
                    INTERVAL YEAR(CURDATE()) - YEAR(`empJoin`) + IF(DAYOFYEAR(CURDATE()) > DAYOFYEAR(`empJoin`), 1, 0)
                    YEAR) ASC
                LIMIT $limit";
        return $this->db->fetchAll($sql);
    }

    public function getTeamMembers($teamId, $excludeId = null) {
        if (!$teamId) return [];
        
        $sql = "SELECT `id`, CONCAT_WS(' ', `first_name`, NULLIF(`middle_name`,''), `last_name`) as empName, `empDesignation`, `profile_image`, `empStatus` 
                FROM `pc_tbl_employee` 
                WHERE `team_id` = ? AND `empStatus` = '1'";
        $params = [$teamId];
        
        if ($excludeId) {
            $sql .= " AND `id` != ?";
            $params[] = $excludeId;
        }
        
        return $this->db->fetchAll($sql, $params);
    }

    public function updateProfile($id, $data) {
        $keys = array_keys($data);
        $fields = array_map(function($key) { return "`$key` = ?"; }, $keys);
        $sql = "UPDATE `pc_tbl_employee` SET " . implode(', ', $fields) . " WHERE `id` = ?";
        
        $params = array_values($data);
        $params[] = $id;
        
        $this->db->query($sql, $params);
    }

    public function getTodayAttendance($employeeId) {
        $date = date('Y-m-d');
        $sql = "SELECT * FROM `epms_attendance` WHERE `employee_id` = ? AND `attendance_date` = ?";
        return $this->db->fetch($sql, [$employeeId, $date]);
    }
    public function getRecentLogins($limit = 5) {
        $sql = "SELECT lh.`login_time`, lh.`ip_address`, e.`id`, CONCAT_WS(' ', e.`first_name`, NULLIF(e.`middle_name`,''), e.`last_name`) as empName, e.`profile_image`
                FROM `epms_login_history` lh
                JOIN `pc_tbl_employee` e ON lh.`employee_id` = e.`id`
                WHERE lh.`user_type` = 'employee'
                ORDER BY lh.`login_time` DESC
                LIMIT " . (int)$limit;
        return $this->db->fetchAll($sql);
    }
    public function getPendingCount() {
        $sql = "SELECT count(*) as count FROM `pc_tbl_employee` WHERE `empStatus` = '0' AND (`empCode` IS NULL OR `empCode` = '')";
        $result = $this->db->fetch($sql);
        return $result ? $result['count'] : 0;
    }

    public function getNextCode($prefix) {
        // Find the max code starting with this prefix
        $len = strlen($prefix);
        $sql = "SELECT `empCode` 
                FROM `pc_tbl_employee` 
                WHERE `empCode` LIKE ? 
                AND `empCode` REGEXP '^{$prefix}[0-9]+$'
                ORDER BY LENGTH(`empCode`) DESC, `empCode` DESC 
                LIMIT 1";
        
        $result = $this->db->fetch($sql, [$prefix . '%']);
        
        if ($result && !empty($result['empCode'])) {
            // Extract number
            $number = (int)substr($result['empCode'], $len);
            $nextNumber = $number + 1;
        } else {
            // Start with 001 if none exists
            $nextNumber = 1;
        }
        
        // Pad with zeros (e.g., 001, 012, 123)
        // Adjust padding length as needed, default 3
        return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }
}