<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link Unavailable</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css">
    <style>
        body { background: #f0f4f8; min-height: 100vh; display: flex; align-items: center; }
        .error-card { border: none; border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .icon-wrap { width: 80px; height: 80px; background: #fef3c7; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6 col-lg-5">
            <div class="error-card card text-center p-4 p-md-5">
                <div class="icon-wrap">
                    <i class="ri-link-unlink-line text-warning" style="font-size: calc(2.5rem + 2px);"></i>
                </div>
                <h3 class="fw-bold mb-2">Link Unavailable</h3>
                <p class="text-muted">
                    This submission link is either <strong>expired</strong>, <strong>inactive</strong>,
                    or does not exist. Please contact the person who shared this link with you to get a new one.
                </p>
                <hr>
                <small class="text-muted">If you believe this is an error, please reach out to your project manager.</small>
            </div>
        </div>
    </div>
</div>
</body>
</html>
