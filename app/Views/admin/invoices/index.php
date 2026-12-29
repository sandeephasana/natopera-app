<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= $this->include("partials/finance_ui") ?>
<?php
  // V5.7.011 — Invoices list redesigned (Students-list style). Bulk Generate was
  // removed (its form posted to a route that never existed); "Give discount" added
  // per row (InvoiceDiscountService). Everything else is kept: semester selector,
  // search / status / date filters, saved views, KPIs, reminders, cancel, pager.
  $cur    = (string) ($filters['status'] ?? '');
  // V5.7.019 — 'active' (All Active Semesters) | semester id | 'all'
  $semVal = $semesterChoice ?? ($selectedSemesterId === null ? 'all' : (int) $selectedSemesterId);
  $isActiveScope = $semVal === 'active';
  $isNoneScope   = $semVal === 'none';   // V5.9.000 "No Semester" group
  $activeNames   = array_column($activeSemesters ?? [], 'name');
  $scopeText = $isActiveScope
      ? 'All active semesters' . ($activeNames ? ': ' . implode(', ', $activeNames) : ' (none active right now)')
      : ($isNoneScope ? 'No Semester (invoices not linked to any semester)' : ($selectedSemesterId === null ? 'All semesters' : null));
  $listUrl = function (array $over = []) use ($filters, $semVal) {
      $p = array_merge([
          'semester_id'  => $semVal,
          'search'       => $filters['search'] ?? '',
          'status'       => $filters['status'] ?? '',
          'invoice_type' => $filters['invoice_type'] ?? '',
          'date'         => $filters['date'] ?? '',
      ], $over);
      $p = array_filter($p, fn ($v) => $v !== '' && $v !== null);
      return base_url('admin/invoices') . ($p ? '?' . http_build_query($p) : '');
  };
  $money = fn ($n) => (float) $n >= 1000000 ? '$' . round((float) $n / 1000000, 1) . 'M' : ((float) $n >= 10000 ? '$' . round((float) $n / 1000, 1) . 'K' : '$' . number_format((float) $n, 2));
  $total   = isset($pager) && $pager ? (int) $pager->getTotal() : count($invoices);
  $perPage = isset($pager) && $pager ? max(1, (int) $pager->getPerPage()) : 20;
  $pageNo  = isset($pager) && $pager ? max(1, (int) $pager->getCurrentPage()) : 1;
  if (!empty($groupPager)) {   // V5.7.017 — outstanding view pages by student
      $total = (int) $groupPager['total']; $perPage = (int) $groupPager['perPage']; $pageNo = (int) $groupPager['page'];
  }
  $from    = $total ? ($pageNo - 1) * $perPage + 1 : 0;
  $to      = min($pageNo * $perPage, $total);
  $typeLbl = fn ($t) => $types[$t] ?? ucwords(str_replace('_', ' ', (string) $t));
?>
<style>
.ivx{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:16px 20px 70px;color:var(--text-primary);}
.ivx *{box-sizing:border-box;}
.ivx-hero{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);padding:14px 16px;margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;gap:10px 16px;flex-wrap:wrap;}
.ivx-title{font-size:22px;font-weight:900;margin:0;line-height:1.2;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.ivx-sub{font-size:14.5px;color:var(--text-secondary);margin:2px 0 0;}
.ivx-sub a{color:var(--accent-text);font-weight:700;}
.ivx-act{display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.ivx-btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);border-radius:10px;padding:8px 13px;font:inherit;font-size:14.5px;font-weight:800;cursor:pointer;text-decoration:none;white-space:nowrap;transition:border-color .14s,background .14s,color .14s;}
.ivx-btn:hover{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.ivx-btn i{font-size:16px;}
.ivx-btn-primary{background:var(--accent-grad);color:#fff;border-color:transparent;}
.ivx-btn-primary:hover{color:#fff;background:var(--accent-grad);box-shadow:0 4px 14px rgba(17,17,17,.22);}
.ivx-btn[disabled]{opacity:.55;pointer-events:none;}
.ivx-sem{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--border-default);border-radius:10px;padding:0 4px 0 10px;background:var(--card-surface);height:38px;}
.ivx-sem i{color:var(--text-secondary);}
.ivx-sem select{border:0;background:transparent;font:inherit;font-size:14.5px;font-weight:800;color:var(--text-primary);outline:0;max-width:230px;cursor:pointer;height:100%;}
.ivx-flash{border-radius:12px;padding:10px 14px;margin-bottom:12px;font-size:15px;display:flex;align-items:center;gap:8px;font-weight:600;}
/* KPIs */
.ivx-osum{display:grid;grid-template-columns:1.4fr repeat(4,minmax(0,1fr));gap:10px;margin-bottom:12px;}
.ivx-os{background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:10px 14px;box-shadow:var(--shadow-card);min-width:0;}
.ivx-os .v{display:block;font-size:20px;font-weight:900;line-height:1.15;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ivx-os .l{display:block;font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-top:2px;}
.ivx-os .s{display:block;font-size:12.5px;color:var(--text-secondary);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ivx-os.main{border-color:#fca5a5;background:#fef2f2;}
.ivx-os.main .v{color:#b91c1c;font-size:23px;}
@media(max-width:1100px){.ivx-osum{grid-template-columns:repeat(3,minmax(0,1fr));} .ivx-os.main{grid-column:1 / -1;}}
@media(max-width:640px){.ivx-osum{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;} .ivx-os{padding:7px 11px;border-radius:12px;} .ivx-os .v{font-size:16px;} .ivx-os .l{font-size:11px;} .ivx-os:not(.main) .s{display:none;} .ivx-os.main .v{font-size:20px;}}
.ivx-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:12px;}
@media(max-width:640px){.ivx-kpis{display:none;}} /* V5.7.012 — KPI tiles hidden on phones (status filter stays in the filter bar) */
.ivx-kpi{--t:#0369a1;--tb:#e0f2fe;display:flex;align-items:center;gap:10px;background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:10px 12px;box-shadow:var(--shadow-card);color:inherit;text-decoration:none;min-width:0;transition:transform .14s,border-color .14s;}
a.ivx-kpi:hover{border-color:var(--t);color:inherit;transform:translateY(-1px);}
.ivx-kpi.on{border-color:var(--t);box-shadow:0 0 0 2px var(--tb),var(--shadow-card);}
.ivx-kpi-ic{width:36px;height:36px;border-radius:10px;background:var(--tb);color:var(--t);display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 auto;}
.ivx-kpi-m{min-width:0;flex:1;}
.ivx-kpi-v{display:block;font-size:20px;font-weight:900;line-height:1.1;color:var(--t);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ivx-kpi-l{display:block;font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;}
.ivx-kpi-s{display:block;font-size:12.5px;color:var(--text-secondary);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.k-blue{--t:#0369a1;--tb:#e0f2fe;} .k-royal{--t:#1d4ed8;--tb:#dbeafe;} .k-green{--t:#047857;--tb:#d1fae5;} .k-amber{--t:#b45309;--tb:#fef3c7;} .k-red{--t:#b91c1c;--tb:#fee2e2;} .k-cyan{--t:#0e7490;--tb:#cffafe;} .k-slate{--t:#475569;--tb:#f1f5f9;}
/* filters */
.ivx-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;}
.ivx-search{flex:1 1 240px;display:flex;align-items:center;gap:8px;background:var(--card-surface);border:1px solid var(--border-default);border-radius:11px;padding:0 10px 0 12px;height:42px;}
.ivx-search i{color:var(--text-secondary);font-size:17px;}
.ivx-search input{border:0;outline:0;background:transparent;font:inherit;font-size:15px;color:var(--text-primary);width:100%;min-width:0;}
.ivx-bar select,.ivx-bar input[type=date]{height:42px;border:1px solid var(--border-default);border-radius:11px;background:var(--card-surface);font:inherit;font-size:14.5px;font-weight:700;color:var(--text-primary);padding:0 10px;outline:0;min-width:0;}
.ivx-bar select:focus,.ivx-bar input:focus{border-color:var(--accent);}
.ivx-bar .ivx-btn{height:42px;}
/* list */
.ivx-card{container-type:inline-size;container-name:ivcard;background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);overflow:hidden;}
.ivx-head,.ivx-row{display:grid;grid-template-columns:minmax(130px,.9fr) minmax(180px,1.4fr) minmax(130px,1fr) 92px 92px 100px 108px 40px;align-items:center;gap:10px;padding:10px 14px;}
.ivx-head{background:var(--bg-card-3,#f8fafc);border-bottom:1px solid var(--border-subtle);font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;}
.ivx-head .r,.ivx-row .r{text-align:right;}
.ivx-row{border-bottom:1px solid var(--border-subtle);transition:background .12s;}
.ivx-row:last-child{border-bottom:0;}
.ivx-row:hover{background:var(--hover-surface);}
.ivx-row.is-cancelled{opacity:.62;}
/* V5.7.017 — outstanding view: one block per student */
.ivx-grp{border-left:3px solid var(--accent,#2563eb);border-bottom:1px solid var(--border-subtle);}
.ivx-grp:last-child{border-bottom:0;}
.ivx-grp .ivx-row{border-bottom:1px dashed var(--border-subtle);}
.ivx-grp .ivx-row:last-child{border-bottom:0;}
.ivx-ghead{background:var(--hover-surface,#f1f6fd);}
.ivx-ghead:hover{background:var(--hover-surface,#f1f6fd);}
.ivx-gcount{display:inline-flex;align-items:center;gap:5px;font-size:13px;font-weight:800;color:var(--accent-text);background:var(--card-surface);border:1px solid var(--border-default);border-radius:999px;padding:2px 10px;white-space:nowrap;}
.ivx-gtot{font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;}
.ivx-row.is-child .ivx-c-bill{padding-left:16px;position:relative;}
.ivx-row.is-child .ivx-c-bill::before{content:"";position:absolute;left:2px;top:50%;width:9px;height:1px;background:var(--border-default);}
.ivx-row.is-child .ivx-name,.ivx-row.is-child .ivx-meta:not(.ivx-meta-cls){display:none;}
.ivx-bill{font-size:15.5px;font-weight:900;color:var(--accent-text);text-decoration:none;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ivx-type{display:inline-block;margin-top:3px;font-size:12.5px;font-weight:800;color:var(--text-secondary);background:var(--bg-card-3,#f1f5f9);border:1px solid var(--border-subtle);border-radius:6px;padding:1px 7px;white-space:nowrap;}
.ivx-name{font-size:15.5px;font-weight:800;color:var(--text-primary);text-decoration:none;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ivx-name:hover{color:var(--accent-text);}
.ivx-meta{font-size:13px;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ivx-meta-cls{display:none!important;}
.ivx-cls b{display:block;font-size:14.5px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ivx-cls span{font-size:13px;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;}
.ivx-amt{font-size:15px;font-weight:800;white-space:nowrap;}
.ivx-paid{color:#047857;}
.ivx-due{color:#dc2626;font-weight:900;}
.ivx-zero{color:var(--text-secondary);}
.ivx-off{display:block;font-size:12px;font-weight:800;color:#047857;}
.ivx-badge{border-radius:999px;padding:2px 9px;font-size:12.5px;font-weight:800;white-space:nowrap;display:inline-block;}
.s-pending{background:#fef3c7;color:#92400e;} .s-partial{background:#e0f2fe;color:#0369a1;} .s-paid{background:#d1fae5;color:#065f46;} .s-overdue{background:#fee2e2;color:#991b1b;} .s-cancelled{background:#f1f5f9;color:#334155;} .s-refunded{background:#e0f2fe;color:#0369a1;}
.ivx-dd{display:block;font-size:12.5px;color:var(--text-secondary);margin-top:3px;white-space:nowrap;}
.ivx-dd.late{color:#b91c1c;font-weight:700;}
.ivx-acts{display:flex;gap:5px;justify-content:flex-end;}
.ivx-ib{width:34px;height:34px;border-radius:9px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);display:inline-flex;align-items:center;justify-content:center;font-size:17px;cursor:pointer;text-decoration:none;padding:0;}
.ivx-ib:hover,.ivx-ib[aria-expanded="true"]{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.ivx-menu{display:none;position:fixed;z-index:1500;min-width:230px;background:var(--card-surface,#fff);border:1px solid var(--border-default);border-radius:13px;box-shadow:var(--shadow-card-lg,0 12px 34px rgba(0,0,0,.16));padding:5px;}
.ivx-menu.open{display:block;}
.ivx-menu a,.ivx-menu button{display:flex;align-items:center;gap:9px;width:100%;padding:9px 11px;border:0;background:none;font:inherit;font-size:14.5px;font-weight:700;color:var(--text-body);text-align:left;cursor:pointer;border-radius:8px;text-decoration:none;white-space:nowrap;}
.ivx-menu a:hover,.ivx-menu button:hover,.ivx-menu a:focus-visible,.ivx-menu button:focus-visible{background:var(--hover-surface);color:var(--accent-text);outline:0;}
.ivx-menu i{font-size:17px;}
.ivx-menu .ok{color:#047857;}
.ivx-menu .danger{color:#b91c1c;} .ivx-menu .danger:hover{background:#fef2f2;color:#dc2626;}
.ivx-menu .muted{color:var(--text-secondary);cursor:default;font-weight:600;white-space:normal;font-size:13.5px;}
.ivx-menu .muted:hover{background:none;color:var(--text-secondary);}
.ivx-menu hr{margin:4px 6px;border:0;border-top:1px solid var(--border-subtle);}
.ivx-menu form{margin:0;}
.ivx-empty{padding:48px 20px;text-align:center;color:var(--text-secondary);}
.ivx-empty i{font-size:42px;display:block;margin-bottom:10px;opacity:.45;}
.ivx-empty h4{font-size:18px;font-weight:800;color:var(--text-primary);margin:0 0 6px;}
.ivx-pager{display:flex;align-items:center;justify-content:space-between;gap:10px 14px;flex-wrap:wrap;padding:12px 16px;border-top:1px solid var(--border-subtle);}
.ivx-pager-info{font-size:14.5px;color:var(--text-secondary);font-weight:600;}
.ivx-pager .pagination{display:flex;list-style:none;padding:0;margin:0;gap:5px;align-items:center;flex-wrap:wrap;}
.ivx-pager .pagination li{display:inline-flex;}
.ivx-pager .pagination li a,.ivx-pager .pagination li > span{display:inline-flex;align-items:center;justify-content:center;gap:3px;min-width:34px;height:34px;padding:0 10px;border-radius:10px;font-size:14.5px;font-weight:700;color:var(--text-body);background:var(--card-surface);border:1px solid var(--border-default);text-decoration:none;}
.ivx-pager .pagination li a:hover{border-color:var(--accent);color:var(--accent-text);}
.ivx-pager .pagination li.active > span{background:var(--accent-grad);color:#fff;border-color:transparent;}
.ivx-pager .pagination li.disabled > span{opacity:.45;}
/* medium: drop the class column */
@container ivcard (min-width: 861px) and (max-width: 1040px){
  .ivx-head,.ivx-row{grid-template-columns:minmax(120px,.9fr) minmax(170px,1.4fr) 88px 88px 96px 104px 40px;}
  .ivx-c-cls{display:none!important;}
  .ivx-meta-cls{display:block!important;}
}
@container ivcard (min-width: 861px){ .ivx-info{display:contents;} }
@container ivcard (max-width: 860px){
  .ivx-head{display:none;}
  .ivx-row{grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"bill acts" "who who" "info info";gap:6px 10px;padding:12px 14px;}
  .ivx-c-bill{grid-area:bill;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
  .ivx-c-bill .ivx-type{margin-top:0;}
  .ivx-c-who{grid-area:who;}
  .ivx-acts{grid-area:acts;}
  .ivx-info{grid-area:info;display:flex;flex-wrap:wrap;gap:6px 18px;align-items:flex-start;}
  .ivx-info > div{display:flex;flex-direction:column;align-items:flex-start;text-align:left!important;}
  .ivx-info > div::before{content:attr(data-l);font-size:11.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;}
  .ivx-c-cls{flex-basis:100%;align-items:stretch!important;}
  .ivx-ghead .ivx-gph,.ivx-row.is-child .ivx-c-who{display:none!important;}
  .ivx-ghead{grid-template-areas:"who bill" "info info";}
  .ivx-ghead .ivx-c-bill{justify-content:flex-end;}
  .ivx-row.is-child{padding-left:22px;}
  .ivx-row.is-child .ivx-c-bill{padding-left:0;}
  .ivx-row.is-child .ivx-c-bill::before{display:none;}
  .ivx-c-cls b,.ivx-c-cls span{white-space:normal;overflow-wrap:anywhere;}
}
@media(max-width:640px){
  .ivx{padding:12px 0 70px;}
  .ivx-hero{padding:12px;}
  .ivx-hero > div:first-child{flex:1 1 100%;}
  .ivx-act{width:100%;}
  .ivx-act .ivx-btn{flex:1;justify-content:center;}
  .ivx-act .ivx-sem{flex:1 1 100%;}
  .ivx-act .ivx-sem select{max-width:none;width:100%;}
  .ivx-title{font-size:20px;}
  .ivx-kpi-ic{display:none;}
  .ivx-bar select,.ivx-bar input[type=date]{flex:1 1 calc(50% - 4px);}
  .ivx-search{flex:1 1 100%;}
  .ivx-bar .ivx-btn{flex:1;justify-content:center;}
  .ivx-pager{justify-content:center;}
  .ivx-pager-info{width:100%;text-align:center;}
}
/* discount dialog */
.ivd-ov{display:none;position:fixed;inset:0;background:rgba(12,13,16,.55);z-index:2000;align-items:center;justify-content:center;padding:18px;}
.ivd-ov.open{display:flex;}
.ivd{background:var(--card-surface,#fff);border-radius:18px;max-width:460px;width:100%;box-shadow:0 24px 70px rgba(0,0,0,.3);overflow:hidden;max-height:92vh;display:flex;flex-direction:column;}
.ivd-hd{padding:16px 20px 8px;display:flex;align-items:flex-start;gap:12px;}
.ivd-ic{width:42px;height:42px;border-radius:12px;background:#d1fae5;color:#047857;display:flex;align-items:center;justify-content:center;font-size:21px;flex:0 0 auto;}
.ivd h3{margin:0;font-size:18.5px;font-weight:900;}
.ivd-hd p{margin:2px 0 0;font-size:14px;color:var(--text-secondary);}
.ivd-bd{padding:6px 20px 14px;overflow-y:auto;font-size:15px;}
.ivd-facts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:12px;}
.ivd-facts div{background:var(--bg-card-3,#f8fafc);border:1px solid var(--border-subtle);border-radius:10px;padding:7px 9px;}
.ivd-facts small{display:block;font-size:11.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;}
.ivd-facts b{font-size:15.5px;font-weight:900;}
.ivd-lbl{display:block;font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin:0 0 6px;}
.ivd-in{display:flex;gap:8px;}
.ivd-seg{display:flex;border:1px solid var(--border-default);border-radius:10px;padding:3px;gap:2px;flex:0 0 auto;}
.ivd-seg button{border:0;background:none;font:inherit;font-size:15px;font-weight:900;padding:0 14px;border-radius:7px;cursor:pointer;color:var(--text-secondary);height:34px;}
.ivd-seg button[aria-pressed="true"]{background:var(--accent-grad);color:#fff;}
.ivd-in input{flex:1;min-width:0;height:42px;border:1.5px solid var(--border-default);border-radius:10px;padding:0 12px;font:inherit;font-size:16px;font-weight:700;color:var(--text-primary);background:var(--card-surface);outline:0;}
.ivd-in input:focus{border-color:var(--accent);}
.ivd-note{font-size:13.5px;color:var(--text-secondary);margin:8px 0 0;line-height:1.5;}
.ivd-prev{margin-top:12px;border-radius:12px;padding:10px 12px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:14.5px;font-weight:700;}
.ivd-prev.bad{background:#fef2f2;border-color:#fecaca;color:#b91c1c;}
.ivd-ft{padding:12px 20px 16px;display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;border-top:1px solid var(--border-subtle);}
.ivd-ft .ivx-btn{min-width:110px;justify-content:center;}
@media(max-width:640px){.ivd-ft .ivx-btn{flex:1;} .ivd-facts{grid-template-columns:repeat(3,minmax(0,1fr));}}
</style>

<div class="ivx">
  <section class="ivx-hero">
    <div>
      <?php if (!empty($isOutstanding)): ?>
        <h1 class="ivx-title">Outstanding Invoices<?= help_button('admin.invoices') ?></h1>
        <p class="ivx-sub">Invoices with money still owed (pending, partial &amp; overdue), grouped by student<?= $scopeText ? ' · ' . esc($scopeText) : '' ?><?php if (!empty($noSemesterStats) && (int) $noSemesterStats['count'] > 0): ?> · <a href="<?= $listUrl(['semester_id' => 'none']) ?>" title="Included above; not linked to any semester"><?= esc(\App\Services\MetricRules::NO_SEMESTER_LABEL) ?>: <?= number_format((int) $noSemesterStats['count']) ?> invoices, $<?= number_format((float) $noSemesterStats['amount'], 2) ?></a><?php endif; ?></p>
      <?php else: ?>
        <h1 class="ivx-title">Invoices<?= help_button('admin.invoices') ?></h1>
        <p class="ivx-sub">Fee invoices, payments received and balances due<?= $scopeText ? ' · ' . esc(lcfirst($scopeText)) : '' ?><?php if (!empty($noSemesterStats) && (int) $noSemesterStats['all'] > 0): ?> · <a href="<?= $listUrl(['semester_id' => 'none']) ?>" title="Invoices not linked to any semester — included in All Semesters, shown here as their own group"><?= esc(\App\Services\MetricRules::NO_SEMESTER_LABEL) ?>: <?= number_format((int) $noSemesterStats['all']) ?> invoices<?= (float) $noSemesterStats['amount'] > 0 ? ', $' . number_format((float) $noSemesterStats['amount'], 2) . ' due' : '' ?></a><?php endif; ?></p>
      <?php endif; ?>
    </div>
    <?php $rmdN = count($remind['students'] ?? []); ?>
    <div class="ivx-act">
      <label class="ivx-sem" title="Semester"><i class="ri-calendar-2-line"></i>
        <select id="fcSemester" aria-label="Filter invoices by semester">
          <option value="active" <?= $isActiveScope ? 'selected' : '' ?> title="Every semester running today<?= $activeNames ? ': ' . esc(implode(', ', $activeNames), 'attr') : '' ?>">All Active Semesters<?= $activeNames ? ' (' . count($activeNames) . ')' : '' ?></option>
          <option value="all" <?= $semVal === 'all' ? 'selected' : '' ?> title="Every semester, including archived and past ones">All Semesters (incl. past)</option>
          <option value="none" <?= $isNoneScope ? 'selected' : '' ?> title="Invoices not linked to any semester (products, other charges)">No Semester</option>
          <?php foreach ($semesters as $sem): ?>
            <option value="<?= (int) $sem['id'] ?>" <?= !$isActiveScope && $selectedSemesterId === (int) $sem['id'] ? 'selected' : '' ?>><?= esc($sem['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if ($rmdN > 0): ?>
        <button type="button" class="ivx-btn" onclick="rmdOpen()" title="One reminder per student with a balance<?= in_array($cur, ['pending', 'partial', 'overdue'], true) ? ' on a ' . esc($cur, 'attr') . ' invoice' : '' ?> — a student with several unpaid invoices gets one email"><i class="ri-mail-send-line"></i> Remind <?= $rmdN ?> student<?= $rmdN === 1 ? '' : 's' ?></button>
      <?php endif; ?>
      <a href="<?= base_url('admin/invoices/create') ?>" class="ivx-btn ivx-btn-primary"><i class="ri-add-line"></i> New Invoice</a>
    </div>
  </section>

  <?php foreach (['success' => ['#d1fae5', '#065f46', 'ri-checkbox-circle-line'], 'error' => ['#fee2e2', '#b91c1c', 'ri-error-warning-line']] as $k => $st): if (session()->getFlashdata($k)): ?>
    <div class="ivx-flash" style="background:<?= $st[0] ?>;color:<?= $st[1] ?>;"><i class="<?= $st[2] ?>"></i><?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <?php if (!empty($isOutstanding)):
    // V5.7.019 — outstanding view: five plainly-labelled figures, all from
    // getOutstandingTotals() (the same query as the list and the reminders).
    // The balance is the remaining amount (billed − paid), never the billed value.
    $oT = $outstandingTotals ?? [];
    $oN = (int) ($oT['count'] ?? 0); $oS = (int) ($oT['students'] ?? 0); ?>
  <div class="ivx-osum" id="fcOutSummary">
    <div class="ivx-os main"><span class="v">$<?= number_format((float) ($oT['amount'] ?? 0), 2) ?></span><span class="l">Outstanding balance</span><span class="s">still owed (billed − paid)</span></div>
    <div class="ivx-os"><span class="v">$<?= number_format((float) ($oT['billed'] ?? 0), 2) ?></span><span class="l">Billed</span><span class="s">on these invoices</span></div>
    <div class="ivx-os"><span class="v">$<?= number_format((float) ($oT['paid'] ?? 0), 2) ?></span><span class="l">Paid so far</span><span class="s">on these invoices</span></div>
    <div class="ivx-os"><span class="v"><?= number_format($oN) ?></span><span class="l">Invoice<?= $oN === 1 ? '' : 's' ?></span><span class="s">with a balance</span></div>
    <div class="ivx-os"><span class="v"><?= number_format($oS) ?></span><span class="l">Student<?= $oS === 1 ? '' : 's' ?></span><span class="s">owing money</span></div>
  </div>
  <?php else: ?>
  <!-- KPIs — the status ones filter the list -->
  <?php
    // V5.7.016 — every tile counts exactly what its link lists.
    $kPending   = (int) ($stats['by_status']['pending'] ?? 0);
    $kCancelled = (int) ($stats['by_status']['cancelled'] ?? 0) + (int) ($stats['by_status']['refunded'] ?? 0);
    $kpis = [
      ['k-blue',  'ri-file-list-3-line',     number_format((int) $stats['all_count']),      'Total Invoices',  ($isActiveScope ? 'active semesters' : ($isNoneScope ? 'no semester' : ($selectedSemesterId === null ? 'all semesters' : 'in this semester'))) . ($kCancelled > 0 ? ' · ' . $kCancelled . ' cancelled' : ''), ''],
      ['k-amber', 'ri-time-line',            $money((float) ($outstandingTotals['amount'] ?? 0)), 'Outstanding', number_format((int) ($outstandingTotals['count'] ?? 0)) . ' invoice' . ((int) ($outstandingTotals['count'] ?? 0) === 1 ? '' : 's') . ' with a balance', 'outstanding'],
      ['k-red',   'ri-alarm-warning-line',   number_format((int) $stats['overdue_count']),  'Overdue',         '$' . number_format((float) $stats['overdue_amount'], 2), 'overdue'],
      ['k-slate', 'ri-hourglass-line',       number_format($kPending),                      'Pending',         'nothing paid yet',                           'pending'],
      ['k-royal', 'ri-bill-line',            $money($stats['total_billed']),                'Total Billed',    'gross value',                                null],
      ['k-green', 'ri-checkbox-circle-line', $money($stats['total_collected']),             'Collected',       'payments received',                          null],
      ['k-cyan',  'ri-line-chart-line',      $stats['collection_rate'] . '%',               'Collection Rate', 'collected ÷ billed',                         null],
      ['k-green', 'ri-checkbox-multiple-line', number_format((int) $stats['paid_count']),   'Paid Invoices',   'fully settled',                              'paid'],
    ];
  ?>
  <div class="ivx-kpis" id="fcKpis">
    <?php foreach ($kpis as [$tone, $ic, $val, $lbl, $sub, $st]):
        $inner = '<span class="ivx-kpi-ic"><i class="' . $ic . '"></i></span><span class="ivx-kpi-m"><span class="ivx-kpi-v" title="' . esc($val, 'attr') . '">' . esc($val) . '</span><span class="ivx-kpi-l">' . esc($lbl) . '</span><span class="ivx-kpi-s">' . esc($sub) . '</span></span>'; ?>
      <?php if ($st === null): ?>
        <div class="ivx-kpi <?= $tone ?>"><?= $inner ?></div>
      <?php else: ?>
        <a class="ivx-kpi <?= $tone ?> <?= $cur === $st ? 'on' : '' ?>" href="<?= $listUrl(['status' => $st]) ?>" title="Show <?= esc(strtolower($lbl), 'attr') ?>"><?= $inner ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
  <?php endif; /* outstanding summary vs KPI tiles */ ?>

  <?= $this->include('partials/saved_views') ?>
  <form method="get" class="ivx-bar" action="<?= base_url('admin/invoices') ?>">
    <input type="hidden" name="semester_id" id="fcSemesterHidden" value="<?= esc((string) $semVal, 'attr') ?>">
    <label class="ivx-search"><i class="ri-search-line"></i>
      <input type="search" name="search" value="<?= esc($filters['search'] ?? '', 'attr') ?>" placeholder="Search invoice # or student" aria-label="Search invoice number or student">
    </label>
    <select name="status" aria-label="Filter by invoice status">
      <option value="">All statuses</option>
      <option value="outstanding" <?= $cur === 'outstanding' ? 'selected' : '' ?>>Outstanding (balance due)</option>
      <option value="unpaid" <?= $cur === 'unpaid' ? 'selected' : '' ?>>Unpaid (pending + partial)</option>
      <?php foreach (['pending', 'partial', 'paid', 'overdue', 'cancelled'] as $s): ?>
        <option value="<?= $s ?>" <?= $cur === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="invoice_type" aria-label="Filter by invoice type">
      <option value="">All types</option>
      <?php foreach ($types as $tk => $tl): ?>
        <option value="<?= esc($tk, 'attr') ?>" <?= ($filters['invoice_type'] ?? '') === $tk ? 'selected' : '' ?>><?= esc($tl) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="date" value="<?= esc($filters['date'] ?? $filters['date_from'] ?? '', 'attr') ?>" aria-label="Filter by invoice date">
    <button type="submit" class="ivx-btn ivx-btn-primary"><i class="ri-filter-3-line"></i> Filter</button>
    <a href="<?= base_url('admin/invoices') ?>?semester_id=<?= esc((string) $semVal, 'url') ?>" class="ivx-btn">Clear</a>
  </form>

  <div class="ivx-card" id="fcTable">
    <?php if (empty($invoices)): ?>
      <div class="ivx-empty">
        <i class="ri-file-list-3-line"></i>
        <h4><?= ($filters['search'] ?? '') !== '' || $cur !== '' || !empty($filters['invoice_type']) || !empty($filters['date']) ? 'No invoices match these filters' : 'No invoices yet' ?></h4>
        <p style="margin:0 0 14px;">Invoices are created automatically when students enroll, or add one with New Invoice.</p>
        <a href="<?= base_url('admin/invoices/create') ?>" class="ivx-btn ivx-btn-primary"><i class="ri-add-line"></i> New Invoice</a>
      </div>
    <?php else: ?>
      <div class="ivx-head">
        <span>Invoice</span><span>Student</span><span class="ivx-c-cls">Class · Semester</span><span class="r">Billed</span><span class="r">Paid</span><span class="r">Balance</span><span>Status</span><span></span>
      </div>
      <?php
        // Outstanding view arrives grouped by student; every other list is one invoice per group.
        $groups = $groups ?? array_map(static fn ($i) => ['items' => [$i]], $invoices);
        foreach ($groups as $g):
          $multi = count($g['items']) > 1;
          if ($multi):
            $g0  = $g['items'][0];
            $gN  = count($g['items']);
            $gB  = array_sum(array_map(static fn ($i) => (float) ($i['payable_amount'] ?? 0), $g['items']));
            $gP  = array_sum(array_map(static fn ($i) => (float) ($i['paid_amount'] ?? 0), $g['items']));
            $gD  = array_sum(array_map(static fn ($i) => (float) ($i['due_amount'] ?? 0), $g['items']));
            $gMeta = implode(' · ', array_filter([$g0['student_login_id'] ?? '', student_meta($g0['student_dob'] ?? null, $g0['student_grade'] ?? null)]));
      ?>
        <div class="ivx-grp">
          <div class="ivx-row ivx-ghead">
            <div class="ivx-c-bill"><span class="ivx-gcount"><i class="ri-stack-line"></i> <?= $gN ?> unpaid invoices</span></div>
            <div class="ivx-c-who" style="min-width:0;">
              <?php if (!empty($g0['student_id'])): ?>
                <a class="ivx-name" href="<?= base_url('admin/students/view/' . (int) $g0['student_id']) ?>"><?= esc($g0['student_name'] ?? 'Unassigned') ?></a>
              <?php else: ?><span class="ivx-name"><?= esc($g0['student_name'] ?? 'Unassigned') ?></span><?php endif; ?>
              <?php if ($gMeta !== ''): ?><div class="ivx-meta"><?= esc($gMeta) ?></div><?php endif; ?>
            </div>
            <div class="ivx-info">
              <div class="ivx-c-cls ivx-gph"><span class="ivx-gtot">Student total</span></div>
              <div class="r" data-l="Total billed"><span class="ivx-amt">$<?= number_format($gB, 2) ?></span></div>
              <div class="r" data-l="Total paid"><span class="ivx-amt <?= $gP > 0 ? 'ivx-paid' : 'ivx-zero' ?>">$<?= number_format($gP, 2) ?></span></div>
              <div class="r" data-l="Total outstanding"><span class="ivx-amt ivx-due">$<?= number_format($gD, 2) ?></span></div>
              <div class="ivx-gph"></div>
            </div>
            <div class="ivx-acts ivx-gph"></div>
          </div>
      <?php endif;
        foreach ($g['items'] as $inv):
          $iid    = (int) $inv['id'];
          $bill   = $inv['bill_id'] ?: ('#' . $iid);
          $billed = (float) ($inv['payable_amount'] ?? 0);
          $paid   = (float) ($inv['paid_amount'] ?? 0);
          $due    = (float) ($inv['due_amount'] ?? ($billed - $paid));
          $st     = (string) $inv['status'];
          $open   = in_array($st, ['pending', 'partial', 'overdue'], true);
          $isClassFee = $inv['invoice_type'] === 'class_fee' && !empty($inv['enrollment_id']) && (float) ($inv['class_fee'] ?? 0) > 0;
          $hasDisc = $isClassFee && (float) ($inv['enr_discount'] ?? 0) > 0.0001;
          $discLbl = $hasDisc ? \App\Libraries\EnrollmentDiscount::label($inv['enr_discount'], $inv['enr_discount_type'] ?? null) : '';
          $late   = !empty($inv['due_date']) && $open && $inv['due_date'] < date('Y-m-d');
          $meta   = implode(' · ', array_filter([$inv['student_login_id'] ?? '', student_meta($inv['student_dob'] ?? null, $inv['student_grade'] ?? null)]));
          $dData  = [
              'id' => $iid, 'bill' => $bill, 'student' => $inv['student_name'] ?? '', 'type' => $typeLbl($inv['invoice_type']),
              'billed' => $billed, 'paid' => $paid, 'isClass' => $isClassFee, 'classFee' => (float) ($inv['class_fee'] ?? 0),
              'className' => $inv['class_name'] ?? '', 'disc' => (float) ($inv['enr_discount'] ?? 0), 'discType' => $inv['enr_discount_type'] ?? 'percent',
          ];
      ?>
        <div class="ivx-row is-<?= esc($st, 'attr') ?><?= $multi ? ' is-child' : '' ?>">
          <div class="ivx-c-bill">
            <a class="ivx-bill" href="<?= base_url('admin/invoices/view/' . $iid) ?>"><?= esc($bill) ?></a>
            <span class="ivx-type"><?= esc($typeLbl($inv['invoice_type'])) ?></span>
          </div>
          <div class="ivx-c-who" style="min-width:0;">
            <?php if (!empty($inv['student_id'])): ?>
              <a class="ivx-name" href="<?= base_url('admin/students/view/' . (int) $inv['student_id']) ?>"><?= esc($inv['student_name'] ?? 'Unassigned') ?></a>
            <?php else: ?><span class="ivx-name"><?= esc($inv['student_name'] ?? 'Unassigned') ?></span><?php endif; ?>
            <?php if ($meta !== ''): ?><div class="ivx-meta"><?= esc($meta) ?></div><?php endif; ?>
            <?php if (!empty($inv['class_name'])): ?><div class="ivx-meta ivx-meta-cls" title="<?= esc($inv['class_name'] . ' · ' . ($inv['semester_name'] ?? ''), 'attr') ?>"><?= esc($inv['class_name']) ?></div><?php endif; ?>
          </div>
          <div class="ivx-info">
            <div class="ivx-cls ivx-c-cls" data-l="Class · Semester" style="min-width:0;">
              <b><?= esc($inv['class_name'] ?: '—') ?></b>
              <span><?= esc($inv['semester_name'] ?? '') ?: '&nbsp;' ?></span>
            </div>
            <div class="r" data-l="Billed"><span class="ivx-amt">$<?= number_format($billed, 2) ?></span><?php if ($hasDisc): ?><span class="ivx-off" title="Enrollment discount"><?= esc($discLbl) ?> off</span><?php endif; ?></div>
            <div class="r" data-l="Paid"><span class="ivx-amt <?= $paid > 0 ? 'ivx-paid' : 'ivx-zero' ?>">$<?= number_format($paid, 2) ?></span></div>
            <div class="r" data-l="Balance"><span class="ivx-amt <?= $due > 0 ? 'ivx-due' : 'ivx-zero' ?>">$<?= number_format($due, 2) ?></span></div>
            <div data-l="Status">
              <span class="ivx-badge s-<?= esc($st, 'attr') ?>"><?= esc(ucfirst($st)) ?></span>
              <?php if (!empty($inv['due_date'])): ?><span class="ivx-dd <?= $late ? 'late' : '' ?>">Due <?= date('M j, Y', strtotime($inv['due_date'])) ?></span><?php endif; ?>
            </div>
          </div>
          <div class="ivx-acts">
            <button type="button" class="ivx-ib ivx-more" aria-haspopup="true" aria-expanded="false" aria-label="More actions for invoice <?= esc($bill, 'attr') ?>" title="Discount &amp; more" onclick="ivMenu(event, <?= $iid ?>)"><i class="ri-more-2-fill"></i></button>
            <div class="ivx-menu" id="ivMenu<?= $iid ?>" role="menu">
              <a role="menuitem" href="<?= base_url('admin/invoices/view/' . $iid) ?>"><i class="ri-file-text-line"></i> View invoice</a>
              <?php if ($open && (int) ($inv['pending_verify'] ?? 0) === 0): ?>
                <button type="button" role="menuitem" class="ok" data-disc='<?= esc(json_encode($dData), 'attr') ?>' onclick="ivCloseMenus();ivDiscOpen(this)"><i class="ri-price-tag-3-line"></i> Give discount</button>
              <?php elseif ($open): ?>
                <span class="muted" role="menuitem" aria-disabled="true"><i class="ri-price-tag-3-line"></i> Discount after the pending payment is verified</span>
              <?php endif; ?>
              <?php if (!empty($inv['student_id'])): ?>
                <a role="menuitem" href="<?= base_url('admin/students/view/' . (int) $inv['student_id']) ?>#svPay"><i class="ri-user-3-line"></i> Student 360 · payments</a>
              <?php endif; ?>
              <?php if ($st !== 'cancelled' && $paid == 0): ?>
                <hr>
                <form method="post" action="<?= base_url('admin/invoices/cancel/' . $iid) ?>" onsubmit="return confirm(<?= esc(json_encode('Cancel invoice ' . $bill . '?'), 'attr') ?>);">
                  <?= csrf_field() ?>
                  <button type="submit" role="menuitem" class="danger"><i class="ri-close-circle-line"></i> Cancel invoice</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; if ($multi): ?></div><?php endif; endforeach; ?>

      <div class="ivx-pager">
        <?php if (!empty($groupPager)): $gInv = (int) $groupPager['invoices']; ?>
          <div class="ivx-pager-info">Showing <?= number_format($from) ?>–<?= number_format($to) ?> of <?= number_format($total) ?> student<?= $total === 1 ? '' : 's' ?> · <?= number_format($gInv) ?> invoice<?= $gInv === 1 ? '' : 's' ?></div>
          <?= $groupPager['links'] ?>
        <?php else: ?>
          <div class="ivx-pager-info">Showing <?= number_format($from) ?>–<?= number_format($to) ?> of <?= number_format($total) ?> invoice<?= $total === 1 ? '' : 's' ?></div>
          <?php if (!empty($pager) && $total > $perPage): ?><?= $pager->links('default', 'np_full') ?><?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- V5.7.011 — Give discount -->
<div class="ivd-ov" id="ivdOv" role="dialog" aria-modal="true" aria-labelledby="ivdTitle">
  <form class="ivd" id="ivdForm" onsubmit="return ivDiscSave(event)">
    <div class="ivd-hd">
      <span class="ivd-ic"><i class="ri-price-tag-3-line"></i></span>
      <div style="min-width:0;"><h3 id="ivdTitle">Give discount</h3><p id="ivdSub"></p></div>
    </div>
    <div class="ivd-bd">
      <div class="ivd-facts">
        <div><small>Billed</small><b id="ivdBilled"></b></div>
        <div><small>Paid</small><b id="ivdPaid"></b></div>
        <div><small>Balance</small><b id="ivdDue"></b></div>
      </div>
      <span class="ivd-lbl" id="ivdLbl">Discount</span>
      <div class="ivd-in">
        <div class="ivd-seg" role="group" aria-label="Discount type">
          <button type="button" data-t="percent" aria-pressed="true">%</button>
          <button type="button" data-t="amount" aria-pressed="false">$</button>
        </div>
        <input type="number" id="ivdVal" min="0" step="0.01" inputmode="decimal" placeholder="e.g. 10" aria-labelledby="ivdLbl" required>
      </div>
      <p class="ivd-note" id="ivdNote"></p>
      <div class="ivd-prev" id="ivdPrev" hidden></div>
    </div>
    <div class="ivd-ft">
      <button type="button" class="ivx-btn" onclick="ivDiscClose()">Cancel</button>
      <button type="submit" class="ivx-btn ivx-btn-primary" id="ivdSave"><i class="ri-check-line"></i> Apply discount</button>
    </div>
  </form>
</div>

<?php /* V3.4.001 — shared dialog (also used by admin/product-rentals). */ ?>
<?= view('partials/remind_dialog', ['rmd' => [
    'students'    => $remind['students'] ?? [],
    'summary'     => $remind['summary'] ?? [],
    'action'      => base_url('admin/invoices/remind'),
    'hidden'      => ['semester_id' => $semVal, 'status' => $cur],   // V5.7.021 — send uses the list's status filter
    'scopePrefix' => $isActiveScope ? 'Scope:' : (!empty($remind['scopeLabel']) ? 'Semester:' : 'Scope:'),
    'scopeLabel'  => !empty($remind['scopeLabel']) ? $remind['scopeLabel'] : 'All semesters',
    'scopeNote'   => !empty($remind['scopeLabel']) ? '' : (in_array($cur, ['pending', 'partial', 'overdue'], true) ? '(' . $cur . ' invoices only)' : '(every student with a balance due)'),
    'note'        => 'One reminder per student, covering all their unpaid invoices. Each student gets an in-app notification and an email to the parent address on file with the amount due and a <strong>Pay / View Fees</strong> link. Each reminder lists that student\'s unpaid invoices in this scope and their combined balance. Paid, cancelled and refunded invoices are not included.',
    'emailReady'  => $remind['emailReady'] ?? false,
    'lastSent'    => $remind['lastSent'] ?? null,
    'link'        => ['url' => base_url('admin/reminders'), 'text' => 'Open Payment Reminders page →'],
]]) ?>

<script>
/* semester change keeps search / status / type / date (same behaviour as before) */
(function () {
  var sel = document.getElementById('fcSemester'); if (!sel) return;
  sel.addEventListener('change', function () {
    var hidden = document.getElementById('fcSemesterHidden'); hidden.value = sel.value;
    ['fcKpis', 'fcOutSummary', 'fcTable'].forEach(function (id) { var el = document.getElementById(id); if (el) el.style.opacity = '.45'; });
    hidden.form.submit();
  });
})();

/* row ⋮ menu — fixed-positioned, follows its button on scroll */
var ivOpenBtn = null;
function ivCloseMenus(){ ivOpenBtn = null; document.querySelectorAll('.ivx-menu.open').forEach(function(m){ m.classList.remove('open'); }); document.querySelectorAll('.ivx-more[aria-expanded="true"]').forEach(function(b){ b.setAttribute('aria-expanded','false'); }); }
function ivPlace(btn, m){
  var r = btn.getBoundingClientRect(), w = m.offsetWidth, h = m.offsetHeight;
  if (r.bottom < 0 || r.top > innerHeight) { ivCloseMenus(); return; }
  var left = Math.max(8, Math.min(r.right - w, innerWidth - w - 8));
  var top = r.bottom + 6; if (top + h > innerHeight - 8) top = Math.max(8, r.top - h - 6);
  m.style.left = left + 'px'; m.style.top = top + 'px';
}
function ivMenu(e, id){
  e.stopPropagation();
  var btn = e.currentTarget, m = document.getElementById('ivMenu' + id), was = m.classList.contains('open');
  ivCloseMenus(); if (was) return;
  m.classList.add('open'); btn.setAttribute('aria-expanded','true'); ivOpenBtn = btn; ivPlace(btn, m);
  var first = m.querySelector('a,button'); if (first) first.focus({preventScroll:true});
}
document.addEventListener('click', function(e){ if (!e.target.closest('.ivx-menu')) ivCloseMenus(); });
document.addEventListener('keydown', function(e){
  if (e.key === 'Escape' && document.getElementById('ivdOv').classList.contains('open')) { ivDiscClose(); return; }
  var m = document.querySelector('.ivx-menu.open'); if (!m) return;
  if (e.key === 'Escape') { var b = ivOpenBtn; ivCloseMenus(); if (b) b.focus(); }
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var it = Array.prototype.slice.call(m.querySelectorAll('a,button')), i = it.indexOf(document.activeElement); it[(i + (e.key === 'ArrowDown' ? 1 : -1) + it.length) % it.length].focus(); }
});
function ivFollow(){ var m = document.querySelector('.ivx-menu.open'); if (m && ivOpenBtn) ivPlace(ivOpenBtn, m); }
window.addEventListener('scroll', ivFollow, true); window.addEventListener('resize', ivFollow);

/* Give discount */
var ivD = null, ivT = 'percent';
function ivUsd(n){ return '$' + (Math.round(n * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
function ivLbl(v, t){ return t === 'amount' ? ivUsd(v).replace(/\.00$/, '') : (Math.round(v * 100) / 100) + '%'; }
function ivSetType(t){ ivT = t; document.querySelectorAll('.ivd-seg button').forEach(function(b){ b.setAttribute('aria-pressed', b.dataset.t === t ? 'true' : 'false'); }); var v = document.getElementById('ivdVal'); v.max = t === 'percent' ? 100 : ''; v.placeholder = t === 'percent' ? 'e.g. 10' : 'e.g. 25.00'; ivPreview(); }
document.querySelectorAll('.ivd-seg button').forEach(function(b){ b.addEventListener('click', function(){ ivSetType(b.dataset.t); document.getElementById('ivdVal').focus(); }); });
function ivDiscOpen(btn){
  ivD = JSON.parse(btn.getAttribute('data-disc'));
  document.getElementById('ivdTitle').textContent = 'Give discount · ' + ivD.bill;
  document.getElementById('ivdSub').textContent = ivD.student + ' · ' + ivD.type + (ivD.isClass && ivD.className ? ' · ' + ivD.className : '');
  document.getElementById('ivdBilled').textContent = ivUsd(ivD.billed);
  document.getElementById('ivdPaid').textContent = ivUsd(ivD.paid);
  document.getElementById('ivdDue').textContent = ivUsd(ivD.billed - ivD.paid);
  document.getElementById('ivdNote').innerHTML = ivD.isClass
    ? 'Worked out from the class fee <b>' + ivUsd(ivD.classFee) + '</b> and saved on the enrollment, so it stays if the invoice is re-priced later. It <b>replaces</b> the current discount' + (ivD.disc > 0 ? ' (<b>' + ivLbl(ivD.disc, ivD.discType) + '</b>)' : ' (none)') + '. Enter 0 to remove it.'
    : 'Taken off the current invoice amount <b>' + ivUsd(ivD.billed) + '</b>.';
  var v = document.getElementById('ivdVal');
  if (ivD.isClass && ivD.disc > 0) { ivSetType(ivD.discType === 'amount' ? 'amount' : 'percent'); v.value = ivD.disc; } else { ivSetType('percent'); v.value = ''; }
  v.min = ivD.isClass ? 0 : 0.01;
  ivPreview();
  document.getElementById('ivdSave').disabled = false; document.getElementById('ivdSave').innerHTML = '<i class="ri-check-line"></i> Apply discount';
  document.getElementById('ivdOv').classList.add('open'); setTimeout(function(){ v.focus(); v.select(); }, 30);
}
function ivDiscClose(){ document.getElementById('ivdOv').classList.remove('open'); ivD = null; }
document.getElementById('ivdOv').addEventListener('click', function(e){ if (e.target === this) ivDiscClose(); });
document.getElementById('ivdVal').addEventListener('input', ivPreview);
function ivCalc(){
  var raw = document.getElementById('ivdVal').value.trim(); if (raw === '' || isNaN(raw)) return null;
  var v = Math.max(0, parseFloat(raw)), base = ivD.isClass ? ivD.classFee : ivD.billed, pay;
  if (ivT === 'percent') { if (v > 100) return { err: 'A percentage discount must be between 0% and 100%.' }; pay = base * (1 - v / 100); }
  else { if (v > base + 0.001) return { err: 'The discount cannot be more than ' + ivUsd(base) + '.' }; pay = base - v; }
  pay = Math.round(pay * 100) / 100;
  if (!ivD.isClass && v <= 0) return { err: 'Enter a discount greater than 0.' };
  if (pay <= 0) return { err: 'A discount cannot bring the invoice to $0 — cancel the invoice to waive it.' };
  if (pay < ivD.paid - 0.005) return { err: 'That makes the invoice ' + ivUsd(pay) + ', less than the ' + ivUsd(ivD.paid) + ' already paid.' };
  return { v: v, pay: pay };
}
function ivPreview(){
  if (!ivD) return;
  var p = document.getElementById('ivdPrev'), c = ivCalc(), save = document.getElementById('ivdSave');
  if (!c) { p.hidden = true; save.disabled = true; return; }
  p.hidden = false;
  if (c.err) { p.className = 'ivd-prev bad'; p.textContent = c.err; save.disabled = true; return; }
  var bal = Math.round((c.pay - ivD.paid) * 100) / 100;
  p.className = 'ivd-prev';
  p.innerHTML = 'New amount <b>' + ivUsd(c.pay) + '</b> (was ' + ivUsd(ivD.billed) + ') · balance <b>' + ivUsd(bal) + '</b>' + (bal <= 0 ? ' — fully paid' : '');
  save.disabled = false;
}
async function ivDiscSave(e){
  e.preventDefault(); if (!ivD) return false;
  var c = ivCalc(); if (!c || c.err) return false;
  var btn = document.getElementById('ivdSave'), meta = document.querySelector('meta[name="csrf-token"]');
  btn.disabled = true; btn.textContent = 'Saving…';
  var fd = new FormData(); fd.append('discount', document.getElementById('ivdVal').value.trim()); fd.append('discount_type', ivT);
  if (meta) fd.append(meta.dataset.name, meta.content);
  try {
    var r = await fetch('<?= base_url('admin/invoices/discount') ?>/' + ivD.id, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    var d = await r.json();
    if (d.csrf && meta) { meta.content = d.csrf; document.querySelectorAll('input[name="' + meta.dataset.name + '"]').forEach(function(i){ i.value = d.csrf; }); }
    if (!d.ok) { var p = document.getElementById('ivdPrev'); p.hidden = false; p.className = 'ivd-prev bad'; p.textContent = d.msg || 'Could not save the discount.'; btn.disabled = false; btn.innerHTML = '<i class="ri-check-line"></i> Apply discount'; return false; }
    location.reload();
  } catch (err) {
    var p2 = document.getElementById('ivdPrev'); p2.hidden = false; p2.className = 'ivd-prev bad'; p2.textContent = 'Could not save the discount. Please try again.';
    btn.disabled = false; btn.innerHTML = '<i class="ri-check-line"></i> Apply discount';
  }
  return false;
}
</script>
<?= $this->endSection() ?>
