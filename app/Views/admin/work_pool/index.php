<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="<?= base_url('assets/vendor/select2/css/select2.min.css') ?>" rel="stylesheet">
<style>
.select2-container .select2-selection--single { height: 38px; border: 1px solid #ced4da; border-radius: 6px; }
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; padding-left: 12px; color: #212529; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }
.select2-dropdown { border: 1px solid #ced4da; border-radius: 6px; box-shadow: 0 4px 16px rgba(0,0,0,.1); }
.select2-container--default .select2-search--dropdown .select2-search__field { border-radius: 4px; border: 1px solid #ced4da; padding: 5px 8px; font-size: calc(.9rem + 2px); }
</style>

<style>
/* ══════════════════════════════════════════════════════════════
   Work Pool — Assignment Status Design
══════════════════════════════════════════════════════════════ */
:root {
  --wp-pending:    #3b82f6;
  --wp-assigned:   #0ea5e9;
  --wp-progress:   #f59e0b;
  --wp-completed:  #10b981;
  --wp-bg:         #f4f6fb;
  --wp-card:       #ffffff;
  --wp-border:     #e4e8f0;
  --wp-radius:     16px;
  --wp-radius-sm:  10px;
}

.wp-root { padding: 4px 0 40px; }

/* Page Header */
.wp-page-head {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 24px; flex-wrap: wrap; gap: 12px;
}
.wp-page-title { font-size: 24px; font-weight: 900; color: #0d1b2a; margin: 0; }
.wp-page-sub   { font-size: 15px; color: #8898aa; margin-top: 2px; }

/* Tab Bar */
.wp-tabs {
  display: flex; gap: 6px; margin-bottom: 24px;
  background: #eef0f7; border-radius: 12px; padding: 5px;
  width: fit-content;
}
.wp-tab {
  padding: 7px 18px; border-radius: 9px; font-size: 15px; font-weight: 700;
  cursor: pointer; border: none; background: transparent; color: #000;
  transition: all .18s; display: inline-flex; align-items: center; gap: 6px;
}
.wp-tab.active { background: #fff; color: #0d1b2a; box-shadow: 0 2px 8px rgba(0,0,0,.08); }

/* Status pills */
.wp-status-pill {
  display: inline-flex; align-items: center; gap: 5px;
  border-radius: 20px; padding: 3px 10px;
  font-size: 13px; font-weight: 700; white-space: nowrap;
}
.wps-pending   { background: #eff6ff; color:#1d4ed8; }
.wps-assigned  { background: #e0f2fe; color: #0369a1; }
.wps-progress  { background: #fef3c7; color: #92400e; }
.wps-completed { background: #dcfce7; color: #166534; }

/* Project Card */
.wp-card {
  background: var(--wp-card);
  border-radius: var(--wp-radius);
  border: 1px solid var(--wp-border);
  box-shadow: 0 2px 14px rgba(13,27,42,.06);
  overflow: hidden;
  transition: transform .2s, box-shadow .2s;
}
.wp-card:hover { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(13,27,42,.10); }

.wp-proj-head {
  display: flex; align-items: center; gap: 10px;
  padding: 14px 18px;
  background: linear-gradient(135deg, #0d1b2a, #0f3460);
  color: #fff;
  cursor: pointer;
  user-select: none;
  transition: opacity .2s;
}
.wp-proj-head:hover { opacity: 0.92; }
.wp-proj-head h5 { margin: 0; font-size: 16.5px; font-weight: 800; }
.wp-proj-badge {
  background: rgba(255,255,255,.2); border-radius: 20px;
  padding: 2px 10px; font-size: 14px; font-weight: 600;
}
.wp-proj-add {
  background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.3);
  color: #fff; border-radius: 20px; font-size: 14px; font-weight: 600;
  padding: 4px 12px; cursor: pointer; transition: all .18s;
  margin-left: auto;
}
.wp-proj-add:hover { background: rgba(255,255,255,.28); }

/* Chevron rotation */
.wp-proj-chevron {
  transition: transform .25s ease;
  font-size: 18px;
  color: rgba(255,255,255,.7);
  display: flex;
  align-items: center;
  justify-content: center;
}
.collapsed .wp-proj-chevron {
  transform: rotate(-90deg);
}
.wp-proj-body {
  transition: all .3s ease;
}

/* Task Row */
.wp-task-row {
  display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;
  padding: 11px 16px; border-bottom: 1px solid #f1f5f9;
  transition: background .15s;
}
.wp-task-row:last-child { border-bottom: none; }
.wp-task-row:hover { background: #f8fafd; }

/* Left border accent by status */
.wp-task-row.st-pending   { border-left: 3px solid var(--wp-pending); }
.wp-task-row.st-assigned  { border-left: 3px solid var(--wp-assigned); }
.wp-task-row.st-progress  { border-left: 3px solid var(--wp-progress); }
.wp-task-row.st-completed { border-left: 3px solid var(--wp-completed); opacity: .8; }

.wp-task-title { font-size: 15.5px; font-weight: 700; color: #0d1b2a; }
.wp-task-desc  { font-size: 14px; color: #94a3b8; margin-top: 2px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:260px; }
.wp-emp-tag {
  display: inline-flex; align-items: center; gap: 5px;
  font-size: 13.5px; color: #475569; font-weight: 600; margin-top: 4px;
}
.wp-emp-avatar {
  width: 20px; height: 20px; border-radius: 50%;
  background: linear-gradient(135deg, #cffafe, #a7f3d0);
  color: #0891b2; display: flex; align-items: center; justify-content: center;
  font-size: 11px; font-weight: 900; flex-shrink: 0;
}

/* Action buttons */
.wp-actions { display: flex; gap: 5px; flex-shrink: 0; }
.wp-btn-icon {
  width: 29px; height: 29px; border-radius: 8px; border: none; cursor: pointer;
  display: flex; align-items: center; justify-content: center; font-size: 15px;
  transition: all .15s;
}
.wp-btn-assign { background: #e0f2fe; color: #0369a1; }
.wp-btn-assign:hover { background: #bae6fd; }
.wp-btn-edit   { background: #eff6ff; color:#1d4ed8; }
.wp-btn-edit:hover  { background: #dbeafe; }
.wp-btn-toggle { background: #f1f5f9; color: #000; }
.wp-btn-toggle:hover { background: #e2e8f0; }
.wp-btn-delete { background: #fef2f2; color: #dc2626; }
.wp-btn-delete:hover { background: #fee2e2; }
.wp-btn-reset  { background: #fef3c7; color: #92400e; }
.wp-btn-reset:hover  { background: #fde68a; }

/* Section label */
.wp-sec-lbl {
  font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;
  color: #8898aa; display: flex; align-items: center; gap: 8px; margin-bottom: 16px;
}
.wp-sec-lbl span { flex:1; height:1px; background: #e4e8f0; }

/* Empty state */
.wp-empty { text-align: center; padding: 36px 16px; color: #94a3b8; }
.wp-empty i { font-size: calc(2.6rem + 2px); display: block; margin-bottom: 10px; opacity: .4; }
.wp-empty p { font-size: 15px; margin: 0; }

/* Client-submitted task highlight */
.wp-task-row.src-client {
    background: linear-gradient(90deg, #f8fafc 0%, #fff 100%);
    border-left-color: #38bdf8 !important;
}
.wp-task-row.src-client:hover { background: linear-gradient(90deg, #f0f9ff 0%, #f8fafd 100%); }
.wp-source-badge {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 2px 8px; border-radius: 20px; font-size: 12px; font-weight: 700;
    white-space: nowrap;
}
.src-badge-client { background: #e0f2fe; color: #0369a1; }
.src-badge-admin  { background: #f1f5f9; color: #475569; }

/* Modal */
#wpModal .modal-content   { border-radius: 18px; border: none; box-shadow: 0 20px 60px rgba(0,0,0,.14); }
#wpModal .modal-header    { background: linear-gradient(135deg, #0d1b2a, #0f3460); border-radius: 18px 18px 0 0; padding: 18px 24px; }
#wpModal .modal-title     { color: #fff; font-weight: 800; font-size: 17px; }
#wpModal .btn-close       { filter: brightness(0) invert(1); }

#assignModal .modal-content { border-radius: 18px; border: none; box-shadow: 0 20px 60px rgba(0,0,0,.14); }
#assignModal .modal-header  { background: linear-gradient(135deg, #0891b2, #06b6d4); border-radius: 18px 18px 0 0; padding: 18px 24px; }
#assignModal .modal-title   { color: #fff; font-weight: 800; font-size: 17px; }
#assignModal .btn-close     { filter: brightness(0) invert(1); }

/* Stats bar */
.wp-stats-bar {
  display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 22px;
}
.wp-stat-chip {
  background: #fff; border: 1px solid #e4e8f0; border-radius: 12px;
  padding: 10px 18px; display: flex; align-items: center; gap: 10px;
  box-shadow: 0 2px 8px rgba(0,0,0,.04);
}
.wp-stat-num { font-size: 24px; font-weight: 900; line-height: 1; }
.wp-stat-lbl { font-size: 13px; font-weight: 700; color: #8898aa; text-transform: uppercase; letter-spacing: .4px; }
.wp-stat-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }

/* Filter Bar */
.wp-filter-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #ffffff;
  border: 1px solid #e4e8f0;
  border-radius: 14px;
  padding: 12px 18px;
  margin-bottom: 24px;
  gap: 16px;
  flex-wrap: wrap;
}
.wp-filter-left {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 1;
  min-width: 290px;
}
.wp-search-wrapper {
  position: relative;
  flex: 1;
  max-width: 400px;
}
.wp-search-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: #94a3b8;
  font-size: 18px;
}
.wp-search-input {
  width: 100%;
  padding: 9px 16px 9px 40px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  font-size: 15.5px;
  background: #f8fafc;
  color: #0d1b2a;
  outline: none;
  transition: all 0.2s;
}
.wp-search-input:focus {
  background: #fff;
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246,0.12);
}
.wp-select-wrapper {
  position: relative;
}
.wp-filter-select {
  padding: 9px 32px 9px 16px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  font-size: 15.5px;
  background: #f8fafc;
  color: #0d1b2a;
  outline: none;
  cursor: pointer;
  appearance: none;
  -webkit-appearance: none;
  transition: all 0.2s;
}
.wp-filter-select:focus {
  background: #fff;
  border-color: #3b82f6;
}
.wp-select-wrapper::after {
  content: '\ea4c'; /* Remixicon chevron down */
  font-family: 'remixicon' !important;
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #94a3b8;
  pointer-events: none;
}
.wp-filter-right {
  display: flex;
  align-items: center;
  flex-shrink: 0;
}
</style>

<div class="wp-root">

    <!-- Page Header -->
    <div class="wp-page-head">
        <div>
            <h4 class="wp-page-title"><i class="ri-inbox-2-line me-2" style="color:#1d4ed8;"></i>Work Pool</h4>
            <p class="wp-page-sub">Manage predefined task templates · Track assignment status in real time</p>
        </div>
        <?php if (has_permission('tasks_create')): ?>
        <button class="btn btn-primary rounded-pill px-4 shadow-sm"
                data-bs-toggle="modal" data-bs-target="#wpModal" id="btn-add-new">
            <i class="ri-add-line me-1"></i> Add Work Pool Task
        </button>
        <?php endif; ?>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm border-0" role="alert">
            <i class="ri-checkbox-circle-line me-2"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm border-0" role="alert">
            <i class="ri-error-warning-line me-2"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php
    // Aggregate stats
    $totalPending  = 0; $totalAssigned = 0; $totalProgress = 0; $totalCompleted = 0;
    foreach ($grouped as $tasks) {
        foreach ($tasks as $t) {
            if ($t['assignment_status'] === 'pending')     $totalPending++;
            elseif ($t['assignment_status'] === 'assigned')   $totalAssigned++;
            elseif ($t['assignment_status'] === 'in_progress') $totalProgress++;
        }
    }
    foreach ($completedGrouped as $tasks) { $totalCompleted += count($tasks); }
    ?>

    <!-- Stats Bar -->
    <div class="wp-stats-bar">
        <div class="wp-stat-chip">
            <span class="wp-stat-dot" style="background:#3b82f6;"></span>
            <div>
                <div class="wp-stat-num" style="color:#1d4ed8;"><?= $totalPending ?></div>
                <div class="wp-stat-lbl">Pending</div>
            </div>
        </div>
        <div class="wp-stat-chip">
            <span class="wp-stat-dot" style="background:#0ea5e9;"></span>
            <div>
                <div class="wp-stat-num" style="color:#0ea5e9;"><?= $totalAssigned ?></div>
                <div class="wp-stat-lbl">Assigned</div>
            </div>
        </div>
        <div class="wp-stat-chip">
            <span class="wp-stat-dot" style="background:#f59e0b;"></span>
            <div>
                <div class="wp-stat-num" style="color:#f59e0b;"><?= $totalProgress ?></div>
                <div class="wp-stat-lbl">In Progress</div>
            </div>
        </div>
        <div class="wp-stat-chip">
            <span class="wp-stat-dot" style="background:#10b981;"></span>
            <div>
                <div class="wp-stat-num" style="color:#10b981;"><?= $totalCompleted ?></div>
                <div class="wp-stat-lbl">Completed</div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="wp-tabs">
        <button class="wp-tab active" id="tab-active" onclick="switchTab('active')">
            <i class="ri-inbox-2-line"></i> Active Pool
            <span style="background:#3b82f6;color:#fff;border-radius:20px;padding:1px 8px;font-size:12px;"><?= $totalPending + $totalAssigned + $totalProgress ?></span>
        </button>
        <button class="wp-tab" id="tab-completed" onclick="switchTab('completed')">
            <i class="ri-checkbox-circle-line"></i> Completed
            <span style="background:#10b981;color:#fff;border-radius:20px;padding:1px 8px;font-size:12px;"><?= $totalCompleted ?></span>
        </button>
    </div>

    <!-- Search & Filter Bar -->
    <div class="wp-filter-bar shadow-sm">
        <div class="wp-filter-left">
            <div class="wp-search-wrapper">
                <i class="ri-search-line wp-search-icon"></i>
                <input type="text" id="wp-search-input" class="wp-search-input" placeholder="Search by project name or task..." oninput="filterWorkPool()">
            </div>
            <div class="wp-select-wrapper">
                <select id="wp-filter-source" class="wp-filter-select" onchange="filterWorkPool()">
                    <option value="all">All Sources</option>
                    <option value="admin">Admin Tasks</option>
                    <option value="client">Client Tasks</option>
                </select>
            </div>
        </div>
        <div class="wp-filter-right">
            <button class="btn btn-outline-secondary btn-sm rounded-pill px-3 me-2" onclick="toggleAllProjects(true)" title="Expand All Projects">
                <i class="ri-arrow-down-double-line me-1"></i> Expand All
            </button>
            <button class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="toggleAllProjects(false)" title="Collapse All Projects">
                <i class="ri-arrow-up-double-line me-1"></i> Collapse All
            </button>
        </div>
    </div>

    <!-- ══ ACTIVE POOL PANEL ═══════════════════════════════════════════════ -->
    <div id="panel-active">
        <?php if (empty($grouped)): ?>
            <div class="wp-card">
                <div class="wp-empty">
                    <i class="ri-inbox-line"></i>
                    <p class="fw-bold mt-2">No Active Work Pool Tasks</p>
                    <p class="text-muted">All tasks have been completed or none have been added yet.</p>
                    <?php if (has_permission('tasks_create')): ?>
                    <button class="btn btn-primary rounded-pill mt-3 px-4" data-bs-toggle="modal" data-bs-target="#wpModal">
                        <i class="ri-add-line me-1"></i> Add First Task
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="row gx-4 gy-4">
                <?php foreach ($grouped as $projectName => $tasks): ?>
                <div class="col-xl-4 col-lg-6 col-md-6 project-card-col" data-project-name="<?= htmlspecialchars(strtolower($projectName)) ?>">
                    <div class="wp-card">
                        <div class="wp-proj-head" onclick="toggleProjectCollapse(this, event)">
                            <span class="wp-proj-chevron me-2"><i class="ri-arrow-down-s-line"></i></span>
                            <i class="ri-folder-3-line" style="font-size:20px;flex-shrink:0;"></i>
                            <h5 class="ms-1"><?= htmlspecialchars($projectName) ?></h5>
                            <span class="wp-proj-badge ms-2"><?= count($tasks) ?> task<?= count($tasks) !== 1 ? 's' : '' ?></span>
                            <?php if (has_permission('tasks_create')): ?>
                            <button class="wp-proj-add btn-open-add"
                                    data-project-id="<?= (int)$tasks[0]['project_id'] ?>"
                                    data-project-name="<?= htmlspecialchars($projectName) ?>">
                                <i class="ri-add-line"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                        <div class="wp-proj-body" style="padding: 8px 0;">
                            <?php foreach ($tasks as $t):
                                $stClass = match($t['assignment_status']) {
                                    'assigned'    => 'st-assigned',
                                    'in_progress' => 'st-progress',
                                    'completed'   => 'st-completed',
                                    default       => 'st-pending',
                                };
                                $statusLabel = match($t['assignment_status']) {
                                    'assigned'    => ['wps-assigned',  'Assigned'],
                                    'in_progress' => ['wps-progress',  'In Progress'],
                                    'completed'   => ['wps-completed', 'Completed'],
                                    default       => ['wps-pending',   'Pending'],
                                };
                                $isClient = ($t['source_type'] ?? 'manual') === 'client_request';
                            ?>
                            <div class="wp-task-row <?= $stClass ?> <?= $isClient ? 'src-client' : '' ?> <?= $t['status'] === 'inactive' ? 'opacity-50' : '' ?>">
                                <div style="min-width:0;flex:1;">
                                    <div class="wp-task-title"><?= htmlspecialchars($t['title']) ?></div>
                                    <?php if (!empty($t['description'])): ?>
                                    <div class="wp-task-desc" title="<?= htmlspecialchars($t['description']) ?>">
                                        <?= htmlspecialchars($t['description']) ?>
                                    </div>
                                    <?php endif; ?>
                                    <div style="display:flex;align-items:center;gap:8px;margin-top:5px;flex-wrap:wrap;">
                                        <span class="wp-status-pill <?= $statusLabel[0] ?>">
                                            <i class="<?= match($t['assignment_status']) { 'assigned' => 'ri-user-line', 'in_progress' => 'ri-loader-2-line', 'completed' => 'ri-checkbox-circle-line', default => 'ri-time-line', } ?>"></i>
                                            <?= $statusLabel[1] ?>
                                        </span>
                                        <span class="wp-source-badge <?= $isClient ? 'src-badge-client' : 'src-badge-admin' ?>">
                                            <i class="<?= $isClient ? 'ri-user-star-line' : 'ri-shield-user-line' ?>"></i>
                                            <?= $isClient ? 'Client' : 'Admin' ?>
                                        </span>
                                        <?php if (!empty($t['assigned_emp_name'])): ?>
                                        <span class="wp-emp-tag">
                                            <span class="wp-emp-avatar"><?= mb_strtoupper(mb_substr($t['assigned_emp_name'], 0, 1)) ?></span>
                                            <?= htmlspecialchars($t['assigned_emp_name']) ?>
                                        </span>
                                        <?php endif; ?>
                                        <?php if ($isClient && !empty($t['submitted_by'])): ?>
                                        <span style="font-size:13px;color:#0369a1;">
                                            <i class="ri-user-line me-1"></i><?= htmlspecialchars($t['submitted_by']) ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="wp-actions">
                                    <?php if (has_permission('tasks_create') && $t['assignment_status'] === 'pending'): ?>
                                    <button class="wp-btn-icon wp-btn-assign btn-assign-wp"
                                            data-id="<?= $t['id'] ?>"
                                            data-title="<?= htmlspecialchars($t['title'], ENT_QUOTES) ?>"
                                            title="Assign to Employee">
                                        <i class="ri-user-add-line"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php if (has_permission('tasks_create')): ?>
                                    <button class="wp-btn-icon wp-btn-edit btn-edit-wp"
                                            data-id="<?= $t['id'] ?>"
                                            data-project-id="<?= $t['project_id'] ?>"
                                            data-title="<?= htmlspecialchars($t['title'], ENT_QUOTES) ?>"
                                            data-description="<?= htmlspecialchars($t['description'] ?? '', ENT_QUOTES) ?>"
                                            data-status="<?= $t['status'] ?>"
                                            title="Edit">
                                        <i class="ri-edit-2-line"></i>
                                    </button>
                                    <button class="wp-btn-icon wp-btn-toggle btn-toggle-wp"
                                            data-id="<?= $t['id'] ?>"
                                            title="<?= $t['status'] === 'active' ? 'Deactivate' : 'Activate' ?>">
                                        <i class="<?= $t['status'] === 'active' ? 'ri-eye-off-line' : 'ri-eye-line' ?>"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php if (has_permission('tasks_fullaccess')): ?>
                                    <a href="<?= base_url('admin/work-pool/delete/'.$t['id']) ?>"
                                       class="wp-btn-icon wp-btn-delete"
                                       onclick="return confirm('Delete this Work Pool task?')"
                                       title="Delete">
                                        <i class="ri-delete-bin-line"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- ══ COMPLETED PANEL ════════════════════════════════════════════════ -->
    <div id="panel-completed" style="display:none;">
        <?php if (empty($completedGrouped)): ?>
            <div class="wp-card">
                <div class="wp-empty">
                    <i class="ri-checkbox-circle-line" style="color:#10b981;opacity:.5;"></i>
                    <p class="fw-bold mt-2">No Completed Tasks</p>
                    <p class="text-muted">Tasks will appear here once employees complete them.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="row gx-4 gy-4">
                <?php foreach ($completedGrouped as $projectName => $tasks): ?>
                <div class="col-xl-4 col-lg-6 col-md-6 project-card-col" data-project-name="<?= htmlspecialchars(strtolower($projectName)) ?>">
                    <div class="wp-card">
                        <div class="wp-proj-head" style="background:linear-gradient(135deg,#065f46,#10b981);" onclick="toggleProjectCollapse(this, event)">
                            <span class="wp-proj-chevron me-2"><i class="ri-arrow-down-s-line"></i></span>
                            <i class="ri-checkbox-circle-line" style="font-size:20px;flex-shrink:0;"></i>
                            <h5 class="ms-1"><?= htmlspecialchars($projectName) ?></h5>
                            <span class="wp-proj-badge ms-2"><?= count($tasks) ?> done</span>
                        </div>
                        <div class="wp-proj-body" style="padding:8px 0;">
                            <?php foreach ($tasks as $t):
                                $isClient = ($t['source_type'] ?? 'manual') === 'client_request';
                            ?>
                            <div class="wp-task-row st-completed <?= $isClient ? 'src-client' : '' ?>">
                                <div style="min-width:0;flex:1;">
                                    <div class="wp-task-title" style="text-decoration:line-through;color:#000;"><?= htmlspecialchars($t['title']) ?></div>
                                    <div style="display:flex;align-items:center;gap:8px;margin-top:5px;flex-wrap:wrap;">
                                        <span class="wp-status-pill wps-completed">
                                            <i class="ri-checkbox-circle-line"></i> Completed
                                        </span>
                                        <span class="wp-source-badge <?= $isClient ? 'src-badge-client' : 'src-badge-admin' ?>">
                                            <i class="<?= $isClient ? 'ri-user-star-line' : 'ri-shield-user-line' ?>"></i>
                                            <?= $isClient ? 'Client' : 'Admin' ?>
                                        </span>
                                        <?php if (!empty($t['assigned_emp_name'])): ?>
                                        <span class="wp-emp-tag">
                                            <span class="wp-emp-avatar" style="background:linear-gradient(135deg,#dcfce7,#a7f3d0);color:#059669;"><?= mb_strtoupper(mb_substr($t['assigned_emp_name'], 0, 1)) ?></span>
                                            <?= htmlspecialchars($t['assigned_emp_name']) ?>
                                        </span>
                                        <?php endif; ?>
                                        <?php if (!empty($t['completed_date'])): ?>
                                        <span style="font-size:13px;color:#94a3b8;">
                                            <i class="ri-calendar-check-line me-1"></i><?= date('M d, Y', strtotime($t['completed_date'])) ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if (has_permission('tasks_create')): ?>
                                <div class="wp-actions">
                                    <button class="wp-btn-icon wp-btn-reset btn-reset-wp"
                                            data-id="<?= $t['id'] ?>"
                                            title="Reset to Pending">
                                        <i class="ri-refresh-line"></i>
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div><!-- /wp-root -->

<!-- ══ Add / Edit Modal ══════════════════════════════════════════════════════ -->
<div class="modal fade" id="wpModal" tabindex="-1" aria-labelledby="wpModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="wpModalLabel">
                    <i class="ri-stack-line me-2"></i><span id="wp-modal-title-text">Add Work Pool Task</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="wpForm" novalidate>
                    <input type="hidden" id="wp-id" value="">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Project <span class="text-danger">*</span></label>
                        <select id="wp-project" name="project_id" class="form-select" required>
                            <option value="">— Select Project —</option>
                            <?php foreach ($projects as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Task Title <span class="text-danger">*</span></label>
                        <input type="text" id="wp-title" name="title" class="form-control"
                               placeholder="e.g. Design Landing Page" maxlength="255" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Description <span class="text-muted fw-normal">(optional)</span></label>
                        <textarea id="wp-description" name="description" class="form-control" rows="3"
                                  placeholder="Brief description of this task…" maxlength="1000"></textarea>
                    </div>
                    <div id="wp-status-wrap" class="mt-3 d-none">
                        <label class="form-label fw-semibold">Status</label>
                        <select id="wp-status" name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary rounded-pill px-4" id="wp-submit-btn">
                    <span id="wp-btn-label"><i class="ri-save-line me-1"></i>Save</span>
                    <span id="wp-btn-spinner" class="d-none spinner-border spinner-border-sm"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══ Assign Modal ══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="assignModal" tabindex="-1" aria-labelledby="assignModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="assignModalLabel">
                    <i class="ri-user-add-line me-2"></i>Assign Task to Employee
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="assign-wp-id" value="">
                <div class="mb-3">
                    <label class="form-label fw-semibold text-muted" style="font-size:13px;text-transform:uppercase;letter-spacing:.5px;">Task</label>
                    <div id="assign-task-name" class="fw-bold" style="font-size:16px;color:#0d1b2a;"></div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Select Employee <span class="text-danger">*</span></label>
                    <select id="assign-employee" name="employee_id" class="form-select" required>
                        <option value="">— Select Employee —</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['empName']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mt-3 p-3 rounded-3" style="background:#f0f9ff;border:1px solid #bae6fd;font-size:14.5px;color:#0369a1;">
                    <i class="ri-information-line me-1"></i>
                    This will mark the task as <strong>Assigned</strong>. Status changes to <strong>In Progress</strong> or <strong>Completed</strong> happen automatically as the employee updates their Kanban board.
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn rounded-pill px-4 fw-bold" id="assign-submit-btn"
                        style="background:#06b6d4;color:#fff;">
                    <span id="assign-btn-label"><i class="ri-user-add-line me-1"></i>Assign</span>
                    <span id="assign-btn-spinner" class="d-none spinner-border spinner-border-sm"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div id="wpToastContainer" style="position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;"></div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    'use strict';

    var BASE = '<?= base_url('admin/work-pool/') ?>';

    // ── Tab switching ─────────────────────────────────────────────────────────
    window.switchTab = function(tab) {
        document.getElementById('panel-active').style.display    = tab === 'active'    ? '' : 'none';
        document.getElementById('panel-completed').style.display = tab === 'completed' ? '' : 'none';
        document.getElementById('tab-active').classList.toggle('active',    tab === 'active');
        document.getElementById('tab-completed').classList.toggle('active', tab === 'completed');
        
        // Re-apply filters for the newly visible panel
        filterWorkPool();
    };

    // ── Collapsible project cards ──────────────────────────────────────────────
    window.toggleProjectCollapse = function(headerElement, event) {
        // Prevent collapse when clicking action buttons (like add task or edit/delete)
        if (event && (event.target.closest('.wp-proj-add') || event.target.closest('button') || event.target.closest('a') || event.target.closest('.wp-actions'))) {
            return;
        }
        var card = headerElement.closest('.wp-card');
        card.classList.toggle('collapsed');
        var body = card.querySelector('.wp-proj-body');
        if (body) {
            $(body).slideToggle(200);
        }
    };

    window.toggleAllProjects = function(expand) {
        var activePanel = document.getElementById('panel-active');
        var completedPanel = document.getElementById('panel-completed');
        var visiblePanel = (activePanel.style.display !== 'none') ? activePanel : completedPanel;

        visiblePanel.querySelectorAll('.wp-card').forEach(function(card) {
            var body = card.querySelector('.wp-proj-body');
            if (expand) {
                card.classList.remove('collapsed');
                if (body) $(body).slideDown(200);
            } else {
                card.classList.add('collapsed');
                if (body) $(body).slideUp(200);
            }
        });
    };

    // ── Live Filtering ──────────────────────────────────────────────────────────
    window.filterWorkPool = function() {
        var query = document.getElementById('wp-search-input').value.toLowerCase().trim();
        var sourceFilter = document.getElementById('wp-filter-source').value; // 'all', 'admin', 'client'

        var activePanel = document.getElementById('panel-active');
        var completedPanel = document.getElementById('panel-completed');
        
        [activePanel, completedPanel].forEach(function(panel) {
            if (!panel) return;
            var projectCols = panel.querySelectorAll('.project-card-col');
            var matchedProjectsCount = 0;

            projectCols.forEach(function(col) {
                var projectName = col.getAttribute('data-project-name') || '';
                var card = col.querySelector('.wp-card');
                var body = col.querySelector('.wp-proj-body');
                var rows = col.querySelectorAll('.wp-task-row');
                var matchedTasksCount = 0;

                rows.forEach(function(row) {
                    var title = row.querySelector('.wp-task-title').textContent.toLowerCase();
                    var descElement = row.querySelector('.wp-task-desc');
                    var desc = descElement ? descElement.textContent.toLowerCase() : '';
                    
                    var isClientTask = row.classList.contains('src-client');
                    
                    var matchesQuery = !query || 
                                       projectName.includes(query) || 
                                       title.includes(query) || 
                                       desc.includes(query);

                    var matchesSource = (sourceFilter === 'all') || 
                                        (sourceFilter === 'client' && isClientTask) || 
                                        (sourceFilter === 'admin' && !isClientTask);

                    if (matchesQuery && matchesSource) {
                        row.style.display = '';
                        matchedTasksCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });

                if (matchedTasksCount > 0) {
                    col.style.display = '';
                    matchedProjectsCount++;
                    if (query.length > 0 || sourceFilter !== 'all') {
                        card.classList.remove('collapsed');
                        if (body) $(body).show();
                    }
                } else {
                    col.style.display = 'none';
                }
            });

            var emptyState = panel.querySelector('.wp-empty-search-state');
            if (matchedProjectsCount === 0) {
                if (!emptyState) {
                    var rowContainer = panel.querySelector('.row.gx-4.gy-4');
                    if (rowContainer) {
                        emptyState = document.createElement('div');
                        emptyState.className = 'wp-empty-search-state col-12 text-center py-5';
                        emptyState.style.color = '#94a3b8';
                        emptyState.innerHTML = '<i class="ri-search-eye-line" style="font-size: calc(3rem + 2px); opacity: 0.5; display: block; margin-bottom: 12px;"></i><p class="fw-bold fs-5 mb-1">No matching projects or tasks</p><p class="text-muted small">Try adjusting your search keywords or filter settings</p>';
                        rowContainer.appendChild(emptyState);
                    }
                } else {
                    emptyState.style.display = '';
                }
            } else {
                if (emptyState) emptyState.style.display = 'none';
            }
        });
    };

    // ── Add/Edit Modal ────────────────────────────────────────────────────────
    var modalEl    = document.getElementById('wpModal');
    var modal      = new bootstrap.Modal(modalEl);
    var form       = document.getElementById('wpForm');
    var idInput    = document.getElementById('wp-id');
    var projSel    = document.getElementById('wp-project');
    var titleInp   = document.getElementById('wp-title');
    var descInp    = document.getElementById('wp-description');
    var statusSel  = document.getElementById('wp-status');
    var statusWrap = document.getElementById('wp-status-wrap');
    var submitBtn  = document.getElementById('wp-submit-btn');
    var btnLabel   = document.getElementById('wp-btn-label');
    var btnSpin    = document.getElementById('wp-btn-spinner');
    var titleText  = document.getElementById('wp-modal-title-text');

    function openAdd(projectId, projectName) {
        idInput.value = '';
        form.reset();
        $('#wp-project').val(projectId || '').trigger('change');
        statusWrap.classList.add('d-none');
        titleText.textContent = 'Add Work Pool Task';
        modal.show();
    }
    function openEdit(id, projectId, title, description, status) {
        idInput.value         = id;
        $('#wp-project').val(projectId).trigger('change');
        titleInp.value        = title;
        descInp.value         = description;
        statusSel.value       = status;
        statusWrap.classList.remove('d-none');
        titleText.textContent = 'Edit Work Pool Task';
        modal.show();
    }

    document.getElementById('btn-add-new').addEventListener('click', function () { openAdd('', ''); });
    document.querySelectorAll('.btn-open-add').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            openAdd(this.dataset.projectId, this.dataset.projectName);
        });
    });
    document.querySelectorAll('.btn-edit-wp').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openEdit(this.dataset.id, this.dataset.projectId, this.dataset.title, this.dataset.description, this.dataset.status);
        });
    });

    submitBtn.addEventListener('click', function () {
        form.classList.add('was-validated');
        if (!projSel.value || !titleInp.value.trim()) return;
        var id  = idInput.value;
        var url = id ? BASE + 'update/' + id : BASE + 'store';
        setLoading(submitBtn, btnLabel, btnSpin, true);
        fetch(url, {
            method : 'POST',
            body   : new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            setLoading(submitBtn, btnLabel, btnSpin, false);
            if (d.success) { modal.hide(); showToast('success', d.message); setTimeout(function () { location.reload(); }, 1200); }
            else { showToast('error', d.message); }
        })
        .catch(function () { setLoading(submitBtn, btnLabel, btnSpin, false); showToast('error', 'Network error.'); });
    });

    // ── Toggle status ─────────────────────────────────────────────────────────
    document.querySelectorAll('.btn-toggle-wp').forEach(function (btn) {
        btn.addEventListener('click', function () {
            fetch(BASE + 'toggle/' + this.dataset.id, {
                method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d.success) location.reload(); else showToast('error', d.message); });
        });
    });

    // ── Assign Modal ──────────────────────────────────────────────────────────
    var assignModal     = new bootstrap.Modal(document.getElementById('assignModal'));
    var assignWpId      = document.getElementById('assign-wp-id');
    var assignTaskName  = document.getElementById('assign-task-name');
    var assignEmpSel    = document.getElementById('assign-employee');
    var assignSubmitBtn = document.getElementById('assign-submit-btn');
    var assignBtnLabel  = document.getElementById('assign-btn-label');
    var assignBtnSpin   = document.getElementById('assign-btn-spinner');

    document.querySelectorAll('.btn-assign-wp').forEach(function (btn) {
        btn.addEventListener('click', function () {
            assignWpId.value        = this.dataset.id;
            assignTaskName.textContent = this.dataset.title;
            assignEmpSel.value      = '';
            assignModal.show();
        });
    });

    assignSubmitBtn.addEventListener('click', function () {
        var empId = assignEmpSel.value;
        if (!empId) { showToast('error', 'Please select an employee.'); return; }
        setLoading(assignSubmitBtn, assignBtnLabel, assignBtnSpin, true);
        var fd = new FormData();
        fd.append('employee_id', empId);
        fetch(BASE + 'assign/' + assignWpId.value, {
            method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            setLoading(assignSubmitBtn, assignBtnLabel, assignBtnSpin, false);
            if (d.success) { assignModal.hide(); showToast('success', d.message); setTimeout(function () { location.reload(); }, 1200); }
            else { showToast('error', d.message); }
        })
        .catch(function () { setLoading(assignSubmitBtn, assignBtnLabel, assignBtnSpin, false); showToast('error', 'Network error.'); });
    });

    // ── Reset Completed → Pending ─────────────────────────────────────────────
    document.querySelectorAll('.btn-reset-wp').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!confirm('Reset this completed task back to Pending?')) return;
            fetch(BASE + 'reset/' + this.dataset.id, {
                method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.success) { showToast('success', d.message); setTimeout(function () { location.reload(); }, 1200); }
                else { showToast('error', d.message); }
            });
        });
    });

    // ── Helpers ───────────────────────────────────────────────────────────────
    function setLoading(btn, lbl, spin, on) {
        btn.disabled = on;
        lbl.classList.toggle('d-none', on);
        spin.classList.toggle('d-none', !on);
    }

    function showToast(type, text) {
        var c = document.getElementById('wpToastContainer');
        var t = document.createElement('div');
        t.style.cssText = 'border-radius:12px;padding:14px 18px;font-size:15.5px;font-weight:500;box-shadow:0 4px 20px rgba(0,0,0,.12);display:flex;align-items:center;gap:10px;margin-bottom:8px;animation:fadeIn .3s ease;';
        t.style.background  = type === 'success' ? '#f0fdf4' : '#fef2f2';
        t.style.borderLeft  = '4px solid ' + (type === 'success' ? '#10b981' : '#ef4444');
        t.style.color       = type === 'success' ? '#065f46' : '#7f1d1d';
        t.innerHTML = (type === 'success' ? '<i class="ri-checkbox-circle-line" style="font-size:18px;"></i> ' : '<i class="ri-error-warning-line" style="font-size:18px;"></i> ') + text;
        c.appendChild(t);
        setTimeout(function () {
            t.style.transition = 'opacity .4s'; t.style.opacity = '0';
            setTimeout(function () { t.remove(); }, 450);
        }, 3200);
    }
})();
</script>
<script src="<?= base_url('assets/vendor/select2/js/select2.min.js') ?>"></script>
<script>
$(document).ready(function() {
    $('#wp-project').select2({
        dropdownParent: $('#wpModal'),
        placeholder: '— Select Project —',
        allowClear: true,
        width: '100%'
    });
});
</script>
<?= $this->endSection() ?>
