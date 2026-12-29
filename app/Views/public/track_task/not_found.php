<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Not Found</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css">
    <style>
        body { background: #f0f4f8; min-height: 100vh; display: flex; align-items: center; }
        .error-card { border: none; border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .icon-wrap { width: 80px; height: 80px; background: #fee2e2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6 col-lg-5">
            <div class="error-card card text-center p-4 p-md-5">
                <div class="icon-wrap">
                    <i class="ri-search-eye-line text-danger" style="font-size: calc(2.5rem + 2px);"></i>
                </div>
                <h3 class="fw-bold mb-2">Request Not Found</h3>
                <p class="text-muted mb-3">
                    We couldn't find a task request matching tracking ID:
                </p>
                <?php if (!empty($tracking_id)): ?>
                    <code class="d-block p-2 bg-light rounded mb-3" style="word-break:break-all;"><?= esc($tracking_id) ?></code>
                <?php endif; ?>
                <p class="text-muted small">
                    Please double-check the ID and try again, or contact your project manager.
                </p>
                <a href="<?= base_url('track-task') ?>" class="btn btn-outline-primary btn-sm mt-2">
                    Try Another ID
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
