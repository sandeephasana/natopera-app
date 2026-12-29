<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
:root {
  --ar-bg: var(--bg-primary, #f5f6f8);
  --ar-card: var(--bg-card, #fff);
  --ar-text: var(--text-primary, #111111);
  --ar-text-sec: var(--text-secondary, #000);
  --ar-border: var(--border-color, #e5e7eb);
  --ar-accent: var(--accent, #0ea5e9);
}
.ar-wrap { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background: var(--ar-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--ar-text); }
.ar-wrap * { box-sizing: border-box; }

/* Hero */
.ar-hero { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff; border-radius: 24px; padding: 32px; margin-bottom: 24px; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; box-shadow: 0 20px 40px rgba(0,0,0,0.15); }
.ar-hero::before { content: ''; position: absolute; inset: 0; background: radial-gradient(circle at top left, rgba(56,189,248,0.2) 0%, transparent 60%); opacity: 0.8; z-index: 0; }
.ar-hero-inner { position: relative; z-index: 1; max-width: 600px; }
.ar-hero h1 { display: flex; align-items: center; font-size: 30px; font-weight: 900; margin: 0 0 8px; letter-spacing: -0.5px; background: linear-gradient(to right, #fff, #cbd5e1); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
.ar-hero h1 .help-page-btn { -webkit-text-fill-color: initial; color: #cbd5e1; background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2); margin-left: 10px; }
.ar-hero p { font-size: 16px; color: #cbd5e1; font-weight: 500; margin: 0; line-height: 1.5; }
.ar-hero-btn { display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; padding: 10px 18px; border-radius: 12px; font-size: 15.5px; font-weight: 800; cursor: pointer; text-decoration: none; transition: 0.2s; position: relative; z-index: 1; backdrop-filter: blur(8px); }
.ar-hero-btn:hover { background: rgba(255,255,255,0.2); transform: translateY(-1px); }

/* Flash */
.ar-flash { border-radius: 14px; padding: 14px 20px; margin-bottom: 20px; font-size: 15.5px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
.ar-flash.ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; }
.ar-flash.err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; }

/* Tabs */
.ar-tabs { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 24px; }
.ar-tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; border-radius: 14px; font-size: 15.5px; font-weight: 700; text-decoration: none; color: var(--ar-text-sec); background: var(--ar-card); border: 1.5px solid var(--ar-border); box-shadow: 0 2px 10px rgba(0,0,0,0.02); transition: 0.2s; }
.ar-tab:hover { border-color: var(--ar-accent); color: var(--ar-text); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(17,17,17,0.08); }
.ar-tab.on { background: var(--ar-accent); border-color: var(--ar-accent); color: #fff; box-shadow: 0 4px 16px rgba(17,17,17,0.25); }
.ar-tab-n { font-size: 13.5px; font-weight: 800; padding: 2px 8px; border-radius: 10px; background: var(--bg-card-2, #f1f5f9); color: var(--ar-text-sec); }
.ar-tab.on .ar-tab-n { background: rgba(255,255,255,0.25); color: #fff; }

/* Search Bar */
.ar-bar { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 24px; background: var(--ar-card); padding: 16px; border-radius: 18px; border: 1px solid var(--ar-border); box-shadow: 0 4px 14px rgba(0,0,0,0.02); }
.ar-bar input { flex: 1; min-width: 200px; padding: 11px 16px; border: 1.5px solid var(--ar-border); border-radius: 12px; font-size: 15.5px; font-family: inherit; background: var(--bg-card-2, #f8f9fb); color: var(--ar-text); transition: 0.2s; outline: none; }
.ar-bar input:focus { border-color: var(--ar-accent); background: var(--ar-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,0.1); }
.ar-bar button { background: var(--ar-text); color: #fff; border: none; padding: 11px 20px; border-radius: 12px; font-size: 15.5px; font-weight: 800; cursor: pointer; transition: 0.2s; font-family: inherit; display: inline-flex; align-items: center; gap: 6px; }
.ar-bar button:hover { background: #000; transform: translateY(-1px); }
.ar-bar a.clear { background: var(--bg-card-2, #f1f5f9); color: var(--ar-text-sec); text-decoration: none; padding: 11px 20px; border-radius: 12px; font-size: 15.5px; font-weight: 700; transition: 0.2s; display: inline-flex; align-items: center; border: 1.5px solid transparent; }
.ar-bar a.clear:hover { background: var(--ar-border); color: var(--ar-text); }

/* Card */
.ar-card { background: var(--ar-card); border: 1px solid var(--ar-border); border-radius: 20px; overflow: hidden; margin-bottom: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); }
.ar-card-hd { display: flex; align-items: center; gap: 10px; padding: 18px 22px; border-bottom: 1px solid var(--ar-border); font-size: 17px; font-weight: 900; color: var(--ar-text); }
.ar-card-hd i { font-size: 22px; color: var(--ar-accent); }
.ar-card-hd .count { margin-left: auto; font-size: 14px; font-weight: 700; color: var(--ar-text-sec); padding: 4px 12px; background: var(--bg-card-2, #f1f5f9); border-radius: 20px; }

/* Table */
.ar-scroll { overflow-x: auto; }
.ar-tbl { width: 100%; border-collapse: collapse; font-size: 15.5px; min-width: 600px; }
.ar-tbl th { text-align: left; padding: 14px 22px; font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: var(--ar-text-sec); background: var(--bg-card-2, #f8f9fb); border-bottom: 1px solid var(--ar-border); white-space: nowrap; }
.ar-tbl td { padding: 14px 22px; border-bottom: 1px solid var(--ar-border); color: var(--ar-text); vertical-align: middle; }
.ar-tbl tr:last-child td { border-bottom: none; }
.ar-tbl tr:hover td { background: var(--bg-hover, #fcfbfe); }
.ar-name { font-weight: 800; color: var(--ar-text); }
.ar-muted { color: var(--ar-text-sec); font-size: 14.5px; font-weight: 500; }
.ar-status { font-size: 13.5px; font-weight: 700; padding: 4px 10px; background: var(--bg-card-2, #f1f5f9); color: var(--ar-text-sec); border-radius: 20px; display: inline-block; }

.ar-restore-btn { display: inline-flex; align-items: center; gap: 6px; background: var(--bg-card-2, #f1f5f9); border: 1.5px solid transparent; color: var(--ar-text); padding: 8px 14px; border-radius: 10px; font-size: 14px; font-weight: 800; cursor: pointer; transition: 0.2s; font-family: inherit; }
.ar-restore-btn:hover { background: var(--ar-border); transform: translateY(-1px); }

/* Empty state */
.ar-empty { padding: 60px 20px; text-align: center; color: var(--ar-text-sec); font-size: 16px; font-weight: 500; }
.ar-empty i { display: block; font-size: 42px; margin-bottom: 12px; opacity: 0.4; }

/* History list */
.ar-hist { display: flex; gap: 14px; padding: 16px 22px; border-bottom: 1px solid var(--ar-border); align-items: flex-start; }
.ar-hist:last-child { border-bottom: none; }
.ar-hist-ic { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 18px; }
.ar-hist-ic.a { background: rgba(245,158,11,0.15); color: #d97706; }
.ar-hist-ic.r { background: rgba(16,185,129,0.15); color: #059669; }
.ar-hist-title { font-weight: 800; color: var(--ar-text); font-size: 16px; margin-bottom: 4px; }
.ar-hist-title .tag { font-weight: 700; font-size: 14px; color: var(--ar-text-sec); padding: 2px 8px; border-radius: 8px; background: var(--bg-card-2, #f1f5f9); margin-left: 6px; }
.ar-hist-meta { font-size: 14.5px; color: var(--ar-text-sec); font-weight: 500; }

@media(max-width:640px){
  .ar-wrap{padding: 16px 14px 60px;}
  .ar-hero{padding: 24px;}
  .ar-bar { flex-direction: column; }
  .ar-tbl th, .ar-tbl td { padding: 12px 16px; }
  .ar-hist { padding: 14px 16px; }
}
</style>

<div class="ar-wrap">
  
  <div class="ar-hero">
    <div class="ar-hero-inner">
      <h1>Archive Center<?= help_button('admin.archive') ?></h1>
      <p>Archived records are hidden from day-to-day screens but never deleted — restore any of them at any time.</p>
    </div>
    <a href="<?= base_url('admin/archive/history') ?>" class="ar-hero-btn">
      <i class="ri-history-line"></i> Full history
    </a>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="ar-flash ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="ar-flash err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- Entity tabs -->
  <div class="ar-tabs">
    <?php foreach ($entities as $key => $cfg): ?>
      <a class="ar-tab <?= $type === $key ? 'on' : '' ?>" href="<?= base_url('admin/archive?type=' . $key) ?>">
        <i class="<?= esc($cfg['icon']) ?>"></i><?= esc($cfg['label']) ?>
        <span class="ar-tab-n"><?= (int) ($counts[$key] ?? 0) ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Search -->
  <form class="ar-bar" method="get" action="<?= base_url('admin/archive') ?>">
    <input type="hidden" name="type" value="<?= esc($type) ?>">
    <input type="text" name="q" value="<?= esc($search) ?>" placeholder="Search archived <?= esc(strtolower($entities[$type]['label'])) ?>…">
    <button type="submit"><i class="ri-search-line"></i> Search</button>
    <?php if ($search !== ''): ?>
      <a href="<?= base_url('admin/archive?type=' . $type) ?>" class="clear">Clear</a>
    <?php endif; ?>
  </form>

  <!-- Archived records -->
  <div class="ar-card">
    <div class="ar-card-hd">
      <i class="<?= esc($entities[$type]['icon']) ?>"></i>
      Archived <?= esc($entities[$type]['label']) ?>
      <span class="count"><?= count($rows) ?> record(s)</span>
    </div>

    <?php if (empty($rows)): ?>
      <div class="ar-empty">
        <i class="ri-inbox-archive-line"></i>
        Nothing archived here<?= $search !== '' ? ' for “' . esc($search) . '”' : '' ?>.
      </div>
    <?php else: ?>
      <div class="ar-scroll">
        <table class="ar-tbl">
          <thead>
            <tr>
              <th>Name</th><th>Status</th><th>Archived</th><th>By</th>
              <?php if ($canWrite): ?><th style="text-align:right;">Action</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="ar-name"><?= esc($r['entity_label'] ?: '#' . $r['id']) ?></td>
                <td><span class="ar-status"><?= esc(ucfirst((string) ($r['status'] ?? '—'))) ?></span></td>
                <td class="ar-muted">
                  <?= !empty($r['archived_at']) ? esc(date('M j, Y g:ia', strtotime($r['archived_at']))) : '—' ?>
                </td>
                <td class="ar-muted"><?= esc($r['archived_by_name'] ?? '—') ?></td>
                <?php if ($canWrite): ?>
                  <td style="text-align:right;">
                    <form method="post" action="<?= base_url('admin/archive/restore/' . $type . '/' . (int) $r['id']) ?>"
                          style="display:inline;" onsubmit="return confirm('Restore this record? It will reappear in the normal screens.');">
                      <?= csrf_field() ?>
                      <button type="submit" class="ar-restore-btn">
                        <i class="ri-arrow-go-back-line"></i> Restore
                      </button>
                    </form>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Recent history for this entity type -->
  <div class="ar-card">
    <div class="ar-card-hd"><i class="ri-history-line"></i> Recent <?= esc(strtolower($entities[$type]['label'])) ?> activity</div>
    <?php if (empty($history)): ?>
      <div class="ar-empty"><i class="ri-time-line"></i> No archive activity yet.</div>
    <?php else: ?>
      <?php foreach ($history as $h): ?>
        <div class="ar-hist">
          <div class="ar-hist-ic <?= $h['action'] === 'archive' ? 'a' : 'r' ?>">
            <i class="<?= $h['action'] === 'archive' ? 'ri-inbox-archive-line' : 'ri-arrow-go-back-line' ?>"></i>
          </div>
          <div style="min-width:0;flex:1;">
            <div class="ar-hist-title">
              <?= esc($h['entity_label'] ?: '#' . $h['entity_id']) ?>
              <span class="tag"><?= $h['action'] === 'archive' ? 'Archived' : 'Restored' ?></span>
            </div>
            <div class="ar-hist-meta">
              <?= esc($h['actor_name'] ?: 'System') ?> &bull; <?= esc(date('M j, Y g:ia', strtotime($h['created_at']))) ?>
              <?= !empty($h['reason']) ? ' &bull; ' . esc($h['reason']) : '' ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
