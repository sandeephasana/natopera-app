<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:4px 0 18px;}
.score-card{background:linear-gradient(135deg,#0f172a,#1e293b);border-radius:20px;padding:24px 28px;color:#fff;margin-bottom:20px;display:flex;align-items:center;gap:24px;flex-wrap:wrap;}
.score-ring{width:84px;height:84px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:900;flex-shrink:0;}
.score-meta h2{font-size:20px;font-weight:900;margin:0 0 4px;}
.score-meta p{font-size:15px;color:#cbd5e1;margin:0;}
/* Card chrome comes from the design system (.ds-card). Only the
   properties ds-card does not provide are scoped here. */
.sec-card{max-width:820px;}
.chk{display:flex;gap:14px;padding:16px 20px;border-bottom:1px solid #f5f6f8;align-items:flex-start;}
.chk:last-child{border-bottom:none;}
.chk-ic{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.ok{background:#d1fae5;color:#059669;}.no{background:#fef3c7;color:#d97706;}
.chk-title{font-size:16px;font-weight:800;color:#111111;margin:0 0 2px;}
.chk-desc{font-size:14.5px;color:#000;line-height:1.5;}
.tag{font-size:12px;font-weight:800;border-radius:6px;padding:2px 8px;margin-left:auto;flex-shrink:0;}
.t-on{background:#d1fae5;color:#065f46;}.t-off{background:#fef3c7;color:#92400e;}
</style>

<div class="pg">
    <h1 class="pg-title">Security<?= help_button('admin.security') ?></h1>
    <p class="pg-sub">Step 40 — Platform hardening posture</p>

    <?php $pct = round($score / $total * 100); $col = $pct >= 85 ? '#22c55e' : ($pct >= 60 ? '#f59e0b' : '#ef4444'); ?>
    <div class="score-card">
        <div class="score-ring" style="background:conic-gradient(<?= $col ?> <?= $pct*3.6 ?>deg,#334155 0);">
            <div style="width:64px;height:64px;border-radius:50%;background:#0f172a;display:flex;align-items:center;justify-content:center;"><?= $score ?>/<?= $total ?></div>
        </div>
        <div class="score-meta">
            <h2>Security score: <?= $pct ?>%</h2>
            <p><?= $score ?> of <?= $total ?> hardening measures active.</p>
        </div>
    </div>

    <div class="ds-card sec-card">
        <?php foreach ($checks as $c): [$name,$on,$desc] = $c; ?>
        <div class="chk">
            <div class="chk-ic <?= $on ? 'ok' : 'no' ?>"><i class="ri-<?= $on ? 'shield-check-line' : 'shield-keyhole-line' ?>"></i></div>
            <div>
                <p class="chk-title"><?= esc($name) ?></p>
                <div class="chk-desc"><?= esc($desc) ?></div>
            </div>
            <span class="tag <?= $on ? 't-on' : 't-off' ?>"><?= $on ? 'ACTIVE' : 'OPTIONAL' ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?= $this->endSection() ?>
