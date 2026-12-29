<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Set New Password — NATOPERA</title>
  <link rel="shortcut icon" href="<?= base_url('assets/images/favicon.ico') ?>">
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #101215, #202328); }
    .box { background: #fff; border-radius: 24px; padding: 48px 44px; width: 100%; max-width: 440px; box-shadow: 0 24px 80px rgba(0,0,0,.4); position: relative; overflow: hidden; }
    .box::before { content:''; position:absolute; top:0; left:0; right:0; height:4px; background:linear-gradient(90deg,#7dd3fc,#0ea5e9,#0369a1); }
    .logo { display:flex; align-items:center; margin-bottom:28px; }
    .logo img { height:36px; }
    h2 { font-size:24px; font-weight:900; color:#111111; margin-bottom:6px; }
    p  { font-size:15px; color:#000; margin-bottom:28px; }
    .msg-error { background:#fee2e2; border:1px solid #fca5a5; border-radius:12px; padding:12px 14px; font-size:15px; color:#b91c1c; margin-bottom:20px; }
    label { display:block; font-size:14px; font-weight:700; color:#374151; margin-bottom:7px; }
    .field { margin-bottom:18px; }
    .input-wrap { position:relative; }
    input[type=password], input[type=text] { width:100%; padding:13px 44px 13px 14px; border:1.5px solid #e5e7eb; border-radius:12px; font-size:16px; font-family:inherit; color:#111111; background:#fafafa; outline:none; transition:border-color .2s, box-shadow .2s; }
    input:focus { border-color:#0ea5e9; box-shadow:0 0 0 3px rgba(14, 165, 233,.1); background:#fff; }
    .eye { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#000; }
    .req { font-size:13px; color:#000; margin-top:5px; }
    .btn { width:100%; padding:13px; background:linear-gradient(135deg,#111111,#2b2f36); color:#fff; font-size:16px; font-weight:800; border:none; border-radius:12px; cursor:pointer; margin-top:4px; transition:transform .2s, box-shadow .2s; }
    .btn:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(17,17,17,.4); }
    .back { text-align:center; margin-top:20px; font-size:14px; color:#000; }
    .back a { color:#0369a1; font-weight:700; text-decoration:none; }
  </style>
</head>
<body>
<div class="box">
  <div class="logo"><img src="<?= base_url('assets/images/logo-sm.png') ?>" alt="NATOPERA"></div>
  <h2>Set New Password</h2>
  <p>Choose a strong password for your student portal account.</p>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="msg-error"><?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <form method="POST" action="<?= base_url('student/reset-password') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= esc($token) ?>">

    <div class="field">
      <label>New Password</label>
      <div class="input-wrap">
        <input type="password" name="password" id="pwd1" placeholder="Minimum 8 characters" required>
        <button type="button" class="eye" onclick="toggle('pwd1','e1a','e1b')">
          <svg id="e1a" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg id="e1b" style="display:none" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        </button>
      </div>
      <p class="req">At least 8 characters</p>
    </div>

    <div class="field">
      <label>Confirm Password</label>
      <div class="input-wrap">
        <input type="password" name="confirm_password" id="pwd2" placeholder="Repeat password" required>
        <button type="button" class="eye" onclick="toggle('pwd2','e2a','e2b')">
          <svg id="e2a" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg id="e2b" style="display:none" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        </button>
      </div>
    </div>

    <button type="submit" class="btn">Update Password</button>
  </form>

  <div class="back"><a href="<?= base_url('student/login') ?>">← Back to Login</a></div>
</div>
<script>
function toggle(fieldId, openId, shutId) {
  const f = document.getElementById(fieldId);
  const show = f.type === 'password';
  f.type = show ? 'text' : 'password';
  document.getElementById(openId).style.display = show ? 'none' : '';
  document.getElementById(shutId).style.display = show ? '' : 'none';
}
</script>
</body>
</html>
