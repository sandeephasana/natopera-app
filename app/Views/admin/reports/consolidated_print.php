<?php
/**
 * School Consolidated Report — print / PDF output (browser "Save as PDF").
 * Self-contained page: landscape, repeating table header, compact type scaled to the column count.
 * @var array $meta, $headers, $rows, $summary
 * @var bool  $pdf, $truncated
 */
$n    = count($headers);
$font = $n > 30 ? 6.5 : ($n > 20 ? 7.5 : ($n > 12 ? 8.5 : 10));
$money = static fn ($v) => '$' . number_format((float) $v, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>School Consolidated Report — <?= esc($meta['School'] ?? '') ?></title>
<style>
  @page { size: landscape; margin: 10mm; }
  * { box-sizing: border-box; }
  body { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; color: #111111; margin: 16px; font-size: <?= $font ?>px; }
  h1 { font-size: 20px; margin: 0 0 2px; }
  .school { font-size: 15px; font-weight: 700; color: #0369a1; margin-bottom: 8px; }
  .meta { display: flex; flex-wrap: wrap; gap: 4px 18px; font-size: 12px; margin-bottom: 8px; }
  .meta b { color: #5b6172; font-weight: 700; }
  .sum { display: flex; flex-wrap: wrap; gap: 6px; margin: 6px 0 10px; }
  .sum div { border: 1px solid #e5e7eb; border-radius: 6px; padding: 4px 8px; font-size: 12px; }
  .sum strong { display: block; font-size: 14px; }
  table { width: 100%; border-collapse: collapse; }
  thead { display: table-header-group; }
  tr { page-break-inside: avoid; }
  th { background: #e0f2fe; color: #111111; text-align: left; font-weight: 800; }
  th, td { border: 1px solid #dcdee0; padding: 3px 4px; vertical-align: top; word-break: break-word; }
  td.n { text-align: right; white-space: nowrap; }
  tbody tr:nth-child(even) td { background: #f9fafb; }
  .warn { color: #b45309; font-weight: 700; margin: 6px 0; }
  .bar { margin-bottom: 10px; }
  .bar button { font: inherit; font-size: 14px; padding: 6px 12px; border-radius: 8px; border: 1px solid #7dd3fc; background: #111111; color: #fff; cursor: pointer; }
  @media print { .bar { display: none; } body { margin: 0; } }
</style>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()"><?= $pdf ? 'Save as PDF' : 'Print' ?></button>
  <?php if ($pdf): ?><span style="font-size:13px;color:#5b6172;margin-left:8px;">Choose “Save as PDF” as the destination in the print dialog.</span><?php endif; ?></div>
<h1>School Consolidated Report</h1>
<div class="school"><?= esc($meta['School'] ?? '') ?></div>
<div class="meta">
  <?php foreach ($meta as $k => $v): if ($k === 'School') continue; ?>
    <span><b><?= esc($k) ?>:</b> <?= esc((string) $v) ?></span>
  <?php endforeach; ?>
</div>
<div class="sum">
  <div>Students<strong><?= (int) $summary['students'] ?></strong></div>
  <div>Enrollments<strong><?= (int) $summary['enrollments'] ?></strong></div>
  <div>Total payable<strong><?= $money($summary['payable']) ?></strong></div>
  <div>Total paid<strong><?= $money($summary['paid']) ?></strong></div>
  <div>Outstanding<strong><?= $money($summary['balance']) ?></strong></div>
  <div>Awaiting verification<strong><?= $money($summary['pending_verification']) ?></strong></div>
  <div>Avg attendance<strong><?= $summary['attendance_pct'] === null ? '—' : esc((string) $summary['attendance_pct']) . '%' ?></strong></div>
</div>
<?php if ($truncated): ?><div class="warn">Only the first <?= count($rows) ?> records are included. Use Excel or CSV for the full result, or narrow the filters.</div><?php endif; ?>
<table>
  <thead><tr><?php foreach ($headers as $h): ?><th><?= esc($h['label']) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php if (!$rows): ?>
    <tr><td colspan="<?= $n ?>" style="text-align:center;padding:14px;">No records match the selected filters.</td></tr>
  <?php endif; ?>
  <?php foreach ($rows as $row): ?>
    <tr><?php foreach ($row as $i => $v): $num = in_array($headers[$i]['type'], ['money', 'int', 'pct'], true); ?>
      <td<?= $num ? ' class="n"' : '' ?>><?= esc((string) $v) ?></td>
    <?php endforeach; ?></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
</body>
</html>
