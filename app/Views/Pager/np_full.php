<?php

use CodeIgniter\Pager\PagerRenderer;

/**
 * V5.7.005 — NATOPERA pager (replaces CI's default_full for app lists).
 *
 * Desktop: « ‹ Prev  1 … 4 5 [6] 7 8 … 20  Next › »
 * Phones (≤640px, rules in saas-nav.css): ‹ 1 … 5 [6] 7 … 20 ›  — one row,
 * icon-only Prev/Next, First/Last hidden, only the pages next to the current
 * one. Markup keeps <ul class="pagination"><li><a|span> so each page's own
 * .pagination styling still applies.
 *
 * @var PagerRenderer $pager
 */
$pager->setSurroundCount(2);

$cur   = $pager->getCurrentPageNumber();
$last  = $pager->getPageCount();
$links = $pager->links();
if ($last <= 1 || empty($links)) {
    return;
}
$first = (int) $links[0]['title'];
$end   = (int) $links[count($links) - 1]['title'];
?>
<nav class="np-pager" aria-label="Page navigation">
  <ul class="pagination">
    <?php if ($cur > 1): ?>
      <li class="np-pg-edge"><a href="<?= $pager->getFirst() ?>" aria-label="First page" title="First page"><i class="ri-skip-back-mini-line"></i></a></li>
      <li><a href="<?= $pager->getPreviousPage() ?>" aria-label="Previous page"><i class="ri-arrow-left-s-line"></i><span class="np-pg-txt">Prev</span></a></li>
    <?php else: ?>
      <li class="np-pg-edge disabled"><span aria-hidden="true"><i class="ri-skip-back-mini-line"></i></span></li>
      <li class="disabled"><span aria-hidden="true"><i class="ri-arrow-left-s-line"></i><span class="np-pg-txt">Prev</span></span></li>
    <?php endif; ?>

    <?php if ($first > 1): ?>
      <li><a href="<?= $pager->getFirst() ?>" aria-label="Page 1">1</a></li>
      <?php if ($first > 2): ?><li class="np-pg-dots disabled"><span aria-hidden="true">…</span></li><?php endif; ?>
    <?php endif; ?>
    <?php if ($first === 2 && $cur >= 4): ?><li class="np-pg-dots np-pg-monly disabled"><span aria-hidden="true">…</span></li><?php endif; ?>

    <?php foreach ($links as $link):
        $n   = (int) $link['title'];
        $far = abs($n - $cur) > 1 && $n !== 1 && $n !== $last; ?>
      <li class="<?= $link['active'] ? 'active' : '' ?><?= $far ? ' np-pg-far' : '' ?>">
        <?php if ($link['active']): ?>
          <span aria-current="page"><?= $n ?></span>
        <?php else: ?>
          <a href="<?= $link['uri'] ?>" aria-label="Page <?= $n ?>"><?= $n ?></a>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>

    <?php if ($end === $last - 1 && $cur <= $last - 3): ?><li class="np-pg-dots np-pg-monly disabled"><span aria-hidden="true">…</span></li><?php endif; ?>
    <?php if ($end < $last): ?>
      <?php if ($end < $last - 1): ?><li class="np-pg-dots disabled"><span aria-hidden="true">…</span></li><?php endif; ?>
      <li><a href="<?= $pager->getLast() ?>" aria-label="Page <?= $last ?>"><?= $last ?></a></li>
    <?php endif; ?>

    <?php if ($cur < $last): ?>
      <li><a href="<?= $pager->getNextPage() ?>" aria-label="Next page"><span class="np-pg-txt">Next</span><i class="ri-arrow-right-s-line"></i></a></li>
      <li class="np-pg-edge"><a href="<?= $pager->getLast() ?>" aria-label="Last page" title="Last page"><i class="ri-skip-forward-mini-line"></i></a></li>
    <?php else: ?>
      <li class="disabled"><span aria-hidden="true"><span class="np-pg-txt">Next</span><i class="ri-arrow-right-s-line"></i></span></li>
      <li class="np-pg-edge disabled"><span aria-hidden="true"><i class="ri-skip-forward-mini-line"></i></span></li>
    <?php endif; ?>
  </ul>
</nav>
