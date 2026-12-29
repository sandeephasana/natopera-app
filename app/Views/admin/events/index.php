<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Manage Events</h4>
            <div class="page-title-right">
                <a href="<?= base_url('admin/events/create') ?>" class="btn btn-primary">Create Event</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="ds-card">
            <div class="card-body">
                <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($events)): ?>
                            <?php foreach ($events as $event): ?>
                                <tr>
                                    <td><?= $event['id'] ?></td>
                                    <td><?= esc($event['title']) ?></td>
                                    <td><?= $event['start_time'] ?></td>
                                    <td><?= $event['end_time'] ?></td>
                                    <td>
                                        <?php if ($event['is_active']): ?>
                                            <span class="ds-badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="ds-badge bg-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?= base_url('admin/events/edit/' . $event['id']) ?>" class="btn btn-sm btn-info">Edit</a>
                                        <a href="<?= base_url('admin/events/participants/' . $event['id']) ?>" class="btn btn-sm btn-warning">Participants</a>
                                        <a href="<?= base_url('admin/events/results/' . $event['id']) ?>" class="btn btn-sm btn-success">Results</a>
                                        <a href="<?= base_url('admin/events/delete/' . $event['id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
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

<?= $this->endSection() ?>
