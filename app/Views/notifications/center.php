<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php helper('notify'); $pages = (int) ceil(max(1, $total) / $perPage); ?>
<style>
.nc{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:18px 22px 60px;color:#111111;}
.nc-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;}
.nc-head h2{font-size:23px;font-weight:900;margin:0;}
.nc-head .sub{font-size:14.5px;color:#000;}
.nc-tools{display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
.nc-tab{border:1px solid #dfe2e7;background:#fff;color:#6b7185;border-radius:10px;padding:7px 14px;font-size:14.5px;font-weight:800;text-decoration:none;}
.nc-tab.on{background:#111111;color:#fff;border-color:#0ea5e9;}
.nc-tab .b{background:#ef4444;color:#fff;border-radius:20px;padding:0 7px;font-size:12px;margin-left:5px;}
.nc-btn{border:1px solid #dfe2e7;background:#fff;color:#3b6173;border-radius:10px;padding:7px 13px;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.nc-btn:hover{border-color:#7dd3fc;}
.nc-card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;}
.nc-day{font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:12px 18px 6px;}
.nc-item{display:flex;align-items:flex-start;gap:13px;padding:13px 18px;border-top:1px solid #f5f6f8;text-decoration:none;color:inherit;transition:background .12s;}
.nc-item:hover{background:#f6f9fc;}
.nc-item.unread{background:#f0f9ff;}
.nc-item.unread:hover{background:#f1f6fa;}
.nc-ic{width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex:0 0 auto;color:#fff;}
.nc-bd{flex:1;min-width:0;}
.nc-ttl{font-size:15.5px;font-weight:800;display:flex;align-items:center;gap:8px;}
.nc-tag{font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;border-radius:6px;padding:1px 7px;}
.nc-msg{font-size:14.5px;color:#5b6172;margin-top:3px;line-height:1.5;}
.nc-time{font-size:13px;color:#000;font-weight:600;margin-top:4px;}
.nc-dot{width:9px;height:9px;border-radius:50%;background:#0284c7;flex:0 0 auto;margin-top:6px;}
.nc-empty{padding:50px;text-align:center;color:#b6bccb;}
.nc-empty i{font-size:42px;display:block;margin-bottom:10px;opacity:.5;}
.nc-pager{display:flex;justify-content:center;gap:8px;margin-top:16px;}
.nc-pager a,.nc-pager span{white-space:nowrap;display:inline-flex;align-items:center;gap:3px;border:1px solid #dfe2e7;background:#fff;border-radius:9px;padding:7px 13px;font-size:14.5px;font-weight:700;color:#6b7185;text-decoration:none;}
.nc-pager .cur{background:#e0f2fe;color:#0369a1;border-color:#bae6fd;}
.nc-pager .off{opacity:.4;pointer-events:none;}
</style>

<div class="nc">
  <div class="nc-head">
    <div>
      <h2>Notifications</h2>
      <div class="sub"><?= (int) $unread ?> unread · <?= (int) $allCount ?> total</div>
    </div>
    <div class="nc-tools">
      <a class="nc-tab <?= $filter==='all'?'on':'' ?>" href="<?= base_url('notify?filter=all') ?>">All</a>
      <a class="nc-tab <?= $filter==='unread'?'on':'' ?>" href="<?= base_url('notify?filter=unread') ?>">Unread<?php if($unread>0): ?><span class="b"><?= $unread ?></span><?php endif; ?></a>
      <button class="nc-btn" onclick="ncReadAll()"><i class="ri-check-double-line"></i> Mark all read</button>
      <button class="nc-btn" onclick="ncClear()"><i class="ri-delete-bin-line"></i> Clear read</button>
    </div>
  </div>

  <div class="nc-card">
    <?php if(empty($items)): ?>
      <div class="nc-empty"><i class="ri-notification-off-line"></i><div style="font-size:16px;font-weight:700;">You're all caught up</div><div style="font-size:14.5px;margin-top:4px;"><?= $filter==='unread' ? 'No unread notifications.' : 'No notifications yet.' ?></div></div>
    <?php else: $lastDay=null; foreach($items as $n):
      [$icon,$color] = notify_type_meta($n['type'] ?? 'general');
      $day = date('Y-m-d', strtotime($n['created_at']));
      $dayLbl = $day===date('Y-m-d') ? 'Today' : ($day===date('Y-m-d', strtotime('-1 day')) ? 'Yesterday' : date('d M Y', strtotime($n['created_at'])));
      $unreadRow = (int)$n['is_read']===0;
      if($day!==$lastDay){ $lastDay=$day; ?><div class="nc-day"><?= $dayLbl ?></div><?php } ?>
      <a class="nc-item <?= $unreadRow?'unread':'' ?>" href="<?= base_url('notify/open/'.(int)$n['id']) ?>">
        <span class="nc-ic" style="background:<?= $color ?>;"><i class="<?= $icon ?>"></i></span>
        <div class="nc-bd">
          <div class="nc-ttl"><?= esc($n['title']) ?> <span class="nc-tag" style="background:<?= $color ?>1a;color:<?= $color ?>;"><?= esc(notify_type_meta($n['type']??'general')[2]) ?></span></div>
          <?php if(!empty($n['body'])): ?><div class="nc-msg"><?= esc($n['body']) ?></div><?php endif; ?>
          <div class="nc-time"><i class="ri-time-line"></i> <?= notify_time_ago($n['created_at']) ?> · <?= date('d M Y, g:i A', strtotime($n['created_at'])) ?></div>
        </div>
        <?php if($unreadRow): ?><span class="nc-dot"></span><?php endif; ?>
      </a>
    <?php endforeach; endif; ?>
  </div>

  <?php if($pages > 1): ?>
  <div class="nc-pager">
    <a class="<?= $page<=1?'off':'' ?>" href="<?= base_url('notify?filter='.$filter.'&page='.($page-1)) ?>"><i class="ri-arrow-left-s-line"></i> Prev</a>
    <span class="cur"><?= $page ?> / <?= $pages ?></span>
    <a class="<?= $page>=$pages?'off':'' ?>" href="<?= base_url('notify?filter='.$filter.'&page='.($page+1)) ?>">Next <i class="ri-arrow-right-s-line"></i></a>
  </div>
  <?php endif; ?>
</div>

<script>
const NBASE='<?= base_url() ?>';
async function ncReadAll(){ await fetch(NBASE+'notify/read-all',{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'}}); location.reload(); }
async function ncClear(){ if(!confirm('Remove all read notifications?'))return; await fetch(NBASE+'notify/clear-read',{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'}}); location.reload(); }
</script>
<?= $this->endSection() ?>
