<?php

namespace App\Models;

use CodeIgniter\Model;

class ProjectEmployee extends Model
{
    protected $table            = 'project_employees';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['project_id', 'employee_id', 'assigned_at'];

    public function assign($projectId, $employeeId)
    {
        $data = [
            'project_id'  => $projectId,
            'employee_id' => $employeeId,
            'assigned_at' => date('Y-m-d H:i:s')
        ];

        // 1. New Table Insertion (project_employees)
        $exists = $this->where('project_id', $projectId)
                       ->where('employee_id', $employeeId)
                       ->first();

        $inserted = false;
        if (!$exists) {
            $this->insert($data);
            $inserted = true;
        }

        // 2. Legacy Table Insertion (epms_project_assignments)
        // Check if exists in legacy table using raw SQL to be safe regardless of Model linkage
        $db = \Config\Database::connect();
        $legacyBuilder = $db->table('epms_project_assignments');
        $legacyExists = $legacyBuilder->where('project_id', $projectId)
                                      ->where('employee_id', $employeeId)
                                      ->countAllResults();
        
        if ($legacyExists == 0) {
            $legacyBuilder->insert([
                'project_id' => $projectId,
                'employee_id' => $employeeId,
                'assigned_date' => date('Y-m-d')
            ]);
            // If it wasn't in legacy but was in new, we effectively "assigned" it to legacy now.
            // We consider it a success if we added it to at least one (or if it was effectively new).
            // But to avoid "Already assigned" message if it was only missing in one, let's track carefully.
            $inserted = true; 
        }

        return $inserted;
    }

    public function getEmployeesByProject($projectId)
    {
        return $this->db->table('project_employees')
                        ->join('pc_tbl_employee', 'pc_tbl_employee.id = project_employees.employee_id')
                        ->where('project_employees.project_id', $projectId)
                        ->select('pc_tbl_employee.id, pc_tbl_employee.empName, pc_tbl_employee.empEmail, pc_tbl_employee.empDesignation')
                        ->get()
                        ->getResultArray();
    }

    public function getAllAssignments()
    {
        return $this->db->table('project_employees')
                        ->join('pc_tbl_employee', 'pc_tbl_employee.id = project_employees.employee_id')
                        ->select('project_employees.project_id, pc_tbl_employee.id as emp_id, pc_tbl_employee.empName, pc_tbl_employee.profile_image as avatar')
                        ->get()
                        ->getResultArray();
    }
}
