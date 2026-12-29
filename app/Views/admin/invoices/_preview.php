<?php
/** Chrome-less invoice document — rendered by Admin\Invoices::preview() for the AJAX modal. */
$st  = $invoice['status'];
$ref = $invoice['class_name'] ?? $invoice['product_name'] ?? '—';
?>
<style>
.inv-doc{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;color:#111111;}
.inv-doc .inv-card{background:#fff;border-radius:16px;border:1px solid #e5e7eb;overflow:hidden;max-width:760px;margin:0 auto;}
.inv-doc .inv-head{padding:24px 28px;display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;border-bottom:2px solid #f1f2f4;}
.inv-doc .inv-brand{font-size:24px;font-weight:900;color:#0369a1;letter-spacing:-.5px;}
.inv-doc .inv-brand-sub{font-size:13px;color:#000;margin-top:2px;}
.inv-doc .inv-num{font-size:22px;font-weight:900;text-align:right;}
.inv-doc .inv-date{font-size:14px;color:#000;text-align:right;margin-top:4px;}
.inv-doc .inv-status{padding:12px 28px;display:flex;align-items:center;gap:8px;}
.inv-doc .ibadge{border-radius:20px;padding:5px 14px;font-size:14px;font-weight:800;display:inline-block;}
.inv-doc .s-pending{background:#fef3c7;color:#92400e;} .inv-doc .s-partial{background:#e0f2fe;color:#0369a1;}
.inv-doc .s-paid,.inv-doc .s-completed{background:#d1fae5;color:#065f46;} .inv-doc .s-overdue{background:#fee2e2;color:#991b1b;}
.inv-doc .s-cancelled{background:#f3f4f6;color:#000;} .inv-doc .s-refunded{background:#e0f2fe;color:#0369a1;}
.inv-doc .inv-parties{display:grid;grid-template-columns:1fr 1fr;gap:20px;padding:18px 28px;border-bottom:1px solid #f1f2f4;}
.inv-doc .p-lbl{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-bottom:5px;}
.inv-doc .p-name{font-size:17px;font-weight:800;} .inv-doc .p-sub{font-size:14px;color:#000;margin-top:2px;}
.inv-doc .inv-section{padding:18px 28px;border-bottom:1px solid #f1f2f4;}
.inv-doc .sec-title{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-bottom:12px;}
.inv-doc table.li{width:100%;border-collapse:collapse;}
.inv-doc table.li th{font-size:12.5px;color:#000;font-weight:700;padding:6px 10px;text-align:left;border-bottom:1px solid #f1f2f4;}
.inv-doc table.li td{font-size:15px;padding:10px;border-bottom:1px solid #f9fafb;color:#374151;}
.inv-doc table.li tr:last-child td{border-bottom:none;}
.inv-doc .inv-total{padding:18px 28px 22px;background:#f9fafb;border-top:1px solid #f1f2f4;}
.inv-doc .total-row{display:flex;justify-content:space-between;padding:5px 0;font-size:15px;color:#000;}
.inv-doc .total-row .v{font-weight:700;color:#111111;}
.inv-doc .total-grand{border-top:2px solid #e5e7eb;margin-top:10px;padding-top:12px;display:flex;justify-content:space-between;align-items:center;}
.inv-doc .tg-lbl{font-size:18px;font-weight:800;} .inv-doc .tg-val{font-size:25px;font-weight:900;color:#d97706;} .inv-doc .tg-val.paid{color:#059669;}
.inv-doc .notes-box{background:#f9fafb;border-left:4px solid #0ea5e9;border-radius:0 10px 10px 0;padding:12px 16px;font-size:15px;color:#374151;line-height:1.6;}
@media(max-width:560px){.inv-doc .inv-parties{grid-template-columns:1fr;}}
</style>
<div class="inv-doc">
  <div class="inv-card">
    <div class="inv-head">
      <div>
        <div class="inv-brand"><?= esc($invoice['tenant_name'] ?? 'NATOPERA') ?></div>
        <div class="inv-brand-sub">Fee Invoice</div>
      </div>
      <div>
        <div class="inv-num"><?= esc($invoice['bill_id'] ?? ('INV-' . $invoice['id'])) ?></div>
        <div class="inv-date">Issued <?= date('d M Y', strtotime($invoice['created_at'])) ?></div>
        <?php if (!empty($invoice['due_date'])): ?><div class="inv-date">Due <?= date('d M Y', strtotime($invoice['due_date'])) ?></div><?php endif; ?>
      </div>
    </div>

    <div class="inv-status">
      <span class="ibadge s-<?= esc($st) ?>"><?= ucfirst($st) ?></span>
      <?php if ($st === 'overdue'): ?><span style="font-size:14px;color:#dc2626;font-weight:700;">Payment past due date</span><?php endif; ?>
    </div>

    <div class="inv-parties">
      <div>
        <div class="p-lbl">Billed To</div>
        <div class="p-name"><?= esc($invoice['student_name'] ?? '—') ?></div>
        <?php if (!empty($invoice['student_email'])): ?><div class="p-sub"><?= esc($invoice['student_email']) ?></div><?php endif; ?>
        <?php if (!empty($invoice['student_phone'])): ?><div class="p-sub"><?= esc($invoice['student_phone']) ?></div><?php endif; ?>
      </div>
      <div>
        <div class="p-lbl">From</div>
        <div class="p-name"><?= esc($invoice['tenant_name'] ?? 'School') ?></div>
        <div class="p-sub">Academy</div>
      </div>
    </div>

    <div class="inv-section">
      <div class="sec-title">Invoice Details</div>
      <table class="li">
        <thead><tr><th>Description</th><th>Reference</th><th style="text-align:right;">Amount</th></tr></thead>
        <tbody>
          <tr>
            <td style="font-weight:700;"><?= esc($types[$invoice['invoice_type']] ?? $invoice['invoice_type']) ?></td>
            <td style="font-size:14px;color:#000;"><?= esc($ref) ?></td>
            <td style="text-align:right;font-weight:700;">$<?= number_format($invoice['payable_amount'], 2) ?></td>
          </tr>
        </tbody>
      </table>
    </div>

    <?php if (!empty($payments)): ?>
    <div class="inv-section">
      <div class="sec-title">Payments Received</div>
      <table class="li">
        <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Status</th><th style="text-align:right;">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td><?= !empty($p['paid_at']) ? date('d M Y', strtotime($p['paid_at'])) : '—' ?></td>
            <td><?= ucfirst(str_replace('_', ' ', $p['method'])) ?></td>
            <td style="font-size:14px;color:#000;"><?= esc($p['transaction_ref'] ?? '—') ?></td>
            <td><?= ucfirst(str_replace('_', ' ', $p['status'])) ?></td>
            <td style="text-align:right;font-weight:700;color:<?= $p['status'] === 'refunded' ? '#dc2626' : '#059669' ?>;">
              <?= $p['status'] === 'refunded' ? '-' : '' ?>$<?= number_format(abs($p['amount']), 2) ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($invoice['notes'])): ?>
    <div class="inv-section">
      <div class="sec-title">Notes</div>
      <div class="notes-box"><?= nl2br(esc($invoice['notes'])) ?></div>
    </div>
    <?php endif; ?>

    <div class="inv-total">
      <div class="total-row"><span>Payable Amount</span><span class="v">$<?= number_format($invoice['payable_amount'], 2) ?></span></div>
      <div class="total-row"><span>Paid</span><span class="v" style="color:#059669;">$<?= number_format($invoice['paid_amount'], 2) ?></span></div>
      <div class="total-grand">
        <span class="tg-lbl"><?= $invoice['due_amount'] > 0 ? 'Balance Due' : 'Fully Paid' ?></span>
        <span class="tg-val <?= $invoice['due_amount'] > 0 ? '' : 'paid' ?>">$<?= number_format($invoice['due_amount'], 2) ?></span>
      </div>
    </div>
  </div>
</div>
