<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.pg{background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px;}
.pg-title{font-size:24px;font-weight:900;color:var(--text-primary);margin:0 0 3px;}
.pg-sub{font-size:15px;color:var(--text-secondary);margin:0;}
.ah-grid{display:grid;grid-template-columns:1fr;gap:18px;}
@media (min-width:1020px){.ah-grid{grid-template-columns:1.2fr .8fr;}}
.ah-card{background:var(--bg-card);border:1px solid var(--border-default);border-radius:18px;overflow:hidden;}
.ah-card-hd{display:flex;align-items:center;gap:9px;padding:13px 18px;border-bottom:1px solid var(--border-subtle);
  font-size:15px;font-weight:800;color:var(--text-primary);}
.ah-row{display:flex;gap:11px;padding:11px 18px;border-top:1px solid var(--border-subtle);align-items:flex-start;}
.ah-row:first-of-type{border-top:none;}
.ah-ic{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:15px;}
.ah-ic.a{background:var(--bg-warning);color:var(--color-warning);}
.ah-ic.r{background:var(--bg-success);color:var(--color-success);}
.ah-ic.b{background:var(--ic-purple,var(--bg-card-2));color:var(--accent);}
.ah-muted{color:var(--text-secondary);font-size:14px;}
.ah-empty{padding:40px 20px;text-align:center;color:var(--text-secondary);font-size:15px;}
.ah-empty i{display:block;font-size:30px;margin-bottom:8px;opacity:.5;}
@media (max-width:640px){.pg{padding:16px 12px 50px;}}
</style>

<div class="pg">
  <div class="pg-hd">
    <div>
      <h1 class="pg-title">Archive History<?= help_button('admin.archive.history') ?></h1>
      <p class="pg-sub">Every archive, restore and bulk operation across your organization.</p>
    </div>
    <a href="<?= base_url('admin/archive') ?>" data-back class="ds-btn ds-btn-ghost ds-btn-sm">
      <i class="ri-arrow-left-line"></i> Back
    </a>
  </div>

  <div class="ah-grid">
    <!-- Archive / restore trail -->
    <div class="ah-card">
      <div class="ah-card-hd"><i class="ri-inbox-archive-line"></i> Archive &amp; restore</div>
      <?php if (empty($history)): ?>
        <div class="ah-empty"><i class="ri-time-line"></i> No archive activity yet.</div>
      <?php else: ?>
        <?php foreach ($history as $h): ?>
          <div class="ah-row">
            <span class="ah-ic <?= $h['action'] === 'archive' ? 'a' : 'r' ?>">
              <i class="<?= $h['action'] === 'archive' ? 'ri-inbox-archive-line' : 'ri-arrow-go-back-line' ?>"></i>
            </span>
            <div style="min-width:0;flex:1;">
              <div style="font-weight:700;color:var(--text-primary);font-size:15px;">
                <?= esc($entities[$h['entity_type']]['label'] ?? ucfirst($h['entity_type'])) ?>:
                <?= esc($h['entity_label'] ?: '#' . $h['entity_id']) ?>
                <span class="ah-muted" style="font-weight:600;"><?= $h['action'] === 'archive' ? 'archived' : 'restored' ?></span>
              </div>
              <div class="ah-muted">
                <?= esc($h['actor_name'] ?: 'System') ?> · <?= esc(date('M j, Y g:ia', strtotime($h['created_at']))) ?>
                <?= !empty($h['reason']) ? ' · ' . esc($h['reason']) : '' ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Bulk operation runs -->
    <div class="ah-card">
      <div class="ah-card-hd"><i class="ri-stack-line"></i> Recent bulk operations</div>
      <?php if (empty($runs)): ?>
        <div class="ah-empty"><i class="ri-stack-line"></i> No bulk operations yet.</div>
      <?php else: ?>
        <?php foreach ($runs as $r):
          $badge = $r['status'] === 'completed' ? 'ds-badge-success'
                 : ($r['status'] === 'failed' ? 'ds-badge-danger' : 'ds-badge-warning');
        ?>
          <div class="ah-row">
            <span class="ah-ic b"><i class="ri-stack-line"></i></span>
            <div style="min-width:0;flex:1;">
              <div style="font-weight:700;color:var(--text-primary);font-size:15px;">
                <?= esc(\App\Services\BulkOperationService::OPERATIONS[$r['operation']][0] ?? $r['operation']) ?>
                <span class="ds-badge <?= $badge ?>" style="margin-left:5px;"><?= esc($r['status']) ?></span>
              </div>
              <div class="ah-muted">
                <?= (int) $r['success_count'] ?>/<?= (int) $r['target_count'] ?> succeeded<?= (int) $r['fail_count'] > 0 ? ', ' . (int) $r['fail_count'] . ' failed' : '' ?>
                · <?= esc($r['actor_name'] ?: 'System') ?>
                · <?= esc(date('M j, Y g:ia', strtotime($r['created_at']))) ?>
                · <?= (int) $r['duration_ms'] ?>ms
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
