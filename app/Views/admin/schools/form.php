<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pf{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:22px;}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;}
@media(max-width:700px){.row2,.row3{grid-template-columns:1fr;}}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:7px;}
input,select,textarea{width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:16px;font-family:inherit;color:#111111;background:#fafafa;outline:none;transition:border-color .2s,box-shadow .2s;}
input:focus,select:focus,textarea:focus{border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.08);background:#fff;}
textarea{resize:vertical;min-height:70px;}
.hint{font-size:13px;color:#000;margin-top:4px;}
.mb{margin-bottom:16px;}
.btn-save{display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(17,17,17,.3);transition:transform .2s;}
.btn-save:hover{transform:translateY(-2px);}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;color:#000;font-size:16px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:14px;border:1.5px solid #e5e7eb;background:#fff;}
</style>

<div class="pf">
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
    <a data-back href="<?= base_url('admin/schools') ?>" style="color:#0369a1;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Back to Schools</a>
    <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;"><?= esc($title) ?></h2>
  </div>

  <?php if (session()->getFlashdata('errors')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:14px 16px;margin-bottom:20px;">
      <?php foreach((array)session()->getFlashdata('errors') as $e): ?>
        <div style="font-size:15px;color:#b91c1c;display:flex;align-items:center;gap:6px;"><i class="ri-error-warning-line"></i><?= esc($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php $isEdit = !empty($school); $action = $isEdit ? base_url('admin/schools/update/'.$school['id']) : base_url('admin/schools/store'); ?>
  <form method="POST" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <!-- School Info -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-building-4-line" style="color:#0369a1;"></i><h6 class="card-hd-title">School Information</h6></div>
      <div class="card-body">
        <div class="row2 mb">
          <div>
            <label>School Name *</label>
            <input type="text" name="name" value="<?= esc(old('name',$school['name']??'')) ?>" required placeholder="e.g. Natya Kala Academy">
          </div>
          <div>
            <label>School Email *</label>
            <input type="email" name="email" value="<?= esc(old('email',$school['email']??'')) ?>" required placeholder="info@school.com">
          </div>
        </div>
        <div class="row3 mb">
          <div>
            <label>Phone</label>
            <?= phone_field(['name'=>'phone','value'=>$school['phone']??'','cc'=>$school['phone_country_code']??'']) ?>
          </div>
          <div>
            <label>City</label>
            <input type="text" name="city" value="<?= esc(old('city',$school['city']??'')) ?>" placeholder="Chennai">
          </div>
          <div>
            <label>ZIP / Postal</label>
            <input type="text" name="zip" value="<?= esc(old('zip',$school['zip']??'')) ?>" placeholder="600001">
          </div>
        </div>
        <div class="mb">
          <label>Address</label>
          <textarea name="address" placeholder="Full address..."><?= esc(old('address',$school['address']??'')) ?></textarea>
        </div>
        <div class="row3 mb">
          <div>
            <label>Website</label>
            <input type="text" name="website" value="<?= esc(old('website',$school['website']??'')) ?>" placeholder="https://...">
          </div>
          <div>
            <label>Timezone</label>
            <select name="timezone">
              <?php foreach(['America/New_York'=>'US Eastern','America/Chicago'=>'US Central','America/Denver'=>'US Mountain','America/Los_Angeles'=>'US Pacific','UTC'=>'UTC'] as $tz=>$lbl): ?>
                <option value="<?= $tz ?>" <?= (old('timezone',$school['timezone']??'America/New_York'))===$tz?'selected':'' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Currency</label>
            <select name="currency">
              <?php foreach(['USD'=>'$ USD','CAD'=>'$ CAD','GBP'=>'£ GBP','EUR'=>'€ EUR'] as $c=>$lbl): ?>
                <option value="<?= $c ?>" <?= (old('currency',$school['currency']??'USD'))===$c?'selected':'' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="row2">
          <div>
            <label>School Logo</label>
            <input type="file" name="logo" accept="image/*" style="padding:8px 14px;">
            <?php if(!empty($school['logo'])): ?>
              <p class="hint">Current logo on file — upload new to replace</p>
            <?php endif; ?>
          </div>
          <?php if (!$isEdit): ?>
          <div>
            <label>Initial Plan</label>
            <select name="plan_id">
              <?php foreach($plans as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $p['name']==='Free'?'selected':'' ?>><?= esc($p['name']) ?> — $<?= number_format($p['price_monthly'],0) ?>/mo</option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Admin User (create only) -->
    <?php if (!$isEdit): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-user-settings-line" style="color:#059669;"></i><h6 class="card-hd-title">School Admin Account</h6></div>
      <div class="card-body">
        <div class="row2 mb">
          <div>
            <label>Admin First Name</label>
            <input type="text" name="admin_first_name" value="<?= esc(old('admin_first_name')) ?>" placeholder="First name">
          </div>
          <div>
            <label>Admin Last Name</label>
            <input type="text" name="admin_last_name" value="<?= esc(old('admin_last_name')) ?>" placeholder="Last name">
          </div>
        </div>
        <div class="row2">
          <div>
            <label>Admin Email *</label>
            <input type="email" name="admin_email" value="<?= esc(old('admin_email')) ?>" required placeholder="admin@school.com">
            <p class="hint">Used to login to school portal</p>
          </div>
          <div>
            <label>Admin Password *</label>
            <input type="password" name="admin_password" required placeholder="Min. 8 characters">
            <p class="hint">Share with school admin securely</p>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
      <button type="submit" class="btn-save"><i class="ri-save-line"></i> <?= $isEdit ? 'Save Changes' : 'Register School' ?></button>
      <a href="<?= base_url('admin/schools') ?>" class="btn-cancel"><i class="ri-close-line"></i> Cancel</a>
    </div>
  </form>
</div>
<?= $this->endSection() ?>
