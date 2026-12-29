<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;gap:12px;margin-bottom:8px;flex-wrap:wrap;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:3px 0 0;}
.back-btn{display:inline-flex;align-items:center;gap:5px;padding:8px 14px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:14px;font-weight:700;color:#374151;text-decoration:none;flex-shrink:0;}
.back-btn:hover{border-color:#0284c7;color:#0284c7;}

.mode-banner{background:#fffbeb;border:1px solid #fcd34d;border-radius:14px;padding:14px 18px;margin:18px 0;display:flex;align-items:center;gap:12px;max-width:900px;}
.mode-banner.live{background:#ecfdf5;border-color:#6ee7b7;}
.mode-banner .ic{font-size:24px;}
.mode-banner .t{font-size:15px;font-weight:800;color:#111111;}
.mode-banner .s{font-size:14px;color:#000;margin-top:2px;}

.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;max-width:900px;margin-bottom:24px;}
.gw{background:#fff;border-radius:18px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);padding:18px;}
.gw-hd{display:flex;align-items:center;gap:10px;margin-bottom:14px;}
.gw-icon{width:42px;height:42px;border-radius:12px;background:#f0f9ff;display:flex;align-items:center;justify-content:center;font-size:22px;color:#0284c7;}
.gw-name{font-size:17px;font-weight:800;color:#111111;}
.gw-method{font-size:13px;color:#000;}
.gw-row{display:flex;justify-content:space-between;align-items:center;padding:6px 0;font-size:14px;color:#000;}
.gw-row .v{font-weight:700;color:#374151;}
.pill{border-radius:20px;padding:3px 11px;font-size:12px;font-weight:800;}
.p-on{background:#d1fae5;color:#065f46;}
.p-off{background:#f3f4f6;color:#000;}
.p-ready{background:#d1fae5;color:#065f46;}
.p-keys{background:#fef3c7;color:#92400e;}
.cur-tags{display:flex;flex-wrap:wrap;gap:4px;}
.cur-tag{background:#f3f4f6;color:#4b5563;border-radius:5px;padding:1px 7px;font-size:12px;font-weight:700;}
.keys-list{margin:8px 0 0;padding-left:16px;}
.keys-list li{font-size:13px;color:#000;font-family:monospace;}

.manual-card{background:#fff;border-radius:18px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);padding:18px 22px;max-width:900px;}
.manual-card h3{font-size:16px;font-weight:800;color:#111111;margin:0 0 12px;}
.manual-tags{display:flex;flex-wrap:wrap;gap:8px;}
.manual-tag{background:#f0f9ff;color:#0369a1;border-radius:8px;padding:6px 12px;font-size:14px;font-weight:700;}
.note{font-size:14px;color:#000;background:#f9fafb;border-radius:10px;padding:12px 14px;margin-top:16px;max-width:900px;line-height:1.6;}
.note code{background:#eff6ff;padding:1px 6px;border-radius:5px;font-size:13px;}
</style>

<div class="pg">
    <div class="pg-hd">
        <a data-back href="<?= base_url('admin/payments') ?>" class="back-btn"><i class="ri-arrow-left-line"></i> Payments</a>
        <div>
            <h1 class="pg-title">Payment Gateways<?= help_button('admin.payments.gateways') ?></h1>
            <p class="pg-sub">Step 29 — Online payment gateway configuration &amp; status</p>
        </div>
    </div>

    <!-- Mode banner -->
    <div class="mode-banner <?= $mode === 'live' ? 'live' : '' ?>">
        <div class="ic"><?= $mode === 'live' ? '🟢' : '🧪' ?></div>
        <div>
            <div class="t">Gateways running in <?= strtoupper($mode) ?> mode</div>
            <div class="s">
                <?php if ($mode === 'live'): ?>
                    Live charges are active for configured gateways.
                <?php else: ?>
                    Charges are simulated — a test reference is generated and the invoice is settled, but no real money moves. Default currency: <?= esc($currency) ?>.
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Gateway cards -->
    <div class="grid">
        <?php foreach ($gateways as $g): ?>
        <div class="gw">
            <div class="gw-hd">
                <div class="gw-icon"><i class="<?= esc($g['icon']) ?>"></i></div>
                <div>
                    <div class="gw-name"><?= esc($g['label']) ?></div>
                    <div class="gw-method">method: <?= esc($g['method']) ?></div>
                </div>
            </div>
            <div class="gw-row">
                <span>Enabled</span>
                <span class="pill <?= $g['enabled'] ? 'p-on' : 'p-off' ?>"><?= $g['enabled'] ? 'On' : 'Off' ?></span>
            </div>
            <div class="gw-row">
                <span>Credentials</span>
                <span class="pill <?= $g['configured'] ? 'p-ready' : 'p-keys' ?>"><?= $g['configured'] ? 'Configured' : 'Keys needed' ?></span>
            </div>
            <div class="gw-row" style="align-items:flex-start;">
                <span>Currencies</span>
                <span class="cur-tags">
                    <?php foreach ($g['currencies'] as $c): ?><span class="cur-tag"><?= esc($c) ?></span><?php endforeach; ?>
                </span>
            </div>
            <?php if (!$g['configured']): ?>
            <ul class="keys-list">
                <?php foreach ($g['keys'] as $k): ?><li><?= esc($k) ?></li><?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Manual methods -->
    <div class="manual-card">
        <h3>Manual / Offline Methods (always available)</h3>
        <div class="manual-tags">
            <?php foreach ($manual as $label): ?><span class="manual-tag"><?= esc($label) ?></span><?php endforeach; ?>
        </div>
    </div>

    <div class="note">
        <strong>Going live:</strong> add the vendor SDK via Composer, set the gateway keys in your <code>.env</code>
        (e.g. <code>RAZORPAY_KEY_ID</code>, <code>RAZORPAY_KEY_SECRET</code>), then set
        <code>$mode = 'live'</code> in <code>app/Config/PaymentGateways.php</code> and implement
        <code>chargeLive()</code> in <code>PaymentGatewayService</code>. Until then, enabled gateways operate in test mode.
    </div>
</div>
<?= $this->endSection() ?>
