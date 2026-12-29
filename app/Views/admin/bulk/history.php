<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/productivity.css?v=' . @filemtime(FCPATH . 'assets/css/productivity.css')) ?>">
<style>
/* E013.1 §5 Bulk Operations History — design-system tokens only. */
.pg{background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px;}
.pg-title{font-size:24px;font-weight:900;color:var(--text-primary);margin:0 0 3px;}
.pg-sub{font-size:15px;color:var(--text-secondary);margin:0;}

.bh-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px;}
@media(max-width:820px){.bh-kpis{grid-template-columns:repeat(2,1fr);}}
.bh-kpi{background:var(--bg-card);border:1px solid var(--border-default);border-radius:14px;padding:14px 16px;}
.bh-kpi-n{font-size:24px;font-weight:900;color:var(--text-primary);line-height:1;}
.bh-kpi-l{font-size:12.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.7px;margin-top:5px;}
.bh-kpi.ok .bh-kpi-n{color:var(--color-success);}
.bh-kpi.bad .bh-kpi-n{color:var(--color-danger);}
.bh-kpi.warn .bh-kpi-n{color:var(--color-warning);}

.bh-filters{display:flex;gap:9px;flex-wrap:wrap;margin-bottom:16px;}
.bh-filters select,.bh-filters input{padding:8px 13px;border:1.5px solid var(--border-default);border-radius:11px;
  font-size:15px;font-family:inherit;background:var(--bg-card);color:var(--text-primary);}
.bh-filters select:focus,.bh-filters input:focus{border-color:var(--accent);outline:none;}

.bh-card{background:var(--bg-card);border:1px solid var(--border-default);border-radius:18px;overflow:hidden;}
.bh-scroll{overflow-x:auto;}
.bh-tbl{width:100%;border-collapse:collapse;font-size:15px;min-width:860px;}
.bh-tbl th{text-align:left;padding:10px 16px;font-size:13px;font-weight:800;text-transform:uppercase;
  letter-spacing:.04em;color:var(--text-secondary);background:var(--bg-card-2);white-space:nowrap;}
.bh-tbl td{padding:11px 16px;border-top:1px solid var(--border-subtle);color:var(--text-body);vertical-align:middle;}
.bh-tbl tr:hover td{background:var(--bg-hover);}
.bh-op{font-weight:700;color:var(--text-primary);}
.bh-muted{color:var(--text-secondary);font-size:14px;}
.bh-err{margin-top:4px;font-size:13.5px;color:var(--color-danger);}
.bh-empty{padding:44px 20px;text-align:center;color:var(--text-secondary);font-size:15px;}
.bh-empty i{display:block;font-size:32px;margin-bottom:8px;opacity:.5;}
@media (max-width:640px){.pg{padding:16px 12px 50px;}}
</style>

<div class="pg">
  <div class="pg-hd">
    <div>
      <h1 class="pg-title">Bulk Operations History<?= help_button('admin.bulk.history') ?></h1>
      <p class="pg-sub">Every bulk run in your organization — what ran, who ran it, and what it touched.</p>
    </div>
    <a href="<?= base_url('admin/bulk/operations') ?>" data-back class="ds-btn ds-btn-ghost ds-btn-sm">
      <i class="ri-arrow-left-line"></i> Back
    </a>
  </div>

  <div class="bh-kpis">
    <div class="bh-kpi"><div class="bh-kpi-n"><?= (int) $stats['runs'] ?></div><div class="bh-kpi-l">Total runs</div></div>
    <div class="bh-kpi ok"><div class="bh-kpi-n"><?= (int) $stats['succeeded'] ?></div><div class="bh-kpi-l">Records succeeded</div></div>
    <div class="bh-kpi bad"><div class="bh-kpi-n"><?= (int) $stats['failed'] ?></div><div class="bh-kpi-l">Records failed</div></div>
    <div class="bh-kpi warn"><div class="bh-kpi-n"><?= (int) $stats['problem_runs'] ?></div><div class="bh-kpi-l">Runs w/ issues</div></div>
  </div>

  <form class="bh-filters" method="get" action="<?= base_url('admin/bulk/history') ?>">
    <select name="operation">
      <option value="">All operations</option>
      <?php foreach ($operations as $key => $meta): ?>
        <option value="<?= esc($key) ?>" <?= ($filters['operation'] ?? '') === $key ? 'selected' : '' ?>><?= esc($meta[0]) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status">
      <option value="">Any status</option>
      <?php foreach (['completed' => 'Completed', 'partial' => 'Partial', 'failed' => 'Failed'] as $v => $l): ?>
        <option value="<?= $v ?>" <?= ($filters['status'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="from" value="<?= esc($filters['from'] ?? '') ?>" title="From">
    <input type="date" name="to"   value="<?= esc($filters['to'] ?? '') ?>"   title="To">
    <button type="submit" class="ds-btn ds-btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
    <?php if (array_filter($filters)): ?>
      <a href="<?= base_url('admin/bulk/history') ?>" class="ds-btn ds-btn-ghost ds-btn-sm">Clear</a>
    <?php endif; ?>
  </form>

  <div class="bh-card">
    <?php if (empty($runs)): ?>
      <div class="bh-empty">
        <i class="ri-stack-line"></i>
        No bulk operations<?= array_filter($filters) ? ' match these filters' : ' yet' ?>.
      </div>
    <?php else: ?>
      <div class="bh-scroll">
        <table class="bh-tbl">
          <thead>
            <tr>
              <th>Operation</th><th>User</th><th>Date</th><th>Entity</th>
              <th>Total</th><th>Success</th><th>Failed</th><th>Duration</th><th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($runs as $r):
              $badge = $r['status'] === 'completed' ? 'ds-badge-success'
                     : ($r['status'] === 'failed' ? 'ds-badge-danger' : 'ds-badge-warning');
              $errs  = $r['errors'] ? (json_decode($r['errors'], true) ?: []) : [];
            ?>
              <tr>
                <td>
                  <div class="bh-op"><?= esc($operations[$r['operation']][0] ?? $r['operation']) ?></div>
                  <?php if ($errs): ?>
                    <div class="bh-err"><i class="ri-error-warning-line"></i>
                      <?= esc(mb_strimwidth((string) $errs[0], 0, 70, '…')) ?>
                      <?= count($errs) > 1 ? ' (+' . (count($errs) - 1) . ' more)' : '' ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="bh-muted"><?= esc($r['actor_name'] ?: 'System') ?></td>
                <td class="bh-muted"><?= esc(date('M j, Y g:ia', strtotime($r['created_at']))) ?></td>
                <td><span class="ds-badge ds-badge-muted"><?= esc($r['entity_type']) ?></span></td>
                <td><?= (int) $r['target_count'] ?></td>
                <td style="color:var(--color-success);font-weight:700;"><?= (int) $r['success_count'] ?></td>
                <td style="color:<?= (int) $r['fail_count'] > 0 ? 'var(--color-danger)' : 'var(--text-secondary)' ?>;font-weight:700;"><?= (int) $r['fail_count'] ?></td>
                <td class="bh-muted"><?= (int) $r['duration_ms'] ?>ms</td>
                <td><span class="ds-badge <?= $badge ?>"><?= esc(ucfirst($r['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
