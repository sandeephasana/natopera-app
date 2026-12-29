<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<link href="<?= base_url('assets/vendor/select2/css/select2.min.css') ?>" rel="stylesheet">

<style>
/* ══════════════════════════════════════════════════════════════
   Employee Reports — Modern UI
══════════════════════════════════════════════════════════════ */
:root {
    --rp-dark:    #0d1b2a;
    --rp-dark2:   #0f3460;
    --rp-green:   #10b981;
    --rp-green2:  #059669;
    --rp-border:  #e4e8f0;
    --rp-radius:  16px;
    --rp-card:    #ffffff;
}

.rp-root { padding: 4px 0 48px; }

/* ── Page Header ── */
.rp-page-head {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border-radius: var(--rp-radius); padding: 22px 28px; margin-bottom: 22px;
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: 14px; box-shadow: 0 4px 24px rgba(13,27,42,.18);
}
.rp-page-title {
    font-size: 24px; font-weight: 900; color: #fff; margin: 0;
    display: flex; align-items: center; gap: 10px;
}
.rp-page-sub { font-size: 15px; color: rgba(255,255,255,.55); margin-top: 3px; }

/* ── Filter Bar (desktop) ── */
.rp-filter-bar {
    background: var(--rp-card); border: 1px solid var(--rp-border);
    border-radius: var(--rp-radius); padding: 14px 18px; margin-bottom: 20px;
    display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
}
.rp-filter-bar select,
.rp-filter-bar input[type="month"],
.rp-filter-bar input[type="date"] {
    height: 38px; border-radius: 8px; border: 1px solid #dee2e6;
    font-size: 15px; padding: 0 12px; background: #f8fafc; color: #374151;
    transition: border-color .15s, box-shadow .15s;
}
.rp-filter-bar select:focus,
.rp-filter-bar input[type="month"]:focus,
.rp-filter-bar input[type="date"]:focus {
    outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246,.12);
    background: #fff;
}
.rp-filter-bar select { width: auto !important; min-width: 180px; }
.rp-filter-sep {
    font-size: 13px; font-weight: 800; color: #94a3b8;
    text-transform: uppercase; letter-spacing: .5px; white-space: nowrap;
}
.rp-filter-btn {
    height: 38px; border-radius: 8px; font-size: 15px;
    padding: 0 18px; font-weight: 600; border: none; cursor: pointer; white-space: nowrap;
    transition: all .18s;
}
.rp-filter-btn-primary { background: #0d1b2a; color: #fff; }
.rp-filter-btn-primary:hover { background: #0f3460; }
.rp-filter-btn-reset { background: #f1f5f9; color: #000; }
.rp-filter-btn-reset:hover { background: #e2e8f0; color: #374151; }

/* ── Mobile filter trigger row ── */
.rp-filter-trigger-row {
    display: none;
    align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 16px;
}
.rp-filter-open-btn {
    display: inline-flex; align-items: center; gap: 7px;
    background: #fff; border: 1.5px solid var(--rp-border);
    border-radius: 10px; padding: 8px 16px;
    font-size: 15px; font-weight: 700; color: #374151;
    cursor: pointer; position: relative;
}
.rp-filter-open-btn.has-filter { border-color: #3b82f6; color:#1d4ed8; }
.rp-filter-dot {
    width: 8px; height: 8px; border-radius: 50%; background: #3b82f6;
    position: absolute; top: -3px; right: -3px;
}
.rp-active-filters { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.rp-active-chip {
    display: inline-flex; align-items: center; gap: 4px;
    background: #eff6ff; color:#1d4ed8; border: 1px solid #bfdbfe;
    border-radius: 20px; padding: 3px 10px; font-size: 13.5px; font-weight: 600;
}
.rp-reset-link { font-size: 14px; color: #ef4444; font-weight: 700; text-decoration: none; }
.rp-reset-link:hover { text-decoration: underline; }

/* ── Add Report Button ── */
.rp-btn-add {
    display: inline-flex; align-items: center; gap: 7px;
    background: var(--accent-grad);
    color: #fff; border: none; border-radius: 10px; padding: 9px 20px;
    font-size: 15.5px; font-weight: 700; cursor: pointer; white-space: nowrap;
    box-shadow: 0 4px 12px rgba(16,185,129,.3); transition: all .18s;
    text-decoration: none;
}
.rp-btn-add:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(16,185,129,.4); color: #fff; }

/* ── Missing Reports Card ── */
.rp-missing-card {
    border-left: 4px solid #ef4444 !important;
    border-radius: var(--rp-radius); overflow: hidden;
    box-shadow: 0 2px 12px rgba(239,68,68,.08);
    margin-bottom: 22px;
}
.rp-missing-header {
    background: linear-gradient(135deg, #fef2f2, #fff1f1);
    padding: 13px 18px; display: flex; align-items: center; justify-content: space-between;
    border-bottom: 1px solid #fecaca;
}
.rp-missing-title {
    font-size: 16px; font-weight: 800; color: #991b1b; margin: 0;
    display: flex; align-items: center; gap: 8px;
}
.rp-missing-title i { font-size: 19px; color: #ef4444; }

/* ── Missing Reports Mobile Cards ── */
.rp-missing-mobile { display: none; padding: 12px; }
.rp-miss-mc {
    background: #fff; border: 1px solid #fecaca; border-left: 4px solid #ef4444;
    border-radius: 12px; padding: 14px; margin-bottom: 10px;
}
.rp-miss-mc-name { font-size: 16px; font-weight: 800; color: #0d1b2a; }
.rp-miss-mc-desig { font-size: 14px; color: #000; margin-top: 2px; }
.rp-miss-mc-info { font-size: 14px; color: #000; margin-top: 6px; }
.rp-miss-mc-foot { display: flex; justify-content: flex-end; margin-top: 10px; }

/* ── Main Reports Card ── */
.rp-card {
    background: var(--rp-card); border: 1px solid var(--rp-border);
    border-radius: var(--rp-radius); overflow: hidden;
    box-shadow: 0 2px 14px rgba(13,27,42,.06);
}

/* ── Table Header ── */
.rp-table thead tr {
    background: linear-gradient(90deg, #f8fafc, #f1f5f9);
}
.rp-table thead th {
    font-size: 12.5px; font-weight: 800; text-transform: uppercase;
    letter-spacing: .7px; color: #000; padding: 13px 14px;
    border-bottom: 2px solid var(--rp-border); white-space: nowrap;
}
.rp-table tbody tr { transition: background .13s; }
.rp-table tbody tr:hover { background: #f8fafd; }
.rp-table td { vertical-align: middle; padding: 11px 14px; font-size: 15.5px; border-color: #f1f5f9; }

/* ── Date Cell ── */
.rp-date-cell {
    background: linear-gradient(180deg, #f8fafc, #f1f5f9) !important;
    text-align: center;
}
.rp-date-day { font-size: 15.5px; font-weight: 800; color: var(--rp-dark); white-space: nowrap; }
.rp-date-weekday { font-size: 13px; color: #94a3b8; font-weight: 600; margin-top: 2px; }

/* ── Employee Cell ── */
.rp-emp-name { font-size: 15.5px; font-weight: 800; color:#1d4ed8; }
.rp-emp-email { font-size: 13.5px; color: #94a3b8; margin-top: 1px; }
.rp-emp-hours {
    display: inline-flex; align-items: center; gap: 4px;
    background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;
    border-radius: 20px; padding: 2px 9px; font-size: 13px; font-weight: 700; margin-top: 5px;
}

/* ── Project Badge ── */
.rp-project-badge {
    display: inline-flex; align-items: center; gap: 5px;
    background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px;
    padding: 4px 10px; font-size: 14px; font-weight: 600; color: #374151;
}

/* ── Hours display ── */
.rp-hours { font-size: 16px; font-weight: 800; color: var(--rp-dark); }
.rp-hours-unit { font-size: 13px; color: #94a3b8; font-weight: 600; }

/* ── Description ── */
.rp-desc { font-size: 14.5px; color: #000; line-height: 1.55; }

/* ── Mobile Report Cards ── */
.rp-mobile-list { display: none; padding: 12px; }
.rp-mc {
    background: #fff; border: 1px solid var(--rp-border);
    border-radius: 14px; padding: 14px 16px; margin-bottom: 12px;
    box-shadow: 0 2px 8px rgba(13,27,42,.05);
}
.rp-mc-top {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 10px; gap: 8px;
}
.rp-mc-date-badge {
    display: inline-flex; align-items: center; gap: 5px;
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    color: #fff; border-radius: 8px; padding: 4px 10px;
    font-size: 13.5px; font-weight: 700; white-space: nowrap;
}
.rp-mc-emp {
    font-size: 15px; font-weight: 800; color:#1d4ed8;
    flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
}
.rp-mc-hours-badge {
    display: inline-flex; align-items: center; gap: 4px;
    background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;
    border-radius: 20px; padding: 3px 10px; font-size: 13.5px; font-weight: 700;
    white-space: nowrap;
}
.rp-mc-row {
    display: flex; align-items: flex-start; gap: 8px;
    font-size: 14.5px; color: #000; margin-bottom: 6px;
}
.rp-mc-row i { color: #94a3b8; font-size: 16px; flex-shrink: 0; margin-top: 1px; }
.rp-mc-row strong { color: #374151; }
.rp-mc-desc {
    font-size: 14px; color: #000; line-height: 1.55;
    background: #f8fafc; border-radius: 8px; padding: 8px 10px; margin-top: 8px;
}

/* ── Modal ── */
#addReportModal .modal-content {
    border-radius: 18px; border: none;
    box-shadow: 0 20px 60px rgba(0,0,0,.15);
}
#addReportModal .modal-header {
    background: linear-gradient(135deg, #064e3b, var(--rp-green));
    border-radius: 18px 18px 0 0; padding: 18px 24px;
}
#addReportModal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
#addReportModal .btn-close { filter: brightness(0) invert(1); opacity: .85; }
#addReportModal .modal-body { padding: 24px; }
#addReportModal .form-label { font-size: 14px; font-weight: 700; color: #374151; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 6px; }
#addReportModal .form-control,
#addReportModal .form-select {
    border-radius: 9px; border: 1px solid #dee2e6; font-size: 15.5px;
    padding: 9px 12px; background: #f8fafc; transition: border-color .15s, box-shadow .15s;
}
#addReportModal .form-control:focus,
#addReportModal .form-select:focus {
    border-color: var(--rp-green); box-shadow: 0 0 0 3px rgba(16,185,129,.15);
    background: #fff;
}
#addReportModal .modal-footer { padding: 16px 24px 20px; border-top: 1px solid #f1f5f9; }

/* ── Filter Modal ── */
#rpFilterModal .modal-content { border-radius: 18px; border: none; box-shadow: 0 20px 60px rgba(0,0,0,.15); }
#rpFilterModal .modal-header {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border-radius: 18px 18px 0 0; padding: 18px 24px;
}
#rpFilterModal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
#rpFilterModal .btn-close { filter: brightness(0) invert(1); opacity: .85; }
#rpFilterModal .modal-body { padding: 20px 24px; }
#rpFilterModal .form-label { font-size: 14px; font-weight: 700; color: #374151; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 6px; }
#rpFilterModal .form-control,
#rpFilterModal .form-select {
    border-radius: 9px; border: 1px solid #dee2e6; font-size: 15.5px;
    padding: 9px 12px; background: #f8fafc;
}
#rpFilterModal .rp-fm-sep {
    display: flex; align-items: center; gap: 10px; margin: 16px 0 12px;
}
#rpFilterModal .rp-fm-sep span {
    font-size: 13px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: .5px;
}
#rpFilterModal .rp-fm-sep::before,
#rpFilterModal .rp-fm-sep::after {
    content: ''; flex: 1; height: 1px; background: #e4e8f0;
}
#rpFilterModal .modal-footer { padding: 16px 24px 20px; border-top: 1px solid #f1f5f9; gap: 10px; }

/* ── Empty state ── */
.rp-empty { text-align: center; padding: 56px 20px; color: #94a3b8; }
.rp-empty i { font-size: calc(3rem + 2px); display: block; margin-bottom: 12px; opacity: .35; }
.rp-empty-title { font-size: 17px; font-weight: 700; color: #000; margin-bottom: 4px; }
.rp-empty-sub { font-size: 15px; }

/* ── Select2 Theme Overrides ── */
.rp-filter-bar .select2-container {
    min-width: 190px;
    width: auto !important;
}
.select2-container .select2-selection--single {
    height: 38px !important;
    border: 1px solid #dee2e6 !important;
    border-radius: 8px !important;
    background-color: #f8fafc !important;
    display: block !important;
    transition: border-color .15s, box-shadow .15s;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: #374151 !important;
    padding-left: 12px !important;
    padding-right: 30px !important;
    line-height: 36px !important;
    font-size: 15px !important;
}
.select2-container--default .select2-selection--single .select2-selection__placeholder {
    color: #94a3b8 !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px !important;
    right: 8px !important;
}
.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 3px rgba(59, 130, 246,.12) !important;
    background: #fff !important;
}
.select2-dropdown {
    border: 1px solid var(--rp-border) !important;
    border-radius: 10px !important;
    box-shadow: 0 8px 24px rgba(0,0,0,.08) !important;
    overflow: hidden;
    z-index: 9999;
}
.select2-container--default .select2-search--dropdown .select2-search__field {
    border-radius: 6px !important;
    border: 1px solid #dee2e6 !important;
    padding: 6px 12px !important;
    outline: none !important;
}
.select2-container--default .select2-search--dropdown .select2-search__field:focus {
    border-color: #3b82f6 !important;
}
.select2-container--default .select2-results__option--highlighted {
    background-color: #3b82f6 !important;
    color: #fff !important;
}
.select2-container--default .select2-results__option--selected {
    background-color: #eff6ff !important;
    color:#1d4ed8 !important;
    font-weight: 600;
}
/* Modal Select2 styling */
#addReportModal .select2-container,
#rpFilterModal .select2-container {
    width: 100% !important;
}
#addReportModal .select2-container .select2-selection--single,
#rpFilterModal .select2-container .select2-selection--single {
    height: 40px !important;
    border-radius: 9px !important;
}
#addReportModal .select2-container--default .select2-selection--single .select2-selection__rendered,
#rpFilterModal .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 38px !important;
    font-size: 15.5px !important;
}
#addReportModal .select2-container--default .select2-selection--single .select2-selection__arrow,
#rpFilterModal .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 38px !important;
}
#addReportModal .select2-container--default.select2-container--focus .select2-selection--single {
    border-color: var(--rp-green) !important;
    box-shadow: 0 0 0 3px rgba(16,185,129,.15) !important;
}

/* ── Responsive ── */
@media (max-width: 767.98px) {
    .rp-page-head { padding: 16px 18px; border-radius: 14px; margin-bottom: 16px; }
    .rp-page-title { font-size: 20px; }
    .rp-page-sub { font-size: 14px; }
    .rp-btn-add { padding: 8px 14px; font-size: 14.5px; }

    /* Hide desktop filter bar, show mobile trigger */
    .rp-filter-bar { display: none !important; }
    .rp-filter-trigger-row { display: flex !important; }

    /* Hide desktop table, show mobile cards */
    .rp-desktop-table { display: none; }
    .rp-mobile-list { display: block; }

    /* Hide desktop missing table, show mobile cards */
    .rp-missing-desktop { display: none; }
    .rp-missing-mobile { display: block; }

    .rp-missing-card { border-radius: 14px; }
    .rp-card { border-radius: 14px; }
}
@media (min-width: 768px) {
    .rp-mobile-list { display: none; }
    .rp-filter-trigger-row { display: none !important; }
    .rp-missing-desktop { display: block; }
    .rp-missing-mobile { display: none; }
}
</style>

<div class="rp-root">

    <!-- ── Page Header ── -->
    <div class="rp-page-head">
        <div>
            <h4 class="rp-page-title">
                <i class="ri-file-chart-line"></i>
                Employee Reports
            </h4>
            <p class="rp-page-sub">View and manage daily work reports</p>
        </div>
        <button type="button" class="rp-btn-add" data-bs-toggle="modal" data-bs-target="#addReportModal">
            <i class="ri-add-line"></i> Add Report
        </button>
    </div>

    <!-- ── Flash Alerts ── -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm border-0 mb-3" role="alert">
            <i class="ri-checkbox-circle-line me-2"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm border-0 mb-3" role="alert">
            <i class="ri-error-warning-line me-2"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- ── Filter Bar (desktop) ── -->
    <form method="GET" class="rp-filter-bar">
        <select name="employee_id" id="filter_employee_id" class="select2-select">
            <option value="">All Employees</option>
            <?php foreach ($employees as $emp): ?>
                <option value="<?= $emp['id'] ?>" <?= ($selectedEmployee == $emp['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($emp['empName']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="month" name="month"
               value="<?= $selectedMonth ?>"
               placeholder="Select Month"
               style="height:38px;border-radius:8px;border:1px solid #dee2e6;font-size:15px;padding:0 12px;background:#f8fafc;">

        <span class="rp-filter-sep">OR</span>

        <input type="date" name="date"
               value="<?= $selectedDate ?>"
               placeholder="Select Date"
               style="height:38px;border-radius:8px;border:1px solid #dee2e6;font-size:15px;padding:0 12px;background:#f8fafc;">

        <button type="submit" class="rp-filter-btn rp-filter-btn-primary">
            <i class="ri-filter-3-line me-1"></i> Filter
        </button>
        <a href="<?= base_url('admin/reports') ?>" class="rp-filter-btn rp-filter-btn-reset" style="display:inline-flex;align-items:center;text-decoration:none;line-height:1;">
            <i class="ri-refresh-line me-1"></i> Reset
        </a>
    </form>

    <!-- ── Mobile Filter Trigger ── -->
    <div class="rp-filter-trigger-row">
        <button type="button" class="rp-filter-open-btn <?= ($selectedEmployee || $selectedMonth || $selectedDate) ? 'has-filter' : '' ?>"
                data-bs-toggle="modal" data-bs-target="#rpFilterModal">
            <i class="ri-filter-3-line"></i> Filter
            <?php if ($selectedEmployee || $selectedMonth || $selectedDate): ?>
                <span class="rp-filter-dot"></span>
            <?php endif; ?>
        </button>
        <?php if ($selectedEmployee || $selectedMonth || $selectedDate): ?>
            <div class="rp-active-filters">
                <?php if ($selectedEmployee):
                    $empName = '';
                    foreach ($employees as $e) { if ($e['id'] == $selectedEmployee) { $empName = $e['empName']; break; } }
                ?>
                    <span class="rp-active-chip"><i class="ri-user-line"></i> <?= htmlspecialchars($empName) ?></span>
                <?php endif; ?>
                <?php if ($selectedMonth): ?>
                    <span class="rp-active-chip"><i class="ri-calendar-line"></i> <?= $selectedMonth ?></span>
                <?php endif; ?>
                <?php if ($selectedDate): ?>
                    <span class="rp-active-chip"><i class="ri-calendar-event-line"></i> <?= date('M d', strtotime($selectedDate)) ?></span>
                <?php endif; ?>
                <a href="<?= base_url('admin/reports') ?>" class="rp-reset-link">Reset</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- ── Missing Reports Section ── -->
    <?php if (!empty($missingReports)): ?>
        <div class="ds-card rp-missing-card border-danger border-start border-4">
            <div class="rp-missing-header">
                <h5 class="rp-missing-title">
                    <i class="ri-alarm-warning-line"></i>
                    Missing Reports for <?= date('M d, Y', strtotime($selectedDate)) ?>
                </h5>
                <span class="ds-badge bg-danger rounded-pill px-3"><?= count($missingReports) ?> Pending</span>
            </div>

            <!-- Desktop table -->
            <div class="card-body p-0 rp-missing-desktop">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr style="background:linear-gradient(90deg,#fef2f2,#fff8f8);">
                                <th style="font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.7px;color:#991b1b;padding:10px 14px;border-bottom:1px solid #fecaca;">Employee Name</th>
                                <th style="font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.7px;color:#991b1b;padding:10px 14px;border-bottom:1px solid #fecaca;">Designation</th>
                                <th style="font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.7px;color:#991b1b;padding:10px 14px;border-bottom:1px solid #fecaca;">Email</th>
                                <th style="font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.7px;color:#991b1b;padding:10px 14px;border-bottom:1px solid #fecaca;">Contact</th>
                                <th style="font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.7px;color:#991b1b;padding:10px 14px;border-bottom:1px solid #fecaca;text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($missingReports as $missing): ?>
                            <tr>
                                <td class="fw-bold" style="color:#0d1b2a;">
                                    <?= htmlspecialchars($missing['empName']) ?>
                                </td>
                                <td>
                                    <span class="ds-badge bg-light text-dark border"><?= htmlspecialchars($missing['empDesignation'] ?? 'N/A') ?></span>
                                </td>
                                <td style="color:#000;font-size:15px;"><?= htmlspecialchars($missing['empEmail']) ?></td>
                                <td style="color:#000;font-size:15px;"><?= htmlspecialchars($missing['empContact'] ?? '-') ?></td>
                                <td class="text-end">
                                    <a href="mailto:<?= htmlspecialchars($missing['empEmail']) ?>?subject=Missing Daily Report for <?= $selectedDate ?>&body=Hi <?= urlencode($missing['empName']) ?>,%0D%0A%0D%0APlease submit your daily report for <?= $selectedDate ?>.%0D%0A%0D%0AThanks."
                                       class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                        <i class="ri-mail-send-line me-1"></i> Remind
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Mobile missing cards -->
            <div class="rp-missing-mobile">
                <?php foreach ($missingReports as $missing): ?>
                <div class="rp-miss-mc">
                    <div class="rp-miss-mc-name"><?= htmlspecialchars($missing['empName']) ?></div>
                    <div class="rp-miss-mc-desig">
                        <span class="ds-badge bg-light text-dark border"><?= htmlspecialchars($missing['empDesignation'] ?? 'N/A') ?></span>
                    </div>
                    <div class="rp-miss-mc-info">
                        <i class="ri-mail-line me-1" style="color:#94a3b8;"></i><?= htmlspecialchars($missing['empEmail']) ?>
                    </div>
                    <?php if (!empty($missing['empContact'])): ?>
                    <div class="rp-miss-mc-info">
                        <i class="ri-phone-line me-1" style="color:#94a3b8;"></i><?= htmlspecialchars($missing['empContact']) ?>
                    </div>
                    <?php endif; ?>
                    <div class="rp-miss-mc-foot">
                        <a href="mailto:<?= htmlspecialchars($missing['empEmail']) ?>?subject=Missing Daily Report for <?= $selectedDate ?>&body=Hi <?= urlencode($missing['empName']) ?>,%0D%0A%0D%0APlease submit your daily report for <?= $selectedDate ?>.%0D%0A%0D%0AThanks."
                           class="btn btn-sm btn-outline-danger rounded-pill px-3">
                            <i class="ri-mail-send-line me-1"></i> Remind
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ── Main Reports Table ── -->
    <div class="rp-card">

        <!-- Desktop table -->
        <div class="rp-desktop-table table-responsive">
            <table class="table rp-table mb-0">
                <thead>
                    <tr>
                        <th style="width:110px;">Date</th>
                        <th style="width:180px;">Employee</th>
                        <th>Project</th>
                        <th style="width:130px;">Work Type</th>
                        <th style="width:80px;">Hours</th>
                        <th style="width:30%;">Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($groupedReports)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="rp-empty">
                                    <i class="ri-file-search-line"></i>
                                    <div class="rp-empty-title">No Reports Found</div>
                                    <p class="rp-empty-sub">Try adjusting your filters or add a new report.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($groupedReports as $date => $dateEmps): ?>
                            <?php
                                $dateRowSpan = 0;
                                foreach ($dateEmps as $emp) {
                                    $dateRowSpan += count($emp['tasks']);
                                }
                                $isFirstEmpOfDate = true;
                            ?>
                            <?php foreach ($dateEmps as $empId => $empData): ?>
                                <?php
                                    $empRowSpan = count($empData['tasks']);
                                    $isFirstTaskOfEmp = true;
                                ?>
                                <?php foreach ($empData['tasks'] as $task): ?>
                                    <tr>
                                        <?php if ($isFirstEmpOfDate && $isFirstTaskOfEmp): ?>
                                            <td rowspan="<?= $dateRowSpan ?>" class="align-middle border-end rp-date-cell">
                                                <div class="rp-date-day"><?= date('M d, Y', strtotime($date)) ?></div>
                                                <div class="rp-date-weekday"><?= date('l', strtotime($date)) ?></div>
                                            </td>
                                        <?php endif; ?>

                                        <?php if ($isFirstTaskOfEmp): ?>
                                            <td rowspan="<?= $empRowSpan ?>" class="align-top border-end" style="padding-top:14px;">
                                                <div class="rp-emp-name"><?= htmlspecialchars($empData['first_name'] . ' ' . $empData['last_name']) ?></div>
                                                <div class="rp-emp-email"><?= htmlspecialchars($empData['empEmail']) ?></div>
                                                <div class="rp-emp-hours"><i class="ri-time-line"></i> <?= $empData['totalHours'] ?>h total</div>
                                            </td>
                                        <?php endif; ?>

                                        <td>
                                            <span class="rp-project-badge">
                                                <i class="ri-folder-3-line" style="color:#1d4ed8;font-size:14px;"></i>
                                                <?= htmlspecialchars($task['project_name']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                                $wt = $task['work_type'] ?? 'Other';
                                                $badgeClass = match($wt) {
                                                    'Tech'         => 'bg-primary',
                                                    'Social Media' => 'bg-info',
                                                    'AMC'          => 'bg-warning',
                                                    default        => 'bg-secondary'
                                                };
                                            ?>
                                            <span class="ds-badge <?= $badgeClass ?>"><?= $wt ?></span>
                                            <?php if (isset($task['added_by']) && $task['added_by'] === 'admin'): ?>
                                                <i class="ri-flag-2-fill text-danger ms-1" title="Admin Added"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="rp-hours"><?= $task['hours_worked'] ?></span>
                                            <span class="rp-hours-unit">h</span>
                                        </td>
                                        <td class="rp-desc">
                                            <?= nl2br(htmlspecialchars($task['task_description'])) ?>
                                        </td>
                                    </tr>
                                    <?php $isFirstTaskOfEmp = false; ?>
                                <?php endforeach; ?>
                                <?php $isFirstEmpOfDate = false; ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile cards -->
        <div class="rp-mobile-list">
            <?php if (empty($groupedReports)): ?>
                <div class="rp-empty">
                    <i class="ri-file-search-line"></i>
                    <div class="rp-empty-title">No Reports Found</div>
                    <p class="rp-empty-sub">Try adjusting your filters or add a new report.</p>
                </div>
            <?php else: ?>
                <?php foreach ($groupedReports as $date => $dateEmps): ?>
                    <?php foreach ($dateEmps as $empId => $empData): ?>
                        <?php
                            $wt = '';
                            $badgeClass = 'bg-secondary';
                        ?>
                        <?php foreach ($empData['tasks'] as $task): ?>
                            <?php
                                $wt = $task['work_type'] ?? 'Other';
                                $badgeClass = match($wt) {
                                    'Tech'         => 'bg-primary',
                                    'Social Media' => 'bg-info',
                                    'AMC'          => 'bg-warning',
                                    default        => 'bg-secondary'
                                };
                            ?>
                            <div class="rp-mc">
                                <div class="rp-mc-top">
                                    <span class="rp-mc-date-badge">
                                        <i class="ri-calendar-line"></i>
                                        <?= date('M d', strtotime($date)) ?>
                                    </span>
                                    <span class="rp-mc-emp"><?= htmlspecialchars($empData['first_name'] . ' ' . $empData['last_name']) ?></span>
                                    <span class="rp-mc-hours-badge">
                                        <i class="ri-time-line"></i>
                                        <?= $task['hours_worked'] ?>h
                                    </span>
                                </div>
                                <div class="rp-mc-row">
                                    <i class="ri-folder-3-line"></i>
                                    <span><?= htmlspecialchars($task['project_name']) ?></span>
                                    <span class="ms-auto ds-badge <?= $badgeClass ?>"><?= $wt ?></span>
                                    <?php if (isset($task['added_by']) && $task['added_by'] === 'admin'): ?>
                                        <i class="ri-flag-2-fill text-danger ms-1" title="Admin Added"></i>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($task['task_description'])): ?>
                                <div class="rp-mc-desc"><?= nl2br(htmlspecialchars($task['task_description'])) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

</div><!-- /rp-root -->

<!-- ── Add Report Modal ── -->
<div class="modal fade" id="addReportModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/reports/store') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ri-file-add-line me-2"></i>Add Daily Report
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Employee <span class="text-danger">*</span></label>
                        <select name="employee_id" id="modal_employee_id" class="select2-select" required>
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['empName']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="report_date" class="form-control" required max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Project <span class="text-danger">*</span></label>
                        <select name="project_id" id="modal_project_id" class="select2-select" required>
                            <option value="">Select Project</option>
                            <?php foreach ($projects as $proj): ?>
                                <option value="<?= $proj['id'] ?>"><?= htmlspecialchars($proj['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Hours <span class="text-danger">*</span></label>
                            <input type="number" name="hours" class="form-control" step="0.5" min="0.5" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Work Type</label>
                            <select name="work_type" class="form-select">
                                <option value="Tech">Tech</option>
                                <option value="Social Media">Social Media</option>
                                <option value="AMC">AMC</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Task Description <span class="text-danger">*</span></label>
                        <textarea name="task_description" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                        <i class="ri-save-line me-1"></i> Add Report
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ── Mobile Filter Modal ── -->
<div class="modal fade" id="rpFilterModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="GET" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="ri-filter-3-line me-2"></i>Filter Reports
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Employee</label>
                    <select name="employee_id" id="fm_employee_id" class="select2-select">
                        <option value="">All Employees</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= $emp['id'] ?>" <?= ($selectedEmployee == $emp['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($emp['empName']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Month</label>
                    <input type="month" name="month" class="form-control" value="<?= $selectedMonth ?>">
                </div>
                <div class="rp-fm-sep"><span>OR</span></div>
                <div class="mb-1">
                    <label class="form-label">Specific Date</label>
                    <input type="date" name="date" class="form-control" value="<?= $selectedDate ?>">
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?= base_url('admin/reports') ?>" class="btn btn-light rounded-pill px-4">
                    <i class="ri-refresh-line me-1"></i> Reset
                </a>
                <button type="submit" class="btn btn-dark rounded-pill px-4 fw-bold">
                    <i class="ri-filter-3-line me-1"></i> Apply Filter
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/select2/js/select2.min.js') ?>"></script>
<script>
$(document).ready(function() {
    $('#filter_employee_id').select2({
        placeholder: 'All Employees',
        width: 'resolve'
    });

    $('#modal_employee_id').select2({
        dropdownParent: $('#addReportModal'),
        placeholder: 'Select Employee',
        width: '100%'
    });

    $('#modal_project_id').select2({
        dropdownParent: $('#addReportModal'),
        placeholder: 'Select Project',
        width: '100%'
    });

    $('#fm_employee_id').select2({
        dropdownParent: $('#rpFilterModal'),
        placeholder: 'All Employees',
        width: '100%'
    });
});
</script>
<?= $this->endSection() ?>
