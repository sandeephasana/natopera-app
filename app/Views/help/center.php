<?php
/**
 * Help Center home — the default drawer contents.
 * Fragment only: the drawer shell lives in partials/help_drawer.php.
 */
?>
<div class="help-home">

    <div class="help-welcome">
        <h2 class="help-welcome-t">How can we help?</h2>
        <p class="help-welcome-s">
            Guides and answers for <strong><?= esc($roleLabel) ?></strong>.
            <?= (int) $total ?> <?= (int) $total === 1 ? 'guide' : 'guides' ?> available to you.
        </p>
    </div>

    <div class="help-search">
        <i class="ri-search-line" aria-hidden="true"></i>
        <label class="visually-hidden" for="helpSearchInput">Search help</label>
        <input type="search" id="helpSearchInput" class="ds-input" autocomplete="off"
               placeholder="Search guides and FAQs&hellip;" data-help-search>
        <button type="button" class="help-search-clear" data-help-search-clear
                aria-label="Clear search" hidden><i class="ri-close-line"></i></button>
    </div>

    <!-- Search results replace the sections below without a page load. -->
    <div id="helpSearchResults" class="help-results" hidden aria-live="polite"></div>

    <!-- Recent searches: populated by help-center.js from localStorage. -->
    <section class="help-sec" data-help-recent hidden></section>

    <div id="helpHomeSections">

        <?php if ($popular !== []): ?>
            <section class="help-sec">
                <h3 class="help-sec-h"><i class="ri-fire-line" aria-hidden="true"></i> Popular guides</h3>
                <div class="help-list">
                    <?php foreach ($popular as $a): ?>
                        <a class="help-item" href="#" data-help-article="<?= esc($a['slug'], 'attr') ?>">
                            <i class="<?= $a['is_workflow'] ? 'ri-list-ordered' : 'ri-article-line' ?>" aria-hidden="true"></i>
                            <span class="help-item-t"><?= esc($a['title']) ?></span>
                            <span class="help-item-m"><?= (int) $a['reading_minutes'] ?> min</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($recent !== []): ?>
            <section class="help-sec">
                <h3 class="help-sec-h"><i class="ri-history-line" aria-hidden="true"></i> Recently updated</h3>
                <div class="help-list">
                    <?php foreach ($recent as $a): ?>
                        <a class="help-item" href="#" data-help-article="<?= esc($a['slug'], 'attr') ?>">
                            <i class="ri-refresh-line" aria-hidden="true"></i>
                            <span class="help-item-t"><?= esc($a['title']) ?></span>
                            <span class="help-item-m">
                                <?= ! empty($a['updated_at']) ? esc(date('M j', strtotime($a['updated_at']))) : '' ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($categories !== []): ?>
            <section class="help-sec">
                <h3 class="help-sec-h"><i class="ri-folder-3-line" aria-hidden="true"></i> Browse by category</h3>
                <div class="help-cats">
                    <?php foreach ($categories as $c): ?>
                        <a class="help-cat" href="#" data-help-category="<?= esc($c['slug'], 'attr') ?>">
                            <i class="<?= esc($c['icon'] ?: 'ri-book-2-line', 'attr') ?>" aria-hidden="true"></i>
                            <span class="help-cat-t"><?= esc($c['title']) ?></span>
                            <span class="ds-badge"><?= (int) ($c['article_count'] ?? 0) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="help-sec">
            <h3 class="help-sec-h"><i class="ri-flashlight-line" aria-hidden="true"></i> Quick actions</h3>
            <div class="help-quick">
                <button type="button" class="ds-btn ds-btn-light" data-help-restart-tour>
                    <i class="ri-guide-line" aria-hidden="true"></i> Restart tour
                </button>
                <button type="button" class="ds-btn ds-btn-light" data-help-view="faq">
                    <i class="ri-question-answer-line" aria-hidden="true"></i> All FAQs
                </button>
                <a class="ds-btn ds-btn-light" href="mailto:<?= esc(config('Registration')->supportEmail ?? 'support@natopera.com') ?>">
                    <i class="ri-customer-service-2-line" aria-hidden="true"></i> Contact support
                </a>
            </div>
        </section>

        <?php if ($faqs !== []): ?>
            <section class="help-sec">
                <h3 class="help-sec-h"><i class="ri-question-line" aria-hidden="true"></i> Frequently asked</h3>
                <?= $this->include('help/_partials/faq_list') ?>
            </section>
        <?php endif; ?>

        <?php if ($popular === [] && $categories === [] && $faqs === []): ?>
            <div class="help-empty">
                <i class="ri-book-open-line" aria-hidden="true"></i>
                <p><strong>No guides yet</strong></p>
                <p class="help-empty-s">Help content for your role hasn't been published yet. Check back soon.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
