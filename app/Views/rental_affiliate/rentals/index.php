<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * V7.0.000 — rental-affiliate portal: every resource rental of THIS affiliate,
 * grouped by lifecycle stage. Actions shown are the ones the server allows
 * (AffiliateRentalService::affiliateActions); paying goes to the affiliate's
 * existing rental-invoice portal.
 *
 * @var array  $groups requests / payments / active / returns / completed / closed
 * @var array  $all
 * @var float  $dueTotal
 * @var ?array $agreement  active studio agreement (null → cannot request)
 */
include __DIR__ . '/_style.php';
$rowHtml = function (array $r, string $hint = '') use ($rrPill, $rrUsd, $rrD): string {
    $acts = $r['affiliate_actions']; $u = base_url('rental-affiliate/rentals/' . (int) $r['id']);
    $h  = '<div class="row"><div class="ic"><i class="ri-hand-coin-line"></i></div><div class="main"><b>' . esc($r['product_name']) . ' <span class="note">× ' . (int) $r['quantity'] . '</span></b>';
    $h .= '<span>#' . (int) $r['id'] . ' · ' . $rrD($r['requested_from']) . ' – ' . $rrD($r['requested_to']) . ($hint !== '' ? ' · ' . $hint : '') . '</span></div>';
    $h .= '<div>' . $rrPill($r) . '</div>';
    $h .= '<div class="amt">' . $rrUsd($r['fee_total']) . '<small>' . ($r['balance'] > 0.005 ? 'due ' . $rrUsd($r['balance']) : ($r['fee_total'] > 0.005 ? 'paid' : 'no fee')) . '</small></div>';
    $h .= '<div class="acts"><a href="' . $u . '" class="btn sm"><i class="ri-eye-line"></i> View</a>';
    if (in_array('pay', $acts, true) && $r['invoice_id']) $h .= '<a href="' . base_url('admin/rental-billing/portal/' . (int) $r['invoice_id']) . '" class="btn sm pay"><i class="ri-secure-payment-line"></i> Pay ' . $rrUsd($r['balance']) . '</a>';
    if (in_array('request_return', $acts, true)) $h .= '<form method="post" action="' . $u . '/return" style="margin:0;" onsubmit="return confirm(\'Request the return of this resource? It stays with you until the school accepts it.\')">' . csrf_field() . '<button class="btn sm warn"><i class="ri-arrow-go-back-line"></i> Request Return</button></form>';
    if (in_array('cancel', $acts, true)) $h .= '<form method="post" action="' . $u . '/cancel" style="margin:0;" onsubmit="return confirm(\'Cancel this request?\')">' . csrf_field() . '<button class="btn sm no"><i class="ri-close-line"></i> Cancel</button></form>';
    return $h . '</div></div>';
};
?>
<div class="rr">
  <div class="rr-head">
    <div><h1><i class="ri-hand-coin-line" style="color:#0369a1;"></i> Resource Rentals</h1><p>Request, pay for, hold and return the school's rental resources.</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= base_url('admin/rental-billing/portal') ?>" class="btn"><i class="ri-bill-line"></i> Invoices & Payments</a>
      <a href="<?= base_url('rental-affiliate/rentals/request') ?>" class="btn pri"><i class="ri-add-line"></i> Request a Resource</a>
    </div>
  </div>
  <?php if (session()->getFlashdata('success')): ?><div class="alert ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?><div class="alert err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
  <?php if (!$agreement): ?><div class="alert warn"><i class="ri-file-paper-2-line"></i> No active rental agreement with the school — new resource requests are disabled until one is in place.</div><?php endif; ?>

  <div class="kpis">
    <div class="kpi"><i class="ri-time-line" style="background:#e0f2fe;color:#0369a1;"></i><div><b><?= count($groups['requests']) ?></b><span>Pending requests</span></div></div>
    <div class="kpi"><i class="ri-money-dollar-circle-line" style="background:#fef3c7;color:#b45309;"></i><div><b><?= $rrUsd($dueTotal) ?></b><span>Payments due</span></div></div>
    <div class="kpi"><i class="ri-hand-coin-line" style="background:#e0f2fe;color:#075985;"></i><div><b><?= count($groups['active']) ?></b><span>Active rentals</span></div></div>
    <div class="kpi"><i class="ri-arrow-go-back-line" style="background:#ffedd5;color:#9a3412;"></i><div><b><?= count($groups['returns']) ?></b><span>Return requests</span></div></div>
    <div class="kpi"><i class="ri-checkbox-circle-line" style="background:#d1fae5;color:#065f46;"></i><div><b><?= count($groups['completed']) ?></b><span>Completed</span></div></div>
  </div>

  <?php foreach ([
      ['requests',  'ri-time-line',           'My Rental Requests',   'awaiting the school\'s review'],
      ['payments',  'ri-secure-payment-line', 'Payments Due & Ready', 'approved — pay to have it issued'],
      ['active',    'ri-hand-coin-line',      'Active Rentals',       'currently with you'],
      ['returns',   'ri-arrow-go-back-line',  'Return Requests',      'waiting for the school to accept'],
      ['completed', 'ri-checkbox-circle-line','Completed Rentals',    'returned and closed'],
      ['closed',    'ri-archive-line',        'Rental History',       'rejected, cancelled or expired requests'],
  ] as [$k, $ic, $title, $sub]): ?>
    <div class="card" id="<?= $k ?>">
      <div class="card-hd"><h3><i class="<?= $ic ?>"></i> <?= $title ?> <span class="count"><?= count($groups[$k]) ?></span></h3><span class="note"><?= $sub ?></span></div>
      <?php if (empty($groups[$k])): ?><div class="empty">Nothing here yet.</div>
      <?php else: foreach ($groups[$k] as $r) echo $rowHtml($r, $k === 'active' ? 'return by ' . $rrD($r['expected_return_date']) : ($k === 'completed' ? 'returned ' . $rrD($r['returned_date']) : '')); endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
