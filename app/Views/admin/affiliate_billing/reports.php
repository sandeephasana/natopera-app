<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Affiliate Billing — Reports (V6.9.001 redesign). View-only change.
 *
 * Every number on this page is aggregated from $invoices — the SAME rows the
 * CSV / Excel / PDF exports receive for the same filters — so the screen and
 * the download can never disagree. Nothing is recalculated from billing
 * settings; per-invoice figures come from the stored snapshot through
 * AffiliateBillingCalculator::invoiceBasis().
 *
 * @var array $invoices   forSchool() rows for the filters (max 200)
 * @var array $affiliates id, name
 * @var array $filters    affiliate_id, status, year, month
 */
$mShort = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$mLong  = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$usd    = fn($v): string => '$' . number_format((float) $v, 2);
$status = fn(string $s): string => ucfirst(str_replace('_', ' ', $s));
$period = fn(array $r): string => $mShort[(int) $r['billing_month']] . ' ' . (int) $r['billing_year'];
$dS     = fn(?string $d): string => $d ? date('M d, Y', strtotime($d)) : '—';
$today  = strtotime('today');
$OPEN   = ['pending', 'partially_paid', 'overdue'];
$STATUS = ['paid' => ['#d1fae5', '#065f46'], 'pending' => ['#e0f2fe', '#0369a1'], 'partially_paid' => ['#fef3c7', '#92400e'], 'overdue' => ['#fee2e2', '#991b1b'], 'cancelled' => ['#f1f5f9', '#475569']];
$typeChip = ['per_student' => ['#e0f2fe', '#075985'], 'percent_revenue' => ['#e0f2fe', '#0369a1'], 'fixed' => ['#fef3c7', '#92400e'], 'custom' => ['#f1f5f9', '#334155']];

// ── aggregates (from the filtered rows only) ─────────────────────────────
$n = count($invoices); $billed = 0.0; $paid = 0.0; $outstanding = 0.0; $overdueAmt = 0.0; $cancelledAmt = 0.0;
$byStatus = []; $byAff = []; $byMonth = array_fill(1, 12, ['billed' => 0.0, 'paid' => 0.0, 'n' => 0]);
foreach ($invoices as $inv) {
    $t = (float) $inv['total_amount']; $p = (float) $inv['amount_paid']; $s = (string) $inv['status'];
    $billed += $t; $paid += $p;
    if (in_array($s, $OPEN, true)) { $outstanding += max(0.0, $t - $p); }
    if ($s === 'overdue') { $overdueAmt += max(0.0, $t - $p); }
    if ($s === 'cancelled') { $cancelledAmt += $t; }
    $byStatus[$s] ??= ['n' => 0, 'amount' => 0.0]; $byStatus[$s]['n']++; $byStatus[$s]['amount'] += $t;
    $aid = (int) $inv['affiliate_id'];
    $byAff[$aid] ??= ['name' => $inv['affiliate_name'] ?: 'Affiliate #' . $aid, 'n' => 0, 'billed' => 0.0, 'paid' => 0.0, 'outstanding' => 0.0, 'overdue' => 0, 'students' => 0];
    $byAff[$aid]['n']++; $byAff[$aid]['billed'] += $t; $byAff[$aid]['paid'] += $p;
    if (in_array($s, $OPEN, true)) { $byAff[$aid]['outstanding'] += max(0.0, $t - $p); }
    if ($s === 'overdue') { $byAff[$aid]['overdue']++; }
    $byAff[$aid]['students'] = max($byAff[$aid]['students'], (int) $inv['student_count']);
    if ((int) $inv['billing_year'] === (int) $filters['year']) { $m = (int) $inv['billing_month']; $byMonth[$m]['billed'] += $t; $byMonth[$m]['paid'] += $p; $byMonth[$m]['n']++; }
}
uasort($byAff, fn($a, $b) => $b['billed'] <=> $a['billed']);
$collectRate = $billed > 0 ? (int) round($paid / $billed * 100) : 0;
$maxMonth = max(1e-9, max(array_map(fn($m) => $m['billed'], $byMonth)));
$hasFilter = $filters['affiliate_id'] !== '' || $filters['status'] !== '' || $filters['month'] !== '';
$qs = http_build_query(['affiliate' => $filters['affiliate_id'], 'status' => $filters['status'], 'year' => $filters['year'], 'month' => $filters['month']]);
$scopeLabel = ($filters['month'] !== '' ? $mLong[(int) $filters['month']] . ' ' : '') . (int) $filters['year']
    . ($filters['affiliate_id'] !== '' ? ' · ' . (array_column($affiliates, 'name', 'id')[(int) $filters['affiliate_id']] ?? 'affiliate #' . $filters['affiliate_id']) : ' · all affiliates')
    . ($filters['status'] !== '' ? ' · ' . $status($filters['status']) : '');
?>
<style>
:root { --abr-bg: var(--bg-primary, #f5f6f8); --abr-card: var(--bg-card, #fff); --abr-card-2: var(--bg-card-2, #f8fafc); --abr-text: var(--text-primary, #111111); --abr-text-sec: var(--text-secondary, #6b7280); --abr-muted: var(--text-faint, #9ca3af); --abr-border: var(--border-color, #e5e7eb); --abr-accent: var(--accent, #0ea5e9); --abr-hover: var(--bg-hover, #fcfbfe); }
.abr-wrap { font-family: inherit; background: var(--abr-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--abr-text); }
.abr-wrap * { box-sizing: border-box; }
.abr-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 18px; flex-wrap: wrap; gap: 14px; }
.abr-header h1 { font-size: 28px; font-weight: 900; margin: 0 0 4px; letter-spacing: -.4px; display: flex; align-items: center; gap: 10px; }
.abr-header p { font-size: 15.5px; color: var(--abr-text-sec); margin: 0; font-weight: 500; }
.abr-scope { display: inline-flex; align-items: center; gap: 6px; margin-top: 8px; font-size: 14px; font-weight: 800; color: #075985; background: #e0f2fe; border-radius: 20px; padding: 4px 11px; }
.abr-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.abr-btn { display: inline-flex; align-items: center; gap: 7px; border-radius: 11px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; transition: .18s; font-family: inherit; border: 1.5px solid var(--abr-border); background: var(--abr-card); color: var(--abr-text); white-space: nowrap; line-height: 1; }
.abr-btn i { font-size: 17px; }
.abr-btn:hover { border-color: var(--abr-accent); color: var(--abr-accent); transform: translateY(-1px); }
.abr-btn.exp { background: var(--abr-card-2); }
.abr-btn.filter { background: var(--accent-grad); color: #fff; border-color: transparent; box-shadow: 0 4px 12px rgba(17,17,17,.22); }
.abr-btn.filter:hover { color: #fff; }
.abr-btn.reset { color: var(--abr-text-sec); background: transparent; border-color: transparent; padding: 10px 12px; }

/* KPIs */
.abr-kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 16px; }
.abr-kpi { background: var(--abr-card); border: 1px solid var(--abr-border); border-radius: 16px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 4px 14px rgba(0,0,0,.02); min-width: 0; }
.abr-kpi-ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; flex: 0 0 auto; }
.abr-kpi-val { font-size: 23px; font-weight: 900; line-height: 1.05; letter-spacing: -.3px; font-variant-numeric: tabular-nums; white-space: nowrap; }
.abr-kpi-lbl { font-size: 12.5px; font-weight: 800; color: var(--abr-text-sec); text-transform: uppercase; letter-spacing: .5px; margin-top: 3px; white-space: nowrap; }
.abr-kpi-sub { font-size: 13px; color: var(--abr-muted); font-weight: 600; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* cards */
.abr-card { background: var(--abr-card); border-radius: 20px; border: 1px solid var(--abr-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.03); margin-bottom: 16px; }
.abr-card-hd { padding: 14px 20px; border-bottom: 1px solid var(--abr-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
.abr-card-hd h3 { margin: 0; font-size: 17px; font-weight: 900; display: flex; align-items: center; gap: 9px; }
.abr-card-hd h3 i { color: var(--abr-accent); font-size: 19px; }
.abr-hint { font-size: 14px; color: var(--abr-text-sec); font-weight: 600; }
.abr-card-bd { padding: 16px 20px; }

/* filters */
.abr-filters { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; padding: 14px 20px; background: var(--abr-card-2); }
.abr-field { display: flex; flex-direction: column; gap: 5px; min-width: 140px; flex: 1 1 140px; }
.abr-field label { font-size: 12.5px; font-weight: 800; color: var(--abr-text-sec); text-transform: uppercase; letter-spacing: .5px; }
.abr-field select { width: 100%; padding: 9px 34px 9px 12px; border: 1.5px solid var(--abr-border); border-radius: 11px; font-size: 15px; font-family: inherit; outline: none; background: var(--abr-card) url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%239a97ad' stroke-width='2.5'><path d='M6 9l6 6 6-6'/></svg>") no-repeat right 12px center; color: var(--abr-text); appearance: none; -webkit-appearance: none; cursor: pointer; }
.abr-field select:focus { border-color: var(--abr-accent); box-shadow: 0 0 0 3px rgba(14, 165, 233,.12); }
.abr-filter-actions { display: flex; gap: 8px; align-items: center; }

/* two-column analytics */
.abr-two { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 16px; align-items: start; }
.abr-status { display: flex; flex-direction: column; gap: 10px; }
.abr-status-row { display: grid; grid-template-columns: 130px 1fr auto; gap: 10px; align-items: center; font-size: 15px; }
.abr-status-row .lbl { display: inline-flex; align-items: center; gap: 6px; font-weight: 800; border-radius: 20px; padding: 3px 10px 3px 8px; font-size: 13px; white-space: nowrap; }
.abr-status-row .lbl::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .85; }
.abr-status-row .bar { height: 10px; border-radius: 6px; background: var(--abr-border); overflow: hidden; }
.abr-status-row .bar > span { display: block; height: 100%; border-radius: 6px; }
.abr-status-row .num { font-weight: 900; font-variant-numeric: tabular-nums; white-space: nowrap; text-align: right; }
.abr-status-row .num small { display: block; font-weight: 700; color: var(--abr-muted); font-size: 13px; }
.abr-rate { margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--abr-border); display: flex; align-items: center; gap: 14px; }
.abr-rate .big { font-size: 30px; font-weight: 900; color: var(--abr-accent); font-variant-numeric: tabular-nums; }
.abr-rate .bar { flex: 1; height: 10px; border-radius: 6px; background: var(--abr-border); overflow: hidden; }
.abr-rate .bar > span { display: block; height: 100%; background: linear-gradient(90deg, #0ea5e9, #7dd3fc); border-radius: 6px; }
.abr-rate .txt { font-size: 14px; font-weight: 700; color: var(--abr-text-sec); white-space: nowrap; }

/* monthly trend (pure CSS) */
.abr-chart { display: grid; grid-template-columns: repeat(12, 1fr); gap: 6px; align-items: end; height: 170px; padding: 6px 0 0; }
.abr-col { display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; gap: 4px; min-width: 0; }
.abr-col .stack { width: 100%; max-width: 34px; display: flex; flex-direction: column; justify-content: flex-end; height: 100%; }
.abr-col .b { width: 100%; border-radius: 6px 6px 0 0; background: #bae6fd; position: relative; min-height: 2px; }
.abr-col .b > i { position: absolute; left: 0; right: 0; bottom: 0; border-radius: 6px 6px 0 0; background: linear-gradient(180deg, #0ea5e9, #0369a1); }
.abr-col .m { font-size: 12px; font-weight: 800; color: var(--abr-muted); text-transform: uppercase; }
.abr-col.cur .m { color: var(--abr-accent); }
.abr-col .v { font-size: 12px; font-weight: 800; color: var(--abr-text-sec); font-variant-numeric: tabular-nums; white-space: nowrap; }
.abr-legend { display: flex; gap: 14px; font-size: 13.5px; color: var(--abr-text-sec); font-weight: 700; margin-top: 10px; }
.abr-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }

/* tables */
.abr-scroll { overflow-x: auto; }
.abr-tbl { width: 100%; border-collapse: collapse; }
.abr-tbl th { font-size: 12.5px; font-weight: 800; color: var(--abr-text-sec); text-transform: uppercase; letter-spacing: .6px; padding: 11px 16px; border-bottom: 1px solid var(--abr-border); text-align: left; background: var(--abr-card-2); white-space: nowrap; }
.abr-tbl th.num, .abr-tbl td.num { text-align: right; }
.abr-tbl td { padding: 12px 16px; border-bottom: 1px solid var(--abr-border); font-size: 15px; vertical-align: middle; }
.abr-tbl tbody tr:last-child td { border-bottom: none; }
.abr-tbl tbody tr:hover td { background: var(--abr-hover); }
.abr-tbl tfoot td { font-weight: 900; background: var(--abr-card-2); border-top: 2px solid var(--abr-border); font-variant-numeric: tabular-nums; }
.abr-tbl .money { font-weight: 800; font-variant-numeric: tabular-nums; white-space: nowrap; }
.abr-tbl .paid { color: #059669; } .abr-tbl .due { color: #b45309; } .abr-tbl .settled { color: #059669; font-weight: 800; }
.abr-inv-no { font-weight: 900; color: #0284c7; text-decoration: none; }
.abr-inv-no:hover { text-decoration: underline; }
.abr-sub { font-size: 13px; color: var(--abr-muted); font-weight: 600; margin-top: 2px; }
.abr-chip { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .3px; border-radius: 6px; padding: 3px 8px; white-space: nowrap; display: inline-block; }
.abr-badge { border-radius: 20px; padding: 3px 10px 3px 8px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
.abr-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .85; }
.abr-sem { font-size: 14px; font-weight: 700; color: #0c4a6e; white-space: nowrap; }
.abr-sem.na { color: #9a3412; } .abr-sem.none { color: var(--abr-muted); font-weight: 600; }
.abr-empty { text-align: center; padding: 56px 20px; color: var(--abr-text-sec); }
.abr-empty .ic { font-size: 46px; margin-bottom: 12px; opacity: .6; }
.abr-empty p { font-size: 16px; font-weight: 600; margin: 0 0 12px; }
.abr-mini { display: inline-flex; align-items: center; gap: 4px; font-size: 13.5px; font-weight: 800; color: var(--abr-accent); text-decoration: none; white-space: nowrap; }
.abr-mini:hover { text-decoration: underline; }

/* mobile cards for the detail list */
.abr-mcards { display: none; }
@media (max-width: 1200px) { .abr-kpis { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 1000px) { .abr-two { grid-template-columns: 1fr; } }
@media (max-width: 760px) {
  .abr-wrap { padding: 14px 12px 60px; }
  .abr-header h1 { font-size: 24px; }
  .abr-actions { width: 100%; } .abr-actions .abr-btn { flex: 1 1 auto; justify-content: center; }
  .abr-kpis { grid-template-columns: repeat(2, 1fr); gap: 8px; }
  .abr-kpi { padding: 12px 13px; gap: 10px; } .abr-kpi-ic { width: 36px; height: 36px; font-size: 18px; } .abr-kpi-val { font-size: 20px; }
  .abr-filters { padding: 12px 14px; } .abr-field { min-width: calc(50% - 5px); flex: 1 1 calc(50% - 5px); } .abr-filter-actions { width: 100%; } .abr-filter-actions .abr-btn { flex: 1; justify-content: center; }
  .abr-status-row { grid-template-columns: 110px 1fr auto; }
  .abr-chart { height: 130px; gap: 3px; } .abr-col .v { display: none; }
  .abr-scroll.detail { display: none; }
  .abr-mcards { display: flex; flex-direction: column; gap: 10px; padding: 12px; }
  .abr-mc { border: 1px solid var(--abr-border); border-radius: 14px; padding: 12px 14px; background: var(--abr-card); }
  .abr-mc-hd { display: flex; justify-content: space-between; gap: 8px; align-items: flex-start; }
  .abr-mc-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; margin-top: 10px; }
  .abr-mc-grid .k { font-size: 11.5px; font-weight: 800; color: var(--abr-muted); text-transform: uppercase; letter-spacing: .4px; }
  .abr-mc-grid .v { font-size: 15.5px; font-weight: 900; margin-top: 2px; font-variant-numeric: tabular-nums; }
}
@media print { .abr-actions, .abr-filters, .abr-mcards, .abr-mini { display: none !important; } .abr-card { break-inside: avoid; box-shadow: none; } .abr-wrap { padding: 0; background: #fff; } }
</style>

<div class="abr-wrap">
  <div class="abr-header">
    <div>
      <h1>Affiliate Billing Reports<?= help_button('admin.affiliate_billing.reports') ?></h1>
      <p>Invoicing history by affiliate, period and status — the figures below are exactly what the exports contain.</p>
      <div class="abr-scope"><i class="ri-filter-3-line"></i> <?= esc($scopeLabel) ?> · <?= $n ?> invoice<?= $n === 1 ? '' : 's' ?></div>
    </div>
<?= view("partials/semester_selector", ["semesters" => [], "selectedSemesterId" => null, "disabled" => true, "note" => "Not semester-scoped — affiliate billing runs on its own commercial cycle, not an academic term."]) ?>
    <div class="abr-actions">
      <a href="<?= esc(base_url('admin/affiliate-billing/export/csv?' . $qs)) ?>" class="abr-btn exp"><i class="ri-file-text-line"></i> CSV</a>
      <a href="<?= esc(base_url('admin/affiliate-billing/export/excel?' . $qs)) ?>" class="abr-btn exp"><i class="ri-file-excel-line"></i> Excel</a>
      <a href="<?= esc(base_url('admin/affiliate-billing/export/pdf?' . $qs)) ?>" class="abr-btn exp" target="_blank"><i class="ri-file-pdf-line"></i> PDF</a>
      <button type="button" class="abr-btn" onclick="window.print()"><i class="ri-printer-line"></i> Print</button>
      <a data-back href="<?= base_url('admin/affiliate-billing') ?>" class="abr-btn"><i class="ri-arrow-left-line"></i> Back</a>
    </div>
  </div>

  <!-- ══ Filters ══ -->
  <div class="abr-card">
    <form method="get" class="abr-filters">
      <div class="abr-field"><label for="r-aff">Affiliate</label>
        <select name="affiliate" id="r-aff"><option value="">All Affiliates</option>
          <?php foreach ($affiliates as $a): ?><option value="<?= (int) $a['id'] ?>" <?= ((string) $filters['affiliate_id'] === (string) $a['id']) ? 'selected' : '' ?>><?= esc($a['name'] !== '' ? $a['name'] : 'Affiliate #' . $a['id']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="abr-field"><label for="r-status">Status</label>
        <select name="status" id="r-status"><option value="">All Statuses</option>
          <?php foreach (['pending', 'partially_paid', 'paid', 'overdue', 'cancelled'] as $s): ?><option value="<?= $s ?>" <?= ($filters['status'] === $s) ? 'selected' : '' ?>><?= $status($s) ?></option><?php endforeach; ?>
        </select></div>
      <div class="abr-field"><label for="r-year">Year</label>
        <select name="year" id="r-year">
          <?php for ($y = (int) date('Y') + 1; $y >= (int) date('Y') - 3; $y--): ?><option value="<?= $y ?>" <?= ((int) $filters['year'] === $y) ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?>
        </select></div>
      <div class="abr-field"><label for="r-month">Month</label>
        <select name="month" id="r-month"><option value="">All Months</option>
          <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= ((string) $filters['month'] === (string) $m) ? 'selected' : '' ?>><?= $mLong[$m] ?></option><?php endfor; ?>
        </select></div>
      <div class="abr-filter-actions">
        <button type="submit" class="abr-btn filter"><i class="ri-filter-3-line"></i> Run Report</button>
        <a href="<?= base_url('admin/affiliate-billing/reports') ?>" class="abr-btn reset">Reset</a>
      </div>
    </form>
  </div>

  <?php if (empty($invoices)): ?>
    <div class="abr-card"><div class="abr-empty"><div class="ic">📑</div><p>No invoices match the selected filters.</p><a href="<?= base_url('admin/affiliate-billing/reports') ?>" class="abr-btn">Reset filters</a></div></div>
  <?php else: ?>

  <!-- ══ KPIs (filtered set) ══ -->
  <div class="abr-kpis">
    <div class="abr-kpi"><div class="abr-kpi-ic" style="background:#e0f2fe;color:#075985;"><i class="ri-file-list-3-line"></i></div><div><div class="abr-kpi-val"><?= $n ?></div><div class="abr-kpi-lbl">Invoices</div><div class="abr-kpi-sub"><?= count($byAff) ?> affiliate<?= count($byAff) === 1 ? '' : 's' ?></div></div></div>
    <div class="abr-kpi"><div class="abr-kpi-ic" style="background:#e0f2fe;color:#0284c7;"><i class="ri-bill-line"></i></div><div><div class="abr-kpi-val"><?= $usd($billed) ?></div><div class="abr-kpi-lbl">Billed</div><div class="abr-kpi-sub"><?= $cancelledAmt > 0 ? 'incl. ' . $usd($cancelledAmt) . ' cancelled' : 'gross invoiced' ?></div></div></div>
    <div class="abr-kpi"><div class="abr-kpi-ic" style="background:#d1fae5;color:#059669;"><i class="ri-hand-coin-line"></i></div><div><div class="abr-kpi-val" style="color:#059669;"><?= $usd($paid) ?></div><div class="abr-kpi-lbl">Collected</div><div class="abr-kpi-sub"><?= $collectRate ?>% of billed</div></div></div>
    <div class="abr-kpi"><div class="abr-kpi-ic" style="background:#fef3c7;color:#b45309;"><i class="ri-time-line"></i></div><div><div class="abr-kpi-val" style="color:<?= $outstanding > 0.005 ? '#b45309' : '#059669' ?>;"><?= $usd($outstanding) ?></div><div class="abr-kpi-lbl">Outstanding</div><div class="abr-kpi-sub"><?= ($byStatus['pending']['n'] ?? 0) + ($byStatus['partially_paid']['n'] ?? 0) + ($byStatus['overdue']['n'] ?? 0) ?> open invoices</div></div></div>
    <div class="abr-kpi"><div class="abr-kpi-ic" style="background:#fee2e2;color:#dc2626;"><i class="ri-error-warning-line"></i></div><div><div class="abr-kpi-val" style="color:<?= $overdueAmt > 0.005 ? '#dc2626' : 'var(--abr-muted)' ?>;"><?= $usd($overdueAmt) ?></div><div class="abr-kpi-lbl">Overdue</div><div class="abr-kpi-sub"><?= $byStatus['overdue']['n'] ?? 0 ?> invoice<?= ($byStatus['overdue']['n'] ?? 0) === 1 ? '' : 's' ?> past due</div></div></div>
  </div>

  <div class="abr-two">
    <!-- ══ Status breakdown ══ -->
    <div class="abr-card">
      <div class="abr-card-hd"><h3><i class="ri-pie-chart-2-line"></i> By Status</h3><span class="abr-hint">share of billed amount</span></div>
      <div class="abr-card-bd">
        <div class="abr-status">
          <?php foreach (['paid', 'partially_paid', 'pending', 'overdue', 'cancelled'] as $s): if (empty($byStatus[$s])) continue; [$bg, $fg] = $STATUS[$s]; $share = $billed > 0 ? $byStatus[$s]['amount'] / $billed * 100 : 0; ?>
            <div class="abr-status-row">
              <span class="lbl" style="background:<?= $bg ?>;color:<?= $fg ?>;"><?= $status($s) ?></span>
              <div class="bar"><span style="width:<?= (int) round($share) ?>%;background:<?= $fg ?>;"></span></div>
              <div class="num"><?= $usd($byStatus[$s]['amount']) ?><small><?= $byStatus[$s]['n'] ?> inv · <?= (int) round($share) ?>%</small></div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="abr-rate">
          <div class="big"><?= $collectRate ?>%</div>
          <div class="bar"><span style="width:<?= $collectRate ?>%"></span></div>
          <div class="txt">collection rate<br><?= $usd($paid) ?> of <?= $usd($billed) ?></div>
        </div>
      </div>
    </div>

    <!-- ══ Monthly trend ══ -->
    <div class="abr-card">
      <div class="abr-card-hd"><h3><i class="ri-bar-chart-2-line"></i> Monthly Trend <?= (int) $filters['year'] ?></h3><span class="abr-hint">billed vs collected per invoice period</span></div>
      <div class="abr-card-bd">
        <div class="abr-chart">
          <?php foreach ($byMonth as $m => $mm): $h = $mm['billed'] > 0 ? max(4, (int) round($mm['billed'] / $maxMonth * 100)) : 0; $ph = $mm['billed'] > 0 ? (int) round($mm['paid'] / $mm['billed'] * 100) : 0; ?>
            <div class="abr-col <?= ((int) $filters['year'] === (int) date('Y') && $m === (int) date('n')) ? 'cur' : '' ?>" title="<?= $mLong[$m] ?>: billed <?= $usd($mm['billed']) ?>, collected <?= $usd($mm['paid']) ?>, <?= $mm['n'] ?> invoice<?= $mm['n'] === 1 ? '' : 's' ?>">
              <div class="v"><?= $mm['billed'] > 0 ? '$' . number_format($mm['billed'] / 1000, 1) . 'k' : '' ?></div>
              <div class="stack"><div class="b" style="height:<?= $h ?>%;"><i style="height:<?= $ph ?>%;"></i></div></div>
              <div class="m"><?= $mShort[$m] ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="abr-legend"><span><i style="background:#bae6fd;"></i>Billed</span><span><i style="background:#0284c7;"></i>Collected</span></div>
      </div>
    </div>
  </div>

  <!-- ══ By affiliate ══ -->
  <div class="abr-card">
    <div class="abr-card-hd"><h3><i class="ri-community-line"></i> By Affiliate</h3><span class="abr-hint">ranked by billed amount</span></div>
    <div class="abr-scroll">
      <table class="abr-tbl" style="min-width:720px;">
        <thead><tr><th>Affiliate</th><th class="num">Invoices</th><th class="num">Billed</th><th class="num">Collected</th><th class="num">Outstanding</th><th>Collection</th><th class="num">Overdue</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($byAff as $aid => $ba): $rate = $ba['billed'] > 0 ? (int) round($ba['paid'] / $ba['billed'] * 100) : 0; ?>
          <tr>
            <td style="font-weight:800;"><?= esc($ba['name']) ?></td>
            <td class="num"><?= $ba['n'] ?></td>
            <td class="num money"><?= $usd($ba['billed']) ?></td>
            <td class="num money paid"><?= $usd($ba['paid']) ?></td>
            <td class="num money <?= $ba['outstanding'] > 0.005 ? 'due' : 'settled' ?>"><?= $usd($ba['outstanding']) ?></td>
            <td style="min-width:140px;"><div style="display:flex;align-items:center;gap:8px;"><div style="flex:1;height:8px;border-radius:5px;background:var(--abr-border);overflow:hidden;"><span style="display:block;height:100%;width:<?= $rate ?>%;background:linear-gradient(90deg,#10b981,#34d399);border-radius:5px;"></span></div><b style="font-size:14px;"><?= $rate ?>%</b></div></td>
            <td class="num" style="color:<?= $ba['overdue'] > 0 ? '#dc2626' : 'var(--abr-muted)' ?>;font-weight:800;"><?= $ba['overdue'] ?></td>
            <td class="num"><a href="<?= esc(base_url('admin/affiliate-billing/reports?' . http_build_query(['affiliate' => $aid, 'status' => $filters['status'], 'year' => $filters['year'], 'month' => $filters['month']]))) ?>" class="abr-mini"><i class="ri-filter-3-line"></i> Only this</a> &nbsp; <a href="<?= base_url('admin/analytics/affiliate/' . (int) $aid) ?>" class="abr-mini"><i class="ri-line-chart-line"></i> Analytics</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td>Total</td><td class="num"><?= $n ?></td><td class="num"><?= $usd($billed) ?></td><td class="num paid"><?= $usd($paid) ?></td><td class="num"><?= $usd($outstanding) ?></td><td><?= $collectRate ?>%</td><td class="num"><?= $byStatus['overdue']['n'] ?? 0 ?></td><td></td></tr></tfoot>
      </table>
    </div>
  </div>

  <!-- ══ Invoice detail ══ -->
  <div class="abr-card">
    <div class="abr-card-hd"><h3><i class="ri-file-list-3-line"></i> Invoice Detail</h3><span class="abr-hint"><?= $n ?> row<?= $n === 1 ? '' : 's' ?><?= $n >= 200 ? ' · showing the first 200 — narrow the filters or use an export for the full set' : '' ?></span></div>
    <div class="abr-scroll detail">
      <table class="abr-tbl" style="min-width:1080px;">
        <thead><tr><th>Invoice #</th><th>Affiliate</th><th>Period</th><th>Billing Semester</th><th>Basis</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th><th>Due Date</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $inv):
          $basis = \App\Services\AffiliateBillingCalculator::invoiceBasis($inv);
          $bal = max(0.0, round((float) $inv['total_amount'] - (float) $inv['amount_paid'], 2));
          $late = $bal > 0.005 && $inv['status'] !== 'cancelled' && strtotime($inv['due_date']) < $today;
          $semBased = in_array($inv['billing_type'], ['per_student', 'percent_revenue'], true);
          [$cBg, $cFg] = $typeChip[$inv['billing_type']] ?? $typeChip['custom']; [$sBg, $sFg] = $STATUS[$inv['status']] ?? $STATUS['cancelled'];
        ?>
          <tr>
            <td><a href="<?= base_url('admin/affiliate-billing/invoice/' . (int) $inv['id']) ?>" class="abr-inv-no"><?= esc($inv['invoice_number']) ?></a><?= $inv['invoice_kind'] === 'manual' ? '<div class="abr-sub">additional</div>' : '' ?></td>
            <td style="font-weight:800;"><?= esc($inv['affiliate_name'] ?: 'Affiliate #' . $inv['affiliate_id']) ?></td>
            <td><?= $period($inv) ?><?= $semBased && (int) $inv['period_index'] > 0 && (int) $inv['contract_months'] > 0 ? '<div class="abr-sub">month ' . (int) $inv['period_index'] . ' of ' . (int) $inv['contract_months'] . '</div>' : '' ?></td>
            <td><?php if (!$semBased): ?><span class="abr-sem none">not semester based</span>
                <?php elseif (!empty($inv['semester_name']) || !empty($inv['semester_id'])): ?><span class="abr-sem" title="<?= esc(($inv['semester_start_date'] ? $dS($inv['semester_start_date']) . ' – ' . $dS($inv['semester_end_date']) : ''), 'attr') ?>"><?= esc($inv['semester_name'] ?: 'Semester #' . (int) $inv['semester_id']) ?></span><?php if (!empty($inv['semester_start_date'])): ?><div class="abr-sub"><?= $dS($inv['semester_start_date']) ?> – <?= $dS($inv['semester_end_date']) ?></div><?php endif; ?>
                <?php else: ?><span class="abr-sem na">not recorded</span><?php endif; ?></td>
            <td><span class="abr-chip" style="background:<?= $cBg ?>;color:<?= $cFg ?>;"><?= esc($basis['label']) ?></span><div class="abr-sub" style="white-space:nowrap;"><?= esc($basis['value']) ?></div></td>
            <td class="num money"><?= $usd($inv['total_amount']) ?></td>
            <td class="num money paid"><?= $usd($inv['amount_paid']) ?></td>
            <td class="num money <?= $inv['status'] === 'cancelled' ? '' : ($bal > 0.005 ? 'due' : 'settled') ?>"><?= $inv['status'] === 'cancelled' ? '—' : ($bal > 0.005 ? $usd($bal) : 'Settled') ?></td>
            <td style="white-space:nowrap;<?= $late ? 'color:#dc2626;font-weight:800;' : '' ?>"><?= date('m/d/Y', strtotime($inv['due_date'])) ?><?= $late ? '<div class="abr-sub" style="color:#dc2626;">' . (int) floor(($today - strtotime($inv['due_date'])) / 86400) . ' days late</div>' : '' ?></td>
            <td><span class="abr-badge" style="background:<?= $sBg ?>;color:<?= $sFg ?>;"><?= $status($inv['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="5">Totals (<?= $n ?> invoice<?= $n === 1 ? '' : 's' ?>)</td><td class="num"><?= $usd($billed) ?></td><td class="num paid"><?= $usd($paid) ?></td><td class="num"><?= $usd($outstanding) ?></td><td colspan="2"></td></tr></tfoot>
      </table>
    </div>
    <div class="abr-mcards">
      <?php foreach ($invoices as $inv): $bal = max(0.0, round((float) $inv['total_amount'] - (float) $inv['amount_paid'], 2)); [$sBg, $sFg] = $STATUS[$inv['status']] ?? $STATUS['cancelled']; ?>
        <div class="abr-mc">
          <div class="abr-mc-hd"><div><a href="<?= base_url('admin/affiliate-billing/invoice/' . (int) $inv['id']) ?>" class="abr-inv-no"><?= esc($inv['invoice_number']) ?></a><div class="abr-sub"><?= esc($inv['affiliate_name']) ?> · <?= $period($inv) ?><?= !empty($inv['semester_name']) ? ' · ' . esc($inv['semester_name']) : '' ?></div></div><span class="abr-badge" style="background:<?= $sBg ?>;color:<?= $sFg ?>;"><?= $status($inv['status']) ?></span></div>
          <div class="abr-mc-grid"><div><div class="k">Total</div><div class="v"><?= $usd($inv['total_amount']) ?></div></div><div><div class="k">Paid</div><div class="v" style="color:#059669;"><?= $usd($inv['amount_paid']) ?></div></div><div><div class="k">Balance</div><div class="v" style="color:<?= $bal > 0.005 ? '#b45309' : '#059669' ?>;"><?= $inv['status'] === 'cancelled' ? '—' : $usd($bal) ?></div></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
