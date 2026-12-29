<?php $this->extend('layouts/admin') ?>
<?php $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
:root{--purple:#0ea5e9;--purple-lt:#f4f8fb;--bg:#f5f6f8;--card:#fff;--border:#e5e7eb;--text:#111111;--muted:#000;}
html[data-bs-theme="dark"]{--bg:#141517;--card:#1c1e22;--border:rgba(255,255,255,.08);--text:#f3f4f6;--muted:#94a3b8;--purple-lt:rgba(14, 165, 233,.15);}
.bc-wrap{max-width:860px;margin:0 auto;padding:24px 20px;font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;}
.bc-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;}
.bc-hd h1{font-size:24px;font-weight:900;color:var(--text);margin:0;}
.bc-hd-sub{font-size:15px;color:var(--muted);margin-top:2px;}
.bc-compose{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:22px;margin-bottom:24px;}
.bc-compose h2{font-size:17px;font-weight:800;color:var(--text);margin:0 0 16px;}
.bc-form-group{margin-bottom:14px;}
.bc-form-group label{display:block;font-size:13px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:5px;}
.bc-form-group input,.bc-form-group select,.bc-form-group textarea{
  width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;
  font-size:15px;font-family:inherit;outline:none;box-sizing:border-box;}
.bc-form-group input:focus,.bc-form-group select:focus,.bc-form-group textarea:focus{border-color:var(--purple);}
.bc-form-group textarea{resize:vertical;min-height:90px;}
.bc-btn-row{display:flex;justify-content:flex-end;gap:8px;margin-top:4px;}
.bc-btn{padding:9px 22px;border-radius:10px;font-size:15px;font-weight:700;cursor:pointer;border:none;}
.bc-btn-pri{background:var(--purple);color:#fff;}
.bc-btn-pri:hover{background:#2b2f36;}
.bc-list{}
.bc-item{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:18px 20px;margin-bottom:12px;}
.bc-item-hd{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
.bc-item-title{font-size:17px;font-weight:800;color:var(--text);}
.bc-item-meta{font-size:13px;color:var(--muted);margin-top:3px;}
.bc-target{display:inline-block;background:var(--purple-lt);color:var(--purple);border-radius:20px;padding:2px 10px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;margin-left:6px;}
.bc-item-body{margin-top:10px;font-size:15px;color:var(--text);line-height:1.6;}
.bc-empty{text-align:center;padding:40px;color:var(--muted);font-size:15px;}
.alert-success{background:#ecfdf5;border:1px solid #6ee7b7;color:#065f46;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:15px;font-weight:700;}
.alert-error{background:#fef2f2;border:1px solid #fca5a5;color:#991b1b;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:15px;font-weight:700;}
</style>

<div class="bc-wrap">
    <div class="bc-hd">
        <div>
            <h1><i class="ri-broadcast-line" style="color:var(--purple)"></i> Broadcasts</h1>
            <div class="bc-hd-sub">Send one-way announcements to students, parents, teachers, or affiliates</div>
        </div>
        <a href="<?= base_url('admin/messages') ?>" class="bc-btn" style="background:var(--bg);border:1.5px solid var(--border);color:var(--muted);text-decoration:none;display:flex;align-items:center;gap:4px;">
            <i class="ri-message-3-line"></i> Back to Messages
        </a>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
    <div class="alert-success"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
    <div class="alert-error"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <!-- Compose -->
    <div class="bc-compose">
        <h2><i class="ri-send-plane-line"></i> New Broadcast</h2>
        <form method="post" action="<?= base_url('admin/messages/broadcast/send') ?>">
            <?= csrf_field() ?>
            <div class="bc-form-group">
                <label>Title</label>
                <input type="text" name="title" placeholder="e.g. Studio Closed Next Friday" maxlength="255" required>
            </div>
            <div class="bc-form-group">
                <label>Message</label>
                <textarea name="body" placeholder="Write your announcement…" required></textarea>
            </div>
            <div class="bc-form-group">
                <label>Send To</label>
                <select name="target_type" id="bcTargetType" onchange="toggleTargetIds(this.value)">
                    <option value="all">Everyone (all students, parents, teachers)</option>
                    <option value="teachers">Teachers only</option>
                    <option value="class">Specific Class</option>
                    <option value="semester">Specific Semester</option>
                    <?php // E013.4 §2 — only offered when the user may send to them. ?>
                    <?php if (isset($scopes['event'])): ?>
                    <option value="event">Event Participants</option>
                    <?php endif; ?>
                    <?php if (isset($scopes['product'])): ?>
                    <option value="product">School Resource Assignees</option>
                    <?php endif; ?>
                    <option value="affiliates">Affiliates</option>
                </select>
            </div>
            <div id="bcTargetClass" class="bc-form-group" style="display:none">
                <label>Class</label>
                <select name="target_ids[]">
                    <option value="">— Select class —</option>
                    <?php foreach ($classes ?? [] as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="bcTargetSemester" class="bc-form-group" style="display:none">
                <label>Semester</label>
                <select name="target_ids[]">
                    <option value="">— Select semester —</option>
                    <?php foreach ($semesters ?? [] as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= esc($s['name']) ?><?= !empty($s['location_name']) ? ' (' . esc($s['location_name']) . ')' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (isset($scopes['event'])): ?>
            <div id="bcTargetEvent" class="bc-form-group" style="display:none">
                <label>Event</label>
                <select name="target_ids[]">
                    <option value="">— Select event —</option>
                    <?php foreach ($events ?? [] as $e): ?>
                    <option value="<?= (int) $e['id'] ?>"><?= esc($e['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small style="color:var(--text-muted,#000);font-size:13px;">Reaches the students confirmed to perform.</small>
            </div>
            <?php endif; ?>
            <?php if (isset($scopes['product'])): ?>
            <div id="bcTargetProduct" class="bc-form-group" style="display:none">
                <label>School Resource</label>
                <select name="target_ids[]">
                    <option value="">— Select school resource —</option>
                    <?php foreach ($products ?? [] as $p): ?>
                    <option value="<?= (int) $p['id'] ?>"><?= esc($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small style="color:var(--text-muted,#000);font-size:13px;">Reaches the students currently holding it.</small>
            </div>
            <?php endif; ?>
            <div class="bc-btn-row">
                <button type="submit" class="bc-btn bc-btn-pri">
                    <i class="ri-broadcast-line"></i> Send Broadcast
                </button>
            </div>
        </form>
    </div>

    <!-- History -->
    <h2 style="font-size:17px;font-weight:800;color:var(--text);margin:0 0 12px;">
        <i class="ri-history-line"></i> Broadcast History
    </h2>

    <?php if (empty($broadcasts)): ?>
    <div class="bc-empty">
        <i class="ri-broadcast-line" style="font-size:42px;display:block;margin-bottom:8px;color:#d1d5e0;"></i>
        No broadcasts sent yet.
    </div>
    <?php else: ?>
    <div class="bc-list">
        <?php foreach ($broadcasts as $b):
            $senderName = trim(($b['first_name'] ?? '') . ' ' . ($b['last_name'] ?? '')) ?: 'Admin';
            $sentAt     = $b['sent_at'] ? date('M j, Y g:i A', strtotime($b['sent_at'])) : date('M j, Y', strtotime($b['created_at']));
            $targetLabel = match($b['target_type']) {
                'all'       => 'Everyone',
                'teachers'  => 'Teachers',
                'class'     => 'Class',
                'semester'  => 'Semester',
                'affiliates'=> 'Affiliates',
                'selected_students' => 'Selected Students',
                'selected_parents'  => 'Selected Parents',
                'selected_teachers' => 'Selected Teachers',
                'event'     => 'Event Participants',
                'product'   => 'School Resource Assignees',
                default     => ucfirst($b['target_type']),
            };
        ?>
        <div class="bc-item">
            <div class="bc-item-hd">
                <div>
                    <div class="bc-item-title"><?= esc($b['title']) ?><span class="bc-target"><?= $targetLabel ?></span></div>
                    <div class="bc-item-meta">Sent by <?= esc($senderName) ?> &middot; <?= $sentAt ?></div>
                </div>
            </div>
            <div class="bc-item-body"><?= nl2br(esc($b['body'])) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
function toggleTargetIds(val) {
    // Each picker only exists when its group is available to this user, hence
    // the null checks rather than assuming the element is there.
    const show = (id, on) => { const el = document.getElementById(id); if (el) el.style.display = on ? 'block' : 'none'; };
    show('bcTargetClass',    val === 'class');
    show('bcTargetSemester', val === 'semester');
    show('bcTargetEvent',    val === 'event');
    show('bcTargetProduct',  val === 'product');
}
</script>
<?php $this->endSection() ?>
