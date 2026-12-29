<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="doc-wrap">
  <h1 class="pg-title">Import &amp; Export<?= help_button('admin.documentation.import') ?></h1>
  <?= view('admin/documentation/_nav', ['active' => 'import']) ?>

  <div class="doc-split">
    <div class="ds-card doc-card">
      <div class="ds-card-bd">
        <h2 class="ds-card-title">Export</h2>
        <p class="ds-help">JSON round-trips through Import. CSV is for editing outside the app and cannot be re-imported.</p>
        <div class="doc-exports">
          <a class="ds-btn ds-btn-primary" href="<?= base_url('admin/documentation/export/all') ?>"><i class="ri-database-2-line"></i> Full backup (JSON)</a>
          <a class="ds-btn ds-btn-light" href="<?= base_url('admin/documentation/export/articles') ?>">Articles + steps</a>
          <a class="ds-btn ds-btn-light" href="<?= base_url('admin/documentation/export/categories') ?>">Categories</a>
          <a class="ds-btn ds-btn-light" href="<?= base_url('admin/documentation/export/faq') ?>">FAQ</a>
          <a class="ds-btn ds-btn-light" href="<?= base_url('admin/documentation/export-csv/articles') ?>"><i class="ri-file-excel-2-line"></i> Articles (CSV)</a>
          <a class="ds-btn ds-btn-light" href="<?= base_url('admin/documentation/export-csv/faq') ?>"><i class="ri-file-excel-2-line"></i> FAQ (CSV)</a>
        </div>
      </div>
    </div>

    <div class="ds-card doc-card">
      <div class="ds-card-bd">
        <h2 class="ds-card-title">Import JSON</h2>
        <div class="ds-alert ds-alert-info">
          <i class="ri-information-line"></i>
          Records are matched by <strong>slug</strong> (question text for FAQs), not id — existing entries are updated, new ones created. Ids are never portable between environments.
        </div>
        <form method="post" action="<?= base_url('admin/documentation/import') ?>
        <?= csrf_field() ?>" enctype="multipart/form-data">
          <label class="ds-label">Export file (.json) *</label>
          <input class="ds-input" type="file" name="file" accept="application/json,.json" required>
          <label class="doc-role"><input type="checkbox" name="dry_run" value="1" checked> <span>Dry run — report what would change without writing</span></label>
          <div class="doc-actions">
            <button class="ds-btn ds-btn-primary" type="submit"><i class="ri-upload-cloud-line"></i> Import</button>
          </div>
        </form>
        <p class="ds-help">Screenshots are listed in exports for reference but image files are not transferred — re-upload them on the target system.</p>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
