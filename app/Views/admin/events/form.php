<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18"><?= isset($event) ? 'Edit Event' : 'Create Event' ?></h4>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="ds-card">
            <div class="card-body">
                <?php if (session()->getFlashdata('errors')): ?>
                    <div class="alert alert-danger">
                        <?php foreach (session()->getFlashdata('errors') as $error): ?>
                            <p><?= $error ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="<?= isset($event) ? base_url('admin/events/update/' . $event['id']) : base_url('admin/events/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Event Title</label>
                        <input type="text" class="form-control" name="title" value="<?= isset($event) ? esc($event['title']) : old('title') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"><?= isset($event) ? esc($event['description']) : old('description') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Start Time</label>
                        <input type="datetime-local" class="form-control" name="start_time" value="<?= isset($event) ? date('Y-m-d\TH:i', strtotime($event['start_time'])) : old('start_time') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">End Time</label>
                        <input type="datetime-local" class="form-control" name="end_time" value="<?= isset($event) ? date('Y-m-d\TH:i', strtotime($event['end_time'])) : old('end_time') ?>" required>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (isset($event) && $event['is_active']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="isActive">
                            Is Active?
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Event</button>
                    <a href="<?= base_url('admin/events') ?>" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
