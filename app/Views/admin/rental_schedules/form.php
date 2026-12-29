<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pf{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:22px;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.r3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;}
@media(max-width:700px){.r2,.r3{grid-template-columns:1fr;}}
.mb{margin-bottom:16px;}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:7px;}
input,select,textarea{width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:16px;font-family:inherit;color:#111111;background:#fafafa;outline:none;transition:border-color .2s;box-sizing:border-box;}
input:focus,select:focus,textarea:focus{border-color:#0284c7;box-shadow:0 0 0 3px rgba(2,132,199,.08);background:#fff;}
textarea{resize:vertical;min-height:72px;}
.req{color:#ef4444;}
.hint{font-size:13px;color:#000;margin-top:4px;}
.btn-save{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(2,132,199,.3);transition:transform .2s;}
.btn-save:hover{transform:translateY(-2px);}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;color:#000;font-size:16px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:14px;border:1.5px solid #e5e7eb;background:#fff;}
.conflict-alert{background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;}

/* Day picker grid */
.day-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:8px;}
.day-opt{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:12px 4px;border-radius:12px;border:2px solid #e5e7eb;cursor:pointer;transition:all .15s;background:#fafafa;}
.day-opt:hover{border-color:#0284c7;background:#e0f2fe;}
.day-opt input[type=radio]{display:none;}
.day-opt.selected{background:#e0f2fe;border-color:#0284c7;}
.day-opt .day-name{font-size:13px;font-weight:800;color:#374151;text-transform:uppercase;letter-spacing:.5px;}
.day-opt .day-short{font-size:20px;font-weight:900;color:#0284c7;}

.form-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

@media (max-width: 768px) {
  .wrapper,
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
  .pf {
    padding: 16px 12px 40px;
  }
  .card-body {
    padding: 16px 14px !important;
  }
  .day-grid {
    grid-template-columns: repeat(4, 1fr) !important;
    gap: 6px !important;
  }
  .day-opt {
    padding: 10px 4px !important;
  }
  .day-opt .day-short {
    font-size: 18px !important;
  }
  
  .form-actions {
    flex-direction: column;
    align-items: stretch;
    gap: 10px !important;
  }
  .btn-save, .btn-cancel {
    width: 100%;
    justify-content: center;
    box-sizing: border-box;
  }
}
</style>

<div class="pf">
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
    <a data-back href="<?= base_url('admin/rental-schedules') ?>" style="color:#0284c7;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Schedules</a>
    <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;"><?= esc($title) ?></h2>
  </div>

  <?php if(session()->getFlashdata('errors')): ?>
    <div class="conflict-alert">
      <?php foreach((array)session()->getFlashdata('errors') as $e): ?>
        <div><i class="ri-error-warning-line"></i> <?= esc($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php
    $isEdit = !empty($slot);
    $action = $isEdit ? base_url('admin/rental-schedules/update/'.$slot['id']) : base_url('admin/rental-schedules/store');
  ?>
  <form method="POST" action="<?= $action ?>">
    <?= csrf_field() ?>

    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-calendar-line" style="color:#0284c7;"></i><h6 class="card-hd-title">Schedule Slot</h6></div>
      <div class="card-body">

        <?php if(!$isEdit): ?>
        <!-- Affiliate + School selectors -->
        <div class="r2 mb">
          <div>
            <label>Rental Affiliate <span class="req">*</span></label>
            <select name="affiliate_id" id="affiliateSelect" required onchange="updateSchool()">
              <option value="">— Select affiliate —</option>
              <?php foreach($affiliates as $a): ?>
                <option value="<?= $a['id'] ?>" data-school="<?= $a['parent_tenant_id'] ?? '' ?>"
                  <?= old('affiliate_id',(string)($affiliateId??''))===(string)$a['id']?'selected':'' ?>>
                  <?= esc($a['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>School (Space Provider) <span class="req">*</span></label>
            <select name="school_id" id="schoolSelect" required onchange="loadLocations(this.value)">
              <option value="">— Auto-filled from affiliate —</option>
              <?php foreach($schools as $s): ?>
                <option value="<?= $s['id'] ?>" <?= old('school_id',(string)$schoolId)===(string)$s['id']?'selected':'' ?>><?= esc($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <?php else: ?>
          <input type="hidden" name="affiliate_id" value="<?= $slot['affiliate_id'] ?>">
          <input type="hidden" name="school_id"    value="<?= $slot['school_id'] ?>">
        <?php endif; ?>

        <!-- Studio location -->
        <div class="mb">
          <label>Studio / Location</label>
          <select name="location_id" id="locationSelect">
            <option value="">— Any / Not specified —</option>
            <?php foreach($locations as $l): ?>
              <option value="<?= $l['id'] ?>" <?= old('location_id',(string)($slot['location_id']??''))===(string)$l['id']?'selected':'' ?>><?= esc($l['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="hint">Which studio or room within the school</p>
        </div>

        <!-- Day of week picker -->
        <div class="mb">
          <label>Day of Week <span class="req">*</span></label>
          <?php
            $days = [0=>'Sun',1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat'];
            $selectedDay = (int) old('day_of_week', $slot['day_of_week'] ?? date('w'));
          ?>
          <div class="day-grid">
            <?php foreach($days as $d=>$name): ?>
            <label class="day-opt <?= $d===$selectedDay?'selected':'' ?>" onclick="selectDay(this,<?= $d ?>)">
              <input type="radio" name="day_of_week" value="<?= $d ?>" <?= $d===$selectedDay?'checked':'' ?>>
              <span class="day-name"><?= $name ?></span>
              <span class="day-short"><?= $d ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Time range -->
        <div class="r2 mb">
          <div>
            <label>Start Time <span class="req">*</span></label>
            <input type="time" name="start_time" value="<?= esc(old('start_time',$slot['start_time']??'09:00')) ?>" required>
          </div>
          <div>
            <label>End Time <span class="req">*</span></label>
            <input type="time" name="end_time" value="<?= esc(old('end_time',$slot['end_time']??'12:00')) ?>" required>
          </div>
        </div>

        <!-- Label + notes + status -->
        <div class="r2 mb">
          <div>
            <label>Label <span style="font-size:13px;color:#000;">(optional)</span></label>
            <input type="text" name="label" value="<?= esc(old('label',$slot['label']??'')) ?>" placeholder="e.g. Bharatanatyam Batch A">
          </div>
          <div>
            <label>Status</label>
            <select name="status">
              <?php foreach(['active'=>'Active','pending_approval'=>'Pending Approval','inactive'=>'Inactive'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= old('status',$slot['status']??'active')===$v?'selected':'' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="mb">
          <label>Notes</label>
          <textarea name="notes" placeholder="Any additional notes about this slot…"><?= esc(old('notes',$slot['notes']??'')) ?></textarea>
        </div>

      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn-save"><i class="ri-save-line"></i><?= $isEdit?'Save Changes':'Add Slot' ?></button>
      <a href="<?= base_url('admin/rental-schedules') ?>" class="btn-cancel"><i class="ri-close-line"></i> Cancel</a>
    </div>
  </form>
</div>

<script>
function selectDay(label, day) {
  document.querySelectorAll('.day-opt').forEach(l => l.classList.remove('selected'));
  label.classList.add('selected');
  label.querySelector('input[type=radio]').checked = true;
}

function updateSchool() {
  const sel = document.getElementById('affiliateSelect');
  const opt = sel.options[sel.selectedIndex];
  const schoolId = opt ? opt.dataset.school : '';
  const schoolSel = document.getElementById('schoolSelect');
  if (schoolSel && schoolId) {
    for (let o of schoolSel.options) {
      if (o.value === schoolId) { o.selected = true; break; }
    }
    loadLocations(schoolId);
  }
}

function loadLocations(schoolId) {
  if (!schoolId) return;
  fetch('<?= base_url('admin/rental-schedules/locations/') ?>' + schoolId)
    .then(r => r.json())
    .then(locs => {
      const sel = document.getElementById('locationSelect');
      sel.innerHTML = '<option value="">— Any / Not specified —</option>';
      locs.forEach(l => {
        const o = document.createElement('option');
        o.value = l.id; o.textContent = l.name;
        sel.appendChild(o);
      });
    });
}
</script>
<?= $this->endSection() ?>
