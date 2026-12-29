<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.sv{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;justify-content:space-between;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;display:flex;align-items:center;gap:8px;}
.card-body{padding:20px 22px;}
.info-row{display:flex;align-items:flex-start;gap:10px;padding:9px 0;border-bottom:1px solid #f5f6f8;font-size:15px;}
.info-row:last-child{border-bottom:none;}
.info-label{width:140px;flex-shrink:0;font-weight:700;color:#000;}
.info-val{color:#111111;font-weight:500;}
.badge{border-radius:6px;padding:3px 10px;font-size:13px;font-weight:800;display:inline-block;}
.b-active{background:#d1fae5;color:#065f46;}
.b-suspended{background:#fee2e2;color:#b91c1c;}
.b-inactive{background:#f3f4f6;color:#000;}
.stat-chip{background:#f7f8fa;border-radius:14px;padding:16px;text-align:center;flex:1;}
.stat-chip-val{font-size:30px;font-weight:900;color:#111111;line-height:1;}
.stat-chip-lbl{font-size:12px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-top:5px;}
.usage-item{padding:11px 0;border-bottom:1px solid #f5f6f8;}
.usage-item:last-child{border-bottom:none;}
.pbar-wrap{height:7px;background:#eef0f6;border-radius:10px;overflow:hidden;margin-top:5px;}
.pbar{height:100%;border-radius:10px;}
.agr-tab{display:flex;gap:8px;margin-bottom:16px;border-bottom:2px solid #f1f2f4;padding-bottom:0;}
.agr-tab-btn{padding:8px 16px;font-size:14px;font-weight:700;color:#000;cursor:pointer;border:none;background:none;border-bottom:2px solid transparent;margin-bottom:-2px;font-family:inherit;transition:all .15s;}
.agr-tab-btn.active{color:#059669;border-bottom-color:#059669;}
.agr-section{display:none;}.agr-section.active{display:block;}
.agr-meta{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px;}
.agr-meta-item{background:#f8fffe;border:1px solid #d1fae5;border-radius:12px;padding:12px 14px;text-align:center;}
.agr-meta-item .val{font-size:22px;font-weight:900;color:#059669;}
.agr-meta-item .lbl{font-size:12px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.6px;margin-top:3px;}
.agr-badge{border-radius:6px;padding:3px 9px;font-size:12.5px;font-weight:800;display:inline-block;}
.agr-active{background:#d1fae5;color:#065f46;}
.agr-suspended{background:#fef3c7;color:#92400e;}
.agr-terminated{background:#fee2e2;color:#991b1b;}
.agr-expired{background:#f3f4f6;color:#000;}
.sched-day{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;font-size:12px;font-weight:800;background:#f0fdf4;color:#059669;margin-right:4px;}
.no-data{text-align:center;padding:30px;color:#94a3b8;font-size:15px;}
</style>

<div class="sv">
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div style="display:flex;align-items:center;gap:16px;">
      <a data-back href="<?= base_url('admin/super-rental-affiliates') ?>" style="color:#059669;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Rental Affiliates</a>
      <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;"><?= esc($affiliate['name']) ?></h2>
      <span class="ds-badge b-<?= $affiliate['status'] ?>"><?= ucfirst($affiliate['status']) ?></span>
      <span style="background:#f0fdf4;color:#059669;border-radius:6px;padding:3px 10px;font-size:13px;font-weight:800;"><i class="ri-home-office-line"></i> Rental Affiliate</span>
    </div>
    <form method="POST" action="<?= base_url('admin/super-affiliates/suspend/'.$affiliate['id']) ?>" style="margin:0;">
      <?= csrf_field() ?>
      <button type="submit" style="background:<?= $affiliate['status']==='suspended'?'#d1fae5;color:#065f46':'#fee2e2;color:#b91c1c' ?>;border:none;border-radius:10px;padding:8px 16px;font-size:14px;font-weight:700;cursor:pointer;"
              onclick="return confirm('<?= $affiliate['status']==='suspended'?'Reactivate':'Suspend' ?> this rental affiliate?')">
        <i class="ri-<?= $affiliate['status']==='suspended'?'play':'pause' ?>-circle-line"></i>
        <?= $affiliate['status']==='suspended' ? 'Reactivate' : 'Suspend' ?>
      </button>
    </form>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <!-- Parent school notice -->
  <div style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);border:1px solid #86efac;border-radius:16px;padding:16px 20px;margin-bottom:20px;display:flex;align-items:center;gap:14px;">
    <i class="ri-government-line" style="font-size:26px;color:#059669;"></i>
    <div>
      <div style="font-size:15px;font-weight:800;color:#111111;">Operates under:
        <?php if($parent): ?>
          <a href="<?= base_url('admin/schools/view/'.$parent['id']) ?>" style="color:#059669;"><?= esc($parent['name']) ?></a>
        <?php else: ?>
          <span style="color:#94a3b8;">Parent school not found</span>
        <?php endif; ?>
      </div>
      <div style="font-size:14px;color:#000;margin-top:2px;">Rental affiliates do not hold their own subscription — they are managed under the parent school's account.</div>
    </div>
  </div>

  <!-- Stats row -->
  <?php
  $stats = [
    ['val'=>(int)($affiliate['student_count']??0),   'lbl'=>'Students',   'icon'=>'ri-user-heart-line',   'col'=>'#0284c7'],
    ['val'=>(int)($affiliate['teacher_count']??0),   'lbl'=>'Teachers',   'icon'=>'ri-user-star-line',    'col'=>'#0ea5e9'],
    ['val'=>(int)($affiliate['class_count']??0),     'lbl'=>'Classes',    'icon'=>'ri-presentation-line', 'col'=>'#475569'],
    ['val'=>(int)($affiliate['enrollment_count']??0),'lbl'=>'Enrollments','icon'=>'ri-book-mark-line',    'col'=>'#059669'],
  ];
  ?>
  <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
    <?php foreach($stats as $s): ?>
    <div class="stat-chip">
      <div style="color:<?= $s['col'] ?>;font-size:22px;margin-bottom:4px;"><i class="<?= $s['icon'] ?>"></i></div>
      <div class="stat-chip-val" style="color:<?= $s['col'] ?>;"><?= $s['val'] ?></div>
      <div class="stat-chip-lbl"><?= $s['lbl'] ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;" class="view-grid">
    <div>
      <!-- Resource usage (from plan limits if any) -->
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-bar-chart-line" style="color:#059669;"></i>Resource Usage</h6></div>
        <div class="card-body">
          <?php
          $usageItems = [
            ['label'=>'Students',  'key'=>'students', 'icon'=>'ri-user-heart-line',   'color'=>'#0284c7'],
            ['label'=>'Teachers',  'key'=>'teachers', 'icon'=>'ri-user-star-line',    'color'=>'#0ea5e9'],
            ['label'=>'Classes',   'key'=>'classes',  'icon'=>'ri-presentation-line', 'color'=>'#475569'],
            ['label'=>'Storage',   'key'=>'storage',  'icon'=>'ri-hard-drive-line',   'color'=>'#059669'],
          ];
          foreach ($usageItems as $ui):
            $k   = $ui['key'];
            $cur = $k==='storage' ? round(($usage[$k]['current_mb']??0)) : (int)($usage[$k]['current']??0);
            $max = $k==='storage' ? (int)($usage[$k]['max_mb']??0) : (int)($usage[$k]['max']??0);
            $unl = ($usage[$k]['unlimited']??true);
            $pct = (!$unl && $max>0) ? min(100, round($cur/$max*100)) : 0;
            $col = $pct>=90?'#ef4444':($pct>=70?'#d97706':$ui['color']);
            $lbl = $k==='storage' ? "{$cur} MB" : (string)$cur;
            $mlbl= $unl?'∞':($k==='storage'?"{$max} MB":(string)$max);
          ?>
          <div class="usage-item">
            <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:700;color:#374151;">
              <span><i class="<?= $ui['icon'] ?>" style="color:<?= $ui['color'] ?>;margin-right:5px;"></i><?= $ui['label'] ?></span>
              <span style="color:<?= $col ?>;"><?= $lbl ?> / <?= $mlbl ?></span>
            </div>
            <?php if(!$unl && $max>0): ?>
            <div class="pbar-wrap"><div class="pbar" style="width:<?= $pct ?>%;background:<?= $col ?>;"></div></div>
            <?php else: ?>
            <div style="font-size:12px;color:#94a3b8;margin-top:3px;"><i class="ri-infinity-line"></i> No limit set (managed by parent school)</div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Rental Agreement -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <h6 class="card-hd-title"><i class="ri-file-text-line" style="color:#059669;"></i>Rental Agreement</h6>
          <span style="font-size:13px;color:#94a3b8;font-weight:600;"><?= count($agreements) ?> agreement<?= count($agreements) !== 1 ? 's' : '' ?></span>
        </div>
        <div class="card-body">
          <?php if (empty($agreements)): ?>
            <div class="no-data"><i class="ri-file-text-line" style="font-size:34px;display:block;margin-bottom:8px;"></i>No rental agreements on record.</div>
          <?php else: ?>
            <?php foreach ($agreements as $i => $agr): ?>
            <div style="<?= $i > 0 ? 'margin-top:20px;padding-top:20px;border-top:2px dashed #e5e7eb;' : '' ?>">
              <!-- Agreement header -->
              <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                <div style="display:flex;align-items:center;gap:10px;">
                  <span style="font-size:15px;font-weight:800;color:#111111;">Agreement #<?= $agr['id'] ?></span>
                  <span class="agr-badge agr-<?= $agr['status'] ?>"><?= ucfirst($agr['status']) ?></span>
                  <span style="background:#e0f2fe;color:#0369a1;border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;"><?= ucfirst($agr['billing_frequency']) ?></span>
                </div>
                <span style="font-size:13px;color:#94a3b8;">Created <?= date('M d, Y', strtotime($agr['created_at'])) ?></span>
              </div>

              <!-- Key metrics -->
              <div class="agr-meta">
                <div class="agr-meta-item">
                  <div class="val">$<?= number_format($agr['hourly_rate'], 2) ?></div>
                  <div class="lbl">Hourly Rate</div>
                </div>
                <div class="agr-meta-item">
                  <div class="val"><?= number_format($agr['weekly_hours'], 1) ?>h</div>
                  <div class="lbl">Weekly Hours</div>
                </div>
                <div class="agr-meta-item">
                  <div class="val"><?= number_format($agr['monthly_hours'], 1) ?>h</div>
                  <div class="lbl">Monthly Hours</div>
                </div>
              </div>

              <!-- Calculated monthly cost -->
              <?php
                $monthlyCost = $agr['billing_frequency'] === 'weekly'
                  ? $agr['hourly_rate'] * $agr['weekly_hours'] * 4.33
                  : $agr['hourly_rate'] * $agr['monthly_hours'];
              ?>
              <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:12px;padding:10px 14px;margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:14px;font-weight:700;color:#065f46;"><i class="ri-money-dollar-circle-line"></i> Est. Monthly Cost</span>
                <span style="font-size:18px;font-weight:900;color:#065f46;">$<?= number_format($monthlyCost, 2) ?></span>
              </div>

              <!-- Term dates -->
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
                <div class="info-row" style="padding:8px 0;margin:0;">
                  <span class="info-label" style="width:90px;font-size:14px;">Start Date</span>
                  <span class="info-val" style="font-size:14px;"><?= date('M d, Y', strtotime($agr['agreement_start_date'])) ?></span>
                </div>
                <div class="info-row" style="padding:8px 0;margin:0;">
                  <span class="info-label" style="width:90px;font-size:14px;">End Date</span>
                  <span class="info-val" style="font-size:14px;"><?= $agr['agreement_end_date'] ? date('M d, Y', strtotime($agr['agreement_end_date'])) : '<span style="color:#94a3b8;">Ongoing</span>' ?></span>
                </div>
              </div>

              <?php if (!empty($agr['notes'])): ?>
              <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:10px 14px;font-size:14px;color:#92400e;">
                <i class="ri-sticky-note-line"></i> <strong>Notes:</strong> <?= esc($agr['notes']) ?>
              </div>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Weekly Schedule -->
      <?php if (!empty($schedules)): ?>
      <?php $days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat']; ?>
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-calendar-schedule-line" style="color:#0369a1;"></i>Weekly Schedule Slots</h6>
          <span style="font-size:13px;color:#94a3b8;font-weight:600;"><?= count($schedules) ?> slot<?= count($schedules)!==1?'s':'' ?></span>
        </div>
        <div class="card-body" style="padding:0;">
          <table style="width:100%;border-collapse:collapse;">
            <thead><tr>
              <th style="font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:9px 16px;background:#f9fafb;border-bottom:1px solid #f1f2f4;text-align:left;">Day</th>
              <th style="font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:9px 16px;background:#f9fafb;border-bottom:1px solid #f1f2f4;text-align:left;">Time</th>
              <th style="font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:9px 16px;background:#f9fafb;border-bottom:1px solid #f1f2f4;text-align:left;">Label</th>
              <th style="font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:9px 16px;background:#f9fafb;border-bottom:1px solid #f1f2f4;text-align:left;">Status</th>
            </tr></thead>
            <tbody>
            <?php foreach ($schedules as $sc): ?>
            <tr style="border-bottom:1px solid #f5f6f8;">
              <td style="padding:9px 16px;font-size:15px;font-weight:700;color:#111111;">
                <span class="sched-day"><?= $days[$sc['day_of_week']] ?></span>
              </td>
              <td style="padding:9px 16px;font-size:14px;color:#374151;">
                <?= date('g:i A', strtotime($sc['start_time'])) ?> – <?= date('g:i A', strtotime($sc['end_time'])) ?>
                <span style="font-size:12px;color:#94a3b8;margin-left:4px;">
                  (<?= round((strtotime($sc['end_time']) - strtotime($sc['start_time'])) / 3600, 1) ?>h)
                </span>
              </td>
              <td style="padding:9px 16px;font-size:14px;color:#000;"><?= esc($sc['label'] ?: '—') ?></td>
              <td style="padding:9px 16px;">
                <?php $sc_status_map = ['active'=>'#d1fae5:#065f46','pending_approval'=>'#fef3c7:#92400e','inactive'=>'#f3f4f6:#000']; [$bg,$fg] = explode(':', $sc_status_map[$sc['status']] ?? '#f3f4f6:#000'); ?>
                <span style="background:<?= $bg ?>;color:<?= $fg ?>;border-radius:5px;padding:2px 8px;font-size:12px;font-weight:800;"><?= ucwords(str_replace('_',' ',$sc['status'])) ?></span>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <!-- Profile -->
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-home-office-line" style="color:#059669;"></i>Rental Affiliate Profile</h6></div>
        <div class="card-body">
          <?php
          $fields = [
            'Email'         => $affiliate['email'],
            'Phone'         => $affiliate['phone'] ?? '—',
            'City'          => $affiliate['city'] ?? '—',
            'Website'       => $affiliate['website'] ?? '—',
            'Timezone'      => $affiliate['timezone'] ?? '—',
            'Currency'      => $affiliate['currency'] ?? '—',
            'Parent School' => $parent ? $parent['name'] : '—',
            'Parent City'   => $affiliate['parent_city'] ?? '—',
            'Joined'        => date('d M Y', strtotime($affiliate['created_at'])),
          ];
          foreach ($fields as $label => $val): ?>
          <div class="info-row">
            <span class="info-label"><?= $label ?></span>
            <span class="info-val"><?= esc($val) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Right: subscription note + parent school card -->
    <div>
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-information-line" style="color:#d97706;"></i>Billing Note</h6></div>
        <div class="card-body">
          <div style="text-align:center;padding:20px 0;">
            <div style="font-size:38px;color:#d97706;margin-bottom:10px;"><i class="ri-vip-crown-line"></i></div>
            <div style="font-size:16px;font-weight:800;color:#111111;margin-bottom:6px;">No Direct Subscription</div>
            <div style="font-size:14px;color:#000;line-height:1.6;">Rental affiliates do not hold their own subscription. Billing and plan limits are managed through the parent school's account.</div>
            <?php if ($parent): ?>
            <a href="<?= base_url('admin/schools/view/'.$parent['id']) ?>" style="display:inline-flex;align-items:center;gap:6px;margin-top:16px;background:linear-gradient(135deg,#059669,#34d399);color:#fff;border-radius:12px;padding:10px 20px;font-size:14px;font-weight:700;text-decoration:none;">
              <i class="ri-external-link-line"></i> View Parent School
            </a>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if ($parent): ?>
      <div class="ds-card">
        <div class="ds-card-hd"><h6 class="card-hd-title"><i class="ri-government-line" style="color:#0284c7;"></i>Parent School</h6></div>
        <div class="card-body">
          <div style="font-size:17px;font-weight:800;color:#111111;margin-bottom:4px;"><?= esc($parent['name']) ?></div>
          <div style="font-size:14px;color:#000;margin-bottom:12px;"><?= esc($parent['email']) ?></div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= base_url('admin/schools/view/'.$parent['id']) ?>" style="background:#e0f2fe;color:#0284c7;border-radius:10px;padding:7px 14px;font-size:14px;font-weight:700;text-decoration:none;"><i class="ri-eye-line"></i> School Detail</a>
            <a href="<?= base_url('admin/subscriptions?tenant_id='.$parent['id']) ?>" style="background:#e0f2fe;color:#0369a1;border-radius:10px;padding:7px 14px;font-size:14px;font-weight:700;text-decoration:none;"><i class="ri-vip-crown-line"></i> Subscription</a>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<style>@media(max-width:960px){.view-grid{grid-template-columns:1fr!important;}}</style>
<?= $this->endSection() ?>
