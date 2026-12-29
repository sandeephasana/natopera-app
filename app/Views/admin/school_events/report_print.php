<?php
/**
 * Event Report — print / PDF (browser "Save as PDF"). One event, every section, landscape.
 * @var array $r, $cols, $sections
 * @var string $school
 * @var bool $pdf
 */
$ev = $r['event'];
$sm = $r['summary'];
$money = static fn ($v) => '$' . number_format((float) $v, 2);
$fmt = static function ($v, string $type) use ($money) {
    if ($v === '' || $v === null) return '';
    if ($type === 'money') return $money($v);
    if ($type === 'date') return date('m/d/Y', strtotime((string) $v));
    return (string) $v;
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Event Report — <?= esc($ev['name']) ?></title>
<style>
  @page { size: landscape; margin: 10mm; }
  * { box-sizing: border-box; }
  body { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; color: #111111; margin: 16px; font-size: 12px; }
  h1 { font-size: 20px; margin: 0 0 3px; }
  h2 { font-size: 14.5px; margin: 14px 0 5px; color: #0369a1; }
  .school { font-size: 13px; font-weight: 700; color: #0369a1; }
  .meta { display: flex; flex-wrap: wrap; gap: 4px 16px; font-size: 12.5px; margin: 4px 0 8px; color: #374151; }
  .sum { display: flex; flex-wrap: wrap; gap: 6px; margin: 6px 0 4px; }
  .sum div { border: 1px solid #e5e7eb; border-radius: 6px; padding: 4px 8px; font-size: 11.5px; color: #5b6172; }
  .sum strong { display: block; font-size: 13.5px; color: #111111; }
  table { width: 100%; border-collapse: collapse; }
  thead { display: table-header-group; }
  tr { page-break-inside: avoid; }
  th { background: #e0f2fe; text-align: left; font-weight: 800; }
  th, td { border: 1px solid #dcdee0; padding: 3px 5px; vertical-align: top; }
  td.n, th.n { text-align: right; white-space: nowrap; }
  tr.cont td { border-top-style: dashed; }
  tfoot td { font-weight: 800; background: #f9fafb; }
  .empty { color: #5b6172; font-style: italic; }
  .bar { margin-bottom: 10px; }
  .bar button { font: inherit; font-size: 14px; padding: 6px 12px; border-radius: 8px; border: 1px solid #7dd3fc; background: #111111; color: #fff; cursor: pointer; }
  @media print { .bar { display: none; } body { margin: 0; } }
</style>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()"><?= $pdf ? 'Save as PDF' : 'Print' ?></button>
  <?php if ($pdf): ?><span style="font-size:13px;color:#5b6172;margin-left:8px;">Choose “Save as PDF” as the destination in the print dialog.</span><?php endif; ?></div>
<div class="school"><?= esc($school) ?> · Event Report</div>
<h1><?= esc($ev['name']) ?></h1>
<div class="meta">
  <span><b>Type:</b> <?= esc($ev['type']) ?></span><span><b>Status:</b> <?= esc($ev['status']) ?></span>
  <span><b>Date:</b> <?= esc($ev['date']) ?></span><?php if ($ev['time']): ?><span><b>Time:</b> <?= esc($ev['time']) ?></span><?php endif; ?>
  <?php if ($ev['venue']): ?><span><b>Venue:</b> <?= esc($ev['venue']) ?></span><?php endif; ?>
  <span><b>Generated:</b> <?= date('m/d/Y g:i A') ?></span>
</div>
<div class="sum">
  <div>Students<strong><?= (int) $sm['students'] ?> (<?= (int) $sm['confirmed'] ?> confirmed)</strong></div>
  <div>Costumes / resources<strong><?= (int) $sm['items'] ?> · <?= (int) $sm['buy'] ?> buy · <?= (int) $sm['rent'] ?> rent</strong></div>
  <div>Costume payments<strong><?= $money($sm['res_paid']) ?> paid of <?= $money($sm['res_amount']) ?></strong></div>
  <div>Rentals not returned<strong><?= (int) $sm['not_returned'] ?></strong></div>
  <?php if ($r['has_split']): ?><div>Event fees (split)<strong><?= $money($sm['fee_paid']) ?> paid of <?= $money($sm['fee_total']) ?> · <?= (int) $sm['fee_unpaid'] ?> not paid</strong></div><?php endif; ?>
  <div>Team / organisers<strong><?= (int) $sm['team'] ?></strong></div>
  <div>Checklist<strong><?= (int) $sm['tasks_done'] ?> of <?= (int) $sm['tasks'] ?> done</strong></div>
  <div>Budget<strong><?= $money($sm['actual']) ?> actual · <?= $money($sm['estimated']) ?> est.</strong></div>
</div>
<?php foreach ($sections as $k => $label): $c = $cols[$k]; $rows = $r[$k]; ?>
  <h2><?= esc($label) ?> (<?= $k === 'students' ? (int) $sm['students'] : count($rows) ?>)</h2>
  <?php if (!$rows): ?><div class="empty">None recorded.</div><?php continue; endif; ?>
  <table>
    <thead><tr><?php foreach ($c as [$cl, $ct]): ?><th<?= in_array($ct, ['money', 'int'], true) ? ' class="n"' : '' ?>><?= esc($cl) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <tr<?= $k === 'students' && $row['no'] === '' ? ' class="cont"' : '' ?>><?php foreach ($c as $ck => [$cl, $ct]): ?><td<?= in_array($ct, ['money', 'int'], true) ? ' class="n"' : '' ?>><?= esc($fmt($row[$ck] ?? '', $ct)) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($k === 'budget'): $t = fn ($f) => array_sum(array_map('floatval', array_column($rows, $f))); ?>
    <tfoot><tr><td colspan="3">Total</td><td class="n"><?= $money($t('estimated')) ?></td><td class="n"><?= $money($t('actual')) ?></td><td class="n"><?= $money($t('paid')) ?></td><td class="n"><?= $money($t('balance')) ?></td><td></td></tr></tfoot>
    <?php endif; ?>
  </table>
<?php endforeach; ?>
</body>
</html>
