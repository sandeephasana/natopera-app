<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Choose Your School · NATOPERA</title>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
<style>
*{box-sizing:border-box;}body{margin:0;font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:linear-gradient(135deg,#0c4a6e,#0ea5e9 60%,#38bdf8);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
/* Card chrome comes from the design system (.ds-card). Only the
   properties ds-card does not provide are scoped here. */
.auth-card{width:100%;max-width:430px;padding:34px 32px;border-radius:22px;box-shadow:0 24px 70px rgba(0,0,0,.3);}
.brand{display:flex;align-items:center;gap:9px;font-weight:900;font-size:21px;color:#0369a1;margin-bottom:4px;}
.brand i{font-size:27px;}
h1{font-size:22px;font-weight:900;margin:14px 0 4px;color:#111111;}
p.sub{font-size:15px;color:#000;margin:0 0 22px;}
.school-btn{display:flex;align-items:center;gap:14px;width:100%;background:#f8fafd;border:1.5px solid #e3eef6;border-radius:14px;padding:14px 16px;margin-bottom:12px;cursor:pointer;font-family:inherit;text-align:left;transition:border-color .15s,background .15s;}
.school-btn:hover{background:#e0f2fe;border-color:#0ea5e9;}
.school-av{width:44px;height:44px;border-radius:12px;overflow:hidden;background:linear-gradient(135deg,#111111,#2b2f36);display:flex;align-items:center;justify-content:center;font-weight:900;font-size:20px;color:#fff;flex-shrink:0;}
.school-av img{width:100%;height:100%;object-fit:cover;}
.school-name{font-size:16px;font-weight:800;color:#111111;}
.school-label{font-size:13px;color:#9099b0;margin-top:2px;}
.school-arrow{margin-left:auto;color:#0369a1;font-size:20px;}
.foot{text-align:center;font-size:14.5px;color:#9099b0;margin-top:18px;}
.foot a{color:#0369a1;font-weight:700;text-decoration:none;}
</style>
</head>
<body>
<div class="ds-card auth-card">
  <div class="brand"><i class="ri-parent-line"></i> NATOPERA</div>
  <h1>Choose Your School</h1>
  <p class="sub">Your account is linked to <?= count($options) ?> schools. Which one are you signing into?</p>
  <?php foreach ($options as $opt): ?>
  <form method="POST" action="<?= base_url('parent/school-picker') ?>">
        <?= csrf_field() ?>
    <input type="hidden" name="tenant_id" value="<?= (int)$opt['tenant_id'] ?>">
    <button type="submit" class="school-btn">
      <div class="school-av">
        <?php if (!empty($opt['tenant_logo'])): ?>
          <img src="<?= base_url('uploads/' . esc($opt['tenant_logo'])) ?>" alt="">
        <?php else: ?>
          <?= mb_strtoupper(mb_substr($opt['tenant_name'] ?? 'S', 0, 1)) ?>
        <?php endif; ?>
      </div>
      <div>
        <div class="school-name"><?= esc($opt['tenant_name'] ?? 'School') ?></div>
        <div class="school-label">Signed in as <?= esc($opt['email']) ?></div>
      </div>
      <i class="ri-arrow-right-s-line school-arrow"></i>
    </button>
  </form>
  <?php endforeach; ?>
  <div class="foot"><a href="<?= base_url('parent/login') ?>"><i class="ri-arrow-left-line"></i> Back to login</a></div>
</div>
</body>
</html>
