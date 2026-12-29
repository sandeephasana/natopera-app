<?php
/**
 * Section 8 — People (V2.2.000). Birthdays + roster health counters.
 */
$ini = static function ($n) {
    $p = array_values(array_filter(preg_split('/\s+/', trim((string) $n))));
    return strtoupper(mb_substr($p[0] ?? '', 0, 1) . mb_substr(end($p) ?: '', 0, 1)) ?: '?';
};
?>
<div class="cc-people-stats">
  <a class="cc-mini-card t-purple" href="<?= base_url('admin/students?status=pending') ?>">
    <span class="cc-mini-num"><?= (int) $pendingStudents ?></span>
    <span class="cc-mini-label">Awaiting Approval</span>
  </a>
  <a class="cc-mini-card t-amber" href="<?= base_url('admin/students?status=inactive') ?>">
    <span class="cc-mini-num"><?= (int) $inactiveStudents ?></span>
    <span class="cc-mini-label">Inactive Students</span>
  </a>
  <a class="cc-mini-card t-green" href="<?= base_url('admin/students') ?>">
    <span class="cc-mini-num"><?= (int) $newThisMonth ?></span>
    <span class="cc-mini-label">New This Month</span>
  </a>
</div>

<div class="cc-section-subtitle"><i class="ri-cake-2-line"></i> BIRTHDAYS THIS MONTH</div>
<?php if (empty($bdays)): ?>
  <div class="cc-empty-state cc-empty-sm">
    <div class="cc-empty-icon t-pink"><i class="ri-cake-2-line"></i></div>
    <div class="cc-empty-title">No Birthdays This Month</div>
  </div>
<?php else: foreach ($bdays as $b): ?>
  <div class="cc-person-card">
    <div class="cc-person-avatar t-pink"><?= esc($ini($b['first_name'] . ' ' . $b['last_name'])) ?></div>
    <div class="cc-person-info">
      <div class="cc-person-name"><?= esc(trim($b['first_name'] . ' ' . $b['last_name'])) ?></div>
      <div class="cc-person-code"><?= esc($b['student_code'] ?? 'Student') ?></div>
      <?php $bMeta = student_meta($b['dob'] ?? null, $b['grade_level'] ?? null); ?>
      <?php if($bMeta !== ''): ?><div class="cc-person-code"><?= esc($bMeta) ?></div><?php endif; ?>
    </div>
    <div class="cc-person-bday"><i class="ri-cake-2-fill"></i> <?= date('M j', strtotime($b['dob'])) ?></div>
  </div>
<?php endforeach; endif; ?>
