/**
 * Scheduled Operations — E013.5 §1.
 *
 * No business logic here: every button posts to Admin\ScheduledOpsController,
 * which delegates entirely to ScheduledOperationService.
 */
(function () {
  'use strict';

  const root = document.querySelector('.so');
  if (!root) return;

  async function post(url, payload) {
    const body = new FormData();
    Object.entries(payload || {}).forEach(([k, v]) => body.append(k, v));
    const res = await fetch(url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    return res.json().catch(() => ({ ok: false, error: 'The server did not respond as expected.' }));
  }

  // Frequency picker shows only the field its own frequency uses.
  root.querySelectorAll('[data-so-freq]').forEach(sel => {
    sel.addEventListener('change', () => {
      const card = sel.closest('[data-so-card]');
      const dow = card.querySelector('[data-so-dow]');
      const dom = card.querySelector('[data-so-dom]');
      if (dow) dow.style.display = sel.value === 'weekly' ? 'inline-block' : 'none';
      if (dom) dom.style.display = sel.value === 'monthly' ? 'inline-block' : 'none';
    });
  });

  root.querySelectorAll('[data-so-toggle]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.id;
      const key = btn.dataset.key;
      if (!id || id === '0') {
        // No schedule saved yet: save one first (enabled), then it exists to toggle.
        const card = btn.closest('[data-so-card]');
        const form = card.querySelector('[data-so-form]');
        const fd = form ? Object.fromEntries(new FormData(form).entries()) : {};
        fd.enabled = 1;
        const r = await post(`${root.dataset.base || ''}/admin/scheduled-ops/save/${key}`, fd);
        r.ok ? window.location.reload() : alert(r.error || 'Could not save the schedule.');
        return;
      }
      const r = await post(`/admin/scheduled-ops/toggle/${id}`, {});
      r.ok ? window.location.reload() : alert(r.error || 'Could not update the schedule.');
    });
  });

  root.querySelectorAll('[data-so-save]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const key = btn.dataset.key;
      const card = btn.closest('[data-so-card]');
      const form = card.querySelector('[data-so-form]');
      const fd = Object.fromEntries(new FormData(form).entries());
      const r = await post(`/admin/scheduled-ops/save/${key}`, fd);
      r.ok ? window.location.reload() : alert(r.error || 'Could not save the schedule.');
    });
  });

  root.querySelectorAll('[data-so-run]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const key = btn.dataset.key;
      if (!confirm('Run "' + key.replace(/_/g, ' ') + '" right now, for real recipients?')) return;
      btn.disabled = true;
      const prev = btn.innerHTML;
      btn.innerHTML = '<span class="pt-spin"></span> Running…';
      const r = await post(`/admin/scheduled-ops/run-now/${key}`, {});
      alert(r.message || r.error || 'Done.');
      btn.disabled = false;
      btn.innerHTML = prev;
      window.location.reload();
    });
  });
})();
