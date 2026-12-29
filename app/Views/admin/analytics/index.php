<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:4px 0 0;}

.tabs{display:flex;gap:4px;margin-bottom:18px;border-bottom:2px solid #e5e7eb;flex-wrap:wrap;}
.tab{padding:11px 20px;font-size:15px;font-weight:800;color:#000;text-decoration:none;border-bottom:3px solid transparent;margin-bottom:-2px;display:inline-flex;align-items:center;gap:6px;}
.tab.active{color:#0284c7;border-bottom-color:#0284c7;}

.kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px;}
@media(max-width:900px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border-radius:16px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);padding:14px 18px;}
.kpi-val{font-size:23px;font-weight:900;color:#111111;}
.kpi-lbl{font-size:12px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.7px;margin-top:3px;}
.kpi-sub{font-size:13px;color:#000;margin-top:2px;}
.kpi.k-green .kpi-val{color:#059669;}
.kpi.k-amber .kpi-val{color:#d97706;}
.kpi.k-red .kpi-val{color:#dc2626;}

.grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;}
@media(max-width:900px){.grid2{grid-template-columns:1fr;}}
.card{background:#fff;border-radius:18px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);overflow:hidden;}
.card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:18px 20px;}
.chart-box{position:relative;height:260px;}

table{width:100%;border-collapse:collapse;}
th{font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;padding:10px 16px;border-bottom:1px solid #f1f2f4;text-align:left;background:#f9fafb;white-space:nowrap;}
td{padding:10px 16px;border-bottom:1px solid #f5f6f8;font-size:15px;color:#374151;vertical-align:middle;}
tr:last-child td{border-bottom:none;}
.bar{height:7px;border-radius:4px;background:#eff6ff;overflow:hidden;min-width:60px;}
.bar>span{display:block;height:100%;}
.pill{border-radius:6px;padding:2px 9px;font-size:12px;font-weight:800;}
.p-green{background:#d1fae5;color:#065f46;}.p-amber{background:#fef3c7;color:#92400e;}.p-red{background:#fee2e2;color:#991b1b;}.p-gray{background:#f3f4f6;color:#4b5563;}
.empty-row{text-align:center;color:#000;font-size:15px;padding:24px;}
.daterange{display:flex;gap:8px;align-items:center;}
.daterange input{padding:6px 10px;border:1.5px solid #e5e7eb;border-radius:8px;font-size:14px;font-family:inherit;outline:none;}
.daterange button{padding:6px 14px;border:none;border-radius:8px;background:#111111;color:#fff;font-size:14px;font-weight:700;cursor:pointer;}
</style>

<?php
$rate_pill = fn($r) => $r >= 85 ? 'p-green' : ($r >= 70 ? 'p-amber' : 'p-red');
?>

<div class="pg">
    <div class="pg-hd">
        <div>
            <h1 class="pg-title">Reports &amp; Analytics<?= help_button('admin.analytics') ?></h1>
            <p class="pg-sub">Phase 10 — Student, financial &amp; affiliate insights</p>
        </div>
    </div>

    <!-- Tabs -->
    <div id="fcKpis" style="display:contents"></div>
    <div class="tabs">
        <a href="<?= base_url('admin/analytics?tab=students') ?>"   class="tab <?= $tab==='students' ? 'active':'' ?>"><i class="ri-user-heart-line"></i> Student Reports</a>
        <a href="<?= base_url('admin/analytics?tab=academic') ?>"   class="tab <?= $tab==='academic' ? 'active':'' ?>"><i class="ri-graduation-cap-line"></i> Academic Reports</a>
        <a href="<?= base_url('admin/analytics?tab=financial') ?>"  class="tab <?= $tab==='financial' ? 'active':'' ?>"><i class="ri-money-dollar-circle-line"></i> Financial Reports</a>
        <a href="<?= base_url('admin/analytics?tab=affiliates') ?>" class="tab <?= $tab==='affiliates' ? 'active':'' ?>"><i class="ri-community-line"></i> Affiliate Reports</a>
        <a href="<?= base_url('admin/analytics?tab=comparison') ?>" class="tab <?= $tab==='comparison' ? 'active':'' ?>"><i class="ri-line-chart-line"></i> Comparison</a>
    </div>

    <?php /* V3.2.001 — shared selector. The Affiliate tab has no academic-term
             dimension and Comparison spans terms by design, so both render it
             disabled with an explanation rather than faking a filter. */ ?>
    <?= view('partials/semester_selector', [
          'semesters'          => $semesters,
          'selectedSemesterId' => $selectedSemesterId,
          'disabled'           => ($semDisabled ?? false),
          'note'               => $tab === 'affiliates'
              ? 'Students, classes and student revenue are semester-based. Rental and affiliate billing are partnership-level.'
              : ($semNote ?? ''),
        ]) ?>

    <?php if ($tab === 'comparison'): ?>
      <div class="fc-bar">
        <form method="get" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <input type="hidden" name="tab" value="comparison">
          <span class="fc-note"><i class="ri-git-compare-line"></i> Comparing</span>
          <select name="semester_id" class="fc-cmp" onchange="this.form.submit()" aria-label="Primary semester">
            <?php foreach ($semesters as $s): ?>
              <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) ($primarySemesterId ?? 0) ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <span class="fc-note">against</span>
          <select name="compare_to" class="fc-cmp" onchange="this.form.submit()" aria-label="Comparison semester">
            <?php foreach ($semesters as $s): ?>
              <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) ($compareToId ?? 0) ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
      <?php if (!empty($primaryStats) && !empty($compareStats)):
        $delta = static function ($a, $b) {
            if ($b <= 0) { return null; }
            return round(($a - $b) / $b * 100, 1);
        };
        $rows = [
          ['Billed',      $primaryStats['billed'],      $compareStats['billed'],      true],
          ['Collected',   $primaryStats['collected'],   $compareStats['collected'],   true],
          ['Outstanding', $primaryStats['outstanding'], $compareStats['outstanding'], true],
          ['Collection %',$primaryStats['rate'],        $compareStats['rate'],        false],
        ];
      ?>
      <div class="fc-kpis" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:18px;">
        <?php foreach ($rows as [$lbl, $p, $c, $isMoney]):
          $d = $delta((float) $p, (float) $c);
          $up = $d !== null && $d >= 0;
          $fmt = static fn ($v) => $isMoney ? '$' . number_format((float) $v, 0) : $v . '%';
        ?>
          <div style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:15px 16px;box-shadow:var(--shadow-card);">
            <div style="font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;"><?= esc($lbl) ?></div>
            <div style="font-size:23px;font-weight:900;color:var(--text-primary);margin-top:4px;"><?= $fmt($p) ?></div>
            <div style="font-size:13.5px;font-weight:700;margin-top:3px;color:<?= $d === null ? 'var(--text-secondary)' : ($up ? 'var(--color-success)' : 'var(--color-danger)') ?>;">
              <?php if ($d === null): ?>—<?php else: ?>
                <i class="ri-arrow-<?= $up ? 'up' : 'down' ?>-line"></i> <?= abs($d) ?>% vs <?= $fmt($c) ?>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    <?php endif; ?>

    <div id="fcTable">
    <!-- ════════════ STEP 33 — STUDENT REPORTS ════════════ -->
    <?php if ($tab === 'students'): ?>
    <div class="kpi-row">
        <div class="ds-kpi"><div class="kpi-val"><?= $enrollTotals['active'] ?></div><div class="kpi-lbl">Active Enrollments</div></div>
        <div class="ds-kpi"><div class="kpi-val"><?= array_sum($genderDist) ?></div><div class="kpi-lbl">Active Students</div></div>
        <div class="ds-kpi k-green"><div class="kpi-val"><?= $attSummary['rate'] === null ? '—' : $attSummary['rate'] . '%' ?></div><div class="kpi-lbl">Attendance Rate</div><div class="kpi-sub"><?= number_format($attSummary['total']) ?> records</div></div>
        <div class="ds-kpi"><div class="kpi-val"><?= $enrollTotals['completed'] ?></div><div class="kpi-lbl">Completed</div></div>
    </div>

    <div class="grid2">
        <div class="ds-card">
            <div class="ds-card-hd"><h3 class="card-hd-title">Age Distribution</h3></div>
            <div class="card-body"><div class="chart-box"><canvas id="ageChart"></canvas></div></div>
        </div>
        <div class="ds-card">
            <div class="ds-card-hd"><h3 class="card-hd-title">Gender Split</h3></div>
            <div class="card-body"><div class="chart-box"><canvas id="genderChart"></canvas></div></div>
        </div>
    </div>

    <div class="ds-card">
        <div class="ds-card-hd"><h3 class="card-hd-title">Enrollment by Class</h3></div>
        <table>
            <thead><tr><th>Class</th><th>Semester</th><th>Enrolled</th><th>Capacity</th><th style="width:160px;">Fill</th></tr></thead>
            <tbody>
            <?php if (empty($enrollByClass)): ?>
                <tr><td colspan="5" class="empty-row">No classes found.</td></tr>
            <?php else: foreach ($enrollByClass as $c):
                $cap = (int)($c['capacity'] ?? 0); $en = (int)$c['active_enrollments'];
                $pct = $cap > 0 ? min(100, round($en/$cap*100)) : 0;
            ?>
                <tr>
                    <td style="font-weight:700;"><?= esc($c['class_name']) ?></td>
                    <td style="font-size:14px;color:#000;"><?= esc($c['semester_name'] ?? '—') ?></td>
                    <td style="font-weight:800;"><?= $en ?></td>
                    <td style="color:#000;"><?= $cap ?: '—' ?></td>
                    <td>
                        <?php if ($cap > 0): ?>
                        <div class="bar"><span style="width:<?= $pct ?>%;background:<?= $pct>=90?'#dc2626':($pct>=70?'#d97706':'#0284c7') ?>;"></span></div>
                        <span style="font-size:13px;color:#000;"><?= $pct ?>%</span>
                        <?php else: ?><span style="font-size:13px;color:#d1d5db;">no cap</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="ds-card">
        <div class="ds-card-hd">
            <h3 class="card-hd-title">Attendance by Class</h3>
            <form method="get" class="daterange">
                <input type="hidden" name="tab" value="students">
                <input type="date" name="from" value="<?= esc($from) ?>">
                <input type="date" name="to" value="<?= esc($to) ?>">
                <button type="submit">Apply</button>
            </form>
        </div>
        <table>
            <thead><tr><th>Class</th><th>Present</th><th>Late</th><th>Absent</th><th>Excused</th><th>Records</th><th>Rate</th></tr></thead>
            <tbody>
            <?php if (empty($attByClass)): ?>
                <tr><td colspan="7" class="empty-row">No attendance recorded in this range.</td></tr>
            <?php else: foreach ($attByClass as $a): ?>
                <tr>
                    <td style="font-weight:700;"><?= esc($a['class_name'] ?? '—') ?></td>
                    <td style="color:#059669;font-weight:700;"><?= (int)$a['present'] ?></td>
                    <td style="color:#d97706;"><?= (int)$a['late'] ?></td>
                    <td style="color:#dc2626;"><?= (int)$a['absent'] ?></td>
                    <td style="color:#000;"><?= (int)$a['excused'] ?></td>
                    <td><?= (int)$a['total'] ?></td>
                    <td><span class="pill <?= $rate_pill((float)$a['rate']) ?>"><?= $a['rate'] === null ? '—' : (float)$a['rate'] . '%' ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    new Chart(document.getElementById('ageChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_keys($ageDist)) ?>,
            datasets: [{ label: 'Students', data: <?= json_encode(array_values($ageDist)) ?>,
                backgroundColor: '#0284c7', borderRadius: 6 }]
        },
        options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true,ticks:{precision:0}}} }
    });
    new Chart(document.getElementById('genderChart'), {
        type: 'doughnut',
        data: {
            labels: ['Male','Female','Other','Unknown'],
            datasets: [{ data: [<?= $genderDist['male'] ?>,<?= $genderDist['female'] ?>,<?= $genderDist['other'] ?>,<?= $genderDist['unknown'] ?>],
                backgroundColor: ['#0284c7','#64748b','#38bdf8','#cbd5e1'] }]
        },
        options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'bottom'}} }
    });
    </script>
    <?php endif; ?>

    <!-- ════════════ STEP 33b — ACADEMIC REPORTS ════════════ -->
    <?php if ($tab === 'academic'):
        $rate = fn($v) => $v === null ? '<span style="color:#000;">—</span>'
            : '<span style="font-weight:700;color:' . ($v >= 75 ? '#059669' : ($v >= 50 ? '#d97706' : '#dc2626')) . ';">' . $v . '%</span>';
    ?>
    <!-- Semester Reports -->
    <div class="ds-card">
        <div class="ds-card-hd"><h3 class="card-hd-title"><i class="ri-calendar-2-line" style="color:#0369a1;"></i> Semester Reports</h3><span style="font-size:14px;color:#000;"><?= count($semReports) ?> semester<?= count($semReports)!=1?'s':'' ?></span></div>
        <table>
            <thead><tr><th>Semester</th><th>Status</th><th>Classes</th><th>Students</th><th>Active</th><th>Attendance</th><th>Collected</th><th>Outstanding</th></tr></thead>
            <tbody>
            <?php if (empty($semReports)): ?>
                <tr><td colspan="8" class="empty-row">No semesters yet.</td></tr>
            <?php else: foreach ($semReports as $s): ?>
                <tr>
                    <td style="font-weight:700;"><?= esc($s['name']) ?><?php if($s['start_date']): ?><div style="font-size:13px;color:#000;"><?= date('M Y', strtotime($s['start_date'])) ?> → <?= $s['end_date'] ? date('M Y', strtotime($s['end_date'])) : 'ongoing' ?></div><?php endif; ?></td>
                    <td><span class="pill <?= $s['status']==='active'?'p-green':($s['status']==='archived'?'p-red':'p-gray') ?>"><?= ucfirst($s['status']) ?></span></td>
                    <td><?= (int)$s['class_count'] ?></td>
                    <td style="font-weight:700;"><?= (int)$s['total_students'] ?></td>
                    <td style="color:#059669;font-weight:700;"><?= (int)$s['active_students'] ?></td>
                    <td><?= $rate($s['att_rate'] === null ? null : (float)$s['att_rate']) ?></td>
                    <td style="color:#059669;font-weight:700;">$<?= number_format($s['collected'],2) ?></td>
                    <td style="color:#d97706;">$<?= number_format($s['outstanding'],2) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Class Reports -->
    <div class="ds-card">
        <div class="ds-card-hd"><h3 class="card-hd-title"><i class="ri-book-open-line" style="color:#0284c7;"></i> Class Reports</h3><span style="font-size:14px;color:#000;"><?= count($classReports) ?> class<?= count($classReports)!=1?'es':'' ?></span></div>
        <table>
            <thead><tr><th>Class</th><th>Semester</th><th>Teacher</th><th>Enrolled</th><th>Capacity</th><th>Attendance</th><th>Collected</th><th>Outstanding</th></tr></thead>
            <tbody>
            <?php if (empty($classReports)): ?>
                <tr><td colspan="8" class="empty-row">No classes yet.</td></tr>
            <?php else: foreach ($classReports as $c): ?>
                <tr>
                    <td style="font-weight:700;"><?= esc($c['name']) ?></td>
                    <td style="color:#000;"><?= esc($c['semester_name'] ?? '—') ?></td>
                    <td style="color:#000;"><?= esc($c['teacher_name'] ?? '—') ?></td>
                    <td style="font-weight:700;"><?= (int)$c['active_enrollments'] ?><?php if((int)$c['total_enrollments'] > (int)$c['active_enrollments']): ?> <span style="font-size:13px;color:#000;">/ <?= (int)$c['total_enrollments'] ?></span><?php endif; ?></td>
                    <td><?= $c['capacity'] ? (int)$c['capacity'] : '—' ?></td>
                    <td><?= $rate($c['att_rate'] === null ? null : (float)$c['att_rate']) ?></td>
                    <td style="color:#059669;font-weight:700;">$<?= number_format($c['collected'],2) ?></td>
                    <td style="color:#d97706;">$<?= number_format($c['outstanding'],2) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Teacher Reports -->
    <div class="ds-card">
        <div class="ds-card-hd"><h3 class="card-hd-title"><i class="ri-user-star-line" style="color:#16a34a;"></i> Teacher Reports</h3><span style="font-size:14px;color:#000;"><?= count($teacherReports) ?> teacher<?= count($teacherReports)!=1?'s':'' ?></span></div>
        <table>
            <thead><tr><th>Teacher</th><th>Role</th><th>Classes Conducted</th><th>Active Classes</th><th>Students Assigned</th><th>Attendance</th></tr></thead>
            <tbody>
            <?php if (empty($teacherReports)): ?>
                <tr><td colspan="6" class="empty-row">No teachers yet.</td></tr>
            <?php else: foreach ($teacherReports as $t): ?>
                <tr>
                    <td style="font-weight:700;"><?= esc($t['teacher_name']) ?><div style="font-size:13px;color:#000;"><?= esc($t['email'] ?? '') ?></div></td>
                    <td><span class="pill p-gray"><?= $t['role'] === 'asst_teacher' ? 'Assistant' : 'Teacher' ?></span></td>
                    <td style="font-weight:700;"><?= (int)$t['classes_conducted'] ?></td>
                    <td style="color:#059669;font-weight:700;"><?= (int)$t['active_classes'] ?></td>
                    <td style="font-weight:700;"><?= (int)$t['students_assigned'] ?></td>
                    <td><?= $rate($t['att_rate'] === null ? null : (float)$t['att_rate']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- ════════════ STEP 34 — FINANCIAL REPORTS ════════════ -->
    <?php if ($tab === 'financial'): ?>
    <div class="kpi-row">
        <div class="ds-kpi"><div class="kpi-val">$<?= number_format($revenue['billed'],2) ?></div><div class="kpi-lbl">Total Billed</div></div>
        <div class="ds-kpi k-green"><div class="kpi-val">$<?= number_format($revenue['collected'],2) ?></div><div class="kpi-lbl">Collected</div><div class="kpi-sub"><?= $revenue['rate'] ?>% collection rate</div></div>
        <div class="ds-kpi k-amber"><div class="kpi-val">$<?= number_format($revenue['outstanding'],2) ?></div><div class="kpi-lbl">Outstanding</div></div>
        <div class="ds-kpi k-red"><div class="kpi-val">$<?= number_format($revenue['overdue'],2) ?></div><div class="kpi-lbl">Overdue</div></div>
    </div>

    <div class="ds-card">
        <div class="ds-card-hd"><h3 class="card-hd-title">Monthly Collections (12 mo)</h3><span style="font-size:14px;color:#000;">$<?= number_format($revenue['month'],2) ?> this month</span></div>
        <div class="card-body"><div class="chart-box"><canvas id="monthlyChart"></canvas></div></div>
    </div>

    <div class="grid2">
        <div class="ds-card">
            <div class="ds-card-hd"><h3 class="card-hd-title">Revenue by Fee Type</h3></div>
            <table>
                <thead><tr><th>Type</th><th>Invoices</th><th>Collected</th><th>Due</th></tr></thead>
                <tbody>
                <?php
                $typeLabels = ['class_fee'=>'Class Fee','cc_fee'=>'Registration','late_fee'=>'Late Fee','product'=>'School Resource','membership'=>'Membership','other'=>'Other'];
                if (empty($byType)): ?>
                    <tr><td colspan="4" class="empty-row">No invoices yet.</td></tr>
                <?php else: foreach ($byType as $t): ?>
                    <tr>
                        <td style="font-weight:700;"><?= $typeLabels[$t['invoice_type']] ?? $t['invoice_type'] ?></td>
                        <td><?= (int)$t['cnt'] ?></td>
                        <td style="color:#059669;font-weight:700;">$<?= number_format($t['collected'],2) ?></td>
                        <td style="color:#d97706;">$<?= number_format($t['due'],2) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <div class="ds-card">
            <div class="ds-card-hd"><h3 class="card-hd-title">Top Outstanding Balances</h3></div>
            <table>
                <thead><tr><th>Student</th><th>Invoices</th><th>Due</th></tr></thead>
                <tbody>
                <?php if (empty($outstanding)): ?>
                    <tr><td colspan="3" class="empty-row">No outstanding balances. 🎉</td></tr>
                <?php else: foreach ($outstanding as $o): ?>
                    <tr>
                        <td style="font-weight:700;"><?= esc($o['student_name'] ?? '—') ?></td>
                        <td><?= (int)$o['invoices'] ?></td>
                        <td style="color:#dc2626;font-weight:800;">$<?= number_format($o['due'],2) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($monthly,'label')) ?>,
            datasets: [{ label:'Collected ($)', data: <?= json_encode(array_column($monthly,'value')) ?>,
                borderColor:'#059669', backgroundColor:'rgba(5,150,105,.12)', fill:true, tension:.35, pointRadius:3 }]
        },
        options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}},
            scales:{y:{beginAtZero:true,ticks:{callback:v=>'$'+v.toLocaleString()}}} }
    });
    </script>
    <?php endif; ?>

    <!-- ════════════ STEP 35 — AFFILIATE REPORTS ════════════ -->
    <?php if ($tab === 'affiliates'): ?>
    <?php
      // V6.1.000 — richer, semester-aware affiliate rollup. Every figure comes
      // from AnalyticsModel::getAffiliateSummary(), one batched set of grouped
      // queries — no per-row lookups.
      $aM  = static fn ($n) => '$' . number_format((float) $n, 2);
      $sum = static function (array $rows, string $k) { return array_sum(array_column($rows, $k)); };
      $affActive = count(array_filter($affiliates, static fn ($a) => $a['status'] === 'active'));
      $q         = trim((string) ($_GET['aff_q'] ?? ''));
      $shown     = $q === '' ? $affiliates
                   : array_values(array_filter($affiliates, static fn ($a) =>
                       stripos($a['name'], $q) !== false || stripos((string) $a['city'], $q) !== false));
    ?>
    <div class="kpi-row">
        <div class="ds-kpi"><div class="kpi-val"><?= count($affiliates) ?></div><div class="kpi-lbl">Affiliates</div></div>
        <div class="ds-kpi"><div class="kpi-val"><?= $affActive ?></div><div class="kpi-lbl">Active</div></div>
        <div class="ds-kpi"><div class="kpi-val"><?= number_format($sum($affiliates, 'students')) ?></div><div class="kpi-lbl">Students</div></div>
        <div class="ds-kpi"><div class="kpi-val"><?= number_format($sum($affiliates, 'classes')) ?></div><div class="kpi-lbl">Classes</div></div>
    </div>
    <div class="kpi-row">
        <div class="ds-kpi"><div class="kpi-val" style="font-size:21px;"><?= $aM($sum($affiliates, 'billed')) ?></div><div class="kpi-lbl">Student Revenue</div></div>
        <div class="ds-kpi"><div class="kpi-val" style="font-size:21px;"><?= $aM($sum($affiliates, 'rental_total')) ?></div><div class="kpi-lbl">Rental Revenue</div></div>
        <div class="ds-kpi k-green"><div class="kpi-val" style="font-size:21px;"><?= $aM($sum($affiliates, 'total_revenue')) ?></div><div class="kpi-lbl">Total Revenue</div></div>
        <div class="ds-kpi k-amber"><div class="kpi-val" style="font-size:21px;"><?= $aM($sum($affiliates, 'pending')) ?></div><div class="kpi-lbl">Outstanding</div></div>
    </div>
    <div class="kpi-row">
        <div class="ds-kpi"><div class="kpi-val" style="font-size:21px;"><?= $aM($sum($affiliates, 'aff_billed')) ?></div><div class="kpi-lbl">Affiliate Billing</div></div>
        <div class="ds-kpi k-green"><div class="kpi-val" style="font-size:21px;"><?= $aM($sum($affiliates, 'aff_paid')) ?></div><div class="kpi-lbl">Billing Paid</div></div>
        <div class="ds-kpi k-amber"><div class="kpi-val" style="font-size:21px;"><?= $aM($sum($affiliates, 'aff_outstanding')) ?></div><div class="kpi-lbl">Billing Outstanding</div></div>
        <div class="ds-kpi"><div class="kpi-val"><?= number_format($sum($affiliates, 'teachers')) ?></div><div class="kpi-lbl">Staff</div></div>
    </div>

    <div class="ds-card">
        <div class="ds-card-hd" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <h3 class="card-hd-title">Affiliate Performance</h3>
            <form method="get" style="display:flex;gap:7px;">
                <input type="hidden" name="tab" value="affiliates">
                <?php if (!empty($selectedSemesterId)): ?><input type="hidden" name="semester_id" value="<?= (int) $selectedSemesterId ?>"><?php endif; ?>
                <input type="text" name="aff_q" value="<?= esc($q) ?>" placeholder="Search affiliate…"
                       style="border:1px solid #e5e7eb;border-radius:9px;padding:7px 11px;font-size:14.5px;font-family:inherit;">
                <button type="submit" style="border:1px solid #e5e7eb;background:#fff;border-radius:9px;padding:7px 13px;font-size:14.5px;font-weight:700;cursor:pointer;font-family:inherit;">Search</button>
            </form>
        </div>
        <div style="overflow-x:auto;">
        <table style="min-width:980px;">
            <thead><tr>
              <th>Affiliate</th><th>Students</th><th>Staff</th><th>Classes</th>
              <th>Student Rev.</th><th>Rental Rev.</th><th>Total</th><th>Outstanding</th>
              <th>Aff. Billing</th><th>Status</th><th>Actions</th>
            </tr></thead>
            <tbody>
            <?php if (empty($shown)): ?>
                <tr><td colspan="11" class="empty-row"><?= $q !== '' ? 'No affiliates match “' . esc($q) . '”.' : 'No affiliates under this school.' ?></td></tr>
            <?php else: foreach ($shown as $a): $url = base_url('admin/analytics/affiliate/' . (int) $a['id']); ?>
                <tr>
                    <td>
                      <a href="<?= $url ?>" style="font-weight:700;color:#0369a1;text-decoration:none;"><?= esc($a['name']) ?></a>
                      <div style="font-size:13px;color:#8b8f9a;"><?= esc($a['city'] ?? '') ?></div>
                    </td>
                    <?php // V6.2.000 — ACTIVE is the billing-relevant number; total is informational. ?>
                    <td style="font-weight:800;"><?= (int) $a['students_active'] ?> <span style="font-size:12.5px;color:#8b8f9a;font-weight:700;">active</span>
                      <?php if ((int) $a['students_active'] !== (int) $a['students']): ?>
                        <div style="font-size:12.5px;color:#8b8f9a;font-weight:600;">of <?= (int) $a['students'] ?> total</div>
                      <?php endif; ?>
                    </td>
                    <td><?= (int) $a['teachers'] ?></td>
                    <td><?= (int) $a['classes'] ?></td>
                    <td style="font-weight:700;"><?= $aM($a['billed']) ?></td>
                    <td><?= $aM($a['rental_total']) ?></td>
                    <td style="font-weight:800;"><?= $aM($a['total_revenue']) ?></td>
                    <td style="color:<?= $a['pending'] > 0 ? '#b91c1c' : '#059669' ?>;font-weight:700;"><?= $aM($a['pending']) ?></td>
                    <td><?= $aM($a['aff_billed']) ?>
                      <?php if ($a['aff_outstanding'] > 0): ?>
                        <div style="font-size:12.5px;color:#b45309;font-weight:700;"><?= $aM($a['aff_outstanding']) ?> due</div>
                      <?php endif; ?>
                    </td>
                    <td><span class="pill <?= $a['status']==='active'?'p-green':'p-red' ?>"><?= ucfirst($a['status']) ?></span></td>
                    <td style="white-space:nowrap;">
                      <a href="<?= $url ?>" title="Full report" style="color:#0369a1;text-decoration:none;font-weight:700;font-size:13.5px;">Report</a>
                      <span style="color:#dfe2e7;">|</span>
                      <a href="<?= base_url('admin/affiliates/students/' . (int) $a['id']) ?>" title="Students" style="color:#475569;text-decoration:none;font-weight:700;font-size:13.5px;">Students</a>
                      <span style="color:#dfe2e7;">|</span>
                      <a href="<?= base_url('admin/affiliates/view/' . (int) $a['id']) ?>" title="Affiliate" style="color:#0284c7;text-decoration:none;font-weight:700;font-size:13.5px;">View</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
        <div style="padding:11px 18px;font-size:13.5px;color:#8b8f9a;border-top:1px solid #f1f2f4;">
          Students, classes and student revenue follow the selected semester. Rental revenue and affiliate billing are partnership-level.
        </div>
    </div>
    <?php endif; ?>

    <!-- ════════════ COMPARATIVE ANALYTICS (year over year) ════════════ -->
    <?php if ($tab === 'comparison'):
        $growthBadge = function (?float $g) {
            if ($g === null) return '<span style="font-size:13px;color:#000;font-weight:700;">—</span>';
            $up = $g >= 0;
            $c  = $up ? '#059669' : '#dc2626';
            $ic = $up ? 'ri-arrow-up-line' : 'ri-arrow-down-line';
            return '<span style="font-size:14px;font-weight:800;color:' . $c . ';"><i class="' . $ic . '"></i> ' . ($up ? '+' : '') . $g . '%</span>';
        };
        $rev = $headline['revenue']; $stu = $headline['students']; $att = $headline['attend'];
    ?>
    <!-- Headline comparison cards -->
    <div class="kpi-row" style="margin-bottom:18px;">
        <div class="ds-kpi k-green">
            <div class="kpi-lbl" style="margin-bottom:4px;">Revenue · <?= $rev['curr']['year'] ?? date('Y') ?></div>
            <div class="kpi-val">$<?= number_format($rev['curr']['value'] ?? 0, 0) ?></div>
            <div class="kpi-sub">vs $<?= number_format($rev['prev']['value'] ?? 0, 0) ?> (<?= $rev['prev']['year'] ?? '—' ?>) &nbsp; <?= $growthBadge($rev['curr']['growth'] ?? null) ?></div>
        </div>
        <div class="ds-kpi">
            <div class="kpi-lbl" style="margin-bottom:4px;">Students · <?= $stu['curr']['year'] ?? date('Y') ?></div>
            <div class="kpi-val"><?= number_format($stu['curr']['total'] ?? 0) ?></div>
            <div class="kpi-sub">vs <?= number_format($stu['prev']['total'] ?? 0) ?> (<?= $stu['prev']['year'] ?? '—' ?>) &nbsp; <?= $growthBadge($stu['curr']['growth'] ?? null) ?> &nbsp;·&nbsp; +<?= (int)($stu['curr']['new'] ?? 0) ?> new</div>
        </div>
        <div class="ds-kpi k-amber">
            <div class="kpi-lbl" style="margin-bottom:4px;">Attendance · <?= $att['curr']['year'] ?? date('Y') ?></div>
            <div class="kpi-val"><?= isset($att['curr']['rate']) ? $att['curr']['rate'] . '%' : '—' ?></div>
            <div class="kpi-sub">vs <?= isset($att['prev']['rate']) ? $att['prev']['rate'] . '%' : '—' ?> (<?= $att['prev']['year'] ?? '—' ?>) &nbsp;
                <?php $d = $att['curr']['growth'] ?? null; ?>
                <?php if ($d !== null): ?><span style="font-size:14px;font-weight:800;color:<?= $d>=0?'#059669':'#dc2626' ?>;"><i class="ri-arrow-<?= $d>=0?'up':'down' ?>-line"></i> <?= ($d>=0?'+':'').$d ?> pts</span><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="grid2">
        <div class="ds-card">
            <div class="ds-card-hd"><h3 class="card-hd-title">Year-wise Revenue</h3></div>
            <div class="card-body"><div class="chart-box"><canvas id="yrRevChart"></canvas></div></div>
        </div>
        <div class="ds-card">
            <div class="ds-card-hd"><h3 class="card-hd-title">Student Growth</h3></div>
            <div class="card-body"><div class="chart-box"><canvas id="yrStuChart"></canvas></div></div>
        </div>
    </div>

    <div class="grid2" style="margin-top:16px;">
        <div class="ds-card">
            <div class="ds-card-hd"><h3 class="card-hd-title">Revenue by Year</h3></div>
            <table>
                <thead><tr><th>Year</th><th>Collected</th><th>YoY Growth</th></tr></thead>
                <tbody>
                <?php foreach (array_reverse($yearRevenue) as $r): ?>
                    <tr>
                        <td style="font-weight:800;"><?= $r['year'] ?></td>
                        <td style="color:#059669;font-weight:700;">$<?= number_format($r['value'], 2) ?></td>
                        <td><?= $growthBadge($r['growth']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="ds-card">
            <div class="ds-card-hd"><h3 class="card-hd-title">Attendance by Year</h3></div>
            <table>
                <thead><tr><th>Year</th><th>Rate</th><th>Records</th><th>Δ pts</th></tr></thead>
                <tbody>
                <?php foreach (array_reverse($yearAttend) as $a): ?>
                    <tr>
                        <td style="font-weight:800;"><?= $a['year'] ?></td>
                        <td style="font-weight:700;color:#0284c7;"><?= $a['rate'] === null ? '—' : $a['rate'] . '%' ?></td>
                        <td><?= (int)$a['total'] ?></td>
                        <td><?php $g=$a['growth']; ?><?= $g===null ? '<span style="color:#000;">—</span>' : '<span style="font-weight:800;color:'.($g>=0?'#059669':'#dc2626').';">'.($g>=0?'+':'').$g.'</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="ds-card" style="margin-top:16px;">
        <div class="ds-card-hd"><h3 class="card-hd-title">Monthly Collections (12 mo)</h3></div>
        <div class="card-body"><div class="chart-box"><canvas id="cmpMonthlyChart"></canvas></div></div>
    </div>

    <div class="grid2" style="margin-top:16px;">
        <div class="ds-card">
            <div class="ds-card-hd"><h3 class="card-hd-title">Outstanding by Class</h3></div>
            <table>
                <thead><tr><th>Class</th><th>Semester</th><th>Invoices</th><th>Due</th></tr></thead>
                <tbody>
                <?php if (empty($outByClass)): ?>
                    <tr><td colspan="4" class="empty-row">No outstanding balances. 🎉</td></tr>
                <?php else: foreach ($outByClass as $o): ?>
                    <tr>
                        <td style="font-weight:700;"><?= esc($o['class_name'] ?? '—') ?></td>
                        <td style="color:#000;"><?= esc($o['semester_name'] ?? '—') ?></td>
                        <td><?= (int)$o['invoices'] ?></td>
                        <td style="color:#dc2626;font-weight:800;">$<?= number_format($o['due'], 2) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <div class="ds-card">
            <div class="ds-card-hd"><h3 class="card-hd-title">Outstanding by Semester</h3></div>
            <table>
                <thead><tr><th>Semester</th><th>Invoices</th><th>Due</th></tr></thead>
                <tbody>
                <?php if (empty($outBySemester)): ?>
                    <tr><td colspan="3" class="empty-row">No outstanding balances. 🎉</td></tr>
                <?php else: foreach ($outBySemester as $o): ?>
                    <tr>
                        <td style="font-weight:700;"><?= esc($o['semester_name'] ?? '—') ?></td>
                        <td><?= (int)$o['invoices'] ?></td>
                        <td style="color:#dc2626;font-weight:800;">$<?= number_format($o['due'], 2) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    new Chart(document.getElementById('yrRevChart'), {
        type: 'bar',
        data: { labels: <?= json_encode(array_column($yearRevenue,'year')) ?>,
            datasets: [{ label:'Revenue ($)', data: <?= json_encode(array_column($yearRevenue,'value')) ?>,
                backgroundColor:'#0ea5e9', borderRadius:6 }] },
        options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}},
            scales:{y:{beginAtZero:true,ticks:{callback:v=>'$'+v.toLocaleString()}}} }
    });
    new Chart(document.getElementById('yrStuChart'), {
        type: 'line',
        data: { labels: <?= json_encode(array_column($yearStudents,'year')) ?>,
            datasets: [{ label:'Total students', data: <?= json_encode(array_column($yearStudents,'total')) ?>,
                borderColor:'#0284c7', backgroundColor:'rgba(2,132,199,.12)', fill:true, tension:.35, pointRadius:4 }] },
        options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}},
            scales:{y:{beginAtZero:true}} }
    });
    new Chart(document.getElementById('cmpMonthlyChart'), {
        type: 'line',
        data: { labels: <?= json_encode(array_column($monthly,'label')) ?>,
            datasets: [{ label:'Collected ($)', data: <?= json_encode(array_column($monthly,'value')) ?>,
                borderColor:'#059669', backgroundColor:'rgba(5,150,105,.12)', fill:true, tension:.35, pointRadius:3 }] },
        options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}},
            scales:{y:{beginAtZero:true,ticks:{callback:v=>'$'+v.toLocaleString()}}} }
    });
    </script>
    <?php endif; ?>

</div>
</div>
<?= $this->include("partials/finance_semester") ?>
<?= $this->endSection() ?>
