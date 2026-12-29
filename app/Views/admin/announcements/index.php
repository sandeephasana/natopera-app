<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px;}
.pg-title{font-size:22px;font-weight:900;color:var(--text-primary);margin:0;}
.pg-sub{font-size:14px;color:var(--text-secondary);margin:4px 0 0;}
.btn-primary{display:inline-flex;align-items:center;gap:6px;background:var(--accent-grad);color:#fff;border:none;border-radius:12px;padding:10px 18px;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none;box-shadow:0 4px 14px rgba(56, 189, 248,.28);}
.kpi-row{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:20px;}
@media(max-width:700px){.kpi-row{grid-template-columns:1fr;}}
.kpi{background:var(--card-surface);border-radius:16px;border:1px solid var(--border-default);box-shadow:var(--shadow-card);padding:14px 18px;}
.kpi-val{font-size:24px;font-weight:900;color:var(--text-primary);}
.kpi-lbl{font-size:12px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.7px;margin-top:3px;}

.list{display:flex;flex-direction:column;gap:12px;}
.ann{background:var(--card-surface);border-radius:16px;border:1px solid var(--border-default);box-shadow:var(--shadow-card);padding:16px 18px;position:relative;}
.ann.pinned{border-color:var(--accent);background:linear-gradient(var(--card-surface),var(--ic-purple));}
.ann-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;}
.ann-title{font-size:17px;font-weight:800;color:var(--text-primary);margin:0;display:flex;align-items:center;gap:8px;}
.ann-body{font-size:15px;color:var(--text-body);margin:8px 0 10px;line-height:1.55;white-space:pre-wrap;}
.ann-meta{display:flex;gap:14px;flex-wrap:wrap;font-size:13px;color:var(--text-secondary);}
.ann-meta b{color:var(--text-secondary);font-weight:700;}
.aud{display:inline-block;background:var(--ic-purple);color:var(--accent-text);border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;text-transform:capitalize;margin-right:4px;}
.pin-flag{color:#38bdf8;font-size:17px;}
.expired{opacity:.55;}
.act{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:7px;border:none;cursor:pointer;text-decoration:none;}
.a-pin{background:var(--ic-pink);color:var(--accent-2);}.a-edit{background:var(--ic-blue);color:var(--text-info);}.a-del{background:var(--ic-red);color:var(--text-danger);}
.acts{display:flex;gap:5px;}
.empty{text-align:center;padding:50px 20px;background:var(--card-surface);border-radius:16px;border:1px solid var(--border-default);}
.empty .ic{font-size:44px;margin-bottom:8px;}.empty p{font-size:16px;color:var(--text-secondary);}

.modal-bg{display:none;position:fixed;inset:0;background:rgba(12, 13, 16,.72);z-index:2000;align-items:center;justify-content:center;padding:16px;}
.modal-bg.show{display:flex;}
.nmodal{background:var(--card-surface);border-radius:20px;padding:26px;width:560px;max-width:100%;max-height:90vh;overflow:auto;border:1px solid var(--border-default);box-shadow:var(--shadow-modal);color:var(--text-primary);}
.modal-title{font-size:18px;font-weight:900;color:var(--text-primary);margin:0 0 18px;display:flex;align-items:center;gap:8px;}
label{display:block;font-size:14px;font-weight:700;color:var(--text-body);margin-bottom:6px;}
.fld{margin-bottom:14px;}
input,select,textarea{width:100%;padding:10px 13px;background:var(--bg-field);border:1.5px solid var(--border-field);color:var(--text-primary);border-radius:10px;font-size:15px;font-family:inherit;outline:none;box-sizing:border-box;}
input:focus,select:focus,textarea:focus{border-color:var(--border-focus);}
textarea{resize:vertical;min-height:90px;}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
@media(max-width:560px){.row2{grid-template-columns:1fr;}}
.aud-chips{display:flex;flex-wrap:wrap;gap:8px;}
.aud-chip{display:inline-flex;align-items:center;gap:5px;background:var(--border-subtle);border:1.5px solid transparent;border-radius:9px;padding:7px 12px;font-size:14px;font-weight:700;color:var(--text-body);cursor:pointer;user-select:none;}
.aud-chip input{display:none;}
.aud-chip.on{background:var(--ic-purple);border-color:var(--accent);color:var(--accent-text);}
.chk{display:flex;align-items:center;gap:8px;font-size:15px;font-weight:700;color:var(--text-body);}
.chk input{width:auto;}
.modal-row{display:flex;gap:10px;justify-content:flex-end;margin-top:8px;}
.btn-cancel{padding:9px 18px;border-radius:10px;border:1.5px solid var(--border-default);background:var(--card-surface);color:var(--text-body);font-size:15px;font-weight:700;cursor:pointer;}
.btn-cancel:hover{border-color:var(--accent);color:var(--accent);}
.btn-save{padding:9px 20px;border-radius:10px;border:none;background:var(--accent-grad);color:#fff;font-size:15px;font-weight:800;cursor:pointer;}
.err{background:var(--bg-danger);border:1px solid var(--border-default);border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:14px;color:var(--text-danger);}
</style>

<div class="pg">
    <div class="pg-hd">
        <div>
            <h1 class="pg-title">Announcements<?= help_button('admin.announcements') ?></h1>
            <p class="pg-sub">Step 36 — Broadcast to students, teachers &amp; staff (auto-sends in-app notifications)</p>
        </div>
        <button class="btn-primary" onclick="openAnn()"><i class="ri-add-line"></i> New Announcement</button>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
    <div style="background:var(--bg-success);border:1px solid var(--border-default);border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:var(--text-success);font-weight:600;"><i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
    <div style="background:var(--bg-danger);border:1px solid var(--border-default);border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:var(--text-danger);font-weight:600;"><i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
    <div class="err"><?php foreach ($errors as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <div class="kpi-row">
        <div class="ds-kpi"><div class="kpi-val"><?= $stats['total'] ?></div><div class="kpi-lbl">Total</div></div>
        <div class="ds-kpi"><div class="kpi-val"><?= $stats['active'] ?></div><div class="kpi-lbl">Active</div></div>
        <div class="ds-kpi"><div class="kpi-val"><?= $stats['pinned'] ?></div><div class="kpi-lbl">Pinned</div></div>
    </div>

    <?php if (empty($announcements)): ?>
        <div class="ds-empty"><div class="ic">📣</div><p>No announcements yet. Post your first one.</p></div>
    <?php else: ?>
    <div class="list">
        <?php foreach ($announcements as $a):
            $expired = $a['expires_at'] && $a['expires_at'] < date('Y-m-d H:i:s');
            $auds = array_filter(array_map('trim', explode(',', $a['audience'] ?? 'all')));
        ?>
        <div class="ann <?= $a['pinned'] ? 'pinned' : '' ?> <?= $expired ? 'expired' : '' ?>">
            <div class="ann-top">
                <h3 class="ann-title">
                    <?php if ($a['pinned']): ?><i class="ri-pushpin-2-fill pin-flag"></i><?php endif; ?>
                    <?= esc($a['title']) ?>
                </h3>
                <div class="acts">
                    <form method="post" action="<?= base_url('admin/announcements/pin/'.$a['id']) ?>"><?= csrf_field() ?>
                        <button class="act a-pin" title="<?= $a['pinned']?'Unpin':'Pin' ?>"><i class="ri-pushpin-line"></i></button>
                    </form>
                    <button class="act a-edit" title="Edit" onclick='openAnn(<?= json_encode($a, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="ri-edit-line"></i></button>
                    <form method="post" action="<?= base_url('admin/announcements/delete/'.$a['id']) ?>" onsubmit="return confirm('Delete announcement?');"><?= csrf_field() ?>
                        <button class="act a-del" title="Delete"><i class="ri-delete-bin-line"></i></button>
                    </form>
                </div>
            </div>
            <div class="ann-body"><?= esc($a['body']) ?></div>
            <div class="ann-meta">
                <span><?php foreach ($auds as $au): ?><span class="aud"><?= esc($au) ?></span><?php endforeach; ?></span>
                <?php if (!empty($a['class_name'])): ?><span><b>Class:</b> <?= esc($a['class_name']) ?></span><?php endif; ?>
                <span><b>By:</b> <?= esc($a['author_name'] ?? '—') ?></span>
                <span><b>Posted:</b> <?= date('d M Y', strtotime($a['created_at'])) ?></span>
                <?php if ($a['expires_at']): ?><span><b><?= $expired?'Expired':'Expires' ?>:</b> <?= date('d M Y', strtotime($a['expires_at'])) ?></span><?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Create/Edit modal -->
<div class="modal-bg" id="annModal">
    <div class="nmodal">
        <h3 class="modal-title" id="annTitle"><i class="ri-megaphone-line" style="color:#0369a1;"></i> New Announcement</h3>
        <form method="post" id="annForm">
            <?= csrf_field() ?>
            <div class="fld"><label>Title <span style="color:#ef4444;">*</span></label><input type="text" name="title" id="f_title" required></div>
            <div class="fld"><label>Message <span style="color:#ef4444;">*</span></label><textarea name="body" id="f_body" required></textarea></div>
            <div class="fld">
                <label>Audience</label>
                <div class="aud-chips" id="audChips">
                    <?php foreach ($audiences as $au): ?>
                        <label class="aud-chip" data-aud="<?= $au ?>"><input type="checkbox" name="audience[]" value="<?= $au ?>"> <?= ucfirst($au) ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="row2">
                <div class="fld">
                    <label>Class (optional)</label>
                    <select name="class_id" id="f_class"><option value="">— All / not class-specific —</option>
                        <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="fld"><label>Expires (optional)</label><input type="date" name="expires_at" id="f_exp"></div>
            </div>
            <div class="fld"><label class="chk"><input type="checkbox" name="pinned" id="f_pin" value="1"> Pin to top</label></div>
            <div class="modal-row">
                <button type="button" class="btn-cancel" onclick="closeAnn()">Cancel</button>
                <button type="submit" class="btn-save">Post Announcement</button>
            </div>
        </form>
    </div>
</div>

<script>
const ANN_BASE = '<?= base_url('admin/announcements') ?>';
function closeAnn(){ document.getElementById('annModal').classList.remove('show'); }
document.getElementById('annModal').addEventListener('click',e=>{if(e.target.id==='annModal')closeAnn();});
document.querySelectorAll('.aud-chip').forEach(ch=>{
    const cb=ch.querySelector('input');
    cb.addEventListener('change',()=>ch.classList.toggle('on',cb.checked));
});
function setAud(list){
    document.querySelectorAll('.aud-chip').forEach(ch=>{
        const on = list.includes(ch.dataset.aud);
        ch.querySelector('input').checked = on;
        ch.classList.toggle('on', on);
    });
}
function openAnn(a){
    const f=document.getElementById('annForm');
    if(a){
        f.action = ANN_BASE+'/update/'+a.id;
        document.getElementById('annTitle').innerHTML='<i class="ri-edit-line" style="color:#0369a1;"></i> Edit Announcement';
        f_title.value=a.title||''; f_body.value=a.body||'';
        f_class.value=a.class_id||''; f_pin.checked=!!parseInt(a.pinned);
        f_exp.value = a.expires_at ? a.expires_at.substring(0,10) : '';
        setAud((a.audience||'all').split(',').map(s=>s.trim()));
    }else{
        f.reset(); f.action = ANN_BASE+'/store';
        document.getElementById('annTitle').innerHTML='<i class="ri-megaphone-line" style="color:#0369a1;"></i> New Announcement';
        setAud(['all']);
    }
    document.getElementById('annModal').classList.add('show');
}
</script>
<?= $this->endSection() ?>
