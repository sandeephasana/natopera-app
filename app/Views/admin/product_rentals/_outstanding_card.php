<?php
/**
 * One outstanding-rental card (return form). Shared by the selected (pinned) card and the list.
 * @var array $r  row from Admin\ProductRentals::openRows()
 * @var object $svc ProductRentalService (late fee)
 * @var bool $selected
 */
?>
<?php
  $late = $svc->lateFee($r);
      $od   = $r['expected_return_date'] && strtotime($r['expected_return_date']) < time(); ?>
      <div class="ds-card pr-out<?= !empty($selected) ? ' pr-out-sel' : '' ?>" id="a<?= (int) $r['id'] ?>"><div class="ds-card-bd">
        <?php
          // V5.3.001 — money is read from the ORDER, never recomputed from the
          // product's current rental_fee, so a later price change cannot rewrite
          // what this student actually owes.
          $payable = (float) ($r['order_payable'] ?? $r['amount']);
          $paid    = (float) ($r['order_paid'] ?? 0);
          $due     = round($payable - $paid, 2);
          $payLbl  = $payable <= 0 ? 'No fee'
                     : ($due <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid'));
          $payCls  = $payable <= 0 ? 'ds-badge'
                     : ($due <= 0 ? 'ds-badge-active' : ($paid > 0 ? 'ds-badge-pending' : 'ds-badge-overdue'));
          $stuName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: 'Unknown student';
        ?>
        <div class="pr-out-hd">
          <div>
            <strong><?= esc($r['product_name'] ?? '—') ?></strong> &times;<?= (int)$r['quantity'] ?>
            <?php if (!empty($r['category'])): ?>
              <span class="pr-dim">· <?= esc($r['category']) ?></span>
            <?php endif; ?>
            <div class="pr-dim" style="margin-top:4px;">
              <i class="ri-user-line"></i> <?= esc($stuName) ?>
              <?php if (!empty($r['student_code'])): ?> · <?= esc($r['student_code']) ?><?php endif; ?>
            </div>
            <div class="pr-dim" style="margin-top:3px;">
              <i class="ri-calendar-line"></i> Issued <?= esc(date('d M Y', strtotime((string)$r['issue_date']))) ?>
              <?php if (!empty($r['bill_id'])): ?>
                · <i class="ri-file-list-3-line"></i> <?= esc($r['bill_id']) ?>
              <?php endif; ?>
              <?php if (!empty($r['pay_method'])): ?>
                · <?= esc($r['pay_method']) ?>
              <?php endif; ?>
            </div>
          </div>
          <div>
            <?php if ($r['status'] === 'return_requested'): ?>
              <span class="ds-badge ds-badge-pending"><i class="ri-arrow-go-back-line"></i> Return requested</span>
            <?php endif; ?>
            <span class="ds-badge <?= $od?'ds-badge-overdue':'ds-badge-active' ?>">
              Due <?= esc(date('d M Y', strtotime((string)$r['expected_return_date']))) ?>
            </span>
            <span class="ds-badge <?= $payCls ?>">
              <?= $payLbl ?><?php if ($payable > 0): ?> $<?= number_format($paid,2) ?>/$<?= number_format($payable,2) ?><?php endif; ?>
            </span>
            <?php if ($due > 0): ?><span class="ds-badge ds-badge-overdue">$<?= number_format($due,2) ?> due</span><?php endif; ?>
            <span class="ds-badge">Deposit $<?= number_format((float)$r['deposit'],2) ?></span>
            <?php if ($late > 0): ?><span class="ds-badge ds-badge-pending">Late fee $<?= number_format($late,2) ?></span><?php endif; ?>
            <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/product-rentals/agreement/'.$r['id']) ?>">Agreement</a>
          </div>
        </div>

        <form method="post" action="<?= base_url('admin/product-rentals/return/'.$r['id']) ?>" enctype="multipart/form-data" class="pr-ret">
          <?= csrf_field() ?>
          <div><label class="ds-label">Inspection result</label>
            <select class="ds-input" name="condition" required>
              <option value="good">Good — no charge</option>
              <option value="minor_damage">Minor damage — 25% of deposit</option>
              <option value="major_damage">Major damage — 75% of deposit</option>
              <option value="lost">Lost — charged at item price</option>
            </select>
          </div>
          <div><label class="ds-label">Returned on</label><input class="ds-input" type="date" name="returned_date" value="<?= date('Y-m-d') ?>"></div>
          <div><label class="ds-label">Remarks</label><input class="ds-input" name="remarks" maxlength="500" placeholder="Condition notes"></div>
          <div><label class="ds-label">Photo <span class="ds-help">optional</span></label><input class="ds-input" type="file" name="photo" accept="image/png,image/jpeg,image/webp"></div>
          <div class="pr-ret-act"><button class="ds-btn ds-btn-primary" type="submit">Record return</button></div>
        </form>
      </div></div>
