<?php
/**
 * Collapsible FAQ accordion.
 *
 * Built on <details>/<summary> rather than JS-driven panels: it is keyboard
 * accessible and screen-reader friendly with no scripting, and still works if
 * help-center.js fails to load.
 *
 * Expects: $faqs
 */
$faqs = $faqs ?? [];
?>
<?php if ($faqs === []): ?>
    <div class="help-empty help-empty-sm">
        <i class="ri-question-line" aria-hidden="true"></i>
        <p>No FAQs available for your role yet.</p>
    </div>
<?php else: ?>
    <div class="help-faq" data-help-faq>
        <?php foreach ($faqs as $f): ?>
            <details class="help-faq-item"
                     data-faq-text="<?= esc(mb_strtolower($f['question'] . ' ' . strip_tags($f['answer']) . ' ' . ($f['tags'] ?? '')), 'attr') ?>">
                <summary class="help-faq-q">
                    <span><?= esc($f['question']) ?></span>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </summary>
                <div class="help-faq-a help-prose"><?= nl2br(esc($f['answer'])) ?></div>
            </details>
        <?php endforeach; ?>
    </div>
    <p class="help-faq-none" data-help-faq-none hidden>No FAQs match your search.</p>
<?php endif; ?>
