<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<style>
/* ══════════════════════════════════════════════════════════════
   Attendance Reports — Modern UI
══════════════════════════════════════════════════════════════ */
:root {
    --ar-dark:   #0d1b2a;
    --ar-dark2:  #0f3460;
    --ar-border: #e4e8f0;
    --ar-radius: 16px;
    --ar-card:   #ffffff;
}

.ar-root { padding: 4px 0 48px; }

/* ── Page Header ── */
.ar-page-head {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border-radius: var(--ar-radius);
    padding: 22px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
    box-shadow: 0 4px 24px rgba(13,27,42,.18);
}
.ar-page-title {
    font-size: 22px;
    font-weight: 900;
    color: #fff;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.ar-page-sub { font-size: 15px; color: rgba(255,255,255,.55); margin-top: 3px; }

/* ── Stat chips ── */
.ar-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
    margin-bottom: 20px;
}
@media (min-width: 576px) {
    .ar-stats { grid-template-columns: repeat(3, 1fr); }
    
}
@media (min-width: 992px) {
    .ar-stats { grid-template-columns: repeat(5, 1fr); }
}
.ar-stat {
    background: #fff;
    border: 1px solid var(--ar-border);
    border-radius: 14px;
    padding: 12px 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
    min-width: 0;
}
.ar-stat-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.ar-stat-num { font-size: 20px; font-weight: 900; line-height: 1; text-align:center;}
.ar-stat-lbl { font-size: 10px; font-weight: 700; color: #8898aa; text-align:center; text-transform: uppercase; letter-spacing: .4px; }

/* ── Employee summary chips ── */
.ar-emp-chips {
    display: grid;
    grid-template-columns: repeat(1, 1fr);
    gap: 12px;
    margin-bottom: 20px;
}
@media (min-width: 576px) {
    .ar-emp-chips { grid-template-columns: repeat(2, 1fr); }
}
@media (min-width: 768px) {
    .ar-emp-chips { grid-template-columns: repeat(3, 1fr); }
}
@media (min-width: 992px) {
    .ar-emp-chips { grid-template-columns: repeat(4, 1fr); }
}
@media (min-width: 1200px) {
    .ar-emp-chips { grid-template-columns: repeat(5, 1fr); }
}
.ar-emp-chip {
    background: #fff;
    border: 1px solid var(--ar-border);
    border-radius: 14px;
    padding: 12px 18px;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
    min-width: 0;
}
.ar-emp-chip-name { font-size: 15.5px; font-weight: 800; color: var(--ar-dark); margin-bottom: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ar-emp-chip-late { font-size: 24px; font-weight: 900; color: #ef4444; line-height: 1; }
.ar-emp-chip-late-lbl { font-size: 13px; color: #8898aa; font-weight: 700; text-transform: uppercase; }
.ar-emp-chip-badges { display: flex; flex-direction: column; gap: 3px; margin-top: 6px; }
.ar-emp-badge {
    display: inline-flex; align-items: center; gap: 5px;
    border-radius: 20px; padding: 3px 10px; font-size: 13.5px; font-weight: 700;
}
.ar-emp-badge-info    { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
.ar-emp-badge-warning { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
.ar-emp-badge-present { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }

/* ── Filter bar (desktop) ── */
.ar-filter-bar {
    background: var(--ar-card);
    border: 1px solid var(--ar-border);
    border-radius: var(--ar-radius);
    padding: 14px 18px;
    margin-bottom: 20px;
    display: flex;
    align-items: flex-end;
    gap: 12px;
    flex-wrap: wrap;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
}
.ar-filter-group { display: flex; flex-direction: column; gap: 5px; }
.ar-filter-lbl {
    font-size: 13px; font-weight: 700; text-transform: uppercase;
    letter-spacing: .04em; color: #94a3b8;
}
.ar-filter-bar select {
    height: 38px; border-radius: 9px; border: 1px solid #dee2e6;
    font-size: 15px; padding: 0 12px; background: #f8fafc; color: #374151;
    transition: border-color .15s, box-shadow .15s;
    min-width: 170px;
}
.ar-filter-bar select:focus {
    outline: none; border-color: var(--ar-dark2); box-shadow: 0 0 0 3px rgba(15,52,96,.12);
    background: #fff;
}
.ar-filter-btn {
    height: 38px; border-radius: 9px; font-size: 15px;
    padding: 0 20px; font-weight: 700; border: none; cursor: pointer; white-space: nowrap;
    transition: all .18s; display: inline-flex; align-items: center; gap: 6px;
}
.ar-filter-btn-primary { background: linear-gradient(135deg, #0d1b2a, #0f3460); color: #fff; }
.ar-filter-btn-primary:hover { filter: brightness(1.1); }
.ar-filter-btn-reset { background: #f1f5f9; color: #000; text-decoration: none; }
.ar-filter-btn-reset:hover { background: #e2e8f0; color: #374151; }

/* ── Mobile filter trigger row ── */
.ar-filter-trigger-row {
    display: none;
    align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 16px;
}
.ar-filter-open-btn {
    display: inline-flex; align-items: center; gap: 7px;
    background: #fff; border: 1.5px solid var(--ar-border);
    border-radius: 10px; padding: 8px 16px;
    font-size: 15px; font-weight: 700; color: #374151;
    cursor: pointer; position: relative;
}
.ar-filter-open-btn.has-filter { border-color: #3b82f6; color:#1d4ed8; }
.ar-filter-dot {
    width: 8px; height: 8px; border-radius: 50%; background: #3b82f6;
    position: absolute; top: -3px; right: -3px;
}
.ar-active-filters { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.ar-active-chip {
    display: inline-flex; align-items: center; gap: 4px;
    background: #eff6ff; color:#1d4ed8; border: 1px solid #bfdbfe;
    border-radius: 20px; padding: 3px 10px; font-size: 13.5px; font-weight: 600;
}
.ar-reset-link { font-size: 14px; color: #ef4444; font-weight: 700; text-decoration: none; }
.ar-reset-link:hover { text-decoration: underline; }

/* ── Table card ── */
.ar-card {
    background: var(--ar-card);
    border: 1px solid var(--ar-border);
    border-radius: 14px;
    box-shadow: 0 2px 14px rgba(13,27,42,.06);
    overflow: hidden;
}
.ar-card-header {
    padding: 14px 18px;
    border-bottom: 1px solid var(--ar-border);
    display: flex; align-items: center; justify-content: space-between;
}
.ar-card-title { font-size: 17px; font-weight: 800; color: var(--ar-dark); margin: 0; }

/* ── Table ── */
.ar-table { width: 100%; border-collapse: collapse; }
.ar-table thead tr {
    background: #f8fafd;
    border-bottom: 2px solid var(--ar-border);
}
.ar-table thead th {
    padding: 11px 14px;
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: #8898aa;
    white-space: nowrap;
}
.ar-table tbody tr { border-bottom: 1px solid #f1f5f9; transition: background .14s; }
.ar-table tbody tr:last-child { border-bottom: none; }
.ar-table tbody tr:hover { background: #f8fafd; }
.ar-table tbody td { padding: 11px 14px; font-size: 15.5px; color: #334155; vertical-align: middle; }

.ar-emp-name  { font-weight: 700; color: var(--ar-dark); font-size: 15.5px; }
.ar-emp-desg  { font-size: 13.5px; color: #94a3b8; margin-top: 1px; }

/* ── Status badges ── */
.ar-badge {
    display: inline-flex; align-items: center; gap: 4px;
    border-radius: 20px; padding: 3px 11px;
    font-size: 13.5px; font-weight: 700; white-space: nowrap;
}
.ar-badge-success  { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.ar-badge-warning  { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
.ar-badge-danger   { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
.ar-badge-info     { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
.ar-badge-secondary{ background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

/* ── Action icon buttons ── */
.ar-btn-review {
    width: 30px; height: 30px; border-radius: 8px; border: none; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 16px; transition: all .15s; text-decoration: none;
    background: #e0f2fe; color: #0369a1;
}
.ar-btn-review:hover { background: #bae6fd; color: #0284c7; }

/* ── Mobile attendance cards ── */
.ar-mobile-list { display: none; padding: 12px; }
.ar-mc {
    background: #fff; border: 1px solid var(--ar-border);
    border-radius: 14px; padding: 14px 16px; margin-bottom: 12px;
    box-shadow: 0 2px 8px rgba(13,27,42,.05);
}
.ar-mc-top {
    display: flex; align-items: center; justify-content: space-between;
    gap: 10px; margin-bottom: 10px;
}
.ar-mc-date-badge {
    display: inline-flex; flex-direction: column; align-items: center;
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    color: #fff; border-radius: 10px; padding: 6px 12px;
    min-width: 64px; text-align: center;
}
.ar-mc-date-day   { font-size: 17px; font-weight: 900; line-height: 1; }
.ar-mc-date-month { font-size: 12px; font-weight: 700; opacity: .75; margin-top: 2px; letter-spacing: .4px; text-transform: uppercase; }
.ar-mc-date-week  { font-size: 12px; opacity: .6; margin-top: 1px; }
.ar-mc-emp-block  { flex: 1; min-width: 0; }
.ar-mc-emp-name   { font-size: 16px; font-weight: 800; color: #0d1b2a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ar-mc-emp-desg   { font-size: 14px; color: #94a3b8; margin-top: 2px; }
.ar-mc-checkin    {
    display: inline-flex; align-items: center; gap: 5px;
    background: #eff6ff; color:#1d4ed8; border: 1px solid #bfdbfe;
    border-radius: 20px; padding: 4px 11px; font-size: 14px; font-weight: 700;
    white-space: nowrap; flex-shrink: 0;
}
.ar-mc-badges { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 8px; }
.ar-mc-reason {
    font-size: 14px; color: #000; background: #f8fafc;
    border-radius: 8px; padding: 7px 10px; line-height: 1.5;
    margin-bottom: 8px;
}
.ar-mc-foot { display: flex; justify-content: flex-end; }

/* ── Empty state ── */
.ar-empty { text-align: center; padding: 56px 20px; color: #94a3b8; }
.ar-empty i { font-size: calc(3rem + 2px); display: block; margin-bottom: 12px; opacity: .35; }
.ar-empty-title { font-size: 17px; font-weight: 700; color: #000; margin-bottom: 4px; }
.ar-empty-sub { font-size: 15px; }

/* ── Modals ── */
.ar-modal .modal-content {
    border-radius: 20px; border: none;
    box-shadow: 0 24px 64px rgba(0,0,0,.16);
    overflow: hidden;
}
.ar-modal .modal-header {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border: none; padding: 20px 24px;
    border-radius: 20px 20px 0 0;
}
.ar-modal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
.ar-modal .btn-close    { filter: brightness(0) invert(1); }
.ar-modal .modal-body   { padding: 24px; }
.ar-modal .form-label   { font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #000; }
.ar-modal .form-control,
.ar-modal .form-select  { border-radius: 9px; border: 1.5px solid #e2e8f0; font-size: 15.5px; padding: 9px 12px; transition: border-color .15s; }
.ar-modal .form-control:focus,
.ar-modal .form-select:focus { border-color: #0f3460; box-shadow: 0 0 0 3px rgba(15,52,96,.12); }
.ar-modal .modal-footer { padding: 16px 24px; background: #f8fafd; border-top: 1px solid var(--ar-border); }

/* ── Filter Modal ── */
#arFilterModal .modal-content { border-radius: 18px; border: none; box-shadow: 0 20px 60px rgba(0,0,0,.15); overflow: hidden; }
#arFilterModal .modal-header {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border: none; padding: 18px 24px; border-radius: 18px 18px 0 0;
}
#arFilterModal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
#arFilterModal .btn-close { filter: brightness(0) invert(1); opacity: .85; }
#arFilterModal .modal-body { padding: 20px 24px; }
#arFilterModal .form-label { font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #000; margin-bottom: 6px; }
#arFilterModal .form-select { border-radius: 9px; border: 1.5px solid #e2e8f0; font-size: 15.5px; padding: 9px 12px; background: #f8fafc; }
#arFilterModal .modal-footer { padding: 16px 24px; background: #f8fafd; border-top: 1px solid var(--ar-border); gap: 10px; }

/* ── Responsive ── */
@media (max-width: 767.98px) {
    .ar-page-head  { padding: 16px 18px; border-radius: 14px; margin-bottom: 16px; }
    .ar-page-title { font-size: 19px; }
    .ar-page-sub   { font-size: 14px; }

    /* Swap filter bar for trigger */
    .ar-filter-bar         { display: none !important; }
    .ar-filter-trigger-row { display: flex !important; }

    /* Swap table for cards */
    .ar-desktop-table { display: none; }
    .ar-mobile-list   { display: block; }

    .ar-card { border-radius: 14px; }
    .ar-card-header { flex-direction: column; align-items: flex-start; gap: 4px; }
}
@media (min-width: 768px) {
    .ar-mobile-list        { display: none; }
    .ar-filter-trigger-row { display: none !important; }
}
</style>

<div class="ar-root">

    <!-- ── Page Header ── -->
    <div class="ar-page-head">
        <div>
            <h4 class="ar-page-title">
                <i class="ri-time-line" style="opacity:.85;"></i>
                Late Login Reports
            </h4>
            <p class="ar-page-sub">Monitor late arrivals, weekend work, and holiday attendance</p>
        </div>
    </div>

    <!-- ── Stat Chips ── -->
    <?php
        $totalRecords     = count($reports);
        $lateCount        = 0;
        $onTimeCount      = 0;
        $weekendWorkCount = 0;
        $holidayWorkCount = 0;

        $_holidayMapStats = [];
        if (isset($holidays)) {
            foreach ($holidays as $h) {
                $_holidayMapStats[$h['holiday_date']] = $h['title'];
            }
        }
        foreach ($reports as $_r) {
            $_day  = date('N', strtotime($_r['attendance_date']));
            $_isWknd = ($_day >= 6);
            $_isHol  = isset($_holidayMapStats[$_r['attendance_date']]);
            if ($_isWknd)       { $weekendWorkCount++; }
            elseif ($_isHol)    { $holidayWorkCount++; }
            elseif ($_r['status'] === 'Late') { $lateCount++; }
            else                { $onTimeCount++; }
        }
    ?>
    <div class="ar-stats">
        <div class="ar-stat">
            <span class="ar-stat-dot" style="background:#3b82f6;"></span>
            <div>
                <div class="ar-stat-num" style="color:#1d4ed8;"><?= $totalRecords ?></div>
                <div class="ar-stat-lbl">Total Logs</div>
            </div>
        </div>
        <div class="ar-stat">
            <span class="ar-stat-dot" style="background:#10b981;"></span>
            <div>
                <div class="ar-stat-num" style="color:#10b981;"><?= $onTimeCount ?></div>
                <div class="ar-stat-lbl">On Time</div>
            </div>
        </div>
        <div class="ar-stat">
            <span class="ar-stat-dot" style="background:#ef4444;"></span>
            <div>
                <div class="ar-stat-num" style="color:#ef4444;"><?= $lateCount ?></div>
                <div class="ar-stat-lbl">Late</div>
            </div>
        </div>
        <div class="ar-stat">
            <span class="ar-stat-dot" style="background:#0ea5e9;"></span>
            <div>
                <div class="ar-stat-num" style="color:#0ea5e9;"><?= $weekendWorkCount ?></div>
                <div class="ar-stat-lbl">Weekend Work</div>
            </div>
        </div>
        <div class="ar-stat">
            <span class="ar-stat-dot" style="background:#f59e0b;"></span>
            <div>
                <div class="ar-stat-num" style="color:#f59e0b;"><?= $holidayWorkCount ?></div>
                <div class="ar-stat-lbl">Holiday Work</div>
            </div>
        </div>
    </div>

    <!-- ── Filter Bar (desktop) ── -->
    <form method="GET" class="ar-filter-bar">
        <div class="ar-filter-group">
            <span class="ar-filter-lbl">Month</span>
            <select name="month">
                <?php for($m=1; $m<=12; $m++): ?>
                    <option value="<?= $m ?>" <?= $selectedMonth == $m ? 'selected' : '' ?>>
                        <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="ar-filter-group">
            <span class="ar-filter-lbl">Year</span>
            <select name="year">
                <?php for($y=date('Y'); $y>=2020; $y--): ?>
                    <option value="<?= $y ?>" <?= $selectedYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="ar-filter-group">
            <span class="ar-filter-lbl">Employee</span>
            <select name="employee_id" style="min-width:200px;">
                <option value="">All Employees</option>
                <?php foreach ($employees as $emp): ?>
                    <option value="<?= $emp['id'] ?>" <?= $selectedEmployee == $emp['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ar-filter-group" style="justify-content:flex-end;">
            <button type="submit" class="ar-filter-btn ar-filter-btn-primary">
                <i class="ri-filter-3-line"></i> Filter
            </button>
        </div>
    </form>

    <!-- ── Mobile Filter Trigger ── -->
    <?php
        $hasFilter = $selectedEmployee || ($selectedMonth != date('n')) || ($selectedYear != date('Y'));
        $selectedMonthName = date('F', mktime(0,0,0,$selectedMonth,1));
        $selectedEmpName   = '';
        foreach ($employees as $e) {
            if ($e['id'] == $selectedEmployee) {
                $selectedEmpName = $e['first_name'] . ' ' . $e['last_name'];
                break;
            }
        }
    ?>
    <div class="ar-filter-trigger-row">
        <button type="button" class="ar-filter-open-btn <?= $hasFilter ? 'has-filter' : '' ?>"
                data-bs-toggle="modal" data-bs-target="#arFilterModal">
            <i class="ri-filter-3-line"></i> Filter
            <?php if ($hasFilter): ?><span class="ar-filter-dot"></span><?php endif; ?>
        </button>
        <div class="ar-active-filters">
            <span class="ar-active-chip"><i class="ri-calendar-line"></i> <?= $selectedMonthName ?> <?= $selectedYear ?></span>
            <?php if ($selectedEmpName): ?>
                <span class="ar-active-chip"><i class="ri-user-line"></i> <?= htmlspecialchars($selectedEmpName) ?></span>
            <?php endif; ?>
            <?php if ($hasFilter): ?>
                <a href="<?= base_url('admin/attendance/reports') ?>" class="ar-reset-link">Reset</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Per-Employee Summary Chips ── -->
    <?php
        $hasVisibleStats = false;
        foreach ($stats as $stat) {
            if ($stat['total_late'] > 0 || $selectedEmployee) { $hasVisibleStats = true; break; }
        }
    ?>
    <?php if ($hasVisibleStats): ?>
    <div class="ar-emp-chips">
        <?php foreach ($stats as $stat): ?>
            <?php if ($stat['total_late'] > 0 || $selectedEmployee): ?>
            <div class="ar-emp-chip">
                <div class="ar-emp-chip-name" title="<?= htmlspecialchars($stat['empName']) ?>"><?= htmlspecialchars($stat['empName']) ?></div>
                <div>
                    <span class="ar-emp-chip-late"><?= $stat['total_late'] ?></span>
                    <span class="ar-emp-chip-late-lbl"> Late</span>
                </div>
                <div class="ar-emp-chip-badges">
                    <?php if($stat['total_weekend_work'] > 0): ?>
                        <span class="ar-emp-badge ar-emp-badge-info">
                            <i class="ri-calendar-line"></i> Weekend Work: <strong><?= $stat['total_weekend_work'] ?></strong>
                        </span>
                    <?php endif; ?>
                    <?php if($stat['total_holiday_work'] > 0): ?>
                        <span class="ar-emp-badge ar-emp-badge-warning">
                            <i class="ri-star-smile-line"></i> Holiday Work: <strong><?= $stat['total_holiday_work'] ?></strong>
                        </span>
                    <?php endif; ?>
                    <span class="ar-emp-badge ar-emp-badge-present">
                        <i class="ri-checkbox-circle-line"></i> Present: <strong><?= $stat['total_present'] ?> days</strong>
                    </span>
                </div>
            </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- ── Attendance Logs Table ── -->
    <div class="ar-card">
        <div class="ar-card-header">
            <h5 class="ar-card-title"><i class="ri-list-check-2 me-2" style="color:#1d4ed8;"></i>Attendance Logs</h5>
            <span style="font-size:14px;color:#94a3b8;font-weight:600;"><?= $totalRecords ?> record<?= $totalRecords !== 1 ? 's' : '' ?></span>
        </div>

        <!-- Desktop table -->
        <div class="ar-desktop-table table-responsive">
            <table class="ar-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Employee</th>
                        <th>Check-In Time</th>
                        <th>Status</th>
                        <th>Justification</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $holidayMap = [];
                        if (isset($holidays)) {
                            foreach ($holidays as $h) {
                                $holidayMap[$h['holiday_date']] = $h['title'];
                            }
                        }
                    ?>
                    <?php if (empty($reports)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="ar-empty">
                                    <i class="ri-time-line"></i>
                                    <div class="ar-empty-title">No Records Found</div>
                                    <p class="ar-empty-sub">Try adjusting the filters above to see attendance logs.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reports as $log): ?>
                            <tr>
                                <td style="white-space:nowrap;font-weight:600;color:var(--ar-dark);">
                                    <?= date('M d, Y', strtotime($log['attendance_date'])) ?>
                                    <div style="font-size:13px;color:#94a3b8;font-weight:500;"><?= date('l', strtotime($log['attendance_date'])) ?></div>
                                </td>
                                <td>
                                    <div class="ar-emp-name"><?= htmlspecialchars($log['first_name'] . ' ' . $log['last_name']) ?></div>
                                    <div class="ar-emp-desg"><?= htmlspecialchars($log['empDesignation']) ?></div>
                                </td>
                                <td style="font-weight:700;color:var(--ar-dark);white-space:nowrap;">
                                    <i class="ri-time-line me-1" style="color:#1d4ed8;"></i><?= date('h:i A', strtotime($log['check_in_time'])) ?>
                                </td>
                                <td>
                                    <?php
                                    $date      = $log['attendance_date'];
                                    $dayOfWeek = date('N', strtotime($date));
                                    $isWeekend = ($dayOfWeek >= 6);
                                    $isHoliday = isset($holidayMap[$date]);

                                    $badgeClass = 'ar-badge-secondary';
                                    $statusText = $log['status'];
                                    $statusIcon = 'ri-checkbox-blank-circle-line';

                                    if ($isHoliday) {
                                        $badgeClass = 'ar-badge-warning';
                                        $statusText = 'Holiday Work';
                                        $statusIcon = 'ri-star-smile-line';
                                    } elseif ($isWeekend) {
                                        $badgeClass = 'ar-badge-info';
                                        $statusText = 'Weekend Work';
                                        $statusIcon = 'ri-calendar-line';
                                    } else {
                                        switch($log['status']) {
                                            case 'On Time':
                                                $badgeClass = 'ar-badge-success';
                                                $statusIcon = 'ri-checkbox-circle-line';
                                                break;
                                            case 'Grace Period':
                                                $badgeClass = 'ar-badge-warning';
                                                $statusIcon = 'ri-timer-line';
                                                break;
                                            case 'Late':
                                                $badgeClass = 'ar-badge-danger';
                                                $statusIcon = 'ri-alarm-warning-line';
                                                break;
                                        }
                                    }
                                    ?>
                                    <span class="ar-badge <?= $badgeClass ?>"
                                          <?php if($isHoliday) echo 'title="'.$holidayMap[$date].'" data-bs-toggle="tooltip"'; ?>>
                                        <i class="<?= $statusIcon ?>"></i> <?= $statusText ?>
                                    </span>

                                    <?php if($log['status'] == 'Late'): ?>
                                        <?php if($log['approval_status'] == 'Approved'): ?>
                                            <span class="ar-badge ar-badge-success ms-1"><i class="ri-shield-check-line"></i> Justified</span>
                                        <?php elseif($log['approval_status'] == 'Rejected'): ?>
                                            <span class="ar-badge ar-badge-danger ms-1"><i class="ri-close-circle-line"></i> Rejected</span>
                                        <?php elseif($log['approval_status'] == 'Pending'): ?>
                                            <span class="ar-badge ar-badge-warning ms-1"><i class="ri-time-line"></i> Pending Review</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($log['late_reason']): ?>
                                        <span class="d-block text-truncate" style="max-width:160px;font-size:14.5px;color:#000;" title="<?= htmlspecialchars($log['late_reason']) ?>">
                                            <?= htmlspecialchars($log['late_reason']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#cbd5e1;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($log['status'] === 'Late' && ($log['approval_status'] == 'Pending' || $log['late_reason'])): ?>
                                        <button class="ar-btn-review" data-bs-toggle="modal" data-bs-target="#actionModal<?= $log['id'] ?>" title="Review Justification">
                                            <i class="ri-eye-line"></i>
                                        </button>
                                    <?php else: ?>
                                        <span style="color:#cbd5e1;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile cards -->
        <div class="ar-mobile-list">
            <?php if (empty($reports)): ?>
                <div class="ar-empty">
                    <i class="ri-time-line"></i>
                    <div class="ar-empty-title">No Records Found</div>
                    <p class="ar-empty-sub">Try adjusting the filters to see attendance logs.</p>
                </div>
            <?php else: ?>
                <?php
                    $holidayMap = [];
                    if (isset($holidays)) {
                        foreach ($holidays as $h) { $holidayMap[$h['holiday_date']] = $h['title']; }
                    }
                ?>
                <?php foreach ($reports as $log): ?>
                    <?php
                        $date      = $log['attendance_date'];
                        $dayOfWeek = date('N', strtotime($date));
                        $isWeekend = ($dayOfWeek >= 6);
                        $isHoliday = isset($holidayMap[$date]);

                        $badgeClass = 'ar-badge-secondary';
                        $statusText = $log['status'];
                        $statusIcon = 'ri-checkbox-blank-circle-line';

                        if ($isHoliday) {
                            $badgeClass = 'ar-badge-warning';
                            $statusText = 'Holiday Work';
                            $statusIcon = 'ri-star-smile-line';
                        } elseif ($isWeekend) {
                            $badgeClass = 'ar-badge-info';
                            $statusText = 'Weekend Work';
                            $statusIcon = 'ri-calendar-line';
                        } else {
                            switch($log['status']) {
                                case 'On Time':
                                    $badgeClass = 'ar-badge-success';
                                    $statusIcon = 'ri-checkbox-circle-line';
                                    break;
                                case 'Grace Period':
                                    $badgeClass = 'ar-badge-warning';
                                    $statusIcon = 'ri-timer-line';
                                    break;
                                case 'Late':
                                    $badgeClass = 'ar-badge-danger';
                                    $statusIcon = 'ri-alarm-warning-line';
                                    break;
                            }
                        }
                        $hasReviewAction = ($log['status'] === 'Late' && ($log['approval_status'] == 'Pending' || $log['late_reason']));
                    ?>
                    <div class="ar-mc">
                        <div class="ar-mc-top">
                            <div class="ar-mc-date-badge">
                                <span class="ar-mc-date-day"><?= date('d', strtotime($date)) ?></span>
                                <span class="ar-mc-date-month"><?= date('M Y', strtotime($date)) ?></span>
                                <span class="ar-mc-date-week"><?= date('D', strtotime($date)) ?></span>
                            </div>
                            <div class="ar-mc-emp-block">
                                <div class="ar-mc-emp-name"><?= htmlspecialchars($log['first_name'] . ' ' . $log['last_name']) ?></div>
                                <div class="ar-mc-emp-desg"><?= htmlspecialchars($log['empDesignation']) ?></div>
                            </div>
                            <span class="ar-mc-checkin">
                                <i class="ri-time-line"></i>
                                <?= date('h:i A', strtotime($log['check_in_time'])) ?>
                            </span>
                        </div>

                        <div class="ar-mc-badges">
                            <span class="ar-badge <?= $badgeClass ?>"
                                  <?php if($isHoliday) echo 'title="'.$holidayMap[$date].'"'; ?>>
                                <i class="<?= $statusIcon ?>"></i> <?= $statusText ?>
                            </span>
                            <?php if($log['status'] == 'Late'): ?>
                                <?php if($log['approval_status'] == 'Approved'): ?>
                                    <span class="ar-badge ar-badge-success"><i class="ri-shield-check-line"></i> Justified</span>
                                <?php elseif($log['approval_status'] == 'Rejected'): ?>
                                    <span class="ar-badge ar-badge-danger"><i class="ri-close-circle-line"></i> Rejected</span>
                                <?php elseif($log['approval_status'] == 'Pending'): ?>
                                    <span class="ar-badge ar-badge-warning"><i class="ri-time-line"></i> Pending Review</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <?php if($log['late_reason']): ?>
                            <div class="ar-mc-reason">
                                <i class="ri-chat-1-line me-1" style="color:#94a3b8;"></i><?= htmlspecialchars($log['late_reason']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($hasReviewAction): ?>
                            <div class="ar-mc-foot">
                                <button class="btn btn-sm rounded-pill px-3 fw-bold"
                                        style="background:#e0f2fe;color:#0369a1;border:none;font-size:14.5px;"
                                        data-bs-toggle="modal" data-bs-target="#actionModal<?= $log['id'] ?>">
                                    <i class="ri-eye-line me-1"></i> Review
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

</div><!-- /ar-root -->

<!-- ── Review Modals (shared desktop + mobile) ── -->
<?php
    $holidayMap = [];
    if (isset($holidays)) {
        foreach ($holidays as $h) { $holidayMap[$h['holiday_date']] = $h['title']; }
    }
    foreach ($reports as $log):
        if (!($log['status'] === 'Late' && ($log['approval_status'] == 'Pending' || $log['late_reason']))) continue;
?>
<div class="modal fade ar-modal" id="actionModal<?= $log['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
        <form action="<?= base_url('admin/attendance/update') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ri-shield-check-line me-2"></i>Review Late Login
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?= $log['id'] ?>">

                    <div class="mb-3">
                        <label class="form-label">Employee Reason</label>
                        <textarea class="form-control" readonly rows="5"><?= nl2br(htmlspecialchars($log['late_reason'] ?? 'No reason provided.')) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Admin Remarks</label>
                        <textarea name="admin_remarks" class="form-control" rows="2" placeholder="Optional remarks..."><?= $log['admin_remarks'] ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">Decision</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="status" value="Approved" id="approve<?= $log['id'] ?>" required>
                            <label class="form-check-label fw-bold" style="color:#166534;font-size:15px;" for="approve<?= $log['id'] ?>">
                                <i class="ri-checkbox-circle-line me-1"></i>Approve (Justified)
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="status" value="Rejected" id="reject<?= $log['id'] ?>" required>
                            <label class="form-check-label fw-bold" style="color:#991b1b;font-size:15px;" for="reject<?= $log['id'] ?>">
                                <i class="ri-close-circle-line me-1"></i>Reject
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn rounded-pill px-5 fw-bold" style="background:linear-gradient(135deg,#0d1b2a,#0f3460);color:#fff;border:none;">
                        <i class="ri-save-line me-1"></i>Update Status
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<!-- ── Mobile Filter Modal ── -->
<div class="modal fade" id="arFilterModal" tabindex="-1">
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
                    <label class="form-label">Month</label>
                    <select name="month" class="form-select">
                        <?php for($m=1; $m<=12; $m++): ?>
                            <option value="<?= $m ?>" <?= $selectedMonth == $m ? 'selected' : '' ?>>
                                <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Year</label>
                    <select name="year" class="form-select">
                        <?php for($y=date('Y'); $y>=2020; $y--): ?>
                            <option value="<?= $y ?>" <?= $selectedYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="mb-1">
                    <label class="form-label">Employee</label>
                    <select name="employee_id" class="form-select">
                        <option value="">All Employees</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= $emp['id'] ?>" <?= $selectedEmployee == $emp['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?= base_url('admin/attendance/reports') ?>" class="btn btn-light rounded-pill px-4">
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
