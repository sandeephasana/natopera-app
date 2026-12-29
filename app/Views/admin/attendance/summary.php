<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Attendance Summary — marking compliance, class-wise, teacher-wise and by marker.
 * V5.8.400 page · V5.9.600 redesign ("Iris" glass, matches the school dashboard) and
 * full class TEAMS (lead + co-teachers + assistants) from AttendanceComplianceService.
 *
 * @var array    $report              AttendanceComplianceService::build()
 * @var array    $semesters           SemesterService::selectorOptions()
 * @var int|null $selectedSemesterId
 * @var string   $view                'class' | 'teacher' | 'marker'
 */
$t       = $report['totals'];
$classes = $report['classes'];
$tchs    = $report['teachers'];
$mkrs    = $report['markers'] ?? [];
$roleLbl = \App\Services\AttendanceComplianceService::ROLE_LABEL;
$asOf    = $report['asOf'];
$fmtPct  = static fn ($p) => $p === null ? '—' : rtrim(rtrim(number_format((float) $p, 1), '0'), '.') . '%';
$tone    = static fn ($p) => $p === null ? 'na' : ($p >= 90 ? 'ok' : ($p >= 50 ? 'mid' : 'low'));
$markUrl = static fn (string $d, int $cid) => base_url('admin/school-attendance?date=' . $d . '&open=' . $cid);
$teamLbl = ['lead' => 'Lead', 'teacher' => 'Teacher', 'assistant' => 'Assistant', 'substitute' => 'Substitute'];
$initials = static function (string $name): string {
    $name  = trim(preg_replace('/\s*\(.*\)$/', '', $name));
    $parts = preg_split('/\s+/', $name) ?: [];
    $out   = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
    return $out !== '' ? $out : '?';
};
$hue = static fn (int $id) => [199, 205, 188, 160, 212, 175, 194, 168][$id % 8];
/** Missing dates grouped by month: ['Nov 2026' => [dates…]] */
$byMonth = static function (array $dates): array {
    $g = [];
    foreach ($dates as $d) {
        $g[date('M Y', strtotime(is_array($d) ? $d['date'] : $d))][] = $d;
    }
    return $g;
};
$semName = 'All semesters';
foreach ($semesters as $s) {
    if ((int) $s['id'] === (int) $selectedSemesterId) {
        $semName = $s['name'];
    }
}
$pct     = (float) ($t['pct'] ?? 0);
$rateMix = max(1, $t['present'] + $t['late'] + $t['absent'] + $t['excused']);
// classes that most need marking (for the strip under the hero)
$behind = array_values(array_filter($classes, static fn ($c) => count($c['missing']) > 0));
usort($behind, static fn ($a, $b) => count($b['missing']) <=> count($a['missing']));
$behind = array_slice($behind, 0, 4);
?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
/* ═════ V5.9.600 — Attendance Summary, "Iris" glass (same tokens as the school dashboard) ═════ */
.asx{
  --ix-1:#0284c7; --ix-2:#0ea5e9; --ix-3:#0ea5e9; --ix-ok:#10b981; --ix-warn:#f59e0b; --ix-bad:#f43f5e;
  --ix-grad:linear-gradient(135deg,#0284c7 0%,#0ea5e9 55%,#3db1ff 100%);
  --ix-card:rgba(255,255,255,.78); --ix-line:rgba(14,165,233,.12); --ix-soft:rgba(14,165,233,.06);
  --ix-row:rgba(255,255,255,.62);
  --ix-shadow:0 1px 0 rgba(255,255,255,.9) inset,0 18px 40px -28px rgba(7,89,133,.35);
  font-family:'EB Garamond',Garamond,'Times New Roman',Georgia,serif;color:var(--text-primary);
  min-height:100vh;padding:20px 26px 48px;
  background:
    radial-gradient(700px 420px at 92% -6%,rgba(61,177,255,.16),transparent 70%),
    radial-gradient(640px 420px at 6% 2%,rgba(14,165,233,.12),transparent 70%),
    radial-gradient(760px 520px at 50% 60%,rgba(125,211,252,.08),transparent 70%),
    linear-gradient(180deg,#f2f8ff 0,#f0f6fc 520px,#f5f7fa 1200px);
}
html[data-bs-theme=dark] .asx{
  --ix-card:rgba(13,23,38,.72); --ix-line:rgba(56,189,248,.2); --ix-soft:rgba(56,189,248,.1); --ix-row:rgba(255,255,255,.035);
  --ix-shadow:0 0 0 1px rgba(56,189,248,.06) inset,0 20px 44px -26px rgba(0,0,0,.9),0 0 32px -18px rgba(14,165,233,.45);
  background:
    radial-gradient(700px 420px at 92% -6%,rgba(61,177,255,.22),transparent 70%),
    radial-gradient(640px 420px at 4% 4%,rgba(34,211,238,.14),transparent 70%),
    radial-gradient(800px 560px at 50% 62%,rgba(2,132,199,.12),transparent 70%),
    #07111f;
}
.asx-in{max-width:1480px;margin:0 auto;}
.asx-glass{background:var(--ix-card);border:1px solid var(--ix-line);box-shadow:var(--ix-shadow);
  -webkit-backdrop-filter:blur(18px) saturate(150%);backdrop-filter:blur(18px) saturate(150%);}
[hidden]{display:none !important;}

/* ── hero ── */
.asx-hero{position:relative;overflow:hidden;border-radius:28px;padding:22px 28px;display:grid;
  grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:26px;margin-bottom:16px;
  background:radial-gradient(520px 300px at 82% 40%,rgba(61,177,255,.16),transparent 70%),
             radial-gradient(420px 260px at 0 0,rgba(14,165,233,.10),transparent 70%),var(--ix-card);}
html[data-bs-theme=dark] .asx-hero{background:radial-gradient(520px 300px at 82% 40%,rgba(61,177,255,.28),transparent 70%),
             radial-gradient(420px 260px at 0 0,rgba(34,211,238,.14),transparent 70%),var(--ix-card);}
.asx-ring{--p:0;width:132px;height:132px;border-radius:50%;display:grid;place-items:center;position:relative;flex:0 0 auto;
  background:conic-gradient(from -90deg,#0284c7 0,#0ea5e9 calc(var(--p)*.6%),#3db1ff calc(var(--p)*1%),var(--ix-soft) 0);}
.asx-ring::before{content:'';position:absolute;inset:12px;border-radius:50%;background:var(--bs-body-bg,#fff);
  box-shadow:0 0 0 1px var(--ix-line) inset;}
html[data-bs-theme=dark] .asx-ring::before{background:#0f1b2d;}
.asx-ring > div{position:relative;text-align:center;line-height:1;}
.asx-ring b{display:block;font-size:31px;font-weight:800;letter-spacing:-.6px;}
.asx-ring span{display:block;margin-top:4px;font-size:12.5px;font-weight:700;color:var(--text-secondary);letter-spacing:.3px;}
.asx-back{display:inline-flex;align-items:center;gap:4px;font-size:14px;font-weight:700;color:var(--ix-2);text-decoration:none;margin-bottom:4px;}
html[data-bs-theme=dark] .asx-back{color:#7dd3fc;}
.asx-title{font-size:34px;line-height:1.08;font-weight:800;letter-spacing:-.5px;margin:0;}
.asx-title em{font-style:normal;background:var(--ix-grad);-webkit-background-clip:text;background-clip:text;color:transparent;}
html[data-bs-theme=dark] .asx-title em{background:linear-gradient(135deg,#67e8f9,#38bdf8 60%,#bae6fd);-webkit-background-clip:text;background-clip:text;}
.asx-sub{margin:6px 0 0;font-size:15.5px;color:var(--text-secondary);}
.asx-sub b{color:var(--text-primary);}
.asx-status{display:inline-flex;align-items:center;gap:8px;margin-top:12px;padding:6px 12px 6px 6px;border-radius:999px;font-size:14px;font-weight:700;
  background:rgba(255,255,255,.7);border:1px solid var(--ix-line);}
html[data-bs-theme=dark] .asx-status{background:rgba(255,255,255,.05);}
.asx-status i{width:26px;height:26px;border-radius:50%;display:grid;place-items:center;color:#fff;font-size:14px;background:linear-gradient(145deg,#fb7185,#e11d48);}
.asx-status.ok i{background:linear-gradient(145deg,#34d399,#059669);}
.asx-tools{display:flex;flex-direction:column;gap:10px;align-items:stretch;min-width:260px;}
.asx-sem{display:flex;align-items:center;gap:8px;padding:6px 8px 6px 14px;border-radius:16px;background:rgba(255,255,255,.7);border:1px solid var(--ix-line);}
html[data-bs-theme=dark] .asx-sem{background:rgba(255,255,255,.05);}
.asx-sem i{color:var(--ix-2);font-size:17px;}
.asx-sem select{flex:1;min-width:0;max-width:320px;border:0;background:transparent;color:var(--text-primary);font-family:inherit;font-size:15px;font-weight:700;padding:5px 2px;outline:none;}
html[data-bs-theme=dark] .asx-sem select option{background:#0f1b2d;}
.asx-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:44px;padding:0 18px;border-radius:999px;font-family:inherit;font-size:15.5px;font-weight:800;
  text-decoration:none !important;background:var(--ix-grad);color:#fff !important;box-shadow:0 12px 26px -12px rgba(14,165,233,.8);transition:transform .15s;}
.asx-btn:hover{transform:translateY(-2px);}

/* ── KPI cards ── */
.asx-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px;margin-bottom:16px;}
.asx-kpi{border-radius:20px;padding:15px 16px 14px;min-width:0;display:flex;flex-direction:column;gap:9px;}
.asx-kpi-hd{display:flex;align-items:center;gap:10px;font-size:14px;font-weight:700;color:var(--text-secondary);}
.asx-kpi-ic{width:34px;height:34px;border-radius:11px;display:grid;place-items:center;font-size:17px;flex:0 0 auto;}
.asx-kpi-v{font-size:30px;font-weight:800;letter-spacing:-.6px;line-height:1;}
.asx-kpi-v small{font-size:17px;font-weight:700;color:var(--text-secondary);letter-spacing:0;}
.asx-kpi-ft.asx-wrap{white-space:normal;line-height:1.35;}
.asx-kpi-ft{font-size:13px;font-weight:600;color:var(--text-secondary);display:flex;align-items:center;gap:7px;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.k-ind{background:rgba(2,132,199,.12);color:#0284c7;} .k-bad{background:rgba(244,63,94,.12);color:#e11d48;}
.k-vio{background:rgba(14,165,233,.12);color:#0ea5e9;} .k-sky{background:rgba(14,165,233,.13);color:#0284c7;} .k-ok{background:rgba(16,185,129,.13);color:#059669;}
html[data-bs-theme=dark] .k-ind{color:#7dd3fc;} html[data-bs-theme=dark] .k-vio{color:#7dd3fc;} html[data-bs-theme=dark] .k-sky{color:#7dd3fc;}
html[data-bs-theme=dark] .k-ok{color:#6ee7b7;} html[data-bs-theme=dark] .k-bad{color:#fda4af;}
.asx-bar{flex:1;min-width:40px;height:7px;border-radius:99px;background:var(--ix-soft);overflow:hidden;display:flex;}
.asx-bar i{display:block;height:100%;}
.asx-mix{height:9px;border-radius:99px;overflow:hidden;display:flex;gap:2px;background:transparent;}
.asx-mix i{display:block;height:100%;border-radius:99px;}
.c-pr{background:#10b981;} .c-la{background:#f59e0b;} .c-ab{background:#f43f5e;} .c-ex{background:#0ea5e9;}

/* ── needs-marking strip ── */
.asx-strip{border-radius:22px;padding:14px 16px;margin-bottom:16px;display:flex;align-items:center;gap:14px;}
.asx-strip-lbl{display:flex;align-items:center;gap:10px;font-size:15px;font-weight:800;white-space:nowrap;}
.asx-strip-lbl i{width:34px;height:34px;border-radius:11px;display:grid;place-items:center;background:rgba(244,63,94,.12);color:#e11d48;font-size:17px;}
.asx-strip-list{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;flex:1;min-width:0;}
.asx-chipcard{display:flex;align-items:center;gap:10px;min-width:0;padding:9px 12px;border-radius:14px;background:var(--ix-row);border:1px solid var(--ix-line);
  text-decoration:none !important;color:var(--text-primary);transition:transform .15s,border-color .15s;}
.asx-chipcard:hover{transform:translateY(-2px);border-color:rgba(14,165,233,.35);}
.asx-chipcard b{flex:0 0 auto;min-width:38px;height:30px;padding:0 8px;border-radius:10px;display:grid;place-items:center;font-size:15px;font-weight:800;color:#e11d48;background:rgba(244,63,94,.10);}
.asx-chipcard span{min-width:0;font-size:14px;font-weight:700;line-height:1.25;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}

/* ── toolbar ── */
.asx-bar-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px;}
.asx-tabs{display:inline-flex;padding:4px;gap:4px;border-radius:16px;}
.asx-tabs button{border:0;background:none;font-family:inherit;font-size:15px;font-weight:800;color:var(--text-secondary);padding:8px 16px;border-radius:12px;cursor:pointer;
  display:inline-flex;align-items:center;gap:7px;white-space:nowrap;}
.asx-tabs button em{font-style:normal;font-size:12.5px;font-weight:800;padding:1px 7px;border-radius:99px;background:var(--ix-soft);color:var(--ix-2);}
.asx-tabs button.on{background:var(--ix-grad);color:#fff;box-shadow:0 10px 22px -12px rgba(14,165,233,.8);}
.asx-tabs button.on em{background:rgba(255,255,255,.22);color:#fff;}
.asx-filter{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.asx-search{display:flex;align-items:center;gap:8px;height:42px;padding:0 14px;border-radius:14px;min-width:240px;}
.asx-search i{color:var(--text-secondary);}
.asx-search input{border:0;background:transparent;outline:none;color:var(--text-primary);font-family:inherit;font-size:15px;flex:1;min-width:0;}
.asx-switch{display:inline-flex;align-items:center;gap:9px;height:42px;padding:0 14px;border-radius:14px;font-size:14.5px;font-weight:700;color:var(--text-secondary);cursor:pointer;user-select:none;}
.asx-switch input{position:absolute;opacity:0;pointer-events:none;}
.asx-switch s{width:36px;height:21px;border-radius:99px;background:rgba(100,116,139,.3);position:relative;transition:background .2s;flex:0 0 auto;}
.asx-switch s::after{content:'';position:absolute;top:3px;left:3px;width:15px;height:15px;border-radius:50%;background:#fff;transition:transform .2s;box-shadow:0 1px 3px rgba(0,0,0,.25);}
.asx-switch input:checked + s{background:var(--ix-2);}
.asx-switch input:checked + s::after{transform:translateX(15px);}
.asx-switch input:focus-visible + s{outline:2px solid var(--ix-2);outline-offset:2px;}

/* ── list panel ── */
.asx-panel{border-radius:24px;padding:8px;}
.asx-head,.asx-row{display:grid;align-items:center;gap:18px;padding:12px 16px;}
.asx-head{font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:var(--text-secondary);padding-bottom:6px;}
.asx-row{border-radius:16px;background:var(--ix-row);border:1px solid transparent;margin-top:6px;transition:border-color .15s,box-shadow .15s;}
.asx-row:hover{border-color:var(--ix-line);box-shadow:0 12px 24px -20px rgba(7,89,133,.45);}
.g-class{grid-template-columns:minmax(0,1.3fr) minmax(0,1.75fr) minmax(0,1.15fr) 140px 92px;}
.g-teacher{grid-template-columns:minmax(0,1.3fr) minmax(0,1.3fr) minmax(0,1.1fr) 150px 96px;}
.g-marker{grid-template-columns:minmax(0,1.5fr) 110px minmax(0,1.3fr) 90px 170px;}
.asx-num{text-align:right;font-variant-numeric:tabular-nums;}
.asx-name{font-size:16.5px;font-weight:800;line-height:1.25;color:var(--text-primary);text-decoration:none;}
a.asx-name:hover{color:var(--ix-2);}
.asx-meta{margin-top:3px;font-size:13.5px;color:var(--text-secondary);display:flex;flex-wrap:wrap;gap:4px 10px;}
.asx-meta i{color:var(--ix-2);margin-right:2px;}
.asx-person{display:flex;align-items:center;gap:12px;min-width:0;}
.asx-av{flex:0 0 auto;width:40px;height:40px;border-radius:13px;display:grid;place-items:center;font-size:15px;font-weight:800;color:#fff;
  background:linear-gradient(145deg,hsl(var(--h) 80% 62%),hsl(calc(var(--h) + 12) 75% 42%));box-shadow:0 8px 18px -10px hsl(var(--h) 70% 40%);}
.asx-av.sm{width:30px;height:30px;border-radius:10px;font-size:12px;}
.asx-av.none{background:rgba(100,116,139,.35);box-shadow:none;}
.asx-team{display:flex;flex-wrap:wrap;gap:6px;}
.asx-tm{display:inline-flex;align-items:center;gap:7px;max-width:100%;padding:3px 9px 3px 3px;border-radius:12px;background:rgba(255,255,255,.7);border:1px solid var(--ix-line);
  font-size:13.5px;font-weight:700;color:var(--text-primary);text-decoration:none;min-width:0;}
html[data-bs-theme=dark] .asx-tm{background:rgba(255,255,255,.05);}
.asx-tm .asx-av{width:24px;height:24px;border-radius:8px;font-size:10.5px;box-shadow:none;}
.asx-tm span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.asx-role{flex:0 0 auto;font-style:normal;font-size:11px;font-weight:800;letter-spacing:.3px;text-transform:uppercase;padding:1px 6px;border-radius:6px;}
.r-lead{background:rgba(14,165,233,.14);color:#0369a1;} .r-teacher{background:rgba(14,165,233,.14);color:#0369a1;}
.r-assistant{background:rgba(100,116,139,.16);color:#475569;} .r-substitute{background:rgba(245,158,11,.16);color:#b45309;}
html[data-bs-theme=dark] .r-lead{color:#7dd3fc;} html[data-bs-theme=dark] .r-teacher{color:#7dd3fc;}
html[data-bs-theme=dark] .r-assistant{color:#cbd5e1;} html[data-bs-theme=dark] .r-substitute{color:#fcd34d;}
.asx-prog{display:flex;align-items:center;gap:10px;}
.asx-prog .asx-bar{height:8px;}
.asx-prog b{font-size:15.5px;font-weight:800;min-width:50px;text-align:right;font-variant-numeric:tabular-nums;}
.t-ok .asx-bar i{background:linear-gradient(90deg,#10b981,#34d399);} .t-ok b{color:#059669;}
.t-mid .asx-bar i{background:linear-gradient(90deg,#f59e0b,#fbbf24);} .t-mid b{color:#d97706;}
.t-low .asx-bar i{background:linear-gradient(90deg,#f43f5e,#fb7185);} .t-low b{color:#e11d48;}
.t-na b{color:var(--text-faint);}
html[data-bs-theme=dark] .t-ok b{color:#34d399;} html[data-bs-theme=dark] .t-low b{color:#fb7185;} html[data-bs-theme=dark] .t-mid b{color:#fbbf24;}
.asx-small{margin-top:5px;font-size:13px;color:var(--text-secondary);}
.asx-small strong{color:var(--text-primary);}
.asx-pill{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:4px 10px;font-size:13.5px;font-weight:800;white-space:nowrap;border:0;font-family:inherit;}
.p-ok{background:rgba(16,185,129,.13);color:#047857;} .p-na{background:var(--ix-soft);color:var(--text-secondary);}
.p-bad{background:rgba(244,63,94,.12);color:#be123c;cursor:pointer;}
.p-bad i{transition:transform .2s;}
html[data-bs-theme=dark] .p-ok{color:#6ee7b7;} html[data-bs-theme=dark] .p-bad{color:#fda4af;}
.asx-row.open .p-bad i{transform:rotate(180deg);}
.asx-rate{font-size:16px;font-weight:800;}
.asx-who{display:flex;flex-wrap:wrap;gap:5px;margin-top:6px;}
.asx-who span{font-size:12.5px;font-weight:700;border-radius:8px;padding:2px 8px;background:var(--ix-soft);color:var(--text-secondary);white-space:nowrap;}
.asx-who .self{background:rgba(16,185,129,.12);color:#047857;} .asx-who .other{background:rgba(14,165,233,.12);color:#0369a1;}
html[data-bs-theme=dark] .asx-who .self{color:#6ee7b7;} html[data-bs-theme=dark] .asx-who .other{color:#7dd3fc;}

/* expandable detail under a row */
.asx-more{grid-column:1 / -1;display:none;margin-top:4px;padding:14px 16px;border-radius:14px;background:rgba(255,255,255,.55);border:1px dashed var(--ix-line);}
html[data-bs-theme=dark] .asx-more{background:rgba(255,255,255,.03);}
.asx-row.open .asx-more{display:block;}
.asx-more h4{margin:0 0 8px;font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);}
.asx-month{display:grid;grid-template-columns:86px minmax(0,1fr);gap:8px;align-items:start;margin-bottom:8px;}
.asx-month > span{font-size:13.5px;font-weight:800;color:var(--ix-2);padding-top:5px;}
html[data-bs-theme=dark] .asx-month > span{color:#7dd3fc;}
.asx-dates{display:flex;flex-wrap:wrap;gap:6px;}
.asx-dates a{display:inline-flex;align-items:center;gap:5px;font-size:13.5px;font-weight:700;text-decoration:none;color:var(--text-primary);
  background:var(--ix-card);border:1px solid var(--ix-line);border-radius:10px;padding:4px 9px;white-space:nowrap;transition:all .15s;}
.asx-dates a:hover{background:var(--ix-grad);color:#fff;border-color:transparent;}
.asx-dates a i{font-size:13px;opacity:.7;}
.asx-dates a small{font-size:12.5px;font-weight:600;color:var(--text-secondary);}
.asx-dates a:hover small{color:rgba(255,255,255,.85);}
.asx-cls{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:8px;margin-bottom:12px;}
.asx-cl{display:flex;flex-direction:column;gap:6px;padding:10px 12px;border-radius:12px;background:var(--ix-card);border:1px solid var(--ix-line);text-decoration:none !important;color:var(--text-primary);min-width:0;}
.asx-cl-top{display:flex;align-items:flex-start;gap:8px;justify-content:space-between;}
.asx-cl-top span{font-size:14px;font-weight:800;line-height:1.25;min-width:0;}
.asx-empty{padding:40px 20px;text-align:center;color:var(--text-secondary);font-size:16px;}
.asx-empty i{display:block;font-size:34px;color:var(--ix-2);margin-bottom:6px;}
.asx-none{padding:26px;text-align:center;color:var(--text-secondary);font-size:15px;}
.asx-foot{margin-top:14px;border-radius:18px;padding:14px 18px;font-size:14px;color:var(--text-secondary);line-height:1.55;}
.asx-foot b{color:var(--text-primary);}
.asx-foot a{color:inherit;}

@media (max-width:1280px){
  .asx-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}
  .asx-strip{flex-direction:column;align-items:stretch;}
  .asx-strip-list{grid-template-columns:repeat(2,minmax(0,1fr));}
  .g-class{grid-template-columns:minmax(0,1.25fr) minmax(0,1.6fr) minmax(0,1.1fr) 132px 84px;}
}
@media (max-width:1024px){
  .asx-hero{grid-template-columns:auto minmax(0,1fr);}
  .asx-tools{grid-column:1 / -1;flex-direction:row;flex-wrap:wrap;}
  .asx-sem{flex:1;}
  /* rows → stacked cards from tablet down */
  .asx-head{display:none;}
  .asx-row{grid-template-columns:minmax(0,1fr) minmax(0,1fr) !important;gap:12px 16px;padding:14px;}
  .asx-row > .c1{grid-column:1 / -1;}
  .asx-row [data-l]::before{content:attr(data-l);display:block;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-faint);margin-bottom:4px;}
  .asx-num{text-align:left;}
}
@media (max-width:600px){
  .asx{padding:12px 10px 96px;}
  .asx-hero{padding:16px;border-radius:22px;gap:14px;grid-template-columns:auto minmax(0,1fr);}
  .asx-ring{width:92px;height:92px;} .asx-ring::before{inset:9px;} .asx-ring b{font-size:22px;} .asx-ring span{font-size:11px;}
  .asx-title{font-size:25px;} .asx-sub{font-size:14px;}
  .asx-status{font-size:13px;}
  .asx-tools{flex-direction:column;} .asx-sem select{max-width:none;}
  .asx-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
  .asx-kpis .asx-kpi:last-child{grid-column:1 / -1;}
  .asx-kpi{padding:12px;border-radius:16px;} .asx-kpi-v{font-size:24px;} .asx-kpi-hd{font-size:13px;}
  .asx-strip-list{grid-template-columns:minmax(0,1fr);}
  .asx-bar-row{flex-direction:column;align-items:stretch;}
  .asx-tabs{width:100%;} .asx-tabs button{flex:1;justify-content:center;padding:8px 6px;font-size:14px;gap:5px;}
  .asx-filter{flex-direction:column;align-items:stretch;} .asx-search{min-width:0;}
  .asx-panel{padding:0;background:none !important;border:0 !important;box-shadow:none !important;-webkit-backdrop-filter:none;backdrop-filter:none;}
  .asx-row{background:var(--ix-card);border:1px solid var(--ix-line);box-shadow:var(--ix-shadow);margin-top:10px;border-radius:18px;}
  .asx-row > [data-l].c2{grid-column:1 / -1;}
  .asx-month{grid-template-columns:minmax(0,1fr);gap:4px;}
  .asx-month > span{padding-top:0;}
}
@media (max-width:400px){ .asx-tabs button i{display:none;} }
</style>

<div class="asx m-keep">
 <div class="asx-in">

  <!-- ── hero ── -->
  <section class="asx-hero asx-glass">
    <div class="asx-ring" style="--p:<?= $pct ?>" role="img" aria-label="<?= $fmtPct($t['pct']) ?> of sessions marked">
      <div><b><?= $fmtPct($t['pct']) ?></b><span>MARKED</span></div>
    </div>
    <div style="min-width:0;">
      <a data-back href="<?= base_url('admin/school-attendance') ?>" class="asx-back"><i class="ri-arrow-left-line"></i> Attendance</a>
      <h1 class="asx-title">Attendance <em>Summary</em></h1>
      <p class="asx-sub"><b><?= number_format($t['marked']) ?> of <?= number_format($t['due']) ?></b> sessions held so far have attendance · <?= esc($semName) ?> · as of <?= date('D, M j, Y', strtotime($asOf)) ?></p>
      <?php if ($t['due'] > 0): ?>
        <span class="asx-status <?= $t['missing'] > 0 ? '' : 'ok' ?>">
          <i class="<?= $t['missing'] > 0 ? 'ri-alarm-warning-line' : 'ri-check-line' ?>"></i>
          <?= $t['missing'] > 0 ? number_format($t['missing']) . ' session' . ($t['missing'] === 1 ? '' : 's') . ' still need marking' : 'Every session so far is marked' ?>
        </span>
      <?php endif; ?>
    </div>
    <form method="GET" class="asx-tools">
      <input type="hidden" name="view" value="<?= esc($view, 'attr') ?>" id="asxViewField">
      <label class="asx-sem"><i class="ri-calendar-2-line"></i>
        <select name="semester_id" onchange="this.form.submit()" aria-label="Semester">
          <option value="all" <?= $selectedSemesterId === null ? 'selected' : '' ?>>All semesters</option>
          <?php foreach ($semesters as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) $selectedSemesterId ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <a class="asx-btn" href="<?= base_url('admin/school-attendance') ?>"><i class="ri-calendar-check-line"></i> Take attendance</a>
    </form>
  </section>

  <!-- ── KPIs ── -->
  <section class="asx-kpis">
    <div class="asx-kpi asx-glass">
      <div class="asx-kpi-hd"><span class="asx-kpi-ic k-ind"><i class="ri-checkbox-circle-line"></i></span>Sessions marked</div>
      <div class="asx-kpi-v"><?= number_format($t['marked']) ?> <small>/ <?= number_format($t['due']) ?></small></div>
      <div class="asx-kpi-ft"><span class="asx-bar"><i style="width:<?= $pct ?>%;background:var(--ix-grad);"></i></span><?= $fmtPct($t['pct']) ?></div>
    </div>
    <div class="asx-kpi asx-glass">
      <div class="asx-kpi-hd"><span class="asx-kpi-ic k-bad"><i class="ri-error-warning-line"></i></span>Not marked</div>
      <div class="asx-kpi-v"><?= number_format($t['missing']) ?></div>
      <div class="asx-kpi-ft"><?= $t['cancelled'] ? number_format($t['cancelled']) . ' cancelled not counted' : 'sessions with no attendance' ?></div>
    </div>
    <div class="asx-kpi asx-glass">
      <div class="asx-kpi-hd"><span class="asx-kpi-ic k-vio"><i class="ri-presentation-line"></i></span>Classes fully marked</div>
      <div class="asx-kpi-v"><?= $t['classes_full'] ?> <small>/ <?= $t['classes'] ?></small></div>
      <div class="asx-kpi-ft"><span class="asx-bar"><i style="width:<?= $t['classes'] ? round($t['classes_full'] / $t['classes'] * 100) : 0 ?>%;background:#0ea5e9;"></i></span>no gaps</div>
    </div>
    <div class="asx-kpi asx-glass">
      <div class="asx-kpi-hd"><span class="asx-kpi-ic k-sky"><i class="ri-team-line"></i></span>Teachers up to date</div>
      <div class="asx-kpi-v"><?= $t['teachers_full'] ?> <small>/ <?= $t['teachers'] ?></small></div>
      <div class="asx-kpi-ft">leads, co-teachers &amp; assistants</div>
    </div>
    <div class="asx-kpi asx-glass">
      <div class="asx-kpi-hd"><span class="asx-kpi-ic k-ok"><i class="ri-user-follow-line"></i></span>Attendance rate</div>
      <div class="asx-kpi-v"><?= $fmtPct($t['attendance_rate']) ?></div>
      <div class="asx-mix" title="<?= number_format($t['present']) ?> present · <?= number_format($t['late']) ?> late · <?= number_format($t['absent']) ?> absent · <?= number_format($t['excused']) ?> excused">
        <?php foreach (['present' => 'c-pr', 'late' => 'c-la', 'absent' => 'c-ab', 'excused' => 'c-ex'] as $k => $cls): if ($t[$k] > 0): ?>
          <i class="<?= $cls ?>" style="width:<?= round($t[$k] / $rateMix * 100, 2) ?>%"></i>
        <?php endif; endforeach; ?>
      </div>
      <div class="asx-kpi-ft asx-wrap"><?= number_format($t['present']) ?> present · <?= number_format($t['late']) ?> late · <?= number_format($t['absent']) ?> absent · <?= number_format($t['excused']) ?> excused</div>
    </div>
  </section>

  <?php if ($behind): ?>
  <!-- ── classes furthest behind ── -->
  <section class="asx-strip asx-glass">
    <div class="asx-strip-lbl"><i class="ri-alarm-warning-line"></i> Most behind</div>
    <div class="asx-strip-list">
      <?php foreach ($behind as $c): ?>
        <a class="asx-chipcard" href="<?= $markUrl($c['missing'][0], (int) $c['id']) ?>" title="Mark the latest unmarked session (<?= date('D, M j', strtotime($c['missing'][0])) ?>)">
          <b><?= count($c['missing']) ?></b><span><?= esc($c['name']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- ── toolbar ── -->
  <div class="asx-bar-row">
    <div class="asx-tabs asx-glass" role="tablist">
      <button type="button" role="tab" data-v="class" class="<?= $view === 'class' ? 'on' : '' ?>" aria-selected="<?= $view === 'class' ? 'true' : 'false' ?>"><i class="ri-presentation-line"></i> By class <em><?= count($classes) ?></em></button>
      <button type="button" role="tab" data-v="teacher" class="<?= $view === 'teacher' ? 'on' : '' ?>" aria-selected="<?= $view === 'teacher' ? 'true' : 'false' ?>"><i class="ri-team-line"></i> By teacher <em><?= count(array_filter($tchs, static fn ($x) => $x['id'] > 0)) ?></em></button>
      <button type="button" role="tab" data-v="marker" class="<?= $view === 'marker' ? 'on' : '' ?>" aria-selected="<?= $view === 'marker' ? 'true' : 'false' ?>"><i class="ri-edit-circle-line"></i> Marked by <em><?= count($mkrs) ?></em></button>
    </div>
    <div class="asx-filter">
      <label class="asx-search asx-glass"><i class="ri-search-line"></i><input type="search" id="asxSearch" placeholder="Search class or teacher" aria-label="Search class or teacher"></label>
      <label class="asx-switch asx-glass"><input type="checkbox" id="asxGaps"><s></s> Only not fully marked</label>
    </div>
  </div>

  <!-- ── By class ── -->
  <section class="asx-panel asx-glass" data-pane="class" <?= $view === 'class' ? '' : 'hidden' ?>>
    <?php if (! $classes): ?>
      <div class="asx-empty"><i class="ri-calendar-event-line"></i>No classes with sessions in this semester yet.</div>
    <?php else: ?>
      <div class="asx-head g-class"><span>Class</span><span>Teaching team</span><span>Marked</span><span>Not marked</span><span class="asx-num">Attendance</span></div>
      <?php foreach ($classes as $c): $miss = count($c['missing']); $team = $c['team'] ?? []; ?>
        <div class="asx-row g-class" data-q="<?= esc(strtolower($c['name'] . ' ' . implode(' ', array_column($team, 'name'))), 'attr') ?>" data-gap="<?= $miss > 0 ? 1 : 0 ?>">
          <div class="c1">
            <a class="asx-name" href="<?= base_url('admin/classes/view/' . $c['id']) ?>"><?= esc($c['name']) ?></a>
            <div class="asx-meta">
              <span><i class="ri-time-line"></i><?= esc($c['schedule'] ?: 'No schedule') ?></span>
              <span><i class="ri-user-3-line"></i><?= $c['enrolled'] ?> student<?= $c['enrolled'] === 1 ? '' : 's' ?></span>
              <?php if ($selectedSemesterId === null): ?><span><i class="ri-calendar-2-line"></i><?= esc($c['semester']) ?></span><?php endif; ?>
              <?php if ($c['cancelled']): ?><span><i class="ri-close-circle-line"></i><?= $c['cancelled'] ?> cancelled</span><?php endif; ?>
            </div>
          </div>
          <div class="c2" data-l="Teaching team">
            <div class="asx-team">
              <?php if (! $team): ?><span class="asx-small">No teacher assigned</span><?php endif; ?>
              <?php foreach ($team as $m): ?>
                <?php $isT = in_array($m['user_role'] ?? '', ['teacher', 'asst_teacher'], true); ?><<?= $isT ? 'a' : 'span' ?> class="asx-tm" <?= $isT ? 'href="' . base_url('admin/teachers/view/' . $m['id']) . '"' : '' ?> title="<?= esc($m['name'] . ' — ' . ($teamLbl[$m['role']] ?? $m['role']), 'attr') ?>">
                  <span class="asx-av" style="--h:<?= $hue((int) $m['id']) ?>"><?= esc($initials($m['name'])) ?></span>
                  <span><?= esc($m['name']) ?></span><em class="asx-role r-<?= esc($m['role'], 'attr') ?>"><?= esc($teamLbl[$m['role']] ?? $m['role']) ?></em>
                </<?= $isT ? 'a' : 'span' ?>>
              <?php endforeach; ?>
            </div>
          </div>
          <div data-l="Marked">
            <div class="asx-prog t-<?= $tone($c['pct']) ?>"><span class="asx-bar"><i style="width:<?= (float) ($c['pct'] ?? 0) ?>%"></i></span><b><?= $fmtPct($c['pct']) ?></b></div>
            <div class="asx-small"><strong><?= $c['marked'] ?> of <?= $c['due'] ?></strong> · last <?= $c['last_marked'] ? date('M j', strtotime($c['last_marked'])) . (! empty($c['last_marked_by']) ? ' by ' . esc($c['last_marked_by']) : '') : 'never' ?></div>
          </div>
          <div data-l="Not marked">
            <?php if ($c['due'] === 0): ?><span class="asx-pill p-na">No sessions yet</span>
            <?php elseif (! $miss): ?><span class="asx-pill p-ok"><i class="ri-check-line"></i> All marked</span>
            <?php else: ?><button type="button" class="asx-pill p-bad" data-more aria-expanded="false"><?= $miss ?> session<?= $miss === 1 ? '' : 's' ?> <i class="ri-arrow-down-s-line"></i></button><?php endif; ?>
          </div>
          <div class="asx-num" data-l="Attendance"><span class="asx-rate"><?= $fmtPct($c['attendance_rate']) ?></span></div>
          <?php if ($miss): ?>
          <div class="asx-more">
            <h4>Not marked yet — tap a date to mark it</h4>
            <?php foreach ($byMonth($c['missing']) as $mon => $ds): ?>
              <div class="asx-month"><span><?= esc($mon) ?></span><div class="asx-dates">
                <?php foreach ($ds as $d): ?><a href="<?= $markUrl($d, (int) $c['id']) ?>"><i class="ri-edit-line"></i><?= date('D j', strtotime($d)) ?></a><?php endforeach; ?>
              </div></div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <div class="asx-none" data-none hidden>No classes match.</div>
    <?php endif; ?>
  </section>

  <!-- ── By teacher (every team member: leads, co-teachers, assistants) ── -->
  <section class="asx-panel asx-glass" data-pane="teacher" <?= $view === 'teacher' ? '' : 'hidden' ?>>
    <?php if (! $tchs): ?>
      <div class="asx-empty"><i class="ri-team-line"></i>No teacher sessions in this semester yet.</div>
    <?php else: ?>
      <div class="asx-head g-teacher"><span>Teacher</span><span>Who marked their sessions</span><span>Marked</span><span>Not marked</span><span class="asx-num">Attendance</span></div>
      <?php foreach ($tchs as $tr): $miss = count($tr['missing']); $list = $tr['class_list'] ?? []; ?>
        <div class="asx-row g-teacher" data-q="<?= esc(strtolower($tr['name'] . ' ' . implode(' ', array_column($list, 'name'))), 'attr') ?>" data-gap="<?= $miss > 0 ? 1 : 0 ?>">
          <div class="c1">
            <div class="asx-person">
              <span class="asx-av <?= $tr['id'] > 0 ? '' : 'none' ?>" style="--h:<?= $hue((int) $tr['id']) ?>"><?= $tr['id'] > 0 ? esc($initials($tr['name'])) : '<i class="ri-user-unfollow-line"></i>' ?></span>
              <div style="min-width:0;">
                <?php if ($tr['id'] > 0 && in_array($tr['role'] ?? '', ['teacher', 'asst_teacher'], true)): ?><a class="asx-name" href="<?= base_url('admin/teachers/view/' . $tr['id']) ?>"><?= esc($tr['name']) ?></a><?php else: ?><span class="asx-name"><?= esc($tr['name']) ?></span><?php endif; ?>
                <div class="asx-meta">
                  <span><?= $tr['class_count'] ?> class<?= $tr['class_count'] === 1 ? '' : 'es' ?></span>
                  <?php foreach (['lead', 'teacher', 'substitute', 'assistant'] as $rk): if (! empty($tr['role_counts'][$rk])): ?>
                    <em class="asx-role r-<?= $rk ?>"><?= $teamLbl[$rk] ?> · <?= $tr['role_counts'][$rk] ?></em>
                  <?php endif; endforeach; ?>
                </div>
              </div>
            </div>
          </div>
          <div class="c2" data-l="Who marked">
            <?php if ($tr['marked'] > 0): ?>
              <div class="asx-who" style="margin-top:0;">
                <?php if ($tr['by_self']): ?><span class="self">Themselves · <?= $tr['by_self'] ?></span><?php endif; ?>
                <?php if ($tr['by_other']): ?><span class="other" title="<?= esc(implode(', ', $tr['others']), 'attr') ?>"><?= esc(count($tr['others']) === 1 ? $tr['others'][0] : count($tr['others']) . ' others') ?> · <?= $tr['by_other'] ?></span><?php endif; ?>
                <?php if ($tr['by_unknown']): ?><span>Not recorded · <?= $tr['by_unknown'] ?></span><?php endif; ?>
              </div>
            <?php else: ?><span class="asx-small">Nothing marked yet</span><?php endif; ?>
          </div>
          <div data-l="Marked">
            <div class="asx-prog t-<?= $tone($tr['pct']) ?>"><span class="asx-bar"><i style="width:<?= (float) ($tr['pct'] ?? 0) ?>%"></i></span><b><?= $fmtPct($tr['pct']) ?></b></div>
            <div class="asx-small"><strong><?= $tr['marked'] ?> of <?= $tr['due'] ?></strong> sessions</div>
          </div>
          <div data-l="Not marked">
            <?php if (! $miss): ?><button type="button" class="asx-pill p-ok" data-more aria-expanded="false" style="cursor:pointer;"><i class="ri-check-line"></i> All marked</button>
            <?php else: ?><button type="button" class="asx-pill p-bad" data-more aria-expanded="false"><?= $miss ?> session<?= $miss === 1 ? '' : 's' ?> <i class="ri-arrow-down-s-line"></i></button><?php endif; ?>
          </div>
          <div class="asx-num" data-l="Attendance"><span class="asx-rate"><?= $fmtPct($tr['attendance_rate']) ?></span></div>
          <div class="asx-more">
            <h4>Classes</h4>
            <div class="asx-cls">
              <?php foreach ($list as $cl): ?>
                <a class="asx-cl" href="<?= base_url('admin/classes/view/' . $cl['id']) ?>">
                  <div class="asx-cl-top"><span><?= esc($cl['name']) ?></span><em class="asx-role r-<?= esc($cl['role'], 'attr') ?>"><?= esc($teamLbl[$cl['role']] ?? $cl['role']) ?></em></div>
                  <div class="asx-prog t-<?= $tone($cl['pct']) ?>"><span class="asx-bar"><i style="width:<?= (float) ($cl['pct'] ?? 0) ?>%"></i></span><b style="font-size:14px;"><?= $cl['marked'] ?>/<?= $cl['due'] ?></b></div>
                </a>
              <?php endforeach; ?>
            </div>
            <?php if ($miss): ?>
              <h4>Not marked yet — tap a date to mark it</h4>
              <?php foreach ($byMonth($tr['missing']) as $mon => $ms): ?>
                <div class="asx-month"><span><?= esc($mon) ?></span><div class="asx-dates">
                  <?php foreach ($ms as $m): ?><a href="<?= $markUrl($m['date'], (int) $m['class_id']) ?>" title="<?= esc($m['class'], 'attr') ?>"><i class="ri-edit-line"></i><?= date('D j', strtotime($m['date'])) ?><?php if ($tr['class_count'] > 1): ?> <small><?= esc(mb_strimwidth($m['class'], 0, 30, '…')) ?></small><?php endif; ?></a><?php endforeach; ?>
                </div></div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <div class="asx-none" data-none hidden>No teachers match.</div>
    <?php endif; ?>
  </section>

  <!-- ── Marked by ── -->
  <section class="asx-panel asx-glass" data-pane="marker" <?= $view === 'marker' ? '' : 'hidden' ?>>
    <?php if (! $mkrs): ?>
      <div class="asx-empty"><i class="ri-edit-circle-line"></i>No attendance has been marked in this semester yet.</div>
    <?php else: ?>
      <div class="asx-head g-marker"><span>Marked by</span><span class="asx-num">Sessions</span><span>Their classes / others'</span><span class="asx-num">Classes</span><span>Last marked</span></div>
      <?php foreach ($mkrs as $m): ?>
        <div class="asx-row g-marker" data-q="<?= esc(strtolower($m['name']), 'attr') ?>" data-gap="1">
          <div class="c1">
            <div class="asx-person">
              <span class="asx-av <?= $m['id'] ? '' : 'none' ?>" style="--h:<?= $hue((int) $m['id']) ?>"><?= $m['id'] ? esc($initials($m['name'])) : '<i class="ri-question-line"></i>' ?></span>
              <div style="min-width:0;">
                <span class="asx-name"><?= esc($m['name']) ?></span>
                <div class="asx-meta"><?= $m['id'] ? esc($roleLbl[$m['role']] ?? ucfirst((string) $m['role'])) : 'Saved before “marked by” tracking began' ?></div>
              </div>
            </div>
          </div>
          <div class="asx-num" data-l="Sessions"><span class="asx-rate"><?= $m['sessions'] ?></span></div>
          <div class="c2" data-l="Their classes / others'">
            <?php if ($m['id']): ?>
              <div class="asx-who" style="margin-top:0;"><span class="self">On their team · <?= $m['own'] ?></span><span class="other">Covering others · <?= $m['covering'] ?></span></div>
            <?php else: ?><span class="asx-small">—</span><?php endif; ?>
          </div>
          <div class="asx-num" data-l="Classes"><?= $m['class_count'] ?></div>
          <div data-l="Last marked"><?= $m['last_at'] ? date('M j, g:i A', strtotime($m['last_at'])) : '<span class="asx-small">—</span>' ?></div>
        </div>
      <?php endforeach; ?>
      <div class="asx-none" data-none hidden>No one matches.</div>
    <?php endif; ?>
  </section>

  <div class="asx-foot asx-glass">
    <?php if (! empty($report['empty'])): ?>
      <div style="margin-bottom:6px;"><b>Not counted — no students enrolled:</b>
        <?php foreach ($report['empty'] as $i => $e): ?><?= $i ? ', ' : ' ' ?><a href="<?= base_url('admin/classes/view/' . $e['id']) ?>"><?= esc($e['name']) ?></a><?php endforeach; ?>.
      </div>
    <?php endif; ?>
    <?php if (($t['marked_unknown'] ?? 0) > 0): ?>
      <div style="margin-bottom:6px;"><?= number_format($t['marked_unknown']) ?> marked session<?= $t['marked_unknown'] === 1 ? ' was' : 's were' ?> saved before “marked by” tracking began, so who marked <?= $t['marked_unknown'] === 1 ? 'it' : 'them' ?> is not recorded.</div>
    <?php endif; ?>
    <b>Due</b> = scheduled sessions from the class start (or semester start) up to now; today counts once the class has started. Cancelled and missed sessions are left out, makeup sessions are added.
    <b>Teaching team</b> = the class lead plus its co-teachers and assistants — any of them can mark attendance, so each is responsible for the class's sessions (a substitute takes the lead's place for the session they cover). Teacher figures therefore overlap; class figures count each session once.
    <b>Marked</b> = at least one student has attendance for that session.
    <b>Attendance rate</b> = present and late count as attended, excused records are left out.
  </div>
 </div>
</div>

<script>
(function () {
  var tabs = document.querySelectorAll('.asx-tabs button'), field = document.getElementById('asxViewField');
  var q = document.getElementById('asxSearch'), gaps = document.getElementById('asxGaps');
  tabs.forEach(function (b) {
    b.addEventListener('click', function () {
      tabs.forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
      document.querySelectorAll('[data-pane]').forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== b.dataset.v; });
      if (field) field.value = b.dataset.v;
      var u = new URL(location.href); u.searchParams.set('view', b.dataset.v); history.replaceState(null, '', u);
    });
  });
  document.querySelectorAll('[data-more]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var row = btn.closest('.asx-row'), open = row.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });
  function filter() {
    var s = (q.value || '').trim().toLowerCase(), g = gaps.checked;
    document.querySelectorAll('[data-pane]').forEach(function (pane) {
      var shown = 0;
      pane.querySelectorAll('.asx-row').forEach(function (r) {
        r.hidden = (s && r.dataset.q.indexOf(s) === -1) || (g && r.dataset.gap !== '1');
        if (!r.hidden) shown++;
      });
      var none = pane.querySelector('[data-none]'); if (none) none.hidden = shown > 0;
    });
  }
  q.addEventListener('input', filter); gaps.addEventListener('change', filter);
})();
</script>
<?= $this->endSection() ?>
