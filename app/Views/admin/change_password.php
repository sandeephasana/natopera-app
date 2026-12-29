<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.cp-wrap{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;min-height:100vh;background:#f5f6f8;display:flex;align-items:center;justify-content:center;padding:40px 16px;}
.cp-card{background:#fff;border-radius:24px;border:1px solid #e5e7eb;box-shadow:0 8px 40px rgba(17, 24, 39,.10);padding:40px 44px;width:100%;max-width:440px;}
.cp-icon{width:64px;height:64px;border-radius:20px;background:var(--accent-grad);display:grid;place-items:center;font-size:30px;color:#fff;margin:0 auto 20px;}
.cp-title{font-size:24px;font-weight:900;color:#111111;text-align:center;margin:0 0 6px;}
.cp-sub{font-size:15px;color:#000;text-align:center;margin:0 0 28px;line-height:1.5;}
.cp-label{font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;}
.cp-input{width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;outline:none;transition:border .15s;box-sizing:border-box;}
.cp-input:focus{border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.1);}
.cp-field{margin-bottom:16px;position:relative;}
.cp-toggle{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#94a3b8;font-size:18px;padding:4px;}
.cp-btn{width:100%;padding:13px;background:var(--accent-grad);color:#fff;border:none;border-radius:14px;font-size:16px;font-weight:800;cursor:pointer;font-family:inherit;margin-top:8px;transition:.15s;}
.cp-btn:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(17,17,17,.3);}
.cp-rules{background:#f5f6f8;border-radius:10px;padding:12px 14px;font-size:13.5px;color:#000;line-height:1.7;margin-bottom:20px;}
.cp-rules li{list-style:none;display:flex;align-items:center;gap:6px;}
.cp-rules li i{color:#0369a1;}
.err-box{background:#fee2e2;border:1px solid #fca5a5;border-radius:10px;padding:10px 14px;font-size:14px;color:#b91c1c;margin-bottom:16px;}
.warn-box{background:#fff7ed;border:1px solid #fed7aa;border-radius:12px;padding:12px 14px;font-size:14px;color:#92400e;display:flex;gap:10px;align-items:flex-start;margin-bottom:24px;}
</style>

<div class="cp-wrap">
  <div class="cp-card">
    <div class="cp-icon"><i class="ri-lock-password-line"></i></div>
    <h1 class="cp-title">Set Your Password</h1>
    <p class="cp-sub">Your account was created with a temporary password.<br>Please set a new password to continue.</p>

    <div class="warn-box">
      <i class="ri-alert-line" style="font-size:20px;flex-shrink:0;"></i>
      <div>You cannot access any other part of the admin panel until this is done.</div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
      <div class="err-box"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (!empty(session()->getFlashdata('errors'))): ?>
      <div class="err-box">
        <?php foreach ((array)session()->getFlashdata('errors') as $e): ?>
          <div><i class="ri-error-warning-line"></i> <?= esc($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <ul class="cp-rules">
      <li><i class="ri-checkbox-circle-line"></i> At least 8 characters</li>
      <li><i class="ri-checkbox-circle-line"></i> Both fields must match</li>
    </ul>

    <form method="POST" action="<?= base_url('admin/change-password/save') ?>">

        <?php
        // V1.3.001: users NOT in the forced-change state must prove the current
        // password. Someone activating an account has none to give, so the
        // field is shown only when it is actually required.
        if ((int) (session()->get('must_change_password') ?? 0) !== 1): ?>
            <label class="cp-label" for="pw0">Current password</label>
            <input type="password" name="current_password" id="pw0" class="cp-input"
                   placeholder="Enter your current password" autocomplete="current-password" required>
        <?php endif; ?>

      <?= csrf_field() ?>

      <div class="cp-field">
        <label class="cp-label">New Password</label>
        <input type="password" name="password" id="pw1" class="cp-input" placeholder="Enter new password" autocomplete="new-password" required>
        <button type="button" class="cp-toggle" onclick="togglePw('pw1',this)"><i class="ri-eye-line"></i></button>
      </div>

      <div class="cp-field">
        <label class="cp-label">Confirm Password</label>
        <input type="password" name="password_confirm" id="pw2" class="cp-input" placeholder="Repeat new password" autocomplete="new-password" required>
        <button type="button" class="cp-toggle" onclick="togglePw('pw2',this)"><i class="ri-eye-line"></i></button>
      </div>

      <button type="submit" class="cp-btn"><i class="ri-shield-check-line"></i> Set Password &amp; Continue</button>
    </form>
  </div>
</div>

<script>
function togglePw(id, btn) {
  const inp = document.getElementById(id);
  const show = inp.type === 'password';
  inp.type = show ? 'text' : 'password';
  btn.innerHTML = show ? '<i class="ri-eye-off-line"></i>' : '<i class="ri-eye-line"></i>';
}
</script>
<?= $this->endSection() ?>
