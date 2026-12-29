<?php
/**
 * V5.9.603 — Affiliates card: the school's own affiliates, split into School
 * Affiliates and Rental Affiliates (nato_tenants.parent_tenant_id + is_rental).
 * Balances: affiliate billing invoices / RentalBillingModel::outstandingSummary().
 *
 * @var array $box ['school' => [...], 'rental' => [...]] rows: id, name, active, owed, open
 */
$money = static fn ($v) => '$' . number_format((float) $v, floor((float) $v) == (float) $v ? 0 : 2);
$groups = [
    'school' => ['School Affiliates', 'ri-building-4-line', 'admin/affiliates', 'admin/affiliates/view/', 'admin/affiliates/create'],
    'rental' => ['Rental Affiliates', 'ri-home-office-line', 'admin/rental-affiliates', 'admin/rental-affiliates/view/', 'admin/rental-affiliates/create'],
];
?>
<div class="sd-aff">
  <?php foreach ($groups as $key => [$title, $icon, $listUrl, $viewUrl, $addUrl]):
      $rows   = $box[$key] ?? [];
      $active = count(array_filter($rows, static fn ($r) => $r['active']));
      $owed   = array_sum(array_column($rows, 'owed'));
  ?>
  <div class="sd-aff-col">
    <a class="sd-aff-hd" href="<?= base_url($listUrl) ?>">
      <i class="<?= $icon ?>"></i>
      <span><?= esc($title) ?></span>
      <b><?= count($rows) ?></b>
    </a>
    <div class="sd-aff-sum"><?= $active ?> active<?= $owed > 0 ? ' · <strong>' . $money($owed) . '</strong> owed' : ' · nothing owed' ?></div>
    <?php if (! $rows): ?>
      <div class="sd-aff-empty">None yet. <a href="<?= base_url($addUrl) ?>">Add one</a></div>
    <?php else: ?>
      <ul class="sd-aff-list">
        <?php foreach (array_slice($rows, 0, 5) as $r): ?>
          <li>
            <a href="<?= base_url($viewUrl . (int) $r['id']) ?>">
              <span class="sd-aff-name"><?= esc($r['name']) ?></span>
              <?php if (! $r['active']): ?><em class="sd-aff-off">Inactive</em><?php endif; ?>
              <span class="sd-aff-owe<?= $r['owed'] > 0 ? ' due' : '' ?>"><?= $r['owed'] > 0 ? $money($r['owed']) : 'Paid' ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if (count($rows) > 5): ?><a class="sd-aff-more" href="<?= base_url($listUrl) ?>">+ <?= count($rows) - 5 ?> more</a><?php endif; ?>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>
