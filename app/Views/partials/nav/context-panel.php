<?php
/**
 * NATOPERA — contextual secondary panel (new navigation).
 * Renders every grouped section's links; JS shows only the "viewing" one.
 * Hidden entirely (via body.saas-panel-empty / .saas-collapsed) when the
 * active section has no contextual links or the user collapses the panel.
 */
$sections  = function_exists('saas_nav_sections') ? saas_nav_sections() : [];
$activeKey  = function_exists('saas_nav_active_key') ? saas_nav_active_key() : '';
?>
<aside class="saas-panel" id="saasPanel">
    <div class="saas-panel-body saas-scroll">
        <?php foreach ($sections as $sec): ?>
            <?php if (empty($sec['groups'])) { continue; } ?>
            <section class="panel-section<?= $sec['key'] === $activeKey ? ' is-shown' : '' ?>" data-section="<?= esc($sec['key'], 'attr') ?>">
                <div class="saas-panel-head">
                    <h2><?= esc($sec['label']) ?></h2>
                </div>
                <?php foreach ($sec['groups'] as $grp): ?>
                    <div class="panel-group">
                        <?php if (! empty($grp['label'])): ?>
                            <div class="panel-group-label"><?= esc($grp['label']) ?></div>
                        <?php endif; ?>
                        <?php foreach ($grp['links'] as $lnk):
                            $active = saas_nav_is_active($lnk['route']); ?>
                            <a class="panel-link<?= $active ? ' is-active' : '' ?>" href="<?= base_url($lnk['route']) ?>">
                                <i class="<?= esc($lnk['icon'] ?? 'ri-circle-line', 'attr') ?>"></i>
                                <span class="pl-text">
                                    <span class="pl-label d-block"><?= esc($lnk['label']) ?></span>
                                    <?php if (! empty($lnk['desc'])): ?>
                                        <span class="pl-desc d-block"><?= esc($lnk['desc']) ?></span>
                                    <?php endif; ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
</aside>
