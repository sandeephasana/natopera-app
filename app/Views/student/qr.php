<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/gh/davidshimjs/qrcodejs@gh-pages/qrcode.min.js"></script>
<style>
.sq{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:24px 22px 50px;color:#111111;display:flex;justify-content:center;}
.qcard{background:#fff;border:1px solid #e5e7eb;border-radius:22px;box-shadow:0 6px 24px rgba(17, 24, 39,.08);padding:30px 28px;max-width:380px;width:100%;text-align:center;}
.qcard h2{font-size:21px;font-weight:900;margin:0 0 2px;}
.qcard .sub{font-size:14.5px;color:#000;margin-bottom:20px;}
#qrbox{display:inline-flex;padding:16px;background:#fff;border:1px solid #e8eaee;border-radius:18px;}
.code{margin-top:18px;font-family:ui-monospace,monospace;font-size:17px;font-weight:800;letter-spacing:1px;color:#0369a1;background:#f3f4f6;border-radius:10px;padding:9px 14px;display:inline-block;}
.tip{margin-top:18px;font-size:14px;color:#6b7185;line-height:1.6;background:#f7f8fa;border:1px solid #f0f1f3;border-radius:12px;padding:12px 14px;text-align:left;}
</style>
<div class="sq">
  <div class="qcard">
    <h2>My QR Code</h2>
    <div class="sub"><?= esc($name) ?></div>
    <div id="qrbox"></div>
    <div class="code"><?= esc($code) ?></div>
    <div class="tip"><i class="ri-information-line" style="color:#0369a1;"></i> Show this to your teacher at class — they'll scan it to mark your attendance instantly. Keep your student code private.</div>
  </div>
</div>
<script>
new QRCode(document.getElementById('qrbox'), {
  text: <?= json_encode('NATO:' . $code) ?>,
  width: 220, height: 220, colorDark: '#111111', colorLight: '#ffffff'
});
</script>
<?= $this->endSection() ?>
