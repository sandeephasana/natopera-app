<?php $this->extend('layouts/admin'); ?>
<?php $this->section('content'); ?>

<div class="pg-header">
  <div>
    <h1 class="pg-title">School Payments<?= help_button('admin.school_payments') ?></h1>
    <p class="pg-subtitle">Invoices from your parent school. Pay here and submit proof.</p>
  </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="ds-alert ds-alert-success mb-4"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="ds-alert ds-alert-danger mb-4"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<!-- Summary cards -->
<div class="ds-kpi-grid">
  <div class="ds-kpi">
    <div class="ds-kpi-ic amber"><i class="ri-time-line"></i></div>
    <div>
      <div class="ds-kpi-val">$<?= number_format($totals['pending'], 2) ?></div>
      <div class="ds-kpi-lbl">Pending</div>
    </div>
  </div>
  <div class="ds-kpi">
    <div class="ds-kpi-ic red"><i class="ri-error-warning-line"></i></div>
    <div>
      <div class="ds-kpi-val">$<?= number_format($totals['overdue'], 2) ?></div>
      <div class="ds-kpi-lbl">Overdue</div>
    </div>
  </div>
  <div class="ds-kpi">
    <div class="ds-kpi-ic green"><i class="ri-check-double-line"></i></div>
    <div>
      <div class="ds-kpi-val">$<?= number_format($totals['paid'], 2) ?></div>
      <div class="ds-kpi-lbl">Total Paid</div>
    </div>
  </div>
  <div class="ds-kpi">
    <div class="ds-kpi-ic purple"><i class="ri-money-dollar-circle-line"></i></div>
    <div>
      <div class="ds-kpi-val">$<?= number_format($totals['outstanding'], 2) ?></div>
      <div class="ds-kpi-lbl">Outstanding</div>
    </div>
  </div>
</div>

<div class="ds-card">
  <div class="ds-card-hd"><h3 class="ds-card-title">All Invoices</h3></div>
  <div class="ds-tbl">
    <?php if (empty($invoices)): ?>
      <div class="ds-empty"><i class="ri-file-list-3-line"></i><p>No invoices yet.</p></div>
    <?php else: ?>
    <?php $mnames = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']; ?>
    <table>
      <thead><tr>
        <?php /* V4.8.000 — Type + Description distinguish recurring student billing
                 from one-off additional charges. */ ?>
        <th>Invoice #</th><th>Type</th><th>Description</th><th>Period</th><th>Total</th><th>Paid</th><th>Balance</th><th>Due</th><th>Status</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php foreach ($invoices as $inv):
        $bal = (float)$inv['total_amount'] - (float)$inv['amount_paid'];
        $sc = match($inv['status']) {
          'paid'          => 'ds-badge-success',
          'overdue'       => 'ds-badge-danger',
          'partially_paid'=> 'ds-badge-warning',
          'cancelled'     => 'ds-badge-secondary',
          default         => 'ds-badge-info',
        };
      ?>
        <tr>
          <td><?= esc($inv['invoice_number']) ?></td>
          <?php $isManual = ($inv['invoice_kind'] ?? 'recurring') === 'manual'; ?>
          <td><span class="ds-badge <?= $isManual ? 'ds-badge-warning' : 'ds-badge-secondary' ?>"><?= $isManual ? 'Additional' : 'Recurring' ?></span></td>
          <td><?= esc($inv['description'] ?: ($isManual ? '—' : 'Student billing')) ?></td>
          <td><?= ($mnames[(int)$inv['billing_month']] ?? '') . ' ' . $inv['billing_year'] ?></td>
          <td>$<?= number_format((float)$inv['total_amount'], 2) ?></td>
          <td>$<?= number_format((float)$inv['amount_paid'], 2) ?></td>
          <td><?= $bal > 0 ? '$'.number_format($bal,2) : '<span class="text-success">—</span>' ?></td>
          <td class="<?= (strtotime($inv['due_date']) < time() && $inv['status'] !== 'paid') ? 'text-danger' : '' ?>">
            <?= date('m/d/Y', strtotime($inv['due_date'])) ?>
          </td>
          <td><span class="ds-badge <?= $sc ?>"><?= ucfirst(str_replace('_',' ',$inv['status'])) ?></span></td>
          <td>
            <a href="<?= base_url('admin/school-payments/' . $inv['id']) ?>" class="ds-btn ds-btn-sm ds-btn-ghost">View</a>
            <?php if ($inv['status'] !== 'paid' && $inv['status'] !== 'cancelled'): ?>
              <a href="<?= base_url('admin/school-payments/' . $inv['id']) ?>#pay-form" class="ds-btn ds-btn-sm">Pay</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php $this->endSection(); ?>
