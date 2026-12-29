<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.pg{background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:18px;overflow:hidden;}
.tbl-hd{display:grid;grid-template-columns:100px 140px 1fr 90px 80px;gap:8px;padding:9px 18px;background:var(--bg-subtle);font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.7px;}
.tbl-row{display:grid;grid-template-columns:100px 140px 1fr 90px 80px;gap:8px;align-items:center;padding:10px 18px;border-top:1px solid var(--border-subtle);transition:background .1s;}
.tbl-row:hover{background:var(--hover-surface);}
@media(max-width:700px){.tbl-hd,.tbl-row{grid-template-columns:80px 1fr 80px!important;}}
.badge{border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;display:inline-block;}
.b-login{background:#d1fae5;color:#065f46;}
.b-failed{background:#fee2e2;color:#b91c1c;}
.b-logout{background:#f3f4f6;color:#000;}
</style>

<div class="pg">
  <div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;flex-wrap:wrap;">
    <a href="<?= base_url('admin/schools/view/'.$school['id']) ?>" style="color:var(--accent);font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> <?= esc($school['name']) ?></a>
    <h2 style="font-size:22px;font-weight:900;color:var(--text-primary);margin:0;">Login History</h2>
    <span style="font-size:14px;color:var(--text-secondary);">Last 100 events</span>
  </div>

  <div class="ds-card">
    <?php if (empty($logs)): ?>
      <div style="text-align:center;padding:60px;color:var(--text-secondary);">
        <i class="ri-login-circle-line" style="font-size:42px;display:block;margin-bottom:12px;opacity:.4;"></i>
        No login history found for this organization.
      </div>
    <?php else: ?>
      <div class="tbl-hd">
        <div>Time</div><div>Actor</div><div>User Agent</div><div>IP</div><div>Event</div>
      </div>
      <?php foreach ($logs as $log):
        $ts  = strtotime($log['created_at']);
        $dt  = date('M j, Y g:ia', $ts);
        $type = $log['action'] === 'login' ? 'login' : ($log['action'] === 'login_failed' ? 'failed' : 'logout');
      ?>
      <div class="tbl-row">
        <div style="font-size:12.5px;color:var(--text-secondary);font-variant-numeric:tabular-nums;"><?= $dt ?></div>
        <div>
          <div style="font-size:14px;font-weight:700;color:var(--text-primary);"><?= esc($log['actor_name'] ?? '—') ?></div>
          <?php if (!empty($log['role'])): ?>
            <div style="font-size:12px;color:var(--text-secondary);"><?= esc(ucfirst(str_replace('_',' ',$log['role']))) ?></div>
          <?php endif; ?>
        </div>
        <div style="font-size:12px;color:var(--text-secondary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= esc($log['user_agent'] ?? '') ?>">
          <?= esc(mb_substr($log['user_agent'] ?? '',0,60)) ?>
        </div>
        <div style="font-size:12.5px;color:var(--text-secondary);font-variant-numeric:tabular-nums;"><?= esc($log['ip_address'] ?? '') ?></div>
        <div><span class="ds-badge b-<?= $type ?>"><?= ucfirst($log['action'] === 'login_failed' ? 'Failed' : $log['action']) ?></span></div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
