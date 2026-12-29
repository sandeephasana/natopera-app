<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:18px;}
.card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px;}
@media(max-width:700px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border-radius:16px;border:1px solid #e5e7eb;padding:16px;text-align:center;box-shadow:0 4px 12px rgba(17, 24, 39,0.03);transition:transform 0.2s;}
.kpi:hover{transform:translateY(-2px);}
.kpi-val{font-size:26px;font-weight:900;line-height:1.2;}
.kpi-lbl{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;margin-top:4px;}

/* Attendance Header */
.attendance-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 22px;
}
.attendance-header-info {
  display: flex;
  flex-direction: column;
}
.class-title {
  font-size: 26px;
  font-weight: 900;
  color: #111111;
  margin: 0 0 4px;
}
.class-meta {
  font-size: 15px;
  color: #000;
  margin: 0;
}
.date-filter-form {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #fff;
  border: 1px solid #e5e7eb;
  padding: 6px 14px;
  border-radius: 12px;
  box-shadow: 0 2px 10px rgba(17, 24, 39,.02);
}
.date-filter-label {
  font-size: 14px;
  font-weight: 700;
  color: #000;
  margin: 0;
}
.date-filter-input {
  border: none;
  font-size: 15px;
  font-weight: 700;
  color: #111111;
  outline: none;
  background: transparent;
  font-family: inherit;
  cursor: pointer;
}

/* Roster list */
.roster-row{display:grid;grid-template-columns:40px 1fr auto auto;align-items:center;gap:14px;padding:11px 20px;border-bottom:1px solid #f5f6f8;transition:background .12s;}
.roster-row:hover{background:#f6f9fc;}
.roster-row:last-child{border-bottom:none;}
.av{width:34px;height:34px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg,#e0f2fe,#7dd3fc);display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:800;color:#0369a1;}
.av img{width:100%;height:100%;object-fit:cover;}
.sbt{padding:5px 10px;border-radius:8px;font-size:13px;font-weight:800;border:2px solid transparent;cursor:pointer;transition:all .15s;background:#f3f4f6;color:#000;}
.sbt.active-present{background:#d1fae5;color:#065f46;border-color:#6ee7b7;}
.sbt.active-absent{background:#fee2e2;color:#b91c1c;border-color:#fca5a5;}
.sbt.active-late{background:#fef3c7;color:#92400e;border-color:#fde68a;}
.sbt.active-excused{background:#dbeafe;color:#1e40af;border-color:#93c5fd;}

.roster-row input[type="text"] {
  border: 1.5px solid #e5e7eb;
  border-radius: 8px;
  padding: 7px 10px;
  font-size: 13.5px;
  font-family: inherit;
  outline: none;
  background: #fafafa;
  transition: border-color .15s, background-color .15s;
}
.roster-row input[type="text"]:focus {
  border-color: #0ea5e9;
  background: #fff;
}

/* Past records panel */
.past-records-card {
  background: #fff;
  border-radius: 20px;
  border: 1px solid #e5e7eb;
  padding: 16px;
  position: sticky;
  top: 20px;
  box-shadow: 0 2px 12px rgba(17, 24, 39,.05);
}
.past-records-title {
  font-size: 13px;
  font-weight: 800;
  color: #000;
  text-transform: uppercase;
  letter-spacing: .8px;
  margin-bottom: 12px;
}
.dates-list {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.date-chip {
  display: block;
  padding: 8px 12px;
  border-radius: 9px;
  font-size: 14px;
  font-weight: 700;
  color: #374151;
  text-decoration: none;
  transition: all .12s;
}
.date-chip:hover {
  background: #e0f2fe;
  color:#0369a1;
}
.date-chip.active {
  background: #111111;
  color: #fff;
}
.date-chip .chip-day {
  margin-right: 4px;
}
.date-chip .chip-month {
  color: inherit;
}
.date-chip .chip-count {
  float: right;
  font-size: 12px;
  opacity: .7;
}

/* Monthly Records Layouts */
.rep-table-desktop {
  display: block;
  overflow-x: auto;
}
.rep-list-mobile {
  display: none;
}
.rep-table{width:100%;border-collapse:collapse;}
.rep-table th{font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:10px 16px;border-bottom:1px solid #f1f2f4;text-align:left;}
.rep-table td{padding:11px 16px;border-bottom:1px solid #f5f6f8;font-size:14px;color:#374151;}
.rep-table tr:last-child td{border-bottom:none;}
.rep-table tr:hover td{background:#f6f9fc;}
.badge{display:inline-block;border-radius:6px;padding:2px 8px;font-size:12.5px;font-weight:700;}

@media (max-width: 768px) {
  .wrapper,
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
  .att-grid {
    display: flex !important;
    flex-direction: column !important;
  }
  .att-grid > div:nth-child(2) {
    order: -1 !important;
    margin-bottom: 8px;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 0 !important;
  }
  .page-container {
    padding: 0 !important;
  }
  .pg {
    padding: 16px 12px 40px;
  }
  .card-body {
    padding: 16px 14px;
  }
  .attendance-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  .date-filter-form {
    width: 100%;
    box-sizing: border-box;
    justify-content: space-between;
  }
  
  .roster-row {
    grid-template-columns: 40px 1fr !important;
    gap: 8px 12px !important;
    padding: 12px 14px !important;
  }
  .roster-row > div:nth-child(3) {
    grid-column: 1 / span 2;
    width: 100%;
    margin-top: 4px;
    display: flex;
    gap: 4px;
    flex-wrap: nowrap !important;
  }
  .roster-row > div:nth-child(3) .sbt {
    flex: 1;
    text-align: center;
    padding: 6px 2px !important;
    font-size: 12.5px !important;
  }
  .roster-row > input[type="text"] {
    grid-column: 1 / span 2;
    width: 100% !important;
  }
  
  .card-hd {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px !important;
  }
  .card-hd > div[style*="margin-left:auto"] {
    margin-left: 0 !important;
    width: 100% !important;
    display: grid !important;
    grid-template-columns: 1fr 1fr;
    gap: 6px !important;
  }
  .card-hd > div[style*="margin-left:auto"] button {
    flex: 1;
    text-align: center;
    font-size: 13px !important;
    padding: 6px 4px !important;
    border-radius: 8px !important;
  }

  /* Past records timeline horizontal scroll on mobile */
  .past-records-card {
    position: static !important;
    margin-bottom: 16px;
    padding: 12px 14px !important;
  }
  .dates-list {
    flex-direction: row !important;
    overflow-x: auto !important;
    padding: 4px 2px !important;
    gap: 8px !important;
    -webkit-overflow-scrolling: touch;
  }
  .dates-list::-webkit-scrollbar {
    display: none;
  }
  .date-chip {
    flex: 0 0 54px !important;
    height: 62px !important;
    padding: 6px 4px !important;
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    border: 1.5px solid #e5e7eb !important;
    background: #fafafa !important;
    border-radius: 12px !important;
    box-sizing: border-box !important;
  }
  .date-chip.active {
    border-color: #0ea5e9 !important;
    background: #0284c7 !important;
    color: #fff !important;
  }
  .date-chip:not(.active):hover {
    background: #e0f2fe !important;
    border-color: #7dd3fc !important;
  }
  .date-chip .chip-day {
    font-size: 17px !important;
    font-weight: 900 !important;
    line-height: 1.1 !important;
  }
  .date-chip .chip-month {
    font-size: 11px !important;
    text-transform: uppercase !important;
    font-weight: 700 !important;
    opacity: 0.8 !important;
    margin-top: 1px !important;
  }
  .date-chip .chip-count {
    float: none !important;
    font-size: 11px !important;
    background: rgba(14, 165, 233, 0.1) !important;
    color:#0369a1 !important;
    border-radius: 4px !important;
    padding: 1px 4px !important;
    margin-top: 3px !important;
    font-weight: 800 !important;
  }
  .date-chip.active .chip-count {
    background: rgba(255, 255, 255, 0.2) !important;
    color: #fff !important;
  }

  /* Monthly Records List Layout on mobile */
  .rep-table-desktop {
    display: none;
  }
  .rep-list-mobile {
    display: block;
    padding: 8px 14px;
  }
  .rep-mobile-item {
    background: #fafafa;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 12px;
    margin-bottom: 10px;
  }
  .rep-mobile-item:last-child {
    margin-bottom: 0;
  }
  .rep-mobile-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
  }
  .rep-mobile-date {
    font-size: 15px;
    font-weight: 800;
    color: #111111;
  }
  .rep-mobile-student {
    margin-bottom: 6px;
  }
  .rep-mobile-name {
    font-size: 15px;
    font-weight: 700;
    color: #374151;
  }
  .rep-mobile-uid {
    font-size: 13px;
    color: #000;
  }
  .rep-mobile-note {
    font-size: 13.5px;
    color: #000;
    background: #fff;
    padding: 6px 10px;
    border-radius: 8px;
    border: 1px solid #f1f2f4;
    margin-bottom: 8px;
  }
  .rep-mobile-actions {
    display: flex;
    justify-content: flex-end;
  }
  .btn-delete-mobile {
    background: #fee2e2;
    color: #b91c1c;
    border: none;
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
  }
}
</style>

<div class="pg">
  <!-- Header -->
  <div class="attendance-header">
    <div class="attendance-header-info">
      <a href="<?= base_url('admin/school-attendance') ?>" class="back-link" style="margin-bottom: 6px;">
        <i class="ri-arrow-left-line"></i> All Classes
      </a>
      <h2 class="class-title"><?= esc($class['name']) ?></h2>
      <p class="class-meta">
        <?= esc($class['teacher_name'] ?? '') ?> · <?= esc($class['location_name'] ?? '') ?> · <?= date('F Y', mktime(0,0,0,$month,1,$year)) ?>
      </p>
    </div>
    <form method="GET" class="date-filter-form">
      <label class="date-filter-label">Date:</label>
      <input type="date" name="date" class="date-filter-input" value="<?= esc($date) ?>" max="<?= date('Y-m-d') ?>"
             onchange="this.form.submit()">
    </form>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:6px;">
      <i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <!-- Month stats -->
  <div class="kpi-row">
    <?php $pct = \App\Services\MetricRules::attendanceRate((int) $stats['present'], (int) $stats['late'], (int) $stats['absent'], (int) $stats['excused'], 0); /* MetricRules; null = nothing counted */ ?>
    <div class="ds-kpi">
      <div class="kpi-val" style="color:#0369a1;"><?= $stats['days_marked'] ?></div>
      <div class="kpi-lbl">Days Marked</div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-val" style="color:#059669;"><?= $stats['present'] ?></div>
      <div class="kpi-lbl">Present</div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-val" style="color:#ef4444;"><?= $stats['absent'] ?></div>
      <div class="kpi-lbl">Absent</div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-val" style="color:<?= $pct===null||$pct>=75?'#059669':'#ef4444' ?>;"><?= $pct===null ? '—' : (int) $pct . '%' ?></div>
      <div class="kpi-lbl">Rate</div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 190px;gap:18px;" class="att-grid">

    <!-- Mark attendance form -->
    <div>
      <form method="POST" action="<?= base_url('admin/school-attendance/save') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="class_id" value="<?= $class['id'] ?>">
        <input type="hidden" name="date"     value="<?= esc($date) ?>">

        <div class="ds-card">
          <div class="ds-card-hd">
            <i class="ri-group-line" style="color:#0369a1;"></i>
            <span style="font-size:16px;font-weight:800;color:#111111;">
              Mark — <?= date('D, d M Y', strtotime($date)) ?>
            </span>
            <div style="margin-left:auto;display:flex;gap:5px;flex-wrap:wrap;">
              <?php foreach(['present','absent','late','excused'] as $s): ?>
              <button type="button" onclick="markAll('<?= $s ?>')"
                      style="padding:4px 10px;border-radius:7px;font-size:12px;font-weight:700;border:none;cursor:pointer;background:<?= ['present'=>'#d1fae5','absent'=>'#fee2e2','late'=>'#fef3c7','excused'=>'#dbeafe'][$s] ?>;color:<?= ['present'=>'#065f46','absent'=>'#b91c1c','late'=>'#92400e','excused'=>'#1e40af'][$s] ?>;">
                All <?= ucfirst($s) ?>
              </button>
              <?php endforeach; ?>
            </div>
          </div>

          <?php if(empty($roster)): ?>
            <div style="padding:36px;text-align:center;color:#000;font-size:15px;">No enrolled students.</div>
          <?php else: ?>
            <?php foreach($roster as $s): ?>
            <div class="roster-row">
              <div class="av">
                <?php $av=$s['avatar']??''; ?>
                <?php if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" alt="">
                <?php else: ?><?= strtoupper(substr($s['student_name'],0,1)) ?><?php endif; ?>
              </div>
              <div>
                <div style="font-size:15px;font-weight:700;color:#111111;"><?= esc($s['student_name']) ?></div>
                <?php if(!empty($s['uid'])): ?><div style="font-size:13px;color:#000;"><?= esc($s['uid']) ?></div><?php endif; ?>
                <input type="hidden" name="enrollment_id[<?= $s['student_id'] ?>]" value="<?= $s['enrollment_id'] ?>">
              </div>
              <div style="display:flex;gap:4px;flex-wrap:wrap;" id="btns-<?= $s['student_id'] ?>">
                <?php $cur=$s['att_status']??'present'; ?>
                <?php foreach(['present','absent','late','excused'] as $st): ?>
                <button type="button" class="sbt <?= $cur===$st?'active-'.$st:'' ?>"
                        onclick="setStatus(<?= $s['student_id'] ?>,'<?= $st ?>')"
                        data-status="<?= $st ?>"><?= ucfirst($st) ?></button>
                <?php endforeach; ?>
                <input type="hidden" name="status[<?= $s['student_id'] ?>]" id="status-<?= $s['student_id'] ?>" value="<?= esc($cur) ?>">
              </div>
              <input type="text" name="note[<?= $s['student_id'] ?>]"
                     value="<?= esc($s['att_note']??'') ?>" placeholder="Note…">
            </div>
            <?php endforeach; ?>
            <div style="padding:14px 20px;border-top:1px solid #f1f2f4;display:flex;justify-content:flex-end;">
              <button type="submit" style="display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:12px;padding:10px 24px;font-size:15px;font-weight:800;cursor:pointer;box-shadow: 0 4px 14px rgba(17,17,17,.25);">
                <i class="ri-save-line"></i> Save Attendance
              </button>
            </div>
          <?php endif; ?>
        </div>
      </form>

      <!-- Monthly report card -->
      <?php if(!empty($report)): ?>
      <div class="ds-card">
        <div class="ds-card-hd">
          <i class="ri-list-check" style="color:#0369a1;"></i>
          <span style="font-size:16px;font-weight:800;color:#111111;">Monthly Records — <?= date('F Y', mktime(0,0,0,$month,1,$year)) ?></span>
        </div>
        
        <!-- Desktop table view -->
        <div class="rep-table-desktop">
          <table class="rep-table">
            <thead><tr><th>Date</th><th>Student</th><th>Status</th><th>Note</th><th></th></tr></thead>
            <tbody>
              <?php foreach($report as $r): ?>
              <tr>
                <td style="font-weight:700;color:#111111;"><?= date('d M Y', strtotime($r['attended_date'])) ?></td>
                <td>
                  <div style="font-weight:700;"><?= esc($r['student_name']) ?></div>
                  <?php if(!empty($r['uid'])): ?><div style="font-size:13px;color:#000;"><?= esc($r['uid']) ?></div><?php endif; ?>
                </td>
                <td><span class="ds-badge ds-badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                <td style="color:#000;"><?= esc($r['note'] ?? '—') ?></td>
                <td>
                  <form method="POST" action="<?= base_url('admin/school-attendance/delete/'.($r['id']??0)) ?>" style="margin:0;"
                        onsubmit="return confirm('Delete this record?')">
                    <?= csrf_field() ?>
                    <button type="submit" style="background:#fee2e2;color:#b91c1c;border:none;border-radius:7px;padding:4px 9px;font-size:13px;cursor:pointer;">
                      <i class="ri-delete-bin-line"></i>
                    </button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Mobile list view -->
        <div class="rep-list-mobile">
          <?php foreach($report as $r): ?>
          <div class="rep-mobile-item">
            <div class="rep-mobile-row">
              <span class="rep-mobile-date"><?= date('d M Y', strtotime($r['attended_date'])) ?></span>
              <span class="ds-badge ds-badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span>
            </div>
            <div class="rep-mobile-student">
              <div class="rep-mobile-name"><?= esc($r['student_name']) ?></div>
              <?php if(!empty($r['uid'])): ?><div class="rep-mobile-uid">ID: <?= esc($r['uid']) ?></div><?php endif; ?>
            </div>
            <?php if(!empty($r['note'])): ?>
              <div class="rep-mobile-note">Note: <?= esc($r['note']) ?></div>
            <?php endif; ?>
            <div class="rep-mobile-actions">
              <form method="POST" action="<?= base_url('admin/school-attendance/delete/'.($r['id']??0)) ?>" style="margin:0;"
                    onsubmit="return confirm('Delete this record?')">
                <?= csrf_field() ?>
                <button type="submit" class="btn-delete-mobile">
                  <i class="ri-delete-bin-line"></i> Delete
                </button>
              </form>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

      </div>
      <?php endif; ?>
    </div>

    <!-- Past dates -->
    <div>
      <div class="past-records-card">
        <div class="past-records-title">Past Records</div>
        <?php if(empty($dates)): ?>
          <p style="font-size:14px;color:#000;">No records yet</p>
        <?php else: ?>
          <div class="dates-list">
            <?php foreach($dates as $d): ?>
            <a href="?date=<?= $d['attended_date'] ?>"
               class="date-chip <?= $d['attended_date']===$date?'active':'' ?>">
              <span class="chip-day"><?= date('d', strtotime($d['attended_date'])) ?></span>
              <span class="chip-month"><?= date('M', strtotime($d['attended_date'])) ?></span>
              <span class="chip-count"><?= $d['count'] ?></span>
            </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<script>
function setStatus(id,status){
  document.getElementById('status-'+id).value=status;
  document.getElementById('btns-'+id).querySelectorAll('.sbt').forEach(b=>{
    b.className='sbt'+(b.dataset.status===status?' active-'+status:'');
  });
}
function markAll(status){
  document.querySelectorAll('[id^="status-"]').forEach(inp=>{
    setStatus(inp.id.replace('status-',''),status);
  });
}
</script>
<?= $this->endSection() ?>
