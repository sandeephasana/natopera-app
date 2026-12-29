<?php

/**
 * semester_helper — global academic-context accessors (V1.4.005).
 *
 * The Semester Switcher stores the chosen context in the session; these helpers
 * let any dashboard / calendar / report read it so the whole ERP defaults to the
 * Priority Semester and follows the switcher without each module re-implementing
 * the logic. Autoloaded (see Config/Autoload).
 */

if (! function_exists('semester_context')) {
    /**
     * The current academic context selected in the switcher:
     *   'priority' (default) | 'all' | 'completed' | a specific semester id (string).
     */
    function semester_context(): string
    {
        $ctx = session('sem_context');
        return $ctx ? (string) $ctx : 'priority';
    }
}

if (! function_exists('priority_semester')) {
    /** The Priority Semester row (enriched-independent), or null. Cached per request. */
    function priority_semester(?int $tenantId = null, ?int $locationId = null): ?array
    {
        static $cache = [];
        $tenantId = $tenantId ?? (int) (session('tenant_id') ?: 0);
        if ($tenantId <= 0) {
            return null;
        }
        $key = $tenantId . ':' . ($locationId ?? 'all');
        if (! array_key_exists($key, $cache)) {
            $cache[$key] = (new \App\Services\SemesterService())->prioritySemester($tenantId, $locationId);
        }
        return $cache[$key];
    }
}

if (! function_exists('context_semester_id')) {
    /**
     * Resolve the switcher context to a concrete semester id for SCOPING queries,
     * or null when no single-semester scope should apply.
     *
     * Deliberately conservative so dashboards/calendar never silently hide data:
     *   • a specific semester was picked in the switcher → that id (even if archived —
     *     an explicit choice is honoured; only the *default* is guarded)
     *   • context is 'priority' AND exactly one NON-ARCHIVED semester is flagged
     *     is_priority (or a $locationId is given that resolves to one) → that id
     *   • context is 'priority' but SEVERAL locations each flag their own priority
     *     and no $locationId is given → null (ambiguous → show everything, hide none)
     *   • otherwise (no priority set, or 'all'/'completed') → null (show everything)
     *
     * So scoping only kicks in once an admin has explicitly chosen a Priority
     * Semester or a specific one — respecting the intentional overlapping-semester
     * design until then.
     *
     * V2.0.006 hardening:
     *   • Archived semesters can NEVER become the default 'priority' context — a
     *     stale is_priority flag on an archived semester is ignored here, so it can
     *     never silently scope (and hide) the current semester's classes.
     *   • Optional $locationId → resolve the Priority Semester for THAT location
     *     (location-aware). Null keeps the original tenant-wide behaviour.
     *
     * @param int|null $tenantId   Defaults to the session tenant.
     * @param int|null $locationId When set, resolve the priority for that location only.
     */
    function context_semester_id(?int $tenantId = null, ?int $locationId = null): ?int
    {
        $ctx = semester_context();
        if ($ctx === 'all' || $ctx === 'completed') {
            return null;
        }
        if (ctype_digit($ctx)) {
            return (int) $ctx;
        }
        // 'priority' → only a genuinely flagged, NON-ARCHIVED Priority Semester scopes.
        $tenantId = $tenantId ?? (int) (session('tenant_id') ?: 0);
        if ($tenantId <= 0) {
            return null;
        }
        $b = db_connect()->table('nato_semesters')
            ->select('id')->where('tenant_id', $tenantId)->where('is_priority', 1)
            ->where('status !=', 'archived');
        if ($locationId !== null) {
            // Location-aware: that location's Priority Semester, or null (show all).
            $row = $b->where('location_id', $locationId)->orderBy('priority', 'ASC')->get()->getRowArray();
            return $row ? (int) $row['id'] : null;
        }
        // No location filter: scope ONLY when the Priority Semester is unambiguous.
        // A multi-location school keeps one priority per location; arbitrarily
        // picking one would hide the OTHER locations' classes, so when several
        // exist we show everything (null) and let the location filter narrow it.
        $rows = $b->orderBy('priority', 'ASC')->get()->getResultArray();
        return count($rows) === 1 ? (int) $rows[0]['id'] : null;
    }
}
