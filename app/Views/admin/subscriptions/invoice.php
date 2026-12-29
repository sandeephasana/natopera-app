<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoice <?= esc($title) ?></title>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;display:flex;justify-content:center;padding:30px 20px 60px;}
.inv{background:#fff;width:100%;max-width:720px;border-radius:20px;border:1px solid #e5e7eb;padding:48px 52px;box-shadow:0 4px 30px rgba(17, 24, 39,.1);}
.logo-area{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:40px;}
.brand{font-size:28px;font-weight:900;background:linear-gradient(135deg,#111111,#2b2f36);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.inv-no{font-size:15px;font-weight:700;color:#000;text-align:right;}
.inv-no span{display:block;font-size:26px;font-weight:900;color:#111111;}
.section-title{font-size:12px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.9px;margin-bottom:6px;}
.detail-val{font-size:16px;font-weight:700;color:#111111;line-height:1.5;}
.detail-sub{font-size:14px;color:#000;}
.divider{height:1px;background:#f1f2f4;margin:28px 0;}
.line-table{width:100%;border-collapse:collapse;}
.line-table th{font-size:12px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.8px;padding:0 0 10px;border-bottom:2px solid #e0f2fe;}
.line-table td{padding:14px 0;border-bottom:1px solid #f5f6f8;font-size:15px;color:#374151;}
.line-table td.r{text-align:right;font-weight:700;}
.total-row{display:flex;justify-content:flex-end;margin-top:20px;}
.total-box{background:linear-gradient(135deg,#e0f2fe,#f1f5f9);border-radius:16px;padding:18px 28px;text-align:right;}
.total-lbl{font-size:14px;font-weight:700;color:#000;margin-bottom:4px;}
.total-val{font-size:30px;font-weight:900;color:#111111;}
.status-badge{display:inline-block;border-radius:8px;padding:4px 12px;font-size:14px;font-weight:800;}
.footer-note{margin-top:40px;font-size:13px;color:#94a3b8;text-align:center;line-height:1.6;}
.no-print{position:fixed;top:20px;right:20px;display:flex;gap:8px;z-index:10;}
.btn{padding:9px 16px;border-radius:10px;font-size:15px;font-weight:700;border:none;cursor:pointer;font-family:inherit;}
@media print{.no-print{display:none!important;}body{background:#fff;padding:0;}}.inv{box-shadow:none;}
/* V5.8.100 phones: full-width paper, header and parties stacked, the line item as a labelled card */
@media screen and (max-width:600px){
  body{padding:64px 10px 30px;display:block;}
  .inv{padding:22px 18px;border-radius:20px;}
  .logo-area{flex-direction:column;gap:12px;margin-bottom:24px;}
  .inv-no{text-align:left;}
  .logo-area + div, .inv > div[style*="grid-template-columns"]{display:grid!important;grid-template-columns:1fr!important;gap:16px!important;}
  .line-table thead{display:none;}
  .line-table, .line-table tbody, .line-table tr{display:block;width:100%;}
  .line-table td{display:flex;justify-content:space-between;gap:14px;padding:9px 0;text-align:right!important;}
  .line-table td:first-child{display:block;text-align:left!important;font-size:16px;}
  .line-table td:nth-child(2)::before{content:'Period';}
  .line-table td:nth-child(3)::before{content:'Billing cycle';}
  .line-table td:nth-child(4)::before{content:'Amount';}
  .line-table td::before{font-size:12.5px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.6px;text-align:left;}
  .total-row{justify-content:stretch;} .total-box{width:100%;}
  .no-print{top:10px;right:10px;left:10px;justify-content:flex-end;}
}
</style>
</head>
<body>
<div class="no-print">
  <button class="btn" style="background:#0284c7;color:#fff;" onclick="window.print()"><i class="ri-printer-line"></i> Print / Save PDF</button>
  <a href="<?= base_url('admin/subscriptions') ?>" data-back class="btn" style="background:#f3f4f6;color:#374151;text-decoration:none;">← Back</a>
</div>

<div class="inv">
  <div class="logo-area">
    <div>
      <div class="brand">NATOPERA</div>
      <div style="font-size:14px;color:#000;margin-top:4px;">Subscription Invoice</div>
    </div>
    <div class="inv-no">
      Invoice<span>#<?= str_pad($sub['id'], 6, '0', STR_PAD_LEFT) ?></span>
      <div style="font-size:14px;font-weight:600;color:#000;margin-top:4px;">Issued: <?= date('d M Y', strtotime($sub['started_at'])) ?></div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:28px;">
    <div>
      <div class="section-title">Billed To</div>
      <div class="detail-val"><?= esc($tenant['name'] ?? '—') ?></div>
      <div class="detail-sub"><?= esc($tenant['email'] ?? '') ?></div>
      <?php if(!empty($tenant['city'])): ?><div class="detail-sub"><?= esc($tenant['city']) ?></div><?php endif; ?>
      <div class="detail-sub" style="text-transform:capitalize;"><?= esc($tenant['type'] ?? '') ?></div>
    </div>
    <div style="text-align:right;">
      <div class="section-title">Issued By</div>
      <div class="detail-val">NATOPERA Platform</div>
      <div class="detail-sub">Subscription Billing</div>
      <?php
        $ss = \Config\Database::connect()->table('nato_system_settings')
              ->whereIn('setting_key',['support_email','platform_name'])->get()->getResultArray();
        $settings = array_column($ss,'value','setting_key');
        if(!empty($settings['support_email'])): ?>
      <div class="detail-sub"><?= esc($settings['support_email']) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="divider"></div>

  <table class="line-table">
    <thead>
      <tr>
        <th style="text-align:left;">Description</th>
        <th style="text-align:center;">Period</th>
        <th style="text-align:center;">Billing Cycle</th>
        <th style="text-align:right;">Amount</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>
          <strong><?= esc($plan['name'] ?? 'Subscription Plan') ?></strong><br>
          <span style="font-size:13px;color:#94a3b8;">Subscription for <?= esc($tenant['name'] ?? '') ?></span>
        </td>
        <td style="text-align:center;">
          <?= date('d M Y', strtotime($sub['started_at'])) ?><br>
          <span style="font-size:13px;color:#000;">→ <?= $sub['expires_at'] ? date('d M Y', strtotime($sub['expires_at'])) : 'No expiry' ?></span>
        </td>
        <td style="text-align:center;text-transform:capitalize;"><?= esc($sub['billing_cycle']) ?></td>
        <td class="r">$<?= number_format($sub['amount_paid'], 2) ?></td>
      </tr>
    </tbody>
  </table>

  <div class="total-row">
    <div class="total-box">
      <div class="total-lbl">Total Paid</div>
      <div class="total-val">$<?= number_format($sub['amount_paid'], 2) ?></div>
      <div style="font-size:13px;color:#94a3b8;margin-top:4px;">USD</div>
    </div>
  </div>

  <?php if (!empty($sub['payment_ref'])): ?>
  <div style="margin-top:24px;padding:12px 16px;background:#f7f8fa;border-radius:12px;font-size:14px;">
    <strong style="color:#000;">Payment Reference:</strong>
    <span style="color:#111111;margin-left:8px;"><?= esc($sub['payment_ref']) ?></span>
  </div>
  <?php endif; ?>

  <div style="margin-top:20px;display:flex;align-items:center;gap:10px;">
    <span class="section-title" style="margin-bottom:0;">Status:</span>
    <?php
      $sc = $sub['status']==='active'?'background:#d1fae5;color:#065f46;':($sub['status']==='expired'?'background:#fee2e2;color:#b91c1c;':'background:#f3f4f6;color:#000;');
    ?>
    <span class="status-badge" style="<?= $sc ?>"><?= ucfirst($sub['status']) ?></span>
  </div>

  <div class="divider"></div>

  <div class="footer-note">
    Thank you for being part of NATOPERA.<br>
    This invoice was generated automatically. For questions, please contact support.
  </div>
</div>
<script src="<?= base_url('assets/js/back-nav.js?v=' . @filemtime(FCPATH . 'assets/js/back-nav.js')) ?>" data-base="<?= esc(base_url(), 'attr') ?>" data-role="<?= esc((string) session()->get('user_role'), 'attr') ?>" data-rental="<?= session()->get('is_rental') ? '1' : '0' ?>"></script>
</body>
</html>
