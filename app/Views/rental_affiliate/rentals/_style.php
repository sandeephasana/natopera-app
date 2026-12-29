<?php /* V7.0.000 — shared styles for the rental-affiliate resource-rental pages */ ?>
<style>
.rr { font-family: inherit; color: var(--text-primary, #111111); padding-bottom: 40px; }
.rr * { box-sizing: border-box; }
.rr-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
.rr-head h1 { font-size: 26px; font-weight: 900; margin: 0 0 4px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.rr-head p { margin: 0; font-size: 15.5px; color: var(--text-secondary, #6b7280); font-weight: 600; }
.rr-back { display: inline-flex; align-items: center; gap: 6px; font-size: 15px; font-weight: 700; color: var(--text-secondary, #6b7280); text-decoration: none; margin-bottom: 12px; }
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; border-radius: 11px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; border: 1.5px solid var(--border-color, #e5e7eb); background: var(--bg-card, #fff); color: var(--text-primary, #111111); font-family: inherit; white-space: nowrap; }
.btn.pri { background: linear-gradient(135deg,#111111,#2b2f36); border-color: transparent; color: #fff; box-shadow: 0 4px 14px rgba(17,17,17,.25); }
.btn.pay { background: #059669; border-color: #059669; color: #fff; } .btn.warn { background: #fff7ed; border-color: #fed7aa; color: #9a3412; } .btn.no { background: #fee2e2; border-color: #fecaca; color: #b91c1c; }
.btn.sm { padding: 7px 11px; font-size: 14px; border-radius: 9px; }
.alert { border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; font-size: 15.5px; font-weight: 700; display: flex; gap: 9px; align-items: center; }
.alert.ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; } .alert.err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; } .alert.warn { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; }
.kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 18px; }
.kpi { background: var(--bg-card, #fff); border: 1px solid var(--border-color, #e5e7eb); border-radius: 16px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
.kpi i { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; flex: 0 0 auto; }
.kpi b { font-size: 23px; font-weight: 900; display: block; line-height: 1.05; font-variant-numeric: tabular-nums; }
.kpi span { font-size: 12.5px; font-weight: 800; color: var(--text-secondary, #6b7280); text-transform: uppercase; letter-spacing: .5px; }
.card { background: var(--bg-card, #fff); border: 1px solid var(--border-color, #e5e7eb); border-radius: 18px; box-shadow: 0 4px 18px rgba(0,0,0,.03); margin-bottom: 16px; overflow: hidden; }
.card-hd { padding: 14px 20px; border-bottom: 1px solid var(--border-color, #e5e7eb); display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.card-hd h3 { margin: 0; font-size: 17px; font-weight: 900; display: flex; align-items: center; gap: 9px; } .card-hd h3 i { color: var(--accent, #0ea5e9); }
.card-bd { padding: 16px 20px; }
.count { font-size: 13px; font-weight: 800; color: var(--text-secondary, #6b7280); background: var(--bg-card-2, #f8fafc); border: 1px solid var(--border-color, #e5e7eb); border-radius: 20px; padding: 3px 10px; }
.row { display: flex; align-items: center; gap: 14px; padding: 12px 20px; border-bottom: 1px solid var(--border-color, #e5e7eb); flex-wrap: wrap; }
.row:last-child { border-bottom: none; }
.row .ic { width: 40px; height: 40px; border-radius: 11px; background: #e0f2fe; color: #075985; display: grid; place-items: center; font-size: 20px; flex: 0 0 auto; }
.row .main { flex: 1 1 260px; min-width: 0; } .row .main b { font-size: 16px; display: block; } .row .main span { font-size: 14px; color: var(--text-secondary, #6b7280); font-weight: 600; }
.row .amt { font-size: 17px; font-weight: 900; font-variant-numeric: tabular-nums; white-space: nowrap; text-align: right; } .row .amt small { display: block; font-size: 13px; font-weight: 700; color: var(--text-secondary, #6b7280); }
.row .acts { display: flex; gap: 6px; flex-wrap: wrap; }
.pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 20px; padding: 4px 11px 4px 9px; font-size: 13px; font-weight: 800; white-space: nowrap; }
.pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .85; }
.empty { padding: 20px; color: var(--text-secondary, #6b7280); font-size: 15.5px; font-weight: 600; }
.ov { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
.ov-item { background: var(--bg-card-2, #f8fafc); border: 1px solid var(--border-color, #e5e7eb); border-radius: 14px; padding: 12px 14px; min-width: 0; }
.ov-item .k { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; color: var(--text-secondary, #6b7280); margin-bottom: 5px; } .ov-item .v { font-size: 16px; font-weight: 800; } .ov-item .s { font-size: 14px; color: var(--text-secondary, #6b7280); font-weight: 600; margin-top: 3px; }
.money { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
.money-item { border-radius: 14px; padding: 14px 16px; border: 1px solid var(--border-color, #e5e7eb); background: var(--bg-card-2, #f8fafc); }
.money-item .k { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; color: var(--text-secondary, #6b7280); } .money-item .v { font-size: 24px; font-weight: 900; margin-top: 4px; font-variant-numeric: tabular-nums; }
.money-item.paid .v { color: #059669; } .money-item.due .v { color: #b45309; } .money-item.due.ok .v { color: #059669; }
.tbl { width: 100%; border-collapse: collapse; } .tbl th { font-size: 12.5px; font-weight: 800; color: var(--text-secondary, #6b7280); text-transform: uppercase; letter-spacing: .6px; padding: 10px 14px; border-bottom: 1px solid var(--border-color, #e5e7eb); text-align: left; background: var(--bg-card-2, #f8fafc); white-space: nowrap; }
.tbl td { padding: 11px 14px; border-bottom: 1px solid var(--border-color, #e5e7eb); font-size: 15px; } .tbl tr:last-child td { border-bottom: none; } .scroll { overflow-x: auto; }
.fld { display: flex; flex-direction: column; gap: 5px; margin-bottom: 12px; } .fld label { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .5px; color: var(--text-secondary, #6b7280); }
.fld input, .fld select, .fld textarea { width: 100%; padding: 10px 12px; border: 1.5px solid var(--border-color, #e5e7eb); border-radius: 10px; font-size: 15.5px; font-family: inherit; background: var(--bg-card-2, #f8fafc); color: var(--text-primary, #111111); }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.prod { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px; }
.prod label { border: 1.5px solid var(--border-color, #e5e7eb); border-radius: 14px; padding: 12px 14px; cursor: pointer; display: block; background: var(--bg-card-2, #f8fafc); }
.prod label.off { opacity: .55; cursor: not-allowed; }
.prod label:has(input:checked) { border-color: #0ea5e9; background: #f0f9ff; box-shadow: 0 0 0 3px rgba(14, 165, 233,.12); }
.prod b { display: block; font-size: 16px; } .prod small { display: block; color: var(--text-secondary, #6b7280); font-size: 14px; margin-top: 3px; font-weight: 600; }
.note { font-size: 14px; color: var(--text-secondary, #6b7280); line-height: 1.5; }
.tl { list-style: none; margin: 0; padding: 0; } .tl li { display: flex; gap: 12px; padding: 8px 0; border-bottom: 1px dashed var(--border-color, #e5e7eb); font-size: 15px; } .tl li:last-child { border-bottom: none; }
.tl i { color: var(--accent, #0ea5e9); font-size: 18px; flex: 0 0 auto; } .tl b { display: block; } .tl span { color: var(--text-secondary, #6b7280); font-size: 14px; }
@media (max-width: 1100px) { .kpis { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 700px) { .kpis { grid-template-columns: 1fr 1fr; } .ov, .money, .two { grid-template-columns: 1fr; } .rr-head h1 { font-size: 22px; } }
</style>
<?php
$RR_PILL = ['pending' => ['#e0f2fe', '#0369a1'], 'payment_pending' => ['#fef3c7', '#92400e'], 'partially_paid' => ['#fef3c7', '#92400e'],
            'paid' => ['#d1fae5', '#065f46'], 'active' => ['#e0f2fe', '#075985'], 'overdue' => ['#fee2e2', '#991b1b'],
            'return_requested' => ['#ffedd5', '#9a3412'], 'completed' => ['#d1fae5', '#065f46'], 'rejected' => ['#fee2e2', '#991b1b'],
            'cancelled' => ['#f1f5f9', '#475569'], 'expired' => ['#f1f5f9', '#475569']];
$rrPill = function (array $r) use ($RR_PILL): string {
    [$b, $f] = $RR_PILL[$r['state']] ?? $RR_PILL['cancelled'];
    return '<span class="pill" style="background:' . $b . ';color:' . $f . ';">' . esc($r['label']) . '</span>';
};
$rrUsd = fn($v): string => '$' . number_format((float) $v, 2);
$rrD   = fn(?string $s): string => $s ? date('M d, Y', strtotime($s)) : '—';
