<?php $this->extend('layouts/admin'); ?>
<?php $this->section('content'); ?>
<?php
/**
 * Affiliate Billing — invoice detail, school side (V6.8.000 redesign).
 *
 * Every figure on this page comes from the invoice's OWN stored snapshot through
 * AffiliateBillingCalculator::invoiceBasis() — nothing is recalculated here, and
 * nothing is read from today's settings or today's semester.
 *
 * Billing Semester = the semester the calculation was based on (stored on the
 * invoice by migration 68 — id + immutable name/dates snapshot).
 * Invoice Period   = the single month this invoice bills.
 *
 * @var array $invoice   getDetail() row (+ affiliate_name, school_name …)
 * @var array $payments  forInvoice() rows, each with ['proofs' => …]
 */
$months  = ['', 'January','February','March','April','May','June','July','August','September','October','November','December'];
$usd     = static fn($v): string => '$' . number_format((float) $v, 2);
$dLong   = static fn(?string $d): string => $d ? date('F j, Y', strtotime($d)) : '—';
$dShort  = static fn(?string $d): string => $d ? date('M d, Y', strtotime($d)) : '—';
$basis   = \App\Services\AffiliateBillingCalculator::invoiceBasis($invoice);
$type    = (string) $invoice['billing_type'];
$semBased = in_array($type, ['per_student', 'percent_revenue'], true);
$total   = (float) $invoice['total_amount'];
$paid    = (float) $invoice['amount_paid'];
$due     = max(0.0, round($total - $paid, 2));
$pct     = $total > 0 ? min(100, (int) round($paid / $total * 100)) : 0;
$period  = ($months[(int) $invoice['billing_month']] ?? '') . ' ' . (int) $invoice['billing_year'];
$status  = (string) $invoice['status'];
$isLate  = $due > 0.005 && $status !== 'cancelled' && strtotime($invoice['due_date']) < strtotime('today');
$statusLabel = ucfirst(str_replace('_', ' ', $status));
$semRecorded = !empty($invoice['semester_name']) || !empty($invoice['semester_id']);
$hasSemDates = !empty($invoice['semester_start_date']) && !empty($invoice['semester_end_date']);
$periodIdx   = (int) ($invoice['period_index'] ?? 0);
$monthsN     = (int) ($invoice['contract_months'] ?? 0);
?>
<style>
.abi { font-family: inherit; color: var(--text-primary, #111111); padding-bottom: 40px; }
.abi * { box-sizing: border-box; }
.abi-back { display: inline-flex; align-items: center; gap: 6px; font-size: 15px; font-weight: 700; color: var(--text-secondary, #6b7280); text-decoration: none; margin-bottom: 12px; }
.abi-back:hover { color: var(--accent, #0ea5e9); }
.abi-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
.abi-eyebrow { font-size: 13px; font-weight: 800; letter-spacing: .7px; text-transform: uppercase; color: var(--text-secondary, #6b7280); margin-bottom: 4px; }
.abi-title { font-size: 28px; font-weight: 900; letter-spacing: -.4px; margin: 0; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; line-height: 1.15; }
.abi-sub { margin: 4px 0 0; font-size: 16px; color: var(--text-secondary, #6b7280); font-weight: 600; }
.abi-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.abi-btn { display: inline-flex; align-items: center; gap: 7px; border-radius: 11px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; border: 1.5px solid var(--border-color, #e5e7eb); background: var(--bg-card, #fff); color: var(--text-primary, #111111); font-family: inherit; transition: .15s; white-space: nowrap; }
.abi-btn:hover { border-color: var(--accent, #0ea5e9); color: var(--accent, #0ea5e9); }
.abi-btn.primary { background: linear-gradient(135deg, #0284c7, #38bdf8); border-color: transparent; color: #fff; box-shadow: 0 4px 14px rgba(2,132,199,.25); }
.abi-btn.primary:hover { color: #fff; transform: translateY(-1px); }

.abi-pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 20px; padding: 5px 12px 5px 10px; font-size: 14px; font-weight: 800; white-space: nowrap; }
.abi-pill::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; opacity: .85; }
.abi-pill.pending { background: #e0f2fe; color: #0369a1; } .abi-pill.partially_paid { background: #fef3c7; color: #92400e; }
.abi-pill.paid { background: #d1fae5; color: #065f46; } .abi-pill.overdue { background: #fee2e2; color: #991b1b; } .abi-pill.cancelled { background: #f1f5f9; color: #475569; }

.abi-alert { border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; font-size: 15.5px; font-weight: 700; display: flex; align-items: center; gap: 9px; }
.abi-alert.ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; } .abi-alert.err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; }

.abi-card { background: var(--bg-card, #fff); border: 1px solid var(--border-color, #e5e7eb); border-radius: 18px; box-shadow: 0 4px 18px rgba(0,0,0,.03); margin-bottom: 16px; overflow: hidden; }
.abi-card-hd { padding: 14px 20px; border-bottom: 1px solid var(--border-color, #e5e7eb); display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.abi-card-hd h3 { margin: 0; font-size: 17px; font-weight: 900; display: flex; align-items: center; gap: 9px; }
.abi-card-hd h3 i { color: var(--accent, #0ea5e9); font-size: 19px; }
.abi-card-bd { padding: 18px 20px; }
.abi-hint { font-size: 14px; color: var(--text-secondary, #6b7280); font-weight: 600; }

/* overview */
.abi-ov { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
.abi-ov-item { background: var(--bg-card-2, #f8fafc); border: 1px solid var(--border-color, #e5e7eb); border-radius: 14px; padding: 12px 14px; min-width: 0; }
.abi-ov-item .k { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; color: var(--text-secondary, #6b7280); margin-bottom: 5px; display: flex; align-items: center; gap: 5px; }
.abi-ov-item .v { font-size: 16px; font-weight: 800; word-break: break-word; line-height: 1.3; }
.abi-ov-item .s { font-size: 14px; color: var(--text-secondary, #6b7280); font-weight: 600; margin-top: 3px; }
.abi-ov-item.sem { background: #f0f9ff; border-color: #bae6fd; grid-column: span 2; }
.abi-ov-item.sem .k { color: #075985; } .abi-ov-item.sem .v { color: #0c4a6e; font-size: 17px; }
.abi-ov-item.sem.na { background: #fff7ed; border-color: #fed7aa; } .abi-ov-item.sem.na .k, .abi-ov-item.sem.na .v { color: #9a3412; }
.abi-ov-item.late .v { color: #dc2626; }

/* calculation */
.abi-calc { display: flex; align-items: stretch; gap: 10px; flex-wrap: wrap; }
.abi-calc-box { flex: 1 1 160px; background: var(--bg-card-2, #f8fafc); border: 1px solid var(--border-color, #e5e7eb); border-radius: 14px; padding: 16px 14px; text-align: center; min-width: 0; }
.abi-calc-box b { display: block; font-size: 28px; font-weight: 900; letter-spacing: -.4px; line-height: 1.05; font-variant-numeric: tabular-nums; word-break: break-word; }
.abi-calc-box span { display: block; font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; color: var(--text-secondary, #6b7280); margin-top: 6px; }
.abi-calc-box.result { background: linear-gradient(135deg, #e0f2fe, #f0f9ff); border-color: #bae6fd; }
.abi-calc-box.result b { color: #075985; }
.abi-calc-op { display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: 900; color: var(--text-secondary, #6b7280); flex: 0 0 28px; }
.abi-calc-note { margin-top: 14px; padding: 10px 12px; border-radius: 12px; background: var(--bg-card-2, #f8fafc); border: 1px dashed var(--border-color, #e5e7eb); font-size: 14.5px; color: var(--text-secondary, #6b7280); line-height: 1.55; }
.abi-calc-note b { color: var(--text-primary, #111111); }
.abi-alloc { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px; }
.abi-alloc-item { flex: 1 1 140px; background: var(--bg-card, #fff); border: 1px solid var(--border-color, #e5e7eb); border-radius: 12px; padding: 10px 12px; }
.abi-alloc-item .k { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; color: var(--text-secondary, #6b7280); }
.abi-alloc-item .v { font-size: 17px; font-weight: 900; margin-top: 3px; font-variant-numeric: tabular-nums; }
.abi-alloc-item.hi .v { color: #0284c7; }

/* payment summary */
.abi-money { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
.abi-money-item { border-radius: 14px; padding: 14px 16px; border: 1px solid var(--border-color, #e5e7eb); background: var(--bg-card-2, #f8fafc); }
.abi-money-item .k { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; color: var(--text-secondary, #6b7280); }
.abi-money-item .v { font-size: 26px; font-weight: 900; letter-spacing: -.4px; margin-top: 4px; font-variant-numeric: tabular-nums; }
.abi-money-item.total .v { color: var(--text-primary, #111111); } .abi-money-item.paid .v { color: #059669; }
.abi-money-item.due .v { color: #b45309; } .abi-money-item.due.settled .v { color: #059669; } .abi-money-item.due.late .v { color: #dc2626; }
.abi-prog { margin-top: 14px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
.abi-prog .pctv { font-size: 22px; font-weight: 900; color: var(--accent, #0ea5e9); min-width: 70px; font-variant-numeric: tabular-nums; }
.abi-prog .pctv small { display: block; font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .5px; color: var(--text-secondary, #6b7280); }
.abi-bar { flex: 1 1 200px; height: 10px; border-radius: 6px; background: var(--border-color, #e5e7eb); overflow: hidden; }
.abi-bar > span { display: block; height: 100%; border-radius: 6px; background: linear-gradient(90deg, #0ea5e9, #7dd3fc); }
.abi-bar.full > span { background: linear-gradient(90deg, #059669, #34d399); }
.abi-prog .txt { font-size: 14.5px; font-weight: 700; color: var(--text-secondary, #6b7280); white-space: nowrap; }

/* history */
.abi-scroll { overflow-x: auto; }
.abi-tbl { width: 100%; border-collapse: collapse; min-width: 760px; }
.abi-tbl th { font-size: 12.5px; font-weight: 800; color: var(--text-secondary, #6b7280); text-transform: uppercase; letter-spacing: .6px; padding: 11px 14px; border-bottom: 1px solid var(--border-color, #e5e7eb); text-align: left; background: var(--bg-card-2, #f8fafc); white-space: nowrap; }
.abi-tbl td { padding: 12px 14px; border-bottom: 1px solid var(--border-color, #e5e7eb); font-size: 15px; vertical-align: middle; }
.abi-tbl tr:last-child td { border-bottom: none; }
.abi-tbl .amt { font-weight: 900; font-variant-numeric: tabular-nums; }
.p-pill { display: inline-flex; align-items: center; border-radius: 20px; padding: 3px 10px; font-size: 13px; font-weight: 800; white-space: nowrap; }
.p-pill.approved { background: #d1fae5; color: #065f46; } .p-pill.rejected { background: #fee2e2; color: #991b1b; } .p-pill.pending_verification { background: #fef3c7; color: #92400e; }
.abi-empty { padding: 22px 20px; display: flex; align-items: center; gap: 12px; color: var(--text-secondary, #6b7280); font-size: 15.5px; font-weight: 600; }
.abi-empty i { font-size: 24px; opacity: .6; }
.abi-mini { display: inline-flex; align-items: center; justify-content: center; gap: 5px; height: 30px; padding: 0 11px; border-radius: 9px; font-size: 14px; font-weight: 800; border: none; cursor: pointer; text-decoration: none; font-family: inherit; }
.abi-mini.ok { background: #d1fae5; color: #065f46; } .abi-mini.no { background: #fee2e2; color: #b91c1c; }

/* details */
.abi-dl { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 12px 18px; }
.abi-dl .k { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; color: var(--text-secondary, #6b7280); margin-bottom: 3px; }
.abi-dl .v { font-size: 15.5px; font-weight: 700; word-break: break-word; }

.abi-two { display: grid; grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); gap: 16px; align-items: start; }
@media (max-width: 1100px) { .abi-two { grid-template-columns: 1fr; } .abi-ov { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px) {
  .abi-title { font-size: 24px; }
  .abi-actions { width: 100%; } .abi-actions .abi-btn { flex: 1; justify-content: center; }
  .abi-ov { grid-template-columns: 1fr; } .abi-ov-item.sem { grid-column: auto; }
  .abi-money { grid-template-columns: 1fr; }
  .abi-calc { flex-direction: column; } .abi-calc-op { flex-basis: auto; padding: 2px 0; }
  .abi-card-bd { padding: 14px; }
}
/* V5.8.100 phones: overview items one per row (the 640px rule left a leftover 2-track grid) */
@media (max-width: 600px) { .abi-ov { grid-template-columns: minmax(0, 1fr) !important; } .abi-ov > * { grid-column: 1 / -1 !important; } }
@media print { .abi-actions, .abi-back, .abi-mini, form { display: none !important; } .abi-card { break-inside: avoid; box-shadow: none; } }
</style>

<div class="abi">
  <a data-back href="<?= base_url('admin/affiliate-billing') ?>" class="abi-back"><i class="ri-arrow-left-line"></i> Back to Affiliate Billing</a>

  <div class="abi-head">
    <div>
      <div class="abi-eyebrow"><?= $invoice['invoice_kind'] === 'manual' ? 'Additional Invoice' : 'Affiliate Invoice' ?></div>
      <h1 class="abi-title"><?= esc($invoice['invoice_number']) ?> <span class="abi-pill <?= esc($status, 'attr') ?>"><?= $statusLabel ?></span><?= help_button('admin.affiliate_billing.invoice') ?></h1>
      <p class="abi-sub"><?= esc($invoice['affiliate_name']) ?> · <?= esc($period) ?><?= !empty($invoice['description']) ? ' · ' . esc($invoice['description']) : '' ?></p>
    </div>
    <div class="abi-actions">
      <button type="button" class="abi-btn" onclick="window.print()"><i class="ri-printer-line"></i> Print</button>
      <a href="<?= base_url('admin/affiliate-billing?affiliate=' . (int) $invoice['affiliate_id']) ?>" class="abi-btn"><i class="ri-bill-line"></i> All invoices for this affiliate</a>
      <a data-back href="<?= base_url('admin/affiliate-billing') ?>" class="abi-btn primary"><i class="ri-arrow-left-line"></i> Back</a>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?><div class="abi-alert ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?><div class="abi-alert err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <!-- ══ Invoice overview ══ -->
  <div class="abi-card">
    <div class="abi-card-hd"><h3><i class="ri-file-list-3-line"></i> Invoice Overview</h3>
      <?php if ($semBased): ?><span class="abi-hint">Billing Semester = calculation basis · Invoice Period = the month billed</span><?php endif; ?></div>
    <div class="abi-card-bd">
      <div class="abi-ov">
        <div class="abi-ov-item"><div class="k"><i class="ri-hashtag"></i> Invoice Number</div><div class="v"><?= esc($invoice['invoice_number']) ?></div></div>
        <div class="abi-ov-item"><div class="k"><i class="ri-building-2-line"></i> Affiliate</div><div class="v"><?= esc($invoice['affiliate_name']) ?></div><div class="s">billed by <?= esc($invoice['school_name'] ?? '') ?></div></div>
        <div class="abi-ov-item"><div class="k"><i class="ri-price-tag-3-line"></i> Billing Type</div><div class="v"><?= esc($basis['label']) ?></div></div>
        <div class="abi-ov-item"><div class="k"><i class="ri-calendar-line"></i> Invoice Period</div><div class="v"><?= esc($period) ?></div><?php if ($semBased && $periodIdx > 0 && $monthsN > 0): ?><div class="s">month <?= $periodIdx ?> of <?= $monthsN ?> in the semester</div><?php endif; ?></div>
        <?php if ($semBased): ?>
          <?php if ($semRecorded): ?>
            <div class="abi-ov-item sem"><div class="k"><i class="ri-calendar-2-line"></i> Billing Semester</div>
              <div class="v"><?= esc($invoice['semester_name'] ?: 'Semester #' . (int) $invoice['semester_id']) ?></div>
              <?php if ($hasSemDates): ?><div class="s"><?= $dShort($invoice['semester_start_date']) ?> – <?= $dShort($invoice['semester_end_date']) ?></div><?php endif; ?></div>
          <?php else: ?>
            <div class="abi-ov-item sem na"><div class="k"><i class="ri-calendar-2-line"></i> Billing Semester</div><div class="v">Not recorded</div><div class="s">generated before semester tracking (V6.8.000)</div></div>
          <?php endif; ?>
        <?php else: ?>
          <div class="abi-ov-item" style="grid-column: span 2;"><div class="k"><i class="ri-calendar-2-line"></i> Billing Basis</div><div class="v"><?= $type === 'fixed' ? 'Fixed amount — not semester based' : 'Manual invoice — not semester based' ?></div></div>
        <?php endif; ?>
        <div class="abi-ov-item <?= $isLate ? 'late' : '' ?>"><div class="k"><i class="ri-time-line"></i> Due Date</div><div class="v"><?= $dLong($invoice['due_date']) ?></div><?php if ($isLate): ?><div class="s" style="color:#dc2626;font-weight:800;"><?= (int) floor((strtotime('today') - strtotime($invoice['due_date'])) / 86400) ?> days overdue</div><?php endif; ?></div>
        <div class="abi-ov-item"><div class="k"><i class="ri-flag-line"></i> Status</div><div class="v"><span class="abi-pill <?= esc($status, 'attr') ?>"><?= $statusLabel ?></span></div></div>
      </div>
    </div>
  </div>

  <div class="abi-two">
    <!-- ══ Billing calculation ══ -->
    <div class="abi-card">
      <div class="abi-card-hd"><h3><i class="ri-calculator-line"></i> Billing Calculation</h3><span class="abi-hint">from this invoice's stored snapshot</span></div>
      <div class="abi-card-bd">
        <?php if ($type === 'per_student'): ?>
          <div class="abi-calc">
            <div class="abi-calc-box"><b><?= (int) $basis['students'] ?></b><span>Active Semester Students</span></div>
            <div class="abi-calc-op">×</div>
            <div class="abi-calc-box"><b><?= $usd($basis['rate']) ?></b><span>Rate per Student</span></div>
            <div class="abi-calc-op">=</div>
            <div class="abi-calc-box result"><b><?= $usd($basis['monthly']) ?></b><span>Monthly Invoice Amount</span></div>
          </div>
          <div class="abi-calc-note"><b><?= (int) $basis['students'] ?> active student<?= (int) $basis['students'] === 1 ? '' : 's' ?></b> enrolled in the billing semester<?= $semRecorded ? ' <b>' . esc($invoice['semester_name'] ?: '') . '</b>' : '' ?>, at <b><?= $usd($basis['rate']) ?></b> each — <?= esc($basis['detail']) ?>. The count was captured when this invoice was generated and does not change with today's roster.</div>
        <?php elseif ($type === 'percent_revenue'): ?>
          <div class="abi-calc">
            <div class="abi-calc-box"><b><?= $usd($basis['revenue']) ?></b><span>Gross Semester Revenue</span></div>
            <div class="abi-calc-op">×</div>
            <div class="abi-calc-box"><b><?= esc($basis['percent_label']) ?>%</b><span>Affiliate Percentage</span></div>
            <div class="abi-calc-op">=</div>
            <div class="abi-calc-box result"><b><?= $usd($basis['semester_amount']) ?></b><span>Semester Affiliate Amount</span></div>
          </div>
          <div class="abi-alloc">
            <div class="abi-alloc-item"><div class="k">Semester months</div><div class="v"><?= $basis['months'] > 0 ? (int) $basis['months'] : '—' ?></div></div>
            <div class="abi-alloc-item"><div class="k">This invoice</div><div class="v"><?= $periodIdx > 0 ? 'Month ' . $periodIdx . ($basis['months'] > 0 ? ' of ' . (int) $basis['months'] : '') : $period ?></div></div>
            <div class="abi-alloc-item hi"><div class="k">Monthly Amount</div><div class="v"><?= $usd($basis['monthly']) ?></div></div>
          </div>
          <div class="abi-calc-note"><?= esc($basis['detail']) ?>. The semester amount is split evenly across the semester's months; any rounding remainder lands on the final month. Revenue and rate are the values stored on this invoice at generation.</div>
        <?php elseif ($type === 'fixed'): ?>
          <div class="abi-calc">
            <div class="abi-calc-box"><b><?= $usd($invoice['fixed_amount'] ?: $total) ?></b><span>Fixed Amount</span></div>
            <?php if ($monthsN > 0 && $periodIdx > 0): ?><div class="abi-calc-op">÷</div><div class="abi-calc-box"><b><?= $monthsN ?></b><span>Contract Months</span></div><?php endif; ?>
            <div class="abi-calc-op">=</div>
            <div class="abi-calc-box result"><b><?= $usd($total) ?></b><span><?= $monthsN > 0 && $periodIdx > 0 ? 'Month ' . $periodIdx . ' of ' . $monthsN : 'Invoice Amount' ?></span></div>
          </div>
          <div class="abi-calc-note"><?= esc($basis['detail']) ?>. Fixed billing follows the contract window, not a semester.</div>
        <?php else: ?>
          <div class="abi-calc">
            <div class="abi-calc-box result"><b><?= $usd($total) ?></b><span><?= $invoice['invoice_kind'] === 'manual' ? 'Additional Invoice Amount' : 'Invoice Amount' ?></span></div>
          </div>
          <div class="abi-calc-note"><?= esc($basis['detail']) ?><?= !empty($invoice['description']) ? ' — ' . esc($invoice['description']) : '' ?>. Entered manually; no semester calculation applies.</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ══ Payment summary ══ -->
    <div class="abi-card">
      <div class="abi-card-hd"><h3><i class="ri-money-dollar-circle-line"></i> Payment Summary</h3></div>
      <div class="abi-card-bd">
        <div class="abi-money">
          <div class="abi-money-item total"><div class="k">Total Amount</div><div class="v"><?= $usd($total) ?></div></div>
          <div class="abi-money-item paid"><div class="k">Amount Paid</div><div class="v"><?= $usd($paid) ?></div></div>
          <div class="abi-money-item due <?= $due <= 0.005 ? 'settled' : ($isLate ? 'late' : '') ?>"><div class="k">Balance Due</div><div class="v"><?= $usd($due) ?></div></div>
        </div>
        <div class="abi-prog">
          <div class="pctv"><?= $pct ?>%<small>paid</small></div>
          <div class="abi-bar <?= $pct >= 100 ? 'full' : '' ?>"><span style="width:<?= $pct ?>%"></span></div>
          <div class="txt"><?= $usd($paid) ?> paid of <?= $usd($total) ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ══ Payment history ══ -->
  <div class="abi-card">
    <div class="abi-card-hd"><h3><i class="ri-history-line"></i> Payment History</h3><span class="abi-hint"><?= count($payments) ?> payment<?= count($payments) === 1 ? '' : 's' ?> submitted by the affiliate</span></div>
    <?php if (empty($payments)): ?>
      <div class="abi-empty"><i class="ri-money-dollar-circle-line"></i> No payments recorded yet. The affiliate submits payments from its portal; they appear here for approval.</div>
    <?php else: ?>
    <div class="abi-scroll">
      <table class="abi-tbl">
        <thead><tr><th>Date</th><th>Payment Reference</th><th>Amount</th><th>Method</th><th>Status</th><th>Reviewed By</th><th>Proof</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td><?= date('m/d/Y', strtotime($p['payment_date'])) ?><div class="abi-hint">submitted <?= date('m/d/Y', strtotime($p['created_at'])) ?></div></td>
            <td><?= esc($p['transaction_id'] ?: '—') ?><?= !empty($p['notes']) ? '<div class="abi-hint">' . esc(mb_strimwidth($p['notes'], 0, 60, '…')) . '</div>' : '' ?></td>
            <td class="amt"><?= $usd($p['amount']) ?></td>
            <td><?= esc($p['payment_method'] ?: '—') ?></td>
            <td><span class="p-pill <?= esc($p['status'], 'attr') ?>"><?= ucfirst(str_replace('_', ' ', $p['status'])) ?></span></td>
            <td><?= $p['first_name'] ? esc($p['first_name'] . ' ' . $p['last_name']) : '—' ?><?= !empty($p['reviewed_at']) ? '<div class="abi-hint">' . date('m/d/Y', strtotime($p['reviewed_at'])) . '</div>' : '' ?><?= !empty($p['review_notes']) ? '<div class="abi-hint">' . esc(mb_strimwidth($p['review_notes'], 0, 60, '…')) . '</div>' : '' ?></td>
            <td>
              <?php foreach ($p['proofs'] as $pr): ?>
                <a href="<?= base_url($pr['file_path']) ?>" target="_blank" rel="noopener" style="font-size:14px;font-weight:700;color:#0284c7;text-decoration:none;display:block;"><i class="ri-attachment-line"></i> <?= esc($pr['file_name']) ?></a>
              <?php endforeach; ?>
              <?php if (empty($p['proofs'])): ?>—<?php endif; ?>
            </td>
            <td style="text-align:right;white-space:nowrap;">
              <?php if ($p['status'] === 'pending_verification'): ?>
                <form method="post" action="<?= base_url('admin/affiliate-billing/approve-payment/' . (int) $p['id']) ?>" style="display:inline;">
                  <?= csrf_field() ?>
                  <button class="abi-mini ok" onclick="return confirm('Approve this payment of <?= $usd($p['amount']) ?>?')"><i class="ri-check-line"></i> Approve</button>
                </form>
                <button type="button" class="abi-mini no" data-modal-open="reject-pmt-<?= (int) $p['id'] ?>"><i class="ri-close-line"></i> Reject</button>
                <div class="ds-modal-bg" id="reject-pmt-<?= (int) $p['id'] ?>">
                  <div class="ds-modal">
                    <div class="ds-modal-title"><h5>Reject Payment</h5><button class="ds-modal-close" data-modal-close>&times;</button></div>
                    <form method="post" action="<?= base_url('admin/affiliate-billing/reject-payment/' . (int) $p['id']) ?>">
                      <?= csrf_field() ?>
                      <div><textarea name="review_notes" class="ds-input" rows="3" placeholder="Reason (optional)..."></textarea></div>
                      <div class="ds-modal-footer">
                        <button type="button" class="ds-btn ds-btn-ghost" data-modal-close>Cancel</button>
                        <button type="submit" class="ds-btn ds-btn-danger">Reject</button>
                      </div>
                    </form>
                  </div>
                </div>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- ══ Invoice details / audit ══ -->
  <div class="abi-card">
    <div class="abi-card-hd"><h3><i class="ri-file-shield-2-line"></i> Invoice Details</h3><span class="abi-hint">stored snapshot — does not change after generation</span></div>
    <div class="abi-card-bd">
      <div class="abi-dl">
        <div><div class="k">Invoice #</div><div class="v"><?= esc($invoice['invoice_number']) ?></div></div>
        <div><div class="k">Affiliate</div><div class="v"><?= esc($invoice['affiliate_name']) ?></div></div>
        <div><div class="k">Billing Type</div><div class="v"><?= esc($basis['label']) ?><?= $invoice['invoice_kind'] === 'manual' ? ' · additional' : '' ?></div></div>
        <?php if ($semBased): ?>
          <div><div class="k">Billing Semester</div><div class="v"><?= $semRecorded ? esc($invoice['semester_name'] ?: '#' . (int) $invoice['semester_id']) . ($hasSemDates ? '<div class="abi-hint">' . $dShort($invoice['semester_start_date']) . ' – ' . $dShort($invoice['semester_end_date']) . '</div>' : '') : 'Not recorded' ?></div></div>
        <?php endif; ?>
        <div><div class="k">Invoice Period</div><div class="v"><?= esc($period) ?><?= $semBased && $periodIdx > 0 && $monthsN > 0 ? '<div class="abi-hint">month ' . $periodIdx . ' of ' . $monthsN . '</div>' : '' ?></div></div>
        <?php if ($type === 'per_student'): ?>
          <div><div class="k">Student Count</div><div class="v"><?= (int) $invoice['student_count'] ?></div></div>
          <div><div class="k">Rate per Student</div><div class="v"><?= $usd($invoice['rate_per_student']) ?></div></div>
        <?php elseif ($type === 'percent_revenue'): ?>
          <div><div class="k">Revenue Amount</div><div class="v"><?= $usd($invoice['revenue_amount']) ?></div></div>
          <div><div class="k">Percentage Rate</div><div class="v"><?= esc($basis['percent_label']) ?>%</div></div>
          <div><div class="k">Semester Amount</div><div class="v"><?= $usd($basis['semester_amount']) ?></div></div>
        <?php elseif ($type === 'fixed'): ?>
          <div><div class="k">Fixed Amount</div><div class="v"><?= $usd($invoice['fixed_amount']) ?></div></div>
          <?php if ($monthsN > 0): ?><div><div class="k">Contract Months</div><div class="v"><?= $monthsN ?></div></div><?php endif; ?>
        <?php endif; ?>
        <div><div class="k">Total</div><div class="v"><?= $usd($total) ?></div></div>
        <div><div class="k">Paid</div><div class="v"><?= $usd($paid) ?></div></div>
        <div><div class="k">Balance</div><div class="v"><?= $usd($due) ?></div></div>
        <div><div class="k">Due Date</div><div class="v"><?= $dLong($invoice['due_date']) ?></div></div>
        <div><div class="k">Created</div><div class="v"><?= !empty($invoice['created_at']) ? date('M d, Y g:i A', strtotime($invoice['created_at'])) : '—' ?></div></div>
        <?php if (!empty($invoice['notes'])): ?><div style="grid-column:1/-1;"><div class="k">Notes</div><div class="v" style="font-weight:600;"><?= esc($invoice['notes']) ?></div></div><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?= view('partials/ds_modal_js') ?>
<?php $this->endSection(); ?>
