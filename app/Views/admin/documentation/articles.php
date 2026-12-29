<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="doc-wrap">
  <h1 class="pg-title">Help Articles<?= help_button('admin.documentation.articles') ?></h1>
  <?= view('admin/documentation/_nav', ['active' => 'articles']) ?>

  <div class="doc-bar">
    <form method="get" class="doc-filters">
      <input class="ds-input ds-input-sm" name="q" value="<?= esc($filters['q']) ?>" placeholder="Search title, slug, page key…">
      <select class="ds-input ds-input-sm" name="status">
        <option value="">All statuses</option>
        <?php foreach (['draft','published','archived'] as $s): ?>
          <option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="ds-input ds-input-sm" name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= (int) $filters['category'] === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['title']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="ds-btn ds-btn-light ds-btn-sm" type="submit">Filter</button>
    </form>
    <a class="ds-btn ds-btn-primary" href="<?= base_url('admin/documentation/articles/new') ?>"><i class="ri-add-line"></i> New article</a>
  </div>

  <div class="ds-card doc-card">
    <div class="ds-card-bd">
      <?php if ($articles === []): ?>
        <div class="doc-empty">
          <i class="ri-article-line"></i>
          <p><strong>No articles found</strong></p>
          <p><?= $filters['q'] !== '' || $filters['status'] !== '' ? 'Try clearing the filters.' : 'Create your first guide.' ?></p>
          <a class="ds-btn ds-btn-primary" href="<?= base_url('admin/documentation/articles/new') ?>">New article</a>
        </div>
      <?php else: ?>
        <table class="doc-table">
          <thead><tr><th>Title</th><th>Category</th><th>Page key</th><th>Roles</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($articles as $a): ?>
            <tr>
              <td>
                <a href="<?= base_url('admin/documentation/articles/edit/' . $a['id']) ?>"><?= esc($a['title']) ?></a>
                <?php if ($a['kind'] === 'workflow'): ?><span class="ds-badge ds-badge-info">Workflow</span><?php endif; ?>
                <?php if (!empty($a['featured'])): ?><span class="ds-badge ds-badge-pending">Featured</span><?php endif; ?>
              </td>
              <td class="doc-dim"><?= esc($a['category_title'] ?? '—') ?></td>
              <td class="doc-dim"><code><?= esc($a['page_key'] ?: '—') ?></code></td>
              <td class="doc-dim"><?= esc($a['roles'] !== '' ? $a['roles'] : 'Universal') ?></td>
              <td><span class="ds-badge ds-badge-<?= $a['status'] === 'published' ? 'active' : ($a['status'] === 'draft' ? 'pending' : 'inactive') ?>"><?= esc(ucfirst($a['status'])) ?></span></td>
              <td class="doc-right doc-nowrap">
                <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/documentation/articles/preview/' . $a['id']) ?>">Preview</a>
                <?php if ($a['status'] !== 'published'): ?>
                  <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/documentation/articles/status/' . $a['id'] . '/published') ?>">Publish</a>
                <?php else: ?>
                  <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/documentation/articles/status/' . $a['id'] . '/archived') ?>">Archive</a>
                <?php endif; ?>
                <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/documentation/revisions/' . $a['id']) ?>">History</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
