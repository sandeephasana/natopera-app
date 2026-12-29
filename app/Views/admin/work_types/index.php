<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-3">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                 <h4 class="ds-page-title">Manage Work Types</h4>
            </div>
        </div>
    </div>

    <?php if (session()->get('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= session()->get('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->get('errors')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
            <?php foreach (session()->get('errors') as $error): ?>
                <li><?= esc($error) ?></li>
            <?php endforeach ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Add Form -->
        <div class="col-md-4">
            <div class="ds-card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0 text-white">Add New Work Type</h5>
                </div>
                <div class="card-body">
                    <form action="<?= base_url('admin/work-types/store') ?>" method="POST">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" class="form-control" name="name" required placeholder="e.g. HR, DevOps">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <input type="text" class="form-control" name="description" placeholder="Short description">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Color Class</label>
                            <select class="form-select" name="color_class" required>
                                <option value="primary" class="text-primary">Primary (Blue)</option>
                                <option value="secondary" class="text-secondary">Secondary (Grey)</option>
                                <option value="success" class="text-success">Success (Green)</option>
                                <option value="danger" class="text-danger">Danger (Red)</option>
                                <option value="warning" class="text-warning">Warning (Yellow)</option>
                                <option value="info" class="text-info">Info (Cyan)</option>
                                <option value="dark" class="text-dark">Dark (Black)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Add Work Type</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- List -->
        <div class="col-md-8">
            <div class="ds-card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-centered table-striped table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Color</th>
                                    <th>Status</th>
                                    <th style="width: 100px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($workTypes as $type): ?>
                                    <tr>
                                        <td><strong><?= esc($type['name']) ?></strong></td>
                                        <td><?= esc($type['description']) ?></td>
                                        <td><span class="ds-badge bg-<?= esc($type['color_class']) ?>"><?= esc($type['color_class']) ?></span></td>
                                        <td>
                                            <?php if($type['status'] == 'active'): ?>
                                                <span class="ds-badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="ds-badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#editModal<?= $type['id'] ?>">
                                                <i class="ri-pencil-line"></i>
                                            </button>
                                        </td>
                                    </tr>

                                    <!-- Edit Modal -->
                                    <div class="modal fade" id="editModal<?= $type['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form action="<?= base_url('admin/work-types/update/' . $type['id']) ?>" method="POST">
                                                    <?= csrf_field() ?>
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Edit Work Type</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label">Name</label>
                                                            <input type="text" class="form-control" name="name" value="<?= esc($type['name']) ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Description</label>
                                                            <input type="text" class="form-control" name="description" value="<?= esc($type['description']) ?>">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Color Class</label>
                                                            <select class="form-select" name="color_class" required>
                                                                <?php 
                                                                $colors = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark'];
                                                                foreach($colors as $c): ?>
                                                                    <option value="<?= $c ?>" <?= $type['color_class'] == $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Status</label>
                                                            <select class="form-select" name="status" required>
                                                                <option value="active" <?= $type['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                                                <option value="inactive" <?= $type['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                                                        <button type="submit" class="btn btn-primary">Save changes</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
