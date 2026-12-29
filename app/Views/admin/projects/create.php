<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-3">

    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= base_url('admin/projects') ?>">Projects</a></li>
                        <li class="breadcrumb-item active">Create Project</li>
                    </ol>
                </div>
                <h4 class="ds-page-title">Create Project</h4>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="ds-card">
                <div class="card-body">

                    <?php if (session()->get('error')): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <?= session()->get('error') ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form action="<?= base_url('admin/projects/store') ?>" method="POST">
                        <?= csrf_field() ?>

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="name" class="form-label fw-semibold">Project Name <span class="text-danger">*</span></label>
                                <input type="text" id="name" name="name" class="form-control" placeholder="e.g. CRM Platform v2" required value="<?= old('name') ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="status" class="form-label fw-semibold">Status</label>
                                <select id="status" name="status" class="form-select">
                                    <option value="active" selected>Active</option>
                                    <option value="on_hold">On Hold</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>

                            <div class="col-md-8">
                                <label for="client" class="form-label fw-semibold">Client</label>
                                <input type="text" id="client" name="client" class="form-control" placeholder="e.g. Acme Corp" value="<?= old('client') ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="start_date" class="form-label fw-semibold">Start Date</label>
                                <input type="date" id="start_date" name="start_date" class="form-control" value="<?= old('start_date', date('Y-m-d')) ?>">
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label fw-semibold">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="4" placeholder="Brief project overview..."><?= old('description') ?></textarea>
                            </div>

                            <input type="hidden" name="type" value="Tech">
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4 pt-2 border-top">
                            <a href="<?= base_url('admin/projects') ?>" class="btn btn-light">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4">Create Project</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
