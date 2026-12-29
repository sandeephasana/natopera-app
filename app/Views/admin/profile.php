<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
$avatar    = $admin['avatar'] ?? '';
$hasAvatar = $avatar && is_file(FCPATH . ltrim($avatar, '/'));
$initial   = strtoupper(substr($admin['name'] ?? 'A', 0, 1));

$roleLabels = [
    'super_admin'     => 'Super Administrator',
    'school_admin'    => 'School Administrator',
    'affiliate_admin' => 'Affiliate Administrator',
    'staff'           => 'Staff',
    'teacher'         => 'Teacher',
    'asst_teacher'    => 'Assistant Teacher',
];
$role      = $admin['role'] ?? '';
$roleLabel = $roleLabels[$role] ?? ucwords(str_replace('_', ' ', $role ?: 'Administrator'));
$status    = $admin['status'] ?? 'active';

$countryCodes = [
    '+1'   => '+1 (US/CA)',  '+44'  => '+44 (UK)',    '+91'  => '+91 (India)',
    '+61'  => '+61 (AU)',    '+64'  => '+64 (NZ)',     '+353' => '+353 (IE)',
    '+27'  => '+27 (ZA)',    '+971' => '+971 (UAE)',   '+65'  => '+65 (SG)',
    '+60'  => '+60 (MY)',    '+63'  => '+63 (PH)',     '+92'  => '+92 (PK)',
    '+880' => '+880 (BD)',   '+94'  => '+94 (LK)',     '+977' => '+977 (NP)',
];
$savedCc = $admin['phone_country_code'] ?? '+1';
?>
<style>
.pf{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:20px 24px 60px;color:#111111;}
.pf-wrap{max-width:980px;}
/* hero */
.pf-hero{display:flex;align-items:center;gap:18px;background:var(--accent-grad);border-radius:18px;padding:22px 24px;color:#fff;box-shadow:0 12px 30px rgba(17,17,17,.25);margin-bottom:18px;}
.pf-hero .av{width:80px;height:80px;border-radius:50%;background:rgba(255,255,255,.16);border:2px solid rgba(255,255,255,.45);display:flex;align-items:center;justify-content:center;font-size:34px;font-weight:900;overflow:hidden;flex:0 0 auto;}
.pf-hero .av img{width:100%;height:100%;object-fit:cover;}
.pf-hero h2{font-size:24px;font-weight:900;margin:0;color:#fff;line-height:1.15;}
.pf-hero .role{display:inline-flex;align-items:center;gap:5px;margin-top:6px;font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;background:rgba(255,255,255,.18);border-radius:20px;padding:4px 11px;}
.pf-hero .meta{font-size:14.5px;color:rgba(255,255,255,.88);margin-top:9px;display:flex;gap:16px;flex-wrap:wrap;}
.pf-hero .meta span{display:inline-flex;align-items:center;gap:5px;}
@media(max-width:640px){.pf-hero{flex-wrap:wrap;text-align:center;justify-content:center;}}
/* layout */
.pf-grid{display:grid;grid-template-columns:300px 1fr;gap:18px;align-items:start;}@media(max-width:820px){.pf-grid{grid-template-columns:1fr;}}
.card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 2px 12px rgba(17, 24, 39,.05);margin-bottom:18px;}
.card-hd{padding:15px 20px;border-bottom:1px solid #f1f2f4;font-size:15.5px;font-weight:800;display:flex;align-items:center;gap:9px;}
.bd{padding:20px;}
/* info list */
.info-list{display:flex;flex-direction:column;}
.info-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 0;border-bottom:1px solid #f1f2f4;font-size:15px;}
.info-row:last-child{border-bottom:none;}
.info-row .k{color:#9aa1b5;font-weight:700;display:inline-flex;align-items:center;gap:7px;}
.info-row .v{font-weight:800;color:#111111;text-align:right;word-break:break-word;}
.pill{font-size:12.5px;font-weight:800;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.4px;}
.pill.ok{background:#d1fae5;color:#065f46;}.pill.off{background:#fee2e2;color:#b91c1c;}.pill.idle{background:#f1f5f9;color:#000;}
/* form fields */
.fld{margin-bottom:16px;}
.fld label{display:block;font-size:13.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;}
.fld input,.fld select{width:100%;border:1px solid #d9dde3;border-radius:10px;padding:10px 12px;font-size:15.5px;font-family:inherit;box-sizing:border-box;background:#fff;transition:border-color .15s,box-shadow .15s;}
.fld input:focus,.fld select:focus{outline:none;border-color:#38bdf8;box-shadow:0 0 0 3px rgba(56, 189, 248,.12);}
.fld input[readonly]{background:#f7f9fb;color:#8b8fa3;}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:14px;}@media(max-width:600px){.row2{grid-template-columns:1fr;}}
.phone-row{display:grid;grid-template-columns:140px 1fr;gap:8px;}
.pw-wrap{position:relative;}
.pw-wrap .toggle{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:#9aa1b5;cursor:pointer;font-size:18px;}
.section-label{font-size:13px;font-weight:800;color:#0369a1;text-transform:uppercase;letter-spacing:.6px;margin:4px 0 14px;padding-top:18px;border-top:1px dashed #e8eaee;display:flex;align-items:center;gap:6px;}
.upload-row{display:flex;align-items:center;gap:16px;}
.av-prev{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#e0f2fe,#7dd3fc);display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:900;color:#0369a1;overflow:hidden;flex:0 0 auto;border:1px solid #e8eaee;}
.av-prev img{width:100%;height:100%;object-fit:cover;}
.note{background:#f3f4f6;border:1px solid #e8eaee;border-radius:10px;padding:10px 13px;font-size:13.5px;color:#6b7185;margin-top:6px;}
.err{color:#dc2626;font-size:13.5px;margin-top:5px;display:none;}
.save-bar{display:flex;justify-content:flex-end;padding-top:6px;}
.btn{display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:11px;padding:12px 24px;font-size:15.5px;font-weight:800;cursor:pointer;font-family:inherit;box-shadow:0 6px 18px rgba(17,17,17,.28);}
.btn:hover{transform:translateY(-1px);}
.flash{border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;display:flex;align-items:center;gap:8px;}
/* ── Dark mode (theme sets html[data-bs-theme="dark"]) ─────────────────── */
html[data-bs-theme="dark"] .pf{background:#141517;color:#e6edf2;}
html[data-bs-theme="dark"] .pf .card{background:#1c1e22;border-color:#2f333b;box-shadow:0 2px 14px rgba(0,0,0,.28);}
html[data-bs-theme="dark"] .pf .card-hd{border-bottom-color:#2f333b;color:#f3f4f6;}
html[data-bs-theme="dark"] .pf .info-row{border-bottom-color:#24262c;}
html[data-bs-theme="dark"] .pf .info-row .v{color:#f3f4f6;}
html[data-bs-theme="dark"] .pf .info-row .k{color:#9ca3af;}
html[data-bs-theme="dark"] .pf .fld label{color:#a3a8b3;}
html[data-bs-theme="dark"] .pf .fld input,
html[data-bs-theme="dark"] .pf .fld select{background:#24262c;border-color:#363a42;color:#e9ebee;}
html[data-bs-theme="dark"] .pf .fld input::placeholder{color:#7a8089;}
html[data-bs-theme="dark"] .pf .fld input[readonly]{background:#202328;color:#858b96;}
html[data-bs-theme="dark"] .pf .section-label{border-top-color:#2f333b;}
html[data-bs-theme="dark"] .pf .note{background:#1f2126;border-color:#2f333b;color:#a3a8b3;}
html[data-bs-theme="dark"] .pf .av-prev{background:linear-gradient(135deg,#2f5363,#4b7f97);color:#eaf2f8;border-color:#363a42;}
html[data-bs-theme="dark"] .pf .pw-wrap .toggle{color:#858b96;}
</style>
<div class="pf">
 <div class="pf-wrap">

  <!-- ── Hero ───────────────────────────────────────────────────────────── -->
  <div class="pf-hero">
    <div class="av">
      <?php if($hasAvatar): ?><img src="<?= base_url($avatar . '?v=' . time()) ?>" alt="avatar"><?php else: ?><?= esc($initial) ?><?php endif; ?>
    </div>
    <div>
      <h2><?= esc($admin['name'] ?? 'My Profile') ?></h2>
      <span class="role"><i class="ri-shield-user-line"></i> <?= esc($roleLabel) ?></span>
      <div class="meta">
        <?php if(!empty($admin['email'])): ?><span><i class="ri-mail-line"></i> <?= esc($admin['email']) ?></span><?php endif; ?>
        <?php if(!empty($school['name'])): ?><span><i class="ri-building-line"></i> <?= esc($school['name']) ?></span><?php endif; ?>
        <?php if(!empty($admin['created_at'])): ?><span><i class="ri-calendar-line"></i> Joined <?= format_date($admin['created_at']) ?></span><?php endif; ?>
      </div>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?><div class="flash" style="background:#d1fae5;color:#065f46;"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?><div class="flash" style="background:#fee2e2;color:#b91c1c;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <div class="pf-grid">

    <!-- ── Account overview ─────────────────────────────────────────────── -->
    <div>
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-information-line" style="color:#0369a1;"></i> Account Overview</div>
        <div class="bd">
          <div class="info-list">
            <div class="info-row"><span class="k"><i class="ri-shield-user-line"></i> Role</span><span class="v"><?= esc($roleLabel) ?></span></div>
            <?php if(!empty($school['name'])): ?>
              <div class="info-row"><span class="k"><i class="ri-building-line"></i> <?= esc(ucfirst($school['type'] ?? 'School')) ?></span><span class="v"><?= esc($school['name']) ?></span></div>
            <?php endif; ?>
            <?php if(!empty($admin['code'])): ?>
              <div class="info-row"><span class="k"><i class="ri-hashtag"></i> User Code</span><span class="v"><?= esc($admin['code']) ?></span></div>
            <?php endif; ?>
            <div class="info-row"><span class="k"><i class="ri-pulse-line"></i> Status</span><span class="v"><span class="pill <?= $status === 'active' ? 'ok' : ($status === 'suspended' ? 'off' : 'idle') ?>"><?= esc(ucfirst($status)) ?></span></span></div>
            <div class="info-row"><span class="k"><i class="ri-mail-check-line"></i> Email</span><span class="v"><span class="pill <?= !empty($admin['email_verified']) ? 'ok' : 'idle' ?>"><?= !empty($admin['email_verified']) ? 'Verified' : 'Unverified' ?></span></span></div>
            <?php if(!empty($admin['created_at'])): ?>
              <div class="info-row"><span class="k"><i class="ri-calendar-line"></i> Member since</span><span class="v"><?= format_date($admin['created_at']) ?></span></div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if(in_array($role, ['school_admin','affiliate_admin','staff'], true)): ?>
        <div class="ds-card">
          <div class="bd" style="display:flex;align-items:center;gap:12px;">
            <i class="ri-building-4-line" style="font-size:24px;color:#0369a1;"></i>
            <div style="flex:1;">
              <div style="font-size:15px;font-weight:800;">School Profile</div>
              <div style="font-size:13.5px;color:#9aa1b5;">Manage your school’s details, payment &amp; templates.</div>
            </div>
            <a href="<?= base_url('admin/school-settings') ?>" style="color:#0369a1;font-weight:800;font-size:20px;text-decoration:none;"><i class="ri-arrow-right-circle-line"></i></a>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- ── Edit form ────────────────────────────────────────────────────── -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-user-settings-line" style="color:#0369a1;"></i> Account Info</div>
      <div class="bd">
        <form action="<?= base_url('admin/profile/update') ?>" method="POST" enctype="multipart/form-data" id="profileForm">
          <?= csrf_field() ?>

          <div class="upload-row" style="margin-bottom:20px;">
            <div class="av-prev" id="avPreview">
              <?php if($hasAvatar): ?><img src="<?= base_url($avatar . '?v=' . time()) ?>" alt="avatar" id="avImg"><?php else: ?><span id="avInitial"><?= esc($initial) ?></span><?php endif; ?>
            </div>
            <div style="flex:1;">
              <div class="fld" style="margin-bottom:6px;">
                <label>Profile Image <span style="color:#000;font-weight:600;text-transform:none;letter-spacing:0;">(Max 5MB)</span></label>
                <input type="file" id="profile_image" name="profile_image" accept="image/*" onchange="onPhoto(this)">
                <input type="hidden" name="profile_image_base64" id="profile_image_base64">
                <div id="fileError" class="err">File size must be less than 5MB</div>
              </div>
            </div>
          </div>

          <div class="row2">
            <div class="fld"><label>Full Name</label><input type="text" name="name" value="<?= esc($admin['name'] ?? '') ?>" required></div>
            <div class="fld"><label>Email Address <span style="color:#000;font-weight:600;text-transform:none;letter-spacing:0;">(login — cannot change)</span></label><input type="email" value="<?= esc($admin['email'] ?? '') ?>" readonly></div>
          </div>

          <div class="row2">
            <div class="fld">
              <label>Phone Number</label>
              <?= phone_field(['name'=>'phone','value'=>$admin['phone']??'','cc'=>$admin['phone_country_code']??'']) ?>
            </div>
            <div class="fld"></div>
          </div>

          <div class="section-label"><i class="ri-lock-password-line"></i> Security</div>
          <div class="row2">
            <div class="fld" style="margin-bottom:0;">
              <label>New Password <span style="color:#000;font-weight:600;text-transform:none;letter-spacing:0;">(leave blank to keep current)</span></label>
              <div class="pw-wrap">
                <input type="password" id="password" name="password" autocomplete="new-password" placeholder="••••••••">
                <button type="button" class="toggle" onclick="togglePw('password', this)"><i class="ri-eye-line"></i></button>
              </div>
            </div>
            <div class="fld" style="margin-bottom:0;">
              <label>Confirm Password</label>
              <div class="pw-wrap">
                <input type="password" id="password_confirm" autocomplete="new-password" placeholder="••••••••">
                <button type="button" class="toggle" onclick="togglePw('password_confirm', this)"><i class="ri-eye-line"></i></button>
              </div>
              <div id="pwError" class="err">Passwords do not match.</div>
            </div>
          </div>

          <div class="save-bar" style="margin-top:22px;">
            <button type="submit" class="btn"><i class="ri-save-line"></i> Save Changes</button>
          </div>
        </form>
      </div>
    </div>

  </div>
 </div>
</div>

<script>
function onPhoto(input) {
  var file = input.files[0];
  var err = document.getElementById('fileError');
  err.style.display = 'none';
  if (!file) return;
  if (file.size > 5 * 1024 * 1024) {
    err.style.display = 'block';
    input.value = '';
    return;
  }
  var reader = new FileReader();
  reader.onload = function(e) {
    var prev = document.getElementById('avPreview');
    var existing = document.getElementById('avImg');
    var init = document.getElementById('avInitial');
    if (init) init.style.display = 'none';
    if (existing) {
      existing.src = e.target.result;
    } else {
      var img = document.createElement('img');
      img.id = 'avImg';
      img.src = e.target.result;
      img.style.cssText = 'width:100%;height:100%;object-fit:cover;';
      prev.innerHTML = '';
      prev.appendChild(img);
    }
  };
  reader.readAsDataURL(file);
}

function togglePw(id, btn) {
  var inp = document.getElementById(id);
  var hidden = inp.type === 'password';
  inp.type = hidden ? 'text' : 'password';
  btn.innerHTML = hidden ? '<i class="ri-eye-off-line"></i>' : '<i class="ri-eye-line"></i>';
}

// Block submit if a (non-empty) new password doesn't match the confirmation.
document.getElementById('profileForm').addEventListener('submit', function(e) {
  var pw = document.getElementById('password').value;
  var cf = document.getElementById('password_confirm').value;
  var err = document.getElementById('pwError');
  if (pw !== '' && pw !== cf) {
    e.preventDefault();
    err.style.display = 'block';
    document.getElementById('password_confirm').focus();
  } else {
    err.style.display = 'none';
  }
});
</script>
<?= $this->endSection() ?>
