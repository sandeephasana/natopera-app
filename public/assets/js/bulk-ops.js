/**
 * Bulk Operations UI — E013.1 §1–§4.
 *
 * Drives any list that includes partials/productivity_toolbar:
 *   - row selection (page / all / clear) with a live count
 *   - a confirmation modal stating operation, count and real-world impact
 *   - progress + per-row errors, reported from the server's own tally
 *
 * It owns NO business logic. Every action posts to admin/bulk/run and renders
 * whatever BulkOperationService reports back, so permissions, tenant scoping,
 * feature flags and the 500-record cap stay server-side.
 *
 * Selection is kept as a Set of ids so "select all" survives paging.
 */
(function () {
  'use strict';

  const bar = document.querySelector('.pt-bar');
  if (!bar) return;

  const RUN_URL    = bar.dataset.ptRun;
  const EXPORT_URL = bar.dataset.ptExport || '';
  const ENTITY     = bar.dataset.ptEntity || 'student';
  const FORMS      = safeJSON(bar.dataset.ptForms, {});
  const IMPACT     = safeJSON(bar.dataset.ptImpact, {});

  const selected = new Set();
  let modal, backdrop;

  function safeJSON(s, fallback) { try { return JSON.parse(s); } catch { return fallback; } }
  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  // ── Selection ──────────────────────────────────────────────────────────
  const rowBoxes = () => Array.from(document.querySelectorAll('[data-pt-id]'));
  const headBox  = () => document.querySelector('[data-pt-all]');

  // Table rows and card grids both opt in to the selected highlight.
  function syncRow(cb) {
    const row = cb.closest('tr, [data-pt-row]');
    if (row) row.classList.toggle('pt-row-on', cb.checked);
  }

  function refresh() {
    const n     = selected.size;
    const selEl = bar.querySelector('.pt-sel');
    const btn   = bar.querySelector('[data-pt-menu-btn]');

    selEl.hidden = n === 0;
    bar.querySelector('[data-pt-count]').textContent = n;
    if (btn) btn.disabled = n === 0;

    // Header checkbox reflects the current page only.
    const boxes = rowBoxes();
    const onPage = boxes.filter(b => selected.has(b.dataset.ptId)).length;
    const head = headBox();
    if (head) {
      head.checked = boxes.length > 0 && onPage === boxes.length;
      head.indeterminate = onPage > 0 && onPage < boxes.length;
    }
  }

  function wireRows() {
    rowBoxes().forEach(cb => {
      cb.checked = selected.has(cb.dataset.ptId);
      syncRow(cb);
      cb.addEventListener('change', () => {
        cb.checked ? selected.add(cb.dataset.ptId) : selected.delete(cb.dataset.ptId);
        syncRow(cb);
        refresh();
      });
    });
    const head = headBox();
    if (head) {
      head.addEventListener('change', () => {
        rowBoxes().forEach(cb => {
          cb.checked = head.checked;
          cb.checked ? selected.add(cb.dataset.ptId) : selected.delete(cb.dataset.ptId);
          syncRow(cb);
        });
        refresh();
      });
    }
  }

  bar.querySelector('[data-pt-select-page]')?.addEventListener('click', () => {
    rowBoxes().forEach(cb => { cb.checked = true; selected.add(cb.dataset.ptId); syncRow(cb); });
    refresh();
  });

  // "Select all" = every id matching the current filter, not just this page.
  bar.querySelector('[data-pt-select-all]')?.addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    const prev = btn.innerHTML;
    btn.innerHTML = '<span class="pt-spin"></span>';
    try {
      const url = new URL(window.location.href);
      url.searchParams.set('ids_only', '1');
      const res  = await fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const data = await res.json();
      (data.ids || []).forEach(id => selected.add(String(id)));
      rowBoxes().forEach(cb => { cb.checked = selected.has(cb.dataset.ptId); syncRow(cb); });
      refresh();
    } catch { alert('Could not select all records. Please try again.'); }
    btn.innerHTML = prev;
  });

  bar.querySelector('[data-pt-clear]')?.addEventListener('click', () => {
    selected.clear();
    rowBoxes().forEach(cb => { cb.checked = false; syncRow(cb); });
    refresh();
  });

  bar.querySelector('[data-pt-refresh]')?.addEventListener('click', () => window.location.reload());

  // ── Dropdown ───────────────────────────────────────────────────────────
  const menu = bar.querySelector('[data-pt-menu]');
  bar.querySelector('[data-pt-menu-btn]')?.addEventListener('click', (e) => {
    e.stopPropagation();
    menu.hidden = !menu.hidden;
  });
  document.addEventListener('click', () => { if (menu) menu.hidden = true; });
  menu?.addEventListener('click', e => e.stopPropagation());

  menu?.querySelectorAll('[data-pt-op]').forEach(item => {
    item.addEventListener('click', () => {
      menu.hidden = true;
      openConfirm(item.dataset.ptOp, item.dataset.ptLabel, item.dataset.ptStatus || null);
    });
  });

  bar.querySelector('[data-pt-export-btn]')?.addEventListener('click', () => {
    menu.hidden = true;
    exportSelected();
  });

  // ── E013.5 §2 Bulk Reports ──────────────────────────────────────────────
  // Same "plain form POST" reasoning as exportSelected(): the endpoint streams
  // a file, which fetch() cannot hand to the browser as a download.
  menu?.querySelectorAll('[data-pt-report]').forEach(item => {
    item.addEventListener('click', () => {
      menu.hidden = true;
      generateReport(item.dataset.ptReport, item.dataset.ptFormat);
    });
  });

  // ── E013.4 §2 Batch Communication ──────────────────────────────────────
  // Reuses the same modal + progress shell; only the endpoint differs. All
  // recipient resolution and sending stays server-side.
  menu?.querySelectorAll('[data-pt-batch]').forEach(item => {
    item.addEventListener('click', () => {
      menu.hidden = true;
      openBatchCompose(item.dataset.ptBatch, item.dataset.ptLabel);
    });
  });

  async function openBatchCompose(scope, label) {
    if (!selected.size) return;
    if (!backdrop) buildModal();

    const n = selected.size;
    modal.querySelector('[data-pt-title]').textContent = label;
    modal.querySelector('[data-pt-body]').innerHTML = `
      <div class="pt-summary">
        <span class="pt-summary-ic"><i class="ri-mail-send-line"></i></span>
        <div>
          <div class="pt-summary-op">${esc(label)}</div>
          <div class="pt-summary-impact" data-pt-reach>Checking who this reaches…</div>
        </div>
      </div>
      <form data-pt-form>
        <div class="pt-fld"><label>Subject <span class="pt-req">*</span></label>
          <input type="text" name="title" maxlength="140"></div>
        <div class="pt-fld"><label>Message <span class="pt-req">*</span></label>
          <textarea name="body"></textarea></div>
      </form>`;
    modal.querySelector('[data-pt-foot]').innerHTML = `
      <button type="button" class="ds-btn ds-btn-ghost ds-btn-sm" data-pt-cancel>Cancel</button>
      <button type="button" class="ds-btn ds-btn-sm" data-pt-go disabled>Send</button>`;
    modal.querySelector('[data-pt-cancel]').addEventListener('click', close);
    backdrop.classList.add('open');

    // Ask the server who this actually reaches — never guess from the selection.
    const go = modal.querySelector('[data-pt-go]');
    const reach = modal.querySelector('[data-pt-reach]');
    try {
      const body = new FormData();
      body.append('scope', scope);
      selected.forEach(id => body.append('ids[]', id));
      const res  = await fetch(bar.dataset.ptBatchPreview, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const data = await res.json();
      if (data.ok && data.count > 0) {
        reach.textContent = `Will notify ${data.count} recipient${data.count === 1 ? '' : 's'} (from ${n} selected).`;
        go.disabled = false;
        go.textContent = `Send to ${data.count}`;
        go.addEventListener('click', () => sendBatch(scope, label, data.count));
      } else {
        reach.textContent = data.error || 'This reaches nobody right now.';
      }
    } catch {
      reach.textContent = 'Could not work out the recipients. Please try again.';
    }
  }

  async function sendBatch(scope, label, count) {
    const form = modal.querySelector('[data-pt-form]');
    const title = form.querySelector('[name="title"]').value.trim();
    const text  = form.querySelector('[name="body"]').value.trim();
    if (!title || !text) { alert('Please fill in: Subject, Message'); return; }

    const body = new FormData();
    body.append('scope', scope);
    body.append('title', title);
    body.append('body', text);
    selected.forEach(id => body.append('ids[]', id));

    modal.querySelector('[data-pt-foot]').innerHTML = '';
    modal.querySelector('[data-pt-body]').innerHTML = `
      <div class="pt-summary">
        <span class="pt-summary-ic"><i class="ri-loader-4-line"></i></span>
        <div><div class="pt-summary-op">${esc(label)}</div>
             <div class="pt-summary-impact">Sending to ${count}…</div></div>
      </div>
      <div class="pt-prog-bar"><div class="pt-prog-fill" style="width:45%"></div></div>`;

    let data;
    try {
      const res = await fetch(bar.dataset.ptBatchSend, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      data = await res.json();
    } catch {
      data = { ok: false, sent: 0, message: 'Network error — nothing was sent.' };
    }
    renderResult(label, count, { success: data.sent || 0, failed: data.ok ? 0 : count, errors: data.ok ? [] : [data.message], message: data.message });
  }

  // ── Confirmation modal (§3) ────────────────────────────────────────────
  function buildModal() {
    backdrop = document.createElement('div');
    backdrop.className = 'pt-backdrop';
    backdrop.innerHTML = `
      <div class="pt-modal" role="dialog" aria-modal="true">
        <div class="pt-modal-hd">
          <h3 data-pt-title>Confirm</h3>
          <button type="button" class="pt-close" data-pt-x aria-label="Close">&times;</button>
        </div>
        <div class="pt-modal-bd" data-pt-body></div>
        <div class="pt-modal-ft" data-pt-foot></div>
      </div>`;
    document.body.appendChild(backdrop);
    modal = backdrop.querySelector('.pt-modal');
    backdrop.addEventListener('click', e => { if (e.target === backdrop) close(); });
    backdrop.querySelector('[data-pt-x]').addEventListener('click', close);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
  }
  function close() { if (backdrop) backdrop.classList.remove('open'); }

  function openConfirm(op, label, status) {
    if (!selected.size) return;
    if (!backdrop) buildModal();

    const n      = selected.size;
    const fields = FORMS[op] || [];
    const impact = IMPACT[op] || 'This will update every selected record.';

    modal.querySelector('[data-pt-title]').textContent = label;
    modal.querySelector('[data-pt-body]').innerHTML = `
      <div class="pt-summary">
        <span class="pt-summary-ic"><i class="ri-stack-line"></i></span>
        <div>
          <div class="pt-summary-op">${esc(label)} — ${n} ${esc(ENTITY)}${n === 1 ? '' : 's'}</div>
          <div class="pt-summary-impact">${esc(impact)}</div>
        </div>
      </div>
      <form data-pt-form>${fields.map(fieldHTML).join('')}</form>`;

    modal.querySelector('[data-pt-foot]').innerHTML = `
      <button type="button" class="ds-btn ds-btn-ghost ds-btn-sm" data-pt-cancel>Cancel</button>
      <button type="button" class="ds-btn ds-btn-sm" data-pt-go>Confirm — ${n} record${n === 1 ? '' : 's'}</button>`;
    modal.querySelector('[data-pt-cancel]').addEventListener('click', close);
    modal.querySelector('[data-pt-go]').addEventListener('click', () => execute(op, label, status));

    loadPickers();
    backdrop.classList.add('open');
  }

  function fieldHTML(f) {
    const [name, type, label, required] = f;
    const req = required ? ' <span class="pt-req">*</span>' : '';
    if (type === 'textarea') {
      return `<div class="pt-fld"><label>${esc(label)}${req}</label><textarea name="${esc(name)}"></textarea></div>`;
    }
    if (type === 'select-product' || type === 'select-event') {
      return `<div class="pt-fld"><label>${esc(label)}${req}</label>
        <select name="${esc(name)}" data-pt-picker="${type === 'select-product' ? 'products' : 'events'}">
          <option value="">Loading…</option></select></div>`;
    }
    return `<div class="pt-fld"><label>${esc(label)}${req}</label><input type="${esc(type)}" name="${esc(name)}"></div>`;
  }

  /** Product/Event pickers reuse the calendar's existing tenant-scoped endpoints. */
  async function loadPickers() {
    const urls = { products: bar.dataset.ptProducts, events: bar.dataset.ptEvents };
    for (const sel of modal.querySelectorAll('[data-pt-picker]')) {
      const kind = sel.dataset.ptPicker;
      const url  = urls[kind];
      if (!url) { sel.innerHTML = '<option value="">Unavailable</option>'; continue; }
      try {
        const res  = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        const list = data[kind] || [];
        sel.innerHTML = list.length
          ? '<option value="">Select…</option>' +
            list.map(o => `<option value="${esc(o.id)}">${esc(o.name)}</option>`).join('')
          : '<option value="">None available</option>';
      } catch {
        sel.innerHTML = '<option value="">Could not load — try again</option>';
      }
    }
  }

  // ── Execute + progress (§4) ────────────────────────────────────────────
  async function execute(op, label, status) {
    const form = modal.querySelector('[data-pt-form]');
    const body = new FormData();
    body.append('operation', op);
    body.append('entity_type', ENTITY);
    selected.forEach(id => body.append('ids[]', id));
    if (status) body.append('status', status);

    if (form) {
      for (const el of form.querySelectorAll('input,select,textarea')) {
        if (el.name) body.append(el.name, el.value);
      }
      // Client-side required check mirrors the server's — the server still decides.
      const missing = (FORMS[op] || []).filter(f => f[3] && !form.querySelector(`[name="${f[0]}"]`)?.value.trim());
      if (missing.length) {
        alert('Please fill in: ' + missing.map(f => f[2]).join(', '));
        return;
      }
    }

    const total = selected.size;
    modal.querySelector('[data-pt-foot]').innerHTML = '';
    modal.querySelector('[data-pt-body]').innerHTML = `
      <div class="pt-summary">
        <span class="pt-summary-ic"><i class="ri-loader-4-line"></i></span>
        <div><div class="pt-summary-op">${esc(label)}</div>
             <div class="pt-summary-impact">Processing ${total} record${total === 1 ? '' : 's'}…</div></div>
      </div>
      <div class="pt-prog-bar"><div class="pt-prog-fill" data-pt-fill style="width:35%"></div></div>`;

    let data;
    try {
      const res = await fetch(RUN_URL, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      data = await res.json();
    } catch (e) {
      data = { ok: false, success: 0, failed: total, errors: ['Network error — nothing was changed.'], message: 'Request failed.' };
    }
    renderResult(label, total, data);
  }

  function renderResult(label, total, data) {
    const ok      = Number(data.success || 0);
    const failed  = Number(data.failed || 0);
    // Anything the server neither completed nor failed was skipped (e.g. a
    // student with no outstanding balance on a payment reminder).
    const skipped = Math.max(0, total - ok - failed);
    const errors  = data.errors || [];

    const fill = modal.querySelector('[data-pt-fill]');
    if (fill) {
      fill.style.width = '100%';
      fill.classList.add(ok === 0 ? 'bad' : 'done');
    }

    modal.querySelector('[data-pt-body]').innerHTML = `
      <div class="pt-summary">
        <span class="pt-summary-ic" style="background:var(--${ok === 0 ? 'color-danger' : 'color-success'});">
          <i class="ri-${ok === 0 ? 'error-warning' : 'check'}-line"></i>
        </span>
        <div><div class="pt-summary-op">${esc(label)}</div>
             <div class="pt-summary-impact">${esc(data.message || '')}</div></div>
      </div>
      <div class="pt-prog-bar"><div class="pt-prog-fill ${ok === 0 ? 'bad' : 'done'}" style="width:100%"></div></div>
      <div class="pt-stats">
        <div class="pt-stat"><div class="pt-stat-n">${total}</div><div class="pt-stat-l">Processed</div></div>
        <div class="pt-stat ok"><div class="pt-stat-n">${ok}</div><div class="pt-stat-l">Successful</div></div>
        <div class="pt-stat bad"><div class="pt-stat-n">${failed}</div><div class="pt-stat-l">Failed</div></div>
        <div class="pt-stat skip"><div class="pt-stat-n">${skipped}</div><div class="pt-stat-l">Skipped</div></div>
      </div>
      ${errors.length ? `<p class="pt-errs-hd">Row errors (the rest still went through)</p>
        <div class="pt-errs">${errors.map(e => `<div class="pt-err"><i class="ri-error-warning-line"></i><span>${esc(e)}</span></div>`).join('')}</div>` : ''}`;

    modal.querySelector('[data-pt-foot]').innerHTML =
      `<button type="button" class="ds-btn ds-btn-sm" data-pt-done>Done</button>`;
    modal.querySelector('[data-pt-done]').addEventListener('click', () => {
      close();
      // Only reload when something actually changed.
      if (ok > 0) window.location.reload();
    });
  }

  // ── Export selected ────────────────────────────────────────────────────
  function exportSelected() {
    if (!selected.size || !EXPORT_URL) return;
    // A normal form POST so the browser handles the file download.
    const f = document.createElement('form');
    f.method = 'POST';
    f.action = EXPORT_URL;
    f.style.display = 'none';
    const add = (k, v) => { const i = document.createElement('input'); i.name = k; i.value = v; f.appendChild(i); };
    add('entity_type', ENTITY);
    selected.forEach(id => add('ids[]', id));
    document.body.appendChild(f);
    f.submit();
    f.remove();
  }

  function generateReport(key, format) {
    if (!selected.size) return;
    const base = bar.dataset.ptReportBase;
    if (!base) return;
    const f = document.createElement('form');
    f.method = 'POST';
    f.action = base + '/generate/' + key + '/' + format;
    f.target = '_blank';
    f.style.display = 'none';
    const add = (k, v) => { const i = document.createElement('input'); i.name = k; i.value = v; f.appendChild(i); };
    selected.forEach(id => add('ids[]', id));
    document.body.appendChild(f);
    f.submit();
    f.remove();
  }

  // ── Init ───────────────────────────────────────────────────────────────
  wireRows();
  refresh();
  const totalEl = bar.querySelector('[data-pt-total]');
  if (totalEl && window.PT_TOTAL != null) totalEl.textContent = '(' + window.PT_TOTAL + ')';
})();
