<?php
/**
 * Section 10 — Smart Insights (V2.2.000).
 */
?>
<?php if (empty($insights)): ?>
  <div class="cc-empty-state">
    <div class="cc-empty-icon t-purple"><i class="ri-lightbulb-flash-line"></i></div>
    <div class="cc-empty-title">No Active Insights</div>
    <div class="cc-empty-sub">Everything looks steady across all operations right now.</div>
  </div>
<?php else: ?>
  <div class="cc-ins-list">
    <?php foreach ($insights as $i): ?>
      <div class="cc-ins-card t-<?= esc($i['tone']) ?>">
        <div class="cc-ins-icon"><i class="<?= esc($i['icon']) ?>"></i></div>
        <div class="cc-ins-text"><?= esc($i['text']) ?></div>
        <?php if (!empty($i['link'])): ?>
          <a class="cc-ins-action" href="<?= esc($i['link'], 'attr') ?>"><?= esc($i['link_label'] ?: 'View') ?> <i class="ri-arrow-right-line"></i></a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
