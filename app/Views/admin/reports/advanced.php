<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  $base = base_url('admin/reports-advanced');
  $qs   = http_build_query(array_filter($filters));               // current filters
  $tabQs = fn($k) => $base . '?tab=' . $k . ($qs ? '&' . $qs : '');
  $expQs = fn($fmt) => base_url('admin/reports-advanced/export/' . $fmt) . '?tab=' . $tab . ($qs ? '&' . $qs : '');
  $sel = fn($k, $v) => ((string)($filters[$k] ?? '') === (string)$v) ? ' selected' : '';
?>
<style>
.rp{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:20px 24px 55px;color:var(--text-primary);}
.rp h2{font-size:24px;font-weight:900;margin:0 0 2px;}.rp .sub{font-size:14.5px;color:var(--text-secondary);margin-bottom:16px;}
.tabs{display:flex;gap:7px;flex-wrap:wrap;margin-bottom:14px;}
.tab{border:1px solid var(--border-3);background:var(--bg-card);color:var(--text-secondary);border-radius:10px;padding:8px 14px;font-size:14.5px;font-weight:800;text-decoration:none;}
.tab.on{background:var(--accent);color:#fff;border-color:var(--accent);}
.bar{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;box-shadow:var(--shadow-card);padding:14px 16px;margin-bottom:16px;color:var(--text-primary);}
.bar .grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;}
@media(max-width:900px){.bar .grid{grid-template-columns:repeat(2,1fr);}}
.bar label{display:block;font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px;}
.bar select,.bar input{width:100%;border:1.5px solid var(--border-field);border-radius:9px;padding:8px 10px;font-size:14.5px;font-family:inherit;box-sizing:border-box;background:var(--bg-field);color:var(--text-primary);}
.bar-actions{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;}
.btn{display:inline-flex;align-items:center;gap:6px;border:none;border-radius:9px;padding:9px 15px;font-size:14.5px;font-weight:800;cursor:pointer;text-decoration:none;font-family:inherit;}
.btn-go{background:var(--accent-grad);color:#fff;}
.btn-clear{background:var(--border-subtle);color:var(--text-body);}
.btn-x{background:var(--bg-card);border:1px solid var(--border-3);color:var(--text-body);}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px;}
@media(max-width:760px){.kpis{grid-template-columns:repeat(2,1fr);}}
.kpi{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:14px 16px;box-shadow:var(--shadow-card);}
.kpi .v{font-size:22px;font-weight:900;color:var(--accent);line-height:1.1;}.kpi .l{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;margin-top:5px;}
.card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;box-shadow:var(--shadow-card);overflow:hidden;}
.card-hd{padding:13px 18px;border-bottom:1px solid var(--border-2);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
.card-hd h3{font-size:15.5px;font-weight:800;margin:0;}
.exp{display:flex;gap:6px;}
.wrap{overflow-x:auto;}
table.rt{width:100%;border-collapse:collapse;min-width:640px;}
table.rt th{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;padding:10px 14px;text-align:left;background:var(--bg-card-2);border-bottom:1px solid var(--border-2);white-space:nowrap;}
table.rt td{padding:9px 14px;border-bottom:1px solid var(--border-2);font-size:14.5px;}
table.rt tr:hover td{background:var(--bg-hover);}
.empty{padding:30px;text-align:center;color:var(--text-faint);font-size:15px;}
</style>

<div class="rp">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;">
    <div>
      <h2>Advanced Reports</h2>
      <div class="sub">Filter across academic year, location, semester, class, teacher, student &amp; events — then export.</div>
    </div>
    <?php // E013.5 §3 — generating for MANY students (report cards, or this
          // same data pre-filtered) lives in Bulk Reports; linked rather than
          // rebuilt here. ?>
    <a href="<?= base_url('admin/bulk-reports') ?>" class="ds-btn ds-btn-ghost ds-btn-sm">
      <i class="ri-file-copy-2-line"></i> Bulk Reports
    </a>
  </div>

  <!-- tabs -->
  <div class="tabs">
    <?php foreach($tabs as $k=>$label): ?><a class="tab <?= $tab===$k?'on':'' ?>" href="<?= $tabQs($k) ?>"><?= esc($label) ?></a><?php endforeach; ?>
  </div>

  <!-- filter bar -->
  <form class="bar" method="get" action="<?= $base ?>">
    <input type="hidden" name="tab" value="<?= esc($tab) ?>">
    <div class="grid">
      <div><label>Academic Year</label><select name="year"><option value="">All</option><?php foreach($options['years'] as $y): ?><option value="<?= $y ?>"<?= $sel('year',$y) ?>><?= $y ?></option><?php endforeach; ?></select></div>
      <div><label>Location</label><select name="location_id"><option value="">All</option><?php foreach($options['locations'] as $o): ?><option value="<?= $o['id'] ?>"<?= $sel('location_id',$o['id']) ?>><?= esc($o['name']) ?></option><?php endforeach; ?></select></div>
      <div><label>Semester</label><select name="semester_id"><option value="">All</option><?php foreach($options['semesters'] as $o): ?><option value="<?= $o['id'] ?>"<?= $sel('semester_id',$o['id']) ?>><?= esc($o['name']) ?></option><?php endforeach; ?></select></div>
      <div><label>Class</label><select name="class_id"><option value="">All</option><?php foreach($options['classes'] as $o): ?><option value="<?= $o['id'] ?>"<?= $sel('class_id',$o['id']) ?>><?= esc($o['name']) ?></option><?php endforeach; ?></select></div>
      <div><label>Teacher</label><select name="teacher_id"><option value="">All</option><?php foreach($options['teachers'] as $o): ?><option value="<?= $o['id'] ?>"<?= $sel('teacher_id',$o['id']) ?>><?= esc($o['name']) ?></option><?php endforeach; ?></select></div>
      <div><label>Student</label><select name="student_id"><option value="">All</option><?php foreach($options['students'] as $o): ?><option value="<?= $o['id'] ?>"<?= $sel('student_id',$o['id']) ?>><?= esc($o['name']) ?></option><?php endforeach; ?></select></div>
      <?php if($tab==='events'||$tab==='rangapravesham'): ?>
      <div><label>Event</label><select name="event_id"><option value="">All</option><?php foreach($options['events'] as $o): ?><option value="<?= $o['id'] ?>"<?= $sel('event_id',$o['id']) ?>><?= esc($o['name']) ?></option><?php endforeach; ?></select></div>
      <?php endif; ?>
      <?php if($tab==='attendance'): ?>
      <div><label>Group By</label><select name="group"><?php foreach(['class'=>'Class','student'=>'Student','semester'=>'Semester','teacher'=>'Teacher','location'=>'Location'] as $k=>$v): ?><option value="<?= $k ?>"<?= $sel('group',$k) ?>><?= $v ?></option><?php endforeach; ?></select></div>
      <?php endif; ?>
      <div><label>From</label><input type="date" name="from" value="<?= esc($filters['from']) ?>"></div>
      <div><label>To</label><input type="date" name="to" value="<?= esc($filters['to']) ?>"></div>
    </div>
    <div class="bar-actions">
      <button class="btn btn-go" type="submit"><i class="ri-filter-3-line"></i> Apply Filters</button>
      <a class="btn btn-clear" href="<?= $base ?>?tab=<?= $tab ?>"><i class="ri-refresh-line"></i> Clear</a>
    </div>
  </form>

  <!-- summary cards -->
  <div class="kpis">
    <?php foreach($report['summary'] as $label=>$val): ?>
      <div class="ds-kpi"><div class="v"><?= esc($val) ?></div><div class="l"><?= esc($label) ?></div></div>
    <?php endforeach; ?>
  </div>

  <!-- table + export -->
  <div class="ds-card">
    <div class="ds-card-hd">
      <h3><?= esc($tabs[$tab]) ?> <span style="color:var(--text-secondary);font-weight:700;font-size:14px;">(<?= count($report['rows']) ?> rows)</span></h3>
      <div class="exp">
        <a class="btn btn-x" href="<?= $expQs('excel') ?>"><i class="ri-file-excel-2-line" style="color:var(--text-success);"></i> Excel</a>
        <a class="btn btn-x" href="<?= $expQs('csv') ?>"><i class="ri-file-list-2-line" style="color:var(--text-info);"></i> CSV</a>
        <a class="btn btn-x" href="<?= $expQs('pdf') ?>" target="_blank"><i class="ri-file-pdf-2-line" style="color:var(--text-danger);"></i> PDF</a>
      </div>
    </div>
    <div class="wrap">
      <?php if(empty($report['rows'])): ?>
        <div class="ds-empty"><i class="ri-inbox-line" style="font-size:30px;display:block;margin-bottom:8px;opacity:.5;"></i>No data for the selected filters.</div>
      <?php else: ?>
      <table class="rt">
        <thead><tr><?php foreach($report['columns'] as $c): ?><th><?= esc($c) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach($report['rows'] as $row): ?>
            <tr><?php foreach($row as $cell): ?><td><?= esc($cell) ?></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
