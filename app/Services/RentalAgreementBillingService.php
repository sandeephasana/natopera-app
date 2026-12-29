<?php

namespace App\Services;

use App\Libraries\Notifier;
use App\Models\AuditModel;
use App\Models\RentalAgreementModel;
use App\Models\RentalBillingModel;

/**
 * RentalAgreementBillingService — V7.1.000
 *
 * The recurring WEEKLY SCHEDULE inside a rental agreement, and the automatic
 * hourly invoices derived from it.
 *
 *   schedule  nato_rental_schedules rows with origin='agreement' (REUSED table;
 *             several slots per day are allowed; day_of_week 0=Sun … 6=Sat)
 *   hours     always the ACTUAL occurrences of each scheduled weekday inside a
 *             billing period, clipped to the agreement dates — never "weekly × 4"
 *   periods   weekly windows anchored on the billing start date, or calendar
 *             months; the first and last are partial when the agreement starts or
 *             ends mid-period
 *   invoice   nato_rental_payments (the affiliate's EXISTING billing — portal,
 *             submissions, approvals, partial payments) with the calculation
 *             frozen on the row (scheduled_hours, extra_hours, hourly_rate,
 *             billing_frequency, period_key, calc_snapshot); UNIQUE
 *             (agreement_id, period_key) makes a duplicate impossible
 *
 * Everything the browser sends about a schedule is re-derived here: durations,
 * weekly hours, overlaps. The controller never trusts a posted hour figure.
 */
class RentalAgreementBillingService
{
    public const DAYS = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];

    /** How far ahead periods are enumerated for an open-ended agreement. */
    private const OPEN_ENDED_MONTHS = 12;

    private \CodeIgniter\Database\BaseConnection $db;
    private RentalBillingModel $billing;

    public function __construct()
    {
        $this->db      = \Config\Database::connect();
        $this->billing = new RentalBillingModel();
    }

    // ── Schedule validation ──────────────────────────────────────────────────

    /**
     * Validate raw posted slots and compute every duration server-side.
     *
     * @param  array $days   e.g. ['1','4']       (day_of_week 0–6)
     * @param  array $starts e.g. ['10:00','14:00'] (HH:MM, 24h)
     * @param  array $ends   e.g. ['12:00','18:00']
     * @return array{ok:bool, errors:string[], slots:array<int,array{day:int,start:string,end:string,hours:float}>}
     */
    public function normalizeSlots(array $days, array $starts, array $ends): array
    {
        $errors = [];
        $slots  = [];
        $n = max(count($days), count($starts), count($ends));
        for ($i = 0; $i < $n; $i++) {
            $d = $days[$i] ?? null; $s = trim((string) ($starts[$i] ?? '')); $e = trim((string) ($ends[$i] ?? ''));
            if ($d === null || $d === '' || $s === '' || $e === '') {
                continue;                                   // an empty builder row is simply ignored
            }
            if (!is_numeric($d) || (int) $d < 0 || (int) $d > 6) {
                $errors[] = 'Slot ' . ($i + 1) . ': invalid day.'; continue;
            }
            $st = self::parseTime($s); $et = self::parseTime($e);
            if ($st === null) { $errors[] = 'Slot ' . ($i + 1) . ': invalid start time "' . $s . '".'; continue; }
            if ($et === null) { $errors[] = 'Slot ' . ($i + 1) . ': invalid end time "' . $e . '".'; continue; }
            if ($et <= $st) {
                $errors[] = self::DAYS[(int) $d] . ' ' . self::fmt($st) . ' – ' . self::fmt($et) . ': end time must be after start time.'; continue;
            }
            $hours = round(($et - $st) / 3600, 2);
            if ($hours <= 0) { $errors[] = self::DAYS[(int) $d] . ': duration must be greater than zero.'; continue; }
            $slots[] = ['day' => (int) $d, 'start' => $st, 'end' => $et, 'hours' => $hours];
        }
        // Overlap: same day, sorted by start, each must begin at or after the previous end.
        usort($slots, fn($a, $b) => [$a['day'], $a['start']] <=> [$b['day'], $b['start']]);
        for ($i = 1; $i < count($slots); $i++) {
            $p = $slots[$i - 1]; $c = $slots[$i];
            if ($p['day'] === $c['day'] && $c['start'] < $p['end']) {
                $errors[] = self::DAYS[$c['day']] . ': ' . self::fmt($c['start']) . ' – ' . self::fmt($c['end']) . ' overlaps ' . self::fmt($p['start']) . ' – ' . self::fmt($p['end']) . '.';
            }
        }
        return ['ok' => !$errors, 'errors' => array_values(array_unique($errors)), 'slots' => $slots];
    }

    /** Total scheduled hours in one week. */
    public static function weeklyHours(array $slots): float
    {
        return round(array_sum(array_map(fn($s) => (float) $s['hours'], $slots)), 2);
    }

    // ── Schedule persistence (nato_rental_schedules, origin='agreement') ─────

    /** The agreement's recurring slots (normalized shape + row id), ordered by day/time. */
    public function slotsFor(int $agreementId): array
    {
        $rows = $this->db->table('nato_rental_schedules')
            ->where('agreement_id', $agreementId)->where('origin', 'agreement')->where('status', 'active')
            ->orderBy('day_of_week')->orderBy('start_time')->get()->getResultArray();
        return array_map(fn($r) => [
            'id' => (int) $r['id'], 'day' => (int) $r['day_of_week'],
            'start' => self::secs($r['start_time']), 'end' => self::secs($r['end_time']),
            'hours' => round((self::secs($r['end_time']) - self::secs($r['start_time'])) / 3600, 2),
            'label' => $r['label'], 'location_id' => $r['location_id'],
        ], $rows);
    }

    /**
     * Replace the agreement's recurring schedule. Only origin='agreement' rows of
     * THIS agreement are touched — affiliate-booked slots are never affected.
     */
    public function saveSlots(array $agreement, array $slots, ?int $userId = null): void
    {
        $id = (int) $agreement['id'];
        $this->db->table('nato_rental_schedules')->where('agreement_id', $id)->where('origin', 'agreement')->delete();
        $now = date('Y-m-d H:i:s');
        foreach ($slots as $s) {
            $this->db->table('nato_rental_schedules')->insert([
                'affiliate_id' => (int) $agreement['rental_affiliate_id'],
                'school_id'    => (int) $agreement['school_id'],
                'agreement_id' => $id,
                'origin'       => 'agreement',
                'day_of_week'  => (int) $s['day'],
                'start_time'   => self::fmt24($s['start']),
                'end_time'     => self::fmt24($s['end']),
                'label'        => 'Agreement schedule',
                'status'       => 'active',
                'approved_by'  => $userId,
                'approved_at'  => $now,
                'created_at'   => $now,
            ]);
        }
    }

    // ── Billing periods ──────────────────────────────────────────────────────

    /**
     * Every billing period of an agreement, clipped to its dates.
     *   weekly  → consecutive 7-day windows anchored on billing_start_date
     *             (else the agreement start); key W-<anchor date>
     *   monthly → calendar months; key M-YYYY-MM
     * The first/last periods are partial when the agreement starts or ends
     * mid-window. Open-ended agreements are enumerated OPEN_ENDED_MONTHS ahead.
     *
     * @return list<array{key:string,label:string,start:string,end:string,anchor:string}>
     */
    public function periods(array $ag, ?string $stopAt = null): array
    {
        $agStart = (string) $ag['agreement_start_date'];
        $agEnd   = $ag['agreement_end_date'] ?: null;
        $anchor  = ($ag['billing_start_date'] ?: $agStart);
        if ($anchor < $agStart) {                  // billing cannot begin before the agreement exists
            $anchor = $agStart;
        }
        // $last clips every period to the agreement (or the open-ended horizon);
        // $stopAt only limits how far the enumeration goes — a period that has
        // started by $stopAt is returned WHOLE, never cut at $stopAt.
        $last = $agEnd ?: date('Y-m-d', strtotime($anchor . ' +' . self::OPEN_ENDED_MONTHS . ' months'));
        $stop = ($stopAt !== null && $stopAt < $last) ? $stopAt : $last;
        $out = [];
        if (($ag['billing_frequency'] ?? 'monthly') === 'weekly') {
            $cursor = $anchor;
            while ($cursor <= $stop) {
                $pEnd = date('Y-m-d', strtotime($cursor . ' +6 days'));
                $cs = max($cursor, $agStart); $ce = min($pEnd, $last);
                if ($cs <= $ce) {
                    $out[] = ['key' => 'W-' . $cursor, 'anchor' => $cursor, 'start' => $cs, 'end' => $ce,
                              'label' => date('M d', strtotime($cs)) . ' – ' . date('M d, Y', strtotime($ce))];
                }
                $cursor = date('Y-m-d', strtotime($cursor . ' +7 days'));
            }
        } else {
            $cursor = date('Y-m-01', strtotime($anchor));
            while ($cursor <= $stop) {
                $mEnd = date('Y-m-t', strtotime($cursor));
                $cs = max($cursor, $anchor, $agStart); $ce = min($mEnd, $last);
                if ($cs <= $ce) {
                    $out[] = ['key' => 'M-' . date('Y-m', strtotime($cursor)), 'anchor' => $cursor, 'start' => $cs, 'end' => $ce,
                              'label' => date('F Y', strtotime($cursor))];
                }
                $cursor = date('Y-m-01', strtotime($cursor . ' +1 month'));
            }
        }
        return $out;
    }

    /**
     * Scheduled hours between two dates (inclusive): the ACTUAL occurrences of
     * each scheduled weekday. Returns the total and a per-weekday breakdown.
     *
     * @return array{hours:float, by_day:array<int,array{occurrences:int,hours:float,slot_hours:float}>, days:int}
     */
    public function hoursInPeriod(array $slots, string $from, string $to): array
    {
        $perDow = [];
        foreach ($slots as $s) {
            $perDow[(int) $s['day']] = ($perDow[(int) $s['day']] ?? 0) + (float) $s['hours'];
        }
        $byDay = []; $total = 0.0; $days = 0;
        for ($d = strtotime($from); $d <= strtotime($to); $d = strtotime('+1 day', $d)) {
            $days++;
            $dow = (int) date('w', $d);
            if (!isset($perDow[$dow])) {
                continue;
            }
            $byDay[$dow] ??= ['occurrences' => 0, 'hours' => 0.0, 'slot_hours' => round($perDow[$dow], 2)];
            $byDay[$dow]['occurrences']++;
            $byDay[$dow]['hours'] = round($byDay[$dow]['hours'] + $perDow[$dow], 2);
            $total += $perDow[$dow];
        }
        ksort($byDay);
        return ['hours' => round($total, 2), 'by_day' => $byDay, 'days' => $days];
    }

    /** Approved additional-hours requests inside a period (existing feature), billed at the same rate. */
    public function extraHoursInPeriod(int $affiliateId, int $schoolId, string $from, string $to): array
    {
        $rows = $this->db->table('nato_additional_hours')
            ->select('id, request_date, start_time, end_time')
            ->where('affiliate_id', $affiliateId)->where('school_id', $schoolId)->where('status', 'approved')
            ->where('request_date >=', $from)->where('request_date <=', $to)
            ->orderBy('request_date')->get()->getResultArray();
        $hours = 0.0; $list = [];
        foreach ($rows as $r) {
            $h = max(0, (self::secs($r['end_time']) - self::secs($r['start_time'])) / 3600);
            $hours += $h;
            $list[] = ['id' => (int) $r['id'], 'date' => $r['request_date'], 'start' => self::fmt(self::secs($r['start_time'])), 'end' => self::fmt(self::secs($r['end_time'])), 'hours' => round($h, 2)];
        }
        return ['hours' => round($hours, 2), 'list' => $list];
    }

    /** The full calculation for one period — what an invoice would contain. */
    public function computeInvoice(array $ag, array $period, ?array $slots = null): array
    {
        $slots ??= $this->slotsFor((int) $ag['id']);
        $sched = $this->hoursInPeriod($slots, $period['start'], $period['end']);
        $extra = $this->extraHoursInPeriod((int) $ag['rental_affiliate_id'], (int) $ag['school_id'], $period['start'], $period['end']);
        $rate  = round((float) $ag['hourly_rate'], 2);
        $hours = round($sched['hours'] + $extra['hours'], 2);
        return [
            'period'          => $period,
            'scheduled_hours' => $sched['hours'],
            'extra_hours'     => $extra['hours'],
            'hours'           => $hours,
            'hourly_rate'     => $rate,
            'amount'          => round($hours * $rate, 2),
            'by_day'          => $sched['by_day'],
            'extra'           => $extra['list'],
            'slots'           => array_map(fn($s) => ['day' => $s['day'], 'start' => self::fmt($s['start']), 'end' => self::fmt($s['end']), 'hours' => $s['hours']], $slots),
        ];
    }

    /** Invoices already generated for an agreement, keyed by period_key. */
    public function invoicesFor(int $agreementId): array
    {
        $rows = $this->db->table('nato_rental_payments')->where('agreement_id', $agreementId)
            ->orderBy('period_start', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $out[$r['period_key'] ?: 'legacy-' . $r['id']] = $r;
        }
        return $out;
    }

    /**
     * Preview every period with its calculation and whether an invoice exists.
     * Used by the agreement detail page.
     */
    public function preview(array $ag): array
    {
        $slots = $this->slotsFor((int) $ag['id']);
        $inv   = $this->invoicesFor((int) $ag['id']);
        $out   = [];
        foreach ($this->periods($ag) as $p) {
            $calc = $this->computeInvoice($ag, $p, $slots);
            $calc['invoice'] = $inv[$p['key']] ?? null;
            $calc['due']     = $p['start'] <= date('Y-m-d');
            $out[] = $calc;
        }
        return $out;
    }

    /**
     * Combined day-by-day occurrence list for one calendar month: the
     * agreement's recurring schedule (with reschedule/cancel/makeup overrides
     * applied, exactly as cancelledHoursInPeriod()/rescheduledNetHoursInPeriod()
     * already compute those hours — surfaced here as rows instead of totals)
     * PLUS approved additional-hours requests for the same affiliate/school
     * that month, kept as separate 'additional_hours' rows — never folded into
     * the recurring pattern, and nato_rental_schedules is never written to.
     *
     * @param  string $month "Y-m"
     * @return array{rows:list<array<string,mixed>>, regular_hours:float, additional_hours:float, total_hours:float}
     */
    public function monthlyActivity(array $ag, string $month): array
    {
        $from = $month . '-01';
        $to   = date('Y-m-t', strtotime($from));

        $slots    = $this->slotsFor((int) $ag['id']);
        $slotById = [];
        foreach ($slots as $s) {
            $slotById[$s['id']] = $s;
        }

        $overridesByOriginal = [];
        $makeups = [];
        $scheduleIds = array_column($slots, 'id');
        if ($scheduleIds) {
            $ovrs = $this->db->table('nato_rental_session_overrides')
                ->whereIn('rental_schedule_id', $scheduleIds)
                ->where('status', 'active')
                ->groupStart()
                    ->groupStart()->where('original_date >=', $from)->where('original_date <=', $to)->groupEnd()
                    ->orGroupStart()->where('makeup_date >=', $from)->where('makeup_date <=', $to)->groupEnd()
                ->groupEnd()
                ->get()->getResultArray();
            foreach ($ovrs as $o) {
                if ($o['original_date'] >= $from && $o['original_date'] <= $to) {
                    $overridesByOriginal[(int) $o['rental_schedule_id']][$o['original_date']] = $o;
                }
                if ($o['action'] === 'rescheduled' && $o['makeup_date'] && $o['makeup_date'] >= $from && $o['makeup_date'] <= $to) {
                    $makeups[] = $o;
                }
            }
        }

        $rows = [];
        $regularHours = 0.0;

        // Recurring occurrences exist ONLY inside the agreement term: clip the month window to
        // [agreement_start_date, agreement_end_date] (an open-ended agreement has no upper bound). A month wholly
        // outside the term yields no recurring rows. Same rule the calendar applies (CalendarView::clampToRange).
        [$walkFrom, $walkTo] = \App\Libraries\CalendarView::clampToRange($from, $to, $ag['agreement_start_date'] ?? null, $ag['agreement_end_date'] ?? null);

        foreach ($walkFrom === null ? [] : $slots as $s) {
            for ($d = strtotime($walkFrom); $d <= strtotime($walkTo); $d = strtotime('+1 day', $d)) {
                if ((int) date('w', $d) !== $s['day']) {
                    continue;
                }
                $date = date('Y-m-d', $d);
                $ovr  = $overridesByOriginal[$s['id']][$date] ?? null;
                if ($ovr && in_array($ovr['action'], ['cancelled', 'rescheduled'], true)) {
                    // Cancelled or moved away from its original slot — doesn't count toward regular hours.
                    $rows[] = [
                        'date' => $date, 'day_name' => date('l', $d), 'sort_start' => $s['start'],
                        'start' => self::fmt($s['start']), 'end' => self::fmt($s['end']),
                        'hours' => $s['hours'], 'type' => $ovr['action'], 'status' => $ovr['action'],
                    ];
                    continue;
                }
                // 'missed' (no formal cancellation) still bills — same rule as cancelledHoursInPeriod().
                $rows[] = [
                    'date' => $date, 'day_name' => date('l', $d), 'sort_start' => $s['start'],
                    'start' => self::fmt($s['start']), 'end' => self::fmt($s['end']),
                    'hours' => $s['hours'], 'type' => ($ovr && $ovr['action'] === 'missed') ? 'missed' : 'planned',
                    'status' => $ovr['action'] ?? 'planned',
                ];
                $regularHours += $s['hours'];
            }
        }

        foreach ($makeups as $o) {
            $s = $slotById[(int) $o['rental_schedule_id']] ?? null;
            if (!$s || !$o['makeup_start'] || !$o['makeup_end']) {
                continue;
            }
            $hours = round((self::secs($o['makeup_end']) - self::secs($o['makeup_start'])) / 3600, 2);
            $rows[] = [
                'date' => $o['makeup_date'], 'day_name' => date('l', strtotime($o['makeup_date'])), 'sort_start' => self::secs($o['makeup_start']),
                'start' => date('g:i A', strtotime($o['makeup_start'])), 'end' => date('g:i A', strtotime($o['makeup_end'])),
                'hours' => $hours, 'type' => 'makeup', 'status' => 'makeup',
            ];
            $regularHours += $hours;
        }

        // Additional-hours: approved only, kept as their own occurrence — never merged into the recurring pattern.
        $additionalHours = 0.0;
        $extra = $this->db->table('nato_additional_hours')
            ->where('affiliate_id', (int) $ag['rental_affiliate_id'])
            ->where('school_id', (int) $ag['school_id'])
            ->where('status', 'approved')
            ->where('request_date >=', $from)->where('request_date <=', $to)
            ->get()->getResultArray();
        foreach ($extra as $e) {
            $hours = round((strtotime($e['end_time']) - strtotime($e['start_time'])) / 3600, 2);
            $rows[] = [
                'date' => $e['request_date'], 'day_name' => date('l', strtotime($e['request_date'])), 'sort_start' => self::secs($e['start_time']),
                'start' => date('g:i A', strtotime($e['start_time'])), 'end' => date('g:i A', strtotime($e['end_time'])),
                'hours' => $hours, 'type' => 'additional_hours', 'status' => 'approved',
            ];
            $additionalHours += $hours;
        }

        usort($rows, fn ($a, $b) => [$a['date'], $a['sort_start']] <=> [$b['date'], $b['sort_start']]);

        return [
            'rows'             => $rows,
            'regular_hours'    => round($regularHours, 2),
            'additional_hours' => round($additionalHours, 2),
            'total_hours'      => round($regularHours + $additionalHours, 2),
        ];
    }

    // ── Month-End Reconciliation (Business Case 6, V-RECON-001) ─────────────
    // READ-ONLY. Nothing here writes to nato_rental_payments, nato_rental_
    // schedules, nato_rental_session_overrides or nato_additional_hours, and
    // nothing here is called by generate()/generateDueFor()/generateDue() —
    // those, and every other billing method above this section, are
    // untouched. This section only reads what already exists and computes a
    // proposed adjustment; persistence lives in RentalReconciliationModel /
    // RentalCreditLedgerModel, called from the controller after this
    // calculation is recomputed server-side.

    /**
     * Cancelled occurrences of THIS agreement's own schedule inside a period.
     * "missed" is deliberately excluded — approved business rule: a missed
     * session (no formal cancellation) still bills, only 'cancelled' credits.
     *
     * Ownership is enforced by joining on s.agreement_id = $agreementId (only
     * origin='agreement' rows of this exact agreement) and by re-checking the
     * override's own denormalised school_id/affiliate_id against the
     * agreement — an override row is never trusted by rental_schedule_id
     * alone.
     *
     * @return array{hours: float, entries: array<int,array<string,mixed>>, missed_entries: array<int,array<string,mixed>>}
     */
    public function cancelledHoursInPeriod(array $ag, string $from, string $to): array
    {
        $rows = $this->overridesInPeriod($ag, $from, $to, ['cancelled', 'missed']);
        $hours = 0.0; $entries = []; $missed = [];
        foreach ($rows as $r) {
            $slotHours = round((self::secs($r['end_time']) - self::secs($r['start_time'])) / 3600, 2);
            $entry = [
                'original_date'  => $r['original_date'],
                'day'            => (int) $r['day_of_week'],
                'start'          => self::fmt(self::secs($r['start_time'])),
                'end'            => self::fmt(self::secs($r['end_time'])),
                'hours'          => $slotHours,
                'reason'         => $r['reason'],
            ];
            if ($r['action'] === 'cancelled') {
                $hours += $slotHours;
                $entries[] = $entry;
            } else { // 'missed' — visible in the snapshot for auditability, never billed/credited
                $missed[] = $entry;
            }
        }
        return ['hours' => round($hours, 2), 'entries' => $entries, 'missed_entries' => $missed];
    }

    /**
     * Net hour difference of every rescheduled occurrence inside a period:
     * (makeup_duration - original_duration). A same-duration reschedule is
     * net 0 and is STILL included in `entries` (approved rule: it must remain
     * a visible $0 line, never silently dropped).
     *
     * @return array{net_hours: float, entries: array<int,array<string,mixed>>}
     */
    public function rescheduledNetHoursInPeriod(array $ag, string $from, string $to): array
    {
        $rows = $this->overridesInPeriod($ag, $from, $to, ['rescheduled']);
        $net = 0.0; $entries = [];
        foreach ($rows as $r) {
            $originalHours = round((self::secs($r['end_time']) - self::secs($r['start_time'])) / 3600, 2);
            $makeupHours   = ($r['makeup_start'] !== null && $r['makeup_end'] !== null)
                ? round((self::secs($r['makeup_end']) - self::secs($r['makeup_start'])) / 3600, 2)
                : $originalHours; // defensive: an override with no makeup time recorded is treated as a wash, not a silent charge
            $rowNet = round($makeupHours - $originalHours, 2);
            $net += $rowNet;
            $entries[] = [
                'original_date'   => $r['original_date'],
                'original_start'  => self::fmt(self::secs($r['start_time'])),
                'original_end'    => self::fmt(self::secs($r['end_time'])),
                'original_hours'  => $originalHours,
                'makeup_date'     => $r['makeup_date'],
                'makeup_start'    => $r['makeup_start'] !== null ? self::fmt(self::secs($r['makeup_start'])) : null,
                'makeup_end'      => $r['makeup_end']   !== null ? self::fmt(self::secs($r['makeup_end']))   : null,
                'makeup_hours'    => $makeupHours,
                'net_hours'       => $rowNet,              // 0 for a same-duration reschedule — kept, not filtered out
                'reason'          => $r['reason'],
            ];
        }
        return ['net_hours' => round($net, 2), 'entries' => $entries];
    }

    /**
     * nato_rental_session_overrides for THIS agreement's own schedule rows
     * only, active, inside [$from,$to] by original_date, restricted to the
     * requested $actions. Every row is re-verified against the agreement's
     * own school_id/affiliate_id — an override is never trusted by
     * rental_schedule_id alone.
     */
    private function overridesInPeriod(array $ag, string $from, string $to, array $actions): array
    {
        return $this->db->table('nato_rental_session_overrides o')
            ->select('o.*, s.day_of_week, s.start_time, s.end_time, s.agreement_id AS slot_agreement_id')
            ->join('nato_rental_schedules s', 's.id = o.rental_schedule_id', 'inner')
            ->where('s.agreement_id', (int) $ag['id'])
            ->where('s.origin', 'agreement')
            ->where('o.school_id', (int) $ag['school_id'])
            ->where('o.affiliate_id', (int) $ag['rental_affiliate_id'])
            ->where('o.status', 'active')
            ->whereIn('o.action', $actions)
            ->where('o.original_date >=', $from)
            ->where('o.original_date <=', $to)
            ->orderBy('o.original_date')
            ->get()->getResultArray();
    }

    /**
     * Full month-end reconciliation for one already-generated invoice —
     * READ-ONLY, safe to call repeatedly for a live preview (nothing here is
     * persisted; the controller decides whether/when to hand the result to
     * RentalReconciliationModel::finalize()).
     *
     * $invoice must be the nato_rental_payments row this reconciles (its
     * agreement_id, school_id, affiliate_id, amount, extra_hours are read
     * directly off THIS row, never re-derived, so a reconciliation always
     * matches the exact invoice it names).
     *
     * @return array{
     *   original_amount: float, original_scheduled_hours: float,
     *   cancelled_hours: float, cancelled_entries: array, missed_entries: array,
     *   rescheduled_net_hours: float, rescheduled_entries: array,
     *   already_included_additional_hours: float, actual_approved_additional_hours: float,
     *   additional_hours_new: float, additional_entries: array,
     *   credit_amount: float, additional_charge_amount: float,
     *   net_adjustment: float, final_amount: float,
     * }
     */
    public function reconcile(array $ag, array $invoice): array
    {
        $rate = round((float) $ag['hourly_rate'], 2);
        $from = (string) $invoice['period_start'];
        $to   = (string) $invoice['period_end'];

        $cancelled   = $this->cancelledHoursInPeriod($ag, $from, $to);
        $rescheduled = $this->rescheduledNetHoursInPeriod($ag, $from, $to);

        // Additional hours — reuse the EXISTING method verbatim (unmodified);
        // subtract what generate() already froze onto this exact invoice so
        // the incremental amount is never double-charged.
        $approved         = $this->extraHoursInPeriod((int) $ag['rental_affiliate_id'], (int) $ag['school_id'], $from, $to);
        $alreadyIncluded  = round((float) ($invoice['extra_hours'] ?? 0), 2);
        $incrementalHours = max(0.0, round($approved['hours'] - $alreadyIncluded, 2));

        // Per-ENTRY, not on the aggregate net_hours: a session that ran 1h
        // longer and a separate, unrelated session that ran 1h shorter are
        // two distinct, independently auditable financial events (a real
        // charge and a real credit) — they must never net to an invisible
        // $0 against each other just because their sum happens to be zero.
        $rescheduleChargeHours = 0.0; $rescheduleCreditHours = 0.0;
        foreach ($rescheduled['entries'] as $e) {
            if ($e['net_hours'] > 0) { $rescheduleChargeHours += $e['net_hours']; }
            elseif ($e['net_hours'] < 0) { $rescheduleCreditHours += -$e['net_hours']; }
        }

        $cancellationCredit = round($cancelled['hours'] * $rate, 2);
        $rescheduleCredit    = round($rescheduleCreditHours * $rate, 2);
        $rescheduleCharge    = round($rescheduleChargeHours * $rate, 2);
        $additionalCharge    = round($incrementalHours * $rate, 2);

        $totalCredit  = round($cancellationCredit + $rescheduleCredit, 2);
        $totalCharge  = round($rescheduleCharge + $additionalCharge, 2);
        $netAdjustment = round($totalCharge - $totalCredit, 2);
        $originalAmount = round((float) $invoice['amount'], 2);
        $finalAmount    = round($originalAmount + $netAdjustment, 2);

        return [
            'original_amount'                   => $originalAmount,
            'original_scheduled_hours'           => round((float) $invoice['scheduled_hours'], 2),
            'cancelled_hours'                    => $cancelled['hours'],
            'cancelled_entries'                  => $cancelled['entries'],
            'missed_entries'                     => $cancelled['missed_entries'],
            'rescheduled_net_hours'               => $rescheduled['net_hours'],
            'rescheduled_entries'                => $rescheduled['entries'],
            'already_included_additional_hours'  => $alreadyIncluded,
            'actual_approved_additional_hours'   => round($approved['hours'], 2),
            'additional_hours_new'               => $incrementalHours,
            'additional_entries'                 => $approved['list'],
            'cancellation_credit'                => $cancellationCredit,
            'reschedule_credit'                  => $rescheduleCredit,
            'reschedule_charge'                  => $rescheduleCharge,
            'additional_charge'                  => $additionalCharge,
            'credit_amount'                       => $totalCredit,
            'additional_charge_amount'           => $totalCharge,
            'net_adjustment'                      => $netAdjustment,
            'final_amount'                        => $finalAmount,
        ];
    }

    // ── Generation ───────────────────────────────────────────────────────────

    /**
     * Is this agreement OWNED by this engine? True for an active, hourly,
     * positively-rated agreement that has a weekly schedule. For such
     * agreements this service is the ONLY invoice-generation path; the legacy
     * RentalBilling::generate() must refuse them (V7.1.001).
     */
    public function handles(array $ag): bool
    {
        return $this->notBillableReason($ag) === null && $this->slotsFor((int) $ag['id']) !== [];
    }

    /**
     * The agreements of a school/affiliate pair that this engine owns AND whose
     * dates overlap [$from, $to]. Deliberately NOT based on "active today"
     * (RentalAgreementModel::activeFor) — a legacy request for a future or past
     * period must be blocked just the same.
     *
     * @return list<array> agreement rows
     */
    public function handledAgreementsFor(int $schoolId, int $affiliateId, string $from, string $to): array
    {
        $rows = $this->db->table('nato_rental_agreements')
            ->where('school_id', $schoolId)->where('rental_affiliate_id', $affiliateId)->where('status', 'active')
            ->where('agreement_start_date <=', $to)
            ->groupStart()->where('agreement_end_date IS NULL', null, false)->orWhere('agreement_end_date >=', $from)->groupEnd()
            ->orderBy('id')->get()->getResultArray();
        return array_values(array_filter($rows, fn($ag) => $this->handles($ag)));
    }

    /**
     * A studio invoice NOT produced by this engine (legacy RBI-* auto-generated
     * or manual) whose period overlaps the given one — the reverse duplicate
     * guard: if the school already billed that stretch the old way, this engine
     * must not bill it again. Resource-rental invoices (kind='resource') and
     * cancelled invoices are ignored.
     */
    public function overlappingLegacyInvoice(int $schoolId, int $affiliateId, string $from, string $to): ?array
    {
        $row = $this->db->table('nato_rental_payments')->select('id, invoice_number, period_start, period_end, status')
            ->where('school_id', $schoolId)->where('affiliate_id', $affiliateId)->where('kind', 'studio')
            ->where('period_key IS NULL', null, false)->where('status !=', 'cancelled')
            ->where('period_start <=', $to)->where('period_end >=', $from)
            ->orderBy('id')->get()->getRowArray();
        return $row ?: null;
    }

    /** Can this agreement be billed automatically at all? Returns null when yes, else the reason. */
    public function notBillableReason(array $ag): ?string
    {
        if (($ag['status'] ?? '') !== 'active') return 'agreement is ' . ($ag['status'] ?? 'unknown');
        if (!empty($ag['agreement_end_date']) && $ag['agreement_end_date'] < $ag['agreement_start_date']) return 'end date precedes start date';
        if (($ag['billing_type'] ?? 'hourly') !== 'hourly') return 'billing type "' . $ag['billing_type'] . '" is not hourly';
        if ((float) $ag['hourly_rate'] <= 0) return 'hourly rate is zero';
        return null;
    }

    /**
     * Generate ONE invoice for one period. Refuses duplicates (period_key) and
     * anything outside the agreement dates. Snapshot frozen on the row.
     *
     * @return array{ok:bool, msg:string, id?:int, duplicate?:bool}
     */
    public function generate(array $ag, array $period, string $trigger = 'manual', ?int $userId = null): array
    {
        if ($r = $this->notBillableReason($ag)) {
            return ['ok' => false, 'msg' => 'Not billable: ' . $r . '.'];
        }
        if ($period['start'] < $ag['agreement_start_date'] || (!empty($ag['agreement_end_date']) && $period['end'] > $ag['agreement_end_date'])) {
            return ['ok' => false, 'msg' => 'Period ' . $period['label'] . ' lies outside the agreement dates.'];
        }
        if ($this->db->table('nato_rental_payments')->where('agreement_id', (int) $ag['id'])->where('period_key', $period['key'])->countAllResults() > 0) {
            return ['ok' => false, 'duplicate' => true, 'msg' => 'An invoice already exists for ' . $period['label'] . '.'];
        }
        $slots = $this->slotsFor((int) $ag['id']);
        if (!$slots) {
            return ['ok' => false, 'msg' => 'The agreement has no weekly schedule — nothing to bill.'];
        }
        if ($legacy = $this->overlappingLegacyInvoice((int) $ag['school_id'], (int) $ag['rental_affiliate_id'], $period['start'], $period['end'])) {
            return ['ok' => false, 'legacy' => true, 'msg' => sprintf('%s overlaps existing invoice %s (%s – %s); not generated to avoid double billing.',
                $period['label'], $legacy['invoice_number'], date('M d, Y', strtotime($legacy['period_start'])), date('M d, Y', strtotime($legacy['period_end'])))];
        }
        $calc = $this->computeInvoice($ag, $period, $slots);
        if ($calc['hours'] <= 0) {
            return ['ok' => false, 'msg' => 'No scheduled hours fall inside ' . $period['label'] . '.'];
        }

        $freq   = ($ag['billing_frequency'] ?? 'monthly') === 'weekly' ? 'weekly' : 'monthly';
        $invNo  = 'RAI-' . (int) $ag['id'] . '-' . ($freq === 'weekly' ? 'W' . date('Ymd', strtotime($period['anchor'])) : 'M' . date('Ym', strtotime($period['anchor'])));
        $dueDay = max(1, min(28, (int) ($ag['due_day'] ?: 15)));
        $due    = $freq === 'monthly'
            ? max($period['start'], date('Y-m-', strtotime($period['start'])) . str_pad((string) $dueDay, 2, '0', STR_PAD_LEFT))
            : $period['end'];
        $lines = [];
        foreach ($calc['by_day'] as $dow => $b) {
            $lines[] = sprintf('%s ×%d = %.2f h', self::DAYS[$dow], $b['occurrences'], $b['hours']);
        }
        $notes = sprintf('Auto-generated from the agreement schedule for %s: %s%s. %.2f h × $%.2f = $%.2f',
            $period['label'], implode(', ', $lines),
            $calc['extra_hours'] > 0 ? sprintf(' + %.2f h approved additional hours', $calc['extra_hours']) : '',
            $calc['hours'], $calc['hourly_rate'], $calc['amount']);

        // Production runs with DBDebug off: a UNIQUE violation returns false
        // instead of throwing, so BOTH paths are treated as "already exists".
        try {
            $newId = $this->billing->insert([
                'invoice_number'    => $invNo,
                'affiliate_id'      => (int) $ag['rental_affiliate_id'],
                'school_id'         => (int) $ag['school_id'],
                'agreement_id'      => (int) $ag['id'],
                'kind'              => 'studio',
                'amount'            => $calc['amount'],
                'amount_paid'       => 0,
                'scheduled_hours'   => $calc['scheduled_hours'],
                'extra_hours'       => $calc['extra_hours'],
                'hourly_rate'       => $calc['hourly_rate'],
                'billing_frequency' => $freq,
                'period_start'      => $period['start'],
                'period_end'        => $period['end'],
                'period_key'        => $period['key'],
                'due_date'          => $due,
                'status'            => 'pending',
                'billing_type'      => $freq === 'weekly' ? 'auto_weekly' : 'auto_monthly',
                'notes'             => $notes,
                'calc_snapshot'     => json_encode(['period' => $period, 'by_day' => $calc['by_day'], 'extra' => $calc['extra'], 'slots' => $calc['slots'],
                                                    'agreement' => ['id' => (int) $ag['id'], 'hourly_rate' => $calc['hourly_rate'], 'billing_frequency' => $freq,
                                                                    'start' => $ag['agreement_start_date'], 'end' => $ag['agreement_end_date']]]),
                'created_at'        => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            $newId = false;
        }
        if ($newId === false || (int) $newId <= 0) {
            // UNIQUE (agreement_id, period_key) — a concurrent run got there first.
            return ['ok' => false, 'duplicate' => true, 'msg' => 'An invoice already exists for ' . $period['label'] . '.'];
        }
        $id = (int) $newId;

        try {
            (new Notifier())->notifyRoles((int) $ag['rental_affiliate_id'], ['affiliate_admin'], [
                'type'  => 'rental_invoice_generated', 'icon' => 'ri-bill-line',
                'title' => 'New Rental Invoice: ' . $invNo,
                'body'  => sprintf('Studio rental for %s: %.2f h × $%.2f = $%.2f. Due %s.', $period['label'], $calc['hours'], $calc['hourly_rate'], $calc['amount'], date('M d, Y', strtotime($due))),
                'link'  => 'admin/rental-billing/portal/' . $id,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'RentalAgreementBillingService notify failed: ' . $e->getMessage());
        }
        try {
            AuditModel::record('rental_invoice_created', ['tenant_id' => (int) $ag['school_id'], 'entity_type' => 'rental_invoice', 'entity_id' => $id,
                'description' => sprintf('%s invoice %s generated (%s) for agreement #%d: %.2f h × $%.2f = $%.2f', ucfirst($trigger), $invNo, $period['label'], $ag['id'], $calc['hours'], $calc['hourly_rate'], $calc['amount'])]);
        } catch (\Throwable $e) {
            // audit must never block billing
        }
        return ['ok' => true, 'id' => $id, 'msg' => sprintf('%s generated: %.2f h × $%.2f = $%.2f', $invNo, $calc['hours'], $calc['hourly_rate'], $calc['amount'])];
    }

    /**
     * Generate every invoice that is due for one agreement: each period that has
     * STARTED on or before $asOf and has no invoice yet. Stops at the agreement
     * end date by construction (periods() is clipped).
     *
     * @return array{created:int, skipped:int, errors:string[], messages:string[]}
     */
    public function generateDueFor(array $ag, ?string $asOf = null, string $trigger = 'cron', ?int $userId = null): array
    {
        $asOf = $asOf ?: date('Y-m-d');
        $res  = ['created' => 0, 'skipped' => 0, 'errors' => [], 'messages' => []];
        if ($r = $this->notBillableReason($ag)) {
            $res['skipped']++; $res['messages'][] = 'Agreement #' . $ag['id'] . ' skipped: ' . $r;
            return $res;
        }
        if (!$this->slotsFor((int) $ag['id'])) {
            $res['skipped']++; $res['messages'][] = 'Agreement #' . $ag['id'] . ' skipped: no weekly schedule';
            return $res;
        }
        $existing = $this->invoicesFor((int) $ag['id']);
        foreach ($this->periods($ag, $asOf) as $p) {
            if ($p['start'] > $asOf) break;                  // not started yet
            if (isset($existing[$p['key']])) { $res['skipped']++; continue; }
            $g = $this->generate($ag, $p, $trigger, $userId);
            if ($g['ok']) { $res['created']++; $res['messages'][] = $g['msg']; }
            elseif (!empty($g['duplicate'])) { $res['skipped']++; }
            elseif (!empty($g['legacy'])) { $res['skipped']++; $res['messages'][] = 'Agreement #' . $ag['id'] . ': ' . $g['msg']; }
            else { $res['errors'][] = 'Agreement #' . $ag['id'] . ' ' . $p['label'] . ': ' . $g['msg']; }
        }
        return $res;
    }

    /** All active hourly agreements of a school, generated for every due period. */
    public function generateDue(int $schoolId, ?string $asOf = null, string $trigger = 'cron', ?int $userId = null): array
    {
        $asOf = $asOf ?: date('Y-m-d');
        $tot  = ['created' => 0, 'skipped' => 0, 'errors' => [], 'messages' => []];
        $rows = $this->db->table('nato_rental_agreements')
            ->where('school_id', $schoolId)->where('status', 'active')
            ->where('agreement_start_date <=', $asOf)
            ->groupStart()->where('agreement_end_date IS NULL', null, false)->orWhere('agreement_end_date >=', 'agreement_start_date', false)->groupEnd()
            ->orderBy('id')->get()->getResultArray();
        foreach ($rows as $ag) {
            $r = $this->generateDueFor($ag, $asOf, $trigger, $userId);
            $tot['created'] += $r['created']; $tot['skipped'] += $r['skipped'];
            $tot['errors'] = array_merge($tot['errors'], $r['errors']); $tot['messages'] = array_merge($tot['messages'], $r['messages']);
        }
        return $tot;
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** "10:00", "10:00:00", "2:30 PM" → seconds since midnight; null when unparseable. */
    public static function parseTime(string $t): ?int
    {
        $t = trim($t);
        if ($t === '') return null;
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $t, $m)) {
            $h = (int) $m[1]; $i = (int) $m[2];
            return ($h > 23 || $i > 59) ? null : $h * 3600 + $i * 60;
        }
        if (preg_match('/^(\d{1,2})(?::(\d{2}))?\s*([AaPp][Mm])$/', $t, $m)) {
            $h = (int) $m[1] % 12 + (strtoupper($m[3]) === 'PM' ? 12 : 0); $i = (int) ($m[2] ?? 0);
            return ($h > 23 || $i > 59) ? null : $h * 3600 + $i * 60;
        }
        return null;
    }

    public static function secs(string $hms): int { return self::parseTime($hms) ?? 0; }

    /**
     * $secs is seconds-since-midnight (a wall-clock offset), NOT a Unix
     * timestamp — do not format it with date()/gmdate()/DateTime, which would
     * reinterpret it as an epoch instant and shift it by appTimezone. Same
     * wall-clock arithmetic as fmt24() and the JS fmt12() in
     * rental_agreements/index.php, just producing "g:i A" instead of "H:i:00".
     */
    public static function fmt(int $secs): string
    {
        $h   = intdiv($secs, 3600) % 24;
        $i   = intdiv($secs % 3600, 60);
        $h12 = ($h % 12) ?: 12;
        return $h12 . ':' . str_pad((string) $i, 2, '0', STR_PAD_LEFT) . ' ' . ($h >= 12 ? 'PM' : 'AM');
    }

    public static function fmt24(int $secs): string { return sprintf('%02d:%02d:00', intdiv($secs, 3600), intdiv($secs % 3600, 60)); }
    public static function hoursLabel(float $h): string { return rtrim(rtrim(number_format($h, 2), '0'), '.') . ' hr' . ($h == 1 ? '' : 's'); }
}
