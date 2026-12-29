<?php $money = fn ($n) => '$' . number_format((float) $n, ((float) $n >= 1000 ? 0 : 2)); ?>
<?php if (empty($pendingFees)): ?>
  <div class="sd-empty-state">
    <div class="sd-empty-icon t-amber"><i class="ri-checkbox-circle-line"></i></div>
    <div class="sd-empty-title">All Fees Paid!</div>
  </div>
<?php else: foreach ($pendingFees as $f):
  $amt = $f['due_amount'] ?? $f['balance_due'] ?? $f['amount'] ?? 0;
  $name = $f['student_name'] ?? $f['name'] ?? 'Student';
  $type = $f['invoice_type'] ?? 'Invoice';
?>
  <div class="sd-list-item">
    <div class="sd-ava t-amber"><i class="ri-error-warning-line"></i></div>
    <div class="sd-list-info">
      <div class="sd-list-title"><?= esc($name ?: 'Student') ?></div>
      <div class="sd-list-sub"><?= esc(ucwords(str_replace('_',' ', (string)$type))) ?><?php
        // V5.9.000 — balances of inactive/archived students are counted, and labelled.
        if (!empty($f['student_archived'])): ?> · <span title="Archived student — balance still owed">Archived</span><?php
        elseif (!empty($f['student_status']) && $f['student_status'] !== 'active'): ?> · <span title="Student is <?= esc($f['student_status'], 'attr') ?> — balance still owed"><?= esc(ucfirst($f['student_status'])) ?></span><?php endif; ?></div>
    </div>
    <div class="sd-list-right">
      <div class="sd-amt t-neg"><?= $money($amt) ?></div>
    </div>
  </div>
<?php endforeach; endif; ?>
