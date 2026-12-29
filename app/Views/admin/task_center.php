<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.sd{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;color:var(--text-body);}
.sd .sl{font-size:12.5px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:var(--text-secondary);display:flex;align-items:center;gap:10px;margin:24px 0 14px;}
.sd .sl i{font-size:15px;} .sd .sl::after{content:'';flex:1;height:1px;background:var(--border-subtle);}
.card{background:var(--bg-card);border-radius:20px;border:1px solid var(--border-default);box-shadow:0 2px 14px rgba(17, 24, 39,.05);overflow:hidden;}
.card-hd{padding:15px 20px 13px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;gap:8px;}
.card-hd h3{font-size:15.5px;font-weight:800;margin:0;display:flex;align-items:center;gap:8px;}
.card-hd h3 i{color:var(--accent);font-size:18px;} .card-hd .sub{font-size:13px;color:var(--text-secondary);font-weight:600;}
.card-bd{padding:18px 20px;}
.lnk{font-size:13.5px;font-weight:700;color:var(--accent);text-decoration:none;}

/* header */
.hero{position:relative;border-radius:24px;overflow:hidden;padding:26px 28px;margin-bottom:20px;
  background:linear-gradient(125deg,var(--accent) 0%,var(--accent-2,var(--accent)) 55%,var(--accent) 100%);color:var(--accent-text);
  display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap;box-shadow:0 14px 40px rgba(29, 78, 216, 0.32);}
.hero::after{content:'';position:absolute;right:-60px;top:-60px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.07);}
.hero-l{position:relative;z-index:1;min-width:260px;flex:1;}
.hero h1{font-size:27px;font-weight:900;margin:0 0 6px;}
.hero-sub{font-size:15px;opacity:.85;font-weight:500;}

/* alert cards */
.alerts{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;}
@media(max-width:1100px){.alerts{grid-template-columns:repeat(3,1fr);}}
@media(max-width:640px){.alerts{grid-template-columns:repeat(2,1fr);}}
.alert{background:var(--bg-card);border-radius:18px;border:1px solid var(--border-default);box-shadow:0 2px 12px rgba(17, 24, 39,.05);padding:16px 17px;text-decoration:none;display:block;transition:transform .15s,box-shadow .15s;}
.alert:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(17, 24, 39,.12);}
.alert .ic{width:38px;height:38px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:11px;}
.alert .v{font-size:26px;font-weight:900;line-height:1;}
.alert .l{font-size:12.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-top:5px;}

/* filters */
.filters{background:var(--bg-card);padding:15px 20px;border-radius:16px;border:1px solid var(--border-default);margin-bottom:20px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.filter-group{display:flex;flex-direction:column;gap:4px;flex:1;min-width:140px;}
.filter-group label{font-size:13px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;}
.filter-group select{padding:8px 12px;border:1px solid var(--border-default);border-radius:8px;font-size:15px;font-family:inherit;font-weight:600;color:var(--text-primary);background:var(--bg-field, var(--bg-card-2));}
.fbtn{padding:8px 16px;background:var(--accent);color:var(--bg-card);border:none;border-radius:8px;font-weight:700;cursor:pointer;transition:.15s;font-size:15px;}
.fbtn:hover{background:var(--accent-2, var(--accent));}
.fclr{font-size:14px;color:var(--color-danger);text-decoration:none;font-weight:700;padding:8px;display:inline-block;}

/* task feed */
.feed{display:flex;flex-direction:column;gap:12px;}
.task-item{background:var(--bg-card);border-radius:16px;padding:18px 20px;border:1px solid var(--border-default);display:flex;align-items:flex-start;gap:16px;box-shadow:0 2px 10px rgba(0,0,0,.02);transition:transform .15s;}
.task-item:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.05);}
.t-ic{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;}
.t-main{flex:1;}
.t-title{font-size:16.5px;font-weight:800;color:var(--text-primary);margin-bottom:4px;display:flex;align-items:center;gap:8px;}
.t-desc{font-size:15px;color:var(--text-secondary);font-weight:500;}
.t-meta{display:flex;align-items:center;gap:12px;margin-top:10px;font-size:13.5px;font-weight:700;color:var(--text-secondary);}
.t-act{flex-shrink:0;align-self:center;}
.btn-act{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:var(--bg-card-2);color:var(--text-body);border-radius:10px;font-weight:700;font-size:14px;text-decoration:none;transition:.15s;}
.btn-act:hover{background:var(--border-default);color:var(--text-primary);}
/* V5.8.100 phones: each task is a card — icon + title, details, then a full-width action */
@media(max-width:600px){
  .task-item{display:grid!important;grid-template-columns:40px minmax(0,1fr)!important;gap:10px 12px!important;align-items:start!important;padding:14px!important;}
  .task-item .t-main{min-width:0;}
  .task-item .t-title{display:flex;flex-wrap:wrap;gap:6px;align-items:center;}
  .task-item .t-meta{display:flex;flex-wrap:wrap;gap:6px 12px;}
  .task-item .t-act{grid-column:1/-1;}
  .task-item .btn-act{width:100%;justify-content:center;min-height:44px;}
}

.badge{display:inline-block;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;}
.b-high{background:var(--bg-danger);color:var(--color-danger);} .b-medium{background:var(--bg-warning);color:var(--color-warning);} .b-low{background:var(--bg-info);color:var(--color-info);}
.b-overdue{background:var(--bg-danger);color:var(--color-danger);} .b-today{background:var(--bg-success);color:var(--color-success);} .b-upcoming{background:var(--bg-card-2);color:var(--text-body);}

.empty{text-align:center;padding:40px;color:var(--text-secondary);font-size:16px;font-weight:600;}

/* Lists */
.sd .drow{display:flex;align-items:center;gap:11px;padding:11px 0;border-bottom:1px solid var(--bg-primary);}
.sd .drow:last-child{border-bottom:none;}
.sd .ava{width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,var(--accent),var(--accent-2, var(--accent)));color:var(--bg-card);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;flex:0 0 auto;}
.sd .drow .nm{font-weight:700;font-size:15px;line-height:1.2;color:var(--text-primary);} .sd .drow .mt{font-size:13px;color:var(--text-secondary);margin-top:2px;font-weight:500;}
.sd .drow .rt{margin-left:auto;text-align:right;font-size:14px;font-weight:800;}

/* layout grids */
.g11{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:start;}
@media(max-width:900px){.g11{grid-template-columns:1fr;}}

/* Dark mode needs no overrides here: every colour below is a design-system
   token, and light-theme.css / dark-theme.css re-point those per theme. */
</style>

<div class="sd">
  
  <div class="hero">
    <div class="hero-l">
      <h1>Task Center &amp; Productivity Dashboard</h1>
      <div class="hero-sub">Stay on top of pending items, operations, and priority actions across the platform.</div>
    </div>
  </div>

  <div class="sl"><i class="ri-dashboard-3-line"></i> Dashboard Metrics</div>
  <div class="alerts" style="margin-bottom:24px;">
    <div class="alert" style="cursor:default;transform:none;box-shadow:none;">
      <div class="ic" style="background:var(--bg-danger);color:var(--color-danger);"><i class="ri-alarm-warning-line"></i></div>
      <div class="v" style="color:var(--color-danger);"><?= (int) $counts['overdue'] ?></div>
      <div class="l">Overdue Tasks</div>
    </div>
    <div class="alert" style="cursor:default;transform:none;box-shadow:none;">
      <div class="ic" style="background:var(--bg-danger);color:var(--color-danger);"><i class="ri-error-warning-line"></i></div>
      <div class="v" style="color:var(--color-danger);"><?= (int) $counts['high'] ?></div>
      <div class="l">High Priority</div>
    </div>
    <div class="alert" style="cursor:default;transform:none;box-shadow:none;">
      <div class="ic" style="background:var(--bg-success);color:var(--color-success);"><i class="ri-calendar-event-line"></i></div>
      <div class="v" style="color:var(--color-success);"><?= (int) $counts['today'] ?></div>
      <div class="l">Due Today</div>
    </div>
    <div class="alert" style="cursor:default;transform:none;box-shadow:none;">
      <div class="ic" style="background:var(--bg-info);color:var(--color-info);"><i class="ri-calendar-line"></i></div>
      <div class="v" style="color:var(--color-info);"><?= (int) $counts['upcoming'] ?></div>
      <div class="l">Upcoming</div>
    </div>
    <div class="alert" style="cursor:default;transform:none;box-shadow:none;">
      <div class="ic" style="background:var(--ic-purple, var(--bg-card-2));color:var(--accent);"><i class="ri-list-check-2"></i></div>
      <div class="v" style="color:var(--accent);"><?= (int) $counts['total'] ?></div>
      <div class="l">Total Open</div>
    </div>
  </div>

  <div class="sl"><i class="ri-list-check"></i> Action Feed</div>
  <?= $this->include('partials/saved_views') ?>
  <form method="get" action="<?= base_url('admin/task-center') ?>" class="filters">
    <div class="filter-group">
      <label>Priority</label>
      <select name="priority">
        <option value="">All Priorities</option>
        <option value="high" <?= ($filters['priority']??'')==='high'?'selected':'' ?>>High</option>
        <option value="medium" <?= ($filters['priority']??'')==='medium'?'selected':'' ?>>Medium</option>
        <option value="low" <?= ($filters['priority']??'')==='low'?'selected':'' ?>>Low</option>
      </select>
    </div>
    <div class="filter-group">
      <label>Type</label>
      <select name="type">
        <option value="">All Types</option>
        <?php foreach($types as $k => $v): ?>
          <option value="<?= esc($k) ?>" <?= ($filters['type']??'')===$k?'selected':'' ?>><?= esc($v[0]) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label>Class</label>
      <select name="class_id">
        <option value="">All Classes</option>
        <?php foreach($classes as $c): ?>
          <option value="<?= $c['id'] ?>" <?= ($filters['class_id']??'')==$c['id']?'selected':'' ?>><?= esc($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label>Teacher</label>
      <select name="teacher_id">
        <option value="">All Teachers</option>
        <?php foreach($teachers as $t): ?>
          <option value="<?= $t['id'] ?>" <?= ($filters['teacher_id']??'')==$t['id']?'selected':'' ?>><?= esc($t['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label>Semester</label>
      <select name="semester_id">
        <option value="">All Semesters</option>
        <?php foreach($semesters as $s): ?>
          <option value="<?= $s['id'] ?>" <?= ($filters['semester_id']??'')==$s['id']?'selected':'' ?>><?= esc($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label>Student</label>
      <select name="student_id">
        <option value="">All Students</option>
        <?php foreach($students as $st): ?>
          <option value="<?= $st['id'] ?>" <?= ($filters['student_id']??'')==$st['id']?'selected':'' ?>><?= esc($st['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="fbtn">Filter</button>
    <?php if(!empty($filters)): ?>
      <a href="<?= base_url('admin/task-center') ?>" class="fclr">Clear</a>
    <?php endif; ?>
  </form>

  <div class="feed">
    <?php if(empty($tasks)): ?>
      <div class="ds-card"><div class="ds-empty"><i class="ri-checkbox-circle-line" style="font-size:34px;color:var(--color-success);display:block;margin-bottom:10px;"></i> All caught up! No tasks match your criteria.</div></div>
    <?php else: foreach($tasks as $t): ?>
      <div class="task-item">
        <div class="t-ic" style="background:var(--ic-purple, var(--bg-card-2));color:var(--accent);">
          <i class="<?= esc($t['icon']) ?>"></i>
        </div>
        <div class="t-main">
          <div class="t-title">
            <?= esc($t['title']) ?>
            <span class="ds-badge b-<?= esc($t['bucket']) ?>"><?= esc($t['bucket']) ?></span>
            <span class="ds-badge b-<?= esc($t['priority']) ?>"><?= esc($t['priority']) ?> Priority</span>
          </div>
          <div class="t-desc"><?= esc($t['desc']) ?></div>
          <div class="t-meta">
            <span><i class="ri-price-tag-3-line"></i> <?= esc($t['label']) ?></span>
            <?php if($t['due']): ?><span><i class="ri-calendar-event-line"></i> Due: <?= date('M j, Y', strtotime($t['due'])) ?></span><?php endif; ?>
          </div>
        </div>
        <div class="t-act">
          <a href="<?= esc($t['link']) ?>" class="btn-act"><?= esc($t['link_label']) ?> <i class="ri-arrow-right-s-line"></i></a>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <div class="sl"><i class="ri-history-line"></i> Recent Operations &amp; Activity</div>
  <div class="g11">
    <!-- Recent Imports -->
    <div class="ds-card">
      <div class="ds-card-hd"><h3><i class="ri-upload-2-line"></i> Recent Imports</h3><a class="lnk" href="<?= base_url('admin/import') ?>">Import Center</a></div>
      <div class="ds-card-bd" style="padding-top:6px;padding-bottom:6px;">
        <?php if(empty($recent_imports)): ?>
          <div class="ds-empty">No recent imports.</div>
        <?php else: foreach($recent_imports as $i): ?>
          <div class="drow">
            <div class="ava" style="background:linear-gradient(135deg,var(--color-info),var(--color-info));"><i class="ri-file-excel-line"></i></div>
            <div style="min-width:0;flex:1;"><div class="nm"><?= esc($i['file_name']) ?></div>
              <div class="mt"><?= esc(ucfirst($i['entity_type'])) ?> · <?= (int)$i['total_rows'] ?> rows</div></div>
            <div class="rt">
              <?php $ic = match($i['status']){'completed'=>'var(--color-success)','failed'=>'var(--color-danger)',default=>'var(--color-warning)'}; ?>
              <span style="color:<?= $ic ?>;font-weight:800;font-size:13.5px;text-transform:uppercase;"><?= esc($i['status']) ?></span>
              <div class="mt"><?= date('M j', strtotime($i['created_at'])) ?></div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- Recent Bulk Operations -->
    <div class="ds-card">
      <div class="ds-card-hd"><h3><i class="ri-stack-line"></i> Bulk Operations</h3><a class="lnk" href="<?= base_url('admin/bulk/history') ?>">View History</a></div>
      <div class="ds-card-bd" style="padding-top:6px;padding-bottom:6px;">
        <?php if(empty($recent_bulk)): ?>
          <div class="ds-empty">No recent bulk operations.</div>
        <?php else: foreach($recent_bulk as $b): ?>
          <div class="drow">
            <div class="ava" style="background:linear-gradient(135deg,var(--color-warning),var(--color-warning));"><i class="ri-server-line"></i></div>
            <div style="min-width:0;flex:1;"><div class="nm"><?= esc(ucwords(str_replace('_',' ',$b['operation']))) ?></div>
              <div class="mt">By <?= esc($b['actor_name']) ?></div></div>
            <div class="rt">
              <?php $bc = match($b['status']){'completed'=>'var(--color-success)','failed'=>'var(--color-danger)',default=>'var(--color-warning)'}; ?>
              <span style="color:<?= $bc ?>;font-weight:800;font-size:13.5px;text-transform:uppercase;"><?= esc($b['status']) ?></span>
              <div class="mt"><?= date('M j, g:ia', strtotime($b['created_at'])) ?></div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- Recent Archives -->
    <div class="ds-card">
      <div class="ds-card-hd"><h3><i class="ri-archive-line"></i> Recent Archive Activity</h3><a class="lnk" href="<?= base_url('admin/archive') ?>">Archive Center</a></div>
      <div class="ds-card-bd" style="padding-top:6px;padding-bottom:6px;">
        <?php if(empty($recent_archive)): ?>
          <div class="ds-empty">No recent archives.</div>
        <?php else: foreach($recent_archive as $a): ?>
          <div class="drow">
            <div class="ava" style="background:linear-gradient(135deg,var(--text-secondary),var(--text-secondary));"><i class="<?= $a['action']==='archive'?'ri-archive-drawer-line':'ri-refresh-line' ?>"></i></div>
            <div style="min-width:0;flex:1;"><div class="nm"><?= esc($a['entity_label']) ?></div>
              <div class="mt"><?= esc(ucfirst($a['entity_type'])) ?> · <?= esc(ucfirst($a['action'])) ?>d</div></div>
            <div class="rt">
              <span style="font-weight:700;font-size:13.5px;color:var(--text-secondary);">By <?= esc($a['actor_name']) ?></span>
              <div class="mt"><?= date('M j', strtotime($a['created_at'])) ?></div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- E013.5 §3: Scheduled Operations -->
    <div class="ds-card">
      <div class="ds-card-hd"><h3><i class="ri-time-line"></i> Scheduled Operations</h3><a class="lnk" href="<?= base_url('admin/scheduled-ops') ?>">Manage Schedules</a></div>
      <div class="ds-card-bd" style="padding-top:6px;padding-bottom:6px;">
        <?php if(empty($recent_scheduled)): ?>
          <div class="ds-empty">No scheduled runs yet.</div>
        <?php else: foreach($recent_scheduled as $j): ?>
          <div class="drow">
            <div class="ava" style="background:linear-gradient(135deg,var(--color-info),var(--color-info));"><i class="ri-time-line"></i></div>
            <div style="min-width:0;flex:1;"><div class="nm"><?= esc($j['label']) ?></div>
              <div class="mt"><?= esc(ucfirst($j['trigger'])) ?> · <?= (int)$j['affected'] ?> reached</div></div>
            <div class="rt">
              <?php $jc = match($j['status']){'completed'=>'var(--color-success)','failed'=>'var(--color-danger)','skipped'=>'var(--text-secondary)',default=>'var(--color-warning)'}; ?>
              <span style="color:<?= $jc ?>;font-weight:800;font-size:13.5px;text-transform:uppercase;"><?= esc($j['status']) ?></span>
              <div class="mt"><?= date('M j, g:ia', strtotime($j['created_at'])) ?></div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- Recent Notifications -->
    <div class="ds-card">
      <div class="ds-card-hd"><h3><i class="ri-notification-3-line"></i> Recent Notifications</h3><a class="lnk" href="<?= base_url('admin/notifications') ?>">All Notifications</a></div>
      <div class="ds-card-bd" style="padding-top:6px;padding-bottom:6px;">
        <?php if(empty($recent_notifications)): ?>
          <div class="ds-empty">No recent notifications.</div>
        <?php else: foreach($recent_notifications as $n): ?>
          <div class="drow">
            <div class="ava" style="background:linear-gradient(135deg,var(--accent),var(--accent-2, var(--accent)));"><i class="ri-notification-badge-line"></i></div>
            <div style="min-width:0;flex:1;"><div class="nm"><?= esc($n['title']) ?></div>
              <div class="mt"><?= esc(ucfirst($n['type'])) ?></div></div>
            <div class="rt">
              <?php if($n['is_read']==0): ?><span class="ds-badge" style="background:var(--bg-danger);color:var(--color-danger);">Unread</span><?php endif; ?>
              <div class="mt"><?= date('M j, g:ia', strtotime($n['created_at'])) ?></div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

</div>
<?= $this->endSection() ?>
