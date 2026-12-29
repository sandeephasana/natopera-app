<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.br{font-family:inherit;padding:22px 24px 60px;}
.br-hd h1{font-size:22px;font-weight:900;color:var(--text-primary);margin:0;}
.br-hd p{font-size:14.5px;color:var(--text-secondary);margin:2px 0 18px;}
.br-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px;margin-bottom:26px;}
.br-card{background:var(--bg-card);border:1px solid var(--border-default);border-radius:16px;padding:16px 18px;}
.br-name{font-size:15.5px;font-weight:800;color:var(--text-primary);margin-bottom:10px;}
.br-fmts{display:flex;gap:8px;flex-wrap:wrap;}
/* V5.8.100 phones: each report is a card — name on top, the formats as an even row of buttons */
@media(max-width:600px){.br-card{display:block!important;padding:14px!important;}.br-name{font-size:16px;font-weight:800;margin-bottom:10px;}.br-fmts{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(0,1fr));}.br-fmts .ds-btn{min-height:44px;justify-content:center;width:100%;}}
.br-hist{background:var(--bg-card);border:1px solid var(--border-default);border-radius:16px;overflow:hidden;}
.br-hist table{width:100%;border-collapse:collapse;font-size:14.5px;}
.br-hist th{text-align:left;padding:9px 14px;background:var(--bg-card-2);color:var(--text-secondary);font-size:12.5px;text-transform:uppercase;font-weight:800;}
.br-hist td{padding:9px 14px;border-top:1px solid var(--border-subtle);color:var(--text-body);}
.br-empty{padding:30px;text-align:center;color:var(--text-secondary);font-size:14.5px;}
</style>

<div class="br">
  <div class="br-hd">
    <h1><i class="ri-file-chart-line"></i> Bulk Reports</h1>
    <p>Generate reports for many students at once. Uses the same Report Engine as Advanced Reports.</p>
  </div>

  <?php if (empty($reports)): ?>
    <div class="br-empty">No bulk reports are available on your plan.</div>
  <?php else: ?>
  <div class="br-grid">
    <?php foreach ($reports as $key => $meta): ?>
    <div class="br-card">
      <div class="br-name"><?= esc($meta['label']) ?></div>
      <div class="br-fmts">
        <?php foreach ($meta['formats'] as $fk => $flabel): ?>
          <button type="button" class="ds-btn ds-btn-ghost ds-btn-sm" data-br-generate data-key="<?= esc($key) ?>" data-format="<?= esc($fk) ?>">
            <i class="ri-download-2-line"></i> <?= esc($flabel) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="br-hist">
    <table>
      <thead><tr><th>Report</th><th>Format</th><th>Records</th><th>By</th><th>When</th></tr></thead>
      <tbody>
        <?php if (empty($history)): ?>
          <tr><td colspan="5" class="br-empty">No reports generated yet.</td></tr>
        <?php else: foreach ($history as $h): ?>
          <tr>
            <td><?= esc($h['label']) ?></td>
            <td><?= esc(strtoupper($h['format'])) ?></td>
            <td><?= (int) $h['row_count'] ?></td>
            <td><?= esc(trim($h['actor'] ?? '') ?: '—') ?></td>
            <td><?= date('M j, g:i A', strtotime($h['created_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.querySelectorAll('[data-br-generate]').forEach(btn => {
  btn.addEventListener('click', () => {
    // A plain navigation: the endpoint streams a file, which fetch() cannot
    // hand to the browser as a download the way a normal link/form submit can.
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '<?= base_url('admin/bulk-reports/generate') ?>/' + btn.dataset.key + '/' + btn.dataset.format;
    form.target = '_blank';
    form.insertAdjacentHTML('beforeend', `<?= csrf_field() ?>`);
    document.body.appendChild(form);
    form.submit();
    form.remove();
  });
});
</script>
<?= $this->endSection() ?>
