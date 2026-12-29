<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:18px;}
.card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;display:flex;align-items:center;gap:8px;}
.card-body{padding:20px;}
.info-row{display:flex;gap:12px;padding:9px 0;border-bottom:1px solid #f5f6f8;font-size:15px;}
.info-row:last-child{border-bottom:none;}
.info-lbl{width:70px;flex-shrink:0;font-weight:700;color:#000;font-size:14px;}
.kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px;}
@media(max-width:700px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border-radius:14px;border:1px solid #e5e7eb;padding:14px;text-align:center;}
.kpi-val{font-size:24px;font-weight:900;color:#111111;}
.kpi-lbl{font-size:12px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.7px;margin-top:3px;}
.person-row{display:flex;align-items:center;gap:12px;padding:11px 20px;border-bottom:1px solid #f5f6f8;transition:background .12s;}
.person-row:last-child{border-bottom:none;}
.person-row:hover{background:#f6f9fc;}
.av{width:34px;height:34px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg,#e0f2fe,#bae6fd);display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:800;color:#0284c7;flex-shrink:0;}
.av img{width:100%;height:100%;object-fit:cover;}
.action-btn{display:inline-flex;align-items:center;gap:5px;padding:7px 14px;border-radius:10px;font-size:14px;font-weight:700;border:none;cursor:pointer;text-decoration:none;}
.cls-row{display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid #f5f6f8;transition:background .12s;}
.cls-row:hover{background:#f6f9fc;}
.cls-row:last-child{border-bottom:none;}
.day-pill{border-radius:5px;padding:1px 6px;font-size:12px;font-weight:700;background:#e0f2fe;color:#0284c7;margin:1px;}
@media(max-width:860px){.vg{grid-template-columns:1fr!important;}}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
      <a data-back href="<?= base_url('admin/rental-affiliates') ?>" style="color:#0284c7;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Rental Affiliates</a>
      <div>
        <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0 0 3px;"><?= esc($rental['name']) ?></h2>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <span class="ds-badge-<?= $rental['status'] ?>"><?= ucfirst($rental['status']) ?></span>
          <span style="background:#e0f2fe;color:#0284c7;border-radius:6px;padding:2px 10px;font-size:12px;font-weight:700;">
            <i class="ri-home-office-line"></i> Rents from: <?= esc($rental['parent_school_name'] ?? '—') ?>
          </span>
        </div>
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= base_url('admin/rental-affiliates/edit/'.$rental['id']) ?>" class="action-btn" style="background:#e0f2fe;color:#0284c7;"><i class="ri-edit-line"></i> Edit</a>
      <form method="POST" action="<?= base_url('admin/rental-affiliates/suspend/'.$rental['id']) ?>" style="margin:0;"
            onsubmit="return confirm('<?= $rental['status']==='active'?'Suspend':'Activate' ?> this rental affiliate?')">
        <?= csrf_field() ?>
        <button type="submit" class="action-btn" style="background:<?= $rental['status']==='active'?'#fee2e2;color:#b91c1c':'#d1fae5;color:#065f46' ?>;">
          <i class="ri-<?= $rental['status']==='active'?'pause':'play' ?>-circle-line"></i>
          <?= $rental['status']==='active'?'Suspend':'Activate' ?>
        </button>
      </form>
    </div>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;">
      <i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <!-- KPIs -->
  <div class="kpi-row">
    <div class="ds-kpi"><div class="kpi-val" style="color:#0369a1;"><?= (int)$rental['student_count'] ?></div><div class="kpi-lbl">Students</div></div>
    <div class="ds-kpi"><div class="kpi-val" style="color:#0284c7;"><?= (int)$rental['teacher_count'] ?></div><div class="kpi-lbl">Teachers</div></div>
    <div class="ds-kpi"><div class="kpi-val" style="color:#475569;"><?= (int)$rental['class_count'] ?></div><div class="kpi-lbl">Active Classes</div></div>
    <div class="ds-kpi"><div class="kpi-val" style="color:#059669;"><?= (int)$rental['enrollment_count'] ?></div><div class="kpi-lbl">Enrollments</div></div>
  </div>

  <div style="display:grid;grid-template-columns:300px 1fr;gap:18px;" class="vg">

    <!-- Left: info + admin -->
    <div>
      <div class="ds-card">
        <div class="card-body" style="text-align:center;padding-top:24px;">
          <?php $logo=$rental['logo']??''; ?>
          <div style="width:72px;height:72px;border-radius:16px;margin:0 auto 14px;overflow:hidden;border:3px solid #e0f2fe;background:linear-gradient(135deg,#e0f2fe,#bae6fd);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:900;color:#0284c7;">
            <?php if($logo && file_exists(FCPATH.$logo)): ?><img src="<?= base_url($logo) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
            <?php else: ?><?= strtoupper(substr($rental['name'],0,1)) ?><?php endif; ?>
          </div>
          <h4 style="font-size:18px;font-weight:800;color:#111111;margin:0 0 4px;"><?= esc($rental['name']) ?></h4>
          <p style="font-size:13px;color:#000;margin:0;">Rental Affiliate</p>
        </div>
        <div style="border-top:1px solid #f1f2f4;padding:14px 18px;">
          <?php $rows=[
            'Email'         => $rental['email'],
            'Phone'         => $rental['phone']??'—',
            'City'          => $rental['city']??'—',
            'Rents From'    => $rental['parent_school_name']??'—',
            'Parent Contact'=> $rental['parent_school_email']??'—',
            'Registered'    => date('d M Y', strtotime($rental['created_at'])),
          ]; ?>
          <?php foreach($rows as $lbl=>$val): ?>
          <div class="info-row">
            <span class="info-lbl"><?= $lbl ?></span>
            <span style="color:#111111;word-break:break-word;"><?= esc($val) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if($admin): ?>
      <div class="ds-card">
        <div class="ds-card-hd"><span class="card-hd-title"><i class="ri-user-settings-line" style="color:#0284c7;"></i> Admin</span></div>
        <div class="card-body">
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
            <div class="av" style="width:38px;height:38px;font-size:17px;"><?= strtoupper(substr($admin['first_name'],0,1)) ?></div>
            <div>
              <div style="font-weight:700;color:#111111;"><?= esc($admin['first_name'].' '.$admin['last_name']) ?></div>
              <div style="font-size:13px;color:#000;"><?= esc($admin['email']) ?></div>
            </div>
          </div>
          <div style="font-size:13px;background:#e0f2fe;color:#075985;border-radius:8px;padding:6px 12px;font-weight:700;">
            <i class="ri-lock-line"></i> affiliate_admin · Manages their own org independently
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Right: tabs (students / teachers / classes) -->
    <div>

      <!-- Classes -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <span class="card-hd-title"><i class="ri-book-open-line" style="color:#475569;"></i> Classes (<?= count($classes) ?>)</span>
          <a href="<?= base_url('admin/classes?tenant='.$rental['id']) ?>" style="font-size:13px;color:#0284c7;font-weight:700;text-decoration:none;">Manage <i class="ri-arrow-right-s-line"></i></a>
        </div>
        <?php if(empty($classes)): ?>
          <div style="padding:24px;text-align:center;color:#000;font-size:15px;">No classes yet.</div>
        <?php else: ?>
          <?php foreach($classes as $c): ?>
          <div class="cls-row">
            <div style="flex:1;min-width:0;">
              <div style="font-size:15px;font-weight:700;color:#111111;"><?= esc($c['class_name']) ?></div>
              <div style="font-size:13px;color:#000;margin-top:2px;">
                <?= esc($c['teacher_name']??'—') ?>
                <?php if(!empty($c['location_name'])): ?> · <?= esc($c['location_name']) ?><?php endif; ?>
                <?php if(!empty($c['start_time'])): ?> · <?= date('g:i A',strtotime($c['start_time'])) ?><?php endif; ?>
              </div>
              <div style="margin-top:4px;">
                <?php foreach(explode(',',$c['schedule_day']??'') as $d): ?>
                  <span class="day-pill"><?= ucfirst(trim($d)) ?></span>
                <?php endforeach; ?>
              </div>
            </div>
            <div style="text-align:right;flex-shrink:0;">
              <div style="font-size:15px;font-weight:700;color:#111111;">$<?= number_format($c['class_fee'],0) ?></div>
              <div style="font-size:13px;color:#000;"><?= (int)$c['enrolled_count'] ?> enrolled</div>
              <?php if((int)$c['capacity']>0): ?>
                <div style="font-size:13px;color:#000;">cap <?= $c['capacity'] ?></div>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Teachers -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <span class="card-hd-title"><i class="ri-user-star-line" style="color:#0369a1;"></i> Teachers (<?= count($teachers) ?>)</span>
          <a href="<?= base_url('admin/teachers') ?>" style="font-size:13px;color:#0284c7;font-weight:700;text-decoration:none;">Manage <i class="ri-arrow-right-s-line"></i></a>
        </div>
        <?php if(empty($teachers)): ?>
          <div style="padding:20px;text-align:center;color:#000;font-size:15px;">No teachers yet.</div>
        <?php else: ?>
          <?php foreach($teachers as $t): ?>
          <div class="person-row">
            <div class="av" style="background:linear-gradient(135deg,#e0f2fe,#7dd3fc);color:#0369a1;">
              <?php $av=$t['avatar']??''; ?>
              <?php if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" alt="">
              <?php else: ?><?= strtoupper(substr($t['first_name'],0,1)) ?><?php endif; ?>
            </div>
            <div style="flex:1;">
              <div style="font-size:15px;font-weight:700;"><?= esc($t['first_name'].' '.$t['last_name']) ?></div>
              <div style="font-size:13px;color:#000;"><?= $t['role']==='asst_teacher'?'Asst. Teacher':'Teacher' ?><?= !empty($t['specialization'])?' · '.esc($t['specialization']):'' ?></div>
            </div>
            <div style="text-align:right;">
              <span class="ds-badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span>
              <div style="font-size:13px;color:#000;"><?= (int)$t['classes'] ?> class<?= $t['classes']!=1?'es':'' ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Students -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <span class="card-hd-title"><i class="ri-user-heart-line" style="color:#0284c7;"></i> Students (<?= count($students) ?>)</span>
          <a href="<?= base_url('admin/students') ?>" style="font-size:13px;color:#0284c7;font-weight:700;text-decoration:none;">Manage all <i class="ri-arrow-right-s-line"></i></a>
        </div>
        <?php if(empty($students)): ?>
          <div style="padding:20px;text-align:center;color:#000;font-size:15px;">No students enrolled.</div>
        <?php else: ?>
          <?php foreach(array_slice($students,0,10) as $s): ?>
          <div class="person-row">
            <div class="av">
              <?php $av=$s['avatar']??''; ?>
              <?php if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" alt="">
              <?php else: ?><?= strtoupper(substr($s['first_name'],0,1)) ?><?php endif; ?>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-size:15px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= esc($s['first_name'].' '.$s['last_name']) ?></div>
              <div style="font-size:13px;color:#000;"><?= esc($s['email']) ?></div>
            </div>
            <div style="text-align:right;flex-shrink:0;">
              <span class="ds-badge-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span>
              <div style="font-size:13px;color:#000;"><?= (int)$s['classes'] ?> class<?= $s['classes']!=1?'es':'' ?></div>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if(count($students)>10): ?>
            <div style="padding:10px 20px;font-size:14px;color:#000;text-align:center;">
              +<?= count($students)-10 ?> more — <a href="<?= base_url('admin/students') ?>" style="color:#0284c7;font-weight:700;">view all</a>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>
<?= $this->endSection() ?>
