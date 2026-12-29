<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-2">
    <!-- Page Title & Compact Filters -->
    <div class="row align-items-center mb-3">
        <div class="col-md-6 col-lg-5 mb-3 mb-md-0">
            <div class="d-flex align-items-center">
                <div class="avatar-sm bg-white rounded-2 shadow-sm d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                     <i class="ri-projector-2-line fs-20 text-primary"></i>
                </div>
                <div>
                    <h4 class="ds-page-title mb-0 fs-18 fw-bold text-dark"><?= htmlspecialchars($project['name']) ?></h4>
                    <p class="text-muted mb-0 fs-11">
                        <a href="<?= base_url('admin/projects') ?>" class="text-primary fw-medium">Projects</a> 
                        <span class="mx-1 opacity-50">/</span> 
                        Summary
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-7">
            <div class="d-flex justify-content-md-end gap-2 align-items-center flex-wrap">
                <div class="bg-white rounded-pill px-2 px-md-3 py-1 shadow-sm border d-inline-flex align-items-center overflow-hidden">
                    <form class="d-flex align-items-center gap-1 gap-md-2" method="GET">
                        <span class="text-muted fs-11 fw-medium me-1 d-none d-sm-inline">Period:</span>
                        <select name="month" class="form-select form-select-sm border-0 bg-transparent py-0 shadow-none ps-0" style="width: auto; height: 28px; cursor: pointer; font-size: 13px;">
                            <option value="">-- All Months --</option>
                            <?php foreach ($months as $m => $name): ?>
                                <option value="<?= $m ?>" <?= ($selectedMonth == $m) ? 'selected' : '' ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="year" class="form-select form-select-sm border-0 bg-transparent py-0 shadow-none ps-0" style="width: auto; height: 28px; cursor: pointer; font-size: 13px;">
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y ?>" <?= ($selectedYear == $y) ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="vr mx-1 mx-md-2 d-none d-sm-block" style="height: 18px;"></div>
                        <button type="submit" class="btn btn-sm btn-primary rounded-pill py-0 px-2 px-md-3 fs-11 fw-bold" style="height: 26px;">
                            Apply
                        </button>
                        <?php if ($selectedMonth || $selectedYear): ?>
                            <a href="<?= base_url('admin/project-summary/' . $project['id']) ?>" class="btn btn-sm btn-light border rounded-pill py-0 px-2 text-muted" style="height: 26px; line-height: 24px;">
                                <i class="ri-close-line"></i>
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
                <a href="<?= base_url('admin/projects') ?>" class="btn btn-sm btn-light rounded-pill border px-3 py-1 fs-12 fw-medium">
                    <i class="ri-arrow-left-line me-1"></i> Back
                </a>
            </div>
        </div>
    </div>

    <!-- Summary Stats Cards (More Compact) -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="ds-card border-0 shadow-sm h-100 overflow-hidden">
                <div class="card-body p-2 p-md-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-muted mb-1 text-uppercase fs-10 fs-md-11 fw-bold tracking-wider">Total Employees</h6>
                            <h3 class="mb-0 fw-bold fs-18 fs-md-24"><?= $summary['total_employees'] ?? 0 ?></h3>
                            <span class="text-primary fs-10 fs-md-11 fw-medium d-none d-sm-inline">Active Members</span>
                        </div>
                        <div class="avatar-sm bg-primary-subtle rounded-3 d-flex align-items-center justify-content-center d-none d-md-flex" style="width: 48px; height: 48px;">
                            <i class="ri-group-line fs-22 text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ds-card border-0 shadow-sm h-100 overflow-hidden bg-dark" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
                <div class="card-body p-2 p-md-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white-50 mb-1 text-uppercase fs-10 fs-md-11 fw-bold tracking-wider">Work Investment</h6>
                            <h3 class="mb-0 fw-bold text-white fs-18 fs-md-24"><?= convert_decimal_to_time($summary['total_hours'] ?? 0) ?></h3>
                            <span class="text-white-50 fs-10 fs-md-11 fw-medium opacity-75 d-none d-sm-inline">Project Hours</span>
                        </div>
                        <div class="avatar-sm bg-white bg-opacity-10 rounded-3 d-flex align-items-center justify-content-center d-none d-md-flex" style="width: 48px; height: 48px;">
                            <i class="ri-time-line fs-22 text-white"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ds-card border-0 shadow-sm h-100 overflow-hidden">
                <div class="card-body p-2 p-md-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-muted mb-1 text-uppercase fs-10 fs-md-11 fw-bold tracking-wider">Active Reporting</h6>
                            <h3 class="mb-0 fw-bold fs-18 fs-md-24"><?= $summary['total_days'] ?? 0 ?></h3>
                            <span class="text-info fs-10 fs-md-11 fw-medium d-none d-sm-inline">Total Activity</span>
                        </div>
                        <div class="avatar-sm bg-info-subtle rounded-3 d-flex align-items-center justify-content-center d-none d-md-flex" style="width: 48px; height: 48px;">
                            <i class="ri-calendar-check-line fs-22 text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ds-card border-0 shadow-sm h-100 overflow-hidden bg-success" style="background: linear-gradient(135deg, #059669 0%, #065f46 100%);">
                <div class="card-body p-2 p-md-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white-50 mb-1 text-uppercase fs-10 fs-md-11 fw-bold tracking-wider">Total Expenditure</h6>
                            <h3 class="mb-0 fw-bold text-white fs-18 fs-md-24"><?= number_format($totalExpenditure, 2) ?></h3>
                            <span class="text-white-50 fs-10 fs-md-11 fw-medium opacity-75 d-none d-sm-inline">Project Spending</span>
                        </div>
                        <div class="avatar-sm bg-white bg-opacity-10 rounded-3 d-flex align-items-center justify-content-center d-none d-md-flex" style="width: 48px; height: 48px;">
                            <i class="ri-money-dollar-circle-line fs-22 text-white"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Team Performance Grid (Modern Stats Cards - Slightly Larger) -->
    <div class="row g-2 g-md-3 mb-4">
        <?php foreach ($groupedEmployees as $category => $data): ?>
            <?php if($data['count'] > 0): ?>
            <div class="col-6 col-lg-3">
                <div class="ds-card border-0 shadow-sm h-100 overflow-hidden" style="border-left: 4px solid var(--bs-<?= $data['color'] ?? 'primary' ?>) !important;">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <p class="text-muted text-uppercase fs-11 fw-bold mb-2 ls-1"><?= $category ?> Team</p>
                                <h4 class="mb-1 fw-extrabold text-dark"><?= convert_decimal_to_time($data['hours']) ?></h4>
                                <div class="mt-2">
                                    <span class="ds-badge bg-<?= $data['color'] ?? 'primary' ?>-subtle text-<?= $data['color'] ?? 'primary' ?> rounded-pill font-11 px-2 py-1">
                                        <i class="ri-user-follow-line me-1"></i><?= $data['count'] ?> Members
                                    </span>
                                </div>
                            </div>
                            <div class="avatar-md bg-<?= $data['color'] ?>-subtle rounded-3 d-flex align-items-center justify-content-center ms-2" style="width: 44px; height: 44px;">
                                <i class="ri-user-settings-line fs-20 text-<?= $data['color'] ?>"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <!-- Detailed Lists (Compact) -->
    <div class="row">
        <?php foreach ($groupedEmployees as $category => $data): ?>
            <?php if($data['count'] > 0): ?>
            <div class="col-12 mb-3">
                <div class="ds-card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-2 px-2 px-md-3 d-flex align-items-center justify-content-between flex-wrap gap-1">
                        <h6 class="card-title mb-0 fs-12 fs-md-13 fw-bold">
                            <span class="ds-badge bg-<?= $data['color'] ?? 'primary' ?> p-1 me-1 me-md-2" style="height: 10px; width: 3px; display: inline-block;"></span>
                            <?= $category ?> Team Detailed Contribution
                        </h6>
                        <div class="text-muted fs-10 fs-md-11 fw-medium italic">
                            Avg: <?= ($data['count'] > 0) ? convert_decimal_to_time($data['hours'] / $data['count']) : '0' ?>/mbr
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-nowrap align-middle mb-0 border-0" style="font-size: 15px;">
                                <thead class="bg-light bg-opacity-50 fs-11 text-muted text-uppercase">
                                    <tr>
                                        <th class="ps-3 py-2">Team Member</th>
                                        <th class="py-2">Role / Designation</th>
                                        <th class="text-center py-2">Activity</th>
                                        <th class="text-end py-2">Hours</th>
                                        <th class="text-end pe-3 py-2">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data['employees'] as $emp): ?>
                                        <tr>
                                            <td class="ps-3 py-2">
                                                <div class="d-flex align-items-center">
                                                    <?php if($emp['avatar']): ?>
                                                        <img src="<?= base_url($emp['avatar']) ?>" class="avatar-xs rounded-circle me-2" style="width: 24px; height: 24px;" alt="">
                                                    <?php else: ?>
                                                        <div class="avatar-xs rounded-circle bg-<?= $data['color'] ?? 'primary' ?>-subtle text-<?= $data['color'] ?? 'primary' ?> d-flex align-items-center justify-content-center me-2 fw-bold font-10" style="width: 24px; height: 24px;">
                                                            <?= substr($emp['empName'], 0, 1) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <h6 class="text-dark fw-bold fs-13 mb-0"><?= htmlspecialchars($emp['empName']) ?></h6>
                                                        <p class="text-muted fs-10 mb-0"><?= htmlspecialchars($emp['empEmail']) ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-2">
                                                <span class="fs-12 text-muted"><?= htmlspecialchars($emp['empDesignation'] ?? 'N/A') ?></span>
                                            </td>
                                            <td class="text-center py-2">
                                                <span class="ds-badge bg-light text-dark fw-medium fs-11"><?= $emp['days_worked'] ?? 0 ?> Days</span>
                                            </td>
                                            <td class="text-end fw-extrabold py-2">
                                                <span class="fs-14"><?= convert_decimal_to_time($emp['display_hours'] ?? $emp['total_hours']) ?></span>
                                            </td>
                                            <td class="text-end pe-3 py-2">
                                                <button type="button" class="btn btn-xs btn-outline-primary border-0 rounded-pill btn-view-daily py-0 px-2"
                                                        data-employee-id="<?= $emp['id'] ?>"
                                                        data-employee-name="<?= htmlspecialchars($emp['empName']) ?>"
                                                        data-project-id="<?= $project['id'] ?>"
                                                        data-month="<?= $selectedMonth ?>"
                                                        data-year="<?= $selectedYear ?>"
                                                        style="font-size: 13px; height: 22px;">
                                                    <i class="ri-eye-line me-1"></i> View Details
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <!-- Project Expenditure Section -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="ds-card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-2 px-2 px-md-3 d-flex align-items-center justify-content-between flex-wrap gap-1">
                    <h6 class="card-title mb-0 fs-12 fs-md-13 fw-bold">
                        <span class="ds-badge bg-success p-1 me-1 me-md-2" style="height: 10px; width: 3px; display: inline-block;"></span>
                        Project Expenditure Breakdown
                    </h6>
                    <div class="text-muted fs-10 fs-md-11 fw-medium italic">
                        Total Items: <?= count($expenditures) ?>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-nowrap align-middle mb-0 border-0" style="font-size: 15px;">
                            <thead class="bg-light bg-opacity-50 fs-11 text-muted text-uppercase">
                                <tr>
                                    <th class="ps-3 py-2">Date</th>
                                    <th class="py-2">Purpose</th>
                                    <th class="text-end pe-3 py-2">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($expenditures)): ?>
                                    <?php foreach ($expenditures as $exp): ?>
                                        <tr>
                                            <td class="ps-3 py-2">
                                                <span class="fw-medium"><?= date('M d, Y', strtotime($exp['date'])) ?></span>
                                            </td>
                                            <td class="py-2 text-wrap" style="max-width: 400px;">
                                                <span class="text-dark"><?= htmlspecialchars($exp['purpose']) ?></span>
                                            </td>
                                            <td class="text-end pe-3 py-2">
                                                <span class="fw-bold text-danger"><?= number_format($exp['amount'], 2) ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="bg-light bg-opacity-50">
                                        <td colspan="2" class="ps-3 py-2 fw-bold text-end">Total Project Expenditure:</td>
                                        <td class="text-end pe-3 py-2 fw-bold text-danger fs-14">
                                            <?= number_format($totalExpenditure, 2) ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">
                                            <i class="ri-money-dollar-circle-line fs-24 d-block mb-1"></i>
                                            No expenditures recorded for this project yet.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Daily Reports Modal -->
<div class="modal fade" id="dailyReportsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="ri-file-list-3-line fs-18"></i>
                    <h6 class="modal-title mb-0 fw-bold" id="modalEmployeeName">---</h6>
                </div>
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
            </div>

            <!-- Period picker sub-header -->
            <div class="px-3 py-2 bg-light border-bottom d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted fs-12 fw-medium me-1">Period:</span>
                <select id="modalMonth" class="form-select form-select-sm" style="width:130px;">
                    <option value="">All Time</option>
                    <?php foreach ($months as $m => $name): ?>
                        <option value="<?= $m ?>"><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="modalYear" class="form-select form-select-sm" style="width:90px;">
                    <?php foreach ($years as $y): ?>
                        <option value="<?= $y ?>"><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
                <button id="modalLoadBtn" class="btn btn-sm btn-primary px-3">
                    <i class="ri-refresh-line me-1"></i>Load
                </button>
                <div class="ms-auto">
                    <span class="ds-badge bg-primary rounded-pill fs-12 px-3 py-2" id="modalTotalHours" style="display:none;">0h 00m</span>
                </div>
            </div>

            <div class="modal-body p-0">
                <div id="modalLoading" class="text-center py-5 d-none">
                    <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                    <p class="text-muted mt-2 mb-0 fs-13">Fetching daily records…</p>
                </div>
                <div id="modalNoData" class="text-center py-5 d-none">
                    <i class="ri-file-shred-line fs-48 text-muted opacity-50 d-block"></i>
                    <p class="text-muted mt-2 mb-0 fs-13">No reports found for this period.</p>
                </div>
                <div class="table-responsive" id="modalTableWrap" style="display:none; max-height:420px;">
                    <table class="table table-hover align-middle mb-0" style="font-size:15px;">
                        <thead class="bg-white sticky-top shadow-sm fs-11 text-muted text-uppercase" style="z-index:1;">
                            <tr>
                                <th class="ps-4 py-2" style="width:130px;">Date</th>
                                <th class="py-2">Task Description</th>
                                <th class="py-2" style="width:110px;">Type</th>
                                <th class="text-end pe-4 py-2" style="width:90px;">Hours</th>
                            </tr>
                        </thead>
                        <tbody id="dailyReportsContent"></tbody>
                        <tfoot id="modalTotalsRow" class="bg-light fw-bold"></tfoot>
                    </table>
                </div>
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
    .ls-1 { letter-spacing: 0.5px; }
    .team-card { transition: all 0.2s ease-in-out; }
    .team-card:hover { transform: translateY(-3px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1) !important; }
    .table-nowrap td { white-space: nowrap; }
    .z-index-1 { z-index: 1; }
    .avatar-md { border: 1px solid #f1f3fa; }
    .rounded-4 { border-radius: 12px !important; }
    .badge { font-weight: 500; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dailyModal   = new bootstrap.Modal(document.getElementById('dailyReportsModal'));
    const contentBody  = document.getElementById('dailyReportsContent');
    const totalsRow    = document.getElementById('modalTotalsRow');
    const loadingDiv   = document.getElementById('modalLoading');
    const noDataDiv    = document.getElementById('modalNoData');
    const tableWrap    = document.getElementById('modalTableWrap');
    const totalBadge   = document.getElementById('modalTotalHours');
    const empNameEl    = document.getElementById('modalEmployeeName');
    const monthSel     = document.getElementById('modalMonth');
    const yearSel      = document.getElementById('modalYear');
    const loadBtn      = document.getElementById('modalLoadBtn');

    let currentEmpId  = null;
    let currentProjId = null;

    const monthNames = { '01':'January','02':'February','03':'March','04':'April','05':'May','06':'June',
                         '07':'July','08':'August','09':'September','10':'October','11':'November','12':'December' };

    function toHM(decimal) {
        const h = Math.floor(decimal);
        const m = Math.round((decimal - h) * 60);
        return `${h}h ${String(m).padStart(2, '0')}m`;
    }

    function resetModal() {
        contentBody.innerHTML = '';
        totalsRow.innerHTML   = '';
        loadingDiv.classList.add('d-none');
        noDataDiv.classList.add('d-none');
        tableWrap.style.display = 'none';
        totalBadge.style.display = 'none';
    }

    function loadReports(empId, projId, month, year) {
        resetModal();
        loadingDiv.classList.remove('d-none');

        const fd = new FormData();
        fd.append('employee_id', empId);
        fd.append('project_id', projId);
        if (month) fd.append('month', month);
        if (year)  fd.append('year', year);

        fetch('<?= base_url('admin/projects/employee-reports') ?>', {
            method: 'POST', body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            loadingDiv.classList.add('d-none');

            if (res.status !== 'success' || !res.data.length) {
                noDataDiv.classList.remove('d-none');
                return;
            }

            let totalVal = 0;
            res.data.forEach(report => {
                const taskHtml = report.task_description
                    ? `<div class="text-dark" style="white-space:pre-line;max-width:380px;">${escHtml(report.task_description)}</div>`
                    : '<span class="text-muted fst-italic">—</span>';
                contentBody.insertAdjacentHTML('beforeend', `
                    <tr>
                        <td class="ps-4 py-2 text-nowrap fw-medium">${report.formatted_date}</td>
                        <td class="py-2">${taskHtml}</td>
                        <td class="py-2">
                            <span class="ds-badge bg-light text-primary border border-primary-subtle fs-10 fw-bold text-uppercase">${escHtml(report.work_type || '—')}</span>
                        </td>
                        <td class="text-end pe-4 py-2 fw-bold text-nowrap">${report.formatted_hours}</td>
                    </tr>`);
                totalVal += parseFloat(report.hours_worked);
            });

            totalsRow.innerHTML = `
                <tr>
                    <td colspan="3" class="ps-4 py-2 text-end text-muted fs-12 fw-bold">Total</td>
                    <td class="text-end pe-4 py-2 fw-bold text-primary fs-13">${toHM(totalVal)}</td>
                </tr>`;

            tableWrap.style.display = '';
            totalBadge.textContent  = toHM(totalVal);
            totalBadge.style.display = '';
        })
        .catch(() => {
            loadingDiv.classList.add('d-none');
            contentBody.innerHTML = '<tr><td colspan="4" class="text-center text-danger py-4">Failed to load reports.</td></tr>';
            tableWrap.style.display = '';
        });
    }

    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // Open modal from any "View Details" button
    document.querySelectorAll('.btn-view-daily').forEach(btn => {
        btn.addEventListener('click', function() {
            currentEmpId  = this.dataset.employeeId;
            currentProjId = this.dataset.projectId;
            const month   = this.dataset.month  || '';
            const year    = this.dataset.year   || String(new Date().getFullYear());

            empNameEl.textContent = this.dataset.employeeName;
            monthSel.value = month;
            yearSel.value  = year;

            resetModal();
            dailyModal.show();
            loadReports(currentEmpId, currentProjId, month, year);
        });
    });

    // "Load" button inside the modal
    loadBtn.addEventListener('click', function() {
        if (!currentEmpId || !currentProjId) return;
        loadReports(currentEmpId, currentProjId, monthSel.value, yearSel.value);
    });

    // Also load on Enter key inside selects
    [monthSel, yearSel].forEach(el => {
        el.addEventListener('change', function() {
            if (currentEmpId && currentProjId) {
                loadReports(currentEmpId, currentProjId, monthSel.value, yearSel.value);
            }
        });
    });
});
</script>
<?= $this->endSection() ?>