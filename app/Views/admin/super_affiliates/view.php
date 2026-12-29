<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.sv{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;justify-content:space-between;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;display:flex;align-items:center;gap:8px;}
.card-body{padding:20px 22px;}
.info-row{display:flex;align-items:flex-start;gap:10px;padding:9px 0;border-bottom:1px solid #f5f6f8;font-size:15px;}
.info-row:last-child{border-bottom:none;}
.info-label{width:130px;flex-shrink:0;font-weight:700;color:#000;}
.info-val{color:#111111;font-weight:500;}
.badge{border-radius:6px;padding:3px 10px;font-size:13px;font-weight:800;display:inline-block;}
.b-active{background:#d1fae5;color:#065f46;}
.b-suspended{background:#fee2e2;color:#b91c1c;}
.b-inactive{background:#f3f4f6;color:#000;}
.usage-item{padding:11px 0;border-bottom:1px solid #f5f6f8;}
.usage-item:last-child{border-bottom:none;}
.pbar-wrap{height:7px;background:#eef0f6;border-radius:10px;overflow:hidden;margin-top:5px;}
.pbar{height:100%;border-radius:10px;}
.sub-row{display:flex;align-items:center;gap:10px;padding:11px 18px;border-top:1px solid #f1f2f4;}
.action-btn{display:inline-flex;align-items:center;gap:4px;padding:7px 14px;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;border:none;cursor:pointer;}
</style>

<div class="sv">
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div style="display:flex;align-items:center;gap:16px;">
      <a data-back href="<?= base_url('admin/super-affiliates') ?>" style="color:#475569;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Affiliates</a>
      <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;"><?= esc($affiliate['name']) ?></h2>
      <span class="ds-badge b-<?= $affiliate['status'] ?>"><?= ucfirst($affiliate['status']) ?></span>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <form method="POST" action="<?= base_url('admin/super-affiliates/suspend/'.$affiliate['id']) ?>" style="margin:0;">
        <?= csrf_field() ?>
        <button type="submit" class="action-btn" style="background:<?= $affiliate['status']==='suspended'?'#d1fae5;color:#065f46':'#fee2e2;color:#b91c1c' ?>;"
                onclick="return confirm('<?= $affiliate['status']==='suspended'?'Reactivate':'Suspend' ?> this affiliate?')">
          <i class="ri-<?= $affiliate['status']==='suspended'?'play':'pause' ?>-circle-line"></i>
          <?= $affiliate['status']==='suspended' ? 'Reactivate' : 'Suspend' ?>
        </button>
      </form>
    </div>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;" class="view-grid">

    <div>
      <!-- Usage -->
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-bar-chart-line" style="color:#475569;"></i>Resource Usage</h6></div>
        <div class="card-body">
          <?php
          $usageItems = [
            ['label'=>'Students', 'key'=>'students', 'icon'=>'ri-user-heart-line',    'color'=>'#0284c7'],
            ['label'=>'Classes',  'key'=>'classes',  'icon'=>'ri-presentation-line',  'color'=>'#0ea5e9'],
            ['label'=>'Storage',  'key'=>'storage',  'icon'=>'ri-hard-drive-line',    'color'=>'#059669'],
          ];
          foreach ($usageItems as $ui):
            $k   = $ui['key'];
            $cur = $k==='storage' ? round(($usage[$k]['current_mb']??0)) : (int)($usage[$k]['current']??0);
            $max = $k==='storage' ? (int)($usage[$k]['max_mb']??0) : (int)($usage[$k]['max']??0);
            $unl = ($usage[$k]['unlimited']??false);
            $pct = (!$unl && $max>0) ? min(100, round($cur/$max*100)) : 0;
            $col = $pct>=90?'#ef4444':($pct>=70?'#d97706':$ui['color']);
            $lbl = $k==='storage' ? "{$cur} MB" : (string)$cur;
            $mlbl= $unl?'∞':($k==='storage'?"{$max} MB":(string)$max);
          ?>
          <div class="usage-item">
            <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:700;color:#374151;">
              <span><i class="<?= $ui['icon'] ?>" style="color:<?= $ui['color'] ?>;margin-right:5px;"></i><?= $ui['label'] ?></span>
              <span style="color:<?= $col ?>;"><?= $lbl ?> / <?= $mlbl ?></span>
            </div>
            <?php if(!$unl && $max>0): ?>
            <div class="pbar-wrap"><div class="pbar" style="width:<?= $pct ?>%;background:<?= $col ?>;"></div></div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Profile -->
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-community-line" style="color:#475569;"></i>Affiliate Profile</h6></div>
        <div class="card-body">
          <?php foreach(['Email'=>$affiliate['email'],'Phone'=>$affiliate['phone']??'—','City'=>$affiliate['city']??'—','Website'=>$affiliate['website']??'—','Timezone'=>$affiliate['timezone'],'Currency'=>$affiliate['currency'],'Parent School'=>$parent['name']??'—','Joined'=>date('d M Y',strtotime($affiliate['created_at']))] as $l=>$v): ?>
          <div class="info-row"><span class="info-label"><?= $l ?></span><span class="info-val"><?= esc($v) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Subscription history -->
      <?php if (!empty($subHistory)): ?>
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-history-line" style="color:#d97706;"></i>Subscription History</h6></div>
        <?php foreach($subHistory as $sh): ?>
        <div class="sub-row">
          <div style="flex:1;">
            <div style="font-size:15px;font-weight:700;"><?= esc($sh['plan_name']??'—') ?></div>
            <div style="font-size:13px;color:#000;"><?= ucfirst($sh['billing_cycle']) ?> · $<?= number_format($sh['amount_paid'],0) ?></div>
          </div>
          <div style="text-align:right;font-size:13px;color:#000;">
            <?= date('d M Y', strtotime($sh['started_at'])) ?>
            <?php if($sh['expires_at']): ?> → <?= date('d M Y', strtotime($sh['expires_at'])) ?><?php endif; ?>
          </div>
          <span style="background:<?= $sh['status']==='active'?'#d1fae5;color:#065f46':($sh['status']==='expired'?'#fee2e2;color:#b91c1c':'#f3f4f6;color:#000') ?>;border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;"><?= ucfirst($sh['status']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Right: subscription management -->
    <div>
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-vip-crown-line" style="color:#d97706;"></i>Current Subscription</h6></div>
        <div class="card-body">
          <?php if ($activeSub): ?>
            <div style="background:linear-gradient(135deg,#f1f5f9,#f8fafc);border-radius:16px;padding:18px;margin-bottom:16px;">
              <div style="font-size:20px;font-weight:900;color:#111111;"><?= esc($activeSub['plan_name']) ?></div>
              <div style="font-size:14px;color:#000;margin-top:4px;"><?= ucfirst($activeSub['billing_cycle']) ?> billing</div>
              <?php if($activeSub['expires_at']): ?>
                <?php $dl=(int)ceil((strtotime($activeSub['expires_at'])-time())/86400); ?>
                <div style="margin-top:10px;font-size:15px;font-weight:700;color:<?= $dl<=30?'#ef4444':'#059669' ?>;">
                  <i class="ri-time-line"></i> <?= $dl>0?"{$dl} days left":'Expired' ?> — <?= date('d M Y',strtotime($activeSub['expires_at'])) ?>
                </div>
              <?php else: ?>
                <div style="font-size:14px;color:#059669;margin-top:6px;font-weight:600;"><i class="ri-infinity-line"></i> Never expires</div>
              <?php endif; ?>
            </div>
            <form method="POST" action="<?= base_url('admin/subscriptions/renew/'.$activeSub['id']) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="_redirect" value="<?= base_url('admin/super-affiliates/view/'.$affiliate['id']) ?>">
              <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Extend by</label>
              <select name="months" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;margin-bottom:10px;">
                <?php foreach([1=>'1 Month',3=>'3 Months',6=>'3 months',12=>'1 Year'] as $m=>$l): ?>
                  <option value="<?= $m ?>"><?= $l ?></option>
                <?php endforeach; ?>
              </select>
              <input type="number" name="amount_paid" step="0.01" min="0" placeholder="Amount paid ($)" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;margin-bottom:10px;">
              <input type="text" name="payment_ref" placeholder="Payment Ref" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;margin-bottom:12px;">
              <button type="submit" style="width:100%;padding:10px;background:linear-gradient(135deg,#059669,#34d399);color:#fff;border:none;border-radius:12px;font-size:15px;font-weight:800;cursor:pointer;">
                <i class="ri-refresh-line"></i> Renew Subscription
              </button>
            </form>
          <?php else: ?>
            <p style="font-size:15px;color:#000;text-align:center;">No active subscription</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Assign plan -->
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-exchange-line" style="color:#475569;"></i>Assign / Change Plan</h6></div>
        <div class="card-body">
          <form method="POST" action="<?= base_url('admin/super-affiliates/assign-plan/'.$affiliate['id']) ?>">
            <?= csrf_field() ?>
            <select name="plan_id" required style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;margin-bottom:10px;">
              <?php foreach($plans as $p): ?>
                <option value="<?= $p['id'] ?>" <?= ($activeSub['plan_id']??0)==$p['id']?'selected':'' ?>><?= esc($p['name']) ?> — $<?= number_format($p['price_monthly'],0) ?>/mo</option>
              <?php endforeach; ?>
            </select>
            <select name="billing_cycle" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;margin-bottom:10px;">
              <option value="monthly">Monthly</option>
              <option value="yearly">Yearly</option>
            </select>
            <input type="date" name="expires_at" min="<?= date('Y-m-d') ?>" placeholder="Expiry Date" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;margin-bottom:10px;">
            <input type="number" name="amount_paid" step="0.01" min="0" value="0" placeholder="Amount Paid ($)" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;margin-bottom:10px;">
            <input type="text" name="payment_ref" placeholder="Payment Ref (optional)" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;margin-bottom:12px;">
            <button type="submit" style="width:100%;padding:11px;background:linear-gradient(135deg,#475569,#94a3b8);color:#fff;border:none;border-radius:12px;font-size:15px;font-weight:800;cursor:pointer;">
              <i class="ri-vip-crown-line"></i> Assign Plan
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<style>@media(max-width:960px){.view-grid{grid-template-columns:1fr!important;}}</style>
<?= $this->endSection() ?>
