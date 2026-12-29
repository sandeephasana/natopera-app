<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<link href="<?= base_url('assets/vendor/select2/css/select2.min.css') ?>" rel="stylesheet">

<style>
/* ══════════════════════════════════════════════════════════════
   Reports Calendar — Modern UI
══════════════════════════════════════════════════════════════ */
:root {
    --rc-dark:    #0d1b2a;
    --rc-dark2:   #0f3460;
    --rc-accent:  #0ea5e9;
    --rc-border:  #e4e8f0;
    --rc-radius:  16px;
    --rc-card:    #ffffff;
}

.rc-root { padding: 4px 0 48px; }

/* ── Page Header ── */
.rc-page-head {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border-radius: var(--rc-radius);
    padding: 12px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 12px;
    box-shadow: 0 4px 24px rgba(13,27,42,.18);
}
.rc-page-title {
    font-size: 21px;
    font-weight: 900;
    color: #fff;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.rc-page-title-icon {
    width: 36px; height: 36px;
    border-radius: 9px;
    background: rgba(255,255,255,.12);
    display: flex; align-items: center; justify-content: center;
    font-size: 19px; flex-shrink: 0;
}
.rc-page-sub { font-size: 14.5px; color: rgba(255,255,255,.55); margin-top: 2px; }
.rc-head-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.rc-btn-view {
    display: inline-flex; align-items: center; gap: 6px;
    border-radius: 22px; padding: 7px 16px;
    font-size: 14.5px; font-weight: 700; cursor: pointer;
    text-decoration: none; transition: all .18s; white-space: nowrap;
    border: 1.5px solid rgba(255,255,255,.25);
}
.rc-btn-view-ghost {
    background: rgba(255,255,255,.1); color: rgba(255,255,255,.85);
}
.rc-btn-view-ghost:hover { background: rgba(255,255,255,.2); color: #fff; }
.rc-btn-view-active {
    background: #fff; color: var(--rc-dark);
}
.rc-btn-view-active:hover { background: #f0f4ff; color: var(--rc-dark); }

/* ── Stat chips ── */
.rc-stats { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
.rc-stat {
    background: #fff;
    border: 1px solid var(--rc-border);
    border-radius: 12px;
    padding: 8px 16px;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
    min-width: 120px;
}
.rc-stat-icon {
    width: 32px; height: 32px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 17px; flex-shrink: 0;
}
.rc-stat-num { font-size: 20px; font-weight: 900; line-height: 1; }
.rc-stat-lbl { font-size: 12px; font-weight: 700; color: #8898aa; text-transform: uppercase; letter-spacing: .4px; }

/* ── Filter Bar ── */
.rc-filter-bar {
    background: var(--rc-card);
    border: 1px solid var(--rc-border);
    border-radius: var(--rc-radius);
    padding: 10px 16px;
    margin-bottom: 14px;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.rc-filter-btn {
    height: 38px; border-radius: 8px; font-size: 15px;
    padding: 0 20px; font-weight: 700; border: none; cursor: pointer; white-space: nowrap;
    transition: all .18s; display: inline-flex; align-items: center; gap: 7px;
    background: var(--accent-grad);
    color: #fff;
}
.rc-filter-btn:hover { filter: brightness(1.1); transform: translateY(-1px); }

.rc-filter-btn-reset {
    height: 38px; border-radius: 8px; font-size: 15px;
    padding: 0 20px; font-weight: 700; border: none; cursor: pointer; white-space: nowrap;
    transition: all .18s; display: inline-flex; align-items: center; gap: 7px;
    background: #f1f5f9; color: #000;
}
.rc-filter-btn-reset:hover { background: #e2e8f0; color: #374151; }

/* ── KPI group ── */
.rc-kpi-group {
    background: #f8f9fc;
    border: 1px solid #eaecf2;
    border-radius: 14px;
    padding: 0.75rem 1rem 1rem;
    margin-bottom: 12px;
}

/* ── Stat cards inside KPI group ── */
.rpt-stat-card { border: 1px solid #e9ecef; border-top: 3px solid transparent; border-radius: 10px; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.05); transition: transform .15s ease, box-shadow .15s ease; height: 100%; padding: 0.75rem 1rem; }
.rpt-stat-card:hover { transform: translateY(-3px); box-shadow: 0 6px 18px rgba(0,0,0,.10); }
.rpt-num  { font-size: calc(1.75rem + 2px); font-weight: 700; line-height: 1; color: #1f2937; margin-bottom: 4px; }
.rpt-lbl  { font-size: 12.5px; font-weight: 600; letter-spacing: .5px; color: #000; margin: 0; text-transform: uppercase; }
.rpt-foot { font-size: 13.5px; margin-top: 8px; padding-top: 8px; border-top: 1px solid #f3f4f6; }
.rpt-icon { width: 40px; height: 40px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.rpt-hours   { border-top-color: #0ea5e9; } .rpt-icon-hours   { background: rgba(99, 206, 255,.12); color: #0ea5e9; }
.rpt-late    { border-top-color: #f59e0b; } .rpt-icon-late    { background: rgba(245,158,11,.12); color: #f59e0b; }
.rpt-leave   { border-top-color: #0ea5e9; } .rpt-icon-leave   { background: rgba(14,165,233,.12); color: #0ea5e9; }
.rpt-missing { border-top-color: #ef4444; } .rpt-icon-missing { background: rgba(239,68,68,.12); color: #ef4444; }
.rpt-ot      { border-top-color: #22c55e; } .rpt-icon-ot      { background: rgba(34,197,94,.12); color: #22c55e; }

/* ── Project-hours section ── */
.ph-section { background: #fff; border: 1px solid #eaecf2; border-radius: 14px; padding: 1rem 1.25rem; margin-bottom: 16px; box-shadow: 0 2px 12px rgba(0,0,0,.04); }
.ph-header  { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px dashed #e4e8f0; flex-wrap: wrap; gap: 10px; }
.ph-title   { font-size: 15px; font-weight: 800; color: #1f2937; margin: 0; }
.ph-sub     { font-size: 13px; color: #000; margin: 0; }
.ph-body    { display: grid; grid-template-columns: 1fr 300px; gap: 20px; align-items: start; }
@media(max-width:820px){ .ph-body { grid-template-columns: 1fr; } }

.ph-row     { display: flex; align-items: center; gap: 10px; padding: 6px 0; border-bottom: 1px solid #f3f4f6; }
.ph-row:last-child { border-bottom: none; }
.ph-rank    { width: 20px; height: 20px; border-radius: 50%; background: #f3f4f6; color: #000; font-size: 12.5px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ph-rank-1  { background: #fef9c3; color: #854d0e; }
.ph-rank-2  { background: #f0f9ff; color: #0369a1; }
.ph-rank-3  { background: #f0fdf4; color: #166534; }
.ph-proj-name { font-size: 14.5px; font-weight: 700; color: #1f2937; flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ph-bar-wrap  { flex: 1; height: 6px; background: #f1f5f9; border-radius: 20px; overflow: hidden; min-width: 60px; }
.ph-bar       { height: 100%; border-radius: 20px; transition: width .6s ease; }
.ph-hrs       { font-size: 14px; font-weight: 800; color: #374151; white-space: nowrap; min-width: 40px; text-align: right; }
.ph-pct       { font-size: 12.5px; color: #000; white-space: nowrap; min-width: 32px; text-align: right; }
.ph-donut-wrap { display: flex; flex-direction: column; align-items: center; gap: 12px; }

/* ── Calendar Card ── */
.rc-cal-card {
    background: var(--rc-card);
    border: 1px solid var(--rc-border);
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 2px 14px rgba(13,27,42,.06);
    margin-bottom: 12px;
}
.rc-cal-card-head {
    background: linear-gradient(135deg, var(--rc-dark), var(--rc-dark2));
    padding: 12px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}
.rc-cal-card-title {
    font-size: 15.5px; font-weight: 800; color: #fff;
    margin: 0; display: flex; align-items: center; gap: 8px;
}
.rc-cal-month-badge {
    background: rgba(255,255,255,.15);
    color: rgba(255,255,255,.9);
    border-radius: 20px;
    padding: 3px 10px;
    font-size: 13px;
    font-weight: 700;
}

/* ── Calendar Grid ── */
.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 1px;
    background: #e4e8f0;
}
.calendar-header {
    background: #f1f5f9;
    font-size: 12.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .6px;
    color: #000;
    text-align: center;
    padding: 8px 6px;
}
.calendar-header.sun-col { color: #ef4444; }
.calendar-day {
    background: #fff;
    min-height: 110px;
    padding: 8px;
    position: relative;
    transition: background .12s;
}
.calendar-day:hover { background: #fafbff; }
.calendar-day-empty { background: #f8fafc; }
.day-weekend { background: #fdfdfd; }
.day-holiday { background: #fffbe6; }
.date-number {
    font-weight: 800;
    font-size: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px; height: 24px;
    border-radius: 50%;
    margin-bottom: 4px;
    color: #374151;
    line-height: 1;
}
.date-number.date-sun { color: #ef4444; }
.date-number.date-today {
    background: var(--accent-grad);
    color: #fff;
}
/* calendar-cell layout override; colors come from the global .ds-badge-holiday variant */
.ds-badge-holiday {
    border: 1px solid #fde68a;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    display: block;
    margin-bottom: 4px;
    white-space: normal;
    text-align: left;
    padding: 2px 5px;
    line-height: 1.3;
}
.cal-hours-bubble {
    background: linear-gradient(135deg, #e0f2fe, #bae6fd);
    color: #0c4a6e;
    border-radius: 8px;
    padding: 3px 6px;
    text-align: center;
    cursor: pointer;
    transition: transform .12s, box-shadow .12s;
    margin-top: 4px;
}
.cal-hours-bubble:hover { transform: translateY(-1px); box-shadow: 0 3px 10px rgba(99, 206, 255,.2); }
.cal-hours-val { font-size: 17px; font-weight: 900; line-height: 1; }
.cal-hours-lbl { font-size: 11.5px; font-weight: 600; color:#0369a1; opacity: .75; }
.cal-missing-pill {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
    display: block;
    padding: 2px 5px;
    margin-top: 4px;
    text-align: center;
}
.report-entry-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
    font-size: 12.5px;
    padding: 2px 4px;
    border-radius: 5px;
    cursor: pointer;
    margin-bottom: 2px;
    transition: background .1s;
}
.report-entry-row:hover { background: #f0f4ff; }
.report-entry-name {
    flex: 1; min-width: 0;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    color: #374151; font-weight: 600;
}
.report-entry-hrs {
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 5px;
    padding: 1px 4px;
    font-size: 12px;
    font-weight: 800;
    color: #374151;
    white-space: nowrap;
}
.att-section { margin-top: 4px; padding-top: 4px; border-top: 1px dashed #e4e8f0; }
.att-time { font-size: 11.5px; color: #000; margin-top: 1px; }

/* ── Detail Modal ── */
#reportDetailModal .modal-content {
    border-radius: 18px; border: none;
    box-shadow: 0 20px 60px rgba(0,0,0,.15);
}
#reportDetailModal .modal-header {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border-radius: 18px 18px 0 0;
    padding: 18px 24px;
    border-bottom: none;
}
#reportDetailModal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
#reportDetailModal .btn-close { filter: brightness(0) invert(1); opacity: .85; }
#reportDetailModal .modal-body { padding: 24px; }

/* ── Overflow modal ── */
.modal-content { border-radius: 14px; border: none; box-shadow: 0 12px 40px rgba(0,0,0,.12); }
.overflow-modal-header {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border-radius: 14px 14px 0 0;
    padding: 14px 18px;
    border-bottom: none;
}
.overflow-modal-header .modal-title { color: #fff; font-weight: 800; font-size: 16px; }
.overflow-modal-header .btn-close { filter: brightness(0) invert(1); opacity: .85; }

/* ── Mobile filter trigger ── */
.rc-filter-trigger-row {
    display: none;
    align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 14px;
}
.rc-filter-open-btn {
    display: inline-flex; align-items: center; gap: 7px;
    background: #fff; border: 1.5px solid var(--rc-border);
    border-radius: 10px; padding: 8px 16px;
    font-size: 15px; font-weight: 700; color: #374151;
    cursor: pointer; position: relative;
}
.rc-filter-open-btn.has-filter { border-color: #0ea5e9; color: #0ea5e9; }
.rc-filter-dot {
    width: 8px; height: 8px; border-radius: 50%; background: #0ea5e9;
    position: absolute; top: -3px; right: -3px;
}
.rc-active-filters { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.rc-active-chip {
    display: inline-flex; align-items: center; gap: 4px;
    background: #f0f4ff; color: #0ea5e9; border: 1px solid #dbe9f3;
    border-radius: 20px; padding: 3px 10px; font-size: 13.5px; font-weight: 600;
}
.rc-reset-link { font-size: 14px; color: #ef4444; font-weight: 700; text-decoration: none; }
.rc-reset-link:hover { text-decoration: underline; }

/* ── Responsive ── */
@media (max-width: 767.98px) {
    /* Header */
    .rc-page-head { padding: 14px 16px; border-radius: 12px; margin-bottom: 14px; }
    .rc-page-title { font-size: 18px; }
    .rc-page-sub { font-size: 13.5px; }
    .rc-page-title-icon { width: 28px; height: 28px; font-size: 15px; }
    .rc-btn-view { padding: 5px 10px; font-size: 13.5px; }

    /* Filter: hide bar, show trigger */
    .rc-filter-bar { display: none !important; }
    .rc-filter-trigger-row { display: flex !important; }

    /* KPI group */
    .rc-kpi-group { padding: 10px 10px 12px; }
    .rpt-stat-card { padding: 10px 12px; }
    .rpt-num { font-size: calc(1.35rem + 2px); }
    .rpt-foot { font-size: 13px; }
    .ph-body { grid-template-columns: 1fr; }
    #projectDonutChart { max-width: 230px !important; margin: 0 auto; }

    /* Calendar grid: compact cells */
    .calendar-header {
        font-size: 10.5px; padding: 5px 1px;
        letter-spacing: 0; font-weight: 800;
    }
    .calendar-day {
        min-height: 54px; padding: 4px 3px;
    }
    .date-number {
        font-size: 12.5px; width: 18px; height: 18px;
        margin-bottom: 2px;
    }

    /* Hide verbose items on mobile calendar cells */
    .ds-badge-holiday { display: none; }
    .report-entry-row { display: none !important; }
    .att-section { display: none; }
    .cal-hours-lbl { display: none; }
    .calendar-day .badge { font-size: 10.5px !important; padding: 1px 4px !important; border-radius: 4px !important; }
    a[data-bs-toggle="modal"][style*="font-size:13px"] { font-size: 11.5px !important; }

    /* Compact hours bubble */
    .cal-hours-bubble {
        padding: 2px 5px; border-radius: 5px; margin-top: 2px;
    }
    .cal-hours-val { font-size: 13.5px; }

    /* Compact missing pill */
    .cal-missing-pill {
        font-size: 10px; padding: 1px 3px; margin-top: 2px; border-radius: 4px;
    }
    .cal-missing-pill i { display: none; }
}

/* ── Select2 Theme Overrides ── */
.rc-filter-bar .select2-container {
    min-width: 280px;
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
    border-color: #0ea5e9 !important;
    box-shadow: 0 0 0 3px rgba(99, 206, 255,.12) !important;
    background: #fff !important;
}
.select2-dropdown {
    border: 1px solid var(--rc-border) !important;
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
    border-color: #0ea5e9 !important;
}
.select2-container--default .select2-results__option--highlighted {
    background-color: #0ea5e9 !important;
    color: #fff !important;
}
.select2-container--default .select2-results__option--selected {
    background-color: #f0f4ff !important;
    color: #0ea5e9 !important;
    font-weight: 600;
}
</style>

<div class="rc-root">

    <!-- ── Page Header ── -->
    <div class="rc-page-head">
        <div>
            <h1 class="rc-page-title">
                <span class="rc-page-title-icon"><i class="ri-calendar-2-line"></i></span>
                Monthly Report Calendar
            </h1>
            <p class="rc-page-sub">Visualise daily reports, attendance &amp; leave on a calendar grid</p>
        </div>
        <div class="rc-head-actions">
            <a href="<?= base_url('admin/reports') ?>" class="rc-btn-view rc-btn-view-ghost">
                <i class="ri-list-check-2"></i> List View
            </a>
            <a href="<?= base_url('admin/reports/calendar') ?>" class="rc-btn-view rc-btn-view-active">
                <i class="ri-calendar-event-line"></i> Calendar View
            </a>
        </div>
    </div>


    <!-- ── Filter Bar ── -->
    <form method="GET" class="rc-filter-bar">
        <select name="employee_id" id="filter_employee_id" class="select2-select">
            <option value="">Select Employee (Required for Stats)</option>
            <?php foreach ($employees as $emp): ?>
                <option value="<?= $emp['id'] ?>" <?= $selectedEmployee == $emp['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="month" name="month" value="<?= $selectedMonth ?>" style="height:38px;border-radius:8px;border:1px solid #dee2e6;font-size:15px;padding:0 12px;background:#f8fafc;width:160px;outline:none;">

        <button type="submit" class="rc-filter-btn">
            <i class="ri-filter-3-line me-1"></i> Filter
        </button>
        <a href="<?= base_url('admin/reports/calendar') ?>" class="rc-filter-btn-reset" style="display:inline-flex;align-items:center;text-decoration:none;line-height:1;">
            <i class="ri-refresh-line me-1"></i> Reset
        </a>
    </form>

    <!-- ── Mobile Filter Trigger ── -->
    <?php
        $rcEmpName = '';
        foreach ($employees as $e) {
            if ($e['id'] == $selectedEmployee) {
                $rcEmpName = $e['first_name'] . ' ' . $e['last_name'];
                break;
            }
        }
    ?>
    <div class="rc-filter-trigger-row">
        <button type="button" class="rc-filter-open-btn <?= $selectedEmployee ? 'has-filter' : '' ?>"
                data-bs-toggle="modal" data-bs-target="#rcFilterModal">
            <i class="ri-filter-3-line"></i> Filter
            <?php if ($selectedEmployee): ?><span class="rc-filter-dot"></span><?php endif; ?>
        </button>
        <div class="rc-active-filters">
            <?php if ($rcEmpName): ?>
                <span class="rc-active-chip"><i class="ri-user-line"></i> <?= htmlspecialchars($rcEmpName) ?></span>
            <?php endif; ?>
            <span class="rc-active-chip"><i class="ri-calendar-line"></i> <?= date('M Y', strtotime($selectedMonth.'-01')) ?></span>
            <?php if ($selectedEmployee): ?>
                <a href="<?= base_url('admin/reports/calendar') ?>" class="rc-reset-link">Reset</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($selectedEmployee): ?>

    <?php
        $avgHours = ($stats['submitted'] > 0)
            ? round($stats['totalWorkingHours'] / ($stats['submitted']+$stats['missing']), 1)
            : 0;
    ?>

    <!-- ── KPI Overview ── -->
    <div class="rc-kpi-group">
        <div class="d-flex align-items-center flex-wrap gap-2 mb-3 pb-2" style="border-bottom:1px dashed #e2e5ed;">
            <div style="width:32px;height:32px;border-radius:8px;background:rgba(99, 206, 255,.12);color:#0ea5e9;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">
                <i class="ri-bar-chart-line"></i>
            </div>
            <div>
                <p style="font-size:15px;font-weight:700;color:#374151;margin:0 0 2px;line-height:1;">Monthly Overview Based on Submitted Daily Reports</p>
                <span style="font-size:13px;color:#000;">
                    Attendance &amp; report metrics for selected employee &amp; month
                </span>
            </div>
            <div class="ms-auto d-flex align-items-center gap-2 flex-wrap">
                <span class="ds-badge rounded-pill px-3 py-2"
                      style="background:rgba(34,197,94,.12);color:#15803d;font-size:14px;font-weight:700;letter-spacing:.02em;"
                      title="Total hours ÷ submitted days (<?= $stats['totalWorkingHours'] ?>h ÷ <?= $stats['submitted'] + $stats['missing'] ?> days)">
                    <i class="ri-timer-flash-line me-1"></i>
                    Avg&nbsp;<?= $avgHours ?>h<span style="font-weight:500;opacity:.75;">/day</span>
                </span>
                 <div class="rc-stat">
            <div class="rc-stat-icon" style="background:rgba(99, 206, 255,.1);color:#0ea5e9;">
                <i class="ri-calendar-2-line"></i>
            </div>
            <div>
                <div class="rc-stat-num" style="color:#0ea5e9;"><?= date('M Y', strtotime($selectedMonth . '-01')) ?></div>
                <div class="rc-stat-lbl">Selected Month</div>
            </div>
        </div>
                <!-- <span class="ds-badge rounded-pill px-2 py-1" style="background:rgba(99, 206, 255,.1);color:#0ea5e9;font-size:13px;font-weight:600;">
                    <i class="ri-calendar-event-line me-1"></i><?= date('M Y', strtotime($selectedMonth . '-01')) ?>
                </span> -->
            </div>
        </div>

        <div class="row g-3">

            <!-- 1. Hours Reported -->
            <div class="col-xl col-md-4 col-sm-6">
                <div class="rpt-stat-card rpt-hours">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="rpt-num"><?= $stats['totalWorkingHours'] ?><small style="font-size:calc(1.1rem + 2px);">h</small></div>
                            <p class="rpt-lbl">Hours Reported</p>
                        </div>
                        <div class="rpt-icon rpt-icon-hours"><i class="ri-time-line"></i></div>
                    </div>
                    <div class="rpt-foot">
                        <i class="ri-file-list-3-line text-muted"></i>
                        <span class="text-muted">From <?= $stats['submitted'] ?> submitted report<?= $stats['submitted'] != 1 ? 's' : '' ?></span>
                    </div>
                </div>
            </div>

            <!-- 2. Late Logins -->
            <?php $latePct = $stats['totalWorkingDays'] > 0 ? round($stats['lateLogins'] / $stats['totalWorkingDays'] * 100) : 0; ?>
            <div class="col-xl col-md-4 col-sm-6">
                <div class="rpt-stat-card rpt-late">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="rpt-num"><?= $stats['lateLogins'] ?></div>
                            <p class="rpt-lbl">Late Logins</p>
                        </div>
                        <div class="rpt-icon rpt-icon-late"><i class="ri-alarm-warning-line"></i></div>
                    </div>
                    <div class="rpt-foot">
                        <?php if ($stats['lateLogins'] > 0): ?>
                            <i class="ri-error-warning-line text-warning"></i>
                            <span class="text-warning"><?= $latePct ?>% of <?= $stats['totalWorkingDays'] ?> working days</span>
                        <?php else: ?>
                            <i class="ri-checkbox-circle-line text-success"></i>
                            <span class="text-success">No late arrivals</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 3. Leaves Taken -->
            <div class="col-xl col-md-4 col-sm-6">
                <div class="rpt-stat-card rpt-leave">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="rpt-num"><?= ($stats['totalLeaveDays'] == (int)$stats['totalLeaveDays']) ? (int)$stats['totalLeaveDays'] : number_format((float)$stats['totalLeaveDays'], 1) ?></div>
                            <p class="rpt-lbl">Leaves Taken</p>
                        </div>
                        <div class="rpt-icon rpt-icon-leave"><i class="ri-flight-takeoff-line"></i></div>
                    </div>
                    <div class="rpt-foot">
                        <?php if ($stats['totalLeaveDays'] > 0): ?>
                            <i class="ri-calendar-check-line text-info"></i>
                            <span class="text-muted">Approved leave day<?= $stats['totalLeaveDays'] != 1 ? 's' : '' ?> this month</span>
                        <?php else: ?>
                            <i class="ri-checkbox-circle-line text-success"></i>
                            <span class="text-success">No leave taken</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 4. Missing Reports -->
            <div class="col-xl col-md-4 col-sm-6">
                <div class="rpt-stat-card rpt-missing">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="rpt-num"><?= $stats['missing'] ?></div>
                            <p class="rpt-lbl">Missing Reports</p>
                        </div>
                        <div class="rpt-icon rpt-icon-missing"><i class="ri-file-damage-line"></i></div>
                    </div>
                    <div class="rpt-foot">
                        <?php if ($stats['missing'] > 0): ?>
                            <i class="ri-error-warning-line text-danger"></i>
                            <span class="text-danger">Action needed &middot; <?= $stats['submitted'] ?>/<?= $stats['totalWorkingDays'] ?> submitted</span>
                        <?php else: ?>
                            <i class="ri-checkbox-circle-line text-success"></i>
                            <span class="text-success">All reports submitted</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 5. Overtime Hours -->
            <div class="col-xl col-md-4 col-sm-6">
                <div class="rpt-stat-card rpt-ot">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="rpt-num"><?= $stats['overtimeHours'] ?><small style="font-size:calc(1.1rem + 2px);">h</small></div>
                            <p class="rpt-lbl">Overtime Hours</p>
                        </div>
                        <div class="rpt-icon rpt-icon-ot"><i class="ri-flashlight-line"></i></div>
                    </div>
                    <div class="rpt-foot">
                        <?php if ($stats['overtimeHours'] > 0): ?>
                            <i class="ri-arrow-up-line text-success"></i>
                            <span class="text-success">Approved OT this month</span>
                        <?php else: ?>
                            <i class="ri-subtract-line text-muted"></i>
                            <span class="text-muted">No overtime recorded</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div><!-- /.row -->
    </div><!-- /.rc-kpi-group -->

    <?php
    /* ── Project-wise hours breakdown (computed from existing $reports) ───── */
    $projectHoursMap = [];
    $totalMonthHours = 0;
    foreach ($reports ?? [] as $r) {
        $pName = $r['project_name'];
        if (!isset($projectHoursMap[$pName])) {
            $projectHoursMap[$pName] = ['hours' => 0, 'entries' => 0];
        }
        $projectHoursMap[$pName]['hours']   += (float)$r['hours_worked'];
        $projectHoursMap[$pName]['entries'] += 1;
        $totalMonthHours += (float)$r['hours_worked'];
    }
    arsort($projectHoursMap); // Sort desc by hours (PHP sorts arrays by value, we need custom)
    uasort($projectHoursMap, fn($a,$b) => $b['hours'] <=> $a['hours']);
    ?>

    <?php if (!empty($projectHoursMap) && $selectedEmployee): ?>
    <?php
    // Palette for chart + bars — cycles through these
    $barColors = ['#06b6d4','#06b6d4','#10b981','#f59e0b','#f43f5e','#06b6d4','#64748b','#06b6d4'];
    $i = 0;
    $chartLabels = [];
    $chartValues = [];
    foreach ($projectHoursMap as $pName => $pd) {
        $chartLabels[] = $pName;
        $chartValues[] = round($pd['hours'], 1);
    }
    ?>

    <div class="ph-section">
        <div class="ph-header">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;border-radius:9px;background:rgba(99, 206, 255,.1);color:#0ea5e9;display:flex;align-items:center;justify-content:center;font-size:19px;flex-shrink:0;">
                    <i class="ri-pie-chart-2-line"></i>
                </div>
                <div>
                    <p class="ph-title"><i class="ri-layout-grid-line me-1" style="color:#0ea5e9;"></i>Project-wise Hours Breakdown</p>
                    <p class="ph-sub"><?= date('F Y', strtotime($selectedMonth.'-01')) ?> · <?= count($projectHoursMap) ?> project<?= count($projectHoursMap) !== 1 ? 's' : '' ?> · <?= $totalMonthHours ?>h total</p>
                </div>
            </div>
            <span style="background:rgba(99, 206, 255,.08);color:#0ea5e9;border-radius:20px;padding:5px 14px;font-size:14px;font-weight:700;">
                <i class="ri-briefcase-4-line me-1"></i><?= $totalMonthHours ?>h logged
            </span>
        </div>

        <div class="ph-body">
            <!-- Left: rank list with bars -->
            <div>
                <?php $rank = 1; foreach ($projectHoursMap as $pName => $pd):
                    $pct     = $totalMonthHours > 0 ? round($pd['hours'] / $totalMonthHours * 100) : 0;
                    $color   = $barColors[($rank - 1) % count($barColors)];
                    $rankCls = $rank <= 3 ? "ph-rank-$rank" : '';
                ?>
                <div class="ph-row">
                    <span class="ph-rank <?= $rankCls ?>"><?= $rank ?></span>
                    <span class="ph-proj-name" title="<?= htmlspecialchars($pName) ?>"><?= htmlspecialchars($pName) ?></span>
                    <div class="ph-bar-wrap">
                        <div class="ph-bar" style="width:<?= $pct ?>%;background:<?= $color ?>;"></div>
                    </div>
                    <span class="ph-hrs"><?= $pd['hours'] ?>h</span>
                    <span class="ph-pct"><?= $pct ?>%</span>
                </div>
                <?php $rank++; endforeach; ?>
            </div>

            <!-- Right: donut chart -->
            <div class="ph-donut-wrap">
                <div id="projectDonutChart" style="width:100%;max-width:320px;"></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts" defer></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var labels = <?= json_encode($chartLabels) ?>;
        var values = <?= json_encode($chartValues) ?>;
        var colors = <?= json_encode(array_slice($barColors, 0, count($chartLabels))) ?>;

        if (!labels.length) return;

        function initDonut() {
            if (typeof ApexCharts === 'undefined') { setTimeout(initDonut, 100); return; }
            new ApexCharts(document.getElementById('projectDonutChart'), {
                series: values,
                labels: labels,
                chart:  { type:'donut', height:260, toolbar:{ show:false }, fontFamily:"'Inter','Outfit',sans-serif" },
                colors: colors,
                plotOptions:{ pie:{ donut:{ size:'65%',
                    labels:{ show:true,
                        name: { show:true, fontSize:'12px', fontWeight:700, color:'#000' },
                        value:{ show:true, fontSize:'20px', fontWeight:900, color:'#1f2937',
                                formatter:function(v){ return v+'h'; } },
                        total:{ show:true, label:'Total', fontSize:'11px', fontWeight:700, color:'#000',
                                formatter:function(w){ return w.globals.seriesTotals.reduce(function(a,b){return a+b;},0).toFixed(1)+'h'; } }
                    } } } },
                dataLabels:{ enabled: false },
                stroke:{ width:3, colors:['#fff'] },
                legend:{ show:false },
                tooltip:{ theme:'light',
                    y:{ formatter:function(v,opts){
                        var pct = Math.round(v / values.reduce(function(a,b){return a+b;},0)*100);
                        return v+'h ('+pct+'%)';
                    } }
                }
            }).render();
        }
        initDonut();
    });
    </script>
    <?php endif; ?>

    <?php endif; ?>

    <!-- ── Calendar Card ── -->
    <div class="rc-cal-card">
        <div class="rc-cal-card-head">
            <h6 class="rc-cal-card-title">
                <i class="ri-calendar-2-line"></i>
                Calendar Grid
            </h6>
            <span class="rc-cal-month-badge">
                <i class="ri-calendar-event-line me-1"></i><?= date('F Y', strtotime($selectedMonth . '-01')) ?>
            </span>
        </div>

        <div class="calendar-grid">
            <!-- Day-of-week headers -->
            <div class="calendar-header">Mon</div>
            <div class="calendar-header">Tue</div>
            <div class="calendar-header">Wed</div>
            <div class="calendar-header">Thu</div>
            <div class="calendar-header">Fri</div>
            <div class="calendar-header">Sat</div>
            <div class="calendar-header sun-col">Sun</div>

            <!-- Empty leading slots -->
            <?php
                $firstDayOfWeek = date('N', strtotime($selectedMonth . '-01'));
                // 1 (Mon) - 1 = 0 empty slots
                // 7 (Sun) - 1 = 6 empty slots
                for($i = 1; $i < $firstDayOfWeek; $i++):
            ?>
                <div class="calendar-day calendar-day-empty"></div>
            <?php endfor; ?>

            <!-- Days -->
            <?php foreach ($calendar as $day): ?>
                <?php
                    $bgClass = '';
                    if ($day['status'] == 'weekend') $bgClass = 'day-weekend text-muted';
                    if ($day['status'] == 'holiday') $bgClass = 'day-holiday';

                    // Highlighting Missing Reports if Employee Selected
                    if ($day['isMissing']) {
                        $bgClass .= ' bg-danger bg-opacity-10';
                    } elseif ($selectedEmployee && $day['isLeave']) {
                        $bgClass .= $day['isHalfDay'] ? ' bg-info bg-opacity-10' : ' bg-warning bg-opacity-10';
                    }

                    $isToday = ($day['date'] === date('Y-m-d'));
                ?>
                <div class="calendar-day <?= $bgClass ?>">
                    <span class="date-number <?= $day['dayName'] == 'Sun' ? 'date-sun' : '' ?> <?= $isToday ? 'date-today' : '' ?>">
                        <?= $day['day'] ?>
                    </span>

                    <?php if ($day['holidayTitle']): ?>
                        <span class="ds-badge-holiday" title="<?= htmlspecialchars($day['holidayTitle']) ?>">
                            <i class="ri-star-smile-line"></i> <?= htmlspecialchars($day['holidayTitle']) ?>
                        </span>
                    <?php endif; ?>

                    <?php if ($selectedEmployee && $day['isLeave']): ?>
                        <?php if ($day['isHalfDay']): ?>
                            <span class="ds-badge bg-info text-white d-block mb-1 text-truncate" style="font-size:12.5px;border-radius:6px;"
                                  title="<?= htmlspecialchars($day['leaveType']) ?> – <?= htmlspecialchars($day['halfDaySession'] ?? '') ?>">
                                <i class="ri-time-line"></i> ½ Half Day
                                <?php if ($day['halfDaySession']): ?>
                                    <small class="opacity-75">· <?= $day['halfDaySession'] === 'First Half' ? 'AM' : 'PM' ?></small>
                                <?php endif; ?>
                            </span>
                        <?php else: ?>
                            <span class="ds-badge bg-warning text-dark d-block mb-1 text-truncate" style="font-size:12.5px;border-radius:6px;" title="<?= htmlspecialchars($day['leaveType']) ?>">
                                <i class="ri-flight-takeoff-line"></i> On Leave
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($selectedEmployee && $day['isWfh']): ?>
                        <span class="ds-badge text-white d-block mb-1 text-truncate" style="background-color:#4299c1;font-size:12.5px;border-radius:6px;">
                            <i class="ri-home-wifi-line"></i> WFH
                        </span>
                    <?php endif; ?>

                    <?php if ($day['hasReport']): ?>
                        <?php
                            $empStats = [];
                            foreach ($day['reports'] as $r) {
                                if (!isset($empStats[$r['employee_id']])) {
                                    $empStats[$r['employee_id']] = [
                                        'name'   => $r['first_name'] . ' ' . $r['last_name'],
                                        'hours'  => 0,
                                        'avatar' => $r['avatar'] ?? ''
                                    ];
                                }
                                $empStats[$r['employee_id']]['hours'] += $r['hours_worked'];
                            }
                        ?>

                        <div class="mt-1">
                            <?php if ($selectedEmployee): ?>
                                <!-- Single Employee View -->
                                <?php
                                    $stat = reset($empStats);
                                    $hasAdminAdded = false;
                                    $tasks = [];
                                    foreach ($day['reports'] as $r) {
                                        $tasks[] = [
                                            'project_name'     => $r['project_name'],
                                            'task_description' => $r['task_description'],
                                            'hours_worked'     => $r['hours_worked'],
                                            'report_date'      => $r['report_date'],
                                            'submitted_at'     => $r['submitted_at'],
                                            'added_by'         => $r['added_by'] ?? 'employee'
                                        ];
                                        if (($r['added_by'] ?? 'employee') === 'admin') {
                                            $hasAdminAdded = true;
                                        }
                                    }
                                    $tasksJson = htmlspecialchars(json_encode($tasks), ENT_QUOTES, 'UTF-8');
                                ?>
                                <div class="cal-hours-bubble report-entry"
                                     style="cursor:pointer;"
                                     data-reports="<?= $tasksJson ?>"
                                     data-date="<?= date('M d, Y', strtotime($day['date'])) ?>"
                                     onclick="showReportDetails(this)">
                                    <div class="cal-hours-val">
                                        <?= $stat['hours'] ?>h
                                        <?php if($hasAdminAdded): ?>
                                            <i class="ri-flag-2-fill text-danger" style="font-size:14px;" title="Contains Admin Added Report"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cal-hours-lbl">Total logged</div>
                                </div>
                            <?php else: ?>
                                <!-- All Employees View -->
                                <?php
                                    $shownCount = 0;
                                    $limit      = 3;
                                    $totalStats = count($empStats);
                                ?>

                                <?php foreach ($empStats as $empId => $stat): ?>
                                    <?php if ($shownCount < $limit): ?>
                                        <?php
                                            $hasAdminAdded = false;
                                            $tasks = [];
                                            foreach ($day['reports'] as $r) {
                                                if ($r['employee_id'] == $empId) {
                                                    $tasks[] = [
                                                        'project_name'     => $r['project_name'],
                                                        'task_description' => $r['task_description'],
                                                        'hours_worked'     => $r['hours_worked'],
                                                        'report_date'      => $r['report_date'],
                                                        'submitted_at'     => $r['submitted_at'],
                                                        'added_by'         => $r['added_by'] ?? 'employee'
                                                    ];
                                                    if (($r['added_by'] ?? 'employee') === 'admin') {
                                                        $hasAdminAdded = true;
                                                    }
                                                }
                                            }
                                            $tasksJson = htmlspecialchars(json_encode($tasks), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <div class="report-entry-row report-entry"
                                             data-reports="<?= $tasksJson ?>"
                                             data-date="<?= date('M d, Y', strtotime($day['date'])) ?>"
                                             onclick="showReportDetails(this)">
                                            <img src="<?= base_url(!empty($stat['avatar']) ? $stat['avatar'] : 'assets/images/users/avatar-1.jpg') ?>"
                                                 class="rounded-circle flex-shrink-0" width="16" height="16" style="object-fit:cover;">
                                            <span class="report-entry-name" title="<?= htmlspecialchars($stat['name']) ?>">
                                                <?= htmlspecialchars($stat['name']) ?>
                                                <?php if($hasAdminAdded): ?>
                                                    <i class="ri-flag-2-fill text-danger" style="font-size:11px;" title="Admin Added"></i>
                                                <?php endif; ?>
                                            </span>
                                            <span class="report-entry-hrs"><?= $stat['hours'] ?>h</span>
                                        </div>
                                    <?php endif; ?>
                                    <?php $shownCount++; ?>
                                <?php endforeach; ?>

                                <?php if ($totalStats > $limit): ?>
                                    <a href="javascript:void(0);"
                                       class="d-block text-center mt-1"
                                       style="font-size:13px;font-weight:700;color:#0ea5e9;text-decoration:none;"
                                       data-bs-toggle="modal"
                                       data-bs-target="#modalDay<?= $day['day'] ?>">
                                        +<?= $totalStats - $limit ?> more
                                    </a>

                                    <!-- Overflow modal -->
                                    <div class="modal fade" id="modalDay<?= $day['day'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-sm modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header overflow-modal-header">
                                                    <h6 class="modal-title">
                                                        <i class="ri-calendar-event-line me-1"></i>
                                                        Reports — <?= date('M d', strtotime($day['date'])) ?>
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-3" style="max-height:400px;overflow-y:auto;">
                                                    <?php
                                                        $dailyTotals  = [];
                                                        $currentDate  = $day['date'];
                                                        $totalHoursForDay = 0;
                                                        foreach ($empStats as $empId => $stat) {
                                                            $totalHoursForDay += $stat['hours'];
                                                        }
                                                        $dailyTotals[$currentDate] = $totalHoursForDay;
                                                    ?>
                                                    <div class="d-flex align-items-center justify-content-between mb-2 pb-2" style="border-bottom:1px dashed #e4e8f0;">
                                                        <span style="font-size:14px;font-weight:700;color:#374151;">Total</span>
                                                        <span class="ds-badge rounded-pill px-3 py-1" style="background:rgba(99, 206, 255,.1);color:#0ea5e9;font-size:14px;font-weight:800;">
                                                            <?= convert_decimal_to_time($dailyTotals[$currentDate] ?? 0) ?>
                                                        </span>
                                                    </div>
                                                    <?php foreach ($empStats as $empId => $stat): ?>
                                                        <?php
                                                            $tasks = [];
                                                            foreach ($day['reports'] as $r) {
                                                                if ($r['employee_id'] == $empId) {
                                                                    $tasks[] = [
                                                                        'project_name'     => $r['project_name'],
                                                                        'task_description' => $r['task_description'],
                                                                        'hours_worked'     => $r['hours_worked'],
                                                                        'report_date'      => $r['report_date'],
                                                                        'submitted_at'     => $r['submitted_at'],
                                                                        'added_by'         => $r['added_by'] ?? 'employee'
                                                                    ];
                                                                }
                                                            }
                                                            $tasksJson = htmlspecialchars(json_encode($tasks), ENT_QUOTES, 'UTF-8');
                                                        ?>
                                                        <div class="report-entry-row report-entry mb-2"
                                                             style="padding:6px 8px;border-radius:8px;border:1px solid #f1f5f9;"
                                                             data-reports="<?= $tasksJson ?>"
                                                             onclick="showReportDetails(this)">
                                                            <img src="<?= base_url(!empty($stat['avatar']) ? $stat['avatar'] : 'assets/images/users/avatar-1.jpg') ?>"
                                                                 class="rounded-circle flex-shrink-0" width="24" height="24" style="object-fit:cover;">
                                                            <span class="report-entry-name fw-semibold" style="font-size:14.5px;" title="<?= htmlspecialchars($stat['name']) ?>">
                                                                <?= htmlspecialchars($stat['name']) ?>
                                                            </span>
                                                            <span class="ds-badge bg-primary rounded-pill" style="font-size:13px;"><?= $stat['hours'] ?>h</span>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($day['isMissing']): ?>
                        <span class="cal-missing-pill">
                            <i class="ri-file-damage-line me-1"></i>Missing Report
                        </span>
                    <?php endif; ?>

                    <!-- Attendance Badge -->
                    <?php if ($selectedEmployee && !empty($day['attendance'])): ?>
                        <div class="att-section">
                            <?php
                                $att = $day['attendance'];
                                $badg = 'secondary';
                                $statusText = $att['status'];

                                if ($day['status'] == 'weekend' || $day['status'] == 'holiday') {
                                    $badg = ($day['status'] == 'holiday') ? 'warning' : 'info';
                                    $statusText = ($day['status'] == 'holiday') ? 'Holiday Work' : 'Weekend Work';
                                } else {
                                    $badg = match($att['status']) {
                                        'On Time'      => 'success',
                                        'Grace Period' => 'warning',
                                        'Late'         => 'danger',
                                        default        => 'secondary'
                                    };
                                }
                            ?>
                            <span class="ds-badge bg-<?= $badg ?> d-block text-truncate" style="font-size:12.5px;border-radius:6px;" title="<?= $att['approval_status'] ?? '' ?>">
                                <?= $statusText ?>
                                <?php if($att['status'] == 'Late' && $att['approval_status'] == 'Approved' && $day['status'] == 'working'): ?>
                                    <i class="ri-check-line"></i>
                                <?php endif; ?>
                            </span>
                            <div class="att-time"><?= date('h:i A', strtotime($att['check_in_time'])) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

        </div><!-- /.calendar-grid -->
    </div><!-- /.rc-cal-card -->

</div><!-- /.rc-root -->

<!-- ── Global Report Detail Modal ── -->
<div class="modal fade" id="reportDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ri-file-list-3-line me-2"></i>Daily Report Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm mb-0" style="border-collapse:separate;border-spacing:0;">
                        <thead>
                            <tr style="background:linear-gradient(90deg,#f8fafc,#f1f5f9);">
                                <th style="font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:#000;padding:11px 12px;border-bottom:2px solid #e4e8f0;">Project</th>
                                <th style="font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:#000;padding:11px 12px;border-bottom:2px solid #e4e8f0;">Task Description</th>
                                <th style="font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:#000;padding:11px 12px;border-bottom:2px solid #e4e8f0;">Submitted</th>
                                <th style="font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:#000;padding:11px 12px;border-bottom:2px solid #e4e8f0;width:80px;">Hours</th>
                            </tr>
                        </thead>
                        <tbody id="reportDetailBody">
                            <!-- Populated via JS -->
                        </tbody>
                        <tfoot>
                            <tr style="background:#f8fafc;">
                                <td colspan="3" style="text-align:right;font-weight:800;font-size:15px;padding:10px 12px;border-top:2px solid #e4e8f0;">Total Hours:</td>
                                <td id="reportDetailTotal" style="font-weight:900;font-size:16px;color:#0d1b2a;padding:10px 12px;border-top:2px solid #e4e8f0;"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Mobile Filter Modal ── -->
<div class="modal fade" id="rcFilterModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="GET" class="modal-content" style="border-radius:18px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);overflow:hidden;">
            <div class="modal-header" style="background:linear-gradient(135deg,#0d1b2a,#0f3460);border:none;padding:18px 24px;border-radius:18px 18px 0 0;">
                <h5 class="modal-title" style="color:#fff;font-weight:800;font-size:17px;">
                    <i class="ri-filter-3-line me-2"></i>Filter Calendar
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter:brightness(0) invert(1);opacity:.85;"></button>
            </div>
            <div class="modal-body" style="padding:20px 24px;">
                <div class="mb-3">
                    <label style="font-size:14px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#000;margin-bottom:6px;display:block;">Employee</label>
                    <select name="employee_id" class="form-select" style="border-radius:9px;border:1.5px solid #e2e8f0;font-size:15.5px;padding:9px 12px;background:#f8fafc;">
                        <option value="">All Employees (Stats disabled)</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= $emp['id'] ?>" <?= $selectedEmployee == $emp['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-1">
                    <label style="font-size:14px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#000;margin-bottom:6px;display:block;">Month</label>
                    <input type="month" name="month" value="<?= $selectedMonth ?>" class="form-control"
                           style="border-radius:9px;border:1.5px solid #e2e8f0;font-size:15.5px;padding:9px 12px;background:#f8fafc;">
                </div>
            </div>
            <div class="modal-footer" style="padding:16px 24px;background:#f8fafd;border-top:1px solid #e4e8f0;gap:10px;">
                <a href="<?= base_url('admin/reports/calendar') ?>" class="btn btn-light rounded-pill px-4">
                    <i class="ri-refresh-line me-1"></i> Reset
                </a>
                <button type="submit" class="btn rounded-pill px-4 fw-bold" style="background:linear-gradient(135deg,#0d1b2a,#0f3460);color:#fff;border:none;">
                    <i class="ri-filter-3-line me-1"></i> Apply
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function showReportDetails(element) {
        var reports = JSON.parse(element.getAttribute('data-reports'));
        var dateStr = element.getAttribute('data-date');
        var modalTitle = document.querySelector('#reportDetailModal .modal-title');
        modalTitle.innerHTML = '<i class="ri-file-list-3-line me-2"></i>Daily Report Details' + (dateStr ? ' — ' + dateStr : '');

        var tbody   = document.getElementById('reportDetailBody');
        var totalEl = document.getElementById('reportDetailTotal');

        tbody.innerHTML = '';
        var totalHours  = 0;

        if (reports && reports.length > 0) {
            reports.forEach(function(r) {
                var submitted = r.submitted_at
                    ? new Date(r.submitted_at.replace(/-/g, "/")).toLocaleString('en-US', {hour:'2-digit', minute:'2-digit', month:'short', day:'numeric'})
                    : '-';

                var adminBadge = r.added_by === 'admin'
                    ? '<span class="ds-badge bg-danger ms-1" style="font-size:0.68em;border-radius:5px;">Admin Added</span>'
                    : '';

                var row = `<tr style="border-bottom:1px solid #f1f5f9;transition:background .1s;">
                    <td style="padding:10px 12px;font-size:15px;font-weight:600;color:#374151;vertical-align:middle;">
                        ${r.project_name}${adminBadge}
                    </td>
                    <td style="padding:10px 12px;font-size:14.5px;color:#000;vertical-align:middle;">${r.task_description}</td>
                    <td style="padding:10px 12px;font-size:13.5px;color:#000;vertical-align:middle;white-space:nowrap;">${submitted}</td>
                    <td style="padding:10px 12px;font-size:15px;font-weight:800;color:#0d1b2a;text-align:center;vertical-align:middle;">${r.hours_worked}</td>
                </tr>`;
                tbody.innerHTML += row;
                totalHours += parseFloat(r.hours_worked);
            });
            totalEl.textContent = totalHours.toFixed(1) + 'h';
        } else {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#000;padding:20px;">No details available</td></tr>';
            totalEl.textContent = '0h';
        }

        var modal = new bootstrap.Modal(document.getElementById('reportDetailModal'));
        modal.show();
    }
</script><?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/select2/js/select2.min.js') ?>"></script>
<script>
$(document).ready(function() {
    $('#filter_employee_id').select2({
        placeholder: 'Select Employee (Required for Stats)',
        width: 'resolve'
    });
});
</script>
<?= $this->endSection() ?>
