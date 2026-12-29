<?php
/**
 * Section 3 — Semester KPIs (V2.2.000). Compact layout with Icon + Number side-by-side on top.
 * V2.2.003 — each KPI links to the existing module page it summarises (read-only nav, no logic change).
 * V2.2.004 — Pending Fees carries the dashboard's selected term to the invoice list via the
 *            SHARED semester_id param (SemesterService::resolveSelectedId), so the destination
 *            is scoped to the same semester the KPI was computed for. 'all' = All Time.
 */
// Optional: absent (e.g. an older caller) = no semester param, i.e. previous behaviour.
$semParam = '&semester_id=' . (isset($selectedSemesterId) && $selectedSemesterId !== null ? (int) $selectedSemesterId : 'all');

// V5.9.000 — "Unpaid Fees" = InvoiceModel::getStats unpaid_count (pending +
// partial with a balance); the link opens ?status=unpaid = the same invoices.
// V3.6.000 — TRUE pending-invoice count for the selected term, supplied by the
// controller from InvoiceModel::getStats() (the same figure admin/invoices shows).
// $pendingFees is the LIMIT-6 "Top Pending Fees" list and must NOT be counted
// here; the fallback exists only so an older caller cannot fatal.
$pendingOpen = isset($pendingFeesCount) ? (int) $pendingFeesCount : count($pendingFees);
$short = static function ($n) {
    $n = (float) $n;
    return $n >= 1000000 ? '$' . round($n / 1000000, 1) . 'M' : ($n >= 1000 ? '$' . round($n / 1000) . 'K' : '$' . number_format($n, 0));
};
// V5.8.400 — the Attendance KPI shows how many sessions held so far have
// attendance marked (AttendanceComplianceService). The present rate only
// describes the marked sessions, so it lives on the summary page and card.
$am = $attendanceMarking ?? null;
if ($am && (int) $am['due'] > 0) {
    $attVal = rtrim(rtrim(number_format((float) $am['pct'], 1), '0'), '.') . '%';
    $attSub = number_format((int) $am['marked']) . ' of ' . number_format((int) $am['due']) . ' marked';
} else {
    $attVal = $attendancePct === null ? '—' : $attendancePct . '%';
    $attSub = 'present rate';
}
// V5.9.000 — Classes / Avg Class Size = ClassService active lifecycle; the link
// opens the Classes page's Active tab for the SAME semester (or all semesters).
$selSem     = isset($selectedSemesterId) && $selectedSemesterId !== null ? (int) $selectedSemesterId : 0;
$classScope = $selSem ? 'active this semester' : 'active, all semesters';
$classUrl   = 'admin/classes?status=active' . ($selSem ? '&semester_id=' . $selSem : '');
$kpis = [
    ['ic' => 'ri-user-heart-fill',          'tone' => 'purple', 'val' => number_format((int) $stats['total_students']), 'lbl' => 'Active Students', 'sub' => 'Overall active students', 'url' => 'admin/students?status=active'],
    ['ic' => 'ri-presentation-fill',        'tone' => 'blue',   'val' => number_format((int) $stats['total_classes']),  'lbl' => 'Active Classes', 'sub' => $classScope,               'url' => $classUrl],
    // V5.9.623 — the Classes page's Upcoming tab, same rule and same semester.
    ['ic' => 'ri-calendar-schedule-fill',   'tone' => 'sky',    'val' => number_format((int) ($stats['upcoming_classes'] ?? 0)), 'lbl' => 'Upcoming Classes', 'sub' => 'not started yet',     'url' => str_replace('status=active', 'status=upcoming', $classUrl)],
    ['ic' => 'ri-money-dollar-circle-fill', 'tone' => 'green',  'val' => $short($totalCollected),                       'lbl' => $selSem ? 'Paid' : 'Paid (excl. archived)', 'sub' => 'payments received', 'title' => $selSem ? null : 'Payments received, including those with no semester. Archived semesters are not included — the Payments page shows those too.', 'url' => 'admin/payments?' . ltrim($semParam, '&')],
    ['ic' => 'ri-alarm-warning-fill',       'tone' => 'red',    'val' => $short($stats['fees_outstanding']),            'lbl' => 'Outstanding',    'sub' => 'pending dues',            'url' => 'admin/invoices?status=outstanding' . $semParam],
    ['ic' => 'ri-calendar-check-fill',      'tone' => 'teal',   'val' => $attVal, 'lbl' => 'Attendance', 'sub' => $attSub, 'url' => 'admin/school-attendance/summary'],
    ['ic' => 'ri-bill-fill',                'tone' => 'amber',  'val' => number_format($pendingOpen),                   'lbl' => 'Unpaid Invoices', 'sub' => 'pending + partial',       'url' => 'admin/invoices?status=unpaid' . $semParam],
    ['ic' => 'ri-group-fill',               'tone' => 'pink',   'val' => $avgClassSize > 0 ? $avgClassSize : '—',       'lbl' => 'Average Class Size', 'sub' => 'per active class',        'url' => $classUrl],
];
?>
<div class="sd-kpi-grid">
  <?php foreach ($kpis as $k): ?>
    <a class="sd-kpi-card sd-kpi-<?= $k['tone'] ?>" href="<?= base_url($k['url']) ?>" title="<?= esc($k['title'] ?? 'View ' . $k['lbl'], 'attr') ?>">
      <div class="sd-kpi-row">
        <span class="sd-kpi-ic t-<?= $k['tone'] ?>"><i class="<?= $k['ic'] ?>"></i></span>
        <span class="sd-kpi-val"><?= esc($k['val']) ?></span>
      </div>
      <div class="sd-kpi-lbl"><?= esc($k['lbl']) ?></div>
      <div class="sd-kpi-sub"><?= esc($k['sub']) ?></div>
      <span class="sd-kpi-more" aria-hidden="true">See more <i class="ri-arrow-right-line"></i></span>
    </a>
  <?php endforeach; ?>
</div>
