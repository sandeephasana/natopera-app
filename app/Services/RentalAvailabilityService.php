<?php

namespace App\Services;

/**
 * RentalAvailabilityService — the single authoritative availability/conflict
 * check for a rental studio slot (date + location + time window) at a school.
 *
 * Before this service, "is this slot free?" was answered inconsistently (or
 * not at all): Calendar::book() checked nato_rental_schedules only,
 * AdditionalHours::store() checked nothing, and a duplicate, unused
 * AdditionalHoursModel::getConflicts() existed as dead code. This service is
 * now the one place that answers the question, by consulting every source
 * that can actually occupy a studio at this school:
 *
 *   - nato_rental_schedules (recurring bookings, both origin='booking' and
 *     origin='agreement' rows), with nato_rental_session_overrides applied
 *     so a cancelled/rescheduled-away occurrence doesn't falsely block, and
 *     a makeup occurrence landing on this date does block.
 *   - nato_classes, via BusinessRules::classesOnDate() (reused, not
 *     reimplemented).
 *   - nato_events for the school on that date (events carry no location in
 *     this schema, so they block every studio on their date/time).
 *   - nato_additional_hours: other approved requests always block; other
 *     pending requests block too (soft — prevents two pending requests
 *     racing for the same slot; the first approved wins).
 *
 * Holidays: no data source exists for studio/rental scheduling in this
 * codebase (the HR `Holiday` model is the unrelated employee-leave module,
 * a different tenant concept) — deliberately a no-op, not faked.
 */
class RentalAvailabilityService
{
    /** Default pickable studio-hours window when none is specified. */
    public const DEFAULT_DAY_START = '08:00:00';
    public const DEFAULT_DAY_END   = '21:00:00';

    private \CodeIgniter\Database\BaseConnection $db;
    private BusinessRules $rules;

    public function __construct()
    {
        $this->db    = \Config\Database::connect();
        $this->rules = new BusinessRules();
    }

    public function isAvailable(int $schoolId, ?int $locationId, string $date, string $start, string $end, ?int $excludeAdditionalHoursId = null): bool
    {
        return empty($this->conflicts($schoolId, $locationId, $date, $start, $end, $excludeAdditionalHoursId));
    }

    /**
     * @return list<array{type:string,label:string,start:string,end:string}> empty = available
     */
    public function conflicts(
        int $schoolId,
        ?int $locationId,
        string $date,
        string $start,
        string $end,
        ?int $excludeAdditionalHoursId = null,
        ?array $excludeOccurrence = null   // ['schedule_id'=>int,'date'=>'Y-m-d'] — the occurrence being moved never conflicts with itself
    ): array {
        $conflicts = [];
        $dow = (int) date('w', strtotime($date));

        // ── Recurring rental schedules (both origins), overlap-tested ────────
        $sb = $this->db->table('nato_rental_schedules rs')
            ->select('rs.id, rs.start_time, rs.end_time, rs.label, a.name AS affiliate_name')
            ->join('nato_tenants a', 'a.id = rs.affiliate_id', 'left')
            ->where('rs.school_id', $schoolId)
            ->where('rs.day_of_week', $dow)
            ->where('rs.status !=', 'inactive')
            ->where('rs.start_time <', $end)
            ->where('rs.end_time >', $start);
        if ($locationId) {
            $sb->groupStart()->where('rs.location_id', $locationId)->orWhere('rs.location_id', null)->groupEnd();
        }
        $schedules = $sb->get()->getResultArray();

        if ($schedules) {
            $ids = array_column($schedules, 'id');
            $overrides = $this->db->table('nato_rental_session_overrides')
                ->whereIn('rental_schedule_id', $ids)
                ->where('original_date', $date)
                ->where('status', 'active')
                ->get()->getResultArray();
            $overrideByScheduleId = [];
            foreach ($overrides as $o) {
                $overrideByScheduleId[(int) $o['rental_schedule_id']] = $o;
            }

            foreach ($schedules as $s) {
                // the session being rescheduled: its own slot on its own date is being vacated, not double-booked
                if ($excludeOccurrence && (int) $s['id'] === (int) $excludeOccurrence['schedule_id'] && $date === $excludeOccurrence['date']) {
                    continue;
                }
                $ovr = $overrideByScheduleId[(int) $s['id']] ?? null;
                // cancelled / missed / rescheduled-away: this occurrence never happens at its original slot.
                if ($ovr && in_array($ovr['action'], ['cancelled', 'missed', 'rescheduled'], true)) {
                    continue;
                }
                $conflicts[] = [
                    'type'  => 'schedule',
                    'label' => trim(($s['affiliate_name'] ?? 'Booking') . ' · ' . ($s['label'] ?: 'Studio booking')),
                    'start' => substr($s['start_time'], 0, 5),
                    'end'   => substr($s['end_time'], 0, 5),
                ];
            }
        }

        // ── Makeup occurrences landing on THIS date (from any schedule) ──────
        $mb = $this->db->table('nato_rental_session_overrides o')
            ->select('o.makeup_start, o.makeup_end, o.makeup_location_id, rs.location_id, a.name AS affiliate_name')
            ->join('nato_rental_schedules rs', 'rs.id = o.rental_schedule_id', 'inner')
            ->join('nato_tenants a', 'a.id = rs.affiliate_id', 'left')
            ->where('o.status', 'active')
            ->where('o.action', 'rescheduled')
            ->where('o.makeup_date', $date)
            ->where('rs.school_id', $schoolId)
            ->where('o.makeup_start <', $end)
            ->where('o.makeup_end >', $start);
        if ($excludeOccurrence) {
            // re-rescheduling the SAME occurrence replaces its earlier makeup, so that makeup never blocks itself
            $mb->groupStart()->where('o.rental_schedule_id !=', (int) $excludeOccurrence['schedule_id'])
                ->orWhere('o.original_date !=', $excludeOccurrence['date'])->groupEnd();
        }
        if ($locationId) {
            // Exact makeup-location match, or a makeup with no location of its
            // own falls back to its schedule's usual studio.
            $mb->groupStart()
                ->where('o.makeup_location_id', $locationId)
                ->orGroupStart()->where('o.makeup_location_id', null)->where('rs.location_id', $locationId)->groupEnd()
            ->groupEnd();
        }
        foreach ($mb->get()->getResultArray() as $m) {
            $conflicts[] = [
                'type'  => 'makeup',
                'label' => trim(($m['affiliate_name'] ?? 'Booking') . ' · Makeup session'),
                'start' => substr($m['makeup_start'], 0, 5),
                'end'   => substr($m['makeup_end'], 0, 5),
            ];
        }

        // ── Classes (reused, not reimplemented) ──────────────────────────────
        foreach ($this->rules->classesOnDate($schoolId, $date, $locationId) as $c) {
            if (!empty($c['start_time']) && !empty($c['end_time']) && $c['start_time'] < $end && $c['end_time'] > $start) {
                $conflicts[] = [
                    'type'  => 'class',
                    'label' => 'Class: ' . $c['name'],
                    'start' => substr($c['start_time'], 0, 5),
                    'end'   => substr($c['end_time'], 0, 5),
                ];
            }
        }

        // ── School events (no location granularity in this schema) ──────────
        $events = $this->db->table('nato_events')
            ->where('tenant_id', $schoolId)
            ->where('event_date', $date)
            ->where('status !=', 'cancelled')
            ->where('start_time IS NOT NULL', null, false)
            ->where('end_time IS NOT NULL', null, false)
            ->where('start_time <', $end)
            ->where('end_time >', $start)
            ->get()->getResultArray();
        foreach ($events as $e) {
            $conflicts[] = [
                'type'  => 'event',
                'label' => 'Event: ' . $e['name'],
                'start' => substr($e['start_time'], 0, 5),
                'end'   => substr($e['end_time'], 0, 5),
            ];
        }

        // ── Other additional-hours requests: approved always, pending too ────
        $ab = $this->db->table('nato_additional_hours')
            ->where('school_id', $schoolId)
            ->whereIn('status', ['approved', 'pending'])
            ->where('request_date', $date)
            ->where('start_time <', $end)
            ->where('end_time >', $start);
        if ($locationId) {
            $ab->groupStart()->where('location_id', $locationId)->orWhere('location_id', null)->groupEnd();
        }
        if ($excludeAdditionalHoursId) {
            $ab->where('id !=', $excludeAdditionalHoursId);
        }
        foreach ($ab->get()->getResultArray() as $row) {
            $conflicts[] = [
                'type'  => 'additional_hours',
                'label' => ($row['status'] === 'approved' ? 'Approved' : 'Pending') . ' additional-hours request',
                'start' => substr($row['start_time'], 0, 5),
                'end'   => substr($row['end_time'], 0, 5),
            ];
        }

        // Holiday: no data source exists for studio scheduling — intentional no-op.

        return $conflicts;
    }

    /**
     * Free vs occupied ranges for one date/location, for the "select a date,
     * see available slots" picker. Never hardcoded — every range comes from
     * conflicts() against the real data.
     *
     * @return array{available:list<array{start:string,end:string}>, occupied:list<array{start:string,end:string,label:string}>}
     */
    public function availableSlots(
        int $schoolId,
        ?int $locationId,
        string $date,
        string $dayStart = self::DEFAULT_DAY_START,
        string $dayEnd = self::DEFAULT_DAY_END
    ): array {
        $conflicts = $this->conflicts($schoolId, $locationId, $date, $dayStart, $dayEnd);

        $windowStart = substr($dayStart, 0, 5);
        $windowEnd   = substr($dayEnd, 0, 5);

        $ranges = [];
        foreach ($conflicts as $c) {
            $s = max($c['start'], $windowStart);
            $e = min($c['end'], $windowEnd);
            if ($s < $e) {
                $ranges[] = ['start' => $s, 'end' => $e, 'label' => $c['label']];
            }
        }
        usort($ranges, fn ($a, $b) => $a['start'] <=> $b['start']);

        $merged = [];
        foreach ($ranges as $r) {
            $last = $merged ? array_key_last($merged) : null;
            if ($last !== null && $r['start'] <= $merged[$last]['end']) {
                $merged[$last]['end'] = max($merged[$last]['end'], $r['end']);
            } else {
                $merged[] = $r;
            }
        }

        $available = [];
        $cursor = $windowStart;
        foreach ($merged as $m) {
            if ($m['start'] > $cursor) {
                $available[] = ['start' => $cursor, 'end' => $m['start']];
            }
            $cursor = max($cursor, $m['end']);
        }
        if ($cursor < $windowEnd) {
            $available[] = ['start' => $cursor, 'end' => $windowEnd];
        }

        return [
            'available' => $available,
            'occupied'  => array_map(fn ($m) => ['start' => $m['start'], 'end' => $m['end'], 'label' => $m['label']], $merged),
        ];
    }
}
