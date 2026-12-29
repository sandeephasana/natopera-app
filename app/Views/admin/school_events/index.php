<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
:root {
  --se-bg: var(--bg-primary, #f5f6f8);
  --se-card: var(--bg-card, #fff);
  --se-card-2: var(--bg-card-2, #f8fafc);
  --se-text: var(--text-primary, #111111);
  --se-text-sec: var(--text-secondary, #000);
  --se-border: var(--border-color, #e5e7eb);
  --se-accent: var(--accent, #0ea5e9);
}
.se-wrap { font-family: inherit; background: var(--se-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--se-text); }
.se-wrap * { box-sizing: border-box; }

/* Header */
.se-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; }
.se-header h1 { font-size: 28px; font-weight: 900; color: var(--se-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 8px; }
.se-header p { font-size: 15.5px; color: var(--se-text-sec); margin: 0; font-weight: 500; }

.se-btn-row { display: flex; gap: 10px; flex-wrap: wrap; }
.se-btn-primary { display: inline-flex; align-items: center; gap: 8px; background: var(--accent-grad); color: #fff; border: none; border-radius: 12px; padding: 11px 20px; font-size: 15.5px; font-weight: 800; cursor: pointer; text-decoration: none; box-shadow: 0 4px 14px rgba(17,17,17,0.25); transition: 0.2s; }
.se-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(17,17,17,0.35); }
.se-btn-secondary { display: inline-flex; align-items: center; gap: 8px; background: var(--se-card); color: var(--se-text); border: 1.5px solid var(--se-border); border-radius: 12px; padding: 11px 18px; font-size: 15.5px; font-weight: 700; cursor: pointer; text-decoration: none; transition: 0.2s; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
.se-btn-secondary:hover { border-color: var(--se-accent); color: var(--se-accent); transform: translateY(-1px); }

/* Alerts */
.se-alert-ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.se-alert-err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }

/* KPI Cards */
.se-kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
@media(max-width: 900px) { .se-kpi-row { grid-template-columns: repeat(2, 1fr); } }
@media(max-width: 480px) { .se-kpi-row { grid-template-columns: 1fr; } }

.se-kpi { background: var(--se-card); border-radius: 18px; border: 1px solid var(--se-border); padding: 18px 20px; box-shadow: 0 4px 14px rgba(0,0,0,0.02); transition: transform 0.2s, box-shadow 0.2s; display: flex; align-items: center; gap: 14px; }
.se-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.06); }
.se-kpi-ic { width: 44px; height: 44px; border-radius: 13px; display: grid; place-items: center; font-size: 22px; flex: 0 0 auto; background: rgba(14, 165, 233,0.1); color: var(--se-accent); }
.se-kpi.k-up .se-kpi-ic { background: rgba(2,132,199,0.1); color: #0284c7; }
.se-kpi.k-done .se-kpi-ic { background: rgba(16,185,129,0.1); color: #10b981; }
.se-kpi-val { font-size: 26px; font-weight: 900; color: var(--se-text); line-height: 1.1; }
.se-kpi.k-up .se-kpi-val { color: #0284c7; }
.se-kpi.k-done .se-kpi-val { color: #10b981; }
.se-kpi-lbl { font-size: 13px; font-weight: 800; color: var(--se-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 3px; }

/* Filter Bar */
.se-filter-bar { background: var(--se-card); border-radius: 18px; border: 1px solid var(--se-border); padding: 16px 20px; margin-bottom: 24px; display: flex; gap: 12px; flex-wrap: wrap; align-items: center; box-shadow: 0 4px 14px rgba(0,0,0,0.02); }
.se-filter-bar select, .se-filter-bar input { padding: 10px 14px; border: 1.5px solid var(--se-border); border-radius: 12px; font-size: 15px; font-family: inherit; outline: none; background: var(--se-card-2); color: var(--se-text); transition: 0.2s; }
.se-filter-bar input[type="text"] { flex: 1; min-width: 200px; }
.se-filter-bar select:focus, .se-filter-bar input:focus { border-color: var(--se-accent); background: var(--se-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,0.1); }
.se-filter-bar .btn-f { padding: 10px 20px; border-radius: 12px; border: none; background: var(--accent-grad); color: #fff; font-size: 15px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; font-family: inherit; box-shadow: 0 4px 12px rgba(17,17,17,0.2); }
.se-filter-bar .btn-f:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(17,17,17,0.3); }
.se-filter-bar .btn-c { font-size: 15px; color: var(--se-text-sec); text-decoration: none; padding: 10px 14px; border-radius: 12px; font-weight: 700; transition: 0.2s; }
.se-filter-bar .btn-c:hover { background: var(--se-card-2); color: var(--se-text); }

/* Events Grid */
.se-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
.ev-cell { position: relative; display: flex; flex-direction: column; }
.ev-cell > .ev-card { flex: 1; }
.ev-rep { position: absolute; top: 12px; right: 12px; z-index: 2; display: inline-flex; align-items: center; gap: 5px; padding: 6px 11px; border-radius: 999px; background: rgba(255,255,255,.95); color: #0369a1; font-size: 14px; font-weight: 800; text-decoration: none; box-shadow: 0 4px 12px rgba(0,0,0,.12); }
.ev-rep:hover { background: #fff; color: #075985; }
.ev-card { background: var(--se-card); border-radius: 20px; border: 1px solid var(--se-border); box-shadow: 0 4px 18px rgba(0,0,0,0.03); overflow: hidden; text-decoration: none; display: flex; flex-direction: column; transition: transform 0.2s cubic-bezier(0.4,0,0.2,1), box-shadow 0.2s cubic-bezier(0.4,0,0.2,1); }
.ev-card:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(0,0,0,0.08); border-color: var(--se-accent); }

.ev-banner { height: 90px; background: linear-gradient(135deg, var(--se-accent), #38bdf8); position: relative; display: flex; align-items: flex-end; padding: 14px 18px; }
.ev-banner.t-recital { background: linear-gradient(135deg, #0284c7, #38bdf8); }
.ev-banner.t-competition { background: linear-gradient(135deg, #dc2626, #fb7185); }
.ev-banner.t-workshop { background: linear-gradient(135deg, #059669, #34d399); }
.ev-banner.t-other { background: linear-gradient(135deg, #475569, #000); }
.ev-type { font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; color: #fff; background: rgba(0,0,0,0.25); backdrop-filter: blur(4px); border-radius: 20px; padding: 4px 12px; border: 1px solid rgba(255,255,255,0.2); }

.ev-body { padding: 20px; flex: 1; display: flex; flex-direction: column; }
.ev-name { font-size: 18.5px; font-weight: 900; color: var(--se-text); margin: 0 0 10px; line-height: 1.3; }
.ev-meta { font-size: 14.5px; color: var(--se-text-sec); display: flex; align-items: center; gap: 8px; margin-bottom: 6px; font-weight: 600; }
.ev-meta i { font-size: 17px; color: var(--se-accent); opacity: 0.85; }

.ev-progress-wrap { margin-top: 14px; padding-top: 12px; border-top: 1px dashed var(--se-border); }
.ev-progress-lbl { font-size: 14px; font-weight: 700; color: var(--se-text-sec); display: flex; justify-content: space-between; margin-bottom: 6px; }
.ev-progress { height: 6px; background: var(--se-card-2); border-radius: 10px; overflow: hidden; }
.ev-progress > span { display: block; height: 100%; background: linear-gradient(90deg, var(--se-accent), #38bdf8); border-radius: 10px; transition: width 0.4s ease; }

.ev-foot { display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 16px; border-top: 1px solid var(--se-border); }
.ev-badge { border-radius: 20px; padding: 4px 12px; font-size: 13px; font-weight: 800; text-transform: capitalize; display: inline-block; }
.s-planning { background: #fef3c7; color: #92400e; }
.s-open { background: #e0f2fe; color: #0369a1; }
.s-closed { background: #f1f5f9; color: #475569; }
.s-completed { background: #d1fae5; color: #065f46; }
.s-cancelled { background: #fee2e2; color: #991b1b; }

.ev-stats { display: flex; gap: 14px; font-size: 14px; color: var(--se-text-sec); font-weight: 700; }
.ev-stats span { display: flex; align-items: center; gap: 5px; }

.se-empty { text-align: center; padding: 60px 20px; background: var(--se-card); border-radius: 20px; border: 1px solid var(--se-border); box-shadow: 0 4px 20px rgba(0,0,0,0.03); }
.se-empty .ic { font-size: 48px; margin-bottom: 12px; opacity: 0.6; }
.se-empty p { font-size: 16px; font-weight: 600; color: var(--se-text-sec); margin: 0; }

@media(max-width:640px){ .se-wrap{padding: 16px 14px 60px;} .se-filter-bar{flex-direction:column; align-items:stretch;} }
</style>

<div class="se-wrap">

    <div class="se-header">
        <div>
            <h1>Performance<?= help_button('admin.school_events') ?></h1>
            <p>Rangapravesams, recitals, competitions &amp; workshops</p>
        </div>
        <div class="se-btn-row">
            <a href="<?= base_url('admin/school-events/calendar') ?>" class="se-btn-secondary"><i class="ri-calendar-2-line"></i> Calendar</a>
            <a href="<?= base_url('admin/school-events/create') ?>" class="se-btn-primary" data-tour="event-add"><i class="ri-add-line"></i> New Event</a>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
    <div class="se-alert-ok">
        <i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?>
    </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
    <div class="se-alert-err">
        <i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?>
    </div>
    <?php endif; ?>

    <div class="se-kpi-row">
        <div class="se-kpi">
            <div class="se-kpi-ic"><i class="ri-star-smile-line"></i></div>
            <div>
                <div class="se-kpi-val"><?= number_format((int)$stats['total']) ?></div>
                <div class="se-kpi-lbl">Total Events</div>
            </div>
        </div>
        <div class="se-kpi k-up">
            <div class="se-kpi-ic"><i class="ri-time-line"></i></div>
            <div>
                <div class="se-kpi-val"><?= number_format((int)$stats['upcoming']) ?></div>
                <div class="se-kpi-lbl">Upcoming</div>
            </div>
        </div>
        <div class="se-kpi k-done">
            <div class="se-kpi-ic"><i class="ri-checkbox-circle-line"></i></div>
            <div>
                <div class="se-kpi-val"><?= number_format((int)$stats['completed']) ?></div>
                <div class="se-kpi-lbl">Completed</div>
            </div>
        </div>
        <div class="se-kpi">
            <div class="se-kpi-ic"><i class="ri-award-line"></i></div>
            <div>
                <div class="se-kpi-val"><?= number_format((int)$stats['rangapravesham']) ?></div>
                <div class="se-kpi-lbl">Rangapravesams</div>
            </div>
        </div>
    </div>

    <?= $this->include('partials/saved_views') ?>
    <form method="get" class="se-filter-bar">
        <input type="text" name="search" value="<?= esc($filters['search'] ?? '') ?>" placeholder="Search events">
        <select name="type">
            <option value="">All Types</option>
            <?php foreach ($types as $k => $label): ?>
                <option value="<?= $k ?>" <?= ($filters['type'] ?? '') === $k ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="">All Statuses</option>
            <?php foreach (['planning','open','closed','completed','cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-f"><i class="ri-filter-3-line"></i> Filter</button>
        <a href="<?= base_url('admin/school-events') ?>" class="btn-c">Clear</a>
    </form>

    <?php if (empty($events)): ?>
        <div class="se-empty"><div class="ic">🎭</div><p>No events yet. Create your first Rangapravesam or recital.</p></div>
    <?php else: ?>
    <div class="se-grid">
        <?php foreach ($events as $e): ?>
            <?php $pct = $e['task_count'] > 0 ? round($e['task_done'] / $e['task_count'] * 100) : 0; ?>
            <div class="ev-cell">
            <a class="ev-rep" href="<?= base_url('admin/school-events/report/'.$e['id']) ?>" title="Event report — students, costumes, payments, team, checklist, budget"><i class="ri-file-chart-line"></i> Report</a>
            <a class="ev-card" href="<?= base_url('admin/school-events/view/'.$e['id']) ?>" data-tour="event-open">
                <div class="ev-banner t-<?= $e['type'] ?>">
                    <span class="ev-type"><?= $types[$e['type']] ?? $e['type'] ?></span>
                </div>
                <div class="ev-body">
                    <h3 class="ev-name"><?= esc($e['name']) ?></h3>
                    <div class="ev-meta"><i class="ri-calendar-line"></i> <?= $e['event_date'] ? date('D, d M Y', strtotime($e['event_date'])) : 'Date TBD' ?></div>
                    <?php if ($e['venue']): ?><div class="ev-meta"><i class="ri-map-pin-line"></i> <?= esc($e['venue']) ?></div><?php endif; ?>
                    
                    <?php if ($e['task_count'] > 0): ?>
                    <div class="ev-progress-wrap">
                        <div class="ev-progress-lbl">
                            <span>Checklist Tasks</span>
                            <span><?= $e['task_done'] ?>/<?= $e['task_count'] ?></span>
                        </div>
                        <div class="ev-progress"><span style="width:<?= $pct ?>%"></span></div>
                    </div>
                    <?php endif; ?>

                    <div class="ev-foot">
                        <span class="ev-badge s-<?= $e['status'] ?>"><?= ucfirst($e['status']) ?></span>
                        <div class="ev-stats">
                            <span><i class="ri-user-star-line"></i> <?= $e['performer_count'] ?></span>
                            <span><i class="ri-team-line"></i> <?= $e['team_count'] ?></span>
                        </div>
                    </div>
                </div>
            </a>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
