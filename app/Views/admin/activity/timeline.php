<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.pg{background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;}
.pg-title{font-size:24px;font-weight:900;color:var(--text-primary);margin:0 0 3px;}
.pg-sub{font-size:15px;color:var(--text-secondary);margin:0;}

/* Stats strip */
.stat-strip{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:22px;}
@media(max-width:700px){.stat-strip{grid-template-columns:repeat(2,1fr);}}
.stat-card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:14px 16px;position:relative;overflow:hidden;}
.stat-val{font-size:28px;font-weight:900;color:var(--text-primary);line-height:1;}
.stat-lbl{font-size:12.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.7px;margin-top:3px;}
.stat-ico{position:absolute;right:12px;top:12px;width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;}
.stat-deco{position:absolute;right:-8px;bottom:-8px;width:50px;height:50px;border-radius:50%;opacity:.07;}

/* Filters */
.filters{background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:14px 16px;margin-bottom:18px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.filters select,.filters input[type=text],.filters input[type=date]{padding:8px 12px;border:1.5px solid var(--border-default);border-radius:10px;font-size:14px;font-family:inherit;background:var(--bg-primary);color:var(--text-primary);}
.filters select:focus,.filters input:focus{border-color:var(--accent);outline:none;}
.btn-filter{padding:8px 18px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;}
.btn-reset{padding:8px 12px;background:var(--bg-subtle);color:var(--text-secondary);border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px;}

/* Timeline table */
.tl-wrap{background:var(--card-surface);border:1px solid var(--border-default);border-radius:18px;overflow:hidden;}
.tl-hd{display:grid;grid-template-columns:100px 42px 1fr 140px 90px 100px;gap:8px;padding:9px 18px;background:var(--bg-subtle);border-bottom:1px solid var(--border-subtle);font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.7px;}
@media(max-width:900px){.tl-hd,.tl-row{grid-template-columns:80px 36px 1fr 80px!important;}}
@media(max-width:600px){.tl-hd,.tl-row{grid-template-columns:1fr!important;}}
.tl-row{display:grid;grid-template-columns:100px 42px 1fr 140px 90px 100px;gap:8px;align-items:center;padding:10px 18px;border-bottom:1px solid var(--border-subtle);transition:background .1s;}
.tl-row:last-child{border-bottom:none;}
.tl-row:hover{background:var(--hover-surface);}
.tl-time{font-size:12.5px;color:var(--text-secondary);font-variant-numeric:tabular-nums;}
.tl-ico{width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;}
.tl-action{font-size:14px;font-weight:700;color:var(--text-primary);}
.tl-desc{font-size:13px;color:var(--text-secondary);margin-top:1px;}
.tl-tenant{font-size:13px;font-weight:600;color:var(--text-primary);}
.tl-tenant-type{font-size:12px;color:var(--text-secondary);}
.tl-actor{font-size:13px;color:var(--text-secondary);}
.tl-ip{font-size:12px;color:var(--text-tertiary,#94a3b8);font-variant-numeric:tabular-nums;}
.badge{border-radius:5px;padding:2px 7px;font-size:12px;font-weight:800;display:inline-block;}
.b-school{background:#e0f2fe;color:#075985;}
.b-affiliate{background:#f1f5f9;color:#1e293b;}
.b-platform{background:#d1fae5;color:#065f46;}

/* Pagination */
.pager{display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-top:1px solid var(--border-subtle);font-size:14px;color:var(--text-secondary);}
.pager-links{display:flex;gap:4px;}
@media(max-width:640px){.pager{flex-direction:column;gap:10px;align-items:center;}.pager-links a,.pager-links span{width:36px;height:38px;}}
.pager-links a,.pager-links span{width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;text-decoration:none;color:var(--text-secondary);border:1px solid var(--border-default);}
.pager-links .on{background:var(--accent);color:#fff;border-color:var(--accent);}
.pager-links a:hover{background:var(--hover-surface);}
</style>

<div class="pg">
  <div class="pg-hd">
    <div>
      <h2 class="pg-title"><i class="ri-pulse-line" style="color:var(--accent);"></i> Global Activity Timeline<?= help_button('admin.activity.timeline') ?></h2>
      <p class="pg-sub">Every action across all tenants on the platform — audited in real time.</p>
    </div>
    <a href="<?= base_url('admin/audit-logs') ?>" style="font-size:14px;font-weight:700;color:var(--accent);text-decoration:none;"><i class="ri-file-list-3-line"></i> Tenant Audit Logs</a>
  </div>

  <!-- Stats strip -->
  <div class="stat-strip">
    <div class="stat-card">
      <div class="stat-ico" style="background:#e0f2fe;color:#0369a1;"><i class="ri-pulse-line"></i></div>
      <div class="stat-val"><?= number_format($stats['today']) ?></div>
      <div class="stat-lbl">Events Today</div>
      <div class="stat-deco" style="background:#0284c7;"></div>
    </div>
    <div class="stat-card">
      <div class="stat-ico" style="background:#d1fae5;color:#059669;"><i class="ri-login-circle-line"></i></div>
      <div class="stat-val" style="color:#059669;"><?= number_format($stats['logins']) ?></div>
      <div class="stat-lbl">Logins Today</div>
      <div class="stat-deco" style="background:#059669;"></div>
    </div>
    <div class="stat-card">
      <div class="stat-ico" style="background:#fee2e2;color:#ef4444;"><i class="ri-error-warning-line"></i></div>
      <div class="stat-val" style="color:#ef4444;"><?= number_format($stats['fails']) ?></div>
      <div class="stat-lbl">Failed Logins Today</div>
      <div class="stat-deco" style="background:#ef4444;"></div>
    </div>
    <div class="stat-card">
      <div class="stat-ico" style="background:#e0f2fe;color:#0284c7;"><i class="ri-history-line"></i></div>
      <div class="stat-val"><?= number_format($stats['total']) ?></div>
      <div class="stat-lbl">Total Events</div>
      <div class="stat-deco" style="background:#0284c7;"></div>
    </div>
  </div>

  <!-- Filters -->
  <form method="GET" class="filters">
    <input type="text" name="q" value="<?= esc($filters['search']) ?>" placeholder="Search actor, description, org…" style="flex:1;min-width:160px;">
    <select name="action">
      <option value="">All Actions</option>
      <?php foreach ($actionList as $a): ?>
        <option value="<?= esc($a['action']) ?>" <?= $filters['action'] === $a['action'] ? 'selected' : '' ?>>
          <?= esc(ucwords(str_replace('_',' ', $a['action']))) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="tenant_id">
      <option value="">All Organizations</option>
      <?php foreach ($tenants as $t): ?>
        <option value="<?= (int) $t['id'] ?>" <?= (int) ($filters['tenant_id'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?>>
          <?= esc($t['name']) ?> (<?= $t['type'] ?>)
        </option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="date_from" value="<?= esc($filters['date_from']) ?>">
    <input type="date" name="date_to"   value="<?= esc($filters['date_to']) ?>">
    <button type="submit" class="btn-filter"><i class="ri-filter-3-line"></i> Filter</button>
    <a href="<?= base_url('admin/activity') ?>" class="btn-reset"><i class="ri-refresh-line"></i> Reset</a>
  </form>

  <!-- Results count -->
  <div style="font-size:14px;color:var(--text-secondary);margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;">
    <span><?= number_format($total) ?> events<?= $total > $perPage ? ' · Page '.$page.' of '.$pages : '' ?></span>
  </div>

  <!-- Timeline -->
  <div class="tl-wrap">
    <?php if (empty($logs)): ?>
      <div style="text-align:center;padding:60px;color:var(--text-secondary);">
        <i class="ri-inbox-line" style="font-size:42px;display:block;margin-bottom:12px;opacity:.4;"></i>
        No events match your filters.
      </div>
    <?php else: ?>
      <div class="tl-hd">
        <div>Time</div><div></div><div>Event</div><div>Organization</div><div>Actor</div><div>IP</div>
      </div>
      <?php
      $actionMeta = [
        'login'               => ['#059669', 'ri-login-circle-line'],
        'login_failed'        => ['#ef4444', 'ri-error-warning-line'],
        'logout'              => ['#94a3b8', 'ri-logout-circle-line'],
        'student_created'     => ['#0284c7', 'ri-user-add-line'],
        'student_updated'     => ['#0284c7', 'ri-user-settings-line'],
        'payment_recorded'    => ['#059669', 'ri-money-dollar-circle-line'],
        'payment_refunded'    => ['#d97706', 'ri-refund-2-line'],
        'subscription_changed'=> ['#0ea5e9', 'ri-refresh-line'],
        'feature_flag_changed'=> ['#475569', 'ri-toggle-line'],
        'announcement_posted' => ['#d97706', 'ri-megaphone-line'],
        'plan_limit_blocked'  => ['#ef4444', 'ri-lock-2-line'],
        'tenant_archived'     => ['#ef4444', 'ri-archive-line'],
        'tenant_inactive'     => ['#94a3b8', 'ri-archive-line'],
        'attendance_changed'  => ['#0284c7', 'ri-calendar-check-line'],
      ];
      foreach ($logs as $log):
        $ts  = strtotime($log['created_at']);
        $dt  = date('M j, g:ia', $ts);
        $ago = (time() - $ts < 86400) ? (time()-$ts < 3600 ? round((time()-$ts)/60).'m ago' : round((time()-$ts)/3600).'h ago') : date('M j', $ts);
        [$clr, $ico] = $actionMeta[$log['action']] ?? ['#94a3b8', 'ri-radio-button-line'];
      ?>
      <div class="tl-row">
        <div class="tl-time" title="<?= esc($dt) ?>"><?= $ago ?></div>
        <div><div class="tl-ico" style="background:<?= $clr ?>18;color:<?= $clr ?>;"><i class="<?= $ico ?>"></i></div></div>
        <div>
          <div class="tl-action"><?= esc(ucwords(str_replace('_',' ',$log['action']))) ?></div>
          <?php if (!empty($log['description'])): ?>
            <div class="tl-desc"><?= esc(mb_substr($log['description'],0,90)) ?></div>
          <?php endif; ?>
        </div>
        <div>
          <?php if (!empty($log['tenant_name'])): ?>
            <div class="tl-tenant"><?= esc($log['tenant_name']) ?></div>
            <div class="tl-tenant-type">
              <span class="ds-badge b-<?= esc($log['tenant_type'] ?? 'platform') ?>"><?= ucfirst($log['tenant_type'] ?? 'Platform') ?></span>
            </div>
          <?php else: ?>
            <span class="ds-badge b-platform">Platform</span>
          <?php endif; ?>
        </div>
        <div class="tl-actor"><?= esc($log['actor_name'] ?? '—') ?></div>
        <div class="tl-ip"><?= esc($log['ip_address'] ?? '') ?></div>
      </div>
      <?php endforeach; ?>

      <!-- Pagination -->
      <?php if ($pages > 1):
        $base = base_url('admin/activity') . '?' . http_build_query(array_filter([
          'q'          => $filters['search'],
          'action'     => $filters['action'],
          'tenant_id'  => $filters['tenant_id'],
          'date_from'  => $filters['date_from'],
          'date_to'    => $filters['date_to'],
        ]));
        $base .= $filters['search'] || $filters['action'] || $filters['tenant_id'] || $filters['date_from'] ? '&page=' : '?page=';
      ?>
      <div class="pager">
        <span><?= number_format($total) ?> events · Page <?= $page ?> of <?= $pages ?></span>
        <div class="pager-links">
          <?php if ($page > 1): ?>
            <a href="<?= $base . ($page-1) ?>"><i class="ri-arrow-left-s-line"></i></a>
          <?php endif; ?>
          <?php
          $start = max(1, $page-2); $end = min($pages, $page+2);
          for ($i = $start; $i <= $end; $i++):
          ?>
            <?php if ($i === $page): ?>
              <span class="on"><?= $i ?></span>
            <?php else: ?>
              <a href="<?= $base . $i ?>"><?= $i ?></a>
            <?php endif; ?>
          <?php endfor; ?>
          <?php if ($page < $pages): ?>
            <a href="<?= $base . ($page+1) ?>"><i class="ri-arrow-right-s-line"></i></a>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
