<?php /* V5.9.503 — shared look for the Smart Insight logic pages (matches the dashboard's "Iris" style). */ ?>
<style>
.ix { --ix-1:#0284c7; --ix-2:#0ea5e9; --ix-grad:linear-gradient(135deg,#0284c7 0%,#0ea5e9 55%,#3db1ff 100%);
  --ix-card:rgba(255,255,255,.82); --ix-line:rgba(14,165,233,.12); --ix-soft:rgba(14,165,233,.06);
  --ix-shadow:0 1px 0 rgba(255,255,255,.9) inset,0 18px 40px -28px rgba(7,89,133,.35);
  font-family:'EB Garamond',Garamond,Georgia,serif; color:var(--text-primary); padding:22px 26px 56px; max-width:1500px; margin:0 auto;
  background:radial-gradient(700px 420px at 92% -6%,rgba(61,177,255,.14),transparent 70%),radial-gradient(640px 420px at 6% 2%,rgba(14,165,233,.1),transparent 70%); }
html[data-bs-theme="dark"] .ix { --ix-card:rgba(13,23,38,.72); --ix-line:rgba(56,189,248,.2); --ix-soft:rgba(56,189,248,.1);
  --ix-shadow:0 20px 44px -26px rgba(0,0,0,.9),0 0 32px -18px rgba(14,165,233,.45); }
.ix *, .ix *::before, .ix *::after { box-sizing:border-box; }
.ix-card { background:var(--ix-card); border:1px solid var(--ix-line); border-radius:22px; box-shadow:var(--ix-shadow); padding:20px 22px;
  -webkit-backdrop-filter:blur(16px); backdrop-filter:blur(16px); min-width:0; }
.ix-back { display:inline-flex; align-items:center; gap:6px; font-weight:700; font-size:14.5px; color:var(--text-secondary); text-decoration:none; margin-bottom:14px; }
.ix-back:hover { color:var(--ix-2); }
.ix-hero { display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:18px; }
.ix-eyebrow { font-size:12.5px; font-weight:800; letter-spacing:1px; text-transform:uppercase; color:var(--ix-2); }
html[data-bs-theme="dark"] .ix-eyebrow { color:#7dd3fc; }
.ix-h1 { font-size:32px; font-weight:800; letter-spacing:-.5px; line-height:1.15; margin:4px 0 6px; }
.ix-lead { font-size:17px; color:var(--text-secondary); margin:0; max-width:820px; }
.ix-lead b { color:var(--text-primary); }
.ix-pill { display:inline-flex; align-items:center; gap:6px; padding:7px 14px; border-radius:999px; background:var(--ix-soft); border:1px solid var(--ix-line);
  font-weight:700; font-size:14px; color:var(--text-primary); white-space:nowrap; }
.ix-actions { display:flex; flex-wrap:wrap; gap:10px; }
.ix-btn { display:inline-flex; align-items:center; gap:8px; height:40px; padding:0 16px; border-radius:999px; font-weight:700; font-size:14.5px;
  text-decoration:none !important; border:1px solid var(--ix-line); background:var(--ix-card); color:var(--text-primary); }
.ix-btn:hover { color:var(--ix-2); border-color:rgba(14,165,233,.35); }
.ix-btn.primary { background:var(--ix-grad); color:#fff !important; border-color:transparent; box-shadow:0 12px 26px -12px rgba(14,165,233,.8); }
.ix-grid { display:grid; gap:16px; margin-bottom:16px; }
.ix-g4 { grid-template-columns:repeat(4,minmax(0,1fr)); } .ix-g2 { grid-template-columns:repeat(2,minmax(0,1fr)); }
.ix-g32 { grid-template-columns:minmax(0,3fr) minmax(0,2fr); }
.ix-stat .l { font-size:13.5px; font-weight:700; color:var(--text-secondary); }
.ix-stat .v { font-size:30px; font-weight:800; letter-spacing:-.5px; line-height:1.15; margin-top:4px; }
.ix-stat .s { font-size:13px; color:var(--text-secondary); margin-top:4px; }
.ix-stat.feature { background:var(--ix-grad); border-color:transparent; color:#fff; }
.ix-stat.feature .l, .ix-stat.feature .s { color:rgba(255,255,255,.82); }
.ix-h2 { font-size:19px; font-weight:800; margin:0 0 12px; display:flex; align-items:center; gap:10px; }
.ix-h2 i { width:34px; height:34px; border-radius:11px; display:grid; place-items:center; font-size:17px; background:var(--ix-soft); color:var(--ix-2); }
html[data-bs-theme="dark"] .ix-h2 i { color:#7dd3fc; }
.ix-formula { border-radius:18px; padding:18px 20px; background:var(--ix-soft); border:1px dashed rgba(14,165,233,.3); }
.ix-formula .f1 { font-size:15px; font-weight:700; color:var(--text-secondary); }
.ix-formula .f2 { font-size:24px; font-weight:800; margin-top:8px; line-height:1.35; }
.ix-formula .f2 .op { color:var(--text-secondary); font-weight:600; padding:0 4px; }
.ix-formula .f2 .res { background:var(--ix-grad); -webkit-background-clip:text; background-clip:text; color:transparent; }
html[data-bs-theme="dark"] .ix-formula .f2 .res { background:linear-gradient(135deg,#67e8f9,#38bdf8 60%,#bae6fd); -webkit-background-clip:text; background-clip:text; }
.ix-rules { list-style:none; margin:14px 0 0; padding:0; display:grid; gap:10px; }
.ix-rules li { display:grid; grid-template-columns:26px minmax(0,1fr); gap:10px; font-size:15px; line-height:1.4; }
.ix-rules li i { width:26px; height:26px; border-radius:8px; display:grid; place-items:center; font-size:14px; background:rgba(16,185,129,.12); color:#059669; }
.ix-table { width:100%; border-collapse:collapse; font-size:14.5px; }
.ix-table th { text-align:left; font-size:12px; font-weight:800; letter-spacing:.7px; text-transform:uppercase; color:var(--text-secondary);
  padding:8px 10px; border-bottom:1px solid var(--ix-line); white-space:nowrap; }
.ix-table td { padding:10px; border-bottom:1px solid var(--ix-line); vertical-align:middle; }
.ix-table tr:last-child td { border-bottom:0; }
.ix-table .r { text-align:right; white-space:nowrap; }
.ix-table tfoot td { font-weight:800; border-top:2px solid var(--ix-line); }
.ix-table a { color:var(--ix-2); font-weight:700; text-decoration:none; }
html[data-bs-theme="dark"] .ix-table a { color:#7dd3fc; }
.ix-muted { color:var(--text-secondary); font-size:13px; }
.ix-chip { display:inline-flex; align-items:center; gap:3px; padding:3px 10px 3px 8px; border-radius:999px; font-size:13px; font-weight:800; white-space:nowrap; }
.ix-chip.up, .ix-chip.success { background:rgba(16,185,129,.12); color:#059669; }
.ix-chip.down, .ix-chip.danger { background:rgba(244,63,94,.12); color:#e11d48; }
.ix-chip.info, .ix-chip.flat { background:var(--ix-soft); color:var(--ix-2); }
.ix-chip.warning { background:rgba(245,158,11,.14); color:#b45309; }
.ix-bar { height:8px; border-radius:99px; background:var(--ix-soft); overflow:hidden; min-width:60px; }
.ix-bar i { display:block; height:100%; border-radius:99px; background:var(--ix-grad); }
.ix-scroll { max-height:420px; overflow:auto; }
.ix-empty { padding:26px 0; text-align:center; color:var(--text-secondary); }
.ix-check { display:flex; align-items:center; gap:8px; font-size:13.5px; color:var(--text-secondary); margin-top:10px; }
.ix-check i { color:#059669; font-size:16px; }
.ix .apexcharts-tooltip { background:transparent !important; border:0 !important; box-shadow:none !important; }
.ix-tip { padding:9px 12px; border-radius:14px; background:rgba(30,27,75,.92); color:#fff; display:grid; gap:2px; font-family:'EB Garamond',Garamond,serif; }
.ix-tip span { font-size:11.5px; opacity:.7; font-weight:700; } .ix-tip b { font-size:15px; }
@media (max-width:1100px) { .ix-g4 { grid-template-columns:repeat(2,minmax(0,1fr)); } .ix-g32, .ix-g2 { grid-template-columns:minmax(0,1fr); } }
@media (max-width:600px) { .ix { padding:14px 12px 40px; } .ix-h1 { font-size:25px; } .ix-g4 { grid-template-columns:minmax(0,1fr) minmax(0,1fr); }
  .ix-stat .v { font-size:23px; } .ix-formula .f2 { font-size:19px; } .ix-card { padding:16px; }
  .ix-table { font-size:13.5px; } .ix-table .hide-sm { display:none; } }
</style>
