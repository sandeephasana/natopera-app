<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.tp{background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.card{background:var(--card-surface);border-radius:20px;border:1px solid var(--border-default);box-shadow:var(--shadow-card);overflow:hidden;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:var(--text-primary);margin:0;}
.card-body{padding:22px;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
@media(max-width:700px){.r2{grid-template-columns:1fr;}}
.mb{margin-bottom:16px;}
label{display:block;font-size:14px;font-weight:700;color:var(--text-body);margin-bottom:7px;}
input,select,textarea{width:100%;padding:11px 14px;border:1.5px solid var(--border-field);border-radius:12px;font-size:16px;font-family:inherit;color:var(--text-primary);background:var(--bg-field);outline:none;transition:border-color .2s;box-sizing:border-box;}
input:focus,textarea:focus,select:focus{border-color:var(--border-focus);box-shadow:0 0 0 3px rgba(14, 165, 233,.08);background:var(--bg-field);}
textarea{resize:vertical;min-height:80px;}
.btn-save{display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:var(--shadow-btn);}
.av-preview{width:80px;height:80px;border-radius:50%;border:3px solid var(--accent-light);overflow:hidden;background:linear-gradient(135deg,var(--accent-light),var(--ic-purple));display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:900;color:var(--accent);}
</style>

<div class="tp">
  <a data-back href="<?= base_url('teacher/dashboard') ?>" style="font-size:15px;font-weight:700;color:var(--accent);text-decoration:none;display:inline-flex;align-items:center;gap:4px;margin-bottom:14px;"><i class="ri-arrow-left-line"></i> Dashboard</a>
  <h2 style="font-size:24px;font-weight:900;color:var(--text-primary);margin:0 0 24px;">My Profile</h2>

  <?php if (session()->getFlashdata('success')): ?>
    <div style="background:var(--bg-success);border:1px solid var(--color-success);border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:15px;color:var(--text-success);display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= base_url('teacher/profile/update') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-user-line" style="color:var(--accent);"></i><h6 class="card-hd-title">Personal Info</h6></div>
      <div class="card-body">
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;">
          <div class="av-preview" id="avPrev">
            <?php $av = $teacher['avatar'] ?? ''; ?>
            <?php if ($av && file_exists(FCPATH . $av)): ?>
              <img src="<?= base_url($av) ?>" style="object-fit:cover;width:100%;height:100%;" alt="">
            <?php else: ?>
              <?= strtoupper(substr($teacher['first_name'] ?? 'T', 0, 1)) ?>
            <?php endif; ?>
          </div>
          <div>
            <input type="file" name="avatar" accept="image/*" id="avInput" style="width:auto;padding:8px 12px;font-size:15px;">
            <p style="font-size:13px;color:var(--text-secondary);margin-top:4px;">JPG, PNG · max 2MB</p>
          </div>
        </div>
        <div class="r2 mb">
          <div><label>First Name</label><input type="text" name="first_name" value="<?= esc($teacher['first_name'] ?? '') ?>" required></div>
          <div><label>Last Name</label><input type="text" name="last_name" value="<?= esc($teacher['last_name'] ?? '') ?>"></div>
        </div>
        <div class="r2 mb">
          <div><label>Phone</label><?= phone_field(['name'=>'phone','value'=>$teacher['phone']??'','cc'=>$teacher['phone_country_code']??'']) ?></div>
          <div><label>City</label><input type="text" name="city" value="<?= esc($teacher['city'] ?? '') ?>"></div>
        </div>
        <div class="mb"><label>Bio / Introduction</label><textarea name="bio"><?= esc($teacher['bio'] ?? '') ?></textarea></div>
        <div class="mb"><label>Dance Specialization</label><input type="text" name="specialization" value="<?= esc($teacher['specialization'] ?? '') ?>"></div>
        <div class="mb"><label>Emergency Contact</label><input type="text" name="emergency_contact" value="<?= esc($teacher['emergency_contact'] ?? '') ?>"></div>
      </div>
    </div>

    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-lock-line" style="color:var(--color-danger);"></i><h6 class="card-hd-title">Change Password</h6></div>
      <div class="card-body">
        <div style="max-width:400px;">
          <label>New Password</label>
          <input type="password" name="password" placeholder="Leave blank to keep current">
          <p style="font-size:13px;color:var(--text-secondary);margin-top:4px;">Minimum 8 characters</p>
        </div>
      </div>
    </div>

    <button type="submit" class="btn-save"><i class="ri-save-line"></i> Save Changes</button>
  </form>
</div>
<script>
document.getElementById('avInput').addEventListener('change', function(e) {
  const reader = new FileReader();
  reader.onload = ev => { document.getElementById('avPrev').innerHTML = '<img src="'+ev.target.result+'" style="object-fit:cover;width:100%;height:100%;" alt="">'; };
  reader.readAsDataURL(e.target.files[0]);
});
</script>
<?= $this->endSection() ?>
