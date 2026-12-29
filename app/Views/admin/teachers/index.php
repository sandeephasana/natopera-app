<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/productivity.css?v=' . @filemtime(FCPATH . 'assets/css/productivity.css')) ?>">
<?php
  // V5.7.007 — Staff list redesigned in the Class View style + safe delete.
  $teacherClasses = $teacherClasses ?? [];
  $canDelete      = !empty($canDelete);
  $archived       = !empty($archived);
  $total    = count($teachers);
  $active   = count(array_filter($teachers, fn ($t) => $t['status'] === 'active'));
  $inactive = $total - $active;
  $classes  = array_sum(array_column($teachers, 'active_classes'));
  // V5.9.000 — each student once (the per-teacher column counts shared students per teacher).
  $students = isset($distinctStudents) ? (int) $distinctStudents : array_sum(array_column($teachers, 'student_count'));
  // Class Leader = asst_teacher + designation 'Class Leader' (same rule as the class team).
  $cts      = new \App\Services\ClassTeacherService();
  $kind     = fn ($t) => $cts->deriveRole($t['role'] ?? null, $t['designation'] ?? null);
  $leads    = count(array_filter($teachers, fn ($t) => $kind($t) === 'lead'));
  $asst     = count(array_filter($teachers, fn ($t) => $kind($t) === 'assistant'));
  $roleLabel = fn ($t) => !empty($t['designation']) ? $t['designation'] : ($t['role'] === 'asst_teacher' ? 'Asst. Teacher' : 'Teacher');
  $lastSeen = function ($dt) {
      if (empty($dt)) return 'Never signed in';
      $d = (int) floor((time() - strtotime($dt)) / 86400);
      return $d <= 0 ? 'Active today' : ($d === 1 ? 'Active yesterday' : ($d < 30 ? 'Active ' . $d . ' days ago' : 'Last seen ' . date('M j, Y', strtotime($dt))));
  };
?>
<style>
.tl-wrap{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:16px 20px 70px;color:var(--text-primary);}
/* header */
.tl-hero{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);padding:14px 16px;margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;gap:10px 16px;flex-wrap:wrap;}
.tl-title{font-size:22px;font-weight:900;margin:0;line-height:1.2;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.tl-sub{font-size:14.5px;color:var(--text-secondary);margin:2px 0 0;}
.tl-btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);border-radius:10px;padding:8px 13px;font:inherit;font-size:14.5px;font-weight:800;cursor:pointer;text-decoration:none;white-space:nowrap;transition:border-color .14s,background .14s,color .14s;}
.tl-btn:hover{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.tl-btn i{font-size:16px;}
.tl-btn-primary{background:var(--accent-grad);color:#fff;border-color:transparent;}
.tl-btn-primary:hover{color:#fff;background:var(--accent-grad);box-shadow:0 4px 14px rgba(17,17,17,.22);}
.tl-flash{border-radius:12px;padding:10px 14px;margin-bottom:12px;font-size:15px;display:flex;align-items:center;gap:8px;font-weight:600;}
/* KPIs */
.tl-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:12px;}
@media(max-width:900px){.tl-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;}}
.tl-kpi{--t:#0369a1;--tb:#e0f2fe;display:flex;align-items:center;gap:10px;text-align:left;background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:10px 12px;box-shadow:var(--shadow-card);font:inherit;color:inherit;cursor:pointer;min-width:0;transition:transform .14s,border-color .14s;}
.tl-kpi:hover,.tl-kpi.on{border-color:var(--t);}
.tl-kpi:hover{transform:translateY(-1px);}
.tl-kpi-ic{width:36px;height:36px;border-radius:10px;background:var(--tb);color:var(--t);display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 auto;}
.tl-kpi-m{min-width:0;flex:1;}
.tl-kpi-v{display:block;font-size:20px;font-weight:900;line-height:1.1;color:var(--t);}
.tl-kpi-l{display:block;font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;}
.tl-kpi-s{display:block;font-size:12.5px;color:var(--text-secondary);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.tl-t-blue{--t:#0369a1;--tb:#e0f2fe;} .tl-t-green{--t:#047857;--tb:#d1fae5;} .tl-t-royal{--t:#1d4ed8;--tb:#dbeafe;} .tl-t-slate{--t:#334155;--tb:#e2e8f0;}
/* filter bar */
.tl-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;}
.tl-search{flex:1 1 240px;display:flex;align-items:center;gap:8px;background:var(--card-surface);border:1px solid var(--border-default);border-radius:11px;padding:0 12px;height:40px;}
.tl-search i{color:var(--text-secondary);font-size:17px;}
.tl-search input{border:0;outline:0;background:transparent;font:inherit;font-size:15px;color:var(--text-primary);width:100%;min-width:0;}
.tl-seg{display:inline-flex;background:var(--card-surface);border:1px solid var(--border-default);border-radius:11px;padding:3px;gap:2px;}
.tl-seg button{border:0;background:none;font:inherit;font-size:14px;font-weight:800;color:var(--text-secondary);padding:6px 11px;border-radius:8px;cursor:pointer;white-space:nowrap;}
.tl-seg button[aria-pressed="true"]{background:var(--accent-grad);color:#fff;}
.tl-seg b{font-weight:800;opacity:.75;margin-left:3px;}
.tl-select{height:40px;border:1px solid var(--border-default);border-radius:11px;background:var(--card-surface);color:var(--text-body);font:inherit;font-size:14.5px;font-weight:700;padding:0 10px;}
/* list */
.tl-card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);overflow:hidden;}
.tl-head,.tl-row{display:grid;grid-template-columns:28px minmax(220px,1.4fr) minmax(180px,1.3fr) 150px 140px 44px;align-items:center;gap:12px;padding:10px 16px;}
.tl-head{background:var(--bg-card-3,#f8fafc);border-bottom:1px solid var(--border-subtle);font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;}
.tl-row{border-bottom:1px solid var(--border-subtle);transition:background .12s;}
.tl-row:last-child{border-bottom:0;}
.tl-row:hover{background:var(--hover-surface);}
.tl-row.is-inactive .tl-person{opacity:.62;}
.tl-row.pt-row-on{background:var(--hover-surface);}
.tl-person{display:flex;align-items:center;gap:11px;min-width:0;}
.tl-ava{width:42px;height:42px;border-radius:12px;flex:0 0 auto;overflow:hidden;background:linear-gradient(135deg,var(--ic-purple,#e0f2fe),var(--ic-blue,#dbeafe));color:var(--accent-text,#0369a1);display:flex;align-items:center;justify-content:center;font-size:17px;font-weight:900;}
.tl-ava img{width:100%;height:100%;object-fit:cover;}
.tl-name{font-size:16px;font-weight:800;color:var(--text-primary);text-decoration:none;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.tl-name:hover{color:var(--accent-text);}
.tl-meta{font-size:13.5px;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.tl-chips{display:flex;flex-wrap:wrap;gap:4px;align-items:center;margin-top:3px;}
.tl-chip{display:inline-flex;align-items:center;gap:4px;border-radius:999px;padding:1px 8px;font-size:12.5px;font-weight:800;white-space:nowrap;}
.tl-chip-role{background:#e0f2fe;color:#0369a1;}
.tl-chip-asst{background:#ede9fe;color:#5b21b6;}
.tl-chip-lead{background:#fef3c7;color:#92400e;}
.tl-chip-on{background:#d1fae5;color:#065f46;}
.tl-chip-off{background:#f1f5f9;color:#475569;}
.tl-cls{display:flex;flex-wrap:wrap;gap:4px;min-width:0;}
.tl-cls a{display:inline-block;max-width:100%;background:var(--bg-card-3,#f8fafc);border:1px solid var(--border-subtle);border-radius:8px;padding:2px 8px;font-size:13px;font-weight:700;color:var(--text-body);text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.tl-cls a:hover{border-color:var(--accent);color:var(--accent-text);}
.tl-cls .more{font-size:13px;font-weight:800;color:var(--text-secondary);padding:2px 4px;}
.tl-none{font-size:13.5px;color:var(--text-secondary);font-style:italic;}
.tl-stat{display:flex;gap:14px;}
.tl-stat b{display:block;font-size:17px;font-weight:900;line-height:1.1;}
.tl-stat span{font-size:11.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;}
.tl-seen{font-size:13.5px;color:var(--text-secondary);}
.tl-acts{display:flex;gap:5px;justify-content:flex-end;}
.tl-ib{width:34px;height:34px;border-radius:9px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);display:inline-flex;align-items:center;justify-content:center;font-size:17px;cursor:pointer;text-decoration:none;transition:.12s;padding:0;}
.tl-ib:hover{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.tl-ib.ok:hover{border-color:#059669;color:#059669;background:#ecfdf5;}
.tl-ib.warn:hover{border-color:#d97706;color:#b45309;background:#fffbeb;}
.tl-ib.danger{color:#b91c1c;}
.tl-ib.danger:hover{border-color:#dc2626;color:#dc2626;background:#fef2f2;}
.tl-acts form{margin:0;}
.tl-more[aria-expanded="true"]{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.tl-menu{display:none;position:fixed;z-index:1500;min-width:220px;background:var(--card-surface,#fff);border:1px solid var(--border-default);border-radius:13px;box-shadow:var(--shadow-card-lg,0 12px 34px rgba(0,0,0,.16));padding:5px;}
.tl-menu.open{display:block;}
.tl-menu a,.tl-menu button{display:flex;align-items:center;gap:9px;width:100%;padding:9px 11px;border:0;background:none;font:inherit;font-size:14.5px;font-weight:700;color:var(--text-body);text-align:left;cursor:pointer;border-radius:8px;text-decoration:none;white-space:nowrap;}
.tl-menu a:hover,.tl-menu button:hover,.tl-menu a:focus-visible,.tl-menu button:focus-visible{background:var(--hover-surface);color:var(--accent-text);outline:0;}
.tl-menu i{font-size:17px;}
.tl-menu .danger{color:#b91c1c;}
.tl-menu .danger:hover{background:#fef2f2;color:#dc2626;}
.tl-menu hr{margin:4px 6px;border:0;border-top:1px solid var(--border-subtle);}
.tl-menu form{margin:0;}
.tl-empty{padding:44px 20px;text-align:center;color:var(--text-secondary);}
.tl-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.45;}
.tl-nomatch{display:none;padding:26px 16px;text-align:center;color:var(--text-secondary);font-size:15px;}
@media(max-width:1180px){
  .tl-head{display:none;}
  .tl-row{grid-template-columns:28px minmax(0,1fr) auto;grid-template-areas:"chk person acts" "chk cls cls" "chk stat seen";gap:8px 12px;padding:12px 14px;}
  .tl-row > .pt-check{grid-area:chk;align-self:start;margin-top:12px;}
  .tl-person{grid-area:person;}
  .tl-cls{grid-area:cls;}
  .tl-stat{grid-area:stat;}
  .tl-seen{grid-area:seen;text-align:right;align-self:center;}
  .tl-acts{grid-area:acts;}
}
@media(max-width:640px){
  .tl-wrap{padding:12px 0 70px;}
  .tl-hero{padding:12px;}
  .tl-hero > div:first-child{flex:1 1 100%;}
  .tl-hero .tl-btn-primary{flex:1;justify-content:center;}
  .tl-title{font-size:20px;}
  .tl-bar .tl-seg{flex:1 1 100%;}
  .tl-bar .tl-seg button{flex:1;}
  .tl-bar .tl-select{flex:1 1 100%;}
  .tl-row{grid-template-columns:24px minmax(0,1fr) auto;grid-template-areas:"chk person acts" "chk cls cls" "chk stat stat";}
  .tl-seen{display:none;}
  .tl-acts{align-self:start;}
  .tl-more{width:38px;height:38px;}
  .tl-kpi-ic{display:none;}
}
/* delete dialog */
.tl-ov{display:none;position:fixed;inset:0;background:rgba(12,13,16,.55);z-index:2000;align-items:center;justify-content:center;padding:18px;}
.tl-ov.open{display:flex;}
.tl-dlg{background:var(--card-surface,#fff);border-radius:18px;max-width:480px;width:100%;box-shadow:0 24px 70px rgba(0,0,0,.3);overflow:hidden;max-height:90vh;display:flex;flex-direction:column;}
.tl-dlg-hd{padding:16px 20px 6px;display:flex;align-items:flex-start;gap:12px;}
.tl-dlg-ic{width:42px;height:42px;border-radius:12px;background:#fee2e2;color:#b91c1c;display:flex;align-items:center;justify-content:center;font-size:21px;flex:0 0 auto;}
.tl-dlg h3{margin:0;font-size:18.5px;font-weight:900;color:var(--text-primary);}
.tl-dlg-bd{padding:6px 20px 14px;font-size:15px;color:var(--text-body);overflow-y:auto;}
.tl-dlg-bd p{margin:6px 0;}
.tl-dcls{list-style:none;margin:10px 0;padding:0;border:1px solid var(--border-subtle);border-radius:12px;overflow:hidden;}
.tl-dcls li{padding:9px 12px;border-bottom:1px solid var(--border-subtle);font-size:14.5px;}
.tl-dcls li:last-child{border-bottom:0;}
.tl-dcls b{font-weight:800;}
.tl-dcls small{display:block;color:var(--text-secondary);font-size:13px;margin-top:1px;}
.tl-dcls .lead{color:#b45309;font-weight:800;}
.tl-dnote{background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;padding:9px 12px;font-size:14px;margin-top:10px;}
.tl-dlg-ft{padding:12px 20px 16px;display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;border-top:1px solid var(--border-subtle);}
.tl-dlg-ft .tl-btn{min-width:110px;justify-content:center;}
.tl-btn-danger{background:#dc2626;color:#fff;border-color:#dc2626;}
.tl-btn-danger:hover{background:#b91c1c;color:#fff;border-color:#b91c1c;}
.tl-btn[disabled]{opacity:.55;pointer-events:none;}
.tl-toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%) translateY(20px);background:#065f46;color:#fff;padding:12px 18px;border-radius:12px;font-size:15px;font-weight:700;z-index:2100;opacity:0;transition:.25s;pointer-events:none;box-shadow:0 12px 34px rgba(0,0,0,.3);max-width:calc(100vw - 32px);}
.tl-toast.show{opacity:1;transform:translateX(-50%) translateY(0);}
@media(max-width:640px){.tl-dlg-ft .tl-btn{flex:1;}}
</style>

<div class="tl-wrap">
  <section class="tl-hero">
    <div>
      <h1 class="tl-title"><?= $archived ? 'Archived Staff' : 'Staff' ?> <?= function_exists('help_page_key') ? help_button(help_page_key()) : '' ?></h1>
      <p class="tl-sub"><?= $archived ? 'Teachers who were archived. Restore them from the toolbar.' : 'Teachers, assistant teachers and class leads' ?></p>
    </div>
    <?php if (!$archived): ?>
      <a href="<?= base_url('admin/teachers/create') ?>" class="tl-btn tl-btn-primary"><i class="ri-user-add-line"></i> Add Staff</a>
    <?php else: ?>
      <a href="<?= base_url('admin/teachers') ?>" data-back class="tl-btn"><i class="ri-arrow-left-line"></i> Active staff</a>
    <?php endif; ?>
  </section>

  <?php foreach (['success' => ['var(--bg-success,#d1fae5)', 'var(--text-success,#065f46)', 'ri-checkbox-circle-line'], 'error' => ['#fee2e2', '#b91c1c', 'ri-error-warning-line']] as $k => $st): if (session()->getFlashdata($k)): ?>
    <div class="tl-flash" style="background:<?= $st[0] ?>;color:<?= $st[1] ?>;"><i class="<?= $st[2] ?>"></i><?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <div class="tl-kpis">
    <button type="button" class="tl-kpi tl-t-blue" data-kpi="all" title="Show everyone">
      <span class="tl-kpi-ic"><i class="ri-user-star-line"></i></span>
      <span class="tl-kpi-m"><span class="tl-kpi-v" id="kTotal"><?= $total ?></span><span class="tl-kpi-l">Total Staff</span><span class="tl-kpi-s"><?= $leads ?> lead<?= $leads === 1 ? '' : 's' ?> · <?= $asst ?> assistant<?= $asst === 1 ? '' : 's' ?></span></span>
    </button>
    <button type="button" class="tl-kpi tl-t-green" data-kpi="active" title="Show active staff only">
      <span class="tl-kpi-ic"><i class="ri-checkbox-circle-line"></i></span>
      <span class="tl-kpi-m"><span class="tl-kpi-v" id="kActive"><?= $active ?></span><span class="tl-kpi-l">Active</span><span class="tl-kpi-s"><?= $inactive ?> inactive</span></span>
    </button>
    <button type="button" class="tl-kpi tl-t-royal" data-kpi="noclass" title="Show staff without a class">
      <span class="tl-kpi-ic"><i class="ri-book-open-line"></i></span>
      <span class="tl-kpi-m"><span class="tl-kpi-v"><?= $classes ?></span><span class="tl-kpi-l">Class Assignments</span><span class="tl-kpi-s"><?= count(array_filter($teachers, fn ($t) => (int) $t['active_classes'] === 0)) ?> without a class</span></span>
    </button>
    <div class="tl-kpi tl-t-slate" style="cursor:default;">
      <span class="tl-kpi-ic"><i class="ri-user-heart-line"></i></span>
      <span class="tl-kpi-m"><span class="tl-kpi-v"><?= $students ?></span><span class="tl-kpi-l">Students Taught</span><span class="tl-kpi-s">Distinct, active enrollments</span></span>
    </div>
  </div>

  <?= $this->include('partials/productivity_toolbar') ?>

  <?php if (empty($teachers)): ?>
    <div class="tl-card tl-empty">
      <i class="ri-user-star-line"></i>
      <?php if ($archived): ?>
        <p style="font-size:16px;font-weight:700;margin:0;">No archived staff</p>
      <?php else: ?>
        <p style="font-size:16px;font-weight:700;margin:0 0 12px;">No teachers yet</p>
        <a href="<?= base_url('admin/teachers/create') ?>" class="tl-btn tl-btn-primary"><i class="ri-user-add-line"></i> Add your first teacher</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
  <div class="tl-bar">
    <label class="tl-search"><i class="ri-search-line"></i><input type="search" id="tlSearch" placeholder="Search name, email, phone or class" aria-label="Search staff" autocomplete="off"></label>
    <div class="tl-seg" role="group" aria-label="Status filter">
      <button type="button" data-st="all" aria-pressed="true">All<b><?= $total ?></b></button>
      <button type="button" data-st="active" aria-pressed="false">Active<b><?= $active ?></b></button>
      <button type="button" data-st="inactive" aria-pressed="false">Inactive<b><?= $inactive ?></b></button>
    </div>
    <select class="tl-select" id="tlRole" aria-label="Role filter">
      <option value="">All roles</option>
      <option value="lead">Class leads</option>
      <option value="teacher">Teachers</option>
      <option value="assistant">Assistant teachers</option>
      <option value="noclass">Without a class</option>
    </select>
  </div>

  <div class="tl-card">
    <div class="tl-head"><span></span><span>Staff member</span><span>Active classes</span><span>Teaching</span><span>Last sign-in</span><span></span></div>
    <div id="tlList">
    <?php foreach ($teachers as $t):
        $tid   = (int) $t['id'];
        $tname = trim(($t['first_name'] ?? '') . ' ' . ($t['last_name'] ?? ''));
        $cls   = $teacherClasses[$tid] ?? [];
        $av    = $t['avatar'] ?? $t['profile_pic'] ?? '';
        $isOn  = $t['status'] === 'active';
        $hay   = mb_strtolower($tname . ' ' . ($t['email'] ?? '') . ' ' . ($t['phone'] ?? '') . ' ' . ($t['specialization'] ?? '') . ' ' . implode(' ', array_column($cls, 'name')));
    ?>
      <div class="tl-row <?= $isOn ? '' : 'is-inactive' ?>" data-pt-row data-tid="<?= $tid ?>" data-status="<?= $isOn ? 'active' : 'inactive' ?>" data-role="<?= esc($kind($t), 'attr') ?>" data-classes="<?= count($cls) ?>" data-hay="<?= esc($hay, 'attr') ?>">
        <input type="checkbox" class="pt-check tc-check" data-pt-id="<?= $tid ?>" aria-label="Select <?= esc($tname, 'attr') ?>">
        <div class="tl-person">
          <span class="tl-ava"><?php if ($av && is_file(FCPATH . ltrim($av, '/'))): ?><img src="<?= base_url($av) ?>" alt=""><?php else: ?><?= esc(strtoupper(mb_substr($t['first_name'] ?? '?', 0, 1) . mb_substr($t['last_name'] ?? '', 0, 1))) ?><?php endif; ?></span>
          <div style="min-width:0;">
            <a class="tl-name" href="<?= base_url('admin/teachers/view/' . $tid) ?>"><?= esc($tname) ?></a>
            <div class="tl-chips">
              <span class="tl-chip <?= ['lead' => 'tl-chip-lead', 'assistant' => 'tl-chip-asst'][$kind($t)] ?? 'tl-chip-role' ?>"><?= esc($roleLabel($t)) ?></span>
              <span class="tl-chip <?= $isOn ? 'tl-chip-on' : 'tl-chip-off' ?>"><?= esc(ucfirst($t['status'])) ?></span>
            </div>
            <div class="tl-meta"><?= esc($t['email'] ?: ($t['phone'] ?: '—')) ?><?php if (!empty($t['specialization'])): ?> · <?= esc($t['specialization']) ?><?php endif; ?></div>
          </div>
        </div>
        <div class="tl-cls">
          <?php if (!$cls): ?><span class="tl-none">No active class</span>
          <?php else: foreach (array_slice($cls, 0, 3) as $c): ?>
            <a href="<?= base_url('admin/classes/view/' . $c['id']) ?>" title="<?= esc($c['name'], 'attr') ?>"><?= esc($c['name']) ?></a>
          <?php endforeach; if (count($cls) > 3): ?><span class="more">+<?= count($cls) - 3 ?> more</span><?php endif; endif; ?>
        </div>
        <div class="tl-stat">
          <div><b style="color:#0369a1;"><?= (int) $t['active_classes'] ?></b><span>Classes</span></div>
          <div><b style="color:#1d4ed8;"><?= (int) $t['student_count'] ?></b><span>Students</span></div>
        </div>
        <div class="tl-seen"><?= esc($lastSeen($t['last_login_at'] ?? null)) ?></div>
        <div class="tl-acts">
          <button type="button" class="tl-ib tl-more" aria-haspopup="true" aria-expanded="false" aria-label="Actions for <?= esc($tname, 'attr') ?>" title="Actions" onclick="tlMenu(event, <?= $tid ?>)"><i class="ri-more-2-fill"></i></button>
          <div class="tl-menu" id="tlMenu<?= $tid ?>" role="menu">
            <a role="menuitem" href="<?= base_url('admin/teachers/view/' . $tid) ?>"><i class="ri-eye-line"></i> View profile</a>
            <?php if (!$archived): ?>
            <a role="menuitem" href="<?= base_url('admin/teachers/edit/' . $tid) ?>"><i class="ri-edit-line"></i> Edit details</a>
            <button type="button" role="menuitem" onclick='tlCloseMenus();sendCreds(<?= $tid ?>, <?= json_encode($tname) ?>, <?= json_encode($t['email'] ?? '') ?>)'><i class="ri-mail-send-line"></i> Send login credentials</button>
            <form method="POST" action="<?= base_url('admin/teachers/toggle/' . $tid) ?>"><?= csrf_field() ?>
              <button type="submit" role="menuitem"><i class="ri-<?= $isOn ? 'pause' : 'play' ?>-circle-line"></i> <?= $isOn ? 'Deactivate' : 'Activate' ?></button>
            </form>
            <?php endif; ?>
            <?php if ($canDelete): ?>
            <hr>
            <button type="button" role="menuitem" class="danger" onclick="tlCloseMenus();tlDelete(<?= $tid ?>)"><i class="ri-delete-bin-line"></i> Delete teacher</button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
    <div class="tl-nomatch" id="tlNoMatch">No staff match these filters.</div>
  </div>
  <?php endif; ?>
</div>

<!-- V5.7.007 — Delete teacher confirmation -->
<div class="tl-ov" id="tlDelOv" role="dialog" aria-modal="true" aria-labelledby="tlDelTitle">
  <div class="tl-dlg">
    <div class="tl-dlg-hd">
      <span class="tl-dlg-ic"><i class="ri-delete-bin-line"></i></span>
      <div style="min-width:0;"><h3 id="tlDelTitle">Delete teacher</h3></div>
    </div>
    <div class="tl-dlg-bd" id="tlDelBody"><p>Checking this teacher's classes…</p></div>
    <div class="tl-dlg-ft">
      <button type="button" class="tl-btn" id="tlDelNo">No</button>
      <button type="button" class="tl-btn tl-btn-danger" id="tlDelYes" disabled>Yes, delete</button>
    </div>
  </div>
</div>
<div class="tl-toast" id="tlToast" role="status" aria-live="polite"></div>

<!-- V4.1.000 — Send Credentials confirmation -->
<div id="credOverlay" style="display:none;position:fixed;inset:0;background:rgba(12, 13, 16,.6);z-index:2000;align-items:center;justify-content:center;padding:20px;">
  <div style="background:var(--card-surface,#fff);border-radius:16px;max-width:440px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,.3);overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border-subtle,#eee);display:flex;align-items:center;justify-content:space-between;gap:10px;">
      <h3 style="margin:0;font-size:17px;font-weight:900;display:flex;align-items:center;gap:8px;color:var(--text-primary,#111111);">
        <i class="ri-mail-send-line" style="color:#0284c7;"></i> Send Login Credentials
      </h3>
      <button type="button" onclick="closeCreds()" style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--text-secondary,#000);line-height:1;">&times;</button>
    </div>
    <form id="credForm" method="POST" action="">
      <?= csrf_field() ?>
      <div style="padding:18px 20px;">
        <div style="font-size:13px;font-weight:800;color:var(--text-secondary,#000);text-transform:uppercase;letter-spacing:.5px;">Teacher</div>
        <div id="credName" style="font-size:16.5px;font-weight:800;color:var(--text-primary,#111111);margin:3px 0 14px;"></div>

        <div style="font-size:13px;font-weight:800;color:var(--text-secondary,#000);text-transform:uppercase;letter-spacing:.5px;">Send credentials to</div>
        <input type="email" name="email" id="credEmail" required
               style="width:100%;box-sizing:border-box;margin-top:6px;padding:10px 12px;border:1.5px solid var(--border-field,#e5e7eb);border-radius:10px;font-size:15.5px;font-family:inherit;background:var(--bg-field,#fff);color:var(--text-primary,#111111);">
        <p id="credHint" style="font-size:13.5px;color:var(--text-secondary,#000);margin:7px 0 0;"></p>

        <div style="margin-top:14px;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:10px 12px;font-size:14px;color:#92400e;">
          <i class="ri-information-line"></i> A new temporary password will be generated and emailed. The teacher's current password stops working once the email is sent.
        </div>
      </div>
      <div style="padding:14px 20px;border-top:1px solid var(--border-subtle,#eee);display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;">
        <button type="button" onclick="closeCreds()" class="tl-btn">Cancel</button>
        <button type="submit" class="tl-btn tl-btn-primary"><i class="ri-mail-send-line"></i> Send Credentials</button>
      </div>
    </form>
  </div>
</div>
<script>
function sendCreds(id, name, email){
  var ov = document.getElementById('credOverlay');
  document.getElementById('credForm').action = '<?= base_url('admin/teachers/send-credentials') ?>/' + id;
  document.getElementById('credName').textContent = name || 'This teacher';
  var f = document.getElementById('credEmail'), hint = document.getElementById('credHint');
  f.value = email || '';
  if (email) {
    // Email is read-only once set — the teacher edit form treats it the same way.
    f.setAttribute('readonly', 'readonly');
    f.style.background = 'var(--bg-card-2,#f9f9f9)';
    hint.textContent = 'This is the address the teacher signs in with.';
  } else {
    f.removeAttribute('readonly');
    f.style.background = 'var(--bg-field,#fff)';
    hint.textContent = 'Email address is required to send login credentials.';
  }
  ov.style.display = 'flex';
  setTimeout(function(){ if(!email) f.focus(); }, 50);
}
function closeCreds(){ document.getElementById('credOverlay').style.display = 'none'; }
document.getElementById('credOverlay').addEventListener('click', function(e){ if (e.target === this) closeCreds(); });
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeCreds(); });
</script>

<script>
/* V5.7.008 — row actions live in a ⋮ menu (fixed-positioned so the card never clips it) */
function tlCloseMenus(){ tlOpenBtn = null; document.querySelectorAll('.tl-menu.open').forEach(function(m){ m.classList.remove('open'); }); document.querySelectorAll('.tl-more[aria-expanded="true"]').forEach(function(b){ b.setAttribute('aria-expanded','false'); }); }
var tlOpenBtn = null;
function tlPlace(btn, m){
  var r = btn.getBoundingClientRect(), w = m.offsetWidth, h = m.offsetHeight;
  if (r.bottom < 0 || r.top > innerHeight) { tlCloseMenus(); return; }
  var left = Math.max(8, Math.min(r.right - w, innerWidth - w - 8));
  var top = r.bottom + 6; if (top + h > innerHeight - 8) top = Math.max(8, r.top - h - 6);
  m.style.left = left + 'px'; m.style.top = top + 'px';
}
function tlMenu(e, id){
  e.stopPropagation();
  var btn = e.currentTarget, m = document.getElementById('tlMenu' + id), was = m.classList.contains('open');
  tlCloseMenus(); if (was) return;
  m.classList.add('open'); btn.setAttribute('aria-expanded','true'); tlOpenBtn = btn;
  tlPlace(btn, m);
  var first = m.querySelector('a,button'); if (first) first.focus({preventScroll:true});
}
document.addEventListener('click', function(e){ if (!e.target.closest('.tl-menu')) tlCloseMenus(); });
document.addEventListener('keydown', function(e){
  var m = document.querySelector('.tl-menu.open'); if (!m) return;
  if (e.key === 'Escape') { var b = tlOpenBtn; tlCloseMenus(); if (b) b.focus(); }
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var it = Array.prototype.slice.call(m.querySelectorAll('a,button')), i = it.indexOf(document.activeElement); it[(i + (e.key === 'ArrowDown' ? 1 : -1) + it.length) % it.length].focus(); }
});
/* keep the open menu glued to its button while the page scrolls; close once the button leaves the screen */
function tlFollow(){ var m = document.querySelector('.tl-menu.open'); if (m && tlOpenBtn) tlPlace(tlOpenBtn, m); }
window.addEventListener('scroll', tlFollow, true); window.addEventListener('resize', tlFollow);
</script>

<script>
/* V5.7.007 — search / filters + delete flow */
(function(){
  var list = document.getElementById('tlList'); if (!list) return;
  var q = document.getElementById('tlSearch'), role = document.getElementById('tlRole'), none = document.getElementById('tlNoMatch');
  var st = 'all';
  function apply(){
    var term = (q.value || '').trim().toLowerCase(), r = role.value, shown = 0;
    list.querySelectorAll('.tl-row').forEach(function(row){
      var ok = (!term || row.dataset.hay.indexOf(term) !== -1)
            && (st === 'all' || row.dataset.status === st)
            && (!r || (r === 'noclass' ? row.dataset.classes === '0' : row.dataset.role === r));
      row.hidden = !ok; if (ok) shown++;
    });
    none.style.display = shown ? 'none' : 'block';
  }
  q.addEventListener('input', apply); role.addEventListener('change', apply);
  document.querySelectorAll('.tl-seg button').forEach(function(b){
    b.addEventListener('click', function(){ st = b.dataset.st; document.querySelectorAll('.tl-seg button').forEach(function(x){ x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); }); apply(); });
  });
  document.querySelectorAll('[data-kpi]').forEach(function(k){
    k.addEventListener('click', function(){
      var v = k.dataset.kpi;
      if (v === 'noclass') { role.value = 'noclass'; st = 'all'; }
      else { role.value = ''; st = v; }
      document.querySelectorAll('.tl-seg button').forEach(function(x){ x.setAttribute('aria-pressed', x.dataset.st === st ? 'true' : 'false'); });
      apply(); list.closest('.tl-card').scrollIntoView({behavior:'smooth', block:'start'});
    });
  });
})();

var tlDelId = null, tlDelHasClasses = false;
function tlEsc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
function tlToast(msg, ok){ var t = document.getElementById('tlToast'); t.textContent = msg; t.style.background = ok === false ? '#b91c1c' : '#065f46'; t.classList.add('show'); clearTimeout(t._h); t._h = setTimeout(function(){ t.classList.remove('show'); }, 3600); }
function tlCloseDel(){ document.getElementById('tlDelOv').classList.remove('open'); tlDelId = null; }
async function tlDelete(id){
  var ov = document.getElementById('tlDelOv'), body = document.getElementById('tlDelBody'), yes = document.getElementById('tlDelYes'), no = document.getElementById('tlDelNo'), title = document.getElementById('tlDelTitle');
  tlDelId = id; tlDelHasClasses = false;
  title.textContent = 'Delete teacher'; body.innerHTML = '<p>Checking this teacher’s classes…</p>';
  yes.disabled = true; yes.textContent = 'Yes, delete'; no.textContent = 'No';
  ov.classList.add('open'); no.focus();
  try {
    var r = await fetch('<?= base_url('admin/teachers/delete-impact') ?>/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    var d = await r.json();
    if (!d.ok) { body.innerHTML = '<p>' + tlEsc(d.message || 'This teacher cannot be deleted.') + '</p>'; no.textContent = 'Close'; return; }
    var n = d.classes.length, name = tlEsc(d.name);
    if (n) {
      tlDelHasClasses = true;
      title.textContent = 'Remove from classes and delete?';
      var items = d.classes.map(function(c){
        var role = c.role === 'lead' ? '<span class="lead">Lead</span>' : (c.role === 'assistant' ? 'Assistant' : 'Teacher');
        var after = c.role === 'lead' ? (c.successor ? ' · ' + tlEsc(c.successor) + ' becomes lead' : ' · class will have no teacher') : '';
        return '<li><b>' + tlEsc(c.name) + '</b><small>' + role + ' · ' + c.students + ' student' + (c.students === 1 ? '' : 's') + (c.status !== 'active' ? ' · ' + tlEsc(c.status) : '') + after + '</small></li>';
      }).join('');
      body.innerHTML = '<p><b>' + name + '</b> is assigned to <b>' + n + ' class' + (n === 1 ? '' : 'es') + '</b>:</p><ul class="tl-dcls">' + items + '</ul>'
        + '<p>Do you want to remove ' + name + ' from ' + (n === 1 ? 'this class' : 'these classes') + ' and delete the teacher?</p>'
        + '<div class="tl-dnote"><i class="ri-information-line"></i> Classes, students, attendance and payments are kept. This cannot be undone.</div>';
      yes.textContent = 'Yes, remove & delete';
    } else {
      title.textContent = 'Delete teacher?';
      body.innerHTML = '<p><b>' + name + '</b> is not assigned to any class.</p><p>Delete this teacher permanently? This cannot be undone.</p>';
      yes.textContent = 'Yes, delete';
    }
    yes.disabled = false;
  } catch (e) {
    body.innerHTML = '<p>Could not check this teacher’s classes. Please try again.</p>'; no.textContent = 'Close';
  }
}
document.getElementById('tlDelNo').addEventListener('click', tlCloseDel);
document.getElementById('tlDelOv').addEventListener('click', function(e){ if (e.target === this) tlCloseDel(); });
document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && document.getElementById('tlDelOv').classList.contains('open')) tlCloseDel(); });
document.getElementById('tlDelYes').addEventListener('click', async function(){
  if (!tlDelId) return;
  var btn = this, id = tlDelId, meta = document.querySelector('meta[name="csrf-token"]');
  btn.disabled = true; btn.textContent = 'Deleting…';
  var fd = new FormData();
  fd.append('remove_from_classes', tlDelHasClasses ? '1' : '0');
  if (meta) fd.append(meta.dataset.name, meta.content);
  try {
    var r = await fetch('<?= base_url('admin/teachers/delete') ?>/' + id, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    var d = await r.json();
    if (d.csrf && meta) { meta.content = d.csrf; document.querySelectorAll('input[name="' + meta.dataset.name + '"]').forEach(function(i){ i.value = d.csrf; }); }
    if (!d.ok) { tlToast(d.message || 'Could not delete the teacher.', false); btn.disabled = false; btn.textContent = 'Try again'; return; }
    tlCloseDel();
    var row = document.querySelector('.tl-row[data-tid="' + id + '"]');
    if (row) { row.style.transition = 'opacity .25s'; row.style.opacity = '0'; setTimeout(function(){ row.remove(); }, 260); }
    var kt = document.getElementById('kTotal'); if (kt) kt.textContent = Math.max(0, (parseInt(kt.textContent, 10) || 1) - 1);
    if (row && row.dataset.status === 'active') { var ka = document.getElementById('kActive'); if (ka) ka.textContent = Math.max(0, (parseInt(ka.textContent, 10) || 1) - 1); }
    tlToast(d.message || 'Teacher deleted.');
  } catch (e) {
    tlToast('Could not delete the teacher. Please try again.', false); btn.disabled = false; btn.textContent = 'Try again';
  }
});
</script>

<script>
  // Total in the current scope — shown on the "Select all (N)" control. Capped at
  // the framework's own 500-record bulk limit.
  window.PT_TOTAL = <?= min(count($teachers), 500) ?>;
</script>
<script src="<?= base_url('assets/js/bulk-ops.js?v=' . @filemtime(FCPATH . 'assets/js/bulk-ops.js')) ?>"></script>
<?= $this->endSection() ?>
