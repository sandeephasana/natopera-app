<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
/**
 * Bespoke master calendar (server-rendered). Month (primary), Week, Day, Resource.
 * Data from Admin\Calendar::index (grouped $byDate, $kpi, $dayEvents, $daySummary).
 */
$TYPES   = $types;                     // type => [label,color]
$dow     = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
$calBase = $calBase ?? 'admin/calendar';   // role-specific base URL (admin/teacher/student)

// URL builder that preserves view/date/location/semester/types unless overridden
$semId = $semId ?? null;
$mk = function (array $over = []) use ($view, $anchor, $locId, $semId, $active, $calBase) {
    $tps = $over['types'] ?? $active;
    unset($over['types']);
    $p = array_merge(['view' => $view, 'date' => $anchor, 'location_id' => $locId, 'semester_id' => $semId], $over);
    $q = [];
    foreach ($p as $k => $v) { if ($v !== null && $v !== '') $q[] = $k . '=' . urlencode((string) $v); }
    foreach ($tps as $t) { $q[] = 'types[]=' . urlencode($t); }
    return base_url($calBase) . '?' . implode('&', $q);
};

if ($view === 'month') {
    $prev = date('Y-m-d', strtotime($anchor . ' -1 month')); $next = date('Y-m-d', strtotime($anchor . ' +1 month'));
    $period = date('F Y', strtotime($anchor));
} elseif ($view === 'day') {
    $prev = date('Y-m-d', strtotime($anchor . ' -1 day')); $next = date('Y-m-d', strtotime($anchor . ' +1 day'));
    $period = date('l, M j, Y', strtotime($anchor));
} else {
    $prev = date('Y-m-d', strtotime($anchor . ' -7 days')); $next = date('Y-m-d', strtotime($anchor . ' +7 days'));
    $period = date('M j', strtotime($weekStart)) . ' – ' . date('M j, Y', strtotime($weekStart . ' +6 days'));
}
$today = date('Y-m-d');
$groupCounts = function (array $evs) { $c = []; foreach ($evs as $e) { $c[$e['type']] = ($c[$e['type']] ?? 0) + 1; } arsort($c); return $c; };

// Interactive bookings: clickable chips open the booking drawer.
// Rental affiliates manage their own bookings; the school manages all rental bookings.
// 'affiliate' (non-rental) added so its own Class events get the new Class drawer too.
$interactive = in_array(($mode ?? ''), ['rental_affiliate', 'school', 'affiliate'], true);
$clickCls = function ($e) use ($interactive) {
    if (!$interactive) return '';
    // Class events get their own drawer/click-hook (cls-click), separate from
    // the rental booking drawer (ev-click) — different endpoints, same visual treatment.
    if (($e['type'] ?? '') === 'class' && !empty($e['ref'])) {
        return ' cls-click' . (!empty($e['session']) ? ' sess-' . $e['session'] : '');
    }
    if (empty($e['ref']) && empty($e['slot'])) return '';
    return ' ev-click' . (!empty($e['session']) ? ' sess-' . $e['session'] : '');
};
$dataAttr = function ($e) use ($interactive) {
    if (!$interactive) return '';
    if (($e['type'] ?? '') === 'class' && !empty($e['ref'])) {
        return ' data-clsref="' . (int) $e['ref'] . '"'
            . (!empty($e['occ']) ? ' data-occ="' . esc($e['occ'], 'attr') . '"' : '')
            . (!empty($e['session']) ? ' data-session="' . esc($e['session'], 'attr') . '"' : '');
    }
    if (!empty($e['ref'])) {
        return ' data-ref="' . (int) $e['ref'] . '"'
            . (!empty($e['occ']) ? ' data-occ="' . esc($e['occ'], 'attr') . '"' : '')
            . (!empty($e['session']) ? ' data-session="' . esc($e['session'], 'attr') . '"' : '');
    }
    if (!empty($e['slot'])) return ' data-slot="1" data-date="' . esc($e['date'], 'attr') . '" data-start="' . esc($e['start'], 'attr') . '" data-end="' . esc($e['end'], 'attr') . '"';
    return '';
};
?>
<style>
.cal{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:20px 22px 50px;background:var(--bg-primary);min-height:100vh;color:var(--text-primary);}
.cal a{text-decoration:none;}
.cal-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;margin-bottom:18px;}
@media(max-width:1100px){.cal-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}}
.kc{min-width:0;} .kc>span:last-child{min-width:0;} .kc-l{white-space:normal;line-height:1.15;overflow-wrap:anywhere;font-size:12.5px;letter-spacing:.3px;}
@media(max-width:560px){.cal-kpis{grid-template-columns:repeat(2,1fr);}}
.kc{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:14px 16px;display:flex;align-items:center;gap:12px;box-shadow:var(--shadow-card);transition:transform .15s,box-shadow .15s;color:var(--text-primary);}
.kc:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(17, 24, 39,.1);}
.kc.off{opacity:.45;}
.kc-ic{width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:15px;flex:0 0 auto;}
.kc-v{font-size:24px;font-weight:900;color:var(--text-primary);line-height:1;}
.kc-l{font-size:12.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;margin-top:3px;display:block;}
.cal-bar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;}
.cal-title{font-size:24px;font-weight:900;color:var(--text-primary);margin:0;}
.seg{display:inline-flex;background:var(--border-2);border-radius:11px;padding:3px;}
.seg a{padding:7px 16px;border-radius:9px;font-size:15px;font-weight:700;color:var(--text-secondary);}
.seg a.on{background:var(--accent);color:#fff;box-shadow:var(--shadow-btn);}
.navbtn{width:34px;height:34px;border-radius:9px;border:1px solid var(--border-color);background:var(--bg-card);color:var(--text-body);display:inline-flex;align-items:center;justify-content:center;font-size:19px;}
.navbtn:hover{border-color:var(--accent);color:var(--accent);}
.todaybtn{padding:8px 16px;border-radius:10px;border:1px solid var(--border-color);background:var(--bg-card);font-size:15px;font-weight:700;color:var(--text-body);}
.period{font-size:19px;font-weight:800;color:var(--text-primary);}
.sel{padding:8px 12px;border:1px solid var(--border-field);border-radius:10px;font-size:15px;font-weight:600;color:var(--text-primary);background:var(--bg-field);font-family:inherit;}
.cal-grid{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:16px;align-items:start;}
@media(max-width:1080px){.cal-grid{grid-template-columns:minmax(0,1fr);}}
.panel{background:var(--bg-card);border:1px solid var(--border-color);border-radius:18px;box-shadow:var(--shadow-card);overflow:hidden;min-width:0;color:var(--text-primary);}
.mhead,.mrow{display:grid;grid-template-columns:repeat(7,1fr);}
.mhead{border-bottom:1px solid var(--border-2);}
.mhead div{padding:12px 10px;font-size:13.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;}
.mcell{min-height:118px;border-right:1px solid var(--border-subtle);border-bottom:1px solid var(--border-subtle);padding:8px 9px;position:relative;}
.mcell:nth-child(7n){border-right:none;}
.mcell.out{background:var(--bg-card-2);}
.mcell .dn{font-size:15px;font-weight:800;color:var(--text-body);width:26px;height:26px;display:flex;align-items:center;justify-content:center;border-radius:50%;}
.mcell.today .dn{background:var(--accent);color:#fff;}
.mcell.sel{box-shadow:inset 0 0 0 2px var(--accent);border-radius:10px;}
.mcell a.cellhit{position:absolute;inset:0;z-index:1;}
.cnt{display:flex;align-items:center;gap:6px;font-size:13.5px;font-weight:700;color:var(--text-body);margin-top:4px;position:relative;z-index:2;pointer-events:none;}
.cnt .dot{width:8px;height:8px;border-radius:50%;flex:0 0 auto;}
.more{font-size:13px;font-weight:700;color:var(--text-secondary);margin-top:3px;position:relative;z-index:2;pointer-events:none;}
.mdots{display:none;}/* desktop: text counts; mobile: dots */
.md{width:6px;height:6px;border-radius:50%;flex:0 0 auto;}
.md-x{background:var(--text-faint);}
.dp-hd{padding:16px 18px;border-bottom:1px solid var(--border-2);display:flex;align-items:center;justify-content:space-between;}
.dp-hd h3{font-size:18px;font-weight:900;color:var(--text-primary);margin:0;}
.dp-body{padding:12px 16px 18px;max-height:640px;overflow:auto;}
.grp-hd{margin:14px 0 6px;}
.grp-hd:first-child{margin-top:2px;}
.grp-hd .gt{font-size:15px;font-weight:800;}
.ev{display:flex;gap:10px;padding:9px 10px;border-radius:11px;border:1px solid var(--border-2);margin-bottom:7px;}
.ev:hover{background:var(--bg-hover);}
.ev .bar{width:3px;border-radius:3px;flex:0 0 auto;}
.ev .et{font-size:15px;font-weight:700;color:var(--text-primary);line-height:1.25;}
.ev .em{font-size:13.5px;color:var(--text-secondary);font-weight:600;margin-top:2px;}
.ev .etime{font-size:13.5px;font-weight:700;color:var(--text-secondary);white-space:nowrap;text-align:right;}
.daysum{background:var(--bg-card-2);border:1px solid var(--border-subtle);border-radius:14px;padding:14px;margin-top:14px;display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center;}
.daysum .v{font-size:19px;font-weight:900;color:var(--text-primary);}
.daysum .l{font-size:11.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-top:2px;}
.empty{text-align:center;color:var(--text-faint);padding:34px 10px;font-size:15px;font-weight:600;}
.rwrap{overflow-x:auto;min-width:0;-webkit-overflow-scrolling:touch;}
.rgrid{display:grid;min-width:780px;}
.rgrid .rc{border-right:1px solid var(--border-subtle);border-bottom:1px solid var(--border-subtle);padding:8px;min-height:96px;}
.rgrid .rhdr{font-size:13.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;padding:11px 8px;border-bottom:1px solid var(--border-2);}
.rgrid .rname{font-size:14.5px;font-weight:800;color:var(--text-primary);padding:11px 10px;border-right:1px solid var(--border-2);border-bottom:1px solid var(--border-subtle);}
.rchip{border-radius:8px;padding:5px 7px;margin-bottom:5px;font-size:13px;font-weight:700;line-height:1.3;}
.legend{display:flex;gap:16px;flex-wrap:wrap;justify-content:center;margin-top:18px;padding-top:14px;border-top:1px solid var(--border-color);}
.legend span{display:inline-flex;align-items:center;gap:7px;font-size:14px;font-weight:700;color:var(--text-secondary);}
.legend .dot{width:10px;height:10px;border-radius:50%;}
/* ── mobile ── */
@media(max-width:640px){
  .cal{padding:20px 0px;}
  .cal-kpis{gap:10px;margin-bottom:14px;}
  .kc{padding:12px 11px;gap:9px;border-radius:14px;}
  .kc-ic{width:34px;height:34px;}
  .kc-v{font-size:21px;} .kc-l{font-size:11.5px;letter-spacing:.3px;}
  .cal-title{font-size:21px;}
  .cal-bar{gap:9px;margin-bottom:14px;}
  .period{font-size:17px;}
  .seg{width:100%;justify-content:space-between;}
  .seg a{flex:1;text-align:center;padding:7px 4px;font-size:14.5px;}
  .cal-bar form{margin-left:0!important;width:100%;}
  .cal-bar .sel{width:100%;}
  .dp-body{max-height:none;}
  /* compact month: day number + colour dots (tap a day → details show in the panel below) */
  .mhead div{padding:8px 2px;font-size:12px;text-align:center;letter-spacing:0;}
  .mcell{min-height:54px;padding:5px 2px 6px;display:flex;flex-direction:column;align-items:center;}
  .mcell .dn{width:24px;height:24px;font-size:14.5px;}
  .cnt,.more{display:none;}
  .mdots{display:flex;justify-content:center;flex-wrap:wrap;gap:3px;margin-top:4px;max-width:100%;}
}
/* @media(max-width:380px){.cal-kpis{grid-template-columns:1fr;}} */
.fab{position:fixed;right:26px;bottom:26px;width:54px;height:54px;border-radius:50%;background:var(--accent-grad);color:#fff;display:flex;align-items:center;justify-content:center;font-size:28px;box-shadow:0 10px 26px rgba(17,17,17,.45);z-index:50;}
/* ── workspace panels (school mode right-rail) ── */
.ws-panel{margin-top:12px;border-radius:13px;overflow:hidden;border:1px solid var(--border-2);background:var(--bg-card);}
.ws-hd{padding:10px 14px;background:var(--bg-card-2);border-bottom:1px solid var(--border-2);display:flex;align-items:center;gap:8px;}
.ws-ic{width:26px;height:26px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;flex:0 0 auto;}
.ws-title{font-size:14px;font-weight:800;color:var(--text-primary);flex:1;}
.ws-link{font-size:13px;font-weight:700;color:#0369a1;}
.ws-row{display:flex;align-items:center;justify-content:space-between;padding:7px 14px;border-bottom:1px solid var(--border-subtle);font-size:14.5px;gap:8px;}
.ws-row:last-child{border-bottom:none;}
.ws-lbl{color:var(--text-body);font-weight:600;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.ws-val{color:var(--text-secondary);font-weight:700;flex:0 0 auto;font-size:14px;}
.ws-empty{text-align:center;color:var(--text-faint);padding:14px 10px;font-size:14px;font-weight:600;}
.ws-att{display:grid;grid-template-columns:repeat(4,1fr);text-align:center;padding:11px 8px;}
.ws-att .v{font-size:17px;font-weight:900;}.ws-att .l{font-size:11.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;margin-top:2px;}
.ws-action{display:flex;align-items:center;justify-content:center;gap:6px;padding:9px 14px;font-size:14px;font-weight:800;border-top:1px solid var(--border-subtle);text-decoration:none;}
@media(max-width:640px){
  .ws-panel{margin-top:10px;border-radius:11px;}
  .ws-hd{padding:9px 12px;}
  .ws-row{padding:6px 12px;font-size:14px;}
  .ws-att{padding:9px 6px;}
  .ws-att .v{font-size:15px;}
}
/* ── interactive booking drawer (rental affiliate) ── */
.ev-click{cursor:pointer;transition:.12s;}.ev-click:hover{filter:brightness(.97);box-shadow:0 2px 8px rgba(17, 17, 17,.10);}
.cls-click{cursor:pointer;transition:.12s;}.cls-click:hover{filter:brightness(.97);box-shadow:0 2px 8px rgba(17, 17, 17,.10);}
.sess-missed{opacity:.5;text-decoration:line-through;}
.sess-rescheduled{opacity:.72;}
.sess-makeup{box-shadow:inset 0 0 0 1.5px #16a34a;}
.cal-scrim{position:fixed;inset:0;background:rgba(17, 17, 17,.38);backdrop-filter:blur(2px);opacity:0;visibility:hidden;transition:.2s;z-index:1090;}
.cal-scrim.open{opacity:1;visibility:visible;}
.bk-drawer{position:fixed;top:0;right:0;height:100vh;width:430px;max-width:94vw;background:var(--bg-card);box-shadow:var(--shadow-modal);transform:translateX(100%);transition:transform .26s cubic-bezier(.4,0,.2,1);z-index:1091;display:flex;flex-direction:column;color:var(--text-primary);}
.bk-drawer.open{transform:none;}
.bk-hd{display:flex;align-items:center;gap:12px;padding:16px 18px;border-bottom:1px solid var(--border-2);}
.bk-hd .bk-ic{width:40px;height:40px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:22px;color:#fff;flex:0 0 auto;}
.bk-hd h3{margin:0;font-size:17.5px;font-weight:800;flex:1 1 auto;min-width:0;line-height:1.3;}
.bk-x{border:none;background:var(--bg-card-2);width:34px;height:34px;border-radius:9px;cursor:pointer;font-size:20px;color:var(--text-secondary);flex:0 0 auto;}
.bk-body{flex:1 1 auto;overflow:auto;padding:16px 18px;}
.bk-row{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px dashed var(--border-color);font-size:15.5px;}
.bk-row .k{color:var(--text-secondary);font-weight:600;}.bk-row .v{font-weight:700;text-align:right;}
.bk-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:13.5px;font-weight:800;}
.bk-card{background:var(--bg-card-2);border:1px solid var(--border-2);border-radius:12px;padding:13px 14px;margin:14px 0;}
.bk-card h4{margin:0 0 8px;font-size:13.5px;letter-spacing:.4px;text-transform:uppercase;color:#0369a1;font-weight:800;}
.bk-actions{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:8px;}
.bk-btn{border:1px solid var(--border-color);background:var(--bg-card);border-radius:10px;padding:10px;font-weight:700;font-size:15px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;color:var(--text-body);transition:.15s;}
.bk-btn:hover{border-color:var(--accent);color:var(--accent);background:var(--bg-hover);}
.bk-btn.full{grid-column:1/-1;}
.bk-btn.danger{color:#dc2626;border-color:#f3c9c9;}.bk-btn.danger:hover{background:#fef2f2;border-color:#dc2626;}
.bk-btn.primary{background:var(--accent-grad);color:#fff;border:none;}.bk-btn.primary:hover{color:#fff;}
.bk-form{margin-top:12px;display:none;}.bk-form.show{display:block;}
.bk-form label{display:block;font-size:14px;font-weight:700;color:var(--text-secondary);margin:10px 0 4px;}
.bk-form input,.bk-form select,.bk-form textarea{width:100%;padding:9px 11px;border:1px solid var(--border-field);border-radius:9px;font-size:15.5px;font-family:inherit;box-sizing:border-box;background:var(--bg-field);color:var(--text-primary);}
.bk-form .grid2{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
.bk-msg{padding:10px 12px;border-radius:9px;font-size:15px;font-weight:600;margin-top:10px;display:none;}
.bk-msg.ok{background:#ecfdf5;color:#047857;display:block;}.bk-msg.err{background:#fef2f2;color:var(--text-danger);display:block;}
</style>

<div class="cal">

  <div class="cal-kpis">
    <?php foreach ($TYPES as $t => $cfg):
      $isOn = in_array($t, $active, true);
      $toggle = $isOn ? array_values(array_diff($active, [$t])) : array_merge($active, [$t]);
      if (!$toggle) $toggle = array_keys($TYPES); ?>
      <a class="kc <?= $isOn ? '' : 'off' ?>" href="<?= $mk(['types' => $toggle]) ?>" title="Toggle <?= esc($cfg['label']) ?>">
        <span class="kc-ic" style="background:<?= $cfg['color'] ?>22;color:<?= $cfg['color'] ?>;"><i class="ri-circle-fill"></i></span>
        <span><span class="kc-v"><?= (int) ($kpi[$t] ?? 0) ?></span><span class="kc-l"><?= esc($cfg['label']) ?></span></span>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="cal-bar">
    <h1 class="cal-title"><?= esc($title) ?></h1>
    <div class="seg">
      <?php foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'resource' => 'Resource'] as $v => $lbl): ?>
        <a class="<?= $view === $v ? 'on' : '' ?>" href="<?= $mk(['view' => $v]) ?>"><?= $lbl ?></a>
      <?php endforeach; ?>
    </div>
    <div style="display:flex;align-items:center;gap:8px;">
      <a class="todaybtn" href="<?= $mk(['date' => $today]) ?>">Today</a>
      <a class="navbtn" href="<?= $mk(['date' => $prev]) ?>"><i class="ri-arrow-left-s-line"></i></a>
      <a class="navbtn" href="<?= $mk(['date' => $next]) ?>"><i class="ri-arrow-right-s-line"></i></a>
      <span class="period"><?= esc($period) ?></span>
    </div>
    <?php $semesters = $semesters ?? []; if (!empty($locations) || !empty($semesters)): ?>
    <form method="GET" action="<?= base_url($calBase) ?>" style="margin-left:auto;display:flex;gap:8px;align-items:center;">
      <input type="hidden" name="view" value="<?= esc($view) ?>"><input type="hidden" name="date" value="<?= esc($anchor) ?>">
      <?php foreach ($active as $t): ?><input type="hidden" name="types[]" value="<?= esc($t) ?>"><?php endforeach; ?>
      <?php if (!empty($semesters)): ?>
      <select class="sel" name="semester_id" onchange="this.form.submit()">
        <option value="">All Semesters</option>
        <?php foreach ($semesters as $s): ?>
          <option value="<?= $s['id'] ?>" <?= (string) $semId === (string) $s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php endif; ?>
      <?php if (!empty($locations)): ?>
      <select class="sel" name="location_id" onchange="this.form.submit()">
        <option value="">All Locations</option>
        <?php foreach ($locations as $l): ?>
          <option value="<?= $l['id'] ?>" <?= $locId == $l['id'] ? 'selected' : '' ?>><?= esc($l['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php endif; ?>
    </form>
    <?php endif; ?>
  </div>

  <div class="cal-grid">
    <div class="panel">
      <?php if ($view === 'month'): ?>
        <div class="mhead"><?php foreach ($dow as $d): ?><div><?= $d ?></div><?php endforeach; ?></div>
        <?php for ($w = 0; $w < 6; $w++): ?>
          <div class="mrow">
            <?php for ($i = 0; $i < 7; $i++):
              $d = date('Y-m-d', strtotime($gridStart . ' +' . ($w * 7 + $i) . ' days'));
              $isOut = ($d < $monthStart || $d > $monthEnd);
              $evs = $byDate[$d] ?? [];
              $counts = $groupCounts($evs);
              $shown = array_slice($counts, 0, 3, true);
              $rest  = count($counts) - count($shown);
            ?>
              <div class="mcell <?= $isOut ? 'out' : '' ?> <?= $d === $today ? 'today' : '' ?> <?= $d === $selDate ? 'sel' : '' ?>">
                <a class="cellhit" href="<?= $mk(['date' => $d]) ?>"></a>
                <div class="dn"><?= (int) date('j', strtotime($d)) ?></div>
                <?php foreach ($shown as $t => $n): ?>
                  <div class="cnt"><span class="dot" style="background:<?= $TYPES[$t]['color'] ?>;"></span><?= $n ?> <?= esc($TYPES[$t]['label']) ?></div>
                <?php endforeach; ?>
                <?php if ($rest > 0): ?><div class="more">+<?= $rest ?> more</div><?php endif; ?>
                <?php if (!empty($counts)): // mobile-only compact dots ?>
                <div class="mdots">
                  <?php foreach (array_slice($counts, 0, 4, true) as $t => $n): ?><span class="md" style="background:<?= $TYPES[$t]['color'] ?>;"></span><?php endforeach; ?>
                  <?php if (count($counts) > 4): ?><span class="md md-x"></span><?php endif; ?>
                </div>
                <?php endif; ?>
              </div>
            <?php endfor; ?>
          </div>
        <?php endfor; ?>

      <?php elseif ($view === 'resource'):
        $weekDays = []; for ($i = 0; $i < 7; $i++) $weekDays[] = date('Y-m-d', strtotime($weekStart . ' +' . $i . ' days')); ?>
        <div class="rwrap"><div class="rgrid" style="grid-template-columns:150px repeat(7,1fr);">
          <div class="rhdr" style="border-right:1px solid var(--border-2);">Location</div>
          <?php foreach ($weekDays as $d): ?><div class="rhdr"><?= $dow[(int)date('w',strtotime($d))] ?> <?= (int)date('j',strtotime($d)) ?></div><?php endforeach; ?>
          <?php $rows = $locations ?: [['name' => 'All']]; foreach ($rows as $loc): ?>
            <div class="rname"><?= esc($loc['name']) ?></div>
            <?php foreach ($weekDays as $d):
              $cell = ($loc['name'] === 'All') ? ($byDate[$d] ?? []) : array_filter($byDate[$d] ?? [], fn($e)=> ($e['location'] ?? null) === $loc['name']); ?>
              <div class="rc">
                <?php foreach ($cell as $e): $c=$TYPES[$e['type']]['color']; ?>
                  <div class="rchip<?= $clickCls($e) ?>"<?= $dataAttr($e) ?> style="background:<?= $c ?>14;color:<?= $c ?>;border-left:3px solid <?= $c ?>;"><?= $e['start'] ? esc(format_time($e['start'])).' ' : '' ?><?= esc(mb_strimwidth($e['title'],0,26,'…')) ?></div>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </div></div>

      <?php elseif ($view === 'week'): ?>
        <div class="rwrap"><div class="rgrid" style="grid-template-columns:repeat(7,1fr);">
          <?php for ($i=0;$i<7;$i++): $d=date('Y-m-d',strtotime($weekStart.' +'.$i.' days')); ?>
            <div class="rhdr" style="text-align:center;<?= $d===$today?'color:var(--accent);':'' ?>"><?= $dow[$i] ?> <?= (int)date('j',strtotime($d)) ?></div>
          <?php endfor; ?>
          <?php for ($i=0;$i<7;$i++): $d=date('Y-m-d',strtotime($weekStart.' +'.$i.' days')); ?>
            <div class="rc" style="min-height:340px;">
              <?php foreach (($byDate[$d] ?? []) as $e): $c=$TYPES[$e['type']]['color']; ?>
                <div class="rchip<?= $clickCls($e) ?>"<?= $dataAttr($e) ?> style="background:<?= $c ?>14;color:<?= $c ?>;border-left:3px solid <?= $c ?>;">
                  <?php if($e['start']): ?><div style="font-weight:800;"><?= esc(format_time($e['start'])) ?></div><?php endif; ?><?= esc(mb_strimwidth($e['title'],0,30,'…')) ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endfor; ?>
        </div></div>

      <?php else: /* day */ ?>
        <div class="dp-hd"><h3><?= date('l, F j, Y', strtotime($anchor)) ?></h3><span style="font-size:14px;font-weight:700;color:var(--text-secondary);"><?= count($dayEvents) ?> items</span></div>
        <div class="dp-body">
          <?php if (empty($dayEvents)): ?><div class="ds-empty"><i class="ri-calendar-line" style="font-size:32px;display:block;margin-bottom:8px;opacity:.5;"></i>Nothing scheduled this day</div>
          <?php else: foreach ($dayEvents as $e): $c=$TYPES[$e['type']]['color']; ?>
            <div class="ev<?= $clickCls($e) ?>"<?= $dataAttr($e) ?>><div class="bar" style="background:<?= $c ?>;"></div>
              <div style="flex:1;min-width:0;"><div class="et"><?= esc($e['title']) ?></div>
                <div class="em"><?= esc($TYPES[$e['type']]['label']) ?><?= $e['location']?' · '.esc($e['location']):'' ?><?= isset($e['students'])&&$e['students']!==null?' · '.$e['students'].' students':'' ?></div></div>
              <div class="etime"><?= $e['start']?esc(format_time($e['start'])):'All day' ?><?= $e['end']?' – '.esc(format_time($e['end'])):'' ?></div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($view !== 'day'): ?>
    <div class="panel">
      <div class="dp-hd">
        <h3><?= date('l, M j', strtotime($selDate)) ?></h3>
        <span style="font-size:14px;font-weight:700;color:var(--text-secondary);"><?= count($dayEvents) ?> items</span>
      </div>
      <div class="dp-body">
        <?php if (empty($dayEvents)): ?>
          <div class="ds-empty"><i class="ri-calendar-2-line" style="font-size:32px;display:block;margin-bottom:8px;opacity:.5;"></i>Nothing scheduled.<br>Pick another day on the calendar.</div>
        <?php else:
          $byType = []; foreach ($dayEvents as $e) { $byType[$e['type']][] = $e; }
          foreach ($TYPES as $t => $cfg): if (empty($byType[$t])) continue; ?>
            <div class="grp-hd"><span class="gt" style="color:<?= $cfg['color'] ?>;"><?= esc($cfg['label']) ?> (<?= count($byType[$t]) ?>)</span></div>
            <?php foreach ($byType[$t] as $e): ?>
              <div class="ev<?= $clickCls($e) ?>"<?= $dataAttr($e) ?>><div class="bar" style="background:<?= $cfg['color'] ?>;"></div>
                <div style="flex:1;min-width:0;">
                  <div class="et"><?= esc($e['title']) ?></div>
                  <div class="em"><?= $e['location'] ? esc($e['location']) : '—' ?><?= isset($e['students'])&&$e['students']!==null ? ' · '.$e['students'].' students' : '' ?></div>
                </div>
                <div class="etime"><?= $e['start'] ? esc(format_time($e['start'])) : 'All day' ?><?= $e['end'] ? '<br>'.esc(format_time($e['end'])) : '' ?></div>
              </div>
            <?php endforeach; ?>
          <?php endforeach; ?>
          <div class="daysum">
            <div><div class="v"><?= (int) $daySummary['students'] ?></div><div class="l">Students</div></div>
            <div><div class="v"><?= (int) $daySummary['bookings'] ?></div><div class="l">Bookings</div></div>
            <div><div class="v">$<?= number_format($daySummary['revenue'], 0) ?></div><div class="l">Revenue</div></div>
          </div>
        <?php endif; ?>

        <?php /* V3.9.000 — the operational right rail now renders for affiliates
                 too, matching Admin\Calendar which already supplies workspaceData()
                 for mode 'school' AND 'affiliate'. Previously the controller passed
                 the data but this view discarded it, so affiliates saw an empty rail.
                 Every panel below reads tenant-scoped variables only. rental_affiliate
                 is unchanged (it has no workspaceData). */ ?>
        <?php if (in_array(($mode ?? ''), ['school', 'affiliate'], true) && isset($wsTeachers)): ?>

        <!-- ── Today's Classes ─────────────────────────────────── -->
        <div class="ws-panel">
          <div class="ws-hd">
            <span class="ws-ic" style="background:#3b82f620;color:#3b82f6;"><i class="ri-time-line"></i></span>
            <span class="ws-title">Today's Classes</span>
            <a class="ws-link" href="<?= base_url('admin/classes') ?>">All →</a>
          </div>
          <?php if (empty($wsTeachers)): ?>
            <div class="ws-empty">No classes today</div>
          <?php else: foreach ($wsTeachers as $tc): ?>
            <div class="ws-row">
              <span class="ws-lbl">
                <a href="<?= base_url('admin/classes/view/'.(int)$tc['id']) ?>" style="color:var(--text-body);font-weight:700;"><?= esc(format_time($tc['start_time'])) ?> <?= esc(mb_strimwidth($tc['name'], 0, 16, '…')) ?></a>
              </span>
              <span class="ws-val">
                <?php if (!empty($tc['teacher_id'])): ?><a href="<?= base_url('admin/teachers/view/'.(int)$tc['teacher_id']) ?>" style="color:#0369a1;font-weight:700;"><?= esc(explode(' ', $tc['teacher_name'])[0] ?? '—') ?></a><?php else: ?>—<?php endif; ?> · <?= (int)$tc['enrolled'] ?>
              </span>
            </div>
          <?php endforeach; endif; ?>
        </div>

        <!-- ── Attendance — Past 7 Days ───────────────────────── -->
        <?php $wsAttTotal = array_sum($wsAtt); ?>
        <div class="ws-panel">
          <div class="ws-hd">
            <span class="ws-ic" style="background:#10b98120;color:#10b981;"><i class="ri-user-follow-line"></i></span>
            <span class="ws-title">Attendance — Past 7 Days</span>
          </div>
          <?php if ($wsAttTotal === 0): ?>
            <div class="ws-empty">No attendance recorded yet</div>
          <?php else: ?>
          <div class="ws-att">
            <div><div class="v" style="color:#10b981;"><?= $wsAtt['present'] ?></div><div class="l">Present</div></div>
            <div><div class="v" style="color:#ef4444;"><?= $wsAtt['absent'] ?></div><div class="l">Absent</div></div>
            <div><div class="v" style="color:#f59e0b;"><?= $wsAtt['late'] ?></div><div class="l">Late</div></div>
            <div><div class="v"><?= $wsAttTotal ?></div><div class="l">Total</div></div>
          </div>
          <?php endif; ?>
          <a class="ws-action" href="<?= base_url('admin/school-attendance?date='.$today) ?>" style="color:#10b981;">
            <i class="ri-calendar-check-line"></i>Take Attendance Today
          </a>
        </div>

        <!-- ── Pending Fees ─────────────────────────────────────── -->
        <div class="ws-panel">
          <div class="ws-hd">
            <span class="ws-ic" style="background:#ef444420;color:#ef4444;"><i class="ri-bill-line"></i></span>
            <span class="ws-title">Due<?php if (!empty($wsPendingTotal) && $wsPendingTotal > 0): ?>&nbsp;<span style="color:#ef4444;font-weight:900;font-size:13.5px;">$<?= number_format($wsPendingTotal, 0) ?></span><?php endif; ?></span>
            <a class="ws-link" href="<?= base_url('admin/finance') ?>">All →</a>
          </div>
          <?php if (empty($wsFees)): ?>
            <div class="ws-empty"><i class="ri-checkbox-circle-line" style="color:#10b981;"></i> All clear</div>
          <?php else: foreach ($wsFees as $fee): ?>
            <div class="ws-row">
              <span class="ws-lbl">
                <a href="<?= base_url('admin/students/view/'.(int)$fee['student_id'].'#fees') ?>" style="color:var(--text-body);font-weight:600;"><?= esc(mb_strimwidth($fee['student_name'], 0, 18, '…')) ?></a>
              </span>
              <span class="ws-val" style="color:<?= $fee['status'] === 'overdue' ? '#ef4444' : '#f59e0b' ?>;font-weight:800;">$<?= number_format((float)$fee['due_amount'], 0) ?></span>
            </div>
          <?php endforeach; endif; ?>
        </div>

        <!-- ── Upcoming Events ──────────────────────────────────── -->
        <?php if (!empty($wsEvents)):
          $evTypeColors = ['rangapravesham' => '#64748b', 'event' => '#0ea5e9']; ?>
        <div class="ws-panel">
          <div class="ws-hd">
            <span class="ws-ic" style="background:#0ea5e920;color:#0369a1;"><i class="ri-star-smile-line"></i></span>
            <span class="ws-title">Upcoming Events</span>
            <a class="ws-link" href="<?= base_url('admin/school-events') ?>">All →</a>
          </div>
          <?php foreach ($wsEvents as $ev):
            $evDot = $evTypeColors[$ev['type']] ?? '#0ea5e9'; ?>
          <div class="ws-row">
            <span class="ws-lbl">
              <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:<?= $evDot ?>;margin-right:5px;vertical-align:middle;flex:0 0 auto;"></span>
              <a href="<?= base_url('admin/school-events/view/'.(int)$ev['id']) ?>" style="color:var(--text-body);font-weight:600;"><?= esc(mb_strimwidth($ev['name'], 0, 20, '…')) ?></a>
            </span>
            <span class="ws-val"><?= date('M j', strtotime($ev['event_date'])) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- ── Recent Notifications ─────────────────────────────── -->
        <?php if (!empty($wsNotifs)): ?>
        <div class="ws-panel">
          <div class="ws-hd">
            <span class="ws-ic" style="background:#0ea5e920;color:#0ea5e9;"><i class="ri-notification-3-line"></i></span>
            <span class="ws-title">Notifications<?php if (!empty($wsUnreadCount)): ?>&nbsp;<span style="background:#ef4444;color:#fff;border-radius:10px;padding:1px 7px;font-size:12px;font-weight:800;"><?= (int)$wsUnreadCount ?></span><?php endif; ?></span>
            <a class="ws-link" href="<?= base_url('admin/inbox') ?>">All →</a>
          </div>
          <?php foreach ($wsNotifs as $n): ?>
          <div class="ws-row" style="<?= !(int)$n['is_read'] ? 'background:var(--bg-card-2);' : '' ?>">
            <span class="ws-lbl"><?= esc(mb_strimwidth($n['title'], 0, 24, '…')) ?></span>
            <span class="ws-val"><?= !(int)$n['is_read'] ? '<span style="color:#ef4444;font-weight:900;margin-right:2px;">•</span>' : '' ?><?= date('M j', strtotime(substr((string)$n['created_at'], 0, 10))) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php endif; // school + affiliate workspace panels ?>

      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="legend">
    <?php foreach ($TYPES as $cfg): ?>
      <span><span class="dot" style="background:<?= $cfg['color'] ?>;"></span><?= esc($cfg['label']) ?></span>
    <?php endforeach; ?>
  </div>
</div>

<?php if (!empty($canCreate)): ?>
<a class="fab" href="<?= base_url('admin/school-events/create') ?>" title="Create event"><i class="ri-add-line"></i></a>
<?php endif; ?>

<script>
/* Human-facing time text -> 12-hour "1:00 PM". Converts every HH:MM[:SS] token in a
   display string (also "14:00-19:00" ranges). NEVER use it on <input type="time">
   values - those must stay 24-hour HH:MM. */
window.t12all = window.t12all || function (str) {
  return String(str == null ? '' : str)
    .replace(/\b([01]?\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?\b/g, function (_, h, m) {
      h = +h; return ((h % 12) || 12) + ':' + m + ' ' + (h >= 12 ? 'PM' : 'AM');
    })
    .replace(/([AP]M)\s*[\u2013-]\s*(\d)/g, '$1 \u2013 $2');
};
</script>
<?php if (in_array(($mode ?? ''), ['rental_affiliate', 'school'], true)): ?>
<div class="cal-scrim" id="bkScrim" onclick="bkClose()"></div>
<aside class="bk-drawer" id="bkDrawer" aria-hidden="true">
  <div class="bk-hd">
    <span class="bk-ic" style="background:#3b82f6;"><i class="ri-calendar-event-line"></i></span>
    <h3 id="bkTitle">Booking</h3>
    <button class="bk-x" onclick="bkClose()" aria-label="Close"><i class="ri-close-line"></i></button>
  </div>
  <div class="bk-body" id="bkBody"></div>
</aside>
<script>
function getCsrfToken() { const m = document.cookie.match(/csrf_test_name=([^;]+)/); return m ? decodeURIComponent(m[1]) : '<?= csrf_hash() ?>'; }
function csrfHeaders(extra) { return Object.assign({'X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':getCsrfToken()}, extra||{}); }
(function () {
  const BASE = <?= json_encode(rtrim(base_url('admin/calendar'), '/')) ?>;
  const MODE = <?= json_encode($mode ?? '') ?>;
  const LOCS = <?= json_encode(array_values(array_map(fn ($l) => ['id' => (int) $l['id'], 'name' => $l['name']], $locations))) ?>;
  const DAYS = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
  const drawer = document.getElementById('bkDrawer'), scrim = document.getElementById('bkScrim'),
        body = document.getElementById('bkBody'), titleEl = document.getElementById('bkTitle');
  const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));

  function open() { drawer.classList.add('open'); scrim.classList.add('open'); drawer.setAttribute('aria-hidden','false'); }
  window.bkClose = function () { drawer.classList.remove('open'); scrim.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); };
  document.addEventListener('keydown', e => { if (e.key === 'Escape') bkClose(); });

  /* V5.9.624 — "today" is the SCHOOL's date (from the server), not the browser's clock */
  const SCHOOL_TODAY = '<?= date('Y-m-d') ?>';
  const nextDateFor = dow => { const t = new Date(SCHOOL_TODAY + 'T00:00:00Z'); const diff = (dow - t.getUTCDay() + 7) % 7; t.setUTCDate(t.getUTCDate() + diff); return t.toISOString().slice(0,10); };
  function badge(s) { const m = {active:['var(--bg-success)','var(--text-success)'],pending_approval:['var(--bg-warning)','var(--text-warning)'],inactive:['var(--bg-danger)','var(--text-danger)'],paid:['var(--bg-success)','var(--text-success)'],pending:['var(--bg-warning)','var(--text-warning)'],disputed:['var(--bg-danger)','var(--text-danger)']};
    const c = m[s] || ['#eef0f6','#6b7185']; return `<span class="bk-badge" style="background:${c[0]};color:${c[1]};">${esc((s||'').replace(/_/g,' '))}</span>`; }
  const locOpts = sel => LOCS.map(l => `<option value="${l.id}" ${l.id==sel?'selected':''}>${esc(l.name)}</option>`).join('');
  async function post(url, data) { const fd = new FormData(); for (const k in data) fd.append(k, data[k]);
    const r = await fetch(BASE + url, {method:'POST', body:fd, headers:csrfHeaders()}); return r.json(); }
  function msg(id, ok, text) { const m = document.getElementById(id); if (!m) return; m.className = 'bk-msg ' + (ok?'ok':'err'); m.textContent = text; }
  window.bkToggle = function (id) { document.querySelectorAll('.bk-form').forEach(f => f.id===id ? f.classList.toggle('show') : f.classList.remove('show'));
    const el = document.getElementById(id); if (el && el.classList.contains('show')) el.scrollIntoView({behavior:'smooth',block:'nearest'}); };

  async function openBooking(ref, occ, session) {
    titleEl.textContent = 'Loading…'; body.innerHTML = '<div style="padding:40px;text-align:center;color:var(--text-secondary);">Loading…</div>'; open();
    let d; try { d = await (await fetch(BASE + '/booking/' + ref, {headers:{'X-Requested-With':'XMLHttpRequest'}})).json(); } catch (e) { d = {ok:false,msg:'Network error'}; }
    if (!d.ok) { body.innerHTML = '<div style="padding:30px;color:var(--text-danger);">' + esc(d.msg||'Error') + '</div>'; titleEl.textContent = 'Booking'; return; }
    const b = d.booking; titleEl.textContent = b.label;
    let h = '';
    h += '<div class="bk-row"><span class="k">Location</span><span class="v">' + esc(b.location) + '</span></div>';
    h += '<div class="bk-row"><span class="k">Day</span><span class="v">' + esc(b.day_name) + ' · weekly</span></div>';
    h += '<div class="bk-row"><span class="k">Time</span><span class="v">' + esc(t12all(b.start_time)) + ' – ' + esc(t12all(b.end_time)) + '</span></div>';
    h += '<div class="bk-row"><span class="k">Duration</span><span class="v">' + b.duration + (b.duration==1?' hr':' hrs') + '</span></div>';
    h += '<div class="bk-row"><span class="k">Status</span><span class="v">' + badge(b.status) + '</span></div>';
    if (d.is_school) h += '<div class="bk-row"><span class="k">Affiliate</span><span class="v">' + esc(d.affiliate) + '</span></div>';

    // ── This specific session (occurrence) — reschedule / makeup / cancel ──
    if (occ) {
      const occLabel = new Date(occ + 'T00:00').toLocaleDateString(undefined, {weekday:'long', month:'short', day:'numeric'});
      h += '<div class="bk-card" style="background:var(--bg-info);border-color:var(--border-color);"><h4 style="color:var(--text-info);">This session · ' + esc(occLabel) + '</h4>';
      if (session === 'missed')           h += '<div style="font-size:14.5px;color:var(--text-danger);margin-bottom:4px;">Marked missed / cancelled.</div>';
      else if (session === 'rescheduled') h += '<div style="font-size:14.5px;color:var(--text-warning);margin-bottom:4px;">Rescheduled — makeup listed in history.</div>';
      else if (session === 'makeup')      h += '<div style="font-size:14.5px;color:var(--text-success);margin-bottom:4px;">This is a makeup session.</div>';
      h += '<div style="font-size:13.5px;color:var(--text-secondary);margin-bottom:6px;">Acts on this date only — future ' + esc(DAYS[b.day_of_week]) + 's are not affected.</div>';
      h += '<div class="bk-actions">'
         + '<button class="bk-btn primary" onclick="bkToggle(\'bkMakeup\')"><i class="ri-calendar-2-line"></i>Reschedule / Makeup</button>'
         + '<button class="bk-btn danger" onclick="bkToggle(\'bkSessCancel\')"><i class="ri-forbid-line"></i>Cancel session</button>'
         + '<button class="bk-btn full" onclick="bkToggle(\'bkMkHist\')"><i class="ri-history-line"></i>Makeup history (' + (d.makeups ? d.makeups.length : 0) + ')</button></div>';
      h += '<form class="bk-form" id="bkMakeup" onsubmit="return bkMakeup(event,' + b.id + ',\'' + occ + '\')">'
         + '<label>Makeup date</label><input type="date" name="makeupDate" value="' + occ + '" required>'
         + '<div class="grid2"><div><label>Start</label><input type="time" name="start" value="' + b.start_time + '" required></div>'
         + '<div><label>End</label><input type="time" name="end" value="' + b.end_time + '" required></div></div>'
         + (LOCS.length ? '<label>Location (optional)</label><select name="location_id"><option value="">Same studio</option>' + locOpts(b.location_id) + '</select>' : '')
         + '<label>Reason</label><input name="reason" placeholder="Missed on ' + esc(occLabel) + '…">'
         + '<button class="bk-btn primary full" style="margin-top:12px;">Check availability &amp; schedule makeup</button><div class="bk-msg" id="bkMakeupMsg"></div></form>';
      h += '<form class="bk-form" id="bkSessCancel" onsubmit="return bkSessCancel(event,' + b.id + ',\'' + occ + '\')">'
         + '<label>Reason</label><select name="reason" required><option value="">Select…</option><option>Student Holiday</option><option>Teacher Unavailable</option><option>Personal Reason</option><option>Event Conflict</option></select>'
         + '<button class="bk-btn danger full" style="margin-top:12px;">Cancel this session only</button><div class="bk-msg" id="bkSessCancelMsg"></div></form>';
      h += '<div class="bk-form" id="bkMkHist">';
      if (d.makeups && d.makeups.length) d.makeups.forEach(m => h += '<div class="bk-row"><span class="k">' + esc(m.original_date) + '</span><span class="v">' + (m.action === 'rescheduled' && m.makeup_date ? '→ ' + esc(m.makeup_date) + ' ' + esc(t12all(m.makeup || '')) : esc(m.action)) + '</span></div>');
      else h += '<div style="font-size:14.5px;color:var(--text-secondary);padding:4px 0;">No makeups or cancellations yet.</div>';
      h += '</div></div>';
    }

    // pending schedule-change request → school approves / rejects
    if (d.is_school && d.pending_change) { const p = d.pending_change;
      h += '<div class="bk-card" style="background:var(--bg-warning);border-color:var(--border-color);"><h4 style="color:var(--text-warning);">Pending change request</h4>';
      h += '<div class="bk-row"><span class="k">Requested</span><span class="v">' + esc(p.new_day) + ' · ' + esc(t12all(p.start)) + ' – ' + esc(t12all(p.end)) + '</span></div>';
      if (p.reason) h += '<div class="bk-row"><span class="k">Reason</span><span class="v">' + esc(p.reason) + '</span></div>';
      h += '<div class="bk-actions"><button class="bk-btn primary" onclick="bkChange(' + p.id + ',\'approve\')">Approve</button>'
         + '<button class="bk-btn danger" onclick="bkChange(' + p.id + ',\'reject\')">Reject</button></div>'
         + '<div class="bk-msg" id="bkChangeMsg"></div></div>';
    }
    if (d.agreement) { const a = d.agreement;
      h += '<div class="bk-card"><h4>Rental Agreement</h4>';
      h += '<div class="bk-row"><span class="k">Rate</span><span class="v">$' + a.hourly_rate.toFixed(2) + '/hr</span></div>';
      if (a.weekly_hours != null)  h += '<div class="bk-row"><span class="k">Weekly hours</span><span class="v">' + a.weekly_hours + '</span></div>';
      if (a.monthly_hours != null) h += '<div class="bk-row"><span class="k">Monthly hours</span><span class="v">' + a.monthly_hours + '</span></div>';
      h += '<div class="bk-row"><span class="k">Used (weekly)</span><span class="v">' + a.used_weekly + ' hrs</span></div>';
      if (a.remaining != null) h += '<div class="bk-row"><span class="k">Remaining</span><span class="v" style="color:' + (a.remaining<0?'#b91c1c':'#15803d') + ';">' + a.remaining + ' hrs</span></div>';
      if (MODE !== 'school') h += '<div style="font-size:13.5px;color:var(--text-secondary);margin-top:6px;">Pricing is set by the school and cannot be edited here.</div>';
      h += '</div>';
    }
    if (d.invoice) h += '<div class="bk-row"><span class="k">Latest invoice</span><span class="v">$' + d.invoice.amount.toFixed(2) + ' ' + badge(d.invoice.status) + '</span></div>';
    // school: full rental payment history
    if (d.is_school && d.payments && d.payments.length) {
      h += '<div class="bk-card"><h4>Payment history</h4>';
      d.payments.forEach(p => h += '<div class="bk-row"><span class="k">' + esc(p.date) + ' <span style="color:var(--text-secondary);">· ' + esc((p.type||'').replace(/_/g, ' ')) + '</span></span><span class="v">$' + p.amount.toFixed(2) + ' ' + badge(p.status) + '</span></div>');
      h += '</div>';
    }
    h += '<div style="font-size:13.5px;letter-spacing:.4px;text-transform:uppercase;color:var(--text-secondary);font-weight:800;margin:16px 0 2px;">Recurring booking · all ' + esc(DAYS[b.day_of_week]) + 's</div>';
    h += '<div class="bk-actions">'
       + '<button class="bk-btn" onclick="bkToggle(\'bkResched\')"><i class="ri-repeat-line"></i>Change day/time</button>'
       + '<button class="bk-btn" onclick="bkToggle(\'bkExtend\')"><i class="ri-time-line"></i>Extend</button>'
       + '<button class="bk-btn" onclick="bkToggle(\'bkAddl\')"><i class="ri-add-circle-line"></i>Add hours</button>'
       + '<button class="bk-btn danger" onclick="bkToggle(\'bkCancel\')"><i class="ri-close-circle-line"></i>End booking</button></div>';
    h += '<form class="bk-form" id="bkResched" onsubmit="return bkMove(event,' + b.id + ',\'bkReschedMsg\')">'
       + '<label>New day</label><select name="day">' + DAYS.map((n,i) => `<option value="${i}" ${i==b.day_of_week?'selected':''}>${n}</option>`).join('') + '</select>'
       + '<div class="grid2"><div><label>Start</label><input type="time" name="start" value="' + b.start_time + '" required></div>'
       + '<div><label>End</label><input type="time" name="end" value="' + b.end_time + '" required></div></div>'
       + (LOCS.length ? '<label>Location</label><select name="location_id">' + locOpts(b.location_id) + '</select>' : '')
       + '<label>Reason (optional)</label><input name="reason" placeholder="Why move this booking?">'
       + '<button class="bk-btn primary full" style="margin-top:12px;">Check availability &amp; submit</button><div class="bk-msg" id="bkReschedMsg"></div></form>';
    h += '<form class="bk-form" id="bkExtend" onsubmit="return bkMove(event,' + b.id + ',\'bkExtendMsg\')">'
       + '<div style="font-size:14.5px;color:var(--text-secondary);margin-top:6px;">Keep the same day, push the end time later. Extra time bills as additional hours.</div>'
       + '<input type="hidden" name="day" value="' + b.day_of_week + '"><input type="hidden" name="location_id" value="' + b.location_id + '">'
       + '<div class="grid2"><div><label>Start</label><input type="time" name="start" value="' + b.start_time + '" required></div>'
       + '<div><label>New end</label><input type="time" name="end" value="' + b.end_time + '" required></div></div>'
       + '<button class="bk-btn primary full" style="margin-top:12px;">Extend booking</button><div class="bk-msg" id="bkExtendMsg"></div></form>';
    h += '<form class="bk-form" id="bkAddl" onsubmit="return bkAddl(event,' + b.location_id + ')">'
       + '<input type="hidden" name="affiliate_id" value="' + b.affiliate_id + '">'
       + '<label>Date</label><input type="date" name="date" value="' + nextDateFor(b.day_of_week) + '" required>'
       + '<div class="grid2"><div><label>Start</label><input type="time" name="start" value="' + b.end_time + '" required></div>'
       + '<div><label>End</label><input type="time" name="end" required></div></div>'
       + '<label>Reason</label><input name="reason" placeholder="Extra practice / rehearsal…">'
       + '<button class="bk-btn primary full" style="margin-top:12px;">Request additional hours</button><div class="bk-msg" id="bkAddlMsg"></div></form>';
    h += '<form class="bk-form" id="bkCancel" onsubmit="return bkCancel(event,' + b.id + ')">'
       + '<label>Cancellation reason</label><select name="reason" required><option value="">Select…</option>'
       + '<option>Student Holiday</option><option>Teacher Unavailable</option><option>Personal Reason</option><option>Event Conflict</option></select>'
       + '<button class="bk-btn danger full" style="margin-top:12px;">Cancel this booking</button><div class="bk-msg" id="bkCancelMsg"></div></form>';
    body.innerHTML = h;
  }

  function openSlot(date, start, end) {
    titleEl.textContent = 'Available slot'; open();
    let h = '<div class="bk-row"><span class="k">Date</span><span class="v">' + esc(date) + '</span></div>'
      + '<div class="bk-row"><span class="k">Window</span><span class="v">' + esc(start) + ' – ' + esc(end) + '</span></div>'
      + '<div class="bk-card"><h4>Request Additional Hours</h4>'
      + '<form class="bk-form show" onsubmit="return bkAddl(event,0)"><input type="hidden" name="date" value="' + esc(date) + '">'
      + '<div class="grid2"><div><label>Start</label><input type="time" name="start" value="' + esc(start) + '" required></div>'
      + '<div><label>End</label><input type="time" name="end" value="' + esc(end) + '" required></div></div>'
      + (LOCS.length ? '<label>Location</label><select name="location_id">' + locOpts(0) + '</select>' : '')
      + '<label>Reason</label><input name="reason" placeholder="Extra practice / rehearsal…">'
      + '<button class="bk-btn primary full" style="margin-top:12px;">Submit request</button><div class="bk-msg" id="bkAddlMsg"></div></form></div>';
    body.innerHTML = h;
  }

  window.bkMove = async function (e, id, mid) { e.preventDefault(); const f = e.target;
    if (f.end.value <= f.start.value) { msg(mid, false, 'End must be after start.'); return false; }
    const r = await post('/move', {scheduleId:id, newDate:nextDateFor(+f.day.value), startTime:f.start.value, endTime:f.end.value,
      location_id:(f.location_id?f.location_id.value:''), reason:(f.reason?f.reason.value:'')});
    msg(mid, r.ok, r.msg); if (r.ok) setTimeout(() => location.reload(), 1000); return false; };

  window.bkAddl = async function (e, locId) { e.preventDefault(); const f = e.target;
    if (f.end.value <= f.start.value) { msg('bkAddlMsg', false, 'End must be after start.'); return false; }
    const r = await post('/book', {date:f.date.value, startTime:f.start.value, endTime:f.end.value,
      location_id:(f.location_id?f.location_id.value:locId), affiliate_id:(f.affiliate_id?f.affiliate_id.value:'')});
    msg('bkAddlMsg', r.ok, r.msg); if (r.ok) setTimeout(() => location.reload(), 1000); return false; };

  window.bkCancel = async function (e, id) { e.preventDefault(); const f = e.target;
    if (!f.reason.value) { msg('bkCancelMsg', false, 'Pick a reason.'); return false; }
    const r = await post('/booking-cancel', {scheduleId:id, reason:f.reason.value});
    msg('bkCancelMsg', r.ok, r.msg); if (r.ok) setTimeout(() => location.reload(), 1000); return false; };

  window.bkChange = async function (id, action) {
    const r = await post('/change-' + action, {changeId:id});
    msg('bkChangeMsg', r.ok, r.msg); if (r.ok) setTimeout(() => location.reload(), 1000); };

  // per-occurrence: reschedule one session to a makeup date (recurring schedule untouched)
  window.bkMakeup = async function (e, id, occ) { e.preventDefault(); const f = e.target;
    if (f.end.value <= f.start.value) { msg('bkMakeupMsg', false, 'End must be after start.'); return false; }
    const r = await post('/session-reschedule', {scheduleId:id, originalDate:occ, makeupDate:f.makeupDate.value,
      startTime:f.start.value, endTime:f.end.value, location_id:(f.location_id?f.location_id.value:''), reason:f.reason.value});
    msg('bkMakeupMsg', r.ok, r.msg); if (r.ok) setTimeout(() => location.reload(), 1200); return false; };

  // per-occurrence: cancel just this session
  window.bkSessCancel = async function (e, id, occ) { e.preventDefault(); const f = e.target;
    if (!f.reason.value) { msg('bkSessCancelMsg', false, 'Pick a reason.'); return false; }
    const r = await post('/session-cancel', {scheduleId:id, originalDate:occ, reason:f.reason.value});
    msg('bkSessCancelMsg', r.ok, r.msg); if (r.ok) setTimeout(() => location.reload(), 1200); return false; };

  document.addEventListener('click', function (e) { const el = e.target.closest('.ev-click'); if (!el) return;
    e.preventDefault();
    if (el.dataset.ref) openBooking(el.dataset.ref, el.dataset.occ || '', el.dataset.session || '');
    else if (el.dataset.slot) openSlot(el.dataset.date, el.dataset.start, el.dataset.end);
  });
})();
</script>
<?php endif; ?>

<?php if (in_array(($mode ?? ''), ['school', 'affiliate'], true)): ?>
<div class="cal-scrim" id="clsScrim" onclick="clsClose()"></div>
<aside class="bk-drawer" id="clsDrawer" aria-hidden="true">
  <div class="bk-hd">
    <span class="bk-ic" style="background:#3b82f6;"><i class="ri-presentation-line"></i></span>
    <h3 id="clsTitle">Class</h3>
    <button class="bk-x" onclick="clsClose()" aria-label="Close"><i class="ri-close-line"></i></button>
  </div>
  <div class="bk-body" id="clsBody"></div>
</aside>
<style>
/* M006 — session status badge colours */
.sess-badge{display:inline-block;padding:2px 9px;border-radius:20px;font-size:12px;font-weight:800;margin-right:3px;}
/* Session Timeline */
.tl-item{display:flex;gap:10px;padding:8px 0;border-bottom:1px solid var(--border-subtle);}
.tl-item:last-child{border-bottom:none;}
.tl-dot{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:15px;flex:0 0 auto;}
.tl-body{flex:1;min-width:0;}
.tl-title{font-size:14.5px;font-weight:700;color:var(--text-primary);line-height:1.3;}
.tl-sub{font-size:13.5px;color:var(--text-secondary);margin-top:2px;word-break:break-word;}
.tl-meta{font-size:12.5px;color:var(--text-faint);margin-top:2px;}
.tl-time{font-size:12.5px;color:var(--text-secondary);font-weight:700;white-space:nowrap;flex:0 0 auto;}
</style>
<script>
(function () {
  // BASE = .../admin/calendar (the class-detail + session-* endpoints live here);
  // ABASE = .../admin (existing class management endpoints — notify/remind-fees/view).
  const BASE  = <?= json_encode(rtrim(base_url('admin/calendar'), '/')) ?>;
  const ABASE = <?= json_encode(rtrim(base_url('admin'), '/')) ?>;
  const LOCS  = <?= json_encode(array_values(array_map(fn ($l) => ['id' => (int) $l['id'], 'name' => $l['name']], $locations))) ?>;
  const TODAY = <?= json_encode($today) ?>;
  const drawer = document.getElementById('clsDrawer'), scrim = document.getElementById('clsScrim'),
        body = document.getElementById('clsBody'), titleEl = document.getElementById('clsTitle');
  const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  const fmtDate = s => { try { return new Date(s + 'T00:00').toLocaleDateString(undefined, {month:'short', day:'numeric'}); } catch (e) { return s; } };
  let _cls = null; // {id, occ, roster} — set when drawer opens; used by product/event pickers

  // M006 — session status definitions
  const SESSION_STATUS = {
    scheduled:            {label:'Scheduled',            color:'#3b82f6', bg:'#3b82f622'},
    completed:            {label:'Completed',            color:'#10b981', bg:'#10b98122'},
    cancelled:            {label:'Cancelled',            color:'#ef4444', bg:'#ef444422'},
    missed:               {label:'Missed',               color:'#dc2626', bg:'#dc262622'},
    rescheduled:          {label:'Rescheduled',          color:'#f59e0b', bg:'#f59e0b22'},
    makeup:               {label:'Makeup',               color:'#16a34a', bg:'#16a34a22'},
    teacher_changed:      {label:'Teacher Changed',      color:'#0ea5e9', bg:'#0ea5e922'},
    room_changed:         {label:'Room Changed',         color:'#0ea5e9', bg:'#0ea5e922'},
    attendance_pending:   {label:'Attendance Pending',   color:'#f59e0b', bg:'#f59e0b18'},
    attendance_completed: {label:'Attendance Done',      color:'#10b981', bg:'#10b98118'},
  };
  window.SESSION_STATUS = SESSION_STATUS;

  // Compute composite status for a session occurrence from the makeups array + calendar session type
  window.clsComputeStatus = function(makeups, occ, session) {
    const statuses = [];
    const today = '<?= date('Y-m-d') ?>';   // V5.9.624 — school's date, not the browser's
    const isPast = occ < today;
    if (session === 'makeup')      { statuses.push('makeup'); }
    else if (session === 'missed') { statuses.push('missed'); }
    else if (session === 'rescheduled') { statuses.push('rescheduled'); }

    const ov = (makeups||[]).find(m => m.original_date === occ);
    if (ov) {
      if (!statuses.includes(ov.action) && !['makeup_extra','rescheduled','cancelled','missed'].includes(ov.action)) statuses.push(ov.action.replace('_change','_changed'));
      if (ov.override_teacher) statuses.push('teacher_changed');
      if (ov.override_room)    statuses.push('room_changed');
    }
    if (!statuses.includes('cancelled') && !statuses.includes('missed')) {
      statuses.push(isPast ? 'attendance_pending' : 'scheduled');
    }
    return [...new Set(statuses)];
  };

  function open() { drawer.classList.add('open'); scrim.classList.add('open'); drawer.setAttribute('aria-hidden','false'); }
  window.clsClose = function () { drawer.classList.remove('open'); scrim.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); };
  document.addEventListener('keydown', e => { if (e.key === 'Escape') clsClose(); });

  const locOpts = sel => LOCS.map(l => `<option value="${l.id}" ${l.id==sel?'selected':''}>${esc(l.name)}</option>`).join('');
  async function postUrl(url, data) { const fd = new FormData(); for (const k in data) fd.append(k, data[k]);
    const r = await fetch(url, {method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'}}); return r.json(); }
  const post  = (url, data) => postUrl(BASE + url, data);
  const postA = (url, data) => postUrl(ABASE + url, data);
  function msg(id, ok, text) { const m = document.getElementById(id); if (!m) return; m.className = 'bk-msg ' + (ok?'ok':'err'); m.textContent = text; }
  window.clsToggle = function (id) { document.querySelectorAll('#clsBody .bk-form').forEach(f => f.id===id ? f.classList.toggle('show') : f.classList.remove('show'));
    const el = document.getElementById(id); if (el && el.classList.contains('show')) el.scrollIntoView({behavior:'smooth',block:'nearest'}); };

  async function openClassDrawer(ref, occ, session) {
    titleEl.textContent = 'Loading…'; body.innerHTML = '<div style="padding:40px;text-align:center;color:var(--text-secondary);">Loading…</div>'; open();
    let d; try { d = await (await fetch(BASE + '/class-detail/' + ref, {headers:{'X-Requested-With':'XMLHttpRequest'}})).json(); } catch (e) { d = {ok:false,msg:'Network error'}; }
    if (!d.ok) { body.innerHTML = '<div style="padding:30px;color:var(--text-danger);">' + esc(d.msg||'Error') + '</div>'; titleEl.textContent = 'Class'; return; }
    const c = d.class; titleEl.textContent = c.name;
    _cls = {id: c.id, occ: occ, roster: d.roster || []};
    const classUrl   = ABASE + '/classes/view/' + c.id;
    const teacherUrl = c.teacher_id ? (ABASE + '/teachers/view/' + c.teacher_id) : null;
    const attUrl     = ABASE + '/school-attendance?date=' + (occ || TODAY);

    let h = '';
    h += '<div class="bk-row"><span class="k">Teacher</span><span class="v">' + (teacherUrl ? '<a href="'+teacherUrl+'" style="color:#0369a1;font-weight:800;">'+esc(c.teacher)+'</a>' : esc(c.teacher)) + '</span></div>';
    h += '<div class="bk-row"><span class="k">Location</span><span class="v">' + esc(c.location) + '</span></div>';
    h += '<div class="bk-row"><span class="k">Semester</span><span class="v">' + esc(c.semester) + '</span></div>';
    h += '<div class="bk-row"><span class="k">Schedule</span><span class="v">' + esc(t12all(c.schedule)) + '</span></div>';
    h += '<div class="bk-row"><span class="k">Students</span><span class="v"><a href="'+classUrl+'" style="color:#0369a1;font-weight:800;">'+d.students+' enrolled</a></span></div>';
    h += '<div class="bk-row"><span class="k">Attendance</span><span class="v">' + (d.attendance_pct==null?'n/a':d.attendance_pct+'%') + '</span></div>';
    h += '<div class="bk-row"><span class="k">Due</span><span class="v" style="color:'+(d.pending_fees>0?'#b91c1c':'#15803d')+';">$'+d.pending_fees.toFixed(2)+'</span></div>';

    // ── Mini Class 360: student roster with att% and fee status ─────────
    if (d.roster && d.roster.length) {
      h += '<div class="bk-card"><h4>Student Roster (' + d.students + ' enrolled)</h4>';
      h += '<div style="display:grid;grid-template-columns:1fr 38px 50px;gap:4px;'
         + 'font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;'
         + 'letter-spacing:.4px;padding:2px 0 6px;border-bottom:1px solid var(--border-2);">'
         + '<span>Name</span><span style="text-align:right;">Att</span><span style="text-align:right;">Total Deu</span></div>';
      d.roster.forEach(s => {
        const hasFee   = s.overdue > 0;
        const stuUrl   = ABASE + '/students/view/' + s.id;
        const attLabel = s.att_pct != null ? s.att_pct + '%' : '—';
        const attColor = s.att_pct == null ? 'var(--text-secondary)'
                       : s.att_pct >= 80 ? '#10b981' : s.att_pct >= 60 ? '#f59e0b' : '#ef4444';
        h += '<div style="display:grid;grid-template-columns:1fr 38px 50px;gap:4px;'
           + 'align-items:center;padding:5px 0;border-bottom:1px solid var(--border-subtle);">'
           + '<span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><a href="'+stuUrl+'" style="color:var(--text-body);font-size:14.5px;font-weight:700;">'+esc(s.name)+'</a></span>'
           + '<span style="font-size:14px;font-weight:800;color:'+attColor+';text-align:right;">'+attLabel+'</span>'
           + '<span style="font-size:14px;font-weight:800;color:'+(hasFee?'#ef4444':'#15803d')+';text-align:right;">'
           + (hasFee ? '$'+s.overdue.toFixed(0) : '&#10003;') + '</span></div>';
      });
      if (d.students > d.roster.length) {
        h += '<div style="font-size:13.5px;color:var(--text-secondary);padding:6px 0 2px;">…and '
           + (d.students - d.roster.length) + ' more — <a href="' + classUrl + '" style="color:#0369a1;">View all in Class 360</a></div>';
      }
      h += '</div>';
    }
    // ── Mini Class 360: monthly attendance breakdown ─────────────────────
    if (d.attendance && d.attendance.total > 0) {
      const att = d.attendance;
      const pct = att.rate == null ? '—' : att.rate;   // MetricRules rate from the server (late = attended, excused not counted)
      h += '<div class="bk-card"><h4>Attendance — This Month</h4>'
         + '<div style="display:grid;grid-template-columns:repeat(4,1fr);text-align:center;padding:4px 0 2px;">'
         + '<div><div style="font-size:17px;font-weight:900;color:#10b981;">' + att.present + '</div><div style="font-size:11.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;">Present</div></div>'
         + '<div><div style="font-size:17px;font-weight:900;color:#ef4444;">' + att.absent + '</div><div style="font-size:11.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;">Absent</div></div>'
         + '<div><div style="font-size:17px;font-weight:900;color:#f59e0b;">' + att.late + '</div><div style="font-size:11.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;">Late</div></div>'
         + '<div><div style="font-size:17px;font-weight:900;color:#0369a1;">' + pct + (att.rate == null ? '' : '%') + '</div><div style="font-size:11.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;">Rate</div></div>'
         + '</div></div>';
    }

    if (d.events && d.events.length) {
      h += '<div class="bk-card"><h4>Upcoming Events</h4>';
      d.events.forEach(e => h += '<div class="bk-row"><span class="k">'+esc(e.name)+'</span><span class="v">'+fmtDate(e.date)+'</span></div>');
      h += '</div>';
    }
    if (d.products && d.products.length) {
      const pstColor = {active:'#10b981',returned:'#000',lost:'#ef4444',damaged:'#f59e0b',issued:'#3b82f6'};
      h += '<div class="bk-card"><h4>Assigned School Resources</h4>';
      d.products.forEach(p => {
        const sc = pstColor[p.status] || '#000';
        h += '<div class="bk-row">'
           + '<span class="k">'+esc(p.name)+' <span style="color:var(--text-secondary);font-weight:600;">· '+esc(p.student)+'</span></span>'
           + '<span class="v" style="color:'+sc+';font-weight:800;">'+esc(p.status||p.kind)+'</span></div>';
      });
      h += '</div>';
    }
    if (d.activity && d.activity.length) {
      h += '<div class="bk-card"><h4>Recent Activity &amp; Notifications</h4>';
      d.activity.forEach(a => h += '<div class="bk-row"><span class="k">'+esc(a.description||a.action)+'</span><span class="v" style="color:var(--text-secondary);font-weight:600;">'+fmtDate(String(a.date).slice(0,10))+'</span></div>');
      h += '</div>';
    }

    // ── Quick navigation (links only; actions moved to Class Operations below) ──
    h += '<div class="bk-actions">'
       + '<a class="bk-btn" href="'+classUrl+'"><i class="ri-layout-grid-line"></i>View Class 360</a>'
       + (teacherUrl ? '<a class="bk-btn" href="'+teacherUrl+'"><i class="ri-user-star-line"></i>Teacher Profile</a>' : '')
       + '<a class="bk-btn" href="'+classUrl+'"><i class="ri-group-line"></i>Student List</a>'
       + '<a class="bk-btn" href="'+attUrl+'"><i class="ri-calendar-check-line"></i>Attendance History</a>'
       + '</div>';

    // ── Class Operations — inline actions (attendance, product, event assignment) ──
    if (d.editable) {
      const _attDate = occ || TODAY;
      h += '<div class="bk-card"><h4>Class Operations</h4>'
         + '<div class="bk-actions">'
         + '<button class="bk-btn primary full" onclick="clsAttToggle('+c.id+',\''+_attDate+'\')"><i class="ri-calendar-check-line"></i>Record / Edit Attendance</button>'
         + '<button class="bk-btn" onclick="clsToggle(\'clsProd\');clsLoadProds()"><i class="ri-shopping-bag-3-line"></i>Assign School Resource</button>'
         + '<button class="bk-btn" onclick="clsToggle(\'clsEvt\');clsLoadEvts()"><i class="ri-mic-2-line"></i>Assign Event</button>'
         + '</div>'
         // Attendance form (lazy-loaded on first open)
         + '<div class="bk-form" id="clsAtt"><div id="clsAttBody" style="padding:6px 0;"></div></div>'
         // Product assignment form (lazy-loaded once)
         + '<div class="bk-form" id="clsProd"><div id="clsProdBody" style="padding:4px 0;font-size:14.5px;color:var(--text-secondary);">Loading…</div></div>'
         // Event assignment form (lazy-loaded once)
         + '<div class="bk-form" id="clsEvt"><div id="clsEvtBody" style="padding:4px 0;font-size:14.5px;color:var(--text-secondary);">Loading…</div></div>'
         + '</div>';
    }

    // ── Session Notes — internal staff notes for this occurrence ──
    if (occ) {
      h += '<div class="bk-card"><h4>Session Notes'
         + ' <span style="font-size:11.5px;font-weight:700;color:var(--text-secondary);background:var(--bg-card-2);padding:2px 7px;border-radius:8px;margin-left:4px;">Staff only</span></h4>'
         + '<div id="clsNotesBody" style="padding:4px 0;font-size:14.5px;color:var(--text-secondary);">Loading…</div>'
         + '<form onsubmit="return clsSaveNote(event,'+c.id+',\''+occ+'\')" style="margin-top:10px;">'
         + '<textarea id="clsNoteInput" rows="2" placeholder="e.g. Bring costumes, parent meeting after class…" style="width:100%;padding:9px;border:1px solid var(--border-field);border-radius:9px;font-size:15px;font-family:inherit;background:var(--bg-field);color:var(--text-primary);resize:vertical;box-sizing:border-box;"></textarea>'
         + '<button class="bk-btn primary full" style="margin-top:8px;"><i class="ri-sticky-note-2-line"></i> Add Note</button>'
         + '<div class="bk-msg" id="clsNoteMsg"></div></form></div>';
    }

    // ── Communicate — notification + per-student payment reminder ──
    if (d.editable) {
      const _overdueList = (d.roster || []).filter(s => s.overdue > 0);
      h += '<div class="bk-card"><h4>Communicate</h4><div class="bk-actions">'
         + '<button class="bk-btn" onclick="clsToggle(\'clsNotify\')"><i class="ri-notification-3-line"></i>Send Notification</button>'
         + '<button class="bk-btn" onclick="clsToggle(\'clsRemindForm\')"><i class="ri-bill-line"></i>Payment Reminder</button></div>';
      // Notification form (unchanged)
      h += '<form class="bk-form" id="clsNotify" onsubmit="return clsNotify(event,'+c.id+')">'
         + '<label>Subject</label><input name="subject" placeholder="Message regarding '+esc(c.name)+'">'
         + '<label>Message</label><textarea name="message" rows="3" required placeholder="Type your message…"></textarea>'
         + '<button class="bk-btn primary full" style="margin-top:12px;">Send to all enrolled students</button><div class="bk-msg" id="clsNotifyMsg"></div></form>';
      // Payment reminder — per-student selection from roster
      h += '<form class="bk-form" id="clsRemindForm" onsubmit="return clsRemindSubmit(event,'+c.id+')">';
      if (_overdueList.length) {
        h += '<div style="font-size:13px;font-weight:700;color:var(--text-secondary);margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px;">Students with outstanding fees:</div>';
        _overdueList.forEach(s => {
          h += '<label style="display:flex;align-items:center;gap:8px;padding:5px 0;font-size:14.5px;font-weight:600;cursor:pointer;border-bottom:1px solid var(--border-subtle);">'
             + '<input type="checkbox" name="student_ids[]" value="'+s.id+'" checked style="width:14px;height:14px;flex:0 0 auto;"> '
             + esc(s.name)+' <span style="color:#ef4444;font-size:13.5px;font-weight:800;margin-left:auto;">$'+s.overdue.toFixed(0)+'</span></label>';
        });
      } else {
        h += '<div style="font-size:14.5px;color:var(--text-secondary);padding:4px 0;">No students with outstanding fees in this roster.</div>';
      }
      h += '<div style="display:flex;gap:8px;margin-top:10px;">'
         + '<button class="bk-btn primary" style="flex:1;" type="submit">Remind Selected</button>'
         + '<button class="bk-btn" style="flex:1;" type="button" onclick="clsRemindAll('+c.id+')">Remind All</button>'
         + '</div><div class="bk-msg" id="clsRemindMsg"></div></form>';
      h += '</div>';
    }

    // ── This specific session (occurrence) — reschedule / teacher / room / cancel ──
    if (occ && d.editable) {
      const occLabel = new Date(occ + 'T00:00').toLocaleDateString(undefined, {weekday:'long', month:'short', day:'numeric'});

      // Session status badges
      const sessStatuses = clsComputeStatus(d.makeups, occ, session);
      const statusBadges = sessStatuses.map(s => {
        const badge = SESSION_STATUS[s] || {label: s, color: '#000', bg: '#00022'};
        return `<span style="display:inline-block;padding:2px 9px;border-radius:20px;font-size:12.5px;font-weight:800;background:${badge.bg};color:${badge.color};margin-right:4px;">${badge.label}</span>`;
      }).join('');

      h += '<div class="bk-card" style="background:var(--bg-info);border-color:var(--border-color);"><h4 style="color:var(--text-info);">This session · ' + esc(occLabel) + '</h4>';
      if (statusBadges) h += '<div style="margin-bottom:8px;">' + statusBadges + '</div>';
      if (session === 'missed')           h += '<div style="font-size:14.5px;color:var(--text-danger);margin-bottom:4px;">Marked missed / cancelled.</div>';
      else if (session === 'rescheduled') h += '<div style="font-size:14.5px;color:var(--text-warning);margin-bottom:4px;">Rescheduled — see history below.</div>';
      else if (session === 'makeup')      h += '<div style="font-size:14.5px;color:var(--text-success);margin-bottom:4px;">This is a makeup session.</div>';
      h += '<div style="font-size:13.5px;color:var(--text-secondary);margin-bottom:6px;">Acts on this date only — the recurring schedule is unchanged.</div>';
      h += '<div class="bk-actions">'
         + '<button class="bk-btn primary" onclick="clsToggle(\'clsResched\')"><i class="ri-calendar-2-line"></i>Reschedule</button>'
         + '<button class="bk-btn" onclick="clsToggle(\'clsChgTeacher\');clsLoadTeachers()"><i class="ri-user-star-line"></i>Change Teacher</button>'
         + '<button class="bk-btn" onclick="clsToggle(\'clsChgRoom\')"><i class="ri-map-pin-line"></i>Change Room</button>'
         + '<button class="bk-btn danger" onclick="clsToggle(\'clsSessCancel\')"><i class="ri-forbid-line"></i>Cancel session</button>'
         + '<button class="bk-btn full" onclick="clsToggle(\'clsMkHist\')"><i class="ri-history-line"></i>Change history (' + (d.makeups ? d.makeups.length : 0) + ')</button>'
         + '<button class="bk-btn full" onclick="clsToggle(\'clsTimeline\');clsLoadTimeline('+c.id+',\''+occ+'\')"><i class="ri-time-line"></i>Session Timeline</button>'
         + '</div>';

      // Reschedule form (existing)
      h += '<form class="bk-form" id="clsResched" onsubmit="return clsResched(event,'+c.id+',\''+occ+'\')">'
         + '<label>New date</label><input type="date" name="newDate" value="'+occ+'" required>'
         + '<div class="grid2"><div><label>Start</label><input type="time" name="start" value="'+c.start_time+'" required></div>'
         + '<div><label>End</label><input type="time" name="end" value="'+c.end_time+'" required></div></div>'
         + (LOCS.length ? '<label>Location</label><select name="location_id"><option value="">Same location</option>'+locOpts(c.location_id)+'</select>' : '')
         + '<label>Reason</label><input name="reason" placeholder="Why is this session moving?">'
         + '<button class="bk-btn primary full" style="margin-top:12px;">Save — this date only</button><div class="bk-msg" id="clsReschedMsg"></div></form>';

      // Change Teacher form (M006)
      h += '<form class="bk-form" id="clsChgTeacher" onsubmit="return clsChangeTeacher(event,'+c.id+',\''+occ+'\')">'
         + '<div style="font-size:13.5px;color:var(--text-secondary);margin-bottom:8px;">Replaces the teacher for this one session only. Enrolled students and parents are notified.</div>'
         + '<label>Replacement Teacher</label>'
         + '<select name="teacher_id" id="clsTeacherSel" required style="width:100%;padding:8px 10px;border:1px solid var(--border-field);border-radius:9px;font-size:15px;font-family:inherit;background:var(--bg-field);color:var(--text-primary);">'
         + '<option value="">Loading teachers…</option></select>'
         + '<label>Reason (optional)</label><input name="reason" placeholder="e.g. Teacher unavailable">'
         + '<button class="bk-btn primary full" style="margin-top:12px;"><i class="ri-user-star-line"></i> Change Teacher — this date only</button>'
         + '<div class="bk-msg" id="clsChgTeacherMsg"></div></form>';

      // Change Room form (M006)
      h += '<form class="bk-form" id="clsChgRoom" onsubmit="return clsChangeRoom(event,'+c.id+',\''+occ+'\')">'
         + '<div style="font-size:13.5px;color:var(--text-secondary);margin-bottom:8px;">Moves this one session to a different room. Conflicts are checked. Students and parents are notified.</div>'
         + (LOCS.length
              ? '<label>New Room</label><select name="room_id" required style="width:100%;padding:8px 10px;border:1px solid var(--border-field);border-radius:9px;font-size:15px;font-family:inherit;background:var(--bg-field);color:var(--text-primary);"><option value="">Select room…</option>'+locOpts(c.location_id)+'</select>'
              : '<div style="font-size:14.5px;color:var(--text-secondary);">No rooms configured. Add locations in school settings.</div>')
         + '<label>Reason (optional)</label><input name="reason" placeholder="e.g. Main hall booked">'
         + '<button class="bk-btn primary full" style="margin-top:12px;"><i class="ri-map-pin-line"></i> Change Room — this date only</button>'
         + '<div class="bk-msg" id="clsChgRoomMsg"></div></form>';

      // Cancel session form (existing)
      h += '<form class="bk-form" id="clsSessCancel" onsubmit="return clsSessCancel(event,'+c.id+',\''+occ+'\')">'
         + '<label>Reason</label><select name="reason" required><option value="">Select…</option><option>Student Holiday</option><option>Teacher Unavailable</option><option>Personal Reason</option><option>Public Holiday</option></select>'
         + '<button class="bk-btn danger full" style="margin-top:12px;">Cancel this session only</button><div class="bk-msg" id="clsSessCancelMsg"></div></form>';

      // Change history (enhanced with teacher/room columns)
      h += '<div class="bk-form" id="clsMkHist">';
      if (d.makeups && d.makeups.length) {
        d.makeups.forEach(m => {
          let detail = m.makeup_date ? '→ '+esc(m.makeup_date)+' '+esc(t12all(m.makeup||'')) : esc(m.action||'');
          if (m.override_teacher) detail += (detail ? ' · ' : '') + '<span style="color:#0369a1;">Teacher: '+esc(m.override_teacher)+'</span>';
          if (m.override_room)    detail += (detail ? ' · ' : '') + '<span style="color:#0ea5e9;">Room: '+esc(m.override_room)+'</span>';
          if (m.reason && !['cancelled','missed'].includes(m.action)) detail += ' <span style="color:var(--text-secondary);font-size:13px;">— '+esc(m.reason)+'</span>';
          h += '<div class="bk-row"><span class="k">'+esc(m.original_date||'New')+'</span><span class="v">'+detail+'</span></div>';
        });
      } else {
        h += '<div style="font-size:14.5px;color:var(--text-secondary);padding:4px 0;">No changes yet.</div>';
      }
      h += '</div>';

      // Session Timeline panel (M006 — lazy loaded)
      h += '<div class="bk-form" id="clsTimeline">'
         + '<div id="clsTimelineBody" style="padding:6px 0;font-size:14.5px;color:var(--text-secondary);">Loading timeline…</div>'
         + '</div>';

      h += '</div>';
    }

    // ── Create a brand-new makeup class (not tied to a missed date) ──
    if (d.editable) {
      h += '<div style="font-size:13.5px;letter-spacing:.4px;text-transform:uppercase;color:var(--text-secondary);font-weight:800;margin:16px 0 2px;">Recurring class · '+esc(t12all(c.schedule))+'</div>';
      h += '<div class="bk-actions"><button class="bk-btn full" onclick="clsToggle(\'clsMakeup\')"><i class="ri-add-circle-line"></i>Create Makeup Class</button></div>';
      h += '<form class="bk-form" id="clsMakeup" onsubmit="return clsMakeup(event,'+c.id+')">'
         + '<label>Date</label><input type="date" name="date" required>'
         + '<div class="grid2"><div><label>Start</label><input type="time" name="start" value="'+c.start_time+'" required></div>'
         + '<div><label>End</label><input type="time" name="end" value="'+c.end_time+'" required></div></div>'
         + (LOCS.length ? '<label>Location</label><select name="location_id"><option value="">Same location</option>'+locOpts(c.location_id)+'</select>' : '')
         + '<label>Reason</label><input name="reason" placeholder="Extra practice ahead of recital…">'
         + '<button class="bk-btn primary full" style="margin-top:12px;">Schedule makeup class</button><div class="bk-msg" id="clsMakeupMsg"></div></form>';
    }

    body.innerHTML = h;
    if (occ) clsLoadNotes(c.id, occ); // auto-load session notes after render
  }

  window.clsNotify = async function (e, id) { e.preventDefault(); const f = e.target;
    const r = await postA('/classes/notify/'+id, {subject:f.subject.value, message:f.message.value, target:'all'});
    msg('clsNotifyMsg', r.ok, r.msg); return false; };

  window.clsRemind = async function (id) {
    const r = await postA('/classes/remind-fees/'+id, {target:'all'});
    msg('clsRemindMsg', r.ok, r.msg); };

  // Per-student payment reminder — submits FormData from the reminder form (checkboxes included)
  window.clsRemindSubmit = async function (e, id) {
    e.preventDefault();
    const fd = new FormData(e.target);
    fd.set('target', 'selected');
    let r;
    try { r = await fetch(ABASE + '/classes/remind-fees/' + id, {method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'}}).then(res=>res.json()); }
    catch(ex) { r = {ok:false, msg:'Network error'}; }
    msg('clsRemindMsg', r.ok, r.msg);
    return false;
  };

  // Remind all enrolled students (bypasses individual selection)
  window.clsRemindAll = async function (id) {
    const r = await postA('/classes/remind-fees/'+id, {target:'all'});
    msg('clsRemindMsg', r.ok, r.msg);
  };

  // ── Inline Attendance ──────────────────────────────────────────────
  window.clsAttToggle = function (classId, date) {
    clsToggle('clsAtt');
    const el = document.getElementById('clsAtt');
    if (el && el.classList.contains('show')) clsLoadAtt(classId, date);
  };

  window.clsLoadAtt = async function (classId, date) {
    const b = document.getElementById('clsAttBody');
    if (!b) return;
    b.innerHTML = '<div style="padding:10px 0;color:var(--text-secondary);font-size:14.5px;">Loading attendance…</div>';
    let d;
    try { d = await fetch(BASE + '/attendance/' + classId + '?date=' + date, {headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()); }
    catch(e) { b.innerHTML = '<div style="color:var(--text-danger);">Failed to load.</div>'; return; }
    if (!d.ok) { b.innerHTML = '<div style="color:var(--text-danger);">'+esc(d.msg)+'</div>'; return; }
    let h = '<div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;">'
          + '<span style="font-size:13.5px;font-weight:700;color:var(--text-secondary);">'+esc(date)+'</span>'
          + '<button class="bk-btn" type="button" style="padding:3px 9px;font-size:13px;" onclick="clsAttBulk(\'present\')"><i class="ri-user-follow-line"></i> All Present</button>'
          + '<button class="bk-btn" type="button" style="padding:3px 9px;font-size:13px;" onclick="clsAttBulk(\'absent\')"><i class="ri-user-unfollow-line"></i> All Absent</button>'
          + '</div>';
    if (!d.students.length) { b.innerHTML = h + '<div style="font-size:14.5px;color:var(--text-secondary);">No enrolled students.</div>'; return; }
    h += '<form id="clsAttForm" onsubmit="return clsSaveAtt(event,'+classId+',\''+date+'\')">';
    d.students.forEach(s => {
      const v = s.status || 'absent';
      h += '<div style="display:flex;align-items:center;gap:8px;padding:5px 0;border-bottom:1px solid var(--border-subtle);">'
         + '<span style="flex:1;font-size:14.5px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">'+esc(s.name)+'</span>'
         + '<select data-sid="'+s.id+'" class="att-sel" style="padding:4px 7px;border:1px solid var(--border-field);border-radius:8px;font-size:14px;font-family:inherit;background:var(--bg-field);color:var(--text-primary);min-width:88px;">'
         + ['present','absent','late','excused'].map(st => '<option value="'+st+'"'+(st===v?' selected':'')+'>'+st.charAt(0).toUpperCase()+st.slice(1)+'</option>').join('')
         + '</select></div>';
    });
    h += '<button class="bk-btn primary full" style="margin-top:10px;">Save Attendance ('+d.students.length+' students)</button>'
       + '<div class="bk-msg" id="clsAttMsg"></div></form>';
    b.innerHTML = h;
  };

  window.clsAttBulk = function (status) {
    document.querySelectorAll('#clsAttForm .att-sel').forEach(s => s.value = status);
  };

  window.clsSaveAtt = async function (e, classId, date) {
    e.preventDefault();
    const statuses = [...document.querySelectorAll('#clsAttForm .att-sel')].map(s => ({
      student_id: parseInt(s.dataset.sid, 10), status: s.value, note: ''
    }));
    if (!statuses.length) { msg('clsAttMsg', false, 'No students.'); return false; }
    const r = await post('/save-attendance', {class_id: classId, date: date, statuses: JSON.stringify(statuses)});
    msg('clsAttMsg', r.ok, r.msg);
    if (r.ok) setTimeout(() => openClassDrawer(classId, date, ''), 1400);
    return false;
  };

  // ── Inline Product Assignment ──────────────────────────────────────
  window.clsLoadProds = async function () {
    const b = document.getElementById('clsProdBody');
    if (!b || b._loaded) return; b._loaded = true;
    const roster  = _cls ? _cls.roster : [];
    const classId = _cls ? _cls.id : 0;
    let d;
    try { d = await fetch(BASE + '/tenant-products', {headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()); }
    catch(e) { b.innerHTML = '<div style="color:var(--text-danger);">Failed to load.</div>'; return; }
    if (!d.ok || !d.products.length) { b.innerHTML = '<div style="font-size:14.5px;color:var(--text-secondary);">No active products found.</div>'; return; }
    let h = '<form id="clsProdForm" onsubmit="return clsAssignProd(event,'+classId+')">'
          + '<label style="display:block;font-size:14px;font-weight:700;color:var(--text-secondary);margin:8px 0 4px;">School Resource</label>'
          + '<select name="product_id" required style="width:100%;padding:7px 10px;border:1px solid var(--border-field);border-radius:9px;font-size:15px;font-family:inherit;background:var(--bg-field);color:var(--text-primary);">'
          + '<option value="">Select product…</option>'
          + d.products.map(p => '<option value="'+p.id+'">'+esc(p.name)+' ('+p.kind+', $'+p.price.toFixed(2)+')</option>').join('')
          + '</select>'
          + '<label style="display:block;font-size:14px;font-weight:700;color:var(--text-secondary);margin:8px 0 4px;">Students</label>'
          + '<label style="display:flex;align-items:center;gap:8px;padding:3px 0;font-size:14.5px;font-weight:700;cursor:pointer;">'
          + '<input type="radio" name="target" value="all" checked> All enrolled students</label>';
    if (roster.length) {
      h += '<label style="display:flex;align-items:center;gap:8px;padding:3px 0;font-size:14.5px;font-weight:700;cursor:pointer;">'
         + '<input type="radio" name="target" value="selected"> Select individually</label>'
         + '<div id="clsProdStudents" style="display:none;padding:4px 0;">';
      roster.forEach(s => {
        h += '<label style="display:flex;align-items:center;gap:8px;padding:2px 0;font-size:14px;cursor:pointer;">'
           + '<input type="checkbox" name="student_ids[]" value="'+s.id+'"> '+esc(s.name)+'</label>';
      });
      h += '</div>';
    }
    h += '<input name="notes" placeholder="Optional note (e.g. costume for recital)…" style="width:100%;padding:7px 10px;border:1px solid var(--border-field);border-radius:9px;font-size:15px;font-family:inherit;background:var(--bg-field);color:var(--text-primary);margin-top:8px;box-sizing:border-box;">'
       + '<button class="bk-btn primary full" style="margin-top:10px;">Assign School Resource</button>'
       + '<div class="bk-msg" id="clsProdMsg"></div></form>';
    b.innerHTML = h;
    b.querySelectorAll('input[name="target"]').forEach(radio => radio.addEventListener('change', () => {
      const sel = b.querySelector('#clsProdStudents');
      if (sel) sel.style.display = (b.querySelector('input[name="target"]:checked').value === 'selected') ? 'block' : 'none';
    }));
  };

  window.clsAssignProd = async function (e, classId) {
    e.preventDefault();
    const fd = new FormData(e.target);
    if (fd.get('target') === 'selected' && !e.target.querySelectorAll('input[name="student_ids[]"]:checked').length) {
      msg('clsProdMsg', false, 'Select at least one student.'); return false;
    }
    fd.append('class_id', classId);
    let r;
    try { r = await fetch(BASE + '/assign-product', {method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'}}).then(res=>res.json()); }
    catch(ex) { r = {ok:false, msg:'Network error'}; }
    msg('clsProdMsg', r.ok, r.msg);
    return false;
  };

  // ── Inline Event Assignment ────────────────────────────────────────
  window.clsLoadEvts = async function () {
    const b = document.getElementById('clsEvtBody');
    if (!b || b._loaded) return; b._loaded = true;
    const roster  = _cls ? _cls.roster : [];
    const classId = _cls ? _cls.id : 0;
    let d;
    try { d = await fetch(BASE + '/tenant-events', {headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()); }
    catch(e) { b.innerHTML = '<div style="color:var(--text-danger);">Failed to load.</div>'; return; }
    if (!d.ok || !d.events.length) { b.innerHTML = '<div style="font-size:14.5px;color:var(--text-secondary);">No upcoming events found.</div>'; return; }
    let h = '<form id="clsEvtForm" onsubmit="return clsAssignEvt(event,'+classId+')">'
          + '<label style="display:block;font-size:14px;font-weight:700;color:var(--text-secondary);margin:8px 0 4px;">Event</label>'
          + '<select name="event_id" required style="width:100%;padding:7px 10px;border:1px solid var(--border-field);border-radius:9px;font-size:15px;font-family:inherit;background:var(--bg-field);color:var(--text-primary);">'
          + '<option value="">Select event…</option>'
          + d.events.map(ev => '<option value="'+ev.id+'">'+esc(ev.name)+' — '+fmtDate(ev.date)+'</option>').join('')
          + '</select>'
          + '<label style="display:block;font-size:14px;font-weight:700;color:var(--text-secondary);margin:8px 0 4px;">Students</label>'
          + '<label style="display:flex;align-items:center;gap:8px;padding:3px 0;font-size:14.5px;font-weight:700;cursor:pointer;">'
          + '<input type="radio" name="target" value="all" checked> All enrolled students</label>';
    if (roster.length) {
      h += '<label style="display:flex;align-items:center;gap:8px;padding:3px 0;font-size:14.5px;font-weight:700;cursor:pointer;">'
         + '<input type="radio" name="target" value="selected"> Select individually</label>'
         + '<div id="clsEvtStudents" style="display:none;padding:4px 0;">';
      roster.forEach(s => {
        h += '<label style="display:flex;align-items:center;gap:8px;padding:2px 0;font-size:14px;cursor:pointer;">'
           + '<input type="checkbox" name="student_ids[]" value="'+s.id+'"> '+esc(s.name)+'</label>';
      });
      h += '</div>';
    }
    h += '<button class="bk-btn primary full" style="margin-top:10px;">Assign to Event</button>'
       + '<div class="bk-msg" id="clsEvtMsg"></div></form>';
    b.innerHTML = h;
    b.querySelectorAll('input[name="target"]').forEach(radio => radio.addEventListener('change', () => {
      const sel = b.querySelector('#clsEvtStudents');
      if (sel) sel.style.display = (b.querySelector('input[name="target"]:checked').value === 'selected') ? 'block' : 'none';
    }));
  };

  window.clsAssignEvt = async function (e, classId) {
    e.preventDefault();
    const fd = new FormData(e.target);
    if (fd.get('target') === 'selected' && !e.target.querySelectorAll('input[name="student_ids[]"]:checked').length) {
      msg('clsEvtMsg', false, 'Select at least one student.'); return false;
    }
    fd.append('class_id', classId);
    let r;
    try { r = await fetch(BASE + '/assign-event', {method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'}}).then(res=>res.json()); }
    catch(ex) { r = {ok:false, msg:'Network error'}; }
    msg('clsEvtMsg', r.ok, r.msg);
    return false;
  };

  // ── Session Notes ──────────────────────────────────────────────────
  window.clsLoadNotes = async function (classId, date) {
    const b = document.getElementById('clsNotesBody');
    if (!b) return;
    let d;
    try { d = await fetch(BASE + '/session-notes/' + classId + '?date=' + date, {headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()); }
    catch(e) { b.innerHTML = '<div style="color:var(--text-danger);">Failed to load.</div>'; return; }
    if (!d.ok) { b.innerHTML = '<div style="color:var(--text-danger);">'+esc(d.msg)+'</div>'; return; }
    if (!d.notes.length) { b.innerHTML = '<div style="font-size:14px;color:var(--text-faint);font-style:italic;">No notes for this session yet.</div>'; return; }
    b.innerHTML = d.notes.map(n =>
      '<div style="padding:6px 0;border-bottom:1px solid var(--border-subtle);">'
      + '<div style="font-size:14.5px;color:var(--text-body);">'+esc(n.note)+'</div>'
      + '<div style="font-size:12.5px;color:var(--text-secondary);margin-top:2px;">'+esc(n.author)+' · '+esc(n.created_at)+'</div>'
      + '</div>'
    ).join('');
  };

  window.clsSaveNote = async function (e, classId, date) {
    e.preventDefault();
    const noteEl = document.getElementById('clsNoteInput');
    const note   = noteEl ? noteEl.value.trim() : '';
    if (!note) { msg('clsNoteMsg', false, 'Note cannot be empty.'); return false; }
    const r = await post('/save-note', {class_id: classId, date: date, note: note});
    msg('clsNoteMsg', r.ok, r.msg);
    if (r.ok) { if (noteEl) noteEl.value = ''; clsLoadNotes(classId, date); }
    return false;
  };

  // per-occurrence: move this ONE session to a new date/time/location (recurring schedule untouched)
  window.clsResched = async function (e, id, occ) { e.preventDefault(); const f = e.target;
    if (f.end.value <= f.start.value) { msg('clsReschedMsg', false, 'End must be after start.'); return false; }
    const r = await post('/class-session-reschedule', {classId:id, originalDate:occ, newDate:f.newDate.value,
      startTime:f.start.value, endTime:f.end.value, location_id:(f.location_id?f.location_id.value:''), reason:f.reason.value});
    msg('clsReschedMsg', r.ok, r.msg); if (r.ok) setTimeout(() => location.reload(), 1200); return false; };

  // per-occurrence: cancel just this session
  window.clsSessCancel = async function (e, id, occ) { e.preventDefault(); const f = e.target;
    if (!f.reason.value) { msg('clsSessCancelMsg', false, 'Pick a reason.'); return false; }
    const r = await post('/class-session-cancel', {classId:id, originalDate:occ, reason:f.reason.value});
    msg('clsSessCancelMsg', r.ok, r.msg); if (r.ok) setTimeout(() => location.reload(), 1200); return false; };

  // add an extra makeup session, not tied to any missed date
  window.clsMakeup = async function (e, id) { e.preventDefault(); const f = e.target;
    if (f.end.value <= f.start.value) { msg('clsMakeupMsg', false, 'End must be after start.'); return false; }
    const r = await post('/class-session-makeup', {classId:id, date:f.date.value, startTime:f.start.value, endTime:f.end.value,
      location_id:(f.location_id?f.location_id.value:''), reason:f.reason.value});
    msg('clsMakeupMsg', r.ok, r.msg); if (r.ok) setTimeout(() => location.reload(), 1200); return false; };

  // ── M006: Change Teacher ──────────────────────────────────────────
  let _teachersCache = null;

  window.clsLoadTeachers = async function () {
    const sel = document.getElementById('clsTeacherSel');
    if (!sel || sel._loaded) return;
    sel._loaded = true;
    if (_teachersCache) { renderTeacherOpts(sel, _teachersCache); return; }
    let d;
    try { d = await fetch(BASE + '/tenant-teachers', {headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()); }
    catch(e) { sel.innerHTML = '<option value="">Failed to load</option>'; return; }
    _teachersCache = d.ok ? d.teachers : [];
    renderTeacherOpts(sel, _teachersCache);
  };

  function renderTeacherOpts(sel, teachers) {
    if (!teachers.length) { sel.innerHTML = '<option value="">No active teachers found</option>'; return; }
    sel.innerHTML = '<option value="">Select replacement teacher…</option>'
      + teachers.map(t => `<option value="${t.id}">${esc(t.name)}</option>`).join('');
  }

  window.clsChangeTeacher = async function (e, id, occ) {
    e.preventDefault(); const f = e.target;
    const tid = f.teacher_id ? f.teacher_id.value : '';
    if (!tid) { msg('clsChgTeacherMsg', false, 'Select a teacher.'); return false; }
    const r = await post('/class-session-change-teacher', {classId:id, originalDate:occ, teacher_id:tid, reason:f.reason?f.reason.value:''});
    msg('clsChgTeacherMsg', r.ok, r.msg);
    if (r.ok) setTimeout(() => openClassDrawer(id, occ, ''), 1400);
    return false;
  };

  // ── M006: Change Room ─────────────────────────────────────────────
  window.clsChangeRoom = async function (e, id, occ) {
    e.preventDefault(); const f = e.target;
    const rid = f.room_id ? f.room_id.value : '';
    if (!rid) { msg('clsChgRoomMsg', false, 'Select a room.'); return false; }
    const r = await post('/class-session-change-room', {classId:id, originalDate:occ, room_id:rid, reason:f.reason?f.reason.value:''});
    msg('clsChgRoomMsg', r.ok, r.msg);
    if (r.ok) setTimeout(() => openClassDrawer(id, occ, ''), 1400);
    return false;
  };

  // ── M006: Session Timeline ────────────────────────────────────────
  window.clsLoadTimeline = async function (classId, date) {
    const b = document.getElementById('clsTimelineBody');
    if (!b || b._loaded) return;
    b._loaded = true;
    b.innerHTML = '<div style="padding:10px 0;color:var(--text-secondary);font-size:14.5px;">Loading timeline…</div>';
    let d;
    try { d = await fetch(BASE + '/session-timeline/' + classId + '?date=' + date, {headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()); }
    catch(e) { b.innerHTML = '<div style="color:var(--text-danger);">Failed to load.</div>'; return; }
    if (!d.ok || !d.timeline.length) { b.innerHTML = '<div style="font-size:14.5px;color:var(--text-secondary);font-style:italic;">No timeline events found.</div>'; return; }
    b.innerHTML = d.timeline.map(ev => {
      const dotStyle = `background:${ev.color}22;color:${ev.color};`;
      const timeStr  = ev.date ? String(ev.date).slice(0,16).replace('T',' ') : '';
      return `<div class="tl-item">
        <div class="tl-dot" style="${dotStyle}"><i class="${esc(ev.icon)}"></i></div>
        <div class="tl-body">
          <div class="tl-title">${esc(ev.title)}</div>
          ${ev.body ? `<div class="tl-sub">${esc(ev.body)}</div>` : ''}
          ${ev.meta ? `<div class="tl-meta">${ev.meta}</div>` : ''}
        </div>
        ${timeStr ? `<div class="tl-time">${esc(timeStr.slice(5,16))}</div>` : ''}
      </div>`;
    }).join('');
  };

  document.addEventListener('click', function (e) { const el = e.target.closest('.cls-click'); if (!el) return;
    e.preventDefault();
    openClassDrawer(el.dataset.clsref, el.dataset.occ || '', el.dataset.session || '');
  });
})();
</script>
<?php endif; ?>

<?= $this->endSection() ?>
