<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pf{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;gap:12px;margin-bottom:24px;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:3px 0 0;}
.back-btn{display:inline-flex;align-items:center;gap:5px;padding:8px 14px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:14px;font-weight:700;color:#374151;text-decoration:none;}
.back-btn:hover{border-color:#0ea5e9;color:#0369a1;}
/* Card chrome comes from the design system (.ds-card). Only the
   properties ds-card does not provide are scoped here. */
.form-card{max-width:720px;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;}
.card-icon{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;background:#e0f2fe;}
.card-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:22px;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.r3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;}
@media(max-width:640px){.r2,.r3{grid-template-columns:1fr;}}
.mb{margin-bottom:16px;}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:7px;}
input,select,textarea{width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:16px;font-family:inherit;color:#111111;background:#fafafa;outline:none;box-sizing:border-box;}
input:focus,select:focus,textarea:focus{border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.08);background:#fff;}
textarea{resize:vertical;min-height:80px;}
.req{color:#ef4444;}
.field-error{font-size:13px;color:#dc2626;margin-top:4px;}
input.is-err,select.is-err{border-color:#dc2626;}
.err-banner{background:#fef2f2;border:1px solid #fca5a5;border-radius:14px;padding:14px 18px;margin-bottom:20px;max-width:720px;}
.err-banner ul{margin:0;padding-left:18px;}
.err-banner li{font-size:14px;color:#dc2626;}
.form-actions{display:flex;gap:12px;align-items:center;margin-top:24px;}
.btn-save{display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(17,17,17,.3);}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;color:#000;font-size:16px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:14px;border:1.5px solid #e5e7eb;background:#fff;}
</style>

<div class="pf">
    <?php $isEdit = !empty($event); ?>
    <div class="pg-hd">
        <a data-back href="<?= base_url($isEdit ? 'admin/school-events/view/'.$event['id'] : 'admin/school-events') ?>" class="back-btn"><i class="ri-arrow-left-line"></i> Back</a>
        <div>
            <h1 class="pg-title"><?= esc($title) ?><?= help_button(help_page_key()) /* admin.school-events.create | .edit */ ?></h1>
            <p class="pg-sub">Event details</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="err-banner"><ul><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="<?= base_url($isEdit ? 'admin/school-events/update/'.$event['id'] : 'admin/school-events/store') ?>">
        <?= csrf_field() ?>
        <div class="ds-card form-card">
            <div class="ds-card-hd"><div class="card-icon"><i class="ri-calendar-event-line" style="color:#0369a1;"></i></div><h3 class="card-title">Event Details</h3></div>
            <div class="card-body">
                <div class="r2">
                    <div class="mb">
                        <label>Event Name <span class="req">*</span></label>
                        <input type="text" name="name" data-tour="event-form-name" required value="<?= esc(old('name', $isEdit ? $event['name'] : '')) ?>"
                               placeholder="e.g. Ananya's Arangetram" class="<?= isset($errors['name']) ? 'is-err' : '' ?>">
                        <?php if (isset($errors['name'])): ?><div class="field-error"><?= esc($errors['name']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb">
                        <label>Type <span class="req">*</span></label>
                        <select name="type" required>
                            <?php foreach ($types as $k => $label): ?>
                                <option value="<?= $k ?>" <?= old('type', $isEdit ? $event['type'] : '') === $k ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb">
                    <label>Description</label>
                    <textarea name="description" placeholder="About this event…"><?= esc(old('description', $isEdit ? $event['description'] : '')) ?></textarea>
                </div>
                <div class="mb">
                    <label>Venue</label>
                    <input type="text" name="venue" data-tour="event-form-details" value="<?= esc(old('venue', $isEdit ? $event['venue'] : '')) ?>" placeholder="e.g. Music Academy, Chennai">
                </div>
                <div class="r3">
                    <div class="mb">
                        <label>Date</label>
                        <input type="date" name="event_date" value="<?= esc(old('event_date', $isEdit ? $event['event_date'] : '')) ?>">
                    </div>
                    <div class="mb">
                        <label>Start Time</label>
                        <input type="time" name="start_time" value="<?= esc(old('start_time', $isEdit ? $event['start_time'] : '')) ?>">
                    </div>
                    <div class="mb">
                        <label>End Time</label>
                        <input type="time" name="end_time" value="<?= esc(old('end_time', $isEdit ? $event['end_time'] : '')) ?>">
                    </div>
                </div>
                <div class="mb" style="max-width:240px;">
                    <label>Status</label>
                    <select name="status">
                        <?php foreach (['planning','open','closed','completed','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= old('status', $isEdit ? $event['status'] : 'planning') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-save" data-tour="event-form-save"><i class="ri-save-line"></i> <?= $isEdit ? 'Update Event' : 'Create Event' ?></button>
            <a href="<?= base_url('admin/school-events') ?>" class="btn-cancel"><i class="ri-close-line"></i> Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
