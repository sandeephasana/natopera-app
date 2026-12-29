<?php
/**
 * partials/celebrate.php — V1.2.000 Smart Celebrations & Real-Time Action Alerts.
 *
 * Included once at the end of <body> by every authenticated layout (admin /
 * app / parent) and by the public student login page. Inlines this
 * principal's pending celebrations (so the landing page after a payment or an
 * enrollment celebrates with NO extra request) and boots the shared manager
 * (assets/js/celebrate.js), which also polls for new celebrations and for
 * real-time action alerts (fresh nato_notifications rows) while the tab is
 * visible. Renders nothing when nobody eligible is signed in and there is no
 * public flash celebration.
 */
helper('celebrate');
$ncfBoot = celebrate_boot() ?? celebrate_boot_public();
if ($ncfBoot):
?>
<link href="<?= base_url('assets/css/celebrate.css?v=' . @filemtime(FCPATH . 'assets/css/celebrate.css')) ?>" rel="stylesheet" type="text/css">
<script>window.NATO_CELEBRATE = <?= json_encode($ncfBoot, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script defer src="<?= base_url('assets/js/celebrate.js?v=' . @filemtime(FCPATH . 'assets/js/celebrate.js')) ?>"></script>
<?php endif; ?>
