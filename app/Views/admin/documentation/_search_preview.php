<?php
/**
 * Search-preview fragment for the editor: how content ranks for a term, with
 * the term highlighted. Read-only, and role-scoped so an author can see what a
 * given role would actually get back.
 */
$hl = static function (string $text, string $term): string {
    $safe = esc($text);
    if ($term === '') { return $safe; }
    return preg_replace('/(' . preg_quote(esc($term), '/') . ')/i', '<mark>$1</mark>', $safe);
};
?>
<?php if ($q === ''): ?>
  <p class="ds-help">Type a term to see how it ranks.</p>
<?php elseif ($results === []): ?>
  <p class="ds-help">No matches for &ldquo;<?= esc($q) ?>&rdquo; as <?= esc($role) ?>.</p>
<?php else: ?>
  <ol class="doc-searchprev">
    <?php foreach ($results as $i => $r): ?>
      <li>
        <span class="doc-rank"><?= $i + 1 ?></span>
        <?php if (($r['result_type'] ?? '') === 'faq'): ?>
          <span class="ds-badge ds-badge-info">FAQ</span> <?= $hl($r['question'], $q) ?>
        <?php else: ?>
          <?= $hl($r['title'], $q) ?>
          <span class="doc-dim"><?= esc($r['category_title'] ?? '') ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
<?php endif; ?>
