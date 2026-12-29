<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  // ── derived values for the dashboard ─────────────────────────────────────
  $name     = trim($student['first_name'] . ' ' . $student['last_name']);
  $initials = strtoupper(mb_substr($student['first_name'], 0, 1) . mb_substr($student['last_name'], 0, 1));
  $today    = date('Y-m-d');

  // Resolve the student photo: file path under public/, raw base64, data-URI, or null → initials.
  $photoSrc = (function ($p) {
      $p = trim((string) ($p ?? ''));
      if ($p === '') return null;
      if (str_starts_with($p, 'http') || str_starts_with($p, 'data:')) return $p;
      if (preg_match('~^(iVBOR|/9j/|R0lGOD|UklGR|PHN2Zw)~', $p)) {           // raw base64 png/jpg/gif/webp/svg
          $mime = str_starts_with($p, '/9j/') ? 'jpeg' : (str_starts_with($p, 'R0lGOD') ? 'gif' : 'png');
          return 'data:image/' . $mime . ';base64,' . $p;
      }
      return is_file(FCPATH . ltrim($p, '/')) ? base_url($p) : null;          // stored file path
  })($student['photo'] ?? $student['avatar'] ?? null);

  $upcomingEvents = array_values(array_filter($events, fn ($e) => !empty($e['event_date']) && $e['event_date'] >= $today));

  // pending payments by category
  $pendClass = $pendEvent = $pendOther = 0.0; $firstPending = null;
  foreach ($invoices as $inv) {
      // V2.2.002: a cancelled/refunded invoice keeps a positive generated
      // due_amount (payable - paid), so without this guard it kept inflating the
      // Pending cards — and $firstPending could even latch onto a cancelled
      // invoice and offer "Record Payment" against it.
      if (in_array($inv['status'], ['cancelled', 'refunded'], true)) continue;
      $due = (float) $inv['due_amount'];
      if ($due <= 0) continue;
      if ($firstPending === null) $firstPending = $inv;
      $t = $inv['invoice_type'];
      if (in_array($t, ['class_fee', 'cc_fee'], true)) $pendClass += $due;
      elseif ($t === 'product')                        $pendEvent += $due;
      else                                             $pendOther += $due;
  }
  $pendRanga = 0.0;
  foreach ($rangas as $r) { $pendRanga += max(0, (float) $r['budget_estimated'] - (float) $r['budget_actual']); }

  $latestPaidInv = null;
  foreach ($invoices as $inv) { if ((float) $inv['paid_amount'] > 0) { $latestPaidInv = $inv; break; } }

  $payStatusLabel = ['completed'=>'Paid','pending_verification'=>'Pending','rejected'=>'Rejected','failed'=>'Failed','refunded'=>'Refunded','pending'=>'Pending'];
  $attBadge = ['present'=>'badge-active','absent'=>'badge-overdue','late'=>'badge-pending','excused'=>'badge-partial'];
  $money = fn ($n) => '$' . number_format((float) $n, 2);
?>
<style>
.sv{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:transparent;min-height:100vh;padding:16px 20px 70px;color:var(--text-primary,#111111);}
.sv .card{background:#fff;border-radius:18px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:18px;}
.sv .card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;justify-content:space-between;gap:10px;}
.sv .card-hd h3{font-size:15.5px;font-weight:800;margin:0;display:flex;align-items:center;gap:8px;}
.sv .card-hd h3 i{color:#0369a1;font-size:18px;}
.sv .card-body{padding:18px 20px;}
.sv .badge{display:inline-block;border-radius:7px;padding:2px 9px;font-size:12.5px;font-weight:800;text-transform:capitalize;}

/* ══ V5.7.004 — dashboard header in the Class View style ══ */
.sv-hero{background:var(--card-surface,#fff);border:1px solid var(--border-default,#e5e7eb);border-radius:16px;box-shadow:var(--shadow-card);padding:12px 16px;margin-bottom:12px;}
.sv-hero-top{display:flex;align-items:center;justify-content:space-between;gap:10px 16px;flex-wrap:wrap;}
.sv-id{display:flex;align-items:center;gap:13px;min-width:0;flex:1 1 380px;}
.sv-crumb{display:flex;align-items:center;gap:6px;font-size:13.5px;font-weight:700;color:var(--text-secondary);margin-bottom:2px;}
.sv-crumb a{color:var(--accent-text,#0369a1);text-decoration:none;display:inline-flex;align-items:center;gap:3px;}
.sv-crumb a:hover{text-decoration:underline;}
.sv-ava{width:52px;height:52px;border-radius:15px;background:var(--accent-grad);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;font-weight:900;flex-shrink:0;overflow:hidden;}
.sv-ava img{width:100%;height:100%;object-fit:cover;display:block;}
.sv-name{font-size:21px;font-weight:900;margin:0;line-height:1.2;letter-spacing:-.2px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.sv-act{display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.sv-btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--border-default);background:var(--card-surface,#fff);color:var(--text-body);border-radius:10px;padding:7px 12px;font:inherit;font-size:14px;font-weight:800;cursor:pointer;text-decoration:none;white-space:nowrap;transition:border-color .14s,background .14s,color .14s;}
.sv-btn:hover{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.sv-btn i{font-size:16px;}
.sv-btn .sv-bl{display:inline;}
.sv-btn-icon{padding:7px 9px;}
.sv-btn-primary{background:var(--accent-grad);color:#fff;border-color:transparent;}
.sv-btn-primary:hover{color:#fff;background:var(--accent-grad);box-shadow:0 4px 14px rgba(17,17,17,.22);}
.sv-dd{position:relative;}
.sv-menu{display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:240px;background:var(--card-surface,#fff);border:1px solid var(--border-default);border-radius:13px;box-shadow:var(--shadow-card-lg,0 12px 34px rgba(0,0,0,.14));z-index:60;padding:5px;}
.sv-menu.open{display:block;}
.sv-menu button,.sv-menu a{display:flex;align-items:center;gap:9px;width:100%;padding:9px 11px;border:0;background:none;font:inherit;font-size:14.5px;font-weight:700;color:var(--text-body);text-align:left;cursor:pointer;border-radius:8px;text-decoration:none;white-space:nowrap;}
.sv-menu button:hover,.sv-menu a:hover{background:var(--hover-surface);color:var(--accent-text);}
.sv-menu .is-off{opacity:.45;pointer-events:none;}
.sv-menu .danger{color:#b91c1c;}
.sv-menu hr{margin:4px 6px;border:0;border-top:1px solid var(--border-subtle);}
.sv-menu form{margin:0;}
.sv-meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px 14px;margin-top:10px;padding-top:10px;border-top:1px solid var(--border-subtle);font-size:14.5px;color:var(--text-body);}
.sv-meta > span,.sv-meta > a{display:inline-flex;align-items:center;gap:5px;white-space:nowrap;color:inherit;text-decoration:none;}
.sv-meta > a:hover{color:var(--accent-text);}
.sv-meta i{color:var(--text-secondary);font-size:15px;}
.sv-meta b{font-weight:800;}
.sv-alert{margin-left:auto;background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:9px;padding:3px 10px;font-weight:800;cursor:pointer;font:inherit;font-size:14px;}
.sv-alert i{color:#b91c1c!important;}
.sv-ok{margin-left:auto;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;border-radius:9px;padding:3px 10px;font-weight:800;}
.sv-ok i{color:#059669!important;}

/* KPI tiles — icon left, number + label right (same as Class View) */
.sv-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:12px;}
@media(max-width:1280px){.sv-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}}
@media(max-width:560px){.sv-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;}}
.sv-kpi{--t:#0369a1;--tb:#e0f2fe;display:flex;align-items:center;gap:10px;text-align:left;background:var(--card-surface,#fff);border:1px solid var(--border-default);border-radius:14px;padding:10px 12px;box-shadow:var(--shadow-card);font:inherit;color:inherit;text-decoration:none;cursor:pointer;min-width:0;transition:transform .14s,border-color .14s;-webkit-tap-highlight-color:transparent;}
.sv-kpi:hover{border-color:var(--t);transform:translateY(-1px);color:inherit;}
.sv-kpi:active{transform:scale(.98);}
.sv-kpi:focus-visible{outline:3px solid var(--accent);outline-offset:2px;}
.sv-kpi-ic{width:36px;height:36px;border-radius:10px;background:var(--tb);color:var(--t);display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 auto;}
.sv-kpi-m{min-width:0;flex:1;}
.sv-kpi-v{display:block;font-size:20px;font-weight:900;line-height:1.1;letter-spacing:-.3px;color:var(--t);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.sv-kpi-l{display:block;font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;}
.sv-kpi-s{display:block;font-size:12.5px;color:var(--text-secondary);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.sv-t-blue{--t:#0369a1;--tb:#e0f2fe;} .sv-t-green{--t:#047857;--tb:#d1fae5;} .sv-t-royal{--t:#1d4ed8;--tb:#dbeafe;}
.sv-t-red{--t:#b91c1c;--tb:#fee2e2;} .sv-t-slate{--t:#334155;--tb:#e2e8f0;} .sv-t-amber{--t:#b45309;--tb:#fef3c7;}

/* section jump bar */
.sv-jump{position:sticky;top:var(--saas-topbar-h,64px);z-index:20;display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;padding:8px 0;margin:-4px 0 8px;background:linear-gradient(var(--page-bg,#f5f6f8) 80%,transparent);}
.sv-jump::-webkit-scrollbar{display:none;}
.sv-jump a{flex:0 0 auto;display:inline-flex;align-items:center;gap:5px;border:1px solid var(--border-default);background:var(--card-surface,#fff);color:var(--text-body);border-radius:999px;padding:5px 11px;font-size:13.5px;font-weight:800;text-decoration:none;white-space:nowrap;}
.sv-jump a:hover,.sv-jump a.on{border-color:transparent;background:var(--accent-grad);color:#fff;}
.sv-jump a i{font-size:14px;}
[data-sv-sec]{scroll-margin-top:calc(var(--saas-topbar-h,64px) + 58px);}
.sv-flash{border-radius:12px;padding:10px 14px;margin-bottom:12px;font-size:15px;display:flex;align-items:center;gap:8px;font-weight:600;}
.sv-tl{max-height:640px;overflow-y:auto;overscroll-behavior:contain;}

/* legacy action pill (still used inside sections) */
.act{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:11px;font-size:14.5px;font-weight:700;border:none;cursor:pointer;text-decoration:none;transition:.12s;white-space:nowrap;}
.act-soft{background:#f3f4f6;color:#0369a1;}
.act-grad{background:var(--accent-grad);color:#fff;}

@media(max-width:640px){
  .sv{padding:12px 0 70px;}
  .sv-hero{padding:12px;}
  .sv-ava{width:44px;height:44px;border-radius:13px;font-size:18px;}
  .sv-name{font-size:19px;}
  .sv-name .help-btn,.sv-name [class*="help"]{transform:scale(.85);transform-origin:left center;}
  .sv-act{width:100%;}
  .sv-act{flex-wrap:nowrap;}
  .sv-act > .sv-btn-primary{flex:1;justify-content:center;min-width:0;}
  .sv-act .sv-bl{display:none;}
  .sv-act > .sv-btn:not(.sv-btn-primary){padding:7px 10px;}
  .sv-meta{gap:6px 12px;font-size:14px;}
  .sv-meta > span,.sv-meta > a{white-space:normal;}
  .sv-alert,.sv-ok{margin-left:0;}
}
@media(max-width:400px){
  .sv-act{flex-wrap:wrap;}
  .sv-act > .sv-btn-primary{flex:1 1 100%;}
  .sv-act > .sv-btn:not(.sv-btn-primary),.sv-act > .sv-dd{flex:1 1 0;}
  .sv-act > .sv-dd > .sv-btn{width:100%;justify-content:center;}
  .sv-act > .sv-btn:not(.sv-btn-primary){justify-content:center;}
  .sv-kpi-ic{display:none;}
  .sv-kpi{padding:10px 11px;}
  .sv-kpi-v{font-size:18px;}
}

/* layout */
.sv-grid{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:14px;align-items:start;}
@media(max-width:1200px){.sv-grid{grid-template-columns:1fr;}}
.sv-side{position:sticky;top:calc(var(--saas-topbar-h,64px) + 12px);}
@media(max-width:1200px){.sv-side{position:static;}}
.info-row{display:flex;gap:12px;padding:8px 0;border-bottom:1px solid #f5f6f8;font-size:15px;}
.info-row:last-child{border-bottom:none;}
.info-lbl{width:88px;flex-shrink:0;font-weight:700;color:#9099b0;font-size:13.5px;}
.info-val{font-weight:600;flex:1;}

/* sections */
.enr{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid #f1f2f4;flex-wrap:wrap;} .enr>*{min-width:0;}
.enr:last-child{border-bottom:none;}
.enr-ic{width:38px;height:38px;border-radius:11px;background:#f3f4f6;color:#0369a1;display:flex;align-items:center;justify-content:center;font-size:19px;flex-shrink:0;}
/* V4.2.000 — the Transfer/Discount labels widen the action group, so on narrow
   screens let the row wrap instead of squeezing the class name. Desktop is
   unchanged (this only applies below 720px). */
@media(max-width:720px){
  .enr{flex-wrap:wrap;}
  .enr > div[style*="text-align:right"]{margin-left:auto;}
  .enr .enr-act{font-size:13px;padding:6px 9px;}
}
.dt{width:100%;border-collapse:collapse;}
.dt th{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.6px;padding:9px 12px;border-bottom:1px solid #f1f2f4;text-align:left;background:#f9fafb;}
.dt td{padding:10px 12px;border-bottom:1px solid #f5f6f8;font-size:14.5px;}
.dt tr:last-child td{border-bottom:none;}
.pend-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:16px;} .pend .l{overflow-wrap:anywhere;}
@media(max-width:680px){.pend-grid{grid-template-columns:repeat(2,1fr);}}
.pend{border-radius:13px;padding:13px 14px;border:1px solid #f1f2f4;}
.pend .l{font-size:12.5px;font-weight:700;color:#9099b0;text-transform:uppercase;letter-spacing:.4px;}
.pend .v{font-size:20px;font-weight:900;margin-top:4px;}
.fin-bar{height:9px;border-radius:20px;background:#eef0f6;overflow:hidden;margin:8px 0 4px;}
.fin-bar > span{display:block;height:100%;background:linear-gradient(90deg,#10b981,#34d399);}
.mini{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:14px;}
.mini > div{background:#f5f7fa;border-radius:12px;padding:11px 13px;text-align:center;}
.mini .n{font-size:20px;font-weight:900;} .mini .l{font-size:12px;font-weight:700;color:#9099b0;text-transform:uppercase;letter-spacing:.4px;margin-top:2px;}
/* Timeline styles now live in app/Views/partials/timeline.php (V3.0.001) —
   shared by Student 360, Invoice Details and the invoice-timeline drawer. */
.tl{position:relative;padding-left:6px;}
.empty{padding:26px 16px;text-align:center;color:#000;font-size:14.5px;}
.ranga{border:1px solid #e0ecf5;background:linear-gradient(180deg,#f8fafc,#fff);border-radius:15px;padding:16px;margin-bottom:13px;}
.ranga-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:12px 0;}
.ranga-grid > div{background:#fff;border:1px solid #e0f2fe;border-radius:11px;padding:9px 11px;}
.ranga-grid .l{font-size:11.5px;font-weight:800;color:#8bb6ca;text-transform:uppercase;letter-spacing:.4px;}
.ranga-grid .v{font-size:17px;font-weight:900;margin-top:2px;}
.task{display:flex;align-items:center;gap:8px;font-size:14px;padding:5px 0;color:#4b5563;}
.task i{color:#0369a1;}
.lnk{color:#0369a1;font-weight:700;font-size:13.5px;text-decoration:none;}
/* per-invoice action icons */
.inv-acts{display:inline-flex;gap:5px;justify-content:flex-end;}
.pst{border-radius:6px;padding:2px 8px;font-size:11.5px;font-weight:800;text-transform:capitalize;}
.pst-active{background:#dbeafe;color:#1e40af;}.pst-overdue{background:#fee2e2;color:#b91c1c;}.pst-returned{background:#d1fae5;color:#065f46;}.pst-purchased{background:#e0f2fe;color:#0369a1;}.pst-damaged{background:#fef3c7;color:#92400e;}.pst-lost{background:#f3f4f6;color:#000;}
.pimode:has(input:checked){background:#111111;color:#fff;}
.ib{border:1px solid #e2eef7;background:#fff;border-radius:8px;width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;color:#6b7185;font-size:17px;text-decoration:none;transition:.12s;}
.ib:hover{border-color:#0ea5e9;color:#0369a1;background:#f7fafd;}
.ib.ib-pay:hover{border-color:#059669;color:#059669;background:#ecfdf5;}
.ib.ib-rem:hover{border-color:#f59e0b;color:#b45309;background:#fffbeb;}
.ib.ib-del:hover{border-color:#dc2626;color:#dc2626;background:#fef2f2;}
/* invoice row overflow menu (V2.0.023) */
.inv-menu-wrap{position:relative;display:inline-block;}
.inv-menu-btn.open{border-color:#0ea5e9;color:#0369a1;background:#f7fafd;}
.inv-menu{display:none;position:fixed;min-width:190px;background:#fff;border:1px solid #e2eef7;border-radius:12px;box-shadow:0 12px 34px rgba(17, 17, 17,.16);z-index:1000;overflow:hidden;padding:5px;}
.inv-menu.open{display:block;}
.inv-menu-item{display:flex;align-items:center;gap:9px;width:100%;padding:9px 11px;border:none;background:none;font-family:inherit;font-size:14.5px;font-weight:700;color:#374151;text-align:left;cursor:pointer;border-radius:8px;white-space:nowrap;text-decoration:none;box-sizing:border-box;}
.inv-menu-item:hover{background:#f3f4f6;color:#0369a1;}
.inv-menu-item.danger{color:#dc2626;}
.inv-menu-item.danger:hover{background:#fef2f2;color:#dc2626;}
.inv-menu-sep{height:1px;background:#f0f1f3;margin:4px 2px;}
/* invoice preview modal */
.inv-modal-hd{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 18px;border-bottom:1px solid #e5e7eb;}
.inv-modal-hd h3{margin:0;font-size:17px;font-weight:800;color:#111111;}
.inv-modal-acts{display:flex;gap:7px;}
.ib2{display:inline-flex;align-items:center;gap:6px;border:1px solid #e2eef7;background:#fff;border-radius:9px;padding:7px 12px;font-size:14.5px;font-weight:700;color:#4b5563;cursor:pointer;font-family:inherit;transition:.12s;}
.ib2:hover{border-color:#0ea5e9;color:#0369a1;background:#f7fafd;}
.ib2.close{padding:7px 9px;}

/* ══ V5.7.006 — phone layout for the Student 360 sections ══ */
@media(max-width:640px){
  .sv .ds-card{border-radius:14px;margin-bottom:12px;}
  .sv .ds-card-hd{padding:11px 14px;gap:8px;flex-wrap:wrap;}
  .sv .ds-card-hd h3{font-size:17px!important;line-height:1.25;}
  .sv .ds-card-hd h3 i{font-size:17px;}
  .sv .ds-card-hd > button,.sv .ds-card-hd > a,.sv .ds-card-hd > div > a,.sv .ds-card-hd > div > button{font-size:13px!important;padding:5px 10px!important;white-space:nowrap;}
  .sv .card-body,.sv .ds-card-bd{padding:12px 14px;}
  .sv .ds-empty,.sv .empty{padding:14px 10px!important;font-size:14px;color:var(--text-secondary);}
  .sv-name .help-btn span,.sv-name [class*="help"] span{display:none;}

  /* class / resource / document rows: icon · text · amount, actions on their own full row */
  .enr{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:6px 10px;align-items:start;padding:11px 0;}
  .enr-ic{width:32px;height:32px;border-radius:9px;font-size:16px;}
  .enr > div[style*="text-align:right"]{margin-left:0;}
  .enr > div:has(.enr-act){grid-column:1/-1;display:flex!important;flex-wrap:nowrap!important;gap:6px!important;justify-content:stretch!important;}
  .enr > div:has(.enr-act) > button,.enr > div:has(.enr-act) > form{flex:1 1 0;min-width:0;}
  .enr > div:has(.enr-act) > form:last-child{flex:0 0 auto;}
  .enr > div:has(.enr-act) button{width:100%;justify-content:center;font-size:13px!important;padding:7px 6px!important;}
  .enr > div:has(.enr-act) > form:last-child button{width:auto;padding:7px 10px!important;}

  /* pending tiles: compact 2×2, no mid-word breaks */
  .pend-grid{gap:8px;margin-bottom:12px;}
  .pend{padding:9px 11px;border-radius:11px;}
  .pend .l{font-size:11.5px;letter-spacing:.2px;overflow-wrap:normal;word-break:normal;hyphens:auto;}
  .pend .v{font-size:18px;}
  .mini{gap:6px;}
  .mini > div{padding:8px 4px;}
  .mini .n{font-size:18px;}
  .mini .l{font-size:11px;letter-spacing:.2px;}

  /* invoices: one card per invoice */
  .sv-inv thead{display:none;}
  .sv-inv,.sv-inv tbody{display:block;width:100%;}
  .sv-inv tr{display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;gap:4px 8px;padding:10px 2px;border-bottom:1px solid var(--border-subtle,#f1f2f4);}
  .sv-inv tr:last-child{border-bottom:0;}
  .sv-inv td{display:block;padding:0!important;border:0!important;font-size:14px;}
  .sv-inv td:nth-child(1){grid-column:1;grid-row:1;font-size:15px;overflow-wrap:anywhere;}
  .sv-inv td:nth-child(5){grid-column:2;grid-row:1;}
  .sv-inv td:nth-child(6){grid-column:3;grid-row:1/3;align-self:center;}
  .sv-inv td:nth-child(2){grid-column:1/3;grid-row:2;color:var(--text-body);}
  .sv-inv td:nth-child(2) div{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
  .sv-inv td:nth-child(3){grid-column:1;grid-row:3;color:var(--text-secondary);}
  .sv-inv td:nth-child(4){grid-column:2/4;grid-row:3;text-align:right;}
  .sv-inv td:nth-child(3)::before{content:"Amount ";font-weight:600;}
  .sv-inv td:nth-child(4)::before{content:"Due ";font-weight:600;color:var(--text-secondary);}
  .sv-inv td[colspan]{grid-column:1/-1;grid-row:auto;}

  /* attendance history: date + status on top, class underneath */
  .sv-att thead{display:none;}
  .sv-att,.sv-att tbody{display:block;width:100%;}
  .sv-att tr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 8px;padding:9px 2px;border-bottom:1px solid var(--border-subtle,#f1f2f4);}
  .sv-att tr:last-child{border-bottom:0;}
  .sv-att td{display:block;padding:0!important;border:0!important;font-size:14px;}
  .sv-att td:nth-child(1){grid-column:1;grid-row:1;font-weight:800;}
  .sv-att td:nth-child(3){grid-column:2;grid-row:1;}
  .sv-att td:nth-child(2){grid-column:1/-1;grid-row:2;color:var(--text-secondary);}
  .sv-att td.sv-att-note{grid-column:1/-1;grid-row:3;font-size:13px;}
  .sv-att td.sv-att-note.is-empty{display:none;}

  /* performance tiles */
  .sv-pfgrid{gap:6px!important;}
  .sv-pfgrid > div{padding:9px 8px!important;}
  .sv-pfgrid > div > div:first-child{font-size:18px!important;}
  .sv-pfgrid > div > div:last-child{font-size:10.5px!important;letter-spacing:.2px!important;line-height:1.2;}
  .sv span[style*="width:150px"]{width:110px!important;font-size:13px!important;}

  .sv-tl{max-height:420px;}
  .info-row{font-size:14.5px;padding:7px 0;}
  .info-lbl{width:104px;}
}
</style>

<?php $flash = ['success'=>['#d1fae5','#065f46','ri-checkbox-circle-line'],'error'=>['#fee2e2','#b91c1c','ri-error-warning-line']]; ?>
<div class="sv">

  <?php
    // V6.3.001 — one partition, defined before BOTH consumers (KPI card and the
    // two class sections) so they can never disagree.
    //
    // A class counts as finished when the enrolment says so (e.status ===
    // 'completed') OR when the class itself has ended. That second test is
    // class_display_status, which AdminStudentModel::getEnrollments() already
    // derives from the class's start/end dates — it is display-only and does
    // not touch e.status. Without it a class that ended in May still sat in
    // "Active Classes" wearing a "Completed" badge.
    $enrIsDone = static fn(array $e): bool =>
        $e['status'] === 'completed'
        || (($e['class_display_status'] ?? 'active') === 'completed');

    $activeEnr = array_filter($enrollments, fn($e) => $e['status'] === 'active' && !$enrIsDone($e));
    $doneEnr   = array_filter($enrollments, fn($e) => in_array($e['status'], ['active','completed'], true) && $enrIsDone($e));
  ?>

  <?php
    $svAge    = age_label($student['dob'] ?? null);
    $svGrade  = grade_label($student['grade_level'] ?? null);
    $svDue    = (float) $financials['due'];
    $svBilled = (float) $financials['billed'];
    $svPaid   = (float) $financials['paid'];
    $svPct    = $svBilled > 0 ? (int) round($svPaid / $svBilled * 100) : null;
    $svAttN   = (int) ($attendance['total'] ?? (($attendance['present'] ?? 0) + ($attendance['absent'] ?? 0) + ($attendance['late'] ?? 0) + ($attendance['excused'] ?? 0)));
    $svIsActive = $student['status'] === 'active';
    $svPendingVerify = $firstPending && (int) ($firstPending['pending_verification_count'] ?? 0) > 0;
    $svRecordJs = $firstPending ? 'invRecord(' . (int) $firstPending['id'] . ', ' . (float) $firstPending['due_amount'] . ', ' . esc(json_encode((string) ($firstPending['bill_id'] ?: '#' . $firstPending['id'])), 'attr') . ')' : '';
  ?>

  <!-- ══ Header (V5.7.004 — Class View style) ══ -->
  <section class="sv-hero" aria-labelledby="svTitle">
    <div class="sv-hero-top">
      <div class="sv-id">
        <div class="sv-ava"><?php if ($photoSrc): ?><img src="<?= esc($photoSrc, 'attr') ?>" alt="<?= esc($name, 'attr') ?>" onerror="this.remove();this.parentNode.textContent='<?= esc($initials, 'attr') ?>';"><?php else: ?><?= esc($initials) ?><?php endif; ?></div>
        <div style="min-width:0;">
          <nav class="sv-crumb" aria-label="Breadcrumb"><a data-back href="<?= base_url('admin/students') ?>"><i class="ri-arrow-left-line"></i> Students</a></nav>
          <h1 class="sv-name" id="svTitle"><?= esc($name) ?>
            <span class="ds-badge ds-badge-<?= esc($student['status']) ?>"><?= esc(ucfirst($student['status'])) ?></span>
            <?= help_button('admin.students.view') ?>
          </h1>
        </div>
      </div>
      <div class="sv-act">
        <?php if ($svPendingVerify): ?>
          <a href="<?= base_url('admin/payment-approvals') . '?search=' . urlencode((string) ($firstPending['bill_id'] ?: $firstPending['id'])) ?>" class="sv-btn sv-btn-primary"><i class="ri-shield-check-line"></i> Payment Approval</a>
        <?php elseif ($firstPending): ?>
          <button type="button" class="sv-btn sv-btn-primary" onclick="<?= $svRecordJs ?>"><i class="ri-bank-card-line"></i> Record Payment</button>
        <?php else: ?>
          <a href="<?= base_url('admin/invoices') ?>" class="sv-btn sv-btn-primary"><i class="ri-bank-card-line"></i> Record Payment</a>
        <?php endif; ?>
        <button type="button" class="sv-btn" onclick="document.getElementById('np-enroll-overlay').classList.add('open')"><i class="ri-user-add-line"></i><span class="sv-bl">Enroll</span></button>
        <a href="<?= base_url('admin/messages?compose=1&to_id='.$student['id'].'&to_type=student&to_name='.urlencode($name)) ?>" class="sv-btn" title="Send message to this student" data-tour="student-message" aria-label="Message"><i class="ri-message-3-line"></i><span class="sv-bl">Message</span></a>
        <a href="<?= base_url('admin/students/edit/'.$student['id']) ?>" class="sv-btn" aria-label="Edit student"><i class="ri-edit-line"></i><span class="sv-bl">Edit</span></a>
        <div class="sv-dd">
          <button type="button" class="sv-btn sv-btn-icon" id="svMoreToggle" aria-haspopup="true" aria-expanded="false" aria-controls="svMoreMenu" aria-label="More student actions" title="More student actions"><i class="ri-more-2-fill"></i></button>
          <div class="sv-menu" id="svMoreMenu" role="menu">
            <button type="button" role="menuitem" onclick="svCloseMenu();document.getElementById('m-remind').classList.add('open')"><i class="ri-mail-send-line"></i> Send Payment Reminder</button>
            <button type="button" role="menuitem" class="<?= empty($invoices) ? 'is-off' : '' ?>" onclick="svCloseMenu();<?= !empty($invoices) ? 'invView(' . (int) $invoices[0]['id'] . ')' : '' ?>"><i class="ri-file-list-3-line"></i> View Latest Invoice</button>
            <button type="button" role="menuitem" class="<?= $latestPaidInv ? '' : 'is-off' ?>" onclick="svCloseMenu();<?= $latestPaidInv ? 'invDownload(' . (int) $latestPaidInv['id'] . ')' : '' ?>"><i class="ri-download-2-line"></i> Download Receipt</button>
            <hr>
            <button type="button" role="menuitem" onclick="svCloseMenu();document.getElementById('m-event').classList.add('open')" data-tour="student-assign-event"><i class="ri-calendar-event-line"></i> Register for Event</button>
            <button type="button" role="menuitem" onclick="svCloseMenu();document.getElementById('m-note').classList.add('open')" data-tour="student-attendance"><i class="ri-sticky-note-line"></i> Add Attendance Note</button>
            <?php if (!empty($sellable)): ?><button type="button" role="menuitem" onclick="svCloseMenu();document.getElementById('m-prodissue').classList.add('open')"><i class="ri-shopping-bag-3-line"></i> Issue / Sell Resource</button><?php endif; ?>
            <hr>
            <a role="menuitem" href="<?= base_url('admin/students/export/excel/'.$student['id']) ?>"><i class="ri-file-excel-2-line"></i> Export to Excel</a>
            <a role="menuitem" href="<?= base_url('admin/students/export/pdf/'.$student['id']) ?>" target="_blank"><i class="ri-file-pdf-2-line"></i> Export to PDF</a>
            <a role="menuitem" href="<?= base_url('admin/students/report-card/'.$student['id']) ?>" target="_blank"><i class="ri-file-paper-2-line"></i> Report Card</a>
            <hr>
            <form method="POST" action="<?= base_url('admin/students/toggle/'.$student['id']) ?>"><?= csrf_field() ?>
              <button type="submit" role="menuitem" class="<?= $svIsActive ? 'danger' : '' ?>" onclick="return confirm('<?= $svIsActive ? 'Deactivate' : 'Activate' ?> this student?')"><i class="ri-<?= $svIsActive ? 'user-unfollow' : 'user-follow' ?>-line"></i> <?= $svIsActive ? 'Deactivate Student' : 'Activate Student' ?></button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="sv-meta">
      <?php if (!empty($student['uid'])): ?><span title="Student ID"><i class="ri-hashtag"></i><b><?= esc($student['uid']) ?></b></span><?php endif; ?>
      <?php if (!empty($student['student_login_id']) && $student['student_login_id'] !== ($student['uid'] ?? null)): ?><span title="Login ID"><i class="ri-user-3-line"></i><?= esc($student['student_login_id']) ?></span><?php endif; ?>
      <?php if ($svAge && $svAge !== '—'): ?><span title="Age"><i class="ri-cake-2-line"></i>Age <?= esc($svAge) ?></span><?php endif; ?>
      <?php if ($svGrade && $svGrade !== '—'): ?><span title="Grade"><i class="ri-graduation-cap-line"></i><?= is_numeric($svGrade) ? 'Grade ' . esc($svGrade) : esc($svGrade) ?></span><?php endif; ?>
      <?php if (!empty($student['parent_name'])): ?><span title="Parent"><i class="ri-parent-line"></i><?= esc($student['parent_name']) ?></span><?php endif; ?>
      <?php if (!empty($student['parent_phone'])): ?><a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', (string) $student['parent_phone']), 'attr') ?>" title="Call parent"><i class="ri-phone-line"></i><?= esc(format_phone($student['parent_phone'], $student['parent_phone_country_code'] ?? null, false)) ?></a><?php endif; ?>
      <?php if (!empty($student['parent_email'])): ?><a href="mailto:<?= esc($student['parent_email'], 'attr') ?>" title="Email parent"><i class="ri-mail-line"></i><?= esc($student['parent_email']) ?></a><?php endif; ?>
      <?php if ($svDue > 0): ?>
        <button type="button" class="sv-alert" onclick="svGo('svPay')"><i class="ri-error-warning-line"></i> <?= $money($svDue) ?> outstanding</button>
      <?php elseif ($svBilled > 0): ?>
        <span class="sv-ok"><i class="ri-checkbox-circle-line"></i> Fees settled</span>
      <?php endif; ?>
    </div>
  </section>

  <?php foreach($flash as $k=>$st): if(session()->getFlashdata($k)): ?>
    <div class="sv-flash" style="background:<?= $st[0] ?>;color:<?= $st[1] ?>;"><i class="<?= $st[2] ?>"></i><?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <!-- ══ KPIs (clickable) ══ -->
  <div class="sv-kpis">
    <button type="button" class="sv-kpi sv-t-blue" onclick="svGo('svClasses')" title="Show this student's classes">
      <span class="sv-kpi-ic"><i class="ri-book-open-line"></i></span>
      <span class="sv-kpi-m"><span class="sv-kpi-v"><?= count($activeEnr) ?></span><span class="sv-kpi-l">Active Classes</span>
      <span class="sv-kpi-s"><?= count($doneEnr) ? count($doneEnr) . ' completed' : 'Tap to view' ?></span></span>
    </button>
    <button type="button" class="sv-kpi sv-t-green" onclick="svGo('svAtt')" title="Show the attendance summary">
      <span class="sv-kpi-ic"><i class="ri-calendar-check-line"></i></span>
      <span class="sv-kpi-m"><span class="sv-kpi-v"><?= $attendance['rate'] === null ? '—' : esc((string) $attendance['rate']) . '%' ?></span><span class="sv-kpi-l">Attendance</span>
      <span class="sv-kpi-s"><?= $svAttN ? $svAttN . ' session' . ($svAttN === 1 ? '' : 's') . ' recorded' : 'No sessions yet' ?></span></span>
    </button>
    <button type="button" class="sv-kpi sv-t-royal" onclick="svGo('svPay')" title="Show the payment summary">
      <span class="sv-kpi-ic"><i class="ri-money-dollar-circle-line"></i></span>
      <span class="sv-kpi-m"><span class="sv-kpi-v"><?= $money($svBilled) ?></span><span class="sv-kpi-l">Total Fees</span>
      <span class="sv-kpi-s"><?= count($invoices) ?> invoice<?= count($invoices) === 1 ? '' : 's' ?></span></span>
    </button>
    <button type="button" class="sv-kpi sv-t-green" onclick="svGo('svPay')" title="Show the payment summary">
      <span class="sv-kpi-ic"><i class="ri-checkbox-circle-line"></i></span>
      <span class="sv-kpi-m"><span class="sv-kpi-v"><?= $money($svPaid) ?></span><span class="sv-kpi-l">Paid</span>
      <span class="sv-kpi-s"><?= $svPct === null ? 'Nothing billed yet' : $svPct . '% of fees' ?></span></span>
    </button>
    <button type="button" class="sv-kpi <?= $svDue > 0 ? 'sv-t-red' : 'sv-t-green' ?>" onclick="<?= $svDue > 0 && $firstPending && !$svPendingVerify ? $svRecordJs : "svGo('svPay')" ?>" title="<?= $svDue > 0 && $firstPending && !$svPendingVerify ? 'Record a payment' : 'Show the payment summary' ?>">
      <span class="sv-kpi-ic"><i class="ri-error-warning-line"></i></span>
      <span class="sv-kpi-m"><span class="sv-kpi-v"><?= $money($svDue) ?></span><span class="sv-kpi-l">Outstanding</span>
      <span class="sv-kpi-s"><?= $svDue > 0 ? ($svPendingVerify ? 'Payment awaiting approval' : 'Tap to record') : 'All paid' ?></span></span>
    </button>
    <button type="button" class="sv-kpi sv-t-amber" onclick="svGo('svEvents')" title="Show event registrations">
      <span class="sv-kpi-ic"><i class="ri-star-smile-line"></i></span>
      <span class="sv-kpi-m"><span class="sv-kpi-v"><?= count($upcomingEvents) ?></span><span class="sv-kpi-l">Upcoming Events</span>
      <span class="sv-kpi-s"><?= count($events) ?> registered in total</span></span>
    </button>
  </div>


  <!-- ══ Two-column grid ══ -->
  <div class="sv-grid">

    <!-- ── MAIN: sections ── -->
    <div style="min-width:0;">
      <nav class="sv-jump" id="svJump" aria-label="Jump to section"></nav>

      <!-- Active Classes -->
      <div class="ds-card" id="svClasses" data-sv-sec="Classes" data-sv-ic="ri-book-open-line">
        <div class="ds-card-hd">
          <h3><i class="ri-book-open-line"></i> Active Classes</h3>
          <button class="lnk" style="border:none;background:none;cursor:pointer;" onclick="document.getElementById('np-enroll-overlay').classList.add('open')"><i class="ri-add-line"></i> Enroll</button>
        </div>
        <div class="card-body" style="padding-top:6px;padding-bottom:6px;">
          <?php if(empty($activeEnr)): ?><div class="ds-empty">No active classes.</div>
          <?php else: foreach($activeEnr as $e): ?>
            <div class="enr">
              <span class="enr-ic"><i class="ri-music-2-line"></i></span>
              <div style="flex:1;min-width:0;">
                <?php $classStatus = $e['class_display_status'] ?? 'active'; ?>
                <div style="font-weight:800;font-size:15px;"><?= esc($e['class_name'] ?: 'Class') ?> <span class="ds-badge ds-badge-<?= esc($classStatus) ?>" style="margin-left:4px;"><?= esc(ucfirst($classStatus)) ?></span></div>
                <div style="font-size:13px;color:#9099b0;margin-top:2px;">
                  <?= esc($e['semester_name'] ?: '—') ?> · <?= esc($e['teacher_name'] ?: 'No teacher') ?>
                  <?php if(!empty($e['schedule_day'])): ?> · <?= esc(ucfirst($e['schedule_day'])) ?> <?= esc(substr((string)$e['start_time'],0,5)) ?><?php endif; ?>
                </div>
              </div>
              <div style="text-align:right;">
                <div style="font-weight:800;font-size:15px;color:#0369a1;"><?= $money($e['class_fee']) ?></div>
                <?php if((float)$e['discount']>0): ?><div style="font-size:12px;color:#10b981;font-weight:700;"><?= esc(\App\Libraries\EnrollmentDiscount::label($e['discount'], $e['discount_type'] ?? null)) ?> off</div><?php endif; ?>
              </div>
              <?php if($e['status']==='active'): ?>
              <?php /* V4.2.000 — Transfer and Discount were icon-only, so their
                       purpose was only discoverable by hovering the title (and not
                       at all on touch). They now carry a visible label; Remove stays
                       icon-only as requested. Same actions, same handlers. */ ?>
              <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
                <button class="lnk enr-act" style="border:none;background:#f3f4f6;border-radius:8px;padding:6px 10px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;font-size:13.5px;font-weight:800;white-space:nowrap;" title="Move this student to another class" data-tour="student-transfer" onclick="openTransfer(<?= (int)$e['id'] ?>, <?= esc(json_encode((string)($e['class_name'] ?: 'Class')), 'attr') ?>)"><i class="ri-swap-line"></i> Transfer</button>
                <button class="lnk enr-act" style="border:none;background:#f3f4f6;border-radius:8px;padding:6px 10px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;font-size:13.5px;font-weight:800;white-space:nowrap;" title="Set a discount on this class fee" data-tour="student-discount" onclick="openDiscount(<?= (int) $e['id'] ?>, <?= esc(json_encode((float) $e['discount']), 'attr') ?>, <?= esc(json_encode(\App\Libraries\EnrollmentDiscount::type($e['discount_type'] ?? null)), 'attr') ?>, <?= esc(json_encode((float) $e['class_fee']), 'attr') ?>, <?= esc(json_encode((string) ($e['class_name'] ?: 'this class')), 'attr') ?>)"><i class="ri-percent-line"></i> Discount</button>
                <form method="POST" action="<?= base_url('admin/enrollments/update-status/'.$e['id']) ?>" style="margin:0;" onsubmit="return confirm('Mark this class completed for this student?\n\nThe enrolment, invoices and payments are all kept — it just moves to Completed Classes.')"><?= csrf_field() ?>
                  <input type="hidden" name="status" value="completed">
                  <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
                  <button class="lnk enr-act" style="border:none;background:#dcfce7;color:#166534;border-radius:8px;padding:6px 10px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;font-size:13.5px;font-weight:800;white-space:nowrap;" title="Mark this class completed for this student"><i class="ri-check-double-line"></i> Complete</button>
                </form>
                <form method="POST" action="<?= base_url('admin/enrollments/remove/'.$e['id']) ?>" style="margin:0;" onsubmit="return confirm('Remove this enrollment?')"><?= csrf_field() ?>
                  <button class="lnk" style="border:none;background:#fee2e2;color:#b91c1c;border-radius:8px;padding:6px 8px;cursor:pointer;" title="Remove enrolment"><i class="ri-delete-bin-line"></i></button>
                </form>
              </div>
              <?php endif; ?>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Completed Classes (V6.3.000) -->
      <?php if(!empty($doneEnr)): ?>
      <div class="ds-card" id="svDone" data-sv-sec="Completed" data-sv-ic="ri-check-double-line">
        <div class="ds-card-hd">
          <h3><i class="ri-check-double-line"></i> Completed Classes <span style="font-weight:700;color:#9099b0;font-size:14px;">(<?= count($doneEnr) ?>)</span></h3>
        </div>
        <div class="card-body" style="padding-top:6px;padding-bottom:6px;">
          <?php foreach($doneEnr as $e): ?>
            <div class="enr">
              <span class="enr-ic" style="background:#dcfce7;color:#166534;"><i class="ri-check-double-line"></i></span>
              <div style="flex:1;min-width:0;">
                <div style="font-weight:800;font-size:15px;"><?= esc($e['class_name'] ?: 'Class') ?> <span class="ds-badge ds-badge-completed" style="margin-left:4px;"><?= $e['status']==='completed' ? 'Completed' : 'Class ended' ?></span></div>
                <div style="font-size:13px;color:#9099b0;margin-top:2px;">
                  <?= esc($e['semester_name'] ?: '—') ?> · <?= esc($e['teacher_name'] ?: 'No teacher') ?>
                  <?php if(!empty($e['schedule_day'])): ?> · <?= esc(ucfirst($e['schedule_day'])) ?> <?= esc(substr((string)$e['start_time'],0,5)) ?><?php endif; ?>
                </div>
              </div>
              <div style="text-align:right;">
                <div style="font-weight:800;font-size:15px;color:#9099b0;"><?= $money($e['class_fee']) ?></div>
                <?php if((float)$e['discount']>0): ?><div style="font-size:12px;color:#10b981;font-weight:700;"><?= esc(\App\Libraries\EnrollmentDiscount::label($e['discount'], $e['discount_type'] ?? null)) ?> off</div><?php endif; ?>
              </div>
              <?php if($e['status']==='completed'): ?>
              <?php /* Recorded as completed on the enrolment — offer the undo. */ ?>
              <form method="POST" action="<?= base_url('admin/enrollments/update-status/'.$e['id']) ?>" style="margin:0;" onsubmit="return confirm('Reopen this class as active for this student?')"><?= csrf_field() ?>
                <input type="hidden" name="status" value="active">
                <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
                <button class="lnk enr-act" style="border:none;background:#f3f4f6;border-radius:8px;padding:6px 10px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;font-size:13.5px;font-weight:800;white-space:nowrap;" title="Move this class back to Active"><i class="ri-arrow-go-back-line"></i> Reopen</button>
              </form>
              <?php else: ?>
              <?php /* The class has ended but the enrolment still says 'active', so
                       the student portal (which reads e.status) still lists it.
                       Recording it here is what syncs that. "Reopen" would be a
                       no-op on this row, so it is not offered. */ ?>
              <form method="POST" action="<?= base_url('admin/enrollments/update-status/'.$e['id']) ?>" style="margin:0;" onsubmit="return confirm('Record this enrolment as completed?\n\nThe class has already ended. This updates the enrolment record so the student portal stops listing it as active. Invoices and payments are untouched.')"><?= csrf_field() ?>
                <input type="hidden" name="status" value="completed">
                <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
                <button class="lnk enr-act" style="border:none;background:#dcfce7;color:#166534;border-radius:8px;padding:6px 10px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;font-size:13.5px;font-weight:800;white-space:nowrap;" title="Class has ended — record the enrolment as completed"><i class="ri-check-double-line"></i> Mark Completed</button>
              </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Promotion History (V1.4.007) -->
      <?php if (!empty($promotions)): ?>
      <?php
        $PACT = [
          'promote'=>['Promoted','#059669','ri-arrow-up-circle-line'], 'transfer'=>['Transferred','#0284c7','ri-swap-line'],
          'graduate'=>['Graduated','#0ea5e9','ri-graduation-cap-line'], 'archive'=>['Archived','#94a3b8','ri-archive-line'],
          'drop'=>['Dropped','#dc2626','ri-user-unfollow-line'],
        ];
      ?>
      <div class="ds-card" id="svPromo" data-sv-sec="Promotions" data-sv-ic="ri-history-line">
        <div class="ds-card-hd"><h3><i class="ri-history-line"></i> Promotion History</h3></div>
        <div class="card-body" style="padding-top:8px;">
          <?php foreach ($promotions as $p): $a = $PACT[$p['action']] ?? ['?','#888','ri-question-line']; ?>
            <div style="display:flex;gap:11px;padding:9px 0;border-bottom:1px solid #eff1f3;">
              <span style="width:30px;height:30px;flex:0 0 auto;border-radius:9px;background:<?= $a[1] ?>18;color:<?= $a[1] ?>;display:flex;align-items:center;justify-content:center;font-size:17px;"><i class="<?= $a[2] ?>"></i></span>
              <div style="flex:1;min-width:0;">
                <div style="font-size:14.5px;font-weight:800;color:<?= $a[1] ?>;"><?= $a[0] ?></div>
                <div style="font-size:13.5px;color:#475569;margin-top:2px;">
                  <?= esc($p['source_class'] ?: '—') ?><?php if($p['source_semester']): ?> <span style="color:#9099b0;">(<?= esc($p['source_semester']) ?>)</span><?php endif; ?>
                  <?php if($p['target_class']): ?> <i class="ri-arrow-right-line" style="color:#7dd3fc;"></i> <?= esc($p['target_class']) ?> <span style="color:#9099b0;">(<?= esc($p['target_semester']) ?>)</span><?php endif; ?>
                </div>
                <div style="font-size:12.5px;color:#9099b0;margin-top:2px;"><?= esc(date('M j, Y', strtotime($p['created_at']))) ?><?php if($p['performer_name']): ?> · by <?= esc($p['performer_name']) ?><?php endif; ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Payment Summary + Pending breakdown -->
      <div class="ds-card" id="svPay" data-sv-sec="Payments" data-sv-ic="ri-wallet-3-line">
        <div class="ds-card-hd"><h3><i class="ri-wallet-3-line"></i> Payment Summary</h3>
          <span style="font-size:13px;font-weight:800;color:<?= $financials['due']>0?'#ef4444':'#10b981' ?>;"><?= $financials['due']>0 ? $money($financials['due']).' outstanding' : 'All settled' ?></span>
        </div>
        <div class="card-body">
          <div class="pend-grid">
            <div class="pend" style="background:#f3f4f6;"><div class="l">Class Fee Pending</div><div class="v" style="color:#0369a1;"><?= $money($pendClass) ?></div></div>
            <div class="pend" style="background:#fef3c7;"><div class="l">Event Fee Pending</div><div class="v" style="color:#b45309;"><?= $money($pendEvent) ?></div></div>
            <div class="pend" style="background:#f8fafc;"><div class="l">Rangapravesham Pending</div><div class="v" style="color:#0369a1;"><?= $money($pendRanga) ?></div></div>
            <div class="pend" style="background:#f3f4f6;"><div class="l">Other Outstanding</div><div class="v" style="color:#374151;"><?= $money($pendOther) ?></div></div>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:700;color:#000;">
            <span>Paid <?= $money($financials['paid']) ?></span>
            <span>Billed <?= $money($financials['billed']) ?></span>
          </div>
          <div class="fin-bar"><span style="width:<?= $financials['billed']>0 ? min(100,round($financials['paid']/$financials['billed']*100)) : 0 ?>%;"></span></div>

          <table class="dt sv-inv" style="margin-top:14px;">
            <thead><tr><th>Invoice</th><th>Type</th><th>Amount</th><th>Due</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php if(empty($invoices)): ?><tr><td colspan="6" class="ds-empty">No invoices.</td></tr>
              <?php else: foreach(array_slice($invoices,0,8) as $inv): ?>
                <tr>
                  <td style="font-weight:700;"><?= esc($inv['bill_id'] ?: '#'.$inv['id']) ?></td>
                  <td>
                    <?= esc(ucwords(str_replace('_',' ',$inv['invoice_type']))) ?>
                    <?php
                      // V2.2.002: class_name is derived live via enrollment → class, so a
                      // transfer would retroactively relabel an already-cancelled invoice
                      // with the NEW class. For cancelled/refunded rows show the note
                      // captured at cancellation time instead — that IS the history.
                      $isHistoric = in_array($inv['status'], ['cancelled', 'refunded'], true);
                      $sub = $isHistoric ? ($inv['notes'] ?? '') : ($inv['class_name'] ?? '');
                    ?>
                    <?php if ($sub !== '' && $sub !== null): ?>
                      <div style="font-size:12px;color:#9099b0;"><?= esc($sub) ?></div>
                    <?php endif; ?>
                  </td>
                  <td><?= $money($inv['payable_amount']) ?></td>
                  <td style="font-weight:700;color:<?= (float)$inv['due_amount']>0?'#ef4444':'#10b981' ?>;"><?= $money($inv['due_amount']) ?></td>
                  <td><span class="ds-badge ds-badge-<?= esc($inv['status']) ?>"><?= esc($inv['status']) ?></span></td>
                  <td style="white-space:nowrap;text-align:right;">
                    <div class="inv-menu-wrap">
                      <button type="button" class="ib inv-menu-btn" title="Actions" onclick="toggleInvMenu(event,<?= $inv['id'] ?>)"><i class="ri-more-2-fill"></i></button>
                      <div class="inv-menu" id="invmenu-<?= $inv['id'] ?>">
                        <button type="button" class="inv-menu-item" onclick="closeInvMenu();invView(<?= $inv['id'] ?>)"><i class="ri-eye-line"></i> View Invoice</button>
                        <button type="button" class="inv-menu-item" onclick="closeInvMenu();invDownload(<?= $inv['id'] ?>)"><i class="ri-download-2-line"></i> Download Invoice</button>
                        <button type="button" class="inv-menu-item" onclick="closeInvMenu();invTimeline(<?= $inv['id'] ?>, <?= esc(json_encode((string)($inv['bill_id'] ?: '#'.$inv['id'])), 'attr') ?>)"><i class="ri-history-line"></i> View Timeline</button>
                        <?php if((float)$inv['due_amount']>0): ?>
                          <?php if((int)($inv['pending_verification_count'] ?? 0) > 0): ?>
                            <?php /* V2.2.001: a manual payment for this invoice is already
                                    awaiting verification — recording another one here would
                                    double-count it, so send the admin to the approval queue
                                    (pre-filtered to this invoice) instead. */ ?>
                            <a class="inv-menu-item" href="<?= base_url('admin/payment-approvals') . '?search=' . urlencode((string)($inv['bill_id'] ?: $inv['id'])) ?>"><i class="ri-shield-check-line"></i> Payment Approval</a>
                          <?php else: ?>
                            <button type="button" class="inv-menu-item" onclick="closeInvMenu();invRecord(<?= (int)$inv['id'] ?>, <?= (float)$inv['due_amount'] ?>, <?= esc(json_encode((string)($inv['bill_id'] ?: '#'.$inv['id'])), 'attr') ?>)"><i class="ri-bank-card-line"></i> Record Payment</button>
                          <?php endif; ?>
                          <button type="button" class="inv-menu-item" onclick="closeInvMenu();invRemind()"><i class="ri-mail-send-line"></i> Send Reminder</button>
                        <?php endif; ?>
                        <?php if($inv['invoice_type']==='class_fee' && $inv['status']==='pending' && (float)$inv['paid_amount']===0.0 && (int)$inv['payment_count']===0 && (int)$inv['proof_count']===0): ?>
                          <div class="inv-menu-sep"></div>
                          <button type="button" class="inv-menu-item danger" onclick="closeInvMenu();invDelete(<?= (int)$inv['id'] ?>, <?= esc(json_encode((string)($inv['bill_id'] ?: '#'.$inv['id'])), 'attr') ?>)"><i class="ri-delete-bin-line"></i> Delete Pending Invoice</button>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Attendance Summary -->
      <div class="ds-card" id="svAtt" data-sv-sec="Attendance" data-sv-ic="ri-calendar-check-line">
        <div class="ds-card-hd"><h3><i class="ri-calendar-check-line"></i> Attendance Summary</h3>
          <span style="font-size:20px;font-weight:900;color:#0ea5e9;"><?= $attendance['rate'] === null ? '—' : $attendance['rate'] . '%' ?></span>
        </div>
        <div class="card-body">
          <div class="mini">
            <div><div class="n" style="color:#10b981;"><?= $attendance['present'] ?></div><div class="l">Present</div></div>
            <div><div class="n" style="color:#ef4444;"><?= $attendance['absent'] ?></div><div class="l">Absent</div></div>
            <div><div class="n" style="color:#f59e0b;"><?= $attendance['late'] ?></div><div class="l">Late</div></div>
            <div><div class="n" style="color:#1d4ed8;"><?= $attendance['excused'] ?></div><div class="l">Excused</div></div>
          </div>
          <?php if(!empty($attendance['history'])): ?>
          <table class="dt sv-att">
            <thead><tr><th>Date</th><th>Class</th><th>Status</th><th>Note</th></tr></thead>
            <tbody>
              <?php foreach(array_slice($attendance['history'],0,6) as $h): ?>
              <tr>
                <td><?= !empty($h['attended_date']) ? date('d M Y', strtotime($h['attended_date'])) : '—' ?></td>
                <td><?= esc($h['class_name'] ?: '—') ?></td>
                <td><span class="ds-badge <?= $attBadge[$h['status']] ?? 'badge-cancelled' ?>"><?= esc($h['status']) ?></span></td>
                <td class="sv-att-note<?= empty($h['note']) ? ' is-empty' : '' ?>" style="color:#000;"><?= esc($h['note'] ?: '—') ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?><div class="ds-empty">No attendance records.</div><?php endif; ?>
        </div>
      </div>

      <!-- Event Registrations -->
      <div class="ds-card" id="svEvents" data-sv-sec="Events" data-sv-ic="ri-star-smile-line">
        <div class="ds-card-hd"><h3><i class="ri-star-smile-line"></i> Event Registrations</h3>
          <button class="lnk" style="border:none;background:none;cursor:pointer;" onclick="document.getElementById('m-event').classList.add('open')"><i class="ri-add-line"></i> Register</button>
        </div>
        <div class="card-body" style="padding-top:6px;padding-bottom:6px;">
          <?php $nonRanga = array_filter($events, fn($e)=>$e['type']!=='rangapravesham'); ?>
          <?php if(empty($nonRanga)): ?><div class="ds-empty">Not registered for any events.</div>
          <?php else: foreach($nonRanga as $e): ?>
            <div class="enr">
              <span class="enr-ic" style="background:#fef3c7;color:#d97706;"><i class="ri-calendar-event-line"></i></span>
              <div style="flex:1;min-width:0;">
                <div style="font-weight:800;font-size:15px;"><?= esc($e['name']) ?> <span class="ds-badge ds-badge-<?= esc($e['status']) ?>"><?= esc($e['status']) ?></span></div>
                <div style="font-size:13px;color:#9099b0;margin-top:2px;">
                  <?= !empty($e['event_date']) ? date('d M Y', strtotime($e['event_date'])) : 'TBD' ?><?= !empty($e['venue']) ? ' · '.esc($e['venue']) : '' ?>
                  <?php if(!empty($e['performance'])): ?> · <?= esc($e['performance']) ?><?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Rangapravesham -->
      <div class="ds-card" id="svRanga" data-sv-sec="Rangapravesham" data-sv-ic="ri-vip-crown-2-line">
        <div class="ds-card-hd"><h3><i class="ri-vip-crown-2-line"></i> Rangapravesham Details</h3></div>
        <div class="card-body">
          <?php if(empty($rangas)): ?><div class="ds-empty">No Rangapravesham registered.</div>
          <?php else: foreach($rangas as $r): $pend = max(0,(float)$r['budget_estimated']-(float)$r['budget_actual']); ?>
            <div class="ranga">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                <div style="font-weight:900;font-size:16px;color:#075985;"><?= esc($r['name']) ?></div>
                <span class="ds-badge ds-badge-<?= esc($r['status']) ?>"><?= esc($r['status']) ?></span>
              </div>
              <div style="font-size:13px;color:#8bb6ca;font-weight:700;margin-top:3px;">
                <?= !empty($r['event_date']) ? date('d M Y', strtotime($r['event_date'])) : 'Date TBD' ?><?= !empty($r['venue']) ? ' · '.esc($r['venue']) : '' ?>
              </div>
              <div class="ranga-grid">
                <div><div class="l">Total Cost</div><div class="v" style="color:#374151;"><?= $money($r['budget_estimated']) ?></div></div>
                <div><div class="l">Paid</div><div class="v" style="color:#10b981;"><?= $money($r['budget_actual']) ?></div></div>
                <div><div class="l">Pending</div><div class="v" style="color:<?= $pend>0?'#ef4444':'#10b981' ?>;"><?= $money($pend) ?></div></div>
              </div>
              <div style="display:flex;align-items:center;justify-content:space-between;font-size:13px;font-weight:700;color:#8bb6ca;">
                <span>Preparation progress</span><span><?= (int)$r['progress'] ?>%</span>
              </div>
              <div class="fin-bar" style="background:#e0f2fe;"><span style="width:<?= (int)$r['progress'] ?>%;background:linear-gradient(90deg,#38bdf8,#38bdf8);"></span></div>
              <?php $todo = array_filter($r['checklist'] ?? [], fn($c)=>(int)$c['is_done']===0); ?>
              <?php if(!empty($todo)): ?>
                <div style="font-size:12.5px;font-weight:800;color:#8bb6ca;text-transform:uppercase;letter-spacing:.4px;margin:10px 0 4px;">Upcoming Tasks</div>
                <?php foreach(array_slice($todo,0,5) as $c): ?>
                  <div class="task"><i class="ri-checkbox-blank-circle-line"></i> <?= esc($c['title'] ?? $c['task'] ?? 'Task') ?></div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Documents -->
      <div class="ds-card" id="svDocs" data-sv-sec="Documents" data-sv-ic="ri-folder-3-line">
        <div class="ds-card-hd"><h3><i class="ri-folder-3-line"></i> Documents</h3></div>
        <div class="card-body" style="padding-top:6px;padding-bottom:6px;">
          <?php if(empty($documents)): ?><div class="ds-empty">No documents uploaded.</div>
          <?php else: foreach($documents as $d): ?>
            <div class="enr">
              <span class="enr-ic" style="background:#e0f2fe;color:#0284c7;"><i class="ri-file-text-line"></i></span>
              <div style="flex:1;min-width:0;">
                <div style="font-weight:700;font-size:14.5px;"><?= esc($d['file_name'] ?: 'Document') ?></div>
                <div style="font-size:13px;color:#9099b0;"><?= esc($d['doc_type']) ?><?= !empty($d['bill_id']) ? ' · '.esc($d['bill_id']) : '' ?> · <?= !empty($d['uploaded_at']) ? date('d M Y', strtotime($d['uploaded_at'])) : '' ?></div>
              </div>
              <?php if(!empty($d['file_path'])): ?><a class="lnk" href="<?= base_url('admin/payment-approvals/proof/' . (int) $d['id']) ?>" target="_blank"><i class="ri-download-2-line"></i></a><?php endif; ?>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Products (purchased + rentals) -->
      <div class="ds-card" id="svRes" data-sv-sec="Resources" data-sv-ic="ri-shopping-bag-3-line">
        <div class="ds-card-hd"><h3><i class="ri-shopping-bag-3-line"></i> School Resources</h3>
          <?php if(!empty($sellable)): ?><button class="lnk" style="border:none;background:none;cursor:pointer;" onclick="document.getElementById('m-prodissue').classList.add('open')"><i class="ri-add-line"></i> Issue / Sell</button><?php endif; ?>
        </div>
        <div class="card-body" style="padding-top:6px;padding-bottom:6px;">
          <?php if(empty($products)): ?><div class="ds-empty">No school resources purchased or rented.</div>
          <?php else: foreach($products as $pr): $ds = $pr['disp_status']; ?>
            <div class="enr">
              <span class="enr-ic" style="background:<?= $pr['kind']==='rental'?'#fef3c7;color:#d97706':'#dbeafe;color:#1e40af' ?>;"><i class="ri-<?= $pr['kind']==='rental'?'t-shirt-line':'shopping-bag-3-line' ?>"></i></span>
              <div style="flex:1;min-width:0;">
                <div style="font-weight:800;font-size:15px;"><?= esc($pr['product_name'] ?: 'Product') ?> <span class="pst pst-<?= esc($ds) ?>"><?= esc($ds) ?></span></div>
                <div style="font-size:13px;color:#9099b0;margin-top:2px;">
                  <?php if($pr['kind']==='rental'): ?>
                    Issued <?= date('d M', strtotime($pr['issue_date'])) ?> · <?= $pr['returned_date'] ? 'Returned '.date('d M', strtotime($pr['returned_date'])) : 'Due '.($pr['expected_return_date']?date('d M', strtotime($pr['expected_return_date'])):'—') ?> · <?= $money($pr['amount']) ?> fee<?= (!$pr['fee_collected'] && $pr['amount']>0) ? ' · <span style="color:#d97706;font-weight:700;">unpaid</span>' : '' ?>
                  <?php else: ?>
                    Purchased <?= date('d M Y', strtotime($pr['issue_date'])) ?> · <?= $money($pr['amount']) ?>
                  <?php endif; ?>
                </div>
              </div>
              <div style="display:flex;gap:5px;flex-wrap:wrap;justify-content:flex-end;">
                <?php if(!empty($pr['digital_file'])):
                  $dvalid = $pr['kind']==='purchase' || ($pr['status']==='active' && (empty($pr['expected_return_date']) || $pr['expected_return_date'] >= date('Y-m-d'))); ?>
                  <?php if($dvalid): ?>
                    <a class="ib" style="border-color:#bbf7d0;color:#15803d;" title="Download / Play<?= !empty($pr['digital_name'])?' · '.esc($pr['digital_name'],'attr'):'' ?>" href="<?= base_url('admin/products/file/'.$pr['id']) ?>" target="_blank"><i class="ri-play-circle-line"></i></a>
                  <?php else: ?>
                    <span class="ib" style="opacity:.45;cursor:not-allowed;" title="Access expired"><i class="ri-lock-line"></i></span>
                  <?php endif; ?>
                <?php endif; ?>
                <?php if($pr['kind']==='rental' && $pr['status']==='active'): ?>
                  <button class="ib" title="Return" onclick="prodAct('return/<?= $pr['id'] ?>','Mark this rental returned?')"><i class="ri-arrow-go-back-line"></i></button>
                  <button class="ib" title="Extend" onclick="prodExtend(<?= $pr['id'] ?>)"><i class="ri-time-line"></i></button>
                  <?php if(!$pr['fee_collected']): ?><button class="ib" title="Collect fee" onclick="prodAct('collect-fee/<?= $pr['id'] ?>','Mark rental fee collected?')"><i class="ri-money-dollar-circle-line"></i></button><?php endif; ?>
                  <button class="ib" title="Mark damaged" onclick="prodAct('damaged/<?= $pr['id'] ?>','Mark this item damaged?')"><i class="ri-error-warning-line"></i></button>
                  <button class="ib" title="Mark lost" onclick="prodAct('lost/<?= $pr['id'] ?>','Mark this item lost?')"><i class="ri-close-circle-line"></i></button>
                <?php elseif($pr['kind']==='purchase' && !$pr['fee_collected']): ?>
                  <button class="ib" title="Collect payment" onclick="prodAct('collect-fee/<?= $pr['id'] ?>','Mark this purchase paid?')"><i class="ri-money-dollar-circle-line"></i></button>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Progress Notes -->
      <div class="ds-card" id="svNotes" data-sv-sec="Notes" data-sv-ic="ri-feedback-line">
        <div class="ds-card-hd"><h3><i class="ri-feedback-line"></i> Progress Notes &amp; Feedback</h3>
          <button onclick="document.getElementById('pn-form').style.display = document.getElementById('pn-form').style.display==='none'?'block':'none'" style="background:#e0f2fe;color:#0369a1;border:none;border-radius:8px;padding:6px 12px;font-size:13.5px;font-weight:800;cursor:pointer;"><i class="ri-add-line"></i> Add Note</button>
        </div>
        <div class="ds-card-bd">
          <form id="pn-form" method="POST" action="<?= base_url('admin/students/note/'.$student['id']) ?>" style="display:none;background:#f6f9fc;border:1px solid #e8eaee;border-radius:12px;padding:14px;margin-bottom:12px;">
            <?= csrf_field() ?>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:9px;">
              <select name="note_type" style="flex:1;min-width:130px;border:1px solid #d9dde3;border-radius:9px;padding:8px 10px;font-size:15px;"><?php foreach(($noteTypes ?? []) as $k=>$v): ?><option value="<?= $k ?>"><?= esc($v) ?></option><?php endforeach; ?></select>
              <select name="class_id" style="flex:1;min-width:130px;border:1px solid #d9dde3;border-radius:9px;padding:8px 10px;font-size:15px;"><option value="">No class</option><?php foreach(($allClasses ?? []) as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?></select>
              <select name="rating" style="width:120px;border:1px solid #d9dde3;border-radius:9px;padding:8px 10px;font-size:15px;"><option value="">No rating</option><?php for($i=5;$i>=1;$i--): ?><option value="<?= $i ?>"><?= str_repeat('★',$i) ?></option><?php endfor; ?></select>
            </div>
            <input type="text" name="title" placeholder="Title (optional)" style="width:100%;border:1px solid #d9dde3;border-radius:9px;padding:8px 10px;font-size:15px;margin-bottom:9px;box-sizing:border-box;">
            <textarea name="body" placeholder="Write feedback, a review or a practice note…" required style="width:100%;border:1px solid #d9dde3;border-radius:9px;padding:8px 10px;font-size:15px;min-height:70px;box-sizing:border-box;"></textarea>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:9px;">
              <label style="display:flex;align-items:center;gap:7px;font-size:14.5px;font-weight:600;color:#4b5563;cursor:pointer;"><input type="checkbox" name="shared" checked> Share with student &amp; parent</label>
              <button type="submit" style="background:var(--accent-grad);color:#fff;border:none;border-radius:9px;padding:8px 16px;font-size:15px;font-weight:800;cursor:pointer;">Save Note</button>
            </div>
          </form>
          <?php if(empty($progressNotes)): ?><div class="ds-empty">No progress notes yet.</div>
          <?php else: foreach($progressNotes as $n):
            $tc=['feedback'=>'#0284c7;background:#e0f2fe','review'=>'#d97706;background:#fef3c7','practice'=>'#0ea5e9;background:#e0f2fe','progress'=>'#059669;background:#d1fae5'][$n['note_type']]??'#000;background:#f3f4f6'; ?>
            <div style="padding:11px 0;border-bottom:1px solid #f5f6f8;">
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <span style="font-size:12px;font-weight:800;border-radius:6px;padding:1px 8px;text-transform:capitalize;color:<?= $tc ?>;"><?= esc(str_replace('_',' ',$n['note_type'])) ?></span>
                <?php if(!empty($n['title'])): ?><span style="font-weight:800;font-size:15px;"><?= esc($n['title']) ?></span><?php endif; ?>
                <?php if(!empty($n['rating'])): ?><span style="color:#f59e0b;font-size:14px;"><?= str_repeat('★',(int)$n['rating']) ?></span><?php endif; ?>
                <?php if((int)$n['shared']===0): ?><span style="font-size:12px;font-weight:800;color:#000;background:#f3f4f6;border-radius:6px;padding:1px 8px;">Internal</span><?php endif; ?>
                <span style="margin-left:auto;font-size:13px;color:#000;"><?= date('d M Y', strtotime($n['created_at'])) ?></span>
              </div>
              <div style="font-size:15px;color:#374151;line-height:1.55;margin-top:4px;"><?= nl2br(esc($n['body'])) ?></div>
              <div style="font-size:13px;color:#000;margin-top:3px;">by <?= esc($n['author_name'] ?: 'School') ?><?= !empty($n['class_name'])?' · '.esc($n['class_name']):'' ?></div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Performance -->
      <?php $pf = $performance ?? null; $lat = $pf['latest'] ?? null; $scale = $lat['scale'] ?? 5; ?>
      <div class="ds-card" id="svPerf" data-sv-sec="Performance" data-sv-ic="ri-medal-line">
        <div class="ds-card-hd"><h3><i class="ri-medal-line"></i> Performance</h3>
          <div style="display:flex;gap:6px;">
            <a href="<?= base_url('admin/students/report-card/'.$student['id']) ?>" target="_blank" style="background:#e0f2fe;color:#0369a1;border-radius:8px;padding:6px 12px;font-size:13.5px;font-weight:800;text-decoration:none;"><i class="ri-file-paper-2-line"></i> Report Card</a>
            <button onclick="var f=document.getElementById('pf-add');f.style.display=f.style.display==='none'?'block':'none'" style="background:#0284c7;color:#fff;border:none;border-radius:8px;padding:6px 12px;font-size:13.5px;font-weight:800;cursor:pointer;"><i class="ri-add-line"></i> New Review</button>
          </div>
        </div>
        <div class="ds-card-bd" style="padding:10px 20px;">
          <!-- objective + overall scores -->
          <div class="sv-pfgrid" style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px;">
            <div style="background:#f0fdf4;border-radius:11px;padding:11px 13px;"><div style="font-size:21px;font-weight:900;color:#059669;"><?= $pf['attendance_pct']===null?'—':$pf['attendance_pct'].'%' ?></div><div style="font-size:12px;font-weight:800;color:#065f46;text-transform:uppercase;">Attendance</div></div>
            <div style="background:#eff6ff;border-radius:11px;padding:11px 13px;"><div style="font-size:21px;font-weight:900;color:#0284c7;"><?= $pf['payment_score']===null?'—':$pf['payment_score'].'%' ?></div><div style="font-size:12px;font-weight:800;color:#1e40af;text-transform:uppercase;">On-Time Pay</div></div>
            <div style="background:#f0f9ff;border-radius:11px;padding:11px 13px;"><div style="font-size:21px;font-weight:900;color:#0369a1;"><?= $lat?(int)round($lat['overall_pct']).'%':'—' ?></div><div style="font-size:12px;font-weight:800;color:#0369a1;text-transform:uppercase;">Performance</div></div>
          </div>

          <?php if($lat && !empty($lat['scores'])): ?>
            <?php foreach($performance['criteria'] as $k=>$label): if(!isset($lat['scores'][$k])) continue; $v=$lat['scores'][$k]; ?>
              <div style="display:flex;align-items:center;gap:10px;margin-bottom:7px;">
                <span style="width:150px;flex:0 0 auto;font-size:14px;font-weight:700;"><?= esc($label) ?></span>
                <span style="flex:1;height:8px;border-radius:20px;background:#eef0f6;overflow:hidden;"><span style="display:block;height:100%;width:<?= (int)round($v/$scale*100) ?>%;background:linear-gradient(90deg,#0ea5e9,#38bdf8);"></span></span>
                <span style="width:46px;text-align:right;font-weight:800;font-size:14px;color:#0369a1;"><?= rtrim(rtrim(number_format($v,1),'0'),'.') ?>/<?= (int)$scale ?></span>
              </div>
            <?php endforeach; ?>
            <?php if(!empty($lat['strengths'])): ?><div style="margin-top:10px;font-size:14.5px;"><b style="color:#059669;">Strengths:</b> <?= esc($lat['strengths']) ?></div><?php endif; ?>
            <?php if(!empty($lat['improvements'])): ?><div style="margin-top:5px;font-size:14.5px;"><b style="color:#d97706;">Improve:</b> <?= esc($lat['improvements']) ?></div><?php endif; ?>
            <?php if(!empty($lat['comments'])): ?><div style="margin-top:5px;font-size:14.5px;color:#000;"><i class="ri-chat-quote-line"></i> <?= esc($lat['comments']) ?> <span style="color:#000;">— <?= esc($lat['author_name'] ?: 'School') ?>, <?= esc($lat['period_label']) ?></span></div><?php endif; ?>
          <?php else: ?>
            <div class="ds-empty">No performance review yet. Add the first one →</div>
          <?php endif; ?>

          <div id="pf-add" style="display:none;margin-top:14px;border-top:1px solid #f0f1f3;padding-top:14px;">
            <?= view('performance/_form', ['action' => base_url('admin/students/review/'.$student['id']), 'student' => $student, 'classes' => ($allClasses ?? [])]) ?>
          </div>
        </div>
      </div>

      <?php
        $sGoals    = $performance['goals'] ?? [];
        $sAchieves = $performance['achievements'] ?? [];
      ?>
      <!-- Goals -->
      <?php if (!empty($sGoals)): ?>
      <div class="ds-card" id="svGoals" data-sv-sec="Goals" data-sv-ic="ri-flag-line">
        <div class="ds-card-hd"><h3><i class="ri-flag-line"></i> Goals</h3></div>
        <div class="ds-card-bd" style="padding:10px 20px;">
          <?php foreach ($sGoals as $g):
            $gCol = match($g['status']) { 'achieved'=>'#059669','dropped'=>'#9ca3af', default=>'#d97706' };
            $gIco = match($g['status']) { 'achieved'=>'ri-checkbox-circle-line','dropped'=>'ri-close-circle-line', default=>'ri-flag-line' };
          ?>
          <div style="display:flex;align-items:flex-start;gap:10px;padding:8px 0;border-bottom:1px solid #f5f6f8;">
            <i class="<?= $gIco ?>" style="color:<?= $gCol ?>;font-size:18px;margin-top:2px;flex-shrink:0;"></i>
            <div style="flex:1;min-width:0;">
              <div style="font-size:15px;font-weight:700;color:#111111;"><?= esc($g['title']) ?></div>
              <?php if (!empty($g['description'])): ?><div style="font-size:14px;color:#000;"><?= esc($g['description']) ?></div><?php endif; ?>
              <div style="font-size:13px;color:#9ca3af;margin-top:3px;display:flex;gap:10px;flex-wrap:wrap;">
                <?php if (!empty($g['target_date'])): ?><span><i class="ri-calendar-line"></i> <?= date('M j, Y', strtotime($g['target_date'])) ?></span><?php endif; ?>
                <?php if (!empty($g['class_name'])): ?><span><?= esc($g['class_name']) ?></span><?php endif; ?>
                <?php if (!empty($g['set_by_name'])): ?><span>by <?= esc($g['set_by_name']) ?></span><?php endif; ?>
                <?php if ($g['status'] === 'achieved' && !empty($g['achieved_at'])): ?><span style="color:#059669;"> Achieved <?= date('M j', strtotime($g['achieved_at'])) ?></span><?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Achievements -->
      <?php if (!empty($sAchieves)): ?>
      <div class="ds-card" id="svAch" data-sv-sec="Achievements" data-sv-ic="ri-trophy-line">
        <div class="ds-card-hd"><h3><i class="ri-trophy-line"></i> Achievements</h3></div>
        <div class="ds-card-bd" style="padding:14px 20px;">
          <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <?php foreach ($sAchieves as $a): ?>
            <div style="display:flex;align-items:center;gap:10px;background:#f6f9fc;border:1px solid #e0f2fe;border-radius:12px;padding:10px 13px;">
              <div style="width:36px;height:36px;border-radius:50%;background:<?= esc($a['badge_color']) ?>22;color:<?= esc($a['badge_color']) ?>;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">
                <i class="<?= esc($a['badge_icon']) ?>"></i>
              </div>
              <div>
                <div style="font-size:14px;font-weight:800;color:#111111;"><?= esc($a['title']) ?></div>
                <?php if (!empty($a['description'])): ?><div style="font-size:13px;color:#000;"><?= esc($a['description']) ?></div><?php endif; ?>
                <div style="font-size:12px;color:#9ca3af;margin-top:1px;"><?= date('M j, Y', strtotime($a['awarded_date'])) ?><?= !empty($a['awarded_by_name']) ? ' · ' . esc($a['awarded_by_name']) : '' ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Certificates -->
      <div class="ds-card" id="svCerts" data-sv-sec="Certificates" data-sv-ic="ri-award-line">
        <div class="ds-card-hd">
          <h3><i class="ri-award-line"></i> Certificates</h3>
          <a href="<?= base_url('admin/certificates?q='.urlencode($student['first_name'].' '.$student['last_name'])) ?>" style="background:#e0f2fe;color:#0369a1;border-radius:8px;padding:6px 12px;font-size:13.5px;font-weight:800;text-decoration:none;"><i class="ri-add-line"></i> Issue / Manage</a>
        </div>
        <div class="ds-card-bd" style="padding:10px 20px;">
          <?php if(empty($certificates)): ?>
            <div class="ds-empty" style="text-align:center;color:#9099b0;padding:18px 0;font-size:15px;">No certificates issued yet.</div>
          <?php else: ?>
            <?php foreach($certificates as $cert): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f5f6f8;">
              <div style="width:40px;height:40px;border-radius:10px;background:linear-gradient(135deg,#e0f2fe,#f0f9ff);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="ri-award-line" style="color:#0369a1;font-size:20px;"></i>
              </div>
              <div style="flex:1;min-width:0;">
                <div style="font-weight:800;font-size:15px;color:#111111;"><?= esc($cert['title']) ?></div>
                <div style="font-size:13px;color:#9099b0;margin-top:2px;">
                  <?= esc(ucfirst($cert['certificate_type'])) ?>
                  <?php if(!empty($cert['class_name'])): ?> · <?= esc($cert['class_name']) ?><?php endif; ?>
                  · <?= date('m/d/Y', strtotime($cert['issued_date'])) ?>
                </div>
              </div>
              <a href="<?= base_url('admin/certificates/print/'.$cert['id']) ?>" target="_blank"
                 style="background:#f3f4f6;color:#0369a1;border-radius:8px;padding:5px 10px;font-size:13.5px;font-weight:800;text-decoration:none;white-space:nowrap;">
                <i class="ri-printer-line"></i> Print
              </a>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

    </div>

    <!-- ── SIDE: profile + parent + timeline ── -->
    <aside class="sv-side">
      <div class="ds-card" id="svProfile">
        <div class="ds-card-hd"><h3><i class="ri-user-3-line"></i> Profile &amp; Parent Details</h3></div>
        <div class="card-body">
          <div class="info-row"><span class="info-lbl">Gender</span><span class="info-val"><?= esc(ucfirst($student['gender'] ?: '—')) ?></span></div>
          <div class="info-row"><span class="info-lbl">Date of Birth</span><span class="info-val"><?= !empty($student['dob']) ? date('d M Y', strtotime($student['dob'])) : '—' ?></span></div>
          <div class="info-row"><span class="info-lbl">Age</span><span class="info-val"><?= esc(age_label($student['dob'] ?? null)) ?></span></div>
          <div class="info-row"><span class="info-lbl">Grade / Class</span><span class="info-val"><?= esc(grade_label($student['grade_level'] ?? null)) ?></span></div>
          <div class="info-row"><span class="info-lbl">Blood Group</span><span class="info-val"><?= esc($student['blood_group'] ?: '—') ?></span></div>
          <div class="info-row"><span class="info-lbl">Address</span><span class="info-val"><?= esc(trim(($student['address']??'').' '.($student['city']??'')) ?: '—') ?></span></div>
          <div style="height:8px;"></div>
          <div class="info-row"><span class="info-lbl">Parent</span><span class="info-val"><?= esc($student['parent_name'] ?: '—') ?></span></div>
          <div class="info-row"><span class="info-lbl">Parent Phone</span><span class="info-val"><?= !empty($student['parent_phone']) ? esc(format_phone($student['parent_phone'], $student['parent_phone_country_code'] ?? null, false)) : '—' ?></span></div>
          <div class="info-row"><span class="info-lbl">Parent Email</span><span class="info-val"><?= esc($student['parent_email'] ?: '—') ?></span></div>
          <div class="info-row"><span class="info-lbl">Emergency</span><span class="info-val"><?= esc($student['emergency_contact'] ?: '—') ?></span></div>
          <?php if(!empty($student['last_login_at'])): ?>
          <div class="info-row"><span class="info-lbl">Last Login</span><span class="info-val"><?= date('d M Y, g:i A', strtotime($student['last_login_at'])) ?></span></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="ds-card">
        <div class="ds-card-hd"><h3><i class="ri-history-line"></i> Activity Timeline</h3></div>
        <div class="card-body">
          <div class="sv-tl"><?= view('partials/timeline', ['items' => $timeline]) ?></div>
        </div>
      </div>
    </aside>

  </div>
</div>

<script>
/* V5.7.004 — Student 360 dashboard helpers */
function svGo(id){ var el=document.getElementById(id); if(!el) return; el.scrollIntoView({behavior:'smooth',block:'start'}); el.animate&&el.animate([{boxShadow:'0 0 0 3px var(--accent, #0ea5e9)'},{boxShadow:'0 0 0 0 transparent'}],{duration:1200}); }
function svCloseMenu(){ var m=document.getElementById('svMoreMenu'), t=document.getElementById('svMoreToggle'); if(m){m.classList.remove('open');} if(t){t.setAttribute('aria-expanded','false');} }
(function(){
  var t=document.getElementById('svMoreToggle'), m=document.getElementById('svMoreMenu');
  if(t&&m){
    t.addEventListener('click',function(e){ e.stopPropagation(); var o=!m.classList.contains('open'); m.classList.toggle('open',o); t.setAttribute('aria-expanded',o?'true':'false'); });
    document.addEventListener('click',function(e){ if(!m.contains(e.target)) svCloseMenu(); });
    document.addEventListener('keydown',function(e){ if(e.key==='Escape'&&m.classList.contains('open')){ svCloseMenu(); t.focus(); } });
  }
  var nav=document.getElementById('svJump'); if(!nav) return;
  var secs=Array.prototype.slice.call(document.querySelectorAll('[data-sv-sec]'));
  if(secs.length<3){ nav.remove(); return; }
  secs.forEach(function(s){ var a=document.createElement('a'); a.href='#'+s.id; a.dataset.for=s.id; a.innerHTML='<i class="'+s.dataset.svIc+'"></i>'+s.dataset.svSec; a.addEventListener('click',function(e){ e.preventDefault(); svGo(s.id); }); nav.appendChild(a); });
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){ es.forEach(function(en){ if(en.isIntersecting){ nav.querySelectorAll('a').forEach(function(a){ a.classList.toggle('on',a.dataset.for===en.target.id); }); var on=nav.querySelector('a.on'); if(on&&on.scrollIntoView&&nav.scrollWidth>nav.clientWidth){ nav.scrollLeft=on.offsetLeft-nav.clientWidth/2+on.offsetWidth/2; } } }); },{rootMargin:'-35% 0px -60% 0px'});
    secs.forEach(function(s){ io.observe(s); });
  }
})();
</script>

<!-- ════ Modals ════ -->
<style>
.np-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;padding:18px;}
.np-overlay.open{display:flex;}
.np-modal{background:#fff;border-radius:22px;padding:26px 28px;width:100%;max-width:480px;max-height:88vh;overflow-y:auto;box-shadow:0 24px 80px rgba(0,0,0,.25);position:relative;font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;}
.np-modal-title{font-size:18px;font-weight:900;color:#111111;margin:0 0 16px;display:flex;align-items:center;gap:8px;}
.np-modal-title i{color:#0369a1;}
.cls-check-list{display:grid;grid-template-columns:1fr 1fr;gap:8px;max-height:200px;overflow-y:auto;}
.cls-chk{display:flex;align-items:flex-start;gap:8px;padding:9px 12px;border-radius:10px;border:1.5px solid #e5e7eb;cursor:pointer;font-size:14px;}
.cls-chk:has(input:checked){border-color:#0ea5e9;background:#f7fafd;}
.cls-chk input{margin-top:1px;flex-shrink:0;}
.btn-enroll-save{width:100%;padding:11px;background:var(--accent-grad);color:#fff;border:none;border-radius:11px;font-size:16px;font-weight:800;cursor:pointer;margin-top:14px;}
.np-modal label{font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:5px;}
.np-modal input,.np-modal select,.np-modal textarea{width:100%;padding:9px 12px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:15px;font-family:inherit;outline:none;box-sizing:border-box;}
.np-modal input:focus,.np-modal select:focus,.np-modal textarea:focus{border-color:#0ea5e9;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.mb{margin-bottom:14px;}
.np-x{position:absolute;top:14px;right:16px;background:none;border:none;font-size:24px;color:#000;cursor:pointer;}
@media(max-width:640px){.cls-check-list,.r2{grid-template-columns:1fr;}}
</style>

<div class="np-overlay" id="np-enroll-overlay">
  <div class="np-modal">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title"><i class="ri-book-open-line"></i> Enroll in Classes</h3>
    <form method="POST" action="<?= base_url('admin/enrollments/store') ?>"><?= csrf_field() ?>
      <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
      <div class="mb"><label>Select Classes *</label><div class="cls-check-list">
        <?php foreach($allClasses as $cls): ?>
        <label class="cls-chk"><input type="checkbox" name="class_ids[]" value="<?= $cls['id'] ?>">
          <div><div style="font-weight:700;"><?= esc($cls['name']) ?></div>
          <div style="font-size:13px;color:#0369a1;font-weight:700;"><?= $money($cls['class_fee']) ?></div></div>
        </label>
        <?php endforeach; ?>
      </div></div>
      <div class="r2 mb">
        <div><label>Semester</label><select name="semester_id"><option value="">— Class default —</option>
          <?php foreach($semesters as $sem): ?><option value="<?= $sem['id'] ?>"><?= esc($sem['name']) ?></option><?php endforeach; ?></select></div>
        <div><label>Discount (%)</label><input type="number" name="discount" min="0" max="100" step="0.5" value="0"></div>
      </div>
      <button class="btn-enroll-save"><i class="ri-check-line"></i> Confirm Enrollment</button>
    </form>
  </div>
</div>

<div class="np-overlay" id="np-transfer-overlay">
  <div class="np-modal" style="max-width:400px;">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title"><i class="ri-swap-line"></i> Transfer Class</h3>
    <p id="np-transfer-label" style="font-size:15px;color:#000;margin:0 0 14px;"></p>
    <form method="POST" id="np-transfer-form" action=""><?= csrf_field() ?>
      <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
      <div class="mb"><label>Transfer to Class *</label><select name="new_class_id" required>
        <option value="">— Select class —</option>
        <?php foreach($allClasses as $cls): ?><option value="<?= $cls['id'] ?>"><?= esc($cls['name']) ?></option><?php endforeach; ?>
      </select></div>
      <button class="btn-enroll-save"><i class="ri-swap-line"></i> Transfer Student</button>
    </form>
  </div>
</div>

<div class="np-overlay" id="np-discount-overlay">
  <div class="np-modal" style="max-width:400px;">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title"><i class="ri-percent-line"></i> Update Discount</h3>
    <form method="POST" id="np-discount-form" action=""><?= csrf_field() ?>
      <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
      <?php /* V5.6.000 — % or fixed $ discount; the unpaid invoice is updated too. */ ?>
      <p id="np-discount-cls" style="margin:0 0 10px;font-size:14px;color:#475569;"></p>
      <div class="np-dtype" role="radiogroup" aria-label="Discount type">
        <label><input type="radio" name="discount_type" value="percent" checked onchange="npDiscType()"><span>% Percent</span></label>
        <label><input type="radio" name="discount_type" value="amount" onchange="npDiscType()"><span>$ Amount</span></label>
      </div>
      <div class="mb"><label id="np-discount-lbl">Discount (%)</label>
        <div class="np-dinput"><span id="np-discount-pre">%</span><input type="number" id="np-discount-val" name="discount" min="0" max="100" step="0.5" value="0" inputmode="decimal" oninput="npDiscPreview()"></div>
      </div>
      <div class="np-dprev" id="np-discount-prev"></div>
      <label class="np-dapply"><input type="checkbox" name="apply_invoice" value="1" checked>
        <span>Also update the <b>unpaid</b> class-fee invoice.<small>Invoices with a payment, or a payment waiting for approval, are never changed.</small></span></label>
      <button class="btn-enroll-save" id="np-discount-save"><i class="ri-save-line"></i> Save Discount</button>
    </form>
    <style>
      .np-dtype{display:grid;grid-template-columns:1fr 1fr;gap:4px;padding:4px;border-radius:12px;background:#f1f5f9;margin-bottom:12px;}
      .np-dtype label{margin:0;cursor:pointer;}
      .np-dtype input{position:absolute;opacity:0;pointer-events:none;}
      .np-dtype span{display:block;text-align:center;padding:8px 6px;border-radius:9px;font-weight:800;font-size:14.5px;color:#475569;}
      .np-dtype input:checked + span{background:#fff;color:#0f172a;box-shadow:0 1px 3px rgba(15,23,42,.12);}
      .np-dtype input:focus-visible + span{outline:2px solid #0ea5e9;}
      .np-dinput{display:flex;align-items:center;border:1px solid #d1d5db;border-radius:10px;overflow:hidden;background:#fff;}
      .np-dinput span{padding:0 12px;font-weight:800;color:#64748b;background:#f8fafc;align-self:stretch;display:flex;align-items:center;border-right:1px solid #e5e7eb;}
      .np-dinput input{border:0 !important;box-shadow:none !important;flex:1;min-width:0;}
      .np-dprev{margin:4px 0 12px;padding:9px 11px;border-radius:10px;background:#f8fafc;border:1px solid #eef0f3;font-size:14px;color:#334155;}
      .np-dapply{display:flex;gap:8px;align-items:flex-start;font-size:14px;color:#334155;margin:0 0 14px;cursor:pointer;}
      .np-dapply input{margin-top:3px;}
      .np-dapply small{display:block;color:#64748b;font-size:12.5px;margin-top:2px;}
    </style>
  </div>
</div>

<div class="np-overlay" id="np-delete-inv-overlay">
  <div class="np-modal" style="max-width:400px;">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title" style="color:#b91c1c;"><i class="ri-delete-bin-line" style="color:#b91c1c;"></i> Delete Pending Invoice</h3>
    <p style="font-size:15px;color:#000;margin:0 0 16px;line-height:1.7;">
      This will permanently remove this pending invoice (<strong id="np-del-bill"></strong>).<br><br>
      Only this invoice will be deleted.<br><br>
      Student, enrollment, class, attendance, school resources, events and all other records will remain unchanged.<br><br>
      This action cannot be undone.
    </p>
    <form method="POST" id="np-delete-inv-form" action=""><?= csrf_field() ?>
      <div style="display:flex;gap:10px;">
        <button type="button" onclick="this.closest('.np-overlay').classList.remove('open')" style="flex:1;padding:11px;background:#f3f4f6;color:#374151;border:none;border-radius:11px;font-size:16px;font-weight:800;cursor:pointer;">Cancel</button>
        <button type="submit" style="flex:1;padding:11px;background:#dc2626;color:#fff;border:none;border-radius:11px;font-size:16px;font-weight:800;cursor:pointer;"><i class="ri-delete-bin-line"></i> Delete Invoice</button>
      </div>
    </form>
  </div>
</div>

<!-- Register Event -->
<div class="np-overlay" id="m-event">
  <div class="np-modal" style="max-width:420px;">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title"><i class="ri-calendar-event-line"></i> Register for Event</h3>
    <?php if(empty($registerableEvents)): ?>
      <p style="font-size:15px;color:#000;">No open events to register for right now.</p>
    <?php else: ?>
    <form method="POST" id="m-event-form" action=""><?= csrf_field() ?>
      <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
      <div class="mb"><label>Event *</label>
        <select id="m-event-select" required onchange="document.getElementById('m-event-form').action='<?= base_url('admin/school-events/performers/add/') ?>'+this.value;">
          <option value="">— Select event —</option>
          <?php foreach($registerableEvents as $ev): ?>
            <option value="<?= $ev['id'] ?>"><?= esc($ev['name']) ?> (<?= esc(ucfirst($ev['type'])) ?><?= !empty($ev['event_date']) ? ' · '.date('d M', strtotime($ev['event_date'])) : '' ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb"><label>Performance / Role</label><input type="text" name="performance" placeholder="e.g. Solo, Group item…"></div>
      <button class="btn-enroll-save"><i class="ri-check-line"></i> Register Student</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<!-- Add Attendance Note -->
<div class="np-overlay" id="m-note">
  <div class="np-modal" style="max-width:420px;">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title"><i class="ri-sticky-note-line"></i> Add Attendance Note</h3>
    <form method="POST" action="<?= base_url('admin/students/attendance-note/'.$student['id']) ?>"><?= csrf_field() ?>
      <div class="r2 mb">
        <div><label>Class *</label><select name="class_id" required><option value="">— Choose class —</option>
          <?php foreach($allClasses as $cls): ?><option value="<?= $cls['id'] ?>"><?= esc($cls['name']) ?></option><?php endforeach; ?>
        </select></div>
        <div><label>Date</label><input type="date" name="date" value="<?= date('Y-m-d') ?>"></div>
      </div>
      <div class="mb"><label>Status</label><select name="status">
        <option value="present">Present</option><option value="absent">Absent</option><option value="late">Late</option><option value="excused">Excused</option>
      </select></div>
      <div class="mb"><label>Note *</label><textarea name="note" rows="3" placeholder="e.g. Informed absence for family function…" required></textarea></div>
      <button class="btn-enroll-save"><i class="ri-check-line"></i> Save Note</button>
    </form>
  </div>
</div>

<!-- Send Reminder -->
<div class="np-overlay" id="m-remind">
  <div class="np-modal" style="max-width:400px;">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title"><i class="ri-mail-send-line"></i> Send Payment Reminder</h3>
    <p style="font-size:15px;color:#000;margin:0 0 16px;">Notify <strong><?= esc($name) ?></strong><?= !empty($student['parent_email']) ? ' and the parent' : '' ?> about the outstanding balance of <strong style="color:#ef4444;"><?= $money($financials['due']) ?></strong>.</p>
    <form method="POST" action="<?= base_url('admin/students/remind/'.$student['id']) ?>"><?= csrf_field() ?>
      <button class="btn-enroll-save" <?= $financials['due']>0 ? '' : 'disabled style="opacity:.5;"' ?>><i class="ri-mail-send-line"></i> Send Reminder</button>
    </form>
  </div>
</div>

<!-- Invoice preview (AJAX, no navigation) -->
<div class="np-overlay" id="m-invoice">
  <div class="np-modal" style="max-width:880px;padding:0;">
    <div class="inv-modal-hd">
      <h3 id="m-invoice-title">Invoice</h3>
      <div class="inv-modal-acts">
        <button class="ib2" onclick="invPrint()"><i class="ri-printer-line"></i> Print</button>
        <button class="ib2" onclick="invPrint()"><i class="ri-download-2-line"></i> Download PDF</button>
        <button class="ib2 close" title="Close" onclick="this.closest('.np-overlay').classList.remove('open')"><i class="ri-close-line"></i></button>
      </div>
    </div>
    <div id="m-invoice-body" style="padding:20px;background:#f5f6f8;max-height:74vh;overflow:auto;">
      <div style="text-align:center;padding:50px;color:#9099b0;">Loading…</div>
    </div>
  </div>
</div>

<!-- Record payment (AJAX, no navigation) -->
<div class="np-overlay" id="m-record">
  <div class="np-modal" style="max-width:440px;">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title"><i class="ri-bank-card-line" style="color:#059669;"></i> Record Payment</h3>
    <p id="m-record-sub" style="font-size:14.5px;color:#000;margin:0 0 14px;"></p>
    <form id="m-record-form" onsubmit="return invRecordSubmit(event)"><?= csrf_field() ?>
      <input type="hidden" name="order_id" id="rec-order">
      <div class="mb"><label>Amount ($) <span style="color:#ef4444;">*</span></label><input type="number" name="amount" id="rec-amount" step="0.01" min="0.01" required></div>
      <div class="r2 mb">
        <div><label>Method <span style="color:#ef4444;">*</span></label><select name="method" required>
          <?php foreach($payMethods as $k=>$lbl): ?><option value="<?= esc($k,'attr') ?>"><?= esc(preg_replace('/\s*\(test mode\)/i','',$lbl)) ?></option><?php endforeach; ?>
        </select></div>
        <div><label>Reference</label><input type="text" name="transaction_ref" placeholder="Cheque / txn id"></div>
      </div>
      <div class="mb"><label>Notes</label><textarea name="notes" rows="2" placeholder="Optional…"></textarea></div>
      <button class="btn-enroll-save" id="rec-submit"><i class="ri-check-line"></i> Record Payment</button>
      <div id="rec-msg" style="display:none;margin-top:10px;font-size:14.5px;font-weight:600;"></div>
    </form>
  </div>
</div>

<!-- Issue / Sell product -->
<div class="np-overlay" id="m-prodissue">
  <div class="np-modal" style="max-width:460px;">
    <button class="np-x" onclick="this.closest('.np-overlay').classList.remove('open')">&times;</button>
    <h3 class="np-modal-title"><i class="ri-hand-coin-line"></i> Issue / Sell School Resource</h3>
    <form id="prodissue-form" onsubmit="return prodIssueSubmit(event)"><?= csrf_field() ?>
      <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
      <div class="mb"><label>School Resource *</label>
        <select name="product_id" id="pi-prod" required onchange="piKind()">
          <option value="">— Select school resource —</option>
          <?php foreach(($sellable ?? []) as $sp): ?>
            <option value="<?= $sp['id'] ?>" data-kind="<?= esc($sp['kind'],'attr') ?>" data-price="<?= (float)$sp['price'] ?>" data-rfee="<?= (float)$sp['rental_fee'] ?>" data-dep="<?= (float)$sp['security_deposit'] ?>"><?= esc($sp['name']) ?> (<?= $sp['kind']==='both'?'Sell or Rent':ucfirst($sp['kind']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb" id="pi-mode" style="display:none;">
        <label>Issue as</label>
        <div style="display:inline-flex;gap:4px;background:#f3f4f6;border-radius:10px;padding:3px;">
          <label class="pimode" style="padding:7px 16px;border-radius:8px;font-size:14.5px;font-weight:700;cursor:pointer;"><input type="radio" name="issue_as" value="purchase" checked onchange="piKind()" style="display:none;"> Sell</label>
          <label class="pimode" style="padding:7px 16px;border-radius:8px;font-size:14.5px;font-weight:700;cursor:pointer;"><input type="radio" name="issue_as" value="rental" onchange="piKind()" style="display:none;"> Rent</label>
        </div>
      </div>
      <div class="r2 mb"><div><label>Quantity</label><input type="number" name="quantity" value="1" min="1"></div><div><label>Issue Date</label><input type="date" name="issue_date" value="<?= date('Y-m-d') ?>"></div></div>
      <div id="pi-rental" style="display:none;">
        <div class="r2 mb"><div><label>Expected Return</label><input type="date" name="expected_return_date" value="<?= date('Y-m-d',strtotime('+14 days')) ?>"></div><div><label>Rental Fee ($)</label><input type="number" name="rental_fee" id="pi-rfee" step="0.01"></div></div>
        <div class="mb"><label>Security Deposit ($)</label><input type="number" name="security_deposit" id="pi-dep" step="0.01"></div>
      </div>
      <div id="pi-purchase" style="display:none;"><div class="mb"><label>Price ($)</label><input type="number" name="price" id="pi-price" step="0.01"></div></div>
      <button class="btn-enroll-save"><i class="ri-check-line"></i> Issue School Resource</button>
      <div id="pi-msg" style="display:none;margin-top:9px;font-size:14.5px;font-weight:600;"></div>
    </form>
  </div>
</div>

<div id="sv-toast" style="position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(20px);background:#065f46;color:#fff;padding:12px 20px;border-radius:12px;font-size:15px;font-weight:700;z-index:10001;opacity:0;transition:.25s;box-shadow:0 12px 34px rgba(0,0,0,.3);pointer-events:none;"></div>

<script>
function openTransfer(id, name){ document.getElementById('np-transfer-label').textContent='Moving from: '+name;
  document.getElementById('np-transfer-form').action='<?= base_url('admin/enrollments/transfer/') ?>'+id;
  document.getElementById('np-transfer-overlay').classList.add('open'); }
/* V5.6.000 — % or fixed $ discount, with a live "student pays" preview. */
let npDiscFee = 0;
function openDiscount(id, cur, type, fee, cls){
  npDiscFee = parseFloat(fee) || 0;
  const f = document.getElementById('np-discount-form');
  f.querySelector('input[name="discount_type"][value="' + (type === 'amount' ? 'amount' : 'percent') + '"]').checked = true;
  document.getElementById('np-discount-val').value = +cur || 0;
  document.getElementById('np-discount-cls').textContent = cls ? (cls + ' · class fee $' + npDiscFee.toFixed(2)) : '';
  f.querySelector('input[name="apply_invoice"]').checked = true;
  f.action = '<?= base_url('admin/enrollments/update-discount/') ?>' + id;
  npDiscType(true);
  document.getElementById('np-discount-overlay').classList.add('open'); }
function npDiscType(keep){
  const amt = document.querySelector('#np-discount-form input[name="discount_type"]:checked').value === 'amount';
  const v = document.getElementById('np-discount-val');
  document.getElementById('np-discount-lbl').textContent = amt ? 'Discount amount ($)' : 'Discount (%)';
  document.getElementById('np-discount-pre').textContent = amt ? '$' : '%';
  v.max = amt ? (npDiscFee > 0 ? npDiscFee : '') : 100;
  v.step = amt ? '0.01' : '0.5';
  if (keep !== true) v.value = 0;
  npDiscPreview(); }
function npDiscPreview(){
  const amt = document.querySelector('#np-discount-form input[name="discount_type"]:checked').value === 'amount';
  const d = parseFloat(document.getElementById('np-discount-val').value), el = document.getElementById('np-discount-prev');
  const btn = document.getElementById('np-discount-save'), money = x => '$' + x.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  const bad = isNaN(d) || d < 0 || (!amt && d > 100) || (amt && npDiscFee > 0 && d > npDiscFee);
  btn.disabled = bad;
  if (bad) { el.innerHTML = '<span style="color:#b91c1c;">' + (amt ? 'Enter an amount from $0 to ' + money(npDiscFee) + '.' : 'Enter a number from 0 to 100.') + '</span>'; return; }
  if (!(npDiscFee > 0)) { el.textContent = 'This class has no fee set.'; return; }
  const net = Math.round((amt ? Math.max(0, npDiscFee - d) : npDiscFee * (1 - d / 100)) * 100) / 100;
  el.innerHTML = 'Class fee <b>' + money(npDiscFee) + '</b>' + (d > 0 ? ' − <b>' + money(Math.round((npDiscFee - net) * 100) / 100) + '</b>' : '') + ' → student pays <b style="color:#047857;">' + money(net) + '</b>'; }
document.querySelectorAll('.np-overlay').forEach(o=>o.addEventListener('click',e=>{ if(e.target===o) o.classList.remove('open'); }));
document.addEventListener('keydown',e=>{ if(e.key==='Escape') document.querySelectorAll('.np-overlay.open').forEach(o=>o.classList.remove('open')); });

// ── Invoice & payment actions — all stay on this page ──
const SV_STUDENT = <?= (int) $student['id'] ?>;
const SV_INV = '<?= base_url('admin/invoices') ?>';
let svInvHtml = '';

function svToast(msg, ok = true){
  const t = document.getElementById('sv-toast'); t.textContent = msg; t.style.background = ok ? '#065f46' : '#991b1b';
  t.style.opacity = '1'; t.style.transform = 'translateX(-50%) translateY(0)';
  clearTimeout(window._svtt); window._svtt = setTimeout(() => { t.style.opacity = '0'; t.style.transform = 'translateX(-50%) translateY(20px)'; }, 2800);
}
function svClose(id){ document.getElementById(id).classList.remove('open'); }

// ── Invoice row overflow menu — pure UI trigger, calls invView/invDownload/invRecord/invRemind/invDelete ──
let _openInvMenu = null;
function toggleInvMenu(e, id){
  if (e && e.stopPropagation) e.stopPropagation();
  const btn  = (e && e.currentTarget) ? e.currentTarget : (e && e.target ? e.target.closest('.inv-menu-btn') : null);
  const menu = document.getElementById('invmenu-' + id);
  if (!menu || !btn) return;
  if (_openInvMenu && _openInvMenu !== menu) { closeInvMenu(); }
  if (menu.classList.contains('open')) { closeInvMenu(); return; }

  if (menu.parentNode !== document.body) {
    document.body.appendChild(menu);
  }

  const r = btn.getBoundingClientRect();
  menu.style.position = 'fixed';
  menu.style.zIndex   = '999999';
  menu.style.display  = 'block';
  menu.classList.add('open');

  const mw = menu.offsetWidth || 190;
  let left = r.right - mw;
  if (left < 8) left = 8;
  let top = r.bottom + 6;
  if (top + menu.offsetHeight > window.innerHeight - 8) top = r.top - menu.offsetHeight - 6;
  menu.style.left = left + 'px';
  menu.style.top  = top + 'px';

  btn.classList.add('open');
  menu._btn = btn;
  _openInvMenu = menu;
}
function closeInvMenu(){
  if (!_openInvMenu) return;
  _openInvMenu.classList.remove('open');
  _openInvMenu.style.display = 'none';
  if (_openInvMenu._btn) _openInvMenu._btn.classList.remove('open');
  _openInvMenu = null;
}
document.addEventListener('click', function(e){
  if (_openInvMenu && !e.target.closest('.inv-menu') && !e.target.closest('.inv-menu-btn')) closeInvMenu();
});
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeInvMenu(); });
window.addEventListener('resize', closeInvMenu);

async function invView(id){
  const body = document.getElementById('m-invoice-body');
  document.getElementById('m-invoice-title').textContent = 'Invoice';
  body.innerHTML = '<div style="text-align:center;padding:50px;color:#9099b0;">Loading…</div>';
  document.getElementById('m-invoice').classList.add('open');
  try {
    const r = await fetch(SV_INV + '/preview/' + id, {headers:{'X-Requested-With':'XMLHttpRequest'}});
    svInvHtml = await r.text(); body.innerHTML = svInvHtml;
    const num = body.querySelector('.inv-num'); if (num) document.getElementById('m-invoice-title').textContent = num.textContent.trim();
  } catch (e) { body.innerHTML = '<div style="padding:40px;color:#b91c1c;text-align:center;font-weight:600;">Failed to load invoice.</div>'; }
}
// V3.0.001 — Invoice Timeline in the existing invoice modal. Read-only fetch;
// svInvHtml is deliberately NOT set, so Print still prints the invoice itself.
async function invTimeline(id, bill){
  const body = document.getElementById('m-invoice-body');
  document.getElementById('m-invoice-title').textContent = 'Timeline · ' + bill;
  body.innerHTML = '<div style="text-align:center;padding:50px;color:#9099b0;">Loading…</div>';
  document.getElementById('m-invoice').classList.add('open');
  try {
    const r = await fetch(SV_INV + '/timeline/' + id, {headers:{'X-Requested-With':'XMLHttpRequest'}});
    body.innerHTML = await r.text();
  } catch (e) { body.innerHTML = '<div style="padding:40px;color:#b91c1c;text-align:center;font-weight:600;">Failed to load timeline.</div>'; }
}
function printHtml(html){
  const f = document.createElement('iframe');
  f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
  document.body.appendChild(f);
  try {
    const doc = f.contentWindow.document;
    doc.open();
    doc.write(html);
    doc.close();
  } catch (_) {}
  const go = () => { try { f.contentWindow.focus(); f.contentWindow.print(); } catch(_) {} setTimeout(() => f.remove(), 1000); };
  setTimeout(go, 500);
}
function invPrint(){ if (svInvHtml) printHtml(svInvHtml); }
async function invDownload(id){
  try { const r = await fetch(SV_INV + '/preview/' + id, {headers:{'X-Requested-With':'XMLHttpRequest'}}); printHtml(await r.text()); }
  catch (e) { svToast('Could not load invoice', false); }
}
function invRecord(id, due, bill){
  document.getElementById('rec-order').value = id;
  const a = document.getElementById('rec-amount'); a.value = Number(due).toFixed(2); a.max = due;
  document.getElementById('m-record-sub').textContent = 'Invoice ' + bill + ' · balance due $' + Number(due).toFixed(2);
  document.getElementById('rec-msg').style.display = 'none';
  document.getElementById('m-record').classList.add('open');
}
async function invRecordSubmit(e){
  e.preventDefault(); const f = e.target;
  const amt = parseFloat(f.amount.value) || 0, due = parseFloat(f.amount.max) || Infinity;
  const msg = document.getElementById('rec-msg'), btn = document.getElementById('rec-submit');
  const err = t => { msg.style.display = 'block'; msg.style.color = '#b91c1c'; msg.textContent = t; };
  if (amt <= 0) { err('Enter a valid amount.'); return false; }
  if (amt > due + 0.001) { err('Amount cannot exceed the balance due.'); return false; }
  btn.disabled = true; btn.innerHTML = 'Recording…';
  try {
    await fetch('<?= base_url('admin/payments/store') ?>', {method:'POST', body:new FormData(f), headers:{'X-Requested-With':'XMLHttpRequest'}});
    svToast('Payment recorded.'); setTimeout(() => location.reload(), 900);
  } catch (er) { btn.disabled = false; btn.innerHTML = '<i class="ri-check-line"></i> Record Payment'; err('Could not record. Try again.'); }
  return false;
}
async function invRemind(){
  try { await fetch('<?= base_url('admin/students/remind/') ?>' + SV_STUDENT, {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}});
    svToast('Payment reminder sent.'); } catch (e) { svToast('Could not send reminder', false); }
}
function invDelete(id, bill){
  document.getElementById('np-del-bill').textContent = bill;
  document.getElementById('np-delete-inv-form').action = '<?= base_url('admin/invoices/delete/') ?>' + id;
  document.getElementById('np-delete-inv-overlay').classList.add('open');
}

// ── Products (issue / sell + lifecycle) ──
const PRODB = '<?= base_url('admin/products') ?>';
function piKind(){
  const o = document.getElementById('pi-prod').selectedOptions[0]; const k = o ? o.dataset.kind : '';
  document.getElementById('pi-mode').style.display = k === 'both' ? 'block' : 'none';
  const eff = k === 'both' ? (document.querySelector('#pi-mode input[name=issue_as]:checked')?.value || 'purchase') : k;
  document.getElementById('pi-rental').style.display   = eff === 'rental'   ? 'block' : 'none';
  document.getElementById('pi-purchase').style.display = eff === 'purchase' ? 'block' : 'none';
  if (o){ document.getElementById('pi-rfee').value = o.dataset.rfee || 0; document.getElementById('pi-dep').value = o.dataset.dep || 0; document.getElementById('pi-price').value = o.dataset.price || 0; }
}
async function prodIssueSubmit(e){ e.preventDefault(); const f = e.target;
  const r = await fetch(PRODB + '/issue', {method:'POST', body:new FormData(f), headers:{'X-Requested-With':'XMLHttpRequest'}});
  const d = await r.json();
  if (d.ok){ svToast(d.msg); setTimeout(() => location.reload(), 900); }
  else { const m = document.getElementById('pi-msg'); m.style.display='block'; m.style.color='#b91c1c'; m.textContent = d.msg; }
  return false;
}
async function prodAct(path, confirmMsg){ if (confirmMsg && !confirm(confirmMsg)) return;
  const r = await fetch(PRODB + '/' + path, {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}});
  const d = await r.json(); svToast(d.msg, d.ok); if (d.ok) setTimeout(() => location.reload(), 800);
}
function prodExtend(id){ const dt = prompt('New expected return date (YYYY-MM-DD):', new Date(Date.now()+7*864e5).toISOString().slice(0,10)); if (!dt) return;
  const fd = new FormData(); fd.append('expected_return_date', dt);
  fetch(PRODB + '/extend/' + id, {method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()).then(d=>{ svToast(d.msg, d.ok); if (d.ok) setTimeout(()=>location.reload(),800); });
}
</script>
<?= $this->endSection() ?>
