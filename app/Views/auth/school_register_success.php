<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Registration Received — NATOPERA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;min-height:100vh;display:flex;
      align-items:center;justify-content:center;padding:32px;
      background:linear-gradient(160deg,#101215 0%,#202328 50%,#101215 100%)}
    .card{background:#fff;border-radius:18px;box-shadow:0 24px 80px rgba(0,0,0,.25);
      padding:48px 44px;max-width:560px;width:100%;text-align:center}
    .tick{width:64px;height:64px;border-radius:50%;background:#d1fae5;color:#065f46;
      display:flex;align-items:center;justify-content:center;margin:0 auto 22px;font-size:34px;font-weight:900}
    h1{font-family:'EB Garamond',Georgia,serif;font-size:29px;color:#111111;margin-bottom:16px}
    p{font-size:16.5px;line-height:1.75;color:#374151;margin-bottom:12px}
    .note{margin-top:24px;padding:14px 18px;background:#f9fafb;border:1px solid #e5e7eb;
      border-radius:11px;font-size:15px;color:#000;line-height:1.6}
    .gift{margin:18px 0 6px;padding:14px 16px;border-radius:12px;background:#f0f9ff;border:1px solid #bae6fd;color:#0c4a6e;font-size:16px;line-height:1.55}
    .gift b{color:#0369a1}
    ol.next{text-align:left;margin:18px auto 0;padding-left:22px;max-width:420px;color:#374151;font-size:16px;line-height:1.7}
    .home{display:inline-block;margin-top:26px;color:#0369a1;font-weight:700;
      font-size:15.5px;text-decoration:none}
  </style>
</head>
<body>
  <div class="card">
    <div class="tick">&check;</div>
    <h1>Thank you. Your registration is complete.</h1>
    <p>We’ve received your school registration.</p>
    <?php if (! empty($promoEligible) && ! empty($promo['months'])): ?>
      <div class="gift"><b>You’ve claimed <?= (int) $promo['months'] ?> months of free access.</b><br>
        Your free period starts the day your school account is activated. No credit card is required.</div>
    <?php endif; ?>
    <ol class="next">
      <li>Our team reviews your application.</li>
      <li>Once approved, we email the account administrator a link to set a password.</li>
      <li>Sign in and start adding your classes and students.</li>
    </ol>
    <div class="note">
      Please keep an eye on your inbox — including your spam folder — for our response.
    </div>
    <a class="home" href="<?= base_url() ?>">Return to homepage</a>
  </div>
</body>
</html>
