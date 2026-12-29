<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<style>
.pl { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:#f5f6f8; min-height:100vh; padding:22px 24px 60px; }
.sl { font-size:12.5px; font-weight:800; letter-spacing:1.4px; text-transform:uppercase; color:#000;
      display:flex; align-items:center; gap:10px; margin:0 0 16px; }
.sl::after { content:''; flex:1; height:1px; background:#e5e8f2; }

/* ── Plan card grid ── */
.plan-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:20px; margin-bottom:32px; }

.plan-card {
  background:#fff; border-radius:24px; border:2px solid #e5e7eb;
  overflow:hidden; transition:transform .2s, box-shadow .2s;
  display:flex; flex-direction:column;
}
.plan-card:hover { transform:translateY(-4px); box-shadow:0 16px 40px rgba(17, 24, 39,.14); }
.plan-card.inactive { opacity:.65; }

.plan-card-top {
  padding:26px 24px 20px;
  position:relative; overflow:hidden;
}
.plan-badge {
  display:inline-flex; align-items:center; gap:6px;
  border-radius:99px; padding:4px 14px;
  font-size:13px; font-weight:800; letter-spacing:.5px;
  text-transform:uppercase; margin-bottom:16px;
}
.plan-name  { font-size:24px; font-weight:900; color:#111111; margin:0 0 4px; }
.plan-desc  { font-size:15px; color:#000; line-height:1.5; min-height:38px; }
.plan-price-row { display:flex; align-items:flex-end; gap:6px; margin:20px 0 0; }
.plan-price-val { font-size:38px; font-weight:900; color:#111111; line-height:1; }
.plan-price-period { font-size:14px; color:#000; font-weight:600; padding-bottom:5px; }
.plan-price-yr { font-size:14px; color:#059669; font-weight:700; margin-top:4px; }

.plan-card-body { padding:0 24px 20px; flex:1; }
.plan-divider { height:1px; background:#f1f2f4; margin:16px 0; }
.plan-limit { display:flex; align-items:center; gap:8px; font-size:15px; color:#374151; font-weight:600; margin-bottom:12px; }
.plan-limit i { color:#0369a1; }

.feat-grid { display:flex; flex-direction:column; gap:6px; }
.feat-item { display:flex; align-items:center; gap:8px; font-size:14px; }
.feat-yes { color:#059669; font-weight:700; }
.feat-no  { color:#d1d5db; }
.feat-label-yes { color:#374151; }
.feat-label-no  { color:#d1d5db; text-decoration:line-through; }

.plan-card-footer {
  padding:16px 24px; border-top:1px solid #f1f2f4;
  display:flex; align-items:center; gap:10px; flex-wrap:wrap;
}
.btn-edit {
  flex:1; text-align:center; padding:9px 14px;
  background:var(--accent-grad);
  color:#fff; border-radius:12px; font-size:15px; font-weight:700;
  text-decoration:none; transition:opacity .2s;
}
.btn-edit:hover { opacity:.9; color:#fff; }
.btn-toggle {
  padding:9px 14px; border-radius:12px; font-size:14px; font-weight:700;
  border:none; cursor:pointer; transition:background .2s;
}
.btn-toggle.deactivate { background:#fee2e2; color:#b91c1c; }
.btn-toggle.activate   { background:#d1fae5; color:#065f46; }
.btn-toggle:hover.deactivate { background:#fecaca; }
.btn-toggle:hover.activate   { background:#a7f3d0; }
.btn-del { padding:9px 11px; background:#f1f2f4; color:#000; border:none; border-radius:12px; cursor:pointer; transition:background .2s; }
.btn-del:hover { background:#fee2e2; color:#ef4444; }

/* ── Stats banner ── */
.stats-banner {
  display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:28px;
}
@media(max-width:600px) { .stats-banner { grid-template-columns:1fr; } }
.stat-box { background:#fff; border-radius:18px; border:1px solid #e5e7eb; padding:18px 20px;
            box-shadow:0 2px 10px rgba(17, 24, 39,.05); }
.stat-val  { font-size:30px; font-weight:900; color:#111111; }
.stat-lbl  { font-size:13px; font-weight:700; color:#000; text-transform:uppercase; letter-spacing:.8px; margin-top:4px; }

/* ── Plan color themes ── */
.theme-free     { background:linear-gradient(135deg,#f3f4f6,#e5e7eb); }
.theme-essential{ background:linear-gradient(135deg,#e0f2fe,#bae6fd); }
.theme-premium  { background:linear-gradient(135deg,#f1f5f9,#e2e8f0); }
.theme-elite    { background:linear-gradient(135deg,#fef3c7,#fde68a); }
.theme-default  { background:linear-gradient(135deg,#e0f2fe,#bae6fd); }


.popular-ribbon {
  position:absolute; top:14px; right:-24px;
  background:var(--accent-grad);
  color:#fff; font-size:12px; font-weight:800; letter-spacing:.5px;
  padding:3px 30px; transform:rotate(35deg);
  text-transform:uppercase;
}
</style>

<div class="pl">

  <!-- Header -->
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:#111111;margin:0 0 3px;">Membership Plans</h2>
      <p style="font-size:15px;color:#000;margin:0;">Manage subscription tiers, pricing, and feature access</p>
    </div>
    <a href="<?= base_url('admin/plans/create') ?>"
       style="display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border-radius:14px;padding:11px 20px;font-size:15px;font-weight:700;text-decoration:none;box-shadow:0 4px 16px rgba(17,17,17,.35);">
      <i class="ri-add-line"></i> New Plan
    </a>
  </div>

  <!-- Flash messages -->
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

  <!-- Stats -->
  <?php
    $totalSubs   = array_sum(array_column($plans, 'active_subscriptions'));
    $totalTenants= array_sum(array_column($plans, 'total_tenants'));
    $activePlans = count(array_filter($plans, fn($p) => $p['status']));
  ?>
  <div class="stats-banner">
    <div class="stat-box">
      <div class="stat-val"><?= count($plans) ?></div>
      <div class="stat-lbl">Total Plans</div>
    </div>
    <div class="stat-box">
      <div class="stat-val" style="color:#0369a1;"><?= $totalSubs ?></div>
      <div class="stat-lbl">Active Subscriptions</div>
    </div>
    <div class="stat-box">
      <div class="stat-val" style="color:#059669;"><?= $totalTenants ?></div>
      <div class="stat-lbl">Schools on Plans</div>
    </div>
  </div>

  <!-- Plan cards -->
  <p class="sl"><i class="ri-vip-crown-line"></i> All Plans</p>

  <?php if (empty($plans)): ?>
    <div style="background:#fff;border-radius:20px;border:1px solid #e5e7eb;padding:50px;text-align:center;color:#000;">
      <i class="ri-inbox-line" style="font-size:42px;display:block;margin-bottom:12px;"></i>
      <p style="font-size:16px;font-weight:600;">No plans yet. <a href="<?= base_url('admin/plans/create') ?>" style="color:#0369a1;">Create the first one.</a></p>
    </div>
  <?php else: ?>

  <div class="plan-grid">
    <?php
    $themes = ['free'=>'free','essential'=>'essential','premium'=>'premium','elite'=>'elite'];
    $popularPlan = 'Premium';
    foreach ($plans as $plan):
      $slug  = strtolower(trim($plan['name']));
      $theme = $themes[$slug] ?? 'default';
      $features = !empty($plan['features']) ? json_decode($plan['features'], true) : [];
      $isPopular = (strtolower($plan['name']) === strtolower($popularPlan));
    ?>
    <div class="plan-card <?= $plan['status'] ? '' : 'inactive' ?>">

      <!-- Top colored section -->
      <div class="plan-card-top theme-<?= $theme ?>">
        <?php if ($isPopular): ?>
          <div class="popular-ribbon">Popular</div>
        <?php endif; ?>
        <div class="plan-badge ds-badge-<?= $theme ?>">
          <i class="ri-vip-crown-line"></i> <?= esc($plan['name']) ?>
        </div>
        <h3 class="plan-name"><?= esc($plan['name']) ?></h3>
        <p class="plan-desc"><?= esc($plan['description'] ?: 'No description set.') ?></p>
        <div class="plan-price-row">
          <?php if ((float)$plan['price_monthly'] === 0.0): ?>
            <span class="plan-price-val">Free</span>
          <?php else: ?>
            <span class="plan-price-val">$<?= number_format($plan['price_monthly'], 0) ?></span>
            <span class="plan-price-period">/ month</span>
          <?php endif; ?>
        </div>
        <?php if ((float)$plan['price_yearly'] > 0): ?>
          <p class="plan-price-yr">$<?= number_format($plan['price_yearly'], 0) ?>/yr · save <?= round((1 - ($plan['price_yearly'] / ($plan['price_monthly'] * 12))) * 100) ?>%</p>
        <?php endif; ?>
      </div>

      <!-- Body -->
      <div class="plan-card-body">
        <div class="plan-divider"></div>

        <!-- Audience + trial badge -->
        <div style="display:flex;gap:6px;margin-bottom:10px;flex-wrap:wrap;">
          <?php $aud = $plan['audience'] ?? 'school'; ?>
          <span style="background:<?= $aud==='affiliate'?'#f1f5f9;color:#1e293b':($aud==='both'?'#e0f2fe;color:#0284c7':'#e0f2fe;color:#075985') ?>;border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;text-transform:capitalize;"><?= $aud === 'both' ? 'All tenants' : ucfirst($aud).'s' ?></span>
          <?php if(($plan['trial_days']??0)>0): ?><span style="background:#fef3c7;color:#b45309;border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;"><?= $plan['trial_days'] ?>d trial</span><?php endif; ?>
          <?php if(($plan['is_default']??0)): ?><span style="background:#d1fae5;color:#065f46;border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;">Default</span><?php endif; ?>
        </div>

        <!-- Limits -->
        <div class="plan-limit">
          <i class="ri-group-line"></i>
          <?= $plan['max_students'] ? number_format($plan['max_students']) . ' students' : 'Unlimited students' ?>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:12px;font-size:13px;color:#000;font-weight:600;">
          <span><i class="ri-user-star-line" style="color:#0369a1;"></i> <?= ($plan['max_teachers']??null) ? $plan['max_teachers'].' teachers' : '∞ teachers' ?></span>
          <span><i class="ri-presentation-line" style="color:#475569;"></i> <?= ($plan['max_classes']??null) ? $plan['max_classes'].' classes' : '∞ classes' ?></span>
          <span><i class="ri-map-pin-line" style="color:#059669;"></i> <?= ($plan['max_locations']??null) ? $plan['max_locations'].' locations' : '∞ locations' ?></span>
          <span><i class="ri-hard-drive-line" style="color:#d97706;"></i> <?= ($plan['storage_mb']??null) ? $plan['storage_mb'].' MB' : '∞ storage' ?></span>
        </div>

        <!-- Usage badge -->
        <div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;">
          <span style="background:#e0f2fe;color:#0369a1;border-radius:8px;padding:3px 10px;font-size:13px;font-weight:700;">
            <?= $plan['active_subscriptions'] ?> active sub<?= $plan['active_subscriptions'] != 1 ? 's' : '' ?>
          </span>
          <span style="background:#e0f2fe;color:#0284c7;border-radius:8px;padding:3px 10px;font-size:13px;font-weight:700;">
            <?= $plan['total_tenants'] ?> school<?= $plan['total_tenants'] != 1 ? 's' : '' ?>
          </span>
          <?php if (!$plan['status']): ?>
          <span style="background:#fee2e2;color:#b91c1c;border-radius:8px;padding:3px 10px;font-size:13px;font-weight:700;">Suspended</span>
          <?php endif; ?>
        </div>

        <div class="plan-divider"></div>

        <!-- Features — show top 6 + overflow count -->
        <?php
          $groups = [];
          foreach ($featureDefs as $key => $def) {
              $groups[$def['group']][$key] = $def['label'];
          }
          $shown = 0; $maxShow = 8;
          $totalEnabled = count(array_filter($features));
        ?>
        <div class="feat-grid">
          <?php foreach ($groups as $groupName => $groupFeatures): ?>
            <?php foreach ($groupFeatures as $key => $label): ?>
              <?php if ($shown >= $maxShow) break 2; $shown++; ?>
              <?php $enabled = $features[$key] ?? false; ?>
              <div class="feat-item">
                <?php if ($enabled): ?>
                  <i class="ri-checkbox-circle-fill feat-yes"></i>
                  <span class="feat-label-yes"><?= esc($label) ?></span>
                <?php else: ?>
                  <i class="ri-close-circle-line feat-no"></i>
                  <span class="feat-label-no"><?= esc($label) ?></span>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endforeach; ?>
          <?php if (count($featureDefs) > $maxShow): ?>
            <div style="font-size:13px;color:#0369a1;font-weight:700;margin-top:4px;">
              +<?= count($featureDefs) - $maxShow ?> more features — <a href="<?= base_url('admin/plans/edit/'.$plan['id']) ?>" style="color:#0369a1;">view all</a>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Footer actions -->
      <div class="plan-card-footer">
        <a href="<?= base_url('admin/plans/edit/'.$plan['id']) ?>" class="btn-edit">
          <i class="ri-edit-line"></i> Edit
        </a>
        <form method="POST" action="<?= base_url('admin/plans/toggle/'.$plan['id']) ?>" style="margin:0;">
          <?= csrf_field() ?>
          <button type="submit" class="btn-toggle <?= $plan['status'] ? 'deactivate' : 'activate' ?>"
                  title="<?= $plan['status'] ? 'Suspend plan' : 'Activate plan' ?>">
            <i class="ri-<?= $plan['status'] ? 'pause' : 'play' ?>-circle-line"></i>
            <?= $plan['status'] ? 'Suspend' : 'Activate' ?>
          </button>
        </form>
        <?php if ($plan['active_subscriptions'] == 0 && $plan['total_tenants'] == 0): ?>
        <form method="POST" action="<?= base_url('admin/plans/delete/'.$plan['id']) ?>" style="margin:0;"
              onsubmit="return confirm('Delete plan \'<?= esc($plan['name']) ?>\'? This cannot be undone.')">
          <?= csrf_field() ?>
          <button type="submit" class="btn-del" title="Delete plan"><i class="ri-delete-bin-line"></i></button>
        </form>
        <?php endif; ?>
      </div>

    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

</div>

<?= $this->endSection() ?>
