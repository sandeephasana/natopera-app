<?= $this->extend('layouts/parent') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/mobile-dash.css?v=' . @filemtime(FCPATH . 'assets/css/mobile-dash.css')) ?>">
<?php
  helper('notify');
  $money  = fn($n) => '$' . number_format((float)$n, 2);
  $time12 = function($t) {
      if (!$t) return '';
      [$h, $m] = array_map('intval', explode(':', $t));
      return ($h % 12 ?: 12) . ':' . str_pad($m, 2, '0', STR_PAD_LEFT) . ($h < 12 ? ' AM' : ' PM');
  };
  // CSS custom properties work in inline styles — browser resolves them at render time.
  $tlColor = function($type, $status) {
      if ($type === 'attendance') return match($status) {
          'present' => 'var(--color-success)', 'late' => 'var(--color-warning)', default => 'var(--color-danger)'
      };
      if ($type === 'payment') return 'var(--color-success)';
      if ($type === 'event')   return 'var(--color-pink)';
      return 'var(--accent)';
  };
?>
<style>
:root{
  --p-bg:var(--bg-primary);--p-surface:var(--card-surface);
  --p-border:var(--border-default);--p-inner:var(--border-subtle);
  --p-text:var(--text-primary);--p-muted:var(--text-secondary);
  --p-faint:var(--text-faint);--p-accent:var(--accent);
  --p-accent-lt:var(--accent-light);--p-accent-text:var(--accent-text);
  --p-shadow:var(--shadow-card);--p-hover:var(--hover-surface);
}
.pd{padding:20px 24px 60px;}
.pd-hd{margin-bottom:18px;}
.pd-hd h2{font-size:23px;font-weight:900;margin:0 0 2px;color:var(--p-text);}
.pd-hd .sub{font-size:14.5px;color:var(--p-muted);}

/* KPI Strip */
.kpis{display:grid;grid-template-columns:repeat(6,1fr);gap:10px;margin-bottom:18px;}
@media(max-width:1100px){.kpis{grid-template-columns:repeat(3,1fr);}}
@media(max-width:580px){.kpis{grid-template-columns:repeat(2,1fr);}}
.kpi{background:var(--p-surface);border:1px solid var(--p-border);border-radius:14px;
     padding:13px 14px;box-shadow:var(--p-shadow);display:flex;align-items:center;gap:11px;}
.kpi .ic{width:40px;height:40px;border-radius:11px;display:flex;align-items:center;
         justify-content:center;font-size:20px;flex:0 0 auto;}
.kpi .v{font-size:22px;font-weight:900;line-height:1;color:var(--p-text);}
.kpi .l{font-size:12px;font-weight:800;color:var(--p-muted);text-transform:uppercase;
        letter-spacing:.5px;margin-top:4px;}

/* Section label */
.sl{font-size:12.5px;font-weight:800;letter-spacing:1.1px;text-transform:uppercase;
    color:var(--p-muted);display:flex;align-items:center;gap:10px;margin:0 0 12px;}
.sl::after{content:'';flex:1;height:1px;background:var(--p-border);}

/* 2-column grid */
.pg-2col{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;}
@media(max-width:780px){.pg-2col{grid-template-columns:1fr;}}

/* Generic card */
.card{background:var(--p-surface);border:1px solid var(--p-border);border-radius:16px;
      box-shadow:var(--p-shadow);overflow:hidden;margin-bottom:14px;}
.card-hd{padding:12px 17px;border-bottom:1px solid var(--p-border);display:flex;
         align-items:center;justify-content:space-between;}
.card-hd h3{font-size:15px;font-weight:800;margin:0;display:flex;align-items:center;
            gap:7px;color:var(--p-text);}
.card-hd a{font-size:13.5px;font-weight:700;color:var(--p-accent);text-decoration:none;}
.frow{display:flex;align-items:center;gap:11px;padding:10px 17px;
      border-top:1px solid var(--p-inner);font-size:15px;color:var(--p-text);}
.frow:first-of-type{border-top:none;}
.empty{padding:24px;text-align:center;color:var(--p-faint);font-size:15px;}

/* Children grid */
.cgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px;margin-bottom:20px;}
.ccard{background:var(--p-surface);border:1px solid var(--p-border);border-radius:15px;
       padding:15px;box-shadow:var(--p-shadow);}
.ccard.active{border-color:var(--p-accent);}
.ccard .cav{width:46px;height:46px;border-radius:13px;
            background:var(--accent-grad);color:#fff;
            display:flex;align-items:center;justify-content:center;font-weight:800;
            font-size:20px;overflow:hidden;flex:0 0 auto;}
.cbtn{display:inline-flex;align-items:center;gap:5px;border-radius:9px;padding:6px 11px;
      font-size:14px;font-weight:800;text-decoration:none;}

/* Schedule */
.sched-item{display:flex;align-items:flex-start;gap:11px;padding:10px 17px;
            border-top:1px solid var(--p-inner);}
.sched-item:first-of-type{border-top:none;}
.sched-day{text-align:center;min-width:38px;flex:0 0 auto;}
.sched-day .d{font-size:12px;font-weight:800;text-transform:uppercase;color:var(--p-muted);letter-spacing:.5px;}
.sched-day .n{font-size:19px;font-weight:900;color:var(--p-accent);line-height:1.1;}
.sched-info{flex:1;min-width:0;}
.sched-info .cn{font-size:15px;font-weight:800;color:var(--p-text);white-space:nowrap;
                overflow:hidden;text-overflow:ellipsis;}
.sched-info .meta{font-size:13px;color:var(--p-muted);margin-top:2px;}

/* Attendance bars */
.att-bar-wrap{height:6px;background:var(--p-border);border-radius:4px;overflow:hidden;margin-top:4px;}
.att-bar{height:100%;border-radius:4px;background:var(--p-accent);}

/* Timeline */
.tl-item{display:flex;align-items:flex-start;gap:11px;padding:10px 17px;
         border-top:1px solid var(--p-inner);position:relative;}
.tl-item:first-of-type{border-top:none;}
.tl-dot{width:30px;height:30px;border-radius:9px;display:flex;align-items:center;
        justify-content:center;font-size:16px;color:#fff;flex:0 0 auto;}
.tl-info{flex:1;min-width:0;}
.tl-info .tt{font-size:15px;font-weight:700;color:var(--p-text);white-space:nowrap;
             overflow:hidden;text-overflow:ellipsis;}
.tl-info .tm{font-size:13px;color:var(--p-muted);margin-top:2px;}

/* Conv widget */
.conv-item{display:flex;align-items:center;gap:11px;padding:10px 17px;
           border-top:1px solid var(--p-inner);text-decoration:none;color:inherit;}
.conv-item:first-of-type{border-top:none;}
.conv-item:hover{background:var(--p-hover);}
.conv-av{width:34px;height:34px;border-radius:10px;
         background:var(--accent-grad);color:#fff;
         display:flex;align-items:center;justify-content:center;font-weight:800;
         font-size:16px;flex:0 0 auto;}
.unread-dot{width:8px;height:8px;border-radius:50%;background:var(--p-accent);flex:0 0 auto;}

/* Alert flash */
/* V5.7.018 — phone layout for this page's own pieces (shared look lives in mobile-dash.css) */
@media(max-width:600px){
  .pd .pg-2col{gap:0;margin-bottom:0;}
  .pd .cgrid{grid-template-columns:1fr;gap:10px;}
  .pd .ccard{border-radius:22px;border:1px solid rgba(255,255,255,.95);background:rgba(255,255,255,.88);box-shadow:0 12px 30px -18px rgba(30,58,138,.35);}
  html[data-bs-theme="dark"] .pd .ccard{background:rgba(28,31,37,.82);border-color:rgba(255,255,255,.08);}
  .pd .ccard .cav{border-radius:50%;}
  .pd .cbtn{border-radius:999px;}
  .pd .sched-day .n{color:#1d4ed8;}
}
.flash-ok{background:var(--bg-success,#ecfdf5);color:var(--text-success,#059669);
          border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;}
.flash-err{background:var(--bg-danger,#fef2f2);color:var(--text-danger,#dc2626);
           border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;}
</style>

<div class="pd mdash">
  <?php
    // V5.7.018 — phone-only header (partials/mobile_hero). The desktop title and KPI strip are hidden on phones.
    $mOpenInv = array_sum(array_map(static fn ($fc) => (int) ($fc['invoices'] ?? 0), $family['children'] ?? []));
    if (($family['combined'] ?? 0) > 0) {
        $mBanner = ['tone' => 'warn', 'icon' => 'ri-wallet-3-line', 'title' => $money($family['combined']) . ' balance due',
                    'text' => $mOpenInv . ' open invoice' . ($mOpenInv === 1 ? '' : 's') . ' across your family. Tap to pay.', 'url' => base_url('parent/fees')];
    } elseif ($unreadMsgs > 0) {
        $mBanner = ['tone' => 'ok', 'icon' => 'ri-message-3-line', 'title' => $unreadMsgs . ' unread message' . ($unreadMsgs === 1 ? '' : 's'), 'text' => 'From your school.', 'url' => base_url('parent/messages')];
    } else {
        $mBanner = ['tone' => 'ok', 'icon' => 'ri-sparkling-2-fill', 'title' => "You're all caught up", 'text' => 'No balance due and no unread messages.'];
    }
    $mHour = (int) date('G');
    echo view('partials/mobile_hero', [
        'pill'     => ['icon' => 'ri-building-line', 'text' => session()->get('tenant_name') ?: 'Your school'],
        'avatar'   => ['initial' => (string) session()->get('user_name'), 'href' => base_url('parent/profile')],
        'greeting' => ($mHour < 12 ? 'Good morning' : ($mHour < 17 ? 'Good afternoon' : 'Good evening')) . ', ' . trim(explode(' ', (string) session()->get('user_name'))[0]),
        'sub'      => "Here's your family's week at a glance.",
        'stats'    => [
            ['icon' => 'ri-group-line',              'tone' => 'blue',  'value' => (int) $counts['total_children'], 'label' => 'Children', 'url' => base_url('parent/child')],
            ['icon' => 'ri-time-line',               'tone' => 'sky',   'value' => (int) $upcomingClasses, 'label' => 'Classes this week'],
            ['icon' => 'ri-wallet-3-line',           'tone' => $counts['pending_fees'] > 0 ? 'red' : 'green', 'value' => '$' . number_format((float) $counts['pending_fees'], 0), 'label' => 'Outstanding', 'url' => base_url('parent/fees')],
            ['icon' => 'ri-mic-2-line',              'tone' => 'amber', 'value' => (int) $counts['upcoming_events'], 'label' => 'Events'],
            ['icon' => 'ri-bar-chart-grouped-line',  'tone' => 'green', 'value' => $avgAttendance !== null ? $avgAttendance . '%' : '—', 'label' => 'Attendance'],
            ['icon' => 'ri-message-3-line',          'tone' => 'slate', 'value' => (int) $unreadMsgs, 'label' => 'Unread messages', 'url' => base_url('parent/messages')],
        ],
        'banner'   => $mBanner,
        'actions'  => [
            ['icon' => 'ri-secure-payment-line', 'label' => 'Pay Fees',      'url' => base_url('parent/fees'), 'primary' => true],
            ['icon' => 'ri-message-3-line',      'label' => 'Messages',      'url' => base_url('parent/messages')],
            ['icon' => 'ri-user-heart-line',     'label' => 'My Children',   'url' => base_url('parent/child')],
            ['icon' => 'ri-notification-3-line', 'label' => 'Notifications', 'url' => base_url('parent/notifications')],
        ],
    ]);
  ?>
  <div class="pd-hd md-hide">
    <h2>Family Dashboard</h2>
    <div class="sub">Welcome, <?= esc(session()->get('user_name')) ?> &middot; <?= esc(session()->get('tenant_name') ?: 'your school') ?></div>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
  <div class="flash-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if(session()->getFlashdata('error')): ?>
  <div class="flash-err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- KPI Strip -->
  <div class="kpis md-hide">
    <div class="ds-kpi">
      <span class="ic" style="background:var(--ic-blue);color:var(--color-info);"><i class="ri-group-line"></i></span>
      <div><div class="v" style="color:var(--color-info);"><?= (int)$counts['total_children'] ?></div><div class="l">Children</div></div>
    </div>
    <div class="ds-kpi">
      <span class="ic" style="background:var(--p-accent-lt);color:var(--p-accent);"><i class="ri-time-line"></i></span>
      <div><div class="v" style="color:var(--p-accent);"><?= (int)$upcomingClasses ?></div><div class="l">This Week</div></div>
    </div>
    <div class="ds-kpi">
      <span class="ic" style="background:var(--ic-red);color:var(--color-danger);"><i class="ri-wallet-3-line"></i></span>
      <div><div class="v" style="color:<?= $counts['pending_fees']>0?'var(--color-danger)':'var(--color-success)' ?>;"><?= $money($counts['pending_fees']) ?></div><div class="l">Outstanding</div></div>
    </div>
    <div class="ds-kpi">
      <span class="ic" style="background:var(--ic-pink);color:var(--color-pink);"><i class="ri-mic-2-line"></i></span>
      <div><div class="v" style="color:var(--color-pink);"><?= (int)$counts['upcoming_events'] ?></div><div class="l">Events</div></div>
    </div>
    <div class="ds-kpi">
      <span class="ic" style="background:var(--ic-green);color:var(--color-success);"><i class="ri-bar-chart-grouped-line"></i></span>
      <div><div class="v" style="color:var(--color-success);"><?= $avgAttendance !== null ? $avgAttendance.'%' : '—' ?></div><div class="l">Attendance</div></div>
    </div>
    <div class="ds-kpi">
      <span class="ic" style="background:var(--p-accent-lt);color:var(--p-accent);"><i class="ri-message-3-line"></i></span>
      <div><div class="v" style="color:var(--p-accent);"><?= (int)$unreadMsgs ?></div><div class="l">Unread Msgs</div></div>
    </div>
  </div>

  <!-- Row 1: Schedule + Upcoming Events -->
  <div class="pg-2col">
    <!-- This Week Schedule -->
    <div class="ds-card">
      <div class="ds-card-hd">
        <h3><i class="ri-calendar-schedule-line" style="color:var(--p-accent);"></i> This Week's Schedule</h3>
        <a href="<?= base_url('parent/child') ?>">View classes →</a>
      </div>
      <?php if (empty($schedule)): ?>
        <div class="ds-empty"><i class="ri-calendar-line" style="font-size:30px;display:block;margin-bottom:8px;opacity:.3;"></i>No classes this week.</div>
      <?php else: foreach ($schedule as $s): ?>
        <div class="sched-item">
          <div class="sched-day">
            <div class="d"><?= esc(substr($s['day_label'],0,3)) ?></div>
            <div class="n"><?= (int)date('j', strtotime($s['date'])) ?></div>
          </div>
          <div class="sched-info">
            <div class="cn"><?= esc($s['class_name']) ?></div>
            <div class="meta">
              <?= $time12($s['start_time']) ?><?= $s['end_time'] ? ' – '.$time12($s['end_time']) : '' ?>
              <?php if ($s['teacher_name']): ?>&nbsp;&middot; <?= esc($s['teacher_name']) ?><?php endif; ?>
              <?php if ($s['location_name']): ?>&nbsp;&middot; <?= esc($s['location_name']) ?><?php endif; ?>
            </div>
          </div>
          <?php if ($s['day_label'] === 'Today'): ?>
          <span style="font-size:12px;font-weight:800;background:var(--ic-amber);color:var(--text-warning);border-radius:6px;padding:2px 8px;flex:0 0 auto;">TODAY</span>
          <?php endif; ?>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <!-- Upcoming Events -->
    <div class="ds-card">
      <div class="ds-card-hd">
        <h3><i class="ri-mic-2-line" style="color:var(--color-pink);"></i> Upcoming Events</h3>
        <a href="<?= base_url('parent/child') ?>">View child →</a>
      </div>
      <?php if (empty($upcomingEvents)): ?>
        <div class="ds-empty"><i class="ri-mic-2-line" style="font-size:30px;display:block;margin-bottom:8px;opacity:.3;"></i>No upcoming events.</div>
      <?php else:
        $shown = 0;
        foreach ($upcomingEvents as $ev):
          if (++$shown > 6) break;
          $daysOut = (int)ceil((strtotime($ev['event_date']) - strtotime('today')) / 86400);
      ?>
        <div class="frow">
          <span style="min-width:38px;text-align:center;font-size:13px;font-weight:800;
                       color:var(--color-pink);background:var(--ic-pink);border-radius:8px;padding:4px 7px;flex:0 0 auto;">
            <?= date('M j', strtotime($ev['event_date'])) ?>
          </span>
          <div style="flex:1;min-width:0;">
            <div style="font-weight:700;font-size:15px;color:var(--p-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($ev['event_name']) ?></div>
            <div style="font-size:13px;color:var(--p-muted);"><?= esc($ev['student_name']) ?> &middot; <?= $daysOut === 0 ? 'Today' : ($daysOut === 1 ? 'Tomorrow' : 'In '.$daysOut.' days') ?></div>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- Row 2: Attendance + Family Payments -->
  <div class="pg-2col">
    <!-- Attendance Summary -->
    <div class="ds-card">
      <div class="ds-card-hd">
        <h3><i class="ri-bar-chart-grouped-line" style="color:#059669;"></i> Attendance Summary</h3>
        <a href="<?= base_url('parent/child') ?>">Details →</a>
      </div>
      <?php if (empty($attendance)): ?>
        <div class="ds-empty">No attendance data.</div>
      <?php else: foreach ($attendance as $a): ?>
        <div class="frow" style="align-items:flex-start;flex-direction:column;gap:6px;">
          <div style="display:flex;align-items:center;gap:9px;width:100%;">
            <div class="cav" style="width:30px;height:30px;border-radius:9px;font-size:14px;background:var(--accent-grad);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;overflow:hidden;flex:0 0 auto;">
              <?php if(!empty($a['photo']) && is_file(FCPATH.$a['photo'])): ?><img src="<?= base_url($a['photo']) ?>" style="width:100%;height:100%;object-fit:cover;"><?php else: ?><?= esc(strtoupper(substr($a['name'],0,1))) ?><?php endif; ?>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-size:15px;font-weight:800;color:var(--p-text);"><?= esc($a['name']) ?></div>
              <div style="font-size:13px;color:var(--p-muted);">
                <?php if ($a['total'] === 0): ?>No records<?php else: ?>
                  <?= $a['present'] ?> present &middot; <?= $a['absent'] ?> absent<?= $a['late'] ? ' &middot; '.$a['late'].' late' : '' ?>
                <?php endif; ?>
              </div>
            </div>
            <?php $rc = $a['rate']!==null?($a['rate']>=80?'#059669':($a['rate']>=60?'#d97706':'#ef4444')):'var(--p-faint)'; /* V5.8.300 — pa-rate draws a ring on phones only */ ?>
            <span<?= $a['rate'] !== null ? ' class="pa-rate" ' : ' ' ?>style="font-size:18px;font-weight:900;color:<?= $rc ?>;<?= $a['rate'] !== null ? '--p:'.(int)$a['rate'].';--c:'.$rc.';' : '' ?>">
              <?= $a['rate'] !== null ? $a['rate'].'%' : '—' ?>
            </span>
          </div>
          <?php if ($a['total'] > 0): ?>
          <div class="att-bar-wrap" style="width:100%;">
            <div class="att-bar" style="width:<?= $a['rate'] ?>%;background:<?= $a['rate']>=80?'#059669':($a['rate']>=60?'#d97706':'#ef4444') ?>;"></div>
          </div>
          <?php endif; ?>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <!-- Family Payments -->
    <div class="ds-card">
      <div class="ds-card-hd">
        <h3><i class="ri-wallet-3-line" style="color:#059669;"></i> Family Payments</h3>
        <a href="<?= base_url('parent/fees') ?>">Pay now →</a>
      </div>
      <?php foreach ($family['children'] as $fc): ?>
        <div class="frow">
          <div style="flex:1;">
            <div style="font-weight:700;font-size:15px;color:var(--p-text);"><?= esc($fc['name']) ?></div>
            <div style="font-size:13px;color:var(--p-muted);"><?= (int)$fc['invoices'] ?> open invoice<?= $fc['invoices']==1?'':'s' ?></div>
          </div>
          <span style="font-size:17px;font-weight:900;color:<?= $fc['due']>0?'var(--color-danger)':'var(--color-success)' ?>;"><?= $fc['due']>0 ? $money($fc['due']) : 'Paid' ?></span>
          <?php if ($fc['due']>0): ?>
          <a href="<?= base_url('parent/fees') ?>" style="display:inline-flex;align-items:center;gap:4px;background:var(--ic-amber);color:var(--text-warning);border-radius:8px;padding:4px 10px;font-size:13.5px;font-weight:800;text-decoration:none;flex:0 0 auto;">Pay</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <div class="frow" style="background:var(--p-hover);">
        <div style="flex:1;font-weight:800;color:var(--p-text);">Combined balance</div>
        <div style="font-size:19px;font-weight:900;color:<?= $family['combined']>0?'var(--color-danger)':'var(--color-success)' ?>;"><?= $money($family['combined']) ?></div>
      </div>
    </div>
  </div>

  <!-- Row 3: Messages + Notifications -->
  <div class="pg-2col">
    <!-- Recent Messages -->
    <div class="ds-card">
      <div class="ds-card-hd">
        <h3><i class="ri-message-3-line" style="color:var(--p-accent);"></i> Messages
          <?php if($unreadMsgs>0): ?><span style="background:var(--p-accent);color:#fff;border-radius:20px;padding:1px 8px;font-size:12px;font-weight:800;"><?= $unreadMsgs ?></span><?php endif; ?>
        </h3>
        <a href="<?= base_url('parent/messages') ?>">Inbox →</a>
      </div>
      <?php if (empty($conversations)): ?>
        <div class="ds-empty"><i class="ri-message-3-line" style="font-size:30px;display:block;margin-bottom:8px;opacity:.3;"></i>No messages yet.</div>
      <?php else: foreach ($conversations as $cv): $unread = (int)($cv['unread_count']??0); ?>
        <a class="conv-item" href="<?= base_url('parent/messages/view/'.$cv['id']) ?>">
          <div class="conv-av"><?= esc(strtoupper(substr($cv['display_name']??'?',0,1))) ?></div>
          <div style="flex:1;min-width:0;">
            <div style="font-size:15px;font-weight:<?= $unread?'800':'700' ?>;color:var(--p-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($cv['display_name']??'—') ?></div>
            <div style="font-size:13.5px;color:var(--p-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc(substr(strip_tags($cv['last_message']??''),0,50)) ?></div>
          </div>
          <?php if ($unread): ?><div class="unread-dot"></div><?php endif; ?>
        </a>
      <?php endforeach; endif; ?>
    </div>

    <!-- Recent Notifications -->
    <div class="ds-card">
      <div class="ds-card-hd">
        <h3><i class="ri-notification-3-line" style="color:var(--p-accent);"></i> Notifications
          <?php if($unread>0): ?><span style="background:var(--color-danger);color:#fff;border-radius:20px;padding:1px 8px;font-size:12px;font-weight:800;"><?= $unread ?></span><?php endif; ?>
        </h3>
        <a href="<?= base_url('parent/notifications') ?>">View all →</a>
      </div>
      <?php if (empty($notifs)): ?>
        <div class="ds-empty">No notifications yet.</div>
      <?php else: foreach ($notifs as $n): [$ic,$col]=notify_type_meta($n['type']??'general'); $un=(int)$n['is_read']===0; ?>
        <div class="frow" style="<?= $un?'background:var(--p-accent-lt);':'' ?>">
          <span style="width:32px;height:32px;border-radius:9px;background:<?= $col ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:16px;flex:0 0 auto;"><i class="<?= $ic ?>"></i></span>
          <div style="flex:1;min-width:0;">
            <div style="font-size:15px;font-weight:700;color:var(--p-text);"><?= esc($n['title']) ?> <span style="font-size:13px;color:var(--p-muted);font-weight:600;">· <?= esc($n['student_name']??'') ?></span></div>
            <div style="font-size:13.5px;color:var(--p-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($n['body']??'') ?></div>
          </div>
          <span style="font-size:12.5px;color:var(--p-faint);white-space:nowrap;"><?= notify_time_ago($n['created_at']) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- Family Timeline -->
  <div class="sl">Family Timeline</div>
  <div class="ds-card">
    <div class="ds-card-hd">
      <h3><i class="ri-history-line" style="color:var(--p-accent);"></i> Recent Activity</h3>
    </div>
    <?php if (empty($timeline)): ?>
      <div class="ds-empty"><i class="ri-history-line" style="font-size:30px;display:block;margin-bottom:8px;opacity:.3;"></i>No activity yet.</div>
    <?php else: foreach ($timeline as $t):
      $col = $tlColor($t['type'], $t['status']);
    ?>
      <div class="tl-item">
        <div class="tl-dot" style="background:<?= $col ?>;"><i class="<?= esc($t['icon']) ?>"></i></div>
        <div class="tl-info">
          <div class="tt"><?= esc($t['text']) ?></div>
          <div class="tm"><?= esc($t['child']) ?> &middot; <?= date('M j', strtotime($t['ts'])) ?></div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- Children Cards -->
  <div class="sl">My Children</div>
  <div class="cgrid">
    <?php foreach ($children as $c): $isActive = (int)$c['id'] === (int)session()->get('active_child_id'); ?>
    <div class="ccard <?= $isActive?'active':'' ?>">
      <div style="display:flex;align-items:center;gap:11px;margin-bottom:12px;">
        <div class="cav"><?php if(!empty($c['photo']) && is_file(FCPATH.$c['photo'])): ?><img src="<?= base_url($c['photo']) ?>" style="width:100%;height:100%;object-fit:cover;"><?php else: ?><?= esc(strtoupper(substr($c['name'],0,1))) ?><?php endif; ?></div>
        <div style="min-width:0;">
          <div style="font-size:16px;font-weight:800;color:var(--p-text);"><?= esc($c['name']) ?></div>
          <div style="font-size:13.5px;color:var(--p-muted);"><?= esc($c['uid']?:'') ?><?= $isActive?' &middot; <span style="color:var(--p-accent);font-weight:700;">Active</span>':'' ?></div>
        </div>
      </div>
      <div style="display:flex;gap:7px;">
        <?php if (!$isActive): ?>
        <a class="cbtn" style="background:var(--p-accent-lt);color:var(--p-accent-text);" href="<?= base_url('parent/switch/'.$c['id']) ?>"><i class="ri-repeat-line"></i> Switch</a>
        <?php endif; ?>
        <a class="cbtn" style="background:var(--accent-grad);color:#fff;" href="<?= base_url('parent/child/'.$c['id']) ?>"><i class="ri-focus-3-line"></i> View 360°</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

</div>
<?= $this->endSection() ?>
