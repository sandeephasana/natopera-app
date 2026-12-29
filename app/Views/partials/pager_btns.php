<?php
/**
 * V5.7.005 — shared page-number buttons for hand-written list pagers
 * (audit log, certificates …). Renders <a>/<span> items for a
 * `.pager-btns` container; mobile behaviour comes from the global
 * .np-pg-* helpers in saas-nav.css (icon-only Prev/Next, no First/Last,
 * only the pages next to the current one).
 *
 * @var int      $page   current page (1-based)
 * @var int      $pages  total pages
 * @var callable $url    fn(int $p): string
 */
$page  = max(1, (int) $page);
$pages = max(1, (int) $pages);
$start = max(1, $page - 2);
$end   = min($pages, $page + 2);
$a = static fn (int $p, string $html, string $cls = '', string $lbl = '') =>
    '<a href="' . esc($url($p), 'attr') . '"' . ($cls ? ' class="' . $cls . '"' : '') . ($lbl ? ' aria-label="' . $lbl . '" title="' . $lbl . '"' : '') . '>' . $html . '</a>';
$off = static fn (string $html, string $cls = '') => '<span class="disabled' . ($cls ? ' ' . $cls : '') . '" aria-hidden="true">' . $html . '</span>';

$prevHtml = '<i class="ri-arrow-left-s-line"></i><span class="np-pg-txt">Prev</span>';
$nextHtml = '<span class="np-pg-txt">Next</span><i class="ri-arrow-right-s-line"></i>';

echo $page > 1 ? $a(1, '<i class="ri-skip-back-mini-line"></i>', 'np-pg-edge', 'First page') . $a($page - 1, $prevHtml, '', 'Previous page')
               : $off('<i class="ri-skip-back-mini-line"></i>', 'np-pg-edge') . $off($prevHtml);

if ($start > 1) {
    echo $a(1, '1', '', 'Page 1');
    if ($start > 2) echo $off('…', 'pg-dots');
}
if ($start === 2 && $page >= 4) echo $off('…', 'pg-dots np-pg-monly');

for ($i = $start; $i <= $end; $i++) {
    $far = abs($i - $page) > 1 && $i !== 1 && $i !== $pages ? 'np-pg-far' : '';
    echo $i === $page ? '<span class="cur" aria-current="page">' . $i . '</span>' : $a($i, (string) $i, $far, 'Page ' . $i);
}

if ($end === $pages - 1 && $page <= $pages - 3) echo $off('…', 'pg-dots np-pg-monly');
if ($end < $pages) {
    if ($end < $pages - 1) echo $off('…', 'pg-dots');
    echo $a($pages, (string) $pages, '', 'Page ' . $pages);
}

echo $page < $pages ? $a($page + 1, $nextHtml, '', 'Next page') . $a($pages, '<i class="ri-skip-forward-mini-line"></i>', 'np-pg-edge', 'Last page')
                    : $off($nextHtml) . $off('<i class="ri-skip-forward-mini-line"></i>', 'np-pg-edge');
