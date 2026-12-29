<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  // Lifecycle → colour + label
  // V5.9.603 — four clearly different looks: green running, blue starting soon,
  // dark slate finished, grey dashed put away.
  $LIFE = [
    'active'    => ['Active',    'ri-play-circle-line',    '#059669', '#d1fae5', 'Running now — today is between its start and end dates.'],
    'upcoming'  => ['Upcoming',  'ri-time-line',           '#0284c7', '#e0f2fe', 'Starts later — its start date is still ahead.'],
    'completed' => ['Completed', 'ri-checkbox-circle-line','#334155', '#e2e8f0', 'Finished — its end date has passed. Archive it when you are done with it.'],
    'archived'  => ['Archived',  'ri-archive-line',        '#64748b', '#f8fafc', 'Put away — hidden from pickers and the All view; Restore brings it back.'],
  ];
  $endingSoon = $endingSoon ?? [];
  $money = fn($v) => '$' . number_format((float)$v, 0);
  $f = $filters;
  $tab = $f['status'] ?? 'default';
?>
<style>
/* V5.9.607 — Semesters page redesign (Iris blue glass). Same data, forms and actions. */
/* The modals (.np-overlay) sit outside .sx, so the colour tokens are set on both — without this the Save button and title icon had no background (white on white). */
.sx, .np-overlay{ --b1:#0284c7; --b2:#0ea5e9; --b3:#3db1ff; --grad:linear-gradient(135deg,#0284c7 0%,#0ea5e9 55%,#3db1ff 100%);
  --line:rgba(14,165,233,.16); --glass:rgba(255,255,255,.82); --soft:#f0f9ff; --ink:var(--text-primary); --mut:var(--text-secondary); }
.sx{
  font-family:'EB Garamond',Garamond,'Times New Roman',Georgia,serif; color:var(--ink); min-height:100vh; padding:22px 26px 60px;
  background:radial-gradient(900px 420px at 8% -10%,rgba(61,177,255,.15),transparent 60%),radial-gradient(700px 380px at 100% 0%,rgba(14,165,233,.09),transparent 60%),var(--bg-primary); }
[data-bs-theme=dark] .sx{ --line:rgba(61,177,255,.18); --glass:rgba(15,23,42,.72); --soft:rgba(61,177,255,.08);
  background:radial-gradient(900px 420px at 8% -10%,rgba(61,177,255,.13),transparent 60%),var(--bg-primary); }
.sx-glass{ background:var(--glass); border:1px solid var(--line); backdrop-filter:blur(14px); box-shadow:0 18px 40px -26px rgba(2,132,199,.35),0 2px 8px rgba(15,23,42,.04); }

/* header */
.sx-head{ display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; margin-bottom:16px; }
.sx-h1{ font-size:32px; font-weight:800; margin:0; letter-spacing:-.01em; color:var(--ink); }
.switcher{ display:flex; align-items:center; gap:8px; border-radius:14px; padding:6px 8px 6px 14px; }
.switcher label{ font-size:12.5px; font-weight:800; color:var(--mut); text-transform:uppercase; letter-spacing:.12em; margin:0; }
.switcher select{ border:none; background:transparent; font-family:inherit; font-size:15.5px; font-weight:800; color:var(--b1); cursor:pointer; outline:none; padding:4px 6px; }
[data-bs-theme=dark] .switcher select{ color:var(--b3); }
[data-bs-theme=dark] .switcher select option{ background:#0f172a; }

/* big actions */
.big-acts{ display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; margin-bottom:16px; }
.big-act{ display:flex; align-items:center; gap:13px; padding:16px; border-radius:20px; text-decoration:none; color:var(--ink); cursor:pointer;
  font-family:inherit; text-align:left; transition:transform .15s, box-shadow .15s, border-color .15s; }
.big-act:hover{ transform:translateY(-2px); border-color:rgba(14,165,233,.45); box-shadow:0 20px 34px -22px rgba(2,132,199,.6); }
.big-act .bi{ width:48px; height:48px; border-radius:15px; display:grid; place-items:center; font-size:23px; flex:0 0 auto; background:var(--soft); color:var(--b1); border:1px solid var(--line); }
[data-bs-theme=dark] .big-act .bi{ color:var(--b3); }
.big-act b{ display:block; font-size:18px; font-weight:800; line-height:1.15; }
.big-act small{ display:block; font-size:14px; color:var(--mut); font-weight:600; margin-top:2px; }
.big-act.pri{ background:linear-gradient(135deg,#0b1220,#1e293b); color:#fff; border-color:transparent; }
[data-bs-theme=dark] .big-act.pri{ background:var(--grad); }
.big-act.pri .bi{ background:var(--grad); color:#fff; border-color:transparent; box-shadow:0 10px 20px -10px rgba(14,165,233,.8); }
[data-bs-theme=dark] .big-act.pri .bi{ background:rgba(255,255,255,.18); }
.big-act.pri small{ color:rgba(255,255,255,.72); }
@media(max-width:1000px){ .big-acts{ grid-template-columns:repeat(2,minmax(0,1fr)); } }

/* alerts */
.sx-flash{ border-radius:14px; padding:12px 16px; margin-bottom:16px; font-size:15.5px; font-weight:700; display:flex; align-items:center; gap:8px; }
.endsoon{ display:flex; gap:12px; align-items:flex-start; background:#fffbeb; border:1px solid #fcd34d; border-radius:18px; padding:13px 16px; margin-bottom:16px; color:#78350f; }
.endsoon>i{ font-size:22px; color:#d97706; margin-top:1px; }
.endsoon b{ font-size:16.5px; } .endsoon ul{ margin:4px 0 0; padding-left:18px; font-size:15px; font-weight:600; }
.endsoon a{ color:#b45309; font-weight:800; }
html[data-bs-theme="dark"] .endsoon{ background:rgba(245,158,11,.12); border-color:rgba(245,158,11,.4); color:#fde68a; }

/* priority semester */
.health{ position:relative; overflow:hidden; border-radius:26px; padding:20px 22px; margin-bottom:18px; color:#fff;
  background:linear-gradient(135deg,#0b1220 0%,#0c4a6e 55%,#0284c7 100%); box-shadow:0 26px 50px -30px rgba(2,132,199,.9); display:grid; grid-template-columns:auto 1fr; gap:22px; align-items:center; }
.health::after{ content:''; position:absolute; inset:0; pointer-events:none; background:radial-gradient(ellipse 50% 90% at 96% 10%,rgba(61,177,255,.35),transparent 70%); }
.health > *{ position:relative; z-index:1; }
.h-ring{ width:132px; height:132px; position:relative; }
.h-ring svg{ width:100%; height:100%; transform:rotate(-90deg); }
.h-ring .c{ position:absolute; inset:0; display:grid; place-items:center; text-align:center; }
.h-ring .c b{ font-size:30px; font-weight:800; display:block; line-height:1; }
.h-ring .c span{ font-size:12px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:rgba(255,255,255,.65); }
.health-top{ display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:14px; }
.health-star{ color:#fbbf24; font-size:20px; }
.health-name{ font-size:21px; font-weight:800; }
.health-tag{ font-size:12.5px; font-weight:800; text-transform:uppercase; letter-spacing:.1em; background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.18); border-radius:99px; padding:3px 11px; }
.health-grid{ display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:10px; }
.hstat{ background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.13); border-radius:16px; padding:11px 14px; backdrop-filter:blur(8px); }
.hstat .k{ font-size:12px; font-weight:800; color:rgba(255,255,255,.62); text-transform:uppercase; letter-spacing:.1em; }
.hstat .v{ font-size:24px; font-weight:800; margin-top:3px; }
.hstat .v small{ font-size:14px; color:rgba(255,255,255,.55); font-weight:700; }
.hstat .sub{ font-size:12.5px; color:rgba(255,255,255,.62); font-weight:700; margin-top:1px; }
@media(max-width:1100px){ .health-grid{ grid-template-columns:repeat(3,minmax(0,1fr)); } }

/* filters */
.filters{ display:flex; align-items:center; gap:8px; flex-wrap:wrap; border-radius:20px; padding:10px 12px; margin-bottom:16px; }
.ftabs{ display:flex; gap:4px; flex-wrap:wrap; background:var(--soft); border:1px solid var(--line); border-radius:14px; padding:4px; }
.ftab{ display:inline-flex; align-items:center; gap:6px; border-radius:11px; padding:7px 12px; font-size:15px; font-weight:800; text-decoration:none; color:var(--mut); }
.ftab:hover{ color:var(--ink); background:rgba(255,255,255,.6); }
[data-bs-theme=dark] .ftab:hover{ background:rgba(255,255,255,.06); }
.ftab.on{ background:var(--grad); color:#fff; box-shadow:0 8px 16px -10px rgba(2,132,199,.8); }
.ftab .cnt{ background:rgba(15,23,42,.07); border-radius:99px; padding:0 7px; font-size:12.5px; }
[data-bs-theme=dark] .ftab .cnt{ background:rgba(255,255,255,.1); }
.ftab.on .cnt{ background:rgba(255,255,255,.25); }
.fctl{ border:1.5px solid var(--line); background:var(--bg-field); color:var(--ink); border-radius:12px; padding:8px 11px; font-family:inherit; font-size:15px; font-weight:700; outline:none; }
.fctl:focus{ border-color:var(--b2); }
.fsearch-w{ flex:1; min-width:160px; position:relative; }
.fsearch-w i{ position:absolute; left:11px; top:50%; transform:translateY(-50%); color:var(--mut); }
.fsearch{ width:100%; padding-left:32px; box-sizing:border-box; }

/* semester rows */
.grid{ display:flex; flex-direction:column; gap:14px; }
.card{ margin:0; position:relative; border-radius:24px; overflow:hidden; display:grid; grid-template-columns:minmax(0,1.25fr) minmax(0,1.35fr) auto; gap:0; transition:box-shadow .15s, border-color .15s; }
.card:hover{ border-color:rgba(14,165,233,.4); }
.card::before{ content:''; position:absolute; left:0; top:0; bottom:0; width:5px; background:var(--lc); }
.card.dragging{ opacity:.5; }
.card.lc-archived{ border-style:dashed; opacity:.85; }
.c-main{ padding:18px 18px 16px 24px; min-width:0; }
.c-top{ display:flex; gap:10px; align-items:flex-start; }
.drag-h{ cursor:grab; color:var(--text-faint); font-size:18px; padding-top:3px; }
.drag-h:active{ cursor:grabbing; }
.card-name{ font-size:20px; font-weight:800; margin:0; line-height:1.2; color:var(--ink); }
.c-badges{ display:flex; gap:6px; flex-wrap:wrap; margin-top:7px; }
.blife,.bprio,.bend,.bset{ border-radius:99px; padding:3px 10px; font-size:12px; font-weight:800; letter-spacing:.05em; text-transform:uppercase; white-space:nowrap; display:inline-flex; align-items:center; gap:4px; }
.blife.lc-archived{ border:1px dashed #94a3b8; }
.bprio{ background:linear-gradient(135deg,#f59e0b,#fbbf24); color:#4a2c00; }
.bend{ background:#fef3c7; color:#92400e; }
.c-meta{ display:flex; gap:14px; flex-wrap:wrap; margin-top:10px; font-size:15px; color:var(--mut); font-weight:600; }
.c-meta i{ color:var(--b2); }
.c-time{ margin-top:12px; }
.pbar{ height:8px; border-radius:99px; background:rgba(148,163,184,.2); overflow:hidden; }
.pbar>span{ display:block; height:100%; border-radius:99px; }
.prog-meta{ display:flex; justify-content:space-between; font-size:13.5px; font-weight:700; color:var(--mut); margin-top:5px; }

.c-mid{ padding:18px; border-left:1px solid var(--line); min-width:0; display:flex; flex-direction:column; gap:12px; justify-content:center; }
.c-lbl{ font-size:12.5px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:var(--mut); display:flex; justify-content:space-between; }
.c-lbl b{ color:var(--ink); letter-spacing:0; font-size:14px; }
.stack{ display:flex; height:10px; border-radius:99px; overflow:hidden; background:rgba(148,163,184,.18); margin-top:6px; }
.stack span{ height:100%; }
.breakdown{ display:flex; gap:12px; flex-wrap:wrap; margin-top:7px; }
.bd{ display:flex; align-items:center; gap:5px; font-size:14px; font-weight:700; color:var(--mut); }
.bd i{ width:9px; height:9px; border-radius:3px; display:inline-block; }
.bd b{ color:var(--ink); font-size:15px; }
.metrics{ display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; }
.metric{ background:var(--soft); border:1px solid var(--line); border-radius:14px; padding:8px 12px; }
.metric .k{ font-size:12px; font-weight:800; color:var(--mut); text-transform:uppercase; letter-spacing:.08em; display:flex; align-items:center; gap:5px; }
.metric .v{ font-size:20px; font-weight:800; margin-top:1px; color:var(--ink); }

.card-acts{ padding:16px; border-left:1px solid var(--line); display:flex; flex-direction:column; gap:7px; justify-content:center; min-width:196px; }
.card-acts form{ margin:0; }
.act{ display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 12px; border-radius:12px; font-size:14.5px; font-weight:800; border:1px solid var(--line);
  cursor:pointer; text-decoration:none; white-space:nowrap; transition:.12s; background:var(--bg-card); color:var(--text-body); font-family:inherit; width:100%; box-sizing:border-box; }
.act:hover{ border-color:var(--b2); color:var(--b1); }
.act.pri{ background:var(--grad); color:#fff; border-color:transparent; box-shadow:0 10px 18px -12px rgba(2,132,199,.9); }
.act.pri:hover{ color:#fff; filter:brightness(1.05); }
.act.gold{ background:#fef3c7; color:#92400e; border-color:#fde68a; }
.act-row{ display:flex; gap:7px; }
.act-row > *{ flex:1; }
.act.icon{ flex:0 0 38px; width:38px; padding:8px 0; }
.act-more{ position:relative; flex:0 0 38px; }
.menu{ display:none; position:absolute; right:0; bottom:calc(100% + 6px); background:var(--bg-card); border:1px solid var(--border-3); border-radius:14px; box-shadow:var(--shadow-modal); padding:6px; min-width:190px; z-index:20; }
.menu.open{ display:block; }
.menu a,.menu button{ display:flex; align-items:center; gap:8px; width:100%; padding:8px 10px; border-radius:9px; font-size:14.5px; font-weight:700; color:var(--text-body); background:none; border:none; cursor:pointer; text-decoration:none; text-align:left; font-family:inherit; }
.menu a:hover,.menu button:hover{ background:var(--bg-hover); }
.menu .danger{ color:var(--text-danger); }
.menu hr{ border:none; border-top:1px solid var(--border-2); margin:5px 0; }
@media(max-width:1200px){
  .card{ grid-template-columns:minmax(0,1fr) minmax(0,1fr); }
  .card-acts{ grid-column:1/-1; border-left:none; border-top:1px solid var(--line); flex-direction:row; flex-wrap:wrap; }
  .card-acts > *{ flex:1 1 auto; width:auto; }
  .card-acts .act-row{ flex:2 1 260px; }
}
@media(max-width:760px){
  .card{ grid-template-columns:1fr; }
  .c-mid{ border-left:none; border-top:1px solid var(--line); }
}

.empty{ border-radius:24px; border:2px dashed var(--line); padding:48px; text-align:center; color:var(--mut); }
.qbtn{ display:inline-flex; align-items:center; gap:7px; border-radius:12px; padding:10px 15px; font-size:15px; font-weight:800; text-decoration:none; background:var(--bg-card); color:var(--b1); border:1px solid var(--line); }

/* modals */
.np-overlay{ display:none; position:fixed; inset:0; background:rgba(11,18,32,.5); backdrop-filter:blur(3px); z-index:9999; align-items:center; justify-content:center; padding:18px; }
.np-overlay.open{ display:flex; }
.np-modal{ background:var(--bg-card); border-radius:24px; padding:26px 28px; width:100%; max-width:480px; max-height:90vh; overflow:auto; box-shadow:var(--shadow-modal); position:relative; color:var(--text-primary); border:1px solid var(--line); }
.np-modal-title{ font-size:21px; font-weight:800; margin:0 0 18px; display:flex; align-items:center; gap:10px; }
.np-modal-title i{ width:38px; height:38px; border-radius:12px; display:grid; place-items:center; background:var(--grad); color:#fff; font-size:19px; }
.np-modal label{ display:block; font-size:14px; font-weight:700; color:var(--text-body); margin-bottom:6px; }
.np-modal input,.np-modal select{ width:100%; padding:10px 13px; border:1.5px solid var(--border-field); border-radius:12px; font-size:16px; font-family:inherit; outline:none; box-sizing:border-box; background:var(--bg-field); color:var(--text-primary); }
.np-modal input:focus,.np-modal select:focus{ border-color:var(--b2); box-shadow:0 0 0 4px rgba(14,165,233,.12); }
.mb{ margin-bottom:14px; } .r2{ display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.btn-save{ width:100%; padding:13px; background:var(--grad); color:#fff; border:none; border-radius:14px; font-size:16.5px; font-weight:800; cursor:pointer; margin-top:6px; font-family:inherit; box-shadow:0 14px 26px -14px rgba(2,132,199,.85); }
.np-x{ position:absolute; top:14px; right:16px; background:none; border:none; font-size:24px; color:var(--text-primary); cursor:pointer; }
#sem-newloc-wrap{ display:none; margin-top:8px; } #sem-newloc-wrap.on{ display:block; }
.field-hint{ font-size:13px; color:var(--mut); font-weight:600; margin-top:5px; }

@media(max-width:600px){
  .sx{ padding:14px 12px 90px; }
  .sx-h1{ font-size:26px; }
  .sx-head > .switcher{ flex:1 1 100%; min-width:0; } .switcher select{ flex:1; min-width:0; width:100%; }
  .big-act{ padding:13px; } .big-act .bi{ width:40px; height:40px; font-size:20px; } .big-act b{ font-size:15.5px; } .big-act small{ display:none; }
  .health{ grid-template-columns:1fr; justify-items:start; padding:18px; }
  .h-ring{ width:104px; height:104px; }
  .health-grid{ grid-template-columns:repeat(2,minmax(0,1fr)); }
  .r2{ grid-template-columns:1fr; }
  .metrics{ grid-template-columns:repeat(3,minmax(0,1fr)); }
  .metric .v{ font-size:17px; }
}
</style>
<?php $lcColor = ['active'=>'#10b981','upcoming'=>'#0ea5e9','completed'=>'#64748b','archived'=>'#94a3b8']; ?>

<div class="sx">
  <div class="sx-head">
    <h1 class="sx-h1">Semesters</h1>
    <div class="switcher sx-glass">
      <label for="ctxSelect">Context</label>
      <select id="ctxSelect" onchange="switchCtx(this.value)">
        <?php foreach ($switcher as $o): ?>
          <option value="<?= esc($o['value'],'attr') ?>" <?= $o['value']===$context || ($context==='priority'&&$o['priority'])?'selected':'' ?>><?= esc($o['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <!-- V5.9.603 — the page's main jobs as big buttons -->
  <div class="big-acts">
    <button type="button" class="big-act sx-glass pri" onclick="openSem('add')"><span class="bi"><i class="ri-add-line"></i></span><span><b>Add Semester</b><small>New term with dates &amp; location</small></span></button>
    <button type="button" class="big-act sx-glass" onclick="openLoc()"><span class="bi"><i class="ri-map-pin-add-line"></i></span><span><b>Add Location</b><small>Studio or campus</small></span></button>
    <a class="big-act sx-glass" href="<?= base_url('admin/classes') ?>"><span class="bi"><i class="ri-book-open-line"></i></span><span><b>Go to Classes</b><small>Add &amp; manage classes</small></span></a>
    <a class="big-act sx-glass" href="<?= base_url('admin/academic') ?>"><span class="bi"><i class="ri-file-copy-2-line"></i></span><span><b>Copy Center</b><small>Copy a term for next year</small></span></a>
  </div>

  <?php foreach (['success' => ['var(--bg-success)','var(--text-success)','ri-checkbox-circle-line'], 'error' => ['var(--bg-danger)','var(--text-danger)','ri-error-warning-line']] as $k => $fl): ?>
    <?php if (session()->getFlashdata($k)): ?>
      <div class="sx-flash" style="background:<?= $fl[0] ?>;color:<?= $fl[1] ?>;"><i class="<?= $fl[2] ?>"></i><?= esc(session()->getFlashdata($k)) ?></div>
    <?php endif; ?>
  <?php endforeach; ?>

  <?php if ($endingSoon): ?>
    <div class="endsoon" role="status">
      <i class="ri-alarm-warning-line"></i>
      <div>
        <b><?= count($endingSoon) === 1 ? 'A semester ends' : count($endingSoon) . ' semesters end' ?> within 15 days</b>
        <ul>
          <?php foreach ($endingSoon as $es): $dl = (int) $es['days_remaining']; ?>
            <li><?= esc($es['name']) ?> — ends <?= date('M j, Y', strtotime($es['end_date'])) ?> (<?= $dl === 0 ? 'today' : ($dl === 1 ? 'tomorrow' : 'in ' . $dl . ' days') ?>)</li>
          <?php endforeach; ?>
        </ul>
        <div style="font-size:14.5px;margin-top:5px;"><a href="<?= base_url('admin/academic') ?>">Copy Center</a> · <a href="#" onclick="openSem('add');return false;">Add Semester</a></div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Priority Semester -->
  <?php if ($priority && $health): $pp = $health['progress'] !== null ? (int) $health['progress'] : null; $C = 2 * M_PI * 52; ?>
    <div class="health">
      <div class="h-ring" aria-label="Progress <?= $pp !== null ? $pp . '%' : 'not available' ?>">
        <svg viewBox="0 0 120 120"><defs><linearGradient id="hRingG" x1="0" x2="1"><stop offset="0" stop-color="#22d3ee"/><stop offset=".55" stop-color="#3db1ff"/><stop offset="1" stop-color="#fbbf24"/></linearGradient></defs>
          <circle cx="60" cy="60" r="52" fill="none" stroke="rgba(255,255,255,.14)" stroke-width="11"/>
          <?php if ($pp !== null): ?><circle cx="60" cy="60" r="52" fill="none" stroke="url(#hRingG)" stroke-width="11" stroke-linecap="round" stroke-dasharray="<?= round($C, 2) ?>" stroke-dashoffset="<?= round($C * (1 - min(100, max(0, $pp)) / 100), 2) ?>"/><?php endif; ?>
        </svg>
        <div class="c"><div><b><?= $pp !== null ? $pp . '%' : '—' ?></b><span>Progress</span></div></div>
      </div>
      <div style="min-width:0">
        <div class="health-top">
          <i class="ri-star-fill health-star"></i>
          <span class="health-name"><?= esc($priority['name']) ?></span>
          <span class="health-tag">Priority Semester</span>
          <?php if (!empty($priority['location_name'])): ?><span class="health-tag"><i class="ri-map-pin-2-line"></i> <?= esc($priority['location_name'] ?? '') ?></span><?php endif; ?>
        </div>
        <div class="health-grid">
          <div class="hstat"><div class="k">Days Remaining</div><div class="v"><?= $health['days_remaining']!==null? max(0,$health['days_remaining']) : '—' ?></div></div>
          <div class="hstat"><div class="k">Classes Not Finished</div><div class="v"><?= (int)$health['cls_remaining'] ?> <small>of <?= (int)$health['cls_total'] ?></small></div><div class="sub"><?= (int)$health['cls_completed'] ?> completed</div></div>
          <div class="hstat"><div class="k">Attendance</div><div class="v"><?= $health['attendance_pct']!==null?$health['attendance_pct'].'%':'—' ?></div></div>
          <div class="hstat"><div class="k">Revenue</div><div class="v"><?= $money($health['revenue']) ?></div></div>
          <div class="hstat"><div class="k">Outstanding</div><div class="v" style="color:<?= $health['outstanding']>0?'#fda4af':'#fff' ?>;"><?= $money($health['outstanding']) ?></div></div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Filter bar -->
  <form method="get" id="filterForm" class="filters sx-glass">
    <div class="ftabs">
    <?php
      $tabs = [
        'default'=>['All','ri-apps-2-line',$counts['current']],
        'active'=>['Active','ri-play-circle-line',$counts['active']],
        'upcoming'=>['Upcoming','ri-time-line',$counts['upcoming']],
        'completed'=>['Completed','ri-checkbox-circle-line',$counts['completed']],   // V5.9.625 — back by request
        'archived'=>['Archived','ri-archive-line',$counts['archived']],
      ];
      foreach ($tabs as $key=>$t):
        $on = ($tab===$key && !$f['priority']);
        $qs = array_merge($f, ['status'=>$key,'priority'=>null]);
    ?>
      <a class="ftab <?= $on?'on':'' ?>" title="<?= esc($key==='default' ? 'Active and upcoming semesters' : ($LIFE[$key][4] ?? ''),'attr') ?>" href="?<?= http_build_query(array_filter($qs, fn($v)=>$v!==''&&$v!==null&&$v!==0)) ?>">
        <i class="<?= $t[1] ?>"></i> <?= $t[0] ?><?php if($t[2]!==null): ?> <span class="cnt"><?= $t[2] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
    </div>
    <select name="year" class="fctl" onchange="document.getElementById('filterForm').submit()" aria-label="Year">
      <option value="">All Years</option>
      <?php foreach ($years as $y): if($y==='—')continue; ?><option value="<?= esc($y,'attr') ?>" <?= (string)$f['year']===(string)$y?'selected':'' ?>><?= esc($y) ?></option><?php endforeach; ?>
    </select>
    <select name="location_id" class="fctl" onchange="document.getElementById('filterForm').submit()" aria-label="Location">
      <option value="">All Locations</option>
      <?php foreach ($locations as $l): ?><option value="<?= $l['id'] ?>" <?= (int)$f['location_id']===(int)$l['id']?'selected':'' ?>><?= esc($l['name']) ?></option><?php endforeach; ?>
    </select>
    <input type="hidden" name="status" value="<?= esc($tab,'attr') ?>">
    <div class="fsearch-w"><i class="ri-search-line"></i><input type="text" name="search" class="fctl fsearch" placeholder="Search semesters…" value="<?= esc($f['search'],'attr') ?>"></div>
  </form>

  <!-- Semesters -->
  <div class="grid" id="semGrid">
    <?php if (empty($semesters)): ?>
      <div class="empty sx-glass">
        <i class="ri-calendar-2-line" style="font-size:42px;display:block;margin-bottom:12px;opacity:.4;"></i>
        <p style="font-size:17px;font-weight:700;margin:0 0 6px;"><?= $tab==='default' ? 'No active or upcoming semesters.' : 'No semesters match this filter.' ?></p>
        <?php if($tab==='default' && $counts['completed']>0): ?>
          <a class="qbtn" style="margin-top:10px;" href="?status=completed"><i class="ri-archive-line"></i> View <?= $counts['completed'] ?> Completed Semester<?= $counts['completed']!=1?'s':'' ?></a>
        <?php endif; ?>
      </div>
    <?php else: foreach ($semesters as $s):
      $L = $LIFE[$s['lifecycle']] ?? $LIFE['upcoming'];
      $pColor = $s['progress']===null?'#94a3b8':($s['lifecycle']==='completed'?'#334155':($s['lifecycle']==='active'?'linear-gradient(90deg,#10b981,#34d399)':'linear-gradient(90deg,#0284c7,#3db1ff)'));
      $su = $setupMap[$s['id']] ?? null;                        // V2.0.010 setup-review state
      $inSetup   = $su && $su['status'] !== null && !$su['complete'];
      $setupDone = $su && $su['status'] !== null && $su['complete'];   // V2.0.011: keep setup reachable after completion
      $tot = max(1, (int) $s['cls_total']);
      $seg = [['Running',(int)$s['cls_active'],'#10b981'],['Completed',(int)$s['cls_completed'],'#64748b'],['Upcoming',(int)$s['cls_upcoming'],'#0ea5e9'],['Inactive',(int)$s['cls_cancelled'],'#f43f5e']];
    ?>
      <div class="card sx-glass lc-<?= esc($s['lifecycle'],'attr') ?>" style="--lc:<?= $lcColor[$s['lifecycle']] ?? '#0ea5e9' ?>" data-id="<?= (int)$s['id'] ?>" draggable="true">
        <div class="c-main">
          <div class="c-top">
            <i class="ri-draggable drag-h" title="Drag to reorder"></i>
            <div style="min-width:0;flex:1">
              <h3 class="card-name"><?= esc($s['name']) ?></h3>
              <div class="c-badges">
                <span class="blife lc-<?= esc($s['lifecycle'],'attr') ?>" title="<?= esc($L[4],'attr') ?>" style="background:<?= $L[3] ?>;color:<?= $L[2] ?>;"><i class="<?= $L[1] ?>"></i><?= $L[0] ?></span>
                <?php if($s['lifecycle']==='active' && $s['days_remaining']!==null && $s['days_remaining']>=0 && $s['days_remaining']<=15): ?><span class="bend"><i class="ri-alarm-warning-line"></i> Ends <?= $s['days_remaining']==0?'today':'in '.(int)$s['days_remaining'].'d' ?></span><?php endif; ?>
                <?php if(!empty($s['is_priority'])): ?><span class="bprio"><i class="ri-star-fill"></i>Priority</span><?php endif; ?>
                <?php if($inSetup): ?><span class="bset" style="background:#fef3c7;color:#92400e;"><i class="ri-time-line"></i> Setup Pending</span>
                <?php elseif($setupDone): ?><span class="bset" style="background:#d1fae5;color:#065f46;"><i class="ri-checkbox-circle-fill"></i> Setup Complete</span><?php endif; ?>
              </div>
            </div>
          </div>
          <div class="c-meta">
            <span><i class="ri-map-pin-2-line"></i> <?= !empty($s['location_name']) ? esc($s['location_name']) : '<em>No location</em>' ?></span>
            <span><i class="ri-calendar-range-line"></i> <?= $s['start_date'] ? date('M j, Y', strtotime($s['start_date'])) . ' → ' . ($s['end_date'] ? date('M j, Y', strtotime($s['end_date'])) : 'ongoing') : 'No dates set' ?></span>
          </div>
          <?php if($s['progress']!==null): ?>
            <div class="c-time">
              <div class="pbar"><span style="width:<?= (int)$s['progress'] ?>%;background:<?= $pColor ?>;"></span></div>
              <div class="prog-meta"><span><?= (int)$s['progress'] ?>% elapsed</span><span><?= $s['days_remaining']>0 ? $s['days_remaining'].' days left' : ($s['lifecycle']==='completed'?'Ended':'') ?></span></div>
            </div>
          <?php endif; ?>
        </div>

        <div class="c-mid">
          <div>
            <div class="c-lbl"><span>Classes</span><b><?= (int)$s['cls_total'] ?> total<?php if((int)$s['cls_today']>0): ?> · <span style="color:#d97706"><?= (int)$s['cls_today'] ?> today</span><?php endif; ?></b></div>
            <div class="stack" aria-hidden="true"><?php foreach ($seg as $g): if ($g[1] > 0): ?><span style="width:<?= round($g[1] / $tot * 100, 2) ?>%;background:<?= $g[2] ?>"></span><?php endif; endforeach; ?></div>
            <div class="breakdown"><?php foreach ($seg as $g): ?><span class="bd"><i style="background:<?= $g[2] ?>"></i><b><?= $g[1] ?></b> <?= $g[0] ?></span><?php endforeach; ?></div>
          </div>
          <div class="metrics">
            <div class="metric"><div class="k"><i class="ri-team-line"></i> Students</div><div class="v"><?= (int)$s['students'] ?></div></div>
            <div class="metric"><div class="k"><i class="ri-user-star-line"></i> Teachers</div><div class="v"><?= (int)$s['teachers'] ?></div></div>
            <div class="metric"><div class="k"><i class="ri-money-dollar-circle-line"></i> Revenue</div><div class="v"><?= $money($s['revenue']) ?></div></div>
          </div>
        </div>

        <div class="card-acts">
          <a class="act pri" href="<?= base_url('admin/classes?semester_id='.$s['id']) ?>"><i class="ri-book-open-line"></i> Go to Classes</a>
          <?php if($inSetup): ?>
            <a class="act gold" href="<?= base_url('admin/semesters/setup/'.$s['id']) ?>" title="Continue reviewing copied classes"><i class="ri-play-list-add-line"></i> Review Setup (<?= $su['reviewed'] ?>/<?= $su['total'] ?>)</a>
          <?php elseif($setupDone): ?>
            <a class="act" href="<?= base_url('admin/semesters/setup/'.$s['id']) ?>" title="Manage setup — Notify Parents / Restart"><i class="ri-settings-3-line"></i> View Setup</a>
          <?php endif; ?>
          <?php if(empty($s['is_priority']) && $s['lifecycle']!=='archived'): ?>
            <form method="post" action="<?= base_url('admin/semesters/set-priority/'.$s['id']) ?>"><?= csrf_field() ?>
              <button class="act gold" title="Make this the Priority Semester"><i class="ri-star-line"></i> Set Priority</button></form>
          <?php endif; ?>
          <?php if($s['lifecycle']==='completed' && $s['status']!=='archived'): ?>
            <form method="post" action="<?= base_url('admin/semesters/archive/'.$s['id']) ?>" onsubmit="return confirm('Archive this semester and all its classes? They move to the Archived tab; students, attendance, invoices and payments are kept.')"><?= csrf_field() ?>
              <button class="act" title="Move to the Archived tab"><i class="ri-archive-line"></i> Archive</button></form>
          <?php elseif($s['status']==='archived'): ?>
            <form method="post" action="<?= base_url('admin/semesters/set-active/'.$s['id']) ?>"><?= csrf_field() ?>
              <button class="act" title="Bring this semester back"><i class="ri-inbox-unarchive-line"></i> Restore</button></form>
          <?php endif; ?>
          <div class="act-row">
            <a class="act" href="<?= base_url('admin/academic?source='.$s['id']) ?>" title="Copy this semester in the Copy Center"><i class="ri-file-copy-2-line"></i> Copy</a>
            <button class="act icon" title="Edit" onclick='openSem("edit",null,<?= json_encode($s) ?>)'><i class="ri-edit-line"></i></button>
            <div class="act-more">
              <button class="act icon" title="More" onclick="toggleMenu(this)" style="width:38px"><i class="ri-more-2-fill"></i></button>
              <div class="menu">
                <a href="<?= base_url('admin/reports-advanced?semester_id='.$s['id']) ?>"><i class="ri-bar-chart-box-line"></i> Semester report</a>
                <hr>
                <?php if($s['status']!=='active' && $s['status']!=='archived'): ?>
                  <form method="post" action="<?= base_url('admin/semesters/set-active/'.$s['id']) ?>"><?= csrf_field() ?><button><i class="ri-play-circle-line"></i> Set Active</button></form>
                <?php endif; ?>
                <?php if($s['status']!=='archived'): ?>
                  <form method="post" action="<?= base_url('admin/semesters/archive/'.$s['id']) ?>" onsubmit="return confirm('Archive this semester and all its classes? They move to the Archived tab; students, attendance, invoices and payments are kept.')"><?= csrf_field() ?><button><i class="ri-archive-line"></i> Archive</button></form>
                <?php endif; ?>
                <?php if((int)$s['cls_total']===0): ?>
                  <form method="post" action="<?= base_url('admin/semesters/delete/'.$s['id']) ?>" onsubmit="return confirm('Delete this semester?')"><?= csrf_field() ?><button class="danger"><i class="ri-delete-bin-line"></i> Delete</button></form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<!-- Add Location modal -->
<div class="np-overlay" id="m-loc">
  <div class="np-modal" style="max-width:460px;">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title"><i class="ri-map-pin-add-line"></i> Add Location</h3>
    <form method="POST" action="<?= base_url('admin/locations/store') ?>"><?= csrf_field() ?>
      <div class="mb"><label>Location Name *</label><input type="text" name="name" required placeholder="e.g. Natyanjali Studio 1"></div>
      <div class="r2 mb">
        <div><label>City</label><input type="text" name="city" placeholder="City"></div>
        <div><label>Phone</label><?= phone_field(['name'=>'phone']) ?></div>
      </div>
      <div class="mb"><label>Address</label><input type="text" name="address" placeholder="Street address"></div>
      <button class="btn-save"><i class="ri-add-line"></i> Add Location</button>
    </form>
  </div>
</div>

<!-- Add / Edit Semester modal -->
<div class="np-overlay" id="m-sem">
  <div class="np-modal">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title"><i class="ri-calendar-add-line"></i> <span id="sem-modal-title">New Semester</span></h3>
    <form method="POST" id="sem-form" action="<?= base_url('admin/semesters/store') ?>"><?= csrf_field() ?>
      <div class="mb"><label for="sem-loc">Location</label>
        <select name="location_id" id="sem-loc" onchange="semLocChange()">
          <option value="">— No location (unassigned) —</option>
          <?php foreach ($locations as $l): ?><option value="<?= $l['id'] ?>"><?= esc($l['name']) ?></option><?php endforeach; ?>
          <option value="__new">+ Add a new location…</option>
        </select>
        <div id="sem-newloc-wrap"><input type="text" name="new_location_name" id="sem-newloc" maxlength="200" placeholder="New location name, e.g. Studio 3"></div>
        <div class="field-hint">Where the semester's classes meet. Pick one, or add a new location here.</div>
      </div>
      <div class="mb"><label>Semester Name *</label><input type="text" name="name" id="sem-name" required placeholder="e.g. Summer 2026, Batch 3"></div>
      <div class="r2 mb">
        <div><label>Start Date</label><input type="date" name="start_date" id="sem-start"></div>
        <div><label>End Date</label><input type="date" name="end_date" id="sem-end"></div>
      </div>
      <button class="btn-save"><i class="ri-check-line"></i> <span id="sem-submit-lbl">Create Semester</span></button>
    </form>
  </div>
</div>

<script>
const SEM_STORE = '<?= base_url('admin/semesters/store') ?>';
const SEM_UPDATE = '<?= base_url('admin/semesters/update/') ?>';
const SEM_SWITCH = '<?= base_url('admin/semesters/switch') ?>';
const CSRF = { name: '<?= csrf_token() ?>', hash: '<?= csrf_hash() ?>' };

function openLoc(){ document.getElementById('m-loc').classList.add('open'); }
function openSem(mode, locId, data){
  const f = document.getElementById('sem-form');
  if (mode === 'edit' && data){
    document.getElementById('sem-modal-title').textContent = 'Edit Semester';
    document.getElementById('sem-submit-lbl').textContent = 'Save Changes';
    f.action = SEM_UPDATE + data.id;
    document.getElementById('sem-name').value  = data.name || '';
    document.getElementById('sem-start').value = data.start_date || '';
    document.getElementById('sem-end').value   = data.end_date || '';
    document.getElementById('sem-loc').value   = data.location_id || '';
    semLocChange();
  } else {
    document.getElementById('sem-modal-title').textContent = 'New Semester';
    document.getElementById('sem-submit-lbl').textContent = 'Create Semester';
    f.action = SEM_STORE; f.reset();
    document.getElementById('sem-loc').value = (locId != null ? locId : '');
    semLocChange();
  }
  document.getElementById('m-sem').classList.add('open');
}
function semLocChange(){
  const isNew = document.getElementById('sem-loc').value === '__new';
  document.getElementById('sem-newloc-wrap').classList.toggle('on', isNew);
  const i = document.getElementById('sem-newloc'); i.required = isNew; if (isNew) setTimeout(() => i.focus(), 30); else i.value = '';
}
function toggleMenu(btn){
  const m = btn.nextElementSibling;
  document.querySelectorAll('.menu.open').forEach(x => { if (x !== m) x.classList.remove('open'); });
  m.classList.toggle('open');
}
document.addEventListener('click', e => { if (!e.target.closest('.act-more')) document.querySelectorAll('.menu.open').forEach(m => m.classList.remove('open')); });
document.querySelectorAll('.np-overlay').forEach(o => o.addEventListener('click', e => { if (e.target === o) o.classList.remove('open'); }));
document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.np-overlay.open').forEach(o => o.classList.remove('open')); });

// Semester Switcher — persist context then reload so widgets follow it.
function switchCtx(v){
  const b = new FormData(); b.append('context', v); b.append(CSRF.name, CSRF.hash);
  fetch(SEM_SWITCH, { method:'POST', body:b, headers:{'X-Requested-With':'XMLHttpRequest'} })
    .then(r => r.json()).then(() => location.reload()).catch(()=>location.reload());
}

// Drag & drop ordering — persists display order (best in the "All" view).
(function(){
  const grid = document.getElementById('semGrid');
  if (!grid) return;
  let dragEl = null;
  grid.querySelectorAll('.card[draggable]').forEach(card => {
    card.addEventListener('dragstart', () => { dragEl = card; card.classList.add('dragging'); });
    card.addEventListener('dragend', () => {
      card.classList.remove('dragging');
      grid.querySelectorAll('.drop-hi').forEach(c => c.classList.remove('drop-hi'));
      persistOrder();
    });
    card.addEventListener('dragover', e => {
      e.preventDefault();
      const after = getAfter(grid, e.clientY, e.clientX);
      if (after == null) grid.appendChild(dragEl); else grid.insertBefore(dragEl, after);
    });
  });
  function getAfter(container, y, x){
    const els = [...container.querySelectorAll('.card:not(.dragging)')];
    return els.reduce((closest, child) => {
      const box = child.getBoundingClientRect();
      const offset = y - box.top - box.height/2;
      if (offset < 0 && offset > closest.offset) return { offset, element: child };
      return closest;
    }, { offset: Number.NEGATIVE_INFINITY }).element || null;
  }
  function persistOrder(){
    const ids = [...grid.querySelectorAll('.card')].map(c => c.dataset.id);
    const b = new FormData();
    ids.forEach(id => b.append('order[]', id));
    b.append(CSRF.name, CSRF.hash);
    fetch('<?= base_url('admin/semesters/reorder') ?>', { method:'POST', body:b, headers:{'X-Requested-With':'XMLHttpRequest'} });
  }
})();
</script>
<?= $this->endSection() ?>
