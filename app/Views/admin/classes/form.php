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
input,select,textarea{width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:16px;font-family:inherit;color:#111111;background:#fafafa;outline:none;transition:border-color .2s,box-shadow .2s;}
input:focus,select:focus,textarea:focus{border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.08);background:#fff;}
textarea{resize:vertical;min-height:70px;}
.hint{font-size:13px;color:#000;margin-top:4px;}

/* Day picker */
.day-picker{display:flex;gap:8px;flex-wrap:wrap;}
.day-label{display:flex;flex-direction:column;align-items:center;cursor:pointer;user-select:none;}
.day-label input{display:none;}
.day-label span{width:42px;height:42px;border-radius:12px;border:2px solid #e5e7eb;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;color:#000;text-transform:uppercase;transition:all .15s;}
.day-label input:checked + span{background:var(--accent-grad);border-color:#0ea5e9;color:#fff;box-shadow:0 4px 12px rgba(17,17,17,.3);}
.day-label span:hover{border-color:#7dd3fc;color:#0369a1;}

/* Fee cards */
.fee-card{background:#f6f9fc;border:1.5px solid #e0f2fe;border-radius:14px;padding:16px;text-align:center;}
.fee-card label{margin-bottom:8px;color:#0369a1;}
.fee-card input{text-align:center;font-size:20px;font-weight:800;}

/* Save button */
.btn-save{display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(17,17,17,.3);transition:transform .2s;}
.btn-save:hover{transform:translateY(-2px);}
.btn-notify{display:inline-flex;align-items:center;gap:8px;background:#fff;color:#0369a1;border:1.5px solid #38bdf8;border-radius:14px;padding:13px 24px;font-size:16px;font-weight:800;cursor:pointer;transition:.2s;}
.btn-notify:hover{background:#f0f9ff;transform:translateY(-2px);}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;color:#000;font-size:16px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:14px;border:1.5px solid #e5e7eb;background:#fff;}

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
  .pf {
    padding: 16px 12px 40px;
  }
  .card-body {
    padding: 16px 14px;
  }
  #feeSummary {
    padding: 12px 14px !important;
    gap: 12px !important;
  }
}
</style>

<div class="pf">
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
    <a href="<?= base_url('admin/classes') ?>" data-back style="color:#0369a1;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Classes</a>
    <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;"><?= esc($title) ?><?= help_button(help_page_key()) /* admin.classes.create | .edit */ ?></h2>
  </div>

  <?php if(session()->getFlashdata('errors')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:14px 16px;margin-bottom:20px;">
      <?php foreach((array)session()->getFlashdata('errors') as $e): ?>
        <div style="font-size:15px;color:#b91c1c;display:flex;align-items:center;gap:6px;"><i class="ri-error-warning-line"></i><?= esc($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php
    $isEdit = !empty($class);
    $action = $isEdit ? base_url('admin/classes/update/'.$class['id']) : base_url('admin/classes/store');
    $selectedDays = $class ? explode(',', $class['schedule_day'] ?? '') : [];
  ?>
  <form method="POST" action="<?= $action ?>">
    <?= csrf_field() ?>
    <?php if (!empty($reviewSem)): ?>
      <!-- Clone-review context (V2.0.010): Save marks this class reviewed + returns to Continue Review. -->
      <input type="hidden" name="review_sem" value="<?= (int) $reviewSem ?>">
    <?php endif; ?>

    <!-- Basic info -->
    <div class="ds-card">
      <div class="ds-card-hd" data-tour="class-form-info"><i class="ri-book-open-line" style="color:#0369a1;"></i><h6 class="card-hd-title">Class Information</h6></div>
      <div class="card-body">
        <div class="mb">
          <label>Class Name *</label>
          <input type="text" name="name" value="<?= esc(old('name',$class['name']??'')) ?>" required placeholder="e.g. Bharatanatyam – Beginner, Kathak Advanced">
        </div>
        <div class="r2 mb">
          <div>
            <label>Location</label>
            <select name="location_id" id="cls-loc" onchange="filterSems()">
              <option value="">— No location —</option>
              <?php foreach($locations as $l): ?>
                <option value="<?= $l['id'] ?>" <?= old('location_id',$class['location_id']??'')==$l['id']?'selected':'' ?>><?= esc($l['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Semester <span id="cls-sem-hint" style="font-size:12px;color:#9aa0b2;font-weight:600;"></span></label>
            <select name="semester_id" id="cls-sem">
              <option value="">— No semester —</option>
              <?php foreach($semesters as $s): ?>
                <option value="<?= $s['id'] ?>" data-loc="<?= (int)($s['location_id'] ?? 0) ?>"<?= (!empty($s['is_current_only']) || (int) ($class['semester_id'] ?? 0) === (int) $s['id']) ? ' data-current="1"' : '' ?> <?= old('semester_id',$class['semester_id']??'')==$s['id']?'selected':'' ?>>
                  <?= esc($s['name']) ?> <?= $s['status']==='active'?'✓':'' ?><?= !empty($s['is_current_only']) ? ' (' . esc(ucfirst((string) $s['status'])) . ' — current)' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <?php
          // V5.4.000 — multiple instructors with roles, replacing the single
          // teacher_id select. The Class Lead is still written to
          // nato_classes.teacher_id by ClassTeacherService, so every existing
          // teacher query, report and permission check is unaffected.
          $rosterJson = [];
          foreach (($roster ?? []) as $m) {
              $rosterJson[] = ['id' => (int) $m['user_id'], 'name' => $m['name'], 'role' => $m['role']];
          }
        ?>
        <div class="mb">
          <label>Staff</label>
          <div class="ins-box">
            <div class="ins-pick">
              <input type="text" id="insSearch" class="ins-search" placeholder="Search staff by name…" autocomplete="off">
              <div id="insResults" class="ins-results"></div>
            </div>
            <div id="insList" class="ins-list"></div>
            <p class="hint" style="margin-top:8px;">
              Each person's role comes from their staff record — no need to pick one here.
              Only one <strong>Class Lead</strong> per class.
            </p>
          </div>
          <?php if(empty($staffList)): ?>
            <p class="hint" style="color:#d97706;"><i class="ri-alert-line"></i> No staff added yet — <a href="<?= base_url('admin/teachers/create') ?>" style="color:#0369a1;font-weight:700;">add a staff member first</a></p>
          <?php endif; ?>
        </div>

        <style>
        .ins-box{border:1px solid #dfe2e7;border-radius:12px;padding:12px;background:#fbfaff;}
        .ins-pick{position:relative;}
        .ins-search{width:100%;border:1px solid #dfe2e7;border-radius:9px;padding:9px 12px;font-size:15.5px;font-family:inherit;background:#fff;}
        .ins-search:focus{outline:none;border-color:#0ea5e9;}
        .ins-results{position:absolute;top:100%;left:0;right:0;z-index:40;background:#fff;border:1px solid #dfe2e7;border-radius:10px;margin-top:4px;max-height:210px;overflow-y:auto;box-shadow:0 8px 22px rgba(50, 98, 120,.12);display:none;}
        .ins-results.on{display:block;}
        .ins-opt{padding:9px 12px;font-size:15px;cursor:pointer;display:flex;justify-content:space-between;gap:10px;}
        .ins-opt:hover{background:#f0f9ff;}
        .ins-opt .r{font-size:13px;color:#8b8f9a;}
        .ins-none{padding:11px 12px;font-size:14.5px;color:#8b8f9a;}
        .ins-list{margin-top:10px;display:flex;flex-direction:column;gap:8px;}
        .ins-row{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #dfe2e7;border-radius:10px;padding:9px 11px;}
        .ins-row.lead{border-color:#bae6fd;background:#fafcfd;}
        .ins-nm{font-size:15.5px;font-weight:700;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
        .ins-badge{border-radius:7px;padding:5px 10px;font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;white-space:nowrap;flex:none;}
        .ins-badge.r-lead{background:#e0f2fe;color:#075985;}
        .ins-badge.r-teacher{background:#dbeafe;color:#1e40af;}
        .ins-badge.r-assistant{background:#dcfce7;color:#15803d;}
        .ins-x{border:none;background:#fee2e2;color:#b91c1c;border-radius:8px;width:30px;height:30px;cursor:pointer;font-size:16px;flex:none;display:grid;place-items:center;}
        .ins-x:hover{background:#fecaca;}
        .ins-empty{font-size:14.5px;color:#8b8f9a;padding:8px 2px;}
        @media(max-width:560px){.ins-row{flex-wrap:wrap;}.ins-nm{flex-basis:100%;}}
        </style>

        <script>
        (function () {
          // Assignable staff, each already carrying the role their own staff
          // record implies (ClassTeacherService::deriveRole). The form never asks
          // for a role — it only shows what the staff record says.
          const STAFF = <?= json_encode(array_map(static fn($t) => [
              'id'    => (int) $t['id'],
              'name'  => $t['name'],
              'role'  => $t['class_role'],
              'label' => $t['role_label'],
          ], $staffList), JSON_UNESCAPED_UNICODE) ?>;
          // Existing assignments (Edit) — empty on Create.
          let chosen = <?= json_encode($rosterJson, JSON_UNESCAPED_UNICODE) ?>;

          const ROLES = { lead: 'Class Lead', teacher: 'Teacher / Instructor', assistant: 'Assistant Teacher' };
          const search  = document.getElementById('insSearch');
          const results = document.getElementById('insResults');
          const list    = document.getElementById('insList');

          function render() {
            list.innerHTML = '';
            if (!chosen.length) {
              list.innerHTML = '<div class="ins-empty">No staff assigned yet.</div>';
              return;
            }
            chosen.forEach(function (c, i) {
              const row = document.createElement('div');
              row.className = 'ins-row' + (c.role === 'lead' ? ' lead' : '');

              const nm = document.createElement('div');
              nm.className = 'ins-nm';
              nm.textContent = c.name;
              row.appendChild(nm);

              // Read-only: the role is the staff member's own, shown not chosen.
              const badge = document.createElement('span');
              badge.className = 'ins-badge r-' + c.role;
              badge.textContent = ROLES[c.role] || c.role;
              row.appendChild(badge);

              const hid = document.createElement('input');
              hid.type = 'hidden'; hid.name = 'instructor_ids[]'; hid.value = c.id;
              row.appendChild(hid);

              const x = document.createElement('button');
              x.type = 'button'; x.className = 'ins-x'; x.title = 'Remove';
              x.innerHTML = '<i class="ri-close-line"></i>';
              x.addEventListener('click', function () { chosen.splice(i, 1); render(); });
              row.appendChild(x);

              list.appendChild(row);
            });
          }

          function showResults(q) {
            const taken = chosen.map(function (c) { return c.id; });
            const hits = STAFF.filter(function (s) {
              return taken.indexOf(s.id) === -1 &&
                     (!q || s.name.toLowerCase().indexOf(q.toLowerCase()) !== -1);
            }).slice(0, 12);

            results.innerHTML = '';
            if (!hits.length) {
              results.innerHTML = '<div class="ins-none">' + (q ? 'No matching staff.' : 'Everyone is already assigned.') + '</div>';
            } else {
              hits.forEach(function (s) {
                const d = document.createElement('div');
                d.className = 'ins-opt';
                d.innerHTML = '<span></span><span class="r">' + s.label + '</span>';
                d.firstChild.textContent = s.name;
                d.addEventListener('mousedown', function (e) {
                  e.preventDefault();
                  // Role comes from the staff record. If this person is a Class
                  // Leader and the class already has one, they join at their base
                  // level instead — the server applies the same rule.
                  let role = s.role;
                  if (role === 'lead' && chosen.some(function (c) { return c.role === 'lead'; })) {
                    role = 'assistant';
                  }
                  chosen.push({ id: s.id, name: s.name, role: role });
                  search.value = '';
                  results.classList.remove('on');
                  render();
                });
                results.appendChild(d);
              });
            }
            results.classList.add('on');
          }

          search.addEventListener('focus', function () { showResults(search.value.trim()); });
          search.addEventListener('input', function () { showResults(search.value.trim()); });
          search.addEventListener('blur',  function () { setTimeout(function () { results.classList.remove('on'); }, 120); });

          render();
        })();
        </script>
        <div>
          <label>Description</label>
          <textarea name="description" placeholder="Brief class description..."><?= esc(old('description',$class['description']??'')) ?></textarea>
        </div>
      </div>
    </div>

    <!-- Schedule -->
    <div class="ds-card">
      <div class="ds-card-hd" data-tour="class-form-schedule"><i class="ri-time-line" style="color:#059669;"></i><h6 class="card-hd-title">Schedule</h6></div>
      <div class="card-body">
        <div class="mb">
          <label>Class Days</label>
          <div class="day-picker">
            <?php foreach(['mon'=>'Mon','tue'=>'Tue','wed'=>'Wed','thu'=>'Thu','fri'=>'Fri','sat'=>'Sat','sun'=>'Sun'] as $val=>$lbl): ?>
            <label class="day-label">
              <input type="checkbox" name="schedule_day[]" value="<?= $val ?>" <?= in_array($val,$selectedDays)?'checked':'' ?>>
              <span><?= $lbl ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="r3">
          <div>
            <label>Class Start Date</label>
            <input type="date" name="start_date" value="<?= esc(old('start_date',$class['start_date']??'')) ?>">
          </div>
          <div>
            <label>Class End Date</label>
            <input type="date" name="end_date" value="<?= esc(old('end_date',$class['end_date']??'')) ?>">
            <p class="hint">The class runs from start to end date</p>
          </div>
          <div>
            <label>Fee Due Date</label>
            <input type="date" name="fee_due_date" value="<?= esc(old('fee_due_date',$class['fee_due_date']??'')) ?>">
            <p class="hint">Date by which the class fee must be paid</p>
          </div>
        </div>
        <div class="r3">
          <div>
            <label>Start Time</label>
            <input type="time" name="start_time" value="<?= esc(old('start_time',$class['start_time']??'')) ?>">
          </div>
          <div>
            <label>End Time</label>
            <input type="time" name="end_time" value="<?= esc(old('end_time',$class['end_time']??'')) ?>">
          </div>
          
          <div>
            <label>Capacity</label>
            <input type="number" name="capacity" min="1" value="<?= esc(old('capacity',$class['capacity']??'')) ?>" placeholder="Max students (blank = unlimited)">
            <p class="hint">Leave blank for unlimited</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Fees -->
    <div class="ds-card">
      <div class="ds-card-hd" data-tour="class-form-fees"><i class="ri-money-dollar-circle-line" style="color:#d97706;"></i><h6 class="card-hd-title">Fee Structure</h6></div>
      <div class="card-body">
        <div class="r3 mb">
          <div class="fee-card">
            <label>Class Fee ($) *</label>
            <input type="number" name="class_fee" step="0.01" min="0" value="<?= esc(old('class_fee',$class['class_fee']??'0')) ?>" required placeholder="0.00">
            <p class="hint" style="text-align:center;">Total fee for the whole class</p>
          </div>
          <div class="fee-card" style="border-color:#f1f5f9;">
            <label style="color:#475569;">Costume/CC Fee ($)</label>
            <input type="number" name="cc_fee" step="0.01" min="0" value="<?= esc(old('cc_fee',$class['cc_fee']??'0')) ?>" placeholder="0.00">
            <p class="hint" style="text-align:center;">Costume/costume fee</p>
          </div>
          <div class="fee-card" style="border-color:#fee2e2;">
            <label style="color:#ef4444;">Late Fee ($)</label>
            <input type="number" name="late_fee" step="0.01" min="0" value="<?= esc(old('late_fee',$class['late_fee']??'0')) ?>" placeholder="0.00">
            <p class="hint" style="text-align:center;">Charged if paid late</p>
          </div>
        </div>
        
      </div>
    </div>

    <!-- Live fee summary -->
    <div id="feeSummary" style="background:#fff;border-radius:16px;border:1px solid #e0f2fe;padding:16px 20px;margin-bottom:20px;display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
      <div style="font-size:14px;font-weight:700;color:#0369a1;text-transform:uppercase;letter-spacing:.6px;">Fee Summary</div>
      <div style="display:flex;gap:16px;flex-wrap:wrap;">
        <div style="text-align:center;"><div id="feeTotal" style="font-size:22px;font-weight:900;color:#111111;">$0</div><div style="font-size:12px;color:#000;font-weight:700;text-transform:uppercase;">Class Fee + Costume</div></div>
        <div style="text-align:center;"><div id="feeLate" style="font-size:22px;font-weight:900;color:#ef4444;">$0</div><div style="font-size:12px;color:#000;font-weight:700;text-transform:uppercase;">Late Fee</div></div>
      </div>
    </div>

    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
      <button type="submit" class="btn-save" data-tour="class-form-save"><i class="ri-save-line"></i><?= $isEdit ? 'Save Changes' : 'Create Class' ?></button>
      <?php if ($isEdit && empty($freshCopy)): /* V5.9.610 — hidden on the first edit of an untouched copy */ ?>
        <!-- V2.0.019: always emails every enrolled parent the latest class info, never on a plain Save. -->
        <button type="submit" name="notify_students" value="1" class="btn-notify" title="Save and always email the latest class info to all enrolled parents"><i class="ri-mail-send-line"></i>Save &amp; Send Notification</button>
      <?php endif; ?>
      <a href="<?= base_url('admin/classes') ?>" class="btn-cancel"><i class="ri-close-line"></i>Cancel</a>
    </div>
  </form>
</div>

<script>
function updateFees() {
  const cf  = parseFloat(document.querySelector('[name=class_fee]').value)  || 0;
  const cc  = parseFloat(document.querySelector('[name=cc_fee]').value)     || 0;
  const lf  = parseFloat(document.querySelector('[name=late_fee]').value)   || 0;
  const total = cf + cc;
  document.getElementById('feeTotal').textContent = '$' + total.toLocaleString('en-IN');
  document.getElementById('feeLate').textContent  = '$' + lf.toLocaleString('en-IN');
}
['class_fee','cc_fee','late_fee'].forEach(n => {
  document.querySelector('[name='+n+']').addEventListener('input', updateFees);
});
updateFees();

// Location → Semester: selecting a location shows only that location's semesters
// (plus unassigned ones). No location → all semesters.
function filterSems() {
  const loc  = document.getElementById('cls-loc').value;
  const sel  = document.getElementById('cls-sem');
  const hint = document.getElementById('cls-sem-hint');
  let shown = 0;
  [...sel.options].forEach(o => {
    if (!o.value || o.dataset.current) { o.hidden = false; o.disabled = false; return; }   // keep "— No semester —" and the class's own current term (V5.9.100)
    const ol = o.dataset.loc || '0';
    const ok = !loc || ol === '0' || ol === loc;          // all / unassigned / matching location
    o.hidden = !ok; o.disabled = !ok;
    if (ok) shown++;
    if (o.selected && !ok) sel.value = '';                // drop a now-invalid selection
  });
  hint.textContent = loc ? '· ' + shown + ' in this location' : '';
}
filterSems();
</script>
<?= $this->endSection() ?>
