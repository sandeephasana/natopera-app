<?php

namespace App\Services;

/**
 * V5.9.000 — the ONE place where NATOPERA's business-metric definitions live.
 *
 * Every dashboard tile, Smart Insight, module page and report must express its
 * numbers through these definitions (or through the model method that owns the
 * metric and itself uses them). Decisions approved 2026-12-09:
 *
 *  1. Attendance  — "late" counts as attended; "excused" is left OUT of the
 *                   percentage denominator. rate = (present + late) ÷ (all − excused).
 *  2. Collected   — money received = recorded payment transactions with status
 *                   'completed' (PaymentModel). Invoice paid_amount is NEVER used
 *                   as collected revenue.
 *  3. Outstanding — genuine balances of inactive/archived students are INCLUDED
 *                   (InvoiceModel::getOutstandingTotals); screens label them.
 *  4. Unpaid Fees — invoices with status pending OR partial (and a balance due);
 *                   the tile and its list (?status=unpaid) use the same filter.
 *  5. No semester — invoices with no enrollment link appear under All Semesters
 *                   only, reported separately as "No Semester"; never assigned to
 *                   a semester.
 *
 * Pure definitions: no queries, no state.
 */
final class MetricRules
{
    // ── Attendance ───────────────────────────────────────────────────────
    public const ATTENDED_STATUSES  = ['present', 'late'];
    public const EXCLUDED_FROM_RATE = ['excused'];

    /** At-risk = attendance rate below this % … */
    public const AT_RISK_THRESHOLD = 75;
    /** … over at least this many counted sessions … */
    public const AT_RISK_MIN_SESSIONS = 4;
    /** … within this many days. */
    public const AT_RISK_WINDOW_DAYS = 90;

    /** SQL: number of attended sessions, e.g. SUM(a.status IN ('present','late')). */
    public static function attendedSql(string $col = 'a.status'): string
    {
        return "SUM({$col} IN ('present','late'))";
    }

    /** SQL: sessions that count toward the rate (excused left out). */
    public static function countedSql(string $col = 'a.status'): string
    {
        return "SUM({$col} <> 'excused')";
    }

    /** SQL: rate in percent (1 dp), NULL when nothing is counted. */
    public static function rateSql(string $col = 'a.status'): string
    {
        return 'ROUND(' . self::attendedSql($col) . ' * 100 / NULLIF(' . self::countedSql($col) . ', 0), 1)';
    }

    /**
     * PHP: rate from per-status counts. Returns null when there is nothing to
     * count (all excused / no records) so callers can show "—" instead of 0%.
     */
    public static function attendanceRate(int|float $present, int|float $late, int|float $absent, int|float $excused = 0, int $precision = 1): ?float
    {
        $counted = $present + $late + $absent;   // excused deliberately not counted
        return $counted > 0 ? round(($present + $late) / $counted * 100, $precision) : null;
    }

    /** PHP: same rule from a status => count map (unknown statuses count as not attended). */
    public static function attendanceRateFromCounts(array $byStatus, int $precision = 1): ?float
    {
        $attended = 0; $counted = 0;
        foreach ($byStatus as $status => $n) {
            if (in_array($status, self::EXCLUDED_FROM_RATE, true)) { continue; }
            $counted += (int) $n;
            if (in_array($status, self::ATTENDED_STATUSES, true)) { $attended += (int) $n; }
        }
        return $counted > 0 ? round($attended / $counted * 100, $precision) : null;
    }

    // ── Money ────────────────────────────────────────────────────────────
    /** Payment status that represents money actually received. */
    public const COLLECTED_PAYMENT_STATUS = 'completed';
    /** "Unpaid Fees" tile + list (?status=unpaid). */
    public const UNPAID_STATUSES = ['pending', 'partial'];
    /** Invoices that never count as billed. */
    public const NOT_BILLED_STATUSES = ['cancelled', 'refunded'];

    public const NO_SEMESTER_LABEL = 'No Semester';
}
