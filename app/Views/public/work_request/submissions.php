<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Submissions — <?= esc($link['project_name']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css">
    <style>
        body { background: #f0f4f8; min-height: 100vh; }
        .top-bar { background: linear-gradient(135deg,#111111,#2b2f36); color: #fff; padding: 20px 0; }
        .top-bar h1 { font-size: calc(1.25rem + 2px); font-weight: 700; margin: 0; }
        .top-bar p  { font-size: calc(.85rem + 2px); opacity: .85; margin: 4px 0 0; }
        .list-table { background: #fff; border-radius: 14px; box-shadow: 0 2px 16px rgba(0,0,0,.07); overflow: hidden; }
        .list-table table { margin: 0; }
        .list-table thead th { background: #f8f9fa; font-size: calc(.72rem + 2px); font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #6c757d; border-bottom: 2px solid #e9ecef; padding: 12px 16px; white-space: nowrap; }
        .list-table tbody td { padding: 14px 16px; vertical-align: middle; border-color: #f1f3f5; }
        .list-table tbody tr:last-child td { border-bottom: none; }
        .list-table tbody tr:hover { background: #f8f9fb; }
        .status-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: calc(.73rem + 2px); font-weight: 600; white-space: nowrap; }
        .status-pill .dot { width: 7px; height: 7px; border-radius: 50%; }
        .pill-pending     { background: #fef3c7; color: #92400e; }
        .pill-assigned    { background: #cffafe; color: #155e75; }
        .pill-in_progress { background: #dbeafe; color: #1e40af; }
        .pill-completed   { background: #d1fae5; color: #065f46; }
        .dot-pending     { background: #f59e0b; }
        .dot-assigned    { background: #06b6d4; }
        .dot-in_progress { background: #3b82f6; }
        .dot-completed   { background: #10b981; }
        .title-col { max-width: 260px; }
        .title-col .task-title { font-weight: 600; font-size: calc(.9rem + 2px); margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .title-col .task-desc  { font-size: calc(.78rem + 2px); color: #6c757d; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin: 2px 0 0; }
        .pagination { gap: 4px; }
        .pagination .page-link { border-radius: 8px !important; border: 1px solid #dee2e6; color:#1d4ed8; font-size: calc(.85rem + 2px); padding: 6px 12px; }
        .pagination .page-item.active .page-link { background: #2563eb; border-color: #2563eb; color: #fff; }
        .pagination .page-item.disabled .page-link { color: #adb5bd; }
        .pg-monly { display: none !important; }
        @media (max-width: 640px) {
            .pagination { flex-wrap: nowrap; }
            .pagination .pg-far { display: none !important; }
            .pagination .pg-monly { display: list-item !important; }
            .pagination .page-link { min-width: 36px; text-align: center; padding: 6px 8px; white-space: nowrap; }
        }
        .empty-state { padding: 60px 32px; text-align: center; }
        @media (max-width: 767px) {
            .hide-mobile { display: none; }
        }
    </style>
</head>
<body>

<!-- Top bar -->
<div class="top-bar">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h1><i class="ri-list-check-2 me-2"></i>My Submitted Requests</h1>
                <p>Project: <strong><?= esc($link['project_name']) ?></strong>
                   &nbsp;·&nbsp; <?= esc($link['client_name']) ?></p>
            </div>
            <a href="<?= base_url("work-request/{$link['token']}") ?>" class="btn btn-light btn-sm">
                <i class="ri-add-line me-1"></i> New Request
            </a>
        </div>
    </div>
</div>

<div class="container py-4">

    <!-- Summary row -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <span class="text-muted small">
            <?php if ($total > 0): ?>
                Showing <?= (($page - 1) * $perPage) + 1 ?>–<?= min($page * $perPage, $total) ?> of <strong><?= $total ?></strong> request<?= $total !== 1 ? 's' : '' ?>
            <?php else: ?>
                No requests yet
            <?php endif; ?>
        </span>
        <?php if ($pages > 1): ?>
        <span class="text-muted small">Page <?= $page ?> of <?= $pages ?></span>
        <?php endif; ?>
    </div>

    <div class="list-table">
        <?php if (empty($submissions)): ?>
            <div class="empty-state">
                <i class="ri-inbox-line text-muted" style="font-size: calc(3rem + 2px);"></i>
                <h5 class="mt-3 fw-bold">No submissions yet</h5>
                <p class="text-muted mb-4">You haven't submitted any task requests through this link.</p>
                <a href="<?= base_url("work-request/{$link['token']}") ?>" class="btn btn-primary">
                    <i class="ri-add-line me-1"></i> Submit Your First Request
                </a>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:36px">#</th>
                        <th>Task</th>
                        <th class="hide-mobile">Submitted</th>
                        <th class="hide-mobile">Deadline</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $statusLabels = [
                    'pending'     => 'Pending Review',
                    'assigned'    => 'Assigned',
                    'in_progress' => 'In Progress',
                    'completed'   => 'Completed',
                ];
                $offset = ($page - 1) * $perPage;
                foreach ($submissions as $i => $s):
                    $status = $s['assignment_status'];
                ?>
                <tr>
                    <td class="text-muted small ps-3"><?= $offset + $i + 1 ?></td>

                    <td class="title-col">
                        <p class="task-title"><?= esc($s['title']) ?></p>
                        <?php if ($s['description']): ?>
                            <p class="task-desc"><?= esc(mb_strimwidth($s['description'], 0, 70, '…')) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($s['priority'])): ?>
                            <?php $pc = ['low'=>'secondary','medium'=>'primary','high'=>'warning','critical'=>'danger']; ?>
                            <span class="badge bg-<?= $pc[$s['priority']] ?? 'secondary' ?> bg-opacity-10 text-<?= $pc[$s['priority']] ?? 'secondary' ?> mt-1" style="font-size:calc(.68rem + 2px);">
                                <?= ucfirst($s['priority']) ?>
                            </span>
                        <?php endif; ?>
                    </td>

                    <td class="hide-mobile">
                        <span class="small text-muted"><?= date('d M Y', strtotime($s['created_at'])) ?></span>
                        <div class="small text-muted" style="font-size:calc(.72rem + 2px);"><?= date('H:i', strtotime($s['created_at'])) ?></div>
                    </td>

                    <td class="hide-mobile">
                        <?php if ($s['deadline']): ?>
                            <?php $overdue = $s['assignment_status'] !== 'completed' && strtotime($s['deadline']) < time(); ?>
                            <span class="small <?= $overdue ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                <?= date('d M Y', strtotime($s['deadline'])) ?>
                            </span>
                            <?php if ($overdue): ?>
                                <div style="font-size:calc(.68rem + 2px);" class="text-danger">Overdue</div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <span class="status-pill pill-<?= $status ?>">
                            <span class="dot dot-<?= $status ?>"></span>
                            <?= $statusLabels[$status] ?? ucfirst($status) ?>
                        </span>
                    </td>

                    <td class="text-end pe-3">
                        <a href="<?= base_url("track-task/{$s['tracking_id']}") ?>"
                           class="btn btn-sm btn-outline-primary">
                            <i class="ri-search-line me-1"></i><span class="hide-mobile">Track</span>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <div class="d-flex justify-content-center py-3 border-top">
            <nav>
                <ul class="pagination mb-0">
                    <!-- Prev -->
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page - 1 ?>">
                            <i class="ri-arrow-left-s-line"></i>
                        </a>
                    </li>

                    <?php
                    $start = max(1, $page - 2);
                    $end   = min($pages, $page + 2);
                    if ($start > 1): ?>
                        <li class="page-item"><a class="page-link" href="?page=1">1</a></li>
                        <?php if ($start > 2): ?>
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($start === 2 && $page >= 4): ?><li class="page-item disabled pg-monly"><span class="page-link">…</span></li><?php endif; ?>
                    <?php for ($p = $start; $p <= $end; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?><?= abs($p - $page) > 1 && $p !== 1 && $p !== $pages ? ' pg-far' : '' ?>">
                            <a class="page-link" href="?page=<?= $p ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <?php if ($end === $pages - 1 && $page <= $pages - 3): ?><li class="page-item disabled pg-monly"><span class="page-link">…</span></li><?php endif; ?>

                    <?php if ($end < $pages): ?>
                        <?php if ($end < $pages - 1): ?>
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                        <?php endif; ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $pages ?>"><?= $pages ?></a></li>
                    <?php endif; ?>

                    <!-- Next -->
                    <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page + 1 ?>">
                            <i class="ri-arrow-right-s-line"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div>

</div>
</body>
</html>
