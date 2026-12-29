<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/import.css?v=' . @filemtime(FCPATH . 'assets/css/import.css')) ?>">
<?php
$cfg     = $types[$batch['entity_type']] ?? ['label' => $batch['entity_type']];
$cols    = array_keys($rows[0]['raw'] ?? []);
$lim     = $summary['plan_limit'] ?? null;
$valid   = (int) $summary['valid'];
// Plan headroom can cap what actually gets created — say so BEFORE they commit.
$capped  = $lim && !$lim['unlimited'] && $lim['remaining'] !== null && $valid > (int) $lim['remaining'];
?>
<div class="iw">
  <div class="iw-hd">
    <div>
      <h1 class="iw-title">Preview — <?= esc($cfg['label']) ?></h1>
      <p class="iw-sub"><?= esc($batch['file_name']) ?> · <?= strtoupper($batch['file_type']) ?> · nothing has been created yet.</p>
    </div>
    <a href="<?= base_url('admin/import') ?>" class="ds-btn ds-btn-ghost ds-btn-sm"><i class="ri-arrow-left-line"></i> Start over</a>
  </div>

  <?php $step = 3; echo $this->include('admin/import/_steps'); ?>

  <div class="iw-tiles">
    <div class="iw-tile"><div class="iw-tile-n"><?= (int) $summary['total'] ?></div><div class="iw-tile-l">Total rows</div></div>
    <div class="iw-tile ok"><div class="iw-tile-n"><?= $valid ?></div><div class="iw-tile-l">Valid</div></div>
    <div class="iw-tile bad"><div class="iw-tile-n"><?= (int) $summary['invalid'] ?></div><div class="iw-tile-l">Invalid</div></div>
    <div class="iw-tile dup"><div class="iw-tile-n"><?= (int) $summary['duplicates'] ?></div><div class="iw-tile-l">Duplicates</div></div>
    <div class="iw-tile warn"><div class="iw-tile-n"><?= (int) $summary['warnings'] ?></div><div class="iw-tile-l">Warnings</div></div>
  </div>

  <?php if ($batch['status'] !== 'validated'): ?>
    <div class="iw-note" style="border:1.5px solid var(--color-success);">
      <i class="ri-check-line"></i> This file has already been imported.
      <a href="<?= base_url('admin/import/summary/' . (int) $batch['id']) ?>" style="color:var(--accent);font-weight:700;">View the summary</a>.
    </div>
  <?php endif; ?>

  <?php if ($capped): ?>
    <div class="iw-note" style="border:1.5px solid var(--color-warning);">
      <i class="ri-error-warning-line"></i>
      Your plan has room for <strong><?= (int) $lim['remaining'] ?></strong> more
      <?= esc(strtolower($cfg['label'])) ?> (<?= (int) $lim['current'] ?>/<?= (int) $lim['max'] ?> used).
      The first <?= (int) $lim['remaining'] ?> valid row(s) will be created and the rest skipped —
      upgrade your plan to import them all.
    </div>
  <?php endif; ?>

  <?php if ((int) $summary['invalid'] + (int) $summary['duplicates'] > 0): ?>
    <div class="iw-note">
      <i class="ri-information-line"></i>
      Only the <strong><?= $valid ?></strong> valid row(s) will be imported — invalid and duplicate rows are skipped, never guessed at.
      Fix them in your file and upload again, or
      <a href="<?= base_url('admin/import/errors/' . (int) $batch['id']) ?>" style="color:var(--accent);font-weight:700;">download the error report</a>.
    </div>
  <?php endif; ?>

  <div class="iw-card">
    <div class="iw-card-hd">
      <i class="ri-table-line"></i> Rows
      <span style="margin-left:auto;font-weight:600;color:var(--text-secondary);font-size:14px;">
        showing <?= count($rows) ?> of <?= (int) $summary['total'] ?>
      </span>
    </div>
    <?php if (empty($rows)): ?>
      <div class="iw-empty"><i class="ri-file-list-line"></i> No rows found.</div>
    <?php else: ?>
      <div class="iw-scroll">
        <table class="iw-tbl">
          <thead>
            <tr>
              <th>#</th>
              <?php foreach ($cols as $c): ?><th><?= esc(str_replace('_', ' ', $c)) ?></th><?php endforeach; ?>
              <th>Result</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r):
              $cls = $r['status'] === 'invalid' ? 'bad' : ($r['status'] === 'duplicate' ? 'dup' : '');
            ?>
              <tr class="<?= $cls ?>">
                <td class="iw-rn"><?= (int) $r['row_number'] ?></td>
                <?php foreach ($cols as $c): ?>
                  <td class="iw-cell" title="<?= esc($r['raw'][$c] ?? '') ?>"><?= esc($r['raw'][$c] ?? '') ?></td>
                <?php endforeach; ?>
                <td>
                  <?php if ($r['status'] === 'valid'): ?>
                    <span class="ds-badge ds-badge-success">Will import</span>
                  <?php else: ?>
                    <span class="ds-badge <?= $r['status'] === 'duplicate' ? 'ds-badge-warning' : 'ds-badge-danger' ?>">
                      <?= esc(ucfirst($r['status'])) ?>
                    </span>
                  <?php endif; ?>
                  <?php foreach ($r['errors'] as $e): ?>
                    <span class="iw-err"><i class="ri-close-circle-line"></i> <?= esc($e['message']) ?></span>
                    <?php if (!empty($e['fix'])): ?><span class="iw-fix">Fix: <?= esc($e['fix']) ?></span><?php endif; ?>
                  <?php endforeach; ?>
                  <?php foreach ($r['warnings'] as $w): ?>
                    <span class="iw-warn"><i class="ri-alert-line"></i> <?= esc($w) ?></span>
                  <?php endforeach; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="iw-actions">
    <?php if ((int) $summary['invalid'] + (int) $summary['duplicates'] > 0): ?>
      <a href="<?= base_url('admin/import/errors/' . (int) $batch['id']) ?>" class="ds-btn ds-btn-ghost ds-btn-sm">
        <i class="ri-download-2-line"></i> Error report
      </a>
    <?php endif; ?>
    <a href="<?= base_url('admin/import') ?>" class="ds-btn ds-btn-ghost ds-btn-sm">Cancel</a>
    <?php if ($batch['status'] === 'validated' && $valid > 0): ?>
      <form method="post" action="<?= base_url('admin/import/run/' . (int) $batch['id']) ?>
        <?= csrf_field() ?>"
            onsubmit="return confirm('Import <?= $valid ?> valid row(s)? This cannot be undone from here — imported records can be archived afterwards.');">
        <button type="submit" class="ds-btn ds-btn-sm">
          <i class="ri-check-double-line"></i> Import <?= $valid ?> valid row<?= $valid === 1 ? '' : 's' ?>
        </button>
      </form>
    <?php elseif ($valid === 0): ?>
      <button type="button" class="ds-btn ds-btn-sm" disabled title="No valid rows to import">Nothing to import</button>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
