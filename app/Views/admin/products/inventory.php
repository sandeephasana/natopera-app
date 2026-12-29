<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $money = fn($n) => '$' . number_format((float)$n, 0); ?>
<style>
:root {
  --inv-bg: var(--bg-primary, #f5f6f8);
  --inv-card: var(--bg-card, #fff);
  --inv-card-2: var(--bg-card-2, #f8fafc);
  --inv-text: var(--text-primary, #111111);
  --inv-text-sec: var(--text-secondary, #000);
  --inv-border: var(--border-color, #e5e7eb);
  --inv-accent: var(--accent, #0ea5e9);
}
.inv-wrap { font-family: inherit; background: var(--inv-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--inv-text); }
.inv-wrap * { box-sizing: border-box; }

/* Header */
.inv-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; }
.inv-header h1 { font-size: 28px; font-weight: 900; color: var(--inv-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 10px; }
.inv-header p { font-size: 15.5px; color: var(--inv-text-sec); margin: 0; font-weight: 500; }

.inv-btn-secondary { display: inline-flex; align-items: center; gap: 8px; background: var(--inv-card); color: var(--inv-text); border: 1.5px solid var(--inv-border); border-radius: 12px; padding: 11px 18px; font-size: 15.5px; font-weight: 700; cursor: pointer; text-decoration: none; transition: 0.2s; box-shadow: 0 2px 8px rgba(0,0,0,0.02); font-family: inherit; }
.inv-btn-secondary:hover { border-color: var(--inv-accent); color: var(--inv-accent); transform: translateY(-1px); }

/* KPI Cards */
.inv-kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 16px; margin-bottom: 24px; }
@media(max-width: 1050px) { .inv-kpis { grid-template-columns: repeat(3, 1fr); } }
@media(max-width: 640px) { .inv-kpis { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; margin-bottom: 16px !important; } }

.inv-kpi { background: var(--inv-card); border-radius: 18px; border: 1px solid var(--inv-border); padding: 18px 20px; box-shadow: 0 4px 14px rgba(0,0,0,0.02); transition: transform 0.2s, box-shadow 0.2s; display: flex; align-items: center; gap: 14px; }
.inv-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.06); }
.inv-kpi-ic { width: 44px; height: 44px; border-radius: 13px; display: grid; place-items: center; font-size: 22px; flex: 0 0 auto; background: rgba(14, 165, 233,0.1); color: var(--inv-accent); }
.inv-kpi-val { font-size: 26px; font-weight: 900; line-height: 1.1; color: var(--inv-text); }
.inv-kpi-lbl { font-size: 13px; font-weight: 800; color: var(--inv-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 3px; }

/* Cards & Tables */
.inv-card { background: var(--inv-card); border-radius: 20px; border: 1px solid var(--inv-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 24px; }
.inv-card-hd { padding: 18px 22px; border-bottom: 1px solid var(--inv-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; background: var(--inv-card); }
.inv-card-title { font-size: 18px; font-weight: 900; color: var(--inv-text); margin: 0; display: flex; align-items: center; gap: 8px; }

.inv-scroll { overflow-x: auto; }
.inv-tbl { width: 100%; border-collapse: collapse; min-width: 700px; }
.inv-tbl th { font-size: 13px; font-weight: 800; color: var(--inv-text-sec); text-transform: uppercase; letter-spacing: 0.6px; padding: 14px 20px; border-bottom: 1px solid var(--inv-border); text-align: left; background: var(--inv-card-2); white-space: nowrap; }
.inv-tbl td { padding: 14px 20px; border-bottom: 1px solid var(--inv-border); font-size: 15.5px; color: var(--inv-text); vertical-align: middle; }
.inv-tbl tr:hover td { background: var(--bg-hover, #fcfbfe); }

/* Badges */
.inv-pill { border-radius: 20px; padding: 4px 12px; font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.3px; display: inline-block; }
.s-ok { background: #d1fae5; color: #065f46; }
.s-low { background: #fef3c7; color: #92400e; }
.s-out { background: #fee2e2; color: #991b1b; }
.s-untracked { background: #f1f5f9; color: #000; }

/* Grid Layout for Bottom Section */
.inv-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
@media(max-width: 900px) { .inv-grid { grid-template-columns: 1fr; } }

.inv-row { display: flex; align-items: center; gap: 12px; padding: 14px 20px; border-bottom: 1px solid var(--inv-border); font-size: 15.5px; color: var(--inv-text); }
.inv-row:last-child { border-bottom: none; }

@media(min-width: 641px) {
  .inv-mobile-cards { display: none !important; }
}

@media(max-width: 640px) {
  .inv-wrap { padding: 12px 12px 60px; }
  .inv-header { margin-bottom: 14px; gap: 8px; }
  .inv-header h1 { font-size: 24px; margin-bottom: 2px; }
  .inv-header p { font-size: 14px; }

  .inv-kpi { padding: 10px 12px !important; gap: 8px !important; border-radius: 14px !important; }
  .inv-kpi-ic { width: 34px !important; height: 34px !important; font-size: 18px !important; border-radius: 10px !important; }
  .inv-kpi-val { font-size: 19px !important; }
  .inv-kpi-lbl { font-size: 11.5px !important; margin-top: 1px !important; }

  .inv-scroll { display: none !important; }
  .inv-mobile-cards { display: flex; flex-direction: column; gap: 10px; padding: 12px; }
  .inv-m-card { background: var(--inv-card); border: 1px solid var(--inv-border); border-radius: 16px; padding: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
  .inv-m-card-hd { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
  .inv-m-title { font-size: 16.5px; font-weight: 800; color: var(--inv-text); }
  .inv-m-ft { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--inv-border); font-size: 14px; }
}
</style>

<div class="inv-wrap">
  <div class="inv-header">
    <div>
      <h1>Inventory Management<?= help_button('admin.products.inventory') ?></h1>
      <p>Stock health, low-stock alerts, rentals out and school resource usage.</p>
    </div>
    <a href="<?= base_url('admin/products') ?>" class="inv-btn-secondary">
      <i class="ri-shopping-bag-3-line"></i> Catalogue
    </a>
  </div>

  <!-- KPI Cards -->
  <div class="inv-kpis">
    <div class="inv-kpi">
      <div class="inv-kpi-ic" style="background:rgba(2,132,199,0.1);color:#0284c7;"><i class="ri-shopping-bag-3-line"></i></div>
      <div>
        <div class="inv-kpi-val" style="color:#0284c7;"><?= (int)$invStats['total'] ?></div>
        <div class="inv-kpi-lbl">School Resources</div>
      </div>
    </div>
    <div class="inv-kpi">
      <div class="inv-kpi-ic" style="background:rgba(14, 165, 233,0.1);color:var(--inv-accent);"><i class="ri-archive-drawer-line"></i></div>
      <div>
        <div class="inv-kpi-val" style="color:var(--inv-accent);"><?= (int)$invStats['stock'] ?></div>
        <div class="inv-kpi-lbl">Stock Units</div>
      </div>
    </div>
    <div class="inv-kpi">
      <div class="inv-kpi-ic" style="background:rgba(245,158,11,0.1);color:#f59e0b;"><i class="ri-alarm-warning-line"></i></div>
      <div>
        <div class="inv-kpi-val" style="color:<?= $lowCount>0?'#d97706':'var(--inv-text)' ?>;"><?= (int)$lowCount ?></div>
        <div class="inv-kpi-lbl">Low Stock</div>
      </div>
    </div>
    <div class="inv-kpi">
      <div class="inv-kpi-ic" style="background:rgba(220,38,38,0.1);color:#dc2626;"><i class="ri-error-warning-line"></i></div>
      <div>
        <div class="inv-kpi-val" style="color:<?= $outCount>0?'#dc2626':'var(--inv-text)' ?>;"><?= (int)$outCount ?></div>
        <div class="inv-kpi-lbl">Out of Stock</div>
      </div>
    </div>
    <div class="inv-kpi">
      <div class="inv-kpi-ic" style="background:rgba(16,185,129,0.1);color:#10b981;"><i class="ri-money-dollar-circle-line"></i></div>
      <div>
        <div class="inv-kpi-val" style="color:#10b981;"><?= $money($invValue) ?></div>
        <div class="inv-kpi-lbl">Inventory Value</div>
      </div>
    </div>
  </div>

  <!-- Low Stock Alert Banner -->
  <?php $alerts = array_values(array_filter($products, fn($p)=>in_array($p['stock_state'],['low','out'],true))); ?>
  <?php if(!empty($alerts)): ?>
  <div class="inv-card" style="border-color:#fde68a;">
    <div class="inv-card-hd" style="background:#fffbeb;color:#92400e;">
      <h3 class="inv-card-title" style="color:#92400e;"><i class="ri-alarm-warning-line"></i> Low Stock Alerts (<?= count($alerts) ?>)</h3>
      <span style="font-size:14px;font-weight:600;">threshold &le; <?= (int)$threshold ?></span>
    </div>
    <div class="inv-scroll">
      <table class="inv-tbl">
        <thead><tr><th>School Resource</th><th>Category</th><th>Stock</th><th>Out (Rental)</th><th>Available</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach($alerts as $p): ?>
          <tr>
            <td style="font-weight:800;"><?= esc($p['name']) ?><?= !empty($p['sku'])?' <span style="font-size:13.5px;color:var(--inv-text-sec); font-weight:500;">&bull; '.esc($p['sku']).'</span>':'' ?></td>
            <td style="color:var(--inv-text-sec);font-size:14.5px;"><?= esc($p['category'] ?: '—') ?></td>
            <td><?= (int)$p['quantity'] ?></td>
            <td><?= (int)$p['out_qty'] ?></td>
            <td style="font-weight:900;color:<?= $p['available']<=0?'#dc2626':'#d97706' ?>;"><?= (int)$p['available'] ?></td>
            <td><span class="inv-pill s-<?= $p['stock_state'] ?>"><?= $p['stock_state']==='out'?'Out':'Low' ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- Full Stock Table -->
  <div class="inv-card">
    <div class="inv-card-hd">
      <h3 class="inv-card-title"><i class="ri-archive-2-line" style="color:var(--inv-accent);"></i> Stock Levels</h3>
    </div>
    
    <!-- Desktop Table View -->
    <div class="inv-scroll">
      <table class="inv-tbl">
        <thead><tr><th>School Resource</th><th>Kind</th><th>Stock</th><th>Out</th><th>Available</th><th>Unit Price</th><th>Status</th></tr></thead>
        <tbody>
          <?php if(empty($products)): ?><tr><td colspan="7" style="text-align:center;padding:40px 20px;color:var(--inv-text-sec);">No school resources yet.</td></tr>
          <?php else: foreach($products as $p): ?>
          <tr>
            <td style="font-weight:800;"><?= esc($p['name']) ?></td>
            <td style="text-transform:capitalize;color:var(--inv-text-sec);font-size:14.5px;"><?= esc($p['kind']) ?></td>
            <td><?= (int)$p['quantity'] ?></td>
            <td><?= (int)$p['out_qty'] ?></td>
            <td style="font-weight:800;"><?= $p['stock_state']==='untracked' ? '∞' : (int)$p['available'] ?></td>
            <td style="font-weight:900;color:var(--inv-text);"><?= $money($p['price']) ?></td>
            <td><span class="inv-pill s-<?= $p['stock_state'] ?>"><?= ['ok'=>'In Stock','low'=>'Low','out'=>'Out','untracked'=>'Digital/∞'][$p['stock_state']] ?></span></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Mobile Cards View -->
    <div class="inv-mobile-cards">
      <?php foreach ($products as $p): ?>
        <div class="inv-m-card">
          <div class="inv-m-card-hd">
            <div class="inv-m-title"><?= esc($p['name']) ?></div>
            <span class="inv-pill s-<?= $p['stock_state'] ?>"><?= ['ok'=>'In Stock','low'=>'Low','out'=>'Out','untracked'=>'Digital/∞'][$p['stock_state']] ?></span>
          </div>
          <div style="font-size:14px;color:var(--inv-text-sec);margin-bottom:4px;">
            Kind: <strong style="text-transform:capitalize;"><?= esc($p['kind']) ?></strong> &bull; Unit Price: <strong><?= $money($p['price']) ?></strong>
          </div>
          <div class="inv-m-ft">
            <div>Stock: <strong><?= (int)$p['quantity'] ?></strong></div>
            <div>Available: <strong><?= $p['stock_state']==='untracked' ? '∞' : (int)$p['available'] ?></strong></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="inv-grid">
    <!-- Rental Tracking Card -->
    <div class="inv-card">
      <div class="inv-card-hd">
        <h3 class="inv-card-title"><i class="ri-t-shirt-line" style="color:#d97706;"></i> Rental Tracking</h3>
        <a href="<?= base_url('admin/products/reports') ?>" style="font-size:14.5px;font-weight:800;color:var(--inv-accent);text-decoration:none;">Reports &rarr;</a>
      </div>
      <div style="display:flex;gap:8px;padding:14px 20px;flex-wrap:wrap;border-bottom:1px solid var(--inv-border);">
        <span class="inv-pill" style="background:#e0f2fe;color:#0369a1;"><?= (int)$aStats['active_rentals'] ?> Active</span>
        <span class="inv-pill" style="background:#fee2e2;color:#991b1b;"><?= (int)$aStats['overdue'] ?> Overdue</span>
        <span class="inv-pill" style="background:#d1fae5;color:#065f46;"><?= (int)$aStats['returned'] ?> Returned</span>
      </div>
      <?php if(empty($overdue)): ?>
        <div style="text-align:center;padding:30px 20px;color:var(--inv-text-sec);font-size:15px;">No overdue rentals. 🎉</div>
      <?php else: foreach($overdue as $o): ?>
        <div class="inv-row">
          <i class="ri-alarm-warning-line" style="color:#dc2626;font-size:20px;"></i>
          <div style="flex:1;min-width:0;">
            <div style="font-weight:800;"><?= esc($o['product_name'] ?: 'Product') ?></div>
            <div style="font-size:13.5px;color:var(--inv-text-sec);"><?= esc($o['student_name'] ?: '') ?> &bull; <?= (int)$o['days_late'] ?>d late</div>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <!-- Usage History Card -->
    <div class="inv-card">
      <div class="inv-card-hd">
        <h3 class="inv-card-title"><i class="ri-history-line" style="color:#0284c7;"></i> Recent Usage</h3>
      </div>
      <?php if(empty($ledger)): ?>
        <div style="text-align:center;padding:30px 20px;color:var(--inv-text-sec);font-size:15px;">No school resource activity yet.</div>
      <?php else: foreach($ledger as $l): $isR=$l['kind']==='rental'; ?>
        <div class="inv-row">
          <span style="width:34px;height:34px;border-radius:10px;background:<?= $isR?'#fef3c7;color:#d97706':'#e0f2fe;color:#0369a1' ?>;display:grid;place-items:center;font-size:18px;flex:0 0 auto;">
            <i class="ri-<?= $isR?'t-shirt-line':'shopping-bag-3-line' ?>"></i>
          </span>
          <div style="flex:1;min-width:0;">
            <div style="font-weight:800;"><?= esc($l['product_name'] ?: 'Product') ?> <span style="font-size:13.5px;color:var(--inv-text-sec);font-weight:600;">&times;<?= (int)$l['quantity'] ?></span></div>
            <div style="font-size:13.5px;color:var(--inv-text-sec);"><?= esc($l['student_name'] ?: '') ?> &bull; <?= $isR?'Rental':'Sale' ?> &bull; <?= !empty($l['issue_date'])?date('d M',strtotime($l['issue_date'])):'' ?></div>
          </div>
          <span class="inv-pill" style="background:var(--inv-card-2);color:var(--inv-text-sec);border:1px solid var(--inv-border);"><?= esc(ucfirst($l['disp_status'] ?? $l['status'])) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
