<?php

namespace App\Models;

use App\Models\Database;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class WfhRequest {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function create($data) {
        $keys = array_keys($data);
        $fields = implode('`, `', $keys);
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));
        
        $sql = "INSERT INTO `epms_wfh_requests` (`{$fields}`) VALUES ({$placeholders})";
        $this->db->query($sql, array_values($data));
        return $this->db->lastInsertId();
    }
    
    public function getRequestsByEmployee($employeeId) {
        $sql = "SELECT * FROM `epms_wfh_requests` 
                WHERE employee_id = ? 
                ORDER BY created_at DESC";
        return $this->db->fetchAll($sql, [$employeeId]);
    }
    
    public function getAllRequests($filters = []) {
        $sql = "SELECT w.*, CONCAT(e.first_name, ' ', e.last_name) as empName, e.empCode 
                FROM `epms_wfh_requests` w
                JOIN `pc_tbl_employee` e ON w.employee_id = e.id";
        
        $params = [];
        $conditions = [];
        
        if (!empty($filters['status'])) {
            $conditions[] = "w.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }
        
        $sql .= " ORDER BY w.created_at DESC";
        return $this->db->fetchAll($sql, $params);
    }
    
    public function updateStatus($id, $status, $adminId, $remarks) {
        $sql = "UPDATE `epms_wfh_requests` 
                SET `status` = ?, `admin_remarks` = ?, `action_by` = ?, `action_date` = NOW() 
                WHERE `id` = ?";
        $this->db->query($sql, [$status, $remarks, $adminId, $id]);
    }

    public function getApprovedWfh($month, $year, $employeeId = null) {
        $startDate = "$year-$month-01";
        $endDate = date('Y-m-t', strtotime($startDate));

        $sql = "SELECT * FROM `epms_wfh_requests` 
                WHERE status = 'approved' 
                AND from_date <= ? 
                AND to_date >= ?";
        
        $params = [$endDate, $startDate];
        
        if ($employeeId) {
            $sql .= " AND employee_id = ?";
            $params[] = $employeeId;
        }
        
        return $this->db->fetchAll($sql, $params);
    }
}
