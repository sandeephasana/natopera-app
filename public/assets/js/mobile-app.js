/* ==========================================================================
   NATOPERA — application-wide phone helpers (V5.8.000). Pairs with mobile-app.css.
   Does nothing unless (max-width: 600px) matches when the page loads, so the
   desktop DOM is never touched.

   1. Tables → cards: a data table that does not fit the screen gets
      class "m-cardify"; each cell gets data-label from its header, the first
      meaningful cell becomes the card title, the action cell becomes a footer,
      a bulk checkbox moves to the corner, and fields beyond the first five fold
      behind "More details". Sortable headers become a "Sort by" select that
      clicks the original header, so existing sort code keeps working.
      Opt out with class "m-keep" on the table or any ancestor.
   2. A wide table that should stay a grid (calendars, pivot-like reports,
      tables without a header row) gets a labelled sideways-scroll wrapper
      instead of pushing the whole page wide.
   3. Tables rendered later (AJAX, tabs, filters) are handled by a
      MutationObserver.
   ========================================================================== */
(function () {
  'use strict';
  var mq = window.matchMedia('(max-width: 600px)');
  if (!mq.matches) return;

  var SKIP = '.m-keep, [data-m-keep], .dataTables_wrapper, table.dataTable, .fc, .fullcalendar, .flatpickr-calendar, .datepicker, .ui-datepicker, .apexcharts-canvas, .help-drawer, .saas-cmdk, .m-hscroll';
  var MAX_VISIBLE = 5;

  function txt(el) { return (el.textContent || '').replace(/\s+/g, ' ').trim(); }

  function headerLabels(t) {
    var head = t.tHead; if (!head || !head.rows.length) return null;
    var row = head.rows[head.rows.length - 1], labels = [], cells = [];
    for (var i = 0; i < row.cells.length; i++) {
      var c = row.cells[i], span = c.colSpan || 1, l = txt(c) || (c.getAttribute('aria-label') || c.getAttribute('title') || '');
      for (var s = 0; s < span; s++) { labels.push(l); cells.push(c); }
    }
    return { labels: labels, cells: cells };
  }


  // true when every bit of visible text in el sits inside a link or button
  function onlyControls(el) {
    var ctl = el.querySelectorAll('a, button'); if (!ctl.length) return false;
    var t = txt(el); var c = [].map.call(ctl, txt).join(' ').replace(/\s+/g, ' ').trim();
    return t.replace(/\s+/g, '') === c.replace(/\s+/g, '');
  }

  function isCheckboxOnly(td) {
    var cb = td.querySelectorAll('input[type=checkbox]');
    return cb.length === 1 && txt(td) === '';
  }
  function isActionCell(td, label) {
    if (onlyControls(td) && td.querySelectorAll('a, button').length >= 1 && !td.querySelector('a:not([class])')) return true;
    if (/^(actions?|manage|options?|)$/i.test(label || '')) {
      if (td.querySelector('button, a.btn, .dropdown, form, [class*="btn"], [class*="act"], [onclick]')) return true;
    }
    var ctl = td.querySelectorAll('button, a.btn, .dropdown-toggle, form button, [class*="-btn"], [class*="act-"]');
    return ctl.length > 0 && txt(td).length <= 30 && td.querySelectorAll('a:not(.btn):not([class*="btn"])').length <= ctl.length;
  }

  function addSortBar(t, h) {
    var sortable = [];
    h.cells.forEach(function (c, i) {
      if (sortable.some(function (x) { return x.c === c; })) return;
      if (c.matches('[data-sort], [data-sort-key], .sortable, .sorting, .sorting_asc, .sorting_desc, [onclick]') || c.querySelector('a[href*="sort"], a[href*="order"], [data-sort]')) {
        sortable.push({ c: c, l: h.labels[i] });
      }
    });
    if (sortable.length < 2) return;
    var bar = document.createElement('label'); bar.className = 'm-sortbar';
    var sel = document.createElement('select'); sel.setAttribute('aria-label', 'Sort by');
    sel.innerHTML = '<option value="">Sort by…</option>' + sortable.map(function (s, i) { return '<option value="' + i + '">' + s.l.replace(/</g, '&lt;') + '</option>'; }).join('');
    sel.addEventListener('change', function () {
      var s = sortable[+sel.value]; if (!s) return;
      var a = s.c.querySelector('a[href]'); if (a) { a.click(); return; }
      s.c.click();
    });
    bar.innerHTML = '<i class="ri-sort-desc"></i>'; bar.appendChild(sel);
    (t.closest('.table-responsive, .dataTables_wrapper') || t).insertAdjacentElement('beforebegin', bar);
  }

  function cardify(t, h) {
    t.classList.add('m-cardify');
    var labels = h.labels;
    var bodies = t.tBodies;
    for (var b = 0; b < bodies.length; b++) {
      var rows = bodies[b].rows;
      for (var r = 0; r < rows.length; r++) {
        var tr = rows[r];
        if (tr.dataset.mDone) continue; tr.dataset.mDone = '1';
        if (tr.cells.length === 1 && (tr.cells[0].colSpan || 1) > 1) { tr.classList.add('m-span'); continue; }
        var col = 0, title = null, extras = 0, dataCells = [];
        for (var i = 0; i < tr.cells.length; i++) {
          var td = tr.cells[i], label = labels[col] || '';
          col += td.colSpan || 1;
          if (td.tagName === 'TH' && !title) { td.classList.add('m-title'); title = td; continue; }
          td.setAttribute('data-label', label);
          if (isCheckboxOnly(td)) { td.classList.add('m-check'); continue; }
          if (i === tr.cells.length - 1 && isActionCell(td, label)) { td.classList.add('m-actions'); continue; }
          if (!title && txt(td) !== '') { td.classList.add('m-title'); title = td; continue; }
          dataCells.push(td);
        }
        dataCells.forEach(function (td, k) {
          if (k >= MAX_VISIBLE - 1 && txt(td) !== '') { td.classList.add('m-extra'); extras++; }
        });
        stackLater.push.apply(stackLater, dataCells);
        if (extras) {
          var more = document.createElement('td'); more.className = 'm-more-row'; more.setAttribute('data-label', '');
          more.innerHTML = '<button type="button" class="m-more-btn">More details <i class="ri-arrow-down-s-line"></i></button>';
          var act = tr.querySelector(':scope > td.m-actions');
          tr.insertBefore(more, act || null);
        }
      }
    }
    // tfoot totals: label cells
    if (t.tFoot) for (var f = 0; f < t.tFoot.rows.length; f++) {
      var fr = t.tFoot.rows[f], c2 = 0;
      for (var j = 0; j < fr.cells.length; j++) { var fc = fr.cells[j]; if (!fc.hasAttribute('data-label')) fc.setAttribute('data-label', fc.colSpan > 1 ? '' : (labels[c2] || '')); c2 += fc.colSpan || 1; }
    }
    if (!t.dataset.mSort) { t.dataset.mSort = '1'; addSortBar(t, h); }
    requestAnimationFrame(measureStack);
  }

  // A value that wraps to more than ~2 lines beside its label reads better under it.
  var stackLater = [];
  function measureStack() {
    var cells = stackLater.splice(0);
    for (var i = 0; i < cells.length; i++) {
      var td = cells[i];
      if (td.classList.contains('m-extra') && !td.closest('tr.m-open')) { stackLater.push(td); continue; }
      if (td.offsetHeight > 58) td.classList.add('m-stack');
    }
  }
  document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.m-more-btn')) requestAnimationFrame(measureStack); });

  function hscroll(t) {
    if (t.parentElement && t.parentElement.classList.contains('m-hscroll')) return;
    var wrap = document.createElement('div'); wrap.className = 'm-hscroll';
    t.parentNode.insertBefore(wrap, t); wrap.appendChild(t);
    var hint = document.createElement('div'); hint.className = 'm-hscroll-hint';
    hint.innerHTML = '<i class="ri-arrow-left-right-line"></i> Swipe sideways to see all columns';
    wrap.insertAdjacentElement('beforebegin', hint);
  }

  function overflows(t) {
    var p = t.parentElement; if (!p) return false;
    var r = t.getBoundingClientRect();
    return t.scrollWidth > p.clientWidth + 4 || r.right > window.innerWidth + 2 || t.offsetWidth > p.clientWidth + 4;
  }

  function processTable(t) {
    if (t.dataset.mSeen === 'final') { if (t.classList.contains('m-cardify')) cardify(t, headerLabels(t)); return; }
    if (t.closest(SKIP) || t.matches(SKIP)) return;
    if (!t.offsetParent && getComputedStyle(t).position !== 'fixed') return;      // hidden (tab not shown yet) — retry later
    var h = headerLabels(t);
    if (h && t.tHead && getComputedStyle(t.tHead).display === 'none') { t.dataset.mSeen = 'final'; return; }   // page already styles it for phones
    if (!h || h.labels.filter(Boolean).length < 2) {                                // no header → genuine grid
      if (overflows(t)) { hscroll(t); } t.dataset.mSeen = 'final'; return;
    }
    // a page that turned rows into blocks but left the header row showing is half-done: finish it
    var r0 = t.tBodies[0] && t.tBodies[0].rows[0];
    var halfDone = r0 && getComputedStyle(r0).display !== 'table-row' && getComputedStyle(t.tHead).display !== 'none';
    var tall = h.labels.length >= 4 && ((r0 && r0.offsetHeight > 76) || (t.tHead && t.tHead.offsetHeight > 54));
    if (halfDone || overflows(t) || h.labels.length >= 6 || tall) { cardify(t, h); t.dataset.mSeen = 'final'; return; }
    t.dataset.mSeen = 'fits';
  }


  /* 4. Filter panels: a GET form with 3+ visible fields keeps its first search box
        (and its submit button) visible and folds the rest behind "Filters (n)". */
  function foldFilters() {
    var forms = document.querySelectorAll('.page-container form, .pmain form');
    for (var i = 0; i < forms.length; i++) {
      var f = forms[i];
      if (f.dataset.mFold) continue; f.dataset.mFold = '1';
      if ((f.getAttribute('method') || 'get').toLowerCase() !== 'get') continue;
      if (f.closest('.modal, .np-overlay, .modal-bg, .ds-drawer, .saas-topbar, .m-keep, [data-m-keep]')) continue;
      var fields = [].filter.call(f.querySelectorAll('input:not([type=hidden]):not([type=submit]):not([type=button]), select'), function (el) { return el.offsetParent !== null; });
      if (fields.length < 3) continue;
      var search = fields.find ? fields.find(function (el) { return el.tagName === 'INPUT' && /^(search|text)$/i.test(el.type || 'text'); }) : null;
      // the smallest blocks that hold each field are folded; the search block stays
      var blocks = [];
      fields.forEach(function (el) {
        if (el === search) return;
        var blk = el; while (blk.parentElement && blk.parentElement !== f && blk.parentElement.querySelectorAll('input:not([type=hidden]), select').length === 1) blk = blk.parentElement;
        if (search && blk.contains(search)) blk = el;
        if (blocks.indexOf(blk) < 0) blocks.push(blk);
      });
      if (blocks.length < 2) continue;
      var active = fields.filter(function (el) { return el !== search && el.value && !/^(all|any|)$/i.test(el.value) && (el.tagName === 'SELECT' ? el.selectedIndex > 0 : true); }).length;
      blocks.forEach(function (b) { b.classList.add('m-fold'); });
      f.classList.add('m-filtered');
      var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'm-filter-toggle'; btn.setAttribute('aria-expanded', 'false');
      btn.innerHTML = '<i class="ri-equalizer-line"></i> Filters' + (active ? ' <span class="m-filter-n">' + active + '</span>' : '') + ' <i class="ri-arrow-down-s-line chev"></i>';
      btn.addEventListener('click', function (form, b) { return function () { var o = form.classList.toggle('m-filters-open'); b.setAttribute('aria-expanded', o ? 'true' : 'false'); }; }(f, btn));
      f.insertBefore(btn, f.firstChild);
      if (active) { /* keep it closed but show the count; user taps to change */ }
    }
  }

  /* 5. Stat-tile grids that a page collapses to ONE column on phones (each tile a
        short label + number) become a compact 2-up grid; big numbers shrink a bit. */
  function kpiGrids() {
    var root = document.querySelector('.page-container, .pmain'); if (!root) return;
    var all = root.querySelectorAll('div, section, ul');
    for (var i = 0; i < all.length; i++) {
      var g = all[i];
      if (g.dataset.mKpi) continue;
      var cs = getComputedStyle(g);
      if (cs.display !== 'grid' || cs.gridTemplateColumns.trim().split(/\s+/).length !== 1) continue;
      var kids = [].filter.call(g.children, function (c) { return c.offsetParent !== null && c.tagName !== 'SCRIPT' && c.tagName !== 'STYLE'; });
      if (kids.length < 3 || kids.length > 12) { g.dataset.mKpi = 'no'; continue; }
      var ok = kids.every(function (c) {
        var t = txt(c);
        return t.length > 0 && t.length <= 70 && /\d|—|–/.test(t) && c.offsetHeight < 170 &&
               !c.querySelector('table, form, input, select, textarea, canvas, svg.apexcharts-svg, img[width], .btn + .btn');
      });
      g.dataset.mKpi = ok ? 'yes' : 'no';
      if (!ok) continue;
      g.classList.add('m-kpi2');
      kids.forEach(function (c) {
        [].forEach.call(c.querySelectorAll('*'), function (d) {
          var fs = parseFloat(getComputedStyle(d).fontSize);
          if (fs > 22 && d.children.length === 0) d.style.fontSize = '20px';
        });
      });
    }
  }

  /* 6. Long POST forms: the row holding the submit button floats at the bottom. */
  function stickyActions() {
    var forms = document.querySelectorAll('.page-container form, .pmain form');
    for (var i = 0; i < forms.length; i++) {
      var f = forms[i];
      if (f.dataset.mSticky) continue;
      if ((f.getAttribute('method') || 'get').toLowerCase() !== 'post') { f.dataset.mSticky = 'no'; continue; }
      if (f.closest('.modal, .np-overlay, .modal-bg, .ds-drawer, .m-keep, [data-m-keep], table')) { f.dataset.mSticky = 'no'; continue; }
      if (f.offsetHeight < window.innerHeight * 1.3) continue;                 // short form: retry later (sections may expand)
      f.dataset.mSticky = '1';
      var subs = f.querySelectorAll('button[type=submit], input[type=submit], button:not([type])');
      var sub = subs[subs.length - 1]; if (!sub || sub.offsetParent === null) continue;
      var row = sub.parentElement;
      // the button row = nearest ancestor (inside the form) that holds only buttons / links
      while (row && row !== f) {
        var onlyCtl = [].every.call(row.children, function (c) { return c.matches('a, button, input[type=submit], input[type=button], .btn, span:empty'); });
        if (onlyCtl && row.children.length <= 4) break;
        if (row.parentElement === f) { row = null; break; }
        row = row.parentElement;
      }
      if (row && row !== f && row.querySelector('button, input[type=submit]')) row.classList.add('m-sticky-actions');
    }
  }

  /* 7. Minimum readable text: EB Garamond has a small x-height, so any text a page
        sets below 12px (chips, badges, captions) is lifted to 12px on phones. */
  function minText() {
    // V5.9.609 — batched: read every font size first, then write. The old loop
    // read getComputedStyle right after a style write on the previous element,
    // forcing a full style recalc per element (~1.7 s on the Classes page).
    var root = document.querySelector('.page-container, .pmain'); if (!root) return;
    var els = root.querySelectorAll('span, small, div, td, th, label, a, b, strong, p, li, em, i:not([class*="ri-"]), button, dt, dd');
    var todo = [];
    for (var i = 0; i < els.length; i++) {
      var e = els[i];
      if (e.hasAttribute('data-m-fs')) continue;
      if (e.closest('svg, .apexcharts-canvas, .fc, .m-keep')) continue;
      var own = false;
      for (var n = e.firstChild; n; n = n.nextSibling) if (n.nodeType === 3 && n.textContent.trim()) { own = true; break; }
      if (own) todo.push(e);
    }
    var small = [];
    for (var j = 0; j < todo.length; j++) if (parseFloat(getComputedStyle(todo[j]).fontSize) < 11.9) small.push(todo[j]);   // reads only
    for (var k = 0; k < els.length; k++) els[k].setAttribute('data-m-fs', '1');                                               // writes only
    for (var m = 0; m < small.length; m++) small[m].style.setProperty('font-size', '12px', 'important');
  }

  /* 8. Div-built tables (.tbl-hd header + .tbl-row rows, used by the platform pages)
        get the same card treatment: labels from the header, title, actions footer. */
  function divTables() {
    // .tbl-hd, or any header-like row of 3+ short text-only labels followed by rows with the same number of cells
    var hds = [].slice.call(document.querySelectorAll('.page-container .tbl-hd:not(.m-dhd)'));
    [].forEach.call(document.querySelectorAll('.page-container [class*="hd"], .page-container [class*="head"]'), function (h) {
      if (h.classList.contains('tbl-hd') || h.classList.contains('m-dhd') || h.closest('table, .m-phead, .modal, .ds-drawer, .cal, .fc, [class*="calendar"], .m-keep')) return;
      if (/^(sun|mon|tue|wed|thu|fri|sat)/i.test(txt(h.children[0] || h)) && h.children.length === 7) return;   // a calendar's weekday row
      var k = h.children; if (k.length < 3 || k.length > 10) return;
      var ok = [].every.call(k, function (c) { var t = txt(c); return t.length <= 22 && !c.querySelector('a, button, input, select, img'); }) && [].filter.call(k, function (c) { return txt(c).length > 0; }).length >= 3;
      var sib = h.nextElementSibling;
      if (ok && sib && sib.children.length === k.length) hds.push(h);
    });
    for (var i = 0; i < hds.length; i++) {
      var hd = hds[i], labels = [].map.call(hd.children, txt);
      if (hd.dataset.mDiv) continue; hd.dataset.mDiv = '1';
      if (labels.length < 3 || getComputedStyle(hd).display === 'none' || hd.offsetParent === null) continue;   // page already handles phones
      hd.classList.add('m-dhd');
      var rows = hd.classList.contains('tbl-hd') ? hd.parentElement.querySelectorAll(':scope > .tbl-row, :scope > a.tbl-row, :scope > * > .tbl-row')
        : [].filter.call(hd.parentElement.children, function (r) { return r !== hd && r.children.length === hd.children.length && !r.matches('[class*="foot"], [class*="pager"], [class*="pagination"]'); });
      [].forEach.call(rows, function (row) {
        if (row.classList.contains('m-drow')) return;
        row.classList.add('m-drow');
        var kids = row.children, title = null;
        for (var k = 0; k < kids.length; k++) {
          var c = kids[k]; c.setAttribute('data-label', labels[k] || '');
          if (k === kids.length - 1 && c.querySelector('a, button') && (txt(c).length <= 30 || onlyControls(c))) { c.classList.add('m-actions'); continue; }
          if (!title && txt(c)) { c.classList.add('m-title'); title = c; }
        }
      });
    }
  }

  /* ======================================================================
     9. NATOPERA mobile design system — recognise each page's structure
        (whatever its class names) and tag it, so mobile-app.css can give
        every page the same phone design:
          m-page    page root            m-phead   page header block
          m-ptitle  page title           m-psub    subtitle
          m-pacts   header action group  m-pbtn / m-pbtn-pri  header buttons
          m-back    back link            m-guide   Guide button
          m-sec     section card         m-sechd   section header
          m-kvlist / m-kv  label → value rows (detail pages)
          m-tabs    tab strip (+ m-tabselect when it does not fit)
          m-empty   empty state          m-field   form field
     Dashboards (.mdash, #sdRoot) and the inbox (.cm-wrap) keep their own design.
     ====================================================================== */
  function isBtnLike(el) {
    if (!el || el.nodeType !== 1) return false;
    if (el.matches('.btn, .ds-btn, button, [role=button], input[type=submit], input[type=button]')) return true;
    if (el.tagName === 'A') {
      var cs = getComputedStyle(el), bg = cs.backgroundColor, bw = parseFloat(cs.borderTopWidth);
      return (bg && bg !== 'rgba(0, 0, 0, 0)' && bg !== 'transparent') || bw > 0 || /btn|button|action|pill|chip/i.test(el.className);
    }
    return false;
  }
  function lum(rgb) { var m = (rgb || '').match(/\d+(\.\d+)?/g); if (!m) return 1; return (0.2126 * m[0] + 0.7152 * m[1] + 0.0722 * m[2]) / 255; }
  function hasBg(cs) { var b = cs.backgroundColor; return b && b !== 'rgba(0, 0, 0, 0)' && b !== 'transparent' || cs.backgroundImage !== 'none'; }

  function pageRoot() {
    var pc = document.querySelector('.page-container') || document.querySelector('.pmain');
    if (!pc) return null;
    var kids = [].filter.call(pc.children, function (c) { return !/^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test(c.tagName) && c.offsetParent !== null; });
    var r = kids.length === 1 ? kids[0] : pc;
    // a single wrapper div around the whole page → go one level deeper
    while (r.children.length === 1 && r.firstElementChild.offsetHeight > r.offsetHeight * 0.9 && !/^(FORM|TABLE)$/.test(r.firstElementChild.tagName)) r = r.firstElementChild;
    return r;
  }

  function tagHeader(root) {
    if (root.querySelector('.m-phead')) return;
    var cands = root.querySelectorAll('h1, .pg-title, .ds-page-title, .page-title, .header-title, h2');
    var title = null;
    for (var i = 0; i < cands.length; i++) {
      var c = cands[i], r = c.getBoundingClientRect();
      if (c.offsetParent === null || c.closest('.m-sec, table, .modal, .ds-drawer, .np-overlay, .modal-bg, [class*="card"], [class*="kpi"]')) continue;
      if (r.top + window.scrollY > 520) break;
      var box = c.parentElement, inCard = false;
      while (box && box !== root) { var bcs = getComputedStyle(box); if (hasBg(bcs) && parseFloat(bcs.borderTopLeftRadius) >= 8 && box.offsetHeight > 300) { inCard = true; break; } box = box.parentElement; }
      if (inCard) continue;
      title = c; break;
    }
    if (!title) return;
    var heavy = 'table, form input:not([type=hidden]):not([type=search]), .ds-kpi, [class*="kpi"], canvas, .apexcharts-canvas, [class*="card"]:not([class*="card-hd"]), [class*="grid"] > * + * + *';
    var hd = title;
    while (hd.parentElement && hd.parentElement !== root && hd.parentElement !== document.body) {
      var p = hd.parentElement;
      if (p.querySelector(heavy) || p.offsetHeight > 420) break;
      hd = p;
    }
    var hcs = getComputedStyle(hd);   // read BEFORE tagging: the header style clears the background
    if (hcs.backgroundImage !== 'none' || (hasBg(hcs) && lum(hcs.backgroundColor) < 0.6)) hd.classList.add('m-phead-hero');   // a coloured hero keeps its look
    hd.classList.add('m-phead'); title.classList.add('m-ptitle');
    // subtitle: first short text block after the title that holds no controls
    var all = hd.querySelectorAll('p, div, span, small');
    for (var k = 0; k < all.length; k++) {
      var e = all[k];
      if (e === title || title.contains(e) || e.contains(title) || e.querySelector('a, button, input, select')) continue;
      if (!(title.compareDocumentPosition(e) & Node.DOCUMENT_POSITION_FOLLOWING)) continue;
      var t = txt(e); if (t.length > 6 && t.length < 220 && e.children.length <= 3) { e.classList.add('m-psub'); break; }
    }
    // back link
    [].forEach.call(hd.querySelectorAll('a[data-back], a, button'), function (a) {
      if (/^\s*(←\s*)?(back|dashboard|events|classes|students)\s*$/i.test(txt(a)) && (a.hasAttribute('data-back') || a.querySelector('[class*="arrow-left"]'))) a.classList.add('m-back');
    });
    [].forEach.call(hd.querySelectorAll('.help-page-btn'), function (g) { g.classList.add('m-guide'); });
    // header actions
    var btns = [].filter.call(hd.querySelectorAll('a, button, select'), function (b) {
      if (b.closest('.m-ptitle, .m-tabs, .m-tabselect') || b.classList.contains('m-back') || b.classList.contains('m-guide') || b.closest('.dropdown-menu')) return false;
      if (b.tagName === 'SELECT') return !b.disabled;
      if (b.disabled || b.getAttribute('aria-disabled') === 'true') return false;
      return isBtnLike(b) && b.offsetParent !== null;
    });
    if (!btns.length) return;
    btns.forEach(function (b) {
      b.classList.add('m-pbtn');
      var cs = getComputedStyle(b);
      if (!txt(b) || txt(b).length <= 1) b.classList.add('m-pbtn-icon');
      else if ((hasBg(cs) && lum(cs.backgroundColor) < 0.35) || /primary|pri\b|-pri|dark/.test(b.className)) b.classList.add('m-pbtn-pri');
    });
    // the action group = closest common ancestor of the buttons inside the header,
    // as long as it is a container (not a button) and does not hold the title
    var grp = btns[0].parentElement;
    while (grp && grp !== hd && !btns.every(function (b) { return grp.contains(b); })) grp = grp.parentElement;
    if (grp && grp !== hd && !grp.contains(title) && !isBtnLike(grp) && grp.tagName !== 'A') { grp.classList.add('m-pacts'); return; }
    // buttons sit loose in the header next to the title: gather their top-level blocks into one row
    var blocks = [];
    btns.forEach(function (b) {
      var blk = b; while (blk.parentElement && blk.parentElement !== hd) blk = blk.parentElement;
      if (blk !== hd && !blk.contains(title) && blocks.indexOf(blk) < 0) blocks.push(blk);
    });
    if (!blocks.length) return;
    var row = document.createElement('div'); row.className = 'm-pacts m-pacts-made';
    hd.insertBefore(row, blocks[0]);
    blocks.forEach(function (blk) { row.appendChild(blk); });
  }

  function tagSections(root) {
    var w = root.clientWidth, els = root.querySelectorAll('div, section, article, aside, form, fieldset, details');
    for (var i = 0; i < els.length; i++) {
      var e = els[i];
      if (e.dataset.mSec) continue; e.dataset.mSec = '1';
      if (e.closest('.m-sec, .m-phead, table, .modal, .ds-drawer, .np-overlay, .modal-bg, .m-drow, .m-kpi2, .ds-kpi, .m-tabbar, .dropdown-menu, .m-keep')) continue;
      if (e.offsetParent === null || e.offsetWidth < w * 0.82 || e.offsetHeight < 56) continue;
      var cs = getComputedStyle(e);
      if (!hasBg(cs) || parseFloat(cs.borderTopLeftRadius) < 8) continue;
      if (e.matches('[class*="kpi"], [class*="stat"], [class*="hero"], [class*="banner"], [class*="alert"], [class*="notice"], .alert')) continue;
      if (lum(cs.backgroundColor) < 0.4) { e.classList.add('m-sec-dark'); continue; }       // keep coloured hero cards as they are
      e.classList.add('m-sec');
      var h = e.firstElementChild;
      var hcs2 = h ? getComputedStyle(h) : null;
      if (h && hcs2 && (hcs2.backgroundImage !== 'none' || (hasBg(hcs2) && lum(hcs2.backgroundColor) < 0.75))) h = null;   // a coloured header strip keeps its look
      if (h && !h.matches('.tbl-hd, .m-dhd, thead, [class*="thead"], [class*="col-hd"]') && h.children.length < 6 && (/(^|[-_ ])(hd|head|header|title|top)([-_ ]|$)/i.test(h.className) || /^H[2-6]$/.test(h.tagName) || h.matches('.card-header, .ds-card-hd'))) h.classList.add('m-sechd');
    }
  }

  function tagKV(root) {
    // dl lists
    [].forEach.call(root.querySelectorAll('dl'), function (dl) {
      if (dl.closest('.m-keep')) return;
      if ([].every.call(dl.children, function (c) { return /^(DT|DD)$/.test(c.tagName); })) dl.classList.add('m-kvlist', 'm-kv-dl');
      else { dl.classList.add('m-kvlist'); [].forEach.call(dl.children, function (c) { if (c.querySelector(':scope > dt') && c.querySelector(':scope > dd')) c.classList.add('m-kv'); }); }
    });
    // two-column tables without a header row
    [].forEach.call(root.querySelectorAll('table:not(.m-cardify)'), function (t) {
      if (t.closest('.m-keep, .fc') || t.tHead) return;
      var rows = t.tBodies[0] ? t.tBodies[0].rows : [];
      if (rows.length < 2) return;
      var ok = [].every.call(rows, function (r) { return r.cells.length === 2 && txt(r.cells[0]).length <= 40; });
      if (ok) { t.classList.add('m-kvlist', 'm-kv-table'); t.dataset.mSeen = 'final'; }
    });
    // div rows: a parent whose children are mostly [short label][value] pairs
    var parents = root.querySelectorAll('div, ul, section');
    for (var i = 0; i < parents.length; i++) {
      var p = parents[i];
      if (p.dataset.mKv || p.closest('.m-kvlist, .m-keep, table, .m-tabbar, .m-phead, .cal, .fc, [class*="calendar"]')) continue; p.dataset.mKv = '1';
      var kids = [].filter.call(p.children, function (c) { return c.offsetParent !== null; });
      if (kids.length < 3) continue;
      var pcs = getComputedStyle(p);
      if ((pcs.display === 'grid' && pcs.gridTemplateColumns.trim().split(/\s+/).length > 1) || (pcs.display === 'flex' && pcs.flexDirection === 'row' && pcs.flexWrap !== 'nowrap')) continue;
      var pairs = kids.filter(function (c) {
        var cc = [].filter.call(c.children, function (x) { return x.offsetParent !== null; });
        if (cc.length < 2 || cc.length > 3) return false;
        var lab = cc[0], lt = txt(lab), vt = txt(c).slice(lt.length).trim();
        if (cc.length === 3 && !cc[0].matches('i, svg, [class*="ic"]')) return false;
        if (cc.length === 3) { lab = cc[1]; lt = txt(lab); }
        var val = cc[cc.length - 1];
        if (lab.children.length >= 2 && /flex|grid/.test(getComputedStyle(lab).display)) return false;   // a composite row, not a label
        if (c.offsetHeight > 130 || val.querySelectorAll('*').length > 12 || val.querySelector('dl, table, ul, ol, form, .m-sec, [class*="card"]')) return false;
        return lt.length > 0 && lt.length <= 28 && /[a-z]/i.test(lt) && !/^[\s$€£₹%0-9.,:+-]+$/.test(lt) && !lab.querySelector('input, select, textarea, button') && vt.length > 0 && !c.querySelector('input, select, textarea, table');
      });
      if (pairs.length >= 3 && pairs.length >= kids.length * 0.7) {
        p.classList.add('m-kvlist');
        pairs.forEach(function (c) { c.classList.add('m-kv'); });
      }
    }
  }

  var ACTIVE_RE = /(^|\s|-)(active|on|selected|current|is-active|sel|cur)(\s|$)/;
  function isActiveItem(x) { return ACTIVE_RE.test(x.className + ' ' + (x.parentElement.tagName === 'LI' ? x.parentElement.className : '')) || x.getAttribute('aria-selected') === 'true' || x.getAttribute('aria-current') === 'page'; }
  function tabItem(c) {
    var x = c.matches('a, button') ? c : (c.tagName === 'LI' ? c.querySelector(':scope > a, :scope > button') : null);
    if (!x || x.offsetParent === null) return null;
    var r = x.getBoundingClientRect(), t = txt(x);
    if (!t || t.length > 28 || r.height > 56 || x.matches('.dropdown-toggle, .m-pbtn, .m-back, .m-guide, .help-page-btn')) return null;
    return x;
  }
  function activeOf(items) {
    var a = items.filter(isActiveItem); if (a.length === 1) return a[0];
    var pri = items.filter(function (x) { return /primary|-dark\b|btn-dark/.test(x.className); }); if (pri.length === 1 && items.length >= 3) return pri[0];
    // no class marks it: the one item styled differently from all the others
    var sig = items.map(function (x) { var cs = getComputedStyle(x); return cs.backgroundColor + '|' + cs.color; });
    var odd = items.filter(function (x, k) { return sig.filter(function (s2) { return s2 === sig[k]; }).length === 1; });
    return (odd.length === 1 && items.length >= 3) ? odd[0] : null;
  }
  function makeTabs(g, items, active) {
    g.classList.add('m-tabs');
    items.forEach(function (x) { x.classList.add('m-tab'); }); active.classList.add('m-tab-on');
    var tops = items.map(function (x) { return Math.round(x.getBoundingClientRect().top); });
    var wraps = tops.some(function (t) { return Math.abs(t - tops[0]) > 4; });
    var avail = (g.parentElement ? g.parentElement.clientWidth : g.clientWidth) - 8 - (items.length - 1) * 4;
    var need = items.reduce(function (a, x) { return Math.max(a, txt(x).length * 7.4 + 22); }, 0) * items.length;
    if (!(wraps || g.scrollWidth > g.clientWidth + 2 || items.length > 4 || need > avail)) return;
    var lab = document.createElement('label'); lab.className = 'm-tabselect';
    var sel = document.createElement('select'); sel.setAttribute('aria-label', 'Section');
    items.forEach(function (x, k) { var o = document.createElement('option'); o.value = k; o.textContent = txt(x).replace(/\s+(\d+)$/, ' ($1)'); if (x === active) o.selected = true; sel.appendChild(o); });
    sel.addEventListener('change', function () { var x = items[+this.value]; if (x.tagName === 'A' && x.getAttribute('href') && x.getAttribute('href').charAt(0) !== '#' && !x.getAttribute('onclick')) location.href = x.href; else x.click(); });
    lab.innerHTML = '<span class="m-tabselect-k">' + (/filter|status|scope|chip|ftab/i.test(g.className + items[0].className) ? 'Show' : 'Section') + '</span>'; lab.appendChild(sel);
    lab.insertAdjacentHTML('beforeend', '<i class="ri-arrow-down-s-line"></i>');
    g.parentNode.insertBefore(lab, g); g.classList.add('m-tabs-hidden');
    new MutationObserver(function () { items.forEach(function (x, k) { if (isActiveItem(x)) sel.value = k; }); }).observe(g, { attributes: true, subtree: true, attributeFilter: ['class'] });
  }
  function tagTabs(root) {
    var groups = root.querySelectorAll('nav, div, ul, form, section');
    for (var i = 0; i < groups.length; i++) {
      var g = groups[i];
      if (g.dataset.mTab) continue; g.dataset.mTab = '1';
      if (g.closest('.m-tabbar, .pagination, .dropdown-menu, .m-keep, .saas-topbar, .m-tabs, table, .m-pacts, .modal, .ds-drawer')) continue;
      var kids = [].filter.call(g.children, function (c) { return c.offsetParent !== null; });
      if (kids.length < 2) continue;
      // maximal runs of consecutive tab-like children
      var runs = [], cur = [];
      var fam = function (x) { return x.tagName + '.' + ((x.className || '').trim().split(/\s+/).filter(function (c) { return !/^(active|on|selected|current|is-active|sel|cur|m-[a-z-]+)$/.test(c); })[0] || ''); };
      kids.forEach(function (c) {
        var x = tabItem(c);
        if (x && cur.length && fam(x) !== fam(cur[0].x) && !/ds-btn/.test(fam(x))) { runs.push(cur); cur = []; }
        if (x) cur.push({ c: c, x: x }); else { if (cur.length) runs.push(cur); cur = []; }
      });
      if (cur.length) runs.push(cur);
      runs.forEach(function (run) {
        if (run.length < 2 || run.length > 14) return;
        var items = run.map(function (o) { return o.x; }), active = activeOf(items);
        if (!active) return;
        var named = /tab|seg|switch|pill|filter|nav|chip|view|toggle|mode|status|scope/i.test(g.className + ' ' + items[0].className + ' ' + (g.getAttribute('role') || ''));
        if (!named && items.length < 3) return;
        // an item marked only by its style (a dark primary button) is a tab only inside a tab/filter group
        if (!isActiveItem(active) && !named) return;
        if (/action|acts|btns|buttons|toolbar|head|hd/i.test(g.className) && !isActiveItem(active)) return;
        if (run.length === kids.length) { makeTabs(g, items, active); return; }
        // the run shares its container with other controls: give it its own wrapper
        var w = document.createElement('div'); w.className = 'm-tabs-run'; w.dataset.mTab = '1';
        g.insertBefore(w, run[0].c); run.forEach(function (o) { w.appendChild(o.c); });
        makeTabs(w, items, active);
      });
    }
  }

  function tagEmpty(root) {
    [].forEach.call(root.querySelectorAll('[class*="empty"]'), function (e) {
      if (e.dataset.mEmpty || e.matches('input, select, td, tr') || e.offsetParent === null) return; e.dataset.mEmpty = '1';
      if (e.parentElement && e.parentElement.closest('.m-empty')) return;
      var t = txt(e); if (!t || t.length > 260 || e.querySelector('table, form, .m-sec')) return;
      e.classList.add('m-empty');
    });
  }

  function tagFields(root) {
    [].forEach.call(root.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=file]):not([type=range]):not([type=color]):not([type=submit]):not([type=button]), select, textarea'), function (f) {
      if (f.dataset.mField) return; f.dataset.mField = '1';
      if (f.closest('.m-keep, .m-tabselect, .m-sortbar, .saas-topbar, .m-tabbar, table, .fc, [class*="search"]') || f.offsetParent === null) return;
      var p = f.parentElement, pcs = getComputedStyle(p);
      // an input drawn inside a styled pill (search boxes, phone pickers) keeps its pill
      if (parseFloat(pcs.borderTopWidth) > 0 && hasBg(pcs) && p.querySelectorAll('input, select').length <= 2 && p.offsetHeight < 64) return;
      if (getComputedStyle(f).borderTopWidth === '0px' && !/form-control|form-select|ds-input|ds-select/.test(f.className)) return;
      f.classList.add('m-field');
    });
  }


  function formGrids(root) {
    [].forEach.call(root.querySelectorAll('div, fieldset, section'), function (g) {
      if (g.dataset.mFg) return; g.dataset.mFg = '1';
      var FIELD = 'input:not([type=checkbox]):not([type=radio]):not([type=hidden]):not([type=submit]):not([type=button]), select, textarea';
      if (g.closest('.m-keep, table, .m-pacts, .m-drow, [class*="row"]:not(.row):not(.form-row)')) return;
      var vk = [].filter.call(g.children, function (c) { return c.offsetParent !== null; });
      if (vk.length < 3 || vk.filter(function (c) { return c.querySelector(FIELD) || c.matches(FIELD); }).length < 3) return;
      var cs = getComputedStyle(g), cols = 0;
      if (cs.display === 'grid') cols = cs.gridTemplateColumns.trim().split(/\s+/).length;
      else if (cs.display === 'flex' && cs.flexDirection === 'row') {
        var kids = [].filter.call(g.children, function (c) { return c.offsetParent !== null; });
        var tops = kids.map(function (c) { return Math.round(c.getBoundingClientRect().top); });
        cols = tops.filter(function (t) { return t === tops[0]; }).length;
        if (kids.length < 3 || !kids.every(function (c) { return c.querySelector(FIELD) || c.matches(FIELD); })) cols = 0;
      }
      if (cols >= 3) g.classList.add('m-fgrid');
    });
  }


  /* 10. A flex row that holds a SENTENCE (loose text + <strong>/<code>/<a> pieces) turns every
         piece into its own column on a narrow screen. Wrap the sentence (after a leading icon). */
  function fixInlineFlex(root) {
    [].forEach.call(root.querySelectorAll('div, p, li, span, label'), function (e) {
      if (e.dataset.mIf) return; e.dataset.mIf = '1';
      var cs = getComputedStyle(e); if (cs.display.indexOf('flex') < 0 || cs.flexDirection.indexOf('column') === 0) return;
      var nodes = [].slice.call(e.childNodes), hasText = nodes.some(function (n) { return n.nodeType === 3 && n.textContent.trim(); });
      var inl = nodes.filter(function (n) { return n.nodeType === 1 && /^(STRONG|B|EM|I|CODE|A|SPAN|SMALL|KBD|U)$/.test(n.tagName) && !(n.tagName === 'I' && /\bri-/.test(n.className)); });
      if (!hasText || !inl.length || txt(e).length < 40 || e.offsetWidth < root.clientWidth * 0.6) return;   // only real sentences in wide boxes (notes, alerts)
      var lead = nodes.filter(function (n) { return n.nodeType === 1 || n.textContent.trim(); })[0];
      var keep = (lead && lead.nodeType === 1 && (lead.tagName === 'I' || lead.tagName === 'SVG' || /ic|icon/.test(lead.className))) ? lead : null;
      var w = document.createElement('span'); w.className = 'm-sentence';
      nodes.forEach(function (n) { if (n !== keep) w.appendChild(n); });
      e.appendChild(w);
    });
  }


  /* 11. Calendars: Week/Resource views need a wide screen. Opened without an explicit view,
         the shared calendar shows its compact phone Month view (tap a day → its agenda). */
  function calendarView() {
    var seg = document.querySelector('.cal .cal-bar .seg'); if (!seg) return;
    if (/[?&]view=/.test(location.search)) return;
    var on = seg.querySelector('a.on'), month = [].filter.call(seg.querySelectorAll('a'), function (a) { return /^\s*Month\s*$/.test(a.textContent); })[0];
    if (on && month && on !== month && /^\s*(Week|Resource)\s*$/.test(on.textContent)) location.replace(month.href);
  }


  /* 12. Grids whose column track is wider than the screen (minmax(380px,1fr) …) → one fluid column. */
  function wideTracks(root) {
    [].forEach.call(root.querySelectorAll('div, section, ul, form'), function (g) {
      if (g.dataset.mWt) return; g.dataset.mWt = '1';
      var cs = getComputedStyle(g); if (cs.display !== 'grid' || g.closest('.cal, .fc, .m-keep')) return;
      var tracks = cs.gridTemplateColumns.trim().split(/\s+/).map(parseFloat);
      var w = g.parentElement ? g.parentElement.clientWidth : g.clientWidth;
      if (tracks.length && tracks.reduce(function (a, b) { return a + b; }, 0) > w + 2) g.classList.add('m-grid1');
    });
  }


  /* 13. Dark mode: text a page hard-codes near-black (#111, #000) on a dark surface → readable. */
  function bgOf(e) { while (e && e.nodeType === 1) { var cs = getComputedStyle(e); if (cs.backgroundImage !== 'none') return null; var b = cs.backgroundColor; if (b && b !== 'rgba(0, 0, 0, 0)' && b !== 'transparent') return b; e = e.parentElement; } return null; }
  function darkText() {
    var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    [].forEach.call(document.querySelectorAll('.m-darkfix'), function (e) { if (!dark) e.classList.remove('m-darkfix'); });
    if (!dark) return;
    var root = document.querySelector('.page-container, .pmain'); if (!root) return;
    [].forEach.call(root.querySelectorAll('*'), function (e) {
      if (e.offsetParent === null || e.closest('svg, .apexcharts-canvas, .m-keep')) return;
      var own = false; for (var n = e.firstChild; n; n = n.nextSibling) if (n.nodeType === 3 && n.textContent.trim()) { own = true; break; }
      if (!own) return;
      if (lum(getComputedStyle(e).color) > 0.22) return;
      var bg = bgOf(e); if (bg && lum(bg) < 0.35) e.classList.add('m-darkfix');
    });
  }

  function design() {
    if (document.querySelector('.page-container .mdash, .page-container #sdRoot, .pmain .mdash, .cm-wrap')) { document.documentElement.classList.add('m-ds-skip'); return; }
    var root = pageRoot(); if (!root) return;
    if (!root.classList.contains('m-page')) { root.classList.add('m-page'); document.documentElement.classList.add('m-ds'); }
    tagTabs(root); tagHeader(root); tagSections(root); tagKV(root); tagEmpty(root); tagFields(root); formGrids(root); fixInlineFlex(root); wideTracks(root); darkText();
  }
  function run() {
    var ts = document.querySelectorAll('.page-container table, .pmain table, .modal table, main table');
    for (var i = 0; i < ts.length; i++) { try { processTable(ts[i]); } catch (e) { /* never break the page */ } }
    try { foldFilters(); } catch (e) { }
    try { kpiGrids(); } catch (e) { }
    try { stickyActions(); } catch (e) { }
    try { minText(); } catch (e) { }
    try { divTables(); } catch (e) { }
    try { design(); } catch (e) { if (window.console) console.warn('m-design', e); }
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('.m-more-btn'); if (!btn) return;
    e.preventDefault(); e.stopPropagation();
    var tr = btn.closest('tr'); tr.classList.toggle('m-open');
    btn.firstChild.textContent = tr.classList.contains('m-open') ? 'Fewer details ' : 'More details ';
  }, true);

  var pending = 0;
  function schedule() { if (pending) return; pending = requestAnimationFrame(function () { pending = 0; run(); }); }
  try { calendarView(); } catch (e) { }
  new MutationObserver(function () { try { darkText(); } catch (e) { } }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
  window.addEventListener('load', run);
  new MutationObserver(function (muts) {
    for (var i = 0; i < muts.length; i++) {
      var m = muts[i];
      if (m.type === 'childList' && m.addedNodes.length) { schedule(); return; }
      if (m.type === 'attributes') { schedule(); return; }
    }
  }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style', 'hidden'] });
  window.natoMobileTables = run;
})();
