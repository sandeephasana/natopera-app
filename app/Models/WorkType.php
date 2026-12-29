<?php

namespace App\Models;

use CodeIgniter\Model;

class WorkType extends Model
{
    protected $table = 'epms_work_types';
    protected $primaryKey = 'id';
    protected $allowedFields = ['name', 'description', 'color_class', 'status'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = ''; // No updated_at in schema yet

    public function getAllWorkTypes($status = 'active')
    {
        if ($status) {
            return $this->where('status', $status)->findAll();
        }
        return $this->findAll();
    }
}
