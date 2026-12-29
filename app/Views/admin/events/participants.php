<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Manage Participants for: <?= esc($event['title']) ?></h4>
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
                <form action="<?= base_url('admin/events/participants/update/' . $event['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Select Participants</label>
                        <select class="select2 form-control select2-multiple" name="participants[]" multiple="multiple" data-placeholder="Choose employees...">
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= $emp['id'] ?>" <?= (in_array($emp['id'], $participantIds ?? [])) ? 'selected' : '' ?>>
                                    <?= esc($emp['empName']) ?> (<?= esc($emp['empDesignation']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Update Participants</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
