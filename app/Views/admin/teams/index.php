<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-3">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-flex align-items-center justify-content-between">
                <h4 class="ds-page-title">Teams Management</h4>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTeamModal">
                    <i class="ri-add-line align-middle"></i> Add Team
                </button>
            </div>
        </div>
    </div>

    <!-- Feedback -->
    <?php if (session()->get('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= session()->get('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->get('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= session()->get('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <div class="ds-card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-centered table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Team Name</th>
                                    <th>Weekly Holidays</th>
                                    <th>Members</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($teams as $team): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($team['team_name']) ?></strong></td>
                                        <td>
                                            <?php 
                                                $days = json_decode($team['weekly_holidays'], true) ?? [];
                                                $dayNames = [
                                                    1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 
                                                    5 => 'Fri', 6 => 'Sat', 7 => 'Sun'
                                                ];
                                                $labels = [];
                                                foreach ($days as $d) {
                                                    if (isset($dayNames[$d])) $labels[] = $dayNames[$d];
                                                }
                                                echo implode(', ', $labels);
                                            ?>
                                        </td>
                                        <td>
                                            <span class="ds-badge bg-light text-dark"><?= $team['member_count'] ?> Members</span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info me-1" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editTeamModal<?= $team['id'] ?>">
                                                <i class="ri-pencil-line"></i>
                                            </button>
                                            <a href="<?= base_url('admin/teams/delete/'.$team['id']) ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Are you sure? This will remove team assignment from employees.')">
                                                <i class="ri-delete-bin-line"></i>
                                            </a>

                                            <!-- Edit Modal -->
                                            <div class="modal fade" id="editTeamModal<?= $team['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <form action="<?= base_url('admin/teams/update') ?>" method="POST">
                                                        <?= csrf_field() ?>
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Edit Team</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <input type="hidden" name="id" value="<?= $team['id'] ?>">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Team Name</label>
                                                                    <input type="text" class="form-control" name="team_name" value="<?= htmlspecialchars($team['team_name']) ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label d-block">Weekly Holidays</label>
                                                                    <?php
                                                                        $currentHolidays = json_decode($team['weekly_holidays'], true) ?? [];
                                                                    ?>
                                                                    <div class="btn-group" role="group" aria-label="Basic checkbox toggle button group">
                                                                    <?php foreach ($dayNames as $val => $label): ?>
                                                                        <input type="checkbox" class="btn-check" name="holidays[]" value="<?= $val ?>" id="editcheck<?= $team['id'].$val ?>" <?= in_array($val, $currentHolidays) ? 'checked' : '' ?> autocomplete="off">
                                                                        <label class="btn btn-outline-primary" for="editcheck<?= $team['id'].$val ?>"><?= $label ?></label>
                                                                    <?php endforeach; ?>
                                                                    </div>
                                                                    <small class="text-muted d-block mt-1">Select the recurring weekly holidays for this team.</small>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="submit" class="btn btn-primary">Save Changes</button>
                                                            </div>
                                                        </div>
                                                    </form>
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

<!-- Add Team Modal -->
<div class="modal fade" id="addTeamModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= base_url('admin/teams/store') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Team</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Team Name</label>
                        <input type="text" class="form-control" name="team_name" required placeholder="e.g. Tech Team">
                    </div>
                    <div class="mb-3">
                        <label class="form-label d-block">Weekly Holidays</label>
                        <div class="btn-group" role="group">
                            <input type="checkbox" class="btn-check" name="holidays[]" value="1" id="addcheck1" autocomplete="off">
                            <label class="btn btn-outline-primary" for="addcheck1">Mon</label>

                            <input type="checkbox" class="btn-check" name="holidays[]" value="2" id="addcheck2" autocomplete="off">
                            <label class="btn btn-outline-primary" for="addcheck2">Tue</label>

                            <input type="checkbox" class="btn-check" name="holidays[]" value="3" id="addcheck3" autocomplete="off">
                            <label class="btn btn-outline-primary" for="addcheck3">Wed</label>

                            <input type="checkbox" class="btn-check" name="holidays[]" value="4" id="addcheck4" autocomplete="off">
                            <label class="btn btn-outline-primary" for="addcheck4">Thu</label>

                            <input type="checkbox" class="btn-check" name="holidays[]" value="5" id="addcheck5" autocomplete="off">
                            <label class="btn btn-outline-primary" for="addcheck5">Fri</label>

                            <input type="checkbox" class="btn-check" name="holidays[]" value="6" id="addcheck6" autocomplete="off" checked>
                            <label class="btn btn-outline-primary" for="addcheck6">Sat</label>

                            <input type="checkbox" class="btn-check" name="holidays[]" value="7" id="addcheck7" autocomplete="off" checked>
                            <label class="btn btn-outline-primary" for="addcheck7">Sun</label>
                        </div>
                        <small class="text-muted d-block mt-1">Default is Sat & Sun.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Create Team</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
