<?php
/** Category listing: its articles, then its FAQs. */
?>
<div class="help-back">
    <button type="button" class="ds-btn ds-btn-light ds-btn-sm" data-help-view="home">
        <i class="ri-arrow-left-line" aria-hidden="true"></i> All guides
    </button>
</div>

<header class="help-cat-hd">
    <h2 class="help-article-title">
        <i class="<?= esc($category['icon'] ?: 'ri-book-2-line', 'attr') ?>" aria-hidden="true"></i>
        <?= esc($category['title']) ?>
    </h2>
    <?php if (!empty($category['description'])): ?>
        <p class="help-lead"><?= esc($category['description']) ?></p>
    <?php endif; ?>
</header>

<?php if ($articles === []): ?>
    <div class="help-empty">
        <i class="ri-book-open-line" aria-hidden="true"></i>
        <p><strong>Nothing here yet</strong></p>
        <p class="help-empty-s">No guides have been published in this category for your role.</p>
    </div>
<?php else: ?>
    <div class="help-list">
        <?php foreach ($articles as $a): ?>
            <a class="help-item" href="#" data-help-article="<?= esc($a['slug'], 'attr') ?>">
                <i class="<?= $a['is_workflow'] ? 'ri-list-ordered' : 'ri-article-line' ?>" aria-hidden="true"></i>
                <span class="help-item-t"><?= esc($a['title']) ?></span>
                <span class="help-item-m"><?= (int) $a['reading_minutes'] ?> min</span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($faqs !== []): ?>
    <section class="help-sec">
        <h3 class="help-sec-h"><i class="ri-question-line" aria-hidden="true"></i> FAQs in this category</h3>
        <?= $this->include('help/_partials/faq_list') ?>
    </section>
<?php endif; ?>
