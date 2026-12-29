<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Attendance — take attendance for ONE day.
 * V5.9.601 redesign ("Iris" glass, same tokens as the school dashboard and the
 * Attendance Summary): week strip, whole class teams, marked-by, filter + search.
 * The Summary page (admin/school-attendance/summary) is the semester-wide report.
 *
 * Hooks kept for tours.js / back-nav / saved views: data-tour="attendance-date",
 * data-tour="attendance-mark", input[name=date], ?open=<classId>, data-statuscell.
 *
 * @var array  $classes  BusinessRules::heldOnDate() + marked, team, markers
 * @var string $date     Y-m-d
 * @var array  $week     [{date, held, marked}] Mon–Sun
 */
$today    = date('Y-m-d');
$isToday  = $date === $today;
$nowTime  = date('H:i:s');
$kClasses = count($classes);
$kStud    = array_sum(array_map(static fn ($c) => (int) $c['enrolled_count'], $classes));
$state    = static function (array $c): string {
    $m = (int) $c['marked']['marked'];
    $e = (int) $c['enrolled_count'];
    return $m === 0 ? 'todo' : ($m >= $e ? 'done' : 'part');
};
$kDone = count(array_filter($classes, static fn ($c) => $state($c) !== 'todo'));
$kTodo = $kClasses - $kDone;
$sum   = ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
foreach ($classes as $c) {
    foreach ($sum as $k => $_) {
        $sum[$k] += (int) $c['marked'][$k];
    }
}
$rateDen  = $sum['present'] + $sum['late'] + $sum['absent'];
$rate     = $rateDen > 0 ? round(($sum['present'] + $sum['late']) / $rateDen * 100, 1) : null;
$mixDen   = max(1, array_sum($sum));
$pctDone  = $kClasses ? round($kDone / $kClasses * 100) : 0;
$teamLbl  = ['lead' => 'Lead', 'teacher' => 'Teacher', 'assistant' => 'Assistant', 'substitute' => 'Substitute'];
$initials = static function (string $name): string {
    $name  = trim(preg_replace('/\s*\(.*\)$/', '', $name));
    $parts = preg_split('/\s+/', $name) ?: [];
    $out   = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
    return $out !== '' ? $out : '?';
};
$hue  = static fn (int $id) => [199, 205, 188, 160, 212, 175, 194, 168][$id % 8];
$tfmt = static fn ($t) => $t ? date('g:i A', strtotime($t)) : '';
$when = static function (array $c) use ($isToday, $nowTime): ?array {
    if (! $isToday || empty($c['start_time'])) {
        return null;
    }
    if ($nowTime < $c['start_time']) {
        return ['up', 'Upcoming'];
    }
    if (! empty($c['end_time']) && $nowTime <= $c['end_time']) {
        return ['now', 'In progress'];
    }
    return ['past', 'Finished'];
};
$openCls  = (int) (service('request')->getGet('open') ?? 0);
$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));
$url      = static fn (string $d) => base_url('admin/school-attendance?date=' . $d);
?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
/* ═════ V5.9.601 — Attendance (day), "Iris" glass — tokens shared with the Summary page ═════ */
.adx{
  --ix-1:#0284c7; --ix-2:#0ea5e9; --ix-grad:linear-gradient(135deg,#0284c7 0%,#0ea5e9 55%,#3db1ff 100%);
  --ix-card:rgba(255,255,255,.78); --ix-line:rgba(14,165,233,.12); --ix-soft:rgba(14,165,233,.06); --ix-row:rgba(255,255,255,.62);
  --ix-shadow:0 1px 0 rgba(255,255,255,.9) inset,0 18px 40px -28px rgba(7,89,133,.35);
  font-family:'EB Garamond',Garamond,'Times New Roman',Georgia,serif;color:var(--text-primary);
  min-height:100vh;padding:20px 26px 48px;
  background:
    radial-gradient(700px 420px at 92% -6%,rgba(61,177,255,.16),transparent 70%),
    radial-gradient(640px 420px at 6% 2%,rgba(14,165,233,.12),transparent 70%),
    radial-gradient(760px 520px at 50% 60%,rgba(125,211,252,.08),transparent 70%),
    linear-gradient(180deg,#f2f8ff 0,#f0f6fc 520px,#f5f7fa 1200px);
}
html[data-bs-theme=dark] .adx{
  --ix-card:rgba(13,23,38,.72); --ix-line:rgba(56,189,248,.2); --ix-soft:rgba(56,189,248,.1); --ix-row:rgba(255,255,255,.035);
  --ix-shadow:0 0 0 1px rgba(56,189,248,.06) inset,0 20px 44px -26px rgba(0,0,0,.9),0 0 32px -18px rgba(14,165,233,.45);
  background:
    radial-gradient(700px 420px at 92% -6%,rgba(61,177,255,.22),transparent 70%),
    radial-gradient(640px 420px at 4% 4%,rgba(34,211,238,.14),transparent 70%),
    radial-gradient(800px 560px at 50% 62%,rgba(2,132,199,.12),transparent 70%),
    #07111f;
}
.adx-in{max-width:1480px;margin:0 auto;}
.adx-glass{background:var(--ix-card);border:1px solid var(--ix-line);box-shadow:var(--ix-shadow);
  -webkit-backdrop-filter:blur(18px) saturate(150%);backdrop-filter:blur(18px) saturate(150%);}
.adx [hidden]{display:none !important;}

/* hero */
.adx-hero{position:relative;overflow:hidden;border-radius:28px;padding:22px 28px;display:grid;grid-template-columns:auto minmax(0,1fr) auto;
  align-items:center;gap:26px;margin-bottom:14px;
  background:radial-gradient(520px 300px at 82% 40%,rgba(61,177,255,.16),transparent 70%),radial-gradient(420px 260px at 0 0,rgba(14,165,233,.10),transparent 70%),var(--ix-card);}
html[data-bs-theme=dark] .adx-hero{background:radial-gradient(520px 300px at 82% 40%,rgba(61,177,255,.28),transparent 70%),radial-gradient(420px 260px at 0 0,rgba(34,211,238,.14),transparent 70%),var(--ix-card);}
.adx-ring{--p:0;width:132px;height:132px;border-radius:50%;display:grid;place-items:center;position:relative;flex:0 0 auto;
  background:conic-gradient(from -90deg,#0284c7 0,#0ea5e9 calc(var(--p)*.6%),#3db1ff calc(var(--p)*1%),var(--ix-soft) 0);}
.adx-ring::before{content:'';position:absolute;inset:12px;border-radius:50%;background:var(--bs-body-bg,#fff);box-shadow:0 0 0 1px var(--ix-line) inset;}
html[data-bs-theme=dark] .adx-ring::before{background:#0f1b2d;}
.adx-ring > div{position:relative;text-align:center;line-height:1;}
.adx-ring b{display:block;font-size:31px;font-weight:800;letter-spacing:-.6px;}
.adx-ring b small{font-size:18px;color:var(--text-secondary);font-weight:700;}
.adx-ring b span{display:inline;margin:0;font-size:inherit;color:inherit;letter-spacing:inherit;}
.adx-ring > div > span{display:block;margin-top:5px;font-size:12px;font-weight:700;color:var(--text-secondary);letter-spacing:.3px;}
.adx-back{display:inline-flex;align-items:center;gap:4px;font-size:14px;font-weight:700;color:var(--ix-2);text-decoration:none;margin-bottom:4px;}
html[data-bs-theme=dark] .adx-back{color:#7dd3fc;}
.adx-title{font-size:34px;line-height:1.08;font-weight:800;letter-spacing:-.5px;margin:0;}
.adx-title em{font-style:normal;background:var(--ix-grad);-webkit-background-clip:text;background-clip:text;color:transparent;}
html[data-bs-theme=dark] .adx-title em{background:linear-gradient(135deg,#67e8f9,#38bdf8 60%,#bae6fd);-webkit-background-clip:text;background-clip:text;}
.adx-sub{margin:6px 0 0;font-size:16px;color:var(--text-secondary);}
.adx-sub b{color:var(--text-primary);}
.adx-today{display:inline-block;margin-left:6px;font-size:12px;font-weight:800;letter-spacing:.4px;text-transform:uppercase;padding:2px 8px;border-radius:99px;background:var(--ix-grad);color:#fff;vertical-align:2px;}
.adx-status{display:inline-flex;align-items:center;gap:8px;margin-top:12px;padding:6px 12px 6px 6px;border-radius:999px;font-size:14px;font-weight:700;background:rgba(255,255,255,.7);border:1px solid var(--ix-line);}
html[data-bs-theme=dark] .adx-status{background:rgba(255,255,255,.05);}
.adx-status i{width:26px;height:26px;border-radius:50%;display:grid;place-items:center;color:#fff;font-size:14px;background:linear-gradient(145deg,#fbbf24,#d97706);}
.adx-status.ok i{background:linear-gradient(145deg,#34d399,#059669);}
.adx-status.na i{background:linear-gradient(145deg,#94a3b8,#64748b);}
.adx-tools{display:flex;flex-direction:column;gap:10px;align-items:stretch;min-width:300px;}
.adx-datenav{display:flex;align-items:center;gap:6px;padding:5px;border-radius:16px;background:rgba(255,255,255,.7);border:1px solid var(--ix-line);}
html[data-bs-theme=dark] .adx-datenav{background:rgba(255,255,255,.05);}
.adx-datenav a,.adx-datenav button{flex:0 0 auto;width:36px;height:36px;border-radius:11px;display:grid;place-items:center;border:0;background:var(--ix-soft);color:var(--ix-2);font-size:19px;text-decoration:none;cursor:pointer;}
html[data-bs-theme=dark] .adx-datenav a{color:#7dd3fc;}
.adx-datenav a:hover{background:var(--ix-grad);color:#fff;}
.adx-datenav input{flex:1;min-width:0;border:0;background:transparent;color:var(--text-primary);font-family:inherit;font-size:15.5px;font-weight:700;padding:4px 6px;outline:none;text-align:center;}
html[data-bs-theme=dark] .adx-datenav input{color-scheme:dark;}
.adx-datenav .adx-tbtn{width:auto;padding:0 12px;font-size:14px;font-weight:800;}
.adx-btns{display:flex;gap:8px;}
.adx-btn{flex:1;display:inline-flex;align-items:center;justify-content:center;gap:8px;height:44px;padding:0 16px;border-radius:999px;font-family:inherit;font-size:15.5px;font-weight:800;
  text-decoration:none !important;border:0;cursor:pointer;transition:transform .15s;white-space:nowrap;}
.adx-btn:hover{transform:translateY(-2px);}
.adx-btn.pri{background:var(--ix-grad);color:#fff !important;box-shadow:0 12px 26px -12px rgba(14,165,233,.8);}
.adx-btn.sec{background:rgba(255,255,255,.7);border:1px solid var(--ix-line);color:var(--text-primary) !important;}
html[data-bs-theme=dark] .adx-btn.sec{background:rgba(255,255,255,.05);}
.adx-btn.sec i{color:var(--ix-2);}

/* week strip */
.adx-week{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:8px;padding:8px;border-radius:22px;margin-bottom:14px;}
.adx-day{display:flex;flex-direction:column;align-items:center;gap:3px;padding:9px 4px 10px;border-radius:15px;text-decoration:none !important;color:var(--text-primary);
  border:1px solid transparent;transition:background .15s,border-color .15s;position:relative;}
.adx-day:hover{background:var(--ix-soft);border-color:var(--ix-line);}
.adx-day small{font-size:12px;font-weight:800;letter-spacing:.5px;text-transform:uppercase;color:var(--text-secondary);}
.adx-day b{font-size:21px;font-weight:800;line-height:1.1;}
.adx-day em{font-style:normal;font-size:12.5px;font-weight:700;color:var(--text-secondary);white-space:nowrap;}
.adx-day .dots{display:flex;gap:3px;height:6px;}
.adx-day .dots i{width:6px;height:6px;border-radius:50%;background:var(--ix-soft);box-shadow:0 0 0 1px var(--ix-line) inset;}
.adx-day .dots i.on{background:#10b981;box-shadow:none;}
.adx-day .dots i.miss{background:#f59e0b;box-shadow:none;}
.adx-day.is-today b::after{content:'';display:block;width:5px;height:5px;border-radius:50%;background:var(--ix-2);margin:2px auto 0;}
.adx-day.sel{background:linear-gradient(135deg,#3DB1FF 0%,#0ea5e9 55%,#0284c7 100%);border-color:transparent;box-shadow:0 12px 24px -14px rgba(2,132,199,.9);}
.adx-day.sel small,.adx-day.sel em,.adx-day.sel b{color:#fff;}
.adx-day.sel.is-today b::after{background:#fff;}
.adx-day.sel .dots i{background:rgba(255,255,255,.35);box-shadow:none;}
.adx-day.sel .dots i.on{background:#6ee7b7;} .adx-day.sel .dots i.miss{background:#fde68a;}
.adx-day.off{opacity:.55;}

/* KPI cards */
.adx-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:14px;}
.adx-kpi{border-radius:20px;padding:15px 16px 14px;min-width:0;display:flex;flex-direction:column;gap:9px;}
.adx-kpi-hd{display:flex;align-items:center;gap:10px;font-size:14px;font-weight:700;color:var(--text-secondary);}
.adx-kpi-ic{width:34px;height:34px;border-radius:11px;display:grid;place-items:center;font-size:17px;flex:0 0 auto;}
.adx-kpi-v{font-size:30px;font-weight:800;letter-spacing:-.6px;line-height:1;}
.adx-kpi-v small{font-size:17px;font-weight:700;color:var(--text-secondary);letter-spacing:0;}
.adx-kpi-ft{font-size:13px;font-weight:600;color:var(--text-secondary);line-height:1.35;}
.k-ind{background:rgba(2,132,199,.12);color:#0284c7;} .k-sky{background:rgba(14,165,233,.13);color:#0284c7;}
.k-ok{background:rgba(16,185,129,.13);color:#059669;} .k-warn{background:rgba(245,158,11,.14);color:#d97706;}
html[data-bs-theme=dark] .k-ind{color:#7dd3fc;} html[data-bs-theme=dark] .k-sky{color:#7dd3fc;}
html[data-bs-theme=dark] .k-ok{color:#6ee7b7;} html[data-bs-theme=dark] .k-warn{color:#fcd34d;}
.adx-mix{height:9px;border-radius:99px;overflow:hidden;display:flex;gap:2px;background:var(--ix-soft);}
.adx-mix i{display:block;height:100%;border-radius:99px;}
.c-pr{background:#10b981;} .c-la{background:#f59e0b;} .c-ab{background:#f43f5e;} .c-ex{background:#0ea5e9;}

/* toolbar */
.adx-bar-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px;}
.adx-tabs{display:inline-flex;padding:4px;gap:4px;border-radius:16px;}
.adx-tabs button{border:0;background:none;font-family:inherit;font-size:15px;font-weight:800;color:var(--text-secondary);padding:8px 16px;border-radius:12px;cursor:pointer;display:inline-flex;align-items:center;gap:7px;white-space:nowrap;}
.adx-tabs button em{font-style:normal;font-size:12.5px;font-weight:800;padding:1px 7px;border-radius:99px;background:var(--ix-soft);color:var(--ix-2);}
.adx-tabs button.on{background:var(--ix-grad);color:#fff;box-shadow:0 10px 22px -12px rgba(14,165,233,.8);}
.adx-tabs button.on em{background:rgba(255,255,255,.22);color:#fff;}
.adx-search{display:flex;align-items:center;gap:8px;height:42px;padding:0 14px;border-radius:14px;min-width:260px;}
.adx-search i{color:var(--text-secondary);}
.adx-search input{border:0;background:transparent;outline:none;color:var(--text-primary);font-family:inherit;font-size:15px;flex:1;min-width:0;}
.adx-views{margin-bottom:10px;}

/* list */
.adx-panel{border-radius:24px;padding:8px;}
.adx-head,.adx-row{display:grid;grid-template-columns:100px minmax(0,1.7fr) minmax(0,1.45fr) minmax(0,1.15fr) 112px;align-items:center;gap:18px;padding:12px 16px;}
.adx-head{font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:var(--text-secondary);padding-bottom:6px;}
.adx-row{border-radius:16px;background:var(--ix-row);border:1px solid transparent;margin-top:6px;transition:border-color .15s,box-shadow .15s;position:relative;}
.adx-row:hover{border-color:var(--ix-line);box-shadow:0 12px 24px -20px rgba(7,89,133,.45);}
.adx-row::before{content:'';position:absolute;left:0;top:14px;bottom:14px;width:4px;border-radius:0 4px 4px 0;background:#f59e0b;}
.adx-row[data-state=done]::before{background:#10b981;}
.adx-row[data-state=part]::before{background:linear-gradient(#10b981,#f59e0b);}
.adx-time b{display:block;font-size:18px;font-weight:800;letter-spacing:-.2px;font-variant-numeric:tabular-nums;}
.adx-time small{display:block;font-size:13px;color:var(--text-secondary);font-weight:600;}
.adx-tag{display:inline-flex;align-items:center;gap:5px;margin-top:5px;font-size:11.5px;font-weight:800;letter-spacing:.3px;text-transform:uppercase;padding:2px 8px;border-radius:99px;}
.adx-tag.now{background:rgba(16,185,129,.14);color:#047857;} .adx-tag.now::before{content:'';width:6px;height:6px;border-radius:50%;background:#10b981;animation:adxPulse 1.6s infinite;}
.adx-tag.up{background:rgba(14,165,233,.13);color:#0369a1;} .adx-tag.past{background:var(--ix-soft);color:var(--text-secondary);}
.adx-tag.mk{background:rgba(245,158,11,.15);color:#b45309;}
html[data-bs-theme=dark] .adx-tag.now{color:#6ee7b7;} html[data-bs-theme=dark] .adx-tag.up{color:#7dd3fc;} html[data-bs-theme=dark] .adx-tag.mk{color:#fcd34d;}
@keyframes adxPulse{50%{opacity:.3;}}
.adx-name{font-size:16.5px;font-weight:800;line-height:1.25;color:var(--text-primary);text-decoration:none;}
a.adx-name:hover{color:var(--ix-2);}
.adx-meta{margin-top:3px;font-size:13.5px;color:var(--text-secondary);display:flex;flex-wrap:wrap;gap:4px 10px;}
.adx-meta i{color:var(--ix-2);margin-right:2px;}
.adx-team{display:flex;flex-wrap:wrap;gap:6px;}
.adx-tm{display:inline-flex;align-items:center;gap:7px;max-width:100%;padding:3px 9px 3px 3px;border-radius:12px;background:rgba(255,255,255,.7);border:1px solid var(--ix-line);
  font-size:13.5px;font-weight:700;color:var(--text-primary);text-decoration:none;min-width:0;}
html[data-bs-theme=dark] .adx-tm{background:rgba(255,255,255,.05);}
.adx-tm span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.adx-av{flex:0 0 auto;width:24px;height:24px;border-radius:8px;display:grid;place-items:center;font-size:10.5px;font-weight:800;color:#fff;
  background:linear-gradient(145deg,hsl(var(--h) 80% 62%),hsl(calc(var(--h) + 12) 75% 42%));}
.adx-role{flex:0 0 auto;font-style:normal;font-size:11px;font-weight:800;letter-spacing:.3px;text-transform:uppercase;padding:1px 6px;border-radius:6px;}
.r-lead{background:rgba(14,165,233,.14);color:#0369a1;} .r-teacher{background:rgba(14,165,233,.14);color:#0369a1;}
.r-assistant{background:rgba(100,116,139,.16);color:#475569;} .r-substitute{background:rgba(245,158,11,.16);color:#b45309;}
html[data-bs-theme=dark] .r-lead{color:#7dd3fc;} html[data-bs-theme=dark] .r-teacher{color:#7dd3fc;}
html[data-bs-theme=dark] .r-assistant{color:#cbd5e1;} html[data-bs-theme=dark] .r-substitute{color:#fcd34d;}
.adx-none-t{font-size:14px;color:var(--text-faint);font-style:italic;}
.adx-st-top{display:flex;align-items:center;gap:10px;}
.adx-pill{display:inline-flex;align-items:center;gap:5px;border-radius:10px;padding:3px 10px;font-size:13.5px;font-weight:800;white-space:nowrap;}
.p-done{background:rgba(16,185,129,.13);color:#047857;} .p-part{background:rgba(245,158,11,.15);color:#b45309;} .p-todo{background:var(--ix-soft);color:var(--text-secondary);}
html[data-bs-theme=dark] .p-done{color:#6ee7b7;} html[data-bs-theme=dark] .p-part{color:#fcd34d;}
.adx-cnt{font-size:13.5px;font-weight:700;color:var(--text-secondary);font-variant-numeric:tabular-nums;}
.adx-chips{display:flex;flex-wrap:wrap;gap:5px;margin-top:7px;}
.adx-chips span{font-size:12.5px;font-weight:800;border-radius:7px;padding:1px 7px;}
.ch-p{background:rgba(16,185,129,.13);color:#047857;} .ch-l{background:rgba(245,158,11,.15);color:#b45309;}
.ch-a{background:rgba(244,63,94,.12);color:#be123c;} .ch-e{background:rgba(14,165,233,.13);color:#0369a1;}
html[data-bs-theme=dark] .ch-p{color:#6ee7b7;} html[data-bs-theme=dark] .ch-l{color:#fcd34d;} html[data-bs-theme=dark] .ch-a{color:#fda4af;} html[data-bs-theme=dark] .ch-e{color:#7dd3fc;}
.adx-by{margin-top:6px;font-size:13px;color:var(--text-secondary);}
.adx-by b{color:var(--text-primary);font-weight:700;}
.adx-go{display:inline-flex;align-items:center;justify-content:center;gap:6px;width:100%;height:40px;border-radius:12px;border:0;font-family:inherit;font-size:15px;font-weight:800;cursor:pointer;
  background:var(--ix-grad);color:#fff;box-shadow:0 10px 22px -14px rgba(14,165,233,.9);transition:transform .15s;}
.adx-go:hover{transform:translateY(-1px);}
.adx-go.edit{background:rgba(255,255,255,.75);color:var(--ix-2);border:1px solid var(--ix-line);box-shadow:none;}
html[data-bs-theme=dark] .adx-go.edit{background:rgba(255,255,255,.05);color:#7dd3fc;}
.adx-empty{padding:46px 20px;text-align:center;color:var(--text-secondary);font-size:16px;}
.adx-empty i{display:block;font-size:36px;color:var(--ix-2);margin-bottom:8px;}
.adx-empty a{color:var(--ix-2);font-weight:800;}
.adx-foot{margin-top:14px;border-radius:18px;padding:14px 18px;font-size:14px;color:var(--text-secondary);line-height:1.55;display:flex;gap:12px;align-items:flex-start;}
.adx-foot > i{font-size:20px;color:var(--ix-2);}
.adx-foot b{color:var(--text-primary);} .adx-foot a{color:var(--ix-2);font-weight:800;}

/* manage modal — Iris shell around the AJAX roster (ids kept for the JS) */
.np-overlay{display:none;position:fixed;inset:0;background:rgba(6,18,32,.45);-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px);z-index:9999;align-items:center;justify-content:center;padding:18px;}
.np-overlay.open{display:flex;}
.np-modal{background:var(--card-surface);border-radius:24px;width:100%;max-width:660px;max-height:90vh;display:flex;flex-direction:column;
  box-shadow:0 40px 80px -30px rgba(12,74,110,.55);font-family:'EB Garamond',Garamond,'Times New Roman',Georgia,serif;overflow:hidden;border:1px solid rgba(14,165,233,.18);}
.att-hd{display:flex;align-items:center;justify-content:space-between;padding:14px 20px;background:linear-gradient(135deg,rgba(2,132,199,.08),rgba(61,177,255,.08));border-bottom:1px solid rgba(14,165,233,.14);}
.att-hd h3{margin:0;font-size:18px;font-weight:800;display:flex;align-items:center;gap:8px;}
.att-hd h3 i{color:#0ea5e9;}
.np-x{width:34px;height:34px;border-radius:10px;border:0;background:rgba(14,165,233,.08);font-size:22px;color:var(--text-secondary);cursor:pointer;line-height:1;}
.att-body{padding:16px 20px;overflow:auto;flex:1;}
.att-foot{display:flex;gap:9px;justify-content:flex-end;padding:12px 20px;border-top:1px solid rgba(14,165,233,.14);flex-wrap:wrap;}
.abtn{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:10px 18px;font-size:15px;font-weight:800;cursor:pointer;border:none;font-family:inherit;}
.abtn.ghost{background:transparent;border:1px solid rgba(14,165,233,.25);color:var(--text-body);} .abtn.ghost:hover{border-color:#0ea5e9;color:#0ea5e9;}
.abtn.save{background:linear-gradient(135deg,#0284c7,#0ea5e9 55%,#3db1ff);color:#fff;box-shadow:0 12px 24px -12px rgba(14,165,233,.8);}
.abtn:disabled{opacity:.6;cursor:wait;}
#att-toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(20px);background:#065f46;color:#fff;padding:12px 20px;border-radius:14px;font-size:15px;font-weight:700;z-index:10001;opacity:0;transition:.25s;box-shadow:0 12px 34px rgba(0,0,0,.3);pointer-events:none;font-family:'EB Garamond',Garamond,serif;}

@media (max-width:1280px){
  .adx-head,.adx-row{grid-template-columns:92px minmax(0,1.55fr) minmax(0,1.4fr) minmax(0,1.15fr) 104px;gap:14px;}
}
@media (max-width:1024px){
  .adx-hero{grid-template-columns:auto minmax(0,1fr);}
  .adx-tools{grid-column:1 / -1;min-width:0;}
  .adx-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}
  .adx-head{display:none;}
  .adx-row{grid-template-columns:minmax(0,1fr) minmax(0,1fr) !important;gap:12px 16px;padding:14px 14px 14px 18px;}
  .adx-row > .c-cls{grid-column:1 / -1;order:-1;}
  .adx-row > .c-time{order:0;}
  .adx-row [data-l]::before{content:attr(data-l);display:block;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-faint);margin-bottom:4px;}
  .adx-row > .c-act{align-self:end;}
}
@media (max-width:768px){
  .wrapper,html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper{margin-left:0 !important;margin-right:0 !important;width:100% !important;}
}
@media (max-width:600px){
  .page-content,.page-container{padding:0 !important;}
  .adx{padding:12px 10px 96px;}
  .adx-hero{padding:16px;border-radius:22px;gap:14px;}
  .adx-ring{width:92px;height:92px;} .adx-ring::before{inset:9px;} .adx-ring b{font-size:22px;} .adx-ring b small{font-size:14px;} .adx-ring span{font-size:10.5px;}
  .adx-title{font-size:25px;} .adx-sub{font-size:14.5px;} .adx-status{font-size:13px;}
  .adx-week{gap:2px;padding:5px;border-radius:18px;}
  .adx-day{padding:7px 0 8px;border-radius:12px;} .adx-day b{font-size:17px;} .adx-day em{display:none;} .adx-day small{font-size:11px;}
  .adx-kpis{gap:10px;}
  .adx-kpi{padding:12px;border-radius:16px;} .adx-kpi-v{font-size:24px;} .adx-kpi-hd{font-size:13px;}
  .adx-bar-row{flex-direction:column;align-items:stretch;}
  .adx-tabs{width:100%;} .adx-tabs button{flex:1;justify-content:center;padding:8px 6px;font-size:14px;}
  .adx-search{min-width:0;}
  .adx-panel{padding:0;background:none !important;border:0 !important;box-shadow:none !important;-webkit-backdrop-filter:none;backdrop-filter:none;}
  .adx-row{background:var(--ix-card);border:1px solid var(--ix-line);box-shadow:var(--ix-shadow);margin-top:10px;border-radius:18px;}
  .adx-row > .c-team,.adx-row > .c-st{grid-column:1 / -1;}
  .adx-row > .c-act{grid-column:2;order:0;align-self:center;}
  .adx-row > .c-team,.adx-row > .c-st{order:1;}
  .np-modal{max-width:100%;}
}
</style>

<div class="adx m-keep">
 <div class="adx-in">

  <!-- ── hero ── -->
  <section class="adx-hero adx-glass">
    <div class="adx-ring" id="adxRing" style="--p:<?= $pctDone ?>" role="img" aria-label="<?= $kDone ?> of <?= $kClasses ?> classes marked">
      <div><b><span id="adxRingDone"><?= $kDone ?></span><small>/<?= $kClasses ?></small></b><span>CLASSES MARKED</span></div>
    </div>
    <div style="min-width:0;">
      <?php if ($openCls > 0): /* V5.7.001 — arrived from a class link: offer the way back */ ?>
        <a data-back href="<?= base_url('admin/classes/view/' . $openCls) ?>" class="adx-back"><i class="ri-arrow-left-line"></i> Back to class</a>
      <?php endif; ?>
      <h1 class="adx-title">Take <em>Attendance</em></h1>
      <p class="adx-sub"><b><?= date('l, F j, Y', strtotime($date)) ?></b><?= $isToday ? '<span class="adx-today">Today</span>' : '' ?> · <?= $kClasses ?> class<?= $kClasses === 1 ? '' : 'es' ?> held · <?= number_format($kStud) ?> students</p>
      <span class="adx-status <?= $kClasses === 0 ? 'na' : ($kTodo === 0 ? 'ok' : '') ?>" id="adxStatus">
        <i class="<?= $kClasses === 0 ? 'ri-calendar-line' : ($kTodo === 0 ? 'ri-check-line' : 'ri-time-line') ?>"></i>
        <span><?= $kClasses === 0 ? 'No classes on this day' : ($kTodo === 0 ? 'Every class is marked' : $kTodo . ' class' . ($kTodo === 1 ? '' : 'es') . ' still to mark') ?></span>
      </span>
    </div>
    <div class="adx-tools">
      <form method="GET" class="adx-datenav" data-tour="attendance-date">
        <a href="<?= $url($prevDate) ?>" title="Previous day" aria-label="Previous day"><i class="ri-arrow-left-s-line"></i></a>
        <input type="date" name="date" value="<?= esc($date, 'attr') ?>" onchange="this.form.submit()" aria-label="Date">
        <a href="<?= $url($nextDate) ?>" title="Next day" aria-label="Next day"><i class="ri-arrow-right-s-line"></i></a>
        <?php if (! $isToday): ?><a class="adx-tbtn" href="<?= $url($today) ?>">Today</a><?php endif; ?>
      </form>
      <div class="adx-btns">
        <a class="adx-btn sec" href="<?= base_url('admin/school-attendance/summary') ?>" title="Semester report: which sessions were never marked, by class, teacher and marker"><i class="ri-bar-chart-box-line"></i> Semester summary</a>
      </div>
    </div>
  </section>

  <!-- ── week strip ── -->
  <nav class="adx-week adx-glass" aria-label="This week">
    <?php foreach ($week as $w):
        $isSel  = $w['date'] === $date;
        $held   = $isSel ? $kClasses : (int) $w['held'];
        $marked = $isSel ? $kDone : (int) $w['marked'];
        $past   = $w['date'] <= $today;
    ?>
      <a class="adx-day <?= $isSel ? 'sel' : '' ?> <?= $w['date'] === $today ? 'is-today' : '' ?> <?= $held === 0 ? 'off' : '' ?>" href="<?= $url($w['date']) ?>"
         <?= $isSel ? 'aria-current="date"' : '' ?> title="<?= date('l, M j', strtotime($w['date'])) ?>: <?= $held ?> class<?= $held === 1 ? '' : 'es' ?>, <?= $marked ?> marked">
        <small><?= date('D', strtotime($w['date'])) ?></small>
        <b><?= date('j', strtotime($w['date'])) ?></b>
        <span class="dots"><?php for ($i = 0; $i < min($held, 6); $i++): ?><i class="<?= $i < $marked ? 'on' : ($past ? 'miss' : '') ?>"></i><?php endfor; ?></span>
        <em><?= $held === 0 ? 'No classes' : ($past ? $marked . '/' . $held . ' marked' : $held . ' class' . ($held === 1 ? '' : 'es')) ?></em>
      </a>
    <?php endforeach; ?>
  </nav>

  <!-- ── KPIs ── -->
  <section class="adx-kpis">
    <div class="adx-kpi adx-glass">
      <div class="adx-kpi-hd"><span class="adx-kpi-ic k-ind"><i class="ri-book-open-line"></i></span>Classes held</div>
      <div class="adx-kpi-v"><?= $kClasses ?></div>
      <div class="adx-kpi-ft"><?= number_format($kStud) ?> students enrolled in them</div>
    </div>
    <div class="adx-kpi adx-glass">
      <div class="adx-kpi-hd"><span class="adx-kpi-ic k-ok"><i class="ri-checkbox-circle-line"></i></span>Marked</div>
      <div class="adx-kpi-v"><span id="adxKDone"><?= $kDone ?></span> <small>/ <?= $kClasses ?></small></div>
      <div class="adx-kpi-ft">classes with attendance saved</div>
    </div>
    <div class="adx-kpi adx-glass">
      <div class="adx-kpi-hd"><span class="adx-kpi-ic k-warn"><i class="ri-time-line"></i></span>To mark</div>
      <div class="adx-kpi-v" id="adxKTodo"><?= $kTodo ?></div>
      <div class="adx-kpi-ft">classes with no attendance yet</div>
    </div>
    <div class="adx-kpi adx-glass">
      <div class="adx-kpi-hd"><span class="adx-kpi-ic k-sky"><i class="ri-user-follow-line"></i></span>Attendance rate</div>
      <div class="adx-kpi-v"><?= $rate === null ? '—' : rtrim(rtrim(number_format($rate, 1), '0'), '.') . '%' ?></div>
      <?php if (array_sum($sum) > 0): ?>
        <div class="adx-mix" title="Present <?= $sum['present'] ?> · Late <?= $sum['late'] ?> · Absent <?= $sum['absent'] ?> · Excused <?= $sum['excused'] ?>">
          <i class="c-pr" style="width:<?= $sum['present'] / $mixDen * 100 ?>%"></i><i class="c-la" style="width:<?= $sum['late'] / $mixDen * 100 ?>%"></i>
          <i class="c-ab" style="width:<?= $sum['absent'] / $mixDen * 100 ?>%"></i><i class="c-ex" style="width:<?= $sum['excused'] / $mixDen * 100 ?>%"></i>
        </div>
        <div class="adx-kpi-ft"><?= $sum['present'] ?> present · <?= $sum['late'] ?> late · <?= $sum['absent'] ?> absent · <?= $sum['excused'] ?> excused</div>
      <?php else: ?>
        <div class="adx-kpi-ft">shown once attendance is saved</div>
      <?php endif; ?>
    </div>
  </section>

  <div class="adx-views"><?= $this->include('partials/saved_views') ?></div>

  <!-- ── toolbar ── -->
  <?php if ($kClasses > 0): ?>
  <div class="adx-bar-row">
    <div class="adx-tabs adx-glass" role="tablist" aria-label="Filter classes">
      <button type="button" class="on" data-f="all" role="tab" aria-selected="true">All <em data-c="all"><?= $kClasses ?></em></button>
      <button type="button" data-f="todo" role="tab" aria-selected="false">To mark <em data-c="todo"><?= $kTodo ?></em></button>
      <button type="button" data-f="done" role="tab" aria-selected="false">Marked <em data-c="done"><?= $kDone ?></em></button>
    </div>
    <label class="adx-search adx-glass"><i class="ri-search-line"></i><input type="search" id="adxQ" placeholder="Search class, teacher or studio" aria-label="Search"></label>
  </div>
  <?php endif; ?>

  <!-- ── class list ── -->
  <section class="adx-panel adx-glass">
    <?php if (! $classes): ?>
      <div class="adx-empty"><i class="ri-calendar-line"></i>No classes are held on <?= date('l, M j', strtotime($date)) ?>.<br>
        Pick another day in the week strip, or <a href="<?= $url($today) ?>">go to today</a>.</div>
    <?php else: ?>
      <div class="adx-head"><span>Time</span><span>Class</span><span>Teaching team</span><span>Attendance</span><span></span></div>
      <?php foreach ($classes as $c):
          $m   = $c['marked'];
          $st  = $state($c);
          $enr = (int) $c['enrolled_count'];
          $w   = $when($c);
          $team = $c['team'] ?? [];
          $search = mb_strtolower($c['name'] . ' ' . implode(' ', array_column($team, 'name')) . ' ' . ($c['location_name'] ?? '') . ' ' . ($c['semester_name'] ?? ''));
      ?>
      <div class="adx-row" data-row data-state="<?= $st ?>" data-enrolled="<?= $enr ?>" data-q="<?= esc($search, 'attr') ?>">
        <div class="c-time adx-time" data-l="Time">
          <b><?= $tfmt($c['start_time'] ?? '') ?: '—' ?></b>
          <?php if (! empty($c['end_time'])): ?><small>to <?= $tfmt($c['end_time']) ?></small><?php endif; ?>
          <?php if (! empty($c['is_makeup'])): ?><span class="adx-tag mk">Makeup</span><?php elseif ($w): ?><span class="adx-tag <?= $w[0] ?>"><?= $w[1] ?></span><?php endif; ?>
        </div>
        <div class="c-cls">
          <a class="adx-name" href="<?= base_url('admin/classes/view/' . (int) $c['id']) ?>"><?= esc($c['name']) ?></a>
          <div class="adx-meta">
            <?php if (! empty($c['location_name'])): ?><span><i class="ri-map-pin-2-line"></i><?= esc($c['location_name']) ?></span><?php endif; ?>
            <span><i class="ri-group-line"></i><?= $enr ?> student<?= $enr === 1 ? '' : 's' ?></span>
          </div>
        </div>
        <div class="c-team" data-l="Teaching team">
          <?php if ($team): ?>
            <div class="adx-team">
              <?php foreach ($team as $tm):
                  $isT  = in_array($tm['user_role'], ['teacher', 'asst_teacher'], true);
                  $tag  = $isT ? 'a' : 'span';
                  $href = $isT ? ' href="' . base_url('admin/teachers/view/' . (int) $tm['id']) . '"' : '';
              ?>
                <<?= $tag . $href ?> class="adx-tm" title="<?= esc($tm['name'], 'attr') ?> — <?= $teamLbl[$tm['role']] ?? ucfirst($tm['role']) ?>">
                  <span class="adx-av" style="--h:<?= $hue((int) $tm['id']) ?>"><?= esc($initials($tm['name'])) ?></span>
                  <span><?= esc($tm['name']) ?></span>
                  <em class="adx-role r-<?= esc($tm['role'], 'attr') ?>"><?= $teamLbl[$tm['role']] ?? esc(ucfirst($tm['role'])) ?></em>
                </<?= $tag ?>>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <span class="adx-none-t">No teacher assigned</span>
          <?php endif; ?>
        </div>
        <div class="c-st" data-l="Attendance" data-statuscell="<?= (int) $c['id'] ?>">
          <div class="adx-st-top">
            <span class="adx-pill p-<?= $st ?>"><?= $st === 'done' ? '<i class="ri-check-line"></i> Marked' : ($st === 'part' ? 'Partly marked' : 'Not marked') ?></span>
            <span class="adx-cnt"><?= (int) $m['marked'] ?>/<?= $enr ?></span>
          </div>
          <?php if ($m['marked'] > 0): ?>
            <div class="adx-chips"><span class="ch-p">P <?= $m['present'] ?></span><span class="ch-l">L <?= $m['late'] ?></span><span class="ch-a">A <?= $m['absent'] ?></span><span class="ch-e">E <?= $m['excused'] ?></span></div>
            <?php if (! empty($c['markers'])): $mk = $c['markers'][0]; ?>
              <div class="adx-by"><?= $mk['user_id'] === null ? 'Marker not recorded' : 'by <b>' . esc($mk['name']) . '</b>' ?><?= $mk['last_at'] ? ' · ' . date('M j, g:i A', strtotime($mk['last_at'])) : '' ?><?= count($c['markers']) > 1 ? ' +' . (count($c['markers']) - 1) . ' more' : '' ?></div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <div class="c-act">
          <button type="button" class="adx-go manage-btn <?= $m['marked'] > 0 ? 'edit' : '' ?>" onclick="openManage(<?= (int) $c['id'] ?>)" data-tour="attendance-mark">
            <i class="ri-<?= $m['marked'] > 0 ? 'edit-line' : 'check-double-line' ?>"></i> <?= $m['marked'] > 0 ? 'Edit' : 'Mark' ?>
          </button>
        </div>
      </div>
      <?php endforeach; ?>
      <div class="adx-empty" data-none hidden><i class="ri-search-line"></i>No classes match.</div>
    <?php endif; ?>
  </section>

  <div class="adx-foot adx-glass">
    <i class="ri-information-line"></i>
    <div>This page is for <b>taking attendance on one day</b>: pick a day, then mark each class. To see which past sessions were <b>never marked</b> across the semester, by class, teacher and marker, open the
      <a href="<?= base_url('admin/school-attendance/summary') ?>">Semester summary</a>. Classes cancelled or moved on the calendar are left out, and makeup sessions moved onto this day are included.</div>
  </div>
 </div>
</div>

<!-- Manage Attendance modal -->
<div class="np-overlay" id="m-att">
  <div class="np-modal" role="dialog" aria-modal="true" aria-label="Manage attendance">
    <div class="att-hd"><h3><i class="ri-calendar-check-line"></i> Manage Attendance</h3><button class="np-x" onclick="closeAtt()" aria-label="Close">&times;</button></div>
    <div class="att-body" id="att-body"><div style="padding:50px;text-align:center;color:var(--text-faint);">Loading…</div></div>
    <div class="att-foot">
      <button class="abtn ghost" onclick="markAllPresent()"><i class="ri-checkbox-multiple-line"></i> Mark All Present</button>
      <button class="abtn save" id="att-save" onclick="saveAttendance()"><i class="ri-save-line"></i> Save Attendance</button>
    </div>
  </div>
</div>
<div id="att-toast"></div>

<script>
const ATT_BASE = '<?= base_url('admin/school-attendance') ?>';
const ATT_DATE = '<?= esc($date, 'js') ?>';
let attClass = null;
const ATTR_OBSERVER_DISABLED = true;
function getCsrfToken() { const m = document.cookie.match(/csrf_test_name=([^;]+)/); return m ? decodeURIComponent(m[1]) : '<?= csrf_hash() ?>'; }
function csrfHeaders() { return {'X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':getCsrfToken()}; }

function shiftDate(d){ const i=document.querySelector('input[name=date]'); /* V5.9.624 — pure calendar-date maths in UTC, so the result never depends on the browser's timezone */ const dt=new Date(i.value+'T00:00:00Z'); dt.setUTCDate(dt.getUTCDate()+d); i.value=dt.toISOString().slice(0,10); i.form.submit(); }
function attToast(msg, ok=true){ const t=document.getElementById('att-toast'); t.textContent=msg; t.style.background=ok?'#065f46':'#991b1b'; t.style.opacity='1'; t.style.transform='translateX(-50%) translateY(0)'; clearTimeout(window._att); window._att=setTimeout(()=>{t.style.opacity='0';t.style.transform='translateX(-50%) translateY(20px)';},2600); }
function closeAtt(){ document.getElementById('m-att').classList.remove('open'); }

async function openManage(id){
  attClass = id;
  const body = document.getElementById('att-body');
  body.innerHTML = '<div style="padding:50px;text-align:center;color:var(--text-faint);">Loading…</div>';
  document.getElementById('m-att').classList.add('open');
  const sb = document.getElementById('att-save'); sb.disabled = false;
  try {
    const r = await fetch(ATT_BASE + '/roster/' + id + '?date=' + encodeURIComponent(ATT_DATE), {headers:{'X-Requested-With':'XMLHttpRequest'}});
    body.innerHTML = await r.text();
    const marked = document.querySelector('.att-roster')?.dataset.marked === '1';
    sb.innerHTML = '<i class="ri-save-line"></i> ' + (marked ? 'Update Attendance' : 'Save Attendance');
    attSummary();
  } catch(e){ body.innerHTML = '<div style="padding:40px;text-align:center;color:#b91c1c;font-weight:600;">Failed to load roster.</div>'; }
}
function attSummary(){
  const c = {present:0,absent:0,late:0,excused:0};
  document.querySelectorAll('#att-form input[type=radio]:checked').forEach(r => { if (c[r.value] !== undefined) c[r.value]++; });
  ['present','absent','late','excused'].forEach(k => { const el = document.getElementById('ct-'+k); if (el) el.textContent = c[k]; });
}
function markAllPresent(){ document.querySelectorAll('#att-form .seg-present input').forEach(r => r.checked = true); attSummary(); }
async function saveAttendance(){
  const f = document.getElementById('att-form'); if (!f) return;
  const btn = document.getElementById('att-save'); const lbl = btn.innerHTML; btn.disabled = true; btn.innerHTML = 'Saving…';
  try {
    const r = await fetch(ATT_BASE + '/save', {method:'POST', body:new FormData(f), headers:csrfHeaders()});
    const d = await r.json();
    if (d.ok){ attToast(d.msg); closeAtt(); updateRow(attClass, d.stats); }
    else { attToast(d.msg || 'Could not save', false); btn.disabled = false; btn.innerHTML = lbl; }
  } catch(e){ attToast('Could not save attendance', false); btn.disabled = false; btn.innerHTML = lbl; }
}

/* in-place refresh of one row + the counters after a save */
function updateRow(id, s){
  const cell = document.querySelector('[data-statuscell="'+id+'"]'); if (!cell) return;
  const row  = cell.closest('[data-row]');
  const enr  = parseInt(row.dataset.enrolled || '0', 10);
  const n    = (s && s.marked) || 0;
  const st   = n === 0 ? 'todo' : (n >= enr ? 'done' : 'part');
  const pill = st === 'done' ? '<i class="ri-check-line"></i> Marked' : (st === 'part' ? 'Partly marked' : 'Not marked');
  const by   = cell.querySelector('.adx-by');
  cell.innerHTML = '<div class="adx-st-top"><span class="adx-pill p-'+st+'">'+pill+'</span><span class="adx-cnt">'+n+'/'+enr+'</span></div>'
    + (n > 0 ? '<div class="adx-chips"><span class="ch-p">P '+s.present+'</span><span class="ch-l">L '+s.late+'</span><span class="ch-a">A '+s.absent+'</span><span class="ch-e">E '+s.excused+'</span></div>'
             + '<div class="adx-by">by <b>you</b> · just now</div>' : '');
  row.dataset.state = st;
  const mb = row.querySelector('.adx-go');
  if (mb) { mb.classList.toggle('edit', n > 0); mb.innerHTML = '<i class="ri-'+(n>0?'edit-line':'check-double-line')+'"></i> '+(n>0?'Edit':'Mark'); }
  refreshCounts();
}
function refreshCounts(){
  const rows = [...document.querySelectorAll('.adx [data-row]')];
  const done = rows.filter(r => r.dataset.state !== 'todo').length, todo = rows.length - done;
  const set = (sel, v) => { const el = document.querySelector(sel); if (el) el.textContent = v; };
  set('#adxRingDone', done); set('#adxKDone', done); set('#adxKTodo', todo);
  set('[data-c=done]', done); set('[data-c=todo]', todo);
  const ring = document.getElementById('adxRing'); if (ring && rows.length) ring.style.setProperty('--p', Math.round(done / rows.length * 100));
  const stEl = document.getElementById('adxStatus');
  if (stEl && rows.length) {
    stEl.classList.toggle('ok', todo === 0);
    stEl.querySelector('i').className = todo === 0 ? 'ri-check-line' : 'ri-time-line';
    stEl.querySelector('span').textContent = todo === 0 ? 'Every class is marked' : todo + ' class' + (todo === 1 ? '' : 'es') + ' still to mark';
  }
  applyFilter();
}

/* filter tabs + search */
let adxF = 'all';
function applyFilter(){
  const q = (document.getElementById('adxQ')?.value || '').trim().toLowerCase();
  let shown = 0;
  document.querySelectorAll('.adx [data-row]').forEach(r => {
    const okF = adxF === 'all' || (adxF === 'todo' ? r.dataset.state === 'todo' : r.dataset.state !== 'todo');
    const okQ = !q || (r.dataset.q || '').includes(q);
    r.hidden = !(okF && okQ); if (!r.hidden) shown++;
  });
  const none = document.querySelector('.adx [data-none]'); if (none) none.hidden = shown > 0;
}
document.querySelectorAll('.adx-tabs [data-f]').forEach(b => b.addEventListener('click', () => {
  adxF = b.dataset.f;
  document.querySelectorAll('.adx-tabs [data-f]').forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b); });
  applyFilter();
}));
document.getElementById('adxQ')?.addEventListener('input', applyFilter);

document.getElementById('m-att').addEventListener('click', e => { if (e.target.id === 'm-att') closeAtt(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeAtt(); });
// auto-open from the legacy ?open=<classId> redirect
(function(){ const o = new URLSearchParams(location.search).get('open'); if (o) openManage(parseInt(o)); })();
</script>
<?= $this->endSection() ?>
