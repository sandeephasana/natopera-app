<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<style>
.att-wrap { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; padding: 20px 22px 60px; }
.att-hdr  { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:20px; }
.att-hdr-title { font-size:24px; font-weight:900; color:#111111; margin:0 0 2px; }
.att-crumb { font-size:14px; color:#000; }
.att-crumb a { color:#0369a1; font-weight:600; text-decoration:none; }

.att-kpi-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:20px; }
@media(max-width:900px)  { .att-kpi-grid { grid-template-columns:repeat(2,1fr); } }
@media(max-width:500px)  { .att-kpi-grid { grid-template-columns:1fr; } }

.att-kpi {
  background:#fff; border-radius:18px; border:1px solid #e5e7eb;
  box-shadow:0 2px 14px rgba(17, 24, 39,.05); padding:18px 18px 14px;
  position:relative; overflow:hidden;
}
.att-kpi-icon { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:20px; margin-bottom:10px; }
.att-kpi-val  { font-size:28px; font-weight:900; color:#111111; line-height:1; }
.att-kpi-lbl  { font-size:12.5px; font-weight:700; color:#000; text-transform:uppercase; letter-spacing:.8px; margin-top:4px; }

.att-row {
  display:grid; grid-template-columns:110px 1fr 100px 1fr; align-items:center; gap:12px;
  padding:11px 18px; border-bottom:1px solid #f5f6f8;
  transition:background .12s;
}
.att-row:last-child { border-bottom:none; }
.att-row:hover { background:#f6f9fc; }
.att-row-hd { font-size:12.5px; font-weight:800; color:#000; text-transform:uppercase; letter-spacing:.8px; padding:10px 18px 8px; background:#f6f9fc; }

.att-date { font-size:15px; font-weight:700; color:#111111; }
.att-class { font-size:14px; color:#000; }
.att-note  { font-size:13px; color:#000; }


<?php
// MetricRules: late = attended, excused not counted; null ("—") when nothing counts.
$pctR = \App\Services\MetricRules::attendanceRate($summary['present'] ?? 0, $summary['late'] ?? 0, $summary['absent'] ?? 0, $summary['excused'] ?? 0, 0);
$pct  = (int) ($pctR ?? 0);
$pctTxt = $pctR === null ? '—' : $pct . '%';
?>
</style>

<div class="att-wrap">

  <div class="att-hdr">
    <div>
      <h2 class="att-hdr-title">My Attendance</h2>
      <div class="att-crumb"><a href="<?= base_url('student/dashboard') ?>">Dashboard</a> / Attendance</div>
    </div>
    <form method="GET">
      <input type="month" name="month" value="<?= esc($filterMonth) ?>"
             class="form-control" style="border-radius:12px;font-size:15px;font-weight:600;border-color:#e5e7eb;"
             onchange="this.form.submit()">
    </form>
  </div>

  <!-- KPI strip -->
  <div class="att-kpi-grid">
    <div class="att-kpi">
      <div class="att-kpi-icon" style="background:#e0f2fe;color:#0369a1;"><i class="ri-calendar-check-line"></i></div>
      <div class="att-kpi-val"><?= $summary['total'] ?></div>
      <div class="att-kpi-lbl">Total Classes</div>
      <div style="position:absolute;right:-8px;bottom:-8px;width:60px;height:60px;border-radius:50%;background:#0284c7;opacity:.06;"></div>
    </div>
    <div class="att-kpi">
      <div class="att-kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-checkbox-circle-line"></i></div>
      <div class="att-kpi-val" style="color:#059669;"><?= $summary['present'] ?></div>
      <div class="att-kpi-lbl">Present</div>
      <div style="position:absolute;right:-8px;bottom:-8px;width:60px;height:60px;border-radius:50%;background:#059669;opacity:.06;"></div>
    </div>
    <div class="att-kpi">
      <div class="att-kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="ri-close-circle-line"></i></div>
      <div class="att-kpi-val" style="color:#ef4444;"><?= $summary['absent'] ?></div>
      <div class="att-kpi-lbl">Absent</div>
      <div style="position:absolute;right:-8px;bottom:-8px;width:60px;height:60px;border-radius:50%;background:#ef4444;opacity:.06;"></div>
    </div>
    <div class="att-kpi">
      <div class="att-kpi-icon" style="background:#fef3c7;color:#d97706;"><i class="ri-bar-chart-line"></i></div>
      <div class="att-kpi-val" style="color:<?= $pctR === null || $pct >= 75 ? '#059669' : '#ef4444' ?>;"><?= $pctTxt ?></div>
      <div class="att-kpi-lbl">Attendance Rate</div>
      <div style="position:absolute;right:-8px;bottom:-8px;width:60px;height:60px;border-radius:50%;background:#d97706;opacity:.06;"></div>
    </div>
  </div>

  <!-- Progress bar -->
  <div style="background:#fff;border-radius:16px;border:1px solid #e5e7eb;padding:16px 20px;margin-bottom:20px;">
    <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
      <span style="font-size:14px;font-weight:700;color:#374151;">Attendance Rate — <?= date('F Y', strtotime($filterMonth.'-01')) ?></span>
      <span style="font-size:14px;font-weight:800;color:<?= $pctR === null || $pct >= 75 ? '#059669' : '#ef4444' ?>;"><?= $pctTxt ?></span>
    </div>
    <div style="background:#f1f2f4;border-radius:99px;height:8px;overflow:hidden;">
      <div style="width:<?= $pct ?>%;height:100%;border-radius:99px;background:<?= $pct >= 75 ? 'linear-gradient(90deg,#059669,#34d399)' : 'linear-gradient(90deg,#ef4444,#f87171)' ?>;transition:width .4s;"></div>
    </div>
    <?php if ($pctR !== null && $pct < 75): ?>
    <p style="font-size:13px;color:#ef4444;margin:6px 0 0;font-weight:600;">⚠ Attendance below 75% — please consult your teacher.</p>
    <?php endif; ?>
  </div>

  <!-- History table -->
  <div style="background:#fff;border-radius:20px;border:1px solid #e5e7eb;overflow:hidden;">
    <div style="padding:15px 20px 13px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:8px;">
      <h6 style="font-size:15px;font-weight:800;color:#111111;margin:0;display:flex;align-items:center;gap:8px;">
        <i class="ri-list-check" style="color:#0369a1;"></i> Attendance History
      </h6>
    </div>
    <?php if (empty($history)): ?>
      <p style="padding:30px;text-align:center;color:#000;font-size:15px;">
        <i class="ri-inbox-line" style="font-size:30px;display:block;margin-bottom:8px;"></i>
        No records found for <?= date('F Y', strtotime($filterMonth.'-01')) ?>
      </p>
    <?php else: ?>
      <div class="att-row att-row-hd">
        <div>Date</div><div>Class</div><div>Status</div><div>Note</div>
      </div>
      <?php foreach ($history as $row): ?>
      <div class="att-row">
        <div class="att-date"><?= date('d M Y', strtotime($row['attended_date'])) ?></div>
        <div class="att-class"><?= esc($row['class_name'] ?? '—') ?></div>
        <div><span class="ds-badge-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></div>
        <div class="att-note"><?= esc($row['note'] ?? '—') ?></div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

</div>

<?= $this->endSection() ?>
