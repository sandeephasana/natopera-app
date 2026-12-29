<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php
    /* V1.2.0 — this view serves BOTH entry points:
         • generated link : $token set, $slug null  → posts to /register
         • permanent URL  : $slug  set, $token null → posts to /school/{slug}/register
       Everything below is shared; only the form action and hidden field differ. */
    $slug        = $slug        ?? null;
    $brand       = $brand       ?? null;
    $canonical   = $canonical   ?? null;
    $schoolName  = $tenant['name'] ?? 'NATOPERA';
    $metaDesc    = trim((string) ($tenant['description'] ?? ''))
                   ?: ('Register as a student at ' . $schoolName . '. Create your account to view classes, attendance and fees.');
    $ogImage     = !empty($tenant['logo']) && file_exists(FCPATH . $tenant['logo'])
                   ? base_url($tenant['logo']) : null;
  ?>
  <title>Student Registration — <?= esc($schoolName) ?></title>
  <meta name="description" content="<?= esc(mb_substr($metaDesc, 0, 160)) ?>">
  <?php if ($canonical): ?>
    <link rel="canonical" href="<?= esc($canonical) ?>">
  <?php else: ?>
    <meta name="robots" content="noindex">
  <?php endif; ?>

  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= esc($schoolName) ?>">
  <meta property="og:title" content="Student Registration — <?= esc($schoolName) ?>">
  <meta property="og:description" content="<?= esc(mb_substr($metaDesc, 0, 160)) ?>">
  <?php if ($canonical): ?><meta property="og:url" content="<?= esc($canonical) ?>"><?php endif; ?>
  <?php if ($ogImage): ?><meta property="og:image" content="<?= esc($ogImage) ?>"><?php endif; ?>
  <meta name="twitter:card" content="<?= $ogImage ? 'summary_large_image' : 'summary' ?>">
  <meta name="twitter:title" content="Student Registration — <?= esc($schoolName) ?>">
  <meta name="twitter:description" content="<?= esc(mb_substr($metaDesc, 0, 160)) ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
  <?php if ($brand): ?>
    <?php /* Only the permanent URL renders icons (contact/social block). */ ?>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
  <?php endif; ?>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;
      min-height: 100vh;
      display: flex;
      background: #101215;
      overflow-x: hidden;
    }

    /* ── Hero panel ── */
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
      min-height: 100vh;
    }
    .hero-title {
      font-family: 'EB Garamond', Georgia, serif;
      font-size: clamp(30px, 3.5vw, 46px);
      font-weight: 700;
      color: #fff;
      text-align: center;
      line-height: 1.2;
      margin-bottom: 16px;
    }
    .hero-sub {
      font-size: 17px;
      color: rgba(255,255,255,.55);
      text-align: center;
      max-width: 320px;
      line-height: 1.6;
    }
    .hero-school {
      display: flex;
      align-items: center;
      gap: 12px;
      background: rgba(255,255,255,.06);
      border: 1px solid rgba(255,255,255,.12);
      border-radius: 16px;
      padding: 14px 20px;
      margin-bottom: 32px;
    }
    .hero-school-logo {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      overflow: hidden;
      background: linear-gradient(135deg,#111111,#2b2f36);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      font-weight: 900;
      color: #fff;
      flex-shrink: 0;
    }
    .hero-school-name {
      font-size: 17px;
      font-weight: 800;
      color: #fff;
    }
    .hero-school-type {
      font-size: 13px;
      color: rgba(255,255,255,.45);
      margin-top: 2px;
    }
    /* Particle decorations */
    .particle {
      position: absolute;
      border-radius: 50%;
      opacity: .12;
      pointer-events: none;
    }

    /* ── Form panel ── */
    .form-panel {
       width: 50%; 
      min-height: 100vh;
      background: #fff;
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 40px 48px;
      overflow-y: auto;
    }
    .form-head { margin-bottom: 28px; }
    .form-head h1 {
      font-size: 28px;
      font-weight: 900;
      color: #111111;
      margin-bottom: 6px;
    }
    .form-head p { font-size: 15px; color: #000; line-height: 1.5; }

    .section-title {
      font-size: 13px;
      font-weight: 800;
      color: #000;
      text-transform: uppercase;
      letter-spacing: .9px;
      margin: 22px 0 12px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .section-title::after {
      content: '';
      flex: 1;
      height: 1px;
      background: #f1f2f4;
    }

    .r2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    @media(max-width: 480px){ .r2 { grid-template-columns: 1fr; } }
    .mb { margin-bottom: 14px; }

    label { display: block; font-size: 13.5px; font-weight: 700; color: #374151; margin-bottom: 6px; }
    .req { color: #ef4444; }
    .input-wrap { position: relative; }
    input, select {
      width: 100%;
      padding: 11px 14px;
      border: 1.5px solid #e5e7eb;
      border-radius: 11px;
      font-size: 15.5px;
      font-family: inherit;
      color: #111111;
      background: #fafafa;
      outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    input:focus, select:focus {
      border-color: #0ea5e9;
      box-shadow: 0 0 0 3px rgba(14, 165, 233,.1);
      background: #fff;
    }
    .hint { font-size: 13px; color: #000; margin-top: 4px; }

    .btn-register {
      width: 100%;
      padding: 14px;
      background: linear-gradient(135deg,#111111,#2b2f36);
      color: #fff;
      border: none;
      border-radius: 12px;
      font-size: 17px;
      font-weight: 800;
      cursor: pointer;
      letter-spacing: .3px;
      margin-top: 24px;
      box-shadow: 0 6px 20px rgba(17,17,17,.35);
      transition: transform .2s, box-shadow .2s;
    }
    .btn-register:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(17,17,17,.4); }

    .login-link { text-align: center; margin-top: 18px; font-size: 15px; color: #000; }
    .login-link a { color:#0369a1; font-weight: 700; text-decoration: none; }
    .login-link a:hover { text-decoration: underline; }

    .alert-error {
      background: #fee2e2;
      border: 1px solid #fca5a5;
      border-radius: 10px;
      padding: 12px 14px;
      margin-bottom: 18px;
    }
    .alert-error div { font-size: 14.5px; color: #b91c1c; display: flex; align-items: center; gap: 6px; margin-bottom: 3px; }
    .alert-error div:last-child { margin-bottom: 0; }

    @media(max-width: 860px) {
      .hero { display: none; }
      .form-panel { width: 100%; padding: 40px 28px; }
    }
  
/* V4.7.000 — registration consent block */
.consent-box { margin:18px 0 6px; padding:16px; border:1px solid #dfe2e7; border-radius:12px; background:#fbfaff; }
.consent-row { display:flex; align-items:flex-start; gap:10px; margin-bottom:12px; cursor:pointer; }
.consent-row:last-child { margin-bottom:0; }
.consent-row input[type=checkbox] { width:18px; height:18px; margin-top:2px; flex:none; accent-color:#0284c7; cursor:pointer; }
.consent-row span { font-size:15px; line-height:1.55; color:#4e5257; }
.consent-row a { color:#0284c7; font-weight:600; text-decoration:underline; }
</style>
</head>
<body>

  <!-- Hero -->
  <div class="hero">
    <div class="particle" style="width:300px;height:300px;background:#0284c7;top:-80px;left:-80px;"></div>
    <div class="particle" style="width:200px;height:200px;background:#38bdf8;bottom:60px;right:-60px;"></div>
    <div class="particle" style="width:100px;height:100px;background:#bae6fd;top:40%;left:60%;"></div>

    <!-- School badge -->
    <div class="hero-school">
      <div class="hero-school-logo">
        <?php $logo = $tenant['logo'] ?? ''; ?>
        <?php if($logo && file_exists(FCPATH.$logo)): ?>
          <img src="<?= base_url($logo) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
        <?php else: ?>
          <?= strtoupper(substr($tenant['name'] ?? 'S', 0, 1)) ?>
        <?php endif; ?>
      </div>
      <div>
        <div class="hero-school-name"><?= esc($tenant['name'] ?? 'School') ?></div>
        <div class="hero-school-type">Student Registration</div>
      </div>
    </div>

    <div class="hero-title">Join the<br><em>Dance Family</em></div>
    <p class="hero-sub">Fill in your details to create your student account. You'll be able to view your classes, attendance and fees.</p>

    <?php if ($brand): ?>
      <?php /* Permanent public URL — show who the student is registering with. */ ?>
      <style>
        .sch-meta{margin-top:26px;padding-top:20px;border-top:1px solid rgba(255,255,255,.14);
          display:flex;flex-direction:column;gap:9px;max-width:380px;}
        .sch-meta-row{display:flex;gap:10px;align-items:flex-start;font-size:14.5px;
          color:#c7dfea;line-height:1.55;}
        .sch-meta-row i{font-size:16px;opacity:.75;flex:0 0 16px;margin-top:1px;}
        .sch-meta-row a{color:#bae6fd;text-decoration:none;word-break:break-word;}
        .sch-meta-row a:hover{text-decoration:underline;}
        .sch-social{display:flex;gap:10px;margin-top:4px;flex-wrap:wrap;}
        .sch-social a{width:32px;height:32px;border-radius:9px;display:flex;align-items:center;
          justify-content:center;background:rgba(255,255,255,.09);color:#bae6fd;font-size:17px;
          text-decoration:none;transition:background .15s;}
        .sch-social a:hover{background:rgba(56, 189, 248,.32);}
      </style>
      <div class="sch-meta">
        <?php if (!empty($brand['address']) || !empty($brand['city'])): ?>
          <div class="sch-meta-row"><i class="ri-map-pin-line"></i>
            <span><?= esc(trim(($brand['address'] ?? '') . ' ' . ($brand['city'] ?? ''))) ?></span></div>
        <?php endif; ?>
        <?php if (!empty($brand['phone'])): ?>
          <div class="sch-meta-row"><i class="ri-phone-line"></i>
            <a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', $brand['phone'])) ?>"><?= esc($brand['phone']) ?></a></div>
        <?php endif; ?>
        <?php if (!empty($brand['website'])): ?>
          <div class="sch-meta-row"><i class="ri-global-line"></i>
            <a href="<?= esc($brand['website']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= esc($brand['website']) ?></a></div>
        <?php endif; ?>
        <?php if (!empty($brand['social'])): ?>
          <div class="sch-social">
            <?php foreach ($brand['social'] as $s): ?>
              <a href="<?= esc($s['url']) ?>" target="_blank" rel="noopener noreferrer nofollow"
                 title="<?= esc($s['label']) ?>" aria-label="<?= esc($s['label']) ?>"><i class="<?= esc($s['icon']) ?>"></i></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Form panel -->
  <div class="form-panel">
    <div class="form-head">
      <h1>Create your account</h1>
      <p>Registering for <strong style="color:#0369a1;"><?= esc($tenant['name'] ?? 'this school') ?></strong></p>
    </div>

    <?php if(!empty(session()->getFlashdata('errors'))): ?>
      <div class="alert-error">
        <?php foreach((array)session()->getFlashdata('errors') as $e): ?>
          <div><svg width="13" height="13" viewBox="0 0 20 20" fill="#b91c1c"><path d="M10 2a8 8 0 100 16A8 8 0 0010 2zm1 11H9v-2h2v2zm0-4H9V6h2v3z"/></svg><?= esc($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= $slug ? esc(base_url('school/' . $slug . '/register')) : base_url('register') ?>">
      <?= csrf_field() ?>
      <?php if ($slug): ?>
        <?php /* Permanent URL: the school comes from the path, never the form. */ ?>
      <?php else: ?>
        <input type="hidden" name="token" value="<?= esc($token) ?>">
      <?php endif; ?>

      <div class="section-title">Your Details</div>

      <div class="r2 mb">
        <div>
          <label>First Name <span class="req">*</span></label>
          <input type="text" name="first_name" value="<?= esc(old('first_name')) ?>" required placeholder="Your first name" autocomplete="given-name">
        </div>
        <div>
          <label>Last Name</label>
          <input type="text" name="last_name" value="<?= esc(old('last_name')) ?>" placeholder="Last name" autocomplete="family-name">
        </div>
      </div>

      <div class="mb">
        <label>Student Login Id <span class="req">*</span></label>
        <input type="text" name="email" value="<?= esc(old('email')) ?>" required placeholder="System Generated Id" autocomplete="username" readonly>
        <div style="color:#000;font-size:13px;">Your login id will be generated by the system.</div>
      </div>

      <div class="r2 mb">
        <div>
          <label>Password <span class="req">*</span></label>
          <input type="password" name="password" required placeholder="Min 6 characters" autocomplete="new-password">
        </div>
        <div>
          <label>Phone</label>
          <?= phone_field(['name'=>'phone']) ?>
        </div>
      </div>

      <div class="r2 mb">
        <div>
          <?php
            $oldDob = old('dob');
            if ($oldDob && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $oldDob, $dm)) {
                $oldDob = $dm[2] . '/' . $dm[3] . '/' . $dm[1];
            }
          ?>
          <label>Date of Birth <span style="color:#dc2626;">*</span> <span style="font-weight:400;color:#000;font-size:13px;">(mm/dd/yyyy)</span></label>
          <input type="text" name="dob" id="dobInput" required pattern="\d{1,2}/\d{1,2}/\d{4}" title="Enter the date as mm/dd/yyyy" value="<?= esc($oldDob) ?>" placeholder="mm/dd/yyyy" maxlength="10" autocomplete="bday">
        </div>
        <div>
          <label>Grade / Class <span style="color:#dc2626;">*</span></label>
          <select name="grade_level" required>
            <option value="">— Select —</option>
            <?php $oldGrade = (string) old('grade_level'); ?>
            <?php for($gl = 1; $gl <= 16; $gl++): ?>
              <option value="<?= $gl ?>" <?= $oldGrade !== '' && (int)$oldGrade === $gl ? 'selected' : '' ?>><?= $gl ?></option>
            <?php endfor; ?>
            <?php /* V2.8.000 — non-numeric choices (stored as reserved codes; see grade_special_options()). */ ?>
            <?php foreach (grade_special_options() as $gv => $gName): ?>
              <option value="<?= $gv ?>" <?= $oldGrade !== '' && (int)$oldGrade === $gv ? 'selected' : '' ?>><?= esc($gName) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Gender</label>
          <select name="gender">
            <option value="">— Select —</option>
            <?php foreach(['Male','Female','Other'] as $g): ?>
              <option value="<?= $g ?>" <?= old('gender')===$g?'selected':'' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="section-title">Parent / Guardian</div>

      <div class="r2 mb">
        <div>
          <label>Parent Name</label>
          <input type="text" name="parent_name" value="<?= esc(old('parent_name')) ?>" placeholder="Parent or guardian name">
        </div>
        <div>
          <label>Parent Phone</label>
          <?= phone_field(['name'=>'parent_phone']) ?>
        </div>
      </div>

      <div class="mb">
        <label>Parent Email</label>
        <input type="email" name="parent_email" value="<?= esc(old('parent_email')) ?>" placeholder="parent@email.com">
      </div>

      <?php
        // V4.7.000 — consent block. A checkbox is rendered only when this tenant
        // actually has the corresponding document, so a school with no Waiver
        // never shows (or requires) a Waiver tick. Content is not duplicated
        // here — the links open the tenant's own document pages.
        $consentSvc = new \App\Libraries\ConsentService();
        $consentReq = $consentSvc->requirements((int) ($tenant['id'] ?? 0));
      ?>
      <div class="consent-box">
        <label class="consent-row">
          <input type="checkbox" name="email_consent" value="1" <?= old('email_consent') ? 'checked' : '' ?>>
          <span>By checking this box, I consent to receive emails, updates, payment reminders and
                notifications from the school that I have registered with. I can unsubscribe and
                intimate the school at any time.</span>
        </label>

        <?php if ($consentReq['terms']): ?>
          <label class="consent-row">
            <input type="checkbox" name="accept_terms" value="1" required <?= old('accept_terms') ? 'checked' : '' ?>>
            <span>By Signing Up I agree with
              <a href="<?= base_url('school/' . rawurlencode((string) $tenant['slug']) . '/terms-conditions') ?>" target="_blank" rel="noopener">Terms &amp; Conditions</a>
            </span>
          </label>
        <?php endif; ?>

        <?php if ($consentReq['waiver']): ?>
          <label class="consent-row">
            <input type="checkbox" name="accept_waiver" value="1" required <?= old('accept_waiver') ? 'checked' : '' ?>>
            <span>By checking this box I agree with
              <a href="<?= base_url('school/' . rawurlencode((string) $tenant['slug']) . '/waiver-form') ?>" target="_blank" rel="noopener">Waiver Form</a>
            </span>
          </label>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn-register">Create Account &rarr;</button>
    </form>

    <p class="login-link">
      Already have an account? <a href="<?= base_url('student/login') ?>">Sign in</a>
    </p>
    <p class="login-link">
      For any assistance, Please contact: <strong><a href="mailto:support@natopera.com">support@natopera.com</a></strong>
    </p>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const dob = document.getElementById('dobInput');
      if (!dob) return;
      dob.addEventListener('input', function() {
        let v = this.value.replace(/\D/g, '');
        if (v.length > 8) v = v.substring(0, 8);
        let formatted = '';
        if (v.length > 0) {
          let mm = v.substring(0, 2);
          formatted = mm;
          if (v.length >= 2) {
            formatted += '/';
            let dd = v.substring(2, 4);
            formatted += dd;
            if (v.length >= 4) {
              formatted += '/';
              let yyyy = v.substring(4, 8);
              formatted += yyyy;
            }
          }
        }
        this.value = formatted;
      });
    });
  </script>
</body>
</html>
