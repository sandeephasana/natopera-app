<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * V7.0.000 — one of THIS affiliate's resource rentals: status, money, payment
 * history, timeline, and the actions the server allows in this state.
 *
 * @var array $r
 * @var array $payments
 */
include __DIR__ . '/_style.php';
$acts = $r['affiliate_actions']; $u = base_url('rental-affiliate/rentals/' . (int) $r['id']);
$pct = $r['fee_total'] > 0 ? min(100, (int) round($r['paid'] / $r['fee_total'] * 100)) : 100;
$dt  = fn(?string $s): string => $s ? date('M d, Y g:i A', strtotime($s)) : '—';
?>
<div class="rr">
  <a data-back href="<?= base_url('rental-affiliate/rentals') ?>" class="rr-back"><i class="ri-arrow-left-line"></i> Resource Rentals</a>
  <div class="rr-head">
    <div><h1>#<?= (int) $r['id'] ?> · <?= esc($r['product_name']) ?> <?= $rrPill($r) ?></h1><p><?= (int) $r['quantity'] ?> × · <?= $rrD($r['requested_from']) ?> – <?= $rrD($r['requested_to']) ?></p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <?php if (in_array('pay', $acts, true) && $r['invoice_id']): ?><a href="<?= base_url('admin/rental-billing/portal/' . (int) $r['invoice_id']) ?>" class="btn pay"><i class="ri-secure-payment-line"></i> Pay <?= $rrUsd($r['balance']) ?></a><?php endif; ?>
      <?php if (in_array('request_return', $acts, true)): ?><form method="post" action="<?= $u ?>/return" style="margin:0;" onsubmit="return confirm('Request the return of this resource? It stays with you until the school accepts it.')"><?= csrf_field() ?><button class="btn warn"><i class="ri-arrow-go-back-line"></i> Request Return</button></form><?php endif; ?>
      <?php if (in_array('cancel', $acts, true)): ?><form method="post" action="<?= $u ?>/cancel" style="margin:0;" onsubmit="return confirm('Cancel this request?')"><?= csrf_field() ?><button class="btn no"><i class="ri-close-line"></i> Cancel Request</button></form><?php endif; ?>
    </div>
  </div>
  <?php if (session()->getFlashdata('success')): ?><div class="alert ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?><div class="alert err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
  <?php if ($r['state'] === 'return_requested'): ?><div class="alert warn"><i class="ri-information-line"></i> Return requested — the resource is still counted as with you until the school accepts the return.</div><?php endif; ?>

  <div class="card"><div class="card-hd"><h3><i class="ri-file-list-3-line"></i> Details</h3></div><div class="card-bd"><div class="ov">
    <div class="ov-item"><div class="k">Resource</div><div class="v"><?= esc($r['product_name']) ?></div><div class="s"><?= $rrUsd($r['unit_fee']) ?> each<?= (float) $r['unit_deposit'] > 0 ? ' · deposit ' . $rrUsd($r['unit_deposit']) . ' each' : '' ?></div></div>
    <div class="ov-item"><div class="k">Quantity</div><div class="v"><?= (int) $r['quantity'] ?></div></div>
    <div class="ov-item"><div class="k">Rental period</div><div class="v"><?= $rrD($r['requested_from']) ?> – <?= $rrD($r['requested_to']) ?></div><?php if ($r['assign_id']): ?><div class="s">issued <?= $rrD($r['issue_date']) ?> · return by <?= $rrD($r['expected_return_date']) ?></div><?php endif; ?></div>
    <div class="ov-item"><div class="k">Status</div><div class="v"><?= esc($r['label']) ?></div><?php if (!empty($r['decision_note'])): ?><div class="s"><?= esc($r['decision_note']) ?></div><?php endif; ?></div>
    <div class="ov-item"><div class="k">Requested</div><div class="v"><?= $dt($r['created_at']) ?></div><?php if (!empty($r['notes'])): ?><div class="s"><?= esc($r['notes']) ?></div><?php endif; ?></div>
    <?php if ($r['returned_date']): ?><div class="ov-item"><div class="k">Returned</div><div class="v"><?= $rrD($r['returned_date']) ?> · <?= str_replace('_', ' ', esc($r['return_condition'] ?: 'good')) ?></div><div class="s">late <?= $rrUsd($r['late_fee']) ?> · damage <?= $rrUsd($r['damage_fee']) ?> · loss <?= $rrUsd($r['loss_fee']) ?> · deposit refunded <?= $rrUsd($r['deposit_refunded']) ?></div></div><?php endif; ?>
  </div></div></div>

  <div class="card">
    <div class="card-hd"><h3><i class="ri-money-dollar-circle-line"></i> Payment</h3><?php if ($r['invoice_id']): ?><a href="<?= base_url('admin/rental-billing/portal/' . (int) $r['invoice_id']) ?>" class="btn sm"><i class="ri-bill-line"></i> Invoice <?= esc($r['invoice_number']) ?></a><?php endif; ?></div>
    <div class="card-bd">
      <div class="money"><div class="money-item"><div class="k">Rental Fee</div><div class="v"><?= $rrUsd($r['fee_total']) ?></div></div><div class="money-item paid"><div class="k">Paid</div><div class="v"><?= $rrUsd($r['paid']) ?></div></div><div class="money-item due <?= $r['balance'] <= 0.005 ? 'ok' : '' ?>"><div class="k">Balance</div><div class="v"><?= $rrUsd($r['balance']) ?></div></div></div>
      <div class="note" style="margin-top:10px;"><?= $r['fee_total'] <= 0.005 ? 'No fee for this rental.' : $pct . '% paid' . ($r['balance'] > 0.005 && $r['invoice_id'] ? ' — pay from the invoice; the school confirms each payment.' : '') ?></div>
    </div>
    <?php if (!empty($payments)): ?><div class="scroll"><table class="tbl"><thead><tr><th>Date</th><th>Reference</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($payments as $p): ?><tr><td><?= $rrD($p['payment_date']) ?></td><td><?= esc($p['transaction_id'] ?: '—') ?></td><td style="font-weight:900;"><?= $rrUsd($p['amount']) ?></td><td><?= esc($p['payment_method'] ?: '—') ?></td><td><?= ucfirst(str_replace('_', ' ', esc($p['status']))) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </div>

  <div class="card"><div class="card-hd"><h3><i class="ri-history-line"></i> Timeline</h3></div><div class="card-bd"><ul class="tl">
    <li><i class="ri-send-plane-line"></i><div><b>Requested</b><span><?= $dt($r['created_at']) ?></span></div></li>
    <?php if ($r['decided_at']): ?><li><i class="ri-<?= $r['status'] === 'rejected' ? 'close-circle' : 'checkbox-circle' ?>-line"></i><div><b><?= $r['status'] === 'rejected' ? 'Rejected' : 'Approved' ?></b><span><?= $dt($r['decided_at']) ?></span></div></li><?php endif; ?>
    <?php if ($r['invoice_id']): ?><li><i class="ri-bill-line"></i><div><b>Invoice <?= esc($r['invoice_number']) ?> · <?= $rrUsd($r['invoice_amount']) ?></b><span><?= ucfirst(str_replace('_', ' ', $r['invoice_status'])) ?></span></div></li><?php endif; ?>
    <?php if ($r['assign_id']): ?><li><i class="ri-hand-coin-line"></i><div><b>Issued</b><span><?= $rrD($r['issue_date']) ?> · return by <?= $rrD($r['expected_return_date']) ?></span></div></li><?php endif; ?>
    <?php if ($r['state'] === 'return_requested'): ?><li><i class="ri-arrow-go-back-line"></i><div><b>Return requested</b><span>awaiting the school</span></div></li><?php endif; ?>
    <?php if ($r['returned_date']): ?><li><i class="ri-checkbox-circle-line"></i><div><b>Completed</b><span>returned <?= $rrD($r['returned_date']) ?></span></div></li><?php endif; ?>
  </ul></div></div>
</div>
<?= $this->endSection() ?>
