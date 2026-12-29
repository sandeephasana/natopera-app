<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.krow{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:22px;}
@media(max-width:900px){.krow{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border-radius:16px;border:1px solid #e5e7eb;padding:16px 18px;position:relative;overflow:hidden;}
.kpi-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:19px;margin-bottom:10px;}
.kpi-val{font-size:26px;font-weight:900;color:#111111;line-height:1;}
.kpi-lbl{font-size:12.5px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-top:4px;}
.kpi-deco{position:absolute;right:-8px;bottom:-8px;width:54px;height:54px;border-radius:50%;opacity:.07;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;overflow:hidden;margin-bottom:16px;}
.card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;justify-content:space-between;gap:10px;}
.card-hd-title{font-size:15px;font-weight:800;color:#111111;margin:0;display:flex;align-items:center;gap:7px;}
.pbar-wrap{height:6px;background:#eef0f6;border-radius:10px;overflow:hidden;margin-top:4px;}
.pbar{height:100%;border-radius:10px;transition:width .3s;}
.badge{border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;display:inline-block;}
.b-active{background:#d1fae5;color:#065f46;}
.b-suspended{background:#fee2e2;color:#b91c1c;}
.b-inactive{background:#f3f4f6;color:#000;}
.b-school{background:#e0f2fe;color:#075985;}
.b-affiliate{background:#f1f5f9;color:#1e293b;}
.tenant-card{background:#fff;border-radius:18px;border:1px solid #e5e7eb;padding:18px 20px;margin-bottom:12px;transition:box-shadow .15s;}
.tenant-card:hover{box-shadow:0 4px 20px rgba(17, 24, 39,.1);}
.tenant-av{width:42px;height:42px;border-radius:12px;flex-shrink:0;overflow:hidden;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:18px;}
.res-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-top:14px;}
@media(max-width:900px){.res-grid{grid-template-columns:repeat(2,1fr);}}
.res-item{background:#f7f8fa;border-radius:12px;padding:10px 12px;}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:#111111;margin:0 0 3px;">Tenant Analytics</h2>
      <p style="font-size:15px;color:#000;margin:0;">Resource usage across all schools &amp; affiliates</p>
    </div>
  </div>

  <div class="krow">
    <div class="ds-kpi"><div class="kpi-icon" style="background:#e0f2fe;color:#0369a1;"><i class="ri-building-4-line"></i></div><div class="kpi-val"><?= $total ?></div><div class="kpi-lbl">Total Orgs</div><div class="kpi-deco" style="background:#0284c7;"></div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="ri-alert-line"></i></div><div class="kpi-val" style="color:#ef4444;"><?= $atCapacity ?></div><div class="kpi-lbl">At Capacity ≥ 90%</div><div class="kpi-deco" style="background:#ef4444;"></div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#fef3c7;color:#d97706;"><i class="ri-error-warning-line"></i></div><div class="kpi-val" style="color:#d97706;"><?= $nearCapacity ?></div><div class="kpi-lbl">Near Capacity 70–90%</div><div class="kpi-deco" style="background:#d97706;"></div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-checkbox-circle-line"></i></div><div class="kpi-val" style="color:#059669;"><?= $healthy ?></div><div class="kpi-lbl">Healthy &lt; 70%</div><div class="kpi-deco" style="background:#059669;"></div></div>
  </div>

  <!-- Filters -->
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;">
    <input type="text" name="q" value="<?= esc($filters['search']) ?>" placeholder="Search org name…"
           style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;flex:1;min-width:160px;">
    <select name="type" style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
      <option value="">All Types</option>
      <option value="school" <?= $filters['type']==='school'?'selected':'' ?>>Schools</option>
      <option value="affiliate" <?= $filters['type']==='affiliate'?'selected':'' ?>>Affiliates</option>
    </select>
    <select name="status" style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
      <option value="">All Statuses</option>
      <?php foreach(['active','inactive','suspended'] as $st): ?>
        <option value="<?= $st ?>" <?= $filters['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="plan_id" style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
      <option value="">All Plans</option>
      <?php foreach($plans as $p): ?>
        <option value="<?= $p['id'] ?>" <?= $filters['planId']==$p['id']?'selected':'' ?>><?= esc($p['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="sort" style="padding:9px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:15px;font-family:inherit;">
      <option value="pct_desc" <?= $filters['sort']==='pct_desc'?'selected':'' ?>>Highest Usage First</option>
      <option value="pct_asc"  <?= $filters['sort']==='pct_asc'?'selected':'' ?>>Lowest Usage First</option>
      <option value="name_asc" <?= $filters['sort']==='name_asc'?'selected':'' ?>>Name A–Z</option>
    </select>
    <button type="submit" style="padding:9px 18px;background:#0284c7;color:#fff;border:none;border-radius:12px;font-size:15px;font-weight:700;cursor:pointer;">Filter</button>
    <a href="<?= base_url('admin/tenant-analytics') ?>" style="padding:9px 14px;background:#f3f4f6;color:#000;border-radius:12px;font-size:15px;font-weight:600;text-decoration:none;">Clear</a>
  </form>

  <?php if (empty($rows)): ?>
    <div style="background:#fff;border-radius:20px;border:1px solid #e5e7eb;padding:60px;text-align:center;color:#000;font-size:16px;">
      <i class="ri-inbox-line" style="font-size:42px;display:block;margin-bottom:10px;opacity:.4;"></i>No tenants match your filters.
    </div>
  <?php else: ?>
    <?php foreach($rows as $r):
      $isSchool = $r['type'] === 'school';
      $initials = strtoupper(substr($r['name'],0,1));
      $avBg = $isSchool ? 'background:linear-gradient(135deg,#e0f2fe,#7dd3fc);color:#075985;' : 'background:linear-gradient(135deg,#f1f5f9,#cbd5e1);color:#1e293b;';
      $maxPct = $r['maxPct'];
      $borderColor = $maxPct>=90?'border-left:4px solid #ef4444;':($maxPct>=70?'border-left:4px solid #d97706;':'border-left:4px solid #10b981;');
      $resources = [
        ['label'=>'Students','key'=>'stu','icon'=>'ri-user-heart-line','color'=>'#0284c7'],
        ['label'=>'Teachers','key'=>'tch','icon'=>'ri-user-star-line','color'=>'#0ea5e9'],
        ['label'=>'Locations','key'=>'loc','icon'=>'ri-map-pin-line','color'=>'#059669'],
        ['label'=>'Classes','key'=>'cls','icon'=>'ri-presentation-line','color'=>'#475569'],
        ['label'=>'Storage','key'=>'sto','icon'=>'ri-hard-drive-line','color'=>'#d97706'],
      ];
    ?>
    <div class="tenant-card" style="<?= $borderColor ?>">
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
        <div class="tenant-av" style="<?= $avBg ?>">
          <?php if(!empty($r['logo']) && file_exists(FCPATH.$r['logo'])): ?>
            <img src="<?= base_url($r['logo']) ?>" width="42" height="42" style="object-fit:cover;" alt="">
          <?php else: ?><?= $initials ?><?php endif; ?>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span style="font-size:17px;font-weight:800;color:#111111;"><?= esc($r['name']) ?></span>
            <span class="ds-badge b-<?= $r['type'] ?>"><?= ucfirst($r['type']) ?></span>
            <span class="ds-badge b-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span>
            <?php if(!empty($r['plan_name'])): ?>
              <span style="background:<?= (float)($r['price_monthly']??0)==0?'#fef3c7;color:#b45309':'#e0f2fe;color:#075985' ?>;border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;"><?= esc($r['plan_name']) ?></span>
            <?php endif; ?>
          </div>
          <div style="font-size:14px;color:#000;margin-top:2px;"><?= esc($r['email']) ?></div>
        </div>
        <div style="text-align:right;">
          <div style="font-size:22px;font-weight:900;color:<?= $maxPct>=90?'#ef4444':($maxPct>=70?'#d97706':'#059669') ?>;"><?= $maxPct ?>%</div>
          <div style="font-size:12px;color:#94a3b8;font-weight:600;">peak usage</div>
        </div>
      </div>
      <div class="res-grid">
        <?php foreach($resources as $res):
          $u = $r[$res['key']];
          if ($res['key'] === 'sto') {
            $cur  = round($u['current_mb'] ?? $u['current'] ?? 0);
            $max  = $u['max_mb'] ?? $u['max'] ?? null;
            $unl  = $u['unlimited'];
            $pct  = (!$unl && $max>0) ? min(100, round($cur/$max*100)) : 0;
            $clbl = "{$cur} MB";
            $mlbl = $unl ? '∞' : "{$max} MB";
          } else {
            $cur  = (int)($u['current'] ?? 0);
            $max  = $u['max'] ?? null;
            $unl  = $u['unlimited'];
            $pct  = $u['pct'] ?? 0;
            $clbl = (string)$cur;
            $mlbl = $unl ? '∞' : (string)$max;
          }
          $col = $pct>=90?'#ef4444':($pct>=70?'#d97706':$res['color']);
        ?>
        <div class="res-item">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:3px;">
            <span style="font-size:13px;font-weight:700;color:#000;"><i class="<?= $res['icon'] ?>" style="color:<?= $res['color'] ?>;margin-right:3px;"></i><?= $res['label'] ?></span>
            <span style="font-size:13px;font-weight:800;color:<?= $col ?>;"><?= $clbl ?></span>
          </div>
          <?php if(!$unl && $max): ?>
            <div class="pbar-wrap"><div class="pbar" style="width:<?= $pct ?>%;background:<?= $col ?>;"></div></div>
            <div style="font-size:11px;color:#94a3b8;margin-top:2px;text-align:right;">/ <?= $mlbl ?></div>
          <?php else: ?>
            <div style="font-size:11px;color:#94a3b8;margin-top:3px;"><i class="ri-infinity-line"></i> Unlimited</div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
