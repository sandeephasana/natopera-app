<?php
$attTotal = $attendanceSummary['present'] + $attendanceSummary['absent']
          + $attendanceSummary['late'] + $attendanceSummary['excused'];
$cells = [
    ['n' => $attendanceSummary['present'], 'l' => 'Present', 'tone' => 'green'],
    ['n' => $attendanceSummary['absent'],  'l' => 'Absent',  'tone' => 'red'],
    ['n' => $attendanceSummary['late'],    'l' => 'Late',    'tone' => 'amber'],
    ['n' => $attendanceSummary['excused'], 'l' => 'Excused', 'tone' => 'blue'],
];
?>
<?php
// V5.8.400 — sessions held so far vs sessions that have attendance. Shown first,
// because the cells below only describe the sessions that were marked.
$am = $attendanceMarking ?? null;
if ($am && (int) $am['due'] > 0):
    $amPct  = (float) $am['pct'];
    $amTone = $amPct >= 90 ? '#16a34a' : ($amPct >= 50 ? '#d97706' : '#dc2626'); ?>
  <a class="sd-att-mk" href="<?= base_url('admin/school-attendance/summary') ?>" style="display:block;text-decoration:none;color:inherit;margin-bottom:12px;">
    <span style="display:flex;align-items:baseline;justify-content:space-between;gap:8px;flex-wrap:wrap;">
      <span style="font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);">Sessions marked</span>
      <span style="font-size:15px;font-weight:800;color:var(--text-primary);"><b style="color:<?= $amTone ?>;"><?= rtrim(rtrim(number_format($amPct, 1), '0'), '.') ?>%</b> · <?= number_format((int) $am['marked']) ?> of <?= number_format((int) $am['due']) ?></span>
    </span>
    <span style="display:block;height:7px;border-radius:99px;background:var(--border-subtle);overflow:hidden;margin:6px 0 4px;"><span style="display:block;height:100%;width:<?= $amPct ?>%;background:<?= $amTone ?>;border-radius:99px;"></span></span>
    <?php if ((int) $am['missing'] > 0): ?>
      <span style="font-size:13.5px;font-weight:700;color:<?= $amTone ?>;"><?= number_format((int) $am['missing']) ?> session<?= (int) $am['missing'] === 1 ? '' : 's' ?> not marked yet · see by class &amp; teacher <i class="ri-arrow-right-s-line"></i></span>
    <?php else: ?>
      <span style="font-size:13.5px;font-weight:700;color:#16a34a;">Every session so far is marked</span>
    <?php endif; ?>
  </a>
<?php endif; ?>
<?php if ($attTotal === 0): ?>
  <div class="sd-empty-state">
    <div class="sd-empty-icon t-blue"><i class="ri-calendar-check-line"></i></div>
    <div class="sd-empty-title">No Attendance Recorded</div>
  </div>
<?php else: ?>
  <div class="sd-att-grid">
    <?php foreach ($cells as $c): $pct = $attTotal > 0 ? round($c['n'] / $attTotal * 100) : 0; ?>
      <div class="sd-att-cell">
        <div class="sd-att-top">
          <div class="sd-att-n t-<?= $c['tone'] ?>"><?= (int) $c['n'] ?></div>
          <div class="sd-att-l"><?= $c['l'] ?></div>
        </div>
        <div class="sd-att-bar"><span class="t-<?= $c['tone'] ?>" style="width:<?= max(3, $pct) ?>%"></span></div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php // V5.7.018 — phone-only view: attendance rate, one segmented bar, legend (hidden on desktop by CSS).
    // V5.9.000 — MetricRules rate (late = attended, excused not counted), the Summary page's figure.
    $attSeg = ['green' => '#22c55e', 'red' => '#ef4444', 'amber' => '#f59e0b', 'blue' => '#38bdf8'];
    $attRate = $attendanceSummary['attendance_rate'] ?? \App\Services\MetricRules::attendanceRate($attendanceSummary['present'], $attendanceSummary['late'], $attendanceSummary['absent'], $attendanceSummary['excused']); ?>
  <div class="sd-att-m">
    <div class="sd-att-m-top">
      <span class="sd-att-m-v"><?= $attRate === null ? '—' : $attRate . '%' ?></span>
      <span class="sd-att-m-l">attendance · <?= number_format($attTotal) ?> records</span>
    </div>
    <div class="sd-att-m-bar">
      <?php foreach ($cells as $c): if ((int) $c['n'] <= 0) continue; ?>
        <span style="flex:<?= (int) $c['n'] ?> 1 0;background:<?= $attSeg[$c['tone']] ?>" title="<?= $c['l'] ?>: <?= (int) $c['n'] ?>"></span>
      <?php endforeach; ?>
    </div>
    <div class="sd-att-m-legend">
      <?php foreach ($cells as $c): ?>
        <span><i style="background:<?= $attSeg[$c['tone']] ?>"></i><?= $c['l'] ?> <b><?= number_format((int) $c['n']) ?></b></span>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
