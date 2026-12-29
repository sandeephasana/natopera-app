<?php
/**
 * Section 4 — Today's Schedule (V2.2.000).
 */
$now = date('H:i:s');
?>
<?php if (empty($todayClasses)): ?>
  <div class="sd-empty-state">
    <div class="sd-empty-icon t-teal"><i class="ri-calendar-check-line"></i></div>
    <div class="sd-empty-title">No Classes Scheduled Today</div>
    <div class="sd-empty-sub">Enjoy your day! Upcoming classes will appear here.</div>
  </div>
<?php else: ?>
  <div class="sd-tl">
    <?php foreach ($todayClasses as $c):
      $start   = substr((string) $c['start_time'], 0, 5);
      $end     = !empty($c['end_time']) ? substr((string) $c['end_time'], 0, 5) : '';
      $pending = isset($unmarkedClassIds[(int) $c['id']]);
      $live    = $now >= (string) $c['start_time'] && (empty($c['end_time']) || $now <= (string) $c['end_time']);
      $done    = !empty($c['end_time']) && $now > (string) $c['end_time'];
    ?>
      <div class="sd-tl-row<?= $live ? ' is-live' : '' ?><?= $done ? ' is-done' : '' ?>">
        <div class="sd-tl-time">
          <span class="sd-tl-h"><?= esc($start) ?></span>
          <?php if ($end): ?><span class="sd-tl-e"><?= esc($end) ?></span><?php endif; ?>
        </div>
        <div class="sd-tl-dot"></div>
        <div class="sd-tl-body">
          <div class="sd-tl-name">
            <?= esc($c['name']) ?>
            <?php if ($live): ?><span class="sd-chip c-live">Now</span><?php endif; ?>
          </div>
          <div class="sd-tl-meta">
            <?php if (!empty($c['team'])): /* V5.9.603 — lead, teachers, assistants (substitute for today first) */ ?>
              <?php foreach ($c['team'] as $tm): ?>
                <span class="sd-tl-tm"><i class="<?= $tm['role'] === 'lead' || $tm['role'] === 'substitute' ? 'ri-user-star-line' : 'ri-user-line' ?>"></i> <?= esc($tm['name']) ?> <em class="sd-tl-role r-<?= esc($tm['role'], 'attr') ?>"><?= esc(['lead' => 'Lead', 'teacher' => 'Teacher', 'assistant' => 'Asst. Teacher', 'substitute' => 'Substitute'][$tm['role']] ?? ucfirst($tm['role'])) ?></em></span>
              <?php endforeach; ?>
            <?php elseif (!empty($c['teacher_name']) && trim($c['teacher_name']) !== ''): ?>
              <span><i class="ri-user-star-line"></i> <?= esc(trim($c['teacher_name'])) ?></span>
            <?php endif; ?>
            <?php if (!empty($c['location_name'])): ?>
              <span><i class="ri-map-pin-line"></i> <?= esc($c['location_name']) ?></span>
            <?php endif; ?>
            <span><i class="ri-group-line"></i> <?= (int) ($c['enrolled'] ?? 0) ?> students</span>
          </div>
        </div>
        <div class="sd-tl-act">
          <?php if ($pending): ?>
            <a class="sd-chip c-warn" href="<?= base_url('admin/school-attendance/class/' . (int) $c['id']) ?>">
              <i class="ri-error-warning-line"></i> Mark
            </a>
          <?php else: ?>
            <span class="sd-chip c-ok"><i class="ri-check-line"></i> Marked</span>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
