<?php
/**
 * Page help — contents of the (?) slide-over on an individual screen.
 *
 * A screen with no article yet is the normal case early on, not an error: the
 * (?) button ships on every page before the content is written, so this renders
 * a useful empty state that still offers the full Help Center.
 */
?>
<?php if ($article === null): ?>
    <div class="help-empty">
        <i class="ri-book-open-line" aria-hidden="true"></i>
        <p><strong>No guide for this page yet</strong></p>
        <p class="help-empty-s">
            Documentation for this screen hasn't been published for your role.
        </p>
        <button type="button" class="ds-btn ds-btn-light ds-btn-sm" data-help-view="home">
            <i class="ri-book-2-line" aria-hidden="true"></i> Open Help Center
        </button>
    </div>
<?php else: ?>
    <div class="help-back">
        <button type="button" class="ds-btn ds-btn-light ds-btn-sm" data-help-view="home">
            <i class="ri-book-2-line" aria-hidden="true"></i> All guides
        </button>
    </div>
    <?= $this->include('help/_partials/article_body') ?>
<?php endif; ?>
