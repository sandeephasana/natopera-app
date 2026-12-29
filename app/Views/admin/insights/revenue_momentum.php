<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * V5.9.503 — Smart Insight logic page: payments momentum (read-only).
 * Totals = AnalyticsModel::getCollectionsComparison (the insight's own call);
 * rows   = getCollectionsInRange (same filters) — they must add up to the totals.
 */
$money = static fn ($n) => '$' . number_format((float) $n, (abs((float) $n) >= 1000 || floor((float) $n) == (float) $n) ? 0 : 2);
$span  = static fn (array $p) => date('M j', strtotime($p['from'])) . '–' . date('j', strtotime($p['to']));
$curSpan  = $span($cmp['mtd']);
$prevSpan = $span($cmp['prev_mtd']);
$diff     = $curTotal - $prevTotal;
$up       = $delta !== null && $delta > 0;
$shown    = $delta !== null && abs($delta) >= 5;
$methods  = array_unique(array_merge(array_keys($byMethod['cur']), array_keys($byMethod['prev'])));
$types    = array_unique(array_merge(array_keys($byType['cur']), array_keys($byType['prev'])));
$okCur    = abs($rowsSum['cur'] - $curTotal) < 0.005;
$okPrev   = abs($rowsSum['prev'] - $prevTotal) < 0.005;
?>
<?= view('admin/insights/_style') ?>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<div class="ix">
  <a class="ix-back" data-back href="<?= base_url('school/dashboard') ?>"><i class="ri-arrow-left-line"></i> Back to dashboard</a>

  <div class="ix-hero">
    <div>
      <div class="ix-eyebrow"><i class="ri-lightbulb-flash-line"></i> Smart Insight · Payments momentum</div>
      <h1 class="ix-h1">
        <?php if ($delta === null): ?>No comparison yet — nothing was collected <?= esc($prevSpan) ?>
        <?php else: ?>Payments are <?= $up ? 'up' : ($delta < 0 ? 'down' : 'flat') ?> <?= abs($delta) ?>% vs the same days last month<?php endif; ?>
      </h1>
      <p class="ix-lead">Completed payments received <b><?= esc($curSpan) ?></b> (<?= $money($curTotal) ?>) compared with
        <b><?= esc($prevSpan) ?></b> (<?= $money($prevTotal) ?>) — the same number of days, so a half-finished month is never
        compared with a whole one.</p>
    </div>
    <span class="ix-pill"><i class="ri-calendar-event-line"></i> <?= esc($semLabel) ?></span>
  </div>

  <div class="ix-actions" style="margin-bottom:18px">
    <a class="ix-btn primary" href="<?= esc($curUrl, 'attr') ?>"><i class="ri-list-check-2"></i> Payments <?= esc($curSpan) ?></a>
    <a class="ix-btn" href="<?= esc($prevUrl, 'attr') ?>"><i class="ri-history-line"></i> Payments <?= esc($prevSpan) ?></a>
  </div>

  <div class="ix-grid ix-g4">
    <div class="ix-card ix-stat feature"><div class="l">This period · <?= esc($curSpan) ?></div><div class="v"><?= $money($curTotal) ?></div>
      <div class="s"><?= count($curRows) ?> completed payment<?= count($curRows) === 1 ? '' : 's' ?></div></div>
    <div class="ix-card ix-stat"><div class="l">Same days last month · <?= esc($prevSpan) ?></div><div class="v"><?= $money($prevTotal) ?></div>
      <div class="s"><?= count($prevRows) ?> completed payment<?= count($prevRows) === 1 ? '' : 's' ?></div></div>
    <div class="ix-card ix-stat"><div class="l">Difference</div><div class="v"><?= ($diff < 0 ? '−' : '+') . $money(abs($diff)) ?></div>
      <div class="s">this period minus last month</div></div>
    <div class="ix-card ix-stat"><div class="l">Change</div>
      <div class="v"><?php if ($delta === null): ?>—<?php else: ?><span class="ix-chip <?= $up ? 'up' : ($delta < 0 ? 'down' : 'flat') ?>" style="font-size:22px;padding:4px 14px">
        <i class="<?= $up ? 'ri-arrow-right-up-line' : ($delta < 0 ? 'ri-arrow-right-down-line' : 'ri-subtract-line') ?>"></i><?= abs($delta) ?>%</span><?php endif; ?></div>
      <div class="s"><?= $shown ? 'shown on the dashboard' : ($delta === null ? 'not shown — no payments last month' : 'not shown — under the 5% threshold') ?></div></div>
  </div>

  <div class="ix-grid ix-g32">
    <div class="ix-card">
      <h2 class="ix-h2"><i class="ri-functions"></i> How it is calculated</h2>
      <div class="ix-formula">
        <div class="f1">Change % = (This period − Same days last month) ÷ Same days last month × 100</div>
        <div class="f2">
          <?php if ($delta === null): ?>
            Not calculated — last month's period has <?= $money(0) ?>, and dividing by zero has no meaning.
          <?php else: ?>
            (<?= $money($curTotal) ?> <span class="op">−</span> <?= $money($prevTotal) ?>) <span class="op">÷</span> <?= $money($prevTotal) ?>
            <span class="op">× 100 =</span> <span class="res"><?= $delta > 0 ? '+' : ($delta < 0 ? '−' : '') ?><?= abs($delta) ?>%</span>
          <?php endif; ?>
        </div>
      </div>
      <ul class="ix-rules">
        <li><i class="ri-check-line"></i><span><b>Only completed payments count.</b> Payments awaiting approval, failed or refunded are left out — this is money actually received.</span></li>
        <li><i class="ri-check-line"></i><span><b>Same number of days.</b> Day 1 → today of this month (<?= esc($curSpan) ?>) vs day 1 → the same day of last month (<?= esc($prevSpan) ?>).</span></li>
        <li><i class="ri-check-line"></i><span><b>Dated by payment date</b> (when the payment was received), whole days.</span></li>
        <li><i class="ri-check-line"></i><span><b>Scope: <?= esc($semLabel) ?>.</b> <?= $semParam === 'semester_id=all'
          ? 'Every completed payment, including ones not linked to a semester.'
          : 'Only payments on invoices whose enrollment belongs to this semester.' ?></span></li>
        <li><i class="ri-check-line"></i><span><b>When it appears:</b> the dashboard shows this line only when last month's period has payments and the change is 5% or more either way.</span></li>
      </ul>
    </div>
    <div class="ix-card">
      <h2 class="ix-h2"><i class="ri-line-chart-line"></i> Running total, day by day</h2>
      <div id="ixCumul" role="img" aria-label="Running total of payments this month versus the same days last month"></div>
    </div>
  </div>

  <div class="ix-grid ix-g2">
    <div class="ix-card">
      <h2 class="ix-h2"><i class="ri-bank-card-line"></i> By payment method</h2>
      <table class="ix-table">
        <thead><tr><th>Method</th><th class="r"><?= esc($curSpan) ?></th><th class="r"><?= esc($prevSpan) ?></th></tr></thead>
        <tbody>
        <?php foreach ($methods as $m): $c = $byMethod['cur'][$m] ?? null; $p = $byMethod['prev'][$m] ?? null; ?>
          <tr><td><?= esc($m) ?></td>
            <td class="r"><?= $money($c['amt'] ?? 0) ?> <span class="ix-muted">(<?= (int) ($c['n'] ?? 0) ?>)</span></td>
            <td class="r"><?= $money($p['amt'] ?? 0) ?> <span class="ix-muted">(<?= (int) ($p['n'] ?? 0) ?>)</span></td></tr>
        <?php endforeach; if (!$methods): ?><tr><td colspan="3" class="ix-empty">No payments in either period.</td></tr><?php endif; ?>
        </tbody>
        <tfoot><tr><td>Total</td><td class="r"><?= $money($curTotal) ?></td><td class="r"><?= $money($prevTotal) ?></td></tr></tfoot>
      </table>
    </div>
    <div class="ix-card">
      <h2 class="ix-h2"><i class="ri-price-tag-3-line"></i> By invoice type</h2>
      <table class="ix-table">
        <thead><tr><th>Type</th><th class="r"><?= esc($curSpan) ?></th><th class="r"><?= esc($prevSpan) ?></th></tr></thead>
        <tbody>
        <?php foreach ($types as $m): $c = $byType['cur'][$m] ?? null; $p = $byType['prev'][$m] ?? null; ?>
          <tr><td><?= esc($m) ?></td>
            <td class="r"><?= $money($c['amt'] ?? 0) ?> <span class="ix-muted">(<?= (int) ($c['n'] ?? 0) ?>)</span></td>
            <td class="r"><?= $money($p['amt'] ?? 0) ?> <span class="ix-muted">(<?= (int) ($p['n'] ?? 0) ?>)</span></td></tr>
        <?php endforeach; if (!$types): ?><tr><td colspan="3" class="ix-empty">No payments in either period.</td></tr><?php endif; ?>
        </tbody>
        <tfoot><tr><td>Total</td><td class="r"><?= $money($curTotal) ?></td><td class="r"><?= $money($prevTotal) ?></td></tr></tfoot>
      </table>
    </div>
  </div>

  <div class="ix-grid ix-g2">
    <?php foreach ([[$curSpan, $curRows, $curTotal, $okCur, $curUrl, 'This period'], [$prevSpan, $prevRows, $prevTotal, $okPrev, $prevUrl, 'Same days last month']] as [$lbl, $rows, $tot, $ok, $url, $cap]): ?>
    <div class="ix-card">
      <h2 class="ix-h2"><i class="ri-file-list-3-line"></i> <?= esc($cap) ?> · <?= esc($lbl) ?>
        <a class="ix-btn" style="margin-left:auto;height:32px;font-size:13px" href="<?= esc($url, 'attr') ?>">Open list <i class="ri-arrow-right-line"></i></a></h2>
      <div class="ix-scroll">
        <table class="ix-table">
          <thead><tr><th>Date</th><th>Student</th><th class="hide-sm">Invoice</th><th class="hide-sm">Method</th><th class="r">Amount</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr><td><?= date('M j', strtotime($r['paid_at'])) ?></td>
              <td><?= esc($r['student_name'] ?: '—') ?></td>
              <td class="hide-sm"><?php if (!empty($r['order_id'])): ?><a href="<?= base_url('admin/invoices/view/' . (int) $r['order_id']) ?>"><?= esc($r['bill_id'] ?: ('#' . $r['order_id'])) ?></a><?php else: ?>—<?php endif; ?></td>
              <td class="hide-sm"><?= esc(ucwords(str_replace('_', ' ', (string) $r['method']))) ?></td>
              <td class="r"><b><?= $money($r['amount']) ?></b></td></tr>
          <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="ix-empty">No completed payments in this period.</td></tr><?php endif; ?>
          </tbody>
          <tfoot><tr><td colspan="2">Total</td><td class="hide-sm"></td><td class="hide-sm"></td><td class="r"><?= $money($tot) ?></td></tr></tfoot>
        </table>
      </div>
      <div class="ix-check"><?php if ($ok): ?><i class="ri-checkbox-circle-fill"></i> <?= count($rows) === 1 ? 'This payment matches' : 'These ' . count($rows) . ' payments add up to' ?> exactly the figure used in the insight.
        <?php else: ?><i class="ri-error-warning-fill" style="color:#e11d48"></i> Rows total <?= $money(array_sum(array_column($rows, 'amount'))) ?> — differs from the insight figure.<?php endif; ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
(function () {
  if (typeof ApexCharts === 'undefined') return;
  const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
  const money = v => '$' + Math.round(v).toLocaleString();
  const days = <?= json_encode(range(1, max(1, (int) $days))) ?>;
  const cur  = <?= json_encode($curCumul) ?>, prev = <?= json_encode($prevCumul) ?>;
  const mCur = <?= json_encode(date('M', strtotime($cmp['mtd']['from']))) ?>, mPrev = <?= json_encode(date('M', strtotime($cmp['prev_mtd']['from']))) ?>;
  new ApexCharts(document.getElementById('ixCumul'), {
    chart: { type: 'area', height: 300, toolbar: { show: false }, zoom: { enabled: false }, background: 'transparent', fontFamily: "'EB Garamond', Garamond, serif" },
    series: [{ name: mCur + ' (this period)', data: cur }, { name: mPrev + ' (same days)', data: prev }],
    colors: ['#0ea5e9', '#94a3b8'], stroke: { curve: 'smooth', width: [3.4, 2.4], dashArray: [0, 6] },
    fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: 0, stops: [0, 95] } },
    dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left', fontWeight: 700, labels: { colors: 'var(--text-secondary)' } },
    grid: { borderColor: dark ? 'rgba(148,163,184,.14)' : 'rgba(14,165,233,.10)', strokeDashArray: 4 },
    xaxis: { categories: days, title: { text: 'Day of month', style: { color: 'var(--text-secondary)', fontWeight: 700 } },
      labels: { style: { colors: 'var(--text-secondary)', fontWeight: 700 } }, axisBorder: { show: false }, axisTicks: { show: false }, tooltip: { enabled: false } },
    yaxis: { min: 0, labels: { formatter: money, style: { colors: 'var(--text-secondary)', fontWeight: 700 } } },
    tooltip: { shared: true, custom: ({ dataPointIndex: i }) => '<div class="ix-tip"><span>By day ' + days[i] + '</span><b>' + mCur + ': ' + money(cur[i]) + '</b><b>' + mPrev + ': ' + money(prev[i]) + '</b></div>' }
  }).render();
})();
</script>
<?= $this->endSection() ?>
