<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.sv{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;justify-content:space-between;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;display:flex;align-items:center;gap:8px;}
.card-body{padding:22px;}
.info-row{display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid #f5f6f8;font-size:15px;}
.info-row:last-child{border-bottom:none;}
.info-label{width:140px;flex-shrink:0;font-weight:700;color:#000;}
.info-val{color:#111111;font-weight:500;}
.usage-item{display:flex;flex-direction:column;gap:4px;padding:12px 0;border-bottom:1px solid #f5f6f8;}
.usage-item:last-child{border-bottom:none;}
.usage-lbl{font-size:14px;font-weight:700;color:#374151;display:flex;justify-content:space-between;}
.pbar-wrap{height:7px;background:#eef0f6;border-radius:10px;overflow:hidden;}
.pbar{height:100%;border-radius:10px;transition:width .4s;}
.sub-row{display:flex;align-items:center;gap:10px;padding:11px 18px;border-top:1px solid #f1f2f4;}
.action-btn{display:inline-flex;align-items:center;gap:4px;padding:7px 14px;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;border:none;cursor:pointer;}
</style>

<div class="sv">
  <!-- Back + header -->
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div style="display:flex;align-items:center;gap:16px;">
      <a data-back href="<?= base_url('admin/schools') ?>" style="color:#0369a1;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Schools</a>
      <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;"><?= esc($school['name']) ?></h2>
      <span class="ds-badge-<?= $school['status'] ?>"><?= ucfirst($school['status']) ?></span>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="<?= base_url('admin/schools/edit/'.$school['id']) ?>" class="action-btn" style="background:#e0f2fe;color:#0369a1;">
        <i class="ri-edit-line"></i> Edit Profile
      </a>
      <form method="POST" action="<?= base_url('admin/schools/suspend/'.$school['id']) ?>" style="margin:0;">
        <?= csrf_field() ?>
        <button type="submit" class="action-btn" style="background:<?= $school['status']==='suspended'?'#d1fae5;color:#065f46':'#fee2e2;color:#b91c1c' ?>;"
                onclick="return confirm('<?= $school['status']==='suspended'?'Reactivate':'Suspend' ?> this school?')">
          <i class="ri-<?= $school['status']==='suspended'?'play':'pause' ?>-circle-line"></i>
          <?= $school['status']==='suspended' ? 'Reactivate' : 'Suspend School' ?>
        </button>
      </form>
      <form method="POST" action="<?= base_url('admin/schools/archive/'.$school['id']) ?>" style="margin:0;">
        <?= csrf_field() ?>
        <button type="submit" class="action-btn" style="background:<?= $school['status']==='archived'?'#d1fae5;color:#065f46':'#f3f4f6;color:#374151' ?>;"
                onclick="return confirm('<?= $school['status']==='archived'?'Unarchive':'Archive' ?> this school?')">
          <i class="ri-archive-line"></i>
          <?= $school['status']==='archived' ? 'Unarchive' : 'Archive' ?>
        </button>
      </form>
      <a href="<?= base_url('admin/schools/login-history/'.$school['id']) ?>" class="action-btn" style="background:#f0fdf4;color:#059669;">
        <i class="ri-login-circle-line"></i> Login History
      </a>
      <a href="<?= base_url('admin/feature-flags?q='.urlencode($school['name'])) ?>" class="action-btn" style="background:#f1f5f9;color:#475569;">
        <i class="ri-toggle-line"></i> Feature Flags
      </a>
    </div>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>
  <?php if(session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;display:flex;align-items:center;gap:8px;">
      <i class="ri-error-warning-line"></i><?= esc(session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;" class="view-grid">

    <div>
      <!-- Usage & Limits -->
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-bar-chart-line" style="color:#0369a1;"></i>Resource Usage</h6></div>
        <div class="card-body" style="padding:14px 22px;">
          <?php
          $usageItems = [
            ['label'=>'Students',  'key'=>'students',  'icon'=>'ri-user-heart-line',   'color'=>'#0284c7'],
            ['label'=>'Teachers',  'key'=>'teachers',  'icon'=>'ri-user-star-line',    'color'=>'#334155'],
            ['label'=>'Locations', 'key'=>'locations', 'icon'=>'ri-map-pin-line',      'color'=>'#d97706'],
            ['label'=>'Classes',   'key'=>'classes',   'icon'=>'ri-presentation-line', 'color'=>'#0ea5e9'],
            ['label'=>'Storage',   'key'=>'storage',   'icon'=>'ri-hard-drive-line',   'color'=>'#059669'],
          ];
          foreach ($usageItems as $ui):
            $k    = $ui['key'];
            $cur  = $k === 'storage' ? round(($usage[$k]['current_mb'] ?? 0)) : (int)($usage[$k]['current'] ?? 0);
            $max  = $k === 'storage' ? (int)($usage[$k]['max_mb'] ?? 0) : (int)($usage[$k]['max'] ?? 0);
            $unlim= ($usage[$k]['unlimited'] ?? false);
            $pct  = (!$unlim && $max > 0) ? min(100, round($cur/$max*100)) : 0;
            $col  = $pct>=90?'#ef4444':($pct>=70?'#d97706':$ui['color']);
            $label= $k === 'storage' ? "{$cur} MB" : (string)$cur;
            $maxLbl = $unlim ? '∞' : ($k==='storage' ? "{$max} MB" : (string)$max);
          ?>
          <div class="usage-item">
            <div class="usage-lbl">
              <span><i class="<?= $ui['icon'] ?>" style="color:<?= $ui['color'] ?>;margin-right:5px;"></i><?= $ui['label'] ?></span>
              <span style="font-weight:800;color:<?= $col ?>;"><?= $label ?> / <?= $maxLbl ?></span>
            </div>
            <?php if(!$unlim && $max > 0): ?>
            <div class="pbar-wrap"><div class="pbar" style="width:<?= $pct ?>%;background:<?= $col ?>;"></div></div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- School profile -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <h6 class="card-hd-title"><i class="ri-building-4-line" style="color:#0369a1;"></i>School Profile</h6>
          <a href="<?= base_url('admin/schools/edit/'.$school['id']) ?>" style="font-size:13px;color:#0369a1;font-weight:700;text-decoration:none;"><i class="ri-edit-line"></i> Edit</a>
        </div>
        <div class="card-body">
          <?php
          $infoRows = [
            'Email'    => $school['email'],
            'Phone'    => $school['phone'] ?? '—',
            'City'     => $school['city']  ?? '—',
            'Address'  => $school['address'] ?? '—',
            'Website'  => $school['website'] ?? '—',
            'Timezone' => $school['timezone'],
            'Currency' => $school['currency'],
            'Joined'   => date('d M Y', strtotime($school['created_at'])),
            'Slug'     => $school['slug'] ?? '—',
          ];
          foreach($infoRows as $lbl => $val): ?>
          <div class="info-row">
            <span class="info-label"><?= $lbl ?></span>
            <span class="info-val"><?= esc($val) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Admin user -->
      <?php if ($admin): ?>
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-user-settings-line" style="color:#059669;"></i>School Admin Account</h6></div>
        <div class="card-body">
          <?php foreach(['Name'=>trim($admin['first_name'].' '.$admin['last_name']),'Email'=>$admin['email'],'Status'=>ucfirst($admin['status'])] as $l=>$v): ?>
          <div class="info-row"><span class="info-label"><?= $l ?></span><span class="info-val"><?= esc($v) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Subscription history -->
      <?php if (!empty($subHistory)): ?>
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-history-line" style="color:#d97706;"></i>Subscription History</h6></div>
        <?php foreach($subHistory as $sh): ?>
        <div class="sub-row">
          <div style="flex:1;min-width:0;">
            <div style="font-size:15px;font-weight:700;color:#111111;"><?= esc($sh['plan_name'] ?? '—') ?></div>
            <div style="font-size:13px;color:#000;"><?= ucfirst($sh['billing_cycle']) ?> · $<?= number_format($sh['amount_paid'],0) ?></div>
          </div>
          <div style="text-align:right;font-size:13px;color:#000;">
            <?= date('d M Y', strtotime($sh['started_at'])) ?>
            <?php if($sh['expires_at']): ?> → <?= date('d M Y', strtotime($sh['expires_at'])) ?><?php endif; ?>
          </div>
          <span class="ds-badge-sub-<?= $sh['status'] ?>"><?= ucfirst($sh['status']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Right column: subscription management -->
    <div>
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-vip-crown-line" style="color:#d97706;"></i>Current Subscription</h6></div>
        <div class="card-body">
          <?php if ($activeSub): ?>
            <div style="background:linear-gradient(135deg,#e0f2fe,#f1f5f9);border-radius:16px;padding:18px;margin-bottom:18px;">
              <div style="font-size:20px;font-weight:900;color:#111111;"><?= esc($activeSub['plan_name']) ?></div>
              <div style="font-size:14px;color:#000;margin-top:4px;"><?= ucfirst($activeSub['billing_cycle']) ?> billing</div>
              <?php if($activeSub['expires_at']): ?>
                <?php $daysLeft = (int)ceil((strtotime($activeSub['expires_at'])-time())/86400); ?>
                <div style="margin-top:10px;font-size:15px;font-weight:700;color:<?= $daysLeft<=30?'#ef4444':'#059669' ?>;">
                  <i class="ri-time-line"></i>
                  <?= $daysLeft > 0 ? "{$daysLeft} days left" : 'Expired' ?> — <?= date('d M Y', strtotime($activeSub['expires_at'])) ?>
                </div>
                <?php if($daysLeft<=30 && $daysLeft>0): ?>
                <div style="background:#fef3c7;border-radius:10px;padding:8px 12px;margin-top:8px;font-size:14px;color:#92400e;font-weight:600;">
                  <i class="ri-alert-line"></i> Expiring soon — renew to avoid downgrade
                </div>
                <?php endif; ?>
              <?php else: ?>
                <div style="font-size:14px;color:#059669;margin-top:6px;font-weight:600;"><i class="ri-infinity-line"></i> Never expires</div>
              <?php endif; ?>
            </div>

            <!-- Renew form -->
            <form method="POST" action="<?= base_url('admin/subscriptions/renew/'.$activeSub['id']) ?>">
              <?= csrf_field() ?>
              <div style="margin-bottom:12px;">
                <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Extend by</label>
                <select name="months" style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
                  <?php foreach([1=>'1 Month',3=>'3 Months',6=>'3 months',12=>'1 Year'] as $m=>$l): ?>
                    <option value="<?= $m ?>"><?= $l ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div style="margin-bottom:12px;">
                <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Payment Amount ($)</label>
                <input type="number" name="amount_paid" step="0.01" min="0" placeholder="0.00" style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
              </div>
              <div style="margin-bottom:14px;">
                <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Payment Ref</label>
                <input type="text" name="payment_ref" placeholder="Transaction ID / Ref" style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
              </div>
              <button type="submit" style="width:100%;padding:11px;background:linear-gradient(135deg,#059669,#34d399);color:#fff;border:none;border-radius:12px;font-size:15px;font-weight:800;cursor:pointer;">
                <i class="ri-refresh-line"></i> Renew Subscription
              </button>
            </form>
            <form method="POST" action="<?= base_url('admin/subscriptions/expire/'.$activeSub['id']) ?>" style="margin-top:8px;" onsubmit="return confirm('Expire subscription and downgrade to Free?')">
              <?= csrf_field() ?>
              <button type="submit" style="width:100%;padding:10px;background:#fee2e2;color:#b91c1c;border:none;border-radius:12px;font-size:14px;font-weight:700;cursor:pointer;">
                <i class="ri-close-circle-line"></i> Expire & Downgrade to Free
              </button>
            </form>
          <?php else: ?>
            <p style="font-size:15px;color:#000;text-align:center;padding:10px 0;">No active subscription</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Assign new plan -->
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-exchange-line" style="color:#0369a1;"></i>Assign / Change Plan</h6></div>
        <div class="card-body">
          <form method="POST" action="<?= base_url('admin/schools/assign-plan/'.$school['id']) ?>">
            <?= csrf_field() ?>
            <div style="margin-bottom:12px;">
              <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Select Plan *</label>
              <select name="plan_id" required style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
                <?php foreach($plans as $p): ?>
                  <option value="<?= $p['id'] ?>" <?= ($activeSub['plan_id']??0)==$p['id']?'selected':'' ?>><?= esc($p['name']) ?> — $<?= number_format($p['price_monthly'],0) ?>/mo</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="margin-bottom:12px;">
              <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Billing Cycle</label>
              <select name="billing_cycle" style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
                <option value="monthly">Monthly</option>
                <option value="yearly">Yearly</option>
              </select>
            </div>
            <div style="margin-bottom:12px;">
              <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Expiry Date</label>
              <input type="date" name="expires_at" min="<?= date('Y-m-d') ?>" style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
              <p style="font-size:13px;color:#000;margin-top:4px;">Leave blank for no expiry</p>
            </div>
            <div style="margin-bottom:12px;">
              <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Amount Paid ($)</label>
              <input type="number" name="amount_paid" step="0.01" min="0" value="0" style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
            </div>
            <div style="margin-bottom:14px;">
              <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Payment Ref</label>
              <input type="text" name="payment_ref" placeholder="Optional" style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
            </div>
            <button type="submit" style="width:100%;padding:11px;background:var(--accent-grad);color:#fff;border:none;border-radius:12px;font-size:15px;font-weight:800;cursor:pointer;">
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
