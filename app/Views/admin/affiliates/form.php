<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pf{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:22px;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.r3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;}
@media(max-width:700px){.r2,.r3{grid-template-columns:1fr;}}
.mb{margin-bottom:16px;}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:7px;}
input,select,textarea{width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:16px;font-family:inherit;color:#111111;background:#fafafa;outline:none;transition:border-color .2s;box-sizing:border-box;}
input:focus,select:focus,textarea:focus{border-color:#475569;box-shadow:0 0 0 3px rgba(71, 85, 105,.08);background:#fff;}
textarea{resize:vertical;min-height:72px;}
.req{color:#ef4444;}
.hint{font-size:13px;color:#000;margin-top:4px;}
.btn-save{display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(71, 85, 105,.3);transition:transform .2s;}
.btn-save:hover{transform:translateY(-2px);}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;color:#000;font-size:16px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:14px;border:1.5px solid #e5e7eb;background:#fff;}
.logo-wrap{display:flex;align-items:center;gap:16px;}
.logo-preview{width:70px;height:70px;border-radius:14px;border:2px solid #f1f5f9;overflow:hidden;background:linear-gradient(135deg,#f1f5f9,#e2e8f0);display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:900;color:#475569;flex-shrink:0;}
</style>

<div class="pf">
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
    <a data-back href="<?= base_url('admin/affiliates') ?>" style="color:#475569;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Affiliates</a>
    <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;"><?= esc($title) ?></h2>
  </div>

  <?php if(session()->getFlashdata('errors')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:14px 16px;margin-bottom:20px;">
      <?php foreach((array)session()->getFlashdata('errors') as $e): ?>
        <div style="font-size:15px;color:#b91c1c;margin-bottom:3px;"><i class="ri-error-warning-line"></i> <?= esc($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php
    $isEdit = !empty($affiliate);
    $action = $isEdit ? base_url('admin/affiliates/update/'.$affiliate['id']) : base_url('admin/affiliates/store');
  ?>
  <form method="POST" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <!-- Affiliate Details -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-community-line" style="color:#475569;"></i><h6 class="card-hd-title">Affiliate Details</h6></div>
      <div class="card-body">
        <div class="mb">
          <label>Logo</label>
          <div class="logo-wrap">
            <div class="logo-preview" id="logoPreview">
              <?php $logo=$affiliate['logo']??''; ?>
              <?php if($logo && file_exists(FCPATH.$logo)): ?>
                <img id="logoImg" src="<?= base_url($logo) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
              <?php else: ?>
                <span><?= strtoupper(substr($affiliate['name']??'A',0,1)) ?></span>
              <?php endif; ?>
            </div>
            <div>
              <input type="file" name="logo" accept="image/*" id="logoInput" style="width:auto;padding:8px 12px;">
              <p class="hint">JPG, PNG · max 2MB</p>
            </div>
          </div>
        </div>
        <div class="r3 mb">
          <div><label>Affiliate Name <span class="req">*</span></label><input type="text" name="name" value="<?= esc(old('name',$affiliate['name']??'')) ?>" required placeholder="Organisation name"></div>
          <div><label>Email <span class="req">*</span></label><input type="email" name="email" value="<?= esc(old('email',$affiliate['email']??'')) ?>" required placeholder="info@affiliate.com"></div>
          <div><label>Phone</label><?= phone_field(['name'=>'phone','value'=>$affiliate['phone']??'','cc'=>$affiliate['phone_country_code']??'']) ?></div>
        </div>
        <div class="r3 mb">
          <div>
            <label>Parent School</label>
            <div style="font-size:16px;font-weight:700;color:#0369a1;padding-top:6px;"><i class="ri-building-2-line"></i> <?= esc(session()->get('tenant_name') ?? 'Your school') ?></div>
            <p class="hint">This affiliate belongs to your school automatically</p>
          </div>
          <div><label>City</label><input type="text" name="city" value="<?= esc(old('city',$affiliate['city']??'')) ?>" placeholder="City"></div>
          <div><label>Website</label><input type="url" name="website" value="<?= esc(old('website',$affiliate['website']??'')) ?>" placeholder="https://"></div>
        </div>
        <div class="r2 mb">
          <div><label>Address</label><textarea name="address" placeholder="Full address"><?= esc(old('address',$affiliate['address']??'')) ?></textarea></div>
          <div>
            <div class="mb">
              <label>Timezone</label>
              <select name="timezone">
                <?php foreach(['America/New_York'=>'US Eastern','America/Chicago'=>'US Central','America/Denver'=>'US Mountain','America/Los_Angeles'=>'US Pacific','UTC'=>'UTC'] as $tz=>$lbl): ?>
                  <option value="<?= $tz ?>" <?= old('timezone',$affiliate['timezone']??'America/New_York')===$tz?'selected':'' ?>><?= $lbl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label>Status</label>
              <select name="status">
                <?php foreach(['active'=>'Active','inactive'=>'Inactive','suspended'=>'Suspended'] as $v=>$l): ?>
                  <option value="<?= $v ?>" <?= old('status',$affiliate['status']??'active')===$v?'selected':'' ?>><?= $l ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Admin Account (only on create) -->
    <?php if(!$isEdit): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-user-settings-line" style="color:#475569;"></i><h6 class="card-hd-title">Affiliate Admin Account</h6></div>
      <div class="card-body">
        <div class="r2 mb">
          <div><label>First Name <span class="req">*</span></label><input type="text" name="admin_first" value="<?= esc(old('admin_first')) ?>" required placeholder="First name"></div>
          <div><label>Last Name</label><input type="text" name="admin_last" value="<?= esc(old('admin_last')) ?>" placeholder="Last name"></div>
        </div>
        <div class="r2 mb">
          <div><label>Admin Email <span class="req">*</span></label><input type="email" name="admin_email" value="<?= esc(old('admin_email')) ?>" required placeholder="admin@affiliate.com"></div>
          <div><label>Password <span class="req">*</span></label><input type="password" name="admin_password" required placeholder="Min 6 characters"></div>
        </div>
        <p class="hint">This account will be the primary login for the affiliate admin portal.</p>
      </div>
    </div>
    <?php endif; ?>

    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
      <button type="submit" class="btn-save"><i class="ri-save-line"></i><?= $isEdit?'Save Changes':'Register Affiliate' ?></button>
      <a href="<?= base_url('admin/affiliates'.($isEdit?'/view/'.$affiliate['id']:'')) ?>" class="btn-cancel"><i class="ri-close-line"></i> Cancel</a>
    </div>
  </form>
</div>

<script>
document.getElementById('logoInput')?.addEventListener('change',function(){
  const f=this.files[0];if(!f)return;
  const r=new FileReader();
  r.onload=e=>{ document.getElementById('logoPreview').innerHTML=`<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;">`; };
  r.readAsDataURL(f);
});
</script>
<?= $this->endSection() ?>
