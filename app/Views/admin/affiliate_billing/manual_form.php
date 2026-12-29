<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * V4.8.000 — Create Additional Invoice (School → Affiliate one-off charge).
 *
 * Distinct from the recurring student-billing run behind "Generate Invoice".
 * The affiliate list is already scoped server-side to this school's own,
 * non-rental, active affiliates; the controller re-verifies the submitted id
 * against that same list, so a forged affiliate_id cannot succeed.
 */
?>
<style>
.mi-wrap { max-width: 720px; margin: 0 auto; padding: 22px 20px 60px; font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; }
.mi-head { margin-bottom: 18px; }
.mi-head h1 { font-size: 24px; font-weight: 900; color: var(--text-primary, #111111); margin: 0 0 4px; }
.mi-head p { font-size: 15.5px; color: var(--text-secondary, #000); margin: 0; }
.mi-card { background: var(--bg-card, #fff); border: 1px solid var(--border-color, #e5e7eb); border-radius: 16px; padding: 22px; box-shadow: var(--shadow-card, 0 1px 3px rgba(0,0,0,.06)); }
.mi-field { margin-bottom: 16px; }
.mi-field label { display: block; font-size: 14.5px; font-weight: 800; color: var(--text-secondary, #000); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 6px; }
.mi-field .req { color: #ef4444; }
.mi-input { width: 100%; padding: 11px 13px; border: 1px solid var(--border-field, #e2e8f0); border-radius: 10px; background: var(--bg-field, #fff); color: var(--text-primary, #111111); font-family: inherit; font-size: 16px; }
.mi-input:focus-visible { outline: none; border-color: var(--accent, #0ea5e9); box-shadow: 0 0 0 3px rgba(14, 165, 233,.14); }
.mi-help { font-size: 14px; color: var(--text-secondary, #000); margin: 5px 0 0; }
.mi-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
@media (max-width: 620px) { .mi-row { grid-template-columns: 1fr; } }
.mi-actions { display: flex; gap: 10px; align-items: center; margin-top: 22px; }
.mi-btn { padding: 11px 20px; border-radius: 10px; border: none; background: var(--accent-grad); color: #fff; font-size: 16px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; min-height: 44px; touch-action: manipulation; }
.mi-btn[disabled] { opacity: .65; cursor: not-allowed; }
.mi-cancel { padding: 11px 18px; border-radius: 10px; border: 1px solid var(--border-color, #e5e7eb); background: var(--bg-card, #fff); color: var(--text-body, #475569); font-size: 16px; font-weight: 700; text-decoration: none; }
.mi-alert { padding: 11px 14px; border-radius: 10px; font-size: 15.5px; font-weight: 600; margin-bottom: 16px; }
.mi-alert-err { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
.mi-spin { animation: miSpin .8s linear infinite; display: inline-block; }
@keyframes miSpin { to { transform: rotate(360deg); } }
@media (prefers-reduced-motion: reduce) { .mi-spin { animation: none; } }
</style>

<div class="mi-wrap">
  <div class="mi-head">
    <h1>Create Additional Invoice</h1>
    <p>A one-off charge to an affiliate — joining fee, event fee, costume or materials. This is separate from the recurring student billing run.</p>
  </div>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="mi-alert mi-alert-err"><?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <div class="mi-card">
    <?php if (empty($affiliates)): ?>
      <p class="mi-help">No eligible affiliates. Additional invoices can only be raised for your own active, non-rental affiliates.</p>
      <div class="mi-actions">
        <a class="mi-cancel" href="<?= base_url('admin/affiliate-billing') ?>">Back to Affiliate Billing</a>
      </div>
    <?php else: ?>
    <form method="post" action="<?= base_url('admin/affiliate-billing/manual/store') ?>" id="miForm">
      <?= csrf_field() ?>

      <div class="mi-field">
        <label for="affiliate_id">Affiliate <span class="req">*</span></label>
        <select name="affiliate_id" id="affiliate_id" class="mi-input" required>
          <option value="">Select an affiliate…</option>
          <?php foreach ($affiliates as $a): ?>
            <option value="<?= (int) $a['id'] ?>" <?= old('affiliate_id') == $a['id'] ? 'selected' : '' ?>><?= esc($a['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mi-field">
        <label for="description">Description <span class="req">*</span></label>
        <input type="text" name="description" id="description" class="mi-input" maxlength="160" required
               placeholder="e.g. Joining Fee" value="<?= esc(old('description')) ?>">
        <p class="mi-help">Shown to the affiliate on the invoice. Max 160 characters.</p>
      </div>

      <div class="mi-row">
        <div class="mi-field">
          <label for="amount">Amount ($) <span class="req">*</span></label>
          <input type="number" name="amount" id="amount" class="mi-input" step="0.01" min="0.01" required
                 placeholder="500.00" value="<?= esc(old('amount')) ?>">
        </div>
        <div class="mi-field">
          <label for="due_date">Due Date <span class="req">*</span></label>
          <input type="date" name="due_date" id="due_date" class="mi-input" required
                 value="<?= esc(old('due_date') ?: date('Y-m-d', strtotime('+30 days'))) ?>">
        </div>
      </div>

      <div class="mi-field">
        <label for="notes">Notes</label>
        <textarea name="notes" id="notes" class="mi-input" rows="3" placeholder="Optional internal notes…"><?= esc(old('notes')) ?></textarea>
      </div>

      <div class="mi-actions">
        <button type="submit" class="mi-btn" id="miBtn"><i class="ri-file-add-line"></i> Create Invoice</button>
        <a class="mi-cancel" href="<?= base_url('admin/affiliate-billing') ?>">Cancel</a>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>

<script>
/* Double-submit protection, same idiom as the payment forms. */
(function () {
  var f = document.getElementById('miForm'), b = document.getElementById('miBtn');
  if (!f || !b) return;
  var busy = false, idle = b.innerHTML;
  function unlock() { busy = false; b.disabled = false; b.removeAttribute('aria-busy'); b.innerHTML = idle; }
  f.addEventListener('submit', function (e) {
    if (busy) { e.preventDefault(); e.stopImmediatePropagation(); return false; }
    if (typeof f.checkValidity === 'function' && !f.checkValidity()) { unlock(); return; }
    busy = true; b.disabled = true; b.setAttribute('aria-busy', 'true');
    b.innerHTML = '<i class="ri-loader-4-line mi-spin"></i> Creating…';
  });
  window.addEventListener('pageshow', function (ev) { if (ev.persisted) unlock(); });
})();
</script>
<?= $this->endSection() ?>
