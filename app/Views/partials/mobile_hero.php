<?php
/**
 * V5.7.018 — phone-only dashboard header (≤600px), shared by the teacher, student, parent,
 * rental-affiliate and super-admin dashboards. Hidden on desktop by assets/css/mobile-dash.css,
 * so each dashboard's own desktop header stays exactly as it was.
 *
 * Params (all optional except greeting):
 *   pill     ['icon' => 'ri-…', 'text' => 'School name']
 *   avatar   ['img' => url|null, 'initial' => 'S', 'href' => url|null]
 *   greeting 'Good afternoon, Alex'
 *   sub      'Here's how your classes look today.'
 *   stats    [['icon','tone','value','label','url'?, 'text'?], …]   tone: blue|green|red|amber|slate|sky; text => word value, smaller font
 *   banner   ['tone' => 'ok'|'warn', 'icon', 'title', 'text', 'url'?]
 *   actions  [['icon','label','url','primary'?, 'target'?], …]
 *   actionsLabel 'Quick actions'
 *
 * No <h1>/<h2> on purpose: help-center.js attaches the "Guide" button to the page's first
 * heading, and that must stay the desktop heading.
 */
$pill     = $pill     ?? null;
$avatar   = $avatar   ?? null;
$stats    = $stats    ?? [];
$banner   = $banner   ?? null;
$actions  = $actions  ?? [];
$hour     = (int) date('G');
?>
<section class="md-hero md-only" aria-label="Overview">
  <div class="md-hero-top">
    <?php if ($pill): ?>
      <span class="md-pill"><i class="<?= esc($pill['icon'] ?? 'ri-building-line', 'attr') ?>"></i><span><?= esc($pill['text'] ?? '') ?></span></span>
    <?php endif; ?>
    <?php if ($avatar): $tag = !empty($avatar['href']) ? 'a' : 'span'; ?>
      <<?= $tag ?> class="md-avatar"<?= $tag === 'a' ? ' href="' . esc($avatar['href'], 'attr') . '"' : '' ?> aria-label="Profile">
        <?php if (!empty($avatar['img'])): ?><img src="<?= esc($avatar['img'], 'attr') ?>" alt=""><?php else: ?><?= esc(mb_strtoupper(mb_substr((string) ($avatar['initial'] ?? '?'), 0, 1))) ?><?php endif; ?>
      </<?= $tag ?>>
    <?php endif; ?>
  </div>

  <div class="md-eyebrow"><?= date('l, M j') ?></div>
  <div class="md-greet" role="heading" aria-level="1"><?= esc($greeting ?? (($hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening')))) ?></div>
  <?php if (!empty($sub)): ?><div class="md-sub"><?= esc($sub) ?></div><?php endif; ?>

  <?php if ($stats): ?>
    <div class="md-stats" data-n="<?= count($stats) ?>">
      <?php foreach ($stats as $s): $tag = !empty($s['url']) ? 'a' : 'div'; ?>
        <<?= $tag ?> class="md-stat"<?= $tag === 'a' ? ' href="' . esc($s['url'], 'attr') . '"' : '' ?>>
          <span class="md-stat-ic md-t-<?= esc($s['tone'] ?? 'blue', 'attr') ?>"><i class="<?= esc($s['icon'], 'attr') ?>"></i></span>
          <?php if ($tag === 'a'): ?><i class="ri-arrow-right-up-line md-stat-go" aria-hidden="true"></i><?php endif; ?>
          <span class="md-stat-v<?= !empty($s['text']) ? ' is-text' : '' ?>"><?= esc((string) $s['value']) ?></span>
          <span class="md-stat-l"><?= esc($s['label']) ?></span>
        </<?= $tag ?>>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($banner): $btag = !empty($banner['url']) ? 'a' : 'div'; ?>
    <<?= $btag ?> class="md-banner<?= ($banner['tone'] ?? 'ok') === 'warn' ? ' is-warn' : '' ?>"<?= $btag === 'a' ? ' href="' . esc($banner['url'], 'attr') . '"' : '' ?>>
      <span class="md-banner-ic"><i class="<?= esc($banner['icon'] ?? 'ri-sparkling-2-fill', 'attr') ?>"></i></span>
      <span class="md-banner-txt"><strong><?= esc($banner['title']) ?></strong><?php if (!empty($banner['text'])): ?><span><?= esc($banner['text']) ?></span><?php endif; ?></span>
      <?php if ($btag === 'a'): ?><i class="ri-arrow-right-s-line md-banner-go" aria-hidden="true"></i><?php endif; ?>
    </<?= $btag ?>>
  <?php endif; ?>

  <?php if ($actions): ?>
    <div class="md-tiles-label"><i class="ri-flashlight-fill"></i> <?= esc($actionsLabel ?? 'Quick actions') ?></div>
    <div class="md-tiles" data-n="<?= count($actions) ?>">
      <?php foreach ($actions as $a): ?>
        <a class="md-tile<?= !empty($a['primary']) ? ' is-primary' : '' ?><?= !empty($a['disabled']) ? ' is-disabled' : '' ?>" href="<?= esc($a['url'], 'attr') ?>"<?= !empty($a['target']) ? ' target="' . esc($a['target'], 'attr') . '" rel="noopener"' : '' ?>>
          <i class="<?= esc($a['icon'], 'attr') ?>"></i><span><?= esc($a['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
