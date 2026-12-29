<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="inv-wrap">
  <h1 class="pg-title inv-noprint">Asset Labels<?= help_button('admin.product-inventory.labels') ?></h1>
  <div class="inv-noprint"><?= view('admin/product_inventory/_tabs', ['active'=>'labels']) ?></div>

  <div class="ds-alert ds-alert-info inv-noprint">
    <i class="ri-information-line"></i>
    QR and barcode images are drawn in your browser and need an internet connection the first time.
    Print once they have rendered. Use <strong>Export CSV</strong> if you print from dedicated label software instead.
  </div>

  <div class="inv-label-bar inv-noprint">
    <button class="ds-btn ds-btn-primary" onclick="window.print()"><i class="ri-printer-line"></i> Print labels</button>
    <a class="ds-btn ds-btn-light" href="<?= base_url('admin/product-inventory/export-labels') ?>"><i class="ri-download-2-line"></i> Export CSV</a>
    <span class="inv-dim"><?= count($rows) ?> label<?= count($rows)===1?'':'s' ?></span>
  </div>

  <?php if ($rows === []): ?>
    <div class="ds-card"><div class="ds-card-bd"><div class="inv-empty">
      <i class="ri-qr-code-line"></i><p><strong>Nothing to label</strong></p>
      <p>Add tracked assets first, or open a single asset and choose Label.</p>
    </div></div></div>
  <?php else: ?>
    <div class="inv-labels">
      <?php foreach ($rows as $r):
        // The QR payload is the stored qr_code when set, else the asset tag —
        // so a scan always resolves to something identifying.
        $payload = $r['qr_code'] ?: $r['asset_tag'];
        $bar     = $r['barcode'] ?: $r['asset_tag']; ?>
        <div class="inv-label">
          <div class="inv-label-qr" data-qr="<?= esc($payload,'attr') ?>"></div>
          <div class="inv-label-body">
            <strong><?= esc($r['asset_tag']) ?></strong>
            <div class="inv-label-p"><?= esc($r['product_name'] ?? '') ?></div>
            <?php if (!empty($r['size']) || !empty($r['color'])): ?>
              <div class="inv-label-m"><?= esc(trim(($r['size']??'').' '.($r['color']??''))) ?></div>
            <?php endif; ?>
            <svg class="inv-label-bc" data-barcode="<?= esc($bar,'attr') ?>"></svg>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Same qrcodejs CDN already used by student/qr.php; JsBarcode for Code128. -->
<script src="https://cdn.jsdelivr.net/gh/davidshimjs/qrcodejs@gh-pages/qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
(function () {
  document.querySelectorAll('[data-qr]').forEach(function (el) {
    if (typeof QRCode === 'undefined') { el.textContent = el.getAttribute('data-qr'); return; }
    new QRCode(el, { text: el.getAttribute('data-qr'), width: 72, height: 72, correctLevel: QRCode.CorrectLevel.M });
  });
  document.querySelectorAll('[data-barcode]').forEach(function (el) {
    if (typeof JsBarcode === 'undefined') { return; }
    try {
      JsBarcode(el, el.getAttribute('data-barcode'), {
        format: 'CODE128', width: 1.4, height: 28, fontSize: 10, margin: 0, displayValue: true
      });
    } catch (e) { /* unencodable value — the tag text above still identifies the asset */ }
  });
})();
</script>
<?= $this->endSection() ?>
