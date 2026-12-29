<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.pg{background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.cls-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;}
.cls-card{background:var(--card-surface);border-radius:20px;border:2px solid var(--border-default);box-shadow:var(--shadow-card);padding:20px 22px;transition:transform .2s,box-shadow .2s;position:relative;overflow:hidden;}
.cls-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-card-lg);}
.day-pill{display:inline-block;border-radius:6px;padding:2px 7px;font-size:12px;font-weight:800;text-transform:uppercase;margin:2px 2px 0 0;}
.day-pill.on {background:var(--accent-light);color:var(--accent);}
.day-pill.off{background:var(--hover-surface);color:var(--text-faint);}
.today-badge{position:absolute;top:14px;right:14px;background:var(--accent-grad);color:#fff;border-radius:8px;padding:3px 10px;font-size:12px;font-weight:800;}
.meta-row{display:flex;flex-direction:column;gap:5px;font-size:14px;color:var(--text-secondary);margin-bottom:14px;}
.actions{display:flex;gap:8px;margin-top:14px;}
.btn-att{flex:1;display:flex;align-items:center;justify-content:center;gap:6px;background:var(--accent-grad);color:#fff;border-radius:11px;padding:9px 12px;font-size:14px;font-weight:800;text-decoration:none;}
.btn-stu{flex:1;display:flex;align-items:center;justify-content:center;gap:6px;background:var(--accent-light);color:var(--accent);border-radius:11px;padding:9px 12px;font-size:14px;font-weight:800;text-decoration:none;}
.btn-stu:hover{background:var(--border-default);}
.enroll-badge{display:inline-flex;align-items:center;gap:4px;background:var(--ic-blue);color:var(--color-info);border-radius:8px;padding:2px 9px;font-size:13px;font-weight:800;}
.sem-badge{display:inline-flex;align-items:center;gap:4px;background:var(--accent-light);color:var(--accent-text);border-radius:8px;padding:2px 9px;font-size:13px;font-weight:700;}
.empty{background:var(--card-surface);border-radius:20px;border:2px dashed var(--border-default);padding:60px;text-align:center;color:var(--text-secondary);}
</style>

<div class="pg">
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:22px;">
    <div>
      <a data-back href="<?= base_url('teacher/dashboard') ?>" style="font-size:15px;font-weight:700;color:var(--accent);text-decoration:none;display:inline-flex;align-items:center;gap:4px;margin-bottom:6px;"><i class="ri-arrow-left-line"></i> Dashboard</a>
      <h2 style="font-size:24px;font-weight:900;color:var(--text-primary);margin:0 0 2px;">My Classes</h2>
      <p style="font-size:15px;color:var(--text-secondary);margin:0;"><?= count($classes) ?> active class<?= count($classes) !== 1 ? 'es' : '' ?> assigned to you</p>
    </div>
    <a href="<?= base_url('teacher/attendance') ?>" style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,var(--accent),var(--accent-2));color:#fff;border-radius:12px;padding:9px 18px;font-size:15px;font-weight:800;text-decoration:none;box-shadow:var(--shadow-btn);">
      <i class="ri-calendar-check-line"></i> Mark Attendance
    </a>
  </div>

  <?php if (empty($classes)): ?>
    <div class="ds-empty">
      <i class="ri-inbox-line" style="font-size:42px;display:block;margin-bottom:12px;opacity:.4;"></i>
      <p style="font-size:16px;font-weight:600;margin:0;">No active classes assigned to you.</p>
    </div>
  <?php else:
    $dayToNum = ['sun'=>0,'mon'=>1,'tue'=>2,'wed'=>3,'thu'=>4,'fri'=>5,'sat'=>6];
    $todayNum = (int) date('w');
    $allDays  = ['mon','tue','wed','thu','fri','sat','sun'];
  ?>
    <div class="cls-grid">
      <?php foreach ($classes as $c):
        $days    = array_map('trim', explode(',', strtolower($c['schedule_day'] ?? '')));
        $isToday = in_array(array_search($todayNum, $dayToNum) ?: '', $days, true);
        // simpler today check
        $dayMap = [0=>'sun',1=>'mon',2=>'tue',3=>'wed',4=>'thu',5=>'fri',6=>'sat'];
        $isToday = in_array($dayMap[(int)date('w')], $days, true);
      ?>
      <div class="cls-card">
        <?php if ($isToday): ?>
          <span class="today-badge"><i class="ri-sun-line"></i> Today</span>
        <?php endif; ?>

        <div style="width:44px;height:44px;border-radius:14px;background:var(--ic-purple);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:14px;">
          <i class="ri-music-2-line"></i>
        </div>

        <h4 style="font-size:18px;font-weight:800;color:var(--text-primary);margin:0 0 8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($c['name']) ?></h4>

        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;">
          <?php if (!empty($c['semester_name'])): ?>
            <span class="sem-badge"><i class="ri-book-open-line"></i> <?= esc($c['semester_name']) ?></span>
          <?php endif; ?>
          <span class="enroll-badge"><i class="ri-user-heart-line"></i> <?= (int)($c['enrolled'] ?? 0) ?> students</span>
          <?php if (!empty($c['my_role'])): /* V5.7.000 — classes now list for every team member */ ?>
            <span class="sem-badge" title="Your role in this class"><i class="ri-user-star-line"></i> <?= esc(\App\Services\ClassTeacherService::ROLE_LABEL[$c['my_role']] ?? ucfirst($c['my_role'])) ?></span>
          <?php endif; ?>
        </div>

        <div class="meta-row">
          <?php if (!empty($c['location_name'])): ?>
            <span><i class="ri-map-pin-line" style="color:var(--color-warning);"></i> <?= esc($c['location_name']) ?></span>
          <?php endif; ?>
          <?php if (!empty($c['start_time'])): ?>
            <span><i class="ri-time-line" style="color:var(--color-success);"></i>
              <?= date('g:i A', strtotime($c['start_time'])) ?><?= !empty($c['end_time']) ? ' – ' . date('g:i A', strtotime($c['end_time'])) : '' ?>
            </span>
          <?php endif; ?>
        </div>

        <div style="margin-bottom:0;">
          <?php foreach ($allDays as $d): ?>
            <span class="day-pill <?= in_array($d, $days) ? 'on' : 'off' ?>"><?= substr($d, 0, 2) ?></span>
          <?php endforeach; ?>
        </div>

        <div class="actions">
          <a href="<?= base_url('teacher/attendance/mark/' . $c['id'] . '?date=' . date('Y-m-d')) ?>" class="btn-att">
            <i class="ri-edit-line"></i> Attendance
          </a>
          <a href="<?= base_url('teacher/students') ?>" class="btn-stu">
            <i class="ri-team-line"></i> Roster
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
