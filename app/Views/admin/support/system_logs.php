<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;overflow:hidden;margin-bottom:18px;}
.log-line{font-family:'SF Mono','Fira Mono','Consolas',monospace;font-size:13.5px;padding:5px 16px;border-bottom:1px solid #f5f6f8;line-height:1.5;word-break:break-all;}
.log-line:hover{background:#f6f9fc;}
.log-err{background:#fff7f7;border-left:3px solid #ef4444;}
.log-warn{background:#fffbeb;border-left:3px solid #f59e0b;}
.log-info{border-left:3px solid #e5e7eb;}
</style>

<div class="pg">
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:22px;flex-wrap:wrap;">
    <a data-back href="<?= base_url('admin/support') ?>" style="color:#475569;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Support</a>
    <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;">System Logs</h2>
  </div>

  <div class="ds-card">
    <div style="padding:12px 18px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
      <form method="GET" style="display:flex;gap:8px;align-items:center;">
        <select name="file" onchange="this.form.submit()" style="padding:8px 14px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:14px;font-family:inherit;">
          <?php foreach($files as $f): ?>
            <option value="<?= esc($f) ?>" <?= $selected===$f?'selected':'' ?>><?= esc($f) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <span style="font-size:13px;color:#94a3b8;">Showing latest 300 lines (reversed)</span>
    </div>

    <?php if (empty($lines)): ?>
      <div style="padding:40px;text-align:center;color:#000;font-size:15px;">No log content found.</div>
    <?php else: ?>
      <div style="max-height:70vh;overflow-y:auto;">
        <?php foreach($lines as $line):
          $cl = 'log-info';
          if (stripos($line,'ERROR')!==false || stripos($line,'CRITICAL')!==false) $cl='log-err';
          elseif (stripos($line,'WARNING')!==false || stripos($line,'WARN')!==false) $cl='log-warn';
        ?>
        <div class="log-line <?= $cl ?>"><?= htmlspecialchars($line) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
