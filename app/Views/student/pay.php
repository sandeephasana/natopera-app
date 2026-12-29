<?= $this->extend($payLayout ?? 'layouts/admin') ?>
<?= $this->section('content') ?>
<?php $payBack = $payBack ?? 'student/fees'; $paySubmit = $paySubmit ?? 'student/pay/submit'; ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<style>
.pay-wrap { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; padding:20px 22px 60px; max-width:760px; }
.e-card { background:#fff; border-radius:20px; border:1px solid #e5e7eb; box-shadow:0 2px 14px rgba(17, 24, 39,.05); overflow:hidden; margin-bottom:20px; }
.e-card-hd { padding:15px 20px 13px; border-bottom:1px solid #f1f2f4; }
.e-card-hd-title { font-size:15px; font-weight:800; color:#111111; margin:0; display:flex; align-items:center; gap:8px; }
.e-card-body { padding:20px; }
label { font-size:14px; font-weight:700; color:#374151; display:block; margin-bottom:6px; }
.inp { width:100%; padding:11px 13px; border:1.5px solid #e5e7eb; border-radius:11px; font-size:16px; font-family:inherit; outline:none; box-sizing:border-box; }
.inp:focus { border-color:#0ea5e9; }
.err { color:#dc2626; font-size:13.5px; margin-top:4px; }
.field { margin-bottom:16px; }
.r2 { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.seg { display:flex; gap:10px; }
.seg label { flex:1; margin:0; cursor:pointer; }
.seg .opt { border:1.5px solid #e5e7eb; border-radius:12px; padding:13px; text-align:center; font-size:15px; font-weight:700; color:#374151; transition:.12s; }
.seg input { display:none; }
.seg input:checked + .opt { border-color:#0ea5e9; background:#f7fafd; color:#0369a1; box-shadow:0 0 0 3px rgba(14, 165, 233,.08); }
.method-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; }
.method-grid label { margin:0; cursor:pointer; }
.method-grid .opt { border:1.5px solid #e5e7eb; border-radius:12px; padding:11px 8px; text-align:center; font-size:14px; font-weight:700; color:#374151; transition:.12s; }
.method-grid input { display:none; }
.method-grid input:checked + .opt { border-color:#0ea5e9; background:#f7fafd; color:#0369a1; box-shadow:0 0 0 3px rgba(14, 165, 233,.08); }
.btn-pay { width:100%; padding:13px; background:var(--accent-grad); color:#fff; border:none; border-radius:12px; font-size:17px; font-weight:800; cursor:pointer; }
/* V3.6.000 — submitting state. Mirrors the .enr-spin idiom used on the admin
   enrolment screen. min-height keeps the button from reflowing when the label
   changes, which matters most on narrow mobile widths. */
.btn-pay[disabled] { opacity:.65; cursor:not-allowed; }
.btn-pay { min-height:48px; display:inline-flex; align-items:center; justify-content:center; gap:8px; touch-action:manipulation; }
.pay-spin { animation: paySpin .8s linear infinite; display:inline-block; }
@keyframes paySpin { to { transform: rotate(360deg); } }
@media (prefers-reduced-motion: reduce) { .pay-spin { animation:none; } }
.hint { font-size:13.5px; color:#000; margin-top:5px; }
@media(max-width:640px){ .r2,.method-grid{grid-template-columns:1fr;} .seg{flex-direction:column;} }
.spd-card { background: linear-gradient(135deg,#f9fbfd,#fdfcff); border:1px solid #e5eff6; border-radius:16px; padding:18px 20px; margin-bottom:20px; }
.spd-title { font-size:14px; font-weight:800; color:#0369a1; text-transform:uppercase; letter-spacing:.6px; margin:0 0 14px; display:flex; align-items:center; gap:7px; }
.spd-row { display:flex; gap:16px; flex-wrap:wrap; }
.spd-qr { width:120px; height:120px; border-radius:12px; border:1px solid #e5eff6; overflow:hidden; background:#fff; flex:0 0 auto; display:flex; align-items:center; justify-content:center; }
.spd-qr img { width:100%; height:100%; object-fit:contain; }
.spd-info { flex:1; min-width:180px; }
.spd-url { display:inline-flex; align-items:center; gap:6px; background:#111111; color:#fff; border-radius:8px; padding:8px 14px; font-size:14.5px; font-weight:700; text-decoration:none; margin-bottom:10px; }
.spd-instructions { font-size:15px; color:#374151; line-height:1.6; white-space:pre-wrap; }
.spd-contact { display:flex; align-items:center; gap:8px; margin-top:10px; padding-top:10px; border-top:1px solid #e9f1f7; font-size:14.5px; color:#000; }
.spd-methods { margin-top:10px; display:flex; flex-direction:column; gap:7px; }
.spd-method { display:flex; gap:10px; font-size:14.5px; color:#374151; }
.spd-method-bank { align-items:flex-start; }
.spd-method-k { flex:0 0 64px; font-weight:800; color:#0369a1; display:inline-flex; align-items:center; gap:4px; }
.spd-method-v { flex:1; word-break:break-word; }
</style>

<div class="pay-wrap">

  <div style="margin-bottom:20px;">
    <a data-back href="<?= base_url($payBack) ?>" style="color:#0369a1;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Back to Fees</a>
    <h2 style="font-size:24px;font-weight:900;color:#111111;margin:8px 0 2px;">Make a Payment</h2>
  </div>

  <?php if (session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- Invoice summary -->
  <div class="e-card">
    <div class="e-card-body" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <div>
        <div style="font-size:13px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;">Invoice <?= esc($order['bill_id'] ?? ('#' . $order['id'])) ?></div>
        <?php if (($order['invoice_type'] ?? '') === 'event_expense'): /* V2.7.001 — name the expense and its event */ ?>
          <div style="font-size:18px;font-weight:800;color:#111111;margin-top:3px;">Event Expense — <?= esc($order['expense_item'] ?? 'Event') ?></div>
          <div style="font-size:14.5px;color:#374151;margin-top:3px;"><?= esc($order['event_name'] ?? ($order['notes'] ?? '')) ?></div>
        <?php else: ?>
        <div style="font-size:18px;font-weight:800;color:#111111;margin-top:3px;text-transform:capitalize;"><?= str_replace('_', ' ', esc($order['invoice_type'])) ?><?= !empty($order['class_name']) ? ' — ' . esc($order['class_name']) : '' ?></div>
        <?php endif; ?>
        <?php if (!empty($order['due_date'])): ?>
          <div style="font-size:14px;color:#000;margin-top:3px;">Due <?= format_date($order['due_date']) ?></div>
        <?php endif; ?>
      </div>
      <div style="text-align:right;">
        <div style="font-size:13px;font-weight:700;color:#000;">Balance Due</div>
        <div style="font-size:28px;font-weight:900;color:#ef4444;">$<?= number_format($order['due_amount'], 2) ?></div>
        <div style="font-size:13px;color:#000;">of $<?= number_format($order['payable_amount'], 2) ?> total</div>
      </div>
    </div>
  </div>

  <form method="POST" action="<?= base_url($paySubmit) ?>" enctype="multipart/form-data" id="payForm">
    <?= csrf_field() ?>
    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">

    <div class="e-card">
      <div class="e-card-hd"><h6 class="e-card-hd-title"><i class="ri-bank-card-line" style="color:#0369a1;"></i> Payment Details</h6></div>
      <div class="e-card-body">

        <!-- Full / Partial -->
        <div class="field">
          <label>How much would you like to pay?</label>
          <div class="seg">
            <label>
              <input type="radio" name="pay_choice" value="full" checked onchange="setFull()">
              <div class="opt">Pay in Full<br><span style="font-weight:900;">$<?= number_format($order['due_amount'], 2) ?></span></div>
            </label>
            <label>
              <input type="radio" name="pay_choice" value="partial" onchange="setPartial()">
              <div class="opt">Partial Payment<br><span style="font-weight:600;color:#000;">Enter amount</span></div>
            </label>
          </div>
        </div>

        <div class="field">
          <label>Amount (USD)</label>
          <input type="number" step="0.01" min="0.01" max="<?= $order['due_amount'] ?>" name="amount" id="amount"
                 class="inp" value="<?= old('amount', $order['due_amount']) ?>" readonly>
          <?php if (!empty($errors['amount'])): ?><div class="err"><?= esc($errors['amount']) ?></div><?php endif; ?>
          <div class="hint">Maximum: $<?= number_format($order['due_amount'], 2) ?></div>
        </div>

        <!-- Method -->
        <div class="field">
          <label>Payment Method</label>
          <?php if (!empty($gateways)): ?>
            <div style="font-size:13px;font-weight:800;color:#10b981;text-transform:uppercase;letter-spacing:.6px;margin-bottom:7px;"><i class="ri-flashlight-line"></i> Pay Online (instant)</div>
            <div class="method-grid" style="margin-bottom:14px;">
              <?php foreach ($gateways as $g): ?>
                <label>
                  <input type="radio" name="method" value="<?= esc($g['method']) ?>" data-online="1" onchange="toggleManual(false)">
                  <div class="opt"><i class="<?= esc($g['icon'] ?? 'ri-secure-payment-line') ?>"></i> <?= esc($g['label']) ?></div>
                </label>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <div style="font-size:13px;font-weight:800;color:#0369a1;text-transform:uppercase;letter-spacing:.6px;margin-bottom:7px;"><i class="ri-upload-cloud-2-line"></i> Manual Payment (requires proof)</div>
          <div class="method-grid">
            <?php foreach ($manualMethods as $key => $lbl): ?>
              <label>
                <input type="radio" name="method" value="<?= esc($key) ?>" data-online="0" onchange="toggleManual(true)">
                <div class="opt"><?= esc($lbl) ?></div>
              </label>
            <?php endforeach; ?>
          </div>
          <?php if (!empty($errors['method'])): ?><div class="err"><?= esc($errors['method']) ?></div><?php endif; ?>
        </div>

      </div>
    </div>

    <!-- School payment details — shown only when a manual method is chosen -->
    <?php
    $sp   = $schoolPayment ?? null;
    $spQr = ($sp && !empty($sp['payment_qr']) && is_file(FCPATH . ltrim($sp['payment_qr'], '/')));
    if ($sp): ?>
    <div id="schoolPaymentBlock" style="display:none;">
      <div class="spd-card">
        <div class="spd-title"><i class="ri-information-line"></i> How to Pay <?= esc($sp['name'] ?? '') ?></div>
        <div class="spd-row">
          <?php if ($spQr): ?>
          <div class="spd-qr">
            <img src="<?= base_url($sp['payment_qr']) ?>" alt="Payment QR code">
          </div>
          <?php endif; ?>
          <div class="spd-info">
            <?php if (!empty($sp['payment_url'])): ?>
              <a href="<?= esc($sp['payment_url']) ?>" target="_blank" rel="noopener" class="spd-url">
                <i class="ri-external-link-line"></i> Pay via <?= esc(parse_url($sp['payment_url'], PHP_URL_HOST) ?: $sp['payment_url']) ?>
              </a>
            <?php endif; ?>
            <?php if (!empty($sp['payment_instructions'])): ?>
              <div class="spd-instructions"><?= esc($sp['payment_instructions']) ?></div>
            <?php endif; ?>
            <?php if (!empty($sp['bank_details']) || !empty($sp['zelle_details']) || !empty($sp['upi_details'])): ?>
              <div class="spd-methods">
                <?php if (!empty($sp['zelle_details'])): ?>
                  <div class="spd-method"><span class="spd-method-k"><i class="ri-bank-card-line"></i> Zelle</span><span class="spd-method-v"><?= esc($sp['zelle_details']) ?></span></div>
                <?php endif; ?>
                <?php if (!empty($sp['upi_details'])): ?>
                  <div class="spd-method"><span class="spd-method-k"><i class="ri-qr-scan-2-line"></i> UPI</span><span class="spd-method-v"><?= esc($sp['upi_details']) ?></span></div>
                <?php endif; ?>
                <?php if (!empty($sp['bank_details'])): ?>
                  <div class="spd-method spd-method-bank"><span class="spd-method-k"><i class="ri-bank-line"></i> Bank</span><span class="spd-method-v" style="white-space:pre-wrap;"><?= esc($sp['bank_details']) ?></span></div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
            <?php if (!empty($sp['payment_contact_name']) || !empty($sp['payment_contact_phone'])): ?>
              <div class="spd-contact">
                <i class="ri-customer-service-2-line" style="color:#0369a1;"></i>
                <?php if (!empty($sp['payment_contact_name'])): ?><strong><?= esc($sp['payment_contact_name']) ?></strong><?php endif; ?>
                <?php if (!empty($sp['payment_contact_phone'])): ?>
                  &nbsp;&mdash;&nbsp;
                  <?= esc($sp['payment_contact_country_code'] ?? '') ?>
                  <?= esc($sp['payment_contact_phone']) ?>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <div style="margin-top:12px;font-size:13.5px;color:#000;"><i class="ri-shield-check-line"></i> After completing your payment, fill in your transaction reference below and upload proof.</div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Manual payment proof block -->
    <div class="e-card" id="manualBlock" style="display:none;">
      <div class="e-card-hd"><h6 class="e-card-hd-title"><i class="ri-image-add-line" style="color:#0369a1;"></i> Payment Proof</h6></div>
      <div class="e-card-body">
        <div class="r2">
          <div class="field">
            <label>Transaction / Reference No.</label>
            <input type="text" name="transaction_ref" class="inp" value="<?= old('transaction_ref') ?>" placeholder="e.g. Zelle confirmation #">
          </div>
          <div class="field">
            <label>Payment Date</label>
            <input type="date" name="payment_date" class="inp" value="<?= old('payment_date', date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>">
          </div>
        </div>

        <div class="field">
          <label>Upload Proof <span style="color:#ef4444;">*</span></label>
          <input type="file" name="proof" id="proof" class="inp" accept=".jpg,.jpeg,.png,.pdf">
          <?php if (!empty($errors['proof'])): ?><div class="err"><?= esc($errors['proof']) ?></div><?php endif; ?>
          <div class="hint">Bank transfer screenshot, receipt, check image or confirmation PDF · JPG/PNG/PDF · max <?= (int) $maxUpload ?> MB</div>
        </div>

        <div class="field" style="margin-bottom:0;">
          <label>Notes (optional)</label>
          <textarea name="notes" class="inp" rows="2" placeholder="Anything the finance team should know"><?= old('notes') ?></textarea>
        </div>
      </div>
    </div>

    <button type="submit" class="btn-pay" id="submitBtn"><i class="ri-secure-payment-line"></i> Pay Now</button>
    <p class="hint" id="manualNote" style="text-align:center;display:none;">Manual payments are reviewed by the school finance team before being applied.</p>
  </form>
</div>

<script>
const due = <?= json_encode((float) $order['due_amount']) ?>;
const amountInp = document.getElementById('amount');

function setFull()   { amountInp.value = due.toFixed(2); amountInp.readOnly = true; }
function setPartial(){ amountInp.readOnly = false; amountInp.value = ''; amountInp.focus(); }

function toggleManual(isManual) {
  document.getElementById('manualBlock').style.display = isManual ? 'block' : 'none';
  document.getElementById('manualNote').style.display  = isManual ? 'block' : 'none';
  document.getElementById('proof').required = isManual;
  var spb = document.getElementById('schoolPaymentBlock');
  if (spb) spb.style.display = isManual ? 'block' : 'none';
  const btn = document.getElementById('submitBtn');
  btn.innerHTML = isManual
    ? '<i class="ri-upload-cloud-2-line"></i> Submit for Verification'
    : '<i class="ri-secure-payment-line"></i> Pay Now';
}

/* V3.4.000 — double-submit protection.
   Locks the form after the first valid submit so a double-click or mobile
   double-tap cannot POST twice. This is convenience only: the authoritative
   guard is PaymentModel::submitManual(). Bound with a flag rather than just
   disabling the button, because a disabled button alone does not stop an
   already-queued second submit event. */
(function () {
  var form = document.getElementById('payForm');
  var btn  = document.getElementById('submitBtn');
  if (!form || !btn) return;

  var submitting  = false;
  var idleLabel   = btn.innerHTML;          // whatever toggleManual() last set
  var isManualNow = function () {
    var p = document.getElementById('proof');
    return !!(p && p.required);
  };

  function lock() {
    submitting   = true;
    idleLabel    = btn.innerHTML;
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');
    btn.innerHTML = '<i class="ri-loader-4-line pay-spin"></i> Submitting…';
  }

  function unlock() {
    submitting   = false;
    btn.disabled = false;
    btn.removeAttribute('aria-busy');
    // Restore the correct idle label for the currently selected method.
    if (typeof toggleManual === 'function') { toggleManual(isManualNow()); }
    else { btn.innerHTML = idleLabel; }
  }

  form.addEventListener('submit', function (e) {
    /* Already in flight → swallow every further submit event (double-click,
       Enter key, repeated taps). */
    if (submitting) { e.preventDefault(); e.stopImmediatePropagation(); return false; }

    /* Client-side validation failure must NOT leave the button stuck: the
       browser cancels the submit itself, so we simply never lock. */
    if (typeof form.checkValidity === 'function' && !form.checkValidity()) { unlock(); return; }

    lock();
  });

  /* Server-side error path is a full redirect-back page load, so the button
     starts fresh. bfcache restores the old DOM instead, hence this reset —
     without it a user pressing Back would find a permanently disabled button. */
  window.addEventListener('pageshow', function (ev) { if (ev.persisted) unlock(); });

  /* Safety net: if the navigation is cancelled for any reason and the page
     stays interactive, don't strand the user on a dead button. */
  window.addEventListener('pagehide', function () { submitting = false; });
})();
</script>

<?= $this->endSection() ?>
