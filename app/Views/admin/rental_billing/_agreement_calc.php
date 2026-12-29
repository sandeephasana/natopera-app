<?php
/**
 * V7.1.000 — Calculation snapshot of an agreement-generated rental invoice.
 * Read-only: every figure comes from the invoice row / calc_snapshot frozen at
 * generation time, never from the live schedule. Included by both the school
 * invoice view and the affiliate portal invoice via view(..., ['invoice'=>..]).
 * Legacy/manual invoices (no scheduled_hours) render nothing.
 */
$snap = !empty($invoice['calc_snapshot']) ? (json_decode($invoice['calc_snapshot'], true) ?: []) : [];
if ($invoice['scheduled_hours'] === null && !$snap) { return; }
$DAYS  = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$sh    = (float) ($invoice['scheduled_hours'] ?? 0);
$eh    = (float) ($invoice['extra_hours'] ?? 0);
$rate  = (float) ($invoice['hourly_rate'] ?? 0);
$byDay = $snap['by_day'] ?? [];
$extra = $snap['extra'] ?? [];
$slots = $snap['slots'] ?? [];
$freq  = $invoice['billing_frequency'] ?? ($snap['agreement']['billing_frequency'] ?? 'monthly');
$plabel = $snap['period']['label'] ?? (date('M d', strtotime($invoice['period_start'])) . ' – ' . date('M d, Y', strtotime($invoice['period_end'])));
$flat  = !empty($flat);
?>
<style>
.rac{<?= $flat ? 'padding:20px 32px;border-bottom:1px solid #f1f2f4;' : 'background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:16px;padding:18px 20px;margin-bottom:16px;' ?>}
.rac-t{font-size:12px;font-weight:800;color:var(--text-secondary,#555);text-transform:uppercase;letter-spacing:.8px;margin-bottom:10px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;}
.rac-t em{font-style:normal;text-transform:none;letter-spacing:0;font-weight:600;color:var(--text-secondary,#555);}
.rac table{width:100%;border-collapse:collapse;font-size:14px;}
.rac th{font-size:12px;font-weight:800;color:var(--text-secondary,#555);text-transform:uppercase;letter-spacing:.6px;padding:6px 8px;border-bottom:1px solid var(--border-color,#f1f2f4);text-align:left;}
.rac td{padding:7px 8px;border-bottom:1px solid var(--border-color,#f5f6f8);color:var(--text-primary,#374151);}
.rac .r{text-align:right;}
.rac tfoot td{font-weight:800;border-bottom:none;}
.rac .tot td{border-top:2px solid var(--border-color,#e5e7eb);font-size:15px;}
.rac-slots{display:flex;flex-wrap:wrap;gap:4px;margin-bottom:10px;}
.rac-slots span{background:#f1f5f9;color:#334155;border-radius:5px;padding:2px 7px;font-size:12px;font-weight:700;}
.rac-note{font-size:12.5px;color:var(--text-secondary,#555);margin-top:8px;}
</style>
<div class="rac" id="agreementCalc" data-scheduled="<?= number_format($sh, 2, '.', '') ?>" data-extra="<?= number_format($eh, 2, '.', '') ?>" data-rate="<?= number_format($rate, 2, '.', '') ?>">
    <div class="rac-t"><span><i class="ri-calculator-line"></i> Calculation — <?= ucfirst($freq) ?> billing from agreement schedule</span><em><?= esc($plabel) ?> · frozen at generation</em></div>
    <?php if ($slots): ?><div class="rac-slots"><?php foreach ($slots as $s): ?><span><?= substr($DAYS[(int) $s['day']] ?? '?', 0, 3) ?> <?= esc($s['start']) ?>–<?= esc($s['end']) ?></span><?php endforeach; ?></div><?php endif; ?>
    <table>
        <thead><tr><th>Scheduled day</th><th class="r">Occurrences in period</th><th class="r">Hours per day</th><th class="r">Hours</th></tr></thead>
        <tbody>
        <?php foreach ($byDay as $dow => $b): ?>
            <tr><td><?= $DAYS[(int) $dow] ?? '?' ?></td><td class="r">× <?= (int) $b['occurrences'] ?></td><td class="r"><?= number_format((float) $b['slot_hours'], 2) ?></td><td class="r"><?= number_format((float) $b['hours'], 2) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$byDay): ?><tr><td colspan="4" style="color:var(--text-secondary,#555);">Scheduled hours: <?= number_format($sh, 2) ?></td></tr><?php endif; ?>
        <?php foreach ($extra as $e): ?>
            <tr><td>Additional hours · <?= date('D, M d', strtotime($e['date'])) ?> <?= esc($e['start']) ?>–<?= esc($e['end']) ?></td><td class="r">× 1</td><td class="r"><?= number_format((float) $e['hours'], 2) ?></td><td class="r"><?= number_format((float) $e['hours'], 2) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><td colspan="3" class="r">Scheduled hours</td><td class="r"><?= number_format($sh, 2) ?></td></tr>
            <?php if ($eh > 0): ?><tr><td colspan="3" class="r">Additional hours (approved)</td><td class="r"><?= number_format($eh, 2) ?></td></tr><?php endif; ?>
            <tr class="tot"><td colspan="3" class="r"><?= number_format($sh + $eh, 2) ?> h × $<?= number_format($rate, 2) ?>/hr</td><td class="r">$<?= number_format((float) $invoice['amount'], 2) ?></td></tr>
        </tfoot>
    </table>
    <div class="rac-note">Hours are the actual occurrences of each scheduled weekday between <?= date('M d, Y', strtotime($invoice['period_start'])) ?> and <?= date('M d, Y', strtotime($invoice['period_end'])) ?>. Later changes to the agreement's schedule or rate do not alter this invoice.</div>
</div>
