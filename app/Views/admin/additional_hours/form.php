<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pf{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;gap:12px;margin-bottom:24px;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:3px 0 0;}
.back-btn{display:inline-flex;align-items:center;gap:5px;padding:8px 14px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:14px;font-weight:700;color:#374151;text-decoration:none;flex-shrink:0;}
.back-btn:hover{border-color:#0284c7;color:#0284c7;}

/* Cards */
/* Card chrome comes from the design system (.ds-card). Only the
   properties ds-card does not provide are scoped here. */
.form-card{max-width:700px;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;}
.card-icon{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
.card-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:22px;}

/* Form layout */
.r2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
@media(max-width:680px){.r2{grid-template-columns:1fr;}}
.mb{margin-bottom:16px;}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:7px;}
input,select,textarea{
    width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;
    font-size:16px;font-family:inherit;color:#111111;background:#fafafa;
    outline:none;transition:border-color .2s;box-sizing:border-box;
}
input:focus,select:focus,textarea:focus{border-color:#0284c7;box-shadow:0 0 0 3px rgba(2,132,199,.08);background:#fff;}
textarea{resize:vertical;min-height:90px;}
.req{color:#ef4444;}
.hint{font-size:13px;color:#000;margin-top:4px;}
.field-error{font-size:13px;color:#dc2626;margin-top:4px;display:flex;align-items:center;gap:3px;}
.field-error::before{content:"⚠";font-size:12px;}
input.is-error,select.is-error,textarea.is-error{border-color:#dc2626;background:#fff8f8;}

/* Duration badge */
.dur-badge{display:inline-flex;align-items:center;gap:6px;background:#e0f2fe;border-radius:10px;padding:8px 14px;font-size:15px;font-weight:700;color:#0369a1;margin-top:8px;}

/* Actions */
.form-actions{display:flex;gap:12px;align-items:center;margin-top:24px;flex-wrap:wrap;}
.btn-save{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(2,132,199,.3);transition:transform .2s;}
.btn-save:hover{transform:translateY(-2px);}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;color:#000;font-size:16px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:14px;border:1.5px solid #e5e7eb;background:#fff;}

/* Flash errors banner */
.err-banner{background:#fef2f2;border:1px solid #fca5a5;border-radius:14px;padding:14px 18px;margin-bottom:20px;max-width:700px;}
.err-banner-title{font-size:15px;font-weight:800;color:#b91c1c;margin:0 0 6px;}
.err-banner ul{margin:0;padding-left:18px;}
.err-banner li{font-size:14px;color:#dc2626;margin-bottom:3px;}

/* Status badge (edit mode) */
.status-pill{display:inline-flex;align-items:center;gap:5px;border-radius:20px;padding:4px 12px;font-size:13px;font-weight:800;}
.sp-pending{background:#fef3c7;color:#92400e;}
.sp-approved{background:#d1fae5;color:#065f46;}
.sp-rejected{background:#fee2e2;color:#991b1b;}

/* Available-slot picker */
.slot-box{margin-top:14px;border-top:1px solid #f1f2f4;padding-top:14px;}
.slot-hd{font-size:13px;font-weight:800;color:#374151;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;}
.slot-wrap{display:flex;flex-wrap:wrap;gap:8px;}
.slot-chip{border-radius:10px;padding:8px 12px;font-size:14px;font-weight:700;border:1.5px solid #bbf7d0;background:#f0fdf4;color:#166534;cursor:pointer;}
.slot-chip:hover{background:#dcfce7;}
.slot-chip.picked{background:#059669;color:#fff;border-color:#059669;}
.slot-chip.occupied{background:#fef2f2;border-color:#fecaca;color:#991b1b;cursor:not-allowed;}
.slot-chip.occupied small{display:block;font-weight:600;color:#b91c1c;}
.slot-empty{font-size:14px;color:#000;}
.slot-loading{font-size:14px;color:#000;}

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
  .pg-hd {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px !important;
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

    <?php $isEdit = !empty($request); ?>

    <!-- Header -->
    <div class="pg-hd">
        <a href="<?= base_url('admin/additional-hours') ?>" data-back class="back-btn">
            <i class="ri-arrow-left-line"></i> Back
        </a>
        <div>
            <h1 class="pg-title"><?= esc($title) ?><?= help_button('admin.additional_hours.form') ?></h1>
            <p class="pg-sub">Step 25 — Request extra studio time beyond the regular weekly schedule</p>
        </div>
        <?php if ($isEdit): ?>
            <span class="status-pill sp-<?= $request['status'] ?>">
                <?= ucfirst($request['status']) ?>
            </span>
        <?php endif; ?>
    </div>

    <!-- Validation error banner -->
    <?php if (!empty($errors)): ?>
    <div class="err-banner">
        <p class="err-banner-title"><i class="ri-error-warning-line"></i> Please fix the following:</p>
        <ul>
            <?php foreach ($errors as $msg): ?>
                <li><?= esc($msg) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="post"
          action="<?= base_url($isEdit ? 'admin/additional-hours/update/'.$request['id'] : 'admin/additional-hours/store') ?>">
        <?= csrf_field() ?>

        <!-- ── Affiliate & School ── -->
        <div class="ds-card form-card">
            <div class="ds-card-hd">
                <div class="card-icon" style="background:#e0f2fe;"><i class="ri-home-office-line" style="color:#0284c7;"></i></div>
                <h3 class="card-title">Affiliate & School</h3>
            </div>
            <div class="card-body">
                <div class="r2">
                    <!-- Affiliate -->
                    <div class="mb">
                        <label>Rental Affiliate <span class="req">*</span></label>
                        <?php
                            $selAffiliate = old('affiliate_id', $isEdit ? $request['affiliate_id'] : ($affiliateId ?? ''));
                            $isAffAdmin   = ($role === 'affiliate_admin');
                        ?>
                        <select name="affiliate_id" id="sel_affiliate"
                                <?= $isAffAdmin ? 'disabled' : '' ?>
                                class="<?= isset($errors['affiliate_id']) ? 'is-error' : '' ?>">
                            <option value="">— Select Affiliate —</option>
                            <?php foreach ($affiliates as $a): ?>
                                <option value="<?= $a['id'] ?>"
                                    <?= (int)$selAffiliate === (int)$a['id'] ? 'selected' : '' ?>>
                                    <?= esc($a['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($isAffAdmin): ?>
                            <input type="hidden" name="affiliate_id" value="<?= (int)$affiliateId ?>">
                        <?php endif; ?>
                        <?php if (!empty($errors['affiliate_id'])): ?>
                            <div class="field-error"><?= esc($errors['affiliate_id']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- School -->
                    <div class="mb">
                        <label>School <span class="req">*</span></label>
                        <?php
                            $selSchool  = old('school_id', $isEdit ? $request['school_id'] : ($schoolId ?? ''));
                            $isSchAdmin = in_array($role, ['school_admin', 'staff']) || ($isAffAdmin && $schoolId);
                        ?>
                        <select name="school_id" id="sel_school"
                                <?= $isSchAdmin ? 'disabled' : '' ?>
                                class="<?= isset($errors['school_id']) ? 'is-error' : '' ?>">
                            <option value="">— Select School —</option>
                            <?php foreach ($schools as $s): ?>
                                <option value="<?= $s['id'] ?>"
                                    <?= (int)$selSchool === (int)$s['id'] ? 'selected' : '' ?>>
                                    <?= esc($s['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($isSchAdmin): ?>
                            <input type="hidden" name="school_id" value="<?= (int)$selSchool ?>">
                        <?php endif; ?>
                        <?php if (!empty($errors['school_id'])): ?>
                            <div class="field-error"><?= esc($errors['school_id']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Location -->
                <div class="mb">
                    <label>Studio / Location</label>
                    <?php $selLoc = old('location_id', $isEdit ? ($request['location_id'] ?? '') : ''); ?>
                    <select name="location_id" id="sel_location">
                        <option value="">— No specific studio —</option>
                        <?php foreach ($locations as $l): ?>
                            <option value="<?= $l['id'] ?>" <?= (int)$selLoc === (int)$l['id'] ? 'selected' : '' ?>>
                                <?= esc($l['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="hint">Optional. Leave blank if any available studio is fine.</div>
                </div>
            </div>
        </div>

        <!-- ── Date & Time ── -->
        <div class="ds-card form-card">
            <div class="ds-card-hd">
                <div class="card-icon" style="background:#e0f2fe;"><i class="ri-time-line" style="color:#0284c7;"></i></div>
                <h3 class="card-title">Date & Time</h3>
            </div>
            <div class="card-body">
                <!-- Date -->
                <div class="mb">
                    <label>Request Date <span class="req">*</span></label>
                    <?php
                        $dateVal = old('request_date', $isEdit ? $request['request_date'] : '');
                        // Only restrict future dates on create; editing may reference past dates
                        $minDate = $isEdit ? '' : 'min="'.date('Y-m-d').'"';
                    ?>
                    <input type="date" name="request_date" id="inp_date"
                           value="<?= esc($dateVal) ?>"
                           <?= $minDate ?>
                           class="<?= isset($errors['request_date']) ? 'is-error' : '' ?>"
                           required>
                    <?php if (!empty($errors['request_date'])): ?>
                        <div class="field-error"><?= esc($errors['request_date']) ?></div>
                    <?php endif; ?>
                    <div class="hint" id="day_name_hint" style="display:none;font-weight:600;color:#374151;"></div>
                </div>

                <?php if (!$isEdit): ?>
                <!-- Available Time Slots — loaded live from the school's real schedule -->
                <div class="slot-box">
                    <div class="slot-hd"><i class="ri-calendar-check-line"></i> Available Time Slots</div>
                    <div id="slot_area"><div class="slot-empty">Pick a date (and studio, if you want one specific) to see real availability.</div></div>
                </div>
                <?php endif; ?>

                <!-- Start / End -->
                <div class="r2">
                    <div class="mb">
                        <label>Start Time <span class="req">*</span></label>
                        <input type="time" name="start_time" id="inp_start"
                               value="<?= esc(old('start_time', $isEdit ? $request['start_time'] : '')) ?>"
                               class="<?= isset($errors['start_time']) ? 'is-error' : '' ?>"
                               required>
                        <?php if (!empty($errors['start_time'])): ?>
                            <div class="field-error"><?= esc($errors['start_time']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb">
                        <label>End Time <span class="req">*</span></label>
                        <input type="time" name="end_time" id="inp_end"
                               value="<?= esc(old('end_time', $isEdit ? $request['end_time'] : '')) ?>"
                               class="<?= isset($errors['end_time']) ? 'is-error' : '' ?>"
                               required>
                        <?php if (!empty($errors['end_time'])): ?>
                            <div class="field-error"><?= esc($errors['end_time']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Live duration preview -->
                <div id="dur_preview" style="display:none;" class="dur-badge">
                    <i class="ri-time-line"></i>
                    <span id="dur_text"></span>
                </div>
            </div>
        </div>

        <!-- ── Reason ── -->
        <div class="ds-card form-card">
            <div class="ds-card-hd">
                <div class="card-icon" style="background:#e0f2fe;"><i class="ri-file-text-line" style="color:#0284c7;"></i></div>
                <h3 class="card-title">Reason</h3>
            </div>
            <div class="card-body">
                <div class="mb">
                    <label>Why is extra studio time needed? <span class="req">*</span></label>
                    <textarea name="reason" required
                              class="<?= isset($errors['reason']) ? 'is-error' : '' ?>"
                              placeholder="e.g. Annual recital rehearsal, guest choreographer workshop…"><?= esc(old('reason', $isEdit ? $request['reason'] : '')) ?></textarea>
                    <?php if (!empty($errors['reason'])): ?>
                        <div class="field-error"><?= esc($errors['reason']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ── Submit ── -->
        <div class="form-actions">
            <button type="submit" class="btn-save">
                <i class="ri-send-plane-line"></i>
                <?= $isEdit ? 'Update Request' : 'Submit Request' ?>
            </button>
            <a href="<?= base_url('admin/additional-hours') ?>" class="btn-cancel">
                <i class="ri-close-line"></i> Cancel
            </a>
            <?php if ($isEdit): ?>
                <span style="font-size:13px;color:#000;">Last updated: <?= $request['updated_at'] ? date('d M Y, g:i A', strtotime($request['updated_at'])) : '—' ?></span>
            <?php endif; ?>
        </div>
    </form>
</div>

<script>
const DAYS = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

// ── Duration preview ──────────────────────────────────────────────────────
function updateDuration() {
    const s = document.getElementById('inp_start').value;
    const e = document.getElementById('inp_end').value;
    const preview = document.getElementById('dur_preview');
    const text    = document.getElementById('dur_text');
    if (s && e && e > s) {
        const [sh, sm] = s.split(':').map(Number);
        const [eh, em] = e.split(':').map(Number);
        const total = (eh * 60 + em) - (sh * 60 + sm);
        const h = Math.floor(total / 60), m = total % 60;
        text.textContent = (h > 0 ? h + 'h ' : '') + (m > 0 ? m + 'm' : '') + ' requested';
        preview.style.display = 'inline-flex';
    } else {
        preview.style.display = 'none';
    }
}
document.getElementById('inp_start').addEventListener('change', updateDuration);
document.getElementById('inp_end').addEventListener('change', updateDuration);
updateDuration();

// ── Day-of-week hint ──────────────────────────────────────────────────────
function updateDayHint() {
    const dateVal = document.getElementById('inp_date').value;
    const hint    = document.getElementById('day_name_hint');
    if (dateVal) {
        // Append T00:00:00 to avoid timezone offset shifting the date
        const d = new Date(dateVal + 'T00:00:00');
        hint.textContent = '↳ ' + DAYS[d.getDay()];
        hint.style.display = 'block';
    } else {
        hint.style.display = 'none';
    }
}
document.getElementById('inp_date').addEventListener('change', updateDayHint);
updateDayHint();

// ── AJAX: load locations when school changes ──────────────────────────────
const schoolSel = document.getElementById('sel_school');
if (schoolSel && !schoolSel.disabled) {
    schoolSel.addEventListener('change', function () {
        const sid = this.value;
        const loc = document.getElementById('sel_location');
        loc.innerHTML = '<option value="">— No specific studio —</option>';
        if (!sid) return;
        fetch('<?= base_url('admin/rental-schedules/locations/') ?>' + sid)
            .then(r => r.json())
            .then(data => {
                data.forEach(l => {
                    const o = document.createElement('option');
                    o.value       = l.id;
                    o.textContent = l.name;
                    loc.appendChild(o);
                });
                loadSlots();
            });
    });
}

// ── Available-slot picker (create mode only) ───────────────────────────────
const slotArea = document.getElementById('slot_area');
if (slotArea) {
    function fmt12(hhmm) {
        const [h, m] = hhmm.split(':').map(Number);
        const h12 = (h % 12) || 12;
        return h12 + ':' + String(m).padStart(2, '0') + ' ' + (h >= 12 ? 'PM' : 'AM');
    }
    function loadSlots() {
        const date = document.getElementById('inp_date').value;
        if (!date) {
            slotArea.innerHTML = '<div class="slot-empty">Pick a date (and studio, if you want one specific) to see real availability.</div>';
            return;
        }
        const locSel = document.getElementById('sel_location');
        const locId  = locSel ? locSel.value : '';
        const params = new URLSearchParams({ date: date });
        if (locId) params.set('location_id', locId);
        const schoolSelEl = document.getElementById('sel_school');
        if (schoolSelEl && schoolSelEl.value) params.set('school_id', schoolSelEl.value);
        slotArea.innerHTML = '<div class="slot-loading"><i class="ri-loader-4-line"></i> Checking availability…</div>';
        fetch('<?= base_url('admin/additional-hours/slots') ?>?' + params.toString())
            .then(r => r.json())
            .then(data => {
                if (!data.ok) { slotArea.innerHTML = '<div class="slot-empty">' + (data.msg || 'Could not load availability.') + '</div>'; return; }
                let html = '<div class="slot-wrap">';
                data.available.forEach(s => {
                    html += '<div class="slot-chip" data-start="' + s.start + '" data-end="' + s.end + '" onclick="pickSlot(this)">'
                          + fmt12(s.start) + ' – ' + fmt12(s.end) + '</div>';
                });
                data.occupied.forEach(s => {
                    html += '<div class="slot-chip occupied">' + fmt12(s.start) + ' – ' + fmt12(s.end) + '<small>' + (s.label || 'Occupied') + '</small></div>';
                });
                html += '</div>';
                if (!data.available.length) html = '<div class="slot-empty">No free time on this date' + (locId ? ' for this studio' : '') + '.</div>' + html;
                slotArea.innerHTML = html;
            })
            .catch(() => { slotArea.innerHTML = '<div class="slot-empty">Could not load availability.</div>'; });
    }
    window.pickSlot = function (el) {
        document.querySelectorAll('.slot-chip').forEach(c => c.classList.remove('picked'));
        el.classList.add('picked');
        document.getElementById('inp_start').value = el.dataset.start;
        document.getElementById('inp_end').value   = el.dataset.end;
        updateDuration();
    };
    document.getElementById('inp_date').addEventListener('change', loadSlots);
    const locSelEl = document.getElementById('sel_location');
    if (locSelEl) locSelEl.addEventListener('change', loadSlots);
    loadSlots();
}
</script>
<?= $this->endSection() ?>
