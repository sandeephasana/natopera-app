<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $money = fn($n) => '$' . number_format((float)$n, 2); ?>
<style>
/* V5.2.001 — Rental Management. Same token palette as inventory.php so the page
   inherits light/dark theming rather than hard-coding a second look. */
:root{
  --rn-bg:var(--bg-primary,#f5f6f8); --rn-card:var(--bg-card,#fff);
  --rn-text:var(--text-primary,#111111); --rn-sec:var(--text-secondary,#6b7280);
  --rn-border:var(--border-color,#e5e7eb); --rn-accent:var(--accent,#0ea5e9);
}
.rn-wrap{font-family:inherit;background:var(--rn-bg);min-height:100vh;padding:24px 26px 80px;color:var(--rn-text);}
.rn-wrap *{box-sizing:border-box;}
.rn-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:22px;}
.rn-head h1{font-size:28px;font-weight:900;margin:0 0 4px;letter-spacing:-.4px;display:flex;align-items:center;gap:10px;}
.rn-head p{font-size:15.5px;color:var(--rn-sec);margin:0;font-weight:500;}
.rn-btn{display:inline-flex;align-items:center;gap:8px;background:var(--rn-card);color:var(--rn-text);border:1.5px solid var(--rn-border);border-radius:12px;padding:11px 18px;font-size:15.5px;font-weight:700;cursor:pointer;text-decoration:none;font-family:inherit;}
.rn-btn:hover{border-color:var(--rn-accent);color:var(--rn-accent);}
.rn-bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:18px;}
.rn-chip{padding:8px 15px;border-radius:11px;border:1.5px solid var(--rn-border);background:var(--rn-card);font-size:15px;font-weight:700;color:var(--rn-sec);text-decoration:none;}
.rn-chip.on{background:var(--rn-accent);border-color:var(--rn-accent);color:#fff;}
.rn-inp{border:1.5px solid var(--rn-border);border-radius:11px;padding:9px 13px;font-size:15.5px;font-family:inherit;background:var(--rn-card);color:var(--rn-text);min-width:190px;}
.rn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(370px,1fr));gap:16px;}
.rn-card{background:var(--rn-card);border:1px solid var(--rn-border);border-radius:18px;padding:18px 20px;box-shadow:0 4px 14px rgba(0,0,0,.02);}
.rn-top{display:flex;align-items:flex-start;gap:12px;margin-bottom:12px;}
.rn-ic{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;background:#fef3c7;color:#d97706;font-size:22px;flex:none;}
.rn-name{font-size:17px;font-weight:800;line-height:1.3;}
.rn-stu{font-size:14.5px;color:var(--rn-sec);margin-top:2px;}
.rn-badges{display:flex;gap:6px;flex-wrap:wrap;margin-left:auto;}
.rn-b{padding:4px 9px;border-radius:7px;font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;white-space:nowrap;}
.b-active{background:#dbeafe;color:#1e40af;} .b-return_requested{background:#fef3c7;color:#92400e;}
.b-returned{background:#dcfce7;color:#15803d;} .b-overdue{background:#fee2e2;color:#b91c1c;}
.b-damaged{background:#fee2e2;color:#b91c1c;} .b-lost{background:#e5e7eb;color:#374151;}
.b-paid{background:#dcfce7;color:#15803d;} .b-partial{background:#fef3c7;color:#92400e;}
.b-unpaid{background:#fee2e2;color:#b91c1c;} .b-free{background:#dbeafe;color:#1e40af;}
.rn-money{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;background:var(--rn-bg);border-radius:12px;padding:11px 13px;margin-bottom:12px;}
.rn-m-l{font-size:12.5px;color:var(--rn-sec);font-weight:700;text-transform:uppercase;letter-spacing:.3px;}
.rn-m-v{font-size:16.5px;font-weight:800;margin-top:2px;}
.rn-meta{font-size:14.5px;color:var(--rn-sec);line-height:1.7;margin-bottom:12px;}
.rn-act{display:flex;gap:8px;flex-wrap:wrap;}
.rn-a{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:8px 13px;font-size:14.5px;font-weight:700;cursor:pointer;border:none;font-family:inherit;text-decoration:none;}
.rn-a-pay{background:#dcfce7;color:#15803d;} .rn-a-pay:hover{background:#bbf7d0;}
.rn-a-ret{background:#e0f2fe;color:#075985;} .rn-a-ret:hover{background:#bae6fd;}
.rn-empty{background:var(--rn-card);border:2px dashed var(--rn-border);border-radius:18px;padding:50px 20px;text-align:center;color:var(--rn-sec);}
.rn-msg{border-radius:12px;padding:12px 15px;font-size:15.5px;font-weight:700;margin-bottom:16px;display:none;}
.rn-msg.ok{background:#dcfce7;color:#15803d;} .rn-msg.err{background:#fee2e2;color:#b91c1c;}
@media(max-width:640px){.rn-wrap{padding:16px 14px 60px;}.rn-grid{grid-template-columns:1fr;}}
</style>

<div class="rn-wrap">
  <div class="rn-head">
    <div>
      <h1><i class="ri-hand-coin-line"></i> Rental Management</h1>
      <p>Rental fees, issued items and return requests</p>
    </div>
    <a data-back href="<?= base_url('admin/products') ?>" class="rn-btn"><i class="ri-arrow-left-line"></i> Back to School Resources</a>
  </div>

  <div id="rnMsg" class="rn-msg"></div>

  <div class="rn-bar">
    <?php foreach ([''=>'All','active'=>'Active','return_requested'=>'Return Requested','returned'=>'Returned'] as $k=>$lbl): ?>
      <a class="rn-chip <?= $status===$k?'on':'' ?>" href="<?= base_url('admin/products/rentals') . ($k ? '?status='.$k : '') ?>">
        <?= esc($lbl) ?><?= isset($counts[$k ?: 'all']) ? ' ('.$counts[$k ?: 'all'].')' : '' ?>
      </a>
    <?php endforeach; ?>
    <form method="GET" style="display:flex;gap:8px;margin-left:auto;">
      <?php if($status): ?><input type="hidden" name="status" value="<?= esc($status) ?>"><?php endif; ?>
      <input class="rn-inp" type="text" name="q" value="<?= esc($search) ?>" placeholder="Student or product…">
      <button class="rn-btn" type="submit"><i class="ri-search-line"></i></button>
    </form>
  </div>

  <?php if(empty($rows)): ?>
    <div class="rn-empty"><i class="ri-hand-coin-line" style="font-size:40px;display:block;margin-bottom:10px;opacity:.4;"></i>No rentals<?= $status||$search ? ' match this filter' : ' yet' ?>.</div>
  <?php else: ?>
  <div class="rn-grid">
    <?php foreach($rows as $r): ?>
    <div class="rn-card" id="a<?= (int)$r['id'] ?>">
      <div class="rn-top">
        <span class="rn-ic"><i class="ri-t-shirt-line"></i></span>
        <div style="min-width:0;">
          <div class="rn-name"><?= esc($r['product_name'] ?: 'Product') ?></div>
          <div class="rn-stu">
            <i class="ri-user-line"></i> <?= esc($r['student_name'] ?: 'Student') ?>
            <?php if(!empty($r['student_code'])): ?> · <?= esc($r['student_code']) ?><?php endif; ?>
          </div>
        </div>
        <div class="rn-badges">
          <span class="rn-b b-<?= esc($r['status']) ?>"><?= esc(str_replace('_',' ',$r['status'])) ?></span>
          <span class="rn-b b-<?= esc($r['pay_state']) ?>"><?= $r['pay_state']==='free' ? 'No fee' : esc($r['pay_state']) ?></span>
        </div>
      </div>

      <?php if($r['payable'] > 0): ?>
      <div class="rn-money">
        <div><div class="rn-m-l">Rental fee</div><div class="rn-m-v"><?= $money($r['payable']) ?></div></div>
        <div><div class="rn-m-l">Paid</div><div class="rn-m-v" style="color:#15803d;"><?= $money($r['paid']) ?></div></div>
        <div><div class="rn-m-l">Remaining</div><div class="rn-m-v" style="color:<?= $r['remaining']>0?'#b91c1c':'#15803d' ?>;"><?= $money($r['remaining']) ?></div></div>
      </div>
      <?php endif; ?>

      <div class="rn-meta">
        <i class="ri-calendar-line"></i> Issued <?= date('d M Y', strtotime($r['issue_date'])) ?>
        <?php if(!empty($r['expected_return_date'])): ?> · due <?= date('d M Y', strtotime($r['expected_return_date'])) ?><?php endif; ?>
        <?php if(!empty($r['returned_date'])): ?> · returned <?= date('d M Y', strtotime($r['returned_date'])) ?><?php endif; ?>
        <?php if((float)$r['deposit'] > 0): ?><br><i class="ri-safe-2-line"></i> Deposit <?= $money($r['deposit']) ?> held<?php endif; ?>
        <?php if(!empty($r['bill_id'])): ?><br><i class="ri-file-list-3-line"></i> Invoice <?= esc($r['bill_id']) ?><?php endif; ?>
        <?php if(!empty($r['product_qty'])): ?><br><i class="ri-stack-line"></i> Stock <?= (int)$r['product_qty'] ?> total<?php endif; ?>
      </div>

      <div class="rn-act">
        <?php if($r['remaining'] > 0): ?>
          <button class="rn-a rn-a-pay" onclick="rnPay(<?= (int)$r['id'] ?>, <?= (float)$r['remaining'] ?>)">
            <i class="ri-money-dollar-circle-line"></i> Record Payment
          </button>
        <?php endif; ?>
        <?php if(in_array($r['status'], ['return_requested','active','overdue'], true)): ?>
          <button class="rn-a rn-a-ret" onclick="rnAccept(<?= (int)$r['id'] ?>)">
            <i class="ri-checkbox-circle-line"></i> <?= $r['status']==='return_requested' ? 'Accept Return' : 'Mark Returned' ?>
          </button>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<script>
const RN_BASE = '<?= base_url('admin/products') ?>';
const RN_CSRF = { name: '<?= csrf_token() ?>', hash: '<?= csrf_hash() ?>' };

function rnMsg(ok, text) {
  const el = document.getElementById('rnMsg');
  el.className = 'rn-msg ' + (ok ? 'ok' : 'err');
  el.textContent = text;
  el.style.display = 'block';
  if (ok) setTimeout(() => location.reload(), 900);
}

async function rnPost(url, body) {
  body.append(RN_CSRF.name, RN_CSRF.hash);
  const res = await fetch(url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
  return res.json();
}

async function rnPay(id, remaining) {
  const raw = prompt('Amount received (remaining $' + remaining.toFixed(2) + '):', remaining.toFixed(2));
  if (raw === null) return;
  const amt = parseFloat(raw);
  if (!(amt > 0)) { rnMsg(false, 'Enter an amount greater than zero.'); return; }
  const fd = new FormData();
  fd.append('amount', amt);
  fd.append('method', 'cash');
  const j = await rnPost(RN_BASE + '/collect-fee/' + id, fd);
  rnMsg(j.ok, j.msg || (j.ok ? 'Payment recorded.' : 'Could not record the payment.'));
}

async function rnAccept(id) {
  if (!confirm('Confirm you have received this item back?\n\nThe rental will be marked returned and the stock released.')) return;
  const j = await rnPost(RN_BASE + '/accept-return/' + id, new FormData());
  rnMsg(j.ok, j.msg || (j.ok ? 'Return accepted.' : 'Could not accept the return.'));
}
</script>
<?= $this->endSection() ?>
