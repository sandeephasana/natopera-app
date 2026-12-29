<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * V5.9.503 — Smart Insight logic page: collection rate (read-only).
 * Headline numbers = InvoiceModel::getStats (the insight's own call); the status
 * table = getStatusBreakdown (same SELECT) and must reconcile to it.
 */
$money  = static fn ($n) => '$' . number_format((float) $n, (abs((float) $n) >= 1000 || floor((float) $n) == (float) $n) ? 0 : 2);
$billed = (float) $stats['total_billed'];
$recv   = (float) $stats['payments_received'];
$owed   = 0.0; $sumB = 0.0; $sumR = 0.0; $sumN = 0;
foreach ($rows as $r) {
    if (!$r['billed_flag']) { continue; }
    $sumB += (float) $r['billed']; $sumR += (float) $r['received']; $sumN += (int) $r['cnt'];
    if (in_array($r['status'], \App\Models\InvoiceModel::OUTSTANDING_STATUSES, true)) { $owed += (float) $r['open_due']; }
}
$ok    = abs($sumB - $billed) < 0.01 && abs($sumR - $recv) < 0.01;
$per100 = $billed > 0 ? $recv / $billed * 100 : 0;
[$bandKey, $bandLabel, $bandTone] = $band;
$statusTone = ['paid' => 'success', 'partial' => 'info', 'pending' => 'warning', 'overdue' => 'danger'];
?>
<?= view('admin/insights/_style') ?>
<style>
.ix-meter { position:relative; height:16px; border-radius:99px; overflow:hidden; display:flex; margin:0 0 8px; }
.ix-meter span { height:100%; }
.ix-meter-mark { position:absolute; top:-26px; transform:translateX(-50%); font-size:13px; font-weight:800; white-space:nowrap; }
.ix-meter-wrap { position:relative; padding-top:30px; margin-top:8px; }
.ix-meter-pin { position:absolute; top:24px; width:4px; height:24px; border-radius:4px; background:var(--text-primary); transform:translateX(-50%); }
.ix-meter-legend { display:flex; justify-content:space-between; font-size:12.5px; color:var(--text-secondary); font-weight:700; }
</style>

<div class="ix">
  <a class="ix-back" data-back href="<?= base_url('school/dashboard') ?>"><i class="ri-arrow-left-line"></i> Back to dashboard</a>

  <div class="ix-hero">
    <div>
      <div class="ix-eyebrow"><i class="ri-lightbulb-flash-line"></i> Smart Insight · Collection rate</div>
      <h1 class="ix-h1">Collection rate is <?= rtrim(rtrim(number_format($rate, 1), '0'), '.') ?>% <span class="ix-chip <?= $bandTone ?>" style="font-size:16px;vertical-align:middle"><?= esc($bandLabel) ?></span></h1>
      <p class="ix-lead">Of every <b>$100</b> billed for <b><?= esc($semLabel) ?></b>, <b><?= $money(round($per100, 2)) ?></b> has been received as completed payments.
        <?= $money($billed) ?> billed on <?= number_format((int) $stats['total_invoices']) ?> invoices · <?= $money($recv) ?> received.</p>
    </div>
    <span class="ix-pill"><i class="ri-calendar-event-line"></i> <?= esc($semLabel) ?></span>
  </div>

  <div class="ix-actions" style="margin-bottom:18px">
    <a class="ix-btn primary" href="<?= esc($invUrl, 'attr') ?>"><i class="ri-bill-line"></i> All invoices</a>
    <a class="ix-btn" href="<?= esc($outUrl, 'attr') ?>"><i class="ri-alarm-warning-line"></i> Outstanding invoices</a>
    <a class="ix-btn" href="<?= base_url('admin/reminders') ?>"><i class="ri-mail-send-line"></i> Send reminders</a>
  </div>

  <div class="ix-grid ix-g4">
    <div class="ix-card ix-stat feature"><div class="l">Collection rate</div><div class="v"><?= rtrim(rtrim(number_format($rate, 1), '0'), '.') ?>%</div><div class="s">received ÷ billed</div></div>
    <div class="ix-card ix-stat"><div class="l">Total billed</div><div class="v"><?= $money($billed) ?></div><div class="s"><?= number_format((int) $stats['total_invoices']) ?> invoices (cancelled &amp; refunded excluded)</div></div>
    <div class="ix-card ix-stat"><div class="l">Payments received</div><div class="v"><?= $money($recv) ?></div><div class="s">completed payment transactions</div></div>
    <div class="ix-card ix-stat"><div class="l">Still owed</div><div class="v"><?= $money($owed) ?></div><div class="s">open balances on pending, partial &amp; overdue</div></div>
  </div>

  <div class="ix-grid ix-g32">
    <div class="ix-card">
      <h2 class="ix-h2"><i class="ri-functions"></i> How it is calculated</h2>
      <div class="ix-formula">
        <div class="f1">Collection rate = Payments received ÷ Total billed × 100</div>
        <div class="f2"><?php if ($billed > 0): ?><?= $money($recv) ?> <span class="op">÷</span> <?= $money($billed) ?> <span class="op">× 100 =</span>
          <span class="res"><?= rtrim(rtrim(number_format($rate, 1), '0'), '.') ?>%</span><?php else: ?>Nothing billed yet — no rate to calculate.<?php endif; ?></div>
      </div>
      <ul class="ix-rules">
        <li><i class="ri-check-line"></i><span><b>Total billed</b> = the payable amount of every invoice in scope, after discounts. <b>Cancelled and refunded</b> invoices are not billed and are left out.</span></li>
        <li><i class="ri-check-line"></i><span><b>Payments received</b> = completed payment transactions on those invoices — money actually in. Payments awaiting approval do not count yet.</span></li>
        <li><i class="ri-check-line"></i><span><b>Scope: <?= esc($semLabel) ?>.</b> <?= $semParam === 'semester_id=all'
          ? 'Every invoice of the school, in any semester or none.'
          : 'Invoices whose enrollment belongs to this semester.' ?></span></li>
        <li><i class="ri-check-line"></i><span><b>Same figure everywhere:</b> the Invoices page tile, Finance and the dashboard ring use this exact calculation.</span></li>
      </ul>
    </div>
    <div class="ix-card">
      <h2 class="ix-h2"><i class="ri-speed-up-line"></i> Where <?= rtrim(rtrim(number_format($rate, 1), '0'), '.') ?>% sits</h2>
      <div class="ix-meter-wrap">
        <div class="ix-meter">
          <span style="width:60%;background:linear-gradient(90deg,#fb7185,#f43f5e)"></span>
          <span style="width:30%;background:linear-gradient(90deg,#fbbf24,#f59e0b)"></span>
          <span style="width:10%;background:linear-gradient(90deg,#34d399,#10b981)"></span>
        </div>
        <div class="ix-meter-mark" style="left:<?= max(4, min(96, $rate)) ?>%;top:0"><?= rtrim(rtrim(number_format($rate, 1), '0'), '.') ?>%</div>
        <div class="ix-meter-pin" style="left:<?= max(0.5, min(99.5, $rate)) ?>%"></div>
      </div>
      <div class="ix-meter-legend"><span>0%</span><span>60%</span><span>90%</span><span>100%</span></div>
      <ul class="ix-rules">
        <li><i class="ri-checkbox-blank-circle-fill" style="color:#10b981;background:rgba(16,185,129,.12)"></i><span><b>90% or more — Healthy.</b> The dashboard says “healthy”.</span></li>
        <li><i class="ri-checkbox-blank-circle-fill" style="color:#f59e0b;background:rgba(245,158,11,.14)"></i><span><b>60% – 89.9% — Watch.</b> Shown as information.</span></li>
        <li><i class="ri-checkbox-blank-circle-fill" style="color:#f43f5e;background:rgba(244,63,94,.12)"></i><span><b>Below 60% — Needs attention.</b> The dashboard flags it and suggests reminders.</span></li>
      </ul>
    </div>
  </div>

  <div class="ix-card" style="margin-bottom:16px">
    <h2 class="ix-h2"><i class="ri-stack-line"></i> Invoices by status — the numbers behind the formula</h2>
    <div style="overflow-x:auto">
    <table class="ix-table">
      <thead><tr><th>Status</th><th class="r">Invoices</th><th class="r">Billed</th><th class="r">Received</th><th class="r hide-sm">Still owed</th><th>Counted?</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr style="<?= $r['billed_flag'] ? '' : 'opacity:.55' ?>">
          <td><span class="ix-chip <?= $statusTone[$r['status']] ?? 'flat' ?>"><?= esc(ucfirst($r['status'])) ?></span></td>
          <td class="r"><a href="<?= esc($r['url'], 'attr') ?>"><?= number_format((int) $r['cnt']) ?></a></td>
          <td class="r"><?= $money($r['billed']) ?></td>
          <td class="r"><?= $money($r['received']) ?></td>
          <td class="r hide-sm"><?= in_array($r['status'], \App\Models\InvoiceModel::OUTSTANDING_STATUSES, true) ? $money($r['open_due']) : '—' ?></td>
          <td><?= $r['billed_flag'] ? '<span class="ix-chip success"><i class="ri-check-line"></i>Yes</span>' : '<span class="ix-muted">No — not billed</span>' ?></td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="ix-empty">No invoices in this scope.</td></tr><?php endif; ?>
      </tbody>
      <tfoot><tr><td>Counted total</td><td class="r"><?= number_format($sumN) ?></td><td class="r"><?= $money($sumB) ?></td><td class="r"><?= $money($sumR) ?></td><td class="r hide-sm"><?= $money($owed) ?></td><td></td></tr></tfoot>
    </table>
    </div>
    <div class="ix-check"><?php if ($ok): ?><i class="ri-checkbox-circle-fill"></i> The counted rows add up exactly to the billed and received figures in the formula.
      <?php else: ?><i class="ri-error-warning-fill" style="color:#e11d48"></i> The rows do not reconcile with the headline figures — please report this.<?php endif; ?></div>
  </div>

  <div class="ix-grid ix-g32">
    <div class="ix-card">
      <h2 class="ix-h2"><i class="ri-price-tag-3-line"></i> By invoice type</h2>
      <div style="overflow-x:auto">
      <table class="ix-table">
        <thead><tr><th>Type</th><th class="r">Billed</th><th class="r">Received</th><th style="width:28%">Rate</th><th class="r hide-sm">Still owed</th></tr></thead>
        <tbody>
        <?php foreach ($byType as $t): $b = (float) $t['billed']; $c = (float) $t['collected']; $p = $b > 0 ? round($c / $b * 100, 1) : 0; ?>
          <tr><td><?= esc(ucwords(str_replace('_', ' ', $t['invoice_type']))) ?> <span class="ix-muted">(<?= (int) $t['cnt'] ?>)</span></td>
            <td class="r"><?= $money($b) ?></td><td class="r"><?= $money($c) ?></td>
            <td><div style="display:flex;align-items:center;gap:8px"><div class="ix-bar" style="flex:1"><i style="width:<?= max(2, min(100, $p)) ?>%"></i></div><b style="min-width:48px;text-align:right"><?= $p ?>%</b></div></td>
            <td class="r hide-sm"><?= $money($t['due']) ?></td></tr>
        <?php endforeach; if (!$byType): ?><tr><td colspan="5" class="ix-empty">Nothing billed in this scope.</td></tr><?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>
    <div class="ix-card">
      <h2 class="ix-h2"><i class="ri-user-follow-line"></i> Largest balances
        <a class="ix-btn" style="margin-left:auto;height:32px;font-size:13px" href="<?= esc($outUrl, 'attr') ?>">All <i class="ri-arrow-right-line"></i></a></h2>
      <table class="ix-table">
        <thead><tr><th>Student</th><th class="r">Invoices</th><th class="r">Owed</th></tr></thead>
        <tbody>
        <?php foreach ($topOwed as $s): ?>
          <tr><td><?= esc($s['student_name'] ?: '—') ?></td><td class="r"><?= (int) $s['invoices'] ?></td><td class="r"><b style="color:#e11d48"><?= $money($s['due']) ?></b></td></tr>
        <?php endforeach; if (!$topOwed): ?><tr><td colspan="3" class="ix-empty">No one owes anything — every invoice is paid.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
