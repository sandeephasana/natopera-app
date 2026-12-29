<?php
/**
 * Student 360° — Excel export (HTML rendered as .xls; opens in Excel/Sheets).
 * Standalone document (no layout). One sheet, sections stacked vertically.
 */
$money = fn($v) => '$' . number_format((float) $v, 2);
$dt    = fn($v) => $v ? date('d M Y', strtotime($v)) : '';
$name  = trim($student['first_name'] . ' ' . $student['last_name']);
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<style>
  table { border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
  td, th { border: 0.5pt solid #c0c0c0; padding: 4px 8px; vertical-align: top; }
  .title { font-size: 16pt; font-weight: bold; background: #0c4a6e; color: #ffffff; }
  .sub   { font-size: 9pt; color: #000; border: none; }
  .sec   { font-size: 12pt; font-weight: bold; background: #e0f2fe; color: #0c4a6e; }
  .lbl   { font-weight: bold; background: #f5f6f8; width: 200px; }
  th     { background: #f3f4f6; font-weight: bold; text-align: left; }
  .num   { mso-number-format: "\#\,\#\#0\.00"; }
</style>
</head>
<body>

<table>
  <tr><td class="title" colspan="6">NATOPERA — Student 360° Profile</td></tr>
  <tr><td class="sub" colspan="6">Generated <?= date('d M Y, g:i A') ?></td></tr>
</table>
<br>

<!-- 1. Student Information -->
<table>
  <tr><td class="sec" colspan="4">Student Information</td></tr>
  <tr><td class="lbl">Student ID</td><td><?= esc($student['uid'] ?? '') ?></td><td class="lbl">Status</td><td><?= esc(ucfirst($student['status'])) ?></td></tr>
  <tr><td class="lbl">Full Name</td><td><?= esc($name) ?></td><td class="lbl">Date of Birth</td><td><?= $dt($student['dob'] ?? null) ?></td></tr>
  <tr><td class="lbl">Login ID</td><td><?= esc($student['student_login_id'] ?? '') ?></td><td class="lbl">Phone</td><td><?= esc(format_phone($student['phone'] ?? '', $student['phone_country_code'] ?? null, false)) ?></td></tr>
  <tr><td class="lbl">Gender</td><td><?= esc($student['gender'] ?? '') ?></td><td class="lbl">Blood Group</td><td><?= esc($student['blood_group'] ?? '') ?></td></tr>
  <tr><td class="lbl">Address</td><td colspan="3"><?= esc(trim(($student['address'] ?? '') . ' ' . ($student['city'] ?? ''))) ?></td></tr>
  <tr><td class="lbl">Enrolled On</td><td><?= $dt($student['created_at'] ?? null) ?></td><td class="lbl">Current Classes</td><td><?= (int) ($student['enrolled_classes'] ?? 0) ?></td></tr>
</table>
<br>

<!-- Parent / Guardian -->
<table>
  <tr><td class="sec" colspan="4">Parent / Guardian</td></tr>
  <tr><td class="lbl">Parent Name</td><td><?= esc($student['parent_name'] ?? '') ?></td><td class="lbl">Parent Email</td><td><?= esc($student['parent_email'] ?? '') ?></td></tr>
  <tr><td class="lbl">Parent Phone</td><td><?= esc(format_phone($student['parent_phone'] ?? '', $student['parent_phone_country_code'] ?? null, false)) ?></td><td class="lbl">Emergency Contact</td><td><?= esc(format_phone($student['emergency_contact'] ?? '', $student['emergency_contact_country_code'] ?? null, false)) ?></td></tr>
</table>
<br>

<!-- 2. Enrollment -->
<table>
  <tr><td class="sec" colspan="6">Enrollment — Classes &amp; Semesters</td></tr>
  <tr><th>Class</th><th>Semester</th><th>Teacher</th><th>Schedule</th><th>Fee</th><th>Status</th></tr>
  <?php if (empty($enrollments)): ?>
    <tr><td colspan="6">No enrollments.</td></tr>
  <?php else: foreach ($enrollments as $e): ?>
    <tr>
      <td><?= esc($e['class_name'] ?? '') ?></td>
      <td><?= esc($e['semester_name'] ?? '') ?></td>
      <td><?= esc($e['teacher_name'] ?? '') ?></td>
      <td><?= esc(($e['schedule_day'] ?? '') . ' ' . ($e['start_time'] ?? '')) ?></td>
      <td class="num"><?= $money($e['class_fee'] ?? 0) ?></td>
      <td><?= esc(ucfirst($e['status'])) ?></td>
    </tr>
  <?php endforeach; endif; ?>
</table>
<br>

<!-- 3. Attendance -->
<table>
  <tr><td class="sec" colspan="5">Attendance</td></tr>
  <tr><th>Attendance %</th><th>Present</th><th>Absent</th><th>Late</th><th>Excused</th></tr>
  <tr>
    <td><?= $attendance['rate'] === null ? '—' : (int) $attendance['rate'] . '%' ?></td>
    <td><?= (int) $attendance['present'] ?></td>
    <td><?= (int) $attendance['absent'] ?></td>
    <td><?= (int) $attendance['late'] ?></td>
    <td><?= (int) $attendance['excused'] ?></td>
  </tr>
</table>
<br>
<table>
  <tr><td class="sec" colspan="3">Attendance History</td></tr>
  <tr><th>Date</th><th>Class</th><th>Status</th></tr>
  <?php if (empty($attendance['history'])): ?>
    <tr><td colspan="3">No attendance records.</td></tr>
  <?php else: foreach ($attendance['history'] as $h): ?>
    <tr><td><?= $dt($h['attended_date']) ?></td><td><?= esc($h['class_name'] ?? '') ?></td><td><?= esc(ucfirst($h['status'])) ?></td></tr>
  <?php endforeach; endif; ?>
</table>
<br>

<!-- 4. Financial summary + Payments -->
<table>
  <tr><td class="sec" colspan="3">Financial Summary</td></tr>
  <tr><th>Total Billed</th><th>Total Paid</th><th>Outstanding Balance</th></tr>
  <tr><td class="num"><?= $money($financials['billed']) ?></td><td class="num"><?= $money($financials['paid']) ?></td><td class="num"><?= $money($financials['due']) ?></td></tr>
</table>
<br>
<table>
  <tr><td class="sec" colspan="6">Payments</td></tr>
  <tr><th>Date</th><th>Invoice</th><th>Amount</th><th>Type</th><th>Method</th><th>Status</th></tr>
  <?php if (empty($payments)): ?>
    <tr><td colspan="6">No payments.</td></tr>
  <?php else: foreach ($payments as $p): ?>
    <tr>
      <td><?= $dt($p['paid_at']) ?></td>
      <td><?= esc($p['bill_id'] ?? $p['invoice_type'] ?? '') ?></td>
      <td class="num"><?= $money($p['amount']) ?></td>
      <td><?= esc(ucfirst($p['payment_type'])) ?></td>
      <td><?= esc(str_replace('_', ' ', $p['method'])) ?></td>
      <td><?= esc(ucfirst(str_replace('_', ' ', $p['status']))) ?></td>
    </tr>
  <?php endforeach; endif; ?>
</table>
<br>

<!-- 5. Invoices -->
<table>
  <tr><td class="sec" colspan="6">Invoices</td></tr>
  <tr><th>Invoice #</th><th>Type</th><th>Payable</th><th>Paid</th><th>Due</th><th>Status</th></tr>
  <?php if (empty($invoices)): ?>
    <tr><td colspan="6">No invoices.</td></tr>
  <?php else: foreach ($invoices as $o): ?>
    <tr>
      <td><?= esc($o['bill_id'] ?? ('#' . $o['id'])) ?></td>
      <td><?= esc(str_replace('_', ' ', $o['invoice_type'])) ?></td>
      <td class="num"><?= $money($o['payable_amount']) ?></td>
      <td class="num"><?= $money($o['paid_amount']) ?></td>
      <td class="num"><?= $money($o['due_amount']) ?></td>
      <td><?= esc(ucfirst($o['status'])) ?></td>
    </tr>
  <?php endforeach; endif; ?>
</table>
<br>

<!-- 6. Events -->
<table>
  <tr><td class="sec" colspan="5">Events</td></tr>
  <tr><th>Event</th><th>Type</th><th>Performance</th><th>Date</th><th>Status</th></tr>
  <?php if (empty($events)): ?>
    <tr><td colspan="5">No event participation.</td></tr>
  <?php else: foreach ($events as $ev): ?>
    <tr><td><?= esc($ev['name']) ?></td><td><?= esc($ev['type']) ?></td><td><?= esc($ev['performance'] ?? '') ?></td><td><?= $dt($ev['event_date']) ?></td><td><?= esc(ucfirst($ev['status'])) ?></td></tr>
  <?php endforeach; endif; ?>
</table>
<br>

<!-- 7. Rangapravesham -->
<table>
  <tr><td class="sec" colspan="5">Rangapravesham</td></tr>
  <?php if (empty($rangas)): ?>
    <tr><td colspan="5">No Rangapravesham activity.</td></tr>
  <?php else: ?>
    <tr><th>Event</th><th>Date</th><th>Venue</th><th>Progress</th><th>Status</th></tr>
    <?php foreach ($rangas as $r): ?>
      <tr><td><?= esc($r['name']) ?></td><td><?= $dt($r['event_date']) ?></td><td><?= esc($r['venue'] ?? '') ?></td><td><?= (int) $r['progress'] ?>%</td><td><?= esc(ucfirst($r['status'])) ?></td></tr>
    <?php endforeach; ?>
  <?php endif; ?>
</table>
<br>

<!-- 8. Documents -->
<table>
  <tr><td class="sec" colspan="3">Documents</td></tr>
  <tr><th>Document</th><th>Type</th><th>Uploaded</th></tr>
  <?php if (empty($documents)): ?>
    <tr><td colspan="3">No documents.</td></tr>
  <?php else: foreach ($documents as $d): ?>
    <tr><td><?= esc($d['file_name']) ?></td><td><?= esc($d['doc_type']) ?></td><td><?= $dt($d['uploaded_at']) ?></td></tr>
  <?php endforeach; endif; ?>
</table>
<br>

<!-- 8b. Performance -->
<?php $pf = $performance ?? null; $lat = $pf['latest'] ?? null; $scale = $lat['scale'] ?? 5; ?>
<table>
  <tr><td class="sec" colspan="2">Performance</td></tr>
  <tr><th>Attendance</th><td><?= $pf['attendance_pct']===null?'—':$pf['attendance_pct'].'%' ?></td></tr>
  <tr><th>On-Time Payments</th><td><?= $pf['payment_score']===null?'—':$pf['payment_score'].'%' ?></td></tr>
  <tr><th>Overall Performance</th><td><?= $lat?(int)round($lat['overall_pct']).'%':'—' ?></td></tr>
  <?php if($lat && !empty($lat['scores'])): foreach($pf['criteria'] as $k=>$label): if(!isset($lat['scores'][$k])) continue; ?>
    <tr><td><?= esc($label) ?></td><td><?= rtrim(rtrim(number_format($lat['scores'][$k],1),'0'),'.') ?>/<?= (int)$scale ?></td></tr>
  <?php endforeach; endif; ?>
  <?php if($lat && !empty($lat['strengths'])): ?><tr><th>Strengths</th><td><?= esc($lat['strengths']) ?></td></tr><?php endif; ?>
  <?php if($lat && !empty($lat['improvements'])): ?><tr><th>Areas to Improve</th><td><?= esc($lat['improvements']) ?></td></tr><?php endif; ?>
</table>

<!-- 9. Timeline -->
<table>
  <tr><td class="sec" colspan="2">Activity Timeline</td></tr>
  <tr><th>When</th><th>Activity</th></tr>
  <?php if (empty($timeline)): ?>
    <tr><td colspan="2">No activity.</td></tr>
  <?php else: foreach ($timeline as $it): ?>
    <tr><td><?= $it['ts'] ? date('d M Y, g:i A', strtotime($it['ts'])) : '' ?></td><td><?= esc($it['title'] . ($it['detail'] ? ' — ' . $it['detail'] : '')) ?></td></tr>
  <?php endforeach; endif; ?>
</table>

</body>
</html>
