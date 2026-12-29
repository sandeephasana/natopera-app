<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="doc-wrap">
  <h1 class="pg-title">History<?= help_button('admin.documentation.revisions') ?></h1>
  <?= view('admin/documentation/_nav', ['active' => 'articles']) ?>

  <div class="doc-bar">
    <div><strong><?= esc($article['title']) ?></strong>
      <span class="ds-badge ds-badge-<?= $article['status'] === 'published' ? 'active' : 'pending' ?>"><?= esc(ucfirst($article['status'])) ?></span>
      <span class="doc-dim">v<?= esc($article['version']) ?></span></div>
    <a class="ds-btn ds-btn-light" href="<?= base_url('admin/documentation/articles/edit/' . $article['id']) ?>">Back to editor</a>
  </div>

  <div class="ds-card doc-card">
    <div class="ds-card-bd">
      <?php if ($revisions === []): ?>
        <div class="doc-empty">
          <i class="ri-history-line"></i>
          <p><strong>No history yet</strong></p>
          <p>A revision is recorded each time this article is saved.</p>
        </div>
      <?php else: ?>
        <p class="ds-help">Each entry is the state <em>before</em> that save. Restoring snapshots the current state first, so a restore is itself undoable.</p>
        <?php foreach ($revisions as $r): $d = $diffs[$r['id']] ?? []; ?>
          <div class="doc-rev">
            <div class="doc-rev-hd">
              <span class="doc-rev-n">#<?= (int) $r['revision'] ?></span>
              <span class="doc-dim"><?= esc(date('M j, Y H:i', strtotime($r['created_at']))) ?></span>
              <?php if (!empty($r['status'])): ?><span class="ds-badge"><?= esc($r['status']) ?></span><?php endif; ?>
              <?php if (!empty($r['note'])): ?><span class="doc-rev-note"><?= esc($r['note']) ?></span><?php endif; ?>
              <a class="ds-btn ds-btn-light ds-btn-sm" href="<?= base_url('admin/documentation/revisions/restore/' . $r['id']) ?>"
                 onclick="return confirm('Restore this revision? The current version will be saved to history first.')">Restore</a>
            </div>
            <?php if ($d === []): ?>
              <p class="doc-dim doc-rev-empty">No field changes recorded against the next version.</p>
            <?php else: ?>
              <table class="doc-table doc-diff">
                <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
                <tbody>
                <?php foreach ($d as $field => $vals): ?>
                  <tr>
                    <td><code><?= esc($field) ?></code></td>
                    <td class="doc-diff-old"><?= esc(mb_strimwidth((string) $vals['old'], 0, 160, '…')) ?></td>
                    <td class="doc-diff-new"><?= esc(mb_strimwidth((string) $vals['new'], 0, 160, '…')) ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
