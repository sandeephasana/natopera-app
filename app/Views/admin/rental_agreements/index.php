<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php use App\Services\RentalAgreementBillingService as RAB; ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
/* V7.2.001 — Rental Agreements: card grid (matches /admin/rental-affiliates), active-by-default */
:root {
  --ag-bg: var(--bg-primary, #f5f6f8);
  --ag-card: var(--bg-card, #fff);
  --ag-card-2: var(--bg-card-2, #f8fafc);
  --ag-text: var(--text-primary, #111111);
  --ag-text-sec: var(--text-secondary, #6b7280);
  --ag-muted: var(--text-faint, #9ca3af);
  --ag-border: var(--border-color, #e5e7eb);
  --ag-blue: #0284c7;
  --ag-blue-2: #38bdf8;
  --ag-blue-bg: #e0f2fe;
}
.ag-wrap { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background: var(--ag-bg); min-height: 100vh; padding: 22px 24px 70px; color: var(--ag-text); }
.ag-wrap * { box-sizing: border-box; }

/* ── Header ─────────────────────────────────────────────────────────────── */
.ag-header { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
.ag-header h1 { font-size: 27px; font-weight: 900; margin: 0 0 3px; letter-spacing: -.4px; display: flex; align-items: center; gap: 10px; }
.ag-header p { font-size: 15px; color: var(--ag-text-sec); margin: 0; font-weight: 500; }
.ag-header-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.ag-btn { display: inline-flex; align-items: center; gap: 7px; border-radius: 12px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; transition: .18s; font-family: inherit; border: 1.5px solid transparent; white-space: nowrap; line-height: 1; }
.ag-btn i { font-size: 17px; }
.ag-btn-primary { background: var(--accent-grad); color: #fff; box-shadow: 0 4px 16px rgba(2,132,199,.28); }
.ag-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(2,132,199,.38); }
.ag-btn-secondary { background: var(--ag-card); color: var(--ag-text); border-color: var(--ag-border); }
.ag-btn-secondary:hover { border-color: var(--ag-blue); color: var(--ag-blue); transform: translateY(-1px); }

/* ── Alerts ─────────────────────────────────────────────────────────────── */
.ag-alert { border-radius: 14px; padding: 12px 16px; margin-bottom: 18px; font-size: 15px; font-weight: 700; display: flex; align-items: center; gap: 9px; border: 1px solid; }
.ag-alert-ok  { background: #d1fae5; border-color: #6ee7b7; color: #065f46; }
.ag-alert-err { background: #fee2e2; border-color: #fca5a5; color: #b91c1c; }

/* ── Summary KPIs ───────────────────────────────────────────────────────── */
.ag-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 18px; }
.ag-kpi { background: var(--ag-card); border-radius: 16px; border: 1px solid var(--ag-border); padding: 14px 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 2px 10px rgba(17, 24, 39,.05); position: relative; overflow: hidden; transition: transform .2s, box-shadow .2s; text-decoration: none; color: inherit; }
.ag-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(17, 24, 39,.09); }
.ag-kpi-ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; flex: 0 0 auto; }
.ag-kpi-val { font-size: 24px; font-weight: 900; line-height: 1.05; letter-spacing: -.3px; font-variant-numeric: tabular-nums; }
.ag-kpi-lbl { font-size: 12.5px; font-weight: 800; color: var(--ag-text-sec); text-transform: uppercase; letter-spacing: .7px; margin-top: 3px; }
.ag-kpi-sub { font-size: 13px; color: var(--ag-muted); font-weight: 600; margin-top: 2px; }
.ag-kpi-deco { position: absolute; right: -10px; bottom: -12px; width: 60px; height: 60px; border-radius: 50%; opacity: .07; }

/* ── Toolbar ────────────────────────────────────────────────────────────── */
.ag-toolbar { background: var(--ag-card); border: 1px solid var(--ag-border); border-radius: 16px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; padding: 12px 14px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(17, 24, 39,.04); }
.ag-select select { padding: 9px 34px 9px 12px; border: 1.5px solid var(--ag-border); border-radius: 11px; font-size: 15px; font-family: inherit; outline: none; background: var(--ag-card-2) url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%239a97ad' stroke-width='2.5'><path d='M6 9l6 6 6-6'/></svg>") no-repeat right 12px center; color: var(--ag-text); appearance: none; -webkit-appearance: none; cursor: pointer; min-width: 160px; }
.ag-select select:focus { border-color: var(--ag-blue); background-color: var(--ag-card); box-shadow: 0 0 0 3px rgba(2,132,199,.12); }
.ag-btn-search { background: var(--ag-blue); color: #fff; padding: 9px 16px; border-radius: 11px; }
.ag-btn-search:hover { background: #2b2f36; }
.ag-btn-reset { color: var(--ag-text-sec); background: transparent; border-color: transparent; padding: 9px 10px; }
.ag-btn-reset:hover { color: var(--ag-text); background: var(--ag-card-2); }
.ag-result { margin-left: auto; font-size: 14px; font-weight: 700; color: var(--ag-text-sec); white-space: nowrap; }
.ag-view-toggle { display: flex; align-items: center; gap: 6px; font-size: 14px; font-weight: 700; color: var(--ag-text-sec); background: var(--ag-card-2); border: 1px solid var(--ag-border); border-radius: 11px; padding: 6px 6px 6px 12px; }
.ag-view-toggle a { color: inherit; text-decoration: none; padding: 5px 10px; border-radius: 8px; }
.ag-view-toggle a.on { background: var(--ag-blue); color: #fff; font-weight: 800; }

/* ── Card grid ──────────────────────────────────────────────────────────── */
.ag-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 16px; }
.ag-item { background: var(--ag-card); border: 1px solid var(--ag-border); border-radius: 20px; box-shadow: 0 2px 12px rgba(17, 24, 39,.05); display: flex; flex-direction: column; overflow: hidden; transition: transform .18s, box-shadow .18s; }
.ag-item:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(17, 24, 39,.10); }
.ag-item.suspended, .ag-item.terminated, .ag-item.expired { opacity: .84; }
.ag-item-hd { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding: 16px 18px 12px; }
.ag-who { display: flex; align-items: center; gap: 12px; min-width: 0; }
.ag-av { width: 46px; height: 46px; border-radius: 13px; overflow: hidden; background: linear-gradient(135deg, #e0f2fe, #bae6fd); display: grid; place-items: center; font-size: 20px; font-weight: 800; color: var(--ag-blue); flex: 0 0 auto; }
.ag-av img { width: 100%; height: 100%; object-fit: cover; }
.ag-name { font-weight: 900; font-size: 17px; color: var(--ag-text); text-decoration: none; letter-spacing: -.2px; display: block; line-height: 1.25; }
.ag-name:hover { color: var(--ag-blue); }
.ag-meta { font-size: 13px; color: var(--ag-muted); font-weight: 600; margin-top: 4px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.ag-meta i { font-size: 14px; }
.ag-badge { border-radius: 20px; padding: 4px 11px 4px 9px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; flex: 0 0 auto; }
.ag-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .85; }
.ag-badge.active     { background: #d1fae5; color: #065f46; }
.ag-badge.suspended  { background: #fef3c7; color: #92400e; }
.ag-badge.terminated { background: #fee2e2; color: #991b1b; }
.ag-badge.expired    { background: #f1f5f9; color: #475569; }

.ag-term { display: flex; gap: 14px; flex-wrap: wrap; align-items: center; padding: 0 18px 12px; font-size: 14.5px; color: var(--ag-text-sec); }
.ag-term span { display: inline-flex; align-items: center; gap: 5px; font-weight: 600; color: var(--ag-text); }
.ag-term i { color: var(--ag-muted); font-size: 15px; }
.ag-term .warn { color: #b45309; font-weight: 800; }

/* KPI tiles inside the card */
.ag-tiles { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; padding: 0 18px 12px; }
.ag-tile { background: var(--ag-card-2); border: 1px solid var(--ag-border); border-radius: 13px; padding: 10px 8px; text-align: center; text-decoration: none; color: var(--ag-text); transition: .15s; min-width: 0; }
a.ag-tile:hover { border-color: currentColor; transform: translateY(-1px); }
.ag-tile b { display: block; font-size: 19px; font-weight: 900; line-height: 1.05; font-variant-numeric: tabular-nums; letter-spacing: -.3px; }
.ag-tile span { display: block; font-size: 11.5px; font-weight: 800; color: var(--ag-muted); text-transform: uppercase; letter-spacing: .5px; margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ag-tile.rate b { color: var(--ag-blue); } .ag-tile.freq b { color:#0369a1; font-size: 16px; } .ag-tile.money b { color: #059669; font-size: 17px; }
.ag-tile.zero b { color: var(--ag-muted); }

/* Weekly schedule strip */
.ag-sched { margin: 0 18px 12px; border-radius: 13px; padding: 10px 12px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: 14px; }
.ag-sched .l { display: flex; align-items: center; gap: 9px; min-width: 0; }
.ag-sched .l i { font-size: 18px; flex: 0 0 auto; }
.ag-sched .t { font-weight: 800; }
.ag-sched .d { font-size: 13px; opacity: .85; margin-top: 1px; display: flex; flex-wrap: wrap; gap: 4px; }
.ag-sched .d span { background: rgba(0,0,0,.06); border-radius: 5px; padding: 1px 6px; font-weight: 700; white-space: nowrap; }
.ag-sched a { font-weight: 800; text-decoration: none; white-space: nowrap; display: inline-flex; align-items: center; gap: 4px; color: inherit; }
.ag-sched a:hover { text-decoration: underline; }
.ag-sched.ok   { background: #e7f8f0; color: #14532d; }
.ag-sched.warn { background: #fff7e6; color: #7c4a03; }

/* Actions */
.ag-item-ft { margin-top: auto; border-top: 1px solid var(--ag-border); background: var(--ag-card-2); padding: 10px 14px; display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
.act-btn { display: inline-flex; align-items: center; justify-content: center; gap: 5px; height: 30px; padding: 0 10px; border-radius: 9px; font-size: 13.5px; border: none; cursor: pointer; text-decoration: none; transition: .15s; font-family: inherit; font-weight: 800; line-height: 1; white-space: nowrap; }
.act-btn i { font-size: 15.5px; }
.act-view { background: var(--ag-blue-bg); color: var(--ag-blue); } .act-view:hover { background: #bae6fd; }
.act-edit { background: #e0f2fe; color: #075985; } .act-edit:hover { background: #bae6fd; }
.act-renew { background: #d1fae5; color: #065f46; } .act-renew:hover { background: #a7f3d0; }
.act-susp { background: #fef3c7; color: #92400e; margin-left: auto; } .act-susp:hover { background: #fde68a; }
.act-term { background: #fee2e2; color: #b91c1c; } .act-term:hover { background: #fecaca; }

.ag-empty { background: var(--ag-card); border: 1px dashed var(--ag-border); border-radius: 20px; text-align: center; padding: 56px 20px; color: var(--ag-text-sec); }
.ag-empty i { font-size: 42px; display: block; margin-bottom: 10px; color: var(--ag-muted); opacity: .7; }
.ag-empty p { margin: 0 0 12px; font-size: 16px; font-weight: 600; }

@media (max-width: 1100px) { .ag-kpis { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 860px)  { .ag-grid { grid-template-columns: 1fr; } }
@media (max-width: 760px) {
  .ag-wrap { padding: 14px 12px 60px; }
  .ag-header h1 { font-size: 24px; }
  .ag-header-actions { width: 100%; }
  .ag-header-actions .ag-btn { flex: 1 1 auto; justify-content: center; }
  .ag-kpis { grid-template-columns: repeat(2, 1fr); gap: 8px; }
  .ag-kpi { padding: 12px 13px; gap: 10px; border-radius: 14px; }
  .ag-kpi-ic { width: 36px; height: 36px; font-size: 18px; border-radius: 10px; }
  .ag-kpi-val { font-size: 20px; }
  .ag-select select { min-width: 0; flex: 1; }
  .ag-result { margin-left: 0; width: 100%; }
  .ag-tiles { grid-template-columns: repeat(3, 1fr); }
  .act-susp { margin-left: 0; }
}

/* ── Agreement dialog (V7.1.002): above the app shell, never taller than the viewport,
      sticky header + footer, scrolling two-column body ─────────────────────── */
.modal-bg{display:none;position:fixed;inset:0;background:rgba(21, 23, 26,.55);backdrop-filter:blur(2px);-webkit-backdrop-filter:blur(2px);z-index:2000;align-items:center;justify-content:center;padding:24px 16px;}
.modal-bg.show{display:flex;}
.nmodal{background:var(--bg-card,#fff);color:var(--text-primary,#111111);border-radius:20px;width:980px;max-width:100%;max-height:calc(100vh - 48px);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 24px 70px rgba(0,0,0,.28);}
.nm-hd{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 22px;border-bottom:1px solid var(--border-color,#e5e7eb);flex:0 0 auto;}
.modal-title{font-size:19px;font-weight:900;color:var(--text-primary,#111111);margin:0;display:flex;align-items:center;gap:8px;}
.nm-sub{font-size:14px;color:var(--text-secondary,#555);margin-top:2px;font-weight:500;}
.nm-x{width:34px;height:34px;border-radius:10px;border:1.5px solid var(--border-color,#e5e7eb);background:transparent;cursor:pointer;font-size:21px;color:var(--text-secondary,#555);display:grid;place-items:center;flex:0 0 auto;}
.nm-x:hover{color:var(--text-primary,#111111);border-color:var(--text-secondary,#555);}
.nm-body{overflow:auto;padding:18px 22px 6px;flex:1 1 auto;min-height:0;-webkit-overflow-scrolling:touch;}
.nm-cols{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);gap:22px;align-items:start;}
.nm-sec{font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.7px;color:var(--text-secondary,#555);margin:0 0 10px;padding-bottom:6px;border-bottom:1px dashed var(--border-color,#e5e7eb);display:flex;align-items:center;gap:6px;}
.nm-sec i{font-size:16px;color:#0284c7;}
.nm-ft{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 22px;border-top:1px solid var(--border-color,#e5e7eb);background:var(--bg-secondary,#f9fafb);flex:0 0 auto;flex-wrap:wrap;}
.nm-sum{display:flex;gap:18px;flex-wrap:wrap;}
.nm-sum div{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary,#555);}
.nm-sum b{display:block;font-size:17px;font-weight:900;color:var(--text-primary,#111111);letter-spacing:-.2px;text-transform:none;}
.nm-btns{display:flex;gap:10px;margin-left:auto;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.fld{margin-bottom:12px;min-width:0;}
.fld label{display:block;font-size:13px;font-weight:700;color:var(--text-secondary,#555);margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px;}
.fld input,.fld select,.fld textarea{width:100%;padding:8px 11px;border:1.5px solid var(--border-color,#e5e7eb);border-radius:9px;font-size:15px;font-family:inherit;outline:none;background:var(--bg-card,#fff);color:var(--text-primary,#111111);}
.fld input:focus,.fld select:focus,.fld textarea:focus{border-color:#0284c7;box-shadow:0 0 0 3px rgba(2,132,199,.12);}
.btn-cancel{padding:9px 16px;border-radius:10px;border:1.5px solid var(--border-color,#e5e7eb);background:transparent;font-size:15px;font-weight:700;cursor:pointer;color:var(--text-primary,#111111);font-family:inherit;}
.btn-save{padding:9px 18px;border-radius:10px;border:none;background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;font-size:15px;font-weight:800;cursor:pointer;font-family:inherit;box-shadow:0 4px 14px rgba(2,132,199,.28);}
/* schedule builder */
.sb{border:1.5px solid var(--border-color,#e5e7eb);border-radius:14px;padding:14px;background:var(--bg-secondary,#f9fafb);}
.sb-row{display:grid;grid-template-columns:1.3fr 1fr 1fr auto;gap:8px;align-items:end;}
.sb-row .fld{margin:0;}
.sb-add{height:36px;padding:0 14px;border-radius:9px;border:none;background:#111111;color:#fff;font-weight:800;font-size:14px;cursor:pointer;white-space:nowrap;font-family:inherit;}
.sb-err{color:#b91c1c;font-size:13px;font-weight:700;margin-top:6px;min-height:14px;}
.sb-list{margin-top:6px;}
.sb-day{margin-top:8px;}
.sb-day-name{font-size:13px;font-weight:800;color:var(--text-primary,#111111);margin-bottom:4px;display:flex;justify-content:space-between;}
.sb-day-name small{color:var(--text-secondary,#555);font-weight:700;}
.sb-chip{display:inline-flex;align-items:center;gap:6px;background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:8px;padding:4px 8px;font-size:14px;margin:0 6px 6px 0;font-weight:600;}
.sb-chip small{color:var(--text-secondary,#555);font-weight:600;}
.sb-chip button{border:none;background:transparent;color:#b91c1c;cursor:pointer;font-size:17px;line-height:1;padding:0;}
.sb-empty{font-size:14px;color:var(--text-secondary,#555);margin-top:10px;padding:14px;border:1px dashed var(--border-color,#e5e7eb);border-radius:10px;text-align:center;}
.hint{font-size:13px;color:var(--text-secondary,#555);margin-top:4px;line-height:1.4;}
@media(max-width:860px){
  .modal-bg{padding:0;align-items:stretch;}
  .nmodal{width:100%;max-height:100vh;border-radius:0;}
  .nm-cols{grid-template-columns:1fr;gap:16px;}
  .sb-row{grid-template-columns:1fr 1fr;}
  .sb-row .sb-add{grid-column:1/-1;}
  .nm-btns{width:100%;}
  .nm-btns button{flex:1;}
}
</style>

<?php
/**
 * Rental Agreements — card grid (V7.2.001).
 *
 * Defaults to ACTIVE agreements only (RentalAgreements::index()); the status
 * selector's "All Statuses" option is what shows every status, including
 * suspended/terminated/expired. Same fields and actions as the old table
 * (view/edit/renew/suspend/terminate), same New/Edit Agreement dialog below —
 * only the list surface changed, to match the /admin/rental-affiliates grid.
 */
$isActiveView = ($filters['status'] ?? null) === 'active';
// filters['status'] is always present (controller default) — null means the
// visitor explicitly chose "All Statuses"; either that or a non-active value,
// or an affiliate filter, counts as "filtered away from the active default".
$hasFilter    = !empty($filters['affiliate_id']) || $filters['status'] !== 'active'
    || ($role === 'super_admin' && !empty($filters['school_id']));
?>
<div class="ag-wrap">

  <!-- ══ Header ══ -->
  <div class="ag-header">
    <div>
      <h1>Rental Agreements<?= help_button('admin.rental_agreements') ?></h1>
      <p>Studio rental contracts: weekly schedule, hourly rate, term &amp; automatic billing.</p>
    </div>
    <div class="ag-header-actions">
      <a href="<?= base_url('admin/rental-affiliates') ?>" class="ag-btn ag-btn-secondary"><i class="ri-home-office-line"></i> Rental Affiliates</a>
      <a href="<?= base_url('admin/rental-billing') ?>" class="ag-btn ag-btn-secondary"><i class="ri-bill-line"></i> Rental Billing</a>
      <?php if ($role !== 'staff'): ?><button class="ag-btn ag-btn-primary" onclick="openAgr()"><i class="ri-add-line"></i> New Agreement</button><?php endif; ?>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="ag-alert ag-alert-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="ag-alert ag-alert-err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>
  <?php if (!empty($errors)): ?>
    <div class="ag-alert ag-alert-err"><i class="ri-error-warning-line"></i> <div><?php foreach ((array) $errors as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?></div></div>
  <?php endif; ?>

  <!-- ══ Summary KPIs (school-wide, independent of the status filter) ══ -->
  <div class="ag-kpis">
    <div class="ag-kpi">
      <div class="ag-kpi-ic" style="background:#e0f2fe;color:#0284c7;"><i class="ri-file-paper-2-line"></i></div>
      <div><div class="ag-kpi-val"><?= (int) $stats['total'] ?></div><div class="ag-kpi-lbl">Total Agreements</div><div class="ag-kpi-sub">every status</div></div>
      <div class="ag-kpi-deco" style="background:#0284c7;"></div>
    </div>
    <div class="ag-kpi">
      <div class="ag-kpi-ic" style="background:#d1fae5;color:#059669;"><i class="ri-checkbox-circle-line"></i></div>
      <div><div class="ag-kpi-val" style="color:#059669;"><?= (int) $stats['active'] ?></div><div class="ag-kpi-lbl">Active</div><div class="ag-kpi-sub">showing by default</div></div>
      <div class="ag-kpi-deco" style="background:#059669;"></div>
    </div>
    <div class="ag-kpi">
      <div class="ag-kpi-ic" style="background:#fef3c7;color:#d97706;"><i class="ri-timer-flash-line"></i></div>
      <div><div class="ag-kpi-val" style="color:<?= (int) $stats['expiring'] > 0 ? '#d97706' : 'var(--ag-text)' ?>;"><?= (int) $stats['expiring'] ?></div><div class="ag-kpi-lbl">Expiring ≤30d</div><div class="ag-kpi-sub">active &amp; ending soon</div></div>
      <div class="ag-kpi-deco" style="background:#d97706;"></div>
    </div>
    <div class="ag-kpi">
      <div class="ag-kpi-ic" style="background:#e0f2fe;color:#0369a1;"><i class="ri-money-dollar-circle-line"></i></div>
      <div><div class="ag-kpi-val" style="color:#0369a1;">$<?= number_format((float) $stats['monthly_value'], 0) ?></div><div class="ag-kpi-lbl">Est. Contracted / Month</div><div class="ag-kpi-sub">active agreements</div></div>
      <div class="ag-kpi-deco" style="background:#0284c7;"></div>
    </div>
  </div>

  <!-- ══ Toolbar ══ -->
  <form method="get" class="ag-toolbar">
    <div class="ag-select">
      <select name="status" aria-label="Status" onchange="this.form.submit()">
        <option value="" <?= ($filters['status'] ?? null) === null ? 'selected' : '' ?>>All Statuses</option>
        <?php foreach ($statuses as $s): ?><option value="<?= esc($s, 'attr') ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
      </select>
    </div>
    <?php if ($role === 'super_admin' && !empty($schools)): ?>
    <div class="ag-select">
      <select name="school_id" aria-label="School" onchange="if (this.form.elements['affiliate_id']) this.form.elements['affiliate_id'].value=''; this.form.submit()">
        <option value="">All Schools</option>
        <?php foreach ($schools as $sc): ?><option value="<?= (int) $sc['id'] ?>" <?= (int) ($filters['school_id'] ?? 0) === (int) $sc['id'] ? 'selected' : '' ?>><?= esc($sc['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
    <?php if (!empty($affiliates)): ?>
    <div class="ag-select">
      <select name="affiliate_id" aria-label="Affiliate" onchange="this.form.submit()">
        <option value="">All Affiliates</option>
        <?php foreach ($affiliates as $a): ?><option value="<?= (int) $a['id'] ?>" <?= (int) ($filters['affiliate_id'] ?? 0) === (int) $a['id'] ? 'selected' : '' ?>><?= esc($a['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
    <button type="submit" class="ag-btn ag-btn-search"><i class="ri-filter-3-line"></i> Filter</button>
    <?php if ($hasFilter): ?><a href="<?= base_url('admin/rental-agreements') ?>" class="ag-btn ag-btn-reset">Reset to Active</a><?php endif; ?>
    <div class="ag-result"><?= count($agreements) ?> agreement<?= count($agreements) === 1 ? '' : 's' ?><?= $isActiveView ? ' · active only' : '' ?></div>
  </form>

  <?php if (empty($agreements)): ?>
    <div class="ag-empty">
      <i class="ri-file-paper-2-line"></i>
      <p><?= $hasFilter ? 'No agreements match these filters.' : 'No active rental agreements yet. Create one to set a studio rental contract with its weekly schedule.' ?></p>
      <?php if ($hasFilter): ?>
        <a href="<?= base_url('admin/rental-agreements') ?>" class="ag-btn ag-btn-secondary">Reset to Active</a>
      <?php elseif ($role !== 'staff'): ?>
        <button class="ag-btn ag-btn-primary" onclick="openAgr()"><i class="ri-add-line"></i> New Agreement</button>
      <?php endif; ?>
    </div>
  <?php else: ?>

  <!-- ══ Card grid ══ -->
  <div class="ag-grid">
    <?php foreach ($agreements as $a):
        $id       = (int) $a['id'];
        $wk       = (float) ($a['weekly_hours_calc'] ?? 0);
        $estWeek  = $wk * (float) $a['hourly_rate'];
        $estMonth = $estWeek * 4.345;
        $expiring = $a['status'] === 'active' && $a['days_to_end'] !== null && $a['days_to_end'] >= 0 && $a['days_to_end'] <= 30;
        $hasLogo  = !empty($a['affiliate_logo']) && is_file(FCPATH . ltrim((string) $a['affiliate_logo'], '/'));
        $initial  = mb_strtoupper(mb_substr(trim((string) ($a['affiliate_name'] ?? '')) ?: '#', 0, 1));
        $form = ['id' => $id, 'rental_affiliate_id' => (int) $a['rental_affiliate_id'], 'school_id' => (int) $a['school_id'],
                 'agreement_start_date' => $a['agreement_start_date'], 'agreement_end_date' => $a['agreement_end_date'],
                 'billing_frequency' => $a['billing_frequency'], 'billing_type' => $a['billing_type'] ?? 'hourly', 'hourly_rate' => $a['hourly_rate'],
                 'daily_rate' => $a['daily_rate'] ?? null, 'weekly_rate' => $a['weekly_rate'] ?? null, 'monthly_rate' => $a['monthly_rate'] ?? null, 'fixed_amount' => $a['fixed_amount'] ?? null,
                 'billing_start_date' => $a['billing_start_date'] ?? null, 'due_day' => $a['due_day'] ?? 15, 'notes' => $a['notes'],
                 'slots' => array_map(fn($s) => ['day' => $s['day'], 'start' => substr(RAB::fmt24($s['start']), 0, 5), 'end' => substr(RAB::fmt24($s['end']), 0, 5)], $a['slots'] ?? [])];
    ?>
      <article class="ag-item <?= esc($a['status'], 'attr') ?>" data-agreement="<?= $id ?>">
        <div class="ag-item-hd">
          <div class="ag-who">
            <div class="ag-av"><?php if ($hasLogo): ?><img src="<?= base_url($a['affiliate_logo']) ?>" alt=""><?php else: ?><?= esc($initial) ?><?php endif; ?></div>
            <div style="min-width:0;">
              <a href="<?= base_url('admin/rental-agreements/view/' . $id) ?>" class="ag-name"><?= esc($a['affiliate_name'] ?? '—') ?></a>
              <div class="ag-meta">
                <?php if (!empty($a['school_name'])): ?><span><i class="ri-building-2-line"></i> <?= esc($a['school_name']) ?></span><?php endif; ?>
                <span>#<?= $id ?></span>
              </div>
            </div>
          </div>
          <span class="ag-badge <?= esc($a['status'], 'attr') ?>"><?= ucfirst($a['status']) ?></span>
        </div>

        <div class="ag-term">
          <span><i class="ri-calendar-event-line"></i> <?= date('M d, Y', strtotime($a['agreement_start_date'])) ?> → <?= $a['agreement_end_date'] ? date('M d, Y', strtotime($a['agreement_end_date'])) : 'open-ended' ?></span>
          <?php if ($expiring): ?><span class="warn"><i class="ri-alarm-warning-line"></i> <?= (int) $a['days_to_end'] ?>d left</span><?php endif; ?>
        </div>

        <div class="ag-tiles">
          <div class="ag-tile rate"><b>$<?= number_format((float) $a['hourly_rate'], 2) ?></b><span>Per Hour</span></div>
          <div class="ag-tile freq"><b><?= ucfirst($a['billing_frequency']) ?></b><span><?= ucfirst($a['billing_type'] ?? 'hourly') ?></span></div>
          <div class="ag-tile money <?= $estWeek <= 0 ? 'zero' : '' ?>">
            <b><?= $a['billing_frequency'] === 'weekly' ? '$' . number_format($estWeek, 0) : '$' . number_format($estMonth, 0) ?></b>
            <span>Est. / <?= $a['billing_frequency'] === 'weekly' ? 'Week' : 'Month' ?></span>
          </div>
        </div>

        <div class="ag-sched <?= $a['slots'] ? 'ok' : 'warn' ?>">
          <div class="l">
            <i class="<?= $a['slots'] ? 'ri-calendar-check-line' : 'ri-alert-line' ?>"></i>
            <div>
              <?php if ($a['slots']): ?>
                <div class="t"><?= RAB::hoursLabel($wk) ?> / week</div>
                <div class="d"><?php foreach ($a['slots'] as $s): ?><span><?= substr(RAB::DAYS[$s['day']], 0, 3) ?> <?= RAB::fmt($s['start']) ?>–<?= RAB::fmt($s['end']) ?></span><?php endforeach; ?></div>
              <?php else: ?>
                <div class="t">No weekly schedule</div>
                <div class="d" style="opacity:1;">legacy hours: <?= esc($a['weekly_hours'] ?: '0') ?>/wk</div>
              <?php endif; ?>
            </div>
          </div>
          <a href="<?= base_url('admin/rental-agreements/view/' . $id) ?>">Open <i class="ri-arrow-right-s-line"></i></a>
        </div>

        <div class="ag-item-ft">
          <a href="<?= base_url('admin/rental-agreements/view/' . $id) ?>" class="act-btn act-view"><i class="ri-eye-line"></i> View</a>
          <?php if ($role !== 'staff'): ?>
          <button type="button" class="act-btn act-edit" onclick='openAgr(<?= json_encode($form, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'><i class="ri-edit-line"></i> Edit</button>
          <form method="post" action="<?= base_url('admin/rental-agreements/renew/' . $id) ?>" style="margin:0;"><?= csrf_field() ?><button type="submit" class="act-btn act-renew"><i class="ri-refresh-line"></i> Renew</button></form>
          <?php if ($a['status'] === 'active'): ?>
          <form method="post" action="<?= base_url('admin/rental-agreements/status/' . $id) ?>" style="margin:0;margin-left:auto;"><?= csrf_field() ?><input type="hidden" name="status" value="suspended"><button type="submit" class="act-btn act-susp" style="margin-left:0;"><i class="ri-pause-line"></i> Suspend</button></form>
          <?php elseif ($a['status'] === 'suspended'): ?>
          <form method="post" action="<?= base_url('admin/rental-agreements/status/' . $id) ?>" style="margin:0;margin-left:auto;"><?= csrf_field() ?><input type="hidden" name="status" value="active"><button type="submit" class="act-btn act-renew" style="margin-left:0;"><i class="ri-play-line"></i> Reactivate</button></form>
          <?php endif; ?>
          <?php if ($a['status'] !== 'terminated'): ?>
          <form method="post" action="<?= base_url('admin/rental-agreements/status/' . $id) ?>" onsubmit="return confirm('Terminate this agreement?');" style="margin:0;<?= $a['status'] === 'active' || $a['status'] === 'suspended' ? '' : 'margin-left:auto;' ?>"><?= csrf_field() ?><input type="hidden" name="status" value="terminated"><button type="submit" class="act-btn act-term" style="margin-left:0;"><i class="ri-close-circle-line"></i> Terminate</button></form>
          <?php endif; ?>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<!-- Create/Edit modal (top-level: never inside a width-hidden container) -->
<div class="modal-bg" id="agrModal" role="dialog" aria-modal="true" aria-labelledby="agrTitle">
    <div class="nmodal">
        <form method="post" id="agrForm" onsubmit="return sbBeforeSubmit()" style="display:contents;">
            <?= csrf_field() ?>
            <div class="nm-hd">
                <div>
                    <h3 class="modal-title" id="agrTitle"><i class="ri-file-paper-2-line" style="color:#0284c7;"></i> New Agreement</h3>
                    <div class="nm-sub">Studio rental contract — parties, term, rate and the recurring weekly schedule that drives billing.</div>
                </div>
                <button type="button" class="nm-x" onclick="closeAgr()" aria-label="Close"><i class="ri-close-line"></i></button>
            </div>

            <div class="nm-body">
                <div class="nm-cols">
                    <!-- ── Left: agreement ── -->
                    <div>
                        <div class="nm-sec"><i class="ri-building-2-line"></i> Parties &amp; Term</div>
                        <div class="r2">
                            <div class="fld">
                                <label>Rental Affiliate <span style="color:#ef4444;">*</span></label>
                                <select name="rental_affiliate_id" id="f_aff" required>
                                    <option value="">— Select —</option>
                                    <?php foreach ($affiliates as $a): ?><option value="<?= (int) $a['id'] ?>"><?= esc($a['name']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="fld">
                                <label>School <span style="color:#ef4444;">*</span></label>
                                <?php if (!empty($schools)): ?>
                                <select name="school_id" id="f_school" required>
                                    <option value="">— Select —</option>
                                    <?php foreach ($schools as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
                                </select>
                                <?php else: ?>
                                <input type="text" value="Your school" disabled>
                                <input type="hidden" name="school_id" value="<?= (int) $schoolId ?>">
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="r2">
                            <div class="fld"><label>Start Date <span style="color:#ef4444;">*</span></label><input type="date" name="agreement_start_date" id="f_start" required value="<?= date('Y-m-d') ?>"></div>
                            <div class="fld"><label>End Date</label><input type="date" name="agreement_end_date" id="f_end"><div class="hint">Leave empty for open-ended.</div></div>
                        </div>

                        <div class="nm-sec" style="margin-top:6px;"><i class="ri-money-dollar-circle-line"></i> Billing</div>
                        <div class="r2">
                            <div class="fld">
                                <label>Billing Frequency <span style="color:#ef4444;">*</span></label>
                                <select name="billing_frequency" id="f_freq" required onchange="sbRender()">
                                    <option value="monthly">Monthly</option>
                                    <option value="weekly">Weekly</option>
                                </select>
                            </div>
                            <div class="fld">
                                <label>Billing Type</label>
                                <select name="billing_type" id="f_btype" onchange="toggleBillingRates()">
                                    <option value="hourly">Hourly (from schedule)</option>
                                    <option value="daily">Daily</option>
                                    <option value="weekly">Weekly (flat)</option>
                                    <option value="monthly">Monthly (flat)</option>
                                    <option value="fixed">Fixed Agreement Amount</option>
                                </select>
                            </div>
                        </div>
                        <div class="r2">
                            <div class="fld"><label>Hourly Rate ($) <span style="color:#ef4444;">*</span></label><input type="number" name="hourly_rate" id="f_rate" min="0" step="0.01" required placeholder="e.g. 15.00" oninput="sbRender()"></div>
                            <div class="fld" id="f_daily_wrap"><label>Daily Rate ($)</label><input type="number" name="daily_rate" id="f_daily" min="0" step="0.01"></div>
                            <div class="fld" id="f_weekly_wrap"><label>Weekly Rate ($)</label><input type="number" name="weekly_rate" id="f_weekly_r" min="0" step="0.01"></div>
                            <div class="fld" id="f_monthly_wrap"><label>Monthly Rate ($)</label><input type="number" name="monthly_rate" id="f_monthly_r" min="0" step="0.01"></div>
                            <div class="fld" id="f_fixed_wrap"><label>Fixed Agreement Amount ($)</label><input type="number" name="fixed_amount" id="f_fixed" min="0" step="0.01"></div>
                        </div>
                        <div class="r2">
                            <div class="fld"><label>Billing Start Date</label><input type="date" name="billing_start_date" id="f_bstart"><div class="hint">Weekly periods are anchored here; defaults to the agreement start.</div></div>
                            <div class="fld">
                                <label>Payment Due Day (of month)</label>
                                <select name="due_day" id="f_due_day">
                                    <?php for ($d = 1; $d <= 28; $d++): ?><option value="<?= $d ?>" <?= $d === 15 ? 'selected' : '' ?>><?= $d ?></option><?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="fld"><label>Notes</label><textarea name="notes" id="f_notes" style="min-height:52px;resize:vertical;"></textarea></div>
                    </div>

                    <!-- ── Right: weekly schedule builder ── -->
                    <div>
                        <div class="nm-sec"><i class="ri-calendar-schedule-line"></i> Weekly Schedule <span style="margin-left:auto;font-weight:600;text-transform:none;letter-spacing:0;">several slots per day allowed · overlaps rejected</span></div>
                        <div class="sb" id="sb">
                            <div class="sb-row">
                                <div class="fld"><label>Day</label>
                                    <select id="sb_day"><?php foreach (RAB::DAYS as $i => $n): ?><option value="<?= $i ?>" <?= $i === 1 ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select>
                                </div>
                                <div class="fld"><label>Start</label><input type="time" id="sb_start" step="900"></div>
                                <div class="fld"><label>End</label><input type="time" id="sb_end" step="900"></div>
                                <button type="button" class="sb-add" onclick="sbAdd()"><i class="ri-add-line"></i> Add Time Slot</button>
                            </div>
                            <div class="sb-err" id="sb_err"></div>
                            <div class="sb-list" id="sb_list"></div>
                            <div id="sb_inputs"></div>
                        </div>
                        <div class="hint" style="margin-top:8px;">Invoices are generated automatically from the <b>actual scheduled days</b> inside each billing period (partial first/last periods included). The figures in the footer are estimates only.</div>
                    </div>
                </div>
            </div>

            <div class="nm-ft">
                <div class="nm-sum">
                    <div><b id="sb_hours">0 hrs</b>Total weekly hours</div>
                    <div><b id="sb_rate">$0.00</b>Hourly rate</div>
                    <div><b id="sb_est">$0.00</b><span id="sb_est_lbl">Estimated per week</span></div>
                </div>
                <div class="nm-btns">
                    <button type="button" class="btn-cancel" onclick="closeAgr()">Cancel</button>
                    <button type="submit" class="btn-save"><i class="ri-save-3-line"></i> Save Agreement</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
const AGR_BASE = '<?= base_url('admin/rental-agreements') ?>';
const PRESELECT_AFF = <?= (int) ($filters['affiliate_id'] ?? 0) ?>;
const DAYS = <?= json_encode(array_values(RAB::DAYS)) ?>;
let sbSlots = [];   // [{day, start:'HH:MM', end:'HH:MM'}]
const mins = t => { const m = /^(\d{1,2}):(\d{2})/.exec(t || ''); return m ? (+m[1]) * 60 + (+m[2]) : null; };
const fmt12 = t => { const m = mins(t); if (m === null) return t; const h = Math.floor(m / 60), i = m % 60; return ((h % 12) || 12) + ':' + String(i).padStart(2, '0') + ' ' + (h >= 12 ? 'PM' : 'AM'); };
const hrsOf = s => (mins(s.end) - mins(s.start)) / 60;
function sbAdd() {
    const day = +document.getElementById('sb_day').value, s = document.getElementById('sb_start').value, e = document.getElementById('sb_end').value, err = document.getElementById('sb_err');
    err.textContent = '';
    if (!s || !e) { err.textContent = 'Enter a start and end time.'; return; }
    if (mins(e) <= mins(s)) { err.textContent = 'End time must be after start time.'; return; }
    const clash = sbSlots.find(x => x.day === day && mins(s) < mins(x.end) && mins(e) > mins(x.start));
    if (clash) { err.textContent = DAYS[day] + ': ' + fmt12(s) + ' – ' + fmt12(e) + ' overlaps ' + fmt12(clash.start) + ' – ' + fmt12(clash.end) + '.'; return; }
    sbSlots.push({ day, start: s, end: e });
    document.getElementById('sb_start').value = ''; document.getElementById('sb_end').value = '';
    sbRender();
    document.getElementById('sb_start').focus();
}
function sbRemove(i) { sbSlots.splice(i, 1); sbRender(); }
function sbRender() {
    sbSlots.sort((a, b) => a.day - b.day || mins(a.start) - mins(b.start));
    const list = document.getElementById('sb_list'), inputs = document.getElementById('sb_inputs');
    let html = '', inp = '', total = 0;
    for (let d = 0; d < 7; d++) {
        const rows = sbSlots.map((s, i) => ({ s, i })).filter(x => x.s.day === d);
        if (!rows.length) continue;
        let dayH = 0; rows.forEach(({ s }) => { dayH += hrsOf(s); });
        html += '<div class="sb-day"><div class="sb-day-name"><span>' + DAYS[d] + '</span><small>' + (+dayH.toFixed(2)) + ' h</small></div>';
        rows.forEach(({ s, i }) => {
            const h = hrsOf(s); total += h;
            html += '<span class="sb-chip">' + fmt12(s.start) + ' – ' + fmt12(s.end) + ' <small>(' + (+h.toFixed(2)) + ' h)</small><button type="button" title="Remove" onclick="sbRemove(' + i + ')">&times;</button></span>';
        });
        html += '</div>';
    }
    sbSlots.forEach(s => { inp += '<input type="hidden" name="slot_day[]" value="' + s.day + '"><input type="hidden" name="slot_start[]" value="' + s.start + '"><input type="hidden" name="slot_end[]" value="' + s.end + '">'; });
    list.innerHTML = html || '<div class="sb-empty">No time slots yet — pick a day and time above, then <b>Add Time Slot</b>.</div>';
    inputs.innerHTML = inp;
    const rate = parseFloat(document.getElementById('f_rate').value) || 0, weekly = document.getElementById('f_freq').value === 'weekly';
    document.getElementById('sb_hours').textContent = (+total.toFixed(2)) + ' hrs';
    document.getElementById('sb_rate').textContent = '$' + rate.toFixed(2);
    document.getElementById('sb_est').textContent = '$' + (weekly ? total * rate : total * rate * 52 / 12).toFixed(2);
    document.getElementById('sb_est_lbl').textContent = weekly ? 'Estimated per week' : 'Estimated per month (avg)';
}
function sbBeforeSubmit() {
    if (document.getElementById('f_btype').value === 'hourly' && !sbSlots.length) { document.getElementById('sb_err').textContent = 'Add at least one weekly time slot.'; document.getElementById('sb').scrollIntoView({ behavior: 'smooth', block: 'center' }); return false; }
    return true;
}
function closeAgr() { document.getElementById('agrModal').classList.remove('show'); document.body.style.overflow = ''; }
document.getElementById('agrModal').addEventListener('click', e => { if (e.target.id === 'agrModal') closeAgr(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && document.getElementById('agrModal').classList.contains('show')) closeAgr(); });
function toggleBillingRates() {
    const t = document.getElementById('f_btype').value;
    document.getElementById('f_daily_wrap').style.display   = (t === 'daily')   ? '' : 'none';
    document.getElementById('f_weekly_wrap').style.display  = (t === 'weekly')  ? '' : 'none';
    document.getElementById('f_monthly_wrap').style.display = (t === 'monthly') ? '' : 'none';
    document.getElementById('f_fixed_wrap').style.display   = (t === 'fixed')   ? '' : 'none';
}
function openAgr(a) {
    const f = document.getElementById('agrForm');
    if (a) {
        f.action = AGR_BASE + '/update/' + a.id;
        document.getElementById('agrTitle').innerHTML = '<i class="ri-edit-line" style="color:#0284c7;"></i> Edit Agreement #' + a.id;
        if (f_aff) f_aff.value = a.rental_affiliate_id || '';
        const sch = document.getElementById('f_school'); if (sch) sch.value = a.school_id || '';
        f_start.value = a.agreement_start_date || ''; f_end.value = a.agreement_end_date || '';
        f_freq.value = a.billing_frequency || 'monthly'; f_rate.value = a.hourly_rate || ''; f_notes.value = a.notes || '';
        document.getElementById('f_btype').value = a.billing_type || 'hourly';
        document.getElementById('f_daily').value = a.daily_rate || ''; document.getElementById('f_weekly_r').value = a.weekly_rate || '';
        document.getElementById('f_monthly_r').value = a.monthly_rate || ''; document.getElementById('f_fixed').value = a.fixed_amount || '';
        document.getElementById('f_bstart').value = a.billing_start_date || ''; document.getElementById('f_due_day').value = a.due_day || 15;
        sbSlots = (a.slots || []).map(s => ({ day: +s.day, start: s.start, end: s.end }));
    } else {
        f.reset(); f.action = AGR_BASE + '/store'; f_start.value = '<?= date('Y-m-d') ?>';
        document.getElementById('agrTitle').innerHTML = '<i class="ri-file-paper-2-line" style="color:#0284c7;"></i> New Agreement';
        document.getElementById('f_due_day').value = 15; sbSlots = [];
        if (PRESELECT_AFF && f_aff) f_aff.value = String(PRESELECT_AFF);   // opened from ?affiliate_id=N
    }
    document.getElementById('sb_err').textContent = '';
    toggleBillingRates(); sbRender();
    const m = document.getElementById('agrModal'); m.classList.add('show'); document.body.style.overflow = 'hidden';
    m.querySelector('.nm-body').scrollTop = 0;
    setTimeout(() => { const first = a ? document.getElementById('f_rate') : document.getElementById('f_aff'); if (first && !first.value) first.focus(); }, 30);
}
toggleBillingRates(); sbRender();
<?php if (!empty($errors) && old('agreement_start_date')): ?>
// Re-open the modal with the rejected input so the user can fix it.
(function () {
    const old = <?= json_encode(['rental_affiliate_id' => old('rental_affiliate_id'), 'school_id' => old('school_id'), 'agreement_start_date' => old('agreement_start_date'), 'agreement_end_date' => old('agreement_end_date'),
        'billing_frequency' => old('billing_frequency'), 'billing_type' => old('billing_type'), 'hourly_rate' => old('hourly_rate'), 'daily_rate' => old('daily_rate'), 'weekly_rate' => old('weekly_rate'), 'monthly_rate' => old('monthly_rate'),
        'fixed_amount' => old('fixed_amount'), 'billing_start_date' => old('billing_start_date'), 'due_day' => old('due_day'), 'notes' => old('notes'),
        'slots' => array_map(fn($i) => ['day' => (int) (old('slot_day')[$i] ?? 0), 'start' => old('slot_start')[$i] ?? '', 'end' => old('slot_end')[$i] ?? ''], array_keys((array) old('slot_day')))], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    openAgr(Object.assign(old, { id: 0 }));
    document.getElementById('agrForm').action = AGR_BASE + '/store';
})();
<?php endif; ?>
</script>
<?= $this->endSection() ?>
