<?php
/**
 * Shared 404 fragment. Deliberately does not distinguish "does not exist" from
 * "not permitted" — saying which would confirm the existence of content the
 * viewer may not see.
 */
?>
<div class="help-empty">
    <i class="ri-compass-3-line" aria-hidden="true"></i>
    <p><strong><?= esc($message ?? 'Not available') ?></strong></p>
    <p class="help-empty-s">It may have been moved, or it isn't available for your role.</p>
    <button type="button" class="ds-btn ds-btn-light ds-btn-sm" data-help-view="home">
        <i class="ri-arrow-left-line" aria-hidden="true"></i> Back to help
    </button>
</div>
