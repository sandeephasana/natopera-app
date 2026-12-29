<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<link href="<?= base_url('assets/vendor/datatables.net-bs5/css/dataTables.bootstrap5.min.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/vendor/datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/vendor/datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css') ?>" rel="stylesheet">

<style>
/* ══════════════════════════════════════════════════════════════
   Projects Page — Design System (matches Employees page)
══════════════════════════════════════════════════════════════ */
:root {
  --proj-bg:        #f4f6fb;
  --proj-card:      #ffffff;
  --proj-border:    #e4e8f0;
  --proj-radius:    16px;
  --proj-radius-sm: 10px;
}

.proj-root { padding: 4px 0 40px; }

/* ── Page Header ─────────────────────────────────────────────── */
.proj-page-head {
  background: linear-gradient(135deg, #0d1b2a, #0f3460);
  border-radius: var(--proj-radius);
  padding: 26px 30px 22px;
  margin-bottom: 22px;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 14px;
}
.proj-page-title { font-size: 24px; font-weight: 900; color: #fff; margin: 0; }
.proj-page-sub   { font-size: 15px; color: rgba(255,255,255,.55); margin-top: 3px; }
.proj-page-head .btn-new {
  background: rgba(255,255,255,.15); color: #fff;
  border: 1.5px solid rgba(255,255,255,.3);
  border-radius: 10px; padding: 9px 18px;
  font-size: 15px; font-weight: 700;
  display: inline-flex; align-items: center; gap: 6px;
  text-decoration: none; transition: all .15s; white-space: nowrap;
}
.proj-page-head .btn-new:hover { background: rgba(255,255,255,.25); color: #fff; }

/* ── Stats Bar ───────────────────────────────────────────────── */
.proj-stats-bar { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; }
.proj-stat-chip {
  background: #fff; border: 1px solid var(--proj-border); border-radius: 12px;
  padding: 10px 20px; display: flex; align-items: center; gap: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,.04);
}
.proj-stat-num { font-size: 24px; font-weight: 900; line-height: 1; }
.proj-stat-lbl { font-size: 13px; font-weight: 700; color: #8898aa; text-transform: uppercase; letter-spacing: .4px; }
.proj-stat-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }

/* ── Tab Bar ─────────────────────────────────────────────────── */
.proj-tabs {
  display: flex; gap: 6px; margin-bottom: 20px;
  background: #eef0f7; border-radius: 12px; padding: 5px;
  width: fit-content;
}
.proj-tab {
  padding: 7px 20px; border-radius: 9px; font-size: 15px; font-weight: 700;
  border: none; background: transparent; color: #000;
  transition: all .18s; display: inline-flex; align-items: center; gap: 7px; cursor: pointer;
}
.proj-tab:hover { color: #0d1b2a; }
.proj-tab.active { background: #fff; color: #0d1b2a; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
.proj-tab-badge { border-radius: 20px; padding: 1px 8px; font-size: 12px; font-weight: 800; }

/* ── Menu & Stats Row ────────────────────────────────────────── */
.proj-menu-row {
  display: flex; align-items: center; justify-content: space-between;
  gap: 16px; flex-wrap: wrap; margin-bottom: 20px;
}
.proj-menu-row .proj-stats-bar,
.proj-menu-row .proj-tabs { margin-bottom: 0 !important; }

/* ── Mobile Layout Optimization (≤ 768px) ─────────────────────── */
@media (max-width: 768px) {
  .proj-menu-row { flex-direction: column !important; align-items: stretch !important; gap: 12px !important; }
  .proj-tabs {
    width: 100% !important; overflow-x: auto !important;
    white-space: nowrap !important; flex-wrap: nowrap !important;
    -webkit-overflow-scrolling: touch; padding: 6px !important; margin-bottom: 0 !important;
  }
  .proj-tab { flex-shrink: 0 !important; padding: 8px 14px !important; font-size: 14px !important; }
  .proj-stats-bar {
    display: grid !important; grid-template-columns: repeat(4, 1fr) !important;
    gap: 8px !important; width: 100% !important; margin-bottom: 0 !important;
  }
  .proj-stat-chip {
    padding: 10px 8px !important; gap: 6px !important;
    flex-direction: column !important; text-align: center !important;
    justify-content: center !important; border-radius: 12px !important;
  }
  .proj-stat-num { font-size: 20px !important; }
  .proj-stat-lbl { font-size: 11px !important; letter-spacing: 0 !important; white-space: nowrap; }
  .proj-stat-dot { width: 8px !important; height: 8px !important; }
  .hide-mobile { display: none !important; }
  .proj-page-head { padding: 18px 16px 16px; border-radius: 14px; margin-bottom: 14px; }
  .proj-page-title { font-size: 19px; }
  .proj-page-sub   { font-size: 13.5px; }
}

/* ── Table Card ──────────────────────────────────────────────── */
.proj-card {
  background: var(--proj-card);
  border-radius: var(--proj-radius);
  border: 1px solid var(--proj-border);
  box-shadow: 0 2px 14px rgba(13,27,42,.06);
  overflow: hidden;
}

/* ── Status Badges ───────────────────────────────────────────── */
.status-badge { cursor: pointer; font-size: calc(.75rem + 2px); padding: .35em .75em; border-radius: 6px; }
.status-badge.active    { background: #d1fae5; color: #065f46; }
.status-badge.on_hold   { background: #fef3c7; color: #92400e; }
.status-badge.completed { background: #dbeafe; color: #1e40af; }

/* ── Action Buttons (desktop) ────────────────────────────────── */
.proj-btn-icon {
  width: 32px; height: 32px; border-radius: 8px; border: none; cursor: pointer;
  display: inline-flex; align-items: center; justify-content: center; font-size: 16px;
  transition: all .15s; text-decoration: none; flex-shrink: 0;
}
.proj-btn-summary { background: #e0f2fe; color: #0369a1; }
.proj-btn-summary:hover { background: #bae6fd; color: #0369a1; }
.proj-btn-edit    { background: #f1f5f9; color: #475569; }
.proj-btn-edit:hover { background: #e2e8f0; color: #334155; }
.proj-btn-assign  { background: #dcfce7; color: #166534; }
.proj-btn-assign:hover { background: #bbf7d0; color: #166534; }
.proj-btn-expense { background: #fef9c3; color: #92400e; }
.proj-btn-expense:hover { background: #fef08a; color: #92400e; }
.proj-btn-delete  { background: #fef2f2; color: #dc2626; }
.proj-btn-delete:hover { background: #fee2e2; color: #dc2626; }

/* ── Table overrides ─────────────────────────────────────────── */
#datatable-buttons thead tr th {
  background: #f8fafc; font-size: 13px; font-weight: 800; text-transform: uppercase;
  letter-spacing: .5px; color: #000; padding: 12px 14px; border-bottom: 2px solid #e4e8f0;
}
#datatable-buttons tbody tr td {
  padding: 11px 14px; vertical-align: middle; font-size: 15px;
  color: #374151; border-bottom: 1px solid #f1f5f9;
}
#datatable-buttons tbody tr:hover td { background: #f8fafd; }
#datatable-buttons_filter { display: none; }
.avatar-xs { width: 28px; height: 28px; }
.avatar-xs .avatar-title { font-size: calc(.68rem + 2px); }
.avatar-group .avatar-xs + .avatar-xs { margin-left: -8px; }
.btn-xs { padding: .2rem .45rem; font-size: calc(.75rem + 2px); line-height: 1.3; border-radius: 5px; }

/* ══ MOBILE CARD VIEW ═══════════════════════════════════════════
   Shown only on ≤ 767px; desktop table hidden at same breakpoint
═══════════════════════════════════════════════════════════════ */
.proj-desktop-table { display: block; }
.proj-mobile-list   { display: none;  }

@media (max-width: 767.98px) {
  .proj-desktop-table { display: none !important; }
  .proj-mobile-list   { display: block !important; }
   /* ── MOBILE PROJECT CARDS (NEW DESIGN) ────────────────────────── */
   
}

/* ── Mobile Search Bar ─────────────────────────────────────── */
.proj-mob-search { margin-bottom: 14px; }
.proj-mob-search-wrap {
  position: relative; background: #fff; border-radius: 14px;
  border: 1.5px solid #e4e8f0; box-shadow: 0 2px 10px rgba(0,0,0,.05);
  display: flex; align-items: center; padding: 0 14px; gap: 8px;
}
.proj-mob-search-icon { font-size: 18px; color: #94a3b8; flex-shrink: 0; }
.proj-mob-search-input {
  flex: 1; border: none; background: transparent;
  padding: 13px 4px; font-size: 16px; color: #1e293b; outline: none;
}
.proj-mob-search-input::placeholder { color: #94a3b8; }
.proj-mob-search-clear {
  border: none; background: #f1f5f9; border-radius: 50%;
  width: 26px; height: 26px; min-width: 26px;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; color: #000; font-size: 16px;
}
.proj-mob-count { font-size: 13.5px; color: #94a3b8; font-weight: 600; margin-bottom: 10px; padding-left: 2px; }

/* ── Mobile Filter Tabs ─────────────────────────────────────── */
.proj-mob-tabs {
  display: flex; gap: 6px; margin-bottom: 14px;
  background: #eef0f7; border-radius: 12px; padding: 5px;
  overflow-x: auto; -webkit-overflow-scrolling: touch;
  scrollbar-width: none; flex-wrap: nowrap;
}
.proj-mob-tabs::-webkit-scrollbar { display: none; }
.proj-mob-tab {
  flex-shrink: 0; padding: 7px 14px; border-radius: 9px;
  font-size: 14px; font-weight: 700; border: none;
  background: transparent; color: #000; cursor: pointer;
  transition: all .15s; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;
}
.proj-mob-tab.active { background: #fff; color: #0d1b2a; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
.proj-mob-tab-badge { border-radius: 20px; padding: 1px 7px; font-size: 12px; font-weight: 800; }

/* ── Project Mobile Card ────────────────────────────────────── */
.proj-mob-card {
  background: #fff; border-radius: 18px; border: 1px solid #e4e8f0;
  box-shadow: 0 2px 12px rgba(13,27,42,.05); margin-bottom: 12px;
  overflow: hidden; transition: box-shadow .18s, transform .15s;
}
.proj-mob-card-top {
  display: flex; align-items: center; justify-content: space-between;
  padding: 14px 16px 12px; gap: 12px;
}
.proj-mob-identity { display: flex; align-items: center; gap: 12px; flex: 1; min-width: 0; }
.proj-mob-icon {
  width: 35px; height: 35px; border-radius: 5px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-size: 22px; font-weight: 700; color: #fff;
}
.proj-mob-name-block { flex: 1; min-width: 0; }
.proj-mob-name {
  font-size: 17px; font-weight: 800; color: #0d1b2a;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.proj-mob-id { font-size: 14px; color: #000; font-weight: 600; margin-top: 2px; }

.proj-mob-status-pill {
  display: inline-flex; align-items: center; gap: 4px;
  border-radius: 20px; padding: 4px 11px;
  font-size: 13px; font-weight: 700; white-space: nowrap; flex-shrink: 0; cursor: pointer;
}
.proj-mob-status-active    { background: #d1fae5; color: #065f46; }
.proj-mob-status-on_hold   { background: #fef3c7; color: #92400e; }
.proj-mob-status-completed { background: #dbeafe; color: #1e40af; }

/* Card detail rows */
.proj-mob-details { border-top: 1px solid #f1f5f9; border-bottom: 1px solid #f1f5f9; padding: 8px 16px; }
.proj-mob-row { display: grid; grid-template-columns: 18px 72px 1fr; align-items: center; gap: 8px; padding: 5px 0; }
.proj-mob-row + .proj-mob-row { border-top: 1px solid #f8fafc; }
.proj-mob-row-icon  { color: #94a3b8; font-size: 15px; text-align: center; }
.proj-mob-row-label { font-size: 13px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .3px; }
.proj-mob-row-value { font-size: 15px; font-weight: 600; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* Member avatars (mobile) */
.proj-mob-avatar-group { display: inline-flex; align-items: center; vertical-align: middle; }
.proj-mob-av {
  width: 22px; height: 22px; border-radius: 50%; border: 2px solid #fff;
  font-size: 11px; font-weight: 800; display: flex; align-items: center; justify-content: center;
  color: #fff; flex-shrink: 0; margin-left: -5px;
}
.proj-mob-av:first-child { margin-left: 0; }
.proj-mob-av img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; }

/* Card action bar */
.proj-mob-actions { display: flex; gap: 6px; padding: 10px 8px; background: #f8fafc; }
.proj-mob-btn {
  flex: 1; display: inline-flex; align-items: center; justify-content: center;
  gap: 2px; border: none; border-radius: 10px;
  padding: 5px; font-size: 14px; font-weight: 700;
  cursor: pointer; transition: all .15s; text-decoration: none;
  min-height: 20px; -webkit-tap-highlight-color: transparent;
  touch-action: manipulation; white-space: nowrap;
}
.proj-mob-btn i { font-size: 16px; }
.pmb-summary { background: #e0f2fe; color: #0369a1; }
.pmb-summary:hover { background: #bae6fd; color: #0369a1; text-decoration: none; }
.pmb-edit    { background: #f1f5f9; color: #475569; }
.pmb-edit:hover { background: #e2e8f0; color: #334155; text-decoration: none; }
.pmb-assign  { background: #dcfce7; color: #166534; }
.pmb-assign:hover { background: #bbf7d0; color: #166534; }
.pmb-expense { background: #fef9c3; color: #92400e; }
.pmb-expense:hover { background: #fef08a; color: #92400e; }
.pmb-delete  { background: #fef2f2; color: #dc2626; }
.pmb-delete:hover { background: #fee2e2; color: #dc2626; }

/* Empty state */
.proj-mob-empty { text-align: center; padding: 48px 20px; color: #94a3b8; }
.proj-mob-empty i { font-size: calc(3rem + 2px); display: block; margin-bottom: 12px; opacity: .4; }
.proj-mob-empty p { font-size: 16px; margin: 0; }

/* ── Modals ──────────────────────────────────────────────────── */
#assignModal .modal-content, #expenditureModal .modal-content {
  border-radius: 18px; border: none; box-shadow: 0 20px 60px rgba(0,0,0,.14);
}
#assignModal .modal-header {
  background: linear-gradient(135deg, #0d1b2a, #0f3460);
  border-radius: 18px 18px 0 0; padding: 18px 24px;
}
#assignModal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
#assignModal .btn-close { filter: brightness(0) invert(1); }
.modal-body .form-label {
  font-size: 14px; font-weight: 700; text-transform: uppercase;
  letter-spacing: .4px; color: #000; margin-bottom: 5px;
}
/* ── DataTable length control inline with search ─────────────── */
#datatable-buttons_length { margin: 0 !important; }
#datatable-buttons_length label {
  margin: 0; display: flex; align-items: center; gap: 8px;
  font-size: 15px; color: #000; font-weight: 600; white-space: nowrap;
}
#datatable-buttons_length select {
  padding: 5px 10px; border-radius: 8px; border: 1.5px solid #e4e8f0;
  font-size: 15px; color: #374151; background: #fff; cursor: pointer;
  outline: none;
}
</style>

<div class="proj-root container-fluid">

    <!-- Page Header -->
    <div class="proj-page-head">
        <div>
            <h4 class="proj-page-title"><i class="ri-folder-line me-2" style="opacity:.85;"></i>Manage Projects</h4>
            <p class="proj-page-sub">Track and manage all active, on hold, and completed projects</p>
        </div>
        <?php if(has_permission('projects_create')): ?>
        <a href="<?= base_url('admin/projects/new') ?>" class="btn-new">
            <i class="ri-add-line"></i> New Project
        </a>
        <?php endif; ?>
    </div>

    <?php if (session()->get('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="ri-checkbox-circle-line me-2"></i><?= session()->get('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->get('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="ri-error-warning-line me-2"></i><?= session()->get('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php $sc = $statusCounts ?? ['all' => 0, 'active' => 0, 'on_hold' => 0, 'completed' => 0]; ?>

    <!-- Stats & Tabs Row -->
    <div class="proj-menu-row">
        <!-- Tab Bar -->
        <div class="proj-tabs" id="projTabsBar">
            <button class="proj-tab proj-tab-filter" data-filter="">
                <i class="ri-grid-line"></i> All
                <span class="proj-tab-badge" style="background:#3b82f6;color:#fff;"><?= $sc['all'] ?></span>
            </button>
            <button class="proj-tab proj-tab-filter active" data-filter="active">
                <i class="ri-play-circle-line"></i> Active
                <span class="proj-tab-badge" style="background:#10b981;color:#fff;"><?= $sc['active'] ?></span>
            </button>
            <button class="proj-tab proj-tab-filter" data-filter="on_hold">
                <i class="ri-pause-circle-line"></i> On Hold
                <span class="proj-tab-badge" style="background:#f59e0b;color:#fff;"><?= $sc['on_hold'] ?></span>
            </button>
            <button class="proj-tab proj-tab-filter" data-filter="completed">
                <i class="ri-checkbox-circle-line"></i> Completed
                <span class="proj-tab-badge" style="background:#3b82f6;color:#fff;"><?= $sc['completed'] ?></span>
            </button>
        </div>

        <!-- Stats Bar -->
        
    </div>

    <!-- ══ Desktop Table (hidden on mobile) ═══════════════════════ -->
    <div class="proj-desktop-table">
    <div class="proj-card">
        <div class="p-3">

            <!-- Search bar (DataTable length control is appended here via initComplete) -->
            <div id="projSearchRow" class="d-flex align-items-center gap-3 mb-3 flex-wrap">
                <div class="input-group input-group-sm" style="width:250px;">
                    <span class="input-group-text bg-white border-end-0"><i class="ri-search-line text-muted"></i></span>
                    <input type="text" id="customSearch" class="form-control border-start-0" placeholder="Search projects...">
                </div>
            </div>

            <!-- Bulk action bar -->
            <?php if (has_permission('projects_create')): ?>
            <div id="bulkActionBar" class="d-none d-flex align-items-center gap-2 mb-2 px-2 py-2 bg-light border rounded">
                <span id="selectedCount" class="fw-semibold small text-dark">0 selected</span>
                <button id="bulkDeleteBtn" class="btn btn-sm btn-danger">
                    <i class="ri-delete-bin-line me-1"></i>Delete Selected
                </button>
                <button id="clearSelectionBtn" class="btn btn-sm btn-outline-secondary">Cancel</button>
            </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table id="datatable-buttons" class="table table-hover dt-responsive nowrap w-100">
                    <thead>
                        <tr>
                            <?php if (has_permission('projects_create')): ?>
                            <th width="36"><input type="checkbox" id="selectAll" class="form-check-input" title="Select all visible"></th>
                            <?php endif; ?>
                            <th width="40">#</th>
                            <th>Project</th>
                            <th width="140">Status</th>
                            <th width="160">Members</th>
                            <th width="120">Started</th>
                            <th width="180">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($projects)): ?>
                            <?php $i = 1; foreach ($projects as $project):
                                $status      = $project['status'] ?? 'active';
                                $members     = $project['members'] ?? [];
                                $visibles    = array_slice($members, 0, 4);
                                $remaining   = count($members) - count($visibles);
                                $colors      = ['primary','success','danger','info','warning','secondary'];
                                $statusLabel = ['active'=>'Active','on_hold'=>'On Hold','completed'=>'Completed'][$status] ?? ucfirst($status);
                                $startDate   = !empty($project['start_date']) ? date('M d, Y', strtotime($project['start_date'])) : '—';
                            ?>
                            <tr data-status="<?= $status ?>" data-id="<?= $project['id'] ?>">
                                <?php if (has_permission('projects_create')): ?>
                                <td><input type="checkbox" class="form-check-input row-check" value="<?= $project['id'] ?>"></td>
                                <?php endif; ?>
                                <td class="text-muted fw-semibold"><?= $i++ ?></td>
                                <td>
                                    <div>
                                        <span class="fw-bold" style="color:#0d1b2a;"><?= htmlspecialchars($project['name']) ?></span>
                                        <?php if (!empty($project['client'])): ?>
                                            <span class="text-muted ms-1 small">· <?= htmlspecialchars($project['client']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($project['description'])): ?>
                                        <small class="text-muted"><?= htmlspecialchars(substr($project['description'], 0, 55)) ?><?= strlen($project['description']) > 55 ? '…' : '' ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <span class="ds-badge status-badge <?= $status ?> dropdown-toggle" role="button" data-bs-toggle="dropdown" title="Click to change status">
                                            <?php if ($status === 'active'): ?><i class="ri-play-circle-line me-1"></i>
                                            <?php elseif ($status === 'on_hold'): ?><i class="ri-pause-circle-line me-1"></i>
                                            <?php else: ?><i class="ri-checkbox-circle-line me-1"></i>
                                            <?php endif; ?>
                                            <?= $statusLabel ?>
                                        </span>
                                        <ul class="dropdown-menu shadow-sm" style="min-width:140px;font-size:calc(.83rem + 2px);">
                                            <li><a class="dropdown-item status-change <?= $status==='active' ? 'active':'' ?>" href="#" data-id="<?= $project['id'] ?>" data-status="active"><i class="ri-play-circle-line text-success me-1"></i>Active</a></li>
                                            <li><a class="dropdown-item status-change <?= $status==='on_hold' ? 'active':'' ?>" href="#" data-id="<?= $project['id'] ?>" data-status="on_hold"><i class="ri-pause-circle-line text-warning me-1"></i>On Hold</a></li>
                                            <li><a class="dropdown-item status-change <?= $status==='completed' ? 'active':'' ?>" href="#" data-id="<?= $project['id'] ?>" data-status="completed"><i class="ri-checkbox-circle-line text-primary me-1"></i>Completed</a></li>
                                        </ul>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center avatar-group">
                                        <?php if (!empty($visibles)): ?>
                                            <?php foreach ($visibles as $idx => $m):
                                                $init  = !empty($m['first_name']) ? strtoupper($m['first_name'][0]) : '?';
                                                $dname = trim(($m['first_name']??'').' '.($m['last_name']??'')) ?: ($m['empName']??'?');
                                                $col   = $colors[$idx % count($colors)];
                                            ?>
                                            <div class="avatar avatar-xs" title="<?= htmlspecialchars($dname) ?>" data-bs-toggle="tooltip">
                                                <?php if (!empty($m['avatar']) && file_exists(FCPATH.$m['avatar'])): ?>
                                                    <img src="<?= base_url($m['avatar']) ?>" alt="" class="rounded-circle" style="width:28px;height:28px;object-fit:cover;">
                                                <?php else: ?>
                                                    <span class="avatar-title rounded-circle bg-<?= $col ?> fw-bold" style="width:28px;height:28px;font-size:calc(.68rem + 2px);"><?= $init ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php endforeach; ?>
                                            <?php if ($remaining > 0): ?>
                                                <div class="avatar avatar-xs" title="<?= $remaining ?> more">
                                                    <span class="avatar-title rounded-circle bg-secondary fw-bold" style="width:28px;height:28px;font-size:calc(.68rem + 2px);">+<?= $remaining ?></span>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted small">No members</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-muted small"><?= $startDate ?></td>
                                <td>
                                    <div class="d-flex gap-1 align-items-center">
                                        <?php if (has_permission('projects_summary')): ?>
                                        <a href="<?= base_url('admin/project-summary/'.$project['id']) ?>"
                                           class="proj-btn-icon proj-btn-summary" title="Summary" data-bs-toggle="tooltip">
                                            <i class="ri-bar-chart-line"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if (has_permission('projects_create')): ?>
                                        <a href="<?= base_url('admin/projects/edit/'.$project['id']) ?>"
                                           class="proj-btn-icon proj-btn-edit" title="Edit" data-bs-toggle="tooltip">
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if (has_permission('projects_assign')): ?>
                                        <button type="button" class="proj-btn-icon proj-btn-assign assign-btn"
                                                title="Assign Members" data-bs-toggle="modal" data-bs-target="#assignModal"
                                                data-id="<?= $project['id'] ?>" data-name="<?= htmlspecialchars($project['name']) ?>">
                                            <i class="ri-user-add-line"></i>
                                        </button>
                                        <?php endif; ?>
                                        <button type="button" class="proj-btn-icon proj-btn-expense expenditure-btn"
                                                title="Expenditure" data-bs-toggle="modal" data-bs-target="#expenditureModal"
                                                data-id="<?= $project['id'] ?>" data-name="<?= htmlspecialchars($project['name']) ?>">
                                            <i class="ri-money-dollar-circle-line"></i>
                                        </button>
                                        <?php if (has_permission('projects_create')): ?>
                                        <a href="<?= base_url('admin/projects/delete/'.$project['id']) ?>"
                                           class="proj-btn-icon proj-btn-delete delete-project-btn"
                                           title="Delete" data-bs-toggle="tooltip"
                                           data-name="<?= htmlspecialchars($project['name']) ?>">
                                            <i class="ri-delete-bin-line"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
    </div><!-- /proj-desktop-table -->

    <!-- ══ Mobile Card List (hidden on desktop) ═══════════════════ -->
    <div class="proj-mobile-list">

        <!-- Search -->
        <div class="proj-mob-search">
            <div class="proj-mob-search-wrap">
                <i class="ri-search-line proj-mob-search-icon"></i>
                <input type="text" id="projMobSearch" class="proj-mob-search-input"
                       placeholder="Search projects…" autocomplete="off">
                <button class="proj-mob-search-clear" id="projMobClear" style="display:none;" type="button">
                    <i class="ri-close-line"></i>
                </button>
            </div>
        </div>

        <!-- Filter tabs -->
        <div class="proj-mob-tabs">
            <?php $sc2 = $statusCounts ?? ['all'=>0,'active'=>0,'on_hold'=>0,'completed'=>0]; ?>
            <button class="proj-mob-tab" data-filter="">
                <i class="ri-grid-line"></i> All
                <span class="proj-mob-tab-badge" style="background:#3b82f6;color:#fff;"><?= $sc2['all'] ?></span>
            </button>
            <button class="proj-mob-tab active" data-filter="active">
                <i class="ri-play-circle-line"></i> Active
                <span class="proj-mob-tab-badge" style="background:#10b981;color:#fff;"><?= $sc2['active'] ?></span>
            </button>
            <button class="proj-mob-tab" data-filter="on_hold">
                <i class="ri-pause-circle-line"></i> On Hold
                <span class="proj-mob-tab-badge" style="background:#f59e0b;color:#fff;"><?= $sc2['on_hold'] ?></span>
            </button>
            <button class="proj-mob-tab" data-filter="completed">
                <i class="ri-checkbox-circle-line"></i> Done
                <span class="proj-mob-tab-badge" style="background:#3b82f6;color:#fff;"><?= $sc2['completed'] ?></span>
            </button>
        </div>

        <div class="proj-mob-count" id="projMobCount"></div>

        <!-- Cards -->
        <div id="projMobCards">
            <?php if (!empty($projects)): ?>
                <?php
                $pIconColors = ['#06b6d4','#10b981','#f43f5e','#06b6d4','#f59e0b','#06b6d4','#64748b','#06b6d4'];
                $pColorIdx   = 0;
                foreach ($projects as $proj):
                    $pStatus      = $proj['status'] ?? 'active';
                    $pMembers     = $proj['members'] ?? [];
                    $pVisibles    = array_slice($pMembers, 0, 4);
                    $pRemaining   = count($pMembers) - count($pVisibles);
                    $pAvatarColors= ['#3b82f6','#10b981','#f43f5e','#3b82f6','#f59e0b','#3b82f6'];
                    $pStatusLabel = ['active'=>'Active','on_hold'=>'On Hold','completed'=>'Completed'][$pStatus] ?? ucfirst($pStatus);
                    $pStartDate   = !empty($proj['start_date']) ? date('M d, Y', strtotime($proj['start_date'])) : '—';
                    $pStatusIcon  = ['active'=>'ri-play-circle-fill','on_hold'=>'ri-pause-circle-fill','completed'=>'ri-checkbox-circle-fill'][$pStatus] ?? 'ri-circle-fill';
                    $pSearchData  = strtolower(($proj['name']??'').' '.($proj['client']??'').' '.($proj['description']??''));
                    $pIconColor   = $pIconColors[$pColorIdx % count($pIconColors)];
                    $pInitial     = !empty($proj['name']) ? strtoupper($proj['name'][0]) : 'P';
                    $pColorIdx++;
                ?>
                <div class="proj-mob-card"
                     data-status="<?= $pStatus ?>"
                     data-id="<?= $proj['id'] ?>"
                     data-search="<?= htmlspecialchars($pSearchData) ?>">

                    <!-- Top: icon + name + status -->
                    <div class="proj-mob-card-top">
                        <div class="proj-mob-identity">
                            <div class="proj-mob-icon" style="background:<?= $pIconColor ?>;">
                                <?= $pInitial ?>
                            </div>
                            <div class="proj-mob-name-block">
                                <div class="proj-mob-name"><?= htmlspecialchars($proj['name']) ?></div>
                                <div class="proj-mob-id">#<?= $proj['id'] ?><?= !empty($proj['client']) ? ' · '.htmlspecialchars($proj['client']) : '' ?></div>
                            </div>
                        </div>
                        <!-- Status dropdown -->
                        <div class="dropdown">
                            <span class="proj-mob-status-pill proj-mob-status-<?= $pStatus ?> dropdown-toggle"
                                  role="button" data-bs-toggle="dropdown">
                                <i class="<?= $pStatusIcon ?>"></i> <?= $pStatusLabel ?>
                            </span>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width:150px;font-size:calc(.83rem + 2px);">
                                <li><a class="dropdown-item proj-mob-status-change <?= $pStatus==='active'?'active':'' ?>" href="#" data-id="<?= $proj['id'] ?>" data-status="active"><i class="ri-play-circle-line text-success me-1"></i>Active</a></li>
                                <li><a class="dropdown-item proj-mob-status-change <?= $pStatus==='on_hold'?'active':'' ?>" href="#" data-id="<?= $proj['id'] ?>" data-status="on_hold"><i class="ri-pause-circle-line text-warning me-1"></i>On Hold</a></li>
                                <li><a class="dropdown-item proj-mob-status-change <?= $pStatus==='completed'?'active':'' ?>" href="#" data-id="<?= $proj['id'] ?>" data-status="completed"><i class="ri-checkbox-circle-line text-primary me-1"></i>Completed</a></li>
                            </ul>
                        </div>
                    </div>

                    <!-- Detail rows -->
                    <div class="proj-mob-details">
                        <div class="proj-mob-row">
                            <span class="proj-mob-row-icon"><i class="ri-building-line"></i></span>
                            <span class="proj-mob-row-label">Client</span>
                            <span class="proj-mob-row-value"><?= !empty($proj['client']) ? htmlspecialchars($proj['client']) : '—' ?></span>
                        </div>
                        <div class="proj-mob-row">
                            <span class="proj-mob-row-icon"><i class="ri-group-line"></i></span>
                            <span class="proj-mob-row-label">Members</span>
                            <span class="proj-mob-row-value">
                                <?php if (!empty($pVisibles)): ?>
                                    <span class="proj-mob-avatar-group">
                                        <?php foreach ($pVisibles as $midx => $m):
                                            $minit = !empty($m['first_name']) ? strtoupper($m['first_name'][0]) : '?';
                                            $mc    = $pAvatarColors[$midx % count($pAvatarColors)];
                                        ?>
                                        <span class="proj-mob-av" style="background:<?= $mc ?>;"
                                              title="<?= htmlspecialchars(trim(($m['first_name']??'').' '.($m['last_name']??''))) ?>">
                                            <?php if (!empty($m['avatar']) && file_exists(FCPATH.$m['avatar'])): ?>
                                                <img src="<?= base_url($m['avatar']) ?>" alt="">
                                            <?php else: ?>
                                                <?= $minit ?>
                                            <?php endif; ?>
                                        </span>
                                        <?php endforeach; ?>
                                        <?php if ($pRemaining > 0): ?>
                                            <span class="proj-mob-av" style="background:#94a3b8;">+<?= $pRemaining ?></span>
                                        <?php endif; ?>
                                    </span>
                                    <span style="margin-left:6px;font-size:14px;color:#000;"><?= count($pMembers) ?> member<?= count($pMembers)!==1?'s':'' ?></span>
                                <?php else: ?>
                                    <span style="color:#94a3b8;font-weight:500;">No members</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="proj-mob-row">
                            <span class="proj-mob-row-icon"><i class="ri-calendar-line"></i></span>
                            <span class="proj-mob-row-label">Started</span>
                            <span class="proj-mob-row-value"><?= $pStartDate ?></span>
                        </div>
                    </div>

                    <!-- Action buttons -->
                    <div class="proj-mob-actions">
                        <?php if (has_permission('projects_summary')): ?>
                        <a href="<?= base_url('admin/project-summary/'.$proj['id']) ?>" class="proj-mob-btn pmb-summary">
                            <i class="ri-bar-chart-line"></i><span>Summary</span>
                        </a>
                        <?php endif; ?>

                        <?php if (has_permission('projects_create')): ?>
                        <a href="<?= base_url('admin/projects/edit/'.$proj['id']) ?>" class="proj-mob-btn pmb-edit">
                            <i class="ri-edit-line"></i><span>Edit</span>
                        </a>
                        <?php endif; ?>

                        <?php if (has_permission('projects_assign')): ?>
                        <button type="button" class="proj-mob-btn pmb-assign assign-btn"
                                data-bs-toggle="modal" data-bs-target="#assignModal"
                                data-id="<?= $proj['id'] ?>" data-name="<?= htmlspecialchars($proj['name']) ?>">
                            <i class="ri-user-add-line"></i><span>Assign</span>
                        </button>
                        <?php endif; ?>

                        <button type="button" class="proj-mob-btn pmb-expense expenditure-btn"
                                data-bs-toggle="modal" data-bs-target="#expenditureModal"
                                data-id="<?= $proj['id'] ?>" data-name="<?= htmlspecialchars($proj['name']) ?>">
                            <i class="ri-money-dollar-circle-line"></i><span>Expense</span>
                        </button>

                        <?php if (has_permission('projects_create')): ?>
                        <a href="<?= base_url('admin/projects/delete/'.$proj['id']) ?>"
                           class="proj-mob-btn pmb-delete proj-mob-delete-btn"
                           data-name="<?= htmlspecialchars($proj['name']) ?>">
                            <i class="ri-delete-bin-line"></i>
                        </a>
                        <?php endif; ?>
                    </div>

                </div><!-- /proj-mob-card -->
                <?php endforeach; ?>
            <?php else: ?>
                <div class="proj-mob-empty">
                    <i class="ri-folder-open-line"></i>
                    <p>No projects found</p>
                </div>
            <?php endif; ?>
        </div><!-- /#projMobCards -->

        <div class="proj-mob-empty" id="projMobNoResult" style="display:none;">
            <i class="ri-search-line"></i>
            <p>No projects match your search</p>
        </div>

    </div><!-- /proj-mobile-list -->

</div><!-- /proj-root -->


<!-- Assign Modal -->
<div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign Members — <span id="modal_project_name"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="assignForm">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <input type="hidden" name="project_id" id="modal_project_id">
                    <label class="form-label">Select Employees</label>
                    <select class="form-select" name="employee_ids[]" multiple size="10" required>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['first_name'].' '.$emp['last_name']) ?> (<?= $emp['empDesignation'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Hold Ctrl/Cmd to select multiple.</small>
                    <div id="assign_msg" class="mt-2"></div>
                </div>
                <div class="modal-footer border-top-0 pt-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                        <i class="ri-user-add-line me-1"></i>Assign
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Expenditure Modal -->
<div class="modal fade" id="expenditureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Expenditure — <span id="exp_project_name" class="text-primary"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="expenditureForm">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <input type="hidden" name="project_id" id="exp_project_id">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="expenditureTable">
                            <thead class="table-light">
                                <tr><th>Date</th><th>Purpose</th><th>Amount</th><th width="50"></th></tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><input type="date" name="date[]" class="form-control form-control-sm" required value="<?= date('Y-m-d') ?>"></td>
                                    <td><input type="text" name="purpose[]" class="form-control form-control-sm" placeholder="e.g. Travel"></td>
                                    <td><input type="number" name="amount[]" class="form-control form-control-sm" step="0.01" required></td>
                                    <td><button type="button" class="btn btn-danger btn-xs remove-row" disabled><i class="ri-delete-bin-line"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="addMoreExp"><i class="ri-add-line me-1"></i>Add Row</button>
                    <div id="exp_msg" class="mt-2"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toast notification -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:9999">
    <div id="statusToast" class="toast align-items-center text-white border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body" id="statusToastMsg"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/datatables.net/js/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── Restore filter / page passed back from delete redirect ───────────────
    var urlParams    = new URLSearchParams(window.location.search);
    var activeFilter = urlParams.has('filter') ? urlParams.get('filter') : 'active';
    var initialPage  = urlParams.has('page')   ? (parseInt(urlParams.get('page')) || 0) : 0;
    if (urlParams.has('filter') || urlParams.has('page')) {
        history.replaceState(null, '', window.location.pathname);
    }

    function setActiveTab(filter) {
        document.querySelectorAll('.proj-tab-filter').forEach(function(b) { b.classList.remove('active'); });
        var btn = document.querySelector('.proj-tab-filter[data-filter="' + filter + '"]');
        if (btn) btn.classList.add('active');
    }
    setActiveTab(activeFilter);

    var selectedIds = new Set();

    // ── DataTable ────────────────────────────────────────────────────────────
    var dt = $('#datatable-buttons').DataTable({
        responsive: true,
        order: [],
        pageLength: 25,
        columnDefs: [{ orderable: false, targets: [0, 4, 6] }],
        language: {
            paginate: {
                previous: "<i class='ri-arrow-left-s-line'>",
                next: "<i class='ri-arrow-right-s-line'>"
            },
            emptyTable: "No projects found"
        },
        drawCallback: function() {
            $(".dataTables_paginate > .pagination").addClass("pagination-rounded");
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el) {
                bootstrap.Tooltip.getOrCreateInstance(el);
            });
            if (dt) {
                document.querySelectorAll('#datatable-buttons .row-check').forEach(function(cb) {
                    cb.checked = selectedIds.has(cb.value);
                });
                syncSelectAll();
            }
        },
        initComplete: function() {
            var lenEl     = document.querySelector('#datatable-buttons_length');
            var searchRow = document.getElementById('projSearchRow');
            if (lenEl && searchRow) { searchRow.appendChild(lenEl); }
        }
    });

    // ── Custom search ────────────────────────────────────────────────────────
    document.getElementById('customSearch').addEventListener('input', function() {
        clearSelection();
        dt.search(this.value).draw();
    });

    // ── Status tab filter ────────────────────────────────────────────────────
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        if (!activeFilter) return true;
        var row = dt.row(dataIndex).node();
        return row ? row.getAttribute('data-status') === activeFilter : true;
    });

    dt.draw();
    if (initialPage > 0) { dt.page(initialPage).draw(false); }

    document.querySelectorAll('.proj-tab-filter').forEach(function(btn) {
        btn.addEventListener('click', function() {
            clearSelection();
            activeFilter = this.getAttribute('data-filter');
            setActiveTab(activeFilter);
            dt.draw();
        });
    });

    // ── Bulk selection ───────────────────────────────────────────────────────
    function updateBulkBar() {
        var count = selectedIds.size;
        var bar = document.getElementById('bulkActionBar');
        if (!bar) return;
        document.getElementById('selectedCount').textContent = count + ' selected';
        bar.classList.toggle('d-none', count === 0);
    }

    function syncSelectAll() {
        var selectAll = document.getElementById('selectAll');
        if (!selectAll) return;
        var visibleRows = dt.rows({ search: 'applied' }).nodes().toArray();
        var total = visibleRows.length;
        var checked = visibleRows.filter(function(row) {
            var cb = row.querySelector('.row-check');
            return cb && cb.checked;
        }).length;
        selectAll.indeterminate = checked > 0 && checked < total;
        selectAll.checked = total > 0 && checked === total;
    }

    function clearSelection() {
        selectedIds.clear();
        document.querySelectorAll('#datatable-buttons .row-check').forEach(function(cb) { cb.checked = false; });
        var selectAll = document.getElementById('selectAll');
        if (selectAll) { selectAll.checked = false; selectAll.indeterminate = false; }
        updateBulkBar();
    }

    var selectAllEl = document.getElementById('selectAll');
    if (selectAllEl) {
        selectAllEl.addEventListener('change', function() {
            var checked = this.checked;
            dt.rows({ search: 'applied' }).nodes().each(function(row) {
                var cb = row.querySelector('.row-check');
                if (!cb) return;
                cb.checked = checked;
                if (checked) selectedIds.add(cb.value);
                else selectedIds.delete(cb.value);
            });
            updateBulkBar();
        });
    }

    document.getElementById('datatable-buttons').addEventListener('change', function(e) {
        var cb = e.target.closest('.row-check');
        if (!cb) return;
        if (cb.checked) selectedIds.add(cb.value);
        else selectedIds.delete(cb.value);
        syncSelectAll();
        updateBulkBar();
    });

    var clearBtn = document.getElementById('clearSelectionBtn');
    if (clearBtn) clearBtn.addEventListener('click', clearSelection);

    var bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    if (bulkDeleteBtn) {
        bulkDeleteBtn.addEventListener('click', function() {
            var count = selectedIds.size;
            if (!count) return;
            if (!confirm('Delete ' + count + ' selected project(s)?\n\nProjects with linked reports or tasks will be skipped. This cannot be undone.')) return;

            var fd = new FormData();
            selectedIds.forEach(function(id) { fd.append('ids[]', id); });
            fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

            fetch('<?= base_url('admin/projects/delete-multiple') ?>', { method: 'POST', body: fd })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.deleted && data.deleted.length) {
                        data.deleted.forEach(function(id) {
                            var row = document.querySelector('#datatable-buttons tr[data-id="' + id + '"]');
                            if (row) dt.row(row).remove();
                            selectedIds.delete(String(id));
                        });
                        dt.draw(false);
                    }
                    showToast(data.message, data.success || (data.deleted && data.deleted.length > 0));
                    updateBulkBar();
                    syncSelectAll();
                })
                .catch(function() { showToast('Network error.', false); });
        });
    }

    // ── Status quick-change (desktop) ────────────────────────────────────────
    var toast = new bootstrap.Toast(document.getElementById('statusToast'), {delay: 2500});
    function showToast(msg, success) {
        var el = document.getElementById('statusToast');
        el.className = 'toast align-items-center text-white border-0 bg-' + (success ? 'success' : 'danger');
        document.getElementById('statusToastMsg').textContent = msg;
        toast.show();
    }

    document.getElementById('datatable-buttons').addEventListener('click', function(e) {
        var link = e.target.closest('.status-change');
        if (!link) return;
        e.preventDefault();

        var projectId = link.getAttribute('data-id');
        var newStatus = link.getAttribute('data-status');
        var row = link.closest('tr');

        var fd = new FormData();
        fd.append('project_id', projectId);
        fd.append('status', newStatus);
        fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

        fetch('<?= base_url('admin/projects/update-status') ?>', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast('Status updated to ' + newStatus.replace('_', ' '), true);
                    row.setAttribute('data-status', newStatus);
                    var badge = row.querySelector('.status-badge');
                    var labels = {active:'Active', on_hold:'On Hold', completed:'Completed'};
                    var icons  = {active:'ri-play-circle-line', on_hold:'ri-pause-circle-line', completed:'ri-checkbox-circle-line'};
                    badge.className = 'badge status-badge ' + newStatus + ' dropdown-toggle';
                    badge.innerHTML = '<i class="' + icons[newStatus] + ' me-1"></i>' + labels[newStatus];
                    row.querySelectorAll('.status-change').forEach(function(a) {
                        a.classList.toggle('active', a.getAttribute('data-status') === newStatus);
                    });
                    if (activeFilter && activeFilter !== newStatus) dt.draw();
                } else {
                    showToast(data.message || 'Failed to update status.', false);
                }
            })
            .catch(() => showToast('Network error.', false));
    });

    // ── Assign Modal ─────────────────────────────────────────────────────────
    document.getElementById('assignModal').addEventListener('show.bs.modal', function(e) {
        var btn = e.relatedTarget;
        document.getElementById('modal_project_id').value = btn.getAttribute('data-id');
        document.getElementById('modal_project_name').textContent = btn.getAttribute('data-name');
        document.getElementById('assign_msg').textContent = '';
    });

    document.getElementById('assignForm').addEventListener('submit', function(e) {
        e.preventDefault();
        fetch('<?= base_url('admin/projects/assign-ajax') ?>', { method: 'POST', body: new FormData(this) })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, true);
                    bootstrap.Modal.getInstance(document.getElementById('assignModal')).hide();
                    setTimeout(() => location.reload(), 1200);
                } else {
                    document.getElementById('assign_msg').innerHTML = '<div class="alert alert-danger py-1 mt-2">' + data.message + '</div>';
                }
            });
    });

    // ── Expenditure Modal ────────────────────────────────────────────────────
    document.getElementById('expenditureModal').addEventListener('show.bs.modal', function(e) {
        var btn = e.relatedTarget;
        document.getElementById('exp_project_id').value = btn.getAttribute('data-id');
        document.getElementById('exp_project_name').textContent = btn.getAttribute('data-name');
        document.getElementById('exp_msg').textContent = '';
        document.querySelector('#expenditureTable tbody').innerHTML = expRowHtml(true);
    });

    function expRowHtml(disabled) {
        return '<tr><td><input type="date" name="date[]" class="form-control form-control-sm" required value="<?= date('Y-m-d') ?>"></td>' +
               '<td><input type="text" name="purpose[]" class="form-control form-control-sm" placeholder="e.g. Travel"></td>' +
               '<td><input type="number" name="amount[]" class="form-control form-control-sm" step="0.01" required></td>' +
               '<td><button type="button" class="btn btn-danger btn-xs remove-row"' + (disabled ? ' disabled' : '') + '><i class="ri-delete-bin-line"></i></button></td></tr>';
    }

    document.getElementById('addMoreExp').addEventListener('click', function() {
        document.querySelector('#expenditureTable tbody').insertAdjacentHTML('beforeend', expRowHtml(false));
        updateRemoveBtns();
    });

    document.getElementById('expenditureTable').addEventListener('click', function(e) {
        if (e.target.closest('.remove-row')) {
            e.target.closest('tr').remove();
            updateRemoveBtns();
        }
    });

    function updateRemoveBtns() {
        var rows = document.querySelectorAll('#expenditureTable tbody tr');
        rows.forEach(function(r) { r.querySelector('.remove-row').disabled = rows.length === 1; });
    }

    document.getElementById('expenditureForm').addEventListener('submit', function(e) {
        e.preventDefault();
        fetch('<?= base_url('admin/projects/save-expenditure-ajax') ?>', { method: 'POST', body: new FormData(this) })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, true);
                    bootstrap.Modal.getInstance(document.getElementById('expenditureModal')).hide();
                } else {
                    document.getElementById('exp_msg').innerHTML = '<div class="alert alert-danger py-1">' + data.message + '</div>';
                }
            });
    });

    // ── Delete confirmation (desktop) ────────────────────────────────────────
    document.getElementById('datatable-buttons').addEventListener('click', function(e) {
        var btn = e.target.closest('.delete-project-btn');
        if (!btn) return;
        e.preventDefault();
        var name = btn.getAttribute('data-name');
        if (confirm('Delete project "' + name + '"?\n\nThis cannot be undone. Projects with linked reports or tasks cannot be deleted.')) {
            var pageInfo = dt.page.info();
            var params = new URLSearchParams();
            params.set('return_filter', activeFilter);
            if (pageInfo.page > 0) params.set('return_page', pageInfo.page);
            window.location.href = btn.getAttribute('href') + '?' + params.toString();
        }
    });

    // ══════════════════════════════════════════════════════════════
    //  MOBILE CARD — search / filter / status-change / delete
    // ══════════════════════════════════════════════════════════════
    (function () {
        var searchInput = document.getElementById('projMobSearch');
        var clearMobBtn = document.getElementById('projMobClear');
        var countEl     = document.getElementById('projMobCount');
        var noResult    = document.getElementById('projMobNoResult');
        var cards       = document.querySelectorAll('#projMobCards .proj-mob-card');
        var total       = cards.length;
        var mobFilter   = 'active';

        function updateCount() {
            if (!countEl) return;
            var visible = Array.from(cards).filter(function(c){ return c.style.display !== 'none'; }).length;
            countEl.textContent = visible === total
                ? total + ' project' + (total !== 1 ? 's' : '')
                : visible + ' of ' + total + ' projects';
        }

        function applyFilters() {
            var q = searchInput ? searchInput.value.toLowerCase().trim() : '';
            cards.forEach(function(card) {
                var matchFilter = !mobFilter || card.dataset.status === mobFilter;
                var matchSearch = !q || card.dataset.search.indexOf(q) !== -1;
                card.style.display = (matchFilter && matchSearch) ? '' : 'none';
            });
            if (clearMobBtn) clearMobBtn.style.display = q ? 'flex' : 'none';
            var visible = Array.from(cards).filter(function(c){ return c.style.display !== 'none'; }).length;
            if (noResult) noResult.style.display = (visible === 0 && total > 0) ? 'block' : 'none';
            updateCount();
        }

        applyFilters();

        document.querySelectorAll('.proj-mob-tab').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.proj-mob-tab').forEach(function(b){ b.classList.remove('active'); });
                this.classList.add('active');
                mobFilter = this.dataset.filter;
                applyFilters();
            });
        });

        if (searchInput) searchInput.addEventListener('input', applyFilters);
        if (clearMobBtn) clearMobBtn.addEventListener('click', function() {
            searchInput.value = '';
            applyFilters();
            searchInput.focus();
        });

        // ── status change (mobile) ───────────────────────────────
        document.addEventListener('click', function(e) {
            var link = e.target.closest('.proj-mob-status-change');
            if (!link) return;
            e.preventDefault();

            var projectId = link.getAttribute('data-id');
            var newStatus = link.getAttribute('data-status');
            var card      = link.closest('.proj-mob-card');
            if (!card) return;

            var fd = new FormData();
            fd.append('project_id', projectId);
            fd.append('status', newStatus);
            fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

            fetch('<?= base_url('admin/projects/update-status') ?>', { method:'POST', body:fd })
                .then(function(r){ return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        card.dataset.status = newStatus;
                        var pill   = card.querySelector('.proj-mob-status-pill');
                        var labels = { active:'Active', on_hold:'On Hold', completed:'Completed' };
                        var icons  = { active:'ri-play-circle-fill', on_hold:'ri-pause-circle-fill', completed:'ri-checkbox-circle-fill' };
                        pill.className = 'proj-mob-status-pill proj-mob-status-' + newStatus + ' dropdown-toggle';
                        pill.innerHTML = '<i class="' + icons[newStatus] + '"></i> ' + labels[newStatus];
                        card.querySelectorAll('.proj-mob-status-change').forEach(function(a) {
                            a.classList.toggle('active', a.getAttribute('data-status') === newStatus);
                        });
                        applyFilters();
                        showToast('Status updated to ' + newStatus.replace('_', ' '), true);
                    } else {
                        showToast(data.message || 'Failed to update status.', false);
                    }
                })
                .catch(function(){ showToast('Network error.', false); });
        });

        // ── delete (mobile) ──────────────────────────────────────
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.proj-mob-delete-btn');
            if (!btn) return;
            e.preventDefault();
            var name = btn.getAttribute('data-name');
            if (!confirm('Delete project "' + name + '"?\n\nThis cannot be undone. Projects with linked reports or tasks cannot be deleted.')) return;
            window.location.href = btn.getAttribute('href');
        });

    }());
});
</script>
<?= $this->endSection() ?>
