<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= $this->include("partials/finance_ui") ?>
<?php
  // V5.7.013 — Payments list redesigned (same style as Invoices / Students).
  // Kept: semester selector, search / method / date filters, 8 KPIs, refund,
  // invoice links, pager. Fixed: the refund form posted to a route without the
  // payment id; the semester selector fetched admin/payments/data (never existed);
  // the method filter only listed configured methods (no Zelle / Venmo).
  // Added: status filter (KPIs filter too), Student 360 links, row ⋮ menu.
  $semVal = $selectedSemesterId === null ? 'all' : (int) $selectedSemesterId;
  $curSt  = (string) ($filters['status'] ?? '');
  $curM   = (string) ($filters['method'] ?? '');
  $listUrl = function (array $over = []) use ($filters, $semVal) {
      $p = array_merge(['semester_id' => $semVal, 'search' => $filters['search'] ?? '', 'status' => $filters['status'] ?? '',
                        'method' => $filters['method'] ?? '', 'date' => $filters['date'] ?? ''], $over);
      $p = array_filter($p, fn ($v) => $v !== '' && $v !== null);
      return base_url('admin/payments') . ($p ? '?' . http_build_query($p) : '');
  };
  // every method nato_payments.method can hold; configured labels win
  $methodLabels = array_merge([
      'cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Bank Transfer', 'cheque' => 'Check', 'zelle' => 'Zelle',
      'venmo' => 'Venmo', 'upi' => 'UPI', 'stripe' => 'Stripe', 'razorpay' => 'Razorpay', 'paypal' => 'PayPal',
      'payu' => 'PayU', 'telr' => 'Telr', 'other' => 'Other',
  ], $methods ?? []);
  $gatewayMethods = ['stripe', 'razorpay', 'paypal', 'payu', 'telr'];   // refunded in the gateway, not here
  $statusLabels = ['completed' => 'Completed', 'pending_verification' => 'Awaiting verification', 'pending' => 'Pending',
                   'refunded' => 'Refunded', 'failed' => 'Failed', 'rejected' => 'Rejected'];
  $money = fn ($n) => (float) $n >= 1000000 ? '$' . round((float) $n / 1000000, 1) . 'M' : ((float) $n >= 10000 ? '$' . round((float) $n / 1000, 1) . 'K' : '$' . number_format((float) $n, 2));
  $total   = isset($pager) && $pager ? (int) $pager->getTotal() : count($payments);
  $perPage = isset($pager) && $pager ? max(1, (int) $pager->getPerPage()) : 20;
  $pageNo  = isset($pager) && $pager ? max(1, (int) $pager->getCurrentPage()) : 1;
  $from    = $total ? ($pageNo - 1) * $perPage + 1 : 0;
  $to      = min($pageNo * $perPage, $total);
?>
<style>
.pmx{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:16px 20px 70px;color:var(--text-primary);}
.pmx *{box-sizing:border-box;}
.pmx-hero{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);padding:14px 16px;margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;gap:10px 16px;flex-wrap:wrap;}
.pmx-title{font-size:22px;font-weight:900;margin:0;line-height:1.2;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.pmx-sub{font-size:14.5px;color:var(--text-secondary);margin:2px 0 0;}
.pmx-act{display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.pmx-btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);border-radius:10px;padding:8px 13px;font:inherit;font-size:14.5px;font-weight:800;cursor:pointer;text-decoration:none;white-space:nowrap;transition:border-color .14s,background .14s,color .14s;}
.pmx-btn:hover{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.pmx-btn i{font-size:16px;}
.pmx-btn-primary{background:var(--accent-grad);color:#fff;border-color:transparent;}
.pmx-btn-primary:hover{color:#fff;background:var(--accent-grad);box-shadow:0 4px 14px rgba(17,17,17,.22);}
.pmx-btn-warn{background:#d97706;color:#fff;border-color:#d97706;}
.pmx-btn-warn:hover{background:#b45309;color:#fff;border-color:#b45309;}
.pmx-btn .pmx-count{background:#fef3c7;color:#92400e;border-radius:999px;padding:0 7px;font-size:12.5px;}
.pmx-sem{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--border-default);border-radius:10px;padding:0 4px 0 10px;background:var(--card-surface);height:38px;}
.pmx-sem i{color:var(--text-secondary);}
.pmx-sem select{border:0;background:transparent;font:inherit;font-size:14.5px;font-weight:800;color:var(--text-primary);outline:0;max-width:230px;cursor:pointer;height:100%;}
.pmx-flash{border-radius:12px;padding:10px 14px;margin-bottom:12px;font-size:15px;display:flex;align-items:center;gap:8px;font-weight:600;}
/* KPIs */
.pmx-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:12px;}
@media(max-width:640px){.pmx-kpis{display:none;}}
.pmx-kpi{--t:#0369a1;--tb:#e0f2fe;display:flex;align-items:center;gap:10px;background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:10px 12px;box-shadow:var(--shadow-card);color:inherit;text-decoration:none;min-width:0;transition:transform .14s,border-color .14s;}
a.pmx-kpi:hover{border-color:var(--t);color:inherit;transform:translateY(-1px);}
.pmx-kpi.on{border-color:var(--t);box-shadow:0 0 0 2px var(--tb),var(--shadow-card);}
.pmx-kpi-ic{width:36px;height:36px;border-radius:10px;background:var(--tb);color:var(--t);display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 auto;}
.pmx-kpi-m{min-width:0;flex:1;}
.pmx-kpi-v{display:block;font-size:20px;font-weight:900;line-height:1.1;color:var(--t);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.pmx-kpi-l{display:block;font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;}
.pmx-kpi-s{display:block;font-size:12.5px;color:var(--text-secondary);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.k-blue{--t:#0369a1;--tb:#e0f2fe;} .k-royal{--t:#1d4ed8;--tb:#dbeafe;} .k-green{--t:#047857;--tb:#d1fae5;} .k-amber{--t:#b45309;--tb:#fef3c7;} .k-red{--t:#b91c1c;--tb:#fee2e2;} .k-cyan{--t:#0e7490;--tb:#cffafe;} .k-slate{--t:#475569;--tb:#f1f5f9;}
/* filters */
.pmx-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;}
.pmx-search{flex:1 1 240px;display:flex;align-items:center;gap:8px;background:var(--card-surface);border:1px solid var(--border-default);border-radius:11px;padding:0 10px 0 12px;height:42px;}
.pmx-search i{color:var(--text-secondary);font-size:17px;}
.pmx-search input{border:0;outline:0;background:transparent;font:inherit;font-size:15px;color:var(--text-primary);width:100%;min-width:0;}
.pmx-bar select,.pmx-bar input[type=date]{height:42px;border:1px solid var(--border-default);border-radius:11px;background:var(--card-surface);font:inherit;font-size:14.5px;font-weight:700;color:var(--text-primary);padding:0 10px;outline:0;min-width:0;}
.pmx-bar select:focus,.pmx-bar input:focus{border-color:var(--accent);}
.pmx-bar .pmx-btn{height:42px;}
/* list */
.pmx-card{container-type:inline-size;container-name:pmcard;background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);overflow:hidden;}
.pmx-head,.pmx-row{display:grid;grid-template-columns:104px minmax(110px,.8fr) minmax(170px,1.4fr) minmax(130px,1fr) minmax(110px,.9fr) 120px 74px;align-items:center;gap:10px;padding:10px 14px;}
.pmx-head{background:var(--bg-card-3,#f8fafc);border-bottom:1px solid var(--border-subtle);font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;}
.pmx-row{border-bottom:1px solid var(--border-subtle);transition:background .12s;}
.pmx-row:last-child{border-bottom:0;}
.pmx-row:hover{background:var(--hover-surface);}
.pmx-date b{display:block;font-size:14.5px;font-weight:800;white-space:nowrap;}
.pmx-date span{font-size:13px;color:var(--text-secondary);white-space:nowrap;}
.pmx-amt{font-size:17px;font-weight:900;white-space:nowrap;display:block;}
.pmx-amt.neg{color:#b45309;}
.pmx-amt.dim{color:var(--text-secondary);text-decoration:line-through;}
.pmx-mth{display:inline-block;margin-top:3px;font-size:12.5px;font-weight:800;color:var(--text-secondary);background:var(--bg-card-3,#f1f5f9);border:1px solid var(--border-subtle);border-radius:6px;padding:1px 7px;white-space:nowrap;}
.pmx-name{font-size:15.5px;font-weight:800;color:var(--text-primary);text-decoration:none;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.pmx-name:hover{color:var(--accent-text);}
.pmx-meta{font-size:13px;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.pmx-inv{font-size:14.5px;font-weight:900;color:var(--accent-text);text-decoration:none;white-space:nowrap;display:block;overflow:hidden;text-overflow:ellipsis;}
.pmx-ref{font-size:13.5px;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;}
.pmx-by{font-size:13px;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;margin-top:3px;}
.pmx-badge{border-radius:999px;padding:2px 9px;font-size:12.5px;font-weight:800;white-space:nowrap;display:inline-block;}
.s-completed{background:#d1fae5;color:#065f46;} .s-failed,.s-rejected{background:#fee2e2;color:#991b1b;} .s-refunded{background:#e0f2fe;color:#0369a1;} .s-pending,.s-pending_verification{background:#fef3c7;color:#92400e;}
.pmx-acts{display:flex;gap:5px;justify-content:flex-end;}
.pmx-ib{width:34px;height:34px;border-radius:9px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);display:inline-flex;align-items:center;justify-content:center;font-size:17px;cursor:pointer;text-decoration:none;padding:0;}
.pmx-ib:hover,.pmx-ib[aria-expanded="true"]{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.pmx-menu{display:none;position:fixed;z-index:1500;min-width:230px;background:var(--card-surface,#fff);border:1px solid var(--border-default);border-radius:13px;box-shadow:var(--shadow-card-lg,0 12px 34px rgba(0,0,0,.16));padding:5px;}
.pmx-menu.open{display:block;}
.pmx-menu a,.pmx-menu button{display:flex;align-items:center;gap:9px;width:100%;padding:9px 11px;border:0;background:none;font:inherit;font-size:14.5px;font-weight:700;color:var(--text-body);text-align:left;cursor:pointer;border-radius:8px;text-decoration:none;white-space:nowrap;}
.pmx-menu a:hover,.pmx-menu button:hover,.pmx-menu a:focus-visible,.pmx-menu button:focus-visible{background:var(--hover-surface);color:var(--accent-text);outline:0;}
.pmx-menu i{font-size:17px;}
.pmx-menu .warn{color:#b45309;} .pmx-menu .warn:hover{background:#fffbeb;color:#92400e;}
.pmx-menu .muted{display:flex;gap:9px;padding:9px 11px;color:var(--text-secondary);font-size:13.5px;font-weight:600;white-space:normal;}
.pmx-menu hr{margin:4px 6px;border:0;border-top:1px solid var(--border-subtle);}
.pmx-empty{padding:48px 20px;text-align:center;color:var(--text-secondary);}
.pmx-empty i{font-size:42px;display:block;margin-bottom:10px;opacity:.45;}
.pmx-empty h4{font-size:18px;font-weight:800;color:var(--text-primary);margin:0 0 6px;}
.pmx-pager{display:flex;align-items:center;justify-content:space-between;gap:10px 14px;flex-wrap:wrap;padding:12px 16px;border-top:1px solid var(--border-subtle);}
.pmx-pager-info{font-size:14.5px;color:var(--text-secondary);font-weight:600;}
.pmx-pager .pagination{display:flex;list-style:none;padding:0;margin:0;gap:5px;align-items:center;flex-wrap:wrap;}
.pmx-pager .pagination li{display:inline-flex;}
.pmx-pager .pagination li a,.pmx-pager .pagination li > span{display:inline-flex;align-items:center;justify-content:center;gap:3px;min-width:34px;height:34px;padding:0 10px;border-radius:10px;font-size:14.5px;font-weight:700;color:var(--text-body);background:var(--card-surface);border:1px solid var(--border-default);text-decoration:none;}
.pmx-pager .pagination li a:hover{border-color:var(--accent);color:var(--accent-text);}
.pmx-pager .pagination li.active > span{background:var(--accent-grad);color:#fff;border-color:transparent;}
.pmx-pager .pagination li.disabled > span{opacity:.45;}
@container pmcard (min-width: 861px) and (max-width: 1000px){
  .pmx-head,.pmx-row{grid-template-columns:100px minmax(105px,.8fr) minmax(160px,1.4fr) minmax(120px,1fr) 116px 74px;}
  .pmx-c-ref{display:none!important;}
}
@container pmcard (min-width: 861px){ .pmx-info{display:contents;} }
@container pmcard (max-width: 860px){
  .pmx-head{display:none;}
  .pmx-row{grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"amt acts" "who who" "info info";gap:6px 10px;padding:12px 14px;}
  .pmx-c-amt{grid-area:amt;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
  .pmx-c-amt .pmx-mth{margin-top:0;}
  .pmx-c-who{grid-area:who;}
  .pmx-acts{grid-area:acts;}
  .pmx-info{grid-area:info;display:flex;flex-wrap:wrap;gap:6px 18px;align-items:flex-start;}
  .pmx-info > div{display:flex;flex-direction:column;align-items:flex-start;min-width:0;max-width:100%;}
  .pmx-info > div::before{content:attr(data-l);font-size:11.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;}
}
@media(max-width:640px){
  .pmx{padding:12px 0 70px;}
  .pmx-hero{padding:12px;}
  .pmx-hero > div:first-child{flex:1 1 100%;}
  .pmx-act{width:100%;}
  .pmx-act .pmx-btn{flex:1;justify-content:center;}
  .pmx-act .pmx-sem{flex:1 1 100%;}
  .pmx-act .pmx-sem select{max-width:none;width:100%;}
  .pmx-title{font-size:20px;}
  .pmx-bar select,.pmx-bar input[type=date]{flex:1 1 calc(50% - 4px);}
  .pmx-search{flex:1 1 100%;}
  .pmx-bar .pmx-btn{flex:1;justify-content:center;}
  .pmx-pager{justify-content:center;}
  .pmx-pager-info{width:100%;text-align:center;}
}
/* refund dialog */
.pmr-ov{display:none;position:fixed;inset:0;background:rgba(12,13,16,.55);z-index:2000;align-items:center;justify-content:center;padding:18px;}
.pmr-ov.open{display:flex;}
.pmr{background:var(--card-surface,#fff);border-radius:18px;max-width:460px;width:100%;box-shadow:0 24px 70px rgba(0,0,0,.3);overflow:hidden;display:flex;flex-direction:column;max-height:92vh;}
.pmr-hd{padding:16px 20px 8px;display:flex;align-items:flex-start;gap:12px;}
.pmr-ic{width:42px;height:42px;border-radius:12px;background:#fef3c7;color:#b45309;display:flex;align-items:center;justify-content:center;font-size:21px;flex:0 0 auto;}
.pmr h3{margin:0;font-size:18.5px;font-weight:900;}
.pmr-hd p{margin:2px 0 0;font-size:14px;color:var(--text-secondary);}
.pmr-bd{padding:6px 20px 14px;overflow-y:auto;}
.pmr-bd label{display:block;font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin:0 0 6px;}
.pmr-bd textarea{width:100%;min-height:84px;border:1.5px solid var(--border-default);border-radius:10px;padding:10px 12px;font:inherit;font-size:15px;color:var(--text-primary);background:var(--card-surface);outline:0;resize:vertical;}
.pmr-bd textarea:focus{border-color:var(--accent);}
.pmr-note{background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;padding:9px 12px;font-size:14px;margin-top:10px;}
.pmr-ft{padding:12px 20px 16px;display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;border-top:1px solid var(--border-subtle);}
.pmr-ft .pmx-btn{min-width:110px;justify-content:center;}
@media(max-width:640px){.pmr-ft .pmx-btn{flex:1;}}
</style>

<div class="pmx">
  <section class="pmx-hero">
    <div>
      <h1 class="pmx-title">Payments<?= help_button('admin.payments') ?></h1>
      <p class="pmx-sub">Every payment received, refunded or awaiting verification<?= $selectedSemesterId === null ? ' · all semesters, including archived' : '' ?></p>
      <?php $archivedPaid = isset($dashboardPaid) ? round((float) $stats['collected'] - $dashboardPaid, 2) : 0; // V5.9.624
      if ($archivedPaid > 0): ?>
      <p class="pmx-sub">Total Collected $<?= number_format((float) $stats['collected'], 2) ?> = Dashboard Paid $<?= number_format($dashboardPaid, 2) ?> + archived semesters $<?= number_format($archivedPaid, 2) ?></p>
      <?php endif; ?>
    </div>
    <div class="pmx-act">
      <label class="pmx-sem" title="Semester"><i class="ri-calendar-2-line"></i>
        <select id="fcSemester" aria-label="Filter payments by semester">
          <option value="all" <?= $selectedSemesterId === null ? 'selected' : '' ?>>All Semesters</option>
          <?php foreach ($semesters as $sem): ?>
            <option value="<?= (int) $sem['id'] ?>" <?= $selectedSemesterId === (int) $sem['id'] ? 'selected' : '' ?>><?= esc($sem['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if ((int) $stats['pending_verification'] > 0): ?>
        <a href="<?= base_url('admin/payment-approvals') ?>" class="pmx-btn" title="Payments waiting for your approval"><i class="ri-secure-payment-line"></i> Approvals <span class="pmx-count"><?= (int) $stats['pending_verification'] ?></span></a>
      <?php endif; ?>
      <a href="<?= base_url('admin/payments/gateways') ?>" class="pmx-btn"><i class="ri-bank-card-line"></i> Payment Gateways</a>
    </div>
  </section>

  <?php foreach (['success' => ['#d1fae5', '#065f46', 'ri-checkbox-circle-line'], 'error' => ['#fee2e2', '#b91c1c', 'ri-error-warning-line']] as $k => $st): if (session()->getFlashdata($k)): ?>
    <div class="pmx-flash" style="background:<?= $st[0] ?>;color:<?= $st[1] ?>;"><i class="<?= $st[2] ?>"></i><?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <?php
    // [tone, icon, value, label, sub, link-overrides or null]
    $kpis = [
      ['k-green', 'ri-wallet-3-line',        $money($stats['collected']),                         'Total Collected',      '$' . number_format((float) $stats['month_collected'], 2) . ' this month', null],
      ['k-blue',  'ri-exchange-dollar-line', number_format((int) $stats['transactions']),         'Transactions',         'completed payments',      ['status' => 'completed', 'method' => '']],
      ['k-amber', 'ri-secure-payment-line',  number_format((int) $stats['pending_verification']), 'Awaiting Verification','tap to review',           ['status' => 'pending_verification', 'method' => '']],
      ['k-cyan',  'ri-refund-2-line',        $money($stats['refunded']),                          'Refunded',             (int) $stats['refunds'] . ' refund' . ((int) $stats['refunds'] === 1 ? '' : 's'), ['status' => 'refunded', 'method' => '']],
      ['k-red',   'ri-error-warning-line',   number_format((int) $stats['failed']),               'Failed Payments',      'unsuccessful attempts',   ['status' => 'failed', 'method' => '']],
      ['k-royal', 'ri-bar-chart-2-line',     $money($stats['avg_payment']),                       'Average Payment',      'per transaction',         null],
      ['k-green', 'ri-cash-line',            number_format((int) $stats['cash_count']),           'Cash Payments',        'collected in person',     ['method' => 'cash', 'status' => 'completed']],
      ['k-slate', 'ri-bank-card-line',       number_format((int) $stats['online_count']),         'Online Payments',      'via gateway',             null],
    ];
  ?>
  <div class="pmx-kpis" id="fcKpis">
    <?php foreach ($kpis as [$tone, $ic, $val, $lbl, $sub, $link]):
        $inner = '<span class="pmx-kpi-ic"><i class="' . $ic . '"></i></span><span class="pmx-kpi-m"><span class="pmx-kpi-v" title="' . esc($val, 'attr') . '">' . esc($val) . '</span><span class="pmx-kpi-l">' . esc($lbl) . '</span><span class="pmx-kpi-s">' . esc($sub) . '</span></span>';
        $on = $link && ($link['status'] ?? '') === $curSt && ($link['method'] ?? '') === $curM; ?>
      <?php if ($link === null): ?>
        <div class="pmx-kpi <?= $tone ?>"><?= $inner ?></div>
      <?php else: ?>
        <a class="pmx-kpi <?= $tone ?> <?= $on ? 'on' : '' ?>" href="<?= $listUrl($link) ?>" title="Show <?= esc(strtolower($lbl), 'attr') ?>"><?= $inner ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>

  <form method="get" class="pmx-bar" action="<?= base_url('admin/payments') ?>">
    <input type="hidden" name="semester_id" id="fcSemesterHidden" value="<?= esc((string) $semVal, 'attr') ?>">
    <label class="pmx-search"><i class="ri-search-line"></i>
      <input type="search" name="search" value="<?= esc($filters['search'] ?? '', 'attr') ?>" placeholder="Search reference, invoice # or student" aria-label="Search payments">
    </label>
    <select name="status" aria-label="Filter by payment status">
      <option value="">All statuses</option>
      <?php foreach ($statusLabels as $sk => $sl): ?>
        <option value="<?= $sk ?>" <?= $curSt === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="method" aria-label="Filter by payment method">
      <option value="">All methods</option>
      <?php foreach ($methodLabels as $mk => $ml): ?>
        <option value="<?= esc($mk, 'attr') ?>" <?= $curM === $mk ? 'selected' : '' ?>><?= esc($ml) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="date" value="<?= esc($filters['date'] ?? $filters['date_from'] ?? '', 'attr') ?>" aria-label="Filter by payment date">
    <button type="submit" class="pmx-btn pmx-btn-primary"><i class="ri-filter-3-line"></i> Filter</button>
    <a href="<?= base_url('admin/payments') ?>?semester_id=<?= esc((string) $semVal, 'url') ?>" class="pmx-btn">Clear</a>
  </form>

  <div class="pmx-card" id="fcTable">
    <?php if (empty($payments)): ?>
      <div class="pmx-empty">
        <i class="ri-wallet-3-line"></i>
        <?php $filtered = ($filters['search'] ?? '') !== '' || $curSt !== '' || $curM !== '' || !empty($filters['date']); ?>
        <h4><?= $filtered ? 'No payments match these filters' : 'No payments recorded yet' ?></h4>
        <p style="margin:0 0 14px;"><?= $filtered ? 'Try another search, status or method.' : 'Record a payment from an invoice — it will appear here.' ?></p>
        <a href="<?= $filtered ? base_url('admin/payments') . '?semester_id=' . $semVal : base_url('admin/invoices?status=outstanding') ?>" class="pmx-btn"><?= $filtered ? '<i class="ri-refresh-line"></i> Clear filters' : '<i class="ri-file-list-3-line"></i> Outstanding invoices' ?></a>
      </div>
    <?php else: ?>
      <div class="pmx-head">
        <span>Date</span><span>Amount</span><span>Student</span><span>Invoice</span><span class="pmx-c-ref">Reference</span><span>Status</span><span></span>
      </div>
      <?php foreach ($payments as $p):
          $pid   = (int) $p['id'];
          $st    = (string) $p['status'];
          $amt   = abs((float) $p['amount']);
          $mLbl  = $methodLabels[$p['method']] ?? ucwords(str_replace('_', ' ', (string) $p['method']));
          $ts    = strtotime($p['paid_at'] ?? '') ?: null;
          $meta  = student_meta($p['student_dob'] ?? null, $p['student_grade'] ?? null);
          $canRefund = $st === 'completed' && !in_array($p['method'], $gatewayMethods, true) && !empty($p['order_id']);
          $amtCls = $st === 'refunded' ? 'neg' : (in_array($st, ['failed', 'rejected'], true) ? 'dim' : '');
      ?>
        <div class="pmx-row">
          <div class="pmx-date pmx-c-date">
            <b><?= $ts ? date('M j, Y', $ts) : '—' ?></b>
            <span><?= $ts ? date('g:i A', $ts) : '' ?></span>
          </div>
          <div class="pmx-c-amt">
            <span class="pmx-amt <?= $amtCls ?>"><?= $st === 'refunded' ? '−' : '' ?>$<?= number_format($amt, 2) ?></span>
            <span class="pmx-mth"><?= esc($mLbl) ?></span>
          </div>
          <div class="pmx-c-who" style="min-width:0;">
            <?php if (!empty($p['student_id'])): ?>
              <a class="pmx-name" href="<?= base_url('admin/students/view/' . (int) $p['student_id']) ?>"><?= esc($p['student_name'] ?? 'Student') ?></a>
            <?php else: ?><span class="pmx-name"><?= esc($p['student_name'] ?? '—') ?></span><?php endif; ?>
            <?php if ($meta !== ''): ?><div class="pmx-meta"><?= esc($meta) ?></div><?php endif; ?>
          </div>
          <div class="pmx-info">
            <div data-l="Invoice" style="min-width:0;">
              <?php if (!empty($p['order_id'])): ?>
                <a class="pmx-inv" href="<?= base_url('admin/invoices/view/' . (int) $p['order_id']) ?>"><?= esc($p['bill_id'] ?: ('#' . $p['order_id'])) ?></a>
                <?php if (!empty($p['invoice_type'])): ?><span class="pmx-ref"><?= esc(ucwords(str_replace('_', ' ', $p['invoice_type']))) ?></span><?php endif; ?>
              <?php else: ?><span class="pmx-ref">—</span><?php endif; ?>
            </div>
            <div class="pmx-c-ref" data-l="Reference" style="min-width:0;">
              <span class="pmx-ref" title="<?= esc($p['transaction_ref'] ?? '', 'attr') ?>"><?= esc($p['transaction_ref'] ?: '—') ?></span>
            </div>
            <div data-l="Status">
              <span class="pmx-badge s-<?= esc($st, 'attr') ?>"><?= esc($statusLabels[$st] ?? ucfirst($st)) ?></span>
              <?php $by = trim((string) ($p['recorded_by_name'] ?? ''));
                    if ($by === '' && in_array($p['method'], $gatewayMethods, true)) $by = 'online checkout';
                    elseif ($by === '' && $st === 'pending_verification') $by = 'family (self-pay)'; ?>
              <?php if ($by !== ''): ?><span class="pmx-by">by <?= esc($by) ?></span><?php endif; ?>
            </div>
          </div>
          <div class="pmx-acts">
            <?php if (!empty($p['order_id'])): ?>
              <a class="pmx-ib" href="<?= base_url('admin/invoices/view/' . (int) $p['order_id']) ?>" title="View invoice" aria-label="View invoice <?= esc($p['bill_id'] ?? '', 'attr') ?>"><i class="ri-eye-line"></i></a>
            <?php endif; ?>
            <button type="button" class="pmx-ib pmx-more" aria-haspopup="true" aria-expanded="false" aria-label="More actions for this payment" title="Refund &amp; more" onclick="pmMenu(event, <?= $pid ?>)"><i class="ri-more-2-fill"></i></button>
            <div class="pmx-menu" id="pmMenu<?= $pid ?>" role="menu">
              <?php if (!empty($p['order_id'])): ?><a role="menuitem" href="<?= base_url('admin/invoices/view/' . (int) $p['order_id']) ?>"><i class="ri-file-text-line"></i> View invoice</a><?php endif; ?>
              <?php if (!empty($p['student_id'])): ?><a role="menuitem" href="<?= base_url('admin/students/view/' . (int) $p['student_id']) ?>#svPay"><i class="ri-user-3-line"></i> Student 360 · payments</a><?php endif; ?>
              <?php if ($st === 'pending_verification'): ?>
                <a role="menuitem" href="<?= base_url('admin/payment-approvals') ?>"><i class="ri-secure-payment-line"></i> Review in Payment Approvals</a>
              <?php endif; ?>
              <?php if ($canRefund): ?>
                <hr>
                <button type="button" role="menuitem" class="warn" data-ref='<?= esc(json_encode(['id' => $pid, 'amt' => $amt, 'name' => $p['student_name'] ?? '', 'bill' => $p['bill_id'] ?? '', 'method' => $mLbl]), 'attr') ?>' onclick="pmCloseMenus();pmRefundOpen(this)"><i class="ri-refund-2-line"></i> Refund payment</button>
              <?php elseif ($st === 'completed' && in_array($p['method'], $gatewayMethods, true)): ?>
                <hr><span class="muted"><i class="ri-information-line"></i> Online payment — refund it in the <?= esc($mLbl) ?> dashboard.</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <div class="pmx-pager">
        <div class="pmx-pager-info">Showing <?= number_format($from) ?>–<?= number_format($to) ?> of <?= number_format($total) ?> payment<?= $total === 1 ? '' : 's' ?></div>
        <?php if (!empty($pager) && $total > $perPage): ?><?= $pager->links('default', 'np_full') ?><?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Refund -->
<div class="pmr-ov" id="refundModal" role="dialog" aria-modal="true" aria-labelledby="pmrTitle">
  <form class="pmr" id="pmrForm" method="post" action="">
    <?= csrf_field() ?>
    <div class="pmr-hd">
      <span class="pmr-ic"><i class="ri-refund-2-line"></i></span>
      <div style="min-width:0;"><h3 id="pmrTitle">Refund payment</h3><p id="refundSubtext"></p></div>
    </div>
    <div class="pmr-bd">
      <label for="pmrReason">Refund reason</label>
      <textarea id="pmrReason" name="reason" placeholder="Why is this payment being refunded?" required></textarea>
      <div class="pmr-note"><i class="ri-information-line"></i> The payment is marked refunded and its amount comes off the invoice, which shows a balance again. Return the money to the family yourself (cash, check, transfer).</div>
    </div>
    <div class="pmr-ft">
      <button type="button" class="pmx-btn" onclick="closeRefundModal()">Cancel</button>
      <button type="submit" class="pmx-btn pmx-btn-warn"><i class="ri-refund-2-line"></i> Confirm refund</button>
    </div>
  </form>
</div>

<script>
/* semester change reloads through the filter form (search / status / method / date kept) */
(function () {
  var sel = document.getElementById('fcSemester'); if (!sel) return;
  sel.addEventListener('change', function () {
    var hidden = document.getElementById('fcSemesterHidden'); hidden.value = sel.value;
    document.getElementById('fcKpis').style.opacity = '.45'; document.getElementById('fcTable').style.opacity = '.45';
    hidden.form.submit();
  });
})();

/* row ⋮ menu — fixed-positioned, follows its button on scroll */
var pmOpenBtn = null;
function pmCloseMenus(){ pmOpenBtn = null; document.querySelectorAll('.pmx-menu.open').forEach(function(m){ m.classList.remove('open'); }); document.querySelectorAll('.pmx-more[aria-expanded="true"]').forEach(function(b){ b.setAttribute('aria-expanded','false'); }); }
function pmPlace(btn, m){
  var r = btn.getBoundingClientRect(), w = m.offsetWidth, h = m.offsetHeight;
  if (r.bottom < 0 || r.top > innerHeight) { pmCloseMenus(); return; }
  var left = Math.max(8, Math.min(r.right - w, innerWidth - w - 8));
  var top = r.bottom + 6; if (top + h > innerHeight - 8) top = Math.max(8, r.top - h - 6);
  m.style.left = left + 'px'; m.style.top = top + 'px';
}
function pmMenu(e, id){
  e.stopPropagation();
  var btn = e.currentTarget, m = document.getElementById('pmMenu' + id), was = m.classList.contains('open');
  pmCloseMenus(); if (was) return;
  m.classList.add('open'); btn.setAttribute('aria-expanded','true'); pmOpenBtn = btn; pmPlace(btn, m);
  var first = m.querySelector('a,button'); if (first) first.focus({preventScroll:true});
}
document.addEventListener('click', function(e){ if (!e.target.closest('.pmx-menu')) pmCloseMenus(); });
document.addEventListener('keydown', function(e){
  if (e.key === 'Escape' && document.getElementById('refundModal').classList.contains('open')) { closeRefundModal(); return; }
  var m = document.querySelector('.pmx-menu.open'); if (!m) return;
  if (e.key === 'Escape') { var b = pmOpenBtn; pmCloseMenus(); if (b) b.focus(); }
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var it = Array.prototype.slice.call(m.querySelectorAll('a,button')), i = it.indexOf(document.activeElement); it[(i + (e.key === 'ArrowDown' ? 1 : -1) + it.length) % it.length].focus(); }
});
function pmFollow(){ var m = document.querySelector('.pmx-menu.open'); if (m && pmOpenBtn) pmPlace(pmOpenBtn, m); }
window.addEventListener('scroll', pmFollow, true); window.addEventListener('resize', pmFollow);

/* Refund — posts to admin/payments/refund/{id} (the old form left the id out) */
function pmRefundOpen(btn){
  var d = JSON.parse(btn.getAttribute('data-ref'));
  document.getElementById('pmrForm').action = '<?= base_url('admin/payments/refund') ?>/' + d.id;
  document.getElementById('refundSubtext').textContent = 'Refunding $' + Number(d.amt).toFixed(2) + ' (' + d.method + ')' + (d.bill ? ' on ' + d.bill : '') + ' for ' + (d.name || 'the student');
  document.getElementById('pmrReason').value = '';
  document.getElementById('refundModal').classList.add('open');
  setTimeout(function(){ document.getElementById('pmrReason').focus(); }, 30);
}
function closeRefundModal(){ document.getElementById('refundModal').classList.remove('open'); }
document.getElementById('refundModal').addEventListener('click', function(e){ if (e.target === this) closeRefundModal(); });
</script>
<?= $this->endSection() ?>
