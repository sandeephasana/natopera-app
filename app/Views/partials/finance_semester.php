<?php
/**
 * Shared semester-switch behaviour for the Finance Center (V3.1.000).
 *
 * Included by BOTH admin/invoices/index.php and admin/payments/index.php so the
 * two pages can never drift. It re-requests the CURRENT page with the chosen
 * semester_id and swaps only the KPI + table regions — so there is no full page
 * reload, and no second copy of the query/filter logic: the server renders it
 * through the same controller action the page already uses.
 *
 * Expects the host page to provide #fcSemester, #fcKpis and #fcTable.
 * Optional: #fcNote — heading text that depends on the semester (V5.9.625).
 */
?>
<script>
(function () {
  const sel  = document.getElementById('fcSemester');
  const kpis = document.getElementById('fcKpis');
  const tbl  = document.getElementById('fcTable');
  if (!sel || !kpis || !tbl) return;

  const SKEL = '<div class="ui-skeleton ui-skeleton-line"></div>'.repeat(4);

  sel.addEventListener('change', function () {
    const url = new URL(window.location.href);
    url.searchParams.set('semester_id', sel.value);
    url.searchParams.delete('page');            // a new scope starts at page 1

    kpis.classList.add('fc-loading');
    tbl.classList.add('fc-loading');
    const prevTable = tbl.innerHTML;
    tbl.innerHTML = '<div style="padding:22px;">' + SKEL + '</div>';

    fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(r => r.text())
      .then(html => {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const k = doc.getElementById('fcKpis');
        const t = doc.getElementById('fcTable');
        if (!k || !t) { tbl.innerHTML = prevTable; return; }
        kpis.innerHTML = k.innerHTML;
        tbl.innerHTML  = t.innerHTML;
        const note = document.getElementById('fcNote'), n = doc.getElementById('fcNote');
        if (note && n) note.innerHTML = n.innerHTML;

        // Keep the URL, the filter form and the browser history in step, so a
        // refresh or a subsequent filter submit stays on the chosen semester.
        window.history.replaceState({}, '', url.toString());
        const hidden = document.getElementById('fcSemesterHidden');
        if (hidden) hidden.value = sel.value;

        // Re-arm anything the swapped markup depends on.
        if (window.UI && typeof window.UI.enhance === 'function') window.UI.enhance(tbl);
        if (window.UI && typeof window.UI.toast === 'function') {
          window.UI.toast('Updated — ' + sel.options[sel.selectedIndex].text, { type: 'info', duration: 2000 });
        }
      })
      .catch(() => {
        tbl.innerHTML = prevTable;
        if (window.UI) window.UI.toast('Could not load that semester', { type: 'err' });
      })
      .finally(() => {
        kpis.classList.remove('fc-loading');
        tbl.classList.remove('fc-loading');
      });
  });
})();
</script>
