<?php
/**
 * Finance Center design system (V3.3.000).
 *
 * ONE stylesheet shared by every finance surface — /admin/finance,
 * /admin/invoices, /admin/payments, /admin/payment-approvals, Invoice Details,
 * Payment Details and the Student-360 financial section — so they stop drifting
 * into seven different looks.
 *
 * Purely presentational: no data, no logic. Emitted once per request via a
 * static guard, so including it from a page AND a partial is safe.
 *
 * Everything is expressed in design-system tokens, so light/dark both work with
 * no theme-specific rules (tokens swap under html[data-bs-theme="dark"]).
 */
static $fcUiDone = false;
if ($fcUiDone) { return; }
$fcUiDone = true;
?>
<style>
/* ── Shell ──────────────────────────────────────────────────────────── */
.fx { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:var(--bg-primary);
  min-height:100vh; padding:22px 24px 70px; color:var(--text-primary); }
.fx *, .fx *::before, .fx *::after { box-sizing:border-box; }
.fx-hd { display:flex; align-items:flex-start; justify-content:space-between; gap:14px;
  flex-wrap:wrap; margin-bottom:18px; }
.fx-hd h1 { font-size:26px; font-weight:900; letter-spacing:-.4px; margin:0 0 3px;
  display:flex; align-items:center; gap:9px; }
.fx-hd p { font-size:15px; color:var(--text-secondary); margin:0; font-weight:500; }

/* ── KPI cards ──────────────────────────────────────────────────────── */
.fx-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(172px,1fr)); gap:13px; margin-bottom:18px; }
.fx-kpi { display:flex; align-items:center; gap:12px; padding:15px 16px; background:var(--bg-card);
  border:1px solid var(--border-color); border-radius:16px; box-shadow:var(--shadow-card);
  transition:transform .2s, box-shadow .2s; }
.fx-kpi:hover { transform:translateY(-3px); box-shadow:var(--shadow-card-lg); }
.fx-kpi-ic { width:40px; height:40px; border-radius:12px; display:grid; place-items:center;
  font-size:21px; flex:0 0 auto; }
.fx-kpi-val { font-size:23px; font-weight:900; line-height:1.05; color:var(--text-primary); }
.fx-kpi-lbl { font-size:13px; font-weight:800; color:var(--text-primary); margin-top:3px; }
.fx-kpi-sub { font-size:12.5px; font-weight:600; color:var(--text-secondary); margin-top:1px; }

/* ── Sticky filter bar ──────────────────────────────────────────────── */
.fx-filters { position:sticky; top:var(--saas-topbar-h,64px); z-index:900;
  background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px;
  padding:13px 16px; margin-bottom:18px; box-shadow:var(--shadow-card);
  display:flex; gap:10px; flex-wrap:wrap; align-items:center;
  backdrop-filter:saturate(180%) blur(10px); }
.fx-filters input, .fx-filters select { padding:9px 13px; border:1px solid var(--border-field);
  border-radius:11px; font-size:15px; font-family:inherit; outline:none;
  background:var(--bg-field); color:var(--text-primary); transition:border-color .2s, box-shadow .2s; }
.fx-filters input[type=text], .fx-filters input[type=search] { flex:1; min-width:190px; }
.fx-filters input:focus, .fx-filters select:focus { border-color:var(--border-focus);
  box-shadow:0 0 0 3px rgba(14, 165, 233,.12); }
.fx-btn { display:inline-flex; align-items:center; gap:7px; padding:9px 17px; border-radius:11px;
  border:none; cursor:pointer; font-family:inherit; font-size:15px; font-weight:800;
  background:linear-gradient(135deg,#111111,#2b2f36); color:#fff;
  box-shadow:var(--shadow-btn); transition:transform .15s, filter .15s; text-decoration:none; }
.fx-btn:hover { transform:translateY(-1px); filter:brightness(1.05); color:#fff; }
.fx-btn-ghost { background:var(--bg-card-2); color:var(--text-body); border:1px solid var(--border-color);
  box-shadow:none; font-weight:700; }
.fx-btn-ghost:hover { border-color:var(--accent); color:var(--accent); }

/* ── Cards + tables ─────────────────────────────────────────────────── */
.fx-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:18px;
  box-shadow:var(--shadow-card); overflow:hidden; margin-bottom:18px; }
.fx-card-hd { display:flex; align-items:center; gap:9px; padding:15px 18px;
  border-bottom:1px solid var(--border-color); }
.fx-card-hd h3 { margin:0; font-size:16px; font-weight:800; color:var(--text-primary); }
.fx-card-hd .lnk { margin-left:auto; font-size:13.5px; font-weight:700; color:var(--accent);
  text-decoration:none; padding:4px 10px; border-radius:9px; background:var(--ic-purple); }
.fx-card-bd { padding:16px 18px; }

.fx-scroll { overflow-x:auto; }
.fx-tbl { width:100%; border-collapse:collapse; }
.fx-tbl th { font-size:12.5px; font-weight:800; color:var(--text-secondary); text-transform:uppercase;
  letter-spacing:.6px; padding:12px 18px; text-align:left; background:var(--bg-card-2);
  border-bottom:1px solid var(--border-color); white-space:nowrap; }
.fx-tbl th.sortable { cursor:pointer; user-select:none; }
.fx-tbl th.sortable:hover { color:var(--accent); }
.fx-tbl td { padding:13px 18px; border-bottom:1px solid var(--border-2); font-size:15px;
  color:var(--text-primary); vertical-align:middle; }
.fx-tbl tbody tr:last-child td { border-bottom:none; }
.fx-tbl tbody tr { transition:background .12s; }
.fx-tbl tbody tr:hover td { background:var(--bg-hover); }
.fx-tbl tbody tr.is-flagged td { background:var(--bg-warning); }
.fx-num { font-variant-numeric:tabular-nums; font-weight:800; }
.fx-pos { color:var(--color-success); } .fx-neg { color:var(--color-danger); }

/* ── Status badges ──────────────────────────────────────────────────── */
.fx-badge { display:inline-flex; align-items:center; gap:4px; border-radius:8px; padding:3px 9px;
  font-size:12.5px; font-weight:800; text-transform:capitalize; white-space:nowrap; }
.fx-b-paid,.fx-b-completed { background:var(--bg-success); color:var(--text-success); }
.fx-b-pending,.fx-b-partial,.fx-b-pending_verification { background:var(--bg-warning); color:var(--text-warning); }
.fx-b-overdue,.fx-b-failed,.fx-b-rejected { background:var(--bg-danger); color:var(--text-danger); }
.fx-b-cancelled,.fx-b-muted { background:var(--bg-card-2); color:var(--text-secondary); }
.fx-b-refunded { background:var(--ic-purple); color:var(--accent); }

/* ── Icon action buttons ────────────────────────────────────────────── */
.fx-act { display:inline-flex; align-items:center; justify-content:center; width:31px; height:31px;
  border-radius:9px; border:1px solid var(--border-color); background:var(--bg-card);
  color:var(--text-secondary); font-size:17px; cursor:pointer; text-decoration:none; transition:.15s; }
.fx-act:hover { border-color:var(--accent); color:var(--accent); background:var(--bg-card-2); }
.fx-act.danger:hover { border-color:var(--color-danger); color:var(--color-danger); }

/* ── Empty + loading ────────────────────────────────────────────────── */
.fx-empty { text-align:center; padding:48px 20px; color:var(--text-secondary); }
.fx-empty i { font-size:38px; opacity:.35; display:block; margin-bottom:10px; }
.fx-empty-t { font-size:16px; font-weight:800; color:var(--text-primary); }
.fx-empty-s { font-size:14.5px; margin-top:3px; }
.fx-loading { opacity:.45; pointer-events:none; transition:opacity .15s; }

/* ── Tabs (Invoice / Payment details) ───────────────────────────────── */
.fx-tabs { display:flex; gap:4px; border-bottom:2px solid var(--border-color); margin-bottom:16px; flex-wrap:wrap; }
.fx-tab { padding:10px 16px; font-size:14.5px; font-weight:800; color:var(--text-secondary);
  text-decoration:none; border-bottom:3px solid transparent; margin-bottom:-2px; cursor:pointer;
  background:none; border-top:none; border-left:none; border-right:none; font-family:inherit;
  display:inline-flex; align-items:center; gap:6px; }
.fx-tab.active { color:var(--accent); border-bottom-color:var(--accent); }
.fx-tab:hover { color:var(--accent); }
.fx-tabpane { display:none; } .fx-tabpane.active { display:block; }

/* ── Drawer ─────────────────────────────────────────────────────────── */
.fx-scrim { position:fixed; inset:0; background:rgba(15,23,42,.5); backdrop-filter:blur(3px);
  z-index:1090; opacity:0; visibility:hidden; transition:.2s; }
.fx-scrim.open { opacity:1; visibility:visible; }
.fx-drawer { position:fixed; top:0; right:0; bottom:0; width:min(560px,100%);
  background:var(--bg-card); border-left:1px solid var(--border-color); z-index:1091;
  transform:translateX(100%); transition:transform .26s cubic-bezier(.4,0,.2,1);
  display:flex; flex-direction:column; box-shadow:var(--shadow-modal); }
.fx-drawer.open { transform:translateX(0); }
.fx-drawer-hd { display:flex; align-items:center; gap:10px; padding:16px 20px;
  border-bottom:1px solid var(--border-color); }
.fx-drawer-hd h3 { margin:0; font-size:17px; font-weight:900; }
.fx-drawer-bd { flex:1; overflow-y:auto; padding:18px 20px; }

/* ── Responsive ─────────────────────────────────────────────────────── */
@media(max-width:900px){
  .fx-tbl thead { display:none; }
  .fx-tbl, .fx-tbl tbody, .fx-tbl tr, .fx-tbl td { display:block; width:100%; }
  .fx-tbl tr { border:1px solid var(--border-color); border-radius:14px; margin-bottom:10px;
    padding:6px 2px; background:var(--bg-card); }
  .fx-tbl td { border-bottom:1px solid var(--border-2); display:flex; justify-content:space-between;
    align-items:center; gap:12px; padding:10px 14px; }
  .fx-tbl td:last-child { border-bottom:none; }
  .fx-tbl td::before { content:attr(data-label); font-size:12.5px; font-weight:800;
    color:var(--text-secondary); text-transform:uppercase; letter-spacing:.5px; }
}
@media(max-width:640px){
  .fx { padding:14px 13px 60px; }
  .fx-filters { position:static; padding:11px 12px; }
  .fx-filters input[type=text], .fx-filters input[type=search] { min-width:0; width:100%; }
  .fx-kpis { grid-template-columns:repeat(2,1fr); gap:9px; }
  .fx-kpi { padding:11px 12px; gap:9px; border-radius:13px; }
  .fx-kpi-ic { width:32px; height:32px; font-size:17px; border-radius:10px; }
  .fx-kpi-val { font-size:19px; }
}
</style>
