<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-3">
    
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-flex justify-content-between align-items-center">
                <h4 class="ds-page-title">Manual Bulk Payslip Assignment</h4>
                <a href="<?= base_url('admin/dashboard') ?>" data-back class="btn btn-secondary btn-sm">
                    <i class="ri-arrow-left-line"></i> Back
                </a>
            </div>
        </div>
    </div>

    <div class="ds-card">
        <div class="card-body">
            <form action="<?= base_url('admin/payslips/processManual') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label for="month_year" class="form-label fw-bold">Select Month & Year (Common for all)</label>
                        <input type="month" class="form-control" name="month_year" id="month_year" required>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Employee Name</th>
                                <th>Code</th>
                                <th>Select Payslip File (PDF)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($employees)): ?>
                                <?php foreach ($employees as $index => $emp): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td>
                                            <span class="fw-semibold"><?= htmlspecialchars($emp['empName']) ?></span>
                                            <br>
                                            <small class="text-muted"><?= htmlspecialchars($emp['empDesignation']) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($emp['empCode']) ?></td>
                                        <td>
                                            <input type="file" class="form-control form-control-sm" 
                                                   name="payslip_files[<?= $emp['id'] ?>]" 
                                                   accept=".pdf">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No active employees found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-5 mb-4">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="ri-upload-cloud-line me-1"></i> Upload Selected Payslips
                    </button>
                </div>

            </form>
        </div>
    </div>

</div>
<?= $this->endSection() ?>
