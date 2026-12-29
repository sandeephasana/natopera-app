<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
:root {
  --al-bg: var(--bg-primary, #f5f6f8);
  --al-card: var(--bg-card, #fff);
  --al-card-2: var(--bg-card-2, #f8fafc);
  --al-text: var(--text-primary, #111111);
  --al-text-sec: var(--text-secondary, #000);
  --al-border: var(--border-color, #e5e7eb);
  --al-accent: var(--accent, #0ea5e9);
}
.pg-wrap { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background: var(--al-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--al-text); }
.pg-wrap * { box-sizing: border-box; }

/* Header (Clean & Light, no dark hero block) */
.al-header { margin-bottom: 24px; }
.al-header h1 { font-size: 28px; font-weight: 900; color: var(--al-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 8px; }
.al-header p { font-size: 15.5px; color: var(--al-text-sec); margin: 0; font-weight: 500; }

/* KPI Cards */
.al-kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
@media(max-width: 900px) { .al-kpi-row { grid-template-columns: repeat(2, 1fr); } }
@media(max-width: 480px) { .al-kpi-row { grid-template-columns: 1fr; } }

.al-kpi { background: var(--al-card); border-radius: 18px; border: 1px solid var(--al-border); padding: 18px 20px; box-shadow: 0 4px 14px rgba(0,0,0,0.02); transition: transform 0.2s, box-shadow 0.2s; display: flex; align-items: center; gap: 14px; }
.al-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.06); }
.al-kpi-ic { width: 44px; height: 44px; border-radius: 13px; display: grid; place-items: center; font-size: 22px; flex: 0 0 auto; background: rgba(14, 165, 233,0.1); color: var(--al-accent); }
.al-kpi.k-fail .al-kpi-ic { background: rgba(220,38,38,0.1); color: #dc2626; }
.al-kpi-content { flex: 1; min-width: 0; }
.al-kpi-val { font-size: 26px; font-weight: 900; color: var(--al-text); line-height: 1.1; }
.al-kpi.k-fail .al-kpi-val { color: #dc2626; }
.al-kpi-lbl { font-size: 13px; font-weight: 800; color: var(--al-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 3px; }

/* Filter Bar */
.al-filter-bar { background: var(--al-card); border-radius: 18px; border: 1px solid var(--al-border); padding: 16px 20px; margin-bottom: 24px; display: flex; gap: 12px; flex-wrap: wrap; align-items: center; box-shadow: 0 4px 14px rgba(0,0,0,0.02); }
.al-filter-bar select, .al-filter-bar input { padding: 10px 14px; border: 1.5px solid var(--al-border); border-radius: 12px; font-size: 15px; font-family: inherit; outline: none; background: var(--al-card-2); color: var(--al-text); transition: 0.2s; }
.al-filter-bar input[type="text"] { flex: 1; min-width: 200px; }
.al-filter-bar select:focus, .al-filter-bar input:focus { border-color: var(--al-accent); background: var(--al-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,0.1); }
.al-filter-bar .btn-f { padding: 10px 20px; border-radius: 12px; border: none; background: var(--accent-grad); color: #fff; font-size: 15px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; font-family: inherit; box-shadow: 0 4px 12px rgba(17,17,17,0.2); }
.al-filter-bar .btn-f:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(17,17,17,0.3); }
.al-filter-bar .btn-c { font-size: 15px; color: var(--al-text-sec); text-decoration: none; padding: 10px 14px; border-radius: 12px; font-weight: 700; transition: 0.2s; }
.al-filter-bar .btn-c:hover { background: var(--al-card-2); color: var(--al-text); }

/* Table Container */
.al-card { background: var(--al-card); border-radius: 20px; border: 1px solid var(--al-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 24px; }
.al-scroll { overflow-x: auto; }
.al-tbl { width: 100%; border-collapse: collapse; min-width: 700px; }
.al-tbl th { font-size: 13px; font-weight: 800; color: var(--al-text-sec); text-transform: uppercase; letter-spacing: 0.6px; padding: 14px 20px; border-bottom: 1px solid var(--al-border); text-align: left; background: var(--al-card-2); white-space: nowrap; }
.al-tbl td { padding: 14px 20px; border-bottom: 1px solid var(--al-border); font-size: 15.5px; color: var(--al-text); vertical-align: middle; }
.al-tbl tr:last-child td { border-bottom: none; }
.al-tbl tr:hover td { background: var(--bg-hover, #fcfbfe); }

/* Action Pill */
.act-pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 8px; padding: 4px 10px; font-size: 13.5px; font-weight: 800; letter-spacing: 0.2px; }
.a-green { background: #d1fae5; color: #065f46; }
.a-red { background: #fee2e2; color: #991b1b; }
.a-blue { background: #e0f2fe; color: #0369a1; }
.a-amber { background: #fef3c7; color: #92400e; }
.a-gray { background: #f3f4f6; color: #4b5563; }
.a-purple { background: #e0f2fe; color:#0369a1; }

/* Empty state */
.al-empty { text-align: center; padding: 60px 20px; color: var(--al-text-sec); }
.al-empty .ic { font-size: 42px; margin-bottom: 12px; opacity: 0.6; }
.al-empty p { font-size: 16px; font-weight: 600; color: var(--al-text-sec); margin: 0; }

.mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 13.5px; color: var(--al-text-sec); }

/* Pager */
.pager { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; padding: 0 4px; }
.pager-info { font-size: 15px; font-weight: 600; color: var(--al-text-sec); }
.pager-btns { display: flex; gap: 6px; flex-wrap: wrap; }
.pager-btns a, .pager-btns span { display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 12px; border-radius: 10px; font-size: 15px; font-weight: 700; text-decoration: none; border: 1.5px solid var(--al-border); color: var(--al-text); background: var(--al-card); transition: all 0.15s; }
.pager-btns a:hover { background: var(--al-card-2); border-color: var(--al-accent); color: var(--al-accent); transform: translateY(-1px); }
.pager-btns span.cur { background: var(--al-accent); color: #fff; border-color: var(--al-accent); box-shadow: 0 4px 12px rgba(17,17,17,0.25); }
.pager-btns span.disabled { color: var(--al-text-sec); opacity: 0.5; cursor: not-allowed; background: var(--al-card-2); }

@media(max-width:640px){ .pg-wrap{padding: 16px 14px 60px;} .al-filter-bar{flex-direction:column; align-items:stretch;} .al-filter-bar input[type="text"]{min-width:0;} }
</style>

<div class="pg-wrap">
    <div class="al-header">
        <h1>Audit Logs<?= help_button('admin.audit') ?></h1>
        <p>Step 39 — Login, student, payment &amp; attendance activity trail</p>
    </div>

    <div class="al-kpi-row">
        <div class="al-kpi">
            <div class="al-kpi-ic"><i class="ri-file-list-3-line"></i></div>
            <div class="al-kpi-content">
                <div class="al-kpi-val"><?= number_format((int)$stats['total']) ?></div>
                <div class="al-kpi-lbl">Total Events</div>
            </div>
        </div>
        <div class="al-kpi">
            <div class="al-kpi-ic"><i class="ri-calendar-todo-line"></i></div>
            <div class="al-kpi-content">
                <div class="al-kpi-val"><?= number_format((int)$stats['today']) ?></div>
                <div class="al-kpi-lbl">Today</div>
            </div>
        </div>
        <div class="al-kpi">
            <div class="al-kpi-ic"><i class="ri-user-shared-line"></i></div>
            <div class="al-kpi-content">
                <div class="al-kpi-val"><?= number_format((int)$stats['logins']) ?></div>
                <div class="al-kpi-lbl">Logins</div>
            </div>
        </div>
        <div class="al-kpi k-fail">
            <div class="al-kpi-ic"><i class="ri-shield-user-line"></i></div>
            <div class="al-kpi-content">
                <div class="al-kpi-val"><?= number_format((int)$stats['failed']) ?></div>
                <div class="al-kpi-lbl">Failed Logins</div>
            </div>
        </div>
    </div>

    <form method="get" class="al-filter-bar">
        <input type="text" name="search" value="<?= esc($filters['search'] ?? '') ?>" placeholder="Search actor / detail / IP">
        <select name="action">
            <option value="">All Actions</option>
            <?php foreach ($actions as $k => $meta): ?>
                <option value="<?= $k ?>" <?= ($filters['action'] ?? '') === $k ? 'selected' : '' ?>><?= $meta[0] ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date_from" value="<?= esc($filters['date_from'] ?? '') ?>">
        <input type="date" name="date_to"   value="<?= esc($filters['date_to'] ?? '') ?>">
        <button type="submit" class="btn-f"><i class="ri-filter-3-line"></i> Filter</button>
        <a href="<?= base_url('admin/audit-logs') ?>" class="btn-c">Clear</a>
    </form>

    <div class="al-card">
        <div class="al-scroll">
            <?php if (empty($logs)): ?>
                <div class="al-empty"><div class="ic">🗂️</div><p>No audit events found.</p></div>
            <?php else: ?>
            <table class="al-tbl">
                <thead><tr><th>When</th><th>Action</th><th>Actor</th><th>Detail</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $l): $m = $actions[$l['action']] ?? [ucfirst($l['action']), 'ri-circle-line', 'a-gray']; ?>
                    <tr>
                        <td style="white-space:nowrap;font-size:14.5px;"><?= date('d M Y', strtotime($l['created_at'])) ?><div class="mono"><?= date('H:i:s', strtotime($l['created_at'])) ?></div></td>
                        <td><span class="act-pill <?= $m[2] ?>"><i class="<?= $m[1] ?>"></i> <?= $m[0] ?></span></td>
                        <td style="font-weight:700;font-size:15px;"><?= esc($l['actor_name'] ?: '—') ?></td>
                        <td style="font-size:14.5px;color:var(--al-text-sec);max-width:380px;"><?= esc($l['description'] ?: '—') ?></td>
                        <td class="mono"><?= esc($l['ip_address'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <?php
        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;
        $from       = $total > 0 ? ($page - 1) * $perPage + 1 : 0;
        $to         = min($page * $perPage, $total);

        $baseParams = array_filter([
            'action'    => $filters['action'],
            'search'    => $filters['search'],
            'date_from' => $filters['date_from'],
            'date_to'   => $filters['date_to'],
        ]);

        function auditPageUrl(int $p, array $base): string {
            return base_url('admin/audit-logs') . '?' . http_build_query(array_merge($base, ['page' => $p]));
        }

        $window = 2; // pages either side of current
    ?>
    <?php if ($totalPages > 1 || $total > 0): ?>
    <div class="pager">
        <div class="pager-info">
            Showing <?= number_format($from) ?>–<?= number_format($to) ?> of <?= number_format($total) ?> entries
        </div>
        <div class="pager-btns">
            <?= view('partials/pager_btns', ['page' => (int) $page, 'pages' => (int) $totalPages, 'url' => fn (int $p) => auditPageUrl($p, $baseParams)]) ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
