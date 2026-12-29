<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.krow{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:22px;}
@media(max-width:900px){.krow{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border-radius:16px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);padding:16px 18px;position:relative;overflow:hidden;}
.kpi-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:19px;margin-bottom:10px;}
.kpi-val{font-size:26px;font-weight:900;color:#111111;line-height:1;}
.kpi-lbl{font-size:12.5px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-top:4px;}
.kpi-deco{position:absolute;right:-8px;bottom:-8px;width:54px;height:54px;border-radius:50%;opacity:.07;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);overflow:hidden;}
.tbl-hd{display:grid;grid-template-columns:2.5fr 1fr 80px 110px 110px 110px 90px;align-items:center;gap:8px;padding:10px 18px 8px;background:#f6f9fc;font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;}
.tbl-row{display:grid;grid-template-columns:2.5fr 1fr 80px 110px 110px 110px 90px;align-items:center;gap:8px;padding:12px 18px;border-top:1px solid #f1f2f4;transition:background .12s;}
.tbl-row:hover{background:#f6f9fc;}
@media(max-width:1000px){.tbl-hd,.tbl-row{grid-template-columns:1fr;}}
.school-av{width:36px;height:36px;border-radius:10px;flex-shrink:0;overflow:hidden;background:linear-gradient(135deg,#e0f2fe,#7dd3fc);display:flex;align-items:center;justify-content:center;font-weight:800;color:#0369a1;font-size:16px;}
.badge{border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;display:inline-block;}
.b-active{background:#d1fae5;color:#065f46;}
.b-inactive{background:#f3f4f6;color:#000;}
.b-suspended{background:#fee2e2;color:#b91c1c;}
.b-plan{background:#e0f2fe;color:#0369a1;}
.b-free{background:#fef3c7;color:#b45309;}
.action-btn{display:inline-flex;align-items:center;gap:3px;padding:4px 9px;border-radius:7px;font-size:12px;font-weight:700;text-decoration:none;border:none;cursor:pointer;white-space:nowrap;}
.btn-view{background:#e0f2fe;color:#0369a1;}
.btn-view:hover{background:#bae6fd;}
.pbar-wrap{height:5px;background:#eef0f6;border-radius:10px;overflow:hidden;margin-top:3px;}
.pbar{height:100%;border-radius:10px;transition:width .3s;}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:#111111;margin:0 0 3px;">Schools</h2>
      <p style="font-size:15px;color:#000;margin:0;">Subscription & usage overview for all registered schools</p>
    </div>
    <a href="<?= base_url('admin/schools/create') ?>" style="display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border-radius:14px;padding:11px 20px;font-size:15px;font-weight:700;text-decoration:none;box-shadow:0 4px 16px rgba(17,17,17,.3);">
      <i class="ri-add-line"></i> Register School
    </a>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:15px;color:#b91c1c;display:flex;align-items:center;gap:8px;">
      <i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>

  <?php
    $total     = count($schools);
    $active    = count(array_filter($schools, fn($s) => $s['status'] === 'active'));
    $suspended = count(array_filter($schools, fn($s) => $s['status'] === 'suspended'));
    $trial     = count(array_filter($schools, fn($s) => (float)($s['price_monthly'] ?? 0) == 0));
    $renewable = count(array_filter($schools, fn($s) => !empty($s['sub_expires']) && strtotime($s['sub_expires']) <= strtotime('+30 days') && strtotime($s['sub_expires']) > time()));
  ?>
  <div class="krow">
    <div class="ds-kpi"><div class="kpi-icon" style="background:#e0f2fe;color:#0369a1;"><i class="ri-building-4-line"></i></div><div class="kpi-val"><?= $total ?></div><div class="kpi-lbl">Total Schools</div><div class="kpi-deco" style="background:#0284c7;"></div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-checkbox-circle-line"></i></div><div class="kpi-val" style="color:#059669;"><?= $active ?></div><div class="kpi-lbl">Active</div><div class="kpi-deco" style="background:#059669;"></div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#fef3c7;color:#d97706;"><i class="ri-flag-line"></i></div><div class="kpi-val" style="color:#d97706;"><?= $trial ?></div><div class="kpi-lbl">Trial / Free</div><div class="kpi-deco" style="background:#d97706;"></div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="ri-time-line"></i></div><div class="kpi-val" style="color:#ef4444;"><?= $renewable ?></div><div class="kpi-lbl">Renewals Due</div><div class="kpi-deco" style="background:#ef4444;"></div></div>
  </div>

  <!-- Filters -->
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
    <input type="text" name="q" value="<?= esc($filters['search'] ?? '') ?>" placeholder="Search name or email…"
           style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;flex:1;min-width:180px;outline:none;">
    <select name="status" style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
      <option value="">All Statuses</option>
      <?php foreach(['active','inactive','suspended'] as $st): ?>
        <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="plan_id" style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
      <option value="">All Plans</option>
      <?php foreach($plans as $p): ?>
        <option value="<?= $p['id'] ?>" <?= ($filters['plan_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" style="padding:9px 18px;background:#0284c7;color:#fff;border:none;border-radius:12px;font-size:15px;font-weight:700;cursor:pointer;">Filter</button>
    <a href="<?= base_url('admin/schools') ?>" style="padding:9px 14px;background:#f3f4f6;color:#000;border-radius:12px;font-size:15px;font-weight:600;text-decoration:none;">Clear</a>
  </form>

  <!-- Table -->
  <div class="ds-card">
    <div class="tbl-hd">
      <div>School</div><div>Plan</div><div>Status</div><div>Renewal Date</div>
      <div>Students</div><div>Teachers</div><div>Actions</div>
    </div>
    <?php if (empty($schools)): ?>
      <div style="padding:40px;text-align:center;color:#000;font-size:15px;"><i class="ri-inbox-line" style="font-size:34px;display:block;margin-bottom:8px;"></i>No schools found.</div>
    <?php else: ?>
      <?php foreach($schools as $s):
        $stuMax  = $s['max_students'] ?? null;
        $teaMax  = $s['max_teachers'] ?? null;
        $stuCur  = (int)$s['cur_students'];
        $teaCur  = (int)$s['cur_teachers'];
        $stuPct  = ($stuMax && $stuMax > 0) ? min(100, round($stuCur/$stuMax*100)) : 0;
        $teaPct  = ($teaMax && $teaMax > 0) ? min(100, round($teaCur/$teaMax*100)) : 0;
        $stuCol  = $stuPct >= 90 ? '#ef4444' : ($stuPct >= 70 ? '#d97706' : '#059669');
        $teaCol  = $teaPct >= 90 ? '#ef4444' : ($teaPct >= 70 ? '#d97706' : '#059669');
        $isFree  = (float)($s['price_monthly'] ?? 0) == 0;
      ?>
      <div class="tbl-row">
        <div style="display:flex;align-items:center;gap:10px;min-width:0;">
          <div class="school-av">
            <?php if(!empty($s['logo']) && file_exists(FCPATH.$s['logo'])): ?>
              <img src="<?= base_url($s['logo']) ?>" width="36" height="36" style="object-fit:cover;" alt="">
            <?php else: ?>
              <?= strtoupper(substr($s['name'],0,1)) ?>
            <?php endif; ?>
          </div>
          <div style="min-width:0;">
            <div style="font-size:15px;font-weight:700;color:#111111;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($s['name']) ?></div>
            <div style="font-size:13px;color:#000;"><?= esc($s['email']) ?></div>
          </div>
        </div>
        <div>
          <?php if(!empty($s['plan_name'])): ?>
            <span class="ds-badge <?= $isFree ? 'b-free' : 'b-plan' ?>"><?= esc($s['plan_name']) ?></span>
            <?php if(!empty($s['billing_cycle'])): ?>
              <div style="font-size:12px;color:#94a3b8;margin-top:2px;"><?= ucfirst($s['billing_cycle']) ?></div>
            <?php endif; ?>
          <?php else: ?><span style="color:#d1d5db;font-size:14px;">—</span><?php endif; ?>
        </div>
        <div><span class="ds-badge b-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></div>
        <div style="font-size:14px;color:#000;">
          <?php if(!empty($s['sub_expires'])): ?>
            <?php $daysLeft = (int)ceil((strtotime($s['sub_expires'])-time())/86400); ?>
            <span style="<?= $daysLeft <= 30 ? 'color:#d97706;font-weight:700;' : '' ?>"><?= date('d M Y', strtotime($s['sub_expires'])) ?></span>
            <?php if($daysLeft <= 30 && $daysLeft > 0): ?>
              <div style="font-size:12px;color:#d97706;"><?= $daysLeft ?>d left</div>
            <?php elseif($daysLeft <= 0): ?>
              <div style="font-size:12px;color:#ef4444;">Expired</div>
            <?php endif; ?>
          <?php elseif($isFree): ?>
            <span style="color:#b45309;">Free plan</span>
          <?php else: ?>—<?php endif; ?>
        </div>
        <div>
          <div style="font-size:15px;font-weight:700;color:#111111;"><?= $stuCur ?><?= $stuMax ? '<span style="font-weight:400;color:#94a3b8;font-size:13px;"> / '.$stuMax.'</span>' : '<span style="color:#94a3b8;font-size:13px;"> / ∞</span>' ?></div>
          <?php if($stuMax): ?><div class="pbar-wrap"><div class="pbar" style="width:<?= $stuPct ?>%;background:<?= $stuCol ?>;"></div></div><?php endif; ?>
        </div>
        <div>
          <div style="font-size:15px;font-weight:700;color:#111111;"><?= $teaCur ?><?= $teaMax ? '<span style="font-weight:400;color:#94a3b8;font-size:13px;"> / '.$teaMax.'</span>' : '<span style="color:#94a3b8;font-size:13px;"> / ∞</span>' ?></div>
          <?php if($teaMax): ?><div class="pbar-wrap"><div class="pbar" style="width:<?= $teaPct ?>%;background:<?= $teaCol ?>;"></div></div><?php endif; ?>
        </div>
        <div style="display:flex;gap:5px;flex-wrap:wrap;">
          <a href="<?= base_url('admin/schools/view/'.$s['id']) ?>" class="action-btn btn-view"><i class="ri-eye-line"></i> View</a>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
