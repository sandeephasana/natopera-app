<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
:root {
  --pir-bg: var(--bg-primary, #f5f6f8);
  --pir-card: var(--bg-card, #fff);
  --pir-card-2: var(--bg-card-2, #f8fafc);
  --pir-text: var(--text-primary, #111111);
  --pir-text-sec: var(--text-secondary, #000);
  --pir-border: var(--border-color, #e5e7eb);
  --pir-accent: var(--accent, #0ea5e9);
}
.pir-wrap { font-family: inherit; background: var(--pir-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--pir-text); }
.pir-wrap * { box-sizing: border-box; }

/* Header */
.pir-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; }
.pir-header h1 { font-size: 28px; font-weight: 900; color: var(--pir-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 10px; }
.pir-header p { font-size: 15.5px; color: var(--pir-text-sec); margin: 0; font-weight: 500; }

.pir-btn-primary { display: inline-flex; align-items: center; gap: 8px; background: var(--accent-grad); color: #fff; border: none; border-radius: 12px; padding: 11px 20px; font-size: 15.5px; font-weight: 800; cursor: pointer; text-decoration: none; box-shadow: 0 4px 14px rgba(17,17,17,0.25); transition: 0.2s; font-family: inherit; }
.pir-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(17,17,17,0.35); }

/* KPI Grid */
.pir-stats-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 12px; margin-bottom: 24px; }
@media(max-width: 1100px) { .pir-stats-grid { grid-template-columns: repeat(4, 1fr); } }
@media(max-width: 640px) { .pir-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; margin-bottom: 16px !important; } }

.pir-stat-card { background: var(--pir-card); border-radius: 16px; border: 1px solid var(--pir-border); padding: 14px 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.02); display: flex; align-items: center; gap: 10px; color: var(--pir-text); }
.pir-stat-ic { width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; font-size: 19px; flex: 0 0 auto; background: rgba(14, 165, 233,0.1); color: var(--pir-accent); }
.pir-stat-val { font-size: 22px; font-weight: 900; line-height: 1.1; }
.pir-stat-lbl { font-size: 12px; font-weight: 800; color: var(--pir-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px; }

/* Filter Bar */
.pir-filter-bar { background: var(--pir-card); border-radius: 18px; border: 1px solid var(--pir-border); padding: 16px 20px; margin-bottom: 24px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; box-shadow: 0 4px 14px rgba(0,0,0,0.02); }
.pir-filter-bar input, .pir-filter-bar select { padding: 10px 14px; border: 1.5px solid var(--pir-border); border-radius: 12px; font-size: 15px; font-family: inherit; outline: none; background: var(--pir-card-2); color: var(--pir-text); transition: 0.2s; }
.pir-filter-bar input:focus, .pir-filter-bar select:focus { border-color: var(--pir-accent); background: var(--pir-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,0.1); }
.pir-filter-bar .btn-f { padding: 10px 20px; border-radius: 12px; border: none; background: var(--accent-grad); color: #fff; font-size: 15px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; font-family: inherit; box-shadow: 0 4px 12px rgba(17,17,17,0.2); }

/* Card */
.pir-card { background: var(--pir-card); border-radius: 20px; border: 1px solid var(--pir-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 24px; }
.pir-card-hd { padding: 18px 22px; border-bottom: 1px solid var(--pir-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; background: var(--pir-card); }
.pir-card-title { font-size: 18px; font-weight: 900; color: var(--pir-text); margin: 0; display: flex; align-items: center; gap: 8px; }

.pir-scroll { overflow-x: auto; }
.pir-tbl { width: 100%; border-collapse: collapse; min-width: 800px; }
.pir-tbl th { font-size: 13px; font-weight: 800; color: var(--pir-text-sec); text-transform: uppercase; letter-spacing: 0.6px; padding: 14px 20px; border-bottom: 1px solid var(--pir-border); text-align: left; background: var(--pir-card-2); white-space: nowrap; }
.pir-tbl td { padding: 14px 20px; border-bottom: 1px solid var(--pir-border); font-size: 15.5px; color: var(--pir-text); vertical-align: middle; }
.pir-tbl tr:hover td { background: var(--bg-hover, #fcfbfe); }

/* Add Asset Form */
.pir-add-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; padding: 20px; }
@media(max-width: 900px) { .pir-add-grid { grid-template-columns: repeat(2, 1fr); } }
@media(max-width: 480px) { .pir-add-grid { grid-template-columns: 1fr; } }

.pir-add-grid label { display: block; font-size: 13px; font-weight: 800; color: var(--pir-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
.pir-add-grid input, .pir-add-grid select { width: 100%; padding: 10px 14px; border: 1.5px solid var(--pir-border); border-radius: 12px; font-size: 15px; font-family: inherit; outline: none; background: var(--pir-card-2); color: var(--pir-text); }

@media(min-width: 641px) {
  .pir-mobile-cards { display: none !important; }
}

@media(max-width: 640px) {
  .pir-wrap { padding: 12px 12px 60px; }
  .pir-header { margin-bottom: 14px; gap: 8px; }
  .pir-header h1 { font-size: 24px; margin-bottom: 2px; }
  .pir-header p { font-size: 14px; }

  .pir-filter-bar { padding: 10px 12px !important; margin-bottom: 14px !important; border-radius: 14px !important; gap: 8px !important; flex-direction: column; align-items: stretch; }
  .pir-filter-bar input, .pir-filter-bar select { padding: 8px 10px !important; font-size: 14px !important; border-radius: 10px !important; }

  .pir-scroll { display: none !important; }
  .pir-mobile-cards { display: flex; flex-direction: column; gap: 10px; padding: 12px; }
  .pir-m-card { background: var(--pir-card); border: 1px solid var(--pir-border); border-radius: 16px; padding: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
  .pir-m-card-hd { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
  .pir-m-tag { font-size: 16px; font-weight: 900; color: #0284c7; font-family: monospace; }
  .pir-m-ft { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--pir-border); font-size: 14px; }
}
</style>

<div class="pir-wrap">
  <div class="pir-header">
    <div>
      <h1>Asset Register<?= help_button('admin.product-inventory') ?></h1>
      <p>Individually tracked items. Quantity-only school resources are managed under School Resources.</p>
    </div>
  </div>

  <?= view('admin/product_inventory/_tabs', ['active'=>'register']) ?>
  <?= $this->include('admin/product_inventory/_flash') ?>

  <!-- KPI Grid -->
  <div class="pir-stats-grid">
    <?php foreach ([
      ['Total Assets', $summary['total'],       'ri-archive-drawer-line'],
      ['Available',    $summary['available'],   'ri-checkbox-circle-line'],
      ['Issued',       $summary['issued'],      'ri-hand-coin-line'],
      ['Maintenance',  $summary['maintenance'], 'ri-tools-line'],
      ['Lost',         $summary['lost'],        'ri-close-circle-line'],
      ['Retired',      $summary['retired'],     'ri-inbox-archive-line'],
    ] as [$l,$n,$i]): ?>
      <div class="pir-stat-card">
        <div class="pir-stat-ic"><i class="<?= $i ?>"></i></div>
        <div>
          <div class="pir-stat-val"><?= (int)$n ?></div>
          <div class="pir-stat-lbl"><?= $l ?></div>
        </div>
      </div>
    <?php endforeach; ?>
    <div class="pir-stat-card" style="background:rgba(16,185,129,0.05);border-color:#86efac;">
      <div class="pir-stat-ic" style="background:rgba(16,185,129,0.15);color:#10b981;"><i class="ri-money-dollar-circle-line"></i></div>
      <div>
        <div class="pir-stat-val" style="color:#10b981;">$<?= number_format((float)$summary['asset_value'],0) ?></div>
        <div class="pir-stat-lbl">Asset Value</div>
      </div>
    </div>
  </div>

  <!-- Filter Bar -->
  <form method="get" class="pir-filter-bar">
    <input name="q" value="<?= esc($filters['q']) ?>" placeholder="Tag, serial, barcode, product…" style="flex:1;min-width:180px;">
    <select name="status">
      <option value="">Any Status</option>
      <?php foreach (['available','reserved','issued','returned','maintenance','damaged','lost','retired'] as $s): ?>
        <option value="<?= $s ?>" <?= $filters['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="condition">
      <option value="">Any Condition</option>
      <?php foreach (['new','good','fair','poor','unusable'] as $c): ?>
        <option value="<?= $c ?>" <?= ($filters['condition']??'')===$c?'selected':'' ?>><?= ucfirst($c) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="product">
      <option value="">Any School Resource</option>
      <?php foreach ($products as $p): ?>
        <option value="<?= $p['id'] ?>" <?= (int)$filters['product_id']===(int)$p['id']?'selected':'' ?>><?= esc($p['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input name="location" value="<?= esc($filters['location']??'') ?>" placeholder="Location">
    <button type="submit" class="btn-f"><i class="ri-filter-3-line"></i> Filter</button>
    <a href="<?= base_url('admin/product-inventory/export-labels') ?>" style="display:inline-flex;align-items:center;gap:6px;padding:9px 14px;border-radius:10px;border:1px solid var(--pir-border);background:var(--pir-card-2);color:var(--pir-text);font-size:14.5px;font-weight:700;text-decoration:none;"><i class="ri-download-2-line"></i> Export CSV</a>
  </form>

  <div class="pir-card">
    <div class="pir-card-hd">
      <h3 class="pir-card-title"><i class="ri-archive-drawer-line" style="color:var(--pir-accent);"></i> Asset List</h3>
    </div>
    <?php if ($rows === []): ?>
      <div style="text-align:center;padding:60px 20px;color:var(--pir-text-sec);">
        <i class="ri-archive-drawer-line" style="font-size:46px;opacity:0.5;display:block;margin-bottom:12px;"></i>
        <p style="font-size:16px;font-weight:700;margin:0;">No tracked assets found</p>
      </div>
    <?php else: ?>
      <!-- Desktop Table View -->
      <div class="pir-scroll">
        <table class="pir-tbl">
          <thead><tr><th>Asset Tag</th><th>School Resource</th><th>Serial / Barcode</th><th>Size / Colour</th><th>Condition</th><th>Location</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><a href="<?= base_url('admin/product-inventory/view/'.$r['id']) ?>" style="color:#0284c7;font-weight:800;text-decoration:none;"><code><?= esc($r['asset_tag']) ?></code></a></td>
              <td style="font-weight:800;"><?= esc($r['product_name'] ?? '—') ?><div style="font-size:13.5px;color:var(--pir-text-sec);font-weight:500;"><?= esc($r['category'] ?? '') ?></div></td>
              <td style="font-size:14px;color:var(--pir-text-sec);"><?= esc($r['serial_no'] ?: '—') ?><?php if(!empty($r['barcode'])): ?><div><?= esc($r['barcode']) ?></div><?php endif; ?></td>
              <td style="font-size:14.5px;color:var(--pir-text-sec);"><?= esc(trim(($r['size']??'').' '.($r['color']??''))) ?: '—' ?></td>
              <td style="font-size:15px;"><?= esc(ucfirst((string)$r['condition'])) ?></td>
              <td style="font-size:14.5px;color:var(--pir-text-sec);"><?= esc($r['location'] ?: '—') ?></td>
              <td><?= view('admin/product_inventory/_statusbadge', ['s'=>$r['status']]) ?></td>
              <td style="text-align:right;"><a class="pir-btn-primary" style="padding:6px 12px;font-size:14px;border-radius:8px;" href="<?= base_url('admin/product-inventory/view/'.$r['id']) ?>">Open</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards View -->
      <div class="pir-mobile-cards">
        <?php foreach ($rows as $r): ?>
          <div class="pir-m-card" onclick="window.location='<?= base_url('admin/product-inventory/view/'.$r['id']) ?>'">
            <div class="pir-m-card-hd">
              <span class="pir-m-tag"><?= esc($r['asset_tag']) ?></span>
              <?= view('admin/product_inventory/_statusbadge', ['s'=>$r['status']]) ?>
            </div>
            <div style="font-weight:800;font-size:16.5px;color:var(--pir-text);margin-bottom:2px;"><?= esc($r['product_name'] ?? '—') ?></div>
            <div style="font-size:14px;color:var(--pir-text-sec);">
              Location: <strong><?= esc($r['location'] ?: '—') ?></strong> &bull; Condition: <strong><?= esc(ucfirst((string)$r['condition'])) ?></strong>
            </div>
            <div class="pir-m-ft">
              <div style="font-size:13.5px;color:var(--pir-text-sec);"><?= esc($r['category'] ?? '') ?></div>
              <a href="<?= base_url('admin/product-inventory/view/'.$r['id']) ?>" style="color:#0284c7;font-weight:800;text-decoration:none;">View Details &rarr;</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Add Asset Form Card -->
  <div class="pir-card">
    <div class="pir-card-hd">
      <h3 class="pir-card-title"><i class="ri-add-circle-line" style="color:var(--pir-accent);"></i> Add an Asset</h3>
    </div>
    <form method="post" action="<?= base_url('admin/product-inventory/add-unit') ?>">
      <?= csrf_field() ?>
      <div class="pir-add-grid">
        <div>
          <label>School Resource *</label>
          <select name="product_id" required>
            <option value="">Choose school resource…</option>
            <?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>"><?= esc($p['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div><label>Asset Tag (blank = auto)</label><input name="asset_tag" maxlength="40"></div>
        <div><label>Serial No.</label><input name="serial_no" maxlength="100"></div>
        <div><label>Barcode</label><input name="barcode" maxlength="100"></div>
        <div><label>Size</label><input name="size" maxlength="40"></div>
        <div><label>Colour</label><input name="color" maxlength="40"></div>
        <div><label>Purchase Date</label><input type="date" name="purchase_date" value="<?= date('Y-m-d') ?>"></div>
        <div><label>Purchase Cost ($)</label><input type="number" step="0.01" name="purchase_cost"></div>
        <div>
          <label>Condition</label>
          <select name="condition">
            <?php foreach (['new','good','fair','poor'] as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div><label>Location</label><input name="location" maxlength="150" placeholder="Store room A"></div>
      </div>
      <div style="padding:0 20px 20px;display:flex;justify-content:flex-end;">
        <button type="submit" class="pir-btn-primary"><i class="ri-add-line"></i> Add Asset</button>
      </div>
    </form>
  </div>
</div>
<?= $this->endSection() ?>
