<!-- V4.7.001 — PUBLIC school document for prospective students. Standalone: the
     visitor has no account yet, so no layout, no session and no nav are used. -->
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= esc($heading) ?> · <?= esc($schoolName) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
  *{box-sizing:border-box}
  body { margin:0; font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:#f5f6f8;
    min-height:100vh; padding:32px 22px 60px; }
  .doc-back { display:inline-flex; align-items:center; gap:7px; margin:0 auto 20px; max-width:820px;
    font-size:16px; font-weight:600; color:#0284c7; text-decoration:none; }
  .doc-back:hover { text-decoration:underline; }
  .doc-top { max-width:820px; margin:0 auto; }
  @media (max-width:640px){ body{padding:18px 14px 40px;} }
</style>
</head>
<body>
  <div class="doc-top">
    <a class="doc-back" href="<?= esc($registerUrl) ?>">&larr; Back to registration</a>
  </div>
  <?= $this->include('partials/document_body') ?>
</body>
</html>
