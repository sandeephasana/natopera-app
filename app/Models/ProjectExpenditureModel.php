<?php

namespace App\Models;

use CodeIgniter\Model;

class ProjectExpenditureModel extends Model
{
    protected $table            = 'epms_project_expenditures';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['project_id', 'date', 'purpose', 'amount', 'created_at'];

    // Dates
    protected $useTimestamps = false; // Using database default for created_at

    public function getExpendituresByProject($projectId)
    {
        return $this->where('project_id', $projectId)
                    ->orderBy('date', 'DESC')
                    ->findAll();
    }

    public function getTotalExpenditure($projectId)
    {
        $result = $this->selectSum('amount')
                       ->where('project_id', $projectId)
                       ->first();
        return $result['amount'] ?? 0;
    }
}
