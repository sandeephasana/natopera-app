<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.kpi-row{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:22px;}
@media(max-width:1000px){.kpi-row{grid-template-columns:repeat(3,1fr);}}
@media(max-width:600px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border-radius:16px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);padding:16px 18px;position:relative;overflow:hidden;}
.kpi-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;margin-bottom:10px;}
.kpi-val{font-size:24px;font-weight:900;color:#111111;line-height:1;}
.kpi-lbl{font-size:12px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-top:4px;}

/* Tabs */
.tabs{display:flex;gap:0;background:#fff;border-radius:14px;border:1px solid #e5e7eb;overflow:hidden;margin-bottom:18px;}
.tab-btn{flex:1;padding:13px 10px;font-size:15px;font-weight:700;color:#000;background:none;border:none;cursor:pointer;border-right:1px solid #f1f2f4;transition:background .15s,color .15s;display:flex;align-items:center;justify-content:center;gap:6px;}
.tab-btn:last-child{border-right:none;}
.tab-btn.active{background:var(--accent-grad);color:#fff;}
.tab-btn:hover:not(.active){background:#f1f5f9;color:#475569;}
.tab-panel{display:none;}
.tab-panel.active{display:block;}

.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:18px;}
.card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}

table{width:100%;border-collapse:collapse;}
th{font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;padding:10px 16px;border-bottom:1px solid #f1f2f4;text-align:left;white-space:nowrap;background:#f9fafb;}
td{padding:12px 16px;border-bottom:1px solid #f5f6f8;font-size:15px;color:#374151;vertical-align:middle;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:#f6f9fc;}

.att-bar{height:5px;border-radius:99px;background:#f3f4f6;overflow:hidden;display:inline-block;vertical-align:middle;}
.att-fill{height:100%;border-radius:99px;}
.av{width:32px;height:32px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg,#f1f5f9,#e2e8f0);display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:800;color:#475569;flex-shrink:0;}
.av img{width:100%;height:100%;object-fit:cover;}
</style>

<div class="pg">
  <!-- Header -->
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <?php if(session()->get('user_role')==='super_admin'): ?>
        <a href="<?= base_url('admin/affiliate-reports') ?>" style="font-size:15px;color:#475569;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:4px;margin-bottom:6px;">
          <i class="ri-arrow-left-line"></i> All Affiliates
        </a>
      <?php endif; ?>
      <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0 0 2px;"><?= esc($affiliate['name']) ?></h2>
      <p style="font-size:15px;color:#000;margin:0;">
        Affiliate Report · <?= date('F Y', mktime(0,0,0,$month,1,$year)) ?>
        <?php if(!empty($affiliate['parent_school_name'])): ?> · Sub-affiliate of <?= esc($affiliate['parent_school_name']) ?><?php endif; ?>
      </p>
    </div>
    <form method="GET" style="display:flex;align-items:center;gap:8px;">
      <input type="month" name="m" value="<?= $year.'-'.str_pad($month,2,'0',STR_PAD_LEFT) ?>"
             onchange="this.form.submit()"
             style="padding:8px 12px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:15px;font-family:inherit;outline:none;">
    </form>
  </div>

  <!-- KPIs -->
  <div class="kpi-row">
    <div class="ds-kpi"><div class="kpi-icon" style="background:#e0f2fe;color:#0284c7;"><i class="ri-user-heart-line"></i></div><div class="kpi-val"><?= (int)$stats['total_students'] ?></div><div class="kpi-lbl">Students</div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#e0f2fe;color:#0369a1;"><i class="ri-user-star-line"></i></div><div class="kpi-val"><?= (int)$stats['total_teachers'] ?></div><div class="kpi-lbl">Teachers</div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#f1f5f9;color:#475569;"><i class="ri-book-open-line"></i></div><div class="kpi-val"><?= (int)$stats['total_classes'] ?></div><div class="kpi-lbl">Classes</div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-money-rupee-circle-line"></i></div><div class="kpi-val">$<?= number_format($stats['revenue_month'],0) ?></div><div class="kpi-lbl">Revenue (<?= date('M') ?>)</div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="ri-bill-line"></i></div><div class="kpi-val">$<?= number_format($stats['fees_outstanding'],0) ?></div><div class="kpi-lbl">Fees Due</div></div>
  </div>

  <!-- Tabs -->
  <div class="tabs">
    <button class="tab-btn active" onclick="switchTab('students',this)"><i class="ri-user-heart-line"></i> Students</button>
    <button class="tab-btn" onclick="switchTab('attendance',this)"><i class="ri-calendar-check-line"></i> Attendance</button>
    <button class="tab-btn" onclick="switchTab('revenue',this)"><i class="ri-money-rupee-circle-line"></i> Revenue</button>
    <button class="tab-btn" onclick="switchTab('classes',this)"><i class="ri-book-open-line"></i> Classes</button>
  </div>

  <!-- ══ STUDENTS TAB ══════════════════════════════════════════════════ -->
  <div class="tab-panel active" id="tab-students">
    <div class="ds-card">
      <div class="ds-card-hd">
        <i class="ri-user-heart-line" style="color:#475569;"></i>
        <h6 class="card-hd-title">Students (<?= count($students) ?>)</h6>
        <span style="margin-left:auto;font-size:14px;color:#000;"><?= date('F Y') ?> attendance</span>
      </div>
      <?php if(empty($students)): ?>
        <div style="padding:36px;text-align:center;color:#000;font-size:15px;">No students enrolled.</div>
      <?php else: ?>
      <div style="overflow-x:auto;">
        <table>
          <thead>
            <tr><th>Student</th><th>UID</th><th>Parent</th><th>Classes</th><th>Att. This Month</th><th>Fees Due</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach($students as $s):
              // MetricRules: att_present = present + late, att_total = sessions minus excused (model)
              $rate = $s['att_total']>0 ? round($s['att_present']/$s['att_total']*100) : 0;
            ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:9px;">
                  <div class="av">
                    <?php $av=$s['avatar']??''; ?>
                    <?php if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" alt="">
                    <?php else: ?><?= strtoupper(substr($s['student_name'],0,1)) ?><?php endif; ?>
                  </div>
                  <div>
                    <div style="font-weight:700;color:#111111;"><?= esc($s['student_name']) ?></div>
                    <div style="font-size:13px;color:#000;"><?= esc($s['student_login_id'] ?? '') ?></div>
                  </div>
                </div>
              </td>
              <td style="font-size:13px;"><span style="background:#f1f5f9;color:#475569;border-radius:5px;padding:2px 7px;font-weight:700;"><?= esc($s['uid']??'—') ?></span></td>
              <td style="font-size:14px;color:#000;">
                <?= esc($s['parent_name']??'—') ?>
                <?php if(!empty($s['parent_phone'])): ?><div style="font-size:13px;"><?= esc($s['parent_phone']) ?></div><?php endif; ?>
              </td>
              <td style="font-weight:700;text-align:center;"><?= (int)$s['active_classes'] ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:6px;">
                  <div class="att-bar" style="width:60px;"><div class="att-fill" style="width:<?= $rate ?>%;background:<?= $rate>=75?'#10b981':($rate>=50?'#f59e0b':'#ef4444') ?>;"></div></div>
                  <span style="font-size:13px;font-weight:800;color:<?= $rate>=75?'#059669':($rate>=50?'#d97706':'#ef4444') ?>;"><?= $s['att_total']>0 ? $rate.'%' : '—' ?></span>
                  <span style="font-size:12px;color:#000;">(<?= (int)$s['att_present'] ?>/<?= (int)$s['att_total'] ?>)</span>
                </div>
              </td>
              <td style="font-weight:700;color:<?= $s['fees_due']>0?'#ef4444':'#000' ?>;">$<?= number_format($s['fees_due'],0) ?></td>
              <td><span class="ds-badge-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- ══ ATTENDANCE TAB ════════════════════════════════════════════════ -->
  <div class="tab-panel" id="tab-attendance">

    <!-- Trend chart -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-line-chart-line" style="color:#475569;"></i><h6 class="card-hd-title">Attendance Trend — Last 30 Days</h6></div>
      <div style="padding:14px 16px 8px;"><canvas id="attTrendChart" height="100"></canvas></div>
    </div>

    <!-- By class -->
    <div class="ds-card">
      <div class="ds-card-hd">
        <i class="ri-book-open-line" style="color:#475569;"></i>
        <h6 class="card-hd-title">By Class — <?= date('F Y', mktime(0,0,0,$month,1,$year)) ?></h6>
      </div>
      <?php if(empty($attendance)): ?>
        <div style="padding:32px;text-align:center;color:#000;font-size:15px;">No attendance data for this month.</div>
      <?php else: ?>
      <div style="overflow-x:auto;">
        <table>
          <thead><tr><th>Class</th><th>Teacher</th><th>Days Marked</th><th>Present</th><th>Absent</th><th>Late</th><th>Excused</th><th>Rate</th></tr></thead>
          <tbody>
            <?php foreach($attendance as $a):
              $rate = (float)($a['rate']??0);
            ?>
            <tr>
              <td style="font-weight:700;color:#111111;"><?= esc($a['class_name']) ?></td>
              <td style="font-size:14px;color:#000;"><?= esc($a['teacher_name']??'—') ?></td>
              <td style="text-align:center;font-weight:700;"><?= (int)$a['days_marked'] ?></td>
              <td style="text-align:center;color:#059669;font-weight:700;"><?= (int)$a['present'] ?></td>
              <td style="text-align:center;color:#ef4444;font-weight:700;"><?= (int)$a['absent'] ?></td>
              <td style="text-align:center;color:#d97706;font-weight:700;"><?= (int)$a['late'] ?></td>
              <td style="text-align:center;color:#000;font-weight:700;"><?= (int)$a['excused'] ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:6px;">
                  <div class="att-bar" style="width:70px;"><div class="att-fill" style="width:<?= $rate ?>%;background:<?= $rate>=75?'#10b981':($rate>=50?'#f59e0b':'#ef4444') ?>;"></div></div>
                  <span style="font-size:14px;font-weight:800;color:<?= $rate>=75?'#059669':($rate>=50?'#d97706':'#ef4444') ?>;"><?= $rate ?>%</span>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- ══ REVENUE TAB ═══════════════════════════════════════════════════ -->
  <div class="tab-panel" id="tab-revenue">

    <!-- Revenue chart -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-bar-chart-2-line" style="color:#475569;"></i><h6 class="card-hd-title">Monthly Revenue — Last 3 months</h6></div>
      <div style="padding:14px 16px 8px;"><canvas id="revenueChart" height="100"></canvas></div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="rev-grid">

      <!-- By class -->
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-book-2-line" style="color:#475569;"></i><h6 class="card-hd-title">Revenue by Class (<?= date('M Y') ?>)</h6></div>
        <?php if(empty($revenue['by_class'])): ?>
          <div style="padding:24px;text-align:center;color:#000;font-size:15px;">No data.</div>
        <?php else: ?>
        <table>
          <thead><tr><th>Class</th><th>Enrolled</th><th>Expected</th><th>Collected</th></tr></thead>
          <tbody>
            <?php foreach($revenue['by_class'] as $r): ?>
            <tr>
              <td style="font-weight:700;"><?= esc($r['class_name']) ?></td>
              <td style="text-align:center;"><?= (int)$r['enrolled'] ?></td>
              <td style="color:#000;">$<?= number_format($r['expected_monthly'],0) ?></td>
              <td style="font-weight:700;color:#059669;">$<?= number_format($r['collected'],0) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

      <!-- Pending fees -->
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-bill-line" style="color:#ef4444;"></i><h6 class="card-hd-title">Outstanding Fees</h6></div>
        <?php if(empty($pendingFees)): ?>
          <div style="padding:24px;text-align:center;color:#000;font-size:15px;">
            <i class="ri-checkbox-circle-line" style="font-size:30px;color:#10b981;display:block;margin-bottom:8px;"></i>
            Nothing due.
          </div>
        <?php else: ?>
        <table>
          <thead><tr><th>Student</th><th>Type</th><th>Due Date</th><th>Amount</th></tr></thead>
          <tbody>
            <?php foreach($pendingFees as $f): ?>
            <tr>
              <td style="font-weight:700;"><?= esc($f['student_name']) ?></td>
              <td><span class="ds-badge-<?= $f['status'] ?>"><?= ucfirst($f['status']) ?></span></td>
              <td style="font-size:13px;color:#000;"><?= !empty($f['due_date'])?date('d M Y',strtotime($f['due_date'])):'—' ?></td>
              <td style="font-weight:800;color:#ef4444;">$<?= number_format($f['due_amount'],0) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ══ CLASSES TAB ═══════════════════════════════════════════════════ -->
  <div class="tab-panel" id="tab-classes">
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-book-open-line" style="color:#475569;"></i><h6 class="card-hd-title">Active Classes (<?= count($classes) ?>)</h6></div>
      <?php if(empty($classes)): ?>
        <div style="padding:36px;text-align:center;color:#000;font-size:15px;">No active classes.</div>
      <?php else: ?>
      <div style="overflow-x:auto;">
        <table>
          <thead><tr><th>Class</th><th>Teacher</th><th>Schedule</th><th>Location</th><th>Semester</th><th>Enrolled</th><th>Capacity</th><th>Fee</th><th>Att. Rate (<?= date('M') ?>)</th></tr></thead>
          <tbody>
            <?php foreach($classes as $c):
              $rate = (float)($c['att_rate']??0);
              $cap  = (int)($c['capacity']??0);
              $enr  = (int)$c['enrolled'];
            ?>
            <tr>
              <td style="font-weight:700;color:#111111;"><?= esc($c['class_name']) ?></td>
              <td style="font-size:14px;color:#000;">
                <?= esc($c['teacher_name']??'—') ?>
                <?php if(!empty($c['teacher_role'])): ?>
                  <div style="font-size:12px;color:#000;"><?= $c['teacher_role']==='asst_teacher'?'Asst.':'Teacher' ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if(!empty($c['schedule_day'])): ?>
                  <?php foreach(explode(',',$c['schedule_day']) as $d): ?>
                    <span style="background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:12px;font-weight:700;margin:1px;"><?= ucfirst(trim($d)) ?></span>
                  <?php endforeach; ?>
                  <?php if(!empty($c['start_time'])): ?>
                    <div style="font-size:13px;color:#000;margin-top:2px;"><?= date('g:i A',strtotime($c['start_time'])) ?></div>
                  <?php endif; ?>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td style="font-size:14px;color:#000;"><?= esc($c['location_name']??'—') ?></td>
              <td style="font-size:14px;color:#000;"><?= esc($c['semester_name']??'—') ?></td>
              <td style="font-weight:700;text-align:center;"><?= $enr ?></td>
              <td style="text-align:center;">
                <?php if($cap > 0): ?>
                  <div style="font-size:14px;"><?= $enr ?>/<?= $cap ?></div>
                  <div class="att-bar" style="width:50px;margin-top:2px;"><div class="att-fill" style="width:<?= min(100,round($enr/$cap*100)) ?>%;background:#0284c7;"></div></div>
                <?php else: ?>
                  <span style="color:#000;">—</span>
                <?php endif; ?>
              </td>
              <td style="font-weight:700;">$<?= number_format($c['class_fee'],0) ?></td>
              <td>
                <?php if($c['att_total']>0 && $c['att_rate'] !== null): ?>
                  <div style="display:flex;align-items:center;gap:5px;">
                    <div class="att-bar" style="width:55px;"><div class="att-fill" style="width:<?= $rate ?>%;background:<?= $rate>=75?'#10b981':($rate>=50?'#f59e0b':'#ef4444') ?>;"></div></div>
                    <span style="font-size:13px;font-weight:800;color:<?= $rate>=75?'#059669':($rate>=50?'#d97706':'#ef4444') ?>;"><?= $rate ?>%</span>
                  </div>
                <?php else: ?>
                  <span style="color:#d1d5db;font-size:14px;">—</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div><!-- /pg -->

<style>@media(max-width:700px){.rev-grid{grid-template-columns:1fr!important;}}</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// ── Tab switching ────────────────────────────────────────────────
function switchTab(id, btn) {
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + id).classList.add('active');
  btn.classList.add('active');
}

// ── Attendance trend chart ───────────────────────────────────────
const attTrend = <?= json_encode($attTrend) ?>;
if (attTrend.length > 0) {
  new Chart(document.getElementById('attTrendChart'), {
    type: 'line',
    data: {
      labels: attTrend.map(d => d.label),
      datasets: [
        { label: 'Present', data: attTrend.map(d => parseInt(d.present)), borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.1)', fill: true, tension: .4, pointRadius: 3 },
        { label: 'Absent',  data: attTrend.map(d => parseInt(d.absent)),  borderColor: '#ef4444', backgroundColor: 'rgba(239,68,68,.08)', fill: true, tension: .4, pointRadius: 3 },
      ]
    },
    options: {
      responsive: true,
      plugins: { legend: { position: 'top', labels: { font: { family: 'EB Garamond', weight: '700', size: 11 } } } },
      scales: {
        x: { grid: { display: false }, ticks: { font: { family: 'EB Garamond', size: 11 }, maxRotation: 45 } },
        y: { beginAtZero: true, ticks: { font: { family: 'EB Garamond', size: 11 } } }
      }
    }
  });
}

// ── Revenue chart ────────────────────────────────────────────────
const rev = <?= json_encode($revenue['trend']) ?>;
if (rev.length > 0) {
  new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
      labels: rev.map(d => d.label),
      datasets: [
        { label: 'Collected', data: rev.map(d => parseFloat(d.collected)), backgroundColor: 'rgba(71, 85, 105,.8)', borderRadius: 6 },
      ]
    },
    options: {
      responsive: true,
      plugins: { legend: { position: 'top', labels: { font: { family: 'EB Garamond', weight: '700', size: 11 } } } },
      scales: {
        x: { grid: { display: false }, ticks: { font: { family: 'EB Garamond', size: 11 } } },
        y: { beginAtZero: true, ticks: { font: { family: 'EB Garamond', size: 11 }, callback: v => '$' + v.toLocaleString('en-IN') } }
      }
    }
  });
}
</script>
<?= $this->endSection() ?>
