<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.pg{background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;}
.pg-title{font-size:24px;font-weight:900;color:var(--text-primary);margin:0 0 3px;}
.pg-sub{font-size:15px;color:var(--text-secondary);margin:0;}
.ff-filters{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;}
.ff-filters input,.ff-filters select{padding:8px 14px;border:1.5px solid var(--border-default);border-radius:11px;font-size:15px;font-family:inherit;background:var(--card-surface);color:var(--text-primary);}
.ff-filters input:focus,.ff-filters select:focus{border-color:var(--accent);outline:none;}
.ff-tenant-card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:18px;overflow:hidden;margin-bottom:14px;transition:box-shadow .15s;}
.ff-tenant-card:hover{box-shadow:0 4px 20px rgba(17, 24, 39,.1);}
.ff-tenant-hd{display:flex;align-items:center;gap:12px;padding:14px 18px;border-bottom:1px solid var(--border-subtle);}
.ff-av{width:38px;height:38px;border-radius:10px;flex-shrink:0;overflow:hidden;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:17px;background:linear-gradient(135deg,var(--accent-light),var(--accent));color:var(--accent-text);}
.ff-name{font-size:16px;font-weight:800;color:var(--text-primary);}
.ff-meta{font-size:13px;color:var(--text-secondary);margin-top:1px;}
.ff-actions{margin-left:auto;display:flex;gap:8px;}
.ff-action-btn{padding:5px 12px;border-radius:8px;font-size:13px;font-weight:700;border:none;cursor:pointer;font-family:inherit;}
.badge{border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;display:inline-block;}
.b-active{background:#d1fae5;color:#065f46;}
.b-suspended{background:#fee2e2;color:#b91c1c;}
.b-inactive{background:#f3f4f6;color:#000;}
.b-school{background:#e0f2fe;color:#075985;}
.b-affiliate{background:#f1f5f9;color:#1e293b;}
.ff-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:0;padding:14px 18px 12px;}
.ff-group{margin-bottom:12px;}
.ff-group-label{font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.8px;color:var(--text-secondary);margin-bottom:8px;}
.ff-toggle-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:5px 0;}
.ff-toggle-label{font-size:14px;font-weight:600;color:var(--text-primary);}
/* Toggle switch */
.sw{position:relative;display:inline-block;width:38px;height:21px;flex-shrink:0;}
.sw input{opacity:0;width:0;height:0;}
.sw-slider{position:absolute;cursor:pointer;inset:0;background:var(--border-default);border-radius:21px;transition:.2s;}
.sw-slider:before{position:absolute;content:"";height:15px;width:15px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s;}
.sw input:checked+.sw-slider{background:var(--accent);}
.sw input:checked+.sw-slider:before{transform:translateX(17px);}
.sw input:disabled+.sw-slider{opacity:.5;cursor:not-allowed;}
/* Toast */
#ff-toast{position:fixed;bottom:24px;right:24px;background:var(--accent);color:#fff;border-radius:12px;padding:10px 18px;font-size:15px;font-weight:700;z-index:9999;box-shadow:0 8px 24px rgba(0,0,0,.15);opacity:0;transform:translateY(8px);transition:opacity .2s,transform .2s;pointer-events:none;}
#ff-toast.show{opacity:1;transform:translateY(0);}
</style>

<div class="pg">
  <div class="pg-hd">
    <div>
      <h2 class="pg-title"><i class="ri-toggle-line" style="color:var(--accent);"></i> Feature Flags<?= help_button('admin.feature_flags') ?></h2>
      <p class="pg-sub">Enable or disable modules per tenant. Changes take effect immediately.</p>
    </div>
    <div style="display:flex;gap:8px;align-items:center;">
      <span style="font-size:14px;color:var(--text-secondary);"><?= count($tenants) ?> organizations</span>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <!-- Filters -->
  <form method="GET" class="ff-filters">
    <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="Search organization…" style="flex:1;min-width:160px;">
    <select name="type">
      <option value="">All Types</option>
      <option value="school"    <?= ($filters['type'] ?? '') === 'school'    ? 'selected' : '' ?>>Schools</option>
      <option value="affiliate" <?= ($filters['type'] ?? '') === 'affiliate' ? 'selected' : '' ?>>Affiliates</option>
    </select>
    <button type="submit" style="padding:8px 18px;background:var(--accent);color:#fff;border:none;border-radius:11px;font-size:15px;font-weight:700;cursor:pointer;">Filter</button>
  </form>

  <!-- Feature key legend -->
  <div style="background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:12px 16px;margin-bottom:18px;font-size:14px;color:var(--text-secondary);">
    <i class="ri-information-line" style="color:var(--accent);"></i>
    Toggles override plan defaults. A feature is <strong>ON</strong> if the plan enables it unless overridden <strong>OFF</strong> here, and vice versa.
    Toggle the switch to override. Use <strong>Enable All / Disable All</strong> for bulk changes per tenant.
  </div>

  <?php if (empty($tenants)): ?>
    <div style="text-align:center;padding:60px;color:var(--text-secondary);">
      <i class="ri-building-4-line" style="font-size:42px;display:block;margin-bottom:12px;opacity:.4;"></i>
      No organizations found.
    </div>
  <?php else: ?>
    <?php foreach ($tenants as $t):
      $tid  = (int) $t['id'];
      $feat = $features[$tid] ?? [];
    ?>
    <div class="ff-tenant-card" id="tc-<?= $tid ?>">
      <div class="ff-tenant-hd">
        <div class="ff-av">
          <?php if (!empty($t['logo']) && file_exists(FCPATH . $t['logo'])): ?>
            <img src="<?= base_url($t['logo']) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
          <?php else: ?>
            <?= strtoupper(substr($t['name'], 0, 1)) ?>
          <?php endif; ?>
        </div>
        <div>
          <div class="ff-name"><?= esc($t['name']) ?></div>
          <div class="ff-meta">
            <span class="ds-badge b-<?= $t['type'] ?>"><?= ucfirst($t['type']) ?><?= $t['is_rental'] ? ' (Rental)' : '' ?></span>
            &nbsp;<span class="ds-badge b-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span>
            <?php if (!empty($t['plan_name'])): ?>
              &nbsp;<span style="color:var(--text-secondary);"><?= esc($t['plan_name']) ?></span>
            <?php endif; ?>
          </div>
        </div>
        <div class="ff-actions">
          <button class="ff-action-btn" style="background:var(--accent-light);color:var(--accent-text);"
                  onclick="bulkSet(<?= $tid ?>, true)"><i class="ri-toggle-right-line"></i> Enable All</button>
          <button class="ff-action-btn" style="background:var(--bg-subtle);color:var(--text-secondary);"
                  onclick="bulkSet(<?= $tid ?>, false)"><i class="ri-toggle-left-line"></i> Disable All</button>
          <a href="<?= base_url('admin/schools/view/'.$tid) ?>" class="ff-action-btn" style="background:var(--bg-subtle);color:var(--text-secondary);text-decoration:none;">
            <i class="ri-external-link-line"></i> View
          </a>
        </div>
      </div>

      <!-- Feature toggles grouped -->
      <div class="ff-grid">
        <?php foreach ($featureGroups as $groupLabel => $groupKeys): ?>
        <div class="ff-group">
          <div class="ff-group-label"><?= esc($groupLabel) ?></div>
          <?php foreach ($groupKeys as $key):
            if (!isset($featureKeys[$key])) continue;
            $isOn = \App\Libraries\PlanLimitService::isOn($feat, $key);
          ?>
          <div class="ff-toggle-row">
            <span class="ff-toggle-label"><?= esc($featureKeys[$key]) ?></span>
            <label class="sw" title="<?= esc($featureKeys[$key]) ?>">
              <input type="checkbox" <?= $isOn ? 'checked' : '' ?>
                     onchange="toggleFeature(<?= $tid ?>, '<?= esc($key) ?>', this.checked)"
                     data-tid="<?= $tid ?>" data-key="<?= esc($key) ?>">
              <span class="sw-slider"></span>
            </label>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<div id="ff-toast"></div>

<?= $this->section('scripts') ?>
<script>
const CSRF_NAME  = '<?= csrf_token() ?>';
const CSRF_HASH  = '<?= csrf_hash() ?>';
const BASE_URL   = '<?= rtrim(base_url(), '/') ?>';

function toast(msg, ok) {
  const t = document.getElementById('ff-toast');
  t.textContent = msg;
  t.style.background = ok ? 'var(--accent)' : '#ef4444';
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2200);
}

function toggleFeature(tenantId, key, enabled) {
  const fd = new FormData();
  fd.append(CSRF_NAME, CSRF_HASH);
  fd.append('key', key);
  fd.append('enabled', enabled ? '1' : '0');

  fetch(BASE_URL + '/admin/feature-flags/toggle/' + tenantId, {method:'POST', body:fd})
    .then(r => r.json())
    .then(d => {
      if (d.success) {
        toast((enabled ? 'Enabled: ' : 'Disabled: ') + d.feature, true);
      } else {
        toast(d.error || 'Error', false);
      }
    })
    .catch(() => toast('Network error', false));
}

function bulkSet(tenantId, enabled) {
  if (!confirm((enabled ? 'Enable' : 'Disable') + ' ALL features for this tenant?')) return;

  const fd = new FormData();
  fd.append(CSRF_NAME, CSRF_HASH);
  fd.append('enabled', enabled ? '1' : '0');

  fetch(BASE_URL + '/admin/feature-flags/bulk-set/' + tenantId, {method:'POST', body:fd})
    .then(r => r.json())
    .then(d => {
      if (d.success) {
        // Update all checkboxes in this tenant card
        document.querySelectorAll('#tc-' + tenantId + ' input[type=checkbox]').forEach(cb => {
          cb.checked = enabled;
        });
        toast(enabled ? 'All features enabled' : 'All features disabled', true);
      } else {
        toast(d.error || 'Error', false);
      }
    })
    .catch(() => toast('Network error', false));
}
</script>
<?= $this->endSection() ?>

<?= $this->endSection() ?>
