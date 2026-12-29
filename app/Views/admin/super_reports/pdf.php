<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>NATOPERA — <?= esc($title) ?></title>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:30px 40px;}
h1{font-size:22px;font-weight:900;color:#111111;margin-bottom:4px;}
.sub{font-size:14px;color:#000;margin-bottom:24px;}
table{width:100%;border-collapse:collapse;font-size:13px;}
th{font-size:11px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:7px 10px;background:#f6f9fc;border:1px solid #e5e7eb;text-align:left;}
td{padding:7px 10px;border:1px solid #e5e7eb;color:#374151;}
tr:nth-child(even) td{background:#fafafe;}
.footer{margin-top:20px;font-size:12px;color:#94a3b8;text-align:center;}
.no-print{position:fixed;top:12px;right:12px;}
@media print{.no-print{display:none;}}
</style>
</head>
<body>
<div class="no-print"><button onclick="window.print()" style="padding:8px 16px;background:#0284c7;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;">Print / Save PDF</button></div>
<h1>NATOPERA — <?= esc($title) ?></h1>
<div class="sub">Generated <?= date('d M Y H:i') ?> · <?= count($rows) ?> records</div>
<table>
  <thead><tr><?php foreach($cols as $c): ?><th><?= htmlspecialchars($c) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
    <?php foreach($rows as $row): ?>
    <tr><?php foreach($row as $cell): ?><td><?= htmlspecialchars($cell) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
  </tbody>
</table>
<div class="footer">NATOPERA Platform · Confidential</div>
<script>window.print();</script>
</body>
</html>
