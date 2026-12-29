<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  $curPlan = $usage['plan_name'] ?? '';
  $featLabels = ['reports'=>'Reports & Analytics','parent_portal'=>'Parent Portal','products'=>'School Resource Module','events'=>'Events & Rangapravesham','online_payments'=>'Online Payments','rental'=>'Studio Rental','announcements'=>'Announcements','affiliates'=>'Affiliate Management'];
  $lim = fn($v) => $v === null ? 'Unlimited' : number_format($v);
  $gb  = fn($mb) => $mb >= 1024 ? round($mb/1024,1).' GB' : $mb.' MB';
?>
<style>
.up{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:20px 24px 55px;color:var(--text-primary);}
.up h2{font-size:24px;font-weight:900;margin:0 0 2px;}.up .sub{font-size:14.5px;color:var(--text-secondary);margin-bottom:16px;}
.cyc{display:inline-flex;background:var(--card-surface);border:1px solid var(--border-default);border-radius:11px;padding:4px;margin-bottom:20px;}
.cyc button{border:none;background:transparent;padding:8px 18px;font-size:15px;font-weight:800;border-radius:8px;cursor:pointer;color:var(--text-secondary);font-family:inherit;}
.cyc button.on{background:var(--accent-grad);color:#fff;}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px;}
.pc{background:var(--card-surface);border:1px solid var(--border-default);border-radius:18px;box-shadow:var(--shadow-card);padding:22px;display:flex;flex-direction:column;}
.pc.current{border:2px solid var(--accent);box-shadow:var(--shadow-card-lg);}
.pc h3{font-size:19px;font-weight:900;margin:0;}
.price{font-size:32px;font-weight:900;margin:10px 0 2px;}.price small{font-size:15px;color:var(--text-secondary);font-weight:700;}
.lim{font-size:14.5px;color:var(--text-body);padding:6px 0;border-bottom:1px solid var(--border-subtle);display:flex;justify-content:space-between;}
.feat{font-size:14px;display:flex;align-items:center;gap:7px;padding:3px 0;}
.feat.no{color:var(--text-faint);}.feat.yes{color:var(--text-body);}
.btn{margin-top:auto;border:none;border-radius:11px;padding:11px;font-size:15.5px;font-weight:800;cursor:pointer;font-family:inherit;width:100%;}
.btn-up{background:var(--accent-grad);color:#fff;}
.btn-cur{background:var(--ic-purple);color:var(--accent-text);cursor:default;}
.btn-down{background:var(--card-surface);border:1px solid var(--border-color);color:var(--text-body);}
.btn-down:hover{background:var(--hover-surface);border-color:var(--accent);color:var(--accent-text);}
.badge{display:inline-block;background:var(--ic-purple);color:var(--accent-text);border-radius:7px;padding:2px 9px;font-size:12.5px;font-weight:800;}
</style>
<div class="up">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;">
    <div><h2>Upgrade Plan</h2><div class="sub">Current plan: <strong><?= esc($curPlan) ?></strong> · <?= esc(ucfirst($audience)) ?> plans</div></div>
    <a data-back href="<?= base_url('admin/plan-usage') ?>" style="background:var(--ic-purple);color:var(--text-primary);border-radius:10px;padding:8px 14px;font-size:14.5px;font-weight:800;text-decoration:none;"><i class="ri-arrow-left-line"></i> Usage</a>
  </div>

  <?php if(session()->getFlashdata('error')): ?><div style="background:var(--bg-danger);color:var(--text-danger);border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <div class="cyc">
    <button class="on" data-cyc="monthly" onclick="setCyc('monthly')">Monthly</button>
    <button data-cyc="yearly" onclick="setCyc('yearly')">Yearly <span style="font-size:12px;opacity:.8;">(2 months free)</span></button>
  </div>

  <div class="grid">
    <?php foreach($plans as $p): $isCur = $p['name'] === $curPlan; $free = (float)$p['price_monthly'] <= 0; ?>
    <div class="pc <?= $isCur?'current':'' ?>">
      <div style="display:flex;align-items:center;justify-content:space-between;"><h3><?= esc($p['name']) ?></h3><?php if($isCur): ?><span class="ds-badge">Current</span><?php endif; ?></div>
      <div class="price" data-m="<?= (float)$p['price_monthly'] ?>" data-y="<?= (float)$p['price_yearly'] ?>">
        <?php if($free): ?>Free<?php else: ?>$<span class="amt"><?= number_format($p['price_monthly'],0) ?></span><small class="per">/mo</small><?php endif; ?>
      </div>
      <div style="margin:12px 0;">
        <div class="lim"><span>Students</span><strong><?= $lim($p['max_students']) ?></strong></div>
        <div class="lim"><span>Teachers</span><strong><?= $lim($p['max_teachers']) ?></strong></div>
        <div class="lim"><span>Locations</span><strong><?= $lim($p['max_locations']) ?></strong></div>
        <div class="lim"><span>Classes</span><strong><?= $lim($p['max_classes']) ?></strong></div>
        <div class="lim"><span>Storage</span><strong><?= $p['storage_mb'] ? $gb($p['storage_mb']) : 'Unlimited' ?></strong></div>
      </div>
      <div>
        <?php $feats = json_decode($p['features'] ?? '{}', true) ?: []; foreach($featLabels as $k=>$lbl): if(!array_key_exists($k,$feats)) continue; $on=!empty($feats[$k]); ?>
          <div class="feat <?= $on?'yes':'no' ?>"><i class="ri-<?= $on?'check-line':'close-line' ?>" style="color:var(--<?= $on?'color-success':'text-faint' ?>);"></i> <?= $lbl ?></div>
        <?php endforeach; ?>
      </div>
      <?php if($isCur): ?>
        <button class="btn btn-cur">Current Plan</button>
      <?php else: ?>
        <form method="POST" action="<?= base_url('admin/plan-usage/checkout') ?>" style="margin-top:auto;">
          <?= csrf_field() ?>
          <input type="hidden" name="plan_id" value="<?= $p['id'] ?>">
          <input type="hidden" name="cycle" value="monthly" class="cycle-field">
          <input type="hidden" name="gateway" value="paypal">
          <button class="btn <?= $free?'btn-down':'btn-up' ?>" type="submit" onclick="return <?= $free?'confirm(\'Switch to the Free plan?\')':'true' ?>;">
            <?= $free ? 'Switch to Free' : '<i class="ri-secure-payment-line"></i> Upgrade — pay with PayPal' ?>
          </button>
        </form>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <p style="font-size:13.5px;color:var(--text-secondary);margin-top:16px;"><i class="ri-shield-check-line"></i> Payments are processed securely. Your new limits apply immediately after payment.</p>
</div>
<script>
function setCyc(c){
  document.querySelectorAll('.cyc button').forEach(b=>b.classList.toggle('on', b.dataset.cyc===c));
  document.querySelectorAll('.cycle-field').forEach(f=>f.value=c);
  document.querySelectorAll('.price').forEach(p=>{
    var m=parseFloat(p.dataset.m), y=parseFloat(p.dataset.y); if(m<=0) return;
    var amt=p.querySelector('.amt'), per=p.querySelector('.per');
    if(amt){ amt.textContent = c==='yearly' ? Number(y).toLocaleString() : Number(m).toLocaleString(); per.textContent = c==='yearly'?'/yr':'/mo'; }
  });
}
</script>
<?= $this->endSection() ?>
