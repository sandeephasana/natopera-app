<?php
/**
 * Import Wizard step indicator — E013.2 §1.
 * Host view sets $step (1-based). Design tokens only.
 */
$step  = $step ?? 1;
$names = ['Upload', 'Validate', 'Preview', 'Import', 'Summary'];
?>
<div class="iw-steps">
  <?php foreach ($names as $i => $name):
      $n = $i + 1;
      $state = $n < $step ? 'done' : ($n === $step ? 'on' : '');
  ?>
    <div class="iw-step <?= $state ?>">
      <span class="iw-step-n"><?= $state === 'done' ? '<i class="ri-check-line"></i>' : $n ?></span>
      <span class="iw-step-l"><?= esc($name) ?></span>
    </div>
    <?php if ($n < count($names)): ?><span class="iw-step-line <?= $n < $step ? 'done' : '' ?>"></span><?php endif; ?>
  <?php endforeach; ?>
</div>
