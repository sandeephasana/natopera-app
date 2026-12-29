<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/mobile-dash.css?v=' . @filemtime(FCPATH . 'assets/css/mobile-dash.css')) ?>">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  $money = fn($v) => '$' . number_format((float)$v, 2);
  $days  = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  $lifecycle = 'none';
  if ($agreement) {
      $st = $agreement['status'] ?? '';
      if ($st === 'active') {
          $lifecycle = ($daysToExpiry !== null && $daysToExpiry <= 30) ? 'expiring' : 'active';
      } else { $lifecycle = $st; } // suspended / terminated / expired
  }
  $lifeMeta = [
    'active'     => ['Active',     '#059669', 'var(--bg-success)'],
    'expiring'   => ['Expiring Soon','#b45309','var(--bg-warning)'],
    'suspended'  => ['Suspended',  '#b45309', 'var(--bg-warning)'],
    'terminated' => ['Terminated', '#dc2626', 'var(--bg-danger)'],
    'expired'    => ['Expired',    '#dc2626', 'var(--bg-danger)'],
    'none'       => ['No Agreement','#94a3b8','var(--bg-card-2)'],
  ];
  $lm = $lifeMeta[$lifecycle] ?? $lifeMeta['none'];
  $t = fn($x) => format_time($x);   // 12-hour "1:00 PM" (format_helper) — never the raw HH:MM from the TIME column
  $slotPill = fn($status) => match ($status) {
      'active' => ['Active', 'p-active'], 'pending_approval' => ['Pending', 'p-pending'], default => ['Inactive', 'p-rejected'],
  };
  $toneColor = ['danger' => ['var(--bg-danger)','var(--text-danger)'], 'warning' => ['var(--bg-warning)','var(--text-warning)'],
                'success' => ['var(--bg-success)','var(--text-success)'], 'info' => ['var(--bg-info)','var(--text-info)']];
?>
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;color:var(--text-primary);}
.pg-head{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px;}
.pg-head h2{font-size:25px;font-weight:900;margin:0 0 3px;}
.pg-head p{font-size:15px;color:var(--text-secondary);margin:0;}

/* agreement banner */
.agr{background:linear-gradient(135deg,#202328,#0c4a6e);border-radius:20px;padding:20px 24px;margin-bottom:18px;position:relative;overflow:hidden;color:#fff;}
.agr::after{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 60% 90% at 92% 50%,rgba(125, 211, 252,.28) 0,transparent 70%);}
.agr-top{display:flex;align-items:center;gap:12px;flex-wrap:wrap;position:relative;z-index:1;}
.agr-ic{width:46px;height:46px;border-radius:14px;background:rgba(255,255,255,.14);display:flex;align-items:center;justify-content:center;font-size:26px;}
.agr-name{font-size:19px;font-weight:900;}
.agr-sub{font-size:14px;color:rgba(255,255,255,.6);margin-top:2px;}
.agr-badge{font-size:12.5px;font-weight:900;text-transform:uppercase;letter-spacing:.5px;border-radius:20px;padding:4px 12px;}
.agr-meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:16px;margin-top:16px;position:relative;z-index:1;}
.agr-meta .k{font-size:12.5px;color:rgba(255,255,255,.55);text-transform:uppercase;letter-spacing:.5px;font-weight:700;}
.agr-meta .v{font-size:17px;font-weight:900;margin-top:2px;}
.agr-meta .v small{display:block;font-size:13px;font-weight:700;color:rgba(255,255,255,.65);margin-top:1px;}

/* attention banner */
.attn{background:var(--bg-card);border:1.5px solid var(--border-color);border-radius:18px;margin-bottom:18px;overflow:hidden;box-shadow:var(--shadow-card);}
.attn-hd{padding:13px 18px;border-bottom:1px solid var(--border-2);display:flex;align-items:center;gap:8px;}
.attn-hd h3{font-size:16px;font-weight:900;margin:0;display:flex;align-items:center;gap:8px;}
.attn-row{display:flex;align-items:center;gap:12px;padding:13px 18px;border-bottom:1px solid var(--border-2);}
.attn-row:last-child{border-bottom:none;}
.attn-ic{width:38px;height:38px;flex:0 0 auto;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:19px;}
.attn-m{flex:1;min-width:0;}
.attn-m .n{font-size:15px;font-weight:800;}
.attn-m .s{font-size:14px;color:var(--text-secondary);margin-top:1px;}
.attn-go{flex:0 0 auto;font-size:14px;font-weight:800;text-decoration:none;border-radius:10px;padding:8px 14px;white-space:nowrap;}

/* quick actions */
.qa{display:flex;gap:9px;flex-wrap:wrap;margin-bottom:18px;}
.qbtn{display:inline-flex;align-items:center;gap:8px;border-radius:12px;padding:11px 16px;font-size:15px;font-weight:800;cursor:pointer;border:none;text-decoration:none;transition:.15s;}
.qbtn.grad{background:var(--accent-grad);color:#fff;box-shadow:0 6px 16px rgba(17,17,17,.28);}
.qbtn.grad:hover{transform:translateY(-1px);}
.qbtn.soft{background:var(--bg-card);color:var(--accent-text);border:1px solid var(--border-3);}
.qbtn.soft:hover{background:var(--bg-hover);}
.qbtn.disabled{opacity:.5;pointer-events:none;}

/* grid layout */
.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
@media(max-width:900px){.grid{grid-template-columns:1fr;}}
.card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:18px;box-shadow:var(--shadow-card);overflow:hidden;}
.card-hd{padding:14px 18px;border-bottom:1px solid var(--border-2);display:flex;align-items:center;justify-content:space-between;}
.card-hd h3{font-size:16px;font-weight:800;margin:0;display:flex;align-items:center;gap:8px;}
.card-hd .lnk{font-size:13.5px;font-weight:800;color:var(--accent-text);text-decoration:none;}
.card-bd{padding:6px 18px 14px;}
.row{display:flex;align-items:center;gap:11px;padding:11px 0;border-bottom:1px solid var(--border-2);}
.row:last-child{border-bottom:none;}
.row .ic{width:34px;height:34px;flex:0 0 auto;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:17px;background:var(--bg-card-2);color:#0369a1;}
.row .m{flex:1;min-width:0;}
.row .n{font-size:15px;font-weight:800;}
.row .s{font-size:13px;color:var(--text-secondary);margin-top:1px;}
.row .r{text-align:right;font-size:14.5px;font-weight:800;flex:0 0 auto;}
.pill{font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;border-radius:20px;padding:2px 8px;}
.p-active{background:var(--bg-success);color:var(--text-success);}
.p-pending{background:var(--bg-warning);color:var(--text-warning);}
.p-paid{background:var(--bg-success);color:var(--text-success);}
.p-overdue{background:var(--bg-danger);color:var(--text-danger);}
.p-disputed{background:var(--bg-danger);color:var(--text-danger);}
.p-partially_paid{background:var(--bg-warning);color:var(--text-warning);}
.p-approved{background:var(--bg-success);color:var(--text-success);}
.p-rejected{background:var(--bg-danger);color:var(--text-danger);}
.empty{padding:22px;text-align:center;color:var(--text-faint);font-size:14px;font-weight:600;}
.full{grid-column:1/-1;}

/* next session panel (empty-state for Today's Sessions) */
.next-sess{padding:16px 4px 8px;text-align:center;}
.next-sess .lbl{font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.4px;color:var(--text-secondary);margin-bottom:8px;}
.next-sess .day{font-size:17px;font-weight:900;}
.next-sess .time{font-size:15px;font-weight:700;color:#0369a1;margin-top:2px;}
.next-sess .loc{font-size:14px;color:var(--text-secondary);margin-top:2px;}
.next-sess a{display:inline-block;margin-top:12px;font-size:14px;font-weight:800;color:#fff;background:var(--accent-grad);border-radius:10px;padding:8px 16px;text-decoration:none;}

/* studio availability timeline (compact) */
.avail-list .arow{display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid var(--border-2);font-size:14.5px;}
.avail-list .arow:last-child{border-bottom:none;}
.avail-list .arow .tm{flex:0 0 auto;width:150px;font-weight:800;}
.avail-tag2{font-size:12.5px;font-weight:800;border-radius:8px;padding:3px 9px;}
.a-free{background:var(--bg-success);color:var(--text-success);}
.a-busy{background:var(--bg-card-2);color:var(--accent-text);}

/* billing card credit breakdown */
.cr-brk{font-size:13px;color:var(--text-secondary);margin-top:4px;line-height:1.5;}
.cr-brk b{color:var(--text-primary);}
.inv-actions{display:flex;gap:6px;margin-top:6px;}
.inv-actions a{font-size:12.5px;font-weight:800;border-radius:8px;padding:5px 10px;text-decoration:none;}
.inv-actions .pay{background:var(--accent-grad);color:#fff;}
.inv-actions .view{background:var(--bg-card-2);color:var(--accent-text);}

@media (max-width: 768px) {
  .wrapper,
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
}

/* V5.7.018 — phone layout for this page's own pieces (shared look lives in mobile-dash.css) */
@media (max-width: 600px) {
  .pg .grid { gap: 0; }
  .pg .agr { border-radius: 24px; padding: 16px; margin-bottom: 12px; }
  .pg .agr-ic { border-radius: 50%; }
  .pg .next-sess a { border-radius: 999px; }
  .pg .avail-list .arow { padding: 11px 0; }
  .pg .avail-tag2 { border-radius: 999px; }
}
@media (max-width: 640px) {
  .page-content { padding: 0 !important; }
  .page-container { padding: 0 !important; }
  .pg { padding: 16px 12px 40px; }
  .agr-meta{grid-template-columns:repeat(2,1fr);}
  .avail-list .arow .tm{width:110px;font-size:13.5px;}
}
</style>

<div class="pg mdash">
  <?php
    // V5.7.018 — phone-only header (partials/mobile_hero). Desktop title, quick-action buttons and summary cards are hidden on phones.
    if (!empty($attention)) {
        $mBanner = ['tone' => 'warn', 'icon' => 'ri-alarm-warning-line',
                    'title' => count($attention) . ' ' . (count($attention) === 1 ? 'thing needs' : 'things need') . ' you',
                    'text'  => implode(' · ', array_map(static fn ($a) => (string) $a['title'], $attention)), 'url' => '#md-attn'];
    } elseif ($outstanding > 0) {
        $mBanner = ['tone' => 'warn', 'icon' => 'ri-bill-line', 'title' => $money($outstanding) . ' outstanding', 'text' => 'Tap to open your rental invoices.', 'url' => base_url('admin/rental-billing/portal')];
    } else {
        $mBanner = ['tone' => 'ok', 'icon' => 'ri-sparkling-2-fill', 'title' => "You're all caught up",
                    'text' => !empty($nextSession) && !empty($nextSessionAt) ? 'Next session ' . date('D, M j', $nextSessionAt) . ' at ' . $t($nextSession['start_time']) . '.' : 'Nothing needs your attention right now.'];
    }
    $mHour = (int) date('G');
    echo view('partials/mobile_hero', [
        'pill'     => ['icon' => 'ri-home-office-line', 'text' => session()->get('tenant_name') ?: 'Studio rental'],
        'avatar'   => ['initial' => (string) $userName],
        'greeting' => ($mHour < 12 ? 'Good morning' : ($mHour < 17 ? 'Good afternoon' : 'Good evening')) . ', ' . trim(explode(' ', (string) $userName)[0]),
        'sub'      => 'Your studio rental at a glance.',
        'stats'    => [
            ['icon' => 'ri-file-paper-2-line',        'tone' => $lifecycle === 'active' ? 'green' : ($lifecycle === 'none' ? 'slate' : 'amber'), 'value' => $lifecycle === 'none' ? 'None' : $lm[0], 'label' => 'Agreement', 'text' => true],
            ['icon' => 'ri-time-line',                'tone' => 'blue',  'value' => (int) ($schedStats['active_slots'] ?? 0), 'label' => 'Active slots', 'url' => base_url('admin/rental-schedules')],
            ['icon' => 'ri-timer-line',               'tone' => 'sky',   'value' => $weeklyHours, 'label' => 'Weekly hours'],
            ['icon' => 'ri-calendar-line',            'tone' => 'sky',   'value' => $monthlyHours, 'label' => 'Monthly hours'],
            ['icon' => 'ri-money-dollar-circle-line', 'tone' => $outstanding > 0 ? 'red' : 'green', 'value' => '$' . number_format((float) $outstanding, 0), 'label' => 'Outstanding', 'url' => base_url('admin/rental-billing/portal')],
            ['icon' => 'ri-notification-3-line',      'tone' => 'amber', 'value' => (int) $unread, 'label' => 'Unread alerts'],
        ],
        'banner'   => $mBanner,
        'actions'  => [
            ['icon' => 'ri-calendar-2-line',      'label' => 'View Schedule',   'url' => base_url('admin/rental-schedules'), 'primary' => true],
            ['icon' => 'ri-bill-line',            'label' => 'Current Invoice', 'url' => $nextInvoice ? base_url('admin/rental-billing/portal/' . $nextInvoice['id']) : '#', 'disabled' => !$nextInvoice],
            ['icon' => 'ri-secure-payment-line',  'label' => 'Make Payment',    'url' => base_url('admin/rental-billing/portal')],
            ['icon' => 'ri-file-download-line',   'label' => 'Agreement',       'url' => $agreement ? base_url('admin/rental-agreements/pdf/' . $agreement['id']) : '#', 'disabled' => !$agreement, 'target' => '_blank'],
            ['icon' => 'ri-calendar-todo-line',   'label' => 'Calendar',        'url' => base_url('admin/calendar')],
        ],
    ]);
  ?>
  <div class="pg-head md-hide">
    <div><h2>Welcome back, <?= esc($userName) ?></h2><p>Your studio rental at a glance.</p></div>
  </div>

  <?php foreach (['success' => ['var(--bg-success)','var(--text-success)','ri-checkbox-circle-line'], 'error' => ['var(--bg-danger)','var(--text-danger)','ri-error-warning-line']] as $k => $fl): ?>
    <?php if (session()->getFlashdata($k)): ?><div style="background:<?= $fl[0] ?>;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:<?= $fl[1] ?>;font-weight:600;"><i class="<?= $fl[2] ?>"></i> <?= esc(session()->getFlashdata($k)) ?></div><?php endif; ?>
  <?php endforeach; ?>

  <!-- 1. Agreement Summary -->
  <div class="agr">
    <div class="agr-top">
      <div class="agr-ic"><i class="ri-file-paper-2-line"></i></div>
      <div style="flex:1;min-width:0;">
        <div class="agr-name"><?= $agreement ? esc($schoolName ?: 'Rental Agreement') : 'No Active Agreement' ?></div>
        <div class="agr-sub"><?= $agreement ? 'Studio rental agreement' . ($schoolName ? ' with ' . esc($schoolName) : '') : 'Contact your host school to set one up.' ?></div>
      </div>
      <span class="agr-badge" style="background:<?= $lm[2] ?>;color:<?= $lm[1] ?>;"><?= $lm[0] ?></span>
    </div>
    <?php if ($agreement): ?>
    <div class="agr-meta">
      <div><div class="k">Start Date</div><div class="v"><?= $agreement['agreement_start_date'] ? date('M j, Y', strtotime($agreement['agreement_start_date'])) : '—' ?></div></div>
      <div><div class="k">End Date</div><div class="v"><?= $agreement['agreement_end_date'] ? date('M j, Y', strtotime($agreement['agreement_end_date'])) : 'Ongoing' ?></div></div>
      <?php if ($daysToExpiry !== null): ?><div><div class="k">Days Remaining</div><div class="v" style="color:<?= $daysToExpiry<=30?'#fbbf24':'#fff' ?>;"><?= max(0,$daysToExpiry) ?></div></div><?php endif; ?>
      <div><div class="k">Billing</div><div class="v" style="text-transform:capitalize;"><?= esc($agreement['billing_frequency'] ?? '—') ?></div></div>
      <div><div class="k">Weekly Hours</div><div class="v"><?= (float)($agreement['weekly_hours'] ?? $weeklyHours) ?></div></div>
      <div><div class="k">Hourly Rate</div><div class="v"><?= (float)($agreement['hourly_rate'] ?? 0) > 0 ? $money($agreement['hourly_rate']) . '/hr' : '—' ?></div></div>
      <div><div class="k">Next Session</div><div class="v" style="font-size:15px;">
        <?php if ($nextSession && $nextSessionAt): ?><?= date('D, M j', $nextSessionAt) ?><small><?= $t($nextSession['start_time']) ?> – <?= $t($nextSession['end_time']) ?></small>
        <?php else: ?>—<?php endif; ?>
      </div></div>
      <div><div class="k">Next Payment Due</div><div class="v" style="font-size:15px;">
        <?php if ($nextInvoice): ?><?= $money($nextInvoice['credit_info']['amount_due'] ?? ((float)$nextInvoice['amount']-(float)$nextInvoice['amount_paid'])) ?><small><?= $nextInvoice['due_date'] ? 'Due '.date('M j, Y', strtotime($nextInvoice['due_date'])) : 'No due date' ?></small>
        <?php else: ?>Nothing due<?php endif; ?>
      </div></div>
      <div><div class="k">Outstanding</div><div class="v" style="color:<?= $outstanding>0?'#fca5a5':'#fff' ?>;"><?= $money($outstanding) ?></div></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- 2. Needs Your Attention -->
  <?php if (!empty($attention)): ?>
  <div class="attn" id="md-attn">
    <div class="attn-hd"><h3><i class="ri-alarm-warning-line" style="color:#dc2626;"></i> Needs Your Attention</h3></div>
    <?php foreach ($attention as $a): $tc = $toneColor[$a['tone']] ?? $toneColor['info']; ?>
      <div class="attn-row">
        <div class="attn-ic" style="background:<?= $tc[0] ?>;color:<?= $tc[1] ?>;"><i class="<?= esc($a['icon'], 'attr') ?>"></i></div>
        <div class="attn-m"><div class="n"><?= esc($a['title']) ?></div><?php if(!empty($a['body'])): ?><div class="s"><?= esc($a['body']) ?></div><?php endif; ?></div>
        <a class="attn-go" style="background:<?= $tc[0] ?>;color:<?= $tc[1] ?>;" href="<?= esc($a['actionUrl']) ?>"><?= esc($a['actionLabel']) ?></a>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Quick actions -->
  <div class="qa md-hide">
    <a class="qbtn grad" href="<?= base_url('admin/rental-schedules') ?>"><i class="ri-calendar-2-line"></i> View Schedule</a>
    <a class="qbtn soft <?= $nextInvoice?'':'disabled' ?>" href="<?= $nextInvoice ? base_url('admin/rental-billing/portal/'.$nextInvoice['id']) : '#' ?>"><i class="ri-bill-line"></i> Current Invoice</a>
    <a class="qbtn soft" href="<?= base_url('admin/rental-billing/portal') ?>"><i class="ri-secure-payment-line"></i> Make Payment</a>
    <a class="qbtn soft <?= $agreement?'':'disabled' ?>" href="<?= $agreement ? base_url('admin/rental-agreements/pdf/'.$agreement['id']) : '#' ?>" target="_blank"><i class="ri-file-download-line"></i> Agreement Details</a>
    <a class="qbtn soft" href="<?= base_url('admin/calendar') ?>"><i class="ri-calendar-todo-line"></i> Calendar</a>
  </div>

  <!-- Summary cards -->
  <div class="cards md-hide" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:12px;margin-bottom:18px;">
    <div class="scard" style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:15px 16px;box-shadow:var(--shadow-card);"><div class="ic" style="width:36px;height:36px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:9px;background:<?= $lm[2] ?>;color:<?= $lm[1] ?>;"><i class="ri-file-paper-2-line"></i></div><div class="n" style="font-size:24px;font-weight:900;line-height:1;"><?= $lm[0] ?></div><div class="t" style="font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;margin-top:4px;">Agreement</div></div>
    <div class="scard" style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:15px 16px;box-shadow:var(--shadow-card);"><div class="ic" style="width:36px;height:36px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:9px;background:var(--ic-purple);color:var(--accent-text);"><i class="ri-time-line"></i></div><div class="n" style="font-size:24px;font-weight:900;line-height:1;"><?= (int)($schedStats['active_slots'] ?? 0) ?></div><div class="t" style="font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;margin-top:4px;">Active Slots</div></div>
    <div class="scard" style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:15px 16px;box-shadow:var(--shadow-card);"><div class="ic" style="width:36px;height:36px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:9px;background:var(--bg-info);color:var(--text-info);"><i class="ri-timer-line"></i></div><div class="n" style="font-size:24px;font-weight:900;line-height:1;"><?= $weeklyHours ?></div><div class="t" style="font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;margin-top:4px;">Weekly Hours</div></div>
    <div class="scard" style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:15px 16px;box-shadow:var(--shadow-card);"><div class="ic" style="width:36px;height:36px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:9px;background:var(--bg-info);color:var(--text-info);"><i class="ri-calendar-line"></i></div><div class="n" style="font-size:24px;font-weight:900;line-height:1;"><?= $monthlyHours ?></div><div class="t" style="font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;margin-top:4px;">Monthly Hours</div></div>
    <div class="scard" style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:15px 16px;box-shadow:var(--shadow-card);"><div class="ic" style="width:36px;height:36px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:9px;background:<?= $outstanding>0?'var(--bg-danger)':'var(--bg-success)' ?>;color:<?= $outstanding>0?'var(--text-danger)':'var(--text-success)' ?>;"><i class="ri-money-dollar-circle-line"></i></div><div class="n" style="font-size:21px;font-weight:900;line-height:1;"><?= $money($outstanding) ?></div><div class="t" style="font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;margin-top:4px;">Outstanding</div></div>
    <div class="scard" style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:15px 16px;box-shadow:var(--shadow-card);"><div class="ic" style="width:36px;height:36px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:9px;background:var(--bg-warning);color:var(--text-warning);"><i class="ri-notification-3-line"></i></div><div class="n" style="font-size:24px;font-weight:900;line-height:1;"><?= (int)$unread ?></div><div class="t" style="font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.3px;margin-top:4px;">Unread Alerts</div></div>
  </div>

  <div class="grid">
    <!-- 3. Today's Sessions / Next Session -->
    <div class="card">
      <div class="card-hd"><h3><i class="ri-calendar-check-line" style="color:#0369a1;"></i> Today's Sessions</h3><a class="lnk" href="<?= base_url('admin/rental-schedules') ?>">All</a></div>
      <div class="card-bd">
        <?php if (!empty($todaySessions)): ?>
          <?php foreach ($todaySessions as $s): ?>
          <div class="row"><div class="ic"><i class="ri-time-line"></i></div>
            <div class="m"><div class="n"><?= esc($s['label'] ?: 'Studio session') ?></div><div class="s"><?= esc($s['location_name'] ?? 'Studio') ?></div></div>
            <div class="r"><?= $t($s['start_time']) ?> – <?= $t($s['end_time']) ?></div></div>
          <?php endforeach; ?>
        <?php elseif ($nextSession && $nextSessionAt): ?>
          <div class="next-sess">
            <div class="lbl">No sessions scheduled today</div>
            <div style="font-size:13px;font-weight:800;color:var(--text-faint);text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px;">Next Session</div>
            <div class="day"><?= date('l, M j', $nextSessionAt) ?></div>
            <div class="time"><?= $t($nextSession['start_time']) ?> – <?= $t($nextSession['end_time']) ?></div>
            <div class="loc"><?= esc($nextSession['location_name'] ?? 'Studio') ?></div>
            <a href="<?= base_url('admin/rental-schedules') ?>">View Schedule</a>
          </div>
        <?php else: ?><div class="empty">No sessions booked for today, and no active weekly slots.</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- 4. Weekly Schedule -->
    <div class="card">
      <div class="card-hd"><h3><i class="ri-calendar-2-line" style="color:#0369a1;"></i> Weekly Schedule</h3><a class="lnk" href="<?= base_url('admin/rental-schedules/availability') ?>">Availability</a></div>
      <div class="card-bd">
        <?php if (empty($upcoming)): ?><div class="empty">No bookings on your schedule.</div>
        <?php else: foreach (array_slice($upcoming,0,6) as $s): [$pillText,$pillClass] = $slotPill($s['status']); ?>
          <div class="row"><div class="ic" style="background:var(--ic-purple);color:var(--accent-text);"><?= $days[(int)$s['day_of_week']] ?? '?' ?></div>
            <div class="m"><div class="n"><?= esc($s['label'] ?: 'Studio session') ?></div><div class="s"><?= esc($s['location_name'] ?? 'Studio') ?> · <?= $t($s['start_time']) ?> – <?= $t($s['end_time']) ?></div></div>
            <div class="r"><span class="pill <?= $pillClass ?>"><?= $pillText ?></span></div></div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- 5. Studio Availability Summary -->
    <?php if ($studioName): ?>
    <div class="card">
      <div class="card-hd"><h3><i class="ri-home-office-line" style="color:#0369a1;"></i> Studio Availability</h3><a class="lnk" href="<?= base_url('admin/rental-schedules/availability') ?>">View Availability</a></div>
      <div class="card-bd">
        <div class="s" style="font-size:13.5px;color:var(--text-secondary);margin-bottom:4px;"><?= esc($studioName) ?></div>
        <?php if (empty($studioPreview)): ?><div class="empty">No availability data for this studio.</div>
        <?php else: ?>
        <div class="avail-list">
          <?php foreach ($studioPreview as $r): ?>
          <div class="arow"><div class="tm"><?= $t($r['start']) ?> – <?= $t($r['end']) ?></div>
            <span class="avail-tag2 <?= $r['label']==='Available'?'a-free':'a-busy' ?>"><?= esc($r['label']) ?></span></div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- 6. Billing Summary -->
    <div class="card">
      <div class="card-hd"><h3><i class="ri-bill-line" style="color:#0369a1;"></i> Rental Invoices</h3><a class="lnk" href="<?= base_url('admin/rental-billing/portal') ?>">Portal</a></div>
      <div class="card-bd">
        <?php if (empty($openInvoices)): ?><div class="empty">No outstanding invoices. 🎉</div>
        <?php else: foreach ($openInvoices as $inv): $ci = $inv['credit_info']; ?>
          <div class="row" style="align-items:flex-start;">
            <div class="ic"><i class="ri-file-list-3-line"></i></div>
            <div class="m">
              <div class="n"><?= esc($inv['invoice_number'] ?? ('#'.$inv['id'])) ?></div>
              <div class="s"><?= $inv['period_start'] ? date('M j', strtotime($inv['period_start'])).' – '.date('M j, Y', strtotime($inv['period_end'])) : '' ?><?= $inv['due_date'] ? ' · Due '.date('M j, Y', strtotime($inv['due_date'])) : '' ?></div>
              <?php if ($ci && $ci['credit_applied'] > 0): ?>
                <div class="cr-brk">Original Invoice: <b><?= $money($ci['amount']) ?></b> · Credits Applied: <b><?= $money($ci['credit_applied']) ?></b> · Amount Due: <b><?= $money($ci['amount_due']) ?></b></div>
              <?php else: ?>
                <div class="cr-brk">Paid: <b><?= $money($inv['amount_paid']) ?></b> · Balance: <b><?= $money(max(0.0, (float)$inv['amount'] - (float)$inv['amount_paid'])) ?></b></div>
              <?php endif; ?>
              <div class="inv-actions">
                <a class="view" href="<?= base_url('admin/rental-billing/portal/'.$inv['id']) ?>">View Invoice</a>
                <a class="pay" href="<?= base_url('admin/rental-billing/portal/'.$inv['id'].'#pay-form') ?>">Pay Now</a>
              </div>
            </div>
            <div class="r"><?= $money($ci['amount_due'] ?? $inv['amount']) ?><br><span class="pill p-<?= esc($inv['status']) ?>"><?= esc(str_replace('_',' ',$inv['status'])) ?></span></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- Recent Payments -->
    <div class="card">
      <div class="card-hd"><h3><i class="ri-secure-payment-line" style="color:#0369a1;"></i> Recent Payments</h3></div>
      <div class="card-bd">
        <?php if (empty($recentPayments)): ?><div class="empty">No payments yet.</div>
        <?php else: foreach ($recentPayments as $p): ?>
          <div class="row"><div class="ic" style="background:var(--bg-success);color:var(--text-success);"><i class="ri-check-line"></i></div>
            <div class="m"><div class="n"><?= esc($p['invoice_number'] ?? ('#'.$p['id'])) ?></div><div class="s"><?= $p['paid_at'] ? date('M j, Y', strtotime($p['paid_at'])) : '' ?><?= $p['payment_ref'] ? ' · '.esc($p['payment_ref']) : '' ?></div></div>
            <div class="r" style="color:#059669;"><?= $money($p['amount_paid'] ?: $p['amount']) ?></div></div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- Recent Schedule Changes -->
    <div class="card">
      <div class="card-hd"><h3><i class="ri-calendar-event-line" style="color:#0369a1;"></i> Schedule Changes</h3><a class="lnk" href="<?= base_url('admin/schedule-changes') ?>">All</a></div>
      <div class="card-bd">
        <?php if (empty($changes)): ?><div class="empty">No recent change requests.</div>
        <?php else: foreach ($changes as $c): ?>
          <div class="row"><div class="ic"><i class="ri-swap-line"></i></div>
            <div class="m"><div class="n"><?= $days[(int)$c['original_day']] ?? '?' ?> → <?= $days[(int)$c['new_day']] ?? '?' ?></div><div class="s"><?= esc($c['reason'] ?: 'Reschedule') ?></div></div>
            <div class="r"><span class="pill p-<?= $c['status']==='approved'?'approved':($c['status']==='rejected'?'rejected':'pending') ?>"><?= esc($c['status']) ?></span></div></div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- Additional Hours -->
    <div class="card">
      <div class="card-hd"><h3><i class="ri-timer-flash-line" style="color:#0369a1;"></i> Additional Hours</h3><a class="lnk" href="<?= base_url('admin/additional-hours') ?>">All</a></div>
      <div class="card-bd">
        <?php if (empty($extraHours)): ?><div class="empty">No additional-hours requests.</div>
        <?php else: foreach ($extraHours as $h): ?>
          <div class="row"><div class="ic"><i class="ri-timer-flash-line"></i></div>
            <div class="m"><div class="n"><?= $h['request_date'] ? date('M j, Y', strtotime($h['request_date'])) : 'Extra hours' ?></div><div class="s"><?= $t($h['start_time']) ?> – <?= $t($h['end_time']) ?><?= $h['reason'] ? ' · '.esc($h['reason']) : '' ?></div></div>
            <div class="r"><span class="pill p-<?= $h['status']==='approved'?'approved':($h['status']==='rejected'?'rejected':'pending') ?>"><?= esc($h['status']) ?></span></div></div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- 7. Recent Activity -->
    <div class="card">
      <div class="card-hd"><h3><i class="ri-history-line" style="color:#0369a1;"></i> Recent Activity</h3></div>
      <div class="card-bd">
        <?php if (empty($notifs)): ?><div class="empty">No recent activity.</div>
        <?php else: foreach (array_slice($notifs,0,8) as $n): ?>
          <div class="row"><div class="ic"><i class="<?= esc($n['icon'] ?: 'ri-notification-3-line') ?>"></i></div>
            <div class="m"><div class="n"><?= esc($n['title']) ?></div><?php if($n['body']): ?><div class="s"><?= esc($n['body']) ?></div><?php endif; ?></div>
            <div class="r" style="color:var(--text-faint);font-weight:600;"><?= $n['created_at'] ? date('M j', strtotime($n['created_at'])) : '' ?></div></div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- 8. Notifications (actionable) -->
    <div class="card full">
      <div class="card-hd"><h3><i class="ri-notification-3-line" style="color:#0369a1;"></i> Notifications</h3><a class="lnk" href="<?= base_url('notify') ?>">View all</a></div>
      <div class="card-bd">
        <?php if (empty($notifs)): ?><div class="empty">No notifications.</div>
        <?php else: foreach (array_slice($notifs,0,6) as $n): ?>
          <a class="row" style="text-decoration:none;color:inherit;<?= !$n['is_read']?'':'opacity:.65;' ?>" href="<?= base_url('notify/open/'.(int)$n['id']) ?>">
            <div class="ic"><i class="<?= esc($n['icon'] ?: 'ri-notification-3-line') ?>"></i></div>
            <div class="m"><div class="n"><?= esc($n['title']) ?></div><?php if($n['body']): ?><div class="s"><?= esc($n['body']) ?></div><?php endif; ?></div>
            <div class="r" style="color:var(--text-faint);font-weight:600;"><?= $n['created_at'] ? date('M j', strtotime($n['created_at'])) : '' ?></div>
          </a>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
