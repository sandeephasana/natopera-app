<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-3">
    
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <a href="<?= base_url('admin/system-users/create') ?>" class="btn btn-primary rounded-pill">
                        <i class="ri-add-line"></i> Create User
                    </a>
                </div>
                <h4 class="ds-page-title">System Users & Access Control</h4>
            </div>
        </div>
    </div>

    <?php if (session()->get('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= session()->get('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->get('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= session()->get('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <div class="ds-card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-centered table-striped table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Permissions</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr><td colspan="6" class="text-center text-muted">No system users found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-2">
                                                        <span class="avatar-title bg-primary-lighten text-primary rounded-circle">
                                                            <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <h5 class="my-0"><?= esc($user['name']) ?></h5>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= esc($user['email']) ?></td>
                                            <td>
                                                <span class="ds-badge bg-info"><?= esc($user['role']) ?></span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php 
                                                    $perms = json_decode($user['permissions'] ?? '[]', true);
                                                    echo count($perms) . ' permissions';
                                                    ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="ds-badge bg-success">Active</span>
                                            </td>
                                            <td>
                                                <a href="<?= base_url('admin/system-users/edit/' . $user['id']) ?>" class="btn btn-sm btn-outline-primary me-1">
                                                    <i class="ri-pencil-line"></i>
                                                </a>
                                                <a href="<?= base_url('admin/system-users/delete/' . $user['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?');">
                                                    <i class="ri-delete-bin-line"></i>
                                                </a>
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
    </div>
</div>
<?= $this->endSection() ?>
