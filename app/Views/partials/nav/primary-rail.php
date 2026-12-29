<?php
/**
 * NATOPERA — primary navigation rail (new navigation).
 * Slim icon column of top-level modules. Direct-link sections (Dashboard…)
 * navigate immediately; grouped sections swap the contextual panel via JS.
 */
$sections  = function_exists('saas_nav_sections') ? saas_nav_sections() : [];
$activeKey  = function_exists('saas_nav_active_key') ? saas_nav_active_key() : '';
?>
<aside class="saas-rail" id="saasRail" data-tour="sidebar">
    <div class="saas-rail-scroll saas-scroll">
        <?php foreach ($sections as $sec):
            $hasGroups = ! empty($sec['groups']);
            $isActive  = saas_nav_section_active($sec);
            $isViewing = ($sec['key'] === $activeKey);
            $cls       = 'rail-item' . ($isActive ? ' is-active' : '') . ($isViewing && $hasGroups ? ' is-viewing' : '');
        ?>
            <?php if ($hasGroups): ?>
                <button type="button" class="<?= $cls ?>" data-section="<?= esc($sec['key'], 'attr') ?>" data-tip="<?= esc($sec['label'], 'attr') ?>">
                    <i class="<?= esc($sec['icon'], 'attr') ?>"></i>
                    <span class="rail-label"><?= esc($sec['label']) ?></span>
                </button>
            <?php else: ?>
                <a class="<?= $cls ?>" href="<?= base_url($sec['route']) ?>" data-tip="<?= esc($sec['label'], 'attr') ?>">
                    <i class="<?= esc($sec['icon'], 'attr') ?>"></i>
                    <span class="rail-label"><?= esc($sec['label']) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</aside>
