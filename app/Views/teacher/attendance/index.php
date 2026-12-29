<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.pg{background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.cls-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;}
.cls-card{background:var(--card-surface);border-radius:20px;border:2px solid var(--border-default);box-shadow:var(--shadow-card);padding:20px 22px;transition:transform .2s,box-shadow .2s;position:relative;overflow:hidden;}
.cls-card:hover{transform:translateY(-3px);box-shadow:var(--shadow-card-lg);}
.day-pill{display:inline-block;border-radius:6px;padding:2px 7px;font-size:12px;font-weight:800;text-transform:uppercase;background:var(--accent-light);color:var(--accent);margin:2px 2px 0 0;}
.today-badge{position:absolute;top:14px;right:14px;background:var(--accent-grad);color:#fff;border-radius:8px;padding:3px 10px;font-size:12px;font-weight:800;}
.empty{background:var(--card-surface);border-radius:20px;border:2px dashed var(--border-default);padding:60px;text-align:center;color:var(--text-secondary);}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <a data-back href="<?= base_url('teacher/dashboard') ?>" style="font-size:15px;font-weight:700;color:var(--accent);text-decoration:none;display:inline-flex;align-items:center;gap:4px;margin-bottom:6px;"><i class="ri-arrow-left-line"></i> Dashboard</a>
      <h2 style="font-size:26px;font-weight:900;color:var(--text-primary);margin:0 0 3px;">Mark Attendance</h2>
      <p style="font-size:15px;color:var(--text-secondary);margin:0;">Select a class to mark today's or a past date's attendance</p>
    </div>
  </div>

  <?php if (session()->getFlashdata('error')): ?>
    <div style="background:var(--bg-danger);border:1px solid var(--color-danger);border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:15px;color:var(--text-danger);">
      <?= esc(session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>

  <?php if (empty($classes)): ?>
    <div class="ds-empty">
      <i class="ri-inbox-line" style="font-size:42px;display:block;margin-bottom:12px;opacity:.4;"></i>
      <p style="font-size:16px;font-weight:600;margin:0;">No active classes assigned to you.</p>
    </div>
  <?php else:
    $dayMap   = [0=>'sun',1=>'mon',2=>'tue',3=>'wed',4=>'thu',5=>'fri',6=>'sat'];
    $todayKey = $dayMap[(int) date('w')];
  ?>
    <div class="cls-grid">
      <?php foreach ($classes as $c):
        $days    = array_map('trim', explode(',', strtolower($c['schedule_day'] ?? '')));
        $isToday = in_array($todayKey, $days, true);
      ?>
      <div class="cls-card">
        <?php if ($isToday): ?><span class="today-badge"><i class="ri-calendar-check-line"></i> Today</span><?php endif; ?>

        <div style="width:44px;height:44px;border-radius:14px;background:var(--ic-purple);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:14px;">
          <i class="ri-book-open-line"></i>
        </div>
        <h4 style="font-size:18px;font-weight:800;color:var(--text-primary);margin:0 0 6px;"><?= esc($c['name']) ?></h4>

        <div style="font-size:14px;color:var(--text-secondary);display:flex;flex-direction:column;gap:5px;margin-bottom:12px;">
          <?php if (!empty($c['location_name'])): ?>
            <span><i class="ri-map-pin-line" style="color:var(--color-warning);"></i> <?= esc($c['location_name']) ?></span>
          <?php endif; ?>
          <?php if (!empty($c['start_time'])): ?>
            <span><i class="ri-time-line" style="color:var(--color-success);"></i>
              <?= date('g:i A', strtotime($c['start_time'])) ?><?= !empty($c['end_time']) ? ' – ' . date('g:i A', strtotime($c['end_time'])) : '' ?>
            </span>
          <?php endif; ?>
          <span><i class="ri-user-heart-line" style="color:var(--color-info);"></i> <?= (int)($c['enrolled'] ?? 0) ?> students</span>
        </div>

        <div style="margin-bottom:14px;">
          <?php foreach ($days as $d): if (!$d) continue; ?>
            <span class="day-pill"><?= ucfirst($d) ?></span>
          <?php endforeach; ?>
        </div>

        <a href="<?= base_url('teacher/attendance/mark/' . $c['id'] . '?date=' . date('Y-m-d')) ?>"
           style="display:flex;align-items:center;justify-content:center;gap:6px;background:linear-gradient(135deg,var(--accent),var(--accent-2));color:#fff;border-radius:12px;padding:10px;font-size:15px;font-weight:700;text-decoration:none;box-shadow:var(--shadow-btn);">
          <i class="ri-edit-line"></i> Mark Attendance
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
