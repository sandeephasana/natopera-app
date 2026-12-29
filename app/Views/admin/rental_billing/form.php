<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pf{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;gap:12px;margin-bottom:24px;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:3px 0 0;}
.back-btn{display:inline-flex;align-items:center;gap:5px;padding:8px 14px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:14px;font-weight:700;color:#374151;text-decoration:none;flex-shrink:0;}
.back-btn:hover{border-color:#0284c7;color:#0284c7;}

/* Cards */
/* Card chrome comes from the design system (.ds-card). Only the
   properties ds-card does not provide are scoped here. */
.form-card{max-width:680px;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;}
.card-icon{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
.card-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:22px;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
@media(max-width:640px){.r2{grid-template-columns:1fr;}}
.mb{margin-bottom:16px;}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:7px;}
input,select,textarea{
    width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;
    font-size:16px;font-family:inherit;color:#111111;background:#fafafa;
    outline:none;transition:border-color .2s;box-sizing:border-box;
}
input:focus,select:focus,textarea:focus{border-color:#0284c7;box-shadow:0 0 0 3px rgba(2,132,199,.08);background:#fff;}
textarea{resize:vertical;min-height:70px;}
.req{color:#ef4444;}
.hint{font-size:13px;color:#000;margin-top:4px;}
.field-error{font-size:13px;color:#dc2626;margin-top:4px;display:flex;align-items:center;gap:3px;}
.field-error::before{content:'⚠';}
input.is-err,select.is-err,textarea.is-err{border-color:#dc2626;}
.err-banner{background:#fef2f2;border:1px solid #fca5a5;border-radius:14px;padding:14px 18px;margin-bottom:20px;max-width:680px;}
.err-banner-title{font-size:15px;font-weight:800;color:#b91c1c;margin:0 0 6px;}
.err-banner ul{margin:0;padding-left:18px;}
.err-banner li{font-size:14px;color:#dc2626;margin-bottom:3px;}

/* Amount hint */
.amount-hint{background:#e0f2fe;border-radius:12px;padding:12px 16px;font-size:14px;color:#0369a1;font-weight:600;margin-top:10px;display:flex;align-items:center;gap:8px;}

/* Actions */
.form-actions{display:flex;gap:12px;align-items:center;margin-top:24px;flex-wrap:wrap;}
.btn-save{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(2,132,199,.3);transition:transform .2s;}
.btn-save:hover{transform:translateY(-2px);}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;color:#000;font-size:16px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:14px;border:1.5px solid #e5e7eb;background:#fff;}

@media (max-width: 768px) {
  .wrapper,
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 0 !important;
  }
  .page-container {
    padding: 0 !important;
  }
  .pf {
    padding: 16px 12px 40px;
  }
  .card-body {
    padding: 16px 14px !important;
  }
  .pg-hd {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px !important;
  }
  .form-actions {
    flex-direction: column;
    align-items: stretch;
    gap: 10px !important;
  }
  .btn-save, .btn-cancel {
    width: 100%;
    justify-content: center;
    box-sizing: border-box;
  }
}
</style>

<div class="pf">

    <!-- Header -->
    <div class="pg-hd">
        <a href="<?= base_url('admin/rental-billing') ?>" class="back-btn">
            <i class="ri-arrow-left-line"></i> Billing
        </a>
        <div>
            <h1 class="pg-title">Create Manual Invoice<?= help_button('admin.rental_billing.form') ?></h1>
            <p class="pg-sub">Step 26 — Use Auto-Generate for schedule-based billing, or enter a fixed amount here</p>
        </div>
    </div>

    <!-- Error banner -->
    <?php if (!empty($errors)): ?>
    <div class="err-banner">
        <p class="err-banner-title"><i class="ri-error-warning-line"></i> Please fix the following:</p>
        <ul>
            <?php foreach ($errors as $msg): ?><li><?= esc($msg) ?></li><?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="post" action="<?= base_url('admin/rental-billing/store') ?>">
        <?= csrf_field() ?>

        <!-- Affiliate & School -->
        <div class="ds-card form-card">
            <div class="ds-card-hd">
                <div class="card-icon" style="background:#e0f2fe;"><i class="ri-home-office-line" style="color:#0284c7;"></i></div>
                <h3 class="card-title">Affiliate & School</h3>
            </div>
            <div class="card-body">
                <div class="r2">
                    <div class="mb">
                        <label>Rental Affiliate <span class="req">*</span></label>
                        <?php
                            $selAff    = old('affiliate_id', $affiliateId ?? '');
                            $isAffAdmin = ($role === 'affiliate_admin');
                        ?>
                        <select name="affiliate_id" <?= $isAffAdmin ? 'disabled' : '' ?>
                                class="<?= isset($errors['affiliate_id']) ? 'is-err' : '' ?>">
                            <option value="">— Select —</option>
                            <?php foreach ($affiliates as $a): ?>
                                <option value="<?= $a['id'] ?>" <?= (int)$selAff === (int)$a['id'] ? 'selected' : '' ?>>
                                    <?= esc($a['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($isAffAdmin): ?><input type="hidden" name="affiliate_id" value="<?= (int)$affiliateId ?>"><?php endif; ?>
                        <?php if (!empty($errors['affiliate_id'])): ?><div class="field-error"><?= esc($errors['affiliate_id']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb">
                        <label>School <span class="req">*</span></label>
                        <?php
                            $selSch    = old('school_id', $schoolId ?? '');
                            $isSchFixed = in_array($role, ['school_admin','staff']) || ($isAffAdmin && $schoolId);
                        ?>
                        <select name="school_id" <?= $isSchFixed ? 'disabled' : '' ?>
                                class="<?= isset($errors['school_id']) ? 'is-err' : '' ?>">
                            <option value="">— Select —</option>
                            <?php foreach ($schools as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= (int)$selSch === (int)$s['id'] ? 'selected' : '' ?>>
                                    <?= esc($s['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($isSchFixed): ?><input type="hidden" name="school_id" value="<?= (int)$selSch ?>"><?php endif; ?>
                        <?php if (!empty($errors['school_id'])): ?><div class="field-error"><?= esc($errors['school_id']) ?></div><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Billing period -->
        <div class="ds-card form-card">
            <div class="ds-card-hd">
                <div class="card-icon" style="background:#e0f2fe;"><i class="ri-calendar-line" style="color:#0284c7;"></i></div>
                <h3 class="card-title">Billing Period</h3>
            </div>
            <div class="card-body">
                <div class="r2">
                    <div class="mb">
                        <label>Period Start <span class="req">*</span></label>
                        <input type="date" name="period_start" required
                               value="<?= esc(old('period_start', date('Y-m-01'))) ?>"
                               class="<?= isset($errors['period_start']) ? 'is-err' : '' ?>">
                        <?php if (!empty($errors['period_start'])): ?><div class="field-error"><?= esc($errors['period_start']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb">
                        <label>Period End <span class="req">*</span></label>
                        <input type="date" name="period_end" required
                               value="<?= esc(old('period_end', date('Y-m-t'))) ?>"
                               class="<?= isset($errors['period_end']) ? 'is-err' : '' ?>">
                        <?php if (!empty($errors['period_end'])): ?><div class="field-error"><?= esc($errors['period_end']) ?></div><?php endif; ?>
                    </div>
                </div>
                <div id="dur_hint" style="display:none;" class="amount-hint">
                    <i class="ri-calendar-line"></i>
                    <span id="dur_text"></span>
                </div>
            </div>
        </div>

        <!-- Amount & notes -->
        <div class="ds-card form-card">
            <div class="ds-card-hd">
                <div class="card-icon" style="background:#e0f2fe;"><i class="ri-money-rupee-circle-line" style="color:#0284c7;"></i></div>
                <h3 class="card-title">Amount & Notes</h3>
            </div>
            <div class="card-body">
                <div class="mb">
                    <label>Invoice Amount ($) <span class="req">*</span></label>
                    <input type="number" name="amount" required min="0.01" step="0.01"
                           placeholder="e.g. 5000.00"
                           value="<?= esc(old('amount', '')) ?>"
                           class="<?= isset($errors['amount']) ? 'is-err' : '' ?>">
                    <div class="hint">For auto-calculation from the weekly schedule, use <strong>Auto-Generate</strong> on the billing list page.</div>
                    <?php if (!empty($errors['amount'])): ?><div class="field-error"><?= esc($errors['amount']) ?></div><?php endif; ?>
                </div>
                <div class="mb">
                    <label>Notes (optional)</label>
                    <textarea name="notes" placeholder="Any additional billing notes…"><?= esc(old('notes', '')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-save">
                <i class="ri-save-line"></i> Create Invoice
            </button>
            <a href="<?= base_url('admin/rental-billing') ?>" class="btn-cancel">
                <i class="ri-close-line"></i> Cancel
            </a>
        </div>
    </form>
</div>

<script>
const startEl = document.querySelector('input[name="period_start"]');
const endEl   = document.querySelector('input[name="period_end"]');
const hint    = document.getElementById('dur_hint');
const hintTxt = document.getElementById('dur_text');

function updatePeriodHint() {
    const s = startEl.value, e = endEl.value;
    if (s && e && e >= s) {
        const d1 = new Date(s + 'T00:00:00');
        const d2 = new Date(e + 'T00:00:00');
        const days = Math.round((d2 - d1) / 86400000) + 1;
        const weeks = Math.round(days / 7 * 10) / 10;
        hintTxt.textContent = days + ' days ≈ ' + weeks + ' weeks';
        hint.style.display = 'flex';
    } else {
        hint.style.display = 'none';
    }
}
startEl.addEventListener('change', updatePeriodHint);
endEl.addEventListener('change',   updatePeriodHint);
updatePeriodHint();
</script>
<?= $this->endSection() ?>
