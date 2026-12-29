<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Portal — NATOPERA</title>
  <link rel="shortcut icon" href="<?= base_url('assets/images/favicon.ico') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;
      min-height: 100vh;
      display: flex;
      background: #101215;
      overflow-x: hidden;
    }

    /* ── Hero panel ─────────────────────────────── */
    .hero {
      flex: 1;
      position: relative;
      overflow: hidden;
      background: linear-gradient(160deg, #101215 0%, #202328 50%, #101215 100%);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 60px 40px;
      min-width: 0;
    }
    .hero::before {
      content: '';
      position: absolute; inset: 0;
      background: radial-gradient(ellipse 80% 60% at 50% 30%, rgba(14, 165, 233,.35) 0%, transparent 70%),
                  radial-gradient(ellipse 60% 40% at 80% 70%, rgba(100, 116, 139,.2) 0%, transparent 60%);
    }
    .orb {
      position: absolute; border-radius: 50%;
      filter: blur(60px); pointer-events: none;
    }
    .orb-1 { width:350px; height:350px; top:-80px; left:-80px; background:rgba(14, 165, 233,.25); }
    .orb-2 { width:280px; height:280px; bottom:-60px; right:-60px; background:rgba(100, 116, 139,.2); }
    .orb-3 { width:180px; height:180px; top:45%; left:60%; background:rgba(251,191,36,.15); }

    .hero-content { position:relative; z-index:2; text-align:center; max-width:460px; }

    .hero-pill {
      display:inline-flex; align-items:center; gap:8px;
      background:rgba(255,255,255,.08); backdrop-filter:blur(12px);
      border:1px solid rgba(255,255,255,.12); border-radius:99px;
      padding:6px 16px; font-size:14px; font-weight:700;
      color:rgba(255,255,255,.8); letter-spacing:.6px; text-transform:uppercase;
      margin-bottom:24px;
    }
    .hero-pill span { width:7px; height:7px; border-radius:50%; background:#7dd3fc; display:inline-block; }

    .hero-title {
      font-family: 'EB Garamond', serif;
      font-size: clamp(34px, 5vw, 54px);
      font-weight: 700;
      color: #fff;
      line-height: 1.15;
      margin-bottom: 16px;
    }
    .hero-title em { font-style:italic; color:#7dd3fc; }
    .hero-sub { font-size:17px; color:rgba(255,255,255,.6); line-height:1.7; margin-bottom:36px; }

    .hero-stats {
      display: flex; justify-content: center; gap: 30px;
      flex-wrap: wrap;
    }
    .stat { text-align: center; }
    .stat-val { font-size: 28px; font-weight: 900; color: #fff; }
    .stat-lbl { font-size: 13px; color: rgba(255,255,255,.5); text-transform: uppercase; letter-spacing: .8px; margin-top: 2px; }

    /* ── Login panel ────────────────────────────── */
    .login-panel {
      width: 40%;
      flex-shrink: 0;
      background: #fff;
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 50px 48px;
      position: relative;
    }
    .login-panel::before {
      content: '';
      position: absolute; top: 0; left: 0; right: 0; height: 4px;
      background: linear-gradient(90deg,#7dd3fc,#0ea5e9,#0369a1);
    }

    .panel-logo { display: flex; align-items: center; gap: 12px; margin-bottom: 36px; }
    .panel-logo img { height: 40px; }

    .panel-title { font-size: 26px; font-weight: 900; color: #111111; margin-bottom: 6px; }
    .panel-sub   { font-size: 15px; color: #000; margin-bottom: 32px; }

    .error-box {
      background: #fee2e2; border: 1px solid #fca5a5; border-radius: 12px;
      padding: 12px 14px; font-size: 15px; color: #b91c1c;
      display: flex; align-items: flex-start; gap: 8px;
      margin-bottom: 20px;
    }

    .field { margin-bottom: 18px; }
    .field label { display: block; font-size: 14px; font-weight: 700; color: #374151; margin-bottom: 7px; }
    .input-wrap { position: relative; }
    .input-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #000; width: 18px; }
    .field input {
      width: 100%; padding: 13px 14px 13px 44px;
      border: 1.5px solid #e5e7eb; border-radius: 12px;
      font-size: 16px; font-family: inherit; color: #111111;
      background: #fafafa; outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    .field input:focus { border-color: #0ea5e9; box-shadow: 0 0 0 3px rgba(14, 165, 233,.1); background: #fff; }
    .eye-btn { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #000; padding: 4px; }

    .field-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; }
    .remember { display: flex; align-items: center; gap: 7px; font-size: 15px; color: #000; cursor: pointer; }
    .remember input { width: 15px; height: 15px; accent-color: #0ea5e9; }
    .forgot { font-size: 14px; font-weight: 700; color:#0369a1; text-decoration: none; }
    .forgot:hover { color: #075985; }

    .btn-login {
      width: 100%; padding: 14px;
      background: linear-gradient(135deg,#111111,#2b2f36);
      color: #fff; font-size: 17px; font-weight: 800;
      border: none; border-radius: 14px; cursor: pointer;
      transition: transform .2s, box-shadow .2s;
      box-shadow: 0 4px 20px rgba(17,17,17,.35);
    }
    .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(17,17,17,.45); }

    .switch-link { text-align: center; margin-top: 24px; font-size: 14px; color: #000; }
    .switch-link a { color:#0369a1; font-weight: 700; text-decoration: none; }

    .panel-footer { margin-top: auto; padding-top: 32px; font-size: 13px; color: #d1d5db; text-align: center; }

    @media (max-width: 860px) {
      .hero { display: none; }
      .login-panel { width: 100%; padding: 40px 28px; }
    }
  </style>
</head>
<body>

<div class="hero">
  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>
  <div class="orb orb-3"></div>
  <div class="hero-content">
    <div class="hero-pill"><span></span> Student Portal</div>
    <h1 class="hero-title">Your <em>Dance</em><br>Journey Starts Here</h1>
    <p class="hero-sub">Track your classes, attendance, and upcoming performances — all in one place.</p>
    <div class="hero-stats">
      <div class="stat"><div class="stat-val">500+</div><div class="stat-lbl">Students</div></div>
      <div class="stat"><div class="stat-val">30+</div><div class="stat-lbl">Classes</div></div>
      <div class="stat"><div class="stat-val">15+</div><div class="stat-lbl">Instructors</div></div>
    </div>
  </div>
</div>

<div class="login-panel">

  <div class="panel-logo">
    <img src="<?= base_url('assets/images/logo-sm.png') ?>" alt="NATOPERA">
  </div>

  <h2 class="panel-title">Student Login</h2>
  <p class="panel-sub">Sign in to access your student portal</p>

  <?php if (session()->getFlashdata('error')): ?>
  <div class="error-box">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
    <?= esc(session()->getFlashdata('error')) ?>
  </div>
  <?php endif; ?>

  <form method="POST" action="<?= base_url('student/login') ?>">
    <?= csrf_field() ?>

    <div class="field">
      <label>Student Login ID</label>
      <div class="input-wrap">
        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
        <input type="text" name="login_id" placeholder="Your Student Login ID"
               value="<?= esc(get_cookie('remember_email') ?? '') ?>" required autocomplete="username">
      </div>
    </div>

    <div class="field">
      <label>Password</label>
      <div class="input-wrap">
        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        <input type="password" name="password" id="pwd" placeholder="••••••••" required autocomplete="current-password">
        <button type="button" class="eye-btn" onclick="togglePwd()">
          <svg id="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg id="eye-shut" style="display:none" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        </button>
      </div>
    </div>

    <div class="field-row">
      <label class="remember">
        <input type="checkbox" name="remember" value="1"> Remember me
      </label>
      <a href="<?= base_url('student/forgot-password') ?>" class="forgot">Forgot password?</a>
    </div>

    <button type="submit" class="btn-login">Sign In to Student Portal</button>

  </form>

  

  <div class="panel-footer">
    &copy; <span id="yr"></span> NATOPERA. All rights reserved.
  </div>

</div>

<script>
  document.getElementById('yr').textContent = new Date().getFullYear();
  function togglePwd() {
    const inp = document.getElementById('pwd');
    const open = document.getElementById('eye-open');
    const shut = document.getElementById('eye-shut');
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    open.style.display = show ? 'none' : '';
    shut.style.display = show ? '' : 'none';
  }
</script>
<?php /* V1.2.000 — one-shot public celebration after a successful self-registration (flash only; renders nothing otherwise) */ ?>
<?= $this->include('partials/celebrate') ?>
</body>
</html>
