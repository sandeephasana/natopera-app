<?php
/**
 * Role visibility checkboxes.
 * No boxes ticked = Universal (empty CSV), which HelpService treats as
 * "visible to everyone" — stated explicitly so it isn't mistaken for "hidden".
 * $current = CSV string
 */
$sel = array_filter(array_map('trim', explode(',', (string) ($current ?? ''))));
?>
<div class="doc-roles">
  <?php foreach (\App\Services\Help\HelpService::ROLES as $r): ?>
    <label class="doc-role">
      <input type="checkbox" name="roles[]" value="<?= esc($r, 'attr') ?>" <?= in_array($r, $sel, true) ? 'checked' : '' ?>>
      <span><?= esc(ucwords(str_replace('_', ' ', $r))) ?></span>
    </label>
  <?php endforeach; ?>
</div>
<p class="ds-help">Tick nothing to make this <strong>Universal</strong> — visible to every role.</p>
