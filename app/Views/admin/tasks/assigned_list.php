<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<style>
    /* ── Employee Cards ── */
    .employee-card {
        transition: transform 0.25s ease, box-shadow 0.25s ease;
        border-radius: 16px !important;
        overflow: hidden;
        border: none !important;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06) !important;
    }
    .employee-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px rgba(0,0,0,0.11) !important;
    }
    .employee-card-header {
        background: #fff;
        border-bottom: 1px solid #f1f3f9 !important;
        padding: 1.1rem 1.25rem !important;
    }
    .emp-avatar-wrap {
        position: relative;
        flex-shrink: 0;
    }
    .emp-avatar-wrap img {
        width: 52px; height: 52px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #fff;
        box-shadow: 0 2px 10px rgba(17,17,17,0.18);
    }
    .emp-avatar-ring {
        position: absolute;
        inset: -3px;
        border-radius: 50%;
        border: 2px solid transparent;
    }
    .emp-avatar-ring.has-tasks { border-color: #3b82f6; }
    .emp-avatar-ring.no-tasks  { border-color: #d1d5db; }

    /* ── Task Items ── */
    .task-item {
        border-left: 3px solid transparent;
        transition: background-color 0.15s ease;
        border-bottom: 1px solid #f1f3f9 !important;
        padding: 0.85rem 1rem !important;
    }
    .task-item:last-child { border-bottom: none !important; }
    .task-item:hover { background-color: #f8f9ff; }
    .task-status-todo      { border-left-color: #06b6d4; }
    .task-status-progress  { border-left-color: #f59e0b; }
    .task-status-on_hold   { border-left-color: #ef4444; }
    .task-status-done      { border-left-color: #10b981; }
    .task-status-not_assigned { border-left-color: transparent; }

    .task-project-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f0f4ff;
        color:#1d4ed8;
        border: 1px solid #dbeafe;
        border-radius: 20px;
        padding: 2px 10px;
        font-size: 13px;
        font-weight: 600;
        letter-spacing: 0.2px;
        white-space: nowrap;
    }

    /* ── Status badges ── */
    .status-dot {
        width: 8px; height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border-radius: 20px;
        padding: 3px 10px;
        font-size: 13px;
        font-weight: 600;
        letter-spacing: 0.2px;
    }
    .status-todo     { background:#ecfeff; color:#0e7490; }
    .status-dot-todo { background:#06b6d4; }
    .status-progress     { background:#fffbeb; color:#b45309; }
    .status-dot-progress { background:#f59e0b; }
    .status-on_hold     { background:#fef2f2; color:#b91c1c; }
    .status-dot-on_hold { background:#ef4444; }
    .status-done     { background:#f0fdf4; color:#166534; }
    .status-dot-done { background:#10b981; }

    /* ── Workload bar ── */
    .workload-bar-wrap {
        background: #f1f3f9;
        border-radius: 99px;
        height: 4px;
        overflow: hidden;
        margin-top: 6px;
    }
    .workload-bar {
        height: 100%;
        border-radius: 99px;
        background: linear-gradient(90deg, #3b82f6, #3b82f6);
        transition: width 0.6s ease;
    }

    /* ── Empty state ── */
    .empty-tasks {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 2.5rem 1rem;
        gap: 8px;
    }
    .empty-tasks-icon {
        width: 48px; height: 48px;
        background: #f1f5f9;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 4px;
    }
    .empty-tasks-icon i { font-size: 24px; color: #94a3b8; }
    .empty-tasks span { color: #94a3b8; font-size: 15px; font-weight: 500; }

    /* ── Tabs ── */
    .nav-tabs .nav-link {
        border: none;
        color: #000;
        font-weight: 500;
        font-size: 15.5px;
        padding: .75rem 1.25rem;
        transition: all 0.2s ease;
        border-bottom: 2px solid transparent;
        border-radius: 0 !important;
    }
    .nav-tabs .nav-link:hover { color:#1d4ed8; border-color: transparent; background: #f8f9ff; }
    .nav-tabs .nav-link.active {
        color:#1d4ed8;
        border-color: transparent;
        border-bottom: 2px solid #2563eb;
        background: transparent;
        font-weight: 600;
    }

    /* ── Quick Add Task Button ── */
    .btn-quick-add {
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 0.2px;
        padding: 6px 14px;
        border-radius: 20px;
        background: var(--accent-grad);
        color: #fff;
        border: none;
        transition: opacity 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
        white-space: nowrap;
        box-shadow: 0 2px 8px rgba(17,17,17,0.28);
    }
    .btn-quick-add:hover {
        opacity: 0.9;
        transform: scale(1.04);
        color: #fff;
        box-shadow: 0 4px 14px rgba(17,17,17,0.4);
    }

    /* ── Modal ── */
    #quickAddModal .modal-content {
        border-radius: 16px;
        border: none;
        box-shadow: 0 20px 60px rgba(0,0,0,0.15);
    }
    #quickAddModal .modal-header {
        background: var(--accent-grad);
        border-radius: 16px 16px 0 0;
        padding: 1.25rem 1.5rem;
    }
    #quickAddModal .modal-header .modal-title { color: #fff; font-weight: 700; font-size: calc(1rem + 2px); }
    #quickAddModal .modal-header .btn-close { filter: brightness(0) invert(1); }
    #quickAddModal .modal-body  { padding: 1.5rem; }
    #quickAddModal .modal-footer { padding: 1rem 1.5rem; border-top: 1px solid #f0f0f0; }

    .employee-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 50px;
        padding: 5px 14px 5px 6px;
        font-size: 15px;
        font-weight: 600;
        color: #1d4ed8;
    }
    .employee-pill img {
        width: 28px; height: 28px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #fff;
        box-shadow: 0 1px 4px rgba(0,0,0,0.12);
    }

    /* ── Toast ── */
    #qaToastContainer {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
    }
    .qa-toast {
        border-radius: 10px;
        padding: 14px 18px;
        font-size: 16px;
        font-weight: 500;
        box-shadow: 0 4px 16px rgba(0,0,0,0.12);
        animation: slideInRight 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
    }
    .qa-toast.success { background: #ecfdf5; border-left: 4px solid #10b981; color: #065f46; }
    .qa-toast.error   { background: #fef2f2; border-left: 4px solid #ef4444; color: #7f1d1d; }
    @keyframes slideInRight {
        from { opacity:0; transform: translateX(30px); }
        to   { opacity:1; transform: translateX(0); }
    }
</style>

<div class="container-fluid mt-3">
    <!-- Page Title -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="page-title-box d-flex align-items-center justify-content-between">
                <div>
                    <h4 class="ds-page-title mb-1 fw-bold text-dark">Assigned Tasks Overview</h4>
                    <?php if (!($isDateFilter ?? false)): ?>
                        <p class="text-muted fs-14 mb-0">
                            <span class="ds-badge" style="background:#eff6ff;color:#1d4ed8;font-size:14px;font-weight:600;border-radius:6px;padding:4px 10px;">
                                <i class="ri-calendar-check-line me-1"></i>Today's Pending Tasks
                            </span>
                        </p>
                    <?php else: ?>
                        <p class="mb-0 d-flex align-items-center gap-2">
                            <span class="ds-badge" style="background:#fef3c7;color:#92400e;font-size:14px;font-weight:600;border-radius:6px;padding:4px 10px;">
                                <i class="ri-calendar-event-line me-1"></i>Filtered: <?= date('D, M d Y', strtotime($selectedDate)) ?>
                            </span>
                            <a href="<?= base_url('admin/assigned-tasks') ?>" style="font-size:14px;color:#1d4ed8;font-weight:600;text-decoration:none;">
                                <i class="ri-close-circle-line me-1"></i>Clear filter
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="page-title-right">
                    <form action="<?= base_url('admin/assigned-tasks') ?>" method="GET" class="d-flex align-items-center gap-2 bg-white rounded-pill px-3 py-2 shadow-sm border">
                        <i class="ri-calendar-line text-muted"></i>
                        <input type="date" name="date" class="form-control form-control-sm border-0 shadow-none bg-transparent"
                               value="<?= ($isDateFilter ?? false) ? esc($selectedDate) : '' ?>" max="<?= date('Y-m-d') ?>" style="min-width: 130px;" placeholder="Pick a date">
                        <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">View</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <?php if (empty($groupedTasks)): ?>
                <div class="ds-card shadow-sm border-0 rounded-4">
                    <div class="card-body text-center p-5">
                        <div class="avatar-lg mx-auto mb-4">
                            <div class="avatar-title bg-primary-subtle text-primary rounded-circle fs-24 shadow-sm">
                                <i class="ri-calendar-todo-line"></i>
                            </div>
                        </div>
                        <h4 class="fw-bold text-dark mb-2">No tasks assigned for this date</h4>
                        <p class="text-muted w-50 mx-auto">It looks like the team has a clear schedule. You can select another date or assign new tasks from the dashboard.</p>
                    </div>
                </div>
            <?php else: ?>

                <!-- Team Tabs -->
                <div class="bg-white rounded-3 shadow-sm border mb-4 p-1">
                    <ul class="nav nav-tabs nav-justified mb-0" role="tablist">
                        <?php $isFirstTab = true; ?>
                        <?php foreach ($groupedTasks as $teamName => $employees): ?>
                            <?php $safeTeamId = preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($teamName)); ?>
                            <li class="nav-item" role="presentation">
                                <a href="#team_<?= $safeTeamId ?>" data-bs-toggle="tab"
                                   aria-expanded="<?= $isFirstTab ? 'true' : 'false' ?>"
                                   class="nav-link <?= $isFirstTab ? 'active' : '' ?>">
                                    <?= htmlspecialchars($teamName) ?>
                                    <span class="ds-badge bg-primary-subtle text-primary rounded-pill ms-2 px-2 py-1 shadow-sm"><?= count($employees) ?></span>
                                </a>
                            </li>
                            <?php $isFirstTab = false; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Tab Panes -->
                <div class="tab-content">
                    <?php $isFirstPane = true; ?>
                    <?php foreach ($groupedTasks as $teamName => $employees): ?>
                        <?php $safeTeamId = preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($teamName)); ?>
                        <div class="tab-pane <?= $isFirstPane ? 'show active fade' : 'fade' ?>" id="team_<?= $safeTeamId ?>" role="tabpanel">

                            <div class="row gx-4 gy-4">
                                <?php foreach ($employees as $empId => $data): ?>
                                    <?php
                                        $taskCount   = count($data['tasks']);
                                        $hasRealTasks = $data['tasks'][0]['status'] !== 'not_assigned';
                                        $avatar = !empty($data['profile_image'])
                                            ? base_url($data['profile_image'])
                                            : base_url('assets/images/users/avatar-1.jpg');

                                        $statusColors = [
                                            'todo'         => 'info',
                                            'progress'     => 'warning',
                                            'on_hold'      => 'danger',
                                            'done'         => 'success',
                                            'not_assigned' => 'secondary'
                                        ];
                                    ?>

                                    <div class="col-xl-4 col-lg-6 col-md-6 pb-2">
                                        <div class="ds-card h-100 employee-card">

                                            <!-- Employee Header -->
                                            <div class="card-header employee-card-header d-flex align-items-center justify-content-between">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="emp-avatar-wrap">
                                                        <img src="<?= $avatar ?>" alt="Avatar">
                                                        <div class="emp-avatar-ring <?= $hasRealTasks ? 'has-tasks' : 'no-tasks' ?>"></div>
                                                    </div>
                                                    <div>
                                                        <h5 class="mb-0 fw-bold text-dark" style="font-size:16.5px; line-height:1.3;"><?= htmlspecialchars($data['first_name'] ?? $data['empName'] ?? 'Unknown') ?></h5>
                                                        <?php if (!$hasRealTasks): ?>
                                                            <span class="mt-1 d-inline-flex align-items-center gap-1" style="font-size:14px; color:#94a3b8; font-weight:500;">
                                                                <span style="width:7px;height:7px;border-radius:50%;background:#d1fae5;border:1.5px solid #6ee7b7;display:inline-block;"></span>
                                                                Available
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="mt-1 d-inline-flex align-items-center gap-1" style="font-size:14px; color:#1d4ed8; font-weight:600;">
                                                                <span style="width:7px;height:7px;border-radius:50%;background:#bfdbfe;border:1.5px solid #3b82f6;display:inline-block;"></span>
                                                                <?= $taskCount ?> Task<?= $taskCount > 1 ? 's' : '' ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <div class="d-flex align-items-center gap-2">
                                                    <button type="button"
                                                            class="btn btn-quick-add btn-open-quick-add"
                                                            data-emp-id="<?= (int)$empId ?>"
                                                            data-emp-name="<?= htmlspecialchars($data['empName']) ?>"
                                                            data-emp-avatar="<?= $avatar ?>"
                                                            data-date="<?= esc($selectedDate) ?>">
                                                        <i class="ri-add-line me-1"></i>Add Task
                                                    </button>

                                                    <?php if ($hasRealTasks): ?>
                                                    <div class="dropdown">
                                                        <a href="#" class="dropdown-toggle arrow-none card-drop" data-bs-toggle="dropdown" aria-expanded="false">
                                                            <i class="ri-more-2-fill fs-18 text-muted"></i>
                                                        </a>
                                                        <div class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                                                            <a href="<?= base_url('admin/tasks?employee_id='.$empId.'&date='.$selectedDate) ?>" class="dropdown-item">
                                                                <i class="ri-eye-line me-2 text-primary"></i> View Details
                                                            </a>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Task List -->
                                            <div class="card-body p-0" style="background:#fafbff;">
                                                <div class="list-group list-group-flush" style="max-height: 300px; overflow-y: auto;">
                                                    <?php foreach ($data['tasks'] as $task): ?>
                                                        <?php
                                                            $statusLabel = ucfirst(str_replace('_', ' ', $task['status']));
                                                            $statusBorderClass = 'task-status-' . $task['status'];
                                                            $statusClass = 'status-' . $task['status'];
                                                            $dotClass    = 'status-dot-' . $task['status'];
                                                        ?>
                                                        <div class="list-group-item border-0 task-item <?= $statusBorderClass ?>">
                                                            <?php if ($task['status'] === 'not_assigned'): ?>
                                                                <div class="empty-tasks">
                                                                    <div class="empty-tasks-icon">
                                                                        <i class="ri-clipboard-line"></i>
                                                                    </div>
                                                                    <span>No Tasks Assigned</span>
                                                                </div>
                                                            <?php else: ?>
                                                                <?php
                                                                    $today      = date('Y-m-d');
                                                                    $taskDate   = $task['task_date'] ?? $today;
                                                                    $isOverdue  = (!($isDateFilter ?? false)) && $taskDate < $today;
                                                                ?>
                                                                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                                                    <span class="status-badge <?= $statusClass ?>">
                                                                        <span class="status-dot <?= $dotClass ?>"></span>
                                                                        <?= $statusLabel ?>
                                                                    </span>
                                                                    <span class="task-project-tag">
                                                                        <i class="ri-folder-3-line" style="font-size:12px;"></i>
                                                                        <?= htmlspecialchars($task['project_name']) ?>
                                                                    </span>
                                                                </div>
                                                                <?php if ($isOverdue): ?>
                                                                    <span style="display:inline-flex;align-items:center;gap:4px;background:#fef2f2;color:#dc2626;border-radius:6px;padding:2px 8px;font-size:12.5px;font-weight:700;margin-bottom:5px;">
                                                                        <i class="ri-time-line"></i> Overdue · <?= date('M d', strtotime($taskDate)) ?>
                                                                    </span>
                                                                <?php endif; ?>
                                                                <h6 class="text-dark fw-semibold mb-1" style="font-size:15.5px;"><?= htmlspecialchars($task['title']) ?></h6>
                                                                <?php if (!empty($task['description'])): ?>
                                                                    <p class="mb-0 text-truncate" style="font-size:14px; color:#94a3b8;" title="<?= htmlspecialchars($task['description']) ?>">
                                                                        <?= htmlspecialchars($task['description']) ?>
                                                                    </p>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <!-- /Team Grid -->

                        </div>
                        <?php $isFirstPane = false; ?>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ════════════════════════════════════════════════
     Quick Add Task Modal (Work Pool + Date Range)
════════════════════════════════════════════════ -->
<div class="modal fade" id="quickAddModal" tabindex="-1" aria-labelledby="quickAddModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 560px;">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="quickAddModalLabel">
                    <i class="ri-task-line me-2"></i>Quick Assign Task
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <!-- Employee pill -->
                <div class="mb-3 d-flex align-items-center gap-2">
                    <span class="text-muted fw-medium" style="font-size:15px;">Assigning to:</span>
                    <span class="employee-pill" id="qa-employee-pill">
                        <img id="qa-emp-avatar" src="" alt="">
                        <span id="qa-emp-name">—</span>
                    </span>
                </div>

                <form id="quickAddForm" novalidate>
                    <input type="hidden" id="qa-employee-id" name="employee_id">

                    <!-- Project + Priority row -->
                    <div class="row g-3 mb-3">
                        <div class="col-7">
                            <label class="form-label fw-semibold">Project <span class="text-danger">*</span></label>
                            <div class="qa-searchable-wrap" id="qa-project-wrap">
                                <div class="qa-sd-trigger form-select" id="qa-project-trigger" tabindex="0">
                                    <span class="qa-sd-display text-muted">— Select Project —</span>
                                    <i class="ri-arrow-down-s-line qa-sd-arrow"></i>
                                </div>
                                <div class="qa-sd-dropdown" id="qa-project-dropdown">
                                    <div class="qa-sd-search-wrap">
                                        <i class="ri-search-line"></i>
                                        <input type="text" class="qa-sd-search" id="qa-project-search" placeholder="Search project…" autocomplete="off">
                                    </div>
                                    <div class="qa-sd-list" id="qa-project-list">
                                        <div class="qa-sd-item" data-value="">— Select Project —</div>
                                        <?php foreach ($projects as $project): ?>
                                            <div class="qa-sd-item" data-value="<?= (int)$project['id'] ?>">
                                                <?= htmlspecialchars($project['name']) ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <input type="hidden" id="qa-project" name="project_id" required>
                            </div>
                            <div class="invalid-feedback" id="qa-project-error">Please select a project.</div>
                        </div>
                        <div class="col-5">
                            <label class="form-label fw-semibold">Priority</label>
                            <select id="qa-priority" name="priority" class="form-select">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                    </div>

                    <!-- Task source toggle -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold d-block">Task Source</label>
                        <div class="d-flex gap-2">
                            <button type="button" class="qa-type-btn active" id="qa-btn-pool" onclick="qaSetType('pool')">
                                <i class="ri-stack-line"></i> Work Pool
                            </button>
                            <button type="button" class="qa-type-btn" id="qa-btn-custom" onclick="qaSetType('custom')">
                                <i class="ri-edit-2-line"></i> Custom
                            </button>
                        </div>
                    </div>

                    <!-- Work Pool task list -->
                    <div id="qa-pool-section" class="mb-3">
                        <div id="qa-wp-select-bar" class="d-none" style="display:flex;align-items:center;justify-content:space-between;padding:5px 12px;background:#f1f5f9;border-radius:8px 8px 0 0;border:1.5px solid #e2e8f0;border-bottom:none;font-size:14px;font-weight:600;color:#000;">
                            <span id="qa-wp-count">0 selected</span>
                            <button type="button" class="btn btn-link btn-sm p-0 text-primary fw-semibold" id="qa-btn-select-all" style="font-size:14px;">Select All</button>
                        </div>
                        <div id="qa-wp-list" style="border:1.5px solid #e2e8f0;border-radius:8px;background:#fafbff;max-height:200px;overflow-y:auto;">
                            <div id="qa-wp-placeholder" style="text-align:center;padding:1.5rem;color:#94a3b8;font-size:15px;">
                                <i class="ri-folder-open-line d-block mb-1" style="font-size:calc(1.5rem + 2px);"></i>
                                Select a project above to load Work Pool tasks
                            </div>
                        </div>
                    </div>

                    <!-- Custom task fields -->
                    <div id="qa-custom-section" class="d-none mb-3">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Task Title <span class="text-danger">*</span></label>
                            <input type="text" id="qa-title" name="title" class="form-control"
                                   placeholder="e.g. Design landing page" maxlength="255">
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Description <span class="text-muted fw-normal" style="font-size:13px;">(optional)</span></label>
                            <textarea id="qa-description" name="description" class="form-control" rows="2"
                                      placeholder="Add notes…" maxlength="1000"></textarea>
                        </div>
                    </div>

                    <!-- Date range -->
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                            <input type="date" id="qa-date" name="task_date" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold d-flex align-items-center gap-1">
                                End Date
                                <span class="text-muted fw-normal" style="font-size:13px;">(optional)</span>
                            </label>
                            <input type="date" id="qa-end-date" name="end_date" class="form-control">
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="qa-multiday">
                                <label class="form-check-label" for="qa-multiday" style="font-size:14px;color:#000;">Multi-day task</label>
                            </div>
                        </div>
                    </div>

                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary rounded-pill px-4" id="qa-submit-btn">
                    <span id="qa-btn-label"><i class="ri-send-plane-line me-1"></i>Assign Task</span>
                    <span id="qa-btn-spinner" class="d-none spinner-border spinner-border-sm"></span>
                </button>
            </div>

        </div>
    </div>
</div>

<!-- Toast Container -->
<div id="qaToastContainer"></div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<style>
/* ── Searchable Dropdown ── */
.qa-searchable-wrap { position: relative; }
.qa-sd-trigger {
    cursor: pointer; user-select: none; display: flex; align-items: center;
    justify-content: space-between; padding: .375rem .75rem; background: #fff;
    border: 1px solid #dee2e6; border-radius: .375rem; min-height: 38px;
    transition: border-color .15s, box-shadow .15s;
}
.qa-sd-trigger:focus, .qa-sd-trigger.open {
    border-color: #86b7fe; box-shadow: 0 0 0 .25rem rgba(13,110,253,.25); outline: none;
}
.qa-sd-arrow { transition: transform .2s; font-size: 18px; color: #6c757d; }
.qa-sd-trigger.open .qa-sd-arrow { transform: rotate(180deg); }
.qa-sd-display { flex: 1; font-size: calc(.875rem + 2px); overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
.qa-sd-dropdown {
    display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0;
    background: #fff; border: 1px solid #dee2e6; border-radius: .5rem;
    box-shadow: 0 8px 24px rgba(0,0,0,.12); z-index: 9999; overflow: hidden;
}
.qa-sd-dropdown.open { display: block; }
.qa-sd-search-wrap { display: flex; align-items: center; gap: 8px; padding: 8px 12px; border-bottom: 1px solid #f0f0f0; background: #f8f9fa; }
.qa-sd-search-wrap i { color: #6c757d; font-size: 16px; flex-shrink: 0; }
.qa-sd-search { border: none; background: transparent; outline: none; width: 100%; font-size: calc(.875rem + 2px); }
.qa-sd-list { max-height: 200px; overflow-y: auto; }
.qa-sd-item { padding: 9px 14px; font-size: calc(.875rem + 2px); cursor: pointer; transition: background .12s; }
.qa-sd-item:hover { background: #f0f4ff; }
.qa-sd-item.selected { background: #e8f0fe; color: #1a56db; font-weight: 600; }
.qa-sd-item.hidden { display: none; }
.qa-sd-no-results { padding: 10px 14px; color: #6c757d; font-size: calc(.8rem + 2px); font-style: italic; display: none; }
#qa-project:invalid + .invalid-feedback { display: none; }
.was-validated .qa-searchable-wrap.invalid .invalid-feedback { display: block; }
.was-validated .qa-searchable-wrap.invalid .qa-sd-trigger { border-color: #dc3545; }

/* Task type toggle buttons */
.qa-type-btn {
    flex: 1; padding: 7px 14px; border-radius: 8px; border: 1.5px solid #e2e8f0;
    background: #f8fafc; color: #000; font-size: 15px; font-weight: 600;
    cursor: pointer; transition: all .2s;
}
.qa-type-btn.active { border-color: #3b82f6; background: #eff6ff; color:#1d4ed8; }
.qa-type-btn i { margin-right: 4px; }

/* Work pool items in modal */
.qa-wp-item {
    display: flex; align-items: flex-start; gap: 10px;
    padding: 9px 12px; border-bottom: 1px solid #f1f3f9;
    cursor: pointer; transition: background .12s;
}
.qa-wp-item:last-child { border-bottom: none; }
.qa-wp-item:hover { background: #f0f4ff; }
.qa-wp-item input[type=checkbox] { margin-top: 2px; accent-color: #3b82f6; flex-shrink: 0; }
.qa-wp-item label { cursor: pointer; margin: 0; font-size: 15px; }
.qa-wp-item label strong { display: block; font-weight: 600; color: #1e293b; }
.qa-wp-item label span  { font-size: 13.5px; color: #94a3b8; }
</style>

<script>
(function () {
    'use strict';

    var TAB_KEY   = 'qa_active_tab';
    var qaType    = 'pool';
    var wpCache   = {};
    var wpSelected = new Set();

    /* ── Tab persistence ─────────────────────────────────────────────────── */
    var savedTab = sessionStorage.getItem(TAB_KEY);
    if (savedTab) {
        var tabLink = document.querySelector('a[href="' + savedTab + '"][data-bs-toggle="tab"]');
        if (tabLink) { new bootstrap.Tab(tabLink).show(); }
        sessionStorage.removeItem(TAB_KEY);
    }
    document.querySelectorAll('a[data-bs-toggle="tab"]').forEach(function (el) {
        el.addEventListener('shown.bs.tab', function (e) {
            sessionStorage.setItem(TAB_KEY, e.target.getAttribute('href'));
        });
    });

    /* ── Searchable project dropdown ─────────────────────────────────────── */
    var trigger   = document.getElementById('qa-project-trigger');
    var dropdown  = document.getElementById('qa-project-dropdown');
    var searchInp = document.getElementById('qa-project-search');
    var list      = document.getElementById('qa-project-list');
    var hiddenInp = document.getElementById('qa-project');
    var wrap      = document.getElementById('qa-project-wrap');

    var noResults = document.createElement('div');
    noResults.className = 'qa-sd-no-results';
    noResults.textContent = 'No projects found.';
    list.appendChild(noResults);

    function openDropdown() {
        trigger.classList.add('open'); dropdown.classList.add('open');
        searchInp.value = ''; filterItems('');
        setTimeout(function () { searchInp.focus(); }, 50);
    }
    function closeDropdown() {
        trigger.classList.remove('open'); dropdown.classList.remove('open');
    }
    function selectItem(item) {
        var val = item.dataset.value;
        hiddenInp.value = val;
        trigger.querySelector('.qa-sd-display').textContent = item.textContent.trim();
        trigger.querySelector('.qa-sd-display').classList.toggle('text-muted', !val);
        list.querySelectorAll('.qa-sd-item').forEach(function (i) { i.classList.remove('selected'); });
        if (val) { item.classList.add('selected'); loadWorkPool(val); }
        else { resetWpList(); }
        wrap.classList.remove('invalid');
        closeDropdown();
    }
    function filterItems(q) {
        q = q.toLowerCase().trim(); var any = false;
        list.querySelectorAll('.qa-sd-item').forEach(function (i) {
            var m = i.textContent.toLowerCase().includes(q);
            i.classList.toggle('hidden', !m); if (m) any = true;
        });
        noResults.style.display = any ? 'none' : 'block';
    }

    trigger.addEventListener('click', function () {
        dropdown.classList.contains('open') ? closeDropdown() : openDropdown();
    });
    trigger.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openDropdown(); }
        if (e.key === 'Escape') closeDropdown();
    });
    searchInp.addEventListener('input', function () { filterItems(this.value); });
    searchInp.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDropdown(); });
    list.addEventListener('click', function (e) {
        var item = e.target.closest('.qa-sd-item');
        if (item) selectItem(item);
    });
    document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target)) closeDropdown();
    });

    function resetSearchableDropdown() {
        hiddenInp.value = '';
        trigger.querySelector('.qa-sd-display').textContent = '— Select Project —';
        trigger.querySelector('.qa-sd-display').classList.add('text-muted');
        list.querySelectorAll('.qa-sd-item').forEach(function (i) { i.classList.remove('selected', 'hidden'); });
        noResults.style.display = 'none';
        wrap.classList.remove('invalid');
        closeDropdown();
        resetWpList();
    }

    /* ── Task-type toggle ────────────────────────────────────────────────── */
    window.qaSetType = function (type) {
        qaType = type;
        document.getElementById('qa-btn-pool').classList.toggle('active', type === 'pool');
        document.getElementById('qa-btn-custom').classList.toggle('active', type === 'custom');
        document.getElementById('qa-pool-section').classList.toggle('d-none', type !== 'pool');
        document.getElementById('qa-custom-section').classList.toggle('d-none', type !== 'custom');
    };

    /* ── Work Pool loader ────────────────────────────────────────────────── */
    function loadWorkPool(pid) {
        if (!pid) { resetWpList(); return; }
        if (wpCache[pid]) { renderWpList(wpCache[pid]); return; }

        document.getElementById('qa-wp-list').innerHTML =
            '<div style="text-align:center;padding:1.5rem;color:#94a3b8;">' +
            '<div class="spinner-border spinner-border-sm text-primary me-2"></div>Loading…</div>';
        document.getElementById('qa-wp-select-bar').classList.add('d-none');

        fetch('<?= base_url('admin/work-pool/project/') ?>' + pid, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (d) { wpCache[pid] = d.tasks || []; renderWpList(wpCache[pid]); })
        .catch(function () {
            document.getElementById('qa-wp-list').innerHTML =
                '<div style="text-align:center;padding:1.5rem;color:#ef4444;font-size:15px;">Failed to load tasks.</div>';
        });
    }

    function renderWpList(tasks) {
        wpSelected.clear();
        var bar  = document.getElementById('qa-wp-select-bar');
        var list = document.getElementById('qa-wp-list');

        if (!tasks.length) {
            bar.classList.add('d-none');
            list.innerHTML = '<div style="text-align:center;padding:1.5rem;color:#94a3b8;font-size:15px;">' +
                '<i class="ri-inbox-line d-block mb-1" style="font-size:calc(1.5rem + 2px);"></i>No active Work Pool tasks for this project.</div>';
            return;
        }

        bar.classList.remove('d-none');
        var html = '';
        tasks.forEach(function (t) {
            html += '<div class="qa-wp-item" onclick="qaToggleWp(' + t.id + ')">' +
                '<input type="checkbox" id="qawp_' + t.id + '" value="' + t.id + '"' +
                ' onclick="event.stopPropagation();qaToggleWp(' + t.id + ',this.checked)">' +
                '<label for="qawp_' + t.id + '" onclick="event.stopPropagation();">' +
                    '<strong>' + escHtml(t.title) + '</strong>' +
                    (t.description ? '<span>' + escHtml(t.description) + '</span>' : '') +
                '</label></div>';
        });
        list.innerHTML = html;
        updateWpCount();
    }

    function resetWpList() {
        wpSelected.clear();
        document.getElementById('qa-wp-select-bar').classList.add('d-none');
        document.getElementById('qa-wp-list').innerHTML =
            '<div id="qa-wp-placeholder" style="text-align:center;padding:1.5rem;color:#94a3b8;font-size:15px;">' +
            '<i class="ri-folder-open-line d-block mb-1" style="font-size:calc(1.5rem + 2px);"></i>' +
            'Select a project above to load Work Pool tasks</div>';
    }

    window.qaToggleWp = function (id, forced) {
        var cb = document.getElementById('qawp_' + id);
        if (!cb) return;
        var on = (forced !== undefined) ? forced : !cb.checked;
        cb.checked = on;
        var row = cb.closest('.qa-wp-item');
        if (on) { wpSelected.add(id); if (row) row.style.background = '#eff6ff'; }
        else    { wpSelected.delete(id); if (row) row.style.background = ''; }
        updateWpCount();
    };

    document.getElementById('qa-btn-select-all').addEventListener('click', function () {
        var all = document.querySelectorAll('#qa-wp-list input[type=checkbox]');
        var selectAll = wpSelected.size < all.length;
        all.forEach(function (cb) {
            cb.checked = selectAll;
            var id = parseInt(cb.value);
            var row = cb.closest('.qa-wp-item');
            if (selectAll) { wpSelected.add(id); if (row) row.style.background = '#eff6ff'; }
            else            { wpSelected.delete(id); if (row) row.style.background = ''; }
        });
        updateWpCount();
    });

    function updateWpCount() {
        var n = wpSelected.size;
        var all = document.querySelectorAll('#qa-wp-list input[type=checkbox]').length;
        document.getElementById('qa-wp-count').textContent = n + ' selected';
        document.getElementById('qa-btn-select-all').textContent =
            (n === all && n > 0) ? 'Deselect All' : 'Select All';
    }

    /* ── Multi-day toggle ────────────────────────────────────────────────── */
    var endDateInput = document.getElementById('qa-end-date');
    endDateInput.style.display = 'none';
    document.getElementById('qa-multiday').addEventListener('change', function () {
        endDateInput.style.display = this.checked ? '' : 'none';
        if (!this.checked) endDateInput.value = '';
    });
    document.getElementById('qa-date').addEventListener('change', function () {
        endDateInput.min = this.value;
        if (endDateInput.value && endDateInput.value < this.value) endDateInput.value = this.value;
    });

    /* ── Modal ───────────────────────────────────────────────────────────── */
    var modalEl       = document.getElementById('quickAddModal');
    var quickAddModal = new bootstrap.Modal(modalEl);
    var form          = document.getElementById('quickAddForm');
    var submitBtn     = document.getElementById('qa-submit-btn');
    var btnLabel      = document.getElementById('qa-btn-label');
    var btnSpinner    = document.getElementById('qa-btn-spinner');

    document.querySelectorAll('.btn-open-quick-add').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.reset();
            form.classList.remove('was-validated');
            resetSearchableDropdown();
            qaSetType('pool');
            document.getElementById('qa-multiday').checked = false;
            endDateInput.style.display = 'none';

            document.getElementById('qa-employee-id').value    = this.dataset.empId;
            document.getElementById('qa-emp-name').textContent = this.dataset.empName;
            document.getElementById('qa-emp-avatar').src       = this.dataset.empAvatar;
            document.getElementById('qa-date').value           = this.dataset.date;

            quickAddModal.show();
        });
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        resetSearchableDropdown();
        form.classList.remove('was-validated');
    });

    /* ── AJAX submit ─────────────────────────────────────────────────────── */
    submitBtn.addEventListener('click', function () {
        form.classList.add('was-validated');
        var project = hiddenInp.value;
        var empId   = document.getElementById('qa-employee-id').value;
        var date    = document.getElementById('qa-date').value;

        if (!project) { wrap.classList.add('invalid'); }
        else           { wrap.classList.remove('invalid'); }

        if (!project || !empId || !date) { return; }

        // Validate based on task type
        if (qaType === 'pool' && wpSelected.size === 0) {
            showToast('error', '<i class="ri-error-warning-line me-2"></i>Select at least one Work Pool task, or switch to Custom.');
            return;
        }
        if (qaType === 'custom' && !document.getElementById('qa-title').value.trim()) {
            return;
        }

        setLoading(true);

        var formData = new FormData(form);
        formData.set('project_id',  project);
        formData.set('employee_id', empId);
        formData.set('task_date',   date);

        var endDate = document.getElementById('qa-end-date').value;
        if (endDate) formData.set('end_date', endDate);

        // Pass selected work pool IDs as JSON string
        if (qaType === 'pool') {
            formData.set('work_pool_ids', JSON.stringify(Array.from(wpSelected)));
        }

        var csrfInput = document.querySelector('input[name^="csrf_"]');
        if (csrfInput) formData.set(csrfInput.name, csrfInput.value);

        fetch('<?= base_url('admin/tasks/quick-store') ?>', {
            method : 'POST',
            body   : formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            setLoading(false);
            if (d.success) {
                var activeTab = document.querySelector('a[data-bs-toggle="tab"].active');
                if (activeTab) sessionStorage.setItem(TAB_KEY, activeTab.getAttribute('href'));
                quickAddModal.hide();
                showToast('success', '<i class="ri-checkbox-circle-line me-2"></i>' + d.message);
                setTimeout(function () { location.reload(); }, 1400);
            } else {
                showToast('error', '<i class="ri-error-warning-line me-2"></i>' + (d.message || 'Something went wrong.'));
            }
        })
        .catch(function () {
            setLoading(false);
            showToast('error', '<i class="ri-error-warning-line me-2"></i>Network error. Please try again.');
        });
    });

    function setLoading(on) {
        submitBtn.disabled = on;
        btnLabel.classList.toggle('d-none', on);
        btnSpinner.classList.toggle('d-none', !on);
    }

    function showToast(type, html) {
        var c = document.getElementById('qaToastContainer');
        var t = document.createElement('div');
        t.className = 'qa-toast ' + type;
        t.innerHTML = html;
        c.appendChild(t);
        setTimeout(function () {
            t.style.transition = 'opacity .4s'; t.style.opacity = '0';
            setTimeout(function () { t.remove(); }, 450);
        }, 3500);
    }

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})();
</script>
<?= $this->endSection() ?>
