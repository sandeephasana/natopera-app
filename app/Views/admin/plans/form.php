<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<style>
.pf { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; padding:22px 24px 60px; }
.card { background:#fff; border-radius:20px; border:1px solid #e5e7eb; box-shadow:0 2px 14px rgba(17, 24, 39,.05); overflow:hidden; margin-bottom:20px; }
.card-hd { padding:16px 22px; border-bottom:1px solid #f1f2f4; display:flex; align-items:center; gap:10px; }
.card-hd-title { font-size:16px; font-weight:800; color:#111111; margin:0; }
.card-body { padding:22px; }
label { display:block; font-size:14px; font-weight:700; color:#374151; margin-bottom:7px; }
input[type=text], input[type=number], textarea, select {
  width:100%; padding:11px 14px; border:1.5px solid #e5e7eb; border-radius:12px;
  font-size:16px; font-family:inherit; color:#111111; background:#fafafa; outline:none;
  transition:border-color .2s, box-shadow .2s;
}
input:focus, textarea:focus, select:focus { border-color:#0ea5e9; box-shadow:0 0 0 3px rgba(14, 165, 233,.08); background:#fff; }
textarea { resize:vertical; min-height:80px; }
.hint { font-size:13px; color:#000; margin-top:4px; }

/* ── Feature checkboxes ── */
.feat-group { margin-bottom:20px; }
.feat-group-title { font-size:13px; font-weight:800; color:#0369a1; text-transform:uppercase; letter-spacing:1px; margin-bottom:10px; display:flex; align-items:center; gap:8px; }
.feat-group-title::after { content:''; flex:1; height:1px; background:#e0f2fe; }
.feat-checks { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:8px; }
.feat-check-item {
  display:flex; align-items:center; gap:10px; padding:10px 14px;
  background:#fafafa; border:1.5px solid #e5e7eb; border-radius:12px;
  cursor:pointer; transition:all .15s; user-select:none;
}
.feat-check-item:hover { border-color:#0ea5e9; background:#f0f9ff; }
.feat-check-item.checked { border-color:#0ea5e9; background:#f0f9ff; }
.feat-check-item input { width:16px; height:16px; accent-color:#0ea5e9; flex-shrink:0; }
.feat-check-item span { font-size:15px; font-weight:600; color:#374151; }

/* ── Pricing row ── */
.price-row { display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px; }
@media(max-width:700px) { .price-row { grid-template-columns:1fr; } }

/* ── Save button ── */
.btn-save {
  display:inline-flex; align-items:center; gap:8px;
  background:var(--accent-grad); color:#fff;
  border:none; border-radius:14px; padding:13px 28px;
  font-size:16px; font-weight:800; cursor:pointer;
  box-shadow:0 4px 16px rgba(17,17,17,.35); transition:transform .2s, box-shadow .2s;
}
.btn-save:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(17,17,17,.45); }
.btn-cancel { display:inline-flex; align-items:center; gap:6px; color:#000; font-size:16px; font-weight:600; text-decoration:none; padding:13px 20px; border-radius:14px; border:1.5px solid #e5e7eb; background:#fff; }
.btn-cancel:hover { border-color:#d1d5db; background:#f9fafb; color:#374151; }
</style>

<div class="pf">

  <!-- Header -->
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
    <a href="<?= base_url('admin/plans') ?>" style="color:#0369a1;font-size:15px;font-weight:700;text-decoration:none;display:flex;align-items:center;gap:4px;">
      <i class="ri-arrow-left-line"></i> Back to Plans
    </a>
    <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;"><?= esc($title) ?></h2>
  </div>

  <!-- Validation errors -->
  <?php if (session()->getFlashdata('errors')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:14px 16px;margin-bottom:20px;">
      <?php foreach ((array) session()->getFlashdata('errors') as $err): ?>
        <div style="font-size:15px;color:#b91c1c;display:flex;align-items:center;gap:6px;"><i class="ri-error-warning-line"></i> <?= esc($err) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php
    $isEdit   = !empty($plan);
    $action   = $isEdit ? base_url('admin/plans/update/'.$plan['id']) : base_url('admin/plans/store');
    $features = $isEdit && !empty($plan['features']) ? json_decode($plan['features'], true) : [];
    $groups   = [];
    foreach ($featureDefs as $key => $def) {
        $groups[$def['group']][$key] = $def['label'];
    }
  ?>
  <form method="POST" action="<?= $action ?>">
    <?= csrf_field() ?>

    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-information-line" style="color:#0369a1;"></i><h6 class="card-hd-title">Plan Details</h6></div>
      <div class="card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:18px;margin-bottom:18px;">
          <div>
            <label>Plan Name *</label>
            <input type="text" name="name" value="<?= esc(old('name', $plan['name'] ?? '')) ?>" placeholder="e.g. Essential, Premium, Elite" required>
          </div>
          <div>
            <label>Audience</label>
            <select name="audience">
              <?php foreach(['school'=>'Schools','affiliate'=>'Affiliates','both'=>'Both'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= old('audience', $plan['audience'] ?? 'school')===$v?'selected':'' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Status</label>
            <select name="status">
              <option value="1" <?= ($plan['status'] ?? 1) ? 'selected' : '' ?>>Active</option>
              <option value="0" <?= !($plan['status'] ?? 1) ? 'selected' : '' ?>>Suspended</option>
            </select>
          </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:14px;">
          <div>
            <label>Trial Days</label>
            <input type="number" name="trial_days" min="0" value="<?= old('trial_days', $plan['trial_days'] ?? 0) ?>">
            <p class="hint">0 = no trial period</p>
          </div>
          <div>
            <label>Grace Days (after expiry)</label>
            <input type="number" name="grace_days" min="0" value="<?= old('grace_days', $plan['grace_days'] ?? 7) ?>">
            <p class="hint">Days before lockout</p>
          </div>
          <div style="display:flex;align-items:center;gap:10px;padding-top:22px;">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin:0;">
              <input type="checkbox" name="is_default" value="1" <?= (($plan['is_default'] ?? 0) ? 'checked' : '') ?> style="width:16px;height:16px;accent-color:#0ea5e9;">
              <span style="font-size:15px;font-weight:700;color:#374151;">Default Plan</span>
            </label>
          </div>
        </div>
        <div>
          <label>Description</label>
          <textarea name="description" placeholder="Brief description shown to schools..."><?= esc(old('description', $plan['description'] ?? '')) ?></textarea>
        </div>
      </div>
    </div>

    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-price-tag-3-line" style="color:#059669;"></i><h6 class="card-hd-title">Pricing & Resource Limits</h6></div>
      <div class="card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;">
          <div>
            <label>Monthly Price ($)</label>
            <input type="number" name="price_monthly" step="0.01" min="0"
                   value="<?= old('price_monthly', $plan['price_monthly'] ?? '0') ?>" placeholder="0.00">
            <p class="hint">Set 0 for free plans</p>
          </div>
          <div>
            <label>Yearly Price ($)</label>
            <input type="number" name="price_yearly" step="0.01" min="0"
                   value="<?= old('price_yearly', $plan['price_yearly'] ?? '0') ?>" placeholder="0.00">
            <p class="hint">Yearly billed upfront</p>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:12px;">
          <div>
            <label>Max Students</label>
            <input type="number" name="max_students" min="1"
                   value="<?= old('max_students', $plan['max_students'] ?? '') ?>" placeholder="∞">
            <p class="hint">Blank = unlimited</p>
          </div>
          <div>
            <label>Max Teachers</label>
            <input type="number" name="max_teachers" min="1"
                   value="<?= old('max_teachers', $plan['max_teachers'] ?? '') ?>" placeholder="∞">
            <p class="hint">Blank = unlimited</p>
          </div>
          <div>
            <label>Max Locations</label>
            <input type="number" name="max_locations" min="1"
                   value="<?= old('max_locations', $plan['max_locations'] ?? '') ?>" placeholder="∞">
            <p class="hint">Blank = unlimited</p>
          </div>
          <div>
            <label>Max Classes</label>
            <input type="number" name="max_classes" min="1"
                   value="<?= old('max_classes', $plan['max_classes'] ?? '') ?>" placeholder="∞">
            <p class="hint">Blank = unlimited</p>
          </div>
          <div>
            <label>Storage (MB)</label>
            <input type="number" name="storage_mb" min="1"
                   value="<?= old('storage_mb', $plan['storage_mb'] ?? '') ?>" placeholder="∞">
            <p class="hint">Blank = unlimited</p>
          </div>
        </div>

        <!-- Live savings calculator -->
        <div id="savingsCalc" style="background:#f0fdf4;border:1px solid #86efac;border-radius:12px;padding:12px 16px;margin-top:14px;font-size:15px;color:#15803d;display:none;">
          <i class="ri-percent-line"></i> Yearly saves <strong id="savingsPct">0%</strong> vs monthly billing
        </div>
      </div>
    </div>

    <div class="ds-card">
      <div class="ds-card-hd">
        <i class="ri-settings-3-line" style="color:#d97706;"></i>
        <h6 class="card-hd-title">Feature Access</h6>
        <span style="margin-left:auto;font-size:13px;color:#000;font-weight:600;">
          <span id="featCount">0</span> of <?= count($featureDefs) ?> features enabled
        </span>
      </div>
      <div class="card-body">
        <div style="display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap;">
          <button type="button" onclick="checkAll(true)"
                  style="background:#e0f2fe;color:#0369a1;border:none;border-radius:10px;padding:7px 14px;font-size:14px;font-weight:700;cursor:pointer;">
            <i class="ri-checkbox-multiple-line"></i> Enable All
          </button>
          <button type="button" onclick="checkAll(false)"
                  style="background:#f3f4f6;color:#000;border:none;border-radius:10px;padding:7px 14px;font-size:14px;font-weight:700;cursor:pointer;">
            <i class="ri-checkbox-blank-line"></i> Clear All
          </button>
        </div>

        <?php foreach ($groups as $groupName => $groupFeatures): ?>
        <div class="feat-group">
          <div class="feat-group-title"><i class="ri-price-tag-line"></i> <?= esc($groupName) ?></div>
          <div class="feat-checks">
            <?php foreach ($groupFeatures as $key => $label): ?>
              <?php $checked = $features[$key] ?? false; ?>
              <label class="feat-check-item <?= $checked ? 'checked' : '' ?>">
                <input type="checkbox" name="features[]" value="<?= $key ?>" <?= $checked ? 'checked' : '' ?> onchange="updateFeatureUI(this)">
                <span><?= esc($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
      <button type="submit" class="btn-save"><i class="ri-save-line"></i> <?= $isEdit ? 'Save Changes' : 'Create Plan' ?></button>
      <a href="<?= base_url('admin/plans') ?>" class="btn-cancel"><i class="ri-close-line"></i> Cancel</a>
    </div>

  </form>
</div>

<script>
// Feature counter
function countFeatures() {
  const checked = document.querySelectorAll('input[name="features[]"]:checked').length;
  document.getElementById('featCount').textContent = checked;
}
function updateFeatureUI(cb) {
  cb.closest('.feat-check-item').classList.toggle('checked', cb.checked);
  countFeatures();
}
function checkAll(state) {
  document.querySelectorAll('input[name="features[]"]').forEach(cb => {
    cb.checked = state;
    cb.closest('.feat-check-item').classList.toggle('checked', state);
  });
  countFeatures();
}
countFeatures();

// Savings calculator
function calcSavings() {
  const monthly = parseFloat(document.querySelector('[name=price_monthly]').value) || 0;
  const yearly  = parseFloat(document.querySelector('[name=price_yearly]').value)  || 0;
  const div = document.getElementById('savingsCalc');
  if (monthly > 0 && yearly > 0) {
    const pct = Math.round((1 - yearly / (monthly * 12)) * 100);
    if (pct > 0) {
      document.getElementById('savingsPct').textContent = pct + '%';
      div.style.display = 'block';
    } else div.style.display = 'none';
  } else div.style.display = 'none';
}
document.querySelector('[name=price_monthly]').addEventListener('input', calcSavings);
document.querySelector('[name=price_yearly]').addEventListener('input', calcSavings);
calcSavings();
</script>

<?= $this->endSection() ?>
