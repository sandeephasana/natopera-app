<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password — NATOPERA</title>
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
    p  { font-size:15px; color:#000; margin-bottom:28px; line-height:1.6; }
    .msg-success { background:#d1fae5; border:1px solid #6ee7b7; border-radius:12px; padding:12px 14px; font-size:15px; color:#065f46; margin-bottom:20px; }
    .msg-error   { background:#fee2e2; border:1px solid #fca5a5; border-radius:12px; padding:12px 14px; font-size:15px; color:#b91c1c; margin-bottom:20px; }
    label { display:block; font-size:14px; font-weight:700; color:#374151; margin-bottom:7px; }
    input { width:100%; padding:13px 14px; border:1.5px solid #e5e7eb; border-radius:12px; font-size:16px; font-family:inherit; color:#111111; background:#fafafa; outline:none; transition:border-color .2s, box-shadow .2s; margin-bottom:20px; }
    input:focus { border-color:#0ea5e9; box-shadow:0 0 0 3px rgba(14, 165, 233,.1); background:#fff; }
    .btn { width:100%; padding:13px; background:linear-gradient(135deg,#111111,#2b2f36); color:#fff; font-size:16px; font-weight:800; border:none; border-radius:12px; cursor:pointer; transition:transform .2s, box-shadow .2s; }
    .btn:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(17,17,17,.4); }
    .back { text-align:center; margin-top:20px; font-size:14px; color:#000; }
    .back a { color:#0369a1; font-weight:700; text-decoration:none; }
  </style>
</head>
<body>
<div class="box">
  <div class="logo"><img src="<?= base_url('assets/images/logo-sm.png') ?>" alt="NATOPERA"></div>
  <h2>Reset Password</h2>
  <p>Enter your Student Login ID and we'll send a password reset link to your registered parent email.</p>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="msg-success"><?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="msg-error"><?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <form method="POST" action="<?= base_url('student/forgot-password') ?>">
    <?= csrf_field() ?>
    <label>Student Login ID</label>
    <input type="text" name="student_login_id" placeholder="Student Login ID" required autocomplete="username">
    <button type="submit" class="btn">Send Reset Link</button>
  </form>

  <div class="back"><a href="<?= base_url('student/login') ?>">← Back to Login</a></div>
</div>
</body>
</html>
