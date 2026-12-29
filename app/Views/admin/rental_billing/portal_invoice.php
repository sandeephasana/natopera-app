<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
/* Page-specific pieces the shared ds-* library doesn't already cover; everything else below reuses
   components.css (ds-card/ds-tbl/ds-btn/ds-badge/ds-field/ds-progress/ds-alert/ds-empty/ds-note) as-is. */
.pv-hero{background:linear-gradient(135deg,#202328,#0c4a6e);border-radius:var(--radius-card-lg);padding:22px 26px;margin-bottom:18px;position:relative;overflow:hidden;color:#fff;}
.pv-hero::after{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 60% 90% at 92% 50%,rgba(125, 211, 252,.28) 0,transparent 70%);}
.pv-hero-top{display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;position:relative;z-index:1;}
.pv-hero-ic{width:48px;height:48px;flex:0 0 auto;border-radius:14px;background:rgba(255,255,255,.14);display:flex;align-items:center;justify-content:center;font-size:24px;}
.pv-hero-num{font-size:21px;font-weight:900;}
.pv-hero-sub{font-size:14.5px;color:rgba(255,255,255,.62);margin-top:2px;}
.pv-hero-badge{margin-left:auto;font-size:12.5px;font-weight:900;text-transform:uppercase;letter-spacing:.5px;border-radius:20px;padding:5px 13px;}
.pv-hero-amt{display:flex;align-items:flex-end;gap:28px;flex-wrap:wrap;margin-top:18px;position:relative;z-index:1;}
.pv-hero-amt .k{font-size:12.5px;color:rgba(255,255,255,.55);text-transform:uppercase;letter-spacing:.5px;font-weight:700;}
.pv-hero-amt .v{font-size:28px;font-weight:900;margin-top:2px;line-height:1;}
.pv-hero-amt .v.sm{font-size:19px;}
.pv-hero-cta{margin-left:auto;position:relative;z-index:1;align-self:center;}
.pv-hero-cta a{display:inline-flex;align-items:center;gap:7px;background:#fff;color:#0c4a6e;border-radius:11px;padding:11px 20px;font-size:15px;font-weight:800;text-decoration:none;box-shadow:0 6px 16px rgba(0,0,0,.18);}

.pv-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;}
@media(max-width:860px){.pv-grid{grid-template-columns:1fr;}}
.pv-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px;}
.pv-stat{background:var(--bg-card-2);border-radius:12px;padding:12px 14px;}
.pv-stat .k{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;}
.pv-stat .v{font-size:19px;font-weight:900;color:var(--text-primary);margin-top:3px;}
.pv-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border-2);font-size:15px;}
.pv-row:last-child{border-bottom:none;}
.pv-row .k{color:var(--text-secondary);font-weight:600;}
.pv-row .v{color:var(--text-primary);font-weight:700;}

.pv-pay-item{display:flex;gap:12px;padding:12px 0;border-bottom:1px solid var(--border-2);}
.pv-pay-item:last-child{border-bottom:none;}
.pv-pay-ic{width:34px;height:34px;flex:0 0 auto;border-radius:10px;background:var(--bg-card-2);color:var(--accent-text);display:flex;align-items:center;justify-content:center;font-size:17px;}
.pv-pay-m .lbl{font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px;}
.pv-pre{white-space:pre-wrap;font-size:14.5px;font-family:inherit;background:var(--bg-card-3);border-radius:10px;padding:12px 14px;color:var(--text-body);}

.pv-upload{border:1.5px dashed var(--border-field);border-radius:var(--radius-field);padding:14px;background:var(--bg-field);}
.pv-upload input[type=file]{font-size:14.5px;color:var(--text-secondary);}
</style>

<div class="ds-page">

    <?php if (session()->getFlashdata('success')): ?>
        <div class="ds-alert ds-alert-success"><i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="ds-alert ds-alert-danger"><i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <div class="ds-page-hd">
        <a data-back href="<?= base_url('admin/rental-billing/portal') ?>" class="ds-btn-ghost ds-btn-sm"><i class="ri-arrow-left-line"></i> My Invoices</a>
        <?= help_button('admin.rental_billing.portal_invoice') ?>
        <button onclick="window.print()" class="ds-btn-ghost ds-btn-sm" style="margin-left:auto;"><i class="ri-printer-line"></i> Print</button>
    </div>

    <?php
      // V5.9.100 — what is DUE follows the outstanding rule (RentalBillingModel::OPEN_STATUSES):
      // an overpaid invoice owes $0 (never negative), and a cancelled / disputed invoice
      // is not due, so it shows $0.00. Amount, payments and history are untouched.
      $remaining = max(0.0, (float) $invoice['amount'] - (float) $invoice['amount_paid']);
      $isOpen    = in_array($invoice['status'], \App\Models\RentalBillingModel::OPEN_STATUSES, true);
      $bal       = $isOpen ? $remaining : 0.0;
      $due       = ! $isOpen ? 0.0 : ($creditInfo['credit_applied'] > 0.005 ? max(0.0, (float) $creditInfo['amount_due']) : $bal);
    ?>
    <!-- Hero: the one place that answers "what is this, and what do I owe" at a glance -->
    <div class="pv-hero">
        <div class="pv-hero-top">
            <div class="pv-hero-ic"><i class="ri-file-list-3-line"></i></div>
            <div>
                <div class="pv-hero-num"><?= esc($invoice['invoice_number'] ?: ('INV-' . str_pad($invoice['id'], 5, '0', STR_PAD_LEFT))) ?></div>
                <div class="pv-hero-sub"><?= esc($invoice['school_name']) ?> &middot; <?= date('d M', strtotime($invoice['period_start'])) ?> – <?= date('d M Y', strtotime($invoice['period_end'])) ?></div>
            </div>
            <span class="pv-hero-badge ds-badge-<?= esc($invoice['status']) ?>"><?= ucfirst(str_replace('_', ' ', $invoice['status'])) ?></span>
        </div>
        <div class="pv-hero-amt">
            <div><div class="k">Total Amount</div><div class="v">$<?= number_format((float) $invoice['amount'], 2) ?></div></div>
            <div><div class="k">Paid So Far</div><div class="v sm" style="color:#6ee7b7;">$<?= number_format((float) $invoice['amount_paid'], 2) ?></div></div>
            <div><div class="k"><?= $creditInfo['credit_applied'] > 0.005 ? 'Amount Due (after credits)' : 'Balance Due' ?></div>
                <div class="v sm" style="color:<?= $due > 0.005 ? '#fca5a5' : '#6ee7b7' ?>;">$<?= number_format($due, 2) ?></div></div>
            <?php if ($invoice['due_date']): ?><div><div class="k">Due Date</div><div class="v sm"><?= date('M j, Y', strtotime($invoice['due_date'])) ?></div></div><?php endif; ?>
            <?php $canPay = !in_array($invoice['status'], ['paid', 'cancelled']); if ($canPay): ?>
            <div class="pv-hero-cta"><a href="#pay-form"><i class="ri-secure-payment-line"></i> Pay Now</a></div>
            <?php endif; ?>
        </div>
    </div>

    <?= view('admin/rental_billing/_agreement_calc', ['invoice' => $invoice]) ?>

    <?php if ($reconciliation): ?>
    <!-- Business Case 6 — read-only. No admin control of any kind appears
         here: this is the SAME immutable, finalized breakdown the school
         sees, rendered by the shared _reconciliation_card partial in
         'affiliate' mode. Nothing on this page can create, preview, edit,
         finalize, or reverse a reconciliation. -->
    <div class="ds-card">
        <div class="ds-card-hd"><span class="ds-card-title"><i class="ri-scales-3-line"></i> Month-End Reconciliation</span></div>
        <div class="ds-card-bd">
            <?= view('admin/rental_agreements/_reconciliation_card', [
                'mode'   => 'affiliate',
                'ag'     => [],
                'period' => [
                    'key' => $reconciliation['period_key'], 'start' => $reconciliation['period_start'], 'end' => $reconciliation['period_end'],
                    'label' => date('M d', strtotime($reconciliation['period_start'])) . ' – ' . date('M d, Y', strtotime($reconciliation['period_end'])),
                ],
                'invoice'        => $invoice,
                'result'         => $reconResult,
                'reconciliation' => $reconciliation,
                'periodEnded'    => true,
            ]) ?>
            <?php if ($creditAvailable > 0.005): ?>
                <div class="ds-note" style="margin-top:12px;"><i class="ri-information-line"></i> Credit Available: $<?= number_format($creditAvailable, 2) ?> from a prior reconciliation — your school will apply it to a future invoice.</div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="pv-grid">

        <!-- Invoice summary -->
        <div class="ds-card">
            <div class="ds-card-hd"><span class="ds-card-title"><i class="ri-file-list-3-line"></i> Invoice Details</span></div>
            <div class="ds-card-bd">
                <div class="pv-stats">
                    <div class="pv-stat"><div class="k">Total</div><div class="v">$<?= number_format((float) $invoice['amount'], 2) ?></div></div>
                    <div class="pv-stat"><div class="k">Paid</div><div class="v" style="color:var(--text-success);">$<?= number_format((float) $invoice['amount_paid'], 2) ?></div></div>
                    <div class="pv-stat"><div class="k">Balance</div><div class="v" style="color:<?= $bal > 0.005 ? 'var(--text-danger)' : 'var(--text-success)' ?>;">$<?= number_format($bal, 2) ?></div></div>
                </div>
                <?php if (in_array($invoice['status'], ['cancelled', 'disputed'], true)): ?>
                <div class="ds-note" style="margin:10px 0;"><i class="ri-information-line"></i>
                    <?= $invoice['status'] === 'cancelled'
                        ? 'This invoice is cancelled, so nothing is due. The original amount and any payments are kept for your records.'
                        : 'This invoice is under dispute, so it is not counted as due while the dispute is open. The original amount and payments are unchanged.' ?>
                </div>
                <?php endif; ?>
                <div class="pv-row"><span class="k">Invoice #</span><span class="v"><?= esc($invoice['invoice_number'] ?: ('INV-' . str_pad($invoice['id'], 5, '0', STR_PAD_LEFT))) ?></span></div>
                <div class="pv-row"><span class="k">Period</span><span class="v"><?= date('d M Y', strtotime($invoice['period_start'])) ?> – <?= date('d M Y', strtotime($invoice['period_end'])) ?></span></div>
                <?php if ($invoice['due_date']): ?><div class="pv-row"><span class="k">Due Date</span><span class="v"><?= date('m/d/Y', strtotime($invoice['due_date'])) ?></span></div><?php endif; ?>

                <?php if ($creditInfo['credit_applied'] > 0.005): ?>
                <div class="ds-note" style="margin-top:12px;">
                    <div class="pv-row" style="border:none;padding:2px 0;"><span class="k">Original Invoice</span><span class="v">$<?= number_format((float) $creditInfo['amount'], 2) ?></span></div>
                    <div class="pv-row" style="border:none;padding:2px 0;"><span class="k">Credit Applied</span><span class="v" style="color:var(--text-success);">−$<?= number_format($creditInfo['credit_applied'], 2) ?></span></div>
                    <div class="pv-row" style="border:none;padding:2px 0;"><span class="k" style="font-weight:800;">Amount Due</span><span class="v" style="font-size:17px;color:<?= $due > 0.005 ? 'var(--text-danger)' : 'var(--text-success)' ?>;">$<?= number_format($due, 2) ?></span></div>
                    <?php foreach ($creditInfo['applications'] as $app): ?>
                    <div style="font-size:13px;color:var(--text-secondary);margin-top:6px;"><i class="ri-links-line"></i> $<?= number_format((float) $app['amount'], 2) ?> credit from <?= $app['source_period_start'] ? date('F Y', strtotime($app['source_period_start'])) : '' ?> Reconciliation #<?= (int) $app['source_reconciliation_id'] ?></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php $pct = $invoice['amount'] > 0 ? min(100, round((float) $invoice['amount_paid'] / (float) $invoice['amount'] * 100)) : 0; ?>
                <div style="font-size:13px;color:var(--text-secondary);font-weight:700;margin:14px 0 5px;">Payment progress: <?= $pct ?>%</div>
                <div class="ds-progress"><div class="ds-progress-bar" style="width:<?= $pct ?>%"></div></div>
            </div>
        </div>

        <!-- How to pay -->
        <div class="ds-card">
            <div class="ds-card-hd"><span class="ds-card-title"><i class="ri-secure-payment-line"></i> How to Pay</span></div>
            <div class="ds-card-bd">
                <?php if ($invoice['rental_payment_url']): ?>
                <div class="pv-pay-item"><div class="pv-pay-ic"><i class="ri-link"></i></div>
                    <div class="pv-pay-m"><div class="lbl">Payment Link</div>
                        <a href="<?= esc($invoice['rental_payment_url']) ?>" target="_blank" style="color:var(--accent-text);word-break:break-all;font-size:15px;font-weight:600;"><?= esc($invoice['rental_payment_url']) ?></a></div></div>
                <?php endif; ?>
                <?php if ($invoice['rental_payment_qr']): ?>
                <div class="pv-pay-item"><div class="pv-pay-ic"><i class="ri-qr-code-line"></i></div>
                    <div class="pv-pay-m"><div class="lbl">Payment QR Code</div>
                        <img src="<?= base_url($invoice['rental_payment_qr']) ?>" alt="QR" style="max-width:150px;border:1px solid var(--border-color);border-radius:10px;padding:8px;background:#fff;"></div></div>
                <?php endif; ?>
                <?php if ($invoice['rental_bank_details']): ?>
                <div class="pv-pay-item"><div class="pv-pay-ic"><i class="ri-bank-line"></i></div>
                    <div class="pv-pay-m" style="flex:1;"><div class="lbl">Bank / Transfer Details</div>
                        <div class="pv-pre"><?= esc($invoice['rental_bank_details']) ?></div></div></div>
                <?php endif; ?>
                <?php if ($invoice['rental_payment_instructions']): ?>
                <div class="pv-pay-item"><div class="pv-pay-ic"><i class="ri-file-text-line"></i></div>
                    <div class="pv-pay-m"><div class="lbl">Instructions</div>
                        <p style="font-size:15px;color:var(--text-body);margin:0;"><?= nl2br(esc($invoice['rental_payment_instructions'])) ?></p></div></div>
                <?php endif; ?>
                <?php if (!$invoice['rental_payment_url'] && !$invoice['rental_payment_qr'] && !$invoice['rental_bank_details']): ?>
                <div class="ds-empty" style="padding:30px 10px;"><i class="ri-error-warning-line"></i>Payment info not configured. Contact your school admin.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Payment submissions history -->
    <?php if (!empty($submissions)): ?>
    <div class="ds-card" style="margin-bottom:16px;">
        <div class="ds-card-hd"><span class="ds-card-title"><i class="ri-history-line"></i> Payment Submissions</span></div>
        <div class="ds-tbl" style="overflow-x:auto;">
        <table>
            <thead><tr>
                <th>Date</th><th>Amount</th><th>Method</th><th>Transaction ID</th><th>Status</th><th>Proof</th>
            </tr></thead>
            <tbody>
            <?php foreach ($submissions as $sub): ?>
            <tr>
                <td><?= date('m/d/Y', strtotime($sub['payment_date'] ?: $sub['created_at'])) ?></td>
                <td style="font-weight:700;">$<?= number_format((float) $sub['amount'], 2) ?></td>
                <td><?= esc($sub['payment_method'] ?: '—') ?></td>
                <td style="font-size:13px;"><?= esc($sub['transaction_id'] ?: '—') ?></td>
                <td>
                    <span class="ds-badge-<?= esc($sub['status']) ?>"><?= ucfirst(str_replace('_', ' ', $sub['status'])) ?></span>
                    <?php if ($sub['review_notes'] && $sub['status'] === 'rejected'): ?>
                        <div style="font-size:12px;color:var(--text-danger);margin-top:3px;"><?= esc($sub['review_notes']) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <?php foreach ($sub['proofs'] as $pr): ?>
                        <a href="<?= base_url('admin/rental-billing/proof/' . (int) $pr['id']) ?>" target="_blank" style="font-size:13px;color:var(--color-info);display:block;">
                            <i class="ri-attachment-line"></i> <?= esc($pr['file_name']) ?></a>
                    <?php endforeach; ?>
                    <?php if (empty($sub['proofs'])): ?>—<?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Pay now form -->
    <?php if ($canPay): ?>
    <div class="ds-card" id="pay-form">
        <div class="ds-card-hd"><span class="ds-card-title"><i class="ri-secure-payment-line" style="color:var(--accent);"></i> Submit Payment</span></div>
        <div class="ds-card-bd">
            <p style="font-size:14.5px;color:var(--text-secondary);margin:0 0 16px;">Complete payment using the school's payment details above, then record it here for verification.</p>
            <form method="post" action="<?= base_url('admin/rental-billing/submit-payment/' . $invoice['id']) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="ds-field">
                        <label class="ds-label">Amount Paid ($) *</label>
                        <input class="ds-input" type="number" name="amount" step="0.01" min="0.01" value="<?= number_format($bal > 0.005 ? $bal : $remaining, 2) ?>" required>
                    </div>
                    <div class="ds-field">
                        <label class="ds-label">Payment Date</label>
                        <input class="ds-input" type="date" name="payment_date" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="ds-field">
                        <label class="ds-label">Payment Method</label>
                        <select class="ds-select" name="payment_method">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="zelle">Zelle</option>
                            <option value="paypal">PayPal</option>
                            <option value="check">Check</option>
                            <option value="cash">Cash</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="ds-field">
                        <label class="ds-label">Transaction / Reference ID</label>
                        <input class="ds-input" type="text" name="transaction_id" placeholder="Optional">
                    </div>
                </div>
                <div class="ds-field">
                    <label class="ds-label">Notes</label>
                    <textarea class="ds-textarea" name="notes" placeholder="Optional notes…"></textarea>
                </div>
                <div class="ds-field">
                    <label class="ds-label">Upload Payment Proof (image or PDF, max 10MB)</label>
                    <div class="pv-upload"><input type="file" name="proof" accept="image/*,.pdf"></div>
                </div>
                <button type="submit" class="ds-btn"><i class="ri-send-plane-line"></i> Submit for Verification</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
