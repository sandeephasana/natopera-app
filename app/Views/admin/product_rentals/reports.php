<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
  $money = static fn ($n) => '$' . number_format((float) $n, 2);
  // Totals for the filtered period — computed from the rows on screen, so the
  // footer always agrees with the table above it.
  $tFee = $tDep = $tLate = $tDmg = $tLoss = $tRef = $tPaid = 0.0;
  foreach ($rows as $r) {
      $tFee  += (float) $r['amount'];
      $tDep  += (float) $r['deposit'];
      $tLate += (float) $r['late_fee'];
      $tDmg  += (float) $r['damage_fee'];
      $tLoss += (float) $r['loss_fee'];
      $tRef  += (float) ($r['deposit_refunded'] ?? 0);
      $tPaid += (float) ($r['order_paid'] ?? 0);
  }
?>
<style>
/* V5.3.003 — Rental Reports. The page previously relied only on the minimal
   pr-* rules in documentation.css and rendered a flat 12-column table that ran
   off the side. Restyled to match the Product Rentals dashboard, and the table
   folded to 7 columns by grouping the four charge types into one cell.
   Scoped under .rp- so nothing here touches the other rental screens. */
:root{
  --rp-bg:var(--bg-primary,#f5f6f8); --rp-card:var(--bg-card,#fff);
  --rp-card2:var(--bg-card-2,#f8fafc); --rp-text:var(--text-primary,#111111);
  --rp-sec:var(--text-secondary,#6b7280); --rp-border:var(--border-color,#e5e7eb);
  --rp-accent:var(--accent,#0ea5e9);
}
.rp-wrap{font-family:inherit;background:var(--rp-bg);min-height:100vh;padding:24px 26px 80px;color:var(--rp-text);}
.rp-wrap *{box-sizing:border-box;}
.rp-head{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:22px;}
.rp-head h1{font-size:28px;font-weight:900;margin:0 0 4px;letter-spacing:-.4px;display:flex;align-items:center;gap:10px;}
.rp-head p{font-size:15.5px;color:var(--rp-sec);margin:0;font-weight:500;}

.rp-filter{background:var(--rp-card);border:1px solid var(--rp-border);border-radius:16px;padding:16px 18px;margin-bottom:20px;display:flex;gap:14px;align-items:flex-end;flex-wrap:wrap;}
.rp-f-fld{display:flex;flex-direction:column;gap:5px;}
.rp-f-fld label{font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.4px;color:var(--rp-sec);}
.rp-f-fld input{border:1px solid var(--rp-border);border-radius:10px;padding:8px 12px;font-size:15px;font-family:inherit;background:var(--rp-card);color:var(--rp-text);}
.rp-f-fld input:focus{outline:none;border-color:var(--rp-accent);}
.rp-go{background:var(--accent-grad);color:#fff;border:none;border-radius:10px;padding:9px 20px;font-size:15px;font-weight:800;cursor:pointer;font-family:inherit;box-shadow:0 4px 12px rgba(17,17,17,.22);}
.rp-presets{display:flex;gap:6px;margin-left:auto;flex-wrap:wrap;}
.rp-preset{padding:7px 12px;border-radius:9px;border:1px solid var(--rp-border);background:var(--rp-card);font-size:14px;font-weight:700;color:var(--rp-sec);text-decoration:none;white-space:nowrap;}
.rp-preset:hover{border-color:var(--rp-accent);color:var(--rp-accent);}

.rp-kpis{display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:22px;}
@media(max-width:1100px){.rp-kpis{grid-template-columns:repeat(3,1fr);}}
@media(max-width:640px){.rp-kpis{grid-template-columns:repeat(2,1fr);gap:9px;}}
.rp-kpi{background:var(--rp-card);border:1px solid var(--rp-border);border-radius:16px;padding:15px 17px;}
.rp-kpi-l{font-size:12.5px;font-weight:800;color:var(--rp-sec);text-transform:uppercase;letter-spacing:.45px;}
.rp-kpi-v{font-size:22px;font-weight:900;margin-top:4px;line-height:1.1;}

.rp-card{background:var(--rp-card);border:1px solid var(--rp-border);border-radius:20px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.03);}
.rp-card-hd{padding:18px 22px;border-bottom:1px solid var(--rp-border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;}
.rp-card-t{font-size:18px;font-weight:900;margin:0;display:flex;align-items:center;gap:8px;}
.rp-range{font-size:14.5px;color:var(--rp-sec);font-weight:600;}

.rp-scroll{overflow-x:auto;}
.rp-tbl{width:100%;border-collapse:separate;border-spacing:0;min-width:860px;}
.rp-tbl th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:var(--rp-sec);font-weight:800;padding:11px 14px;border-bottom:1.5px solid var(--rp-border);white-space:nowrap;background:var(--rp-card2);}
.rp-tbl td{padding:12px 14px;border-bottom:1px solid var(--rp-border);font-size:14.5px;vertical-align:middle;}
.rp-tbl tbody tr:hover td{background:var(--rp-card2);}
.rp-tbl tfoot td{padding:13px 14px;font-weight:900;font-size:15px;background:var(--rp-card2);border-top:2px solid var(--rp-border);border-bottom:none;}
.rp-nm{font-weight:700;line-height:1.3;}
.rp-sub{font-size:13px;color:var(--rp-sec);margin-top:1px;}
.rp-amt{font-weight:800;white-space:nowrap;}
.rp-chg{white-space:nowrap;font-size:13.5px;line-height:1.6;}
.rp-chg .z{color:var(--rp-sec);}
.rp-chg .v{color:#b91c1c;font-weight:700;}
.rp-chg .g{color:#15803d;font-weight:700;}
.rp-date{white-space:nowrap;}
.rp-b{display:inline-block;padding:3px 8px;border-radius:6px;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;white-space:nowrap;}
.b-active{background:#dbeafe;color:#1e40af;} .b-return_requested{background:#fef3c7;color:#92400e;}
.b-returned{background:#dcfce7;color:#15803d;} .b-overdue{background:#fee2e2;color:#b91c1c;}
.b-damaged{background:#fee2e2;color:#b91c1c;} .b-lost{background:#e5e7eb;color:#374151;}
.b-purchased{background:#e0f2fe;color:#075985;}
.rp-empty{text-align:center;padding:52px 20px;color:var(--rp-sec);}
.rp-empty i{font-size:40px;opacity:.35;display:block;margin-bottom:12px;}
.rp-empty strong{display:block;color:var(--rp-text);font-size:17px;margin-bottom:4px;}
@media(max-width:640px){.rp-wrap{padding:16px 14px 60px;}.rp-filter{padding:14px;}.rp-presets{margin-left:0;width:100%;}}
</style>

<div class="rp-wrap">
  <div class="rp-head">
    <div>
      <h1><i class="ri-file-chart-line" style="color:var(--rp-accent);"></i> Rental Reports<?= help_button('admin.product-rentals.reports') ?></h1>
      <p>Rentals issued in the selected period, with charges and deposit settlement</p>
    </div>
  </div>

  <form method="get" class="rp-filter">
    <div class="rp-f-fld">
      <label for="rp-from">From</label>
      <input id="rp-from" type="date" name="from" value="<?= esc($from) ?>">
    </div>
    <div class="rp-f-fld">
      <label for="rp-to">To</label>
      <input id="rp-to" type="date" name="to" value="<?= esc($to) ?>">
    </div>
    <button class="rp-go" type="submit"><i class="ri-filter-3-line"></i> Apply</button>
    <div class="rp-presets">
      <?php
        $presets = [
          'This month'   => [date('Y-m-01'), date('Y-m-d')],
          'Last 30 days' => [date('Y-m-d', strtotime('-30 days')), date('Y-m-d')],
          'This year'    => [date('Y-01-01'), date('Y-m-d')],
        ];
      ?>
      <?php foreach ($presets as $lbl => [$f, $t]): ?>
        <a class="rp-preset" href="<?= base_url('admin/product-rentals/reports') ?>?from=<?= $f ?>&to=<?= $t ?>"><?= esc($lbl) ?></a>
      <?php endforeach; ?>
    </div>
  </form>

  <div class="rp-kpis">
    <?php foreach ([
      ['Rental revenue',    $stats['revenue'],        '#15803d'],
      ['Collected (period)', $tPaid,                  '#15803d'],
      ['Late fees',         $stats['late_fees'],      '#b45309'],
      ['Damage & loss',     $stats['damage_charges'], '#b91c1c'],
      ['Deposits held',     $stats['deposits_held'],  null],
      ['Deposits refunded', $stats['deposits_back'],  null],
    ] as [$l, $v, $c]): ?>
      <div class="rp-kpi">
        <div class="rp-kpi-l"><?= esc($l) ?></div>
        <div class="rp-kpi-v"<?= $c ? ' style="color:' . $c . ';"' : '' ?>><?= $money($v) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="rp-card">
    <div class="rp-card-hd">
      <h2 class="rp-card-t"><i class="ri-list-check-2" style="color:var(--rp-accent);"></i>
        <?= count($rows) ?> rental<?= count($rows) === 1 ? '' : 's' ?> issued</h2>
      <span class="rp-range"><?= esc(date('d M Y', strtotime($from))) ?> &rarr; <?= esc(date('d M Y', strtotime($to))) ?></span>
    </div>

    <?php if ($rows === []): ?>
      <div class="rp-empty">
        <i class="ri-file-chart-line"></i>
        <strong>No rentals in this period</strong>
        <span>Widen the date range or pick a preset above.</span>
      </div>
    <?php else: ?>
    <div class="rp-scroll">
      <table class="rp-tbl">
        <thead>
          <tr>
            <th>Issued</th><th>Student</th><th>Item</th>
            <th>Fee</th><th>Deposit</th><th>Charges</th><th>Status</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
          $late = (float) $r['late_fee']; $dmg = (float) $r['damage_fee']; $loss = (float) $r['loss_fee'];
          $ref  = $r['deposit_refunded'] !== null ? (float) $r['deposit_refunded'] : null;
          $paid = (float) ($r['order_paid'] ?? 0);
          $due  = round((float) ($r['order_payable'] ?? $r['amount']) - $paid, 2);
        ?>
          <tr>
            <td class="rp-date">
              <?= esc(date('d M y', strtotime((string) $r['issue_date']))) ?>
              <?php if (!empty($r['returned_date'])): ?>
                <div class="rp-sub">ret. <?= esc(date('d M y', strtotime((string) $r['returned_date']))) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <div class="rp-nm"><?= esc(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: '—') ?></div>
              <div class="rp-sub"><?= esc($r['student_code'] ?: '—') ?></div>
            </td>
            <td>
              <div class="rp-nm"><?= esc($r['product_name'] ?? '—') ?><?php if ((int) $r['quantity'] > 1): ?> &times;<?= (int) $r['quantity'] ?><?php endif; ?></div>
              <div class="rp-sub"><?= esc($r['category'] ?: '—') ?><?php if (!empty($r['bill_id'])): ?> · <?= esc($r['bill_id']) ?><?php endif; ?></div>
            </td>
            <td>
              <div class="rp-amt"><?= $money($r['amount']) ?></div>
              <?php if ($due > 0): ?>
                <div class="rp-sub" style="color:#b91c1c;font-weight:700;"><?= $money($due) ?> due</div>
              <?php elseif ((float) $r['amount'] > 0): ?>
                <div class="rp-sub" style="color:#15803d;">paid</div>
              <?php endif; ?>
            </td>
            <td>
              <div class="rp-amt"><?= $money($r['deposit']) ?></div>
              <?php if ($ref !== null): ?>
                <div class="rp-sub" style="color:#15803d;">refunded <?= $money($ref) ?></div>
              <?php endif; ?>
            </td>
            <td class="rp-chg">
              <?php if ($late <= 0 && $dmg <= 0 && $loss <= 0): ?>
                <span class="z">—</span>
              <?php else: ?>
                <?php if ($late > 0): ?><span class="v">Late <?= $money($late) ?></span><br><?php endif; ?>
                <?php if ($dmg  > 0): ?><span class="v">Damage <?= $money($dmg) ?></span><br><?php endif; ?>
                <?php if ($loss > 0): ?><span class="v">Loss <?= $money($loss) ?></span><?php endif; ?>
              <?php endif; ?>
            </td>
            <td><span class="rp-b b-<?= esc($r['status']) ?>"><?= esc(str_replace('_', ' ', $r['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="3">Totals — <?= count($rows) ?> rental<?= count($rows) === 1 ? '' : 's' ?></td>
            <td><?= $money($tFee) ?></td>
            <td><?= $money($tDep) ?><?php if ($tRef > 0): ?><div class="rp-sub" style="color:#15803d;">ref. <?= $money($tRef) ?></div><?php endif; ?></td>
            <td class="rp-chg"><?= ($tLate + $tDmg + $tLoss) > 0 ? '<span class="v">' . $money($tLate + $tDmg + $tLoss) . '</span>' : '<span class="z">—</span>' ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
