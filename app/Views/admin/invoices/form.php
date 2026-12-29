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
/* Card chrome comes from the design system (.ds-card). Only the
   properties ds-card does not provide are scoped here. */
.form-card{max-width:680px;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;}
.card-icon{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;background:#e0f2fe;}
.card-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:22px;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
@media(max-width:640px){.r2{grid-template-columns:1fr;}}
.mb{margin-bottom:16px;}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:7px;}
input,select,textarea{width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:16px;font-family:inherit;color:#111111;background:#fafafa;outline:none;box-sizing:border-box;}
input:focus,select:focus,textarea:focus{border-color:#0284c7;box-shadow:0 0 0 3px rgba(2,132,199,.08);background:#fff;}
textarea{resize:vertical;min-height:70px;}
.req{color:#ef4444;}
.hint{font-size:13px;color:#000;margin-top:4px;}
.field-error{font-size:13px;color:#dc2626;margin-top:4px;}
input.is-err,select.is-err{border-color:#dc2626;}
.err-banner{background:#fef2f2;border:1px solid #fca5a5;border-radius:14px;padding:14px 18px;margin-bottom:20px;max-width:680px;}
.err-banner ul{margin:0;padding-left:18px;}
.err-banner li{font-size:14px;color:#dc2626;}
.form-actions{display:flex;gap:12px;align-items:center;margin-top:24px;}
.btn-save{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(2,132,199,.3);}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;color:#000;font-size:16px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:14px;border:1.5px solid #e5e7eb;background:#fff;}
</style>

<div class="pf">
    <div class="pg-hd">
        <a data-back href="<?= base_url('admin/invoices') ?>" class="back-btn"><i class="ri-arrow-left-line"></i> Invoices</a>
        <div>
            <h1 class="pg-title">Create Invoice<?= help_button('admin.invoices.form') ?></h1>
            <p class="pg-sub">Step 28 — Issue a single fee invoice to a student</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="err-banner">
        <ul><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="post" action="<?= base_url('admin/invoices/store') ?>">
        <?= csrf_field() ?>

        <div class="ds-card form-card">
            <div class="ds-card-hd"><div class="card-icon"><i class="ri-user-line" style="color:#0284c7;"></i></div><h3 class="card-title">Student &amp; Fee</h3></div>
            <div class="card-body">
                <div class="mb">
                    <label>Student <span class="req">*</span></label>
                    <select name="student_id" id="student_id" required class="ui-select <?= isset($errors['student_id']) ? 'is-err' : '' ?>">
                        <option value="">— Select Student —</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= old('student_id') == $s['id'] ? 'selected' : '' ?>>
                                <?= esc($s['name']) ?> (<?= esc($s['student_login_id'] ?? '') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['student_id'])): ?><div class="field-error"><?= esc($errors['student_id']) ?></div><?php endif; ?>
                </div>
                <div class="mb">
                    <label>Link to Enrollment (optional)</label>
                    <select name="enrollment_id" id="enrollment_id">
                        <option value="">— None —</option>
                    </select>
                    <div class="hint">Pick a student first to load their active class enrollments.</div>
                </div>
                <div class="r2">
                    <div class="mb">
                        <label>Fee Type <span class="req">*</span></label>
                        <select name="invoice_type" required class="<?= isset($errors['invoice_type']) ? 'is-err' : '' ?>">
                            <?php foreach ($types as $k => $label): ?>
                                <option value="<?= $k ?>" <?= old('invoice_type') === $k ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb">
                        <label>Amount ($) <span class="req">*</span></label>
                        <input type="number" name="payable_amount" id="payable_amount" required min="0.01" step="0.01"
                               value="<?= esc(old('payable_amount')) ?>" placeholder="0.00"
                               class="<?= isset($errors['payable_amount']) ? 'is-err' : '' ?>">
                        <?php if (isset($errors['payable_amount'])): ?><div class="field-error"><?= esc($errors['payable_amount']) ?></div><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="ds-card form-card">
            <div class="ds-card-hd"><div class="card-icon"><i class="ri-calendar-line" style="color:#0284c7;"></i></div><h3 class="card-title">Due Date &amp; Notes</h3></div>
            <div class="card-body">
                <div class="mb">
                    <label>Due Date</label>
                    <input type="date" name="due_date" value="<?= esc(old('due_date', date('Y-m-d', strtotime('+15 days')))) ?>">
                </div>
                <div class="mb">
                    <label>Notes</label>
                    <textarea name="notes" placeholder="Optional notes for this invoice…"><?= esc(old('notes')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-save"><i class="ri-save-line"></i> Create Invoice</button>
            <a href="<?= base_url('admin/invoices') ?>" class="btn-cancel"><i class="ri-close-line"></i> Cancel</a>
        </div>
    </form>
</div>

<script>
document.getElementById('student_id').addEventListener('change', function () {
    const sid = this.value;
    const sel = document.getElementById('enrollment_id');
    const amt = document.getElementById('payable_amount');
    sel.innerHTML = '<option value="">— None —</option>';
    if (!sid) return;
    fetch('<?= base_url('admin/invoices/enrollments/') ?>' + sid)
        .then(r => r.json())
        .then(data => {
            data.forEach(e => {
                const o = document.createElement('option');
                o.value = e.id;
                const isAmt = e.discount_type === 'amount';   // V5.6.000: % or fixed $
                o.textContent = e.class_name + ' (Fee $' + parseFloat(e.class_fee).toFixed(0)
                    + (e.discount > 0 ? ', -' + (isAmt ? '$' + parseFloat(e.discount).toFixed(2).replace(/\.00$/, '') : parseFloat(e.discount) + '%') : '') + ')';
                o.dataset.fee = e.class_fee;
                o.dataset.discount = e.discount;
                o.dataset.discountType = isAmt ? 'amount' : 'percent';
                sel.appendChild(o);
            });
        });
});
// When an enrollment is chosen, prefill the amount with the discounted class fee
document.getElementById('enrollment_id').addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    if (opt && opt.dataset.fee) {
        const fee = parseFloat(opt.dataset.fee);
        const disc = parseFloat(opt.dataset.discount || 0);
        // Same rule as App\Libraries\EnrollmentDiscount::payable().
        const net = opt.dataset.discountType === 'amount'
            ? Math.max(0, fee - Math.max(0, disc))
            : fee * (1 - Math.min(100, Math.max(0, disc)) / 100);
        document.getElementById('payable_amount').value = net.toFixed(2);
    }
});
</script>
<?= $this->endSection() ?>
