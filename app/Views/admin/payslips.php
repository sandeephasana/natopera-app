<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<style>
    .payslip-upload-header {
        background: linear-gradient(135deg, #0d1b2a, #0f3460);
        border-radius: 0.5rem 0.5rem 0 0;
        padding: 1rem 1.25rem;
    }
    .payslip-history-header {
        background: #fff;
        border-bottom: 2px solid #f0f4f8;
        padding: 0.85rem 1.25rem;
    }
    .filter-bar {
        background: #f8fafc;
        border-radius: 0.5rem;
        padding: 0.75rem 1rem;
        margin-bottom: 1rem;
        border: 1px solid #e9ecef;
    }
    .payslip-table thead th {
        background: #f8fafc;
        font-size: calc(0.75rem + 2px);
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #6c757d;
        border-bottom: 2px solid #e9ecef;
        padding: 0.85rem 1rem;
    }
    .payslip-table tbody td {
        vertical-align: middle;
        padding: 0.85rem 1rem;
        border-color: #f0f4f8;
    }
    .payslip-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .emp-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0d1b2a, #0f3460);
        color: #fff;
        font-size: calc(0.8rem + 2px);
        font-weight: 700;
        flex-shrink: 0;
    }
    .month-badge {
        display: inline-block;
        padding: 0.25em 0.7em;
        background: #f0f4f8;
        color: #0f3460;
        border-radius: 999px;
        font-size: calc(0.8rem + 2px);
        font-weight: 600;
    }
    .upload-date-text {
        font-size: calc(0.85rem + 2px);
        color: #6c757d;
    }
    .form-label {
        font-size: calc(0.82rem + 2px);
        font-weight: 600;
        color: #4b5563;
        margin-bottom: 0.35rem;
    }
    .card-shadow {
        box-shadow: 0 2px 12px rgba(0,0,0,0.07);
        border: 1px solid #e9ecef;
        border-radius: 0.6rem;
        overflow: hidden;
    }
    .page-header-row {
        margin-bottom: 1.5rem;
    }
    .page-main-title {
        font-size: calc(1.35rem + 2px);
        font-weight: 700;
        color: #0d1b2a;
        margin: 0;
    }
    .btn-bulk {
        background: linear-gradient(135deg, #16a34a, #22c55e);
        border: none;
        color: #fff;
        font-weight: 600;
        font-size: calc(0.82rem + 2px);
        padding: 0.45rem 1rem;
        border-radius: 0.45rem;
        transition: opacity 0.15s;
    }
    .btn-bulk:hover { opacity: 0.88; color: #fff; }
    .btn-upload-submit {
        background: linear-gradient(135deg, #0d1b2a, #0f3460);
        border: none;
        color: #fff;
        font-weight: 600;
        letter-spacing: 0.02em;
    }
    .btn-upload-submit:hover { opacity: 0.9; color: #fff; }
    .empty-state {
        padding: 3rem 1rem;
        text-align: center;
        color: #000;
    }
    .empty-state i {
        font-size: calc(2.5rem + 2px);
        display: block;
        margin-bottom: 0.75rem;
        color: #cbd5e1;
    }
</style>
</style>

<div class="container-fluid mt-3">

    <!-- Page Header -->
    <div class="row page-header-row align-items-center">
        <div class="col">
            <h4 class="page-main-title"><i class="ri-file-pdf-line me-2 text-primary"></i>Manage Payslips</h4>
        </div>
        <div class="col-auto">
            <a href="<?= base_url('admin/payslips/manual') ?>" class="btn btn-bulk">
                <i class="ri-list-check-2 me-1"></i> Bulk Upload
            </a>
        </div>
    </div>

    <!-- Flash Alerts -->
    <?php if (session()->get('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="ri-checkbox-circle-line me-2"></i><?= session()->get('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->get('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="ri-error-warning-line me-2"></i><?= session()->get('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3">

        <!-- Left: Single Upload -->
        <div class="col-xl-4">
            <div class="ds-card card-shadow mb-3">
                <div class="payslip-upload-header">
                    <h5 class="mb-0 text-white fw-semibold">
                        <i class="ri-upload-cloud-2-line me-2 opacity-75"></i>Single Upload
                    </h5>
                    <p class="mb-0 text-white opacity-75 mt-1" style="font-size:calc(0.78rem + 2px);">Upload a payslip PDF for one employee</p>
                </div>
                <div class="card-body p-4">
                    <form action="<?= base_url('admin/payslips/upload') ?>" method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="employee_id" class="form-label">Select Employee</label>
                            <select class="form-select form-select-sm" name="employee_id" id="employee_id" required>
                                <option value="">-- Choose Employee --</option>
                                <?php if (!empty($employees)): ?>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['empName']) ?> (<?= $emp['empCode'] ?>)</option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="month_year" class="form-label">Month &amp; Year</label>
                            <input type="month" class="form-control form-control-sm" name="month_year" id="month_year" required>
                        </div>

                        <div class="mb-4">
                            <label for="payslip_file" class="form-label">Payslip PDF</label>
                            <input type="file" class="form-control form-control-sm" name="payslip_file" id="payslip_file" accept=".pdf" required>
                            <div class="form-text">Only PDF files are accepted.</div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-upload-submit w-100">
                            <i class="ri-upload-2-line me-2"></i>Upload Payslip
                        </button>

                    </form>
                </div>
            </div>
        </div>

        <!-- Right: Payslip History -->
        <div class="col-xl-8">
            <div class="ds-card card-shadow">
                <div class="payslip-history-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0 fw-semibold" style="color:#1e3a5f;">
                        <i class="ri-history-line me-2 text-primary"></i>Payslip History
                    </h5>
                </div>

                <!-- Filter Bar -->
                <div class="px-3 pt-3 pb-0">
                    <form method="get" class="ds-filter-bar d-flex align-items-center gap-2 flex-wrap">
                        <label class="form-label mb-0 me-1" style="white-space:nowrap;">Filter by Month:</label>
                        <input type="month" name="month" class="form-control form-control-sm" style="max-width:180px;" value="<?= $filterYearMonth ?? '' ?>">
                        <button type="submit" class="btn btn-sm btn-primary px-3">
                            <i class="ri-filter-3-line me-1"></i>Filter
                        </button>
                        <?php if (!empty($filterYearMonth)): ?>
                            <a href="<?= base_url('admin/payslips') ?>" class="btn btn-sm btn-outline-secondary px-3">
                                <i class="ri-close-line me-1"></i>Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="card-body pt-2">
                    <?php if (empty($payslips)): ?>
                        <div class="empty-state">
                            <i class="ri-file-pdf-line"></i>
                            <p class="mb-0 fw-medium">No payslips found.</p>
                            <small class="text-muted">Try uploading a payslip or adjusting your filter.</small>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table payslip-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Month</th>
                                        <th>Uploaded On</th>
                                        <th class="text-center">View</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payslips as $payslip): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="emp-badge"><?= strtoupper(substr($payslip['empName'], 0, 1)) ?></span>
                                                    <div>
                                                        <div class="fw-semibold" style="font-size:calc(0.9rem + 2px);"><?= htmlspecialchars($payslip['empName']) ?></div>
                                                        <small class="text-muted"><?= $payslip['empCode'] ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="month-badge"><?= date('F Y', strtotime($payslip['month_year'])) ?></span>
                                            </td>
                                            <td>
                                                <span class="upload-date-text">
                                                    <i class="ri-calendar-line me-1"></i><?= date('M d, Y', strtotime($payslip['uploaded_at'])) ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?= base_url('uploads/payslips/' . $payslip['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-info px-3">
                                                    <i class="ri-eye-line me-1"></i>View
                                                </a>
                                                <!-- Add Delete logic if needed later -->
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            <?= $pager->links('default', 'np_full') ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>
<?= $this->endSection() ?>
