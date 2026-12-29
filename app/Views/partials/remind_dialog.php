<?php
/**
 * V3.4.001 — "Send Payment Reminders" dialog, shared by every screen that offers
 * a bulk reminder (admin/invoices, admin/product-rentals). Recipients are shown
 * FIRST, the send button second; the POST goes to $rmd['action'] and the server
 * re-reads the recipient set — nothing in this form is trusted for who gets mail.
 *
 * V3.4.002 — recipients are chosen with checkboxes (all ticked by default, plus
 * Select all). The tiles, the no-parent-email warning and the Send button follow
 * the selection live; the server narrows ITS OWN recipient set to the posted
 * ids (`student_ids[]`, with `selected_only=1` marking a checkbox form), so an
 * id that is not a legitimate recipient is ignored and an empty selection sends
 * nothing.
 *
 * Render with:  <?= view('partials/remind_dialog', ['rmd' => [...]]) ?>
 * and open with rmdOpen() from any button on the page.
 *
 * $rmd keys:
 *   students    list of ['student_id','student_name','parent_email','due','invoices', 'items'?[]]
 *   summary     PaymentReminderService::summary() — students, invoices, due, no_email
 *   action      POST URL                      hidden     ['field' => 'value', …]
 *   scopePrefix e.g. 'Semester:'              scopeLabel e.g. the semester name
 *   scopeNote   optional trailing text        note       sentence under the list
 *   emailReady  bool                          lastSent   ?['created_at','actor_name','description']
 *   link        optional ['url' => …, 'text' => …]
 * Self-contained: own overlay, tokens from the global theme (no page CSS needed).
 */
$rmd      = $rmd ?? [];
$students = $rmd['students'] ?? [];
$sum      = $rmd['summary']  ?? ['students' => count($students), 'invoices' => 0, 'due' => 0.0, 'no_email' => 0];
$n        = (int) ($sum['students'] ?? 0);
if ($n < 1) { return; }
?>
<style>
.rmd-overlay { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 20px; }
.rmd-overlay.show { display: flex; }
.rmd-card { background: var(--bg-card, #fff); color: var(--text-primary, #111111); border: 1px solid var(--border-color, #e5e7eb); border-radius: 24px; padding: 28px; width: 100%; max-width: 580px; max-height: calc(100vh - 40px); overflow-y: auto; box-shadow: 0 24px 80px rgba(0,0,0,0.3); font-family: inherit; }
.rmd-hd { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; border-bottom: 1px solid var(--border-color, #e5e7eb); padding-bottom: 12px; }
.rmd-hd h3 { font-size: 20px; font-weight: 900; margin: 0; display: flex; align-items: center; gap: 8px; }
.rmd-hd h3 i { color: var(--accent, #0ea5e9); }
.rmd-x { background: none; border: none; font-size: 22px; color: var(--text-secondary, #666); cursor: pointer; border-radius: 8px; padding: 4px; display: flex; }
.rmd-x:hover { color: var(--text-primary, #111111); background: var(--bg-card-2, #f8fafc); }
.rmd-scope { display: flex; align-items: center; gap: 8px; font-size: 15px; font-weight: 700; color: var(--text-secondary, #666); margin-bottom: 14px; flex-wrap: wrap; }
.rmd-scope strong { color: var(--text-primary, #111111); }
.rmd-kpis { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 12px; }
.rmd-kpi { background: var(--bg-card-2, #f8fafc); border: 1px solid var(--border-color, #e5e7eb); border-radius: 14px; padding: 10px 12px; }
.rmd-kpi b { display: block; font-size: 20px; font-weight: 900; line-height: 1.1; }
.rmd-kpi.due b { color: #dc2626; }
.rmd-kpi span { font-size: 12.5px; font-weight: 800; color: var(--text-secondary, #666); text-transform: uppercase; letter-spacing: .5px; }
.rmd-list-hd { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 14px; border: 1px solid var(--border-color, #e5e7eb); border-bottom: none; border-radius: 14px 14px 0 0; background: var(--bg-card-2, #f8fafc); font-size: 14.5px; font-weight: 800; }
.rmd-list-hd label { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; margin: 0; }
.rmd-list-hd .c { font-weight: 700; color: var(--text-secondary, #666); }
.rmd-chk, #rmdAll { width: 17px; height: 17px; accent-color: var(--accent, #0ea5e9); cursor: pointer; flex: 0 0 auto; margin: 0; }
.rmd-list { border: 1px solid var(--border-color, #e5e7eb); border-radius: 0 0 14px 14px; max-height: 240px; overflow-y: auto; }
.rmd-row { display: flex; align-items: center; gap: 12px; padding: 9px 14px; border-bottom: 1px solid var(--border-color, #e5e7eb); font-size: 15px; cursor: pointer; transition: opacity .15s, background .15s; }
.rmd-row:hover { background: var(--bg-card-2, #f8fafc); }
.rmd-row:last-child { border-bottom: none; }
.rmd-row.off { opacity: .45; }
.rmd-row .b { flex: 1; min-width: 0; }
.rmd-row .n { font-weight: 800; }
.rmd-row .e { font-size: 14px; color: var(--text-secondary, #666); word-break: break-all; }
.rmd-row .e.miss { color: #b45309; font-weight: 700; }
.rmd-row .it { font-size: 13.5px; color: var(--text-secondary, #666); margin-top: 2px; line-height: 1.4; }
.rmd-row .d { font-weight: 900; color: #dc2626; white-space: nowrap; }
.rmd-row .d small { font-weight: 600; color: var(--text-secondary, #666); }
.rmd-note { font-size: 14.5px; color: var(--text-secondary, #666); margin: 12px 0 0; line-height: 1.5; }
.rmd-warn { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 12px; padding: 10px 12px; font-size: 14.5px; font-weight: 600; margin-top: 12px; display: flex; gap: 8px; align-items: flex-start; }
.rmd-warn[hidden] { display: none; }
.rmd-last { font-size: 14px; color: var(--text-secondary, #666); margin-top: 10px; }
.rmd-ft { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-top: 24px; flex-wrap: wrap; }
.rmd-link { font-size: 14.5px; font-weight: 700; color: var(--accent, #0ea5e9); text-decoration: none; margin-right: auto; }
.rmd-link:hover { text-decoration: underline; }
.rmd-btn { display: inline-flex; align-items: center; gap: 8px; border-radius: 12px; padding: 10px 18px; font-size: 15px; font-weight: 800; cursor: pointer; font-family: inherit; border: 1.5px solid var(--border-color, #e5e7eb); background: var(--bg-card, #fff); color: var(--text-primary, #111111); transition: .2s; }
.rmd-btn:hover { border-color: var(--accent, #0ea5e9); color: var(--accent, #0ea5e9); }
.rmd-btn.primary { border: none; background: linear-gradient(135deg,#111111,#2b2f36); color: #fff; box-shadow: 0 4px 14px rgba(17,17,17,0.25); }
.rmd-btn.primary:hover { color: #fff; transform: translateY(-1px); box-shadow: 0 6px 18px rgba(17,17,17,0.35); }
.rmd-btn[disabled] { opacity: .55; cursor: not-allowed; transform: none; box-shadow: none; }
.rmd-btn.sending[disabled] { opacity: .7; cursor: wait; }
@media(max-width: 640px) {
  .rmd-card { padding: 20px 16px; border-radius: 18px; }
  .rmd-kpis { gap: 6px; }
  .rmd-kpi { padding: 8px; }
  .rmd-kpi b { font-size: 17px; }
  .rmd-kpi span { font-size: 11.5px; }
  .rmd-row { flex-wrap: wrap; gap: 8px 10px; }
  .rmd-row .d { width: 100%; padding-left: 27px; }
  .rmd-ft .rmd-link { width: 100%; margin: 0 0 6px; }
}
</style>

<div class="rmd-overlay" id="remindModal" role="dialog" aria-modal="true" aria-labelledby="rmdTitle">
  <div class="rmd-card">
    <div class="rmd-hd">
      <h3 id="rmdTitle"><i class="ri-mail-send-line"></i> Send Payment Reminders</h3>
      <button type="button" class="rmd-x" onclick="rmdClose()" aria-label="Close"><i class="ri-close-line"></i></button>
    </div>
    <div class="rmd-scope"><i class="ri-focus-3-line"></i>
      <?= esc($rmd['scopePrefix'] ?? 'Scope:') ?> <strong><?= esc($rmd['scopeLabel'] ?? 'All') ?></strong>
      <?php if (!empty($rmd['scopeNote'])): ?><span><?= esc($rmd['scopeNote']) ?></span><?php endif; ?>
    </div>
    <form method="post" action="<?= esc($rmd['action'] ?? '', 'attr') ?>" id="remindForm">
      <?= csrf_field() ?>
      <?php foreach (($rmd['hidden'] ?? []) as $hk => $hv): ?>
        <input type="hidden" name="<?= esc($hk, 'attr') ?>" value="<?= esc((string) $hv, 'attr') ?>">
      <?php endforeach; ?>
      <?php /* Tells the server this was a checkbox form: an empty selection must send nothing. */ ?>
      <input type="hidden" name="selected_only" value="1">
      <div class="rmd-kpis" aria-live="polite">
        <div class="rmd-kpi"><b id="rmdKStudents"><?= number_format($n) ?></b><span>Students selected</span></div>
        <div class="rmd-kpi due"><b id="rmdKDue">$<?= number_format((float) ($sum['due'] ?? 0), 2) ?></b><span>Outstanding (selected)</span></div>
        <div class="rmd-kpi"><b id="rmdKInv"><?= number_format((int) ($sum['invoices'] ?? 0)) ?></b><span>Unpaid invoices</span></div>
      </div>
      <div class="rmd-list-hd">
        <label><input type="checkbox" id="rmdAll" checked> Select all (<?= number_format($n) ?>)</label>
        <span class="c" id="rmdSelCount"><?= number_format($n) ?> of <?= number_format($n) ?> selected</span>
      </div>
      <div class="rmd-list" aria-label="Students who will receive a reminder">
        <?php foreach ($students as $s): $sid = (int) ($s['student_id'] ?? 0); ?>
        <div class="rmd-row">
          <input type="checkbox" class="rmd-chk" name="student_ids[]" value="<?= $sid ?>" checked
                 data-due="<?= number_format((float) $s['due'], 2, '.', '') ?>" data-inv="<?= (int) $s['invoices'] ?>" data-email="<?= empty($s['parent_email']) ? 0 : 1 ?>"
                 aria-label="Remind <?= esc($s['student_name'] ?: 'student', 'attr') ?>">
          <div class="b">
            <div class="n"><?= esc($s['student_name'] ?: '—') ?></div>
            <?php if (!empty($s['parent_email'])): ?>
              <div class="e"><?= esc($s['parent_email']) ?></div>
            <?php else: ?>
              <div class="e miss">No parent email — in-app notice only</div>
            <?php endif; ?>
            <?php if (!empty($s['items'])): ?>
              <div class="it"><?= implode('<br>', array_map('esc', (array) $s['items'])) ?></div>
            <?php endif; ?>
          </div>
          <div class="d">$<?= number_format((float) $s['due'], 2) ?> <small>· <?= (int) $s['invoices'] ?> inv</small></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($rmd['note'])): ?><p class="rmd-note"><?= $rmd['note'] ?></p><?php endif; ?>
      <div class="rmd-warn" id="rmdNoEmail" <?= empty($sum['no_email']) ? 'hidden' : '' ?>><i class="ri-error-warning-line"></i><div><span id="rmdNoEmailText"><?= (int) ($sum['no_email'] ?? 0) ?> selected student<?= (int) ($sum['no_email'] ?? 0) === 1 ? ' has' : 's have' ?></span> no parent email on file and will only get the in-app notification.</div></div>
      <?php if (empty($rmd['emailReady'])): ?>
        <div class="rmd-warn"><i class="ri-information-line"></i><div>Email isn't configured yet — reminders will post <strong>in-app notifications only</strong>.</div></div>
      <?php endif; ?>
      <?php if (!empty($rmd['lastSent'])): $ls = $rmd['lastSent']; ?>
        <div class="rmd-last"><i class="ri-history-line"></i> Last sent <?= esc(format_datetime($ls['created_at'] ?? null)) ?><?= !empty($ls['actor_name']) ? ' by ' . esc($ls['actor_name']) : '' ?> — <?= esc($ls['description'] ?? '') ?></div>
      <?php endif; ?>
      <div class="rmd-ft">
        <?php if (!empty($rmd['link']['url'])): ?><a href="<?= esc($rmd['link']['url'], 'attr') ?>" class="rmd-link"><?= esc($rmd['link']['text'] ?? 'Open Payment Reminders page →') ?></a><?php endif; ?>
        <button type="button" class="rmd-btn" onclick="rmdClose()">Cancel</button>
        <button type="submit" class="rmd-btn primary" id="remindSend"><i class="ri-mail-send-line"></i><span>Send to Selected (<span id="rmdSendN"><?= number_format($n) ?></span>)</span></button>
      </div>
    </form>
  </div>
</div>
<script>
function rmdOpen()  { var m = document.getElementById('remindModal'); if (m) { m.classList.add('show'); } }
function rmdClose() { var m = document.getElementById('remindModal'); if (m) { m.classList.remove('show'); } }
(function () {
  var m = document.getElementById('remindModal'), f = document.getElementById('remindForm');
  if (!m || !f) return;
  var all   = document.getElementById('rmdAll');
  var boxes = Array.prototype.slice.call(f.querySelectorAll('input.rmd-chk'));
  var send  = document.getElementById('remindSend');
  var money = function (v) { return '$' + v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var num   = function (v) { return v.toLocaleString('en-US'); };

  // V3.4.002 — tiles, warning and the Send button follow the ticked rows.
  function recalc() {
    var n = 0, due = 0, inv = 0, noEmail = 0;
    boxes.forEach(function (b) {
      var row = b.closest('.rmd-row');
      if (row) row.classList.toggle('off', !b.checked);
      if (!b.checked) return;
      n++; due += parseFloat(b.getAttribute('data-due')) || 0; inv += parseInt(b.getAttribute('data-inv'), 10) || 0;
      if (b.getAttribute('data-email') === '0') noEmail++;
    });
    document.getElementById('rmdKStudents').textContent = num(n);
    document.getElementById('rmdKDue').textContent      = money(Math.round(due * 100) / 100);
    document.getElementById('rmdKInv').textContent      = num(inv);
    document.getElementById('rmdSelCount').textContent  = num(n) + ' of ' + num(boxes.length) + ' selected';
    document.getElementById('rmdSendN').textContent     = num(n);
    var warn = document.getElementById('rmdNoEmail');
    if (warn) { warn.hidden = noEmail === 0; document.getElementById('rmdNoEmailText').textContent = num(noEmail) + ' selected student' + (noEmail === 1 ? ' has' : 's have'); }
    if (all) { all.checked = n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; }
    if (send && !send.classList.contains('sending')) send.disabled = n === 0;
  }
  if (all) all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); recalc(); });
  boxes.forEach(function (b) {
    b.addEventListener('change', recalc);
    var row = b.closest('.rmd-row');
    if (row) row.addEventListener('click', function (e) { if (e.target === b || e.target.closest('a')) return; b.checked = !b.checked; recalc(); });
  });
  recalc();

  m.addEventListener('click', function (e) { if (e.target === m) rmdClose(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && m.classList.contains('show')) rmdClose(); });
  // The Send button fires once (a double-click must not send twice) and never with nothing ticked.
  f.addEventListener('submit', function (e) {
    if (!send) return;
    if (send.disabled || !boxes.some(function (b) { return b.checked; })) { e.preventDefault(); return; }
    send.disabled = true; send.classList.add('sending');
    send.innerHTML = '<i class="ri-loader-4-line"></i> Sending…';
  });
})();
</script>
