<?php

namespace App\Models;

use CodeIgniter\Model;

class EventParticipantModel extends Model
{
    protected $table            = 'event_participants';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['event_id', 'employee_id', 'chest_number', 'created_at'];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = ''; // No updated_at needed for pivot-like table

    public function getParticipantsWithDetails($eventId)
    {
        return $this->select('event_participants.*, pc_tbl_employee.first_name, pc_tbl_employee.last_name, pc_tbl_employee.profile_image, pc_tbl_employee.empDesignation')
                    ->join('pc_tbl_employee', 'pc_tbl_employee.id = event_participants.employee_id')
                    ->where('event_participants.event_id', $eventId)
                    ->findAll();
    }
}
