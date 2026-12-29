<?php
$tabs = [
  'register'    => ['Asset Register', 'ri-archive-drawer-line', 'admin/product-inventory'],
  'maintenance' => ['Maintenance',    'ri-tools-line',          'admin/product-inventory/maintenance'],
  'reports'     => ['Reports',        'ri-file-chart-line',     'admin/product-inventory/reports'],
  'labels'      => ['Labels',         'ri-qr-code-line',        'admin/product-inventory/labels'],
];
$active = $active ?? 'register';
?>
<div class="inv-tabs">
  <?php foreach ($tabs as $k => [$l,$i,$r]): ?>
    <a class="inv-tab<?= $active===$k?' on':'' ?>" href="<?= base_url($r) ?>"><i class="<?= $i ?>"></i> <?= $l ?></a>
  <?php endforeach; ?>
</div>
