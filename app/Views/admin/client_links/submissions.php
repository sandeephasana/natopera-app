<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<style>
    .link-details-card {
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        border: 1px solid #e9ecef;
        border-radius: 0.75rem;
        background: #fff;
        overflow: hidden;
    }
    .link-details-header {
        background: linear-gradient(135deg, #0d1b2a, #0f3460);
        padding: 1.15rem 1.5rem;
        color: #fff;
    }
    .detail-item {
        padding: 1.15rem 1.5rem;
        border-bottom: 1px solid #f0f4f8;
    }
    .detail-item:last-child {
        border-bottom: none;
    }
    .detail-label {
        font-size: calc(0.72rem + 2px);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #6c757d;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }
    .detail-value {
        font-size: calc(0.95rem + 2px);
        font-weight: 600;
        color: #1f2937;
    }
    
    /* URL Share Container */
    .url-share-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        padding: 0.85rem;
    }
    .url-input-group {
        display: flex;
        border: 1px solid #cbd5e1;
        border-radius: 0.375rem;
        overflow: hidden;
        background: #fff;
    }
    .url-input-group code {
        flex-grow: 1;
        padding: 0.5rem 0.75rem;
        background: #fff;
        border: none;
        color: #0f3460;
        font-family: monospace;
        font-size: calc(0.82rem + 2px);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        align-self: center;
    }
    .url-copy-btn {
        background: #0f3460;
        color: #fff;
        border: none;
        padding: 0.5rem 1.25rem;
        font-size: calc(0.82rem + 2px);
        font-weight: 600;
        transition: all 0.15s ease-in-out;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .url-copy-btn:hover {
        background: #0d1b2a;
        color: #fff;
    }

    /* Stat Card */
    .submissions-stat-card {
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        border: 1px solid #e9ecef;
        border-radius: 0.75rem;
        background: #fff;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 1.75rem;
        position: relative;
    }
    .stat-number {
        font-size: calc(3.5rem + 2px);
        font-weight: 800;
        color: #0f3460;
        line-height: 1;
    }
    .stat-label {
        font-size: calc(0.78rem + 2px);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #6c757d;
        font-weight: 700;
        margin-top: 0.65rem;
    }
    .stat-icon {
        position: absolute;
        top: 1rem;
        right: 1.25rem;
        font-size: calc(1.6rem + 2px);
        color: #cbd5e1;
    }

    /* Table styles */
    .submissions-table-card {
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        border: 1px solid #e9ecef;
        border-radius: 0.75rem;
        overflow: hidden;
    }
    .submissions-table-card .card-header {
        background: #fff;
        border-bottom: 2px solid #f0f4f8;
        padding: 1.25rem 1.5rem;
    }
    .table-submissions thead th {
        background: #f8fafc;
        font-size: calc(0.75rem + 2px);
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #475569;
        border-bottom: 2px solid #e2e8f0;
        padding: 1rem;
    }
    .table-submissions tbody td {
        padding: 1rem;
        border-bottom: 1px solid #f0f4f8;
        vertical-align: middle;
    }
    .table-submissions tbody tr:hover {
        background-color: #f8fafc;
    }
</style>

<div class="container-fluid mt-3">

    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= base_url('admin/client-links') ?>">Client Links</a></li>
                        <li class="breadcrumb-item active">Submissions</li>
                    </ol>
                </div>
                <h4 class="ds-page-title text-dark fw-bold">Submissions — <?= esc($link['client_name']) ?></h4>
            </div>
        </div>
    </div>

    <!-- Link info and stats row -->
    <div class="row g-3 mb-4">
        <!-- Left: Link Details -->
        <div class="col-lg-8">
            <div class="link-details-card h-100">
                <div class="link-details-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-semibold text-white">
                        <i class="ri-information-line me-2 opacity-75"></i>Link Information
                    </h5>
                    <span class="ds-badge bg-<?= $link['is_active'] ? 'success' : 'secondary' ?> px-2.5 py-1.5" style="font-size: calc(0.75rem + 2px); font-weight:600;">
                        <i class="ri-checkbox-blank-circle-fill me-1" style="font-size: 10px;"></i>
                        <?= $link['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="row g-0">
                        <div class="col-md-6 detail-item border-end">
                            <div class="detail-label">Project</div>
                            <div class="detail-value text-dark d-flex align-items-center gap-2">
                                <i class="ri-folder-open-line text-primary"></i>
                                <?= esc($link['project_name']) ?>
                            </div>
                        </div>
                        <div class="col-md-6 detail-item">
                            <div class="detail-label">Client</div>
                            <div class="detail-value text-dark d-flex align-items-center gap-2">
                                <i class="ri-user-follow-line text-info"></i>
                                <?= esc($link['client_name']) ?>
                                <?php if ($link['client_email']): ?>
                                    <span class="text-muted fw-normal" style="font-size: calc(0.8rem + 2px);">(<?= esc($link['client_email']) ?>)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="detail-item bg-light-subtle">
                        <div class="detail-label">Share Submission URL</div>
                        <div class="url-share-box mt-1.5">
                            <div class="url-input-group">
                                <code id="submissionUrlCode"><?= esc(base_url("work-request/{$link['token']}")) ?></code>
                                <button class="url-copy-btn copy-url-btn"
                                        data-url="<?= esc(base_url("work-request/{$link['token']}")) ?>"
                                        title="Copy URL">
                                    <i class="ri-file-copy-line"></i>
                                    <span>Copy URL</span>
                                </button>
                            </div>
                            <div class="form-text text-muted mt-2" style="font-size: calc(0.75rem + 2px);">
                                <i class="ri-information-fill text-info me-1"></i>Share this private URL with the client so they can submit tasks directly.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Stats -->
        <div class="col-lg-4">
            <div class="submissions-stat-card">
                <i class="ri-stack-line stat-icon"></i>
                <div class="stat-number"><?= $link['submission_count'] ?></div>
                <div class="stat-label">Total Submissions</div>
                <div class="mt-4">
                    <a href="<?= base_url('admin/work-pool') ?>" class="btn btn-sm btn-outline-primary px-3 fw-semibold">
                        <i class="ri-eye-line me-1"></i>View in Work Pool
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Submissions table -->
    <div class="ds-card submissions-table-card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="mb-0 fw-semibold text-dark">
                <i class="ri-list-check-2 me-2 text-primary"></i>Submitted Tasks (<?= count($submissions) ?>)
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-submissions mb-0">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Title</th>
                            <th>Submitted By</th>
                            <th>Contact</th>
                            <th>Priority</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Tracking ID</th>
                            <th>Submitted On</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($submissions)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No submissions yet.</td></tr>
                    <?php else: ?>
                        <?php
                        $statusColors = ['pending' => 'warning', 'assigned' => 'info', 'in_progress' => 'primary', 'completed' => 'success'];
                        ?>
                        <?php foreach ($submissions as $i => $s): ?>
                        <tr>
                            <td class="ps-3 fw-semibold text-muted"><?= $i + 1 ?></td>
                            <td>
                                <div class="fw-semibold text-dark" style="font-size: calc(0.9rem + 2px);"><?= esc($s['title']) ?></div>
                                <?php if ($s['description']): ?>
                                    <small class="text-muted"><?= esc(mb_strimwidth($s['description'], 0, 80, '…')) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar-title rounded-circle bg-light text-primary fw-bold" style="width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; font-size: calc(0.75rem + 2px);">
                                        <?= strtoupper(substr($s['submitted_by'] ?? 'C', 0, 1)) ?>
                                    </span>
                                    <span class="fw-medium" style="font-size: calc(0.88rem + 2px);"><?= esc($s['submitted_by'] ?? 'Client') ?></span>
                                </div>
                            </td>
                            <td>
                                <?php if ($s['contact_email']): ?>
                                    <div class="d-flex align-items-center gap-1.5"><i class="ri-mail-line text-muted" style="font-size:calc(0.8rem + 2px);"></i><small class="text-muted"><?= esc($s['contact_email']) ?></small></div>
                                <?php endif; ?>
                                <?php if ($s['contact_phone']): ?>
                                    <div class="d-flex align-items-center gap-1.5"><i class="ri-phone-line text-muted" style="font-size:calc(0.8rem + 2px);"></i><small class="text-muted"><?= esc($s['contact_phone']) ?></small></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $priority = $s['priority'] ?? 'medium';
                                $pc = ['low' => 'secondary', 'medium' => 'primary', 'high' => 'warning', 'critical' => 'danger'];
                                ?>
                                <span class="ds-badge bg-<?= $pc[$priority] ?? 'secondary' ?>"><?= ucfirst($priority) ?></span>
                            </td>
                            <td>
                                <?php if ($s['deadline']): ?>
                                    <span class="text-dark fw-medium" style="font-size: calc(0.85rem + 2px);">
                                        <i class="ri-calendar-todo-line text-primary me-1" style="font-size:calc(0.85rem + 2px);"></i><?= date('d M Y', strtotime($s['deadline'])) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="ds-badge bg-<?= $statusColors[$s['assignment_status']] ?? 'secondary' ?>">
                                    <?= ucwords(str_replace('_', ' ', $s['assignment_status'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($s['tracking_id']): ?>
                                    <a href="<?= base_url("track-task/{$s['tracking_id']}") ?>" target="_blank"
                                       class="font-monospace small text-decoration-none bg-light text-primary px-2 py-1 rounded">
                                        <?= esc(substr($s['tracking_id'], 0, 12)) ?>…
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <i class="ri-time-line me-1" style="font-size: calc(0.8rem + 2px);"></i><?= date('d M Y, H:i', strtotime($s['created_at'])) ?>
                                </small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.copy-url-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        navigator.clipboard.writeText(this.dataset.url).then(() => {
            const labelSpan = this.querySelector('span');
            const iconEl = this.querySelector('i');
            const origText = labelSpan ? labelSpan.textContent : '';
            const origIcon = iconEl ? iconEl.className : '';
            
            if (labelSpan) labelSpan.textContent = 'Copied!';
            if (iconEl) iconEl.className = 'ri-check-line';
            
            setTimeout(() => {
                if (labelSpan) labelSpan.textContent = origText;
                if (iconEl) iconEl.className = origIcon;
            }, 1500);
        });
    });
});
</script>

<?= $this->endSection() ?>
