<?php $this->extend('layouts/admin'); ?>
<?php $this->section('content'); ?>

<?php
$months    = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
$remaining = (float)$invoice['total_amount'] - (float)$invoice['amount_paid'];
$canPay    = !in_array($invoice['status'], ['paid','cancelled']);
$statusClass = match($invoice['status']) {
    'paid'          => 'ds-badge-success',
    'overdue'       => 'ds-badge-danger',
    'partially_paid'=> 'ds-badge-warning',
    'cancelled'     => 'ds-badge-secondary',
    default         => 'ds-badge-info',
};
?>

<div class="pg-header">
  <div>
    <h1 class="pg-title"><?= esc($invoice['invoice_number']) ?><?= help_button('admin.school_payments.invoice') ?></h1>
    <p class="pg-subtitle"><?= ($months[(int)$invoice['billing_month']] ?? '') . ' ' . $invoice['billing_year'] ?> — <?= esc($invoice['school_name']) ?></p>
  </div>
  <a href="<?= base_url('admin/school-payments') ?>" class="ds-btn ds-btn-ghost">
    <i class="ri-arrow-left-line"></i> Back
  </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="ds-alert ds-alert-success mb-4"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="ds-alert ds-alert-danger mb-4"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="ds-grid ds-grid-3 mb-4">
  <!-- Invoice details -->
  <div class="ds-card">
    <div class="ds-card-hd"><h3 class="ds-card-title">Invoice Details</h3></div>
    <div class="ds-card-bd">
      <dl class="ds-dl">
        <dt>Invoice #</dt><dd><?= esc($invoice['invoice_number']) ?></dd>
        <?php /* V4.8.000 — additional (manual) invoices carry their own description. */ ?>
        <?php $isManual = ($invoice['invoice_kind'] ?? 'recurring') === 'manual'; ?>
        <dt>Type</dt>
        <dd><span class="ds-badge <?= $isManual ? 'ds-badge-warning' : 'ds-badge-secondary' ?>"><?= $isManual ? 'Additional' : 'Recurring' ?></span></dd>
        <dt>Description</dt><dd><?= esc($invoice['description'] ?: ($isManual ? '—' : 'Student billing')) ?></dd>
        <?php if (!empty($invoice['notes'])): ?>
        <dt>Notes</dt><dd><?= esc($invoice['notes']) ?></dd>
        <?php endif; ?>
        <dt>Status</dt><dd><span class="ds-badge <?= $statusClass ?>"><?= ucfirst(str_replace('_',' ',$invoice['status'])) ?></span></dd>
        <dt>Period</dt><dd><?= ($months[(int)$invoice['billing_month']] ?? '') . ' ' . $invoice['billing_year'] ?></dd>
        <?php // V6.2.000 — one shared basis helper, read from this invoice's own
              // snapshot so the figures never drift as the roster changes.
              $basis = \App\Services\AffiliateBillingCalculator::invoiceBasis($invoice); ?>
        <dt>Billing Type</dt><dd><?= esc($basis['label']) ?></dd>
        <?php if ($invoice['billing_type'] === 'per_student'): ?>
        <dt>Active Semester Students</dt><dd><?= (int) $invoice['student_count'] ?>
          <span style="font-size:13px;color:#8b8f9a;">enrolled in the billing semester</span></dd>
        <dt>Rate per Student</dt><dd>$<?= number_format((float)$invoice['rate_per_student'],2) ?></dd>
        <dt>Calculation</dt><dd><?= esc($basis['detail']) ?></dd>
        <?php elseif ($invoice['billing_type'] === 'percent_revenue'): ?>
        <dt>Revenue</dt><dd>$<?= number_format((float)($invoice['revenue_amount'] ?? 0),2) ?></dd>
        <dt>Percentage</dt><dd><?= rtrim(rtrim(number_format((float)($invoice['percent_rate'] ?? 0),3),'0'),'.') ?>%</dd>
        <dt>Calculation</dt><dd><?= esc($basis['detail']) ?></dd>
        <?php endif; ?>
        <dt>Total Due</dt><dd class="fw-bold fs-5">$<?= number_format((float)$invoice['total_amount'], 2) ?></dd>
        <dt>Paid So Far</dt><dd class="text-success">$<?= number_format((float)$invoice['amount_paid'], 2) ?></dd>
        <dt>Balance</dt><dd class="<?= $remaining > 0 ? 'text-danger fw-semibold' : 'text-success' ?>">$<?= number_format($remaining, 2) ?></dd>
        <dt>Due Date</dt><dd><?= date('m/d/Y', strtotime($invoice['due_date'])) ?></dd>
      </dl>
    </div>
  </div>

  <!-- Payment info from school -->
  <div class="ds-card">
    <div class="ds-card-hd"><h3 class="ds-card-title">How to Pay</h3></div>
    <div class="ds-card-bd">
      <?php if ($invoice['affiliate_payment_url']): ?>
        <p class="mb-2"><strong>Payment Link:</strong><br>
          <a href="<?= esc($invoice['affiliate_payment_url']) ?>" target="_blank" class="ds-link text-break">
            <?= esc($invoice['affiliate_payment_url']) ?></a></p>
      <?php endif; ?>

      <?php if ($invoice['aff_payment_qr']): ?>
        <p class="mb-2"><strong>QR Code:</strong></p>
        <img src="<?= base_url($invoice['aff_payment_qr']) ?>" alt="Payment QR" style="max-width:160px;border:1px solid #e5e7eb;border-radius:8px;padding:8px;">
      <?php endif; ?>

      <?php if ($invoice['aff_bank_details']): ?>
        <p class="mt-3 mb-1"><strong>Bank / Zelle Details:</strong></p>
        <pre class="ds-pre-wrap small"><?= esc($invoice['aff_bank_details']) ?></pre>
      <?php endif; ?>

      <?php if ($invoice['aff_payment_instructions']): ?>
        <p class="mt-3 mb-1"><strong>Instructions:</strong></p>
        <p class="small"><?= nl2br(esc($invoice['aff_payment_instructions'])) ?></p>
      <?php endif; ?>

      <?php if (!$invoice['affiliate_payment_url'] && !$invoice['aff_payment_qr'] && !$invoice['aff_bank_details'] && !$invoice['aff_payment_instructions']): ?>
        <p class="text-muted small">Payment information not configured by school. Contact your school admin.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Progress -->
  <div class="ds-card">
    <div class="ds-card-hd"><h3 class="ds-card-title">Progress</h3></div>
    <div class="ds-card-bd text-center">
      <?php $pct = $invoice['total_amount'] > 0 ? min(100, round((float)$invoice['amount_paid'] / (float)$invoice['total_amount'] * 100)) : 0; ?>
      <div style="font-size:calc(2.5rem + 2px);font-weight:700;color:var(--accent)"><?= $pct ?>%</div>
      <p class="text-muted mb-3">Paid</p>
      <div class="ds-progress"><div class="ds-progress-bar <?= $pct>=100?'bg-success':'' ?>" style="width:<?= $pct ?>%"></div></div>
      <p class="small text-muted mt-2">$<?= number_format((float)$invoice['amount_paid'],2) ?> of $<?= number_format((float)$invoice['total_amount'],2) ?></p>
    </div>
  </div>
</div>

<!-- Payment history -->
<?php if (!empty($payments)): ?>
<div class="ds-card mb-4">
  <div class="ds-card-hd"><h3 class="ds-card-title">Payment Submissions</h3></div>
  <div class="ds-tbl">
    <table>
      <thead><tr>
        <th>Date</th><th>Amount</th><th>Method</th><th>Transaction ID</th><th>Notes</th><th>Status</th><th>Proof</th>
      </tr></thead>
      <tbody>
      <?php foreach ($payments as $p):
        $psc = match($p['status']) {
          'approved' => 'ds-badge-success', 'rejected' => 'ds-badge-danger', default => 'ds-badge-warning',
        };
      ?>
        <tr>
          <td><?= date('m/d/Y', strtotime($p['payment_date'])) ?></td>
          <td>$<?= number_format((float)$p['amount'],2) ?></td>
          <td><?= esc($p['payment_method'] ?: '—') ?></td>
          <td><?= esc($p['transaction_id'] ?: '—') ?></td>
          <td><?= esc($p['notes'] ?: '—') ?></td>
          <td><span class="ds-badge <?= $psc ?>"><?= ucfirst(str_replace('_',' ',$p['status'])) ?></span>
            <?php if ($p['status']==='rejected' && $p['review_notes']): ?>
              <div class="small text-danger mt-1"><?= esc($p['review_notes']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <?php foreach ($p['proofs'] as $pr): ?>
              <a href="<?= base_url($pr['file_path']) ?>" target="_blank" class="ds-link small">
                <i class="ri-attachment-line"></i> <?= esc($pr['file_name']) ?></a><br>
            <?php endforeach; ?>
            <?php if (empty($p['proofs'])): ?>—<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Submit payment form -->
<?php if ($canPay): ?>
<div class="ds-card" id="pay-form">
  <div class="ds-card-hd">
    <h3 class="ds-card-title">Submit Payment</h3>
    <p class="ds-card-subtitle">After paying, submit your payment details here for school verification.</p>
  </div>
  <div class="ds-card-bd">
    <form method="post" action="<?= base_url('admin/school-payments/pay/' . $invoice['id']) ?>" enctype="multipart/form-data" id="affPayForm">
      <?= csrf_field() ?>
      <div class="ds-grid ds-grid-2">
        <div class="ds-field">
          <label class="ds-label">Amount Paid ($) <span class="text-danger">*</span></label>
          <input type="number" name="amount" class="ds-input" step="0.01" min="0.01"
                 max="<?= number_format($remaining, 2, '.', '') ?>" value="<?= number_format($remaining, 2, '.', '') ?>" required>
        </div>
        <div class="ds-field">
          <label class="ds-label">Payment Date</label>
          <input type="date" name="payment_date" class="ds-input" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="ds-field">
          <label class="ds-label">Payment Method</label>
          <select name="payment_method" class="ds-input">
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
          <input type="text" name="transaction_id" class="ds-input" placeholder="Optional">
        </div>
      </div>
      <div class="ds-field">
        <label class="ds-label">Notes</label>
        <textarea name="notes" class="ds-input" rows="2" placeholder="Optional notes..."></textarea>
      </div>
      <div class="ds-field">
        <label class="ds-label">Payment Proof (image or PDF, max 10MB)</label>
        <input type="file" name="proof" class="ds-input" accept="image/*,.pdf">
        <p class="ds-help">Upload a screenshot, receipt, or bank statement.</p>
      </div>
      <div class="mt-4">
        <button type="submit" class="ds-btn" id="affPayBtn">
          <i class="ri-send-plane-line"></i> Submit Payment for Verification
        </button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<style>
/* V4.1.000 — submitting state, same idiom as app/Views/student/pay.php. */
#affPayBtn[disabled] { opacity:.65; cursor:not-allowed; }
#affPayBtn { min-height:44px; touch-action:manipulation; }
.pay-spin { animation: paySpin .8s linear infinite; display:inline-block; }
@keyframes paySpin { to { transform: rotate(360deg); } }
@media (prefers-reduced-motion: reduce) { .pay-spin { animation:none; } }
</style>
<script>
/* V4.1.000 — double-submit protection for the Affiliate → School payment form.
   Convenience only: the authoritative guard is
   AffiliateBillingPaymentModel::submitPayment(). Bound on the submit event (so
   Enter and click are both covered) with a flag, because disabling the button
   alone does not cancel an already-queued submit. */
(function () {
  var form = document.getElementById('affPayForm');
  var btn  = document.getElementById('affPayBtn');
  if (!form || !btn) return;

  var submitting = false;
  var idleLabel  = btn.innerHTML;

  function unlock() {
    submitting = false;
    btn.disabled = false;
    btn.removeAttribute('aria-busy');
    btn.innerHTML = idleLabel;
  }

  form.addEventListener('submit', function (e) {
    if (submitting) { e.preventDefault(); e.stopImmediatePropagation(); return false; }
    /* Client-side validation failure must not strand the button: the browser
       cancels the submit itself, so we simply never lock. */
    if (typeof form.checkValidity === 'function' && !form.checkValidity()) { unlock(); return; }
    submitting = true;
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');
    btn.innerHTML = '<i class="ri-loader-4-line pay-spin"></i> Submitting…';
  });

  /* A server-side error is a full redirect-back page load, so the button starts
     fresh. bfcache restores the old DOM instead, hence this reset. */
  window.addEventListener('pageshow', function (ev) { if (ev.persisted) unlock(); });
  window.addEventListener('pagehide', function () { submitting = false; });
})();
</script>

<?php $this->endSection(); ?>
