<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Account activated — NATOPERA</title>
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;min-height:100vh;display:flex;align-items:center;
      justify-content:center;padding:32px;background:linear-gradient(160deg,#101215 0%,#202328 50%,#101215 100%)}
    .card{background:#fff;border-radius:18px;box-shadow:0 24px 80px rgba(0,0,0,.28);padding:46px 42px;max-width:480px;width:100%;text-align:center}
    .tick{width:62px;height:62px;border-radius:50%;background:#d1fae5;color:#065f46;display:flex;align-items:center;
      justify-content:center;margin:0 auto 20px;font-size:33px;font-weight:900}
    h1{font-family:'EB Garamond',Georgia,serif;font-size:27px;color:#111111;margin-bottom:12px}
    p{font-size:16px;line-height:1.7;color:#374151;margin-bottom:20px}
    .btn{display:inline-block;padding:12px 26px;border-radius:10px;color:#fff;text-decoration:none;font-weight:800;
      font-size:16px;background:linear-gradient(135deg,#111111,#2b2f36);box-shadow:0 6px 18px rgba(17,17,17,.28)}
  </style>
</head>
<body>
  <div class="card">
    <div class="tick">&check;</div>
    <h1>Account activated</h1>
    <p><?= esc($message ?? 'Your account is active. You can now sign in.') ?></p>
    <a class="btn" href="<?= base_url('school/login') ?>">Go to sign in</a>
  </div>
</body>
</html>
