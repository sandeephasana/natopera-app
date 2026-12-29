<!-- Color Top line -->
<div class="color-line"></div>

<!-- Topbar Start -->
<header class="app-topbar">
    <div class="page-container topbar-menu">
        <div class="d-flex align-items-center gap-2">

            <!-- Brand Logo -->
            <a href="<?= base_url() ?>" class="logo">
                <span class="logo-light">
                    <span class="logo-lg"><img src="<?= base_url('assets/images/logo.svg?v=' . @filemtime(FCPATH.'assets/images/logo.svg')) ?>" alt="NATOPERA"></span>
                    <span class="logo-sm"><img src="<?= base_url('assets/images/logo-sm.png?v=' . @filemtime(FCPATH.'assets/images/logo-sm.png')) ?>" alt="NATOPERA"></span>
                </span>

                <span class="logo-dark">
                    <span class="logo-lg"><img src="<?= base_url('assets/images/logo.svg?v=' . @filemtime(FCPATH.'assets/images/logo.svg')) ?>" alt="NATOPERA"></span>
                    <span class="logo-sm"><img src="<?= base_url('assets/images/logo-sm.png?v=' . @filemtime(FCPATH.'assets/images/logo-sm.png')) ?>" alt="NATOPERA"></span>
                </span>
            </a>

            <!-- Sidebar Menu Toggle Button -->
            <button class="sidenav-toggle-button px-2">
                <i class="ri-menu-5-line fs-24"></i>
            </button>

            <!-- Horizontal Menu Toggle Button -->
            <button class="topnav-toggle-button px-2" data-bs-toggle="collapse" data-bs-target="#topnav-menu-content">
                <i class="ri-menu-5-line fs-24"></i>
            </button>

            <!-- Topbar Page Title -->
            <div class="topbar-item d-none d-md-flex">
                <?php if (isset($title)): ?>
                    <div>
                        <h4 class="ds-page-title fs-18 fw-bold mb-0"><?= $title ?></h4>
                    </div>
                <?php endif ?>

                <?php if (!isset($title)): ?>
                    <div>
                        <h4 class="ds-page-title fs-18 fw-bold mb-0">Welcome!</h4>
                    </div>
                <?php endif ?>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">

            <!-- Light/Dark Mode Button -->
            <div class="topbar-item d-none d-sm-flex">
                <button class="topbar-link" id="light-dark-mode" type="button">
                    <i class="ri-moon-line fs-22"></i>
                </button>
            </div>

            <!-- Notification Bell -->
            <div class="topbar-item">
                <div class="dropdown">
                    <!-- PHP logic to fetch data -->
                    <?php
                        $notifModel = new \App\Models\Notification();
                        $userId = session()->get('user_id');
                        $userRole = session()->get('user_role');
                        $isAdmin = in_array($userRole, ['Super Admin', 'Admin', 'Manager', 'Team Lead']);
                        $role = $isAdmin ? 'admin' : 'employee';
                        $unreadCount = 0;
                        $notifs = [];
                        
                        if($userId) {
                            $unreadCount = $notifModel->getUnreadCount($userId, $role);
                            $notifs = $notifModel->getNotifications($userId, $role, 10);
                        }
                    ?>
                    
                    <!-- help centre (V1.1) — opens the drawer from partials/help_drawer -->
                    <button class="topbar-link" type="button" data-help-open
                            title="Help Center" aria-label="Open Help Center">
                        <i class="ri-question-line fs-22"></i>
                    </button>

                    <button class="topbar-link dropdown-toggle drop-arrow-none" data-bs-toggle="dropdown"
                        data-bs-offset="0,25" type="button" aria-haspopup="false" aria-expanded="false" id="notifDropdown">

                        <?php if($unreadCount > 0): ?>
                        <i class="ri-notification-snooze-line animate-ring fs-22"></i>
                        <span class="ds-badge bg-danger rounded-circle noti-icon-badge" id="noti-count"><?= $unreadCount ?></span>
                        <?php else: ?>
                        <i class="ri-notification-2-line fs-22"></i>
                        <?php endif ?>
                    </button>

                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-animated text-black" aria-labelledby="notifDropdown" style="width: 320px;">
                        <div class="dropdown-header noti-title d-flex justify-content-between align-items-center">
                            <h6 class="text-overflow m-0">Notifications</h6>
                             <a href="javascript:void(0);" class="text-muted fs-12" onclick="markAllNotificationsRead()">Make all read</a>
                        </div>
                        
                        <div class="noti-scroll" id="noti-list" style="max-height: 300px; overflow-y: auto;">
                            <?php if(empty($notifs)): ?>
                                <div class="text-center p-4">
                                    <small class="text-muted">No notifications</small>
                                </div>
                            <?php else: ?>
                                <?php foreach($notifs as $notif): ?>
                                    <?php
                                        // Determine display properties based on type
                                        $title = 'Notification';
                                        $icon = 'ri-notification-3-line';
                                        $color = '#0dcaf0'; // Default Blue

                                        if ($notif['type'] == 'leave' || $notif['type'] == 'leave_request') {
                                            $title = 'Leave Update';
                                            $icon = 'ri-calendar-check-line';
                                            $color = '#4299c1'; // Purple
                                        } elseif ($notif['type'] == 'payslip') {
                                            $title = 'Payslip Update';
                                            $icon = 'ri-file-paper-2-line';
                                            $color = '#0dcaf0'; // Blue
                                        }
                                    ?>
                                    <div class="dropdown-item notify-item <?= $notif['is_read'] == 0 ? 'bg-light' : '' ?> p-0 position-relative" id="notif-item-<?= $notif['id'] ?>">
                                        <a href="javascript:void(0);" 
                                           onclick="handleNotificationClick(<?= $notif['id'] ?>, '<?= base_url($notif['redirect_url']) ?>')"
                                           class="d-flex align-items-start p-2 text-reset text-decoration-none pe-4" style="height: 100%;">
                                            <div class="notify-icon d-flex align-items-center justify-content-center rounded-circle text-white me-2" style="width: 32px; height: 32px; background-color: <?= $color ?>;">
                                                <i class="<?= $icon ?> fs-16"></i>
                                            </div>
                                            <div class="flex-grow-1" style="min-width: 0;">
                                                 <h5 class="notify-details fs-13 mb-1 fw-bold text-dark text-truncate">
                                                     <?= $title ?>
                                                    <small class="text-muted float-end fs-10 fw-normal"><?= date('H:i', strtotime($notif['created_at'])) ?></small>
                                                 </h5>
                                                 <p class="notify-details-desc text-muted mb-1 fs-12 text-wrap" style="line-height: 1.3;"><?= htmlspecialchars($notif['message']) ?></p>
                                                 <small class="text-muted fs-10"><?= date('d M', strtotime($notif['created_at'])) ?></small>
                                            </div>
                                            <?php if($notif['is_read'] == 0): ?>
                                                <div class="ms-1 d-flex align-items-center h-100">
                                                    <span class="ds-badge bg-danger rounded-circle p-1" style="width: 8px; height: 8px;"> </span>
                                                </div>
                                            <?php endif; ?>
                                        </a>
                                        
                                        <button onclick="deleteNotification(event, <?= $notif['id'] ?>)" 
                                                class="btn btn-link link-danger p-0 position-absolute end-0 top-0 mt-2 me-2 border-0 bg-transparent opacity-50 hover-opacity-100" 
                                                style="width: 20px; height: 20px; text-decoration: none; z-index: 5;" title="Remove">
                                            <i class="ri-close-circle-line fs-16"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <a href="<?= base_url($role . '/notifications') ?>" class="dropdown-item text-center text-primary notify-item notify-all border-top">
                            View All <i class="ri-arrow-right-line ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>

            <script>
            function handleNotificationClick(id, url) {
                const role = '<?= in_array(session()->get('user_role'), ['Super Admin', 'Admin', 'Manager', 'Team Lead']) ? 'admin' : 'employee' ?>';
                fetch('<?= base_url() ?>/' + role + '/notifications/markRead/' + id)
                    .then(response => response.json())
                    .then(data => {
                        window.location.href = url;
                    });
            }
            
            function deleteNotification(e, id) {
                e.stopPropagation(); // Prevent triggering the click on the item
                if(!confirm('Delete this notification?')) return;
                
                const role = '<?= in_array(session()->get('user_role'), ['Super Admin', 'Admin', 'Manager', 'Team Lead']) ? 'admin' : 'employee' ?>';
                fetch('<?= base_url() ?>/' + role + '/notifications/delete/' + id)
                    .then(response => response.json())
                    .then(data => {
                        if(data.status === 'success') {
                            // Remove element from DOM or Reload
                            // Reload is safer to update count as well without complex DOM logic
                            // Or simple remove and decrement count text
                            const item = document.getElementById('notif-item-' + id);
                            if(item) {
                                item.remove();
                                // Optional: Update count badge
                                const badge = document.getElementById('noti-count');
                                let count = parseInt(badge.innerText);
                                // We don't know if it was read or unread just by ID easily here without looking at DOM
                                // But re-fetching count or reloading is easiest
                                location.reload();
                            }
                        }
                    });
            }
            
            function markAllNotificationsRead() {
                 const role = '<?= in_array(session()->get('user_role'), ['Super Admin', 'Admin', 'Manager', 'Team Lead']) ? 'admin' : 'employee' ?>';
                 fetch('<?= base_url() ?>/' + role + '/notifications/markAllRead')
                    .then(response => response.json())
                    .then(data => {
                        if(data.status === 'success') {
                            location.reload();
                        }
                    });
            }
            </script>

            <!-- User Dropdown -->
            <div class="topbar-item nav-user">
                <div class="dropdown">
                    <a class="topbar-link dropdown-toggle drop-arrow-none px-2" data-bs-toggle="dropdown"
                        data-bs-offset="0,25" type="button" aria-haspopup="false" aria-expanded="false">
                        <img src="<?= base_url(session()->get('user_avatar') ?? 'assets/images/users/avatar-1.jpg') ?>?v=<?= time() ?>" width="32" class="rounded-circle me-lg-2 d-flex"
                            alt="user-image">
                        <span class="d-lg-flex flex-column gap-1 d-none">
                            <h5 class="my-0"><?= session()->get('user_name') ?? 'User' ?></h5>
                        </span>
                        <i class="ri-arrow-down-s-line d-none d-lg-block align-middle ms-2"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <!-- item-->
                        <div class="dropdown-header noti-title">
                            <h6 class="text-overflow m-0">Welcome !</h6>
                        </div>

                        <!-- item-->
                        <?php if (session()->get('user_role') == 'employee'): ?>
                        <a href="<?= base_url('employee/profile') ?>" class="dropdown-item">
                            <i class="ri-account-circle-line me-1 fs-16 align-middle"></i>
                            <span class="align-middle">My Account</span>
                        </a>
                        <?php else: ?>
                         <a href="<?= base_url('admin/profile') ?>" class="dropdown-item">
                            <i class="ri-account-circle-line me-1 fs-16 align-middle"></i>
                            <span class="align-middle">My Account</span>
                        </a>

                        <?php // E012.2: Teams, System Users (RBAC) and Work Types removed — legacy
                              // Administrative Management Tool whose models/tables went in the nato_ refactor, so all
                              // three links 500'd. Mirrors partials/nav/topbar.php (the default shell). ?>
                        <?php endif; ?>

                        <div class="dropdown-divider"></div>

                        <!-- item-->
                        <a href="<?= base_url('logout') ?>" class="dropdown-item active fw-semibold text-danger">
                            <i class="ri-logout-box-line me-1 fs-16 align-middle"></i>
                            <span class="align-middle">Sign Out</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<!-- Topbar End -->
