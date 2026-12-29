<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/import.css?v=' . @filemtime(FCPATH . 'assets/css/import.css')) ?>">
<div class="iw">
  <div class="iw-hd">
    <div>
      <h1 class="iw-title">Import History</h1>
      <p class="iw-sub">Every file imported into your organization, and what happened to each row.</p>
    </div>
    <a href="<?= base_url('admin/import') ?>" class="ds-btn ds-btn-sm"><i class="ri-upload-2-line"></i> New import</a>
  </div>

  <div class="iw-card">
    <?php if (empty($history)): ?>
      <div class="iw-empty"><i class="ri-inbox-line"></i> No imports yet.</div>
    <?php else: ?>
      <div class="iw-scroll">
        <table class="iw-tbl">
          <thead><tr>
            <th>User</th><th>Module</th><th>Date</th><th>File</th>
            <th>Total</th><th>Imported</th><th>Failed</th><th>Duration</th><th>Status</th><th></th>
          </tr></thead>
          <tbody>
            <?php foreach ($history as $h):
              $badge = $h['status'] === 'imported' ? 'ds-badge-success'
                     : ($h['status'] === 'failed' ? 'ds-badge-danger'
                     : ($h['status'] === 'partial' ? 'ds-badge-warning' : 'ds-badge-muted'));
            ?>
              <tr>
                <td style="color:var(--text-secondary);"><?= esc($h['actor_name'] ?: 'System') ?></td>
                <td><span class="ds-badge ds-badge-muted"><?= esc($types[$h['entity_type']]['label'] ?? $h['entity_type']) ?></span></td>
                <td style="color:var(--text-secondary);"><?= esc(date('M j, Y g:ia', strtotime($h['created_at']))) ?></td>
                <td class="iw-cell" title="<?= esc($h['file_name']) ?>"><?= esc($h['file_name']) ?>
                  <span style="color:var(--text-secondary);">(<?= strtoupper($h['file_type']) ?>)</span></td>
                <td><?= (int) $h['total_rows'] ?></td>
                <td style="color:var(--color-success);font-weight:700;"><?= (int) $h['imported_rows'] ?></td>
                <td style="color:<?= (int) $h['failed_rows'] > 0 ? 'var(--color-danger)' : 'var(--text-secondary)' ?>;font-weight:700;"><?= (int) $h['failed_rows'] ?></td>
                <td style="color:var(--text-secondary);"><?= (int) $h['duration_ms'] ?>ms</td>
                <td><span class="ds-badge <?= $badge ?>"><?= esc($h['status']) ?></span></td>
                <td style="white-space:nowrap;">
                  <a href="<?= base_url(($h['status'] === 'validated' ? 'admin/import/preview/' : 'admin/import/summary/') . (int) $h['id']) ?>"
                     class="ds-btn ds-btn-xs ds-btn-ghost">Report</a>
                  <?php if ((int) $h['failed_rows'] + (int) $h['invalid_rows'] > 0): ?>
                    <a href="<?= base_url('admin/import/errors/' . (int) $h['id']) ?>" class="ds-btn ds-btn-xs ds-btn-ghost" title="Download failed rows">
                      <i class="ri-download-2-line"></i>
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
