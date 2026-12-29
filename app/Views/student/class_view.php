<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  $info = $d['info'];
  $att  = $d['attendance'];
  $fees = $d['fees'];
  $mat  = $d['materials'];
  $anns = $d['announcements'];
  $evs  = $d['events'];
  $sess = $d['sessions'];

  $money   = fn ($n) => '$' . number_format((float) $n, 0);
  $fmtSize = function ($b) { $b = (int) $b; if ($b <= 0) return ''; return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB'; };
  $matUrl  = fn ($id) => base_url('student/classes/material/' . $id);
  $dayFull = ['mon'=>'Monday','tue'=>'Tuesday','wed'=>'Wednesday','thu'=>'Thursday','fri'=>'Friday','sat'=>'Saturday','sun'=>'Sunday'];
  $days    = array_filter(array_map('trim', explode(',', (string) $info['schedule_day'])));

  $pct       = $att['summary']['pct'];
  $pending   = $fees['pending'];
  $payFirst  = $pending[0]['id'] ?? null;
  $rangaprav = array_values(array_filter($evs, fn ($e) => $e['type'] === 'rangapravesham'));
  $teacherInitials = strtoupper(substr((string) $info['teacher_name'], 0, 1) ?: 'T');
?>
<style>
.cv { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:#f5f6f8; min-height:100vh; padding:16px 20px 60px; color:#111111; scroll-behavior:smooth; }
.cv a { text-decoration:none; }
.cv-bc { font-size:14px; color:#000; margin-bottom:12px; }
.cv-bc a { color:#0369a1; font-weight:600; }
/* hero */
.cv-hero { background:linear-gradient(135deg,#0c4a6e,#0ea5e9 55%,#38bdf8); border-radius:20px; padding:22px 24px; color:#fff; position:relative; overflow:hidden; }
.cv-hero::after { content:''; position:absolute; right:-40px; top:-40px; width:200px; height:200px; background:rgba(255,255,255,.08); border-radius:50%; }
.cv-hero-top { display:flex; align-items:center; gap:14px; position:relative; z-index:1; flex-wrap:wrap; }
.cv-ava { width:54px; height:54px; border-radius:15px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:800; flex:0 0 auto; overflow:hidden; }
.cv-ava img { width:100%; height:100%; object-fit:cover; }
.cv-title { font-size:23px; font-weight:900; line-height:1.2; margin:0; }
.cv-sub { font-size:14.5px; opacity:.9; margin-top:3px; display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.cv-chip { background:rgba(255,255,255,.2); border-radius:8px; padding:3px 10px; font-size:13px; font-weight:700; }
/* quick actions */
.qa { display:flex; gap:9px; flex-wrap:wrap; margin-top:18px; position:relative; z-index:1; }
.qa a { display:inline-flex; align-items:center; gap:7px; background:rgba(255,255,255,.16); color:#fff; border:1px solid rgba(255,255,255,.25); border-radius:11px; padding:9px 14px; font-size:14.5px; font-weight:700; transition:background .15s; }
.qa a:hover { background:rgba(255,255,255,.3); }
.qa a.qa-solid { background:#fff; color:#0369a1; border-color:#fff; }
.qa a.qa-solid:hover { background:#eff5fa; }
/* kpi strip */
.cv-kpis { display:grid; grid-template-columns:repeat(5,1fr); gap:12px; margin:16px 0; }
@media(max-width:1000px){ .cv-kpis { grid-template-columns:repeat(3,1fr); } }
@media(max-width:560px){ .cv-kpis { grid-template-columns:repeat(2,1fr); } }
.kpi { background:#fff; border:1px solid #e5e7eb; border-radius:14px; padding:13px 15px; box-shadow:0 2px 12px rgba(17, 24, 39,.05); }
.kpi .v { font-size:24px; font-weight:900; line-height:1; }
.kpi .l { font-size:12px; font-weight:800; color:#000; text-transform:uppercase; letter-spacing:.6px; margin-top:6px; }
/* layout */
.cv-grid { display:grid; grid-template-columns:1fr 360px; gap:14px; align-items:start; }
@media(max-width:980px){ .cv-grid { grid-template-columns:1fr; } }
.card { background:#fff; border:1px solid #e5e7eb; border-radius:16px; box-shadow:0 2px 12px rgba(17, 24, 39,.05); margin-bottom:14px; overflow:hidden; }
.card-hd { padding:13px 18px; border-bottom:1px solid #f1f2f4; display:flex; align-items:center; justify-content:space-between; gap:10px; }
.card-hd h3 { font-size:15.5px; font-weight:800; margin:0; display:flex; align-items:center; gap:8px; }
.card-hd .cnt { font-size:13px; font-weight:700; color:#000; }
.card-bd { padding:16px 18px; }
.muted-empty { padding:20px; text-align:center; color:#b6bccb; font-size:14.5px; }
/* info rows */
.irow { display:flex; align-items:flex-start; gap:11px; padding:9px 0; border-bottom:1px solid #f5f6f8; font-size:15px; }
.irow:last-child { border-bottom:none; }
.irow i { color:#0369a1; font-size:18px; margin-top:1px; }
.irow .k { color:#9099b0; font-weight:600; width:108px; flex:0 0 auto; font-size:14px; }
.irow .vv { color:#111111; font-weight:600; flex:1; }
.day-pill { display:inline-flex; border-radius:8px; padding:3px 9px; font-size:13px; font-weight:700; background:#e0f2fe; color:#0369a1; margin:0 4px 4px 0; }
/* attendance */
.att-top { display:flex; align-items:center; gap:18px; flex-wrap:wrap; }
.att-ring { --p:0; width:96px; height:96px; border-radius:50%; flex:0 0 auto; background:conic-gradient(#10b981 calc(var(--p)*1%), #eef0f6 0); display:flex; align-items:center; justify-content:center; }
.att-ring > div { width:74px; height:74px; border-radius:50%; background:#fff; display:flex; flex-direction:column; align-items:center; justify-content:center; }
.att-ring .pp { font-size:24px; font-weight:900; color:#059669; line-height:1; }
.att-ring .ppl { font-size:11px; font-weight:700; color:#000; text-transform:uppercase; }
.att-break { display:flex; gap:8px; flex-wrap:wrap; flex:1; }
.ab { border-radius:10px; padding:8px 13px; min-width:74px; }
.ab .n { font-size:20px; font-weight:900; line-height:1; } .ab .t { font-size:12.5px; font-weight:700; margin-top:3px; }
.att-hist { margin-top:14px; display:grid; grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:8px; max-height:230px; overflow:auto; }
.ah { display:flex; align-items:center; gap:8px; background:#f9fafb; border:1px solid #f0f1f3; border-radius:10px; padding:7px 10px; font-size:14px; }
.ah .dot { width:9px; height:9px; border-radius:50%; flex:0 0 auto; }
/* tabs */
.tabs { display:flex; gap:6px; padding:10px 14px 0; flex-wrap:wrap; }
.tab { border:none; background:#f2f3f5; color:#6b7185; border-radius:9px 9px 0 0; padding:8px 13px; font-size:14px; font-weight:800; cursor:pointer; font-family:inherit; display:flex; align-items:center; gap:6px; }
.tab.on { background:#fff; color:#0369a1; box-shadow:0 -2px 0 #0ea5e9 inset; }
.tab .b { background:#e6eff5; color:#0369a1; border-radius:20px; padding:0 7px; font-size:12px; }
.tabpane { display:none; padding:14px 18px 18px; } .tabpane.on { display:block; }
/* file rows */
.frow { display:flex; align-items:center; gap:12px; padding:10px 12px; border:1px solid #f0f1f3; border-radius:12px; margin-bottom:8px; }
.frow:last-child { margin-bottom:0; }
.fic { width:38px; height:38px; border-radius:11px; display:flex; align-items:center; justify-content:center; font-size:19px; flex:0 0 auto; }
.fmeta { flex:1; min-width:0; } .fmeta .ft { font-size:15px; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; } .fmeta .fs { font-size:13px; color:#000; }
.fbtn { display:inline-flex; align-items:center; gap:5px; border-radius:9px; padding:6px 11px; font-size:13.5px; font-weight:700; }
.fbtn-open { background:#e0f2fe; color:#0369a1; } .fbtn-dl { background:#f3f4f6; color:#4b5563; }
.player { width:100%; border-radius:10px; margin-top:8px; }
/* fees */
.paybar { height:8px; border-radius:20px; background:#eef0f6; overflow:hidden; margin:6px 0 0; }
.paybar > span { display:block; height:100%; background:linear-gradient(90deg,#10b981,#34d399); }
.fee-pill { display:inline-block; border-radius:7px; padding:2px 9px; font-size:12.5px; font-weight:800; text-transform:capitalize; }
.fp-pending { background:#fef3c7; color:#92400e; } .fp-overdue { background:#fee2e2; color:#b91c1c; } .fp-partial { background:#dbeafe; color:#1e40af; }
.pendrow { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 0; border-bottom:1px solid #f5f6f8; }
.pendrow:last-child { border-bottom:none; }
.paybtn { display:inline-flex; align-items:center; gap:5px; background:var(--accent-grad); color:#fff; border-radius:9px; padding:7px 13px; font-size:14px; font-weight:800; }
/* announcements / events */
.ann { padding:11px 0; border-bottom:1px solid #f5f6f8; } .ann:last-child { border-bottom:none; }
.ann .at { font-size:15px; font-weight:800; display:flex; align-items:center; gap:7px; }
.ann .ab2 { font-size:14px; color:#6b7185; margin-top:3px; line-height:1.5; }
.ann .ad { font-size:12.5px; color:#b0b6c8; font-weight:600; margin-top:4px; }
.evrow { display:flex; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid #f5f6f8; } .evrow:last-child { border-bottom:none; }
.evd { width:46px; text-align:center; flex:0 0 auto; background:#f2f3f5; border-radius:11px; padding:6px 0; }
.evd .m { font-size:11.5px; font-weight:800; color:#0369a1; text-transform:uppercase; } .evd .dd { font-size:19px; font-weight:900; line-height:1; }
.type-badge { border-radius:7px; padding:2px 8px; font-size:12px; font-weight:800; text-transform:capitalize; }
/* ranga */
.ranga { background:linear-gradient(135deg,#fff7ed,#ffedd5); border:1px solid #fed7aa; border-radius:14px; padding:14px 16px; margin-bottom:12px; }
.ranga .rt { font-size:15px; font-weight:900; color:#9a3412; display:flex; align-items:center; gap:7px; }
.sess { display:flex; align-items:center; gap:11px; padding:9px 0; border-bottom:1px solid #f5f6f8; } .sess:last-child { border-bottom:none; }
.sicon { width:38px; height:38px; border-radius:11px; background:#e0f2fe; color:#0369a1; display:flex; align-items:center; justify-content:center; font-size:18px; flex:0 0 auto; }
</style>

<div class="cv">

  <div class="cv-bc"><a href="<?= base_url('student/dashboard') ?>">Dashboard</a> / <a href="<?= base_url('student/classes') ?>">Classes</a> / <?= esc($info['class_name']) ?></div>

  <!-- HERO -->
  <div class="cv-hero">
    <div class="cv-hero-top">
      <div class="cv-ava">
        <?php if (!empty($info['teacher_avatar']) && is_file(FCPATH . $info['teacher_avatar'])): ?>
          <img src="<?= base_url($info['teacher_avatar']) ?>" alt="">
        <?php else: ?><?= esc($teacherInitials) ?><?php endif; ?>
      </div>
      <div style="flex:1;min-width:0;">
        <h1 class="cv-title"><?= esc($info['class_name']) ?></h1>
        <div class="cv-sub">
          <?php if ($info['semester_name']): ?><span class="cv-chip"><i class="ri-calendar-2-line"></i> <?= esc($info['semester_name']) ?></span><?php endif; ?>
          <?php if ($info['teacher_name']): ?><span><i class="ri-user-star-line"></i> <?= esc($info['teacher_name']) ?></span><?php endif; ?>
          <?php if ($info['location_name']): ?><span><i class="ri-map-pin-line"></i> <?= esc($info['location_name']) ?></span><?php endif; ?>
          <span class="cv-chip" style="text-transform:capitalize;"><?= esc($info['enrollment_status']) ?></span>
        </div>
      </div>
    </div>
    <!-- QUICK ACTIONS -->
    <div class="qa">
      <?php if (!empty($info['meeting_url'])): ?>
        <a class="qa-solid" href="<?= esc($info['meeting_url']) ?>" target="_blank" rel="noopener"><i class="ri-vidicon-line"></i> Join Online Class</a>
      <?php endif; ?>
      <a href="#materials"><i class="ri-folder-download-line"></i> Download Materials</a>
      <a href="#attendance"><i class="ri-calendar-check-line"></i> View Attendance</a>
      <?php if ($payFirst): ?>
        <a href="<?= base_url('student/pay/' . $payFirst) ?>"><i class="ri-bank-card-line"></i> Pay Fee</a>
      <?php endif; ?>
      <a href="#assignments"><i class="ri-sticky-note-line"></i> Teacher Notes</a>
    </div>
  </div>

  <!-- KPI STRIP -->
  <div class="cv-kpis">
    <div class="ds-kpi"><div class="v" style="color:<?= $pct === null ? '#000' : '#059669' ?>;"><?= $pct === null ? '—' : $pct . '%' ?></div><div class="l">Attendance</div></div>
    <div class="ds-kpi"><div class="v" style="color:#0369a1;"><?= $att['summary']['present'] + $att['summary']['late'] ?><span style="font-size:15px;color:#b5cdd8;">/<?= $att['summary']['total'] ?></span></div><div class="l">Sessions Attended</div></div>
    <div class="ds-kpi"><div class="v" style="color:<?= $fees['total_due'] > 0 ? '#ef4444' : '#059669' ?>;"><?= $money($fees['total_due']) ?></div><div class="l">Fee Due</div></div>
    <div class="ds-kpi"><div class="v" style="color:#0284c7;"><?= $mat['total'] ?></div><div class="l">Materials</div></div>
    <div class="ds-kpi"><div class="v" style="color:#d97706;"><?= count($sess) ?></div><div class="l">Upcoming</div></div>
  </div>

  <div class="cv-grid">
    <!-- ░░ MAIN COLUMN ░░ -->
    <div>

      <!-- Class Information -->
      <div class="ds-card">
        <div class="ds-card-hd"><h3><i class="ri-information-line" style="color:#0369a1;"></i> Class Information</h3></div>
        <div class="ds-card-bd">
          <?php if (!empty($info['description'])): ?>
            <p style="font-size:15px;color:#4b5563;line-height:1.6;margin:0 0 10px;"><?= nl2br(esc($info['description'])) ?></p>
          <?php endif; ?>
          <div class="irow"><i class="ri-calendar-event-line"></i><span class="k">Schedule</span><span class="vv">
            <?php foreach ($days as $dy): ?><span class="day-pill"><?= esc($dayFull[$dy] ?? ucfirst($dy)) ?></span><?php endforeach; ?>
            <?php if (empty($days)): ?>—<?php endif; ?>
          </span></div>
          <div class="irow"><i class="ri-time-line"></i><span class="k">Time</span><span class="vv"><?= $info['start_time'] ? date('g:i A', strtotime($info['start_time'])) : '—' ?><?= $info['end_time'] ? ' – ' . date('g:i A', strtotime($info['end_time'])) : '' ?></span></div>
          <div class="irow"><i class="ri-map-pin-2-line"></i><span class="k">Location</span><span class="vv"><?= esc($info['location_name'] ?: '—') ?><?= $info['location_city'] ? ', ' . esc($info['location_city']) : '' ?></span></div>
          <div class="irow"><i class="ri-calendar-line"></i><span class="k">Term</span><span class="vv"><?= $info['start_date'] ? date('d M Y', strtotime($info['start_date'])) : '—' ?> &ndash; <?= $info['end_date'] ? date('d M Y', strtotime($info['end_date'])) : '—' ?></span></div>
          <div class="irow"><i class="ri-money-dollar-circle-line"></i><span class="k">Class Fee</span><span class="vv"><?= $money($info['class_fee']) ?><?= $info['discount'] > 0 ? ' · <span style="color:#059669;font-weight:800;">' . esc(\App\Libraries\EnrollmentDiscount::label($info['discount'], $info['discount_type'] ?? null)) . ' discount</span>' : '' ?></span></div>
        </div>
      </div>

      <!-- Attendance -->
      <div class="ds-card" id="attendance">
        <div class="ds-card-hd"><h3><i class="ri-calendar-check-line" style="color:#059669;"></i> Attendance</h3><span class="cnt"><?= $att['summary']['total'] ?> session<?= $att['summary']['total'] === 1 ? '' : 's' ?> recorded</span></div>
        <div class="ds-card-bd">
          <?php if ($att['summary']['total'] === 0): ?>
            <div class="muted-empty"><i class="ri-calendar-line" style="font-size:26px;display:block;margin-bottom:6px;opacity:.5;"></i>No attendance recorded for this class yet.</div>
          <?php else: ?>
          <div class="att-top">
            <div class="att-ring" style="--p:<?= (int) $pct ?>;"><div><span class="pp"><?= $pct === null ? '—' : $pct . '%' ?></span><span class="ppl">Attended</span></div></div>
            <div class="att-break">
              <div class="ab" style="background:#d1fae5;color:#065f46;"><div class="n"><?= $att['summary']['present'] ?></div><div class="t">Present</div></div>
              <div class="ab" style="background:#fee2e2;color:#b91c1c;"><div class="n"><?= $att['summary']['absent'] ?></div><div class="t">Absent</div></div>
              <div class="ab" style="background:#fef3c7;color:#92400e;"><div class="n"><?= $att['summary']['late'] ?></div><div class="t">Late</div></div>
              <div class="ab" style="background:#dbeafe;color:#1e40af;"><div class="n"><?= $att['summary']['excused'] ?></div><div class="t">Excused</div></div>
            </div>
          </div>
          <?php if (!empty($att['history'])): ?>
          <div class="att-hist">
            <?php
              $adot = ['present'=>'#10b981','absent'=>'#ef4444','late'=>'#f59e0b','excused'=>'#3b82f6'];
            foreach ($att['history'] as $h): ?>
              <div class="ah" title="<?= esc($h['note'] ?? '') ?>">
                <span class="dot" style="background:<?= $adot[$h['status']] ?? '#9ca3af' ?>;"></span>
                <span style="flex:1;"><?= date('d M', strtotime($h['attended_date'])) ?></span>
                <span style="font-weight:700;text-transform:capitalize;color:<?= $adot[$h['status']] ?? '#000' ?>;"><?= esc($h['status']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Learning Materials (Documents / Audio / Video / Assignments) -->
      <div class="ds-card" id="materials">
        <div class="ds-card-hd"><h3><i class="ri-folder-3-line" style="color:#0284c7;"></i> Learning Materials</h3><span class="cnt"><?= $mat['total'] ?> file<?= $mat['total'] === 1 ? '' : 's' ?></span></div>
        <div class="tabs">
          <button class="tab on" data-pane="docs"><i class="ri-file-text-line"></i> Documents <span class="b"><?= count($mat['documents']) ?></span></button>
          <button class="tab" data-pane="audio"><i class="ri-music-2-line"></i> Audio <span class="b"><?= count($mat['audio']) ?></span></button>
          <button class="tab" data-pane="video"><i class="ri-play-circle-line"></i> Video <span class="b"><?= count($mat['video']) ?></span></button>
          <button class="tab" data-pane="assign" id="tab-assign"><i class="ri-sticky-note-line"></i> Assignments <span class="b"><?= count($mat['assignments']) ?></span></button>
        </div>
        <?php
          // renders a list of files; $type controls icon + inline player
          $renderFiles = function (array $files, string $type) use ($fmtSize, $matUrl) {
              if (empty($files)) {
                  echo '<div class="muted-empty">Nothing here yet — your teacher hasn\'t uploaded any ' . esc($type === 'docs' ? 'documents' : ($type === 'assign' ? 'assignments or notes' : $type)) . '.</div>';
                  return;
              }
              $ic = ['docs'=>['ri-file-text-line','#0284c7','#e0f2fe'],'audio'=>['ri-music-2-line','#0ea5e9','#e0f2fe'],'video'=>['ri-movie-2-line','#475569','#f1f5f9'],'assign'=>['ri-sticky-note-line','#d97706','#fef3c7']];
              [$icon,$col,$bg] = $ic[$type];
              foreach ($files as $f) {
                  echo '<div class="frow">';
                  echo '<span class="fic" style="background:' . $bg . ';color:' . $col . ';"><i class="' . $icon . '"></i></span>';
                  echo '<div class="fmeta"><div class="ft">' . esc($f['title'] ?: basename($f['file_url'])) . '</div><div class="fs">' . esc(strtoupper(pathinfo($f['file_url'], PATHINFO_EXTENSION))) . ($fmtSize($f['file_size']) ? ' · ' . $fmtSize($f['file_size']) : '') . ' · ' . date('d M Y', strtotime($f['created_at'])) . '</div>';
                  if ($type === 'audio') {
                      echo '<audio class="player" controls preload="none" src="' . $matUrl($f['id']) . '"></audio>';
                  } elseif ($type === 'video') {
                      echo '<video class="player" controls preload="none" src="' . $matUrl($f['id']) . '" style="max-height:240px;background:#000;"></video>';
                  }
                  echo '</div>';
                  echo '<a class="fbtn fbtn-open" href="' . $matUrl($f['id']) . '" target="_blank" rel="noopener"><i class="ri-external-link-line"></i> Open</a>';
                  echo '<a class="fbtn fbtn-dl" href="' . $matUrl($f['id']) . '?dl=1"><i class="ri-download-2-line"></i></a>';
                  echo '</div>';
              }
          };
        ?>
        <div class="tabpane on" data-pane="docs"><?php $renderFiles($mat['documents'], 'docs'); ?></div>
        <div class="tabpane" data-pane="audio"><?php $renderFiles($mat['audio'], 'audio'); ?></div>
        <div class="tabpane" data-pane="video"><?php $renderFiles($mat['video'], 'video'); ?></div>
        <div class="tabpane" data-pane="assign" id="assignments"><?php $renderFiles($mat['assignments'], 'assign'); ?></div>
      </div>

      <!-- Class Announcements -->
      <div class="ds-card">
        <div class="ds-card-hd"><h3><i class="ri-megaphone-line" style="color:#d97706;"></i> Class Announcements</h3></div>
        <div class="ds-card-bd">
          <?php if (empty($anns)): ?>
            <div class="muted-empty">No announcements right now.</div>
          <?php else: foreach ($anns as $a): ?>
            <div class="ann">
              <div class="at"><?php if ($a['pinned']): ?><i class="ri-pushpin-2-fill" style="color:#d97706;"></i><?php endif; ?><?= esc($a['title']) ?><?php if (!empty($a['class_id'])): ?> <span class="type-badge" style="background:#e0f2fe;color:#0369a1;">This class</span><?php endif; ?></div>
              <?php if (!empty($a['body'])): ?><div class="ab2"><?= nl2br(esc(mb_strimwidth(strip_tags($a['body']), 0, 240, '…'))) ?></div><?php endif; ?>
              <div class="ad"><i class="ri-time-line"></i> <?= date('d M Y', strtotime($a['published_at'] ?: $a['created_at'])) ?></div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Event Participation + Rangapravesham -->
      <div class="ds-card">
        <div class="ds-card-hd"><h3><i class="ri-mic-2-line" style="color:#475569;"></i> Event Participation</h3><span class="cnt"><?= count($evs) ?> event<?= count($evs) === 1 ? '' : 's' ?></span></div>
        <div class="ds-card-bd">
          <?php if (!empty($rangaprav)): foreach ($rangaprav as $rp):
            $daysTo = (int) floor((strtotime($rp['event_date']) - strtotime(date('Y-m-d'))) / 86400); ?>
            <div class="ranga">
              <div class="rt"><i class="ri-vip-crown-2-line"></i> Rangapravesham — <?= esc($rp['name']) ?></div>
              <div style="font-size:14px;color:#9a3412;margin-top:6px;display:flex;gap:16px;flex-wrap:wrap;">
                <span><i class="ri-calendar-event-line"></i> <?= date('d M Y', strtotime($rp['event_date'])) ?></span>
                <?php if ($rp['venue']): ?><span><i class="ri-map-pin-line"></i> <?= esc($rp['venue']) ?></span><?php endif; ?>
                <span><i class="ri-user-star-line"></i> <span style="text-transform:capitalize;font-weight:800;"><?= esc($rp['part_status']) ?></span></span>
                <?php if ($daysTo >= 0 && $rp['event_status'] !== 'completed'): ?><span style="font-weight:800;"><i class="ri-hourglass-line"></i> <?= $daysTo === 0 ? 'Today!' : $daysTo . ' days to go' ?></span><?php endif; ?>
              </div>
              <?php if ($rp['performance']): ?><div style="font-size:13.5px;color:#b45309;margin-top:5px;">Performance: <?= esc($rp['performance']) ?></div><?php endif; ?>
            </div>
          <?php endforeach; endif; ?>

          <?php $others = array_values(array_filter($evs, fn ($e) => $e['type'] !== 'rangapravesham')); ?>
          <?php if (empty($evs)): ?>
            <div class="muted-empty">Not assigned to any events yet.</div>
          <?php elseif (!empty($others)): foreach ($others as $e):
            $tb = ['recital'=>'#dbeafe;color:#1e40af','competition'=>'#fee2e2;color:#b91c1c','workshop'=>'#dcfce7;color:#166534','other'=>'#f3f4f6;color:#000'];
            $tbs = $tb[$e['type']] ?? $tb['other']; ?>
            <div class="evrow">
              <div class="evd"><div class="m"><?= date('M', strtotime($e['event_date'])) ?></div><div class="dd"><?= date('d', strtotime($e['event_date'])) ?></div></div>
              <div style="flex:1;min-width:0;">
                <div style="font-size:15px;font-weight:800;"><?= esc($e['name']) ?></div>
                <div style="font-size:13.5px;color:#9099b0;margin-top:2px;"><?= $e['venue'] ? esc($e['venue']) . ' · ' : '' ?><?= ucfirst($e['part_status']) ?></div>
              </div>
              <span class="type-badge" style="background:<?= $tbs ?>;"><?= esc($e['type']) ?></span>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

    </div>

    <!-- ░░ SIDEBAR ░░ -->
    <div>

      <!-- Teacher -->
      <div class="ds-card">
        <div class="ds-card-hd"><h3><i class="ri-user-star-line" style="color:#0369a1;"></i> Teacher</h3></div>
        <div class="ds-card-bd">
          <?php if (empty($info['teacher_name']) || trim($info['teacher_name']) === ''): ?>
            <div class="muted-empty">No teacher assigned.</div>
          <?php else: ?>
          <div style="display:flex;align-items:center;gap:12px;">
            <div class="cv-ava" style="background:linear-gradient(135deg,#e0f2fe,#7dd3fc);color:#0369a1;">
              <?php if (!empty($info['teacher_avatar']) && is_file(FCPATH . $info['teacher_avatar'])): ?><img src="<?= base_url($info['teacher_avatar']) ?>" alt=""><?php else: ?><?= esc($teacherInitials) ?><?php endif; ?>
            </div>
            <div style="min-width:0;">
              <div style="font-size:16px;font-weight:800;"><?= esc($info['teacher_name']) ?></div>
              <div style="font-size:13.5px;color:#000;">Instructor</div>
            </div>
          </div>
          <div style="margin-top:12px;">
            <?php if (!empty($info['teacher_email'])): ?><a class="irow" style="text-decoration:none;" href="mailto:<?= esc($info['teacher_email']) ?>"><i class="ri-mail-line"></i><span class="vv" style="font-weight:600;color:#4b5563;"><?= esc($info['teacher_email']) ?></span></a><?php endif; ?>
            <?php if (!empty($info['teacher_phone'])): ?><a class="irow" style="text-decoration:none;" href="tel:<?= esc($info['teacher_phone']) ?>"><i class="ri-phone-line"></i><span class="vv" style="font-weight:600;color:#4b5563;"><?= esc($info['teacher_phone']) ?></span></a><?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Schedule & Location -->
      <div class="ds-card">
        <div class="ds-card-hd"><h3><i class="ri-map-pin-time-line" style="color:#d97706;"></i> Schedule &amp; Location</h3></div>
        <div class="ds-card-bd">
          <div style="margin-bottom:10px;"><?php foreach ($days as $dy): ?><span class="day-pill"><?= esc($dayFull[$dy] ?? ucfirst($dy)) ?></span><?php endforeach; if (empty($days)): ?><span style="color:#000;font-size:14px;">No fixed schedule</span><?php endif; ?></div>
          <div class="irow"><i class="ri-time-line"></i><span class="vv" style="font-weight:600;"><?= $info['start_time'] ? date('g:i A', strtotime($info['start_time'])) : '—' ?><?= $info['end_time'] ? ' – ' . date('g:i A', strtotime($info['end_time'])) : '' ?></span></div>
          <div class="irow"><i class="ri-building-line"></i><span class="vv" style="font-weight:600;"><?= esc($info['location_name'] ?: '—') ?></span></div>
          <?php if (!empty($info['location_address'])): ?><div class="irow"><i class="ri-map-pin-line"></i><span class="vv" style="font-weight:500;color:#000;"><?= esc($info['location_address']) ?><?= $info['location_city'] ? ', ' . esc($info['location_city']) : '' ?></span></div><?php endif; ?>
        </div>
      </div>

      <!-- Fee Status + Pending Payments -->
      <div class="ds-card" id="fees">
        <div class="ds-card-hd"><h3><i class="ri-wallet-3-line" style="color:#059669;"></i> Fee Status</h3></div>
        <div class="ds-card-bd">
          <?php $billed = $fees['total_payable']; $paid = $fees['total_paid']; $fpct = $billed > 0 ? (int) round($paid / $billed * 100) : 0; ?>
          <?php if ($billed <= 0 && empty($fees['orders'])): ?>
            <div class="muted-empty" style="padding:10px;">No invoices for this class yet.</div>
          <?php else: ?>
            <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:700;color:#6b7185;">
              <span><?= $fpct ?>% paid</span><span><span style="color:#059669;"><?= $money($paid) ?></span> / <?= $money($billed) ?></span>
            </div>
            <div class="paybar"><span style="width:<?= $fpct ?>%;"></span></div>
            <div style="display:flex;gap:8px;margin-top:12px;">
              <div style="flex:1;background:#fef2f2;border-radius:11px;padding:10px 12px;"><div style="font-size:19px;font-weight:900;color:#ef4444;"><?= $money($fees['total_due']) ?></div><div style="font-size:12px;font-weight:700;color:#b91c1c;text-transform:uppercase;">Outstanding</div></div>
              <div style="flex:1;background:#f0fdf4;border-radius:11px;padding:10px 12px;"><div style="font-size:19px;font-weight:900;color:#059669;"><?= $money($paid) ?></div><div style="font-size:12px;font-weight:700;color:#065f46;text-transform:uppercase;">Paid</div></div>
            </div>
          <?php endif; ?>

          <?php if (!empty($pending)): ?>
            <div style="font-size:13px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.5px;margin:14px 0 4px;">Pending Payments</div>
            <?php foreach ($pending as $o): ?>
            <div class="pendrow">
              <div>
                <div style="font-size:14.5px;font-weight:700;text-transform:capitalize;"><?= str_replace('_', ' ', esc($o['invoice_type'])) ?> <span class="fee-pill fp-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></div>
                <div style="font-size:13px;color:#000;margin-top:2px;"><?= $money($o['due_amount']) ?> due<?= $o['due_date'] ? ' · by ' . date('d M Y', strtotime($o['due_date'])) : '' ?></div>
              </div>
              <a class="paybtn" href="<?= base_url('student/pay/' . $o['id']) ?>"><i class="ri-bank-card-line"></i> Pay</a>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Upcoming Sessions -->
      <div class="ds-card">
        <div class="ds-card-hd"><h3><i class="ri-calendar-schedule-line" style="color:#0369a1;"></i> Upcoming Sessions</h3></div>
        <div class="ds-card-bd">
          <?php if (empty($sess)): ?>
            <div class="muted-empty" style="padding:10px;">No upcoming sessions scheduled.</div>
          <?php else: foreach ($sess as $s): ?>
            <div class="sess">
              <span class="sicon"><i class="ri-calendar-event-line"></i></span>
              <div style="flex:1;">
                <div style="font-size:15px;font-weight:800;"><?= date('l, d M', strtotime($s['date'])) ?><?php if ($s['is_today']): ?> <span class="type-badge" style="background:#dcfce7;color:#166534;">Today</span><?php endif; ?></div>
                <div style="font-size:13.5px;color:#9099b0;"><?= $s['start_time'] ? date('g:i A', strtotime($s['start_time'])) : '' ?><?= $s['end_time'] ? ' – ' . date('g:i A', strtotime($s['end_time'])) : '' ?></div>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
(function () {
  document.querySelectorAll('.cv .tab').forEach(function (t) {
    t.addEventListener('click', function () {
      var pane = t.getAttribute('data-pane');
      document.querySelectorAll('.cv .tab').forEach(x => x.classList.toggle('on', x === t));
      document.querySelectorAll('.cv .tabpane').forEach(p => p.classList.toggle('on', p.getAttribute('data-pane') === pane));
    });
  });
  // "Teacher Notes" quick action opens the Assignments tab
  var tn = document.querySelector('.qa a[href="#assignments"]');
  if (tn) tn.addEventListener('click', function () { var ta = document.getElementById('tab-assign'); if (ta) ta.click(); });
})();
</script>
<?= $this->endSection() ?>
