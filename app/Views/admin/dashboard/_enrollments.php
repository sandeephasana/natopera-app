<?php if (empty($enrollments)): ?>
  <div class="sd-empty-state">
    <div class="sd-empty-icon t-blue"><i class="ri-user-add-line"></i></div>
    <div class="sd-empty-title">No Recent Enrollments</div>
  </div>
<?php else: foreach ($enrollments as $e): ?>
  <div class="sd-list-item">
    <div class="sd-ava t-blue"><?= esc(strtoupper(mb_substr($e['student_name'] ?? 'S', 0, 2))) ?></div>
    <div class="sd-list-info">
      <div class="sd-list-title"><?= esc($e['student_name'] ?: 'Student') ?></div>
      <div class="sd-list-sub"><?= esc($e['class_name'] ?: 'Class') ?></div>
    </div>
    <div class="sd-list-right">
      <?php // V5.9.000 — the enrollment's real status + its enrolled_at date (was a fixed "Active" and a never-selected created_at).
        $est = (string) ($e['status'] ?? ''); ?>
      <span class="sd-chip <?= $est === 'active' ? 'c-ok' : '' ?>"><?= esc($est !== '' ? ucfirst($est) : '—') ?></span>
      <div class="sd-date"><?= !empty($e['enrolled_at']) ? date('M j', strtotime($e['enrolled_at'])) : '' ?></div>
    </div>
  </div>
<?php endforeach; endif; ?>
