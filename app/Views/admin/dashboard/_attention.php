<?php
/**
 * Section 2 — Today's Attention (V2.2.000). Compact layout with Icon + Count on top.
 */
$res = $attention['resources'] ?? ['purchase_due' => 0, 'purchase_open' => 0, 'rental_due' => 0, 'rental_open' => 0, 'pending_returns' => 0, 'overdue' => 0];
$money = static fn ($v) => '$' . number_format((float) $v, floor((float) $v) == (float) $v ? 0 : 2);
$cards = [
    ['key' => 'verification',   'n' => $attention['verification']['count'],   'label' => 'Update Payments',   'sub' => 'awaiting verification', 'icon' => 'ri-secure-payment-line',    'tone' => 'red',    'act' => 'Verify', 'url' => base_url('admin/payment-approvals')],

    // V5.9.501 — all open invoices for the selected semester (was: due today only).
    ['key' => 'due_today',      'n' => $attention['due_today']['count'],      'label' => 'Unpaid Invoices',   'sub' => $attention['due_today']['sub'] ?? 'unpaid',  'icon' => 'ri-bill-line',              'tone' => 'amber',  'act' => 'Review', 'url' => base_url($attention['due_today']['url'] ?? 'admin/invoices?status=outstanding')],
    ['key' => 'attendance',     'n' => $attention['attendance']['count'],     'label' => 'Mark Attendance',   'sub' => 'not yet marked',        'icon' => 'ri-calendar-check-line',    'tone' => 'blue',   'act' => 'Mark now', 'url' => base_url('admin/school-attendance')],
    ['key' => 'pending_reg',    'n' => $attention['pending_reg']['count'],    'label' => 'New Registration',  'sub' => 'awaiting approval',     'icon' => 'ri-user-add-line',          'tone' => 'purple', 'act' => 'Approve', 'url' => base_url('admin/students?status=pending')],
    ['key' => 'classes_today',  'n' => $attention['classes_today']['count'],  'label' => 'Classes',           'sub' => 'scheduled today',             'icon' => 'ri-time-line',              'tone' => 'teal',   'act' => 'Open', 'url' => base_url('admin/calendar')],
    ['key' => 'events',         'n' => $attention['events']['count'],         'label' => 'Performances',      'sub' => 'upcoming',              'icon' => 'ri-mic-2-line',             'tone' => 'pink',   'act' => 'View', 'url' => base_url('admin/school-events')],
    // V5.9.603 — "School Resources" replaces "Product Returns": purchase dues, rental dues and
    // pending returns (ProductAssignmentModel::dashboardResources(); school-wide, product
    // invoices carry no semester). n = open product invoices + items still out.
    ['key' => 'resources', 'n' => (int) ($res['purchase_open'] + $res['rental_open'] + $res['pending_returns']), 'label' => 'School Resources', 'sub' => 'dues & returns', 'icon' => 'ri-shopping-bag-3-line', 'tone' => 'amber', 'act' => 'Reports', 'url' => base_url('admin/products/reports')],
    // V2.4.000 — missing DOB / Grade. Links to the pre-filtered roster, where
    // every row offers Edit; the count clears itself as profiles are completed.
    // ['key' => 'profile_incomplete', 'n' => $attention['profile_incomplete']['count'] ?? 0, 'label' => 'Profiles Incomplete', 'sub' => 'missing DOB / Grade', 'icon' => 'ri-user-search-line', 'tone' => 'purple', 'url' => base_url('admin/students?incomplete=1&status=all')],
    
];
$urgent = array_sum(array_column($cards, 'n'));
// V5.9.634 — desktop "action center" header: how many cards still need someone.
$todo  = count(array_filter($cards, static fn ($c) => (int) $c['n'] > 0));
$total = count($cards);
$clear = $total - $todo;
?>
<div class="sd-attn-hd">
  <span class="sd-attn-hd-ic<?= $todo ? '' : ' is-clear' ?>"><i class="<?= $todo ? 'ri-flashlight-fill' : 'ri-checkbox-circle-fill' ?>"></i></span>
  <div class="sd-attn-hd-t">
    <div class="sd-attn-ttl">Today's Attention</div>
    <div class="sd-attn-hd-s"><?= $todo ? $todo . ' of ' . $total . ' need you' : 'Everything is clear' ?></div>
  </div>
  <span class="sd-attn-meter" title="<?= $clear ?> of <?= $total ?> areas have nothing waiting">
    <span class="sd-attn-meter-t"><i style="width:<?= $total ? round(100 * $clear / $total) : 100 ?>%"></i></span>
    <b><?= $clear ?>/<?= $total ?></b> clear
  </span>
</div>
<?php if ($urgent === 0): ?>
  <div class="sd-empty-state">
    <div class="sd-empty-icon t-green"><i class="ri-checkbox-circle-fill"></i></div>
    <div class="sd-empty-title">You're all caught up!</div>
    <div class="sd-empty-sub">Nothing needs urgent attention right now.</div>
  </div>
<?php else: ?>
  <div class="sd-attn-grid">
    <?php foreach ($cards as $c): $zero = (int) $c['n'] === 0; ?>
      <?php if ($c['key'] === 'resources'):
          // V5.9.603 — three figures, each its own link (a card-wide <a> cannot hold links).
          // the invoice list cannot filter product invoices on its own, so dues open the
          // School Resources reports page, whose Outstanding figure is the same productInvoiceTotals().
          $prodDues = base_url('admin/products/reports'); ?>
      <div class="sd-attn-card sd-attn-res sd-attn-<?= $c['tone'] ?><?= $zero ? ' is-zero' : '' ?>">
        <div class="sd-attn-row">
          <span class="sd-attn-ic t-<?= $c['tone'] ?>"><i class="<?= $c['icon'] ?>"></i><?php if (! $zero): ?><span class="sd-attn-dot" aria-hidden="true"></span><?php endif; ?></span>
          <a class="sd-attn-l sd-res-title" href="<?= $c['url'] ?>"><?= esc($c['label']) ?></a>
          <a class="sd-attn-go-l" href="<?= $c['url'] ?>" aria-label="Open School Resources reports"><i class="ri-arrow-right-up-line sd-attn-go" aria-hidden="true"></i></a>
        </div>
        <div class="sd-res-list">
          <a href="<?= $prodDues ?>?dues=purchase#rxDues" title="<?= (int) $res['purchase_open'] ?> unpaid purchase invoice(s)"><span>Purchase Dues</span><b><?= $money($res['purchase_due']) ?></b></a>
          <a href="<?= $prodDues ?>?dues=rental#rxDues" title="<?= (int) $res['rental_open'] ?> unpaid rental invoice(s)"><span>Rental Dues</span><b><?= $money($res['rental_due']) ?></b></a>
          <a href="<?= base_url('admin/product-rentals/outstanding') ?>" title="Rented items still out<?= $res['overdue'] ? ', ' . (int) $res['overdue'] . ' overdue' : '' ?>"><span>Pending Returns</span><b><?= (int) $res['pending_returns'] ?><?php if ($res['overdue']): ?> <em><?= (int) $res['overdue'] ?> overdue</em><?php endif; ?></b></a>
        </div>
        <a class="sd-attn-act" href="<?= $c['url'] ?>"><?= esc($c['act']) ?> <i class="ri-arrow-right-line"></i></a>
      </div>
      <?php continue; endif; ?>
      <a class="sd-attn-card sd-attn-<?= $c['tone'] ?><?= $zero ? ' is-zero' : '' ?>" href="<?= $c['url'] ?>">
        <div class="sd-attn-row">
          <span class="sd-attn-ic t-<?= $c['tone'] ?>"><i class="<?= $c['icon'] ?>"></i><?php if (! $zero): ?><span class="sd-attn-dot" aria-hidden="true"></span><?php endif; ?></span>
          <span class="sd-attn-n"><?= (int) $c['n'] ?></span>
          <i class="ri-arrow-right-up-line sd-attn-go" aria-hidden="true"></i>
        </div>
        <div class="sd-attn-l"><?= esc($c['label']) ?></div>
        <div class="sd-attn-s"><?= esc($c['sub']) ?></div>
        <span class="sd-attn-act" aria-hidden="true"><?php if ($zero): ?><i class="ri-check-line"></i> All clear<?php else: ?><?= esc($c['act']) ?> <i class="ri-arrow-right-line"></i><?php endif; ?></span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
