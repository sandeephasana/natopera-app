<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Rental Billing Report</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',Arial,sans-serif;font-size:13px;color:#111111;background:#fff;padding:20px;}
.hd{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:18px;padding-bottom:14px;border-bottom:2px solid #0ea5e9;}
.brand{font-size:20px;font-weight:900;color:#0369a1;letter-spacing:-0.5px;}
.brand small{display:block;font-size:12px;font-weight:600;color:#000;margin-top:2px;letter-spacing:0;}
.meta{text-align:right;font-size:12px;color:#000;}
h2{font-size:15px;font-weight:700;color:#111111;margin-bottom:10px;}
table{width:100%;border-collapse:collapse;font-size:12.5px;}
th{background:#111111;color:#fff;font-weight:700;padding:6px 8px;text-align:left;white-space:nowrap;}
td{padding:5px 8px;border-bottom:1px solid #f0f1f3;color:#374151;}
tr:nth-child(even) td{background:#f9fafb;}
tfoot td{font-weight:700;background:#f0f9ff;color:#111111;border-top:2px solid #0ea5e9;}
.badge{border-radius:4px;padding:2px 6px;font-size:11px;font-weight:700;}
.filters{background:#f5f6f8;border-radius:6px;padding:8px 12px;margin-bottom:14px;font-size:12px;color:#000;}
@media print{body{padding:8px;}@page{margin:12mm;}}
</style>
</head>
<body>
<div class="hd">
    <div>
        <div class="brand">NATOPERA <small>Rental Billing Report</small></div>
    </div>
    <div class="meta">
        Generated: <?= date('m/d/Y H:i') ?><br>
        <?php if ($schoolName ?? ''): ?>School: <?= esc($schoolName) ?><?php endif; ?>
    </div>
</div>

<?php if (!empty($activeFilters)): ?>
<div class="filters">
    Filters: <?= esc(implode(' | ', $activeFilters)) ?>
</div>
<?php endif; ?>

<?php if (empty($invoices)): ?>
<p style="color:#000;font-size:15px;padding:20px 0;">No records found for the selected filters.</p>
<?php else: ?>
<table>
    <thead><tr>
        <th>Invoice #</th><th>Affiliate</th><th>Period</th><th>Total</th><th>Paid</th><th>Balance</th><th>Due Date</th><th>Status</th>
    </tr></thead>
    <tbody>
    <?php
    $sumTotal = 0; $sumPaid = 0; $sumBal = 0;
    foreach ($invoices as $inv):
        $invNum = $inv['invoice_number'] ?: ('INV-'.str_pad($inv['id'],5,'0',STR_PAD_LEFT));
        $bal    = (float)$inv['amount'] - (float)$inv['amount_paid'];
        $sumTotal += (float)$inv['amount'];
        $sumPaid  += (float)$inv['amount_paid'];
        $sumBal   += $bal;
    ?>
    <tr>
        <td style="font-weight:700;color:#0284c7;"><?= esc($invNum) ?></td>
        <td><?= esc($inv['affiliate_name'] ?? '—') ?></td>
        <td><?= date('d M',strtotime($inv['period_start'])) ?> – <?= date('d M Y',strtotime($inv['period_end'])) ?></td>
        <td style="font-weight:700;">$<?= number_format((float)$inv['amount'],2) ?></td>
        <td style="color:#059669;">$<?= number_format((float)$inv['amount_paid'],2) ?></td>
        <td style="<?= $bal>0 ? 'color:#dc2626;' : 'color:#059669;' ?>">$<?= number_format($bal,2) ?></td>
        <td><?= $inv['due_date'] ? date('m/d/Y',strtotime($inv['due_date'])) : '—' ?></td>
        <td><span class="ds-badge ds-badge-<?= $inv['status'] ?>"><?= ucfirst(str_replace('_',' ',$inv['status'])) ?></span></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr>
        <td colspan="3">Totals (<?= count($invoices) ?> records)</td>
        <td>$<?= number_format($sumTotal,2) ?></td>
        <td style="color:#059669;">$<?= number_format($sumPaid,2) ?></td>
        <td style="<?= $sumBal>0 ? 'color:#dc2626;' : 'color:#059669;' ?>">$<?= number_format($sumBal,2) ?></td>
        <td colspan="2"></td>
    </tr></tfoot>
</table>
<?php endif; ?>

<script>window.onload = function(){ window.print(); };</script>
</body>
</html>
