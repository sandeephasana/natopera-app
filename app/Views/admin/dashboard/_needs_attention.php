<?php
/**
 * Section 6 — Students needing attention (V2.2.000).
 */
$ini = static function ($n) {
    $p = array_values(array_filter(preg_split('/\s+/', trim((string) $n))));
    return strtoupper(mb_substr($p[0] ?? '', 0, 1) . mb_substr(end($p) ?: '', 0, 1)) ?: '?';
};
?>
<?php if (empty($atRiskStudents)): ?>
  <div class="cc-empty-state">
    <div class="cc-empty-icon t-green"><i class="ri-shield-check-fill"></i></div>
    <div class="cc-empty-title">All Students On Track!</div>
    <div class="cc-empty-sub">No students currently below the attendance threshold.</div>
  </div>
<?php else: ?>
  <div class="cc-list-wrap">
    <?php foreach ($atRiskStudents as $s): $rate = (float) ($s['rate'] ?? 0); ?>
      <div class="cc-student-row">
        <span class="cc-ava t-amber"><?= esc($ini($s['student_name'] ?? '')) ?></span>
        <div class="cc-list-body">
          <div class="cc-list-t"><?= esc($s['student_name'] ?: 'Student') ?></div>
          <div class="cc-list-d"><?= (int) ($s['present'] ?? 0) + (int) ($s['late'] ?? 0) ?>/<?= (int) ($s['total'] ?? 0) ?> classes attended</div>
        </div>
        <span class="cc-chip <?= $rate < 50 ? 'c-danger' : 'c-warn' ?>"><?= $rate ?>%</span>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
