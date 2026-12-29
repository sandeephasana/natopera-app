<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Affiliate Billing Report</title>
<style>
  body { font-family: Arial, sans-serif; font-size: 13px; color: #111111; margin: 20px; }
  h1 { font-size: 20px; color:#0369a1; margin-bottom: 4px; }
  .meta { font-size: 12px; color: #666; margin-bottom: 16px; }
  table { width: 100%; border-collapse: collapse; margin-top: 10px; }
  th { background: #111111; color: #fff; padding: 6px 8px; text-align: left; font-size: 12px; }
  td { padding: 5px 8px; border-bottom: 1px solid #e5e7eb; }
  tr:nth-child(even) td { background: #f8f9fb; }
  tfoot td { font-weight: bold; border-top: 2px solid #0ea5e9; }
  .badge-paid    { color: #16a34a; } .badge-overdue { color: #dc2626; }
  .badge-pending { color: #d97706; } .badge-cancelled { color: #000; }
  @media print { @page { margin: 15mm; } }
</style>
</head>
<body>
<h1>NATOPERA — Affiliate Billing Report</h1>
<p class="meta">
  <?php $mnames = ['','January','February','March','April','May','June','July','August','September','October','November','December']; ?>
  Year: <?= $filters['year'] ?>
  <?php if ($filters['month']): ?> | Month: <?= $mnames[(int)$filters['month']] ?><?php endif; ?>
  <?php if ($filters['status']): ?> | Status: <?= ucfirst(str_replace('_',' ',$filters['status'])) ?><?php endif; ?>
  | Generated: <?= date('m/d/Y H:i') ?>
</p>
<table>
  <thead>
    <tr><?php foreach ($headers as $h): ?><th><?= esc($h) ?></th><?php endforeach; ?></tr>
  </thead>
  <tbody>
  <?php $gt = 0; $gp = 0;
  foreach ($data as $row): $gt += (float)str_replace(',','',$row[5]); $gp += (float)str_replace(',','',$row[6]); ?>
    <tr><?php foreach ($row as $cell): ?><td><?= esc((string)$cell) ?></td><?php endforeach; ?></tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr>
      <td colspan="4">Totals (<?= count($data) ?> invoices)</td>
      <td></td>
      <td>$<?= number_format($gt,2) ?></td>
      <td>$<?= number_format($gp,2) ?></td>
      <td colspan="2"></td>
    </tr>
  </tfoot>
</table>
<script>window.onload = function(){ window.print(); }</script>
</body>
</html>
