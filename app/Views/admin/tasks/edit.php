<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-3">
    
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <a href="<?= base_url('admin/tasks') ?>" class="btn btn-secondary">
                        <i class="ri-arrow-left-line"></i> Back to List
                    </a>
                </div>
                <h4 class="ds-page-title">Edit Task #<?= $task['id'] ?></h4>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="ds-card">
                <div class="card-body">
                    <form action="<?= base_url('admin/tasks/update/' . $task['id']) ?>" method="POST">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="title" class="form-label">Task Title</label>
                            <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars($task['title']) ?>" placeholder="e.g. Design Homepage" required>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="employee_id" class="form-label">Assign To</label>
                                <select class="form-select" id="employee_id" name="employee_id" required>
                                    <option value="">Select Employee</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= $emp['id'] ?>" <?= ($task['employee_id'] == $emp['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($emp['empName']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="project_id" class="form-label">Project</label>
                                <select class="form-select" id="project_id" name="project_id" required>
                                    <option value="">Select Project</option>
                                    <?php foreach ($projects as $proj): ?>
                                        <option value="<?= $proj['id'] ?>" <?= ($task['project_id'] == $proj['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($proj['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="task_date" class="form-label">Task Date</label>
                                <input type="date" class="form-control" id="task_date" name="task_date" value="<?= $task['task_date'] ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="priority" class="form-label">Priority</label>
                                <select class="form-select" id="priority" name="priority">
                                    <option value="medium" <?= ($task['priority'] == 'medium') ? 'selected' : '' ?>>Medium</option>
                                    <option value="high" <?= ($task['priority'] == 'high') ? 'selected' : '' ?>>High</option>
                                    <option value="low" <?= ($task['priority'] == 'low') ? 'selected' : '' ?>>Low</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="5" placeholder="Enter task details..."><?= htmlspecialchars($task['description']) ?></textarea>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary"><i class="ri-save-line"></i> Update Task</button>
                        </div>
                    </form>
                </div> <!-- end card-body-->
            </div> <!-- end card-->
        </div> <!-- end col-->
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('#project_id').select2({
        placeholder: "Select Project",
        allowClear: true,
        width: '100%'
    });
    
    $('#employee_id').select2({
        placeholder: "Select Employee",
        allowClear: true,
        width: '100%'
    });
});
</script>
<?= $this->endSection() ?>
