<?php
/**
 * V4.7.001 — one school document (Terms & Conditions / Waiver Form) rendered as
 * a self-contained card. Shared by the AUTHENTICATED student view
 * (student/document.php, inside layouts/admin) and the PUBLIC prospective-student
 * page (auth/school_document.php, standalone), so the markup and styling exist
 * once. Content is never stored here — the caller reads it from nato_tenants
 * through ConsentService.
 *
 * @var string      $heading   Document title
 * @var string      $body      Raw document text from nato_tenants
 * @var string|null $schoolName
 */
?>
<style>
.doc-card { max-width:820px; margin:0 auto; background:#fff; border:1px solid #e6e8ec;
  border-radius:18px; padding:34px 38px; box-shadow:0 6px 28px rgba(50, 98, 120,.07); }
.doc-h { font-size:24px; font-weight:800; color:#1c3b4a; margin:0 0 6px; }
.doc-meta { font-size:15px; color:#8b8f9a; margin:0 0 24px; padding-bottom:18px; border-bottom:1px solid #ebedf0; }
.doc-body { font-size:17px; line-height:1.75; color:#363a42; white-space:pre-wrap; word-wrap:break-word; }
@media (max-width:640px){ .doc-card{padding:22px 18px;border-radius:14px;} }
</style>

<div class="doc-card">
  <h1 class="doc-h"><?= esc($heading) ?></h1>
  <p class="doc-meta"><?= esc($schoolName ?: 'Your school') ?></p>
  <div class="doc-body"><?= esc($body) ?></div>
</div>
