<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Activate your account — NATOPERA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;min-height:100vh;display:flex;
      align-items:center;justify-content:center;padding:32px;
      background:linear-gradient(160deg,#101215 0%,#202328 50%,#101215 100%)}
    .card{background:#fff;border-radius:18px;box-shadow:0 24px 80px rgba(0,0,0,.28);
      padding:40px 38px;max-width:470px;width:100%}
    .brand{font-family:'EB Garamond',Georgia,serif;font-size:24px;color:#111111;margin-bottom:4px}
    .sub{font-size:15px;color:#000;line-height:1.6;margin-bottom:22px}
    .who{background:#f9fafb;border:1px solid #e5e7eb;border-radius:11px;padding:11px 14px;margin-bottom:20px;font-size:14.5px;color:#374151}
    .who b{color:#111111}
    label{display:block;font-size:13.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px}
    input[type=password]{width:100%;padding:11px 13px;border:1px solid #d9dde3;border-radius:10px;
      font-family:inherit;font-size:16px;color:#111111;margin-bottom:6px}
    input:focus{outline:none;border-color:#38bdf8}
    .field{margin-bottom:16px}
    .hint{font-size:13px;color:#94a3b8;line-height:1.5}
    .meter{height:5px;border-radius:99px;background:#eef0f6;overflow:hidden;margin:8px 0 4px}
    .meter>span{display:block;height:100%;width:0;background:#ef4444;transition:width .2s,background .2s}
    .strength{font-size:13px;font-weight:700;color:#94a3b8}
    .btn{width:100%;padding:13px;border:none;border-radius:10px;cursor:pointer;font-family:inherit;
      font-size:16.5px;font-weight:800;color:#fff;background:linear-gradient(135deg,#111111,#2b2f36);
      box-shadow:0 6px 18px rgba(17,17,17,.28)}
    .btn:disabled{opacity:.55;cursor:not-allowed;box-shadow:none}
    .alert{background:#fee2e2;color:#b91c1c;border-radius:10px;padding:11px 14px;font-size:14.5px;font-weight:700;margin-bottom:16px}
    .alert ul{margin:6px 0 0 18px;font-weight:500}
    .exp{margin-top:18px;font-size:13.5px;color:#94a3b8;text-align:center;line-height:1.5}
  </style>
</head>
<body>
  <div class="card">
    <div class="brand">Set your password</div>
    <p class="sub">Activate your administrator account for <b><?= esc($schoolName) ?></b>.</p>

    <div class="who">
      <?php if ($adminName !== ''): ?><b><?= esc($adminName) ?></b><br><?php endif; ?>
      <?= esc($email) ?>
    </div>

    <?php if (session()->getFlashdata('errors')): ?>
      <div class="alert">Please correct the following:
        <ul><?php foreach ((array) session()->getFlashdata('errors') as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= base_url('activate') ?>" autocomplete="off">
        <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= esc($token) ?>">

      <div class="field">
        <label for="password">New password</label>
        <input type="password" id="password" name="password" required minlength="<?= (int) $minLength ?>" autocomplete="new-password">
        <div class="meter"><span id="bar"></span></div>
        <div class="strength" id="strength">At least <?= (int) $minLength ?> characters, including letters and numbers.</div>
      </div>

      <div class="field">
        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="<?= (int) $minLength ?>" autocomplete="new-password">
        <div class="hint" id="match"></div>
      </div>

      <button class="btn" type="submit" id="go">Activate my account</button>
    </form>

    <?php if (!empty($expiresAt)): ?>
      <p class="exp">This link can be used once and expires on
        <?= esc(date('M j, Y \a\t g:ia', strtotime($expiresAt))) ?>.</p>
    <?php endif; ?>
  </div>

  <script>
    // Client-side strength feedback only — the server is the authority.
    var pw = document.getElementById('password'),
        cf = document.getElementById('confirm_password'),
        bar = document.getElementById('bar'),
        st = document.getElementById('strength'),
        mt = document.getElementById('match'),
        min = <?= (int) $minLength ?>;

    function score(v) {
      var s = 0;
      if (v.length >= min) s++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
      if (/[0-9]/.test(v)) s++;
      if (/[^A-Za-z0-9]/.test(v)) s++;
      if (v.length >= min + 6) s++;
      return s;
    }
    pw.addEventListener('input', function () {
      var s = score(pw.value),
          labels = ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'],
          colors = ['#ef4444', '#f59e0b', '#eab308', '#10b981', '#059669'];
      bar.style.width = (s * 20) + '%';
      bar.style.background = colors[Math.max(0, s - 1)];
      st.textContent = pw.value ? labels[Math.max(0, s - 1)] : 'At least ' + min + ' characters, including letters and numbers.';
    });
    cf.addEventListener('input', function () {
      mt.textContent = cf.value && cf.value !== pw.value ? 'Passwords do not match yet.' : '';
    });
  </script>
</body>
</html>
