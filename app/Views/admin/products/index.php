<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  $money  = fn ($n) => '$' . number_format((float) $n, 0);
  $money2 = fn ($n) => '$' . number_format((float) $n, 2);
  $kind   = $filters['kind'] ?? '';
  $cat    = $filters['category'] ?? '';
  $stat   = (string) ($filters['status'] ?? '');
  $q      = (string) ($filters['search'] ?? '');
  $allCats = array_values(array_unique(array_merge($categories['purchase'] ?? [], $categories['rental'] ?? [])));
  sort($allCats);
  $tabUrl = function (string $k) use ($cat, $stat, $q) {
      return base_url('admin/products') . '?' . http_build_query(array_filter(['kind' => $k, 'category' => $cat, 'status' => $stat, 'q' => $q], fn ($v) => $v !== '' && $v !== null));
  };
  $hasFilter = $cat !== '' || $stat !== '' || $q !== '';
  $overdueN  = count($overdue ?? []);
?>
<style>
.sr{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary,#f5f6f8);min-height:100vh;padding:18px 22px 48px;color:var(--text-primary,#111111);}
.sr-hd{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;}
.sr-hd h2{font-size:24px;font-weight:900;margin:0;letter-spacing:-.2px;display:flex;align-items:center;gap:6px;}
.sr-hd p{font-size:14.5px;color:var(--text-secondary,#5b6172);margin:3px 0 0;}
.sr-hd-act{display:flex;gap:8px;flex-wrap:wrap;}
.btn{display:inline-flex;align-items:center;gap:6px;border-radius:11px;padding:9px 16px;font-size:15px;font-weight:800;cursor:pointer;border:none;text-decoration:none;font-family:inherit;white-space:nowrap;}
.btn.grad{background:var(--accent-grad);color:#fff;box-shadow:0 6px 16px rgba(17,17,17,.28);}
.btn.grad:hover{color:#fff;transform:translateY(-1px);}
.btn.soft{background:var(--bg-card,#fff);color:var(--accent-text,#0369a1);border:1px solid var(--border-3,#dfe2e7);}
.btn.soft:hover{border-color:#7dd3fc;}
/* KPI strip */
.sr-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:16px;}
@media(max-width:1000px){.sr-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}}
.sr-kpi{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:14px;box-shadow:var(--shadow-card);padding:14px 16px;display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit;transition:border-color .15s,transform .15s;}
a.sr-kpi:hover{border-color:#7dd3fc;transform:translateY(-1px);color:inherit;}
.sr-kpi .ic{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:21px;flex:0 0 auto;}
.sr-kpi .v{font-size:24px;font-weight:900;line-height:1.05;letter-spacing:-.3px;}
.sr-kpi .l{font-size:12.5px;font-weight:800;color:var(--text-secondary,#5b6172);text-transform:uppercase;letter-spacing:.5px;margin-top:4px;}
.sr-kpi .go{margin-left:auto;color:var(--text-secondary,#9099b0);font-size:18px;}
/* overdue panel */
.sr-od{background:var(--bg-card,#fff);border:1px solid #fecdd3;border-left:4px solid #ef4444;border-radius:14px;box-shadow:var(--shadow-card);margin-bottom:16px;overflow:hidden;}
.sr-od-hd{display:flex;align-items:center;gap:10px;padding:12px 16px;cursor:pointer;user-select:none;}
.sr-od-hd h4{margin:0;font-size:15.5px;font-weight:800;color:#b91c1c;display:flex;align-items:center;gap:7px;}
.sr-od-hd .cnt{background:#fee2e2;color:#b91c1c;border-radius:999px;padding:1px 9px;font-size:13.5px;font-weight:800;}
.sr-od-hd .sp{flex:1;}
.sr-od-hd a{font-size:14.5px;font-weight:800;color:#b91c1c;text-decoration:none;}
.sr-od-hd .chev{color:#b91c1c;transition:transform .2s;}
.sr-od.closed .chev{transform:rotate(-90deg);}
.sr-od.closed .sr-od-list{display:none;}
.sr-od-list{border-top:1px solid #fde2e4;}
.sr-od-row{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1.2fr) auto auto;gap:12px;align-items:center;padding:9px 16px;border-top:1px solid #fff1f2;font-size:14.5px;}
.sr-od-row:first-child{border-top:none;}
.sr-od-row .who{font-weight:800;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.sr-od-row .what{color:var(--text-secondary,#5b6172);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.sr-od-row .late{background:#fee2e2;color:#b91c1c;border-radius:8px;padding:2px 8px;font-size:13px;font-weight:800;white-space:nowrap;}
.sr-od-row .acts{display:flex;gap:6px;}
.sr-mini{display:inline-flex;align-items:center;gap:4px;border:1px solid var(--border-3,#dfe2e7);background:var(--bg-card,#fff);color:var(--text-body,#374151);border-radius:9px;padding:5px 10px;font-size:13.5px;font-weight:800;cursor:pointer;text-decoration:none;font-family:inherit;}
.sr-mini:hover{border-color:#0ea5e9;color:#0369a1;}
@media(max-width:700px){.sr-od-row{grid-template-columns:1fr auto;}.sr-od-row .what{grid-column:1/2;}.sr-od-row .acts{grid-column:1/-1;}}
/* toolbar */
.sr-bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:14px;box-shadow:var(--shadow-card);padding:10px;margin-bottom:14px;}
.tabs{display:inline-flex;gap:3px;background:var(--bg-card-2,#f3f4f6);border-radius:11px;padding:3px;}
.tab{padding:7px 14px;border-radius:9px;font-size:14.5px;font-weight:800;color:var(--text-secondary,#5b6172);text-decoration:none;display:inline-flex;align-items:center;gap:5px;}
.tab:hover{color:var(--accent-text,#0369a1);}
.tab.on{background:var(--bg-card,#fff);color:var(--accent-text,#0369a1);box-shadow:0 2px 8px rgba(17, 24, 39,.12);}
.sr-search{position:relative;flex:1;min-width:200px;}
.sr-search i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-secondary,#9099b0);}
.sr-search input{width:100%;padding:9px 12px 9px 34px;border:1.5px solid var(--border-field,#d9dde3);border-radius:10px;font-size:15px;font-family:inherit;outline:none;background:var(--bg-field,#fff);color:var(--text-primary);box-sizing:border-box;}
.sr-search input:focus,.sr-sel:focus{border-color:#0ea5e9;}
.sr-sel{padding:9px 30px 9px 11px;border:1.5px solid var(--border-field,#d9dde3);border-radius:10px;font-size:14.5px;font-weight:700;font-family:inherit;background:var(--bg-field,#fff);color:var(--text-primary);outline:none;}
.sr-clear{font-size:14px;font-weight:800;color:var(--text-secondary,#5b6172);text-decoration:none;}
.sr-clear:hover{color:#dc2626;}
.sr-count{font-size:14px;font-weight:700;color:var(--text-secondary,#5b6172);margin:0 2px 10px;}
/* cards */
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:14px;}
.pc{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;box-shadow:var(--shadow-card);transition:transform .15s,box-shadow .15s,border-color .15s;}
.pc:hover{transform:translateY(-2px);box-shadow:0 10px 28px rgba(17, 24, 39,.12);border-color:#bae6fd;}
.pc.off{opacity:.72;}
.pc-img{height:104px;background:linear-gradient(135deg,#f0f9ff,#e0f2fe);display:flex;align-items:center;justify-content:center;font-size:38px;color:#7dd3fc;position:relative;}
.pc-img.k-rental-bg{background:linear-gradient(135deg,#fffbeb,#fef3c7);color:#f59e0b;}
.pc-img.k-both-bg{background:linear-gradient(135deg,#f0fdf4,#dcfce7);color:#22c55e;}
.pc-img img{width:100%;height:100%;object-fit:cover;}
.pc-kind{position:absolute;top:9px;left:9px;border-radius:7px;padding:3px 9px;font-size:12px;font-weight:900;text-transform:uppercase;letter-spacing:.4px;}
.k-purchase{background:#dbeafe;color:#1e40af;} .k-rental{background:#fef3c7;color:#92400e;} .k-both{background:#dcfce7;color:#166534;}
.pc-off{position:absolute;top:9px;right:9px;background:#f3f4f6;color:#374151;border-radius:7px;padding:3px 8px;font-size:12px;font-weight:800;}
.pc-bd{padding:12px 14px 10px;flex:1;display:flex;flex-direction:column;gap:8px;}
.pc-name{font-size:16.5px;font-weight:900;line-height:1.25;}
.pc-cat{font-size:13.5px;color:var(--text-secondary,#5b6172);margin-top:2px;}
.pc-prices{display:flex;gap:14px;flex-wrap:wrap;}
.pc-price .a{font-size:19px;font-weight:900;color:var(--accent-text,#0369a1);line-height:1;}
.pc-price .u{font-size:12.5px;font-weight:700;color:var(--text-secondary,#5b6172);margin-top:3px;text-transform:uppercase;letter-spacing:.4px;}
.pc-stock{font-size:13.5px;font-weight:700;color:var(--text-secondary,#5b6172);}
.pc-bar{height:6px;border-radius:4px;background:var(--border-2,#f1f2f4);overflow:hidden;margin-top:5px;}
.pc-bar b{display:block;height:100%;background:linear-gradient(90deg,#f59e0b,#fbbf24);}
.pc-tags{display:flex;gap:6px;flex-wrap:wrap;}
.chip{background:var(--bg-card-2,#f3f4f6);border-radius:7px;padding:2px 8px;font-size:12.5px;font-weight:800;color:#4b5563;text-decoration:none;display:inline-flex;align-items:center;gap:3px;}
.chip.low{background:#fef3c7;color:#92400e;} .chip.none{background:#fee2e2;color:#b91c1c;} .chip.dig{background:#dcfce7;color:#15803d;}
.pc-ft{display:flex;gap:7px;padding:10px 14px;border-top:1px solid var(--border-2,#f1f2f4);background:var(--bg-card-2,#fcfbff);}
.afull{flex:1;justify-content:center;padding:8px 12px!important;font-size:14.5px!important;}
.ib{border:1px solid var(--border-3,#e2eef7);background:var(--bg-card,#fff);border-radius:10px;width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;color:#6b7185;cursor:pointer;font-size:17px;}
.ib:hover{border-color:#0ea5e9;color:#0369a1;}
.ib-del{color:#dc2626;}
.ib-del:hover{background:#fef2f2;border-color:#fecaca;color:#dc2626;}
.sr-empty{background:var(--bg-card,#fff);border:2px dashed var(--border-3,#e5e7eb);border-radius:18px;padding:44px 20px;text-align:center;color:var(--text-secondary,#5b6172);font-size:15.5px;}
.sr-empty i{font-size:42px;display:block;margin-bottom:10px;opacity:.45;}
@media(max-width:640px){.sr{padding:14px 12px 40px;}.sr-hd-act .btn{flex:1;justify-content:center;}.sr-bar>*{flex:1 1 100%;}.tabs{justify-content:space-between;}}
/* modal (unchanged behaviour) */
.ov{display:none;position:fixed;inset:0;background:rgba(17, 17, 17,.45);z-index:9999;align-items:center;justify-content:center;padding:18px;}
.ov.open{display:flex;}
.md{background:#fff;border-radius:20px;width:100%;max-width:500px;max-height:90vh;overflow:auto;box-shadow:0 24px 80px rgba(0,0,0,.25);padding:24px 26px;position:relative;}
.md h3{margin:0 0 16px;font-size:18px;font-weight:900;display:flex;align-items:center;gap:8px;} .md h3 i{color:#0369a1;}
.md label{display:block;font-size:14px;font-weight:700;color:#374151;margin:11px 0 5px;}
.md input,.md select,.md textarea{width:100%;padding:9px 12px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:15.5px;font-family:inherit;box-sizing:border-box;outline:none;}
.md input:focus,.md select:focus,.md textarea:focus{border-color:#0ea5e9;}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:11px;}
.save{width:100%;margin-top:16px;padding:12px;background:var(--accent-grad);color:#fff;border:none;border-radius:12px;font-size:16px;font-weight:800;cursor:pointer;}
.mx{position:absolute;top:13px;right:15px;background:none;border:none;font-size:24px;color:#000;cursor:pointer;}
#issue-mode label:has(input:checked){background:#111111;color:#fff;}
#p-toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(20px);background:#065f46;color:#fff;padding:12px 20px;border-radius:12px;font-size:15px;font-weight:700;z-index:10001;opacity:0;transition:.25s;box-shadow:0 12px 34px rgba(0,0,0,.3);pointer-events:none;}
@media(max-width:560px){.g2{grid-template-columns:1fr;}.md{max-width:100%;}}
</style>

<div class="sr">
  <div class="sr-hd">
    <div>
      <h2>School Resources<?= function_exists('help_button') ? help_button('admin.products') : '' ?></h2>
      <p>Sell &amp; rent school resources to students — full lifecycle tracking</p>
    </div>
    <div class="sr-hd-act">
      <a href="<?= base_url('admin/products/reports') ?>" class="btn soft"><i class="ri-bar-chart-box-line"></i> Reports</a>
      <button class="btn grad" type="button" onclick="openProduct()"><i class="ri-add-line"></i> Add School Resource</button>
    </div>
  </div>

  <?php foreach (['success' => ['#d1fae5', '#065f46', 'ri-checkbox-circle-line'], 'error' => ['#fee2e2', '#b91c1c', 'ri-error-warning-line']] as $k => $f): if (session()->getFlashdata($k)): ?>
    <div style="background:<?= $f[0] ?>;border-radius:11px;padding:10px 14px;margin-bottom:12px;font-size:15px;color:<?= $f[1] ?>;font-weight:600;"><i class="<?= $f[2] ?>"></i> <?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; endforeach; ?>

  <div class="sr-kpis">
    <div class="sr-kpi"><div class="ic" style="background:#e0f2fe;color:#0369a1;"><i class="ri-shopping-bag-3-line"></i></div>
      <div><div class="v"><?= (int) $invStats['total'] ?></div><div class="l">School Resources</div></div></div>
    <a class="sr-kpi" href="<?= base_url('admin/product-rentals/outstanding') ?>" title="Items on loan"><div class="ic" style="background:#fef3c7;color:#d97706;"><i class="ri-repeat-line"></i></div>
      <div><div class="v"><?= (int) $aStats['active_rentals'] ?></div><div class="l">Active Rentals</div></div><i class="ri-arrow-right-s-line go"></i></a>
    <a class="sr-kpi" href="#srOverdue" onclick="var o=document.getElementById('srOverdue'); if(o){o.classList.remove('closed');}" title="Overdue rentals">
      <div class="ic" style="background:<?= $aStats['overdue'] > 0 ? '#fee2e2' : '#d1fae5' ?>;color:<?= $aStats['overdue'] > 0 ? '#ef4444' : '#059669' ?>;"><i class="ri-alarm-warning-line"></i></div>
      <div><div class="v" style="color:<?= $aStats['overdue'] > 0 ? '#dc2626' : '#059669' ?>;"><?= (int) $aStats['overdue'] ?></div><div class="l">Overdue</div></div><i class="ri-arrow-right-s-line go"></i></a>
    <a class="sr-kpi" href="<?= base_url('admin/products/reports') ?>" title="Revenue report"><div class="ic" style="background:#d1fae5;color:#059669;"><i class="ri-money-dollar-circle-line"></i></div>
      <div><div class="v"><?= $money($aStats['purchase_rev'] + $aStats['rental_rev']) ?></div><div class="l">Resource Revenue</div></div><i class="ri-arrow-right-s-line go"></i></a>
  </div>

  <?php if ($overdueN > 0): ?>
  <div class="sr-od<?= $overdueN > 5 ? ' closed' : '' ?>" id="srOverdue">
    <div class="sr-od-hd" role="button" tabindex="0" aria-controls="srOdList"
         onclick="if(!event.target.closest('a'))this.parentNode.classList.toggle('closed')"
         onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.parentNode.classList.toggle('closed');}">
      <i class="ri-arrow-down-s-line chev"></i>
      <h4><i class="ri-alarm-warning-line"></i> Overdue rentals <span class="cnt"><?= $overdueN ?></span></h4>
      <span class="sp"></span>
      <a href="<?= base_url('admin/product-rentals/outstanding') ?>">Manage all returns <i class="ri-arrow-right-line"></i></a>
    </div>
    <div class="sr-od-list" id="srOdList">
      <?php foreach (array_slice($overdue, 0, 8) as $o): ?>
        <div class="sr-od-row">
          <span class="who" title="<?= esc($o['student_name'], 'attr') ?>"><?= esc($o['student_name']) ?></span>
          <span class="what" title="<?= esc($o['product_name'], 'attr') ?>"><?= esc($o['product_name']) ?> · due <?= date('d M', strtotime($o['expected_return_date'])) ?></span>
          <span class="late"><?= (int) $o['days_late'] ?>d late</span>
          <span class="acts">
            <a class="sr-mini" href="<?= base_url('admin/product-rentals/outstanding?focus=' . (int) $o['id']) ?>#a<?= (int) $o['id'] ?>" title="Record the return with an inspection result"><i class="ri-arrow-go-back-line"></i> Return</a>
            <button class="sr-mini" type="button" onclick="pExtend(<?= (int) $o['id'] ?>)"><i class="ri-time-line"></i> Extend</button>
          </span>
        </div>
      <?php endforeach; ?>
      <?php if ($overdueN > 8): ?>
        <div class="sr-od-row" style="grid-template-columns:1fr;"><a class="sr-mini" style="justify-self:start;" href="<?= base_url('admin/product-rentals/outstanding') ?>">+ <?= $overdueN - 8 ?> more overdue — view all</a></div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <?= $this->include('partials/saved_views') ?>

  <form class="sr-bar" method="GET" action="<?= base_url('admin/products') ?>">
    <div class="tabs" role="tablist">
      <a class="tab <?= $kind === '' ? 'on' : '' ?>" href="<?= $tabUrl('') ?>"><i class="ri-apps-2-line"></i> All</a>
      <a class="tab <?= $kind === 'purchase' ? 'on' : '' ?>" href="<?= $tabUrl('purchase') ?>"><i class="ri-shopping-bag-3-line"></i> Purchase</a>
      <a class="tab <?= $kind === 'rental' ? 'on' : '' ?>" href="<?= $tabUrl('rental') ?>"><i class="ri-t-shirt-line"></i> Rental</a>
    </div>
    <?php if ($kind): ?><input type="hidden" name="kind" value="<?= esc($kind, 'attr') ?>"><?php endif; ?>
    <div class="sr-search"><i class="ri-search-line"></i><input type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search name or SKU…" aria-label="Search school resources"></div>
    <select class="sr-sel" name="category" aria-label="Category" onchange="this.form.submit()">
      <option value="">All categories</option>
      <?php foreach ($allCats as $c): ?><option value="<?= esc($c, 'attr') ?>"<?= $cat === $c ? ' selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
    </select>
    <select class="sr-sel" name="status" aria-label="Status" onchange="this.form.submit()">
      <option value="">Any status</option>
      <option value="1"<?= $stat === '1' ? ' selected' : '' ?>>Active</option>
      <option value="0"<?= $stat === '0' ? ' selected' : '' ?>>Inactive</option>
    </select>
    <button class="btn soft" type="submit"><i class="ri-search-line"></i> Search</button>
    <?php if ($hasFilter): ?><a class="sr-clear" href="<?= base_url('admin/products' . ($kind ? '?kind=' . urlencode($kind) : '')) ?>"><i class="ri-close-circle-line"></i> Clear</a><?php endif; ?>
  </form>

  <?php if (empty($products)): ?>
    <div class="sr-empty">
      <?php if ($hasFilter || $kind): ?>
        <i class="ri-filter-off-line"></i>No school resources match these filters.
        <div style="margin-top:12px;"><a class="btn soft" href="<?= base_url('admin/products') ?>">Show all resources</a></div>
      <?php else: ?>
        <i class="ri-shopping-bag-3-line"></i>No school resources yet.
        <div style="margin-top:12px;"><button class="btn grad" type="button" onclick="openProduct()"><i class="ri-add-line"></i> Add your first school resource</button></div>
      <?php endif; ?>
    </div>
  <?php else: ?>
  <div class="sr-count"><?= count($products) ?> resource<?= count($products) === 1 ? '' : 's' ?><?= $kind ? ' · ' . esc(ucfirst($kind)) : '' ?><?= $cat !== '' ? ' · ' . esc($cat) : '' ?></div>
  <div class="grid">
    <?php foreach ($products as $p):
      $kn    = $p['kind'];
      $qty   = (int) $p['quantity'];
      $out   = (int) $p['out_qty'];
      $avail = max(0, $qty - $out);
      $isOff = !$p['status'];
      $rtp   = \App\Libraries\ResourceType::of($p);
      $media = \App\Libraries\ResourceType::isMedia($rtp);
    ?>
    <div class="pc<?= $isOff ? ' off' : '' ?>">
      <div class="pc-img<?= $kn === 'rental' ? ' k-rental-bg' : ($kn === 'both' ? ' k-both-bg' : '') ?>">
        <?php if (!empty($p['image']) && is_file(FCPATH . $p['image'])): ?><img src="<?= base_url($p['image']) ?>" alt="">
        <?php else: ?><i class="<?= $media ? \App\Libraries\ResourceType::ICONS[$rtp] : 'ri-' . ($kn === 'rental' ? 't-shirt-line' : 'shopping-bag-3-line') ?>"></i><?php endif; ?>
        <span class="pc-kind k-<?= esc($kn, 'attr') ?>"><?= $media ? esc(\App\Libraries\ResourceType::label($rtp)) : ($kn === 'both' ? 'Sell & rent' : esc($kn)) ?></span>
        <?php if ($isOff): ?><span class="pc-off">Inactive</span><?php endif; ?>
      </div>
      <div class="pc-bd">
        <div>
          <div class="pc-name"><?= esc($p['name']) ?></div>
          <div class="pc-cat"><?= esc($p['category'] ?: 'Uncategorised') ?><?= $p['sku'] ? ' · ' . esc($p['sku']) : '' ?></div>
        </div>
        <div class="pc-prices">
          <?php if ($media): ?><div class="pc-price"><div class="a"><?= (float) $p['price'] > 0 ? $money2($p['price']) : 'Free' ?></div><div class="u">per student</div></div>
          <?php elseif ($kn !== 'rental'): ?><div class="pc-price"><div class="a"><?= $money2($p['price']) ?></div><div class="u">to buy</div></div><?php endif; ?>
          <?php if ($kn !== 'purchase'): ?><div class="pc-price"><div class="a"><?= $money2($p['rental_fee']) ?></div><div class="u">per rental</div></div><?php endif; ?>
          <?php if ($kn !== 'purchase' && (float) $p['security_deposit'] > 0): ?><div class="pc-price"><div class="a" style="color:var(--text-primary);font-size:17px;"><?= $money2($p['security_deposit']) ?></div><div class="u">deposit</div></div><?php endif; ?>
        </div>
        <?php if ($kn !== 'purchase'): ?>
          <div class="pc-stock"><?= $avail ?> available · <?= $out ?> out of <?= $qty ?>
            <div class="pc-bar" title="<?= $out ?> of <?= $qty ?> on loan"><b style="width:<?= $qty > 0 ? min(100, round($out / $qty * 100)) : ($out > 0 ? 100 : 0) ?>%;<?= $out > $qty ? 'background:#ef4444;' : '' ?>"></b></div></div>
        <?php endif; ?>
        <div class="pc-tags">
          <?php if ($media): ?>
            <span class="chip"><i class="<?= \App\Libraries\ResourceType::ICONS[$rtp] ?>"></i> Digital · no stock</span>
          <?php elseif ($kn !== 'rental'): ?>
            <span class="chip<?= $qty <= 0 ? ' none' : ($qty <= 3 ? ' low' : '') ?>"><?= $qty <= 0 ? 'Out of stock' : $qty . ' in stock' ?></span>
          <?php elseif ($out > $qty): ?>
            <span class="chip none" title="More items are on loan than the stock count recorded for this resource. Edit the resource and correct the quantity."><i class="ri-error-warning-line"></i> Stock count too low</span>
          <?php elseif ($avail === 0 && $qty > 0): ?>
            <span class="chip none">All on loan</span>
          <?php endif; ?>
          <?php if (!empty($p['digital_file'])): ?>
            <?php if ($media): ?>
            <a class="chip dig" href="<?= base_url('admin/products/media/' . (int) $p['id']) ?>" target="_blank" rel="noopener" title="Play <?= esc($p['digital_name'] ?? 'file', 'attr') ?>"><i class="ri-play-circle-line"></i> Preview</a>
            <?php else: ?>
            <span class="chip dig" title="<?= esc($p['digital_name'] ?? 'file', 'attr') ?>"><i class="ri-disc-line"></i> Digital file</span>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="pc-ft">
        <button class="btn grad afull" type="button" onclick='openIssue(<?= json_encode(["id" => (int) $p["id"], "name" => $p["name"], "kind" => $kn, "price" => (float) $p["price"], "rental_fee" => (float) $p["rental_fee"], "security_deposit" => (float) $p["security_deposit"]], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'><i class="ri-<?= $kn === 'purchase' ? 'shopping-cart-2-line' : 'hand-coin-line' ?>"></i> <?= $kn === 'purchase' ? 'Sell' : 'Issue' ?></button>
        <button class="ib" type="button" title="Edit" aria-label="Edit <?= esc($p['name'], 'attr') ?>" onclick='openProduct(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'><i class="ri-edit-line"></i></button>
        <form method="POST" action="<?= base_url('admin/products/delete/' . (int) $p['id']) ?>"
              style="display:inline;" onsubmit="return confirm('Delete &quot;<?= esc(addslashes($p['name']), 'attr') ?>&quot;?\n\nThis cannot be undone. School resources that have already been sold or issued cannot be deleted — set them inactive instead.');">
          <?= csrf_field() ?>
          <button class="ib ib-del" type="submit" title="Delete" aria-label="Delete <?= esc($p['name'], 'attr') ?>"><i class="ri-delete-bin-6-line"></i></button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Add/Edit Product modal -->
<div class="ov" id="m-product">
  <div class="md">
    <button class="mx" onclick="this.closest('.ov').classList.remove('open')">&times;</button>
    <h3><i class="ri-shopping-bag-3-line"></i> <span id="prod-title">Add School Resource</span></h3>
    <form method="POST" id="prod-form" action="<?= base_url('admin/products/store') ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <?php
        // V2.5.002 — optional return trip for the Event → Costumes tab. Empty for
        // every normal visit, so Products behaves exactly as before. The server
        // re-validates this value against an allow-list before redirecting.
        $rt = (string) (service('request')->getGet('return') ?? '');
        $rt = preg_match('#^admin/school-events/view/[0-9]+\?tab=costumes$#', $rt) ? $rt : '';
      ?>
      <input type="hidden" name="return_to" value="<?= esc($rt, 'attr') ?>">
      <input type="hidden" name="image_existing" id="prod-image-existing">
      <input type="hidden" name="digital_existing" id="prod-digital-existing">
      <input type="hidden" name="digital_name_existing" id="prod-digital-name-existing">
      <label>Resource type</label>
      <select name="resource_type" id="prod-rtype" onchange="prodKind()">
        <option value="">Auto — from category</option>
        <?php foreach (\App\Libraries\ResourceType::TYPES as $t): ?><option value="<?= $t ?>"><?= \App\Libraries\ResourceType::label($t) ?></option><?php endforeach; ?>
      </select>
      <div class="g2">
        <div id="prod-kind-wrap"><label>Type *</label><select name="kind" id="prod-kind" onchange="prodKind()">
          <option value="purchase">Purchase</option><option value="rental">Rental</option><option value="both">Both (Sell &amp; Rent)</option></select></div>
        <div><label>Category</label><select name="category" id="prod-cat"></select></div>
      </div>
      <label>School Resource Name *</label><input type="text" name="name" id="prod-name" required>
      <div class="g2">
        <div><label>SKU</label><input type="text" name="sku" id="prod-sku" placeholder="e.g. COST-101"></div>
        <div id="prod-qty-wrap"><label>Quantity / Stock</label><input type="number" name="quantity" id="prod-qty" min="0" value="0"></div>
      </div>
      <div class="g2" id="prod-purchase-fields">
        <div><label>Price ($)</label><input type="number" name="price" id="prod-price" min="0" step="0.01" value="0"></div>
        <div></div>
      </div>
      <div class="g2" id="prod-rental-fields" style="display:none;">
        <div><label>Rental Fee ($)</label><input type="number" name="rental_fee" id="prod-rfee" min="0" step="0.01" value="0"></div>
        <div><label>Security Deposit ($)</label><input type="number" name="security_deposit" id="prod-dep" min="0" step="0.01" value="0"></div>
      </div>
      <label>Image</label><input type="file" name="image" accept="image/*">
      <label id="prod-dig-label">Digital File <span style="color:#9099b0;font-weight:600;font-size:12px;">(audio / video / pdf — optional)</span></label>
      <input type="file" name="digital_file" id="prod-dig" accept="audio/*,video/*,.pdf">
      <div id="prod-media-note" style="display:none;font-size:13.5px;color:#155e75;background:#ecfeff;border:1px solid #a5f3fc;border-radius:9px;padding:7px 10px;margin-top:6px;">Audio and video are digital: no stock, no rental and no return. Students get access to the file; an invoice is raised only when a price is set. Never upload recordings that show students without consent.</div>
      <div id="prod-digital-cur" style="font-size:13px;color:#0369a1;margin-top:5px;"></div>
      <label>Description</label><textarea name="description" id="prod-desc" rows="2"></textarea>
      <label>Status</label><select name="status" id="prod-status"><option value="1">Active</option><option value="0">Inactive</option></select>
      <button class="save" type="submit"><i class="ri-check-line"></i> Save School Resource</button>
    </form>
  </div>
</div>

<!-- Issue Product modal -->
<div class="ov" id="m-issue">
  <div class="md" style="max-width:460px;">
    <button class="mx" onclick="this.closest('.ov').classList.remove('open')">&times;</button>
    <h3><i class="ri-hand-coin-line"></i> <span id="issue-title">Issue School Resource</span></h3>
    <form id="issue-form" onsubmit="return submitIssue(event)">
      <?= csrf_field() ?>
      <input type="hidden" name="product_id" id="issue-pid">
      <div id="issue-prod" style="background:#f5f9fb;border-radius:11px;padding:10px 13px;font-weight:700;font-size:15px;margin-bottom:6px;"></div>
      <div id="issue-mode" style="display:none;margin:8px 0;">
        <label>Issue as</label>
        <div style="display:inline-flex;gap:4px;background:#f3f4f6;border-radius:10px;padding:3px;">
          <label style="padding:7px 16px;border-radius:8px;font-size:14.5px;font-weight:700;cursor:pointer;"><input type="radio" name="issue_as" value="purchase" checked onchange="issueRender()" style="display:none;"> Sell</label>
          <label style="padding:7px 16px;border-radius:8px;font-size:14.5px;font-weight:700;cursor:pointer;"><input type="radio" name="issue_as" value="rental" onchange="issueRender()" style="display:none;"> Rent</label>
        </div>
      </div>
      <label>Student *</label>
      <select name="student_id" required>
        <option value="">— Select student —</option>
        <?php foreach($students as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?><?= $s['student_code']?' ('.esc($s['student_code']).')':'' ?></option><?php endforeach; ?>
      </select>
      <div class="g2">
        <div><label>Quantity</label><input type="number" name="quantity" id="issue-qty" min="1" value="1"></div>
        <div><label>Issue Date</label><input type="date" name="issue_date" value="<?= date('Y-m-d') ?>"></div>
      </div>
      <div id="issue-rental" style="display:none;">
        <div class="g2">
          <div><label>Expected Return *</label><input type="date" name="expected_return_date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>"></div>
          <div><label>Rental Fee ($)</label><input type="number" name="rental_fee" id="issue-rfee" min="0" step="0.01"></div>
        </div>
        <label>Security Deposit ($)</label><input type="number" name="security_deposit" id="issue-dep" min="0" step="0.01">
      </div>
      <div id="issue-purchase" style="display:none;">
        <label>Price ($)</label><input type="number" name="price" id="issue-price" min="0" step="0.01">
      </div>
      <label>Notes</label><input type="text" name="notes" placeholder="Optional">
      <button class="save" type="submit"><i class="ri-check-line"></i> <span id="issue-btn">Confirm</span></button>
      <div id="issue-msg" style="display:none;margin-top:9px;font-size:14.5px;font-weight:600;"></div>
    </form>
  </div>
</div>
<div id="p-toast"></div>

<script>
const PB = '<?= base_url('admin/products') ?>';
const CATS = <?= json_encode(\App\Models\ProductModel::CATEGORIES) ?>;
function pToast(m, ok=true){ const t=document.getElementById('p-toast'); t.textContent=m; t.style.background=ok?'#065f46':'#991b1b'; t.style.opacity='1'; t.style.transform='translateX(-50%) translateY(0)'; clearTimeout(window._pt); window._pt=setTimeout(()=>{t.style.opacity='0';t.style.transform='translateX(-50%) translateY(20px)';},2600); }
function closeOv(el){ el.closest('.ov').classList.remove('open'); }

// ── Product add/edit ──
function fillCats(kind, sel){ const list = kind==='both' ? [...new Set([...(CATS.purchase||[]),...(CATS.rental||[])])] : (CATS[kind]||[]); const c=document.getElementById('prod-cat'); c.innerHTML='<option value="">—</option>'+list.map(x=>`<option ${x===sel?'selected':''}>${x}</option>`).join(''); }
const RT_EXT = <?= json_encode(\App\Libraries\ResourceType::MEDIA_EXT) ?>;
function prodRtype(){
  const rt=document.getElementById('prod-rtype').value;
  if (rt) return rt;
  const c=(document.getElementById('prod-cat').value||'').toLowerCase();
  return c==='audio files' ? 'audio' : (c==='video courses' ? 'video' : '');
}
function prodKind(){
  const rt=prodRtype(), media = rt==='audio'||rt==='video';
  if (media) document.getElementById('prod-kind').value='purchase';
  const k=document.getElementById('prod-kind').value;
  document.getElementById('prod-kind-wrap').style.opacity = media ? .5 : 1;
  document.getElementById('prod-kind').disabled = false;
  document.getElementById('prod-kind').style.pointerEvents = media ? 'none' : '';
  document.getElementById('prod-qty-wrap').style.display = media ? 'none' : '';
  document.getElementById('prod-purchase-fields').style.display = (k==='purchase'||k==='both')?'grid':'none';
  document.getElementById('prod-rental-fields').style.display = (!media && (k==='rental'||k==='both'))?'grid':'none';
  document.getElementById('prod-media-note').style.display = media ? 'block' : 'none';
  const dig=document.getElementById('prod-dig');
  dig.accept = media ? RT_EXT[rt].map(e=>'.'+e).join(',') : 'audio/*,video/*,.pdf';
  document.getElementById('prod-dig-label').firstChild.nodeValue = media ? (rt==='audio'?'Audio file * ':'Video file * ') : 'Digital File ';
  fillCats(k, document.getElementById('prod-cat').value);
}
function openProduct(p){
  const f=document.getElementById('prod-form');
  if(p){ document.getElementById('prod-title').textContent='Edit School Resource'; f.action=PB+'/update/'+p.id;
    document.getElementById('prod-kind').value=p.kind; document.getElementById('prod-name').value=p.name||'';
    document.getElementById('prod-rtype').value = ['costume','material','audio','video'].indexOf(p.type)>=0 ? p.type : '';
    document.getElementById('prod-sku').value=p.sku||''; document.getElementById('prod-qty').value=p.quantity||0;
    document.getElementById('prod-price').value=p.price||0; document.getElementById('prod-rfee').value=p.rental_fee||0;
    document.getElementById('prod-dep').value=p.security_deposit||0; document.getElementById('prod-desc').value=p.description||'';
    document.getElementById('prod-status').value=p.status; document.getElementById('prod-image-existing').value=p.image||'';
    document.getElementById('prod-digital-existing').value=p.digital_file||''; document.getElementById('prod-digital-name-existing').value=p.digital_name||'';
    document.getElementById('prod-digital-cur').innerHTML = p.digital_file ? '<i class="ri-attachment-2"></i> Current: '+(p.digital_name||'file')+' — upload again to replace' : '';
    fillCats(p.kind, p.category||''); prodKind();
  } else { document.getElementById('prod-title').textContent='Add School Resource'; f.action=PB+'/store'; f.reset();
    document.getElementById('prod-image-existing').value=''; document.getElementById('prod-digital-existing').value=''; document.getElementById('prod-digital-name-existing').value=''; document.getElementById('prod-digital-cur').innerHTML=''; prodKind(); }
  document.getElementById('m-product').classList.add('open');
}

// V2.5.002 — arriving from Event → Costumes with ?new=1 opens the SAME modal the
// "Add Product" button opens; nothing about product creation itself changes.
(function () {
  var q = new URLSearchParams(location.search);
  if (q.get('new') !== '1') return;
  openProduct();
  var rt = q.get('rtype');
  if (['costume','material','audio','video'].indexOf(rt) >= 0) { document.getElementById('prod-rtype').value = rt; }
  if (rt === 'video') { document.getElementById('prod-kind').value = 'purchase'; }
  var want = q.get('category');
  if (want) {
    var cat = document.getElementById('prod-cat');
    // fillCats() has already populated the list for the default kind.
    for (var i = 0; i < cat.options.length; i++) {
      if (cat.options[i].value.toLowerCase() === want.toLowerCase()) { cat.selectedIndex = i; break; }
    }
  }
  prodKind();   // apply the audio/video form mode for ?rtype=audio|video
})();

// ── Issue ──
let issueProd = null;
function openIssue(p){
  issueProd = p;
  document.getElementById('issue-form').reset();
  document.getElementById('issue-pid').value = p.id;
  document.getElementById('issue-msg').style.display='none';
  // "both" products get a Sell/Rent toggle (default Sell); fixed-kind hide it.
  document.getElementById('issue-mode').style.display = p.kind==='both' ? 'block' : 'none';
  if(p.kind==='both'){ document.querySelector('#issue-mode input[value=purchase]').checked = true; }
  issueRender();
  document.getElementById('m-issue').classList.add('open');
}
function issueMode(){ return issueProd && issueProd.kind==='both' ? (document.querySelector('#issue-mode input[name=issue_as]:checked')?.value || 'purchase') : (issueProd?issueProd.kind:'purchase'); }
function issueRender(){
  const p = issueProd; if(!p) return; const eff = issueMode();
  document.getElementById('issue-prod').textContent = (eff==='rental'?'Rent: ':'Sell: ') + p.name;
  document.getElementById('issue-title').textContent = eff==='rental'?'Issue Rental':'Sell School Resource';
  document.getElementById('issue-btn').textContent  = eff==='rental'?'Issue Rental':'Record Sale';
  document.getElementById('issue-rental').style.display   = eff==='rental'?'block':'none';
  document.getElementById('issue-purchase').style.display = eff==='purchase'?'block':'none';
  document.getElementById('issue-rfee').value = p.rental_fee||0;
  document.getElementById('issue-dep').value  = p.security_deposit||0;
  document.getElementById('issue-price').value = p.price||0;
}
async function submitIssue(e){ e.preventDefault(); const f=e.target;
  const r=await fetch(PB+'/issue',{method:'POST',body:new FormData(f),headers:{'X-Requested-With':'XMLHttpRequest'}});
  const d=await r.json();
  if(d.ok){ pToast(d.msg); setTimeout(()=>location.reload(),900); }
  else { const m=document.getElementById('issue-msg'); m.style.display='block'; m.style.color='#b91c1c'; m.textContent=d.msg; }
  return false;
}

// ── Lifecycle actions ──
async function pAction(url, body){ const r=await fetch(url,{method:'POST',body:body||new FormData(),headers:{'X-Requested-With':'XMLHttpRequest'}}); return r.json(); }
async function pReturn(id){ if(!confirm('Mark this rental as returned?'))return; const d=await pAction(PB+'/return/'+id); pToast(d.msg,d.ok); if(d.ok)setTimeout(()=>location.reload(),800); }
async function pExtend(id){ const dt=prompt('New expected return date (YYYY-MM-DD):', new Date(Date.now()+7*864e5).toISOString().slice(0,10)); if(!dt)return; const fd=new FormData(); fd.append('expected_return_date',dt); const d=await pAction(PB+'/extend/'+id,fd); pToast(d.msg,d.ok); if(d.ok)setTimeout(()=>location.reload(),800); }
document.querySelectorAll('.ov').forEach(o=>o.addEventListener('click',e=>{ if(e.target===o)o.classList.remove('open'); }));
document.addEventListener('keydown',e=>{ if(e.key==='Escape')document.querySelectorAll('.ov.open').forEach(o=>o.classList.remove('open')); });
prodKind();
</script>
<?= $this->endSection() ?>
