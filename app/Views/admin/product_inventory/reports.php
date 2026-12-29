<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="inv-wrap">
  <h1 class="pg-title">Asset Reports<?= help_button('admin.product-inventory.reports') ?></h1>
  <?= view('admin/product_inventory/_tabs', ['active'=>'reports']) ?>

  <div class="inv-stats">
    <?php foreach ([
      ['Total', $summary['total'], 'ri-archive-drawer-line'],
      ['Available', $summary['available'], 'ri-checkbox-circle-line'],
      ['Issued', $summary['issued'], 'ri-hand-coin-line'],
      ['Maintenance', $summary['maintenance'], 'ri-tools-line'],
      ['Damaged', $summary['damaged'], 'ri-error-warning-line'],
      ['Lost', $summary['lost'], 'ri-close-circle-line'],
      ['Retired', $summary['retired'], 'ri-inbox-archive-line'],
    ] as [$l,$n,$i]): ?>
      <div class="ds-card inv-stat"><i class="<?= $i ?>"></i><span class="inv-stat-n"><?= (int)$n ?></span><span class="inv-stat-l"><?= $l ?></span></div>
    <?php endforeach; ?>
    <div class="ds-card inv-stat inv-stat-money"><i class="ri-money-dollar-circle-line"></i><span class="inv-stat-n">$<?= number_format((float)$summary['asset_value'],0) ?></span><span class="inv-stat-l">Asset value</span></div>
    <div class="ds-card inv-stat inv-stat-money"><i class="ri-tools-line"></i><span class="inv-stat-n">$<?= number_format((float)$maintCost,0) ?></span><span class="inv-stat-l">Maintenance spend</span></div>
  </div>

  <div class="ds-card"><div class="ds-card-bd">
    <h2 class="ds-card-title">Utilisation</h2>
    <p class="ds-help">Share of each school resource's assets currently issued. A point-in-time snapshot, not a time-weighted average.</p>
    <?php if ($utilisation === []): ?>
      <div class="inv-empty inv-empty-sm"><i class="ri-bar-chart-line"></i><p>No tracked assets yet.</p></div>
    <?php else: ?>
      <?php foreach ($utilisation as $name => $u): ?>
        <div class="inv-util">
          <div class="inv-util-l"><?= esc($name) ?> <span class="inv-dim"><?= (int)$u['issued'] ?>/<?= (int)$u['total'] ?></span></div>
          <div class="inv-util-bar"><span style="width:<?= (int)$u['pct'] ?>%"></span></div>
          <div class="inv-util-p"><?= (int)$u['pct'] ?>%</div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div></div>

  <?php foreach ([
    ['Available assets', $available, 'ri-checkbox-circle-line'],
    ['Issued assets', $issued, 'ri-hand-coin-line'],
    ['In maintenance', $maintenance, 'ri-tools-line'],
    ['Damaged', $damaged, 'ri-error-warning-line'],
    ['Lost', $lost, 'ri-close-circle-line'],
    ['Retired', $retired, 'ri-inbox-archive-line'],
  ] as [$title,$set,$icon]): ?>
    <div class="ds-card"><div class="ds-card-bd">
      <h2 class="ds-card-title"><i class="<?= $icon ?>"></i> <?= $title ?> (<?= count($set) ?>)</h2>
      <?php if ($set === []): ?>
        <div class="inv-empty inv-empty-sm"><p>None.</p></div>
      <?php else: ?>
        <div class="inv-scroll">
        <table class="inv-table">
          <thead><tr><th>Asset</th><th>School Resource</th><th>Condition</th><th>Location</th><th>Value</th></tr></thead>
          <tbody>
          <?php foreach ($set as $r): ?>
            <tr>
              <td><a href="<?= base_url('admin/product-inventory/view/'.$r['id']) ?>"><code><?= esc($r['asset_tag']) ?></code></a></td>
              <td><?= esc($r['product_name'] ?? '—') ?></td>
              <td><?= esc(ucfirst((string)$r['condition'])) ?></td>
              <td class="inv-dim"><?= esc($r['location'] ?: '—') ?></td>
              <td><?= $r['current_value']!==null ? '$'.number_format((float)$r['current_value'],2) : '—' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      <?php endif; ?>
    </div></div>
  <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
