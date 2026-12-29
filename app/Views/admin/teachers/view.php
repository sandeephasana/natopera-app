<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
  // V5.7.009 — Teacher profile redesigned in the Staff / Student 360 style.
  // Keeps every earlier feature (back link, edit, activate/deactivate, profile
  // details, about, certifications, KPIs, weekly schedule) and adds the ⋮ menu:
  // send login credentials, message, delete (same dialog/service as the list).
  $tid    = (int) $teacher['id'];
  $tname  = trim($teacher['first_name'] . ' ' . $teacher['last_name']);
  $active = ($teacher['status'] ?? '') === 'active';
  $derived = (new \App\Services\ClassTeacherService())->deriveRole($teacher['role'] ?? null, $teacher['designation'] ?? null);
  $roleLbl = !empty($teacher['designation']) ? $teacher['designation'] : ($teacher['role'] === 'asst_teacher' ? 'Asst. Teacher' : 'Teacher');
  $roleCls = ['lead' => 'r-lead', 'assistant' => 'r-asst', 'teacher' => 'r-teacher'][$derived] ?? 'r-teacher';

  $av = $teacher['avatar'] ?? $teacher['profile_pic'] ?? '';
  $avHtml = ($av && is_file(FCPATH . ltrim($av, '/')))
      ? '<img src="' . esc(base_url($av), 'attr') . '" alt="">'
      : esc(strtoupper(mb_substr($teacher['first_name'] ?? '?', 0, 1) . mb_substr($teacher['last_name'] ?? '', 0, 1)));

  // classes + their role on each
  $myRole = function (array $c) use ($tid) {
      if ((int) ($c['teacher_id'] ?? 0) === $tid) return 'lead';
      return ($c['my_role'] ?? '') === 'assistant' ? 'assistant' : (($c['my_role'] ?? '') === 'lead' ? 'lead' : 'teacher');
  };
  $activeCls = count(array_filter($schedule, fn ($c) => $c['status'] === 'active'));
  $totalStu  = array_sum(array_map('intval', array_column($schedule, 'enrolled')));
  $leads     = count(array_filter($schedule, fn ($c) => $myRole($c) === 'lead'));
  $weekMin   = 0;
  $allDays = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];
  $byDay = [];
  foreach ($schedule as $cls) {
      $days = $cls['schedule_day'] ? array_filter(array_map('trim', explode(',', strtolower($cls['schedule_day'])))) : [];
      foreach ($days as $d) {
          $d = substr($d, 0, 3);
          if (!isset($allDays[$d])) continue;
          $byDay[$d][] = $cls;
          if (!empty($cls['start_time']) && !empty($cls['end_time'])) {
              $m = (strtotime($cls['end_time']) - strtotime($cls['start_time'])) / 60;
              if ($m > 0) $weekMin += $m;
          }
      }
  }
  $todayKey = strtolower(date('D'));
  $weekHrs  = $weekMin ? rtrim(rtrim(number_format($weekMin / 60, 1), '0'), '.') : '0';
  $fmtT = fn ($t) => $t ? date('g:i A', strtotime($t)) : '';

  $phone = !empty($teacher['phone']) ? format_phone($teacher['phone'], $teacher['phone_country_code'] ?? null, false) : '';
  $details = array_filter([
      'Email'      => $teacher['email'] ?? '',
      'Phone'      => $phone,
      'Gender'     => !empty($teacher['gender']) ? ucfirst($teacher['gender']) : '',
      'Date of birth' => !empty($teacher['dob']) ? date('M j, Y', strtotime($teacher['dob'])) : '',
      'City'       => $teacher['city'] ?? '',
      'Address'    => $teacher['address'] ?? '',
      'Emergency contact' => $teacher['emergency_contact'] ?? '',
      'Joined'     => !empty($teacher['created_at']) ? date('M j, Y', strtotime($teacher['created_at'])) : '',
      'Last login' => !empty($teacher['last_login_at']) ? date('M j, Y g:i A', strtotime($teacher['last_login_at'])) : 'Never',
  ], fn ($v) => $v !== '' && $v !== null);
?>
<style>
.tp{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:16px 20px 70px;color:var(--text-primary);}
.tp-card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);margin-bottom:14px;overflow:hidden;}
.tp-hd{padding:12px 16px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;gap:10px;}
.tp-hd h2{margin:0;font-size:16.5px;font-weight:900;display:flex;align-items:center;gap:8px;}
.tp-hd h2 i{color:var(--accent-text);font-size:18px;}
.tp-hd small{font-size:13.5px;color:var(--text-secondary);font-weight:700;}
.tp-bd{padding:14px 16px;}
/* hero */
.tp-hero{padding:14px 16px;display:flex;align-items:center;gap:14px;flex-wrap:wrap;}
.tp-crumb{flex:1 1 100%;margin:-2px 0 2px;}
.tp-crumb a{font-size:14.5px;font-weight:800;color:var(--accent-text);text-decoration:none;display:inline-flex;align-items:center;gap:4px;}
.tp-ava{position:relative;width:64px;height:64px;border-radius:18px;flex:0 0 auto;background:linear-gradient(135deg,#e0f2fe,#dbeafe);color:#0369a1;display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:900;}
.tp-ava img{width:100%;height:100%;object-fit:cover;border-radius:18px;}
.tp-dot{position:absolute;right:-3px;bottom:-3px;width:16px;height:16px;border-radius:50%;border:3px solid var(--card-surface,#fff);background:#10b981;}
.tp-dot.off{background:#ef4444;}
.tp-who{flex:1 1 240px;min-width:0;}
.tp-name{margin:0;font-size:24px;font-weight:900;line-height:1.15;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.tp-tags{display:flex;gap:6px;flex-wrap:wrap;margin-top:5px;}
.tp-tag{border-radius:999px;padding:2px 10px;font-size:13px;font-weight:800;white-space:nowrap;}
.r-lead{background:#fef3c7;color:#92400e;} .r-teacher{background:#e0f2fe;color:#0369a1;} .r-asst{background:#f1f5f9;color:#334155;}
.s-on{background:#d1fae5;color:#065f46;} .s-off{background:#fee2e2;color:#991b1b;}
.tp-sub{font-size:14.5px;color:var(--text-secondary);margin-top:4px;}
.tp-acts{display:flex;gap:6px;align-items:center;}
.tp-btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-body);border-radius:10px;padding:8px 13px;font:inherit;font-size:14.5px;font-weight:800;cursor:pointer;text-decoration:none;white-space:nowrap;}
.tp-btn:hover{border-color:var(--accent);color:var(--accent-text);background:var(--hover-surface);}
.tp-btn i{font-size:16px;}
.tp-btn-primary{background:var(--accent-grad);color:#fff;border-color:transparent;}
.tp-btn-primary:hover{color:#fff;background:var(--accent-grad);}
.tp-btn-danger{background:#dc2626;color:#fff;border-color:#dc2626;}
.tp-btn-danger:hover{background:#b91c1c;color:#fff;border-color:#b91c1c;}
.tp-btn[disabled]{opacity:.55;pointer-events:none;}
.tp-ib{width:38px;height:38px;padding:0;justify-content:center;font-size:18px;}
.tp-ib[aria-expanded="true"]{border-color:var(--accent);color:var(--accent-text);}
.tp-menu{display:none;position:fixed;z-index:1500;min-width:240px;background:var(--card-surface,#fff);border:1px solid var(--border-default);border-radius:13px;box-shadow:var(--shadow-card-lg,0 12px 34px rgba(0,0,0,.16));padding:5px;}
.tp-menu.open{display:block;}
.tp-menu a,.tp-menu button{display:flex;align-items:center;gap:9px;width:100%;padding:9px 11px;border:0;background:none;font:inherit;font-size:14.5px;font-weight:700;color:var(--text-body);text-align:left;cursor:pointer;border-radius:8px;text-decoration:none;white-space:nowrap;}
.tp-menu a:hover,.tp-menu button:hover,.tp-menu a:focus-visible,.tp-menu button:focus-visible{background:var(--hover-surface);color:var(--accent-text);outline:0;}
.tp-menu i{font-size:17px;}
.tp-menu hr{margin:4px 6px;border:0;border-top:1px solid var(--border-subtle);}
.tp-menu form{margin:0;}
.tp-menu .ok{color:#047857;} .tp-menu .warn{color:#b45309;}
.tp-menu .danger{color:#b91c1c;} .tp-menu .danger:hover{background:#fef2f2;color:#dc2626;}
.tp-flash{border-radius:12px;padding:10px 14px;margin-bottom:12px;font-size:15px;display:flex;align-items:center;gap:8px;font-weight:600;}
/* KPIs */
.tp-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px;}
.tp-kpi{--t:#0369a1;--tb:#e0f2fe;display:flex;align-items:center;gap:10px;background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:10px 12px;box-shadow:var(--shadow-card);min-width:0;text-decoration:none;color:inherit;}
a.tp-kpi:hover{border-color:var(--t);color:inherit;}
.tp-kpi-ic{width:36px;height:36px;border-radius:10px;background:var(--tb);color:var(--t);display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 auto;}
.tp-kpi-v{display:block;font-size:20px;font-weight:900;color:var(--t);line-height:1.1;}
.tp-kpi-l{display:block;font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.k-blue{--t:#0369a1;--tb:#e0f2fe;} .k-royal{--t:#1d4ed8;--tb:#dbeafe;} .k-amber{--t:#b45309;--tb:#fef3c7;} .k-green{--t:#047857;--tb:#d1fae5;}
/* layout */
.tp-grid{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:14px;align-items:start;}
/* week */
.tp-week{display:flex;flex-direction:column;gap:8px;}
.tp-day{border:1px solid var(--border-subtle);border-radius:12px;padding:8px 10px;background:var(--bg-card-3,#f8fafc);min-width:0;display:flex;gap:12px;align-items:flex-start;}
.tp-day.is-empty{display:none;}
.tp-day > div{flex:1;min-width:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:6px;}
.tp-off{margin-top:8px;font-size:13.5px;color:var(--text-secondary);}
.tp-day.today{border-color:var(--accent);box-shadow:0 0 0 1px var(--accent) inset;}
.tp-day h3{flex:0 0 52px;margin:6px 0 0;font-size:13px;font-weight:900;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);}
.tp-day h3 small{display:block;font-size:11px;color:var(--accent-text);letter-spacing:.3px;}
.tp-day.today h3{color:var(--accent-text);}
.tp-slot{display:block;background:var(--card-surface);border:1px solid var(--border-default);border-left:3px solid #0ea5e9;border-radius:8px;padding:6px 9px;min-width:0;text-decoration:none;color:inherit;}
.tp-slot:hover{border-color:var(--accent);}
.tp-slot.lead{border-left-color:#d97706;}
.tp-slot b{display:block;font-size:13.5px;font-weight:800;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.tp-slot span{font-size:12.5px;color:var(--text-secondary);white-space:nowrap;}
.tp-day-empty{font-size:12.5px;color:var(--text-secondary);opacity:.7;}
/* class list */
.tp-cls{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1.2fr) 90px 90px 36px;gap:12px;align-items:center;padding:10px 16px;border-bottom:1px solid var(--border-subtle);text-decoration:none;color:inherit;}
.tp-cls a.tp-cls-n{display:block;color:inherit;text-decoration:none;}
.tp-cls a.tp-cls-n:hover{color:var(--accent-text);}
.tp-rm{width:34px;height:34px;font-size:17px;color:#b91c1c;}
.tp-rm:hover{background:#fef2f2;border-color:#fca5a5;color:#dc2626;}
.tp-cls:last-child{border-bottom:0;}
.tp-cls:hover{background:var(--hover-surface);color:inherit;}
.tp-cls-n{font-size:15.5px;font-weight:800;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.tp-cls-m{font-size:13.5px;color:var(--text-secondary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.tp-cls-s{font-size:14px;font-weight:800;text-align:right;white-space:nowrap;}
.tp-empty{padding:30px 16px;text-align:center;color:var(--text-secondary);font-size:15px;}
.tp-empty i{font-size:34px;display:block;opacity:.45;margin-bottom:6px;}
/* side */
.tp-dl{margin:0;}
.tp-dl > div{display:flex;justify-content:space-between;gap:12px;padding:9px 16px;border-bottom:1px solid var(--border-subtle);font-size:14.5px;}
.tp-dl > div:last-child{border-bottom:0;}
.tp-dl dt{font-weight:700;color:var(--text-secondary);flex:0 0 auto;}
.tp-dl dd{margin:0;font-weight:700;text-align:right;min-width:0;overflow-wrap:anywhere;}
.tp-dl a{color:inherit;text-decoration:none;} .tp-dl a:hover{color:var(--accent-text);}
.tp-text{font-size:15px;line-height:1.65;color:var(--text-body);}
@media(max-width:980px){ .tp-grid{grid-template-columns:1fr;} .tp-kpis{grid-template-columns:repeat(2,minmax(0,1fr));} }
@media(max-width:640px){
  .tp{padding:12px 0 70px;}
  .tp-hero{padding:12px;gap:10px;}
  .tp-ava{width:52px;height:52px;font-size:20px;border-radius:14px;}
  .tp-ava img{border-radius:14px;}
  .tp-name{font-size:20px;}
  .tp-acts{flex:1 1 100%;}
  .tp-acts .tp-btn-primary{flex:1;justify-content:center;}
  .tp-kpis{gap:8px;}
  .tp-kpi-ic{display:none;}
  .tp-day{gap:8px;padding:8px;}
  .tp-day h3{flex-basis:40px;}
  .tp-day > div{grid-template-columns:1fr;}
  .tp-cls{grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"n x" "m m" "r s";gap:4px 10px;padding:10px 12px;}
  .tp-cls > :nth-child(1){grid-area:n;} .tp-cls > :nth-child(2){grid-area:m;white-space:normal;} .tp-cls > :nth-child(3){grid-area:r;} .tp-cls > :nth-child(4){grid-area:s;} .tp-cls > :nth-child(5){grid-area:x;align-self:start;}
  .tp-hd,.tp-bd{padding-left:12px;padding-right:12px;}
  .tp-dl > div{padding:9px 12px;}
}
/* dialogs (same as staff list) */
.tl-ov{display:none;position:fixed;inset:0;background:rgba(12,13,16,.55);z-index:2000;align-items:center;justify-content:center;padding:18px;}
.tl-ov.open{display:flex;}
.tl-dlg{background:var(--card-surface,#fff);border-radius:18px;max-width:480px;width:100%;box-shadow:0 24px 70px rgba(0,0,0,.3);overflow:hidden;max-height:90vh;display:flex;flex-direction:column;}
.tl-dlg-hd{padding:16px 20px 6px;display:flex;align-items:flex-start;gap:12px;}
.tl-dlg-ic{width:42px;height:42px;border-radius:12px;background:#fee2e2;color:#b91c1c;display:flex;align-items:center;justify-content:center;font-size:21px;flex:0 0 auto;}
.tl-dlg h3{margin:0;font-size:18.5px;font-weight:900;color:var(--text-primary);}
.tl-dlg-bd{padding:6px 20px 14px;font-size:15px;color:var(--text-body);overflow-y:auto;}
.tl-dlg-bd p{margin:6px 0;}
.tl-dcls{list-style:none;margin:10px 0;padding:0;border:1px solid var(--border-subtle);border-radius:12px;overflow:hidden;}
.tl-dcls li{padding:9px 12px;border-bottom:1px solid var(--border-subtle);font-size:14.5px;}
.tl-dcls li:last-child{border-bottom:0;}
.tl-dcls small{display:block;color:var(--text-secondary);font-size:13px;margin-top:1px;}
.tl-dcls .lead{color:#b45309;font-weight:800;}
.tl-dnote{background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;padding:9px 12px;font-size:14px;margin-top:10px;}
.tl-dlg-ft{padding:12px 20px 16px;display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;border-top:1px solid var(--border-subtle);}
.tl-dlg-ft .tp-btn{min-width:110px;justify-content:center;}
.tl-toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%) translateY(20px);background:#065f46;color:#fff;padding:12px 18px;border-radius:12px;font-size:15px;font-weight:700;z-index:2100;opacity:0;transition:.25s;pointer-events:none;box-shadow:0 12px 34px rgba(0,0,0,.3);max-width:calc(100vw - 32px);}
.tl-toast.show{opacity:1;transform:translateX(-50%) translateY(0);}
@media(max-width:640px){.tl-dlg-ft .tp-btn{flex:1;}}
</style>

<div class="tp">
  <section class="tp-card">
    <div class="tp-hero">
      <div class="tp-crumb"><a data-back href="<?= base_url('admin/teachers') ?>"><i class="ri-arrow-left-line"></i> Staff</a></div>
      <div class="tp-ava"><?= $avHtml ?><span class="tp-dot <?= $active ? '' : 'off' ?>" title="<?= $active ? 'Active' : 'Inactive' ?>"></span></div>
      <div class="tp-who">
        <h1 class="tp-name"><?= esc($tname) ?> <?= function_exists('help_page_key') ? help_button(help_page_key()) : '' ?></h1>
        <div class="tp-tags">
          <span class="tp-tag <?= $roleCls ?>"><?= esc($roleLbl) ?></span>
          <span class="tp-tag <?= $active ? 's-on' : 's-off' ?>"><?= $active ? 'Active' : esc(ucfirst($teacher['status'] ?? 'inactive')) ?></span>
        </div>
        <?php $sub = array_filter([
            $teacher['specialization'] ?? '',
            isset($teacher['experience_years']) && $teacher['experience_years'] !== null && $teacher['experience_years'] !== '' ? (int) $teacher['experience_years'] . ' yr' . ((int) $teacher['experience_years'] === 1 ? '' : 's') . ' experience' : '',
        ]); ?>
        <?php if ($sub): ?><div class="tp-sub"><?= esc(implode(' · ', $sub)) ?></div><?php endif; ?>
      </div>
      <div class="tp-acts">
        <?php if (!empty($canAssign)): ?>
          <button type="button" class="tp-btn tp-btn-primary" id="tpAssignBtn" onclick="tpAssignOpen()" <?= $active ? '' : 'disabled title="Activate this teacher to assign classes"' ?>><i class="ri-add-line"></i> Assign class</button>
        <?php else: ?>
          <a href="<?= base_url('admin/teachers/edit/' . $tid) ?>" class="tp-btn tp-btn-primary"><i class="ri-edit-line"></i> Edit profile</a>
        <?php endif; ?>
        <button type="button" class="tp-btn tp-ib" id="tpMoreBtn" aria-haspopup="true" aria-expanded="false" aria-label="More actions" title="More actions" onclick="tpMenu(event)"><i class="ri-more-2-fill"></i></button>
        <div class="tp-menu" id="tpMenu" role="menu">
          <?php if (!empty($canAssign)): ?><a role="menuitem" href="<?= base_url('admin/teachers/edit/' . $tid) ?>"><i class="ri-edit-line"></i> Edit profile</a><?php endif; ?>
          <button type="button" role="menuitem" onclick='tpCloseMenu();sendCreds(<?= $tid ?>, <?= json_encode($tname) ?>, <?= json_encode($teacher['email'] ?? '') ?>)'><i class="ri-mail-send-line"></i> Send login credentials</button>
          <a role="menuitem" href="<?= base_url('admin/messages?compose=1&to_id=' . $tid . '&to_type=user&to_name=' . urlencode($tname)) ?>"><i class="ri-message-3-line"></i> Message</a>
          <?php if (!empty($teacher['email'])): ?><a role="menuitem" href="mailto:<?= esc($teacher['email'], 'attr') ?>"><i class="ri-mail-line"></i> Email</a><?php endif; ?>
          <?php if (!empty($teacher['phone'])): ?><a role="menuitem" href="tel:<?= esc(preg_replace('/[^0-9+]/', '', (string) $teacher['phone']), 'attr') ?>"><i class="ri-phone-line"></i> Call</a><?php endif; ?>
          <hr>
          <form method="POST" action="<?= base_url('admin/teachers/toggle/' . $tid) ?>"><?= csrf_field() ?>
            <button type="submit" role="menuitem" class="<?= $active ? 'warn' : 'ok' ?>" onclick="return confirm('<?= $active ? 'Deactivate' : 'Activate' ?> this teacher?')"><i class="ri-<?= $active ? 'user-unfollow' : 'user-follow' ?>-line"></i> <?= $active ? 'Deactivate' : 'Activate' ?></button>
          </form>
          <?php if (!empty($canDelete) && empty($isSelf)): ?>
          <button type="button" role="menuitem" class="danger" onclick="tpCloseMenu();tlDelete(<?= $tid ?>)"><i class="ri-delete-bin-line"></i> Delete teacher</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <?php foreach (['success' => ['#d1fae5', '#065f46', 'ri-checkbox-circle-line'], 'error' => ['#fee2e2', '#b91c1c', 'ri-error-warning-line']] as $k => $st): if (session()->getFlashdata($k)): ?>
    <div class="tp-flash" style="background:<?= $st[0] ?>;color:<?= $st[1] ?>;"><i class="<?= $st[2] ?>"></i><?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <div class="tp-kpis">
    <a class="tp-kpi k-blue" href="#tpClasses"><span class="tp-kpi-ic"><i class="ri-book-open-line"></i></span><span><span class="tp-kpi-v"><?= $activeCls ?></span><span class="tp-kpi-l">Active classes</span></span></a>
    <a class="tp-kpi k-amber" href="#tpClasses"><span class="tp-kpi-ic"><i class="ri-star-line"></i></span><span><span class="tp-kpi-v"><?= $leads ?></span><span class="tp-kpi-l">Leading</span></span></a>
    <a class="tp-kpi k-royal" href="#tpClasses"><span class="tp-kpi-ic"><i class="ri-user-heart-line"></i></span><span><span class="tp-kpi-v"><?= $totalStu ?></span><span class="tp-kpi-l">Students</span></span></a>
    <a class="tp-kpi k-green" href="#tpWeek"><span class="tp-kpi-ic"><i class="ri-time-line"></i></span><span><span class="tp-kpi-v"><?= $weekHrs ?> h</span><span class="tp-kpi-l">Teaching / week</span></span></a>
  </div>

  <div class="tp-grid">
    <div>
      <section class="tp-card" id="tpWeek">
        <div class="tp-hd"><h2><i class="ri-calendar-line"></i> Weekly schedule</h2><small><?= count($byDay) ?> teaching day<?= count($byDay) === 1 ? '' : 's' ?></small></div>
        <div class="tp-bd">
          <?php if (!$byDay): ?>
            <div class="tp-empty"><i class="ri-calendar-2-line"></i>No weekly classes scheduled.</div>
          <?php else: ?>
          <div class="tp-week">
            <?php foreach ($allDays as $key => $label): $list = $byDay[$key] ?? []; ?>
            <div class="tp-day <?= $key === $todayKey ? 'today' : '' ?> <?= $list ? '' : 'is-empty' ?>">
              <h3><?= substr($label, 0, 3) ?><?php if ($key === $todayKey): ?><small>Today</small><?php endif; ?></h3>
              <div>
                <?php foreach ($list as $cls): $r = $myRole($cls); ?>
                  <a class="tp-slot <?= $r === 'lead' ? 'lead' : '' ?>" href="<?= base_url('admin/classes/view/' . $cls['id']) ?>" title="<?= esc($cls['name'], 'attr') ?>">
                    <b><?= esc($cls['name']) ?></b>
                    <span><?= esc(trim($fmtT($cls['start_time']) . ($cls['end_time'] ? ' – ' . $fmtT($cls['end_time']) : ''))) ?: 'Time not set' ?></span>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php $off = array_values(array_diff_key($allDays, $byDay)); if ($off): ?>
            <div class="tp-off"><i class="ri-cup-line"></i> Not teaching: <?= esc(implode(', ', array_map(fn ($d) => substr($d, 0, 3), $off))) ?></div>
          <?php endif; ?>
          <?php endif; ?>
        </div>
      </section>

      <section class="tp-card" id="tpClasses">
        <div class="tp-hd"><h2><i class="ri-book-open-line"></i> Classes</h2>
          <span style="display:flex;align-items:center;gap:10px;"><small><?= count($schedule) ?> active</small>
          <?php if (!empty($canAssign) && $active): ?><button type="button" class="tp-btn" style="padding:5px 10px;font-size:13.5px;" onclick="tpAssignOpen()"><i class="ri-add-line"></i> Assign</button><?php endif; ?></span>
        </div>
        <?php if (!$schedule): ?>
          <div class="tp-empty"><i class="ri-book-2-line"></i>No classes assigned yet.<?php if (!empty($canAssign) && $active): ?><div style="margin-top:10px;"><button type="button" class="tp-btn tp-btn-primary" onclick="tpAssignOpen()"><i class="ri-add-line"></i> Assign a class</button></div><?php endif; ?></div>
        <?php else: foreach ($schedule as $cls): $r = $myRole($cls);
            $days = $cls['schedule_day'] ? implode(', ', array_map(fn ($d) => ucfirst(substr(trim($d), 0, 3)), explode(',', $cls['schedule_day']))) : ''; ?>
          <div class="tp-cls" data-cid="<?= (int) $cls['id'] ?>">
            <div style="min-width:0;"><a class="tp-cls-n" href="<?= base_url('admin/classes/view/' . $cls['id']) ?>"><?= esc($cls['name']) ?></a></div>
            <div class="tp-cls-m"><?= esc(implode(' · ', array_filter([$days, $fmtT($cls['start_time']), $cls['location_name'] ?? '', $cls['semester_name'] ?? '']))) ?: '—' ?></div>
            <div><span class="tp-tag <?= $r === 'lead' ? 'r-lead' : ($r === 'assistant' ? 'r-asst' : 'r-teacher') ?>"><?= $r === 'lead' ? 'Lead' : ($r === 'assistant' ? 'Assistant' : 'Teacher') ?></span></div>
            <div class="tp-cls-s"><?= (int) $cls['enrolled'] ?> student<?= (int) $cls['enrolled'] === 1 ? '' : 's' ?></div>
            <div class="tp-cls-x"><?php if (!empty($canAssign)): ?><button type="button" class="tp-btn tp-ib tp-rm" title="Remove from this class" aria-label="Remove <?= esc($tname, 'attr') ?> from <?= esc($cls['name'], 'attr') ?>" data-cid="<?= (int) $cls['id'] ?>" data-cname="<?= esc($cls['name'], 'attr') ?>" data-lead="<?= $r === 'lead' ? '1' : '0' ?>" onclick="tpRemoveOpen(this)"><i class="ri-close-line"></i></button><?php endif; ?></div>
          </div>
        <?php endforeach; endif; ?>
      </section>
    </div>

    <aside>
      <section class="tp-card">
        <div class="tp-hd"><h2><i class="ri-profile-line"></i> Profile</h2><a href="<?= base_url('admin/teachers/edit/' . $tid) ?>" class="tp-btn" style="padding:5px 10px;font-size:13.5px;"><i class="ri-edit-line"></i> Edit</a></div>
        <dl class="tp-dl">
          <?php foreach ($details as $lbl => $val): ?>
            <div><dt><?= esc($lbl) ?></dt><dd>
              <?php if ($lbl === 'Email'): ?><a href="mailto:<?= esc($val, 'attr') ?>"><?= esc($val) ?></a>
              <?php elseif ($lbl === 'Phone'): ?><a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', (string) $teacher['phone']), 'attr') ?>"><?= esc($val) ?></a>
              <?php else: ?><?= esc($val) ?><?php endif; ?>
            </dd></div>
          <?php endforeach; ?>
        </dl>
      </section>

      <?php if (!empty($teacher['bio'])): ?>
      <section class="tp-card">
        <div class="tp-hd"><h2><i class="ri-file-user-line"></i> About</h2></div>
        <div class="tp-bd tp-text"><?= nl2br(esc($teacher['bio'])) ?></div>
      </section>
      <?php endif; ?>

      <?php if (!empty($teacher['certifications'])): ?>
      <section class="tp-card">
        <div class="tp-hd"><h2><i class="ri-award-line"></i> Certifications</h2></div>
        <div class="tp-bd tp-text"><?= nl2br(esc($teacher['certifications'])) ?></div>
      </section>
      <?php endif; ?>
    </aside>
  </div>
</div>

<?php if (!empty($canAssign)): ?>
<!-- V5.7.016 — Assign class -->
<style>
.ta-dlg{max-width:560px;}
.ta-search{display:flex;align-items:center;gap:8px;border:1px solid var(--border-default);border-radius:11px;padding:0 12px;height:42px;margin:4px 0 10px;background:var(--card-surface);}
.ta-search i{color:var(--text-secondary);}
.ta-search input{border:0;outline:0;background:transparent;font:inherit;font-size:15px;width:100%;color:var(--text-primary);}
.ta-list{list-style:none;margin:0;padding:0;border:1px solid var(--border-subtle);border-radius:12px;max-height:50vh;overflow-y:auto;}
.ta-list li{display:flex;align-items:center;gap:10px;padding:9px 12px;border-bottom:1px solid var(--border-subtle);}
.ta-list li:last-child{border-bottom:0;}
.ta-list li[hidden]{display:none;}
.ta-list .ta-m{flex:1;min-width:0;}
.ta-list b{display:block;font-size:15px;font-weight:800;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.ta-list small{display:block;font-size:13px;color:var(--text-secondary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.ta-list .tp-btn{padding:6px 11px;font-size:13.5px;flex:0 0 auto;}
.ta-none{padding:18px;text-align:center;color:var(--text-secondary);font-size:14.5px;}
.ta-role{background:#f8fafc;border:1px solid var(--border-subtle);border-radius:10px;padding:8px 11px;font-size:13.5px;color:var(--text-secondary);margin-top:10px;}
</style>
<div class="tl-ov" id="taOv" role="dialog" aria-modal="true" aria-labelledby="taTitle">
  <div class="tl-dlg ta-dlg">
    <div class="tl-dlg-hd">
      <span class="tl-dlg-ic" style="background:#e0f2fe;color:#0369a1;"><i class="ri-book-open-line"></i></span>
      <div style="min-width:0;"><h3 id="taTitle">Assign a class</h3><p style="margin:2px 0 0;font-size:14px;color:var(--text-secondary);">Add <?= esc($tname) ?> to a class teaching team.</p></div>
    </div>
    <div class="tl-dlg-bd">
      <?php if (!$assignClasses): ?>
        <div class="ta-none">There are no other active classes to assign — <?= esc($tname) ?> is already on every active class.</div>
      <?php else: ?>
        <label class="ta-search"><i class="ri-search-line"></i><input type="search" id="taQ" placeholder="Search class, day, studio or semester" aria-label="Search classes"></label>
        <ul class="ta-list" id="taList">
          <?php foreach ($assignClasses as $c):
              $cDays = $c['schedule_day'] ? implode(', ', array_map(fn ($d) => ucfirst(substr(trim($d), 0, 3)), explode(',', $c['schedule_day']))) : '';
              $cMeta = implode(' · ', array_filter([$cDays, $fmtT($c['start_time'] ?? null), $c['location_name'] ?? '', $c['semester_name'] ?? '']));
              $cLead = trim((string) ($c['lead_name'] ?? '')); ?>
            <li data-hay="<?= esc(strtolower($c['name'] . ' ' . $cMeta . ' ' . $cLead), 'attr') ?>">
              <div class="ta-m"><b title="<?= esc($c['name'], 'attr') ?>"><?= esc($c['name']) ?></b>
                <small><?= esc($cMeta ?: '—') ?></small>
                <small><?= $cLead !== '' ? 'Lead: ' . esc($cLead) : 'No teacher yet' ?> · <?= (int) $c['enrolled'] ?> student<?= (int) $c['enrolled'] === 1 ? '' : 's' ?></small></div>
              <button type="button" class="tp-btn tp-btn-primary" onclick="tpAssign(<?= (int) $c['id'] ?>, this)"><i class="ri-add-line"></i> Assign</button>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="ta-none" id="taNoMatch" hidden>No class matches your search.</div>
        <div class="ta-role"><i class="ri-information-line"></i> They join as <b><?= esc(\App\Services\ClassTeacherService::ROLE_LABEL[$derived] ?? 'Teacher') ?></b> (from their staff role). A class keeps one lead — change the team on the class page.</div>
      <?php endif; ?>
    </div>
    <div class="tl-dlg-ft"><button type="button" class="tp-btn" onclick="tpAssignClose()">Close</button></div>
  </div>
</div>

<!-- V5.7.016 — Remove from class -->
<div class="tl-ov" id="trOv" role="dialog" aria-modal="true" aria-labelledby="trTitle">
  <div class="tl-dlg">
    <div class="tl-dlg-hd">
      <span class="tl-dlg-ic"><i class="ri-user-unfollow-line"></i></span>
      <div style="min-width:0;"><h3 id="trTitle">Remove from class?</h3></div>
    </div>
    <div class="tl-dlg-bd" id="trBody"></div>
    <div class="tl-dlg-ft">
      <button type="button" class="tp-btn" id="trNo" onclick="tpRemoveClose()">No</button>
      <button type="button" class="tp-btn tp-btn-danger" id="trYes">Yes, remove</button>
    </div>
  </div>
</div>
<script>
(function(){
  var NAME = <?= json_encode($tname) ?>, TID = <?= $tid ?>, rmId = null;
  function post(url, data){
    var meta = document.querySelector('meta[name="csrf-token"]'), fd = new FormData();
    Object.keys(data).forEach(function(k){ fd.append(k, data[k]); });
    if (meta) fd.append(meta.dataset.name, meta.content);
    return fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function(r){ return r.json(); }).then(function(d){
      if (d.csrf && meta) { meta.content = d.csrf; document.querySelectorAll('input[name="' + meta.dataset.name + '"]').forEach(function(i){ i.value = d.csrf; }); }
      return d;
    });
  }
  window.tpAssignOpen = function(){ tpCloseMenu(); var o = document.getElementById('taOv'); o.classList.add('open'); var q = document.getElementById('taQ'); if (q) { q.value = ''; filter(); setTimeout(function(){ q.focus(); }, 30); } };
  window.tpAssignClose = function(){ document.getElementById('taOv').classList.remove('open'); };
  function filter(){
    var q = document.getElementById('taQ'); if (!q) return;
    var t = q.value.trim().toLowerCase(), n = 0;
    document.querySelectorAll('#taList li').forEach(function(li){ var ok = !t || li.dataset.hay.indexOf(t) !== -1; li.hidden = !ok; if (ok) n++; });
    document.getElementById('taNoMatch').hidden = n > 0;
  }
  var qi = document.getElementById('taQ'); if (qi) qi.addEventListener('input', filter);
  window.tpAssign = function(cid, btn){
    btn.disabled = true; btn.textContent = 'Assigning…';
    post('<?= base_url('admin/teachers/assign-class/' . $tid) ?>', { class_id: cid }).then(function(d){
      if (d.ok) { location.reload(); return; }
      btn.disabled = false; btn.innerHTML = '<i class="ri-add-line"></i> Assign'; tlToast(d.msg || 'Could not assign the class.', false);
    }).catch(function(){ btn.disabled = false; btn.innerHTML = '<i class="ri-add-line"></i> Assign'; tlToast('Could not assign the class. Please try again.', false); });
  };
  window.tpRemoveOpen = function(b){
    rmId = +b.dataset.cid;
    var esc = function(s){ return String(s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
    document.getElementById('trBody').innerHTML = '<p>Remove <b>' + esc(NAME) + '</b> from <b>' + esc(b.dataset.cname) + '</b>?</p>'
      + (b.dataset.lead === '1' ? '<p>They are the main teacher of this class — the next team member takes over. If nobody else is on the team, the class will have no teacher until you assign one.</p>' : '')
      + '<div class="tl-dnote"><i class="ri-information-line"></i> Only the assignment is removed. The class, its students, attendance and invoices are kept.</div>';
    var y = document.getElementById('trYes'); y.disabled = false; y.textContent = 'Yes, remove';
    document.getElementById('trOv').classList.add('open'); document.getElementById('trNo').focus();
  };
  window.tpRemoveClose = function(){ document.getElementById('trOv').classList.remove('open'); rmId = null; };
  document.getElementById('trYes').addEventListener('click', function(){
    if (!rmId) return; var y = this; y.disabled = true; y.textContent = 'Removing…';
    post('<?= base_url('admin/teachers/remove-class/' . $tid) ?>', { class_id: rmId }).then(function(d){
      if (d.ok) { location.reload(); return; }
      tpRemoveClose(); tlToast(d.msg || 'Could not remove the class.', false);
    }).catch(function(){ tpRemoveClose(); tlToast('Could not remove the class. Please try again.', false); });
  });
  ['taOv', 'trOv'].forEach(function(id){ document.getElementById(id).addEventListener('click', function(e){ if (e.target === this) this.classList.remove('open'); }); });
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape') { tpAssignClose(); tpRemoveClose(); } });
})();
</script>
<?php endif; ?>

<!-- Delete teacher confirmation (same flow + service as the staff list) -->
<div class="tl-ov" id="tlDelOv" role="dialog" aria-modal="true" aria-labelledby="tlDelTitle">
  <div class="tl-dlg">
    <div class="tl-dlg-hd">
      <span class="tl-dlg-ic"><i class="ri-delete-bin-line"></i></span>
      <div style="min-width:0;"><h3 id="tlDelTitle">Delete teacher</h3></div>
    </div>
    <div class="tl-dlg-bd" id="tlDelBody"><p>Checking this teacher's classes…</p></div>
    <div class="tl-dlg-ft">
      <button type="button" class="tp-btn" id="tlDelNo">No</button>
      <button type="button" class="tp-btn tp-btn-danger" id="tlDelYes" disabled>Yes, delete</button>
    </div>
  </div>
</div>
<div class="tl-toast" id="tlToast" role="status" aria-live="polite"></div>

<!-- Send Credentials confirmation (V4.1.000) -->
<div id="credOverlay" style="display:none;position:fixed;inset:0;background:rgba(12, 13, 16,.6);z-index:2000;align-items:center;justify-content:center;padding:20px;">
  <div style="background:var(--card-surface,#fff);border-radius:16px;max-width:440px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,.3);overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border-subtle,#eee);display:flex;align-items:center;justify-content:space-between;gap:10px;">
      <h3 style="margin:0;font-size:17px;font-weight:900;display:flex;align-items:center;gap:8px;color:var(--text-primary,#111111);"><i class="ri-mail-send-line" style="color:#0284c7;"></i> Send Login Credentials</h3>
      <button type="button" onclick="closeCreds()" aria-label="Close" style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--text-secondary,#000);line-height:1;">&times;</button>
    </div>
    <form id="credForm" method="POST" action="">
      <?= csrf_field() ?>
      <div style="padding:18px 20px;">
        <div style="font-size:13px;font-weight:800;color:var(--text-secondary,#000);text-transform:uppercase;letter-spacing:.5px;">Teacher</div>
        <div id="credName" style="font-size:16.5px;font-weight:800;color:var(--text-primary,#111111);margin:3px 0 14px;"></div>
        <div style="font-size:13px;font-weight:800;color:var(--text-secondary,#000);text-transform:uppercase;letter-spacing:.5px;">Send credentials to</div>
        <input type="email" name="email" id="credEmail" required style="width:100%;box-sizing:border-box;margin-top:6px;padding:10px 12px;border:1.5px solid var(--border-field,#e5e7eb);border-radius:10px;font-size:15.5px;font-family:inherit;background:var(--bg-field,#fff);color:var(--text-primary,#111111);">
        <p id="credHint" style="font-size:13.5px;color:var(--text-secondary,#000);margin:7px 0 0;"></p>
        <div style="margin-top:14px;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:10px 12px;font-size:14px;color:#92400e;">
          <i class="ri-information-line"></i> A new temporary password will be generated and emailed. The teacher's current password stops working once the email is sent.
        </div>
      </div>
      <div style="padding:14px 20px;border-top:1px solid var(--border-subtle,#eee);display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;">
        <button type="button" onclick="closeCreds()" class="tp-btn">Cancel</button>
        <button type="submit" class="tp-btn tp-btn-primary"><i class="ri-mail-send-line"></i> Send Credentials</button>
      </div>
    </form>
  </div>
</div>

<script>
function sendCreds(id, name, email){
  var ov = document.getElementById('credOverlay');
  document.getElementById('credForm').action = '<?= base_url('admin/teachers/send-credentials') ?>/' + id;
  document.getElementById('credName').textContent = name || 'This teacher';
  var f = document.getElementById('credEmail'), hint = document.getElementById('credHint');
  f.value = email || '';
  if (email) { f.setAttribute('readonly', 'readonly'); f.style.background = 'var(--bg-card-2,#f9f9f9)'; hint.textContent = 'This is the address the teacher signs in with.'; }
  else { f.removeAttribute('readonly'); f.style.background = 'var(--bg-field,#fff)'; hint.textContent = 'Email address is required to send login credentials.'; }
  ov.style.display = 'flex';
  setTimeout(function(){ if (!email) f.focus(); }, 50);
}
function closeCreds(){ document.getElementById('credOverlay').style.display = 'none'; }
document.getElementById('credOverlay').addEventListener('click', function(e){ if (e.target === this) closeCreds(); });

/* ⋮ menu — fixed-positioned, follows its button on scroll */
var tpBtn = document.getElementById('tpMoreBtn'), tpM = document.getElementById('tpMenu');
function tpCloseMenu(){ tpM.classList.remove('open'); tpBtn.setAttribute('aria-expanded', 'false'); }
function tpPlace(){
  var r = tpBtn.getBoundingClientRect(), w = tpM.offsetWidth, h = tpM.offsetHeight;
  if (r.bottom < 0 || r.top > innerHeight) { tpCloseMenu(); return; }
  var left = Math.max(8, Math.min(r.right - w, innerWidth - w - 8));
  var top = r.bottom + 6; if (top + h > innerHeight - 8) top = Math.max(8, r.top - h - 6);
  tpM.style.left = left + 'px'; tpM.style.top = top + 'px';
}
function tpMenu(e){
  e.stopPropagation();
  if (tpM.classList.contains('open')) { tpCloseMenu(); return; }
  tpM.classList.add('open'); tpBtn.setAttribute('aria-expanded', 'true'); tpPlace();
  var first = tpM.querySelector('a,button'); if (first) first.focus({preventScroll:true});
}
document.addEventListener('click', function(e){ if (!e.target.closest('#tpMenu')) tpCloseMenu(); });
window.addEventListener('scroll', function(){ if (tpM.classList.contains('open')) tpPlace(); }, true);
window.addEventListener('resize', function(){ if (tpM.classList.contains('open')) tpPlace(); });
document.addEventListener('keydown', function(e){
  if (e.key === 'Escape') {
    if (document.getElementById('tlDelOv').classList.contains('open')) { tlCloseDel(); return; }
    if (document.getElementById('credOverlay').style.display === 'flex') { closeCreds(); return; }
    if (tpM.classList.contains('open')) { tpCloseMenu(); tpBtn.focus(); }
    return;
  }
  if (tpM.classList.contains('open') && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
    e.preventDefault();
    var it = Array.prototype.slice.call(tpM.querySelectorAll('a,button')), i = it.indexOf(document.activeElement);
    it[(i + (e.key === 'ArrowDown' ? 1 : -1) + it.length) % it.length].focus();
  }
});

/* Delete flow — same endpoints/dialog as admin/teachers; on success go back to the staff list */
var tlDelId = null, tlDelHasClasses = false;
function tlEsc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
function tlToast(msg, ok){ var t = document.getElementById('tlToast'); t.textContent = msg; t.style.background = ok === false ? '#b91c1c' : '#065f46'; t.classList.add('show'); clearTimeout(t._h); t._h = setTimeout(function(){ t.classList.remove('show'); }, 3600); }
function tlCloseDel(){ document.getElementById('tlDelOv').classList.remove('open'); tlDelId = null; }
async function tlDelete(id){
  var ov = document.getElementById('tlDelOv'), body = document.getElementById('tlDelBody'), yes = document.getElementById('tlDelYes'), no = document.getElementById('tlDelNo'), title = document.getElementById('tlDelTitle');
  tlDelId = id; tlDelHasClasses = false;
  title.textContent = 'Delete teacher'; body.innerHTML = '<p>Checking this teacher’s classes…</p>';
  yes.disabled = true; yes.textContent = 'Yes, delete'; no.textContent = 'No';
  ov.classList.add('open'); no.focus();
  try {
    var r = await fetch('<?= base_url('admin/teachers/delete-impact') ?>/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    var d = await r.json();
    if (!d.ok) { body.innerHTML = '<p>' + tlEsc(d.message || 'This teacher cannot be deleted.') + '</p>'; no.textContent = 'Close'; return; }
    var n = d.classes.length, name = tlEsc(d.name);
    if (n) {
      tlDelHasClasses = true;
      title.textContent = 'Remove from classes and delete?';
      var items = d.classes.map(function(c){
        var role = c.role === 'lead' ? '<span class="lead">Lead</span>' : (c.role === 'assistant' ? 'Assistant' : 'Teacher');
        var after = c.role === 'lead' ? (c.successor ? ' · ' + tlEsc(c.successor) + ' becomes lead' : ' · class will have no teacher') : '';
        return '<li><b>' + tlEsc(c.name) + '</b><small>' + role + ' · ' + c.students + ' student' + (c.students === 1 ? '' : 's') + (c.status !== 'active' ? ' · ' + tlEsc(c.status) : '') + after + '</small></li>';
      }).join('');
      body.innerHTML = '<p><b>' + name + '</b> is assigned to <b>' + n + ' class' + (n === 1 ? '' : 'es') + '</b>:</p><ul class="tl-dcls">' + items + '</ul>'
        + '<p>Do you want to remove ' + name + ' from ' + (n === 1 ? 'this class' : 'these classes') + ' and delete the teacher?</p>'
        + '<div class="tl-dnote"><i class="ri-information-line"></i> Classes, students, attendance and payments are kept. This cannot be undone.</div>';
      yes.textContent = 'Yes, remove & delete';
    } else {
      title.textContent = 'Delete teacher?';
      body.innerHTML = '<p><b>' + name + '</b> is not assigned to any class.</p><p>Delete this teacher permanently? This cannot be undone.</p>';
      yes.textContent = 'Yes, delete';
    }
    yes.disabled = false;
  } catch (e) {
    body.innerHTML = '<p>Could not check this teacher’s classes. Please try again.</p>'; no.textContent = 'Close';
  }
}
document.getElementById('tlDelNo').addEventListener('click', tlCloseDel);
document.getElementById('tlDelOv').addEventListener('click', function(e){ if (e.target === this) tlCloseDel(); });
document.getElementById('tlDelYes').addEventListener('click', async function(){
  if (!tlDelId) return;
  var btn = this, id = tlDelId, meta = document.querySelector('meta[name="csrf-token"]');
  btn.disabled = true; btn.textContent = 'Deleting…';
  var fd = new FormData();
  fd.append('remove_from_classes', tlDelHasClasses ? '1' : '0');
  if (meta) fd.append(meta.dataset.name, meta.content);
  try {
    var r = await fetch('<?= base_url('admin/teachers/delete') ?>/' + id, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    var d = await r.json();
    if (d.csrf && meta) { meta.content = d.csrf; document.querySelectorAll('input[name="' + meta.dataset.name + '"]').forEach(function(i){ i.value = d.csrf; }); }
    if (!d.ok) { tlToast(d.message || 'Could not delete the teacher.', false); btn.disabled = false; btn.textContent = 'Try again'; return; }
    tlCloseDel(); tlToast(d.message || 'Teacher deleted.');
    setTimeout(function(){ location.href = '<?= base_url('admin/teachers?_restore=1') ?>';   /* V5.9.620 — back to the filtered list */ }, 1200);
  } catch (e) {
    tlToast('Could not delete the teacher. Please try again.', false); btn.disabled = false; btn.textContent = 'Try again';
  }
});
</script>
<?= $this->endSection() ?>
