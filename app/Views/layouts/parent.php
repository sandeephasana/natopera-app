<?php
  helper('notify');
  $pm        = new \App\Models\ParentModel();
  $pEmail    = (string) session()->get('parent_email');
  $pTenant   = (int) session()->get('tenant_id');
  $pChildren = $pm->children($pEmail, $pTenant);
  $pActive   = (int) session()->get('active_child_id');
  $pUnread   = $pm->unreadCount($pEmail, $pTenant);

  // Unread message count for the Messages badge
  $pdb        = \Config\Database::connect();
  $pPRow      = $pdb->table('nato_parent_accounts')
      ->select('id')->where('email', $pEmail)->where('tenant_id', $pTenant)
      ->get()->getRowArray();
  $pParentId  = $pPRow ? (int)$pPRow['id'] : 0;
  $pUnreadMsgs = $pParentId ? (new \App\Models\ConversationModel())->totalUnread($pTenant, $pParentId, 'parent') : 0;

  $pActiveChild = null;
  foreach ($pChildren as $pc) { if ((int) $pc['id'] === $pActive) { $pActiveChild = $pc; break; } }
  $cur = service('uri')->getPath();

  // [route, icon, label, badge_count]
  $navItems = [
      ['parent/dashboard',      'ri-dashboard-line',       'Dashboard',     0],
      ['parent/child',          'ri-user-star-line',        'Child 360°',    0],
      ['parent/fees',           'ri-wallet-3-line',         'Family Fees',   0],
      ['parent/products',       'ri-shopping-bag-3-line',   'School Resources', 0],
      ['parent/messages',       'ri-message-3-line',        'Messages',      $pUnreadMsgs],
      ['parent/notifications',  'ri-notification-3-line',   'Notifications', $pUnread],
      ['parent/profile',        'ri-user-settings-line',    'My Profile',    0],
  ];
?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="utf-8">
<meta name="csrf-token" content="<?= csrf_hash() ?>"
      data-name="<?= csrf_token() ?>" data-header="<?= config('Security')->headerName ?>">
<script src="<?= base_url('assets/js/csrf.js?v=' . @filemtime(FCPATH . 'assets/js/csrf.js')) ?>"></script>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($title) ? esc($title) . ' · ' : '' ?>Parent Portal · NATOPERA</title>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
<link href="<?= base_url('assets/css/theme.css?v='          . @filemtime(FCPATH . 'assets/css/theme.css')) ?>"          rel="stylesheet" type="text/css">
<link href="<?= base_url('assets/css/components.css?v='     . @filemtime(FCPATH . 'assets/css/components.css')) ?>"     rel="stylesheet" type="text/css">
<link href="<?= base_url('assets/css/dark-theme.css?v='     . @filemtime(FCPATH . 'assets/css/dark-theme.css')) ?>"     rel="stylesheet" type="text/css">
<link href="<?= base_url('assets/css/natopera-tokens.css?v='. @filemtime(FCPATH . 'assets/css/natopera-tokens.css')) ?>" rel="stylesheet" type="text/css">
<link href="<?= base_url('assets/css/saas-dark.css?v='      . @filemtime(FCPATH . 'assets/css/saas-dark.css')) ?>"      rel="stylesheet" type="text/css">
<link href="<?= base_url('assets/css/command-center.css?v='. @filemtime(FCPATH . 'assets/css/command-center.css')) ?>" rel="stylesheet" type="text/css">
<link href="<?= base_url('assets/css/help.css?v=' . @filemtime(FCPATH . 'assets/css/help.css')) ?>" rel="stylesheet" type="text/css">
<!-- V1.6.002: global motion & interaction system (shared, presentation only) -->
<link href="<?= base_url('assets/css/motion.css?v='. @filemtime(FCPATH . 'assets/css/motion.css')) ?>" rel="stylesheet" type="text/css">
<script defer src="<?= base_url('assets/js/ui.js?v=' . @filemtime(FCPATH . 'assets/js/ui.js')) ?>"></script>
<!-- V5.8.000: application-wide phone layer (all rules ≤600px; desktop untouched) -->
<link href="<?= base_url('assets/css/mobile-app.css?v=' . @filemtime(FCPATH . 'assets/css/mobile-app.css')) ?>" rel="stylesheet" type="text/css" />
<script defer src="<?= base_url('assets/js/mobile-app.js?v=' . @filemtime(FCPATH . 'assets/js/mobile-app.js')) ?>"></script>
<!-- V5.7.001: smart Back links ([data-back]) -->
<script defer src="<?= base_url('assets/js/back-nav.js?v=' . @filemtime(FCPATH . 'assets/js/back-nav.js')) ?>" data-base="<?= esc(base_url(), 'attr') ?>" data-role="<?= esc((string) session()->get('user_role'), 'attr') ?>" data-rental="<?= session()->get('is_rental') ? '1' : '0' ?>"></script>
<script defer src="<?= base_url('assets/js/keep-scroll.js?v=' . @filemtime(FCPATH . 'assets/js/keep-scroll.js')) ?>"></script><!-- V5.9.622 keep scroll on same-page filter reloads -->
<style>
*{box-sizing:border-box;}
body{margin:0;font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);color:var(--text-primary);}
a{text-decoration:none;color:inherit;}
.ptop{position:sticky;top:0;z-index:50;background:var(--card-surface);border-bottom:1px solid var(--border-default);
      display:flex;align-items:center;gap:14px;padding:11px 20px;box-shadow:0 1px 8px rgba(17, 24, 39,.04);}
.pbrand{display:flex;align-items:center;gap:9px;font-weight:900;font-size:18px;color:var(--accent-text);}
.pbrand i{font-size:24px;}
.ptop-sp{flex:1;}
.phamburger{display:none;width:38px;height:38px;border-radius:11px;border:1px solid var(--border-default);
            background:var(--card-surface);align-items:center;justify-content:center;
            font-size:22px;color:var(--text-secondary);cursor:pointer;flex:0 0 auto;}
@media(max-width:820px){.phamburger{display:flex;}}
/* V5.8.000 — phone: parent drawer as a floating glass panel (matches the staff drawer) */
@media(max-width:600px){
  .pmobile-overlay{background:rgba(15,23,42,.28);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);}
  .pmobile-drawer{top:8px;bottom:8px;left:8px;width:280px;max-width:calc(100vw - 56px);border-radius:26px;overflow-y:auto;
    background:rgba(255,255,255,.78);backdrop-filter:blur(24px) saturate(180%);-webkit-backdrop-filter:blur(24px) saturate(180%);
    border:1px solid rgba(255,255,255,.7);box-shadow:0 30px 60px -20px rgba(15,23,42,.45);transform:translateX(calc(-100% - 16px));
    transition:transform .42s cubic-bezier(.22,1,.36,1);}
  .pmobile-drawer .pnav{border-radius:14px;min-height:46px;}
  .pmobile-drawer .pnav.on{background:rgba(37,99,235,.1);color:#1d4ed8;}
  html[data-bs-theme="dark"] .pmobile-drawer{background:rgba(24,26,32,.8);border-color:rgba(255,255,255,.08);}
}
/* V5.7.018 — phone top bar fits 390px: brand icon only, child switcher shows avatar + chevron */
@media(max-width:600px){.ptop{gap:8px;padding:10px 12px;}.pbrand{font-size:0;gap:0;}.pbrand > span{display:none;}
  .dd-btn{padding:5px 7px;gap:4px;}.dd-btn > span:not(.av){display:none;}.pbell{width:36px;height:36px;}}
.dd{position:relative;}
.dd-btn{display:inline-flex;align-items:center;gap:8px;background:var(--accent-light);
        border:1px solid var(--border-default);border-radius:11px;padding:7px 12px;font-size:15px;
        font-weight:700;cursor:pointer;font-family:inherit;color:var(--accent-text);}
.dd-menu{display:none;position:absolute;right:0;top:calc(100% + 6px);background:var(--card-surface);
         border:1px solid var(--border-default);border-radius:13px;box-shadow:0 12px 30px rgba(0,0,0,.12);
         min-width:230px;overflow:hidden;z-index:60;}
.dd-menu.open{display:block;}
.dd-item{display:flex;align-items:center;gap:10px;padding:10px 14px;font-size:15px;font-weight:600;
         border-bottom:1px solid var(--border-subtle);color:var(--text-primary);}
.dd-item:hover{background:var(--hover-surface);}
.dd-item.on{background:var(--accent-light);color:var(--accent-text);font-weight:800;}
.dd-sub{font-size:13px;color:var(--text-secondary);font-weight:600;}
.av{width:30px;height:30px;border-radius:50%;background:var(--accent-grad);
    color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;
    flex:0 0 auto;overflow:hidden;}
.pbell{position:relative;width:38px;height:38px;border-radius:11px;border:1px solid var(--border-default);
       background:var(--card-surface);display:flex;align-items:center;justify-content:center;
       font-size:20px;color:var(--text-secondary);}
.pbell .badge{position:absolute;top:-5px;right:-5px;background:#ef4444;color:#fff;border-radius:20px;
              font-size:12px;font-weight:800;min-width:17px;height:17px;display:flex;align-items:center;
              justify-content:center;padding:0 4px;}
.pshell{display:flex;min-height:calc(100vh - 61px);}
.pside{width:212px;flex:0 0 auto;background:var(--card-surface);border-right:1px solid var(--border-default);
       padding:16px 12px;}
.pnav{display:flex;align-items:center;gap:11px;padding:10px 13px;border-radius:11px;font-size:15.5px;
      font-weight:700;color:var(--text-secondary);margin-bottom:4px;}
.pnav i{font-size:19px;flex:0 0 auto;}
.pnav-lbl{flex:1;}
.pnav-badge{background:var(--accent);color:#fff;border-radius:20px;font-size:12px;font-weight:800;
            min-width:17px;height:17px;display:flex;align-items:center;justify-content:center;padding:0 4px;}
.pnav:hover{background:var(--accent-light);color:var(--accent-text);}
.pnav.on{background:var(--accent-grad);color:#fff;}
.pnav.on .pnav-badge{background:rgba(255,255,255,.3);}
.pmain{flex:1;min-width:0;}
@media(max-width:820px){.pside{display:none;}}
.plog{display:flex;align-items:center;gap:8px;color:#ef4444;font-weight:700;font-size:15px;
      padding:10px 13px;border-radius:11px;}
.plog:hover{background:var(--bg-danger,#fef2f2);}

/* Mobile nav drawer */
.pmobile-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:90;}
.pmobile-overlay.open{display:block;}
.pmobile-drawer{position:fixed;left:0;top:0;bottom:0;width:240px;background:var(--card-surface);
                border-right:1px solid var(--border-default);z-index:91;padding:16px 12px;
                transform:translateX(-100%);transition:transform .22s ease;}
.pmobile-drawer.open{transform:translateX(0);}
.pmobile-close{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;}
.pmobile-close .pbrand{font-size:17px;}
.pmobile-close button{background:none;border:none;font-size:22px;color:var(--text-secondary);cursor:pointer;padding:4px;}
</style>
</head>
<body>
<header class="ptop">
  <button class="phamburger" onclick="openMobileNav()" aria-label="Menu"><i class="ri-menu-line"></i></button>
  <a href="<?= base_url('parent/dashboard') ?>" class="pbrand">
    <i class="ri-parent-line"></i> NATOPERA
    <span style="font-weight:600;color:var(--text-secondary);font-size:14px;">Parent</span>
  </a>
  <div class="ptop-sp"></div>

  <!-- Child switcher -->
  <div class="dd" id="ddChild">
    <button class="dd-btn" onclick="document.getElementById('childMenu').classList.toggle('open')">
      <span class="av">
        <?php if ($pActiveChild && !empty($pActiveChild['photo']) && is_file(FCPATH.$pActiveChild['photo'])): ?>
          <img src="<?= base_url($pActiveChild['photo']) ?>" style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>
          <?= esc(strtoupper(substr($pActiveChild['name'] ?? 'C', 0, 1))) ?>
        <?php endif; ?>
      </span>
      <span><?= esc($pActiveChild['name'] ?? 'Select child') ?></span>
      <i class="ri-arrow-down-s-line"></i>
    </button>
    <div class="dd-menu" id="childMenu">
      <div style="padding:9px 14px;font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.6px;">
        Switch child (<?= count($pChildren) ?>)
      </div>
      <?php foreach ($pChildren as $pc): ?>
      <a class="dd-item <?= (int)$pc['id'] === $pActive ? 'on' : '' ?>" href="<?= base_url('parent/switch/'.$pc['id']) ?>">
        <span class="av">
          <?php if (!empty($pc['photo']) && is_file(FCPATH.$pc['photo'])): ?>
            <img src="<?= base_url($pc['photo']) ?>" style="width:100%;height:100%;object-fit:cover;">
          <?php else: ?>
            <?= esc(strtoupper(substr($pc['name'], 0, 1))) ?>
          <?php endif; ?>
        </span>
        <span style="flex:1;min-width:0;">
          <?= esc($pc['name']) ?><br>
          <span class="dd-sub"><?= esc($pc['uid'] ?: '') ?></span>
        </span>
        <?php if ((int)$pc['id'] === $pActive): ?>
          <i class="ri-check-line" style="color:var(--accent-text);"></i>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
  </div>

  <button class="pbell" data-cc-open style="border:none;cursor:pointer;" title="Search (⌘K)">
    <i class="ri-search-line"></i>
  </button>

  <button class="pbell" type="button" data-help-open title="Help Center" aria-label="Open Help Center">
    <i class="ri-question-line"></i>
  </button>

  <a class="pbell" href="<?= base_url('parent/notifications') ?>" title="Notifications">
    <i class="ri-notification-3-line"></i>
    <?php if ($pUnread > 0): ?>
      <span class="ds-badge"><?= $pUnread > 99 ? '99+' : $pUnread ?></span>
    <?php endif; ?>
  </a>
</header>

<div class="pshell">
  <aside class="pside">
    <?php foreach ($navItems as [$route, $icon, $label, $badge]):
      $on = str_starts_with($cur, $route)
         || ($route === 'parent/dashboard' && ($cur === 'parent' || $cur === 'parent/dashboard')); ?>
      <a class="pnav <?= $on ? 'on' : '' ?>" href="<?= base_url($route) ?>">
        <i class="<?= $icon ?>"></i>
        <span class="pnav-lbl"><?= $label ?></span>
        <?php if ($badge > 0): ?>
          <span class="pnav-badge"><?= min($badge, 99) ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
    <div style="border-top:1px solid var(--border-default);margin:10px 0;"></div>
    <a class="plog" href="<?= base_url('logout') ?>"><i class="ri-logout-box-r-line"></i> Sign out</a>
    <div style="margin-top:14px;padding:0 13px;font-size:13px;color:var(--text-secondary);">
      <div style="font-weight:700;"><?= esc(session()->get('user_name')) ?></div>
      <?= esc(session()->get('tenant_name') ?: '') ?>
    </div>
  </aside>

  <!-- Mobile nav drawer -->
  <div class="pmobile-overlay" id="mobileOverlay" onclick="closeMobileNav()"></div>
  <div class="pmobile-drawer" id="mobileDrawer">
    <div class="pmobile-close">
      <span class="pbrand"><i class="ri-parent-line"></i> Parent</span>
      <button onclick="closeMobileNav()"><i class="ri-close-line"></i></button>
    </div>
    <?php foreach ($navItems as [$route, $icon, $label, $badge]):
      $on = str_starts_with($cur, $route)
         || ($route === 'parent/dashboard' && ($cur === 'parent' || $cur === 'parent/dashboard')); ?>
      <a class="pnav <?= $on ? 'on' : '' ?>" href="<?= base_url($route) ?>">
        <i class="<?= $icon ?>"></i>
        <span class="pnav-lbl"><?= $label ?></span>
        <?php if ($badge > 0): ?>
          <span class="pnav-badge"><?= min($badge, 99) ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
    <div style="border-top:1px solid var(--border-default);margin:10px 0;"></div>
    <a class="plog" href="<?= base_url('logout') ?>"><i class="ri-logout-box-r-line"></i> Sign out</a>
  </div>

  <main class="pmain">
    <?= $this->renderSection('content') ?>
  </main>

  <?php // V5.8.000 — phone bottom tab bar (hidden above 600px by mobile-app.css); same routes as the sidebar.
  $pTabs = [
      ['parent/dashboard', 'ri-dashboard-line', 'Home', 0],
      ['parent/child', 'ri-user-star-line', 'Child', 0],
      ['parent/fees', 'ri-wallet-3-line', 'Fees', 0],
      ['parent/messages', 'ri-message-3-line', 'Messages', $pUnreadMsgs],
  ]; ?>
  <nav class="m-tabbar" style="--n:5" aria-label="Main">
    <?php foreach ($pTabs as [$route, $icon, $label, $badge]):
      $on = str_starts_with($cur, $route) || ($route === 'parent/dashboard' && ($cur === 'parent' || $cur === 'parent/dashboard')); ?>
      <a href="<?= base_url($route) ?>" class="<?= $on ? 'is-active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>>
        <i class="<?= $on ? str_replace('-line', '-fill', $icon) : $icon ?>"></i><span><?= $label ?></span>
        <?php if ($badge > 0): ?><span class="m-tab-badge"><?= min($badge, 99) ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <button type="button" onclick="openMobileNav()" aria-label="Open menu"><i class="ri-menu-line"></i><span>Menu</span></button>
  </nav>
  <script>document.body.classList.add('has-m-tabbar');</script>
</div>

<script>
window.CC_CONFIG = {
  searchUrl: <?= json_encode(base_url('parent/command-search')) ?>,
  portal:    'parent',
  role:      'parent',
  userId:    <?= (int) session()->get('parent_account_id') ?>,
  baseUrl:   <?= json_encode(rtrim(base_url(), '/')) ?>,
};
</script>
<script src="<?= base_url('assets/js/command-center.js?v=' . @filemtime(FCPATH . 'assets/js/command-center.js')) ?>"></script>
<script>
document.addEventListener('click', function(e) {
  var dd = document.getElementById('ddChild'), m = document.getElementById('childMenu');
  if (m && dd && !dd.contains(e.target)) m.classList.remove('open');
});
function openMobileNav() {
  document.getElementById('mobileOverlay').classList.add('open');
  document.getElementById('mobileDrawer').classList.add('open');
}
function closeMobileNav() {
  document.getElementById('mobileOverlay').classList.remove('open');
  document.getElementById('mobileDrawer').classList.remove('open');
}
</script>

<?= $this->include('partials/help_drawer') ?>
<script src="<?= base_url('assets/js/help-center.js?v=' . @filemtime(FCPATH . 'assets/js/help-center.js')) ?>"></script>
    <script src="<?= base_url('assets/js/tours.js?v=' . @filemtime(FCPATH . 'assets/js/tours.js')) ?>"></script>
<?php /* V1.2.000 — Smart Celebrations & Real-Time Action Alerts (shared manager) */ ?>
<?= $this->include('partials/celebrate') ?>
</body>
</html>
