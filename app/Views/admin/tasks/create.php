<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<link href="<?= base_url('assets/vendor/select2/css/select2.min.css') ?>" rel="stylesheet">
<style>
/* Select2 overrides */
.select2-container .select2-selection--single { height: 38px; border: 1px solid #ced4da; border-radius: 8px; }
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; padding-left: 12px; color: #1e293b; font-size: 15.5px; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }
.select2-container--default .select2-selection--multiple { border: 1px solid #ced4da; border-radius: 8px; min-height: 38px; padding: 3px 6px; }
.select2-container--default .select2-selection--multiple .select2-selection__choice { background: #eff6ff; border: 1px solid #bfdbfe; color:#1d4ed8; border-radius: 20px; padding: 0 10px; font-size: 14px; font-weight: 600; }
.select2-container--default .select2-selection--multiple .select2-selection__choice__remove { color:#1d4ed8; margin-right: 4px; }
.select2-dropdown { border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 8px 24px rgba(0,0,0,.1); }
.select2-container--default .select2-search--dropdown .select2-search__field { border-radius: 6px; border: 1px solid #e2e8f0; padding: 6px 10px; font-size: calc(.88rem + 2px); }
.select2-container--default .select2-results__option--highlighted { background: #3b82f6; }
</style>
<style>
/* ── Page layout ── */
.assign-wrap { max-width: 1040px; margin: 0 auto; }

/* ── Step bar ── */
.step-bar {
    display: flex;
    align-items: center;
    gap: 0;
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    padding: 0;
    overflow: hidden;
    margin-bottom: 28px;
}
.step-item {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
    position: relative;
    cursor: default;
    transition: background .2s;
}
.step-item:not(:last-child)::after {
    content: '';
    position: absolute;
    right: 0; top: 50%;
    transform: translateY(-50%);
    height: 60%;
    width: 1px;
    background: #e2e8f0;
}
.step-num {
    width: 32px; height: 32px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 15px; font-weight: 700;
    flex-shrink: 0;
    transition: all .2s;
}
.step-item.active .step-num   { background: #2563eb; color: #fff; box-shadow: 0 2px 8px rgba(37, 99, 235,.35); }
.step-item.done   .step-num   { background: #10b981; color: #fff; }
.step-item.pending .step-num  { background: #f1f5f9; color: #94a3b8; }
.step-label { line-height: 1.2; }
.step-label strong { display: block; font-size: 15.5px; font-weight: 700; color: #1e293b; }
.step-label span   { font-size: 13.5px; color: #94a3b8; }
.step-item.active .step-label strong { color:#1d4ed8; }

/* ── Two-column layout ── */
.assign-grid { display: grid; grid-template-columns: 1fr 300px; gap: 20px; align-items: start; }
@media (max-width: 900px) { .assign-grid { grid-template-columns: 1fr; } }

/* ── Main form card ── */
.form-card {
    background: #fff;
    border-radius: 16px;
    border: none;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    overflow: hidden;
}
.form-section {
    padding: 24px 28px;
    border-bottom: 1px solid #f1f3f9;
}
.form-section:last-child { border-bottom: none; }
.section-title {
    display: flex; align-items: center; gap: 10px;
    margin-bottom: 18px;
}
.section-title .s-icon {
    width: 34px; height: 34px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}
.section-title h6 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
    line-height: 1.2;
}
.section-title p { margin: 0; font-size: 14px; color: #94a3b8; }

/* ── Source toggle ── */
.source-toggle { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.source-btn {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 16px;
    border-radius: 12px;
    border: 2px solid #e2e8f0;
    background: #f8fafc;
    cursor: pointer;
    transition: all .2s;
    text-align: left;
}
.source-btn:hover { border-color: #bfdbfe; background: #f0f9ff; }
.source-btn.active {
    border-color: #3b82f6;
    background: linear-gradient(135deg, #eff6ff, #eff6ff);
    box-shadow: 0 2px 12px rgba(17,17,17,.15);
}
.source-btn .s-ico {
    width: 40px; height: 40px;
    border-radius: 10px;
    background: #f1f5f9;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    color: #94a3b8;
    flex-shrink: 0;
    transition: all .2s;
}
.source-btn.active .s-ico { background: #3b82f6; color: #fff; }
.source-btn .s-text strong { display: block; font-size: 15.5px; font-weight: 700; color: #1e293b; }
.source-btn .s-text span   { font-size: 13.5px; color: #94a3b8; line-height: 1.3; }
.source-btn.active .s-text strong { color:#1d4ed8; }

/* ── Work pool list ── */
.wp-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 8px 14px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-bottom: none;
    border-radius: 10px 10px 0 0;
    font-size: 14px; font-weight: 600; color: #000;
}
.wp-list {
    border: 1.5px solid #e2e8f0;
    border-radius: 0 0 10px 10px;
    max-height: 260px; overflow-y: auto;
    background: #fff;
}
.wp-has-header .wp-list { border-radius: 0 0 10px 10px; }
.wp-item-row {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 11px 14px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background .12s;
}
.wp-item-row:last-child { border-bottom: none; }
.wp-item-row:hover { background: #f0f9ff; }
.wp-item-row.checked { background: #eff6ff; }
.wp-item-row input[type=checkbox] {
    margin-top: 2px; accent-color: #3b82f6;
    width: 16px; height: 16px; flex-shrink: 0; cursor: pointer;
}
.wp-item-row .wi-title { font-size: 15.5px; font-weight: 600; color: #1e293b; line-height: 1.3; }
.wp-item-row .wi-desc  { font-size: 13.5px; color: #94a3b8; margin-top: 1px; }
.wp-empty-state {
    text-align: center; padding: 2.5rem 1rem;
    color: #cbd5e1;
}
.wp-empty-state i { font-size: calc(2.2rem + 2px); display: block; margin-bottom: 8px; }
.wp-empty-state span { font-size: 15px; }

/* ── Priority pills ── */
.priority-group { display: flex; gap: 8px; }
.priority-pill {
    flex: 1; padding: 9px 12px;
    border-radius: 10px; border: 1.5px solid #e2e8f0;
    background: #f8fafc; cursor: pointer;
    text-align: center; font-size: 14.5px; font-weight: 600;
    color: #000; transition: all .2s;
}
.priority-pill:hover { border-color: #bfdbfe; }
.priority-pill.active-low    { border-color: #10b981; background: #f0fdf4; color: #166534; }
.priority-pill.active-medium { border-color: #f59e0b; background: #fffbeb; color: #92400e; }
.priority-pill.active-high   { border-color: #ef4444; background: #fef2f2; color: #991b1b; }
input[name=priority] { display: none; }

/* ── Date inputs ── */
.date-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.date-card {
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
    background: #f8fafc;
    transition: border-color .2s;
}
.date-card:focus-within { border-color: #3b82f6; background: #fff; }
.date-card label { font-size: 13.5px; font-weight: 600; color: #000; display: block; margin-bottom: 4px; text-transform: uppercase; letter-spacing: .4px; }
.date-card input[type=date] {
    border: none; background: transparent; outline: none;
    font-size: 16px; font-weight: 600; color: #1e293b;
    width: 100%; padding: 0;
}

/* ── Summary sidebar ── */
.summary-card {
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    overflow: hidden;
    position: sticky;
    top: 80px;
}
.summary-header {
    background: var(--accent-grad);
    padding: 18px 20px;
    color: #fff;
}
.summary-header h6 { margin: 0; font-size: 16px; font-weight: 700; }
.summary-header p  { margin: 0; font-size: 14px; opacity: .75; }
.summary-body { padding: 16px 20px; }
.summary-row {
    display: flex; align-items: flex-start; gap: 10px;
    padding: 10px 0; border-bottom: 1px solid #f1f5f9;
}
.summary-row:last-child { border-bottom: none; }
.summary-row .sr-icon {
    width: 28px; height: 28px; border-radius: 7px;
    background: #f1f5f9;
    display: flex; align-items: center; justify-content: center;
    font-size: 15px; color:#1d4ed8; flex-shrink: 0;
}
.summary-row .sr-label { font-size: 13px; color: #94a3b8; font-weight: 500; }
.summary-row .sr-value { font-size: 15px; color: #1e293b; font-weight: 600; }
.selected-wp-tags { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
.wp-tag {
    background: #eff6ff; color:#1d4ed8;
    border-radius: 20px; padding: 2px 8px;
    font-size: 13px; font-weight: 600;
}

/* ── Footer ── */
.form-footer {
    display: flex; align-items: center; justify-content: flex-end;
    gap: 10px; padding: 20px 28px;
    background: #f8fafc;
    border-top: 1px solid #f1f3f9;
}
.btn-assign {
    background: var(--accent-grad);
    color: #fff; border: none;
    padding: 11px 28px; border-radius: 10px;
    font-size: 16px; font-weight: 700;
    box-shadow: 0 4px 14px rgba(17,17,17,.35);
    transition: all .2s; cursor: pointer;
}
.btn-assign:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(17,17,17,.45); color: #fff; }
</style>

<div class="container-fluid mt-3">
<div class="assign-wrap">

    <!-- Page Header -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1" style="font-size:22px;">Assign New Task</h4>
            <p class="text-muted mb-0" style="font-size:15.5px;">Fill in the steps below to assign tasks to an employee.</p>
        </div>
        <a href="<?= base_url('admin/tasks') ?>" class="btn btn-light rounded-pill px-4 shadow-sm" style="font-size:15.5px;">
            <i class="ri-arrow-left-line me-1"></i> Back
        </a>
    </div>

    <!-- Step bar -->
    <div class="step-bar">
        <div class="step-item active" id="si-1">
            <div class="step-num">1</div>
            <div class="step-label"><strong>Who &amp; Where</strong><span>Employee + Project</span></div>
        </div>
        <div class="step-item pending" id="si-2">
            <div class="step-num">2</div>
            <div class="step-label"><strong>Task Source</strong><span>Work Pool or Custom</span></div>
        </div>
        <div class="step-item pending" id="si-3">
            <div class="step-num"><i class="ri-calendar-line" style="font-size:16px;"></i></div>
            <div class="step-label"><strong>Schedule</strong><span>Dates &amp; Priority</span></div>
        </div>
    </div>

    <form action="<?= base_url('admin/tasks/store') ?>" method="POST" id="createTaskForm">
    <?= csrf_field() ?>
    <div class="assign-grid">

        <!-- ── Main Form ─────────────────────────────────── -->
        <div class="form-card">

            <!-- Section 1: Employee & Project -->
            <div class="form-section">
                <div class="section-title">
                    <div class="s-icon" style="background:#eff6ff;color:#1d4ed8;"><i class="ri-user-3-line"></i></div>
                    <div><h6>Employee &amp; Project</h6><p>Who are you assigning this task to?</p></div>
                </div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:15px;">Assign To <span class="text-danger">*</span></label>
                        <select class="form-select" id="employee_ids" name="employee_ids[]" multiple required>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['empName']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted" style="font-size:13.5px;"><i class="ri-information-line me-1"></i>Select one or more employees — each will receive the same task(s).</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:15px;">Project <span class="text-danger">*</span></label>
                        <select class="form-select" id="project_id" name="project_id" required>
                            <option value="">— Select Project —</option>
                            <?php foreach ($projects as $proj): ?>
                                <option value="<?= $proj['id'] ?>"><?= htmlspecialchars($proj['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 2: Task Source -->
            <div class="form-section">
                <div class="section-title">
                    <div class="s-icon" style="background:#f0fdf4;color:#10b981;"><i class="ri-stack-line"></i></div>
                    <div><h6>Task Source</h6><p>Pick from Work Pool or write a custom task</p></div>
                </div>

                <div class="source-toggle mb-4">
                    <div class="source-btn active" id="btn-type-pool" onclick="setTaskType('pool')">
                        <div class="s-ico"><i class="ri-stack-line"></i></div>
                        <div class="s-text">
                            <strong>Work Pool</strong>
                            <span>Select predefined tasks for this project</span>
                        </div>
                    </div>
                    <div class="source-btn" id="btn-type-custom" onclick="setTaskType('custom')">
                        <div class="s-ico"><i class="ri-edit-2-line"></i></div>
                        <div class="s-text">
                            <strong>Custom Task</strong>
                            <span>Write a one-off task from scratch</span>
                        </div>
                    </div>
                </div>

                <!-- Work Pool pane -->
                <div id="section-pool">
                    <div id="wp-select-all-bar" class="wp-header d-none">
                        <span id="wp-selected-count" class="text-primary">0 selected</span>
                        <button type="button" class="btn btn-link btn-sm p-0 fw-bold" id="btn-select-all" style="font-size:14px;">Select All</button>
                    </div>
                    <div class="wp-list" id="wp-list-wrap">
                        <div class="wp-empty-state" id="wp-placeholder">
                            <i class="ri-folder-open-line"></i>
                            <span>Select a project above to load its Work Pool tasks</span>
                        </div>
                    </div>
                    <p class="text-muted mt-2 mb-0" style="font-size:14px;">
                        <i class="ri-information-line me-1 text-primary"></i>
                        Don't see a task? <a href="<?= base_url('admin/work-pool') ?>" target="_blank" class="text-primary fw-semibold">Manage Work Pool</a>
                    </p>
                </div>

                <!-- Custom Task pane -->
                <div id="section-custom" class="d-none">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:15px;">Task Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="custom-title" name="title"
                               placeholder="e.g. Design Homepage Banner" maxlength="255"
                               oninput="updateSummary()">
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold" style="font-size:15px;">Description <span class="text-muted fw-normal" style="font-size:13px;">(optional)</span></label>
                        <textarea class="form-control" name="description" rows="3"
                                  placeholder="Add any notes or context for this task…"></textarea>
                    </div>
                </div>
            </div>

            <!-- Section 3: Schedule & Priority -->
            <div class="form-section">
                <div class="section-title">
                    <div class="s-icon" style="background:#fff7ed;color:#f59e0b;"><i class="ri-calendar-line"></i></div>
                    <div><h6>Schedule &amp; Priority</h6><p>Set dates and importance level</p></div>
                </div>

                <!-- Date pair -->
                <div class="date-pair mb-4">
                    <div class="date-card">
                        <label>Start Date <span class="text-danger">*</span></label>
                        <input type="date" id="task_date" name="task_date"
                               value="<?= date('Y-m-d') ?>" required onchange="onStartDateChange()">
                    </div>
                    <div class="date-card" id="end-date-card" style="opacity:.5;pointer-events:none;">
                        <label>End Date <span class="text-muted fw-normal" style="font-size:12px;letter-spacing:0;">(multi-day)</span></label>
                        <input type="date" id="end_date" name="end_date" onchange="updateSummary()">
                    </div>
                </div>

                <!-- Multi-day toggle -->
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="multi-day-toggle" onchange="toggleEndDate(this)">
                    <label class="form-check-label" for="multi-day-toggle" style="font-size:15px;color:#000;font-weight:500;">
                        This is a multi-day task (spans multiple dates)
                    </label>
                </div>

                <!-- Priority pills -->
                <label class="form-label fw-semibold d-block mb-2" style="font-size:15px;">Priority</label>
                <input type="hidden" name="priority" id="priority-input" value="medium">
                <div class="priority-group">
                    <div class="priority-pill" id="prio-low"    onclick="setPriority('low')">
                        <i class="ri-arrow-down-line me-1 text-success"></i> Low
                    </div>
                    <div class="priority-pill active-medium" id="prio-medium" onclick="setPriority('medium')">
                        <i class="ri-equal-line me-1 text-warning"></i> Medium
                    </div>
                    <div class="priority-pill" id="prio-high"   onclick="setPriority('high')">
                        <i class="ri-arrow-up-line me-1 text-danger"></i> High
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="form-footer">
                <a href="<?= base_url('admin/tasks') ?>" class="btn btn-light px-4 rounded-pill" style="font-size:15.5px;">Cancel</a>
                <button type="submit" class="btn-assign">
                    <i class="ri-send-plane-fill me-2"></i>Assign Task(s)
                </button>
            </div>

        </div>

        <!-- ── Summary Sidebar ───────────────────────────── -->
        <div>
            <div class="summary-card">
                <div class="summary-header">
                    <h6><i class="ri-eye-line me-2"></i>Assignment Summary</h6>
                    <p>Live preview of your assignment</p>
                </div>
                <div class="summary-body">
                    <div class="summary-row">
                        <div class="sr-icon"><i class="ri-user-3-line"></i></div>
                        <div>
                            <div class="sr-label">Employee</div>
                            <div class="sr-value" id="sum-employee">—</div>
                        </div>
                    </div>
                    <div class="summary-row">
                        <div class="sr-icon"><i class="ri-briefcase-line"></i></div>
                        <div>
                            <div class="sr-label">Project</div>
                            <div class="sr-value" id="sum-project">—</div>
                        </div>
                    </div>
                    <div class="summary-row">
                        <div class="sr-icon"><i class="ri-stack-line"></i></div>
                        <div>
                            <div class="sr-label">Tasks</div>
                            <div id="sum-tasks"><div class="sr-value text-muted" style="font-size:14px;">No tasks selected</div></div>
                        </div>
                    </div>
                    <div class="summary-row">
                        <div class="sr-icon"><i class="ri-calendar-line"></i></div>
                        <div>
                            <div class="sr-label">Date</div>
                            <div class="sr-value" id="sum-date"><?= date('d M Y') ?></div>
                        </div>
                    </div>
                    <div class="summary-row">
                        <div class="sr-icon"><i class="ri-flag-line"></i></div>
                        <div>
                            <div class="sr-label">Priority</div>
                            <div class="sr-value" id="sum-priority">
                                <span class="ds-badge" style="background:#fffbeb;color:#92400e;border:1px solid #fde68a;font-size:13px;">Medium</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
    </form>

</div><!-- /assign-wrap -->
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/select2/js/select2.min.js') ?>"></script>
<script>
(function () {
    'use strict';

    var taskType    = 'pool';
    var wpCache     = {};
    var selectedIds = new Set();

    /* ── Select2 init ───────────────────────────────────────────────────── */
    $(document).ready(function() {
        $('#employee_ids').select2({
            placeholder: 'Search and select employee(s)…',
            allowClear: true,
            width: '100%'
        }).on('change', function() { updateSummary(); });

        $('#project_id').select2({
            placeholder: '— Select Project —',
            allowClear: true,
            width: '100%'
        }).on('change', function() { onProjectChange(this.value); });
    });

    /* ── Step bar updater ───────────────────────────────────────────────── */
    function updateStepBar() {
        var emp  = ($('#employee_ids').val() || []).length > 0;
        var proj = !!$('#project_id').val();
        setStep(1, emp && proj ? 'done' : 'active');
        setStep(2, emp && proj ? (taskType === 'pool' ? (selectedIds.size > 0 ? 'done' : 'active') : 'active') : 'pending');
        setStep(3, emp && proj ? 'active' : 'pending');
    }

    function setStep(n, state) {
        var el = document.getElementById('si-' + n);
        el.className = 'step-item ' + state;
    }

    /* ── Task type toggle ───────────────────────────────────────────────── */
    window.setTaskType = function (type) {
        taskType = type;
        document.getElementById('btn-type-pool').classList.toggle('active', type === 'pool');
        document.getElementById('btn-type-custom').classList.toggle('active', type === 'custom');
        document.getElementById('section-pool').classList.toggle('d-none', type !== 'pool');
        document.getElementById('section-custom').classList.toggle('d-none', type !== 'custom');
        document.getElementById('custom-title').required = (type === 'custom');
        updateSummary();
    };

    /* ── Project change ─────────────────────────────────────────────────── */
    window.onProjectChange = function (pid) {
        updateSummary();
        if (!pid) { renderPlaceholder('Select a project to load its Work Pool tasks'); return; }
        loadWorkPool(pid);
        selectedIds.clear();
    };

    function loadWorkPool(pid) {
        if (wpCache[pid]) { renderWpList(wpCache[pid]); return; }
        document.getElementById('wp-list-wrap').innerHTML =
            '<div class="wp-empty-state"><div class="spinner-border spinner-border-sm text-primary mb-2"></div><span>Loading tasks…</span></div>';
        document.getElementById('wp-select-all-bar').classList.add('d-none');

        fetch('<?= base_url('admin/work-pool/project/') ?>' + pid, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (d) { wpCache[pid] = d.tasks || []; renderWpList(wpCache[pid]); })
        .catch(function ()  { renderPlaceholder('<i class="ri-error-warning-line"></i> Failed to load tasks.'); });
    }

    function renderWpList(tasks) {
        selectedIds.clear();
        var bar  = document.getElementById('wp-select-all-bar');
        var wrap = document.getElementById('wp-list-wrap');

        if (!tasks.length) {
            bar.classList.add('d-none');
            wrap.innerHTML = '<div class="wp-empty-state"><i class="ri-inbox-line"></i><span>No active Work Pool tasks for this project.</span></div>';
            return;
        }

        bar.classList.remove('d-none');
        var html = '';
        tasks.forEach(function (t) {
            html += '<div class="wp-item-row" id="row_' + t.id + '" onclick="toggleWp(' + t.id + ')">' +
                '<input type="checkbox" id="wp_' + t.id + '" name="work_pool_ids[]" value="' + t.id +
                '" onclick="event.stopPropagation();toggleWp(' + t.id + ',this.checked)">' +
                '<div>' +
                    '<div class="wi-title">' + esc(t.title) + '</div>' +
                    (t.description ? '<div class="wi-desc">' + esc(t.description) + '</div>' : '') +
                '</div></div>';
        });
        wrap.innerHTML = html;
        updateSummary();
    }

    window.toggleWp = function (id, forced) {
        var cb  = document.getElementById('wp_' + id);
        var row = document.getElementById('row_' + id);
        if (!cb) return;
        var on = (forced !== undefined) ? forced : !cb.checked;
        cb.checked = on;
        if (on) { selectedIds.add(id); row.classList.add('checked'); }
        else    { selectedIds.delete(id); row.classList.remove('checked'); }
        updateSelectionCount();
        updateSummary();
    };

    document.getElementById('btn-select-all').addEventListener('click', function () {
        var all = document.querySelectorAll('#wp-list-wrap input[type=checkbox]');
        var selectAll = selectedIds.size < all.length;
        all.forEach(function (cb) {
            cb.checked = selectAll;
            var row = document.getElementById('row_' + cb.value);
            var id  = parseInt(cb.value);
            if (selectAll) { selectedIds.add(id); if (row) row.classList.add('checked'); }
            else            { selectedIds.delete(id); if (row) row.classList.remove('checked'); }
        });
        updateSelectionCount(); updateSummary();
    });

    function updateSelectionCount() {
        var n   = selectedIds.size;
        var all = document.querySelectorAll('#wp-list-wrap input[type=checkbox]').length;
        document.getElementById('wp-selected-count').textContent = n + ' selected';
        document.getElementById('btn-select-all').textContent = (n === all && n > 0) ? 'Deselect All' : 'Select All';
    }

    function renderPlaceholder(msg) {
        document.getElementById('wp-select-all-bar').classList.add('d-none');
        document.getElementById('wp-list-wrap').innerHTML = '<div class="wp-empty-state"><i class="ri-folder-open-line"></i><span>' + msg + '</span></div>';
    }

    /* ── Multi-day date toggle ──────────────────────────────────────────── */
    window.toggleEndDate = function (cb) {
        var card = document.getElementById('end-date-card');
        card.style.opacity       = cb.checked ? '1' : '.5';
        card.style.pointerEvents = cb.checked ? 'auto' : 'none';
        if (!cb.checked) { document.getElementById('end_date').value = ''; }
        updateSummary();
    };

    window.onStartDateChange = function () {
        var startVal = document.getElementById('task_date').value;
        var endEl    = document.getElementById('end_date');
        endEl.min    = startVal;
        if (endEl.value && endEl.value < startVal) endEl.value = startVal;
        updateSummary();
    };

    /* ── Priority ───────────────────────────────────────────────────────── */
    window.setPriority = function (p) {
        ['low','medium','high'].forEach(function (x) {
            var el = document.getElementById('prio-' + x);
            el.className = 'priority-pill' + (x === p ? ' active-' + x : '');
        });
        document.getElementById('priority-input').value = p;
        updateSummary();
    };

    /* ── Summary sidebar ────────────────────────────────────────────────── */
    window.updateSummary = function () {
        // Employees (multiple)
        var empData = $('#employee_ids').select2('data');
        if (empData && empData.length) {
            var names = empData.map(function(d) { return d.text; }).join(', ');
            document.getElementById('sum-employee').textContent = names;
        } else {
            document.getElementById('sum-employee').textContent = '—';
        }

        // Project
        var projVal = $('#project_id').val();
        document.getElementById('sum-project').textContent =
            projVal ? $('#project_id option[value="' + projVal + '"]').text() : '—';

        // Tasks
        var tasksEl = document.getElementById('sum-tasks');
        if (taskType === 'custom') {
            var title = (document.getElementById('custom-title').value || '').trim();
            tasksEl.innerHTML = title
                ? '<div class="selected-wp-tags"><span class="wp-tag">' + esc(title) + '</span></div>'
                : '<div class="sr-value text-muted" style="font-size:14px;">Enter a title above</div>';
        } else {
            if (selectedIds.size === 0) {
                tasksEl.innerHTML = '<div class="sr-value text-muted" style="font-size:14px;">No tasks selected</div>';
            } else {
                var tags = '';
                selectedIds.forEach(function (id) {
                    var cb = document.getElementById('wp_' + id);
                    var row = document.getElementById('row_' + id);
                    if (row) {
                        var titleEl = row.querySelector('.wi-title');
                        if (titleEl) tags += '<span class="wp-tag">' + esc(titleEl.textContent.trim()) + '</span>';
                    }
                });
                tasksEl.innerHTML = '<div class="selected-wp-tags">' + tags + '</div>';
            }
        }

        // Date
        var start = document.getElementById('task_date').value;
        var end   = document.getElementById('end_date').value;
        var dateStr = start ? formatDate(start) : '—';
        if (end && end !== start) dateStr += ' → ' + formatDate(end);
        document.getElementById('sum-date').textContent = dateStr;

        // Priority
        var p = document.getElementById('priority-input').value;
        var pColors = { low: {bg:'#f0fdf4',color:'#166534',border:'#bbf7d0'}, medium: {bg:'#fffbeb',color:'#92400e',border:'#fde68a'}, high: {bg:'#fef2f2',color:'#991b1b',border:'#fecaca'} };
        var pc = pColors[p] || pColors.medium;
        document.getElementById('sum-priority').innerHTML =
            '<span class="ds-badge" style="background:' + pc.bg + ';color:' + pc.color + ';border:1px solid ' + pc.border + ';font-size:13px;">' + p.charAt(0).toUpperCase() + p.slice(1) + '</span>';

        updateStepBar();
    };

    function formatDate(d) {
        if (!d) return '';
        var parts = d.split('-');
        var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return parseInt(parts[2]) + ' ' + months[parseInt(parts[1]) - 1] + ' ' + parts[0];
    }

    /* ── Form submit validation ─────────────────────────────────────────── */
    document.getElementById('createTaskForm').addEventListener('submit', function (e) {
        var empVals = $('#employee_ids').val() || [];
        if (empVals.length === 0) {
            e.preventDefault();
            alert('Please select at least one employee.');
            return;
        }
        if (!$('#project_id').val()) {
            e.preventDefault();
            alert('Please select a project.');
            return;
        }
        if (taskType === 'pool' && selectedIds.size === 0) {
            e.preventDefault();
            alert('Please select at least one Work Pool task, or switch to Custom Task.');
            return;
        }
        if (taskType === 'pool') {
            document.getElementById('custom-title').name = '';
        }
    });

    function esc(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // Init
    updateSummary();
})();
</script>
<?= $this->endSection() ?>
