<?php

namespace App\Services\Insights;

/**
 * Deterministic Smart Insights (V2.2.000).
 *
 * Every statement is derived from data the dashboard ALREADY fetched — this
 * class issues zero database queries and contains no business rules of its
 * own. It only re-phrases numbers that other services already computed
 * (TaskCenterService, BusinessRules, BIModel, AnalyticsModel), so an insight
 * can never disagree with the card it sits next to.
 *
 * Ordered most-urgent first, then capped, so the panel stays scannable.
 */
class RuleBasedInsightProvider implements InsightProviderInterface
{
    /** Max statements rendered — beyond this the panel stops being scannable. */
    private const LIMIT = 5;

    public function insights(array $context): array
    {
        $out = [];

        foreach ([
            'overdueInvoices', 'manualPayments', 'attendanceRisk', 'productReturns',
            'startingSoon', 'nearlyFullClasses', 'revenueMomentum',
            'expiringRentals', 'pendingRegistrations',
        ] as $rule) {
            $row = $this->{$rule}($context);
            if ($row !== null) {
                $out[] = $row;
            }
        }

        // Urgency order: danger → warning → success → info.
        $rank = ['danger' => 0, 'warning' => 1, 'success' => 2, 'info' => 3];
        usort($out, static fn ($a, $b) => ($rank[$a['tone']] ?? 9) <=> ($rank[$b['tone']] ?? 9));
        $out = array_slice($out, 0, self::LIMIT);

        // V5.9.000 — Collection Rate is ALWAYS shown (pinned last). It used to be
        // ranked "info" and fall off the 5-line limit, so the panel never showed it.
        if (($rate = $this->collectionRate($context)) !== null) {
            $out[] = $rate;
        }
        return $out;
    }

    // ── Rules ────────────────────────────────────────────────────────────
    // Each returns a row, or null when it has nothing worth saying.

    private function overdueInvoices(array $c): ?array
    {
        // V5.9.000 — selected semester, balance > 0, same list as the link.
        $n = (int) ($c['insightCounts']['overdueStudents'] ?? 0);
        $w = (int) ($c['insightCounts']['overdueAwaitingApproval'] ?? 0);
        return $n === 0 ? null : $this->row(
            'danger', 'ri-error-warning-line',
            $n . ' ' . $this->plural($n, 'student has', 'students have') . ' overdue invoices'
              . ($w > 0 ? ' (' . $w . ' ' . $this->plural($w, 'has a payment', 'have payments') . ' awaiting approval)' : '') . '.',
            base_url('admin/invoices?status=overdue&' . $this->sem($c)), 'Review invoices'
        );
    }

    private function manualPayments(array $c): ?array
    {
        $n = (int) ($c['attention']['verification']['count'] ?? 0);
        return $n === 0 ? null : $this->row(
            'warning', 'ri-secure-payment-line',
            $n . ' manual ' . $this->plural($n, 'payment requires', 'payments require') . ' approval (all semesters).',
            base_url('admin/payment-approvals'), 'Verify now'
        );
    }

    private function attendanceRisk(array $c): ?array
    {
        // V5.9.000 — the TRUE count (Absence Tracker list), not count() of the 6-row preview.
        $n = (int) ($c['atRiskCount'] ?? count($c['atRiskStudents'] ?? []));
        return $n === 0 ? null : $this->row(
            'warning', 'ri-user-unfollow-line',
            $n . ' ' . $this->plural($n, 'student is', 'students are') . ' below '
              . \App\Services\MetricRules::AT_RISK_THRESHOLD . '% attendance (last '
              . \App\Services\MetricRules::AT_RISK_WINDOW_DAYS . ' days).',
            base_url('admin/absence-tracker'), 'Open tracker'
        );
    }

    private function productReturns(array $c): ?array
    {
        $n = (int) ($c['attention']['product_return']['count'] ?? 0);
        return $n === 0 ? null : $this->row(
            'warning', 'ri-arrow-go-back-line',
            $n . ' ' . $this->plural($n, 'product is', 'products are') . ' overdue for return.',
            base_url('admin/product-rentals?f=overdue'), 'View rentals'
        );
    }

    private function startingSoon(array $c): ?array
    {
        $now  = time();
        $soon = 0;
        foreach ($c['todayClasses'] ?? [] as $cl) {
            if (empty($cl['start_time'])) {
                continue;
            }
            $starts = strtotime(date('Y-m-d') . ' ' . $cl['start_time']);
            if ($starts >= $now && $starts <= $now + 3600) {
                $soon++;
            }
        }
        return $soon === 0 ? null : $this->row(
            'info', 'ri-time-line',
            $soon . ' ' . $this->plural($soon, 'class begins', 'classes begin') . ' within the next hour.',
            base_url('admin/school-attendance'), 'Take attendance'
        );
    }

    private function nearlyFullClasses(array $c): ?array
    {
        // V5.9.000 — every ACTIVE class of the selected semester (the Classes
        // page set) that has a capacity — was the 14 largest of any semester.
        $n = 0;
        foreach ($c['activeClassList'] ?? [] as $cl) {
            $cap = (int) ($cl['capacity'] ?? 0);
            if ($cap > 0 && (int) ($cl['enrolled'] ?? 0) / $cap * 100 >= 90) {
                $n++;
            }
        }
        $semId = $c['selectedSemesterId'] ?? null;
        return $n === 0 ? null : $this->row(
            'info', 'ri-group-line',
            $n . ' ' . $this->plural($n, 'class is', 'classes are') . ' over 90% full.',
            base_url('admin/classes?status=active' . ($semId ? '&semester_id=' . (int) $semId : '')), 'View classes'
        );
    }

    /**
     * V5.9.000 — like-for-like revenue movement (MetricRules: equal periods):
     * this month day 1 → today vs last month day 1 → same day. Was the partial
     * current month vs the whole previous month (−94% on Dec 9). Links to the
     * Payments list for exactly the current period.
     */
    private function revenueMomentum(array $c): ?array
    {
        $cmp = $c['revCompare'] ?? null;
        if (!$cmp) {
            return null;
        }
        $curr = (float) $cmp['mtd']['total'];
        $prev = (float) $cmp['prev_mtd']['total'];
        if ($prev <= 0) {
            return null;
        }
        $delta = (int) round(($curr - $prev) / $prev * 100);
        if (abs($delta) < 5) {
            return null;   // noise — not worth a line
        }
        $up    = $delta > 0;
        $span  = static fn ($p) => date('M j', strtotime($p['from'])) . '–' . date('j', strtotime($p['to']));
        return $this->row(
            $up ? 'success' : 'warning',
            $up ? 'ri-arrow-up-line' : 'ri-arrow-down-line',
            'Payments collected ' . $span($cmp['mtd']) . ' (' . self::money($curr) . ') are ' . ($up ? 'up ' : 'down ') . abs($delta)
              . '% vs ' . $span($cmp['prev_mtd']) . ' (' . self::money($prev) . ').',
            base_url('admin/insights/revenue-momentum?' . $this->sem($c)), 'See the breakdown'   // V5.9.503 — logic page
        );
    }

    private function collectionRate(array $c): ?array
    {
        $rate = $c['collectionRate'] ?? null;
        if ($rate === null) {
            return null;
        }
        $rate = (float) $rate;
        $link = base_url('admin/insights/collection-rate?' . $this->sem($c));   // V5.9.503 — logic page (same rate as the Invoices tile)
        if ($rate >= 90) {
            return $this->row('success', 'ri-check-double-line',
                'Collection rate is healthy at ' . $rate . '%.', $link, 'See the breakdown');
        }
        if ($rate < 60) {
            return $this->row('danger', 'ri-line-chart-line',
                'Collection rate is only ' . $rate . '% — a large share of billed fees is unpaid.',
                $link, 'See the breakdown');
        }
        return $this->row('info', 'ri-line-chart-line',
            'Collection rate is ' . $rate . '% of everything billed.', $link, 'See the breakdown');
    }

    private function expiringRentals(array $c): ?array
    {
        $n = (int) ($c['expiringRentals'] ?? 0);
        return $n === 0 ? null : $this->row(
            'warning', 'ri-home-office-line',
            $n . ' rental ' . $this->plural($n, 'agreement expires', 'agreements expire') . ' within 30 days.',
            base_url('admin/rental-agreements'), 'Review agreements'
        );
    }

    private function pendingRegistrations(array $c): ?array
    {
        $n = (int) ($c['pendingStudents'] ?? 0);
        return $n === 0 ? null : $this->row(
            'info', 'ri-user-add-line',
            $n . ' student ' . $this->plural($n, 'registration is', 'registrations are') . ' awaiting approval.',
            base_url('admin/students?status=pending'), 'Review'
        );
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /** V5.9.000 — the dashboard's selected semester as a link param ('all' = All Time). */
    private function sem(array $c): string
    {
        $id = $c['selectedSemesterId'] ?? null;
        return 'semester_id=' . ($id ? (int) $id : 'all');
    }

    private static function money(float $n): string
    {
        return '$' . number_format($n, $n >= 1000 || floor($n) == $n ? 0 : 2);
    }

    private function row(string $tone, string $icon, string $text, ?string $link, ?string $linkLabel): array
    {
        return ['tone' => $tone, 'icon' => $icon, 'text' => $text, 'link' => $link, 'link_label' => $linkLabel];
    }

    private function plural(int $n, string $one, string $many): string
    {
        return $n === 1 ? $one : $many;
    }
}
