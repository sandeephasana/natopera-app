<?php
/**
 * NATOPERA — SaaS topbar (new navigation).
 * Left: brand · drawer/panel toggle · global search.
 * Right: quick-create · theme · notifications · profile.
 *
 * Notification data mirrors the classic topbar exactly (same model + role map)
 * so behaviour is unchanged. The classic partials are left untouched.
 */
$role        = session()->get('user_role');
$userName    = session()->get('user_name') ?? 'User';
$userAvatar  = session()->get('user_avatar') ?? 'assets/images/users/avatar-1.jpg';
$roleLabel   = ucwords(str_replace('_', ' ', (string) $role));

// profile destination per role
$profileUrl = match (true) {
    $role === 'employee'                              => 'employee/profile',
    $role === 'student'                               => 'student/profile',
    in_array($role, ['teacher', 'asst_teacher'], true) => 'teacher/profile',
    default                                           => 'admin/profile',
};

// Role-based Calendar Workspace — lives in the top navbar (NOT a sidebar page).
$calUrl = match (true) {
    in_array($role, ['teacher', 'asst_teacher'], true)                              => 'teacher/calendar',
    $role === 'student'                                                             => 'student/calendar',
    in_array($role, ['school_admin', 'staff', 'affiliate_admin', 'super_admin'], true) => 'admin/calendar',
    default                                                                         => null,
};

// notifications — NATOPERA SaaS roles use the unified nato_notifications feed
// (students by student_id, staff/teachers/admins by user_id). Legacy HR roles
// keep the original Notification model untouched.
helper('notify');
$me        = notify_principal();
$natoRoles = ['student', 'school_admin', 'affiliate_admin', 'rental_affiliate_admin', 'staff', 'teacher', 'asst_teacher', 'super_admin'];
$natoMode  = $me && in_array($role, $natoRoles, true);

$userId      = session()->get('user_id');
$unreadCount = 0;
$notifs      = [];
$natoFeed    = [];

if ($natoMode) {
    $nm          = new \App\Models\NotificationModel();
    $unreadCount = $nm->unreadFor($me['col'], $me['id']);
    $natoFeed    = $nm->feedFor($me['col'], $me['id'], 10);
    $notifRole   = 'notify';            // "view all" → /notify center
} else {
    // Legacy HR roles (Super Admin, Admin, Manager, Team Lead) no longer have notifications 
    // since App\Models\Database and App\Models\Notification were deprecated/deleted.
    $notifRole   = in_array($role, ['Super Admin', 'Admin', 'Manager', 'Team Lead'], true) ? 'admin' : 'employee';
}

$quickCreate      = function_exists('saas_quick_create') ? saas_quick_create() : [];
// A Rental Affiliate's quick-create list is its own action shortcuts, not "create a record" — label it accordingly.
$quickCreateLabel = ($role === 'affiliate_admin' && (int) session()->get('is_rental') === 1) ? 'Quick Actions' : 'Add';   // V5.9.603 — was "Create"
?>
<script>
  // shared config for assets/js/saas-nav.js (notification AJAX, base url)
  window.SAAS_NAV = Object.assign(window.SAAS_NAV || {}, {
    baseUrl: <?= json_encode(rtrim(base_url(), '/')) ?>,
    notifRole: <?= json_encode($notifRole) ?>
  });
</script>

<header class="saas-topbar">
    <!-- brand -->
    <a href="<?= base_url() ?>" class="tb-brand" aria-label="NATOPERA home">
        <span class="saas-brandmark"><img src="<?= base_url('assets/images/logo-sm.png?v=' . @filemtime(FCPATH . 'assets/images/logo-sm.png')) ?>" alt="NATOPERA"></span>
        <span class="tb-wordmark">NATOPERA</span>
    </a>

    <!-- mobile drawer toggle -->
    <button class="tb-icon-btn saas-only-mobile" id="saasDrawerToggle" type="button" aria-label="Open menu">
        <i class="ri-menu-2-line"></i>
    </button>

    <!-- desktop context-panel toggle -->
    <button class="tb-icon-btn saas-only-desktop" id="saasPanelToggle" type="button" title="Toggle panel" aria-label="Toggle navigation panel">
        <i class="ri-side-bar-line"></i>
    </button>

    <!-- page title -->
    <h1 class="tb-title" data-tour="page-title"><?= isset($title) ? esc($title) : 'Welcome' ?></h1>

    <!-- global search trigger -> command palette -->
    <button class="tb-search" id="saasSearchBtn" type="button" aria-label="Search" data-tour="search">
        <i class="ri-search-line"></i>
        <span class="tb-search-label">Search pages &amp; actions…</span>
    </button>

    <div class="tb-right">

        <!-- quick create -->
        <?php if (! empty($quickCreate)): ?>
        <div class="dropdown">
            <button class="tb-create" type="button" data-bs-toggle="dropdown" data-bs-offset="0,12" aria-expanded="false">
                <i class="ri-add-line"></i><span class="tb-create-label"><?= esc($quickCreateLabel) ?></span>
            </button>
            <div class="dropdown-menu dropdown-menu-end saas-menu" style="width:248px;">
                <div class="saas-menu-head"><h6><?= esc($quickCreateLabel) ?></h6></div>
                <?php foreach ($quickCreate as $qc): ?>
                    <a class="dropdown-item" href="<?= base_url($qc['route']) ?>">
                        <span class="qc-chip"><i class="<?= esc($qc['icon'], 'attr') ?>"></i></span>
                        <span><?= esc($qc['text'] ?? ('New ' . $qc['label'])) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- light / dark (reuses theme's app.js handler via #light-dark-mode) -->
        <button class="tb-icon-btn saas-only-desktop" id="light-dark-mode" type="button" title="Toggle theme" aria-label="Toggle theme">
            <i class="ri-moon-line"></i>
        </button>

        <!-- calendar workspace (role-based; replaces the sidebar Calendar) -->
        <?php if ($calUrl): ?>
        <a class="tb-icon-btn tb-cal tb-d-only" href="<?= base_url($calUrl) ?>" title="Calendar" aria-label="Calendar workspace">
            <i class="ri-calendar-2-line"></i>
        </a>
        <?php endif; ?>

        <!-- help centre (V1.1) — opens the drawer from partials/help_drawer -->
        <button class="tb-icon-btn tb-help tb-d-only" type="button" data-help-open title="Help Center" aria-label="Open Help Center" data-tour="help">
            <i class="ri-question-line"></i>
        </button>

        <!-- notifications -->
        <div class="dropdown">
            <button class="tb-icon-btn" type="button" data-bs-toggle="dropdown" data-bs-offset="0,12" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications" data-tour="notifications">
                <i class="ri-notification-3-line"></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="tb-badge" id="saasNotiCount"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end saas-menu saas-noti">
                <div class="saas-menu-head">
                    <h6>Notifications</h6>
                    <a href="javascript:void(0);" onclick="<?= $natoMode ? 'natoMarkAll(this)' : 'saasMarkAllNotifications()' ?>">Mark all read</a>
                </div>
                <div class="saas-noti-scroll">
                    <?php if ($natoMode): ?>
                        <?php if (empty($natoFeed)): ?>
                            <div class="saas-noti-empty"><i class="ri-notification-off-line"></i>You're all caught up</div>
                        <?php else: foreach ($natoFeed as $n):
                            [$ntIcon, $ntColor] = notify_type_meta($n['type'] ?? 'general');
                            $isUnread = (int) ($n['is_read'] ?? 0) === 0; ?>
                            <a href="<?= base_url('notify/open/' . (int) $n['id']) ?>" class="saas-noti-item<?= $isUnread ? ' is-unread' : '' ?>">
                                <span class="saas-noti-ic" style="background:<?= $ntColor ?>;"><i class="<?= $ntIcon ?>"></i></span>
                                <span class="flex-grow-1" style="min-width:0;">
                                    <span class="nt-title"><?= esc($n['title']) ?><span class="nt-time"><?= notify_time_ago($n['created_at']) ?></span></span>
                                    <span class="nt-msg d-block"><?= esc($n['body'] ?? '') ?></span>
                                </span>
                                <?php if ($isUnread): ?><span class="nt-dot"></span><?php endif; ?>
                            </a>
                        <?php endforeach; endif; ?>
                    <?php elseif (empty($notifs)): ?>
                        <div class="saas-noti-empty"><i class="ri-notification-off-line"></i>You're all caught up</div>
                    <?php else: ?>
                        <?php foreach ($notifs as $notif):
                            $ntTitle = 'Notification';
                            $ntIcon  = 'ri-notification-3-line';
                            $ntColor = '#0369a1';
                            $type    = $notif['type'] ?? '';
                            if ($type === 'leave' || $type === 'leave_request') {
                                $ntTitle = 'Leave Update';  $ntIcon = 'ri-calendar-check-line'; $ntColor = '#0ea5e9';
                            } elseif ($type === 'payslip') {
                                $ntTitle = 'Payslip Update'; $ntIcon = 'ri-file-paper-2-line';   $ntColor = '#0ea5e9';
                            } elseif ($type === 'payment') {
                                $ntTitle = 'Payment';        $ntIcon = 'ri-secure-payment-line'; $ntColor = '#16a34a';
                            }
                            $isUnread = (int) ($notif['is_read'] ?? 0) === 0;
                        ?>
                            <a href="javascript:void(0);" id="saas-notif-<?= (int) $notif['id'] ?>"
                               onclick="saasOpenNotification(<?= (int) $notif['id'] ?>, '<?= base_url($notif['redirect_url'] ?? '') ?>')"
                               class="saas-noti-item<?= $isUnread ? ' is-unread' : '' ?>">
                                <span class="saas-noti-ic" style="background:<?= $ntColor ?>;"><i class="<?= $ntIcon ?>"></i></span>
                                <span class="flex-grow-1" style="min-width:0;">
                                    <span class="nt-title"><?= esc($ntTitle) ?><span class="nt-time"><?= date('d M · H:i', strtotime($notif['created_at'])) ?></span></span>
                                    <span class="nt-msg d-block"><?= esc($notif['message'] ?? '') ?></span>
                                </span>
                                <?php if ($isUnread): ?><span class="nt-dot"></span><?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <a class="saas-noti-foot" href="<?= $natoMode ? base_url('notify') : base_url($notifRole . '/notifications') ?>">View all notifications</a>
                <?php if ($natoMode): ?>
                <script>
                function natoMarkAll(el){ fetch('<?= base_url('notify/read-all') ?>',{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(()=>location.reload()); }
                (function(){ // keep the badge fresh without a full reload
                  var b=document.getElementById('saasNotiCount');
                  setInterval(function(){ fetch('<?= base_url('notify/feed') ?>',{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()).then(d=>{ if(!b)return; if(d.count>0){ b.style.display=''; b.textContent=d.count>99?'99+':d.count; } else { b.style.display='none'; } }).catch(()=>{}); }, 60000);
                })();
                </script>
                <?php endif; ?>
            </div>
        </div>

        <!-- profile -->
        <div class="dropdown">
            <div class="tb-user" data-bs-toggle="dropdown" data-bs-offset="0,12" role="button" aria-expanded="false" data-tour="profile">
                <img src="<?= base_url($userAvatar) ?>?v=<?= time() ?>" alt="<?= esc($userName, 'attr') ?>">
                <span class="tb-user-meta">
                    <span class="tb-user-name d-block"><?= esc($userName) ?></span>
                    <span class="tb-user-role d-block"><?= esc($roleLabel) ?></span>
                </span>
                <i class="ri-arrow-down-s-line saas-only-desktop" style="color:#282828;"></i>
            </div>
            <div class="dropdown-menu dropdown-menu-end saas-menu" style="width:260px;">
                <div class="saas-profile-card">
                    <img src="<?= base_url($userAvatar) ?>?v=<?= time() ?>" alt="<?= esc($userName, 'attr') ?>">
                    <span style="min-width:0;">
                        <span class="nm d-block text-truncate"><?= esc($userName) ?></span>
                        <span class="rl d-block"><?= esc($roleLabel) ?></span>
                    </span>
                </div>
                <div class="dropdown-divider"></div>

                <a class="dropdown-item" href="<?= base_url($profileUrl) ?>"><i class="ri-account-circle-line"></i>My Profile</a>

                <?php // V5.7.019 — phones: Calendar / Help / theme live here instead of the top bar (hidden above 600px). ?>
                <?php if ($calUrl): ?>
                <a class="dropdown-item tb-m-only" href="<?= base_url($calUrl) ?>"><i class="ri-calendar-2-line"></i>Calendar</a>
                <?php endif; ?>
                <a class="dropdown-item tb-m-only" href="javascript:void(0);" data-help-open><i class="ri-question-line"></i>Help Center</a>
                <a class="dropdown-item tb-m-only" href="javascript:void(0);" onclick="document.getElementById('light-dark-mode').click();"><i class="ri-moon-clear-line"></i>Dark mode<span class="md-switch ms-auto" aria-hidden="true"><span></span></span></a>

                <?php // E012.2: Teams, System Users (RBAC) and Work Types removed — all three
                      // are legacy Administrative Management Tool whose models/tables went in the nato_ refactor, so
                      // every link 500'd. has_permission() returns true for super_admin, so a
                      // super admin saw all of them. Their routes are gone; see Config/Routes.php. ?>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item text-danger fw-bold" href="<?= base_url('logout') ?>"><i class="ri-logout-box-line"></i>Sign out</a>
            </div>
        </div>
    </div>
</header>
