<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;overflow:hidden;margin-bottom:18px;}
.tbl-hd{display:grid;grid-template-columns:120px 1fr 1fr 90px 80px 110px;align-items:center;gap:8px;padding:9px 18px;background:#f6f9fc;font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;}
.tbl-row{display:grid;grid-template-columns:120px 1fr 1fr 90px 80px 110px;align-items:center;gap:8px;padding:11px 18px;border-top:1px solid #f1f2f4;font-size:14px;}
.tbl-row:hover{background:#f6f9fc;}
.badge{border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;display:inline-block;}
</style>

<div class="pg">
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:22px;flex-wrap:wrap;">
    <a data-back href="<?= base_url('admin/support') ?>" style="color:#475569;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Support</a>
    <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;">Notification Logs</h2>
  </div>

  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
    <input type="text" name="q" value="<?= esc($filters['search']) ?>" placeholder="Search title or body…"
           style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;flex:1;min-width:160px;">
    <select name="type" style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
      <option value="">All Types</option>
      <?php foreach(['system','payment','academic','event','attendance'] as $t): ?>
        <option value="<?= $t ?>" <?= $filters['type']===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" style="padding:9px 18px;background:#0284c7;color:#fff;border:none;border-radius:12px;font-size:15px;font-weight:700;cursor:pointer;">Filter</button>
    <a href="<?= base_url('admin/support/notification-logs') ?>" style="padding:9px 14px;background:#f3f4f6;color:#000;border-radius:12px;font-size:15px;font-weight:600;text-decoration:none;">Clear</a>
  </form>

  <div class="ds-card">
    <div class="tbl-hd"><div>Type</div><div>Title</div><div>Tenant</div><div>Read</div><div>Ch.</div><div>Sent</div></div>
    <?php if (empty($logs)): ?>
      <div style="padding:40px;text-align:center;color:#000;font-size:15px;"><i class="ri-inbox-line" style="font-size:34px;display:block;margin-bottom:8px;"></i>No notifications found.</div>
    <?php else: ?>
      <?php foreach($logs as $n):
        $cols=['system'=>'#0ea5e9','payment'=>'#059669','academic'=>'#0284c7','event'=>'#475569','attendance'=>'#d97706'];
        $col = $cols[$n['type']] ?? '#000';
      ?>
      <div class="tbl-row">
        <div><span class="ds-badge" style="background:<?= $col ?>22;color:<?= $col ?>;"><?= esc($n['type']) ?></span></div>
        <div>
          <div style="font-weight:700;color:#111111;"><?= esc($n['title']) ?></div>
          <div style="font-size:12px;color:#94a3b8;margin-top:2px;"><?= esc(mb_strimwidth($n['body']??'',0,60,'…')) ?></div>
        </div>
        <div style="color:#000;"><?= esc($n['tenant_name']??'—') ?></div>
        <div><span style="color:<?= $n['is_read']?'#059669':'#94a3b8' ?>;font-weight:700;"><?= $n['is_read']?'Read':'Unread' ?></span></div>
        <div style="color:#000;font-size:12px;"><?= esc($n['channel']??'in-app') ?></div>
        <div style="color:#94a3b8;font-size:12px;"><?= date('d M H:i',strtotime($n['created_at'])) ?></div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
