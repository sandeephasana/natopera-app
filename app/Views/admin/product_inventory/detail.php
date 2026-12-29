<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="inv-wrap">
  <h1 class="pg-title">Asset <?= esc($unit['asset_tag']) ?><?= help_button('admin.product-inventory.view') ?></h1>
  <?= view('admin/product_inventory/_tabs', ['active'=>'register']) ?>
  <?= $this->include('admin/product_inventory/_flash') ?>

  <div class="inv-detail">
    <div>
      <div class="ds-card"><div class="ds-card-bd">
        <div class="inv-d-hd">
          <div>
            <h2 class="ds-card-title"><?= esc($product['name'] ?? '—') ?></h2>
            <span class="inv-dim"><?= esc($product['category'] ?? '') ?></span>
          </div>
          <?= view('admin/product_inventory/_statusbadge', ['s'=>$unit['status']]) ?>
        </div>
        <dl class="ds-dl">
          <dt>Asset tag</dt><dd><code><?= esc($unit['asset_tag']) ?></code></dd>
          <dt>Serial no.</dt><dd><?= esc($unit['serial_no'] ?: '—') ?></dd>
          <dt>Barcode</dt><dd><?= esc($unit['barcode'] ?: '—') ?></dd>
          <dt>Size / colour</dt><dd><?= esc(trim(($unit['size']??'').' '.($unit['color']??''))) ?: '—' ?></dd>
          <dt>Condition</dt><dd><?= esc(ucfirst((string)$unit['condition'])) ?></dd>
          <dt>Location</dt><dd><?= esc($unit['location'] ?: '—') ?></dd>
          <dt>Purchased</dt><dd><?= $unit['purchase_date'] ? esc(date('d M Y', strtotime($unit['purchase_date']))) : '—' ?></dd>
          <dt>Purchase cost</dt><dd><?= $unit['purchase_cost']!==null ? '$'.number_format((float)$unit['purchase_cost'],2) : '—' ?></dd>
          <dt>Current value</dt><dd><?= $unit['current_value']!==null ? '$'.number_format((float)$unit['current_value'],2) : '—' ?></dd>
          <?php if (!empty($unit['notes'])): ?><dt>Notes</dt><dd><?= esc($unit['notes']) ?></dd><?php endif; ?>
        </dl>
        <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/product-inventory/labels?ids[]='.$unit['id']) ?>"><i class="ri-qr-code-line"></i> Label</a>
      </div></div>

      <div class="ds-card"><div class="ds-card-bd">
        <h2 class="ds-card-title">Rental history</h2>
        <?php if ($rentals === []): ?>
          <div class="inv-empty inv-empty-sm"><i class="ri-hand-coin-line"></i><p>Never issued.</p></div>
        <?php else: ?>
          <table class="inv-table">
            <thead><tr><th>Student</th><th>Issued</th><th>Due</th><th>Returned</th><th>Condition</th></tr></thead>
            <tbody>
            <?php foreach ($rentals as $r): ?>
              <tr>
                <td><?= esc(trim(($r['first_name']??'').' '.($r['last_name']??''))) ?: '—' ?></td>
                <td class="inv-dim"><?= $r['issue_date'] ? esc(date('d M y', strtotime($r['issue_date']))) : '—' ?></td>
                <td class="inv-dim"><?= $r['expected_return_date'] ? esc(date('d M y', strtotime($r['expected_return_date']))) : '—' ?></td>
                <td class="inv-dim"><?= $r['returned_date'] ? esc(date('d M y', strtotime($r['returned_date']))) : '<em>out</em>' ?></td>
                <td><?= $r['return_condition'] ? esc(str_replace('_',' ',$r['return_condition'])) : '—' ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div></div>

      <div class="ds-card"><div class="ds-card-bd">
        <h2 class="ds-card-title">Maintenance history</h2>
        <?php if ($maintenance === []): ?>
          <div class="inv-empty inv-empty-sm"><i class="ri-tools-line"></i><p>No maintenance recorded.</p></div>
        <?php else: ?>
          <table class="inv-table">
            <thead><tr><th>Type</th><th>Started</th><th>Completed</th><th>Vendor</th><th>Cost</th></tr></thead>
            <tbody>
            <?php foreach ($maintenance as $m): ?>
              <tr>
                <td><?= esc(ucwords(str_replace('_',' ',$m['type']))) ?></td>
                <td class="inv-dim"><?= $m['started_at'] ? esc(date('d M y', strtotime($m['started_at']))) : '—' ?></td>
                <td class="inv-dim"><?= $m['completed_at'] ? esc(date('d M y', strtotime($m['completed_at']))) : '<span class="ds-badge ds-badge-pending">Open</span>' ?></td>
                <td class="inv-dim"><?= esc($m['vendor'] ?: '—') ?></td>
                <td>$<?= number_format((float)$m['cost'],2) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div></div>

      <div class="ds-card"><div class="ds-card-bd">
        <h2 class="ds-card-title">Full history</h2>
        <?php if ($events === []): ?>
          <div class="inv-empty inv-empty-sm"><i class="ri-history-line"></i><p>No events recorded.</p></div>
        <?php else: ?>
          <ol class="inv-timeline">
            <?php foreach ($events as $e): ?>
              <li>
                <span class="inv-tl-dot inv-tl-<?= esc($e['event'],'attr') ?>"></span>
                <div>
                  <strong><?= esc(ucfirst($e['event'])) ?></strong>
                  <?php if ($e['from_status'] && $e['to_status']): ?>
                    <span class="inv-dim"><?= esc($e['from_status']) ?> &rarr; <?= esc($e['to_status']) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($e['cost'])): ?><span class="ds-badge">$<?= number_format((float)$e['cost'],2) ?></span><?php endif; ?>
                  <div class="inv-dim"><?= esc(date('d M Y H:i', strtotime($e['created_at']))) ?><?= $e['notes'] ? ' · '.esc($e['notes']) : '' ?></div>
                </div>
              </li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
      </div></div>
    </div>

    <aside>
      <?php $terminal = in_array($unit['status'], ['lost','retired'], true); ?>
      <div class="ds-card"><div class="ds-card-bd">
        <h2 class="ds-card-title">Actions</h2>
        <?php if ($terminal): ?>
          <div class="ds-alert ds-alert-info"><i class="ri-lock-line"></i>
            This asset is <strong><?= esc($unit['status']) ?></strong> and can no longer change state.</div>
        <?php else: ?>
          <?php if ($unit['status'] !== 'maintenance'): ?>
            <form method="post" action="<?= base_url('admin/product-inventory/maintenance/'.$unit['id']) ?>
        <?= csrf_field() ?>" class="inv-act">
              <label class="ds-label">Send for maintenance</label>
              <select class="ds-input" name="type">
                <?php foreach (['cleaning','repair','dry_cleaning','alteration','general'] as $t): ?>
                  <option value="<?= $t ?>"><?= ucwords(str_replace('_',' ',$t)) ?></option>
                <?php endforeach; ?>
              </select>
              <input class="ds-input" name="vendor" placeholder="Vendor (optional)">
              <input class="ds-input" type="number" step="0.01" name="cost" placeholder="Estimated cost">
              <button class="ds-btn ds-btn-primary ds-btn-sm" type="submit">Send</button>
            </form>
          <?php endif; ?>
          <form method="post" action="<?= base_url('admin/product-inventory/lost/'.$unit['id']) ?>
        <?= csrf_field() ?>" class="inv-act">
            <label class="ds-label">Report lost</label>
            <input class="ds-input" name="reason" placeholder="What happened?">
            <button class="ds-btn ds-btn-light ds-btn-sm" type="submit" onclick="return confirm('Mark this asset lost? This cannot be undone.')">Mark lost</button>
          </form>
          <form method="post" action="<?= base_url('admin/product-inventory/retire/'.$unit['id']) ?>
        <?= csrf_field() ?>" class="inv-act">
            <label class="ds-label">Retire</label>
            <input class="ds-input" name="reason" placeholder="Reason">
            <button class="ds-btn ds-btn-light ds-btn-sm" type="submit" onclick="return confirm('Retire this asset? This cannot be undone.')">Retire</button>
          </form>
        <?php endif; ?>
      </div></div>

      <div class="ds-card"><div class="ds-card-bd">
        <h2 class="ds-card-title">Inspections</h2>
        <?php if ($inspections === []): ?>
          <div class="inv-empty inv-empty-sm"><i class="ri-search-eye-line"></i><p>None recorded.</p></div>
        <?php else: ?>
          <ul class="inv-insp">
            <?php foreach ($inspections as $i): ?>
              <li><strong><?= esc($i['condition'] ?: $i['event']) ?></strong>
                <span class="inv-dim"><?= esc(date('d M y', strtotime($i['created_at']))) ?></span>
                <?php if ($i['notes']): ?><div class="inv-dim"><?= esc($i['notes']) ?></div><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div></div>

      <a data-back class="ds-btn ds-btn-light" href="<?= base_url('admin/product-inventory') ?>"><i class="ri-arrow-left-line"></i> Back to register</a>
    </aside>
  </div>
</div>
<?= $this->endSection() ?>
