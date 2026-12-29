<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<?php
/**
 * V6.6.000 — one published version of the affiliate terms, read-only. Reuses
 * partials/document_body.php (the student document card) and adds the version
 * metadata above it. Served to the school (admin/affiliate-terms/version/{id})
 * and to the affiliate (affiliate/terms/version/{id}); each caller has already
 * proven the version belongs to the right school.
 *
 * @var array  $policy
 * @var string $heading    = $policy['title']   — passed by the controller, because
 * @var string $body       = $policy['content'] — $this->include() below only sees
 *                            controller view data, not locals set in this file.
 * @var string $schoolName
 * @var string $affiliateName  whose terms this version is (optional)
 * @var string $backUrl
 * @var string $backLabel
 */
?>
<style>
.doc-wrap { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:#f5f6f8; min-height:100vh; padding:32px 22px 60px; }
.doc-back { display:inline-flex; align-items:center; gap:7px; margin-bottom:18px; font-size:16px; font-weight:600; color:#0284c7; text-decoration:none; }
.doc-back:hover { text-decoration:underline; }
.doc-vmeta { max-width:820px; margin:0 auto 12px; display:flex; gap:10px; flex-wrap:wrap; align-items:center; font-size:14.5px; color:#6b7280; }
.doc-vmeta .v { background:#efeaff; color:#0284c7; border-radius:6px; padding:3px 9px; font-weight:800; font-size:13.5px; }
.doc-vmeta .cur { background:#e7f8f0; color:#14532d; border-radius:6px; padding:3px 9px; font-weight:800; font-size:13.5px; }
.doc-vmeta .old { background:#f1f5f9; color:#475569; border-radius:6px; padding:3px 9px; font-weight:800; font-size:13.5px; }
@media (max-width:640px){ .doc-wrap{padding:18px 14px 40px;} }
</style>

<div class="doc-wrap">
  <a data-back class="doc-back" href="<?= esc($backUrl) ?>"><i class="ri-arrow-left-line"></i> <?= esc($backLabel) ?></a>
  <div class="doc-vmeta">
    <?php if (!empty($affiliateName)): ?><span style="font-weight:800;color:#1c3b4a;"><?= esc($affiliateName) ?></span> ·<?php endif; ?>
    <span class="v">v<?= esc($policy['version']) ?></span>
    <span class="<?= (int) $policy['is_active'] === 1 ? 'cur' : 'old' ?>"><?= (int) $policy['is_active'] === 1 ? 'Current version' : 'Superseded' ?></span>
    <span>Published <?= date('M j, Y \a\t g:i A', strtotime($policy['created_at'])) ?></span>
    <?php if (isset($policy['acceptance_count'])): ?><span>· <?= (int) $policy['acceptance_count'] ?> acceptance<?= (int) $policy['acceptance_count'] === 1 ? '' : 's' ?></span><?php endif; ?>
  </div>
  <?= $this->include('partials/document_body') ?>
</div>

<?= $this->endSection() ?>
