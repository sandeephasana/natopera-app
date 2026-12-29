<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
  /* ── School Dashboard style Resource Insights (read-only over controller data) ── */
  $money  = fn ($n) => '$' . number_format((float) $n, 2);
  $money0 = fn ($n) => '$' . number_format((float) $n, 0);
  $short  = static function ($n) {
      $n = (float) $n;
      return $n >= 1000000
          ? '$' . round($n / 1000000, 1) . 'M'
          : ($n >= 10000 ? '$' . round($n / 1000, 1) . 'K' : '$' . number_format($n, floor($n) == $n ? 0 : 2));
  };

  $prev         = (float) ($aStats['purchase_rev'] ?? 0);
  $rrev         = (float) ($aStats['rental_rev'] ?? 0);
  $collectedMix = $prev + $rrev;

  $invBilled  = (float) ($invTotals['billed'] ?? 0);
  $invPaid    = min($invBilled, (float) ($invTotals['collected'] ?? 0));
  $invDue     = (float) ($invTotals['outstanding'] ?? 0);
  $invPurDue  = (float) ($invTotals['outstanding_purchase'] ?? 0);
  $invRenDue  = (float) ($invTotals['outstanding_rental'] ?? 0);
  $invPurOpen = (int) ($invTotals['open_purchase'] ?? 0);
  $invRenOpen = (int) ($invTotals['open_rental'] ?? 0);
  $invOpenAll = (int) ($invTotals['open_invoices'] ?? 0);
  $invVerify  = (int) ($invTotals['awaiting_verification'] ?? 0);
  $invCount   = (int) ($invTotals['invoices'] ?? 0);
  $paidPct    = $invBilled > 0 ? round($invPaid / $invBilled * 100) : 0;
  $purDuePct  = $invBilled > 0 ? min(100 - $paidPct, round($invPurDue / $invBilled * 100)) : 0;
  $renDuePct  = $invBilled > 0 ? min(100 - $paidPct - $purDuePct, round($invRenDue / $invBilled * 100)) : 0;

  $dateFrom = $dateFrom ?? '';
  $dateTo   = $dateTo ?? '';
  $hasDate  = ($dateFrom !== '' || $dateTo !== '');
  $duesTab  = $duesTab ?? 'all';
  $openDues = $openDues ?? [];
  $dashRes  = $dashRes ?? [];

  // Rental lifecycle
  $life = ['active' => 0, 'overdue' => 0, 'return_requested' => 0, 'returned' => 0, 'damaged' => 0, 'lost' => 0];
  foreach ($ledger as $l) {
      if ($l['kind'] === 'rental' && isset($life[$l['disp_status']])) {
          $life[$l['disp_status']]++;
      }
  }
  $lifeTotal = array_sum($life);
  $onLoan    = (!$hasDate && isset($dashRes['pending_returns']))
      ? (int) $dashRes['pending_returns']
      : ($life['active'] + $life['overdue'] + $life['return_requested']);
  $odCount   = count($overdue);
  $onTimePct = $onLoan > 0 ? max(0, round(($onLoan - $odCount) / $onLoan * 100)) : 100;

  // Overdue ageing
  $aging = ['1–7 days' => 0, '8–30 days' => 0, '31+ days' => 0];
  foreach ($overdue as $o) {
      $d = (int) $o['days_late'];
      $aging[$d <= 7 ? '1–7 days' : ($d <= 30 ? '8–30 days' : '31+ days')]++;
  }
  $agingMax = max(1, max($aging));

  // Monthly issuing bars
  $months = [];
  if ($hasDate) {
      $startMo = $dateFrom ? date('Y-m-01', strtotime($dateFrom)) : date('Y-m-01', strtotime('-5 months', strtotime($dateTo)));
      $endMo   = $dateTo ? date('Y-m-01', strtotime($dateTo)) : date('Y-m-01');
      $cur     = $startMo;
      $guard   = 0;
      while ($cur <= $endMo && $guard < 12) {
          $months[substr($cur, 0, 7)] = ['purchase' => 0, 'rental' => 0, 'amt' => 0.0];
          $cur = date('Y-m-01', strtotime('+1 month', strtotime($cur)));
          $guard++;
      }
  } else {
      for ($i = 5; $i >= 0; $i--) {
          $k = date('Y-m', strtotime("first day of -$i month"));
          $months[$k] = ['purchase' => 0, 'rental' => 0, 'amt' => 0.0];
      }
  }
  if (!$months) {
      $months[date('Y-m')] = ['purchase' => 0, 'rental' => 0, 'amt' => 0.0];
  }
  foreach ($ledger as $l) {
      $k = substr((string) $l['issue_date'], 0, 7);
      if (isset($months[$k])) {
          $months[$k][$l['kind'] === 'rental' ? 'rental' : 'purchase']++;
          $months[$k]['amt'] += (float) $l['amount'];
      }
  }
  $mMax  = max(1, max(array_map(fn ($m) => $m['purchase'] + $m['rental'], $months)));
  $mStep = max(1, (int) ceil($mMax / 4));
  $mTop  = $mStep * 4;
  $m6    = array_sum(array_map(fn ($m) => $m['purchase'] + $m['rental'], $months));
  $mSpan = count($months);

  // Billed per resource & categories
  $ranked = $rollup;
  usort($ranked, fn ($a, $b) => (float) $b['revenue'] <=> (float) $a['revenue']);
  $top    = array_slice(array_filter($ranked, fn ($r) => (float) $r['revenue'] > 0), 0, 8);
  $topMax = max(1, (float) ($top[0]['revenue'] ?? 1));
  $billed = array_sum(array_map(fn ($r) => (float) $r['revenue'], $rollup));
  $cats   = [];
  foreach ($rollup as $r) {
      $c = $r['category'] ?: 'Uncategorised';
      $cats[$c] = ($cats[$c] ?? 0) + (float) $r['revenue'];
  }
  arsort($cats);

  $flagged     = array_values(array_filter($rollup, fn ($r) => $r['kind'] !== 'purchase' && (int) $r['out_now'] > (int) $r['quantity']));
  $ledgerShown = array_slice($ledger, 0, 300);
  $initials    = fn ($n) => strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string) $n)) ?: [], 0, 2))));

  // Donut geometry (collected sales vs rentals)
  $R = 50; $C = 2 * M_PI * $R;
  $gap  = $collectedMix > 0 && $prev > 0 && $rrev > 0 ? 3 : 0;
  $pLen = $collectedMix > 0 ? max(0, $prev / $collectedMix * $C - $gap) : 0;
  $rLen = $collectedMix > 0 ? max(0, $rrev / $collectedMix * $C - $gap) : 0;

  $pToday = date('Y-m-d');
  $pMonth = date('Y-m-01');
  $p30    = date('Y-m-d', strtotime('-29 days'));
  $p3m    = date('Y-m-01', strtotime('-2 months'));
  $p6m    = date('Y-m-01', strtotime('-5 months'));
  $duesQ  = $duesTab !== 'all' ? '&dues=' . urlencode($duesTab) : '';
  $presets = [
      ['All Time',      '',      ''],
      ['This Month',    $pMonth, $pToday],
      ['Last 30 Days',  $p30,    $pToday],
      ['Last 3 Months', $p3m,    $pToday],
      ['Last 6 Months', $p6m,    $pToday],
  ];
  $school = session()->get('tenant_name') ?: 'School Resources';
?>
<style>
/* ══ School Resource Reports — V5.9.604 redesign (Iris glass, logo blue) ══
   View only: same controller data, ids and scripts as before. */
.rx {
  --c-pur:#0ea5e9; --c-ren:#0369a1; --c-bar:#0284c7;
  --ok:#059669; --warn:#d97706; --bad:#e11d48; --info:#0284c7; --mute:#64748b;
  --ix-1:#0284c7; --ix-2:#0ea5e9; --ix-3:#3db1ff;
  --ix-grad: linear-gradient(135deg, #0284c7 0%, #0ea5e9 55%, #3db1ff 100%);
  --ix-card: rgba(255,255,255,.8); --ix-line: rgba(14,165,233,.14); --ix-soft: rgba(14,165,233,.07);
  --ix-shadow: 0 1px 0 rgba(255,255,255,.9) inset, 0 18px 40px -28px rgba(7,89,133,.35);
  font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;
  min-height:100vh; padding:20px 26px 64px; color:var(--text-primary);
  background:
    radial-gradient(700px 420px at 92% -6%, rgba(61,177,255,.16), transparent 70%),
    radial-gradient(640px 420px at 6% 2%, rgba(14,165,233,.10), transparent 70%),
    linear-gradient(180deg, #f2f8ff 0, #f0f6fc 520px, #f5f7fa 1200px);
}
html[data-bs-theme="dark"] .rx {
  --ix-card: rgba(13,23,38,.74); --ix-line: rgba(56,189,248,.2); --ix-soft: rgba(56,189,248,.1);
  --ix-shadow: 0 0 0 1px rgba(56,189,248,.06) inset, 0 20px 44px -26px rgba(0,0,0,.9), 0 0 32px -18px rgba(14,165,233,.45);
  --c-ren:#38bdf8; --c-bar:#38bdf8;
  background:
    radial-gradient(700px 420px at 92% -6%, rgba(61,177,255,.22), transparent 70%),
    radial-gradient(640px 420px at 4% 4%, rgba(34,211,238,.12), transparent 70%),
    #07111f;
}
.rx *, .rx *::before, .rx *::after { box-sizing:border-box; }
.rx a { text-decoration:none; }
.rx-wrap { max-width:1640px; margin:0 auto; }

/* shared glass surface */
.rx-head, .rx-kpi, .rx .cc-card {
  background:var(--ix-card); border:1px solid var(--ix-line); box-shadow:var(--ix-shadow);
  -webkit-backdrop-filter:blur(16px) saturate(150%); backdrop-filter:blur(16px) saturate(150%);
}

/* tone chips for card icons */
.t-blue   { background:rgba(14,165,233,.12); color:#0284c7; }
.t-navy   { background:rgba(3,105,161,.12);  color:#0369a1; }
.t-green  { background:rgba(16,185,129,.13); color:#059669; }
.t-amber  { background:rgba(245,158,11,.14); color:#d97706; }
.t-red    { background:rgba(244,63,94,.12);  color:#e11d48; }
.t-slate  { background:rgba(100,116,139,.13); color:#475569; }
html[data-bs-theme="dark"] .t-blue  { background:rgba(56,189,248,.16); color:#7dd3fc; }
html[data-bs-theme="dark"] .t-navy  { background:rgba(56,189,248,.12); color:#bae6fd; }
html[data-bs-theme="dark"] .t-green { background:rgba(52,211,153,.16); color:#6ee7b7; }
html[data-bs-theme="dark"] .t-amber { background:rgba(251,191,36,.16); color:#fcd34d; }
html[data-bs-theme="dark"] .t-red   { background:rgba(251,113,133,.16); color:#fda4af; }
html[data-bs-theme="dark"] .t-slate { background:rgba(148,163,184,.16); color:#cbd5e1; }

/* ── header ── */
.rx-head { border-radius:26px; padding:20px 24px 16px; margin-bottom:18px; position:relative; overflow:hidden;
  background: radial-gradient(520px 260px at 85% 0, rgba(61,177,255,.16), transparent 70%), var(--ix-card); }
html[data-bs-theme="dark"] .rx-head { background: radial-gradient(520px 260px at 85% 0, rgba(61,177,255,.24), transparent 70%), var(--ix-card); }
.rx-head-top { display:flex; align-items:center; justify-content:space-between; gap:16px 24px; flex-wrap:wrap; }
.rx-brand { display:flex; align-items:center; gap:16px; min-width:0; }
.rx-brand-ic { width:56px; height:56px; border-radius:18px; flex:0 0 auto; display:grid; place-items:center; font-size:27px; color:#fff;
  background:var(--ix-grad); box-shadow:0 12px 24px -12px rgba(2,132,199,.7); }
.rx-meta { font-size:13.5px; font-weight:700; color:var(--text-secondary); display:flex; gap:7px; flex-wrap:wrap; align-items:center; }
.rx-meta i { color:var(--ix-2); }
.rx-meta a { color:var(--ix-1); font-weight:800; }
html[data-bs-theme="dark"] .rx-meta a { color:#7dd3fc; }
.rx-title { font-size:32px; font-weight:800; letter-spacing:-.5px; line-height:1.1; margin:2px 0 0; }
.rx-title span { background:var(--ix-grad); -webkit-background-clip:text; background-clip:text; color:transparent; }
html[data-bs-theme="dark"] .rx-title span { background:linear-gradient(135deg,#67e8f9,#38bdf8 60%,#bae6fd); -webkit-background-clip:text; background-clip:text; }
.rx-lede { font-size:15.5px; color:var(--text-secondary); font-weight:600; margin-top:4px; }
.rx-acts { display:flex; gap:9px; flex-wrap:wrap; }
.rx-btn { display:inline-flex; align-items:center; gap:8px; height:42px; padding:0 16px 0 8px; border-radius:999px; white-space:nowrap;
  font-family:inherit; font-size:14.5px; font-weight:700; cursor:pointer; color:var(--text-primary);
  background:rgba(255,255,255,.85); border:1px solid var(--ix-line); box-shadow:0 6px 16px -12px rgba(7,89,133,.5); transition:transform .15s, box-shadow .15s, color .15s; }
html[data-bs-theme="dark"] .rx-btn:not(.pri) { background:rgba(255,255,255,.06); }
.rx-btn i { width:28px; height:28px; border-radius:50%; display:grid; place-items:center; font-size:15px; background:var(--ix-soft); color:var(--ix-2); }
.rx-btn:hover { transform:translateY(-2px); color:var(--ix-1); box-shadow:0 10px 22px -12px rgba(7,89,133,.55); }
.rx-btn.pri { background:var(--ix-grad); color:#fff; border-color:transparent; }
.rx-btn.pri i { background:rgba(255,255,255,.2); color:#fff; }
.rx-btn.pri:hover { color:#fff; }

.rx-range { display:flex; align-items:center; gap:10px 14px; flex-wrap:wrap; margin-top:16px; padding-top:14px; border-top:1px solid var(--ix-line); }
.rx-range-lbl { font-size:12px; font-weight:900; letter-spacing:.8px; text-transform:uppercase; color:var(--text-secondary); display:inline-flex; align-items:center; gap:6px; }
.rx-range-lbl i { color:var(--ix-2); font-size:15px; }
.rx-presets { display:inline-flex; flex-wrap:wrap; gap:3px; padding:3px; border-radius:999px; background:var(--ix-soft); border:1px solid var(--ix-line); }
.rx-pill { display:inline-flex; align-items:center; padding:6px 13px; border-radius:999px; font-size:14px; font-weight:800; color:var(--text-secondary); }
.rx-pill:hover { color:var(--text-primary); }
.rx-pill.on { background:var(--ix-grad); color:#fff; box-shadow:0 6px 14px -8px rgba(2,132,199,.8); }
.rx-dateform { display:inline-flex; align-items:center; gap:7px; flex-wrap:wrap; margin-left:auto; }
.rx-dateform input[type="date"] { border:1px solid var(--ix-line); background:rgba(255,255,255,.85); color:var(--text-primary); border-radius:11px;
  padding:7px 10px; font-family:inherit; font-size:14px; font-weight:700; outline:none; }
html[data-bs-theme="dark"] .rx-dateform input[type="date"] { background:rgba(255,255,255,.06); color-scheme:dark; }
.rx-dateform input[type="date"]:focus { border-color:var(--ix-2); }
.rx-dateform .to { font-size:13px; font-weight:700; color:var(--text-secondary); }
.rx-apply { border:none; background:var(--accent-grad, #111); color:#fff; border-radius:11px; padding:8px 14px; font-family:inherit; font-size:14px; font-weight:800; cursor:pointer; display:inline-flex; align-items:center; gap:5px; }
.rx-reset { display:inline-flex; align-items:center; gap:4px; padding:7px 11px; border-radius:11px; border:1px solid var(--ix-line); color:var(--text-secondary); font-size:13.5px; font-weight:800; }
.rx-reset:hover { color:var(--bad); border-color:rgba(225,29,72,.35); }
.rx-scope { display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:800; padding:4px 10px; border-radius:999px; color:#047857; background:rgba(16,185,129,.12); }
.rx-scope.filtered { color:#0369a1; background:rgba(14,165,233,.12); }
html[data-bs-theme="dark"] .rx-scope { color:#6ee7b7; } html[data-bs-theme="dark"] .rx-scope.filtered { color:#7dd3fc; }

/* ── KPI tiles ── */
.rx-kpis { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:16px; margin-bottom:18px; }
.rx-kpi { border-radius:22px; padding:18px 20px; display:flex; flex-direction:column; min-width:0; color:inherit; position:relative; overflow:hidden; }
a.rx-kpi { transition:transform .18s, box-shadow .18s; }
a.rx-kpi:hover { transform:translateY(-3px); box-shadow:0 22px 40px -26px rgba(7,89,133,.55); }
.rx-kpi-top { display:flex; align-items:center; gap:10px; }
.rx-kpi-ic { width:40px; height:40px; border-radius:13px; display:grid; place-items:center; font-size:20px; flex:0 0 auto; }
.rx-kpi-lbl { font-size:15.5px; font-weight:800; color:var(--text-primary); }
.rx-kpi-go { margin-left:auto; color:var(--text-secondary); font-size:18px; }
.rx-kpi-val { font-size:36px; font-weight:800; letter-spacing:-.8px; line-height:1; margin:14px 0 4px; font-variant-numeric:tabular-nums; white-space:nowrap; }
.rx-kpi-sub { font-size:14px; font-weight:600; color:var(--text-secondary); }
.rx-kpi-bar { height:8px; border-radius:99px; background:var(--ix-soft); overflow:hidden; margin-top:auto; display:flex; gap:2px; }
.rx-kpi-bar i { display:block; height:100%; border-radius:99px; }
.rx-kpi-foot { display:flex; justify-content:space-between; gap:8px; font-size:13px; font-weight:700; color:var(--text-secondary); margin-top:7px; }
.rx-kpi .spacer { flex:1; min-height:14px; }
.rx-split { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:auto; }
.rx-split a { display:grid; grid-template-columns:auto 1fr; align-items:center; gap:2px 7px; padding:9px 11px; border-radius:13px; min-width:0;
  background:var(--ix-soft); border:1px solid transparent; color:var(--text-primary); transition:border-color .15s, transform .15s; }
.rx-split a:hover { border-color:var(--ix-line); transform:translateX(2px); }
.rx-split .lb { font-size:13.5px; font-weight:800; white-space:nowrap; }
.rx-split b { grid-column:1 / -1; font-size:19px; font-weight:900; font-variant-numeric:tabular-nums; line-height:1.1; }
.rx-split small { grid-column:1 / -1; font-size:12.5px; font-weight:700; color:var(--text-secondary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.rx-verify { display:inline-flex; align-items:center; gap:5px; margin-top:8px; font-size:13px; font-weight:800; color:#92400e; }
html[data-bs-theme="dark"] .rx-verify { color:#fcd34d; }

/* ── card grid ── */
.rx-grid { display:grid; grid-template-columns:repeat(12, minmax(0,1fr)); gap:18px; margin-bottom:18px; }
.rx-grid > .s-4 { grid-column:span 4; } .rx-grid > .s-5 { grid-column:span 5; } .rx-grid > .s-7 { grid-column:span 7; }
.rx-grid > .s-8 { grid-column:span 8; } .rx-grid > .s-12 { grid-column:span 12; }
.rx .cc-card { border-radius:24px; overflow:hidden; display:flex; flex-direction:column; min-width:0; }
.rx .cc-card-hd { display:flex; align-items:center; gap:12px; padding:18px 22px 10px; flex-wrap:wrap; }
.rx .cc-card-hd .ic { width:38px; height:38px; border-radius:12px; display:grid; place-items:center; font-size:19px; flex:0 0 auto; }
.rx .cc-card-hd h3 { font-size:19px; font-weight:800; margin:0; letter-spacing:-.2px; color:var(--text-primary); }
.rx .cc-card-hd .hd-sub { font-size:14px; color:var(--text-secondary); font-weight:600; margin-top:1px; }
.rx .cc-card-hd .lnk { margin-left:auto; font-size:14px; font-weight:800; color:var(--ix-1); padding:6px 13px; border-radius:999px; background:var(--ix-soft); border:1px solid var(--ix-line); }
.rx .cc-card-hd .lnk:hover { background:var(--ix-grad); color:#fff; }
html[data-bs-theme="dark"] .rx .cc-card-hd .lnk { color:#7dd3fc; }
.rx .cc-card-bd { padding:8px 22px 20px; flex:1; min-width:0; }
/* the bar chart grows with its row so the paired card never leaves a gap */
#rxTrend .cc-card-bd { display:flex; flex-direction:column; }
#rxTrend .rx-cols { flex:1; height:auto; min-height:220px; max-height:340px; }
#rxDues table.rx-t td, #rxDues table.rx-t th { padding-left:9px; padding-right:9px; }
#rxDues table.rx-t td:nth-child(4), #rxDues table.rx-t td:nth-child(5) { white-space:normal; }
#rxDues table.rx-t td .pill.p-part { display:block; width:max-content; margin:3px 0 0 auto; font-size:11px; }
#rxDues table.rx-t { min-width:760px; }
/* inner panels on glass */
.rx .rx-mini-box, .rx .rx-lk > div, .rx .rx-age > div, .rx .rx-r, .rx .sd-list-item, .rx .rx-chip { background:rgba(255,255,255,.62); border-color:var(--ix-line); }
html[data-bs-theme="dark"] .rx .rx-mini-box, html[data-bs-theme="dark"] .rx .rx-lk > div, html[data-bs-theme="dark"] .rx .rx-age > div,
html[data-bs-theme="dark"] .rx .rx-r, html[data-bs-theme="dark"] .rx .sd-list-item, html[data-bs-theme="dark"] .rx .rx-chip { background:rgba(255,255,255,.04); }
.rx .rx-nums > div { background:rgba(255,255,255,.8); border-color:var(--ix-line); }
html[data-bs-theme="dark"] .rx .rx-nums > div { background:rgba(255,255,255,.05); }
.rx .rx-seg { background:var(--ix-soft); border-color:var(--ix-line); border-radius:999px; }
.rx .rx-seg button { border-radius:999px; }
.rx .rx-seg button.on { background:var(--ix-grad); color:#fff; box-shadow:0 6px 14px -8px rgba(2,132,199,.8); }
.rx .rx-tools input, .rx .rx-tools select { background:rgba(255,255,255,.85); border-color:var(--ix-line); border-radius:11px; }
html[data-bs-theme="dark"] .rx .rx-tools input, html[data-bs-theme="dark"] .rx .rx-tools select { background:rgba(255,255,255,.05); }
.rx table.rx-t th { color:var(--text-secondary); border-bottom-color:var(--ix-line); background:rgba(240,249,255,.9); position:sticky; top:0; z-index:1; }
html[data-bs-theme="dark"] .rx table.rx-t th { background:#0d1726; }
.rx table.rx-t td { border-bottom-color:var(--ix-line); }
.rx table.rx-t tbody tr:hover td { background:var(--ix-soft); }
.rx table.rx-t tfoot td { background:var(--ix-soft); border-top-color:var(--ix-line); }
.rx .rx-tw-scroll { max-height:460px; border:1px solid var(--ix-line); border-radius:16px; }
.rx .rx-kind-pill.ren { background:#e0f2fe; color:#0369a1; }
html[data-bs-theme="dark"] .rx .rx-kind-pill.ren { background:rgba(56,189,248,.16); color:#7dd3fc; }
.rx .rx-ev:hover { background:var(--ix-soft); }
.rx .rx-ev .d { background:rgba(255,255,255,.7); border-color:var(--ix-line); }
html[data-bs-theme="dark"] .rx .rx-ev .d { background:rgba(255,255,255,.05); }
.rx .rx-mini { background:rgba(255,255,255,.9); border-color:var(--ix-line); }
html[data-bs-theme="dark"] .rx .rx-mini { background:rgba(255,255,255,.06); }
.rx .rx-sep, .rx .rx-foot { border-color:var(--ix-line); }
.rx .rx-sep { background:var(--ix-line); opacity:1; }
.rx .rx-link, .rx .sd-list-item .nm:hover, .rx .rx-ev .ti a:hover { color:var(--ix-1); }

/* ── responsive ── */
@media (max-width:1280px) { .rx-kpis { grid-template-columns:repeat(2, minmax(0,1fr)); } }
@media (max-width:1100px) { .rx-grid > [class*="s-"] { grid-column:span 12; } #rxTrend .rx-cols { min-height:210px; } }
@media (max-width:760px) {
  .rx-dateform { margin-left:0; width:100%; }
  .rx-dateform input[type="date"] { flex:1; min-width:0; }
}
@media (max-width:600px) {
  .rx { padding:12px 12px 44px; }
  .rx-head { padding:16px; border-radius:22px; }
  .rx-brand-ic { width:46px; height:46px; font-size:22px; border-radius:14px; }
  .rx-title { font-size:25px; }
  .rx-acts { width:100%; }
  .rx-btn { flex:1 1 calc(50% - 9px); justify-content:flex-start; }
  .rx-btn.pri { flex-basis:100%; }
  .rx-presets { width:100%; overflow-x:auto; flex-wrap:nowrap; scrollbar-width:none; }
  .rx-pill { white-space:nowrap; }
  .rx-kpis { grid-template-columns:1fr; gap:12px; }
  .rx-kpi-val { font-size:31px; }
  .rx .cc-card-hd { padding:16px 16px 8px; }
  .rx .cc-card-bd { padding:8px 16px 16px; }
  .rx-mini-grid { grid-template-columns:1fr; }
  .rx-lk { grid-template-columns:1fr; }
  .rx-tools { width:100%; }
  .rx-tools .srch { flex:1 1 100%; }
  .rx-tools input { min-width:0; width:100%; }
  .rx-tools select { flex:1; }
  .rx .rx-seg { max-width:100%; overflow-x:auto; }
  .rx-ev { grid-template-columns:40px minmax(0,1fr); }
  .rx-ev .rt { grid-column:2; text-align:left; display:flex; gap:8px; align-items:center; }
  .rx-ev .rt b { display:inline; }
}
@media print {
  .rx { background:#fff; padding:0; }
  .rx-acts, .rx-range, .rx-tools, .rx .rx-seg { display:none !important; }
  .rx-head, .rx-kpi, .rx .cc-card { box-shadow:none; backdrop-filter:none; -webkit-backdrop-filter:none; break-inside:avoid; }
  .rx .rx-tw-scroll { max-height:none; }
}

/* ── Collection Meter + Mix ── */
.rx-meter { height: 12px; border-radius: 999px; background: var(--bg-card-2); overflow: hidden; display: flex; gap: 2px; margin: 10px 0 12px; }
.rx-meter span { height: 100%; border-radius: 999px; }
.rx-mini-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-bottom: 14px; }
.rx-mini-box {
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  border-radius: 12px;
  padding: 9px 10px;
  min-width: 0;
}
.rx-mini-box span { font-size: 12px; font-weight: 800; color: var(--text-secondary); display: flex; align-items: center; gap: 5px; }
.rx-mini-box b { display: block; font-size: 17px; font-weight: 900; margin-top: 2px; font-variant-numeric: tabular-nums; }
.rx-dot { width: 9px; height: 9px; border-radius: 3px; display: inline-block; flex: 0 0 auto; }

.rx-donut { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
.rx-donut svg { flex: 0 0 auto; }
.rx-donut .seg { cursor: default; transition: stroke-width .12s; }
.rx-donut .seg:hover { stroke-width: 19; }
.rx-dl { display: flex; flex-direction: column; gap: 10px; flex: 1; min-width: 150px; }
.rx-dl > div { display: flex; align-items: center; gap: 10px; }
.rx-dl b { font-size: 17px; font-weight: 900; font-variant-numeric: tabular-nums; }
.rx-dl small { display: block; font-size: 13px; font-weight: 700; color: var(--text-secondary); }
.rx-sep { height: 1px; background: var(--border-color); opacity: .7; margin: 14px 0 12px; }
.rx-sub { font-size: 12.5px; font-weight: 900; letter-spacing: .6px; text-transform: uppercase; color: var(--text-secondary); margin-bottom: 8px; }
.rx-chips { display: flex; flex-wrap: wrap; gap: 7px; }
.rx-chip { display: inline-flex; align-items: center; gap: 6px; background: var(--bg-card-2); border: 1px solid var(--border-color); border-radius: 999px; padding: 4px 11px; font-size: 13.5px; font-weight: 700; }
.rx-chip b { font-variant-numeric: tabular-nums; }

/* ── Tables / Dues Breakdown ── */
.rx-seg { display: inline-flex; background: var(--bg-card-2); border: 1px solid var(--border-color); border-radius: 11px; padding: 3px; gap: 2px; }
.rx-seg button { border: none; background: none; border-radius: 8px; padding: 6px 11px; font-size: 13.5px; font-weight: 800; color: var(--text-secondary); cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 5px; }
.rx-seg button.on { background: var(--bg-card); color: var(--text-primary); box-shadow: 0 1px 4px rgba(0, 0, 0, .08); }
.rx-tools { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-left: auto; }
.rx-tools .srch { position: relative; }
.rx-tools .srch i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--text-secondary); }
.rx-tools input, .rx-tools select {
  padding: 7px 11px; border: 1px solid var(--border-color); border-radius: 10px;
  font-size: 14px; font-family: inherit; background: var(--bg-card-2); color: var(--text-primary); outline: none;
}
.rx-tools input { padding-left: 30px; min-width: 195px; }
.rx-tools input:focus, .rx-tools select:focus { border-color: var(--accent); background: var(--bg-card); }
.rx-tw { overflow-x: auto; }
.rx-tw-scroll { max-height: 410px; overflow-y: auto; }
table.rx-t { width: 100%; border-collapse: collapse; min-width: 680px; font-variant-numeric: tabular-nums; }
table.rx-t th { font-size: 12px; font-weight: 800; color: var(--text-secondary); text-transform: uppercase; letter-spacing: .45px; padding: 9px 10px; text-align: left; border-bottom: 1px solid var(--border-color); white-space: nowrap; }
table.rx-t td { padding: 10px 10px; border-bottom: 1px solid var(--border-subtle, var(--border-color)); font-size: 14px; white-space: nowrap; }
table.rx-t tbody tr:hover td { background: var(--bg-card-2); }
table.rx-t .num { text-align: right; }
table.rx-t tfoot td { font-weight: 900; border-bottom: none; border-top: 2px solid var(--border-color); background: var(--bg-card-2); }
.rx-kind-pill { display: inline-flex; align-items: center; gap: 4px; border-radius: 999px; padding: 2px 9px; font-size: 12px; font-weight: 800; }
.rx-kind-pill.pur { background: #fef3c7; color: #92400e; }
.rx-kind-pill.ren { background: #fee2e2; color: #b91c1c; }
html[data-bs-theme="dark"] .rx-kind-pill { filter: saturate(.85) brightness(.95); }

/* ── Charts & Health ── */
.rx-tip { position: fixed; z-index: 9999; pointer-events: none; background: #202329; color: #fff; font-size: 13.5px; font-weight: 600; line-height: 1.45; padding: 8px 11px; border-radius: 10px; box-shadow: 0 10px 24px rgba(0,0,0,.2); opacity: 0; transform: translateY(4px); transition: opacity .12s, transform .12s; max-width: 260px; }
.rx-tip.on { opacity: 1; transform: none; }
.rx-legend { display: flex; gap: 14px; flex-wrap: wrap; font-size: 13.5px; font-weight: 700; color: var(--text-secondary); margin-left: auto; }
.rx-legend span { display: inline-flex; align-items: center; gap: 6px; }
.rx-cols { position: relative; height: 210px; margin: 12px 0 4px 30px; }
.rx-cols .gl { position: absolute; left: 0; right: 0; border-top: 1px dashed var(--border-color); }
.rx-cols .gl em { position: absolute; left: -30px; top: -7px; width: 24px; text-align: right; font-style: normal; font-size: 12px; font-weight: 700; color: var(--text-secondary); font-variant-numeric: tabular-nums; }
.rx-cols .cols { position: absolute; inset: 0; display: grid; grid-template-columns: repeat(<?= $mSpan ?>, 1fr); gap: 10px; align-items: end; }
.rx-col { height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; cursor: default; }
.rx-col .stack { width: min(38px, 70%); display: flex; flex-direction: column; gap: 2px; }
.rx-col .stack i { display: block; width: 100%; }
.rx-col .stack i:first-child { border-radius: 4px 4px 0 0; }
.rx-col .stack i:only-child { border-radius: 4px 4px 0 0; }
.rx-col .tot { font-size: 12.5px; font-weight: 800; color: var(--text-primary); margin-bottom: 4px; font-variant-numeric: tabular-nums; }
.rx-col:hover .stack { filter: brightness(1.08); }
.rx-xl { display: grid; grid-template-columns: repeat(<?= $mSpan ?>, 1fr); gap: 10px; margin-left: 30px; border-top: 1px solid var(--border-color); padding-top: 6px; }
.rx-xl span { text-align: center; font-size: 12.5px; font-weight: 700; color: var(--text-secondary); }

.rx-life { display: flex; height: 14px; border-radius: 7px; overflow: hidden; gap: 2px; margin: 4px 0 12px; background: var(--bg-card-2); }
.rx-life i { display: block; height: 100%; cursor: default; }
.rx-lk { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.rx-lk > div { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 12px; background: var(--bg-card-2); border: 1px solid var(--border-color); font-size: 13.5px; font-weight: 700; color: var(--text-secondary); min-width: 0; }
.rx-lk div i { font-size: 17px; }
.rx-lk div b { color: var(--text-primary); font-size: 16px; font-weight: 900; margin-left: auto; font-variant-numeric: tabular-nums; }
.rx-age { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
.rx-age > div { background: var(--bg-card-2); border: 1px solid var(--border-color); border-radius: 12px; padding: 10px 11px; }
.rx-age b { display: block; font-size: 22px; font-weight: 900; font-variant-numeric: tabular-nums; }
.rx-age span { font-size: 12.5px; font-weight: 700; color: var(--text-secondary); }
.rx-age .rx-tr { height: 5px; border-radius: 3px; background: var(--border-color); margin-top: 7px; overflow: hidden; }
.rx-age .rx-tr i { display: block; height: 100%; background: var(--bad); border-radius: 3px; }

/* ── Overdue List Items (matched to .sd-list-item) ── */
.rx-people { display: flex; flex-direction: column; gap: 8px; }
.sd-list-item {
  display: flex; align-items: center; gap: 12px; padding: 10px 12px;
  border-radius: 14px; background: var(--bg-card-2); border: 1px solid var(--border-color);
  transition: all 0.2s ease;
}
.sd-list-item:hover { border-color: var(--accent); transform: translateX(2px); }
.rx-av { width: 38px; height: 38px; border-radius: 11px; background: #fee2e2; color: #b91c1c; font-weight: 900; font-size: 14.5px; display: flex; align-items: center; justify-content: center; flex: 0 0 auto; }
html[data-bs-theme="dark"] .rx-av { background: rgba(248, 113, 113, .15); color: #fca5a5; }
.sd-list-item .nm { font-weight: 800; font-size: 15px; color: var(--text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; }
.sd-list-item .nm:hover { color: var(--accent); }
.sd-list-item .meta { font-size: 13px; color: var(--text-secondary); font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sd-list-item .r { display: flex; align-items: center; gap: 7px; margin-left: auto; flex: 0 0 auto; }
.rx-late { display: inline-flex; align-items: center; border-radius: 999px; padding: 3px 8px; font-size: 12.5px; font-weight: 800; background: #fee2e2; color: #b91c1c; white-space: nowrap; }
html[data-bs-theme="dark"] .rx-late { background: rgba(248, 113, 113, .15); color: #fca5a5; }
.rx-mini { display: inline-flex; align-items: center; gap: 4px; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-primary); border-radius: 9px; padding: 5px 9px; font-size: 13px; font-weight: 800; white-space: nowrap; }
.rx-mini:hover { border-color: var(--accent); color: var(--accent); }
.rx-more { display: none; }
.rx-people.all .rx-more { display: flex; }
.rx-link { background: none; border: none; color: var(--accent); font-weight: 800; font-size: 14px; cursor: pointer; font-family: inherit; padding: 10px 0 0; }
.rx-empty { text-align: center; padding: 26px 10px; color: var(--text-secondary); font-size: 15px; }
.rx-empty i { display: block; font-size: 32px; margin-bottom: 6px; }

/* ── Resource Performance ── */
.rx-res { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; }
.rx-r { border: 1px solid var(--border-color); border-radius: 15px; padding: 13px; display: flex; flex-direction: column; gap: 10px; background: var(--bg-card-2); }
.rx-r.warn { border-color: #fca5a5; box-shadow: 0 0 0 3px rgba(239, 68, 68, .08); }
.rx-r .hd { display: flex; gap: 10px; align-items: flex-start; }
.rx-r .hd b { font-size: 15px; font-weight: 800; display: block; line-height: 1.3; }
.rx-r .amt { margin-left: auto; text-align: right; font-size: 16px; font-weight: 900; white-space: nowrap; font-variant-numeric: tabular-nums; }
.rx-r .amt small { display: block; font-size: 11px; font-weight: 800; letter-spacing: .5px; text-transform: uppercase; color: var(--text-secondary); }
.rx-kind { display: inline-flex; align-items: center; gap: 5px; font-size: 12.5px; font-weight: 800; color: var(--text-secondary); }
.rx-util .rx-ur { display: flex; justify-content: space-between; font-size: 13px; font-weight: 700; color: var(--text-secondary); margin-bottom: 5px; }
.rx-util .rx-ur b { color: var(--text-primary); }
.rx-util .rx-tr { height: 8px; border-radius: 5px; background: var(--bg-card); overflow: hidden; }
.rx-util .rx-tr i { display: block; height: 100%; border-radius: 0 5px 5px 0; background: var(--c-ren); }
.rx-util .rx-tr i.over { background: var(--bad); }
.rx-nums { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 5px; }
.rx-nums > div { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 9px; padding: 6px 4px; text-align: center; }
.rx-nums b { display: block; font-size: 15px; font-weight: 900; font-variant-numeric: tabular-nums; }
.rx-nums span { font-size: 11px; font-weight: 800; color: var(--text-secondary); text-transform: uppercase; letter-spacing: .3px; }
.rx-flag { display: flex; gap: 6px; align-items: flex-start; font-size: 13px; font-weight: 700; color: #b91c1c; background: #fef2f2; border-radius: 9px; padding: 7px 9px; }
html[data-bs-theme="dark"] .rx-flag { background: rgba(248, 113, 113, .12); color: #fca5a5; }
.rx-hbars { display: flex; flex-direction: column; gap: 9px; }
.rx-hb { display: grid; grid-template-columns: minmax(90px, 170px) minmax(0, 1fr) 78px; gap: 10px; align-items: center; font-size: 14px; }
.rx-hb .n { font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.rx-hb .rx-tr { height: 14px; background: var(--bg-card-2); border-radius: 4px; overflow: hidden; }
.rx-hb .rx-tr i { display: block; height: 100%; border-radius: 0 4px 4px 0; background: var(--c-bar); }
.rx-hb .a { text-align: right; font-weight: 800; font-variant-numeric: tabular-nums; }

/* ── Activity Feed ── */
.rx-feed { display: flex; flex-direction: column; }
.rx-mo { font-size: 12.5px; font-weight: 900; letter-spacing: .6px; text-transform: uppercase; color: var(--text-secondary); padding: 14px 0 6px; }
.rx-mo:first-child { padding-top: 0; }
.rx-ev { display: grid; grid-template-columns: 44px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 10px 12px; border-radius: 13px; margin: 0 -10px; }
.rx-ev:hover { background: var(--bg-card-2); }
.rx-ev .d { width: 44px; height: 44px; border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1; background: var(--bg-card-2); border: 1px solid var(--border-color); }
.rx-ev .d b { font-size: 16px; font-weight: 900; }
.rx-ev .d span { font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--text-secondary); margin-top: 2px; }
.rx-ev .d.pur { border-left: 4px solid var(--c-pur); }
.rx-ev .d.ren { border-left: 4px solid var(--c-ren); }
.rx-ev .ti { font-size: 15px; font-weight: 700; color: var(--text-body); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.rx-ev .ti a { color: var(--text-primary); font-weight: 800; }
.rx-ev .ti a:hover { color: var(--accent); }
.rx-ev .mt { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-top: 4px; font-size: 13px; color: var(--text-secondary); font-weight: 600; }
.rx-ev .rt { text-align: right; }
.rx-ev .rt b { display: block; font-size: 15.5px; font-weight: 900; font-variant-numeric: tabular-nums; }
.pill { display: inline-flex; align-items: center; gap: 4px; border-radius: 999px; padding: 2px 8px; font-size: 12px; font-weight: 800; }
.s-active { background: #dbeafe; color: #1e40af; } .s-overdue { background: #fee2e2; color: #b91c1c; } .s-returned { background: #d1fae5; color: #065f46; } .s-purchased { background: #e0f2fe; color: #0369a1; } .s-damaged { background: #fef3c7; color: #92400e; } .s-lost { background: #f3f4f6; color: #374151; } .s-return_requested { background: #fef3c7; color: #92400e; }
.p-paid { background: #d1fae5; color: #065f46; } .p-part { background: #fef3c7; color: #92400e; } .p-due { background: #fee2e2; color: #b91c1c; } .p-none { background: var(--bg-card-2); color: var(--text-secondary); }
html[data-bs-theme="dark"] .pill { filter: saturate(.85) brightness(.95); }
.rx-foot { padding-top: 12px; margin-top: 8px; border-top: 1px solid var(--border-color); font-size: 13.5px; color: var(--text-secondary); }
</style>
<?php
  // V5.9.604 — full amounts on the KPI tiles (no "$2,…" clipping): cents only when present.
  $fmt = static fn ($n) => '$' . number_format((float) $n, fmod((float) $n, 1.0) == 0.0 ? 0 : 2);
  $rangeLbl = $hasDate
      ? (($dateFrom ? date('M j, Y', strtotime($dateFrom)) : 'Start') . ' – ' . ($dateTo ? date('M j, Y', strtotime($dateTo)) : 'Today'))
      : 'All time';
?>
<div class="rx" id="rxPage">
<div class="rx-wrap">

  <!-- ══ Header: title, actions, date range ══ -->
  <header class="rx-head">
    <div class="rx-head-top">
      <div class="rx-brand">
        <div class="rx-brand-ic"><i class="ri-shopping-bag-3-line"></i></div>
        <div style="min-width:0;">
          <div class="rx-meta">
            <span><i class="ri-building-line"></i> <?= esc($school) ?></span><span>·</span>
            <span><a href="<?= base_url('admin/products') ?>">School Resources</a> / Reports</span>
          </div>
          <h1 class="rx-title">Resource <span>Reports</span></h1>
          <div class="rx-lede">Sales, rentals, unpaid dues and returns · <?= esc($rangeLbl) ?>
            <?php if ($hasDate): ?><span class="rx-scope filtered"><i class="ri-filter-3-line"></i> Date filter on</span>
            <?php else: ?><span class="rx-scope"><i class="ri-checkbox-circle-fill"></i> Matches the dashboard card</span><?php endif; ?>
          </div>
        </div>
      </div>
      <div class="rx-acts">
        <a href="<?= base_url('admin/product-rentals/outstanding') ?>" class="rx-btn pri"><i class="ri-arrow-go-back-line"></i> Manage Returns</a>
        <a href="<?= base_url('admin/products') ?>" class="rx-btn"><i class="ri-shopping-bag-3-line"></i> School Resources</a>
        <a href="<?= base_url('admin/products/inventory') ?>" class="rx-btn"><i class="ri-archive-drawer-line"></i> Inventory</a>
        <a href="<?= base_url('admin/invoices?invoice_type=product') ?>" class="rx-btn"><i class="ri-bill-line"></i> Product Invoices</a>
        <button type="button" class="rx-btn" onclick="window.print()"><i class="ri-printer-line"></i> Print</button>
      </div>
    </div>

    <div class="rx-range">
      <span class="rx-range-lbl"><i class="ri-calendar-event-line"></i> Date range</span>
      <nav class="rx-presets m-keep" aria-label="Quick date presets">
        <?php foreach ($presets as [$plbl, $pf, $pt]):
          $isOn = ($dateFrom === $pf && $dateTo === $pt);
          $qUrl = base_url('admin/products/reports') . ($pf !== '' ? '?from=' . $pf . '&to=' . $pt . $duesQ : ($duesTab !== 'all' ? '?dues=' . urlencode($duesTab) : ''));
        ?>
          <a class="rx-pill<?= $isOn ? ' on' : '' ?>" href="<?= $qUrl ?>"<?= $isOn ? ' aria-current="true"' : '' ?>><?= $plbl ?></a>
        <?php endforeach; ?>
      </nav>
      <form class="rx-dateform" method="get" action="<?= base_url('admin/products/reports') ?>">
        <?php if ($duesTab !== 'all'): ?><input type="hidden" name="dues" value="<?= esc($duesTab, 'attr') ?>"><?php endif; ?>
        <input type="date" id="rxFrom" name="from" value="<?= esc($dateFrom, 'attr') ?>" aria-label="From date">
        <span class="to">to</span>
        <input type="date" id="rxTo" name="to" value="<?= esc($dateTo, 'attr') ?>" aria-label="To date">
        <button type="submit" class="rx-apply"><i class="ri-check-line"></i> Apply</button>
        <?php if ($hasDate): ?>
          <a class="rx-reset" href="<?= base_url('admin/products/reports') . ($duesTab !== 'all' ? '?dues=' . urlencode($duesTab) : '') ?>"><i class="ri-close-line"></i> Reset</a>
        <?php endif; ?>
      </form>
    </div>
  </header>

  <!-- ══ KPI tiles ══ -->
  <section class="rx-kpis" id="rxHero" aria-label="Resource totals">
    <div class="rx-kpi">
      <div class="rx-kpi-top"><span class="rx-kpi-ic t-blue"><i class="ri-file-list-3-line"></i></span><span class="rx-kpi-lbl">Total Billed</span></div>
      <div class="rx-kpi-val" id="rxBilled"><?= $fmt($invBilled) ?></div>
      <div class="rx-kpi-sub"><?= $invCount ?> product invoice<?= $invCount === 1 ? '' : 's' ?></div>
      <div class="spacer"></div>
      <div class="rx-kpi-bar" role="img" aria-label="<?= $paidPct ?>% collected, <?= $purDuePct ?>% purchase dues, <?= $renDuePct ?>% rental dues">
        <?php if ($invPaid > 0): ?><i style="width:<?= $paidPct ?>%;background:var(--ok);"></i><?php endif; ?>
        <?php if ($invPurDue > 0): ?><i style="width:<?= $purDuePct ?>%;background:var(--warn);"></i><?php endif; ?>
        <?php if ($invRenDue > 0): ?><i style="width:<?= $renDuePct ?>%;background:var(--c-ren);"></i><?php endif; ?>
      </div>
      <div class="rx-kpi-foot"><span><?= $paidPct ?>% collected</span><span><?= $invOpenAll ?> unpaid</span></div>
    </div>

    <div class="rx-kpi">
      <div class="rx-kpi-top"><span class="rx-kpi-ic t-green"><i class="ri-money-dollar-circle-line"></i></span><span class="rx-kpi-lbl">Collected</span></div>
      <div class="rx-kpi-val" id="rxPaid" style="color:var(--ok);"><?= $fmt($invPaid) ?></div>
      <div class="rx-kpi-sub">Sales <?= $fmt($prev) ?> · Rentals <?= $fmt($rrev) ?></div>
      <div class="spacer"></div>
      <div class="rx-kpi-bar"><i style="width:<?= $paidPct ?>%;background:var(--ok);"></i></div>
      <div class="rx-kpi-foot"><span>Paid so far</span><span><?= $paidPct ?>%</span></div>
    </div>

    <div class="rx-kpi">
      <div class="rx-kpi-top"><span class="rx-kpi-ic t-amber"><i class="ri-bill-line"></i></span><span class="rx-kpi-lbl">Unpaid Dues</span></div>
      <div class="rx-kpi-val" id="rxDue" style="color:<?= $invDue > 0 ? 'var(--warn)' : 'var(--ok)' ?>;"><?= $fmt($invDue) ?></div>
      <div class="rx-kpi-sub"><?= $invOpenAll ?> open invoice<?= $invOpenAll === 1 ? '' : 's' ?><?= $invVerify > 0 ? ' · <b style="color:var(--warn);">' . $invVerify . ' verifying</b>' : '' ?></div>
      <div class="spacer"></div>
      <div class="rx-split">
        <a href="#rxDues" onclick="rxSelectDues('purchase')"><i class="rx-dot" style="background:var(--warn);"></i><span class="lb">Purchase</span><b id="rxPurDue" style="color:var(--warn);"><?= $fmt($invPurDue) ?></b><small><?= $invPurOpen ?> open</small></a>
        <a href="#rxDues" onclick="rxSelectDues('rental')"><i class="rx-dot" style="background:var(--c-ren);"></i><span class="lb">Rental</span><b id="rxRenDue" style="color:var(--c-ren);"><?= $fmt($invRenDue) ?></b><small><?= $invRenOpen ?> open</small></a>
      </div>
    </div>

    <a class="rx-kpi" href="<?= base_url('admin/product-rentals/outstanding') ?>">
      <div class="rx-kpi-top"><span class="rx-kpi-ic t-red"><i class="ri-arrow-go-back-line"></i></span><span class="rx-kpi-lbl">Pending Returns</span><i class="ri-arrow-right-up-line rx-kpi-go"></i></div>
      <div class="rx-kpi-val"><?= $onLoan ?></div>
      <div class="rx-kpi-sub">Out on loan · <?= (int) $invStats['total'] ?> resources (<?= (int) $invStats['purchase'] ?> sale · <?= (int) $invStats['rental'] ?> rent)</div>
      <div class="spacer"></div>
      <div class="rx-kpi-bar"><i style="width:<?= $onTimePct ?>%;background:var(--ok);"></i><?php if ($onLoan > 0 && $onTimePct < 100): ?><i style="width:<?= 100 - $onTimePct ?>%;background:var(--bad);"></i><?php endif; ?></div>
      <div class="rx-kpi-foot"><span><?= $onTimePct ?>% on time</span><span style="<?= $odCount ? 'color:var(--bad);' : '' ?>"><?= $odCount ?> overdue</span></div>
    </a>
  </section>

  <!-- ══ Unpaid dues: full width so every column fits ══ -->
  <div class="rx-grid">
      <div class="cc-card s-12" id="rxDues">
        <div class="cc-card-hd">
          <span class="ic t-amber"><i class="ri-bill-line"></i></span>
          <div>
            <h3>Unpaid Dues Breakdown</h3>
            <div class="hd-sub">Purchase Dues (<?= $money($invPurDue) ?>) + Rental Dues (<?= $money($invRenDue) ?>) = <?= $money($invDue) ?></div>
          </div>
          <div class="rx-tools">
            <div class="rx-seg" role="tablist" aria-label="Dues type" id="rxDuesTabs">
              <button type="button" class="<?= $duesTab === 'all' ? 'on' : '' ?>" data-dues="all" role="tab" aria-selected="<?= $duesTab === 'all' ? 'true' : 'false' ?>">All (<?= $money0($invDue) ?>)</button>
              <button type="button" class="<?= $duesTab === 'purchase' ? 'on' : '' ?>" data-dues="purchase" role="tab" aria-selected="<?= $duesTab === 'purchase' ? 'true' : 'false' ?>">Purchase (<?= $money0($invPurDue) ?>)</button>
              <button type="button" class="<?= $duesTab === 'rental' ? 'on' : '' ?>" data-dues="rental" role="tab" aria-selected="<?= $duesTab === 'rental' ? 'true' : 'false' ?>">Rental (<?= $money0($invRenDue) ?>)</button>
            </div>
            <span class="srch"><i class="ri-search-line"></i><input type="search" id="duesQ" placeholder="Student, invoice, item…" aria-label="Search unpaid dues" style="min-width:170px;"></span>
          </div>
        </div>
        <div class="cc-card-bd">
          <?php if (!$openDues): ?>
            <div class="rx-empty"><i class="ri-checkbox-circle-line" style="color:var(--ok);"></i>No unpaid purchase or rental dues<?= $hasDate ? ' in this date range' : '' ?>.</div>
          <?php else: ?>
            <div class="rx-tw rx-tw-scroll">
              <table class="rx-t" id="rxDuesTable">
                <thead>
                  <tr>
                    <th>Issued</th>
                    <th>Due Date</th>
                    <th>Invoice</th>
                    <th>Student</th>
                    <th>Resource</th>
                    <th>Type</th>
                    <th class="num">Billed</th>
                    <th class="num">Paid</th>
                    <th class="num">Due</th>
                    <th class="num"></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($openDues as $d):
                    $k    = $d['kind'] === 'rental' ? 'rental' : 'purchase';
                    $isOd = !empty($d['due_date']) && $d['due_date'] < date('Y-m-d');
                    $srch = strtolower(($d['student_name'] ?? '') . ' ' . ($d['student_code'] ?? '') . ' ' . ($d['bill_id'] ?? '') . ' ' . ($d['product_name'] ?? ''));
                  ?>
                    <tr data-kind="<?= $k ?>" data-due="<?= (float) $d['due_amount'] ?>" data-billed="<?= (float) $d['payable_amount'] ?>" data-paid="<?= (float) $d['paid_amount'] ?>" data-q="<?= esc($srch, 'attr') ?>">
                      <td><?= date('M j, Y', strtotime($d['issue_date'] ?: $d['created_at'])) ?></td>
                      <td style="<?= $isOd ? 'color:var(--bad);font-weight:800;' : '' ?>"><?= !empty($d['due_date']) ? date('M j, Y', strtotime($d['due_date'])) : '—' ?></td>
                      <td style="font-weight:800;"><a href="<?= base_url('admin/invoices/view/' . (int) $d['id']) ?>" style="color:var(--accent-text,#0369a1);"><?= esc($d['bill_id'] ?: ('#' . (int) $d['id'])) ?></a></td>
                      <td>
                        <a href="<?= base_url('admin/students/view/' . (int) $d['student_id']) ?>" style="color:var(--text-primary);font-weight:800;"><?= esc($d['student_name'] ?: '—') ?></a>
                        <?php if (!empty($d['student_code'])): ?><div style="font-size:12px;color:var(--text-secondary);"><?= esc($d['student_code']) ?></div><?php endif; ?>
                      </td>
                      <td><?= esc($d['product_name']) ?></td>
                      <td><span class="rx-kind-pill <?= $k === 'rental' ? 'ren' : 'pur' ?>"><?= $k === 'rental' ? 'Rental' : 'Purchase' ?></span></td>
                      <td class="num"><?= $money($d['payable_amount']) ?></td>
                      <td class="num"><?= $money($d['paid_amount']) ?></td>
                      <td class="num" style="font-weight:900;color:<?= $k === 'rental' ? 'var(--c-ren)' : 'var(--warn)' ?>;"><?= $money($d['due_amount']) ?><?php if ((int) ($d['pending_verify'] ?? 0) > 0): ?> <span class="pill p-part">verifying</span><?php endif; ?></td>
                      <td class="num"><a class="rx-mini" href="<?= base_url('admin/invoices/view/' . (int) $d['id']) ?>">View <i class="ri-arrow-right-line"></i></a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="6">Total (<span id="duesCount"><?= count($openDues) ?></span> open invoice<span id="duesPlural"><?= count($openDues) === 1 ? '' : 's' ?></span>)</td>
                    <td class="num" id="duesSumBilled"><?= $money(array_sum(array_column($openDues, 'payable_amount'))) ?></td>
                    <td class="num" id="duesSumPaid"><?= $money(array_sum(array_column($openDues, 'paid_amount'))) ?></td>
                    <td class="num" id="duesSumDue"><?= $money($invDue) ?></td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <div class="rx-empty" id="duesEmpty" style="display:none;"><i class="ri-checkbox-circle-line" style="color:var(--ok);"></i>No unpaid dues match this filter.</div>
          <?php endif; ?>
        </div>
      </div>
  </div>
  <!-- ══ Money mix + issuing trend ══ -->
  <div class="rx-grid">
      <div class="cc-card s-5" id="rxMix">
        <div class="cc-card-hd">
          <span class="ic t-green"><i class="ri-pie-chart-2-line"></i></span>
          <div>
            <h3>Collection &amp; Revenue Mix</h3>
            <div class="hd-sub">Purchase vs Rental split</div>
          </div>
        </div>
        <div class="cc-card-bd">
          <div style="font-size:13px;font-weight:800;color:var(--text-secondary);">Invoice settlement (<?= $money($invBilled) ?> billed)</div>
          <div class="rx-meter" role="img" aria-label="<?= $paidPct ?>% collected, <?= $purDuePct ?>% purchase dues, <?= $renDuePct ?>% rental dues">
            <?php if ($invBilled > 0): ?>
              <?php if ($invPaid > 0): ?><span style="width:<?= $paidPct ?>%;background:var(--ok);" data-tip="<b>Collected</b><br><?= $money($invPaid) ?> · <?= $paidPct ?>%"></span><?php endif; ?>
              <?php if ($invPurDue > 0): ?><span style="width:<?= $purDuePct ?>%;background:var(--warn);" data-tip="<b>Purchase Dues</b><br><?= $money($invPurDue) ?> · <?= $invPurOpen ?> open"></span><?php endif; ?>
              <?php if ($invRenDue > 0): ?><span style="width:<?= $renDuePct ?>%;background:var(--c-ren);" data-tip="<b>Rental Dues</b><br><?= $money($invRenDue) ?> · <?= $invRenOpen ?> open"></span><?php endif; ?>
            <?php endif; ?>
          </div>
          <div class="rx-mini-grid">
            <div class="rx-mini-box"><span><i class="rx-dot" style="background:var(--ok);"></i>Collected</span><b style="color:var(--ok);"><?= $money($invPaid) ?></b></div>
            <div class="rx-mini-box"><span><i class="rx-dot" style="background:var(--warn);"></i>Purchase Due</span><b style="color:var(--warn);"><?= $money($invPurDue) ?></b></div>
            <div class="rx-mini-box"><span><i class="rx-dot" style="background:var(--c-ren);"></i>Rental Due</span><b style="color:var(--c-ren);"><?= $money($invRenDue) ?></b></div>
          </div>

          <div class="rx-sep"></div>
          <div class="rx-sub">Collected revenue split</div>
          <div class="rx-donut">
            <svg width="136" height="136" viewBox="0 0 136 136" role="img" aria-label="Sales <?= $money($prev) ?>, rentals <?= $money($rrev) ?>">
              <circle cx="68" cy="68" r="<?= $R ?>" fill="none" stroke="var(--bg-card-2)" stroke-width="15"/>
              <?php if ($collectedMix > 0): ?>
                <g transform="rotate(-90 68 68)">
                  <?php if ($pLen > 0): ?><circle class="seg" cx="68" cy="68" r="<?= $R ?>" fill="none" stroke="var(--c-pur)" stroke-width="15" stroke-dasharray="<?= round($pLen, 2) ?> <?= round($C, 2) ?>" data-tip="<b>Sales</b><br><?= $money($prev) ?> · <?= round($prev / $collectedMix * 100) ?>%"/><?php endif; ?>
                  <?php if ($rLen > 0): ?><circle class="seg" cx="68" cy="68" r="<?= $R ?>" fill="none" stroke="var(--c-ren)" stroke-width="15" stroke-dasharray="<?= round($rLen, 2) ?> <?= round($C, 2) ?>" stroke-dashoffset="<?= -round($pLen + $gap, 2) ?>" data-tip="<b>Rentals</b><br><?= $money($rrev) ?> · <?= round($rrev / $collectedMix * 100) ?>%"/><?php endif; ?>
                </g>
              <?php endif; ?>
              <text x="68" y="65" text-anchor="middle" style="font:900 18px 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;fill:var(--text-primary);"><?= $money0($collectedMix) ?></text>
              <text x="68" y="82" text-anchor="middle" style="font:700 12px 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;fill:var(--text-secondary);">collected</text>
            </svg>
            <div class="rx-dl">
              <div><i class="rx-dot" style="background:var(--c-pur);width:12px;height:12px;"></i><div><b><?= $money($prev) ?></b><small>Sales · <?= $collectedMix > 0 ? round($prev / $collectedMix * 100) : 0 ?>%</small></div></div>
              <div><i class="rx-dot" style="background:var(--c-ren);width:12px;height:12px;"></i><div><b><?= $money($rrev) ?></b><small>Rental fees · <?= $collectedMix > 0 ? round($rrev / $collectedMix * 100) : 0 ?>%</small></div></div>
            </div>
          </div>

          <div class="rx-sep"></div>
          <div class="rx-sub">Billed by category</div>
          <div class="rx-chips">
            <?php if (!$cats): ?><span style="font-size:13.5px;color:var(--text-secondary);">No categories yet.</span><?php endif; ?>
            <?php foreach ($cats as $c => $v): ?><span class="rx-chip"><?= esc($c) ?> <b><?= $money0($v) ?></b></span><?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="cc-card s-7" id="rxTrend">
        <div class="cc-card-hd">
          <span class="ic t-blue"><i class="ri-bar-chart-2-line"></i></span>
          <div>
            <h3>Items issued, <?= $hasDate ? 'selected period' : ('last ' . $mSpan . ' months') ?></h3>
            <div class="hd-sub"><?= $m6 ?> issued · <?= $money(array_sum(array_column($months, 'amt'))) ?> billed</div>
          </div>
          <div class="rx-legend"><span><i class="rx-dot" style="background:var(--c-pur);"></i>Sold</span><span><i class="rx-dot" style="background:var(--c-ren);"></i>Rented</span></div>
        </div>
        <div class="cc-card-bd">
          <div class="rx-cols" role="img" aria-label="Items issued per month">
            <?php for ($g = 0; $g <= 4; $g++): ?><div class="gl" style="bottom:<?= $g * 25 ?>%;"><em><?= $g * $mStep ?></em></div><?php endfor; ?>
            <div class="cols">
              <?php foreach ($months as $k => $m): $t = $m['purchase'] + $m['rental']; $lbl = date('F Y', strtotime($k . '-01')); ?>
                <div class="rx-col" data-tip="<b><?= esc($lbl) ?></b><br>Sold: <?= $m['purchase'] ?><br>Rented: <?= $m['rental'] ?><br>Billed: <?= $money($m['amt']) ?>">
                  <?php if ($t > 0): ?><span class="tot"><?= $t ?></span><?php endif; ?>
                  <div class="stack" style="height:<?= round($t / $mTop * 100, 2) ?>%;">
                    <?php if ($m['rental'] > 0): ?><i style="flex:<?= $m['rental'] ?>;background:var(--c-ren);"></i><?php endif; ?>
                    <?php if ($m['purchase'] > 0): ?><i style="flex:<?= $m['purchase'] ?>;background:var(--c-pur);"></i><?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="rx-xl"><?php foreach (array_keys($months) as $k): ?><span><?= date('M', strtotime($k . '-01')) ?></span><?php endforeach; ?></div>
        </div>
      </div>
  </div>
  <!-- ══ Rental health + overdue returns ══ -->
  <div class="rx-grid">
      <div class="cc-card s-5" id="rxHealth">
        <div class="cc-card-hd">
          <span class="ic t-blue"><i class="ri-heart-pulse-line"></i></span>
          <div>
            <h3>Rental returns health</h3>
            <div class="hd-sub"><?= $lifeTotal ?> rental<?= $lifeTotal === 1 ? '' : 's' ?> in scope</div>
          </div>
        </div>
        <div class="cc-card-bd">
          <?php $lifeDef = [
              'active'           => ['On loan, on time', 'var(--info)', 'ri-time-line'],
              'return_requested' => ['Return requested', 'var(--warn)', 'ri-inbox-unarchive-line'],
              'overdue'          => ['Overdue',          'var(--bad)',  'ri-alarm-warning-line'],
              'returned'         => ['Returned',         'var(--ok)',   'ri-checkbox-circle-line'],
              'damaged'          => ['Damaged',          '#ea580c',     'ri-hammer-line'],
              'lost'             => ['Lost',             'var(--mute)', 'ri-question-line'],
          ]; ?>
          <div class="rx-life" role="img" aria-label="Rental status breakdown">
            <?php foreach ($lifeDef as $k => [$lbl, $col]): if ($life[$k] > 0): ?>
              <i style="flex:<?= $life[$k] ?>;background:<?= $col ?>;" data-tip="<b><?= $lbl ?></b><br><?= $life[$k] ?> · <?= round($life[$k] / max(1, $lifeTotal) * 100) ?>%"></i>
            <?php endif; endforeach; ?>
          </div>
          <div class="rx-lk">
            <?php foreach ($lifeDef as $k => [$lbl, $col, $ic]): ?>
              <div><i class="<?= $ic ?>" style="color:<?= $col ?>;"></i><?= $lbl ?><b><?= $life[$k] ?></b></div>
            <?php endforeach; ?>
          </div>
          <div class="rx-sep"></div>
          <div class="rx-sub">How late are overdue items?</div>
          <div class="rx-age">
            <?php foreach ($aging as $lbl => $n): ?>
              <div><b style="color:<?= $n ? 'var(--bad)' : 'inherit' ?>;"><?= $n ?></b><span><?= $lbl ?> late</span><div class="rx-tr"><i style="width:<?= round($n / $agingMax * 100) ?>%;"></i></div></div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="cc-card s-7" id="rxOverdue">
        <div class="cc-card-hd">
          <span class="ic t-red"><i class="ri-alarm-warning-line"></i></span>
          <div>
            <h3>Waiting to come back</h3>
            <div class="hd-sub"><?= $odCount ?> overdue · most overdue first</div>
          </div>
          <a class="lnk" href="<?= base_url('admin/product-rentals/outstanding') ?>">All returns</a>
        </div>
        <div class="cc-card-bd">
          <?php if (!$overdue): ?>
            <div class="rx-empty"><i class="ri-checkbox-circle-line" style="color:var(--ok);"></i>No overdue rentals. Everything is back on time.</div>
          <?php else: $od = $overdue; usort($od, fn ($a, $b) => (int) $b['days_late'] <=> (int) $a['days_late']); ?>
            <div class="rx-people" id="rxPeople">
              <?php foreach ($od as $i => $o): ?>
                <div class="sd-list-item<?= $i >= 6 ? ' rx-more' : '' ?>" data-od="<?= (int) $o['id'] ?>">
                  <div class="rx-av"><?= esc($initials($o['student_name'])) ?></div>
                  <div style="min-width:0;">
                    <a class="nm" href="<?= base_url('admin/students/view/' . (int) $o['sid']) ?>"><?= esc($o['student_name']) ?></a>
                    <div class="meta"><?= esc($o['product_name']) ?> · due <?= date('M j, Y', strtotime($o['expected_return_date'])) ?></div>
                  </div>
                  <div class="r">
                    <span class="rx-late"><?= (int) $o['days_late'] ?>d late</span>
                    <a class="rx-mini" href="<?= base_url('admin/product-rentals/outstanding?focus=' . (int) $o['id']) ?>#a<?= (int) $o['id'] ?>"><i class="ri-arrow-go-back-line"></i> Return</a>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
            <?php if (count($od) > 6): ?><button type="button" class="rx-link" id="rxPeopleMore" data-n="<?= count($od) - 6 ?>">Show <?= count($od) - 6 ?> more</button><?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
  </div>
  <!-- ══ Resource catalogue + activity ══ -->
  <div class="rx-grid">
      <div class="cc-card s-12" id="rxResources">
        <div class="cc-card-hd">
          <span class="ic t-navy"><i class="ri-archive-2-line"></i></span>
          <div>
            <h3>Resource performance</h3>
            <div class="hd-sub"><?= count($rollup) ?> resource<?= count($rollup) === 1 ? '' : 's' ?> · <?= $money($billed) ?> billed<?= $flagged ? ' · <span style="color:var(--bad);font-weight:800;">' . count($flagged) . ' stock fix</span>' : '' ?></div>
          </div>
          <div class="rx-seg" role="tablist" aria-label="Resource view" style="margin-left:auto;">
            <button type="button" class="on" data-view="cards" role="tab" aria-selected="true"><i class="ri-layout-grid-line"></i> Cards</button>
            <button type="button" data-view="chart" role="tab" aria-selected="false"><i class="ri-bar-chart-horizontal-line"></i> Ranking</button>
            <button type="button" data-view="table" role="tab" aria-selected="false"><i class="ri-table-line"></i> Table</button>
          </div>
        </div>
        <div class="cc-card-bd">
          <?php if (!$rollup): ?>
            <div class="rx-empty"><i class="ri-archive-2-line"></i>No school resources yet.</div>
          <?php else: ?>
            <div data-pane="cards" class="rx-res">
              <?php foreach ($ranked as $r): $stock = (int) $r['quantity']; $outN = (int) $r['out_now']; $rent = $r['kind'] !== 'purchase'; $over = $rent && $outN > $stock; ?>
                <div class="rx-r<?= $over ? ' warn' : '' ?>" data-res="<?= (int) $r['id'] ?>">
                  <div class="hd">
                    <div style="min-width:0;">
                      <b><?= esc($r['name']) ?></b>
                      <span class="rx-kind">
                        <?php if ($r['kind'] === 'purchase'): ?><i class="rx-dot" style="background:var(--c-pur);"></i>For sale
                        <?php elseif ($r['kind'] === 'rental'): ?><i class="rx-dot" style="background:var(--c-ren);"></i>For rent
                        <?php else: ?><i class="rx-dot" style="background:var(--c-pur);"></i><i class="rx-dot" style="background:var(--c-ren);margin-left:-3px;"></i>Sell &amp; rent<?php endif; ?>
                        <?= $r['category'] ? ' · ' . esc($r['category']) : '' ?>
                      </span>
                    </div>
                    <div class="amt"><?= $money($r['revenue']) ?><small>billed</small></div>
                  </div>
                  <?php if ($rent): $pct = $stock > 0 ? min(100, round($outN / $stock * 100)) : ($outN > 0 ? 100 : 0); ?>
                    <div class="rx-util">
                      <div class="rx-ur"><span>On loan</span><span><b><?= $outN ?></b> of <?= $stock ?> owned</span></div>
                      <div class="rx-tr"><i class="<?= $over ? 'over' : '' ?>" style="width:<?= $pct ?>%;"></i></div>
                    </div>
                  <?php else: ?>
                    <div class="rx-util"><div class="rx-ur"><span>In stock</span><span><b><?= $stock ?></b> left</span></div></div>
                  <?php endif; ?>
                  <div class="rx-nums">
                    <div><b><?= (int) $r['issued'] ?></b><span>Issued</span></div>
                    <div><b style="color:var(--ok);"><?= (int) $r['returned'] ?></b><span>Back</span></div>
                    <div><b style="color:<?= (int) $r['damaged'] ? '#ea580c' : 'inherit' ?>;"><?= (int) $r['damaged'] ?></b><span>Damaged</span></div>
                    <div><b style="color:<?= (int) $r['lost'] ? 'var(--bad)' : 'inherit' ?>;"><?= (int) $r['lost'] ?></b><span>Lost</span></div>
                  </div>
                  <?php if ($over): ?><div class="rx-flag"><i class="ri-error-warning-line"></i><span><?= $outN ?> on loan but only <?= $stock ?> recorded as owned.</span></div><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>

            <div data-pane="chart" hidden>
              <?php if (!$top): ?><div class="rx-empty"><i class="ri-bar-chart-horizontal-line"></i>Nothing billed yet.</div><?php else: ?>
                <div class="rx-hbars" role="img" aria-label="Amount billed per resource">
                  <?php foreach ($top as $r): ?>
                    <div class="rx-hb" data-tip="<b><?= esc($r['name'], 'attr') ?></b><br>Billed: <?= $money($r['revenue']) ?><br>Issued: <?= (int) $r['issued'] ?>">
                      <span class="n"><?= esc($r['name']) ?></span>
                      <span class="rx-tr"><i style="width:<?= round((float) $r['revenue'] / $topMax * 100, 1) ?>%;"></i></span>
                      <span class="a"><?= $money0($r['revenue']) ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
                <div style="font-size:13px;color:var(--text-secondary);margin-top:10px;">Top <?= count($top) ?> by amount billed, paid or not.</div>
              <?php endif; ?>
            </div>

            <div data-pane="table" hidden class="rx-tw">
              <table class="rx-t" id="rxResTable">
                <thead><tr><th>School Resource</th><th>Type</th><th>Category</th><th class="num">Stock</th><th class="num">Issued</th><th class="num">On loan</th><th class="num">Returned</th><th class="num">Damaged</th><th class="num">Lost</th><th class="num">Billed</th></tr></thead>
                <tbody>
                  <?php foreach ($ranked as $r): ?>
                    <tr><td style="font-weight:800;"><?= esc($r['name']) ?></td><td><?= $r['kind'] === 'both' ? 'Sell & rent' : ($r['kind'] === 'rental' ? 'Rent' : 'Sale') ?></td><td><?= esc($r['category'] ?: '—') ?></td>
                      <td class="num"><?= (int) $r['quantity'] ?></td><td class="num"><?= (int) $r['issued'] ?></td>
                      <td class="num"<?= $r['kind'] !== 'purchase' && (int) $r['out_now'] > (int) $r['quantity'] ? ' style="color:var(--bad);font-weight:800;" title="More on loan than recorded stock"' : '' ?>><?= $r['kind'] === 'purchase' ? '—' : (int) $r['out_now'] ?></td>
                      <td class="num"><?= (int) $r['returned'] ?></td><td class="num"><?= (int) $r['damaged'] ?></td><td class="num"><?= (int) $r['lost'] ?></td><td class="num" style="font-weight:800;"><?= $money($r['revenue']) ?></td></tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot><tr><td colspan="4">Total</td>
                  <td class="num"><?= array_sum(array_map(fn ($r) => (int) $r['issued'], $rollup)) ?></td>
                  <td class="num"><?= array_sum(array_map(fn ($r) => (int) $r['out_now'], $rollup)) ?></td>
                  <td class="num"><?= array_sum(array_map(fn ($r) => (int) $r['returned'], $rollup)) ?></td>
                  <td class="num"><?= array_sum(array_map(fn ($r) => (int) $r['damaged'], $rollup)) ?></td>
                  <td class="num"><?= array_sum(array_map(fn ($r) => (int) $r['lost'], $rollup)) ?></td>
                  <td class="num"><?= $money($billed) ?></td></tr></tfoot>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <div class="cc-card s-12" id="rxActivity">
      <div class="cc-card-hd">
        <span class="ic t-blue"><i class="ri-history-line"></i></span>
        <div>
          <h3>Activity</h3>
          <div class="hd-sub">Every sale and rental, newest first</div>
        </div>
        <div class="rx-tools">
          <span class="srch"><i class="ri-search-line"></i><input type="search" id="lgQ" placeholder="Student, resource or invoice…" aria-label="Search activity"></span>
          <select id="lgKind" aria-label="Type"><option value="">Sales &amp; rentals</option><option value="purchase">Sales only</option><option value="rental">Rentals only</option></select>
          <select id="lgStatus" aria-label="Status"><option value="">Any status</option>
            <?php foreach (array_unique(array_column($ledger, 'disp_status')) as $st): ?><option value="<?= esc($st, 'attr') ?>"><?= esc(ucwords(str_replace('_', ' ', $st))) ?></option><?php endforeach; ?></select>
          <select id="lgPay" aria-label="Payment"><option value="">Any payment</option><option value="paid">Paid</option><option value="due">Has balance due</option><option value="verify">Awaiting verification</option></select>
        </div>
      </div>
      <div class="cc-card-bd">
        <div class="rx-feed" id="lgFeed">
          <?php if (!$ledger): ?><div class="rx-empty"><i class="ri-history-line"></i>Nothing issued yet.</div>
          <?php else: $curMo = null; foreach ($ledgerShown as $l):
              $pay = (float) ($l['order_payable'] ?? 0); $pd = (float) ($l['order_paid'] ?? 0); $due = max(0, round($pay - $pd, 2));
              [$pl, $pc, $pk] = $l['order_id'] ? ($pay <= 0 ? ['No fee', 'p-none', 'none'] : ($due <= 0 ? ['Paid', 'p-paid', 'paid'] : ($pd > 0 ? ['Partial · ' . $money($due) . ' due', 'p-part', 'due'] : [$money($due) . ' due', 'p-due', 'due']))) : ['No invoice', 'p-none', 'none'];
              $ver = (int) ($l['pay_pending'] ?? 0) > 0;
              $mo  = date('F Y', strtotime($l['issue_date']));
              if ($mo !== $curMo): $curMo = $mo; ?><div class="rx-mo" data-mo><?= esc($mo) ?></div><?php endif; ?>
            <div class="rx-ev" data-q="<?= esc(strtolower(($l['student_name'] ?? '') . ' ' . ($l['student_code'] ?? '') . ' ' . ($l['product_name'] ?? '') . ' ' . ($l['bill_id'] ?? '')), 'attr') ?>" data-kind="<?= esc($l['kind'], 'attr') ?>" data-status="<?= esc($l['disp_status'], 'attr') ?>" data-pay="<?= $pk ?><?= $ver ? ' verify' : '' ?>">
              <div class="d <?= $l['kind'] === 'rental' ? 'ren' : 'pur' ?>" title="<?= $l['kind'] === 'rental' ? 'Rental' : 'Sale' ?>"><b><?= date('j', strtotime($l['issue_date'])) ?></b><span><?= date('M', strtotime($l['issue_date'])) ?></span></div>
              <div style="min-width:0;">
                <div class="ti"><a href="<?= base_url('admin/students/view/' . (int) $l['sid']) ?>"><?= esc($l['student_name']) ?></a> <?= $l['kind'] === 'rental' ? 'rented' : 'bought' ?> <?= (int) $l['quantity'] > 1 ? (int) $l['quantity'] . ' × ' : '' ?><?= esc($l['product_name']) ?></div>
                <div class="mt">
                  <span class="pill s-<?= esc($l['disp_status'], 'attr') ?>"><?= esc(ucfirst(str_replace('_', ' ', $l['disp_status']))) ?></span>
                  <?php if ($l['kind'] === 'rental'): ?><span><?= $l['returned_date'] ? 'Returned ' . date('M j', strtotime($l['returned_date'])) : 'Due ' . ($l['expected_return_date'] ? date('M j', strtotime($l['expected_return_date'])) : '—') ?></span><?php endif; ?>
                  <?php if (!empty($l['bill_id'])): ?><span>· <?= esc($l['bill_id']) ?></span><?php endif; ?>
                  <?php if (!empty($l['student_code'])): ?><span>· <?= esc($l['student_code']) ?></span><?php endif; ?>
                </div>
              </div>
              <div class="rt">
                <b><?= $money($l['amount']) ?></b>
                <span class="pill <?= $pc ?>"><?= esc($pl) ?></span><?php if ($ver): ?> <span class="pill p-part" title="Payment submitted, awaiting verification">verifying</span><?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
            <div class="rx-empty" id="lgNone" style="display:none;"><i class="ri-filter-off-line"></i>No activity matches these filters.</div>
          <?php endif; ?>
        </div>
        <button type="button" class="rx-link" id="lgMore" hidden>Show more</button>
        <div class="rx-foot"><span id="lgN"><?= count($ledgerShown) ?></span> matching of <?= count($ledger) ?> entries<?= count($ledger) > count($ledgerShown) ? ' (most recent ' . count($ledgerShown) . ')' : '' ?>.</div>
      </div>
    </div>
  </div>
</div>
</div>
<div class="rx-tip" id="rxTip" role="tooltip"></div>

<script>
(function () {
  // Tooltips for chart marks ([data-tip])
  var tip = document.getElementById('rxTip');
  function place(e) {
    var x = e.clientX + 14, y = e.clientY + 14, w = tip.offsetWidth, h = tip.offsetHeight;
    if (x + w > innerWidth - 8) x = e.clientX - w - 14;
    if (y + h > innerHeight - 8) y = e.clientY - h - 14;
    tip.style.left = x + 'px'; tip.style.top = y + 'px';
  }
  document.querySelectorAll('#rxPage [data-tip]').forEach(function (el) {
    el.addEventListener('mouseenter', function (e) { tip.innerHTML = el.getAttribute('data-tip'); tip.classList.add('on'); place(e); });
    el.addEventListener('mousemove', place);
    el.addEventListener('mouseleave', function () { tip.classList.remove('on'); });
  });

  // Resource view switch (cards / ranking / table)
  var seg = document.querySelectorAll('#rxResources .rx-seg button');
  seg.forEach(function (b) {
    b.addEventListener('click', function () {
      seg.forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on); });
      document.querySelectorAll('#rxResources [data-pane]').forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== b.getAttribute('data-view'); });
      try { localStorage.setItem('rxResView', b.getAttribute('data-view')); } catch (e) {}
    });
  });
  try { var v = localStorage.getItem('rxResView'); if (v) { var b = document.querySelector('#rxResources .rx-seg button[data-view="' + v + '"]'); if (b) b.click(); } } catch (e) {}

  // Overdue list expand
  var more = document.getElementById('rxPeopleMore');
  if (more) {
    more.addEventListener('click', function () {
      var l = document.getElementById('rxPeople');
      var all = l.classList.toggle('all');
      more.textContent = all ? 'Show fewer' : 'Show ' + more.getAttribute('data-n') + ' more';
    });
  }

  // Unpaid dues tabs & search (Purchase Dues vs Rental Dues)
  var duesTabs   = document.querySelectorAll('#rxDuesTabs button');
  var duesQ      = document.getElementById('duesQ');
  var activeDues = <?= json_encode($duesTab) ?>;
  function fmtMoney(n) {
    return '$' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function filterDues() {
    var tbl = document.getElementById('rxDuesTable');
    if (!tbl) return;
    var term = duesQ ? (duesQ.value || '').toLowerCase().trim() : '';
    var rows = tbl.querySelectorAll('tbody tr');
    var n = 0, sumB = 0, sumP = 0, sumD = 0;
    rows.forEach(function (tr) {
      var ok = (activeDues === 'all' || tr.getAttribute('data-kind') === activeDues) && (!term || tr.getAttribute('data-q').indexOf(term) >= 0);
      tr.style.display = ok ? '' : 'none';
      if (ok) {
        n++;
        sumB += parseFloat(tr.getAttribute('data-billed') || '0');
        sumP += parseFloat(tr.getAttribute('data-paid') || '0');
        sumD += parseFloat(tr.getAttribute('data-due') || '0');
      }
    });
    document.getElementById('duesCount').textContent = n;
    document.getElementById('duesPlural').textContent = (n === 1 ? '' : 's');
    document.getElementById('duesSumBilled').textContent = fmtMoney(sumB);
    document.getElementById('duesSumPaid').textContent = fmtMoney(sumP);
    document.getElementById('duesSumDue').textContent = fmtMoney(sumD);
    tbl.style.display = n ? '' : 'none';
    var emp = document.getElementById('duesEmpty');
    if (emp) emp.style.display = n ? 'none' : '';
  }
  window.rxSelectDues = function (kind) {
    activeDues = (kind === 'purchase' || kind === 'rental') ? kind : 'all';
    duesTabs.forEach(function (b) {
      var on = b.getAttribute('data-dues') === activeDues;
      b.classList.toggle('on', on);
      b.setAttribute('aria-selected', on);
    });
    filterDues();
  };
  duesTabs.forEach(function (b) { b.addEventListener('click', function () { window.rxSelectDues(b.getAttribute('data-dues')); }); });
  if (duesQ) duesQ.addEventListener('input', filterDues);
  if (duesTabs.length) filterDues();

  // Activity filters
  var q = document.getElementById('lgQ'), k = document.getElementById('lgKind'), s = document.getElementById('lgStatus'), p = document.getElementById('lgPay');
  var lgMore = document.getElementById('lgMore'), limit = 20;
  function filter() {
    var term = (q.value || '').toLowerCase().trim(), kind = k.value, st = s.value, pay = p.value, n = 0, shown = 0, mo = null, moHas = false;
    var nodes = document.querySelectorAll('#lgFeed > [data-mo], #lgFeed > [data-q]');
    nodes.forEach(function (el) {
      if (el.hasAttribute('data-mo')) { if (mo) mo.style.display = moHas ? '' : 'none'; mo = el; moHas = false; return; }
      var ok = (!term || el.getAttribute('data-q').indexOf(term) >= 0) && (!kind || el.getAttribute('data-kind') === kind) && (!st || el.getAttribute('data-status') === st) && (!pay || (' ' + el.getAttribute('data-pay') + ' ').indexOf(' ' + pay + ' ') >= 0);
      if (ok) n++;
      var vis = ok && shown < limit; if (vis) shown++;
      el.style.display = vis ? '' : 'none'; if (vis) moHas = true;
    });
    if (mo) mo.style.display = moHas ? '' : 'none';
    if (lgMore) { lgMore.hidden = shown >= n; lgMore.textContent = 'Show ' + Math.min(20, n - shown) + ' more of ' + (n - shown) + ' remaining'; }
    document.getElementById('lgN').textContent = n;
    var none = document.getElementById('lgNone'); if (none) none.style.display = n ? 'none' : '';
  }
  if (q) {
    q.addEventListener('input', function () { limit = 20; filter(); });
    [k, s, p].forEach(function (x) { x.addEventListener('change', function () { limit = 20; filter(); }); });
    lgMore.addEventListener('click', function () { limit += 20; filter(); });
    filter();
  }

  // Old #inv / #od / #lg links land on the matching section
  var map = { inv: 'rxResources', od: 'rxOverdue', lg: 'rxActivity', dues: 'rxDues' };
  function jump() { var h = (location.hash || '').slice(1), t = map[h] && document.getElementById(map[h]); if (t) setTimeout(function () { t.scrollIntoView({ block: 'start' }); }, 60); }
  window.addEventListener('hashchange', jump); jump();
})();
</script>
<?= $this->endSection() ?>
