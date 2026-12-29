<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="doc-wrap">
  <h1 class="pg-title">Screenshot Library<?= help_button('admin.documentation.screenshots') ?></h1>
  <?= view('admin/documentation/_nav', ['active' => 'screenshots']) ?>

  <div class="ds-card doc-card">
    <div class="ds-card-bd">
      <h2 class="ds-card-title" id="shotForm">Upload / replace</h2>
      <form method="post" action="<?= base_url('admin/documentation/screenshots/save') ?>
        <?= csrf_field() ?>" enctype="multipart/form-data">
        <input type="hidden" name="id" id="shotId">
        <div class="doc-row2">
          <div><label class="ds-label">Title *</label><input class="ds-input" name="title" id="shotTitle" required maxlength="150"></div>
          <div><label class="ds-label">Screen <span class="ds-help">page key, e.g. admin.students</span></label>
               <input class="ds-input" name="screen" id="shotScreen" maxlength="100" placeholder="admin.students"></div>
        </div>
        <label class="ds-label">Caption</label>
        <input class="ds-input" name="description" id="shotDesc" maxlength="255">
        <label class="ds-label">Alt text <span class="ds-help">describes the image for screen readers</span></label>
        <input class="ds-input" name="alt_text" id="shotAlt" maxlength="255">
        <label class="ds-label">Image <span class="ds-help">PNG/JPG/GIF/WEBP, max 5 MB. Leave empty when editing to keep the current image.</span></label>
        <input class="ds-input" type="file" name="image" accept="image/png,image/jpeg,image/gif,image/webp">
        <label class="ds-label">Highlight box <span class="ds-help">optional, in % of the image — draws a callout ring</span></label>
        <div class="doc-row4">
          <input class="ds-input ds-input-sm" type="number" step="0.01" name="highlight_x" id="shotHx" placeholder="x %">
          <input class="ds-input ds-input-sm" type="number" step="0.01" name="highlight_y" id="shotHy" placeholder="y %">
          <input class="ds-input ds-input-sm" type="number" step="0.01" name="highlight_w" id="shotHw" placeholder="width %">
          <input class="ds-input ds-input-sm" type="number" step="0.01" name="highlight_h" id="shotHh" placeholder="height %">
        </div>
        <div class="doc-actions">
          <button class="ds-btn ds-btn-primary" type="submit"><i class="ri-upload-2-line"></i> Save screenshot</button>
          <button class="ds-btn ds-btn-light" type="reset" onclick="document.getElementById('shotId').value=''">Clear</button>
        </div>
      </form>
    </div>
  </div>

  <div class="ds-card doc-card">
    <div class="ds-card-bd">
      <h2 class="ds-card-title"><?= count($shots) ?> image<?= count($shots) === 1 ? '' : 's' ?></h2>
      <?php if ($shots === []): ?>
        <div class="doc-empty"><i class="ri-image-line"></i><p><strong>Library is empty</strong></p><p>Upload screenshots above, then attach them to articles and workflow steps.</p></div>
      <?php else: ?>
        <div class="doc-shots">
          <?php foreach ($shots as $s):
            $abs = FCPATH . ltrim((string) $s['file_path'], '/');
            $missing = ! is_file($abs); ?>
            <figure class="doc-shot">
              <?php if ($missing): ?>
                <div class="doc-shot-missing"><i class="ri-image-off-line"></i><span>File missing on disk</span></div>
              <?php else: ?>
                <img src="<?= base_url($s['file_path']) ?>" alt="<?= esc($s['alt_text'] ?: $s['title']) ?>" loading="lazy">
              <?php endif; ?>
              <figcaption>
                <strong><?= esc($s['title']) ?></strong>
                <?php if (!empty($s['screen'])): ?><code><?= esc($s['screen']) ?></code><?php endif; ?>
                <div class="doc-shot-act">
                  <button type="button" class="ds-btn ds-btn-light ds-btn-sm" onclick='docEditShot(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                  <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/documentation/screenshots/delete/' . $s['id']) ?>" onclick="return confirm('Delete this screenshot? Articles using it will lose the image.')">Delete</a>
                </div>
              </figcaption>
            </figure>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
function docEditShot(s) {
  ['Id','Title','Screen','Desc','Alt','Hx','Hy','Hw','Hh'].forEach(function(){});
  document.getElementById('shotId').value     = s.id;
  document.getElementById('shotTitle').value  = s.title || '';
  document.getElementById('shotScreen').value = s.screen || '';
  document.getElementById('shotDesc').value   = s.description || '';
  document.getElementById('shotAlt').value    = s.alt_text || '';
  document.getElementById('shotHx').value     = s.highlight_x || '';
  document.getElementById('shotHy').value     = s.highlight_y || '';
  document.getElementById('shotHw').value     = s.highlight_w || '';
  document.getElementById('shotHh').value     = s.highlight_h || '';
  document.getElementById('shotForm').scrollIntoView({ behavior: 'smooth' });
}
</script>
<?= $this->endSection() ?>
