<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<style>
/* ══════════════════════════════════════════════════════════════
   Overtime Requests — Modern UI
══════════════════════════════════════════════════════════════ */
:root {
    --ot-border:  #e4e8f0;
    --ot-radius:  16px;
    --ot-card:    #ffffff;
}

.ot-root { padding: 4px 0 48px; }

/* ── Page Header ── */
.ot-page-head {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border-radius: var(--ot-radius);
    padding: 22px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
    box-shadow: 0 4px 24px rgba(13,27,42,.18);
}
.ot-page-title {
    font-size: 22px;
    font-weight: 900;
    color: #fff;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.ot-page-sub { font-size: 15px; color: rgba(255,255,255,.55); margin-top: 3px; }

/* ── Stat chips ── */
.ot-stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-bottom: 20px;
}
@media (min-width: 768px) {
    .ot-stats { grid-template-columns: repeat(4, 1fr); }
}
.ot-stat {
    background: #fff;
    border: 1px solid var(--ot-border);
    border-radius: 14px;
    padding: 12px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
    min-width: 0;
}
.ot-stat-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.ot-stat-num { font-size: 24px; font-weight: 900; line-height: 1; }
.ot-stat-lbl { font-size: 13px; font-weight: 700; color: #8898aa; text-transform: uppercase; letter-spacing: .4px; }

/* ── Filter bar ── */
.ot-filter-bar {
    background: #fff;
    border: 1px solid var(--ot-border);
    border-radius: 14px;
    padding: 14px 18px;
    margin-bottom: 16px;
    display: flex;
    align-items: flex-end;
    gap: 12px;
    flex-wrap: wrap;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
}
.ot-filter-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.ot-filter-bar .form-select,
.ot-filter-bar .form-control {
    height: 36px;
    border-radius: 9px;
    border: 1px solid #dee2e6;
    font-size: 15px;
    padding: 0 11px;
    color: #334155;
    width: 100%;
}
.ot-filter-bar .form-select:focus,
.ot-filter-bar .form-control:focus {
    border-color: #0f3460;
    box-shadow: 0 0 0 3px rgba(15,52,96,.1);
}
.ot-filter-lbl {
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: #94a3b8;
    white-space: nowrap;
}
.ot-filter-btn {
    height: 36px;
    border-radius: 9px;
    font-size: 15px;
    padding: 0 16px;
    font-weight: 700;
    border: none;
    cursor: pointer;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    text-decoration: none;
}

/* ── Total hours chip ── */
.ot-hours-chip {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    color: #fff;
    border-radius: 12px;
    padding: 8px 18px;
    font-size: 16px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}

/* ── Status pill links ── */
.ot-pill-nav { display: flex; gap: 7px; flex-wrap: wrap; margin-bottom: 18px; }
.ot-pill {
    padding: 6px 16px;
    border-radius: 22px;
    font-size: 14.5px;
    font-weight: 700;
    text-decoration: none;
    border: 1.5px solid transparent;
    transition: all .15s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.ot-pill-all     { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }
.ot-pill-pending { background: #fffbeb; color: #92400e; border-color: #fde68a; }
.ot-pill.active, .ot-pill:hover { filter: brightness(.94); transform: translateY(-1px); box-shadow: 0 2px 8px rgba(0,0,0,.08); }
.ot-pill-all.active     { background: #0d1b2a; color: #fff; border-color: #0d1b2a; }
.ot-pill-pending.active { background: #f59e0b; color: #fff; border-color: #f59e0b; }

/* ── Card wrapper ── */
.ot-card {
    background: var(--ot-card);
    border: 1px solid var(--ot-border);
    border-radius: var(--ot-radius);
    box-shadow: 0 2px 14px rgba(13,27,42,.06);
    overflow: hidden;
}

/* ── Table ── */
.ot-table { width: 100%; border-collapse: collapse; }
.ot-table thead tr {
    background: #f8fafd;
    border-bottom: 2px solid var(--ot-border);
}
.ot-table thead th {
    padding: 11px 14px;
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: #8898aa;
    white-space: nowrap;
}
.ot-table tbody tr { border-bottom: 1px solid #f1f5f9; transition: background .14s; }
.ot-table tbody tr:last-child { border-bottom: none; }
.ot-table tbody tr:hover { background: #f8fafd; }
.ot-table tbody td { padding: 11px 14px; font-size: 15.5px; color: #334155; vertical-align: middle; }

.ot-emp-name { font-weight: 700; color: #0d1b2a; font-size: 15.5px; }
.ot-emp-code { font-size: 13.5px; color: #94a3b8; margin-top: 1px; }

/* ── Status badges ── */
.ot-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    border-radius: 20px;
    padding: 3px 11px;
    font-size: 13.5px;
    font-weight: 700;
    white-space: nowrap;
}
.ot-badge-pending  { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
.ot-badge-approved { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.ot-badge-rejected { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

/* ── Action icon buttons ── */
.ot-actions { display: flex; gap: 5px; flex-wrap: nowrap; }
.ot-btn-icon {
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
.ot-btn-approve      { background: #dcfce7; color: #16a34a; }
.ot-btn-approve:hover { background: #bbf7d0; color: #15803d; }
.ot-btn-reject       { background: #fef2f2; color: #dc2626; }
.ot-btn-reject:hover  { background: #fee2e2; color: #b91c1c; }
.ot-btn-remark       { background: #fef9c3; color: #92400e; }
.ot-btn-remark:hover  { background: #fde68a; }
.ot-btn-view         { background: #e0f2fe; color: #0369a1; }
.ot-btn-view:hover    { background: #bae6fd; }

/* ── Empty state ── */
.ot-empty { text-align: center; padding: 48px 24px; color: #94a3b8; }
.ot-empty i { font-size: calc(2.6rem + 2px); display: block; margin-bottom: 10px; opacity: .35; }
.ot-empty p { font-size: 15.5px; margin: 0; }

/* ── Modals ── */
#actionModal .modal-content,
#reasonModal .modal-content {
    border-radius: 20px;
    border: none;
    box-shadow: 0 24px 64px rgba(0,0,0,.16);
    overflow: hidden;
}
#actionModal .modal-header,
#reasonModal .modal-header {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border: none;
    padding: 20px 24px;
}
#actionModal .modal-title,
#reasonModal .modal-title { color: #fff; font-weight: 800; font-size: 17px; }
#actionModal .btn-close,
#reasonModal .btn-close    { filter: brightness(0) invert(1); }
#actionModal .modal-body,
#reasonModal .modal-body   { padding: 24px; }
#actionModal .form-label   { font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #000; }
#actionModal .form-control { border-radius: 9px; border: 1.5px solid #e2e8f0; font-size: 15.5px; padding: 9px 12px; transition: border-color .15s; }
#actionModal .form-control:focus { border-color: #0f3460; box-shadow: 0 0 0 3px rgba(15,52,96,.12); }
#actionModal .modal-footer { padding: 16px 24px; background: #f8fafd; border-top: 1px solid var(--ot-border); }
#reasonModal .modal-footer { padding: 14px 24px; background: #f8fafd; border-top: 1px solid var(--ot-border); }
</style>

<div class="ot-root">

    <!-- Page Header -->
    <div class="ot-page-head">
        <div>
            <h4 class="ot-page-title">
                <i class="ri-time-line" style="opacity:.85;"></i>
                Manage Overtime Requests
            </h4>
            <p class="ot-page-sub">Review and approve employee overtime submissions</p>
        </div>
        <div class="ot-hours-chip">
            <i class="ri-timer-2-line"></i>
            Total Hours: <?= $total_hours ?>h
        </div>
    </div>

    <?php
        $totalOT    = count($requests);
        $pendingOT  = count(array_filter($requests, fn($r) => $r['status'] === 'pending'));
        $approvedOT = count(array_filter($requests, fn($r) => $r['status'] === 'approved'));
        $rejectedOT = count(array_filter($requests, fn($r) => $r['status'] === 'rejected'));
    ?>

    <!-- Stat Chips -->
    <div class="ot-stats">
        <div class="ot-stat">
            <span class="ot-stat-dot" style="background:#3b82f6;"></span>
            <div>
                <div class="ot-stat-num" style="color:#1d4ed8;"><?= $totalOT ?></div>
                <div class="ot-stat-lbl">Total</div>
            </div>
        </div>
        <div class="ot-stat">
            <span class="ot-stat-dot" style="background:#f59e0b;"></span>
            <div>
                <div class="ot-stat-num" style="color:#f59e0b;"><?= $pendingOT ?></div>
                <div class="ot-stat-lbl">Pending</div>
            </div>
        </div>
        <div class="ot-stat">
            <span class="ot-stat-dot" style="background:#10b981;"></span>
            <div>
                <div class="ot-stat-num" style="color:#10b981;"><?= $approvedOT ?></div>
                <div class="ot-stat-lbl">Approved</div>
            </div>
        </div>
        <div class="ot-stat">
            <span class="ot-stat-dot" style="background:#ef4444;"></span>
            <div>
                <div class="ot-stat-num" style="color:#ef4444;"><?= $rejectedOT ?></div>
                <div class="ot-stat-lbl">Rejected</div>
            </div>
        </div>
    </div>

    <!-- Flash Alerts -->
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

    <!-- Filter Bar -->
    <form method="GET" action="<?= base_url('admin/overtime') ?>" class="ot-filter-bar">
        <?php if(isset($_GET['status'])): ?>
            <input type="hidden" name="status" value="<?= esc($_GET['status']) ?>">
        <?php endif; ?>
        
        <div class="ot-filter-group" style="flex: 2; min-width: 200px;">
            <span class="ot-filter-lbl">Employee</span>
            <select class="form-select" name="employee_id">
                <option value="">All Employees</option>
                <?php foreach ($employees as $emp): ?>
                    <option value="<?= $emp['id'] ?>" <?= (isset($filters['employee_id']) && $filters['employee_id'] == $emp['id']) ? 'selected' : '' ?>>
                        <?= esc($emp['first_name'] . ' ' . $emp['last_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="ot-filter-group" style="flex: 1; min-width: 150px;">
            <span class="ot-filter-lbl">Month</span>
            <input type="month" class="form-control" name="month" value="<?= $filters['month'] ?? '' ?>">
        </div>

        <div class="ot-filter-group" style="flex-direction: row; gap: 8px;">
            <button type="submit" class="ot-filter-btn" style="background:#0d1b2a;color:#fff;">
                <i class="ri-search-line"></i> Filter
            </button>
            <a href="<?= base_url('admin/overtime') ?>" class="ot-filter-btn" style="background:#f1f5f9;color:#475569;">
                <i class="ri-refresh-line"></i> Reset
            </a>
        </div>
    </form>

    <!-- Status Filter Pills -->
    <div class="ot-pill-nav">
        <?php
            $base_query = $_GET;
            unset($base_query['status']);
            $query_str = http_build_query($base_query);
            $all_url = base_url('admin/overtime') . ($query_str ? '?' . $query_str : '');

            $pending_query = $base_query;
            $pending_query['status'] = 'pending';
            $pending_url = base_url('admin/overtime') . '?' . http_build_query($pending_query);
        ?>
        <a href="<?= $all_url ?>"
           class="ot-pill ot-pill-all <?= (!isset($_GET['status']) || $_GET['status'] === '') ? 'active' : '' ?>">
            <i class="ri-apps-line"></i> All Requests
        </a>
        <a href="<?= $pending_url ?>"
           class="ot-pill ot-pill-pending <?= (isset($_GET['status']) && $_GET['status'] === 'pending') ? 'active' : '' ?>">
            <i class="ri-time-line"></i> Pending
            <?php if (!empty($pending_count)): ?>
                <span style="background:#f59e0b;color:#fff;border-radius:20px;padding:1px 8px;font-size:12px;"><?= $pending_count ?></span>
            <?php endif; ?>
        </a>
    </div>

    <!-- Requests Table -->
    <div class="ot-card">
        <div class="table-responsive">
            <table class="ot-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Hours</th>
                        <th>Project</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="8">
                                <div class="ot-empty">
                                    <i class="ri-time-line"></i>
                                    <p>No overtime requests found</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td>
                                    <div class="ot-emp-name"><?= esc($req['empName']) ?></div>
                                    <div class="ot-emp-code"><?= esc($req['empCode']) ?></div>
                                </td>
                                <td style="white-space:nowrap;"><?= date('M d, Y', strtotime($req['ot_date'])) ?></td>
                                <td style="font-size:15px;font-weight:600;color:#334155;">
                                    <?php
                                        $types = [
                                            'weekend'       => 'Weekend',
                                            'holiday'       => 'Holiday',
                                            'night'         => 'Night',
                                            'outside_hours' => 'Extra'
                                        ];
                                        echo $types[$req['ot_type']] ?? ucfirst($req['ot_type']);
                                    ?>
                                </td>
                                <td>
                                    <strong style="color:#0d1b2a;"><?= convert_decimal_to_time($req['ot_hours']) ?></strong>
                                </td>
                                <td style="font-size:15px;color:#000;">
                                    <?= !empty($req['project_name']) ? esc($req['project_name']) : '-' ?>
                                </td>
                                <td>
                                    <span style="font-size:15px;color:#000;" title="<?= esc($req['reason']) ?>">
                                        <?= esc(substr($req['reason'], 0, 30)) ?><?= strlen($req['reason']) > 30 ? '…' : '' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                        $badgeClass = [
                                            'pending'  => 'ot-badge-pending',
                                            'approved' => 'ot-badge-approved',
                                            'rejected' => 'ot-badge-rejected',
                                        ];
                                        $badgeIcon = [
                                            'pending'  => 'ri-time-line',
                                            'approved' => 'ri-checkbox-circle-line',
                                            'rejected' => 'ri-close-circle-line',
                                        ];
                                    ?>
                                    <span class="ot-badge <?= $badgeClass[$req['status']] ?? 'ot-badge-pending' ?>">
                                        <i class="<?= $badgeIcon[$req['status']] ?? 'ri-time-line' ?>"></i>
                                        <?= ucfirst($req['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="ot-actions">
                                        <?php if ($req['status'] === 'pending'): ?>
                                            <button class="ot-btn-icon ot-btn-approve action-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#actionModal"
                                                    data-id="<?= $req['id'] ?>"
                                                    data-action="approved"
                                                    title="Approve">
                                                <i class="ri-check-line"></i>
                                            </button>
                                            <button class="ot-btn-icon ot-btn-reject action-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#actionModal"
                                                    data-id="<?= $req['id'] ?>"
                                                    data-action="rejected"
                                                    title="Reject">
                                                <i class="ri-close-line"></i>
                                            </button>
                                        <?php else: ?>
                                            <?php if (!empty($req['admin_remarks'])): ?>
                                                <button class="ot-btn-icon ot-btn-remark" title="<?= esc($req['admin_remarks']) ?>">
                                                    <i class="ri-chat-1-line"></i>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if (strlen($req['reason']) > 30): ?>
                                            <button type="button"
                                                    class="ot-btn-icon ot-btn-view"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#reasonModal"
                                                    data-bs-reason="<?= esc($req['reason']) ?>"
                                                    title="View Reason">
                                                <i class="ri-eye-line"></i>
                                            </button>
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

</div><!-- /ot-root -->

<!-- ══ Action Modal ══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="actionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
        <div class="modal-content">
            <form action="<?= base_url('admin/overtime/update-status') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="modal_ot_id">
                <input type="hidden" name="status" id="modal_ot_status">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">
                        <i class="ri-shield-check-line me-2"></i>Review Request
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="modalMessage" style="font-size:16px;color:#334155;margin-bottom:18px;">Are you sure?</p>
                    <div class="mb-3">
                        <label for="admin_remarks" class="form-label">Remarks <span style="font-size:13px;color:#94a3b8;">(Optional for Approval, Required for Rejection)</span></label>
                        <textarea class="form-control" name="admin_remarks" id="admin_remarks" rows="3" placeholder="Enter your remarks here..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn rounded-pill px-5 fw-bold" id="modalSubmitBtn" style="background:linear-gradient(135deg,#0d1b2a,#0f3460);color:#fff;border:none;">
                        Confirm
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
                    <i class="ri-chat-quote-line me-2"></i>Overtime Reason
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
    document.addEventListener('DOMContentLoaded', function() {
        var actionModal = document.getElementById('actionModal');
        if (actionModal) {
            actionModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var id = button.getAttribute('data-id');
                var action = button.getAttribute('data-action');

                var modalTitle = actionModal.querySelector('.modal-title');
                var modalIdInput = actionModal.querySelector('#modal_ot_id');
                var modalStatusInput = actionModal.querySelector('#modal_ot_status');
                var modalMessage = actionModal.querySelector('#modalMessage');
                var submitBtn = actionModal.querySelector('#modalSubmitBtn');
                var remarksInput = actionModal.querySelector('#admin_remarks');

                modalIdInput.value = id;
                modalStatusInput.value = action;

                if (action === 'approved') {
                    modalTitle.innerHTML = '<i class="ri-checkbox-circle-line me-2"></i>Approve Overtime Request';
                    modalMessage.textContent = 'Are you sure you want to approve this overtime request?';
                    submitBtn.style.background = 'linear-gradient(135deg,#059669,#10b981)';
                    submitBtn.textContent = 'Approve';
                    remarksInput.required = false;
                } else {
                    modalTitle.innerHTML = '<i class="ri-close-circle-line me-2"></i>Reject Overtime Request';
                    modalMessage.textContent = 'Are you sure you want to REJECT this overtime request?';
                    submitBtn.style.background = 'linear-gradient(135deg,#b91c1c,#ef4444)';
                    submitBtn.textContent = 'Reject';
                    remarksInput.required = true;
                }
            });
        }

        // Reason Modal
        var reasonModal = document.getElementById('reasonModal');
        if (reasonModal) {
            reasonModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                // Fallback for icon clicks if needed
                if (!button.getAttribute('data-bs-reason')) {
                    button = button.closest('button');
                }
                var reason = button.getAttribute('data-bs-reason');
                var modalBodyInput = reasonModal.querySelector('.modal-body p');
                if (modalBodyInput) {
                    modalBodyInput.textContent = reason;
                }
            });
        }
    });
</script>
<?= $this->endSection() ?>
