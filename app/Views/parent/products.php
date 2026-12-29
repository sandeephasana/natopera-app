<?= $this->extend('layouts/parent') ?>
<?= $this->section('content') ?>
<?php
  $money = fn($v) => '$' . number_format((float)$v, 2);
  $date  = fn($d) => $d ? date('M j, Y', strtotime($d)) : '—';
  $stMeta = [
    'purchased' => ['Purchased', 'var(--bg-info,#dbeafe)',    'var(--text-info,#0284c7)'],
    'active'    => ['On Rental', 'var(--accent-light,#e0f2fe)','var(--accent-text,#0369a1)'],
    'returned'  => ['Returned',  'var(--bg-success,#d1fae5)',  'var(--text-success,#065f46)'],
    'overdue'   => ['Overdue',   'var(--bg-danger,#fee2e2)',   'var(--text-danger,#b91c1c)'],
    'damaged'   => ['Damaged',   'var(--bg-warning,#fef3c7)',  'var(--text-warning,#92400e)'],
    'lost'      => ['Lost',      'var(--bg-danger,#fee2e2)',   'var(--text-danger,#b91c1c)'],
  ];
?>
<style>
.pw{padding:20px 24px 55px;}
.pw-hd{margin-bottom:16px;}
.pw-hd h2{font-size:23px;font-weight:900;margin:0 0 3px;color:var(--text-primary);}
.pw-hd p{font-size:15px;color:var(--text-secondary);margin:0;}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:18px;}
.scard{background:var(--card-surface);border:1px solid var(--border-default);border-radius:15px;padding:14px 16px;}
.scard .ic{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:19px;margin-bottom:8px;}
.scard .n{font-size:24px;font-weight:900;color:var(--text-primary);line-height:1;}
.scard .t{font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;margin-top:4px;}
.card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;overflow:hidden;}
.tbl-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:680px;}
th{text-align:left;font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;padding:12px 14px;border-bottom:1px solid var(--border-default);}
td{padding:12px 14px;border-bottom:1px solid var(--border-default);font-size:14.5px;color:var(--text-body);}
tr:last-child td{border-bottom:none;}
.pname{font-weight:800;color:var(--text-primary);}
.pcat{font-size:12.5px;color:var(--text-secondary);}
.child{display:inline-flex;align-items:center;gap:5px;font-weight:700;}
.kind{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;border-radius:6px;padding:2px 7px;background:var(--bg-card-2,#f5f6f8);color:var(--text-secondary);}
.badge{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;border-radius:20px;padding:3px 9px;}
.empty{padding:44px;text-align:center;color:var(--text-secondary);}
</style>

<div class="pw">
  <div class="pw-hd">
    <h2>School Resources</h2>
    <p>Costumes, rentals and purchases assigned to your children.</p>
  </div>

  <div class="cards">
    <div class="scard"><div class="ic" style="background:var(--accent-light);color:var(--accent-text);"><i class="ri-shopping-bag-3-line"></i></div><div class="n"><?= count($items) ?></div><div class="t">Total Items</div></div>
    <div class="scard"><div class="ic" style="background:var(--bg-info,#dbeafe);color:var(--text-info,#0284c7);"><i class="ri-hand-coin-line"></i></div><div class="n"><?= (int)$rentals ?></div><div class="t">On Rental</div></div>
    <div class="scard"><div class="ic" style="background:var(--bg-danger,#fee2e2);color:var(--text-danger,#b91c1c);"><i class="ri-alarm-warning-line"></i></div><div class="n"><?= (int)$overdue ?></div><div class="t">Overdue</div></div>
    <div class="scard"><div class="ic" style="background:<?= $outstanding>0?'var(--bg-danger,#fee2e2)':'var(--bg-success,#d1fae5)' ?>;color:<?= $outstanding>0?'var(--text-danger,#b91c1c)':'var(--text-success,#065f46)' ?>;"><i class="ri-money-dollar-circle-line"></i></div><div class="n" style="font-size:20px;"><?= $money($outstanding) ?></div><div class="t">Outstanding</div></div>
  </div>

  <div class="card">
    <?php if (empty($items)): ?>
      <div class="empty"><i class="ri-shopping-bag-3-line" style="font-size:38px;display:block;margin-bottom:10px;opacity:.4;"></i>No school resources assigned to your children yet.</div>
    <?php else: ?>
      <div class="tbl-wrap">
        <table>
          <thead><tr><th>School Resource</th><th>Child</th><th>Type</th><th>Status</th><th>Issued</th><th>Return Due</th><th style="text-align:right;">Amount</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): $sm = $stMeta[$it['disp_status'] ?? $it['status']] ?? [$it['status'],'var(--bg-card-2,#f5f6f8)','var(--text-secondary)']; ?>
              <tr>
                <td><div class="pname"><?= esc($it['product_name'] ?? 'Product') ?></div><?php if(!empty($it['category'])): ?><div class="pcat"><?= esc($it['category']) ?></div><?php endif; ?></td>
                <td><span class="child"><i class="ri-user-star-line" style="color:var(--accent);"></i> <?= esc($it['child_name']) ?></span></td>
                <td><span class="kind"><?= esc($it['kind'] ?? '—') ?></span></td>
                <td><span class="badge" style="background:<?= $sm[1] ?>;color:<?= $sm[2] ?>;"><?= esc($sm[0]) ?></span></td>
                <td><?= $date($it['issue_date'] ?? null) ?></td>
                <td><?= ($it['kind'] ?? '')==='rental' ? $date($it['expected_return_date'] ?? null) : '—' ?></td>
                <td style="text-align:right;font-weight:800;color:var(--text-primary);">
                  <?= $money($it['amount'] ?? 0) ?>
                  <?php if (!empty($it['order_due']) && (float)$it['order_due'] > 0): ?>
                    <div style="font-size:12.5px;font-weight:800;color:var(--text-danger,#b91c1c);"><?= $money($it['order_due']) ?> due</div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($outstanding > 0): ?>
    <div style="margin-top:14px;text-align:center;">
      <a href="<?= base_url('parent/fees') ?>" style="display:inline-flex;align-items:center;gap:7px;background:var(--accent-grad);color:#fff;border-radius:11px;padding:11px 20px;font-size:15.5px;font-weight:800;text-decoration:none;"><i class="ri-secure-payment-line"></i> Pay Outstanding Charges</a>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
