<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit a Task Request — <?= esc($link['project_name']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css">
    <style>
        body { background: #f0f4f8; min-height: 100vh; }
        .form-card { border: none; border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .brand-header { background: linear-gradient(135deg,#111111,#2b2f36); border-radius: 16px 16px 0 0; padding: 28px 32px; color: #fff; }
        .brand-header h2 { font-size: calc(1.4rem + 2px); font-weight: 700; margin: 0; }
        .brand-header p  { font-size: calc(.9rem + 2px); opacity: .85; margin: 6px 0 0; }
        .form-label { font-weight: 600; font-size: calc(.85rem + 2px); }
        .section-title { font-size: calc(.7rem + 2px); font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: #6c757d; margin: 0 0 12px; padding-bottom: 6px; border-bottom: 1px solid #e9ecef; }
        .priority-btn { cursor: pointer; }
        .priority-btn input[type="radio"] { display: none; }
        .priority-btn .btn { width: 100%; }
        .priority-btn input:checked + .btn { font-weight: 700; }
        .priority-btn input[value="low"]:checked      + .btn { background: #6c757d; color: #fff; border-color: #6c757d; }
        .priority-btn input[value="medium"]:checked   + .btn { background: #0d6efd; color: #fff; border-color: #0d6efd; }
        .priority-btn input[value="high"]:checked     + .btn { background: #fd7e14; color: #fff; border-color: #fd7e14; }
        .priority-btn input[value="critical"]:checked + .btn { background: #dc3545; color: #fff; border-color: #dc3545; }
        footer a { color: #6c757d; font-size: calc(.8rem + 2px); text-decoration: none; }
    </style>
</head>
<body>

<div class="container py-4 py-md-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-7">

            <div class="form-card card mb-3">
                <!-- Header -->
                <div class="brand-header">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width:44px;height:44px;background:rgba(255,255,255,.2);border-radius:10px;display:flex;align-items:center;justify-content:center;">
                            <i class="ri-task-line fs-22"></i>
                        </div>
                        <div>
                            <h2>Submit a Task Request</h2>
                            <p>Project: <strong><?= esc($link['project_name']) ?></strong>
                                &nbsp;·&nbsp; For: <strong><?= esc($link['client_name']) ?></strong>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">

                    <?php if (session()->get('error')): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <?= session()->get('error') ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form action="<?= base_url("work-request/{$link['token']}/submit") ?>" method="POST" enctype="multipart/form-data" id="requestForm">
                        <?= csrf_field() ?>

                        <!-- Task Details -->
                        <p class="section-title"><i class="ri-file-text-line me-1"></i>Task Details</p>

                        <div class="mb-3">
                            <label class="form-label">Task Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="Briefly describe what you need done"
                                   value="<?= old('title') ?>" required maxlength="255">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"
                                      placeholder="Provide as much detail as possible — goals, context, expected outcome…"><?= old('description') ?></textarea>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-7">
                                <label class="form-label">Priority</label>
                                <div class="row g-1">
                                    <?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'] as $val => $lbl): ?>
                                    <div class="col-3">
                                        <label class="priority-btn d-block">
                                            <input type="radio" name="priority" value="<?= $val ?>" <?= old('priority', 'medium') === $val ? 'checked' : '' ?>>
                                            <span class="btn btn-sm btn-outline-secondary"><?= $lbl ?></span>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-sm-5">
                                <label class="form-label">Preferred Deadline</label>
                                <input type="date" name="deadline" class="form-control"
                                       value="<?= old('deadline') ?>"
                                       min="<?= date('Y-m-d') ?>">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Reference URL <small class="text-muted fw-normal">(optional)</small></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="ri-links-line"></i></span>
                                <input type="url" name="reference_url" class="form-control"
                                       placeholder="https://example.com/design-spec"
                                       value="<?= old('reference_url') ?>">
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                                <i class="ri-send-plane-2-line me-2"></i>Submit Task Request
                            </button>
                            <a href="<?= base_url("work-request/{$link['token']}/my-submissions") ?>"
                               class="btn btn-outline-secondary btn-sm">
                                <i class="ri-list-check me-1"></i> View My Previous Submissions
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <p class="text-center text-muted small">
                Your submission is securely received and will be reviewed by our team.
            </p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Prevent double submit
document.getElementById('requestForm').addEventListener('submit', function () {
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting…';
});
</script>
</body>
</html>
