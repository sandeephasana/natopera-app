<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<style>
.bi{background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;color:var(--text-primary);}
/* header */
.bi-hd{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;}
.bi-hd h2{font-size:26px;font-weight:900;margin:0 0 3px;color:var(--text-primary);}
.bi-hd p{font-size:15px;color:var(--text-secondary);margin:0;}
/* tab strip */
.bi-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:20px;background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:6px;}
.bi-tab{padding:8px 20px;border-radius:10px;font-size:15px;font-weight:700;cursor:pointer;border:none;background:transparent;color:var(--text-secondary);transition:.15s;display:flex;align-items:center;gap:6px;}
.bi-tab:hover{background:var(--hover-surface);color:var(--text-primary);}
.bi-tab.on{background:var(--accent-grad);color:#fff;box-shadow:0 2px 12px rgba(17,17,17,.3);}
/* tab panes */
.bi-pane{display:none;}.bi-pane.on{display:block;}
/* KPI cards */
.exec-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px;margin-bottom:22px;}
.kc{background:var(--card-surface);border:1px solid var(--border-default);border-radius:18px;box-shadow:var(--shadow-card);padding:18px 16px 14px;position:relative;overflow:hidden;transition:transform .15s,box-shadow .15s;}
.kc:hover{transform:translateY(-3px);box-shadow:var(--shadow-card-lg);}
.kc::before{content:'';position:absolute;top:-18px;right:-18px;width:68px;height:68px;border-radius:50%;opacity:.12;}
.kc.c-violet::before{background:#0284c7;} .kc.c-blue::before{background:#0284c7;}
.kc.c-green::before{background:#059669;} .kc.c-amber::before{background:#d97706;}
.kc.c-red::before{background:#ef4444;}   .kc.c-pink::before{background:#475569;}
.kc.c-teal::before{background:#0891b2;}  .kc.c-indigo::before{background:#0891b2;}
.kc.c-slate::before{background:#475569;}
.kc-icon{width:36px;height:36px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:19px;margin-bottom:10px;}
.kc.c-violet .kc-icon{background:var(--ic-purple);color:var(--accent);}
.kc.c-blue   .kc-icon{background:var(--ic-blue);color:var(--color-info);}
.kc.c-green  .kc-icon{background:var(--ic-green);color:var(--color-success);}
.kc.c-amber  .kc-icon{background:var(--ic-amber);color:var(--color-warning);}
.kc.c-red    .kc-icon{background:var(--bg-danger);color:var(--color-danger);}
.kc.c-pink   .kc-icon{background:var(--bg-pink,#f1f5f9);color:var(--color-pink,#475569);}
.kc.c-teal   .kc-icon{background:#cffafe;color:#0891b2;}
.kc.c-indigo .kc-icon{background:#dbeafe;color:#1d4ed8;}
.kc.c-slate  .kc-icon{background:var(--hover-surface);color:var(--text-secondary);}
.kc-val{font-size:26px;font-weight:900;line-height:1.1;color:var(--text-primary);}
.kc-lbl{font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.7px;margin-top:4px;}
.kc-badge{position:absolute;top:12px;right:12px;background:var(--color-danger);color:#fff;border-radius:20px;padding:1px 7px;font-size:12px;font-weight:900;}
/* section helpers */
.card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:18px;box-shadow:var(--shadow-card);overflow:hidden;margin-bottom:18px;}
.card-hd{padding:13px 18px;border-bottom:1px solid var(--border-subtle);font-size:15px;font-weight:800;display:flex;align-items:center;gap:8px;color:var(--text-primary);}
.card-hd i{color:var(--accent);}
.card-bd{padding:16px 18px;}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.g3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;}
@media(max-width:900px){.g2{grid-template-columns:1fr;}.g3{grid-template-columns:1fr 1fr;}}
@media(max-width:560px){.g3{grid-template-columns:1fr;}}
/* stat pills under exec */
.ql-strip{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:22px;}
.ql{display:inline-flex;align-items:center;gap:6px;padding:9px 16px;border-radius:12px;font-size:14px;font-weight:800;text-decoration:none;border:1.5px solid var(--border-default);color:var(--text-body);background:var(--card-surface);transition:.15s;}
.ql:hover{background:var(--hover-surface);border-color:var(--accent);color:var(--accent);}
.ql.primary{background:var(--accent-grad);color:#fff;border-color:transparent;box-shadow:0 2px 12px rgba(17,17,17,.28);}
.ql.primary:hover{opacity:.9;}
/* tables */
.bi-tbl{width:100%;border-collapse:collapse;font-size:15px;}
.bi-tbl th{text-align:left;font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.6px;padding:8px 10px;border-bottom:2px solid var(--border-subtle);}
.bi-tbl td{padding:10px 10px;border-bottom:1px solid var(--border-subtle);color:var(--text-primary);vertical-align:middle;}
.bi-tbl tr:last-child td{border-bottom:none;}
.bi-tbl tr:hover td{background:var(--hover-surface);}
/* rate pill */
.rate{display:inline-block;border-radius:8px;padding:2px 9px;font-size:13px;font-weight:800;}
.rate.hi{background:var(--ic-green);color:var(--color-success);}
.rate.md{background:var(--ic-amber);color:var(--color-warning);}
.rate.lo{background:var(--bg-danger);color:var(--color-danger);}
/* kpi row for financial summary */
.fin-kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:16px;}
@media(max-width:700px){.fin-kpis{grid-template-columns:1fr 1fr;}}
.fkp{background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:14px 16px;}
.fkp-val{font-size:22px;font-weight:900;} .fkp-lbl{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.6px;margin-top:4px;}
/* empty */
.bi-empty{padding:40px;text-align:center;color:var(--text-secondary);font-size:15px;}
</style>

<?php
  $money    = $money ?? fn($n) => '$'.number_format((float)$n,0);
  $e        = $exec;
  $pctClass = fn($v) => $v === null ? '' : ($v >= 75 ? 'hi' : ($v >= 50 ? 'md' : 'lo'));
?>
<div class="bi">

  <!-- Header -->
  <div class="bi-hd">
    <div>
      <h2><i class="ri-bar-chart-box-line" style="color:var(--accent);margin-right:6px;"></i>Business Intelligence</h2>
      <p>School analytics · <?= date('l, F j, Y') ?></p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= base_url('admin/reports-advanced') ?>" class="ql"><i class="ri-table-line"></i> Reports</a>
      <a href="<?= base_url('admin/finance') ?>" class="ql"><i class="ri-money-dollar-circle-line"></i> Finance</a>
      <a href="<?= base_url('admin/analytics') ?>" class="ql"><i class="ri-pie-chart-line"></i> Analytics</a>
    </div>
  </div>

  <!-- Tab strip -->
  <div class="bi-tabs" role="tablist">
    <button class="bi-tab on" onclick="biTab('exec')"     ><i class="ri-dashboard-line"></i>     Executive</button>
    <button class="bi-tab"    onclick="biTab('academic')" ><i class="ri-graduation-cap-line"></i> Academic</button>
    <button class="bi-tab"    onclick="biTab('financial')"><i class="ri-money-dollar-circle-line"></i> Financial</button>
    <button class="bi-tab"    onclick="biTab('ops')"      ><i class="ri-settings-2-line"></i>     Operational</button>
  </div>

  <!-- ══════════════════════════════ EXECUTIVE ═══════════════════════════════ -->
  <div id="tab-exec" class="bi-pane on">

    <div class="exec-grid">
      <?php
        $kpis = [
          ['Students',          $e['students'],          'c-violet', 'ri-group-line'],
          ['Teachers',          $e['teachers'],          'c-blue',   'ri-user-star-line'],
          ['Parents',           $e['parents'],           'c-teal',   'ri-parent-line'],
          ['Attendance (MTD)',  $e['attendance_pct'] !== null ? $e['attendance_pct'].'%' : '—', 'c-green', 'ri-calendar-check-line'],
          ['Revenue (MTD)',     $money($e['revenue_mtd']),          'c-violet', 'ri-money-dollar-circle-line'],
          ['Outstanding Fees',  $money($e['outstanding_fees']),     'c-red',    'ri-error-warning-line'],
          ['Events (30 days)',  $e['upcoming_events'],              'c-pink',   'ri-mic-2-line'],
          ['Pending Approvals', $e['pending_approvals'],            'c-amber',  'ri-time-line'],
          ['Unread Messages',   $e['unread_messages'],              'c-indigo', 'ri-message-3-line'],
          ['New Enrollments',   $e['new_enrollments'],              'c-green',  'ri-user-add-line'],
          ["Today's Classes",   $e['todays_classes'],              'c-slate',  'ri-book-open-line'],
        ];
        foreach ($kpis as $i => [$lbl, $val, $cls, $ico]):
          $badge = ($i === 7 && $e['pending_approvals'] > 0) || ($i === 8 && $e['unread_messages'] > 0);
      ?>
      <div class="kc <?= $cls ?>">
        <?php if ($badge): ?><span class="kc-badge"><?= (int) $val ?></span><?php endif; ?>
        <div class="kc-icon"><i class="<?= $ico ?>"></i></div>
        <div class="kc-val"><?= esc($val) ?></div>
        <div class="kc-lbl"><?= esc($lbl) ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Quick links -->
    <div class="ql-strip">
      <a href="<?= base_url('admin/students') ?>"          class="ql primary"><i class="ri-group-line"></i> Students</a>
      <a href="<?= base_url('admin/teachers') ?>"          class="ql"><i class="ri-user-star-line"></i> Teachers</a>
      <a href="<?= base_url('admin/payment-approvals') ?>" class="ql"><?php if ($e['pending_approvals'] > 0): ?><span style="width:7px;height:7px;border-radius:50%;background:var(--color-danger);display:inline-block;"></span><?php endif; ?> <i class="ri-bank-card-line"></i> Approvals</a>
      <a href="<?= base_url('admin/calendar') ?>"          class="ql"><i class="ri-calendar-2-line"></i> Calendar</a>
      <a href="<?= base_url('admin/school-events') ?>"     class="ql"><i class="ri-mic-2-line"></i> Events</a>
      <a href="<?= base_url('admin/messages') ?>"          class="ql"><?php if ($e['unread_messages'] > 0): ?><span style="width:7px;height:7px;border-radius:50%;background:var(--color-info);display:inline-block;"></span><?php endif; ?> <i class="ri-message-3-line"></i> Messages</a>
      <a href="<?= base_url('admin/reports-advanced') ?>"  class="ql"><i class="ri-table-line"></i> Reports</a>
      <a href="<?= base_url('admin/finance') ?>"           class="ql"><i class="ri-money-dollar-circle-line"></i> Finance</a>
    </div>

    <!-- Semester snapshot -->
    <?php if (!empty($semReports)): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-calendar-2-line"></i> Semester Snapshot</div>
      <div style="overflow-x:auto;">
        <table class="bi-tbl">
          <thead><tr>
            <th>Semester</th><th>Classes</th><th>Students</th><th>Att. Rate</th><th>Collected</th><th>Outstanding</th><th>Status</th>
          </tr></thead>
          <tbody>
            <?php foreach ($semReports as $sm): ?>
            <tr>
              <td style="font-weight:700;"><?= esc($sm['name']) ?></td>
              <td><?= (int) $sm['class_count'] ?></td>
              <td><?= (int) $sm['active_students'] ?></td>
              <td><span class="rate <?= $pctClass($sm['att_rate']) ?>"><?= $sm['att_rate'] !== null ? $sm['att_rate'].'%' : '—' ?></span></td>
              <td style="color:var(--color-success);font-weight:700;"><?= $money($sm['collected']) ?></td>
              <td style="color:<?= (float)$sm['outstanding'] > 0 ? 'var(--color-danger)' : 'var(--text-secondary)' ?>;font-weight:700;"><?= $money($sm['outstanding']) ?></td>
              <td><span style="font-size:13px;font-weight:800;padding:2px 9px;border-radius:7px;background:<?= $sm['status']==='active'?'var(--ic-green)':'var(--hover-surface)' ?>;color:<?= $sm['status']==='active'?'var(--color-success)':'var(--text-secondary)' ?>;"><?= ucfirst($sm['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- ══════════════════════════════ ACADEMIC ════════════════════════════════ -->
  <div id="tab-academic" class="bi-pane">

    <div class="g2">
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-calendar-check-line"></i> Attendance Trend (12 months)</div>
        <div class="ds-card-bd"><div id="attChart"></div></div>
      </div>
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-line-chart-line"></i> Performance Score Trend</div>
        <div class="ds-card-bd"><div id="perfChart"></div></div>
      </div>
    </div>

    <div class="g2">
      <!-- Goal completion -->
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-flag-line" style="color:var(--color-warning);"></i> Goal Completion</div>
        <div class="ds-card-bd" style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
          <div id="goalChart" style="flex:0 0 160px;"></div>
          <div style="flex:1;min-width:160px;">
            <?php if ($goals['total'] > 0):
              $gRate = $goals['rate'];
            ?>
            <div style="font-size:30px;font-weight:900;color:var(--accent);"><?= $gRate !== null ? $gRate.'%' : '—' ?></div>
            <div style="font-size:14px;color:var(--text-secondary);margin-bottom:12px;">Completion rate</div>
            <?php foreach (['active'=>['var(--color-warning)','Active'], 'achieved'=>['var(--color-success)','Achieved'], 'dropped'=>['var(--text-secondary)','Dropped']] as $k=>[$col,$lbl]): ?>
            <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:15px;">
              <span style="color:<?= $col ?>;font-weight:700;"><?= $lbl ?></span>
              <span style="font-weight:800;"><?= $goals[$k] ?></span>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="bi-empty"><i class="ri-flag-line" style="font-size:32px;display:block;margin-bottom:8px;opacity:.3;"></i>No goals set yet</div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Achievement distribution -->
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-trophy-line" style="color:var(--color-warning);"></i> Achievement Distribution</div>
        <div class="ds-card-bd">
          <?php if (!empty($achieveJson) && json_decode($achieveJson)): ?>
          <div id="achieveChart"></div>
          <?php else: ?>
          <div class="bi-empty"><i class="ri-trophy-line" style="font-size:32px;display:block;margin-bottom:8px;opacity:.3;"></i>No achievements awarded yet</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Class attendance table -->
    <?php if (!empty($attByClass)): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-table-alt-line"></i> Attendance by Class (last 3 months)</div>
      <div style="overflow-x:auto;">
        <table class="bi-tbl">
          <thead><tr><th>Class</th><th>Total Records</th><th>Present</th><th>Absent</th><th>Late</th><th>Att. Rate</th></tr></thead>
          <tbody>
            <?php foreach ($attByClass as $r): ?>
            <tr>
              <td style="font-weight:700;"><?= esc($r['class_name']) ?></td>
              <td><?= (int) $r['total'] ?></td>
              <td style="color:var(--color-success);"><?= (int) $r['present'] ?></td>
              <td style="color:var(--color-danger);"><?= (int) $r['absent'] ?></td>
              <td style="color:var(--color-warning);"><?= (int) $r['late'] ?></td>
              <td><span class="rate <?= $pctClass((float)$r['rate']) ?>"><?= $r['rate'] !== null ? $r['rate'].'%' : '—' ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- ══════════════════════════════ FINANCIAL ═══════════════════════════════ -->
  <div id="tab-financial" class="bi-pane">

    <!-- KPI strip -->
    <div class="fin-kpis">
      <?php $cRate = $revSummary['billed'] > 0 ? round($revSummary['collected']/$revSummary['billed']*100,1) : 0; ?>
      <div class="fkp">
        <div class="fkp-val" style="color:var(--color-success);"><?= $money($revSummary['month']) ?></div>
        <div class="fkp-lbl">Revenue This Month</div>
      </div>
      <div class="fkp">
        <div class="fkp-val" style="color:var(--accent);"><?= $money($revSummary['collected']) ?></div>
        <div class="fkp-lbl">Total Collected</div>
      </div>
      <div class="fkp">
        <div class="fkp-val" style="color:var(--color-danger);"><?= $money($revSummary['outstanding']) ?></div>
        <div class="fkp-lbl">Total Outstanding</div>
      </div>
      <div class="fkp">
        <div class="fkp-val" style="color:var(--color-warning);"><?= $money($revSummary['overdue']) ?></div>
        <div class="fkp-lbl">Overdue</div>
      </div>
      <div class="fkp">
        <div class="fkp-val" style="color:var(--color-info);"><?= $cRate ?>%</div>
        <div class="fkp-lbl">Collection Rate</div>
      </div>
      <div class="fkp">
        <div class="fkp-val" style="color:var(--text-primary);"><?= $money($revSummary['billed']) ?></div>
        <div class="fkp-lbl">Total Billed</div>
      </div>
    </div>

    <!-- Monthly collections chart -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-bar-chart-2-line"></i> Monthly Collections (12 months)</div>
      <div class="ds-card-bd"><div id="revenueChart"></div></div>
    </div>

    <div class="g2">
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-pie-chart-2-line"></i> Revenue by Type</div>
        <div class="ds-card-bd"><div id="revTypeChart"></div></div>
      </div>
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-donut-chart-line"></i> Payment Status ($)</div>
        <div class="ds-card-bd"><div id="payStatusChart"></div></div>
      </div>
    </div>

    <!-- Top outstanding -->
    <?php if (!empty($topOutstanding)): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-error-warning-line" style="color:var(--color-danger);"></i> Top Outstanding Balances</div>
      <div style="overflow-x:auto;">
        <table class="bi-tbl">
          <thead><tr><th>Student</th><th>Open Invoices</th><th>Outstanding</th></tr></thead>
          <tbody>
            <?php foreach ($topOutstanding as $r): ?>
            <tr>
              <td><a href="<?= base_url('admin/students/view/'.$r['student_id']) ?>" style="color:var(--accent);font-weight:700;text-decoration:none;"><?= esc($r['student_name']) ?></a></td>
              <td><?= (int) $r['invoices'] ?></td>
              <td style="color:var(--color-danger);font-weight:800;"><?= $money($r['due']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- ══════════════════════════════ OPERATIONAL ═════════════════════════════ -->
  <div id="tab-ops" class="bi-pane">

    <div class="g2">
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-user-add-line"></i> New Enrollments (12 months)</div>
        <div class="ds-card-bd"><div id="enrollChart"></div></div>
      </div>
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-equalizer-line"></i> Class Utilization (fill %)</div>
        <div class="ds-card-bd"><div id="classUtilChart"></div></div>
      </div>
    </div>

    <!-- Teacher workload -->
    <?php if (!empty($teacherWork)): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-user-star-line"></i> Teacher Workload</div>
      <div style="overflow-x:auto;">
        <table class="bi-tbl">
          <thead><tr><th>Teacher</th><th>Active Classes</th><th>Students</th><th>Avg. Score</th></tr></thead>
          <tbody>
            <?php foreach ($teacherWork as $t): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <?php $av = $t['avatar'] ?? ''; ?>
                  <div style="width:32px;height:32px;border-radius:50%;background:var(--ic-purple);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:800;flex-shrink:0;">
                    <?php if ($av && file_exists(FCPATH . $av)): ?><img src="<?= base_url($av) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt=""><?php else: ?><?= strtoupper(substr($t['name'],0,1)) ?><?php endif; ?>
                  </div>
                  <span style="font-weight:700;"><?= esc($t['name']) ?></span>
                </div>
              </td>
              <td><?= (int) $t['classes'] ?></td>
              <td><?= (int) $t['students'] ?></td>
              <td><?= $t['avg_score'] !== null ? '<span class="rate '.$pctClass($t['avg_score']).'">'.$t['avg_score'].'%</span>' : '<span style="color:var(--text-secondary);">—</span>' ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <!-- Events & participation -->
    <?php if (!empty($events)): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-mic-2-line"></i> Event Participation</div>
      <div style="overflow-x:auto;">
        <table class="bi-tbl">
          <thead><tr><th>Event</th><th>Date</th><th>Type</th><th>Performers</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($events as $ev): ?>
            <tr>
              <td style="font-weight:700;"><?= esc($ev['name']) ?></td>
              <td><?= !empty($ev['event_date']) ? date('M j, Y', strtotime($ev['event_date'])) : '—' ?></td>
              <td style="text-transform:capitalize;"><?= esc(str_replace('_',' ',$ev['type'] ?? '')) ?></td>
              <td><?= (int) $ev['performers'] ?></td>
              <td><span style="font-size:13px;font-weight:800;padding:2px 9px;border-radius:7px;background:<?= $ev['status']==='open'?'var(--ic-green)':($ev['status']==='completed'?'var(--ic-blue)':'var(--hover-surface)') ?>;color:<?= $ev['status']==='open'?'var(--color-success)':($ev['status']==='completed'?'var(--color-info)':'var(--text-secondary)') ?>;"><?= ucfirst($ev['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>

</div><!-- .bi -->

<script>
// ── Tab switching ──────────────────────────────────────────────────────────
function biTab(id) {
  document.querySelectorAll('.bi-tab').forEach((t,i) => t.classList.toggle('on', ['exec','academic','financial','ops'][i] === id));
  document.querySelectorAll('.bi-pane').forEach(p => p.classList.remove('on'));
  const el = document.getElementById('tab-' + id);
  if (el) { el.classList.add('on'); initCharts(id); }
}

// ── Chart state ───────────────────────────────────────────────────────────
const rendered = {};
function mk(sel, opts) {
  const el = document.querySelector(sel);
  if (!el || rendered[sel]) return;
  rendered[sel] = true;
  new ApexCharts(el, opts).render();
}

const PURPLE  = '#0ea5e9';
const PURPLE2 = '#38bdf8';
const GREEN   = '#059669';
const RED     = '#ef4444';
const AMBER   = '#d97706';
const BLUE    = '#0284c7';
const TEAL    = '#0891b2';
const GRAY    = '#94a3b8';

const baseOpts = {
  chart: { toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent' },
  grid:  { borderColor: '#e5e8f2', strokeDashArray: 4 },
  tooltip: { theme: 'light' },
};

// ── Academic charts ────────────────────────────────────────────────────────
const attData  = <?= $attTrendJson ?>;
const perfData = <?= $perfTrendJson ?>;
const achieve  = <?= $achieveJson ?>;
const goals    = <?php echo json_encode(['active'=>$goals['active'],'achieved'=>$goals['achieved'],'dropped'=>$goals['dropped']]) ?>;

function initAcademic() {
  // Attendance trend
  mk('#attChart', { ...baseOpts,
    chart:  { ...baseOpts.chart, type: 'area', height: 250 },
    series: [{ name: 'Attendance %', data: attData.map(d => d.value) }],
    xaxis:  { categories: attData.map(d => d.label), labels: { style: { fontSize: '11px' } } },
    yaxis:  { min: 0, max: 100, labels: { formatter: v => v + '%' } },
    colors: [PURPLE],
    fill:   { type: 'gradient', gradient: { opacityFrom: .4, opacityTo: .05 } },
    stroke: { curve: 'smooth', width: 2.5 },
    dataLabels: { enabled: false },
  });

  // Performance trend
  const perfValues = perfData.map(d => d.avg);
  if (perfValues.some(v => v !== null)) {
    mk('#perfChart', { ...baseOpts,
      chart:  { ...baseOpts.chart, type: 'line', height: 250 },
      series: [{ name: 'Avg Score %', data: perfValues }],
      xaxis:  { categories: perfData.map(d => d.label), labels: { style: { fontSize: '11px' } } },
      yaxis:  { min: 0, max: 100, labels: { formatter: v => v + '%' } },
      colors: [TEAL],
      stroke: { curve: 'smooth', width: 3 },
      markers: { size: 4 },
      dataLabels: { enabled: false },
    });
  } else {
    const el = document.querySelector('#perfChart');
    if (el) el.innerHTML = '<div style="padding:40px;text-align:center;color:#94a3b8;font-size:15px;">No performance reviews recorded yet</div>';
  }

  // Goal donut
  if (goals.active + goals.achieved + goals.dropped > 0) {
    mk('#goalChart', { ...baseOpts,
      chart:  { ...baseOpts.chart, type: 'donut', height: 160 },
      series: [goals.active, goals.achieved, goals.dropped],
      labels: ['Active', 'Achieved', 'Dropped'],
      colors: [AMBER, GREEN, GRAY],
      legend: { show: false },
      plotOptions: { pie: { donut: { size: '60%' } } },
      dataLabels: { enabled: false },
    });
  }

  // Achievement horizontal bar
  if (achieve.length) {
    mk('#achieveChart', { ...baseOpts,
      chart:  { ...baseOpts.chart, type: 'bar', height: Math.max(140, achieve.length * 36) },
      series: [{ name: 'Awarded', data: achieve.map(a => a.cnt) }],
      xaxis:  { categories: achieve.map(a => a.title), labels: { style: { fontSize: '11px' } } },
      colors: [PURPLE],
      plotOptions: { bar: { horizontal: true, borderRadius: 5, dataLabels: { position: 'top' } } },
      dataLabels: { enabled: true, offsetX: 6, style: { fontSize: '11px', colors: ['#374151'] } },
    });
  }
}

// ── Financial charts ───────────────────────────────────────────────────────
const monthlyColl = <?= $monthlyCollJson ?>;
const revByType   = <?= $revByTypeJson ?>;
const revSummary  = <?php echo json_encode(['collected'=>$revSummary['collected'],'outstanding'=>$revSummary['outstanding'],'overdue'=>$revSummary['overdue']]) ?>;

function initFinancial() {
  mk('#revenueChart', { ...baseOpts,
    chart:  { ...baseOpts.chart, type: 'area', height: 280 },
    series: [{ name: 'Collected ($)', data: monthlyColl.map(d => parseFloat(d.value.toFixed(2))) }],
    xaxis:  { categories: monthlyColl.map(d => d.label), labels: { style: { fontSize: '11px' } } },
    yaxis:  { labels: { formatter: v => '$' + (v >= 1000 ? (v/1000).toFixed(1) + 'k' : v) } },
    colors: [GREEN],
    fill:   { type: 'gradient', gradient: { opacityFrom: .45, opacityTo: .05 } },
    stroke: { curve: 'smooth', width: 2.5 },
    dataLabels: { enabled: false },
  });

  const typeLabels = revByType.map(r => { const m = {class_fee:'Class Fees',cc_fee:'Costume/CC',product:'School Resources',other:'Other'}; return m[r.invoice_type] || r.invoice_type; });
  if (revByType.length) {
    mk('#revTypeChart', { ...baseOpts,
      chart:  { ...baseOpts.chart, type: 'donut', height: 300 },
      series: revByType.map(r => parseFloat(parseFloat(r.collected).toFixed(2))),
      labels: typeLabels,
      colors: [PURPLE, BLUE, AMBER, TEAL, RED],
      plotOptions: { pie: { donut: { size: '58%', labels: { show: true, total: { show: true, label: 'Billed', formatter: w => '$' + Math.round(w.globals.seriesTotals.reduce((a,b)=>a+b,0)).toLocaleString() } } } } },
      dataLabels: { enabled: true, formatter: (v,o) => o.w.config.labels[o.seriesIndex] + ' ' + Math.round(v) + '%' },
    });
  }

  mk('#payStatusChart', { ...baseOpts,
    chart:  { ...baseOpts.chart, type: 'donut', height: 300 },
    series: [revSummary.collected, revSummary.outstanding, revSummary.overdue].map(v => parseFloat(parseFloat(v).toFixed(2))),
    labels: ['Collected', 'Outstanding', 'Overdue'],
    colors: [GREEN, AMBER, RED],
    plotOptions: { pie: { donut: { size: '58%' } } },
    dataLabels: { enabled: false },
    legend: { position: 'bottom', fontSize: '12px' },
  });
}

// ── Operational charts ─────────────────────────────────────────────────────
const enrollData   = <?= $enrollJson ?>;
const classUtilData= <?= $classUtilJson ?>;

function initOps() {
  mk('#enrollChart', { ...baseOpts,
    chart:  { ...baseOpts.chart, type: 'bar', height: 260 },
    series: [{ name: 'New Enrollments', data: enrollData.map(d => d.value) }],
    xaxis:  { categories: enrollData.map(d => d.label), labels: { style: { fontSize: '11px' } } },
    colors: [BLUE],
    plotOptions: { bar: { borderRadius: 5, columnWidth: '60%' } },
    dataLabels: { enabled: false },
  });

  const utilNames = classUtilData.map(c => c.name.length > 16 ? c.name.slice(0,15)+'…' : c.name);
  const fillVals  = classUtilData.map(c => c.fill_pct !== null ? parseFloat(c.fill_pct) : 0);
  if (classUtilData.length) {
    mk('#classUtilChart', { ...baseOpts,
      chart:  { ...baseOpts.chart, type: 'bar', height: Math.max(220, classUtilData.length * 34) },
      series: [{ name: 'Fill %', data: fillVals }],
      xaxis:  { categories: utilNames, labels: { style: { fontSize: '11px' } } },
      yaxis:  { min: 0, max: 100, labels: { formatter: v => v + '%' } },
      colors: [TEAL],
      plotOptions: { bar: { horizontal: true, borderRadius: 4, dataLabels: { position: 'top' } } },
      dataLabels: { enabled: true, offsetX: 6, formatter: v => v + '%', style: { fontSize: '11px', colors: ['#374151'] } },
    });
  }
}

// ── Init on load ───────────────────────────────────────────────────────────
const tabInits = { exec: () => {}, academic: initAcademic, financial: initFinancial, ops: initOps };
document.addEventListener('DOMContentLoaded', () => tabInits.exec());
function initCharts(id) { if (tabInits[id]) tabInits[id](); }
</script>
<?= $this->endSection() ?>
