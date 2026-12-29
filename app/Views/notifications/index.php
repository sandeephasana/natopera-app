<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-3">

    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="ds-page-title">Notifications</h4>
                    <button class="btn btn-sm btn-outline-primary" onclick="markAllNotificationsReadPage()">Mark All as Read</button>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="ds-card">
                <div class="card-body">
                    <?php if (empty($notifications)): ?>
                        <div class="text-center p-5">
                            <i class="ri-notification-off-line fs-36 text-muted"></i>
                            <h5 class="mt-2 text-muted">No notifications found</h5>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($notifications as $notif): ?>
                                <?php
                                    $icon = 'ri-notification-3-line';
                                    $bgClass = $notif['is_read'] == 0 ? 'bg-light' : '';
                                    if ($notif['type'] == 'leave' || $notif['type'] == 'leave_request') {
                                        $icon = 'ri-calendar-check-line';
                                    } elseif ($notif['type'] == 'payslip') {
                                        $icon = 'ri-file-paper-2-line';
                                    }
                                ?>
                                <div class="list-group-item list-group-item-action <?= $bgClass ?> d-flex justify-content-between align-items-center" id="page-notif-<?= $notif['id'] ?>">
                                    <div class="d-flex align-items-center" style="cursor: pointer;" onclick="handleNotificationClickPage(<?= $notif['id'] ?>, '<?= base_url($notif['redirect_url']) ?>')">
                                        <div class="avatar-sm flex-shrink-0 me-3">
                                            <span class="avatar-title bg-primary-subtle text-primary rounded-circle fs-18">
                                                <i class="<?= $icon ?>"></i>
                                            </span>
                                        </div>
                                        <div>
                                            <h5 class="mb-1 fs-14"><?= htmlspecialchars($notif['message']) ?></h5>
                                            <small class="text-muted"><?= date('M d, Y H:i', strtotime($notif['created_at'])) ?></small>
                                        </div>
                                    </div>
                                    <div>
                                        <?php if($notif['is_read'] == 0): ?>
                                            <span class="ds-badge bg-danger-subtle text-danger rounded-pill me-2">Unread</span>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-light text-danger" onclick="deleteNotificationPage(event, <?= $notif['id'] ?>)" title="Delete">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="mt-3">
                            <?= $pager ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function handleNotificationClickPage(id, url) {
    const role = '<?= $role ?>';
    fetch('<?= base_url() ?>/' + role + '/notifications/markRead/' + id)
        .then(response => response.json())
        .then(data => {
            window.location.href = url;
        });
}

function deleteNotificationPage(e, id) {
    e.stopPropagation();
    if(!confirm('Delete this notification?')) return;
    
    const role = '<?= $role ?>';
    fetch('<?= base_url() ?>/' + role + '/notifications/delete/' + id)
        .then(response => response.json())
        .then(data => {
            if(data.status === 'success') {
                location.reload();
            }
        });
}

function markAllNotificationsReadPage() {
     const role = '<?= $role ?>';
     fetch('<?= base_url() ?>/' + role + '/notifications/markAllRead')
        .then(response => response.json())
        .then(data => {
            if(data.status === 'success') {
                location.reload();
            }
        });
}
</script>
<?= $this->endSection() ?>
