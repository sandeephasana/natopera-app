<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="doc-wrap">
  <h1 class="pg-title">Documentation<?= help_button('admin.documentation') ?></h1>
  <p class="doc-sub">Author and maintain the in-app Help Center. Changes are live as soon as an article is published.</p>
  <?= view('admin/documentation/_nav', ['active' => 'index']) ?>

  <div class="doc-stats">
    <?php foreach ([
      ['Categories', $counts['categories'], 'ri-folder-3-line',        'admin/documentation/categories'],
      ['Articles',   $counts['articles'],   'ri-article-line',         'admin/documentation/articles'],
      ['Published',  $counts['published'],  'ri-checkbox-circle-line', 'admin/documentation/articles?status=published'],
      ['Drafts',     $counts['drafts'],     'ri-draft-line',           'admin/documentation/articles?status=draft'],
      ['FAQs',       $counts['faq'],        'ri-question-answer-line', 'admin/documentation/faq'],
      ['Screenshots',$counts['shots'],      'ri-image-line',           'admin/documentation/screenshots'],
    ] as [$label, $n, $icon, $route]): ?>
      <a class="ds-card doc-stat" href="<?= base_url($route) ?>">
        <i class="<?= $icon ?>"></i>
        <span class="doc-stat-n"><?= (int) $n ?></span>
        <span class="doc-stat-l"><?= esc($label) ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="ds-card doc-card">
    <div class="ds-card-bd">
      <h2 class="ds-card-title">Recently edited</h2>
      <?php if ($recent === []): ?>
        <div class="doc-empty">
          <i class="ri-book-open-line"></i>
          <p><strong>No articles yet</strong></p>
          <p>Create a category first, then add your first guide.</p>
          <a class="ds-btn ds-btn-primary" href="<?= base_url('admin/documentation/categories') ?>">Create a category</a>
        </div>
      <?php else: ?>
        <table class="doc-table">
          <thead><tr><th>Title</th><th>Status</th><th>Updated</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($recent as $a): ?>
            <tr>
              <td><a href="<?= base_url('admin/documentation/articles/edit/' . $a['id']) ?>"><?= esc($a['title']) ?></a></td>
              <td><span class="ds-badge ds-badge-<?= $a['status'] === 'published' ? 'active' : ($a['status'] === 'draft' ? 'pending' : 'inactive') ?>"><?= esc(ucfirst($a['status'])) ?></span></td>
              <td class="doc-dim"><?= esc(date('M j, Y', strtotime($a['updated_at'] ?? 'now'))) ?></td>
              <td class="doc-right"><a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/documentation/articles/preview/' . $a['id']) ?>">Preview</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
