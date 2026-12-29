<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Parent Login · NATOPERA</title>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
<style>
*{box-sizing:border-box;}body{margin:0;font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:linear-gradient(135deg,#0c4a6e,#0ea5e9 60%,#38bdf8);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
/* Card chrome comes from the design system (.ds-card). Only the
   properties ds-card does not provide are scoped here. */
.auth-card{width:100%;max-width:410px;padding:34px 32px;border-radius:22px;box-shadow:0 24px 70px rgba(0,0,0,.3);}
.brand{display:flex;align-items:center;gap:9px;font-weight:900;font-size:21px;color:#0369a1;margin-bottom:4px;}
.brand i{font-size:27px;}
h1{font-size:22px;font-weight:900;margin:14px 0 4px;color:#111111;}
p.sub{font-size:15px;color:#000;margin:0 0 22px;}
label{display:block;font-size:14px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;}
input{width:100%;border:1px solid #d9dde3;border-radius:11px;padding:12px 14px;font-size:16px;font-family:inherit;margin-bottom:15px;}
input:focus{outline:none;border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.12);}
.btn{width:100%;background:linear-gradient(135deg,#111111,#2b2f36);color:#fff;border:none;border-radius:11px;padding:13px;font-size:16px;font-weight:800;cursor:pointer;font-family:inherit;}
.alert{border-radius:11px;padding:11px 14px;font-size:15px;font-weight:600;margin-bottom:16px;}
.alert.err{background:#fee2e2;color:#b91c1c;}.alert.ok{background:#d1fae5;color:#065f46;}
.foot{text-align:center;font-size:14.5px;color:#9099b0;margin-top:18px;}
.foot a{color:#0369a1;font-weight:700;text-decoration:none;}
</style>
</head>
<body>
<div class="ds-card auth-card">
  <div class="brand"><i class="ri-parent-line"></i> NATOPERA</div>
  <h1>Parent Portal</h1>
  <p class="sub">Sign in to follow your children's classes, fees and progress.</p>
  <?php if(session()->getFlashdata('error')): ?><div class="alert err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
  <?php if(session()->getFlashdata('success')): ?><div class="alert ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <form method="POST" action="<?= base_url('parent/login') ?>">
        <?= csrf_field() ?>
    <label>Email</label>
    <input type="email" name="email" placeholder="parent@email.com" value="<?= esc(old('email') ?? '') ?>" required>
    <label>Password</label>
    <input type="password" name="password" placeholder="••••••••" required>
    <button class="btn" type="submit"><i class="ri-login-box-line"></i> Sign in</button>
  </form>
  <div class="foot">First time here? <a href="<?= base_url('parent/claim') ?>">Set up your account</a></div>
</div>
</body>
</html>
