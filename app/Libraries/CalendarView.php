<?php

namespace App\Libraries;

/**
 * Shared calendar workspace renderer. Every role's calendar (school, affiliate,
 * rental affiliate, teacher, student) supplies its own *already tenant-isolated*
 * events + type palette; this assembles the month/week/day/resource view-model
 * (grid, KPI counts, selected-day panel, day summary) for app/Views/admin/calendar/index.
 */
class CalendarView
{
    private const DAY_ABBR = ['sun' => 0, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6];

    /**
     * @param array $o keys: types, calBase, title, mode, locations, semesters, canCreate,
     *                 eventProvider(callable(from,to,locId,semId):array), revenueResolver(?callable(date):float)
     * @return array view data for admin/calendar/index
     */
    public static function build(array $o): array
    {
        $req      = service('request');
        $types    = $o['types'];
        $allTypes = array_keys($types);

        // V4.5.000 — the landing view is now per-caller. ?view= still wins, so
        // every existing link, the view switcher and Prev/Next/Today are
        // untouched; this only decides what shows when no view is in the URL.
        // Defaults to 'month' so the Student and Teacher calendars keep their
        // existing behaviour unless they opt in.
        $default = in_array($o['defaultView'] ?? null, ['day', 'week', 'month', 'resource'], true)
            ? $o['defaultView'] : 'month';
        $view   = in_array($req->getGet('view'), ['day', 'week', 'month', 'resource'], true) ? $req->getGet('view') : $default;
        $anchor = $req->getGet('date');
        $anchor = ($anchor && strtotime($anchor)) ? date('Y-m-d', strtotime($anchor)) : date('Y-m-d');
        $locId  = (int) ($req->getGet('location_id') ?? 0) ?: null;
        $semId  = (int) ($req->getGet('semester_id') ?? 0) ?: null;   // explicit Semester dropdown (V2.0.007)
        $reqT   = $req->getGet('types');
        $active = (is_array($reqT) && $reqT) ? array_values(array_intersect($reqT, $allTypes)) : $allTypes;

        if ($view === 'month') {
            $mStart    = date('Y-m-01', strtotime($anchor));
            $mEnd      = date('Y-m-t',  strtotime($anchor));
            $gridStart = date('Y-m-d', strtotime($mStart . ' -' . (int) date('w', strtotime($mStart)) . ' days'));
            $from = $gridStart; $to = date('Y-m-d', strtotime($gridStart . ' +41 days'));
            $kpiFrom = $mStart; $kpiTo = $mEnd;
        } elseif ($view === 'day') {
            $from = $to = $kpiFrom = $kpiTo = $anchor; $mStart = $mEnd = $anchor;
        } else { // week / resource
            $from = $kpiFrom = date('Y-m-d', strtotime($anchor . ' -' . (int) date('w', strtotime($anchor)) . ' days'));
            $to   = $kpiTo   = date('Y-m-d', strtotime($from . ' +6 days'));
            $mStart = $from; $mEnd = $to;
        }

        $events = array_values(array_filter(
            ($o['eventProvider'])($from, $to, $locId, $semId),
            static fn ($e) => in_array($e['type'], $active, true)
        ));

        $byDate = [];
        foreach ($events as $e) { $byDate[$e['date']][] = $e; }
        foreach ($byDate as &$list) { usort($list, static fn ($a, $b) => strcmp($a['start'] ?? '', $b['start'] ?? '')); }
        unset($list);

        $kpi = array_fill_keys($allTypes, 0);
        foreach ($events as $e) { if ($e['date'] >= $kpiFrom && $e['date'] <= $kpiTo) { $kpi[$e['type']]++; } }

        $selDate   = $anchor;
        $dayEvents = $byDate[$selDate] ?? [];
        $revenue   = isset($o['revenueResolver']) ? (float) ($o['revenueResolver'])($selDate) : 0.0;
        $daySummary = [
            'students' => array_sum(array_map(static fn ($e) => (int) ($e['students'] ?? 0), $dayEvents)),
            'bookings' => count(array_filter($dayEvents, static fn ($e) => in_array($e['type'], ['rental', 'mybooking', 'occupied'], true))),
            'revenue'  => $revenue,
        ];

        return [
            'title'      => $o['title'],
            'calBase'    => $o['calBase'],
            'canCreate'  => (bool) ($o['canCreate'] ?? false),
            'mode'       => $o['mode'] ?? 'school',
            'locations'  => $o['locations'] ?? [],
            'semesters'  => $o['semesters'] ?? [],   // active semesters for the dropdown (empty = no dropdown)
            'types'      => $types,
            'view'       => $view,
            'anchor'     => $anchor,
            'selDate'    => $selDate,
            'locId'      => $locId,
            'semId'      => $semId,
            'active'     => $active,
            'byDate'     => $byDate,
            'kpi'        => $kpi,
            'dayEvents'  => $dayEvents,
            'daySummary' => $daySummary,
            'gridStart'  => $from,
            'monthStart' => $mStart,
            'monthEnd'   => $mEnd,
            'weekStart'  => $view !== 'month' ? $from : null,
        ];
    }

    /**
     * Intersect the visible window [$from,$to] with an item's own [start,end] range.
     * A null/empty start or end means open-ended on that side. Returns [winFrom,winTo],
     * or [null,null] when the item's range does not overlap the window at all.
     */
    public static function clampToRange(string $from, string $to, ?string $start, ?string $end): array
    {
        $winFrom = $from;
        $winTo   = $to;
        if (!empty($start)) { $s = substr($start, 0, 10); if ($s > $winFrom) $winFrom = $s; }
        if (!empty($end))   { $e = substr($end,   0, 10); if ($e < $winTo)   $winTo   = $e; }
        return $winFrom > $winTo ? [null, null] : [$winFrom, $winTo];
    }

    /** Expand weekly recurring classes ("mon,wed") into dated events over [$from,$to]. */
    public static function expandClasses(array $rows, string $type, string $from, string $to): array
    {
        $out = [];
        foreach ($rows as $c) {
            if (empty($c['schedule_day']) || empty($c['start_time'])) continue;
            // Only generate occurrences inside the class's own scheduled date range.
            [$winFrom, $winTo] = self::clampToRange($from, $to, $c['start_date'] ?? null, $c['end_date'] ?? null);
            if ($winFrom === null) continue;
            foreach (array_filter(array_map('trim', explode(',', strtolower($c['schedule_day'])))) as $abbr) {
                $d0 = self::DAY_ABBR[$abbr] ?? null;
                if ($d0 === null) continue;
                foreach (self::datesForDow($winFrom, $winTo, $d0) as $d) {
                    $out[] = ['type' => $type, 'date' => $d,
                        'start' => substr($c['start_time'], 0, 5),
                        'end'   => substr((string) ($c['end_time'] ?: $c['start_time']), 0, 5),
                        'title' => $c['name'] ?? $c['class_name'] ?? 'Class',
                        'location' => $c['location_name'] ?? null,
                        'students' => isset($c['enrolled']) ? (int) $c['enrolled'] : null,
                        'status' => $c['status'] ?? 'active'];
                }
            }
        }
        return $out;
    }

    /** Dated events (split rangapravesham) for a tenant over [$from,$to]. */
    public static function fetchEvents(int $tenantId, string $from, string $to): array
    {
        $out = [];
        foreach (\Config\Database::connect()->table('nato_events')->where('tenant_id', $tenantId)
                    ->where('event_date >=', $from)->where('event_date <=', $to)
                    ->whereIn('status', ['planning', 'open', 'completed'])->get()->getResultArray() as $e) {
            $out[] = ['type' => $e['type'] === 'rangapravesham' ? 'rangapravesham' : 'event',
                'date' => $e['event_date'], 'start' => $e['start_time'] ? substr($e['start_time'], 0, 5) : '',
                'end' => $e['end_time'] ? substr($e['end_time'], 0, 5) : '', 'title' => $e['name'],
                'location' => $e['venue'] ?? null, 'students' => null, 'status' => $e['status']];
        }
        return $out;
    }

    private static function datesForDow(string $from, string $to, int $dow): array
    {
        $out = []; $cur = strtotime($from); $end = strtotime($to);
        while ($cur <= $end && (int) date('w', $cur) !== $dow) { $cur = strtotime('+1 day', $cur); }
        for (; $cur <= $end; $cur = strtotime('+7 days', $cur)) { $out[] = date('Y-m-d', $cur); }
        return $out;
    }
}
