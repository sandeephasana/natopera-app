<?php $money = fn ($n) => '$' . number_format((float) $n, ((float) $n >= 1000 ? 0 : 2)); ?>
<?php if (empty($recentPayments)): ?>
  <div class="sd-empty-state">
    <div class="sd-empty-icon t-green"><i class="ri-inbox-line"></i></div>
    <div class="sd-empty-title">No Payments Yet</div>
  </div>
<?php else: foreach ($recentPayments as $p): ?>
  <div class="sd-list-item">
    <div class="sd-ava t-green"><i class="ri-check-line"></i></div>
    <div class="sd-list-info">
      <div class="sd-list-title"><?= esc($p['name'] ?: 'Student') ?></div>
      <div class="sd-list-sub"><?= esc(ucwords(str_replace('_',' ',$p['invoice_type'] ?? ''))) ?> · <?= esc(ucfirst(str_replace('_',' ',$p['method'] ?? ''))) ?></div>
    </div>
    <div class="sd-list-right">
      <div class="sd-amt t-pos"><?= $money($p['amount']) ?></div>
      <div class="sd-date"><?= !empty($p['paid_at']) ? date('M j', strtotime($p['paid_at'])) : '' ?></div>
    </div>
  </div>
<?php endforeach; endif; ?>
