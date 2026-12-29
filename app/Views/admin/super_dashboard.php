<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/mobile-dash.css?v=' . @filemtime(FCPATH . 'assets/css/mobile-dash.css')) ?>">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="<?= base_url('assets/js/mobile-charts.js?v=' . @filemtime(FCPATH . 'assets/js/mobile-charts.js')) ?>"></script>

<style>
.sa{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.sl{font-size:12.5px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase;color:#000;display:flex;align-items:center;gap:10px;margin:0 0 14px;}
.sl::after{content:'';flex:1;height:1px;background:#e5e8f2;}

/* Hero */
.hero{background:linear-gradient(135deg,#202328 0%,#0c4a6e 50%,#202328 100%);border-radius:24px;padding:28px 32px;margin-bottom:22px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px;position:relative;overflow:hidden;}
.hero::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 70% 60% at 80% 50%,rgba(125, 211, 252,.3) 0%,transparent 70%);}
.hero-l{position:relative;z-index:1;}
.hero-title{font-size:14px;font-weight:700;color:rgba(255,255,255,.55);text-transform:uppercase;letter-spacing:1.2px;margin-bottom:6px;}
.hero-val{font-size:48px;font-weight:900;color:#fff;line-height:1;margin-bottom:4px;}
.hero-sub{font-size:15px;color:rgba(255,255,255,.45);}
.hero-pills{display:flex;gap:24px;position:relative;z-index:1;flex-wrap:wrap;}
.hero-pill{text-align:center;}
.hero-pv{font-size:24px;font-weight:900;color:#fff;}
.hero-pl{font-size:12px;font-weight:700;color:rgba(255,255,255,.45);text-transform:uppercase;letter-spacing:.8px;margin-top:2px;}

/* KPI grid */
.krow{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;}
@media(max-width:1100px){.krow{grid-template-columns:repeat(2,1fr);}}
@media(max-width:540px){.krow{grid-template-columns:1fr;}}
.kpi{background:#fff;border-radius:18px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);padding:18px 20px 14px;position:relative;overflow:hidden;transition:transform .2s,box-shadow .2s;}
.kpi:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(17, 24, 39,.1);}
.kpi-icon{width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:10px;}
.kpi-val{font-size:30px;font-weight:900;color:#111111;line-height:1;}
.kpi-lbl{font-size:12.5px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-top:4px;}
.kpi-sub{font-size:13px;color:#94a3b8;margin-top:3px;}
.kpi-deco{position:absolute;right:-10px;bottom:-10px;width:64px;height:64px;border-radius:50%;opacity:.07;}

/* Chart card */
.cc{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:22px;}
.cc-hd{padding:14px 18px 11px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;justify-content:space-between;}
.cc-title{font-size:15px;font-weight:800;color:#111111;margin:0;display:flex;align-items:center;gap:7px;}
.cc-sub{font-size:13px;color:#000;margin-top:2px;}
.cc-body{padding:14px 16px 16px;}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:22px;}
.grid-3-1{display:grid;grid-template-columns:1fr 300px;gap:18px;margin-bottom:22px;}
@media(max-width:960px){.grid-2,.grid-3-1{grid-template-columns:1fr;}}

/* Recent schools table */
.sch-row{display:flex;align-items:center;gap:12px;padding:11px 18px;border-bottom:1px solid #f5f6f8;transition:background .12s;}
.sch-row:last-child{border-bottom:none;}
.sch-row:hover{background:#f6f9fc;}
.sch-av{width:36px;height:36px;border-radius:10px;flex-shrink:0;overflow:hidden;background:linear-gradient(135deg,#e0f2fe,#7dd3fc);display:flex;align-items:center;justify-content:center;font-weight:800;color:#0369a1;font-size:16px;}
.badge{border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;display:inline-block;}
.b-active{background:#d1fae5;color:#065f46;}
.b-suspended{background:#fee2e2;color:#b91c1c;}
.b-inactive{background:#f3f4f6;color:#000;}
.b-plan{background:#e0f2fe;color:#0369a1;}
.b-trial{background:#fef3c7;color:#b45309;}

/* Donut legend */
/* V5.7.018 — phone layout for this page's own pieces (shared look lives in mobile-dash.css) */
@media(max-width:600px){
  .sa .krow{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:6px;}
  .sa .krow .ds-kpi{padding:12px 12px 11px;border-radius:20px;background:rgba(255,255,255,.88);border:1px solid rgba(255,255,255,.95);
    box-shadow:0 12px 30px -18px rgba(30,58,138,.35);display:flex;flex-direction:column;align-items:flex-start;gap:0;}
  .sa .krow .ds-kpi > *{max-width:100%;}
  .sa .kpi-val{margin-bottom:4px;}
  .sa .kpi-sub{margin-top:2px;line-height:1.25;}
  .sa .act-hd{display:none!important;}
  .sa .act-row{grid-template-columns:minmax(0,1fr) auto!important;gap:4px 10px!important;padding:12px 15px!important;align-items:start!important;}
  .sa .act-row > :nth-child(2){grid-column:1 / -1;grid-row:1;min-width:0;}
  .sa .act-row > :nth-child(3){grid-column:1;grid-row:2;padding-left:36px;min-width:0;}
  .sa .act-row > :nth-child(1){grid-column:2;grid-row:2;text-align:right;white-space:nowrap;}
  .sa .act-row > :nth-child(4){grid-column:1 / -1;grid-row:3;padding-left:36px;color:var(--text-secondary)!important;}
  .sa .act-row:empty{display:none;}
  .sa .sch-row-m{display:flex!important;flex-wrap:wrap;align-items:center!important;gap:6px 8px!important;padding:12px 15px!important;}
  .sa .sch-row-m > :first-child{flex:0 0 100%;min-width:0;}
  .sa .sch-row-m > :first-child > div:last-child{min-width:0;overflow-wrap:anywhere;}
  .sa .sch-row-m > :nth-child(n+2){padding-left:0;}
  .sa .sch-row-m > :nth-child(2){margin-left:46px;}
  .sa .sch-row-m > :nth-child(4){font-size:13px!important;}
  .sa .sch-row-m > :nth-child(4)::after{content:" students";font-weight:600;color:var(--text-secondary);}
  .sa .sch-row-m > :nth-child(5){margin-left:auto;color:var(--text-secondary)!important;}
  .sa .sch-row-m > :nth-child(5)::before{content:"Renews ";}
  html[data-bs-theme="dark"] .sa .cc > div[style*="border-top:1px solid #f1f2f4"]{border-top-color:rgba(255,255,255,.06)!important;}
  html[data-bs-theme="dark"] .sa .sch-row-m{border-top-color:rgba(255,255,255,.06)!important;}
  html[data-bs-theme="dark"] .sa .sch-row-m > :first-child div, html[data-bs-theme="dark"] .sa .sch-row-m > :nth-child(4){color:var(--text-primary)!important;}
  html[data-bs-theme="dark"] .sa .act-row{border-top-color:rgba(255,255,255,.06)!important;}
  html[data-bs-theme="dark"] .sa .act-row div{color:var(--text-primary)!important;}
  html[data-bs-theme="dark"] .sa .act-row > :nth-child(4), html[data-bs-theme="dark"] .sa .act-row > :nth-child(1){color:var(--text-secondary)!important;}
  html[data-bs-theme="dark"] .sa :is(.dleg-name,.dleg-cnt){color:var(--text-primary)!important;}
  html[data-bs-theme="dark"] .sa .krow .ds-kpi{background:rgba(28,31,37,.82);border-color:rgba(255,255,255,.08);}
  .sa .kpi-icon{width:34px;height:34px;border-radius:50%;font-size:17px;margin-bottom:10px;}
  .sa .kpi-val{font-size:24px;}
  .sa .kpi-lbl{font-size:13px;text-transform:none;letter-spacing:0;font-weight:700;color:var(--text-secondary);}
  .sa .kpi-sub{font-size:12px;}
  .sa .kpi-deco{display:none;}
  .sa .grid-2,.sa .grid-3-1{gap:0;}
  .sa .dleg-row{padding:4px 0;}
}
.dleg{display:flex;flex-direction:column;gap:8px;padding:0 16px 16px;}
.dleg-row{display:flex;align-items:center;gap:8px;}
.dleg-dot{width:9px;height:9px;border-radius:50%;flex-shrink:0;}
.dleg-name{font-size:14px;font-weight:600;color:#374151;flex:1;}
.dleg-cnt{font-size:15px;font-weight:800;color:#111111;}
</style>

<div class="sa mdash">
  <?php
    // V5.7.018 — phone-only header (partials/mobile_hero). The desktop revenue hero is hidden on phones.
    $mShort = static fn ($n) => ($n = (float) $n) >= 1000000 ? '$' . round($n / 1000000, 1) . 'M' : ($n >= 1000 ? '$' . round($n / 1000, 1) . 'K' : '$' . number_format($n, 0));
    $mRenew = (int) ($stats['renewals_due'] ?? 0);
    $mSusp  = (int) ($stats['suspended_schools'] ?? 0);
    if ($mRenew > 0) {
        $mBanner = ['tone' => 'warn', 'icon' => 'ri-refresh-line', 'title' => $mRenew . ' renewal' . ($mRenew === 1 ? '' : 's') . ' due', 'text' => 'Subscriptions coming up for renewal.', 'url' => base_url('admin/subscriptions')];
    } elseif ($mSusp > 0) {
        $mBanner = ['tone' => 'warn', 'icon' => 'ri-pause-circle-line', 'title' => $mSusp . ' suspended school' . ($mSusp === 1 ? '' : 's'), 'text' => 'Review paused tenants.', 'url' => base_url('admin/schools?status=suspended')];
    } else {
        $mBanner = ['tone' => 'ok', 'icon' => 'ri-sparkling-2-fill', 'title' => 'All systems look good', 'text' => 'No renewals due and no suspended schools.'];
    }
    $mHour = (int) date('G');
    echo view('partials/mobile_hero', [
        'pill'     => ['icon' => 'ri-shield-star-line', 'text' => 'NATOPERA Platform'],
        'avatar'   => ['initial' => (string) session()->get('user_name')],
        'greeting' => ($mHour < 12 ? 'Good morning' : ($mHour < 17 ? 'Good afternoon' : 'Good evening')) . ', ' . trim(explode(' ', (string) session()->get('user_name'))[0]),
        'sub'      => 'Platform revenue $' . number_format((float) $stats['revenue_total'], 0) . ' · ' . date('F Y'),
        'stats'    => [
            ['icon' => 'ri-money-dollar-circle-line', 'tone' => 'green', 'value' => $mShort($stats['mrr']), 'label' => 'MRR'],
            ['icon' => 'ri-line-chart-line',          'tone' => 'blue',  'value' => $mShort($stats['arr']), 'label' => 'ARR'],
            ['icon' => 'ri-vip-crown-line',           'tone' => 'sky',   'value' => (int) $stats['active_subs'], 'label' => 'Active plans', 'url' => base_url('admin/subscriptions')],
            ['icon' => 'ri-building-4-line',          'tone' => 'blue',  'value' => (int) $stats['total_schools'], 'label' => 'Schools', 'url' => base_url('admin/schools')],
            ['icon' => 'ri-community-line',           'tone' => 'slate', 'value' => (int) $stats['total_affiliates'], 'label' => 'Affiliates', 'url' => base_url('admin/super-affiliates')],
            ['icon' => 'ri-refresh-line',             'tone' => $mRenew > 0 ? 'amber' : 'slate', 'value' => $mRenew, 'label' => 'Renewals due', 'url' => base_url('admin/subscriptions')],
        ],
        'banner'   => $mBanner,
        'actions'  => [
            ['icon' => 'ri-add-circle-line', 'label' => 'Onboard School', 'url' => base_url('admin/schools/create'), 'primary' => true],
            ['icon' => 'ri-government-line', 'label' => 'All Schools',    'url' => base_url('admin/schools')],
            ['icon' => 'ri-refresh-line',    'label' => 'Subscriptions',  'url' => base_url('admin/subscriptions')],
            ['icon' => 'ri-file-chart-line', 'label' => 'Reports',        'url' => base_url('admin/super-reports')],
        ],
    ]);
  ?>

  <!-- ── Hero ── -->
  <div class="hero md-hide">
    <div class="hero-l">
      <div class="hero-title">Platform Subscription Revenue</div>
      <div class="hero-val">$<?= number_format($stats['revenue_total'], 0) ?></div>
      <div class="hero-sub">MRR $<?= number_format($stats['mrr'], 0) ?> &nbsp;·&nbsp; ARR $<?= number_format($stats['arr'], 0) ?> &nbsp;·&nbsp; <?= date('F Y') ?></div>
    </div>
    <div class="hero-pills">
      <div class="hero-pill"><div class="hero-pv"><?= $stats['total_schools'] ?></div><div class="hero-pl">Schools</div></div>
      <div class="hero-pill"><div class="hero-pv"><?= $stats['total_affiliates'] ?></div><div class="hero-pl">Affiliates</div></div>
      <div class="hero-pill"><div class="hero-pv"><?= $stats['active_subs'] ?></div><div class="hero-pl">Active Plans</div></div>
      <div class="hero-pill"><div class="hero-pv"><?= $stats['renewals_due'] ?></div><div class="hero-pl">Renewals Due</div></div>
    </div>
  </div>

  <!-- ── Schools ── -->
  <p class="sl"><i class="ri-building-4-line"></i> Schools</p>
  <div class="krow">
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#e0f2fe;color:#0369a1;"><i class="ri-building-4-line"></i></div>
      <div class="kpi-val"><?= $stats['total_schools'] ?></div>
      <div class="kpi-lbl">Total Schools</div>
      <div class="kpi-deco" style="background:#0284c7;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-checkbox-circle-line"></i></div>
      <div class="kpi-val" style="color:#059669;"><?= $stats['active_schools'] ?></div>
      <div class="kpi-lbl">Active Schools</div>
      <div class="kpi-deco" style="background:#059669;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#fef3c7;color:#d97706;"><i class="ri-flag-line"></i></div>
      <div class="kpi-val" style="color:#d97706;"><?= $stats['trial_schools'] ?></div>
      <div class="kpi-lbl">Trial / Free</div>
      <div class="kpi-sub">On free plan</div>
      <div class="kpi-deco" style="background:#d97706;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="ri-pause-circle-line"></i></div>
      <div class="kpi-val" style="color:#ef4444;"><?= $stats['suspended_schools'] ?></div>
      <div class="kpi-lbl">Suspended</div>
      <div class="kpi-deco" style="background:#ef4444;"></div>
    </div>
  </div>

  <!-- ── Affiliates ── -->
  <p class="sl"><i class="ri-community-line"></i> Affiliates</p>
  <div class="krow">
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#f1f5f9;color:#475569;"><i class="ri-community-line"></i></div>
      <div class="kpi-val"><?= $stats['total_affiliates'] ?></div>
      <div class="kpi-lbl">Total Affiliates</div>
      <div class="kpi-deco" style="background:#475569;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-checkbox-circle-line"></i></div>
      <div class="kpi-val" style="color:#059669;"><?= $stats['active_affiliates'] ?></div>
      <div class="kpi-lbl">Active Affiliates</div>
      <div class="kpi-deco" style="background:#059669;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#fef3c7;color:#d97706;"><i class="ri-flag-line"></i></div>
      <div class="kpi-val" style="color:#d97706;"><?= $stats['trial_affiliates'] ?></div>
      <div class="kpi-lbl">Trial / Free</div>
      <div class="kpi-sub">On free plan</div>
      <div class="kpi-deco" style="background:#d97706;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="ri-pause-circle-line"></i></div>
      <div class="kpi-val" style="color:#ef4444;"><?= $stats['suspended_affiliates'] ?></div>
      <div class="kpi-lbl">Suspended</div>
      <div class="kpi-deco" style="background:#ef4444;"></div>
    </div>
  </div>

  <!-- ── Subscriptions ── -->
  <p class="sl"><i class="ri-refresh-line"></i> Subscriptions</p>
  <div class="krow">
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-vip-crown-line"></i></div>
      <div class="kpi-val" style="color:#059669;"><?= $stats['active_subs'] ?></div>
      <div class="kpi-lbl">Active</div>
      <div class="kpi-deco" style="background:#059669;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="ri-close-circle-line"></i></div>
      <div class="kpi-val" style="color:#ef4444;"><?= $stats['expired_subs'] ?></div>
      <div class="kpi-lbl">Expired</div>
      <div class="kpi-deco" style="background:#ef4444;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#fef3c7;color:#d97706;"><i class="ri-time-line"></i></div>
      <div class="kpi-val" style="color:#d97706;"><?= $stats['renewals_due'] ?></div>
      <div class="kpi-lbl">Renewals Due</div>
      <div class="kpi-sub">Expiring ≤30 days</div>
      <div class="kpi-deco" style="background:#d97706;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#e0f2fe;color:#0284c7;"><i class="ri-add-circle-line"></i></div>
      <div class="kpi-val" style="color:#0284c7;"><?= $stats['new_subs_month'] ?></div>
      <div class="kpi-lbl">New This Month</div>
      <div class="kpi-deco" style="background:#0284c7;"></div>
    </div>
  </div>

  <!-- ── Revenue ── -->
  <p class="sl"><i class="ri-money-dollar-circle-line"></i> Subscription Revenue</p>
  <div class="krow">
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#dcfce7;color:#16a34a;"><i class="ri-money-dollar-circle-line"></i></div>
      <div class="kpi-val" style="color:#16a34a;">$<?= number_format($stats['mrr'], 0) ?></div>
      <div class="kpi-lbl">MRR</div>
      <div class="kpi-sub">Monthly recurring</div>
      <div class="kpi-deco" style="background:#16a34a;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#fff7ed;color:#ea580c;"><i class="ri-bar-chart-grouped-line"></i></div>
      <div class="kpi-val" style="color:#ea580c;">$<?= number_format($stats['arr'], 0) ?></div>
      <div class="kpi-lbl">ARR</div>
      <div class="kpi-sub">Annual recurring (MRR×12)</div>
      <div class="kpi-deco" style="background:#ea580c;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-arrow-up-circle-line"></i></div>
      <div class="kpi-val" style="color:#059669;"><?= $stats['upgrades'] ?></div>
      <div class="kpi-lbl">Plan Upgrades</div>
      <div class="kpi-sub">This month</div>
      <div class="kpi-deco" style="background:#059669;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="ri-arrow-down-circle-line"></i></div>
      <div class="kpi-val" style="color:#ef4444;"><?= $stats['downgrades'] ?></div>
      <div class="kpi-lbl">Plan Downgrades</div>
      <div class="kpi-sub">This month</div>
      <div class="kpi-deco" style="background:#ef4444;"></div>
    </div>
  </div>

  <!-- ── Charts row 1: Subscription Growth + Monthly Revenue ── -->
  <div class="grid-2">
    <div class="cc">
      <div class="cc-hd">
        <div>
          <h6 class="cc-title"><i class="ri-line-chart-line" style="color:#0369a1;"></i> Subscription Growth</h6>
          <p class="cc-sub">New subscriptions per month (12 months)</p>
        </div>
      </div>
      <div class="cc-body"><canvas id="subGrowthChart" height="110"></canvas></div>
    </div>
    <div class="cc">
      <div class="cc-hd">
        <div>
          <h6 class="cc-title"><i class="ri-bar-chart-line" style="color:#059669;"></i> Monthly Subscription Revenue</h6>
          <p class="cc-sub">Subscription payments collected per month</p>
        </div>
      </div>
      <div class="cc-body"><canvas id="revenueChart" height="110"></canvas></div>
    </div>
  </div>

  <!-- ── Charts row 2: Schools Growth + Affiliates Growth ── -->
  <div class="grid-2">
    <div class="cc">
      <div class="cc-hd">
        <div>
          <h6 class="cc-title"><i class="ri-building-4-line" style="color:#475569;"></i> Schools Growth</h6>
          <p class="cc-sub">New schools registered per month</p>
        </div>
      </div>
      <div class="cc-body"><canvas id="schoolChart" height="110"></canvas></div>
    </div>
    <div class="cc">
      <div class="cc-hd">
        <div>
          <h6 class="cc-title"><i class="ri-community-line" style="color:#0284c7;"></i> Affiliates Growth</h6>
          <p class="cc-sub">New affiliates registered per month</p>
        </div>
      </div>
      <div class="cc-body"><canvas id="affiliateChart" height="110"></canvas></div>
    </div>
  </div>

  <!-- ── Charts row 3: Active vs Expired + Plan Distribution ── -->
  <div class="grid-2">
    <div class="cc">
      <div class="cc-hd">
        <h6 class="cc-title"><i class="ri-donut-chart-line" style="color:#d97706;"></i> Active vs Expired Subscriptions</h6>
      </div>
      <div class="cc-body" style="display:flex;align-items:center;gap:24px;flex-wrap:wrap;">
        <canvas id="aveChart" width="140" height="140" style="max-width:140px;flex-shrink:0;"></canvas>
        <div id="aveLegend" class="dleg" style="padding:0;flex:1;min-width:120px;"></div>
      </div>
    </div>
    <div class="cc">
      <div class="cc-hd">
        <h6 class="cc-title"><i class="ri-donut-chart-line" style="color:#0369a1;"></i> Plan Distribution</h6>
      </div>
      <div class="cc-body" style="display:flex;align-items:center;gap:24px;flex-wrap:wrap;">
        <canvas id="planChart" width="140" height="140" style="max-width:140px;flex-shrink:0;"></canvas>
        <div id="planLegend" class="dleg" style="padding:0;flex:1;min-width:120px;"></div>
      </div>
    </div>
  </div>

  <!-- ── People ── -->
  <p class="sl"><i class="ri-team-line"></i> Platform People</p>
  <div class="krow">
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#e0f2fe;color:#0369a1;"><i class="ri-user-heart-line"></i></div>
      <div class="kpi-val"><?= number_format($people['total_students']) ?></div>
      <div class="kpi-lbl">Active Students</div>
      <div class="kpi-sub">Across all schools</div>
      <div class="kpi-deco" style="background:#0284c7;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#f1f5f9;color:#475569;"><i class="ri-user-star-line"></i></div>
      <div class="kpi-val"><?= number_format($people['total_teachers']) ?></div>
      <div class="kpi-lbl">Active Teachers</div>
      <div class="kpi-sub">Teachers &amp; assistants</div>
      <div class="kpi-deco" style="background:#475569;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#e0f2fe;color:#0284c7;"><i class="ri-parent-line"></i></div>
      <div class="kpi-val"><?= number_format($people['total_parents']) ?></div>
      <div class="kpi-lbl">Parent Accounts</div>
      <div class="kpi-sub">Registered parents</div>
      <div class="kpi-deco" style="background:#0284c7;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-login-circle-line"></i></div>
      <div class="kpi-val" style="color:#059669;"><?= number_format($people['today_logins']) ?></div>
      <div class="kpi-lbl">Today's Logins</div>
      <div class="kpi-sub"><?= date('M j, Y') ?></div>
      <div class="kpi-deco" style="background:#059669;"></div>
    </div>
  </div>

  <!-- ── Student Growth + Login Trend ── -->
  <div class="grid-2">
    <div class="cc">
      <div class="cc-hd">
        <div>
          <h6 class="cc-title"><i class="ri-user-add-line" style="color:#0369a1;"></i> Student Growth</h6>
          <p class="cc-sub">New student registrations per month (platform-wide)</p>
        </div>
      </div>
      <div class="cc-body"><canvas id="studentGrowthChart" height="110"></canvas></div>
    </div>
    <div class="cc">
      <div class="cc-hd">
        <div>
          <h6 class="cc-title"><i class="ri-login-box-line" style="color:#059669;"></i> Daily Login Activity</h6>
          <p class="cc-sub">Platform logins per day (last 30 days)</p>
        </div>
      </div>
      <div class="cc-body"><canvas id="loginTrendChart" height="110"></canvas></div>
    </div>
  </div>

  <!-- ── Recent Activity ── -->
  <p class="sl"><i class="ri-pulse-line"></i> Recent Platform Activity</p>
  <div class="cc" style="margin-bottom:22px;">
    <div class="act-hd" style="padding:9px 18px;background:#f6f9fc;font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;display:grid;grid-template-columns:130px 1fr 120px 90px;gap:10px;">
      <div>Time</div><div>Event</div><div>Organization</div><div>Actor</div>
    </div>
    <?php if (empty($recentActivity)): ?>
      <p style="padding:24px;text-align:center;color:#000;font-size:15px;">No activity recorded yet.</p>
    <?php else: ?>
      <?php
      $actionIcons = [
        'login'=>'ri-login-circle-line','login_failed'=>'ri-error-warning-line','logout'=>'ri-logout-circle-line',
        'student_created'=>'ri-user-add-line','student_updated'=>'ri-user-settings-line',
        'payment_recorded'=>'ri-money-dollar-circle-line','subscription_changed'=>'ri-refresh-line',
        'feature_flag_changed'=>'ri-toggle-line','tenant_archived'=>'ri-archive-line',
        'announcement_posted'=>'ri-megaphone-line','plan_limit_blocked'=>'ri-lock-2-line',
      ];
      $actionColors = [
        'login'=>'#059669','login_failed'=>'#ef4444','logout'=>'#94a3b8',
        'student_created'=>'#0284c7','student_updated'=>'#0284c7',
        'payment_recorded'=>'#059669','subscription_changed'=>'#0ea5e9',
        'feature_flag_changed'=>'#475569','announcement_posted'=>'#d97706',
        'plan_limit_blocked'=>'#ef4444',
      ];
      foreach ($recentActivity as $ev):
        $ico = $actionIcons[$ev['action']] ?? 'ri-radio-button-line';
        $clr = $actionColors[$ev['action']] ?? '#000';
        $ts  = strtotime($ev['created_at']);
        $age = time() - $ts;   // a row stamped in another timezone can land in the future — never show "-5m ago"
        $ago = $age < 60 ? 'just now' : ($age < 3600 ? round($age / 60) . 'm ago' : date('M j, g:ia', $ts));
      ?>
      <div class="act-row" style="display:grid;grid-template-columns:130px 1fr 120px 90px;gap:10px;align-items:center;padding:9px 18px;border-top:1px solid #f1f2f4;transition:background .12s;" onmouseover="this.style.background='#f6f9fc'" onmouseout="this.style.background=''">
        <div style="font-size:13px;color:#000;font-variant-numeric:tabular-nums;"><?= $ago ?></div>
        <div style="display:flex;align-items:center;gap:8px;">
          <div style="width:28px;height:28px;border-radius:8px;background:<?= $clr ?>18;color:<?= $clr ?>;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;">
            <i class="<?= $ico ?>"></i>
          </div>
          <div>
            <div style="font-size:14px;font-weight:700;color:#111111;"><?= esc(ucwords(str_replace('_',' ',$ev['action']))) ?></div>
            <?php if (!empty($ev['description'])): ?>
              <div style="font-size:13px;color:#000;"><?= esc(mb_substr($ev['description'],0,72)) ?></div>
            <?php endif; ?>
          </div>
        </div>
        <div style="font-size:13px;color:#374151;font-weight:600;"><?= esc($ev['tenant_name'] ?? '—') ?></div>
        <div style="font-size:13px;color:#000;"><?= esc($ev['actor_name'] ?? '—') ?></div>
      </div>
      <?php endforeach; ?>
      <div style="padding:10px 18px;border-top:1px solid #f1f2f4;text-align:right;">
        <a href="<?= base_url('admin/activity') ?>" style="font-size:14px;font-weight:700;color:#0369a1;text-decoration:none;">View full activity timeline →</a>
      </div>
    <?php endif; ?>
  </div>

  <!-- ── Recent Schools ── -->
  <p class="sl"><i class="ri-building-4-line"></i> Recently Registered Schools</p>
  <div class="cc" style="margin-bottom:0;">
    <?php if (empty($recentSchools)): ?>
      <p style="padding:28px;text-align:center;color:#000;font-size:15px;">No schools registered yet.</p>
    <?php else: ?>
      <div class="act-hd" style="display:grid;grid-template-columns:1fr 120px 80px 100px 100px;gap:10px;padding:9px 18px;background:#f6f9fc;font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;">
        <div>School</div><div>Plan</div><div>Status</div><div>Students</div><div>Renewal</div>
      </div>
      <?php foreach ($recentSchools as $s): ?>
      <div class="sch-row-m" style="display:grid;grid-template-columns:1fr 120px 80px 100px 100px;gap:10px;align-items:center;padding:11px 18px;border-top:1px solid #f1f2f4;transition:background .12s;" onmouseover="this.style.background='#f6f9fc'" onmouseout="this.style.background=''">
        <div style="display:flex;align-items:center;gap:10px;">
          <div class="sch-av">
            <?php if (!empty($s['logo']) && file_exists(FCPATH.$s['logo'])): ?>
              <img src="<?= base_url($s['logo']) ?>" width="36" height="36" style="object-fit:cover;" alt="">
            <?php else: ?>
              <?= strtoupper(substr($s['name'],0,1)) ?>
            <?php endif; ?>
          </div>
          <div>
            <div style="font-size:15px;font-weight:700;color:#111111;"><?= esc($s['name']) ?></div>
            <div style="font-size:13px;color:#000;"><?= esc($s['email']) ?></div>
          </div>
        </div>
        <div><?php if(!empty($s['plan_name'])): ?><span class="ds-badge b-plan"><?= esc($s['plan_name']) ?></span><?php else: ?><span style="color:#94a3b8;font-size:13px;">—</span><?php endif; ?></div>
        <div><span class="ds-badge b-<?= $s['status'] === 'active' ? 'active' : ($s['status'] === 'suspended' ? 'suspended' : 'inactive') ?>"><?= ucfirst($s['status']) ?></span></div>
        <div style="font-size:15px;font-weight:700;color:#111111;"><?= (int)$s['student_count'] ?></div>
        <div style="font-size:13px;color:#000;"><?= !empty($s['plan_expires_at']) ? date('d M Y', strtotime($s['plan_expires_at'])) : '—' ?></div>
      </div>
      <?php endforeach; ?>
      <div style="padding:12px 18px;border-top:1px solid #f1f2f4;text-align:right;">
        <a href="<?= base_url('admin/schools') ?>" style="font-size:14px;font-weight:700;color:#0369a1;text-decoration:none;">View all schools →</a>
      </div>
    <?php endif; ?>
  </div>

</div>

<script>
(function(){
  const P='#0ea5e9',PK='#475569',BL='#0284c7',AM='#d97706',GR='#059669',OR='#ea580c',RD='#ef4444';
  const COLORS=[P,PK,AM,BL,GR,OR,RD,'#0ea5e9'];

  /* V5.8.300 — phones draw modern charts (mobile-charts.js) into the card body; desktop keeps Chart.js */
  const PH=!!(window.MC&&MC.on);
  const host=id=>{const c=document.getElementById(id);if(!c)return null;const b=c.closest('.cc-body');b.classList.add('mc-host');return b;};
  const usd=v=>'$'+Math.round(v).toLocaleString('en-US');
  // one point per month for the last 12 months (the queries only return months that have rows); headline = 12-month total
  const phTrend=(id,rows,color,name,period)=>{const r=MC.months(rows,12);MC.trend(host(id),{rows:r,color,name,period,head:MC.sum(r).toLocaleString('en-US'),chip:false});};

  function mkLine(id,labels,data,color,fillColor){
    const ctx=document.getElementById(id);if(!ctx)return;
    new Chart(ctx,{type:'line',data:{labels,datasets:[{data,borderColor:color,backgroundColor:fillColor,borderWidth:2.5,fill:true,tension:.4,pointBackgroundColor:color,pointRadius:4}]},
    options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{display:false},tooltip:{mode:'index',intersect:false}},
    scales:{x:{grid:{display:false},ticks:{font:{size:11}}},y:{grid:{color:'#f0f1f3'},ticks:{font:{size:11}},beginAtZero:true}}}});
  }
  function mkBar(id,labels,data,color){
    const ctx=document.getElementById(id);if(!ctx)return;
    new Chart(ctx,{type:'bar',data:{labels,datasets:[{data,backgroundColor:color+'22',borderColor:color,borderWidth:2,borderRadius:7,hoverBackgroundColor:color+'44'}]},
    options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{display:false},tooltip:{mode:'index',intersect:false}},
    scales:{x:{grid:{display:false},ticks:{font:{size:11}}},y:{grid:{color:'#f0f1f3'},ticks:{font:{size:11}},beginAtZero:true}}}});
  }
  function mkDonut(id,legId,labels,data,colors){
    const ctx=document.getElementById(id);if(!ctx)return;
    new Chart(ctx,{type:'doughnut',data:{labels,datasets:[{data,backgroundColor:colors,borderWidth:0,hoverOffset:6}]},
    options:{responsive:false,plugins:{legend:{display:false}},cutout:'68%'}});
    if(!legId)return;
    const leg=document.getElementById(legId);
    labels.forEach((l,i)=>{
      const total=data.reduce((a,b)=>a+b,0);
      const pct=total>0?Math.round(data[i]/total*100):0;
      leg.innerHTML+=`<div class="dleg-row"><span class="dleg-dot" style="background:${colors[i]};"></span><span class="dleg-name">${l}</span><span class="dleg-cnt">${data[i]} <span style="font-size:12px;color:#94a3b8;">(${pct}%)</span></span></div>`;
    });
  }

  /* Subscription Growth */
  const sg=<?= $subGrowthChart ?>;
  if(PH) phTrend('subGrowthChart',sg,'#0ea5e9','New subscriptions','new subscriptions in the last 12 months'); else
  mkLine('subGrowthChart',sg.map(r=>r.label),sg.map(r=>+r.total),P,P+'18');

  /* Monthly Revenue */
  const rv=<?= $revenueChart ?>;
  if(PH) {const r=MC.months(rv,12);MC.bars(host('revenueChart'),{rows:r,color:'#16a34a',fmt:usd,name:'Collected',head:usd(MC.sum(r)),sub:'collected in the last 12 months',chip:false});} else
  mkBar('revenueChart',rv.map(r=>r.label),rv.map(r=>parseFloat(r.total)),GR);

  /* Schools Growth */
  const sc=<?= $schoolChart ?>;
  if(PH) phTrend('schoolChart',sc,'#2563eb','New schools','new schools in the last 12 months'); else
  mkLine('schoolChart',sc.map(r=>r.label),sc.map(r=>+r.total),PK,PK+'18');

  /* Affiliates Growth */
  const af=<?= $affiliateChart ?>;
  if(PH) phTrend('affiliateChart',af,'#0284c7','New affiliates','new affiliates in the last 12 months'); else
  mkLine('affiliateChart',af.map(r=>r.label),af.map(r=>+r.total),BL,BL+'18');

  /* Student Growth */
  const stg=<?= $studentGrowthChart ?>;
  if(PH) phTrend('studentGrowthChart',stg,'#6366f1','New students','new students in the last 12 months'); else
  mkLine('studentGrowthChart',stg.map(r=>r.label),stg.map(r=>+r.total),P,P+'18');

  /* Login Trend */
  const lt=<?= $loginTrendChart ?>;
  if(PH) {const r=MC.days(lt,30,'day','logins');MC.bars(host('loginTrendChart'),{rows:r,color:'#0ea5e9',name:'Logins',head:MC.sum(r).toLocaleString('en-US'),sub:'logins in the last 30 days',chip:false});} else
  mkBar('loginTrendChart',lt.map(r=>r.day),lt.map(r=>+r.logins),GR);

  /* Active vs Expired */
  const ave=<?= $activeVsExp ?>;
  if(PH){const tot=(+ave.active||0)+(+ave.expired||0)+(+ave.cancelled||0);
    MC.gauge(host('aveChart'),{labels:['Active','Expired','Cancelled'],vals:[ave.active,ave.expired,ave.cancelled],colors:['#16a34a','#ef4444','#94a3b8'],
      top:(tot?Math.round(100*(+ave.active||0)/tot):0)+'%',sub:'active of '+tot.toLocaleString('en-US')+' subscriptions'});}
  else mkDonut('aveChart','aveLegend',['Active','Expired','Cancelled'],[ave.active,ave.expired,ave.cancelled],[GR,RD,'#94a3b8']);

  /* Plan Distribution */
  const pd=<?= $planDist ?>;
  if(PH){const tot=pd.reduce((a,p)=>a+(+p.tenant_count||0),0);
    MC.ranked(host('planChart'),{rows:pd.map(p=>({name:p.plan_name,value:+p.tenant_count,note:(tot?Math.round(100*(+p.tenant_count||0)/tot):0)+'% of schools'})),empty:'No plans assigned yet'});
  } else if(pd.length){
    mkDonut('planChart','planLegend',pd.map(p=>p.plan_name),pd.map(p=>+p.tenant_count),COLORS);
  } else {
    document.getElementById('planChart').closest('.cc-body').innerHTML='<p style="text-align:center;color:#000;font-size:14px;padding:20px 0;">No plans assigned yet</p>';
  }
})();
</script>

<?= $this->endSection() ?>
