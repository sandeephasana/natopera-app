<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="inv-wrap">
  <h1 class="pg-title">Maintenance<?= help_button('admin.product-inventory.maintenance') ?></h1>
  <?= view('admin/product_inventory/_tabs', ['active'=>'maintenance']) ?>
  <?= $this->include('admin/product_inventory/_flash') ?>

  <div class="inv-stats">
    <div class="ds-card inv-stat"><i class="ri-tools-line"></i><span class="inv-stat-n"><?= (int)$summary['open_jobs'] ?></span><span class="inv-stat-l">Open jobs</span></div>
    <div class="ds-card inv-stat"><i class="ri-hammer-line"></i><span class="inv-stat-n"><?= (int)$summary['maintenance'] ?></span><span class="inv-stat-l">Assets away</span></div>
    <div class="ds-card inv-stat inv-stat-money"><i class="ri-money-dollar-circle-line"></i><span class="inv-stat-n">$<?= number_format((float)$summary['maint_cost'],0) ?></span><span class="inv-stat-l">Total spend</span></div>
  </div>

  <div class="ds-card"><div class="ds-card-bd">
    <h2 class="ds-card-title">Open jobs</h2>
    <?php if ($open === []): ?>
      <div class="inv-empty"><i class="ri-check-double-line"></i><p><strong>Nothing in maintenance</strong></p><p>Assets sent for repair or cleaning appear here.</p></div>
    <?php else: ?>
      <?php foreach ($open as $j): ?>
        <div class="inv-job">
          <div class="inv-job-hd">
            <div>
              <strong><?= esc(ucwords(str_replace('_',' ',$j['type']))) ?></strong>
              &middot; <a href="<?= base_url('admin/product-inventory/view/'.$j['unit_id']) ?>"><code><?= esc($j['asset_tag'] ?? '') ?></code></a>
              <div class="inv-dim"><?= esc($j['product_name'] ?? '') ?>
                <?php if ($j['started_at']): ?>· started <?= esc(date('d M Y', strtotime($j['started_at']))) ?><?php endif; ?>
                <?php if ($j['vendor']): ?>· <?= esc($j['vendor']) ?><?php endif; ?>
              </div>
              <?php if ($j['notes']): ?><div class="inv-dim"><?= esc($j['notes']) ?></div><?php endif; ?>
            </div>
            <span class="ds-badge ds-badge-pending">Open</span>
          </div>
          <form method="post" action="<?= base_url('admin/product-inventory/maintenance/complete/'.$j['id']) ?>
        <?= csrf_field() ?>" class="inv-complete">
            <div><label class="ds-label">Technician / vendor</label><input class="ds-input" name="vendor" value="<?= esc($j['vendor'] ?? '') ?>" placeholder="Who did the work"></div>
            <div><label class="ds-label">Final cost</label><input class="ds-input" type="number" step="0.01" name="cost" value="<?= esc($j['cost']) ?>"></div>
            <div><label class="ds-label">Condition after</label>
              <select class="ds-input" name="condition">
                <?php foreach (['good','fair','new','poor'] as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div><label class="ds-label">Completed on</label><input class="ds-input" type="date" name="completed_at" value="<?= date('Y-m-d') ?>"></div>
            <div><label class="ds-label">Notes</label><input class="ds-input" name="notes" placeholder="Work carried out"></div>
            <div class="inv-complete-act"><button class="ds-btn ds-btn-primary" type="submit">Complete &amp; return to stock</button></div>
          </form>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div></div>

  <div class="ds-card"><div class="ds-card-bd">
    <h2 class="ds-card-title">Completed</h2>
    <?php if ($completed === []): ?>
      <div class="inv-empty inv-empty-sm"><i class="ri-history-line"></i><p>No completed jobs yet.</p></div>
    <?php else: ?>
      <table class="inv-table">
        <thead><tr><th>Asset</th><th>School Resource</th><th>Type</th><th>Vendor</th><th>Completed</th><th>Cost</th></tr></thead>
        <tbody>
        <?php foreach ($completed as $j): ?>
          <tr>
            <td><a href="<?= base_url('admin/product-inventory/view/'.$j['unit_id']) ?>"><code><?= esc($j['asset_tag'] ?? '') ?></code></a></td>
            <td><?= esc($j['product_name'] ?? '—') ?></td>
            <td><?= esc(ucwords(str_replace('_',' ',$j['type']))) ?></td>
            <td class="inv-dim"><?= esc($j['vendor'] ?: '—') ?></td>
            <td class="inv-dim"><?= esc(date('d M y', strtotime($j['completed_at']))) ?></td>
            <td>$<?= number_format((float)$j['cost'],2) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div></div>
</div>
<?= $this->endSection() ?>
