<?php
/**
 * Instant-search results fragment.
 *
 * Renders both articles and FAQs from HelpService::search(), discriminated by
 * `result_type`. Ordering is preserved exactly as the service returned it —
 * ranking is the service's job, not the view's.
 */
?>
<?php if ($q === ''): ?>
    <div class="help-empty help-empty-sm">
        <i class="ri-search-line" aria-hidden="true"></i>
        <p>Type to search guides and FAQs.</p>
    </div>

<?php elseif ($tooShort): ?>
    <div class="help-empty help-empty-sm">
        <i class="ri-search-line" aria-hidden="true"></i>
        <p>Keep typing &mdash; enter at least 2 characters.</p>
    </div>

<?php elseif ($results === []): ?>
    <div class="help-empty">
        <i class="ri-search-eye-line" aria-hidden="true"></i>
        <p><strong>No results for &ldquo;<?= esc($q) ?>&rdquo;</strong></p>
        <p class="help-empty-s">Try a different word, or browse the categories instead.</p>
        <button type="button" class="ds-btn ds-btn-light ds-btn-sm" data-help-view="home">
            Browse all guides
        </button>
    </div>

<?php else: ?>
    <p class="help-results-count">
        <?= count($results) ?> result<?= count($results) === 1 ? '' : 's' ?> for &ldquo;<?= esc($q) ?>&rdquo;
    </p>

    <div class="help-list">
        <?php foreach ($results as $r): ?>
            <?php if (($r['result_type'] ?? '') === 'faq'): ?>
                <?php // FAQ hits expand in place rather than navigating away. ?>
                <details class="help-faq-item help-faq-hit">
                    <summary class="help-faq-q">
                        <span>
                            <span class="ds-badge ds-badge-info">FAQ</span>
                            <?= esc($r['question']) ?>
                        </span>
                        <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                    </summary>
                    <div class="help-faq-a help-prose"><?= nl2br(esc($r['answer'])) ?></div>
                </details>

            <?php else: ?>
                <a class="help-item help-item-rich" href="#" data-help-article="<?= esc($r['slug'], 'attr') ?>">
                    <div class="help-item-main">
                        <span class="help-item-t"><?= esc($r['title']) ?></span>
                        <?php
                        // Short preview from summary, falling back to the body.
                        $preview = trim((string) ($r['summary'] ?? ''));
                        if ($preview === '') {
                            $preview = trim(strip_tags((string) ($r['body'] ?? '')));
                        }
                        if ($preview !== ''):
                            ?>
                            <span class="help-item-p">
                                <?= esc(mb_strimwidth($preview, 0, 120, '…')) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="help-item-tags">
                        <?php if (! empty($r['category_title'])): ?>
                            <span class="ds-badge ds-badge-info"><?= esc($r['category_title']) ?></span>
                        <?php endif; ?>
                        <span class="ds-badge"><?= esc($roleLabel) ?></span>
                        <span class="help-item-m"><?= (int) ($r['reading_minutes'] ?? 1) ?> min</span>
                    </div>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
