<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= $this->include("partials/finance_ui") ?>
<?php
  $money = fn($n) => '$' . number_format((float)$n, 0);
  $maxTrend = max(1, max(array_map(fn($t)=>$t['value'], $trend)));
  $maxSrc   = max(1, max(array_map(fn($s)=>$s['collected'], $sources ?: [['collected'=>1]])));
?>
<style>
:root {
  --fn-bg: var(--bg-primary, #f5f6f8);
  --fn-card: var(--bg-card, #fff);
  --fn-card-2: var(--bg-card-2, #f8fafc);
  --fn-text: var(--text-primary, #111111);
  --fn-text-sec: var(--text-secondary, #000);
  --fn-border: var(--border-color, #e5e7eb);
  --fn-accent: var(--accent, #0ea5e9);
}
.fin { font-family: inherit; background: var(--fn-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--fn-text); }
.fin * { box-sizing: border-box; }

/* Header */
.fin-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; }
.fin-header h1 { font-size: 28px; font-weight: 900; color: var(--fn-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 10px; }
.fin-header p { font-size: 15.5px; color: var(--fn-text-sec); margin: 0; font-weight: 500; }

/* KPI Cards */
.kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 16px; margin-bottom: 24px; }
@media(max-width: 1050px) { .kpis { grid-template-columns: repeat(3, 1fr); } }
@media(max-width: 640px) { .kpis { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; margin-bottom: 16px !important; } }

.ds-kpi { background: var(--fn-card); border: 1px solid var(--fn-border); border-radius: 18px; padding: 18px 20px; box-shadow: 0 4px 14px rgba(0,0,0,0.02); transition: transform 0.2s, box-shadow 0.2s; display: flex; align-items: center; gap: 14px; }
.ds-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.06); }
.ds-kpi .ic { width: 44px; height: 44px; border-radius: 13px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex: 0 0 auto; }
.ds-kpi .v { font-size: 26px; font-weight: 900; line-height: 1.1; color: var(--fn-text); }
.ds-kpi .l { font-size: 13px; font-weight: 800; color: var(--fn-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 3px; }

/* Collection Rate Banner */
.rate-card { background: var(--fn-card); border: 1px solid var(--fn-border); border-radius: 20px; box-shadow: 0 4px 14px rgba(0,0,0,0.02); padding: 18px 22px; margin-bottom: 24px; }

/* Layout Grid */
.grid { display: grid; grid-template-columns: 1fr 360px; gap: 20px; }
@media(max-width: 980px) { .grid { grid-template-columns: 1fr; } }

.ds-card { background: var(--fn-card); border: 1px solid var(--fn-border); border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); overflow: hidden; margin-bottom: 20px; }
.ds-card-hd { padding: 16px 22px; border-bottom: 1px solid var(--fn-border); font-size: 16.5px; font-weight: 800; display: flex; align-items: center; gap: 10px; color: var(--fn-text); background: var(--fn-card); }
.ds-card-bd { padding: 20px 22px; }

/* Revenue by Source */
.src { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px dashed var(--fn-border); }
.src:last-child { border-bottom: none; }
.src .bar { flex: 1; height: 10px; background: var(--fn-card-2); border-radius: 20px; overflow: hidden; }
.src .bar > span { display: block; height: 100%; background: linear-gradient(90deg, #0ea5e9, #38bdf8); }

/* Trend Chart */
.trend { display: flex; align-items: flex-end; gap: 12px; height: 170px; padding: 14px 4px 0; }
.trend .col { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; justify-content: flex-end; height: 100%; }
.trend .bar { width: 100%; max-width: 44px; border-radius: 8px 8px 0 0; background: linear-gradient(180deg, #38bdf8, #0ea5e9); min-height: 4px; transition: height 0.3s; }

/* Rows */
.ds-row { display: flex; align-items: center; gap: 12px; padding: 14px 22px; border-top: 1px solid var(--fn-border); font-size: 15.5px; transition: background 0.15s; color: var(--fn-text); }
.ds-row:hover { background: var(--bg-hover, #fcfbfe); }

.note { background: var(--fn-card-2); border: 1px solid var(--fn-border); border-radius: 12px; padding: 12px 16px; font-size: 14.5px; color: var(--fn-text-sec); margin-top: 12px; display: flex; align-items: center; gap: 8px; font-weight: 500; }

@media(max-width: 640px) {
  .fin { padding: 12px 12px 60px; }
  .fin-header { margin-bottom: 14px; gap: 6px; }
  .fin-header h1 { font-size: 24px; margin-bottom: 2px; }
  .fin-header p { font-size: 14px; }

  .ds-kpi { padding: 10px 12px !important; gap: 8px !important; border-radius: 14px !important; }
  .ds-kpi .ic { width: 34px !important; height: 34px !important; font-size: 18px !important; border-radius: 10px !important; }
  .ds-kpi .v { font-size: 19px !important; }
  .ds-kpi .l { font-size: 11.5px !important; margin-top: 1px !important; }

  .rate-card { padding: 14px 16px; margin-bottom: 16px; }
  .ds-card-hd { padding: 14px 16px; }
  .ds-card-bd { padding: 14px 16px; }

  .src { flex-wrap: wrap; gap: 6px; padding: 12px 0; }
  .src-name { width: 100% !important; margin-bottom: 2px; }
  .src .bar { width: 100%; flex: 1 0 100%; order: 3; margin-top: 4px; }
  .src-amt { order: 2; }
  .src-due { order: 2; margin-left: auto; }

  .ds-row { padding: 12px 16px; }
}
</style>

<div class="fin">
  <div class="fin-header">
    <div>
      <h1>Finance Dashboard<?= help_button('admin.finance') ?></h1>
      <div id="fcNote">
      <p>Revenue, collections and outstanding across <?= esc(session()->get('tenant_name') ?: 'your school') ?><?= $selectedSemesterId === null ? ' · all semesters, including archived' : '.' ?></p>
      <?php $archivedPaid = isset($dashboardPaid) ? round((float) $summary['collected'] - $dashboardPaid, 2) : 0; // V5.9.625 — same line as the Payments page
      if ($archivedPaid > 0): ?>
      <p>Total Collected $<?= number_format((float) $summary['collected'], 2) ?> = Dashboard Paid $<?= number_format($dashboardPaid, 2) ?> + archived semesters $<?= number_format($archivedPaid, 2) ?></p>
      <?php endif; ?>
      </div>
    </div>
  </div>

  <?= view('partials/semester_selector', [
        'semesters' => $semesters, 'selectedSemesterId' => $selectedSemesterId,
      ]) ?>

  <div class="kpis" id="fcKpis" aria-live="polite">
    <div class="ds-kpi">
      <div class="ic" style="background:rgba(16,185,129,0.1);color:#10b981;"><i class="ri-money-dollar-circle-line"></i></div>
      <div>
        <div class="v" style="color:#10b981;"><?= $money($summary['collected']) ?></div>
        <div class="l">Total Collected</div>
      </div>
    </div>
    <div class="ds-kpi">
      <div class="ic" style="background:rgba(14, 165, 233,0.1);color:var(--fn-accent);"><i class="ri-calendar-2-line"></i></div>
      <div>
        <div class="v" style="color:var(--fn-accent);"><?= $money($summary['month']) ?></div>
        <div class="l">This Month</div>
      </div>
    </div>
    <div class="ds-kpi">
      <div class="ic" style="background:rgba(220,38,38,0.1);color:#dc2626;"><i class="ri-error-warning-line"></i></div>
      <div>
        <div class="v" style="color:#dc2626;"><?= $money($summary['outstanding']) ?></div>
        <div class="l">Outstanding</div>
      </div>
    </div>
    <div class="ds-kpi">
      <div class="ic" style="background:rgba(2,132,199,0.1);color:#0284c7;"><i class="ri-shopping-bag-3-line"></i></div>
      <div>
        <div class="v" style="color:#0284c7;"><?= $money($prod['purchase_rev']) ?></div>
        <div class="l">School Resource Sales</div>
      </div>
    </div>
    <div class="ds-kpi">
      <div class="ic" style="background:rgba(245,158,11,0.1);color:#f59e0b;"><i class="ri-t-shirt-line"></i></div>
      <div>
        <div class="v" style="color:#d97706;"><?= $money((float)$prod['rental_rev'] + (float)($studio['paid_amount'] ?? 0)) ?></div>
        <div class="l">Rental Revenue</div>
      </div>
    </div>
  </div>

  <div id="fcTable">
  <div class="rate-card">
    <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;justify-content:space-between;">
      <div style="flex:1;min-width:200px;">
        <div style="font-size:14.5px;font-weight:800;color:var(--fn-text-sec);text-transform:uppercase;letter-spacing:0.5px;">Collection Rate</div>
        <div style="height:10px;background:var(--fn-card-2);border-radius:20px;overflow:hidden;margin-top:8px;border:1px solid var(--fn-border);"><span style="display:block;height:100%;width:<?= (float)$summary['rate'] ?>%;background:linear-gradient(90deg,#10b981,#34d399);"></span></div>
      </div>
      <div style="text-align:right;">
        <div style="font-size:26px;font-weight:900;color:#10b981;line-height:1.1;"><?= $summary['rate'] ?>%</div>
        <div style="font-size:14px;color:var(--fn-text-sec);font-weight:600;margin-top:2px;"><?= $money($summary['collected']) ?> of <?= $money($summary['billed']) ?> billed</div>
      </div>
    </div>
  </div>

  <div class="grid">
    <div>
      <!-- Revenue by source -->
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-pie-chart-2-line" style="color:var(--fn-accent);font-size:20px;"></i> Revenue by Source</div>
        <div class="ds-card-bd">
          <?php if(empty($sources)): ?><div class="ds-empty">No revenue recorded yet.</div>
          <?php else: foreach($sources as $s): ?>
            <div class="src">
              <div class="src-name" style="width:170px;flex:0 0 auto;font-size:15px;font-weight:800;color:var(--fn-text);"><?= esc($s['label']) ?></div>
              <div class="bar"><span style="width:<?= (int)round($s['collected']/$maxSrc*100) ?>%;"></span></div>
              <div class="src-amt" style="width:90px;text-align:right;font-weight:900;color:#10b981;font-size:15.5px;"><?= $money($s['collected']) ?></div>
              <div class="src-due" style="width:85px;text-align:right;font-size:14px;font-weight:700;color:<?= $s['due']>0?'#dc2626':'var(--fn-text-sec)' ?>;"><?= $s['due']>0 ? $money($s['due']).' due' : '—' ?></div>
            </div>
          <?php endforeach; endif; ?>
          <div class="note"><i class="ri-information-line"></i> Event ticketing revenue will appear here once the Event Ticketing module is enabled.</div>
        </div>
      </div>

      <!-- Trend -->
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-line-chart-line" style="color:#10b981;font-size:20px;"></i> Collections — Last 3 months</div>
        <div class="ds-card-bd">
          <div class="trend">
            <?php foreach($trend as $t): ?>
              <div class="col">
                <div style="font-size:13px;font-weight:800;color:var(--fn-text-sec);"><?= $t['value']>0 ? '$'.number_format($t['value']/1000,1).'k' : '' ?></div>
                <div class="bar" style="height:<?= (int)round($t['value']/$maxTrend*120) ?>px;"></div>
                <div style="font-size:13px;color:var(--fn-text-sec);font-weight:800;"><?= esc($t['label']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Recent payments -->
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-exchange-dollar-line" style="color:#0284c7;font-size:20px;"></i> Recent Payments</div>
        <?php if(empty($recent)): ?><div class="ds-empty">No payments yet.</div>
        <?php else: foreach($recent as $p): ?>
          <div class="ds-row">
            <span style="width:36px;height:36px;border-radius:11px;background:rgba(16,185,129,0.1);color:#10b981;display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 auto;"><i class="ri-check-line"></i></span>
            <div style="flex:1;min-width:0;">
              <div style="font-weight:800;color:var(--fn-text);"><?= esc($p['student_name'] ?: 'Student') ?></div>
              <div style="font-size:13.5px;color:var(--fn-text-sec);text-transform:capitalize;font-weight:500;"><?= esc(str_replace('_',' ',$p['invoice_type']??'')) ?> &bull; <?= esc($p['method']) ?></div>
            </div>
            <div style="text-align:right;">
              <div style="font-weight:900;color:#10b981;font-size:16px;"><?= $money($p['amount']) ?></div>
              <div style="font-size:13.5px;color:var(--fn-text-sec);"><?= !empty($p['paid_at'])?date('d M',strtotime($p['paid_at'])):'' ?></div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- Sidebar: top outstanding -->
    <div>
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-alarm-warning-line" style="color:#dc2626;font-size:20px;"></i> Top Outstanding</div>
        <?php if(empty($top)): ?><div class="ds-empty">Nothing outstanding. 🎉</div>
        <?php else: foreach($top as $t): ?>
          <a class="ds-row" href="<?= base_url('admin/students/view/'.$t['student_id']) ?>" style="text-decoration:none;color:inherit;">
            <div style="flex:1;min-width:0;">
              <div style="font-weight:800;color:var(--fn-text);"><?= esc($t['student_name'] ?: 'Student') ?></div>
              <div style="font-size:13.5px;color:var(--fn-text-sec);"><?= (int)$t['invoices'] ?> invoice<?= $t['invoices']==1?'':'s' ?></div>
            </div>
            <div style="font-weight:900;color:#dc2626;font-size:16px;"><?= $money($t['due']) ?></div>
          </a>
        <?php endforeach; endif; ?>
      </div>
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-store-2-line" style="color:var(--fn-accent);font-size:20px;"></i> School Resources &amp; Rentals</div>
        <div class="ds-row"><div style="flex:1;font-weight:600;">School Resource sales</div><div style="font-weight:900;color:#10b981;"><?= $money($prod['purchase_rev']) ?></div></div>
        <div class="ds-row"><div style="flex:1;font-weight:600;">School Resource rentals (collected)</div><div style="font-weight:900;color:#10b981;"><?= $money($prod['rental_rev']) ?></div></div>
        <div class="ds-row"><div style="flex:1;font-weight:600;">Active rentals</div><div style="font-weight:800;"><?= (int)$prod['active_rentals'] ?></div></div>
        <div class="ds-row"><div style="flex:1;font-weight:600;">Studio rentals (affiliates)</div><div style="font-weight:900;color:#10b981;"><?= $money($studio['paid_amount'] ?? 0) ?></div></div>
        <div class="ds-row" style="background:var(--fn-card-2);"><a href="<?= base_url('admin/products/reports') ?>" style="color:#0284c7;font-weight:800;font-size:15px;text-decoration:none;display:block;width:100%;text-align:center;">Inventory &amp; school resource reports &rarr;</a></div>
      </div>
    </div>
  </div>
</div>
</div>
<?= $this->include("partials/finance_semester") ?>
<?= $this->endSection() ?>
