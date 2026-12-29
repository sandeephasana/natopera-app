<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="<?= base_url('assets/css/mobile-dash.css?v=' . @filemtime(FCPATH . 'assets/css/mobile-dash.css')) ?>">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<style>
/* ═══════════════════════════════════════════════════════
   Student Dashboard — identical layout to Employee Dashboard
   Palette: Soft violet · Warm white · Amber · Rose · Sage
═══════════════════════════════════════════════════════ */

.emp-dash {
  font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;
  background: #f5f6f8;
  min-height: 100vh;
  padding: 20px 22px 60px;
}

.s-label {
  font-size: 12.5px; font-weight: 800; letter-spacing: 1.4px;
  text-transform: uppercase; color: #000;
  display: flex; align-items: center; gap: 10px;
  margin: 0 0 12px;
}
.s-label::after { content:''; flex:1; height:1px; background:#e5e8f2; }

.e-card {
  background: #fff; border-radius: 20px;
  border: 1px solid #e5e7eb;
  box-shadow: 0 2px 18px rgba(17, 24, 39,.06);
  overflow: hidden;
}
.e-card-hd {
  padding: 15px 20px 13px;
  border-bottom: 1px solid #f1f2f4;
  display: flex; align-items: center; justify-content: space-between; gap: 10px;
}
.e-card-hd-title {
  font-size: 15px; font-weight: 800; color: #111111; margin: 0;
  display: flex; align-items: center; gap: 8px;
}
.e-card-hd-sub { font-size: 13px; color: #000; margin: 2px 0 0; }

/* ─── UPCOMING STRIP ── identical to employee ─── */
.upcoming-wrap {
  display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px;
  margin-bottom: 18px;
}
@media(max-width:1100px){ .upcoming-wrap{ grid-template-columns: 1fr 1fr; } }
@media(max-width:600px) { .upcoming-wrap{ grid-template-columns: 1fr; } }

.up-ann-row {
  display: flex; align-items: center; gap: 12px;
  padding: 11px 18px; border-bottom: 1px solid #f0fdf4;
  transition: background .12s;
}
.up-ann-row:last-child { border-bottom: none; }
.up-ann-row:hover { background: #f0fdf4; }
.up-ann-ini {
  width: 38px; height: 38px; border-radius: 50%; flex-shrink: 0;
  background: linear-gradient(135deg, #bbf7d0, #6ee7b7);
  display: flex; align-items: center; justify-content: center;
  font-size: 15px; font-weight: 800; color: #065f46;
}
.up-ann-badge {
  margin-left: auto; flex-shrink: 0;
  background: linear-gradient(135deg, #059669, #10b981);
  color: #fff; border-radius: 20px;
  padding: 3px 9px; font-size: 12.5px; font-weight: 800;
  white-space: nowrap;
}

.up-bday-row {
  display: flex; align-items: center; gap: 12px;
  padding: 11px 18px; border-bottom: 1px solid #f3f4f6;
  transition: background .12s;
}
.up-bday-row:last-child { border-bottom: none; }
.up-bday-row:hover { background: #f7fafd; }
.up-av-ini {
  width: 38px; height: 38px; border-radius: 50%; flex-shrink: 0;
  background: var(--accent-grad);
  display: flex; align-items: center; justify-content: center;
  font-size: 15px; font-weight: 800; color: #fff;
}
.up-name { font-size: 15px; font-weight: 700; color: #111111; margin: 0; }
.up-meta { font-size: 13px; color: #000; margin: 1px 0 0; }

.up-hol-row {
  display: flex; align-items: center; gap: 14px;
  padding: 11px 18px; border-bottom: 1px solid #f3f4f6;
  transition: background .12s;
}
.up-hol-row:last-child { border-bottom: none; }
.up-hol-row:hover { background: #fff9f5; }
.up-hol-cal {
  width: 44px; flex-shrink: 0; text-align: center;
  background: linear-gradient(135deg,#fde68a,#fca5a5);
  border-radius: 12px; padding: 6px 4px;
}
.up-hol-mo { font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #92400e; letter-spacing:.5px; }
.up-hol-dd { font-size: 24px; font-weight: 900; color: #7c2d12; line-height: 1.05; }
.up-hol-name { font-size: 15px; font-weight: 700; color: #111111; margin:0; }
.up-hol-dow  { font-size: 13px; color: #000; margin: 1px 0 0; }
.up-empty { padding: 18px 20px; font-size: 14.5px; color: #000; text-align: center; }

.hd-chip {
  display: inline-flex; align-items: center; gap: 5px;
  border-radius: 20px; padding: 3px 11px;
  font-size: 13px; font-weight: 700;
}

/* ─── PROFILE HERO ── identical to employee ─── */
.prof-hero {
  background: #fff; border-radius: 24px;
  border: 1px solid #e5e7eb;
  box-shadow: 0 4px 32px rgba(17, 24, 39,.09);
  overflow: hidden; margin-bottom: 18px;
}
.prof-cover {
  height: 120px;
  background: linear-gradient(135deg, #2563eb 0%, #0ea5e9 40%, #475569 80%, #f59e0b 100%);
  position: relative;
}
.prof-cover-pattern {
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 20% 50%, rgba(255,255,255,.12) 0%, transparent 50%),
    radial-gradient(circle at 80% 20%, rgba(255,255,255,.10) 0%, transparent 40%);
}
.prof-main {
  display: flex; align-items: flex-start; gap: 24px;
  padding: 0 28px 24px; flex-wrap: wrap;
}
.prof-av-wrap { flex-shrink: 0; margin-top: -44px; position: relative; z-index: 1; }
.prof-av {
  width: 200px; height: 200px; border-radius: 50%;
  border: 4px solid #fff;
  box-shadow: 0 4px 20px rgba(17, 24, 39,.20);
  object-fit: cover; object-position: top;
  background: var(--accent-grad);
  display: flex; align-items: center; justify-content: center;
  font-size: 38px; color: #fff; font-weight: 900;
}
.prof-av img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; object-position: top; }
.prof-status-dot {
  position: absolute; bottom: 4px; right: 4px;
  width: 18px; height: 18px; border-radius: 50%;
  border: 3px solid #fff;
}
@keyframes statusPulse { 0%,100%{box-shadow:0 0 0 0 rgba(34,197,94,.45)} 50%{box-shadow:0 0 0 5px rgba(34,197,94,0)} }

.prof-info { flex: 1; min-width: 200px; padding-top: 14px; }
.prof-name  { font-size: 24px; font-weight: 900; color: #111111; margin: 0 0 2px; letter-spacing: -.4px; }
.prof-role  { font-size: 15px; color: #7a8089; font-weight: 600; margin: 0 0 12px; }
.prof-tags  { display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 14px; }
.prof-tag {
  display: inline-flex; align-items: center; gap: 6px;
  background: #f0f9ff; border: 1px solid #e4eff6;
  color: #075985; border-radius: 20px;
  padding: 4px 12px; font-size: 13.5px; font-weight: 600;
}
.prof-tag.orange { background: #fff7ed; border-color: #fed7aa; color: #c2410c; }
.prof-tag.green  { background: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
.prof-tag.blue   { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
.prof-tag.rose   { background: #fff1f2; border-color: #fecdd3; color: #be123c; }
.prof-contact { display: flex; flex-wrap: wrap; gap: 16px; }
.prof-contact-item { display: flex; align-items: center; gap: 6px; font-size: 14px; color: #7a8089; font-weight: 500; }
.prof-contact-item i { font-size: 16px; color:#0369a1; }
/* V2.6.003 — a missing mandatory field must read as an ACTION, not as muted
   filler, so it gets the same amber warning treatment used elsewhere. */
.prof-miss { background:#fffbeb; border:1px solid #fde68a; border-radius:999px; padding:3px 11px;
             color:#b45309 !important; font-weight:800 !important; text-decoration:none; }
.prof-miss i { color:#d97706 !important; }
.prof-miss:hover { background:#fef3c7; color:#92400e !important; }

.prof-actions-col { display: flex; flex-direction: column; align-items: flex-end; gap: 12px; padding-top: 14px; margin-left: auto; }

.timer-card {
  background: linear-gradient(135deg, #111827, #1e3a8a);
  border-radius: 16px; padding: 14px 20px; text-align: center; min-width: 160px;
  box-shadow: 0 6px 24px rgba(56, 156, 202,.25);
}
.timer-val  { font-size: 30px; font-weight: 900; color: #fff; letter-spacing: -1px; line-height: 1; }
.timer-lbl  { font-size: 12px; font-weight: 700; color: rgba(255,255,255,.5); text-transform: uppercase; letter-spacing: .6px; margin-top: 4px; }
.timer-live { display: flex; align-items: center; justify-content: center; gap: 6px; margin-top: 6px; }
.t-dot { width: 7px; height: 7px; border-radius: 50%; background: #22c55e; animation: statusPulse 2s infinite; }
.t-dot.off { background: #000; animation: none; }
.timer-live span { font-size: 12.5px; color: rgba(255,255,255,.45); }

.ac-btn {
  display: inline-flex; align-items: center; gap: 7px;
  padding: 9px 20px; border-radius: 12px;
  font-size: 15px; font-weight: 700;
  border: none; cursor: pointer; text-decoration: none;
  transition: all .2s; white-space: nowrap;
}
.ac-btn-in   { background: linear-gradient(135deg,#22c55e,#16a34a); color:#fff; box-shadow:0 4px 14px rgba(34,197,94,.35); }
.ac-btn-out  { background: linear-gradient(135deg,#f59e0b,#d97706); color:#fff; box-shadow:0 4px 14px rgba(245,158,11,.35); }
.ac-btn-link { background: #f5f6f8; color: #075985; border: 1.5px solid #e4eff6; }
.ac-btn-in:hover   { transform:translateY(-2px); box-shadow:0 6px 20px rgba(34,197,94,.4); color:#fff; }
.ac-btn-out:hover  { transform:translateY(-2px); color:#fff; }
.ac-btn-link:hover { background: #e0f2fe; color: #075985; }

.prof-footer {
  background: #f7fafd; border-top: 1px solid #eeecfb;
  display: flex; flex-wrap: wrap; gap: 0; align-items: stretch;
}
.pf-item {
  display: flex; align-items: center; gap: 8px;
  padding: 11px 22px; border-right: 1px solid #eeecfb;
  font-size: 14px; color: #7a8089; font-weight: 500;
}
.pf-item:last-child { border-right: none; }
.pf-item strong { color: #111111; font-weight: 800; }
.pf-item i { font-size: 16px; color:#0369a1; }
.pf-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }

/* ─── CONTENT GRID ── identical to employee ─── */
.content-grid { display:grid; grid-template-columns:8fr 4fr; gap:14px; }
@media(max-width:1200px){ .content-grid{ grid-template-columns:1fr; } }

.wl-tbl { width:100%; border-collapse:collapse; }
.wl-tbl thead th {
  background:#f7fafd; font-size:12.5px; font-weight:800;
  text-transform:uppercase; letter-spacing:.6px; color:#000;
  padding:10px 18px; border-bottom:1px solid #eef5fa;
}
.wl-tbl tbody td {
  padding:12px 18px; border-bottom:1px solid #f7fafc;
  font-size:15px; color:#111111; vertical-align:middle;
}
.wl-tbl tbody tr:last-child td { border-bottom:none; }
.wl-tbl tbody tr:hover td { background:#f7fafd; }

.pill {
  display:inline-flex; align-items:center; gap:4px;
  border-radius:20px; padding:3px 10px;
  font-size:13px; font-weight:700;
}
.pill-violet  { background:#f0f9ff; color:#0369a1; }
.pill-green   { background:#f0fdf4; color:#15803d; }
.pill-amber   { background:#fffbeb; color:#92400e; }
.pill-rose    { background:#fff1f2; color:#be123c; }
.pill-slate   { background:#f1f5f9; color:#475569; }
.pill-blue    { background:#eff6ff; color:#1d4ed8; }

.att-strip { display:flex; gap:0; }
.att-block { flex:1; text-align:center; padding:15px 10px; border-right:1px solid #f3f4f6; }
.att-block:last-child { border-right:none; }
.att-n { font-size:28px; font-weight:900; line-height:1; }
.att-l { font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#000; margin-top:3px; }

.dleg-row { display:flex; align-items:center; gap:9px; margin-bottom:8px; }
.dleg-row:last-child { margin-bottom:0; }
.dleg-dot { width:9px; height:9px; border-radius:50%; flex-shrink:0; }
.dleg-lbl { font-size:14px; color:#7a8089; flex:1; }
.dleg-val { font-size:14px; font-weight:800; color:#111111; }

.e-empty { text-align:center; padding:32px 16px; color:#000; }
.e-empty i { font-size:calc(2.5rem + 2px); display:block; margin-bottom:8px; opacity:.4; }
.e-empty p { font-size:14.5px; margin:0; }

.va-link { font-size:14px; font-weight:700; color:#0369a1; text-decoration:none; display:inline-flex; align-items:center; gap:3px; transition:gap .15s; }
.va-link:hover { gap:6px; color:#0369a1; }

.mb14 { margin-bottom:14px; }
/* V5.7.018 — phone layout for this page's own rows (shared look lives in mobile-dash.css) */
@media (max-width:600px) {
  .emp-dash .upcoming-wrap { gap: 0; margin-bottom: 0; }
  .emp-dash :is(.up-ann-row, .up-hol-row, .up-bday-row) { padding: 12px 15px; border-bottom: 1px solid rgba(148,163,184,.22); }
  .emp-dash :is(.up-ann-row, .up-hol-row, .up-bday-row):last-child { border-bottom: 0; }
  .emp-dash .up-av-ini, .emp-dash .up-hol-cal { border-radius: 50% !important; }
  .emp-dash .e-card-hd-sub { color: var(--text-secondary); }
  .emp-dash .att-strip { gap: 8px; padding: 4px 13px 13px; }
  .emp-dash .att-block { border: 0 !important; border-radius: 16px; background: #f6f9fd; padding: 12px 6px; }
  .emp-dash .wl-tbl thead th, .emp-dash .wl-tbl tbody td { padding: 10px 12px; }
  .emp-dash .wl-tbl thead th { background: transparent; }
  /* Recent Attendance: table → stacked rows (class on top, status · note · date below) */
  .emp-dash.mdash .table-responsive .wl-tbl thead { display: none; }
  .emp-dash.mdash .table-responsive .wl-tbl, .emp-dash.mdash .table-responsive .wl-tbl tbody { display: block; }
  .emp-dash.mdash .table-responsive .wl-tbl tr { display: grid; grid-template-columns: auto minmax(0,1fr) auto; align-items: center;
    gap: 8px 10px; padding: 12px 15px; border-bottom: 1px solid rgba(148,163,184,.22); }
  .emp-dash.mdash .table-responsive .wl-tbl tr:last-child { border-bottom: 0; }
  .emp-dash.mdash .table-responsive .wl-tbl td { display: block; padding: 0 !important; border: 0 !important; min-width: 0 !important; background: none !important; }
  .emp-dash.mdash .table-responsive .wl-tbl td:first-child { grid-column: 1 / -1; white-space: normal; }
  .emp-dash.mdash .table-responsive .wl-tbl td:first-child .pill { white-space: normal; display: inline-block; line-height: 1.3; text-align: left; }
  .emp-dash.mdash .table-responsive .wl-tbl td:nth-child(3) { max-width: none !important; color: var(--text-secondary) !important; }
  .emp-dash.mdash .table-responsive .wl-tbl td:last-child { text-align: right; color: var(--text-secondary) !important; }
  .emp-dash .wk-empty { padding: 18px 15px 22px; text-align: center; color: var(--text-secondary); font-size: 15px; }
}
.mb18 { margin-bottom:18px; }
</style>

<?php
$hour  = (int) date('H');
$greet = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
$attTotal   = $attSummary['total']   ?? 0;
$attPresent = $attSummary['present'] ?? 0;
$attAbsent  = $attSummary['absent']  ?? 0;
$attLate    = $attSummary['late']    ?? 0;
// MetricRules: late = attended, excused not counted; null ("—") when nothing to count.
// $attPct = THIS MONTH (timer card + chart, labelled with the month);
// $attendancePct = overall (KPI + header tag), same figure as Student 360 / parent portal.
$attPct     = \App\Services\MetricRules::attendanceRate($attPresent, $attLate, $attAbsent, $attSummary['excused'] ?? 0, 0);
$attPctTxt  = $attPct === null ? '—' : (int) $attPct . '%';
$profileSrc = !empty($student['avatar']) && file_exists(FCPATH . $student['avatar'])
    ? base_url($student['avatar'])
    : (!empty($student['profile_pic']) && file_exists(FCPATH . $student['profile_pic'])
        ? base_url($student['profile_pic'])
        : null);
?>

<div class="emp-dash mdash md-light">

<?php
  // V5.7.018 — phone-only header (partials/mobile_hero). The desktop profile hero and KPI strip are hidden on phones.
  $mMissing = [];
  if (empty($student['dob']) || student_age($student['dob'] ?? null) === null) { $mMissing[] = 'date of birth'; }
  if (!valid_grade_level($student['grade_level'] ?? null)) { $mMissing[] = 'grade'; }
  if ($totalFeesDue > 0) {
      $mBanner = ['tone' => 'warn', 'icon' => 'ri-bill-line', 'title' => '$' . number_format($totalFeesDue, 0) . ' in fees due', 'text' => 'Tap to see your invoices and pay.', 'url' => base_url('student/fees')];
  } elseif ($mMissing) {
      $mBanner = ['tone' => 'warn', 'icon' => 'ri-user-settings-line', 'title' => 'Complete your profile', 'text' => 'Add your ' . implode(' and ', $mMissing) . '.', 'url' => base_url('student/profile')];
  } elseif ($attendancePct !== null && $attendancePct < 75) {
      $mBanner = ['tone' => 'warn', 'icon' => 'ri-calendar-close-line', 'title' => 'Attendance below 75%', 'text' => 'You are at ' . $attendancePct . '%. Try not to miss the next classes.', 'url' => base_url('student/classes')];
  } else {
      $mBanner = ['tone' => 'ok', 'icon' => 'ri-sparkling-2-fill', 'title' => "You're all set", 'text' => 'No fees due' . ($attendancePct !== null ? ' · attendance ' . $attendancePct . '%' : '') . '.'];
  }
  echo view('partials/mobile_hero', [
      'pill'     => ['icon' => 'ri-building-line', 'text' => $student['school_name'] ?? 'My school'],
      'avatar'   => ['img' => $profileSrc, 'initial' => $student['first_name'] ?? 'S', 'href' => base_url('student/profile')],
      'greeting' => ($hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening')) . ', ' . ($student['first_name'] ?? ''),
      'sub'      => "Here's your dance week at a glance.",
      'stats'    => [
          ['icon' => 'ri-book-open-line',      'tone' => 'blue',  'value' => (int) $totalClasses, 'label' => 'Classes', 'url' => base_url('student/classes')],
          ['icon' => 'ri-calendar-check-line', 'tone' => 'green', 'value' => $attendancePct === null ? '—' : $attendancePct . '%', 'label' => 'Attendance'],
          ['icon' => 'ri-wallet-3-line',       'tone' => $totalFeesDue > 0 ? 'red' : 'slate', 'value' => '$' . number_format($totalFeesDue, 0), 'label' => 'Fees due', 'url' => base_url('student/fees')],
          ['icon' => 'ri-time-line',           'tone' => 'amber', 'value' => (int) $upcomingClasses, 'label' => 'Upcoming classes'],
          ['icon' => 'ri-mic-2-line',          'tone' => 'sky',   'value' => (int) $upcomingEvents, 'label' => 'Upcoming events', 'url' => base_url('student/calendar')],
      ],
      'banner'   => $mBanner,
      'actions'  => [
          ['icon' => 'ri-book-open-line', 'label' => 'My Classes',     'url' => base_url('student/classes'), 'primary' => true],
          ['icon' => 'ri-bill-line',      'label' => 'Fees',           'url' => base_url('student/fees')],
          ['icon' => 'ri-medal-line',     'label' => 'My Performance', 'url' => base_url('student/report-card')],
          ['icon' => 'ri-store-2-line',   'label' => 'Store',          'url' => base_url('student/store')],
      ],
  ]);
?>

<!-- ══════ PROFILE HERO ══════ -->
<div class="s-label md-hide">My Profile</div>
<div class="prof-hero mb18 md-hide">

    <div class="prof-cover"><div class="prof-cover-pattern"></div></div>

    <div class="prof-main">

        <!-- Avatar -->
        <div class="prof-av-wrap">
            <div class="prof-av">
                <?php if ($profileSrc): ?>
                    <img src="<?= $profileSrc ?>?v=<?= time() ?>" alt="Avatar">
                <?php else: ?>
                    <?= strtoupper(substr($student['first_name'] ?? 'S', 0, 1)) ?>
                <?php endif; ?>
            </div>
            <div class="prof-status-dot"
                 style="background:<?= $student['status']==='active' ? '#22c55e' : '#000' ?>;
                        <?= $student['status']==='active' ? 'animation:statusPulse 2s infinite;' : '' ?>">
            </div>
        </div>

        <!-- Info -->
        <div class="prof-info">
            <div class="prof-name"><?= esc($student['first_name'] . ' ' . $student['last_name']) ?></div>
            <div class="prof-role">Student
                <?php if (!empty($student['uid'])): ?>
                    &nbsp;·&nbsp;<span style="font-weight:600;color:#000;"><?= esc($student['uid']) ?></span>
                <?php endif; ?>
            </div>
            <div class="prof-tags">
                <span class="prof-tag"><i class="ri-building-line"></i><?= esc($student['school_name'] ?? 'School') ?></span>
                <span class="prof-tag blue"><i class="ri-book-open-line"></i><?= count($classes) ?> class<?= count($classes)!=1?'es':'' ?></span>
                <span class="prof-tag green"><i class="ri-calendar-check-line"></i><?= $attendancePct === null ? '—' : (int) $attendancePct . '%' ?> attendance</span>
                <?php if ($totalFeesDue > 0): ?>
                <span class="prof-tag rose"><i class="ri-bill-line"></i>$<?= number_format($totalFeesDue,0) ?> due</span>
                <?php else: ?>
                <span class="prof-tag orange"><i class="ri-checkbox-circle-line"></i>Fees clear</span>
                <?php endif; ?>
            </div>
            <div class="prof-contact">
                <div class="prof-contact-item"><i class="ri-mail-line"></i><?= esc($student['parent_email'] ?? '') ?></div>
                <?php if (!empty($student['phone'])): ?>
                <div class="prof-contact-item"><i class="ri-phone-line"></i><?= esc($student['phone']) ?></div>
                <?php endif; ?>
                <div class="prof-contact-item"><i class="ri-history-line"></i>Since <?= date('M Y', strtotime($student['created_at'])) ?></div>
                <?php
                  // V2.6.002 — DOB / Age / Grade from the row the header already
                  // loads ($student). No extra query, and age is derived by the
                  // shared student_age() helper — never stored.
                  $sAge = student_age($student['dob'] ?? null);
                ?>
                <?php if (!empty($student['dob']) && $sAge !== null): ?>
                    <div class="prof-contact-item"><i class="ri-cake-2-line"></i>DOB: <?= esc(date('d M Y', strtotime($student['dob']))) ?></div>
                    <div class="prof-contact-item"><i class="ri-user-heart-line"></i>Age: <?= (int) $sAge ?></div>
                <?php else: ?>
                    <a class="prof-contact-item prof-miss" href="<?= base_url('student/profile') ?>" title="Add your date of birth"><i class="ri-error-warning-line"></i>DOB not added</a>
                <?php endif; ?>
                <?php if (valid_grade_level($student['grade_level'] ?? null)): ?>
                    <div class="prof-contact-item"><i class="ri-graduation-cap-line"></i>Grade: <?= esc(grade_label($student['grade_level'])) ?></div>
                <?php else: ?>
                    <a class="prof-contact-item prof-miss" href="<?= base_url('student/profile') ?>" title="Add your grade / class"><i class="ri-error-warning-line"></i>Grade/Class not added</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Actions col -->
        <div class="prof-actions-col">
            <!-- Attendance rate card — replaces timer -->
            <div class="timer-card">
                <div class="timer-val"><?= $attPctTxt ?></div>
                <div class="timer-lbl">Attendance — <?= date('M Y') ?></div>
                <div class="timer-live">
                    <span class="t-dot <?= $attPct !== null && $attPct < 75 ? 'off' : '' ?>"></span>
                    <span><?= $attPct === null ? 'No sessions yet' : ($attPct >= 75 ? 'Good standing' : 'Below 75%') ?></span>
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap justify-content-end">
                <a href="<?= base_url('student/classes') ?>" class="ac-btn ac-btn-in">
                    <i class="ri-book-open-line"></i> My Classes
                </a>
                <a href="<?= base_url('student/fees') ?>" class="ac-btn ac-btn-link">
                    <i class="ri-bill-line"></i> Fees
                </a>
                <a href="<?= base_url('student/report-card') ?>" class="ac-btn ac-btn-link">
                    <i class="ri-medal-line"></i> My Performance
                </a>
                <a href="<?= base_url('student/store') ?>" class="ac-btn ac-btn-link">
                    <i class="ri-store-2-line"></i> Store
                </a>
            </div>
        </div>

    </div>

    <!-- Footer bar -->
    <div class="prof-footer">
        <div class="pf-item"><i class="ri-book-open-line"></i>Classes: <strong><?= count($classes) ?> active</strong></div>
        <div class="pf-item"><i class="ri-calendar-check-line"></i>Present: <strong><?= $attPresent ?> days</strong></div>
        <div class="pf-item"><i class="ri-close-circle-line"></i>Absent: <strong><?= $attAbsent ?> days</strong></div>
        <div class="pf-item"><i class="ri-time-line"></i>Late: <strong><?= $attLate ?> days</strong></div>
        <div class="pf-item"><i class="ri-bill-line"></i>Fees Due: <strong style="color:<?= $totalFeesDue>0?'#ef4444':'#15803d' ?>;">$<?= number_format($totalFeesDue,0) ?></strong></div>
    </div>
</div>

<!-- ══════ HEADLINE KPI CARDS ══════ -->
<style>
.s-kpis { display:grid; grid-template-columns:repeat(5,1fr); gap:14px; margin-bottom:18px; }
@media(max-width:1100px){ .s-kpis { grid-template-columns:repeat(3,1fr); } }
@media(max-width:600px){ .s-kpis { grid-template-columns:repeat(2,1fr); } }
.s-kpi { background:#fff; border:1px solid #e5e7eb; border-radius:18px; box-shadow:0 2px 18px rgba(17, 24, 39,.06); padding:16px 18px; display:flex; align-items:center; gap:13px; text-decoration:none; transition:transform .15s,box-shadow .15s; }
.s-kpi:hover { transform:translateY(-2px); box-shadow:0 8px 22px rgba(17, 24, 39,.12); }
.s-kpi .ic { width:44px; height:44px; border-radius:13px; display:flex; align-items:center; justify-content:center; font-size:22px; flex:0 0 auto; }
.s-kpi .v { font-size:25px; font-weight:900; line-height:1; color:#111111; }
.s-kpi .l { font-size:12.5px; font-weight:800; color:#000; text-transform:uppercase; letter-spacing:.5px; margin-top:5px; }
</style>
<div class="s-kpis md-hide">
  <a class="s-kpi" href="<?= base_url('student/classes') ?>">
    <span class="ic" style="background:#e0f2fe;color:#0369a1;"><i class="ri-book-open-line"></i></span>
    <div><div class="v"><?= (int) $totalClasses ?></div><div class="l">Total Classes</div></div>
  </a>
  <div class="s-kpi">
    <span class="ic" style="background:#d1fae5;color:#059669;"><i class="ri-calendar-check-line"></i></span>
    <div><div class="v" style="color:<?= $attendancePct === null ? '#000' : '#059669' ?>;"><?= $attendancePct === null ? '—' : $attendancePct . '%' ?></div><div class="l">Attendance</div></div>
  </div>
  <a class="s-kpi" href="<?= base_url('student/fees') ?>">
    <span class="ic" style="background:#fee2e2;color:#ef4444;"><i class="ri-wallet-3-line"></i></span>
    <div><div class="v" style="color:<?= $totalFeesDue > 0 ? '#ef4444' : '#111111' ?>;">$<?= number_format($totalFeesDue, 0) ?></div><div class="l">Due</div></div>
  </a>
  <div class="s-kpi">
    <span class="ic" style="background:#fef3c7;color:#d97706;"><i class="ri-time-line"></i></span>
    <div><div class="v" style="color:#d97706;"><?= (int) $upcomingClasses ?></div><div class="l">Upcoming Classes</div></div>
  </div>
  <a class="s-kpi" href="<?= base_url('student/calendar') ?>">
    <span class="ic" style="background:#f1f5f9;color:#475569;"><i class="ri-mic-2-line"></i></span>
    <div><div class="v" style="color:#475569;"><?= (int) $upcomingEvents ?></div><div class="l">Upcoming Events</div></div>
  </a>
</div>

<!-- ══════ EVENT COSTUME / PRODUCT REQUIREMENTS (V2.6.000) ══════ -->
<?php if (!empty($eventProducts)): ?>
<style>
.ep-card{background:#fff;border:1px solid #e5e7eb;border-radius:18px;box-shadow:0 2px 18px rgba(17, 24, 39,.06);overflow:hidden;margin-bottom:18px;}
.ep-row{display:flex;gap:14px;padding:15px 18px;border-bottom:1px solid #f1f2f4;flex-wrap:wrap;align-items:flex-start;}
.ep-row:last-child{border-bottom:none;}
.ep-ic{width:42px;height:42px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:21px;flex:0 0 auto;}
.ep-main{flex:1 1 240px;min-width:0;}
.ep-ttl{font-size:15.5px;font-weight:800;color:#111111;line-height:1.35;}
.ep-sub{font-size:14px;color:#000;margin-top:3px;}
.ep-meta{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;}
.ep-tag{border-radius:7px;padding:3px 9px;font-size:13px;font-weight:800;background:#f3f4f6;color:#4b5563;white-space:nowrap;}
.ep-tag.rent{background:#e0f2fe;color:#0369a1;}
.ep-tag.buy{background:#dbeafe;color:#1d4ed8;}
.ep-tag.due{background:#fee2e2;color:#b91c1c;}
.ep-tag.paid{background:#d1fae5;color:#047857;}
.ep-tag.ret{background:#fef3c7;color:#92400e;}
.ep-act{flex:0 0 auto;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.ep-btn{display:inline-flex;align-items:center;gap:6px;background:var(--accent-grad);color:#fff;border-radius:10px;padding:9px 16px;font-size:14.5px;font-weight:800;text-decoration:none;white-space:nowrap;}
.ep-btn.ghost{background:#f3f4f6;color:#4b5563;}
@media(max-width:600px){.ep-act{width:100%;}.ep-btn{width:100%;justify-content:center;}}

/* ═══════════════════════════════════════════════════════════════════════════
   V3.7.000 — MOBILE RESPONSIVE PASS (Student Dashboard only).
   Every rule is scoped under .emp-dash, which wraps this page and is used in
   NO other view — so the admin / school / parent dashboards and the other
   student pages cannot be affected. Desktop is untouched: nothing here applies
   above 640px. Presentation only — no markup, data or behaviour changes.
   ═══════════════════════════════════════════════════════════════════════════ */
@media (max-width: 640px) {
  /* The page was wider than the viewport, which clipped badges, the attendance
     card, the action buttons and the KPI values off the right edge. */
  .emp-dash { padding: 12px 12px 40px; overflow-x: hidden; }
  .emp-dash * { min-width: 0; }
  .emp-dash img, .emp-dash svg { max-width: 100%; }

  /* ── Profile header ── */
  .emp-dash .prof-cover { height: 76px; }
  .emp-dash .prof-main  { padding: 0 14px 14px; gap: 12px; flex-direction: column; align-items: stretch; }
  .emp-dash .prof-av-wrap { margin-top: -34px; align-self: flex-start; }
  .emp-dash .prof-av { width: 88px; height: 88px; font-size: 32px; border-width: 3px; }
  .emp-dash .prof-status-dot { width: 14px; height: 14px; border-width: 2px; }
  .emp-dash .prof-info { padding-top: 0; min-width: 0; width: 100%; }
  .emp-dash .prof-name { font-size: 21px; }
  .emp-dash .prof-role { margin-bottom: 9px; }
  .emp-dash .prof-tags { gap: 6px; margin-bottom: 10px; }
  .emp-dash .prof-tag  { font-size: 13px; padding: 4px 9px; }
  .emp-dash .prof-contact { gap: 8px 12px; }
  .emp-dash .prof-contact-item { font-size: 13.5px; }

  /* Actions: full-width column, buttons in a clean 2-up grid (req. 3). */
  .emp-dash .prof-actions-col { width: 100%; margin-left: 0; align-items: stretch; padding-top: 4px; gap: 10px; }
  .emp-dash .prof-actions-col .d-flex { display: grid !important; grid-template-columns: 1fr 1fr; gap: 8px; }
  .emp-dash .ac-btn { width: 100%; justify-content: center; padding: 10px 8px; font-size: 14.5px; }
  .emp-dash .timer-card { width: 100%; min-width: 0; padding: 12px 14px; }
  .emp-dash .timer-val { font-size: 26px; }

  /* Footer strip: 2-up grid instead of one clipped row. */
  .emp-dash .prof-footer { display: grid; grid-template-columns: 1fr 1fr; }
  .emp-dash .pf-item { padding: 9px 12px; font-size: 13.5px; border-right: 1px solid #eeecfb; border-bottom: 1px solid #eeecfb; }
  .emp-dash .pf-item:nth-child(2n) { border-right: none; }

  /* ── KPI cards: 2-up, consistent height and type ── */
  .emp-dash .s-kpis { grid-template-columns: repeat(2, 1fr); gap: 10px; }
  .emp-dash .s-kpi  { padding: 13px 12px; gap: 10px; min-height: 72px; border-radius: 15px; }
  .emp-dash .s-kpi .ic { width: 36px; height: 36px; border-radius: 11px; font-size: 19px; }
  .emp-dash .s-kpi .v  { font-size: 21px; }
  .emp-dash .s-kpi .l  { font-size: 11.5px; letter-spacing: .3px; }

  /* ── Section rhythm: the screenshot showed large dead gaps ── */
  .emp-dash .s-label { margin: 16px 0 8px; }
  .emp-dash .e-card  { margin-bottom: 12px; border-radius: 16px; }
  .emp-dash .e-card-hd { padding: 12px 14px; }
  .emp-dash .e-card-hd-title { font-size: 15px; }
  .emp-dash .content-grid { gap: 12px; }

  /* ── Required for Events ── */
  .emp-dash .ep-row { padding: 13px 14px; gap: 11px; }
  .emp-dash .ep-ic  { width: 36px; height: 36px; font-size: 19px; border-radius: 11px; }
  .emp-dash .ep-main { flex: 1 1 100%; }
  .emp-dash .ep-ttl { font-size: 15px; }
  .emp-dash .ep-sub { font-size: 13.5px; }
  .emp-dash .ep-tag { font-size: 12.5px; padding: 3px 8px; }
  .emp-dash .ep-act { flex-direction: column; gap: 8px; }

  /* ── Charts: let Apex resize into the card instead of overflowing ── */
  .emp-dash .apexcharts-canvas { max-width: 100% !important; }
  .emp-dash .chart-wrap, .emp-dash #weeklyAttChart, .emp-dash #attDonut { max-width: 100%; overflow: hidden; }

  /* ── Tables (Fees Due / Recent Attendance): scroll inside the card only, and
        never let a money value wrap or truncate. ── */
  .emp-dash .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
  .emp-dash .table-responsive table { width: 100%; }
  .emp-dash .table-responsive td, .emp-dash .table-responsive th { white-space: nowrap; font-size: 14px; padding: 9px 10px; }
  .emp-dash .table-responsive td:first-child, .emp-dash .table-responsive th:first-child { white-space: normal; min-width: 130px; }

  /* Upcoming class / event names carry inline nowrap+ellipsis; on a phone that
     hides most of the title, so allow a clean 2-line wrap instead (req. 7). */
  .emp-dash .up-name {
    white-space: normal !important; overflow: hidden !important; text-overflow: clip !important;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    line-height: 1.32; font-size: 14.5px;
  }

  /* Empty states were taller than the content they replaced. */
  .emp-dash .e-card .cc-empty-state, .emp-dash .empty-row { padding: 18px 14px; }
}

/* Very narrow phones (320px): keep 2 KPI columns but tighten type so nothing
   truncates; single-column only for the action buttons. */
@media (max-width: 360px) {
  .emp-dash .prof-name { font-size: 19.5px; }
  .emp-dash .s-kpi .v { font-size: 19px; }
  .emp-dash .s-kpi .ic { width: 32px; height: 32px; font-size: 17px; }
  .emp-dash .s-kpi .l { font-size: 11px; }
  .emp-dash .pf-item { font-size: 13px; padding: 8px 10px; }
}
</style>
<div class="s-label">Required for Events</div>
<div class="ep-card">
  <?php foreach ($eventProducts as $ep):
      $isRental = ($ep['kind'] ?? '') === 'rental';
      // Money: the live invoice balance when there is one (purchases), else the
      // assignment's own amount (rentals have no invoice in this flow).
      $due  = $ep['order_id'] !== null ? (float) $ep['due_amount'] : (float) $ep['amount'];
      $paid = $ep['order_id'] !== null && (string) $ep['order_status'] === 'paid';
      $title = $isRental ? 'Costume Required' : 'School Resource Required';

      // ── V2.6.001 — primary action, derived from the EXISTING data only ──
      // Purchase: ProductIssueService already raised the invoice, so an unpaid
      //   order routes straight into the existing student payment screen. No
      //   order is created here — this is a link, never a write.
      // Rental: this codebase issues rentals WITHOUT an invoice (order_id NULL)
      //   and the fee is marked collected by staff via admin/products/collect-fee.
      //   There is no student-side rental payment route, so the honest action is
      //   to open the store, where the item shows under "My items". Inventing a
      //   Pay button here would mean a second order-generation mechanism.
      $payUrl   = $ep['order_id'] !== null ? base_url('student/pay/' . (int) $ep['order_id']) : null;
      $storeUrl = base_url('student/store');
      $canPay   = !$isRental && $payUrl !== null && !$paid && $due > 0;
      $feePaid  = $isRental && (int) ($ep['fee_collected'] ?? 0) === 1;
  ?>
  <div class="ep-row">
    <span class="ep-ic" style="background:<?= $isRental ? '#e0f2fe' : '#dbeafe' ?>;color:<?= $isRental ? '#0ea5e9' : '#1d4ed8' ?>;">
      <i class="<?= $isRental ? 'ri-shirt-line' : 'ri-shopping-bag-3-line' ?>"></i>
    </span>
    <div class="ep-main">
      <div class="ep-ttl"><?= esc($title) ?> — <?= esc($ep['event_name']) ?></div>
      <div class="ep-sub">
        <strong><?= esc($ep['product_name'] ?: 'Product') ?></strong> has been assigned to you for <?= esc($ep['event_name']) ?><?php
          if (!empty($ep['event_date'])): ?> on <?= esc(format_date($ep['event_date'])) ?><?php endif; ?>.
      </div>
      <div class="ep-meta">
        <span class="ep-tag <?= $isRental ? 'rent' : 'buy' ?>"><?= $isRental ? 'Rental' : 'Purchase' ?></span>
        <span class="ep-tag">Qty <?= (int) $ep['quantity'] ?></span>
        <?php if ($paid || $feePaid): ?>
          <span class="ep-tag paid">Paid</span>
        <?php elseif ($due > 0): ?>
          <span class="ep-tag due">$<?= number_format($due, 2) ?> due</span>
        <?php endif; ?>
        <?php if ((float) $ep['deposit'] > 0): ?>
          <span class="ep-tag">Deposit $<?= number_format((float) $ep['deposit'], 2) ?></span>
        <?php endif; ?>
        <?php if ($isRental && !empty($ep['expected_return_date'])): ?>
          <span class="ep-tag ret">Return by <?= esc(format_date($ep['expected_return_date'])) ?></span>
        <?php endif; ?>
        <?php if ($isRental && !$feePaid && $due > 0): ?>
          <span class="ep-tag">Pay at the school office</span>
        <?php endif; ?>
        <span class="ep-tag"><?= esc(ucfirst($ep['status'])) ?></span>
      </div>
    </div>
    <div class="ep-act">
      <?php if ($canPay): ?>
        <a class="ep-btn" href="<?= $payUrl ?>"><i class="ri-bank-card-line"></i> Pay Now</a>
        <a class="ep-btn ghost" href="<?= $storeUrl ?>"><i class="ri-eye-line"></i> View</a>
      <?php elseif ($paid): ?>
        <a class="ep-btn ghost" href="<?= $storeUrl ?>"><i class="ri-checkbox-circle-line"></i> View</a>
      <?php else: ?>
        <a class="ep-btn ghost" href="<?= $storeUrl ?>"><i class="ri-store-2-line"></i> View in Store</a>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ══════ RECENT NOTIFICATIONS ══════ -->
<?php helper('notify'); ?>
<div class="s-label">Recent Notifications</div>
<div class="e-card" style="margin-bottom:18px;">
  <div class="e-card-hd">
    <div class="e-card-hd-title"><i class="ri-notification-3-line" style="color:#0369a1;font-size:18px;"></i> Latest updates</div>
    <a href="<?= base_url('notify') ?>" style="font-size:13.5px;font-weight:700;color:#0369a1;text-decoration:none;">View all</a>
  </div>
  <?php if (empty($notifs)): ?>
    <div style="padding:26px;text-align:center;color:#000;font-size:15px;"><i class="ri-notification-off-line" style="font-size:26px;display:block;margin-bottom:6px;opacity:.5;"></i>No notifications yet.</div>
  <?php else: foreach ($notifs as $n): [$ic,$col] = notify_type_meta($n['type'] ?? 'general'); $un = (int)$n['is_read'] === 0; ?>
    <a href="<?= base_url('notify/open/'.(int)$n['id']) ?>" style="display:flex;gap:11px;align-items:center;padding:11px 18px;border-top:1px solid #f1f2f4;text-decoration:none;color:inherit;<?= $un?'background:#f0f9ff;':'' ?>">
      <span style="width:34px;height:34px;border-radius:10px;background:<?= $col ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 auto;"><i class="<?= $ic ?>"></i></span>
      <span style="flex:1;min-width:0;">
        <span style="font-size:15px;font-weight:700;display:block;"><?= esc($n['title']) ?></span>
        <span style="font-size:13.5px;color:#9099b0;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($n['body'] ?? '') ?></span>
      </span>
      <span style="font-size:12.5px;color:#b0b6c8;white-space:nowrap;font-weight:600;"><?= notify_time_ago($n['created_at']) ?></span>
      <?php if ($un): ?><span style="width:8px;height:8px;border-radius:50%;background:#0284c7;flex:0 0 auto;"></span><?php endif; ?>
    </a>
  <?php endforeach; endif; ?>
</div>

<!-- ══════ CERTIFICATES ══════ -->
<?php if (!empty($certificates)): ?>
<div class="s-label">My Certificates</div>
<div class="e-card" style="margin-bottom:18px;">
  <div class="e-card-hd">
    <div class="e-card-hd-title"><i class="ri-award-line" style="color:#0369a1;font-size:18px;"></i> Certificates &amp; Awards</div>
  </div>
  <?php foreach($certificates as $cert): ?>
  <div style="display:flex;align-items:center;gap:12px;padding:11px 18px;border-top:1px solid #f1f2f4;">
    <div style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#e0f2fe,#f0f9ff);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
      <i class="ri-award-line" style="color:#0369a1;font-size:19px;"></i>
    </div>
    <div style="flex:1;min-width:0;">
      <div style="font-weight:800;font-size:15px;color:#111111;"><?= esc($cert['title']) ?></div>
      <div style="font-size:13px;color:#9099b0;margin-top:1px;">
        <?= esc(ucfirst($cert['certificate_type'])) ?>
        <?php if(!empty($cert['class_name'])): ?> · <?= esc($cert['class_name']) ?><?php endif; ?>
        · <?= date('m/d/Y', strtotime($cert['issued_date'])) ?>
      </div>
    </div>
    <a href="<?= base_url('admin/certificates/print/'.$cert['id']) ?>" target="_blank"
       style="background:#f3f4f6;color:#0369a1;border-radius:8px;padding:5px 10px;font-size:13.5px;font-weight:800;text-decoration:none;white-space:nowrap;">
      <i class="ri-printer-line"></i> Print
    </a>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ══════ TEACHER FEEDBACK ══════ -->
<?php if (!empty($feedback)): ?>
<div class="s-label">Teacher Feedback</div>
<div class="e-card" style="margin-bottom:18px;">
  <div class="e-card-hd"><div class="e-card-hd-title"><i class="ri-feedback-line" style="color:#0369a1;font-size:18px;"></i> Feedback &amp; reviews</div></div>
  <?php foreach (array_slice($feedback, 0, 5) as $n):
    $tc = ['feedback'=>'#0284c7;background:#e0f2fe','review'=>'#d97706;background:#fef3c7','practice'=>'#0ea5e9;background:#e0f2fe','progress'=>'#059669;background:#d1fae5'][$n['note_type']] ?? '#000;background:#f3f4f6'; ?>
    <div style="padding:11px 18px;border-top:1px solid #f1f2f4;">
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <span style="font-size:12px;font-weight:800;border-radius:6px;padding:1px 8px;text-transform:capitalize;color:<?= $tc ?>;"><?= esc(str_replace('_',' ',$n['note_type'])) ?></span>
        <?php if(!empty($n['title'])): ?><span style="font-weight:800;font-size:15px;"><?= esc($n['title']) ?></span><?php endif; ?>
        <?php if(!empty($n['rating'])): ?><span style="color:#f59e0b;font-size:14px;"><?= str_repeat('★',(int)$n['rating']) ?></span><?php endif; ?>
        <span style="margin-left:auto;font-size:12.5px;color:#000;"><?= date('d M', strtotime($n['created_at'])) ?></span>
      </div>
      <div style="font-size:14.5px;color:#374151;line-height:1.55;margin-top:4px;"><?= nl2br(esc($n['body'])) ?></div>
      <div style="font-size:13px;color:#000;margin-top:3px;">by <?= esc($n['author_name'] ?: 'Teacher') ?><?= !empty($n['class_name'])?' · '.esc($n['class_name']):'' ?></div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ══════ UPCOMING STRIP ══════ -->
<div class="s-label">Today &amp; Upcoming</div>
<div class="upcoming-wrap mb18">

    <!-- Today's Classes — replaces Birthdays -->
    <div class="e-card">
        <div class="e-card-hd">
            <div>
                <div class="e-card-hd-title">
                    <span style="width:30px;height:30px;border-radius:9px;background:#e0f2fe;display:flex;align-items:center;justify-content:center;font-size:18px;">🎓</span>
                    Classes Today
                </div>
                <div class="e-card-hd-sub"><?= date('l, d M') ?></div>
            </div>
            <span class="hd-chip" style="background:#e0f2fe;color:#0369a1;"><?= count($todayClasses) ?> class<?= count($todayClasses)!=1?'es':'' ?></span>
        </div>
        <?php if (empty($todayClasses)): ?>
            <div class="up-empty">No classes scheduled today.</div>
        <?php else: ?>
            <?php foreach ($todayClasses as $c): ?>
            <div class="up-bday-row">
                <div class="up-av-ini"><?= strtoupper(substr($c['class_name'],0,1)) ?></div>
                <div style="flex:1;min-width:0;">
                    <div class="up-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($c['class_name']) ?></div>
                    <div class="up-meta">
                        <?= !empty($c['start_time']) ? date('g:i A', strtotime($c['start_time'])) : '' ?>
                        <?= !empty($c['location_name']) ? ' · '.esc($c['location_name']) : '' ?>
                    </div>
                </div>
                <?php if (!empty($c['class_fee'])): ?>
                <span class="pill pill-violet" style="margin-left:auto;flex-shrink:0;">$<?= number_format($c['class_fee'],0) ?></span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Upcoming Events — replaces Anniversaries -->
    <div class="e-card">
        <div class="e-card-hd">
            <div>
                <div class="e-card-hd-title">
                    <span style="width:30px;height:30px;border-radius:9px;background:#fef3c7;display:flex;align-items:center;justify-content:center;font-size:18px;">⭐</span>
                    Upcoming Events
                </div>
                <div class="e-card-hd-sub">School performances & exams</div>
            </div>
            <span class="hd-chip" style="background:#fef3c7;color:#92400e;"><?= count($events) ?> ahead</span>
        </div>
        <?php if (empty($events)): ?>
            <div class="up-empty">No upcoming events.</div>
        <?php else: ?>
            <?php foreach (array_slice($events, 0, 3) as $ev): ?>
            <div class="up-ann-row">
                <div class="up-ann-ini" style="background:linear-gradient(135deg,#fde68a,#fca5a5);color:#92400e;">
                    <?= date('d', strtotime($ev['event_date'])) ?>
                </div>
                <div style="flex:1;min-width:0;">
                    <div class="up-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($ev['name']) ?></div>
                    <div class="up-meta"><?= date('d M Y', strtotime($ev['event_date'])) ?><?= !empty($ev['venue']) ? ' · '.esc($ev['venue']) : '' ?></div>
                </div>
                <span class="up-ann-badge" style="background:linear-gradient(135deg,#f59e0b,#d97706);"><?= ucfirst($ev['type'] ?? 'event') ?></span>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Announcements — replaces Holidays -->
    <div class="e-card">
        <div class="e-card-hd">
            <div>
                <div class="e-card-hd-title">
                    <span style="width:30px;height:30px;border-radius:9px;background:#eff6ff;display:flex;align-items:center;justify-content:center;font-size:18px;">📢</span>
                    Announcements
                </div>
                <div class="e-card-hd-sub">Notices from school</div>
            </div>
            <span class="hd-chip" style="background:#eff6ff;color:#1d4ed8;"><?= count($notices) ?> notice<?= count($notices)!=1?'s':'' ?></span>
        </div>
        <?php if (empty($notices)): ?>
            <div class="up-empty">No announcements.</div>
        <?php else: ?>
            <?php foreach ($notices as $n): ?>
            <div class="up-hol-row">
                <div class="up-hol-cal" style="background:linear-gradient(135deg,#bfdbfe,#93c5fd);">
                    <span class="up-hol-mo" style="color:#1e3a8a;"><?= date('M', strtotime($n['created_at'])) ?></span>
                    <span class="up-hol-dd" style="color:#1e40af;"><?= date('d', strtotime($n['created_at'])) ?></span>
                </div>
                <div>
                    <div class="up-hol-name"><?= esc($n['title']) ?></div>
                    <div class="up-hol-dow"><?= date('l', strtotime($n['created_at'])) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>


<!-- ══════ CONTENT GRID ══════ -->
<div class="s-label">Attendance &amp; Classes</div>
<div class="content-grid">

    <!-- LEFT: chart + table -->
    <div style="display:flex;flex-direction:column;gap:14px;">

        <!-- Weekly Attendance Chart — replaces Weekly Hours chart -->
        <div class="e-card">
            <div class="e-card-hd">
                <div>
                    <div class="e-card-hd-title"><i class="ri-bar-chart-grouped-line" style="color:#0369a1;font-size:18px;"></i>Weekly Attendance</div>
                    <div class="e-card-hd-sub">Your attendance over the last 7 days</div>
                </div>
                <span class="pill pill-violet"><?= $attPresent ?> present / <?= $attTotal ?> total</span>
            </div>
            <div style="padding:8px 10px 2px;">
                <div id="weeklyChart"></div>
            </div>
        </div>

        <!-- Recent Attendance Table — replaces Work Logs -->
        <div class="e-card">
            <div class="e-card-hd">
                <div>
                    <div class="e-card-hd-title"><i class="ri-list-check" style="color:#0369a1;font-size:18px;"></i>Recent Attendance</div>
                    <div class="e-card-hd-sub">Latest attendance records</div>
                </div>
                <a href="<?= base_url('student/attendance') ?>" class="va-link">View All <i class="ri-arrow-right-s-line"></i></a>
            </div>
            <?php if (empty($recentAtt)): ?>
            <div class="e-empty"><i class="ri-inbox-2-line"></i><p>No attendance records yet.</p></div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="wl-tbl">
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Status</th>
                            <th>Note</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentAtt as $r): ?>
                    <tr>
                        <td><span class="pill pill-violet"><?= esc($r['class_name'] ?? '—') ?></span></td>
                        <td>
                            <?php
                              $pillMap = ['present'=>'pill-green','absent'=>'pill-rose','late'=>'pill-amber','excused'=>'pill-blue'];
                              $pc = $pillMap[$r['status']] ?? 'pill-slate';
                            ?>
                            <span class="pill <?= $pc ?>"><i class="ri-<?= $r['status']==='present'?'checkbox-circle':'close-circle' ?>-line"></i><?= ucfirst($r['status']) ?></span>
                        </td>
                        <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#000;font-size:14px;"><?= esc($r['note'] ?? '—') ?></td>
                        <td style="font-size:14px;color:#000;white-space:nowrap;"><?= date('d M Y', strtotime($r['attended_date'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- RIGHT: attendance donut + fees -->
    <div style="display:flex;flex-direction:column;gap:14px;">

        <!-- Attendance Donut — identical structure to employee -->
        <div class="e-card">
            <div class="e-card-hd">
                <div>
                    <div class="e-card-hd-title"><i class="ri-donut-chart-line" style="color:#0369a1;font-size:18px;"></i>Attendance</div>
                    <div class="e-card-hd-sub"><?= date('F Y') ?></div>
                </div>
            </div>
            <div class="att-strip" style="border-bottom:1px solid #f3f4f6;">
                <div class="att-block"><div class="att-n" style="color:#0369a1;"><?= $attPresent ?></div><div class="att-l">Present</div></div>
                <div class="att-block"><div class="att-n" style="color:#e11d48;"><?= $attAbsent ?></div><div class="att-l">Absent</div></div>
                <div class="att-block"><div class="att-n" style="color:#d97706;"><?= $attLate ?></div><div class="att-l">Late</div></div>
            </div>
            <?php if ($attTotal > 0): ?>
            <div style="padding:16px 20px;">
                <div id="attDonut"></div>
                <div style="margin-top:14px;">
                    <div class="dleg-row"><span class="dleg-dot" style="background:#0284c7;"></span><span class="dleg-lbl">Present</span><span class="dleg-val"><?= $attPresent ?> days</span></div>
                    <div class="dleg-row"><span class="dleg-dot" style="background:#e11d48;"></span><span class="dleg-lbl">Absent</span><span class="dleg-val"><?= $attAbsent ?> days</span></div>
                    <div class="dleg-row"><span class="dleg-dot" style="background:#f59e0b;"></span><span class="dleg-lbl">Late</span><span class="dleg-val"><?= $attLate ?> days</span></div>
                </div>
            </div>
            <?php else: ?>
            <div class="e-empty"><i class="ri-calendar-line"></i><p>No attendance data this month.</p></div>
            <?php endif; ?>
        </div>

        <!-- Fees Due — replaces Leave Balance -->
        <div class="e-card">
            <div class="e-card-hd">
                <div>
                    <div class="e-card-hd-title"><i class="ri-bill-line" style="color:#334155;font-size:18px;"></i>Fees Due</div>
                    <div class="e-card-hd-sub">Outstanding balance</div>
                </div>
            </div>
            <div style="padding:18px 20px;">
                <?php if (empty($fees)): ?>
                    <div style="text-align:center;padding:12px 0;">
                        <i class="ri-checkbox-circle-line" style="font-size:38px;color:#22c55e;display:block;margin-bottom:8px;"></i>
                        <div style="font-size:16px;font-weight:700;color:#15803d;">All fees paid</div>
                        <div style="font-size:14px;color:#000;margin-top:4px;">No outstanding balance</div>
                    </div>
                <?php else: ?>
                    <?php foreach (array_slice($fees, 0, 3) as $f): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid #f3f4f6;">
                        <div>
                            <div style="font-size:14px;font-weight:700;color:#374151;text-transform:capitalize;"><?= str_replace('_',' ',esc($f['invoice_type']??'Fee')) ?></div>
                            <?php if (!empty($f['class_name'])): ?>
                            <div style="font-size:13px;color:#000;"><?= esc($f['class_name']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div style="text-align:right;">
                            <span class="pill <?= $f['status']==='overdue'?'pill-rose':'pill-amber' ?>" style="font-size:12px;"><?= ucfirst($f['status']) ?></span>
                            <div style="font-size:17px;font-weight:900;color:#ef4444;margin-top:2px;">$<?= number_format($f['due_amount'],0) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;padding-top:12px;border-top:1px solid #f0f9ff;">
                        <span style="font-size:14px;color:#7a8089;font-weight:600;">Total Outstanding</span>
                        <span style="font-size:26px;font-weight:900;color:#ef4444;">$<?= number_format($totalFeesDue,0) ?></span>
                    </div>
                    <a href="<?= base_url('student/fees') ?>" class="va-link" style="margin-top:10px;display:flex;">View all fees <i class="ri-arrow-right-s-line"></i></a>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

</div><!-- /emp-dash -->

<script src="<?= base_url('assets/vendor/apexcharts/apexcharts.min.js') ?>"></script>
<script src="<?= base_url('assets/js/mobile-charts.js?v=' . @filemtime(FCPATH . 'assets/js/mobile-charts.js')) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── Weekly Attendance Bar Chart (stacked: present/absent/late) ──────
    var wData = <?= $weeklyAtt ?>;
    // V5.7.018 — on phones an all-zero week shows a one-line note instead of an empty chart
    if (matchMedia('(max-width:600px)').matches && !wData.some(d => (+d.present || 0) + (+d.absent || 0) + (+d.late || 0) > 0)) {
        document.getElementById('weeklyChart').innerHTML = '<div class="wk-empty"><i class="ri-calendar-check-line"></i> No attendance marked in the last 7 days.</div>';
    } else if (window.MC && MC.on) {
        // V5.8.300 — phones: modern stacked bars (mobile-charts.js); desktop keeps ApexCharts below
        var wkSum = function (k) { return wData.reduce(function (a, d) { return a + (+d[k] || 0); }, 0); };
        MC.bars(document.getElementById('weeklyChart'), {
            stacked: { labels: wData.map(d => d.label), series: [
                { name: 'Present', color: '#0ea5e9', data: wData.map(d => d.present) },
                { name: 'Late',    color: '#f59e0b', data: wData.map(d => d.late) },
                { name: 'Absent',  color: '#e11d48', data: wData.map(d => d.absent) } ] },
            head: wkSum('present') + wkSum('late') + ' / ' + (wkSum('present') + wkSum('late') + wkSum('absent')),
            sub: 'classes attended, last 7 days', chip: false
        });
    } else
    new ApexCharts(document.getElementById('weeklyChart'), {
        series: [
            { name: 'Present', data: wData.map(d => d.present) },
            { name: 'Absent',  data: wData.map(d => d.absent)  },
            { name: 'Late',    data: wData.map(d => d.late)    },
        ],
        chart: { type: 'bar', height: 220, stacked: true, toolbar: { show: false }, fontFamily: 'Garamond, sans-serif' },
        plotOptions: { bar: { borderRadius: 6, columnWidth: '40%', borderRadiusApplication: 'end', borderRadiusWhenStacked: 'last' } },
        colors: ['#0ea5e9', '#e11d48', '#f59e0b'],
        dataLabels: { enabled: false },
        xaxis: {
            categories: wData.map(d => d.label),
            axisBorder: { show: false }, axisTicks: { show: false },
            labels: { style: { fontSize: '11px', colors: '#000', fontWeight: 700, fontFamily: 'EB Garamond' } }
        },
        yaxis: { labels: { formatter: v => Math.round(v), style: { fontSize: '11px', colors: '#000' } }, min: 0 },
        grid: { borderColor: '#eef5fa', strokeDashArray: 4, xaxis: { lines: { show: false } } },
        legend: { position: 'top', fontFamily: 'EB Garamond', fontWeight: 700, fontSize: '11px' },
        tooltip: { shared: true, intersect: false, style: { fontFamily: 'EB Garamond' } }
    }).render();

    // ── Attendance Donut ────────────────────────────────────────────────
    var present = <?= $attPresent ?>;
    var absent  = <?= $attAbsent ?>;
    var late    = <?= $attLate ?>;
    var total   = <?= $attTotal ?>;
    if (total > 0 && document.getElementById('attDonut') && window.MC && MC.on) {
        // V5.8.300 — phones: half-donut gauge with its own legend (replaces donut, legend rows and count strip)
        var box = document.getElementById('attDonut').parentNode;
        box.closest('.e-card').classList.add('mc-has-gauge');
        MC.gauge(box, { labels: ['Present', 'Late', 'Absent'], vals: [present, late, absent], colors: ['#0ea5e9', '#f59e0b', '#e11d48'],
            top: <?= json_encode($attPctTxt) ?>, sub: 'attendance, <?= date('F') ?>', fmt: v => v + (v === 1 ? ' day' : ' days') });
    } else if (total > 0 && document.getElementById('attDonut')) {
        new ApexCharts(document.getElementById('attDonut'), {
            series: [present, absent, late],
            chart: { type: 'donut', height: 210, fontFamily: 'Garamond, sans-serif' },
            labels: ['Present', 'Absent', 'Late'],
            colors: ['#0ea5e9', '#e11d48', '#f59e0b'],
            plotOptions: { pie: { donut: {
                size: '68%',
                labels: { show: true, total: {
                    show: true, label: 'Attendance',
                    fontSize: '11px', fontWeight: 700, color: '#000',
                    formatter: () => <?= json_encode($attPctTxt) ?>
                }}
            }}},
            dataLabels: { enabled: false },
            legend: { show: false },
            stroke: { width: 3, colors: ['#f5f6f8'] }
        }).render();
    }
});
</script>

<?= $this->endSection() ?>
