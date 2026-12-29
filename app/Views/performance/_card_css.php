<?php
/**
 * Report-card stylesheet — shared by the single card (performance/report_card)
 * and the bulk PDF (admin/reports/_report_cards), so the two documents are
 * visually the same card.
 *
 * Literal colours are deliberate: these documents are standalone print/export
 * output that never loads the app's stylesheets, so design-system tokens would
 * resolve to nothing at all. admin/reports/_export.php does the same.
 */
?>
<style>
*{box-sizing:border-box;}
body{margin:0;font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#eaeff3;color:#111111;padding:24px;}
.sheet{max-width:820px;margin:0 auto;background:#fff;border-radius:16px;box-shadow:0 6px 30px rgba(0,0,0,.12);overflow:hidden;}
.hd{background:linear-gradient(135deg,#0c4a6e,#0ea5e9 60%,#38bdf8);color:#fff;padding:26px 30px;display:flex;align-items:center;justify-content:space-between;gap:16px;}
.hd h1{font-size:24px;font-weight:900;margin:0;}
.hd .sub{font-size:14.5px;opacity:.9;margin-top:3px;}
.score-badge{text-align:center;background:rgba(255,255,255,.15);border-radius:16px;padding:12px 18px;}
.score-badge .n{font-size:32px;font-weight:900;line-height:1;}
.score-badge .l{font-size:12px;text-transform:uppercase;letter-spacing:.6px;opacity:.9;margin-top:3px;}
.bd{padding:26px 30px;}
.meta{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:22px;}
@media(max-width:680px){.meta{grid-template-columns:repeat(2,1fr);}}
.meta .m{background:#f6f9fc;border:1px solid #f0f1f3;border-radius:12px;padding:12px 14px;}
.meta .v{font-size:20px;font-weight:900;}.meta .k{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.5px;margin-top:4px;}
.sec{margin-bottom:22px;}
.sec h3{font-size:15px;font-weight:900;text-transform:uppercase;letter-spacing:.6px;color:#0369a1;margin:0 0 12px;border-bottom:2px solid #e0f2fe;padding-bottom:6px;}
.crit{display:flex;align-items:center;gap:12px;margin-bottom:9px;}
.crit .cl{width:160px;flex:0 0 auto;font-size:15px;font-weight:700;}
.crit .bar{flex:1;height:10px;border-radius:20px;background:#eef0f6;overflow:hidden;}
.crit .bar>span{display:block;height:100%;background:linear-gradient(90deg,#0ea5e9,#38bdf8);}
.crit .sc{width:48px;text-align:right;font-weight:800;font-size:15px;color:#0369a1;}
@media(max-width:500px){.crit{flex-wrap:wrap;gap:6px;}.crit .cl{width:100%;}.crit .sc{margin-left:auto;}}
.txt{font-size:15px;line-height:1.6;color:#374151;background:#f6f9fc;border:1px solid #f0f1f3;border-radius:10px;padding:12px 14px;}
.idtbl{width:100%;border-collapse:collapse;font-size:15px;}
.idtbl td{padding:6px 0;}.idtbl td:first-child{color:#9099b0;font-weight:600;width:130px;}
.toolbar{max-width:820px;margin:0 auto 16px;display:flex;gap:8px;justify-content:flex-end;}
.btn{display:inline-flex;align-items:center;gap:6px;border:none;border-radius:10px;padding:9px 16px;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none;font-family:inherit;}
.btn-print{background:#111111;color:#fff;}.btn-back{background:#fff;color:#3b6173;border:1px solid #d9dde3;}
.foot{padding:16px 30px;border-top:1px solid #f0f1f3;font-size:13px;color:#000;display:flex;justify-content:space-between;}
@media print{ body{background:#fff;padding:0;} .toolbar{display:none;} .sheet{box-shadow:none;border-radius:0;} }
</style>
