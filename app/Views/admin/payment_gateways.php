<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
:root {
  --pg-bg: var(--bg-primary, #f5f6f8);
  --pg-card: var(--bg-card, #fff);
  --pg-text: var(--text-primary, #111111);
  --pg-text-sec: var(--text-secondary, #000);
  --pg-border: var(--border-color, #e5e7eb);
  --pg-accent: var(--accent, #0ea5e9);
}
.pg-wrap { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background: var(--pg-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--pg-text); }
.pg-wrap * { box-sizing: border-box; }

/* Hero */
.pg-hero { background: linear-gradient(135deg, #09090b 0%, #18181b 100%); color: #fff; border-radius: 24px; padding: 32px; margin-bottom: 24px; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
.pg-hero::before { content: ''; position: absolute; inset: 0; background: radial-gradient(circle at top right, rgba(14, 165, 233,0.4) 0%, transparent 60%); opacity: 0.8; z-index: 0; }
.pg-hero-inner { position: relative; z-index: 1; max-width: 600px; }
.pg-hero h1 { display: flex; align-items: center; font-size: 30px; font-weight: 900; margin: 0 0 8px; letter-spacing: -0.5px; background: linear-gradient(to right, #fff, #a0a5ab); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
.pg-hero h1 .help-page-btn { -webkit-text-fill-color: initial; color: #a0a5ab; background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2); margin-left: 10px; }
.pg-hero p { font-size: 16px; color: #a0a5ab; font-weight: 500; margin: 0; line-height: 1.5; }

/* Status Banners */
.pg-banner { display: flex; align-items: center; gap: 14px; border-radius: 16px; padding: 16px 20px; margin-bottom: 24px; font-size: 15.5px; font-weight: 600; line-height: 1.5; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
.pg-banner-ic { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; font-size: 22px; flex: 0 0 auto; }
.pg-banner.on { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
.pg-banner.on .pg-banner-ic { background: rgba(16,185,129,0.2); color: #10b981; }
.pg-banner.off { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; }
.pg-banner.off .pg-banner-ic { background: rgba(245,158,11,0.2); color: #f59e0b; }
.pg-banner-form { margin-left: auto; }
.pg-banner-form button { background: rgba(255,255,255,0.5); border: 1px solid currentColor; color: inherit; border-radius: 10px; padding: 8px 14px; font-size: 14.5px; font-weight: 800; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; font-family: inherit; }
.pg-banner-form button:hover { background: currentColor; color: #fff; }

/* Flash */
.pg-flash { border-radius: 14px; padding: 14px 20px; margin-bottom: 20px; font-size: 15.5px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
.pg-flash.ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; }
.pg-flash.err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; }

/* Bento Grid */
.pg-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 20px; margin-bottom: 24px; }
.pg-card { background: var(--pg-card); border-radius: 20px; border: 1px solid var(--pg-border); box-shadow: 0 4px 20px rgba(0,0,0,0.03); overflow: hidden; transition: 0.2s cubic-bezier(0.4, 0, 0.2, 1); display: flex; flex-direction: column; }
.pg-card:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(0,0,0,0.08); border-color: var(--pg-accent); }
.pg-card.active { border-color: var(--pg-accent); box-shadow: 0 8px 24px rgba(17,17,17,0.15); }
.pg-card-hd { padding: 18px 22px; border-bottom: 1px solid var(--pg-border); display: flex; align-items: center; gap: 12px; }
.pg-card-ic { width: 44px; height: 44px; border-radius: 14px; background: rgba(14, 165, 233,0.1); color: var(--pg-accent); display: grid; place-items: center; font-size: 24px; flex: 0 0 auto; }
.pg-card-title { font-size: 18px; font-weight: 900; color: var(--pg-text); }
.pg-pill { margin-left: auto; font-size: 12.5px; font-weight: 800; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px; }
.pg-pill.live { background: rgba(14, 165, 233,0.1); color: var(--pg-accent); box-shadow: inset 0 0 0 1px rgba(14, 165, 233,0.2); }
.pg-pill.idle { background: var(--bg-card-2, #f1f5f9); color: var(--pg-text-sec); box-shadow: inset 0 0 0 1px var(--pg-border); }
.pg-pill.soon { background: #fef3c7; color: #92400e; box-shadow: inset 0 0 0 1px #fcd34d; }

.pg-card-bd { padding: 22px; flex: 1; display: flex; flex-direction: column; }
.pg-fld { margin-bottom: 16px; }
.pg-fld label { display: block; font-size: 13px; font-weight: 800; color: var(--pg-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
.pg-fld input, .pg-fld select { width: 100%; border: 1.5px solid var(--pg-border); border-radius: 12px; padding: 10px 14px; font-size: 15.5px; font-family: inherit; color: var(--pg-text); background: var(--bg-card-2, #f8f9fb); transition: 0.2s; outline: none; }
.pg-fld input:focus, .pg-fld select:focus { border-color: var(--pg-accent); background: var(--pg-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,0.1); }
.pg-row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 16px; }
.pg-soonbox { font-size: 14px; font-weight: 600; color: var(--pg-text-sec); padding: 10px 12px; background: var(--bg-card-2, #f1f5f9); border-radius: 10px; margin-bottom: 16px; display: flex; gap: 8px; align-items: flex-start; }
.pg-soonbox i { color: #f59e0b; font-size: 18px; }

.pg-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: auto; padding-top: 8px; }
.pg-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; border: none; border-radius: 12px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; font-family: inherit; transition: 0.2s; flex: 1; min-width: 100px; text-decoration: none; }
.pg-btn-p { background: var(--accent-grad); color: #fff; box-shadow: 0 4px 12px rgba(17,17,17,0.2); }
.pg-btn-p:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(17,17,17,0.3); }
.pg-btn-g { background: #10b981; color: #fff; box-shadow: 0 4px 12px rgba(16,185,129,0.2); }
.pg-btn-g:hover { transform: translateY(-1px); background: #059669; }
.pg-btn-o { background: var(--bg-card-2, #f1f5f9); color: var(--pg-text); border: 1.5px solid var(--pg-border); }
.pg-btn-o:hover { background: var(--pg-border); }

.pg-note { background: var(--bg-card); border: 1px solid var(--pg-border); border-radius: 16px; padding: 16px 20px; font-size: 14.5px; font-weight: 600; color: var(--pg-text-sec); line-height: 1.6; display: flex; align-items: flex-start; gap: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
.pg-note i { font-size: 22px; color: var(--pg-accent); }
@media(max-width:600px){ .pg-wrap{padding: 16px 14px 60px;} .pg-hero{padding: 24px;} }
</style>

<div class="pg-wrap">
  
  <div class="pg-hero">
    <div class="pg-hero-inner">
      <h1>Payment Gateways</h1>
      <p>Connect your own gateway to collect <b>student fees</b> (class, event, school resource &amp; rental payments) straight into <b>your</b> account. NATOPERA never touches this money — your subscription is billed separately.</p>
    </div>
  </div>

  <?php if(session()->getFlashdata('success')): ?><div class="pg-flash ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if(session()->getFlashdata('error')): ?><div class="pg-flash err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <?php if($active): ?>
    <div class="pg-banner on">
      <div class="pg-banner-ic"><i class="ri-shield-check-line"></i></div>
      <div>Collecting fees via <b><?= esc($gateways[$active['gateway']] ?? $active['gateway']) ?></b> (<?= esc($active['mode']) ?> mode).<br><span style="font-weight:500;">Students can pay online now.</span></div>
      <form class="pg-banner-form" method="POST" action="<?= base_url('admin/payment-gateways/deactivate') ?>"><?= csrf_field() ?><button type="submit"><i class="ri-pause-circle-line"></i> Turn off online</button></form>
    </div>
  <?php else: ?>
    <div class="pg-banner off">
      <div class="pg-banner-ic"><i class="ri-information-line"></i></div>
      <div>No active gateway — students can only record <b>manual</b> payments.<br><span style="font-weight:500;">Add credentials below and click <b>Activate</b> to accept online payments.</span></div>
    </div>
  <?php endif; ?>

  <div class="pg-grid">
    <?php foreach($gateways as $key => $label):
      $r = $rows[$key] ?? null;
      $configured = $r && !empty($r['client_id']) && !empty($r['secret']);
      $isActive = $active && $active['gateway'] === $key;
      $supported = $key === 'paypal'; // others: storage ready, redirect flow coming
      $icons = ['paypal'=>'ri-paypal-fill','stripe'=>'ri-bank-card-fill','razorpay'=>'ri-currency-fill','payu'=>'ri-wallet-3-fill'];
    ?>
    <div class="pg-card <?= $isActive?'active':'' ?>">
      <div class="pg-card-hd">
        <div class="pg-card-ic"><i class="<?= $icons[$key] ?? 'ri-bank-card-fill' ?>"></i></div>
        <div class="pg-card-title"><?= esc($label) ?></div>
        <?php if($isActive): ?><span class="pg-pill live">Active</span>
        <?php elseif(!$supported): ?><span class="pg-pill soon">Coming soon</span>
        <?php elseif($configured): ?><span class="pg-pill idle">Configured</span>
        <?php else: ?><span class="pg-pill idle">Not set</span><?php endif; ?>
      </div>
      <div class="pg-card-bd">
        <form method="POST" action="<?= base_url('admin/payment-gateways/save') ?>" style="display:flex;flex-direction:column;height:100%;">
          <?= csrf_field() ?>
          <input type="hidden" name="gateway" value="<?= $key ?>">
          
          <div class="pg-fld">
            <label>Mode</label>
            <select name="mode">
              <option value="sandbox" <?= ($r['mode']??'sandbox')==='sandbox'?'selected':'' ?>>Sandbox (Testing)</option>
              <option value="live" <?= ($r['mode']??'')==='live'?'selected':'' ?>>Live (Real Money)</option>
            </select>
          </div>
          
          <div class="pg-fld">
            <label>Client ID / Key ID</label>
            <input type="text" name="client_id" value="<?= esc($r['client_id']??'') ?>" placeholder="<?= $key==='paypal'?'Axxxx…':'pk_/key…' ?>" autocomplete="off">
          </div>
          
          <div class="pg-fld">
            <label>Secret Key</label>
            <input type="password" name="secret" value="" placeholder="<?= $configured?'•••••••••••• (leave blank to keep)':'Enter secret' ?>" autocomplete="off">
          </div>
          
          <div class="pg-row2">
            <div class="pg-fld" style="margin-bottom:0;"><label>Webhook ID <span style="text-transform:none;color:var(--pg-text-sec);font-weight:600;opacity:0.6;">(opt.)</span></label><input type="text" name="webhook_id" value="<?= esc($r['webhook_id']??'') ?>"></div>
            <div class="pg-fld" style="margin-bottom:0;"><label>Webhook URL <span style="text-transform:none;color:var(--pg-text-sec);font-weight:600;opacity:0.6;">(opt.)</span></label><input type="text" name="webhook_url" value="<?= esc($r['webhook_url']??'') ?>"></div>
          </div>
          
          <?php if(!$supported): ?>
            <div class="pg-soonbox">
              <i class="ri-time-line"></i> 
              <div>You can store <?= esc($label) ?> keys now; live online checkout is being finalised. PayPal is fully live today.</div>
            </div>
          <?php endif; ?>
          
          <div class="pg-actions">
            <button class="pg-btn pg-btn-p" type="submit"><i class="ri-save-line"></i> Save</button>
            <?php if($supported && $configured && !$isActive): ?>
              <button class="pg-btn pg-btn-g" type="submit" formaction="<?= base_url('admin/payment-gateways/activate') ?>"><i class="ri-check-line"></i> Activate</button>
            <?php endif; ?>
            <?php if($key==='paypal' && $configured): ?>
              <button class="pg-btn pg-btn-o" type="submit" formaction="<?= base_url('admin/payment-gateways/test') ?>"><i class="ri-plug-line"></i> Test</button>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="pg-note">
    <i class="ri-lock-2-line"></i> 
    <div>Keys are stored securely on your NATOPERA database and used only to collect your fees. For production, use <b>Live</b> mode with credentials from your own gateway dashboard. Never share your Secret Key with anyone.</div>
  </div>
</div>
<?= $this->endSection() ?>
