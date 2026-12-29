<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  $money = fn ($n) => '$' . number_format((float) $n, 2);
  $digValid = function ($a) {
      if ($a['kind'] === 'purchase') return (int) $a['fee_collected'] === 1;
      return $a['status'] === 'active' && (empty($a['expected_return_date']) || $a['expected_return_date'] >= date('Y-m-d'));
  };
?>
<style>
.st{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:18px 22px 50px;color:#111111;}
.st h2{font-size:23px;font-weight:900;margin:0 0 2px;} .st .sub{font-size:14.5px;color:#000;margin:0 0 16px;}
.sl{font-size:12.5px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:#000;display:flex;align-items:center;gap:10px;margin:22px 0 12px;}
.sl::after{content:'';flex:1;height:1px;background:#e5e8f2;}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:13px;}
.pc{background:#fff;border:1px solid #e5e7eb;border-radius:15px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 2px 10px rgba(17, 24, 39,.05);}
.pc-img{height:118px;background:linear-gradient(135deg,#f3f4f6,#e0f2fe);display:flex;align-items:center;justify-content:center;font-size:40px;color:#7dd3fc;position:relative;}
.pc-img img{width:100%;height:100%;object-fit:cover;}
.pc-kind{position:absolute;top:8px;left:8px;border-radius:7px;padding:2px 9px;font-size:12px;font-weight:800;text-transform:uppercase;}
.k-purchase{background:#dbeafe;color:#1e40af;}.k-rental{background:#fef3c7;color:#92400e;}.k-both{background:#dcfce7;color:#166534;}
.pc-dig{position:absolute;top:8px;right:8px;background:#dcfce7;color:#15803d;border-radius:7px;padding:2px 8px;font-size:12px;font-weight:800;}
.pc-bd{padding:11px 13px;flex:1;}
.pc-name{font-size:16px;font-weight:800;line-height:1.25;} .pc-cat{font-size:13px;color:#9099b0;margin-top:2px;}
.pc-price{margin-top:9px;font-size:17px;font-weight:900;color:#0369a1;} .pc-price small{font-size:13px;color:#9099b0;font-weight:700;}
.pc-ft{display:flex;flex-direction:column;gap:6px;padding:11px 13px;border-top:1px solid #f1f2f4;}
.b{display:inline-flex;align-items:center;justify-content:center;gap:6px;border-radius:10px;padding:9px 12px;font-size:14.5px;font-weight:800;cursor:pointer;border:none;text-decoration:none;width:100%;box-sizing:border-box;font-family:inherit;}
.b-buy{background:var(--accent-grad);color:#fff;}
.b-rent{background:#fff;color:#0369a1;border:1px solid #dfe2e7;}
.myp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;}
.myp{background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 2px 10px rgba(17, 24, 39,.05);padding:13px 14px;display:flex;flex-direction:column;gap:9px;}
.myp-top{display:flex;align-items:center;gap:11px;}
.myp-ic{width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:19px;flex:0 0 auto;}
.myp-name{font-weight:800;font-size:15.5px;line-height:1.25;} .myp-sub{font-size:13px;color:#9099b0;margin-top:2px;}
.myp-meta{font-size:13.5px;color:#6b7185;font-weight:600;display:flex;align-items:center;gap:6px;}
.myp-act{display:flex;gap:7px;flex-wrap:wrap;}
.sb{border-radius:6px;padding:2px 9px;font-size:12px;font-weight:800;text-transform:capitalize;}
.s-active{background:#dbeafe;color:#1e40af;}.s-overdue{background:#fee2e2;color:#b91c1c;}.s-returned{background:#d1fae5;color:#065f46;}.s-purchased{background:#e0f2fe;color:#0369a1;}.s-damaged{background:#fef3c7;color:#92400e;}.s-lost{background:#f3f4f6;color:#000;}
.lnk{display:inline-flex;align-items:center;gap:5px;border-radius:9px;padding:6px 12px;font-size:13.5px;font-weight:700;text-decoration:none;white-space:nowrap;}
.lnk-pay{background:#fef3c7;color:#92400e;} .lnk-dl{background:#dcfce7;color:#15803d;}
/* V5.1.000 — remove an unpaid order. Same .lnk shape as the others so the row
   wraps identically on small screens. */
.lnk-del{background:#fee2e2;color:#b91c1c;border:none;cursor:pointer;font-family:inherit;}
.lnk-ret{background:#dbeafe;color:#1e40af;border:none;cursor:pointer;font-family:inherit;}
.lnk-ret:hover{background:#bfdbfe;}
.lnk-del:hover{background:#fecaca;}
.empty{padding:40px;text-align:center;color:#b6bccb;font-size:15px;background:#fff;border-radius:14px;border:2px dashed #e5e7eb;}
</style>

<div class="st">
  <h2>Store</h2>
  <p class="sub">Buy or rent school resources from your school</p>

  <?php foreach(['success'=>['#d1fae5','#065f46','ri-checkbox-circle-line'],'error'=>['#fee2e2','#b91c1c','ri-error-warning-line']] as $k=>$f): if(session()->getFlashdata($k)): ?>
    <div style="background:<?= $f[0] ?>;border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;color:<?= $f[1] ?>;font-weight:600;"><i class="<?= $f[2] ?>"></i> <?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <!-- My products -->
  <?php if(!empty($mine)): ?>
  <div class="sl"><i class="ri-archive-line"></i> My School Resources</div>
  <div class="myp-grid">
    <?php foreach($mine as $a):
      // pay-state: paid | verifying (payment submitted, finance reviewing) | unpaid
      $isRental = $a['kind'] === 'rental';
      $state = $a['fee_collected'] ? 'paid' : (((int)($a['pending_pay'] ?? 0)) > 0 ? 'verifying' : 'unpaid');
      $stCfg = $isRental
        ? ['lbl'=>ucfirst($a['disp_status']), 'cls'=>'s-'.$a['disp_status']]
        : ($state==='paid' ? ['lbl'=>'Paid','cls'=>'s-returned'] : ($state==='verifying' ? ['lbl'=>'Verifying','cls'=>'s-purchased'] : ['lbl'=>'Unpaid','cls'=>'s-overdue']));
    ?>
      <?php
        // V5.2.000 — rental money comes from the ORDER, never from the product
        // price: payable/paid/remaining are the authoritative invoice figures.
        $rPayable = (float) ($a['order_payable'] ?? $a['amount']);
        $rPaid    = (float) ($a['order_paid'] ?? 0);
        $rDue     = round($rPayable - $rPaid, 2);
      ?>
      <div class="myp">
        <div class="myp-top">
          <span class="myp-ic" style="background:<?= $isRental?'#fef3c7;color:#d97706':'#dbeafe;color:#1e40af' ?>;"><i class="ri-<?= !empty($a['digital_file'])?'disc-line':($isRental?'t-shirt-line':'shopping-bag-3-line') ?>"></i></span>
          <div style="flex:1;min-width:0;">
            <div class="myp-name"><?= esc($a['product_name'] ?: 'Product') ?></div>
            <div class="myp-sub"><?= $money($a['amount']) ?> · <?= $isRental?'Rental':'Purchase' ?></div>
          </div>
          <span class="sb <?= $stCfg['cls'] ?>"><?= esc($stCfg['lbl']) ?></span>
        </div>
        <div class="myp-meta">
          <?php if($isRental): ?>
            <i class="ri-calendar-event-line"></i> Issued <?= date('d M', strtotime($a['issue_date'])) ?> · <?= $a['returned_date'] ? 'returned '.date('d M', strtotime($a['returned_date'])) : 'due '.($a['expected_return_date']?date('d M', strtotime($a['expected_return_date'])):'—') ?>
            <?php if($rPayable > 0): ?>
              <br><i class="ri-money-dollar-circle-line" style="color:<?= $rDue > 0 ? '#d97706' : '#059669' ?>;"></i>
              Paid <?= $money($rPaid) ?> of <?= $money($rPayable) ?><?= $rDue > 0 ? ' · remaining '.$money($rDue) : ' · fully paid' ?>
            <?php endif; ?>
          <?php elseif($state==='verifying'): ?>
            <i class="ri-time-line" style="color:#d97706;"></i> Payment submitted — awaiting school verification
          <?php elseif($state==='unpaid'): ?>
            <i class="ri-error-warning-line" style="color:#ef4444;"></i> Purchased <?= date('d M', strtotime($a['issue_date'])) ?> — payment pending
          <?php else: ?>
            <i class="ri-checkbox-circle-line" style="color:#059669;"></i> Purchased <?= date('d M Y', strtotime($a['issue_date'])) ?>
          <?php endif; ?>
        </div>
        <?php
          $dl = !empty($a['digital_file']) && $digValid($a);
          // Rental actions: pay while money is outstanding; return while held.
          $rCanPay    = $isRental && $rDue > 0 && !empty($a['order_id']);
          $rCanReturn = $isRental && in_array($a['status'], ['active','overdue'], true);
          $rReturning = $isRental && $a['status'] === 'return_requested';
        ?>
        <?php if($rReturning): ?>
          <div class="myp-meta"><i class="ri-time-line" style="color:#d97706;"></i> Return in progress — awaiting school confirmation</div>
        <?php endif; ?>
        <?php if(($state==='unpaid' && !$isRental && !empty($a['order_id'])) || $rCanPay || $rCanReturn || $dl): ?>
        <div class="myp-act">
          <?php if($rCanPay): ?>
            <a class="lnk lnk-pay" href="<?= base_url('student/pay/'.$a['order_id']) ?>"><i class="ri-bank-card-line"></i> Pay <?= $money($rDue) ?></a>
          <?php endif; ?>
          <?php if($rCanReturn): ?>
            <form method="POST" action="<?= base_url('student/store/return/'.$a['id']) ?>" style="display:inline;"
                  onsubmit="return confirm('Return &quot;<?= esc(addslashes($a['product_name'] ?: 'this product'), 'attr') ?>&quot;?\n\nYour school will confirm once they have received it.');">
              <?= csrf_field() ?>
              <button type="submit" class="lnk lnk-ret"><i class="ri-arrow-go-back-line"></i> Return School Resource</button>
            </form>
          <?php endif; ?>
          <?php if($state==='unpaid' && !$isRental && !empty($a['order_id'])): ?>
            <a class="lnk lnk-pay" href="<?= base_url('student/pay/'.$a['order_id']) ?>"><i class="ri-bank-card-line"></i> Pay now</a>
            <?php /* V5.1.000 — only ever rendered in the unpaid branch, so a paid,
                     verifying, refunded or rental item never shows it. The server
                     re-checks ownership, tenant and unpaid state regardless. */ ?>
            <form method="POST" action="<?= base_url('student/store/cancel/'.$a['order_id']) ?>" style="display:inline;"
                  onsubmit="return confirm('Remove your unpaid order for &quot;<?= esc(addslashes($a['product_name'] ?: 'this product'), 'attr') ?>&quot;?\n\nThe order will be cancelled. Nothing you have already paid is affected.');">
              <?= csrf_field() ?>
              <button type="submit" class="lnk lnk-del"><i class="ri-delete-bin-6-line"></i> Delete</button>
            </form>
          <?php endif; ?>
          <?php if($dl): ?>
            <a class="lnk lnk-dl" href="<?= base_url('student/store/file/'.$a['id']) ?>" target="_blank"><i class="ri-download-cloud-line"></i> Download</a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Catalogue -->
  <div class="sl"><i class="ri-store-2-line"></i> Available School Resources</div>
  <?php if(empty($products)): ?>
    <div class="ds-empty"><i class="ri-store-2-line" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>No school resources available right now.</div>
  <?php else: ?>
  <div class="grid">
    <?php foreach($products as $p): $kn=$p['kind']; ?>
    <div class="pc">
      <div class="pc-img">
        <?php if(!empty($p['image']) && is_file(FCPATH.$p['image'])): ?><img src="<?= base_url($p['image']) ?>" alt="">
        <?php else: ?><i class="ri-<?= $kn==='rental'?'t-shirt-line':'shopping-bag-3-line' ?>"></i><?php endif; ?>
        <span class="pc-kind k-<?= $kn ?>"><?= $kn==='both'?'Buy / Rent':$kn ?></span>
        <?php if(!empty($p['digital_file'])): ?><span class="pc-dig"><i class="ri-disc-line"></i> Digital</span><?php endif; ?>
      </div>
      <div class="pc-bd">
        <div class="pc-name"><?= esc($p['name']) ?></div>
        <div class="pc-cat"><?= esc($p['category'] ?: '—') ?></div>
        <?php if(!empty($p['description'])): ?><div class="mt" style="margin-top:6px;"><?= esc(mb_strimwidth($p['description'],0,70,'…')) ?></div><?php endif; ?>
        <div class="pc-price">
          <?php if($kn!=='rental'): ?><?= $money($p['price']) ?><?php endif; ?>
          <?php if($kn==='both'): ?> <small>· or <?= $money($p['rental_fee']) ?>/rental</small>
          <?php elseif($kn==='rental'): ?><?= $money($p['rental_fee']) ?> <small>/rental<?= $p['security_deposit']>0?' · '.$money($p['security_deposit']).' deposit':'' ?></small><?php endif; ?>
        </div>
      </div>
      <div class="pc-ft">
        <?php if($kn!=='rental'): ?>
          <form method="POST" action="<?= base_url('student/store/buy/'.$p['id']) ?>" style="margin:0;"><?= csrf_field() ?>
            <input type="hidden" name="quantity" value="1">
            <button class="b b-buy"><i class="ri-shopping-cart-2-line"></i> Buy <?= $money($p['price']) ?></button>
          </form>
        <?php endif; ?>
        <?php if($kn!=='purchase'): ?>
          <form method="POST" action="<?= base_url('student/store/request/'.$p['id']) ?>" style="margin:0;"><?= csrf_field() ?>
            <button class="b b-rent"><i class="ri-hand-coin-line"></i> Request to Rent</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
