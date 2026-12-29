<?php
/** All FAQs for the role, with a client-side filter box. */
?>
<div class="help-back">
    <button type="button" class="ds-btn ds-btn-light ds-btn-sm" data-help-view="home">
        <i class="ri-arrow-left-line" aria-hidden="true"></i> All guides
    </button>
</div>

<h2 class="help-article-title">Frequently asked questions</h2>

<div class="help-search help-search-sm">
    <i class="ri-search-line" aria-hidden="true"></i>
    <label class="visually-hidden" for="helpFaqFilter">Search FAQs</label>
    <input type="search" id="helpFaqFilter" class="ds-input" autocomplete="off"
           placeholder="Search FAQs&hellip;" data-help-faq-filter>
</div>

<?= $this->include('help/_partials/faq_list') ?>
