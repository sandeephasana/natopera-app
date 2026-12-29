<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<style>
/* ══════════════════════════════════════════════════════════════
   Leave Requests — Modern UI
══════════════════════════════════════════════════════════════ */
:root {
    --lv-teal:      #0891b2;
    --lv-teal-lt:   #cffafe;
    --lv-border:    #e4e8f0;
    --lv-radius:    16px;
    --lv-card:      #ffffff;
}

.lv-root { padding: 4px 0 48px; }

/* ── Page Header ── */
.lv-page-head {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border-radius: var(--lv-radius);
    padding: 22px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
    box-shadow: 0 4px 24px rgba(13,27,42,.18);
}
.lv-page-title {
    font-size: 22px;
    font-weight: 900;
    color: #fff;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.lv-page-sub { font-size: 15px; color: rgba(255,255,255,.55); margin-top: 3px; }
.lv-btn-adjust {
    background: linear-gradient(135deg, #0891b2, #06b6d4);
    color: #fff;
    border: none;
    border-radius: 22px;
    padding: 9px 22px;
    font-size: 15.5px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    box-shadow: 0 4px 14px rgba(8, 145, 178,.35);
    transition: all .18s;
}
.lv-btn-adjust:hover { filter: brightness(1.08); transform: translateY(-1px); }

/* ── Stat chips ── */
.lv-stats { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; }
.lv-stat {
    background: #fff;
    border: 1px solid var(--lv-border);
    border-radius: 14px;
    padding: 12px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
    min-width: 130px;
}
.lv-stat-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.lv-stat-num { font-size: 24px; font-weight: 900; line-height: 1; }
.lv-stat-lbl { font-size: 13px; font-weight: 700; color: #8898aa; text-transform: uppercase; letter-spacing: .4px; }

/* ── Tab bar ── */
.lv-tabs {
    display: flex; gap: 6px; background: #eef0f7;
    border-radius: 12px; padding: 5px; width: fit-content; margin-bottom: 0;
}
.lv-tab {
    padding: 7px 20px; border-radius: 9px; font-size: 15px; font-weight: 700;
    cursor: pointer; border: none; background: transparent; color: #000;
    transition: all .18s; display: inline-flex; align-items: center; gap: 7px; text-decoration: none;
}
.lv-tab:hover { color: #0d1b2a; }
.lv-tab.active { background: #fff; color: #0d1b2a; box-shadow: 0 2px 8px rgba(0,0,0,.08); }

/* ── Stats + Tabs menu row ── */
.lv-menu-row {
    display: flex; align-items: center; justify-content: space-between;
    gap: 16px; flex-wrap: wrap; margin-bottom: 20px;
}
.lv-menu-row .lv-stats, .lv-menu-row .lv-tabs { margin-bottom: 0 !important; }

/* ── Filter Trigger Row ── */
.lv-filter-row {
    display: flex; align-items: center; gap: 8px;
    flex-wrap: wrap; margin-bottom: 16px;
}
.lv-filter-open-btn {
    display: inline-flex; align-items: center; gap: 7px;
    background: #fff; border: 1.5px solid #e4e8f0; border-radius: 10px;
    padding: 8px 18px; font-size: 15px; font-weight: 700; color: #374151;
    cursor: pointer; transition: all .15s; box-shadow: 0 2px 6px rgba(0,0,0,.04);
    white-space: nowrap;
}
.lv-filter-open-btn:hover { border-color: #3b82f6; color:#1d4ed8; }
.lv-filter-open-btn.has-filter { border-color: #3b82f6; color:#1d4ed8; background: #eff6ff; }
.lv-filter-dot { width: 8px; height: 8px; background: #3b82f6; border-radius: 50%; flex-shrink: 0; }
.lv-active-chip {
    display: inline-flex; align-items: center; gap: 5px;
    border-radius: 20px; padding: 5px 12px;
    font-size: 14px; font-weight: 700; text-decoration: none;
    border: 1.5px solid #e2e8f0; background: #f8fafc; color: #475569;
    transition: all .15s;
}
.lv-active-chip:hover { opacity: .8; text-decoration: none; }
.lv-chip-pending  { background: #fffbeb; border-color: #fde68a; color: #92400e; }
.lv-chip-approved { background: #f0fdf4; border-color: #bbf7d0; color: #166534; }
.lv-chip-rejected { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
.lv-chip-date     { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }

/* ── Filter Modal ── */
#lvFilterModal .modal-content { border-radius: 20px; border: none; box-shadow: 0 24px 64px rgba(0,0,0,.16); overflow: hidden; }
#lvFilterModal .modal-header  { background: linear-gradient(135deg, #0d1b2a, #0f3460); border-radius: 20px 20px 0 0; padding: 18px 24px; border: none; }
#lvFilterModal .modal-title   { color: #fff; font-weight: 800; font-size: 17px; }
#lvFilterModal .btn-close     { filter: brightness(0) invert(1); }
.lv-modal-section-lbl {
    font-size: 13px; font-weight: 800; text-transform: uppercase;
    letter-spacing: .4px; color: #94a3b8; margin-bottom: 10px;
}
.lv-modal-pills { display: flex; gap: 8px; flex-wrap: wrap; }
.lv-modal-pill {
    padding: 8px 16px; border-radius: 22px; font-size: 14.5px; font-weight: 700;
    cursor: pointer; border: 1.5px solid #e2e8f0; background: #f8fafc; color: #475569;
    transition: all .15s; display: inline-flex; align-items: center; gap: 5px;
}
.lv-modal-pill:hover { border-color: #94a3b8; }
.lv-modal-pill.active                  { background: #0d1b2a; border-color: #0d1b2a; color: #fff; }
.lv-modal-pill.pill-pend.active  { background: #f59e0b; border-color: #f59e0b; color: #fff; }
.lv-modal-pill.pill-appr.active  { background: #10b981; border-color: #10b981; color: #fff; }
.lv-modal-pill.pill-rej.active   { background: #ef4444; border-color: #ef4444; color: #fff; }
.lv-modal-date-group { display: flex; gap: 12px; flex-wrap: wrap; }
.lv-modal-date-group > div { flex: 1; min-width: 130px; }
.lv-modal-date-group label { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; color: #94a3b8; display: block; margin-bottom: 5px; }
.lv-modal-date-group input[type="date"] {
    width: 100%; height: 40px; border-radius: 9px; border: 1.5px solid #e4e8f0;
    font-size: 15px; padding: 0 12px; color: #334155; outline: none;
}
.lv-modal-date-group input[type="date"]:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246,.1); }

/* ══ MOBILE RESPONSIVE ══════════════════════════════════════════ */
.lv-desktop-table { display: block; }
.lv-mobile-list   { display: none; }

@media (max-width: 767.98px) {
    .lv-desktop-table { display: none !important; }
    .lv-mobile-list   { display: block !important; }   
    .lv-page-head { padding: 16px 16px 14px; border-radius: 14px; margin-bottom: 14px; }
    .lv-page-title { font-size: 18px; }
    .lv-page-sub   { font-size: 13px; }
    .lv-btn-adjust { padding: 8px 14px; font-size: 14px; }
    .lv-menu-row   { flex-direction: column !important; align-items: stretch !important; gap: 10px; }
    .lv-tabs {
        width: 100% !important; overflow-x: auto !important; flex-wrap: nowrap !important;
        -webkit-overflow-scrolling: touch; scrollbar-width: none;
    }
    .lv-tabs::-webkit-scrollbar { display: none; }
    .lv-tab { flex-shrink: 0 !important; padding: 8px 14px !important; font-size: 14px !important; }
    .lv-stats {
        display: grid !important; grid-template-columns: repeat(4, 1fr) !important;
        gap: 8px !important; width: 100% !important;
    }
    .lv-stat {
        flex-direction: column !important; text-align: center !important; min-width: 0 !important;
        justify-content: center !important; padding: 10px 6px !important; gap: 4px !important;
    }
    .lv-stat-num { font-size: 20px !important; }
    .lv-stat-lbl { font-size: 11px !important; letter-spacing: 0 !important; white-space: nowrap; }
    .lv-stat-dot { width: 8px !important; height: 8px !important; }
    .lv-filter-row { flex-wrap: wrap; }
}

/* ── Mobile Leave Card ────────────────────────────────────────── */
.lv-mob-card {
    background: #fff; border-radius: 18px; border: 1px solid #e4e8f0;
    box-shadow: 0 2px 12px rgba(13,27,42,.05); margin-bottom: 12px; overflow: hidden;
}
.lv-mob-card-top {
    display: flex; align-items: center; justify-content: space-between;
    padding: 14px 16px 10px; gap: 10px;
}
.lv-mob-emp { flex: 1; min-width: 0; }
.lv-mob-emp-name { font-size: 17px; font-weight: 800; color: #0d1b2a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.lv-mob-emp-sub  { font-size: 13.5px; color: #94a3b8; margin-top: 1px; }
.lv-mob-details { border-top: 1px solid #f1f5f9; border-bottom: 1px solid #f1f5f9; padding: 8px 16px; }
.lv-mob-row { display: grid; grid-template-columns: 18px 76px 1fr; align-items: center; gap: 8px; padding: 5px 0; }
.lv-mob-row + .lv-mob-row { border-top: 1px solid #f8fafc; }
.lv-mob-row-icon  { color: #94a3b8; font-size: 15px; text-align: center; }
.lv-mob-row-label { font-size: 13px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .3px; }
.lv-mob-row-value { font-size: 15px; font-weight: 600; color: #1e293b; }
.lv-mob-actions   { display: flex; gap: 8px; padding: 10px 14px; background: #f8fafc; }
.lv-mob-btn {
    flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 5px;
    border: none; border-radius: 10px; padding: 9px 6px; font-size: 14px; font-weight: 700;
    cursor: pointer; transition: all .15s; text-decoration: none; min-height: 38px;
    -webkit-tap-highlight-color: transparent; white-space: nowrap;
}
.lv-mob-btn i { font-size: 16px; }
.lmb-approve { background: #dcfce7; color: #166534; }
.lmb-approve:hover { background: #bbf7d0; color: #166534; }
.lmb-reject  { background: #fef2f2; color: #dc2626; }
.lmb-reject:hover  { background: #fee2e2; color: #dc2626; }
.lmb-view    { background: #e0f2fe; color: #0369a1; }
.lmb-view:hover    { background: #bae6fd; color: #0369a1; text-decoration: none; }
.lmb-delete  { background: #f1f5f9; color: #dc2626; }
.lmb-delete:hover  { background: #fee2e2; color: #dc2626; }

/* ── Card wrapper ── */
.lv-card {
    background: var(--lv-card);
    border: 1px solid var(--lv-border);
    border-radius: var(--lv-radius);
    box-shadow: 0 2px 14px rgba(13,27,42,.06);
    overflow: hidden;
}

/* ── Table ── */
.lv-table { width: 100%; border-collapse: collapse; }
.lv-table thead tr {
    background: #f8fafd;
    border-bottom: 2px solid var(--lv-border);
}
.lv-table thead th {
    padding: 11px 14px;
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: #8898aa;
    white-space: nowrap;
}
.lv-table tbody tr { border-bottom: 1px solid #f1f5f9; transition: background .14s; }
.lv-table tbody tr:last-child { border-bottom: none; }
.lv-table tbody tr:hover { background: #f8fafd; }
.lv-table tbody td { padding: 11px 14px; font-size: 15.5px; color: #334155; vertical-align: middle; }

.lv-emp-name { font-weight: 700; color: #0d1b2a; font-size: 15.5px; }
.lv-emp-email { font-size: 13.5px; color: #94a3b8; margin-top: 1px; }

/* Status badges */
.lv-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    border-radius: 20px;
    padding: 3px 11px;
    font-size: 13.5px;
    font-weight: 700;
    white-space: nowrap;
}
.lv-badge-pending  { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
.lv-badge-approved { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.lv-badge-rejected { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
.lv-badge-halfday  { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
.lv-badge-credit   { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.lv-badge-debit    { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
.lv-badge-accrual  { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }

/* ── Action icon buttons ── */
.lv-actions { display: flex; gap: 5px; flex-wrap: nowrap; }
.lv-btn-icon {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    transition: all .15s;
    text-decoration: none;
}
.lv-btn-approve  { background: #dcfce7; color: #16a34a; }
.lv-btn-approve:hover  { background: #bbf7d0; color: #15803d; }
.lv-btn-reject   { background: #fef2f2; color: #dc2626; }
.lv-btn-reject:hover   { background: #fee2e2; color: #b91c1c; }
.lv-btn-delete   { background: #fff; color: #dc2626; border: 1.5px solid #fecaca; }
.lv-btn-delete:hover   { background: #fef2f2; }
.lv-btn-view     { background: #e0f2fe; color: #0369a1; }
.lv-btn-view:hover     { background: #bae6fd; }

/* ── Empty state ── */
.lv-empty { text-align: center; padding: 48px 24px; color: #94a3b8; }
.lv-empty i { font-size: calc(2.6rem + 2px); display: block; margin-bottom: 10px; opacity: .35; }
.lv-empty p { font-size: 15.5px; margin: 0; }

/* ── Modals ── */
#adjustModal .modal-content {
    border-radius: 20px;
    border: none;
    box-shadow: 0 24px 64px rgba(0,0,0,.16);
    overflow: hidden;
}
#adjustModal .modal-header {
    background: linear-gradient(135deg, #0891b2, #06b6d4);
    border: none;
    padding: 20px 24px;
    border-radius: 20px 20px 0 0;
}
#adjustModal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
#adjustModal .btn-close    { filter: brightness(0) invert(1); }
#adjustModal .modal-body   { padding: 24px; }
#adjustModal .form-label   { font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #000; }
#adjustModal .form-control,
#adjustModal .form-select  { border-radius: 9px; border: 1.5px solid #e2e8f0; font-size: 15.5px; padding: 9px 12px; transition: border-color .15s; }
#adjustModal .form-control:focus,
#adjustModal .form-select:focus { border-color: #06b6d4; box-shadow: 0 0 0 3px rgba(6, 182, 212,.12); }
#adjustModal .modal-footer { padding: 16px 24px; background: #f8fcfc; border-top: 1px solid #cffafe; }

#reasonModal .modal-content {
    border-radius: 20px;
    border: none;
    box-shadow: 0 24px 64px rgba(0,0,0,.16);
    overflow: hidden;
}
#reasonModal .modal-header {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border: none;
    padding: 20px 24px;
    border-radius: 20px 20px 0 0;
}
#reasonModal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
#reasonModal .btn-close    { filter: brightness(0) invert(1); }
#reasonModal .modal-body   { padding: 24px; }
#reasonModal .modal-footer { padding: 14px 24px; background: #f8fafd; border-top: 1px solid var(--lv-border); }
</style>

<div class="lv-root">

    <!-- Page Header -->
    <div class="lv-page-head">
        <div>
            <h4 class="lv-page-title">
                <i class="ri-calendar-check-line" style="opacity:.85;"></i>
                Manage Leave Requests
            </h4>
            <p class="lv-page-sub">Review, approve, and adjust employee leave balances</p>
        </div>
        <?php if(has_permission('leave_adjust_balance')): ?>
        <button type="button" class="lv-btn-adjust" data-bs-toggle="modal" data-bs-target="#adjustModal">
            <i class="ri-equalizer-line"></i> Adjust Balance
        </button>
        <?php endif; ?>
    </div>

    <!-- Flash Alerts -->
    <?php if (session()->get('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="ri-checkbox-circle-line me-2"></i><?= session()->get('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->get('message')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="ri-checkbox-circle-line me-2"></i><?= session()->get('message') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->get('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="ri-error-warning-line me-2"></i><?= session()->get('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php
        // Compute stat counts from $leaves array
        $totalLeaves    = count($leaves);
        $pendingLeaves  = count(array_filter($leaves, fn($l) => $l['status'] === 'pending'));
        $approvedLeaves = count(array_filter($leaves, fn($l) => $l['status'] === 'approved'));
        $rejectedLeaves = count(array_filter($leaves, fn($l) => $l['status'] === 'rejected'));
    ?>

    <!-- Stats + Tabs Row -->
    <div class="lv-menu-row">
        <!-- Tab Bar -->
        <div class="lv-tabs">
            <a href="javascript:void(0);" class="lv-tab active" id="tab-requests" onclick="switchLvTab('requests')">
                <i class="ri-file-list-3-line"></i> Requests
                <span style="background:#3b82f6;color:#fff;border-radius:20px;padding:1px 8px;font-size:12px;"><?= $totalLeaves ?></span>
            </a>
            <a href="javascript:void(0);" class="lv-tab" id="tab-logs" onclick="switchLvTab('logs')">
                <i class="ri-history-line"></i> Adjustment History
                <span style="background:#0891b2;color:#fff;border-radius:20px;padding:1px 8px;font-size:12px;"><?= count($logs) ?></span>
            </a>
        </div>
        <!-- Stat Chips -->
        <div class="lv-stats">
             <!-- Filter Trigger Row -->
        <?php
            $hasFilter = !empty($currentStatus) || !empty($fromDate) || !empty($toDate);
            $qFrom = !empty($fromDate) ? '&from_date='.$fromDate : '';
            $qTo   = !empty($toDate)   ? '&to_date='.$toDate     : '';
        ?>
        <div class="lv-filter-row">
            <button type="button" class="lv-filter-open-btn <?= $hasFilter ? 'has-filter' : '' ?>"
                    data-bs-toggle="modal" data-bs-target="#lvFilterModal">
                <i class="ri-filter-3-line"></i>
                Filter
                <?php if ($hasFilter): ?><span class="lv-filter-dot"></span><?php endif; ?>
            </button>

            <?php if (!empty($currentStatus)): ?>
                <?php
                    $chipIcons = ['pending'=>'ri-time-line','approved'=>'ri-checkbox-circle-line','rejected'=>'ri-close-circle-line'];
                    $clearUrl  = base_url('admin/leaves' . (!empty($fromDate)||!empty($toDate) ? '?from_date='.$fromDate.'&to_date='.$toDate : ''));
                ?>
                <a href="<?= $clearUrl ?>" class="lv-active-chip lv-chip-<?= $currentStatus ?>">
                    <i class="<?= $chipIcons[$currentStatus] ?? 'ri-apps-line' ?>"></i>
                    <?= ucfirst($currentStatus) ?>
                    <i class="ri-close-line" style="opacity:.6;"></i>
                </a>
            <?php endif; ?>

            <?php if (!empty($fromDate) || !empty($toDate)): ?>
                <?php $clearDateUrl = base_url('admin/leaves' . (!empty($currentStatus) ? '?status='.$currentStatus : '')); ?>
                <a href="<?= $clearDateUrl ?>" class="lv-active-chip lv-chip-date">
                    <i class="ri-calendar-line"></i>
                    <?= $fromDate ?: '…' ?> → <?= $toDate ?: '…' ?>
                    <i class="ri-close-line" style="opacity:.6;"></i>
                </a>
            <?php endif; ?>

            <?php if ($hasFilter): ?>
                <a href="<?= base_url('admin/leaves') ?>" class="lv-active-chip" style="opacity:.6;">
                    <i class="ri-refresh-line"></i> Reset all
                </a>
            <?php endif; ?>
        </div>
        </div>
    </div>

    <!-- Tab Content -->
    <div id="panel-requests">

        <!-- Requests Table (desktop) -->
        <div class="lv-desktop-table">
        <div class="lv-card">
            <div class="table-responsive">
                <table class="lv-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>From Date</th>
                            <th>To Date</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($leaves)): ?>
                            <tr>
                                <td colspan="9">
                                    <div class="lv-empty">
                                        <i class="ri-calendar-2-line"></i>
                                        <p>No leave requests found</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($leaves as $leave): ?>
                                <tr>
                                    <td>
                                        <div class="lv-emp-name"><?= htmlspecialchars($leave['empName']) ?></div>
                                        <div class="lv-emp-email"><?= htmlspecialchars($leave['empEmail']) ?></div>
                                    </td>
                                    <td style="font-size:15px;font-weight:600;color:#334155;">
                                        <?= $leave['leave_type'] == 'Period Leave' ? 'Women Wellness Leave' : htmlspecialchars($leave['leave_type']) ?>
                                    </td>
                                    <td style="white-space:nowrap;"><?= date('M d, Y', strtotime($leave['from_date'])) ?></td>
                                    <td style="white-space:nowrap;"><?= date('M d, Y', strtotime($leave['to_date'])) ?></td>
                                    <td>
                                        <?php
                                            $total = (float)$leave['total_days'];
                                            if ($total <= 0) {
                                                $total = ((strtotime($leave['to_date']) - strtotime($leave['from_date'])) / 86400 + 1);
                                            }
                                            if (!empty($leave['is_half_day'])):
                                        ?>
                                            <span class="lv-badge lv-badge-halfday">
                                                <i class="ri-contrast-line"></i> Half Day
                                            </span>
                                            <?php if (!empty($leave['half_day_session'])): ?>
                                                <br><small class="text-muted" style="font-size:13px;"><?= htmlspecialchars($leave['half_day_session']) ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <strong style="color:#0d1b2a;"><?= $total ?></strong>
                                            <?php if (isset($leave['paid_days']) && $leave['excess_days'] > 0): ?>
                                                <br><small class="text-muted" style="font-size:13px;">(<?= $leave['paid_days'] ?> Paid, <?= $leave['excess_days'] ?> Excess)</small>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                            $fullReason  = htmlspecialchars($leave['reason']);
                                            $shortReason = substr($fullReason, 0, 30);
                                            if (strlen($fullReason) > 30) $shortReason .= '…';
                                        ?>
                                        <span style="font-size:15px;color:#000;" title="<?= $fullReason ?>"><?= $shortReason ?></span>
                                    </td>
                                    <td>
                                        <?php
                                            $badgeMap = [
                                                'pending'  => 'lv-badge-pending',
                                                'approved' => 'lv-badge-approved',
                                                'rejected' => 'lv-badge-rejected',
                                            ];
                                            $badgeIcon = [
                                                'pending'  => 'ri-time-line',
                                                'approved' => 'ri-checkbox-circle-line',
                                                'rejected' => 'ri-close-circle-line',
                                            ];
                                        ?>
                                        <span class="lv-badge <?= $badgeMap[$leave['status']] ?? 'lv-badge-pending' ?>">
                                            <i class="<?= $badgeIcon[$leave['status']] ?? 'ri-time-line' ?>"></i>
                                            <?= ucfirst($leave['status']) ?>
                                        </span>
                                    </td>
                                    <td style="white-space:nowrap;font-size:14.5px;color:#000;">
                                        <?= date('M d', strtotime($leave['submitted_at'])) ?>
                                    </td>
                                    <td>
                                        <div class="lv-actions">
                                            <?php if ($leave['status'] === 'pending'): ?>
                                                <form method="POST" action="<?= base_url('admin/leaves/update') ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="leave_id" value="<?= $leave['id'] ?>">
                                                    <input type="hidden" name="status" value="approved">
                                                    <button type="submit" class="lv-btn-icon lv-btn-approve" title="Approve">
                                                        <i class="ri-check-line"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" action="<?= base_url('admin/leaves/update') ?>
        <?= csrf_field() ?>">
                                                    <input type="hidden" name="leave_id" value="<?= $leave['id'] ?>">
                                                    <input type="hidden" name="status" value="rejected">
                                                    <button type="submit" class="lv-btn-icon lv-btn-reject" title="Reject">
                                                        <i class="ri-close-line"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <a href="<?= base_url('admin/leaves/delete/' . $leave['id']) ?>"
                                               class="lv-btn-icon lv-btn-delete"
                                               onclick="return confirm('Are you sure you want to delete this leave request?');"
                                               title="Delete">
                                                <i class="ri-delete-bin-line"></i>
                                            </a>

                                            <button type="button"
                                                    class="lv-btn-icon lv-btn-view"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#reasonModal"
                                                    data-bs-reason="<?= htmlspecialchars($leave['reason']) ?>"
                                                    title="View Reason">
                                                <i class="ri-eye-line"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        </div><!-- /lv-desktop-table -->

        <!-- Mobile Card List -->
        <div class="lv-mobile-list">
            <?php if (empty($leaves)): ?>
                <div class="lv-empty">
                    <i class="ri-calendar-2-line"></i>
                    <p>No leave requests found</p>
                </div>
            <?php else: ?>
                <?php foreach ($leaves as $leave):
                    $lStatus    = $leave['status'] ?? 'pending';
                    $lBadgeMap  = ['pending'=>'lv-badge-pending','approved'=>'lv-badge-approved','rejected'=>'lv-badge-rejected'];
                    $lIconMap   = ['pending'=>'ri-time-line','approved'=>'ri-checkbox-circle-fill','rejected'=>'ri-close-circle-fill'];
                    $lFrom      = date('M d, Y', strtotime($leave['from_date']));
                    $lTo        = date('M d, Y', strtotime($leave['to_date']));
                    $lDays      = (float)$leave['total_days'];
                    if ($lDays <= 0) $lDays = (strtotime($leave['to_date']) - strtotime($leave['from_date'])) / 86400 + 1;
                    $lType      = $leave['leave_type'] == 'Period Leave' ? 'Women Wellness Leave' : $leave['leave_type'];
                ?>
                <div class="lv-mob-card">
                    <div class="lv-mob-card-top">
                        <div class="lv-mob-emp">
                            <div class="lv-mob-emp-name"><?= htmlspecialchars($leave['empName']) ?></div>
                            <div class="lv-mob-emp-sub"><?= htmlspecialchars($leave['empEmail']) ?></div>
                        </div>
                        <span class="lv-badge <?= $lBadgeMap[$lStatus] ?? 'lv-badge-pending' ?>">
                            <i class="<?= $lIconMap[$lStatus] ?? 'ri-time-line' ?>"></i>
                            <?= ucfirst($lStatus) ?>
                        </span>
                    </div>
                    <div class="lv-mob-details">
                        <div class="lv-mob-row">
                            <span class="lv-mob-row-icon"><i class="ri-file-list-line"></i></span>
                            <span class="lv-mob-row-label">Type</span>
                            <span class="lv-mob-row-value"><?= htmlspecialchars($lType) ?></span>
                        </div>
                        <div class="lv-mob-row">
                            <span class="lv-mob-row-icon"><i class="ri-calendar-line"></i></span>
                            <span class="lv-mob-row-label">Dates</span>
                            <span class="lv-mob-row-value"><?= $lFrom ?> → <?= $lTo ?></span>
                        </div>
                        <div class="lv-mob-row">
                            <span class="lv-mob-row-icon"><i class="ri-time-line"></i></span>
                            <span class="lv-mob-row-label">Days</span>
                            <span class="lv-mob-row-value">
                                <?php if (!empty($leave['is_half_day'])): ?>
                                    <span class="lv-badge lv-badge-halfday" style="font-size:13px;padding:2px 8px;"><i class="ri-contrast-line"></i> Half Day</span>
                                <?php else: ?>
                                    <?= $lDays ?> day<?= $lDays != 1 ? 's' : '' ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    <div class="lv-mob-actions">
                        <?php if ($lStatus === 'pending'): ?>
                        <form method="POST" action="<?= base_url('admin/leaves/update') ?>" style="flex:1;display:flex;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="leave_id" value="<?= $leave['id'] ?>">
                            <input type="hidden" name="status" value="approved">
                            <button type="submit" class="lv-mob-btn lmb-approve" style="width:100%;">
                                <i class="ri-check-line"></i><span>Approve</span>
                            </button>
                        </form>
                        <form method="POST" action="<?= base_url('admin/leaves/update') ?>
        <?= csrf_field() ?>" style="flex:1;display:flex;">
                            <input type="hidden" name="leave_id" value="<?= $leave['id'] ?>">
                            <input type="hidden" name="status" value="rejected">
                            <button type="submit" class="lv-mob-btn lmb-reject" style="width:100%;">
                                <i class="ri-close-line"></i><span>Reject</span>
                            </button>
                        </form>
                        <?php endif; ?>
                        <button type="button" class="lv-mob-btn lmb-view"
                                data-bs-toggle="modal" data-bs-target="#reasonModal"
                                data-bs-reason="<?= htmlspecialchars($leave['reason']) ?>">
                            <i class="ri-eye-line"></i><span>Reason</span>
                        </button>
                        <a href="<?= base_url('admin/leaves/delete/'.$leave['id']) ?>"
                           class="lv-mob-btn lmb-delete"
                           onclick="return confirm('Delete this leave request?');">
                            <i class="ri-delete-bin-line"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div><!-- /lv-mobile-list -->

    </div><!-- /panel-requests -->

    <!-- Adjustment History Panel -->
    <div id="panel-logs" style="display:none;">
        <div class="lv-card">
            <div class="table-responsive">
                <table class="lv-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Employee</th>
                            <th>Type</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Action By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="lv-empty">
                                        <i class="ri-history-line"></i>
                                        <p>No adjustment history found.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td style="white-space:nowrap;font-size:14.5px;color:#000;">
                                    <?= date('M d, Y H:i', strtotime($log['created_at'])) ?>
                                </td>
                                <td class="lv-emp-name"><?= esc($log['current_emp_name']) ?></td>
                                <td>
                                    <?php
                                        $logType = $log['adjustment_type'];
                                        $logBadge = ($logType === 'credit' || $logType === 'accrual') ? 'lv-badge-credit' : 'lv-badge-debit';
                                        $logIcon  = ($logType === 'credit' || $logType === 'accrual') ? 'ri-add-circle-line' : 'ri-indeterminate-circle-line';
                                    ?>
                                    <span class="lv-badge <?= $logBadge ?>">
                                        <i class="<?= $logIcon ?>"></i>
                                        <?= ucfirst($logType) ?>
                                    </span>
                                </td>
                                <td style="font-weight:700;color:#0d1b2a;"><?= $log['days'] ?></td>
                                <td style="font-size:15px;color:#000;"><?= esc($log['reason']) ?></td>
                                <td style="font-size:15px;color:#475569;font-weight:600;">
                                    <?= !empty($log['admin_name']) ? esc($log['admin_name']) : 'System' ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div><!-- /panel-logs -->

</div><!-- /lv-root -->

<!-- ══ Filter Modal ══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="lvFilterModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ri-filter-3-line me-2"></i>Filter Leave Requests</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="<?= base_url('admin/leaves') ?>">
                <input type="hidden" name="status" id="lvStatusInput" value="<?= $currentStatus ?>">
                <div class="modal-body p-4">

                    <!-- Status -->
                    <div class="mb-4">
                        <div class="lv-modal-section-lbl">Status</div>
                        <div class="lv-modal-pills">
                            <button type="button" class="lv-modal-pill <?= !$currentStatus ? 'active' : '' ?>" data-status="">
                                <i class="ri-apps-line"></i> All
                            </button>
                            <button type="button" class="lv-modal-pill pill-pend <?= $currentStatus==='pending' ? 'active' : '' ?>" data-status="pending">
                                <i class="ri-time-line"></i> Pending
                            </button>
                            <button type="button" class="lv-modal-pill pill-appr <?= $currentStatus==='approved' ? 'active' : '' ?>" data-status="approved">
                                <i class="ri-checkbox-circle-line"></i> Approved
                            </button>
                            <button type="button" class="lv-modal-pill pill-rej <?= $currentStatus==='rejected' ? 'active' : '' ?>" data-status="rejected">
                                <i class="ri-close-circle-line"></i> Rejected
                            </button>
                        </div>
                    </div>

                    <!-- Date Range -->
                    <div>
                        <div class="lv-modal-section-lbl">Date Range</div>
                        <div class="lv-modal-date-group">
                            <div>
                                <label>From</label>
                                <input type="date" name="from_date" value="<?= $fromDate ?>">
                            </div>
                            <div>
                                <label>To</label>
                                <input type="date" name="to_date" value="<?= $toDate ?>">
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer border-top-0 pt-0 px-4 pb-4" style="gap:10px;">
                   
                    <button type="submit" class="btn rounded-pill px-5 fw-bold flex-grow-1"
                            style="background:linear-gradient(135deg,#0d1b2a,#0f3460);color:#fff;border:none;">
                        <i class="ri-search-line me-1"></i>Apply Filter
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══ Adjust Balance Modal ══════════════════════════════════════════════════ -->
<div class="modal fade" id="adjustModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
        <div class="modal-content">
            <form action="<?= base_url('admin/leaves/adjust') ?>" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ri-equalizer-line me-2"></i>Adjust Leave Balance
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Employee</label>
                        <select class="form-select" name="employee_id" required>
                            <option value="">Select Employee</option>
                            <?php foreach($employees as $emp): ?>
                                <option value="<?= $emp['id'] ?>"><?= esc($emp['first_name'].' '.$emp['last_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Action</label>
                        <select class="form-select" name="adjustment_type" required>
                            <option value="credit">Add Leaves (Credit)</option>
                            <option value="debit">Deduct Leaves (Debit)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Days</label>
                        <input type="number" step="0.5" class="form-control" name="days" required min="0.5">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reason (Mandatory)</label>
                        <textarea class="form-control" name="reason" rows="3" required placeholder="e.g. Overtime compensation, Penalty..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn rounded-pill px-5 fw-bold" style="background:linear-gradient(135deg,#0891b2,#06b6d4);color:#fff;border:none;">
                        <i class="ri-save-line me-1"></i>Submit Adjustment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══ Reason View Modal ══════════════════════════════════════════════════════ -->
<div class="modal fade" id="reasonModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:460px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="ri-chat-quote-line me-2"></i>Leave Reason
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="fullReasonText" class="mb-0" style="font-size:16px;color:#334155;line-height:1.65;"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Tab switching
    function switchLvTab(tab) {
        document.getElementById('panel-requests').style.display = tab === 'requests' ? '' : 'none';
        document.getElementById('panel-logs').style.display     = tab === 'logs'     ? '' : 'none';
        document.getElementById('tab-requests').classList.toggle('active', tab === 'requests');
        document.getElementById('tab-logs').classList.toggle('active',     tab === 'logs');
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Reason modal
        var reasonModal = document.getElementById('reasonModal');
        reasonModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            reasonModal.querySelector('.modal-body p').textContent = button.getAttribute('data-bs-reason');
        });

        // Filter modal — status pill selection
        document.querySelectorAll('.lv-modal-pill').forEach(function(pill) {
            pill.addEventListener('click', function() {
                document.querySelectorAll('.lv-modal-pill').forEach(function(p) { p.classList.remove('active'); });
                this.classList.add('active');
                document.getElementById('lvStatusInput').value = this.dataset.status;
            });
        });
    });
</script>
<?= $this->endSection() ?>
