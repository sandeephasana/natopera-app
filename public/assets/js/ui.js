/*
 * NATOPERA — Global UI Interaction Runtime (V1.6.002)
 * ONE shared set of interactions. Presentation only — never changes form data,
 * routes or business logic. Pairs with motion.css. Safe & idempotent: everything
 * is opt-in by class/attribute, degrades gracefully, and self-guards against
 * double-initialisation.
 *
 * Public API (window.UI):
 *   UI.toast(msg, {type:'ok|err|warn|info', duration})   → toast notification
 *   UI.enhance(root)                                       → upgrade selects/forms in root
 * Also: window.uiToast(msg, opts) alias.
 */
(function () {
  'use strict';
  if (window.UI && window.UI.__init) return;

  var EASE_OUT = 220;

  /* ── Toasts ──────────────────────────────────────────────────────────── */
  function toastWrap() {
    var w = document.querySelector('.ui-toast-wrap');
    if (!w) { w = document.createElement('div'); w.className = 'ui-toast-wrap'; document.body.appendChild(w); }
    return w;
  }
  var ICONS = { ok: 'ri-checkbox-circle-line', err: 'ri-error-warning-line', warn: 'ri-alert-line', info: 'ri-information-line' };
  function toast(msg, opts) {
    opts = opts || {};
    var type = opts.type || 'info';
    var el = document.createElement('div');
    el.className = 'ui-toast ui-' + type;
    el.setAttribute('role', 'status');
    el.innerHTML = '<i class="' + (ICONS[type] || ICONS.info) + '"></i><span></span>';
    el.querySelector('span').textContent = String(msg == null ? '' : msg);
    toastWrap().appendChild(el);
    var remove = function () { el.classList.add('ui-out'); setTimeout(function () { el.remove(); }, EASE_OUT); };
    el.addEventListener('click', remove);
    setTimeout(remove, Math.max(1500, opts.duration || 3800));
    return el;
  }

  /* Surface server-rendered flash alerts as toasts too (opt-in via data-ui-toast). */
  function flashToasts(root) {
    (root || document).querySelectorAll('[data-ui-toast]').forEach(function (n) {
      if (n.dataset.uiToastDone) return; n.dataset.uiToastDone = '1';
      toast(n.textContent.trim(), { type: n.getAttribute('data-ui-toast') || 'info' });
    });
  }

  /* ── Searchable select — the ONE reusable dropdown component ──────────── */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]); }); }
  function highlight(text, q) {
    if (!q) return esc(text);
    var i = text.toLowerCase().indexOf(q.toLowerCase());
    if (i < 0) return esc(text);
    return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
  }
  function buildSelect(sel) {
    if (sel.dataset.uiDone || sel.multiple || sel.size > 1) return;
    sel.dataset.uiDone = '1';

    var wrap = document.createElement('div'); wrap.className = 'uisel-wrap';
    sel.parentNode.insertBefore(wrap, sel);
    sel.style.display = 'none'; wrap.appendChild(sel);

    var ph = sel.getAttribute('data-placeholder') || (sel.options[0] && !sel.options[0].value ? sel.options[0].textContent : 'Select…');
    var allowClear = sel.hasAttribute('data-clearable') || (sel.options[0] && !sel.options[0].value);

    var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'uisel-btn';
    var pop = document.createElement('div'); pop.className = 'uisel-pop';
    var search = document.createElement('input'); search.type = 'text'; search.className = 'uisel-search'; search.placeholder = 'Search…';
    var list = document.createElement('div'); list.className = 'uisel-list';
    pop.appendChild(search); pop.appendChild(list); wrap.appendChild(btn); wrap.appendChild(pop);

    function opts() {
      return [].slice.call(sel.options).filter(function (o) { return o.value !== '' || false; }).map(function (o) {
        return { v: o.value, label: o.textContent.trim() };
      });
    }
    var hlIndex = -1, filtered = [];

    function paint() {
      var cur = sel.value;
      var chosen = [].slice.call(sel.options).filter(function (o) { return o.value === cur; })[0];
      var isPh = !cur || (chosen && !chosen.value);
      var label = isPh ? ph : (chosen ? chosen.textContent.trim() : ph);
      btn.innerHTML = '<span class="uisel-val ' + (isPh ? 'uisel-ph' : '') + '"></span>'
        + (allowClear && !isPh ? '<span class="uisel-clear" title="Clear">&times;</span>' : '')
        + '<span class="uisel-car">▾</span>';
      btn.querySelector('.uisel-val').textContent = label;
      var clr = btn.querySelector('.uisel-clear');
      if (clr) clr.addEventListener('click', function (e) { e.stopPropagation(); choose(''); });
    }
    function render(q) {
      filtered = opts().filter(function (x) { return !q || x.label.toLowerCase().indexOf(q.toLowerCase()) >= 0; });
      hlIndex = filtered.length ? 0 : -1;
      if (!filtered.length) { list.innerHTML = '<div class="uisel-empty">No matches</div>'; return; }
      list.innerHTML = filtered.map(function (x, i) {
        return '<div class="uisel-opt ' + (x.v === sel.value ? 'sel ' : '') + (i === hlIndex ? 'hl' : '') + '" data-v="' + esc(x.v) + '">' + highlight(x.label, q) + '</div>';
      }).join('');
      [].slice.call(list.querySelectorAll('.uisel-opt')).forEach(function (d, i) {
        d.addEventListener('mouseenter', function () { setHl(i); });
        d.addEventListener('click', function () { choose(d.getAttribute('data-v')); });
      });
    }
    function setHl(i) {
      hlIndex = i;
      [].slice.call(list.querySelectorAll('.uisel-opt')).forEach(function (d, j) { d.classList.toggle('hl', j === i); });
      var el = list.querySelectorAll('.uisel-opt')[i]; if (el) el.scrollIntoView({ block: 'nearest' });
    }
    function choose(v) {
      sel.value = v;
      // Fire native change so existing onchange handlers (filters, submits) run.
      sel.dispatchEvent(new Event('change', { bubbles: true }));
      paint(); close();
    }
    // V5.9.630 — the list is shown on <body> with fixed coordinates. Inside the page it
    // was trapped in its card's stacking context (glass cards, overflow:hidden heroes), so
    // the cards below painted over it and it could not be used.
    function place() {
      if (!pop.classList.contains('open')) return;
      var b = btn.getBoundingClientRect(), vw = window.innerWidth, vh = window.innerHeight, gap = 6, edge = 8;
      if (b.bottom < 0 || b.top > vh) { close(); return; }               // trigger scrolled out of view
      pop.style.minWidth = Math.min(b.width, vw - edge * 2) + 'px';
      pop.style.maxHeight = ''; list.style.maxHeight = '';
      var w = pop.offsetWidth, h = pop.offsetHeight;
      var left = Math.max(edge, Math.min(b.left, vw - w - edge));
      var below = vh - b.bottom - gap - edge, above = b.top - gap - edge;
      var up = h > below && above > below;
      var room = Math.max(140, up ? above : below);
      if (h > room) { list.style.maxHeight = Math.max(80, room - (h - list.offsetHeight)) + 'px'; h = pop.offsetHeight; }
      pop.style.left = left + 'px';
      pop.style.top = (up ? Math.max(edge, b.top - gap - h) : b.bottom + gap) + 'px';
    }
    function open() {
      // Only one searchable-select open at a time — close any others first.
      [].slice.call(document.querySelectorAll('.uisel-pop.open')).forEach(function (p) { if (p !== pop) p.classList.remove('open'); });
      if (pop.parentNode !== document.body) document.body.appendChild(pop);
      pop.classList.add('uisel-portal', 'open'); search.value = ''; render('');
      place();
      setTimeout(function () { place(); try { search.focus({ preventScroll: true }); } catch (x) { search.focus(); } }, 10);
    }
    function close() { pop.classList.remove('open'); }
    window.addEventListener('scroll', function (e) { if (pop.classList.contains('open') && !pop.contains(e.target)) place(); }, true);
    window.addEventListener('resize', place);
    btn.addEventListener('click', function (e) { e.stopPropagation(); pop.classList.contains('open') ? close() : open(); });
    search.addEventListener('input', function () { render(search.value); place(); });
    search.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); setHl(Math.min(hlIndex + 1, filtered.length - 1)); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); setHl(Math.max(hlIndex - 1, 0)); }
      else if (e.key === 'Enter') { e.preventDefault(); if (filtered[hlIndex]) choose(filtered[hlIndex].v); }
      else if (e.key === 'Escape') { e.preventDefault(); close(); btn.focus(); }
    });
    document.addEventListener('click', function (e) { if (!wrap.contains(e.target) && !pop.contains(e.target)) close(); });
    // If the underlying select is changed programmatically, keep the button in sync.
    sel.addEventListener('change', paint);
    paint();
  }

  /* ── Forms: loading button on submit + focus first invalid ───────────── */
  function wireForm(form) {
    if (form.dataset.uiDone) return; form.dataset.uiDone = '1';
    form.addEventListener('submit', function () {
      if (!form.checkValidity || form.checkValidity()) {
        var btn = form.querySelector('[type="submit"], button:not([type])');
        if (btn && !btn.disabled) { btn.classList.add('ui-loading'); setTimeout(function () { btn.disabled = true; }, 0); }
      }
    });
    form.addEventListener('invalid', function (e) {
      var f = e.target; if (f.classList) f.classList.add('ui-invalid');
      var first = form.querySelector(':invalid');
      if (first) { try { first.focus({ preventScroll: false }); } catch (x) { first.focus(); } }
    }, true);
    form.addEventListener('input', function (e) { if (e.target.classList) e.target.classList.remove('ui-invalid'); });
  }

  /* ── ESC / click-outside for opt-in popovers ([data-ui-pop]) ─────────── */
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('[data-ui-pop].open').forEach(function (p) { p.classList.remove('open'); });
  });

  /* ── Enhance a subtree ───────────────────────────────────────────────── */
  function enhance(root) {
    root = root || document;
    root.querySelectorAll('select.ui-select, select[data-searchable]').forEach(buildSelect);
    root.querySelectorAll('form.ui-form').forEach(wireForm);
    flashToasts(root);
  }

  window.UI = { __init: true, toast: toast, enhance: enhance };
  window.uiToast = toast;

  if (document.readyState !== 'loading') enhance(document);
  else document.addEventListener('DOMContentLoaded', function () { enhance(document); });
})();
