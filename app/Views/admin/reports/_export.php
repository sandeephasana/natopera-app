<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= esc($title) ?> · NATOPERA</title>
<?php if (!empty($pdf)): ?>
<style>
body{font-family:'Segoe UI',Arial,sans-serif;color:#111111;margin:24px;}
h1{font-size:22px;margin:0 0 4px;color:#0369a1;}
.meta{font-size:14px;color:#888;margin-bottom:16px;}
.sum{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;}
.sum .b{border:1px solid #d9dde3;border-radius:8px;padding:8px 14px;}
.sum .v{font-size:18px;font-weight:800;color:#0369a1;}.sum .l{font-size:12px;color:#888;text-transform:uppercase;}
table{width:100%;border-collapse:collapse;font-size:14px;}
th{background:#f2f3f5;text-align:left;padding:7px 9px;border:1px solid #d9dde3;font-size:12px;text-transform:uppercase;color:#555;}
td{padding:6px 9px;border:1px solid #eee;}
.toolbar{margin-bottom:14px;}
.btn{background:#111111;color:#fff;border:none;border-radius:8px;padding:9px 16px;font-size:15px;font-weight:700;cursor:pointer;}
@media print{.toolbar{display:none;}}
</style>
<?php else: ?>
<style>
table{border-collapse:collapse;}
th{background:#0284c7;color:#fff;text-align:left;padding:6px 10px;}
td{padding:5px 10px;border:1px solid #ccc;}
.sec{background:#e0f2fe;font-weight:bold;}
</style>
<?php endif; ?>
</head>
<body>
<?php if (!empty($pdf)): ?>
  <div class="ds-toolbar"><button class="btn" onclick="window.print()">🖨 Print / Save as PDF</button></div>
<?php endif; ?>

<h1><?= esc($title) ?></h1>
<div class="meta">Generated <?= date('d M Y, g:i A') ?> · NATOPERA</div>

<?php if (!empty($report['summary'])): ?>
  <?php if (!empty($pdf)): ?>
  <div class="sum">
    <?php foreach ($report['summary'] as $l => $v): ?><div class="b"><div class="v"><?= esc($v) ?></div><div class="l"><?= esc($l) ?></div></div><?php endforeach; ?>
  </div>
  <?php else: ?>
  <table style="margin-bottom:14px;">
    <?php foreach ($report['summary'] as $l => $v): ?><tr><td class="sec"><?= esc($l) ?></td><td><?= esc($v) ?></td></tr><?php endforeach; ?>
  </table>
  <?php endif; ?>
<?php endif; ?>

<table>
  <thead><tr><?php foreach ($report['columns'] as $c): ?><th><?= esc($c) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
    <?php if (empty($report['rows'])): ?>
      <tr><td colspan="<?= count($report['columns']) ?>">No data.</td></tr>
    <?php else: foreach ($report['rows'] as $row): ?>
      <tr><?php foreach ($row as $cell): ?><td><?= esc($cell) ?></td><?php endforeach; ?></tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>
</body>
</html>
