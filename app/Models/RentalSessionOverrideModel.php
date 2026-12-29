<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Per-occurrence overrides for recurring rental bookings (makeup / reschedule /
 * cancel a single dated session). NEVER touches nato_rental_schedules — the
 * recurring pattern is preserved; this only annotates/​redirects one occurrence.
 */
class RentalSessionOverrideModel extends Model
{
    protected $table         = 'nato_rental_session_overrides';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields  = [
        'rental_schedule_id', 'affiliate_id', 'school_id', 'original_date', 'action',
        'makeup_date', 'makeup_start', 'makeup_end', 'makeup_location_id', 'reason',
        'status', 'created_by', 'created_at', 'updated_at',
    ];

    /** Active overrides touching [$from,$to] (original OR makeup date), with makeup location name. */
    public function forRange(array $scheduleIds, string $from, string $to): array
    {
        if (!$scheduleIds) return [];
        return $this->db->table('nato_rental_session_overrides o')
            ->select('o.*, l.name AS makeup_location_name')
            ->join('nato_locations l', 'l.id = o.makeup_location_id', 'left')
            ->whereIn('o.rental_schedule_id', $scheduleIds)
            ->where('o.status', 'active')
            ->groupStart()
                ->where('o.original_date >=', $from)->where('o.original_date <=', $to)
            ->orGroupStart()
                ->where('o.makeup_date >=', $from)->where('o.makeup_date <=', $to)
            ->groupEnd()
            ->groupEnd()
            ->get()->getResultArray();
    }

    /** Full makeup/cancel history for one booking (newest first). */
    public function forSchedule(int $scheduleId): array
    {
        return $this->db->table('nato_rental_session_overrides o')
            ->select('o.*, l.name AS makeup_location_name')
            ->join('nato_locations l', 'l.id = o.makeup_location_id', 'left')
            ->where('o.rental_schedule_id', $scheduleId)->where('o.status', 'active')
            ->orderBy('o.original_date', 'DESC')->get()->getResultArray();
    }

    /** Create or replace the override for a specific occurrence (unique per schedule+date). */
    public function upsert(array $data): int
    {
        $existing = $this->where('rental_schedule_id', $data['rental_schedule_id'])
            ->where('original_date', $data['original_date'])->first();
        if ($existing) {
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->update($existing['id'], $data);
            return (int) $existing['id'];
        }
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->insert($data);
        return (int) $this->getInsertID();
    }
}
