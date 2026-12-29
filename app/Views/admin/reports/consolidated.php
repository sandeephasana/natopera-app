<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<link href="<?= base_url('assets/vendor/datatables.net-bs5/css/dataTables.bootstrap5.min.css') ?>" rel="stylesheet" type="text/css">
<link href="<?= base_url('assets/vendor/datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css') ?>" rel="stylesheet" type="text/css">
<style>
.cr{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:20px 24px 55px;color:var(--text-primary);}
.cr h2{font-size:24px;font-weight:900;margin:0 0 2px;}.cr .sub{font-size:14.5px;color:var(--text-secondary);margin-bottom:16px;}
.cr-bar{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;box-shadow:var(--shadow-card);padding:14px 16px;margin-bottom:14px;}
.cr-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;}
@media(max-width:1100px){.cr-grid{grid-template-columns:repeat(3,minmax(0,1fr));}}
@media(max-width:640px){.cr-grid{grid-template-columns:1fr;}.cr{padding:14px 12px 40px;}}
.cr-bar label{display:block;font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px;}
.cr-bar label i{color:#dc2626;font-style:normal;}
.cr-bar select,.cr-ms-btn{width:100%;border:1.5px solid var(--border-field);border-radius:9px;padding:8px 10px;font-size:14.5px;font-family:inherit;background:var(--bg-field);color:var(--text-primary);box-sizing:border-box;height:38px;}
.cr-actions{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;align-items:center;}
.cr-btn{display:inline-flex;align-items:center;gap:6px;border:none;border-radius:9px;padding:9px 15px;font-size:14.5px;font-weight:800;cursor:pointer;text-decoration:none;font-family:inherit;}
.cr-go{background:var(--accent-grad);color:#fff;}
.cr-clear{background:var(--border-subtle);color:var(--text-body);}
.cr-x{background:var(--bg-card);border:1px solid var(--border-3);color:var(--text-body);}
.cr-pending{font-size:13.5px;color:#b45309;font-weight:700;display:none;}
/* class multi-select */
.cr-ms{position:relative;}
.cr-ms-btn{text-align:left;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:6px;}
.cr-ms-btn span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.cr-ms-pop{display:none;position:absolute;z-index:60;top:calc(100% + 4px);left:0;min-width:100%;width:max-content;max-width:min(420px,92vw);background:var(--bg-card);border:1px solid var(--border-color);border-radius:11px;box-shadow:0 14px 34px rgba(40, 95, 120,.18);padding:8px;}
.cr-ms.open .cr-ms-pop{display:block;}
.cr-ms-pop input[type=search]{width:100%;border:1.5px solid var(--border-field);border-radius:8px;padding:6px 8px;font-size:14.5px;margin-bottom:6px;box-sizing:border-box;}
.cr-ms-list{max-height:260px;overflow:auto;}
.cr-ms-list label{display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:14.5px;font-weight:600;color:var(--text-primary);padding:5px 6px;border-radius:7px;margin:0;cursor:pointer;}
.cr-ms-list label:hover{background:var(--bg-hover);}
.cr-ms-tools{display:flex;justify-content:space-between;gap:8px;border-top:1px solid var(--border-2);margin-top:6px;padding-top:6px;}
.cr-ms-tools button{border:none;background:none;color:var(--accent-text);font-weight:800;font-size:14px;cursor:pointer;font-family:inherit;}
/* summary */
.cr-kpis{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:10px;margin-bottom:14px;}
@media(max-width:1200px){.cr-kpis{grid-template-columns:repeat(4,minmax(0,1fr));}}
@media(max-width:640px){.cr-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}}
.cr-kpi{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:12px 14px;box-shadow:var(--shadow-card);}
.cr-kpi .v{font-size:20px;font-weight:900;color:var(--accent);line-height:1.1;}
.cr-kpi .l{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;margin-top:5px;}
.cr-kpi.ok .v{color:#059669}.cr-kpi.bad .v{color:#dc2626}.cr-kpi.warn .v{color:#b45309}
/* table card */
.cr-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;box-shadow:var(--shadow-card);padding:12px 14px;}
.cr-alert{display:none;border-radius:10px;padding:10px 14px;margin-bottom:10px;font-size:14.5px;font-weight:700;}
.cr-alert.err{display:block;background:#fee2e2;color:#991b1b;}
.cr-alert.warn{display:block;background:#fef3c7;color:#92400e;}
.cr-exp{position:relative;display:inline-block;}
.cr-exp-menu{display:none;position:absolute;right:0;top:calc(100% + 4px);z-index:70;background:var(--bg-card);border:1px solid var(--border-color);border-radius:11px;box-shadow:0 14px 34px rgba(40, 95, 120,.18);min-width:220px;padding:6px;}
.cr-exp.open .cr-exp-menu{display:block;}
.cr-exp-menu button{display:flex;width:100%;align-items:center;gap:8px;border:none;background:none;text-align:left;padding:8px 10px;border-radius:8px;font-size:14.5px;font-weight:700;color:var(--text-primary);cursor:pointer;font-family:inherit;}
.cr-exp-menu button:hover{background:var(--bg-hover);}
.cr-exp-menu hr{border:none;border-top:1px solid var(--border-2);margin:4px 0;}
/* ── table area (redesign: one scroll box, sticky header, frozen identity columns) ── */
.cr-card{padding:0;overflow:hidden;}
.cr-tools{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:12px 14px;border-bottom:1px solid var(--border-2);}
.cr-tools .dataTables_length,.cr-tools .dataTables_filter,.cr-tools .dt-buttons{margin:0;}
.cr-tools .dataTables_length label,.cr-tools .dataTables_filter label{display:flex;align-items:center;gap:6px;margin:0;font-size:14.5px;font-weight:700;color:var(--text-secondary);}
.cr-tools select,.cr-tools input[type=search]{border:1.5px solid var(--border-field)!important;border-radius:9px!important;padding:6px 10px!important;font-size:14.5px!important;font-family:inherit;background:var(--bg-field);color:var(--text-primary);height:34px;margin:0!important;}
.cr-tools input[type=search]{width:min(300px,70vw)!important;}
.cr-colpick-btn{display:inline-flex;align-items:center;gap:6px;border:1.5px solid var(--border-field);background:var(--bg-card);color:var(--text-primary);border-radius:9px;font-size:14.5px;font-weight:800;height:34px;padding:0 12px;cursor:pointer;font-family:inherit;white-space:nowrap;}
.cr-colpick-btn:hover,.cr-colpick-btn[aria-expanded="true"]{border-color:#0ea5e9;color:#0369a1;}
.cr-colpick-btn b{background:#e0f2fe;color:#0369a1;border-radius:999px;padding:1px 8px;font-size:13px;}
.cr-colpick{display:none;position:fixed;z-index:1080;background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;box-shadow:0 18px 44px rgba(17, 17, 17,.22);padding:10px;flex-direction:column;gap:8px;overflow:hidden;}
.cr-colpick.open{display:flex;}
.cr-colpick-hd{display:flex;align-items:baseline;justify-content:space-between;gap:8px;padding:2px 4px;}
.cr-colpick-hd b{font-size:15.5px;color:var(--text-primary);}
.cr-colpick-hd span{font-size:13.5px;color:var(--text-secondary);}
.cr-colpick input[type=search]{border:1.5px solid var(--border-field);border-radius:8px;padding:7px 9px;font-size:14.5px;font-family:inherit;background:var(--bg-field);color:var(--text-primary);}
.cr-colpick-list{overflow:auto;flex:1 1 auto;min-height:0;padding-right:2px;}
.cr-colpick-g{margin-bottom:6px;}
.cr-colpick-gh{font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);padding:6px 6px 4px;display:flex;align-items:center;gap:6px;position:sticky;top:0;background:var(--bg-card);}
.cr-colpick-gh::before{content:"";width:9px;height:9px;border-radius:3px;background:var(--g);}
.cr-colpick label{display:flex;align-items:center;gap:9px;padding:6px 8px;border-radius:8px;font-size:15px;font-weight:600;color:var(--text-primary);cursor:pointer;margin:0;text-transform:none;letter-spacing:0;}
.cr-colpick label:hover{background:var(--bg-hover);}
.cr-colpick label input{width:16px;height:16px;accent-color:#0ea5e9;flex:0 0 auto;margin:0;}
.cr-colpick-ft{display:flex;gap:8px;align-items:center;border-top:1px solid var(--border-2);padding-top:8px;}
.cr-colpick-ft button{border:none;background:none;color:var(--accent-text,#0369a1);font-weight:800;font-size:14.5px;cursor:pointer;font-family:inherit;padding:4px 6px;}
.cr-colpick-ft .cr-colpick-done{margin-left:auto;background:#111111;color:#fff;border-radius:8px;padding:6px 14px;}
.cr-tools .dt-buttons .btn{border:1.5px solid var(--border-field);background:var(--bg-card);color:var(--text-primary);border-radius:9px;font-size:14.5px;font-weight:800;height:34px;padding:0 12px;}
.cr-legend{display:flex;gap:6px;flex-wrap:wrap;margin-left:auto;}
.cr-legend span{display:inline-flex;align-items:center;gap:5px;font-size:13px;font-weight:700;color:var(--text-secondary);}
.cr-legend span::before{content:"";width:10px;height:10px;border-radius:3px;background:var(--g);}
.cr-tools .dataTables_filter{margin-left:0;}
.cr-scroll{overflow:auto;max-height:calc(100vh - 230px);min-height:260px;position:relative;}
table#crTable{width:max-content!important;min-width:100%;margin:0!important;border-collapse:separate!important;border-spacing:0;font-size:14.5px;font-variant-numeric:tabular-nums;}
table#crTable thead th{position:sticky;top:0;z-index:3;background:var(--bg-card-2);color:var(--text-secondary);font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.45px;white-space:nowrap;padding:12px 26px 10px 12px!important;border-bottom:1px solid var(--border-color)!important;border-top:3px solid var(--g,transparent)!important;}
table#crTable tbody td{padding:10px 12px!important;white-space:nowrap;max-width:280px;overflow:hidden;text-overflow:ellipsis;border-top:none!important;border-bottom:1px solid var(--border-2)!important;background:var(--bg-card);color:var(--text-primary);}
table#crTable tbody tr:nth-child(even) td{background:var(--bg-card-2);}
table#crTable tbody tr:hover td{background:var(--bg-hover);}
table#crTable td.num{text-align:right;}
table#crTable td.c-name{font-weight:800;}
table#crTable td.c-id{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13.5px;color:var(--text-secondary);}
/* frozen columns: solid background + edge shadow so nothing shows through */
table#crTable .stk{position:sticky;z-index:2;}
table#crTable thead th.stk{z-index:4;}
table#crTable .stk-last{box-shadow:6px 0 8px -6px rgba(17, 17, 17,.22);}
table#crTable thead th.sorting:before,table#crTable thead th.sorting:after,table#crTable thead th.sorting_asc:before,table#crTable thead th.sorting_asc:after,table#crTable thead th.sorting_desc:before,table#crTable thead th.sorting_desc:after{right:8px!important;}
.cr-pill{display:inline-flex;align-items:center;gap:5px;border-radius:999px;padding:2px 9px;font-size:13px;font-weight:800;}
.cr-pill::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor;}
.p-paid{background:#d1fae5;color:#065f46}.p-partial{background:#fef3c7;color:#92400e}.p-overdue{background:#fee2e2;color:#991b1b}
.p-unpaid{background:#ffedd5;color:#9a3412}.p-none{background:var(--bg-card-2);color:var(--text-secondary)}
.p-active{background:#e0f2fe;color:#075985}.p-muted{background:var(--bg-card-2);color:var(--text-secondary)}
.cr-neg{color:#dc2626;font-weight:800}.cr-pos{color:#059669;font-weight:700}.cr-dim{color:var(--text-secondary)}
.cr-att{display:inline-flex;align-items:center;gap:6px;}
.cr-att i{display:inline-block;width:44px;height:6px;border-radius:4px;background:var(--border-2);overflow:hidden;position:relative;}
.cr-att i b{position:absolute;left:0;top:0;bottom:0;background:var(--c);}
.cr-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 14px;border-top:1px solid var(--border-2);}
.cr-foot .dataTables_info{padding:0!important;font-size:14px;color:var(--text-secondary);}
.cr-foot .pagination{margin:0!important;}
.cr-foot .page-link{border-radius:8px!important;margin:0 2px;font-size:14px;font-weight:700;color:var(--accent-text);}
.cr-foot .page-item.active .page-link{background:var(--accent);border-color:var(--accent);color:#fff;}
@media(max-width:640px){.cr-foot{flex-direction:column;align-items:stretch;}.cr-foot .dataTables_info{text-align:center;}.cr-foot .dataTables_paginate{display:flex;justify-content:center;}.cr-foot .pagination{flex-wrap:nowrap;display:flex!important;margin:0!important;}.cr-foot li.paginate_button{display:list-item!important;font-size:inherit!important;}.cr-foot .page-link{min-width:36px;text-align:center;padding:7px 8px;margin:0 1px;}}
.cr-note{font-size:13px;color:var(--text-secondary);padding:0 14px 12px;}
div.dataTables_processing{position:absolute!important;top:60px!important;left:50%!important;transform:translateX(-50%);margin:0!important;width:auto!important;padding:10px 18px!important;z-index:6;background:var(--bg-card)!important;border:1px solid var(--border-color);border-radius:10px;box-shadow:var(--shadow-card);font-weight:800;font-size:14.5px;}
div.dataTables_processing>div:last-child{display:none;}
.cr-kpi{display:flex;gap:10px;align-items:center;}
.cr-kpi .ic{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:19px;flex:0 0 auto;background:var(--accent-light);color:var(--accent-text);}
.cr-kpi.ok .ic{background:#d1fae5;color:#059669}.cr-kpi.bad .ic{background:#fee2e2;color:#dc2626}.cr-kpi.warn .ic{background:#fef3c7;color:#b45309}
.cr-kpis{grid-template-columns:repeat(4,minmax(0,1fr))!important;}
@media(min-width:1700px){.cr-kpis{grid-template-columns:repeat(7,minmax(0,1fr))!important;}}
@media(max-width:900px){.cr-kpis{grid-template-columns:repeat(2,minmax(0,1fr))!important;}}
.cr-kpi>div:last-child{min-width:0;}
.cr-kpi .v{font-size:clamp(17px,1.25vw,20px);white-space:nowrap;}
@media(max-width:640px){.cr-kpis{grid-template-columns:repeat(2,minmax(0,1fr))!important;}.cr-kpi .v{font-size:17px;}.cr-kpi .ic{width:30px;height:30px;font-size:17px;}}
@media(max-width:640px){.cr-legend{display:none;}.cr-scroll{max-height:none;}}
</style>

<div class="cr">
  <h2>School Consolidated Report</h2>
  <div class="sub"><?= esc($school) ?> · students, parents, enrollments, fees, payments and attendance in one view</div>

  <div class="cr-bar" id="crBar">
    <div class="cr-grid">
      <div><label for="fStatus">Status <i>*</i></label>
        <select id="fStatus"><?php foreach ($statuses as $k => $v): ?><option value="<?= esc($k, 'attr') ?>"><?= esc($v) ?></option><?php endforeach; ?></select></div>
      <div><label>Select Location(s) <i>*</i></label>
        <div class="cr-ms" id="fLocations">
          <button type="button" class="cr-ms-btn" aria-haspopup="listbox" aria-expanded="false"><span>All locations</span><i class="ri-arrow-down-s-line"></i></button>
          <div class="cr-ms-pop" role="listbox" aria-multiselectable="true">
            <input type="search" placeholder="Search locations…" aria-label="Search locations">
            <div class="cr-ms-list"></div>
            <div class="cr-ms-tools"><button type="button" data-ms="all">Select all</button><button type="button" data-ms="none">Clear (All locations)</button></div>
          </div>
        </div></div>
      <div><label>Active Semester(s) <i>*</i></label>
        <div class="cr-ms" id="fSemesters">
          <button type="button" class="cr-ms-btn" aria-haspopup="listbox" aria-expanded="false"><span>All semesters</span><i class="ri-arrow-down-s-line"></i></button>
          <div class="cr-ms-pop" role="listbox" aria-multiselectable="true">
            <input type="search" placeholder="Search semesters…" aria-label="Search semesters">
            <div class="cr-ms-list"></div>
            <div class="cr-ms-tools"><button type="button" data-ms="all">Select all</button><button type="button" data-ms="none">Clear (All semesters)</button></div>
          </div>
        </div></div>
      <div><label>Class Name <i>*</i></label>
        <div class="cr-ms" id="fClasses">
          <button type="button" class="cr-ms-btn" aria-haspopup="listbox" aria-expanded="false"><span>All classes</span><i class="ri-arrow-down-s-line"></i></button>
          <div class="cr-ms-pop" role="listbox" aria-multiselectable="true">
            <input type="search" placeholder="Search classes…" aria-label="Search classes">
            <div class="cr-ms-list"></div>
            <div class="cr-ms-tools"><button type="button" data-ms="all">Select all</button><button type="button" data-ms="none">Clear (All classes)</button></div>
          </div>
        </div></div>
      <div><label for="fView">View Mode <i>*</i></label>
        <select id="fView"><?php foreach ($views as $k => $v): ?><option value="<?= esc($k, 'attr') ?>"><?= esc($v) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="cr-actions">
      <button type="button" class="cr-btn cr-go" id="btnApply"><i class="ri-filter-3-line"></i> Apply Filters</button>
      <button type="button" class="cr-btn cr-clear" id="btnReset"><i class="ri-refresh-line"></i> Reset</button>
      <div class="cr-exp" id="crExport">
        <button type="button" class="cr-btn cr-x" aria-haspopup="menu" aria-expanded="false"><i class="ri-download-2-line"></i> Export <i class="ri-arrow-down-s-line"></i></button>
        <div class="cr-exp-menu" role="menu">
          <button type="button" data-exp="copy"><i class="ri-file-copy-line"></i> Copy (all matching)</button>
          <button type="button" data-exp="xlsx"><i class="ri-file-excel-2-line"></i> Excel .xlsx (all matching)</button>
          <button type="button" data-exp="csv"><i class="ri-file-text-line"></i> CSV (all matching)</button>
          <button type="button" data-exp="pdf"><i class="ri-file-pdf-2-line"></i> PDF</button>
          <button type="button" data-exp="print"><i class="ri-printer-line"></i> Print</button>
          <hr>
          <button type="button" data-exp="xlsx" data-scope="page"><i class="ri-file-excel-2-line"></i> Excel — current page only</button>
          <button type="button" data-exp="csv" data-scope="page"><i class="ri-file-text-line"></i> CSV — current page only</button>
        </div>
      </div>
      <span class="cr-pending" id="crPending"><i class="ri-information-line"></i> Filters changed — click Apply Filters</span>
    </div>
  </div>

  <div class="cr-kpis" id="crKpis">
    <div class="cr-kpi "><div class="ic"><i class="ri-group-line"></i></div><div><div class="v" data-k="students">—</div><div class="l">Students</div></div></div>
    <div class="cr-kpi "><div class="ic"><i class="ri-book-open-line"></i></div><div><div class="v" data-k="enrollments">—</div><div class="l">Enrollments</div></div></div>
    <div class="cr-kpi "><div class="ic"><i class="ri-file-list-3-line"></i></div><div><div class="v" data-k="payable">—</div><div class="l">Total Payable</div></div></div>
    <div class="cr-kpi ok"><div class="ic"><i class="ri-checkbox-circle-line"></i></div><div><div class="v" data-k="paid">—</div><div class="l">Total Paid</div></div></div>
    <div class="cr-kpi bad"><div class="ic"><i class="ri-error-warning-line"></i></div><div><div class="v" data-k="balance">—</div><div class="l">Outstanding</div></div></div>
    <div class="cr-kpi warn"><div class="ic"><i class="ri-time-line"></i></div><div><div class="v" data-k="pending_verification">—</div><div class="l">Awaiting Verification</div></div></div>
    <div class="cr-kpi "><div class="ic"><i class="ri-calendar-check-line"></i></div><div><div class="v" data-k="attendance_pct">—</div><div class="l">Avg Attendance</div></div></div>
  </div>

  <div class="cr-alert" id="crAlert" role="alert"></div>
  <div class="cr-card">
    <div id="crTableHost"></div>
    <div class="cr-note">
      Paid amounts count verified payments only; submitted manual payments appear under “Awaiting Verification”.
      Attendance % = (present + late) ÷ sessions recorded. Cancelled and refunded invoices are excluded.
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/datatables.net/js/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-buttons/js/dataTables.buttons.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-buttons-bs5/js/buttons.bootstrap5.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-buttons/js/buttons.colVis.min.js') ?>"></script>
<script>
(function () {
  'use strict';
  var BASE = <?= json_encode(rtrim(base_url('admin/reports/consolidated'), '/')) ?>;
  var COLS = <?= json_encode($colsByView, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var OPTS = { locations: <?= json_encode($options['locations'], JSON_HEX_TAG | JSON_HEX_AMP) ?>, semesters: <?= json_encode($options['semesters'], JSON_HEX_TAG | JSON_HEX_AMP) ?>, classes: <?= json_encode($options['classes'], JSON_HEX_TAG | JSON_HEX_AMP) ?> };
  var PAGE_SIZES = <?= json_encode($pageSizes) ?>;
  var DEFAULTS = { status: 'all', location_ids: [], semester_ids: [], class_ids: [], view: 'student' };
  var $ = window.jQuery;
  var el = function (id) { return document.getElementById(id); };
  var applied = null, table = null;
  var SEL = { locations: [], semesters: [], classes: [] };

  /* ── multi-selects (locations · active semesters · classes): one component, three instances ── */
  var MS = {};
  function makeMS(rootId, key, noun, plural, onChange) {
    var root = el(rootId), btn = root.querySelector('.cr-ms-btn'), list = root.querySelector('.cr-ms-list'), search = root.querySelector('input[type=search]');
    function label() {
      var n = SEL[key].length, one = n === 1 ? (OPTS[key].filter(function (o) { return String(o.id) === SEL[key][0]; })[0] || {}).name : '';
      btn.querySelector('span').textContent = n === 0 ? 'All ' + plural : (n === 1 ? (one || '1 ' + noun + ' selected') : n + ' ' + plural + ' selected');
      btn.title = n ? OPTS[key].filter(function (o) { return SEL[key].indexOf(String(o.id)) >= 0; }).map(function (o) { return o.name; }).join(', ') : '';
    }
    function render() {
      var q = search.value.toLowerCase();
      list.textContent = '';
      OPTS[key].forEach(function (o) {
        if (q && o.name.toLowerCase().indexOf(q) < 0) return;
        var lab = document.createElement('label'), cb = document.createElement('input');
        cb.type = 'checkbox'; cb.value = String(o.id); cb.checked = SEL[key].indexOf(String(o.id)) >= 0;
        cb.addEventListener('change', function () {
          if (cb.checked) { if (SEL[key].indexOf(cb.value) < 0) SEL[key].push(cb.value); }
          else SEL[key] = SEL[key].filter(function (v) { return v !== cb.value; });
          label(); markPending(); if (onChange) onChange();
        });
        lab.appendChild(cb); lab.appendChild(document.createTextNode(o.name)); list.appendChild(lab);
      });
      if (!list.children.length) { var e = document.createElement('div'); e.style.cssText = 'padding:8px;font-size:14px;color:var(--text-secondary)'; e.textContent = 'No ' + plural + ' for the current selection.'; list.appendChild(e); }
    }
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      Object.keys(MS).forEach(function (k) { if (MS[k].root !== root) MS[k].close(); });
      var o = root.classList.toggle('open'); btn.setAttribute('aria-expanded', o); if (o) { search.value = ''; render(); search.focus(); }
    });
    search.addEventListener('input', render);
    root.querySelector('[data-ms=all]').addEventListener('click', function () { var q = search.value.toLowerCase(); OPTS[key].forEach(function (o) { if ((!q || o.name.toLowerCase().indexOf(q) >= 0) && SEL[key].indexOf(String(o.id)) < 0) SEL[key].push(String(o.id)); }); render(); label(); markPending(); if (onChange) onChange(); });
    root.querySelector('[data-ms=none]').addEventListener('click', function () { SEL[key] = []; render(); label(); markPending(); if (onChange) onChange(); });
    MS[key] = { root: root, label: label, render: render, close: function () { root.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); } };
  }
  document.addEventListener('click', function (e) {
    Object.keys(MS).forEach(function (k) { if (!MS[k].root.contains(e.target)) MS[k].close(); });
    if (!el('crExport').contains(e.target)) el('crExport').classList.remove('open');
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { Object.keys(MS).forEach(function (k) { MS[k].close(); }); el('crExport').classList.remove('open'); } });

  /* ── dependent options: locations → active semesters → classes ─── */
  function keepValid(key) { var valid = OPTS[key].map(function (o) { return String(o.id); }); SEL[key] = SEL[key].filter(function (v) { return valid.indexOf(v) >= 0; }); }
  var optSeq = 0;
  function loadOptions(refreshSemesters) {
    var seq = ++optSeq;
    return fetch(BASE + '/options?location_ids=' + encodeURIComponent(SEL.locations.join(',')) + '&semester_ids=' + encodeURIComponent(SEL.semesters.join(',')), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (seq !== optSeq) return;   // a newer selection is already loading
        if (refreshSemesters) { OPTS.semesters = d.semesters || []; keepValid('semesters'); MS.semesters.label(); if (MS.semesters.root.classList.contains('open')) MS.semesters.render(); }
        OPTS.classes = d.classes || []; keepValid('classes'); MS.classes.label(); if (MS.classes.root.classList.contains('open')) MS.classes.render();
        if (refreshSemesters && SEL.semesters.length) return loadOptions(false);   // classes for the semesters still selected
      }).catch(function () { showAlert('err', 'Could not load semesters / classes for that selection.'); });
  }
  makeMS('fLocations', 'locations', 'location', 'locations', function () { loadOptions(true); });
  makeMS('fSemesters', 'semesters', 'semester', 'semesters', function () { loadOptions(false); });
  makeMS('fClasses', 'classes', 'class', 'classes', null);
  ['fStatus', 'fView'].forEach(function (id) { el(id).addEventListener('change', markPending); });

  function current() {
    return { status: el('fStatus').value, location_ids: SEL.locations.slice(), semester_ids: SEL.semesters.slice(), class_ids: SEL.classes.slice(), view: el('fView').value };
  }
  function markPending() { el('crPending').style.display = JSON.stringify(current()) === JSON.stringify(applied) ? 'none' : 'inline'; }
  function qs(f) {
    var p = new URLSearchParams();
    p.set('status', f.status); p.set('view', f.view);
    if (f.location_ids.length) p.set('location_ids', f.location_ids.join(','));
    if (f.semester_ids.length) p.set('semester_ids', f.semester_ids.join(','));
    if (f.class_ids.length) p.set('class_ids', f.class_ids.join(','));
    return p;
  }
  function showAlert(kind, msg) { var a = el('crAlert'); a.className = 'cr-alert' + (msg ? ' ' + kind : ''); a.textContent = msg || ''; }
  var money = function (v) { return '$' + Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  function setKpis(s) {
    var map = { students: s ? String(s.students) : '—', enrollments: s ? String(s.enrollments) : '—', payable: s ? money(s.payable) : '—', paid: s ? money(s.paid) : '—',
      balance: s ? money(s.balance) : '—', pending_verification: s ? money(s.pending_verification) : '—', attendance_pct: s ? (s.attendance_pct === null ? '—' : s.attendance_pct + '%') : '—' };
    Object.keys(map).forEach(function (k) { var n = document.querySelector('#crKpis [data-k="' + k + '"]'); if (n) n.textContent = map[k]; });
  }

  /* ── table (single scroll box: sticky header + frozen identity columns, no plugin) ── */
  var GROUP_COLOR = { Student: '#0ea5e9', Parent: '#0ea5e9', Academic: '#f59e0b', Financial: '#10b981', Attendance: '#64748b' };
  function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var STATUS_CLS = { 'Paid': 'p-paid', 'Partial': 'p-partial', 'Overdue': 'p-overdue', 'Unpaid': 'p-unpaid', 'Not invoiced': 'p-none' };
  function moneyNum(v) { return parseFloat(String(v || '').replace(/[$,]/g, '')) || 0; }
  function renderer(k, type) {
    return function (d, t) {
      if (t !== 'display') return d;
      var s = esc(d);
      if (d === '' || d == null) return '<span class="cr-dim">—</span>';
      if (k === 'payment_status') return '<span class="cr-pill ' + (STATUS_CLS[d] || 'p-none') + '">' + s + '</span>';
      if (k === 'student_status' || k === 'enr_status') return '<span class="cr-pill ' + (/active/i.test(d) && !/inactive/i.test(d) ? 'p-active' : 'p-muted') + '">' + s + '</span>';
      if (k === 'balance' || k === 'other_outstanding') return moneyNum(d) > 0 ? '<span class="cr-neg">' + s + '</span>' : '<span class="cr-dim">' + s + '</span>';
      if (k === 'paid') return moneyNum(d) > 0 ? '<span class="cr-pos">' + s + '</span>' : s;
      if (k === 'pending_verification') return moneyNum(d) > 0 ? '<span style="color:#b45309;font-weight:800">' + s + '</span>' : '<span class="cr-dim">' + s + '</span>';
      if (k === 'attendance_pct') {
        var n = parseFloat(d); if (isNaN(n)) return '<span class="cr-dim">—</span>';
        var c = n >= 75 ? '#10b981' : (n >= 50 ? '#f59e0b' : '#ef4444');
        return '<span class="cr-att" style="--c:' + c + '"><i><b style="width:' + Math.max(0, Math.min(100, n)) + '%"></b></i>' + s + '</span>';
      }
      return s;
    };
  }
  function freeze() {
    if (!table) return;
    var n = window.innerWidth > 640 ? 3 : 1, left = 0, vis = table.columns(':visible').indexes().toArray().slice(0, n);
    $('#crTable .stk').removeClass('stk stk-last').css('left', '');
    vis.forEach(function (idx, i) {
      var head = table.column(idx).header(), cells = table.column(idx).nodes().toArray();
      var w = head.getBoundingClientRect().width;
      [head].concat(cells).forEach(function (c) { c.classList.add('stk'); if (i === vis.length - 1) c.classList.add('stk-last'); c.style.left = left + 'px'; });
      left += w;
    });
  }
  /* ── column picker ("Click to hide columns"): checkbox per column, grouped, scrollable, never clipped ── */
  var HIDE_KEY = 'crHiddenCols';
  var hidden = (function () { try { return JSON.parse(localStorage.getItem(HIDE_KEY) || '[]') || []; } catch (e) { return []; } })();
  function isHidden(k) { return hidden.indexOf(k) >= 0; }
  function saveHidden() { try { localStorage.setItem(HIDE_KEY, JSON.stringify(hidden)); } catch (e) {} }
  var picker = null;
  function closePicker() { if (picker) { picker.classList.remove('open'); var b = document.querySelector('.cr-colpick-btn'); if (b) b.setAttribute('aria-expanded', 'false'); } }
  function mountColPicker(host, keys, cols) {
    if (!host) return;
    var btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'cr-colpick-btn'; btn.setAttribute('aria-haspopup', 'true'); btn.setAttribute('aria-expanded', 'false');
    host.appendChild(btn);
    function label() {
      var n = keys.filter(function (k) { return k !== 'sn' && isHidden(k); }).length;
      btn.innerHTML = '<i class="ri-eye-off-line"></i> Click to hide columns' + (n ? ' <b>' + n + ' hidden</b>' : '');
    }
    label();
    if (picker) picker.remove();
    picker = document.createElement('div');
    picker.className = 'cr-colpick'; picker.setAttribute('role', 'dialog'); picker.setAttribute('aria-label', 'Show or hide columns');
    var html = '<div class="cr-colpick-hd"><b>Columns</b><span>Untick a column to hide it</span></div>' +
               '<input type="search" placeholder="Find a column…" aria-label="Find a column">' +
               '<div class="cr-colpick-list">';
    var groups = [];
    keys.forEach(function (k) { if (k !== 'sn' && groups.indexOf(cols[k].group) < 0) groups.push(cols[k].group); });
    groups.forEach(function (g) {
      html += '<div class="cr-colpick-g" data-g="' + esc(g) + '"><div class="cr-colpick-gh" style="--g:' + (GROUP_COLOR[g] || '#999') + '">' + esc(g) + '</div>';
      keys.forEach(function (k) {
        if (k === 'sn' || cols[k].group !== g) return;
        html += '<label data-name="' + esc(cols[k].label.toLowerCase()) + '"><input type="checkbox" value="' + esc(k) + '"' + (isHidden(k) ? '' : ' checked') + '> ' + esc(cols[k].label) + '</label>';
      });
      html += '</div>';
    });
    html += '</div><div class="cr-colpick-ft"><button type="button" data-cp="all">Show all</button><button type="button" data-cp="none">Hide all</button><button type="button" data-cp="done" class="cr-colpick-done">Done</button></div>';
    picker.innerHTML = html;
    document.body.appendChild(picker);
    var search = picker.querySelector('input[type=search]');
    function setVis(k, show) {
      var i = keys.indexOf(k); if (i < 0) return;
      table.column(i).visible(show, false);
      hidden = hidden.filter(function (h) { return h !== k; }); if (!show) hidden.push(k);
    }
    function commit() { table.columns.adjust().draw(false); saveHidden(); label(); setTimeout(freeze, 0); }
    picker.addEventListener('change', function (e) {
      var cb = e.target.closest('input[type=checkbox]'); if (!cb) return;
      // keep at least one data column visible besides the row number
      if (!cb.checked && keys.filter(function (k) { return k !== 'sn' && !isHidden(k); }).length <= 1) { cb.checked = true; return; }
      setVis(cb.value, cb.checked); commit();
    });
    picker.addEventListener('click', function (e) {
      var b = e.target.closest('[data-cp]'); if (!b) return;
      var a = b.getAttribute('data-cp');
      if (a === 'done') { closePicker(); btn.focus(); return; }
      var boxes = Array.prototype.filter.call(picker.querySelectorAll('input[type=checkbox]'), function (x) { return x.closest('label').style.display !== 'none'; });
      boxes.forEach(function (x, i) {
        var show = a === 'all' ? true : (i === 0);   // "Hide all" keeps the first listed column
        x.checked = show; setVis(x.value, show);
      });
      commit();
    });
    search.addEventListener('input', function () {
      var q = search.value.toLowerCase().trim();
      picker.querySelectorAll('.cr-colpick-g').forEach(function (g) {
        var any = false;
        g.querySelectorAll('label').forEach(function (l) { var hit = !q || l.getAttribute('data-name').indexOf(q) >= 0; l.style.display = hit ? '' : 'none'; if (hit) any = true; });
        g.style.display = any ? '' : 'none';
      });
    });
    function place() {
      var r = btn.getBoundingClientRect(), w = Math.min(320, window.innerWidth - 16);
      picker.style.width = w + 'px';
      picker.style.left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)) + 'px';
      var below = window.innerHeight - r.bottom - 12, above = r.top - 12;
      var maxH = Math.max(220, Math.min(560, below >= 320 || below >= above ? below : above));
      picker.style.maxHeight = maxH + 'px';
      picker.style.top = (below >= 320 || below >= above ? r.bottom + 6 : Math.max(8, r.top - 6 - Math.min(maxH, picker.scrollHeight))) + 'px';
    }
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var o = !picker.classList.contains('open');
      Object.keys(MS).forEach(function (k) { MS[k].close(); });
      picker.classList.toggle('open', o); btn.setAttribute('aria-expanded', o);
      if (o) { search.value = ''; search.dispatchEvent(new Event('input')); place(); search.focus(); }
    });
    window.addEventListener('resize', function () { if (picker && picker.classList.contains('open')) place(); });
    window.addEventListener('scroll', function () { if (picker && picker.classList.contains('open')) place(); }, true);
  }
  document.addEventListener('click', function (e) { if (picker && picker.classList.contains('open') && !picker.contains(e.target) && !e.target.closest('.cr-colpick-btn')) closePicker(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && picker && picker.classList.contains('open')) { closePicker(); } });

  function build() {
    if (table) { table.destroy(); table = null; }
    var host = el('crTableHost'); host.textContent = '';
    var cols = COLS[applied.view], keys = Object.keys(cols);
    var t = document.createElement('table'); t.id = 'crTable'; t.className = 'table nowrap';
    var thead = document.createElement('thead'), tr = document.createElement('tr');
    keys.forEach(function (k) { var th = document.createElement('th'); th.textContent = cols[k].label; th.title = cols[k].group + ' · ' + cols[k].label; th.style.setProperty('--g', GROUP_COLOR[cols[k].group] || 'transparent'); tr.appendChild(th); });
    thead.appendChild(tr); t.appendChild(thead); host.appendChild(t);
    var legend = Object.keys(GROUP_COLOR).map(function (g) { return '<span style="--g:' + GROUP_COLOR[g] + '">' + g + '</span>'; }).join('');

    // V5.7.005 — phones: 5 page slots (e.g. 1 … 7 … 20) so the pager stays one row
    if (window.matchMedia('(max-width: 640px)').matches) { $.fn.dataTable.ext.pager.numbers_length = 5; }
    table = $(t).DataTable({
      serverSide: true, processing: true, searchDelay: 450, autoWidth: false,
      pageLength: 25, lengthMenu: PAGE_SIZES, order: [[keys.indexOf('full_name'), 'asc']],
      dom: "<'cr-tools'l<'cr-colpick-host'>f<'cr-legend'>><'cr-scroll'tr><'cr-foot'ip>",
      columns: keys.map(function (k) {
        var num = ['money', 'int', 'pct'].indexOf(cols[k].type) >= 0;
        var cls = (num ? 'num' : '') + (k === 'full_name' ? ' c-name' : '') + (k === 'student_code' || k === 'login_id' ? ' c-id' : '');
        return { data: k, visible: k === 'sn' || !isHidden(k), orderable: !!cols[k].sortable, className: cls.trim(), render: renderer(k, cols[k].type),
                 createdCell: function (td, v) { if (v !== '' && v != null && String(v).length > 24) td.title = String(v); } };
      }),
      language: {
        processing: '<i class="ri-loader-4-line"></i> Loading report…',
        emptyTable: 'No students match the selected filters.',
        zeroRecords: 'No students match your search.',
        search: '', searchPlaceholder: 'Search name, ID, parent, class, invoice…',
        info: 'Showing _START_–_END_ of _TOTAL_ rows', infoFiltered: '(filtered from _MAX_)', lengthMenu: 'Show _MENU_ rows',
        paginate: { previous: '<i class="ri-arrow-left-s-line"></i>', next: '<i class="ri-arrow-right-s-line"></i>' }
      },
      initComplete: function () { var l = host.querySelector('.cr-legend'); if (l) l.innerHTML = legend; mountColPicker(host.querySelector('.cr-colpick-host'), keys, cols); },
      drawCallback: function () { freeze(); },
      ajax: function (data, cb) {
        var p = qs(applied);
        p.set('draw', data.draw); p.set('start', data.start); p.set('length', data.length);
        p.set('search[value]', data.search.value || '');
        if (data.order && data.order[0]) { p.set('order[0][column]', data.order[0].column); p.set('order[0][dir]', data.order[0].dir); }
        fetch(BASE + '/data?' + p.toString(), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
          .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || ('HTTP ' + r.status)); return j; }); })
          .then(function (j) { showAlert(j.warning ? 'warn' : '', j.warning || ''); setKpis(j.summary); cb(j); })
          .catch(function (e) { showAlert('err', e.message || 'The report could not be loaded.'); setKpis(null); cb({ draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: [] }); });
      }
    });
    table.on('column-visibility.dt', function () { setTimeout(freeze, 0); });
    var host2 = host.querySelector('.cr-scroll'); if (host2) host2.scrollLeft = 0;
  }
  window.addEventListener('resize', function () { clearTimeout(window.__crR); window.__crR = setTimeout(freeze, 150); });
  function apply() {
    applied = current(); markPending();
    try { history.replaceState(null, '', location.pathname + '?' + qs(applied).toString()); } catch (e) {}
    build();
  }
  el('btnApply').addEventListener('click', apply);
  el('btnReset').addEventListener('click', function () {
    el('fStatus').value = DEFAULTS.status; el('fView').value = DEFAULTS.view;
    SEL.locations = []; SEL.semesters = []; SEL.classes = [];
    Object.keys(MS).forEach(function (k) { MS[k].label(); });
    loadOptions(true).then(apply);
  });

  /* ── exports (server-side, all matching rows unless "current page") ── */
  el('crExport').querySelector('button').addEventListener('click', function (e) { e.stopPropagation(); var o = el('crExport').classList.toggle('open'); this.setAttribute('aria-expanded', o); });
  el('crExport').querySelectorAll('[data-exp]').forEach(function (b) {
    b.addEventListener('click', function () {
      el('crExport').classList.remove('open');
      if (!table) return;
      var fmt = b.getAttribute('data-exp'), p = qs(applied), keys = Object.keys(COLS[applied.view]);
      var vis = keys.filter(function (k, i) { return table.column(i).visible(); });   // exports follow the column picker
      p.set('cols', vis.join(','));
      p.set('search', table.search() || '');
      var o = table.order()[0]; if (o) { p.set('order_key', keys[o[0]]); p.set('order_dir', o[1]); }
      if (b.getAttribute('data-scope') === 'page') { var info = table.page.info(); p.set('scope', 'page'); p.set('start', info.start); p.set('length', info.length); }
      var url = BASE + '/export/' + fmt + '?' + p.toString();
      if (fmt === 'copy') {
        fetch(url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(); return r.text(); })
          .then(function (txt) { return navigator.clipboard.writeText(txt).then(function () { return txt; }); })
          .then(function (txt) { var n = Math.max(0, txt.split('\n').filter(Boolean).length - 1); if (window.NatoCelebrate) window.NatoCelebrate.flash('success', n + ' rows copied to the clipboard.'); })
          .catch(function () { showAlert('err', 'Copy failed — your browser blocked clipboard access. Use Excel or CSV instead.'); });
      } else if (fmt === 'pdf' || fmt === 'print') {
        window.open(url, '_blank', 'noopener');
      } else {
        window.location.href = url;
      }
    });
  });

  /* ── boot: restore filters from the URL, else defaults ─────────── */
  var u = new URLSearchParams(location.search);
  el('fStatus').value = u.get('status') && el('fStatus').querySelector('option[value="' + CSS.escape(u.get('status')) + '"]') ? u.get('status') : DEFAULTS.status;
  el('fView').value = u.get('view') === 'class' ? 'class' : 'student';
  var csv = function (a, b) { return (u.get(a) || u.get(b) || '').split(',').filter(function (v) { return v && v !== '0'; }); };
  SEL.locations = csv('location_ids', 'location_id'); keepValid('locations');
  SEL.semesters = csv('semester_ids', 'semester_id');
  SEL.classes   = csv('class_ids', 'class_ids');
  Object.keys(MS).forEach(function (k) { MS[k].label(); });
  loadOptions(true).then(function () { Object.keys(MS).forEach(function (k) { MS[k].label(); }); }).then(apply);
})();
</script>
<?= $this->endSection() ?>
