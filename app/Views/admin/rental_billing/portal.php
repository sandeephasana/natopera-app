<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
/* Page-specific pieces the shared ds-* library doesn't already cover; everything else reuses
   components.css (ds-page/ds-kpi/ds-seg/ds-tbl/ds-btn/ds-badge/ds-empty/ds-alert/ds-section-label) as-is. */
.bp-row-view{display:flex;gap:6px;}
.bp-due-overdue{color:var(--text-danger);font-weight:800;}
</style>

<?php
    $tab = $tab ?? 'invoices';
    $counts = $counts ?? ['open' => 0, 'closed' => 0];
?>
<div class="ds-page">
    <div class="ds-page-hd">
        <div>
            <h1 class="ds-page-title"><?= $tab === 'history' ? 'Billing History' : 'Invoices & Payments' ?><?= help_button('admin.rental_billing.portal') ?></h1>
            <p class="ds-page-sub">
                <?= $tab === 'history'
                    ? 'Settled and closed rental invoices, and the payments you have recorded'
                    : 'Your current studio rental invoices — view and pay what is outstanding' ?>
            </p>
        </div>
    </div>

    <div class="ds-seg" style="margin-bottom:18px;">
        <a class="ds-seg-opt<?= $tab === 'invoices' ? ' active' : '' ?>" href="<?= base_url('admin/rental-billing/portal') ?>" style="text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
            <i class="ri-secure-payment-line"></i> Invoices &amp; Payments
            <span style="background:rgba(0,0,0,.08);border-radius:20px;padding:0 7px;font-size:12px;"><?= (int) $counts['open'] ?></span>
        </a>
        <a class="ds-seg-opt<?= $tab === 'history' ? ' active' : '' ?>" href="<?= base_url('admin/rental-billing/portal?tab=history') ?>" style="text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
            <i class="ri-file-list-3-line"></i> Billing History
            <span style="background:rgba(0,0,0,.08);border-radius:20px;padding:0 7px;font-size:12px;"><?= (int) $counts['closed'] ?></span>
        </a>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="ds-alert ds-alert-success"><i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="ds-alert ds-alert-danger"><i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="ds-kpi-grid">
        <div class="ds-kpi">
            <div class="ds-kpi-ic amber"><i class="ri-time-line"></i></div>
            <div><div class="ds-kpi-val">$<?= number_format($totals['pending'], 2) ?></div><div class="ds-kpi-lbl">Pending</div></div>
        </div>
        <div class="ds-kpi">
            <div class="ds-kpi-ic red"><i class="ri-error-warning-line"></i></div>
            <div><div class="ds-kpi-val" style="color:var(--text-danger);">$<?= number_format($totals['overdue'], 2) ?></div><div class="ds-kpi-lbl">Overdue</div></div>
        </div>
        <div class="ds-kpi">
            <div class="ds-kpi-ic green"><i class="ri-checkbox-circle-line"></i></div>
            <div><div class="ds-kpi-val" style="color:var(--text-success);">$<?= number_format($totals['paid'], 2) ?></div><div class="ds-kpi-lbl">Total Paid</div></div>
        </div>
        <div class="ds-kpi">
            <div class="ds-kpi-ic purple"><i class="ri-money-dollar-circle-line"></i></div>
            <div><div class="ds-kpi-val" style="color:var(--accent-text);">$<?= number_format($totals['outstanding'], 2) ?></div><div class="ds-kpi-lbl">Outstanding</div></div>
        </div>
    </div>

    <?php if ($tab === 'invoices'): ?>
    <div class="ds-tbl">
        <?php if (empty($invoices)): ?>
            <div class="ds-empty"><i class="ri-file-list-3-line"></i><p><?= $counts['closed'] > 0
                ? 'No open invoices — you are all caught up. Past invoices are under Billing History.'
                : 'No invoices yet. Contact your school admin.' ?></p></div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table>
            <thead><tr>
                <th>Invoice #</th><th>Period</th><th>Total</th><th>Paid</th><th>Balance</th><th>Due Date</th><th>Status</th><th>Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($invoices as $inv):
                $invNum = $inv['invoice_number'] ?: ('INV-' . str_pad($inv['id'], 5, '0', STR_PAD_LEFT));
                // V5.9.100 — only an open invoice has a balance due (RentalBillingModel::OPEN_STATUSES);
                // cancelled / disputed / overpaid show "—" ($0 due). Amounts themselves are unchanged.
                $bal    = in_array($inv['status'], \App\Models\RentalBillingModel::OPEN_STATUSES, true)
                    ? max(0.0, (float) $inv['amount'] - (float) $inv['amount_paid']) : 0.0;
                $canPay = !in_array($inv['status'], ['paid', 'cancelled']);
                $isOverdue = $inv['due_date'] && $inv['due_date'] < date('Y-m-d') && $canPay;
            ?>
                <tr>
                    <td style="font-weight:800;font-size:14px;color:var(--accent-text);"><?= esc($invNum) ?></td>
                    <td style="font-size:14px;">
                        <?= date('d M', strtotime($inv['period_start'])) ?>
                        <span style="color:var(--text-secondary);"> – <?= date('d M Y', strtotime($inv['period_end'])) ?></span>
                    </td>
                    <td style="font-weight:800;">$<?= number_format((float) $inv['amount'], 2) ?></td>
                    <td style="color:var(--text-success);font-weight:700;">$<?= number_format((float) $inv['amount_paid'], 2) ?></td>
                    <td style="font-weight:700;<?= $bal > 0 ? 'color:var(--text-danger);' : 'color:var(--text-success);' ?>">
                        <?= $bal > 0 ? '$' . number_format($bal, 2) : '—' ?>
                    </td>
                    <td class="<?= $isOverdue ? 'bp-due-overdue' : '' ?>" style="font-size:14px;">
                        <?= $inv['due_date'] ? date('m/d/Y', strtotime($inv['due_date'])) : '—' ?>
                    </td>
                    <td><span class="ds-badge-<?= esc($inv['status'], 'attr') ?>"><?= ucfirst(str_replace('_', ' ', $inv['status'])) ?></span></td>
                    <td>
                        <div class="bp-row-view">
                            <a href="<?= base_url('admin/rental-billing/portal/' . $inv['id']) ?>" class="ds-btn-ghost ds-btn-xs">
                                <i class="ri-eye-line"></i> View
                            </a>
                            <?php if ($canPay): ?>
                            <a href="<?= base_url('admin/rental-billing/portal/' . $inv['id']) ?>#pay-form" class="ds-btn ds-btn-xs">
                                <i class="ri-secure-payment-line"></i> Pay
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <?php else: /* ── Billing History: settled invoices + payment records ── */ ?>

    <div class="ds-section-label" style="border-top:none;padding-top:0;margin-top:0;">Settled invoices</div>
    <div class="ds-tbl" style="margin-bottom:20px;">
        <?php if (empty($invoices)): ?>
            <div class="ds-empty"><i class="ri-archive-line"></i><p>No settled invoices yet.</p></div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table>
            <thead><tr><th>Invoice #</th><th>Period</th><th>Total</th><th>Paid</th><th>Paid On</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($invoices as $inv):
                $invNum = $inv['invoice_number'] ?: ('INV-' . str_pad($inv['id'], 5, '0', STR_PAD_LEFT)); ?>
                <tr>
                    <td style="font-weight:800;font-size:14px;color:var(--accent-text);"><?= esc($invNum) ?></td>
                    <td style="font-size:14px;"><?= date('d M', strtotime($inv['period_start'])) ?><span style="color:var(--text-secondary);"> – <?= date('d M Y', strtotime($inv['period_end'])) ?></span></td>
                    <td style="font-weight:800;">$<?= number_format((float) $inv['amount'], 2) ?></td>
                    <td style="color:var(--text-success);font-weight:700;">$<?= number_format((float) $inv['amount_paid'], 2) ?></td>
                    <td style="font-size:14px;"><?= !empty($inv['paid_at']) ? date('m/d/Y', strtotime($inv['paid_at'])) : '—' ?></td>
                    <td><span class="ds-badge-<?= esc($inv['status'], 'attr') ?>"><?= esc(ucfirst(str_replace('_', ' ', $inv['status']))) ?></span></td>
                    <td><a href="<?= base_url('admin/rental-billing/portal/' . (int) $inv['id']) ?>" class="ds-btn-ghost ds-btn-xs"><i class="ri-eye-line"></i> View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="ds-section-label" style="border-top:none;padding-top:0;">Payment records</div>
    <div class="ds-tbl">
        <?php if (empty($payments)): ?>
            <div class="ds-empty"><i class="ri-bank-card-line"></i><p>No payment records yet.</p></div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table>
            <thead><tr><th>Date</th><th>Invoice #</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p):
                $pDate = $p['payment_date'] ?: $p['created_at'];
                $pNum  = $p['invoice_number'] ?: ('INV-' . str_pad($p['invoice_id'], 5, '0', STR_PAD_LEFT)); ?>
                <tr>
                    <td style="font-size:14px;"><?= $pDate ? date('m/d/Y', strtotime($pDate)) : '—' ?></td>
                    <td><a href="<?= base_url('admin/rental-billing/portal/' . (int) $p['invoice_id']) ?>" style="font-weight:800;font-size:14px;color:var(--accent-text);text-decoration:none;"><?= esc($pNum) ?></a></td>
                    <td style="font-weight:800;">$<?= number_format((float) $p['amount'], 2) ?></td>
                    <td style="font-size:14px;"><?= esc($p['payment_method'] ?: '—') ?></td>
                    <td style="font-size:14px;"><?= esc($p['transaction_id'] ?: '—') ?></td>
                    <td><span class="ds-badge-<?= esc($p['status'], 'attr') ?>"><?= esc(ucfirst(str_replace('_', ' ', $p['status']))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <?php endif; ?>
</div>
<?= $this->endSection() ?>
