<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;overflow:hidden;margin-bottom:18px;}
.card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:8px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.s-row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 20px;border-bottom:1px solid #f5f6f8;flex-wrap:wrap;}
.s-row:last-child{border-bottom:none;}
.s-label{font-size:15px;font-weight:700;color:#111111;}
.s-hint{font-size:13px;color:#000;margin-top:2px;}
input[type=text],input[type=number],select{padding:8px 14px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:15px;font-family:inherit;min-width:200px;}
input:focus,select:focus{border-color:#0ea5e9;outline:none;}
.toggle{position:relative;display:inline-block;width:44px;height:24px;}
.toggle input{opacity:0;width:0;height:0;}
.slider{position:absolute;cursor:pointer;inset:0;background:#d1d5db;border-radius:24px;transition:.3s;}
.slider:before{position:absolute;content:"";height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.3s;}
input:checked + .slider{background:#0284c7;}
input:checked + .slider:before{transform:translateX(20px);}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:#111111;margin:0 0 3px;">System Settings</h2>
      <p style="font-size:15px;color:#000;margin:0;">Platform-wide configuration for NATOPERA</p>
    </div>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <?php
  $get = fn($key, $default='') => $settings[$key]['value'] ?? $default;
  $groups = [
    'platform' => ['icon'=>'ri-building-4-line','color'=>'#0ea5e9','label'=>'Platform'],
    'email'    => ['icon'=>'ri-mail-line','color'=>'#475569','label'=>'Email'],
    'payments' => ['icon'=>'ri-secure-payment-line','color'=>'#059669','label'=>'Payments'],
  ];
  $byGroup = [];
  foreach($settings as $k=>$s) $byGroup[$s['group_name']][$k] = $s;
  ?>

  <form method="POST" action="<?= base_url('admin/system-settings/update') ?>">
    <?= csrf_field() ?>

    <!-- Platform Settings -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-building-4-line" style="color:#0369a1;font-size:20px;"></i><h6 class="card-hd-title">Platform Settings</h6></div>

      <div class="s-row">
        <div><div class="s-label">Maintenance Mode</div><div class="s-hint">Disable access for all users (except super_admin)</div></div>
        <div style="display:flex;align-items:center;gap:10px;">
          <input type="hidden" name="key[]" value="maintenance_mode">
          <label class="toggle">
            <input type="checkbox" name="value[]" value="1" onchange="this.parentElement.previousElementSibling.value=this.checked?'1':'0'" <?= $get('maintenance_mode','0')==='1'?'checked':'' ?>>
            <span class="slider"></span>
          </label>
          <span style="font-size:14px;font-weight:700;color:<?= $get('maintenance_mode','0')==='1'?'#ef4444':'#059669' ?>;"><?= $get('maintenance_mode','0')==='1'?'ON — Site is in maintenance':'OFF — Site is live' ?></span>
        </div>
      </div>

      <div class="s-row">
        <div><div class="s-label">Platform Name</div><div class="s-hint">Shown in emails and the UI</div></div>
        <div>
          <input type="hidden" name="key[]" value="platform_name">
          <input type="text" name="value[]" value="<?= esc($get('platform_name','NATOPERA')) ?>" placeholder="NATOPERA">
        </div>
      </div>

      <div class="s-row">
        <div><div class="s-label">Max File Upload (MB)</div><div class="s-hint">Maximum upload size per file</div></div>
        <div>
          <input type="hidden" name="key[]" value="max_upload_mb">
          <input type="number" name="value[]" value="<?= esc($get('max_upload_mb','50')) ?>" min="1" max="500" style="min-width:120px;">
        </div>
      </div>

      <div class="s-row">
        <div><div class="s-label">Default Timezone</div><div class="s-hint">For new tenants and platform-wide schedules</div></div>
        <div>
          <input type="hidden" name="key[]" value="default_timezone">
          <select name="value[]">
            <?php
            $tzs = ['America/New_York'=>'US Eastern','America/Chicago'=>'US Central','America/Denver'=>'US Mountain','America/Los_Angeles'=>'US Pacific','America/Phoenix'=>'US Arizona','UTC'=>'UTC'];
            $cur = $get('default_timezone','America/New_York');
            foreach($tzs as $v=>$l): ?>
              <option value="<?= $v ?>" <?= $cur===$v?'selected':'' ?>><?= $l ?> (<?= $v ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="s-row">
        <div><div class="s-label">Default Currency</div><div class="s-hint">For new tenants</div></div>
        <div>
          <input type="hidden" name="key[]" value="default_currency">
          <select name="value[]" style="min-width:140px;">
            <?php foreach(['USD'=>'USD ($)','EUR'=>'EUR (€)','GBP'=>'GBP (£)','CAD'=>'CAD (CA$)','INR'=>'INR (₹)'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= $get('default_currency','USD')===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="s-row">
        <div><div class="s-label">Default Trial Days</div><div class="s-hint">Applied to new plan assignments when trial_days is not set on the plan</div></div>
        <div>
          <input type="hidden" name="key[]" value="trial_days_default">
          <input type="number" name="value[]" value="<?= esc($get('trial_days_default','14')) ?>" min="0" max="365" style="min-width:120px;">
        </div>
      </div>
    </div>

    <!-- Email Settings -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-mail-line" style="color:#475569;font-size:20px;"></i><h6 class="card-hd-title">Email / Contact</h6></div>
      <div class="s-row">
        <div><div class="s-label">Support Email</div><div class="s-hint">Shown on invoices and error pages</div></div>
        <div>
          <input type="hidden" name="key[]" value="support_email">
          <input type="text" name="value[]" value="<?= esc($get('support_email','')) ?>" placeholder="support@natopera.com" style="min-width:260px;">
        </div>
      </div>
    </div>

    <!-- Quick Links -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-links-line" style="color:#0284c7;font-size:20px;"></i><h6 class="card-hd-title">Related Settings</h6></div>
      <?php foreach([['admin/plans','ri-vip-crown-line','#d97706','Membership Plans'],['admin/email-templates','ri-mail-settings-line','#475569','Email Templates']] as $l): ?>
      <a href="<?= base_url($l[0]) ?>" style="display:flex;align-items:center;gap:10px;padding:13px 20px;border-top:1px solid #f1f2f4;text-decoration:none;font-size:15px;font-weight:700;color:#374151;transition:background .12s;">
        <i class="<?= $l[1] ?>" style="color:<?= $l[2] ?>;width:18px;"></i><?= $l[3] ?><i class="ri-arrow-right-line" style="margin-left:auto;color:#94a3b8;"></i>
      </a>
      <?php endforeach; ?>
    </div>

    <button type="submit" style="padding:12px 28px;background:var(--accent-grad);color:#fff;border:none;border-radius:14px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(17,17,17,.35);">
      <i class="ri-save-line"></i> Save Settings
    </button>
  </form>
</div>
<?= $this->endSection() ?>
