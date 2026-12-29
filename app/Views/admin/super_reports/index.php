<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:20px;background:#fff;border-radius:16px;border:1px solid #e5e7eb;padding:8px;}
.tab-btn{padding:8px 16px;border-radius:10px;font-size:14px;font-weight:700;border:none;cursor:pointer;font-family:inherit;transition:all .15s;}
.tab-btn.active{background:#111111;color:#fff;}
.tab-btn:not(.active){background:transparent;color:#000;}
.tab-btn:not(.active):hover{background:#f5f6f8;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;overflow:hidden;margin-bottom:18px;}
.card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;display:flex;align-items:center;gap:7px;}
.export-btn{display:inline-flex;align-items:center;gap:4px;padding:7px 12px;border-radius:10px;font-size:13px;font-weight:700;border:none;cursor:pointer;font-family:inherit;}
table{width:100%;border-collapse:collapse;font-size:14px;}
th{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:9px 14px;background:#f6f9fc;border-bottom:1px solid #f1f2f4;text-align:left;white-space:nowrap;}
td{padding:10px 14px;border-bottom:1px solid #f5f6f8;color:#374151;font-weight:500;}
tr:hover td{background:#f6f9fc;}
tr:last-child td{border-bottom:none;}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:#111111;margin:0 0 3px;">Platform Reports</h2>
      <p style="font-size:15px;color:#000;margin:0;">Subscription analytics, tenant status, plan distribution, and usage reporting</p>
    </div>
  </div>

  <!-- Tabs -->
  <div class="tabs">
    <?php
    $tabs = [
      'revenue'    => ['icon'=>'ri-money-dollar-circle-line','label'=>'Revenue'],
      'schools'    => ['icon'=>'ri-building-4-line','label'=>'Schools'],
      'affiliates' => ['icon'=>'ri-community-line','label'=>'Affiliates'],
      'expiry'     => ['icon'=>'ri-time-line','label'=>'Expiring'],
      'renewals'   => ['icon'=>'ri-refresh-line','label'=>'Renewals'],
      'plans'      => ['icon'=>'ri-vip-crown-line','label'=>'Plan Dist.'],
      'usage'      => ['icon'=>'ri-bar-chart-line','label'=>'Usage'],
    ];
    foreach($tabs as $k=>$t):
    ?>
    <a href="<?= base_url('admin/super-reports?tab='.$k) ?>" class="tab-btn <?= $tab===$k?'active':'' ?>">
      <i class="<?= $t['icon'] ?>"></i> <?= $t['label'] ?>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Report section -->
  <div class="ds-card">
    <div class="ds-card-hd">
      <h6 class="card-hd-title"><i class="ri-file-chart-line" style="color:#0369a1;"></i><?= esc($data['title']) ?></h6>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <form method="POST" action="<?= base_url('admin/super-reports/export') ?>" style="display:inline;">
          <?= csrf_field() ?>
          <input type="hidden" name="report" value="<?= esc($tab) ?>">
          <input type="hidden" name="format" value="csv">
          <button type="submit" class="export-btn" style="background:#dcfce7;color:#16a34a;"><i class="ri-file-text-line"></i> CSV</button>
        </form>
        <form method="POST" action="<?= base_url('admin/super-reports/export') ?>" style="display:inline;">
          <?= csrf_field() ?>
          <input type="hidden" name="report" value="<?= esc($tab) ?>">
          <input type="hidden" name="format" value="excel">
          <button type="submit" class="export-btn" style="background:#d1fae5;color:#065f46;"><i class="ri-file-excel-line"></i> Excel</button>
        </form>
        <form method="POST" action="<?= base_url('admin/super-reports/export') ?>" target="_blank" style="display:inline;">
          <?= csrf_field() ?>
          <input type="hidden" name="report" value="<?= esc($tab) ?>">
          <input type="hidden" name="format" value="pdf">
          <button type="submit" class="export-btn" style="background:#fee2e2;color:#b91c1c;"><i class="ri-printer-line"></i> PDF</button>
        </form>
      </div>
    </div>

    <?php if ($tab === 'expiry'): ?>
    <div style="padding:12px 18px;background:#fef3c7;border-bottom:1px solid #f1f2f4;">
      <form method="GET" style="display:flex;align-items:center;gap:10px;">
        <input type="hidden" name="tab" value="expiry">
        <label style="font-size:14px;font-weight:700;color:#000;margin:0;">Show expiring within</label>
        <select name="days" onchange="this.form.submit()" style="padding:6px 12px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:14px;font-family:inherit;">
          <?php foreach([7,14,30,60,90] as $d): ?>
            <option value="<?= $d ?>" <?= ($data['filter_days']??30)==$d?'selected':'' ?>><?= $d ?> days</option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
    <?php endif; ?>

    <?php if (empty($data['rows'])): ?>
      <div style="padding:50px;text-align:center;color:#000;font-size:15px;"><i class="ri-inbox-line" style="font-size:38px;display:block;margin-bottom:8px;opacity:.4;"></i>No data for this report.</div>
    <?php else: ?>
    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr><?php foreach($data['cols'] as $c): ?><th><?= esc($c) ?></th><?php endforeach; ?></tr>
        </thead>
        <tbody>
          <?php foreach($data['rows'] as $row): ?>
          <tr><?php foreach($row as $cell): ?><td><?= esc($cell) ?></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #f1f2f4;">
      <?= count($data['rows']) ?> row<?= count($data['rows'])!=1?'s':'' ?> — generated <?= date('d M Y H:i') ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
