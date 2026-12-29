<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Affiliate Billing — school-side dashboard (V6.9.000 card layout).
 *
 * Same data, same actions, same calculations as before: every figure is read
 * from the invoice's OWN snapshot via AffiliateBillingCalculator::invoiceBasis()
 * and never recomputed here. Delete is offered only where
 * AffiliateBillingInvoiceModel::deletableReason() allows and the server
 * re-applies that rule on submit. Generate / Additional / Settings / Reports,
 * the four filters, pending-payment approvals and the pager are all unchanged
 * in behaviour — only the presentation is new: invoice cards instead of a
 * 12-column table, a richer KPI row, and a by-affiliate strip that doubles as
 * a filter.
 */
$mShort = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$mLong  = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$period = fn(array $r): string => $mShort[(int) $r['billing_month']] . ' ' . (int) $r['billing_year'];
$usd    = fn($v): string => '$' . number_format((float) $v, 2);
$dS     = fn(?string $d): string => $d ? date('M d, Y', strtotime($d)) : '—';
$status = fn(string $s): string => ucfirst(str_replace('_', ' ', $s));
$today  = strtotime('today');
$canDelete = session()->get('user_role') === 'school_admin';   // mirrors the controller gate
$typeChip = [
    'per_student'     => ['#e0f2fe', '#075985', 'ri-group-line'],
    'percent_revenue' => ['#e0f2fe', '#0369a1', 'ri-percent-line'],
    'fixed'           => ['#fef3c7', '#92400e', 'ri-lock-2-line'],
    'custom'          => ['#f1f5f9', '#334155', 'ri-edit-2-line'],
];
$stats += ['pending_count' => 0, 'partial_count' => 0, 'overdue_count' => 0, 'paid_count' => 0, 'outstanding' => 0, 'paid_this_month' => 0, 'invoiced_this_month' => 0];
$activeAff = (string) ($filters['affiliate_id'] ?? '');
$hasFilter = $activeAff !== '' || ($filters['status'] ?? '') !== '' || ($filters['year'] ?? '') !== '' || ($filters['month'] ?? '') !== '';
$qs = fn(array $over) => http_build_query(array_filter(array_merge([
    'affiliate' => $filters['affiliate_id'], 'status' => $filters['status'], 'year' => $filters['year'], 'month' => $filters['month']], $over), fn($v) => $v !== '' && $v !== null));
?>
<style>
:root {
  --ab-bg: var(--bg-primary, #f5f6f8); --ab-card: var(--bg-card, #fff); --ab-card-2: var(--bg-card-2, #f8fafc);
  --ab-text: var(--text-primary, #111111); --ab-text-sec: var(--text-secondary, #6b7280); --ab-muted: var(--text-faint, #9ca3af);
  --ab-border: var(--border-color, #e5e7eb); --ab-accent: var(--accent, #0ea5e9); --ab-hover: var(--bg-hover, #f9fafb);
}
.ab-wrap { font-family: inherit; background: var(--ab-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--ab-text); }
.ab-wrap * { box-sizing: border-box; }

/* ── Header ─────────────────────────────────────────────────────────────── */
.ab-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 20px; flex-wrap: wrap; gap: 14px; }
.ab-header h1 { font-size: 28px; font-weight: 900; margin: 0 0 4px; letter-spacing: -.4px; display: flex; align-items: center; gap: 10px; }
.ab-header p { font-size: 15.5px; color: var(--ab-text-sec); margin: 0; font-weight: 500; }
.ab-header-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.ab-btn { display: inline-flex; align-items: center; gap: 7px; border-radius: 11px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; transition: .18s; font-family: inherit; border: 1.5px solid transparent; white-space: nowrap; line-height: 1; }
.ab-btn i { font-size: 17px; }
.ab-btn-primary { background: linear-gradient(135deg, #0284c7, #38bdf8); color: #fff; box-shadow: 0 4px 14px rgba(2,132,199,.25); }
.ab-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(2,132,199,.35); }
.ab-btn-secondary { background: var(--ab-card); color: var(--ab-text); border-color: var(--ab-border); }
.ab-btn-secondary:hover { border-color: var(--ab-accent); color: var(--ab-accent); transform: translateY(-1px); }

/* ── Alerts ─────────────────────────────────────────────────────────────── */
.ab-alert { border-radius: 14px; padding: 13px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 18px; display: flex; align-items: center; gap: 10px; border: 1px solid; }
.ab-alert-ok  { background: #d1fae5; border-color: #86efac; color: #065f46; }
.ab-alert-err { background: #fee2e2; border-color: #fca5a5; color: #b91c1c; }

/* ── KPIs ───────────────────────────────────────────────────────────────── */
.ab-kpis { display: grid; grid-template-columns: repeat(6, 1fr); gap: 12px; margin-bottom: 18px; }
.ab-kpi { background: var(--ab-card); border-radius: 16px; border: 1px solid var(--ab-border); padding: 14px 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 4px 14px rgba(0,0,0,.02); transition: transform .2s, box-shadow .2s; min-width: 0; }
.ab-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,.06); }
.ab-kpi-ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; flex: 0 0 auto; }
.ab-kpi-val { font-size: 23px; font-weight: 900; line-height: 1.05; letter-spacing: -.3px; font-variant-numeric: tabular-nums; white-space: nowrap; }
.ab-kpi-lbl { font-size: 12.5px; font-weight: 800; color: var(--ab-text-sec); text-transform: uppercase; letter-spacing: .5px; margin-top: 3px; white-space: nowrap; }
.ab-kpi-sub { font-size: 13px; color: var(--ab-muted); font-weight: 600; margin-top: 2px; }
.ab-kpi.hero { grid-column: span 2; background: linear-gradient(135deg, #111827, #0c4a6e); border-color: transparent; color: #fff; }
.ab-kpi.hero .ab-kpi-ic { background: rgba(255,255,255,.14); color: #fff; }
.ab-kpi.hero .ab-kpi-val { font-size: 30px; }
.ab-kpi.hero .ab-kpi-lbl, .ab-kpi.hero .ab-kpi-sub { color: rgba(255,255,255,.72); }

/* ── Cards ──────────────────────────────────────────────────────────────── */
.ab-card { background: var(--ab-card); border-radius: 20px; border: 1px solid var(--ab-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.03); margin-bottom: 18px; }
.ab-card-hd { padding: 15px 20px; border-bottom: 1px solid var(--ab-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
.ab-card-title { font-size: 17.5px; font-weight: 900; margin: 0; display: flex; align-items: center; gap: 9px; }
.ab-card-title i { color: var(--ab-accent); font-size: 20px; }
.ab-count { font-size: 13px; font-weight: 800; color: var(--ab-text-sec); background: var(--ab-card-2); border: 1px solid var(--ab-border); border-radius: 20px; padding: 3px 10px; }

/* pending approvals — compact rows */
.ab-pend { display: flex; flex-direction: column; }
.ab-pend-row { display: flex; align-items: center; gap: 14px; padding: 12px 20px; border-bottom: 1px solid var(--ab-border); flex-wrap: wrap; }
.ab-pend-row:last-child { border-bottom: none; }
.ab-pend-ic { width: 38px; height: 38px; border-radius: 11px; background: #fef3c7; color: #b45309; display: grid; place-items: center; font-size: 19px; flex: 0 0 auto; }
.ab-pend-main { flex: 1 1 260px; min-width: 0; }
.ab-pend-main b { font-size: 16px; display: block; }
.ab-pend-main span { font-size: 14px; color: var(--ab-text-sec); font-weight: 600; }
.ab-pend-amt { font-size: 20px; font-weight: 900; font-variant-numeric: tabular-nums; white-space: nowrap; }
.ab-pend-act { display: flex; gap: 6px; }

/* by-affiliate strip */
.ab-affs { display: flex; gap: 10px; overflow-x: auto; padding: 14px 20px; -webkit-overflow-scrolling: touch; }
.ab-aff { flex: 0 0 auto; min-width: 210px; background: var(--ab-card-2); border: 1.5px solid var(--ab-border); border-radius: 14px; padding: 11px 14px; text-decoration: none; color: var(--ab-text); transition: .15s; }
.ab-aff:hover { border-color: var(--ab-accent); transform: translateY(-1px); }
.ab-aff.active { border-color: var(--ab-accent); background: #f0f9ff; box-shadow: 0 0 0 3px rgba(14, 165, 233,.12); }
.ab-aff b { display: block; font-size: 15.5px; font-weight: 900; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 230px; }
.ab-aff .m { font-size: 19px; font-weight: 900; margin-top: 4px; font-variant-numeric: tabular-nums; color: #b45309; }
.ab-aff .m.clear { color: #059669; }
.ab-aff .s { font-size: 13px; color: var(--ab-muted); font-weight: 700; margin-top: 2px; white-space: nowrap; }
.ab-aff.all { background: var(--ab-card); }

/* filters */
.ab-filters { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; padding: 14px 20px; border-bottom: 1px solid var(--ab-border); background: var(--ab-card-2); }
.ab-field { display: flex; flex-direction: column; gap: 5px; min-width: 140px; flex: 1 1 140px; }
.ab-field label { font-size: 12.5px; font-weight: 800; color: var(--ab-text-sec); text-transform: uppercase; letter-spacing: .5px; }
.ab-field select { width: 100%; padding: 9px 34px 9px 12px; border: 1.5px solid var(--ab-border); border-radius: 11px; font-size: 15px; font-family: inherit; outline: none; background: var(--ab-card) url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%239a97ad' stroke-width='2.5'><path d='M6 9l6 6 6-6'/></svg>") no-repeat right 12px center; color: var(--ab-text); appearance: none; -webkit-appearance: none; transition: .18s; cursor: pointer; }
.ab-field select:focus { border-color: var(--ab-accent); box-shadow: 0 0 0 3px rgba(14, 165, 233,.12); }
.ab-filter-actions { display: flex; gap: 8px; align-items: center; }
.ab-btn-filter { background: var(--accent-grad); color: #fff; box-shadow: 0 4px 12px rgba(17,17,17,.22); }
.ab-btn-filter:hover { transform: translateY(-1px); }
.ab-btn-reset { color: var(--ab-text-sec); background: transparent; border-color: transparent; padding: 10px 12px; }
.ab-btn-reset:hover { color: var(--ab-text); background: var(--ab-card); }

/* invoice cards */
.ab-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(420px, 1fr)); gap: 14px; padding: 16px 20px; }
.ab-inv { background: var(--ab-card); border: 1px solid var(--ab-border); border-radius: 16px; display: flex; flex-direction: column; overflow: hidden; transition: transform .18s, box-shadow .18s; }
.ab-inv:hover { transform: translateY(-2px); box-shadow: 0 10px 26px rgba(0,0,0,.07); }
.ab-inv-hd { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding: 14px 16px 10px; }
.ab-inv-no { font-weight: 900; color: #0284c7; text-decoration: none; font-size: 17px; letter-spacing: -.2px; }
.ab-inv-no:hover { text-decoration: underline; }
.ab-sub { font-size: 13.5px; color: var(--ab-muted); font-weight: 600; margin-top: 3px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.ab-kind { font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .4px; border-radius: 5px; padding: 2px 6px; background: var(--ab-card-2); color: var(--ab-text-sec); border: 1px solid var(--ab-border); }
.ab-kind.manual { background: #fff7ed; color: #c2410c; border-color: #fed7aa; }
.ab-aff-name { font-size: 15.5px; font-weight: 800; padding: 0 16px 8px; }
.ab-aff-name a { color: var(--ab-text); text-decoration: none; } .ab-aff-name a:hover { color: var(--ab-accent); }
.ab-sem { margin: 0 16px 10px; border-radius: 11px; padding: 8px 11px; background: #f0f9ff; border: 1px solid #bae6fd; font-size: 14px; color: #0c4a6e; display: flex; gap: 8px; align-items: center; }
.ab-sem i { font-size: 17px; color: #075985; flex: 0 0 auto; }
.ab-sem b { font-weight: 800; }
.ab-sem .r { margin-left: auto; white-space: nowrap; color: #075985; font-weight: 700; }
.ab-sem.na { background: #fff7ed; border-color: #fed7aa; color: #9a3412; } .ab-sem.na i { color: #c2410c; }
.ab-sem.none { background: var(--ab-card-2); border-color: var(--ab-border); color: var(--ab-text-sec); } .ab-sem.none i { color: var(--ab-muted); }
.ab-basis { display: flex; align-items: center; gap: 8px; padding: 0 16px 10px; flex-wrap: wrap; }
.ab-chip { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .3px; border-radius: 6px; padding: 4px 9px; white-space: nowrap; display: inline-flex; align-items: center; gap: 5px; }
.ab-val { font-weight: 700; font-size: 15px; font-variant-numeric: tabular-nums; }
.ab-money { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; padding: 0 16px 10px; }
.ab-money div { background: var(--ab-card-2); border: 1px solid var(--ab-border); border-radius: 11px; padding: 8px 10px; min-width: 0; }
.ab-money .k { font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .5px; color: var(--ab-muted); }
.ab-money .v { font-size: 17px; font-weight: 900; margin-top: 2px; font-variant-numeric: tabular-nums; white-space: nowrap; }
.ab-money .paid .v { color: #059669; } .ab-money .due .v { color: #b45309; } .ab-money .due.late .v { color: #dc2626; } .ab-money .due.settled .v { color: #059669; }
.ab-bar { height: 6px; border-radius: 4px; background: var(--ab-border); margin: 0 16px 10px; overflow: hidden; }
.ab-bar > span { display: block; height: 100%; border-radius: 4px; background: linear-gradient(90deg, #10b981, #34d399); }
.ab-bar.full > span { background: linear-gradient(90deg, #059669, #10b981); }
.ab-inv-ft { margin-top: auto; border-top: 1px solid var(--ab-border); background: var(--ab-card-2); padding: 10px 14px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.ab-due { font-size: 14px; font-weight: 700; color: var(--ab-text-sec); white-space: nowrap; }
.ab-due.late { color: #dc2626; font-weight: 800; }
.ab-badge { border-radius: 20px; padding: 4px 11px 4px 9px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
.ab-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .85; }
.b-paid { background: #d1fae5; color: #065f46; } .b-overdue { background: #fee2e2; color: #991b1b; } .b-partially_paid { background: #fef3c7; color: #92400e; }
.b-pending { background: #e0f2fe; color: #0369a1; } .b-cancelled { background: #f1f5f9; color: #475569; } .b-pending_verification { background: #fef3c7; color: #92400e; }
.ab-actions { display: inline-flex; gap: 6px; align-items: center; }
.act-btn { display: inline-flex; align-items: center; justify-content: center; gap: 5px; height: 30px; min-width: 30px; padding: 0 9px; border-radius: 9px; font-size: 14px; border: none; cursor: pointer; text-decoration: none; transition: .15s; font-family: inherit; font-weight: 800; line-height: 1; white-space: nowrap; }
.act-btn i { font-size: 16px; }
.act-view { background: #e0f2fe; color: #0369a1; } .act-view:hover { background: #bae6fd; }
.act-analytics { background: #e0f2fe; color: #075985; } .act-analytics:hover { background: #bae6fd; }
.act-del { background: #fee2e2; color: #b91c1c; } .act-del:hover { background: #fecaca; }
.act-del.off { background: var(--ab-card-2); color: var(--ab-muted); cursor: not-allowed; border: 1px solid var(--ab-border); }
.act-ok { background: #d1fae5; color: #065f46; } .act-ok:hover { background: #a7f3d0; }

.ab-empty { text-align: center; padding: 56px 20px; color: var(--ab-text-sec); }
.ab-empty .ic { font-size: 46px; margin-bottom: 12px; opacity: .6; }
.ab-empty p { font-size: 16px; font-weight: 600; margin: 0 0 12px; }
.ab-pager { display: flex; gap: 6px; justify-content: center; padding: 6px 20px 18px; flex-wrap: wrap; }
.ab-pager-btn { display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 12px; border-radius: 10px; font-size: 15px; font-weight: 700; color: var(--ab-text); background: var(--ab-card); border: 1.5px solid var(--ab-border); text-decoration: none; transition: .15s; }
.ab-pager-btn:hover { border-color: var(--ab-accent); color: var(--ab-accent); }
.ab-pager-btn.active { background: var(--ab-accent); color: #fff; border-color: var(--ab-accent); }

/* ── Modals ─────────────────────────────────────────────────────────────── */
.ab-modal-bg { display: none !important; position: fixed !important; inset: 0 !important; background: rgba(15,23,42,.6) !important; backdrop-filter: blur(4px); z-index: 10000 !important; align-items: center !important; justify-content: center !important; padding: 20px !important; }
.ab-modal-bg.show { display: flex !important; }
.ab-modal { background: var(--ab-card); border-radius: 22px; padding: 26px 30px; width: 100%; max-width: 460px; box-shadow: 0 24px 80px rgba(0,0,0,.3); border: 1px solid var(--ab-border); position: relative; font-family: inherit; color: var(--ab-text); }
.ab-modal-title { font-size: 20px; font-weight: 900; margin: 0 0 16px; display: flex; align-items: center; justify-content: space-between; }
.ab-modal-title h3 { margin: 0; font-size: 20px; display: flex; align-items: center; gap: 9px; }
.ab-modal-x { border: none; background: none; font-size: 24px; cursor: pointer; color: var(--ab-text-sec); line-height: 1; }
.ab-modal label { display: block; font-size: 13px; font-weight: 800; color: var(--ab-text-sec); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 6px; }
.ab-modal input, .ab-modal select, .ab-modal textarea { width: 100%; padding: 11px 14px; border: 1.5px solid var(--ab-border); border-radius: 12px; font-size: 15.5px; font-family: inherit; outline: none; background: var(--ab-card-2); color: var(--ab-text); transition: .2s; margin-bottom: 16px; }
.ab-modal textarea { resize: vertical; min-height: 70px; }
.ab-modal input:focus, .ab-modal select:focus, .ab-modal textarea:focus { border-color: var(--ab-accent); background: var(--ab-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,.1); }
.ab-modal-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.ab-modal-row { display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px; }
.ab-modal-cancel { padding: 10px 20px; border-radius: 12px; border: 1.5px solid var(--ab-border); background: var(--ab-card-2); color: var(--ab-text); font-size: 15px; font-weight: 700; cursor: pointer; font-family: inherit; }
.ab-modal-save { padding: 10px 22px; border-radius: 12px; border: none; background: linear-gradient(135deg, #0284c7, #38bdf8); color: #fff; font-size: 15px; font-weight: 800; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 6px; }
.ab-modal-danger { padding: 10px 22px; border-radius: 12px; border: none; background: #dc2626; color: #fff; font-size: 15px; font-weight: 800; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 6px; }
.ab-del-box { background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 12px 14px; font-size: 15px; color: #7f1d1d; margin-bottom: 14px; line-height: 1.5; }
.ab-del-box strong { color: #991b1b; }

@media (max-width: 1200px) { .ab-kpis { grid-template-columns: repeat(3, 1fr); } .ab-kpi.hero { grid-column: span 3; } }
@media (max-width: 900px)  { .ab-grid { grid-template-columns: 1fr; } }
@media (max-width: 760px) {
  .ab-wrap { padding: 14px 12px 60px; }
  .ab-header h1 { font-size: 24px; }
  .ab-header-actions { width: 100%; } .ab-header-actions .ab-btn { flex: 1 1 auto; justify-content: center; padding: 9px 12px; font-size: 14.5px; }
  .ab-kpis { grid-template-columns: repeat(2, 1fr); gap: 8px; } .ab-kpi.hero { grid-column: span 2; }
  .ab-kpi { padding: 12px 13px; gap: 10px; } .ab-kpi-ic { width: 36px; height: 36px; font-size: 18px; } .ab-kpi-val { font-size: 20px; } .ab-kpi.hero .ab-kpi-val { font-size: 26px; }
  .ab-filters { padding: 12px 14px; } .ab-field { min-width: calc(50% - 5px); flex: 1 1 calc(50% - 5px); } .ab-filter-actions { width: 100%; } .ab-filter-actions .ab-btn { flex: 1; justify-content: center; }
  .ab-grid { padding: 12px; gap: 10px; } .ab-money { grid-template-columns: 1fr 1fr 1fr; gap: 6px; } .ab-money .v { font-size: 15.5px; }
  .ab-modal-grid { grid-template-columns: 1fr; } .ab-modal { padding: 20px; }
}
</style>

<div class="ab-wrap">

  <!-- ══ Header ══ -->
  <div class="ab-header">
    <div>
      <h1>Affiliate Billing<?= help_button('admin.affiliate_billing') ?></h1>
      <p>Invoices and payments from your affiliate branches.</p>
    </div>
    <div class="ab-header-actions">
      <a href="<?= base_url('admin/affiliate-billing/settings') ?>" class="ab-btn ab-btn-secondary"><i class="ri-settings-3-line"></i> Billing Settings</a>
      <a href="<?= base_url('admin/affiliate-billing/reports') ?>" class="ab-btn ab-btn-secondary"><i class="ri-file-chart-line"></i> Reports</a>
      <?php /* V4.8.000 — one-off charge (Joining Fee, Event Fee …). Separate from
               "Generate Invoice", which remains the recurring billing run. */ ?>
      <a href="<?= base_url('admin/affiliate-billing/manual') ?>" class="ab-btn ab-btn-secondary"><i class="ri-file-add-line"></i> Additional Invoice</a>
      <button type="button" class="ab-btn ab-btn-primary" onclick="showModal('generateModal')"><i class="ri-add-line"></i> Generate Invoice</button>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?><div class="ab-alert ab-alert-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?><div class="ab-alert ab-alert-err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <?php /* Months inside a billing window that have no invoice yet (normally created by the daily
           affiliate-billing:generate cron). Same rules as the cron; existing invoices are never touched. */ ?>
  <?php if (!empty($missing)): $mCount = array_sum(array_map(static fn ($x) => count($x['months']), $missing)); ?>
  <div class="ab-alert" style="background:#fffbeb;border-color:#fcd34d;color:#92400e;flex-wrap:wrap;">
    <i class="ri-calendar-close-line"></i>
    <span style="flex:1 1 320px;"><?= $mCount ?> billing month<?= $mCount === 1 ? ' is' : 's are' ?> not invoiced yet —
      <?php foreach ($missing as $i => $x): ?><?= $i ? '; ' : '' ?><strong><?= esc($x['name']) ?>:</strong> <?= esc(implode(', ', $x['months'])) ?><?php endforeach; ?></span>
    <form method="post" action="<?= base_url('admin/affiliate-billing/generate-missing') ?>" style="margin:0;" onsubmit="this.querySelector('button').disabled=true;">
      <?= csrf_field() ?>
      <button type="submit" class="ab-btn ab-btn-primary" style="padding:7px 14px;"><i class="ri-magic-line"></i> Generate missing invoice<?= $mCount === 1 ? '' : 's' ?></button>
    </form>
  </div>
  <?php endif; ?>

  <!-- ══ KPIs ══ -->
  <?php $openCount = (int) $stats['pending_count'] + (int) $stats['partial_count'] + (int) $stats['overdue_count']; ?>
  <div class="ab-kpis">
    <div class="ab-kpi hero">
      <div class="ab-kpi-ic"><i class="ri-money-dollar-circle-line"></i></div>
      <div><div class="ab-kpi-val"><?= $usd($stats['outstanding']) ?></div><div class="ab-kpi-lbl">Outstanding</div><div class="ab-kpi-sub"><?= $openCount ?> open invoice<?= $openCount === 1 ? '' : 's' ?> across your affiliates</div></div>
    </div>
    <div class="ab-kpi">
      <div class="ab-kpi-ic" style="background:#e0f2fe;color:#0284c7;"><i class="ri-file-list-3-line"></i></div>
      <div><div class="ab-kpi-val"><?= $usd($stats['invoiced_this_month']) ?></div><div class="ab-kpi-lbl">Invoiced</div><div class="ab-kpi-sub"><?= $mLong[(int) date('n')] ?> <?= date('Y') ?></div></div>
    </div>
    <div class="ab-kpi">
      <div class="ab-kpi-ic" style="background:#d1fae5;color:#059669;"><i class="ri-hand-coin-line"></i></div>
      <div><div class="ab-kpi-val" style="color:#059669;"><?= $usd($stats['paid_this_month']) ?></div><div class="ab-kpi-lbl">Collected</div><div class="ab-kpi-sub">paid invoices due this month</div></div>
    </div>
    <div class="ab-kpi">
      <div class="ab-kpi-ic" style="background:#fef3c7;color:#d97706;"><i class="ri-time-line"></i></div>
      <div><div class="ab-kpi-val" style="color:#d97706;"><?= (int) $stats['pending_count'] + (int) $stats['partial_count'] ?></div><div class="ab-kpi-lbl">Pending</div><div class="ab-kpi-sub"><?= (int) $stats['partial_count'] ?> partially paid</div></div>
    </div>
    <div class="ab-kpi">
      <div class="ab-kpi-ic" style="background:#fee2e2;color:#dc2626;"><i class="ri-error-warning-line"></i></div>
      <div><div class="ab-kpi-val" style="color:<?= (int) $stats['overdue_count'] > 0 ? '#dc2626' : 'var(--ab-muted)' ?>;"><?= (int) $stats['overdue_count'] ?></div><div class="ab-kpi-lbl">Overdue</div><div class="ab-kpi-sub"><?= (int) $stats['paid_count'] ?> paid in total</div></div>
    </div>
  </div>

  <!-- ══ Pending payment approvals ══ -->
  <?php if (!empty($pending)): ?>
  <div class="ab-card">
    <div class="ab-card-hd">
      <h3 class="ab-card-title"><i class="ri-shield-check-line" style="color:#d97706;"></i> Pending Payment Approvals <span class="ab-count"><?= count($pending) ?></span></h3>
      <span class="ab-sub" style="margin:0;">submitted by affiliates — approve to apply to the invoice</span>
    </div>
    <div class="ab-pend">
      <?php foreach ($pending as $p): ?>
        <div class="ab-pend-row">
          <div class="ab-pend-ic"><i class="ri-bank-card-line"></i></div>
          <div class="ab-pend-main">
            <b><?= esc($p['affiliate_name']) ?> · <a href="<?= base_url('admin/affiliate-billing/invoice/' . (int) $p['invoice_id']) ?>" class="ab-inv-no" style="font-size:15.5px;"><?= esc($p['invoice_number']) ?></a></b>
            <span><?= $period($p) ?> · <?= esc($p['payment_method'] ?: 'method not given') ?><?= !empty($p['transaction_id']) ? ' · ref ' . esc($p['transaction_id']) : '' ?> · submitted <?= date('m/d/Y', strtotime($p['created_at'])) ?></span>
          </div>
          <div class="ab-pend-amt"><?= $usd($p['amount']) ?></div>
          <div class="ab-pend-act">
            <form method="post" action="<?= base_url('admin/affiliate-billing/approve-payment/' . (int) $p['id']) ?>" style="display:inline;">
              <?= csrf_field() ?>
              <button type="submit" class="act-btn act-ok" onclick="return confirm('Approve this payment of <?= $usd($p['amount']) ?>?')"><i class="ri-check-line"></i> Approve</button>
            </form>
            <button type="button" class="act-btn act-del" onclick="showModal('reject-<?= (int) $p['id'] ?>')"><i class="ri-close-line"></i> Reject</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php // Reject modals live OUTSIDE the row list (position:fixed must never sit in a hidden/scrolling branch). ?>
  <?php foreach ($pending as $p): ?>
    <div class="ab-modal-bg" id="reject-<?= (int) $p['id'] ?>" onclick="if(event.target===this)closeModals()">
      <div class="ab-modal">
        <div class="ab-modal-title"><h3>Reject Payment</h3><button type="button" class="ab-modal-x" onclick="closeModals()">&times;</button></div>
        <form method="post" action="<?= base_url('admin/affiliate-billing/reject-payment/' . (int) $p['id']) ?>">
          <?= csrf_field() ?>
          <label>Reason (optional)</label>
          <textarea name="review_notes" rows="3" placeholder="Reason for rejection..."></textarea>
          <div class="ab-modal-row">
            <button type="button" class="ab-modal-cancel" onclick="closeModals()">Cancel</button>
            <button type="submit" class="ab-modal-danger">Reject Payment</button>
          </div>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
  <?php endif; ?>

  <!-- ══ Invoices ══ -->
  <div class="ab-card">
    <div class="ab-card-hd">
      <h3 class="ab-card-title"><i class="ri-file-list-3-line"></i> Invoices <span class="ab-count"><?= (int) $total ?> <?= $hasFilter ? 'matching' : 'total' ?></span></h3>
      <?php if ($hasFilter): ?><a href="<?= base_url('admin/affiliate-billing') ?>" class="ab-btn ab-btn-reset" style="padding:6px 10px;"><i class="ri-close-line"></i> Clear filters</a><?php endif; ?>
    </div>

    <?php if (!empty($byAffiliate)): ?>
    <div class="ab-affs">
      <a href="<?= base_url('admin/affiliate-billing' . (($q = $qs(['affiliate' => '', 'page' => ''])) !== '' ? '?' . $q : '')) ?>" class="ab-aff all <?= $activeAff === '' ? 'active' : '' ?>">
        <b><i class="ri-community-line"></i> All affiliates</b>
        <div class="m <?= (float) $stats['outstanding'] > 0.005 ? '' : 'clear' ?>"><?= $usd($stats['outstanding']) ?></div>
        <div class="s"><?= count($byAffiliate) ?> affiliate<?= count($byAffiliate) === 1 ? '' : 's' ?> billed</div>
      </a>
      <?php foreach ($byAffiliate as $ba): $aid = (int) $ba['affiliate_id']; ?>
        <a href="<?= base_url('admin/affiliate-billing?' . $qs(['affiliate' => $aid, 'page' => ''])) ?>" class="ab-aff <?= $activeAff === (string) $aid ? 'active' : '' ?>" title="Show only <?= esc($ba['affiliate_name'], 'attr') ?>">
          <b><?= esc($ba['affiliate_name'] !== '' ? $ba['affiliate_name'] : 'Affiliate #' . $aid) ?></b>
          <div class="m <?= (float) $ba['outstanding'] > 0.005 ? '' : 'clear' ?>"><?= $usd($ba['outstanding']) ?></div>
          <div class="s"><?= (int) $ba['invoices'] ?> invoice<?= (int) $ba['invoices'] === 1 ? '' : 's' ?><?= (int) $ba['overdue'] > 0 ? ' · <span style="color:#dc2626;">' . (int) $ba['overdue'] . ' overdue</span>' : '' ?> · last <?= $ba['last_period'] ? $mShort[(int) substr($ba['last_period'], 5, 2)] . ' ' . substr($ba['last_period'], 0, 4) : '—' ?></div>
        </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="get" class="ab-filters">
      <div class="ab-field">
        <label for="f-aff">Affiliate</label>
        <select name="affiliate" id="f-aff">
          <option value="">All Affiliates</option>
          <?php foreach ($affiliates as $a): ?>
            <option value="<?= (int) $a['id'] ?>" <?= $activeAff === (string) $a['id'] ? 'selected' : '' ?>><?= esc($a['name'] !== '' ? $a['name'] : 'Affiliate #' . $a['id']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="ab-field">
        <label for="f-status">Status</label>
        <select name="status" id="f-status">
          <option value="">All Statuses</option>
          <?php foreach (['pending', 'partially_paid', 'paid', 'overdue', 'cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= ($filters['status'] === $s) ? 'selected' : '' ?>><?= $status($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="ab-field">
        <label for="f-year">Year</label>
        <select name="year" id="f-year">
          <option value="">All Years</option>
          <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 3; $y--): ?>
            <option value="<?= $y ?>" <?= ((string) $filters['year'] === (string) $y) ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="ab-field">
        <label for="f-month">Month</label>
        <select name="month" id="f-month">
          <option value="">All Months</option>
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= ((string) $filters['month'] === (string) $m) ? 'selected' : '' ?>><?= $mLong[$m] ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="ab-filter-actions">
        <button type="submit" class="ab-btn ab-btn-filter"><i class="ri-filter-3-line"></i> Filter</button>
        <a href="<?= base_url('admin/affiliate-billing') ?>" class="ab-btn ab-btn-reset">Reset</a>
      </div>
    </form>

    <?php if (empty($invoices)): ?>
      <div class="ab-empty"><div class="ic">🧾</div><p><?= $hasFilter ? 'No affiliate invoices match these filters.' : 'No affiliate invoices yet.' ?></p>
        <?php if ($hasFilter): ?><a href="<?= base_url('admin/affiliate-billing') ?>" class="ab-btn ab-btn-secondary">Clear filters</a>
        <?php else: ?><button type="button" class="ab-btn ab-btn-primary" onclick="showModal('generateModal')"><i class="ri-add-line"></i> Generate the first invoice</button><?php endif; ?>
      </div>
    <?php else: ?>

      <div class="ab-grid">
      <?php foreach ($invoices as $inv):
          $basis     = \App\Services\AffiliateBillingCalculator::invoiceBasis($inv);
          $total_    = (float) $inv['total_amount']; $paid_ = (float) $inv['amount_paid'];
          $remaining = max(0.0, round($total_ - $paid_, 2));
          $pct       = $total_ > 0 ? min(100, (int) round($paid_ / $total_ * 100)) : 0;
          $dueTs     = strtotime($inv['due_date']);
          $isLate    = $remaining > 0.005 && $dueTs < $today && $inv['status'] !== 'cancelled';
          $lateDays  = $isLate ? (int) floor(($today - $dueTs) / 86400) : 0;
          $semBased  = in_array($inv['billing_type'], ['per_student', 'percent_revenue'], true);
          $semRec    = !empty($inv['semester_name']) || !empty($inv['semester_id']);
          $reason    = \App\Models\AffiliateBillingInvoiceModel::deletableReason($inv);
          [$chipBg, $chipFg, $chipIc] = $typeChip[$inv['billing_type']] ?? $typeChip['custom'];
          $pIdx = (int) ($inv['period_index'] ?? 0); $pMo = (int) ($inv['contract_months'] ?? 0);
      ?>
        <article class="ab-inv">
          <div class="ab-inv-hd">
            <div style="min-width:0;">
              <a href="<?= base_url('admin/affiliate-billing/invoice/' . (int) $inv['id']) ?>" class="ab-inv-no"><?= esc($inv['invoice_number']) ?></a>
              <div class="ab-sub"><span class="ab-kind <?= $inv['invoice_kind'] === 'manual' ? 'manual' : '' ?>"><?= $inv['invoice_kind'] === 'manual' ? 'Additional' : 'Recurring' ?></span>
                <span><i class="ri-calendar-line"></i> <?= $period($inv) ?><?= $semBased && $pIdx > 0 && $pMo > 0 ? ' · month ' . $pIdx . ' of ' . $pMo : '' ?></span>
                <?php if (!empty($inv['description'])): ?><span title="<?= esc($inv['description'], 'attr') ?>"><?= esc(mb_strimwidth($inv['description'], 0, 34, '…')) ?></span><?php endif; ?></div>
            </div>
            <span class="ab-badge b-<?= esc($inv['status'], 'attr') ?>"><?= $status($inv['status']) ?></span>
          </div>
          <div class="ab-aff-name"><a href="<?= base_url('admin/affiliates/view/' . (int) $inv['affiliate_id']) ?>"><i class="ri-building-2-line" style="color:var(--ab-muted);"></i> <?= esc($inv['affiliate_name'] !== '' && $inv['affiliate_name'] !== null ? $inv['affiliate_name'] : 'Affiliate #' . $inv['affiliate_id']) ?></a></div>

          <?php if ($semBased): ?>
            <?php if ($semRec): ?>
              <div class="ab-sem"><i class="ri-calendar-2-line"></i><div><b>Billing Semester:</b> <?= esc($inv['semester_name'] ?: 'Semester #' . (int) $inv['semester_id']) ?></div>
                <?php if (!empty($inv['semester_start_date']) && !empty($inv['semester_end_date'])): ?><div class="r"><?= $dS($inv['semester_start_date']) ?> – <?= $dS($inv['semester_end_date']) ?></div><?php endif; ?></div>
            <?php else: ?>
              <div class="ab-sem na"><i class="ri-calendar-2-line"></i><div><b>Billing Semester:</b> not recorded on this invoice</div></div>
            <?php endif; ?>
          <?php else: ?>
            <div class="ab-sem none"><i class="ri-calendar-2-line"></i><div><?= $inv['billing_type'] === 'fixed' ? 'Fixed amount — contract based, not semester based' : 'Manual invoice — not semester based' ?></div></div>
          <?php endif; ?>

          <div class="ab-basis">
            <span class="ab-chip" style="background:<?= $chipBg ?>;color:<?= $chipFg ?>;"><i class="<?= $chipIc ?>"></i> <?= esc($basis['label']) ?></span>
            <span class="ab-val"><?= esc($basis['value']) ?></span>
          </div>

          <div class="ab-money">
            <div class="total"><div class="k">Total</div><div class="v"><?= $usd($total_) ?></div></div>
            <div class="paid"><div class="k">Paid<?= $pct > 0 ? ' · ' . $pct . '%' : '' ?></div><div class="v"><?= $usd($paid_) ?></div></div>
            <div class="due <?= $inv['status'] === 'cancelled' ? '' : ($remaining > 0.005 ? ($isLate ? 'late' : '') : 'settled') ?>"><div class="k"><?= $inv['status'] === 'cancelled' ? 'Cancelled' : ($remaining > 0.005 ? 'Due' : 'Settled') ?></div><div class="v"><?= $inv['status'] === 'cancelled' ? '—' : $usd($remaining) ?></div></div>
          </div>
          <div class="ab-bar <?= $pct >= 100 ? 'full' : '' ?>"><span style="width:<?= $pct ?>%"></span></div>

          <div class="ab-inv-ft">
            <div class="ab-due <?= $isLate ? 'late' : '' ?>"><i class="ri-time-line"></i> Due <?= date('m/d/Y', $dueTs) ?><?= $isLate ? ' · ' . $lateDays . ' day' . ($lateDays === 1 ? '' : 's') . ' late' : '' ?></div>
            <div class="ab-actions">
              <a href="<?= base_url('admin/affiliate-billing/invoice/' . (int) $inv['id']) ?>" class="act-btn act-view" title="View invoice"><i class="ri-eye-line"></i> View</a>
              <a href="<?= base_url('admin/analytics/affiliate/' . (int) $inv['affiliate_id']) ?>" class="act-btn act-analytics" title="Open this affiliate's analytics"><i class="ri-line-chart-line"></i> Analytics</a>
              <?php if ($canDelete && $reason === null): ?>
                <button type="button" class="act-btn act-del" title="Delete this invoice" onclick="openDelete(<?= (int) $inv['id'] ?>, <?= esc(json_encode($inv['invoice_number']), 'attr') ?>, <?= esc(json_encode($usd($total_)), 'attr') ?>)"><i class="ri-delete-bin-line"></i></button>
              <?php else: ?>
                <span class="act-btn act-del off" title="<?= esc($canDelete ? $reason : 'Only the school admin can delete invoices.', 'attr') ?>"><i class="ri-delete-bin-line"></i></span>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
      </div>

      <?php if ($total > $perPage): $pages = (int) ceil($total / $perPage); ?>
      <div class="ab-pager">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <?php // param names match what index() reads (affiliate, not affiliate_id) ?>
          <a href="?<?= esc($qs(['page' => $i])) ?>" class="ab-pager-btn <?= ($i === $page) ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<!-- ══ Generate Invoice modal (unchanged behaviour) ══ -->
<div class="ab-modal-bg" id="generateModal" onclick="if(event.target===this)closeModals()">
  <div class="ab-modal">
    <div class="ab-modal-title"><h3><i class="ri-add-circle-line" style="color:#0284c7;"></i> Generate Invoice</h3><button type="button" class="ab-modal-x" onclick="closeModals()">&times;</button></div>
    <form method="post" action="<?= base_url('admin/affiliate-billing/generate') ?>">
      <?= csrf_field() ?>
      <label>Affiliate <span style="color:#ef4444;">*</span></label>
      <select name="affiliate_id" required>
        <option value="">Select affiliate...</option>
        <?php foreach ($affiliates as $a): ?>
          <option value="<?= (int) $a['id'] ?>"><?= esc($a['name'] !== '' ? $a['name'] : 'Affiliate #' . $a['id']) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="ab-modal-grid">
        <div>
          <label>Year</label>
          <select name="year">
            <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 2; $y--): ?>
              <option value="<?= $y ?>" <?= ($y === (int) date('Y')) ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div>
          <label>Month</label>
          <select name="month">
            <?php for ($m = 1; $m <= 12; $m++): ?>
              <option value="<?= $m ?>" <?= ($m === (int) date('n')) ? 'selected' : '' ?>><?= $mLong[$m] ?></option>
            <?php endfor; ?>
          </select>
        </div>
      </div>
      <div class="ab-modal-row">
        <button type="button" class="ab-modal-cancel" onclick="closeModals()">Cancel</button>
        <button type="submit" class="ab-modal-save"><i class="ri-magic-line"></i> Generate</button>
      </div>
    </form>
  </div>
</div>

<!-- ══ Delete confirmation (one shared modal, filled per card) ══ -->
<?php if ($canDelete): ?>
<div class="ab-modal-bg" id="deleteModal" onclick="if(event.target===this)closeModals()">
  <div class="ab-modal">
    <div class="ab-modal-title"><h3><i class="ri-delete-bin-line" style="color:#dc2626;"></i> Delete Invoice</h3><button type="button" class="ab-modal-x" onclick="closeModals()">&times;</button></div>
    <div class="ab-del-box">
      Permanently delete <strong id="del-number">—</strong> for <strong id="del-total">—</strong>?<br>
      This invoice has <strong>no payment history</strong>, so nothing else is affected. It cannot be undone — you can regenerate the period afterwards if it was needed.
    </div>
    <form method="post" id="deleteForm" action="">
      <?= csrf_field() ?>
      <div class="ab-modal-row">
        <button type="button" class="ab-modal-cancel" onclick="closeModals()">Cancel</button>
        <button type="submit" class="ab-modal-danger"><i class="ri-delete-bin-line"></i> Delete Invoice</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
function showModal(id){ var m=document.getElementById(id); if(m) m.classList.add('show'); }
function closeModals(){ document.querySelectorAll('.ab-modal-bg').forEach(function(m){ m.classList.remove('show'); }); }
// Delete: the id only ever comes from a card the server rendered; the server
// re-validates tenant ownership and the deletable rule on submit regardless.
var AB_DELETE_BASE = <?= json_encode(base_url('admin/affiliate-billing/delete')) ?>;
function openDelete(id, number, total){
  var f=document.getElementById('deleteForm'); if(!f) return;
  f.action = AB_DELETE_BASE + '/' + parseInt(id, 10);
  document.getElementById('del-number').textContent = number;
  document.getElementById('del-total').textContent  = total;
  showModal('deleteModal');
}
document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeModals(); });
</script>
<?= $this->endSection() ?>
