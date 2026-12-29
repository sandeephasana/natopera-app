<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Request — <?= esc($task['tracking_id']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css">
    <style>
        body { background: #f0f4f8; min-height: 100vh; }
        .track-card { border: none; border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .track-header { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); border-radius: 16px 16px 0 0; padding: 24px 28px; color: #fff; }
        .status-timeline { position: relative; padding-left: 28px; }
        .status-timeline::before { content: ''; position: absolute; left: 9px; top: 8px; bottom: 8px; width: 2px; background: #e9ecef; }
        .timeline-item { position: relative; padding: 10px 0 10px 16px; }
        .timeline-dot { position: absolute; left: -20px; top: 14px; width: 16px; height: 16px; border-radius: 50%; border: 2px solid #dee2e6; background: #fff; }
        .timeline-dot.active { background: #0d6efd; border-color: #0d6efd; }
        .timeline-dot.done   { background: #198754; border-color: #198754; }
        .info-label { font-size: calc(.72rem + 2px); font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #6c757d; }
    </style>
</head>
<body>

<?php
$statusSteps = [
    'pending'     => ['label' => 'Received',      'icon' => 'ri-inbox-line',         'color' => 'warning'],
    'assigned'    => ['label' => 'Assigned',       'icon' => 'ri-user-add-line',      'color' => 'info'],
    'in_progress' => ['label' => 'In Progress',    'icon' => 'ri-loader-4-line',      'color' => 'primary'],
    'completed'   => ['label' => 'Completed',      'icon' => 'ri-checkbox-circle-line','color' => 'success'],
];
$currentStatus = $task['assignment_status'];
$statusOrder   = array_keys($statusSteps);
$currentIndex  = array_search($currentStatus, $statusOrder);
?>

<div class="container py-4 py-md-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-7">
            <div class="track-card card mb-3">
                <div class="track-header">
                    <div class="d-flex align-items-start justify-content-between flex-wrap gap-2">
                        <div>
                            <div style="font-size:calc(.75rem + 2px);opacity:.7;letter-spacing:.08em;text-transform:uppercase;margin-bottom:4px;">Task Request Tracker</div>
                            <h4 class="mb-1 fw-bold"><?= esc($task['title']) ?></h4>
                            <div style="opacity:.85;font-size:calc(.9rem + 2px);"><?= esc($task['project_name']) ?></div>
                        </div>
                        <?php $cs = $statusSteps[$currentStatus] ?? $statusSteps['pending']; ?>
                        <span class="badge bg-<?= $cs['color'] ?> fs-6 align-self-start">
                            <i class="<?= $cs['icon'] ?> me-1"></i><?= $cs['label'] ?>
                        </span>
                    </div>
                </div>

                <div class="card-body p-4">

                    <!-- Status progress bar -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between mb-2">
                            <?php foreach ($statusSteps as $sKey => $sInfo): ?>
                            <?php $idx = array_search($sKey, $statusOrder); ?>
                            <div class="text-center flex-fill">
                                <div class="d-flex flex-column align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center mb-1"
                                         style="width:32px;height:32px;
                                                background:<?= ($idx <= $currentIndex) ? '#0d6efd' : '#dee2e6' ?>;
                                                color:<?= ($idx <= $currentIndex) ? '#fff' : '#adb5bd' ?>;">
                                        <i class="<?= $sInfo['icon'] ?> fs-14"></i>
                                    </div>
                                    <small class="<?= ($idx <= $currentIndex) ? 'fw-semibold text-primary' : 'text-muted' ?>" style="font-size:calc(.7rem + 2px);">
                                        <?= $sInfo['label'] ?>
                                    </small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="progress" style="height:4px;">
                            <div class="progress-bar bg-primary" style="width:<?= (($currentIndex + 1) / count($statusSteps)) * 100 ?>%"></div>
                        </div>
                    </div>

                    <hr>

                    <!-- Task details -->
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <div class="info-label">Tracking ID</div>
                            <code class="small"><?= esc($task['tracking_id']) ?></code>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label">Submitted On</div>
                            <div><?= date('d M Y, H:i', strtotime($task['created_at'])) ?></div>
                        </div>
                        <?php if (!empty($task['priority'])): ?>
                        <div class="col-sm-6">
                            <div class="info-label">Priority</div>
                            <?php $pc = ['low' => 'secondary', 'medium' => 'primary', 'high' => 'warning', 'critical' => 'danger']; ?>
                            <span class="badge bg-<?= $pc[$task['priority']] ?? 'secondary' ?>"><?= ucfirst($task['priority']) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($task['deadline']): ?>
                        <div class="col-sm-6">
                            <div class="info-label">Requested Deadline</div>
                            <div><?= date('d M Y', strtotime($task['deadline'])) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($task['submitted_by']): ?>
                        <div class="col-sm-6">
                            <div class="info-label">Submitted By</div>
                            <div><?= esc($task['submitted_by']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($task['description']): ?>
                    <div class="mb-3">
                        <div class="info-label mb-1">Description</div>
                        <p class="text-muted mb-0" style="font-size:calc(.9rem + 2px);"><?= nl2br(esc($task['description'])) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ($task['reference_url']): ?>
                    <div class="mb-3">
                        <div class="info-label mb-1">Reference</div>
                        <a href="<?= esc($task['reference_url']) ?>" target="_blank" rel="noopener" class="small">
                            <i class="ri-links-line me-1"></i><?= esc($task['reference_url']) ?>
                        </a>
                    </div>
                    <?php endif; ?>

                    <?php if ($task['attachment']): ?>
                    <div class="mb-3">
                        <div class="info-label mb-1">Attachment</div>
                        <a href="<?= base_url($task['attachment']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ri-download-line me-1"></i> Download File
                        </a>
                    </div>
                    <?php endif; ?>

                    <!-- Assigned employee (only show if relevant) -->
                    <?php if (in_array($currentStatus, ['assigned', 'in_progress', 'completed']) && $task['assigned_emp_name']): ?>
                    <div class="alert alert-info-subtle border border-info-subtle rounded-2 py-2 px-3 mb-0">
                        <i class="ri-user-3-line me-1 text-info"></i>
                        <small>Assigned to: <strong><?= esc($task['assigned_emp_name']) ?></strong></small>
                    </div>
                    <?php endif; ?>

                </div>
            </div>

            <p class="text-center text-muted small">
                Track updates for request <code><?= esc(substr($task['tracking_id'], 0, 16)) ?>…</code>
            </p>
        </div>
    </div>
</div>

</body>
</html>
