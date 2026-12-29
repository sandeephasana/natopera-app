<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px;}
.pg-title{font-size:22px;font-weight:900;color:var(--text-primary);margin:0;}
.back-btn{display:inline-flex;align-items:center;gap:5px;padding:8px 14px;border-radius:10px;border:1.5px solid var(--border-default);background:var(--card-surface);font-size:14px;font-weight:700;color:var(--text-body);text-decoration:none;}
.back-btn:hover{border-color:var(--accent);color:var(--accent);}
.cal-nav{display:flex;align-items:center;gap:14px;}
.cal-nav a{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:10px;border:1.5px solid var(--border-default);background:var(--card-surface);color:var(--text-body);text-decoration:none;font-size:18px;}
.cal-nav a:hover{border-color:var(--accent);color:var(--accent);}
.cal-month{font-size:18px;font-weight:800;color:var(--text-primary);min-width:170px;text-align:center;}
.cal-wrap{background:var(--card-surface);border-radius:18px;border:1px solid var(--border-default);overflow:hidden;}
.cal-grid{display:grid;grid-template-columns:repeat(7,1fr);}
.cal-dow{font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.6px;padding:12px 10px;text-align:center;background:var(--bg-card-2);border-bottom:1px solid var(--border-subtle);}
.cal-cell{min-height:110px;border-right:1px solid var(--border-subtle);border-bottom:1px solid var(--border-subtle);padding:8px;position:relative;}
.cal-cell:nth-child(7n){border-right:none;}
.cal-cell.other{background:var(--bg-card-3);}
.cal-daynum{font-size:14px;font-weight:700;color:var(--text-faint);}
.cal-cell.today .cal-daynum{background:var(--accent);color:#fff;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;}
.chip{display:block;font-size:12.5px;font-weight:700;padding:3px 7px;border-radius:6px;margin-top:5px;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.c-rangapravesham{background:var(--ic-purple);color:var(--accent-2);}
.c-recital{background:var(--ic-blue);color:var(--text-info);}
.c-competition{background:var(--ic-red);color:var(--text-danger);}
.c-workshop{background:var(--ic-green);color:var(--text-success);}
.c-other{background:var(--border-subtle);color:var(--text-secondary);}
.c-cal{background:var(--ic-amber);color:var(--text-warning);}
.legend{display:flex;gap:14px;flex-wrap:wrap;margin-top:14px;font-size:13px;color:var(--text-secondary);}
.legend span{display:inline-flex;align-items:center;gap:5px;}
.dot{width:10px;height:10px;border-radius:3px;display:inline-block;}
</style>

<?php
$ts        = strtotime($month . '-01');
$daysIn    = (int) date('t', $ts);
$firstDow  = (int) date('w', $ts);              // 0=Sun
$prev      = date('Y-m', strtotime($month . '-01 -1 month'));
$next      = date('Y-m', strtotime($month . '-01 +1 month'));
$todayYM   = date('Y-m');
$todayDay  = (int) date('j');
?>

<div class="pg">
    <div class="pg-hd">
        <div style="display:flex;align-items:center;gap:12px;">
            <a data-back href="<?= base_url('admin/school-events') ?>" class="back-btn"><i class="ri-arrow-left-line"></i> Performance </a>
            <h1 class="pg-title">Performance Calendar<?= help_button('admin.school_events.calendar') ?></h1>
        </div>
        <div class="cal-nav">
            <a href="<?= base_url('admin/school-events/calendar?m='.$prev) ?>"><i class="ri-arrow-left-s-line"></i></a>
            <div class="cal-month"><?= date('F Y', $ts) ?></div>
            <a href="<?= base_url('admin/school-events/calendar?m='.$next) ?>"><i class="ri-arrow-right-s-line"></i></a>
        </div>
    </div>

    <div class="cal-wrap">
        <div class="cal-grid">
            <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
                <div class="cal-dow"><?= $d ?></div>
            <?php endforeach; ?>

            <?php
            // leading blanks
            for ($i = 0; $i < $firstDow; $i++) echo '<div class="cal-cell other"></div>';
            for ($day = 1; $day <= $daysIn; $day++):
                $isToday = ($month === $todayYM && $day === $todayDay);
            ?>
                <div class="cal-cell <?= $isToday ? 'today' : '' ?>">
                    <span class="cal-daynum"><?= $day ?></span>
                    <?php foreach (($byDay[$day] ?? []) as $it): ?>
                        <?php
                            $cls = $it['kind'] === 'calendar' ? 'c-cal' : 'c-' . ($it['type'] ?? 'other');
                            $href = $it['kind'] === 'event' ? base_url('admin/school-events/view/'.$it['id']) : '#';
                        ?>
                        <a class="chip <?= $cls ?>" href="<?= $href ?>" title="<?= esc($it['title']) ?>">
                            <?= $it['start_time'] ? date('g:i a', strtotime($it['start_time'])).' ' : '' ?><?= esc($it['title']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endfor;
            // trailing blanks to complete the grid
            $cells = $firstDow + $daysIn;
            $trail = (7 - ($cells % 7)) % 7;
            for ($i = 0; $i < $trail; $i++) echo '<div class="cal-cell other"></div>';
            ?>
        </div>
    </div>

    <div class="legend">
        <span><i class="dot c-rangapravesham"></i> Rangapravesam</span>
        <span><i class="dot c-recital"></i> Recital</span>
        <span><i class="dot c-competition"></i> Competition</span>
        <span><i class="dot c-workshop"></i> Workshop</span>
        <span><i class="dot c-cal"></i> Rehearsal / Other</span>
    </div>
</div>
<?= $this->endSection() ?>
