/**
 * Saved Views — E013.4 §1.
 *
 * A saved view is a NAMED SET OF FILTERS for one module, nothing more: applying
 * one is just a link to the module's own list URL. No filtering, scoping or
 * permission logic lives here — SavedViewService owns all of it, including the
 * per-module whitelist of filter keys.
 *
 * Deliberately separate from bulk-ops.js: screens like the Task Center have
 * filters worth saving but no row selection, and bulk-ops.js bails out when
 * there is no .pt-bar.
 */
(function () {
  'use strict';

  const bar = document.querySelector('[data-pt-views]');
  if (!bar) return;

  const MODULE   = bar.dataset.ptViewModule;
  const SAVE_URL = bar.dataset.ptViewSave;
  const BASE_URL = SAVE_URL.replace(/\/save$/, '');
  const FILTERS  = safeJSON(bar.dataset.ptViewFilters, {});

  function safeJSON(s, fallback) { try { return JSON.parse(s); } catch { return fallback; } }

  async function post(url, payload) {
    const body = new FormData();
    Object.entries(payload || {}).forEach(([k, v]) => body.append(k, v));
    const res = await fetch(url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    return res.json().catch(() => ({ ok: false, error: 'The server did not respond as expected.' }));
  }

  // Reload rather than patch the DOM: pinning and default reorder the bar, and
  // the server is the only thing that knows the resulting order.
  function done(r) {
    if (r && r.ok === false) { alert(r.error || 'That did not work.'); return; }
    window.location.reload();
  }

  // ── Save the filters currently on screen ────────────────────────────────
  bar.querySelector('[data-pt-view-new]')?.addEventListener('click', async () => {
    if (!Object.keys(FILTERS).length) {
      alert('Set at least one filter first, then save it as a view.');
      return;
    }
    const name = prompt('Name this view:');
    if (!name || !name.trim()) return;

    const payload = { module: MODULE, name: name.trim() };
    Object.entries(FILTERS).forEach(([k, v]) => { payload['filters[' + k + ']'] = v; });
    done(await post(SAVE_URL, payload));
  });

  // ── Per-view menu ───────────────────────────────────────────────────────
  let openMenu = null;
  const closeMenu = () => { openMenu?.remove(); openMenu = null; };
  document.addEventListener('click', closeMenu);

  bar.querySelectorAll('[data-pt-view-menu]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const wasOpen = openMenu?.dataset.forView === btn.dataset.ptViewMenu;
      closeMenu();
      if (wasOpen) return;

      const id        = btn.dataset.ptViewMenu;
      const name      = btn.dataset.ptViewName;
      const isPinned  = btn.dataset.ptViewPinned  === '1';
      const isDefault = btn.dataset.ptViewDefault === '1';

      const menu = document.createElement('div');
      menu.className = 'pt-dd-menu pt-view-menu';
      menu.dataset.forView = id;
      menu.innerHTML =
        '<button type="button" class="pt-dd-item" data-act="rename"><i class="ri-edit-line"></i> Rename</button>' +
        '<button type="button" class="pt-dd-item" data-act="pin"><i class="ri-pushpin-line"></i> ' +
          (isPinned ? 'Unpin' : 'Pin to top') + '</button>' +
        '<button type="button" class="pt-dd-item" data-act="default"><i class="ri-star-line"></i> ' +
          (isDefault ? 'Clear default' : 'Make default') + '</button>' +
        '<div class="pt-dd-sep"></div>' +
        '<button type="button" class="pt-dd-item pt-dd-danger" data-act="delete"><i class="ri-delete-bin-line"></i> Delete</button>';
      menu.addEventListener('click', ev => ev.stopPropagation());

      menu.querySelector('[data-act="rename"]').addEventListener('click', async () => {
        const next = prompt('Rename view:', name);
        closeMenu();
        if (!next || !next.trim() || next.trim() === name) return;
        done(await post(BASE_URL + '/rename/' + id, { name: next.trim() }));
      });
      menu.querySelector('[data-act="pin"]').addEventListener('click', async () => {
        closeMenu(); done(await post(BASE_URL + '/pin/' + id, {}));
      });
      menu.querySelector('[data-act="default"]').addEventListener('click', async () => {
        closeMenu(); done(await post(BASE_URL + '/default/' + id, {}));
      });
      menu.querySelector('[data-act="delete"]').addEventListener('click', async () => {
        closeMenu();
        // Worth spelling out: people expect "delete view" to be reversible-ish,
        // and the reassurance is that no records are involved either way.
        if (!confirm('Delete the view "' + name + '"?\n\nOnly the saved filter set is removed — no records are affected.')) return;
        done(await post(BASE_URL + '/delete/' + id, {}));
      });

      btn.closest('.pt-view').appendChild(menu);
      openMenu = menu;
    });
  });
})();
