<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<style>
    .holiday-add-header {
        background: linear-gradient(135deg, #0d1b2a, #0f3460);
        border-radius: 0.5rem 0.5rem 0 0;
        padding: 1rem 1.25rem;
    }
    .holiday-list-header {
        background: #fff;
        border-bottom: 2px solid #f0f4f8;
        padding: 0.85rem 1.25rem;
    }
    .holiday-table thead th {
        background: #f8fafc;
        font-size: calc(0.75rem + 2px);
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #6c757d;
        border-bottom: 2px solid #e9ecef;
        padding: 0.85rem 1rem;
    }
    .holiday-table tbody td {
        vertical-align: middle;
        padding: 0.85rem 1rem;
        border-color: #f0f4f8;
    }
    .holiday-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .date-circle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0d1b2a, #0f3460);
        color: #fff;
        font-size: calc(0.9rem + 2px);
        font-weight: 700;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(15,52,96,0.15);
    }
    .holiday-month {
        font-size: calc(0.85rem + 2px);
        font-weight: 700;
        color: #1f2937;
        line-height: 1.2;
    }
    .holiday-weekday {
        font-size: calc(0.75rem + 2px);
        color: #000;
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
    .btn-holiday-submit {
        background: linear-gradient(135deg, #0d1b2a, #0f3460);
        border: none;
        font-weight: 600;
        letter-spacing: 0.02em;
        color: #fff;
    }
    .btn-holiday-submit:hover { opacity: 0.9; color: #fff; }
    .year-select-form .form-select-sm {
        min-width: 100px;
        border-radius: 0.4rem;
        font-weight: 600;
        color: #0f3460;
        border-color: #dee2e6;
        background-color: #fff;
    }
    .year-select-form .form-select-sm:focus {
        border-color: #0f3460;
        box-shadow: 0 0 0 0.15rem rgba(15,52,96,0.2);
    }
    .holiday-title-text {
        font-size: calc(0.9rem + 2px);
        font-weight: 600;
        color: #1f2937;
    }
    .holiday-desc-text {
        font-size: calc(0.82rem + 2px);
        color: #6c757d;
    }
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
    .holidays-count-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.2em 0.7em;
        background: #f0f4f8;
        color: #0f3460;
        border-radius: 999px;
        font-size: calc(0.75rem + 2px);
        font-weight: 700;
        border: 1px solid #e4e8f0;
        margin-left: 0.5rem;
    }
</style>

<div class="container-fluid mt-3">

    <!-- Page Header -->
    <div class="row page-header-row align-items-center">
        <div class="col">
            <h4 class="page-main-title"><i class="ri-calendar-event-line me-2"></i>Public Holidays</h4>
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

        <!-- Left: Add Holiday -->
        <div class="col-xl-4">
            <div class="ds-card card-shadow">
                <div class="holiday-add-header">
                    <h5 class="mb-0 text-white fw-semibold">
                        <i class="ri-calendar-check-line me-2 opacity-75"></i>Add Holiday
                    </h5>
                    <p class="mb-0 text-white opacity-75 mt-1" style="font-size:calc(0.78rem + 2px);">Mark a new public holiday for the year</p>
                </div>
                <div class="card-body p-4">
                    <form action="<?= base_url('admin/holidays/store') ?>" method="POST">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="holiday_date" class="form-label">Date</label>
                            <input type="date" class="form-control form-control-sm" name="holiday_date" id="holiday_date" required>
                        </div>

                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" class="form-control form-control-sm" name="title" id="title" placeholder="e.g. Christmas" required>
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label">Description <span class="fw-normal text-muted">(Optional)</span></label>
                            <textarea class="form-control form-control-sm" name="description" id="description" rows="3" placeholder="Brief description..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-holiday-submit w-100">
                            <i class="ri-add-circle-line me-2"></i>Add Holiday
                        </button>

                    </form>
                </div>
            </div>
        </div>

        <!-- Right: Holidays List -->
        <div class="col-xl-8">
            <div class="ds-card card-shadow">
                <div class="holiday-list-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center">
                        <h5 class="mb-0 fw-semibold" style="color:#0d1b2a;">
                            <i class="ri-calendar-2-line me-2" style="color:#0f3460;"></i>Holidays
                        </h5>
                        <span class="holidays-count-badge"><?= $selectedYear ?></span>
                    </div>
                    <form class="year-select-form d-flex" method="GET">
                        <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php for ($y = date('Y') - 1; $y <= date('Y') + 1; $y++): ?>
                                <option value="<?= $y ?>" <?= $y == $selectedYear ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table holiday-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width:160px;">Date</th>
                                    <th>Title</th>
                                    <th>Description</th>
                                    <th class="text-end" style="width:80px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($holidays)): ?>
                                    <tr>
                                        <td colspan="4">
                                            <div class="empty-state">
                                                <i class="ri-calendar-event-line"></i>
                                                <p class="mb-0 fw-medium">No holidays found.</p>
                                                <small class="text-muted">Add a holiday using the form on the left.</small>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($holidays as $holiday): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <span class="date-circle"><?= date('d', strtotime($holiday['holiday_date'])) ?></span>
                                                    <div>
                                                        <div class="holiday-month"><?= date('M', strtotime($holiday['holiday_date'])) ?></div>
                                                        <div class="holiday-weekday"><?= date('l', strtotime($holiday['holiday_date'])) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="align-middle">
                                                <span class="holiday-title-text"><?= htmlspecialchars($holiday['title']) ?></span>
                                            </td>
                                            <td class="align-middle">
                                                <span class="holiday-desc-text"><?= htmlspecialchars($holiday['description']) ?></span>
                                            </td>
                                            <td class="align-middle text-end">
                                                <a href="<?= base_url('admin/holidays/delete/' . $holiday['id']) ?>"
                                                   class="btn btn-sm btn-outline-danger px-2"
                                                   onclick="return confirm('Are you sure you want to delete this holiday?')">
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
