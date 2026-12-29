<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/import.css?v=' . @filemtime(FCPATH . 'assets/css/import.css')) ?>">

<div class="iw">
  <div class="iw-hd">
    <div>
      <h1 class="iw-title">Import Wizard</h1>
      <p class="iw-sub">Upload a spreadsheet — we validate every row and show you exactly what will happen before anything is created.</p>
    </div>
    <a href="<?= base_url('admin/import/history') ?>" class="ds-btn ds-btn-ghost ds-btn-sm">
      <i class="ri-history-line"></i> Import history
    </a>
  </div>

  <?php $step = 1; echo $this->include('admin/import/_steps'); ?>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="ds-badge ds-badge-danger" style="display:block;padding:11px 16px;margin-bottom:14px;border-radius:12px;">
      <?= esc(session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('success')): ?>
    <div class="ds-badge ds-badge-success" style="display:block;padding:11px 16px;margin-bottom:14px;border-radius:12px;">
      <?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <?php if (empty($types)): ?>
    <div class="iw-card"><div class="iw-empty">
      <i class="ri-lock-line"></i> No import types are available for your role or plan.
    </div></div>
  <?php else: ?>
    <form method="post" action="<?= base_url('admin/import/upload') ?>
        <?= csrf_field() ?>" enctype="multipart/form-data" id="iwForm">
      <!-- 1. What are we importing? -->
      <div class="iw-card">
        <div class="iw-card-hd"><i class="ri-apps-2-line"></i> What would you like to import?</div>
        <div class="iw-card-bd">
          <div class="iw-types">
            <?php $first = true; foreach ($types as $key => $cfg): ?>
              <label class="iw-type <?= $first ? 'on' : '' ?>" data-iw-type>
                <input type="radio" name="entity_type" value="<?= esc($key) ?>" <?= $first ? 'checked' : '' ?> required>
                <span class="iw-type-ic"><i class="<?= esc($cfg['icon']) ?>"></i></span>
                <span>
                  <span class="iw-type-n"><?= esc($cfg['label']) ?></span>
                  <span class="iw-type-t"><?= count($cfg['required']) ?> required column<?= count($cfg['required']) === 1 ? '' : 's' ?></span>
                </span>
              </label>
            <?php $first = false; endforeach; ?>
          </div>

          <div class="iw-note" style="margin-top:14px;margin-bottom:0;">
            <strong>Not sure about the columns?</strong> Download a sample template:
            <?php foreach ($types as $key => $cfg): ?>
              <a href="<?= base_url('admin/import/template/' . $key) ?>" style="color:var(--accent);font-weight:700;">
                <?= esc($cfg['label']) ?></a><?= $key === array_key_last($types) ? '' : ' · ' ?>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- 2. The file -->
      <div class="iw-card">
        <div class="iw-card-hd"><i class="ri-upload-2-line"></i> Choose your file</div>
        <div class="iw-card-bd">
          <label class="iw-drop" id="iwDrop">
            <input type="file" name="file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                   style="display:none;" id="iwFile" required>
            <i class="ri-file-upload-line"></i>
            <span class="iw-drop-t">Drop a file here, or click to browse</span>
            <span class="iw-drop-s">CSV or Excel (.xlsx) · up to <?= (int) $maxMb ?> MB · up to <?= number_format($maxRows) ?> rows</span>
            <span class="iw-file" id="iwName" hidden></span>
          </label>

          <div class="iw-actions" style="margin-top:16px;">
            <button type="submit" class="ds-btn ds-btn-sm">
              <i class="ri-check-double-line"></i> Validate file
            </button>
          </div>
        </div>
      </div>
    </form>
  <?php endif; ?>

  <!-- Recent imports -->
  <?php if (!empty($history)): ?>
  <div class="iw-card">
    <div class="iw-card-hd"><i class="ri-time-line"></i> Recent imports</div>
    <div class="iw-scroll">
      <table class="iw-tbl">
        <thead><tr><th>File</th><th>Module</th><th>Rows</th><th>Imported</th><th>Status</th><th>When</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($history as $h):
            $badge = $h['status'] === 'imported' ? 'ds-badge-success'
                   : ($h['status'] === 'failed' ? 'ds-badge-danger'
                   : ($h['status'] === 'partial' ? 'ds-badge-warning' : 'ds-badge-muted'));
          ?>
            <tr>
              <td class="iw-cell" title="<?= esc($h['file_name']) ?>"><?= esc($h['file_name']) ?></td>
              <td><span class="ds-badge ds-badge-muted"><?= esc($h['entity_type']) ?></span></td>
              <td><?= (int) $h['total_rows'] ?></td>
              <td style="color:var(--color-success);font-weight:700;"><?= (int) $h['imported_rows'] ?></td>
              <td><span class="ds-badge <?= $badge ?>"><?= esc($h['status']) ?></span></td>
              <td style="color:var(--text-secondary);"><?= esc(date('M j, g:ia', strtotime($h['created_at']))) ?></td>
              <td>
                <a href="<?= base_url(($h['status'] === 'validated' ? 'admin/import/preview/' : 'admin/import/summary/') . (int) $h['id']) ?>"
                   class="ds-btn ds-btn-xs ds-btn-ghost">View</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// Type picker highlight
document.querySelectorAll('[data-iw-type]').forEach(function (el) {
  el.addEventListener('click', function () {
    document.querySelectorAll('[data-iw-type]').forEach(x => x.classList.remove('on'));
    el.classList.add('on');
  });
});

// File chooser + drag & drop
var drop = document.getElementById('iwDrop'),
    file = document.getElementById('iwFile'),
    name = document.getElementById('iwName');

function showName() {
  if (file.files && file.files.length) {
    name.textContent = file.files[0].name + ' (' + Math.max(1, Math.round(file.files[0].size / 1024)) + ' KB)';
    name.hidden = false;
  }
}
file && file.addEventListener('change', showName);

['dragenter', 'dragover'].forEach(function (e) {
  drop && drop.addEventListener(e, function (ev) { ev.preventDefault(); drop.classList.add('over'); });
});
['dragleave', 'drop'].forEach(function (e) {
  drop && drop.addEventListener(e, function (ev) { ev.preventDefault(); drop.classList.remove('over'); });
});
drop && drop.addEventListener('drop', function (ev) {
  if (ev.dataTransfer.files.length) { file.files = ev.dataTransfer.files; showName(); }
});
</script>
<?= $this->endSection() ?>
