<?php
$priority = $task['priority'] ?? 'default';

$badgeClass = match($priority) {
    'high'   => 'badge-priority-high',
    'medium' => 'badge-priority-medium',
    'low'    => 'badge-priority-low',
    default  => 'badge-priority-default',
};

$borderClass = match($priority) {
    'high'   => 'priority-high',
    'medium' => 'priority-medium',
    'low'    => 'priority-low',
    default  => '',
};

// Helper to get initials
$empName  = $task['empName'] ?? 'Unknown';
$initials = strtoupper(substr($empName, 0, 1));
$avatar   = isset($task['profile_image']) && !empty($task['profile_image']) ? $task['profile_image'] : '';
?>
<div class="task-card ds-card <?= $borderClass ?>" data-id="<?= $task['id'] ?>">
    <div class="card-body p-3">

        <!-- Priority badge + title row -->
        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
            <h6 class="mb-0 fw-semibold text-dark lh-sm" style="font-size:15.5px;">
                <a href="javascript:void(0);" class="text-dark stretched-link-off">
                    <?= htmlspecialchars($task['title']) ?>
                </a>
            </h6>
            <span class="<?= $badgeClass ?> flex-shrink-0"><?= ucfirst($priority) ?></span>
        </div>

        <!-- Description -->
        <?php if (!empty($task['description'])): ?>
        <p class="text-muted mb-2" style="font-size:14.5px; line-height:1.5;">
            <?= htmlspecialchars(mb_strimwidth($task['description'], 0, 90, '…')) ?>
        </p>
        <?php endif; ?>

        <!-- Footer: date + avatar -->
        <div class="d-flex align-items-center justify-content-between mt-2 pt-2" style="border-top:1px solid #f1f5f9;">
            <span class="text-muted d-flex align-items-center gap-1" style="font-size:13.5px;">
                <i class="ri-calendar-event-line"></i>
                <?= date('M d, Y', strtotime($task['task_date'])) ?>
            </span>

            <div title="<?= htmlspecialchars($empName) ?>" data-bs-toggle="tooltip">
                <?php if ($avatar): ?>
                    <img src="<?= base_url($avatar) ?>" alt="<?= htmlspecialchars($empName) ?>" class="kb-avatar">
                <?php else: ?>
                    <div class="kb-avatar-initials"><?= $initials ?></div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>
