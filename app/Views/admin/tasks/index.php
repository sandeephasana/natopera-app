<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-3">

    <!-- Page Title & Header -->
    <div class="row">
        <div class="col-12">
            <div class="ds-card">
                <div class="d-flex card-header justify-content-between align-items-center">
                    <div>
                        <h4 class="header-title">Manage Tasks</h4>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                         <!-- Existing Filters (Inline) -->
                        <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
                            <input type="hidden" name="_f" value="1">
                            <input type="month" name="month" class="form-control form-control-sm" style="width: 150px;" value="<?= htmlspecialchars($filters['month'] ?? '') ?>" placeholder="Month">
                            <input type="date" name="date" class="form-control form-control-sm" style="width: 150px;" value="<?= htmlspecialchars($filters['date']) ?>">
                            <select name="employee_id" class="form-select form-select-sm" style="width: 150px;">
                                <option value="">All Employees</option>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?= $emp['id'] ?>" <?= $filters['employee_id'] == $emp['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($emp['empName']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-light btn-sm"><i class="ri-filter-line"></i></button>
                            <a href="<?= base_url('admin/tasks') ?>" class="btn btn-light btn-sm"><i class="ri-refresh-line"></i></a>
                        </form>
                        
                        <a href="<?= base_url('admin/tasks/create') ?>" class="btn btn-primary btn-sm ms-2">
                            <i class="ri-add-line"></i> Assign New Task
                        </a>
                    </div>
                </div>

                <div class="card-body pt-0">
                    <!-- Stat Cards -->
                    <style>
                        .task-stat-card {
                            border: 1px solid #e9ecef;
                            border-top: 4px solid;
                            border-radius: 10px;
                            background: #fff;
                            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
                            transition: transform 0.15s ease, box-shadow 0.15s ease;
                        }
                        .task-stat-card:hover {
                            transform: translateY(-3px);
                            box-shadow: 0 6px 18px rgba(0,0,0,0.1);
                        }
                        .task-stat-card.active-filter {
                            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
                        }
                        .task-stat-card .stat-number {
                            font-size: calc(2rem + 2px);
                            font-weight: 700;
                            line-height: 1;
                            margin-bottom: 6px;
                        }
                        .task-stat-card .stat-label {
                            font-size: 13px;
                            font-weight: 600;
                            letter-spacing: 0.5px;
                            color: #6c757d;
                            margin: 0;
                        }
                        .task-stat-card .stat-icon {
                            width: 48px;
                            height: 48px;
                            border-radius: 10px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 24px;
                            flex-shrink: 0;
                        }
                        /* Total */
                        .stat-total { border-top-color: #0ea5e9; }
                        .stat-total .stat-number { color: #0ea5e9; }
                        .stat-total .stat-icon { background: rgba(99, 206, 255,0.12); color: #0ea5e9; }
                        .stat-total.active-filter { background: rgba(99, 206, 255,0.04); }
                        /* Ongoing / In Progress */
                        .stat-ongoing { border-top-color: #0ea5e9; }
                        .stat-ongoing .stat-number { color:#0369a1; }
                        .stat-ongoing .stat-icon { background: rgba(14, 165, 233,0.12); color:#0369a1; }
                        .stat-ongoing.active-filter { background: rgba(14, 165, 233,0.04); }
                        /* New / Start / To Do */
                        .stat-todo { border-top-color: #ef4444; }
                        .stat-todo .stat-number { color: #ef4444; }
                        .stat-todo .stat-icon { background: rgba(239,68,68,0.12); color: #ef4444; }
                        .stat-todo.active-filter { background: rgba(239,68,68,0.04); }
                        /* On Hold */
                        .stat-hold { border-top-color: #f59e0b; }
                        .stat-hold .stat-number { color: #f59e0b; }
                        .stat-hold .stat-icon { background: rgba(245,158,11,0.12); color: #f59e0b; }
                        .stat-hold.active-filter { background: rgba(245,158,11,0.04); }
                        /* Completed */
                        .stat-done { border-top-color: #0ea5e9; }
                        .stat-done .stat-number { color: #0ea5e9; }
                        .stat-done .stat-icon { background: rgba(14,165,233,0.12); color: #0ea5e9; }
                        .stat-done.active-filter { background: rgba(14,165,233,0.04); }
                    </style>
                    <?php
                        function getFilterUrl($status, $filters) {
                            $params = [
                                'date'        => $filters['date'],
                                'month'       => $filters['month'] ?? '',
                                'employee_id' => $filters['employee_id'],
                                'status'      => $status,
                                '_f'          => '1'
                            ];
                            return base_url('admin/tasks') . '?' . http_build_query(array_filter($params, fn($v) => $v !== ''));
                        }
                        $currentStatus = $filters['status'];
                    ?>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-2 mb-3">
                        <!-- Total -->
                        <div class="col">
                            <a href="<?= getFilterUrl('all', $filters) ?>" class="text-decoration-none">
                                <div class="task-stat-card stat-total p-3 h-100 d-flex justify-content-between align-items-center <?= in_array($currentStatus, ['all', 'active']) ? 'active-filter' : '' ?>">
                                    <div>
                                        <div class="stat-number"><?= $stats['total'] ?></div>
                                        <p class="stat-label text-uppercase">Total Tasks</p>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="ri-ticket-2-line"></i>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- To Do / New Start -->
                        <div class="col">
                            <a href="<?= getFilterUrl('todo', $filters) ?>" class="text-decoration-none">
                                <div class="task-stat-card stat-todo p-3 h-100 d-flex justify-content-between align-items-center <?= $currentStatus == 'todo' ? 'active-filter' : '' ?>">
                                    <div>
                                        <div class="stat-number"><?= $stats['todo'] ?></div>
                                        <p class="stat-label text-uppercase">To Do</p>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="ri-play-circle-line"></i>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- In Progress / Ongoing -->
                        <div class="col">
                            <a href="<?= getFilterUrl('progress', $filters) ?>" class="text-decoration-none">
                                <div class="task-stat-card stat-ongoing p-3 h-100 d-flex justify-content-between align-items-center <?= $currentStatus == 'progress' ? 'active-filter' : '' ?>">
                                    <div>
                                        <div class="stat-number"><?= $stats['progress'] ?></div>
                                        <p class="stat-label text-uppercase">In Progress</p>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="ri-loader-4-line"></i>
                                    </div>
                                </div>
                            </a>
                        </div>
                        
                        <!-- On Hold -->
                        <div class="col">
                            <a href="<?= getFilterUrl('on_hold', $filters) ?>" class="text-decoration-none">
                                <div class="task-stat-card stat-hold p-3 h-100 d-flex justify-content-between align-items-center <?= $currentStatus == 'on_hold' ? 'active-filter' : '' ?>">
                                    <div>
                                        <div class="stat-number"><?= $stats['on_hold'] ?></div>
                                        <p class="stat-label text-uppercase">On Hold</p>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="ri-chat-check-line"></i>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Completed -->
                        <div class="col">
                            <a href="<?= getFilterUrl('done', $filters) ?>" class="text-decoration-none">
                                <div class="task-stat-card stat-done p-3 h-100 d-flex justify-content-between align-items-center <?= $currentStatus == 'done' ? 'active-filter' : '' ?>">
                                    <div>
                                        <div class="stat-number"><?= $stats['done'] ?></div>
                                        <p class="stat-label text-uppercase">Completed</p>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="ri-checkbox-circle-line"></i>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                    <!-- end row -->

                    <div class="table-responsive">
                        <table class="table table-hover m-0 table-centered dt-responsive nowrap w-100" id="tickets-table">
                            <thead class="bg-light bg-opacity-25">
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th> <!-- Subject -->
                                    <th>Assignee</th> <!-- Employee -->
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Created Date</th>
                                    <th>Deadline</th> <!-- Due Date -->
                                    <th class="hidden-sm">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tasks as $task): ?>
                                <tr>
                                    <td><b>#<?= $task['id'] ?></b></td>
                                    <td>
                                        <?= htmlspecialchars($task['title']) ?>
                                    </td>
                                    
                                    <td>
                                        <a href="javascript: void(0);" class="text-reset d-flex align-items-center">
                                            <?php 
                                            // Name Logic
                                            $names = explode(' ', trim($task['empName']));
                                            $firstName = $names[0] ?? '';
                                            $lastName = $names[1] ?? '';
                                            $initials = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
                                            
                                            // Image Logic
                                            $avatarPath = $task['profile_image'];
                                            if (!empty($avatarPath) && file_exists(FCPATH . $avatarPath)): ?>
                                                <img src="<?= base_url($avatarPath) ?>" alt="user-image" class="rounded-circle avatar-sm">
                                            <?php else: ?>
                                                <div class="avatar-sm d-inline-block">
                                                    <span class="avatar-title rounded-circle bg-primary text-white fs-14">
                                                        <?= $initials ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                            <span class="ms-2"><?= htmlspecialchars($firstName) ?></span>
                                        </a>
                                    </td>

                                    <td>
                                        <?php
                                        $pClass = match($task['priority']) {
                                            'high' => 'bg-danger-subtle text-danger',
                                            'medium' => 'bg-warning-subtle text-warning',
                                            'low' => 'bg-secondary-subtle text-secondary',
                                            default => 'bg-secondary-subtle text-secondary'
                                        };
                                        ?>
                                        <span class="ds-badge <?= $pClass ?>"><?= ucfirst($task['priority']) ?></span>
                                    </td>

                                    <td>
                                        <?php
                                        $sClass = match($task['status']) {
                                            'done' => 'bg-success',
                                            'progress' => 'bg-primary',
                                            'on_hold' => 'bg-info', // Adding color for on_hold
                                            'todo' => 'bg-danger', // Todo is "Pending" start
                                            default => 'bg-secondary'
                                        };
                                        $sLabel = match($task['status']) {
                                            'done' => 'Closed',
                                            'progress' => 'In Progress',
                                            'on_hold' => 'On Hold',
                                            'todo' => 'Pending', // Labeling match UI "Pending" usually means Todo/Open
                                            default => $task['status']
                                        };
                                        ?>
                                        <span class="ds-badge <?= $sClass ?>"><?= $sLabel ?></span>
                                    </td>

                                    <td> <?= date('d M, Y', strtotime($task['created_at'])) ?> </td>
                                    <td> <?= date('d M, Y', strtotime($task['task_date'])) ?> </td> <!-- Using task_date as deadline/due date -->

                                    <td>
                                        <div class="dropdown">
                                            <a href="#" class="dropdown-toggle text-muted drop-arrow-none card-drop p-0" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="ri-more-2-fill"></i>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                <a href="<?= base_url('admin/tasks/edit/' . $task['id']) ?>" class="dropdown-item">Edit Task</a>
                                                <a href="<?= base_url('admin/tasks/delete/' . $task['id']) ?>" onclick="return confirm('Are you sure?')" class="dropdown-item">Remove</a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Initialize DataTable (Optional if layout loads it globally, but safe to include) -->
<script>
    $(document).ready(function() {
        if (!$.fn.DataTable.isDataTable('#tickets-table')) {
            $('#tickets-table').DataTable({
                keys: true,
                language: {
                    paginate: {
                        previous: "<i class='ri-arrow-left-s-line'>",
                        next: "<i class='ri-arrow-right-s-line'>"
                    }
                },
                drawCallback: function() {
                    $('.dataTables_paginate > .pagination').addClass('pagination-rounded');
                }
            });
        }
    });
</script>
<?= $this->endSection() ?>
