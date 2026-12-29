/* ==========================================================================
   NATOPERA — smart Back links (V5.7.001)

   Any element with [data-back] returns the user to the page they actually came
   from inside the app; its own href is only the FALLBACK (new tab, bookmark,
   first page of the session). Example:

     <a href="/admin/students" data-back><i class="ri-arrow-left-line"></i> Students</a>

   Why a per-tab trail instead of history.back():
   - history.back() does nothing on a page opened in a new tab / from a link in
     an email, and after "Save" (form POST → redirect) it lands back on the form.
   - The trail (sessionStorage, per tab) records each page as it loads. Back
     walks it, skipping the current page and any form page (create / edit /
     record …), so after saving you return to where you were before the form.
   - Going back via the trail truncates it, so Back never ping-pongs.
   The browser's own Back button keeps working: a page that matches the
   second-to-last trail entry is treated as "went back" and pops the trail.

   V5.7.010 — order of choice when Back is clicked:
     1. the in-app trail (above);
     2. else the browser history, but only when document.referrer is a page of
        this same site (not a form page) — new tab / direct open / external
        site never qualifies;
     3. else the fallback: the link's href, or data-back="url" on a <button>,
        or — when neither is given — the dashboard of the current portal
        (never "/"). The layouts pass data-base / data-role on the <script>.

     <button type="button" data-back="<?= base_url('admin/invoices') ?>">Back</button>
   ========================================================================== */
(function () {
  'use strict';

  var KEY = 'np_back_trail', MAX = 40;
  var SCRIPT = document.currentScript;
  var BASE = (SCRIPT && SCRIPT.getAttribute('data-base')) || (location.origin + '/');
  if (BASE.slice(-1) !== '/') BASE += '/';
  var ROLE = (SCRIPT && SCRIPT.getAttribute('data-role')) || '';
  var RENTAL = !!(SCRIPT && SCRIPT.getAttribute('data-rental') === '1');
  var FORMISH = /\/(create|edit|new|record|form|login|logout)(\/|$)/i;

  function here() { return location.pathname + location.search; }
  function pathOf(u) { var i = u.indexOf('?'); return i < 0 ? u : u.slice(0, i); }
  function read() { try { return JSON.parse(sessionStorage.getItem(KEY) || '[]') || []; } catch (e) { return []; } }
  function write(t) { try { sessionStorage.setItem(KEY, JSON.stringify(t.slice(-MAX))); } catch (e) {} }

  function sync() {
    var t = read(), cur = here();
    if (t.length && t[t.length - 1] === cur) return;            // reload
    if (t.length > 1 && t[t.length - 2] === cur) { t.pop(); write(t); return; } // browser Back
    t.push(cur); write(t);
  }

  /** Index in the trail of the page Back should go to, or -1. */
  function targetIndex() {
    var t = read(), curPath = location.pathname;
    for (var i = t.length - 2; i >= 0; i--) {
      var p = pathOf(t[i]);
      if (p === curPath || FORMISH.test(p)) continue;
      return i;
    }
    return -1;
  }

  function go(el) {
    var i = targetIndex();
    if (i < 0) return referrerBack();                           // no trail → same-site history, else fallback
    var t = read(), url = t[i];
    write(t.slice(0, i + 1));                                   // arriving page == last entry → no push
    location.href = url;
    return true;
  }

  /** Browser Back only when the previous page is this same site (and not a form). */
  function referrerBack() {
    var ref = document.referrer, u;
    if (!ref || window.history.length <= 1) return false;
    try { u = new URL(ref); } catch (e) { return false; }       // malformed referrer → fallback
    if (u.origin !== location.origin) return false;             // external site
    if (u.pathname === location.pathname || FORMISH.test(u.pathname)) return false;
    window.history.back();
    return true;
  }

  /** Dashboard of the portal this page belongs to (mirrors Auth::dashboardFor). */
  function portalHome() {
    var basePath = '/';
    try { basePath = new URL(BASE, location.href).pathname; } catch (e) {}
    var rel = location.pathname.indexOf(basePath) === 0 ? location.pathname.slice(basePath.length) : location.pathname.replace(/^\//, '');
    var seg = rel.split('/')[0];
    var own = { 'school': 1, 'affiliate': 1, 'rental-affiliate': 1, 'teacher': 1, 'student': 1, 'parent': 1 };
    if (own[seg]) return BASE + seg + '/dashboard';
    switch (ROLE) {                                             // shared admin/* pages → the user's own home
      case 'school_admin': case 'staff': return BASE + 'school/dashboard';
      case 'affiliate_admin': return BASE + (RENTAL ? 'rental-affiliate' : 'affiliate') + '/dashboard';
      case 'teacher': case 'asst_teacher': return BASE + 'teacher/dashboard';
      case 'student': return BASE + 'student/dashboard';
      case 'parent': return BASE + 'parent/dashboard';
    }
    return BASE + (seg === 'admin' ? 'admin/dashboard' : 'school/dashboard');
  }

  /** Usable fallback URL of a Back element (ignores javascript: hrefs). */
  function fallbackOf(el) {
    var v = el ? (el.tagName === 'A' ? el.getAttribute('href') : el.getAttribute('data-back')) : '';
    if (!v || /^\s*javascript:/i.test(v) || v === '#') return portalHome();
    return v;
  }

  sync();
  window.addEventListener('pageshow', function (e) { if (e.persisted) sync(); }); // bfcache restore

  document.addEventListener('click', function (e) {
    var el = e.target.closest ? e.target.closest('[data-back]') : null;
    if (!el) return;
    if (el.tagName === 'A' && (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button === 1)) {
      if (/^\s*javascript:/i.test(el.getAttribute('href') || '')) { e.preventDefault(); window.open(fallbackOf(el), '_blank'); }
      return;                                                   // new tab → fallback href
    }
    e.preventDefault();
    if (go(el)) return;
    location.href = fallbackOf(el);                             // href / data-back url / portal dashboard
  });

  // Label honesty: when Back will go somewhere other than the link's own target,
  // say "Back" instead of a specific page name ("Back to Invoices" from Student 360
  // would otherwise lie). Icon-only links just get a tooltip.
  function relabel() {
    var i = targetIndex(); if (i < 0) return;
    var dest = pathOf(read()[i]);
    Array.prototype.forEach.call(document.querySelectorAll('[data-back]'), function (el) {
      var href = el.tagName === 'A' ? (el.getAttribute('href') || '') : (el.getAttribute('data-back') || '');
      var hp = href.replace(/^https?:\/\/[^/]+/, '');
      if (pathOf(hp) === dest) return;                         // already points there
      el.setAttribute('title', 'Back to the previous page');
      if (el.hasAttribute('data-back-keep')) return;
      var nodes = Array.prototype.filter.call(el.childNodes, function (n) { return n.nodeType === 3 && n.textContent.trim(); });
      if (nodes.length) { nodes.forEach(function (n, k) { n.textContent = k === nodes.length - 1 ? ' Back' : ''; }); }
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', relabel); else relabel();

  window.npBack = function (fallbackUrl) { if (!go()) location.href = fallbackUrl || portalHome(); };
})();
