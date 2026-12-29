<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="doc-wrap">
  <h1 class="pg-title">Help Categories<?= help_button('admin.documentation.categories') ?></h1>
  <?= view('admin/documentation/_nav', ['active' => 'categories']) ?>

  <div class="doc-split">
    <div class="ds-card doc-card">
      <div class="ds-card-bd">
        <h2 class="ds-card-title" id="catForm">Add / edit category</h2>
        <form method="post" action="<?= base_url('admin/documentation/categories/save') ?>
        <?= csrf_field() ?>">
          <input type="hidden" name="id" id="catId" value="">
          <label class="ds-label">Title *</label>
          <input class="ds-input" name="title" id="catTitle" required maxlength="150">
          <label class="ds-label">Slug <span class="ds-help">left blank = generated from title</span></label>
          <input class="ds-input" name="slug" id="catSlug" maxlength="100" pattern="[a-z0-9][a-z0-9-]*">
          <label class="ds-label">Description</label>
          <input class="ds-input" name="description" id="catDesc" maxlength="255">
          <label class="ds-label">Icon <span class="ds-help">RemixIcon class, e.g. ri-graduation-cap-line</span></label>
          <input class="ds-input" name="icon" id="catIcon" maxlength="60" placeholder="ri-book-2-line">
          <label class="ds-label">Visible to</label>
          <?= view('admin/documentation/_roles', ['current' => '']) ?>
          <div class="doc-row2">
            <div><label class="ds-label">Sort order</label><input class="ds-input" type="number" name="sort_order" id="catSort" value="0"></div>
            <div><label class="ds-label">&nbsp;</label>
              <label class="doc-role"><input type="checkbox" name="is_active" id="catActive" value="1" checked> <span>Enabled</span></label>
            </div>
          </div>
          <div class="doc-actions">
            <button class="ds-btn ds-btn-primary" type="submit"><i class="ri-save-line"></i> Save category</button>
            <button class="ds-btn ds-btn-light" type="reset" onclick="document.getElementById('catId').value=''">Clear</button>
          </div>
        </form>
      </div>
    </div>

    <div class="ds-card doc-card">
      <div class="ds-card-bd">
        <h2 class="ds-card-title"><?= count($categories) ?> categor<?= count($categories) === 1 ? 'y' : 'ies' ?></h2>
        <?php if ($categories === []): ?>
          <div class="doc-empty"><i class="ri-folder-3-line"></i><p><strong>No categories yet</strong></p><p>Add one on the left to get started.</p></div>
        <?php else: ?>
          <table class="doc-table">
            <thead><tr><th>Category</th><th>Slug</th><th>Articles</th><th>Roles</th><th>State</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td><i class="<?= esc($c['icon'] ?: 'ri-book-2-line', 'attr') ?>"></i> <?= esc($c['title']) ?></td>
                <td class="doc-dim"><code><?= esc($c['slug']) ?></code></td>
                <td><?= (int) ($counts[$c['id']] ?? 0) ?></td>
                <td class="doc-dim"><?= esc($c['roles'] !== '' ? $c['roles'] : 'Universal') ?></td>
                <td><span class="ds-badge ds-badge-<?= $c['is_active'] ? 'active' : 'inactive' ?>"><?= $c['is_active'] ? 'Enabled' : 'Disabled' ?></span></td>
                <td class="doc-right">
                  <button type="button" class="ds-btn ds-btn-light ds-btn-sm"
                    onclick='docEditCat(<?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                  <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/documentation/categories/delete/' . $c['id']) ?>"
                     onclick="return confirm('Delete this category?')">Delete</a>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script>
function docEditCat(c) {
  document.getElementById('catId').value    = c.id;
  document.getElementById('catTitle').value = c.title || '';
  document.getElementById('catSlug').value  = c.slug || '';
  document.getElementById('catDesc').value  = c.description || '';
  document.getElementById('catIcon').value  = c.icon || '';
  document.getElementById('catSort').value  = c.sort_order || 0;
  document.getElementById('catActive').checked = c.is_active == 1;
  var sel = (c.roles || '').split(',').filter(Boolean);
  document.querySelectorAll('input[name="roles[]"]').forEach(function (b) { b.checked = sel.indexOf(b.value) !== -1; });
  document.getElementById('catForm').scrollIntoView({ behavior: 'smooth' });
}
</script>
<?= $this->endSection() ?>
