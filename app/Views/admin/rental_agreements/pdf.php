<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Rental Agreement <?= esc($ag['id']) ?></title>
<?php
  $money = fn($v) => $v !== null && $v !== '' ? '$' . number_format((float)$v, 2) : '—';
  $date  = fn($d) => $d ? date('M j, Y', strtotime($d)) : '—';
  $stMeta = [
    'active' => ['Active','#059669'], 'suspended' => ['Suspended','#b45309'],
    'terminated' => ['Terminated','#dc2626'], 'expired' => ['Expired','#dc2626'],
  ];
  $st = $stMeta[$ag['status']] ?? [$ag['status'], '#000'];
?>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',Arial,sans-serif;font-size:14px;color:#111111;background:#fff;padding:26px;line-height:1.5;}
.hd{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:20px;padding-bottom:16px;border-bottom:2px solid #0ea5e9;}
.brand{font-size:22px;font-weight:900;color:#0369a1;letter-spacing:-0.5px;}
.brand small{display:block;font-size:13px;font-weight:600;color:#000;margin-top:3px;letter-spacing:0;}
.meta{text-align:right;font-size:12.5px;color:#000;}
.badge{display:inline-block;border-radius:5px;padding:3px 10px;font-size:13px;font-weight:800;color:#fff;}
.parties{display:flex;gap:16px;margin-bottom:20px;}
.party{flex:1;border:1px solid #e4ebf0;border-radius:8px;padding:12px 14px;}
.party .lbl{font-size:11.5px;font-weight:800;color:#0369a1;text-transform:uppercase;letter-spacing:.5px;margin-bottom:5px;}
.party .nm{font-size:16px;font-weight:800;}
.party .dt{font-size:12.5px;color:#000;margin-top:3px;}
h2{font-size:15px;font-weight:800;color:#111111;margin:18px 0 10px;padding-bottom:5px;border-bottom:1px solid #e9f1f6;}
table{width:100%;border-collapse:collapse;font-size:13.5px;margin-bottom:8px;}
td{padding:7px 10px;border-bottom:1px solid #f0f1f3;}
td.k{color:#000;font-weight:700;width:38%;}
td.v{font-weight:700;color:#111111;}
.terms{font-size:13px;color:#374151;white-space:pre-wrap;background:#f9fafb;border-radius:8px;padding:12px 14px;border:1px solid #eff1f3;}
.sign{display:flex;gap:40px;margin-top:40px;}
.sign .box{flex:1;border-top:1.5px solid #111111;padding-top:6px;font-size:12.5px;color:#000;}
.sign img{max-height:44px;margin-bottom:4px;display:block;}
.print-bar{position:fixed;top:0;left:0;right:0;background:#111111;color:#fff;padding:9px;text-align:center;font-size:14px;font-weight:700;}
.print-bar button{background:#fff;color:#0369a1;border:none;border-radius:6px;padding:5px 14px;font-weight:800;cursor:pointer;margin-left:8px;}
@media print{.print-bar{display:none;}body{padding:8px;}@page{margin:14mm;}}
</style>
</head>
<body>
<div class="print-bar">Rental Agreement — use your browser's print dialog to save as PDF.
  <button onclick="window.print()">Print / Save PDF</button></div>
<div style="height:34px;"></div>

<div class="hd">
  <div><div class="brand">NATOPERA <small>Studio Rental Agreement</small></div></div>
  <div class="meta">
    Agreement #<?= esc($ag['id']) ?><br>
    Status: <span class="badge" style="background:<?= $st[1] ?>;"><?= esc($st[0]) ?></span><br>
    Generated: <?= date('M j, Y') ?>
  </div>
</div>

<div class="parties">
  <div class="party">
    <div class="lbl">Studio Owner (School)</div>
    <div class="nm"><?= esc($school['name'] ?? '—') ?></div>
    <?php if (!empty($school['address'])): ?><div class="dt"><?= esc(trim(($school['address'] ?? '') . ' ' . ($school['city'] ?? ''))) ?></div><?php endif; ?>
    <?php if (!empty($school['phone'])): ?><div class="dt"><?= esc(trim(($school['phone_country_code'] ?? '') . ' ' . $school['phone'])) ?></div><?php endif; ?>
    <?php if (!empty($school['email'])): ?><div class="dt"><?= esc($school['email']) ?></div><?php endif; ?>
  </div>
  <div class="party">
    <div class="lbl">Rental Affiliate</div>
    <div class="nm"><?= esc($affiliate['name'] ?? '—') ?></div>
    <?php if (!empty($affiliate['address'])): ?><div class="dt"><?= esc(trim(($affiliate['address'] ?? '') . ' ' . ($affiliate['city'] ?? ''))) ?></div><?php endif; ?>
    <?php if (!empty($affiliate['phone'])): ?><div class="dt"><?= esc(trim(($affiliate['phone_country_code'] ?? '') . ' ' . $affiliate['phone'])) ?></div><?php endif; ?>
    <?php if (!empty($affiliate['email'])): ?><div class="dt"><?= esc($affiliate['email']) ?></div><?php endif; ?>
  </div>
</div>

<h2>Term &amp; Billing</h2>
<table>
  <tr><td class="k">Agreement Period</td><td class="v"><?= $date($ag['agreement_start_date']) ?> &nbsp;→&nbsp; <?= $ag['agreement_end_date'] ? $date($ag['agreement_end_date']) : 'Ongoing' ?></td></tr>
  <tr><td class="k">Billing Frequency</td><td class="v" style="text-transform:capitalize;"><?= esc($ag['billing_frequency'] ?? '—') ?></td></tr>
  <tr><td class="k">Billing Type</td><td class="v" style="text-transform:capitalize;"><?= esc($ag['billing_type'] ?? '—') ?></td></tr>
  <?php if (!empty($ag['hourly_rate']) && (float)$ag['hourly_rate'] > 0): ?><tr><td class="k">Hourly Rate</td><td class="v"><?= $money($ag['hourly_rate']) ?></td></tr><?php endif; ?>
  <?php if (!empty($ag['daily_rate']) && (float)$ag['daily_rate'] > 0): ?><tr><td class="k">Daily Rate</td><td class="v"><?= $money($ag['daily_rate']) ?></td></tr><?php endif; ?>
  <?php if (!empty($ag['weekly_rate']) && (float)$ag['weekly_rate'] > 0): ?><tr><td class="k">Weekly Rate</td><td class="v"><?= $money($ag['weekly_rate']) ?></td></tr><?php endif; ?>
  <?php if (!empty($ag['monthly_rate']) && (float)$ag['monthly_rate'] > 0): ?><tr><td class="k">Monthly Rate</td><td class="v"><?= $money($ag['monthly_rate']) ?></td></tr><?php endif; ?>
  <?php if (!empty($ag['fixed_amount']) && (float)$ag['fixed_amount'] > 0): ?><tr><td class="k">Fixed Amount</td><td class="v"><?= $money($ag['fixed_amount']) ?></td></tr><?php endif; ?>
  <?php if (!empty($slots)): ?><tr><td class="k">Scheduled Hours</td><td class="v"><?= rtrim(rtrim(number_format((float) $weekly, 2), '0'), '.') ?> hrs per week (<?= count($slots) ?> slot<?= count($slots) === 1 ? '' : 's' ?>)</td></tr>
  <?php elseif (!empty($ag['weekly_hours'])): ?><tr><td class="k">Weekly Hours</td><td class="v"><?= esc($ag['weekly_hours']) ?></td></tr><?php endif; ?>
  <?php if (!empty($ag['billing_start_date'])): ?><tr><td class="k">Billing Starts</td><td class="v"><?= $date($ag['billing_start_date']) ?></td></tr><?php endif; ?>
  <?php if (!empty($ag['due_day'])): ?><tr><td class="k">Payment Due Day</td><td class="v">Day <?= (int)$ag['due_day'] ?> of the period</td></tr><?php endif; ?>
</table>

<?php if (!empty($slots)): ?>
  <!-- V7.1.000 — recurring weekly schedule (the basis of every hourly invoice) -->
  <h2>Weekly Schedule</h2>
  <table>
    <tr><td class="k" style="font-weight:700;">Day</td><td class="v" style="font-weight:700;">Time Slots</td></tr>
    <?php foreach (\App\Services\RentalAgreementBillingService::DAYS as $d => $name): $ds = array_values(array_filter($slots, fn($x) => $x['day'] === $d)); if (!$ds) continue; ?>
    <tr><td class="k"><?= $name ?></td><td class="v"><?= implode(' &nbsp;·&nbsp; ', array_map(fn($x) => \App\Services\RentalAgreementBillingService::fmt($x['start']) . ' – ' . \App\Services\RentalAgreementBillingService::fmt($x['end']) . ' (' . rtrim(rtrim(number_format($x['hours'], 2), '0'), '.') . ' h)', $ds)) ?></td></tr>
    <?php endforeach; ?>
    <tr><td class="k">Total per week</td><td class="v"><strong><?= rtrim(rtrim(number_format((float) $weekly, 2), '0'), '.') ?> hours</strong><?php if (!empty($ag['hourly_rate']) && (float) $ag['hourly_rate'] > 0): ?> &nbsp;≈&nbsp; <?= $money($weekly * (float) $ag['hourly_rate']) ?> / week at <?= $money($ag['hourly_rate']) ?>/hr<?php endif; ?></td></tr>
  </table>
  <p style="font-size:12px;color:#555;margin-top:4px;">Invoices are calculated from the actual scheduled days that fall inside each <?= esc($ag['billing_frequency'] ?? 'monthly') ?> billing period; the weekly figure above is the schedule, not a flat charge.</p>
<?php endif; ?>

<?php if (!empty($ag['notes'])): ?>
  <h2>Notes</h2>
  <div class="terms"><?= esc($ag['notes']) ?></div>
<?php endif; ?>

<?php if (!empty($school['rental_agreement_template'])): ?>
  <h2>Terms &amp; Conditions</h2>
  <div class="terms"><?= esc($school['rental_agreement_template']) ?></div>
<?php endif; ?>

<div class="sign">
  <div class="box">
    <?php if (!empty($school['signature_image'])): ?><img src="<?= base_url($school['signature_image']) ?>" alt="signature"><?php endif; ?>
    Studio Owner — <?= esc($school['name'] ?? '') ?>
  </div>
  <div class="box">Rental Affiliate — <?= esc($affiliate['name'] ?? '') ?></div>
</div>
</body>
</html>
