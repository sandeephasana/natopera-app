<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/productivity.css?v=' . @filemtime(FCPATH . 'assets/css/productivity.css')) ?>">
<?php
  // V5.7.009 — Students list redesigned in the Staff/Class View style.
  // Every V5.7.003 feature is kept: server search, status filters + counts,
  // productivity toolbar (bulk/saved views), approve/activate/deactivate,
  // pending-registration delete, missing-details badge, mobile pager.
  $cur        = $filters['status'] ?? 'active';
  $q          = (string) ($filters['search'] ?? '');
  $incomplete = !empty($filters['incomplete']);
  $archived   = !empty($archived);
  $listUrl = function (array $over = []) use ($cur, $q, $incomplete) {
      $p = array_filter(array_merge(['status' => $cur, 'q' => $q, 'incomplete' => $incomplete ? '1' : ''], $over), fn ($v) => $v !== '' && $v !== null);
      return base_url('admin/students') . ($p ? '?' . http_build_query($p) : '');
  };
  $pages   = (int) ($pages ?? 1); $page = (int) ($page ?? 1);
  $total   = (int) ($total ?? count($students)); $perPage = (int) ($perPage ?? 15);
  $from    = $total ? (($page - 1) * $perPage + 1) : 0;
  $to      = min($page * $perPage, $total);
  $statusLabel = ['all' => 'All', 'active' => 'Active', 'new' => 'Not enrolled', 'pending' => 'Pending', 'inactive' => 'Inactive', 'archived' => 'Archived'];
  $avatar = function (array $s) {
      $av = $s['avatar'] ?? $s['profile_pic'] ?? '';
      if ($av && is_file(FCPATH . ltrim($av, '/'))) return '<img src="' . esc(base_url($av), 'attr') . '" alt="">';
      return esc(strtoupper(mb_substr($s['first_name'] ?? '?', 0, 1) . mb_substr($s['last_name'] ?? '', 0, 1)));
  };
?>
<style>
.sl-wrap{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:16px 20px 70px;color:var(--text-primary);}
/* header */
.sl-hero{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);padding:14px 16px;margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;gap:10px 16px;flex-wrap:wrap;}
.sl-title{font-size:22px;font-weight:900;margin:0;line-height:1.2;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.sl-sub{font-size:14.5px;color:var(--text-secondary);margin:2px 0 0;}
.sl-hero-act{display:flex;gap:6px;flex-wrap:wrap;}
.sl-btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);border-radius:10px;padding:8px 13px;font:inherit;font-size:14.5px;font-weight:800;cursor:pointer;text-decoration:none;white-space:nowrap;transition:border-color .14s,background .14s,color .14s;}
.sl-btn:hover{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.sl-btn i{font-size:16px;}
.sl-btn-primary{background:var(--accent-grad);color:#fff;border-color:transparent;}
.sl-btn-primary:hover{color:#fff;background:var(--accent-grad);box-shadow:0 4px 14px rgba(17,17,17,.22);}
.sl-flash{border-radius:12px;padding:10px 14px;margin-bottom:12px;font-size:15px;display:flex;align-items:center;gap:8px;font-weight:600;}
/* KPIs */
.sl-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:12px;}
@media(max-width:1500px){.sl-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}}
@media(max-width:640px){.sl-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;}}
.sl-kpi{--t:#0369a1;--tb:#e0f2fe;display:flex;align-items:center;gap:10px;text-align:left;background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:10px 12px;box-shadow:var(--shadow-card);color:inherit;text-decoration:none;min-width:0;transition:transform .14s,border-color .14s;}
.sl-kpi:hover,.sl-kpi.on{border-color:var(--t);color:inherit;}
.sl-kpi:hover{transform:translateY(-1px);}
.sl-kpi.on{box-shadow:0 0 0 2px var(--tb),var(--shadow-card);}
.sl-kpi-ic{width:36px;height:36px;border-radius:10px;background:var(--tb);color:var(--t);display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 auto;}
.sl-kpi-m{min-width:0;flex:1;}
.sl-kpi-v{display:block;font-size:20px;font-weight:900;line-height:1.1;color:var(--t);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.sl-kpi-l{display:block;font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;}
.sl-kpi-s{display:block;font-size:12.5px;color:var(--text-secondary);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.sl-t-blue{--t:#0369a1;--tb:#e0f2fe;} .sl-t-green{--t:#047857;--tb:#d1fae5;} .sl-t-amber{--t:#b45309;--tb:#fef3c7;} .sl-t-red{--t:#b91c1c;--tb:#fee2e2;} .sl-t-royal{--t:#1d4ed8;--tb:#dbeafe;} .sl-t-slate{--t:#475569;--tb:#f1f5f9;}
/* filter bar */
.sl-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;}
.sl-search{flex:1 1 260px;display:flex;align-items:center;gap:8px;background:var(--card-surface);border:1px solid var(--border-default);border-radius:11px;padding:0 6px 0 12px;height:42px;margin:0;}
.sl-search i{color:var(--text-secondary);font-size:17px;}
.sl-search input{border:0;outline:0;background:transparent;font:inherit;font-size:15px;color:var(--text-primary);width:100%;min-width:0;}
.sl-search button{border:0;background:var(--accent-grad);color:#fff;border-radius:8px;height:32px;padding:0 12px;font:inherit;font-size:14px;font-weight:800;cursor:pointer;}
.sl-search .sl-clear{background:none;color:var(--text-secondary);padding:0 6px;font-size:18px;text-decoration:none;display:inline-flex;align-items:center;}
.sl-chip{display:inline-flex;align-items:center;gap:6px;height:42px;padding:0 12px;border:1px solid var(--border-default);border-radius:11px;background:var(--card-surface);color:var(--text-body);font-size:14px;font-weight:800;text-decoration:none;white-space:nowrap;}
.sl-chip.on{background:#fef3c7;border-color:#fcd34d;color:#92400e;}
.sl-chip:hover{border-color:var(--accent);}
/* list */
.sl-card{container-type:inline-size;container-name:slcard;background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);overflow:hidden;}
.sl-head,.sl-row{display:grid;grid-template-columns:28px minmax(190px,1.6fr) 104px minmax(130px,1.2fr) 62px 78px 96px 88px 74px;align-items:center;gap:10px;padding:10px 14px;}
.sl-head{background:var(--bg-card-3,#f8fafc);border-bottom:1px solid var(--border-subtle);font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;}
.sl-head label{display:flex;align-items:center;margin:0;}
.sl-row{border-bottom:1px solid var(--border-subtle);transition:background .12s;}
.sl-row:last-child{border-bottom:0;}
.sl-row:hover,.sl-row.pt-row-on{background:var(--hover-surface);}
.sl-row.is-inactive .sl-person,.sl-row.is-archived .sl-person{opacity:.65;}
.sl-person{display:flex;align-items:center;gap:11px;min-width:0;}
.sl-ava{width:42px;height:42px;border-radius:12px;flex:0 0 auto;overflow:hidden;background:linear-gradient(135deg,#e0f2fe,#dbeafe);color:#0369a1;display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:900;text-decoration:none;}
.sl-ava img{width:100%;height:100%;object-fit:cover;}
.sl-name{font-size:16px;font-weight:800;color:var(--text-primary);text-decoration:none;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.sl-name:hover{color:var(--accent-text);}
.sl-meta{font-size:13.5px;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.sl-miss{display:inline-flex;align-items:center;gap:4px;margin-top:3px;font-size:12.5px;font-weight:800;color:#b45309;background:rgba(217,119,6,.12);border-radius:6px;padding:2px 7px;text-decoration:none;}
.sl-id{display:inline-block;font-size:13.5px;font-weight:800;color:#0369a1;background:#e0f2fe;border-radius:8px;padding:3px 8px;white-space:nowrap;max-width:100%;overflow:hidden;text-overflow:ellipsis;}
.sl-parent b{display:block;font-size:14.5px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.sl-parent a,.sl-parent span{font-size:13px;color:var(--text-secondary);text-decoration:none;white-space:nowrap;}
.sl-parent a:hover{color:var(--accent-text);}
.sl-num{font-size:16px;font-weight:900;}
.sl-due{font-weight:900;color:#dc2626;text-decoration:none;white-space:nowrap;}
.sl-due:hover{text-decoration:underline;color:#b91c1c;}
.sl-nil{font-weight:800;color:#059669;}
.sl-pills{display:flex;flex-wrap:wrap;gap:4px;}
.sl-pill{border-radius:999px;padding:2px 9px;font-size:12.5px;font-weight:800;white-space:nowrap;}
.b-active{background:#d1fae5;color:#065f46;} .b-pending{background:#fef3c7;color:#92400e;} .b-inactive{background:#fee2e2;color:#991b1b;} .b-archived{background:#f1f5f9;color:#334155;} .b-new{background:#e0f2fe;color:#0369a1;}
.sl-joined{font-size:13.5px;color:var(--text-secondary);white-space:nowrap;}
.sl-acts{display:flex;gap:5px;justify-content:flex-end;}
.sl-ib{width:34px;height:34px;border-radius:9px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);display:inline-flex;align-items:center;justify-content:center;font-size:17px;cursor:pointer;text-decoration:none;transition:.12s;padding:0;}
.sl-ib:hover,.sl-ib[aria-expanded="true"]{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.sl-menu{display:none;position:fixed;z-index:1500;min-width:230px;background:var(--card-surface,#fff);border:1px solid var(--border-default);border-radius:13px;box-shadow:var(--shadow-card-lg,0 12px 34px rgba(0,0,0,.16));padding:5px;}
.sl-menu.open{display:block;}
.sl-menu a,.sl-menu button{display:flex;align-items:center;gap:9px;width:100%;padding:9px 11px;border:0;background:none;font:inherit;font-size:14.5px;font-weight:700;color:var(--text-body);text-align:left;cursor:pointer;border-radius:8px;text-decoration:none;white-space:nowrap;}
.sl-menu a:hover,.sl-menu button:hover,.sl-menu a:focus-visible,.sl-menu button:focus-visible{background:var(--hover-surface);color:var(--accent-text);outline:0;}
.sl-menu i{font-size:17px;}
.sl-menu .ok{color:#047857;} .sl-menu .warn{color:#b45309;}
.sl-menu .danger{color:#b91c1c;}
.sl-menu .danger:hover{background:#fef2f2;color:#dc2626;}
.sl-menu hr{margin:4px 6px;border:0;border-top:1px solid var(--border-subtle);}
.sl-menu form{margin:0;}
.sl-empty{padding:48px 20px;text-align:center;color:var(--text-secondary);}
.sl-empty i{font-size:42px;display:block;margin-bottom:10px;opacity:.45;}
.sl-empty h4{font-size:18px;font-weight:800;color:var(--text-primary);margin:0 0 6px;}
/* pager (shared partials/pager_btns + global mobile rules) */
.pager{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 16px;border-top:1px solid var(--border-subtle);}
.pager-info{font-size:14.5px;color:var(--text-secondary);font-weight:600;}
.pager-btns{display:flex;gap:5px;flex-wrap:wrap;align-items:center;}
.pager-btns a,.pager-btns span{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border-radius:10px;font-size:14.5px;font-weight:700;text-decoration:none;border:1px solid var(--border-default);color:var(--text-body);background:var(--card-surface);transition:.12s;}
.pager-btns a:hover{border-color:var(--accent);color:var(--accent-text);}
.pager-btns span.cur{background:var(--accent-grad);color:#fff;border-color:transparent;}
.pager-btns span.disabled{opacity:.45;}
@container slcard (min-width: 861px) and (max-width: 980px){
  .sl-head,.sl-row{grid-template-columns:28px minmax(190px,1.6fr) 104px minmax(130px,1.2fr) 62px 78px 96px 74px;}
  .sl-c-joined,.sl-head > span:nth-child(8){display:none!important;}
}
@container slcard (max-width: 860px){
  .sl-head{display:none;}
  .sl-row{grid-template-columns:28px minmax(0,1fr) auto;grid-template-areas:"chk person acts" "chk info info";gap:8px 12px;padding:12px 14px;}
  .sl-row > .pt-check{grid-area:chk;align-self:start;margin-top:12px;}
  .sl-person{grid-area:person;}
  .sl-acts{grid-area:acts;align-self:start;}
  .sl-info{grid-area:info;display:flex;flex-wrap:wrap;gap:6px 18px;align-items:center;}
  .sl-info > div{display:flex;flex-direction:column;}
  .sl-info > div::before{content:attr(data-l);font-size:11.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;}
  .sl-info .sl-c-status::before{display:none;}
}
@container slcard (min-width: 861px){ .sl-info{display:contents;} }
@media(max-width:640px){
  .sl-wrap{padding:12px 0 70px;}
  .sl-hero{padding:12px;}
  .sl-hero > div:first-child{flex:1 1 100%;}
  .sl-hero-act{width:100%;}
  .sl-hero-act .sl-btn{flex:1;justify-content:center;}
  .sl-title{font-size:20px;}
  .sl-search{flex:1 1 100%;}
  .sl-chip{flex:1 1 100%;justify-content:center;height:38px;}
  .sl-row{grid-template-columns:24px minmax(0,1fr) auto;grid-template-areas:"chk person person" "chk info acts";padding:12px;}
  .sl-acts{align-self:end;}
  .sl-info{gap:6px 14px;}
  .sl-c-joined{display:none!important;}
  .sl-kpi-ic{display:none;}
}
/* delete-pending modal (V2.0.022) */
.std-modal-bg{display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);z-index:10000;align-items:center;justify-content:center;padding:20px;}
.std-modal-bg.show{display:flex;}
.std-modal{background:var(--card-surface,#fff);border-radius:18px;padding:22px 24px;width:100%;max-width:460px;box-shadow:0 24px 80px rgba(0,0,0,.3);border:1px solid var(--border-default);}
.std-modal-title{font-size:19px;font-weight:900;color:#b91c1c;margin:0 0 10px;display:flex;align-items:center;gap:9px;}
.std-modal-note{font-size:14.5px;color:var(--text-secondary);line-height:1.6;margin:0 0 8px;}
.std-modal-note ul{margin:6px 0;padding-left:20px;}
.std-modal-row{display:flex;gap:10px;justify-content:flex-end;margin-top:18px;flex-wrap:wrap;}
.std-modal-cancel{padding:10px 20px;border-radius:12px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-primary);font:inherit;font-size:15px;font-weight:700;cursor:pointer;}
.std-modal-del{padding:10px 20px;border-radius:12px;border:none;background:#dc2626;color:#fff;font:inherit;font-size:15px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:7px;}
.std-modal-del:hover{background:#b91c1c;}
</style>

<div class="sl-wrap">
  <section class="sl-hero">
    <div>
      <h1 class="sl-title"><?= $archived ? 'Archived Students' : 'Students' ?><?= help_button('admin.students') ?></h1>
      <p class="sl-sub">
        <?php if ($q !== ''): ?>Results for “<?= esc($q) ?>” · <?php endif; ?>
        <?= number_format($total) ?> <?= $cur === 'all' ? '' : strtolower($statusLabel[$cur] ?? 'matching') . ' ' ?>student<?= $total === 1 ? '' : 's' ?><?= $incomplete ? ' with incomplete profiles' : '' ?>
      </p>
    </div>
    <div class="sl-hero-act">
      <a href="<?= base_url('admin/students/reg-links') ?>" class="sl-btn"><i class="ri-links-line"></i> Reg Links</a>
      <a href="<?= base_url('admin/students/create') ?>" class="sl-btn sl-btn-primary" data-tour="student-add"><i class="ri-user-add-line"></i> Add Student</a>
    </div>
  </section>

  <?php foreach (['success' => ['#d1fae5', '#065f46', 'ri-checkbox-circle-line'], 'error' => ['#fee2e2', '#b91c1c', 'ri-error-warning-line']] as $k => $st): if (session()->getFlashdata($k)): ?>
    <div class="sl-flash" style="background:<?= $st[0] ?>;color:<?= $st[1] ?>;"><i class="<?= $st[2] ?>"></i><?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <!-- KPIs = the status filter (V5.7.009: the separate status pills were removed as duplicates; archived lives on the toolbar's View archived) -->
  <div class="sl-kpis">
    <a class="sl-kpi sl-t-blue <?= $cur === 'all' && !$incomplete ? 'on' : '' ?>" href="<?= $listUrl(['status' => 'all', 'incomplete' => '', 'page' => null]) ?>" title="Show every student">
      <span class="sl-kpi-ic"><i class="ri-user-heart-line"></i></span>
      <span class="sl-kpi-m"><span class="sl-kpi-v"><?= number_format($stats['total']) ?></span><span class="sl-kpi-l">Total Students</span><span class="sl-kpi-s">+<?= number_format($stats['new_month']) ?> this month</span></span>
    </a>
    <a class="sl-kpi sl-t-green <?= $cur === 'active' && !$incomplete ? 'on' : '' ?>" href="<?= $listUrl(['status' => 'active', 'incomplete' => '']) ?>" title="Show active students">
      <span class="sl-kpi-ic"><i class="ri-user-follow-line"></i></span>
      <span class="sl-kpi-m"><span class="sl-kpi-v"><?= number_format($stats['active']) ?></span><span class="sl-kpi-l">Active</span><span class="sl-kpi-s"><?= $stats['total'] ? round($stats['active'] / $stats['total'] * 100) : 0 ?>% of all students</span></span>
    </a>
    <a class="sl-kpi sl-t-royal <?= $cur === 'new' ? 'on' : '' ?>" href="<?= $listUrl(['status' => 'new', 'incomplete' => '']) ?>" title="Active students not enrolled in any class">
      <span class="sl-kpi-ic"><i class="ri-user-add-line"></i></span>
      <span class="sl-kpi-m"><span class="sl-kpi-v"><?= number_format((int) ($stats['new'] ?? 0)) ?></span><span class="sl-kpi-l">Not Enrolled</span><span class="sl-kpi-s">Active, no class yet</span></span>
    </a>
    <a class="sl-kpi sl-t-amber <?= $cur === 'pending' ? 'on' : '' ?>" href="<?= $listUrl(['status' => 'pending', 'incomplete' => '']) ?>" title="Registrations waiting for approval">
      <span class="sl-kpi-ic"><i class="ri-time-line"></i></span>
      <span class="sl-kpi-m"><span class="sl-kpi-v"><?= number_format((int) ($stats['pending'] ?? 0)) ?></span><span class="sl-kpi-l">Pending</span><span class="sl-kpi-s"><?= (int) ($stats['pending'] ?? 0) ? 'Tap to review' : 'Nothing waiting' ?></span></span>
    </a>
    <a class="sl-kpi sl-t-slate <?= $cur === 'inactive' ? 'on' : '' ?>" href="<?= $listUrl(['status' => 'inactive', 'incomplete' => '']) ?>" title="Show inactive students">
      <span class="sl-kpi-ic"><i class="ri-user-unfollow-line"></i></span>
      <span class="sl-kpi-m"><span class="sl-kpi-v"><?= number_format((int) ($stats['inactive'] ?? 0)) ?></span><span class="sl-kpi-l">Inactive</span><span class="sl-kpi-s">Deactivated students</span></span>
    </a>
    <a class="sl-kpi sl-t-red" href="<?= base_url('admin/invoices?status=outstanding') ?>" title="Open outstanding invoices">
      <span class="sl-kpi-ic"><i class="ri-bill-line"></i></span>
      <span class="sl-kpi-m"><span class="sl-kpi-v">$<?= number_format($stats['fees_due'], 0) ?></span><span class="sl-kpi-l">Fees Due</span><span class="sl-kpi-s">Open outstanding invoices</span></span>
    </a>
  </div>

  <!-- Search + filters (server side, same params as before) -->
  <div class="sl-bar" data-tour="student-search">
    <form class="sl-search" method="GET" action="<?= base_url('admin/students') ?>" role="search">
      <i class="ri-search-line"></i>
      <input type="hidden" name="status" value="<?= esc($cur, 'attr') ?>">
      <?php if ($incomplete): ?><input type="hidden" name="incomplete" value="1"><?php endif; ?>
      <input type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search name, Login ID, student code or parent" aria-label="Search students">
      <?php if ($q !== ''): ?><a class="sl-clear" href="<?= $listUrl(['q' => '']) ?>" title="Clear search" aria-label="Clear search"><i class="ri-close-line"></i></a><?php endif; ?>
      <button type="submit">Search</button>
    </form>
    <a class="sl-chip <?= $incomplete ? 'on' : '' ?>" href="<?= $listUrl(['incomplete' => $incomplete ? '' : '1']) ?>" title="Students missing date of birth or grade">
      <i class="ri-error-warning-line"></i> Incomplete profiles<?= $incomplete ? ' <i class="ri-close-line"></i>' : '' ?>
    </a>
  </div>

  <?= $this->include('partials/productivity_toolbar') ?>

  <div class="sl-card">
    <?php if (empty($students)): ?>
      <div class="sl-empty">
        <i class="ri-user-heart-line"></i>
        <?php if ($q !== '' || $cur !== 'active' || $incomplete): ?>
          <h4>No students match these filters</h4>
          <p style="margin:0 0 14px;">Try another search or status.</p>
          <a href="<?= base_url('admin/students') ?>" class="sl-btn"><i class="ri-refresh-line"></i> Clear filters</a>
        <?php else: ?>
          <h4>No students yet</h4>
          <p style="margin:0 0 14px;">Add your first student or share a registration link.</p>
          <a href="<?= base_url('admin/students/create') ?>" class="sl-btn sl-btn-primary"><i class="ri-user-add-line"></i> Add Student</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="sl-head">
        <label class="pt-col-check"><input type="checkbox" class="pt-check" data-pt-all title="Select page" aria-label="Select all on this page"></label>
        <span>Student</span><span>Student ID</span><span>Parent</span><span>Classes</span><span>Fees due</span><span>Status</span><span style="text-align:right;">Joined</span><span aria-hidden="true"></span>
      </div>
      <div id="slList">
      <?php foreach ($students as $s):
          $sid   = (int) $s['id'];
          $sname = trim($s['first_name'] . ' ' . $s['last_name']);
          $meta  = student_meta($s['dob'] ?? null, $s['grade_level'] ?? null);
          $miss  = student_profile_incomplete($s);
          $st    = $s['status'];
          $noCls = $st === 'active' && (int) $s['enrolled_classes'] === 0;
          if ($st === 'active')      { $tg = ['Deactivate', 'user-unfollow', 'warn']; }
          elseif ($st === 'pending') { $tg = ['Approve registration', 'check', 'ok']; }
          else                       { $tg = ['Activate', 'user-follow', 'ok']; }
      ?>
        <div class="sl-row is-<?= esc($st, 'attr') ?>" data-pt-row>
          <input type="checkbox" class="pt-check" data-pt-id="<?= $sid ?>" aria-label="Select <?= esc($sname, 'attr') ?>">
          <div class="sl-person">
            <a class="sl-ava" href="<?= base_url('admin/students/view/' . $sid) ?>" tabindex="-1" aria-hidden="true"><?= $avatar($s) ?></a>
            <div style="min-width:0;">
              <a class="sl-name" href="<?= base_url('admin/students/view/' . $sid) ?>"><?= esc($sname) ?></a>
              <div class="sl-meta"><?= esc(implode(' · ', array_filter([$s['student_login_id'] ?? '', $meta]))) ?: '—' ?></div>
              <?php if ($miss): ?><a class="sl-miss" href="<?= base_url('admin/students/edit/' . $sid) ?>" title="Add the missing details"><i class="ri-error-warning-line"></i> Missing <?= esc(implode(' + ', $miss)) ?></a><?php endif; ?>
            </div>
          </div>
          <div class="sl-info">
            <div class="sl-c-id" data-l="ID"><span class="sl-id"><?= esc($s['uid'] ?? '—') ?></span></div>
            <div class="sl-parent" data-l="Parent">
              <?php if (!empty($s['parent_name'])): ?>
                <b><?= esc($s['parent_name']) ?></b>
                <?php if (!empty($s['parent_phone'])): ?><a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', (string) $s['parent_phone']), 'attr') ?>"><?= esc(format_phone($s['parent_phone'], $s['parent_phone_country_code'] ?? null, false)) ?></a><?php endif; ?>
              <?php else: ?><span>—</span><?php endif; ?>
            </div>
            <div data-l="Classes"><span class="sl-num"><?= (int) $s['enrolled_classes'] ?></span></div>
            <div data-l="Fees due">
              <?php if ($s['fees_due'] > 0): ?><a class="sl-due" href="<?= base_url('admin/students/view/' . $sid) ?>#svPay" title="Open the payment summary">$<?= number_format($s['fees_due'], 0) ?></a>
              <?php else: ?><span class="sl-nil">Nil</span><?php endif; ?>
            </div>
            <div class="sl-c-status" data-l="Status"><div class="sl-pills">
              <span class="sl-pill b-<?= esc($st, 'attr') ?>"><?= esc(ucfirst($st)) ?></span>
              <?php if ($noCls): ?><span class="sl-pill b-new" title="Active but not enrolled in any class yet">No class</span><?php endif; ?>
            </div></div>
            <div class="sl-c-joined sl-joined" data-l="Joined" style="text-align:right;"><?= date('M j, Y', strtotime($s['created_at'])) ?></div>
          </div>
          <div class="sl-acts">
            <a class="sl-ib" href="<?= base_url('admin/students/view/' . $sid) ?>" title="Open Student 360" aria-label="Open Student 360 for <?= esc($sname, 'attr') ?>" data-tour="student-360"><i class="ri-eye-line"></i></a>
            <button type="button" class="sl-ib sl-more" aria-haspopup="true" aria-expanded="false" aria-label="More actions for <?= esc($sname, 'attr') ?>" title="Edit &amp; more actions" data-tour="student-edit" onclick="slMenu(event, <?= $sid ?>)"><i class="ri-more-2-fill"></i></button>
            <div class="sl-menu" id="slMenu<?= $sid ?>" role="menu">
              <a role="menuitem" href="<?= base_url('admin/students/view/' . $sid) ?>"><i class="ri-user-3-line"></i> Open Student 360</a>
              <a role="menuitem" href="<?= base_url('admin/students/edit/' . $sid) ?>"><i class="ri-edit-line"></i> Edit student</a>
              <?php if ($st !== 'pending'): ?>
              <a role="menuitem" href="<?= base_url('admin/messages?compose=1&to_id=' . $sid . '&to_type=student&to_name=' . urlencode($sname)) ?>"><i class="ri-message-3-line"></i> Message</a>
              <?php if ($s['fees_due'] > 0): ?><a role="menuitem" href="<?= base_url('admin/students/view/' . $sid) ?>#svPay"><i class="ri-bank-card-line"></i> Fees &amp; payments</a><?php endif; ?>
              <?php endif; ?>
              <?php if (!$archived): ?>
              <hr>
              <form method="POST" action="<?= base_url('admin/students/toggle/' . $sid) ?>"><?= csrf_field() ?>
                <button type="submit" role="menuitem" class="<?= $tg[2] ?>" onclick="return confirm(<?= esc(json_encode($tg[0] . ' — ' . $sname . '?'), 'attr') ?>)"><i class="ri-<?= $tg[1] ?>-line"></i> <?= $tg[0] ?></button>
              </form>
              <?php endif; ?>
              <?php if ($st === 'pending'): ?>
              <button type="button" role="menuitem" class="danger" onclick="slCloseMenus();confirmDeletePendingStudent(<?= $sid ?>)"><i class="ri-delete-bin-line"></i> Delete pending registration</button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      </div>

      <div class="pager">
        <div class="pager-info">Showing <?= $from ?>–<?= $to ?> of <?= number_format($total) ?> students</div>
        <?php if ($pages > 1): ?>
        <div class="pager-btns">
          <?= view('partials/pager_btns', ['page' => $page, 'pages' => $pages, 'url' => fn (int $p) => $listUrl(['page' => $p])]) ?>
        </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Delete Pending Registration confirmation (V2.0.022) -->
<div class="std-modal-bg" id="delPendingModal" onclick="if(event.target===this)closeDelPendingModal()">
  <div class="std-modal">
    <h3 class="std-modal-title"><i class="ri-delete-bin-line"></i> Delete Pending Registration</h3>
    <p class="std-modal-note">Are you sure you want to permanently delete this pending student registration?</p>
    <div class="std-modal-note">
      This will permanently remove:
      <ul>
        <li>Student registration</li>
        <li>Student profile</li>
        <li>Student account (if created)</li>
        <li>Any registration records created during signup</li>
      </ul>
      <strong>This action cannot be undone.</strong>
    </div>
    <form method="post" id="delPendingForm" action="">
      <?= csrf_field() ?>
      <div class="std-modal-row">
        <button type="button" class="std-modal-cancel" onclick="closeDelPendingModal()">Cancel</button>
        <button type="submit" class="std-modal-del"><i class="ri-delete-bin-line"></i> Delete Registration</button>
      </div>
    </form>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  window.PT_TOTAL = <?= min((int) $total, 500) ?>;
</script>
<script src="<?= base_url('assets/js/bulk-ops.js?v=' . @filemtime(FCPATH . 'assets/js/bulk-ops.js')) ?>"></script>
<script>
  function confirmDeletePendingStudent(id) {
    document.getElementById('delPendingForm').action = '<?= base_url('admin/students/delete/') ?>' + id;
    document.getElementById('delPendingModal').classList.add('show');
  }
  function closeDelPendingModal() {
    document.getElementById('delPendingModal').classList.remove('show');
  }

  /* V5.7.009 — row ⋮ menu (fixed-positioned; follows its button on scroll) */
  var slOpenBtn = null;
  function slCloseMenus(){ slOpenBtn = null; document.querySelectorAll('.sl-menu.open').forEach(function(m){ m.classList.remove('open'); }); document.querySelectorAll('.sl-more[aria-expanded="true"]').forEach(function(b){ b.setAttribute('aria-expanded','false'); }); }
  function slPlace(btn, m){
    var r = btn.getBoundingClientRect(), w = m.offsetWidth, h = m.offsetHeight;
    if (r.bottom < 0 || r.top > innerHeight) { slCloseMenus(); return; }
    var left = Math.max(8, Math.min(r.right - w, innerWidth - w - 8));
    var top = r.bottom + 6; if (top + h > innerHeight - 8) top = Math.max(8, r.top - h - 6);
    m.style.left = left + 'px'; m.style.top = top + 'px';
  }
  function slMenu(e, id){
    e.stopPropagation();
    var btn = e.currentTarget, m = document.getElementById('slMenu' + id), was = m.classList.contains('open');
    slCloseMenus(); if (was) return;
    m.classList.add('open'); btn.setAttribute('aria-expanded','true'); slOpenBtn = btn; slPlace(btn, m);
    var first = m.querySelector('a,button'); if (first) first.focus({preventScroll:true});
  }
  document.addEventListener('click', function(e){ if (!e.target.closest('.sl-menu')) slCloseMenus(); });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && document.getElementById('delPendingModal').classList.contains('show')) { closeDelPendingModal(); return; }
    var m = document.querySelector('.sl-menu.open'); if (!m) return;
    if (e.key === 'Escape') { var b = slOpenBtn; slCloseMenus(); if (b) b.focus(); }
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var it = Array.prototype.filter.call(m.querySelectorAll('a,button'), function(x){ return x.offsetParent !== null; }), i = it.indexOf(document.activeElement); it[(i + (e.key === 'ArrowDown' ? 1 : -1) + it.length) % it.length].focus(); }
  });
  function slFollow(){ var m = document.querySelector('.sl-menu.open'); if (m && slOpenBtn) slPlace(slOpenBtn, m); }
  window.addEventListener('scroll', slFollow, true); window.addEventListener('resize', slFollow);
</script>
<?= $this->endSection() ?>
