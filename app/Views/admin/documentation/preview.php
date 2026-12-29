<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="doc-wrap">
  <h1 class="pg-title">Preview<?= help_button('admin.documentation.preview') ?></h1>
  <?= view('admin/documentation/_nav', ['active' => 'articles']) ?>

  <div class="doc-bar">
    <form method="get" class="doc-filters">
      <label class="ds-label doc-inline">View as</label>
      <select class="ds-input ds-input-sm" name="role" onchange="this.form.submit()">
        <?php foreach ($roles as $r): ?>
          <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_',' ',$r))) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="ds-label doc-inline">Device</label>
      <select class="ds-input ds-input-sm" name="device" onchange="this.form.submit()">
        <?php foreach (['desktop'=>'Desktop','tablet'=>'Tablet','mobile'=>'Mobile'] as $k=>$v): ?>
          <option value="<?= $k ?>" <?= $device === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <a class="ds-btn ds-btn-light" href="<?= base_url('admin/documentation/articles/edit/' . $raw['id']) ?>"><i class="ri-edit-line"></i> Back to editor</a>
  </div>

  <?php if ($article === null): ?>
    <div class="ds-card doc-card">
      <div class="ds-card-bd">
        <div class="doc-empty">
          <i class="ri-eye-off-line"></i>
          <p><strong>Not visible to <?= esc(ucwords(str_replace('_',' ',$role))) ?></strong></p>
          <p>
            <?php if (($raw['status'] ?? '') !== 'published'): ?>
              This article is <strong><?= esc($raw['status']) ?></strong> — only published articles appear in the Help Center.
            <?php elseif (empty($raw['is_active'])): ?>
              This article is disabled.
            <?php else: ?>
              Its role list (<code><?= esc($raw['roles'] !== '' ? $raw['roles'] : 'Universal') ?></code>) excludes this role.
            <?php endif; ?>
          </p>
          <p class="ds-help">This is exactly what that role's Help Center would show — nothing.</p>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="doc-preview doc-preview-<?= esc($device, 'attr') ?>">
      <div class="doc-preview-frame">
        <div class="doc-preview-hd"><i class="ri-book-2-line"></i> Help Center <span><?= esc(ucfirst($device)) ?></span></div>
        <div class="doc-preview-body help-drawer-preview">
          <?= $this->include('help/_partials/article_body') ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
