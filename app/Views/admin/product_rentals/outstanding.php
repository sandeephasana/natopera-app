<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="pr-wrap">
  <h1 class="pg-title">Outstanding Rentals<?= help_button('admin.product-rentals.outstanding') ?></h1>
  <?php foreach (['success','error'] as $k): if (session()->getFlashdata($k)): ?>
    <div class="ds-alert ds-alert-<?= $k==='success'?'success':'danger' ?>"><?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <?php if (!empty($focusMsg)): ?>
    <div class="ds-alert ds-alert-warning" id="prFocusMsg"><i class="ri-information-line"></i> <?= esc($focusMsg) ?></div>
  <?php endif; ?>

  <?php if ($rows === [] && empty($focus)): ?>
    <div class="ds-card"><div class="ds-card-bd"><div class="pr-empty">
      <i class="ri-hand-coin-line"></i><p><strong>Nothing on loan</strong></p><p>Issued rentals appear here until returned.</p>
    </div></div></div>
  <?php else: ?>
    <?php if (!empty($focus)): ?>
      <div class="pr-sel-hd"><span><i class="ri-focus-3-line"></i> Selected rental</span>
        <a href="<?= base_url('admin/product-rentals/outstanding') ?>">Show all items on loan</a></div>
      <?= view('admin/product_rentals/_outstanding_card', ['r' => $focus, 'svc' => $svc, 'selected' => true]) ?>
      <?php if ($rows !== []): ?><div class="pr-sel-hd pr-sel-rest"><span>Other items on loan (<?= count($rows) ?>)</span></div><?php endif; ?>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <?= view('admin/product_rentals/_outstanding_card', ['r' => $r, 'svc' => $svc, 'selected' => false]) ?>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<style>
.pr-out{scroll-margin-top:90px;}
.pr-out-sel{border:2px solid var(--accent,#0ea5e9)!important;box-shadow:0 0 0 4px rgba(14, 165, 233,.12),var(--shadow-card)!important;}
.pr-out-sel.pr-flash{animation:prFlash 1.6s ease-out 1;}
@keyframes prFlash{0%{box-shadow:0 0 0 10px rgba(14, 165, 233,.35)}100%{box-shadow:0 0 0 4px rgba(14, 165, 233,.12)}}
@media (prefers-reduced-motion:reduce){.pr-out-sel.pr-flash{animation:none;}}
.pr-sel-hd{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:4px 0 8px;font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--accent-text,#0369a1);}
.pr-sel-hd a{text-transform:none;letter-spacing:0;font-size:14.5px;font-weight:700;color:var(--accent-text,#0369a1);}
.pr-sel-rest{color:var(--text-secondary,#5b6172);margin-top:18px;}
</style>
<script>
(function () {
  // Bring the selected card (pinned via ?focus=…, or a plain #a<id> link) into view and flash it once.
  var id = (location.hash || '').replace('#', '');
  var el = document.querySelector('.pr-out-sel') || (id && /^a\d+$/.test(id) ? document.getElementById(id) : null);
  if (!el) return;
  el.classList.add('pr-out-sel', 'pr-flash');
  setTimeout(function () {
    el.scrollIntoView({ block: 'start', behavior: 'smooth' });
    var f = el.querySelector('select'); if (f) { try { f.focus({ preventScroll: true }); } catch (e) {} }
  }, 60);
})();
</script>
<?= $this->endSection() ?>
