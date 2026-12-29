<?php
/**
 * NATOPERA — mobile off-canvas drawer + command palette (new navigation).
 * The drawer is an accordion (one section open at a time, handled in JS).
 * The command palette is the desktop "global search" target (⌘K / Ctrl-K)
 * and is fed by the flattened, permission-filtered index emitted at the end.
 */
$sections    = function_exists('saas_nav_sections') ? saas_nav_sections() : [];
$activeKey   = function_exists('saas_nav_active_key') ? saas_nav_active_key() : '';
$quickCreate = function_exists('saas_quick_create') ? saas_quick_create() : [];

// Build the search index (pages + quick actions) for the command palette.
$cmdk = [];
foreach ($sections as $sec) {
    if (! empty($sec['route']) && empty($sec['groups'])) {
        $cmdk[] = ['t' => $sec['label'], 's' => 'Go to', 'u' => base_url($sec['route']), 'i' => $sec['icon']];
        continue;
    }
    foreach ($sec['groups'] ?? [] as $grp) {
        foreach ($grp['links'] as $lnk) {
            $cmdk[] = ['t' => $lnk['label'], 's' => $sec['label'], 'u' => base_url($lnk['route']), 'i' => $lnk['icon'] ?? $sec['icon']];
        }
    }
}
foreach ($quickCreate as $qc) {
    $cmdk[] = ['t' => 'New ' . $qc['label'], 's' => 'Create', 'u' => base_url($qc['route']), 'i' => $qc['icon']];
}
?>

<!-- ===== mobile drawer ===== -->
<div class="saas-scrim" id="saasScrim"></div>
<aside class="saas-drawer" id="saasDrawer" aria-label="Navigation">
    <div class="dr-head">
        <a class="dr-brand" href="<?= base_url() ?>">
            <span class="saas-brandmark"><img src="<?= base_url('assets/images/logo-sm.png?v=' . @filemtime(FCPATH . 'assets/images/logo-sm.png')) ?>" alt=""></span>
            NATOPERA
        </a>
        <button class="dr-close" id="saasDrawerClose" type="button" aria-label="Close menu"><i class="ri-close-line"></i></button>
    </div>
    <div class="dr-body saas-scroll">
        <?php foreach ($sections as $sec):
            $hasGroups = ! empty($sec['groups']);
            $isActive  = saas_nav_section_active($sec); ?>
            <?php if ($hasGroups): ?>
                <div class="dr-acc<?= ($sec['key'] === $activeKey || $isActive) ? ' open' : '' ?>" data-acc>
                    <button type="button" class="dr-acc-head<?= $isActive ? ' is-active' : '' ?>">
                        <i class="lead <?= esc($sec['icon'], 'attr') ?>"></i>
                        <span><?= esc($sec['label']) ?></span>
                        <i class="chev ri-arrow-down-s-line"></i>
                    </button>
                    <div class="dr-acc-body"><div>
                        <?php foreach ($sec['groups'] as $grp): ?>
                            <?php if (! empty($grp['label'])): ?><div class="dr-grp"><?= esc($grp['label']) ?></div><?php endif; ?>
                            <?php foreach ($grp['links'] as $lnk): ?>
                                <a class="dr-link<?= saas_nav_is_active($lnk['route']) ? ' is-active' : '' ?>" href="<?= base_url($lnk['route']) ?>">
                                    <i class="<?= esc($lnk['icon'] ?? 'ri-circle-line', 'attr') ?>"></i><?= esc($lnk['label']) ?>
                                </a>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div></div>
                </div>
            <?php else: ?>
                <a class="dr-acc-head<?= $isActive ? ' is-active' : '' ?>" href="<?= base_url($sec['route']) ?>">
                    <i class="lead <?= esc($sec['icon'], 'attr') ?>"></i>
                    <span><?= esc($sec['label']) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php // V5.7.020 — dark-mode switch; clicks the theme toggle in the top bar (app.js owns the theme). ?>
    <div class="dr-foot">
        <button type="button" class="dr-theme" onclick="document.getElementById('light-dark-mode') && document.getElementById('light-dark-mode').click();" aria-label="Toggle dark mode">
            <span class="dr-theme-ic"><i class="ri-moon-clear-line"></i></span>
            <span class="dr-theme-txt">Dark mode</span>
            <span class="md-switch" aria-hidden="true"><span></span></span>
        </button>
    </div>
</aside>

<!-- ===== command palette (global search) ===== -->
<div class="saas-cmdk" id="saasCmdk" role="dialog" aria-modal="true" aria-label="Search">
    <div class="saas-cmdk-box">
        <div class="saas-cmdk-input">
            <i class="ri-search-line"></i>
            <input type="text" id="saasCmdkInput" placeholder="Search pages and actions…" autocomplete="off" spellcheck="false">
            <span class="esc">ESC</span>
        </div>
        <div class="saas-cmdk-results" id="saasCmdkResults"></div>
        <div class="saas-cmdk-foot">
            <span><kbd>↑</kbd> <kbd>↓</kbd> to navigate</span>
            <span><kbd>↵</kbd> to open</span>
            <span><kbd>esc</kbd> to close</span>
        </div>
    </div>
</div>
<script type="application/json" id="saasCmdkData"><?= json_encode($cmdk, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
