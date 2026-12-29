<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Results for: <?= esc($event['title']) ?></h4>
            <div class="page-title-right">
                <a href="<?= base_url('admin/events') ?>" class="btn btn-secondary">Back to Events</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="ds-card">
            <div class="card-body">
                <table id="datatable-buttons" class="table table-striped table-bordered dt-responsive nowrap w-100">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Photo</th>
                            <th>Participant</th>
                            <th>Designation</th>
                            <th>Average Score</th>
                            <th>Total Votes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($results)): ?>
                            <?php $rank = 1; foreach ($results as $row): ?>
                                <tr>
                                    <td><?= $rank++ ?></td>
                                    <td>
                                        <?php if (!empty($row['photo'])): ?>
                                            <img src="<?= base_url('public/uploads/profile_images/' . $row['photo']) ?>" alt="" class="rounded-circle avatar-sm">
                                        <?php else: ?>
                                            <div class="avatar-sm">
                                                <span class="avatar-title rounded-circle bg-primary text-white font-size-16">
                                                    <?= substr($row['name'], 0, 1) ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($row['name']) ?></td>
                                    <td><?= esc($row['designation']) ?></td>
                                    <td><span class="ds-badge bg-success font-size-14"><?= number_format($row['avg_score'], 2) ?></span></td>
                                    <td><?= $row['total_votes'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">No ratings yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
