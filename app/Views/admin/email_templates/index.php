<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.pg-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px;}
.pg-title{font-size:22px;font-weight:900;color:var(--text-primary);margin:0;}
.pg-sub{font-size:14px;color:var(--text-secondary);margin:4px 0 0;}
.btn-row{display:flex;gap:8px;flex-wrap:wrap;}
.btn{display:inline-flex;align-items:center;gap:6px;border-radius:11px;padding:9px 15px;font-size:14.5px;font-weight:700;cursor:pointer;text-decoration:none;border:1.5px solid var(--border-default);background:var(--card-surface);color:var(--text-body);}
.btn:hover{border-color:var(--accent);color:var(--accent);}
.btn-accent{background:var(--accent-grad);color:#fff;border:none;box-shadow:var(--shadow-btn);}

.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px;}
.tpl{background:var(--card-surface);border-radius:16px;border:1px solid var(--border-default);box-shadow:var(--shadow-card);padding:16px 18px;}
.tpl-hd{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;}
.tpl-name{font-size:16.5px;font-weight:800;color:var(--text-primary);margin:0;}
.ch{border-radius:6px;padding:2px 9px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.4px;}
.ch-email{background:var(--ic-blue);color:var(--text-info);}.ch-sms{background:var(--bg-success);color:var(--text-success);}.ch-push{background:var(--ic-purple);color:var(--accent-2);}.ch-all{background:var(--ic-amber);color:var(--text-warning);}
.tpl-subj{font-size:14.5px;color:var(--text-body);font-weight:600;margin-bottom:6px;}
.tpl-body{font-size:14px;color:var(--text-secondary);line-height:1.5;max-height:60px;overflow:hidden;}
.tpl-acts{display:flex;gap:6px;margin-top:12px;padding-top:12px;border-top:1px solid var(--border-subtle);}
.mini{display:inline-flex;align-items:center;gap:4px;border-radius:8px;padding:5px 11px;font-size:13.5px;font-weight:700;border:none;cursor:pointer;text-decoration:none;}
.m-edit{background:var(--ic-blue);color:var(--text-info);}.m-del{background:var(--ic-red);color:var(--text-danger);}
.empty{text-align:center;padding:54px 20px;background:var(--card-surface);border-radius:16px;border:1px solid var(--border-default);}
.empty .ic{font-size:44px;margin-bottom:8px;}.empty p{font-size:16px;color:var(--text-secondary);margin-bottom:14px;}

.modal-bg{display:none;position:fixed;inset:0;background:rgba(12, 13, 16,.72);z-index:2000;align-items:center;justify-content:center;padding:16px;}
.modal-bg.show{display:flex;}
.nmodal{background:var(--card-surface);border-radius:20px;padding:26px;width:760px;max-width:100%;max-height:92vh;overflow:auto;border:1px solid var(--border-default);box-shadow:var(--shadow-modal);}
.modal-title{font-size:18px;font-weight:900;color:var(--text-primary);margin:0 0 16px;display:flex;align-items:center;gap:8px;}
.cols{display:grid;grid-template-columns:1fr 1fr;gap:18px;}
@media(max-width:680px){.cols{grid-template-columns:1fr;}}
label{display:block;font-size:14px;font-weight:700;color:var(--text-body);margin-bottom:6px;}
.fld{margin-bottom:13px;}
input,select,textarea{width:100%;padding:10px 13px;background:var(--bg-field);border:1.5px solid var(--border-field);color:var(--text-primary);border-radius:10px;font-size:15px;font-family:inherit;outline:none;box-sizing:border-box;}
input:focus,select:focus,textarea:focus{border-color:var(--border-focus);}
textarea{resize:vertical;min-height:150px;font-family:ui-monospace,monospace;font-size:14.5px;}
.ph-list{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px;}
.ph{background:var(--ic-purple);color:var(--accent-text);border-radius:6px;padding:3px 8px;font-size:13px;font-family:monospace;cursor:pointer;border:none;}
.ph:hover{background:var(--hover-surface);}
.preview{background:var(--bg-card-2);border:1px solid var(--border-subtle);border-radius:12px;padding:14px;}
.preview .pv-subj{font-size:15px;font-weight:800;color:var(--text-primary);border-bottom:1px solid var(--border-subtle);padding-bottom:8px;margin-bottom:8px;}
.preview .pv-body{font-size:14.5px;color:var(--text-body);line-height:1.6;white-space:pre-wrap;}
.modal-row{display:flex;gap:10px;justify-content:flex-end;margin-top:8px;}
.btn-cancel{padding:9px 18px;border-radius:10px;border:1.5px solid var(--border-default);background:var(--card-surface);color:var(--text-body);font-size:15px;font-weight:700;cursor:pointer;}
.btn-cancel:hover{border-color:var(--accent);color:var(--accent);}
.btn-save{padding:9px 20px;border-radius:10px;border:none;background:var(--accent-grad);color:#fff;font-size:15px;font-weight:800;cursor:pointer;}
.err{background:var(--bg-danger);border:1px solid var(--border-default);border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:14px;color:var(--text-danger);}
.note{font-size:13px;color:var(--text-secondary);margin-top:4px;}
</style>

<div class="pg">
    <div class="pg-hd">
        <div>
            <h1 class="pg-title">Email Templates<?= help_button('admin.email_templates') ?></h1>
            <p class="pg-sub">Step 38 — Reusable email / SMS / push templates with merge fields</p>
        </div>
        <div class="btn-row">
            <?php if (empty($templates)): ?>
            <form method="post" action="<?= base_url('admin/email-templates/seed') ?>"><?= csrf_field() ?>
                <button class="btn"><i class="ri-magic-line"></i> Load Defaults</button>
            </form>
            <?php endif; ?>
            <button class="btn btn-accent" onclick="openTpl()"><i class="ri-add-line"></i> New Template</button>
        </div>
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

    <?php if (empty($templates)): ?>
        <div class="ds-empty"><div class="ic">✉️</div><p>No templates yet.</p>
            <form method="post" action="<?= base_url('admin/email-templates/seed') ?>" style="display:inline;"><?= csrf_field() ?>
                <button class="btn btn-accent"><i class="ri-magic-line"></i> Load 3 Default Templates</button>
            </form>
        </div>
    <?php else: ?>
    <div class="grid">
        <?php foreach ($templates as $t): ?>
        <div class="tpl">
            <div class="tpl-hd">
                <h3 class="tpl-name"><?= esc($t['name']) ?></h3>
                <span class="ch ch-<?= esc($t['channel']) ?>"><?= esc($t['channel']) ?></span>
            </div>
            <div class="tpl-subj"><?= esc($t['subject']) ?></div>
            <div class="tpl-body"><?= esc(mb_substr($t['body'], 0, 160)) ?>…</div>
            <div class="tpl-acts">
                <button class="mini m-edit" onclick='openTpl(<?= json_encode($t, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="ri-edit-line"></i> Edit / Preview</button>
                <form method="post" action="<?= base_url('admin/email-templates/delete/'.$t['id']) ?>" onsubmit="return confirm('Delete template?');"><?= csrf_field() ?>
                    <button class="mini m-del"><i class="ri-delete-bin-line"></i></button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Editor + preview modal -->
<div class="modal-bg" id="tplModal">
    <div class="nmodal">
        <h3 class="modal-title" id="tplTitle"><i class="ri-mail-line" style="color:#0284c7;"></i> New Template</h3>
        <form method="post" id="tplForm">
            <?= csrf_field() ?>
            <div class="cols">
                <div>
                    <div class="fld"><label>Template Name <span style="color:#ef4444;">*</span></label><input type="text" name="name" id="t_name" required></div>
                    <div class="fld">
                        <label>Channel</label>
                        <select name="channel" id="t_channel">
                            <?php foreach ($channels as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fld"><label>Subject <span style="color:#ef4444;">*</span></label><input type="text" name="subject" id="t_subject" required oninput="livePreview()"></div>
                    <div class="fld"><label>Body <span style="color:#ef4444;">*</span></label><textarea name="body" id="t_body" required oninput="livePreview()"></textarea></div>
                    <div class="fld">
                        <label>Merge fields (click to insert)</label>
                        <div class="ph-list">
                            <?php foreach (array_keys($placeholders) as $ph): ?>
                                <button type="button" class="ph" onclick="insertPh('<?= $ph ?>')"><?= esc($ph) ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div>
                    <label>Live Preview <span class="note">(sample data)</span></label>
                    <div class="preview">
                        <div class="pv-subj" id="pv_subj">—</div>
                        <div class="pv-body" id="pv_body">—</div>
                    </div>
                    <div class="note">Real delivery uses CodeIgniter's Email service; configure SMTP in <code>app/Config/Email.php</code> to send live.</div>
                </div>
            </div>
            <div class="modal-row">
                <button type="button" class="btn-cancel" onclick="closeTpl()">Cancel</button>
                <button type="submit" class="btn-save">Save Template</button>
            </div>
        </form>
    </div>
</div>

<script>
const TPL_BASE = '<?= base_url('admin/email-templates') ?>';
const SAMPLES = <?= json_encode($placeholders) ?>;
function closeTpl(){ document.getElementById('tplModal').classList.remove('show'); }
document.getElementById('tplModal').addEventListener('click',e=>{if(e.target.id==='tplModal')closeTpl();});

function renderSample(text){
    let out = text || '';
    for (const k in SAMPLES) out = out.split(k).join(SAMPLES[k]);
    return out;
}
function livePreview(){
    document.getElementById('pv_subj').textContent = renderSample(t_subject.value) || '—';
    document.getElementById('pv_body').textContent = renderSample(t_body.value) || '—';
}
function insertPh(ph){
    const ta = document.getElementById('t_body');
    const s = ta.selectionStart ?? ta.value.length;
    ta.value = ta.value.slice(0,s) + ph + ta.value.slice(s);
    ta.focus(); livePreview();
}
function openTpl(t){
    const f=document.getElementById('tplForm');
    if(t){
        f.action = TPL_BASE+'/update/'+t.id;
        document.getElementById('tplTitle').innerHTML='<i class="ri-edit-line" style="color:#0284c7;"></i> Edit Template';
        t_name.value=t.name||''; t_channel.value=t.channel||'email'; t_subject.value=t.subject||''; t_body.value=t.body||'';
    }else{
        f.reset(); f.action = TPL_BASE+'/store';
        document.getElementById('tplTitle').innerHTML='<i class="ri-mail-line" style="color:#0284c7;"></i> New Template';
    }
    livePreview();
    document.getElementById('tplModal').classList.add('show');
}
</script>
<?= $this->endSection() ?>
