<?php
/**
 * NATOPERA — SaaS workspace layout (new navigation).
 *
 * Standalone two-panel shell: topbar + primary rail + contextual panel + content.
 * Future modules can `extend('layouts/app')` directly. The classic layout
 * (layouts/admin.php) and the classic sidebar partials are left untouched; it
 * also renders this same shell when nav_mode=saas.
 */
helper('saasnav');

$navSections = saas_nav_sections();
$activeKey   = saas_nav_active_key();

$activeSec   = null;
$hasAnyPanel = false;
foreach ($navSections as $s) {
    if ($s['key'] === $activeKey) { $activeSec = $s; }
    if (! empty($s['groups']))    { $hasAnyPanel = true; }
}
$panelEmpty  = empty($activeSec['groups']);

$bodyClass = 'saas-shell'
    . ($panelEmpty ? ' saas-panel-empty' : '')
    . ($hasAnyPanel ? '' : ' saas-flat');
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
    <link href="<?= base_url('assets/css/saas-nav.css?v='         . @filemtime(FCPATH . 'assets/css/saas-nav.css')) ?>"          rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/theme.css?v='           . @filemtime(FCPATH . 'assets/css/theme.css')) ?>"            rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/components.css?v='      . @filemtime(FCPATH . 'assets/css/components.css')) ?>"       rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/dark-theme.css?v='      . @filemtime(FCPATH . 'assets/css/dark-theme.css')) ?>"       rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/natopera-tokens.css?v=' . @filemtime(FCPATH . 'assets/css/natopera-tokens.css')) ?>"  rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/saas-dark.css?v='       . @filemtime(FCPATH . 'assets/css/saas-dark.css')) ?>"        rel="stylesheet" type="text/css" />
    <!-- V1.6.002: global motion & interaction system (shared, presentation only) -->
    <link href="<?= base_url('assets/css/motion.css?v='. @filemtime(FCPATH . 'assets/css/motion.css')) ?>" rel="stylesheet" type="text/css" />
    <script defer src="<?= base_url('assets/js/ui.js?v=' . @filemtime(FCPATH . 'assets/js/ui.js')) ?>"></script>
    <!-- V5.7.001: smart Back links ([data-back]) -->
    <script defer src="<?= base_url('assets/js/back-nav.js?v=' . @filemtime(FCPATH . 'assets/js/back-nav.js')) ?>" data-base="<?= esc(base_url(), 'attr') ?>" data-role="<?= esc((string) session()->get('user_role'), 'attr') ?>" data-rental="<?= session()->get('is_rental') ? '1' : '0' ?>"></script>
    <script defer src="<?= base_url('assets/js/keep-scroll.js?v=' . @filemtime(FCPATH . 'assets/js/keep-scroll.js')) ?>"></script><!-- V5.9.622 keep scroll on same-page filter reloads -->
    <!-- V5.8.000: application-wide phone layer (all rules ≤600px; desktop untouched) -->
    <link href="<?= base_url('assets/css/mobile-app.css?v=' . @filemtime(FCPATH . 'assets/css/mobile-app.css')) ?>" rel="stylesheet" type="text/css" />
    <script defer src="<?= base_url('assets/js/mobile-app.js?v=' . @filemtime(FCPATH . 'assets/js/mobile-app.js')) ?>"></script>
</head>

<body class="<?= $bodyClass ?>" data-active-section="<?= esc($activeKey, 'attr') ?>">
<script>try{if(localStorage.getItem('saas_collapsed')==='1')document.body.classList.add('saas-collapsed');}catch(e){}</script>

    <?= $this->include('partials/nav/topbar') ?>
    <?= $this->include('partials/nav/tabbar') ?>
    <?= $this->include('partials/nav/primary-rail') ?>
    <?= $this->include('partials/nav/context-panel') ?>

    <main class="saas-main">
        <div class="page-container">
            <?= $this->renderSection('content') ?>
        </div>
        <?= $this->include('partials/footer') ?>
    </main>

    <?= $this->include('partials/nav/mobile') ?>

    <?= $this->include('partials/footer-scripts') ?>
    <script src="<?= base_url('assets/js/saas-nav.js?v=' . @filemtime(FCPATH . 'assets/js/saas-nav.js')) ?>"></script>
    <?= $this->renderSection('scripts') ?>
    <?php /* V1.2.000 — Smart Celebrations & Real-Time Action Alerts (shared manager) */ ?>
    <?= $this->include('partials/celebrate') ?>
</body>
</html>
