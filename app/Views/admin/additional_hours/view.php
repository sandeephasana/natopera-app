<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;gap:12px;margin-bottom:24px;flex-wrap:wrap;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:3px 0 0;}
.back-btn{display:inline-flex;align-items:center;gap:5px;padding:8px 14px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:14px;font-weight:700;color:#374151;text-decoration:none;flex-shrink:0;}
.back-btn:hover{border-color:#0284c7;color:#0284c7;}

/* Detail card */
.detail-card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);max-width:680px;overflow:hidden;}
.det-header{padding:22px 26px 18px;border-bottom:1px solid #f1f2f4;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;}
.det-id{font-size:14px;color:#000;font-weight:700;letter-spacing:.4px;}
.det-title{font-size:20px;font-weight:900;color:#111111;margin:4px 0 0;}

/* Status badge */
.badge{border-radius:20px;padding:5px 14px;font-size:14px;font-weight:800;display:inline-flex;align-items:center;gap:5px;}

/* Sections */
.det-section{padding:20px 26px;border-bottom:1px solid #f1f2f4;}
.det-section:last-child{border-bottom:none;}
.det-section-title{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-bottom:14px;}
.det-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
@media(max-width:500px){.det-grid{grid-template-columns:1fr;}}
.det-item{}
.det-lbl{font-size:13px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;}
.det-val{font-size:16px;font-weight:600;color:#111111;}
.det-val.big{font-size:20px;font-weight:900;}
.det-val.muted{color:#000;font-weight:400;}

/* Timeline slot */
.time-block{background:#f0f9ff;border-radius:14px;padding:14px 18px;display:flex;align-items:center;gap:14px;}
.time-icon{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#0284c7,#38bdf8);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.time-icon i{font-size:20px;color:#fff;}
.time-range{font-size:18px;font-weight:900;color:#111111;}
.time-dur{font-size:14px;color:#0284c7;font-weight:700;margin-top:2px;}

/* Reason box */
.reason-box{background:#f9fafb;border-left:4px solid #0284c7;border-radius:0 12px 12px 0;padding:14px 18px;font-size:16px;color:#374151;line-height:1.6;}

/* Notes box */
.notes-box{background:#fffbeb;border-left:4px solid #f59e0b;border-radius:0 12px 12px 0;padding:14px 18px;font-size:16px;color:#374151;line-height:1.6;}

/* Actions */
.det-actions{padding:18px 26px;background:#f9fafb;display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.btn-approve{display:inline-flex;align-items:center;gap:6px;background:#059669;color:#fff;border:none;border-radius:12px;padding:10px 20px;font-size:15px;font-weight:800;cursor:pointer;}
.btn-reject{display:inline-flex;align-items:center;gap:6px;background:#dc2626;color:#fff;border:none;border-radius:12px;padding:10px 20px;font-size:15px;font-weight:800;cursor:pointer;}
.btn-edit{display:inline-flex;align-items:center;gap:6px;background:#fff;color:#374151;border:1.5px solid #e5e7eb;border-radius:12px;padding:10px 18px;font-size:15px;font-weight:700;text-decoration:none;}
.btn-del{display:inline-flex;align-items:center;gap:6px;background:#fff;color:#dc2626;border:1.5px solid #fca5a5;border-radius:12px;padding:10px 18px;font-size:15px;font-weight:700;cursor:pointer;}

/* Modal */
.modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:1000;align-items:center;justify-content:center;}
.modal-bg.open{display:flex;}
.nmodal{background:#fff;border-radius:20px;padding:28px;width:420px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.15);}
.modal-title{font-size:18px;font-weight:900;color:#111111;margin:0 0 16px;}
.nmodal textarea{width:100%;padding:10px 13px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:15px;font-family:inherit;resize:vertical;min-height:80px;box-sizing:border-box;}
.modal-row{display:flex;gap:10px;margin-top:16px;justify-content:flex-end;}
.modal-cancel{padding:9px 18px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:15px;font-weight:700;cursor:pointer;}

@media (max-width: 768px) {
  .wrapper,
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 0 !important;
  }
  .page-container {
    padding: 0 !important;
  }
  .pg {
    padding: 16px 12px 40px;
  }
  .detail-card {
    border-radius: 16px;
  }
  .det-header {
    padding: 16px !important;
    flex-direction: column;
    align-items: flex-start;
    gap: 12px !important;
  }
  .det-header > div:last-child {
    text-align: left !important;
  }
  .det-section {
    padding: 16px !important;
  }
  .det-actions {
    padding: 16px !important;
    flex-direction: column;
    align-items: stretch;
    gap: 10px !important;
  }
  .det-actions form {
    width: 100%;
  }
  .btn-approve, .btn-reject, .btn-edit, .btn-del {
    width: 100%;
    justify-content: center;
    box-sizing: border-box;
  }
  .pg-hd {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px !important;
  }
  .nmodal {
    width: 100%;
    padding: 20px;
  }
}
</style>

<div class="pg">

    <!-- Flash messages -->
    <?php if (session()->getFlashdata('success')): ?>
        <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;font-weight:600;max-width:680px;">
            <i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;font-weight:600;max-width:680px;">
            <i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="pg-hd">
        <a href="<?= base_url('admin/additional-hours') ?>" data-back class="back-btn">
            <i class="ri-arrow-left-line"></i> All Requests
        </a>
        <div>
            <h1 class="pg-title">Additional Hours Request<?= help_button('admin.additional_hours.view') ?></h1>
            <p class="pg-sub">
                <?= esc($request['affiliate_name'] ?? '') ?>
                <?= $request['school_name'] ? ' · ' . esc($request['school_name']) : '' ?>
            </p>
        </div>
        <span class="ds-badge ds-badge-<?= $request['status'] ?>">
            <?= $request['status'] === 'pending' ? '<i class="ri-time-line"></i>' : ($request['status'] === 'approved' ? '<i class="ri-checkbox-circle-line"></i>' : '<i class="ri-close-circle-line"></i>') ?>
            <?= ucfirst($request['status']) ?>
        </span>
    </div>

    <div class="detail-card">

        <!-- ID + Date submitted -->
        <div class="det-header">
            <div>
                <div class="det-id">REQUEST #<?= str_pad($request['id'], 5, '0', STR_PAD_LEFT) ?></div>
                <div class="det-title">
                    <?= date('l, d M Y', strtotime($request['request_date'])) ?>
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:13px;color:#000;">Submitted</div>
                <div style="font-size:15px;font-weight:700;color:#374151;">
                    <?= date('d M Y, g:i A', strtotime($request['created_at'])) ?>
                </div>
            </div>
        </div>

        <!-- Parties -->
        <div class="det-section">
            <div class="det-section-title">Parties</div>
            <div class="det-grid">
                <div class="det-item">
                    <div class="det-lbl">Rental Affiliate</div>
                    <div class="det-val"><?= esc($request['affiliate_name'] ?? '—') ?></div>
                </div>
                <div class="det-item">
                    <div class="det-lbl">School</div>
                    <div class="det-val"><?= esc($request['school_name'] ?? '—') ?></div>
                </div>
                <div class="det-item">
                    <div class="det-lbl">Studio / Location</div>
                    <div class="det-val <?= empty($request['location_name']) ? 'muted' : '' ?>">
                        <?= esc($request['location_name'] ?? 'Any studio') ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Time slot -->
        <div class="det-section">
            <div class="det-section-title">Requested Time Slot</div>
            <?php
                $sm   = strtotime($request['start_time']);
                $em   = strtotime($request['end_time']);
                $mins = (int) $request['duration_minutes'];
                $durText = ($mins >= 60 ? floor($mins/60).'h ' : '') . ($mins % 60 ? ($mins % 60).'m' : '');
            ?>
            <div class="time-block">
                <div class="time-icon"><i class="ri-time-line"></i></div>
                <div>
                    <div class="time-range">
                        <?= date('g:i A', $sm) ?> – <?= date('g:i A', $em) ?>
                    </div>
                    <div class="time-dur"><?= trim($durText) ?> of studio time</div>
                </div>
            </div>
        </div>

        <!-- Reason -->
        <div class="det-section">
            <div class="det-section-title">Reason</div>
            <div class="reason-box"><?= nl2br(esc($request['reason'] ?? '—')) ?></div>
        </div>

        <!-- Review info (if reviewed) -->
        <?php if ($request['status'] !== 'pending'): ?>
        <div class="det-section">
            <div class="det-section-title">Review</div>
            <div class="det-grid" style="margin-bottom:10px;">
                <div class="det-item">
                    <div class="det-lbl">Reviewed By</div>
                    <div class="det-val"><?= esc($request['reviewed_by_name'] ?? '—') ?></div>
                </div>
                <div class="det-item">
                    <div class="det-lbl">Reviewed At</div>
                    <div class="det-val">
                        <?= $request['reviewed_at'] ? date('d M Y, g:i A', strtotime($request['reviewed_at'])) : '—' ?>
                    </div>
                </div>
            </div>
            <?php if (!empty($request['notes'])): ?>
            <div class="notes-box"><?= nl2br(esc($request['notes'])) ?></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Action bar -->
        <div class="det-actions">
            <?php if ($request['status'] === 'pending' && in_array($role, ['super_admin','school_admin'])): ?>
                <button class="btn-approve" onclick="document.getElementById('approveModal').classList.add('open')">
                    <i class="ri-checkbox-circle-line"></i> Approve
                </button>
                <button class="btn-reject" onclick="document.getElementById('rejectModal').classList.add('open')">
                    <i class="ri-close-circle-line"></i> Reject
                </button>
            <?php endif; ?>

            <?php if ($request['status'] === 'pending'): ?>
                <a href="<?= base_url('admin/additional-hours/edit/'.$request['id']) ?>" class="btn-edit">
                    <i class="ri-edit-line"></i> Edit
                </a>
                <form method="post" action="<?= base_url('admin/additional-hours/delete/'.$request['id']) ?>"
                      onsubmit="return confirm('Delete this request permanently?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-del">
                        <i class="ri-delete-bin-line"></i> Delete
                    </button>
                </form>
            <?php endif; ?>

            <?php if (empty($request['status']) || $request['status'] !== 'pending'): ?>
                <span style="font-size:14px;color:#000;">
                    <?= $request['status'] === 'approved' ? 'This request has been approved.' : 'This request has been rejected.' ?>
                </span>
            <?php endif; ?>
        </div>

    </div><!-- /detail-card -->
</div>

<!-- Approve Modal -->
<div class="modal-bg" id="approveModal">
    <div class="nmodal">
        <h3 class="modal-title"><i class="ri-checkbox-circle-line" style="color:#059669;"></i> Approve Request</h3>
        <form method="post" action="<?= base_url('admin/additional-hours/approve/'.$request['id']) ?>">
            <?= csrf_field() ?>
            <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Note for affiliate (optional)</label>
            <textarea name="notes" placeholder="e.g. Approved — ensure studio is clean after use."></textarea>
            <div class="modal-row">
                <button type="button" class="modal-cancel" onclick="closeModals()">Cancel</button>
                <button type="submit" style="padding:9px 20px;border-radius:10px;border:none;background:#059669;color:#fff;font-size:15px;font-weight:800;cursor:pointer;">
                    Confirm Approval
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal-bg" id="rejectModal">
    <div class="nmodal">
        <h3 class="modal-title"><i class="ri-close-circle-line" style="color:#dc2626;"></i> Reject Request</h3>
        <form method="post" action="<?= base_url('admin/additional-hours/reject/'.$request['id']) ?>">
            <?= csrf_field() ?>
            <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Reason for rejection <span style="color:#ef4444;">*</span></label>
            <textarea name="notes" required placeholder="e.g. Studio is already booked on that day."></textarea>
            <div class="modal-row">
                <button type="button" class="modal-cancel" onclick="closeModals()">Cancel</button>
                <button type="submit" style="padding:9px 20px;border-radius:10px;border:none;background:#dc2626;color:#fff;font-size:15px;font-weight:800;cursor:pointer;">
                    Confirm Rejection
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function closeModals() {
    document.querySelectorAll('.modal-bg').forEach(m => m.classList.remove('open'));
}
document.querySelectorAll('.modal-bg').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) closeModals(); });
});
</script>
<?= $this->endSection() ?>
