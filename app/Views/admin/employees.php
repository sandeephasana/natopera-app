<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<!-- DataTables CSS -->
<link href="<?= base_url('assets/vendor/datatables.net-bs5/css/dataTables.bootstrap5.min.css') ?>" rel="stylesheet" type="text/css" />
<link href="<?= base_url('assets/vendor/datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css') ?>" rel="stylesheet" type="text/css" />
<link href="<?= base_url('assets/vendor/datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css') ?>" rel="stylesheet" type="text/css" />

<style>
/* ══════════════════════════════════════════════════════════════
   Employees Page — Design System (matches work_pool / client_links)
══════════════════════════════════════════════════════════════ */
:root {
  --emp-bg:        #f4f6fb;
  --emp-card:      #ffffff;
  --emp-border:    #e4e8f0;
  --emp-radius:    16px;
  --emp-radius-sm: 10px;
}

.emp-root { padding: 4px 0 40px; }

/* ── Page Header ─────────────────────────────────────────────── */
.emp-page-head {
  background: linear-gradient(135deg, #0d1b2a, #0f3460);
  border-radius: var(--emp-radius);
  padding: 26px 30px 22px;
  margin-bottom: 22px;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 14px;
}
.emp-page-title {
  font-size: 24px; font-weight: 900; color: #fff; margin: 0;
}
.emp-page-sub {
  font-size: 15px; color: rgba(255,255,255,.55); margin-top: 3px;
}

/* ── Stats Bar ───────────────────────────────────────────────── */
.emp-stats-bar {
  display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px;
}
.emp-stat-chip {
  background: #fff; border: 1px solid var(--emp-border); border-radius: 12px;
  padding: 10px 20px; display: flex; align-items: center; gap: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,.04);
}
.emp-stat-num { font-size: 24px; font-weight: 900; line-height: 1; }
.emp-stat-lbl { font-size: 13px; font-weight: 700; color: #8898aa; text-transform: uppercase; letter-spacing: .4px; }
.emp-stat-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }

/* ── Tab Bar ─────────────────────────────────────────────────── */
.emp-tabs {
  display: flex; gap: 6px; margin-bottom: 20px;
  background: #eef0f7; border-radius: 12px; padding: 5px;
  width: fit-content;
}
.emp-tab {
  padding: 7px 20px; border-radius: 9px; font-size: 15px; font-weight: 700;
  text-decoration: none; border: none; background: transparent; color: #000;
  transition: all .18s; display: inline-flex; align-items: center; gap: 7px;
}
.emp-tab:hover { color: #0d1b2a; text-decoration: none; }
.emp-tab.active {
  background: #fff; color: #0d1b2a;
  box-shadow: 0 2px 8px rgba(0,0,0,.08);
}
.emp-tab-badge {
  border-radius: 20px; padding: 1px 8px; font-size: 12px; font-weight: 800;
}

/* ── Menu & Stats Row (side-by-side) ─────────────────────────── */
.emp-menu-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 20px;
}
.emp-menu-row .emp-stats-bar,
.emp-menu-row .emp-tabs {
  margin-bottom: 0 !important;
}

/* ── Mobile Layout Optimization (≤ 768px) ─────────────────────── */
@media (max-width: 768px) {
  .emp-menu-row {
    flex-direction: column !important;
    align-items: stretch !important;
    gap: 12px !important;
  }
  
  /* Horizontal scrollable tabs so they never wrap or blow out */
  .emp-tabs {
    width: 100% !important;
    overflow-x: auto !important;
    white-space: nowrap !important;
    flex-wrap: nowrap !important;
    -webkit-overflow-scrolling: touch;
    padding: 6px !important;
    margin-bottom: 0 !important;
  }
  .emp-tab {
    flex-shrink: 0 !important;
    padding: 8px 14px !important;
    font-size: 14px !important;
  }
  
  /* 3-column equal grid for stats chips */
  .emp-stats-bar {
    display: grid !important;
    grid-template-columns: repeat(3, 1fr) !important;
    gap: 8px !important;
    width: 100% !important;
    margin-bottom: 0 !important;
  }
  .emp-stat-chip {
    padding: 10px 8px !important;
    gap: 6px !important;
    flex-direction: column !important;
    text-align: center !important;
    justify-content: center !important;
    border-radius: 12px !important;
  }
  .emp-stat-num {
    font-size: 20px !important;
  }
  .emp-stat-lbl {
    font-size: 11px !important;
    letter-spacing: 0 !important;
    white-space: nowrap;
  }
  .emp-stat-dot {
    width: 8px !important;
    height: 8px !important;
  }
  .hide-mobile {
    display: none !important;
  }
}

/* ── Table Card ──────────────────────────────────────────────── */
.emp-card {
  background: var(--emp-card);
  border-radius: var(--emp-radius);
  border: 1px solid var(--emp-border);
  box-shadow: 0 2px 14px rgba(13,27,42,.06);
  overflow: hidden;
}

/* ── Avatar + Name cell ──────────────────────────────────────── */
.emp-name-cell {
  display: flex; align-items: center; gap: 11px;
}
.emp-avatar {
  width: 42px; height: 42px; border-radius: 50%;
  object-fit: cover; flex-shrink: 0;
  border: 2px solid #e4e8f0;
  box-shadow: 0 2px 6px rgba(0,0,0,.08);
}
.emp-name-link {
  font-size: 15.5px; font-weight: 700; color: #0d1b2a;
  text-decoration: none; line-height: 1.3;
}
.emp-name-link:hover { color: #0f3460; text-decoration: none; }

/* ── Status / Team Pills ─────────────────────────────────────── */
.emp-pill {
  display: inline-flex; align-items: center; gap: 4px;
  border-radius: 20px; padding: 3px 10px;
  font-size: 13px; font-weight: 700; white-space: nowrap;
}
.emp-pill-active   { background: #dcfce7; color: #166534; }
.emp-pill-inactive { background: #fee2e2; color: #991b1b; }
.emp-pill-team     { background: #e0f2fe; color: #0369a1; }
.emp-pill-noteam   { background: #f1f5f9; color: #000; }
.emp-pill-new      { background: #fef3c7; color: #92400e; }

/* ── Action Buttons ──────────────────────────────────────────── */
.emp-btn-icon {
  width: 32px; height: 32px; border-radius: 8px; border: none; cursor: pointer;
  display: inline-flex; align-items: center; justify-content: center; font-size: 16px;
  transition: all .15s; text-decoration: none; flex-shrink: 0;
}
.emp-btn-view     { background: #e0f2fe; color: #0369a1; }
.emp-btn-view:hover     { background: #bae6fd; color: #0369a1; }
.emp-btn-approve  { background: #dcfce7; color: #166534; }
.emp-btn-approve:hover  { background: #bbf7d0; color: #166534; }
.emp-btn-team     { background: #eff6ff; color:#1d4ed8; }
.emp-btn-team:hover     { background: #dbeafe; color:#1d4ed8; }
.emp-btn-activate  { background: #dcfce7; color: #166534; }
.emp-btn-activate:hover  { background: #bbf7d0; color: #166534; }
.emp-btn-deactivate { background: #fef2f2; color: #dc2626; }
.emp-btn-deactivate:hover { background: #fee2e2; color: #dc2626; }

/* ── Table overrides ─────────────────────────────────────────── */
#datatable-buttons thead tr th {
  background: #f8fafc;
  font-size: 13px; font-weight: 800; text-transform: uppercase;
  letter-spacing: .5px; color: #000;
  padding: 12px 14px; border-bottom: 2px solid #e4e8f0;
}
#datatable-buttons tbody tr td {
  padding: 11px 14px; vertical-align: middle;
  font-size: 15px; color: #374151;
  border-bottom: 1px solid #f1f5f9;
}
#datatable-buttons tbody tr:hover td { background: #f8fafd; }
#datatable-buttons tbody tr.row-pending td { background: #fffbeb; }
#datatable-buttons tbody tr.row-pending:hover td { background: #fef9e7; }

/* ══ MOBILE CARD VIEW ═══════════════════════════════════════════
   Shown only on ≤ 767px; desktop table hidden at same breakpoint
═══════════════════════════════════════════════════════════════ */
.emp-desktop-table { display: block; }
.emp-mobile-list   { display: none;  }

@media (max-width: 767.98px) {
  .emp-desktop-table { display: none !important; }
  .emp-mobile-list   { display: block !important; }

  /* Page header */
  .emp-page-head { padding: 18px 16px 16px; border-radius: 14px; margin-bottom: 14px; }
  .emp-page-title { font-size: 19px; }
  .emp-page-sub   { font-size: 13.5px; }

  /* Menu row — stack vertically */
  .emp-menu-row { flex-direction: column !important; gap: 10px !important; margin-bottom: 14px; }

  /* Tabs — full-width horizontal scroll */
  .emp-tabs {
    width: 100% !important; overflow-x: auto !important;
    flex-wrap: nowrap !important; white-space: nowrap !important;
    padding: 5px !important; -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
  }
  .emp-tabs::-webkit-scrollbar { display: none; }
  .emp-tab { flex-shrink: 0 !important; padding: 7px 14px !important; font-size: 14px !important; }

  /* Stats bar — equal-width 3 columns */
  .emp-stats-bar {
    display: grid !important; grid-template-columns: repeat(3,1fr) !important;
    gap: 8px !important; width: 100% !important; margin-bottom: 0 !important;
  }
  .emp-stat-chip {
    flex-direction: column !important; text-align: center !important;
    justify-content: center !important; padding: 10px 6px !important;
    gap: 4px !important;
  }
  .emp-stat-num { font-size: 20px !important; }
  .emp-stat-lbl { font-size: 11px !important; letter-spacing: 0 !important; }
  .emp-stat-dot { width: 7px !important; height: 7px !important; }
  .hide-mobile  { display: none !important; }
}

/* ── Mobile Search Bar ─────────────────────────────────────── */
.emp-mob-search { margin-bottom: 14px; }
.emp-mob-search-wrap {
  position: relative; background: #fff;
  border-radius: 14px; border: 1.5px solid #e4e8f0;
  box-shadow: 0 2px 10px rgba(0,0,0,.05);
  display: flex; align-items: center; padding: 0 14px; gap: 8px;
}
.emp-mob-search-icon { font-size: 18px; color: #94a3b8; flex-shrink: 0; }
.emp-mob-search-input {
  flex: 1; border: none; background: transparent;
  padding: 13px 4px; font-size: 16px; color: #1e293b; outline: none;
}
.emp-mob-search-input::placeholder { color: #94a3b8; }
.emp-mob-search-clear {
  border: none; background: #f1f5f9; border-radius: 50%;
  width: 26px; height: 26px; min-width: 26px;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; color: #000; font-size: 16px;
}
.emp-mob-count {
  font-size: 13.5px; color: #94a3b8; font-weight: 600;
  margin-bottom: 10px; padding-left: 2px;
}

/* ── Employee Mobile Card ──────────────────────────────────── */
.emp-mob-card {
  background: #fff;
  border-radius: 18px;
  border: 1px solid #e4e8f0;
  box-shadow: 0 2px 12px rgba(13,27,42,.05);
  margin-bottom: 12px;
  overflow: hidden;
  transition: box-shadow .18s, transform .15s;
}
.emp-mob-card--pending { border-left: 4px solid #f59e0b; }

/* Card top: avatar + name + status */
.emp-mob-card-top {
  display: flex; align-items: center; justify-content: space-between;
  padding: 14px 16px 12px; gap: 12px;
}
.emp-mob-identity { display: flex; align-items: center; gap: 12px; flex: 1; min-width: 0; }

.emp-mob-avatar-wrap { position: relative; flex-shrink: 0; }
.emp-mob-avatar {
  width: 52px; height: 52px; border-radius: 50%;
  object-fit: cover; border: 2.5px solid #e4e8f0; display: block;
}
.emp-mob-dot {
  width: 12px; height: 12px; border-radius: 50%; border: 2px solid #fff;
  position: absolute; bottom: 1px; right: 1px;
}
.emp-mob-dot--on  { background: #10b981; }
.emp-mob-dot--off { background: #ef4444; }

.emp-mob-name-block { flex: 1; min-width: 0; }
.emp-mob-name {
  font-size: 17px; font-weight: 800; color: #0d1b2a;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  display: flex; align-items: center; gap: 6px;
}
.emp-mob-code { font-size: 14px; color: #000; font-weight: 600; margin-top: 2px; }
.emp-mob-new-badge {
  background: #fef3c7; color: #92400e; border-radius: 20px;
  padding: 1px 7px; font-size: 11.5px; font-weight: 800;
  letter-spacing: .3px; flex-shrink: 0;
}
.emp-mob-status-pill {
  display: inline-flex; align-items: center; gap: 4px;
  border-radius: 20px; padding: 4px 11px;
  font-size: 13px; font-weight: 700; white-space: nowrap; flex-shrink: 0;
}
.emp-mob-status-on  { background: #dcfce7; color: #166534; }
.emp-mob-status-off { background: #fee2e2; color: #991b1b; }

/* Card detail rows */
.emp-mob-details {
  border-top: 1px solid #f1f5f9; border-bottom: 1px solid #f1f5f9;
  padding: 8px 16px;
}
.emp-mob-row {
  display: grid; grid-template-columns: 18px 68px 1fr;
  align-items: center; gap: 8px; padding: 5px 0;
}
.emp-mob-row + .emp-mob-row { border-top: 1px solid #f8fafc; }
.emp-mob-row-icon  { color: #94a3b8; font-size: 15px; text-align: center; }
.emp-mob-row-label { font-size: 13px; font-weight: 700; color: #94a3b8;
                     text-transform: uppercase; letter-spacing: .3px; }
.emp-mob-row-value { font-size: 15px; font-weight: 600; color: #1e293b;
                     white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.emp-mob-team-pill {
  display: inline-flex; align-items: center;
  background: #e0f2fe; color: #0369a1;
  border-radius: 20px; padding: 2px 10px;
  font-size: 13.5px; font-weight: 700;
}

/* Card action bar */
.emp-mob-actions {
  display: flex; gap: 8px; padding: 11px 14px; background: #f8fafc;
}
.emp-mob-btn {
  flex: 1; display: inline-flex; align-items: center; justify-content: center;
  gap: 5px; border: none; border-radius: 10px;
  padding: 9px 6px; font-size: 14px; font-weight: 700;
  cursor: pointer; transition: all .15s; text-decoration: none;
  min-height: 40px; -webkit-tap-highlight-color: transparent;
  touch-action: manipulation; white-space: nowrap;
}
.emp-mob-btn-view     { background: #e0f2fe; color: #0369a1; }
.emp-mob-btn-view:hover { background: #bae6fd; color: #0369a1; text-decoration: none; }
.emp-mob-btn-approve  { background: #dcfce7; color: #166534; }
.emp-mob-btn-approve:hover { background: #bbf7d0; color: #166534; }
.emp-mob-btn-team     { background: #eff6ff; color:#1d4ed8; }
.emp-mob-btn-team:hover { background: #dbeafe; color:#1d4ed8; }
.emp-mob-btn-activate { background: #dcfce7; color: #166534; }
.emp-mob-btn-activate:hover { background: #bbf7d0; color: #166534; }
.emp-mob-btn-deact    { background: #fef2f2; color: #dc2626; }
.emp-mob-btn-deact:hover { background: #fee2e2; color: #dc2626; }
.emp-mob-btn i { font-size: 16px; }

/* Empty state */
.emp-mob-empty { text-align: center; padding: 48px 20px; color: #94a3b8; }
.emp-mob-empty i { font-size: calc(3rem + 2px); display: block; margin-bottom: 12px; opacity: .4; }
.emp-mob-empty p { font-size: 16px; margin: 0; }

/* ── Modals ──────────────────────────────────────────────────── */
#approveModal .modal-content {
  border-radius: 18px; border: none;
  box-shadow: 0 20px 60px rgba(0,0,0,.14);
}
#approveModal .modal-header {
  background: linear-gradient(135deg, #065f46, #10b981);
  border-radius: 18px 18px 0 0; padding: 18px 24px;
}
#approveModal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
#approveModal .btn-close { filter: brightness(0) invert(1); }

#teamModal .modal-content {
  border-radius: 18px; border: none;
  box-shadow: 0 20px 60px rgba(0,0,0,.14);
}
#teamModal .modal-header {
  background: linear-gradient(135deg, #0d1b2a, #0f3460);
  border-radius: 18px 18px 0 0; padding: 18px 24px;
}
#teamModal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
#teamModal .btn-close { filter: brightness(0) invert(1); }

.modal-body .form-label {
  font-size: 14px; font-weight: 700; text-transform: uppercase;
  letter-spacing: .4px; color: #000; margin-bottom: 5px;
}
</style>

<div class="emp-root container-fluid">

    <!-- Page Header -->
    <div class="emp-page-head">
        <div>
            <h4 class="emp-page-title"><i class="ri-team-line me-2" style="opacity:.85;"></i>Manage Employees</h4>
            <p class="emp-page-sub">View, approve, and manage all employee accounts</p>
        </div>
    </div>

    <?php if (session()->get('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="ri-checkbox-circle-line me-2"></i><?= session()->get('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php
        // Compute stat counts from the $employees array
        $totalCount    = !empty($employees) ? count($employees) : 0;
        $activeCount   = 0;
        $inactiveCount = 0;
        $pendingBadge  = isset($pendingCount) ? (int)$pendingCount : 0;
        if (!empty($employees)) {
            foreach ($employees as $_emp) {
                if ($_emp['empStatus'] === '1') $activeCount++;
                else $inactiveCount++;
            }
        }
    ?>

    <!-- Stats & Tabs Row -->
    <div class="emp-menu-row">
        <!-- Tab Bar -->
        <div class="emp-tabs">
            <a href="<?= base_url('admin/employees?status=') ?>"
               class="emp-tab <?= (isset($_GET['status']) && $_GET['status'] === '') ? 'active' : '' ?>">
                <i class="ri-account-box-line"></i> All Employees
                <span class="emp-tab-badge" style="background:#3b82f6;color:#fff;"><?= $totalCount ?></span>
            </a>
            <a href="<?= base_url('admin/employees?status=active') ?>"
               class="emp-tab <?= (!isset($_GET['status']) || $_GET['status'] === 'active') ? 'active' : '' ?>">
                <i class="ri-user-follow-line"></i> Active
                <span class="emp-tab-badge" style="background:#10b981;color:#fff;"><?= $activeCount ?></span>
            </a>
            <a href="<?= base_url('admin/employees?status=inactive') ?>"
               class="emp-tab <?= (isset($_GET['status']) && $_GET['status'] === 'inactive') ? 'active' : '' ?>">
                <i class="ri-user-unfollow-line"></i> Inactive <span class="hide-mobile">/ Pending</span>
                <?php if ($pendingBadge > 0): ?>
                    <span class="emp-tab-badge" style="background:#ef4444;color:#fff;"><?= $pendingBadge ?></span>
                <?php endif; ?>
            </a>
        </div>

        <!-- Stats Bar -->
        <div class="emp-stats-bar">
            <div class="emp-stat-chip">
                <span class="emp-stat-dot" style="background:#3b82f6;"></span>
                <div>
                    <div class="emp-stat-num" style="color:#1d4ed8;"><?= $totalCount ?></div>
                    <div class="emp-stat-lbl">Total</div>
                </div>
            </div>
            <div class="emp-stat-chip">
                <span class="emp-stat-dot" style="background:#10b981;"></span>
                <div>
                    <div class="emp-stat-num" style="color:#10b981;"><?= $activeCount ?></div>
                    <div class="emp-stat-lbl">Active</div>
                </div>
            </div>
            <div class="emp-stat-chip">
                <span class="emp-stat-dot" style="background:#f59e0b;"></span>
                <div>
                    <div class="emp-stat-num" style="color:#f59e0b;"><?= $inactiveCount ?></div>
                    <div class="emp-stat-lbl">Inactive <span class="hide-mobile">/ Pending</span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ Desktop Table (hidden on mobile) ═══════════════════════ -->
    <div class="emp-desktop-table">
    <div class="emp-card">
        <div class="p-3">
            <table id="datatable-buttons" class="table dt-responsive nowrap w-100 mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Employee</th>
                        <th>Code</th>
                        <th>Phone</th>
                        <th>Designation</th>
                        <th>Team</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($employees)): ?>
                        <?php $i = 1; foreach ($employees as $emp): ?>
                            <?php
                                $isPending = ($emp['empStatus'] === '0' && empty($emp['empCode']));
                                $rowClass  = $isPending ? 'row-pending' : '';
                            ?>
                            <tr class="<?= $rowClass ?>">
                                <td class="fw-semibold text-muted"><?php echo $i; $i++; ?></td>

                                <td>
                                    <?php
                                        $avatar = !empty($emp['profile_image']) ? $emp['profile_image'] : 'assets/images/users/avatar-1.jpg';
                                    ?>
                                    <div class="emp-name-cell">
                                        <img src="<?= base_url($avatar) ?>"
                                             alt="avatar"
                                             class="emp-avatar"
                                             onerror="this.src='<?= base_url('assets/images/users/avatar-1.jpg') ?>'">
                                        <div>
                                            <a href="javascript:void(0);" class="emp-name-link">
                                                <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                                            </a>
                                            <?php if ($isPending): ?>
                                                <span class="emp-pill emp-pill-new ms-1" style="font-size:12px;">
                                                    <i class="ri-time-line"></i> New
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="fw-semibold" style="font-size:15px;color:#374151;">
                                        <?= !empty($emp['empCode']) ? htmlspecialchars($emp['empCode']) : $emp['id'] ?>
                                    </span>
                                </td>

                                <td style="color:#000;">
                                    <?= htmlspecialchars($emp['empContact'] ?? 'N/A') ?>
                                </td>

                                <td style="color:#374151;font-weight:600;">
                                    <?= htmlspecialchars($emp['empDesignation'] ?? 'N/A') ?>
                                </td>

                                <td>
                                    <?php if (!empty($emp['team_name'])): ?>
                                        <span class="emp-pill emp-pill-team">
                                            <i class="ri-group-line"></i>
                                            <?= htmlspecialchars($emp['team_name']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="emp-pill emp-pill-noteam">
                                            <i class="ri-user-line"></i> No Team
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($emp['empStatus'] === '1'): ?>
                                        <span class="emp-pill emp-pill-active">
                                            <i class="ri-checkbox-circle-line"></i> Active
                                        </span>
                                    <?php else: ?>
                                        <span class="emp-pill emp-pill-inactive">
                                            <i class="ri-close-circle-line"></i> Inactive
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="d-flex gap-1 align-items-center">
                                        <a href="<?= base_url('admin/employees/view/' . $emp['id']) ?>"
                                           class="emp-btn-icon emp-btn-view"
                                           data-bs-toggle="tooltip" title="View Details">
                                            <i class="ri-eye-line"></i>
                                        </a>

                                        <?php if ($emp['empStatus'] === '0' && empty($emp['empCode'])): ?>
                                            <button class="emp-btn-icon emp-btn-approve approve-btn"
                                                    data-id="<?= $emp['id'] ?>"
                                                    data-name="<?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>"
                                                    data-designation="<?= htmlspecialchars($emp['empDesignation'] ?? '') ?>"
                                                    data-ctc="<?= htmlspecialchars($emp['emCpostToCompany'] ?? '') ?>"
                                                    data-bs-toggle="tooltip"
                                                    title="Approve">
                                                <i class="ri-check-double-line"></i>
                                            </button>
                                        <?php endif; ?>

                                        <button class="emp-btn-icon emp-btn-team team-btn"
                                                data-id="<?= $emp['id'] ?>"
                                                data-name="<?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>"
                                                data-team-id="<?= $emp['team_id'] ?? '' ?>"
                                                data-bs-toggle="tooltip"
                                                title="Assign Team">
                                            <i class="ri-team-line"></i>
                                        </button>

                                        <form method="POST" action="<?= base_url('admin/employees/toggle') ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="employee_id" value="<?= $emp['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $emp['empStatus'] === '1' ? 'inactive' : 'active' ?>">
                                            <button type="submit" name="toggle_status"
                                                    class="emp-btn-icon <?= $emp['empStatus'] === '1' ? 'emp-btn-deactivate' : 'emp-btn-activate' ?>"
                                                    data-bs-toggle="tooltip"
                                                    title="<?= $emp['empStatus'] === '1' ? 'Deactivate' : 'Activate' ?>">
                                                <i class="<?= $emp['empStatus'] === '1' ? 'ri-user-unfollow-line' : 'ri-user-follow-line' ?>"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    </div><!-- /emp-desktop-table -->

    <!-- ══ Mobile Card List (hidden on desktop) ═══════════════════ -->
    <div class="emp-mobile-list">

        <!-- Search -->
        <div class="emp-mob-search">
            <div class="emp-mob-search-wrap">
                <i class="ri-search-line emp-mob-search-icon"></i>
                <input type="text" id="empMobSearch" class="emp-mob-search-input"
                       placeholder="Search name, code, designation…" autocomplete="off">
                <button class="emp-mob-search-clear" id="empMobClear" style="display:none;" type="button">
                    <i class="ri-close-line"></i>
                </button>
            </div>
        </div>
        <div class="emp-mob-count" id="empMobCount"></div>

        <!-- Cards -->
        <div id="empMobCards">
            <?php if (!empty($employees)): ?>
                <?php foreach ($employees as $emp): ?>
                    <?php
                        $isPending  = ($emp['empStatus'] === '0' && empty($emp['empCode']));
                        $isActive   = ($emp['empStatus'] === '1');
                        $mobAvatar  = !empty($emp['profile_image']) ? base_url($emp['profile_image']) : base_url('assets/images/users/avatar-1.jpg');
                        $mobFull    = htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']);
                        $mobCode    = !empty($emp['empCode']) ? htmlspecialchars($emp['empCode']) : '#' . $emp['id'];
                        $mobSearch  = strtolower(
                            $emp['first_name'] . ' ' . $emp['last_name'] . ' ' .
                            ($emp['empCode'] ?? '') . ' ' .
                            ($emp['empDesignation'] ?? '') . ' ' .
                            ($emp['team_name'] ?? '') . ' ' .
                            ($emp['empContact'] ?? '')
                        );
                    ?>
                    <div class="emp-mob-card <?= $isPending ? 'emp-mob-card--pending' : '' ?>"
                         data-status="<?= $isActive ? 'active' : 'inactive' ?>"
                         data-search="<?= htmlspecialchars($mobSearch) ?>">

                        <!-- Top: avatar · name · status -->
                        <div class="emp-mob-card-top">
                            <div class="emp-mob-identity">
                                <div class="emp-mob-avatar-wrap">
                                    <img src="<?= $mobAvatar ?>"
                                         alt="<?= $mobFull ?>"
                                         class="emp-mob-avatar"
                                         onerror="this.src='<?= base_url('assets/images/users/avatar-1.jpg') ?>'">
                                    <span class="emp-mob-dot <?= $isActive ? 'emp-mob-dot--on' : 'emp-mob-dot--off' ?>"></span>
                                </div>
                                <div class="emp-mob-name-block">
                                    <div class="emp-mob-name">
                                        <?= $mobFull ?>
                                        <?php if ($isPending): ?>
                                            <span class="emp-mob-new-badge">New</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="emp-mob-code"><?= $mobCode ?></div>
                                </div>
                            </div>
                            <div>
                                <span class="emp-mob-status-pill <?= $isActive ? 'emp-mob-status-on' : 'emp-mob-status-off' ?>">
                                    <i class="<?= $isActive ? 'ri-checkbox-circle-fill' : 'ri-close-circle-fill' ?>"></i>
                                    <?= $isActive ? 'Active' : 'Inactive' ?>
                                </span>
                            </div>
                        </div>

                        <!-- Detail rows -->
                        <div class="emp-mob-details">
                            <div class="emp-mob-row">
                                <span class="emp-mob-row-icon"><i class="ri-briefcase-line"></i></span>
                                <span class="emp-mob-row-label">Role</span>
                                <span class="emp-mob-row-value"><?= htmlspecialchars($emp['empDesignation'] ?? '—') ?></span>
                            </div>
                            <div class="emp-mob-row">
                                <span class="emp-mob-row-icon"><i class="ri-group-line"></i></span>
                                <span class="emp-mob-row-label">Team</span>
                                <span class="emp-mob-row-value">
                                    <?php if (!empty($emp['team_name'])): ?>
                                        <span class="emp-mob-team-pill"><?= htmlspecialchars($emp['team_name']) ?></span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;font-weight:500;">No Team</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="emp-mob-row">
                                <span class="emp-mob-row-icon"><i class="ri-phone-line"></i></span>
                                <span class="emp-mob-row-label">Phone</span>
                                <span class="emp-mob-row-value"><?= htmlspecialchars($emp['empContact'] ?? '—') ?></span>
                            </div>
                        </div>

                        <!-- Action buttons -->
                        <div class="emp-mob-actions">
                            <a href="<?= base_url('admin/employees/view/' . $emp['id']) ?>"
                               class="emp-mob-btn emp-mob-btn-view">
                                <i class="ri-eye-line"></i><span>View</span>
                            </a>

                            <?php if ($isPending): ?>
                                <button class="emp-mob-btn emp-mob-btn-approve approve-btn"
                                        data-id="<?= $emp['id'] ?>"
                                        data-name="<?= $mobFull ?>"
                                        data-designation="<?= htmlspecialchars($emp['empDesignation'] ?? '') ?>"
                                        data-ctc="<?= htmlspecialchars($emp['emCpostToCompany'] ?? '') ?>"
                                        type="button">
                                    <i class="ri-check-double-line"></i><span>Approve</span>
                                </button>
                            <?php endif; ?>

                            <button class="emp-mob-btn emp-mob-btn-team team-btn"
                                    data-id="<?= $emp['id'] ?>"
                                    data-name="<?= $mobFull ?>"
                                    data-team-id="<?= $emp['team_id'] ?? '' ?>"
                                    type="button">
                                <i class="ri-team-line"></i><span>Team</span>
                            </button>

                            <form method="POST" action="<?= base_url('admin/employees/toggle') ?>" style="flex:1;display:flex;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="employee_id" value="<?= $emp['id'] ?>">
                                <input type="hidden" name="status" value="<?= $isActive ? 'inactive' : 'active' ?>">
                                <button type="submit" name="toggle_status"
                                        class="emp-mob-btn <?= $isActive ? 'emp-mob-btn-deact' : 'emp-mob-btn-activate' ?>"
                                        style="width:100%;">
                                    <i class="<?= $isActive ? 'ri-user-unfollow-line' : 'ri-user-follow-line' ?>"></i>
                                    <span><?= $isActive ? 'Deact.' : 'Activate' ?></span>
                                </button>
                            </form>
                        </div>

                    </div><!-- /emp-mob-card -->
                <?php endforeach; ?>
            <?php else: ?>
                <div class="emp-mob-empty">
                    <i class="ri-team-line"></i>
                    <p>No employees found</p>
                </div>
            <?php endif; ?>
        </div><!-- /#empMobCards -->

        <!-- No-result state -->
        <div class="emp-mob-empty" id="empMobNoResult" style="display:none;">
            <i class="ri-search-line"></i>
            <p>No employees match your search</p>
        </div>

    </div><!-- /emp-mobile-list -->

</div><!-- /emp-root -->


<!-- ══ Approve Modal ════════════════════════════════════════════════════════ -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/employees/approve') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ri-check-double-line me-2"></i>Approve Employee: <span id="approveName"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="employee_id" id="approveId">

                    <!-- Employee Type Selection -->
                    <div class="mb-3">
                        <label class="form-label">Employee Type</label>
                        <select class="form-select" name="employee_type">
                            <option value="">-- Select Type --</option>
                            <option value="Social Media Team">Social Media Team</option>
                            <option value="Tech Team">Tech Team</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Employee Code Series</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input series-radio" type="radio" name="codeSeries" id="seriesPSM" value="PSM">
                                <label class="form-check-label fw-semibold" for="seriesPSM" style="color:#374151;font-size:15px;text-transform:none;letter-spacing:0;">PSM Series</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input series-radio" type="radio" name="codeSeries" id="seriesPC" value="PC">
                                <label class="form-check-label fw-semibold" for="seriesPC" style="color:#374151;font-size:15px;text-transform:none;letter-spacing:0;">PC Series</label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Employee Code (Login ID) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" name="empCode" id="modalEmpCode" class="form-control" required readonly>
                            <button class="btn btn-outline-secondary" type="button" onclick="unlockCode()">
                                <i class="ri-lock-unlock-line"></i> Edit
                            </button>
                        </div>
                        <small class="text-muted">Auto-generated based on selection. Click Edit to override.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Official Email <span class="text-danger">*</span></label>
                        <input type="email" name="empEmail" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="text" name="password" class="form-control" value="123456" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Designation</label>
                        <input type="text" name="empDesignation" id="modalDesignation" class="form-control" required>
                    </div>

                    <div class="mb-0">
                        <label class="form-label">CTC</label>
                        <input type="number" name="emCpostToCompany" id="modalCTC" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                        <i class="ri-check-double-line me-1"></i>Approve &amp; Activate
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>


<!-- ══ Team Modal ═══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="teamModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/employees/update_team') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ri-team-line me-2"></i>Assign Team: <span id="teamName"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="employee_id" id="teamEmpId">
                    <div class="mb-0">
                        <label class="form-label">Select Team</label>
                        <select name="team_id" id="teamSelect" class="form-select">
                            <option value="">-- No Team (Standard Sat/Sun Off) --</option>
                            <?php foreach ($teams as $team): ?>
                                <option value="<?= $team['id'] ?>">
                                    <?= htmlspecialchars($team['team_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                        <i class="ri-save-line me-1"></i>Save Assignment
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<!-- DataTables JS -->
<script src="<?= base_url('assets/vendor/datatables.net/js/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-buttons/js/dataTables.buttons.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-buttons-bs5/js/buttons.bootstrap5.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-buttons/js/buttons.html5.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables.net-buttons/js/buttons.print.min.js') ?>"></script>

<script>
    // Define functions globally for inline onclick usage
    function fetchNextCode(prefix) {
        if (!prefix) return;
        const empId = document.getElementById('approveId').value;

        fetch(`<?= base_url('admin/employees/get-next-code') ?>?prefix=${prefix}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('modalEmpCode').value = data.code;
                } else {
                    alert('Error generating code');
                }
            })
            .catch(err => console.error(err));
    }

    function unlockCode() {
        document.getElementById('modalEmpCode').removeAttribute('readonly');
        document.getElementById('modalEmpCode').focus();
    }

    $(document).ready(function() {
        var table = $('#datatable-buttons').DataTable({
            lengthChange: false,
            buttons: ['copy', 'print'],
            order: [], // Disable default sorting
            language: {
                paginate: {
                    previous: "<i class='mdi mdi-chevron-left'>",
                    next: "<i class='mdi mdi-chevron-right'>"
                }
            },
            drawCallback: function() {
                $(".dataTables_paginate > .pagination").addClass("pagination-rounded");
            }
        });

        table.buttons().container().appendTo('#datatable-buttons_wrapper .col-md-6:eq(0)');

        // Delegated events for Buttons inside DataTables
        // Approve Button
        $(document).on('click', '.approve-btn', function() {
            const id    = $(this).data('id');
            const name  = $(this).data('name');
            const desig = $(this).data('designation');
            const ctc   = $(this).data('ctc');

            $('#approveId').value = id; // JQuery doesn't work well with .value on non-input sometimes if selected wrong, pure JS is safer for hidden
            document.getElementById('approveId').value = id;
            document.getElementById('approveName').textContent = name;
            document.getElementById('modalDesignation').value = desig;
            document.getElementById('modalCTC').value = ctc;

            // Reset fields
            document.getElementById('modalEmpCode').value = '';
            $('input[name="codeSeries"]').prop('checked', false);

            var myModal = new bootstrap.Modal(document.getElementById('approveModal'));
            myModal.show();
        });

        // Team Button
        $(document).on('click', '.team-btn', function() {
            const id     = $(this).data('id');
            const name   = $(this).data('name');
            const teamId = $(this).data('team-id');

            document.getElementById('teamEmpId').value = id;
            document.getElementById('teamName').textContent = name;
            document.getElementById('teamSelect').value = teamId;

            var myModal = new bootstrap.Modal(document.getElementById('teamModal'));
            myModal.show();
        });

        // Series Radio Change Listener
        $(document).on('change', '.series-radio', function() {
            fetchNextCode(this.value);
        });
    });

    /* ── Mobile card search & count ──────────────────────────────── */
    (function () {
        var searchInput = document.getElementById('empMobSearch');
        var clearBtn    = document.getElementById('empMobClear');
        var countEl     = document.getElementById('empMobCount');
        var cards       = document.querySelectorAll('#empMobCards .emp-mob-card');
        var noResult    = document.getElementById('empMobNoResult');
        var total       = cards.length;

        function updateCount(visible) {
            if (!countEl) return;
            countEl.textContent = visible === total
                ? total + ' employee' + (total !== 1 ? 's' : '')
                : visible + ' of ' + total + ' employees';
        }

        function filterCards() {
            var q  = searchInput ? searchInput.value.toLowerCase().trim() : '';
            var visible = 0;
            cards.forEach(function (card) {
                var match = !q || card.dataset.search.indexOf(q) !== -1;
                card.style.display = match ? '' : 'none';
                if (match) visible++;
            });
            if (clearBtn)  clearBtn.style.display  = q ? 'flex' : 'none';
            if (noResult)  noResult.style.display   = (visible === 0 && total > 0) ? 'block' : 'none';
            updateCount(visible);
        }

        // Init count
        updateCount(total);

        if (searchInput) {
            searchInput.addEventListener('input', filterCards);
        }
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                filterCards();
                searchInput.focus();
            });
        }
    }());
</script>
<?= $this->endSection() ?>
