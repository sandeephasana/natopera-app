<?php
/**
 * NATOPERA — Modern SaaS sidebar (redesigned navigation).
 *
 * Data-driven: each role gets a small set of pinned quick-access links plus a
 * few collapsible groups. Rendering, active-state detection and the icon-rail
 * collapse are handled generically below — adding a future module is just a
 * new array row. Routes & permissions are unchanged.
 */
$role = session()->get('user_role');
$cur  = trim(uri_string(), '/');           // e.g. "admin/students"

/** Build the nav tree for the current role. Each entry:
 *   ['item', 'Label', 'route', 'ri-icon']                         → pinned link
 *   ['group','Label','ri-icon', [ ['Label','route'], ... ]]       → collapsible group
 *   (legacy HR admin rows may carry a 4th 'perm' element on links)
 */
$nav = [];

if ($role === 'super_admin') {
    $nav = [
        ['item', 'Dashboard', 'admin/dashboard', 'ri-dashboard-3-line'],
        ['group', 'Tenants', 'ri-building-4-line', [
            ['Schools',            'admin/schools'],
            ['Active Schools',     'admin/schools?status=active'],
            ['Suspended Schools',  'admin/schools?status=suspended'],
            ['Registration Requests', 'admin/school-registrations'],
        ]],
        ['group', 'Billing', 'ri-vip-crown-line', [
            ['Membership Plans', 'admin/plans'],
            ['Subscriptions',    'admin/subscriptions'],
        ]],
        ['group', 'Platform', 'ri-settings-4-line', [
            ['Email Templates',   'admin/email-templates'],
            ['Affiliate Reports', 'admin/affiliate-reports'],
        ]],
        ['group', 'Security', 'ri-shield-keyhole-line', [
            ['Audit Logs',  'admin/audit-logs'],
            ['Login Logs',  'admin/audit-logs?action=login'],
            ['Monitoring',  'admin/security'],
        ]],
    ];
} elseif ($role === 'school_admin' || $role === 'staff') {
    $nav = [
        ['item', 'Dashboard',  'school/dashboard', 'ri-dashboard-3-line'],
        ['item', 'Task Center', 'admin/task-center', 'ri-list-check-2'],
        ['item', 'Analytics',  'admin/analytics',  'ri-line-chart-line'],
        ['item', 'Calendar',   'admin/calendar',   'ri-calendar-2-line'],
        ['item', 'Inbox',      'admin/inbox',      'ri-notification-3-line'],
        ['group', 'Academics', 'ri-book-open-line', [
            ['Semesters',       'admin/semesters'],
            ['Classes',         'admin/classes'],
            ['Copy Center',    'admin/academic'],
            ['Attendance',      'admin/school-attendance'],
            ['Absence Tracker', 'admin/absence-tracker'],
        ]],
        ['group', 'People', 'ri-team-line', [
            ['Students',           'admin/students'],
            ['Teachers',           'admin/teachers'],
            ['Registration Links', 'admin/students/reg-links'],
        ]],
        ['group', 'Affiliates & Rentals', 'ri-community-line', [
            ['Affiliates',              'admin/affiliates'],
            ['Add Affiliate',           'admin/affiliates/create'],
            ['Rental Affiliates',       'admin/rental-affiliates'],
            ['Add Rental Affiliate',    'admin/rental-affiliates/create'],
            ['Rental Agreements',       'admin/rental-agreements'],
            ['Rental Schedules',        'admin/rental-schedules'],
            ['Studio Availability',     'admin/rental-schedules/availability'],
            ['Schedule Changes',        'admin/schedule-changes'],
            ['Additional Hours',        'admin/additional-hours'],
            ['Rental Billing',          'admin/rental-billing'],
        ]],
        ['group', 'Finance', 'ri-wallet-3-line', [
            ['Payments',          'admin/payments'],
            ['Manual Approvals',  'admin/payment-approvals'],
            ['Invoices',          'admin/invoices'],
            ['Fee Structure',     'admin/fees'],
            // ['Outstanding Dues',  'admin/invoices?status=overdue'],
            ['Payment Reminders', 'admin/reminders'],
            ['Financial Report',  'admin/analytics?tab=financial'],
        ]],
        ['group', 'Events', 'ri-star-smile-line', [
            ['Events',         'admin/school-events'],
            ['Event Calendar', 'admin/school-events/calendar'],
        ]],
        ['group', 'Communication', 'ri-chat-3-line', [
            ['Announcements',  'admin/announcements'],
            ['Templates',      'admin/email-templates'],
        ]],
        ['group', 'Settings', 'ri-settings-4-line', [
            ['Locations',         'admin/locations'],
            ['Plan & Subscription','admin/plan-usage'],
            ['Audit Logs',        'admin/audit-logs'],
            ['Integrations',      'admin/payments/gateways'],
        ]],
    ];
} elseif ($role === 'affiliate_admin') {
    $nav = [
        ['item', 'Dashboard', session()->get('is_rental') ? 'rental-affiliate/dashboard' : 'affiliate/dashboard', 'ri-dashboard-3-line'],
        ['item', 'Task Center', 'admin/task-center', 'ri-list-check-2'],
        ['item', 'Calendar',  'admin/calendar',  'ri-calendar-2-line'],
        ['item', 'Inbox',     'admin/inbox',     'ri-notification-3-line'],
        ['group', 'Academics', 'ri-book-open-line', [
            ['Classes',       'admin/classes'],
            ['Academic Year', 'admin/academic'],
            ['Attendance',    'admin/school-attendance'],
        ]],
        ['group', 'People', 'ri-team-line', [
            ['Students',           'admin/students'],
            ['Teachers',           'admin/teachers'],
            ['Registration Links', 'admin/students/reg-links'],
        ]],
        ['group', 'Rentals', 'ri-home-office-line', [
            ['Rental Schedules',    'admin/rental-schedules'],
            ['Studio Availability', 'admin/rental-schedules/availability'],
            ['Schedule Changes',    'admin/schedule-changes'],
            ['Additional Hours',    'admin/additional-hours'],
            ['Rental Billing',      'admin/rental-billing'],
        ]],
        ['group', 'Finance', 'ri-wallet-3-line', [
            ['Invoices',          'admin/invoices'],
            ['Payments',          'admin/payments'],
            ['Manual Approvals',  'admin/payment-approvals'],
            ['Payment Reminders', 'admin/reminders'],
            ['Fee Structure',     'admin/fees'],
        ]],
        ['group', 'More', 'ri-apps-2-line', [
            ['Events',        'admin/school-events'],
            ['Reports',       'admin/analytics'],
            ['Announcements', 'admin/announcements'],
        ]],
    ];
} elseif ($role === 'student') {
    $nav = [
        ['item', 'Dashboard',       'student/dashboard',  'ri-dashboard-3-line'],
        ['item', 'My Classes',      'student/classes',    'ri-book-open-line'],
        ['item', 'Attendance',      'student/attendance', 'ri-calendar-check-line'],
        ['item', 'Fees & Payments', 'student/fees',       'ri-bill-line'],
        ['item', 'My Profile',      'student/profile',    'ri-user-line'],
    ];
} elseif (in_array($role, ['teacher', 'asst_teacher'])) {
    $nav = [
        ['item', 'Dashboard',        'teacher/dashboard',  'ri-dashboard-3-line'],
        ['item', 'My Classes',       'teacher/classes',    'ri-book-open-line'],
        ['item', 'Attendance Entry', 'teacher/attendance', 'ri-calendar-check-line'],
        ['item', 'My Profile',       'teacher/profile',    'ri-user-line'],
    ];
} elseif ($role == 'admin' || in_array($role, ['Super Admin', 'Admin', 'Manager', 'Team Lead'])) {
    // Legacy HR admin — permission-gated rows keep working
    $nav = [
        ['item', 'Dashboard', 'admin/dashboard', 'ri-dashboard-3-line', 'dashboard_view'],
        ['item', 'Employees', 'admin/employees', 'ri-group-line', 'employees_view'],
        ['item', 'Projects',  'admin/projects',  'ri-briefcase-line', 'projects_view'],
        ['item', 'Reports',   'admin/reports',   'ri-file-chart-line', 'reports_view'],
        ['item', 'Holidays',  'admin/holidays',  'ri-calendar-event-line', 'holidays_view'],
        ['item', 'Tasks',     'admin/tasks',     'ri-task-line', 'tasks_view'],
        ['item', 'Work Pool', 'admin/work-pool', 'ri-stack-line', 'tasks_view'],
        ['item', 'Client Links','admin/client-links','ri-links-line', 'tasks_view'],
        ['item', 'Kanban',    'admin/kanban',    'ri-kanban-view', 'kanban_view'],
        ['item', 'Events',    'admin/events',    'ri-star-smile-line'],
    ];
} elseif ($role == 'employee') {
    $nav = [
        ['item', 'Dashboard',    'employee/dashboard',  'ri-dashboard-3-line'],
        ['item', 'Daily Reports','employee/reports',    'ri-file-chart-line'],
        ['item', 'My Tasks',     'employee/tasks',      'ri-task-line'],
        ['item', 'My Attendance','employee/attendance', 'ri-time-line'],
        ['item', 'Kanban Board', 'employee/kanban',     'ri-kanban-view'],
        ['item', 'Active Events','employee/events',     'ri-star-smile-line'],
    ];
}

/** Is this route the current page? (segment-aware prefix match, query ignored) */
$isActive = function (string $route) use ($cur): bool {
    $path = trim(parse_url($route, PHP_URL_PATH) ?? $route, '/');
    return $path !== '' && ($cur === $path || str_starts_with($cur . '/', $path . '/'));
};
?>
<style>
/* ════════════════ NATOPERA modern sidebar ════════════════ */
.sidenav-menu{--nv-w:248px;background:#fff !important;border-right:1px solid #eef0f4 !important;box-shadow:0 0 0 transparent !important;}
.wrapper{ --highdmin-sidenav-width:248px; }
.nv{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:6px 12px 26px;}
.sidenav-menu .logo{display:flex;align-items:center;padding:16px 18px 8px;}
.sidenav-menu .logo-lg img{height:34px;width:auto;max-width:172px;}
.sidenav-menu .logo-sm img{height:32px;width:auto;}
.nv-brand{display:flex;align-items:center;justify-content:space-between;padding:8px 6px 4px;}
/* slim toolbar holding only the collapse toggle (profile lives in the header) */
.nv-toolbar{display:flex;justify-content:flex-end;align-items:center;padding:2px 8px 8px;margin:2px 0 8px;border-bottom:1px solid #f1f3f7;}
body.nv-min .nv-toolbar{justify-content:center;}

/* group + item */
.nv-sec{margin-top:6px;}
.nv-link{position:relative;display:flex;align-items:center;gap:12px;padding:9px 12px;border-radius:11px;color:#5b6172;font-size:15px;font-weight:600;text-decoration:none;white-space:nowrap;transition:background .16s ease,color .16s ease;}
.nv-link i{font-size:20px;line-height:1;flex:0 0 22px;text-align:center;color:#a2a8b8;transition:color .16s ease;}
.nv-link:hover{background:#f5f6fb;color:#1d1f24;}
.nv-link:hover i{color:#0369a1;}
.nv-link.active{background:linear-gradient(90deg,#e0f2fe,#f0f9ff);color:#0369a1;font-weight:800;}
.nv-link.active i{color:#0369a1;}
.nv > .nv-link.active::before{content:"";position:absolute;left:-14px;top:9px;bottom:9px;width:3px;border-radius:0 4px 4px 0;background:linear-gradient(180deg,#0ea5e9,#0369a1);}

/* collapsible group */
.nv-group{margin-top:2px;}
.nv-ghd{display:flex;align-items:center;gap:12px;width:100%;background:none;border:none;cursor:pointer;padding:9px 12px;border-radius:11px;color:#5b6172;font-size:15px;font-weight:700;transition:background .16s,color .16s;}
.nv-ghd i.gi{font-size:20px;flex:0 0 22px;text-align:center;color:#a2a8b8;transition:color .16s;}
.nv-ghd .lbl{flex:1;text-align:left;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.nv-ghd .chev{font-size:18px;color:#c4c8d4;transition:transform .24s ease,color .16s;flex:0 0 auto;}
.nv-ghd:hover{background:#f5f6fb;color:#1d1f24;}
.nv-ghd:hover i.gi{color:#0369a1;}
.nv-group.open > .nv-ghd .chev{transform:rotate(180deg);color:#0369a1;}
.nv-group.has-active > .nv-ghd{color:#1d1f24;}
.nv-group.has-active > .nv-ghd i.gi{color:#0369a1;}

/* group body (animated) */
.nv-gbody{display:grid;grid-template-rows:0fr;transition:grid-template-rows .26s ease;}
.nv-group.open > .nv-gbody{grid-template-rows:1fr;}
/* left guide rail running down a group's children (timeline style) */
.nv-gbody > div{overflow:hidden;margin:3px 0 6px 23px;padding-left:14px;border-left:1.6px solid #e5e7eb;}
.nv-gbody .nv-link{padding:7px 11px;font-size:14.5px;font-weight:600;border-radius:9px;}
.nv-gbody .nv-link .dot{display:none;}   /* legacy bullet removed (caused stretched ovals) */
/* connector node on the rail — robust pseudo-element, fixed size, never stretches */
.nv-gbody .nv-link::before{content:"";position:absolute;left:-14px;top:50%;bottom:auto;transform:translate(-50%,-50%);width:5px;height:5px;border-radius:50%;background:#d2d5e1;transition:all .16s ease;}
.nv-gbody .nv-link:hover::before{background:#7dd3fc;}
.nv-gbody .nv-link.active{background:linear-gradient(90deg,#e0f2fe,#f0f9ff);color:#0369a1;font-weight:800;}
.nv-gbody .nv-link.active::before{width:7px;height:7px;background:#0369a1;box-shadow:0 0 0 3px #e0f2fe;}

/* collapse (icon-rail) toggle button */
.nv-collapse-btn{display:none;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;border:1px solid #eef0f4;background:#fff;color:#9aa1b2;cursor:pointer;transition:all .15s;flex:0 0 auto;}
.nv-collapse-btn:hover{color:#1d4ed8;border-color:#bfdbfe;background:#f5f7ff;}
@media(min-width:992px){
  .nv-collapse-btn{display:inline-flex;}
  .button-close-fullsidebar{display:none !important;}  /* mobile-only close button */
}

/* ── desktop icon-rail collapsed mode (hover-to-expand overlay) ── */
@media(min-width:992px){
  body.nv-min{ --highdmin-sidenav-width:74px; }
  body.nv-min .wrapper{ --highdmin-sidenav-width:74px; }
  body.nv-min .sidenav-menu{width:74px !important;transition:width .2s ease;z-index:1001;}
  body.nv-min .page-content{margin-left:74px !important;transition:margin-left .2s ease;}
  body.nv-min .nv-label,
  body.nv-min .nv-ghd .lbl,
  body.nv-min .nv-ghd .chev{opacity:0;pointer-events:none;}
  body.nv-min .nv-gbody{grid-template-rows:0fr !important;}
  body.nv-min .nv-link.active::before{display:none;}
  /* center the icons in the collapsed rail */
  body.nv-min .nv-link,body.nv-min .nv-ghd{justify-content:center;}
  /* logo: full wordmark → small icon when collapsed, centered in the rail */
  body.nv-min .logo{justify-content:center;padding-left:0;padding-right:0;}
  body.nv-min .logo .logo-lg{display:none !important;}
  body.nv-min .logo .logo-sm{display:inline-block !important;}
  body.nv-min .logo .logo-sm img{width:34px;height:auto;}
  /* hover reveals the full rail as an overlay (content stays put) */
  body.nv-min .sidenav-menu:hover{width:248px !important;box-shadow:8px 0 30px rgba(17, 17, 17,.12) !important;}
  body.nv-min .sidenav-menu:hover .nv-label,
  body.nv-min .sidenav-menu:hover .nv-ghd .lbl,
  body.nv-min .sidenav-menu:hover .nv-ghd .chev{opacity:1;pointer-events:auto;transition:opacity .15s .05s;}
  body.nv-min .sidenav-menu:hover .nv-link,
  body.nv-min .sidenav-menu:hover .nv-ghd{justify-content:flex-start;}
  body.nv-min .sidenav-menu:hover .nv-group.open > .nv-gbody{grid-template-rows:1fr !important;}
  /* hover-expanded: restore the full wordmark */
  body.nv-min .sidenav-menu:hover .logo{justify-content:flex-start;}
  body.nv-min .sidenav-menu:hover .logo .logo-lg{display:inline-block !important;}
  body.nv-min .sidenav-menu:hover .logo .logo-sm{display:none !important;}
}
</style>

<!-- Sidenav Menu Start -->
<div class="sidenav-menu">
    <a href="<?= base_url() ?>" class="logo">
        <span class="logo-light">
            <span class="logo-lg"><img src="<?= base_url('assets/images/logo.svg?v='.@filemtime(FCPATH.'assets/images/logo.svg')) ?>" alt="NATOPERA"></span>
            <span class="logo-sm"><img src="<?= base_url('assets/images/logo-sm.png?v='.@filemtime(FCPATH.'assets/images/logo-sm.png')) ?>" alt="NATOPERA"></span>
        </span>
        <span class="logo-dark">
            <span class="logo-lg"><img src="<?= base_url('assets/images/logo.svg?v='.@filemtime(FCPATH.'assets/images/logo.svg')) ?>" alt="NATOPERA"></span>
            <span class="logo-sm"><img src="<?= base_url('assets/images/logo-sm.png?v='.@filemtime(FCPATH.'assets/images/logo-sm.png')) ?>" alt="NATOPERA"></span>
        </span>
    </a>
    <!-- Mobile off-canvas close (hidden on desktop); legacy theme hover-collapse button removed in favour of #nvCollapse -->
    <button class="button-close-fullsidebar"><i class="ri-close-line align-middle"></i></button>

    <div data-simplebar>
        <nav class="nv">
            <!-- collapse toggle (profile is shown in the top header) -->
            <div class="nv-toolbar">
                <button class="nv-collapse-btn" id="nvCollapse" title="Collapse menu"><i class="ri-contract-left-line"></i></button>
            </div>

            <?php foreach ($nav as $row): ?>
                <?php if ($row[0] === 'item'):
                    [, $label, $route, $icon] = $row;
                    $perm = $row[4] ?? null;
                    if ($perm && function_exists('has_permission') && !has_permission($perm)) continue;
                    $act = $isActive($route) ? ' active' : ''; ?>
                    <a class="nv-link<?= $act ?>" href="<?= base_url($route) ?>">
                        <i class="<?= $icon ?>"></i><span class="nv-label"><?= esc($label) ?></span>
                    </a>
                <?php else:
                    [, $label, $icon, $items] = $row;
                    // a group is "open" if it contains the active page
                    $hasActive = false;
                    foreach ($items as $it) { if ($isActive($it[1])) { $hasActive = true; break; } }
                    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $label));
                ?>
                    <div class="nv-group<?= $hasActive ? ' open has-active' : '' ?>" data-group="<?= $slug ?>">
                        <button type="button" class="nv-ghd">
                            <i class="gi <?= $icon ?>"></i>
                            <span class="lbl"><?= esc($label) ?></span>
                            <i class="chev ri-arrow-down-s-line"></i>
                        </button>
                        <div class="nv-gbody"><div>
                            <?php foreach ($items as $it): $a = $isActive($it[1]) ? ' active' : ''; ?>
                                <a class="nv-link<?= $a ?>" href="<?= base_url($it[1]) ?>">
                                    <span class="dot"></span><span class="nv-label"><?= esc($it[0]) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div></div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>
</div>
<!-- Sidenav Menu End -->

<script>
(function () {
    const LS_OPEN = 'nv_open_groups', LS_MIN = 'nv_min';

    // ── collapsible groups (persisted) ──────────────────────────────
    let openSet;
    try { openSet = new Set(JSON.parse(localStorage.getItem(LS_OPEN) || '[]')); } catch (e) { openSet = new Set(); }

    document.querySelectorAll('.nv-group').forEach(g => {
        const slug = g.dataset.group;
        // restore persisted state (active group always open, set above)
        if (openSet.has(slug)) g.classList.add('open');
        g.querySelector('.nv-ghd').addEventListener('click', () => {
            const open = g.classList.toggle('open');
            open ? openSet.add(slug) : openSet.delete(slug);
            localStorage.setItem(LS_OPEN, JSON.stringify([...openSet]));
        });
    });

    // ── desktop icon-rail collapse (persisted) ──────────────────────
    const body = document.body, btn = document.getElementById('nvCollapse');
    if (localStorage.getItem(LS_MIN) === '1') body.classList.add('nv-min');
    const syncIcon = () => { if (btn) btn.querySelector('i').className =
        body.classList.contains('nv-min') ? 'ri-contract-right-line' : 'ri-contract-left-line'; };
    syncIcon();
    if (btn) btn.addEventListener('click', () => {
        const min = body.classList.toggle('nv-min');
        localStorage.setItem(LS_MIN, min ? '1' : '0');
        syncIcon();
        window.dispatchEvent(new Event('resize')); // let charts re-flow
    });
})();
</script>
