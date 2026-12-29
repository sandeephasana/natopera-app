<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/import.css?v=' . @filemtime(FCPATH . 'assets/css/import.css')) ?>">
<?php
$cfg = $types[$batch['entity_type']] ?? ['label' => $batch['entity_type']];
$ok  = (int) $batch['imported_rows'];
$bad = (int) $batch['failed_rows'];
?>
<div class="iw">
  <div class="iw-hd">
    <div>
      <h1 class="iw-title">Import complete — <?= esc($cfg['label']) ?></h1>
      <p class="iw-sub"><?= esc($batch['file_name']) ?> · <?= (int) $batch['duration_ms'] ?>ms</p>
    </div>
    <a href="<?= base_url('admin/import') ?>" class="ds-btn ds-btn-ghost ds-btn-sm"><i class="ri-upload-2-line"></i> Import another</a>
  </div>

  <?php $step = 5; echo $this->include('admin/import/_steps'); ?>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="ds-badge ds-badge-success" style="display:block;padding:11px 16px;margin-bottom:14px;border-radius:12px;">
      <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="ds-badge ds-badge-danger" style="display:block;padding:11px 16px;margin-bottom:14px;border-radius:12px;">
      <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <div class="iw-tiles">
    <div class="iw-tile"><div class="iw-tile-n"><?= (int) $batch['total_rows'] ?></div><div class="iw-tile-l">Total rows</div></div>
    <div class="iw-tile ok"><div class="iw-tile-n"><?= $ok ?></div><div class="iw-tile-l">Imported</div></div>
    <div class="iw-tile bad"><div class="iw-tile-n"><?= $bad ?></div><div class="iw-tile-l">Failed / skipped</div></div>
    <div class="iw-tile dup"><div class="iw-tile-n"><?= (int) $batch['duplicate_rows'] ?></div><div class="iw-tile-l">Duplicates</div></div>
    <div class="iw-tile warn"><div class="iw-tile-n"><?= (int) $batch['warning_rows'] ?></div><div class="iw-tile-l">Warnings</div></div>
  </div>

  <div class="iw-card">
    <div class="iw-card-hd"><i class="ri-list-check-2"></i> Row results</div>
    <div class="iw-scroll">
      <table class="iw-tbl">
        <thead><tr><th>#</th><th>Row</th><th>Result</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r):
            $badge = match ($r['status']) {
              'imported' => 'ds-badge-success', 'failed' => 'ds-badge-danger',
              'skipped'  => 'ds-badge-warning', 'duplicate' => 'ds-badge-warning',
              'invalid'  => 'ds-badge-danger',  default => 'ds-badge-muted',
            };
          ?>
            <tr>
              <td class="iw-rn"><?= (int) $r['row_number'] ?></td>
              <td class="iw-cell"><?= esc(implode(' · ', array_slice(array_filter($r['raw']), 0, 3))) ?></td>
              <td>
                <span class="ds-badge <?= $badge ?>"><?= esc(ucfirst($r['status'])) ?></span>
                <?php foreach ($r['errors'] as $e): ?>
                  <span class="iw-err"><?= esc($e['message']) ?></span>
                  <?php if (!empty($e['fix'])): ?><span class="iw-fix">Fix: <?= esc($e['fix']) ?></span><?php endif; ?>
                <?php endforeach; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="iw-actions">
    <?php if ($bad > 0 || (int) $batch['invalid_rows'] > 0): ?>
      <a href="<?= base_url('admin/import/errors/' . (int) $batch['id']) ?>" class="ds-btn ds-btn-ghost ds-btn-sm">
        <i class="ri-download-2-line"></i> Download failed rows
      </a>
    <?php endif; ?>
    <a href="<?= base_url('admin/import/history') ?>" class="ds-btn ds-btn-ghost ds-btn-sm">Import history</a>
    <a href="<?= base_url('admin/' . ($batch['entity_type'] === 'student' ? 'students' : ($batch['entity_type'] === 'teacher' ? 'teachers' : ($batch['entity_type'] === 'product' ? 'products' : 'school-events')))) ?>" class="ds-btn ds-btn-sm">
      View <?= esc($cfg['label']) ?>
    </a>
  </div>
</div>
<?= $this->endSection() ?>
