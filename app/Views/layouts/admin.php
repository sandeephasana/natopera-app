<?php
/**
 * Admin layout — now a thin switch between two navigation experiences:
 *   • saas    (default) → the new two-panel workspace nav (partials/nav/*)
 *   • classic           → the original sidebar/topbar, left 100% untouched
 *
 * Mode is chosen by ?nav=saas|classic (persisted in a cookie) and defaults to
 * saas. This lets all 125 views adopt the new nav without editing any of them,
 * while the classic sidebar remains available for comparison / rollback.
 */
$req      = service('request');
$navParam = $req->getGet('nav');
if ($navParam === 'classic' || $navParam === 'saas') {
    service('response')->setCookie('nav_mode', $navParam, 31536000); // 1 year
    $navMode = $navParam;
} else {
    $navMode = $req->getCookie('nav_mode') ?: 'saas';
}
$useSaas = ($navMode !== 'classic');

if ($useSaas) {
    helper('saasnav');
    $navSections = saas_nav_sections();
    $activeKey   = saas_nav_active_key();
    $activeSec   = null;
    $hasAnyPanel = false;
    foreach ($navSections as $s) {
        if ($s['key'] === $activeKey) { $activeSec = $s; }
        if (! empty($s['groups']))    { $hasAnyPanel = true; }
    }
    $bodyClass = 'saas-shell'
        . (empty($activeSec['groups']) ? ' saas-panel-empty' : '')
        . ($hasAnyPanel ? '' : ' saas-flat')
        // V5.7.000 — a wide dashboard page can ask for the context panel to start
        // closed (controller passes collapsePanel => true). Server-side, so there
        // is no flash, and NOT written to localStorage, so the user's own panel
        // preference on every other page is untouched. The toggle still opens it.
        . (! empty($collapsePanel) ? ' saas-collapsed' : '');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta name="csrf-token" content="<?= csrf_hash() ?>"
      data-name="<?= csrf_token() ?>" data-header="<?= config('Security')->headerName ?>">
<script src="<?= base_url('assets/js/csrf.js?v=' . @filemtime(FCPATH . 'assets/js/csrf.js')) ?>"></script>

    <?= $this->include('partials/title-meta') ?>
    <?= $this->include('partials/head-css') ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
    <!-- Help Center (V1.1) -->
    <link href="<?= base_url('assets/css/help.css?v=' . @filemtime(FCPATH . 'assets/css/help.css')) ?>" rel="stylesheet" type="text/css">
    <link href="<?= base_url('assets/css/student-card.css?v=' . @filemtime(FCPATH . 'assets/css/student-card.css')) ?>" rel="stylesheet" type="text/css">
    <link href="<?= base_url('assets/css/documentation.css?v=' . @filemtime(FCPATH . 'assets/css/documentation.css')) ?>" rel="stylesheet" type="text/css">
    <?php if ($useSaas): ?>
        <link href="<?= base_url('assets/css/saas-nav.css?v=' . @filemtime(FCPATH . 'assets/css/saas-nav.css')) ?>" rel="stylesheet" type="text/css" />
    <?php endif; ?>
    <!-- Design system: tokens → components → dark overrides -->
    <link href="<?= base_url('assets/css/theme.css?v='          . @filemtime(FCPATH . 'assets/css/theme.css')) ?>"          rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/components.css?v='     . @filemtime(FCPATH . 'assets/css/components.css')) ?>"     rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/dark-theme.css?v='     . @filemtime(FCPATH . 'assets/css/dark-theme.css')) ?>"     rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/natopera-tokens.css?v='. @filemtime(FCPATH . 'assets/css/natopera-tokens.css')) ?>" rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/saas-dark.css?v='      . @filemtime(FCPATH . 'assets/css/saas-dark.css')) ?>"      rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/command-center.css?v='. @filemtime(FCPATH . 'assets/css/command-center.css')) ?>" rel="stylesheet" type="text/css" />
    <!-- V1.6.002: global motion & interaction system (shared, presentation only) -->
    <link href="<?= base_url('assets/css/motion.css?v='. @filemtime(FCPATH . 'assets/css/motion.css')) ?>" rel="stylesheet" type="text/css" />
    <script defer src="<?= base_url('assets/js/ui.js?v=' . @filemtime(FCPATH . 'assets/js/ui.js')) ?>"></script>
    <!-- V5.8.000: application-wide phone layer (all rules ≤600px; desktop untouched) -->
    <link href="<?= base_url('assets/css/mobile-app.css?v=' . @filemtime(FCPATH . 'assets/css/mobile-app.css')) ?>" rel="stylesheet" type="text/css" />
    <script defer src="<?= base_url('assets/js/mobile-app.js?v=' . @filemtime(FCPATH . 'assets/js/mobile-app.js')) ?>"></script>
    <!-- V5.7.001: smart Back links ([data-back]) -->
    <script defer src="<?= base_url('assets/js/back-nav.js?v=' . @filemtime(FCPATH . 'assets/js/back-nav.js')) ?>" data-base="<?= esc(base_url(), 'attr') ?>" data-role="<?= esc((string) session()->get('user_role'), 'attr') ?>" data-rental="<?= session()->get('is_rental') ? '1' : '0' ?>"></script>
    <script defer src="<?= base_url('assets/js/keep-scroll.js?v=' . @filemtime(FCPATH . 'assets/js/keep-scroll.js')) ?>"></script><!-- V5.9.622 keep scroll on same-page filter reloads -->
</head>

<?php if ($useSaas): ?>
<body class="<?= $bodyClass ?>" data-active-section="<?= esc($activeKey, 'attr') ?>">
<script>try{if(localStorage.getItem('saas_collapsed')==='1')document.body.classList.add('saas-collapsed');}catch(e){}</script>

    <?= $this->include('partials/nav/topbar') ?>
    <?= $this->include('partials/nav/tabbar') ?>
    <?= $this->include('partials/nav/primary-rail') ?>
    <?= $this->include('partials/nav/context-panel') ?>

    <?php if (session()->get('_impersonating')):
        $impStart   = (int) session()->get('_impersonate_started_at');
        $elapsed    = $impStart ? (time() - $impStart) : 0;
        $isWarning  = $elapsed >= 1800; // 30 min
        $isCritical = $elapsed >= 3300; // 55 min — session likely close to expiry
        $bg = $isCritical
            ? 'linear-gradient(135deg,#b91c1c,#dc2626)'
            : ($isWarning ? 'linear-gradient(135deg,#92400e,#b45309)' : 'linear-gradient(135deg,#d97706,#f59e0b)');
        $shadow = $isCritical ? 'rgba(185,28,28,.4)' : 'rgba(217,119,6,.4)';
        $mins = $impStart ? floor($elapsed / 60) : 0;
    ?>
    <div style="position:sticky;top:0;z-index:9999;background:<?= $bg ?>;color:#fff;padding:10px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;font-size:15px;font-weight:700;box-shadow:0 2px 12px <?= $shadow ?>;">
      <span>
        <i class="ri-user-shared-line"></i>
        Viewing as <strong><?= esc(session()->get('_impersonate_tenant')) ?></strong> (<?= esc(session()->get('user_role')) ?>)
        <?php if ($isWarning): ?>
          &nbsp;<span style="background:rgba(255,255,255,.2);border-radius:6px;padding:2px 8px;font-size:13px;">
            <i class="ri-time-line"></i> <?= $mins ?>m elapsed<?= $isCritical ? ' — session may expire soon!' : '' ?>
          </span>
        <?php endif; ?>
      </span>
      <a href="<?= base_url('admin/support/return') ?>" style="background:#fff;color:<?= $isCritical ? '#b91c1c' : '#b45309' ?>;border-radius:8px;padding:5px 14px;text-decoration:none;font-size:14px;font-weight:800;white-space:nowrap;"><i class="ri-logout-box-line"></i> Return to Super Admin</a>
    </div>
    <?php endif; ?>
    <main class="saas-main">
        <div class="page-container">
            <?= $this->renderSection('content') ?>
        </div>
        <?= $this->include('partials/footer') ?>
    </main>

    <?= $this->include('partials/nav/mobile') ?>

    <?= $this->include('partials/footer-scripts') ?>
    <script src="<?= base_url('assets/js/saas-nav.js?v=' . @filemtime(FCPATH . 'assets/js/saas-nav.js')) ?>"></script>
    <?php
      $ccRole   = session()->get('user_role') ?? 'school_admin';
      $ccPortal = in_array($ccRole, ['teacher','asst_teacher'], true) ? 'teacher'
                : ($ccRole === 'student' ? 'student' : 'admin');
      $ccSearch = match($ccPortal) {
          'teacher' => base_url('teacher/command-search'),
          'student' => base_url('student/command-search'),
          default   => base_url('admin/command-search'),
      };
    ?>
    <script>
    window.CC_CONFIG = {
      searchUrl: <?= json_encode($ccSearch) ?>,
      portal:    <?= json_encode($ccPortal) ?>,
      role:      <?= json_encode($ccRole) ?>,
      userId:    <?= (int) session()->get('user_id') ?>,
      baseUrl:   <?= json_encode(rtrim(base_url(), '/')) ?>,
    };
    </script>
    <script src="<?= base_url('assets/js/command-center.js?v=' . @filemtime(FCPATH . 'assets/js/command-center.js')) ?>"></script>
    <?= $this->renderSection('scripts') ?>
    <?php /* V1.2.000 — Smart Celebrations & Real-Time Action Alerts (shared manager) */ ?>
    <?= $this->include('partials/celebrate') ?>

    <style>
        @media (max-width: 640px) {
            .page-container {
                padding: 0 !important;
            }
        }
    </style>

    <?= $this->include('partials/help_drawer') ?>
    <script src="<?= base_url('assets/js/help-center.js?v=' . @filemtime(FCPATH . 'assets/js/help-center.js')) ?>"></script>
    <script src="<?= base_url('assets/js/tours.js?v=' . @filemtime(FCPATH . 'assets/js/tours.js')) ?>"></script>
</body>

<?php else: ?>
<body>
    <!-- Begin page -->
    <div class="wrapper">

        <?= $this->include('partials/topbar') ?>

        <?= $this->include('partials/sidenav') ?>

        <!-- ============================================================== -->
        <!-- Start Page Content here -->
        <!-- ============================================================== -->

        <div class="page-content">

            <div class="page-container">
                <?= $this->renderSection('content') ?>
            </div> <!-- container -->

            <?= $this->include('partials/footer') ?>

        </div>
        <!-- ============================================================== -->
        <!-- End Page Content -->
        <!-- ============================================================== -->

    </div>
    <!-- END wrapper -->

    <!-- Reverse nav switch (added at the layout level so the classic sidebar/topbar
         partials stay untouched). Mirrors "Switch to classic view" in the SaaS profile menu. -->
    <a href="?nav=saas" id="navModeToModern" title="Try the new navigation"
       style="position:fixed;left:18px;bottom:18px;z-index:9990;display:inline-flex;align-items:center;gap:8px;padding:9px 15px;border-radius:999px;background:var(--accent-grad);color:#fff;font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;font-size:15px;font-weight:700;text-decoration:none;box-shadow:0 8px 22px rgba(17,17,17,.42);transition:transform .15s,box-shadow .15s;"
       onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 12px 28px rgba(3, 105, 161,.5)';"
       onmouseout="this.style.transform='';this.style.boxShadow='0 8px 22px rgba(3, 105, 161,.42)';">
        <i class="ri-sparkling-2-line" style="font-size:18px;"></i> Switch to modern view
    </a>

    <?= $this->include('partials/footer-scripts') ?>
    <?= $this->renderSection('scripts') ?>
    <?php /* V1.2.000 — Smart Celebrations & Real-Time Action Alerts (shared manager) */ ?>
    <?= $this->include('partials/celebrate') ?>

    <?= $this->include('partials/help_drawer') ?>
    <script src="<?= base_url('assets/js/help-center.js?v=' . @filemtime(FCPATH . 'assets/js/help-center.js')) ?>"></script>
    <script src="<?= base_url('assets/js/tours.js?v=' . @filemtime(FCPATH . 'assets/js/tours.js')) ?>"></script>
</body>
<?php endif; ?>
</html>
