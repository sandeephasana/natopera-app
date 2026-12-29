<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  /* V5.7.000 — Class dashboard. Every action, modal and endpoint from the old
     class hub is kept (same ids / functions); the page is re-laid out as a
     dashboard and gains the teaching team, upcoming sessions, attendance trend,
     fee totals and the class activity feed (ClassDashboardService, read-only). */
  $money  = fn ($n) => '$' . number_format((float) $n, 0);
  $money2 = fn ($n) => '$' . number_format((float) $n, 2);
  $cid    = (int) $class['id'];
  $days   = $class['schedule_day'] ? explode(',', $class['schedule_day']) : [];
  $allDays = ['mon','tue','wed','thu','fri','sat','sun'];
  $dayName = ['mon'=>'Mon','tue'=>'Tue','wed'=>'Wed','thu'=>'Thu','fri'=>'Fri','sat'=>'Sat','sun'=>'Sun'];
  $dash   = $dash ?? ['team'=>[],'term'=>[],'upcoming'=>[],'attendance'=>[],'fees'=>[],'activity'=>[]];
  $team   = $dash['team'];
  $term   = $dash['term'];
  $fees   = $dash['fees'];
  $canManageTeam = $canManageTeam ?? false;
  $timeStr = !empty($class['start_time'])
      ? date('g:i A', strtotime($class['start_time'])) . (!empty($class['end_time']) ? ' – ' . date('g:i A', strtotime($class['end_time'])) : '')
      : '';
  $usDate  = fn ($d) => $d ? date('M j, Y', strtotime($d)) : '—';
  $dueCount = count(array_filter($students, fn ($s) => (float) ($s['fee_due'] ?? 0) > 0));
  // V5.9.613 — enrolled but no invoice yet. In a copied semester that is by design:
  // invoices are created when its setup review is complete (SemesterService).
  $unbilled = count(array_filter($students, fn ($s) => !empty($s['billing_pending'])));
  $inSetup  = !empty($classSetup['in_setup']);
  $pendingTip = $inSetup ? 'No invoice yet — invoices are created when this semester\'s setup review is complete' : 'No invoice yet for this enrollment';
  $nextSess = null;
  foreach ($dash['upcoming'] as $u) { if ($u['state'] !== 'cancelled') { $nextSess = $u; break; } }
  $statusTone = ['active' => 'green', 'completed' => 'slate', 'inactive' => 'gray'][$class['status']] ?? 'gray';
  $initials = function (string $name): string {
      $p = preg_split('/\s+/', trim($name));
      return strtoupper(mb_substr($p[0] ?? '', 0, 1) . mb_substr(count($p) > 1 ? end($p) : '', 0, 1)) ?: '?';
  };
  $missingAtt = max(0, (int) ($term['due'] ?? 0) - (int) ($term['held'] ?? 0));
?>
<style>
/* ── shared bits kept from the previous class hub (modals, table, discount) ── */
.cv{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:20px 24px 70px;color:var(--text-primary);}
.card-hd-title{font-size:16px;font-weight:800;margin:0;display:flex;align-items:center;gap:8px;}
.card-body{padding:16px 18px;}
#classStudents{scroll-margin-top:90px;}
.disc-chip{display:inline-flex;align-items:center;gap:4px;border:1px dashed var(--border-default,#d9dce1);background:transparent;color:var(--text-secondary);border-radius:999px;padding:4px 10px;font:inherit;font-size:13px;font-weight:800;cursor:pointer;white-space:nowrap;transition:all .14s;}
.disc-chip:hover{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.disc-chip.has-disc{border-style:solid;border-color:#a7f3d0;background:#ecfdf5;color:#047857;}
.disc-chip .disc-edit{font-size:12px;opacity:.55;}
.disc-chip:hover .disc-edit{opacity:1;}
.stucard-disc{background:#f1f5f9;color:#334155;border-color:#e6e9f0 !important;flex:1;}
.stucard-disc.has-disc{background:#ecfdf5;color:#047857;border-color:#a7f3d0 !important;}
.stucard-disc-note{font-size:12px;font-weight:700;color:#047857;}
.dc-row{display:flex;flex-direction:column;gap:10px;}
.dc-type{display:grid;grid-template-columns:1fr 1fr;gap:4px;padding:4px;border-radius:12px;background:var(--bg-card-3,#f1f5f9);margin-bottom:14px;}
.dc-type label{margin:0;cursor:pointer;}
.dc-type input{position:absolute;opacity:0;pointer-events:none;}
.dc-type span{display:block;text-align:center;padding:8px 6px;border-radius:9px;font-weight:800;font-size:14.5px;color:var(--text-secondary);}
.dc-type input:checked + span{background:var(--card-surface,#fff);color:var(--text-primary);box-shadow:0 1px 3px rgba(15,23,42,.12);}
.dc-type input:focus-visible + span{outline:2px solid var(--accent);}
.dc-input{display:flex;align-items:stretch;border:1px solid var(--border-field,#d1d5db);border-radius:10px;overflow:hidden;background:var(--bg-field,#fff);}
.dc-input:focus-within{border-color:var(--accent);box-shadow:0 0 0 3px rgba(14,165,233,.18);}
.dc-input span{display:flex;align-items:center;padding:0 13px;font-weight:900;font-size:17px;color:var(--text-secondary);background:var(--bg-card-2,#f9fafb);border-right:1px solid var(--border-subtle,#eef0f3);}
#dcVal{flex:1;min-width:0;width:100%;padding:10px 12px;border:0;font:inherit;font-size:18px;font-weight:800;background:transparent;color:var(--text-primary);}
#dcVal:focus{outline:none;}
.dc-quick{display:flex;flex-wrap:wrap;gap:6px;}
.dc-quick button{border:1px solid var(--border-default,#e5e7eb);background:var(--bg-card-2,#f9fafb);color:var(--text-body);border-radius:999px;padding:5px 11px;font:inherit;font-size:13.5px;font-weight:800;cursor:pointer;}
.dc-quick button:hover{border-color:var(--accent);color:var(--accent-text);}
.dc-preview{margin:14px 0 12px;padding:10px 12px;border-radius:10px;background:var(--bg-card-2,#f9fafb);border:1px solid var(--border-subtle,#f1f2f4);font-size:15px;color:var(--text-body);}
.dc-net{color:#047857;}
.dc-apply{display:flex;gap:9px;align-items:flex-start;font-size:14.5px;color:var(--text-body);cursor:pointer;}
.dc-apply input{margin-top:4px;flex:0 0 auto;width:16px;height:16px;}
.dc-apply small{display:block;color:var(--text-secondary);font-size:13px;margin-top:2px;}
.kpi-filter{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:12px 16px 0;padding:9px 12px;border-radius:10px;background:#fee2e2;color:#7f1d1d;font-size:14.5px;font-weight:700;}
.kpi-filter button{margin-left:auto;border:1px solid #fca5a5;background:#fff;color:#7f1d1d;border-radius:8px;padding:5px 10px;font:inherit;font-size:13.5px;font-weight:800;cursor:pointer;}
.tbl-wrap{overflow-x:auto;}
table.stu{width:100%;border-collapse:collapse;min-width:600px;}
table.stu th{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.6px;padding:10px 10px;text-align:left;background:var(--bg-card-2);border-bottom:1px solid var(--border-subtle);white-space:nowrap;}
table.stu td{padding:10px 10px;border-bottom:1px solid var(--border-subtle);font-size:15px;vertical-align:middle;}
table.stu tr:last-child td{border-bottom:none;}
table.stu tr:hover td{background:var(--hover-surface);}
.stu-av{width:34px;height:34px;border-radius:50%;overflow:hidden;background:var(--ic-purple);display:flex;align-items:center;justify-content:center;font-weight:800;color:var(--accent);font-size:14px;flex:0 0 auto;}
.mini-pill{border-radius:6px;padding:2px 8px;font-size:12.5px;font-weight:800;white-space:nowrap;}
.cnt-pill{display:inline-flex;align-items:center;gap:4px;background:var(--border-subtle);color:var(--text-body);border-radius:7px;padding:2px 9px;font-size:13.5px;font-weight:800;}
.rowact{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:9px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-secondary);cursor:pointer;text-decoration:none;font-size:17px;}
.rowact:hover{border-color:var(--accent);color:var(--accent-text);}
.stu-menu{display:none;position:fixed;min-width:180px;background:var(--card-surface,#fff);border:1px solid var(--border-default,#e2eef7);border-radius:12px;box-shadow:0 12px 34px rgba(17, 17, 17,.16);z-index:999999;padding:5px;}
.stu-menu.open{display:block;}
.stu-menu-item{display:flex;align-items:center;gap:9px;width:100%;padding:9px 11px;border:none;background:none;font-family:inherit;font-size:14.5px;font-weight:700;color:var(--text-body,#374151);text-align:left;cursor:pointer;border-radius:8px;white-space:nowrap;}
.stu-menu-item:hover{background:var(--ic-purple,#f3f4f6);color:var(--accent-text,#0369a1);}
.rowact.open{border-color:var(--accent);color:var(--accent-text);}
.selbar{display:none;align-items:center;gap:12px;background:var(--card-surface);color:var(--text-primary);border:1px solid var(--border-default);border-radius:13px;padding:10px 16px;margin-bottom:14px;flex-wrap:wrap;}
.selbar.show{display:flex;}
.selbar b{color:var(--accent);}
.selbar button{background:var(--border-subtle);border:1px solid var(--border-default);color:var(--text-body);border-radius:9px;padding:7px 12px;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;}
.selbar button:hover{background:var(--hover-surface);border-color:var(--accent);color:var(--accent-text);}
.mk{position:fixed;inset:0;background:rgba(12, 13, 16,.72);backdrop-filter:blur(2px);z-index:2000;display:none;align-items:center;justify-content:center;padding:40px 16px;overflow:auto;}
.mk.open{display:flex;}
.mk-box{background:var(--card-surface);border:1px solid var(--border-default);border-radius:18px;width:100%;max-width:480px;box-shadow:var(--shadow-modal);color:var(--text-primary);overflow:hidden;}
.mk-hd{padding:16px 20px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;}
.mk-hd h3{margin:0;font-size:17px;font-weight:900;display:flex;align-items:center;gap:8px;}
.mk-bd{padding:18px 20px;}
.mk-ft{padding:14px 20px;border-top:1px solid var(--border-subtle);display:flex;justify-content:flex-end;gap:8px;}
.fld{margin-bottom:14px;}
.fld label{display:block;font-size:13.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;}
.fld input,.fld select,.fld textarea{width:100%;background:var(--bg-field);border:1px solid var(--border-field);color:var(--text-primary);border-radius:10px;padding:10px 12px;font-size:15px;font-family:inherit;box-sizing:border-box;}
.fld textarea{min-height:90px;resize:vertical;}
.tgt{display:flex;gap:8px;}
.tgt label{flex:1;border:1.5px solid var(--border-field);background:var(--card-surface);border-radius:11px;padding:10px;text-align:center;font-size:14.5px;font-weight:800;color:var(--text-body);cursor:pointer;text-transform:none;letter-spacing:0;margin:0;}
.tgt input{display:none;}
.tgt input:checked + span{color:var(--accent-text);}
.tgt label:has(input:checked){border-color:var(--accent);background:var(--ic-purple);color:var(--accent-text);}
.btn-solid{background:var(--accent-grad);color:#fff;border:none;border-radius:10px;padding:10px 18px;font-size:15px;font-weight:800;cursor:pointer;font-family:inherit;}
.btn-solid:disabled{opacity:.5;cursor:not-allowed;}
.btn-ghost{background:var(--border-subtle);color:var(--text-body);border:none;border-radius:10px;padding:10px 18px;font-size:15px;font-weight:700;cursor:pointer;font-family:inherit;}
.btn-danger{background:#dc2626;color:#fff;border:none;border-radius:10px;padding:10px 18px;font-size:15px;font-weight:800;cursor:pointer;font-family:inherit;}
.rs-opt{border:1px solid var(--border-default);border-radius:12px;padding:11px 14px;margin-bottom:10px;background:var(--bg-card-3);}
.rs-opt:last-child{margin-bottom:0;}
.rs-opt-danger{border-color:#fecaca;background:rgba(220,38,38,.06);}
.rs-opt-hd{display:flex;align-items:center;gap:7px;font-size:14.5px;font-weight:800;margin-bottom:6px;}
.rs-opt ul{margin:0;padding-left:19px;font-size:14.5px;color:var(--text-body,#334155);line-height:1.65;}
.note-box{background:var(--bg-card-3);border:1px solid var(--border-subtle);border-radius:10px;padding:10px 12px;font-size:14px;color:var(--text-secondary);}
#toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(140%);background:var(--card-surface);border:1px solid var(--border-default);color:var(--text-primary);border-radius:12px;padding:13px 20px;font-size:15px;font-weight:700;z-index:2000;transition:transform .3s;box-shadow:var(--shadow-modal);max-width:90vw;}
#toast.show{transform:translateX(-50%) translateY(0);}
#toast.err{background:var(--bg-danger);color:var(--text-danger);}

/* ══════════ V5.7.000 class dashboard ══════════ */
.cd-tone-blue{--t:#0284c7;--tb:#e0f2fe;} .cd-tone-royal{--t:#1d4ed8;--tb:#dbeafe;}
.cd-tone-green{--t:#059669;--tb:#d1fae5;} .cd-tone-amber{--t:#b45309;--tb:#fef3c7;}
.cd-tone-red{--t:#dc2626;--tb:#fee2e2;}   .cd-tone-slate{--t:#475569;--tb:#f1f5f9;}
.cd-tone-gray{--t:#6b7280;--tb:#f3f4f6;}  .cd-tone-violet{--t:#1e3a8a;--tb:#e0e7ff;}

/* header — V5.7.001 compact: one title row, one meta row (no empty space) */
.cd-setup{display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:rgba(61,177,255,.10);border:1px solid rgba(61,177,255,.35);border-radius:14px;padding:10px 14px;margin-bottom:12px;font-size:14.5px;color:var(--text-primary);}
.cd-setup > i{color:#3DB1FF;font-size:18px;}
.cd-setup span{flex:1;min-width:200px;}
.cd-setup a{font-weight:800;color:#0b6fb3;text-decoration:none;white-space:nowrap;}
[data-bs-theme=dark] .cd-setup a{color:#7cc8ff;}
.cd-hero{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);padding:12px 16px;margin-bottom:12px;}
.cd-hero-top{display:flex;align-items:center;justify-content:space-between;gap:10px 16px;flex-wrap:wrap;}
.cd-crumb{display:flex;align-items:center;gap:6px;font-size:13.5px;font-weight:700;color:var(--text-secondary);flex-wrap:wrap;margin-bottom:2px;}
.cd-crumb a{color:var(--accent-text,#0369a1);text-decoration:none;display:inline-flex;align-items:center;gap:3px;}
.cd-crumb a:hover{text-decoration:underline;}
.cd-title{font-size:21px;font-weight:900;line-height:1.2;margin:0;letter-spacing:-.2px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.cd-title .help-btn,.cd-title [class*="help"]{transform:scale(.9);}
.cd-pill{display:inline-flex;align-items:center;gap:5px;border-radius:999px;padding:2px 9px;font-size:12.5px;font-weight:800;background:var(--tb);color:var(--t);white-space:nowrap;}
.cd-meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px 14px;margin-top:10px;padding-top:10px;border-top:1px solid var(--border-subtle);font-size:14.5px;color:var(--text-body);}
.cd-meta > span{display:inline-flex;align-items:center;gap:5px;white-space:nowrap;}
.cd-meta i{color:var(--text-secondary);font-size:15px;}
.cd-meta b{font-weight:800;}
.cd-term{display:inline-flex;align-items:center;gap:8px;}
.cd-term-bar{width:110px;height:6px;border-radius:99px;background:var(--border-subtle);overflow:hidden;display:inline-block;}
.cd-term-bar span{display:block;height:100%;background:var(--accent-grad);border-radius:99px;}
.cd-next{margin-left:auto;background:var(--bg-card-3,#f8fafc);border:1px solid var(--border-subtle);border-radius:9px;padding:3px 10px;font-weight:700;}
.cd-next i{color:var(--accent-text,#0369a1)!important;}
.cd-hero-act{display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.cd-btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);border-radius:10px;padding:7px 12px;font:inherit;font-size:14px;font-weight:800;cursor:pointer;text-decoration:none;white-space:nowrap;transition:border-color .14s,background .14s,color .14s;}
.cd-btn:hover{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.cd-btn i{font-size:16px;}
.cd-btn-icon{padding:7px 9px;}
.cd-btn-primary{background:var(--accent-grad);color:#fff;border-color:transparent;}
.cd-btn-primary:hover{color:#fff;background:var(--accent-grad);box-shadow:0 4px 14px rgba(17,17,17,.22);}
.cd-dd{position:relative;}
/* V5.9.616 — visible action row (desktop); the ⋮ menu stays for phones */
.cd-acts{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-top:10px;padding-top:10px;border-top:1px solid var(--border-subtle);}
.cd-acts .cd-btn{text-decoration:none;}
.cd-acts-sep{width:1px;height:20px;background:var(--border-default);margin:0 3px;}
.cd-btn-del{color:#dc2626;border-color:rgba(220,38,38,.35);}
.cd-btn-del:hover{background:rgba(220,38,38,.08);border-color:#dc2626;color:#dc2626;}
.cd-kebab{display:none;}
@media(max-width:640px){.cd-acts{display:none;}.cd-kebab{display:block;}}
.cd-menu{display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:230px;background:var(--card-surface);border:1px solid var(--border-default);border-radius:13px;box-shadow:var(--shadow-card-lg,0 12px 34px rgba(0,0,0,.14));z-index:60;padding:5px;}
.cd-menu.open{display:block;}
.cd-menu button,.cd-menu a{display:flex;align-items:center;gap:9px;width:100%;padding:9px 11px;border:0;background:none;font:inherit;font-size:14.5px;font-weight:700;color:var(--text-body);text-align:left;cursor:pointer;border-radius:8px;text-decoration:none;white-space:nowrap;}
.cd-menu button:hover,.cd-menu a:hover{background:var(--hover-surface);color:var(--accent-text);}
.cd-menu .on{background:var(--ic-purple);color:var(--accent-text);font-weight:800;}
.cd-menu hr{margin:4px 6px;border:0;border-top:1px solid var(--border-subtle);}

/* KPIs — V5.7.001 compact: icon left, number + label right */
.cd-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:12px;}
@media(max-width:1280px){.cd-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}}
@media(max-width:560px){.cd-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;}}
.cd-kpi{display:flex;align-items:center;gap:10px;text-align:left;background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:10px 12px;box-shadow:var(--shadow-card);font:inherit;color:inherit;text-decoration:none;cursor:pointer;min-width:0;transition:transform .14s,border-color .14s;-webkit-tap-highlight-color:transparent;}
.cd-kpi:hover{border-color:var(--t);transform:translateY(-1px);color:inherit;}
.cd-kpi:active{transform:scale(.98);}
.cd-kpi:focus-visible{outline:3px solid var(--accent);outline-offset:2px;}
.cd-kpi-ic{width:36px;height:36px;border-radius:10px;background:var(--tb);color:var(--t);display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 auto;}
.cd-kpi-m{min-width:0;flex:1;}
.cd-kpi-v{display:block;font-size:20px;font-weight:900;line-height:1.1;letter-spacing:-.3px;color:var(--t);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.cd-kpi-l{display:block;font-size:11.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;}
.cd-kpi-s{display:block;font-size:12.5px;color:var(--text-secondary);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}

/* in-page attendance popup */
.mk-box.mk-wide{max-width:660px;}
.at-dates{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:12px;}
.at-chip{border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);border-radius:999px;padding:4px 10px;font:inherit;font-size:13.5px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:5px;}
.at-chip i{font-size:14px;}
.at-chip.is-marked i{color:#059669;}
.at-chip:not(.is-marked) i{color:#b45309;}
.at-chip[aria-pressed="true"]{background:var(--accent-grad);color:#fff;border-color:transparent;}
.at-chip[aria-pressed="true"] i{color:#fff;}
#atDate{padding:5px 9px;border:1px solid var(--border-field);border-radius:9px;font:inherit;font-size:14px;background:var(--bg-field);color:var(--text-primary);}
#atBody{min-height:160px;}

/* grid */
.cd-grid{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:14px;align-items:start;}
@media(max-width:1300px){.cd-grid{grid-template-columns:minmax(0,1fr);}}
.cd-col{display:flex;flex-direction:column;gap:14px;min-width:0;}
.cd-col > .ds-card{margin-bottom:0;}
.cd-side{display:grid;grid-template-columns:1fr;gap:14px;}
@media(max-width:1300px) and (min-width:760px){.cd-side{grid-template-columns:1fr 1fr;}}
.cd-side > .ds-card{margin-bottom:0;}
.cd-grid .ds-tbl{overflow-x:auto;}
.cd-link{font-size:14px;font-weight:800;color:var(--accent-text,#0369a1);text-decoration:none;background:none;border:0;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:4px;padding:0;}
.cd-link:hover{text-decoration:underline;}
.cd-empty{padding:22px 18px;text-align:center;color:var(--text-secondary);font-size:15px;}
.cd-empty i{font-size:26px;display:block;margin-bottom:6px;opacity:.55;}

/* team */
.cd-team{list-style:none;margin:0;padding:6px 0;}
.cd-member{display:flex;align-items:center;gap:11px;padding:9px 18px;}
.cd-member + .cd-member{border-top:1px solid var(--border-subtle);}
.cd-av{width:40px;height:40px;border-radius:50%;flex:0 0 auto;overflow:hidden;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:14.5px;background:var(--tb);color:var(--t);}
.cd-av img{width:100%;height:100%;object-fit:cover;}
.cd-member-n{font-size:15.5px;font-weight:800;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.cd-member-s{font-size:13.5px;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.cd-member-s a{color:inherit;text-decoration:none;}
.cd-member-s a:hover{color:var(--accent-text);text-decoration:underline;}
.cd-role{margin-left:auto;flex:0 0 auto;}
.cd-team-note{margin:0;padding:10px 18px 14px;font-size:13.5px;color:var(--text-secondary);border-top:1px solid var(--border-subtle);}

/* sessions */
.cd-sess{list-style:none;margin:0;padding:4px 0;}
.cd-sess li{display:flex;align-items:center;gap:12px;padding:9px 18px;}
.cd-sess li + li{border-top:1px solid var(--border-subtle);}
.cd-date{width:46px;flex:0 0 auto;text-align:center;border:1px solid var(--border-default);border-radius:11px;overflow:hidden;line-height:1;background:var(--card-surface);}
.cd-date small{display:block;font-size:10.5px;font-weight:900;letter-spacing:.6px;text-transform:uppercase;padding:4px 0 3px;background:var(--bg-card-3,#f1f5f9);color:var(--text-secondary);}
.cd-date b{display:block;font-size:19px;font-weight:900;padding:4px 0 5px;}
.cd-sess .is-today .cd-date{border-color:var(--accent);}
.cd-sess .is-today .cd-date small{background:var(--accent-grad);color:#fff;}
.cd-sess .is-cancelled .cd-date b{text-decoration:line-through;color:var(--text-faint);}
.cd-sess-t{font-size:15px;font-weight:800;}
.cd-sess-n{font-size:13.5px;color:var(--text-secondary);}

/* attendance chart */
.cd-bars{display:flex;align-items:flex-end;gap:8px;height:120px;padding:6px 2px 0;}
.cd-bar{flex:1;display:flex;flex-direction:column;align-items:center;gap:5px;min-width:0;height:100%;justify-content:flex-end;}
.cd-bar-col{width:100%;max-width:30px;border-radius:7px 7px 3px 3px;background:var(--t);opacity:.9;min-height:4px;}
.cd-bar-v{font-size:12px;font-weight:800;color:var(--text-secondary);}
.cd-bar-d{font-size:11.5px;font-weight:700;color:var(--text-secondary);white-space:nowrap;}
.cd-warn{display:flex;gap:9px;align-items:flex-start;margin-top:12px;padding:9px 11px;border-radius:10px;background:#fef3c7;color:#78350f;font-size:14px;font-weight:700;}
.cd-warn a{color:inherit;}

/* fees */
.cd-fee-top{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;}
.cd-fee-box{border:1px solid var(--border-default);border-radius:12px;padding:10px 12px;background:var(--bg-card-3,#f8fafc);min-width:0;}
.cd-fee-box b{display:block;font-size:20px;font-weight:900;letter-spacing:-.3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.cd-fee-box span{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;}
.cd-prog{height:10px;border-radius:99px;background:#fee2e2;overflow:hidden;margin:6px 0 8px;}
.cd-prog span{display:block;height:100%;background:#059669;border-radius:99px;}
.cd-rows{list-style:none;margin:0;padding:0;}
.cd-rows li{display:flex;justify-content:space-between;gap:10px;padding:7px 0;font-size:15px;border-bottom:1px solid var(--border-subtle);}
.cd-rows li:last-child{border-bottom:0;}
.cd-rows li span{color:var(--text-secondary);font-weight:700;}
.cd-rows li b{font-weight:900;}

/* activity */
.cd-chips{display:flex;gap:6px;flex-wrap:wrap;padding:12px 18px 4px;}
.cd-chip{border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);border-radius:999px;padding:5px 12px;font:inherit;font-size:13.5px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:6px;}
.cd-chip small{font-size:12px;font-weight:800;color:var(--text-secondary);}
.cd-chip:hover{border-color:var(--accent);}
.cd-chip[aria-pressed="true"]{background:var(--accent-grad);border-color:transparent;color:#fff;}
.cd-chip[aria-pressed="true"] small{color:rgba(255,255,255,.8);}
.cd-feed{list-style:none;margin:0;padding:4px 0 6px;}
.cd-day{padding:12px 18px 4px;font-size:12px;font-weight:900;text-transform:uppercase;letter-spacing:.7px;color:var(--text-secondary);}
.cd-act{display:flex;gap:12px;padding:9px 18px;align-items:flex-start;}
.cd-act-ic{width:32px;height:32px;border-radius:10px;flex:0 0 auto;display:flex;align-items:center;justify-content:center;font-size:16px;background:var(--tb);color:var(--t);}
.cd-act-m{flex:1;min-width:0;}
.cd-act-t{font-size:15px;font-weight:800;line-height:1.3;}
.cd-act-b{font-size:14px;color:var(--text-secondary);line-height:1.35;margin-top:1px;overflow-wrap:anywhere;}
.cd-act-at{flex:0 0 auto;font-size:13px;font-weight:700;color:var(--text-secondary);white-space:nowrap;padding-top:2px;}
.cd-more{display:block;width:calc(100% - 36px);margin:4px 18px 14px;padding:9px;border:1px dashed var(--border-default);border-radius:11px;background:none;font:inherit;font-size:14.5px;font-weight:800;color:var(--text-body);cursor:pointer;}
.cd-more:hover{border-color:var(--accent);color:var(--accent-text);}

/* team modal */
.tm-search{margin-bottom:10px;}
.tm-list{max-height:340px;overflow:auto;border:1px solid var(--border-default);border-radius:12px;}
.tm-row{display:flex;align-items:center;gap:11px;padding:9px 12px;cursor:pointer;margin:0;}
.tm-row + .tm-row{border-top:1px solid var(--border-subtle);}
.tm-row:hover{background:var(--hover-surface);}
.tm-row input{width:17px;height:17px;flex:0 0 auto;accent-color:#111;}
.tm-row .cd-av{width:32px;height:32px;font-size:12.5px;}
.tm-row-n{flex:1;min-width:0;font-size:15px;font-weight:800;}
.tm-row:has(input:checked){background:var(--ic-purple,#eef6fd);}

/* materials (compact) */
.cd-mat{display:flex;align-items:center;gap:10px;padding:8px 18px;border-top:1px solid var(--border-subtle);}
.cd-mat-ic{width:30px;height:30px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:16px;flex:0 0 auto;background:var(--tb);color:var(--t);}

@media(max-width:640px){
  .cv{padding:14px 12px 70px;}
  .cd-hero{padding:14px 14px 12px;border-radius:16px;}
  .cd-title{font-size:22px;}
  .cd-hero-act{width:100%;}
  .cd-hero-act > *{flex:1 1 auto;}
  .cd-hero-act .cd-btn{justify-content:center;width:100%;}
  .cd-kpi-v{font-size:21px;}
  .cd-act{padding:9px 14px;} .cd-day{padding:12px 14px 4px;}
  .cd-act-at{display:none;}
}
@media (prefers-reduced-motion: reduce){.cd-kpi,.cd-btn,.cd-kpi-go{transition:none;}}
</style>

<div class="cv">
  <!-- ══════════ Header (V5.7.001 compact) ══════════ -->
  <section class="cd-hero" aria-labelledby="cdTitle">
    <div class="cd-hero-top">
      <div style="min-width:0;flex:1 1 380px;">
        <nav class="cd-crumb" aria-label="Breadcrumb">
          <a data-back href="<?= base_url('admin/classes') ?>"><i class="ri-arrow-left-line"></i> Classes</a>
          <?php if (!empty($class['semester_name'])): ?><span aria-hidden="true">/</span><span><?= esc($class['semester_name']) ?></span><?php endif; ?>
        </nav>
        <h1 class="cd-title" id="cdTitle"><?= esc($class['name']) ?>
          <span class="cd-pill cd-tone-<?= $statusTone ?>"><?= esc(ucfirst($class['status'])) ?></span>
          <?php if (!empty($class['is_priority'])): ?><span class="cd-pill cd-tone-amber"><i class="ri-star-fill"></i> Priority</span><?php endif; ?>
          <?= help_button('admin.classes.view') ?>
        </h1>
      </div>
      <div class="cd-hero-act" data-tour="class-actions">
        <button type="button" class="cd-btn cd-btn-primary" onclick="openAtt()" data-tour="class-attendance"><i class="ri-calendar-check-line"></i> Mark Attendance</button>
        <a class="cd-btn" href="<?= base_url('admin/enrollments/create?class_id='.$cid) ?>" data-tour="class-enroll"><i class="ri-user-add-line"></i> Enroll</a>
        <a class="cd-btn" href="<?= base_url('admin/classes/edit/'.$cid) ?>"><i class="ri-edit-line"></i> Edit</a>
        <div class="cd-dd">
          <button type="button" class="cd-btn" id="statusToggle" aria-haspopup="true" aria-expanded="false" aria-controls="statusMenu"><?= esc(ucfirst($class['status'])) ?> <i class="ri-arrow-down-s-line"></i></button>
          <div class="cd-menu" id="statusMenu" role="menu">
            <?php foreach (['active'=>'Active','completed'=>'Completed'] as $v=>$l): ?>
            <form method="POST" action="<?= base_url('admin/classes/status/'.$cid) ?>" style="margin:0;"><?= csrf_field() ?>
              <input type="hidden" name="status" value="<?= $v ?>">
              <button type="submit" role="menuitem" class="<?= $class['status']===$v ? 'on' : '' ?>">Mark as <?= $l ?></button>
            </form>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="cd-dd cd-kebab">
          <button type="button" class="cd-btn cd-btn-icon" id="moreToggle" aria-haspopup="true" aria-expanded="false" aria-controls="moreMenu" aria-label="More class actions" title="More class actions"><i class="ri-more-2-fill"></i></button>
          <div class="cd-menu" id="moreMenu" role="menu">
            <button type="button" role="menuitem" onclick="cdCloseMenus();openModal('mProduct')"><i class="ri-shopping-bag-3-line"></i> Assign School Resource</button>
            <button type="button" role="menuitem" onclick="cdCloseMenus();openModal('mEvent')"><i class="ri-mic-2-line"></i> Assign Event</button>
            <button type="button" role="menuitem" onclick="cdCloseMenus();openModal('mMaterial')"><i class="ri-upload-cloud-2-line"></i> Add Material</button>
            <hr>
            <button type="button" role="menuitem" onclick="cdCloseMenus();openModal('mNotify')"><i class="ri-notification-3-line"></i> Send Notification</button>
            <button type="button" role="menuitem" onclick="cdCloseMenus();remindFees()"><i class="ri-mail-send-line"></i> Send Fee Reminder</button>
            <button type="button" role="menuitem" onclick="cdCloseMenus();openModal('mSendClassNotify')"><i class="ri-broadcast-line"></i> Send Class Details to Parents</button>
            <hr>
            <?php if ($canManageTeam): ?><button type="button" role="menuitem" onclick="cdCloseMenus();openTeam()"><i class="ri-team-line"></i> Manage Teaching Team</button><?php endif; ?>
            <a role="menuitem" href="<?= base_url('admin/calendar') ?>"><i class="ri-calendar-line"></i> Open Calendar</a>
            <a role="menuitem" href="<?= base_url('admin/classes/export/'.$cid) ?>"><i class="ri-download-2-line"></i> Export Student List</a>
            <?php if (count($students) === 0): ?><hr><form method="POST" action="<?= base_url('admin/classes/delete/'.$cid) ?>" style="margin:0;" onsubmit="return confirm('Delete this class permanently? This cannot be undone.')"><?= csrf_field() ?><button type="submit" role="menuitem" style="color:#dc2626;"><i class="ri-delete-bin-line"></i> Delete Class</button></form><?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <?php /* V5.9.616 — owner request: the ⋮ actions as visible buttons (desktop). Phones keep the ⋮ menu. */ ?>
    <div class="cd-acts" aria-label="Class actions">
      <button type="button" class="cd-btn" onclick="openModal('mProduct')" data-tour="class-resource"><i class="ri-shopping-bag-3-line"></i> Assign School Resource</button>
      <button type="button" class="cd-btn" onclick="openModal('mEvent')"><i class="ri-mic-2-line"></i> Assign Event</button>
      <button type="button" class="cd-btn" onclick="openModal('mMaterial')"><i class="ri-upload-cloud-2-line"></i> Add Material</button>
      <span class="cd-acts-sep" aria-hidden="true"></span>
      <button type="button" class="cd-btn" onclick="openModal('mNotify')"><i class="ri-notification-3-line"></i> Send Notification</button>
      <button type="button" class="cd-btn" onclick="remindFees()"><i class="ri-mail-send-line"></i> Send Fee Reminder</button>
      <button type="button" class="cd-btn" onclick="openModal('mSendClassNotify')"><i class="ri-broadcast-line"></i> Send Class Details to Parents</button>
      <span class="cd-acts-sep" aria-hidden="true"></span>
      <?php if ($canManageTeam): ?><button type="button" class="cd-btn" onclick="openTeam()"><i class="ri-team-line"></i> Manage Teaching Team</button><?php endif; ?>
      <a class="cd-btn" href="<?= base_url('admin/calendar') ?>"><i class="ri-calendar-line"></i> Open Calendar</a>
      <a class="cd-btn" href="<?= base_url('admin/classes/export/'.$cid) ?>"><i class="ri-download-2-line"></i> Export Student List</a>
      <?php if (count($students) === 0): /* V5.9.617 — an empty class can be deleted */ ?>
      <form method="POST" action="<?= base_url('admin/classes/delete/'.$cid) ?>" style="margin:0 0 0 auto;" onsubmit="return confirm('Delete this class permanently? This cannot be undone.')"><?= csrf_field() ?>
        <button type="submit" class="cd-btn cd-btn-del"><i class="ri-delete-bin-line"></i> Delete Class</button>
      </form>
      <?php endif; ?>
    </div>

    <div class="cd-meta">
      <?php if ($days): ?><span title="Class days"><i class="ri-calendar-2-line"></i><b><?= esc(implode(', ', array_map(fn ($d) => $dayName[$d] ?? ucfirst($d), array_values(array_intersect($allDays, $days))))) ?></b></span><?php endif; ?>
      <?php if ($timeStr): ?><span><i class="ri-time-line"></i><?= esc($timeStr) ?></span><?php endif; ?>
      <?php if (!empty($class['location_name'])): ?><span><i class="ri-map-pin-line"></i><?= esc($class['location_name']) ?></span><?php endif; ?>
      <?php if (!empty($class['start_date']) || !empty($class['end_date'])): ?><span><i class="ri-calendar-event-line"></i><?= $usDate($class['start_date'] ?? null) ?> – <?= $usDate($class['end_date'] ?? null) ?></span><?php endif; ?>
      <?php if (($term['phase'] ?? '') === 'running' && $term['pct'] !== null): ?>
        <span class="cd-term" title="<?= (int) $term['days_left'] ?> days to go">
          <span class="cd-term-bar" role="progressbar" aria-label="Term progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $term['pct'] ?>"><span style="width:<?= (int) $term['pct'] ?>%"></span></span>
          <b><?= (int) $term['pct'] ?>%</b> · <?= (int) $term['remaining'] ?> session<?= $term['remaining'] == 1 ? '' : 's' ?> left
        </span>
      <?php elseif (($term['phase'] ?? '') === 'upcoming'): ?>
        <span><i class="ri-hourglass-line"></i>Starts <b><?= $usDate($term['start']) ?></b></span>
      <?php elseif (($term['phase'] ?? '') === 'finished'): ?>
        <span><i class="ri-flag-line"></i>Term ended</span>
      <?php endif; ?>
      <?php if ($nextSess): ?>
        <span class="cd-next"><i class="ri-alarm-line"></i>Next: <b><?= $nextSess['today'] ? 'Today' : date('D, M j', strtotime($nextSess['date'])) ?></b><?= $nextSess['start'] ? ' · ' . date('g:i A', strtotime($nextSess['start'])) : '' ?></span>
      <?php endif; ?>
    </div>
  </section>

  <?php if (session()->getFlashdata('success')): ?>
    <div style="background:var(--bg-success);border:1px solid var(--border-default);border-radius:12px;padding:10px 14px;margin-bottom:12px;font-size:15px;color:var(--text-success);"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>

  <!-- ══════════ KPIs (compact) ══════════ -->
  <?php if ($inSetup): ?>
  <div class="cd-setup">
    <i class="ri-play-list-add-line"></i>
    <span><b>Semester setup</b> · <?= (int) $classSetup['reviewed'] ?>/<?= (int) $classSetup['total'] ?> classes reviewed. Invoices are created when every class is reviewed.</span>
    <a href="<?= base_url('admin/semesters/setup/' . (int) $class['semester_id']) ?>">Continue Review <i class="ri-arrow-right-line"></i></a>
  </div>
  <?php endif; ?>
  <div class="cd-kpis" data-tour="class-overview">
    <a class="cd-kpi cd-tone-blue" href="#classStudents" onclick="return kpiStudents()" title="Show the students in this class">
      <span class="cd-kpi-ic"><i class="ri-group-line"></i></span>
      <span class="cd-kpi-m"><span class="cd-kpi-v"><?= (int) $overview['total_students'] ?></span><span class="cd-kpi-l">Students</span>
      <span class="cd-kpi-s"><?= !empty($class['capacity']) ? 'of ' . (int) $class['capacity'] . ' seats' : 'Active enrollments' ?></span></span>
    </a>
    <button type="button" class="cd-kpi cd-tone-green" onclick="openAtt()" title="Mark or edit attendance for this class">
      <span class="cd-kpi-ic"><i class="ri-calendar-check-line"></i></span>
      <span class="cd-kpi-m"><span class="cd-kpi-v"><?= $overview['attendance_pct'] === null ? '—' : (int) $overview['attendance_pct'] . '%' ?></span><span class="cd-kpi-l">Attendance</span>
      <span class="cd-kpi-s"><?= (int) ($term['held'] ?? 0) ?> session<?= ($term['held'] ?? 0) == 1 ? '' : 's' ?> recorded</span></span>
    </button>
    <button type="button" class="cd-kpi cd-tone-royal" onclick="cdScrollTo('cdFees')" title="See the fee summary">
      <span class="cd-kpi-ic"><i class="ri-hand-coin-line"></i></span>
      <span class="cd-kpi-m"><span class="cd-kpi-v"><?= $money($fees['collected'] ?? 0) ?></span><span class="cd-kpi-l">Collected</span>
      <span class="cd-kpi-s"><?= ($fees['pct'] ?? null) === null ? 'Nothing billed yet' : $fees['pct'] . '% of ' . $money($fees['billed']) ?></span></span>
    </button>
    <button type="button" class="cd-kpi cd-tone-red" onclick="kpiFeesDue()" title="Show students with fees due">
      <span class="cd-kpi-ic"><i class="ri-wallet-3-line"></i></span>
      <span class="cd-kpi-m"><span class="cd-kpi-v" style="<?= $overview['pending_fees'] > 0 ? '' : 'color:var(--text-primary)' ?>"><?= $money($overview['pending_fees']) ?></span><span class="cd-kpi-l">Due</span>
      <span class="cd-kpi-s"><?= $dueCount ? $dueCount . ' student' . ($dueCount === 1 ? '' : 's') . ' owe' . ($dueCount === 1 ? 's' : '') : ($unbilled ? $unbilled . ' not billed yet' : 'All paid') ?></span></span>
    </button>
    <button type="button" class="cd-kpi cd-tone-slate" onclick="openModal('mProduct')" title="Assign a school resource to students in this class">
      <span class="cd-kpi-ic"><i class="ri-shopping-bag-3-line"></i></span>
      <span class="cd-kpi-m"><span class="cd-kpi-v"><?= (int) $overview['assigned_products'] ?></span><span class="cd-kpi-l">Resources</span>
      <span class="cd-kpi-s">Tap to assign</span></span>
    </button>
    <button type="button" class="cd-kpi cd-tone-violet" onclick="openModal('mEvent')" title="Assign an event to students in this class">
      <span class="cd-kpi-ic"><i class="ri-mic-2-line"></i></span>
      <span class="cd-kpi-m"><span class="cd-kpi-v"><?= (int) $overview['upcoming_events'] ?></span><span class="cd-kpi-l">Upcoming Events</span>
      <span class="cd-kpi-s">Tap to assign</span></span>
    </button>
  </div>

  <div class="cd-grid">
    <!-- ══════════ MAIN ══════════ -->
    <div class="cd-col">
      <!-- Selection bar -->
      <div class="selbar" id="selbar" style="margin-bottom:0;">
        <span><b id="selCount">0</b> selected</span>
        <button onclick="openModal('mProduct')"><i class="ri-shopping-bag-3-line"></i> Assign School Resource</button>
        <button onclick="openModal('mEvent')"><i class="ri-mic-2-line"></i> Assign Event</button>
        <button onclick="openModal('mNotify')"><i class="ri-notification-3-line"></i> Notify</button>
        <button onclick="remindFees()"><i class="ri-mail-send-line"></i> Remind Fees</button>
        <button onclick="clearSel()" style="margin-left:auto;"><i class="ri-close-line"></i> Clear</button>
      </div>

      <div class="ds-card" id="classStudents">
        <div class="ds-card-hd">
          <h2 class="card-hd-title"><i class="ri-user-heart-line" style="color:#0284c7;"></i> Students <span class="cd-pill cd-tone-blue"><?= count($students) ?></span></h2>
          <a href="<?= base_url('admin/enrollments/create?class_id='.$cid) ?>" class="cd-btn" style="padding:7px 13px;"><i class="ri-user-add-line"></i> Enroll Student</a>
        </div>
        <div class="kpi-filter" id="kpiFilter" hidden><i class="ri-wallet-3-line"></i> Showing only students with fees due <button type="button" onclick="kpiClearFilter()">Show all</button></div>
        <?php if(empty($students)): ?>
          <div style="padding:34px;text-align:center;color:#000;font-size:15px;"><i class="ri-user-heart-line" style="font-size:30px;display:block;margin-bottom:8px;"></i>No students enrolled yet.</div>
        <?php else: ?>
        <div class="ds-tbl stu-desktop">
          <table class="stu">
            <thead>
              <tr>
                <th style="width:34px;"><input type="checkbox" id="checkAll" onclick="toggleAll(this)"></th>
                <th>Student</th>
                <!-- <th>Attendance</th> -->
                <th>Fee Status</th><th>Discount</th><th title="School resources · events">Extras</th><th style="text-align:right;">Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach($students as $s):
              $pct = $s['att_pct'];
              $pctColor = $pct===null?'#000':($pct>=75?'#059669':($pct>=50?'#d97706':'#ef4444'));
            ?>
              <tr data-sid="<?= $s['student_id'] ?>" data-due="<?= $s['fee_due']>0 ? '1' : '0' ?>">
                <td><input type="checkbox" class="stu-check" value="<?= $s['student_id'] ?>" onclick="refreshSel()"></td>
                <td>
                  <div style="display:flex;align-items:center;gap:10px;">
                    <div class="stu-av">
                      <?php $av=$s['avatar']??''; if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" width="34" height="34" style="object-fit:cover;" alt=""><?php else: ?><?= strtoupper(substr($s['student_name'],0,1)) ?><?php endif; ?>
                    </div>
                    <div style="min-width:0;">
                      <div style="font-weight:700;white-space:nowrap;"><?= esc($s['student_name']) ?> <span class="ds-badge-<?= $s['enrollment_status'] ?>" style="margin-left:2px;"><?= ucfirst($s['enrollment_status']) ?></span></div>
                      <div style="font-size:13px;color:#000;"><?= esc($s['uid'] ?: ($s['student_login_id'] ?? '')) ?></div>
                      <?php $sMeta = student_meta($s['dob'] ?? null, $s['grade_level'] ?? null); ?>
                      <?php if($sMeta !== ''): ?><div style="font-size:12.5px;color:#000;"><?= esc($sMeta) ?></div><?php endif; ?>
                    </div>
                  </div>
                </td>
                <!-- <td>
                  <?php if($pct===null): ?><span style="color:#b6bccb;font-size:14px;">No data</span>
                  <?php else: ?>
                    <span class="pct-bar"><span style="width:<?= $pct ?>%;background:<?= $pctColor ?>;"></span></span>
                    <span style="font-weight:800;color:<?= $pctColor ?>;font-size:14.5px;margin-left:6px;"><?= $pct ?>%</span>
                    <div style="font-size:12.5px;color:#000;"><?= $s['att_present'] ?>/<?= $s['att_total'] ?> sessions</div>
                  <?php endif; ?>
                </td> -->
                <td>
                  <?php if($s['fee_due']>0): ?>
                    <span class="mini-pill" style="background:#fee2e2;color:#b91c1c;"><?= $money($s['fee_due']) ?> due</span>
                  <?php elseif(!empty($s['billing_pending'])): ?>
                    <span class="mini-pill" style="background:#f1f5f9;color:#000;" title="<?= esc($pendingTip, 'attr') ?>">Billing Pending</span>
                  <?php else: ?>
                    <span class="mini-pill" style="background:#d1fae5;color:#065f46;">Paid</span>
                  <?php endif; ?>
                </td>
                <?php $dPct = (float) ($s['discount'] ?? 0); $dType = \App\Libraries\EnrollmentDiscount::type($s['discount_type'] ?? null); $dLbl = \App\Libraries\EnrollmentDiscount::label($dPct, $dType); ?>
                <td>
                  <button type="button" class="disc-chip<?= $dPct > 0 ? ' has-disc' : '' ?>"
                          title="<?= $dPct > 0 ? 'Change this student\'s discount' : 'Add a discount for this student' ?>"
                          onclick="openDiscount(<?= (int) $s['enrollment_id'] ?>, <?= esc(json_encode($s['student_name']), 'attr') ?>, <?= esc(json_encode($dPct), 'attr') ?>, <?= esc(json_encode($dType), 'attr') ?>)">
                    <?php if ($dPct > 0): ?><i class="<?= $dType === 'amount' ? 'ri-money-dollar-circle-line' : 'ri-percent-line' ?>"></i> <?= esc($dLbl) ?> off <i class="ri-pencil-line disc-edit"></i><?php else: ?><i class="ri-add-line"></i> Add<?php endif; ?>
                  </button>
                </td>
                <td style="white-space:nowrap;"><span class="cnt-pill" title="School resources"><i class="ri-shopping-bag-3-line"></i> <?= (int)$s['product_count'] ?></span> <span class="cnt-pill" style="background:#f1f5f9;color:#334155;" title="Events"><i class="ri-mic-2-line"></i> <?= (int)$s['event_count'] ?></span></td>
                <td>
                  <div style="display:flex;gap:5px;justify-content:flex-end;">
                    <a class="rowact" href="<?= base_url('admin/students/view/'.$s['student_id']) ?>" title="Open the full student profile (Student 360°)"><i class="ri-eye-line"></i></a>
                    
                    <button class="rowact" style="color:#dc2626;" title="Remove student from this class" onclick='removeStudent(<?= (int)$s['enrollment_id'] ?>, <?= json_encode($s['student_name']) ?>)'><i class="ri-delete-bin-line"></i></button>
                    <button class="rowact stu-menu-btn" title="More actions" onclick="toggleStuMenu(event,<?= (int)$s['enrollment_id'] ?>)"><i class="ri-more-2-fill"></i></button>
                    <div class="stu-menu" id="stumenu-<?= (int)$s['enrollment_id'] ?>">
                      <button class="stu-menu-item" onclick="closeStuMenu();assignOne(<?= $s['student_id'] ?>)"><i class="ri-shopping-bag-3-line"></i> School Resource</button>
                      <button class="stu-menu-item" onclick="closeStuMenu();remindOne(<?= $s['student_id'] ?>)"><i class="ri-mail-send-line"></i> Remind</button>
                      <button class="stu-menu-item" onclick="closeStuMenu();openDiscount(<?= (int) $s['enrollment_id'] ?>, <?= esc(json_encode($s['student_name']), 'attr') ?>, <?= esc(json_encode((float) ($s['discount'] ?? 0)), 'attr') ?>, <?= esc(json_encode(\App\Libraries\EnrollmentDiscount::type($s['discount_type'] ?? null)), 'attr') ?>)"><i class="ri-percent-line"></i> Discount</button>
                      <button class="stu-menu-item" onclick='closeStuMenu();resetStudentFee(<?= (int)$s['enrollment_id'] ?>, <?= json_encode($s['student_name']) ?>)'><i class="ri-refresh-line"></i> Reset Fee</button>
                    </div>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- ── Mobile student cards (V1.2.006) — shown under 768px only ── -->
        <div class="stu-mobile">
          <?php
          // V5.5.001 — the class hub lists only THIS class's students on mobile, the same
          // set as the desktop table. (It used to list every student in the school with
          // Enroll buttons; enrolling now goes through the "Enroll Student" button.)
          $roster = array_values(array_filter($roster, static function ($r) { return ! empty($r['is_enrolled']); }));
          // V5.5.003 — the mobile roster query has no discount column; take it from the
          // desktop rows (same enrollments) so both views show the same number.
          $discByEnr  = array_column($students, 'discount', 'enrollment_id');
          $dTypeByEnr = array_column($students, 'discount_type', 'enrollment_id');
          foreach ($roster as &$rr) {
              $rr['discount']      = (float) ($discByEnr[$rr['enrollment_id']] ?? 0);
              $rr['discount_type'] = $dTypeByEnr[$rr['enrollment_id']] ?? 'percent';
          }
          unset($rr);
          ?>
          <div class="stucard-filters">
            <div class="stucard-search">
              <i class="ri-search-line"></i>
              <label class="visually-hidden" for="stuSearch">Search students</label>
              <input type="search" id="stuSearch" placeholder="Search name or ID&hellip;" autocomplete="off">
            </div>
            <select id="stuStatus" aria-label="Filter by status">
              <option value="">Any status</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>

          <div class="stucard-list" id="stuCards">
            <?php foreach ($roster as $r): ?>
              <?= view('admin/classes/_student_card', ['s' => $r, 'cid' => $cid, 'showDiscount' => true]) ?>
            <?php endforeach; ?>
          </div>

          <p class="stucard-none" id="stuNone" hidden>No students match these filters.</p>
        </div>

        <!-- Enrolment confirmation -->
        <div class="stucard-modal" id="enrollModal" hidden>
          <div class="stucard-modal-bd" role="dialog" aria-modal="true" aria-labelledby="enrollModalTitle">
            <h3 id="enrollModalTitle">Enroll student</h3>
            <p>Enroll <strong id="enrollWho"></strong> into <strong><?= esc($class['name']) ?></strong>?</p>
            <div class="stucard-modal-act">
              <button type="button" class="ds-btn ds-btn-light" data-enroll-cancel>Cancel</button>
              <button type="button" class="ds-btn ds-btn-primary" data-enroll-confirm>Enroll</button>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- ══════════ Activity ══════════ -->
      <?php
        $acts   = $dash['activity'];
        $gCount = array_count_values(array_column($acts, 'group'));
        $today  = date('Y-m-d'); $yday = date('Y-m-d', strtotime('-1 day'));
      ?>
      <div class="ds-card" id="cdActivity">
        <div class="ds-card-hd">
          <h2 class="card-hd-title"><i class="ri-pulse-line" style="color:#1d4ed8;"></i> Class Activity</h2>
          <span style="font-size:13.5px;color:var(--text-secondary);font-weight:700;">Latest <?= count($acts) ?></span>
        </div>
        <?php if (!$acts): ?>
          <div class="cd-empty"><i class="ri-pulse-line"></i>Nothing has happened in this class yet. Enrollments, attendance, payments and messages will show up here.</div>
        <?php else: ?>
          <div class="cd-chips" role="toolbar" aria-label="Filter activity">
            <button type="button" class="cd-chip" data-g="" aria-pressed="true">All <small><?= count($acts) ?></small></button>
            <?php foreach (\App\Services\ClassDashboardService::GROUPS as $gk => $gl): if (empty($gCount[$gk])) continue; ?>
              <button type="button" class="cd-chip" data-g="<?= $gk ?>" aria-pressed="false"><?= esc($gl) ?> <small><?= (int) $gCount[$gk] ?></small></button>
            <?php endforeach; ?>
          </div>
          <ul class="cd-feed" id="cdFeed">
            <?php $lastDay = null; foreach ($acts as $a):
              $day = substr((string) $a['at'], 0, 10);
              if ($day !== $lastDay): $lastDay = $day; ?>
                <li class="cd-day" data-day="<?= esc($day, 'attr') ?>"><?= $day === $today ? 'Today' : ($day === $yday ? 'Yesterday' : date('D, M j, Y', strtotime($day))) ?></li>
              <?php endif;
              $hasTime = substr((string) $a['at'], 11, 8) !== '00:00:00'; ?>
              <li class="cd-act" data-g="<?= esc($a['group'], 'attr') ?>" data-day="<?= esc($day, 'attr') ?>">
                <span class="cd-act-ic cd-tone-<?= esc($a['tone'], 'attr') ?>"><i class="<?= esc($a['icon'], 'attr') ?>"></i></span>
                <div class="cd-act-m">
                  <div class="cd-act-t"><?= esc($a['title']) ?></div>
                  <?php if ($a['body'] !== '' || $a['actor'] !== ''): ?>
                    <div class="cd-act-b"><?= esc($a['body']) ?><?= ($a['body'] !== '' && $a['actor'] !== '') ? ' · ' : '' ?><?= $a['actor'] !== '' ? 'by ' . esc($a['actor']) : '' ?></div>
                  <?php endif; ?>
                </div>
                <?php if ($hasTime): ?><time class="cd-act-at" datetime="<?= esc(str_replace(' ', 'T', (string) $a['at']), 'attr') ?>"><?= date('g:i A', strtotime($a['at'])) ?></time><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
          <button type="button" class="cd-more" id="cdMore" hidden>Show more activity</button>
        <?php endif; ?>
      </div>
    </div>

    <!-- ══════════ SIDE ══════════ -->
    <div class="cd-side">
      <!-- Teaching team -->
      <div class="ds-card" id="cdTeam">
        <div class="ds-card-hd">
          <h2 class="card-hd-title"><i class="ri-team-line" style="color:#1e3a8a;"></i> Teaching Team</h2>
          <?php if ($canManageTeam): ?><button type="button" class="cd-link" onclick="openTeam()"><i class="ri-settings-3-line"></i> Manage</button><?php endif; ?>
        </div>
        <?php if (!$team): ?>
          <div class="cd-empty"><i class="ri-user-star-line"></i>No teacher assigned yet.
            <?php if ($canManageTeam): ?><div style="margin-top:10px;"><button type="button" class="cd-btn cd-btn-primary" onclick="openTeam()"><i class="ri-user-add-line"></i> Assign teachers</button></div><?php endif; ?>
          </div>
        <?php else: ?>
          <ul class="cd-team">
            <?php foreach ($team as $t):
              $tone = ['lead' => 'violet', 'teacher' => 'blue', 'assistant' => 'slate'][$t['role']] ?? 'gray';
              $av   = $t['avatar'] ?? ''; ?>
              <li class="cd-member">
                <span class="cd-av cd-tone-<?= $tone ?>"><?php if ($av && file_exists(FCPATH . $av)): ?><img src="<?= base_url($av) ?>" alt=""><?php else: ?><?= esc($initials((string) $t['name'])) ?><?php endif; ?></span>
                <div style="min-width:0;flex:1;">
                  <div class="cd-member-n"><?= esc($t['name']) ?></div>
                  <div class="cd-member-s"><?php if (!empty($t['email'])): ?><a href="mailto:<?= esc($t['email'], 'attr') ?>"><?= esc($t['email']) ?></a><?php else: ?><?= esc($t['designation'] ?? '') ?><?php endif; ?></div>
                </div>
                <span class="cd-pill cd-tone-<?= $tone ?> cd-role"><?= esc($t['role_label']) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
          <p class="cd-team-note"><i class="ri-eye-line"></i> Everyone on the team sees this class in their teacher portal.</p>
        <?php endif; ?>
      </div>

      <!-- Upcoming sessions -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <h2 class="card-hd-title"><i class="ri-calendar-schedule-line" style="color:#059669;"></i> Upcoming Sessions</h2>
          <a class="cd-link" href="<?= base_url('admin/calendar') ?>">Calendar <i class="ri-arrow-right-s-line"></i></a>
        </div>
        <?php if (!$dash['upcoming']): ?>
          <div class="cd-empty"><i class="ri-calendar-line"></i><?= ($term['phase'] ?? '') === 'finished' ? 'This term has ended.' : 'No upcoming sessions scheduled.' ?></div>
        <?php else: ?>
          <ul class="cd-sess">
            <?php foreach ($dash['upcoming'] as $u): $ts = strtotime($u['date']); ?>
              <li class="<?= $u['today'] ? 'is-today' : '' ?> <?= $u['state'] === 'cancelled' ? 'is-cancelled' : '' ?>">
                <span class="cd-date"><small><?= date('M', $ts) ?></small><b><?= date('j', $ts) ?></b></span>
                <div style="min-width:0;flex:1;">
                  <div class="cd-sess-t"><?= $u['today'] ? 'Today' : date('l', $ts) ?><?= $u['start'] ? ' · ' . date('g:i A', strtotime($u['start'])) : '' ?></div>
                  <div class="cd-sess-n"><?= $u['note'] !== '' ? esc($u['note']) : esc($class['location_name'] ?? '') ?></div>
                </div>
                <?php if ($u['state'] === 'cancelled'): ?><span class="cd-pill cd-tone-red">Cancelled</span>
                <?php elseif ($u['state'] === 'moved'): ?><span class="cd-pill cd-tone-amber">Moved</span>
                <?php elseif ($u['today']): ?><span class="cd-pill cd-tone-green">Today</span><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <!-- Attendance trend -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <h2 class="card-hd-title"><i class="ri-bar-chart-2-line" style="color:#059669;"></i> Attendance</h2>
          <button type="button" class="cd-link" onclick="openAtt()">Mark <i class="ri-arrow-right-s-line"></i></button>
        </div>
        <div class="card-body">
          <?php if (!$dash['attendance']): ?>
            <div class="cd-empty" style="padding:8px 0;"><i class="ri-calendar-check-line"></i>No attendance recorded yet.</div>
          <?php else: ?>
            <div style="font-size:13.5px;font-weight:700;color:var(--text-secondary);margin-bottom:4px;">Attendance per session · last <?= count($dash['attendance']) ?></div>
            <div class="cd-bars" role="img" aria-label="Attendance for the last <?= count($dash['attendance']) ?> sessions">
              <?php foreach ($dash['attendance'] as $s):
                $tone = $s['pct'] === null ? 'green' : ($s['pct'] >= 75 ? 'green' : ($s['pct'] >= 50 ? 'amber' : 'red')); ?>
                <div class="cd-bar cd-tone-<?= $tone ?>" role="button" tabindex="0" style="cursor:pointer" onclick="openAtt('<?= esc($s['d'], 'js') ?>')" onkeydown="if(event.key==='Enter')openAtt('<?= esc($s['d'], 'js') ?>')" title="<?= esc(date('D, M j', strtotime($s['d'])) . ': ' . $s['present'] . ' of ' . $s['total'] . ' attended', 'attr') ?>">
                  <span class="cd-bar-v"><?= $s['pct'] === null ? '—' : (int) $s['pct'] . '%' ?></span>
                  <span class="cd-bar-col" style="height:<?= max(4, (int) round($s['pct'] * 0.78)) ?>px"></span>
                  <span class="cd-bar-d"><?= date('M j', strtotime($s['d'])) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if ($missingAtt > 0 && ($term['phase'] ?? '') !== 'upcoming'): ?>
            <div class="cd-warn"><i class="ri-error-warning-line"></i><span><?= $missingAtt ?> past session<?= $missingAtt === 1 ? '' : 's' ?> ha<?= $missingAtt === 1 ? 's' : 've' ?> no attendance recorded (<?= (int) $term['held'] ?> of <?= (int) $term['due'] ?>). <a href="#" onclick="openAtt('missing');return false;">Mark the missing sessions</a></span></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Fees -->
      <div class="ds-card" id="cdFees" style="scroll-margin-top:90px;">
        <div class="ds-card-hd">
          <h2 class="card-hd-title"><i class="ri-money-dollar-circle-line" style="color:#b45309;"></i> Fees</h2>
          <?php if ($dueCount): ?><button type="button" class="cd-link" onclick="kpiFeesDue()">Who owes <i class="ri-arrow-right-s-line"></i></button><?php endif; ?>
        </div>
        <div class="card-body">
          <div class="cd-fee-top">
            <div class="cd-fee-box"><b><?= $money($class['class_fee']) ?></b><span>Class Fee</span></div>
            <div class="cd-fee-box"><b style="color:#475569;"><?= $money($class['cc_fee']) ?></b><span>CC Fee</span></div>
          </div>
          <?php if (($fees['pct'] ?? null) !== null): ?>
            <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:800;"><span>Collected</span><span><?= (int) $fees['pct'] ?>%</span></div>
            <div class="cd-prog" role="progressbar" aria-label="Fees collected" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $fees['pct'] ?>"><span style="width:<?= (int) $fees['pct'] ?>%"></span></div>
          <?php endif; ?>
          <ul class="cd-rows">
            <li><span>Billed</span><b><?= $money2($fees['billed'] ?? 0) ?></b></li>
            <li><span>Collected</span><b style="color:#059669;"><?= $money2($fees['collected'] ?? 0) ?></b></li>
            <li><span>Outstanding</span><b style="color:<?= ($fees['outstanding'] ?? 0) > 0 ? '#dc2626' : 'inherit' ?>;"><?= $money2($fees['outstanding'] ?? 0) ?></b></li>
            <?php if (($fees['overdue'] ?? 0) > 0): ?><li><span>Overdue</span><b style="color:#dc2626;"><?= $money2($fees['overdue']) ?></b></li><?php endif; ?>
            <?php if (($fees['awaiting'] ?? 0) > 0): ?><li><span>Payments awaiting approval</span><b style="color:#b45309;"><?= (int) $fees['awaiting'] ?></b></li><?php endif; ?>
            <?php if (!empty($class['fee_due_date'])): ?><li><span>Due by</span><b><?= $usDate($class['fee_due_date']) ?></b></li><?php endif; ?>
          </ul>
        </div>
      </div>

      <!-- Class Materials -->
      <?php
        $matGroups = ['documents'=>['Documents','ri-file-text-line','blue'],'audio'=>['Audio','ri-music-2-line','royal'],'video'=>['Video Lessons','ri-movie-2-line','violet'],'assignments'=>['Practice / Assignments','ri-sticky-note-line','amber']];
        $matSize = fn($b) => $b>=1048576 ? round($b/1048576,1).' MB' : ($b>0 ? max(1,round($b/1024)).' KB' : 'link');
      ?>
      <div class="ds-card">
        <div class="ds-card-hd">
          <h2 class="card-hd-title"><i class="ri-folder-3-line" style="color:#0284c7;"></i> Materials <span class="cd-pill cd-tone-blue"><?= (int) $materials['total'] ?></span></h2>
          <button type="button" class="cd-link" onclick="openModal('mMaterial')"><i class="ri-upload-cloud-2-line"></i> Add</button>
        </div>
        <?php if ((int) $materials['total'] === 0): ?>
          <div class="cd-empty"><i class="ri-folder-open-line"></i>No materials yet — add documents, audio, video or practice notes for students.</div>
        <?php else: foreach ($matGroups as $gk => $gd): if (empty($materials[$gk])) continue; [$glabel, $gicon, $gtone] = $gd; ?>
          <div style="padding:9px 18px 4px;font-size:12px;font-weight:900;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;"><?= $glabel ?> (<?= count($materials[$gk]) ?>)</div>
          <?php foreach ($materials[$gk] as $m): ?>
            <div class="cd-mat">
              <span class="cd-mat-ic cd-tone-<?= $gtone ?>"><i class="<?= $m['external'] ? 'ri-link' : $gicon ?>"></i></span>
              <div style="flex:1;min-width:0;"><div style="font-size:15px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($m['title']) ?></div><div style="font-size:13px;color:var(--text-secondary);"><?= $m['external'] ? 'External link' : strtoupper(pathinfo($m['file_url'], PATHINFO_EXTENSION)) . ' · ' . $matSize($m['file_size']) ?> · <?= date('M j, Y', strtotime($m['created_at'])) ?></div></div>
              <a href="<?= $m['external'] ? esc($m['file_url']) : base_url($m['file_url']) ?>" target="_blank" rel="noopener" class="rowact" title="Open"><i class="ri-external-link-line"></i></a>
              <form method="POST" action="<?= base_url('admin/classes/material/delete/'.$cid.'/'.$m['id']) ?>" onsubmit="return confirm('Remove this material?');" style="margin:0;"><?= csrf_field() ?><button class="rowact" style="color:var(--color-danger);" title="Delete"><i class="ri-delete-bin-line"></i></button></form>
            </div>
          <?php endforeach; ?>
        <?php endforeach; endif; ?>
      </div>

      <!-- Session Timeline (M006) -->
      <div class="ds-card" data-tour="class-timeline">
        <div class="ds-card-hd"><h2 class="card-hd-title"><i class="ri-time-line" style="color:#0369a1;"></i> Session Lookup</h2></div>
        <div class="card-body" style="padding:14px 16px;">
          <div style="display:flex;gap:8px;align-items:center;margin-bottom:10px;">
            <label class="visually-hidden" for="tl360Date">Session date</label>
            <input type="date" id="tl360Date" value="<?= date('Y-m-d') ?>"
              style="padding:7px 10px;border:1px solid var(--border-field);border-radius:9px;font-size:14.5px;font-family:inherit;background:var(--bg-field);color:var(--text-primary);flex:1;min-width:0;">
            <button type="button" class="cd-btn" style="padding:7px 13px;" onclick="load360Timeline()">Show</button>
          </div>
          <div id="tl360Body" style="font-size:14.5px;color:var(--text-secondary);">Pick a date to see what changed for that session.</div>
        </div>
      </div>
    </div>
  </div>

<script>
(function(){
  const BASE = <?= json_encode(rtrim(base_url('admin/calendar'), '/')) ?>;
  const CLS_ID = <?= (int) $cid ?>;
  const esc = s => String(s==null?'':s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));

  window.load360Timeline = async function() {
    const date = document.getElementById('tl360Date').value;
    const b = document.getElementById('tl360Body');
    if (!date) { b.textContent = 'Pick a date.'; return; }
    b.innerHTML = '<div style="color:var(--text-secondary);">Loading…</div>';
    let d;
    try { d = await fetch(BASE + '/session-timeline/' + CLS_ID + '?date=' + date, {headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()); }
    catch(e) { b.innerHTML = '<div style="color:var(--color-danger);">Could not load this session. Try again.</div>'; return; }
    if (!d.ok || !d.timeline.length) { b.innerHTML = '<div style="color:var(--text-secondary);">Nothing recorded for this date.</div>'; return; }
    b.innerHTML = d.timeline.map(ev => {
      const timeStr = ev.date ? String(ev.date).slice(5,16).replace('T',' ') : '';
      return `<div style="display:flex;gap:9px;padding:7px 0;border-bottom:1px solid var(--border-subtle);">
        <div style="width:26px;height:26px;border-radius:50%;background:${ev.color}22;color:${ev.color};display:flex;align-items:center;justify-content:center;font-size:14px;flex:0 0 auto;">
          <i class="${esc(ev.icon)}"></i></div>
        <div style="flex:1;min-width:0;">
          <div style="font-size:14.5px;font-weight:700;color:var(--text-primary);">${esc(ev.title)}</div>
          ${ev.body ? `<div style="font-size:13.5px;color:var(--text-secondary);margin-top:1px;">${esc(ev.body)}</div>` : ''}
          ${ev.meta ? `<div style="font-size:12.5px;color:var(--text-faint);margin-top:1px;">${ev.meta}</div>` : ''}
        </div>
        ${timeStr ? `<div style="font-size:12px;color:var(--text-secondary);font-weight:700;white-space:nowrap;">${esc(timeStr)}</div>` : ''}
      </div>`;
    }).join('');
  };
})();
</script>
</div>

<!-- Teaching team (V5.7.000) -->
<?php if ($canManageTeam): $onTeam = array_map('intval', array_column($team, 'user_id')); ?>
<div class="mk" id="mTeam">
  <div class="mk-box" role="dialog" aria-modal="true" aria-labelledby="mTeamTitle">
    <div class="mk-hd"><h3 id="mTeamTitle"><i class="ri-team-line" style="color:#1e3a8a;"></i> Teaching Team</h3><button type="button" class="rowact" onclick="closeModal('mTeam')" aria-label="Close"><i class="ri-close-line"></i></button></div>
    <div class="mk-bd">
      <p style="margin:0 0 12px;font-size:15px;color:var(--text-body);">Choose everyone who teaches <strong><?= esc($class['name']) ?></strong>. Each person sees this class in their teacher portal.</p>
      <?php if (!$staffList): ?>
        <div class="note-box">No active teachers yet. Add them on the <a href="<?= base_url('admin/teachers') ?>">Teachers</a> page first.</div>
      <?php else: ?>
        <div class="fld tm-search"><label for="tmSearch">Find a person</label><input type="search" id="tmSearch" placeholder="Type a name…" autocomplete="off"></div>
        <div class="tm-list" id="tmList">
          <?php foreach ($staffList as $p):
            $tone = ['lead' => 'violet', 'teacher' => 'blue', 'assistant' => 'slate'][$p['class_role']] ?? 'gray'; ?>
            <label class="tm-row" data-name="<?= esc(mb_strtolower($p['name']), 'attr') ?>">
              <input type="checkbox" class="tm-cb" value="<?= (int) $p['id'] ?>" <?= in_array((int) $p['id'], $onTeam, true) ? 'checked' : '' ?>>
              <span class="cd-av cd-tone-<?= $tone ?>"><?= esc($initials((string) $p['name'])) ?></span>
              <span class="tm-row-n"><?= esc($p['name']) ?></span>
              <span class="cd-pill cd-tone-<?= $tone ?>"><?= esc($p['role_label']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="note-box" style="margin-top:12px;"><i class="ri-information-line"></i> The role comes from each person's staff record on the <a href="<?= base_url('admin/teachers') ?>">Teachers</a> page. A class has one Class Lead — if you pick more than one, the first keeps the title and the others are saved as Assistant Teacher.</div>
      <?php endif; ?>
    </div>
    <div class="mk-ft">
      <button type="button" class="btn-ghost" onclick="closeModal('mTeam')">Cancel</button>
      <?php if ($staffList): ?><button type="button" class="btn-solid" id="tmSubmit" onclick="saveTeam()"><i class="ri-save-line"></i> Save Team</button><?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Add Material -->
<div class="mk" id="mMaterial">
  <div class="mk-box">
    <div class="mk-hd"><h3><i class="ri-upload-cloud-2-line" style="color:#0284c7;"></i> Add Class Material</h3><button class="rowact" onclick="closeModal('mMaterial')"><i class="ri-close-line"></i></button></div>
    <form method="POST" action="<?= base_url('admin/classes/material/add/'.$cid) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="mk-bd">
        <div class="fld"><label>Title</label><input type="text" name="title" placeholder="e.g. Week 1 Adavu notation"></div>
        <div class="fld"><label>Type</label>
          <select name="file_type"><option value="">Auto-detect</option><option value="document">Document</option><option value="audio">Audio</option><option value="video">Video</option><option value="image">Image</option><option value="other">Practice / Note</option></select>
        </div>
        <div class="fld"><label>Upload file</label><input type="file" name="file"></div>
        <div style="text-align:center;font-size:13px;color:#000;margin:4px 0 10px;">— or attach a link —</div>
        <div class="fld"><label>External link (e.g. YouTube / Vimeo video lesson)</label><input type="url" name="file_url" placeholder="https://…"></div>
        <div class="note-box"><i class="ri-information-line"></i> Students enrolled in this class will be notified and can view it in their Class 360°.</div>
      </div>
      <div class="mk-ft"><button type="button" class="btn-ghost" onclick="closeModal('mMaterial')">Cancel</button><button type="submit" class="btn-solid">Add Material</button></div>
    </form>
  </div>
</div>

<!-- ══════════ MODALS ══════════ -->
<?php $tgtRadios = function (string $name) { ?>
  <div class="fld"><label>Apply to</label>
    <div class="tgt">
      <label><input type="radio" name="<?= $name ?>" value="all" checked><span>All students</span></label>
      <label><input type="radio" name="<?= $name ?>" value="selected"><span>Selected (<span class="selN">0</span>)</span></label>
    </div>
  </div>
<?php }; ?>

<!-- Assign Product -->
<div class="mk" id="mProduct">
  <div class="mk-box">
    <div class="mk-hd"><h3><i class="ri-shopping-bag-3-line" style="color:#0369a1;"></i> Assign School Resource</h3><button class="rowact" onclick="closeModal('mProduct')"><i class="ri-close-line"></i></button></div>
    <div class="mk-bd">
      <?php if(empty($products)): ?>
        <div class="note-box">No active school resources. Add school resources in <a href="<?= base_url('admin/products') ?>">School Resources</a> first.</div>
      <?php else: ?>
      <div class="fld"><label>School Resource</label>
        <select id="apProduct" onchange="apSync()">
          <option value="">Select a school resource…</option>
          <?php foreach($products as $p): ?>
            <option value="<?= $p['id'] ?>" data-kind="<?= esc($p['kind']) ?>" data-name="<?= esc($p['name']) ?>" data-price="<?= (float)$p['price'] ?>" data-rental="<?= (float)($p['rental_fee']??0) ?>" data-deposit="<?= (float)($p['security_deposit']??0) ?>">
              <?= esc($p['name']) ?> · <?= $p['kind']==='rental'?'Rental':($p['kind']==='both'?'Buy/Rent':'Purchase') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="fld" id="apBothWrap" style="display:none;"><label>Assign as</label>
        <div class="tgt">
          <label><input type="radio" name="issue_as" value="purchase" checked onchange="apSync()"><span>Purchase</span></label>
          <label><input type="radio" name="issue_as" value="rental" onchange="apSync()"><span>Rental</span></label>
        </div>
      </div>
      <div style="display:flex;gap:10px;">
        <div class="fld" style="flex:1;"><label>Quantity</label><input type="number" id="apQty" value="1" min="1"></div>
        <div class="fld" style="flex:1;display:none;" id="apReturnWrap"><label>Return Date</label><input type="date" id="apReturn" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"></div>
      </div>
      <?php $tgtRadios('ap_target'); ?>
      <div class="note-box" id="apPreview">Select a school resource to see what students will receive.</div>
      <?php endif; ?>
    </div>
    <div class="mk-ft">
      <button class="btn-ghost" onclick="closeModal('mProduct')">Cancel</button>
      <?php if(!empty($products)): ?><button class="btn-solid" id="apSubmit" onclick="submitProduct()">Assign &amp; Notify</button><?php endif; ?>
    </div>
  </div>
</div>

<!-- Assign Event -->
<div class="mk" id="mEvent">
  <div class="mk-box">
    <div class="mk-hd"><h3><i class="ri-mic-2-line" style="color:#475569;"></i> Assign to Event</h3><button class="rowact" onclick="closeModal('mEvent')"><i class="ri-close-line"></i></button></div>
    <div class="mk-bd">
      <?php if(empty($events)): ?>
        <div class="note-box">No upcoming events. Create one in <a href="<?= base_url('admin/school-events') ?>">Events</a> first.</div>
      <?php else: ?>
      <div class="fld"><label>Event</label>
        <select id="aeEvent">
          <option value="">Select an event…</option>
          <?php foreach($events as $e): ?>
            <option value="<?= $e['id'] ?>"><?= esc($e['name']) ?> · <?= ucfirst($e['type']) ?> · <?= date('d M Y', strtotime($e['event_date'])) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php $tgtRadios('ae_target'); ?>
      <div class="note-box">Students will be added as performers and notified. Already-assigned students are skipped.</div>
      <?php endif; ?>
    </div>
    <div class="mk-ft">
      <button class="btn-ghost" onclick="closeModal('mEvent')">Cancel</button>
      <?php if(!empty($events)): ?><button class="btn-solid" id="aeSubmit" onclick="submitEvent()">Assign &amp; Notify</button><?php endif; ?>
    </div>
  </div>
</div>

<!-- Send Notification -->
<div class="mk" id="mNotify">
  <div class="mk-box">
    <div class="mk-hd"><h3><i class="ri-notification-3-line" style="color:#0284c7;"></i> Send Notification</h3><button class="rowact" onclick="closeModal('mNotify')"><i class="ri-close-line"></i></button></div>
    <div class="mk-bd">
      <div class="fld"><label>Subject (optional)</label><input type="text" id="snSubject" placeholder="Message regarding <?= esc($class['name']) ?>"></div>
      <div class="fld"><label>Message</label><textarea id="snMessage" placeholder="Type your message to students…"></textarea></div>
      <?php $tgtRadios('sn_target'); ?>
    </div>
    <div class="mk-ft">
      <button class="btn-ghost" onclick="closeModal('mNotify')">Cancel</button>
      <button class="btn-solid" id="snSubmit" onclick="submitNotify()">Send</button>
    </div>
  </div>
</div>

<!-- Remove Student (V2.0.015) -->
<div class="mk" id="mRemoveStudent">
  <div class="mk-box">
    <div class="mk-hd"><h3><i class="ri-delete-bin-line" style="color:#dc2626;"></i> Remove <span id="rsName"></span>?</h3><button class="rowact" onclick="closeModal('mRemoveStudent')"><i class="ri-close-line"></i></button></div>
    <div class="mk-bd">
      <p style="margin:0 0 14px;font-size:15px;color:var(--text-body,#334155);">Choose how far this removal should go. Both options are permanent &mdash; <strong>this cannot be undone.</strong></p>

      <div class="rs-opt">
        <div class="rs-opt-hd"><i class="ri-focus-3-line" style="color:#0369a1;"></i> Only This Class</div>
        <ul>
          <li>Removes the enrollment in <strong><?= esc($class['name']) ?></strong> only</li>
          <li>Deletes the invoices &amp; payments for this class</li>
          <li>Other classes and the student's status are not touched</li>
        </ul>
      </div>

      <div class="rs-opt rs-opt-danger">
        <div class="rs-opt-hd"><i class="ri-error-warning-line" style="color:#dc2626;"></i> Delete All Classes &amp; Make Inactive</div>
        <ul>
          <li>Removes the student from <strong>every class</strong> in this school</li>
          <li>Cancels <strong>all</strong> pending / unpaid invoices</li>
          <li>Sets the student to <strong>Inactive</strong></li>
          <li>Paid invoices and recorded payments are kept</li>
          <li>The student record itself is not deleted</li>
        </ul>
      </div>
    </div>
    <div class="mk-ft" style="flex-wrap:wrap;">
      <button class="btn-ghost" onclick="closeModal('mRemoveStudent')">Cancel</button>
      <button class="btn-ghost" id="rsSubmit" style="background:var(--ic-purple,#e0f2fe);color:#0369a1;font-weight:800;" onclick="confirmRemoveStudent()"><i class="ri-focus-3-line"></i> Only This Class</button>
      <button class="btn-danger" id="rsSubmitAll" onclick="confirmRemoveStudentAll()"><i class="ri-user-unfollow-line"></i> Delete All Classes &amp; Make Inactive</button>
    </div>
  </div>
</div>

<!-- Send Class Notification (V2.0.019A) -->
<div class="mk" id="mSendClassNotify">
  <div class="mk-box">
    <div class="mk-hd"><h3><i class="ri-broadcast-line" style="color:#0284c7;"></i> Send Class Notification</h3><button class="rowact" onclick="closeModal('mSendClassNotify')"><i class="ri-close-line"></i></button></div>
    <div class="mk-bd">
      <p style="margin:0 0 10px;font-size:15px;color:var(--text-body,#334155);">You are about to send the latest class information to all enrolled parents.</p>
      <p style="margin:0 0 6px;font-size:15px;color:var(--text-body,#334155);">This will include:</p>
      <ul style="margin:0;padding-left:20px;font-size:15px;color:var(--text-body,#334155);line-height:1.8;">
        <li>Student Name</li>
        <li>Student Login ID</li>
        <li>Password (if available)</li>
        <li>Class Name</li>
        <li>Semester</li>
        <li>Teacher</li>
        <li>Location</li>
        <li>Class Days</li>
        <li>Start Time</li>
        <li>End Time</li>
        <li>Start Date</li>
        <li>End Date</li>
        <li>Class Fee</li>
        <li>Fee Due Date (if applicable)</li>
      </ul>
    </div>
    <div class="mk-ft">
      <button class="btn-ghost" onclick="closeModal('mSendClassNotify')">Cancel</button>
      <button class="btn-solid" id="scnSubmit" onclick="confirmSendClassNotification()"><i class="ri-broadcast-line"></i> Send Notification</button>
    </div>
  </div>
</div>

<!-- Reset Student Class Fee (V2.0.021) -->
<div class="mk" id="mResetFee">
  <div class="mk-box">
    <div class="mk-hd"><h3><i class="ri-refresh-line" style="color:#0284c7;"></i> Reset Student Class Fee</h3><button class="rowact" onclick="closeModal('mResetFee')"><i class="ri-close-line"></i></button></div>
    <div class="mk-bd">
      <p style="margin:0 0 10px;font-size:15px;color:var(--text-body,#334155);">This will reset the class fee for <strong id="rfName"></strong> only.</p>
      <ul style="margin:0;padding-left:20px;font-size:15px;color:var(--text-body,#334155);line-height:1.8;">
        <li>The latest class fee will be applied.</li>
        <li>Any unpaid invoice for this class will be regenerated.</li>
        <li>Completed payments must never be deleted.</li>
        <li>This action affects only this student.</li>
      </ul>
    </div>
    <div class="mk-ft">
      <button class="btn-ghost" onclick="closeModal('mResetFee')">Cancel</button>
      <button class="btn-solid" id="rfSubmit" onclick="confirmResetStudentFee()"><i class="ri-refresh-line"></i> Reset Fee</button>
    </div>
  </div>
</div>

<!-- Student discount (V5.5.003) -->
<div class="mk" id="mDiscount">
  <div class="mk-box">
    <div class="mk-hd"><h3><i class="ri-percent-line" style="color:#0284c7;"></i> Student Discount</h3><button class="rowact" onclick="closeModal('mDiscount')"><i class="ri-close-line"></i></button></div>
    <div class="mk-bd">
      <p style="margin:0 0 12px;font-size:15px;color:var(--text-body,#334155);">Discount on the class fee for <strong id="dcName"></strong>.</p>
      <div class="dc-type" role="radiogroup" aria-label="Discount type">
        <label><input type="radio" name="dcType" value="percent" checked onchange="dcTypeChanged()"><span>% Percent</span></label>
        <label><input type="radio" name="dcType" value="amount" onchange="dcTypeChanged()"><span>$ Amount</span></label>
      </div>
      <label for="dcVal" id="dcLbl" style="display:block;font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:6px;">Discount (%)</label>
      <div class="dc-row">
        <div class="dc-input"><span id="dcPre">%</span><input type="number" id="dcVal" min="0" max="100" step="0.5" inputmode="decimal" oninput="dcPreview()"></div>
        <div class="dc-quick" id="dcQuickPct">
          <?php foreach ([0, 5, 10, 15, 20, 25, 50] as $q): ?><button type="button" onclick="dcSet(<?= $q ?>)"><?= $q ?>%</button><?php endforeach; ?>
        </div>
        <div class="dc-quick" id="dcQuickAmt" hidden>
          <?php foreach ([25, 50, 100, 200, 250, 500] as $q): ?><button type="button" onclick="dcSet(<?= $q ?>)">$<?= $q ?></button><?php endforeach; ?>
        </div>
      </div>
      <div class="dc-preview" id="dcPreview"></div>
      <label class="dc-apply"><input type="checkbox" id="dcApply" checked>
        <span>Also update this student's <b>unpaid</b> class-fee invoice. <small>Invoices with a payment, or a payment waiting for approval, are never changed.</small></span></label>
    </div>
    <div class="mk-ft">
      <button class="btn-ghost" onclick="closeModal('mDiscount')">Cancel</button>
      <button class="btn-solid" id="dcSubmit" onclick="confirmDiscount()"><i class="ri-save-line"></i> Save Discount</button>
    </div>
  </div>
</div>

<!-- Mark attendance on this page (V5.7.001) — same roster + save endpoints as Admin › Attendance -->
<?php $recent = $dash['recent'] ?? []; $attDefault = $recent[0]['date'] ?? date('Y-m-d'); ?>
<div class="mk" id="mAtt">
  <div class="mk-box mk-wide" role="dialog" aria-modal="true" aria-labelledby="mAttTitle">
    <div class="mk-hd"><h3 id="mAttTitle"><i class="ri-calendar-check-line" style="color:#059669;"></i> Mark Attendance</h3><button type="button" class="rowact" onclick="closeModal('mAtt')" aria-label="Close"><i class="ri-close-line"></i></button></div>
    <div class="mk-bd">
      <div class="at-dates" role="group" aria-label="Session date">
        <?php foreach ($recent as $rs): ?>
          <button type="button" class="at-chip<?= $rs['marked'] ? ' is-marked' : '' ?>" data-date="<?= esc($rs['date'], 'attr') ?>" aria-pressed="false" title="<?= $rs['marked'] ? 'Attendance recorded' : 'Not marked yet' ?>">
            <i class="<?= $rs['marked'] ? 'ri-checkbox-circle-fill' : 'ri-error-warning-line' ?>"></i><?= $rs['today'] ? 'Today' : date('D, M j', strtotime($rs['date'])) ?>
          </button>
        <?php endforeach; ?>
        <label class="visually-hidden" for="atDate">Other date</label>
        <input type="date" id="atDate" value="<?= esc($attDefault, 'attr') ?>" max="<?= date('Y-m-d') ?>" title="Pick another date">
      </div>
      <div id="atBody"><div class="cd-empty">Loading…</div></div>
    </div>
    <div class="mk-ft" style="flex-wrap:wrap;">
      <button type="button" class="btn-ghost" onclick="markAllPresent()"><i class="ri-checkbox-multiple-line"></i> Mark All Present</button>
      <button type="button" class="btn-solid" id="att-save" onclick="saveAttendance()"><i class="ri-save-line"></i> Save Attendance</button>
    </div>
  </div>
</div>

<div id="toast"></div>

<script>
const CID = <?= $cid ?>, BASE = '<?= base_url() ?>';
// V5.7.000 — renamed from $ / $$: a page-level const $ shadowed jQuery and broke the theme's app.js ($(window) …).
const qs = s => document.querySelector(s), qsa = s => Array.from(document.querySelectorAll(s));

/* ── selection ── */
function selectedIds(){ return qsa('.stu-check:checked').map(c => c.value); }
function refreshSel(){
  const n = selectedIds().length;
  qs('#selCount').textContent = n;
  qsa('.selN').forEach(e => e.textContent = n);
  qs('#selbar').classList.toggle('show', n > 0);
  const ca = qs('#checkAll'); if(ca){ const all=qsa('.stu-check'); ca.checked = all.length && n===all.length; }
  // default modal target to "selected" when a selection exists
  ['ap_target','ae_target','sn_target'].forEach(nm=>{
    const sel=document.querySelector(`input[name="${nm}"][value="selected"]`), all=document.querySelector(`input[name="${nm}"][value="all"]`);
    if(sel&&all){ if(n>0) sel.checked=true; else all.checked=true; }
  });
}
function toggleAll(cb){ qsa('.stu-check').forEach(c => { if (!c.closest('[hidden]')) c.checked = cb.checked; }); refreshSel(); } // skips rows hidden by a KPI filter
function clearSel(){ qsa('.stu-check').forEach(c=>c.checked=false); const ca=qs('#checkAll'); if(ca)ca.checked=false; refreshSel(); }

/* ── modal ── */
function openModal(id){ refreshSel(); qs('#'+id).classList.add('open'); }
function closeModal(id){ qs('#'+id).classList.remove('open'); }
qsa('.mk').forEach(m => m.addEventListener('click', e => { if(e.target===m) m.classList.remove('open'); }));

/* ── toast ── */
let toastT;
function toast(msg, ok=true){ const t=qs('#toast'); t.textContent=msg; t.className=ok?'show':'show err'; clearTimeout(toastT); toastT=setTimeout(()=>t.className=t.className.replace('show','').trim(),3500); }

/* ── post helper (CSRF filter is off globally) ── */
async function post(url, data){
  const body = new URLSearchParams();
  for(const k in data){ if(Array.isArray(data[k])) data[k].forEach(v=>body.append(k+'[]',v)); else body.append(k,data[k]); }
  const r = await fetch(BASE+url, {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body});
  return r.json();
}
function targetData(name){
  const t = document.querySelector(`input[name="${name}"]:checked`)?.value || 'all';
  return t==='selected' ? {target:'selected', student_ids:selectedIds()} : {target:'all'};
}

/* ── product ── */
function apSync(){
  const o = qs('#apProduct').selectedOptions[0]; if(!o||!o.value){ qs('#apPreview').textContent='Select a school resource to see what students will receive.'; qs('#apBothWrap').style.display='none'; qs('#apReturnWrap').style.display='none'; return; }
  const kind=o.dataset.kind, both=kind==='both';
  qs('#apBothWrap').style.display = both?'block':'none';
  const as = both ? (document.querySelector('input[name="issue_as"]:checked')?.value||'purchase') : kind;
  const qty = Math.max(1, parseInt(qs('#apQty').value)||1);
  qs('#apReturnWrap').style.display = as==='rental'?'block':'none';
  if(as==='rental'){
    const fee=(parseFloat(o.dataset.rental)*qty)||0, dep=(parseFloat(o.dataset.deposit)*qty)||0;
    qs('#apPreview').innerHTML = `<b>Rental</b> — students get <b>${o.dataset.name}</b>. Rental fee <b>$${fee.toFixed(2)}</b>${dep>0?`, deposit $${dep.toFixed(2)}`:''}, return by chosen date. They'll be notified with the agreement details.`;
  } else {
    const price=(parseFloat(o.dataset.price)*qty)||0;
    qs('#apPreview').innerHTML = `<b>Purchase</b> — students get an invoice for <b>${o.dataset.name}</b> at <b>$${price.toFixed(2)}</b> and a <b>Buy Now</b> link to pay.`;
  }
}
async function submitProduct(){
  const o=qs('#apProduct').selectedOptions[0]; if(!o||!o.value) return toast('Pick a school resource.', false);
  const btn=qs('#apSubmit'); btn.disabled=true; btn.textContent='Assigning…';
  const data = Object.assign({
    product_id:o.value, quantity:Math.max(1,parseInt(qs('#apQty').value)||1),
    issue_as:(document.querySelector('input[name="issue_as"]:checked')?.value||'purchase'),
    expected_return_date:qs('#apReturn').value
  }, targetData('ap_target'));
  try{ const j=await post('admin/classes/assign-product/'+CID, data); toast(j.msg, j.ok); if(j.ok){ closeModal('mProduct'); setTimeout(()=>location.reload(),1100);} }
  catch(e){ toast('Something went wrong.', false); }
  btn.disabled=false; btn.textContent='Assign & Notify';
}
/* V4.2.003 — student-row overflow menu. Re-parented to <body> and positioned
   with position:fixed because the surrounding .ds-card is overflow:hidden and
   would clip an absolutely-positioned menu. */
var _openStuMenu = null;
function toggleStuMenu(e, id){
  if (e && e.stopPropagation) e.stopPropagation();
  var btn  = e.currentTarget;
  var menu = document.getElementById('stumenu-' + id);
  if (!menu || !btn) return;
  if (_openStuMenu && _openStuMenu !== menu) closeStuMenu();
  if (menu.classList.contains('open')) { closeStuMenu(); return; }

  if (menu.parentNode !== document.body) document.body.appendChild(menu);

  var r = btn.getBoundingClientRect();
  menu.style.display = 'block';
  menu.classList.add('open');
  var mw = menu.offsetWidth || 180;
  var left = r.right - mw; if (left < 8) left = 8;
  var top  = r.bottom + 6;
  if (top + menu.offsetHeight > window.innerHeight - 8) top = r.top - menu.offsetHeight - 6;
  menu.style.left = left + 'px';
  menu.style.top  = top + 'px';

  btn.classList.add('open');
  menu._btn = btn;
  _openStuMenu = menu;
}
function closeStuMenu(){
  if (!_openStuMenu) return;
  _openStuMenu.classList.remove('open');
  _openStuMenu.style.display = 'none';
  if (_openStuMenu._btn) _openStuMenu._btn.classList.remove('open');
  _openStuMenu = null;
}
document.addEventListener('click', function(e){
  if (_openStuMenu && !e.target.closest('.stu-menu') && !e.target.closest('.stu-menu-btn')) closeStuMenu();
});
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeStuMenu(); });
window.addEventListener('resize', closeStuMenu);
window.addEventListener('scroll', closeStuMenu, true);

function assignOne(sid){ clearSel(); const cb=document.querySelector(`.stu-check[value="${sid}"]`); if(cb)cb.checked=true; refreshSel(); openModal('mProduct'); }

/* ── event ── */
async function submitEvent(){
  const ev=qs('#aeEvent').value; if(!ev) return toast('Pick an event.', false);
  const btn=qs('#aeSubmit'); btn.disabled=true; btn.textContent='Assigning…';
  const data=Object.assign({event_id:ev}, targetData('ae_target'));
  try{ const j=await post('admin/classes/assign-event/'+CID, data); toast(j.msg, j.ok); if(j.ok){ closeModal('mEvent'); setTimeout(()=>location.reload(),1100);} }
  catch(e){ toast('Something went wrong.', false); }
  btn.disabled=false; btn.textContent='Assign & Notify';
}

/* ── notify ── */
async function submitNotify(){
  const msg=qs('#snMessage').value.trim(); if(!msg) return toast('Type a message.', false);
  const btn=qs('#snSubmit'); btn.disabled=true; btn.textContent='Sending…';
  const data=Object.assign({message:msg, subject:qs('#snSubject').value}, targetData('sn_target'));
  try{ const j=await post('admin/classes/notify/'+CID, data); toast(j.msg, j.ok); if(j.ok) closeModal('mNotify'); }
  catch(e){ toast('Something went wrong.', false); }
  btn.disabled=false; btn.textContent='Send';
}

/* ── fee reminders ── */
async function remindFees(){
  const payload = selectedIds().length ? {target:'selected', student_ids:selectedIds()} : {target:'all'};
  try{ const j=await post('admin/classes/remind-fees/'+CID, payload); toast(j.msg, j.ok); }
  catch(e){ toast('Something went wrong.', false); }
}
async function remindOne(sid){
  try{ const j=await post('admin/classes/remind-fees/'+CID, {target:'selected', student_ids:[sid]}); toast(j.msg, j.ok); }
  catch(e){ toast('Something went wrong.', false); }
}

/* ── remove student from this class (V2.0.015) ── */
let pendingRemoveEnrollmentId = null;
function removeStudent(enrollmentId, name){
  pendingRemoveEnrollmentId = enrollmentId;
  qs('#rsName').textContent = name || 'this student';
  openModal('mRemoveStudent');
}
async function confirmRemoveStudent(){
  if(!pendingRemoveEnrollmentId) return;
  const btn = qs('#rsSubmit'); btn.disabled = true;
  try{
    const j = await post('admin/classes/remove-student/'+CID, {enrollment_id: pendingRemoveEnrollmentId});
    toast(j.msg, j.ok);
    if(j.ok){ closeModal('mRemoveStudent'); setTimeout(()=>location.reload(), 1100); }
  } catch(e){ toast('Something went wrong.', false); }
  btn.disabled = false;
}
/* V2.3.000 — second button on the same popup: all classes + deactivate. */
async function confirmRemoveStudentAll(){
  if(!pendingRemoveEnrollmentId) return;
  const btn = qs('#rsSubmitAll'), only = qs('#rsSubmit');
  btn.disabled = true; only.disabled = true;
  try{
    const j = await post('admin/classes/remove-student-all/'+CID, {enrollment_id: pendingRemoveEnrollmentId});
    toast(j.msg, j.ok);
    if(j.ok){ closeModal('mRemoveStudent'); setTimeout(()=>location.reload(), 1400); }
  } catch(e){ toast('Something went wrong.', false); }
  btn.disabled = false; only.disabled = false;
}

/* ── reset student class fee (V2.0.021) ── */
let pendingResetFeeEnrollmentId = null;
function resetStudentFee(enrollmentId, name){
  pendingResetFeeEnrollmentId = enrollmentId;
  qs('#rfName').textContent = name || 'this student';
  openModal('mResetFee');
}
async function confirmResetStudentFee(){
  if(!pendingResetFeeEnrollmentId) return;
  const btn = qs('#rfSubmit'); btn.disabled = true;
  try{
    const j = await post('admin/classes/reset-student-fee/'+CID, {enrollment_id: pendingResetFeeEnrollmentId});
    toast(j.msg, j.ok);
    if(j.ok){ closeModal('mResetFee'); setTimeout(()=>location.reload(), 1100); }
  } catch(e){ toast('Something went wrong.', false); }
  btn.disabled = false;
}

/* ── student discount (V5.5.003) ── */
const CLASS_FEE = <?= json_encode((float) ($class['class_fee'] ?? 0)) ?>;
let dcEnrollmentId = null;
/* V5.6.000 — % or fixed $ (same rule as App\Libraries\EnrollmentDiscount::payable) */
const dcMoney = v => '$' + v.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
function dcIsAmount(){ return (document.querySelector('input[name="dcType"]:checked') || {}).value === 'amount'; }
function openDiscount(enrollmentId, name, current, type){
  dcEnrollmentId = enrollmentId;
  qs('#dcName').textContent = name || 'this student';
  document.querySelector('input[name="dcType"][value="' + (type === 'amount' ? 'amount' : 'percent') + '"]').checked = true;
  qs('#dcVal').value = (+current || 0);
  qs('#dcApply').checked = true;
  dcTypeChanged(true);
  openModal('mDiscount');
  setTimeout(() => { const i = qs('#dcVal'); i.focus(); i.select(); }, 60);
}
function dcTypeChanged(keep){
  const amt = dcIsAmount(), v = qs('#dcVal');
  qs('#dcLbl').textContent = amt ? 'Discount amount ($)' : 'Discount (%)';
  qs('#dcPre').textContent = amt ? '$' : '%';
  v.max = amt ? (CLASS_FEE > 0 ? CLASS_FEE : '') : 100;
  v.step = amt ? '0.01' : '0.5';
  qs('#dcQuickPct').hidden = amt; qs('#dcQuickAmt').hidden = !amt;
  document.querySelectorAll('#dcQuickAmt button').forEach(b => { b.hidden = CLASS_FEE > 0 && parseFloat(b.textContent.slice(1)) > CLASS_FEE; });
  if (keep !== true) v.value = 0;
  dcPreview();
}
function dcSet(v){ qs('#dcVal').value = v; dcPreview(); }
function dcPreview(){
  const amt = dcIsAmount(), p = parseFloat(qs('#dcVal').value), el = qs('#dcPreview'), btn = qs('#dcSubmit');
  const bad = isNaN(p) || p < 0 || (!amt && p > 100) || (amt && CLASS_FEE > 0 && p > CLASS_FEE);
  btn.disabled = bad;
  if (bad) { el.innerHTML = '<span style="color:#b91c1c;">' + (amt ? 'Enter an amount from $0 to ' + dcMoney(CLASS_FEE) + '.' : 'Enter a number from 0 to 100.') + '</span>'; return; }
  if (!(CLASS_FEE > 0)) { el.textContent = 'This class has no fee set.'; return; }
  const net = Math.round((amt ? Math.max(0, CLASS_FEE - p) : CLASS_FEE * (1 - p / 100)) * 100) / 100, off = Math.round((CLASS_FEE - net) * 100) / 100;
  el.innerHTML = 'Class fee <b>' + dcMoney(CLASS_FEE) + '</b>' + (p > 0 ? ' − <b>' + dcMoney(off) + '</b>' : '') + ' → student pays <b class="dc-net">' + dcMoney(net) + '</b>';
}
async function confirmDiscount(){
  if (!dcEnrollmentId) return;
  const btn = qs('#dcSubmit'); btn.disabled = true;
  try{
    const j = await post('admin/classes/set-discount/' + CID, {enrollment_id: dcEnrollmentId, discount: qs('#dcVal').value, discount_type: dcIsAmount() ? 'amount' : 'percent', apply_invoice: qs('#dcApply').checked ? '1' : '0'});
    toast(j.msg, j.ok);
    if (j.ok) { closeModal('mDiscount'); setTimeout(() => location.reload(), 1600); }
  } catch(e){ toast('Something went wrong.', false); }
  btn.disabled = false;
}

/* ── send class notification (V2.0.019A) — reuses the SAME notifyClassInfo() as Class Edit's "Save & Send Notification" ── */
async function confirmSendClassNotification(){
  const btn = qs('#scnSubmit'); btn.disabled = true;
  try{
    const j = await post('admin/classes/send-notification/'+CID, {});
    toast(j.msg, j.ok);
    if(j.ok){ closeModal('mSendClassNotify'); }
  } catch(e){ toast('Something went wrong.', false); }
  btn.disabled = false;
}

refreshSel();

/* ── V5.5.002 KPI tile shortcuts ── */
const KPI_PENDING = <?= (float) $overview['pending_fees'] > 0 ? 'true' : 'false' ?>;
function kpiScrollStudents(){ const c=document.getElementById('classStudents'); if(c) c.scrollIntoView({behavior:'smooth', block:'start'}); }
function kpiStudents(){ kpiClearFilter(); kpiScrollStudents(); return false; }
function kpiSetDueOnly(on){
  window.__kpiDueOnly = on;
  document.querySelectorAll('table.stu tbody tr[data-due]').forEach(tr => {
    tr.hidden = on && tr.getAttribute('data-due') !== '1';
    if (tr.hidden) { const cb = tr.querySelector('.stu-check'); if (cb) cb.checked = false; }   // never act on hidden students
  });
  refreshSel();
  if (typeof window.stuApplyFilters === 'function') window.stuApplyFilters();
  const f=document.getElementById('kpiFilter'); if(f) f.hidden = !on;
}
function kpiFeesDue(){
  if (!KPI_PENDING) { toast('Nothing due in this class.', true); return; }
  kpiSetDueOnly(true); kpiScrollStudents();
}
function kpiClearFilter(){ kpiSetDueOnly(false); }

/* ── V1.2.006 Mobile student cards ─────────────────────────────────────── */
(function () {
  var list = document.getElementById('stuCards');
  if (!list) { return; }

  var search   = document.getElementById('stuSearch');
  var statusEl = document.getElementById('stuStatus');
  var notEnr   = document.getElementById('stuNotEnrolled');
  var none     = document.getElementById('stuNone');
  var modal    = document.getElementById('enrollModal');
  var whoEl    = document.getElementById('enrollWho');
  var pending  = null;

  function recount() {
    var cards = list.querySelectorAll('.stucard');
    var enrolled = 0;
    Array.prototype.forEach.call(cards, function (c) {
      if (c.getAttribute('data-enrolled') === '1') { enrolled++; }
    });
    var set = function (k, v) {
      var el = document.querySelector('[data-count="' + k + '"]');
      if (el) { el.textContent = v; }
    };
    set('total', cards.length);
    set('enrolled', enrolled);
    set('remaining', cards.length - enrolled);
  }

  function applyFilters() {
    var q  = (search.value || '').trim().toLowerCase();
    var st = statusEl.value;
    var ne = notEnr ? notEnr.checked : false;
    var shown = 0;

    Array.prototype.forEach.call(list.querySelectorAll('.stucard'), function (c) {
      var ok = true;
      if (q && (c.getAttribute('data-name') || '').indexOf(q) === -1) { ok = false; }
      if (ok && st && c.getAttribute('data-status') !== st) { ok = false; }
      if (ok && ne && c.getAttribute('data-enrolled') === '1') { ok = false; }
      if (ok && window.__kpiDueOnly && c.getAttribute('data-due') !== '1') { ok = false; }
      c.hidden = !ok;
      if (ok) { shown++; }
    });

    if (none) { none.hidden = shown !== 0; }
  }

  window.stuApplyFilters = applyFilters;

  ['input', 'change'].forEach(function (ev) {
    search.addEventListener(ev, applyFilters);
    statusEl.addEventListener(ev, applyFilters);
    if (notEnr) { notEnr.addEventListener(ev, applyFilters); }
  });

  // Delegated: cards are replaced wholesale after enrolling.
  list.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-enroll]');
    if (!btn) { return; }
    pending = btn;
    whoEl.textContent = btn.getAttribute('data-student-name') || 'this student';
    modal.hidden = false;
  });

  modal.addEventListener('click', function (e) {
    if (e.target.closest('[data-enroll-cancel]') || e.target === modal) {
      modal.hidden = true; pending = null; return;
    }
    if (!e.target.closest('[data-enroll-confirm]')) { return; }

    var btn = pending;
    if (!btn) { modal.hidden = true; return; }
    modal.hidden = true;

    var sid  = btn.getAttribute('data-enroll');
    var card = btn.closest('.stucard');
    btn.disabled = true;
    btn.innerHTML = '<i class="ri-loader-4-line"></i> Enrolling\u2026';

    var fd = new FormData();
    fd.append('class_id', '<?= (int) $cid ?>');
    fd.append('student_ids[]', sid);

    // Posts to the SAME endpoint the desktop bulk form uses, so the enrolment
    // rules and notifications are shared rather than reimplemented here.
    fetch('<?= base_url('admin/enrollments/store-class') ?>', {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d && d.ok && d.card && card) {
          // Swap just this card — no page reload.
          var tmp = document.createElement('div');
          tmp.innerHTML = d.card.trim();
          var fresh = tmp.firstElementChild;
          if (fresh) { card.replaceWith(fresh); }
        } else if (card) {
          btn.disabled = false;
          btn.innerHTML = '<i class="ri-add-line"></i> Enroll to this class';
        }
        recount();
        applyFilters();
      })
      .catch(function () {
        btn.disabled = false;
        btn.innerHTML = '<i class="ri-add-line"></i> Enroll to this class';
      });

    pending = null;
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !modal.hidden) { modal.hidden = true; pending = null; }
  });

  recount();
})();

/* ══════════ V5.7.000 class dashboard ══════════ */
/* header dropdowns (Status, More) — one open at a time */
function cdCloseMenus(){
  document.querySelectorAll('.cd-menu.open').forEach(m => m.classList.remove('open'));
  document.querySelectorAll('#statusToggle,#moreToggle').forEach(b => b.setAttribute('aria-expanded', 'false'));
}
[['statusToggle','statusMenu'],['moreToggle','moreMenu']].forEach(([b, m]) => {
  const btn = document.getElementById(b), menu = document.getElementById(m);
  if (!btn || !menu) return;
  btn.addEventListener('click', e => {
    e.stopPropagation();
    const open = !menu.classList.contains('open');
    cdCloseMenus();
    if (open) { menu.classList.add('open'); btn.setAttribute('aria-expanded', 'true'); }
  });
});
document.addEventListener('click', e => { if (!e.target.closest('.cd-dd')) cdCloseMenus(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') { cdCloseMenus(); document.querySelectorAll('.mk.open').forEach(m => m.classList.remove('open')); } });

function cdScrollTo(id){ const el = document.getElementById(id); if (el) el.scrollIntoView({behavior: 'smooth', block: 'start'}); }

/* activity feed: filter chips + "show more" (15 at a time) */
(function(){
  const feed = document.getElementById('cdFeed'); if (!feed) return;
  const more = document.getElementById('cdMore'), STEP = 15;
  let group = '', limit = STEP;
  function render(){
    const items = Array.from(feed.querySelectorAll('.cd-act'));
    const days = {}; let shown = 0, matched = 0;
    items.forEach(li => {
      const ok = !group || li.dataset.g === group;
      if (ok) matched++;
      const vis = ok && shown < limit;
      li.hidden = !vis;
      if (vis) { shown++; days[li.dataset.day] = true; }
    });
    feed.querySelectorAll('.cd-day').forEach(h => { h.hidden = !days[h.dataset.day]; });
    more.hidden = matched <= shown;
    more.textContent = 'Show more activity (' + (matched - shown) + ' more)';
  }
  document.querySelectorAll('.cd-chip').forEach(c => c.addEventListener('click', () => {
    document.querySelectorAll('.cd-chip').forEach(x => x.setAttribute('aria-pressed', x === c ? 'true' : 'false'));
    group = c.dataset.g || ''; limit = STEP; render();
  }));
  more.addEventListener('click', () => { limit += STEP; render(); });
  render();
})();

/* V5.9.605 — deep link from the Classes page dropdown: ?open=team | resource */
window.addEventListener('load', () => {
  const o = new URLSearchParams(location.search).get('open');
  if (o === 'team' && document.getElementById('mTeam')) openTeam();
  else if (o === 'resource' && document.getElementById('mProduct')) openModal('mProduct');
});

/* teaching team */
function openTeam(){
  const s = document.getElementById('tmSearch'); if (s) { s.value = ''; tmFilter(); }
  openModal('mTeam');
  setTimeout(() => { if (s) s.focus(); }, 60);
}
function tmFilter(){
  const q = (document.getElementById('tmSearch')?.value || '').trim().toLowerCase();
  document.querySelectorAll('#tmList .tm-row').forEach(r => { r.hidden = q && !(r.dataset.name || '').includes(q); });
}
document.getElementById('tmSearch')?.addEventListener('input', tmFilter);
async function saveTeam(){
  const ids = Array.from(document.querySelectorAll('#tmList .tm-cb:checked')).map(c => c.value);
  if (!ids.length && !confirm('Remove every teacher from this class? No teacher will see it in their portal.')) return;
  const btn = document.getElementById('tmSubmit'); btn.disabled = true;
  try {
    const j = await post('admin/classes/set-teachers/' + CID, {instructor_ids: ids});
    toast(j.msg, j.ok);
    if (j.ok) { closeModal('mTeam'); setTimeout(() => location.reload(), 1300); }
  } catch(e) { toast('Could not save the team. Check your connection and try again.', false); }
  btn.disabled = false;
}

/* ── V5.7.001 mark attendance in a popup on THIS page (no redirect) ──
   Loads the same roster partial and posts to the same save endpoint as
   Admin › Attendance, so the rules live in one place (SchoolAttendance). */
const ATT_BASE = <?= json_encode(rtrim(base_url('admin/school-attendance'), '/')) ?>;
const ATT_DEFAULT = <?= json_encode($attDefault) ?>;
let attDirty = false;
function attHeaders(){
  const m = document.querySelector('meta[name="csrf-token"]'), h = {'X-Requested-With': 'XMLHttpRequest'};
  if (m && m.dataset.header) h[m.dataset.header] = m.content;
  return h;
}
function openAtt(which){
  let d = ATT_DEFAULT;
  if (which === 'missing') { const c = document.querySelector('.at-chip:not(.is-marked)'); if (c) d = c.dataset.date; }
  else if (which && /^\d{4}-\d{2}-\d{2}$/.test(which)) d = which;
  openModal('mAtt');
  attLoad(d);
}
async function attLoad(date){
  qs('#atDate').value = date;
  qsa('.at-chip').forEach(c => c.setAttribute('aria-pressed', c.dataset.date === date ? 'true' : 'false'));
  const body = qs('#atBody'), sb = qs('#att-save');
  body.innerHTML = '<div class="cd-empty">Loading…</div>'; sb.disabled = true;
  try {
    const r = await fetch(ATT_BASE + '/roster/' + CID + '?date=' + encodeURIComponent(date), {headers: attHeaders()});
    if (!r.ok) throw new Error(r.status);
    body.innerHTML = await r.text();
    const marked = qs('#atBody .att-roster')?.dataset.marked === '1';
    sb.innerHTML = '<i class="ri-save-line"></i> ' + (marked ? 'Update Attendance' : 'Save Attendance');
    sb.disabled = !qs('#att-form input[type=radio]');
    attSummary();
  } catch(e) { body.innerHTML = '<div class="cd-empty" style="color:#b91c1c;">Could not load the class list. Check your connection and try again.</div>'; }
}
function attSummary(){
  const c = {present:0, absent:0, late:0, excused:0};
  qsa('#att-form input[type=radio]:checked').forEach(r => { if (c[r.value] !== undefined) c[r.value]++; });
  Object.keys(c).forEach(k => { const el = document.getElementById('ct-' + k); if (el) el.textContent = c[k]; });
}
function markAllPresent(){ qsa('#att-form .seg-present input').forEach(r => r.checked = true); attSummary(); }
async function saveAttendance(){
  const f = qs('#att-form'); if (!f) return;
  const btn = qs('#att-save'), lbl = btn.innerHTML; btn.disabled = true; btn.innerHTML = 'Saving…';
  try {
    const r = await fetch(ATT_BASE + '/save', {method: 'POST', body: new FormData(f), headers: attHeaders()});
    const d = await r.json();
    toast(d.msg || (d.ok ? 'Attendance saved.' : 'Could not save attendance.'), !!d.ok);
    if (d.ok) {
      attDirty = true;
      const chip = qs('.at-chip[data-date="' + f.dataset.date + '"]');
      if (chip) { chip.classList.add('is-marked'); chip.querySelector('i').className = 'ri-checkbox-circle-fill'; }
      btn.innerHTML = '<i class="ri-save-line"></i> Update Attendance'; btn.disabled = false;
      return;
    }
  } catch(e) { toast('Could not save attendance. Check your connection and try again.', false); }
  btn.disabled = false; btn.innerHTML = lbl;
}
qsa('.at-chip').forEach(c => c.addEventListener('click', () => attLoad(c.dataset.date)));
qs('#atDate')?.addEventListener('change', e => { if (e.target.value) attLoad(e.target.value); });
// refresh the dashboard numbers once the popup closes after a save
(function(){
  const m = document.getElementById('mAtt'); if (!m) return;
  new MutationObserver(() => { if (!m.classList.contains('open') && attDirty) { attDirty = false; location.reload(); } })
    .observe(m, {attributes: true, attributeFilter: ['class']});
})();
</script>
<?= $this->endSection() ?>
