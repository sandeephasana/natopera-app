/**
 * NATOPERA Help Center (V1.1 Phase 3)
 *
 * Drives the help drawer, instant search, FAQ filtering and the first-login
 * tour. All content is fetched from /help/* as HTML fragments; this file does
 * no rendering of its own beyond the tour overlay.
 *
 * Event delegation throughout, because drawer contents are replaced wholesale
 * on every navigation — per-element listeners would be lost each time.
 */
(function () {
    'use strict';

    var BASE = (window.NATO_HELP && window.NATO_HELP.base) || '';

    var drawer, backdrop, body, lastFocus = null;

    function $(sel, root) { return (root || document).querySelector(sel); }

    function ready(fn) {
        if (document.readyState !== 'loading') { fn(); }
        else { document.addEventListener('DOMContentLoaded', fn); }
    }

    // ── Drawer open / close ──────────────────────────────────────────────

    function openDrawer() {
        if (!drawer) { return; }
        lastFocus = document.activeElement;
        drawer.classList.add('open');
        drawer.setAttribute('aria-hidden', 'false');
        backdrop.hidden = false;
        document.body.classList.add('help-open');
        // Focus the panel so screen readers announce it and Esc is captured.
        drawer.focus();
    }

    function closeDrawer() {
        if (!drawer) { return; }
        drawer.classList.remove('open');
        drawer.setAttribute('aria-hidden', 'true');
        backdrop.hidden = true;
        document.body.classList.remove('help-open');
        // Return focus to whatever opened it, per WAI-ARIA dialog guidance.
        if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
    }

    function skeleton() {
        body.innerHTML =
            '<div class="help-loading">' +
            '<span class="help-skel help-skel-t"></span>' +
            '<span class="help-skel"></span><span class="help-skel"></span>' +
            '<span class="help-skel help-skel-s"></span></div>';
    }

    /**
     * Load a fragment into the drawer body.
     * A failed fetch renders an inline message rather than throwing — the Help
     * Center is auxiliary UI and must never break the page hosting it.
     */
    function load(path) {
        skeleton();

        return fetch(BASE + path, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (res) {
                if (res.status === 401) {
                    body.innerHTML = '<div class="help-empty"><i class="ri-lock-line"></i>' +
                        '<p><strong>Please sign in</strong></p>' +
                        '<p class="help-empty-s">Your session may have expired.</p></div>';
                    return null;
                }
                return res.text();
            })
            .then(function (html) {
                if (html !== null && html !== undefined) {
                    body.innerHTML = html;
                    body.scrollTop = 0;
                }
            })
            .catch(function () {
                body.innerHTML = '<div class="help-empty"><i class="ri-wifi-off-line"></i>' +
                    '<p><strong>Couldn\'t load help</strong></p>' +
                    '<p class="help-empty-s">Check your connection and try again.</p></div>';
            });
    }

    function openHome()             { openDrawer(); load('/help').then(renderRecent); }
    function openArticle(slug)      { openDrawer(); load('/help/article/' + encodeURIComponent(slug)); }
    function openCategory(slug)     { openDrawer(); load('/help/category/' + encodeURIComponent(slug)); }
    function openFaq()              { openDrawer(); load('/help/faq'); }
    function openPage(key)          { openDrawer(); load('/help/page/' + encodeURIComponent(key)); }

    // ── Contextual (?) buttons ───────────────────────────────────────────

    /**
     * Derive a page key from the URL. Mirrors help_page_key() in
     * app/Helpers/help_helper.php — keep the two in step.
     *
     *   /admin/students         -> admin.students.index
     *   /admin/students/view/12 -> admin.students.view   (ids dropped, so all
     *                                                     records share one article)
     */
    function pageKeyFromUrl() {
        var path = window.location.pathname || '';
        // Strip the app's base path when it isn't at the domain root.
        try {
            var basePath = new URL(BASE, window.location.origin).pathname;
            if (basePath !== '/' && path.indexOf(basePath) === 0) { path = path.slice(basePath.length); }
        } catch (e) { /* BASE may be relative; fall through */ }

        var segs = path.split('/').filter(function (s) {
            return s !== '' && !/^\d+$/.test(s) && s.length < 40;
        });

        if (segs.length === 0) { return 'dashboard'; }

        segs = segs.slice(0, 3);
        // Mirror help_page_key(): drop a trailing "index" so /admin/students
        // and admin/students/index.php resolve to the same key.
        if (segs.length > 1 && segs[segs.length - 1] === 'index') { segs.pop(); }

        return segs
            .map(function (s) { return s.replace(/[^a-z0-9_-]/gi, '').toLowerCase(); })
            .join('.');
    }

    /**
     * Append a (?) button to the page heading.
     *
     * Skipped entirely when the view already declares [data-help-page] — an
     * explicit key from help_button() is always more accurate than one guessed
     * from the URL, e.g. where a single URL serves several tabbed screens.
     */
    function injectPageHelp() {
        if (document.querySelector('[data-help-page]')) { return; }

        // Finding the page heading (Help audit).
        //
        // The original list only matched .pg-title-style headings, so the
        // highest-traffic screens never received an icon: Students, Classes and
        // Products use a bare inline-styled <h2> nested three levels inside
        // .pg, and the Dashboard uses .hero2-title.
        //
        // Rather than chase ever-deeper child selectors, take the first heading
        // in document order and skip any that belong to a card, modal, table or
        // the help drawer itself — those are section titles, not page titles.
        var SKIP = '.ds-card, .np-modal, .stucard, table, #helpDrawer, .help-drawer, .loc-card';

        var heading = null;
        var candidates = document.querySelectorAll(
            '.pg-title, .page-title-box h4, .page-title-box h1, .page-title, '
            + '.hero2-title, .hero-title, .iw-title, '
            + '.pg h1, .pg h2, main h1, .content h1'
        );

        for (var i = 0; i < candidates.length; i++) {
            if (!candidates[i].closest(SKIP)) { heading = candidates[i]; break; }
        }
        if (!heading) { return; }

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'help-page-btn';
        btn.setAttribute('data-help-page', pageKeyFromUrl());
        btn.setAttribute('title', 'Help for this page');
        btn.setAttribute('aria-label', 'Help for this page');
        btn.innerHTML = '<i class="ri-question-line" aria-hidden="true"></i>';
        heading.appendChild(btn);
    }

    // ── Instant search ───────────────────────────────────────────────────

    var searchTimer = null;
    var searchSeq   = 0;

    /**
     * Recent searches, kept in localStorage.
     *
     * Client-side on purpose: a server-side history would mean a new table and
     * a write on every keystroke, and this phase may not touch the schema.
     * The trade-off is that history is per-browser, not per-account.
     */
    var RECENT_KEY = 'nato_help_recent';
    var RECENT_MAX = 6;

    function recentGet() {
        try { return JSON.parse(localStorage.getItem(RECENT_KEY) || '[]'); }
        catch (e) { return []; }   // private mode / corrupt value
    }

    function recentAdd(term) {
        term = (term || '').trim();
        if (term.length < 2) { return; }
        try {
            var list = recentGet().filter(function (t) { return t.toLowerCase() !== term.toLowerCase(); });
            list.unshift(term);
            localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, RECENT_MAX)));
        } catch (e) { /* storage unavailable — history is a nicety, not required */ }
    }

    function recentClear() {
        try { localStorage.removeItem(RECENT_KEY); } catch (e) {}
        renderRecent();
    }

    /** Render the recent-search chips into the home view, if present. */
    function renderRecent() {
        var host = $('[data-help-recent]');
        if (!host) { return; }

        var list = recentGet();
        if (list.length === 0) { host.hidden = true; host.innerHTML = ''; return; }

        host.hidden = false;
        host.innerHTML =
            '<h3 class="help-sec-h"><i class="ri-time-line"></i> Recent searches' +
            '<button type="button" class="help-recent-clear" data-help-recent-clear>Clear</button></h3>' +
            '<div class="help-chips">' +
            list.map(function (t) {
                var safe = t.replace(/[&<>"']/g, function (c) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
                });
                return '<button type="button" class="help-chip" data-help-recent-term="' + safe + '">' + safe + '</button>';
            }).join('') +
            '</div>';
    }

    function runSearch(term) {
        var results = $('#helpSearchResults');
        var home    = $('#helpHomeSections');
        var clear   = $('[data-help-search-clear]');

        if (!results) { return; }
        if (clear) { clear.hidden = term === ''; }

        if (term === '') {
            results.hidden = true;
            results.innerHTML = '';
            if (home) { home.hidden = false; }
            return;
        }

        if (home) { home.hidden = true; }
        results.hidden = false;

        // Guard against out-of-order responses: a slow early query must not
        // overwrite the results of a later, faster one.
        var seq = ++searchSeq;

        fetch(BASE + '/help/search?q=' + encodeURIComponent(term), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin'
        })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                if (seq === searchSeq) {
                    results.innerHTML = html;
                    recentAdd(term);          // only after a real query resolved
                }
            })
            .catch(function () {
                if (seq === searchSeq) {
                    results.innerHTML = '<div class="help-empty help-empty-sm"><p>Search unavailable.</p></div>';
                }
            });
    }

    // ── FAQ client-side filter ───────────────────────────────────────────

    function filterFaq(term) {
        var items = document.querySelectorAll('[data-help-faq] .help-faq-item');
        var none  = $('[data-help-faq-none]');
        var shown = 0;
        term = term.trim().toLowerCase();

        Array.prototype.forEach.call(items, function (el) {
            var hay = el.getAttribute('data-faq-text') || '';
            var hit = term === '' || hay.indexOf(term) !== -1;
            el.hidden = !hit;
            if (hit) { shown++; }
        });

        if (none) { none.hidden = shown !== 0; }
    }

    // ── Tours ────────────────────────────────────────────────────────────
    // The guided-tour engine (page tours + first-login onboarding) lives in
    // assets/js/tours.js (window.NatoTour). The old inline tour matched any <h1>,
    // never scrolled or repositioned, and treated Skip like Never-show-again.

    function maybeStartTour() { /* tours.js boots onboarding itself */ }

    function restartTour() {
        closeDrawer();
        if (window.NatoTour) { setTimeout(function () { window.NatoTour.restartOnboarding(); }, 300); }
    }

    // ── Wiring ───────────────────────────────────────────────────────────

    ready(function () {
        drawer   = $('#helpDrawer');
        backdrop = $('[data-help-backdrop]');
        body     = $('#helpDrawerBody');

        if (!drawer) { return; } // layout without the drawer partial

        // Delegated clicks — drawer contents are replaced on every navigation.
        document.addEventListener('click', function (e) {
            var t;

            if ((t = e.target.closest('[data-help-open]')))     { e.preventDefault(); openHome(); return; }
            if ((t = e.target.closest('[data-help-page]')))     { e.preventDefault(); openPage(t.getAttribute('data-help-page')); return; }
            if ((t = e.target.closest('[data-help-close]')))    { e.preventDefault(); closeDrawer(); return; }
            if ((t = e.target.closest('[data-help-backdrop]'))) { closeDrawer(); return; }
            if ((t = e.target.closest('[data-help-article]')))  { e.preventDefault(); openArticle(t.getAttribute('data-help-article')); return; }
            if ((t = e.target.closest('[data-help-category]'))) { e.preventDefault(); openCategory(t.getAttribute('data-help-category')); return; }
            if ((t = e.target.closest('[data-help-restart-tour]'))) { e.preventDefault(); restartTour(); return; }
            if ((t = e.target.closest('[data-help-view]'))) {
                e.preventDefault();
                var v = t.getAttribute('data-help-view');
                if (v === 'faq') { openFaq(); } else { openHome(); }
            }
        });

        // Debounced search + live FAQ filter.
        document.addEventListener('input', function (e) {
            if (e.target.matches('[data-help-search]')) {
                clearTimeout(searchTimer);
                var v = e.target.value.trim();
                searchTimer = setTimeout(function () { runSearch(v); }, 220);
            }
            if (e.target.matches('[data-help-faq-filter]')) {
                filterFaq(e.target.value);
            }
        });

        document.addEventListener('click', function (e) {
            var chip = e.target.closest('[data-help-recent-term]');
            if (chip) {
                var term = chip.getAttribute('data-help-recent-term');
                var box  = $('[data-help-search]');
                if (box) { box.value = term; }
                runSearch(term);
                return;
            }
            if (e.target.closest('[data-help-recent-clear]')) { recentClear(); return; }
            if (e.target.closest('[data-help-search-clear]')) {
                var input = $('[data-help-search]');
                if (input) { input.value = ''; input.focus(); }
                runSearch('');
            }
        });

        // Esc closes the drawer; keeps keyboard users from being trapped.
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && drawer.classList.contains('open')) { closeDrawer(); }
        });

        injectPageHelp();
        maybeStartTour();
    });
})();
