<?php

namespace App\Models;

use CodeIgniter\Model;

class RentalScheduleModel extends Model
{
    protected $table         = 'nato_rental_schedules';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'affiliate_id', 'school_id', 'agreement_id', 'location_id',
        'day_of_week', 'start_time', 'end_time',
        'label', 'status', 'notes', 'approved_by', 'approved_at',
        // V7.1.000 — 'booking' (affiliate-booked slot) | 'agreement' (the recurring
        // weekly schedule defined inside a rental agreement; migration 70).
        'origin',
    ];

    private const DAY_NAMES = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];

    // ── Get full schedule with names ─────────────────────────────────────

    public function getSchedules(array $filters = []): array
    {
        $b = $this->db->table('nato_rental_schedules rs')
            ->select('rs.*,
                      a.name AS affiliate_name, a.logo AS affiliate_logo,
                      s.name AS school_name,
                      l.name AS location_name,
                      CONCAT(u.first_name," ",u.last_name) AS approved_by_name')
            ->join('nato_tenants a',   'a.id = rs.affiliate_id',  'left')
            ->join('nato_tenants s',   's.id = rs.school_id',     'left')
            ->join('nato_locations l', 'l.id = rs.location_id',   'left')
            ->join('nato_users u',     'u.id = rs.approved_by',   'left');

        if (!empty($filters['affiliate_id'])) $b->where('rs.affiliate_id', $filters['affiliate_id']);
        if (!empty($filters['school_id']))    $b->where('rs.school_id',    $filters['school_id']);
        if (!empty($filters['location_id']))  $b->where('rs.location_id',  $filters['location_id']);
        if (!empty($filters['status']))       $b->where('rs.status',       $filters['status']);
        if (isset($filters['day_of_week']))   $b->where('rs.day_of_week',  $filters['day_of_week']);

        return $b->orderBy('rs.day_of_week', 'ASC')
                 ->orderBy('rs.start_time',  'ASC')
                 ->get()->getResultArray();
    }

    // ── Weekly grid: slots grouped by day ────────────────────────────────

    public function getWeeklyGrid(int $schoolId, ?int $affiliateId = null): array
    {
        $filters = ['school_id' => $schoolId];
        if ($affiliateId) $filters['affiliate_id'] = $affiliateId;

        $rows  = $this->getSchedules($filters);
        $grid  = array_fill(0, 7, []);

        foreach ($rows as $row) {
            $grid[(int)$row['day_of_week']][] = $row;
        }
        return $grid;
    }

    // ── Check slot availability ──────────────────────────────────────────
    // Returns conflicting slots (same school + location + day that overlap in time)

    public function getConflicts(int $schoolId, ?int $locationId, int $dayOfWeek, string $startTime, string $endTime, ?int $excludeId = null): array
    {
        $b = $this->db->table('nato_rental_schedules rs')
            ->select('rs.*, a.name AS affiliate_name, l.name AS location_name')
            ->join('nato_tenants a',   'a.id = rs.affiliate_id', 'left')
            ->join('nato_locations l', 'l.id = rs.location_id',  'left')
            ->where('rs.school_id',   $schoolId)
            ->where('rs.day_of_week', $dayOfWeek)
            ->where('rs.status !=',   'inactive')
            ->groupStart()
                // overlap test: existing.start < new.end AND existing.end > new.start
                // values passed as bound params (auto-escaped) to prevent SQL injection
                ->where('rs.start_time <', $endTime)
                ->where('rs.end_time >',   $startTime)
            ->groupEnd();

        if ($locationId) $b->where('rs.location_id', $locationId);
        if ($excludeId)  $b->where('rs.id !=', $excludeId);

        return $b->get()->getResultArray();
    }

    // ── Availability grid: free vs occupied per studio per hour ──────────

    public function getStudioAvailability(int $schoolId, int $dayOfWeek): array
    {
        $rows = $this->db->table('nato_rental_schedules rs')
            ->select('rs.affiliate_id, rs.start_time, rs.end_time, rs.label, rs.status,
                      a.name AS affiliate_name,
                      l.id AS location_id, l.name AS location_name')
            ->join('nato_tenants a',   'a.id = rs.affiliate_id', 'left')
            ->join('nato_locations l', 'l.id = rs.location_id',  'left')
            ->where('rs.school_id',   $schoolId)
            ->where('rs.day_of_week', $dayOfWeek)
            ->where('rs.status !=',   'inactive')
            ->orderBy('l.name', 'ASC')
            ->orderBy('rs.start_time', 'ASC')
            ->get()->getResultArray();

        // Group by location
        $byLocation = [];
        foreach ($rows as $r) {
            $locKey = $r['location_id'] ?: 0;
            $locName = $r['location_name'] ?: 'General Studio';
            $byLocation[$locKey]['name']   = $locName;
            $byLocation[$locKey]['slots'][] = $r;
        }
        return $byLocation;
    }

    // ── Approve a slot ───────────────────────────────────────────────────

    public function approve(int $id, int $approvedBy): void
    {
        $this->update($id, [
            'status'      => 'active',
            'approved_by' => $approvedBy,
            'approved_at' => date('Y-m-d H:i:s'),
        ]);
    }

    // ── Summary stats for a school ───────────────────────────────────────

    public function getSchoolStats(int $schoolId): array
    {
        $db = $this->db;
        return [
            'total_slots'   => $db->table('nato_rental_schedules')->where('school_id',$schoolId)->countAllResults(),
            'active_slots'  => $db->table('nato_rental_schedules')->where('school_id',$schoolId)->where('status','active')->countAllResults(),
            'pending'       => $db->table('nato_rental_schedules')->where('school_id',$schoolId)->where('status','pending_approval')->countAllResults(),
            'affiliates'    => $db->table('nato_rental_schedules')->select('affiliate_id')->where('school_id',$schoolId)->groupBy('affiliate_id')->countAllResults(),
        ];
    }

    // ── Summary stats for an affiliate ───────────────────────────────────

    public function getAffiliateStats(int $affiliateId): array
    {
        $db = $this->db;
        return [
            'total_slots'  => $db->table('nato_rental_schedules')->where('affiliate_id',$affiliateId)->countAllResults(),
            'active_slots' => $db->table('nato_rental_schedules')->where('affiliate_id',$affiliateId)->where('status','active')->countAllResults(),
            'pending'      => $db->table('nato_rental_schedules')->where('affiliate_id',$affiliateId)->where('status','pending_approval')->countAllResults(),
            'hours_week'   => $this->calcWeeklyHours($affiliateId),
        ];
    }

    private function calcWeeklyHours(int $affiliateId): float
    {
        $rows = $this->db->table('nato_rental_schedules')
            ->select('start_time, end_time')
            ->where('affiliate_id', $affiliateId)
            ->where('status', 'active')
            ->get()->getResultArray();
        $total = 0;
        foreach ($rows as $r) {
            $s = strtotime($r['start_time']);
            $e = strtotime($r['end_time']);
            if ($e > $s) $total += ($e - $s) / 3600;
        }
        return round($total, 1);
    }

    public static function dayName(int $dow): string
    {
        return self::DAY_NAMES[$dow] ?? '?';
    }
}
