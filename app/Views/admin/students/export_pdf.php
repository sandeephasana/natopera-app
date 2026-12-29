<?php
/**
 * Student 360° — print-optimized profile (browser → Save as PDF).
 * Standalone document; auto-opens the print dialog on load.
 */
$money = fn($v) => '$' . number_format((float) $v, 2);
$dt    = fn($v) => $v ? date('d M Y', strtotime($v)) : '—';
$name  = trim($student['first_name'] . ' ' . $student['last_name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Student 360 — <?= esc($name) ?></title>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; }
  body { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; color: #111111; margin: 0; background: #f3f4f6; }
  .toolbar { background: #0c4a6e; color: #fff; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }
  .toolbar button, .toolbar a { font: inherit; font-weight: 700; font-size: 15px; border: none; border-radius: 9px; padding: 9px 16px; cursor: pointer; text-decoration: none; }
  .btn-print { background: #fff; color: #0c4a6e; }
  .btn-close { background: rgba(255,255,255,.2); color: #fff; }
  .sheet { max-width: 820px; margin: 18px auto; background: #fff; padding: 36px 40px; box-shadow: 0 2px 16px rgba(0,0,0,.08); }
  .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #0ea5e9; padding-bottom: 16px; margin-bottom: 22px; }
  .brand { font-size: 14px; font-weight: 800; color:#0369a1; letter-spacing: 1px; text-transform: uppercase; }
  .sname { font-size: 26px; font-weight: 900; margin: 4px 0 2px; }
  .sid { font-size: 14px; color: #000; }
  .gen { font-size: 12.5px; color: #000; text-align: right; }
  h2 { font-size: 15px; font-weight: 800; color: #0c4a6e; text-transform: uppercase; letter-spacing: .5px; border-bottom: 1px solid #e0f2fe; padding-bottom: 5px; margin: 24px 0 10px; }
  .kv { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 24px; }
  .kv .row { display: flex; font-size: 14.5px; padding: 3px 0; }
  .kv .k { width: 130px; color: #000; font-weight: 700; flex-shrink: 0; }
  .kv .v { color: #111111; font-weight: 600; }
  table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
  th { text-align: left; background: #f5f6f8; color: #000; font-weight: 800; text-transform: uppercase; font-size: 11.5px; letter-spacing: .4px; padding: 7px 9px; border-bottom: 1px solid #e5e7eb; }
  td { padding: 7px 9px; border-bottom: 1px solid #f3f3f4; }
  .stat-row { display: flex; gap: 10px; margin: 8px 0; }
  .stat { flex: 1; background: #f5f6f8; border-radius: 10px; padding: 10px 12px; text-align: center; }
  .stat .n { font-size: 20px; font-weight: 900; }
  .stat .l { font-size: 11px; font-weight: 700; color: #000; text-transform: uppercase; }
  .pill { display: inline-block; border-radius: 6px; padding: 1px 8px; font-size: 12px; font-weight: 700; }
  .timeline .ti { font-size: 14px; padding: 5px 0; border-bottom: 1px dashed #eee; }
  .timeline .ti b { color: #111111; } .timeline .ti span { color: #000; }
  @media print {
    .toolbar { display: none; }
    body { background: #fff; }
    .sheet { box-shadow: none; margin: 0; max-width: none; padding: 0; }
    h2 { break-after: avoid; } tr, .stat { break-inside: avoid; }
  }
</style>
</head>
<body>
<div class="ds-toolbar">
  <span style="font-weight:800;font-size:15px;"><i></i>Student 360° — ready to print or save as PDF</span>
  <span>
    <button class="btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
    <a class="btn-close" href="<?= base_url('admin/students/view/' . $student['id']) ?>">Back</a>
  </span>
</div>

<div class="sheet">
  <div class="head">
    <div>
      <div class="brand">NATOPERA · Student 360° Profile</div>
      <div class="sname"><?= esc($name) ?></div>
      <div class="sid"><?= esc($student['uid'] ?? '') ?> · <?= esc(ucfirst($student['status'])) ?></div>
    </div>
    <div class="gen">Generated<br><?= date('d M Y, g:i A') ?></div>
  </div>

  <h2>Student Information</h2>
  <div class="kv">
    <div class="row"><span class="k">Login ID</span><span class="v"><?= esc($student['student_login_id'] ?? '') ?></span></div>
    <div class="row"><span class="k">Phone</span><span class="v"><?= !empty($student['phone']) ? esc(format_phone($student['phone'], $student['phone_country_code'] ?? null, false)) : '—' ?></span></div>
    <div class="row"><span class="k">Date of Birth</span><span class="v"><?= $dt($student['dob'] ?? null) ?></span></div>
    <div class="row"><span class="k">Gender</span><span class="v"><?= esc($student['gender'] ?? '—') ?></span></div>
    <div class="row"><span class="k">Blood Group</span><span class="v"><?= esc($student['blood_group'] ?? '—') ?></span></div>
    <div class="row"><span class="k">Enrolled On</span><span class="v"><?= $dt($student['created_at'] ?? null) ?></span></div>
    <div class="row"><span class="k">Address</span><span class="v"><?= esc(trim(($student['address'] ?? '') . ' ' . ($student['city'] ?? ''))) ?: '—' ?></span></div>
  </div>

  <h2>Parent / Guardian</h2>
  <div class="kv">
    <div class="row"><span class="k">Name</span><span class="v"><?= esc($student['parent_name'] ?? '—') ?></span></div>
    <div class="row"><span class="k">Email</span><span class="v"><?= esc($student['parent_email'] ?? '—') ?></span></div>
    <div class="row"><span class="k">Phone</span><span class="v"><?= !empty($student['parent_phone']) ? esc(format_phone($student['parent_phone'], $student['parent_phone_country_code'] ?? null, false)) : '—' ?></span></div>
    <div class="row"><span class="k">Emergency</span><span class="v"><?= esc($student['emergency_contact'] ?? '—') ?></span></div>
  </div>

  <h2>Enrollment</h2>
  <table>
    <thead><tr><th>Class</th><th>Semester</th><th>Teacher</th><th>Fee</th><th>Status</th></tr></thead>
    <tbody>
      <?php if (empty($enrollments)): ?><tr><td colspan="5" style="color:#000;">No enrollments.</td></tr>
      <?php else: foreach ($enrollments as $e): ?>
        <tr><td><?= esc($e['class_name'] ?? '—') ?></td><td><?= esc($e['semester_name'] ?? '—') ?></td><td><?= esc($e['teacher_name'] ?? '—') ?></td><td><?= $money($e['class_fee'] ?? 0) ?></td><td><?= esc(ucfirst($e['status'])) ?></td></tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>

  <h2>Attendance</h2>
  <div class="stat-row">
    <div class="stat"><div class="n" style="color:#0369a1;"><?= $attendance['rate'] === null ? '—' : (int) $attendance['rate'] . '%' ?></div><div class="l">Rate</div></div>
    <div class="stat"><div class="n" style="color:#10b981;"><?= (int) $attendance['present'] ?></div><div class="l">Present</div></div>
    <div class="stat"><div class="n" style="color:#ef4444;"><?= (int) $attendance['absent'] ?></div><div class="l">Absent</div></div>
    <div class="stat"><div class="n" style="color:#d97706;"><?= (int) $attendance['late'] ?></div><div class="l">Late</div></div>
    <div class="stat"><div class="n" style="color:#1d4ed8;"><?= (int) $attendance['excused'] ?></div><div class="l">Excused</div></div>
  </div>

  <h2>Financial Summary</h2>
  <div class="stat-row">
    <div class="stat"><div class="n">$<?= number_format($financials['billed'], 0) ?></div><div class="l">Billed</div></div>
    <div class="stat"><div class="n" style="color:#10b981;">$<?= number_format($financials['paid'], 0) ?></div><div class="l">Paid</div></div>
    <div class="stat"><div class="n" style="color:<?= $financials['due'] > 0 ? '#ef4444' : '#10b981' ?>;">$<?= number_format($financials['due'], 0) ?></div><div class="l">Outstanding</div></div>
  </div>
  <table style="margin-top:8px;">
    <thead><tr><th>Date</th><th>Invoice</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead>
    <tbody>
      <?php if (empty($payments)): ?><tr><td colspan="5" style="color:#000;">No payments.</td></tr>
      <?php else: foreach ($payments as $p): ?>
        <tr><td><?= $dt($p['paid_at']) ?></td><td><?= esc($p['bill_id'] ?? $p['invoice_type'] ?? '—') ?></td><td><?= $money($p['amount']) ?></td><td><?= esc(str_replace('_', ' ', $p['method'])) ?></td><td><?= esc(ucfirst(str_replace('_', ' ', $p['status']))) ?></td></tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>

  <h2>Invoices</h2>
  <table>
    <thead><tr><th>Invoice #</th><th>Type</th><th>Payable</th><th>Paid</th><th>Due</th><th>Status</th></tr></thead>
    <tbody>
      <?php if (empty($invoices)): ?><tr><td colspan="6" style="color:#000;">No invoices.</td></tr>
      <?php else: foreach ($invoices as $o): ?>
        <tr><td><?= esc($o['bill_id'] ?? ('#' . $o['id'])) ?></td><td><?= esc(str_replace('_', ' ', $o['invoice_type'])) ?></td><td><?= $money($o['payable_amount']) ?></td><td><?= $money($o['paid_amount']) ?></td><td><?= $money($o['due_amount']) ?></td><td><?= esc(ucfirst($o['status'])) ?></td></tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>

  <?php if (!empty($events)): ?>
  <h2>Events</h2>
  <table>
    <thead><tr><th>Event</th><th>Type</th><th>Performance</th><th>Date</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($events as $ev): ?>
        <tr><td><?= esc($ev['name']) ?></td><td><?= esc(ucfirst($ev['type'])) ?></td><td><?= esc($ev['performance'] ?? '—') ?></td><td><?= $dt($ev['event_date']) ?></td><td><?= esc(ucfirst($ev['status'])) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <?php if (!empty($rangas)): ?>
  <h2>Rangapravesham</h2>
  <table>
    <thead><tr><th>Event</th><th>Date</th><th>Venue</th><th>Progress</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($rangas as $r): ?>
        <tr><td><?= esc($r['name']) ?></td><td><?= $dt($r['event_date']) ?></td><td><?= esc($r['venue'] ?? '—') ?></td><td><?= (int) $r['progress'] ?>%</td><td><?= esc(ucfirst($r['status'])) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <?php if (!empty($documents)): ?>
  <h2>Documents</h2>
  <table>
    <thead><tr><th>Document</th><th>Type</th><th>Uploaded</th></tr></thead>
    <tbody>
      <?php foreach ($documents as $d): ?>
        <tr><td><?= esc($d['file_name']) ?></td><td><?= esc($d['doc_type']) ?></td><td><?= $dt($d['uploaded_at']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h2>Performance</h2>
  <?php $pf = $performance ?? null; $lat = $pf['latest'] ?? null; $scale = $lat['scale'] ?? 5; ?>
  <table>
    <tr><th>Attendance</th><td><?= $pf['attendance_pct']===null?'—':$pf['attendance_pct'].'%' ?></td>
        <th>On-Time Payments</th><td><?= $pf['payment_score']===null?'—':$pf['payment_score'].'%' ?></td>
        <th>Overall</th><td><?= $lat?(int)round($lat['overall_pct']).'%':'—' ?></td></tr>
  </table>
  <?php if ($lat && !empty($lat['scores'])): ?>
  <table style="margin-top:8px;">
    <tr><th>Criterion</th><th>Score (1–<?= (int)$scale ?>)</th></tr>
    <?php foreach ($pf['criteria'] as $k=>$label): if(!isset($lat['scores'][$k])) continue; ?>
      <tr><td><?= esc($label) ?></td><td><?= rtrim(rtrim(number_format($lat['scores'][$k],1),'0'),'.') ?>/<?= (int)$scale ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php if(!empty($lat['strengths'])): ?><p style="font-size:14px;"><b>Strengths:</b> <?= esc($lat['strengths']) ?></p><?php endif; ?>
  <?php if(!empty($lat['improvements'])): ?><p style="font-size:14px;"><b>Areas to improve:</b> <?= esc($lat['improvements']) ?></p><?php endif; ?>
  <?php if(!empty($lat['comments'])): ?><p style="font-size:14px;"><b>Teacher comments:</b> <?= esc($lat['comments']) ?></p><?php endif; ?>
  <?php else: ?><p style="color:#000;font-size:14px;">No performance review recorded.</p><?php endif; ?>

  <h2>Activity Timeline</h2>
  <div class="timeline">
    <?php if (empty($timeline)): ?><div style="color:#000;font-size:14px;">No activity.</div>
    <?php else: foreach ($timeline as $it): ?>
      <div class="ti"><b><?= esc($it['title']) ?></b> <span>— <?= $it['ts'] ? date('d M Y', strtotime($it['ts'])) : '' ?><?= $it['detail'] ? ' · ' . esc($it['detail']) : '' ?></span></div>
    <?php endforeach; endif; ?>
  </div>
</div>

<script>window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 400); });</script>
</body>
</html>
