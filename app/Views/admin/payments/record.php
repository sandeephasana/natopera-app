<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  $sName  = trim($invoice['student_name'] ?? '');
  $parts  = array_values(array_filter(preg_split('/\s+/', $sName)));
  $ini    = strtoupper(mb_substr($parts[0] ?? 'S', 0, 1) . mb_substr($parts[count($parts) - 1] ?? 'T', 0, 1)) ?: 'ST';
  $payable = (float) $invoice['payable_amount'];
  $paid    = (float) $invoice['paid_amount'];
  $due     = (float) $invoice['due_amount'];
  $pct     = $payable > 0 ? min(100, round($paid / $payable * 100)) : 0;

  $mIcon = function ($key) {
      $k = strtolower((string) $key);
      return match (true) {
          str_contains($k, 'cash')                                                   => 'ri-wallet-3-line',
          str_contains($k, 'check') || str_contains($k, 'cheque')                    => 'ri-bill-line',
          str_contains($k, 'bank') || str_contains($k, 'transfer') || str_contains($k, 'wire') || str_contains($k, 'neft') => 'ri-bank-line',
          str_contains($k, 'zelle') || str_contains($k, 'venmo') || str_contains($k, 'paypal') => 'ri-smartphone-line',
          str_contains($k, 'upi') || str_contains($k, 'qr')                          => 'ri-qr-code-line',
          str_contains($k, 'card') || str_contains($k, 'stripe') || str_contains($k, 'razor') || str_contains($k, 'gateway') => 'ri-bank-card-line',
          default                                                                     => 'ri-money-dollar-circle-line',
      };
  };
?>
<style>
.pf{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 70px;color:#111111;}
.pf-head{display:flex;align-items:center;gap:13px;margin-bottom:20px;}
.back-btn{display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:11px;border:1px solid #dfe2e7;background:#fff;color:#0369a1;text-decoration:none;font-size:20px;flex-shrink:0;transition:.12s;}
.back-btn:hover{background:#f3f4f6;}
.pf-title{font-size:23px;font-weight:900;margin:0;line-height:1.1;}
.pf-sub{font-size:14.5px;color:#9099b0;margin:3px 0 0;font-weight:600;}
.err-banner{background:#fef2f2;border:1px solid #fca5a5;border-radius:14px;padding:13px 18px;margin-bottom:18px;max-width:940px;}
.err-banner ul{margin:0;padding-left:18px;} .err-banner li{font-size:14.5px;color:#dc2626;font-weight:600;}

.layout{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:20px;max-width:940px;align-items:start;}
@media(max-width:780px){.layout{grid-template-columns:1fr;}}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 14px rgba(17, 24, 39,.06);overflow:hidden;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:11px;}
.card-icon{width:34px;height:34px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:19px;background:#f3f4f6;color:#0369a1;}
.card-title{font-size:16px;font-weight:800;margin:0;}
.card-body{padding:22px;}
.mb{margin-bottom:20px;} .mb:last-child{margin-bottom:0;}
label{display:block;font-size:14px;font-weight:800;color:#6b7185;margin-bottom:8px;text-transform:uppercase;letter-spacing:.4px;}
input[type=text],input[type=number],textarea{width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:16px;font-family:inherit;color:#111111;background:#f9fafb;outline:none;box-sizing:border-box;transition:.12s;}
input:focus,textarea:focus{border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.1);background:#fff;}
textarea{resize:vertical;min-height:60px;}
.req{color:#ef4444;}
.field-error{font-size:13.5px;color:#dc2626;margin-top:5px;font-weight:600;}
.is-err{border-color:#dc2626!important;}

/* amount (input-group: $ and number are siblings — never overlap) */
.amt-grp{display:flex;align-items:center;border:1.5px solid #e5e7eb;border-radius:14px;background:#f9fafb;padding:0 16px;transition:.12s;}
.amt-grp:focus-within{border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.1);background:#fff;}
.amt-grp.is-err{border-color:#dc2626;}
.amt-grp .amt-cur{font-size:25px;font-weight:900;color:#9099b0;margin-right:8px;}
.amt-grp .amt-input{flex:1;min-width:0;border:none;background:transparent;padding:14px 0;font-size:29px;font-weight:900;color:#111111;outline:none;box-shadow:none;font-family:inherit;-moz-appearance:textfield;}
.amt-grp .amt-input::-webkit-outer-spin-button,.amt-grp .amt-input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0;}
.amt-after{font-size:14.5px;font-weight:700;color:#6b7185;margin-top:11px;}
.amt-after b{color:#111111;}
.chips{display:flex;gap:7px;margin-top:10px;flex-wrap:wrap;}
.chip{padding:7px 14px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:14.5px;font-weight:700;color:#4b5563;cursor:pointer;transition:.12s;}
.chip:hover{border-color:#0ea5e9;color:#0369a1;background:#f7fafd;}

/* payment-method tiles */
.pm-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:9px;}
@media(max-width:520px){.pm-grid{grid-template-columns:repeat(2,1fr);}}
.pm-tile{position:relative;display:flex;flex-direction:column;align-items:center;gap:7px;padding:14px 8px;border:1.5px solid #e5e7eb;border-radius:14px;cursor:pointer;text-align:center;transition:.12s;}
.pm-tile input{position:absolute;opacity:0;pointer-events:none;}
.pm-tile:hover{border-color:#7dd3fc;background:#f7fafd;}
.pm-tile .pm-ic{width:38px;height:38px;border-radius:11px;background:#f3f4f6;color:#0369a1;display:flex;align-items:center;justify-content:center;font-size:21px;transition:.12s;}
.pm-tile .pm-lb{font-size:13.5px;font-weight:700;color:#4b5563;line-height:1.25;}
.pm-tile:has(input:checked){border-color:#0ea5e9;background:#f6fafc;box-shadow:0 0 0 3px rgba(14, 165, 233,.08);}
.pm-tile:has(input:checked) .pm-ic{background:var(--accent-grad);color:#fff;}
.pm-tile:has(input:checked) .pm-lb{color:#0369a1;}
.mode-note{font-size:13.5px;color:#92400e;background:#fef3c7;border-radius:10px;padding:9px 12px;margin-top:12px;display:none;align-items:center;gap:7px;}

.btn-save{display:inline-flex;align-items:center;justify-content:center;gap:8px;background:linear-gradient(135deg,#059669,#10b981);color:#fff;border:none;border-radius:14px;padding:14px 28px;font-size:17px;font-weight:800;cursor:pointer;box-shadow:0 8px 20px rgba(5,150,105,.3);width:100%;transition:.12s;}
.btn-save:hover{transform:translateY(-1px);box-shadow:0 12px 26px rgba(5,150,105,.4);}

/* summary */
.sum-top{display:flex;align-items:center;gap:13px;padding:20px 22px;background:linear-gradient(135deg,#f0f9ff,#fff);border-bottom:1px solid #f1f2f4;}
.sum-ava{width:50px;height:50px;border-radius:15px;background:var(--accent-grad);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:20px;flex-shrink:0;box-shadow:0 6px 16px rgba(17,17,17,.3);}
.sum-name{font-size:17px;font-weight:800;line-height:1.2;}
.sum-bill{font-size:13.5px;color:#9099b0;font-weight:700;margin-top:2px;}
.due-hero{padding:20px 22px;text-align:center;background:#fff;}
.due-hero .l{font-size:13px;font-weight:800;color:#9099b0;text-transform:uppercase;letter-spacing:.5px;}
.due-hero .v{font-size:40px;font-weight:900;color:#d97706;line-height:1;margin-top:6px;}
.prog{height:8px;border-radius:20px;background:#eef0f6;overflow:hidden;margin:16px 22px 6px;}
.prog>span{display:block;height:100%;background:linear-gradient(90deg,#10b981,#34d399);}
.prog-l{display:flex;justify-content:space-between;font-size:13.5px;font-weight:700;color:#6b7185;padding:0 22px 18px;}
.sum-rows{padding:4px 22px 20px;}
.sum-row{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:10px 0;font-size:15px;color:#6b7185;border-bottom:1px solid #f5f6f8;font-weight:600;}
.sum-row:last-child{border-bottom:none;}
.sum-row .k{flex:0 0 auto;white-space:nowrap;}
.sum-row .v{font-weight:800;color:#111111;text-align:right;min-width:0;overflow-wrap:anywhere;}
.sum-row.stack{flex-direction:column;align-items:stretch;gap:4px;}
.sum-row.stack .k{font-size:12.5px;text-transform:uppercase;letter-spacing:.4px;color:#9099b0;font-weight:800;}
.sum-row.stack .v{text-align:left;font-weight:700;font-size:14.5px;line-height:1.4;color:#374151;}
.st-badge{display:inline-block;border-radius:7px;padding:2px 10px;font-size:12.5px;font-weight:800;text-transform:capitalize;}
.st-pending,.st-partial{background:#fef3c7;color:#92400e;} .st-overdue{background:#fee2e2;color:#b91c1c;} .st-paid{background:#d1fae5;color:#065f46;}
</style>

<div class="pf">
  <div class="pf-head">
    <a data-back href="<?= base_url('admin/invoices/view/'.$invoice['id']) ?>" class="back-btn" title="Back to invoice"><i class="ri-arrow-left-line"></i></a>
    <div>
      <h1 class="pf-title">Record Payment</h1>
      <p class="pf-sub"><?= esc($invoice['bill_id'] ?? ('Invoice #'.$invoice['id'])) ?> · <?= esc($sName ?: '—') ?></p>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
  <div class="err-banner"><ul><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <div class="layout">
    <!-- ── Payment form ── -->
    <form method="post" action="<?= base_url('admin/payments/store') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= $invoice['id'] ?>">
      <div class="ds-card">
        <div class="ds-card-hd"><div class="card-icon"><i class="ri-money-dollar-circle-line"></i></div><h3 class="card-title">Payment Details</h3></div>
        <div class="card-body">

          <div class="mb">
            <label>Amount <span class="req">*</span></label>
            <div class="amt-grp <?= isset($errors['amount']) ? 'is-err' : '' ?>">
              <span class="amt-cur">$</span>
              <input type="number" name="amount" id="amount" required min="0.01" step="0.01" max="<?= $due ?>"
                     value="<?= esc(old('amount', number_format($due, 2, '.', ''))) ?>" class="amt-input" autocomplete="off">
            </div>
            <div class="chips">
              <button type="button" class="chip" onclick="setAmount(<?= $due ?>)">Full · $<?= number_format($due, 2) ?></button>
              <button type="button" class="chip" onclick="setAmount(<?= round($due / 2, 2) ?>)">Half</button>
              <?php if ($due >= 4): ?><button type="button" class="chip" onclick="setAmount(<?= round($due / 4, 2) ?>)">Quarter</button><?php endif; ?>
            </div>
            <div class="amt-after" id="amtAfter"></div>
            <?php if (isset($errors['amount'])): ?><div class="field-error"><?= esc($errors['amount']) ?></div><?php endif; ?>
          </div>

          <div class="mb">
            <label>Payment Method <span class="req">*</span></label>
            <div class="pm-grid">
              <?php $first = true; foreach ($methods as $k => $label):
                $isGw = str_contains($label, 'test mode'); ?>
                <label class="pm-tile">
                  <input type="radio" name="method" value="<?= esc($k, 'attr') ?>" <?= $first ? 'checked' : '' ?> data-gw="<?= $isGw ? 1 : 0 ?>">
                  <span class="pm-ic"><i class="<?= $mIcon($k) ?>"></i></span>
                  <span class="pm-lb"><?= esc(preg_replace('/\s*\(test mode\)/i', '', $label)) ?></span>
                </label>
              <?php $first = false; endforeach; ?>
            </div>
            <div class="mode-note" id="modeNote">
              <i class="ri-information-line"></i><span>Gateway is in <strong><?= esc($mode) ?> mode</strong> — the charge is simulated and a test reference is generated.</span>
            </div>
          </div>

          <div class="mb">
            <label>Transaction Reference</label>
            <input type="text" name="transaction_ref" placeholder="Cheque no / Zelle ref / gateway txn id (optional)">
          </div>

          <div class="mb">
            <label>Notes</label>
            <textarea name="notes" placeholder="Optional notes…"></textarea>
          </div>

          <button type="submit" class="btn-save"><i class="ri-checkbox-circle-line"></i> Record Payment</button>
        </div>
      </div>
    </form>

    <!-- ── Invoice summary ── -->
    <div class="ds-card">
      <div class="sum-top">
        <div class="sum-ava"><?= esc($ini) ?></div>
        <div style="min-width:0;">
          <div class="sum-name"><?= esc($sName ?: '—') ?></div>
          <div class="sum-bill"><?= esc($invoice['bill_id'] ?? ('Invoice #'.$invoice['id'])) ?></div>
        </div>
      </div>
      <div class="due-hero">
        <div class="l">Balance Due</div>
        <div class="v">$<?= number_format($due, 2) ?></div>
      </div>
      <div class="prog"><span style="width:<?= $pct ?>%;"></span></div>
      <div class="prog-l"><span><?= $pct ?>% paid</span><span>$<?= number_format($paid, 2) ?> / $<?= number_format($payable, 2) ?></span></div>
      <div class="sum-rows">
        <?php if (!empty($invoice['class_name'])): ?><div class="sum-row stack"><span class="k">Class</span><span class="v"><?= esc($invoice['class_name']) ?></span></div><?php endif; ?>
        <?php if (!empty($invoice['invoice_type'])): ?><div class="sum-row"><span class="k">Type</span><span class="v"><?= esc(ucwords(str_replace('_', ' ', $invoice['invoice_type']))) ?></span></div><?php endif; ?>
        <div class="sum-row"><span class="k">Payable</span><span class="v">$<?= number_format($payable, 2) ?></span></div>
        <div class="sum-row"><span class="k">Already Paid</span><span class="v" style="color:#059669;">$<?= number_format($paid, 2) ?></span></div>
        <?php if (!empty($invoice['due_date'])): ?><div class="sum-row"><span class="k">Due Date</span><span class="v"><?= date('d M Y', strtotime($invoice['due_date'])) ?></span></div><?php endif; ?>
        <?php if (!empty($invoice['status'])): ?><div class="sum-row"><span class="k">Status</span><span class="v"><span class="st-badge st-<?= esc($invoice['status']) ?>"><?= esc($invoice['status']) ?></span></span></div><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
const DUE = <?= json_encode((float) $due) ?>;
const amtEl = document.getElementById('amount'), afterEl = document.getElementById('amtAfter');
function refreshAfter(){
  const v = parseFloat(amtEl.value) || 0, rem = Math.max(0, DUE - v);
  afterEl.innerHTML = v > 0
    ? (v >= DUE ? '✅ This settles the invoice in full.' : 'Remaining balance after this payment: <b>$' + rem.toFixed(2) + '</b>')
    : '';
}
function setAmount(v){ amtEl.value = parseFloat(v).toFixed(2); refreshAfter(); }
amtEl.addEventListener('input', refreshAfter);
function syncModeNote(){
  const sel = document.querySelector('input[name="method"]:checked');
  document.getElementById('modeNote').style.display = (sel && sel.dataset.gw === '1') ? 'flex' : 'none';
}
document.querySelectorAll('input[name="method"]').forEach(r => r.addEventListener('change', syncModeNote));
syncModeNote(); refreshAfter();
</script>
<?= $this->endSection() ?>
