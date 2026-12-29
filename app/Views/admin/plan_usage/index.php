<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
  $sub  = $usage['subscription'];
  $stat = $sub['status'];
  $accent = ['active'=>'#10b981','expiring'=>'#f59e0b','expired'=>'#ef4444','none'=>'#3b82f6'][$stat] ?? '#3b82f6';
  $heroGrad = $stat==='expired'
    ? 'linear-gradient(135deg,#7f1d1d 0%,#b91c1c 60%,#dc2626 100%)'
    : 'linear-gradient(135deg,#1b5069 0%,#0369a1 55%,#0284c7 100%)';
  $heroShadow = $stat==='expired'
    ? '0 20px 60px rgba(185,28,28,.35)'
    : '0 20px 60px rgba(12, 74, 110,.38)';

  $metricIcons = [
    'students'  => ['icon'=>'ri-user-heart-line',   'color'=>'#0ea5e9','bg'=>'rgba(14, 165, 233,.15)'],
    'teachers'  => ['icon'=>'ri-user-star-line',    'color'=>'#0284c7','bg'=>'rgba(2,132,199,.15)'],
    'classes'   => ['icon'=>'ri-presentation-line', 'color'=>'#059669','bg'=>'rgba(5,150,105,.15)'],
    'locations' => ['icon'=>'ri-map-pin-line',       'color'=>'#d97706','bg'=>'rgba(217,119,6,.15)'],
    'storage'   => ['icon'=>'ri-hard-drive-2-line', 'color'=>'#475569','bg'=>'rgba(71, 85, 105,.15)'],
  ];
  $featIcons = [
    'events'          => ['ic'=>'ri-star-smile-line',  'col'=>'#0ea5e9','bg'=>'rgba(14, 165, 233,.12)'],
    'rental'          => ['ic'=>'ri-door-open-line',    'col'=>'#0284c7','bg'=>'rgba(2,132,199,.12)'],
    'online_payments' => ['ic'=>'ri-bank-card-line',    'col'=>'#059669','bg'=>'rgba(5,150,105,.12)'],
    'announcements'   => ['ic'=>'ri-megaphone-line',    'col'=>'#d97706','bg'=>'rgba(217,119,6,.12)'],
    'reports'         => ['ic'=>'ri-line-chart-line',   'col'=>'#3b82f6','bg'=>'rgba(59, 130, 246,.12)'],
    'affiliates'      => ['ic'=>'ri-share-circle-line', 'col'=>'#475569','bg'=>'rgba(71, 85, 105,.12)'],
  ];
  $barColor = fn($p) => $p>=100 ? '#ef4444' : ($p>=80 ? '#f59e0b' : '#0ea5e9');
  $st = $usage['storage'];
  $metrics = [
    ['key'=>'students', 'label'=>'Students', 'd'=>$usage['students']],
    ['key'=>'teachers', 'label'=>'Teachers', 'd'=>$usage['teachers']],
    ['key'=>'classes',  'label'=>'Classes',  'd'=>$usage['classes']],
    ['key'=>'locations','label'=>'Locations','d'=>$usage['locations']],
  ];
?>
<style>
.pu{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary,#f5f6f8);min-height:100vh;padding:24px 26px 80px;color:var(--text-body,#374151);}
.pu *{box-sizing:border-box;}
.pu-hd{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:22px;}
.pu-hd h1{font-size:24px;font-weight:900;margin:0;color:var(--text-primary,#111111);letter-spacing:-.3px;}
.pu-hd p{font-size:14.5px;color:var(--text-secondary,#000);margin:4px 0 0;}
.pu-btn{display:inline-flex;align-items:center;gap:8px;border:none;border-radius:12px;padding:11px 22px;font-size:15.5px;font-weight:800;cursor:pointer;text-decoration:none;font-family:inherit;transition:.15s;}
.pu-btn-primary{background:var(--accent-grad);color:#fff;box-shadow:0 6px 18px rgba(17,17,17,.28);}
.pu-btn-primary:hover{transform:translateY(-1px);box-shadow:0 10px 26px rgba(17,17,17,.38);color:#fff;}
.pu-btn-white{background:#fff;color:#0369a1;box-shadow:0 4px 14px rgba(0,0,0,.12);}
.pu-btn-white:hover{transform:translateY(-1px);color:#0369a1;}
.pu-flash{border-radius:13px;padding:13px 17px;margin-bottom:16px;font-size:15px;font-weight:600;display:flex;align-items:center;gap:9px;}
.pu-flash.ok{background:var(--bg-success,#d1fae5);border:1px solid #86efac;color:var(--text-success,#065f46);}
.pu-flash.err{background:var(--bg-danger,#fee2e2);border:1px solid #fca5a5;color:var(--text-danger,#b91c1c);}

/* Hero */
.pu-hero{position:relative;border-radius:24px;padding:30px 32px;margin-bottom:22px;color:#fff;overflow:hidden;}
.pu-hero-bg{position:absolute;inset:0;background:<?= $heroGrad ?>;z-index:0;}
.pu-hero-blob1{position:absolute;right:-70px;top:-70px;width:280px;height:280px;border-radius:50%;background:rgba(255,255,255,.07);z-index:1;}
.pu-hero-blob2{position:absolute;right:80px;bottom:-100px;width:240px;height:240px;border-radius:50%;background:rgba(255,255,255,.05);z-index:1;}
.pu-hero-inner{position:relative;z-index:2;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:24px;}
.pu-hero-left .sub-lbl{font-size:13px;font-weight:800;letter-spacing:1.6px;text-transform:uppercase;color:rgba(255,255,255,.65);margin-bottom:6px;}
.pu-hero-plan{display:flex;align-items:center;gap:12px;margin-bottom:16px;}
.pu-hero-plan-name{font-size:34px;font-weight:900;letter-spacing:-.5px;line-height:1;}
.pu-status-pill{font-size:13px;font-weight:800;padding:5px 14px;border-radius:30px;background:rgba(255,255,255,.18);backdrop-filter:blur(6px);border:1px solid rgba(255,255,255,.28);display:inline-flex;align-items:center;gap:6px;text-transform:capitalize;}
.pu-hero-meta{display:flex;gap:32px;flex-wrap:wrap;}
.pu-meta-item .ml{font-size:12.5px;color:rgba(255,255,255,.6);font-weight:700;text-transform:uppercase;letter-spacing:.7px;}
.pu-meta-item .mv{font-size:20px;font-weight:800;margin-top:3px;}
.pu-hero-right{display:flex;flex-direction:column;gap:10px;align-items:flex-end;}
.pu-hero-warn{font-size:13.5px;color:rgba(255,255,255,.85);font-weight:600;display:flex;align-items:center;gap:6px;}

/* Metric cards */
.pu-metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:22px;}
.pu-mc{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:18px;padding:18px 20px;box-shadow:var(--shadow-card,0 2px 12px rgba(17, 24, 39,.05));transition:.15s;}
.pu-mc:hover{transform:translateY(-2px);box-shadow:0 8px 26px rgba(70, 132, 160,.1);}
.pu-mc-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;}
.pu-mc-ic{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;font-size:21px;flex:0 0 auto;}
.pu-mc-lbl{font-size:13px;font-weight:800;color:var(--text-secondary,#000);text-transform:uppercase;letter-spacing:.7px;}
.pu-mc-count{font-size:30px;font-weight:900;letter-spacing:-.5px;color:var(--text-primary,#111111);line-height:1;margin-bottom:2px;}
.pu-mc-max{font-size:17px;font-weight:700;color:var(--text-secondary,#000);}
.pu-bar-wrap{height:8px;border-radius:6px;background:var(--bg-card-2,#f5f6f8);overflow:hidden;margin:13px 0 9px;}
.pu-bar{display:block;height:100%;border-radius:6px;transition:width .6s ease;}
.pu-bar-lbl{font-size:13.5px;font-weight:600;color:var(--text-secondary,#000);}
.pu-bar-lbl.warn{color:#d97706;}.pu-bar-lbl.full{color:#dc2626;font-weight:800;}.pu-bar-lbl.unlim{color:#059669;}
.pu-storage-sub{font-size:13px;color:var(--text-secondary,#000);margin-top:5px;}

/* Lower panels */
.pu-lower{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
@media(max-width:820px){.pu-lower{grid-template-columns:1fr;}}
.pu-panel{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:20px;overflow:hidden;box-shadow:var(--shadow-card,0 2px 12px rgba(17, 24, 39,.05));}
.pu-panel-hd{padding:16px 20px;border-bottom:1px solid var(--border-color,#e5e7eb);display:flex;align-items:center;gap:10px;}
.pu-panel-hd-ic{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;font-size:16px;background:var(--accent-light,#e0f2fe);color:var(--accent,#0ea5e9);flex:0 0 auto;}
.pu-panel-hd-text{font-size:16px;font-weight:800;color:var(--text-primary,#111111);}
.pu-panel-bd{padding:4px 20px 16px;}

/* Feature cards */
.pu-feat-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;padding:14px 16px 16px;}
@media(max-width:700px){.pu-feat-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:420px){.pu-feat-grid{grid-template-columns:1fr;}}
.pu-fc{border-radius:14px;padding:14px 14px 12px;display:flex;flex-direction:column;gap:6px;transition:.15s;border:1.5px solid transparent;text-decoration:none;}
.pu-fc.on{background:var(--bg-card,#fff);border-color:var(--border-color,#e5e7eb);box-shadow:0 2px 10px rgba(17, 24, 39,.07);cursor:pointer;}
.pu-fc.on:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(70, 132, 160,.13);border-color:var(--accent-light2,#7dd3fc);}
.pu-fc.off{background:#f8f9fb;border-color:#e5e7eb;cursor:default;opacity:.75;}
.pu-fc-ic-wrap{position:relative;width:38px;height:38px;margin-bottom:2px;}
.pu-fc-ic{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;font-size:19px;flex:0 0 auto;}
.pu-fc-lock{position:absolute;bottom:-4px;right:-4px;width:18px;height:18px;background:#000;border-radius:50%;display:grid;place-items:center;font-size:11px;color:#fff;border:2px solid #f8f9fb;}
.pu-fc-name{font-size:14px;font-weight:800;color:var(--text-primary,#111111);line-height:1.2;}
.pu-fc.off .pu-fc-name{color:#94a3b8;}
.pu-fc-desc{font-size:12.5px;color:var(--text-secondary,#000);line-height:1.4;flex:1;}
.pu-fc.off .pu-fc-desc{color:#b0b7c3;}
.pu-fc-cta{font-size:12.5px;font-weight:800;display:inline-flex;align-items:center;gap:4px;margin-top:2px;}
.pu-fc.on .pu-fc-cta{color:inherit;}
.pu-fc.off .pu-fc-cta{color:#0369a1;}

/* Detail rows */
.pu-detail-row{display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border-color,#e5e7eb);}
.pu-detail-row:last-of-type{border-bottom:none;}
.pu-detail-label{font-size:14.5px;color:var(--text-secondary,#000);font-weight:600;}
.pu-detail-val{font-size:15.5px;font-weight:800;color:var(--text-primary,#111111);}
.pu-detail-cta{padding-top:16px;}

@media(max-width:600px){
  .pu{padding:16px 14px 60px;}
  .pu-hero{padding:22px 18px;}
  .pu-hero-plan-name{font-size:26px;}
  .pu-hero-right{align-items:flex-start;margin-top:4px;}
  .pu-hero-inner{gap:16px;}
  
  /* Compact metrics */
  .pu-metrics{grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:16px;}
  .pu-mc{padding:14px 14px; border-radius:14px;}
  .pu-mc-ic{width:34px; height:34px; font-size:18px; border-radius:10px;}
  .pu-mc-count{font-size:24px; margin-top:6px;}
  .pu-mc-max{font-size:14px;}
  .pu-mc:last-child{grid-column: 1 / -1;} /* Storage spans both columns */
  
  /* Compact features */
  .pu-feat-grid{grid-template-columns: 1fr 1fr !important; gap:8px; padding:12px 14px 14px;}
  .pu-fc{padding:10px; border-radius:12px; gap:4px;}
  .pu-fc-ic-wrap, .pu-fc-ic{width:32px; height:32px;}
  .pu-fc-ic{font-size:17px; border-radius:9px;}
  .pu-fc-name{font-size:13px;}
  .pu-fc-desc{display:none;} /* Hide description on small mobile to save space */
  .pu-fc-cta{font-size:12px; margin-top:0;}
  
  /* Lower panels */
  .pu-lower{gap:12px;}
  .pu-panel{border-radius:16px;}
  .pu-panel-hd{padding:12px 14px;}
  .pu-panel-hd-text{font-size:15px;}
  .pu-panel-bd{padding:4px 14px 12px;}
}
</style>

<div class="pu">

  <div class="pu-hd">
    <div>
      <h1>Plan &amp; Subscription</h1>
      <p>Manage your subscription, monitor usage limits and feature access</p>
    </div>
    <a href="<?= base_url('admin/plan-usage/plans') ?>" class="pu-btn pu-btn-primary">
      <i class="ri-vip-crown-2-line"></i> <?= $stat==='expired' ? 'Renew Now' : 'Upgrade Plan' ?>
    </a>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="pu-flash ok"><i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="pu-flash err"><i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?></div>
  <?php endif; ?>

  <!-- Hero banner -->
  <div class="pu-hero" style="box-shadow:<?= $heroShadow ?>;">
    <div class="pu-hero-bg"></div>
    <div class="pu-hero-blob1"></div>
    <div class="pu-hero-blob2"></div>
    <div class="pu-hero-inner">
      <div class="pu-hero-left">
        <div class="sub-lbl"><?= esc(ucfirst($usage['audience'] ?? 'school')) ?> Subscription</div>
        <div class="pu-hero-plan">
          <div class="pu-hero-plan-name"><?= esc($usage['plan_name']) ?></div>
          <span class="pu-status-pill">
            <i class="ri-<?= $stat==='active'?'checkbox-circle-line':($stat==='expiring'?'time-line':($stat==='expired'?'close-circle-line':'flag-line')) ?>"></i>
            <?= $stat==='none' ? 'No Expiry' : ucfirst($stat) ?>
          </span>
        </div>
        <div class="pu-hero-meta">
          <div class="pu-meta-item"><div class="ml">Status</div><div class="mv"><?= esc($sub['label']) ?></div></div>
          <div class="pu-meta-item"><div class="ml">Renews / Expires</div><div class="mv"><?= $sub['expires_at'] ? date('M d, Y', strtotime($sub['expires_at'])) : '—' ?></div></div>
          <div class="pu-meta-item"><div class="ml">Days Remaining</div><div class="mv"><?= $sub['days_left'] === null ? '∞' : max(0,(int)$sub['days_left']) ?></div></div>
        </div>
      </div>
      <div class="pu-hero-right">
        <a href="<?= base_url('admin/plan-usage/plans') ?>" class="pu-btn pu-btn-white">
          <i class="ri-rocket-2-line"></i> <?= $stat==='expired' ? 'Reactivate Plan' : 'Change / Upgrade' ?>
        </a>
        <?php if ($stat==='expired'): ?>
          <div class="pu-hero-warn"><i class="ri-lock-line"></i> Access locked — renew to restore</div>
        <?php elseif ($stat==='expiring'): ?>
          <div class="pu-hero-warn"><i class="ri-alarm-warning-line"></i> Renew soon to avoid interruption</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Metric cards -->
  <div class="pu-metrics">
    <?php foreach ($metrics as $m):
      $d   = $m['d'];
      $mi  = $metricIcons[$m['key']] ?? ['icon'=>'ri-bar-chart-line','color'=>'#0ea5e9','bg'=>'rgba(14, 165, 233,.15)'];
      $unl = !empty($d['unlimited']);
      $pct = $unl ? 100 : (int)$d['pct'];
      $rem = $unl ? null : (int)($d['remaining'] ?? max(0,(int)$d['max']-(int)$d['current']));
      $barCol = $unl ? 'linear-gradient(90deg,#10b981,#34d399)' : $barColor($pct);
    ?>
    <div class="pu-mc">
      <div class="pu-mc-top">
        <span class="pu-mc-lbl"><?= $m['label'] ?></span>
        <div class="pu-mc-ic" style="background:<?= $mi['bg'] ?>;color:<?= $mi['color'] ?>;"><i class="<?= $mi['icon'] ?>"></i></div>
      </div>
      <div class="pu-mc-count"><?= (int)$d['current'] ?> <span class="pu-mc-max">/ <?= $unl ? '∞' : (int)$d['max'] ?></span></div>
      <div class="pu-bar-wrap"><span class="pu-bar" style="width:<?= $unl?100:min(100,$pct) ?>%;background:<?= $barCol ?>;"></span></div>
      <div class="pu-bar-lbl <?= $unl?'unlim':($pct>=100?'full':($pct>=80?'warn':'')) ?>">
        <?= $unl ? 'Unlimited' : ($pct>=100 ? 'Limit reached — upgrade to add more' : $rem.' remaining') ?>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- Storage -->
    <?php
      $mi  = $metricIcons['storage'];
      $unl = !empty($st['unlimited']);
      $pct = $unl ? 100 : (int)$st['pct'];
      $barCol = $unl ? 'linear-gradient(90deg,#10b981,#34d399)' : $barColor($pct);
    ?>
    <div class="pu-mc">
      <div class="pu-mc-top">
        <span class="pu-mc-lbl">Storage</span>
        <div class="pu-mc-ic" style="background:<?= $mi['bg'] ?>;color:<?= $mi['color'] ?>;"><i class="<?= $mi['icon'] ?>"></i></div>
      </div>
      <div class="pu-mc-count"><?= rtrim(rtrim(number_format($st['current'],1),'0'),'.') ?> <span class="pu-mc-max">MB<?= $unl ? '' : ' / '.(int)$st['max'] ?></span></div>
      <div class="pu-bar-wrap"><span class="pu-bar" style="width:<?= $unl?100:min(100,$pct) ?>%;background:<?= $barCol ?>;"></span></div>
      <div class="pu-bar-lbl <?= $unl?'unlim':($pct>=80?'warn':'') ?>"><?= $unl ? 'Unlimited storage' : esc($st['label']) ?></div>
      <?php if (!$unl): ?><div class="pu-storage-sub"><?= number_format($st['current'],1).' / '.(int)$st['max'].' MB used' ?></div><?php endif; ?>
    </div>
  </div>

  <!-- Feature Access + Subscription Details -->
  <div class="pu-lower">

    <div class="pu-panel">
      <div class="pu-panel-hd">
        <div class="pu-panel-hd-ic"><i class="ri-apps-2-line"></i></div>
        <span class="pu-panel-hd-text">Your Features</span>
      </div>
      <?php
        $featMeta = [
          'events'          => ['route'=>'admin/school-events',     'desc'=>'Manage recitals, performances & student events',   'ic'=>'ri-star-smile-line',  'col'=>'#0ea5e9','bg'=>'rgba(14, 165, 233,.12)'],
          'rental'          => ['route'=>'admin/rental-schedules',  'desc'=>'Studio booking, slots & rental scheduling',        'ic'=>'ri-door-open-line',   'col'=>'#0284c7','bg'=>'rgba(2,132,199,.12)'],
          'online_payments' => ['route'=>'admin/payment-gateways',  'desc'=>'Accept student fees online via PayPal & more',     'ic'=>'ri-bank-card-line',   'col'=>'#059669','bg'=>'rgba(5,150,105,.12)'],
          'announcements'   => ['route'=>'admin/announcements',     'desc'=>'Broadcast messages to students & parents',         'ic'=>'ri-megaphone-line',   'col'=>'#d97706','bg'=>'rgba(217,119,6,.12)'],
          'reports'         => ['route'=>'admin/reports-advanced',  'desc'=>'Attendance, revenue & performance analytics',      'ic'=>'ri-line-chart-line',  'col'=>'#3b82f6','bg'=>'rgba(59, 130, 246,.12)'],
          'affiliates'      => ['route'=>'admin/affiliates',        'desc'=>'Manage branch affiliates & partnerships',          'ic'=>'ri-share-circle-line','col'=>'#475569','bg'=>'rgba(71, 85, 105,.12)'],
        ];
      ?>
      <div class="pu-feat-grid">
        <?php foreach ($featureKeys as $key => $label):
          $on   = \App\Libraries\PlanLimitService::isOn($features, $key);
          $meta = $featMeta[$key] ?? ['route'=>'admin/plan-usage','desc'=>'','ic'=>'ri-puzzle-line','col'=>'#0ea5e9','bg'=>'rgba(14, 165, 233,.12)'];
        ?>
        <?php if ($on): ?>
          <a href="<?= base_url($meta['route']) ?>" class="pu-fc on">
            <div class="pu-fc-ic-wrap">
              <div class="pu-fc-ic" style="background:<?= $meta['bg'] ?>;color:<?= $meta['col'] ?>;"><i class="<?= $meta['ic'] ?>"></i></div>
            </div>
            <div class="pu-fc-name"><?= esc($label) ?></div>
            <div class="pu-fc-desc"><?= esc($meta['desc']) ?></div>
            <div class="pu-fc-cta" style="color:<?= $meta['col'] ?>;"><i class="ri-arrow-right-line"></i> Open</div>
          </a>
        <?php else: ?>
          <div class="pu-fc off">
            <div class="pu-fc-ic-wrap">
              <div class="pu-fc-ic" style="background:#f3f4f6;color:#9ca3af;"><i class="<?= $meta['ic'] ?>"></i></div>
              <div class="pu-fc-lock"><i class="ri-lock-line"></i></div>
            </div>
            <div class="pu-fc-name"><?= esc($label) ?></div>
            <div class="pu-fc-desc"><?= esc($meta['desc']) ?></div>
            <a href="<?= base_url('admin/plan-usage/plans') ?>" class="pu-fc-cta"><i class="ri-vip-crown-line"></i> Upgrade to unlock</a>
          </div>
        <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="pu-panel">
      <div class="pu-panel-hd">
        <div class="pu-panel-hd-ic"><i class="ri-bill-line"></i></div>
        <span class="pu-panel-hd-text">Subscription Details</span>
      </div>
      <div class="pu-panel-bd">
        <div class="pu-detail-row">
          <span class="pu-detail-label">Current plan</span>
          <span class="pu-detail-val"><?= esc($usage['plan_name']) ?></span>
        </div>
        <div class="pu-detail-row">
          <span class="pu-detail-label">Audience</span>
          <span class="pu-detail-val" style="text-transform:capitalize;"><?= esc($usage['audience'] ?? '—') ?></span>
        </div>
        <div class="pu-detail-row">
          <span class="pu-detail-label">Status</span>
          <span class="pu-detail-val" style="color:<?= $accent ?>;text-transform:capitalize;"><?= esc($stat==='none'?'Free':$stat) ?></span>
        </div>
        <div class="pu-detail-row">
          <span class="pu-detail-label">Expiry date</span>
          <span class="pu-detail-val"><?= $sub['expires_at'] ? date('M d, Y', strtotime($sub['expires_at'])) : 'No expiry' ?></span>
        </div>
        <div class="pu-detail-row">
          <span class="pu-detail-label">Days remaining</span>
          <span class="pu-detail-val"><?= $sub['days_left'] === null ? '∞' : max(0,(int)$sub['days_left']).' days' ?></span>
        </div>
        <div class="pu-detail-cta">
          <a href="<?= base_url('admin/plan-usage/plans') ?>" class="pu-btn pu-btn-primary" style="width:100%;justify-content:center;">
            <i class="ri-vip-crown-2-line"></i> <?= $stat==='expired'?'Renew Subscription':'View Plans &amp; Upgrade' ?>
          </a>
        </div>
      </div>
    </div>

  </div>
</div>
<?= $this->endSection() ?>
