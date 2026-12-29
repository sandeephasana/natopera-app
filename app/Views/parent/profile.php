<?= $this->extend('layouts/parent') ?>
<?= $this->section('content') ?>
<style>
.pf{padding:20px 24px 55px;max-width:720px;}
.pf-hd{margin-bottom:16px;}
.pf-hd h2{font-size:23px;font-weight:900;margin:0 0 3px;color:var(--text-primary);}
.pf-hd p{font-size:15px;color:var(--text-secondary);margin:0;}
.card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;margin-bottom:16px;overflow:hidden;}
.card-hd{padding:14px 18px;border-bottom:1px solid var(--border-default);font-size:16px;font-weight:800;color:var(--text-primary);display:flex;align-items:center;gap:8px;}
.card-hd i{color:var(--accent);}
.card-bd{padding:18px;}
.fld{margin-bottom:14px;}
.fld:last-child{margin-bottom:0;}
label{display:block;font-size:14px;font-weight:700;color:var(--text-body);margin-bottom:6px;}
input{width:100%;padding:10px 13px;border:1.5px solid var(--border-field);border-radius:11px;font-size:16px;font-family:inherit;outline:none;box-sizing:border-box;background:var(--bg-field);color:var(--text-primary);}
input:focus{border-color:var(--border-focus);box-shadow:0 0 0 3px rgba(14, 165, 233,.08);}
input[readonly]{background:var(--bg-card-2,#f5f6f8);color:var(--text-secondary);cursor:not-allowed;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
@media(max-width:560px){.r2{grid-template-columns:1fr;}}
.btn{display:inline-flex;align-items:center;gap:7px;padding:11px 18px;background:var(--accent-grad);color:#fff;border:none;border-radius:11px;font-size:15.5px;font-weight:800;cursor:pointer;margin-top:6px;}
.hint{font-size:13.5px;color:var(--text-secondary);margin-top:4px;}
.alert{padding:11px 15px;border-radius:11px;font-size:15px;font-weight:700;margin-bottom:16px;display:flex;align-items:center;gap:8px;}
.a-ok{background:var(--bg-success,#d1fae5);color:var(--text-success,#065f46);}
.a-err{background:var(--bg-danger,#fee2e2);color:var(--text-danger,#b91c1c);}
.comm{display:flex;align-items:center;gap:11px;padding:11px 0;border-bottom:1px solid var(--border-default);}
.comm:last-child{border-bottom:none;}
.comm .ic{width:34px;height:34px;border-radius:10px;background:var(--accent-light);color:var(--accent-text);display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 auto;}
.comm .m{flex:1;}
.comm .n{font-size:15px;font-weight:800;color:var(--text-primary);}
.comm .s{font-size:13.5px;color:var(--text-secondary);}
.comm .on{font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;background:var(--bg-success,#d1fae5);color:var(--text-success,#065f46);border-radius:20px;padding:3px 9px;}
.kids{display:flex;gap:8px;flex-wrap:wrap;}
.kid{display:inline-flex;align-items:center;gap:7px;background:var(--bg-card-2,#f5f6f8);border-radius:10px;padding:7px 12px;font-size:14.5px;font-weight:700;color:var(--text-body);}
</style>

<div class="pf">
  <div class="pf-hd">
    <h2>My Profile</h2>
    <p>Manage your account details, password and how we reach you.</p>
  </div>

  <?php if (session()->getFlashdata('success')): ?><div class="alert a-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?><div class="alert a-err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <!-- Account details -->
  <div class="card">
    <div class="card-hd"><i class="ri-user-line"></i> Account Details</div>
    <div class="card-bd">
      <form method="post" action="<?= base_url('parent/profile/update') ?>"><?= csrf_field() ?>
        <div class="fld">
          <label>Full Name</label>
          <input type="text" name="name" value="<?= esc($account['name'] ?? '') ?>" required>
        </div>
        <div class="r2">
          <div class="fld">
            <label>Email <span style="font-weight:600;color:var(--text-secondary);">(your login — cannot change)</span></label>
            <input type="email" value="<?= esc($account['email'] ?? '') ?>" readonly>
          </div>
          <div class="fld">
            <label>Phone</label>
            <?= phone_field(['name'=>'phone','value'=>$account['phone']??'','cc'=>$account['phone_country_code']??'']) ?>
          </div>
        </div>
        <button class="btn" type="submit"><i class="ri-save-line"></i> Save Changes</button>
      </form>
    </div>
  </div>

  <!-- Change password -->
  <div class="card">
    <div class="card-hd"><i class="ri-lock-2-line"></i> Change Password</div>
    <div class="card-bd">
      <form method="post" action="<?= base_url('parent/profile/password') ?>"><?= csrf_field() ?>
        <div class="fld">
          <label>Current Password</label>
          <input type="password" name="current_password" required autocomplete="current-password">
        </div>
        <div class="r2">
          <div class="fld">
            <label>New Password</label>
            <input type="password" name="new_password" required autocomplete="new-password">
            <div class="hint">At least 8 characters.</div>
          </div>
          <div class="fld">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" required autocomplete="new-password">
          </div>
        </div>
        <button class="btn" type="submit"><i class="ri-key-2-line"></i> Update Password</button>
      </form>
    </div>
  </div>

  <!-- Communication preferences -->
  <div class="card">
    <div class="card-hd"><i class="ri-notification-3-line"></i> Communication</div>
    <div class="card-bd">
      <div class="comm">
        <div class="ic"><i class="ri-notification-3-line"></i></div>
        <div class="m"><div class="n">Portal notifications</div><div class="s">Announcements, payment reminders, attendance & schedule alerts in your portal.</div></div>
        <span class="on">On</span>
      </div>
      <div class="comm">
        <div class="ic"><i class="ri-mail-line"></i></div>
        <div class="m"><div class="n">Email to <?= esc($account['email'] ?? '') ?></div><div class="s">Important updates are also emailed to your login address.</div></div>
        <span class="on">On</span>
      </div>
      <div class="comm">
        <div class="ic"><i class="ri-message-3-line"></i></div>
        <div class="m"><div class="n">Messages from the school</div><div class="s">Direct conversations appear in your <a href="<?= base_url('parent/messages') ?>" style="color:var(--accent-text);font-weight:700;">Messages</a> inbox.</div></div>
        <span class="on">On</span>
      </div>
    </div>
  </div>

  <!-- Linked children -->
  <?php if (!empty($children)): ?>
  <div class="card">
    <div class="card-hd"><i class="ri-parent-line"></i> Linked Children</div>
    <div class="card-bd">
      <div class="kids">
        <?php foreach ($children as $c): ?>
          <a class="kid" href="<?= base_url('parent/child/'.$c['id']) ?>"><i class="ri-user-star-line" style="color:var(--accent);"></i> <?= esc($c['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="hint" style="margin-top:10px;">Children are linked to your account by email. Contact your school to add or remove a child.</div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
