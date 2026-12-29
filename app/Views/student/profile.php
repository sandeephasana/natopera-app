<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.sp{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:20px 22px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:18px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:9px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:22px;}
.r3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;}
.r4{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:14px;}
@media(max-width:700px){.r3,.r4{grid-template-columns:1fr 1fr;}}
.mb{margin-bottom:14px;}
.lbl{display:block;font-size:13.5px;font-weight:700;color:#374151;margin-bottom:6px;}
.form-control,.form-select{width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:11px;font-size:15.5px;font-family:inherit;color:#111111;background:#fafafa;outline:none;transition:border-color .2s;box-sizing:border-box;}
.form-control:focus,.form-select:focus{border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.08);background:#fff;}
textarea.form-control{resize:vertical;min-height:72px;}

/* Stat pills */
.stat-row{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:18px;}
@media(max-width:700px){.stat-row{grid-template-columns:1fr 1fr;}}

/* ═══════════════════════════════════════════════════════════════════════════
   V3.9.000 — MOBILE RESPONSIVE PASS (Student Profile page only).
   Scoped under .stu-profile — a hook added to this page's wrapper because .sp
   alone is shared with admin/school_settings.php. Nothing here applies above
   640px, so the desktop two-column layout and table are untouched.
   Presentation only: no fields, values, validation or logic change.
   ═══════════════════════════════════════════════════════════════════════════ */
@media (max-width: 640px) {
  .stu-profile { padding: 12px 12px 40px; overflow-x: hidden; }
  .stu-profile * { min-width: 0; }
  .stu-profile img { max-width: 100%; }

  /* ── THE overflow cause: an INLINE `grid-template-columns:280px 1fr` that
        never collapsed, so Personal Information and Parent/Guardian were laid
        out off the right edge. !important is required to beat the inline style. */
  .stu-profile .profile-grid { grid-template-columns: 1fr !important; gap: 12px !important; }

  /* Heading + account badge share a line without colliding. */
  .stu-profile > div:first-child { flex-wrap: wrap; gap: 8px !important; margin-bottom: 12px !important; }
  .stu-profile h2 { font-size: 20px !important; }
  .stu-profile .account-badge-active,
  .stu-profile .account-badge-inactive { white-space: nowrap; }

  /* Summary cards: 2-up. */
  .stu-profile .stat-row { grid-template-columns: 1fr 1fr; gap: 9px; margin-bottom: 12px; }
  .stu-profile .stat { padding: 12px 10px; }

  /* Forms: one column, inputs never wider than the card (req. 4 + 6). */
  .stu-profile .r2, .stu-profile .r3, .stu-profile .r4 { grid-template-columns: 1fr; gap: 11px; }
  .stu-profile .form-control, .stu-profile .form-select, .stu-profile textarea,
  .stu-profile input, .stu-profile select { width: 100%; max-width: 100%; box-sizing: border-box; }
  .stu-profile .ds-card { margin-bottom: 12px; }
  .stu-profile .ds-card-hd { padding: 12px 14px; }
  .stu-profile .card-body, .stu-profile .ds-card > div:not(.ds-card-hd) { padding-left: 14px; padding-right: 14px; }

  /* ── Save: floating action bar ──
     The form is long, so an inline button meant scrolling back up to save.
     On mobile the button's own wrapper becomes a fixed bottom bar, always
     within thumb reach. It stays inside <form> in the DOM, so submission,
     validation and the route are untouched — only its position changes. */
  .stu-profile .save-bar {
    position: fixed; left: 0; right: 0; bottom: 0; z-index: 60;
    display: block !important; padding: 10px 12px calc(10px + env(safe-area-inset-bottom, 0px));
    background: rgba(255,255,255,.94); backdrop-filter: blur(8px);
    border-top: 1px solid #e5e7eb; box-shadow: 0 -4px 18px rgba(17, 24, 39,.10);
  }
  .stu-profile button[type="submit"] { width: 100%; justify-content: center; padding: 13px 20px !important; }
  /* Room so the last card is never hidden behind the bar. */
  .stu-profile { padding-bottom: calc(84px + env(safe-area-inset-bottom, 0px)) !important; }

  /* ══ ENROLLMENT HISTORY → STACKED CARDS ══
     The 7-column table was wider than any phone. Each row becomes a card and
     each cell a labelled field; labels come from CSS ::before so no markup or
     data is duplicated. Long class names wrap normally instead of one word
     per line. Desktop keeps the table (this is inside the media query). */
  .stu-profile .eh-table { display: block; width: 100%; }
  .stu-profile .eh-table thead { display: none; }
  .stu-profile .eh-table tbody { display: block; }
  .stu-profile .eh-table tr {
    display: grid; grid-template-columns: 1fr 1fr; gap: 9px 10px;
    border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px 13px; margin: 10px 12px;
    background: #fff;
  }
  .stu-profile .eh-table td {
    display: block; border: none !important; padding: 0 !important;
    font-size: 14.5px; overflow-wrap: anywhere; line-height: 1.35;
  }
  .stu-profile .eh-table td::before {
    display: block; font-size: 11.5px; font-weight: 800; letter-spacing: .5px;
    text-transform: uppercase; color: #a2a8b8; margin-bottom: 2px;
  }
  .stu-profile .eh-table td:nth-child(1) { grid-column: 1 / -1; font-size: 15.5px; }
  .stu-profile .eh-table td:nth-child(1)::before { content: 'Class'; }
  .stu-profile .eh-table td:nth-child(2)::before { content: 'Teacher'; }
  .stu-profile .eh-table td:nth-child(3) { grid-column: 1 / -1; }
  .stu-profile .eh-table td:nth-child(3)::before { content: 'Semester'; }
  .stu-profile .eh-table td:nth-child(4)::before { content: 'Schedule'; }
  .stu-profile .eh-table td:nth-child(5)::before { content: 'Fee'; }
  .stu-profile .eh-table td:nth-child(6)::before { content: 'Enrolled'; }
  .stu-profile .eh-table td:nth-child(7) { grid-column: 1 / -1; }
  .stu-profile .eh-table td:nth-child(7)::before { content: 'Status'; }
  /* the table sat in an overflow-x wrapper — no longer needed once it's cards */
  .stu-profile .eh-table-wrap, .stu-profile .ds-card > div[style*="overflow-x"] { overflow-x: visible !important; }

  /* Footer copyright wraps rather than pushing the page wide. */
  .stu-profile + footer, .stu-profile ~ footer { overflow-wrap: anywhere; }
}

@media (max-width: 360px) {
  .stu-profile .stat-row { gap: 8px; }
  .stu-profile .eh-table tr { grid-template-columns: 1fr; }
  .stu-profile h2 { font-size: 19px !important; }
}
.stat{background:#fff;border-radius:14px;border:1px solid #e5e7eb;padding:14px 16px;text-align:center;}
.stat-val{font-size:24px;font-weight:900;color:#111111;line-height:1;}
.stat-lbl{font-size:12px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.7px;margin-top:4px;}

/* Enrollment history table */
.eh-table{width:100%;border-collapse:collapse;}
.eh-table th{font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:10px 14px;border-bottom:1px solid #f1f2f4;text-align:left;}
.eh-table td{padding:13px 14px;border-bottom:1px solid #f5f6f8;font-size:15px;color:#374151;vertical-align:middle;}
.eh-table tr:last-child td{border-bottom:none;}
.eh-table tr:hover td{background:#f6f9fc;}

/* Status badge */
.account-badge-active{background:#d1fae5;color:#065f46;border-radius:8px;padding:3px 12px;font-size:13px;font-weight:800;}
.account-badge-inactive{background:#fee2e2;color:#b91c1c;border-radius:8px;padding:3px 12px;font-size:13px;font-weight:800;}
</style>

<div class="sp stu-profile">

  <!-- Header -->
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0 0 3px;">My Profile</h2>
      <div style="font-size:14px;color:#000;">
        <a href="<?= base_url('student/dashboard') ?>" style="color:#0369a1;font-weight:600;text-decoration:none;">Dashboard</a> / Profile
      </div>
    </div>
    <span class="account-badge-<?= $student['status'] === 'active' ? 'active' : 'inactive' ?>">
      <i class="ri-shield-check-line"></i> Account <?= ucfirst($student['status']) ?>
    </span>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>
  <?php if(session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:15px;color:#991b1b;display:flex;align-items:center;gap:8px;">
      <i class="ri-error-warning-line"></i><?= esc(session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="stat-row">
    <div class="stat">
      <div class="stat-val" style="color:#0369a1;"><?= $stats['active_classes'] ?></div>
      <div class="stat-lbl">Active Classes</div>
    </div>
    <div class="stat">
      <div class="stat-val" style="color:#0284c7;"><?= $stats['total_classes'] ?></div>
      <div class="stat-lbl">Total Enrolled</div>
    </div>
    <div class="stat">
      <div class="stat-val" style="color:#059669;"><?= $stats['present_month'] ?></div>
      <div class="stat-lbl">Present This Month</div>
    </div>
    <div class="stat">
      <div class="stat-val" style="color:<?= $stats['fees_due'] > 0 ? '#b91c1c' : '#059669' ?>;">
        $<?= number_format($stats['fees_due'], 0) ?>
      </div>
      <div class="stat-lbl">Fees Due</div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:280px 1fr;gap:18px;" class="profile-grid">

    <!-- Left: Avatar + quick info -->
    <div>
      <div class="ds-card">
        <div class="card-body" style="text-align:center;padding-top:28px;">
          <?php $av = $student['avatar'] ?? $student['profile_pic'] ?? ''; ?>
          <div style="position:relative;display:inline-block;margin-bottom:14px;">
            <img id="avatarPreview"
                 src="<?= base_url(!empty($av) && file_exists(FCPATH.$av) ? $av : 'assets/images/users/avatar-1.jpg') ?>?v=<?= time() ?>"
                 width="96" height="96"
                 style="border-radius:50%;object-fit:cover;border:4px solid #e0f2fe;" alt="Avatar">
            <label for="avatarInput" style="position:absolute;bottom:2px;right:2px;width:28px;height:28px;border-radius:50%;background:var(--accent-grad);display:flex;align-items:center;justify-content:center;cursor:pointer;border:2px solid #fff;">
              <i class="ri-camera-line" style="color:#fff;font-size:15px;"></i>
            </label>
          </div>
          <h5 style="font-weight:800;color:#111111;margin:0 0 2px;"><?= esc($student['first_name'].' '.$student['last_name']) ?></h5>
          <p style="font-size:14px;color:#000;margin:0 0 8px;">Student</p>
          <?php if(!empty($student['uid'])): ?>
            <span style="background:#e0f2fe;color:#0369a1;border-radius:8px;padding:2px 10px;font-size:13px;font-weight:700;">
              ID: <?= esc($student['uid']) ?>
            </span>
          <?php endif; ?>
        </div>
        <div style="border-top:1px solid #f1f2f4;padding:14px 20px;">
          <?php $rows = [
            ['ri-mail-line','#0ea5e9', $student['parent_email'] ?? ''],
            ['ri-phone-line','#059669', $student['phone'] ?? '—'],
            ['ri-building-line','#d97706', $student['school_name'] ?? '—'],
            ['ri-calendar-line','#0284c7', !empty($student['dob']) ? date('d M Y', strtotime($student['dob'])) : '—'],
            ['ri-cake-2-line','#475569', 'Age ' . age_label($student['dob'] ?? null)],
            ['ri-graduation-cap-line','#0ea5e9', grade_is_special($student['grade_level'] ?? null) ? grade_label($student['grade_level']) : 'Grade ' . grade_label($student['grade_level'] ?? null)],
            ['ri-drop-line','#ef4444', $student['blood_group'] ?? '—'],
          ]; ?>
          <?php foreach($rows as [$icon,$color,$val]): ?>
          <div style="display:flex;align-items:center;gap:9px;font-size:14px;color:#374151;margin-bottom:9px;">
            <i class="<?= $icon ?>" style="color:<?= $color ?>;width:16px;flex-shrink:0;"></i>
            <span style="word-break:break-word;"><?= esc($val) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Member since -->
      <div style="background:#fff;border-radius:14px;border:1px solid #e5e7eb;padding:14px 18px;text-align:center;font-size:14px;color:#000;">
        <i class="ri-calendar-heart-line" style="color:#0369a1;"></i>
        Member since <?= date('M Y', strtotime($student['created_at'])) ?>
      </div>
    </div>

    <!-- Right: Edit form -->
    <div>
      <form action="<?= base_url('student/profile/update') ?>" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="avatar_base64" id="avatarBase64">
        <input type="file" id="avatarInput" accept="image/*" style="display:none;" name="avatar">

        <!-- Personal -->
        <div class="ds-card">
          <div class="ds-card-hd">
            <i class="ri-user-line" style="color:#0369a1;"></i>
            <h6 class="card-hd-title">Personal Information</h6>
          </div>
          <div class="card-body">
            <div class="r3 mb">
              <div>
                <label class="lbl">Student Login ID</label>
                <input type="text" class="form-control" name="student_login_id" value="<?= esc($student['student_login_id'] ?? '') ?>"
                       pattern="[A-Za-z0-9_-]{4,30}" minlength="4" maxlength="30"
                       title="4–30 characters: letters, numbers, _ or -">
                <small style="color:#94a3b8;font-size:13px;">This is what you sign in with. 4–30 letters, numbers, _ or -.</small>
              </div>
              <div><label class="lbl">First Name</label><input type="text" class="form-control" name="first_name" value="<?= esc($student['first_name']) ?>" required></div>
              <div><label class="lbl">Last Name</label><input type="text" class="form-control" name="last_name" value="<?= esc($student['last_name'] ?? '') ?>"></div>
            </div>
            <div class="r3 mb">
              <div><label class="lbl">Phone</label><?= phone_field(['name'=>'phone','value'=>$student['phone']??'','cc'=>$student['phone_country_code']??'']) ?></div>
            </div>
            <div class="r4 mb">
              <div><label class="lbl">Date of Birth <span style="color:#dc2626;">*</span></label><input type="date" class="form-control" name="dob" required max="<?= date('Y-m-d') ?>" value="<?= esc(old('dob', $student['dob'] ?? '')) ?>"></div>
              <div>
                <label class="lbl">Grade / Class <span style="color:#dc2626;">*</span></label>
                <?php $curGrade = (string) old('grade_level', $student['grade_level'] ?? ''); ?>
                <select class="form-select" name="grade_level" required>
                  <option value="">— Select —</option>
                  <?php for($g = 1; $g <= 16; $g++): ?>
                    <option value="<?= $g ?>" <?= $curGrade !== '' && (int) $curGrade === $g ? 'selected' : '' ?>><?= $g ?></option>
                  <?php endfor; ?>
                  <?php /* V2.8.000 — non-numeric choices (stored as reserved codes; see grade_special_options()). */ ?>
                  <?php foreach (grade_special_options() as $gv => $gName): ?>
                    <option value="<?= $gv ?>" <?= $curGrade !== '' && (int) $curGrade === $gv ? 'selected' : '' ?>><?= esc($gName) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="lbl">Gender</label>
                <select class="form-select" name="gender">
                  <option value="">— Select —</option>
                  <?php foreach(['male'=>'Male','female'=>'Female','other'=>'Other'] as $v=>$l): ?>
                    <option value="<?= $v ?>" <?= ($student['gender']??'')===$v?'selected':'' ?>><?= $l ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="lbl">Blood Group</label>
                <select class="form-select" name="blood_group">
                  <option value="">— Select —</option>
                  <?php foreach(['A+','A-','B+','B-','O+','O-','AB+','AB-'] as $bg): ?>
                    <option value="<?= $bg ?>" <?= ($student['blood_group']??'')===$bg?'selected':'' ?>><?= $bg ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div><label class="lbl">City</label><input type="text" class="form-control" name="city" value="<?= esc($student['city'] ?? '') ?>"></div>
            </div>
            <div class="mb">
              <label class="lbl">Address</label>
              <textarea class="form-control" name="address" rows="2"><?= esc($student['address'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- Parent / Guardian -->
        <div class="ds-card">
          <div class="ds-card-hd">
            <i class="ri-parent-line" style="color:#d97706;"></i>
            <h6 class="card-hd-title">Parent / Guardian</h6>
          </div>
          <div class="card-body">
            <div class="r3 mb">
              <div><label class="lbl">Parent Name</label><input type="text" class="form-control" name="parent_name" value="<?= esc($student['parent_name'] ?? '') ?>"></div>
              <div><label class="lbl">Parent Email</label><input type="email" class="form-control" name="parent_email" value="<?= esc($student['parent_email'] ?? '') ?>"></div>
              <div><label class="lbl">Parent Phone</label><?= phone_field(['name'=>'parent_phone','value'=>$student['parent_phone']??'','cc'=>$student['parent_phone_country_code']??'']) ?></div>
            </div>
            <div class="mb">
              <label class="lbl">Emergency Contact</label>
              <input type="text" class="form-control" name="emergency_contact" value="<?= esc($student['emergency_contact'] ?? '') ?>">
            </div>
          </div>
        </div>

        <div class="save-bar" style="display:flex;justify-content:flex-end;">
          <button type="submit" style="display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:12px;padding:11px 26px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(17,17,17,.3);">
            <i class="ri-save-line"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Enrollment History -->
  <div class="ds-card" style="margin-top:20px;">
    <div class="ds-card-hd">
      <i class="ri-history-line" style="color:#0369a1;"></i>
      <h6 class="card-hd-title">Enrollment History</h6>
      <span style="margin-left:auto;font-size:14px;color:#000;"><?= count($history) ?> record<?= count($history)!=1?'s':'' ?></span>
    </div>
    <?php if(empty($history)): ?>
      <div style="padding:40px;text-align:center;color:#000;font-size:15px;">No enrollment records yet.</div>
    <?php else: ?>
    <div style="overflow-x:auto;">
      <table class="eh-table">
        <thead>
          <tr>
            <th>Class</th>
            <th>Teacher</th>
            <th>Semester</th>
            <th>Schedule</th>
            <th>Fee</th>
            <th>Enrolled</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($history as $e): ?>
          <tr>
            <td style="font-weight:700;color:#111111;"><?= esc($e['class_name'] ?? '—') ?></td>
            <td style="font-size:14px;color:#000;"><?= esc($e['teacher_name'] ?? '—') ?></td>
            <td style="font-size:14px;color:#000;"><?= esc($e['semester_name'] ?? '—') ?></td>
            <td>
              <?php if(!empty($e['schedule_day'])): ?>
                <?php foreach(explode(',',$e['schedule_day']) as $d): ?>
                  <span style="background:#e0f2fe;color:#0369a1;border-radius:5px;padding:1px 6px;font-size:12px;font-weight:700;"><?= ucfirst(trim($d)) ?></span>
                <?php endforeach; ?>
                <?php if(!empty($e['start_time'])): ?>
                  <div style="font-size:13px;color:#000;margin-top:2px;"><?= date('g:i A', strtotime($e['start_time'])) ?></div>
                <?php endif; ?>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td style="font-weight:700;color:#111111;">$<?= number_format($e['class_fee'] ?? 0, 0) ?></td>
            <td style="font-size:14px;color:#000;"><?= date('d M Y', strtotime($e['enrolled_at'])) ?></td>
            <td><span class="ds-badge-es ds-badge-<?= $e['enrollment_status'] ?>"><?= ucfirst($e['enrollment_status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

</div>

<script>
document.getElementById('avatarInput').addEventListener('change', function(e) {
  const file = e.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = ev => {
    document.getElementById('avatarPreview').src = ev.target.result;
    document.getElementById('avatarBase64').value = ev.target.result;
  };
  reader.readAsDataURL(file);
});
</script>

<?= $this->endSection() ?>
