<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<style>
.cls-wrap { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; padding: 20px 22px 60px; }
.cls-grid  { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:16px; }
.cls-card  {
  background:#fff; border-radius:20px; border:1px solid #e5e7eb;
  box-shadow:0 2px 14px rgba(17, 24, 39,.05); padding:22px;
  transition:transform .2s, box-shadow .2s;
}
.cls-card { cursor:pointer; position:relative; }
.cls-card:hover { transform:translateY(-3px); box-shadow:0 10px 28px rgba(17, 24, 39,.12); }
.cls-360 { display:flex; align-items:center; justify-content:center; gap:7px; margin-top:14px; background:var(--accent-grad); color:#fff; border-radius:11px; padding:10px; font-size:14.5px; font-weight:800; text-decoration:none; }
.cls-card:hover .cls-360 { box-shadow:0 4px 14px rgba(17,17,17,.3); }
.cls-avatar {
  width:48px; height:48px; border-radius:14px; object-fit:cover;
  background:linear-gradient(135deg,#e0f2fe,#7dd3fc);
  display:flex; align-items:center; justify-content:center;
  font-size:22px; color:#0369a1; font-weight:800;
  flex-shrink:0;
}
.day-pill {
  display:inline-flex; align-items:center; border-radius:8px;
  padding:3px 9px; font-size:13px; font-weight:700;
  background:#e0f2fe; color:#0369a1; margin:2px;
}
</style>

<div class="cls-wrap">

  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0 0 2px;">My Classes</h2>
      <div style="font-size:14px;color:#000;"><a href="<?= base_url('student/dashboard') ?>" style="color:#0369a1;font-weight:600;text-decoration:none;">Dashboard</a> / Classes</div>
    </div>
    <div style="background:#e0f2fe;color:#0369a1;border-radius:12px;padding:8px 16px;font-size:15px;font-weight:700;">
      <?= count($classes) ?> Active Enrollment<?= count($classes) != 1 ? 's' : '' ?>
    </div>
  </div>

  <?php if (empty($classes)): ?>
    <div style="background:#fff;border-radius:20px;border:1px solid #e5e7eb;padding:50px;text-align:center;color:#000;">
      <i class="ri-inbox-line" style="font-size:42px;display:block;margin-bottom:12px;"></i>
      <p style="font-size:16px;font-weight:600;margin:0;">You are not enrolled in any classes yet.</p>
    </div>
  <?php else: ?>
  <div class="cls-grid">
    <?php foreach ($classes as $c): ?>
    <div class="cls-card" onclick="location.href='<?= base_url('student/classes/view/' . $c['class_id']) ?>'">

      <!-- Header -->
      <div style="display:flex;align-items:flex-start;gap:14px;margin-bottom:16px;">
        <div class="cls-avatar">
          <?php if (!empty($c['teacher_avatar']) && file_exists(FCPATH . $c['teacher_avatar'])): ?>
            <img src="<?= base_url($c['teacher_avatar']) ?>" width="48" height="48" style="border-radius:14px;object-fit:cover;" alt="">
          <?php else: ?>
            <?= strtoupper(substr($c['class_name'], 0, 1)) ?>
          <?php endif; ?>
        </div>
        <div style="min-width:0;">
          <h6 style="font-size:17px;font-weight:800;color:#111111;margin:0 0 3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($c['class_name']) ?></h6>
          <?php if (!empty($c['semester_name'])): ?>
          <span style="background:#e0f2fe;color:#0369a1;border-radius:8px;padding:2px 9px;font-size:13px;font-weight:700;"><?= esc($c['semester_name']) ?></span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Meta -->
      <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
        <?php if (!empty($c['teacher_name'])): ?>
        <div style="display:flex;align-items:center;gap:8px;font-size:14px;color:#000;">
          <i class="ri-user-line" style="color:#0369a1;"></i>
          <span><?= esc($c['teacher_name']) ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($c['location_name'])): ?>
        <div style="display:flex;align-items:center;gap:8px;font-size:14px;color:#000;">
          <i class="ri-map-pin-line" style="color:#d97706;"></i>
          <span><?= esc($c['location_name']) ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($c['start_time'])): ?>
        <div style="display:flex;align-items:center;gap:8px;font-size:14px;color:#000;">
          <i class="ri-time-line" style="color:#059669;"></i>
          <span><?= date('g:i A', strtotime($c['start_time'])) ?><?= !empty($c['end_time']) ? ' – '.date('g:i A', strtotime($c['end_time'])) : '' ?></span>
        </div>
        <?php endif; ?>
      </div>

      <!-- Schedule days -->
      <?php if (!empty($c['schedule_day'])): ?>
      <div>
        <?php foreach (explode(',', $c['schedule_day']) as $day): ?>
        <span class="day-pill"><?= ucfirst(trim($day)) ?></span>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- Fee footer -->
      <div style="border-top:1px solid #f1f2f4;padding-top:12px;display:flex;align-items:center;justify-content:space-between;">
        <div>
          <div style="font-size:12.5px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.6px;">Class Fee</div>
          <div style="font-size:20px;font-weight:900;color:#111111;">$<?= number_format($c['class_fee'], 0) ?></div>
          <?php if (!empty($c['start_date']) || !empty($c['end_date'])): ?>
          <div style="font-size:12.5px;color:#000;font-weight:600;margin-top:2px;"><i class="ri-calendar-event-line"></i> <?= !empty($c['start_date']) ? date('d M Y', strtotime($c['start_date'])) : '—' ?> &ndash; <?= !empty($c['end_date']) ? date('d M Y', strtotime($c['end_date'])) : '—' ?></div>
          <?php endif; ?>
        </div>
        <?php if ($c['discount'] > 0): ?>
        <span style="background:#d1fae5;color:#065f46;border-radius:10px;padding:5px 12px;font-size:14px;font-weight:800;"><?= esc(\App\Libraries\EnrollmentDiscount::label($c['discount'], $c['discount_type'] ?? null)) ?> discount</span>
        <?php endif; ?>
        <span style="background:#d1fae5;color:#065f46;border-radius:10px;padding:5px 12px;font-size:13px;font-weight:700;">Active</span>
      </div>

      <a class="cls-360" href="<?= base_url('student/classes/view/' . $c['class_id']) ?>" onclick="event.stopPropagation();">
        <i class="ri-focus-3-line"></i> View Class 360°
      </a>

    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Past Enrollments -->
  <?php if(!empty($past)): ?>
  <div style="margin-top:32px;">
    <div style="font-size:13px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:1px;display:flex;align-items:center;gap:10px;margin-bottom:14px;">
      Past Enrollments
      <span style="flex:1;height:1px;background:#e5e8f2;"></span>
    </div>
    <div style="background:#fff;border-radius:20px;border:1px solid #e5e7eb;overflow:hidden;">
      <table style="width:100%;border-collapse:collapse;">
        <thead>
          <tr style="background:#f9f9fc;">
            <th style="font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:11px 16px;text-align:left;border-bottom:1px solid #f1f2f4;">Class</th>
            <th style="font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:11px 16px;text-align:left;border-bottom:1px solid #f1f2f4;">Semester</th>
            <th style="font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:11px 16px;text-align:left;border-bottom:1px solid #f1f2f4;">Enrolled</th>
            <th style="font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:11px 16px;text-align:left;border-bottom:1px solid #f1f2f4;">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($past as $p): ?>
          <tr style="border-bottom:1px solid #f5f6f8;">
            <td style="padding:12px 16px;font-size:15px;font-weight:700;color:#374151;"><?= esc($p['class_name'] ?? '—') ?></td>
            <td style="padding:12px 16px;font-size:14px;color:#000;"><?= esc($p['semester_name'] ?? '—') ?></td>
            <td style="padding:12px 16px;font-size:14px;color:#000;"><?= date('d M Y', strtotime($p['enrolled_at'])) ?></td>
            <td style="padding:12px 16px;">
              <?php
                $sc = ['dropped'=>'#fee2e2;color:#b91c1c','completed'=>'#dbeafe;color:#1d4ed8','inactive'=>'#f3f4f6;color:#000'];
                $style = $sc[$p['enrollment_status']] ?? '#f3f4f6;color:#000';
              ?>
              <span style="background:<?= $style ?>;border-radius:6px;padding:2px 9px;font-size:12.5px;font-weight:700;"><?= ucfirst($p['enrollment_status']) ?></span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

</div>

<?= $this->endSection() ?>
