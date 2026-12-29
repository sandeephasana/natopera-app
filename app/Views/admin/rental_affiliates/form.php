<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pf{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:22px 24px 60px;color:var(--text-primary);}
.card{background:var(--bg-card);border-radius:20px;border:1px solid var(--border-color);box-shadow:var(--shadow-card);overflow:hidden;margin-bottom:20px;color:var(--text-primary);}
.card-hd{padding:15px 22px;border-bottom:1px solid var(--border-2);display:flex;align-items:center;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:var(--text-primary);margin:0;}
.card-body{padding:22px;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.r3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;}
@media(max-width:700px){.r2,.r3{grid-template-columns:1fr;}}
.mb{margin-bottom:16px;}
label{display:block;font-size:14px;font-weight:700;color:var(--text-body);margin-bottom:7px;}
input,select,textarea{width:100%;padding:11px 14px;border:1.5px solid var(--border-field);border-radius:12px;font-size:16px;font-family:inherit;color:var(--text-primary);background:var(--bg-field);outline:none;transition:border-color .2s;box-sizing:border-box;}
input:focus,select:focus,textarea:focus{border-color:var(--border-focus);box-shadow:0 0 0 3px rgba(2,132,199,.08);background:var(--bg-field);}
textarea{resize:vertical;min-height:72px;}
.req{color:var(--text-danger);}
.hint{font-size:13px;color:var(--text-secondary);margin-top:4px;}
.btn-save{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(2,132,199,.3);transition:transform .2s;}
.btn-save:hover{transform:translateY(-2px);}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;color:var(--text-body);font-size:16px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:14px;border:1.5px solid var(--border-color);background:var(--bg-card);}
.logo-wrap{display:flex;align-items:center;gap:16px;}
.logo-preview{width:68px;height:68px;border-radius:14px;border:2px solid var(--border-color);overflow:hidden;background:var(--bg-card-2);display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:900;color:var(--accent);flex-shrink:0;}
.required-note{background:var(--bg-info);border-radius:10px;padding:10px 14px;font-size:14px;color:var(--text-info);margin-bottom:16px;display:flex;align-items:center;gap:8px;}
</style>

<div class="pf">
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
    <a data-back href="<?= base_url('admin/rental-affiliates') ?>" style="color:var(--accent-text);font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Rental Affiliates</a>
    <h2 style="font-size:24px;font-weight:900;color:var(--text-primary);margin:0;"><?= esc($title) ?></h2>
  </div>

  <?php if(session()->getFlashdata('errors')): ?>
    <div style="background:var(--bg-danger);border:1px solid var(--border-color);border-radius:12px;padding:14px 16px;margin-bottom:20px;">
      <?php foreach((array)session()->getFlashdata('errors') as $e): ?>
        <div style="font-size:15px;color:var(--text-danger);margin-bottom:3px;"><i class="ri-error-warning-line"></i> <?= esc($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="required-note">
    <i class="ri-information-line" style="font-size:18px;flex-shrink:0;"></i>
    A rental affiliate <strong>must be linked to a parent school</strong> — the school whose studio space it uses.
    This is what distinguishes it from a regular affiliate.
  </div>

  <?php
    $isEdit = !empty($rental);
    $action = $isEdit ? base_url('admin/rental-affiliates/update/'.$rental['id']) : base_url('admin/rental-affiliates/store');
  ?>
  <form method="POST" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <!-- Organisation Details -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-home-office-line" style="color:var(--accent);"></i><h6 class="card-hd-title">Rental Affiliate Details</h6></div>
      <div class="card-body">
        <div class="mb">
          <label>Logo</label>
          <div class="logo-wrap">
            <div class="logo-preview" id="logoPreview">
              <?php $logo=$rental['logo']??''; ?>
              <?php if($logo && file_exists(FCPATH.$logo)): ?>
                <img id="logoImg" src="<?= base_url($logo) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
              <?php else: ?>
                <?= strtoupper(substr($rental['name']??'R',0,1)) ?>
              <?php endif; ?>
            </div>
            <div>
              <input type="file" name="logo" id="logoInput" accept="image/*" style="width:auto;padding:8px 12px;">
              <p class="hint">JPG, PNG · max 2MB</p>
            </div>
          </div>
        </div>

        <div class="r3 mb">
          <div><label>Organisation Name <span class="req">*</span></label><input type="text" name="name" value="<?= esc(old('name',$rental['name']??'')) ?>" required placeholder="Rental org name"></div>
          <div><label>Email <span class="req">*</span></label><input type="email" name="email" value="<?= esc(old('email',$rental['email']??'')) ?>" required placeholder="info@rental.com"></div>
          <div><label>Phone</label><?= phone_field(['name'=>'phone','value'=>$rental['phone']??'','cc'=>$rental['phone_country_code']??'']) ?></div>
        </div>

        <!-- Parent school = the managing school (automatic) -->
        <div class="mb" style="background:var(--bg-info);border-radius:12px;padding:14px 16px;border:1.5px solid var(--border-color);">
          <label>Parent School (Space Provider)</label>
          <div style="font-size:16px;font-weight:700;color:var(--text-info);"><i class="ri-building-2-line"></i> <?= esc(session()->get('tenant_name') ?? 'Your school') ?></div>
          <p class="hint">This rental affiliate is automatically parented to your school, which provides the studio space.</p>
        </div>

        <div class="r3 mb">
          <div><label>City</label><input type="text" name="city" value="<?= esc(old('city',$rental['city']??'')) ?>" placeholder="City"></div>
          <div><label>Website</label><input type="url" name="website" value="<?= esc(old('website',$rental['website']??'')) ?>" placeholder="https://"></div>
          <div>
            <label>Status</label>
            <select name="status">
              <?php foreach(['active'=>'Active','inactive'=>'Inactive','suspended'=>'Suspended'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= old('status',$rental['status']??'active')===$v?'selected':'' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="mb">
          <label>Address</label>
          <textarea name="address" placeholder="Registered office address"><?= esc(old('address',$rental['address']??'')) ?></textarea>
        </div>
      </div>
    </div>

    <!-- Admin account (create only) -->
    <?php if(!$isEdit): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-user-settings-line" style="color:var(--accent);"></i><h6 class="card-hd-title">Admin Account</h6></div>
      <div class="card-body">
        <div class="r2 mb">
          <div><label>First Name <span class="req">*</span></label><input type="text" name="admin_first" value="<?= esc(old('admin_first')) ?>" required placeholder="First name"></div>
          <div><label>Last Name</label><input type="text" name="admin_last" value="<?= esc(old('admin_last')) ?>" placeholder="Last name"></div>
        </div>
        <div class="r2 mb">
          <div><label>Email <span class="req">*</span></label><input type="email" name="admin_email" value="<?= esc(old('admin_email')) ?>" required placeholder="admin@rental.com"></div>
          <div><label>Password <span class="req">*</span></label><input type="password" name="admin_password" required placeholder="Min 6 characters"></div>
        </div>
        <p class="hint">The admin logs in at <code>/admin/login</code> using the <strong>affiliate_admin</strong> role.</p>
      </div>
    </div>
    <?php endif; ?>

    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
      <button type="submit" class="btn-save"><i class="ri-save-line"></i><?= $isEdit?'Save Changes':'Register Rental Affiliate' ?></button>
      <a href="<?= base_url('admin/rental-affiliates'.($isEdit?'/view/'.$rental['id']:'')) ?>" class="btn-cancel"><i class="ri-close-line"></i> Cancel</a>
    </div>
  </form>
</div>

<script>
document.getElementById('logoInput')?.addEventListener('change',function(){
  const f=this.files[0];if(!f)return;
  const r=new FileReader();
  r.onload=e=>{document.getElementById('logoPreview').innerHTML=`<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;">`};
  r.readAsDataURL(f);
});
</script>
<?= $this->endSection() ?>
