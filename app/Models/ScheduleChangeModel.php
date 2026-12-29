<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * ScheduleChangeModel — Phase 7A Step 23E
 * Rental affiliate requests to move a weekly schedule slot to another day;
 * school approves/rejects, and on approval the underlying slot is updated.
 */
class ScheduleChangeModel extends Model
{
    protected $table         = 'nato_schedule_change_requests';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'rental_schedule_id', 'affiliate_id', 'school_id', 'original_day', 'new_day',
        'start_time', 'end_time', 'reason', 'status', 'reviewed_by', 'reviewed_at', 'created_at',
    ];

    private const DAYS = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];

    public function getRequests(array $filters = []): array
    {
        $b = $this->db->table('nato_schedule_change_requests r')
            ->select('r.*,
                      a.name AS affiliate_name, s.name AS school_name,
                      rs.label AS slot_label, l.name AS location_name,
                      CONCAT(u.first_name," ",u.last_name) AS reviewer')
            ->join('nato_tenants a',           'a.id = r.affiliate_id',        'left')
            ->join('nato_tenants s',           's.id = r.school_id',           'left')
            ->join('nato_rental_schedules rs', 'rs.id = r.rental_schedule_id', 'left')
            ->join('nato_locations l',         'l.id = rs.location_id',        'left')
            ->join('nato_users u',             'u.id = r.reviewed_by',         'left');

        if (!empty($filters['school_id']))    $b->where('r.school_id', $filters['school_id']);
        if (!empty($filters['affiliate_id'])) $b->where('r.affiliate_id', $filters['affiliate_id']);
        if (!empty($filters['status']))       $b->where('r.status', $filters['status']);

        return $b->orderBy('r.status', 'ASC')->orderBy('r.created_at', 'DESC')->get()->getResultArray();
    }

    public function getById(int $id): ?array
    {
        $row = $this->db->table('nato_schedule_change_requests')->where('id', $id)->get()->getRowArray();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_schedule_change_requests')->insert($data);
        return (int) $this->db->insertID();
    }

    /** Approve: apply the new day/time to the underlying schedule slot. */
    public function approve(int $id, int $reviewerId): bool
    {
        $r = $this->getById($id);
        if (!$r || $r['status'] !== 'pending') return false;

        $this->db->table('nato_rental_schedules')->where('id', $r['rental_schedule_id'])->update([
            'day_of_week' => $r['new_day'],
            'start_time'  => $r['start_time'],
            'end_time'    => $r['end_time'],
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        $this->db->table('nato_schedule_change_requests')->where('id', $id)->update([
            'status' => 'approved', 'reviewed_by' => $reviewerId, 'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
        return true;
    }

    public function reject(int $id, int $reviewerId): bool
    {
        $r = $this->getById($id);
        if (!$r || $r['status'] !== 'pending') return false;
        $this->db->table('nato_schedule_change_requests')->where('id', $id)->update([
            'status' => 'rejected', 'reviewed_by' => $reviewerId, 'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
        return true;
    }

    /** Active schedule slots for the move-request dropdown. */
    public function movableSlots(?int $schoolId, ?int $affiliateId): array
    {
        $b = $this->db->table('nato_rental_schedules rs')
            ->select('rs.id, rs.affiliate_id, rs.school_id, rs.day_of_week, rs.start_time, rs.end_time, rs.label,
                      a.name AS affiliate_name, l.name AS location_name')
            ->join('nato_tenants a',   'a.id = rs.affiliate_id', 'left')
            ->join('nato_locations l', 'l.id = rs.location_id',  'left')
            ->where('rs.status !=', 'inactive');
        if ($schoolId)    $b->where('rs.school_id', $schoolId);
        if ($affiliateId) $b->where('rs.affiliate_id', $affiliateId);
        return $b->orderBy('rs.day_of_week')->orderBy('rs.start_time')->get()->getResultArray();
    }

    public function getStats(?int $schoolId, ?int $affiliateId = null): array
    {
        $base = function () use ($schoolId, $affiliateId) {
            $b = $this->db->table('nato_schedule_change_requests');
            if ($schoolId)    $b->where('school_id', $schoolId);
            if ($affiliateId) $b->where('affiliate_id', $affiliateId);   // an affiliate sees only its own counts
            return $b;
        };
        return [
            'pending'  => $base()->where('status', 'pending')->countAllResults(),
            'approved' => $base()->where('status', 'approved')->countAllResults(),
            'rejected' => $base()->where('status', 'rejected')->countAllResults(),
        ];
    }

    public static function dayName(?int $d): string
    {
        return ($d === null) ? '—' : (self::DAYS[$d] ?? '?');
    }
}
