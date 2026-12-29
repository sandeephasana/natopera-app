<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<style>
/* V4.7.000 — read-only school document, signed-in student view.
   The card itself lives in partials/document_body.php (shared with the public page). */
.doc-wrap { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:#f5f6f8;
  min-height:100vh; padding:32px 22px 60px; }
.doc-back { display:inline-flex; align-items:center; gap:7px; margin-bottom:20px; font-size:16px;
  font-weight:600; color:#0284c7; text-decoration:none; }
.doc-back:hover { text-decoration:underline; }
@media (max-width:640px){ .doc-wrap{padding:18px 14px 40px;} }
</style>

<div class="doc-wrap">
  <?php if (!empty($pending)): ?>
    <a class="doc-back" href="<?= base_url('student/consent') ?>"><i class="ri-arrow-left-line"></i> Back to agreements</a>
  <?php else: ?>
    <a class="doc-back" href="<?= base_url('student/dashboard') ?>"><i class="ri-arrow-left-line"></i> Back to dashboard</a>
  <?php endif; ?>

  <?= $this->include('partials/document_body') ?>
</div>

<?= $this->endSection() ?>
