<?= $this->extend('layouts/admin'); ?>

<?= $this->section('content'); ?>
<div class="row">
    <div class="col-12">
        <div class="ds-card">
            <div class="card-body text-center p-5">
                <i class="mdi mdi-lock-alert text-muted display-4 mb-3"></i>
                <h4 class="card-title">Welcome to Administrative Management Tool</h4>
                <p class="card-text">You do not have permission to view the main dashboard stats.</p>
                <p class="text-muted">Please select a module from the sidebar to continue.</p>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
