<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  // Modernized Class Management (V2.0.002) — operational cards on the Semester
  // pattern. Data comes from ClassService (derived status + batched stats).
  $money = fn($v) => '$' . number_format((float)$v, 0);
  $days  = ['mon','tue','wed','thu','fri','sat','sun'];
  $LIFE = [
    'active'    => ['Active',    '#059669', 'var(--bg-success)'],
    'upcoming'  => ['Upcoming',  '#0ea5e9', 'var(--ic-purple)'],
    'completed' => ['Completed', '#0284c7', 'var(--bg-info,#dbeafe)'],
    'archived'  => ['Archived',  '#94a3b8', 'var(--bg-card-2,#f1f5f9)'],
  ];
  $f   = $filters;
  $tab = $f['status'] ?? 'default';

  // V5.9.605 — classes grouped under their semester (existing order kept inside
  // each group; groups in first-seen order), whole teaching team with role tags.
  $groups = [];
  foreach ($classes as $c) {
    $gid = (int) ($c['semester_id'] ?? 0);
    $groups[$gid] ??= ['name' => ($c['semester_name'] ?? '') ?: 'No semester', 'rows' => []];
    $groups[$gid]['rows'][] = $c;
  }
  $semGroups = $semGroups ?? [];
  $grpCount = function (int $gid, array $g) use ($semGroups): string {
    $gs = $semGroups[$gid] ?? ['total' => count($g['rows']), 'active' => 0, 'upcoming' => 0];
    $t  = (int) $gs['total'] . ' class' . ((int) $gs['total'] === 1 ? '' : 'es');
    $t .= ' · ' . (int) $gs['active'] . ' active';
    if (!empty($gs['upcoming'])) $t .= ' · ' . (int) $gs['upcoming'] . ' upcoming';
    return $t;
  };
  $ROLE = ['lead' => 'Lead', 'teacher' => 'Teacher', 'assistant' => 'Asst. Teacher', 'substitute' => 'Substitute'];
  $teamHtml = function (array $c) use ($ROLE): string {
    if (empty($c['team'])) {
      return !empty($c['teacher_name'])
        ? '<span><i class="ri-user-star-line" style="color:#475569;"></i>' . esc($c['teacher_name']) . ' <em class="cls-role r-lead">Lead</em></span>'
        : '<span class="cls-noteam"><i class="ri-user-unfollow-line"></i>No teacher assigned</span>';
    }
    $h = '';
    foreach ($c['team'] as $m) {
      $h .= '<span><i class="ri-user-star-line" style="color:#475569;"></i>' . esc($m['name'])
          . ' <em class="cls-role r-' . esc($m['role'], 'attr') . '">' . ($ROLE[$m['role']] ?? esc(ucfirst($m['role']))) . '</em></span>';
    }
    return $h;
  };
  $isArchived = fn($c) => ($c['lifecycle'] ?? '') === 'archived';
?>
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:20px 24px 60px;color:var(--text-primary);}
.pg-head{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px;}
.pg-head h2{font-size:24px;font-weight:900;margin:0 0 3px;}
.pg-head p{font-size:15px;color:var(--text-secondary);margin:0;}
.kpi-row{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;margin-bottom:16px;}
@media(max-width:1280px){.kpi-row{grid-template-columns:repeat(3,minmax(0,1fr));}}
@media(max-width:640px){.kpi-row{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}}
.kpi{background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;box-shadow:var(--shadow-card);padding:12px 14px;display:flex;align-items:center;gap:11px;min-width:0;}
.kpi>div:last-child{min-width:0;}
.kpi .ic{width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:20px;flex:0 0 auto;}
.kpi .v{font-size:22px;font-weight:900;line-height:1.1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;} .kpi .l{font-size:11.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-top:3px;}
.kpi.kpi-new{background:var(--accent-grad);color:#fff;border-color:transparent;text-decoration:none;box-shadow:0 6px 16px rgba(17,17,17,.22);transition:transform .15s,box-shadow .15s;}
.kpi.kpi-new:hover{transform:translateY(-1px);box-shadow:0 10px 22px rgba(17,17,17,.28);color:#fff;}
.kpi.kpi-new .ic{background:rgba(255,255,255,.18);color:#fff;}
.kpi.kpi-new .v{font-size:17px;color:#fff;}
.kpi.kpi-new .l{color:rgba(255,255,255,.82);}

.filters{display:flex;align-items:center;gap:8px;flex-wrap:wrap;background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:10px 12px;margin-bottom:16px;box-shadow:var(--shadow-card);}
.ftab{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:7px 12px;font-size:14.5px;font-weight:800;text-decoration:none;color:var(--text-secondary);cursor:pointer;}
.ftab:hover{background:var(--hover-surface,var(--bg-hover));}
.ftab.on{background:var(--ic-purple);color:var(--accent-text,#0369a1);}
.ftab .cnt{background:var(--bg-card-2,#eef0f6);border-radius:20px;padding:1px 7px;font-size:12.5px;}
.ftab.on .cnt{background:rgba(14, 165, 233,.22);}
.fsep{width:1px;height:24px;background:var(--border-default);margin:0 2px;}
.fctl{border:1px solid var(--border-field,var(--border-default));background:var(--bg-field,var(--card-surface));color:var(--text-primary);border-radius:10px;padding:8px 11px;font-family:inherit;font-size:14.5px;font-weight:600;outline:none;}
.fsearch{flex:1;min-width:150px;}

.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:16px;}
.card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:18px;box-shadow:var(--shadow-card);overflow:hidden;display:flex;flex-direction:column;position:relative;}
.card.dragging{opacity:.5;} .card.drop-hi{outline:2px dashed #38bdf8;outline-offset:-4px;}
.card-l{height:5px;}
.card-hd{padding:14px 16px 10px;display:flex;align-items:flex-start;gap:9px;}
.drag-h{cursor:grab;color:var(--text-faint,#94a3b8);font-size:18px;padding-top:2px;} .drag-h:active{cursor:grabbing;}
.card-tt{flex:1;min-width:0;}
.card-name{font-size:17px;font-weight:900;margin:0;display:flex;align-items:center;gap:7px;flex-wrap:wrap;line-height:1.25;}
.blife{border-radius:20px;padding:2px 9px;font-size:11.5px;font-weight:900;letter-spacing:.4px;text-transform:uppercase;white-space:nowrap;}
.bprio{background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#4a2c00;border-radius:20px;padding:2px 8px;font-size:11.5px;font-weight:900;display:inline-flex;align-items:center;gap:3px;}
.card-sub{font-size:13.5px;color:var(--text-secondary);margin-top:4px;display:flex;flex-wrap:wrap;gap:4px 10px;}
.card-sub span{display:inline-flex;align-items:center;gap:4px;}

.sched{display:flex;gap:4px;padding:2px 16px 0;}
.dchip{width:26px;height:22px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:11.5px;font-weight:800;text-transform:uppercase;}
.dchip.on{background:var(--ic-purple);color:var(--accent-text,#0369a1);} .dchip.off{background:var(--bg-card-2,#f1f5f9);color:var(--text-faint,#cbd5e1);}
.timerow{padding:6px 16px 0;font-size:13.5px;color:var(--text-secondary);display:flex;align-items:center;gap:6px;}

.today{margin:10px 16px 0;background:var(--bg-success,#d1fae5);color:var(--text-success,#065f46);border-radius:10px;padding:7px 11px;font-size:13.5px;font-weight:800;display:flex;align-items:center;gap:7px;}

.prog{padding:10px 16px 2px;}
.pbar{height:6px;border-radius:99px;background:var(--bg-card-2,#eef0f6);overflow:hidden;}
.pbar>span{display:block;height:100%;border-radius:99px;}
.prog-meta{display:flex;justify-content:space-between;font-size:12.5px;font-weight:800;color:var(--text-secondary);margin-top:5px;}

.stats3{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;padding:12px 16px 4px;}
.st{background:var(--bg-card-2,#f6f7fb);border-radius:10px;padding:8px 6px;text-align:center;}
.st .n{font-size:17px;font-weight:900;line-height:1;} .st .t{font-size:10.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.2px;margin-top:3px;}

.det{display:none;padding:4px 16px 8px;} .card.open .det{display:block;animation:uiPop var(--ui-dur,.2s) var(--ui-ease,ease);}
.det-row{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border-subtle,var(--border-default));font-size:13.5px;}
.det-row:last-child{border-bottom:none;} .det-row .k{color:var(--text-secondary);font-weight:700;} .det-row .v{font-weight:800;}

.card-acts{margin-top:auto;padding:10px 14px;border-top:1px solid var(--border-subtle,var(--border-default));display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.act{display:inline-flex;align-items:center;gap:5px;padding:6px 10px;border-radius:9px;font-size:13.5px;font-weight:800;border:none;cursor:pointer;text-decoration:none;background:var(--bg-card-2,#f1f5f9);color:var(--text-body,#334155);}
.act:hover{background:var(--hover-surface,var(--bg-hover));}
.act.pri{background:var(--bg-info,#dbeafe);color:#0284c7;} .act.gold{background:#fef3c7;color:#92400e;}
.act.icon{width:30px;height:30px;justify-content:center;padding:0;}
.act-more{position:relative;margin-left:auto;}
.menu{display:none;position:absolute;right:0;bottom:calc(100% + 6px);background:var(--card-surface);border:1px solid var(--border-default);border-radius:12px;box-shadow:var(--shadow-modal,0 12px 34px rgba(40, 95, 120,.18));padding:6px;min-width:172px;z-index:20;}
.menu.open{display:block;animation:uiPop var(--ui-dur-fast,.18s) var(--ui-ease,ease);}
.menu a,.menu button{display:flex;align-items:center;gap:8px;width:100%;padding:8px 10px;border-radius:8px;font-size:14px;font-weight:700;color:var(--text-body,#334155);background:none;border:none;cursor:pointer;text-decoration:none;text-align:left;}
.menu a:hover,.menu button:hover{background:var(--hover-surface,var(--bg-hover));} .menu hr{border:none;border-top:1px solid var(--border-subtle,var(--border-default));margin:5px 0;}

.empty{grid-column:1/-1;background:var(--card-surface);border-radius:20px;border:2px dashed var(--border-default);padding:48px;text-align:center;color:var(--text-secondary);}

/* modals */
.np-overlay{display:none;position:fixed;inset:0;background:rgba(17, 17, 17,.45);z-index:9999;align-items:center;justify-content:center;padding:18px;}
.np-overlay.open{display:flex;}
.np-modal{background:var(--card-surface);border-radius:22px;padding:26px 28px;width:100%;max-width:460px;box-shadow:var(--shadow-modal,0 20px 60px rgba(17, 17, 17,.3));position:relative;color:var(--text-primary);}
.np-modal h3{font-size:19px;font-weight:900;margin:0 0 16px;display:flex;align-items:center;gap:8px;} .np-modal h3 i{color:var(--accent,#0ea5e9);}
.np-modal label{display:block;font-size:14px;font-weight:700;color:var(--text-body,#334155);margin-bottom:6px;}
.np-modal select,.np-modal input{width:100%;padding:10px 13px;border:1.5px solid var(--border-field,var(--border-default));border-radius:11px;font-size:16px;font-family:inherit;background:var(--bg-field,var(--card-surface));color:var(--text-primary);outline:none;box-sizing:border-box;margin-bottom:14px;}
.btn-save{width:100%;padding:12px;background:var(--accent-grad);color:#fff;border:none;border-radius:12px;font-size:16px;font-weight:800;cursor:pointer;}
.np-x{position:absolute;top:14px;right:16px;background:none;border:none;font-size:24px;color:#94a3b8;cursor:pointer;}
@media(max-width:600px){.grid{grid-template-columns:1fr;}}

/* View toggle (V2.0.015) — presentation only, does not affect data/filters/logic. */
.view-toggle{display:inline-flex;background:var(--bg-card-2,#f1f5f9);border:1px solid var(--border-default);border-radius:11px;padding:3px;gap:2px;}
.vt-btn{display:inline-flex;align-items:center;gap:6px;border:none;background:none;color:var(--text-secondary);border-radius:8px;padding:7px 12px;font-size:14.5px;font-weight:800;cursor:pointer;font-family:inherit;}
.vt-btn.on{background:var(--card-surface);color:var(--accent-text,#0369a1);box-shadow:0 1px 4px rgba(0,0,0,.08);}

/* Table / list view (V2.0.015) — new, scoped to this page; card view untouched. */
.cls-tbl-wrap{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);overflow-x:auto;}
.cls-tbl{width:100%;border-collapse:collapse;min-width:900px;}
.cls-tbl th{text-align:left;font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.4px;color:var(--text-secondary);padding:12px 14px;border-bottom:1px solid var(--border-default);white-space:nowrap;}
.cls-tbl td{padding:12px 14px;border-bottom:1px solid var(--border-subtle,var(--border-default));vertical-align:middle;font-size:14.5px;}
.cls-tbl tr:last-child td{border-bottom:none;}
.cls-tbl tr:hover td{background:var(--hover-surface,var(--bg-hover));}
.cls-row-name{font-size:15.5px;font-weight:800;color:var(--text-primary);display:flex;align-items:center;gap:7px;flex-wrap:wrap;}
.cls-name-lnk{color:inherit;text-decoration:none;}
.cls-name-lnk:hover{color:#0369a1;text-decoration:underline;}
.cls-name-lnk:focus-visible{outline:2px solid #0ea5e9;outline-offset:2px;border-radius:4px;}
.cls-row-sub{font-size:13px;color:var(--text-secondary);margin-top:3px;display:flex;flex-wrap:wrap;gap:3px 9px;}
.cls-row-sub span{display:inline-flex;align-items:center;gap:4px;}
.cls-sched-mini{display:flex;gap:2px;}
.cls-sched-mini .dchip{width:20px;height:18px;font-size:10.5px;}
.cls-row-acts{display:flex;gap:6px;align-items:center;justify-content:flex-end;}
/* List rows are short, so the shared .menu popup (which opens upward for tall
   cards) clips/overlaps the table header here — open it downward instead.
   Scoped to .cls-tbl only; the Card view's menu is untouched. */
.cls-tbl .menu{bottom:auto;top:calc(100% + 6px);}
@media(max-width:900px){.cls-tbl-wrap{border-radius:14px;}}

/* V5.9.605 — header buttons, team roles, semester groups, blue search label */
.hd-acts{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.hd-btn{display:inline-flex;align-items:center;gap:7px;padding:10px 16px;border-radius:12px;font-size:15px;font-weight:800;text-decoration:none;background:var(--card-surface);border:1px solid var(--border-default);color:var(--text-primary);box-shadow:var(--shadow-card);white-space:nowrap;}
.hd-btn i{font-size:18px;color:#0284c7;}
.hd-btn:hover{border-color:#7dd3fc;color:#0369a1;}
.hd-btn.on{background:#e0f2fe;border-color:#7dd3fc;color:#0369a1;}
.hd-btn .cnt{background:var(--bg-card-2,#eef0f6);border-radius:20px;padding:1px 8px;font-size:12.5px;}
.kpi .s{font-size:12px;color:var(--text-secondary);font-weight:600;margin-top:2px;line-height:1.25;}
.cls-role{font-style:normal;font-size:10.5px;font-weight:900;letter-spacing:.3px;text-transform:uppercase;border-radius:6px;padding:1px 6px;background:#e0f2fe;color:#0369a1;}
.cls-role.r-teacher{background:#f0f9ff;color:#0284c7;} .cls-role.r-assistant{background:#f1f5f9;color:#475569;} .cls-role.r-substitute{background:#fef3c7;color:#92400e;}
.cls-noteam{color:#b45309;font-weight:700;}
.srch-lbl{display:inline-flex;align-items:center;gap:5px;font-size:15px;font-weight:900;color:#0284c7;margin:0 0 0 4px;white-space:nowrap;}
.grp-hd td{background:linear-gradient(90deg,rgba(14,165,233,.12),rgba(14,165,233,.02));padding:11px 14px !important;border-bottom:1px solid var(--border-default);}
.cls-tbl tr.grp-hd:hover td{background:linear-gradient(90deg,rgba(14,165,233,.12),rgba(14,165,233,.02));}
.grp-t{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.grp-t .gk{font-size:11px;font-weight:900;letter-spacing:.6px;text-transform:uppercase;color:#0284c7;}
.grp-t h3{margin:0;font-size:18px;font-weight:900;display:flex;align-items:center;gap:7px;color:var(--text-primary);}
.grp-t h3 i{color:#0284c7;}
.grp-t .gc{font-size:13.5px;font-weight:800;color:var(--text-secondary);}
.grp-t a{margin-left:auto;font-size:13.5px;font-weight:800;color:#0284c7;text-decoration:none;}
.sem-sec{margin-bottom:22px;}
.sem-sec .grp-t{background:linear-gradient(90deg,rgba(14,165,233,.12),rgba(14,165,233,.02));border:1px solid var(--border-default);border-radius:14px;padding:11px 15px;margin-bottom:12px;}
.cls-empty-wrap .empty{grid-column:auto;}
html[data-bs-theme="dark"] .hd-btn.on,html[data-bs-theme="dark"] .pick-list a:hover{background:rgba(14,165,233,.16);}
html[data-bs-theme="dark"] .cls-role{background:rgba(14,165,233,.18);color:#7dd3fc;}
html[data-bs-theme="dark"] .cls-role.r-assistant{background:rgba(148,163,184,.18);color:#cbd5e1;}
html[data-bs-theme="dark"] .pg label.srch-lbl{color:#38bdf8 !important;}
html[data-bs-theme="dark"] .grp-t .gk,html[data-bs-theme="dark"] .grp-t a{color:#38bdf8;}
@media(max-width:700px){.hd-acts{width:100%;}.hd-btn{padding:9px 12px;font-size:14px;}}
/* ── V5.9.608 — Classes page redesign (Iris blue glass) + visible Edit button.
   Overrides only; markup/behaviour unchanged. ───────────────────────────── */
.cx{ --b1:#0284c7; --b2:#0ea5e9; --b3:#3db1ff; --grad:linear-gradient(135deg,#0284c7 0%,#0ea5e9 55%,#3db1ff 100%);
  --line:rgba(14,165,233,.16); --glass:rgba(255,255,255,.84); --soft:#f0f9ff;
  background:radial-gradient(900px 420px at 8% -10%,rgba(61,177,255,.15),transparent 60%),radial-gradient(700px 380px at 100% 0%,rgba(14,165,233,.09),transparent 60%),var(--bg-primary); padding:22px 26px 60px; }
[data-bs-theme=dark] .cx{ --line:rgba(61,177,255,.18); --glass:rgba(15,23,42,.72); --soft:rgba(61,177,255,.08);
  background:radial-gradient(900px 420px at 8% -10%,rgba(61,177,255,.13),transparent 60%),var(--bg-primary); }
.cx .kpi,.cx .filters,.cx .cls-tbl-wrap,.cx .card,.cx .hd-btn,.cx .view-toggle,.cx .sem-sec .grp-t,.cx .empty{
  background:var(--glass); border:1px solid var(--line); backdrop-filter:blur(14px); box-shadow:0 18px 40px -26px rgba(2,132,199,.35),0 2px 8px rgba(15,23,42,.04); }
.cx .pg-head{ align-items:center; margin-bottom:16px; }
.cx .pg-head h2{ font-size:32px; font-weight:800; letter-spacing:-.01em; margin:0; }
.cx .hd-btn{ border-radius:14px; padding:10px 16px; font-size:15.5px; }
.cx .hd-btn i{ color:var(--b2); }
.cx .hd-btn:hover{ border-color:rgba(14,165,233,.45); color:var(--b1); }
.cx .hd-btn.on{ background:var(--soft); }
.cx .view-toggle{ border-radius:14px; padding:4px; }
.cx .vt-btn{ border-radius:10px; font-size:15px; }
.cx .vt-btn.on{ background:var(--grad); color:#fff; box-shadow:0 8px 16px -10px rgba(2,132,199,.8); }

/* KPIs */
.cx .kpi-row{ gap:14px; }
.cx .kpi{ border-radius:20px; padding:15px 16px; gap:12px; }
.cx .kpi .ic{ width:46px; height:46px; border-radius:14px; font-size:22px; background:var(--soft) !important; color:var(--b1) !important; border:1px solid var(--line); }
[data-bs-theme=dark] .cx .kpi .ic{ color:var(--b3) !important; }
.cx .kpi .v{ font-size:26px; font-weight:800; color:var(--text-primary) !important; }
.cx .kpi .l{ font-size:12px; letter-spacing:.1em; }
.cx .kpi.kpi-new{ background:linear-gradient(135deg,#0b1220,#1e293b); border-color:transparent; }
[data-bs-theme=dark] .cx .kpi.kpi-new{ background:var(--grad); }
.cx .kpi.kpi-new .ic{ background:var(--grad) !important; color:#fff !important; border-color:transparent; box-shadow:0 10px 20px -10px rgba(14,165,233,.8); }
[data-bs-theme=dark] .cx .kpi.kpi-new .ic{ background:rgba(255,255,255,.18) !important; }
.cx .kpi.kpi-new .v{ font-size:19px; color:#fff !important; }
.cx .kpi.kpi-new .l{ color:rgba(255,255,255,.72); }

/* filters */
.cx .filters{ border-radius:20px; padding:10px 12px; gap:8px; }
.cx .ftab{ border-radius:11px; font-size:15px; }
.cx .ftab.on{ background:var(--grad); color:#fff; box-shadow:0 8px 16px -10px rgba(2,132,199,.8); }
.cx .ftab.on .cnt{ background:rgba(255,255,255,.25); }
.cx .fsep{ background:var(--line); }
.cx .fctl{ border:1.5px solid var(--line); border-radius:12px; }
.cx .fctl:focus{ border-color:var(--b2); }
.cx .srch-lbl{ color:var(--b1); }

/* table */
.cx .cls-tbl-wrap{ border-radius:22px; }
.cx .cls-tbl th{ font-size:12.5px; letter-spacing:.12em; padding:14px 16px; border-bottom:1px solid var(--line); background:var(--soft); }
.cx .cls-tbl td{ padding:14px 16px; border-bottom:1px solid var(--line); font-size:15px; }
.cx .cls-tbl tr:hover td{ background:rgba(14,165,233,.04); }
.cx .cls-tbl th:first-child,.cx .cls-tbl td:first-child{ width:38%; }
.cx .cls-row-name{ font-size:17px; }
.cx .cls-name-lnk:hover{ color:var(--b1); }
.cx .grp-hd td,.cx .cls-tbl tr.grp-hd:hover td{ background:linear-gradient(90deg,rgba(14,165,233,.14),rgba(61,177,255,.03)); padding:12px 16px !important; }
.cx .grp-t h3{ font-size:19px; font-weight:800; }
.cx .grp-t .gk{ background:var(--grad); color:#fff; border-radius:99px; padding:2px 9px; font-size:11px; letter-spacing:.12em; }
.cx .grp-t h3 i,.cx .grp-t a{ color:var(--b1); }
.cx .dchip{ border-radius:7px; }
.cx .dchip.on{ background:var(--grad); color:#fff; }
.cx .dchip.off{ background:rgba(148,163,184,.14); }
.cx .blife{ font-weight:800; letter-spacing:.06em; }

/* actions: Manage · Edit · ★ · ⋮ */
.cx .act{ border-radius:11px; padding:7px 12px; font-size:14.5px; border:1px solid var(--line); background:var(--bg-card); color:var(--text-body,#334155); font-family:inherit; transition:.12s; }
.cx .act:hover{ border-color:var(--b2); color:var(--b1); }
.cx .act.pri{ background:var(--grad); color:#fff; border-color:transparent; box-shadow:0 10px 18px -12px rgba(2,132,199,.9); }
.cx .act.pri:hover{ color:#fff; filter:brightness(1.05); }
.cx .act.edit{ background:var(--soft); color:var(--b1); border-color:rgba(14,165,233,.35); }
[data-bs-theme=dark] .cx .act.edit{ color:var(--b3); }
.cx .act.edit:hover{ background:var(--b2); color:#fff; border-color:var(--b2); }
.cx .act.gold{ background:#fef3c7; color:#92400e; border-color:#fde68a; }
.cx .act.icon{ width:36px; height:36px; }
.cx .cls-row-acts{ gap:7px; flex-wrap:nowrap; }
.cx .act-more{ margin-left:0; }
.cx .card-acts .act-more{ margin-left:auto; }
.cx .menu{ border-radius:14px; border-color:var(--line); }

/* backdrop-filter makes an element the containing block for position:fixed
   children — the list-view ⋮ menu is fixed-positioned from the button's
   viewport rect, so its table box must NOT blur (menu opened a row too low). */
.cx .cls-tbl-wrap{ backdrop-filter:none; -webkit-backdrop-filter:none; background:var(--bg-card); }
[data-bs-theme=dark] .cx .cls-tbl-wrap{ background:rgba(15,23,42,.92); }
/* fit: KPI text never cut, table fits its box */
.cx .kpi{ flex-direction:column; align-items:flex-start; gap:8px; }
.cx .kpi .v{ white-space:nowrap; overflow:visible; }
.cx .kpi.kpi-new{ flex-direction:row; align-items:center; }
.cx .kpi.kpi-new .v{ white-space:normal; }
.cx .cls-tbl{ min-width:860px; }
.cx .cls-tbl th,.cx .cls-tbl td{ padding-left:12px; padding-right:12px; }
.cx .cls-tbl th{ letter-spacing:.08em; }
.cx .cls-tbl td:first-child{ min-width:280px; }
.cx .cls-row-acts{ flex-wrap:wrap; max-width:190px; margin-left:auto; justify-content:flex-end; }
.cx .cls-row-acts .act.pri,.cx .cls-row-acts .act.edit{ flex:1 1 84px; justify-content:center; }
@media(max-width:1350px){ .cx .kpi-row{ grid-template-columns:repeat(3,minmax(0,1fr)); } .cx .kpi{ flex-direction:row; align-items:center; } }
@media(max-width:640px){ .cx .kpi-row{ grid-template-columns:repeat(2,minmax(0,1fr)); } }

/* cards: wide enough for Manage · Edit · icons on one row; dark-mode fixes */
.cx .grid{ grid-template-columns:repeat(auto-fill,minmax(390px,1fr)); }
.cx .card-acts{ flex-wrap:nowrap; }
html[data-bs-theme="dark"] .cx .grp-t .gk{ color:#fff !important; }
html[data-bs-theme="dark"] .cx .kpi.kpi-new{ background:var(--grad) !important; }
html[data-bs-theme="dark"] .cx .kpi.kpi-new .ic{ background:rgba(255,255,255,.18) !important; color:#fff !important; }
@media(max-width:600px){ .cx .grid{ grid-template-columns:1fr; } .cx .card-acts{ flex-wrap:wrap; } }

/* ── phone (≤600px): class rows → compact cards (pure CSS from first paint — mobile-app.js skips tables whose thead is hidden) ── */
@media(max-width:600px){
  /* base: table → stacked cards */
  .cx .cls-tbl{ display:block; min-width:0 !important; width:100%; }
  .cx .cls-tbl > thead{ display:none !important; }
  .cx .cls-tbl > tbody{ display:block; }
  .cx .cls-tbl > tbody > tr.grp-hd{ display:block; }
  .cx .cls-tbl > tbody > tr.grp-hd > td{ display:block; border:0 !important; }
  .cx .cls-tbl > tbody > tr[data-id] > td{ border:0 !important; min-width:0 !important; width:auto !important; }
  .cx .cls-tbl > tbody > tr[data-id] > td::before{ content:attr(data-label); }
  .cx .cls-tbl > tbody > tr[data-id] > td:not([data-label])::before{ content:none; }
  .cx .cls-tbl tr:hover td{ background:transparent; }
  .cx .cls-tbl-wrap{ overflow:visible; }
  .cx .cls-tbl > tbody > tr[data-id]{ display:grid !important; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px;
    padding:14px !important; border-radius:20px; border:1px solid var(--line) !important; background:var(--glass) !important;
    box-shadow:0 14px 30px -22px rgba(2,132,199,.45) !important; margin-bottom:12px; }
  .cx .cls-tbl > tbody > tr[data-id] > td{ grid-column:span 1; padding:0 !important; }
  /* title block */
  .cx .cls-tbl > tbody > tr[data-id] > td:first-child{ grid-column:1/-1; border-bottom:0 !important; padding:0 !important; margin:0; }
  .cx .cls-tbl > tbody > tr[data-id] > td:first-child .cls-row-name{ font-size:17.5px; line-height:1.25; }
  .cx .cls-tbl > tbody > tr[data-id] > td:first-child .cls-row-sub{ font-size:14px; gap:4px 10px; margin-top:6px; }
  /* schedule strip */
  .cx .cls-tbl > tbody > tr[data-id] > td:nth-child(2){ grid-column:1/-1; display:flex !important; flex-wrap:wrap; align-items:center; gap:6px 10px;
    text-align:left; background:var(--soft) !important; border:1px solid var(--line) !important; border-radius:14px; padding:9px 11px !important; font-size:14px; }
  .cx .cls-tbl > tbody > tr[data-id] > td:nth-child(2)::before{ display:none; }
  .cx .cls-tbl > tbody > tr[data-id] > td:nth-child(2) > div{ margin:0 !important; }
  .cx .cls-tbl > tbody > tr[data-id] > td:nth-child(2) .dchip{ width:22px; height:20px; font-size:11px; }
  /* 4 stat tiles: Enrolled · Attendance · Revenue · Fee (fee no longer folded away) */
  .cx .cls-tbl > tbody > tr[data-id] > td:nth-child(n+3):not(:last-child){ display:block !important; text-align:center; background:var(--soft) !important; border:1px solid var(--line) !important;
    border-radius:13px; padding:8px 2px !important; font-size:16.5px; font-weight:800; min-height:58px; }
  .cx .cls-tbl > tbody > tr[data-id] > td:nth-child(n+3):not(:last-child)::before{ font-size:12px; font-weight:700; letter-spacing:0;
    text-transform:none; line-height:1.2; display:block !important; margin-bottom:3px; color:var(--text-secondary);
    text-align:center; width:100%; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  /* actions: one row */
  .cx .cls-tbl > tbody > tr[data-id] > td:last-child{ grid-column:1/-1; margin-top:2px; padding-top:10px !important; border-top:1px solid var(--line) !important; display:block; }
  .cx .cls-tbl > tbody > tr[data-id] .cls-row-acts{ max-width:none; width:100%; flex-wrap:nowrap; gap:8px; margin:0; }
  .cx .cls-tbl > tbody > tr[data-id] .cls-row-acts .act.pri,
  .cx .cls-tbl > tbody > tr[data-id] .cls-row-acts .act.edit{ flex:1 1 0; min-height:42px; font-size:15.5px; }
  .cx .cls-tbl > tbody > tr[data-id] .cls-row-acts form,
  .cx .cls-tbl > tbody > tr[data-id] .cls-row-acts .act-more{ flex:0 0 auto; }
  .cx .cls-tbl > tbody > tr[data-id] .cls-row-acts .act.icon{ width:42px; height:42px; }
  /* semester group header */
  .cx .cls-tbl > tbody > tr.grp-hd{ padding:4px 2px 8px !important; }
  .cx .cls-tbl > tbody > tr.grp-hd > td{ background:none !important; }
  .cx .cls-tbl-wrap{ background:transparent; border:0; box-shadow:none; backdrop-filter:none; }
}

/* cards view */
.cx .sem-sec .grp-t{ border-radius:18px; padding:12px 16px; }
.cx .grid{ gap:18px; }
.cx .card{ border-radius:22px; margin:0; }
.cx .card-l{ height:5px; }
.cx .card-name{ font-size:18.5px; font-weight:800; }
.cx .st{ background:var(--soft); border:1px solid var(--line); border-radius:13px; }
.cx .st .n{ font-size:19px; font-weight:800; }
.cx .card-acts{ border-top:1px solid var(--line); gap:7px; padding:12px 14px; }

.cx .np-modal{ border-radius:24px; border:1px solid var(--line); }
.cx .np-modal h3 i, #m-dup .np-modal h3 i{ color:var(--b2); }
@media(max-width:600px){
  .cx{ padding:14px 12px 90px; }
  .cx .pg-head h2{ font-size:26px; }
  .cx .kpi{ padding:12px; } .cx .kpi .ic{ width:38px; height:38px; font-size:19px; } .cx .kpi .v{ font-size:21px; }
}
</style>

<div class="pg cx">
  <div class="pg-head">
    <div><h2>Classes</h2></div>
    <div class="hd-acts">
      <a class="hd-btn" href="<?= base_url('admin/academic') ?>" title="Copy a semester and its classes"><i class="ri-file-copy-2-line"></i> Copy Center</a>
      <a class="hd-btn <?= $tab==='archived'?'on':'' ?>" href="?status=archived" title="Archived classes"><i class="ri-archive-line"></i> Archive <span class="cnt"><?= (int)$counts['archived'] ?></span></a>
      <div class="view-toggle" role="group" aria-label="View mode">
        <button type="button" class="vt-btn" id="vt-list" onclick="setClsView('list')" title="List view"><i class="ri-list-check-2"></i> List</button>
        <button type="button" class="vt-btn" id="vt-cards" onclick="setClsView('cards')" title="Card view"><i class="ri-layout-grid-line"></i> Cards</button>
      </div>
    </div>
  </div>

  <?php foreach (['success'=>['var(--bg-success)','var(--text-success)','ri-checkbox-circle-line'],'error'=>['var(--bg-danger)','var(--text-danger)','ri-error-warning-line']] as $k=>$fl): if(session()->getFlashdata($k)): ?>
    <div style="background:<?= $fl[0] ?>;border-radius:12px;padding:11px 15px;margin-bottom:14px;font-size:15px;color:<?= $fl[1] ?>;font-weight:600;"><i class="<?= $fl[2] ?>"></i> <?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <!-- KPIs -->
  <div class="kpi-row">
    <a class="kpi kpi-new" href="<?= base_url('admin/classes/create') ?>" data-tour="class-add"><div class="ic"><i class="ri-add-line"></i></div><div><div class="v">New Class</div><div class="l">Create class</div></div></a>
    <div class="kpi"><div class="ic" style="background:var(--ic-purple);color:var(--accent,#0ea5e9);"><i class="ri-book-open-line"></i></div><div><div class="v"><?= (int)($stats['activeAll'] ?? $stats['active']) ?></div><div class="l">Active Classes</div><?php $narrowed = $f['teacher_id'] || $f['location_id'] || $f['search'] !== ''; ?><div class="s" title="<?= $narrowed ? 'Active classes within the teacher / location / search filter' : (($f['semester_id'] ? 'This semester' : 'All semesters') . ' — same count as the dashboard') ?>"><?= $narrowed ? 'in this filter' : 'same as dashboard' ?></div></div></div>
    <div class="kpi"><div class="ic" style="background:var(--bg-success,#d1fae5);color:var(--text-success,#059669);"><i class="ri-stack-line"></i></div><div><div class="v" style="color:var(--text-success,#059669);"><?= $stats['total'] ?></div><div class="l">Classes Shown</div><div class="s"><?= (int)($stats['semesters'] ?? 0) ?> semester<?= (int)($stats['semesters'] ?? 0)===1?'':'s' ?></div></div></div>
    <div class="kpi"><div class="ic" style="background:var(--bg-info,#dbeafe);color:#0284c7;"><i class="ri-team-line"></i></div><div><div class="v"><?= $stats['students'] ?></div><div class="l">Enrolled Students</div><div class="s" title="Each student counted once, even if in several of the classes shown">unique · <?= (int)($stats['enrollments'] ?? 0) ?> enrollment<?= (int)($stats['enrollments'] ?? 0)===1?'':'s' ?></div></div></div>
    <div class="kpi"><div class="ic" style="background:#fef3c7;color:#d97706;"><i class="ri-money-dollar-circle-line"></i></div><div><div class="v"><?= $money($stats['avgFee']) ?></div><div class="l">Avg Class Fee</div></div></div>
    <div class="kpi"><div class="ic" style="background:var(--bg-success,#d1fae5);color:var(--text-success,#059669);"><i class="ri-funds-line"></i></div><div><div class="v" style="color:var(--text-success,#059669);"><?= $money($stats['revenue'] ?? 0) ?></div><div class="l">Total Revenue</div></div></div>
  </div>

  <!-- Filter bar -->
  <form method="get" id="filterForm" class="filters">
    <?php
      $tabs = ['default'=>['All','ri-apps-2-line',$counts['current']],
        'active'=>['Active','ri-play-circle-line',$counts['active']],'upcoming'=>['Upcoming','ri-time-line',$counts['upcoming']],
        'completed'=>['Completed','ri-checkbox-circle-line',$counts['completed']],   // V5.9.625 — back by request
        'archived'=>['Archived','ri-archive-line',$counts['archived']]];
      $carry = array_filter(['semester_id'=>$f['semester_id']?:'','teacher_id'=>$f['teacher_id']?:'','location_id'=>$f['location_id']?:'','q'=>$f['search']], fn($v)=>$v!==''&&$v!==0);
      foreach ($tabs as $key=>$t): $on=($tab===$key && !$f['priority']); ?>
        <a class="ftab <?= $on?'on':'' ?>" href="?<?= http_build_query(array_merge($carry,['status'=>$key])) ?>"><i class="<?= $t[1] ?>"></i> <?= $t[0] ?><?php if($t[2]!==null): ?> <span class="cnt"><?= $t[2] ?></span><?php endif; ?></a>
    <?php endforeach; ?>

    <span class="fsep"></span>
    <select name="semester_id" class="fctl ui-select" data-placeholder="All Semesters" onchange="document.getElementById('filterForm').submit()">
      <option value="">All Semesters</option>
      <?php foreach($semesters as $s): ?><option value="<?= $s['id'] ?>" <?= (int)$f['semester_id']===(int)$s['id']?'selected':'' ?>><?= esc($s['name']) ?></option><?php endforeach; ?>
    </select>
    <?php if(!empty($teachers)): ?>
    <select name="teacher_id" class="fctl ui-select" data-placeholder="All Teachers" onchange="document.getElementById('filterForm').submit()">
      <option value="">All Teachers</option>
      <?php foreach($teachers as $t): ?><option value="<?= $t['id'] ?>" <?= (int)$f['teacher_id']===(int)$t['id']?'selected':'' ?>><?= esc($t['name']) ?></option><?php endforeach; ?>
    </select>
    <?php endif; ?>
    <?php if(!empty($locations)): ?>
    <select name="location_id" class="fctl ui-select" data-placeholder="All Locations" onchange="document.getElementById('filterForm').submit()">
      <option value="">All Locations</option>
      <?php foreach($locations as $l): ?><option value="<?= $l['id'] ?>" <?= (int)$f['location_id']===(int)$l['id']?'selected':'' ?>><?= esc($l['name']) ?></option><?php endforeach; ?>
    </select>
    <?php endif; ?>
    <input type="hidden" name="status" value="<?= esc($tab,'attr') ?>">
    <label class="srch-lbl" for="clsQ"><i class="ri-search-line"></i> Search</label>
    <input type="text" name="q" id="clsQ" class="fctl fsearch" placeholder="Class, teacher, semester, location…" value="<?= esc($f['search'],'attr') ?>" onkeypress="if(event.key==='Enter'){event.preventDefault();document.getElementById('filterForm').submit();}">
  </form>

  <?php
    // Clone-review mode (V2.0.010) — shows ONLY the classes still needing review.
    $reviewMode = !empty($review) && !empty($reviewSem);
    if ($reviewMode && !empty($setup)):
      $rpct = $setup['total'] > 0 ? round($setup['reviewed'] / $setup['total'] * 100) : 0;
  ?>
  <div style="background:linear-gradient(90deg,rgba(14, 165, 233,.10),rgba(56, 189, 248,.06));border:1px solid var(--border-3);border-radius:14px;padding:14px 18px;margin-bottom:16px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:9px;font-weight:800;font-size:16px;color:var(--text-primary);">
      <i class="ri-play-list-add-line" style="color:#0369a1;"></i> Reviewing cloned semester
    </div>
    <div style="flex:1;min-width:180px;">
      <div style="height:8px;border-radius:99px;background:var(--bg-card-2);overflow:hidden;"><span style="display:block;height:100%;width:<?= $rpct ?>%;background:linear-gradient(90deg,#0ea5e9,#38bdf8);"></span></div>
      <div style="font-size:14px;color:var(--text-secondary);margin-top:5px;font-weight:600;">Reviewed <strong style="color:var(--text-primary);"><?= $setup['reviewed'] ?> / <?= $setup['total'] ?></strong> · <?= $setup['remaining'] ?> remaining</div>
    </div>
    <a href="<?= base_url('admin/semesters/setup/' . $reviewSem) ?>" style="font-size:14.5px;font-weight:800;color:var(--accent-text);text-decoration:none;display:inline-flex;align-items:center;gap:6px;"><i class="ri-dashboard-line"></i> Setup overview</a>
  </div>
  <?php endif; ?>

  <!-- List (table) view — DEFAULT (V2.0.015). Same $classes dataset as Cards below. -->
  <div class="cls-tbl-wrap" id="clsList" data-view-panel="list">
    <?php if(empty($classes)): ?>
      <div class="empty" style="border:none;border-radius:0;"><i class="ri-book-open-line" style="font-size:42px;display:block;margin-bottom:12px;opacity:.4;"></i>
        <p style="font-size:16px;font-weight:600;margin:0 0 10px;"><?= $tab==='default' ? 'No active or upcoming classes.' : 'No classes match this filter.' ?></p>
        <?php if($tab==='default' && $counts['completed']>0): ?><a class="ftab" style="background:var(--bg-card-2,#f1f5f9);" href="?status=completed"><i class="ri-archive-line"></i> View <?= $counts['completed'] ?> completed</a><?php endif; ?>
      </div>
    <?php else: ?>
    <table class="cls-tbl">
      <thead>
        <tr>
          <th>Class</th>
          <th>Schedule</th>
          <th>Enrolled</th>
          <th>Attendance</th>
          <th>Revenue</th>
          <th>Fee</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($groups as $gid => $g): ?>
        <tr class="grp-hd"><td colspan="7"><div class="grp-t">
          <span class="gk">Semester</span>
          <h3><i class="ri-calendar-2-line"></i> <?= esc($g['name']) ?></h3>
          <span class="gc"><?= $grpCount($gid, $g) ?></span>
          <?php if($gid && (int)$f['semester_id'] !== $gid): ?><a href="?<?= http_build_query(array_merge($carry,['status'=>$tab,'semester_id'=>$gid])) ?>">Only this semester →</a><?php endif; ?>
        </div></td></tr>
        <?php foreach($g['rows'] as $c):
          $L = $LIFE[$c['lifecycle']] ?? $LIFE['active'];
          $sd = array_map(fn($d)=>strtolower(trim($d)), explode(',', (string)$c['schedule_day']));
        ?>
        <tr data-id="<?= (int)$c['id'] ?>">
          <td>
            <div class="cls-row-name">
              <a class="cls-name-lnk" href="<?= base_url('admin/classes/view/'.$c['id']) ?>" title="Open class details" data-tour="class-open"><?= esc($c['name']) ?></a>
              <span class="blife" style="background:<?= $L[2] ?>;color:<?= $L[1] ?>;"><?= $L[0] ?></span>
              <?php if(!empty($c['is_priority'])): ?><span class="bprio"><i class="ri-star-fill"></i>Priority</span><?php endif; ?>
            </div>
            <div class="cls-row-sub">
              <?= $teamHtml($c) ?>
              <?php if(!empty($c['location_name'])): ?><span><i class="ri-map-pin-2-line" style="color:#d97706;"></i><?= esc($c['location_name']) ?></span><?php endif; ?>
            </div>
          </td>
          <td>
            <div class="cls-sched-mini">
              <?php foreach($days as $d): ?><span class="dchip <?= in_array($d,$sd,true)?'on':'off' ?>"><?= substr($d,0,1) ?></span><?php endforeach; ?>
            </div>
            <?php if(!empty($c['start_time'])): ?><div style="font-size:13px;color:var(--text-secondary);margin-top:4px;"><?= date('g:i A', strtotime($c['start_time'])) ?><?= !empty($c['end_time'])?' – '.date('g:i A', strtotime($c['end_time'])):'' ?></div><?php endif; ?>
            <?php if(!empty($c['start_date'])): ?><div style="font-size:12.5px;color:var(--text-secondary);margin-top:3px;display:flex;align-items:center;gap:3px;"><i class="ri-calendar-event-line"></i> <?= date('M j, Y', strtotime($c['start_date'])) ?> → <?= !empty($c['end_date']) ? date('M j, Y', strtotime($c['end_date'])) : 'ongoing' ?></div><?php endif; ?>
          </td>
          <td data-label="Enrolled"><?= (int)$c['enrolled'] ?><?php if($c['capacity']): ?><span style="color:var(--text-secondary);">/<?= (int)$c['capacity'] ?></span><?php endif; ?></td>
          <td data-label="Attendance" style="color:<?= ($c['attendance_pct']??100)>=75?'#059669':'#d97706' ?>;font-weight:800;"><?= $c['attendance_pct']!==null?$c['attendance_pct'].'%':'—' ?></td>
          <td data-label="Revenue"><?= $money($c['revenue']) ?></td>
          <td data-label="Fee"><?= $money($c['class_fee']) ?></td>
          <td>
            <div class="cls-row-acts">
              <?php if($reviewMode): ?>
                <a class="act pri" href="<?= base_url('admin/classes/edit/'.$c['id'].'?review_sem='.$reviewSem) ?>"><i class="ri-edit-line"></i> Review</a>
              <?php else: ?>
                <a class="act pri" href="<?= base_url('admin/classes/view/'.$c['id']) ?>"><i class="ri-settings-4-line"></i> Manage</a>
                <a class="act edit" href="<?= base_url('admin/classes/edit/'.$c['id']) ?>" title="Edit class"><i class="ri-edit-line"></i> Edit</a>
              <?php endif; ?>
              <?php if(empty($c['is_priority']) && $c['lifecycle']!=='archived'): ?>
                <form method="post" action="<?= base_url('admin/classes/set-priority/'.$c['id']) ?>" style="margin:0;"><?= csrf_field() ?><button class="act gold icon" title="Make Priority Class"><i class="ri-star-line"></i></button></form>
              <?php endif; ?>
              <div class="act-more">
                <button class="act icon" title="More" onclick="toggleMenu(this)" data-tour="class-more"><i class="ri-more-2-fill"></i></button>
                <div class="menu">
                  <?php if(!$isArchived($c)): ?><a href="<?= base_url('admin/classes/view/'.$c['id'].'?open=team') ?>"><i class="ri-user-star-line"></i> Assign Teacher</a>
                  <a href="<?= base_url('admin/classes/view/'.$c['id'].'?open=resource') ?>"><i class="ri-shopping-bag-3-line"></i> Assign Resources</a><?php endif; ?>
                  <a href="<?= base_url('admin/classes/view/'.$c['id']) ?>"><i class="ri-team-line"></i> Students &amp; roster</a>
                  <a href="<?= base_url('admin/reports-advanced?semester_id='.(int)$c['semester_id']) ?>"><i class="ri-bar-chart-box-line"></i> Reports</a>
                  <a href="<?= base_url('admin/academic?class=' . (int)$c['id'] . '#copy-class') ?>"><i class="ri-file-copy-2-line"></i> Copy class</a>
                  <hr>
                  <?php if($c['status']!=='active'): ?><form method="post" action="<?= base_url('admin/classes/status/'.$c['id']) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="active"><button><i class="ri-play-circle-line"></i> Set Active</button></form><?php endif; ?>
                  <?php if($c['status']!=='completed'): ?><form method="post" action="<?= base_url('admin/classes/status/'.$c['id']) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="completed"><button><i class="ri-checkbox-circle-line"></i> Mark Completed</button></form><?php endif; ?>
                  <?php if($isArchived($c) && ($c['semester_status'] ?? '')==='archived'): ?><a href="<?= base_url('admin/semesters?status=archived') ?>" title="This class is archived with its semester"><i class="ri-inbox-unarchive-line"></i> Restore its semester</a>
                  <?php elseif($isArchived($c)): ?><form method="post" action="<?= base_url('admin/classes/status/'.$c['id']) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="restore"><button><i class="ri-inbox-unarchive-line"></i> Restore from archive</button></form>
                  <?php else: ?><form method="post" action="<?= base_url('admin/classes/status/'.$c['id']) ?>" onsubmit="return confirm('Archive this class? It moves to the Archived tab; its records are kept.')"><?= csrf_field() ?><input type="hidden" name="status" value="archived"><button><i class="ri-archive-line"></i> Archive</button></form><?php endif; ?>
                  <?php if ((int) $c['enrolled'] === 0): ?><form method="post" action="<?= base_url('admin/classes/delete/'.$c['id']) ?>" onsubmit="return confirm('Delete this class permanently? This cannot be undone.')"><?= csrf_field() ?><button style="color:#dc2626;"><i class="ri-delete-bin-line"></i> Delete class</button></form><?php endif; ?>
                </div>
              </div>
            </div>
          </td>
        </tr>
        <?php endforeach; endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <!-- Cards view — UNCHANGED markup/behavior; hidden by default, toggled via JS/localStorage. -->
  <div id="clsGrid" data-view-panel="cards" style="display:none;">
    <?php if(empty($classes)): ?>
      <div class="empty"><i class="ri-book-open-line" style="font-size:42px;display:block;margin-bottom:12px;opacity:.4;"></i>
        <p style="font-size:16px;font-weight:600;margin:0 0 10px;"><?= $tab==='default' ? 'No active or upcoming classes.' : 'No classes match this filter.' ?></p>
        <?php if($tab==='default' && $counts['completed']>0): ?><a class="ftab" style="background:var(--bg-card-2,#f1f5f9);" href="?status=completed"><i class="ri-archive-line"></i> View <?= $counts['completed'] ?> completed</a><?php endif; ?>
      </div>
    <?php else: foreach($groups as $gid => $g): ?>
    <section class="sem-sec">
      <div class="grp-t">
        <span class="gk">Semester</span>
        <h3><i class="ri-calendar-2-line"></i> <?= esc($g['name']) ?></h3>
        <span class="gc"><?= $grpCount($gid, $g) ?></span>
        <?php if($gid && (int)$f['semester_id'] !== $gid): ?><a href="?<?= http_build_query(array_merge($carry,['status'=>$tab,'semester_id'=>$gid])) ?>">Only this semester →</a><?php endif; ?>
      </div>
      <div class="grid">
    <?php foreach($g['rows'] as $c):
      $L = $LIFE[$c['lifecycle']] ?? $LIFE['active'];
      $sd = array_map(fn($d)=>strtolower(trim($d)), explode(',', (string)$c['schedule_day']));
      $w = $c['weeks']; $ts = $c['today_session']; $ns = $c['next_session'];
      $pColor = $c['lifecycle']==='completed'?'#0284c7':($c['lifecycle']==='active'?'#059669':'#38bdf8');
    ?>
      <div class="card" data-id="<?= (int)$c['id'] ?>" draggable="true">
        <div class="card-l" style="background:<?= $L[1] ?>;"></div>
        <div class="card-hd">
          <i class="ri-draggable drag-h" title="Drag to reorder"></i>
          <div class="card-tt">
            <h3 class="card-name"><a class="cls-name-lnk" draggable="false" href="<?= base_url('admin/classes/view/'.$c['id']) ?>" title="Open class details" data-tour="class-open"><?= esc($c['name']) ?></a>
              <span class="blife" style="background:<?= $L[2] ?>;color:<?= $L[1] ?>;"><?= $L[0] ?></span>
              <?php if(!empty($c['is_priority'])): ?><span class="bprio"><i class="ri-star-fill"></i>Priority</span><?php endif; ?>
            </h3>
            <div class="card-sub">
              <?= $teamHtml($c) ?>
              <?php if(!empty($c['location_name'])): ?><span><i class="ri-map-pin-2-line" style="color:#d97706;"></i><?= esc($c['location_name']) ?></span><?php endif; ?>
            </div>
          </div>
        </div>

        <div class="sched">
          <?php foreach($days as $d): ?><span class="dchip <?= in_array($d,$sd,true)?'on':'off' ?>"><?= substr($d,0,1) ?></span><?php endforeach; ?>
        </div>
        <?php if(!empty($c['start_time'])): ?><div class="timerow"><i class="ri-time-line"></i> <?= date('g:i A', strtotime($c['start_time'])) ?><?= !empty($c['end_time'])?' – '.date('g:i A', strtotime($c['end_time'])):'' ?></div><?php endif; ?>
        <?php if(!empty($c['start_date'])): ?><div class="timerow"><i class="ri-calendar-event-line"></i> <?= date('M j, Y', strtotime($c['start_date'])) ?> → <?= !empty($c['end_date']) ? date('M j, Y', strtotime($c['end_date'])) : 'ongoing' ?></div><?php endif; ?>

        <?php if($ts): ?><div class="today"><i class="ri-live-line"></i> Today's session · <?= $ts['start'] ?>–<?= $ts['end'] ?></div><?php endif; ?>

        <?php if($w && in_array($c['lifecycle'],['active','upcoming'],true)): ?>
          <div class="prog">
            <div class="pbar"><span style="width:<?= (int)$w['pct'] ?>%;background:<?= $pColor ?>;"></span></div>
            <div class="prog-meta"><span>Week <?= $w['week'] ?> of <?= $w['total'] ?></span><span><?= $c['days_remaining']>0 ? $c['days_remaining'].' days left' : '' ?></span></div>
          </div>
        <?php endif; ?>

        <div class="stats3">
          <div class="st"><div class="n"><?= (int)$c['enrolled'] ?><?php if($c['capacity']): ?><span style="font-size:13px;color:var(--text-secondary);">/<?= (int)$c['capacity'] ?></span><?php endif; ?></div><div class="t">Enrolled</div></div>
          <div class="st"><div class="n" style="color:<?= ($c['attendance_pct']??100)>=75?'#059669':'#d97706' ?>;"><?= $c['attendance_pct']!==null?$c['attendance_pct'].'%':'—' ?></div><div class="t">Attendance</div></div>
          <div class="st"><div class="n"><?= $money($c['revenue']) ?></div><div class="t">Revenue</div></div>
        </div>

        <!-- progressive disclosure -->
        <div class="det">
          <div class="det-row"><span class="k">Term</span><span class="v"><?= $c['start_date']?date('M j, Y',strtotime($c['start_date'])):'—' ?> → <?= $c['end_date']?date('M j, Y',strtotime($c['end_date'])):'ongoing' ?></span></div>
          <?php if($ns): ?><div class="det-row"><span class="k">Next session</span><span class="v"><?= esc($ns['label']) ?> · <?= $ns['start'] ?>–<?= $ns['end'] ?></span></div><?php endif; ?>
          <div class="det-row"><span class="k">Class fee</span><span class="v"><?= $money($c['class_fee']) ?><?php if($c['cc_fee']>0): ?> <span style="color:var(--text-secondary);font-weight:600;">+ <?= $money($c['cc_fee']) ?> CC</span><?php endif; ?></span></div>
          <?php if($c['outstanding']>0): ?><div class="det-row"><span class="k">Outstanding fees</span><span class="v" style="color:#dc2626;"><?= $money($c['outstanding']) ?></span></div><?php endif; ?>
          <div class="det-row"><span class="k">School Resources · Events</span><span class="v"><?= (int)$c['products'] ?> · <?= (int)$c['events'] ?></span></div>
          <?php if($c['days_remaining']!==null): ?><div class="det-row"><span class="k">Days remaining</span><span class="v"><?= $c['days_remaining']>0?$c['days_remaining']:'Ended' ?></span></div><?php endif; ?>
        </div>

        <div class="card-acts">
          <?php if($reviewMode): ?>
            <a class="act pri" href="<?= base_url('admin/classes/edit/'.$c['id'].'?review_sem='.$reviewSem) ?>"><i class="ri-edit-line"></i> Review &amp; Update</a>
          <?php else: ?>
            <a class="act pri" href="<?= base_url('admin/classes/view/'.$c['id']) ?>"><i class="ri-settings-4-line"></i> Manage</a>
            <a class="act edit" href="<?= base_url('admin/classes/edit/'.$c['id']) ?>" title="Edit class"><i class="ri-edit-line"></i> Edit</a>
          <?php endif; ?>
          <a class="act" href="<?= base_url('admin/school-attendance') ?>" title="Attendance"><i class="ri-calendar-check-line"></i></a>
          <?php if(empty($c['is_priority']) && $c['lifecycle']!=='archived'): ?>
            <form method="post" action="<?= base_url('admin/classes/set-priority/'.$c['id']) ?>" style="margin:0;"><?= csrf_field() ?><button class="act gold" title="Make Priority Class"><i class="ri-star-line"></i></button></form>
          <?php endif; ?>
          <button class="act icon" title="Details" onclick="this.closest('.card').classList.toggle('open')"><i class="ri-arrow-down-s-line"></i></button>
          <div class="act-more">
            <button class="act icon" title="More" onclick="toggleMenu(this)" data-tour="class-more"><i class="ri-more-2-fill"></i></button>
            <div class="menu">
              <?php if(!$isArchived($c)): ?><a href="<?= base_url('admin/classes/view/'.$c['id'].'?open=team') ?>"><i class="ri-user-star-line"></i> Assign Teacher</a>
              <a href="<?= base_url('admin/classes/view/'.$c['id'].'?open=resource') ?>"><i class="ri-shopping-bag-3-line"></i> Assign Resources</a><?php endif; ?>
              <a href="<?= base_url('admin/classes/view/'.$c['id']) ?>"><i class="ri-team-line"></i> Students &amp; roster</a>
              <a href="<?= base_url('admin/reports-advanced?semester_id='.(int)$c['semester_id']) ?>"><i class="ri-bar-chart-box-line"></i> Reports</a>
              <a href="<?= base_url('admin/academic?class=' . (int)$c['id'] . '#copy-class') ?>"><i class="ri-file-copy-2-line"></i> Copy class</a>
              <hr>
              <?php if($c['status']!=='active'): ?><form method="post" action="<?= base_url('admin/classes/status/'.$c['id']) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="active"><button><i class="ri-play-circle-line"></i> Set Active</button></form><?php endif; ?>
              <?php if($c['status']!=='completed'): ?><form method="post" action="<?= base_url('admin/classes/status/'.$c['id']) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="completed"><button><i class="ri-checkbox-circle-line"></i> Mark Completed</button></form><?php endif; ?>
                  <?php if($isArchived($c) && ($c['semester_status'] ?? '')==='archived'): ?><a href="<?= base_url('admin/semesters?status=archived') ?>" title="This class is archived with its semester"><i class="ri-inbox-unarchive-line"></i> Restore its semester</a>
                  <?php elseif($isArchived($c)): ?><form method="post" action="<?= base_url('admin/classes/status/'.$c['id']) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="restore"><button><i class="ri-inbox-unarchive-line"></i> Restore from archive</button></form>
                  <?php else: ?><form method="post" action="<?= base_url('admin/classes/status/'.$c['id']) ?>" onsubmit="return confirm('Archive this class? It moves to the Archived tab; its records are kept.')"><?= csrf_field() ?><input type="hidden" name="status" value="archived"><button><i class="ri-archive-line"></i> Archive</button></form><?php endif; ?>
                  <?php if ((int) $c['enrolled'] === 0): ?><form method="post" action="<?= base_url('admin/classes/delete/'.$c['id']) ?>" onsubmit="return confirm('Delete this class permanently? This cannot be undone.')"><?= csrf_field() ?><button style="color:#dc2626;"><i class="ri-delete-bin-line"></i> Delete class</button></form><?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
      </div>
    </section>
    <?php endforeach; endif; ?>
  </div>
</div>

<script>
const CSRF = { name: '<?= csrf_token() ?>', hash: '<?= csrf_hash() ?>' };

// View toggle: List / Cards (V2.0.015). UI-only — no data/filter/logic change.
// Default = 'list' (matches the server-rendered default) unless the user has
// previously chosen 'cards', remembered in localStorage.
function setClsView(mode){
  mode = (mode === 'cards') ? 'cards' : 'list';
  document.querySelectorAll('[data-view-panel]').forEach(el=>{
    el.style.display = (el.dataset.viewPanel === mode) ? '' : 'none';
  });
  document.getElementById('vt-list').classList.toggle('on', mode === 'list');
  document.getElementById('vt-cards').classList.toggle('on', mode === 'cards');
  try { localStorage.setItem('classesViewMode', mode); } catch(e) {}
}
(function(){
  let saved = 'list';
  try { saved = localStorage.getItem('classesViewMode') || 'list'; } catch(e) {}
  setClsView(saved);
})();

function toggleMenu(btn){
  const m=btn.nextElementSibling;
  document.querySelectorAll('.menu.open').forEach(x=>{if(x!==m)x.classList.remove('open');});
  const opening = !m.classList.contains('open');
  m.classList.toggle('open');
  // List-view rows only: the table wrapper scrolls horizontally (overflow-x:auto),
  // which also clips vertical overflow — so an absolutely-positioned menu can get
  // cut off (top row: overlaps header; bottom row: clipped below). Fix: reposition
  // as viewport-relative (position:fixed) and flip up/down based on actual space.
  // Card view is untouched — this branch only runs for menus inside .cls-tbl.
  if (opening && btn.closest('.cls-tbl')) {
    const r = btn.getBoundingClientRect();
    const openUp = (r.bottom + m.offsetHeight + 8) > window.innerHeight;
    m.style.position = 'fixed';
    m.style.left = 'auto';
    m.style.right = (window.innerWidth - r.right) + 'px';
    m.style.top = openUp ? 'auto' : (r.bottom + 6) + 'px';
    m.style.bottom = openUp ? (window.innerHeight - r.top + 6) + 'px' : 'auto';
  }
}
document.addEventListener('click', e=>{ if(!e.target.closest('.act-more')) document.querySelectorAll('.menu.open').forEach(m=>m.classList.remove('open')); });
document.querySelectorAll('.np-overlay').forEach(o=>o.addEventListener('click',e=>{ if(e.target===o) o.classList.remove('open'); }));
document.addEventListener('keydown',e=>{ if(e.key==='Escape') document.querySelectorAll('.np-overlay.open,.menu.open').forEach(x=>x.classList.remove('open')); });

// Drag & drop ordering — persists display_order (best in the All view).
(function(){
  // V5.9.605 — one grid per semester; a card can only move within its own semester.
  const wrap=document.getElementById('clsGrid'); if(!wrap) return; let dragEl=null;
  wrap.querySelectorAll('.card[draggable]').forEach(card=>{
    card.addEventListener('dragstart',()=>{dragEl=card;card.classList.add('dragging');});
    card.addEventListener('dragend',()=>{card.classList.remove('dragging');persist();});
    card.addEventListener('dragover',e=>{e.preventDefault();const grid=card.closest('.grid');if(!dragEl||dragEl.closest('.grid')!==grid)return;const a=after(grid,e.clientY);if(a==null)grid.appendChild(dragEl);else grid.insertBefore(dragEl,a);});
  });
  const grid=wrap;
  function after(c,y){return [...c.querySelectorAll('.card:not(.dragging)')].reduce((cl,ch)=>{const b=ch.getBoundingClientRect();const o=y-b.top-b.height/2;return(o<0&&o>cl.offset)?{offset:o,element:ch}:cl;},{offset:-Infinity}).element||null;}
  function persist(){const ids=[...grid.querySelectorAll('.card')].map(c=>c.dataset.id);const b=new FormData();ids.forEach(id=>b.append('order[]',id));b.append(CSRF.name,CSRF.hash);
    fetch('<?= base_url('admin/classes/reorder') ?>',{method:'POST',body:b,headers:{'X-Requested-With':'XMLHttpRequest'}});}
})();
</script>
<?= $this->endSection() ?>
