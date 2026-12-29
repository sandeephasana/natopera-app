<?php
/**
 * PUBLIC school registration page — presentation only.
 *
 * Every field name, id, endpoint, CSRF field and JavaScript hook the backend and the OTP flow rely on is unchanged
 * (form#regForm → POST register-school; #email/#otpSendBtn/#otpPanel/.otp-d/#otpVerifyBtn/#emailVerified/#submitBtn …).
 * The server stays the only authority: the inline validation below mirrors its rules for convenience, never replaces them.
 */
$fieldErrors = (array) session()->getFlashdata('errors');   // keyed by input name (validator->getErrors())
$err         = static fn (string $k): string => isset($fieldErrors[$k]) ? (string) $fieldErrors[$k] : '';
$bad         = static fn (string $k): string => isset($fieldErrors[$k]) ? ' aria-invalid="true"' : '';
// The address already proven in THIS browser session (server-side truth), else whatever was typed before an error.
$emailValue  = old('email') ?: (string) ($verifiedEmail ?? '');

// Small inline icon set (stroke icons, decorative → aria-hidden)
$icon = static function (string $n): string {
    $p = [
        'school'  => '<path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/><path d="M12 9v.01"/>',
        'user'    => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'pin'     => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'check'   => '<path d="M20 6L9 17l-5-5"/>',
        'gift'    => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v9H5v-9M7.5 8a2.5 2.5 0 0 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 0 1 0 5"/>',
        'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'file'    => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
        'badge'   => '<path d="M12 2l2.4 2.1 3.2-.2 1 3 2.6 1.9-1 3 1 3-2.6 1.9-1 3-3.2-.2L12 22l-2.4-2.1-3.2.2-1-3L2.8 15.2l1-3-1-3 2.6-1.9 1-3 3.2.2z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'lock'    => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'alert'   => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
    ][$n] ?? '';

    return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p . '</svg>';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#0369a1">
  <title>Register Your School — NATOPERA</title>
  <link rel="icon" href="<?= base_url('assets/images/logo-sm.png') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
  <?php if ($captchaEnabled && $captchaProvider === 'turnstile'): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  <?php elseif ($captchaEnabled && $captchaProvider === 'recaptcha'): ?>
    <script src="https://www.google.com/recaptcha/api.js?render=<?= esc($captchaSiteKey) ?>"></script>
  <?php endif; ?>
  <style>
    :root{
      --p:#0369a1; --p2:#0ea5e9; --p-soft:#f0f9ff; --p-line:#bae6fd; --p-ink:#0c4a6e;
      --ink:#111111; --ink2:#51565c; --muted:#646971; --line:#e3ebf1; --field:#cfdde4; --bg:#f5f7fa;
      --ok:#047857; --ok-bg:#ecfdf5; --ok-line:#a7f3d0; --err:#b91c1c; --err-bg:#fef2f2; --err-line:#fecaca;
      --card-shadow:0 1px 2px rgba(17, 17, 17,.04),0 8px 24px rgba(12, 74, 110,.06);
      --ring:0 0 0 3px rgba(14, 165, 233,.22);
    }
    *,*::before,*::after{box-sizing:border-box}
    html{-webkit-text-size-adjust:100%;scroll-behavior:smooth}
    body{margin:0;min-height:100vh;font-family:'EB Garamond',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;color:var(--ink);
      line-height:1.5;background:radial-gradient(900px 320px at 50% -140px,#eaf2f8 0%,rgba(234, 242, 248,0) 70%),var(--bg)}
    [hidden]{display:none !important}
    a{color:var(--p)} a:hover{color:var(--p-ink)}
    :focus-visible{outline:3px solid #7dd3fc;outline-offset:2px;border-radius:6px}
    .sr{position:absolute !important;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    .skip{position:absolute;left:12px;top:-48px;background:#fff;color:var(--p);padding:8px 14px;border-radius:8px;font-weight:700;z-index:99;box-shadow:var(--card-shadow)}
    .skip:focus{top:12px}

    /* ── frame ───────────────────────────────────────────── */
    .rg{max-width:1140px;margin:0 auto;padding:18px 24px 56px}
    .rg-top{display:flex;align-items:center;justify-content:space-between;gap:16px}
    .rg-logo{display:inline-flex;line-height:0;border-radius:8px}
    .rg-logo img{height:38px;width:auto;display:block}
    .rg-signin{margin:0;font-size:16px;color:var(--ink2)} .rg-signin a{font-weight:700;text-decoration:none;margin-left:4px}
    .rg-signin a:hover{text-decoration:underline}

    .rg-hero{text-align:center;padding:26px 0 4px}
    .rg-hero h1{margin:0;font-size:32px;line-height:1.15;font-weight:800;letter-spacing:-.025em}
    .rg-sub{margin:10px auto 0;max-width:720px;font-size:17.5px;color:var(--ink2)}
    .promo{display:flex;align-items:center;gap:16px;max-width:820px;margin:18px auto 0;padding:16px 20px;border-radius:16px;text-align:left;
      background:linear-gradient(120deg,#0369a1 0%,#0ea5e9 100%);color:#fff;box-shadow:0 10px 28px rgba(3,105,161,.22)}
    .promo .pi{flex:0 0 auto;width:48px;height:48px;border-radius:14px;background:#fde047;color:#0c4a6e;display:grid;place-items:center}
    .promo .pi svg{width:24px;height:24px}
    .promo b{display:block;font-size:21px;line-height:1.2;letter-spacing:-.01em}
    .promo p{margin:4px 0 0;font-size:15.5px;color:#e0f2fe;line-height:1.45}
    .promo .nocard{display:inline-block;margin-top:8px;padding:3px 10px;border-radius:999px;background:#fde047;color:#0c4a6e;font-size:12.5px;font-weight:800;letter-spacing:.06em}
    .promo-ended{max-width:820px;margin:16px auto 0;padding:12px 16px;border-radius:12px;background:#f5f7fa;border:1px solid var(--line);font-size:15.5px;color:var(--ink2)}

    /* progress */
    .steps{list-style:none;display:flex;margin:22px auto 0;padding:0;max-width:600px}
    .steps li{position:relative;flex:1;display:flex;flex-direction:column;align-items:center;text-align:center;gap:7px;font-size:15px;font-weight:700;color:var(--muted)}
    .steps li + li::before{content:'';position:absolute;top:15px;right:50%;width:100%;height:2px;background:var(--line);z-index:0}
    .steps .dot{position:relative;z-index:1;width:32px;height:32px;border-radius:50%;display:grid;place-items:center;background:#fff;border:2px solid var(--field);
      font-size:15px;font-weight:800;color:var(--muted);transition:background .2s,border-color .2s,color .2s,box-shadow .2s}
    .steps .dot svg{display:none;width:16px;height:16px}
    .steps li.is-active{color:var(--ink)}
    .steps li.is-active .dot{background:var(--p2);border-color:var(--p2);color:#fff;box-shadow:0 0 0 5px rgba(14, 165, 233,.16)}
    .steps li.is-done{color:var(--p)}
    .steps li.is-done .dot{background:var(--p);border-color:var(--p);color:#fff}
    .steps li.is-done .dot .n{display:none} .steps li.is-done .dot svg{display:block}
    .steps li.is-done + li::before,.steps li.is-active::before{background:var(--p2)}

    .rg-grid{display:grid;grid-template-columns:minmax(0,34fr) minmax(0,66fr);gap:28px;align-items:start;margin-top:28px}

    /* ── aside (brand + reassurance) ─────────────────────── */
    .aside{position:sticky;top:20px;padding:24px;border-radius:16px;border:1px solid #bae6fd;
      background:linear-gradient(165deg,#f4f9fb 0%,#ebf3f8 100%)}
    .aside h2{margin:0 0 8px;font-size:21px;line-height:1.25;font-weight:800;color:#0c4a6e;letter-spacing:-.01em}
    .aside p{margin:0;font-size:16px;color:#3d677a}
    .benefits{list-style:none;margin:20px 0 0;padding:0;display:grid;gap:16px}
    .benefits li{display:flex;gap:12px;align-items:flex-start}
    .benefits .bi{flex:0 0 34px;height:34px;border-radius:10px;background:#fff;color:var(--p);display:grid;place-items:center;box-shadow:0 1px 2px rgba(12, 74, 110,.12)}
    .benefits b{display:block;font-size:16px;color:#0c4a6e;line-height:1.3}
    .benefits span{display:block;font-size:14.5px;color:#4b5563;margin-top:2px}
    .aside .note{margin-top:20px;padding-top:16px;border-top:1px solid #d9e8f3;font-size:14.5px;color:#4b5563;display:flex;gap:8px;align-items:flex-start}
    .aside .note svg{flex:0 0 auto;margin-top:1px}

    /* ── form cards ──────────────────────────────────────── */
    .card{background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:var(--card-shadow);padding:20px 22px;margin-bottom:14px}
    .card-hd{display:flex;align-items:center;gap:10px;margin:0 0 16px}
    .card-hd .ci{flex:0 0 32px;height:32px;border-radius:9px;background:var(--p-soft);color:var(--p);display:grid;place-items:center}
    .card-hd h2{margin:0;font-size:17.5px;font-weight:800;letter-spacing:-.005em}
    .g{display:grid;grid-template-columns:minmax(0,1fr);gap:14px 16px}   /* minmax(0,…): no child can widen its track past the card */
    .g2{grid-template-columns:repeat(2,minmax(0,1fr))}
    .g-contact{grid-template-columns:minmax(0,1fr) minmax(0,1fr) minmax(0,1.45fr)}
    .g-loc{grid-template-columns:minmax(0,1.3fr) minmax(0,1fr) minmax(0,1fr) minmax(0,.8fr)}   /* Country needs the most room; ZIP the least */
    .full{grid-column:1/-1}
    .fld{min-width:0;display:flex;flex-direction:column;gap:6px}
    label{font-size:15px;font-weight:700;color:var(--ink)}
    .req{color:var(--err);margin-left:2px}
    .opt{font-weight:500;color:var(--muted);font-size:14px;margin-left:4px}
    input[type=text],input[type=email],input[type=tel],input[type=url],select{
      width:100%;height:44px;padding:0 13px;border:1px solid var(--field);border-radius:10px;background:#fff;color:var(--ink);
      font:inherit;font-size:17px;transition:border-color .15s,box-shadow .15s,background .15s}
    select{appearance:none;-webkit-appearance:none;padding-right:38px;cursor:pointer;
      background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%235f5b7a' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") no-repeat right 12px center}
    input::placeholder{color:#717780;opacity:1}
    input:hover:not(:disabled):not([readonly]),select:hover{border-color:#b6bbc4}
    input:focus,select:focus{outline:none;border-color:var(--p2);box-shadow:var(--ring)}
    input[readonly]{background:#f2f3f5;color:var(--ink2);cursor:default}
    [aria-invalid="true"]{border-color:var(--err) !important} [aria-invalid="true"]:focus{box-shadow:0 0 0 3px rgba(185,28,28,.18) !important}
    .hint{font-size:14px;color:var(--muted);line-height:1.45}
    .err{font-size:14.5px;font-weight:600;color:var(--err);line-height:1.4} .err:empty{display:none}

    .alert{display:flex;gap:10px;padding:12px 14px;border-radius:12px;font-size:15.5px;font-weight:600;margin:0 0 14px;background:var(--err-bg);color:var(--err);border:1px solid var(--err-line)}
    .alert svg{flex:0 0 auto;margin-top:1px} .alert ul{margin:4px 0 0 18px;padding:0;font-weight:500}

    /* buttons */
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:44px;padding:0 18px;border-radius:10px;border:1px solid transparent;cursor:pointer;
      font:inherit;font-size:16px;font-weight:800;white-space:nowrap;transition:transform .15s,box-shadow .15s,background .15s,color .15s,border-color .15s}
    .btn-sm{background:var(--p-soft);color:var(--p);border-color:var(--p-line)}
    .btn-sm:hover:not([disabled]){background:#e0f2fe;border-color:#7dd3fc}
    .btn-solid{background:linear-gradient(135deg,#111111,#2b2f36);color:#fff;border-color:transparent}
    .btn-solid:hover:not([disabled]){box-shadow:0 6px 16px rgba(17,17,17,.28)}
    .btn[disabled]{cursor:not-allowed}
    .btn-sm[disabled]{opacity:.7}
    .btn-primary{width:100%;height:50px;font-size:17px;border-radius:12px;background:linear-gradient(135deg,#111111,#2b2f36);color:#fff;
      box-shadow:0 8px 18px rgba(17,17,17,.26)}
    .btn-primary:hover:not([disabled]){transform:translateY(-1px);box-shadow:0 10px 22px rgba(17,17,17,.32)}
    .btn-primary[disabled]{background:#e3eef6;color:#5a869b;box-shadow:none}
    .is-loading::before{content:'';width:15px;height:15px;border-radius:50%;border:2.5px solid currentColor;border-right-color:transparent;animation:spin .7s linear infinite;flex:0 0 auto}
    @keyframes spin{to{transform:rotate(360deg)}}

    /* email + OTP */
    .email-row{display:flex;gap:10px}
    .email-row input{flex:1;min-width:0}
    .msg{font-size:14.5px;font-weight:600;line-height:1.45} .msg:empty{display:none}
    .msg.err{color:var(--err)} .msg.ok{color:var(--ok)} .msg.info{color:var(--ink2)} .msg a{font-weight:700}
    .otp-panel{margin-top:2px;padding:14px 16px;border:1px solid var(--p-line);background:var(--p-soft);border-radius:12px}
    .otp-head{display:flex;justify-content:space-between;align-items:baseline;gap:6px 14px;flex-wrap:wrap;font-size:15.5px;color:var(--ink2)}
    .otp-head strong{color:var(--ink);word-break:break-all}
    .otp-timer{font-size:14.5px;font-weight:700;color:var(--p);font-variant-numeric:tabular-nums}
    .otp-row{display:flex;align-items:center;gap:12px 14px;flex-wrap:wrap;margin-top:12px}
    .otp-boxes{display:flex;gap:8px}
    .otp-boxes .otp-d{width:46px;height:52px;padding:0;text-align:center;font:inherit;font-size:24px;font-weight:800;color:var(--ink);
      border:1.5px solid var(--p-line);border-radius:10px;background:#fff;caret-color:var(--p2)}
    .otp-boxes .otp-d:focus{outline:none;border-color:var(--p2);box-shadow:var(--ring)}
    .otp-boxes .otp-d.bad{border-color:var(--err);animation:shake .3s}
    @keyframes shake{25%{transform:translateX(-4px)}75%{transform:translateX(4px)}}
    .otp-panel .msg{margin-top:10px}
    .verified{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:11px 14px;border-radius:10px;background:var(--ok-bg);border:1px solid var(--ok-line);color:#065f46;font-size:16px;font-weight:800}
    .verified svg{flex:0 0 auto}
    .linkbtn{margin-left:auto;background:none;border:0;padding:4px 2px;font:inherit;font-size:14.5px;font-weight:700;color:#065f46;text-decoration:underline;cursor:pointer}

    /* consent + submit */
    .check{display:flex;gap:11px;align-items:flex-start;font-size:16px;font-weight:500;color:var(--ink);line-height:1.5;cursor:pointer}
    .check input{flex:0 0 auto;width:19px;height:19px;margin:2px 0 0;accent-color:var(--p2);cursor:pointer}
    .checks{display:grid;gap:12px}
    .submit-hint{display:flex;align-items:center;justify-content:center;gap:7px;margin:12px 0 0;font-size:15px;font-weight:600;color:var(--muted);text-align:center}
    .submit-hint svg{width:16px;height:16px}
    .submit-hint.is-ok{color:var(--ok)}
    .fine{margin:14px 0 0;font-size:14px;color:var(--muted);text-align:center}
    .hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}

    /* shared phone component (partials/phone_input.php) — restyled from the page, component untouched */
    .rg .ph-field{gap:8px}
    .rg .ph-cc-wrap{flex:0 0 96px}
    .rg .ph-cc-btn{min-height:44px;padding:0 10px;border:1px solid var(--field);border-radius:10px;font-size:16px;color:var(--ink)}
    .rg .ph-cc-btn:hover{border-color:#b6bbc4}
    .rg .ph-cc-btn:focus-visible{outline:none;border-color:var(--p2);box-shadow:var(--ring)}
    .rg .ph-num{height:44px;padding:0 12px;border:1px solid var(--field);border-radius:10px;font-size:17px;color:var(--ink);background:#fff}
    .rg .ph-num:focus{outline:none;border-color:var(--p2);box-shadow:var(--ring)}
    .rg .ph-pop{z-index:60}

    /* ── responsive ──────────────────────────────────────── */
    @media (max-width:959px){
      .rg{padding:14px 16px 40px}
      .rg-top{flex-direction:column;gap:8px}
      .rg-hero{padding-top:16px}
      .rg-hero h1{font-size:28px}
      .rg-sub{font-size:16.5px}
      .promo{gap:12px;padding:14px 16px}.promo b{font-size:18.5px}.promo .pi{width:40px;height:40px}
      .rg-grid{grid-template-columns:minmax(0,1fr);margin-top:22px}
      .aside{display:none}                       /* branding panel hidden on tablet/mobile — the header + progress carry the message */
    }
    @media (max-width:640px){
      .card{padding:16px}
      .g2{grid-template-columns:minmax(0,1fr)}
      .g-contact,.g-loc{grid-template-columns:repeat(2,minmax(0,1fr))}
      .g-contact .fld-phone{grid-column:1/-1}
      .email-row{flex-direction:column}
      .email-row input{flex:0 0 auto}
      .email-row .btn{width:100%}
      input[type=text],input[type=email],input[type=tel],input[type=url],select,.rg .ph-num{font-size:18px}   /* no iOS zoom-on-focus */
      .otp-row{flex-direction:column;align-items:stretch}
      .otp-boxes{gap:6px}
      .otp-boxes .otp-d{flex:1 1 0;min-width:0;width:0;max-width:56px;height:50px;font-size:22px}   /* width:0 → contributes nothing to min-content, so six boxes can never force the row wider than the phone */
      .otp-row .btn{width:100%}
      .linkbtn{margin-left:0}
      .rg .ph-cc-wrap{flex-basis:104px}
    }
    @media (max-width:359px){ .g-contact,.g-loc{grid-template-columns:minmax(0,1fr)} }
    @media (max-width:400px){
      .rg{padding:12px 12px 32px} .card{padding:14px}
      .steps li{font-size:13.5px;gap:6px} .steps .dot{width:28px;height:28px} .steps li + li::before{top:13px}
      .rg-hero h1{font-size:26px}
    }
    @media (prefers-reduced-motion:reduce){*{animation:none !important;transition:none !important;scroll-behavior:auto !important}}
  </style>
</head>
<body>
  <a class="skip" href="#regForm">Skip to the registration form</a>

  <div class="rg">
    <header class="rg-top">
      <a class="rg-logo" href="<?= base_url() ?>" aria-label="NATOPERA home"><img src="<?= base_url('assets/images/logo.svg') ?>" alt="NATOPERA" width="140" height="40"></a>
      <p class="rg-signin">Already have an account? <a href="<?= base_url('school/login') ?>">Sign in</a></p>
    </header>

    <section class="rg-hero" aria-labelledby="pgTitle">
      <h1 id="pgTitle">Welcome to NATOPERA!</h1>
      <p class="rg-sub">Register your dance, music or performing arts school and manage students, classes, attendance and payments in one platform.</p>
      <?php $promo = $promo ?? ['open' => false, 'ended' => false]; ?>
      <?php if (! empty($promo['open'])): ?>
        <div class="promo" role="note" aria-label="Promotional offer">
          <span class="pi" aria-hidden="true"><?= $icon('gift') ?></span>
          <div>
            <b>Get <?= (int) $promo['months'] ?> months free!</b>
            <p>Complete your school registration before <?= esc($promo['deadline']) ?>, to claim your free access.</p>
            <span class="nocard">NO CREDIT CARD REQUIRED TO GET STARTED</span>
          </div>
        </div>
      <?php elseif (! empty($promo['ended'])): ?>
        <p class="promo-ended">Our <?= (int) $promo['months'] ?>-months-free offer ended on <?= esc($promo['deadline']) ?>. You can still register your school, and our team will set up your account under our standard plans.</p>
      <?php endif; ?>
      <ol class="steps" id="steps" aria-label="Registration progress">
        <li data-step="1" class="is-active" aria-current="step"><span class="dot"><span class="n">1</span><?= $icon('check') ?></span><span>School Details</span><span class="sr"></span></li>
        <li data-step="2"><span class="dot"><span class="n">2</span><?= $icon('check') ?></span><span>Verify Email</span><span class="sr"></span></li>
        <li data-step="3"><span class="dot"><span class="n">3</span><?= $icon('check') ?></span><span>Submit Application</span><span class="sr"></span></li>
      </ol>
      <div class="sr" id="liveStatus" role="status" aria-live="polite"></div>
    </section>

    <div class="rg-grid">
      <aside class="aside" aria-label="About registering with NATOPERA">
        <h2>Bring your school to NATOPERA</h2>
        <p>Register your performing-arts school and our team will review your application.</p>
        <ul class="benefits">
          <li><span class="bi"><?= $icon('file') ?></span><div><b>Submit your school details</b><span>Tell us about your school and its primary contact.</span></div></li>
          <li><span class="bi"><?= $icon('mail') ?></span><div><b>Verify your email</b><span>We send a 6-digit code to confirm your address.</span></div></li>
          <li><span class="bi"><?= $icon('badge') ?></span><div><b>Get approved by NATOPERA</b><span>Every application is reviewed before an account is activated.</span></div></li>
        </ul>
        <div class="note"><?= $icon('shield') ?><span>No payment or password is required at this stage.</span></div>
      </aside>

      <main>
        <?php if (session()->getFlashdata('error')): ?>
          <div class="alert alert-error"><?= $icon('alert') ?><div role="alert"><?= esc(session()->getFlashdata('error')) ?></div></div>
        <?php endif; ?>
        <?php if ($fieldErrors): ?>
          <div class="alert alert-error"><?= $icon('alert') ?><div role="alert">Please correct the following:
            <ul><?php foreach ($fieldErrors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
          </div></div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('register-school') ?>" autocomplete="on" novalidate id="regForm">
        <?= csrf_field() ?>

          <!-- Honeypot: hidden from humans, irresistible to bots. -->
          <div class="hp" aria-hidden="true">
            <label for="<?= esc($honeypotField) ?>">Leave this field empty</label>
            <input type="text" id="<?= esc($honeypotField) ?>" name="<?= esc($honeypotField) ?>" value="" tabindex="-1" autocomplete="off">
          </div>

          <!-- 1 · School information -->
          <section class="card" aria-labelledby="hSchool">
            <div class="card-hd"><span class="ci"><?= $icon('school') ?></span><h2 id="hSchool">School information</h2></div>
            <div class="g g2">
              <div class="fld full">
                <label for="school_name">School name <span class="req" aria-hidden="true">*</span></label>
                <input type="text" id="school_name" name="school_name" required aria-required="true" maxlength="150" autocomplete="organization" placeholder="e.g. Natya Kala Academy"
                       aria-describedby="e_school_name" value="<?= esc(old('school_name')) ?>"<?= $bad('school_name') ?>>
                <div class="err" id="e_school_name"><?= esc($err('school_name')) ?></div>
              </div>
              <div class="fld">
                <label for="school_type">School type <span class="opt">Optional</span></label>
                <select id="school_type" name="school_type">
                  <option value="">Select…</option>
                  <?php foreach ($schoolTypes as $k => $label): ?>
                    <option value="<?= esc($k) ?>" <?= old('school_type') === $k ? 'selected' : '' ?>><?= esc($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="fld">
                <label for="website">Website <span class="opt">Optional</span></label>
                <input type="url" id="website" name="website" placeholder="https://example.com" maxlength="190" inputmode="url" autocapitalize="off" spellcheck="false" autocomplete="url"
                       aria-describedby="h_website e_website" value="<?= esc(old('website')) ?>"<?= $bad('website') ?>>
                <div class="hint" id="h_website">Include https://</div>
                <div class="err" id="e_website"><?= esc($err('website')) ?></div>
              </div>
            </div>
          </section>

          <!-- 2 · Primary contact (+ email verification) -->
          <section class="card" aria-labelledby="hContact">
            <div class="card-hd"><span class="ci"><?= $icon('user') ?></span><h2 id="hContact">Primary contact</h2></div>
            <div class="g g-contact">
              <div class="fld">
                <label for="admin_first_name">First name <span class="req" aria-hidden="true">*</span></label>
                <input type="text" id="admin_first_name" name="admin_first_name" required aria-required="true" maxlength="80" autocomplete="given-name"
                       aria-describedby="e_admin_first_name" value="<?= esc(old('admin_first_name')) ?>"<?= $bad('admin_first_name') ?>>
                <div class="err" id="e_admin_first_name"><?= esc($err('admin_first_name')) ?></div>
              </div>
              <div class="fld">
                <label for="admin_last_name">Last name <span class="req" aria-hidden="true">*</span></label>
                <input type="text" id="admin_last_name" name="admin_last_name" required aria-required="true" maxlength="80" autocomplete="family-name"
                       aria-describedby="e_admin_last_name" value="<?= esc(old('admin_last_name')) ?>"<?= $bad('admin_last_name') ?>>
                <div class="err" id="e_admin_last_name"><?= esc($err('admin_last_name')) ?></div>
              </div>
              <div class="fld fld-phone">
                <label for="phone">Phone <span class="req" aria-hidden="true">*</span></label>
                <?= phone_field(['name' => 'phone', 'required' => true, 'id' => 'phone']) ?>
                <div class="err" id="e_phone"><?= esc($err('phone')) ?></div>
              </div>
            </div>

            <!-- Email verification -->
            <div class="g" style="margin-top:16px">
              <div class="fld">
                <label for="email">Email address <span class="req" aria-hidden="true">*</span></label>
                <div class="email-row">
                  <input type="email" id="email" name="email" required aria-required="true" maxlength="190" autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false"
                         placeholder="school@example.com" aria-describedby="emailHint emailMsg" value="<?= esc($emailValue) ?>">
                  <button type="button" class="btn btn-sm" id="otpSendBtn">Send OTP</button>
                </div>
                <div class="hint" id="emailHint">Use a permanent business email — we email a 6-digit code to verify it, and it becomes your login after approval.</div>
                <div class="msg <?= $err('email') ? 'err' : '' ?>" id="emailMsg" role="alert" aria-live="polite"><?= esc($err('email')) ?></div>

                <div class="otp-panel" id="otpPanel" hidden>
                  <div class="otp-head">
                    <span>Enter the 6-digit code we sent to <strong id="otpTo"></strong></span>
                    <span class="otp-timer" id="otpTimer"></span>
                  </div>
                  <div class="otp-row">
                    <div class="otp-boxes" id="otpBoxes" role="group" aria-label="6-digit verification code">
                      <?php for ($i = 1; $i <= 6; $i++): ?>
                        <input type="text" class="otp-d" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="<?= $i === 1 ? 'one-time-code' : 'off' ?>" aria-label="Digit <?= $i ?> of 6">
                      <?php endfor; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-solid" id="otpVerifyBtn" disabled>Verify OTP</button>
                  </div>
                  <div class="msg" id="otpMsg" role="alert" aria-live="polite"></div>
                </div>

                <div class="verified" id="emailVerified" hidden>
                  <?= $icon('check') ?><span>Email verified</span>
                  <button type="button" class="linkbtn" id="emailChange">Use a different email</button>
                </div>
              </div>
            </div>
          </section>

          <!-- 3 · Location -->
          <section class="card" aria-labelledby="hLoc">
            <div class="card-hd"><span class="ci"><?= $icon('pin') ?></span><h2 id="hLoc">Location</h2></div>
            <div class="g">
              <div class="fld">
                <label for="address">Address <span class="opt">Optional</span></label>
                <input type="text" id="address" name="address" maxlength="255" autocomplete="street-address" value="<?= esc(old('address')) ?>">
              </div>
              <div class="g g-loc">
                <div class="fld">
                  <label for="country">Country <span class="req" aria-hidden="true">*</span></label>
                  <select id="country" name="country" required aria-required="true" autocomplete="country" aria-describedby="e_country"<?= $bad('country') ?>>
                    <option value="">Select…</option>
                    <?php
                      $countries = ['US'=>'United States','CA'=>'Canada','GB'=>'United Kingdom','AU'=>'Australia',
                                    'IN'=>'India','NZ'=>'New Zealand','IE'=>'Ireland','SG'=>'Singapore','AE'=>'United Arab Emirates'];
                      foreach ($countries as $code => $label): ?>
                      <option value="<?= esc($code) ?>" <?= old('country') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="err" id="e_country"><?= esc($err('country')) ?></div>
                </div>
                <div class="fld">
                  <label for="state">State / Province</label>
                  <input type="text" id="state" name="state" maxlength="100" autocomplete="address-level1" value="<?= esc(old('state')) ?>">
                </div>
                <div class="fld">
                  <label for="city">City</label>
                  <input type="text" id="city" name="city" maxlength="100" autocomplete="address-level2" value="<?= esc(old('city')) ?>">
                </div>
                <div class="fld">
                  <label for="zipcode">ZIP / Postal code</label>
                  <input type="text" id="zipcode" name="zipcode" maxlength="20" autocomplete="postal-code" value="<?= esc(old('zipcode')) ?>">
                </div>
              </div>
            </div>
          </section>

          <!-- 4 · Consent + submit -->
          <section class="card" aria-labelledby="hConsent">
            <div class="card-hd"><span class="ci"><?= $icon('shield') ?></span><h2 id="hConsent">Consent</h2></div>
            <div class="checks">
              <div class="fld">
                <label class="check" for="terms">
                  <input type="checkbox" id="terms" name="terms" value="1" required aria-required="true" aria-describedby="e_terms" <?= old('terms') ? 'checked' : '' ?><?= $bad('terms') ?>>
                  <span>I accept the Terms &amp; Conditions and Privacy Policy. <span class="req" aria-hidden="true">*</span></span>
                </label>
                <div class="err" id="e_terms"><?= esc($err('terms')) ?></div>
              </div>
              <label class="check" for="marketing_consent">
                <input type="checkbox" id="marketing_consent" name="marketing_consent" value="1" <?= old('marketing_consent') ? 'checked' : '' ?>>
                <span>Send me occasional school resource updates and announcements.</span>
              </label>
            </div>

            <?php if ($captchaEnabled && $captchaProvider === 'turnstile'): ?>
              <div class="cf-turnstile" data-sitekey="<?= esc($captchaSiteKey) ?>" style="margin-top:16px;"></div>
            <?php elseif ($captchaEnabled && $captchaProvider === 'recaptcha'): ?>
              <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response">
              <script>
                grecaptcha.ready(function () {
                  grecaptcha.execute('<?= esc($captchaSiteKey) ?>', { action: 'register_school' })
                    .then(function (t) { document.getElementById('g-recaptcha-response').value = t; });
                });
              </script>
            <?php endif; ?>

            <div style="margin-top:18px">
              <button type="submit" class="btn btn-primary" id="submitBtn" disabled>Create My School Account</button>
              <p class="submit-hint" id="submitHint"><?= $icon('lock') ?><span>Verify your email to continue.</span></p>
              <noscript><p class="submit-hint">JavaScript is required to verify your email address.</p></noscript>
              <p class="fine">Our team reviews every application before your account is activated.</p>
            </div>
          </section>
        </form>
      </main>
    </div>
  </div>

  <script>
  (function () {
    'use strict';
    var CFG = <?= json_encode([
        'sendUrl'   => base_url('register-school/otp/send'),
        'verifyUrl' => base_url('register-school/otp/verify'),
        'loginUrl'  => base_url('school/login'),
        'ttl'       => (int) $otpTtl,
        'cooldown'  => (int) $otpCooldown,
        'verified'  => (string) ($verifiedEmail ?? ''),
        'honeypot'  => (string) $honeypotField,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;

    var $ = function (id) { return document.getElementById(id); };
    var form = $('regForm'), email = $('email'), sendBtn = $('otpSendBtn'), verifyBtn = $('otpVerifyBtn'),
        panel = $('otpPanel'), to = $('otpTo'), timer = $('otpTimer'), otpMsg = $('otpMsg'), emailMsg = $('emailMsg'),
        okBox = $('emailVerified'), changeBtn = $('emailChange'), submitBtn = $('submitBtn'), submitHint = $('submitHint'),
        live = $('liveStatus'), stepEls = [].slice.call(document.querySelectorAll('#steps li')),
        boxes = [].slice.call(document.querySelectorAll('.otp-d'));
    var csrfInput = form.querySelector('input[name="csrf_test_name"]');
    var LOCK = submitHint.querySelector('svg');

    var state = 'idle', busy = '', cooldownUntil = 0, cooldownFor = '', verifiedAddr = '', expiresAt = 0, tick = null, submitting = false;

    function norm(v) { return (v || '').trim().toLowerCase(); }
    function say(el, cls, text, html) { el.className = 'msg ' + cls; if (html) { el.innerHTML = html; } else { el.textContent = text || ''; } }
    function clearMsgs() { say(emailMsg, '', ''); say(otpMsg, '', ''); email.removeAttribute('aria-invalid'); }
    function code() { return boxes.map(function (b) { return b.value; }).join(''); }
    function clearBoxes(focus) { boxes.forEach(function (b) { b.value = ''; b.classList.remove('bad'); }); syncVerify(); if (focus) { boxes[0].focus(); } }
    function syncVerify() { verifyBtn.disabled = !!busy || state !== 'sent' || code().length !== 6 || Date.now() >= expiresAt; }
    function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML.replace(/"/g, '&quot;'); }
    function announce(t) { live.textContent = ''; setTimeout(function () { live.textContent = t; }, 30); }

    // ── progress: 1 details → 2 verify email (code sent) → 3 submit (email verified) ──
    var lastStep = 0;
    function setStep(n) {
      stepEls.forEach(function (li, i) {
        var s = i + 1, cls = s < n ? 'is-done' : (s === n ? 'is-active' : '');
        li.className = cls;
        if (s === n) { li.setAttribute('aria-current', 'step'); } else { li.removeAttribute('aria-current'); }
        li.querySelector('.sr').textContent = s < n ? ' (completed)' : (s === n ? ' (current step)' : '');
      });
      if (n !== lastStep) { lastStep = n; if (n > 1) { announce('Step ' + n + ' of 3: ' + ['', 'School details', 'Verify email', 'Submit application'][n]); } }
    }

    function post(url, data) {
      var body = new URLSearchParams(data);
      body.append(csrfInput.name, csrfInput.value);
      var h = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' };
      h['X-CSRF-TOKEN'] = csrfInput.value;
      return fetch(url, { method: 'POST', credentials: 'same-origin', headers: h, body: body.toString() })
        .then(function (r) {
          return r.text().then(function (t) { var j = null; try { j = JSON.parse(t); } catch (e) {} return { status: r.status, json: j }; });
        });
    }
    function netErr(res) {
      if (res && res.json && res.json.message) { return res.json.message; }
      if (res && res.status === 403) { return 'Your session has expired. Please refresh the page and try again.'; }
      return 'Something went wrong on our side. Please try again in a moment.';
    }

    function render() {
      var verified = state === 'verified';
      okBox.hidden = !verified;
      panel.hidden = state !== 'sent';
      email.readOnly = verified;
      sendBtn.hidden = verified;
      submitBtn.disabled = !verified || submitting;
      submitHint.className = 'submit-hint' + (verified ? ' is-ok' : '');
      submitHint.querySelector('span').textContent = verified ? 'Email verified — you can submit your application.' : 'Verify your email to continue.';
      if (LOCK) { LOCK.style.display = verified ? 'none' : ''; }
      setStep(verified ? 3 : (state === 'sent' ? 2 : 1));

      // The resend cooldown belongs to the address the code went to — a different address is not held back by it
      // (the server enforces the same rule per address, plus per-IP limits).
      var wait = norm(email.value) === cooldownFor ? Math.max(0, Math.ceil((cooldownUntil - Date.now()) / 1000)) : 0;
      sendBtn.classList.toggle('is-loading', busy === 'send');
      sendBtn.setAttribute('aria-busy', busy === 'send' ? 'true' : 'false');
      if (busy === 'send') { sendBtn.textContent = 'Sending…'; }
      else if (state === 'sent') { sendBtn.textContent = wait > 0 ? 'Resend OTP in ' + wait + 's' : 'Resend OTP'; }
      else { sendBtn.textContent = wait > 0 ? 'Send OTP in ' + wait + 's' : 'Send OTP'; }
      sendBtn.disabled = !!busy || wait > 0;
      verifyBtn.classList.toggle('is-loading', busy === 'verify');
      verifyBtn.textContent = busy === 'verify' ? 'Verifying…' : 'Verify OTP';
      if (state === 'sent') {
        var left = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
        timer.textContent = left > 0 ? 'Code expires in ' + Math.floor(left / 60) + ':' + ('0' + (left % 60)).slice(-2) : 'Code expired';
        if (left === 0 && !otpMsg.textContent) { say(otpMsg, 'err', 'This code has expired. Please request a new one.'); }
      }
      syncVerify();
      var liveT = state === 'sent' || cooldownUntil > Date.now();
      if (liveT && !tick) { tick = setInterval(render, 1000); }
      if (!liveT && tick) { clearInterval(tick); tick = null; }
    }

    function toIdle() { state = 'idle'; expiresAt = 0; clearBoxes(false); render(); }

    // ── Send OTP ──
    sendBtn.addEventListener('click', function () {
      var v = norm(email.value);
      clearMsgs();
      if (!v || !email.checkValidity()) { email.setAttribute('aria-invalid', 'true'); say(emailMsg, 'err', 'Please enter a valid email address.'); email.focus(); return; }
      busy = 'send'; render();
      var data = { email: email.value.trim(),
        contact_name: ((document.getElementById('admin_first_name') || {}).value || '').trim() + ' ' + ((document.getElementById('admin_last_name') || {}).value || '').trim() };
      var hp = $(CFG.honeypot); if (hp) { data[CFG.honeypot] = hp.value; }
      post(CFG.sendUrl, data).then(function (res) {
        busy = '';
        var j = res.json;
        if (!j) { say(emailMsg, 'err', netErr(res)); render(); return; }
        if (j.success && j.code === 'already_verified') { state = 'verified'; verifiedAddr = v; render(); return; }
        if (j.success) {
          state = 'sent'; cooldownFor = v; cooldownUntil = Date.now() + (j.resend_in || CFG.cooldown) * 1000; expiresAt = Date.now() + (j.expires_in || CFG.ttl) * 1000;
          to.textContent = j.masked_email || email.value.trim();
          clearBoxes(false); say(otpMsg, 'info', 'Code sent. Check your inbox (and spam folder).'); render();
          announce('Verification code sent to ' + (j.masked_email || 'your email') + '.'); boxes[0].focus(); return;
        }
        if (j.retry_after) { cooldownFor = v; cooldownUntil = Date.now() + j.retry_after * 1000; }
        email.setAttribute('aria-invalid', 'true');
        if (j.code === 'already_registered') {
          say(emailMsg, 'err', '', esc(j.message) + ' <a href="' + esc(CFG.loginUrl) + '">Sign in</a>');
        } else if (j.code === 'session_expired') {
          say(emailMsg, 'err', '', 'Your session has expired. <a href="">Refresh the page</a> and try again.');
        } else { say(emailMsg, 'err', j.message || netErr(res)); }
        if (state !== 'sent') { state = 'idle'; }
        render();
      }).catch(function () {
        busy = ''; say(emailMsg, 'err', 'Network problem — please check your connection and try again.'); render();
      });
    });

    // ── Verify OTP ──
    function verify() {
      if (verifyBtn.disabled) { return; }
      busy = 'verify'; say(otpMsg, 'info', 'Verifying…'); render();
      post(CFG.verifyUrl, { email: email.value.trim(), otp: code() }).then(function (res) {
        busy = '';
        var j = res.json;
        if (!j) { say(otpMsg, 'err', netErr(res)); render(); return; }
        if (j.success) { state = 'verified'; verifiedAddr = norm(email.value); clearBoxes(false); clearMsgs(); render(); announce('Email verified.'); return; }
        if (j.retry_after) { cooldownFor = norm(email.value); cooldownUntil = Date.now() + j.retry_after * 1000; }
        if (j.code === 'invalid') {
          boxes.forEach(function (b) { b.classList.add('bad'); }); say(otpMsg, 'err', j.message);
          setTimeout(function () { clearBoxes(true); }, 350);
        } else if (j.code === 'locked' || j.code === 'expired' || j.code === 'already_used' || j.code === 'not_found' || j.code === 'email_mismatch') {
          say(otpMsg, 'err', j.message + ' Use “Resend OTP” to get a new code.'); expiresAt = 0; cooldownUntil = Math.min(cooldownUntil, Date.now());
        } else if (j.code === 'session_expired') {
          say(otpMsg, 'err', '', 'Your session has expired. <a href="">Refresh the page</a> and request a new code.');
        } else { say(otpMsg, 'err', j.message || netErr(res)); }
        render();
      }).catch(function () {
        busy = ''; say(otpMsg, 'err', 'Network problem — please check your connection and try again.'); render();
      });
    }
    verifyBtn.addEventListener('click', verify);

    // ── digit boxes: type, paste, backspace, arrows ──
    boxes.forEach(function (b, i) {
      b.addEventListener('input', function () {
        var d = b.value.replace(/\D/g, '');
        if (d.length > 1) { fill(d, i); return; }              // browser one-time-code autofill / multi-char insert
        b.value = d;
        if (b.value && i < 5) { boxes[i + 1].focus(); }
        syncVerify();
      });
      b.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !b.value && i > 0) { boxes[i - 1].focus(); boxes[i - 1].value = ''; syncVerify(); e.preventDefault(); }
        else if (e.key === 'ArrowLeft' && i > 0) { boxes[i - 1].focus(); }
        else if (e.key === 'ArrowRight' && i < 5) { boxes[i + 1].focus(); }
        else if (e.key === 'Enter') { e.preventDefault(); verify(); }
      });
      b.addEventListener('focus', function () { b.select(); });
      b.addEventListener('paste', function (e) {
        var t = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
        if (!t) { return; }
        e.preventDefault(); fill(t, 0);
      });
    });
    function fill(digits, from) {
      digits = digits.slice(0, 6 - from);
      digits.split('').forEach(function (c, k) { boxes[from + k].value = c; });
      boxes[Math.min(from + digits.length, 5)].focus(); syncVerify();
    }

    // Editing the address invalidates whatever was sent/verified for the old one (the server enforces it too).
    email.addEventListener('input', function () {
      if (state !== 'idle') { toIdle(); }
      clearMsgs();
      // Typing back the address that is already proven in this session needs no new code
      // (the server still decides at submit: if the proof has lapsed, submission says so and asks again).
      if (verifiedAddr && norm(email.value) === verifiedAddr) { state = 'verified'; render(); }
    });
    email.addEventListener('keydown', function (e) { if (e.key === 'Enter' && state !== 'verified') { e.preventDefault(); if (!sendBtn.disabled) { sendBtn.click(); } } });
    changeBtn.addEventListener('click', function () { state = 'idle'; cooldownUntil = 0; clearMsgs(); render(); email.readOnly = false; email.focus(); email.select(); });

    // ── inline validation (mirrors the server's rules; the server remains the authority) ──
    var RULES = {
      school_name:      function (v) { v = v.trim(); return !v ? 'School name is required.' : (v.length < 3 ? 'School name must be at least 3 characters.' : (!/[A-Za-z]/.test(v) ? 'Please enter a valid school name.' : '')); },
      website:          function (v) { v = v.trim(); if (!v) { return ''; } try { var u = new URL(v); return (/^https?:$/.test(u.protocol) && u.hostname) ? '' : 'Please enter a valid website URL (including https://).'; } catch (e) { return 'Please enter a valid website URL (including https://).'; } },
      admin_first_name: function (v) { v = v.trim(); return !v ? 'First name is required.' : (v.length < 2 ? 'First name must be at least 2 characters.' : ''); },
      admin_last_name:  function (v) { v = v.trim(); return !v ? 'Last name is required.' : (v.length < 2 ? 'Last name must be at least 2 characters.' : ''); },
      phone:            function (v) { v = v.trim(); return !v ? 'Phone number is required.' : ((v.length < 7 || !/^[0-9+\-\s()]+$/.test(v)) ? 'Please enter a valid phone number.' : ''); },
      country:          function (v) { return v ? '' : 'Please select your country.'; },
      terms:            function (v, el) { return el.checked ? '' : 'Please accept the Terms & Conditions.'; }
    };
    var touched = {};
    function setErr(name, msg) {
      var el = form.elements[name], er = $('e_' + name); if (!el || !er) { return; }
      er.textContent = msg || '';
      if (msg) { el.setAttribute('aria-invalid', 'true'); } else { el.removeAttribute('aria-invalid'); }
    }
    function check(name) { var el = form.elements[name]; if (!el) { return ''; } var m = RULES[name](el.value || '', el); setErr(name, m); return m; }
    Object.keys(RULES).forEach(function (name) {
      var el = form.elements[name]; if (!el) { return; }
      el.addEventListener('blur', function () { touched[name] = true; check(name); });
      var ev = (el.type === 'checkbox' || el.tagName === 'SELECT') ? 'change' : 'input';
      el.addEventListener(ev, function () { if (touched[name] || el.getAttribute('aria-invalid')) { touched[name] = true; check(name); } });
    });
    var phoneEl = form.elements['phone']; if (phoneEl) { phoneEl.setAttribute('aria-describedby', 'e_phone'); phoneEl.setAttribute('aria-required', 'true'); }
    function labelCc() {
      [].slice.call(document.querySelectorAll('.ph-cc-btn')).forEach(function (b) { b.setAttribute('aria-label', 'Country code'); b.setAttribute('aria-haspopup', 'listbox'); });
      [].slice.call(document.querySelectorAll('.ph-search')).forEach(function (i) { i.setAttribute('aria-label', 'Search country codes'); });
    }
    labelCc(); window.addEventListener('load', labelCc);

    // The Enter key in a text field must not slip past the disabled button; every rule is checked before the browser posts.
    form.addEventListener('submit', function (e) {
      var firstBad = null;
      Object.keys(RULES).forEach(function (name) { touched[name] = true; if (check(name) && !firstBad) { firstBad = form.elements[name]; } });
      if (state !== 'verified') {
        e.preventDefault();
        email.setAttribute('aria-invalid', 'true'); say(emailMsg, 'err', 'Please verify your email address first.');
        (firstBad || email).focus(); announce('Please verify your email address first.'); return;
      }
      if (firstBad) { e.preventDefault(); firstBad.focus(); announce('Please correct the highlighted fields.'); return; }
      submitting = true; submitBtn.classList.add('is-loading'); submitBtn.textContent = 'Submitting…'; submitBtn.disabled = true;   // no double-clicks; the server also enforces one-time use
    });
    window.addEventListener('pageshow', function (e) { if (e.persisted) { submitting = false; submitBtn.classList.remove('is-loading'); submitBtn.textContent = 'Create My School Account'; render(); } });

    // Server-side errors from a previous attempt: bring the first one into view.
    var firstServerErr = form.querySelector('[aria-invalid="true"]'); if (firstServerErr) { firstServerErr.scrollIntoView({ block: 'center' }); }

    // Server-side truth on load (e.g. after a validation error redirect).
    if (CFG.verified) { verifiedAddr = CFG.verified; }
    if (CFG.verified && norm(email.value) === CFG.verified) { state = 'verified'; }
    render();
  })();
  </script>
</body>
</html>
