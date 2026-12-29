<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
$logo    = $school['logo'] ?? null;
$hasLogo = $logo && is_file(FCPATH . ltrim($logo, '/'));
$qr      = $school['payment_qr'] ?? null;
$hasQr   = $qr && is_file(FCPATH . ltrim($qr, '/'));
$sig     = $school['signature_image'] ?? null;
$hasSig  = $sig && is_file(FCPATH . ltrim($sig, '/'));
$countries = $countries ?? [];
$states    = $states ?? [];

// Country dialling codes for phone inputs.
$countryCodes = [
    '+1'   => '+1 (US/CA)',  '+44'  => '+44 (UK)',    '+91'  => '+91 (India)',
    '+61'  => '+61 (AU)',    '+64'  => '+64 (NZ)',     '+353' => '+353 (IE)',
    '+27'  => '+27 (ZA)',    '+971' => '+971 (UAE)',   '+65'  => '+65 (SG)',
    '+60'  => '+60 (MY)',    '+63'  => '+63 (PH)',     '+92'  => '+92 (PK)',
    '+880' => '+880 (BD)',   '+94'  => '+94 (LK)',     '+977' => '+977 (NP)',
];
$ccOptions = function (string $selected) use ($countryCodes): string {
    $h = '';
    foreach ($countryCodes as $code => $label) {
        $h .= '<option value="' . esc($code, 'attr') . '"' . ($selected === $code ? ' selected' : '') . '>' . esc($label) . '</option>';
    }
    return $h;
};

$languages = ['English', 'Spanish', 'Hindi', 'Telugu', 'Tamil', 'Kannada', 'Malayalam', 'Marathi', 'Gujarati', 'Bengali', 'French'];
$savedLang = $school['language'] ?? 'English';
$schoolType = $school['school_type'] ?? '';
$heroMeta = array_filter([
    $school['email'] ?? null,
    !empty($school['phone']) ? trim(($school['phone_country_code'] ?? '') . ' ' . $school['phone']) : null,
    $school['city'] ?? null,
]);
?>
<style>
.sp{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:20px 24px 60px;color:#111111;}
.sp-wrap{max-width:980px;}
/* hero */
.sp-hero{display:flex;align-items:center;gap:18px;background:var(--accent-grad);border-radius:18px;padding:20px 24px;color:#fff;box-shadow:0 12px 30px rgba(17,17,17,.25);margin-bottom:16px;}
.sp-hero .av{width:72px;height:72px;border-radius:18px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.35);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:900;overflow:hidden;flex:0 0 auto;}
.sp-hero .av img{width:100%;height:100%;object-fit:contain;background:#fff;}
.sp-hero h2{font-size:23px;font-weight:900;margin:0;color:#fff;line-height:1.15;}
.sp-hero .htype{display:inline-block;margin-top:5px;font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;background:rgba(255,255,255,.18);border-radius:20px;padding:3px 10px;}
.sp-hero .meta{font-size:14.5px;color:rgba(255,255,255,.88);margin-top:8px;display:flex;gap:16px;flex-wrap:wrap;}
.sp-hero .meta span{display:inline-flex;align-items:center;gap:5px;}
.btn-hero{margin-left:auto;background:#fff;border:none;color:#0369a1;border-radius:11px;padding:11px 20px;font-weight:800;font-size:15px;cursor:pointer;display:inline-flex;align-items:center;gap:7px;font-family:inherit;box-shadow:0 4px 14px rgba(0,0,0,.12);}
.btn-hero:hover{transform:translateY(-1px);}
@media(max-width:640px){.sp-hero{flex-wrap:wrap;}.btn-hero{margin-left:0;width:100%;justify-content:center;}}
/* tabs */
.tabs{display:flex;gap:4px;background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:6px;margin-bottom:18px;overflow-x:auto;box-shadow:0 2px 12px rgba(17, 24, 39,.05);}
.tab{flex:1;min-width:130px;border:none;background:transparent;color:#000;font-family:inherit;font-size:14.5px;font-weight:800;padding:11px 14px;border-radius:10px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap;transition:.15s;}
.tab:hover{color:#0369a1;}
.tab.active{background:var(--accent-grad);color:#fff;box-shadow:0 4px 12px rgba(17,17,17,.25);}
.tab-pane{display:none;}
.tab-pane.active{display:block;animation:spfade .2s ease;}
@keyframes spfade{from{opacity:0;transform:translateY(5px);}to{opacity:1;transform:none;}}
/* cards & fields */
.card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 2px 12px rgba(17, 24, 39,.05);margin-bottom:18px;width:100%;box-sizing:border-box;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;font-size:15.5px;font-weight:800;display:flex;align-items:center;gap:9px;}
.card-hd .hint{margin-left:auto;font-size:13px;font-weight:600;color:#000;}
.bd{padding:22px;}
.logo-row{display:flex;align-items:center;gap:16px;margin-bottom:20px;}
.logo-prev{width:84px;height:84px;border-radius:16px;background:linear-gradient(135deg,#e0f2fe,#7dd3fc);display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:900;color:#0369a1;overflow:hidden;flex:0 0 auto;border:1px solid #e8eaee;}
.logo-prev img{width:100%;height:100%;object-fit:contain;background:#fff;}
.img-prev-sm{width:64px;height:64px;border-radius:10px;background:#f5f6f8;display:flex;align-items:center;justify-content:center;overflow:hidden;flex:0 0 auto;border:1px solid #e8eaee;}
.img-prev-sm img{width:100%;height:100%;object-fit:contain;}
.fld{margin-bottom:15px;}
.fld label{display:block;font-size:13.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;}
.fld .req{color:#ef4444;}
.fld input,.fld select,.fld textarea{width:100%;border:1px solid #d9dde3;border-radius:10px;padding:10px 12px;font-size:15.5px;font-family:inherit;box-sizing:border-box;background:#fff;transition:border-color .15s,box-shadow .15s;}
.fld input:focus,.fld select:focus,.fld textarea:focus{outline:none;border-color:#38bdf8;box-shadow:0 0 0 3px rgba(56, 189, 248,.12);}
.fld textarea{resize:vertical;min-height:84px;line-height:1.55;}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:14px;}@media(max-width:600px){.row2{grid-template-columns:1fr;}}
.row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;}@media(max-width:600px){.row3{grid-template-columns:1fr;}}
.phone-row{display:grid;grid-template-columns:140px 1fr;gap:8px;}
.section-label{font-size:13px;font-weight:800;color:#0369a1;text-transform:uppercase;letter-spacing:.6px;margin:20px 0 12px;padding-top:16px;border-top:1px dashed #e8eaee;display:flex;align-items:center;gap:6px;}
.section-label:first-child{border-top:none;padding-top:0;margin-top:0;}
.note{background:#f3f4f6;border:1px solid #e8eaee;border-radius:10px;padding:11px 14px;font-size:14px;color:#6b7185;margin-top:6px;line-height:1.5;}
.tmpl-hint{font-size:13px;font-weight:600;color:#000;text-transform:none;letter-spacing:0;}
/* sticky save bar */
.save-bar{position:sticky;bottom:0;display:flex;justify-content:flex-end;gap:10px;padding:14px 0 2px;background:linear-gradient(transparent,#f5f6f8 45%);}
.btn{display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:11px;padding:12px 24px;font-size:15.5px;font-weight:800;cursor:pointer;font-family:inherit;box-shadow:0 6px 18px rgba(17,17,17,.28);}
.btn:hover{transform:translateY(-1px);}
.flash{border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;display:flex;align-items:center;gap:8px;}
/* ── Dark mode (theme sets html[data-bs-theme="dark"]) ─────────────────── */
html[data-bs-theme="dark"] .sp{background:#141517;color:#e6edf2;}
html[data-bs-theme="dark"] .sp .card{background:#1c1e22;border-color:#2f333b;box-shadow:0 2px 14px rgba(0,0,0,.28);}
html[data-bs-theme="dark"] .sp .card-hd{border-bottom-color:#2f333b;color:#f3f4f6;}
html[data-bs-theme="dark"] .sp .card-hd .hint{color:#858b96;}
html[data-bs-theme="dark"] .sp .tabs{background:#1c1e22;border-color:#2f333b;}
html[data-bs-theme="dark"] .sp .tab{color:#a3a8b3;}
html[data-bs-theme="dark"] .sp .tab:hover{color:#7dd3fc;}
html[data-bs-theme="dark"] .sp .fld label{color:#a3a8b3;}
html[data-bs-theme="dark"] .sp .fld input,
html[data-bs-theme="dark"] .sp .fld select,
html[data-bs-theme="dark"] .sp .fld textarea{background:#24262c;border-color:#363a42;color:#e9ebee;}
html[data-bs-theme="dark"] .sp .fld input::placeholder,
html[data-bs-theme="dark"] .sp .fld textarea::placeholder{color:#7a8089;}
html[data-bs-theme="dark"] .sp .section-label{border-top-color:#2f333b;}
html[data-bs-theme="dark"] .sp .note{background:#1f2126;border-color:#2f333b;color:#a3a8b3;}
html[data-bs-theme="dark"] .sp .tmpl-hint{color:#858b96;}
html[data-bs-theme="dark"] .sp .logo-prev{background:linear-gradient(135deg,#2f5363,#4b7f97);color:#eaf2f8;border-color:#363a42;}
html[data-bs-theme="dark"] .sp .img-prev-sm{background:#202328;border-color:#363a42;}
html[data-bs-theme="dark"] .sp .save-bar{background:transparent;}
</style>
<div class="sp">
 <div class="sp-wrap">

  <form method="POST" action="<?= base_url('admin/school-settings/save') ?>" enctype="multipart/form-data" id="schoolForm">
    <?= csrf_field() ?>

    <!-- ── Hero ─────────────────────────────────────────────────────────── -->
    <div class="sp-hero">
      <div class="av">
        <?php if($hasLogo): ?><img src="<?= base_url($logo) ?>" alt="logo"><?php else: ?><?= esc(strtoupper(substr($school['name'] ?? 'S', 0, 1))) ?><?php endif; ?>
      </div>
      <div>
        <h2><?= esc($school['name'] ?? 'School Profile') ?></h2>
        <?php if($schoolType !== ''): ?><span class="htype"><?= esc($schoolType) ?></span><?php endif; ?>
        <?php if($heroMeta): ?>
          <div class="meta">
            <?php if(!empty($school['email'])): ?><span><i class="ri-mail-line"></i> <?= esc($school['email']) ?></span><?php endif; ?>
            <?php if(!empty($school['phone'])): ?><span><i class="ri-phone-line"></i> <?= esc(trim(($school['phone_country_code'] ?? '') . ' ' . $school['phone'])) ?></span><?php endif; ?>
            <?php if(!empty($school['city'])): ?><span><i class="ri-map-pin-line"></i> <?= esc($school['city']) ?></span><?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
      <button class="btn-hero" type="submit"><i class="ri-save-line"></i> Save Profile</button>
    </div>

    <?php if(session()->getFlashdata('success')): ?><div class="flash" style="background:#d1fae5;color:#065f46;"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
    <?php if(session()->getFlashdata('error')): ?><div class="flash" style="background:#fee2e2;color:#b91c1c;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

    <!-- ── Tabs ─────────────────────────────────────────────────────────── -->
    <div class="tabs">
      <button type="button" class="tab active" data-tab="t-details"><i class="ri-building-line"></i> School Details</button>
      <button type="button" class="tab" data-tab="t-contacts"><i class="ri-contacts-line"></i> Contacts</button>
      <button type="button" class="tab" data-tab="t-payment"><i class="ri-secure-payment-line"></i> Payment</button>
      <button type="button" class="tab" data-tab="t-templates"><i class="ri-file-list-3-line"></i> Templates</button>
    </div>

    <!-- ── School Details ───────────────────────────────────────────────── -->
    <div id="t-details" class="tab-pane active">
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-building-line" style="color:#0369a1;"></i> School Details</div>
        <div class="bd">
          <div class="logo-row">
            <div class="logo-prev" id="logoPreview">
              <?php if($hasLogo): ?><img src="<?= base_url($logo) ?>" alt="logo" id="logoImg"><?php else: ?><span id="logoInitial"><?= esc(strtoupper(substr($school['name'] ?? 'S', 0, 1))) ?></span><?php endif; ?>
            </div>
            <div style="flex:1;">
              <div class="fld" style="margin-bottom:6px;"><label>School Logo</label><input type="file" name="logo" accept="image/*" onchange="previewImg(this,'logoPreview','logoImg','logoInitial')"></div>
              <div class="note"><i class="ri-information-line"></i> Square or wide PNG with transparent background, up to ~1&nbsp;MB. Used in emails &amp; the portal header.</div>
            </div>
          </div>

          <div class="row2">
            <div class="fld"><label>School Name <span class="req">*</span></label><input type="text" name="name" value="<?= esc($school['name'] ?? '') ?>" required></div>
            <div class="fld"><label>School Type</label><input type="text" name="school_type" value="<?= esc($schoolType) ?>" placeholder="e.g. Dance School, Music Academy"></div>
          </div>
          <div class="row2">
            <div class="fld"><label>Contact First Name <span class="req">*</span></label><input type="text" name="contact_first_name" value="<?= esc($school['contact_first_name'] ?? '') ?>" required></div>
            <div class="fld"><label>Contact Last Name <span class="req">*</span></label><input type="text" name="contact_last_name" value="<?= esc($school['contact_last_name'] ?? '') ?>" required></div>
          </div>
          <div class="row2">
            <div class="fld">
              <label>Language</label>
              <select name="language">
                <?php foreach($languages as $lng): ?>
                  <option value="<?= esc($lng, 'attr') ?>"<?= $savedLang === $lng ? ' selected' : '' ?>><?= esc($lng) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="fld"><label>Website URL</label><input type="text" name="website" value="<?= esc($school['website'] ?? '') ?>" placeholder="https://…"></div>
          </div>
          <div class="row2">
            <div class="fld">
              <label>Phone Number</label>
              <?= phone_field(['name'=>'phone','value'=>$school['phone']??'','cc'=>$school['phone_country_code']??'']) ?>
            </div>
            <div class="fld"><label>Email Address</label><input type="email" name="email" value="<?= esc($school['email'] ?? '') ?>"></div>
          </div>

          <div class="fld"><label>Address</label><input type="text" name="address" value="<?= esc($school['address'] ?? '') ?>"></div>
          <div class="row3">
            <div class="fld">
              <label>Country</label>
              <select name="country_id" id="countrySelect" onchange="filterStates()">
                <option value="">— Select —</option>
                <?php foreach($countries as $c): ?>
                  <option value="<?= (int) $c['id'] ?>"<?= (int)($school['country_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= esc($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="fld">
              <label>State</label>
              <select name="state_id" id="stateSelect">
                <option value="">— Select —</option>
                <?php foreach($states as $s): ?>
                  <option value="<?= (int) $s['id'] ?>" data-country="<?= (int) $s['country_id'] ?>"<?= (int)($school['state_id'] ?? 0) === (int) $s['id'] ? ' selected' : '' ?>><?= esc($s['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="fld"><label>City</label><input type="text" name="city" value="<?= esc($school['city'] ?? '') ?>"></div>
          </div>
          <div class="row2">
            <div class="fld"><label>Zipcode</label><input type="text" name="zip" value="<?= esc($school['zip'] ?? '') ?>" placeholder="75028"></div>
            <div class="fld"><label>Google Maps Link</label><input type="url" name="google_maps_link" value="<?= esc($school['google_maps_link'] ?? '') ?>" placeholder="https://maps.google.com/…"></div>
          </div>
          <div class="fld" style="margin-bottom:0;"><label>Description</label><textarea name="description" placeholder="A short description of your school"><?= esc($school['description'] ?? '') ?></textarea></div>
        </div>
      </div>
    </div>

    <!-- ── Contacts ─────────────────────────────────────────────────────── -->
    <div id="t-contacts" class="tab-pane">
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-contacts-line" style="color:#0369a1;"></i> Alternative Contact Details
          <span class="hint">An optional backup contact</span>
        </div>
        <div class="bd">
          <div class="row2">
            <div class="fld"><label>First Name</label><input type="text" name="alt_contact_first_name" value="<?= esc($school['alt_contact_first_name'] ?? '') ?>"></div>
            <div class="fld"><label>Last Name</label><input type="text" name="alt_contact_last_name" value="<?= esc($school['alt_contact_last_name'] ?? '') ?>"></div>
          </div>
          <div class="row2">
            <div class="fld">
              <label>Phone Number</label>
              <?= phone_field(['name'=>'alt_contact_phone','value'=>$school['alt_contact_phone']??'','cc'=>$school['alt_contact_country_code']??'','cc_name'=>'alt_contact_country_code']) ?>
            </div>
            <div class="fld" style="margin-bottom:0;"><label>Email Address</label><input type="email" name="alt_contact_email" value="<?= esc($school['alt_contact_email'] ?? '') ?>"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Payment ──────────────────────────────────────────────────────── -->
    <div id="t-payment" class="tab-pane">
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-secure-payment-line" style="color:#0369a1;"></i> Payment Information
          <span class="hint">Shown to students during manual payment</span>
        </div>
        <div class="bd">
          <div class="row2">
            <div class="fld">
              <label>Payment URL <span class="tmpl-hint">— students &amp; parents</span></label>
              <input type="url" name="payment_url" value="<?= esc($school['payment_url'] ?? '') ?>" placeholder="https://venmo.com/your-school">
            </div>
            <div class="fld">
              <label>Affiliate Payment URL <span class="tmpl-hint">— affiliates</span></label>
              <input type="url" name="affiliate_payment_url" value="<?= esc($school['affiliate_payment_url'] ?? '') ?>" placeholder="https://…">
            </div>
          </div>

          <div class="section-label mt-4"><i class="ri-building-2-line"></i> Affiliate Billing Payment Info <span class="tmpl-hint">— shown to affiliate admins on their invoices</span></div>
          <div class="fld">
            <label>Affiliate Bank / Transfer Details</label>
            <textarea name="aff_bank_details" placeholder="Account name, routing number, bank name, Zelle handle…"><?= esc($school['aff_bank_details'] ?? '') ?></textarea>
          </div>
          <div class="fld">
            <label>Affiliate Payment Instructions</label>
            <textarea name="aff_payment_instructions" placeholder="e.g. Transfer to Chase Zelle payments@school.com, include your invoice number."><?= esc($school['aff_payment_instructions'] ?? '') ?></textarea>
          </div>
          <?php $affQr = $school['aff_payment_qr'] ?? null; $hasAffQr = !empty($affQr); ?>
          <div class="section-label"><i class="ri-qr-code-line"></i> Affiliate Payment QR Code</div>
          <div class="logo-row" style="margin-bottom:8px;">
            <div class="img-prev-sm" id="affQrPreview">
              <?php if($hasAffQr): ?><img src="<?= base_url($affQr) ?>" alt="Affiliate QR" id="affQrImg"><?php else: ?><i class="ri-qr-code-line" style="font-size:26px;color:#7dd3fc;" id="affQrIcon"></i><?php endif; ?>
            </div>
            <div style="flex:1;">
              <div class="fld" style="margin-bottom:6px;"><label>Upload Affiliate QR Code</label><input type="file" name="aff_payment_qr" accept="image/*" onchange="previewImg(this,'affQrPreview','affQrImg','affQrIcon')"></div>
              <div class="note"><i class="ri-information-line"></i> Affiliates see this when viewing their invoices. Use a high-resolution QR of your Zelle/Venmo/CashApp.</div>
            </div>
          </div>

          <!-- ─── Rental Affiliate Payment Details ─── -->
          <div class="section-label mt-4" style="margin-top:20px;"><i class="ri-home-office-line"></i> Rental Affiliate Payment Details <span class="tmpl-hint">— shown to rental affiliates on their rental invoices</span></div>
          <div class="fld">
            <label>Rental Payment URL</label>
            <input type="url" name="rental_payment_url" value="<?= esc($school['rental_payment_url'] ?? '') ?>" placeholder="https://…">
          </div>
          <div class="fld">
            <label>Rental Bank / Transfer Details</label>
            <textarea name="rental_bank_details" placeholder="Account name, routing number, bank name, Zelle handle…"><?= esc($school['rental_bank_details'] ?? '') ?></textarea>
          </div>
          <div class="fld">
            <label>Rental Payment Instructions</label>
            <textarea name="rental_payment_instructions" placeholder="e.g. Transfer to Chase Zelle rentals@school.com, include your invoice number."><?= esc($school['rental_payment_instructions'] ?? '') ?></textarea>
          </div>
          <?php $rentalQr = $school['rental_payment_qr'] ?? null; $hasRentalQr = !empty($rentalQr); ?>
          <div class="section-label"><i class="ri-qr-code-line"></i> Rental Payment QR Code</div>
          <div class="logo-row" style="margin-bottom:8px;">
            <div class="img-prev-sm" id="rentalQrPreview">
              <?php if($hasRentalQr): ?><img src="<?= base_url($rentalQr) ?>" alt="Rental QR" id="rentalQrImg"><?php else: ?><i class="ri-qr-code-line" style="font-size:26px;color:#7dd3fc;" id="rentalQrIcon"></i><?php endif; ?>
            </div>
            <div style="flex:1;">
              <div class="fld" style="margin-bottom:6px;"><label>Upload Rental Payment QR Code</label><input type="file" name="rental_payment_qr" accept="image/*" onchange="previewImg(this,'rentalQrPreview','rentalQrImg','rentalQrIcon')"></div>
              <div class="note"><i class="ri-information-line"></i> Rental affiliates see this when viewing their invoices. Use a high-resolution QR of your Zelle/Venmo/CashApp.</div>
            </div>
          </div>

          <div class="fld">
            <label>Payment Instructions</label>
            <textarea name="payment_instructions" placeholder="e.g. Send payment via Zelle to payments@school.com. Include your name and invoice number in the notes."><?= esc($school['payment_instructions'] ?? '') ?></textarea>
          </div>

          <div class="section-label"><i class="ri-bank-line"></i> Bank / Transfer Details</div>
          <div class="fld">
            <label>Bank Details</label>
            <textarea name="bank_details" placeholder="Account name, account number, routing number, bank name…"><?= esc($school['bank_details'] ?? '') ?></textarea>
          </div>
          <div class="row2">
            <div class="fld"><label>Zelle</label><input type="text" name="zelle_details" value="<?= esc($school['zelle_details'] ?? '') ?>" placeholder="Email or phone for Zelle"></div>
            <div class="fld"><label>UPI</label><input type="text" name="upi_details" value="<?= esc($school['upi_details'] ?? '') ?>" placeholder="UPI ID (e.g. school@upi)"></div>
          </div>

          <div class="section-label"><i class="ri-qr-code-line"></i> Payment QR Code</div>
          <div class="logo-row" style="margin-bottom:8px;">
            <div class="img-prev-sm" id="qrPreview">
              <?php if($hasQr): ?><img src="<?= base_url($qr) ?>" alt="QR" id="qrImg"><?php else: ?><i class="ri-qr-code-line" style="font-size:26px;color:#7dd3fc;" id="qrIcon"></i><?php endif; ?>
            </div>
            <div style="flex:1;">
              <div class="fld" style="margin-bottom:6px;"><label>Upload QR Code</label><input type="file" name="payment_qr" accept="image/*" onchange="previewImg(this,'qrPreview','qrImg','qrIcon')"></div>
              <div class="note"><i class="ri-information-line"></i> Students see this when they choose manual payment. Use a high-resolution screenshot of your Zelle/Venmo/CashApp QR.</div>
            </div>
          </div>

          <div class="section-label"><i class="ri-customer-service-2-line"></i> Payment Contact</div>
          <div class="row2">
            <div class="fld"><label>Contact Name</label><input type="text" name="payment_contact_name" value="<?= esc($school['payment_contact_name'] ?? '') ?>" placeholder="Finance Team"></div>
            <div class="fld">
              <label>Contact Phone</label>
              <?= phone_field(['name'=>'payment_contact_phone','value'=>$school['payment_contact_phone']??'','cc'=>$school['payment_contact_country_code']??'','cc_name'=>'payment_contact_country_code']) ?>
            </div>
          </div>

          <div class="section-label"><i class="ri-edit-2-line"></i> Signature Image <span class="tmpl-hint">— used on invoices &amp; receipts</span></div>
          <div class="logo-row" style="margin-bottom:0;">
            <div class="img-prev-sm" id="sigPreview" style="width:120px;height:48px;border-radius:8px;">
              <?php if($hasSig): ?><img src="<?= base_url($sig) ?>" alt="signature" id="sigImg"><?php else: ?><i class="ri-edit-2-line" style="font-size:22px;color:#7dd3fc;" id="sigIcon"></i><?php endif; ?>
            </div>
            <div style="flex:1;">
              <div class="fld" style="margin-bottom:6px;"><label>Upload Signature</label><input type="file" name="signature_image" accept="image/*" onchange="previewImg(this,'sigPreview','sigImg','sigIcon')"></div>
              <div class="note"><i class="ri-information-line"></i> PNG with transparent background works best. Shown on invoice &amp; receipt documents.</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Templates ────────────────────────────────────────────────────── -->
    <div id="t-templates" class="tab-pane">
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-file-list-3-line" style="color:#0369a1;"></i> Additional Information &amp; Templates</div>
        <div class="bd">
          <div class="fld">
            <label>School–Affiliate Terms <span class="tmpl-hint">— terms of understanding between a School and an Affiliate</span></label>
            <textarea name="affiliate_terms_template" rows="4" placeholder="Paste or type the agreement template…"><?= esc($school['affiliate_terms_template'] ?? '') ?></textarea>
            <div class="tmpl-hint" style="margin-top:6px;">This free-form template is a starting point only. The versioned terms affiliates must actually accept are managed under <a href="<?= base_url('admin/affiliate-terms') ?>" style="font-weight:700;">Partners → Affiliate Terms</a>.</div>
          </div>
          <div class="fld">
            <label>Parent / Student Rules &amp; Regulations</label>
            <textarea name="parent_student_rules_template" rows="4" placeholder="Paste or type the rules template…"><?= esc($school['parent_student_rules_template'] ?? '') ?></textarea>
          </div>
          <div class="fld">
            <label>Waiver Form</label>
            <textarea name="waiver_form" rows="4" placeholder="Paste or type the waiver form…"><?= esc($school['waiver_form'] ?? '') ?></textarea>
          </div>
          <div class="fld">
            <label>Teacher / Asst. Teacher Rules &amp; Regulations</label>
            <textarea name="teacher_rules_template" rows="4" placeholder="Paste or type the rules template…"><?= esc($school['teacher_rules_template'] ?? '') ?></textarea>
          </div>
          <div class="fld">
            <label>Studio Owner’s Rental Agreement</label>
            <textarea name="rental_agreement_template" rows="4" placeholder="Paste or type the rental agreement template…"><?= esc($school['rental_agreement_template'] ?? '') ?></textarea>
          </div>
          <div class="fld" style="margin-bottom:0;">
            <label>Social Media Presence &amp; Promotion</label>
            <textarea name="social_media" rows="3" placeholder="Facebook, Instagram, YouTube links and any promotion notes…"><?= esc($school['social_media'] ?? '') ?></textarea>
          </div>
        </div>
      </div>
    </div>

    <div class="save-bar">
      <button class="btn" type="submit"><i class="ri-save-line"></i> Save Profile</button>
    </div>
  </form>
 </div>
</div>

<script>
function previewImg(input, previewId, imgId, iconId) {
  var file = input.files[0];
  if (!file) return;
  var reader = new FileReader();
  reader.onload = function(e) {
    var preview = document.getElementById(previewId);
    var existing = document.getElementById(imgId);
    var icon = document.getElementById(iconId);
    if (icon) icon.style.display = 'none';
    if (existing) {
      existing.src = e.target.result;
    } else {
      var img = document.createElement('img');
      img.id = imgId;
      img.src = e.target.result;
      img.style.cssText = 'width:100%;height:100%;object-fit:contain;';
      preview.innerHTML = '';
      preview.appendChild(img);
    }
  };
  reader.readAsDataURL(file);
}

// Tab switching
function showTab(id) {
  document.querySelectorAll('.tab-pane').forEach(function(p){ p.classList.toggle('active', p.id === id); });
  document.querySelectorAll('.tab').forEach(function(t){ t.classList.toggle('active', t.dataset.tab === id); });
}
document.querySelectorAll('.tab').forEach(function(t){ t.addEventListener('click', function(){ showTab(t.dataset.tab); }); });

// If a required field on a hidden tab is invalid on submit, reveal its tab first.
document.getElementById('schoolForm').addEventListener('invalid', function(e){
  var pane = e.target.closest('.tab-pane');
  if (pane && !pane.classList.contains('active')) showTab(pane.id);
}, true);

// Show only the states belonging to the selected country.
function filterStates() {
  var country = document.getElementById('countrySelect').value;
  var stateSel = document.getElementById('stateSelect');
  for (var i = 0; i < stateSel.options.length; i++) {
    var opt = stateSel.options[i];
    if (!opt.value) continue; // keep placeholder
    var match = !country || opt.getAttribute('data-country') === country;
    opt.hidden = !match;
    if (!match && opt.selected) stateSel.value = '';
  }
}
document.addEventListener('DOMContentLoaded', filterStates);
</script>
<?= $this->endSection() ?>
