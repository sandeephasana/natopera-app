<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;gap:12px;margin-bottom:24px;flex-wrap:wrap;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:3px 0 0;}
.back-btn{display:inline-flex;align-items:center;gap:5px;padding:8px 14px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:14px;font-weight:700;color:#374151;text-decoration:none;flex-shrink:0;}
.back-btn:hover{border-color:#0284c7;color:#0284c7;}
.btn-print{display:inline-flex;align-items:center;gap:5px;padding:8px 16px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:14px;font-weight:700;cursor:pointer;}

/* Invoice card */
.inv-card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);max-width:820px;overflow:hidden;}

/* Header */
.inv-head{padding:26px 32px;display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;border-bottom:2px solid #f1f2f4;}
.inv-brand{font-size:26px;font-weight:900;color:#0284c7;letter-spacing:-.5px;}
.inv-brand-sub{font-size:13px;color:#000;margin-top:2px;}
.inv-num{font-size:28px;font-weight:900;color:#111111;text-align:right;}
.inv-date{font-size:14px;color:#000;text-align:right;margin-top:4px;}

/* Status banner */
.inv-status{padding:10px 32px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;}
.badge{border-radius:20px;padding:5px 14px;font-size:14px;font-weight:800;display:inline-flex;align-items:center;gap:5px;}

/* Parties */
.inv-parties{display:grid;grid-template-columns:1fr 1fr;gap:20px;padding:20px 32px;border-bottom:1px solid #f1f2f4;}
.p-lbl{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-bottom:5px;}
.p-name{font-size:17px;font-weight:800;color:#111111;}
.p-sub{font-size:14px;color:#000;margin-top:2px;}

/* Section */
.inv-section{padding:20px 32px;border-bottom:1px solid #f1f2f4;}
.inv-section:last-child{border-bottom:none;}
.sec-title{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-bottom:14px;}

/* Line item tables */
table.li{width:100%;border-collapse:collapse;}
table.li th{font-size:12.5px;color:#000;font-weight:700;padding:6px 10px;text-align:left;border-bottom:1px solid #f1f2f4;}
table.li td{font-size:15px;padding:9px 10px;border-bottom:1px solid #f9fafb;color:#374151;}
table.li tr:last-child td{border-bottom:none;}

/* Totals */
.inv-total{padding:18px 32px 24px;background:#f9fafb;border-top:1px solid #f1f2f4;}
.total-row{display:flex;justify-content:space-between;padding:4px 0;font-size:15px;color:#000;}
.total-grand{border-top:2px solid #e5e7eb;margin-top:10px;padding-top:12px;display:flex;justify-content:space-between;align-items:center;}
.tg-lbl{font-size:18px;font-weight:800;color:#111111;}
.tg-val{font-size:26px;font-weight:900;color:#0284c7;}

/* Notes */
.notes-box{background:#fffbeb;border-left:4px solid #f59e0b;border-radius:0 10px 10px 0;padding:12px 16px;font-size:15px;color:#374151;line-height:1.6;margin-top:10px;}

/* Action footer */
.inv-actions{padding:16px 32px;background:#fff;border-top:1px solid #f1f2f4;display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.btn-pay{display:inline-flex;align-items:center;gap:6px;background:#059669;color:#fff;border:none;border-radius:12px;padding:10px 20px;font-size:15px;font-weight:800;cursor:pointer;}
.btn-del{display:inline-flex;align-items:center;gap:6px;background:#fff;color:#dc2626;border:1.5px solid #fca5a5;border-radius:12px;padding:10px 18px;font-size:15px;font-weight:700;cursor:pointer;}

/* Modal */
.modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;align-items:center;justify-content:center;}
.modal-bg.show{display:flex;}
.modal-box{background:#fff;border-radius:20px;padding:28px;width:400px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.18);}
.modal-title{font-size:18px;font-weight:900;color:#111111;margin:0 0 16px;display:flex;align-items:center;gap:8px;}
.modal-box label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:6px;}
.modal-box input,.modal-box textarea{width:100%;padding:10px 13px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:15px;font-family:inherit;outline:none;box-sizing:border-box;}
.modal-box textarea{resize:vertical;min-height:70px;}
.modal-row{display:flex;gap:10px;justify-content:flex-end;margin-top:14px;}
.modal-cancel{padding:9px 18px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:15px;font-weight:700;cursor:pointer;}

/* Print */
@media print{.pg-hd,.inv-actions,.modal-bg{display:none!important;}.pg{background:#fff;padding:0;}.inv-card{box-shadow:none;border:none;}}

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
  .inv-card {
    border-radius: 16px;
  }
  .inv-head {
    padding: 18px 20px !important;
    flex-direction: column;
    align-items: flex-start;
    gap: 12px !important;
  }
  .inv-head > div:last-child {
    text-align: left !important;
  }
  .inv-num, .inv-date {
    text-align: left !important;
  }
  .inv-status {
    padding: 12px 20px !important;
    flex-direction: column;
    align-items: flex-start;
    gap: 10px !important;
  }
  .inv-parties {
    grid-template-columns: 1fr !important;
    gap: 16px !important;
    padding: 16px 20px !important;
  }
  .inv-section {
    padding: 16px 20px !important;
  }
  .inv-total {
    padding: 16px 20px !important;
  }
  .inv-actions {
    padding: 16px 20px !important;
    flex-direction: column;
    align-items: stretch;
    gap: 10px !important;
  }
  .inv-actions form {
    width: 100%;
  }
  .btn-pay, .btn-del, .inv-actions button, .inv-actions a, .inv-actions span {
    width: 100%;
    justify-content: center;
    box-sizing: border-box;
  }
  .pg-hd {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px !important;
  }
  .btn-print {
    width: 100%;
    justify-content: center;
    box-sizing: border-box;
  }
  .modal-box {
    width: 100%;
    padding: 20px;
  }
  table.li {
    display: block;
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }
}
</style>

<div class="pg">

    <!-- Flash messages -->
    <?php if (session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;font-weight:600;max-width:820px;">
        <i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?>
    </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;font-weight:600;max-width:820px;">
        <i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?>
    </div>
    <?php endif; ?>

    <!-- Page header -->
    <div class="pg-hd">
        <a href="<?= base_url('admin/rental-billing') ?>" class="back-btn">
            <i class="ri-arrow-left-line"></i> Billing
        </a>
        <div>
            <h1 class="pg-title">INV-<?= str_pad($invoice['id'], 5, '0', STR_PAD_LEFT) ?><?= help_button('admin.rental_billing.view') ?></h1>
            <p class="pg-sub"><?= esc($invoice['affiliate_name'] ?? '') ?> · <?= date('d M Y', strtotime($invoice['period_start'])) ?> – <?= date('d M Y', strtotime($invoice['period_end'])) ?></p>
        </div>
        <button class="btn-print" onclick="window.print()"><i class="ri-printer-line"></i> Print</button>
    </div>

    <div class="inv-card">

        <!-- Invoice header -->
        <div class="inv-head">
            <div>
                <div class="inv-brand">NATOPERA</div>
                <div class="inv-brand-sub">Rental Billing System</div>
            </div>
            <div>
                <div class="inv-num">INV-<?= str_pad($invoice['id'], 5, '0', STR_PAD_LEFT) ?></div>
                <div class="inv-date">Generated <?= date('d M Y', strtotime($invoice['created_at'])) ?></div>
                <div class="inv-date">
                    Period: <?= date('d M Y', strtotime($invoice['period_start'])) ?> – <?= date('d M Y', strtotime($invoice['period_end'])) ?>
                </div>
            </div>
        </div>

        <!-- Status + type bar -->
        <div class="inv-status">
            <div style="display:flex;gap:8px;align-items:center;">
                <span class="ds-badge ds-badge-<?= $invoice['status'] ?>"><?= ucfirst($invoice['status']) ?></span>
                <span class="ds-badge ds-badge-<?= $invoice['billing_type'] ?>">
                    <?= str_replace('_', ' ', ucfirst($invoice['billing_type'])) ?>
                </span>
            </div>
            <?php if ($invoice['paid_at']): ?>
            <div style="font-size:14px;color:#059669;font-weight:700;">
                <i class="ri-checkbox-circle-line"></i> Paid on <?= date('d M Y', strtotime($invoice['paid_at'])) ?>
                · Ref: <?= esc($invoice['payment_ref'] ?? '') ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Parties -->
        <div class="inv-parties">
            <div>
                <div class="p-lbl">Bill From</div>
                <div class="p-name"><?= esc($invoice['school_name'] ?? 'School') ?></div>
                <div class="p-sub">Studio Provider</div>
            </div>
            <div>
                <div class="p-lbl">Bill To</div>
                <div class="p-name"><?= esc($invoice['affiliate_name'] ?? 'Affiliate') ?></div>
                <div class="p-sub">Rental Affiliate</div>
            </div>
        </div>

        <!-- V7.1.000 — agreement-generated invoices carry a frozen calculation; legacy invoices keep the live sections -->
        <?= view('admin/rental_billing/_agreement_calc', ['invoice' => $invoice, 'flat' => true]) ?>
        <?php $isAutoInvoice = isset($invoice['scheduled_hours']) && $invoice['scheduled_hours'] !== null; ?>

        <!-- Regular weekly schedule slots -->
        <?php if (!$isAutoInvoice && !empty($scheduleSlots)): ?>
        <?php
            $days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
            $regMins = 0;
            foreach ($scheduleSlots as $s) {
                $diff = strtotime($s['end_time']) - strtotime($s['start_time']);
                if ($diff > 0) $regMins += $diff / 60;
            }
            $pStart = new DateTime($invoice['period_start']);
            $pEnd   = new DateTime($invoice['period_end']);
            $days_count = (int)$pStart->diff($pEnd)->days + 1;
            $weeks  = round($days_count / 7, 2);
            $regHrs = round(($regMins / 60) * $weeks, 2);
        ?>
        <div class="inv-section">
            <div class="sec-title">Regular Weekly Schedule (<?= $weeks ?> weeks)</div>
            <table class="li">
                <thead><tr>
                    <th>Day</th><th>Time Slot</th><th>Studio</th><th>Duration / Week</th>
                </tr></thead>
                <tbody>
                <?php foreach ($scheduleSlots as $s):
                    $sm = strtotime($s['start_time']); $em = strtotime($s['end_time']);
                    $m  = ($em > $sm) ? ($em - $sm) / 60 : 0;
                ?>
                <tr>
                    <td><?= $days[$s['day_of_week']] ?? '?' ?></td>
                    <td><?= date('g:i A', $sm) ?> – <?= date('g:i A', $em) ?></td>
                    <td><?= esc($s['location_name'] ?? 'General') ?></td>
                    <td><?= floor($m/60) ?>h <?= $m%60 ? ($m%60).'m' : '' ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top:10px;font-size:14px;color:#374151;font-weight:600;">
                Subtotal: <?= $regHrs ?> hrs over <?= $weeks ?> weeks
            </div>
        </div>
        <?php endif; ?>

        <!-- Approved additional hours in this period -->
        <?php if (!$isAutoInvoice && !empty($extraHours)): ?>
        <?php
            $extMins = 0;
            foreach ($extraHours as $e) {
                $diff = strtotime($e['end_time']) - strtotime($e['start_time']);
                if ($diff > 0) $extMins += $diff / 60;
            }
            $extHrs = round($extMins / 60, 2);
        ?>
        <div class="inv-section">
            <div class="sec-title">Additional Hours (Approved) — <?= count($extraHours) ?> request<?= count($extraHours) !== 1 ? 's' : '' ?></div>
            <table class="li">
                <thead><tr>
                    <th>Date</th><th>Time Slot</th><th>Studio</th><th>Duration</th><th>Reason</th>
                </tr></thead>
                <tbody>
                <?php foreach ($extraHours as $e):
                    $sm = strtotime($e['start_time']); $em = strtotime($e['end_time']);
                    $m  = ($em > $sm) ? ($em - $sm) / 60 : 0;
                ?>
                <tr>
                    <td><?= date('D, d M Y', strtotime($e['request_date'])) ?></td>
                    <td><?= date('g:i A', $sm) ?> – <?= date('g:i A', $em) ?></td>
                    <td><?= esc($e['location_name'] ?? 'General') ?></td>
                    <td><?= floor($m/60) ?>h <?= $m%60 ? ($m%60).'m' : '' ?></td>
                    <td style="font-size:13px;max-width:140px;"><?= esc($e['reason'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top:10px;font-size:14px;color:#374151;font-weight:600;">
                Subtotal: <?= $extHrs ?> hrs
            </div>
        </div>
        <?php endif; ?>

        <!-- Notes (if any — auto-generated breakdown goes here) -->
        <?php if (!empty($invoice['notes'])): ?>
        <div class="inv-section">
            <div class="sec-title">Notes</div>
            <div class="notes-box"><?= nl2br(esc($invoice['notes'])) ?></div>
        </div>
        <?php endif; ?>

        <!-- Total -->
        <div class="inv-total">
            <div class="total-row"><span>Original Invoice</span><span>$<?= number_format($invoice['amount'], 2) ?></span></div>
            <?php if (($creditInfo['credit_applied'] ?? 0) > 0.005): ?>
                <div class="total-row" style="color:#059669;"><span>Credits Applied</span><span>−$<?= number_format($creditInfo['credit_applied'], 2) ?></span></div>
                <?php foreach ($creditInfo['applications'] as $app): ?>
                <div class="total-row" style="font-size:13px;color:#000;"><span>Credit Source</span><span>$<?= number_format((float) $app['amount'], 2) ?> — <?= $app['source_period_start'] ? date('F Y', strtotime($app['source_period_start'])) : '' ?> Reconciliation #<?= (int) $app['source_reconciliation_id'] ?></span></div>
                <?php endforeach; ?>
            <?php endif; ?>
            <div class="total-grand">
                <span class="tg-lbl"><?= ($creditInfo['credit_applied'] ?? 0) > 0.005 ? 'Amount Due After Credits' : 'Total Amount Due' ?></span>
                <span class="tg-val">$<?= number_format($creditInfo['amount_due'] ?? $invoice['amount'], 2) ?></span>
            </div>
        </div>

        <!-- Payment submissions (new workflow) -->
        <?php
            $submissions = $submissions ?? [];
            $pendingVerif = array_filter($submissions, fn($s) => $s['status'] === 'pending_verification');
        ?>
        <?php if (!empty($submissions)): ?>
        <div class="inv-section">
            <div class="sec-title" style="display:flex;align-items:center;justify-content:space-between;">
                <span>Payment Submissions</span>
                <?php if (!empty($pendingVerif) && in_array($role, ['super_admin','school_admin'])): ?>
                <span style="font-size:12px;background:#fef3c7;color:#92400e;padding:3px 8px;border-radius:6px;font-weight:700;">
                    <?= count($pendingVerif) ?> pending review
                </span>
                <?php endif; ?>
            </div>
            <table class="li">
                <thead><tr>
                    <th>Date</th><th>Amount</th><th>Method</th><th>Transaction ID</th><th>Status</th><th>Proof</th>
                    <?php if (in_array($role, ['super_admin','school_admin'])): ?><th>Actions</th><?php endif; ?>
                </tr></thead>
                <tbody>
                <?php foreach ($submissions as $sub):
                    $sBadge = match($sub['status']) {
                        'approved' => 'background:#d1fae5;color:#065f46;',
                        'rejected' => 'background:#fee2e2;color:#991b1b;',
                        default    => 'background:#fef3c7;color:#92400e;',
                    };
                ?>
                <tr>
                    <td><?= date('m/d/Y', strtotime($sub['payment_date'] ?: $sub['created_at'])) ?></td>
                    <td style="font-weight:700;">$<?= number_format((float)$sub['amount'], 2) ?></td>
                    <td><?= esc($sub['payment_method'] ?: '—') ?></td>
                    <td style="font-size:13px;"><?= esc($sub['transaction_id'] ?: '—') ?></td>
                    <td><span class="ds-badge" style="<?= $sBadge ?>"><?= ucfirst(str_replace('_',' ',$sub['status'])) ?></span>
                        <?php if ($sub['review_notes'] && $sub['status'] === 'rejected'): ?>
                            <div style="font-size:12px;color:#dc2626;margin-top:3px;"><?= esc($sub['review_notes']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php foreach ($sub['proofs'] ?? [] as $pr): ?>
                            <a href="<?= base_url('admin/rental-billing/proof/' . (int) $pr['id']) ?>" target="_blank" style="display:block;font-size:13px;color:#0369a1;">
                                <i class="ri-attachment-line"></i> <?= esc($pr['file_name']) ?></a>
                        <?php endforeach; ?>
                        <?php if (empty($sub['proofs'])): ?>—<?php endif; ?>
                    </td>
                    <?php if (in_array($role, ['super_admin','school_admin'])): ?>
                    <td>
                        <?php if ($sub['status'] === 'pending_verification'): ?>
                        <form method="post" action="<?= base_url('admin/rental-billing/approve-submission/'.$sub['id']) ?>" style="display:inline;">
                            <?= csrf_field() ?>
                            <button type="submit" style="padding:4px 10px;border-radius:7px;border:none;background:#d1fae5;color:#065f46;font-size:13px;font-weight:700;cursor:pointer;" onclick="return confirm('Approve?')">Approve</button>
                        </form>
                        <button style="padding:4px 10px;border-radius:7px;border:none;background:#fee2e2;color:#991b1b;font-size:13px;font-weight:700;cursor:pointer;margin-left:4px;"
                            onclick="openRejectModal(<?= $sub['id'] ?>)">Reject</button>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Action bar -->
        <div class="inv-actions">
            <?php if ($invoice['status'] === 'pending' && in_array($role, ['super_admin','school_admin'])): ?>
                <button class="btn-pay" onclick="showModal('paidModal')">
                    <i class="ri-checkbox-circle-line"></i> Mark Paid
                </button>
                <button style="display:inline-flex;align-items:center;gap:6px;background:#fff;color:#d97706;border:1.5px solid #fcd34d;border-radius:12px;padding:10px 18px;font-size:15px;font-weight:700;cursor:pointer;"
                    onclick="showModal('disputeModal')">
                    <i class="ri-error-warning-line"></i> Raise Dispute
                </button>
                <form method="post" action="<?= base_url('admin/rental-billing/delete/'.$invoice['id']) ?>"
                    onsubmit="return confirm('Delete this invoice permanently?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-del"><i class="ri-delete-bin-line"></i> Delete</button>
                </form>
            <?php elseif ($invoice['status'] === 'disputed'): ?>
                <span style="font-size:15px;color:#d97706;font-weight:700;"><i class="ri-error-warning-line"></i> Under dispute</span>
                <?php if (in_array($role, ['super_admin','school_admin'])): ?>
                <button class="btn-pay" onclick="showModal('paidModal')">
                    <i class="ri-checkbox-circle-line"></i> Resolve &amp; Mark Paid
                </button>
                <?php endif; ?>
            <?php else: ?>
                <span style="font-size:15px;color:#059669;font-weight:700;"><i class="ri-checkbox-circle-line"></i> Invoice settled</span>
            <?php endif; ?>
        </div>

    </div><!-- /inv-card -->
</div>

<!-- Mark Paid Modal -->
<div class="modal-bg" id="paidModal">
    <div class="modal-box">
        <h3 class="modal-title"><i class="ri-checkbox-circle-line" style="color:#059669;"></i> Mark Invoice as Paid</h3>
        <form method="post" action="<?= base_url('admin/rental-billing/paid/'.$invoice['id']) ?>">
            <?= csrf_field() ?>
            <label>Payment Reference <span style="color:#ef4444;">*</span></label>
            <input type="text" name="payment_ref" placeholder="NEFT/UPI ref, cheque number…" required>
            <div class="modal-row">
                <button type="button" class="modal-cancel" onclick="closeModals()">Cancel</button>
                <button type="submit" style="padding:9px 20px;border-radius:10px;border:none;background:#059669;color:#fff;font-size:15px;font-weight:800;cursor:pointer;">Confirm Paid</button>
            </div>
        </form>
    </div>
</div>

<!-- Dispute Modal -->
<div class="modal-bg" id="disputeModal">
    <div class="modal-box">
        <h3 class="modal-title"><i class="ri-error-warning-line" style="color:#d97706;"></i> Raise Dispute</h3>
        <form method="post" action="<?= base_url('admin/rental-billing/dispute/'.$invoice['id']) ?>">
            <?= csrf_field() ?>
            <label>Reason <span style="color:#ef4444;">*</span></label>
            <textarea name="notes" required placeholder="Describe the issue with this invoice…"></textarea>
            <div class="modal-row">
                <button type="button" class="modal-cancel" onclick="closeModals()">Cancel</button>
                <button type="submit" style="padding:9px 20px;border-radius:10px;border:none;background:#d97706;color:#fff;font-size:15px;font-weight:800;cursor:pointer;">Raise Dispute</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Submission Modal -->
<div class="modal-bg" id="rejectSubModal">
    <div class="modal-box">
        <h3 class="modal-title"><i class="ri-close-circle-line" style="color:#dc2626;"></i> Reject Payment</h3>
        <form method="post" id="rejectSubForm">
            <?= csrf_field() ?>
            <label>Reason (optional)</label>
            <textarea name="review_notes" placeholder="Reason for rejection…"></textarea>
            <div class="modal-row">
                <button type="button" class="modal-cancel" onclick="closeModals()">Cancel</button>
                <button type="submit" style="padding:9px 20px;border-radius:10px;border:none;background:#dc2626;color:#fff;font-size:15px;font-weight:800;cursor:pointer;">Reject</button>
            </div>
        </form>
    </div>
</div>

<script>
const RB = '<?= base_url('admin/rental-billing') ?>';
function showModal(id)  { document.getElementById(id).classList.add('show'); }
function closeModals()  { document.querySelectorAll('.modal-bg').forEach(m => m.classList.remove('show')); }
document.querySelectorAll('.modal-bg').forEach(m => m.addEventListener('click', e => { if (e.target === m) closeModals(); }));
function openRejectModal(subId) {
    document.getElementById('rejectSubForm').action = RB + '/reject-submission/' + subId;
    showModal('rejectSubModal');
}
</script>
<?= $this->endSection() ?>
