<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="doc-wrap">
  <h1 class="pg-title">Help FAQ<?= help_button('admin.documentation.faq') ?></h1>
  <?= view('admin/documentation/_nav', ['active' => 'faq']) ?>

  <div class="doc-split">
    <div class="ds-card doc-card">
      <div class="ds-card-bd">
        <h2 class="ds-card-title" id="faqForm">Add / edit FAQ</h2>
        <form method="post" action="<?= base_url('admin/documentation/faq/save') ?>
        <?= csrf_field() ?>">
          <input type="hidden" name="id" id="faqId">
          <label class="ds-label">Question *</label>
          <input class="ds-input" name="question" id="faqQ" required maxlength="255">
          <label class="ds-label">Answer *</label>
          <textarea class="ds-input" name="answer" id="faqA" rows="5" required></textarea>
          <label class="ds-label">Category</label>
          <select class="ds-input" name="category_id" id="faqCat">
            <option value="">General (no category)</option>
            <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['title']) ?></option><?php endforeach; ?>
          </select>
          <label class="ds-label">Search tags <span class="ds-help">comma separated; widens search beyond the question wording</span></label>
          <input class="ds-input" name="tags" id="faqTags" maxlength="255" placeholder="password, login, reset">
          <label class="ds-label">Visible to</label>
          <?= view('admin/documentation/_roles', ['current' => '']) ?>
          <div class="doc-row2">
            <div><label class="ds-label">Sort order</label><input class="ds-input" type="number" name="sort_order" id="faqSort" value="0"></div>
            <div><label class="ds-label">&nbsp;</label><label class="doc-role"><input type="checkbox" name="is_active" id="faqActive" value="1" checked> <span>Enabled</span></label></div>
          </div>
          <div class="doc-actions">
            <button class="ds-btn ds-btn-primary" type="submit"><i class="ri-save-line"></i> Save FAQ</button>
            <button class="ds-btn ds-btn-light" type="reset" onclick="document.getElementById('faqId').value=''">Clear</button>
          </div>
        </form>
      </div>
    </div>

    <div class="ds-card doc-card">
      <div class="ds-card-bd">
        <h2 class="ds-card-title"><?= count($faqs) ?> FAQ<?= count($faqs) === 1 ? '' : 's' ?></h2>
        <?php if ($faqs === []): ?>
          <div class="doc-empty"><i class="ri-question-answer-line"></i><p><strong>No FAQs yet</strong></p><p>Add one on the left.</p></div>
        <?php else: ?>
          <table class="doc-table">
            <thead><tr><th>Question</th><th>Roles</th><th>State</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($faqs as $f): ?>
              <tr>
                <td><?= esc($f['question']) ?></td>
                <td class="doc-dim"><?= esc($f['roles'] !== '' ? $f['roles'] : 'Universal') ?></td>
                <td><span class="ds-badge ds-badge-<?= $f['is_active'] ? 'active' : 'inactive' ?>"><?= $f['is_active'] ? 'On' : 'Off' ?></span></td>
                <td class="doc-right doc-nowrap">
                  <button type="button" class="ds-btn ds-btn-light ds-btn-sm" onclick='docEditFaq(<?= json_encode($f, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                  <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/documentation/faq/delete/' . $f['id']) ?>" onclick="return confirm('Delete this FAQ?')">Delete</a>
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
function docEditFaq(f) {
  document.getElementById('faqId').value   = f.id;
  document.getElementById('faqQ').value    = f.question || '';
  document.getElementById('faqA').value    = f.answer || '';
  document.getElementById('faqCat').value  = f.category_id || '';
  document.getElementById('faqTags').value = f.tags || '';
  document.getElementById('faqSort').value = f.sort_order || 0;
  document.getElementById('faqActive').checked = f.is_active == 1;
  var sel = (f.roles || '').split(',').filter(Boolean);
  document.querySelectorAll('input[name="roles[]"]').forEach(function (b) { b.checked = sel.indexOf(b.value) !== -1; });
  document.getElementById('faqForm').scrollIntoView({ behavior: 'smooth' });
}
</script>
<?= $this->endSection() ?>
