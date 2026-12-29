<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $a = $article ?? []; $isEdit = !empty($a['id']); ?>
<div class="doc-wrap">
  <h1 class="pg-title"><?= $isEdit ? 'Edit Article' : 'New Article' ?><?= help_button('admin.documentation.articles.form') ?></h1>
  <?= view('admin/documentation/_nav', ['active' => 'articles']) ?>

  <form method="post" action="<?= base_url('admin/documentation/articles/save') ?>
        <?= csrf_field() ?>">
    <input type="hidden" name="id" value="<?= (int) ($a['id'] ?? 0) ?>">

    <div class="doc-split doc-split-wide">
      <div class="ds-card doc-card">
        <div class="ds-card-bd">
          <h2 class="ds-card-title">Content</h2>

          <label class="ds-label">Title *</label>
          <input class="ds-input" name="title" required maxlength="200" value="<?= esc($a['title'] ?? '') ?>">

          <label class="ds-label">Slug <span class="ds-help">left blank = generated from title. Changing it breaks existing links.</span></label>
          <input class="ds-input" name="slug" maxlength="120" pattern="[a-z0-9][a-z0-9-]*" value="<?= esc($a['slug'] ?? '') ?>">

          <label class="ds-label">Summary <span class="ds-help">shown in search results and category listings</span></label>
          <input class="ds-input" name="summary" maxlength="255" value="<?= esc($a['summary'] ?? '') ?>">

          <label class="ds-label">What this page does</label>
          <textarea class="ds-input doc-rich" name="body" rows="8"><?= esc($a['body'] ?? '') ?></textarea>

          <label class="ds-label">When to use it</label>
          <textarea class="ds-input" name="when_to_use" rows="3"><?= esc($a['when_to_use'] ?? '') ?></textarea>

          <label class="ds-label">Before you start <span class="ds-help">prerequisites — what must already exist, one per line</span></label>
          <textarea class="ds-input" name="prerequisites" rows="3"><?= esc($a['prerequisites'] ?? '') ?></textarea>

          <label class="ds-label">Tutorial video <span class="ds-help">YouTube or Vimeo link, or uploads/help/videos/&lt;file&gt;.mp4 — never show real student data</span></label>
          <input class="ds-input" name="video_url" maxlength="500" placeholder="https://youtu.be/…" value="<?= esc($a['video_url'] ?? '') ?>">

          <label class="ds-label">Tips</label>
          <textarea class="ds-input" name="tips" rows="3"><?= esc($a['tips'] ?? '') ?></textarea>

          <label class="ds-label">Common problems and solutions</label>
          <textarea class="ds-input" name="mistakes" rows="3"><?= esc($a['mistakes'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="doc-side">
        <div class="ds-card doc-card">
          <div class="ds-card-bd">
            <h2 class="ds-card-title">Publishing</h2>
            <label class="ds-label">Status</label>
            <select class="ds-input" name="status">
              <?php foreach (['draft'=>'Draft','published'=>'Published','archived'=>'Archived'] as $k=>$v): ?>
                <option value="<?= $k ?>" <?= ($a['status'] ?? 'draft') === $k ? 'selected' : '' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
            <p class="ds-help">Only <strong>Published</strong> articles are visible in the Help Center.</p>

            <label class="ds-label">Category *</label>
            <select class="ds-input" name="category_id" required>
              <option value="">Choose…</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (int) ($a['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['title']) ?></option>
              <?php endforeach; ?>
            </select>

            <label class="ds-label">Type</label>
            <select class="ds-input" name="kind">
              <option value="article"  <?= ($a['kind'] ?? 'article') === 'article'  ? 'selected' : '' ?>>Article</option>
              <option value="workflow" <?= ($a['kind'] ?? '') === 'workflow' ? 'selected' : '' ?>>Workflow (step by step)</option>
            </select>

            <label class="ds-label">Visible to</label>
            <?= view('admin/documentation/_roles', ['current' => $a['roles'] ?? '']) ?>

            <div class="doc-row2">
              <div><label class="ds-label">Difficulty</label>
                <select class="ds-input" name="difficulty">
                  <?php foreach (['easy','medium','advanced'] as $d): ?>
                    <option value="<?= $d ?>" <?= ($a['difficulty'] ?? 'easy') === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div><label class="ds-label">Version</label><input class="ds-input" name="version" maxlength="10" value="<?= esc($a['version'] ?? '1.0') ?>"></div>
            </div>

            <div class="doc-row2">
              <div><label class="ds-label">Reading min <span class="ds-help">blank = auto</span></label>
                   <input class="ds-input" type="number" name="reading_minutes" value="<?= esc($a['reading_minutes'] ?? '') ?>"></div>
              <div><label class="ds-label">Sort order</label><input class="ds-input" type="number" name="sort_order" value="<?= (int) ($a['sort_order'] ?? 0) ?>"></div>
            </div>

            <label class="doc-role"><input type="checkbox" name="featured" value="1" <?= !empty($a['featured']) ? 'checked' : '' ?>> <span>Featured</span></label>
            <label class="doc-role"><input type="checkbox" name="is_active" value="1" <?= ($a['is_active'] ?? 1) ? 'checked' : '' ?>> <span>Enabled</span></label>
          </div>
        </div>

        <div class="ds-card doc-card">
          <div class="ds-card-bd">
            <h2 class="ds-card-title">Discovery</h2>
            <label class="ds-label">Page key <span class="ds-help">binds the (?) on a screen, e.g. admin.students</span></label>
            <input class="ds-input" name="page_key" maxlength="100" value="<?= esc($a['page_key'] ?? '') ?>" placeholder="admin.students">

            <label class="ds-label">Keywords <span class="ds-help">comma separated; boosts search and related articles</span></label>
            <input class="ds-input" name="keywords" maxlength="255" value="<?= esc($a['keywords'] ?? '') ?>">

            <label class="ds-label">Related articles <span class="ds-help">slugs, comma separated. Optional — related guides are found automatically.</span></label>
            <input class="ds-input" name="related" maxlength="255" value="<?= esc($a['related'] ?? '') ?>" list="docSlugs">
            <datalist id="docSlugs">
              <?php foreach ($allSlugs as $s): ?><option value="<?= esc($s['slug'], 'attr') ?>"><?= esc($s['title']) ?></option><?php endforeach; ?>
            </datalist>

            <label class="ds-label">Header screenshot</label>
            <select class="ds-input" name="screenshot_id">
              <option value="">None</option>
              <?php foreach ($shots as $s): ?>
                <option value="<?= $s['id'] ?>" <?= (int) ($a['screenshot_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['title']) ?></option>
              <?php endforeach; ?>
            </select>

            <label class="ds-label">Revision note <span class="ds-help">optional; recorded in history</span></label>
            <input class="ds-input" name="revision_note" maxlength="255" placeholder="What changed?">
          </div>
        </div>
      </div>
    </div>

    <div class="doc-actions doc-sticky">
      <button class="ds-btn ds-btn-primary" type="submit"><i class="ri-save-line"></i> Save article</button>
      <?php if ($isEdit): ?>
        <a class="ds-btn ds-btn-light" href="<?= base_url('admin/documentation/articles/preview/' . $a['id']) ?>"><i class="ri-eye-line"></i> Preview</a>
        <a class="ds-btn ds-btn-light" href="<?= base_url('admin/documentation/revisions/' . $a['id']) ?>"><i class="ri-history-line"></i> History (<?= count($revisions) ?>)</a>
        <a class="ds-btn ds-btn-light doc-danger" href="<?= base_url('admin/documentation/articles/delete/' . $a['id']) ?>" onclick="return confirm('Delete this article and its steps? This cannot be undone.')">Delete</a>
      <?php endif; ?>
      <a class="ds-btn ds-btn-light" href="<?= base_url('admin/documentation/articles') ?>">Cancel</a>
    </div>
  </form>

  <?php if ($isEdit): ?>
    <div class="ds-card doc-card" id="steps">
      <div class="ds-card-bd">
        <h2 class="ds-card-title">Workflow steps <span class="ds-help">shown when Type = Workflow</span></h2>

        <?php if ($steps === []): ?>
          <div class="doc-empty doc-empty-sm"><i class="ri-list-ordered"></i><p>No steps yet.</p></div>
        <?php else: ?>
          <table class="doc-table">
            <thead><tr><th>#</th><th>Title</th><th>Screenshot</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($steps as $s): ?>
              <tr>
                <td><?= (int) $s['step_no'] ?></td>
                <td><?= esc($s['title']) ?><?php if (!empty($s['body'])): ?><br><span class="doc-dim"><?= esc(mb_strimwidth($s['body'], 0, 90, '…')) ?></span><?php endif; ?></td>
                <td class="doc-dim"><?= esc($s['shot_title'] ?? '—') ?></td>
                <td class="doc-right">
                  <button type="button" class="ds-btn ds-btn-light ds-btn-sm" onclick='docEditStep(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                  <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/documentation/steps/delete/' . $s['id']) ?>" onclick="return confirm('Delete this step?')">Delete</a>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>

        <form method="post" action="<?= base_url('admin/documentation/steps/save') ?>
        <?= csrf_field() ?>" class="doc-steprow">
          <input type="hidden" name="article_id" value="<?= (int) $a['id'] ?>">
          <input type="hidden" name="id" id="stepId">
          <div class="doc-row2">
            <div><label class="ds-label">Step number</label><input class="ds-input" type="number" name="step_no" id="stepNo" placeholder="auto"></div>
            <div><label class="ds-label">Screenshot</label>
              <select class="ds-input" name="screenshot_id" id="stepShot">
                <option value="">None</option>
                <?php foreach ($shots as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['title']) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <label class="ds-label">Step title *</label>
          <input class="ds-input" name="title" id="stepTitle" required maxlength="200">
          <label class="ds-label">Description</label>
          <textarea class="ds-input" name="body" id="stepBody" rows="3"></textarea>
          <div class="doc-actions">
            <button class="ds-btn ds-btn-primary" type="submit"><i class="ri-add-line"></i> Save step</button>
            <button class="ds-btn ds-btn-light" type="reset" onclick="document.getElementById('stepId').value=''">Clear</button>
          </div>
        </form>
      </div>
    </div>
  <?php else: ?>
    <p class="ds-help">Save the article first — workflow steps can be added once it exists.</p>
  <?php endif; ?>
</div>
<script>
function docEditStep(s) {
  document.getElementById('stepId').value    = s.id;
  document.getElementById('stepNo').value    = s.step_no || '';
  document.getElementById('stepTitle').value = s.title || '';
  document.getElementById('stepBody').value  = s.body || '';
  document.getElementById('stepShot').value  = s.screenshot_id || '';
  document.getElementById('steps').scrollIntoView({ behavior: 'smooth' });
}
</script>
<?= $this->endSection() ?>
