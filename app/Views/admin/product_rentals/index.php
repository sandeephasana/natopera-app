<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
:root {
  --pr-bg: var(--bg-primary, #f5f6f8);
  --pr-card: var(--bg-card, #fff);
  --pr-card-2: var(--bg-card-2, #f8fafc);
  --pr-text: var(--text-primary, #111111);
  --pr-text-sec: var(--text-secondary, #000);
  --pr-border: var(--border-color, #e5e7eb);
  --pr-accent: var(--accent, #0ea5e9);
}
.pr-wrap { font-family: inherit; background: var(--pr-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--pr-text); }
/* V5.3.002 — All Product Transactions. Rebuilt from a 13-column table that
   pushed the action buttons off-screen and stacked the date column one word per
   line. Now 8 columns with related facts merged into a single cell, dates that
   never wrap, and an action column pinned to the right edge so it is always
   reachable. Uses the page's own --pr-* tokens. */
.tx-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;padding:14px 20px 4px;}
.tx-chips{display:flex;gap:6px;overflow-x:auto;padding-bottom:4px;flex:1;scrollbar-width:thin;}
.tx-chip{padding:6px 12px;border-radius:8px;border:1px solid var(--pr-border);background:var(--pr-card);font-size:14px;font-weight:700;color:var(--pr-text-sec);text-decoration:none;white-space:nowrap;transition:.15s;}
.tx-chip:hover{border-color:var(--pr-accent);color:var(--pr-accent);}
.tx-chip.on{background:var(--pr-accent);border-color:var(--pr-accent);color:#fff;}
.tx-chip .n{opacity:.6;font-weight:600;}
.tx-search{display:flex;gap:6px;flex:none;}
.tx-inp{border:1px solid var(--pr-border);border-radius:8px;padding:7px 11px;font-size:14.5px;font-family:inherit;background:var(--pr-card);color:var(--pr-text);width:190px;}
.tx-inp:focus{outline:none;border-color:var(--pr-accent);}

.tx-scroll{overflow-x:auto;padding:0 20px 18px;}
.tx-tbl{width:100%;border-collapse:separate;border-spacing:0;min-width:940px;margin-top:10px;}
.tx-tbl th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:var(--pr-text-sec);font-weight:800;padding:9px 10px;border-bottom:1.5px solid var(--pr-border);white-space:nowrap;}
.tx-tbl td{padding:11px 10px;border-bottom:1px solid var(--pr-border);font-size:14.5px;vertical-align:middle;}
.tx-tbl tbody tr:hover td{background:var(--pr-card-2);}
.tx-tbl tbody tr:last-child td{border-bottom:none;}
.tx-tbl th:last-child,.tx-tbl td:last-child{position:sticky;right:0;background:var(--pr-card);box-shadow:-6px 0 8px -6px rgba(0,0,0,.10);text-align:right;}
.tx-tbl tbody tr:hover td:last-child{background:var(--pr-card-2);}

.tx-nm{font-weight:700;line-height:1.3;}
.tx-sub{font-size:13px;color:var(--pr-text-sec);margin-top:1px;line-height:1.35;}
.tx-b{display:inline-block;padding:2.5px 7px;border-radius:5px;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;white-space:nowrap;}
.k-purchase{background:#dbeafe;color:#1e40af;} .k-rental{background:#fef3c7;color:#92400e;}
.p-paid{background:#dcfce7;color:#15803d;} .p-partial{background:#fef3c7;color:#92400e;}
.p-pending{background:#fee2e2;color:#b91c1c;} .p-free{background:#dbeafe;color:#1e40af;}
.p-cancelled,.p-refunded{background:#e5e7eb;color:#374151;} .p-no_invoice{background:#e0f2fe;color:#075985;}
.s-active{background:#dbeafe;color:#1e40af;} .s-return_requested{background:#fef3c7;color:#92400e;}
.s-returned{background:#dcfce7;color:#15803d;} .s-overdue{background:#fee2e2;color:#b91c1c;}
.s-purchased{background:#e0f2fe;color:#075985;} .s-damaged{background:#fee2e2;color:#b91c1c;}
.s-lost{background:#e5e7eb;color:#374151;}
.tx-amt{font-weight:800;white-space:nowrap;font-size:15px;}
.tx-due{font-size:13px;color:#b91c1c;font-weight:700;white-space:nowrap;margin-top:1px;}
.tx-ok{font-size:13px;color:#15803d;font-weight:600;white-space:nowrap;margin-top:1px;}
.tx-date{white-space:nowrap;font-size:13.5px;line-height:1.5;}
.tx-act{display:inline-flex;align-items:center;gap:5px;border-radius:7px;padding:6px 10px;font-size:13.5px;font-weight:700;text-decoration:none;border:none;cursor:pointer;font-family:inherit;white-space:nowrap;}
.tx-a-ret{background:#e0f2fe;color:#075985;} .tx-a-ret:hover{background:#bae6fd;}
.tx-a-pay{background:#dcfce7;color:#15803d;} .tx-a-pay:hover{background:#bbf7d0;}
.tx-done{font-size:13px;color:var(--pr-text-sec);font-weight:600;white-space:nowrap;}
/* V3.4.001 — Send Reminders (unpaid resource invoices) */
.tx-hd-r{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.tx-remind{display:inline-flex;align-items:center;gap:6px;background:var(--pr-card);color:var(--pr-text);border:1.5px solid var(--pr-border);border-radius:10px;padding:8px 14px;font-size:14.5px;font-weight:800;cursor:pointer;font-family:inherit;transition:.2s;}
.tx-remind:hover{border-color:var(--pr-accent);color:var(--pr-accent);transform:translateY(-1px);}
@media(max-width:640px){.tx-bar{padding:12px 14px 4px;}.tx-inp{width:140px;}.tx-scroll{padding:0 14px 14px;}}
.pr-wrap * { box-sizing: border-box; }

/* Header */
.pr-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; }
.pr-header h1 { font-size: 28px; font-weight: 900; color: var(--pr-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 10px; }
.pr-header p { font-size: 15.5px; color: var(--pr-text-sec); margin: 0; font-weight: 500; }

.pr-btn-primary { display: inline-flex; align-items: center; gap: 8px; background: var(--accent-grad); color: #fff; border: none; border-radius: 12px; padding: 11px 20px; font-size: 15.5px; font-weight: 800; cursor: pointer; text-decoration: none; box-shadow: 0 4px 14px rgba(17,17,17,0.25); transition: 0.2s; font-family: inherit; }
.pr-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(17,17,17,0.35); }

/* Alerts */
.pr-alert-ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.pr-alert-err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.pr-alert-info { background: #e0f2fe; border: 1px solid #bae6fd; color: #0369a1; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }

/* KPI Grid */
.pr-stats-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 14px; margin-bottom: 24px; }
@media(max-width: 1100px) { .pr-stats-grid { grid-template-columns: repeat(3, 1fr); } }
@media(max-width: 640px) { .pr-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; margin-bottom: 16px !important; } }

.pr-stat-card { background: var(--pr-card); border-radius: 18px; border: 1px solid var(--pr-border); padding: 16px 18px; box-shadow: 0 4px 14px rgba(0,0,0,0.02); transition: transform 0.2s; display: flex; align-items: center; gap: 12px; text-decoration: none; color: var(--pr-text); }
.pr-stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.06); }
.pr-stat-ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; flex: 0 0 auto; background: rgba(14, 165, 233,0.1); color: var(--pr-accent); }
.pr-stat-val { font-size: 24px; font-weight: 900; line-height: 1.1; }
.pr-stat-lbl { font-size: 12.5px; font-weight: 800; color: var(--pr-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px; }

/* Financial KPI Row */
.pr-money-row { display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px; margin-bottom: 24px; }
@media(max-width: 1100px) { .pr-money-row { grid-template-columns: repeat(3, 1fr); } }
@media(max-width: 640px) { .pr-money-row { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; margin-bottom: 16px !important; } }

.pr-money-card { background: var(--pr-card); border-radius: 16px; border: 1px solid var(--pr-border); padding: 14px 16px; }
.pr-money-l { font-size: 13px; font-weight: 800; color: var(--pr-text-sec); text-transform: uppercase; letter-spacing: 0.5px; }
.pr-money-v { font-size: 20px; font-weight: 900; color: var(--pr-text); margin-top: 3px; display: block; }

/* Split Cards */
.pr-split { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px; }
@media(max-width: 900px) { .pr-split { grid-template-columns: 1fr; } }

.pr-card { background: var(--pr-card); border-radius: 20px; border: 1px solid var(--pr-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 24px; }
.pr-card-hd { padding: 18px 22px; border-bottom: 1px solid var(--pr-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; background: var(--pr-card); }
.pr-card-title { font-size: 18px; font-weight: 900; color: var(--pr-text); margin: 0; display: flex; align-items: center; gap: 8px; }

.pr-scroll { overflow-x: auto; }
.pr-tbl { width: 100%; border-collapse: collapse; }
.pr-tbl th { font-size: 13px; font-weight: 800; color: var(--pr-text-sec); text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 18px; border-bottom: 1px solid var(--pr-border); text-align: left; background: var(--pr-card-2); }
.pr-tbl td { padding: 12px 18px; border-bottom: 1px solid var(--pr-border); font-size: 15px; color: var(--pr-text); vertical-align: middle; }

.pr-badge { border-radius: 20px; padding: 3px 10px; font-size: 13px; font-weight: 800; display: inline-block; }
.b-overdue { background: #fee2e2; color: #991b1b; }

.pr-res-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 18px; border-bottom: 1px solid var(--pr-border); }
.pr-res-row:last-child { border-bottom: none; }

/* Late fee form */
.pr-policy-grid { display: grid; grid-template-columns: repeat(4, 1fr) auto; gap: 14px; align-items: flex-end; padding: 20px; }
@media(max-width: 800px) { .pr-policy-grid { grid-template-columns: 1fr 1fr; } }
@media(max-width: 480px) { .pr-policy-grid { grid-template-columns: 1fr; } }

.pr-policy-grid label { display: block; font-size: 13px; font-weight: 800; color: var(--pr-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
.pr-policy-grid input, .pr-policy-grid select { width: 100%; padding: 10px 14px; border: 1.5px solid var(--pr-border); border-radius: 12px; font-size: 15px; font-family: inherit; outline: none; background: var(--pr-card-2); color: var(--pr-text); }

@media(max-width: 640px) {
  .pr-wrap { padding: 12px 12px 60px; }
  .pr-header { margin-bottom: 14px; gap: 8px; }
  .pr-header h1 { font-size: 24px; margin-bottom: 2px; }
  .pr-header p { font-size: 14px; }

  .pr-stat-card { padding: 10px 12px !important; }
  .pr-stat-ic { width: 34px !important; height: 34px !important; font-size: 18px !important; }
  .pr-stat-val { font-size: 19px !important; }
  .pr-stat-lbl { font-size: 11.5px !important; }

  .pr-money-card { padding: 10px 12px; }
  .pr-money-v { font-size: 17px; }
}
</style>

<div class="pr-wrap">
  <div class="pr-header">
    <div>
      <h1>School Resource Payments<?= help_button('admin.product-rentals') ?></h1>
      <p>Manage student payments for resources — rentals, sales, deposits and incidentals.</p>
    </div>
  </div>

  <?php foreach (['success'=>'ri-checkbox-circle-line','error'=>'ri-error-warning-line'] as $k=>$i): ?>
    <?php if (session()->getFlashdata($k)): ?>
      <div class="pr-alert-<?= $k==='success'?'ok':'err' ?>"><i class="<?= $i ?>"></i> <?= esc(session()->getFlashdata($k)) ?></div>
    <?php endif; ?>
  <?php endforeach; ?>

  <!-- Stats Grid -->
  <div class="pr-stats-grid">
    <?php foreach ([
      ['Currently issued', $stats['issued'],   'ri-hand-coin-line',        'admin/product-rentals/outstanding'],
      ['Reserved',         $stats['reserved'], 'ri-bookmark-line',         'admin/product-rentals/reservations'],
      ['Overdue',          $stats['overdue'],  'ri-alarm-warning-line',    'admin/product-rentals/outstanding'],
      ['Returned',         $stats['returned'], 'ri-check-double-line',     'admin/product-rentals/reports'],
      ['Damaged',          $stats['damaged'],  'ri-tools-line',            'admin/product-rentals/reports'],
      ['Lost',             $stats['lost'],     'ri-close-circle-line',     'admin/product-rentals/reports'],
    ] as [$l,$n,$ic,$rt]): ?>
      <a href="<?= base_url($rt) ?>" class="pr-stat-card">
        <div class="pr-stat-ic" style="color:<?= ($l==='Overdue' && $n>0)?'#dc2626':'var(--pr-accent)' ?>;background:<?= ($l==='Overdue' && $n>0)?'rgba(220,38,38,0.1)':'rgba(14, 165, 233,0.1)' ?>;">
          <i class="<?= $ic ?>"></i>
        </div>
        <div>
          <div class="pr-stat-val" style="color:<?= ($l==='Overdue' && $n>0)?'#dc2626':'var(--pr-text)' ?>;"><?= (int)$n ?></div>
          <div class="pr-stat-lbl"><?= $l ?></div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Revenue Summary Row -->
  <div class="pr-money-row">
    <?php foreach ([
      ['Rental Revenue', $stats['revenue']],
      ['Deposits Held',  $stats['deposits_held']],
      ['Deposits Refunded', $stats['deposits_back']],
      ['Late Fees',      $stats['late_fees']],
      ['Damage & Loss',  $stats['damage_charges']],
    ] as [$l,$v]): ?>
      <div class="pr-money-card">
        <span class="pr-money-l"><?= $l ?></span>
        <span class="pr-money-v">$<?= number_format((float)$v,2) ?></span>
      </div>
    <?php endforeach; ?>
  </div>

    

  <!-- V7.0.000 — Rental Affiliate Resource Rentals (status-aware) -->
  <?php
    $arPill = ['pending' => ['#e0f2fe', '#0369a1'], 'payment_pending' => ['#fef3c7', '#92400e'], 'partially_paid' => ['#fef3c7', '#92400e'],
               'paid' => ['#d1fae5', '#065f46'], 'active' => ['#e0f2fe', '#075985'], 'overdue' => ['#fee2e2', '#991b1b'],
               'return_requested' => ['#ffedd5', '#9a3412'], 'completed' => ['#d1fae5', '#065f46'], 'rejected' => ['#fee2e2', '#991b1b'],
               'cancelled' => ['#f1f5f9', '#475569'], 'expired' => ['#f1f5f9', '#475569']];
    $arActs = ['approve' => 'Approve', 'reject' => 'Reject', 'record_payment' => 'Record Payment', 'issue' => 'Issue', 'request_return' => 'Request Return', 'accept_return' => 'Accept Return'];
    $arOpen = array_filter($affRentals ?? [], fn($r) => !in_array($r['state'], ['completed', 'rejected', 'cancelled', 'expired'], true));
    $arUsd  = fn($v) => '$' . number_format((float) $v, 2);
  ?>
  <div class="pr-card">
    <div class="pr-card-hd">
      <h3 class="pr-card-title"><i class="ri-home-office-line" style="color:var(--pr-accent);"></i> Rental Affiliate Resource Rentals
        <span class="tx-done"><?= count($arOpen) ?> open · <?= count($affRentals ?? []) ?> total</span></h3>
      <span style="font-size:14px;color:var(--pr-text-sec);">Request → Approve → Pay → Issue → Return; actions match each rental's state</span>
    </div>
    <?php if (empty($affRentals)): ?>
      <div style="padding:18px 20px;color:var(--pr-text-sec);font-size:15.5px;font-weight:600;">No resource rentals from rental affiliates yet.</div>
    <?php else: ?>
    <div style="overflow-x:auto;">
      <table style="width:100%;border-collapse:collapse;min-width:1000px;">
        <thead><tr style="background:var(--pr-card-2);">
          <?php foreach (['Ref', 'Affiliate', 'Resource', 'Rental Dates', 'Fee', 'Paid', 'Balance', 'Status', 'Issue', 'Return', 'Actions'] as $h): ?><th style="font-size:12.5px;font-weight:800;color:var(--pr-text-sec);text-transform:uppercase;letter-spacing:.6px;padding:11px 14px;border-bottom:1px solid var(--pr-border);text-align:left;white-space:nowrap;"><?= $h ?></th><?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($affRentals as $r): [$pb, $pf] = $arPill[$r['state']] ?? $arPill['cancelled']; $u = base_url('admin/product-rentals/affiliate/' . (int) $r['id']); ?>
          <tr>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);"><a href="<?= $u ?>" style="font-weight:900;color:#0284c7;text-decoration:none;">#<?= (int) $r['id'] ?></a></td>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);font-weight:800;"><?= esc($r['affiliate_name']) ?></td>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);"><?= esc($r['product_name']) ?> <span style="color:var(--pr-text-sec);">× <?= (int) $r['quantity'] ?></span></td>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);white-space:nowrap;font-size:14.5px;"><?= date('m/d/Y', strtotime($r['requested_from'])) ?> – <?= date('m/d/Y', strtotime($r['requested_to'])) ?></td>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);font-weight:900;"><?= $arUsd($r['fee_total']) ?></td>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);color:#059669;font-weight:800;"><?= $arUsd($r['paid']) ?></td>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);font-weight:800;color:<?= $r['balance'] > 0.005 ? '#b45309' : '#059669' ?>;"><?= $arUsd($r['balance']) ?></td>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);"><span style="border-radius:20px;padding:4px 10px;font-size:13px;font-weight:800;white-space:nowrap;background:<?= $pb ?>;color:<?= $pf ?>;"><?= esc($r['label']) ?></span></td>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);font-size:14.5px;white-space:nowrap;"><?= $r['issue_date'] ? date('m/d/Y', strtotime($r['issue_date'])) : '—' ?></td>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);font-size:14.5px;white-space:nowrap;"><?= $r['returned_date'] ? date('m/d/Y', strtotime($r['returned_date'])) . ' · ' . str_replace('_', ' ', esc($r['return_condition'] ?: 'good')) : ($r['state'] === 'return_requested' ? 'requested' : '—') ?></td>
            <td style="padding:11px 14px;border-bottom:1px solid var(--pr-border);white-space:nowrap;">
              <a href="<?= $u ?>" style="display:inline-flex;align-items:center;gap:4px;padding:6px 10px;border-radius:8px;font-size:13.5px;font-weight:800;background:#e0f2fe;color:#0369a1;text-decoration:none;"><i class="ri-eye-line"></i> View</a>
              <?php foreach ($r['admin_actions'] as $a): ?><a href="<?= $u ?>#act" style="display:inline-flex;align-items:center;gap:4px;padding:6px 10px;border-radius:8px;font-size:13.5px;font-weight:800;background:#e0f2fe;color:#075985;text-decoration:none;margin-left:4px;"><?= $arActs[$a] ?? $a ?></a><?php endforeach; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- V5.3.002 — All Product Transactions -->
  <div class="pr-card">
    <div class="pr-card-hd">
      <h3 class="pr-card-title"><i class="ri-exchange-dollar-line" style="color:var(--pr-accent);"></i> All School Resource Transactions</h3>
      <?php $rmdN = count($remind['students'] ?? []); ?>
      <div class="tx-hd-r">
        <?php if ($rmdN > 0): ?>
          <?php /* V3.4.001 — same sender as admin/invoices, scoped to this chip's unpaid rows. */ ?>
          <button type="button" class="tx-remind" onclick="rmdOpen()" title="Email a payment reminder to every student who has not paid"><i class="ri-mail-send-line"></i> Send Reminders (<?= $rmdN ?>)</button>
        <?php endif; ?>
        <span class="tx-done"><?= count($txns) ?> shown<?= $txnFilter||$txnSearch ? ' · filtered' : '' ?></span>
      </div>
    </div>

    <div class="tx-bar">
      <div class="tx-chips">
        <?php
          $chips = ['' => 'All', 'purchase' => 'Purchases', 'rental' => 'Rentals',
                    'pending' => 'Pending', 'partial' => 'Partial', 'paid' => 'Paid',
                    'return_requested' => 'Return Requested', 'active' => 'Active',
                    'returned' => 'Returned', 'overdue' => 'Overdue',
                    'damaged' => 'Damaged', 'lost' => 'Lost'];
        ?>
        <?php foreach ($chips as $k => $lbl): $n = $txnCounts[$k ?: 'all'] ?? null; ?>
          <a class="tx-chip <?= $txnFilter === $k ? 'on' : '' ?>"
             href="<?= base_url('admin/product-rentals') . ($k ? '?f=' . $k : '') ?><?= $txnSearch ? ($k ? '&' : '?') . 'q=' . urlencode($txnSearch) : '' ?>">
            <?= esc($lbl) ?><?php if ($n !== null): ?> <span class="n"><?= (int) $n ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
      <form method="GET" class="tx-search">
        <?php if ($txnFilter): ?><input type="hidden" name="f" value="<?= esc($txnFilter) ?>"><?php endif; ?>
        <input class="tx-inp" type="text" name="q" value="<?= esc($txnSearch) ?>" placeholder="Student, code or product…">
        <button class="ds-btn ds-btn-light ds-btn-sm" type="submit"><i class="ri-search-line"></i></button>
      </form>
    </div>

    <?php if (empty($txns)): ?>
      <div class="pr-alert-info" style="margin:14px 20px 20px;"><i class="ri-information-line"></i> No school resource transactions<?= $txnFilter || $txnSearch ? ' match this filter' : ' yet' ?>.</div>
    <?php else: ?>
    <div class="tx-scroll">
      <table class="tx-tbl">
        <thead>
          <tr>
            <th>Student</th><th>School Resource</th><th>Type</th>
            <th>Amount</th><th>Payment</th><th>Status</th><th>Dates</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($txns as $t): $isRental = $t['kind'] === 'rental'; ?>
          <tr id="t<?= (int) $t['id'] ?>">
            <td>
              <div class="tx-nm"><?= esc($t['student_name'] ?: '—') ?></div>
              <div class="tx-sub"><?= esc($t['student_code'] ?: '—') ?></div>
            </td>
            <td>
              <div class="tx-nm"><?= esc($t['product_name'] ?: 'Product') ?><?php if ((int) $t['quantity'] > 1): ?> &times;<?= (int) $t['quantity'] ?><?php endif; ?></div>
              <div class="tx-sub"><?= esc($t['category'] ?: '—') ?></div>
            </td>
            <td>
              <span class="tx-b k-<?= esc($t['kind']) ?>"><?= esc($t['kind']) ?></span>
              <div class="tx-sub"><?= esc($t['source']) ?></div>
            </td>
            <td>
              <div class="tx-amt"><?= $t['payable'] > 0 ? '$' . number_format($t['payable'], 2) : '—' ?></div>
              <?php if ($t['remaining'] > 0): ?>
                <div class="tx-due"><?= '$' . number_format($t['remaining'], 2) ?> due</div>
              <?php elseif ($t['payable'] > 0): ?>
                <div class="tx-ok">paid in full</div>
              <?php endif; ?>
              <?php if ($isRental && (float) $t['deposit'] > 0): ?>
                <div class="tx-sub">+$<?= number_format((float) $t['deposit'], 2) ?> dep.</div>
              <?php endif; ?>
            </td>
            <td>
              <span class="tx-b p-<?= esc($t['pay_state']) ?>"><?= esc(str_replace('_', ' ', $t['pay_state'])) ?></span>
              <div class="tx-sub"><?= $t['method'] ? esc($t['method']) : '—' ?></div>
            </td>
            <td><span class="tx-b s-<?= esc($t['status']) ?>"><?= esc(str_replace('_', ' ', $t['status'])) ?></span></td>
            <td class="tx-date">
              <?= date('d M y', strtotime($t['issue_date'])) ?>
              <?php if ($isRental && !empty($t['expected_return_date'])): ?>
                <span class="tx-sub">&rarr; <?= date('d M y', strtotime($t['expected_return_date'])) ?></span>
              <?php endif; ?>
              <?php if (!empty($t['returned_date'])): ?>
                <div class="tx-sub">ret. <?= date('d M y', strtotime($t['returned_date'])) ?></div>
              <?php endif; ?>
              <div class="tx-sub"><?= esc($t['bill_id'] ?: '—') ?></div>
            </td>
            <td>
              <?php if ($isRental && in_array($t['status'], ['return_requested', 'active', 'overdue'], true)): ?>
                <a class="tx-act tx-a-ret" href="<?= base_url('admin/product-rentals/outstanding?focus=' . (int) $t['id']) ?>#a<?= (int) $t['id'] ?>">
                  <i class="ri-arrow-go-back-line"></i> <?= $t['status'] === 'return_requested' ? 'Accept' : 'Return' ?>
                </a>
              <?php elseif ($t['status'] === 'returned'): ?>
                <span class="tx-done"><i class="ri-checkbox-circle-line" style="color:#15803d;"></i> Done</span>
              <?php elseif (in_array($t['status'], ['damaged', 'lost'], true)): ?>
                <span class="tx-done"><?= ucfirst($t['status']) ?></span>
              <?php elseif (!$isRental && $t['remaining'] > 0 && !empty($t['order_id'])): ?>
                <a class="tx-act tx-a-pay" href="<?= base_url('admin/payments?order_id=' . (int) $t['order_id']) ?>">
                  <i class="ri-money-dollar-circle-line"></i> Record
                </a>
              <?php else: ?>
                <span class="tx-done">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>


  <?php /* V3.4.001 — shared reminder dialog (partials/remind_dialog). */ ?>
  <?= view('partials/remind_dialog', ['rmd' => [
      'students'    => $remind['students'] ?? [],
      'summary'     => $remind['summary'] ?? [],
      'action'      => base_url('admin/product-rentals/remind'),
      'hidden'      => ['f' => $remind['filter'] ?? ''],
      'scopePrefix' => 'Scope:',
      'scopeLabel'  => $remind['scopeLabel'] ?? 'All unpaid resource payments',
      'scopeNote'   => '(active students with an unpaid resource invoice)',
      'note'        => 'Each student gets an in-app notification and an email to the parent address on file listing the resource(s) and the amount due, with a <strong>Pay / View Fees</strong> link. Items already paid in full are not included.',
      'emailReady'  => $remind['emailReady'] ?? false,
      'lastSent'    => $remind['lastSent'] ?? null,
  ]]) ?>
</div>
<?= $this->endSection() ?>
