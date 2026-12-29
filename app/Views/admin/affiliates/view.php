<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:18px;}
.card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;justify-content:space-between;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;display:flex;align-items:center;gap:8px;}
.card-body{padding:20px;}
.info-row{display:flex;gap:12px;padding:9px 0;border-bottom:1px solid #f5f6f8;font-size:15px;}
.info-row:last-child{border-bottom:none;}
.info-lbl{width:70px;flex-shrink:0;font-weight:700;color:#000;font-size:14px;}
.info-val{color:#111111;}
.kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px;}
@media(max-width:700px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border-radius:14px;border:1px solid #e5e7eb;padding:14px 16px;text-align:center;}
.kpi-val{font-size:24px;font-weight:900;color:#111111;}
.kpi-lbl{font-size:12px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.7px;margin-top:3px;}

/* V5.9.002 — the two stat rows read as unrelated blocks, and the money cards
   wrapped badly ("PAYMENTS RECEIVED" over three lines, an orphaned "26" from the
   semester dates). Counts become a compact strip; the money becomes one finance
   panel that names the semester ONCE in its header instead of spending a card on
   it, so no label has to wrap. */
.stat-strip{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:14px;}
.stat{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:13px 15px;display:flex;align-items:center;gap:11px;}
.stat-ic{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;font-size:18px;flex:none;}
.stat-v{font-size:21px;font-weight:900;color:#111111;line-height:1.1;}
.stat-l{font-size:12.5px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-top:2px;}

.fin{background:#fff;border:1px solid #e5e7eb;border-radius:16px;margin-bottom:18px;overflow:hidden;}
.fin-hd{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;
  padding:12px 18px;border-bottom:1px solid #f1f2f4;background:#fbfaff;}
.fin-hd-t{font-size:14.5px;font-weight:800;color:#111111;display:flex;align-items:center;gap:7px;}
.fin-sem{font-size:13.5px;font-weight:700;color:#0369a1;background:#e0f2fe;border-radius:20px;padding:4px 11px;white-space:nowrap;}
.fin-sem span{opacity:.7;font-weight:600;}
.fin-body{display:grid;grid-template-columns:repeat(3,1fr);}
.fin-cell{padding:16px 18px;border-right:1px solid #f1f2f4;}
.fin-cell:last-child{border-right:none;}
.fin-v{font-size:25px;font-weight:900;line-height:1.1;letter-spacing:-.5px;white-space:nowrap;}
.fin-l{font-size:13px;font-weight:800;color:#111111;margin-top:5px;}
.fin-s{font-size:12.5px;color:#8b8f9a;font-weight:600;margin-top:1px;}
.fin-bar{height:5px;background:#f1f2f4;border-radius:4px;overflow:hidden;margin:0 18px 14px;}
.fin-bar i{display:block;height:100%;background:linear-gradient(90deg,#10b981,#34d399);border-radius:4px;}
.fin-rate{padding:0 18px 14px;font-size:13px;color:#8b8f9a;font-weight:600;}
@media(max-width:860px){.stat-strip{grid-template-columns:repeat(2,1fr);}}
@media(max-width:640px){.fin-body{grid-template-columns:1fr;}
  .fin-cell{border-right:none;border-bottom:1px solid #f1f2f4;}
  .fin-cell:last-child{border-bottom:none;}}
.person-row{display:flex;align-items:center;gap:12px;padding:11px 20px;border-bottom:1px solid #f5f6f8;transition:background .12s;}
.person-row:last-child{border-bottom:none;}
.person-row:hover{background:#f6f9fc;}
.av{width:34px;height:34px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg,#f1f5f9,#e2e8f0);display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:800;color:#475569;flex-shrink:0;}
.av img{width:100%;height:100%;object-fit:cover;}
.action-btn{display:inline-flex;align-items:center;gap:5px;padding:7px 14px;border-radius:10px;font-size:14px;font-weight:700;border:none;cursor:pointer;text-decoration:none;}
@media(max-width:840px){.vg{grid-template-columns:1fr!important;}}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
      <a href="<?= base_url('admin/affiliates') ?>" data-back style="color:#475569;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Back</a>
      <div>
        <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0 0 3px;"><?= esc($affiliate['name']) ?></h2>
        <span class="ds-badge-<?= $affiliate['status'] ?>"><?= ucfirst($affiliate['status']) ?></span>
        <?php if(!empty($affiliate['parent_school_name'])): ?>
          <span style="background:#e0f2fe;color:#0369a1;border-radius:6px;padding:2px 8px;font-size:12px;font-weight:700;margin-left:4px;">
            Sub-affiliate of <?= esc($affiliate['parent_school_name']) ?>
          </span>
        <?php endif; ?>
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <?php // V6.6.000 — Terms & Conditions acceptance record for this affiliate. ?>
      <a href="<?= base_url('admin/affiliate-terms/affiliate/'.$affiliate['id']) ?>" class="action-btn" style="background:#efeaff;color:#0284c7;"><i class="ri-file-shield-2-line"></i> Terms &amp; Acceptance</a>
      <a href="<?= base_url('admin/affiliates/edit/'.$affiliate['id']) ?>" class="action-btn" style="background:#f1f5f9;color:#475569;"><i class="ri-edit-line"></i> Edit</a>
      <form method="POST" action="<?= base_url('admin/affiliates/suspend/'.$affiliate['id']) ?>" style="margin:0;"
            onsubmit="return confirm('<?= $affiliate['status']==='active'?'Suspend':'Activate' ?> this affiliate?')">
        <?= csrf_field() ?>
        <button type="submit" class="action-btn" style="background:<?= $affiliate['status']==='active'?'#fee2e2;color:#b91c1c':'#d1fae5;color:#065f46' ?>;">
          <i class="ri-<?= $affiliate['status']==='active'?'pause':'play' ?>-circle-line"></i>
          <?= $affiliate['status']==='active'?'Suspend':'Activate' ?>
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
  <div class="stat-strip">
    <?php foreach ([
      ['ri-user-heart-line',  '#475569', '#f1f5f9', (int) $affiliate['student_count'],    'Students'],
      ['ri-user-star-line',   '#0ea5e9', '#e0f2fe', (int) $affiliate['teacher_count'],    'Teachers'],
      ['ri-calendar-check-line','#0284c7','#e0f2fe', (int) $affiliate['class_count'],     'Active Classes'],
      ['ri-links-line',       '#059669', '#d1fae5', (int) $affiliate['enrollment_count'], 'Enrollments'],
    ] as [$ic, $fg, $bg, $val, $lbl]): ?>
      <div class="stat">
        <span class="stat-ic" style="background:<?= $bg ?>;color:<?= $fg ?>;"><i class="<?= $ic ?>"></i></span>
        <div>
          <div class="stat-v"><?= $val ?></div>
          <div class="stat-l"><?= esc($lbl) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php
    // V5.9.002 — one finance panel instead of four money cards. The semester is
    // named once in the header, so the figures below need no date sub-labels and
    // nothing wraps. Values still come from InvoiceModel::getStats(), the same
    // source as the Invoices page KPIs.
    $sMoney = static fn ($n) => '$' . number_format((float) $n, 2);
    $billed = (float) $finance['total_billed'];
    $rate   = $billed > 0 ? min(100, round((float) $finance['total_collected'] / $billed * 100)) : 0;
  ?>
  <div class="fin">
    <div class="fin-hd">
      <span class="fin-hd-t"><i class="ri-money-dollar-circle-line" style="color:#059669;"></i> Student Billing</span>
      <?php if (!empty($semester['name'])): ?>
        <span class="fin-sem">
          <?= esc($semester['name']) ?>
          <?php if (!empty($semester['start_date']) && !empty($semester['end_date'])): ?>
            <span>· <?= esc(date('d M y', strtotime($semester['start_date']))) ?> – <?= esc(date('d M y', strtotime($semester['end_date']))) ?></span>
          <?php endif; ?>
        </span>
      <?php else: ?>
        <span class="fin-sem">All invoices <span>· no active semester</span></span>
      <?php endif; ?>
    </div>
    <div class="fin-body">
      <div class="fin-cell">
        <div class="fin-v" style="color:#2563eb;"><?= $sMoney($finance['total_billed']) ?></div>
        <div class="fin-l">Total Billed</div><div class="fin-s">gross value</div>
      </div>
      <div class="fin-cell">
        <div class="fin-v" style="color:#059669;"><?= $sMoney($finance['total_collected']) ?></div>
        <div class="fin-l">Total Collected</div><div class="fin-s">payments received</div>
      </div>
      <div class="fin-cell">
        <div class="fin-v" style="color:<?= ((float) $finance['total_due']) > 0 ? '#b45309' : '#059669' ?>;"><?= $sMoney($finance['total_due']) ?></div>
        <div class="fin-l">Outstanding</div><div class="fin-s">still owed</div>
      </div>
    </div>
    <div class="fin-bar"><i style="width:<?= (int) $rate ?>%;"></i></div>
    <div class="fin-rate"><?= (int) $rate ?>% collected<?= $billed > 0 ? ' of ' . $sMoney($billed) : '' ?></div>
  </div>

  <div style="display:grid;grid-template-columns:300px 1fr;gap:18px;" class="vg">

    <!-- Left: info card -->
    <div>
      <div class="ds-card">
        <div class="card-body" style="text-align:center;padding-top:24px;">
          <?php $logo=$affiliate['logo']??''; ?>
          <div style="width:72px;height:72px;border-radius:16px;margin:0 auto 14px;overflow:hidden;border:3px solid #f1f5f9;background:linear-gradient(135deg,#f1f5f9,#e2e8f0);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:900;color:#475569;">
            <?php if($logo && file_exists(FCPATH.$logo)): ?>
              <img src="<?= base_url($logo) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
            <?php else: ?>
              <?= strtoupper(substr($affiliate['name'],0,1)) ?>
            <?php endif; ?>
          </div>
          <h4 style="font-size:18px;font-weight:800;color:#111111;margin:0 0 4px;"><?= esc($affiliate['name']) ?></h4>
          <p style="font-size:14px;color:#000;margin:0;">Affiliate</p>
        </div>
        <div style="border-top:1px solid #f1f2f4;padding:14px 18px;">
          <?php $rows = [
            'Email'         => $affiliate['email'],
            'Phone'         => $affiliate['phone'] ?? '—',
            'City'          => $affiliate['city']  ?? '—',
            'Website'       => $affiliate['website'] ?? '—',
            'Parent School' => $affiliate['parent_school_name'] ?? 'Standalone',
            'Registered'    => date('d M Y', strtotime($affiliate['created_at'])),
          ]; ?>
          <?php foreach($rows as $lbl=>$val): ?>
          <div class="info-row">
            <span class="info-lbl"><?= $lbl ?></span>
            <span class="info-val" style="word-break:break-word;"><?= esc($val) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Admin account -->
      <?php if($admin): ?>
      <div class="ds-card">
        <div class="ds-card-hd"><span class="card-hd-title"><i class="ri-user-settings-line" style="color:#475569;"></i> Affiliate Admin</span></div>
        <div class="card-body">
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
            <div class="av" style="width:38px;height:38px;font-size:17px;">
              <?= strtoupper(substr($admin['first_name'],0,1)) ?>
            </div>
            <div>
              <div style="font-weight:700;color:#111111;"><?= esc($admin['first_name'].' '.$admin['last_name']) ?></div>
              <div style="font-size:13px;color:#000;"><?= esc($admin['email']) ?></div>
            </div>
          </div>
          <div style="font-size:13px;background:#f1f5f9;color:#475569;border-radius:8px;padding:6px 12px;font-weight:700;">
            <i class="ri-lock-line"></i> affiliate_admin · Cannot create other affiliates
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- V6.6.000 — Terms & Conditions -->
      <?php $t = $terms ?? null; $tAcc = $t ? ($t['accepted'] ?? $t['latest']) : null;
            $tCol = ['accepted'=>['#e7f8f0','#14532d'],'outdated'=>['#fff7e6','#7c4a03'],'none'=>['#fdecec','#a12626'],'no_terms'=>['#f1f5f9','#475569']]; ?>
      <?php if ($t): [$tBg,$tFg] = $tCol[$t['state']] ?? $tCol['no_terms']; ?>
      <div class="ds-card">
        <div class="ds-card-hd"><span class="card-hd-title"><i class="ri-file-shield-2-line" style="color:#0284c7;"></i> Terms &amp; Conditions</span></div>
        <div class="card-body">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
            <span style="background:<?= $tBg ?>;color:<?= $tFg ?>;border-radius:20px;padding:4px 11px;font-size:13px;font-weight:800;"><?= esc($t['label']) ?></span>
            <?php if (!empty($t['current'])): ?><span style="font-size:13px;color:#8b8f9a;font-weight:600;">current v<?= esc($t['current']['version']) ?></span><?php endif; ?>
          </div>
          <?php if ($tAcc): ?>
            <div style="font-size:14.5px;color:#374151;line-height:1.6;">
              <div><b>v<?= esc($tAcc['version']) ?></b> accepted <?= date('M j, Y g:i A', strtotime($tAcc['accepted_at'])) ?><?= $t['state']==='outdated' ? ' <span style="color:#7c4a03;font-weight:700;">(superseded)</span>' : '' ?></div>
              <div>by <?= esc(trim(($tAcc['first_name'] ?? '').' '.($tAcc['last_name'] ?? '')) ?: $tAcc['user_email']) ?><?= !empty($tAcc['ip_address']) ? ' · IP '.esc($tAcc['ip_address']) : '' ?></div>
            </div>
          <?php elseif ($t['state'] === 'no_terms'): ?>
            <div style="font-size:14.5px;color:#8b8f9a;">No affiliate terms published yet. <a href="<?= base_url('admin/affiliate-terms') ?>" style="color:#0284c7;font-weight:700;">Publish the first version</a></div>
          <?php else: ?>
            <div style="font-size:14.5px;color:#8b8f9a;">This affiliate has not accepted the current terms yet.</div>
          <?php endif; ?>
          <a href="<?= base_url('admin/affiliate-terms/affiliate/'.$affiliate['id']) ?>" style="display:inline-flex;align-items:center;gap:5px;margin-top:10px;font-size:14px;font-weight:700;color:#0284c7;text-decoration:none;"><i class="ri-file-search-line"></i> View Terms &amp; Acceptance</a>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Right: students + teachers -->
    <div>

      <!-- Students -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <span class="card-hd-title"><i class="ri-user-heart-line" style="color:#475569;"></i> Students</span>
          <div style="display:flex;gap:8px;align-items:center;">
            <span style="font-size:14px;color:#000;"><?= count($students) ?> showing</span>
            <a href="<?= base_url('admin/affiliates/students/'.$affiliate['id']) ?>" style="font-size:13px;color:#475569;font-weight:700;text-decoration:none;">Manage all <i class="ri-arrow-right-s-line"></i></a>
          </div>
        </div>
        <?php if(empty($students)): ?>
          <div style="padding:28px;text-align:center;color:#000;font-size:15px;">No students enrolled yet.</div>
        <?php else: ?>
          <?php foreach($students as $s): ?>
          <div class="person-row">
            <div class="av">
              <?php $av=$s['avatar']??''; ?>
              <?php if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" alt="">
              <?php else: ?><?= strtoupper(substr($s['first_name'],0,1)) ?><?php endif; ?>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-size:15px;font-weight:700;color:#111111;"><?= esc($s['first_name'].' '.$s['last_name']) ?></div>
              <div style="font-size:13px;color:#000;"><?= esc($s['student_login_id'] ?? '') ?><?= !empty($s['uid'])?' · '.esc($s['uid']):'' ?></div>
            </div>
            <div style="text-align:right;flex-shrink:0;">
              <span class="ds-badge-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span>
              <div style="font-size:13px;color:#000;margin-top:2px;"><?= (int)$s['classes'] ?> class<?= $s['classes']!=1?'es':'' ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Teachers -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <span class="card-hd-title"><i class="ri-user-star-line" style="color:#0369a1;"></i> Teachers</span>
          <span style="font-size:14px;color:#000;"><?= count($teachers) ?> total</span>
        </div>
        <?php if(empty($teachers)): ?>
          <div style="padding:28px;text-align:center;color:#000;font-size:15px;">No teachers added yet.</div>
        <?php else: ?>
          <?php foreach($teachers as $t): ?>
          <div class="person-row">
            <div class="av" style="background:linear-gradient(135deg,#e0f2fe,#7dd3fc);color:#0369a1;">
              <?php $av=$t['avatar']??''; ?>
              <?php if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" alt="">
              <?php else: ?><?= strtoupper(substr($t['first_name'],0,1)) ?><?php endif; ?>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-size:15px;font-weight:700;color:#111111;"><?= esc($t['first_name'].' '.$t['last_name']) ?></div>
              <div style="font-size:13px;color:#000;">
                <?= $t['role']==='asst_teacher'?'Asst. Teacher':'Teacher' ?>
                <?= !empty($t['specialization'])?' · '.esc($t['specialization']):'' ?>
              </div>
            </div>
            <div style="text-align:right;flex-shrink:0;">
              <span class="ds-badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span>
              <div style="font-size:13px;color:#000;margin-top:2px;"><?= (int)$t['classes'] ?> class<?= $t['classes']!=1?'es':'' ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>
<?= $this->endSection() ?>
