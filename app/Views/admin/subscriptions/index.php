<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.kpi-row{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:24px;}
@media(max-width:1000px){.kpi-row{grid-template-columns:repeat(3,1fr);}}
@media(max-width:600px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border-radius:16px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);padding:16px 18px;position:relative;overflow:hidden;}
.kpi-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:19px;margin-bottom:10px;}
.kpi-val{font-size:26px;font-weight:900;color:#111111;line-height:1;}
.kpi-lbl{font-size:12.5px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-top:4px;}
.kpi-deco{position:absolute;right:-8px;bottom:-8px;width:54px;height:54px;border-radius:50%;opacity:.07;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);overflow:hidden;}
.tbl-hd{display:grid;grid-template-columns:2fr 1fr 90px 90px 120px 120px;align-items:center;gap:10px;padding:10px 20px 8px;background:#f6f9fc;font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;}
.tbl-row{display:grid;grid-template-columns:2fr 1fr 90px 90px 120px 120px;align-items:center;gap:10px;padding:13px 20px;border-top:1px solid #f1f2f4;transition:background .12s;}
.tbl-row:hover{background:#f6f9fc;}
.action-btn{display:inline-flex;align-items:center;gap:3px;padding:4px 9px;border-radius:7px;font-size:12px;font-weight:700;border:none;cursor:pointer;text-decoration:none;white-space:nowrap;}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:#111111;margin:0 0 3px;">Subscription Management</h2>
      <p style="font-size:15px;color:#000;margin:0;">Manage school plan assignments, renewals, and expiries</p>
    </div>
    <a href="<?= base_url('admin/schools') ?>" style="display:inline-flex;align-items:center;gap:6px;background:#e0f2fe;color:#0369a1;border-radius:12px;padding:9px 16px;font-size:15px;font-weight:700;text-decoration:none;">
      <i class="ri-building-4-line"></i> Manage Schools
    </a>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <!-- KPIs -->
  <div class="kpi-row">
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-checkbox-circle-line"></i></div>
      <div class="kpi-val" style="color:#059669;"><?= $stats['active'] ?></div>
      <div class="kpi-lbl">Active</div>
      <div class="kpi-deco" style="background:#059669;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#fef3c7;color:#d97706;"><i class="ri-time-line"></i></div>
      <div class="kpi-val" style="color:#d97706;"><?= $stats['expiring'] ?></div>
      <div class="kpi-lbl">Expiring &lt;30d</div>
      <div class="kpi-deco" style="background:#d97706;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="ri-close-circle-line"></i></div>
      <div class="kpi-val" style="color:#ef4444;"><?= $stats['expired'] ?></div>
      <div class="kpi-lbl">Expired</div>
      <div class="kpi-deco" style="background:#ef4444;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#f3f4f6;color:#000;"><i class="ri-forbid-line"></i></div>
      <div class="kpi-val"><?= $stats['cancelled'] ?></div>
      <div class="kpi-lbl">Cancelled</div>
      <div class="kpi-deco" style="background:#000;"></div>
    </div>
    <div class="ds-kpi">
      <div class="kpi-icon" style="background:#dcfce7;color:#16a34a;"><i class="ri-money-dollar-circle-line"></i></div>
      <div class="kpi-val" style="color:#16a34a;">$<?= number_format($stats['mrr'],0) ?></div>
      <div class="kpi-lbl">MRR</div>
      <div class="kpi-deco" style="background:#16a34a;"></div>
    </div>
  </div>

  <!-- SaaS overview -->
  <?php if (!empty($overview)): ?>
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:18px;">
    <div class="ds-kpi"><div class="kpi-icon" style="background:#e0f2fe;color:#0284c7;"><i class="ri-government-line"></i></div><div class="kpi-val" style="color:#0284c7;"><?= (int)$overview['schools'] ?></div><div class="kpi-lbl">Schools</div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#e0f2fe;color:#0369a1;"><i class="ri-community-line"></i></div><div class="kpi-val" style="color:#0369a1;"><?= (int)$overview['affiliates'] ?></div><div class="kpi-lbl">Affiliates</div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#fef3c7;color:#d97706;"><i class="ri-flag-line"></i></div><div class="kpi-val" style="color:#d97706;"><?= (int)$overview['trial'] ?></div><div class="kpi-lbl">Free / Trial</div></div>
  </div>
  <?php endif; ?>

  <!-- Upgrade opportunities -->
  <?php if (!empty($opportunities)): ?>
  <div style="background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 2px 10px rgba(17, 24, 39,.05);margin-bottom:18px;overflow:hidden;">
    <div style="padding:13px 18px;border-bottom:1px solid #f1f2f4;font-size:15.5px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="ri-rocket-2-line" style="color:#d97706;"></i> Upgrade Opportunities <span style="font-size:13px;color:#000;font-weight:600;">(tenants at ≥80% of student limit)</span></div>
    <?php foreach($opportunities as $o): $pct = (int) round($o['cur'] / max(1,$o['max_students']) * 100); ?>
      <div style="display:flex;align-items:center;gap:12px;padding:11px 18px;border-top:1px solid #f5f6f8;font-size:15px;">
        <div style="flex:1;min-width:0;"><div style="font-weight:700;"><?= esc($o['name']) ?> <span style="font-size:12.5px;font-weight:800;color:#000;background:#f3f4f6;border-radius:6px;padding:1px 7px;text-transform:capitalize;"><?= esc($o['type']) ?></span></div><div style="font-size:13px;color:#000;"><?= esc($o['plan_name']) ?></div></div>
        <div style="width:120px;"><div style="height:7px;border-radius:20px;background:#eef0f6;overflow:hidden;"><span style="display:block;height:100%;width:<?= min(100,$pct) ?>%;background:<?= $pct>=100?'#ef4444':'#d97706' ?>;"></span></div></div>
        <div style="width:84px;text-align:right;font-weight:800;color:<?= $pct>=100?'#ef4444':'#d97706' ?>;"><?= $o['cur'] ?>/<?= $o['max_students'] ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Filters -->
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
    <select name="status" style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
      <option value="">All Statuses</option>
      <?php foreach(['active','expired','cancelled'] as $s): ?>
        <option value="<?= $s ?>" <?= ($filters['status']??'')===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="plan_id" style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
      <option value="">All Plans</option>
      <?php foreach($plans as $p): ?>
        <option value="<?= $p['id'] ?>" <?= ($filters['plan_id']??'')==$p['id']?'selected':'' ?>><?= esc($p['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" style="padding:9px 18px;background:#0284c7;color:#fff;border:none;border-radius:12px;font-size:15px;font-weight:700;cursor:pointer;">Filter</button>
    <a href="<?= base_url('admin/subscriptions') ?>" style="padding:9px 14px;background:#f3f4f6;color:#000;border-radius:12px;font-size:15px;font-weight:600;text-decoration:none;">Clear</a>
  </form>

  <!-- Table -->
  <div class="ds-card">
    <div class="tbl-hd"><div>School</div><div>Plan</div><div>Cycle</div><div>Amount</div><div>Expires</div><div>Actions</div></div>
    <?php if (empty($subs)): ?>
      <div style="padding:40px;text-align:center;color:#000;font-size:15px;"><i class="ri-inbox-line" style="font-size:34px;display:block;margin-bottom:8px;"></i>No subscriptions found.</div>
    <?php else: ?>
      <?php foreach($subs as $sub): ?>
        <?php
          $daysLeft = $sub['expires_at'] ? (int)ceil((strtotime($sub['expires_at'])-time())/86400) : null;
          $expClass = $daysLeft !== null && $daysLeft <= 30 && $sub['status'] === 'active' ? 'color:#ef4444;' : 'color:#000;';
        ?>
        <div class="tbl-row">
          <div style="min-width:0;">
            <div style="font-size:15px;font-weight:700;color:#111111;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($sub['school_name'] ?? '—') ?></div>
            <div style="font-size:13px;color:#000;"><?= esc($sub['school_email'] ?? '') ?></div>
          </div>
          <div>
            <span class="ds-badge-plan"><?= esc($sub['plan_name'] ?? '—') ?></span>
            <span class="ds-badge-<?= $sub['status'] ?>" style="margin-left:4px;"><?= ucfirst($sub['status']) ?></span>
          </div>
          <div style="font-size:14px;font-weight:600;color:#374151;text-transform:capitalize;"><?= $sub['billing_cycle'] ?></div>
          <div style="font-size:15px;font-weight:700;color:#111111;">$<?= number_format($sub['amount_paid'],0) ?></div>
          <div style="font-size:14px;<?= $expClass ?>font-weight:600;">
            <?php if ($sub['expires_at']): ?>
              <?= date('d M Y', strtotime($sub['expires_at'])) ?>
              <?php if ($daysLeft !== null && $sub['status'] === 'active'): ?>
                <div style="font-size:12px;"><?= $daysLeft > 0 ? "{$daysLeft}d left" : 'Expired' ?></div>
              <?php endif; ?>
            <?php else: ?><span style="color:#059669;">Never</span><?php endif; ?>
          </div>
          <div style="display:flex;gap:5px;flex-wrap:wrap;">
            <a href="<?= base_url('admin/schools/view/'.$sub['tenant_id']) ?>" class="action-btn" style="background:#e0f2fe;color:#0369a1;"><i class="ri-eye-line"></i> View</a>
            <a href="<?= base_url('admin/subscriptions/invoice/'.$sub['id']) ?>" target="_blank" class="action-btn" style="background:#f0fdf4;color:#16a34a;"><i class="ri-receipt-line"></i> Invoice</a>
            <?php if ($sub['status'] === 'active'): ?>
            <button type="button" class="action-btn" style="background:#fef3c7;color:#b45309;" onclick="openChangePlan(<?= $sub['id'] ?>, 'upgrade', '<?= esc($sub['plan_name']??'') ?>')"><i class="ri-arrow-up-line"></i> Upgrade</button>
            <button type="button" class="action-btn" style="background:#f1f5f9;color:#1e293b;" onclick="openChangePlan(<?= $sub['id'] ?>, 'downgrade', '<?= esc($sub['plan_name']??'') ?>')"><i class="ri-arrow-down-line"></i> Downgrade</button>
            <form method="POST" action="<?= base_url('admin/subscriptions/expire/'.$sub['id']) ?>" style="margin:0;" onsubmit="return confirm('Expire this subscription?')">
              <?= csrf_field() ?>
              <button type="submit" class="action-btn" style="background:#fee2e2;color:#b91c1c;"><i class="ri-close-line"></i> Expire</button>
            </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Upgrade/Downgrade Modal -->
<div id="changePlanModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:999;align-items:center;justify-content:center;">
  <div style="background:#fff;border-radius:24px;padding:28px 32px;width:100%;max-width:440px;box-shadow:0 8px 40px rgba(0,0,0,.18);">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
      <h3 id="modalTitle" style="font-size:18px;font-weight:900;color:#111111;margin:0;"></h3>
      <button onclick="closePlanModal()" style="background:none;border:none;cursor:pointer;font-size:22px;color:#94a3b8;">×</button>
    </div>
    <form id="changePlanForm" method="POST">
      <?= csrf_field() ?>
      <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:5px;">Select New Plan</label>
      <select name="plan_id" required style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;margin-bottom:10px;">
        <?php foreach($plans as $p): ?>
          <option value="<?= $p['id'] ?>"><?= esc($p['name']) ?> — $<?= number_format($p['price_monthly'],0) ?>/mo</option>
        <?php endforeach; ?>
      </select>
      <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:5px;">Billing Cycle</label>
      <select name="billing_cycle" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;margin-bottom:10px;">
        <option value="monthly">Monthly</option>
        <option value="yearly">Yearly</option>
      </select>
      <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:5px;">New Expiry Date</label>
      <input type="date" name="expires_at" min="<?= date('Y-m-d') ?>" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;margin-bottom:10px;">
      <label style="font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:5px;">Amount Paid ($)</label>
      <input type="number" name="amount_paid" step="0.01" min="0" value="0" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;margin-bottom:10px;">
      <input type="text" name="payment_ref" placeholder="Payment Ref (optional)" style="width:100%;padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;margin-bottom:16px;">
      <button id="modalSubmitBtn" type="submit" style="width:100%;padding:11px;border:none;border-radius:12px;font-size:15px;font-weight:800;cursor:pointer;color:#fff;">Confirm</button>
    </form>
  </div>
</div>
<script>
function openChangePlan(subId, type, currentPlan) {
  var modal = document.getElementById('changePlanModal');
  var form  = document.getElementById('changePlanForm');
  var title = document.getElementById('modalTitle');
  var btn   = document.getElementById('modalSubmitBtn');
  var baseUrl = '<?= base_url('admin/subscriptions') ?>';
  form.action = baseUrl + '/' + type + '/' + subId;
  title.textContent = (type==='upgrade'?'Upgrade':'Downgrade') + ' — ' + currentPlan;
  btn.style.background = type==='upgrade' ? 'linear-gradient(135deg,#d97706,#f59e0b)' : 'linear-gradient(135deg,#475569,#94a3b8)';
  btn.textContent = type==='upgrade' ? 'Upgrade Plan' : 'Downgrade Plan';
  modal.style.display = 'flex';
}
function closePlanModal() { document.getElementById('changePlanModal').style.display='none'; }
document.getElementById('changePlanModal').addEventListener('click', function(e){ if(e.target===this) closePlanModal(); });
</script>
<?= $this->endSection() ?>
