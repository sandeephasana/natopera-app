<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:3px 0 0;}
.back-btn{display:inline-flex;align-items:center;gap:5px;padding:8px 14px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:14px;font-weight:700;color:#374151;text-decoration:none;}
.back-btn:hover{border-color:#0ea5e9;color:#0369a1;}
.hero{border-radius:20px;overflow:hidden;margin-bottom:18px;background:var(--accent-grad);color:#fff;padding:24px 28px;display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;}
.hero.t-recital{background:linear-gradient(135deg,#0284c7,#38bdf8);}
.hero.t-competition{background:linear-gradient(135deg,#dc2626,#fb7185);}
.hero.t-workshop{background:linear-gradient(135deg,#059669,#34d399);}
.hero.t-other{background:linear-gradient(135deg,#000,#9ca3af);}
.hero-type{font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.8px;background:rgba(255,255,255,.2);border-radius:20px;padding:4px 12px;display:inline-block;margin-bottom:8px;}
.hero h2{font-size:26px;font-weight:900;margin:0 0 8px;}
.hero-meta{display:flex;gap:18px;flex-wrap:wrap;font-size:15px;opacity:.95;}
.hero-meta span{display:inline-flex;align-items:center;gap:6px;}
.hero-actions{display:flex;gap:8px;flex-wrap:wrap;}
.hero-btn{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.18);color:#fff;border:1px solid rgba(255,255,255,.3);border-radius:10px;padding:8px 14px;font-size:14px;font-weight:700;text-decoration:none;cursor:pointer;}
.hero-btn:hover{background:rgba(255,255,255,.28);}

.tabs{display:flex;gap:4px;margin-bottom:18px;border-bottom:2px solid #e5e7eb;flex-wrap:wrap;position:sticky;top:0;z-index:15;background:#f5f6f8;}
.tab{padding:11px 18px;font-size:15px;font-weight:800;color:#000;text-decoration:none;border-bottom:3px solid transparent;margin-bottom:-2px;display:inline-flex;align-items:center;gap:6px;}
.tab.active{color:#0369a1;border-bottom-color:#0ea5e9;}
.tab .cnt{background:#f3f4f6;color:#000;border-radius:10px;padding:1px 7px;font-size:12px;font-weight:800;}
.tab.active .cnt{background:#e0f2fe;color:#0369a1;}

.card-body{padding:20px;}
.tbl-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;}
table{width:100%;border-collapse:collapse;}
th{font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;padding:10px 16px;border-bottom:1px solid #f1f2f4;text-align:left;background:#f9fafb;white-space:nowrap;}
td{padding:11px 16px;border-bottom:1px solid #f5f6f8;font-size:15px;color:#374151;vertical-align:middle;}
tr:last-child td{border-bottom:none;}

.badge{border-radius:6px;padding:3px 9px;font-size:12px;font-weight:800;display:inline-block;}
.s-confirmed{background:#d1fae5;color:#065f46;}
.s-pending{background:#fef3c7;color:#92400e;}
.s-cancelled{background:#fee2e2;color:#991b1b;}

.icon-btn{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:7px;border:none;cursor:pointer;text-decoration:none;}
.ib-del{background:#fee2e2;color:#991b1b;}
.ib-edit{background:#e0f2fe;color:#0369a1;}
.ib-check{background:#d1fae5;color:#065f46;}
.ib-undo{background:#f3f4f6;color:#000;}
.empty-row{text-align:center;color:#000;font-size:15px;padding:24px;}
.cat-pill{background:#f3f4f6;color:#4b5563;border-radius:6px;padding:2px 8px;font-size:12px;font-weight:700;text-transform:capitalize;}

.ov-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
@media(max-width:640px){.ov-grid{grid-template-columns:1fr;}}
.ov-item{padding:12px 0;border-bottom:1px solid #f5f6f8;}
.ov-lbl{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.6px;}
.ov-val{font-size:16px;font-weight:600;color:#111111;margin-top:3px;}
.desc-box{background:#f9fafb;border-left:4px solid #0ea5e9;border-radius:0 10px 10px 0;padding:14px 16px;font-size:16px;color:#374151;line-height:1.6;}
.qa-btn i{font-size:17px;}

/* budget bars */
.bgt-summary{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px;}
@media(max-width:640px){.bgt-summary{grid-template-columns:1fr;}}
.bgt-card{border-radius:14px;padding:14px 16px;}
.bgt-est{background:#eff6ff;}.bgt-act{background:#f0fdf4;}.bgt-var{background:#fef2f2;}
.bgt-card .v{font-size:22px;font-weight:900;color:#111111;}
.bgt-card .l{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:#000;margin-top:3px;}

.done-row td{opacity:.55;}
.done-row .task-txt{text-decoration:line-through;}

.status-form{display:inline-flex;gap:6px;align-items:center;}
.status-form select{padding:6px 10px;border:1.5px solid rgba(255,255,255,.4);border-radius:8px;font-size:14px;font-family:inherit;background:rgba(255,255,255,.15);color:#fff;outline:none;}
.status-form select option{color:#111111;}

/* V2.5.001 performer multi-select (lives inside the Add Performer drawer) */
.perf-ms{position:relative;}
.perf-ms-box{display:flex;align-items:center;gap:6px;min-height:38px;border:1.5px solid var(--border-field,#e5e7eb);border-radius:10px;padding:5px 9px;background:var(--bg-field,#fff);cursor:pointer;}
.perf-ms-chips{display:flex;flex-wrap:wrap;gap:5px;flex:1;min-width:0;}
.perf-ms-ph{color:#9ca3af;font-size:15px;}
.perf-ms-chip{display:inline-flex;align-items:center;gap:5px;background:#e0f2fe;color:#075985;border-radius:7px;padding:3px 8px;font-size:13.5px;font-weight:700;}
.perf-ms-chip i{cursor:pointer;font-size:15px;opacity:.7;}
.perf-ms-chip i:hover{opacity:1;color:#b91c1c;}
.perf-ms-car{color:#9ca3af;font-size:14px;flex:0 0 auto;}
.perf-ms-pop{display:none;position:absolute;z-index:60;top:calc(100% + 4px);left:0;right:0;min-width:250px;background:#fff;border:1px solid #e5e7eb;border-radius:11px;box-shadow:0 12px 28px -6px rgba(0,0,0,.18);overflow:hidden;}
.perf-ms-pop.open{display:block;}
.perf-ms-search{width:100%;border:none;border-bottom:1px solid #f2f3f4;padding:9px 11px;font-size:15px;font-family:inherit;outline:none;box-sizing:border-box;}
.perf-ms-list{max-height:230px;overflow-y:auto;}
.perf-ms-opt{display:flex;align-items:center;gap:8px;padding:7px 11px;font-size:15px;cursor:pointer;}
.perf-ms-opt:hover{background:#f0f9ff;}
.perf-ms-foot{display:flex;justify-content:space-between;align-items:center;padding:7px 11px;border-top:1px solid #f2f3f4;font-size:13.5px;font-weight:700;color:#000;}
.perf-ms-foot a{color:#0369a1;text-decoration:none;}

/* Drawers reuse the shared .ds-drawer component; it ships without a backdrop
   (see partials/help_drawer.php), so this page supplies its own — same
   values as help.css uses for the Help Center drawer. */
.ev-drawer-bg{position:fixed;inset:0;background:rgba(17, 17, 17,.38);backdrop-filter:blur(2px);z-index:1090;}
body.ev-drawer-open{overflow:hidden;}
@media (max-width:575.98px){ .ds-drawer{width:100vw;max-width:100vw;} }
@media (max-width:640px){
  .ds-toolbar input.ds-input, .ds-toolbar select.ds-select{flex:1 1 160px;max-width:none !important;}
}
</style>

<?php
$flash_s = session()->getFlashdata('success');
$flash_e = session()->getFlashdata('error');
$base    = base_url('admin/school-events');
$evBase  = $base . '/view/' . $event['id'];
$repUrl  = base_url('admin/school-events/report/' . (int) $event['id']);

// ── Readiness: one place that says what is done and what to do next ──
$today      = date('Y-m-d');
$perfTotal  = count($performers);
$perfConf   = count(array_filter($performers, fn ($p) => $p['status'] === 'confirmed'));
$perfPend   = count(array_filter($performers, fn ($p) => $p['status'] === 'pending'));
$taskTotal  = count($checklist);
$taskDone   = count(array_filter($checklist, fn ($t) => $t['is_done']));
$taskLate   = count(array_filter($checklist, fn ($t) => !$t['is_done'] && $t['due_date'] && $t['due_date'] < $today));
$resTotal   = count($costumes ?? []);
$money0     = fn ($v) => '$' . number_format((float) $v, 2);

$steps = [
    ['performers', 'Performers', 'ri-user-star-line', 'qa-violet',
        $perfTotal === 0 ? 'todo' : ($perfPend ? 'warn' : 'done'),
        $perfTotal === 0 ? 'No one in the lineup yet' : $perfTotal . ' in the lineup · ' . $perfConf . ' confirmed' . ($perfPend ? ' · ' . $perfPend . ' pending' : ''),
        $perfTotal === 0 ? 'Add performers' : 'Manage lineup', $perfTotal === 0],
    ['team', 'Team', 'ri-team-line', 'qa-sky',
        count($team) ? 'done' : 'todo',
        count($team) ? count($team) . ' ' . (count($team) === 1 ? 'person' : 'people') . ' helping' : 'Nobody assigned to help yet',
        count($team) ? 'Manage team' : 'Add team member', !count($team)],
    ['checklist', 'Checklist', 'ri-checkbox-multiple-line', 'qa-amber',
        $taskTotal === 0 ? 'todo' : ($taskLate ? 'warn' : ($taskDone === $taskTotal ? 'done' : 'todo')),
        $taskTotal === 0 ? 'No tasks planned yet' : $taskDone . ' of ' . $taskTotal . ' done' . ($taskLate ? ' · ' . $taskLate . ' overdue' : ''),
        $taskTotal === 0 ? 'Add tasks' : 'Open checklist', $taskTotal === 0],
    ['budget', 'Budget', 'ri-money-dollar-circle-line', 'qa-green',
        count($budget) ? 'done' : 'todo',
        count($budget) ? count($budget) . ' item' . (count($budget) === 1 ? '' : 's') . ' · ' . $money0($budgetTotals['estimated']) . ' est. · ' . $money0($budgetTotals['actual']) . ' actual' : 'No costs recorded yet',
        count($budget) ? 'Open budget' : 'Add budget item', !count($budget)],
];
if (!empty($canCostume)) {
    $steps[] = ['costumes', 'Resources', 'ri-shirt-line', 'qa-pink',
        $resTotal ? 'done' : 'opt',
        $resTotal ? $resTotal . ' assigned to performers' : 'Optional — costumes, materials, audio or video',
        $resTotal ? 'Open resources' : 'Assign resource', !$resTotal];
}
$required  = array_filter($steps, fn ($s) => $s[4] !== 'opt');
$doneSteps = count(array_filter($required, fn ($s) => $s[4] === 'done'));
$readyPct  = $required ? (int) round($doneSteps / count($required) * 100) : 0;
$nextStep  = null;
foreach ($steps as $s) { if (in_array($s[4], ['warn', 'todo'], true)) { $nextStep = $s; break; } }

// ── Countdown ──
$countdown = null;
if ($event['event_date']) {
    $d = (int) round((strtotime($event['event_date']) - strtotime($today)) / 86400);
    $countdown = $d === 0 ? ['Today', 'now'] : ($d === 1 ? ['Tomorrow', 'soon']
               : ($d > 1 ? ['In ' . $d . ' days', $d <= 7 ? 'soon' : 'later'] : [abs($d) . ' day' . (abs($d) === 1 ? '' : 's') . ' ago', 'past']));
}
$flow    = ['planning' => 'Planning', 'open' => 'Open', 'closed' => 'Closed', 'completed' => 'Completed'];
$flowIdx = array_search($event['status'], array_keys($flow), true);
$flowTip = ['planning' => 'Getting things ready', 'open' => 'Lineup and sign-ups open', 'closed' => 'Lineup locked', 'completed' => 'Event is over'];
?>
<style>
.ev-top{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;flex-wrap:wrap;}
.ev-crumb{font-size:14.5px;font-weight:700;color:var(--text-secondary,#5b6172);display:flex;align-items:center;gap:6px;min-width:0;}
.ev-crumb a{color:var(--text-secondary,#5b6172);text-decoration:none;display:inline-flex;align-items:center;gap:4px;}
.ev-crumb a:hover{color:#0369a1;}
.ev-crumb b{color:var(--text-primary,#111111);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ev-btn{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:8px 14px;font-size:14.5px;font-weight:800;border:1.5px solid var(--border-field,#d9dde3);background:var(--bg-card,#fff);color:var(--text-primary,#111111);text-decoration:none;cursor:pointer;font-family:inherit;white-space:nowrap;}
.ev-btn:hover{border-color:#0ea5e9;color:#0369a1;}
.ev-head{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:18px;box-shadow:var(--shadow-card);margin-bottom:14px;overflow:hidden;}
.ev-band{height:6px;background:linear-gradient(90deg,#0ea5e9,#7dd3fc);}
.ev-band.t-recital{background:linear-gradient(90deg,#0284c7,#38bdf8);}.ev-band.t-competition{background:linear-gradient(90deg,#dc2626,#fb7185);}
.ev-band.t-workshop{background:linear-gradient(90deg,#059669,#34d399);}.ev-band.t-other{background:linear-gradient(90deg,#374151,#9ca3af);}
.ev-head-in{padding:18px 22px;display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;}
.ev-chips{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;}
.ev-chip{display:inline-flex;align-items:center;gap:5px;border-radius:999px;padding:3px 10px;font-size:13px;font-weight:800;background:#f3f4f6;color:#374151;}
.ev-chip.type{background:#e0f2fe;color:#0369a1;text-transform:uppercase;letter-spacing:.5px;}
.ev-chip.cd-now,.ev-chip.cd-soon{background:#fef3c7;color:#92400e;}.ev-chip.cd-later{background:#e0f2fe;color:#075985;}.ev-chip.cd-past{background:#f3f4f6;color:#4b5563;}
.ev-chip.st-planning{background:#fef3c7;color:#92400e;}.ev-chip.st-open{background:#d1fae5;color:#065f46;}.ev-chip.st-closed{background:#dbeafe;color:#1e40af;}
.ev-chip.st-completed{background:#dcfce7;color:#166534;}.ev-chip.st-cancelled{background:#fee2e2;color:#991b1b;}
.ev-name{font-size:26px;font-weight:900;margin:0 0 8px;color:var(--text-primary,#111111);line-height:1.2;}
.ev-meta{display:flex;gap:16px;flex-wrap:wrap;font-size:15px;font-weight:600;color:var(--text-secondary,#5b6172);}
.ev-meta span{display:inline-flex;align-items:center;gap:6px;}
.ev-meta i{color:#0369a1;}
.ev-acts{display:flex;gap:8px;align-items:flex-start;flex-wrap:wrap;}
.ev-btn.pri{background:var(--accent-grad);border-color:transparent;color:#fff;}
.ev-btn.pri:hover{color:#fff;filter:brightness(1.05);}
.ev-more{position:relative;}
.ev-more>summary{list-style:none;}
.ev-more>summary::-webkit-details-marker{display:none;}
.ev-more-menu{position:absolute;right:0;top:calc(100% + 6px);z-index:30;min-width:230px;background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:12px;box-shadow:0 16px 36px rgba(17, 17, 17,.18);padding:6px;}
.ev-more-menu a,.ev-more-menu button{display:flex;width:100%;align-items:center;gap:9px;padding:9px 10px;border-radius:9px;font-size:15px;font-weight:700;color:var(--text-primary,#111111);text-decoration:none;background:none;border:none;cursor:pointer;font-family:inherit;text-align:left;}
.ev-more-menu a:hover,.ev-more-menu button:hover{background:var(--bg-hover,#f0f9ff);}
.ev-more-menu .danger{color:#b91c1c;}
.ev-more-menu hr{border:none;border-top:1px solid var(--border-2,#f1f2f4);margin:4px 0;}
.ev-more-menu form{margin:0;}
/* status stepper */
.ev-flow{display:flex;align-items:stretch;border-top:1px solid var(--border-2,#f1f2f4);background:var(--bg-card-2,#f9fafb);}
.ev-flow form{display:contents;}
.ev-step{flex:1;display:flex;align-items:center;gap:9px;padding:11px 16px;border:none;background:none;cursor:pointer;font-family:inherit;text-align:left;position:relative;color:var(--text-secondary,#5b6172);min-width:0;}
.ev-step+.ev-step{border-left:1px solid var(--border-2,#f1f2f4);}
.ev-step:hover:not(.cur){background:var(--bg-hover,#f0f9ff);}
.ev-step .dot{width:24px;height:24px;border-radius:50%;flex:0 0 auto;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:900;border:2px solid #d7d9db;background:var(--bg-card,#fff);}
.ev-step b{display:block;font-size:14.5px;font-weight:800;color:var(--text-primary,#111111);}
.ev-step small{display:block;font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ev-step.past .dot{background:#111111;border-color:#0ea5e9;color:#fff;}
.ev-step.cur{background:#f0f9ff;cursor:default;}
.ev-step.cur::after{content:"";position:absolute;left:0;right:0;bottom:0;height:3px;background:#0284c7;}
.ev-step.cur .dot{border-color:#0ea5e9;color:#0369a1;box-shadow:0 0 0 4px rgba(14, 165, 233,.15);}
.ev-cancelled{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:11px 18px;border-top:1px solid #fecaca;background:#fef2f2;color:#991b1b;font-size:15px;font-weight:700;}
.ev-cancelled form{margin:0;}
/* section nav */
.tabs{gap:6px;border-bottom:none;padding:6px 0;margin-bottom:14px;background:var(--bg-page,#f5f6f8);}
.tab{border:1.5px solid var(--border-color,#e5e7eb);background:var(--bg-card,#fff);border-radius:11px;padding:8px 14px;margin:0;color:var(--text-primary,#111111);}
.tab:hover{border-color:#7dd3fc;color:#0369a1;}
.tab.active{background:#0284c7;border-color:#0ea5e9;color:#fff;}
.tab.active .cnt{background:rgba(255,255,255,.22);color:#fff;}
.tab .sd{width:7px;height:7px;border-radius:50%;display:inline-block;}
.sd-done{background:#10b981;}.sd-warn{background:#f59e0b;}.sd-todo{background:#d1d5db;}.sd-opt{background:transparent;}
/* overview */
.rd{margin-bottom:14px;}
.rd-hd{display:flex;align-items:center;gap:16px;padding:16px 20px;border-bottom:1px solid var(--border-2,#f1f2f4);flex-wrap:wrap;}
.rd-ring{--p:0;width:58px;height:58px;border-radius:50%;flex:0 0 auto;display:flex;align-items:center;justify-content:center;background:conic-gradient(#0ea5e9 calc(var(--p)*1%),#e0f2fe 0);}
.rd-ring span{width:44px;height:44px;border-radius:50%;background:var(--bg-card,#fff);display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:900;color:var(--text-primary,#111111);}
.rd-hd h3{margin:0;font-size:18px;font-weight:900;color:var(--text-primary,#111111);}
.rd-hd p{margin:2px 0 0;font-size:14.5px;color:var(--text-secondary,#5b6172);font-weight:600;}
.rd-next{margin-left:auto;}
.rd-list{list-style:none;margin:0;padding:0;}
.rd-row{display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid var(--border-2,#f5f6f8);}
.rd-row:last-child{border-bottom:none;}
.rd-ic{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:19px;flex:0 0 auto;background:var(--bg);color:var(--c);}
.rd-txt{flex:1;min-width:0;}
.rd-txt b{display:flex;align-items:center;gap:7px;font-size:15.5px;font-weight:800;color:var(--text-primary,#111111);}
.rd-txt small{display:block;font-size:14px;font-weight:600;color:var(--text-secondary,#5b6172);margin-top:2px;}
.rd-st{white-space:nowrap;font-size:12.5px;font-weight:800;border-radius:999px;padding:2px 8px;}
.rd-st.done{background:#d1fae5;color:#065f46;}.rd-st.warn{background:#fef3c7;color:#92400e;}.rd-st.todo{background:#f3f4f6;color:#4b5563;}.rd-st.opt{background:#f0f9ff;color:#0369a1;}
.rd-row .ev-btn{padding:6px 12px;font-size:14px;}
.ov2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;}
.ov2 .ds-card{margin:0;}
.pv-row{display:flex;align-items:center;gap:10px;padding:9px 18px;border-bottom:1px solid var(--border-2,#f5f6f8);font-size:15px;}
.pv-row:last-child{border-bottom:none;}
.pv-row .nm{flex:1;min-width:0;font-weight:700;color:var(--text-primary,#111111);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.pv-row .sub{font-size:13.5px;color:var(--text-secondary,#5b6172);font-weight:600;white-space:nowrap;}
.pv-row .late{color:#b91c1c;}
.pv-empty{padding:18px;font-size:15px;color:var(--text-secondary,#5b6172);text-align:center;}
.pv-more{display:block;padding:10px 18px;font-size:14.5px;font-weight:800;color:#0369a1;text-decoration:none;border-top:1px solid var(--border-2,#f1f2f4);}
.pv-more:hover{background:var(--bg-hover,#f6f9fc);}
.pv-money{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;padding:14px 18px;}
.pv-money div{background:var(--bg-card-2,#f9fafb);border-radius:11px;padding:10px 12px;}
.pv-money b{display:block;font-size:18px;font-weight:900;color:var(--text-primary,#111111);}
.pv-money small{font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.4px;color:var(--text-secondary,#5b6172);}
.ov-dl{display:grid;grid-template-columns:110px 1fr;gap:8px 12px;padding:14px 18px;font-size:15px;}
.ov-dl dt{font-weight:800;color:var(--text-secondary,#5b6172);font-size:13px;text-transform:uppercase;letter-spacing:.4px;padding-top:2px;}
.ov-dl dd{margin:0;font-weight:600;color:var(--text-primary,#111111);}
html[data-bs-theme="dark"] .ev-step.cur,html[data-bs-theme="dark"] .rd-st.opt{background:rgba(14, 165, 233,.18);}
@media(max-width:900px){.ov2{grid-template-columns:1fr;}}
@media(max-width:700px){
  .ev-head-in{padding:14px 16px;}.ev-name{font-size:22px;}
  .ev-flow{overflow-x:auto;}.ev-step{flex:1 0 auto;padding:10px 12px;}.ev-step small{display:none;}
  .rd-row{flex-wrap:wrap;padding:12px 16px;}.rd-txt{flex:1 1 calc(100% - 50px);}.rd-row .ev-btn{margin-left:48px;}
  .rd-next{margin-left:0;width:100%;}.rd-next .ev-btn{width:100%;justify-content:center;}
  .tabs{flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none;}.tab{flex:0 0 auto;}
  .pv-money{grid-template-columns:1fr 1fr 1fr;padding:12px;}.pv-money b{font-size:15px;}
}
</style>

<div class="pg">

    <?php if ($flash_s): ?>
    <div class="ds-alert ds-alert-success"><i class="ri-checkbox-circle-line"></i> <?= esc($flash_s) ?></div>
    <?php endif; ?>
    <?php if ($flash_e): ?>
    <div class="ds-alert ds-alert-danger"><i class="ri-error-warning-line"></i> <?= esc($flash_e) ?></div>
    <?php endif; ?>

    <div class="ev-top">
        <div class="ev-crumb"><a href="<?= $base ?>"><i class="ri-arrow-left-line"></i> Events</a><i class="ri-arrow-right-s-line"></i><b><?= esc($event['name']) ?></b></div>
    </div>

    <!-- Header — who/what/when, status as a step-by-step flow, actions grouped -->
    <div class="ev-head">
        <div class="ev-band t-<?= esc($event['type'], 'attr') ?>"></div>
        <div class="ev-head-in">
            <div style="min-width:0;flex:1 1 320px;">
                <div class="ev-chips">
                    <span class="ev-chip type"><?= esc($types[$event['type']] ?? $event['type']) ?></span>
                    <span class="ev-chip st-<?= esc($event['status'], 'attr') ?>"><i class="ri-checkbox-blank-circle-fill" style="font-size:9px;"></i> <?= ucfirst($event['status']) ?></span>
                    <?php if ($countdown && $event['status'] !== 'cancelled'): ?><span class="ev-chip cd-<?= $countdown[1] ?>"><i class="ri-timer-line"></i> <?= $countdown[0] ?></span><?php endif; ?>
                </div>
                <h2 class="ev-name"><?= esc($event['name']) ?></h2>
                <div class="ev-meta">
                    <span><i class="ri-calendar-line"></i> <?= $event['event_date'] ? date('D, M j, Y', strtotime($event['event_date'])) : 'Date TBD' ?></span>
                    <?php if ($event['start_time']): ?><span><i class="ri-time-line"></i> <?= date('g:i A', strtotime($event['start_time'])) ?><?= $event['end_time'] ? ' – ' . date('g:i A', strtotime($event['end_time'])) : '' ?></span><?php endif; ?>
                    <?php if ($event['venue']): ?><span><i class="ri-map-pin-line"></i> <?= esc($event['venue']) ?></span><?php endif; ?>
                </div>
            </div>
            <div class="ev-acts">
                <a href="<?= $base ?>/edit/<?= $event['id'] ?>" class="ev-btn"><i class="ri-edit-line"></i> Edit details</a>
                <a href="<?= esc($repUrl) ?>" class="ev-btn pri"><i class="ri-file-chart-line"></i> Event Report</a>
                <details class="ev-more">
                    <summary class="ev-btn" aria-label="More actions"><i class="ri-more-2-fill"></i></summary>
                    <div class="ev-more-menu">
                        <a href="<?= esc(base_url('admin/school-events/report/' . (int) $event['id'] . '/export/xlsx')) ?>"><i class="ri-file-excel-2-line" style="color:#059669;"></i> Download Excel</a>
                        <a href="<?= esc(base_url('admin/school-events/report/' . (int) $event['id'] . '/export/pdf')) ?>" target="_blank" rel="noopener"><i class="ri-file-pdf-2-line" style="color:#dc2626;"></i> Download PDF</a>
                        <hr>
                        <?php if ($event['status'] !== 'cancelled'): ?>
                        <form method="post" action="<?= $base ?>/status/<?= $event['id'] ?>" onsubmit="return confirm('Mark this event as cancelled?');">
                            <?= csrf_field() ?><input type="hidden" name="status" value="cancelled">
                            <button type="submit"><i class="ri-close-circle-line"></i> Mark as cancelled</button>
                        </form>
                        <?php endif; ?>
                        <form method="post" action="<?= $base ?>/delete/<?= $event['id'] ?>" onsubmit="return confirm('Delete this event and all its data? This cannot be undone.');">
                            <?= csrf_field() ?>
                            <button type="submit" class="danger"><i class="ri-delete-bin-line"></i> Delete event</button>
                        </form>
                    </div>
                </details>
                <script>
                /* V5.9.630 — the ⋮ menu is shown on <body> (fixed, kept inside the screen). Inside the
                   header card it was clipped by the card's overflow:hidden and hidden behind the stepper. */
                (function () {
                    var d = document.currentScript.previousElementSibling, m = d.querySelector('.ev-more-menu'), s = d.querySelector('summary');
                    function place() {
                        if (!d.open) return;
                        var b = s.getBoundingClientRect(), vw = window.innerWidth, vh = window.innerHeight, w = m.offsetWidth, h = m.offsetHeight;
                        if (b.bottom < 0 || b.top > vh) { d.open = false; return; }
                        m.style.left = Math.max(8, Math.min(b.right - w, vw - w - 8)) + 'px';
                        m.style.top = (b.bottom + 6 + h > vh - 8 && b.top - 6 - h > 8 ? b.top - 6 - h : b.bottom + 6) + 'px';
                    }
                    d.addEventListener('toggle', function () {
                        if (d.open) { document.body.appendChild(m); m.style.cssText = 'position:fixed;right:auto;z-index:100000;display:block;'; place(); }
                        else { m.style.cssText = ''; d.appendChild(m); }
                    });
                    document.addEventListener('click', function (e) { if (d.open && !d.contains(e.target) && !m.contains(e.target)) d.open = false; });
                    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') d.open = false; });
                    window.addEventListener('scroll', place, true); window.addEventListener('resize', place);
                })();
                </script>
            </div>
        </div>
        <?php if ($event['status'] === 'cancelled'): ?>
        <div class="ev-cancelled">
            <span><i class="ri-close-circle-line"></i> This event is cancelled.</span>
            <form method="post" action="<?= $base ?>/status/<?= $event['id'] ?>">
                <?= csrf_field() ?><input type="hidden" name="status" value="planning">
                <button type="submit" class="ev-btn"><i class="ri-refresh-line"></i> Reopen as Planning</button>
            </form>
        </div>
        <?php else: ?>
        <form method="post" action="<?= $base ?>/status/<?= $event['id'] ?>" class="ev-flow" aria-label="Event status">
            <?= csrf_field() ?>
            <?php $i = 0; foreach ($flow as $k => $label): $cls = $flowIdx === false ? '' : ($i < $flowIdx ? 'past' : ($i === $flowIdx ? 'cur' : '')); ?>
            <button type="<?= $cls === 'cur' ? 'button' : 'submit' ?>" name="status" value="<?= $k ?>" class="ev-step <?= $cls ?>"
                    title="<?= $cls === 'cur' ? 'Current status' : 'Set status to ' . $label ?>"<?= $cls === 'cur' ? ' aria-current="step"' : '' ?>>
                <span class="dot"><?= $cls === 'past' ? '<i class="ri-check-line"></i>' : $i + 1 ?></span>
                <span style="min-width:0;"><b><?= $label ?></b><small><?= $flowTip[$k] ?></small></span>
            </button>
            <?php $i++; endforeach; ?>
        </form>
        <?php endif; ?>
    </div>

    <!-- Quick Actions — top of the page, on every tab (links open the matching drawer) -->
    <?php
      $qa = [
          ['performers', 'Add Performer',      'ri-user-add-line',              'qa-violet', $perfTotal . ' in lineup',                                      'event-performers'],
          ['team',       'Add Team Member',    'ri-team-line',                  'qa-sky',    count($team) . ' on the team',                                   'event-team'],
          ['checklist',  'Add Checklist Task', 'ri-checkbox-multiple-line',     'qa-amber',  $taskDone . ' of ' . $taskTotal . ' done',                       null],
          ['budget',     'Add Budget Item',    'ri-money-dollar-circle-line',   'qa-green',  '$' . number_format((float) ($budgetTotals['estimated'] ?? 0), 0) . ' estimated', 'event-budget'],
      ];
      if (!empty($canCostume)) {
          $qa[] = ['costumes', 'Assign Resource', 'ri-shirt-line', 'qa-pink', $resTotal . ' assigned', 'event-resources'];
      }
    ?>
    <nav class="qa-strip" aria-label="Quick actions">
        <span class="qa-strip-lbl"><i class="ri-flashlight-fill"></i> Quick Actions</span>
        <div class="qa-tiles">
            <?php foreach ($qa as [$t, $label, $icon, $tone, $meta, $tour]): ?>
            <a href="<?= $evBase ?>?tab=<?= $t ?>&open=add" class="qa-tile <?= $tone ?><?= $tab === $t ? ' is-here' : '' ?>"<?= $tour ? ' data-tour="' . $tour . '"' : '' ?>>
                <span class="qa-ic"><i class="<?= $icon ?>"></i></span>
                <span class="qa-txt"><b><?= $label ?></b><small><?= esc($meta) ?></small></span>
                <i class="ri-add-line qa-plus" aria-hidden="true"></i>
            </a>
            <?php endforeach; ?>
        </div>
    </nav>
    <style>
    .qa-strip{display:flex;flex-direction:column;gap:9px;margin:0 0 14px;padding:12px 14px 14px;background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:16px;box-shadow:var(--shadow-card);}
    .qa-strip-lbl{display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--text-secondary,#5b6172);white-space:nowrap;padding-left:2px;}
    .qa-strip-lbl i{color:#f59e0b;font-size:17px;}
    .qa-tiles{display:grid;grid-template-columns:repeat(<?= count($qa) ?>,minmax(0,1fr));gap:10px;flex:1;min-width:0;}
    .qa-tile{--c:#0ea5e9;--bg:#f0f9ff;position:relative;display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:12px;border:1.5px solid var(--border-color,#e5e7eb);background:var(--bg-card,#fff);text-decoration:none;color:var(--text-primary,#111111);transition:border-color .15s,box-shadow .15s,transform .15s;min-width:0;}
    .qa-tile:hover,.qa-tile:focus-visible{border-color:var(--c);box-shadow:0 8px 20px rgba(35, 38, 45,.08);transform:translateY(-1px);color:var(--text-primary,#111111);outline:none;}
    .qa-tile.is-here{border-color:var(--c);background:var(--bg);}
    .qa-ic{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:var(--bg);color:var(--c);font-size:20px;flex:0 0 auto;}
    .qa-txt{display:flex;flex-direction:column;min-width:0;line-height:1.25;}
    .qa-txt b{font-size:15px;font-weight:800;line-height:1.2;overflow-wrap:anywhere;}
    .qa-txt small{font-size:13.5px;font-weight:600;color:var(--text-secondary,#5b6172);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .qa-plus{display:none;}
    .qa-violet{--c:#0ea5e9;--bg:#f0f9ff;}.qa-sky{--c:#0284c7;--bg:#e0f2fe;}.qa-amber{--c:#d97706;--bg:#fef3c7;}.qa-green{--c:#059669;--bg:#d1fae5;}.qa-pink{--c:#475569;--bg:#f1f5f9;}
    html[data-bs-theme="dark"] .qa-tile{--bg:rgba(255,255,255,.06);}
    @media(max-width:1100px){.qa-tiles{grid-template-columns:repeat(3,minmax(0,1fr));}}
    @media(max-width:900px){.qa-tiles{grid-template-columns:repeat(2,minmax(0,1fr));}}
    @media(max-width:600px){.qa-tile{padding:9px 10px;gap:8px;}.qa-ic{width:32px;height:32px;font-size:18px;}}
    </style>

    <!-- Section nav (sticky) — counts + a dot showing each section's readiness -->
    <?php $dot = []; foreach ($steps as $s) { $dot[$s[0]] = $s[4]; } ?>
    <div class="tabs" data-tour="event-tabs">
        <a href="<?= $evBase ?>?tab=overview"   class="tab <?= $tab==='overview' ? 'active' : '' ?>"><i class="ri-dashboard-line"></i> Overview</a>
        <a href="<?= $evBase ?>?tab=performers" class="tab <?= $tab==='performers' ? 'active' : '' ?>"><span class="sd sd-<?= $dot['performers'] ?>"></span> Performers <span class="cnt"><?= $perfTotal ?></span></a>
        <a href="<?= $evBase ?>?tab=team"       class="tab <?= $tab==='team' ? 'active' : '' ?>"><span class="sd sd-<?= $dot['team'] ?>"></span> Team <span class="cnt"><?= count($team) ?></span></a>
        <a href="<?= $evBase ?>?tab=checklist"  class="tab <?= $tab==='checklist' ? 'active' : '' ?>"><span class="sd sd-<?= $dot['checklist'] ?>"></span> Checklist <span class="cnt"><?= $taskDone ?>/<?= $taskTotal ?></span></a>
        <a href="<?= $evBase ?>?tab=budget"     class="tab <?= $tab==='budget' ? 'active' : '' ?>"><span class="sd sd-<?= $dot['budget'] ?>"></span> Budget <span class="cnt"><?= count($budget) ?></span></a>
        <a href="<?= $evBase ?>?tab=costumes"   class="tab <?= $tab==='costumes' ? 'active' : '' ?>" data-tour="event-resources-tab"><span class="sd sd-<?= $dot['costumes'] ?? 'opt' ?>"></span> Resources <span class="cnt"><?= $resTotal ?></span></a>
    </div>

    <!-- ═══════════ OVERVIEW — readiness checklist, then a preview of every section ═══════════ -->
    <?php if ($tab === 'overview'): ?>
    <div class="ds-card rd" data-tour="event-review">
        <div class="rd-hd">
            <div class="rd-ring" style="--p:<?= $readyPct ?>;"><span><?= $readyPct ?>%</span></div>
            <div>
                <h3><?= $readyPct === 100 ? 'All set — this event is ready' : 'Event readiness' ?></h3>
                <p><?= $doneSteps ?> of <?= count($required) ?> steps complete<?= $nextStep ? ' · Next: ' . esc(strtolower($nextStep[6])) : '' ?></p>
            </div>
            <?php if ($nextStep): ?>
            <div class="rd-next"><a class="ev-btn pri" href="<?= $evBase ?>?tab=<?= $nextStep[0] ?><?= $nextStep[7] ? '&open=add' : '' ?>"><i class="ri-arrow-right-line"></i> <?= esc($nextStep[6]) ?></a></div>
            <?php endif; ?>
        </div>
        <ul class="rd-list">
            <?php foreach ($steps as [$t, $label, $icon, $tone, $state, $text, $cta, $isAdd]): ?>
            <li class="rd-row <?= $tone ?>">
                <span class="rd-ic"><i class="<?= $icon ?>"></i></span>
                <span class="rd-txt">
                    <b><?= $label ?> <span class="rd-st <?= $state ?>"><?= ['done' => 'Done', 'warn' => 'Needs attention', 'todo' => 'To do', 'opt' => 'Optional'][$state] ?></span></b>
                    <small><?= esc($text) ?></small>
                </span>
                <a class="ev-btn" href="<?= $evBase ?>?tab=<?= $t ?><?= $isAdd ? '&open=add' : '' ?>"><?= $isAdd ? '<i class="ri-add-line"></i>' : '' ?> <?= esc($cta) ?></a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- Students & Costumes — who is in the event, what they were given, and what is still unpaid / not returned -->
    <?php if (!empty($eventReport)):
        $scRows  = $eventReport['students'];
        $scSum   = $eventReport['summary'];
        $scSplit = $eventReport['has_split'];
        $scOwe   = array_column($remind['students'] ?? [], 'due', 'student_id');
        $scMoney = fn ($v) => '$' . number_format((float) $v, 2);
        $scPill  = static function (string $v): string {
            $l = strtolower($v);
            $t = match (true) {
                in_array($l, ['paid', 'confirmed', 'free'], true), str_starts_with($l, 'returned') => 'ok',
                in_array($l, ['partially paid', 'pending', 'not returned yet', 'return requested', 'not in lineup'], true) => 'warn',
                in_array($l, ['unpaid', 'overdue', 'cancelled', 'lost', 'damaged'], true) => 'bad',
                default => 'mute',
            };
            return '<span class="sc-pill sc-' . $t . '">' . esc($v) . '</span>';
        };
    ?>
    <style>
    .sc-hd{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:14px 18px;border-bottom:1px solid var(--border-2,#f1f2f4);}
    .sc-hd h3{margin:0;font-size:17px;font-weight:900;display:flex;align-items:center;gap:8px;color:var(--text-primary,#111111);}
    .sc-hd h3 i{color:#0369a1;font-size:20px;}
    .sc-hd .meta{font-size:14px;font-weight:700;color:var(--text-secondary,#5b6172);}
    .sc-hd .acts{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap;}
    .sc-chips{display:flex;gap:8px;flex-wrap:wrap;padding:10px 18px;border-bottom:1px solid var(--border-2,#f1f2f4);}
    .sc-chip{font-size:14px;font-weight:700;border-radius:999px;padding:4px 11px;background:var(--bg-card-2,#f5f6f8);color:var(--text-primary,#111111);}
    .sc-chip.bad{background:#fee2e2;color:#b91c1c;}.sc-chip.warn{background:#fef3c7;color:#92400e;}.sc-chip.ok{background:#d1fae5;color:#065f46;}
    table.sc-t{width:100%;border-collapse:collapse;font-variant-numeric:tabular-nums;}
    table.sc-t th{background:var(--bg-card-2,#f9fafb);font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;color:var(--text-secondary,#5b6172);padding:9px 10px;text-align:left;white-space:nowrap;}
    table.sc-t td{padding:9px 10px;font-size:15px;border-top:1px solid var(--border-2,#f1f2f4);vertical-align:middle;white-space:nowrap;color:var(--text-primary,#111111);}
    table.sc-t tr.cont td{border-top:1px dashed var(--border-2,#f1f2f4);}
    table.sc-t td.n,table.sc-t th.n{text-align:right;}
    table.sc-t small{display:block;font-size:13px;font-weight:600;color:var(--text-secondary,#5b6172);}
    .sc-who{font-weight:800;}
    .sc-pill{display:inline-block;border-radius:999px;padding:2px 9px;font-size:13px;font-weight:800;}
    .sc-ok{background:#d1fae5;color:#065f46;}.sc-warn{background:#fef3c7;color:#92400e;}.sc-bad{background:#fee2e2;color:#b91c1c;}.sc-mute{background:#f3f4f6;color:#374151;}
    .sc-acts{display:flex;gap:5px;justify-content:flex-end;}
    .sc-act{display:inline-flex;align-items:center;justify-content:center;gap:4px;height:30px;min-width:30px;padding:0 7px;font-size:17px !important;border-radius:8px;border:1.5px solid var(--border-field,#d9dde3);background:var(--bg-card,#fff);font-size:13.5px;font-weight:800;color:var(--text-primary,#111111);text-decoration:none;cursor:pointer;font-family:inherit;white-space:nowrap;}
    .sc-act:hover{border-color:#0ea5e9;color:#0369a1;}
    .sc-act.warn{border-color:#fcd34d;background:#fffbeb;color:#92400e;}
    .sc-act.pay{border-color:#a7f3d0;background:#ecfdf5;color:#065f46;}
    .sc-empty{padding:22px;text-align:center;font-size:15px;color:var(--text-secondary,#5b6172);}
    </style>
    <div class="ds-card" id="studentsCostumes" style="margin-bottom:14px;">
        <div class="sc-hd">
            <h3><i class="ri-user-star-line"></i> Students &amp; Costumes</h3>
            <span class="meta"><?= (int) $scSum['students'] ?> students · <?= (int) $scSum['items'] ?> items</span>
            <div class="acts">
                <?php if (!empty($remind['students'])): ?>
                <button type="button" class="ev-btn pri" onclick="rmdOpen()"><i class="ri-mail-send-line"></i> Send reminder (<?= count($remind['students']) ?>)</button>
                <?php endif; ?>
                <a class="ev-btn" href="<?= esc($repUrl) ?>"><i class="ri-file-chart-line"></i> Full report</a>
            </div>
        </div>
        <?php if ($scRows): ?>
        <div class="sc-chips">
            <span class="sc-chip <?= $remind['students'] ? 'bad' : 'ok' ?>"><?= $remind['students'] ? count($remind['students']) . ' student' . (count($remind['students']) === 1 ? '' : 's') . ' owe ' . $scMoney($remind['summary']['due'] ?? 0) : 'Everyone has paid' ?></span>
            <span class="sc-chip">Costumes paid <?= $scMoney($scSum['res_paid']) ?> of <?= $scMoney($scSum['res_amount']) ?></span>
            <?php if ($scSplit): ?><span class="sc-chip">Event fees paid <?= $scMoney($scSum['fee_paid']) ?> of <?= $scMoney($scSum['fee_total']) ?></span><?php endif; ?>
            <span class="sc-chip" style="margin-left:auto;background:none;color:var(--text-secondary,#5b6172);"><i class="ri-notification-3-line"></i> Remind · <i class="ri-money-dollar-circle-line"></i> Collect costume · <i class="ri-scales-3-line"></i> Collect fee · <i class="ri-arrow-go-back-line"></i> Return</span>
            <?php if ($scSum['rent']): ?><span class="sc-chip <?= $scSum['not_returned'] ? 'warn' : 'ok' ?>"><?= (int) $scSum['not_returned'] ?> of <?= (int) $scSum['rent'] ?> rentals not returned</span><?php endif; ?>
        </div>
        <div class="tbl-scroll">
        <table class="sc-t">
            <thead><tr>
                <th>#</th><th>Student</th><th>Costume / Resource</th><th>Buy / Rent</th><th>Amount · Paid?</th><th>Return</th>
                <?php if ($scSplit): ?><th>Event fee</th><?php endif; ?>
                <th class="n">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($scRows as $row): $first = !empty($row['first']); ?>
            <tr<?= $first ? '' : ' class="cont"' ?>>
                <td><?= esc((string) $row['no']) ?></td>
                <td><?php if ($first): ?><span class="sc-who"><?= esc($row['student']) ?></span><small><?= esc($row['student_id']) ?><?= $row['status'] !== '' ? ' · ' . esc($row['status']) : '' ?></small><?php endif; ?></td>
                <td><?php if ($row['resource'] !== ''): ?><?= esc($row['resource']) ?><small><?= esc($row['type']) ?></small><?php else: ?><span style="color:var(--text-secondary);">—</span><?php endif; ?></td>
                <td><?= esc($row['buy_rent']) ?></td>
                <td><?= $row['amount'] !== '' ? $scMoney($row['amount']) : '' ?> <?= $row['pay_status'] !== '' ? $scPill($row['pay_status']) : '' ?></td>
                <td><?php if ($row['return_status'] !== ''): ?><?= $scPill($row['return_status']) ?><?php if ($row['return_by'] && !str_starts_with($row['return_status'], 'Returned')): ?><small>by <?= date('m/d/Y', strtotime($row['return_by'])) ?></small><?php endif; ?><?php endif; ?></td>
                <?php if ($scSplit): ?>
                <td><?php if ($row['fee'] !== ''): ?><?= $scMoney($row['fee']) ?> <?= $row['fee_status'] !== '' ? $scPill($row['fee_status']) : '' ?><?php endif; ?></td>
                <?php endif; ?>
                <td><div class="sc-acts">
                    <?php if ($first && $row['sid'] && isset($scOwe[$row['sid']])): ?>
                        <button type="button" class="sc-act warn" onclick="scRemind(<?= (int) $row['sid'] ?>)" title="Send a payment reminder to this student" aria-label="Remind"><i class="ri-notification-3-line"></i></button>
                    <?php endif; ?>
                    <?php if ($row['res_order_id'] && $row['res_due'] > 0): ?>
                        <a class="sc-act pay" href="<?= base_url('admin/invoices/view/' . (int) $row['res_order_id']) ?>" title="Collect costume payment — opens the invoice" aria-label="Collect costume payment"><i class="ri-money-dollar-circle-line"></i></a>
                    <?php endif; ?>
                    <?php if ($first && $row['fee_order_id'] && in_array($row['fee_status'], ['Unpaid', 'Overdue', 'Partially paid'], true)): ?>
                        <a class="sc-act pay" href="<?= base_url('admin/invoices/view/' . (int) $row['fee_order_id']) ?>" title="Collect event fee — opens the invoice" aria-label="Collect event fee"><i class="ri-scales-3-line"></i></a>
                    <?php endif; ?>
                    <?php if ($row['can_return'] && !empty($canCostume)): ?>
                        <button type="button" class="sc-act" onclick="scReturn(<?= (int) $row['assignment_id'] ?>, <?= esc(json_encode($row['resource'] . ' — ' . ($row['student'] !== '' ? $row['student'] : 'same student')), 'attr') ?>)" title="Record the return of this rental" aria-label="Record return"><i class="ri-arrow-go-back-line"></i></button>
                    <?php endif; ?>
                </div></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
        <div class="sc-empty">No students yet. <a href="<?= $evBase ?>?tab=performers&open=add" style="color:#0369a1;font-weight:800;">Add performers</a></div>
        <?php endif; ?>
    </div>

    <?php if (!empty($canCostume)): ?>
    <!-- Record a rental return (same endpoint and rules as Product Rentals → Outstanding) -->
    <div class="ev-drawer-bg" id="scReturnDrawerBg" hidden onclick="closeDrawer('scReturnDrawer')"></div>
    <aside class="ds-drawer" id="scReturnDrawer" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1">
        <div class="ds-drawer-hd">
            <span class="ds-drawer-title"><i class="ri-arrow-go-back-line"></i> Record return</span>
            <button type="button" class="ds-modal-close" onclick="closeDrawer('scReturnDrawer')"><i class="ri-close-line"></i></button>
        </div>
        <div class="ds-drawer-body">
            <form method="post" id="scReturnForm" action="" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
                <p id="scReturnWhat" style="font-weight:800;margin:0 0 12px;"></p>
                <div class="ds-field"><label class="ds-label">Condition</label>
                    <select class="ds-input" name="condition" required>
                        <option value="good">Good — no charge</option>
                        <option value="minor_damage">Minor damage — 25% of deposit</option>
                        <option value="major_damage">Major damage — 75% of deposit</option>
                        <option value="lost">Lost — charged at item price</option>
                    </select></div>
                <div class="ds-field"><label class="ds-label">Returned on</label><input class="ds-input" type="date" name="returned_date" value="<?= date('Y-m-d') ?>"></div>
                <div class="ds-field"><label class="ds-label">Remarks</label><input class="ds-input" name="remarks" maxlength="500" placeholder="Condition notes (optional)"></div>
                <div class="ds-field"><label class="ds-label">Photo <span style="font-weight:400;text-transform:none;">(optional)</span></label><input class="ds-input" type="file" name="photo" accept="image/png,image/jpeg,image/webp"></div>
                <button type="submit" class="ds-btn" style="width:100%;justify-content:center;"><i class="ri-check-line"></i> Save return</button>
            </form>
        </div>
    </aside>
    <?php endif; ?>
    <script>
    function scReturn(id, what) {
        var f = document.getElementById('scReturnForm'); if (!f) return;
        f.action = <?= json_encode(base_url('admin/product-rentals/return/')) ?> + id;
        document.getElementById('scReturnWhat').textContent = what;
        openDrawer('scReturnDrawer');
    }
    // Remind one student: open the shared dialog with only that student ticked.
    function scRemind(sid) {
        var boxes = document.querySelectorAll('#remindModal .rmd-chk');
        boxes.forEach(function (b) { b.checked = String(b.value) === String(sid); b.dispatchEvent(new Event('change', { bubbles: true })); });
        rmdOpen();
    }
    </script>
    <?php endif; ?>

    <div class="ov2">
        <!-- Details -->
        <div class="ds-card">
            <div class="ds-card-hd"><span class="card-hd-title">Event details</span><a href="<?= $base ?>/edit/<?= $event['id'] ?>" class="ds-card-hd-meta" style="color:#0369a1;font-weight:800;text-decoration:none;">Edit</a></div>
            <?php if ($event['description']): ?><div class="desc-box" style="margin:14px 18px 0;"><?= nl2br(esc($event['description'])) ?></div><?php endif; ?>
            <dl class="ov-dl">
                <dt>Type</dt><dd><?= esc($types[$event['type']] ?? $event['type']) ?></dd>
                <dt>Date</dt><dd><?= $event['event_date'] ? date('l, M j, Y', strtotime($event['event_date'])) : '—' ?><?= $countdown ? ' <span class="ev-chip cd-' . $countdown[1] . '" style="margin-left:4px;">' . $countdown[0] . '</span>' : '' ?></dd>
                <dt>Time</dt><dd><?= $event['start_time'] ? date('g:i A', strtotime($event['start_time'])) . ($event['end_time'] ? ' – ' . date('g:i A', strtotime($event['end_time'])) : '') : '—' ?></dd>
                <dt>Venue</dt><dd><?= esc($event['venue'] ?: '—') ?></dd>
                <dt>Status</dt><dd><span class="ev-chip st-<?= esc($event['status'], 'attr') ?>"><?= ucfirst($event['status']) ?></span></dd>
            </dl>
        </div>

        <!-- Lineup -->
        <div class="ds-card">
            <div class="ds-card-hd"><span class="card-hd-title">Lineup</span><span class="ds-card-hd-meta"><?= $perfConf ?> of <?= $perfTotal ?> confirmed</span></div>
            <?php if (!$performers): ?><div class="pv-empty">No performers yet. <a href="<?= $evBase ?>?tab=performers&open=add" style="color:#0369a1;font-weight:800;">Add the first one</a></div><?php endif; ?>
            <?php foreach (array_slice($performers, 0, 6) as $p): ?>
            <div class="pv-row"><span class="nm"><?= esc($p['student_name'] ?: $p['name'] ?: 'Unnamed') ?></span><span class="sub"><?= esc($p['performance'] ?: '') ?></span><span class="ds-badge s-<?= esc($p['status'], 'attr') ?>"><?= ucfirst($p['status']) ?></span></div>
            <?php endforeach; ?>
            <?php if ($performers): ?><a class="pv-more" href="<?= $evBase ?>?tab=performers"><?= $perfTotal > 6 ? 'See all ' . $perfTotal . ' performers' : 'Manage lineup' ?> <i class="ri-arrow-right-line"></i></a><?php endif; ?>
        </div>

        <!-- Open tasks -->
        <?php $open = array_values(array_filter($checklist, fn ($t) => !$t['is_done'])); ?>
        <div class="ds-card">
            <div class="ds-card-hd"><span class="card-hd-title">Open tasks</span><span class="ds-card-hd-meta"><?= count($open) ?> open<?= $taskLate ? ' · <span style="color:#b91c1c;">' . $taskLate . ' overdue</span>' : '' ?></span></div>
            <?php if (!$open): ?><div class="pv-empty"><?= $taskTotal ? 'Every task is done. 🎉' : 'No tasks yet.' ?> <a href="<?= $evBase ?>?tab=checklist&open=add" style="color:#0369a1;font-weight:800;">Add a task</a></div><?php endif; ?>
            <?php foreach (array_slice($open, 0, 5) as $t): $late = $t['due_date'] && $t['due_date'] < $today; ?>
            <div class="pv-row"><i class="ri-checkbox-blank-circle-line" style="color:#9ca3af;"></i><span class="nm"><?= esc($t['task']) ?></span>
                <span class="sub<?= $late ? ' late' : '' ?>"><?= $t['assignee_name'] ? esc($t['assignee_name']) . ' · ' : '' ?><?= $t['due_date'] ? ($late ? 'Overdue · ' : 'Due ') . date('M j', strtotime($t['due_date'])) : 'No due date' ?></span></div>
            <?php endforeach; ?>
            <?php if ($checklist): ?><a class="pv-more" href="<?= $evBase ?>?tab=checklist">Open checklist <i class="ri-arrow-right-line"></i></a><?php endif; ?>
        </div>

        <!-- Money + team + resources -->
        <div class="ds-card">
            <div class="ds-card-hd"><span class="card-hd-title">Budget</span><span class="ds-card-hd-meta"><?= count($budget) ?> item<?= count($budget) === 1 ? '' : 's' ?></span></div>
            <?php $var = (float) $budgetTotals['actual'] - (float) $budgetTotals['estimated']; ?>
            <div class="pv-money">
                <div><small>Estimated</small><b><?= $money0($budgetTotals['estimated']) ?></b></div>
                <div><small>Actual</small><b><?= $money0($budgetTotals['actual']) ?></b></div>
                <div><small><?= $var > 0 ? 'Over' : 'Under' ?> budget</small><b style="color:<?= $var > 0 ? '#b91c1c' : '#047857' ?>;"><?= $money0(abs($var)) ?></b></div>
            </div>
            <div class="ds-card-hd" style="border-top:1px solid var(--border-2,#f1f2f4);"><span class="card-hd-title">Team</span><span class="ds-card-hd-meta"><?= count($team) ?></span></div>
            <?php if (!$team): ?><div class="pv-empty">Nobody assigned yet. <a href="<?= $evBase ?>?tab=team&open=add" style="color:#0369a1;font-weight:800;">Add team member</a></div><?php endif; ?>
            <?php foreach (array_slice($team, 0, 4) as $m): ?>
            <div class="pv-row"><i class="ri-user-line" style="color:#0284c7;"></i><span class="nm"><?= esc($m['user_name'] ?: $m['name'] ?: '—') ?></span><span class="sub"><?= esc($m['role'] ?: '') ?></span></div>
            <?php endforeach; ?>
            <?php if (!empty($canCostume)): ?>
            <a class="pv-more" href="<?= $evBase ?>?tab=costumes"><i class="ri-shirt-line"></i> <?= $resTotal ?> resource assignment<?= $resTotal === 1 ? '' : 's' ?> <i class="ri-arrow-right-line"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ═══════════ PERFORMERS ═══════════ -->
    <?php if ($tab === 'performers'): ?>
    <div class="ds-toolbar">
        <input type="text" class="ds-input" id="perfSearch" style="max-width:240px;flex:1 1 200px;" placeholder="Search by name or performance…"
               oninput="evFilter('perfBody', this.value, document.getElementById('perfStatusF').value)">
        <select class="ds-select" id="perfStatusF" style="max-width:150px;" onchange="evFilter('perfBody', document.getElementById('perfSearch').value, this.value)">
            <option value="">All Status</option>
            <option value="confirmed">Confirmed</option>
            <option value="pending">Pending</option>
            <option value="cancelled">Cancelled</option>
        </select>
        <div style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap;">
            <?php if (!empty($remind['students'])): ?>
            <button type="button" class="ds-btn-ghost" onclick="rmdOpen()"><i class="ri-mail-send-line"></i> Remind participants (<?= count($remind['students']) ?>)</button>
            <?php endif; ?>
            <button type="button" class="ds-btn" onclick="openDrawer('perfAddDrawer')"><i class="ri-user-add-line"></i> Add Performer</button>
        </div>
    </div>

    <div class="ds-card">
        <div class="ds-card-hd"><span class="card-hd-title">Performance Lineup</span><span class="ds-card-hd-meta"><?= count($performers) ?> performer<?= count($performers) === 1 ? '' : 's' ?></span></div>
        <?php if (empty($performers)): ?>
            <div class="ds-empty">
                <i class="ri-user-star-line"></i>
                No performers added yet.
                <div style="margin-top:14px;"><button type="button" class="ds-btn" onclick="openDrawer('perfAddDrawer')"><i class="ri-user-add-line"></i> Add Performer</button></div>
            </div>
        <?php else: ?>
        <div class="tbl-scroll">
        <table>
            <thead><tr><th>#</th><th>Performer</th><th>Performance</th><th>Status</th><th></th></tr></thead>
            <tbody id="perfBody">
            <?php foreach ($performers as $p): $search = strtolower(trim(($p['student_name'] ?: $p['name'] ?: '') . ' ' . $p['performance'])); ?>
                <tr data-row data-search="<?= esc($search, 'attr') ?>" data-status="<?= esc($p['status'], 'attr') ?>">
                    <td style="font-weight:800;color:#0369a1;"><?= $p['order_no'] ?? '—' ?></td>
                    <td style="font-weight:700;"><?= esc($p['student_name'] ?: $p['name'] ?: 'Unnamed') ?><?= $p['student_name'] ? '' : ' <span class="cat-pill">guest</span>' ?></td>
                    <td><?= esc($p['performance'] ?: '—') ?></td>
                    <td><span class="ds-badge s-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button type="button" class="icon-btn ib-edit" title="Edit" onclick="openEditPerformer(this.dataset)"
                                data-id="<?= (int) $p['id'] ?>" data-performance="<?= esc($p['performance'] ?? '', 'attr') ?>"
                                data-order="<?= (int) ($p['order_no'] ?? 0) ?>" data-status="<?= esc($p['status'], 'attr') ?>">
                            <i class="ri-edit-line"></i>
                        </button>
                        <form method="post" action="<?= $base ?>/performers/delete/<?= $event['id'] ?>/<?= $p['id'] ?>" onsubmit="return confirm('Remove performer?');" style="display:inline;">
                            <?= csrf_field() ?><button class="icon-btn ib-del"><i class="ri-delete-bin-line"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr data-nomatch style="display:none;"><td colspan="5" class="empty-row">No performers match your search.</td></tr>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Add Performer drawer — same multi-select + guest fields/logic as before -->
    <div class="ev-drawer-bg" id="perfAddDrawerBg" hidden onclick="closeDrawer('perfAddDrawer')"></div>
    <aside class="ds-drawer" id="perfAddDrawer" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1">
        <div class="ds-drawer-hd">
            <span class="ds-drawer-title"><i class="ri-user-add-line"></i> Add Performer</span>
            <button type="button" class="ds-modal-close" onclick="closeDrawer('perfAddDrawer')"><i class="ri-close-line"></i></button>
        </div>
        <div class="ds-drawer-body">
            <form method="post" action="<?= $base ?>/performers/add/<?= $event['id'] ?>" id="perfForm">
                <?= csrf_field() ?>
                <div class="ds-field">
                    <label class="ds-label">Students <span style="font-weight:400;text-transform:none;">(select one or many)</span></label>
                    <div class="perf-ms" id="perfMs">
                        <div class="perf-ms-box" onclick="perfMsOpen(event)">
                            <span class="perf-ms-chips" id="perfMsChips"><span class="perf-ms-ph">— pick students —</span></span>
                            <span class="perf-ms-car">▾</span>
                        </div>
                        <div class="perf-ms-pop" id="perfMsPop">
                            <input type="text" class="perf-ms-search" id="perfMsSearch" placeholder="Search students…" autocomplete="off">
                            <div class="perf-ms-list" id="perfMsList">
                                <?php foreach ($students as $s): ?>
                                    <label class="perf-ms-opt" data-name="<?= esc(strtolower($s['name']), 'attr') ?>">
                                        <input type="checkbox" name="student_ids[]" value="<?= (int) $s['id'] ?>" data-label="<?= esc($s['name'], 'attr') ?>">
                                        <span><?= esc($s['name']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <div class="perf-ms-foot">
                                <span id="perfMsCount">0 selected</span>
                                <a href="#" onclick="perfMsClear();return false;">clear</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="ds-field"><label class="ds-label">or Guest Name</label><input type="text" class="ds-input" name="name" placeholder="External performer"></div>
                <div class="ds-field"><label class="ds-label">Performance</label><input type="text" class="ds-input" name="performance" placeholder="e.g. Varnam"></div>
                <div class="ds-field"><label class="ds-label">Order</label><input type="number" class="ds-input" name="order_no" min="1" placeholder="#"></div>
                <div class="ds-field"><label class="ds-label">Status</label>
                    <select class="ds-select" name="status"><option value="confirmed" selected>Confirmed</option><option value="pending">Pending</option></select>
                </div>
            </form>
        </div>
        <div class="ds-drawer-ft">
            <button type="button" class="ds-btn-ghost" onclick="closeDrawer('perfAddDrawer')">Cancel</button>
            <button type="submit" form="perfForm" class="ds-btn"><i class="ri-user-add-line"></i> Add to Lineup</button>
        </div>
    </aside>

    <!-- Edit Performer drawer — performance/order/status only; identity is not reassignable -->
    <div class="ev-drawer-bg" id="perfEditDrawerBg" hidden onclick="closeDrawer('perfEditDrawer')"></div>
    <aside class="ds-drawer" id="perfEditDrawer" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1">
        <div class="ds-drawer-hd">
            <span class="ds-drawer-title"><i class="ri-edit-line"></i> Edit Performer</span>
            <button type="button" class="ds-modal-close" onclick="closeDrawer('perfEditDrawer')"><i class="ri-close-line"></i></button>
        </div>
        <div class="ds-drawer-body">
            <form method="post" id="perfEditForm">
                <?= csrf_field() ?>
                <div class="ds-field"><label class="ds-label">Performance</label><input type="text" class="ds-input" name="performance" id="pePerformance" placeholder="e.g. Varnam"></div>
                <div class="ds-field"><label class="ds-label">Order</label><input type="number" class="ds-input" name="order_no" id="peOrder" min="1" placeholder="#"></div>
                <div class="ds-field"><label class="ds-label">Status</label>
                    <select class="ds-select" name="status" id="peStatus"><option value="pending">Pending</option><option value="confirmed">Confirmed</option><option value="cancelled">Cancelled</option></select>
                </div>
            </form>
        </div>
        <div class="ds-drawer-ft">
            <button type="button" class="ds-btn-ghost" onclick="closeDrawer('perfEditDrawer')">Cancel</button>
            <button type="submit" form="perfEditForm" class="ds-btn"><i class="ri-save-line"></i> Save Changes</button>
        </div>
    </aside>

    <script>
    const PERF_UPDATE_BASE = '<?= $base ?>/performers/update/<?= $event['id'] ?>';
    function openEditPerformer(d) {
        document.getElementById('perfEditForm').action = PERF_UPDATE_BASE + '/' + d.id;
        document.getElementById('pePerformance').value = d.performance || '';
        document.getElementById('peOrder').value = (d.order && d.order !== '0') ? d.order : '';
        document.getElementById('peStatus').value = d.status || 'pending';
        openDrawer('perfEditDrawer');
    }
    (function () {
        var pop = document.getElementById('perfMsPop');
        var box = document.getElementById('perfMs');
        if (!box) return;
        var chips  = document.getElementById('perfMsChips');
        var search = document.getElementById('perfMsSearch');
        var countEl= document.getElementById('perfMsCount');
        var boxes  = [].slice.call(document.querySelectorAll('#perfMsList input[type=checkbox]'));

        function paint() {
            var sel = boxes.filter(function (b) { return b.checked; });
            countEl.textContent = sel.length + ' selected';
            if (!sel.length) { chips.innerHTML = '<span class="perf-ms-ph">— pick students —</span>'; return; }
            chips.innerHTML = '';
            sel.forEach(function (b) {
                var c = document.createElement('span');
                c.className = 'perf-ms-chip';
                c.textContent = b.getAttribute('data-label');
                var x = document.createElement('i');
                x.className = 'ri-close-line';
                x.title = 'Remove';
                x.addEventListener('click', function (e) { e.stopPropagation(); b.checked = false; paint(); });
                c.appendChild(x);
                chips.appendChild(c);
            });
        }
        boxes.forEach(function (b) { b.addEventListener('change', paint); });

        window.perfMsOpen = function (e) {
            e.stopPropagation();
            pop.classList.toggle('open');
            if (pop.classList.contains('open')) { search.value = ''; filter(''); search.focus(); }
        };
        window.perfMsClear = function () { boxes.forEach(function (b) { b.checked = false; }); paint(); };

        function filter(q) {
            q = (q || '').toLowerCase();
            document.querySelectorAll('#perfMsList .perf-ms-opt').forEach(function (o) {
                o.style.display = !q || o.getAttribute('data-name').indexOf(q) >= 0 ? '' : 'none';
            });
        }
        search.addEventListener('input', function () { filter(search.value); });
        search.addEventListener('keydown', function (e) { if (e.key === 'Escape') pop.classList.remove('open'); });
        document.addEventListener('click', function (e) { if (!box.contains(e.target)) pop.classList.remove('open'); });
        paint();
    })();
    </script>
    <?php endif; ?>

    <!-- ═══════════ TEAM ═══════════ -->
    <?php if ($tab === 'team'): ?>
    <script>
    const TEAM_ADD_URL    = '<?= $base ?>/team/add/<?= $event['id'] ?>';
    const TEAM_UPDATE_BASE= '<?= $base ?>/team/update/<?= $event['id'] ?>';
    </script>
    <div class="ds-toolbar">
        <input type="text" class="ds-input" id="teamSearch" style="max-width:260px;flex:1 1 200px;" placeholder="Search team members…" oninput="evFilter('teamBody', this.value, '')">
        <button type="button" class="ds-btn" style="margin-left:auto;" onclick="openAddTeam()"><i class="ri-team-line"></i> Add Team Member</button>
    </div>
    <div class="ds-card">
        <div class="ds-card-hd"><span class="card-hd-title">Organising Team</span><span class="ds-card-hd-meta"><?= count($team) ?> member<?= count($team) === 1 ? '' : 's' ?></span></div>
        <?php if (empty($team)): ?>
            <div class="ds-empty">
                <i class="ri-team-line"></i>
                No team members assigned.
                <div style="margin-top:14px;"><button type="button" class="ds-btn" onclick="openAddTeam()"><i class="ri-team-line"></i> Add Team Member</button></div>
            </div>
        <?php else: ?>
        <div class="tbl-scroll">
        <table>
            <thead><tr><th>Member</th><th>Role</th><th>Phone</th><th></th></tr></thead>
            <tbody id="teamBody">
            <?php foreach ($team as $m): $search = strtolower(trim(($m['user_name'] ?: $m['name'] ?: '') . ' ' . $m['role'])); ?>
                <tr data-row data-search="<?= esc($search, 'attr') ?>">
                    <td style="font-weight:700;"><?= esc($m['user_name'] ?: $m['name'] ?: 'Unnamed') ?><?= $m['user_role'] ? ' <span class="cat-pill">'.esc($m['user_role']).'</span>' : '' ?></td>
                    <td><?= esc($m['role'] ?: '—') ?></td>
                    <td style="font-size:14px;color:#000;"><?= esc($m['phone'] ?: '—') ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button type="button" class="icon-btn ib-edit" title="Edit" onclick="openEditTeam(this.dataset)"
                                data-id="<?= (int) $m['id'] ?>" data-userid="<?= (int) ($m['user_id'] ?? 0) ?>"
                                data-name="<?= esc($m['name'] ?? '', 'attr') ?>" data-role="<?= esc($m['role'] ?? '', 'attr') ?>"
                                data-phone="<?= esc($m['phone'] ?? '', 'attr') ?>" data-cc="<?= esc($m['phone_country_code'] ?? '', 'attr') ?>">
                            <i class="ri-edit-line"></i>
                        </button>
                        <form method="post" action="<?= $base ?>/team/delete/<?= $event['id'] ?>/<?= $m['id'] ?>" onsubmit="return confirm('Remove team member?');" style="display:inline;">
                            <?= csrf_field() ?><button class="icon-btn ib-del"><i class="ri-delete-bin-line"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr data-nomatch style="display:none;"><td colspan="4" class="empty-row">No team members match your search.</td></tr>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="ev-drawer-bg" id="teamDrawerBg" hidden onclick="closeDrawer('teamDrawer')"></div>
    <aside class="ds-drawer" id="teamDrawer" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1">
        <div class="ds-drawer-hd">
            <span class="ds-drawer-title" id="teamDrawerTitle"><i class="ri-team-line"></i> Add Team Member</span>
            <button type="button" class="ds-modal-close" onclick="closeDrawer('teamDrawer')"><i class="ri-close-line"></i></button>
        </div>
        <div class="ds-drawer-body">
            <form method="post" id="teamForm" action="<?= $base ?>/team/add/<?= $event['id'] ?>">
                <?= csrf_field() ?>
                <div class="ds-field"><label class="ds-label">Staff Member</label>
                    <select class="ds-select" name="user_id" id="tmUser">
                        <option value="">— External —</option>
                        <?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?> (<?= esc($s['role']) ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div class="ds-field"><label class="ds-label">or External Name</label><input type="text" class="ds-input" name="name" id="tmName" placeholder="Volunteer / vendor"></div>
                <div class="ds-field"><label class="ds-label">Role</label><input type="text" class="ds-input" name="role" id="tmRole" placeholder="e.g. Stage Manager"></div>
                <div class="ds-field"><label class="ds-label">Phone</label><?= phone_field(['name' => 'phone']) ?></div>
            </form>
        </div>
        <div class="ds-drawer-ft">
            <button type="button" class="ds-btn-ghost" onclick="closeDrawer('teamDrawer')">Cancel</button>
            <button type="submit" form="teamForm" class="ds-btn"><i class="ri-save-line"></i> Save</button>
        </div>
    </aside>
    <script>
    function openAddTeam() {
        document.getElementById('teamForm').action = TEAM_ADD_URL;
        document.getElementById('teamDrawerTitle').innerHTML = '<i class="ri-team-line"></i> Add Team Member';
        document.getElementById('tmUser').value = '';
        document.getElementById('tmName').value = '';
        document.getElementById('tmRole').value = '';
        var ph = document.querySelector('#teamForm [name=phone]'); if (ph) ph.value = '';
        var cc = document.querySelector('#teamForm [name=phone_country_code]'); if (cc) cc.value = cc.defaultValue || cc.value;
        openDrawer('teamDrawer');
    }
    function openEditTeam(d) {
        document.getElementById('teamForm').action = TEAM_UPDATE_BASE + '/' + d.id;
        document.getElementById('teamDrawerTitle').innerHTML = '<i class="ri-edit-line"></i> Edit Team Member';
        document.getElementById('tmUser').value = (d.userid && d.userid !== '0') ? d.userid : '';
        document.getElementById('tmName').value = d.name || '';
        document.getElementById('tmRole').value = d.role || '';
        var ph = document.querySelector('#teamForm [name=phone]'); if (ph) ph.value = d.phone || '';
        var cc = document.querySelector('#teamForm [name=phone_country_code]'); if (cc && d.cc) cc.value = d.cc;
        openDrawer('teamDrawer');
    }
    </script>
    <?php endif; ?>

    <!-- ═══════════ CHECKLIST ═══════════ -->
    <?php if ($tab === 'checklist'): ?>
    <script>
    const CL_ADD_URL    = '<?= $base ?>/checklist/add/<?= $event['id'] ?>';
    const CL_UPDATE_BASE= '<?= $base ?>/checklist/update/<?= $event['id'] ?>';
    </script>
    <?php $doneCt = count(array_filter($checklist, fn($t) => $t['is_done'])); $totalCt = count($checklist); $pct = $totalCt ? (int) round($doneCt / $totalCt * 100) : 0; ?>
    <div class="ds-card">
        <div class="ds-card-hd" style="flex-direction:column;align-items:stretch;gap:10px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                <span class="card-hd-title">Planning Checklist</span>
                <span class="ds-card-hd-meta" style="margin-left:0;"><?= $doneCt ?> of <?= $totalCt ?> completed</span>
            </div>
            <div class="ds-progress"><div class="ds-progress-bar" style="width:<?= $pct ?>%;"></div></div>
        </div>
        <div class="card-body" style="padding-bottom:0;">
            <div class="ds-toolbar">
                <div class="ds-seg" id="clSeg">
                    <button type="button" class="ds-seg-opt active" data-val="" onclick="clSegClick(this)">All (<?= $totalCt ?>)</button>
                    <button type="button" class="ds-seg-opt" data-val="pending" onclick="clSegClick(this)">Pending (<?= $totalCt - $doneCt ?>)</button>
                    <button type="button" class="ds-seg-opt" data-val="done" onclick="clSegClick(this)">Completed (<?= $doneCt ?>)</button>
                </div>
                <button type="button" class="ds-btn" style="margin-left:auto;" onclick="openAddTask()"><i class="ri-add-line"></i> Add Task</button>
            </div>
        </div>
        <?php if (empty($checklist)): ?>
            <div class="ds-empty">
                <i class="ri-checkbox-multiple-line"></i>
                No checklist tasks yet.
                <div style="margin-top:14px;"><button type="button" class="ds-btn" onclick="openAddTask()"><i class="ri-add-line"></i> Add First Task</button></div>
            </div>
        <?php else: ?>
        <div class="tbl-scroll">
        <table>
            <thead><tr><th></th><th>Task</th><th>Assigned To</th><th>Due</th><th></th></tr></thead>
            <tbody id="clBody">
            <?php foreach ($checklist as $t): ?>
                <tr class="<?= $t['is_done'] ? 'done-row' : '' ?>" data-row data-search="<?= esc(strtolower($t['task'] . ' ' . ($t['assignee_name'] ?? '')), 'attr') ?>" data-status="<?= $t['is_done'] ? 'done' : 'pending' ?>">
                    <td>
                        <form method="post" action="<?= $base ?>/checklist/toggle/<?= $event['id'] ?>/<?= $t['id'] ?>">
                            <?= csrf_field() ?>
                            <button class="icon-btn <?= $t['is_done'] ? 'ib-undo' : 'ib-check' ?>" title="<?= $t['is_done'] ? 'Mark undone' : 'Mark done' ?>">
                                <i class="ri-<?= $t['is_done'] ? 'arrow-go-back-line' : 'check-line' ?>"></i>
                            </button>
                        </form>
                    </td>
                    <td class="task-txt" style="font-weight:600;"><?= esc($t['task']) ?></td>
                    <td style="font-size:14px;"><?= esc($t['assignee_name'] ?: '—') ?></td>
                    <td style="font-size:14px;color:<?= (!$t['is_done'] && $t['due_date'] && $t['due_date'] < date('Y-m-d')) ? '#dc2626' : '#000' ?>;">
                        <?= $t['due_date'] ? date('d M Y', strtotime($t['due_date'])) : '—' ?>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button type="button" class="icon-btn ib-edit" title="Edit" onclick="openEditTask(this.dataset)"
                                data-id="<?= (int) $t['id'] ?>" data-task="<?= esc($t['task'], 'attr') ?>"
                                data-assigned="<?= (int) ($t['assigned_to'] ?? 0) ?>" data-due="<?= esc($t['due_date'] ?? '', 'attr') ?>">
                            <i class="ri-edit-line"></i>
                        </button>
                        <form method="post" action="<?= $base ?>/checklist/delete/<?= $event['id'] ?>/<?= $t['id'] ?>" onsubmit="return confirm('Remove task?');" style="display:inline;">
                            <?= csrf_field() ?><button class="icon-btn ib-del"><i class="ri-delete-bin-line"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr data-nomatch style="display:none;"><td colspan="5" class="empty-row">No tasks match this filter.</td></tr>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="ev-drawer-bg" id="clDrawerBg" hidden onclick="closeDrawer('clDrawer')"></div>
    <aside class="ds-drawer" id="clDrawer" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1">
        <div class="ds-drawer-hd">
            <span class="ds-drawer-title" id="clDrawerTitle"><i class="ri-add-line"></i> Add Task</span>
            <button type="button" class="ds-modal-close" onclick="closeDrawer('clDrawer')"><i class="ri-close-line"></i></button>
        </div>
        <div class="ds-drawer-body">
            <form method="post" id="clForm" action="<?= $base ?>/checklist/add/<?= $event['id'] ?>">
                <?= csrf_field() ?>
                <div class="ds-field"><label class="ds-label">Task</label><input type="text" class="ds-input" name="task" id="clTask" placeholder="e.g. Book auditorium" required></div>
                <div class="ds-field"><label class="ds-label">Assign To</label>
                    <select class="ds-select" name="assigned_to" id="clAssigned"><option value="">— Unassigned —</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?></select>
                </div>
                <div class="ds-field"><label class="ds-label">Due Date</label><input type="date" class="ds-input" name="due_date" id="clDue"></div>
            </form>
        </div>
        <div class="ds-drawer-ft">
            <button type="button" class="ds-btn-ghost" onclick="closeDrawer('clDrawer')">Cancel</button>
            <button type="submit" form="clForm" class="ds-btn"><i class="ri-save-line"></i> Save</button>
        </div>
    </aside>
    <script>
    function openAddTask() {
        document.getElementById('clForm').action = CL_ADD_URL;
        document.getElementById('clDrawerTitle').innerHTML = '<i class="ri-add-line"></i> Add Task';
        document.getElementById('clTask').value = '';
        document.getElementById('clAssigned').value = '';
        document.getElementById('clDue').value = '';
        openDrawer('clDrawer');
    }
    function openEditTask(d) {
        document.getElementById('clForm').action = CL_UPDATE_BASE + '/' + d.id;
        document.getElementById('clDrawerTitle').innerHTML = '<i class="ri-edit-line"></i> Edit Task';
        document.getElementById('clTask').value = d.task || '';
        document.getElementById('clAssigned').value = (d.assigned && d.assigned !== '0') ? d.assigned : '';
        document.getElementById('clDue').value = d.due || '';
        openDrawer('clDrawer');
    }
    function clSegClick(btn) {
        document.querySelectorAll('#clSeg .ds-seg-opt').forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        evFilter('clBody', '', btn.dataset.val);
    }
    </script>
    <?php endif; ?>

    <!-- ═══════════ BUDGET ═══════════ -->
    <?php if ($tab === 'budget'): ?>
    <?= $this->include('admin/school_events/_budget') ?>
    <?php endif; ?>

    <!-- ═══════════ COSTUMES (V2.5.000) ═══════════ -->
    <?php if ($tab === 'costumes'): ?>
    <?php
      // V2.5.002 — "Add School Resource" hands off to the EXISTING product modal
      // on admin/products (?new=1 opens it) and asks it to return here once saved.
      $retPath = rawurlencode('admin/school-events/view/' . (int) $event['id'] . '?tab=costumes');
      $addUrlFor = fn (string $rtype, string $cat) => base_url('admin/products') . '?new=1&rtype=' . $rtype
                     . '&category=' . rawurlencode($cat) . '&return=' . $retPath;
      $addProductUrl = $addUrlFor('costume', 'Costumes');
      $RT = \App\Libraries\ResourceType::class;
      $typeCounts = array_fill_keys($RT::TYPES, 0);
      foreach (($costumes ?? []) as $c) {
          $typeCounts[$RT::of(['type' => $c['product_type'], 'category' => $c['product_category'], 'digital_file' => $c['product_digital_file']])]++;
      }
      $eligible = array_values(array_filter($performers, fn($p) => !empty($p['student_id'])));
      $assignedTotal = 0.0; foreach (($costumes ?? []) as $c) { $assignedTotal += (float) $c['amount']; }
      $costumeStatuses = array_values(array_unique(array_column($costumes ?? [], 'status')));
    ?>
    <div class="ds-toolbar">
        <input type="text" class="ds-input" id="cosSearch" style="max-width:260px;flex:1 1 200px;" placeholder="Search by student or resource…"
               oninput="cosFilter()">
        <select class="ds-select" id="cosTypeF" style="max-width:160px;" onchange="cosFilter()" aria-label="Resource type">
            <option value="">All types</option>
            <?php foreach ($RT::TYPES as $t): ?><option value="<?= $t ?>"><?= $RT::label($t) ?> (<?= $typeCounts[$t] ?>)</option><?php endforeach; ?>
        </select>
        <?php if (!empty($costumeStatuses)): ?>
        <select class="ds-select" id="cosStatusF" style="max-width:150px;" onchange="cosFilter()">
            <option value="">All Status</option>
            <?php foreach ($costumeStatuses as $st): ?><option value="<?= esc($st, 'attr') ?>"><?= esc(ucfirst($st)) ?></option><?php endforeach; ?>
        </select>
        <?php else: ?><input type="hidden" id="cosStatusF" value=""><?php endif; ?>
        <?php if (!empty($canCostume)): ?>
        <button type="button" class="ds-btn" style="margin-left:auto;" onclick="openDrawer('cosDrawer')"><i class="ri-add-line"></i> Assign Resource</button>
        <?php endif; ?>
    </div>

    <div class="ds-card">
        <div class="ds-card-hd"><span class="card-hd-title">Resource Assignments</span><span class="ds-card-hd-meta"><?= count($costumes ?? []) ?> assignment<?= count($costumes ?? []) === 1 ? '' : 's' ?> · $<?= number_format($assignedTotal, 2) ?></span></div>
        <?php if (empty($costumes)): ?>
            <div class="ds-empty">
                <i class="ri-shirt-line"></i>
                No costumes, materials, audio or video assigned for this event yet.
                <?php if (!empty($canCostume)): ?><div style="margin-top:14px;"><button type="button" class="ds-btn" onclick="openDrawer('cosDrawer')"><i class="ri-add-line"></i> Assign Resource</button></div><?php endif; ?>
            </div>
        <?php else: ?>
        <div class="tbl-scroll">
        <table>
            <thead><tr><th>Student</th><th>School Resource</th><th>Resource type</th><th>Issued as</th><th>Qty</th><th>Issued</th><th>Return by</th><th>Status</th><th>Amount</th><th></th></tr></thead>
            <tbody id="cosBody">
            <?php foreach ($costumes as $c): $search = strtolower(trim(($c['student_name'] ?: '') . ' ' . ($c['product_name'] ?: '')));
                  $crt = $RT::of(['type' => $c['product_type'], 'category' => $c['product_category'], 'digital_file' => $c['product_digital_file']]);
                  $cMedia = $RT::isMedia($crt); ?>
                <tr data-row data-search="<?= esc($search, 'attr') ?>" data-status="<?= esc($c['status'], 'attr') ?>" data-rtype="<?= $crt ?>">
                    <td style="font-weight:700;"><?= esc($c['student_name'] ?: '—') ?><?php if (!empty($c['student_uid'])): ?><div style="font-size:13px;color:#000;font-weight:600;"><?= esc($c['student_uid']) ?></div><?php endif; ?></td>
                    <td><?= esc($c['product_name'] ?: '—') ?><?php if (!empty($c['product_category'])): ?><div style="font-size:13px;color:#000;"><?= esc($c['product_category']) ?></div><?php endif; ?></td>
                    <td><span class="rt-pill rt-<?= $crt ?>"><i class="<?= $RT::ICONS[$crt] ?>"></i> <?= $RT::label($crt) ?></span>
                        <?php if ($cMedia && !empty($c['product_digital_file'])): ?>
                        <button type="button" class="rt-play" onclick="evPreview(<?= (int) $c['product_id'] ?>, '<?= $crt ?>', <?= esc(json_encode((string) $c['product_name']), 'attr') ?>)" title="Preview"><i class="ri-play-circle-line"></i> Preview</button>
                        <?php endif; ?></td>
                    <td><span class="cat-pill"><?= $cMedia ? 'Shared' : esc(ucfirst($c['kind'])) ?></span></td>
                    <td><?= (int) $c['quantity'] ?></td>
                    <td><?= $c['issue_date'] ? esc(format_date($c['issue_date'])) : '—' ?></td>
                    <td><?= $c['expected_return_date'] ? esc(format_date($c['expected_return_date'])) : '—' ?></td>
                    <td><span class="ds-badge s-<?= esc($c['status'], 'attr') ?>"><?= esc(ucfirst($c['status'])) ?></span></td>
                    <td style="font-weight:800;">$<?= number_format((float) $c['amount'], 2) ?><?php if ((float) $c['deposit'] > 0): ?><div style="font-size:13px;color:#000;font-weight:600;">dep $<?= number_format((float) $c['deposit'], 2) ?></div><?php endif; ?></td>
                    <td style="text-align:right;">
                        <?php if (!empty($canCostume)): ?>
                        <form method="post" action="<?= $base ?>/costumes/remove/<?= $event['id'] ?>/<?= (int) $c['id'] ?>" onsubmit="return confirm('Remove this resource assignment? Any invoice raised for it is left intact.');">
                            <?= csrf_field() ?><button class="icon-btn ib-del"><i class="ri-delete-bin-line"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr data-nomatch style="display:none;"><td colspan="10" class="empty-row">No assignments match your search.</td></tr>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($eligible)): ?>
    <div class="ds-card">
        <div class="ds-card-hd"><span class="card-hd-title">Eligible Performers</span><span class="ds-card-hd-meta"><?= count($eligible) ?> eligible performer<?= count($eligible) === 1 ? '' : 's' ?></span></div>
        <div class="card-body" style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ($eligible as $p): ?>
                <span style="display:inline-flex;align-items:center;gap:6px;border:1px solid #e5e7eb;border-radius:9px;padding:6px 11px;font-size:14.5px;font-weight:700;background:#f9fafb;">
                    <i class="ri-user-line" style="color:#0369a1;"></i> <?= esc($p['student_name'] ?: 'Student #' . (int) $p['student_id']) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Assign Resource drawer — costumes, materials, audio and video -->
    <div class="ev-drawer-bg" id="cosDrawerBg" hidden onclick="closeDrawer('cosDrawer')"></div>
    <aside class="ds-drawer" id="cosDrawer" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1">
        <div class="ds-drawer-hd">
            <span class="ds-drawer-title"><i class="ri-shirt-line"></i> Assign Resource</span>
            <button type="button" class="ds-modal-close" onclick="closeDrawer('cosDrawer')"><i class="ri-close-line"></i></button>
        </div>
        <div class="ds-drawer-body">
            <?php if (empty($canCostume)): ?>
                <div class="ds-empty"><i class="ri-lock-line"></i>Your role cannot manage resource assignments.</div>
            <?php elseif (empty($eligible)): ?>
                <div class="ds-empty"><i class="ri-user-star-line"></i>Add student performers on the <a href="<?= $evBase ?>?tab=performers" style="color:#0369a1;font-weight:700;">Performers</a> tab first — guest performers have no student record to assign to.</div>
            <?php elseif (empty($costumeProducts)): ?>
                <div class="ds-empty">
                    <i class="ri-shirt-line"></i>
                    <div style="font-weight:700;color:#374151;margin-bottom:4px;">No school resource available yet.</div>
                    <div style="font-size:14.5px;margin-bottom:14px;">Create one and you'll come straight back to this event to assign it.</div>
                    <div class="rt-add">
                        <a href="<?= esc($addUrlFor('costume', 'Costumes')) ?>"><i class="ri-t-shirt-line"></i> Costume</a>
                        <a href="<?= esc($addUrlFor('material', '')) ?>"><i class="ri-archive-2-line"></i> Material</a>
                        <a href="<?= esc($addUrlFor('audio', 'Audio Files')) ?>"><i class="ri-music-2-line"></i> Audio</a>
                        <a href="<?= esc($addUrlFor('video', 'Video Courses')) ?>"><i class="ri-film-line"></i> Video</a>
                    </div>
                </div>
            <?php else: ?>
            <form method="post" action="<?= $base ?>/costumes/assign/<?= $event['id'] ?>" id="cosForm" onsubmit="return confirm('Assign this resource to the selected performer(s)?');">
                <?= csrf_field() ?>
                <div class="ds-field">
                    <label class="ds-label">Resource type</label>
                    <div class="rt-seg" role="group" aria-label="Resource type">
                        <button type="button" class="on" data-rt="" onclick="cosType(this)">All</button>
                        <?php foreach ($RT::TYPES as $t): $n = count(array_filter($costumeProducts, fn ($p) => $p['resource_type'] === $t)); ?>
                        <button type="button" data-rt="<?= $t ?>" onclick="cosType(this)"><i class="<?= $RT::ICONS[$t] ?>"></i> <?= $RT::label($t) ?> <small><?= $n ?></small></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="ds-field">
                    <label class="ds-label" style="display:flex;align-items:center;justify-content:space-between;">
                        <span>School Resource</span>
                        <details class="rt-new"><summary>+ Add New</summary>
                            <div>
                                <a href="<?= esc($addUrlFor('costume', 'Costumes')) ?>"><i class="ri-t-shirt-line"></i> Costume</a>
                                <a href="<?= esc($addUrlFor('material', '')) ?>"><i class="ri-archive-2-line"></i> Material</a>
                                <a href="<?= esc($addUrlFor('audio', 'Audio Files')) ?>"><i class="ri-music-2-line"></i> Audio</a>
                                <a href="<?= esc($addUrlFor('video', 'Video Courses')) ?>"><i class="ri-film-line"></i> Video</a>
                            </div>
                        </details>
                    </label>
                    <select class="ds-select" name="product_id" id="cosProduct" required onchange="cosPick()">
                        <option value="">— Select —</option>
                        <?php foreach ($RT::TYPES as $t): $grp = array_filter($costumeProducts, fn ($p) => $p['resource_type'] === $t); if (!$grp) continue; ?>
                        <optgroup label="<?= $RT::label($t) ?>" data-rt="<?= $t ?>">
                            <?php foreach ($grp as $pr):
                                $price = $RT::isMedia($t) ? ((float) $pr['price'] > 0 ? '$' . number_format((float) $pr['price'], 2) : 'Free')
                                       : ($pr['kind'] === 'rental' ? 'Rent $' . number_format((float) $pr['rental_fee'], 2)
                                       : ($pr['kind'] === 'both' ? 'Sell or rent' : 'Sell $' . number_format((float) $pr['price'], 2))); ?>
                            <option value="<?= (int) $pr['id'] ?>" data-rt="<?= $t ?>" data-kind="<?= esc($pr['kind'], 'attr') ?>" data-file="<?= $pr['has_file'] ? 1 : 0 ?>"><?= esc($pr['name']) ?><?= $pr['category'] ? ' · ' . esc($pr['category']) : '' ?> — <?= esc($price) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="rt-media" id="cosMedia" hidden>
                    <div class="rt-media-note"><i class="ri-information-line"></i>
                        <span>Audio and video are shared, not lent: each selected performer gets access to the file. There is no stock, quantity or return date. An invoice is raised only if the resource has a price.</span></div>
                    <div id="cosMediaPlayer"></div>
                </div>
                <div id="cosPhysical">
                    <div class="ds-field" id="cosIssueAs" hidden><label class="ds-label">Issue as</label>
                        <select class="ds-select" name="issue_as">
                            <option value="">School Resource default</option>
                            <option value="purchase">Purchase</option>
                            <option value="rental">Rental</option>
                        </select>
                    </div>
                    <div class="ds-field"><label class="ds-label">Quantity</label><input type="number" class="ds-input" name="quantity" min="1" value="1"></div>
                    <div class="ds-field"><label class="ds-label">Return by <span style="font-weight:400;text-transform:none;">(rentals)</span></label><input type="date" class="ds-input" name="expected_return_date"></div>
                </div>
                <div class="ds-field">
                    <label class="ds-label" style="display:flex;justify-content:space-between;">
                        <span>Performers</span>
                        <span style="text-transform:none;"><a href="#" onclick="evCostumeAll(true);return false;" style="font-weight:700;color:#0369a1;">all</a> · <a href="#" onclick="evCostumeAll(false);return false;" style="font-weight:700;color:#0369a1;">none</a></span>
                    </label>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;">
                        <?php foreach ($eligible as $p): ?>
                            <label style="display:inline-flex;align-items:center;gap:6px;border:1px solid #e5e7eb;border-radius:9px;padding:6px 11px;font-size:14.5px;font-weight:700;cursor:pointer;">
                                <input type="checkbox" class="ev-cos-stu" name="student_ids[]" value="<?= (int) $p['student_id'] ?>">
                                <?= esc($p['student_name'] ?: 'Student #' . (int) $p['student_id']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </form>
            <?php endif; ?>
        </div>
        <div class="ds-drawer-ft">
            <button type="button" class="ds-btn-ghost" onclick="closeDrawer('cosDrawer')">Cancel</button>
            <?php if (!empty($canCostume) && !empty($eligible) && !empty($costumeProducts)): ?>
            <button type="submit" form="cosForm" class="ds-btn"><i class="ri-check-line"></i> Assign</button>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Media preview (audio / video) — streamed from the school-scoped preview route -->
    <div class="ev-drawer-bg" id="evMediaBg" hidden onclick="evPreviewClose()"></div>
    <div class="rt-modal" id="evMedia" hidden role="dialog" aria-modal="true" aria-labelledby="evMediaTitle">
        <div class="rt-modal-hd"><b id="evMediaTitle">Preview</b><button type="button" class="ds-modal-close" onclick="evPreviewClose()" aria-label="Close"><i class="ri-close-line"></i></button></div>
        <div id="evMediaBody"></div>
    </div>

    <style>
    .rt-pill{display:inline-flex;align-items:center;gap:4px;border-radius:999px;padding:2px 9px;font-size:13px;font-weight:800;white-space:nowrap;}
    .rt-costume{background:#f1f5f9;color:#1e293b;}.rt-material{background:#cffafe;color:#155e75;}.rt-audio{background:#cffafe;color:#155e75;}.rt-video{background:#fef3c7;color:#92400e;}
    .rt-play{display:inline-flex;align-items:center;gap:3px;margin-top:4px;border:1px solid #e5e7eb;background:#fff;border-radius:8px;padding:2px 8px;font-size:13px;font-weight:800;color:#0369a1;cursor:pointer;font-family:inherit;}
    .rt-play:hover{border-color:#0ea5e9;}
    .rt-seg{display:flex;flex-wrap:wrap;gap:6px;}
    .rt-seg button{border:1px solid #e5e7eb;background:#fff;border-radius:9px;padding:6px 10px;font-size:14px;font-weight:800;color:#4b5563;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:5px;}
    .rt-seg button small{font-weight:800;color:#9ca3af;}
    .rt-seg button.on{background:#111111;border-color:#0ea5e9;color:#fff;}.rt-seg button.on small{color:#e0f2fe;}
    .rt-new{position:relative;text-transform:none;}
    .rt-new summary{list-style:none;cursor:pointer;font-weight:700;color:#0369a1;font-size:13px;}
    .rt-new summary::-webkit-details-marker{display:none;}
    .rt-new > div,.rt-add{display:flex;gap:6px;flex-wrap:wrap;}
    .rt-new > div{position:absolute;right:0;top:20px;z-index:5;flex-direction:column;background:#fff;border:1px solid #e5e7eb;border-radius:11px;padding:6px;box-shadow:0 10px 24px rgba(0,0,0,.12);min-width:150px;}
    .rt-new a,.rt-add a{display:flex;align-items:center;gap:7px;padding:7px 10px;border-radius:8px;font-size:14.5px;font-weight:700;color:#374151;text-decoration:none;}
    .rt-add{justify-content:center;}.rt-add a{border:1px solid #e5e7eb;}
    .rt-new a:hover,.rt-add a:hover{background:#f0f9ff;color:#0369a1;}
    .rt-media{background:#ecfeff;border:1px solid #a5f3fc;border-radius:12px;padding:10px 12px;margin-bottom:14px;}
    .rt-media-note{display:flex;gap:7px;font-size:14px;font-weight:600;color:#155e75;line-height:1.45;}
    .rt-media audio,.rt-media video,#evMediaBody audio,#evMediaBody video{width:100%;margin-top:10px;border-radius:10px;}
    .rt-media video{max-height:220px;background:#000;}
    .rt-modal{position:fixed;z-index:1060;left:50%;top:50%;transform:translate(-50%,-50%);width:min(640px,calc(100vw - 32px));background:var(--bg-card,#fff);border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.25);padding:14px 16px 16px;}
    .rt-modal-hd{display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:16px;}
    #evMediaBody video{max-height:70vh;background:#000;}
    #evMediaBg{z-index:1055;}
    </style>
    <script>
    function evCostumeAll(on) { document.querySelectorAll('.ev-cos-stu').forEach(function (c) { c.checked = on; }); }
    var EV_MEDIA = '<?= base_url('admin/products/media') ?>/';
    function evPlayer(pid, rt) {
        var el = document.createElement(rt === 'video' ? 'video' : 'audio');
        el.controls = true; el.preload = 'metadata'; el.src = EV_MEDIA + encodeURIComponent(pid);
        if (rt === 'video') el.setAttribute('playsinline', '');
        return el;
    }
    function cosType(btn) {
        document.querySelectorAll('.rt-seg button').forEach(function (b) { b.classList.toggle('on', b === btn); });
        var rt = btn.getAttribute('data-rt'), sel = document.getElementById('cosProduct');
        sel.querySelectorAll('optgroup').forEach(function (g) { var show = !rt || g.getAttribute('data-rt') === rt; g.hidden = !show; g.disabled = !show; });
        var cur = sel.options[sel.selectedIndex];
        if (cur && cur.value && rt && cur.getAttribute('data-rt') !== rt) { sel.value = ''; }
        cosPick();
    }
    function cosPick() {
        var sel = document.getElementById('cosProduct'); if (!sel) return;
        var o = sel.options[sel.selectedIndex];
        var rt = o ? (o.getAttribute('data-rt') || '') : '', media = rt === 'audio' || rt === 'video';
        document.getElementById('cosMedia').hidden = !media;
        document.getElementById('cosPhysical').hidden = media;
        document.getElementById('cosIssueAs').hidden = !(o && o.getAttribute('data-kind') === 'both');
        var box = document.getElementById('cosMediaPlayer'); box.innerHTML = '';
        if (media && o.getAttribute('data-file') === '1') box.appendChild(evPlayer(o.value, rt));
    }
    function evPreview(pid, rt, name) {
        document.getElementById('evMediaTitle').textContent = name;
        var b = document.getElementById('evMediaBody'); b.innerHTML = ''; b.appendChild(evPlayer(pid, rt));
        document.getElementById('evMedia').hidden = false; document.getElementById('evMediaBg').hidden = false;
    }
    function evPreviewClose() {
        document.getElementById('evMediaBody').innerHTML = '';
        document.getElementById('evMedia').hidden = true; document.getElementById('evMediaBg').hidden = true;
    }
    function cosFilter() {
        var q = (document.getElementById('cosSearch').value || '').toLowerCase().trim(),
            st = (document.getElementById('cosStatusF') || {}).value || '',
            rt = document.getElementById('cosTypeF').value, n = 0;
        document.querySelectorAll('#cosBody tr[data-row]').forEach(function (tr) {
            var ok = (!q || tr.getAttribute('data-search').indexOf(q) >= 0) && (!st || tr.getAttribute('data-status') === st) && (!rt || tr.getAttribute('data-rtype') === rt);
            tr.style.display = ok ? '' : 'none'; if (ok) n++;
        });
        var nm = document.querySelector('#cosBody tr[data-nomatch]'); if (nm) nm.style.display = n ? 'none' : '';
    }
    document.addEventListener('keydown', function (e) { var m = document.getElementById('evMedia'); if (e.key === 'Escape' && m && !m.hidden) evPreviewClose(); });
    </script>
    <?php endif; ?>

<?php if (!empty($remind)): ?><?= view('partials/remind_dialog', ['rmd' => $remind]) ?><?php endif; ?>
</div>

<script>
// ── Shared drawer + filter engine (every tab's drawers/tables use these) ──
function openDrawer(id) {
    var d = document.getElementById(id); if (!d) return;
    var bg = document.getElementById(id + 'Bg');
    d.classList.add('open');
    d.setAttribute('aria-hidden', 'false');
    if (bg) bg.hidden = false;
    document.body.classList.add('ev-drawer-open');
}
function closeDrawer(id) {
    var d = document.getElementById(id); if (!d) return;
    var bg = document.getElementById(id + 'Bg');
    d.classList.remove('open');
    d.setAttribute('aria-hidden', 'true');
    if (bg) bg.hidden = true;
    document.body.classList.remove('ev-drawer-open');
}
document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.ds-drawer.open').forEach(function (d) { closeDrawer(d.id); });
});

function evFilter(bodyId, searchVal, statusVal) {
    var body = document.getElementById(bodyId); if (!body) return;
    var q = (searchVal || '').toLowerCase().trim();
    var rows = body.querySelectorAll('tr[data-row]');
    var shown = 0;
    rows.forEach(function (r) {
        var okSearch = !q || (r.dataset.search || '').indexOf(q) >= 0;
        var okStatus = !statusVal || r.dataset.status === statusVal;
        var vis = okSearch && okStatus;
        r.style.display = vis ? '' : 'none';
        if (vis) shown++;
    });
    var nomatch = body.querySelector('[data-nomatch]');
    if (nomatch) nomatch.style.display = (shown === 0 && rows.length > 0) ? '' : 'none';
}

// Quick Actions (Overview) land here as ?open=add — auto-open that tab's Add
// drawer. Also reopens it after a failed submit (redirect()->back() lands back
// on this same ?tab=, with a flash error) so the admin isn't left guessing
// where their input went.
(function () {
    var params    = new URLSearchParams(location.search);
    var openParam = params.get('open');
    var hadError  = <?= $flash_e ? 'true' : 'false' ?>;
    var tab       = '<?= esc($tab, 'js') ?>';
    // Budget says explicitly where a failure belongs — ?manage=<id> reopens that
    // line's own panel (see _budget.php), ?open=add the Add form — so a flash
    // error alone (e.g. a refused delete) must not pop an empty Add drawer there.
    if (params.get('manage')) return;
    if (openParam !== 'add' && !(hadError && tab !== 'budget')) return;
    var map = { performers: 'perfAddDrawer', team: 'teamDrawer', checklist: 'clDrawer', budget: 'budgetDrawer', costumes: 'cosDrawer' };
    var id = map[tab];
    if (id && document.getElementById(id)) openDrawer(id);
})();
</script>
<?= $this->endSection() ?>
