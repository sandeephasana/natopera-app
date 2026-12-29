<?= $this->extend('layouts/parent') ?>
<?= $this->section('content') ?>
<?php helper('notify'); ?>
<style>
.nw{padding:20px 24px 55px;}
.nw-hd{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:16px;}
.nw-hd h2{font-size:23px;font-weight:900;margin:0;color:var(--text-primary);}
.nbtn{border:1px solid var(--border-default);background:var(--card-surface);color:var(--accent-text);
      border-radius:10px;padding:8px 13px;font-size:14.5px;font-weight:700;text-decoration:none;
      display:inline-flex;align-items:center;gap:6px;}
.nbtn:hover{background:var(--accent-light);}
.ncard{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;
       box-shadow:var(--shadow-card);overflow:hidden;}
.item{display:flex;align-items:flex-start;gap:13px;padding:13px 18px;border-top:1px solid var(--border-subtle);
      text-decoration:none;color:inherit;}
.item:first-child{border-top:none;}
.item:hover{background:var(--hover-surface);}
.item.un{background:var(--accent-light);}
.ic{width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;
    font-size:19px;color:#fff;flex:0 0 auto;}
.empty{padding:50px;text-align:center;color:var(--text-faint,#b6bccb);}
</style>
<div class="nw">
  <div class="nw-hd">
    <div>
      <h2>Notifications</h2>
      <div style="font-size:14.5px;color:var(--text-secondary);"><?= (int)$unread ?> unread · across all your children</div>
    </div>
    <?php if ($unread > 0): ?>
    <a class="nbtn" href="<?= base_url('parent/notifications/read-all') ?>"><i class="ri-check-double-line"></i> Mark all read</a>
    <?php endif; ?>
  </div>

  <div class="ncard">
    <?php if (empty($items)): ?>
      <div class="ds-empty">
        <i class="ri-notification-off-line" style="font-size:40px;display:block;margin-bottom:10px;opacity:.4;"></i>
        No notifications yet.
      </div>
    <?php else: foreach ($items as $n):
        [$ic, $col] = notify_type_meta($n['type'] ?? 'general');
        $un = (int)$n['is_read'] === 0;
    ?>
      <a class="item <?= $un ? 'un' : '' ?>" href="<?= base_url('parent/notifications/read/'.(int)$n['id']) ?>">
        <span class="ic" style="background:<?= $col ?>;"><i class="<?= $ic ?>"></i></span>
        <div style="flex:1;min-width:0;">
          <div style="font-size:15.5px;font-weight:800;color:var(--text-primary);">
            <?= esc($n['title']) ?>
            <span style="font-size:13px;color:var(--text-secondary);font-weight:600;">· <?= esc($n['student_name'] ?? '') ?></span>
          </div>
          <?php if (!empty($n['body'])): ?>
          <div style="font-size:14.5px;color:var(--text-secondary);margin-top:3px;line-height:1.5;"><?= esc($n['body']) ?></div>
          <?php endif; ?>
          <div style="font-size:13px;color:var(--text-faint,#b0b6c8);margin-top:4px;">
            <i class="ri-time-line"></i>
            <?= notify_time_ago($n['created_at']) ?> · <?= date('M j, Y, g:i A', strtotime($n['created_at'])) ?>
          </div>
        </div>
        <?php if ($un): ?>
        <span style="width:9px;height:9px;border-radius:50%;background:var(--accent);flex:0 0 auto;margin-top:6px;"></span>
        <?php endif; ?>
      </a>
    <?php endforeach; endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
