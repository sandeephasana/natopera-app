<?php
/**
 * Help Center drawer shell — included once per layout.
 *
 * Renders only the empty container; contents arrive by AJAX from /help so the
 * Help Center adds no queries to a page where the user never opens it.
 *
 * Reuses the design system's .ds-drawer component. The backdrop is the one
 * genuinely new piece (ds-drawer ships without one) and lives in help.css.
 *
 * The trigger buttons live in each portal's topbar; they simply carry
 * data-help-open. Any element with that attribute opens the drawer, so adding
 * Help to a future portal needs no JavaScript change.
 */
?>
<div class="help-backdrop" data-help-backdrop hidden></div>

<aside class="ds-drawer help-drawer" id="helpDrawer"
       role="dialog" aria-modal="true" aria-labelledby="helpDrawerTitle"
       aria-hidden="true" tabindex="-1">

    <header class="ds-drawer-hd">
        <i class="ri-book-2-line help-drawer-icon" aria-hidden="true"></i>
        <h2 class="ds-drawer-title" id="helpDrawerTitle">Help Center</h2>
        <button type="button" class="ds-modal-close" data-help-close aria-label="Close help">
            <i class="ri-close-line" aria-hidden="true"></i>
        </button>
    </header>

    <div class="ds-drawer-body" id="helpDrawerBody">
        <!-- Skeleton shown while the first fetch is in flight. -->
        <div class="help-loading" data-help-loading>
            <span class="help-skel help-skel-t"></span>
            <span class="help-skel"></span>
            <span class="help-skel"></span>
            <span class="help-skel help-skel-s"></span>
        </div>
    </div>
</aside>

<script>
    // Base URL for help-center.js. Defined here rather than in the JS file so
    // the script stays a static, cacheable asset.
    window.NATO_HELP = { base: '<?= rtrim(base_url(), '/') ?>' };
</script>
