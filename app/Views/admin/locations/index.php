<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.loc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-bottom:24px;}
.loc-card{background:#fff;border-radius:20px;border:2px solid #e5e7eb;padding:20px 22px;transition:transform .2s,box-shadow .2s;position:relative;overflow:hidden;}
.loc-card:hover{transform:translateY(-3px);box-shadow:0 10px 28px rgba(17, 24, 39,.12);}
.loc-card.inactive{opacity:.6;}
.loc-icon{width:46px;height:46px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:24px;margin-bottom:14px;}
.loc-name{font-size:18px;font-weight:800;color:#111111;margin:0 0 4px;}
.loc-meta{font-size:14px;color:#000;display:flex;align-items:center;gap:6px;margin-bottom:3px;}
.loc-classes{display:inline-flex;align-items:center;gap:5px;background:#e0f2fe;color:#0369a1;border-radius:8px;padding:3px 10px;font-size:13px;font-weight:700;margin-top:8px;}
.loc-actions{display:flex;gap:8px;margin-top:14px;padding-top:12px;border-top:1px solid #f1f2f4;flex-wrap:wrap;}
.btn{display:inline-flex;align-items:center;gap:4px;padding:6px 12px;border-radius:9px;font-size:14px;font-weight:700;border:none;cursor:pointer;text-decoration:none;transition:background .15s;}
.btn-edit{background:#e0f2fe;color:#0369a1;}
.btn-edit:hover{background:#bae6fd;color:#0369a1;}
.btn-toggle-on{background:#fef3c7;color:#d97706;}
.btn-toggle-on:hover{background:#fde68a;}
.btn-toggle-off{background:#d1fae5;color:#059669;}
.btn-toggle-off:hover{background:#a7f3d0;}
.btn-del{background:#fee2e2;color:#ef4444;}
.btn-del:hover{background:#fecaca;}
.status-pill-on{position:absolute;top:14px;right:14px;background:#d1fae5;color:#065f46;border-radius:20px;padding:3px 10px;font-size:12px;font-weight:800;}
.status-pill-off{position:absolute;top:14px;right:14px;background:#f3f4f6;color:#000;border-radius:20px;padding:3px 10px;font-size:12px;font-weight:800;}

/* Add/edit modal */
.np-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;}
.np-overlay.open{display:flex;}
.np-modal{background:#fff;border-radius:24px;padding:30px 32px;width:100%;max-width:480px;box-shadow:0 24px 80px rgba(0,0,0,.25);position:relative;}
.np-modal-title{font-size:20px;font-weight:900;color:#111111;margin:0 0 20px;}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:6px;}
input,textarea{width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:16px;font-family:inherit;outline:none;transition:border-color .2s;}
input:focus,textarea:focus{border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.08);}
textarea{resize:vertical;min-height:65px;}
.mb{margin-bottom:14px;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.btn-save{width:100%;padding:12px;background:var(--accent-grad);color:#fff;border:none;border-radius:12px;font-size:16px;font-weight:800;cursor:pointer;margin-top:6px;}

@media (max-width: 768px) {
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 0 !important;
  }
  .page-container {
    padding: 0 !important;
  }
  .pg {
    padding: 16px 12px 40px;
  }
  .loc-card {
    padding: 16px 14px;
  }
  .r2 {
    grid-template-columns: 1fr;
    gap: 10px;
  }
  .np-modal {
    padding: 24px 20px;
    width: calc(100% - 32px);
    max-height: 90vh;
    overflow-y: auto;
    overflow-x: hidden;
  }
}
</style>

<div class="pg">

  <!-- Header -->
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:#111111;margin:0 0 3px;">Locations</h2>
      <p style="font-size:15px;color:#000;margin:0;">Studios, branches, and practice spaces</p>
    </div>
    <button onclick="openModal('add')" style="display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:14px;padding:11px 20px;font-size:15px;font-weight:700;cursor:pointer;box-shadow:0 4px 16px rgba(17,17,17,.3);">
      <i class="ri-add-line"></i> Add Location
    </button>
  </div>

  <!-- Flash -->
  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>
  <?php if(session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:15px;color:#b91c1c;display:flex;align-items:center;gap:8px;">
      <i class="ri-error-warning-line"></i><?= esc(session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>

  <!-- Summary strip -->
  <?php $active = count(array_filter($locations, fn($l) => $l['status'])); ?>
  <div style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:22px;">
    <div style="background:#fff;border-radius:14px;border:1px solid #e5e7eb;padding:12px 20px;display:flex;align-items:center;gap:10px;">
      <i class="ri-map-pin-line" style="color:#0369a1;font-size:20px;"></i>
      <span style="font-size:22px;font-weight:900;color:#111111;"><?= count($locations) ?></span>
      <span style="font-size:14px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.7px;">Total</span>
    </div>
    <div style="background:#fff;border-radius:14px;border:1px solid #e5e7eb;padding:12px 20px;display:flex;align-items:center;gap:10px;">
      <i class="ri-checkbox-circle-line" style="color:#059669;font-size:20px;"></i>
      <span style="font-size:22px;font-weight:900;color:#059669;"><?= $active ?></span>
      <span style="font-size:14px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.7px;">Active</span>
    </div>
  </div>

  <!-- Location cards -->
  <?php if (empty($locations)): ?>
    <div style="background:#fff;border-radius:20px;border:2px dashed #e5e7eb;padding:50px;text-align:center;color:#000;">
      <i class="ri-map-pin-line" style="font-size:42px;display:block;margin-bottom:12px;opacity:.4;"></i>
      <p style="font-size:16px;font-weight:600;margin:0 0 12px;">No locations yet</p>
      <button onclick="openModal('add')" style="background:#0284c7;color:#fff;border:none;border-radius:12px;padding:10px 20px;font-size:15px;font-weight:700;cursor:pointer;">Add your first location</button>
    </div>
  <?php else: ?>
  <div class="loc-grid">
    <?php
    $colors = ['#0ea5e9','#475569','#0284c7','#d97706','#059669','#ea580c'];
    foreach($locations as $i => $loc):
      $color = $colors[$i % count($colors)];
    ?>
    <div class="loc-card <?= $loc['status'] ? '' : 'inactive' ?>">
      <span class="status-pill-<?= $loc['status'] ? 'on' : 'off' ?>"><?= $loc['status'] ? 'Active' : 'Inactive' ?></span>
      <div class="loc-icon" style="background:<?= $color ?>18;color:<?= $color ?>;"><i class="ri-map-pin-2-line"></i></div>
      <h3 class="loc-name"><?= esc($loc['name']) ?></h3>
      <?php if(!empty($loc['city'])): ?>
        <div class="loc-meta"><i class="ri-community-line" style="color:#000;"></i><?= esc($loc['city']) ?></div>
      <?php endif; ?>
      <?php if(!empty($loc['address'])): ?>
        <div class="loc-meta"><i class="ri-road-map-line" style="color:#000;"></i><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:200px;"><?= esc($loc['address']) ?></span></div>
      <?php endif; ?>
      <?php if(!empty($loc['phone'])): ?>
        <div class="loc-meta"><i class="ri-phone-line" style="color:#000;"></i><?= esc($loc['phone']) ?></div>
      <?php endif; ?>
      <span class="loc-classes"><i class="ri-book-open-line"></i><?= $loc['class_count'] ?> class<?= $loc['class_count'] != 1 ? 'es' : '' ?></span>
      <div class="loc-actions">
        <button onclick='openModal("edit",<?= json_encode($loc) ?>)' class="btn btn-edit"><i class="ri-edit-line"></i>Edit</button>
        <form method="POST" action="<?= base_url('admin/locations/toggle/'.$loc['id']) ?>" style="margin:0;">
          <?= csrf_field() ?>
          <button type="submit" class="btn <?= $loc['status'] ? 'btn-toggle-on' : 'btn-toggle-off' ?>">
            <i class="ri-<?= $loc['status'] ? 'pause' : 'play' ?>-circle-line"></i>
            <?= $loc['status'] ? 'Deactivate' : 'Activate' ?>
          </button>
        </form>
        <?php if($loc['class_count'] == 0): ?>
        <form method="POST" action="<?= base_url('admin/locations/delete/'.$loc['id']) ?>" style="margin:0;"
              onsubmit="return confirm('Delete this location?')">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-del"><i class="ri-delete-bin-line"></i>Delete</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- ADD modal -->
<div class="np-overlay" id="modal-add">
  <div class="np-modal">
    <button onclick="closeModal('add')" style="position:absolute;top:14px;right:14px;background:none;border:none;font-size:24px;color:#000;cursor:pointer;">&times;</button>
    <h3 class="np-modal-title"><i class="ri-map-pin-2-fill" style="color:#0369a1;"></i> Add Location</h3>
    <form method="POST" action="<?= base_url('admin/locations/store') ?>">
      <?= csrf_field() ?>
      <div class="mb">
        <label>Location Name *</label>
        <input type="text" name="name" required placeholder="e.g. Studio 1, Main Branch">
      </div>
      <div class="r2 mb">
        <div><label>City</label><input type="text" name="city" placeholder="Chennai"></div>
        <div><label>Phone</label><?= phone_field(['name'=>'phone']) ?></div>
      </div>
      <div class="mb">
        <label>Address</label>
        <textarea name="address" placeholder="Full address..."></textarea>
      </div>
      <button type="submit" class="btn-save"><i class="ri-add-line"></i> Add Location</button>
    </form>
  </div>
</div>

<!-- EDIT modal -->
<div class="np-overlay" id="modal-edit">
  <div class="np-modal">
    <button onclick="closeModal('edit')" style="position:absolute;top:14px;right:14px;background:none;border:none;font-size:24px;color:#000;cursor:pointer;">&times;</button>
    <h3 class="np-modal-title"><i class="ri-edit-line" style="color:#0369a1;"></i> Edit Location</h3>
    <form method="POST" id="edit-form" action="">
      <?= csrf_field() ?>
      <div class="mb">
        <label>Location Name *</label>
        <input type="text" name="name" id="edit-name" required>
      </div>
      <div class="r2 mb">
        <div><label>City</label><input type="text" name="city" id="edit-city"></div>
        <div><label>Phone</label><?= phone_field(['name'=>'phone','id'=>'edit-phone']) ?></div>
      </div>
      <div class="mb">
        <label>Address</label>
        <textarea name="address" id="edit-address"></textarea>
      </div>
      <button type="submit" class="btn-save"><i class="ri-save-line"></i> Save Changes</button>
    </form>
  </div>
</div>

<script>
function openModal(type, data) {
  if (type === 'add') {
    document.getElementById('modal-add').classList.add('open');
  } else {
    document.getElementById('edit-name').value    = data.name    || '';
    document.getElementById('edit-city').value    = data.city    || '';
    document.getElementById('edit-phone').value   = data.phone   || '';
    var eccp = document.getElementById('edit-phone_cc');
    if (eccp) { eccp.value = data.phone_country_code || eccp.value; if (window.phSync) window.phSync(); }
    document.getElementById('edit-address').value = data.address || '';
    document.getElementById('edit-form').action   = '<?= base_url('admin/locations/update/') ?>' + data.id;
    document.getElementById('modal-edit').classList.add('open');
  }
}
function closeModal(type) {
  document.getElementById('modal-' + type).classList.remove('open');
}
// Close on backdrop click
['modal-add','modal-edit'].forEach(id => {
  document.getElementById(id).addEventListener('click', function(e) {
    if (e.target === this) closeModal(id.replace('modal-',''));
  });
});
</script>

<?= $this->endSection() ?>
