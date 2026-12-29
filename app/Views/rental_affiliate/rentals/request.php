<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * V7.0.000 — request a rental resource from the school. The list, fees and
 * availability come from the school's catalogue via
 * AffiliateRentalService::availableProducts(); the server re-validates all of it.
 *
 * @var array  $products
 * @var ?array $agreement
 */
include __DIR__ . '/_style.php';
$old = fn($k, $d = '') => old($k) ?? $d;
?>
<div class="rr">
  <a data-back href="<?= base_url('rental-affiliate/rentals') ?>" class="rr-back"><i class="ri-arrow-left-line"></i> Resource Rentals</a>
  <div class="rr-head"><div><h1>Request a Resource</h1><p>Choose a resource, quantity and rental period. The school reviews the request; approved rentals are invoiced and issued once paid.</p></div></div>
  <?php if (session()->getFlashdata('error')): ?><div class="alert err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
  <?php if (!$agreement): ?>
    <div class="alert warn"><i class="ri-file-paper-2-line"></i> No active rental agreement with the school — requests cannot be submitted until one is in place. Please contact the school.</div>
  <?php elseif (empty($products)): ?>
    <div class="card"><div class="empty">The school has no rental resources available at the moment.</div></div>
  <?php else: ?>
  <form method="post" action="<?= base_url('rental-affiliate/rentals/request') ?>" class="card"><?= csrf_field() ?>
    <div class="card-hd"><h3><i class="ri-shopping-bag-3-line"></i> Resource</h3><span class="note">availability is live — the school re-checks it on approval and issue</span></div>
    <div class="card-bd">
      <div class="prod">
        <?php foreach ($products as $p): $off = (int) $p['available'] < 1; ?>
          <label class="<?= $off ? 'off' : '' ?>">
            <input type="radio" name="product_id" value="<?= (int) $p['id'] ?>" <?= $off ? 'disabled' : '' ?> <?= (string) $old('product_id') === (string) $p['id'] ? 'checked' : '' ?> required>
            <b><?= esc($p['name']) ?></b>
            <small><?= '$' . number_format((float) $p['rental_fee'], 2) ?> each<?= (float) $p['security_deposit'] > 0 ? ' · deposit $' . number_format((float) $p['security_deposit'], 2) : '' ?></small>
            <small><?= $off ? 'none available right now' : (int) $p['available'] . ' available' ?><?= !empty($p['category']) ? ' · ' . esc($p['category']) : '' ?></small>
          </label>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card-hd"><h3><i class="ri-calendar-2-line"></i> Quantity & Period</h3></div>
    <div class="card-bd">
      <div class="two">
        <div class="fld"><label>Quantity</label><input type="number" name="quantity" min="1" value="<?= esc($old('quantity', 1)) ?>" required></div>
        <div></div>
        <div class="fld"><label>Rental start</label><input type="date" name="from" min="<?= date('Y-m-d') ?>" value="<?= esc($old('from', date('Y-m-d'))) ?>" required></div>
        <div class="fld"><label>Rental end (return by)</label><input type="date" name="to" min="<?= date('Y-m-d') ?>" value="<?= esc($old('to', date('Y-m-d', strtotime('+30 days')))) ?>" required></div>
      </div>
      <div class="fld"><label>Notes for the school (optional)</label><textarea name="notes" rows="3" maxlength="500"><?= esc($old('notes')) ?></textarea></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
        <a href="<?= base_url('rental-affiliate/rentals') ?>" class="btn">Cancel</a>
        <button class="btn pri"><i class="ri-send-plane-line"></i> Submit Request</button>
      </div>
    </div>
  </form>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
