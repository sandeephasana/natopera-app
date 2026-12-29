<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * V7.0.000 — one rental-affiliate resource rental, school side: overview,
 * money, payment history, timeline, and ONLY the actions valid for its state
 * (AffiliateRentalService::adminActions — the server enforces the same list).
 *
 * @var array $r         AffiliateRentalService::get() row (decorated)
 * @var array $payments  submissions for the invoice (approved / pending / rejected)
 */
$usd  = fn($v): string => '$' . number_format((float) $v, 2);
$d    = fn(?string $s): string => $s ? date('M d, Y', strtotime($s)) : '—';
$dt   = fn(?string $s): string => $s ? date('M d, Y g:i A', strtotime($s)) : '—';
$PILL = ['pending' => ['#e0f2fe', '#0369a1'], 'payment_pending' => ['#fef3c7', '#92400e'], 'partially_paid' => ['#fef3c7', '#92400e'],
         'paid' => ['#d1fae5', '#065f46'], 'active' => ['#e0f2fe', '#075985'], 'overdue' => ['#fee2e2', '#991b1b'],
         'return_requested' => ['#ffedd5', '#9a3412'], 'completed' => ['#d1fae5', '#065f46'], 'rejected' => ['#fee2e2', '#991b1b'],
         'cancelled' => ['#f1f5f9', '#475569'], 'expired' => ['#f1f5f9', '#475569']];
[$pb, $pf] = $PILL[$r['state']] ?? $PILL['cancelled'];
$acts = $r['admin_actions'];
$base = base_url('admin/product-rentals/affiliate/' . (int) $r['id']);
$pct  = $r['fee_total'] > 0 ? min(100, (int) round($r['paid'] / $r['fee_total'] * 100)) : 100;
?>
<style>
.arv { font-family: inherit; color: var(--text-primary, #111111); padding-bottom: 40px; }
.arv * { box-sizing: border-box; }
.arv-back { display: inline-flex; align-items: center; gap: 6px; font-size: 15px; font-weight: 700; color: var(--text-secondary, #6b7280); text-decoration: none; margin-bottom: 12px; }
.arv-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
.arv-eyebrow { font-size: 13px; font-weight: 800; letter-spacing: .7px; text-transform: uppercase; color: var(--text-secondary, #6b7280); margin-bottom: 4px; }
.arv-title { font-size: 26px; font-weight: 900; margin: 0; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.arv-sub { margin: 4px 0 0; font-size: 16px; color: var(--text-secondary, #6b7280); font-weight: 600; }
.pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 20px; padding: 5px 12px 5px 10px; font-size: 14px; font-weight: 800; white-space: nowrap; }
.pill::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; opacity: .85; }
.arv-alert { border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; font-size: 15.5px; font-weight: 700; display: flex; gap: 9px; align-items: center; }
.arv-alert.ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; } .arv-alert.err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; }
.arv-grid { display: grid; grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); gap: 16px; align-items: start; }
.card { background: var(--bg-card, #fff); border: 1px solid var(--border-color, #e5e7eb); border-radius: 18px; box-shadow: 0 4px 18px rgba(0,0,0,.03); margin-bottom: 16px; overflow: hidden; }
.card-hd { padding: 14px 20px; border-bottom: 1px solid var(--border-color, #e5e7eb); display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.card-hd h3 { margin: 0; font-size: 17px; font-weight: 900; display: flex; align-items: center; gap: 9px; } .card-hd h3 i { color: var(--accent, #0ea5e9); }
.card-bd { padding: 18px 20px; }
.ov { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
.ov-item { background: var(--bg-card-2, #f8fafc); border: 1px solid var(--border-color, #e5e7eb); border-radius: 14px; padding: 12px 14px; min-width: 0; }
.ov-item .k { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; color: var(--text-secondary, #6b7280); margin-bottom: 5px; }
.ov-item .v { font-size: 16px; font-weight: 800; word-break: break-word; } .ov-item .s { font-size: 14px; color: var(--text-secondary, #6b7280); font-weight: 600; margin-top: 3px; }
.money { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
.money-item { border-radius: 14px; padding: 14px 16px; border: 1px solid var(--border-color, #e5e7eb); background: var(--bg-card-2, #f8fafc); }
.money-item .k { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; color: var(--text-secondary, #6b7280); }
.money-item .v { font-size: 24px; font-weight: 900; margin-top: 4px; font-variant-numeric: tabular-nums; }
.money-item.paid .v { color: #059669; } .money-item.due .v { color: #b45309; } .money-item.due.ok .v { color: #059669; }
.bar { height: 8px; border-radius: 5px; background: var(--border-color, #e5e7eb); overflow: hidden; margin-top: 12px; } .bar > span { display: block; height: 100%; background: linear-gradient(90deg, #0ea5e9, #7dd3fc); }
.tbl { width: 100%; border-collapse: collapse; } .tbl th { font-size: 12.5px; font-weight: 800; color: var(--text-secondary, #6b7280); text-transform: uppercase; letter-spacing: .6px; padding: 10px 14px; border-bottom: 1px solid var(--border-color, #e5e7eb); text-align: left; background: var(--bg-card-2, #f8fafc); white-space: nowrap; }
.tbl td { padding: 11px 14px; border-bottom: 1px solid var(--border-color, #e5e7eb); font-size: 15px; vertical-align: middle; } .tbl tr:last-child td { border-bottom: none; }
.scroll { overflow-x: auto; }
.ppill { border-radius: 20px; padding: 3px 10px; font-size: 13px; font-weight: 800; display: inline-block; }
.ppill.approved { background: #d1fae5; color: #065f46; } .ppill.rejected { background: #fee2e2; color: #991b1b; } .ppill.pending_verification { background: #fef3c7; color: #92400e; }
.tl { list-style: none; margin: 0; padding: 0; } .tl li { display: flex; gap: 12px; padding: 8px 0; border-bottom: 1px dashed var(--border-color, #e5e7eb); font-size: 15px; } .tl li:last-child { border-bottom: none; }
.tl i { color: var(--accent, #0ea5e9); font-size: 18px; flex: 0 0 auto; margin-top: 1px; } .tl b { display: block; } .tl span { color: var(--text-secondary, #6b7280); font-size: 14px; }
.act { display: flex; flex-direction: column; gap: 12px; }
.act form { margin: 0; }
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; border-radius: 11px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; border: 1.5px solid var(--border-color, #e5e7eb); background: var(--bg-card, #fff); color: var(--text-primary, #111111); font-family: inherit; width: 100%; }
.btn.ok { background: #059669; border-color: #059669; color: #fff; } .btn.no { background: #fee2e2; border-color: #fecaca; color: #b91c1c; } .btn.pri { background: var(--accent-grad); border-color: transparent; color: #fff; } .btn.warn { background: #fff7ed; border-color: #fed7aa; color: #9a3412; }
.fld { display: flex; flex-direction: column; gap: 5px; margin-bottom: 10px; } .fld label { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .5px; color: var(--text-secondary, #6b7280); }
.fld input, .fld select, .fld textarea { width: 100%; padding: 9px 12px; border: 1.5px solid var(--border-color, #e5e7eb); border-radius: 10px; font-size: 15px; font-family: inherit; background: var(--bg-card-2, #f8fafc); color: var(--text-primary, #111111); }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.note { font-size: 14px; color: var(--text-secondary, #6b7280); line-height: 1.5; }
.empty { padding: 18px 20px; color: var(--text-secondary, #6b7280); font-size: 15.5px; font-weight: 600; }
@media (max-width: 1000px) { .arv-grid { grid-template-columns: 1fr; } .ov { grid-template-columns: 1fr 1fr; } }
@media (max-width: 640px) { .ov, .money, .two { grid-template-columns: 1fr; } .arv-title { font-size: 22px; } }
</style>

<div class="arv">
  <a data-back href="<?= base_url('admin/product-rentals') ?>" class="arv-back"><i class="ri-arrow-left-line"></i> Back to Rentals</a>
  <div class="arv-head">
    <div>
      <div class="arv-eyebrow">Rental Affiliate · Resource Rental</div>
      <h1 class="arv-title">#<?= (int) $r['id'] ?> · <?= esc($r['product_name']) ?> <span class="pill" style="background:<?= $pb ?>;color:<?= $pf ?>;"><?= esc($r['label']) ?></span></h1>
      <p class="arv-sub"><?= esc($r['affiliate_name']) ?> · <?= (int) $r['quantity'] ?> × · <?= $d($r['requested_from']) ?> – <?= $d($r['requested_to']) ?></p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <?php if ($r['invoice_id']): ?><a href="<?= base_url('admin/rental-billing/view/' . (int) $r['invoice_id']) ?>" class="btn" style="width:auto;"><i class="ri-bill-line"></i> Invoice <?= esc($r['invoice_number']) ?></a><?php endif; ?>
      <a href="<?= base_url('admin/rental-affiliates/view/' . (int) $r['affiliate_id']) ?>" class="btn" style="width:auto;"><i class="ri-home-office-line"></i> Affiliate</a>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?><div class="arv-alert ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?><div class="arv-alert err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <div class="arv-grid">
    <div>
      <div class="card">
        <div class="card-hd"><h3><i class="ri-file-list-3-line"></i> Rental Overview</h3></div>
        <div class="card-bd">
          <div class="ov">
            <div class="ov-item"><div class="k">Affiliate</div><div class="v"><?= esc($r['affiliate_name']) ?></div><div class="s"><?= ucfirst(esc($r['affiliate_status'])) ?></div></div>
            <div class="ov-item"><div class="k">Resource</div><div class="v"><?= esc($r['product_name']) ?></div><div class="s"><?= esc($r['product_category'] ?: '') ?> · stock <?= (int) $r['stock'] ?></div></div>
            <div class="ov-item"><div class="k">Quantity</div><div class="v"><?= (int) $r['quantity'] ?></div><div class="s"><?= $usd($r['unit_fee']) ?> each · deposit <?= $usd($r['unit_deposit']) ?> each</div></div>
            <div class="ov-item"><div class="k">Rental Period</div><div class="v"><?= $d($r['requested_from']) ?> – <?= $d($r['requested_to']) ?></div></div>
            <div class="ov-item"><div class="k">Requested</div><div class="v"><?= $dt($r['created_at']) ?></div><?php if (!empty($r['notes'])): ?><div class="s"><?= esc($r['notes']) ?></div><?php endif; ?></div>
            <div class="ov-item"><div class="k">Decision</div><div class="v"><?= $r['decided_at'] ? ucfirst(esc($r['status'] === 'fulfilled' ? 'approved' : $r['status'])) : '—' ?></div><div class="s"><?= $r['decided_at'] ? $dt($r['decided_at']) . ($r['decided_by_name'] ? ' · ' . esc($r['decided_by_name']) : '') : 'awaiting review' ?><?= !empty($r['decision_note']) ? ' · ' . esc($r['decision_note']) : '' ?></div></div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-hd"><h3><i class="ri-money-dollar-circle-line"></i> Payment</h3><?php if ($r['invoice_id']): ?><span class="note">invoice <?= esc($r['invoice_number']) ?> · <?= ucfirst(str_replace('_', ' ', esc($r['invoice_status']))) ?> · due <?= $d($r['invoice_due']) ?></span><?php endif; ?></div>
        <div class="card-bd">
          <div class="money">
            <div class="money-item"><div class="k">Rental Fee</div><div class="v"><?= $usd($r['fee_total']) ?></div></div>
            <div class="money-item paid"><div class="k">Paid</div><div class="v"><?= $usd($r['paid']) ?></div></div>
            <div class="money-item due <?= $r['balance'] <= 0.005 ? 'ok' : '' ?>"><div class="k">Balance</div><div class="v"><?= $usd($r['balance']) ?></div></div>
          </div>
          <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
          <div class="note" style="margin-top:8px;"><?= $r['fee_total'] <= 0.005 ? 'No fee for this rental.' : $pct . '% paid' ?><?= $r['deposit_total'] > 0 ? ' · security deposit ' . $usd($r['deposit_total']) . ' handled at issue/return (not invoiced)' : '' ?></div>
        </div>
        <?php if (empty($payments)): ?><div class="empty">No payments yet.</div><?php else: ?>
        <div class="scroll"><table class="tbl">
          <thead><tr><th>Date</th><th>Reference</th><th>Amount</th><th>Method</th><th>Status</th><th>Recorded / Reviewed by</th></tr></thead>
          <tbody><?php foreach ($payments as $p): ?>
            <tr><td><?= $d($p['payment_date']) ?></td><td><?= esc($p['transaction_id'] ?: '—') ?></td><td style="font-weight:900;"><?= $usd($p['amount']) ?></td><td><?= esc($p['payment_method'] ?: '—') ?></td>
              <td><span class="ppill <?= esc($p['status'], 'attr') ?>"><?= ucfirst(str_replace('_', ' ', $p['status'])) ?></span></td>
              <td><?= $p['first_name'] ? esc($p['first_name'] . ' ' . $p['last_name']) : '—' ?><?= !empty($p['review_notes']) ? '<div class="note">' . esc($p['review_notes']) . '</div>' : '' ?></td></tr>
          <?php endforeach; ?></tbody>
        </table></div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-hd"><h3><i class="ri-history-line"></i> Timeline</h3></div>
        <div class="card-bd"><ul class="tl">
          <li><i class="ri-send-plane-line"></i><div><b>Requested</b><span><?= $dt($r['created_at']) ?> · <?= (int) $r['quantity'] ?> × <?= esc($r['product_name']) ?></span></div></li>
          <?php if ($r['decided_at']): ?><li><i class="ri-<?= $r['status'] === 'rejected' ? 'close-circle' : 'checkbox-circle' ?>-line"></i><div><b><?= $r['status'] === 'rejected' ? 'Rejected' : 'Approved' ?></b><span><?= $dt($r['decided_at']) ?><?= $r['decided_by_name'] ? ' · ' . esc($r['decided_by_name']) : '' ?></span></div></li><?php endif; ?>
          <?php if ($r['invoice_id']): ?><li><i class="ri-bill-line"></i><div><b>Invoice <?= esc($r['invoice_number']) ?> · <?= $usd($r['invoice_amount']) ?></b><span><?= ucfirst(str_replace('_', ' ', $r['invoice_status'])) ?><?= $r['invoice_paid_at'] ? ' · paid ' . $dt($r['invoice_paid_at']) : '' ?></span></div></li><?php endif; ?>
          <?php if ($r['assign_id']): ?><li><i class="ri-hand-coin-line"></i><div><b>Issued</b><span><?= $d($r['issue_date']) ?> · assignment #<?= (int) $r['assign_id'] ?> · return by <?= $d($r['expected_return_date']) ?></span></div></li><?php endif; ?>
          <?php if ($r['state'] === 'return_requested'): ?><li><i class="ri-arrow-go-back-line"></i><div><b>Return requested</b><span>still with the affiliate — unavailable until accepted</span></div></li><?php endif; ?>
          <?php if ($r['returned_date']): ?><li><i class="ri-checkbox-circle-line"></i><div><b>Returned · <?= str_replace('_', ' ', esc($r['return_condition'] ?: 'good')) ?></b><span><?= $d($r['returned_date']) ?> · late <?= $usd($r['late_fee']) ?> · damage <?= $usd($r['damage_fee']) ?> · loss <?= $usd($r['loss_fee']) ?> · deposit refunded <?= $usd($r['deposit_refunded']) ?><?= !empty($r['return_remarks']) ? ' · ' . esc($r['return_remarks']) : '' ?></span></div></li><?php endif; ?>
        </ul></div>
      </div>
    </div>

    <div>
      <div class="card">
        <div class="card-hd"><h3><i class="ri-flashlight-line"></i> Actions</h3><span class="note"><?= esc($r['label']) ?></span></div>
        <div class="card-bd act">
          <?php if (in_array('approve', $acts, true)): ?>
            <form method="post" action="<?= $base ?>/approve"><?= csrf_field() ?>
              <div class="fld"><label>Note to affiliate (optional)</label><input name="note" maxlength="255"></div>
              <button class="btn ok" onclick="return confirm('Approve this request? <?= $r['fee_total'] > 0.005 ? 'An invoice for ' . $usd($r['fee_total']) . ' will be raised.' : 'No fee — it becomes ready to issue.' ?>')"><i class="ri-check-line"></i> Approve<?= $r['fee_total'] > 0.005 ? ' & raise invoice ' . $usd($r['fee_total']) : '' ?></button>
            </form>
            <form method="post" action="<?= $base ?>/reject"><?= csrf_field() ?>
              <div class="fld"><label>Reason (optional)</label><input name="reason" maxlength="255"></div>
              <button class="btn no" onclick="return confirm('Reject this request?')"><i class="ri-close-line"></i> Reject</button>
            </form>
          <?php endif; ?>
          <?php if (in_array('record_payment', $acts, true)): ?>
            <form method="post" action="<?= $base ?>/record-payment"><?= csrf_field() ?>
              <div class="two">
                <div class="fld"><label>Amount (balance <?= $usd($r['balance']) ?>)</label><input type="number" step="0.01" min="0.01" max="<?= $r['balance'] ?>" name="amount" value="<?= $r['balance'] ?>" required></div>
                <div class="fld"><label>Date</label><input type="date" name="date" value="<?= date('Y-m-d') ?>"></div>
              </div>
              <div class="two">
                <div class="fld"><label>Method</label><select name="method"><?php foreach (['Cash', 'Zelle', 'Bank transfer', 'Card', 'Cheque', 'Other'] as $m): ?><option><?= $m ?></option><?php endforeach; ?></select></div>
                <div class="fld"><label>Reference</label><input name="reference" maxlength="120" placeholder="transaction / cheque #"></div>
              </div>
              <div class="fld"><label>Notes</label><input name="notes" maxlength="255"></div>
              <button class="btn pri"><i class="ri-money-dollar-circle-line"></i> Record Payment</button>
              <div class="note" style="margin-top:8px;">The affiliate can also pay from its portal; both paths update the same invoice and balance.</div>
            </form>
          <?php endif; ?>
          <?php if (in_array('issue', $acts, true)): ?>
            <form method="post" action="<?= $base ?>/issue"><?= csrf_field() ?>
              <button class="btn pri" onclick="return confirm('Issue <?= (int) $r['quantity'] ?> × <?= esc($r['product_name'], 'js') ?> to <?= esc($r['affiliate_name'], 'js') ?>?')"><i class="ri-hand-coin-line"></i> Issue Resource</button>
              <div class="note" style="margin-top:8px;">Checks stock and the rental dates again before issuing. Return expected <?= $d($r['requested_to']) ?>.</div>
            </form>
          <?php endif; ?>
          <?php if (in_array('request_return', $acts, true)): ?>
            <form method="post" action="<?= $base ?>/request-return"><?= csrf_field() ?>
              <button class="btn warn" onclick="return confirm('Ask the affiliate to return this resource?')"><i class="ri-arrow-go-back-line"></i> Request Return</button>
            </form>
          <?php endif; ?>
          <?php if (in_array('accept_return', $acts, true)): ?>
            <form method="post" action="<?= $base ?>/accept-return" enctype="multipart/form-data"><?= csrf_field() ?>
              <div class="two">
                <div class="fld"><label>Condition</label><select name="condition"><option value="good">Good</option><option value="minor_damage">Minor damage</option><option value="major_damage">Major damage</option><option value="lost">Lost</option></select></div>
                <div class="fld"><label>Returned on</label><input type="date" name="returned_date" value="<?= date('Y-m-d') ?>"></div>
              </div>
              <div class="fld"><label>Remarks</label><input name="remarks" maxlength="500"></div>
              <div class="fld"><label>Photo (optional)</label><input type="file" name="photo" accept="image/png,image/jpeg,image/webp"></div>
              <button class="btn ok" onclick="return confirm('Accept the return and complete this rental? Stock becomes available again.')"><i class="ri-checkbox-circle-line"></i> Accept Return & Complete</button>
            </form>
          <?php endif; ?>
          <?php if (!$acts): ?><div class="note">No actions — this rental is <?= esc(strtolower($r['label'])) ?>.</div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
