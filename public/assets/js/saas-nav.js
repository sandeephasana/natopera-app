/* ==========================================================================
   NATOPERA — SaaS two-panel navigation behaviour.
   Panel swap · collapse · mobile drawer · command palette · notifications.
   Self-contained; relies only on the Bootstrap bundle already loaded by the
   theme (for the topbar dropdowns) and window.SAAS_NAV from the topbar partial.
   ========================================================================== */
(function () {
  'use strict';

  var body = document.body;
  if (!body.classList.contains('saas-shell')) return;

  var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

  /* ---------------------------------------------------------------------- */
  /* Context-panel: swap which section is shown                              */
  /* ---------------------------------------------------------------------- */
  var panelSections = $$('.saas-panel .panel-section');
  var railItems = $$('.saas-rail .rail-item');
  var panelToggle = $('#saasPanelToggle');
  var LS_COLLAPSED = 'saas_collapsed';

  function currentViewingKey() {
    var shown = $('.saas-panel .panel-section.is-shown');
    return shown ? shown.getAttribute('data-section') : body.getAttribute('data-active-section');
  }

  function setCollapsed(on, persist) {
    body.classList.toggle('saas-collapsed', on);
    if (panelToggle) {
      var ic = panelToggle.querySelector('i');
      if (ic) ic.className = on ? 'ri-side-bar-fill' : 'ri-side-bar-line';
    }
    if (persist) { try { localStorage.setItem(LS_COLLAPSED, on ? '1' : '0'); } catch (e) {} }
    // let any charts in the content reflow to the new width
    window.dispatchEvent(new Event('resize'));
  }

  function showSection(key) {
    panelSections.forEach(function (s) {
      s.classList.toggle('is-shown', s.getAttribute('data-section') === key);
    });
    railItems.forEach(function (r) {
      if (r.hasAttribute('data-section')) {
        r.classList.toggle('is-viewing', r.getAttribute('data-section') === key);
      }
    });
    body.classList.remove('saas-panel-empty');
  }

  // hide the panel toggle entirely for roles with no contextual panels
  if (!panelSections.length && panelToggle) panelToggle.style.display = 'none';

  // sync the toggle icon with the server-rendered collapsed state
  if (panelToggle) setCollapsed(body.classList.contains('saas-collapsed'), false);

  railItems.forEach(function (item) {
    var key = item.getAttribute('data-section');
    if (!key) return; // direct links: let the anchor navigate
    item.addEventListener('click', function () {
      var panelVisible = !body.classList.contains('saas-collapsed') && !body.classList.contains('saas-panel-empty');
      if (key === currentViewingKey() && panelVisible) {
        setCollapsed(true, true);          // clicking the open section collapses
      } else {
        showSection(key);
        setCollapsed(false, true);         // reveal & remember
      }
    });
  });

  if (panelToggle) {
    panelToggle.addEventListener('click', function () {
      // if the panel is currently empty (direct-link page), open the active/first section
      if (body.classList.contains('saas-panel-empty') && panelSections.length) {
        showSection(currentViewingKey() || panelSections[0].getAttribute('data-section'));
        setCollapsed(false, true);
      } else {
        setCollapsed(!body.classList.contains('saas-collapsed'), true);
      }
    });
  }

  /* ---------------------------------------------------------------------- */
  /* Mobile off-canvas drawer (accordion, one open at a time)                */
  /* ---------------------------------------------------------------------- */
  var drawer = $('#saasDrawer');
  function openDrawer() { body.classList.add('saas-drawer-open'); }
  function closeDrawer() { body.classList.remove('saas-drawer-open'); }

  var dt = $('#saasDrawerToggle'); if (dt) dt.addEventListener('click', openDrawer);
  var dc = $('#saasDrawerClose'); if (dc) dc.addEventListener('click', closeDrawer);
  var sc = $('#saasScrim'); if (sc) sc.addEventListener('click', closeDrawer);

  if (drawer) {
    $$('.dr-acc > .dr-acc-head', drawer).forEach(function (head) {
      // only the <button> heads are accordions; <a> heads navigate
      if (head.tagName !== 'BUTTON') return;
      head.addEventListener('click', function () {
        var acc = head.parentElement;
        var willOpen = !acc.classList.contains('open');
        $$('.dr-acc', drawer).forEach(function (a) { a.classList.remove('open'); });
        acc.classList.toggle('open', willOpen);
      });
    });
  }

  /* ---------------------------------------------------------------------- */
  /* Command palette (global search)                                         */
  /* ---------------------------------------------------------------------- */
  var cmdk = $('#saasCmdk');
  var cmdkInput = $('#saasCmdkInput');
  var cmdkResults = $('#saasCmdkResults');
  var cmdkData = [];
  var cmdkActive = -1;
  var cmdkVisible = [];

  try {
    var raw = $('#saasCmdkData');
    if (raw) cmdkData = JSON.parse(raw.textContent || '[]');
  } catch (e) { cmdkData = []; }

  function openCmdk() {
    if (!cmdk) return;
    cmdk.classList.add('open');
    renderCmdk('');
    setTimeout(function () { if (cmdkInput) { cmdkInput.value = ''; cmdkInput.focus(); } }, 20);
  }
  function closeCmdk() { if (cmdk) cmdk.classList.remove('open'); }

  function renderCmdk(q) {
    if (!cmdkResults) return;
    q = (q || '').trim().toLowerCase();
    cmdkVisible = cmdkData.filter(function (it) {
      if (!q) return true;
      return (it.t + ' ' + it.s).toLowerCase().indexOf(q) !== -1;
    }).slice(0, 40);
    cmdkActive = cmdkVisible.length ? 0 : -1;

    if (!cmdkVisible.length) {
      cmdkResults.innerHTML = '<div class="saas-cmdk-empty">No results for “' + escapeHtml(q) + '”</div>';
      return;
    }
    cmdkResults.innerHTML = cmdkVisible.map(function (it, i) {
      return '<a class="saas-cmdk-item' + (i === 0 ? ' active' : '') + '" href="' + it.u + '" data-i="' + i + '">' +
        '<i class="' + it.i + '"></i><span>' + escapeHtml(it.t) + '</span>' +
        '<span class="ci-sec">' + escapeHtml(it.s) + '</span></a>';
    }).join('');
  }

  function moveCmdk(delta) {
    var items = $$('.saas-cmdk-item', cmdkResults);
    if (!items.length) return;
    cmdkActive = (cmdkActive + delta + items.length) % items.length;
    items.forEach(function (el, i) { el.classList.toggle('active', i === cmdkActive); });
    items[cmdkActive].scrollIntoView({ block: 'nearest' });
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  // V1.6.002: the global search (button + ⌘K) is owned SOLELY by the Advanced
  // Search in command-center.js. saas-nav's built-in palette used to bind the
  // same #saasSearchBtn, so clicking opened TWO search popups at once. That
  // binding is removed here; the #saasCmdk markup remains but is now unused.
  // (command-center.js wires #saasSearchBtn.)

  if (cmdkInput) {
    cmdkInput.addEventListener('input', function () { renderCmdk(this.value); });
    cmdkInput.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); moveCmdk(1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); moveCmdk(-1); }
      else if (e.key === 'Enter') {
        e.preventDefault();
        var items = $$('.saas-cmdk-item', cmdkResults);
        if (items[cmdkActive]) window.location.href = items[cmdkActive].getAttribute('href');
      }
    });
  }
  if (cmdk) cmdk.addEventListener('click', function (e) { if (e.target === cmdk) closeCmdk(); });

  document.addEventListener('keydown', function (e) {
    // ⌘K / Ctrl+K is handled by command-center.js (the single Advanced Search),
    // so it is NOT intercepted here — that prevents two palettes opening at once.
    if (e.key === 'Escape') { closeCmdk(); closeDrawer(); }
  });

  /* ---------------------------------------------------------------------- */
  /* Notifications (mirrors classic topbar behaviour)                        */
  /* ---------------------------------------------------------------------- */
  var cfg = window.SAAS_NAV || {};
  function notiUrl(action) { return cfg.baseUrl + '/' + cfg.notifRole + '/notifications/' + action; }

  window.saasOpenNotification = function (id, url) {
    fetch(notiUrl('markRead/' + id)).then(function () {
      window.location.href = (url && url !== cfg.baseUrl + '/') ? url : window.location.href;
    }).catch(function () { if (url) window.location.href = url; });
  };

  window.saasMarkAllNotifications = function () {
    fetch(notiUrl('markAllRead')).then(function () { window.location.reload(); })
      .catch(function () { window.location.reload(); });
  };
})();
