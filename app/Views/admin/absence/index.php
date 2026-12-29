<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;color:var(--text-primary);}
.kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:22px;}
@media(max-width:900px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:var(--bg-card);border-radius:16px;border:1px solid var(--border-color);padding:16px 18px;position:relative;overflow:hidden;box-shadow:var(--shadow-card);transition:transform 0.2s;color:var(--text-primary);}
.kpi:hover{transform:translateY(-2px);}
.kpi-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:19px;margin-bottom:10px;}
.kpi-val{font-size:26px;font-weight:900;line-height:1;margin-bottom:4px;}
.kpi-lbl{font-size:12.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.8px;}

.section-card{background:var(--bg-card);border-radius:20px;border:1px solid var(--border-color);box-shadow:var(--shadow-card);overflow:hidden;margin-bottom:18px;color:var(--text-primary);}
.section-hd{padding:14px 20px;border-bottom:1px solid var(--border-2);display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.section-hd-title{font-size:16px;font-weight:800;color:var(--text-primary);margin:0;}

.student-row{display:flex;align-items:center;gap:14px;padding:13px 20px;border-bottom:1px solid var(--border-2);transition:background .12s;}
.student-row:last-child{border-bottom:none;}
.student-row:hover{background:var(--bg-hover);}
.av{width:36px;height:36px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg,#e0f2fe,#7dd3fc);display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:800;color:#0369a1;flex-shrink:0;}
.av img{width:100%;height:100%;object-fit:cover;}
.info-area {
  flex: 1;
  min-width: 120px;
}
.sname{font-size:15px;font-weight:700;color:var(--text-primary);}
.smeta{font-size:13px;color:var(--text-secondary);margin-top:1px;}


.parent-info {
  font-size: 13px;
  color: var(--text-secondary);
  min-width: 140px;
}
.parent-info div {
  margin-bottom: 2px;
}

.action-btns {
  display: flex;
  gap: 5px;
}

.att-bar{height:5px;border-radius:99px;background:var(--bg-card-2);overflow:hidden;width:80px;display:inline-block;vertical-align:middle;margin-right:6px;}
.att-fill{height:100%;border-radius:99px;}

.notify-btn{display:inline-flex;align-items:center;gap:4px;padding:6px 12px;border-radius:8px;font-size:13px;font-weight:700;border:none;cursor:pointer;background:var(--ic-purple);color:var(--accent-text);transition:background .15s;}
.notify-btn:hover{background:var(--bg-hover);}
.view-btn{display:inline-flex;align-items:center;gap:4px;padding:6px 12px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;background:var(--bg-card-2);color:var(--text-body);}

/* Filters styling */
.header-area {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 22px;
}
.filter-form {
  display: flex;
  gap: 8px;
  align-items: center;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  padding: 6px 12px;
  border-radius: 12px;
  box-shadow: var(--shadow-card);
}
.filter-input {
  border: none;
  font-size: 14px;
  font-weight: 700;
  color: var(--text-primary);
  outline: none;
  background: transparent;
  font-family: inherit;
  cursor: pointer;
}
.filter-label {
  font-size: 14px;
  font-weight: 700;
  color: var(--text-secondary);
  margin: 0;
}

/* Monthly Table Layouts */
.monthly-desktop {
  display: block;
  overflow-x: auto;
}
.monthly-mobile {
  display: none;
}

/* Notify modal */
.np-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;}
.np-overlay.open{display:flex;}
.np-modal{background:var(--bg-card);border-radius:22px;padding:28px 30px;width:100%;max-width:460px;box-shadow:var(--shadow-modal);position:relative;color:var(--text-primary);}
.np-modal-title{font-size:19px;font-weight:900;color:var(--text-primary);margin:0 0 16px;}
label{display:block;font-size:13.5px;font-weight:700;color:var(--text-body);margin-bottom:5px;}
select,textarea{width:100%;padding:9px 12px;border:1.5px solid var(--border-field);border-radius:10px;font-size:15px;font-family:inherit;outline:none;box-sizing:border-box;background:var(--bg-field);color:var(--text-primary);}
select:focus,textarea:focus{border-color:var(--border-focus);}
textarea{resize:vertical;min-height:90px;}
.mb{margin-bottom:14px;}

@media (max-width: 768px) {
  .wrapper,
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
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
  .header-area {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  .filter-form {
    width: 100%;
    box-sizing: border-box;
    justify-content: space-between;
  }
  
  /* Stacking student-row elements on mobile */
  .student-row {
    grid-template-columns: 40px 1fr auto !important;
    display: grid !important;
    gap: 8px 12px !important;
    padding: 12px 14px !important;
    width: 100%;
    box-sizing: border-box;
  }
  .student-row > span[class^="badge-"] {
    grid-column: 3;
    justify-self: end;
  }
  .student-row > .parent-info {
    grid-column: 1 / span 3;
    background: var(--bg-card-2);
    border: 1px solid var(--border-2);
    border-radius: 10px;
    padding: 8px 10px;
    width: 100%;
    box-sizing: border-box;
  }
  .student-row > .action-btns {
    grid-column: 1 / span 3;
    width: 100%;
    display: flex;
    gap: 6px;
  }
  .student-row > .action-btns button,
  .student-row > .action-btns a {
    flex: 1;
    justify-content: center;
    padding: 8px !important;
  }

  /* Monthly Summary list on mobile */
  .monthly-desktop {
    display: none;
  }
  .monthly-mobile {
    display: block;
    padding: 8px 14px;
  }
  .monthly-mobile-item {
    background: var(--bg-card-2);
    border: 1px solid var(--border-color);
    border-radius: 12px;
    padding: 12px;
    margin-bottom: 10px;
  }
  .monthly-mobile-item:last-child {
    margin-bottom: 0;
  }
  .monthly-mobile-hd {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
  }
  .monthly-mobile-name {
    font-size: 15px;
    font-weight: 700;
    color: var(--text-primary);
  }
  .monthly-mobile-uid {
    font-size: 13px;
    color: var(--text-secondary);
  }
  .monthly-mobile-parent {
    font-size: 13.5px;
    color: var(--text-secondary);
    margin-bottom: 8px;
    background: var(--bg-card);
    padding: 6px 10px;
    border-radius: 8px;
    border: 1px solid var(--border-2);
  }
  .monthly-mobile-stats {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 14px;
    margin-bottom: 8px;
    background: var(--bg-card);
    padding: 6px 12px;
    border-radius: 8px;
    border: 1px solid var(--border-2);
  }
  .monthly-mobile-actions {
    display: flex;
    gap: 6px;
  }
  .monthly-mobile-actions button,
  .monthly-mobile-actions a {
    flex: 1;
    justify-content: center;
    padding: 8px !important;
  }
}
</style>

<div class="pg">
  <!-- Header + filters -->
  <div class="header-area">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:var(--text-primary);margin:0 0 3px;">Absence Tracker</h2>
      <p style="font-size:15px;color:var(--text-secondary);margin:0;">Track missing students and contact parents</p>
    </div>
    <form method="GET" class="filter-form">
      <label class="filter-label">Date:</label>
      <input type="date" name="date" class="filter-input" value="<?= esc($date) ?>" max="<?= date('Y-m-d') ?>"
             onchange="this.form.submit()">
      <input type="month" name="m" class="filter-input" value="<?= $year.'-'.str_pad($month,2,'0',STR_PAD_LEFT) ?>"
             onchange="this.form.submit()">
    </form>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:var(--bg-success);border:1px solid var(--border-color);border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:var(--text-success);display:flex;align-items:center;gap:6px;">
      <i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <!-- KPIs -->
  <div class="kpi-row">
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:var(--bg-danger);color:var(--text-danger);"><i class="ri-user-unfollow-line"></i></div>
      <div class="kpi-val" style="color:var(--text-danger);"><?= count($absentToday) ?></div>
      <div class="kpi-lbl">Absent Today</div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:var(--bg-warning);color:var(--text-warning);"><i class="ri-repeat-line"></i></div>
      <div class="kpi-val" style="color:var(--text-warning);"><?= count($consecutive) ?></div>
      <div class="kpi-lbl">Consecutive (3+ days)</div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:var(--bg-danger);color:var(--text-danger);"><i class="ri-alert-line"></i></div>
      <div class="kpi-val" style="color:var(--text-danger);"><?= count($atRisk) ?></div>
      <div class="kpi-lbl">At-Risk (&lt;75%)</div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:var(--ic-purple);color:var(--accent-text);"><i class="ri-calendar-close-line"></i></div>
      <div class="kpi-val" style="color:var(--accent-text);"><?= count($monthly) ?></div>
      <div class="kpi-lbl">With Absences (<?= date('M', mktime(0,0,0,$month)) ?>)</div>
    </div>
  </div>

  <!-- ── Panel 1: Absent Today ─────────────────────────────────────── -->
  <div class="section-card">
    <div class="section-hd">
      <i class="ri-user-unfollow-line" style="color:var(--text-danger);font-size:18px;"></i>
      <h6 class="section-hd-title">Absent / Late — <?= date('D, d M Y', strtotime($date)) ?></h6>
      <span style="margin-left:auto;font-size:14px;color:var(--text-secondary);"><?= count($absentToday) ?> student<?= count($absentToday)!=1?'s':'' ?></span>
    </div>
    <?php if(empty($absentToday)): ?>
      <div style="padding:32px;text-align:center;color:var(--text-secondary);font-size:15px;">
        <i class="ri-checkbox-circle-line" style="font-size:30px;color:var(--text-success);display:block;margin-bottom:8px;"></i>
        No absences recorded for this date.
      </div>
    <?php else: ?>
      <?php foreach($absentToday as $s): ?>
      <div class="student-row">
        <div class="av">
          <?php $av=$s['avatar']??''; ?>
          <?php if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" alt="">
          <?php else: ?><?= strtoupper(substr($s['student_name'],0,1)) ?><?php endif; ?>
        </div>
        <div class="info-area">
          <div class="sname"><?= esc($s['student_name']) ?></div>
          <div class="smeta"><?= esc($s['class_name'] ?? '—') ?> · <?= esc($s['teacher_name'] ?? '') ?></div>
        </div>
        <span class="ds-badge-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span>
        <!-- Parent contact -->
        <div class="parent-info">
          <?php if(!empty($s['parent_name'])): ?>
            <div style="font-weight:700;color:var(--text-primary);"><?= esc($s['parent_name']) ?></div>
          <?php endif; ?>
          <?php if(!empty($s['parent_phone'])): ?>
            <div><i class="ri-phone-line" style="color:var(--text-success);"></i> <?= esc($s['parent_phone']) ?></div>
          <?php endif; ?>
          <?php if(!empty($s['parent_email'])): ?>
            <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px;">
              <i class="ri-mail-line" style="color:var(--accent);"></i> <?= esc($s['parent_email']) ?>
            </div>
          <?php endif; ?>
          <?php if(!empty($s['last_notified'])): ?>
            <span class="ds-badge-notified" style="margin-top:3px;display:inline-block;">
              <i class="ri-check-line"></i> Notified <?= date('d M', strtotime($s['last_notified'])) ?>
            </span>
          <?php endif; ?>
        </div>
        <div class="action-btns">
          <button class="notify-btn" onclick='openNotify(<?= $s["student_id"] ?>,<?= (int)$s["class_id"] ?>,"<?= esc($date) ?>","<?= esc($s["student_name"]) ?>","<?= esc($s["parent_name"]??'') ?>")'>
            <i class="ri-notification-line"></i> Notify
          </button>
          <a href="<?= base_url('admin/absence-tracker/student/'.$s['student_id']) ?>" class="view-btn">
            <i class="ri-eye-line"></i> History
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- ── Panel 2: Consecutive Absences ─────────────────────────────── -->
  <?php if(!empty($consecutive)): ?>
  <div class="section-card">
    <div class="section-hd">
      <i class="ri-repeat-line" style="color:var(--text-warning);font-size:18px;"></i>
      <h6 class="section-hd-title">Consecutive Absences (3+ days)</h6>
      <span style="margin-left:auto;background:var(--bg-warning);color:var(--text-warning);border-radius:8px;padding:2px 10px;font-size:13px;font-weight:700;"><?= count($consecutive) ?> alert<?= count($consecutive)!=1?'s':'' ?></span>
    </div>
    <?php foreach($consecutive as $s): ?>
    <div class="student-row">
      <div class="av">
        <?php $av=$s['avatar']??''; ?>
        <?php if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" alt="">
        <?php else: ?><?= strtoupper(substr($s['student_name'],0,1)) ?><?php endif; ?>
      </div>
      <div class="info-area">
        <div class="sname"><?= esc($s['student_name']) ?></div>
        <div class="smeta"><?= esc($s['class_name'] ?? '—') ?> · since <?= date('d M', strtotime($s['since'])) ?></div>
      </div>
      <span class="ds-badge-streak"><i class="ri-fire-line"></i> <?= $s['streak'] ?> days in a row</span>
      <div class="parent-info">
        <?php if(!empty($s['parent_name'])): ?>
          <div style="font-weight:700;color:var(--text-primary);"><?= esc($s['parent_name']) ?></div>
        <?php endif; ?>
        <?php if(!empty($s['parent_phone'])): ?>
          <div><i class="ri-phone-line" style="color:var(--text-success);"></i> <?= esc($s['parent_phone']) ?></div>
        <?php endif; ?>
        <?php if(!empty($s['parent_email'])): ?>
          <div style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
            <i class="ri-mail-line" style="color:var(--accent);"></i> <?= esc($s['parent_email']) ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="action-btns">
        <button class="notify-btn" onclick='openNotify(<?= $s["student_id"] ?>,<?= (int)$s["class_id"] ?>,"<?= $s["since"] ?>","<?= esc($s["student_name"]) ?>","<?= esc($s["parent_name"]??'') ?>")'>
          <i class="ri-notification-line"></i> Notify
        </button>
        <a href="<?= base_url('admin/absence-tracker/student/'.$s['student_id']) ?>" class="view-btn">
          <i class="ri-eye-line"></i> History
        </a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- ── Panel 3: At-Risk Students ──────────────────────────────────── -->
  <?php if(!empty($atRisk)): ?>
  <div class="section-card">
    <div class="section-hd">
      <i class="ri-alert-line" style="color:var(--text-danger);font-size:18px;"></i>
      <h6 class="section-hd-title">At-Risk Students — Attendance below 75%</h6>
      <span style="margin-left:auto;font-size:14px;color:var(--text-secondary);">Last 90 days · min 4 classes</span>
    </div>
    <?php foreach($atRisk as $s): ?>
    <div class="student-row">
      <div class="av">
        <?php $av=$s['avatar']??''; ?>
        <?php if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" alt="">
        <?php else: ?><?= strtoupper(substr($s['student_name'],0,1)) ?><?php endif; ?>
      </div>
      <div class="info-area">
        <div class="sname"><?= esc($s['student_name']) ?></div>
        <div class="smeta"><?= esc($s['uid'] ?? '') ?> · <?= $s['total'] ?> classes tracked</div>
      </div>
      <div style="display:flex;align-items:center;gap:6px;">
        <div class="att-bar"><div class="att-fill" style="width:<?= $s['rate'] ?>%;background:<?= $s['rate']<50?'var(--text-danger)':($s['rate']<75?'var(--text-warning)':'var(--text-success)') ?>;"></div></div>
        <span style="font-size:15px;font-weight:800;color:<?= $s['rate']<50?'var(--text-danger)':($s['rate']<75?'var(--text-warning)':'var(--text-success)') ?>;"><?= $s['rate'] ?>%</span>
      </div>
      <div style="font-size:13px;color:var(--text-secondary);text-align:center;">
        <span style="color:var(--text-danger);font-weight:700;"><?= $s['absent'] ?></span> absent ·
        <span style="color:var(--text-warning);font-weight:700;"><?= $s['late'] ?></span> late
      </div>
      <div class="parent-info">
        <?php if(!empty($s['parent_name'])): ?>
          <div style="font-weight:700;color:var(--text-primary);"><?= esc($s['parent_name']) ?></div>
        <?php endif; ?>
        <?php if(!empty($s['parent_phone'])): ?>
          <div><i class="ri-phone-line" style="color:var(--text-success);"></i> <?= esc($s['parent_phone']) ?></div>
        <?php endif; ?>
      </div>
      <div class="action-btns">
        <button class="notify-btn" onclick='openNotify(<?= $s["student_id"] ?>,null,"<?= date('Y-m-d') ?>","<?= esc($s["student_name"]) ?>","<?= esc($s["parent_name"]??'') ?>")'>
          <i class="ri-notification-line"></i> Notify
        </button>
        <a href="<?= base_url('admin/absence-tracker/student/'.$s['student_id']) ?>" class="view-btn">
          <i class="ri-eye-line"></i> History
        </a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- ── Panel 4: Monthly Summary ───────────────────────────────────── -->
  <div class="section-card">
    <div class="section-hd">
      <i class="ri-calendar-close-line" style="color:var(--accent);font-size:18px;"></i>
      <h6 class="section-hd-title">Monthly Summary — <?= date('F Y', mktime(0,0,0,$month,1,$year)) ?></h6>
      <span style="margin-left:auto;font-size:14px;color:var(--text-secondary);"><?= count($monthly) ?> students with absences</span>
    </div>
    <?php if(empty($monthly)): ?>
      <div style="padding:28px;text-align:center;color:var(--text-secondary);font-size:15px;">No absence records for this month.</div>
    <?php else: ?>
    
    <!-- Desktop Table View -->
    <div class="monthly-desktop">
      <table style="width:100%;border-collapse:collapse;">
        <thead>
          <tr style="background:var(--bg-card-2);">
            <th style="font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;padding:10px 16px;text-align:left;border-bottom:1px solid var(--border-2);">Student</th>
            <th style="font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;padding:10px 16px;text-align:left;border-bottom:1px solid var(--border-2);">Parent</th>
            <th style="font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;padding:10px 16px;text-align:center;border-bottom:1px solid var(--border-2);">Absent</th>
            <th style="font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;padding:10px 16px;text-align:center;border-bottom:1px solid var(--border-2);">Late</th>
            <th style="font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;padding:10px 16px;text-align:center;border-bottom:1px solid var(--border-2);">Rate</th>
            <th style="font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;padding:10px 16px;border-bottom:1px solid var(--border-2);"></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($monthly as $s): ?>
          <tr style="border-bottom:1px solid var(--border-2);" onmouseenter="this.style.background='var(--hover-surface)'" onmouseleave="this.style.background=''">
            <td style="padding:12px 16px;">
              <div style="font-size:15px;font-weight:700;color:var(--text-primary);"><?= esc($s['student_name']) ?></div>
              <div style="font-size:13px;color:var(--text-secondary);"><?= esc($s['uid']??'') ?></div>
            </td>
            <td style="padding:12px 16px;font-size:14px;color:var(--text-secondary);">
              <?= esc($s['parent_name']??'—') ?>
              <?php if(!empty($s['parent_phone'])): ?>
                <div style="font-size:13px;"><i class="ri-phone-line" style="color:var(--text-success);"></i><?= esc($s['parent_phone']) ?></div>
              <?php endif; ?>
            </td>
            <td style="padding:12px 16px;text-align:center;font-size:16px;font-weight:800;color:var(--text-danger);"><?= $s['absences'] ?></td>
            <td style="padding:12px 16px;text-align:center;font-size:16px;font-weight:800;color:var(--text-warning);"><?= $s['lates'] ?></td>
            <td style="padding:12px 16px;text-align:center;">
              <span style="font-size:15px;font-weight:800;color:<?= $s['rate']>=75?'var(--text-success)':($s['rate']>=50?'var(--text-warning)':'var(--text-danger)') ?>;"><?= $s['rate'] ?>%</span>
            </td>
            <td style="padding:12px 16px;">
              <div style="display:flex;gap:5px;">
                <button class="notify-btn" onclick='openNotify(<?= $s["student_id"] ?>,null,"<?= date('Y-m-d') ?>","<?= esc($s["student_name"]) ?>","<?= esc($s["parent_name"]??'') ?>")'>
                  <i class="ri-notification-line"></i> Notify
                </button>
                <a href="<?= base_url('admin/absence-tracker/student/'.$s['student_id']) ?>" class="view-btn"><i class="ri-eye-line"></i></a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Mobile List View -->
    <div class="monthly-mobile">
      <?php foreach($monthly as $s): ?>
      <div class="monthly-mobile-item">
        <div class="monthly-mobile-hd">
          <div class="monthly-mobile-name"><?= esc($s['student_name']) ?></div>
          <span style="font-size:15px;font-weight:800;color:<?= $s['rate']>=75?'var(--text-success)':($s['rate']>=50?'var(--text-warning)':'var(--text-danger)') ?>;"><?= $s['rate'] ?>%</span>
        </div>
        <div class="monthly-mobile-uid" style="margin-bottom: 6px;">ID: <?= esc($s['uid']??'—') ?></div>
        
        <div class="monthly-mobile-parent">
          <div style="font-weight: 700; color: var(--text-body); margin-bottom: 2px;">Parent: <?= esc($s['parent_name']??'—') ?></div>
          <?php if(!empty($s['parent_phone'])): ?>
            <div><i class="ri-phone-line" style="color:var(--text-success);"></i> <?= esc($s['parent_phone']) ?></div>
          <?php endif; ?>
        </div>

        <div class="monthly-mobile-stats">
          <div><span style="color:var(--text-danger);font-weight:800;"><?= $s['absences'] ?></span> Absences</div>
          <div><span style="color:var(--text-warning);font-weight:800;"><?= $s['lates'] ?></span> Lates</div>
        </div>

        <div class="monthly-mobile-actions">
          <button class="notify-btn" onclick='openNotify(<?= $s["student_id"] ?>,null,"<?= date('Y-m-d') ?>","<?= esc($s["student_name"]) ?>","<?= esc($s["parent_name"]??'') ?>")'>
            <i class="ri-notification-line"></i> Notify
          </button>
          <a href="<?= base_url('admin/absence-tracker/student/'.$s['student_id']) ?>" class="view-btn">
            <i class="ri-eye-line"></i> View History
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php endif; ?>
  </div>

</div>

<!-- ── Notify Parent Modal ──────────────────────────────────────────── -->
<div class="np-overlay" id="notify-overlay">
  <div class="np-modal">
    <button onclick="document.getElementById('notify-overlay').classList.remove('open')"
            style="position:absolute;top:14px;right:16px;background:none;border:none;font-size:24px;color:#000;cursor:pointer;">&times;</button>
    <h3 class="np-modal-title"><i class="ri-notification-line" style="color:var(--accent);"></i> Notify Parent</h3>
    <div id="notify-student-info" style="background:var(--bg-primary);border-radius:10px;padding:10px 14px;margin-bottom:16px;font-size:15px;color:var(--text-body);font-weight:600;"></div>

    <form method="POST" action="<?= base_url('admin/absence-tracker/notify') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="student_id"   id="notify-student-id">
      <input type="hidden" name="class_id"      id="notify-class-id">
      <input type="hidden" name="absence_date"  id="notify-date">

      <div class="mb">
        <label>Notification Method</label>
        <select name="method" id="notify-method" onchange="updateTemplate()">
          <option value="manual">Manual (phone call / in-person)</option>
          <option value="whatsapp">WhatsApp</option>
          <option value="sms">SMS</option>
          <option value="email">Email</option>
        </select>
      </div>
      <div class="mb">
        <label>Message / Note</label>
        <textarea name="message" id="notify-message" placeholder="Message sent to parent…"></textarea>
      </div>
      <button type="submit"
              style="width:100%;padding:11px;background:var(--accent-grad);color:#fff;border:none;border-radius:11px;font-size:16px;font-weight:800;cursor:pointer;">
        <i class="ri-save-line"></i> Log Notification
      </button>
    </form>
  </div>
</div>

<script>
let _notifyStudent = '';

function openNotify(studentId, classId, date, studentName, parentName) {
  _notifyStudent = studentName;
  document.getElementById('notify-student-id').value = studentId;
  document.getElementById('notify-class-id').value   = classId || '';
  document.getElementById('notify-date').value        = date;
  document.getElementById('notify-student-info').textContent =
    'Student: ' + studentName + (parentName ? ' · Parent: ' + parentName : '');
  updateTemplate();
  document.getElementById('notify-overlay').classList.add('open');
}

function updateTemplate() {
  const method  = document.getElementById('notify-method').value;
  const date    = document.getElementById('notify-date').value;
  const dStr    = date ? new Date(date).toLocaleDateString('en-IN',{day:'numeric',month:'short',year:'numeric'}) : '';
  const templates = {
    manual:    `Spoke with parent of ${_notifyStudent} regarding absence on ${dStr}.`,
    whatsapp:  `Dear Parent, we noticed ${_notifyStudent} was absent on ${dStr}. Please ensure regular attendance. – School Admin`,
    sms:       `Dear Parent, ${_notifyStudent} was absent on ${dStr}. Contact school for details.`,
    email:     `Dear Parent,\n\nWe are writing to inform you that ${_notifyStudent} was absent on ${dStr}.\n\nPlease ensure regular attendance.\n\nRegards,\nSchool Admin`,
  };
  document.getElementById('notify-message').value = templates[method] || '';
}

document.getElementById('notify-overlay').addEventListener('click', function(e) {
  if (e.target === this) this.classList.remove('open');
});
</script>
<?= $this->endSection() ?>
