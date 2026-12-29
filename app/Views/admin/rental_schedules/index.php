<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Rental Schedules — weekly studio allocation.
 *
 * Presentation only: every URL, form action, CSRF field, scope rule and permission check below is the one the
 * controller/model already enforce. The week timetable and the list are BOTH built from $schedules (the
 * filtered, scoped result set), so the Studio/Status filters now apply to both views.
 */
$role        = session()->get('user_role');
$isAffiliate = $role === 'affiliate_admin';
$canApprove  = in_array($role, ['super_admin', 'school_admin'], true);

// An affiliate cannot change or remove a slot that belongs to its rental AGREEMENT
// schedule (server-enforced in RentalSchedules::edit/update/delete) — don't offer the buttons.
$slotLocked = static fn (array $r): bool => $isAffiliate && ($r['origin'] ?? 'booking') === 'agreement';

$dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$dayAbbr  = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

$mins   = static fn (string $t): int => ((int) substr($t, 0, 2)) * 60 + (int) substr($t, 3, 2);
$fmtT   = static fn (string $t): string => date('g:i A', strtotime($t));
$fmtTn  = static fn (string $t): string => str_replace(' ', '&nbsp;', date('g:i A', strtotime($t)));   // wraps only after the dash, never inside "11:00 AM"
$fmtDur = static function (int $m): string {
    $h = intdiv($m, 60); $r = $m % 60;
    return $h && $r ? "{$h}h {$r}m" : ($h ? "{$h}h" : "{$r}m");
};
$skey   = static fn ($s): string => $s === 'active' ? 'active' : ($s === 'pending_approval' ? 'pending' : 'inactive');
$slabel = static fn ($s): string => ucfirst(str_replace('_', ' ', (string) $s));
$sshort = static fn ($s): string => $s === 'pending_approval' ? 'Pending' : ucfirst((string) $s);
$fv     = static fn ($v): string => is_scalar($v) ? (string) $v : '';   // filters may arrive as arrays (?status[]=x) — never render them raw

// [start, end] in minutes; a slot that ends at/before it starts is drawn as a short block, midnight end = 24:00
$span = static function (array $r) use ($mins): array {
    $st = $mins((string) $r['start_time']); $en = $mins((string) $r['end_time']);
    if ($en <= $st) { $en = $en === 0 ? 1440 : $st + 30; }
    return [$st, min($en, 1440)];
};

// ── group by weekday + lay overlapping slots side by side ────────────────
$byDay = array_fill(0, 7, []);
foreach ($schedules as $s) {
    $d = (int) $s['day_of_week'];
    if ($d >= 0 && $d <= 6) { $byDay[$d][] = $s; }
}
$minS = 1440; $maxE = 0;
foreach ($byDay as $d => $list) {
    $placed = []; $cluster = []; $laneEnds = []; $clusterEnd = -1;
    foreach ($list as $s) {
        [$st, $en] = $span($s);
        if ($cluster && $st >= $clusterEnd) {
            foreach ($cluster as $c) { $c['_lanes'] = count($laneEnds); $placed[] = $c; }
            $cluster = []; $laneEnds = []; $clusterEnd = -1;
        }
        $lane = count($laneEnds);
        foreach ($laneEnds as $i => $e) { if ($e <= $st) { $lane = $i; break; } }
        $laneEnds[$lane] = $en;
        $clusterEnd      = max($clusterEnd, $en);
        $cluster[]       = $s + ['_st' => $st, '_en' => $en, '_lane' => $lane];
        $minS = min($minS, $st); $maxE = max($maxE, $en);
    }
    foreach ($cluster as $c) { $c['_lanes'] = count($laneEnds); $placed[] = $c; }
    $byDay[$d] = $placed;
}

// visible hour range = the data's own range, never shorter than 8 h
if ($schedules) {
    $g0 = intdiv($minS, 60); $g1 = (int) ceil($maxE / 60);
    if ($g1 - $g0 < 8) { $g1 = min(24, $g0 + 8); $g0 = max(0, $g1 - 8); }
} else {
    $g0 = 8; $g1 = 18;
}
$rows      = $g1 - $g0;
$hpx       = $rows > 12 ? 52 : 64;
$todayDow  = (int) date('w');
$nowM      = (int) date('G') * 60 + (int) date('i');
$showNow   = $nowM >= $g0 * 60 && $nowM <= $g1 * 60;

// ── filters: only the ones the USER chose (the affiliate role's own id is forced by scope, not a filter) ──
$fAff = (!empty($affiliates) && !empty($filters['affiliate_id'])) ? $fv($filters['affiliate_id']) : '';
$fLoc = !empty($filters['location_id']) ? $fv($filters['location_id']) : '';
$fSt  = !empty($filters['status'])      ? $fv($filters['status'])      : '';
$curFilters = ['affiliate_id' => $fAff, 'location_id' => $fLoc, 'status' => $fSt];
$urlWithout = static function (string $drop) use ($curFilters): string {
    $keep = array_filter(array_diff_key($curFilters, [$drop => 1]), static fn ($v) => $v !== '');
    return base_url('admin/rental-schedules') . ($keep ? '?' . http_build_query($keep) : '');
};
$nameOf = static function (array $list, string $id): string {
    foreach ($list as $row) { if ((string) $row['id'] === $id) { return (string) $row['name']; } }
    return '#' . $id;
};
$chips = [];
if ($fAff !== '') { $chips[] = ['Affiliate', $nameOf($affiliates ?? [], $fAff), $urlWithout('affiliate_id')]; }
if ($fLoc !== '') { $chips[] = ['Studio',    $nameOf($locations ?? [], $fLoc),  $urlWithout('location_id')]; }
if ($fSt  !== '') { $chips[] = ['Status',    $fSt === 'pending_approval' ? 'Pending' : ucfirst($fSt), $urlWithout('status')]; }
$activeFilterCount = count($chips);

$hasAnyLocked = false;
foreach ($schedules as $s) { if ($slotLocked($s)) { $hasAnyLocked = true; break; } }

// per-slot action buttons (edit / approve / delete) — identical rules to before
$renderActions = static function (array $s) use ($slotLocked, $canApprove): string {
    $id  = (int) $s['id'];
    $out = '';
    if (!$slotLocked($s)) {
        $out .= '<a href="' . base_url('admin/rental-schedules/edit/' . $id) . '" class="rsx-ico rsx-ico-edit" title="Edit slot" aria-label="Edit slot"><i class="ri-edit-line"></i><span class="rsx-ico-lbl">Edit</span></a>';
    }
    if ($s['status'] === 'pending_approval' && $canApprove) {
        $out .= '<form method="POST" action="' . base_url('admin/rental-schedules/approve/' . $id) . '" class="rsx-inline">' . csrf_field()
              . '<button type="submit" class="rsx-ico rsx-ico-ok" title="Approve slot" aria-label="Approve slot"><i class="ri-check-line"></i><span class="rsx-ico-lbl">Approve</span></button></form>';
    }
    if (!$slotLocked($s)) {
        $out .= '<form method="POST" action="' . base_url('admin/rental-schedules/delete/' . $id) . '" class="rsx-inline" onsubmit="return confirm(\'Remove this slot?\')">' . csrf_field()
              . '<button type="submit" class="rsx-ico rsx-ico-del" title="Remove slot" aria-label="Remove slot"><i class="ri-delete-bin-line"></i><span class="rsx-ico-lbl">Remove</span></button></form>';
    }
    return $out;
};
?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
/* ═══ Rental Schedules — every rule is prefixed rsx- so nothing leaks into (or is clobbered by) other pages ═══ */
.rsx, .rsx-dr-bg { --rsx-a:#0284c7; --rsx-a2:#38bdf8; --rsx-link:#0369a1; --rsx-shadow:0 8px 28px rgba(2,132,199,.28); }
html[data-bs-theme="dark"] .rsx, html[data-bs-theme="dark"] .rsx-dr-bg { --rsx-link:#7dd3fc; }
.pg.rsx { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:var(--bg-primary); min-height:100vh; padding:22px 24px 60px; color:var(--text-primary); }
.rsx *, .rsx *::before, .rsx *::after, .rsx-dr-bg *, .rsx-dr-bg *::before, .rsx-dr-bg *::after { box-sizing:border-box; }
.rsx-inline { display:inline-flex; margin:0; }

/* ── header ─────────────────────────────────────────────── */
.rsx-hd { display:flex; align-items:flex-end; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:20px; }
.rsx-title { font-size:28px; font-weight:800; letter-spacing:-.02em; line-height:1.15; margin:0; color:var(--text-primary); display:flex; align-items:center; gap:10px; }
.rsx-sub { font-size:15.5px; color:var(--text-body); margin:6px 0 0; }
.rsx-hd-actions { display:flex; gap:10px; flex-wrap:wrap; }
.rsx-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:42px; padding:0 18px; border-radius:12px; border:1px solid var(--border-color); background:var(--bg-card); color:var(--text-primary); font:inherit; font-size:15.5px; font-weight:700; text-decoration:none; cursor:pointer; white-space:nowrap; transition:transform .15s, box-shadow .15s, border-color .15s, background .15s, color .15s; }
.rsx-btn:hover { border-color:var(--rsx-a); color:var(--rsx-link); }
.rsx-btn i { font-size:19px; }
.rsx-btn-primary { border-color:transparent; color:#fff; background:var(--accent-grad); box-shadow:0 6px 18px rgba(2,132,199,.28); }
.rsx-btn-primary:hover { color:#fff; border-color:transparent; transform:translateY(-1px); box-shadow:var(--rsx-shadow); }
.rsx-btn:focus-visible, .rsx-seg button:focus-visible, .rsx-ico:focus-visible, .rsx-slot:focus-visible { outline:2px solid var(--rsx-a); outline-offset:2px; }

/* ── stat strip ─────────────────────────────────────────── */
.rsx-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); background:var(--bg-card); border:1px solid var(--border-color); border-radius:18px; box-shadow:var(--shadow-card); margin-bottom:18px; overflow:hidden; }
.rsx-stat { display:flex; align-items:center; gap:14px; padding:18px 20px; color:inherit; text-decoration:none; min-width:0; }
.rsx-stat + .rsx-stat { border-left:1px solid var(--border-color); }
a.rsx-stat:hover { background:var(--bg-hover); }
.rsx-stat-ic { width:44px; height:44px; flex:none; border-radius:13px; display:grid; place-items:center; font-size:23px; }
.rsx-stat-ic.purple { background:var(--ic-purple); color:var(--accent); }
.rsx-stat-ic.blue   { background:var(--ic-blue);   color:var(--color-info); }
.rsx-stat-ic.amber  { background:var(--ic-amber);  color:var(--color-warning); }
.rsx-stat-ic.teal   { background:var(--ic-teal);   color:#0891b2; }
.rsx-stat-val { font-size:28px; font-weight:800; letter-spacing:-.02em; line-height:1; color:var(--text-primary); }
.rsx-stat-lbl { font-size:13px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--text-primary); margin-top:6px; }
.rsx-stat-sub { font-size:13.5px; color:var(--text-body); margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.rsx-stat.is-alert .rsx-stat-sub { color:var(--text-warning); font-weight:700; }

/* ── toolbar ────────────────────────────────────────────── */
.rsx-bar { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:12px; }
.rsx-seg { display:inline-flex; padding:4px; gap:2px; background:var(--bg-card); border:1px solid var(--border-color); border-radius:13px; }
.rsx-seg button { display:inline-flex; align-items:center; gap:7px; height:34px; padding:0 14px; border:0; border-radius:9px; background:transparent; color:var(--text-body); font:inherit; font-size:15px; font-weight:700; cursor:pointer; transition:background .15s, color .15s; }
.rsx-seg button:hover { color:var(--text-primary); }
.rsx-seg button[aria-selected="true"] { background:var(--accent-grad); color:#fff; box-shadow:0 4px 12px rgba(2,132,199,.25); }
.rsx-search { position:relative; flex:1 1 220px; max-width:380px; }
.rsx-search i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--text-body); font-size:18px; pointer-events:none; }
.rsx-search input { width:100%; height:42px; padding:0 14px 0 40px; border-radius:12px; border:1px solid var(--border-color); background:var(--bg-card); color:var(--text-primary); font:inherit; font-size:15.5px; }
.rsx-search input::placeholder { color:var(--text-body); opacity:.7; }
.rsx-search input:focus { outline:none; border-color:var(--rsx-a); box-shadow:0 0 0 3px rgba(2,132,199,.16); }
.rsx-bar-gap { flex:1 1 0; }
.rsx-fbtn-n { min-width:20px; height:20px; padding:0 6px; border-radius:99px; background:var(--rsx-a); color:#fff; font-size:13px; font-weight:800; display:inline-grid; place-items:center; }

.rsx-meta { display:flex; align-items:center; justify-content:space-between; gap:12px 20px; flex-wrap:wrap; margin-bottom:14px; min-height:26px; }
.rsx-chips { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.rsx-chip { display:inline-flex; align-items:center; gap:6px; padding:4px 6px 4px 12px; border-radius:99px; background:var(--bg-info); color:var(--text-info); font-size:14px; font-weight:700; text-decoration:none; }
.rsx-chip em { font-style:normal; font-weight:600; opacity:.75; }
.rsx-chip span { width:20px; height:20px; border-radius:50%; display:grid; place-items:center; font-size:15px; background:rgba(2,132,199,.14); }
.rsx-chip:hover span { background:var(--rsx-a); color:#fff; }
.rsx-clear { font-size:14px; font-weight:700; color:var(--rsx-link); text-decoration:none; }
.rsx-clear:hover { text-decoration:underline; }
.rsx-legend { display:flex; gap:16px; flex-wrap:wrap; font-size:14px; font-weight:600; color:var(--text-body); margin-left:auto; }
.rsx-legend span { display:inline-flex; align-items:center; gap:6px; }
.rsx-legend span::before { content:''; width:10px; height:10px; border-radius:3px; background:var(--c); }
.rsx-legend .is-active   { --c:var(--color-info); }
.rsx-legend .is-pending  { --c:var(--color-warning); }
.rsx-legend .is-inactive { --c:#94a3b8; }
.rsx-legend .is-lock::before { display:none; }
.rsx-legend .is-lock i { font-size:15px; }

/* ── week: agenda by default, true timetable when the container is wide ─────────── */
.rsx-week, .rsx-list { container-type:inline-size; }
.rsx-week { container-name:rsxw; }
.rsx-list { container-name:rsxl; }
.rsx-grid { display:flex; flex-direction:column; gap:14px; }
.rsx-gutter { display:none; }
.rsx-col { background:var(--bg-card); border:1px solid var(--border-color); border-radius:18px; box-shadow:var(--shadow-card); overflow:hidden; }
.rsx-colhd { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:13px 16px; background:var(--bg-card-2); border-bottom:1px solid var(--border-color); }
.rsx-col.is-empty .rsx-colhd { border-bottom:0; }
.rsx-dname { font-size:16px; font-weight:800; letter-spacing:.02em; color:var(--text-primary); display:flex; align-items:center; gap:8px; }
.rsx-dname .d-abbr { display:none; }
.rsx-today { font-size:11.5px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; padding:2px 7px; border-radius:99px; background:rgba(255,255,255,.22); color:#fff; }
.rsx-dmeta { font-size:13.5px; font-weight:700; color:var(--text-body); display:flex; gap:6px; align-items:center; white-space:nowrap; }
.rsx-searching .rsx-dhrs, .rsx-searching .rsx-dsep { display:none; }
.rsx-col.is-today .rsx-colhd { background:linear-gradient(135deg,var(--rsx-a),var(--rsx-a2)); border-bottom-color:transparent; }
.rsx-col.is-today .rsx-dname, .rsx-col.is-today .rsx-dmeta { color:#fff; }
.rsx-track { display:flex; flex-direction:column; gap:10px; padding:12px; position:relative; }
.rsx-col.is-empty .rsx-track { padding:0; }
.rsx-col-empty { display:none; padding:12px 16px 14px; font-size:14.5px; color:var(--text-body); }
.rsx-col.is-empty .rsx-col-empty { display:block; }
.rsx-now { display:none; }

/* slot — agenda card by default */
.rsx-slot { --c:var(--color-info); --bg:var(--bg-info); position:relative; display:flex; flex-direction:column; gap:6px; padding:12px 14px 12px 14px; border-radius:14px; background:var(--bg); border-left:4px solid var(--c); min-width:0; transition:box-shadow .15s, transform .15s; }
.rsx-slot.is-pending  { --c:var(--color-warning); --bg:var(--bg-warning); }
.rsx-slot.is-inactive { --c:#94a3b8; --bg:var(--bg-card-2); background-image:repeating-linear-gradient(135deg,transparent 0 9px,rgba(148,163,184,.13) 9px 18px); }
.rsx-slot.is-inactive .rsx-slot-title, .rsx-slot.is-inactive .rsx-slot-time { opacity:.75; }
.rsx-slot:hover { box-shadow:0 6px 18px rgba(15,23,42,.10); }
.rsx-slot-top { display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; }
.rsx-slot-time { font-size:15px; font-weight:800; color:var(--text-primary); white-space:nowrap; }
.rsx-dur { font-size:13px; font-weight:700; color:var(--text-body); margin-left:6px; }
.rsx-slot-title { font-size:15px; font-weight:700; color:var(--text-primary); line-height:1.3; word-break:break-word; display:flex; align-items:center; gap:6px; }
.rsx-slot-title .ri-lock-2-line { font-size:15px; color:var(--text-body); flex:none; }
.rsx-slot-meta { display:flex; flex-wrap:wrap; gap:4px 12px; font-size:14px; color:var(--text-body); }
.rsx-slot-meta span { display:inline-flex; align-items:center; gap:5px; min-width:0; }
.rsx-slot-meta .is-none { font-style:italic; opacity:.8; }
.rsx-slot-actions { display:flex; gap:6px; flex-wrap:wrap; padding-top:8px; margin-top:2px; border-top:1px dashed rgba(100,116,139,.35); }
.rsx-slot-note { font-size:13.5px; color:var(--text-body); padding-top:8px; margin-top:2px; border-top:1px dashed rgba(100,116,139,.35); display:flex; align-items:center; gap:6px; }

.rsx-sico { display:none; color:var(--c); }
.rsx-pill { display:inline-flex; align-items:center; gap:5px; padding:2px 9px; border-radius:99px; font-size:12.5px; font-weight:800; letter-spacing:.04em; text-transform:uppercase; white-space:nowrap; line-height:1.5; }
.rsx-pill::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; }
.rsx-pill.is-active   { background:rgba(2,132,199,.14);  color:var(--text-info); }
.rsx-pill.is-pending  { background:rgba(217,119,6,.16);  color:var(--text-warning); }
.rsx-pill.is-inactive { background:rgba(100,116,139,.16); color:var(--text-body); }

.rsx-ico { display:inline-flex; align-items:center; justify-content:center; gap:6px; height:30px; min-width:30px; padding:0 9px; border-radius:9px; border:0; font:inherit; font-size:14px; font-weight:700; cursor:pointer; text-decoration:none; transition:background .15s, color .15s, transform .15s; }
.rsx-ico i { font-size:17px; }
.rsx-ico:hover { transform:translateY(-1px); }
.rsx-ico-edit { background:var(--bg-info);    color:var(--text-info); }
.rsx-ico-ok   { background:var(--bg-success); color:var(--text-success); }
.rsx-ico-del  { background:var(--bg-danger);  color:var(--text-danger); }
.rsx-ico-edit:hover { background:var(--color-info);    color:#fff; }
.rsx-ico-ok:hover   { background:var(--color-success); color:#fff; }
.rsx-ico-del:hover  { background:var(--color-danger);  color:#fff; }

@container rsxw (min-width:900px) {
  .rsx-grid { display:grid; grid-template-columns:60px repeat(7,minmax(0,1fr)); gap:0; background:var(--bg-card); border:1px solid var(--border-color); border-radius:20px; box-shadow:var(--shadow-card); overflow:hidden; }
  .rsx-gutter { display:block; }
  .rsx-gutter-hd { height:60px; background:var(--bg-card-2); border-bottom:1px solid var(--border-color); }
  .rsx-gutter-track { position:relative; height:calc(var(--rows) * var(--hpx) * 1px); }
  .rsx-gutter-track span { position:absolute; right:10px; top:calc(var(--i) * var(--hpx) * 1px); transform:translateY(-50%); font-size:13px; font-weight:700; color:var(--text-body); white-space:nowrap; }
  .rsx-gutter-track span:first-child { transform:none; top:6px; }
  .rsx-col { background:transparent; border:0; border-left:1px solid var(--border-color); border-radius:0; box-shadow:none; display:flex; flex-direction:column; min-width:0; }
  .rsx-colhd { height:60px; flex-direction:column; align-items:flex-start; justify-content:center; gap:3px; padding:0 12px; border-bottom:1px solid var(--border-color) !important; }
  .rsx-dname .d-full { display:none; }
  .rsx-dname .d-abbr { display:inline; }
  .rsx-track { display:block; padding:0 !important; height:calc(var(--rows) * var(--hpx) * 1px); background-image:repeating-linear-gradient(to bottom,transparent 0,transparent calc(var(--hpx) * 1px - 1px),var(--border-color) calc(var(--hpx) * 1px - 1px),var(--border-color) calc(var(--hpx) * 1px)); }
  .rsx-col.is-today .rsx-track { background-color:rgba(2,132,199,.05); }
  .rsx-col-empty, .rsx-col.is-empty .rsx-col-empty { display:none; }
  .rsx-now { display:block; position:absolute; left:0; right:0; z-index:4; height:0; top:calc((var(--now) - var(--g0)) * var(--hpx) / 60 * 1px); border-top:2px solid #ef4444; pointer-events:none; }
  .rsx-now::before { content:''; position:absolute; left:-5px; top:-6px; width:10px; height:10px; border-radius:50%; background:#ef4444; }

  .rsx-slot { position:absolute; z-index:2; gap:2px; padding:6px 8px 6px 9px; border-radius:10px; overflow:hidden;
    top:calc((var(--s) - var(--g0)) * var(--hpx) / 60 * 1px + 1px);
    height:calc(var(--d) * var(--hpx) / 60 * 1px - 3px); min-height:26px;
    left:calc(var(--lane) / var(--lanes) * 100% + 3px); width:calc(100% / var(--lanes) - 6px); }
  .rsx-slot:hover, .rsx-slot:focus-within { z-index:5; box-shadow:0 8px 22px rgba(15,23,42,.18); }
  .rsx-slot-top { display:block; }
  .rsx-slot-time { display:block; font-size:13.5px; line-height:1.25; white-space:normal; }
  .rsx-slot .rsx-pill { display:none; }
  .rsx-sico { display:block; position:absolute; bottom:5px; right:6px; font-size:17px; }
  .rsx-slot.is-short { padding-top:4px; padding-bottom:4px; }
  .rsx-slot.is-short .rsx-slot-time { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .rsx-slot.is-short .rsx-slot-actions { top:2px; right:2px; padding:2px; gap:2px; }
  .rsx-slot.is-short .rsx-ico { height:22px; min-width:24px; }
  .rsx-slot.is-short .rsx-slot-title, .rsx-slot.is-short .rsx-slot-meta, .rsx-slot.is-short .rsx-sico { display:none; }
  .rsx-dur { display:none; }
  .rsx-slot-title { font-size:14px; white-space:nowrap; overflow:hidden; }
  .rsx-slot-title > span { overflow:hidden; text-overflow:ellipsis; }
  .rsx-slot-meta { flex-direction:column; flex-wrap:nowrap; font-size:13px; gap:1px; overflow:hidden; white-space:nowrap; }
  .rsx-slot-meta span { overflow:hidden; text-overflow:ellipsis; display:block; }
  .rsx-slot-meta span i { margin-right:3px; }
  .rsx-slot.is-multi { padding:5px 5px 5px 7px; }
  .rsx-slot.is-multi .rsx-slot-time { font-size:12.5px; }
  .rsx-slot.is-multi .rsx-t { display:block; }
  .rsx-slot.is-multi .rsx-dash { display:none; }
  .rsx-slot.is-multi .rsx-slot-meta, .rsx-slot.is-multi .rsx-sico { display:none; }
  .rsx-slot.is-multi .rsx-slot-title { font-size:13px; }
  .rsx-slot-note { display:none; }
  .rsx-slot-actions { position:absolute; top:5px; right:5px; padding:3px; margin:0; gap:3px; border:0; background:var(--bg-card); border-radius:10px; box-shadow:0 4px 14px rgba(15,23,42,.18); opacity:0; pointer-events:none; transition:opacity .12s; }
  .rsx-slot:hover .rsx-slot-actions, .rsx-slot:focus-within .rsx-slot-actions { opacity:1; pointer-events:auto; }
  .rsx-ico { height:26px; min-width:26px; padding:0 6px; }
  .rsx-ico-lbl { display:none; }
}
@container rsxw (max-width:899px) { .rsx-slot-title .ri-lock-2-line { display:none; } }

/* ── list / table ───────────────────────────────────────── */
.rsx-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:20px; box-shadow:var(--shadow-card); overflow:hidden; }
.rsx-tbl { width:100%; border-collapse:separate; border-spacing:0; }
.rsx-tbl th { text-align:left; white-space:nowrap; padding:12px 16px; font-size:12.5px; font-weight:800; letter-spacing:.09em; text-transform:uppercase; color:var(--text-primary); background:var(--bg-card-2); border-bottom:1px solid var(--border-color); }
.rsx-tbl td.c-studio { white-space:nowrap; }
.rsx-tbl td { padding:14px 16px; border-bottom:1px solid var(--border-color); font-size:15px; color:var(--text-body); vertical-align:middle; }
.rsx-tbl tbody tr:last-child td { border-bottom:0; }
.rsx-tbl tbody tr { transition:background .12s; }
.rsx-tbl tbody tr:hover td { background:var(--bg-hover); }
.rsx-dchip { display:inline-grid; place-items:center; min-width:46px; height:30px; padding:0 10px; border-radius:9px; background:var(--bg-card-2); border:1px solid var(--border-color); font-size:14px; font-weight:800; color:var(--text-primary); }
.rsx-dchip.is-today { background:var(--accent-grad); border-color:transparent; color:#fff; }
.rsx-t1 { font-weight:800; color:var(--text-primary); white-space:nowrap; }
.rsx-t2 { font-size:13.5px; color:var(--text-body); margin-top:2px; }
.rsx-who { display:flex; align-items:center; gap:10px; min-width:0; }
.rsx-av { width:32px; height:32px; flex:none; border-radius:10px; display:grid; place-items:center; font-size:14px; font-weight:800; color:#fff; background:var(--accent-grad); }
.rsx-origin { display:inline-block; font-size:12px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; padding:1px 7px; border-radius:6px; background:var(--bg-card-2); border:1px solid var(--border-color); color:var(--text-body); margin-left:6px; vertical-align:1px; }
.rsx-none { color:var(--text-body); opacity:.6; }
.rsx-row-actions { display:flex; gap:6px; align-items:center; }
.rsx-lock { display:inline-flex; align-items:center; gap:6px; font-size:13.5px; color:var(--text-body); }
.rsx-tbl .rsx-ico-lbl { display:none; }

@container rsxl (max-width:820px) {
  .rsx-tbl thead { display:none; }
  .rsx-tbl, .rsx-tbl tbody { display:block; }
  .rsx-tbl tbody tr { display:grid; grid-template-columns:auto 1fr auto; align-items:center; gap:10px 12px; padding:14px 16px; border-bottom:1px solid var(--border-color); }
  .rsx-tbl tbody tr:last-child { border-bottom:0; }
  .rsx-tbl tbody tr:hover td { background:transparent; }
  .rsx-tbl td { display:block; padding:0; border:0; min-width:0; }
  .rsx-tbl td.c-day    { grid-column:1; grid-row:1; }
  .rsx-tbl td.c-time   { grid-column:2; grid-row:1; }
  .rsx-tbl td.c-status { grid-column:3; grid-row:1; text-align:right; white-space:nowrap; }
  .rsx-tbl td.c-time .rsx-t1 { white-space:normal; }
  .rsx-tbl td.c-who    { grid-column:1 / -1; grid-row:2; }
  .rsx-tbl td.c-studio { grid-column:1 / -1; grid-row:3; font-size:14px; white-space:normal; }
  .rsx-tbl td.c-by     { grid-column:1 / -1; grid-row:4; font-size:14px; }
  .rsx-tbl td.c-studio::before { content:'Studio: '; font-weight:800; color:var(--text-primary); }
  .rsx-tbl td.c-by::before { content:'Approved by: '; font-weight:800; color:var(--text-primary); }
  .rsx-tbl td.c-by.is-blank { display:none; }
  .rsx-tbl td.c-act { grid-column:1 / -1; grid-row:5; }
  .rsx-tbl .rsx-ico-lbl { display:inline; }
  .rsx-row-actions { flex-wrap:wrap; }
}

/* ── empty / no-match ───────────────────────────────────── */
.rsx-empty { text-align:center; padding:64px 24px; background:var(--bg-card); border:1.5px dashed var(--border-3); border-radius:20px; }
.rsx-empty-ic { width:68px; height:68px; margin:0 auto 16px; border-radius:20px; display:grid; place-items:center; font-size:34px; color:var(--color-info); background:var(--ic-blue); }
.rsx-empty h3 { font-size:19px; font-weight:800; color:var(--text-primary); margin:0 0 6px; }
.rsx-empty p { font-size:15.5px; color:var(--text-body); margin:0 auto 18px; max-width:420px; }
.rsx-nomatch { display:none; text-align:center; padding:40px 20px; color:var(--text-body); font-size:15.5px; background:var(--bg-card); border:1px dashed var(--border-3); border-radius:16px; margin-top:14px; }
.rsx-nomatch i { display:block; font-size:30px; margin-bottom:6px; color:var(--color-info); }
.rsx-nomatch.is-on { display:block; }
.is-filtered { display:none !important; }

/* ── filter drawer (lives outside .pg — position:fixed must not sit inside a contained ancestor) ── */
.rsx-dr-bg { position:fixed; inset:0; z-index:9999; background:rgba(15,23,42,.5); backdrop-filter:blur(2px); opacity:0; visibility:hidden; transition:opacity .2s, visibility .2s; font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; }
.rsx-dr-bg.is-open { opacity:1; visibility:visible; }
.rsx-dr { position:absolute; top:0; right:0; bottom:0; width:min(440px,100%); display:flex; flex-direction:column; background:var(--bg-card); color:var(--text-primary); box-shadow:var(--shadow-modal); transform:translateX(100%); transition:transform .26s cubic-bezier(.2,.8,.2,1); }
.rsx-dr-bg.is-open .rsx-dr { transform:none; }
.rsx-dr-hd { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:20px 22px; border-bottom:1px solid var(--border-color); }
.rsx-dr-hd h3 { margin:0; font-size:19px; font-weight:800; display:flex; align-items:center; gap:10px; color:var(--text-primary); }
.rsx-dr-hd h3 i { color:var(--rsx-link); }
.rsx-x { width:36px; height:36px; border-radius:10px; border:0; background:var(--bg-card-2); color:var(--text-primary); font-size:22px; cursor:pointer; display:grid; place-items:center; }
.rsx-x:hover { background:var(--bg-hover); }
.rsx-dr form { display:flex; flex-direction:column; flex:1; min-height:0; }
.rsx-dr-body { flex:1; overflow-y:auto; padding:22px; display:flex; flex-direction:column; gap:26px; }
.rsx-fl { display:block; font-size:13px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--text-primary); margin-bottom:10px; }
.rsx-opts { display:flex; flex-wrap:wrap; gap:8px; }
.rsx-opt { position:relative; display:inline-flex; cursor:pointer; }
.rsx-opt input { position:absolute; inset:0; width:100%; height:100%; margin:0; opacity:0; cursor:pointer; }
.rsx-opt span { display:inline-flex; align-items:center; gap:7px; padding:8px 14px; border-radius:10px; border:1.5px solid var(--border-color); background:var(--bg-card-2); color:var(--text-body); font-size:14.5px; font-weight:700; transition:border-color .15s, background .15s, color .15s; }
.rsx-opt:hover span { border-color:var(--rsx-a); }
.rsx-opt input:checked + span { background:var(--bg-info); border-color:var(--rsx-a); color:var(--text-info); }
.rsx-opt input:focus-visible + span { outline:2px solid var(--rsx-a); outline-offset:2px; }
.rsx-opt .dot { width:8px; height:8px; border-radius:50%; background:var(--c,#94a3b8); }
.rsx-dr-ft { display:flex; gap:10px; padding:16px 22px; border-top:1px solid var(--border-color); background:var(--bg-card); }
.rsx-dr-ft .rsx-btn { flex:1; }
.rsx-dr-ft .rsx-btn-primary { flex:2; }

/* ── responsive ─────────────────────────────────────────── */
@media (max-width:980px) {
  .rsx-stats { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .rsx-stat:nth-child(3) { border-left:0; }
  .rsx-stat:nth-child(n+3) { border-top:1px solid var(--border-color); }
}
@media (max-width:768px) {
  .wrapper, html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper { margin-left:0 !important; margin-right:0 !important; width:100% !important; }
}
@media (max-width:640px) {
  .page-content, .page-container { padding:0 !important; }
  .pg.rsx { padding:16px 12px 40px; }
  .rsx-title { font-size:24px; }
  .rsx-hd-actions { width:100%; }
  .rsx-hd-actions .rsx-btn { flex:1; }
  .rsx-stat { padding:14px; gap:10px; }
  .rsx-stat-ic { width:38px; height:38px; font-size:20px; border-radius:11px; }
  .rsx-stat-val { font-size:24px; }
  .rsx-stat-sub { display:none; }
  .rsx-seg { width:100%; } .rsx-seg button { flex:1; justify-content:center; }
  .rsx-search { max-width:none; flex-basis:100%; order:3; }
  .rsx-bar > .rsx-btn { flex:1; }
  .rsx-legend { margin-left:0; gap:12px; }
}
@media (prefers-reduced-motion:reduce) { .rsx *, .rsx-dr-bg, .rsx-dr-bg * { transition:none !important; } }
</style>

<div class="pg rsx" id="rsxRoot">

  <!-- ── Header ─────────────────────────────────────────────── -->
  <div class="rsx-hd">
    <div>
      <h1 class="pg-title rsx-title">Rental Schedules</h1>
      <p class="rsx-sub">Weekly studio allocation for rental affiliates</p>
    </div>
    <div class="rsx-hd-actions">
      <a href="<?= base_url('admin/rental-schedules/availability') ?>" class="rsx-btn"><i class="ri-calendar-check-line"></i> Availability</a>
      <a href="<?= base_url('admin/rental-schedules/create') ?>" class="rsx-btn rsx-btn-primary"><i class="ri-add-line"></i> Add Slot</a>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="ds-alert ds-alert-success"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="ds-alert ds-alert-danger"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- ── Stats ──────────────────────────────────────────────── -->
  <?php if (!empty($stats)): ?>
  <?php
    $stTotal  = (int) ($stats['total_slots'] ?? 0);
    $stActive = (int) ($stats['active_slots'] ?? 0);
    $stPend   = (int) ($stats['pending'] ?? 0);
  ?>
  <div class="rsx-stats">
    <div class="rsx-stat">
      <div class="rsx-stat-ic purple"><i class="ri-calendar-event-line"></i></div>
      <div style="min-width:0">
        <div class="rsx-stat-val"><?= $stTotal ?></div>
        <div class="rsx-stat-lbl">Total Slots</div>
        <div class="rsx-stat-sub">Recurring every week</div>
      </div>
    </div>
    <div class="rsx-stat">
      <div class="rsx-stat-ic blue"><i class="ri-checkbox-circle-line"></i></div>
      <div style="min-width:0">
        <div class="rsx-stat-val"><?= $stActive ?></div>
        <div class="rsx-stat-lbl">Active Slots</div>
        <div class="rsx-stat-sub"><?= $stTotal > 0 ? round($stActive / $stTotal * 100) . '% of all slots' : 'Nothing scheduled yet' ?></div>
      </div>
    </div>
    <a class="rsx-stat <?= $stPend > 0 ? 'is-alert' : '' ?>" href="<?= base_url('admin/rental-schedules?status=pending_approval') ?>" title="Show slots awaiting approval">
      <div class="rsx-stat-ic amber"><i class="ri-time-line"></i></div>
      <div style="min-width:0">
        <div class="rsx-stat-val"><?= $stPend ?></div>
        <div class="rsx-stat-lbl">Pending Approval</div>
        <div class="rsx-stat-sub"><?= $stPend > 0 ? ($canApprove ? 'Needs your review' : 'Awaiting the school') : 'All caught up' ?></div>
      </div>
    </a>
    <div class="rsx-stat">
      <div class="rsx-stat-ic teal"><i class="<?= isset($stats['affiliates']) ? 'ri-user-star-line' : 'ri-hourglass-line' ?>"></i></div>
      <div style="min-width:0">
        <div class="rsx-stat-val"><?= $stats['affiliates'] ?? ($stats['hours_week'] ?? 0) ?></div>
        <div class="rsx-stat-lbl"><?= isset($stats['affiliates']) ? 'Affiliates' : 'Hrs/Week' ?></div>
        <div class="rsx-stat-sub"><?= isset($stats['affiliates']) ? 'With weekly slots' : 'Active bookings' ?></div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── Toolbar ────────────────────────────────────────────── -->
  <div class="rsx-bar">
    <div class="rsx-seg" role="tablist" aria-label="Schedule view">
      <button type="button" role="tab" id="rsxTabWeek" aria-selected="true" aria-controls="rsxWeek" data-view="week"><i class="ri-layout-grid-line"></i> Week</button>
      <button type="button" role="tab" id="rsxTabList" aria-selected="false" aria-controls="rsxList" data-view="list"><i class="ri-list-check-2"></i> List</button>
    </div>
    <?php if ($schedules): ?>
    <label class="rsx-search">
      <i class="ri-search-line"></i>
      <input type="search" id="rsxSearch" placeholder="Search label, studio<?= $isAffiliate ? '' : ', affiliate' ?>…" autocomplete="off" aria-label="Search schedules">
    </label>
    <?php endif; ?>
    <span class="rsx-bar-gap"></span>
    <button type="button" class="rsx-btn" id="rsxOpenFilters" aria-haspopup="dialog" aria-controls="rsxDrawer">
      <i class="ri-equalizer-line"></i> Filters
      <?php if ($activeFilterCount > 0): ?><span class="rsx-fbtn-n"><?= $activeFilterCount ?></span><?php endif; ?>
    </button>
  </div>

  <?php if ($chips || $schedules): ?>
  <div class="rsx-meta">
    <div class="rsx-chips">
      <?php foreach ($chips as [$k, $v, $href]): ?>
        <a class="rsx-chip" href="<?= esc($href, 'attr') ?>" title="Remove this filter"><em><?= esc($k) ?>:</em> <?= esc($v) ?> <span><i class="ri-close-line"></i></span></a>
      <?php endforeach; ?>
      <?php if (count($chips) > 1): ?><a class="rsx-clear" href="<?= base_url('admin/rental-schedules') ?>">Clear all</a><?php endif; ?>
    </div>
    <?php if ($schedules): ?>
    <div class="rsx-legend" aria-label="Legend">
      <span class="is-active">Active</span>
      <span class="is-pending">Pending approval</span>
      <span class="is-inactive">Inactive</span>
      <?php if ($hasAnyLocked): ?><span class="is-lock"><i class="ri-lock-2-line"></i> Set by your rental agreement</span><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (empty($schedules)): ?>
  <!-- ── Empty state ───────────────────────────────────────── -->
  <div class="rsx-empty">
    <div class="rsx-empty-ic"><i class="<?= $chips ? 'ri-filter-off-line' : 'ri-calendar-schedule-line' ?>"></i></div>
    <?php if ($chips): ?>
      <h3>No schedules match these filters</h3>
      <p>Try removing a filter to see more of the week.</p>
      <a href="<?= base_url('admin/rental-schedules') ?>" class="rsx-btn"><i class="ri-refresh-line"></i> Clear filters</a>
    <?php else: ?>
      <h3>No rental schedules yet</h3>
      <p>Add a recurring weekly slot to reserve studio time. Your week will appear here as a timetable.</p>
      <a href="<?= base_url('admin/rental-schedules/create') ?>" class="rsx-btn rsx-btn-primary"><i class="ri-add-line"></i> Add Slot</a>
    <?php endif; ?>
  </div>
  <?php else: ?>

  <!-- ── WEEK (timetable ≥ 900px wide, day-by-day agenda below that) ───────────────────── -->
  <div class="rsx-week" id="rsxWeek" role="tabpanel" aria-labelledby="rsxTabWeek">
    <div class="rsx-grid" style="--rows:<?= $rows ?>;--hpx:<?= $hpx ?>;--g0:<?= $g0 * 60 ?>;">
      <div class="rsx-gutter" aria-hidden="true">
        <div class="rsx-gutter-hd"></div>
        <div class="rsx-gutter-track">
          <?php for ($i = 0; $i < $rows; $i++): ?><span style="--i:<?= $i ?>"><?= date('g A', mktime($g0 + $i, 0, 0)) ?></span><?php endfor; ?>
        </div>
      </div>

      <?php for ($d = 0; $d < 7; $d++):
        $list   = $byDay[$d];
        $isToday = $d === $todayDow;
        $actMin = 0;
        foreach ($list as $x) { if ($x['status'] === 'active') { $actMin += $x['_en'] - $x['_st']; } }
      ?>
      <section class="rsx-col <?= $isToday ? 'is-today' : '' ?> <?= $list ? '' : 'is-empty' ?>" aria-label="<?= $dayNames[$d] ?>">
        <header class="rsx-colhd">
          <span class="rsx-dname"><span class="d-full"><?= $dayNames[$d] ?></span><span class="d-abbr"><?= $dayAbbr[$d] ?></span><?php if ($isToday): ?><span class="rsx-today">Today</span><?php endif; ?></span>
          <span class="rsx-dmeta"><span class="rsx-dcount"><?= count($list) ?> slot<?= count($list) != 1 ? 's' : '' ?></span><?php if ($actMin > 0): ?><span class="rsx-dsep">·</span><span class="rsx-dhrs"><?= $fmtDur($actMin) ?></span><?php endif; ?></span>
        </header>
        <div class="rsx-track">
          <?php if ($isToday && $showNow): ?><div class="rsx-now" style="--now:<?= $nowM ?>" title="Now · <?= date('g:i A') ?>"></div><?php endif; ?>
          <?php foreach ($list as $s):
            $sk      = $skey($s['status']);
            $locked  = $slotLocked($s);
            $dur     = $s['_en'] - $s['_st'];
            $label   = trim((string) ($s['label'] ?? ''));
            $affName = (string) ($s['affiliate_name'] ?? '');
            $locName = trim((string) ($s['location_name'] ?? ''));
            $timeTxt = $fmtT($s['start_time']) . ' – ' . $fmtT($s['end_time']);
            $timeHtml = '<span class="rsx-t">' . $fmtTn($s['start_time']) . '</span><span class="rsx-dash"> – </span><span class="rsx-t">' . $fmtTn($s['end_time']) . '</span>';
            $tip     = implode(' · ', array_filter([$dayNames[$d], $timeTxt . ' (' . $fmtDur($dur) . ')', $label !== '' ? $label : 'Rental session', $isAffiliate ? '' : $affName, $locName !== '' ? $locName : 'No studio assigned', $slabel($s['status']), $locked ? 'Set by your rental agreement' : '']));
            $hay     = strtolower(implode(' ', [$dayNames[$d], $timeTxt, $label, $affName, $locName, $slabel($s['status']), (string) ($s['origin'] ?? '')]));
          ?>
          <article class="rsx-slot is-<?= $sk ?> <?= $locked ? 'is-locked' : '' ?> <?= ((int) ($s['_lanes'] ?? 1)) > 1 ? 'is-multi' : '' ?> <?= $dur < 45 ? 'is-short' : '' ?>" data-rsx-item data-search="<?= esc($hay, 'attr') ?>" tabindex="0" title="<?= esc($tip, 'attr') ?>"
                   style="--s:<?= $s['_st'] ?>;--d:<?= $dur ?>;--lane:<?= $s['_lane'] ?>;--lanes:<?= max(1, (int) ($s['_lanes'] ?? 1)) ?>;">
            <div class="rsx-slot-top">
              <span class="rsx-slot-time"><?= $timeHtml ?><span class="rsx-dur"><?= $fmtDur($dur) ?></span></span>
              <span class="rsx-pill is-<?= $sk ?>"><?= esc($sshort($s['status'])) ?></span>
              <i class="rsx-sico ri-<?= $sk === 'active' ? 'checkbox-circle-fill' : ($sk === 'pending' ? 'time-fill' : 'forbid-2-fill') ?>" aria-hidden="true"></i>
            </div>
            <div class="rsx-slot-title"><?php if ($locked): ?><i class="ri-lock-2-line" aria-hidden="true"></i><?php endif; ?><span><?= $label !== '' ? esc($label) : 'Rental session' ?></span></div>
            <div class="rsx-slot-meta">
              <?php if (!$isAffiliate && $affName !== ''): ?><span><i class="ri-user-star-line"></i> <?= esc($affName) ?></span><?php endif; ?>
              <span class="<?= $locName === '' ? 'is-none' : '' ?>"><i class="ri-map-pin-line"></i> <?= $locName !== '' ? esc($locName) : 'No studio assigned' ?></span>
            </div>
            <?php $acts = $renderActions($s); ?>
            <?php if ($acts !== ''): ?><div class="rsx-slot-actions"><?= $acts ?></div>
            <?php elseif ($locked): ?><div class="rsx-slot-note"><i class="ri-lock-2-line"></i> Set by your rental agreement — contact the school to change it.</div><?php endif; ?>
          </article>
          <?php endforeach; ?>
        </div>
        <div class="rsx-col-empty">No sessions</div>
      </section>
      <?php endfor; ?>
    </div>
  </div>

  <!-- ── LIST ───────────────────────────────────────────────── -->
  <div class="rsx-list" id="rsxList" role="tabpanel" aria-labelledby="rsxTabList" hidden>
    <div class="rsx-card">
      <table class="rsx-tbl">
        <thead>
          <tr><th>Day</th><th>Time</th><th><?= $isAffiliate ? 'Session' : 'Session / Affiliate' ?></th><th>Studio</th><th>Status</th><th>Approved By</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($schedules as $s):
          $sk      = $skey($s['status']);
          $locked  = $slotLocked($s);
          [$st, $en] = $span($s);
          $dow     = (int) $s['day_of_week'];
          $label   = trim((string) ($s['label'] ?? ''));
          $affName = (string) ($s['affiliate_name'] ?? '');
          $locName = trim((string) ($s['location_name'] ?? ''));
          $appr    = trim((string) ($s['approved_by_name'] ?? ''));
          $timeTxt = $fmtT($s['start_time']) . ' – ' . $fmtT($s['end_time']);
          $timeHtml = $fmtTn($s['start_time']) . ' – ' . $fmtTn($s['end_time']);
          $origin  = ($s['origin'] ?? 'booking') === 'agreement' ? 'Agreement' : 'Booking';
          $hay     = strtolower(implode(' ', [$dayNames[$dow] ?? '', $timeTxt, $label, $affName, $locName, $slabel($s['status']), (string) ($s['origin'] ?? '')]));
        ?>
          <tr data-rsx-item data-search="<?= esc($hay, 'attr') ?>">
            <td class="c-day"><span class="rsx-dchip <?= $dow === $todayDow ? 'is-today' : '' ?>"><?= $dayAbbr[$dow] ?? '?' ?></span></td>
            <td class="c-time"><div class="rsx-t1"><?= $timeHtml ?></div><div class="rsx-t2"><?= $fmtDur($en - $st) ?></div></td>
            <td class="c-who">
              <?php if ($isAffiliate): ?>
                <div class="rsx-t1" style="white-space:normal"><?= $label !== '' ? esc($label) : 'Rental session' ?><span class="rsx-origin"><?= $origin ?></span></div>
              <?php else: ?>
                <div class="rsx-who">
                  <span class="rsx-av"><?= esc(mb_strtoupper(mb_substr($affName !== '' ? $affName : '?', 0, 1))) ?></span>
                  <div style="min-width:0">
                    <div class="rsx-t1" style="white-space:normal"><?= $affName !== '' ? esc($affName) : '—' ?><span class="rsx-origin"><?= $origin ?></span></div>
                    <div class="rsx-t2"><?= $label !== '' ? esc($label) : 'Rental session' ?></div>
                  </div>
                </div>
              <?php endif; ?>
            </td>
            <td class="c-studio"><?= $locName !== '' ? esc($locName) : '<span class="rsx-none">No studio assigned</span>' ?></td>
            <td class="c-status"><span class="rsx-pill is-<?= $sk ?>"><?= esc($slabel($s['status'])) ?></span></td>
            <td class="c-by <?= $appr === '' ? 'is-blank' : '' ?>"><?= $appr !== '' ? esc($appr) : '<span class="rsx-none">—</span>' ?></td>
            <td class="c-act">
              <?php $acts = $renderActions($s); ?>
              <div class="rsx-row-actions">
                <?= $acts ?>
                <?php if ($acts === '' && $locked): ?><span class="rsx-lock" title="Set by your rental agreement — contact the school to change it"><i class="ri-lock-2-line"></i> Agreement</span><?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="rsx-nomatch" id="rsxNoMatch"><i class="ri-search-eye-line"></i> No schedules match “<span id="rsxNoMatchQ"></span>”.</div>
  <?php endif; ?>

</div>

<!-- ── Filter drawer ────────────────────────────────────────── -->
<div class="rsx-dr-bg" id="rsxDrawer" aria-hidden="true">
  <div class="rsx-dr" role="dialog" aria-modal="true" aria-labelledby="rsxDrTitle">
    <div class="rsx-dr-hd">
      <h3 id="rsxDrTitle"><i class="ri-equalizer-line"></i> Filter schedules</h3>
      <button type="button" class="rsx-x" id="rsxCloseFilters" aria-label="Close filters"><i class="ri-close-line"></i></button>
    </div>
    <form method="GET" action="<?= base_url('admin/rental-schedules') ?>" id="filterForm">
      <div class="rsx-dr-body">
        <?php if (!empty($affiliates)): ?>
        <div>
          <span class="rsx-fl">Rental affiliate</span>
          <div class="rsx-opts">
            <label class="rsx-opt"><input type="radio" name="affiliate_id" value="" <?= $fAff === '' ? 'checked' : '' ?>><span>All affiliates</span></label>
            <?php foreach ($affiliates as $a): ?>
              <label class="rsx-opt"><input type="radio" name="affiliate_id" value="<?= (int) $a['id'] ?>" <?= $fAff === (string) $a['id'] ? 'checked' : '' ?>><span><?= esc($a['name']) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($locations)): ?>
        <div>
          <span class="rsx-fl">Studio / room</span>
          <div class="rsx-opts">
            <label class="rsx-opt"><input type="radio" name="location_id" value="" <?= $fLoc === '' ? 'checked' : '' ?>><span>All studios</span></label>
            <?php foreach ($locations as $l): ?>
              <label class="rsx-opt"><input type="radio" name="location_id" value="<?= (int) $l['id'] ?>" <?= $fLoc === (string) $l['id'] ? 'checked' : '' ?>><span><i class="ri-map-pin-line"></i> <?= esc($l['name']) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div>
          <span class="rsx-fl">Status</span>
          <div class="rsx-opts">
            <label class="rsx-opt"><input type="radio" name="status" value="" <?= $fSt === '' ? 'checked' : '' ?>><span>All statuses</span></label>
            <label class="rsx-opt"><input type="radio" name="status" value="active" <?= $fSt === 'active' ? 'checked' : '' ?>><span><i class="dot" style="--c:var(--color-info)"></i> Active</span></label>
            <label class="rsx-opt"><input type="radio" name="status" value="pending_approval" <?= $fSt === 'pending_approval' ? 'checked' : '' ?>><span><i class="dot" style="--c:var(--color-warning)"></i> Pending</span></label>
            <label class="rsx-opt"><input type="radio" name="status" value="inactive" <?= $fSt === 'inactive' ? 'checked' : '' ?>><span><i class="dot" style="--c:#94a3b8"></i> Inactive</span></label>
          </div>
        </div>
      </div>
      <div class="rsx-dr-ft">
        <a href="<?= base_url('admin/rental-schedules') ?>" class="rsx-btn">Reset</a>
        <button type="submit" class="rsx-btn rsx-btn-primary">Apply filters</button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  var root    = document.getElementById('rsxRoot');
  var week    = document.getElementById('rsxWeek');
  var list    = document.getElementById('rsxList');
  var tabs    = document.querySelectorAll('.rsx-seg [data-view]');
  var search  = document.getElementById('rsxSearch');
  var noMatch = document.getElementById('rsxNoMatch');
  var KEY     = 'rsx-schedules-view';

  // ── view switch (remembered per browser; never required for the page to work) ──
  function setView(v, remember) {
    if (week) week.hidden = v !== 'week';
    if (list) list.hidden = v !== 'list';
    tabs.forEach(function (b) { b.setAttribute('aria-selected', b.getAttribute('data-view') === v ? 'true' : 'false'); });
    if (remember) { try { localStorage.setItem(KEY, v); } catch (e) {} }
  }
  tabs.forEach(function (b) { b.addEventListener('click', function () { setView(b.getAttribute('data-view'), true); }); });
  var saved = null; try { saved = localStorage.getItem(KEY); } catch (e) {}
  if (saved === 'list') setView('list', false);

  // ── live search across both views; day counts follow what is visible ──
  function refresh() {
    var q = search ? search.value.trim().toLowerCase() : '';
    root.classList.toggle('rsx-searching', q !== '');
    var visible = 0;
    document.querySelectorAll('#rsxWeek .rsx-col').forEach(function (col) {
      var n = 0;
      col.querySelectorAll('[data-rsx-item]').forEach(function (el) {
        var hide = q !== '' && el.getAttribute('data-search').indexOf(q) === -1;
        el.classList.toggle('is-filtered', hide);
        if (!hide) n++;
      });
      col.classList.toggle('is-empty', n === 0);
      var c = col.querySelector('.rsx-dcount'); if (c) c.textContent = n + (n === 1 ? ' slot' : ' slots');
      visible += n;
    });
    document.querySelectorAll('#rsxList [data-rsx-item]').forEach(function (el) {
      el.classList.toggle('is-filtered', q !== '' && el.getAttribute('data-search').indexOf(q) === -1);
    });
    if (noMatch) {
      document.getElementById('rsxNoMatchQ').textContent = search.value.trim();
      noMatch.classList.toggle('is-on', q !== '' && visible === 0);
    }
  }
  if (search) search.addEventListener('input', refresh);

  // ── filter drawer ──
  var drawer = document.getElementById('rsxDrawer');
  var opener = document.getElementById('rsxOpenFilters');
  function openDrawer() {
    drawer.setAttribute('aria-hidden', 'false');
    drawer.classList.add('is-open');
    var first = drawer.querySelector('input:checked') || document.getElementById('rsxCloseFilters');
    setTimeout(function () { first.focus(); }, 60);
  }
  function closeDrawer() {
    drawer.classList.remove('is-open');
    drawer.setAttribute('aria-hidden', 'true');
    if (opener) opener.focus();
  }
  opener.addEventListener('click', openDrawer);
  document.getElementById('rsxCloseFilters').addEventListener('click', closeDrawer);
  drawer.addEventListener('click', function (e) { if (e.target === drawer) closeDrawer(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && drawer.classList.contains('is-open')) closeDrawer(); });
  drawer.addEventListener('keydown', function (e) {   // keep Tab inside the dialog while it is open
    if (e.key !== 'Tab') return;
    var f = drawer.querySelectorAll('button, a[href], input');
    var a = f[0], z = f[f.length - 1];
    if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); }
    else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
  });
})();
</script>
<?= $this->endSection() ?>
