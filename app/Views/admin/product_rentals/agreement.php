<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="pr-wrap pr-agreement">
  <h1 class="pg-title">Rental Agreement<?= help_button('admin.product-rentals.agreement') ?></h1>
  <?php foreach (['success','error'] as $k): if (session()->getFlashdata($k)): ?>
    <div class="ds-alert ds-alert-<?= $k==='success'?'success':'danger' ?>"><?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <?php if ($agreement === null): ?>
    <div class="ds-card"><div class="ds-card-bd"><div class="pr-empty">
      <i class="ri-file-paper-2-line"></i><p><strong>No agreement</strong></p>
      <p>Agreements are created when a rental is issued.</p></div></div></div>
  <?php else: ?>
    <div class="ds-card"><div class="ds-card-bd">
      <div class="pr-ag-hd">
        <div><span class="pr-dim">Agreement</span><h2><?= esc($agreement['agreement_no']) ?></h2></div>
        <span class="ds-badge ds-badge-<?= $agreement['status']==='signed'?'active':($agreement['status']==='closed'?'inactive':'pending') ?>"><?= esc(ucfirst($agreement['status'])) ?></span>
      </div>

      <dl class="ds-dl">
        <dt>Item</dt><dd><?= esc($product['name'] ?? '—') ?> &times;<?= (int)$assignment['quantity'] ?></dd>
        <dt>Issued</dt><dd><?= esc(date('d M Y', strtotime((string)$assignment['issue_date']))) ?></dd>
        <dt>Expected return</dt><dd><?= esc(date('d M Y', strtotime((string)$agreement['expected_return_date']))) ?></dd>
        <dt>Security deposit</dt><dd>$<?= number_format((float)$agreement['deposit'],2) ?></dd>
      </dl>

      <h3 class="pr-ag-h">Terms</h3>
      <pre class="ds-pre-wrap pr-terms"><?= esc($agreement['terms']) ?></pre>

      <?php if ($agreement['signed_at']): ?>
        <div class="ds-alert ds-alert-success"><i class="ri-quill-pen-line"></i>
          Signed by <strong><?= esc($agreement['signature_name']) ?></strong>
          on <?= esc(date('d M Y H:i', strtotime($agreement['signed_at']))) ?>.
        </div>
      <?php else: ?>
        <form method="post" action="<?= base_url('admin/product-rentals/sign/'.$agreement['id']) ?>
        <?= csrf_field() ?>" class="pr-sign">
          <label class="ds-label">Signed by <span class="ds-help">name of the student, parent or guardian present</span></label>
          <input class="ds-input" name="signature_name" required maxlength="150" placeholder="Full name">
          <button class="ds-btn ds-btn-primary" type="submit"><i class="ri-quill-pen-line"></i> Record signature</button>
        </form>
        <p class="ds-help">This records a typed name and timestamp for your records. It is not a legally binding electronic signature.</p>
      <?php endif; ?>
    </div></div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
