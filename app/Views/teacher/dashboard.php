<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/mobile-dash.css?v=' . @filemtime(FCPATH . 'assets/css/mobile-dash.css')) ?>">
<style>
.td{background:var(--bg-primary);min-height:100vh;padding:20px 22px 60px;}
.sl{font-size:12.5px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase;color:var(--text-secondary);display:flex;align-items:center;gap:10px;margin:0 0 14px;}
.sl::after{content:'';flex:1;height:1px;background:var(--border-default);}
.kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;}
@media(max-width:900px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:var(--card-surface);border-radius:18px;border:1px solid var(--border-default);box-shadow:var(--shadow-card);padding:18px 20px;position:relative;overflow:hidden;}
.kpi-icon{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:12px;}
.kpi-val{font-size:30px;font-weight:900;color:var(--text-primary);line-height:1;}
.kpi-lbl{font-size:13px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.8px;margin-top:5px;}
.kpi-deco{position:absolute;right:-10px;bottom:-10px;width:68px;height:68px;border-radius:50%;opacity:.07;}
.card{background:var(--card-surface);border-radius:20px;border:1px solid var(--border-default);box-shadow:var(--shadow-card);overflow:hidden;}
.card-hd{padding:15px 20px 13px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;}
.card-hd-title{font-size:15px;font-weight:800;color:var(--text-primary);margin:0;display:flex;align-items:center;gap:8px;}
/* note type badges */
.nt-feedback{color:var(--color-info);background:var(--ic-blue);}
.nt-review  {color:var(--color-warning);background:var(--ic-amber);}
.nt-practice{color:var(--accent-text);background:var(--accent-light);}
.nt-progress {color:var(--color-success);background:var(--ic-green);}
.nt-default  {color:var(--text-secondary);background:var(--hover-surface);}
</style>

<div class="td mdash">
  <?php
    // V5.7.018 — phone-only header (partials/mobile_hero); the desktop welcome + KPI row below are hidden on phones.
    $mTotalClasses  = $myClassCount ?? count($schedule);      // V5.9.000 — derived-active classes
    $mTotalStudents = $myStudentCount ?? array_sum(array_column($schedule, 'enrolled'));   // V5.9.000 — distinct students
    // V5.9.000 — MetricRules rate (late = attended, excused not counted), this month; null = "—".
    $mAttPct        = $attSummary['attendance_rate'] ?? null;
    $mNow = date('H:i:s'); $mNext = null;
    foreach ($todayClasses as $tc) { if (!empty($tc['start_time']) && $tc['start_time'] >= $mNow) { $mNext = $tc; break; } }
    $mAv = (string) session()->get('user_avatar');
    $mAv = ($mAv !== '' && !str_contains($mAv, 'avatar-1.jpg') && is_file(FCPATH . $mAv)) ? base_url($mAv) : null;
    $mHour = (int) date('G');
    echo view('partials/mobile_hero', [
        'pill'     => ['icon' => 'ri-building-line', 'text' => session()->get('tenant_name') ?: 'My school'],
        'avatar'   => ['img' => $mAv, 'initial' => (string) session()->get('user_name'), 'href' => base_url('teacher/profile')],
        'greeting' => ($mHour < 12 ? 'Good morning' : ($mHour < 17 ? 'Good afternoon' : 'Good evening')) . ', ' . trim(explode(' ', (string) session()->get('user_name'))[0]),
        'sub'      => "Here's how your classes look today.",
        'stats'    => [
            ['icon' => 'ri-book-open-line',     'tone' => 'blue',  'value' => $mTotalClasses,  'label' => 'My classes', 'url' => base_url('teacher/classes')],
            ['icon' => 'ri-user-heart-line',    'tone' => 'sky',   'value' => $mTotalStudents, 'label' => 'Students',   'url' => base_url('teacher/students')],
            ['icon' => 'ri-bar-chart-line',     'tone' => $mAttPct !== null && $mAttPct < 75 ? 'red' : 'green', 'value' => $mAttPct === null ? '—' : $mAttPct . '%', 'label' => 'Attendance (' . date('M') . ')'],
        ],
        'banner'   => count($todayClasses) > 0
            ? ['tone' => 'ok', 'icon' => 'ri-calendar-check-line',
               'title' => count($todayClasses) . ' class' . (count($todayClasses) === 1 ? '' : 'es') . ' today',
               'text'  => $mNext ? 'Next: ' . $mNext['name'] . ' at ' . date('g:i A', strtotime($mNext['start_time'])) : 'All of today\'s classes have started.',
               'url'   => base_url('teacher/attendance')]
            : ['tone' => 'ok', 'icon' => 'ri-sparkling-2-fill', 'title' => 'No classes today', 'text' => 'Enjoy the break. Your weekly classes are listed below.'],
        'actions'  => [
            ['icon' => 'ri-calendar-check-line', 'label' => 'Mark Attendance', 'url' => base_url('teacher/attendance'), 'primary' => true],
            ['icon' => 'ri-team-line',           'label' => 'My Students',     'url' => base_url('teacher/students')],
            ['icon' => 'ri-book-open-line',      'label' => 'My Classes',      'url' => base_url('teacher/classes')],
            ['icon' => 'ri-user-line',           'label' => 'Profile',         'url' => base_url('teacher/profile')],
        ],
    ]);
  ?>
  <!-- Welcome -->
  <div class="md-hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:var(--text-primary);margin:0 0 2px;">
        Welcome, <?= esc(session()->get('user_name')) ?> 👋
      </h2>
      <p style="font-size:15px;color:var(--text-secondary);margin:0;"><?= date('l, F j, Y') ?></p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= base_url('teacher/attendance') ?>" style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,var(--accent),var(--accent-2));color:#fff;border-radius:12px;padding:8px 16px;font-size:15px;font-weight:800;text-decoration:none;box-shadow:var(--shadow-btn);">
        <i class="ri-calendar-check-line"></i> Mark Attendance
      </a>
      <a href="<?= base_url('teacher/students') ?>" style="display:inline-flex;align-items:center;gap:8px;background:var(--accent-light);color:var(--accent);border-radius:12px;padding:8px 16px;font-size:15px;font-weight:800;text-decoration:none;">
        <i class="ri-team-line"></i> My Students
      </a>
      <a href="<?= base_url('teacher/profile') ?>" style="display:inline-flex;align-items:center;gap:8px;background:var(--card-surface);border:1px solid var(--border-default);border-radius:12px;padding:8px 16px;font-size:15px;font-weight:700;color:var(--text-primary);text-decoration:none;">
        <i class="ri-user-line" style="color:var(--accent);"></i> Profile
      </a>
    </div>
  </div>

  <!-- KPIs -->
  <?php
    $totalClasses  = $myClassCount ?? count($schedule);      // V5.9.000 — derived-active classes
    $totalStudents = $myStudentCount ?? array_sum(array_column($schedule, 'enrolled'));   // V5.9.000 — distinct students
    $todayCount    = count($todayClasses);
    $attPct        = $attSummary['attendance_rate'] ?? null;   // same figure as $mAttPct (this month)
    $attPctTxt     = $attPct === null ? '—' : $attPct . '%';
    $attTone       = $attPct === null || $attPct >= 75 ? 'var(--color-success)' : 'var(--color-danger)';
  ?>
  <div class="kpi-row md-hide">
    <div class="ds-kpi"><div class="kpi-icon" style="background:var(--ic-purple);color:var(--accent);"><i class="ri-book-open-line"></i></div><div class="kpi-val"><?= $totalClasses ?></div><div class="kpi-lbl">My Classes</div><div class="kpi-deco" style="background:var(--accent);"></div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:var(--ic-blue);color:var(--color-info);"><i class="ri-user-heart-line"></i></div><div class="kpi-val"><?= $totalStudents ?></div><div class="kpi-lbl">Students</div><div class="kpi-deco" style="background:var(--color-info);"></div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:var(--ic-green);color:var(--color-success);"><i class="ri-calendar-check-line"></i></div><div class="kpi-val" style="color:var(--color-success);"><?= $todayCount ?></div><div class="kpi-lbl">Classes Today</div><div class="kpi-deco" style="background:var(--color-success);"></div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:var(--ic-amber);color:var(--color-warning);"><i class="ri-bar-chart-line"></i></div><div class="kpi-val" style="color:<?= $attTone ?>;"><?= $attPctTxt ?></div><div class="kpi-lbl">Attendance (<?= date('M') ?>)</div><div class="kpi-deco" style="background:var(--color-warning);"></div></div>
  </div>

  <!-- Recent notes -->
  <?php if (!empty($recentNotes)):
    $ntClass = fn($t) => match($t) {
        'feedback' => 'nt-feedback', 'review' => 'nt-review',
        'practice' => 'nt-practice', 'progress'=> 'nt-progress',
        default    => 'nt-default'
    };
  ?>
  <div class="ds-card" style="margin-bottom:20px;">
    <div class="ds-card-hd">
      <h6 class="card-hd-title"><i class="ri-feedback-line" style="color:var(--accent);"></i> Recent Notes &amp; Reviews</h6>
      <a href="<?= base_url('teacher/students') ?>" style="font-size:13.5px;font-weight:700;color:var(--accent);text-decoration:none;">Add notes →</a>
    </div>
    <?php foreach ($recentNotes as $n): ?>
      <div class="frow" style="display:flex;align-items:flex-start;gap:11px;padding:11px 18px;border-top:1px solid var(--border-subtle);">
        <span style="width:32px;height:32px;border-radius:9px;background:var(--ic-purple);color:var(--accent-text);display:flex;align-items:center;justify-content:center;font-size:16px;flex:0 0 auto;"><i class="ri-sticky-note-line"></i></span>
        <div style="flex:1;min-width:0;">
          <div style="font-size:15px;font-weight:700;color:var(--text-primary);">
            <?= esc($n['student_name'] ?: 'Student') ?>
            <span class="<?= $ntClass($n['note_type']) ?>" style="font-size:12.5px;font-weight:800;border-radius:6px;padding:1px 7px;text-transform:capitalize;margin-left:4px;"><?= esc(str_replace('_', ' ', $n['note_type'])) ?></span>
            <?php if (!empty($n['rating'])): ?><span style="color:var(--color-warning);font-size:13px;margin-left:2px;"><?= str_repeat('★', (int)$n['rating']) ?></span><?php endif; ?>
          </div>
          <div style="font-size:14px;color:var(--text-secondary);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($n['body']) ?></div>
        </div>
        <span style="font-size:12.5px;color:var(--text-secondary);white-space:nowrap;"><?= date('M j', strtotime($n['created_at'])) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 340px;gap:18px;" class="td-grid">

    <!-- Today's classes -->
    <div>
      <p class="sl"><i class="ri-sun-line"></i> Today's Classes — <?= date('l') ?></p>
      <?php if (empty($todayClasses)): ?>
        <div style="background:var(--card-surface);border-radius:20px;border:2px dashed var(--border-default);padding:36px;text-align:center;color:var(--text-secondary);">
          <i class="ri-calendar-line" style="font-size:34px;display:block;margin-bottom:10px;opacity:.4;"></i>
          <p style="font-size:16px;font-weight:600;">No classes scheduled for today.</p>
        </div>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;">
          <?php foreach ($todayClasses as $c): ?>
          <div class="td-today" style="background:var(--card-surface);border-radius:18px;border:2px solid var(--accent-light);padding:16px 20px;display:flex;align-items:center;gap:14px;">
            <div style="background:linear-gradient(135deg,var(--accent),var(--accent-2));border-radius:14px;width:52px;height:52px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;flex-shrink:0;">
              <span style="font-size:16px;font-weight:900;"><?= !empty($c['start_time']) ? date('g:i', strtotime($c['start_time'])) : '--' ?></span>
              <span style="font-size:12px;font-weight:700;"><?= !empty($c['start_time']) ? date('A', strtotime($c['start_time'])) : '--' ?></span>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-size:17px;font-weight:800;color:var(--text-primary);"><?= esc($c['name']) ?></div>
              <?php if (!empty($c['location_name'])): ?>
                <div style="font-size:14px;color:var(--text-secondary);margin-top:3px;"><i class="ri-map-pin-line"></i> <?= esc($c['location_name']) ?></div>
              <?php endif; ?>
            </div>
            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex-shrink:0;">
              <div><span style="font-size:18px;font-weight:900;color:var(--text-primary);"><?= $c['enrolled'] ?></span> <span style="font-size:12px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;">students</span></div>
              <a href="<?= base_url('teacher/attendance/mark/' . $c['id'] . '?date=' . date('Y-m-d')) ?>"
                 style="display:inline-flex;align-items:center;gap:4px;background:var(--accent-light);color:var(--accent);border-radius:8px;padding:4px 10px;font-size:13px;font-weight:800;text-decoration:none;">
                <i class="ri-edit-line"></i> Mark
              </a>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- All classes list -->
      <?php if (!empty($schedule)): ?>
      <p class="sl" style="margin-top:24px;"><i class="ri-book-open-line"></i> All My Classes</p>
      <div class="ds-card">
        <?php foreach ($schedule as $c):
          $days    = $c['schedule_day'] ? array_map('trim', explode(',', $c['schedule_day'])) : [];
          $allDays = ['mon','tue','wed','thu','fri','sat','sun'];
        ?>
        <a class="td-cls" href="<?= base_url('teacher/attendance/mark/' . $c['id'] . '?date=' . date('Y-m-d')) ?>"
           style="display:flex;align-items:center;gap:12px;padding:12px 18px;border-top:1px solid var(--border-subtle);text-decoration:none;transition:background .12s;"
           onmouseover="this.style.background='var(--hover-surface)'" onmouseout="this.style.background=''">
          <div style="width:44px;height:44px;border-radius:12px;background:var(--ic-purple);display:flex;align-items:center;justify-content:center;font-size:20px;color:var(--accent);flex-shrink:0;"><i class="ri-music-2-line"></i></div>
          <div style="flex:1;min-width:0;">
            <div style="font-size:15px;font-weight:700;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($c['name']) ?></div>
            <div style="display:flex;gap:3px;margin-top:4px;">
              <?php foreach ($allDays as $d): ?>
                <span style="border-radius:4px;padding:1px 5px;font-size:11px;font-weight:800;text-transform:uppercase;background:<?= in_array($d, $days) ? 'var(--accent-light)' : 'var(--hover-surface)' ?>;color:<?= in_array($d, $days) ? 'var(--accent)' : 'var(--text-faint)' ?>;"><?= substr($d, 0, 2) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
          <?php if (!empty($c['start_time'])): ?>
          <div style="font-size:14px;color:var(--text-secondary);flex-shrink:0;"><?= date('g:i A', strtotime($c['start_time'])) ?></div>
          <?php endif; ?>
          <span style="background:var(--ic-blue);color:var(--color-info);border-radius:8px;padding:2px 8px;font-size:13px;font-weight:700;flex-shrink:0;"><?= $c['enrolled'] ?></span>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Attendance summary -->
    <div>
      <p class="sl"><i class="ri-bar-chart-line"></i> Attendance (<?= date('F Y') ?>)</p>
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-calendar-check-line" style="color:var(--accent);"></i> Summary</h6></div>
        <div style="padding:18px;" id="tAttBox">
          <?php
          $stats = [
            ['Present', $attSummary['present'], 'var(--color-success)', 'var(--bg-success)'],
            ['Absent',  $attSummary['absent'],  'var(--color-danger)',  'var(--bg-danger)'],
            ['Late',    $attSummary['late'],    'var(--color-warning)', 'var(--bg-warning)'],
          ];
          foreach ($stats as [$lbl, $val, $color, $bg]):
          ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border-subtle);">
            <div style="display:flex;align-items:center;gap:10px;">
              <div style="width:10px;height:10px;border-radius:50%;background:<?= $color ?>;"></div>
              <span style="font-size:15px;font-weight:600;color:var(--text-body);"><?= $lbl ?></span>
            </div>
            <span style="background:<?= $bg ?>;color:<?= $color ?>;border-radius:8px;padding:3px 12px;font-size:15px;font-weight:800;"><?= $val ?></span>
          </div>
          <?php endforeach; ?>
          <div style="margin-top:14px;background:var(--bg-primary);border-radius:12px;padding:12px;text-align:center;">
            <div style="font-size:30px;font-weight:900;color:<?= $attTone ?>;"><?= $attPctTxt ?></div>
            <div style="font-size:13px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.7px;">Attendance Rate · <?= date('M') ?></div>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>
<style>@media(max-width:900px){.td-grid{grid-template-columns:1fr!important;}}
/* V5.7.018 — phone layout for this page's own pieces (shared look lives in mobile-dash.css) */
@media(max-width:600px){
  .td .td-grid{gap:0;grid-template-columns:minmax(0,1fr)!important;}
  .td .td-grid > *{min-width:0;}
  .td .td-today{background:rgba(255,255,255,.88)!important;border:1px solid rgba(255,255,255,.95)!important;border-radius:22px!important;padding:12px 14px!important;
    gap:12px!important;box-shadow:0 12px 30px -18px rgba(30,58,138,.35);}
  html[data-bs-theme="dark"] .td .td-today{background:rgba(28,31,37,.82)!important;border-color:rgba(255,255,255,.08)!important;}
  .td .td-today > div:first-child{width:50px!important;height:50px!important;border-radius:50%!important;}
  .td .td-cls{padding:12px 15px!important;border-top:0!important;border-bottom:1px solid rgba(148,163,184,.22);}
  .td .td-cls:last-child{border-bottom:0;}
  .td .td-cls{gap:10px!important;}
  .td .td-cls > div:nth-child(2) > div:last-child{gap:2px!important;flex-wrap:wrap;}
  .td .td-cls > div:nth-child(2) > div:last-child > span{padding:1px 3px!important;font-size:10px!important;}
  .td .td-cls > div:nth-child(3){font-size:12.5px!important;}
  .td .td-cls > div:first-child, .td .frow > span:first-child{border-radius:50%!important;}
}</style>
<?php if ($attSummary['total'] > 0): ?>
<!-- V5.8.300 — phones: the summary becomes a half-donut gauge (mobile-charts.js); desktop keeps the list above -->
<script src="<?= base_url('assets/js/mobile-charts.js?v=' . @filemtime(FCPATH . 'assets/js/mobile-charts.js')) ?>"></script>
<script>
if (window.MC && MC.on) MC.gauge(document.getElementById('tAttBox'), {
  labels: ['Present', 'Late', 'Absent'],
  vals: [<?= (int) $attSummary['present'] ?>, <?= (int) $attSummary['late'] ?>, <?= (int) $attSummary['absent'] ?>],
  colors: ['#16a34a', '#f59e0b', '#ef4444'],
  top: '<?= $attPctTxt ?>', sub: 'attendance rate, <?= date('F') ?>'
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>
