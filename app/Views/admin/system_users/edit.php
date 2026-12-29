<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-3">
    
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="ds-page-title">Edit System User</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="ds-card">
                <div class="card-body">
                    <form action="<?= base_url('admin/system-users/update/' . $user['id']) ?>" method="POST">
                        <?= csrf_field() ?>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="name" value="<?= esc($user['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" name="email" value="<?= esc($user['email']) ?>" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Password (Leave blank to keep current)</label>
                                <input type="password" class="form-control" name="password">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Role</label>
                                <select class="form-select" name="role" required>
                                    <option value="Admin" <?= $user['role'] == 'Admin' ? 'selected' : '' ?>>Admin</option>
                                    <option value="Manager" <?= $user['role'] == 'Manager' ? 'selected' : '' ?>>Manager</option>
                                    <option value="Team Lead" <?= $user['role'] == 'Team Lead' ? 'selected' : '' ?>>Team Lead</option>
                                </select>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h5 class="mb-3">Access Permissions</h5>
                        
                        <?php 
                            $currentPerms = json_decode($user['permissions'] ?? '[]', true);
                            function isChecked($perm, $current) {
                                return in_array($perm, $current) ? 'checked' : '';
                            }
                        ?>

                        <div class="row">
                            <!-- Dashboard -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Dashboard</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="dashboard_view" id="perm_dashboard_view" <?= isChecked('dashboard_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_dashboard_view">View Dashboard</label>
                                </div>
                            </div>

                            <!-- Employees -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Employees</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="employees_fullaccess" id="perm_employees_full" <?= isChecked('employees_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_employees_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="employees_view" id="perm_employees_view" <?= isChecked('employees_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_employees_view">View List</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="employees_approve" id="perm_employees_approve" <?= isChecked('employees_approve', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_employees_approve">Approve</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="employees_active" id="perm_employees_active" <?= isChecked('employees_active', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_employees_active">Active Status</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="employees_deactivate" id="perm_employees_deactivate" <?= isChecked('employees_deactivate', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_employees_deactivate">Deactivate</label>
                                </div>
                            </div>

                            <!-- Projects -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Projects</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="projects_fullaccess" id="perm_projects_full" <?= isChecked('projects_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_projects_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="projects_create" id="perm_projects_create" <?= isChecked('projects_create', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_projects_create">Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="projects_assign" id="perm_projects_assign" <?= isChecked('projects_assign', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_projects_assign">Assign</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="projects_view" id="perm_projects_view" <?= isChecked('projects_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_projects_view">View</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="projects_summary" id="perm_projects_summary" <?= isChecked('projects_summary', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_projects_summary">View Summary</label>
                                </div>
                            </div>

                            <!-- Teams -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Teams</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="teams_fullaccess" id="perm_teams_full" <?= isChecked('teams_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_teams_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="teams_create" id="perm_teams_create" <?= isChecked('teams_create', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_teams_create">Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="teams_edit" id="perm_teams_edit" <?= isChecked('teams_edit', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_teams_edit">Edit</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="teams_view" id="perm_teams_view" <?= isChecked('teams_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_teams_view">View</label>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Leave Requests -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Leave Requests</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="leave_fullaccess" id="perm_leave_full" <?= isChecked('leave_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_leave_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="leave_approve" id="perm_leave_approve" <?= isChecked('leave_approve', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_leave_approve">Approve</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="leave_adjust" id="perm_leave_adjust" <?= isChecked('leave_adjust', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_leave_adjust">Adjust</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="leave_view" id="perm_leave_view" <?= isChecked('leave_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_leave_view">View List</label>
                                </div>
                            </div>

                            <!-- Overtime -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Overtime Requests</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="overtime_fullaccess" id="perm_overtime_full" <?= isChecked('overtime_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_overtime_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="overtime_view" id="perm_overtime_view" <?= isChecked('overtime_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_overtime_view">View/Action</label>
                                </div>
                            </div>

                            <!-- Reports -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Daily Reports</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="reports_fullaccess" id="perm_reports_full" <?= isChecked('reports_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_reports_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="reports_add" id="perm_reports_add" <?= isChecked('reports_add', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_reports_add">Add</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="reports_view" id="perm_reports_view" <?= isChecked('reports_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_reports_view">View</label>
                                </div>
                            </div>

                            <!-- Payslips -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Payslips</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="payslips_fullaccess" id="perm_payslips_full" <?= isChecked('payslips_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_payslips_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="payslips_add" id="perm_payslips_add" <?= isChecked('payslips_add', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_payslips_add">Add</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="payslips_view" id="perm_payslips_view" <?= isChecked('payslips_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_payslips_view">View</label>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Tasks -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Task Management</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="tasks_fullaccess" id="perm_tasks_full" <?= isChecked('tasks_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_tasks_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="tasks_create" id="perm_tasks_create" <?= isChecked('tasks_create', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_tasks_create">Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="tasks_view" id="perm_tasks_view" <?= isChecked('tasks_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_tasks_view">View</label>
                                </div>
                            </div>

                            <!-- Kanban -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Kanban Board</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="kanban_fullaccess" id="perm_kanban_full" <?= isChecked('kanban_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_kanban_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="kanban_create" id="perm_kanban_create" <?= isChecked('kanban_create', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_kanban_create">Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="kanban_view" id="perm_kanban_view" <?= isChecked('kanban_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_kanban_view">View</label>
                                </div>
                            </div>

                            <!-- Holidays -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Public Holidays</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="holidays_fullaccess" id="perm_holidays_full" <?= isChecked('holidays_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_holidays_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="holidays_add" id="perm_holidays_add" <?= isChecked('holidays_add', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_holidays_add">Add</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="holidays_view" id="perm_holidays_view" <?= isChecked('holidays_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_holidays_view">View</label>
                                </div>
                            </div>

                            <!-- System Users -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">System Users</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="system_users_fullaccess" id="perm_sysusers_full" <?= isChecked('system_users_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_sysusers_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="system_users_create" id="perm_sysusers_create" <?= isChecked('system_users_create', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_sysusers_create">Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="system_users_view" id="perm_sysusers_view" <?= isChecked('system_users_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_sysusers_view">View</label>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Reports Extra -->
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Late Login Reports</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="late_login_fullaccess" id="perm_latelogin_full" <?= isChecked('late_login_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_latelogin_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="late_login_view" id="perm_latelogin_view" <?= isChecked('late_login_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_latelogin_view">View</label>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <h6 class="text-primary border-bottom pb-1">Calendar Reports</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="calendar_fullaccess" id="perm_calendar_full" <?= isChecked('calendar_fullaccess', $currentPerms) ?>>
                                    <label class="form-check-label fw-bold" for="perm_calendar_full">Full Access</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="calendar_view" id="perm_calendar_view" <?= isChecked('calendar_view', $currentPerms) ?>>
                                    <label class="form-check-label" for="perm_calendar_view">View</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-3">
                            <a href="<?= base_url('admin/system-users') ?>" class="btn btn-light me-2">Cancel</a>
                            <button type="submit" class="btn btn-primary">Update User</button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
