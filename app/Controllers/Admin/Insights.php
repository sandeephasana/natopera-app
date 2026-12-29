<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AnalyticsModel;
use App\Models\InvoiceModel;
use App\Services\MetricRules;

/**
 * V5.9.503 — Smart Insight "logic" pages (read-only).
 *
 * Each dashboard insight that is a CALCULATION (not a plain list) gets a page
 * that shows the formula with the real numbers plugged in, the rules applied,
 * and the records behind it. Every figure comes from the SAME owner method the
 * dashboard insight uses, so the page and the insight can never disagree:
 *
 *   revenue-momentum → AnalyticsModel::getCollectionsComparison (+ the rows of
 *                      each period via getCollectionsInRange, same filters)
 *   collection-rate  → InvoiceModel::getStats (+ getStatusBreakdown, same SELECT)
 *
 * No writes, no new business rules.
 */
class Insights extends BaseController
{
    private int $tenantId;

    public function __construct()
    {
        $role = (string) session()->get('user_role');
        // Same audience as the school dashboard / Invoices / Payments pages.
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'], true)
            || ($role === 'affiliate_admin' && (int) session()->get('is_rental') === 1)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function show(string $key = '')
    {
        return match ($key) {
            'revenue-momentum' => $this->revenueMomentum(),
            'collection-rate'  => $this->collectionRate(),
            default            => throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(),
        };
    }

    // ── Payments momentum: this month-to-date vs the same days last month ──

    private function revenueMomentum(): string
    {
        [$semId, $semLabel, $semParam] = $this->semester();
        $an  = new AnalyticsModel();
        $cmp = $an->getCollectionsComparison($this->tenantId, $semId);   // the insight's own numbers

        $cur  = $an->getCollectionsInRange($this->tenantId, $semId, $cmp['mtd']['from'], $cmp['mtd']['to']);
        $prev = $an->getCollectionsInRange($this->tenantId, $semId, $cmp['prev_mtd']['from'], $cmp['prev_mtd']['to']);

        $curTotal  = (float) $cmp['mtd']['total'];
        $prevTotal = (float) $cmp['prev_mtd']['total'];
        $delta     = $prevTotal > 0 ? (int) round(($curTotal - $prevTotal) / $prevTotal * 100) : null;

        // Day-by-day running totals (day 1 … N) for both periods.
        $days   = (int) date('j', strtotime($cmp['mtd']['to']));
        $cumul  = static function (array $rows, int $days): array {
            $perDay = array_fill(1, $days, 0.0);
            foreach ($rows as $r) {
                $d = (int) date('j', strtotime($r['paid_at']));
                if ($d >= 1 && $d <= $days) { $perDay[$d] += (float) $r['amount']; }
            }
            $run = 0.0; $out = [];
            foreach ($perDay as $v) { $run += $v; $out[] = round($run, 2); }
            return $out;
        };
        $group = static function (array $rows, string $field, callable $label): array {
            $g = [];
            foreach ($rows as $r) {
                $k = $label((string) ($r[$field] ?? ''));
                $g[$k] = ($g[$k] ?? ['n' => 0, 'amt' => 0.0]);
                $g[$k]['n']++;
                $g[$k]['amt'] += (float) $r['amount'];
            }
            uasort($g, static fn ($a, $b) => $b['amt'] <=> $a['amt']);
            return $g;
        };
        $nice = static fn (string $s) => $s === '' ? 'Unspecified' : ucwords(str_replace('_', ' ', $s));

        $payUrl = static fn (array $p) => base_url('admin/payments?' . $semParam . '&status=completed&date_from=' . $p['from'] . '&date_to=' . $p['to']);

        return view('admin/insights/revenue_momentum', [
            'title'     => 'Payments Momentum — How It Is Calculated',
            'semLabel'  => $semLabel,
            'semParam'  => $semParam,
            'cmp'       => $cmp,
            'curRows'   => $cur,
            'prevRows'  => $prev,
            'curTotal'  => $curTotal,
            'prevTotal' => $prevTotal,
            'delta'     => $delta,
            'days'      => $days,
            'curCumul'  => $cumul($cur, $days),
            'prevCumul' => $cumul($prev, $days),
            'byMethod'  => ['cur' => $group($cur, 'method', $nice), 'prev' => $group($prev, 'method', $nice)],
            'byType'    => ['cur' => $group($cur, 'invoice_type', $nice), 'prev' => $group($prev, 'invoice_type', $nice)],
            'curUrl'    => $payUrl($cmp['mtd']),
            'prevUrl'   => $payUrl($cmp['prev_mtd']),
            'rowsSum'   => ['cur' => array_sum(array_map(static fn ($r) => (float) $r['amount'], $cur)),
                            'prev' => array_sum(array_map(static fn ($r) => (float) $r['amount'], $prev))],
        ]);
    }

    // ── Collection rate: payments received ÷ billed ────────────────────────

    private function collectionRate(): string
    {
        [$semId, $semLabel, $semParam] = $this->semester();
        $inv   = new InvoiceModel();
        $stats = $inv->getStats($this->tenantId, $semId);                // the insight's own numbers
        $rows  = $inv->getStatusBreakdown($this->tenantId, $semId);

        $order = ['paid' => 1, 'partial' => 2, 'pending' => 3, 'overdue' => 4, 'cancelled' => 8, 'refunded' => 9];
        usort($rows, static fn ($a, $b) => ($order[$a['status']] ?? 7) <=> ($order[$b['status']] ?? 7));
        foreach ($rows as &$r) {
            $r['billed_flag'] = !in_array($r['status'], MetricRules::NOT_BILLED_STATUSES, true);
            $r['url']         = base_url('admin/invoices?' . $semParam . '&status=' . $r['status']);
        }
        unset($r);

        $an      = new AnalyticsModel();
        $byType  = $an->getRevenueByType($this->tenantId, $semId);
        $topOwed = $an->getTopOutstanding($this->tenantId, 10, $semId);

        $rate = (float) $stats['collection_rate'];
        $band = $rate >= 90 ? ['healthy', 'Healthy', 'success'] : ($rate < 60 ? ['low', 'Needs attention', 'danger'] : ['watch', 'Watch', 'info']);

        return view('admin/insights/collection_rate', [
            'title'    => 'Collection Rate — How It Is Calculated',
            'semLabel' => $semLabel,
            'semParam' => $semParam,
            'stats'    => $stats,
            'rate'     => $rate,
            'band'     => $band,
            'rows'     => $rows,
            'byType'   => $byType,
            'topOwed'  => $topOwed,
            'invUrl'   => base_url('admin/invoices?' . $semParam),
            'outUrl'   => base_url('admin/invoices?status=outstanding&' . $semParam),
        ]);
    }

    // ── helpers ───────────────────────────────────────────────────────────

    /** [?int id, label, 'semester_id=…' link param] — the dashboard's shared semester resolver. */
    private function semester(): array
    {
        $id = (new \App\Services\SemesterService())->resolveSelectedId($this->tenantId, $this->request->getGet('semester_id'));
        $id = $id ? (int) $id : null;
        $label = 'All semesters';
        if ($id) {
            $row = db_connect()->table('nato_semesters')->select('name')
                ->where('id', $id)->where('tenant_id', $this->tenantId)->get()->getRowArray();
            if (!$row) {   // never show another tenant's term
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            }
            $label = $row['name'];
        }
        return [$id, $label, 'semester_id=' . ($id ?: 'all')];
    }
}
