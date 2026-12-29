<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= $this->include("partials/finance_ui") ?>
<style>
:root {
  --iv-bg: var(--bg-primary, #f5f6f8);
  --iv-card: var(--bg-card, #fff);
  --iv-card-2: var(--bg-card-2, #f8fafc);
  --iv-text: var(--text-primary, #111111);
  --iv-text-sec: var(--text-secondary, #000);
  --iv-border: var(--border-color, #e5e7eb);
  --iv-accent: var(--accent, #0ea5e9);
}
.iv-wrap { font-family: inherit; background: var(--iv-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--iv-text); }
.iv-wrap * { box-sizing: border-box; }

/* Page Top Header */
.iv-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; max-width: 860px; margin-left: auto; margin-right: auto; }
.iv-header-left { display: flex; align-items: center; gap: 12px; }
.iv-header h1 { font-size: 26px; font-weight: 900; color: var(--iv-text); margin: 0 0 2px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 10px; }
.iv-header p { font-size: 15px; color: var(--iv-text-sec); margin: 0; font-weight: 500; }

.iv-back-btn { font-family: inherit; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; padding: 9px 16px; border-radius: 12px; border: 1.5px solid var(--iv-border); background: var(--iv-card); font-size: 15px; font-weight: 700; color: var(--iv-text); text-decoration: none; transition: 0.2s; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
.iv-back-btn:hover { border-color: var(--iv-accent); color: var(--iv-accent); transform: translateY(-1px); }

.iv-top-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.iv-btn-print { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 12px; border: 1.5px solid var(--iv-border); background: var(--iv-card); font-size: 15px; font-weight: 700; color: var(--iv-text); cursor: pointer; transition: 0.2s; font-family: inherit; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
.iv-btn-print:hover { border-color: #0284c7; color: #0284c7; transform: translateY(-1px); }
.iv-btn-pay { display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, #059669, #10b981); color: #fff; border: none; border-radius: 12px; padding: 10px 20px; font-size: 15px; font-weight: 800; text-decoration: none; cursor: pointer; transition: 0.2s; font-family: inherit; box-shadow: 0 4px 14px rgba(16,185,129,0.25); }
.iv-btn-pay:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(16,185,129,0.35); }

/* Document Invoice Box */
.iv-doc-card { background: var(--iv-card); border-radius: 24px; border: 1px solid var(--iv-border); box-shadow: 0 8px 30px rgba(0,0,0,0.04); max-width: 860px; margin: 0 auto; overflow: hidden; }

/* Document Header */
.iv-doc-head { padding: 32px 36px; background: linear-gradient(135deg, var(--iv-card-2), var(--iv-card)); border-bottom: 1px solid var(--iv-border); display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; flex-wrap: wrap; position: relative; }
.iv-doc-brand { font-size: 28px; font-weight: 900; color: #0284c7; letter-spacing: -0.5px; margin: 0 0 2px; }
.iv-doc-type { font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: var(--iv-text-sec); }

.iv-doc-num { font-size: 24px; font-weight: 900; color: var(--iv-text); text-align: right; }
.iv-doc-dates { font-size: 14.5px; color: var(--iv-text-sec); text-align: right; margin-top: 6px; font-weight: 600; line-height: 1.5; }

/* Status Bar */
.iv-doc-status-bar { padding: 14px 36px; background: var(--iv-card-2); border-bottom: 1px solid var(--iv-border); display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.iv-badge { border-radius: 20px; padding: 4px 14px; font-size: 13.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; display: inline-block; }
.s-pending { background: #fef3c7; color: #92400e; }
.s-partial { background: #e0f2fe; color: #0369a1; }
.s-paid { background: #d1fae5; color: #065f46; }
.s-overdue { background: #fee2e2; color: #991b1b; }
.s-cancelled { background: #f1f5f9; color: #000; }
.s-refunded { background: #e0f2fe; color: #0369a1; }

/* Parties Grid */
.iv-doc-parties { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; padding: 28px 36px; border-bottom: 1px solid var(--iv-border); }
.iv-party-lbl { font-size: 13px; font-weight: 800; color: var(--iv-text-sec); text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 8px; }
.iv-party-name { font-size: 18px; font-weight: 900; color: var(--iv-text); margin-bottom: 4px; }
.iv-party-detail { font-size: 15px; color: var(--iv-text-sec); line-height: 1.5; font-weight: 500; }

/* Items & Details */
.iv-doc-sec { padding: 28px 36px; border-bottom: 1px solid var(--iv-border); }
.iv-sec-lbl { font-size: 13px; font-weight: 800; color: var(--iv-text-sec); text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 14px; }

.iv-table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
.iv-item-tbl { width: 100%; border-collapse: collapse; }
.iv-item-tbl th { font-size: 13px; font-weight: 800; color: var(--iv-text-sec); text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 14px; text-align: left; background: var(--iv-card-2); border-bottom: 1px solid var(--iv-border); }
.iv-item-tbl td { padding: 14px; font-size: 15.5px; color: var(--iv-text); border-bottom: 1px solid var(--iv-border); vertical-align: middle; }
.iv-item-tbl tr:last-child td { border-bottom: none; }

/* Totals Box */
.iv-doc-totals-wrap { padding: 28px 36px; background: var(--iv-card-2); display: flex; justify-content: flex-end; }
.iv-doc-totals { width: 100%; max-width: 320px; }
.iv-total-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 15.5px; color: var(--iv-text-sec); font-weight: 600; }
.iv-total-row .val { font-weight: 800; color: var(--iv-text); }
.iv-total-grand { border-top: 2px solid var(--iv-border); margin-top: 10px; padding-top: 14px; display: flex; justify-content: space-between; align-items: center; }
.iv-grand-lbl { font-size: 18px; font-weight: 900; color: var(--iv-text); }
.iv-grand-val { font-size: 28px; font-weight: 900; color: #d97706; }
.iv-grand-val.paid { color: #10b981; }

/* Footer Actions */
.iv-doc-actions { padding: 20px 36px; background: var(--iv-card); display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; border-top: 1px solid var(--iv-border); }

.iv-alert-ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; max-width: 860px; margin-left: auto; margin-right: auto; }

/* Print Media */
@media print {
  body { background: #fff !important; }
  .iv-wrap { padding: 0 !important; background: #fff !important; min-height: auto !important; }
  .iv-header, .iv-doc-actions, .iv-no-print { display: none !important; }
  .iv-doc-card { box-shadow: none !important; border: none !important; border-radius: 0 !important; max-width: 100% !important; }
}

/* Mobile Responsiveness */
@media(max-width: 640px) {
  .iv-wrap { padding: 12px 12px 60px; }
  .iv-header { flex-direction: column; align-items: stretch; margin-bottom: 16px; gap: 10px; }
  .iv-header-left { flex-direction: column; align-items: flex-start; gap: 8px; }
  .iv-top-actions { width: 100%; }
  .iv-btn-print { width: 100%; justify-content: center; }
  
  .iv-doc-card { border-radius: 18px; }
  .iv-doc-head { padding: 20px 18px; flex-direction: column; gap: 12px; }
  .iv-doc-num { text-align: left; margin-top: 4px; font-size: 22px; }
  .iv-doc-dates { text-align: left; margin-top: 4px; }
  
  .iv-doc-status-bar { padding: 12px 18px; flex-direction: column; align-items: flex-start; gap: 8px; }
  .iv-doc-parties { grid-template-columns: 1fr; gap: 18px; padding: 20px 18px; }
  .iv-doc-sec { padding: 20px 18px; }
  
  .iv-item-tbl { min-width: 480px; }
  .iv-item-tbl th, .iv-item-tbl td { padding: 10px 12px; font-size: 14.5px; }
  
  .iv-doc-totals-wrap { padding: 20px 18px; }
  .iv-doc-totals { max-width: 100%; }
  .iv-grand-val { font-size: 24px; }
  
  .iv-doc-actions { padding: 16px 18px; flex-direction: column; align-items: stretch; gap: 10px; }
  .iv-doc-actions > div { width: 100%; }
  .iv-doc-actions .iv-btn-pay, .iv-doc-actions button { width: 100%; justify-content: center; }
}
</style>

<div class="iv-wrap">

    <?php if (session()->getFlashdata('success')): ?>
    <div class="iv-alert-ok">
        <i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?>
    </div>
    <?php endif; ?>

    <div class="iv-header">
        <div class="iv-header-left">
            <button type="button" data-back="<?= esc(base_url('admin/invoices'), 'attr') ?>" class="iv-back-btn"><i class="ri-arrow-left-line"></i> Back</button>
            <div>
                <h1><?= esc($invoice['bill_id'] ?? ('Invoice #'.$invoice['id'])) ?><?= help_button('admin.invoices.view') ?></h1>
                <p><?= esc($invoice['student_name'] ?? '') ?> &bull; <?= $types[$invoice['invoice_type']] ?? $invoice['invoice_type'] ?></p>
            </div>
        </div>
        <div class="iv-top-actions">
            <button type="button" class="iv-btn-print" onclick="window.print()"><i class="ri-printer-line"></i> Print / Download PDF</button>
        </div>
    </div>

    <!-- Official Document Style Card -->
    <div class="iv-doc-card">

        <div class="iv-doc-head">
            <div>
                <div class="iv-doc-brand"><?= esc($invoice['tenant_name'] ?? 'NATOPERA') ?></div>
                <div class="iv-doc-type">Official Fee Invoice</div>
            </div>
            <div>
                <div class="iv-doc-num"><?= esc($invoice['bill_id'] ?? ('INV-'.$invoice['id'])) ?></div>
                <div class="iv-doc-dates">
                    <div><strong>Issued:</strong> <?= date('d M Y', strtotime($invoice['created_at'])) ?></div>
                    <?php if ($invoice['due_date']): ?>
                    <div><strong>Due Date:</strong> <?= date('d M Y', strtotime($invoice['due_date'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="iv-doc-status-bar">
            <div style="display:flex;align-items:center;gap:10px;">
                <span class="iv-badge s-<?= $invoice['status'] ?>"><?= ucfirst($invoice['status']) ?></span>
                <?php if ($invoice['status'] === 'overdue'): ?>
                    <span style="font-size:14.5px;color:#dc2626;font-weight:700;"><i class="ri-error-warning-line"></i> Payment past due date</span>
                <?php endif; ?>
            </div>
            <div style="font-size:14px;color:var(--iv-text-sec);font-weight:600;">
                Type: <strong><?= $types[$invoice['invoice_type']] ?? $invoice['invoice_type'] ?></strong>
            </div>
        </div>

        <div class="iv-doc-parties">
            <div>
                <div class="iv-party-lbl">Billed To (Student)</div>
                <div class="iv-party-name"><?= esc($invoice['student_name'] ?? '—') ?></div>
                <div class="iv-party-detail"><?= esc($invoice['student_email'] ?? '') ?></div>
                <?php if (!empty($invoice['student_phone'])): ?><div class="iv-party-detail"><?= esc($invoice['student_phone']) ?></div><?php endif; ?>
            </div>
            <div>
                <div class="iv-party-lbl">Payable To</div>
                <div class="iv-party-name"><?= esc($invoice['tenant_name'] ?? 'School Academy') ?></div>
                <div class="iv-party-detail">School &amp; Academy Management</div>
            </div>
        </div>

        <div class="iv-doc-sec">
            <div class="iv-sec-lbl">Invoice Line Items</div>
            <div class="iv-table-scroll">
                <table class="iv-item-tbl">
                    <thead>
                        <tr><th>Item Description</th><th>Reference / Detail</th><th style="text-align:right;">Amount</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div style="font-weight:800;color:var(--iv-text);"><?= $types[$invoice['invoice_type']] ?? $invoice['invoice_type'] ?></div>
                                <div style="font-size:14px;color:var(--iv-text-sec);">Standard fee invoice line item</div>
                            </td>
                            <td style="font-size:15px;color:var(--iv-text-sec);">
                                <?= esc($invoice['class_name'] ?? $invoice['product_name'] ?? '—') ?>
                            </td>
                            <td style="text-align:right;font-weight:900;color:var(--iv-text);font-size:16.5px;">$<?= number_format($invoice['payable_amount'], 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (!empty($payments)): ?>
        <div class="iv-doc-sec">
            <div class="iv-sec-lbl"><i class="ri-checkbox-circle-line" style="color:#10b981;"></i> Payments Received</div>
            <div class="iv-table-scroll">
                <table class="iv-item-tbl">
                    <thead>
                        <tr><th>Date</th><th>Payment Method</th><th>Reference ID</th><th>Status</th><th style="text-align:right;">Amount</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td style="white-space:nowrap;font-weight:600;"><?= date('d M Y', strtotime($p['paid_at'])) ?></td>
                            <td style="text-transform:capitalize;font-weight:700;"><?= str_replace('_',' ',$p['method']) ?></td>
                            <td style="font-size:14.5px;color:var(--iv-text-sec);"><?= esc($p['transaction_ref'] ?? '—') ?></td>
                            <td><span class="iv-badge s-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                            <td style="text-align:right;font-weight:900;color:<?= $p['status']==='refunded' ? '#dc2626' : '#10b981' ?>;">
                                <?= $p['status']==='refunded' ? '-' : '' ?>$<?= number_format(abs($p['amount']), 2) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($invoice['notes'])): ?>
        <div class="iv-doc-sec">
            <div class="iv-sec-lbl">Notes &amp; Instructions</div>
            <div style="background:var(--iv-card-2);border-left:4px solid #0284c7;border-radius:0 12px 12px 0;padding:14px 18px;font-size:15px;color:var(--iv-text);line-height:1.6;font-weight:500;">
                <?= nl2br(esc($invoice['notes'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php /* V3.0.001 — Invoice Timeline. Read-only projection; excluded from
                 print so the paper invoice is unchanged. */ ?>
        <div class="iv-doc-sec iv-no-print">
            <div class="iv-sec-lbl">Invoice Timeline</div>
            <?= view('partials/timeline', [
                  'items'     => $timeline ?? [],
                  'emptyText' => 'No history recorded for this invoice yet.',
                ]) ?>
        </div>

        <div class="iv-doc-totals-wrap">
            <div class="iv-doc-totals">
                <div class="iv-total-row"><span>Subtotal / Payable</span><span class="val">$<?= number_format($invoice['payable_amount'], 2) ?></span></div>
                <div class="iv-total-row"><span>Total Paid</span><span class="val" style="color:#10b981;">$<?= number_format($invoice['paid_amount'], 2) ?></span></div>
                <div class="iv-total-grand">
                    <span class="iv-grand-lbl"><?= $invoice['due_amount'] > 0 ? 'Balance Due' : 'Status' ?></span>
                    <span class="iv-grand-val <?= $invoice['due_amount'] > 0 ? '' : 'paid' ?>">
                        <?= $invoice['due_amount'] > 0 ? '$'.number_format($invoice['due_amount'], 2) : 'PAID IN FULL' ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="iv-doc-actions">
            <div>
                <button type="button" class="iv-btn-print" onclick="window.print()"><i class="ri-printer-line"></i> Print Invoice</button>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;width:100%;max-width:max-content;">
                <?php if ($invoice['due_amount'] > 0 && !in_array($invoice['status'], ['cancelled','refunded'])): ?>
                    <a href="<?= base_url('admin/payments/record/'.$invoice['id']) ?>" class="iv-btn-pay">
                        <i class="ri-shield-check-line"></i> Record Payment
                    </a>
                <?php endif; ?>
                <?php if (!in_array($invoice['status'], ['paid','cancelled','refunded'])): ?>
                    <form method="post" action="<?= base_url('admin/invoices/cancel/'.$invoice['id']) ?>"
                        onsubmit="return confirm('Cancel this invoice?');" style="display:inline;width:100%;">
                        <?= csrf_field() ?>
                        <button type="submit" style="display:inline-flex;align-items:center;gap:6px;background:var(--iv-card-2);color:#dc2626;border:1.5px solid #fca5a5;border-radius:12px;padding:10px 18px;font-size:15px;font-weight:700;cursor:pointer;font-family:inherit;transition:0.2s;width:100%;justify-content:center;">
                            <i class="ri-close-circle-line"></i> Cancel Invoice
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
