<?php
/**
 * Shared article renderer — used by the article view, the page-help (?) panel
 * and anywhere else a guide is shown. Kept in one place so the two entry points
 * cannot drift apart.
 *
 * Expects: $article (decorated by HelpService), $steps, $related
 * All optional fields degrade to nothing rendered — the seed content is written
 * incrementally, so most articles will have gaps for a while.
 */
$steps   = $steps   ?? [];
$related = $related ?? [];

/** Screenshot with optional percentage-positioned highlight box. */
$renderShot = static function (?array $shot): void {
    if (! $shot) {
        return;
    } ?>
    <figure class="help-shot">
        <div class="help-shot-frame">
            <img src="<?= esc($shot['url']) ?>" alt="<?= esc($shot['alt'] ?? '') ?>" loading="lazy">
            <?php if (! empty($shot['highlight'])): $h = $shot['highlight']; ?>
                <span class="help-shot-hl" aria-hidden="true"
                      style="left:<?= esc($h['x'], 'attr') ?>%;top:<?= esc($h['y'], 'attr') ?>%;width:<?= esc($h['w'], 'attr') ?>%;height:<?= esc($h['h'], 'attr') ?>%"></span>
            <?php endif; ?>
        </div>
        <?php if (! empty($shot['description'])): ?>
            <figcaption class="help-shot-cap"><?= esc($shot['description']) ?></figcaption>
        <?php endif; ?>
    </figure>
<?php }; ?>

<div class="help-article">

    <header class="help-article-hd">
        <h2 class="help-article-title"><?= esc($article['title']) ?></h2>

        <div class="help-meta">
            <?php if (! empty($article['category_title'])): ?>
                <span class="ds-badge ds-badge-info"><?= esc($article['category_title']) ?></span>
            <?php endif; ?>

            <?php
            // Difficulty maps onto existing semantic badge variants rather than
            // introducing new colour rules.
            $diff = $article['difficulty'] ?? 'easy';
            $diffClass = ['easy' => 'ds-badge-active', 'medium' => 'ds-badge-pending', 'advanced' => 'ds-badge-overdue'][$diff] ?? 'ds-badge';
            ?>
            <span class="ds-badge <?= esc($diffClass, 'attr') ?>"><?= esc(ucfirst($diff)) ?></span>

            <span class="help-meta-item">
                <i class="ri-time-line" aria-hidden="true"></i>
                <?= (int) ($article['reading_minutes'] ?? 1) ?> min read
            </span>

            <?php if (! empty($article['updated_at'])): ?>
                <span class="help-meta-item">
                    <i class="ri-refresh-line" aria-hidden="true"></i>
                    Updated <?= esc(date('M j, Y', strtotime($article['updated_at']))) ?>
                </span>
            <?php endif; ?>

            <?php if (! empty($article['version'])): ?>
                <span class="help-meta-item">v<?= esc($article['version']) ?></span>
            <?php endif; ?>
        </div>

        <?php if (! empty($article['summary'])): ?>
            <p class="help-lead"><?= esc($article['summary']) ?></p>
        <?php endif; ?>
    </header>

    <?php
    // "Who can do this" is derived from the guide's own role tags, so it can
    // never disagree with who is actually allowed to read it.
    $roleNames = ['super_admin' => 'Super Admin', 'school_admin' => 'School Admin', 'affiliate_admin' => 'Affiliate Admin',
                  'staff' => 'Staff', 'teacher' => 'Teacher', 'parent' => 'Parent', 'student' => 'Student'];
    $who = array_values(array_filter(array_map(static fn ($r) => $roleNames[trim($r)] ?? null,
                                               explode(',', (string) ($article['roles'] ?? '')))));
    $prereq = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($article['prerequisites'] ?? '')))));
    ?>
    <?php if ($who !== [] || $prereq !== []): ?>
        <section class="help-sec help-before">
            <h3 class="help-sec-h">Before you start</h3>
            <?php if ($who !== []): ?>
                <p class="help-who"><i class="ri-shield-user-line" aria-hidden="true"></i> <strong>Who can do this:</strong> <?= esc(implode(', ', $who)) ?></p>
            <?php endif; ?>
            <?php if ($prereq !== []): ?>
                <ul class="help-prereq">
                    <?php foreach ($prereq as $p): ?><li><?= esc(preg_replace('/^[-*•\s]+/u', '', $p)) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if (! empty($article['video'])): $v = $article['video']; ?>
        <section class="help-sec">
            <h3 class="help-sec-h">Video tutorial</h3>
            <div class="help-video">
                <?php if ($v['type'] === 'iframe'): ?>
                    <iframe src="<?= esc($v['src'], 'attr') ?>" title="<?= esc($article['title'], 'attr') ?> — video tutorial" loading="lazy"
                            allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                <?php else: ?>
                    <video controls preload="metadata"><source src="<?= esc($v['src'], 'attr') ?>" type="<?= esc($v['mime'], 'attr') ?>"></video>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (! empty($article['body'])): ?>
        <section class="help-sec">
            <h3 class="help-sec-h"><?= ! empty($article['is_workflow']) ? 'Overview' : 'What this page does' ?></h3>
            <div class="help-prose"><?= nl2br(esc($article['body'])) ?></div>
        </section>
    <?php endif; ?>

    <?php if (! empty($article['when_to_use'])): ?>
        <section class="help-sec">
            <h3 class="help-sec-h">When to use it</h3>
            <div class="help-prose"><?= nl2br(esc($article['when_to_use'])) ?></div>
        </section>
    <?php endif; ?>

    <?php $renderShot($article['screenshot'] ?? null); ?>

    <?php if ($steps !== []): ?>
        <section class="help-sec">
            <h3 class="help-sec-h">Step by step</h3>
            <ol class="help-steps">
                <?php foreach ($steps as $s): ?>
                    <li class="help-step">
                        <div class="help-step-n" aria-hidden="true"><?= (int) $s['step_no'] ?></div>
                        <div class="help-step-body">
                            <h4 class="help-step-t"><?= esc($s['title']) ?></h4>
                            <?php if (! empty($s['body'])): ?>
                                <p class="help-prose"><?= nl2br(esc($s['body'])) ?></p>
                            <?php endif; ?>
                            <?php $renderShot($s['screenshot'] ?? null); ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    <?php endif; ?>

    <?php if (! empty($article['tips'])): ?>
        <section class="help-sec">
            <div class="help-callout help-callout-tip">
                <i class="ri-lightbulb-flash-line" aria-hidden="true"></i>
                <div>
                    <strong>Tips</strong>
                    <div class="help-prose"><?= nl2br(esc($article['tips'])) ?></div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (! empty($article['mistakes'])): ?>
        <section class="help-sec">
            <div class="help-callout help-callout-warn">
                <i class="ri-error-warning-line" aria-hidden="true"></i>
                <div>
                    <strong>Common problems and solutions</strong>
                    <div class="help-prose"><?= nl2br(esc($article['mistakes'])) ?></div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($related !== []): ?>
        <section class="help-sec">
            <h3 class="help-sec-h">Related guides</h3>
            <div class="help-list">
                <?php foreach ($related as $r): ?>
                    <a class="help-item" href="#" data-help-article="<?= esc($r['slug'], 'attr') ?>">
                        <i class="ri-article-line" aria-hidden="true"></i>
                        <span class="help-item-t"><?= esc($r['title']) ?></span>
                        <span class="help-item-m"><?= (int) ($r['reading_minutes'] ?? 1) ?> min</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php
    /**
     * Workflow navigation.
     *
     * Previous/next are taken from the related set, which HelpService already
     * ranked by relevance (same category scores highest). This phase may not
     * change HelpService, so there is no explicit sequence column to read — the
     * highest-ranked sibling is the best available "next step". Labelled
     * "Suggested next" rather than "Next" so it doesn't over-promise an order
     * the data doesn't actually encode.
     */
    $prev = $related[1] ?? null;
    $next = $related[0] ?? null;
    ?>
    <nav class="help-wf-nav" aria-label="Guide navigation">
        <?php if ($prev !== null): ?>
            <button type="button" class="help-wf-link" data-help-article="<?= esc($prev['slug'], 'attr') ?>">
                <i class="ri-arrow-left-line" aria-hidden="true"></i>
                <span>
                    <small>Previous</small>
                    <?= esc($prev['title']) ?>
                </span>
            </button>
        <?php endif; ?>

        <?php if ($next !== null): ?>
            <button type="button" class="help-wf-link help-wf-next" data-help-article="<?= esc($next['slug'], 'attr') ?>">
                <span>
                    <small>Suggested next</small>
                    <?= esc($next['title']) ?>
                </span>
                <i class="ri-arrow-right-line" aria-hidden="true"></i>
            </button>
        <?php endif; ?>
    </nav>

    <div class="help-wf-home">
        <button type="button" class="ds-btn ds-btn-light ds-btn-sm" data-help-view="home">
            <i class="ri-home-4-line" aria-hidden="true"></i> Return to Help Home
        </button>
    </div>
</div>
