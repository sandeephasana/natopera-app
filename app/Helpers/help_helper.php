<?php

/**
 * Help Center integration helper (V1.1 Phase 4).
 *
 * Two ways a screen gets a contextual (?) button:
 *
 *   1. Explicit — call help_button('admin.students.index') in the view. Use
 *      this when the page key cannot be derived from the URL, or when one URL
 *      serves several logical screens (tabs on Student 360, for example).
 *
 *   2. Automatic — help-center.js appends a button to the page heading using a
 *      key derived from the URL. This covers every screen without touching 60+
 *      view files, which is the difference between integrating the Help Center
 *      and rewriting the application's headers.
 *
 * Explicit always wins: the auto-injector skips any page that already has a
 * [data-help-page] element.
 */

if (! function_exists('help_button')) {
    /**
     * Render a contextual help button.
     *
     * @param string $pageKey e.g. "admin.students.index"
     * @param string $label   Screen-reader label; the visible glyph is "?"
     */
    function help_button(string $pageKey, string $label = 'Help for this page'): string
    {
        $key = esc($pageKey, 'attr');
        $lbl = esc($label, 'attr');

        return '<button type="button" class="help-page-btn" data-help-page="' . $key . '"'
            . ' title="' . $lbl . '" aria-label="' . $lbl . '">'
            . '<i class="ri-question-line" aria-hidden="true"></i></button>';
    }
}

if (! function_exists('help_field')) {
    /**
     * Inline help beside a form field.
     *
     * Renders the same trigger at a smaller size so it can sit inside a
     * <label> without disturbing the baseline. Reuses the existing drawer —
     * there is no separate tooltip system to maintain.
     *
     * @param string $pageKey Article page_key to open, e.g. "field.admission_number"
     * @param string $label   Field name, used in the accessible label
     */
    function help_field(string $pageKey, string $label = ''): string
    {
        $key = esc($pageKey, 'attr');
        $lbl = esc($label !== '' ? 'Help with ' . $label : 'Field help', 'attr');

        return '<button type="button" class="help-page-btn help-field-btn" data-help-page="' . $key . '"'
            . ' title="' . $lbl . '" aria-label="' . $lbl . '">'
            . '<i class="ri-information-line" aria-hidden="true"></i></button>';
    }
}

if (! function_exists('help_page_key')) {
    /**
     * Derive a page key from a URI path, mirroring the JS implementation.
     *
     * /admin/students          -> admin.students.index
     * /admin/students/view/12  -> admin.students.view      (ids dropped)
     * /parent/fees             -> parent.fees.index
     *
     * Numeric segments are stripped so every record shares one article rather
     * than needing one per row.
     */
    function help_page_key(?string $path = null): string
    {
        $path = $path ?? service('uri')->getPath();
        $segs = array_values(array_filter(explode('/', trim((string) $path, '/'))));

        // Drop ids and hashes — they identify a record, not a screen.
        $segs = array_filter($segs, static fn ($s) => ! preg_match('/^\d+$/', $s) && strlen($s) < 40);
        $segs = array_values($segs);

        if ($segs === []) {
            return 'dashboard';
        }

        // Keep it to three levels: portal.section.screen
        $segs = array_slice($segs, 0, 3);

        // Drop a trailing "index" so the URL /admin/students and the view
        // admin/students/index.php resolve to the same key. Without this the
        // auto-injected button would query a key no content is authored under.
        if (count($segs) > 1 && end($segs) === 'index') {
            array_pop($segs);
        }

        return strtolower(implode('.', array_map(
            static fn ($s) => preg_replace('/[^a-z0-9_-]/i', '', $s),
            $segs
        )));
    }
}
