<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px;}
.pg-title{font-size:22px;font-weight:900;color:var(--text-primary);margin:0;}
.pg-sub{font-size:14px;color:var(--text-secondary);margin:4px 0 0;}
.btn-row{display:flex;gap:8px;flex-wrap:wrap;}
.btn{display:inline-flex;align-items:center;gap:6px;border-radius:11px;padding:9px 15px;font-size:14.5px;font-weight:700;cursor:pointer;text-decoration:none;border:1.5px solid var(--border-default);background:var(--card-surface);color:var(--text-body);}
.btn:hover{border-color:var(--accent);color:var(--accent);}
.btn-accent{background:var(--accent-grad);color:#fff;border:none;box-shadow:var(--shadow-btn);}
.kpi-row{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin-bottom:20px;max-width:420px;}
.kpi{background:var(--card-surface);border-radius:16px;border:1px solid var(--border-default);box-shadow:var(--shadow-card);padding:14px 18px;}
.kpi-val{font-size:24px;font-weight:900;color:var(--text-primary);}
.kpi.k-unread .kpi-val{color:var(--color-danger);}
.kpi-lbl{font-size:12px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.7px;margin-top:3px;}

.list{background:var(--card-surface);border-radius:18px;border:1px solid var(--border-default);overflow:hidden;}
.n-item{display:flex;gap:13px;padding:14px 18px;border-bottom:1px solid var(--border-subtle);align-items:flex-start;}
.n-item:last-child{border-bottom:none;}
.n-item.unread{background:var(--bg-info);}
.n-ic{width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:19px;flex-shrink:0;background:var(--ic-blue);color:var(--color-info);}
.n-ic.t-announcement{background:var(--ic-purple);color:var(--accent-2);}
.n-ic.t-event{background:var(--ic-green);color:var(--color-success);}
.n-ic.t-payment{background:var(--ic-amber);color:var(--color-warning);}
.n-body{flex:1;min-width:0;}
.n-title{font-size:15.5px;font-weight:800;color:var(--text-primary);margin:0 0 2px;}
.n-text{font-size:14.5px;color:var(--text-body);line-height:1.5;}
.n-time{font-size:13px;color:var(--text-secondary);margin-top:3px;}
.n-side{display:flex;align-items:center;gap:6px;flex-shrink:0;}
.dot{width:9px;height:9px;border-radius:50%;background:var(--color-info);}
.mini{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:7px;border:1px solid var(--border-default);cursor:pointer;text-decoration:none;background:var(--border-subtle);color:var(--text-secondary);}
.mini:hover{background:var(--hover-surface);border-color:var(--accent);color:var(--accent);}
.empty{text-align:center;padding:54px 20px;}
.empty .ic{font-size:44px;margin-bottom:8px;}.empty p{font-size:16px;color:var(--text-secondary);}
</style>

<div class="pg">
    <div class="pg-hd">
        <div>
            <h1 class="pg-title">Notifications<?= help_button('admin.inbox') ?></h1>
            <p class="pg-sub">Step 37 — Your in-app notification feed</p>
        </div>
        <div class="btn-row">
            <?php if ($canRemind): ?>
            <form method="post" action="<?= base_url('admin/inbox/event-reminders') ?>">
                <?= csrf_field() ?>
                <button class="btn"><i class="ri-calendar-event-line"></i> Send Event Reminders</button>
            </form>
            <?php endif; ?>
            <?php if ($stats['unread'] > 0): ?>
            <form method="post" action="<?= base_url('admin/inbox/read-all') ?>"><?= csrf_field() ?>
                <button class="btn btn-accent"><i class="ri-check-double-line"></i> Mark all read</button>
            </form>
            <?php endif; ?>
            <form method="post" action="<?= base_url('admin/inbox/clear') ?>" onsubmit="return confirm('Remove all read notifications?');"><?= csrf_field() ?>
                <button class="btn"><i class="ri-delete-bin-line"></i> Clear read</button>
            </form>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
    <div style="background:var(--bg-success);border:1px solid var(--border-default);border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:var(--text-success);font-weight:600;"><i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
    <div style="background:var(--bg-danger);border:1px solid var(--border-default);border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:var(--text-danger);font-weight:600;"><i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <div class="kpi-row">
        <div class="ds-kpi"><div class="kpi-val"><?= $stats['total'] ?></div><div class="kpi-lbl">Total</div></div>
        <div class="ds-kpi k-unread"><div class="kpi-val"><?= $stats['unread'] ?></div><div class="kpi-lbl">Unread</div></div>
    </div>

    <div class="list">
        <?php if (empty($notifications)): ?>
            <div class="ds-empty"><div class="ic">🔔</div><p>You're all caught up — no notifications.</p></div>
        <?php else: foreach ($notifications as $n): ?>
            <div class="n-item <?= $n['is_read'] ? '' : 'unread' ?>">
                <div class="n-ic t-<?= esc($n['type']) ?>"><i class="<?= esc($n['icon'] ?: 'ri-notification-3-line') ?>"></i></div>
                <div class="n-body">
                    <p class="n-title"><?= esc($n['title']) ?></p>
                    <?php if (!empty($n['body'])): ?><div class="n-text"><?= esc($n['body']) ?></div><?php endif; ?>
                    <div class="n-time"><i class="ri-time-line"></i> <?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div>
                </div>
                <div class="n-side">
                    <?php if (!$n['is_read']): ?>
                        <span class="dot" title="Unread"></span>
                        <form method="post" action="<?= base_url('admin/inbox/read/'.$n['id']) ?>"><?= csrf_field() ?>
                            <button class="mini" title="Mark read"><i class="ri-check-line"></i></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
