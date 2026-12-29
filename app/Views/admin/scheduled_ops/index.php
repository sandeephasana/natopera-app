<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/productivity.css?v=' . @filemtime(FCPATH . 'assets/css/productivity.css')) ?>">
<style>
.so{font-family:inherit;padding:22px 24px 60px;}
.so-hd{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px;flex-wrap:wrap;}
.so-hd h1{font-size:22px;font-weight:900;color:var(--text-primary);margin:0;}
.so-hd p{font-size:14.5px;color:var(--text-secondary);margin:2px 0 0;}
.so-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:14px;margin-bottom:26px;}
.so-card{background:var(--bg-card);border:1px solid var(--border-default);border-radius:16px;padding:16px 18px;}
.so-card.off{opacity:.6;}
.so-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:8px;}
.so-name{font-size:15.5px;font-weight:800;color:var(--text-primary);}
.so-desc{font-size:13.5px;color:var(--text-secondary);line-height:1.5;margin:2px 0 10px;}
.so-audience{display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:700;color:var(--accent);background:var(--bg-info,var(--bg-card-2));border-radius:99px;padding:3px 9px;margin-bottom:10px;}
.so-row{display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;}
.so-row select,.so-row input[type=time]{padding:6px 9px;border:1.5px solid var(--border-default);border-radius:8px;font-size:14px;background:var(--bg-field,var(--bg-card));color:var(--text-primary);}
.so-last{font-size:13px;color:var(--text-secondary);margin-top:8px;}
.so-status{display:inline-flex;align-items:center;gap:4px;font-size:12.5px;font-weight:700;padding:2px 8px;border-radius:99px;}
.so-status.completed{background:var(--bg-success);color:var(--text-success);}
.so-status.partial{background:var(--bg-warning,var(--bg-card-2));color:var(--color-warning);}
.so-status.failed{background:var(--bg-danger);color:var(--color-danger);}
.so-status.skipped{background:var(--bg-card-2);color:var(--text-secondary);}
.so-actions{display:flex;gap:8px;margin-top:12px;}
.so-toggle{position:relative;width:38px;height:21px;border-radius:99px;background:var(--border-default);cursor:pointer;flex-shrink:0;border:none;padding:0;}
.so-toggle.on{background:var(--accent);}
.so-toggle span{position:absolute;top:2px;left:2px;width:17px;height:17px;border-radius:50%;background:#fff;transition:left .15s;}
.so-toggle.on span{left:19px;}
.so-hist{background:var(--bg-card);border:1px solid var(--border-default);border-radius:16px;overflow:hidden;}
.so-hist table{width:100%;border-collapse:collapse;font-size:14.5px;}
.so-hist th{text-align:left;padding:9px 14px;background:var(--bg-card-2);color:var(--text-secondary);font-size:12.5px;text-transform:uppercase;font-weight:800;}
.so-hist td{padding:9px 14px;border-top:1px solid var(--border-subtle);color:var(--text-body);}
.so-empty{padding:30px;text-align:center;color:var(--text-secondary);font-size:14.5px;}
</style>

<div class="so">
  <div class="so-hd">
    <div>
      <h1><i class="ri-time-line"></i> Scheduled Operations</h1>
      <p>Automated reminders and digests. Reuses the exact notification, email, and audit paths every hand-fired action uses.</p>
    </div>
  </div>

  <?php if (empty($jobs)): ?>
    <div class="so-empty">No scheduled operations are available on your plan.</div>
  <?php else: ?>
  <div class="so-grid">
    <?php foreach ($jobs as $key => $meta):
        $sch = $schedules[$key] ?? null;
        $enabled = $sch && (int) $sch['enabled'] === 1;
    ?>
    <div class="so-card <?= $sch && !$enabled ? 'off' : '' ?>" data-so-card="<?= esc($key) ?>">
      <div class="so-top">
        <div>
          <div class="so-name"><?= esc($meta['label']) ?></div>
        </div>
        <?php if ($canManage): ?>
        <button type="button" class="so-toggle <?= $enabled ? 'on' : '' ?>" data-so-toggle
                data-id="<?= (int) ($sch['id'] ?? 0) ?>" data-key="<?= esc($key) ?>"
                title="<?= $enabled ? 'Enabled' : 'Disabled' ?>"><span></span></button>
        <?php endif; ?>
      </div>
      <div class="so-desc"><?= esc($meta['description']) ?></div>
      <div class="so-audience"><i class="ri-group-line"></i> <?= esc($meta['audience']) ?></div>

      <?php if ($canManage): ?>
      <form data-so-form data-key="<?= esc($key) ?>">
        <div class="so-row">
          <select name="frequency" data-so-freq>
            <option value="daily"   <?= ($sch['frequency'] ?? $meta['frequency']) === 'daily'   ? 'selected' : '' ?>>Daily</option>
            <option value="weekly"  <?= ($sch['frequency'] ?? $meta['frequency']) === 'weekly'  ? 'selected' : '' ?>>Weekly</option>
            <option value="monthly" <?= ($sch['frequency'] ?? $meta['frequency']) === 'monthly' ? 'selected' : '' ?>>Monthly</option>
          </select>
          <input type="time" name="run_at" value="<?= esc(substr($sch['run_at'] ?? '08:00:00', 0, 5)) ?>">
          <select name="run_dow" data-so-dow style="display:<?= ($sch['frequency'] ?? '') === 'weekly' ? 'inline-block' : 'none' ?>">
            <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $i => $d): ?>
              <option value="<?= $i ?>" <?= (int) ($sch['run_dow'] ?? 1) === $i ? 'selected' : '' ?>><?= $d ?></option>
            <?php endforeach; ?>
          </select>
          <select name="run_dom" data-so-dom style="display:<?= ($sch['frequency'] ?? '') === 'monthly' ? 'inline-block' : 'none' ?>">
            <?php for ($d = 1; $d <= 28; $d++): ?>
              <option value="<?= $d ?>" <?= (int) ($sch['run_dom'] ?? 1) === $d ? 'selected' : '' ?>>Day <?= $d ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <input type="hidden" name="enabled" value="<?= $enabled ? 1 : 0 ?>">
      </form>
      <?php endif; ?>

      <?php if (!empty($sch['last_run_at'])): ?>
        <div class="so-last">
          Last run <?= date('M j, g:i A', strtotime($sch['last_run_at'])) ?> —
          <span class="so-status <?= esc($sch['last_status']) ?>"><?= esc(ucfirst($sch['last_status'])) ?></span>
        </div>
      <?php else: ?>
        <div class="so-last">Never run yet.</div>
      <?php endif; ?>

      <?php if ($canManage): ?>
      <div class="so-actions">
        <button type="button" class="ds-btn ds-btn-ghost ds-btn-sm" data-so-save data-key="<?= esc($key) ?>">Save schedule</button>
        <button type="button" class="ds-btn ds-btn-ghost ds-btn-sm" data-so-run data-key="<?= esc($key) ?>"><i class="ri-play-line"></i> Run now</button>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="so-hist">
    <table>
      <thead><tr><th>Job</th><th>Trigger</th><th>Status</th><th>Reached</th><th>Message</th><th>When</th></tr></thead>
      <tbody>
        <?php if (empty($history)): ?>
          <tr><td colspan="6" class="so-empty">No runs yet.</td></tr>
        <?php else: foreach ($history as $h): ?>
          <tr>
            <td><?= esc($h['label']) ?></td>
            <td><?= esc(ucfirst($h['trigger'])) ?></td>
            <td><span class="so-status <?= esc($h['status']) ?>"><?= esc(ucfirst($h['status'])) ?></span></td>
            <td><?= (int) $h['affected'] ?></td>
            <td><?= esc($h['message']) ?></td>
            <td><?= date('M j, g:i A', strtotime($h['created_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="<?= base_url('assets/js/scheduled-ops.js?v=' . @filemtime(FCPATH . 'assets/js/scheduled-ops.js')) ?>"></script>
<?= $this->endSection() ?>
