<?php

namespace App\Models;

use App\Models\Database;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class Overtime {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function create($data) {
        $keys = array_keys($data);
        $fields = implode('`, `', $keys);
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));
        
        $sql = "INSERT INTO `epms_overtime_requests` (`{$fields}`) VALUES ({$placeholders})";
        $this->db->query($sql, array_values($data));
        return $this->db->lastInsertId();
    }
    
    public function getRequestsByEmployee($employeeId) {
        $sql = "SELECT ot.*, p.name as project_name 
                FROM `epms_overtime_requests` ot
                LEFT JOIN `epms_projects` p ON ot.project_id = p.id
                WHERE ot.employee_id = ? 
                ORDER BY ot.ot_date DESC, ot.created_at DESC";
        return $this->db->fetchAll($sql, [$employeeId]);
    }
    
    public function getAllRequests($filters = []) {
        $sql = "SELECT ot.*, CONCAT(e.first_name, ' ', e.last_name) as empName, e.empCode, p.name as project_name
                FROM `epms_overtime_requests` ot
                JOIN `pc_tbl_employee` e ON ot.employee_id = e.id
                LEFT JOIN `epms_projects` p ON ot.project_id = p.id";
        
        $params = [];
        $conditions = [];
        
        if (!empty($filters['status'])) {
            $conditions[] = "ot.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['employee_id'])) {
            $conditions[] = "ot.employee_id = ?";
            $params[] = $filters['employee_id'];
        }
        
        if (!empty($filters['month'])) {
            $conditions[] = "DATE_FORMAT(ot.ot_date, '%Y-%m') = ?";
            $params[] = $filters['month'];
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }
        
        $sql .= " ORDER BY ot.ot_date DESC";
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getRequestById($id) {
        $sql = "SELECT ot.*, CONCAT(e.first_name, ' ', e.last_name) as empName, e.empEmail
                FROM `epms_overtime_requests` ot
                JOIN `pc_tbl_employee` e ON ot.employee_id = e.id
                WHERE ot.id = ?";
        return $this->db->fetch($sql, [$id]);
    }
    
    public function updateStatus($id, $status, $adminId, $remarks) {
        $sql = "UPDATE `epms_overtime_requests` 
                SET `status` = ?, `admin_remarks` = ?, `action_by` = ?, `action_date` = NOW() 
                WHERE `id` = ?";
        $this->db->query($sql, [$status, $remarks, $adminId, $id]);
    }
    
    public function getOvertimeStats($employeeId) {
        $sql = "SELECT 
                    SUM(CASE WHEN status = 'approved' THEN ot_hours ELSE 0 END) as total_approved_hours,
                    SUM(CASE WHEN status = 'pending' THEN ot_hours ELSE 0 END) as total_pending_hours,
                    COUNT(*) as total_requests
                FROM `epms_overtime_requests` WHERE employee_id = ?";
        return $this->db->fetch($sql, [$employeeId]);
    }
}
