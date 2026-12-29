<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px;}
.pg-title{font-size:24px;font-weight:900;color:#111111;margin:0;}
.btn-row{display:flex;gap:8px;flex-wrap:wrap;}
.btn-primary{display:inline-flex;align-items:center;gap:6px;background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;border:none;border-radius:12px;padding:10px 20px;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none;box-shadow:0 4px 14px rgba(2,132,199,.28);transition:transform .2s;}
.btn-primary:hover{transform:translateY(-1px);}
.btn-secondary{display:inline-flex;align-items:center;gap:6px;background:#fff;color:#374151;border:1.5px solid #e5e7eb;border-radius:12px;padding:10px 16px;font-size:15px;font-weight:700;cursor:pointer;text-decoration:none;transition:transform .2s;}
.btn-secondary:hover{border-color:#0284c7;color:#0284c7;transform:translateY(-1px);}

/* Premium KPI Dashboard Cards */
.kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px;}
@media(max-width:1100px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border-radius:18px;border:1px solid #e5e7eb;box-shadow:0 4px 16px rgba(17, 24, 39,0.03);padding:16px 18px;display:flex;align-items:center;gap:12px;transition:transform 0.2s, box-shadow 0.2s;}
.kpi:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(17, 24, 39,0.06);}
.kpi-icon-container{width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.kpi-data{display:flex;flex-direction:column;}
.kpi-val{font-size:24px;font-weight:900;color:#111111;line-height:1.2;}
.kpi-lbl{font-size:12px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:0.5px;margin-top:1px;}
.kpi-sub{font-size:14px;font-weight:700;color:#4b5563;margin-top:2px;}
.kpi.kpi-pending .kpi-val{color:#d97706;}
.kpi.kpi-pending .kpi-sub{color:#b45309;}
.kpi.kpi-paid .kpi-val{color:#059669;}
.kpi.kpi-paid .kpi-sub{color:#047857;}
.kpi.kpi-dispute .kpi-val{color:#dc2626;}
.kpi.kpi-dispute .kpi-sub{color:#b91c1c;}

/* Modern Filter trigger button */
.btn-filter-trigger {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #fff;
  border: 1.5px solid #e5e7eb;
  color: #374151;
  border-radius: 12px;
  padding: 8px 16px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s;
  margin-bottom: 20px;
}
.btn-filter-trigger:hover {
  border-color: #0284c7;
  color: #0284c7;
  background: #f0f9ff;
}
.filter-count-badge {
  background: #0284c7;
  color: #fff;
  border-radius: 99px;
  font-size: 12px;
  padding: 2px 6px;
  font-weight: 800;
  line-height: 1;
}

/* Filter Modal Popup Overlay */
.filter-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  z-index: 9999;
  align-items: center;
  justify-content: center;
}
.filter-overlay.open {
  display: flex;
}
.filter-modal {
  background: #fff;
  border-radius: 22px;
  padding: 28px 30px;
  width: 100%;
  max-width: 440px;
  box-shadow: 0 24px 80px rgba(0, 0, 0, 0.15);
  position: relative;
  animation: filterModalFade 0.2s ease-out;
  box-sizing: border-box;
}
@keyframes filterModalFade {
  from { opacity: 0; margin-top: -15px; }
  to { opacity: 1; margin-top: 0; }
}
.filter-close-btn {
  position: absolute;
  top: 18px;
  right: 18px;
  background: none;
  border: none;
  font-size: 26px;
  color: #000;
  cursor: pointer;
  transition: color 0.15s;
  line-height: 1;
}
.filter-close-btn:hover {
  color: #111111;
}
.filter-modal-title {
  font-size: 19px;
  font-weight: 900;
  color: #111111;
  margin: 0 0 20px;
  display: flex;
  align-items: center;
  gap: 8px;
}
.modal-label {
  display: block;
  font-size: 14px;
  font-weight: 700;
  color: #374151;
  margin-bottom: 6px;
}
.modal-input {
  width: 100%;
  padding: 10px 14px;
  border: 1.5px solid #e5e7eb;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 600;
  outline: none;
  background: #fafafa;
  color: #111111;
  box-sizing: border-box;
  transition: all 0.2s;
}
.modal-input:focus {
  border-color: #0284c7;
  background: #fff;
  box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.08);
}
.filter-modal-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 24px;
}
.btn-reset-filters {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 11px 20px;
  background: #f3f4f6;
  color: #4b5563;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 700;
  text-decoration: none;
  cursor: pointer;
  flex: 1;
  transition: background 0.15s;
}
.btn-reset-filters:hover {
  background: #e5e7eb;
}
.btn-apply-filters {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 11px 20px;
  background: linear-gradient(135deg, #0284c7, #38bdf8);
  color: #fff;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 800;
  cursor: pointer;
  flex: 2;
  box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2);
  transition: transform 0.15s;
}
.btn-apply-filters:hover {
  transform: translateY(-1px);
}

/* Custom Option Chips Selection */
.chip-group {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 4px;
}
.chip-opt {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 8px 14px;
  background: #f3f4f6;
  border: 1.5px solid transparent;
  color: #4b5563;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s;
  user-select: none;
}
.chip-opt:hover {
  background: #e5e7eb;
  color: #1f2937;
}
.chip-opt input[type="radio"] {
  display: none;
}
.chip-opt.active {
  background: #e0f2fe;
  border-color: #0284c7;
  color: #0284c7;
}
.date-range-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}
.mb {
  margin-bottom: 18px;
}

/* Table */
.tbl-wrap{background:#fff;border-radius:18px;border:1px solid #e5e7eb;overflow:hidden;}
table{width:100%;border-collapse:collapse;}
th{font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;padding:10px 14px;border-bottom:1px solid #f1f2f4;text-align:left;background:#f9fafb;white-space:nowrap;}
td{padding:11px 14px;border-bottom:1px solid #f5f6f8;font-size:15px;color:#374151;vertical-align:middle;}
tr:last-child td{border-bottom:none;}
tr.r-row{cursor:pointer;}
tr.r-row:hover td{background:#f6f9fc;}

/* Badges */
.badge{border-radius:6px;padding:3px 9px;font-size:12px;font-weight:800;display:inline-block;}

/* Action buttons */
.act-btn{display:inline-flex;align-items:center;gap:3px;padding:4px 9px;border-radius:7px;font-size:13px;font-weight:700;border:none;cursor:pointer;text-decoration:none;}
.act-view{background:#e0f2fe;color:#0369a1;}
.act-pay{background:#d1fae5;color:#065f46;}
.act-dispute{background:#fef3c7;color:#92400e;}
.act-del{background:#fee2e2;color:#991b1b;}

/* Empty state */
.empty-state{text-align:center;padding:50px 20px;}
.empty-state .icon{font-size:44px;margin-bottom:10px;}
.empty-state p{font-size:16px;color:#000;}

/* Modals */
.modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;align-items:center;justify-content:center;}
.modal-bg.show{display:flex;}
.modal-box{background:#fff;border-radius:20px;padding:28px;width:420px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.18);}
.modal-title{font-size:18px;font-weight:900;color:#111111;margin:0 0 18px;display:flex;align-items:center;gap:8px;}
.modal-box label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:6px;}
.modal-box input,.modal-box select,.modal-box textarea{
    width:100%;padding:10px 13px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:15px;
    font-family:inherit;outline:none;box-sizing:border-box;margin-bottom:14px;
}
.modal-box input:focus,.modal-box select:focus,.modal-box textarea:focus{border-color:#0284c7;}
.modal-box textarea{resize:vertical;min-height:70px;margin-bottom:0;}
.modal-row{display:flex;gap:10px;justify-content:flex-end;margin-top:14px;}
.modal-cancel{padding:9px 18px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:15px;font-weight:700;cursor:pointer;}
.modal-confirm{padding:9px 20px;border-radius:10px;border:none;font-size:15px;font-weight:800;cursor:pointer;color:#fff;}
.modal-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}

@media (max-width: 768px) {
  .wrapper,
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
  .invoices-desktop {
    display: none;
  }
  .invoices-mobile {
    display: block;
    padding: 8px 12px;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 0 !important;
  }
  .page-container {
    padding: 0 !important;
  }
  .pg {
    padding: 16px 12px 40px;
  }
  .kpi-row {
    grid-template-columns: repeat(2, 1fr) !important;
    gap: 10px !important;
  }
  .kpi {
    padding: 14px 12px !important;
    gap: 10px !important;
  }
  .kpi-icon-container {
    width: 36px !important;
    height: 36px !important;
    font-size: 18px !important;
  }
  .kpi-val {
    font-size: 22px !important;
  }
  .kpi-lbl {
    font-size: 11.5px !important;
  }
  .kpi-sub {
    font-size: 13px !important;
  }
  
  .pg-hd {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  .btn-row {
    flex-direction: column;
    align-items: stretch;
    gap: 8px !important;
  }
  .btn-primary, .btn-secondary {
    width: 100%;
    justify-content: center;
    box-sizing: border-box;
    padding: 12px !important;
  }
  
  .btn-filter-trigger {
    width: 100%;
    justify-content: center;
    padding: 11px !important;
  }
  
  .filter-modal {
    max-width: calc(100% - 24px);
    padding: 22px;
  }
  .date-range-grid {
    grid-template-columns: 1fr !important;
    gap: 10px !important;
  }
  
  .invoice-mobile-card {
    background: #fff;
    border-radius: 18px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 4px 16px rgba(17, 24, 39, 0.03);
    padding: 16px;
    margin-bottom: 12px;
    position: relative;
    transition: transform 0.2s;
  }
  .invoice-mobile-card:hover {
    transform: translateY(-2px);
  }
  .invoice-mobile-hd {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
  }
  .invoice-mobile-num {
    font-size: 15px;
    font-weight: 800;
    color: #0284c7;
  }
  .invoice-mobile-affiliate {
    font-size: 16px;
    font-weight: 800;
    color: #111111;
    margin-bottom: 4px;
  }
  .invoice-mobile-school {
    font-size: 13.5px;
    color: #000;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 4px;
  }
  .invoice-mobile-details {
    background: #fcfbfe;
    border: 1px solid #f4f4f5;
    border-radius: 12px;
    padding: 12px;
    font-size: 14px;
    color: #374151;
    margin-bottom: 12px;
  }
  .invoice-mobile-details div {
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .invoice-mobile-details div:last-child {
    margin-bottom: 0;
  }
  .invoice-mobile-details i {
    color: #000;
    width: 14px;
  }
  .invoice-mobile-amt {
    display: flex;
    flex-direction: column !important;
    align-items: flex-start !important;
    gap: 0 !important;
    border-bottom: 1px solid #f4f4f5;
    padding-bottom: 8px;
    margin-bottom: 8px !important;
  }
  .invoice-mobile-actions {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
  }
  .invoice-mobile-actions .act-btn {
    flex: 1;
    justify-content: center;
    box-sizing: border-box;
    padding: 8px !important;
    font-size: 13px !important;
    border-radius: 8px !important;
  }
  .invoice-mobile-actions form {
    flex: 1;
    display: flex;
  }
  .invoice-mobile-actions form button {
    width: 100%;
  }
}

@media (min-width: 769px) {
  .invoices-desktop {
    display: block;
  }
  .invoices-mobile {
    display: none;
  }
}

tfoot td{font-weight:800;font-size:14px;background:#f9fafb;border-top:2px solid #e5e7eb;}

/* ── Reports & Export — redesigned to match Affiliate Billing Reports
     (admin/affiliate_billing/reports.php) V7.5.000. "abr-" prefix kept from
     that page so both reports screens stay pixel-identical if either is
     restyled again. ───────────────────────────────────────────────────── */
:root { --abr-bg: var(--bg-primary, #f5f6f8); --abr-card: var(--bg-card, #fff); --abr-card-2: var(--bg-card-2, #f8fafc); --abr-text: var(--text-primary, #111111); --abr-text-sec: var(--text-secondary, #6b7280); --abr-muted: var(--text-faint, #9ca3af); --abr-border: var(--border-color, #e5e7eb); --abr-accent: var(--accent, #0284c7); --abr-hover: var(--bg-hover, #fcfbfe); }
.abr-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 18px; flex-wrap: wrap; gap: 14px; }
.abr-header h1 { font-size: 28px; font-weight: 900; margin: 0 0 4px; letter-spacing: -.4px; display: flex; align-items: center; gap: 10px; color: var(--abr-text); }
.abr-header p { font-size: 15.5px; color: var(--abr-text-sec); margin: 0; font-weight: 500; }
.abr-scope { display: inline-flex; align-items: center; gap: 6px; margin-top: 8px; font-size: 14px; font-weight: 800; color: #0369a1; background: #e0f2fe; border-radius: 20px; padding: 4px 11px; }
.abr-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.abr-btn { display: inline-flex; align-items: center; gap: 7px; border-radius: 11px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; transition: .18s; font-family: inherit; border: 1.5px solid var(--abr-border); background: var(--abr-card); color: var(--abr-text); white-space: nowrap; line-height: 1; }
.abr-btn i { font-size: 17px; }
.abr-btn:hover { border-color: var(--abr-accent); color: var(--abr-accent); transform: translateY(-1px); }
.abr-btn.exp { background: var(--abr-card-2); }

/* KPIs */
.abr-kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 16px; }
.abr-kpi { background: var(--abr-card); border: 1px solid var(--abr-border); border-radius: 16px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 4px 14px rgba(0,0,0,.02); min-width: 0; }
.abr-kpi-ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; flex: 0 0 auto; }
.abr-kpi-val { font-size: 23px; font-weight: 900; line-height: 1.05; letter-spacing: -.3px; font-variant-numeric: tabular-nums; white-space: nowrap; }
.abr-kpi-lbl { font-size: 12.5px; font-weight: 800; color: var(--abr-text-sec); text-transform: uppercase; letter-spacing: .5px; margin-top: 3px; white-space: nowrap; }
.abr-kpi-sub { font-size: 13px; color: var(--abr-muted); font-weight: 600; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* cards */
.abr-card { background: var(--abr-card); border-radius: 20px; border: 1px solid var(--abr-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.03); margin-bottom: 16px; }
.abr-card-hd { padding: 14px 20px; border-bottom: 1px solid var(--abr-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
.abr-card-hd h3 { margin: 0; font-size: 17px; font-weight: 900; display: flex; align-items: center; gap: 9px; color: var(--abr-text); }
.abr-card-hd h3 i { color: var(--abr-accent); font-size: 19px; }
.abr-hint { font-size: 14px; color: var(--abr-text-sec); font-weight: 600; }
.abr-card-bd { padding: 16px 20px; }

/* filters */
.abr-filters { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; padding: 14px 20px; background: var(--abr-card-2); }
.abr-field { display: flex; flex-direction: column; gap: 5px; min-width: 140px; flex: 1 1 140px; }
.abr-field label { font-size: 12.5px; font-weight: 800; color: var(--abr-text-sec); text-transform: uppercase; letter-spacing: .5px; }
.abr-field select { width: 100%; padding: 9px 34px 9px 12px; border: 1.5px solid var(--abr-border); border-radius: 11px; font-size: 15px; font-family: inherit; outline: none; background: var(--abr-card) url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%239a97ad' stroke-width='2.5'><path d='M6 9l6 6 6-6'/></svg>") no-repeat right 12px center; color: var(--abr-text); appearance: none; -webkit-appearance: none; cursor: pointer; }
.abr-field select:focus { border-color: var(--abr-accent); box-shadow: 0 0 0 3px rgba(2,132,199,.12); }
.abr-filter-actions { display: flex; gap: 8px; align-items: center; }
.abr-btn.filter { display: inline-flex; align-items: center; gap: 7px; border-radius: 11px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; border: none; background: var(--accent-grad); color: #fff; box-shadow: 0 4px 12px rgba(2,132,199,.22); }
.abr-btn.reset { color: var(--abr-text-sec); background: transparent; border-color: transparent; padding: 10px 12px; }

/* two-column analytics */
.abr-two { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 16px; align-items: start; }
.abr-status { display: flex; flex-direction: column; gap: 10px; }
.abr-status-row { display: grid; grid-template-columns: 130px 1fr auto; gap: 10px; align-items: center; font-size: 15px; }
.abr-status-row .lbl { display: inline-flex; align-items: center; gap: 6px; font-weight: 800; border-radius: 20px; padding: 3px 10px 3px 8px; font-size: 13px; white-space: nowrap; }
.abr-status-row .lbl::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .85; }
.abr-status-row .bar { height: 10px; border-radius: 6px; background: var(--abr-border); overflow: hidden; }
.abr-status-row .bar > span { display: block; height: 100%; border-radius: 6px; }
.abr-status-row .num { font-weight: 900; font-variant-numeric: tabular-nums; white-space: nowrap; text-align: right; }
.abr-status-row .num small { display: block; font-weight: 700; color: var(--abr-muted); font-size: 13px; }
.abr-rate { margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--abr-border); display: flex; align-items: center; gap: 14px; }
.abr-rate .big { font-size: 30px; font-weight: 900; color: var(--abr-accent); font-variant-numeric: tabular-nums; }
.abr-rate .bar { flex: 1; height: 10px; border-radius: 6px; background: var(--abr-border); overflow: hidden; }
.abr-rate .bar > span { display: block; height: 100%; background: linear-gradient(90deg, #0284c7, #7dd3fc); border-radius: 6px; }
.abr-rate .txt { font-size: 14px; font-weight: 700; color: var(--abr-text-sec); white-space: nowrap; }

/* monthly trend (pure CSS) */
.abr-chart { display: grid; grid-template-columns: repeat(12, 1fr); gap: 6px; align-items: end; height: 170px; padding: 6px 0 0; }
.abr-col { display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; gap: 4px; min-width: 0; }
.abr-col .stack { width: 100%; max-width: 34px; display: flex; flex-direction: column; justify-content: flex-end; height: 100%; }
.abr-col .b { width: 100%; border-radius: 6px 6px 0 0; background: #bae6fd; position: relative; min-height: 2px; }
.abr-col .b > i { position: absolute; left: 0; right: 0; bottom: 0; border-radius: 6px 6px 0 0; background: linear-gradient(180deg, #0284c7, #0369a1); }
.abr-col .m { font-size: 12px; font-weight: 800; color: var(--abr-muted); text-transform: uppercase; }
.abr-col.cur .m { color: var(--abr-accent); }
.abr-col .v { font-size: 12px; font-weight: 800; color: var(--abr-text-sec); font-variant-numeric: tabular-nums; white-space: nowrap; }
.abr-legend { display: flex; gap: 14px; font-size: 13.5px; color: var(--abr-text-sec); font-weight: 700; margin-top: 10px; }
.abr-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }

/* tables */
.abr-scroll { overflow-x: auto; }
.abr-tbl { width: 100%; border-collapse: collapse; }
.abr-tbl th { font-size: 12.5px; font-weight: 800; color: var(--abr-text-sec); text-transform: uppercase; letter-spacing: .6px; padding: 11px 16px; border-bottom: 1px solid var(--abr-border); text-align: left; background: var(--abr-card-2); white-space: nowrap; }
.abr-tbl th.num, .abr-tbl td.num { text-align: right; }
.abr-tbl td { padding: 12px 16px; border-bottom: 1px solid var(--abr-border); font-size: 15px; vertical-align: middle; color: var(--abr-text); }
.abr-tbl tbody tr:last-child td { border-bottom: none; }
.abr-tbl tbody tr:hover td { background: var(--abr-hover); }
.abr-tbl tfoot td { font-weight: 900; background: var(--abr-card-2); border-top: 2px solid var(--abr-border); font-variant-numeric: tabular-nums; }
.abr-tbl .money { font-weight: 800; font-variant-numeric: tabular-nums; white-space: nowrap; }
.abr-tbl .paid { color: #059669; } .abr-tbl .due { color: #b45309; } .abr-tbl .settled { color: #059669; font-weight: 800; }
.abr-inv-no { font-weight: 900; color: #0284c7; text-decoration: none; }
.abr-inv-no:hover { text-decoration: underline; }
.abr-sub { font-size: 13px; color: var(--abr-muted); font-weight: 600; margin-top: 2px; }
.abr-chip { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .3px; border-radius: 6px; padding: 3px 8px; white-space: nowrap; display: inline-block; }
.abr-badge { border-radius: 20px; padding: 3px 10px 3px 8px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
.abr-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .85; }
.abr-empty { text-align: center; padding: 56px 20px; color: var(--abr-text-sec); }
.abr-empty .ic { font-size: 46px; margin-bottom: 12px; opacity: .6; }
.abr-empty p { font-size: 16px; font-weight: 600; margin: 0 0 12px; }
.abr-mini { display: inline-flex; align-items: center; gap: 4px; font-size: 13.5px; font-weight: 800; color: var(--abr-accent); text-decoration: none; white-space: nowrap; }
.abr-mini:hover { text-decoration: underline; }

/* mobile cards for the detail list */
.abr-mcards { display: none; }
@media (max-width: 1200px) { .abr-kpis { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 1000px) { .abr-two { grid-template-columns: 1fr; } }
@media (max-width: 760px) {
  .abr-header h1 { font-size: 24px; }
  .abr-actions { width: 100%; } .abr-actions .abr-btn { flex: 1 1 auto; justify-content: center; }
  .abr-kpis { grid-template-columns: repeat(2, 1fr); gap: 8px; }
  .abr-kpi { padding: 12px 13px; gap: 10px; } .abr-kpi-ic { width: 36px; height: 36px; font-size: 18px; } .abr-kpi-val { font-size: 20px; }
  .abr-filters { padding: 12px 14px; } .abr-field { min-width: calc(50% - 5px); flex: 1 1 calc(50% - 5px); } .abr-filter-actions { width: 100%; } .abr-filter-actions .abr-btn { flex: 1; justify-content: center; }
  .abr-status-row { grid-template-columns: 110px 1fr auto; }
  .abr-chart { height: 130px; gap: 3px; } .abr-col .v { display: none; }
  .abr-scroll.detail { display: none; }
  .abr-mcards { display: flex; flex-direction: column; gap: 10px; padding: 12px; }
  .abr-mc { border: 1px solid var(--abr-border); border-radius: 14px; padding: 12px 14px; background: var(--abr-card); }
  .abr-mc-hd { display: flex; justify-content: space-between; gap: 8px; align-items: flex-start; }
  .abr-mc-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; margin-top: 10px; }
  .abr-mc-grid .k { font-size: 11.5px; font-weight: 800; color: var(--abr-muted); text-transform: uppercase; letter-spacing: .4px; }
  .abr-mc-grid .v { font-size: 15.5px; font-weight: 900; margin-top: 2px; font-variant-numeric: tabular-nums; }
}
@media print { .abr-actions, .abr-filters, .abr-mcards, .abr-mini, .btn-row { display: none !important; } .abr-card { break-inside: avoid; box-shadow: none; } .pg { padding: 0; background: #fff; } }
</style>

<?php
/**
 * V7.5.000 — Reports & Export aggregates, computed up front exactly like
 * admin/affiliate_billing/reports.php: every number below comes from
 * $reportInvoices — the SAME rows the CSV/Excel/PDF exports receive for the
 * same filters — so the screen and the download can never disagree.
 */
if ($tab === 'reports') {
    $mShort = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $mLong  = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    $usd       = fn($v): string => '$' . number_format((float) $v, 2);
    $statusLbl = fn(string $s): string => ucfirst(str_replace('_', ' ', $s));
    $today     = strtotime('today');
    $OPEN      = ['pending', 'partially_paid', 'overdue', 'disputed'];
    $STATUS    = ['paid' => ['#d1fae5', '#065f46'], 'pending' => ['#e0f2fe', '#0369a1'], 'partially_paid' => ['#fef3c7', '#92400e'], 'overdue' => ['#fee2e2', '#991b1b'], 'disputed' => ['#fef3c7', '#b45309'], 'cancelled' => ['#f1f5f9', '#475569']];

    $n = count($reportInvoices); $billed = 0.0; $paid = 0.0; $outstanding = 0.0; $overdueAmt = 0.0; $cancelledAmt = 0.0;
    $byStatus = []; $byAff = []; $byMonth = array_fill(1, 12, ['billed' => 0.0, 'paid' => 0.0, 'n' => 0]);
    foreach ($reportInvoices as $inv) {
        $t = (float) $inv['amount']; $p = (float) $inv['amount_paid']; $s = (string) $inv['status'];
        $billed += $t; $paid += $p;
        if (in_array($s, $OPEN, true)) { $outstanding += max(0.0, $t - $p); }
        if ($s === 'overdue') { $overdueAmt += max(0.0, $t - $p); }
        if ($s === 'cancelled') { $cancelledAmt += $t; }
        $byStatus[$s] ??= ['n' => 0, 'amount' => 0.0]; $byStatus[$s]['n']++; $byStatus[$s]['amount'] += $t;
        $aid = (int) $inv['affiliate_id'];
        $byAff[$aid] ??= ['name' => $inv['affiliate_name'] ?: 'Affiliate #' . $aid, 'n' => 0, 'billed' => 0.0, 'paid' => 0.0, 'outstanding' => 0.0, 'overdue' => 0];
        $byAff[$aid]['n']++; $byAff[$aid]['billed'] += $t; $byAff[$aid]['paid'] += $p;
        if (in_array($s, $OPEN, true)) { $byAff[$aid]['outstanding'] += max(0.0, $t - $p); }
        if ($s === 'overdue') { $byAff[$aid]['overdue']++; }
        $iy = (int) date('Y', strtotime($inv['period_start'])); $im = (int) date('n', strtotime($inv['period_start']));
        if ($iy === (int) $reportFilters['year']) { $byMonth[$im]['billed'] += $t; $byMonth[$im]['paid'] += $p; $byMonth[$im]['n']++; }
    }
    uasort($byAff, fn($a, $b) => $b['billed'] <=> $a['billed']);
    $collectRate = $billed > 0 ? (int) round($paid / $billed * 100) : 0;
    $maxMonth    = max(1e-9, max(array_map(fn($m) => $m['billed'], $byMonth)));

    $exportParams = http_build_query(array_filter([
        'affiliate_id' => $reportFilters['affiliate_id'] ?? '',
        'status'       => $reportFilters['status'] ?? '',
        'year'         => $reportFilters['year'] ?? '',
        'month'        => $reportFilters['month'] ?? '',
    ]));
    $scopeLabel = ((int) ($reportFilters['month'] ?? 0) ? $mLong[(int) $reportFilters['month']] . ' ' : '') . (int) $reportFilters['year']
        . (!empty($reportFilters['affiliate_id']) ? ' · ' . (array_column($reportAffiliates, 'name', 'id')[(int) $reportFilters['affiliate_id']] ?? 'affiliate #' . $reportFilters['affiliate_id']) : ' · all affiliates')
        . (!empty($reportFilters['status']) ? ' · ' . $statusLbl($reportFilters['status']) : '');
}
?>
<div class="pg">

    <?php if ($tab === 'reports'): ?>
    <!-- ══ Header — mirrors Affiliate Billing Reports ══ -->
    <div class="abr-header">
      <div>
        <h1>Rental Billing Reports<?= help_button('admin.rental_billing.reports') ?></h1>
        <p>Invoicing history by rental affiliate, period and status — the figures below are exactly what the exports contain.</p>
        <div class="abr-scope"><i class="ri-filter-3-line"></i> <?= esc($scopeLabel) ?> · <?= $n ?> invoice<?= $n === 1 ? '' : 's' ?></div>
      </div>
      <div class="abr-actions">
        <a href="<?= esc(base_url('admin/rental-billing/export/csv?' . $exportParams)) ?>" class="abr-btn exp"><i class="ri-file-text-line"></i> CSV</a>
        <a href="<?= esc(base_url('admin/rental-billing/export/excel?' . $exportParams)) ?>" class="abr-btn exp"><i class="ri-file-excel-line"></i> Excel</a>
        <a href="<?= esc(base_url('admin/rental-billing/export/pdf?' . $exportParams)) ?>" class="abr-btn exp" target="_blank"><i class="ri-file-pdf-line"></i> PDF</a>
        <button type="button" class="abr-btn" onclick="window.print()"><i class="ri-printer-line"></i> Print</button>
        <a data-back href="<?= base_url('admin/rental-billing') ?>" class="abr-btn"><i class="ri-arrow-left-line"></i> Back</a>
      </div>
    </div>
    <?php else: ?>
    <!-- Header -->
    <div class="pg-hd">
        <div>
            <h1 class="pg-title">Rental Billing<?= help_button('admin.rental_billing') ?></h1>
            <p style="font-size:14px;color:#000;margin:4px 0 0;">Step 26 — Hourly, weekly and monthly billing for rental affiliates</p>
        </div>
        <div class="btn-row">
            <a href="<?= base_url('admin/rental-billing?tab=reports') ?>" class="btn-secondary"><i class="ri-file-chart-line"></i> Reports</a>
            <?php if (in_array($role, ['super_admin','school_admin'])): ?>
            <button class="btn-secondary" onclick="showModal('generateModal')">
                <i class="ri-magic-line"></i> Auto-Generate
            </button>
            <a href="<?= base_url('admin/rental-billing/create') ?>" class="btn-primary">
                <i class="ri-add-line"></i> Manual Invoice
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Flash messages -->
    <?php if (session()->getFlashdata('success')): ?>
        <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;font-weight:600;">
            <i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;font-weight:600;">
            <i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('errors')): ?>
        <div style="background:#fef2f2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;">
            <?php foreach ((array) session()->getFlashdata('errors') as $e): ?>
                <div><i class="ri-error-warning-line"></i> <?= esc($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'invoices'): ?>
<!-- KPI cards -->
    <div class="kpi-row">
        <div class="ds-kpi">
            <div class="kpi-icon-container" style="background:#e0f2fe;color:#0284c7;">
                <i class="ri-file-list-3-line"></i>
            </div>
            <div class="kpi-data">
                <div class="kpi-val"><?= $stats['total_invoices'] ?></div>
                <div class="kpi-lbl">Total Invoices</div>
                <div class="kpi-sub">$<?= number_format($stats['total_amount'], 2) ?></div>
            </div>
        </div>
        <div class="ds-kpi kpi-pending">
            <div class="kpi-icon-container" style="background:#fef3c7;color:#d97706;">
                <i class="ri-time-line"></i>
            </div>
            <div class="kpi-data">
                <div class="kpi-val"><?= $stats['pending'] ?></div>
                <div class="kpi-lbl">Pending</div>
                <div class="kpi-sub">$<?= number_format($stats['pending_amount'], 2) ?></div>
            </div>
        </div>
        <div class="ds-kpi kpi-paid">
            <div class="kpi-icon-container" style="background:#d1fae5;color:#059669;">
                <i class="ri-checkbox-circle-line"></i>
            </div>
            <div class="kpi-data">
                <div class="kpi-val"><?= $stats['paid'] ?></div>
                <div class="kpi-lbl">Paid</div>
                <div class="kpi-sub">$<?= number_format($stats['paid_amount'], 2) ?></div>
            </div>
        </div>
        <div class="ds-kpi kpi-dispute">
            <div class="kpi-icon-container" style="background:#fee2e2;color:#dc2626;">
                <i class="ri-error-warning-line"></i>
            </div>
            <div class="kpi-data">
                <div class="kpi-val"><?= $stats['disputed'] ?></div>
                <div class="kpi-lbl">Disputed</div>
                <div class="kpi-sub">$<?= number_format($stats['disputed_amount'], 2) ?></div>
            </div>
        </div>
    </div>

    <!-- Filter Button Trigger -->
    <button type="button" class="btn-filter-trigger" onclick="openFilters()">
      <i class="ri-equalizer-line"></i> Filter Invoices
      <?php
        $activeFilterCount = 0;
        if(!empty($filters['status'])) $activeFilterCount++;
        if(!empty($filters['affiliate_id'])) $activeFilterCount++;
        if(!empty($filters['school_id'])) $activeFilterCount++;
        if(!empty($filters['period_start'])) $activeFilterCount++;
        if(!empty($filters['period_end'])) $activeFilterCount++;
        if($activeFilterCount > 0):
      ?>
        <span class="filter-count-badge"><?= $activeFilterCount ?></span>
      <?php endif; ?>
    </button>

    <!-- Invoices table -->
    <div class="ds-tbl">
        <?php if (empty($invoices)): ?>
            <div class="empty-state">
                <div class="icon">🧾</div>
                <p>No invoices yet.<br>Use <strong>Auto-Generate</strong> to calculate from schedules, or create one manually.</p>
            </div>
        <?php else: ?>
        
        <!-- Desktop Table View -->
        <div class="invoices-desktop">
            <table>
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Affiliate</th>
                        <th>School</th>
                        <th>Period</th>
                        <th>Amount</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Paid At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($invoices as $inv): ?>
                    <?php $invNum = 'INV-' . str_pad($inv['id'], 5, '0', STR_PAD_LEFT); ?>
                    <tr class="r-row" onclick="window.location='<?= base_url('admin/rental-billing/view/'.$inv['id']) ?>'">
                        <td>
                            <div style="font-weight:800;font-size:14px;color:#0284c7;"><?= $invNum ?></div>
                            <div style="font-size:12px;color:#000;"><?= date('d M Y', strtotime($inv['created_at'])) ?></div>
                        </td>
                        <td>
                            <div style="font-weight:700;font-size:14px;"><?= esc($inv['affiliate_name'] ?? '—') ?></div>
                        </td>
                        <td style="font-size:14px;"><?= esc($inv['school_name'] ?? '—') ?></td>
                        <td>
                            <div style="font-size:14px;font-weight:600;"><?= date('d M', strtotime($inv['period_start'])) ?></div>
                            <div style="font-size:12px;color:#000;">to <?= date('d M Y', strtotime($inv['period_end'])) ?></div>
                        </td>
                        <td>
                            <div style="font-size:17px;font-weight:900;color:#111111;">$<?= number_format($inv['amount'], 2) ?></div>
                        </td>
                        <td>
                            <span class="ds-badge ds-badge-<?= $inv['billing_type'] ?>">
                                <?= str_replace('_', ' ', ucfirst($inv['billing_type'])) ?>
                            </span>
                        </td>
                        <td><span class="ds-badge ds-badge-<?= $inv['status'] ?>"><?= ucfirst($inv['status']) ?></span></td>
                        <td style="font-size:13px;color:#000;">
                            <?= $inv['paid_at'] ? date('d M Y', strtotime($inv['paid_at'])) : '—' ?>
                        </td>
                        <td onclick="event.stopPropagation()">
                            <div style="display:flex;gap:4px;">
                                <a href="<?= base_url('admin/rental-billing/view/'.$inv['id']) ?>"
                                   class="act-btn act-view" title="View Invoice"><i class="ri-eye-line"></i></a>
                                <?php if ($inv['status'] === 'pending' && in_array($role, ['super_admin','school_admin'])): ?>
                                    <button class="act-btn act-pay"
                                        onclick="openPaidModal(<?= $inv['id'] ?>, '<?= $invNum ?>')"
                                        title="Mark Paid"><i class="ri-checkbox-circle-line"></i></button>
                                    <button class="act-btn act-dispute"
                                        onclick="openDisputeModal(<?= $inv['id'] ?>, '<?= $invNum ?>')"
                                        title="Raise Dispute"><i class="ri-error-warning-line"></i></button>
                                    <form method="post" action="<?= base_url('admin/rental-billing/delete/'.$inv['id']) ?>"
                                        onsubmit="return confirm('Delete <?= $invNum ?>?');" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="act-btn act-del" title="Delete"><i class="ri-delete-bin-line"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Mobile Invoices List View -->
        <div class="invoices-mobile">
            <?php foreach ($invoices as $inv): ?>
            <?php $invNum = 'INV-' . str_pad($inv['id'], 5, '0', STR_PAD_LEFT); ?>
            <div class="invoice-mobile-card" onclick="if(!event.target.closest('button') && !event.target.closest('a') && !event.target.closest('form')) window.location='<?= base_url('admin/rental-billing/view/'.$inv['id']) ?>'">
                <div class="invoice-mobile-hd">
                    <span class="invoice-mobile-num"><?= $invNum ?></span>
                    <span class="ds-badge ds-badge-<?= $inv['status'] ?>"><?= ucfirst($inv['status']) ?></span>
                </div>
                
                <div class="invoice-mobile-affiliate"><?= esc($inv['affiliate_name'] ?? '—') ?></div>
                <div class="invoice-mobile-school"><i class="ri-bank-line" style="color:#000;"></i> <?= esc($inv['school_name'] ?? '—') ?></div>
                
                <div class="invoice-mobile-details">
                    <div class="invoice-mobile-amt">
                        <span style="font-size: 13px; color:#000; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Amount</span>
                        <div style="font-size: 18px; font-weight: 900; color: #111111; margin-top: 1px;">$<?= number_format($inv['amount'], 2) ?></div>
                    </div>
                    <div><i class="ri-calendar-line"></i> <?= date('d M Y', strtotime($inv['period_start'])) ?> to <?= date('d M Y', strtotime($inv['period_end'])) ?></div>
                    <div><i class="ri-price-tag-3-line"></i> <?= str_replace('_', ' ', ucfirst($inv['billing_type'])) ?></div>
                    <?php if($inv['paid_at']): ?>
                        <div style="color: #059669; font-weight: 600;"><i class="ri-checkbox-circle-line"></i> Settled <?= date('d M Y', strtotime($inv['paid_at'])) ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="invoice-mobile-actions" onclick="event.stopPropagation()">
                    <a href="<?= base_url('admin/rental-billing/view/'.$inv['id']) ?>" class="act-btn act-view"><i class="ri-eye-line"></i> View</a>
                    <?php if ($inv['status'] === 'pending' && in_array($role, ['super_admin','school_admin'])): ?>
                        <button class="act-btn act-pay" onclick="openPaidModal(<?= $inv['id'] ?>, '<?= $invNum ?>')"><i class="ri-checkbox-circle-line"></i> Pay</button>
                        <button class="act-btn act-dispute" onclick="openDisputeModal(<?= $inv['id'] ?>, '<?= $invNum ?>')"><i class="ri-error-warning-line"></i> Dispute</button>
                        <form method="post" action="<?= base_url('admin/rental-billing/delete/'.$inv['id']) ?>" onsubmit="return confirm('Delete <?= $invNum ?>?');" style="margin:0;">
                            <?= csrf_field() ?>
                            <button type="submit" class="act-btn act-del"><i class="ri-delete-bin-line"></i> Delete</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php endif; ?>
    </div>


    <?php else: ?>

    <!-- ══ Reports & Export ══ (V7.5.000 — redesigned to match Affiliate
         Billing Reports; same RentalBillingModel::forReport() query and the
         same CSV/Excel/PDF export endpoints, unchanged. Read-only apart from
         filtering and exporting. ══ -->

    <!-- Filters -->
    <div class="abr-card">
        <form method="get" action="<?= base_url('admin/rental-billing') ?>" class="abr-filters">
            <input type="hidden" name="tab" value="reports">
            <div class="abr-field"><label for="r-aff">Affiliate</label>
                <select name="affiliate_id" id="r-aff"><option value="">All Affiliates</option>
                    <?php foreach ($reportAffiliates as $af): ?>
                    <option value="<?= $af['id'] ?>" <?= ((int)($reportFilters['affiliate_id']??0)==(int)$af['id']) ? 'selected' : '' ?>><?= esc($af['name']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="abr-field"><label for="r-status">Status</label>
                <select name="status" id="r-status"><option value="">All Statuses</option>
                    <?php foreach (['pending','partially_paid','paid','overdue','disputed','cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= (($reportFilters['status']??'')===$s) ? 'selected' : '' ?>><?= $statusLbl($s) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="abr-field"><label for="r-year">Year</label>
                <select name="year" id="r-year">
                    <?php for ($y = (int) date('Y') + 1; $y >= (int) date('Y') - 3; $y--): ?>
                    <option value="<?= $y ?>" <?= ((int)($reportFilters['year']??0)==$y) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select></div>
            <div class="abr-field"><label for="r-month">Month</label>
                <select name="month" id="r-month"><option value="">All Months</option>
                    <?php for ($m=1; $m<=12; $m++): ?>
                    <option value="<?= $m ?>" <?= ((int)($reportFilters['month']??0)==$m) ? 'selected' : '' ?>><?= $mLong[$m] ?></option>
                    <?php endfor; ?>
                </select></div>
            <div class="abr-filter-actions">
                <button type="submit" class="abr-btn filter"><i class="ri-filter-3-line"></i> Run Report</button>
                <a href="<?= base_url('admin/rental-billing?tab=reports') ?>" class="abr-btn reset">Reset</a>
            </div>
        </form>
    </div>

    <?php if (empty($reportInvoices)): ?>
        <div class="abr-card"><div class="abr-empty"><div class="ic">📑</div><p>No invoices match the selected filters.</p><a href="<?= base_url('admin/rental-billing?tab=reports') ?>" class="abr-btn">Reset filters</a></div></div>
    <?php else: ?>

    <!-- ══ KPIs (filtered set) ══ -->
    <div class="abr-kpis">
        <div class="abr-kpi"><div class="abr-kpi-ic" style="background:#e0f2fe;color:#0369a1;"><i class="ri-file-list-3-line"></i></div><div><div class="abr-kpi-val"><?= $n ?></div><div class="abr-kpi-lbl">Invoices</div><div class="abr-kpi-sub"><?= count($byAff) ?> affiliate<?= count($byAff) === 1 ? '' : 's' ?></div></div></div>
        <div class="abr-kpi"><div class="abr-kpi-ic" style="background:#e0f2fe;color:#0284c7;"><i class="ri-bill-line"></i></div><div><div class="abr-kpi-val"><?= $usd($billed) ?></div><div class="abr-kpi-lbl">Billed</div><div class="abr-kpi-sub"><?= $cancelledAmt > 0 ? 'incl. ' . $usd($cancelledAmt) . ' cancelled' : 'gross invoiced' ?></div></div></div>
        <div class="abr-kpi"><div class="abr-kpi-ic" style="background:#d1fae5;color:#059669;"><i class="ri-hand-coin-line"></i></div><div><div class="abr-kpi-val" style="color:#059669;"><?= $usd($paid) ?></div><div class="abr-kpi-lbl">Collected</div><div class="abr-kpi-sub"><?= $collectRate ?>% of billed</div></div></div>
        <div class="abr-kpi"><div class="abr-kpi-ic" style="background:#fef3c7;color:#b45309;"><i class="ri-time-line"></i></div><div><div class="abr-kpi-val" style="color:<?= $outstanding > 0.005 ? '#b45309' : '#059669' ?>;"><?= $usd($outstanding) ?></div><div class="abr-kpi-lbl">Outstanding</div><div class="abr-kpi-sub"><?= array_sum(array_map(fn($s) => $byStatus[$s]['n'] ?? 0, ['pending','partially_paid','overdue','disputed'])) ?> open invoices</div></div></div>
        <div class="abr-kpi"><div class="abr-kpi-ic" style="background:#fee2e2;color:#dc2626;"><i class="ri-error-warning-line"></i></div><div><div class="abr-kpi-val" style="color:<?= $overdueAmt > 0.005 ? '#dc2626' : 'var(--abr-muted)' ?>;"><?= $usd($overdueAmt) ?></div><div class="abr-kpi-lbl">Overdue</div><div class="abr-kpi-sub"><?= $byStatus['overdue']['n'] ?? 0 ?> invoice<?= ($byStatus['overdue']['n'] ?? 0) === 1 ? '' : 's' ?> past due</div></div></div>
    </div>

    <div class="abr-two">
        <!-- ══ Status breakdown ══ -->
        <div class="abr-card">
            <div class="abr-card-hd"><h3><i class="ri-pie-chart-2-line"></i> By Status</h3><span class="abr-hint">share of billed amount</span></div>
            <div class="abr-card-bd">
                <div class="abr-status">
                    <?php foreach (['paid','partially_paid','pending','overdue','disputed','cancelled'] as $s): if (empty($byStatus[$s])) continue; [$bg, $fg] = $STATUS[$s]; $share = $billed > 0 ? $byStatus[$s]['amount'] / $billed * 100 : 0; ?>
                    <div class="abr-status-row">
                        <span class="lbl" style="background:<?= $bg ?>;color:<?= $fg ?>;"><?= $statusLbl($s) ?></span>
                        <div class="bar"><span style="width:<?= (int) round($share) ?>%;background:<?= $fg ?>;"></span></div>
                        <div class="num"><?= $usd($byStatus[$s]['amount']) ?><small><?= $byStatus[$s]['n'] ?> inv · <?= (int) round($share) ?>%</small></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="abr-rate">
                    <div class="big"><?= $collectRate ?>%</div>
                    <div class="bar"><span style="width:<?= $collectRate ?>%"></span></div>
                    <div class="txt">collection rate<br><?= $usd($paid) ?> of <?= $usd($billed) ?></div>
                </div>
            </div>
        </div>

        <!-- ══ Monthly trend ══ -->
        <div class="abr-card">
            <div class="abr-card-hd"><h3><i class="ri-bar-chart-2-line"></i> Monthly Trend <?= (int) $reportFilters['year'] ?></h3><span class="abr-hint">billed vs collected per invoice period</span></div>
            <div class="abr-card-bd">
                <div class="abr-chart">
                    <?php foreach ($byMonth as $m => $mm): $h = $mm['billed'] > 0 ? max(4, (int) round($mm['billed'] / $maxMonth * 100)) : 0; $ph = $mm['billed'] > 0 ? (int) round($mm['paid'] / $mm['billed'] * 100) : 0; ?>
                    <div class="abr-col <?= ((int) $reportFilters['year'] === (int) date('Y') && $m === (int) date('n')) ? 'cur' : '' ?>" title="<?= $mLong[$m] ?>: billed <?= $usd($mm['billed']) ?>, collected <?= $usd($mm['paid']) ?>, <?= $mm['n'] ?> invoice<?= $mm['n'] === 1 ? '' : 's' ?>">
                        <div class="v"><?= $mm['billed'] > 0 ? '$' . number_format($mm['billed'] / 1000, 1) . 'k' : '' ?></div>
                        <div class="stack"><div class="b" style="height:<?= $h ?>%;"><i style="height:<?= $ph ?>%;"></i></div></div>
                        <div class="m"><?= $mShort[$m] ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="abr-legend"><span><i style="background:#bae6fd;"></i>Billed</span><span><i style="background:#0284c7;"></i>Collected</span></div>
            </div>
        </div>
    </div>

    <!-- ══ By affiliate ══ -->
    <div class="abr-card">
        <div class="abr-card-hd"><h3><i class="ri-community-line"></i> By Affiliate</h3><span class="abr-hint">ranked by billed amount</span></div>
        <div class="abr-scroll">
            <table class="abr-tbl" style="min-width:720px;">
                <thead><tr><th>Affiliate</th><th class="num">Invoices</th><th class="num">Billed</th><th class="num">Collected</th><th class="num">Outstanding</th><th>Collection</th><th class="num">Overdue</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($byAff as $aid => $ba): $rate = $ba['billed'] > 0 ? (int) round($ba['paid'] / $ba['billed'] * 100) : 0; ?>
                    <tr>
                        <td style="font-weight:800;"><?= esc($ba['name']) ?></td>
                        <td class="num"><?= $ba['n'] ?></td>
                        <td class="num money"><?= $usd($ba['billed']) ?></td>
                        <td class="num money paid"><?= $usd($ba['paid']) ?></td>
                        <td class="num money <?= $ba['outstanding'] > 0.005 ? 'due' : 'settled' ?>"><?= $usd($ba['outstanding']) ?></td>
                        <td style="min-width:140px;"><div style="display:flex;align-items:center;gap:8px;"><div style="flex:1;height:8px;border-radius:5px;background:var(--abr-border);overflow:hidden;"><span style="display:block;height:100%;width:<?= $rate ?>%;background:linear-gradient(90deg,#10b981,#34d399);border-radius:5px;"></span></div><b style="font-size:14px;"><?= $rate ?>%</b></div></td>
                        <td class="num" style="color:<?= $ba['overdue'] > 0 ? '#dc2626' : 'var(--abr-muted)' ?>;font-weight:800;"><?= $ba['overdue'] ?></td>
                        <td class="num"><a href="<?= esc(base_url('admin/rental-billing?' . http_build_query(['tab' => 'reports', 'affiliate_id' => $aid, 'status' => $reportFilters['status'], 'year' => $reportFilters['year'], 'month' => $reportFilters['month']]))) ?>" class="abr-mini"><i class="ri-filter-3-line"></i> Only this</a> &nbsp; <a href="<?= base_url('admin/rental-affiliates/view/' . (int) $aid) ?>" class="abr-mini"><i class="ri-user-line"></i> View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><td>Total</td><td class="num"><?= $n ?></td><td class="num"><?= $usd($billed) ?></td><td class="num paid"><?= $usd($paid) ?></td><td class="num"><?= $usd($outstanding) ?></td><td><?= $collectRate ?>%</td><td class="num"><?= $byStatus['overdue']['n'] ?? 0 ?></td><td></td></tr></tfoot>
            </table>
        </div>
    </div>

    <!-- ══ Invoice detail ══ -->
    <div class="abr-card">
        <div class="abr-card-hd"><h3><i class="ri-file-list-3-line"></i> Invoice Detail</h3><span class="abr-hint"><?= $n ?> row<?= $n === 1 ? '' : 's' ?><?= $n >= 300 ? ' · showing the first 300 — narrow the filters or use an export for the full set' : '' ?></span></div>
        <div class="abr-scroll detail">
            <table class="abr-tbl" style="min-width:1080px;">
                <thead><tr><th>Invoice #</th><th>Affiliate</th><th>Agreement</th><th>Hours</th><th>Period</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th><th>Due Date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($reportInvoices as $inv):
                    $invNum = $inv['invoice_number'] ?: ('INV-' . str_pad($inv['id'], 5, '0', STR_PAD_LEFT));
                    $bal    = max(0.0, round((float) $inv['amount'] - (float) $inv['amount_paid'], 2));
                    $late   = $bal > 0.005 && $inv['status'] !== 'cancelled' && $inv['due_date'] && strtotime($inv['due_date']) < $today;
                    $hrs    = $inv['scheduled_hours'] !== null ? (float) $inv['scheduled_hours'] + (float) ($inv['extra_hours'] ?? 0) : null;
                    [$sBg, $sFg] = $STATUS[$inv['status']] ?? $STATUS['cancelled'];
                ?>
                    <tr>
                        <td><a href="<?= base_url('admin/rental-billing/view/' . (int) $inv['id']) ?>" class="abr-inv-no"><?= esc($invNum) ?></a></td>
                        <td style="font-weight:800;"><?= esc($inv['affiliate_name'] ?: 'Affiliate #' . $inv['affiliate_id']) ?></td>
                        <td>
                            <?php if ($inv['agreement_id']): ?>
                                <a href="<?= base_url('admin/rental-agreements/view/' . (int) $inv['agreement_id']) ?>" class="abr-mini">#<?= (int) $inv['agreement_id'] ?></a>
                                <div class="abr-sub"><?= esc(str_replace('_', ' ', $inv['agreement_billing_type'] ?? '')) ?><?= $inv['billing_frequency'] ? ' · ' . esc($inv['billing_frequency']) : '' ?></div>
                            <?php else: ?>
                                <span class="abr-chip" style="background:#f1f5f9;color:#334155;"><?= $inv['billing_type'] === 'manual' ? 'Manual' : 'Legacy' ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="money"><?php if ($hrs !== null): ?><?= rtrim(rtrim(number_format($hrs, 2), '0'), '.') ?> h<?php if ((float) ($inv['extra_hours'] ?? 0) > 0): ?><div class="abr-sub">incl. <?= rtrim(rtrim(number_format((float) $inv['extra_hours'], 2), '0'), '.') ?> extra</div><?php endif; ?><?php else: ?>—<?php endif; ?></td>
                        <td><?= date('M d', strtotime($inv['period_start'])) ?> – <?= date('M d, Y', strtotime($inv['period_end'])) ?></td>
                        <td class="num money"><?= $usd($inv['amount']) ?></td>
                        <td class="num money paid"><?= $usd($inv['amount_paid']) ?></td>
                        <td class="num money <?= $inv['status'] === 'cancelled' ? '' : ($bal > 0.005 ? 'due' : 'settled') ?>"><?= $inv['status'] === 'cancelled' ? '—' : ($bal > 0.005 ? $usd($bal) : 'Settled') ?></td>
                        <td style="white-space:nowrap;<?= $late ? 'color:#dc2626;font-weight:800;' : '' ?>"><?= $inv['due_date'] ? date('m/d/Y', strtotime($inv['due_date'])) : '—' ?><?= $late ? '<div class="abr-sub" style="color:#dc2626;">' . (int) floor(($today - strtotime($inv['due_date'])) / 86400) . ' days late</div>' : '' ?></td>
                        <td><span class="abr-badge" style="background:<?= $sBg ?>;color:<?= $sFg ?>;"><?= $statusLbl($inv['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><td colspan="4">Totals (<?= $n ?> invoice<?= $n === 1 ? '' : 's' ?>)</td><td class="num"><?= $usd($billed) ?></td><td class="num paid"><?= $usd($paid) ?></td><td class="num"><?= $usd($outstanding) ?></td><td colspan="2"></td></tr></tfoot>
            </table>
        </div>
        <div class="abr-mcards">
            <?php foreach ($reportInvoices as $inv): $invNum = $inv['invoice_number'] ?: ('INV-' . str_pad($inv['id'], 5, '0', STR_PAD_LEFT)); $bal = max(0.0, round((float) $inv['amount'] - (float) $inv['amount_paid'], 2)); [$sBg, $sFg] = $STATUS[$inv['status']] ?? $STATUS['cancelled']; ?>
            <div class="abr-mc">
                <div class="abr-mc-hd"><div><a href="<?= base_url('admin/rental-billing/view/' . (int) $inv['id']) ?>" class="abr-inv-no"><?= esc($invNum) ?></a><div class="abr-sub"><?= esc($inv['affiliate_name']) ?> · <?= date('M d', strtotime($inv['period_start'])) ?> – <?= date('M d, Y', strtotime($inv['period_end'])) ?></div></div><span class="abr-badge" style="background:<?= $sBg ?>;color:<?= $sFg ?>;"><?= $statusLbl($inv['status']) ?></span></div>
                <div class="abr-mc-grid"><div><div class="k">Total</div><div class="v"><?= $usd($inv['amount']) ?></div></div><div><div class="k">Paid</div><div class="v" style="color:#059669;"><?= $usd($inv['amount_paid']) ?></div></div><div><div class="k">Balance</div><div class="v" style="color:<?= $bal > 0.005 ? '#b45309' : '#059669' ?>;"><?= $inv['status'] === 'cancelled' ? '—' : $usd($bal) ?></div></div></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; ?>

</div>

<!-- Filters Modal Popup Overlay -->
<div class="filter-overlay" id="filter-overlay">
  <div class="filter-modal">
    <button type="button" onclick="closeFilters()" class="filter-close-btn">&times;</button>
    <h3 class="filter-modal-title"><i class="ri-equalizer-line" style="color:#0284c7;"></i> Filter Invoices</h3>
    
    <form method="GET" id="filterForm">
      <!-- Status Option Chips -->
      <div class="mb">
        <label class="modal-label">Status</label>
        <div class="chip-group">
          <label class="chip-opt <?= empty($filters['status'])?'active':'' ?>">
            <input type="radio" name="status" value="" <?= empty($filters['status'])?'checked':'' ?>>
            All Statuses
          </label>
          <?php foreach (['pending','paid','disputed'] as $s): ?>
            <label class="chip-opt <?= ($filters['status'] ?? '') === $s ? 'active' : '' ?>">
              <input type="radio" name="status" value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'checked' : '' ?>>
              <?= ucfirst($s) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
      
      <!-- Affiliate Option Chips -->
      <?php if (!empty($affiliates)): ?>
      <div class="mb">
        <label class="modal-label">Rental Affiliate</label>
        <div class="chip-group">
          <label class="chip-opt <?= empty($filters['affiliate_id'])?'active':'' ?>">
            <input type="radio" name="affiliate_id" value="" <?= empty($filters['affiliate_id'])?'checked':'' ?>>
            All Affiliates
          </label>
          <?php foreach ($affiliates as $a): ?>
            <label class="chip-opt <?= (int)($filters['affiliate_id'] ?? 0) === (int)$a['id'] ? 'active' : '' ?>">
              <input type="radio" name="affiliate_id" value="<?= $a['id'] ?>" <?= (int)($filters['affiliate_id'] ?? 0) === (int)$a['id'] ? 'checked' : '' ?>>
              <?= esc($a['name']) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- School Option Chips -->
      <?php if (!empty($schools)): ?>
      <div class="mb">
        <label class="modal-label">School</label>
        <div class="chip-group">
          <label class="chip-opt <?= empty($filters['school_id'])?'active':'' ?>">
            <input type="radio" name="school_id" value="" <?= empty($filters['school_id'])?'checked':'' ?>>
            All Schools
          </label>
          <?php foreach ($schools as $s): ?>
            <label class="chip-opt <?= (int)($filters['school_id'] ?? 0) === (int)$s['id'] ? 'active' : '' ?>">
              <input type="radio" name="school_id" value="<?= $s['id'] ?>" <?= (int)($filters['school_id'] ?? 0) === (int)$s['id'] ? 'checked' : '' ?>>
              <?= esc($s['name']) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      
      <!-- Date Range picker -->
      <div class="mb date-range-grid">
        <div>
          <label class="modal-label">Period Start</label>
          <input type="date" name="period_start" value="<?= esc($filters['period_start'] ?? '') ?>" class="modal-input">
        </div>
        <div>
          <label class="modal-label">Period End</label>
          <input type="date" name="period_end" value="<?= esc($filters['period_end'] ?? '') ?>" class="modal-input">
        </div>
      </div>
      
      <div class="filter-modal-actions">
        <a href="<?= base_url('admin/rental-billing') ?>" class="btn-reset-filters">Reset</a>
        <button type="submit" class="btn-apply-filters">Apply Filters</button>
      </div>
    </form>
  </div>
</div>

<!-- Auto-Generate Modal -->
<div class="modal-bg" id="generateModal">
    <div class="modal-box">
        <h3 class="modal-title"><i class="ri-magic-line" style="color:#0284c7;"></i> Auto-Generate Invoice</h3>
        <p style="font-size:14px;color:#000;margin:0 0 18px;">Calculates billing from active weekly schedule slots + approved additional hours in the period.</p>
        <form method="post" action="<?= base_url('admin/rental-billing/generate') ?>">
            <?= csrf_field() ?>
            <?php if (!empty($affiliates)): ?>
            <label>Rental Affiliate</label>
            <select name="affiliate_id" required>
                <option value="">— Select Affiliate —</option>
                <?php foreach ($affiliates as $a): ?>
                    <option value="<?= $a['id'] ?>"><?= esc($a['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <?php if (!empty($schools)): ?>
            <label>School</label>
            <select name="school_id" required>
                <option value="">— Select School —</option>
                <?php foreach ($schools as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php else: ?>
                <input type="hidden" name="school_id" value="<?= $schoolId ?>">
            <?php endif; ?>
            <div class="modal-grid">
                <div>
                    <label>Period Start</label>
                    <input type="date" name="period_start" required value="<?= date('Y-m-01') ?>">
                </div>
                <div>
                    <label>Period End</label>
                    <input type="date" name="period_end" required value="<?= date('Y-m-t') ?>">
                </div>
            </div>
            <label>Hourly Rate ($)</label>
            <input type="number" name="hourly_rate" required min="1" step="0.01" placeholder="e.g. 500.00">
            <div class="modal-row">
                <button type="button" class="modal-cancel" onclick="closeModals()">Cancel</button>
                <button type="submit" class="modal-confirm" style="background:linear-gradient(135deg,#0284c7,#38bdf8);">
                    <i class="ri-magic-line"></i> Generate
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Mark Paid Modal -->
<div class="modal-bg" id="paidModal">
    <div class="modal-box">
        <h3 class="modal-title"><i class="ri-checkbox-circle-line" style="color:#059669;"></i> Mark as Paid</h3>
        <p id="paid_inv_label" style="font-size:14px;color:#000;margin:0 0 14px;"></p>
        <form method="post" id="paidForm">
            <?= csrf_field() ?>
            <label>Payment Reference <span style="color:#ef4444;">*</span></label>
            <input type="text" name="payment_ref" id="paid_ref_input"
                   placeholder="NEFT / UPI transaction ID, cheque no…" required>
            <div class="modal-row">
                <button type="button" class="modal-cancel" onclick="closeModals()">Cancel</button>
                <button type="submit" class="modal-confirm" style="background:#059669;">Confirm Paid</button>
            </div>
        </form>
    </div>
</div>

<!-- Dispute Modal -->
<div class="modal-bg" id="disputeModal">
    <div class="modal-box">
        <h3 class="modal-title"><i class="ri-error-warning-line" style="color:#d97706;"></i> Raise Dispute</h3>
        <p id="dispute_inv_label" style="font-size:14px;color:#000;margin:0 0 14px;"></p>
        <form method="post" id="disputeForm">
            <?= csrf_field() ?>
            <label>Reason for dispute <span style="color:#ef4444;">*</span></label>
            <textarea name="notes" required placeholder="Describe the issue with this invoice…"></textarea>
            <div class="modal-row">
                <button type="button" class="modal-cancel" onclick="closeModals()">Cancel</button>
                <button type="submit" class="modal-confirm" style="background:#d97706;">Raise Dispute</button>
            </div>
        </form>
    </div>
</div>

<script>
const BASE = '<?= base_url('admin/rental-billing') ?>';

function showModal(id) { document.getElementById(id).classList.add('show'); }
function closeModals() { document.querySelectorAll('.modal-bg').forEach(m => m.classList.remove('show')); }
document.querySelectorAll('.modal-bg').forEach(m => m.addEventListener('click', e => { if (e.target === m) closeModals(); }));

function openPaidModal(id, label) {
    document.getElementById('paidForm').action = BASE + '/paid/' + id;
    document.getElementById('paid_inv_label').textContent = 'Invoice: ' + label;
    document.getElementById('paid_ref_input').value = '';
    showModal('paidModal');
}
function openDisputeModal(id, label) {
    document.getElementById('disputeForm').action = BASE + '/dispute/' + id;
    document.getElementById('dispute_inv_label').textContent = 'Invoice: ' + label;
    showModal('disputeModal');
}

function openFilters() {
  document.getElementById('filter-overlay').classList.add('open');
}

function closeFilters() {
  document.getElementById('filter-overlay').classList.remove('open');
}

document.getElementById('filter-overlay').addEventListener('click', function(e) {
  if (e.target === this) closeFilters();
});

// Javascript to handle chip selection highlight
document.querySelectorAll('.chip-opt').forEach(chip => {
  chip.addEventListener('click', function() {
    const group = this.parentElement;
    group.querySelectorAll('.chip-opt').forEach(c => c.classList.remove('active'));
    this.classList.add('active');
  });
});
</script>
<?= $this->endSection() ?>
