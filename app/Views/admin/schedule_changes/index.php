<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:4px 0 0;}
.btn-primary{display:inline-flex;align-items:center;gap:6px;background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;border:none;border-radius:12px;padding:10px 18px;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none;box-shadow:0 4px 14px rgba(2,132,199,.28);}
.kpi-row{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:20px;}
@media(max-width:700px){.kpi-row{grid-template-columns:1fr;}}
.kpi{background:#fff;border-radius:16px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);padding:14px 18px;}
.kpi-val{font-size:24px;font-weight:900;color:#111111;}
.kpi-lbl{font-size:12px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.7px;margin-top:3px;}
.kpi.k-pend .kpi-val{color:#d97706;}.kpi.k-app .kpi-val{color:#059669;}.kpi.k-rej .kpi-val{color:#dc2626;}
.tbl-wrap{background:#fff;border-radius:18px;border:1px solid #e5e7eb;overflow:hidden;}
table{width:100%;border-collapse:collapse;}
th{font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;padding:10px 14px;border-bottom:1px solid #f1f2f4;text-align:left;background:#f9fafb;white-space:nowrap;}
td{padding:11px 14px;border-bottom:1px solid #f5f6f8;font-size:15px;color:#374151;vertical-align:middle;}
tr:last-child td{border-bottom:none;}
.badge{border-radius:6px;padding:3px 9px;font-size:12px;font-weight:800;display:inline-block;}
.s-pending{background:#fef3c7;color:#92400e;}.s-approved{background:#d1fae5;color:#065f46;}.s-rejected{background:#fee2e2;color:#991b1b;}
.move{display:inline-flex;align-items:center;gap:6px;font-weight:700;}
.move .arr{color:#0284c7;}
.act-btn{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:7px;border:none;cursor:pointer;}
.a-ok{background:#d1fae5;color:#065f46;}.a-no{background:#fee2e2;color:#991b1b;}
.empty{text-align:center;padding:50px 20px;}.empty .ic{font-size:44px;margin-bottom:8px;}.empty p{font-size:16px;color:#000;}
.modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;align-items:center;justify-content:center;padding:16px;}
.modal-bg.show{display:flex;}
.nmodal{background:#fff;border-radius:20px;padding:26px;width:520px;max-width:100%;box-shadow:0 20px 60px rgba(0,0,0,.18);}
.modal-title{font-size:18px;font-weight:900;color:#111111;margin:0 0 18px;display:flex;align-items:center;gap:8px;}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:6px;}
.fld{margin-bottom:14px;}
input,select,textarea{width:100%;padding:10px 13px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:15px;font-family:inherit;outline:none;box-sizing:border-box;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.day-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;}
.day-opt{text-align:center;padding:9px 2px;border:1.5px solid #e5e7eb;border-radius:9px;font-size:13px;font-weight:700;cursor:pointer;}
.day-opt input{display:none;}.day-opt.on{background:#e0f2fe;border-color:#0284c7;color:#0369a1;}
.modal-row{display:flex;gap:10px;justify-content:flex-end;margin-top:8px;}
.btn-cancel{padding:9px 18px;border-radius:10px;border:1.5px solid #e5e7eb;background:#fff;font-size:15px;font-weight:700;cursor:pointer;}
.btn-save{padding:9px 20px;border-radius:10px;border:none;background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;font-size:15px;font-weight:800;cursor:pointer;}
</style>

<?php $DAYS=['Sun','Mon','Tue','Wed','Thu','Fri','Sat']; ?>

<div class="pg">
    <div class="pg-hd">
        <div>
            <h1 class="pg-title">Schedule Change Requests<?= help_button('admin.schedule_changes') ?></h1>
            <p class="pg-sub">Step 23E — Affiliates request slot moves; school approves (with conflict check)</p>
        </div>
        <?php if ($canSubmit && !empty($slots)): ?>
        <button class="btn-primary" onclick="document.getElementById('scrModal').classList.add('show')"><i class="ri-add-line"></i> Request Change</button>
        <?php endif; ?>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;font-weight:600;"><i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;font-weight:600;"><i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <div class="kpi-row">
        <div class="ds-kpi k-pend"><div class="kpi-val"><?= $stats['pending'] ?></div><div class="kpi-lbl">Pending</div></div>
        <div class="ds-kpi k-app"><div class="kpi-val"><?= $stats['approved'] ?></div><div class="kpi-lbl">Approved</div></div>
        <div class="ds-kpi k-rej"><div class="kpi-val"><?= $stats['rejected'] ?></div><div class="kpi-lbl">Rejected</div></div>
    </div>

    <div class="ds-tbl">
        <?php if (empty($requests)): ?>
            <div class="ds-empty"><div class="ic">🔁</div><p>No schedule change requests.</p></div>
        <?php else: ?>
        <table>
            <thead><tr><th>Affiliate</th><th>Slot</th><th>Move</th><th>New Time</th><th>Reason</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td style="font-weight:700;font-size:14px;"><?= esc($r['affiliate_name'] ?? '—') ?></td>
                    <td style="font-size:14px;"><?= esc($r['slot_label'] ?: ($r['location_name'] ?? 'Slot')) ?></td>
                    <td><span class="move"><?= $DAYS[$r['original_day']] ?? '?' ?> <span class="arr">→</span> <?= $DAYS[$r['new_day']] ?? '?' ?></span></td>
                    <td style="font-size:14px;"><?= date('g:i A', strtotime($r['start_time'])) ?> – <?= date('g:i A', strtotime($r['end_time'])) ?></td>
                    <td style="font-size:13px;color:#000;max-width:200px;"><?= esc($r['reason'] ?: '—') ?></td>
                    <td><span class="ds-badge s-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                    <td>
                        <?php if ($r['status']==='pending' && $canReview): ?>
                        <div style="display:flex;gap:5px;">
                            <form method="post" action="<?= base_url('admin/schedule-changes/approve/'.$r['id']) ?>"><?= csrf_field() ?><button class="act-btn a-ok" title="Approve"><i class="ri-check-line"></i></button></form>
                            <form method="post" action="<?= base_url('admin/schedule-changes/reject/'.$r['id']) ?>"><?= csrf_field() ?><button class="act-btn a-no" title="Reject"><i class="ri-close-line"></i></button></form>
                        </div>
                        <?php elseif ($r['reviewer']): ?>
                        <span style="font-size:13px;color:#000;">by <?= esc($r['reviewer']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Request modal -->
<div class="modal-bg" id="scrModal">
    <div class="nmodal">
        <h3 class="modal-title"><i class="ri-calendar-todo-line" style="color:#0284c7;"></i> Request Schedule Change</h3>
        <form method="post" action="<?= base_url('admin/schedule-changes/submit') ?>">
            <?= csrf_field() ?>
            <div class="fld">
                <label>Schedule Slot to Move <span style="color:#ef4444;">*</span></label>
                <select name="rental_schedule_id" id="slotSel" required onchange="prefill()">
                    <option value="">— Select slot —</option>
                    <?php foreach ($slots as $s): ?>
                        <option value="<?= $s['id'] ?>" data-st="<?= $s['start_time'] ?>" data-et="<?= $s['end_time'] ?>" data-day="<?= $s['day_of_week'] ?>">
                            <?= $DAYS[$s['day_of_week']] ?? '?' ?> <?= date('g:i A', strtotime($s['start_time'])) ?>–<?= date('g:i A', strtotime($s['end_time'])) ?>
                            · <?= esc($s['affiliate_name'] ?? '') ?> <?= $s['label'] ? '('.esc($s['label']).')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fld">
                <label>Move To Day <span style="color:#ef4444;">*</span></label>
                <div class="day-grid">
                    <?php foreach ($DAYS as $i => $d): ?>
                        <label class="day-opt" data-day="<?= $i ?>"><input type="radio" name="new_day" value="<?= $i ?>" required> <?= $d ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="r2">
                <div class="fld"><label>Start Time <span style="color:#ef4444;">*</span></label><input type="time" name="start_time" id="stIn" required></div>
                <div class="fld"><label>End Time <span style="color:#ef4444;">*</span></label><input type="time" name="end_time" id="etIn" required></div>
            </div>
            <div class="fld"><label>Reason</label><textarea name="reason" style="min-height:60px;resize:vertical;" placeholder="Why is the change needed?"></textarea></div>
            <div class="modal-row">
                <button type="button" class="btn-cancel" onclick="document.getElementById('scrModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="btn-save">Submit Request</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('scrModal')?.addEventListener('click',e=>{if(e.target.id==='scrModal')e.currentTarget.classList.remove('show');});
document.querySelectorAll('.day-opt').forEach(o=>o.querySelector('input').addEventListener('change',()=>{
    document.querySelectorAll('.day-opt').forEach(x=>x.classList.remove('on')); o.classList.add('on');
}));
function prefill(){
    const o=document.getElementById('slotSel').selectedOptions[0];
    if(o && o.dataset.st){ document.getElementById('stIn').value=o.dataset.st.substring(0,5); document.getElementById('etIn').value=o.dataset.et.substring(0,5); }
}
</script>
<?= $this->endSection() ?>
