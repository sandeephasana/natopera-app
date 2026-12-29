<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Certificate — <?= esc($cert['title']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#f8f6f0;font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;display:flex;flex-direction:column;align-items:center;min-height:100vh;padding:30px 20px;}
.print-btn{margin-bottom:22px;display:flex;gap:10px;align-items:center;}
.print-btn button{background:linear-gradient(135deg,#111111,#2b2f36);color:#fff;border:none;border-radius:10px;padding:10px 22px;font-size:16px;font-weight:800;cursor:pointer;font-family:inherit;}
.print-btn a{color:#000;font-size:15px;text-decoration:none;font-weight:600;}
.print-btn a:hover{text-decoration:underline;}

/* ── Certificate card ── */
.cert{
  width:960px;
  max-width:100%;
  background:#fffdf6;
  border-radius:4px;
  box-shadow:0 20px 60px rgba(0,0,0,.15);
  position:relative;
  overflow:hidden;
}
/* outer decorative border */
.cert-border{
  position:absolute;inset:18px;
  border:2px solid #b8975a;
  border-radius:2px;
  pointer-events:none;
  z-index:1;
}
.cert-border::before{
  content:'';
  position:absolute;inset:6px;
  border:1px solid rgba(184,151,90,.4);
  border-radius:1px;
}
/* corner ornaments */
.cert-border::after{
  content:'✦';
  position:absolute;top:-10px;left:-10px;
  font-size:20px;color:#b8975a;background:#fffdf6;padding:0 3px;
  line-height:1;
}
.cert-body{
  position:relative;z-index:2;
  padding:52px 72px;
  text-align:center;
}
/* watermark */
.cert-watermark{
  position:absolute;inset:0;
  display:flex;align-items:center;justify-content:center;
  pointer-events:none;z-index:0;opacity:.04;
  font-size:202px;color:#0369a1;
}
/* content */
.school-name{
  font-family:'Cormorant Garamond',Georgia,serif;
  font-size:17px;font-weight:600;letter-spacing:4px;
  text-transform:uppercase;color:#0369a1;
  margin-bottom:8px;
}
.cert-of{
  font-family:'Cormorant Garamond',Georgia,serif;
  font-size:15px;font-weight:400;letter-spacing:6px;
  text-transform:uppercase;color:#9b8a6a;
  margin-bottom:6px;
}
.cert-type-title{
  font-family:'Cormorant Garamond',Georgia,serif;
  font-size:60px;font-weight:700;
  color:#1a536e;
  line-height:1.05;
  margin-bottom:22px;
}
.divider{
  display:flex;align-items:center;gap:14px;
  margin:0 auto 20px;max-width:500px;
}
.divider hr{flex:1;border:none;border-top:1px solid #d4b68a;}
.divider span{color:#b8975a;font-size:18px;}
.presented-to{
  font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;
  font-size:14px;font-weight:700;letter-spacing:3px;
  text-transform:uppercase;color:#9b8a6a;
  margin-bottom:10px;
}
.student-name{
  font-family:'Cormorant Garamond',Georgia,serif;
  font-size:48px;font-weight:600;font-style:italic;
  color:#111111;
  margin-bottom:14px;
}
.cert-subtitle{
  font-family:'Cormorant Garamond',Georgia,serif;
  font-size:20px;font-style:italic;
  color:#6b5a40;
  margin-bottom:8px;
  max-width:640px;margin-left:auto;margin-right:auto;
}
.cert-for-class{
  font-size:15px;color:#9b8a6a;
  font-weight:600;letter-spacing:1px;
  margin-bottom:28px;
}
.divider2{
  border:none;border-top:1px solid #e8dfc8;
  margin:0 40px 28px;
}

/* signature row */
.sig-row{
  display:flex;
  justify-content:space-between;
  align-items:flex-end;
  margin:0 20px;
  gap:20px;
}
.sig-block{text-align:center;flex:1;}
.sig-line{
  border-top:1.5px solid #1a536e;
  margin:0 20px 6px;
}
.sig-name{font-size:15px;font-weight:800;color:#1a536e;}
.sig-label{font-size:12.5px;color:#9b8a6a;letter-spacing:2px;text-transform:uppercase;margin-top:2px;}
.cert-id{
  font-size:12px;color:#c4b9a0;letter-spacing:1px;
  margin-top:28px;
}
/* type ribbon */
.type-ribbon{
  position:absolute;top:36px;right:-32px;
  background:linear-gradient(135deg,#111111,#2b2f36);
  color:#fff;font-size:12px;font-weight:800;letter-spacing:2px;
  text-transform:uppercase;padding:7px 52px;
  transform:rotate(45deg);
  z-index:3;
  box-shadow:0 2px 8px rgba(17,17,17,.4);
}

@media print {
  body{background:#fff;padding:0;}
  .print-btn{display:none;}
  .cert{box-shadow:none;width:100%;}
  .cert-watermark{opacity:.03;}
}
</style>
</head>
<body>
<div class="print-btn">
  <button onclick="window.print()"><i>🖨</i> Print / Save PDF</button>
  <a href="<?= base_url('admin/certificates') ?>" data-back>← Back</a>
</div>

<div class="cert">
  <!-- outer decorative border -->
  <div class="cert-border"></div>

  <!-- type ribbon -->
  <div class="type-ribbon"><?= esc(ucfirst($cert['certificate_type'])) ?></div>

  <!-- watermark -->
  <div class="cert-watermark"><i class="ri-music-2-line"></i>♪</div>

  <div class="cert-body">
    <!-- school name -->
    <div class="school-name"><?= esc($tenant['name'] ?? 'NATOPERA') ?></div>

    <!-- "Certificate of" label -->
    <div class="cert-of">Certificate of</div>

    <!-- big type -->
    <div class="cert-type-title"><?= esc(ucfirst($cert['certificate_type'])) ?></div>

    <div class="divider">
      <hr><span>✦</span><hr>
    </div>

    <div class="presented-to">This certificate is proudly presented to</div>

    <!-- student name -->
    <div class="student-name"><?= esc($cert['first_name'] . ' ' . $cert['last_name']) ?></div>

    <?php if (!empty($cert['subtitle'])): ?>
    <div class="cert-subtitle"><?= esc($cert['subtitle']) ?></div>
    <?php else: ?>
    <div class="cert-subtitle"><?= esc($cert['title']) ?></div>
    <?php endif; ?>

    <?php if (!empty($cert['class_name'])): ?>
    <div class="cert-for-class">Class: <?= esc($cert['class_name']) ?></div>
    <?php endif; ?>

    <hr class="divider2">

    <!-- signature row -->
    <div class="sig-row">
      <div class="sig-block">
        <div class="sig-line"></div>
        <div class="sig-name"><?= esc($cert['issued_by_name'] ?: ($tenant['name'] ?? 'Administrator')) ?></div>
        <div class="sig-label">Authorized Signature</div>
      </div>
      <div class="sig-block" style="flex:0 0 auto;min-width:140px;">
        <div style="width:90px;height:90px;border:2px solid #b8975a;border-radius:50%;margin:0 auto 6px;display:flex;align-items:center;justify-content:center;background:#faf7ee;">
          <span style="font-size:34px;">♪</span>
        </div>
        <div style="font-size:12px;color:#9b8a6a;letter-spacing:1px;text-transform:uppercase;">Official Seal</div>
      </div>
      <div class="sig-block">
        <div class="sig-line"></div>
        <div class="sig-name"><?= date('F j, Y', strtotime($cert['issued_date'])) ?></div>
        <div class="sig-label">Date of Issue</div>
      </div>
    </div>

    <div class="cert-id">Certificate No. CERT-<?= str_pad($cert['id'], 6, '0', STR_PAD_LEFT) ?> &nbsp;·&nbsp; <?= esc($tenant['name'] ?? 'NATOPERA') ?></div>
  </div>
</div>
<script src="<?= base_url('assets/js/back-nav.js?v=' . @filemtime(FCPATH . 'assets/js/back-nav.js')) ?>" data-base="<?= esc(base_url(), 'attr') ?>" data-role="<?= esc((string) session()->get('user_role'), 'attr') ?>" data-rental="<?= session()->get('is_rental') ? '1' : '0' ?>"></script>
</body>
</html>
