<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<style>
:root {
    --cl-purple: #0ea5e9;
    --cl-purple-lt: #e0f2fe;
    --cl-blue:   #0ea5e9;
    --cl-green:  #10b981;
    --cl-red:    #ef4444;
    --cl-border: #e4e8f0;
    --cl-radius: 16px;
    --cl-card:   #ffffff;
}

/* ── Page layout ── */
.cl-root { padding: 4px 0 48px; }
.cl-page-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:22px; flex-wrap:wrap; gap:12px; }
.cl-page-title { font-size:24px; font-weight:900; color:#0d1b2a; margin:0; }
.cl-page-sub   { font-size:15px; color:#8898aa; margin-top:2px; }

/* ── Stat chips ── */
.cl-stats { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:22px; }
.cl-stat {
    background:#fff; border:1px solid var(--cl-border); border-radius:14px;
    padding:12px 20px; display:flex; align-items:center; gap:12px;
    box-shadow:0 2px 8px rgba(0,0,0,.04); min-width:140px;
}
.cl-stat-icon { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.cl-stat-num { font-size:26px; font-weight:900; line-height:1; }
.cl-stat-lbl { font-size:13px; font-weight:700; color:#8898aa; text-transform:uppercase; letter-spacing:.4px; }

/* ── Filter bar ── */
.cl-filter-bar {
    background:#fff; border:1px solid var(--cl-border); border-radius:var(--cl-radius);
    padding:14px 18px; margin-bottom:18px;
    display:flex; align-items:center; gap:10px; flex-wrap:wrap;
    box-shadow:0 2px 8px rgba(0,0,0,.04);
}
.cl-filter-bar select, .cl-filter-bar input { height:36px; border-radius:8px; border:1px solid #dee2e6; font-size:15px; padding:0 10px; }
.cl-filter-bar select { min-width:160px; }
.cl-filter-btn { height:36px; border-radius:8px; font-size:15px; padding:0 16px; font-weight:600; border:none; cursor:pointer; white-space:nowrap; }

/* ── Link cards list ── */
.cl-list { display:flex; flex-direction:column; gap:10px; }
.cl-item {
    background:var(--cl-card); border:1px solid var(--cl-border); border-radius:var(--cl-radius);
    box-shadow:0 2px 10px rgba(0,0,0,.05);
    display:flex; align-items:center; gap:0;
    overflow:hidden; transition:box-shadow .18s, transform .18s;
}
.cl-item:hover { box-shadow:0 6px 24px rgba(0,0,0,.09); transform:translateY(-1px); }
.cl-item.expired { opacity:.75; }

/* Left accent stripe */
.cl-stripe { width:5px; min-height:80px; flex-shrink:0; align-self:stretch; }
.cl-stripe-active   { background:linear-gradient(180deg, #0ea5e9, #0ea5e9); }
.cl-stripe-inactive { background:#d1d5db; }
.cl-stripe-expired  { background:#f87171; }

/* Main body */
.cl-item-body { flex:1; padding:14px 18px; display:flex; align-items:center; gap:16px; flex-wrap:wrap; min-width:0; }

/* Client info */
.cl-client { min-width:160px; flex:2; }
.cl-client-name { font-size:16.5px; font-weight:800; color:#0d1b2a; }
.cl-client-meta { font-size:14px; color:#94a3b8; margin-top:2px; }
.cl-label-badge { display:inline-flex; align-items:center; gap:4px; background:#e0f2fe; color:#0369a1; border-radius:20px; padding:2px 9px; font-size:13px; font-weight:700; margin-top:4px; }

/* Project pill */
.cl-project { min-width:120px; flex:1.5; }
.cl-project-name { font-size:15px; font-weight:700; color:#334155; display:flex; align-items:center; gap:5px; }
.cl-project-name i { color:#0369a1; }

/* URL area */
.cl-url-wrap { flex:3; min-width:200px; }
.cl-url-box {
    background:#f8fafd; border:1px solid #bae6fd; border-radius:9px;
    padding:7px 12px; display:flex; align-items:center; gap:8px;
}
.cl-url-text { font-family:monospace; font-size:13.5px; color:#075985; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; flex:1; min-width:0; }
.cl-url-btn { background:none; border:none; cursor:pointer; color:#0369a1; padding:0 4px; font-size:17px; flex-shrink:0; transition:color .15s; }
.cl-url-btn:hover { color:#0c4a6e; }

/* Expiry */
.cl-expiry { min-width:90px; text-align:center; }
.cl-expiry-date { font-size:14.5px; font-weight:600; color:#475569; }
.cl-expiry-lbl  { font-size:12.5px; color:#94a3b8; }
.cl-badge-expired  { background:#fef2f2; color:#dc2626; border-radius:20px; padding:2px 9px; font-size:13px; font-weight:700; }
.cl-badge-noexpiry { background:#f1f5f9; color:#94a3b8; border-radius:20px; padding:2px 9px; font-size:13px; }

/* Submissions bubble */
.cl-subs-bubble {
    min-width:56px; text-align:center;
}
.cl-subs-num {
    display:inline-flex; align-items:center; justify-content:center;
    width:36px; height:36px; border-radius:50%;
    font-size:16px; font-weight:900;
    background:#e0f2fe; color:#0369a1;
    text-decoration:none; transition:background .15s;
}
.cl-subs-num:hover { background:#bae6fd; color:#0c4a6e; }
.cl-subs-num.zero  { background:#f1f5f9; color:#cbd5e1; cursor:default; }
.cl-subs-lbl { font-size:12px; color:#94a3b8; margin-top:2px; }

/* Toggle */
.cl-toggle-wrap { text-align:center; min-width:54px; }
.cl-toggle { position:relative; display:inline-block; width:42px; height:22px; }
.cl-toggle input { opacity:0; width:0; height:0; }
.cl-toggle-slider {
    position:absolute; cursor:pointer; inset:0; border-radius:22px;
    background:#d1d5db; transition:.2s;
}
.cl-toggle-slider::before {
    content:''; position:absolute; width:16px; height:16px; border-radius:50%;
    background:#fff; left:3px; top:3px; transition:.2s;
    box-shadow:0 1px 4px rgba(0,0,0,.2);
}
.cl-toggle input:checked + .cl-toggle-slider { background:var(--cl-purple); }
.cl-toggle input:checked + .cl-toggle-slider::before { transform:translateX(20px); }

/* Action buttons */
.cl-actions { display:flex; gap:6px; padding:14px 16px 14px 0; flex-shrink:0; }
.cl-action-btn {
    width:32px; height:32px; border-radius:9px; border:none; cursor:pointer;
    display:flex; align-items:center; justify-content:center; font-size:16px;
    transition:all .15s;
}
.cl-action-btn:hover { transform:scale(1.08); }
.btn-view   { background:#e0f2fe; color:#0369a1; }
.btn-view:hover   { background:#bae6fd; }
.btn-delete { background:#fef2f2; color:#dc2626; }
.btn-delete:hover { background:#fee2e2; }

/* Empty state */
.cl-empty { background:#fff; border:1px solid var(--cl-border); border-radius:var(--cl-radius); text-align:center; padding:56px 32px; box-shadow:0 2px 10px rgba(0,0,0,.04); }
.cl-empty i { font-size:calc(3rem + 2px); opacity:.25; display:block; margin-bottom:12px; }

/* Modal */
#generateModal .modal-content { border-radius:20px; border:none; box-shadow:0 24px 64px rgba(0,0,0,.16); overflow:hidden; }
#generateModal .modal-header  { background:var(--accent-grad); padding:20px 24px; border:none; }
#generateModal .modal-title   { color:#fff; font-weight:800; font-size:17px; }
#generateModal .btn-close     { filter:brightness(0) invert(1); }
#generateModal .modal-body    { padding:24px; }
#generateModal .form-label    { font-size:14.5px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#475569; }
#generateModal .form-control,
#generateModal .form-select   { border-radius:9px; border:1.5px solid #e2e8f0; font-size:15.5px; padding:9px 12px; transition:border-color .15s; }
#generateModal .form-control:focus,
#generateModal .form-select:focus { border-color:#0ea5e9; box-shadow:0 0 0 3px rgba(14, 165, 233,.1); }
#generateModal .modal-footer  { padding:16px 24px; background:#f8faff; border-top:1px solid #e0f2fe; }

.generated-box { background:linear-gradient(135deg,#f8fafc,#e0f2fe); border:1.5px solid #7dd3fc; border-radius:12px; padding:16px; }
.generated-box input { font-size:14px; background:#fff; border-radius:8px; border:1px solid #bae6fd; }
</style>

<div class="cl-root">

    <!-- Page Header -->
    <div class="cl-page-head">
        <div>
            <h4 class="cl-page-title"><i class="ri-links-line me-2" style="color:#0369a1;"></i>Client Submission Links</h4>
            <p class="cl-page-sub">Generate secure submission links for clients to send task requests directly</p>
        </div>
        <button class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold"
                data-bs-toggle="modal" data-bs-target="#generateModal"
                style="background:var(--accent-grad);border:none;">
            <i class="ri-add-line me-1"></i> Generate New Link
        </button>
    </div>

    <?php if (session()->get('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3">
            <i class="ri-checkbox-circle-line me-2"></i><?= session()->get('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->get('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3">
            <i class="ri-error-warning-line me-2"></i><?= session()->get('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php
        $totalLinks  = count($links);
        $activeLinks = count(array_filter($links, fn($l) => $l['is_active']));
        $totalSubs   = array_sum(array_column($links, 'submission_count'));
        $expiredLinks = count(array_filter($links, fn($l) => $l['expires_at'] && strtotime($l['expires_at']) < time()));
    ?>

    <!-- Stats -->
    <div class="cl-stats">
        <div class="cl-stat">
            <div class="cl-stat-icon" style="background:#e0f2fe;">
                <i class="ri-links-line" style="color:#0369a1;"></i>
            </div>
            <div>
                <div class="cl-stat-num" style="color:#0369a1;"><?= $totalLinks ?></div>
                <div class="cl-stat-lbl">Total Links</div>
            </div>
        </div>
        <div class="cl-stat">
            <div class="cl-stat-icon" style="background:#dcfce7;">
                <i class="ri-checkbox-circle-line" style="color:#16a34a;"></i>
            </div>
            <div>
                <div class="cl-stat-num" style="color:#16a34a;"><?= $activeLinks ?></div>
                <div class="cl-stat-lbl">Active</div>
            </div>
        </div>
        <div class="cl-stat">
            <div class="cl-stat-icon" style="background:#e0f2fe;">
                <i class="ri-inbox-archive-line" style="color:#0369a1;"></i>
            </div>
            <div>
                <div class="cl-stat-num" style="color:#0369a1;"><?= $totalSubs ?></div>
                <div class="cl-stat-lbl">Submissions</div>
            </div>
        </div>
        <?php if ($expiredLinks > 0): ?>
        <div class="cl-stat">
            <div class="cl-stat-icon" style="background:#fef2f2;">
                <i class="ri-time-line" style="color:#dc2626;"></i>
            </div>
            <div>
                <div class="cl-stat-num" style="color:#dc2626;"><?= $expiredLinks ?></div>
                <div class="cl-stat-lbl">Expired</div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Filter bar -->
    <div class="cl-filter-bar">
        <i class="ri-filter-3-line text-muted"></i>
        <form method="get" class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
            <select name="project_id" class="cl-filter-bar select">
                <option value="">All Projects</option>
                <?php foreach ($projects as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= ($filters['project_id'] == $p['id']) ? 'selected' : '' ?>>
                        <?= esc($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="is_active">
                <option value="">All Status</option>
                <option value="1" <?= ($filters['is_active'] === '1') ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= ($filters['is_active'] === '0') ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button class="cl-filter-btn" type="submit" style="background:#0d1b2a;color:#fff;">
                <i class="ri-search-line me-1"></i>Filter
            </button>
            <a href="<?= base_url('admin/client-links') ?>" class="cl-filter-btn text-decoration-none"
               style="background:#f1f5f9;color:#475569;display:inline-flex;align-items:center;">
                <i class="ri-refresh-line me-1"></i>Reset
            </a>
        </form>
        <span class="text-muted ms-auto" style="font-size:14px;white-space:nowrap;"><?= $totalLinks ?> link<?= $totalLinks !== 1 ? 's' : '' ?></span>
    </div>

    <!-- Links list -->
    <?php if (empty($links)): ?>
    <div class="cl-empty">
        <i class="ri-link-unlink-line"></i>
        <h5 class="fw-bold">No Client Links Yet</h5>
        <p class="text-muted mb-4">Generate a secure link and share it with your client so they can submit task requests directly.</p>
        <button class="btn btn-primary rounded-pill px-5" data-bs-toggle="modal" data-bs-target="#generateModal"
                style="background:var(--accent-grad);border:none;">
            <i class="ri-add-line me-1"></i> Generate First Link
        </button>
    </div>
    <?php else: ?>
    <div class="cl-list">
        <?php foreach ($links as $link):
            $publicUrl  = base_url("work-request/{$link['token']}");
            $isExpired  = $link['expires_at'] && strtotime($link['expires_at']) < time();
            $isActive   = $link['is_active'] && !$isExpired;
            $stripeClass = $isExpired ? 'cl-stripe-expired' : ($link['is_active'] ? 'cl-stripe-active' : 'cl-stripe-inactive');
        ?>
        <div class="cl-item <?= $isExpired ? 'expired' : '' ?>">

            <!-- Accent stripe -->
            <div class="cl-stripe <?= $stripeClass ?>"></div>

            <!-- Body -->
            <div class="cl-item-body">

                <!-- Client info -->
                <div class="cl-client">
                    <div class="cl-client-name"><?= esc($link['client_name']) ?></div>
                    <?php if ($link['client_email']): ?>
                        <div class="cl-client-meta"><i class="ri-mail-line me-1"></i><?= esc($link['client_email']) ?></div>
                    <?php endif; ?>
                    <?php if ($link['label']): ?>
                        <div class="cl-label-badge mt-1"><i class="ri-price-tag-3-line"></i><?= esc($link['label']) ?></div>
                    <?php endif; ?>
                    <div style="margin-top:5px;">
                        <span style="font-size:13px;color:#94a3b8;">
                            <i class="ri-calendar-line me-1"></i><?= date('d M Y', strtotime($link['created_at'])) ?>
                        </span>
                    </div>
                </div>

                <!-- Project -->
                <div class="cl-project">
                    <div class="cl-project-name"><i class="ri-folder-3-line"></i><?= esc($link['project_name']) ?></div>
                </div>

                <!-- URL -->
                <div class="cl-url-wrap">
                    <div class="cl-url-box">
                        <i class="ri-link-m" style="color:#0369a1;font-size:16px;flex-shrink:0;"></i>
                        <span class="cl-url-text" title="<?= esc($publicUrl) ?>"><?= esc($publicUrl) ?></span>
                        <button class="cl-url-btn copy-url-btn" data-url="<?= esc($publicUrl) ?>" title="Copy link">
                            <i class="ri-file-copy-line"></i>
                        </button>
                        <a href="<?= esc($publicUrl) ?>" target="_blank" class="cl-url-btn" title="Open in new tab">
                            <i class="ri-external-link-line"></i>
                        </a>
                    </div>
                </div>

                <!-- Expiry -->
                <div class="cl-expiry">
                    <?php if ($isExpired): ?>
                        <div class="cl-badge-expired"><i class="ri-time-line me-1"></i>Expired</div>
                        <div class="cl-expiry-date mt-1" style="color:#dc2626;font-size:13.5px;"><?= date('d M Y', strtotime($link['expires_at'])) ?></div>
                    <?php elseif ($link['expires_at']): ?>
                        <div class="cl-expiry-date"><?= date('d M Y', strtotime($link['expires_at'])) ?></div>
                        <div class="cl-expiry-lbl">Expires</div>
                    <?php else: ?>
                        <div class="cl-badge-noexpiry">No expiry</div>
                    <?php endif; ?>
                </div>

                <!-- Submissions bubble -->
                <div class="cl-subs-bubble">
                    <?php if ($link['submission_count'] > 0): ?>
                        <a href="<?= base_url("admin/client-links/{$link['id']}/submissions") ?>"
                           class="cl-subs-num" title="View submissions">
                            <?= $link['submission_count'] ?>
                        </a>
                    <?php else: ?>
                        <span class="cl-subs-num zero">0</span>
                    <?php endif; ?>
                    <div class="cl-subs-lbl">Requests</div>
                </div>

                <!-- Toggle -->
                <div class="cl-toggle-wrap">
                    <label class="cl-toggle">
                        <input type="checkbox" class="toggle-link" data-id="<?= $link['id'] ?>"
                               <?= $link['is_active'] ? 'checked' : '' ?>
                               <?= $isExpired ? 'disabled' : '' ?>>
                        <span class="cl-toggle-slider"></span>
                    </label>
                    <div class="cl-expiry-lbl"><?= $isExpired ? 'Expired' : ($link['is_active'] ? 'Active' : 'Off') ?></div>
                </div>

            </div>

            <!-- Action buttons -->
            <div class="cl-actions">
                <?php if ($link['submission_count'] > 0): ?>
                <a href="<?= base_url("admin/client-links/{$link['id']}/submissions") ?>"
                   class="cl-action-btn btn-view" title="View submissions">
                    <i class="ri-eye-line"></i>
                </a>
                <?php endif; ?>
                <a href="<?= base_url("admin/client-links/delete/{$link['id']}") ?>"
                   class="cl-action-btn btn-delete"
                   onclick="return confirm('Delete this link?\n\nExisting submissions will remain in the Work Pool.')"
                   title="Delete">
                    <i class="ri-delete-bin-line"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<!-- ══ Generate Link Modal ════════════════════════════════════════════════════ -->
<div class="modal fade" id="generateModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="ri-link-m me-2"></i>Generate Client Submission Link
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="generateAlert" class="d-none mb-3"></div>

                <form id="generateForm">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Project <span class="text-danger">*</span></label>
                            <select name="project_id" class="form-select" required>
                                <option value="">— Select Project —</option>
                                <?php foreach ($projects as $p): ?>
                                    <option value="<?= $p['id'] ?>"><?= esc($p['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Client Name <span class="text-danger">*</span></label>
                            <input type="text" name="client_name" class="form-control" placeholder="e.g. Acme Corp" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Client Email <span style="color:#94a3b8;font-weight:400;text-transform:none;">(optional)</span></label>
                            <input type="email" name="client_email" class="form-control" placeholder="client@example.com">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Internal Label <span style="color:#94a3b8;font-weight:400;text-transform:none;">(optional)</span></label>
                            <input type="text" name="label" class="form-control" placeholder="e.g. Q2 Feature Requests">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Expires On <span style="color:#94a3b8;font-weight:400;text-transform:none;">(optional)</span></label>
                            <input type="date" name="expires_at" class="form-control" min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                        </div>
                    </div>
                </form>

                <!-- Generated URL -->
                <div id="generatedUrlBox" class="d-none mt-4">
                    <div class="generated-box">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="ri-checkbox-circle-fill text-success fs-16"></i>
                            <span class="fw-bold" style="color:#075985;font-size:15.5px;">Link generated! Share this with the client.</span>
                        </div>
                        <div class="input-group">
                            <input type="text" id="generatedUrl" class="form-control" readonly>
                            <button class="btn btn-outline-secondary" id="copyGeneratedUrl" type="button" style="border-radius:0 8px 8px 0;">
                                <i class="ri-file-copy-line"></i> Copy
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" id="generateModalFooter">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn rounded-pill px-5 fw-bold" id="generateBtn"
                        style="background:var(--accent-grad);color:#fff;border:none;">
                    <i class="ri-flashlight-line me-1"></i> Generate
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast -->
<div id="clToast" style="position:fixed;top:20px;right:20px;z-index:9999;min-width:280px;"></div>

<script>
(function () {
    var BASE = '<?= base_url('admin/client-links/') ?>';

    // Copy URL buttons in list
    document.querySelectorAll('.copy-url-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url  = this.dataset.url;
            var icon = this.querySelector('i');
            navigator.clipboard.writeText(url).then(function () {
                icon.className = 'ri-check-line';
                icon.parentElement.style.color = '#16a34a';
                setTimeout(function () {
                    icon.className = 'ri-file-copy-line';
                    icon.parentElement.style.color = '';
                }, 1600);
            });
        });
    });

    // Toggle on/off
    document.querySelectorAll('.toggle-link').forEach(function (chk) {
        chk.addEventListener('change', function () {
            var self = this;
            fetch(BASE + 'toggle/' + this.dataset.id, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.success) { self.checked = !self.checked; toast('error', 'Failed to update status.'); }
            });
        });
    });

    // Generate button
    document.getElementById('generateBtn').addEventListener('click', function () {
        var form   = document.getElementById('generateForm');
        var alertEl = document.getElementById('generateAlert');
        var urlBox  = document.getElementById('generatedUrlBox');
        var fd      = new FormData(form);
        var btn     = this;

        alertEl.className = 'd-none';
        urlBox.classList.add('d-none');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Generating…';

        fetch(BASE + 'store', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            btn.disabled = false;
            btn.innerHTML = '<i class="ri-flashlight-line me-1"></i> Generate';

            if (data.success) {
                document.getElementById('generatedUrl').value = data.url;
                urlBox.classList.remove('d-none');
                document.getElementById('generateModalFooter').innerHTML =
                    '<button type="button" class="btn btn-success rounded-pill px-5 fw-bold" data-bs-dismiss="modal" onclick="location.reload()">' +
                    '<i class="ri-check-line me-1"></i> Done — Refresh</button>';
            } else {
                alertEl.className = 'alert alert-danger rounded-3 border-0 mb-3';
                alertEl.innerHTML = '<i class="ri-error-warning-line me-1"></i>' + (data.message || 'An error occurred.');
            }
        })
        .catch(function () {
            btn.disabled = false;
            btn.innerHTML = '<i class="ri-flashlight-line me-1"></i> Generate';
            alertEl.className = 'alert alert-danger rounded-3 border-0 mb-3';
            alertEl.textContent = 'Network error. Please try again.';
        });
    });

    // Copy generated URL
    document.getElementById('copyGeneratedUrl').addEventListener('click', function () {
        var val = document.getElementById('generatedUrl').value;
        var btn = this;
        navigator.clipboard.writeText(val).then(function () {
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="ri-check-line"></i> Copied!';
            btn.classList.add('btn-success');
            btn.classList.remove('btn-outline-secondary');
            setTimeout(function () {
                btn.innerHTML = orig;
                btn.classList.remove('btn-success');
                btn.classList.add('btn-outline-secondary');
            }, 2000);
        });
    });

    function toast(type, text) {
        var c = document.getElementById('clToast');
        var t = document.createElement('div');
        t.style.cssText = 'border-radius:12px;padding:13px 18px;font-size:15px;font-weight:500;box-shadow:0 4px 20px rgba(0,0,0,.12);display:flex;align-items:center;gap:8px;margin-bottom:8px;';
        t.style.background = type === 'success' ? '#f0fdf4' : '#fef2f2';
        t.style.borderLeft = '4px solid ' + (type === 'success' ? '#10b981' : '#ef4444');
        t.style.color      = type === 'success' ? '#065f46' : '#7f1d1d';
        t.innerHTML = (type === 'success' ? '<i class="ri-checkbox-circle-line"></i> ' : '<i class="ri-error-warning-line"></i> ') + text;
        c.appendChild(t);
        setTimeout(function () { t.style.transition='opacity .4s';t.style.opacity='0'; setTimeout(function(){t.remove();},450); }, 3000);
    }
})();
</script>

<?= $this->endSection() ?>
