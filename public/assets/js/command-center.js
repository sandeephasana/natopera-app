/**
 * NATOPERA Global Command Center — E011
 * Shared across Admin / Teacher / Student / Parent portals.
 * Configured by window.CC_CONFIG (injected by layout PHP).
 *
 * window.CC_CONFIG = {
 *   searchUrl:  '/admin/command-search',
 *   portal:     'admin' | 'teacher' | 'student' | 'parent',
 *   role:       'school_admin' | 'teacher' | 'student' | 'parent',
 *   userId:     123,
 *   baseUrl:    'https://...',
 *   quickActions: [...],   // static per-role actions
 *   navItems:   [...],     // static page shortcuts
 * };
 */
(function () {
  'use strict';

  const CFG = window.CC_CONFIG || {};
  const BASE = (CFG.baseUrl || '').replace(/\/$/, '');
  const PORTAL = CFG.portal || 'admin';
  const ROLE = CFG.role || 'school_admin';
  const UID = CFG.userId || 0;
  const RECENT_KEY = 'natoRecent_' + UID;

  // ── Static quick-action config (no backend needed) ──────────────────────

  const DEFAULT_QUICK_ACTIONS = {
    school_admin: [
      { icon: 'ri-user-add-line', label: 'Add Student', url: 'admin/students/create', color: 'var(--accent)' },
      { icon: 'ri-user-star-line', label: 'Add Teacher', url: 'admin/teachers/create', color: 'var(--color-info)' },
      { icon: 'ri-bank-card-line', label: 'Record Payment', url: 'admin/payments', color: 'var(--color-success)' },
      { icon: 'ri-mic-2-line', label: 'Create Event', url: 'admin/school-events/create', color: 'var(--color-pink,#475569)' },
      { icon: 'ri-notification-3-line', label: 'Send Notification', url: 'admin/announcements', color: 'var(--color-warning)' },
      { icon: 'ri-bar-chart-box-line', label: 'Open BI Center', url: 'admin/bi', color: 'var(--accent)' },
      { icon: 'ri-calendar-2-line', label: 'Open Calendar', url: 'admin/calendar', color: 'var(--color-info)' },
      { icon: 'ri-table-line', label: 'Reports', url: 'admin/reports-advanced', color: 'var(--text-secondary)' },
    ],
    affiliate_admin: [
      { icon: 'ri-user-add-line', label: 'Add Student', url: 'admin/students/create', color: 'var(--accent)' },
      { icon: 'ri-bank-card-line', label: 'Record Payment', url: 'admin/payments', color: 'var(--color-success)' },
      { icon: 'ri-calendar-2-line', label: 'Calendar', url: 'admin/calendar', color: 'var(--color-info)' },
      { icon: 'ri-table-line', label: 'Reports', url: 'admin/reports-advanced', color: 'var(--text-secondary)' },
    ],
    staff: [
      { icon: 'ri-user-add-line', label: 'Add Student', url: 'admin/students/create', color: 'var(--accent)' },
      { icon: 'ri-bank-card-line', label: 'Record Payment', url: 'admin/payments', color: 'var(--color-success)' },
      { icon: 'ri-calendar-2-line', label: 'Calendar', url: 'admin/calendar', color: 'var(--color-info)' },
    ],
    teacher: [
      { icon: 'ri-calendar-check-line', label: 'Take Attendance', url: 'teacher/attendance', color: 'var(--color-success)' },
      { icon: 'ri-book-open-line', label: "Today's Classes", url: 'teacher/dashboard', color: 'var(--accent)' },
      { icon: 'ri-sticky-note-line', label: 'Add Student Note', url: 'teacher/students', color: 'var(--color-warning)' },
      { icon: 'ri-message-3-line', label: 'Message Parent', url: 'teacher/messages', color: 'var(--color-info)' },
    ],
    asst_teacher: [
      { icon: 'ri-calendar-check-line', label: 'Take Attendance', url: 'teacher/attendance', color: 'var(--color-success)' },
      { icon: 'ri-book-open-line', label: "Today's Classes", url: 'teacher/dashboard', color: 'var(--accent)' },
      { icon: 'ri-message-3-line', label: 'Message Parent', url: 'teacher/messages', color: 'var(--color-info)' },
    ],
    student: [
      { icon: 'ri-medal-line', label: 'View Report Card', url: 'student/report-card', color: 'var(--accent)' },
      { icon: 'ri-calendar-2-line', label: 'View Schedule', url: 'student/calendar', color: 'var(--color-info)' },
      { icon: 'ri-message-3-line', label: 'Message Teacher', url: 'student/messages', color: 'var(--color-warning)' },
      { icon: 'ri-wallet-3-line', label: 'My Fees', url: 'student/fees', color: 'var(--color-success)' },
    ],
    parent: [
      { icon: 'ri-user-star-line', label: 'View Child 360', url: 'parent/child', color: 'var(--accent)' },
      { icon: 'ri-wallet-3-line', label: 'Pay Fees', url: 'parent/fees', color: 'var(--color-success)' },
      { icon: 'ri-message-3-line', label: 'Message School', url: 'parent/messages', color: 'var(--color-info)' },
      { icon: 'ri-notification-3-line', label: 'Notifications', url: 'parent/notifications', color: 'var(--color-warning)' },
    ],
  };

  const DEFAULT_NAV = {
    school_admin: [
      { icon: 'ri-group-line', label: 'Students', url: 'admin/students', keywords: 'students list roster' },
      { icon: 'ri-user-star-line', label: 'Teachers', url: 'admin/teachers', keywords: 'teachers staff' },
      { icon: 'ri-book-open-line', label: 'Classes', url: 'admin/classes', keywords: 'classes schedule' },
      { icon: 'ri-dashboard-line', label: 'Dashboard', url: 'admin/dashboard', keywords: 'home overview' },
      { icon: 'ri-bar-chart-box-line', label: 'BI Center', url: 'admin/bi', keywords: 'analytics business intelligence reports' },
      { icon: 'ri-calendar-2-line', label: 'Calendar', url: 'admin/calendar', keywords: 'calendar schedule events' },
      { icon: 'ri-mic-2-line', label: 'Events', url: 'admin/school-events', keywords: 'events rangapravesam recital' },
      { icon: 'ri-wallet-3-line', label: 'Finance', url: 'admin/finance', keywords: 'finance revenue payments billing' },
      { icon: 'ri-table-line', label: 'Reports', url: 'admin/reports-advanced', keywords: 'reports export data' },
      { icon: 'ri-message-3-line', label: 'Messages', url: 'admin/messages', keywords: 'messages communication inbox' },
      { icon: 'ri-box-3-line', label: 'Products', url: 'admin/products', keywords: 'products costumes inventory' },
      { icon: 'ri-settings-2-line', label: 'Settings', url: 'admin/school-settings', keywords: 'settings school configuration' },
      { icon: 'ri-calendar-check-line', label: 'Attendance', url: 'admin/school-attendance', keywords: 'attendance check-in' },
      { icon: 'ri-map-pin-2-line', label: 'Locations', url: 'admin/locations', keywords: 'locations studios rooms' },
    ],
    teacher: [
      { icon: 'ri-dashboard-line', label: 'Dashboard', url: 'teacher/dashboard', keywords: 'home overview' },
      { icon: 'ri-calendar-check-line', label: 'Attendance', url: 'teacher/attendance', keywords: 'attendance mark' },
      { icon: 'ri-calendar-2-line', label: 'Calendar', url: 'teacher/calendar', keywords: 'calendar schedule' },
      { icon: 'ri-message-3-line', label: 'Messages', url: 'teacher/messages', keywords: 'messages communication' },
    ],
    student: [
      { icon: 'ri-dashboard-line', label: 'Dashboard', url: 'student/dashboard', keywords: 'home' },
      { icon: 'ri-medal-line', label: 'Report Card', url: 'student/report-card', keywords: 'performance grades score' },
      { icon: 'ri-calendar-2-line', label: 'Calendar', url: 'student/calendar', keywords: 'schedule calendar' },
      { icon: 'ri-calendar-check-line', label: 'Attendance', url: 'student/attendance', keywords: 'attendance' },
      { icon: 'ri-message-3-line', label: 'Messages', url: 'student/messages', keywords: 'messages' },
      { icon: 'ri-wallet-3-line', label: 'Fees', url: 'student/fees', keywords: 'fees payments balance' },
    ],
    parent: [
      { icon: 'ri-dashboard-line', label: 'Dashboard', url: 'parent/dashboard', keywords: 'home' },
      { icon: 'ri-user-star-line', label: 'Child 360°', url: 'parent/child', keywords: 'child student' },
      { icon: 'ri-wallet-3-line', label: 'Family Fees', url: 'parent/fees', keywords: 'fees payments' },
      { icon: 'ri-message-3-line', label: 'Messages', url: 'parent/messages', keywords: 'messages' },
      { icon: 'ri-notification-3-line', label: 'Notifications', url: 'parent/notifications', keywords: 'notifications' },
    ],
  };

  const ENTITY_LABELS = {
    student: 'Students', teacher: 'Teachers', parent: 'Parents',
    class: 'Classes', semester: 'Semesters', location: 'Locations',
    product: 'Products', event: 'Events', invoice: 'Invoices',
    payment: 'Payments', conversation: 'Conversations',
    goal: 'Goals', achievement: 'Achievements', affiliate: 'Affiliates',
    action: 'Quick Actions', page: 'Navigation', recent: 'Recent',
  };

  // ── Recent items (localStorage) ──────────────────────────────────────────

  function getRecent() {
    try { return JSON.parse(localStorage.getItem(RECENT_KEY)) || []; }
    catch { return []; }
  }

  function addRecent(item) {
    try {
      let r = getRecent().filter(x => x.url !== item.url);
      r.unshift({ title: item.title, subtitle: item.subtitle || '', url: item.url, icon: item.icon || 'ri-history-line', type: item.type || 'recent' });
      if (r.length > 10) r = r.slice(0, 10);
      localStorage.setItem(RECENT_KEY, JSON.stringify(r));
    } catch { }
  }

  /** Remove a single recent entry (matched by its URL). */
  function removeRecent(url) {
    try {
      localStorage.setItem(RECENT_KEY, JSON.stringify(getRecent().filter(x => x.url !== url)));
    } catch { }
  }

  /** Drop the whole recent list. */
  function clearRecent() {
    try { localStorage.removeItem(RECENT_KEY); } catch { }
  }

  // ── DOM ──────────────────────────────────────────────────────────────────

  let backdrop, modal, input, results, total = 0;
  let activeIndex = -1, allItems = [];
  let debounceTimer = null;
  let lastQuery = '';

  function buildDOM() {
    backdrop = document.createElement('div');
    backdrop.className = 'cc-backdrop';
    backdrop.addEventListener('click', close);

    modal = document.createElement('div');
    modal.className = 'cc-modal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'Command Center');

    modal.innerHTML = `
      <div class="cc-bar">
        <i class="ri-search-line cc-bar-icon"></i>
        <input class="cc-input" type="text" placeholder="Search anything or type a command…" autocomplete="off" spellcheck="false">
        <button class="cc-close" title="Close (Esc)">Esc</button>
      </div>
      <div class="cc-body">
        <div class="cc-results" role="listbox"></div>
      </div>
      <div class="cc-footer">
        <span class="cc-hint"><kbd>↑</kbd><kbd>↓</kbd> navigate</span>
        <span class="cc-hint"><kbd>↵</kbd> open</span>
        <span class="cc-hint"><kbd>Esc</kbd> close</span>
        <span class="cc-hint-sp">⌘K anywhere</span>
      </div>`;

    document.body.appendChild(backdrop);
    document.body.appendChild(modal);

    input = modal.querySelector('.cc-input');
    results = modal.querySelector('.cc-results');

    input.addEventListener('input', onInput);
    input.addEventListener('keydown', onKey);
    modal.querySelector('.cc-close').addEventListener('click', close);
  }

  // ── Open / close ─────────────────────────────────────────────────────────

  function open() {
    if (!modal) buildDOM();
    backdrop.classList.add('open');
    modal.classList.add('open');
    input.value = '';
    lastQuery = '';
    renderDefault();
    setTimeout(() => input.focus(), 40);
    document.addEventListener('keydown', onGlobalKey);
  }

  function close() {
    if (!modal) return;
    backdrop.classList.remove('open');
    modal.classList.remove('open');
    activeIndex = -1;
    allItems = [];
    document.removeEventListener('keydown', onGlobalKey);
  }

  function isOpen() { return modal && modal.classList.contains('open'); }

  // ── Default view: quick actions + recent ────────────────────────────────

  function renderDefault() {
    const qa = (CFG.quickActions || DEFAULT_QUICK_ACTIONS[ROLE] || []);
    const nav = (CFG.navItems || DEFAULT_NAV[PORTAL] || DEFAULT_NAV[ROLE] || []);
    const rec = getRecent();
    const html = [];

    if (rec.length > 0) {
      html.push(groupWithAction('Recent', 'Clear all', 'clear-recent',
        rec.map(r => itemHTML(r.icon, r.title, r.subtitle, r.url, 'recent', null, true))));
    }

    if (qa.length > 0) {
      html.push(group('Quick Actions', qa.map(a => itemHTML(a.icon, a.label, a.description || '', a.url, 'action'))));
    }

    if (nav.length > 0) {
      html.push(group('Navigation', nav.map(n => itemHTML(n.icon, n.label, '', n.url, 'page'))));
    }

    results.innerHTML = html.join('') || emptyHTML('ri-command-line', 'Start typing to search…');
    wireItems();
  }

  // ── Debounced search input ────────────────────────────────────────────────

  function onInput() {
    const q = input.value.trim();
    if (q === lastQuery) return;
    lastQuery = q;
    clearTimeout(debounceTimer);

    if (q.length < 1) { renderDefault(); return; }

    // Local nav/action filter for instant results
    renderLocalMatches(q);

    // Remote debounced search
    debounceTimer = setTimeout(() => fetchSearch(q), 280);
  }

  function renderLocalMatches(q) {
    const qa = (CFG.quickActions || DEFAULT_QUICK_ACTIONS[ROLE] || []);
    const nav = (CFG.navItems || DEFAULT_NAV[PORTAL] || DEFAULT_NAV[ROLE] || []);
    const ql = q.toLowerCase();

    const matchedQa = qa.filter(a => a.label.toLowerCase().includes(ql) || (a.description || '').toLowerCase().includes(ql));
    const matchedNav = nav.filter(n => n.label.toLowerCase().includes(ql) || n.keywords.toLowerCase().includes(ql));

    const html = [];
    if (matchedQa.length) html.push(group('Quick Actions', matchedQa.map(a => itemHTML(a.icon, a.label, '', a.url, 'action'))));
    if (matchedNav.length) html.push(group('Navigation', matchedNav.map(n => itemHTML(n.icon, n.label, '', n.url, 'page'))));

    if (html.length) {
      results.innerHTML = html.join('') + '<div class="cc-spinner"></div>';
      wireItems();
    } else {
      results.innerHTML = '<div class="cc-spinner"></div>';
    }
  }

  // ── Fetch from backend ────────────────────────────────────────────────────

  function fetchSearch(q) {
    if (input.value.trim() !== q) return; // stale

    const url = CFG.searchUrl + '?q=' + encodeURIComponent(q);

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(r => r.json())
      .then(data => {
        if (input.value.trim() !== q) return; // stale
        renderServerResults(q, data.results || {});
      })
      .catch(() => {
        // Keep local results on error
        const spinner = results.querySelector('.cc-spinner');
        if (spinner) spinner.remove();
      });
  }

  function renderServerResults(q, grouped) {
    const qa = (CFG.quickActions || DEFAULT_QUICK_ACTIONS[ROLE] || []);
    const nav = (CFG.navItems || DEFAULT_NAV[PORTAL] || DEFAULT_NAV[ROLE] || []);
    const ql = q.toLowerCase();

    const matchedQa = qa.filter(a => a.label.toLowerCase().includes(ql));
    const matchedNav = nav.filter(n => n.label.toLowerCase().includes(ql) || n.keywords.toLowerCase().includes(ql));

    const html = [];

    // Local actions first
    if (matchedQa.length) html.push(group('Quick Actions', matchedQa.map(a => itemHTML(a.icon, a.label, '', a.url, 'action'))));
    if (matchedNav.length) html.push(group('Navigation', matchedNav.map(n => itemHTML(n.icon, n.label, '', n.url, 'page'))));

    // Server results grouped
    let serverCount = 0;
    for (const [type, items] of Object.entries(grouped)) {
      if (!items.length) continue;
      serverCount += items.length;
      const label = ENTITY_LABELS[type] || ucFirst(type);
      // tenant_name is only present for super admin (cross-tenant search).
      html.push(group(label, items.map(r => itemHTML(r.icon, r.title, r.subtitle || '', r.url, type, r.tenant_name))));
    }

    if (!html.length) {
      results.innerHTML = emptyHTML('ri-search-line', 'No results for "' + esc(q) + '"');
    } else {
      results.innerHTML = html.join('');
      wireItems();
    }
  }

  // ── Render helpers ────────────────────────────────────────────────────────

  function group(label, itemsHtml) {
    return `<div class="cc-group-hd">${esc(label)}</div>` + itemsHtml.join('');
  }

  /** Group header with a trailing action (used by Recent → "Clear all"). */
  function groupWithAction(label, actionLabel, actionId, itemsHtml) {
    return `<div class="cc-group-hd cc-group-hd-row">
      <span>${esc(label)}</span>
      <button type="button" class="cc-group-action" data-action="${esc(actionId)}">${esc(actionLabel)}</button>
    </div>` + itemsHtml.join('');
  }

  /**
   * @param removable when true a per-item remove (×) control is rendered.
   *        Only recent entries are removable — quick actions and nav are not.
   */
  function itemHTML(icon, title, subtitle, url, type, tenant, removable) {
    const absUrl = url.startsWith('http') ? url : BASE + '/' + url.replace(/^\//, '');
    return `<a class="cc-item" href="${esc(absUrl)}" data-type="${esc(type)}" data-url="${esc(absUrl)}" data-title="${esc(title)}" data-subtitle="${esc(subtitle || '')}" data-icon="${esc(icon || '')}" role="option">
      <span class="cc-item-icon"><i class="${esc(icon)}"></i></span>
      <span class="cc-item-text">
        <span class="cc-item-title">${esc(title)}</span>
        ${subtitle ? `<span class="cc-item-sub">${esc(subtitle)}</span>` : ''}
        ${tenant ? `<span class="cc-item-tenant"><i class="ri-building-4-line"></i>${esc(tenant)}</span>` : ''}
      </span>
      ${removable ? `<button type="button" class="cc-item-del" data-del-url="${esc(absUrl)}" title="Remove from recent" aria-label="Remove ${esc(title)} from recent"><i class="ri-close-line"></i></button>` : ''}
      <span class="cc-item-enter"><i class="ri-corner-down-left-line"></i></span>
    </a>`;
  }

  function emptyHTML(icon, msg) {
    return `<div class="cc-empty"><i class="${esc(icon)}"></i>${esc(msg)}</div>`;
  }

  function wireItems() {
    allItems = Array.from(results.querySelectorAll('.cc-item'));
    activeIndex = -1;
    allItems.forEach((el, i) => {
      el.addEventListener('mouseenter', () => setActive(i));
      el.addEventListener('click', (e) => { e.preventDefault(); navigate(el); });
    });

    // Per-item remove. The button sits inside the <a>, so stop the event before
    // the anchor's own click handler can navigate.
    results.querySelectorAll('.cc-item-del').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        removeRecent(btn.getAttribute('data-del-url'));
        renderDefault();          // re-render; drops the row and re-indexes
        input && input.focus();
      });
    });

    // "Clear all" in the Recent group header.
    const clearBtn = results.querySelector('.cc-group-action[data-action="clear-recent"]');
    if (clearBtn) {
      clearBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        clearRecent();
        renderDefault();
        input && input.focus();
      });
    }
  }

  // ── Keyboard navigation ───────────────────────────────────────────────────

  function onKey(e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); setActive(Math.min(activeIndex + 1, allItems.length - 1)); }
    if (e.key === 'ArrowUp') { e.preventDefault(); setActive(Math.max(activeIndex - 1, 0)); }
    if (e.key === 'Enter') { e.preventDefault(); const el = allItems[activeIndex]; if (el) navigate(el); }
    if (e.key === 'Escape') { close(); }

    // Delete removes the highlighted recent entry. Scoped to an empty search
    // box so it can never interfere with editing the query.
    if (e.key === 'Delete' && input && input.value === '') {
      const el = allItems[activeIndex];
      const del = el && el.querySelector('.cc-item-del');
      if (del) {
        e.preventDefault();
        const keepIndex = activeIndex;
        removeRecent(del.getAttribute('data-del-url'));
        renderDefault();
        setActive(Math.min(keepIndex, allItems.length - 1));
      }
    }
  }

  function onGlobalKey(e) {
    if (e.key === 'Escape' && isOpen()) { e.preventDefault(); close(); }
  }

  function setActive(idx) {
    allItems.forEach(el => el.classList.remove('cc-active'));
    activeIndex = idx;
    if (allItems[idx]) {
      allItems[idx].classList.add('cc-active');
      allItems[idx].scrollIntoView({ block: 'nearest' });
    }
  }

  function navigate(el) {
    const url = el.dataset.url;
    const title = el.dataset.title;
    const subtitle = el.dataset.subtitle;
    const icon = el.dataset.icon;
    const type = el.dataset.type;

    if (type !== 'action' && type !== 'page') {
      addRecent({ url, title, subtitle, icon, type });
    }
    close();
    window.location.href = url;
  }

  // ── Helpers ───────────────────────────────────────────────────────────────

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function ucFirst(s) { return s ? s.charAt(0).toUpperCase() + s.slice(1) : ''; }

  // ── Global ⌘K / Ctrl+K shortcut ─────────────────────────────────────────

  document.addEventListener('keydown', function (e) {
    const isMac = navigator.platform.toUpperCase().includes('MAC');
    const isCombo = isMac ? (e.metaKey && e.key === 'k') : (e.ctrlKey && e.key === 'k');
    if (isCombo) {
      e.preventDefault();
      isOpen() ? close() : open();
    }
  });

  // ── Wire topbar trigger button (#saasSearchBtn) ───────────────────────────

  function wireTriggers() {
    const btn = document.getElementById('saasSearchBtn');
    if (btn) {
      btn.addEventListener('click', function (e) { e.preventDefault(); open(); });
    }
    // Also wire any data-cc-open buttons (for parent portal which has no saas topbar)
    document.querySelectorAll('[data-cc-open]').forEach(el => {
      el.addEventListener('click', function (e) { e.preventDefault(); open(); });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', wireTriggers);
  } else {
    wireTriggers();
  }

  // Expose for manual open (e.g. onboarding hints)
  window.NatoCC = { open, close };

})();
