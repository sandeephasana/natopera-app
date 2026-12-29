/*
 * V5.9.622 — keep the scroll position when a page reloads itself with different
 * filters (status tabs, filter dropdowns, search, pagination on the SAME page).
 *
 * Without this, clicking e.g. Classes → "Upcoming" reloads the page and the
 * browser starts at the top, so the user loses their place in the filter bar.
 *
 * Only same-page filter navigations are remembered:
 *   - a click on a same-origin link whose path equals the current path
 *     (only the ?query differs), and
 *   - a GET form submitted to the current path (also via form.submit(), which
 *     the dropdown filters use and which does not fire a submit event).
 * Links to other pages, POST actions (save / delete — their success message is
 * at the top) and new tabs are untouched. The position is kept for 20 s in
 * sessionStorage and used once.
 */
(function () {
  'use strict';
  var KEY = 'natoKeepScroll', TTL = 20000;

  function scroller() { return document.scrollingElement || document.documentElement; }

  function remember() {
    try {
      sessionStorage.setItem(KEY, JSON.stringify({ p: location.pathname, y: scroller().scrollTop, t: Date.now() }));
    } catch (e) { /* storage off — fine */ }
  }

  function samePath(url) {
    try {
      var u = new URL(url, location.href);
      return u.origin === location.origin && u.pathname === location.pathname;
    } catch (e) { return false; }
  }

  // Same-page filter links (tabs, chips, pagination).
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.target === '_blank' || a.hasAttribute('download')) return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) return;
    var u; try { u = new URL(href, location.href); } catch (err) { return; }
    if (!samePath(u.href) || u.search === location.search && u.hash) return;
    remember();
  }, true);

  // Same-page GET filter forms.
  function isFilterForm(f) {
    return f && (f.getAttribute('method') || 'get').toLowerCase() === 'get' && samePath(f.getAttribute('action') || location.href);
  }
  document.addEventListener('submit', function (e) { if (isFilterForm(e.target)) remember(); }, true);
  var nativeSubmit = HTMLFormElement.prototype.submit;
  HTMLFormElement.prototype.submit = function () {
    if (isFilterForm(this)) remember();
    return nativeSubmit.apply(this, arguments);
  };

  // Restore once on the next load of the same page.
  var saved = null;
  try { saved = JSON.parse(sessionStorage.getItem(KEY) || 'null'); sessionStorage.removeItem(KEY); } catch (e) { saved = null; }
  if (!saved || saved.p !== location.pathname || Date.now() - saved.t > TTL || location.hash || !(saved.y > 0)) return;
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  // 'instant' — the app sets scroll-behavior: smooth, which would visibly glide down.
  function go() { try { window.scrollTo({ top: saved.y, left: 0, behavior: 'instant' }); } catch (e) { scroller().scrollTop = saved.y; } }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go); else go();
  window.addEventListener('load', function () { if (Math.abs(scroller().scrollTop - saved.y) > 2) go(); });
})();
