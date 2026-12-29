<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Submitted Successfully</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css">
    <style>
        body { background: #f0f4f8; min-height: 100vh; display: flex; align-items: center; }
        .success-card { border: none; border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .checkmark { width: 80px; height: 80px; background: #d1fae5; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
        .tracking-box { background: #f8f9fa; border-radius: 10px; padding: 16px; font-family: monospace; font-size: calc(1.1rem + 2px); letter-spacing: .05em; word-break: break-all; }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6 col-lg-5">
            <div class="success-card card text-center p-4 p-md-5">
                <div class="checkmark">
                    <i class="ri-checkbox-circle-line text-success" style="font-size: calc(2.5rem + 2px);"></i>
                </div>

                <h3 class="fw-bold mb-2">Request Submitted!</h3>
                <p class="text-muted mb-4">
                    Your task request has been received. Our team will review it shortly.
                </p>

                <?php if ($tracking_id): ?>
                <div class="mb-4">
                    <div class="text-muted small fw-semibold mb-2 text-uppercase" style="font-size:calc(.7rem + 2px);letter-spacing:.08em;">
                        Your Tracking ID
                    </div>
                    <div class="tracking-box mb-2">
                        <?= esc($tracking_id) ?>
                    </div>
                    <small class="text-muted">Save this ID to track your request status.</small>
                </div>

                <div class="d-grid gap-2 mb-3">
                    <a href="<?= base_url("track-task/{$tracking_id}") ?>" class="btn btn-primary">
                        <i class="ri-search-line me-1"></i> Track My Request
                    </a>
                    <button class="btn btn-outline-secondary" onclick="copyTrackingId()">
                        <i class="ri-file-copy-line me-1"></i> Copy Tracking ID
                    </button>
                </div>
                <?php endif; ?>

                <div class="d-grid gap-2 mt-2">
                    <a href="<?= base_url("work-request/{$token}/my-submissions") ?>" class="btn btn-outline-primary btn-sm">
                        <i class="ri-list-check me-1"></i> View All My Submissions
                    </a>
                    <a href="<?= base_url("work-request/{$token}") ?>" class="btn btn-light btn-sm">
                        <i class="ri-add-line me-1"></i> Submit Another Request
                    </a>
                </div>
            </div>

            <p class="text-center text-muted small mt-3">
                Questions? Reach out to your project manager.
            </p>
        </div>
    </div>
</div>

<script>
function copyTrackingId() {
    navigator.clipboard.writeText('<?= esc($tracking_id) ?>').then(() => {
        const btn = document.querySelector('.btn-outline-secondary');
        btn.innerHTML = '<i class="ri-check-line me-1"></i> Copied!';
        btn.classList.replace('btn-outline-secondary', 'btn-success');
        setTimeout(() => {
            btn.innerHTML = '<i class="ri-file-copy-line me-1"></i> Copy Tracking ID';
            btn.classList.replace('btn-success', 'btn-outline-secondary');
        }, 2000);
    });
}
</script>
</body>
</html>
