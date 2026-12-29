<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<style>
/* ══════════════════════════════════════════════════════════════
   WFH Requests — Modern UI
══════════════════════════════════════════════════════════════ */
:root {
    --wfh-border:  #e4e8f0;
    --wfh-radius:  16px;
    --wfh-card:    #ffffff;
}

.wfh-root { padding: 4px 0 48px; }

/* ── Page Header ── */
.wfh-page-head {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border-radius: var(--wfh-radius);
    padding: 22px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
    box-shadow: 0 4px 24px rgba(13,27,42,.18);
}
.wfh-page-title {
    font-size: 22px;
    font-weight: 900;
    color: #fff;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.wfh-page-sub { font-size: 15px; color: rgba(255,255,255,.55); margin-top: 3px; }

/* ── Stat chips ── */
.wfh-stats { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; }
.wfh-stat {
    background: #fff;
    border: 1px solid var(--wfh-border);
    border-radius: 14px;
    padding: 12px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
    min-width: 130px;
}
.wfh-stat-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.wfh-stat-num { font-size: 24px; font-weight: 900; line-height: 1; }
.wfh-stat-lbl { font-size: 13px; font-weight: 700; color: #8898aa; text-transform: uppercase; letter-spacing: .4px; }

/* ── Status pill nav ── */
.wfh-pill-nav { display: flex; gap: 7px; flex-wrap: wrap; margin-bottom: 18px; }
.wfh-pill {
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
.wfh-pill-all      { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }
.wfh-pill-pending  { background: #fffbeb; color: #92400e; border-color: #fde68a; }
.wfh-pill-approved { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
.wfh-pill.active, .wfh-pill:hover { filter: brightness(.94); transform: translateY(-1px); box-shadow: 0 2px 8px rgba(0,0,0,.08); }
.wfh-pill-all.active      { background: #0d1b2a; color: #fff; border-color: #0d1b2a; }
.wfh-pill-pending.active  { background: #f59e0b; color: #fff; border-color: #f59e0b; }
.wfh-pill-approved.active { background: #10b981; color: #fff; border-color: #10b981; }

/* ── Card wrapper ── */
.wfh-card {
    background: var(--wfh-card);
    border: 1px solid var(--wfh-border);
    border-radius: var(--wfh-radius);
    box-shadow: 0 2px 14px rgba(13,27,42,.06);
    overflow: hidden;
}

/* ── Table ── */
.wfh-table { width: 100%; border-collapse: collapse; }
.wfh-table thead tr {
    background: #f8fafd;
    border-bottom: 2px solid var(--wfh-border);
}
.wfh-table thead th {
    padding: 11px 14px;
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: #8898aa;
    white-space: nowrap;
}
.wfh-table tbody tr { border-bottom: 1px solid #f1f5f9; transition: background .14s; }
.wfh-table tbody tr:last-child { border-bottom: none; }
.wfh-table tbody tr:hover { background: #f8fafd; }
.wfh-table tbody td { padding: 11px 14px; font-size: 15.5px; color: #334155; vertical-align: middle; }

.wfh-emp-name  { font-weight: 700; color: #0d1b2a; font-size: 15.5px; }
.wfh-emp-code  { font-size: 13.5px; color: #94a3b8; margin-top: 1px; }

/* ── Status badges ── */
.wfh-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    border-radius: 20px;
    padding: 3px 11px;
    font-size: 13.5px;
    font-weight: 700;
    white-space: nowrap;
}
.wfh-badge-pending  { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
.wfh-badge-approved { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.wfh-badge-rejected { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

/* ── Action icon buttons ── */
.wfh-actions { display: flex; gap: 5px; flex-wrap: nowrap; }
.wfh-btn-icon {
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
.wfh-btn-approve { background: #dcfce7; color: #16a34a; }
.wfh-btn-approve:hover { background: #bbf7d0; color: #15803d; }
.wfh-btn-reject  { background: #fef2f2; color: #dc2626; }
.wfh-btn-reject:hover  { background: #fee2e2; color: #b91c1c; }

/* ── Resolved note ── */
.wfh-resolved-note { font-size: 14.5px; color: #000; font-style: italic; }
.wfh-resolved-note small { display: block; font-size: 13px; color: #94a3b8; margin-top: 2px; font-style: normal; }

/* ── Empty state ── */
.wfh-empty { text-align: center; padding: 48px 24px; color: #94a3b8; }
.wfh-empty i { font-size: calc(2.6rem + 2px); display: block; margin-bottom: 10px; opacity: .35; }
.wfh-empty p { font-size: 15.5px; margin: 0; }

/* ── Action Modal ── */
#actionModal .modal-content {
    border-radius: 20px;
    border: none;
    box-shadow: 0 24px 64px rgba(0,0,0,.16);
    overflow: hidden;
}
#actionModal .modal-header {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border: none;
    padding: 20px 24px;
    border-radius: 20px 20px 0 0;
}
#actionModal .modal-title  { color: #fff; font-weight: 800; font-size: 17px; }
#actionModal .btn-close     { filter: brightness(0) invert(1); }
#actionModal .modal-body    { padding: 24px; }
#actionModal .form-label    { font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #000; }
#actionModal .form-control  { border-radius: 9px; border: 1.5px solid #e2e8f0; font-size: 15.5px; padding: 9px 12px; transition: border-color .15s; }
#actionModal .form-control:focus { border-color: #0f3460; box-shadow: 0 0 0 3px rgba(15,52,96,.12); }
#actionModal .modal-footer  { padding: 16px 24px; background: #f8fafd; border-top: 1px solid var(--wfh-border); }
</style>

<div class="wfh-root">

    <!-- Page Header -->
    <div class="wfh-page-head">
        <div>
            <h4 class="wfh-page-title">
                <i class="ri-home-office-line" style="opacity:.85;"></i>
                Manage WFH Requests
            </h4>
            <p class="wfh-page-sub">Review and action employee work-from-home requests</p>
        </div>
    </div>

    <!-- Flash Alerts -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="ri-checkbox-circle-line me-2"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="ri-error-warning-line me-2"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php
        $totalRequests    = count($requests);
        $pendingRequests  = count(array_filter($requests, fn($r) => $r['status'] === 'pending'));
        $approvedRequests = count(array_filter($requests, fn($r) => $r['status'] === 'approved'));
        $rejectedRequests = count(array_filter($requests, fn($r) => $r['status'] === 'rejected'));
    ?>

    <!-- Stat Chips -->
    <div class="wfh-stats">
        <div class="wfh-stat">
            <span class="wfh-stat-dot" style="background:#3b82f6;"></span>
            <div>
                <div class="wfh-stat-num" style="color:#1d4ed8;"><?= $totalRequests ?></div>
                <div class="wfh-stat-lbl">Total</div>
            </div>
        </div>
        <div class="wfh-stat">
            <span class="wfh-stat-dot" style="background:#f59e0b;"></span>
            <div>
                <div class="wfh-stat-num" style="color:#f59e0b;"><?= $pendingRequests ?></div>
                <div class="wfh-stat-lbl">Pending</div>
            </div>
        </div>
        <div class="wfh-stat">
            <span class="wfh-stat-dot" style="background:#10b981;"></span>
            <div>
                <div class="wfh-stat-num" style="color:#10b981;"><?= $approvedRequests ?></div>
                <div class="wfh-stat-lbl">Approved</div>
            </div>
        </div>
        <div class="wfh-stat">
            <span class="wfh-stat-dot" style="background:#ef4444;"></span>
            <div>
                <div class="wfh-stat-num" style="color:#ef4444;"><?= $rejectedRequests ?></div>
                <div class="wfh-stat-lbl">Rejected</div>
            </div>
        </div>
    </div>

    <!-- Status Filter Pills -->
    <div class="wfh-pill-nav">
        <a href="<?= base_url('admin/wfh') ?>"
           class="wfh-pill wfh-pill-all <?= (!isset($_GET['status']) || $_GET['status'] === '') ? 'active' : '' ?>">
            <i class="ri-apps-line"></i> All
        </a>
        <a href="<?= base_url('admin/wfh?status=pending') ?>"
           class="wfh-pill wfh-pill-pending <?= (isset($_GET['status']) && $_GET['status'] === 'pending') ? 'active' : '' ?>">
            <i class="ri-time-line"></i> Pending
        </a>
        <a href="<?= base_url('admin/wfh?status=approved') ?>"
           class="wfh-pill wfh-pill-approved <?= (isset($_GET['status']) && $_GET['status'] === 'approved') ? 'active' : '' ?>">
            <i class="ri-checkbox-circle-line"></i> Approved
        </a>
    </div>

    <!-- Requests Table -->
    <div class="wfh-card">
        <div class="table-responsive">
            <table class="wfh-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Date Range</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Applied On</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($requests)): ?>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td>
                                    <div class="wfh-emp-name"><?= esc($r['empName']) ?></div>
                                    <div class="wfh-emp-code"><?= esc($r['empCode']) ?></div>
                                </td>
                                <td style="white-space:nowrap;">
                                    <?= date('M d, Y', strtotime($r['from_date'])) ?>
                                    <?php if($r['from_date'] != $r['to_date']): ?>
                                        &ndash; <?= date('M d, Y', strtotime($r['to_date'])) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-wrap" style="max-width:280px;font-size:15px;color:#000;"><?= esc($r['reason']) ?></td>
                                <td>
                                    <?php
                                        $badgeClass = 'wfh-badge-pending';
                                        $badgeIcon  = 'ri-time-line';
                                        if ($r['status'] == 'approved') { $badgeClass = 'wfh-badge-approved'; $badgeIcon = 'ri-checkbox-circle-line'; }
                                        if ($r['status'] == 'rejected') { $badgeClass = 'wfh-badge-rejected'; $badgeIcon = 'ri-close-circle-line'; }
                                    ?>
                                    <span class="wfh-badge <?= $badgeClass ?>">
                                        <i class="<?= $badgeIcon ?>"></i>
                                        <?= ucfirst($r['status']) ?>
                                    </span>
                                </td>
                                <td style="white-space:nowrap;font-size:14.5px;color:#000;">
                                    <?= date('M d, Y H:i', strtotime($r['created_at'])) ?>
                                </td>
                                <td>
                                    <?php if ($r['status'] == 'pending'): ?>
                                        <div class="wfh-actions">
                                            <button type="button"
                                                    class="wfh-btn-icon wfh-btn-approve"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#actionModal"
                                                    data-id="<?= $r['id'] ?>"
                                                    data-action="approved"
                                                    title="Approve">
                                                <i class="ri-check-line"></i>
                                            </button>
                                            <button type="button"
                                                    class="wfh-btn-icon wfh-btn-reject"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#actionModal"
                                                    data-id="<?= $r['id'] ?>"
                                                    data-action="rejected"
                                                    title="Reject">
                                                <i class="ri-close-line"></i>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span class="wfh-resolved-note">
                                            <?= ucfirst($r['status']) ?> by Admin
                                            <?php if(!empty($r['admin_remarks'])): ?>
                                                <small>Note: <?= esc($r['admin_remarks']) ?></small>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="wfh-empty">
                                    <i class="ri-home-office-line"></i>
                                    <p>No WFH requests found.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /wfh-root -->

<!-- Action Modal -->
<div class="modal fade" id="actionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:460px;">
        <div class="modal-content">
            <form action="" method="POST" id="actionForm">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="actionModalTitle">
                        <i class="ri-checkbox-circle-line me-2"></i>Action
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="status" id="actionStatus">
                    <p id="actionMessage" class="mb-3" style="font-size:15.5px;color:#334155;"></p>
                    <div class="mb-3">
                        <label class="form-label">Remarks (Optional)</label>
                        <textarea class="form-control" name="remarks" rows="3" placeholder="Add a note for the employee..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn rounded-pill px-5 fw-bold" id="actionSubmitBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    var actionModal = document.getElementById('actionModal');
    actionModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var id = button.getAttribute('data-id');
        var action = button.getAttribute('data-action');

        var form = document.getElementById('actionForm');
        form.action = '<?= base_url('admin/wfh/updateStatus') ?>/' + id;

        document.getElementById('actionStatus').value = action;

        var titleEl = document.getElementById('actionModalTitle');
        var submitBtn = document.getElementById('actionSubmitBtn');

        if (action === 'approved') {
            titleEl.innerHTML = '<i class="ri-checkbox-circle-line me-2"></i>Approve Request';
            document.getElementById('actionMessage').textContent = 'Are you sure you want to approve this WFH request?';
            submitBtn.style.cssText = 'background:linear-gradient(135deg,#10b981,#059669);color:#fff;border:none;';
            submitBtn.textContent = 'Approve';
        } else {
            titleEl.innerHTML = '<i class="ri-close-circle-line me-2"></i>Reject Request';
            document.getElementById('actionMessage').textContent = 'Are you sure you want to reject this WFH request?';
            submitBtn.style.cssText = 'background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;border:none;';
            submitBtn.textContent = 'Reject';
        }
    });
</script>

<?= $this->endSection() ?>
