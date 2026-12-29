<?php

namespace App\Models;

use CodeIgniter\Model;

class AdditionalHoursModel extends Model
{
    protected $table         = 'nato_additional_hours';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'affiliate_id', 'school_id', 'location_id',
        'request_date', 'start_time', 'end_time',
        'reason', 'status', 'reviewed_by', 'reviewed_at', 'notes',
    ];

    // ── Fetch list with joined names ──────────────────────────────────────

    public function getRequests(array $filters = []): array
    {
        $b = $this->db->table('nato_additional_hours ah')
            ->select('ah.*,
                      a.name  AS affiliate_name,
                      a.logo  AS affiliate_logo,
                      s.name  AS school_name,
                      l.name  AS location_name,
                      CONCAT(rv.first_name," ",rv.last_name) AS reviewed_by_name,
                      TIMESTAMPDIFF(MINUTE, ah.start_time, ah.end_time) AS duration_minutes')
            ->join('nato_tenants a',   'a.id = ah.affiliate_id',  'left')
            ->join('nato_tenants s',   's.id = ah.school_id',     'left')
            ->join('nato_locations l', 'l.id = ah.location_id',   'left')
            ->join('nato_users rv',    'rv.id = ah.reviewed_by',  'left');

        if (!empty($filters['affiliate_id'])) $b->where('ah.affiliate_id', $filters['affiliate_id']);
        if (!empty($filters['school_id']))    $b->where('ah.school_id',    $filters['school_id']);
        if (!empty($filters['status']))       $b->where('ah.status',       $filters['status']);
        if (!empty($filters['date_from']))    $b->where('ah.request_date >=', $filters['date_from']);
        if (!empty($filters['date_to']))      $b->where('ah.request_date <=', $filters['date_to']);

        return $b->orderBy('ah.request_date', 'DESC')
                 ->orderBy('ah.start_time',   'ASC')
                 ->get()->getResultArray();
    }

    // ── Single request with full joins ────────────────────────────────────

    public function getRequestById(int $id): ?array
    {
        $row = $this->db->table('nato_additional_hours ah')
            ->select('ah.*,
                      a.name  AS affiliate_name,
                      a.logo  AS affiliate_logo,
                      s.name  AS school_name,
                      l.name  AS location_name,
                      CONCAT(rv.first_name," ",rv.last_name) AS reviewed_by_name,
                      TIMESTAMPDIFF(MINUTE, ah.start_time, ah.end_time) AS duration_minutes')
            ->join('nato_tenants a',   'a.id = ah.affiliate_id',  'left')
            ->join('nato_tenants s',   's.id = ah.school_id',     'left')
            ->join('nato_locations l', 'l.id = ah.location_id',   'left')
            ->join('nato_users rv',    'rv.id = ah.reviewed_by',  'left')
            ->where('ah.id', $id)
            ->get()->getRowArray();
        return $row ?: null;
    }

    // ── Pending requests count (used in dashboards / badges) ─────────────

    public function countPending(?int $schoolId = null): int
    {
        $b = $this->db->table('nato_additional_hours')->where('status', 'pending');
        if ($schoolId) $b->where('school_id', $schoolId);
        return $b->countAllResults();
    }

    // ── Approve / Reject ─────────────────────────────────────────────────

    public function approve(int $id, int $reviewedBy, ?string $notes = null): void
    {
        $this->update($id, [
            'status'      => 'approved',
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'notes'       => $notes,
        ]);
    }

    public function reject(int $id, int $reviewedBy, ?string $notes = null): void
    {
        $this->update($id, [
            'status'      => 'rejected',
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'notes'       => $notes,
        ]);
    }

    // ── Stats ─────────────────────────────────────────────────────────────

    public function getStats(array $filters = []): array
    {
        $b = $this->db->table('nato_additional_hours');
        if (!empty($filters['school_id']))    $b->where('school_id',    $filters['school_id']);
        if (!empty($filters['affiliate_id'])) $b->where('affiliate_id', $filters['affiliate_id']);

        $rows  = $b->select('status, COUNT(*) AS cnt')->groupBy('status')->get()->getResultArray();
        $stats = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'total' => 0];
        foreach ($rows as $r) {
            $stats[$r['status']] = (int) $r['cnt'];
            $stats['total']     += (int) $r['cnt'];
        }

        // Total approved hours this calendar month — use date range, not LIKE
        $monthStart = date('Y-m-01');
        $monthEnd   = date('Y-m-t');

        $b2 = $this->db->table('nato_additional_hours')
            ->select('start_time, end_time')
            ->where('status', 'approved')
            ->where('request_date >=', $monthStart)
            ->where('request_date <=', $monthEnd);
        if (!empty($filters['school_id']))    $b2->where('school_id',    $filters['school_id']);
        if (!empty($filters['affiliate_id'])) $b2->where('affiliate_id', $filters['affiliate_id']);

        $hrs = 0;
        foreach ($b2->get()->getResultArray() as $r) {
            $diff = strtotime($r['end_time']) - strtotime($r['start_time']);
            if ($diff > 0) $hrs += $diff / 3600;
        }
        $stats['approved_hours_month'] = round($hrs, 1);

        return $stats;
    }

    // Availability/conflict checking now lives in one place:
    // App\Services\RentalAvailabilityService (checks schedules, session
    // overrides, classes, events and other additional-hours requests — this
    // model's previous getConflicts() only looked at nato_rental_schedules
    // and was unused dead code).
}
