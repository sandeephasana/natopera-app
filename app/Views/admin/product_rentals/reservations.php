<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="pr-wrap">
  <h1 class="pg-title">Rental Reservations<?= help_button('admin.product-rentals.reservations') ?></h1>
  <?php foreach (['success','error'] as $k): if (session()->getFlashdata($k)): ?>
    <div class="ds-alert ds-alert-<?= $k==='success'?'success':'danger' ?>"><?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <div class="pr-filters">
    <?php foreach (['' =>'All','pending'=>'Pending','approved'=>'Approved','fulfilled'=>'Issued','rejected'=>'Rejected','cancelled'=>'Cancelled','expired'=>'Expired'] as $k=>$l): ?>
      <a class="ds-btn ds-btn-<?= $status===$k?'primary':'light' ?> ds-btn-sm" href="<?= base_url('admin/product-rentals/reservations'.($k?'?status='.$k:'')) ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </div>

  <div class="ds-card"><div class="ds-card-bd">
    <?php if ($rows === []): ?>
      <div class="pr-empty"><i class="ri-bookmark-line"></i><p><strong>No reservations</strong></p><p>Students' rental requests appear here for approval.</p></div>
    <?php else: ?>
      <table class="pr-table">
        <thead><tr><th>Item</th><th>Student</th><th>Qty</th><th>Window</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r):
          $badge = ['pending'=>'pending','approved'=>'active','fulfilled'=>'paid','rejected'=>'overdue','cancelled'=>'inactive','expired'=>'inactive'][$r['status']] ?? ''; ?>
          <tr>
            <td><?= esc($r['product_name'] ?? '—') ?></td>
            <td><?= esc(trim(($r['first_name'] ?? '').' '.($r['last_name'] ?? ''))) ?></td>
            <td><?= (int)$r['quantity'] ?></td>
            <td class="pr-dim">
              <?= $r['requested_from'] ? esc(date('d M', strtotime($r['requested_from']))) : '—' ?>
              &rarr; <?= $r['requested_to'] ? esc(date('d M Y', strtotime($r['requested_to']))) : '—' ?>
            </td>
            <td><span class="ds-badge ds-badge-<?= $badge ?>"><?= esc(ucfirst($r['status'])) ?></span>
              <?php if ($r['status']==='approved' && $r['expires_at']): ?>
                <div class="pr-dim">holds until <?= esc(date('d M H:i', strtotime($r['expires_at']))) ?></div>
              <?php endif; ?>
            </td>
            <td class="pr-right pr-nowrap">
              <?php if ($r['status']==='pending'): ?>
                <form method="post" action="<?= base_url('admin/product-rentals/approve/'.$r['id']) ?>
        <?= csrf_field() ?>" class="pr-inline">
                  <button class="ds-btn ds-btn-primary ds-btn-sm" type="submit">Approve</button></form>
                <form method="post" action="<?= base_url('admin/product-rentals/reject/'.$r['id']) ?>
        <?= csrf_field() ?>" class="pr-inline">
                  <button class="ds-btn ds-btn-light ds-btn-sm" type="submit">Reject</button></form>
              <?php elseif ($r['status']==='approved'): ?>
                <form method="post" action="<?= base_url('admin/product-rentals/issue/'.$r['id']) ?>
        <?= csrf_field() ?>" class="pr-inline">
                  <button class="ds-btn ds-btn-primary ds-btn-sm" type="submit">Issue item</button></form>
                <form method="post" action="<?= base_url('admin/product-rentals/cancel/'.$r['id']) ?>
        <?= csrf_field() ?>" class="pr-inline">
                  <button class="ds-btn ds-btn-light ds-btn-sm" type="submit">Cancel</button></form>
              <?php else: ?>
                <span class="pr-dim"><?= esc($r['decision_note'] ?? '') ?></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div></div>
</div>
<?= $this->endSection() ?>
