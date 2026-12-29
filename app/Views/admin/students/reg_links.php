<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:18px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:22px;}
.r3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;}
@media(max-width:700px){.r3{grid-template-columns:1fr;}}
.mb{margin-bottom:16px;}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:7px;}
input,select{width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:16px;font-family:inherit;color:#111111;background:#fafafa;outline:none;transition:border-color .2s;box-sizing:border-box;}
input:focus,select:focus{border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.08);background:#fff;}
.hint{font-size:13px;color:#000;margin-top:4px;}
.btn-gen{display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:14px;padding:13px 24px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(17,17,17,.3);}

.link-row{display:grid;grid-template-columns:1fr auto;align-items:start;gap:16px;padding:18px 22px;border-bottom:1px solid #f1f2f4;}
.link-row:last-child{border-bottom:none;}
.link-label{font-size:16px;font-weight:800;color:#111111;margin-bottom:6px;}
/* Permanent link card (V1.2.0) */
.perm-card{border-color:#a7f3d0;}
.perm-card .ds-card-hd{background:linear-gradient(135deg,#ecfdf5,#fff);}
.perm-card .link-url{background:#ecfdf5;}
.perm-card .link-url code{color:#065f46;}
.perm-card .copy-btn{color:#059669;}
.perm-card .copy-btn:hover{color:#047857;}
.perm-pill{margin-left:auto;display:inline-flex;align-items:center;gap:5px;background:#d1fae5;color:#065f46;
  border-radius:20px;padding:3px 11px;font-size:12.5px;font-weight:800;}
.perm-pill-muted{background:#f3f4f6;color:#000;}
.perm-note{font-size:14.5px;color:#000;line-height:1.6;margin:0 0 12px;}
.link-url{display:flex;align-items:center;gap:8px;background:#f5f6f8;border-radius:10px;padding:8px 12px;}
.link-url code{font-size:14px;color:#0369a1;font-family:'Courier New',monospace;flex:1;word-break:break-all;}
.copy-btn{background:none;border:none;cursor:pointer;color:#0369a1;font-size:16px;padding:2px 4px;flex-shrink:0;}
.copy-btn:hover{color:#075985;}
.badge{display:inline-block;border-radius:6px;padding:2px 9px;font-size:12.5px;font-weight:700;}
.meta{font-size:13px;color:#000;display:flex;flex-wrap:wrap;gap:10px;margin-top:6px;}
.meta span{display:flex;align-items:center;gap:3px;}

.empty-state{padding:48px 24px;text-align:center;}

@media (max-width: 768px) {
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
  .pg {
    padding: 16px 12px 40px;
  }
  .card-body {
    padding: 16px 14px;
  }
  .link-row {
    grid-template-columns: 1fr;
    gap: 12px;
    padding: 16px 14px;
  }
  .link-row > div:last-child {
    flex-direction: row !important;
    align-items: center !important;
    justify-content: space-between !important;
    border-top: 1px dashed #e5e7eb;
    padding-top: 10px;
  }
}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
      <a data-back href="<?= base_url('admin/students') ?>" style="color:#0369a1;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Students</a>
      <div>
        <h2 style="font-size:26px;font-weight:900;color:#111111;margin:0 0 3px;">Registration Links</h2>
        <p style="font-size:15px;color:#000;margin:0;">Share links so students can register themselves</p>
      </div>
    </div>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <!-- How it works -->
  <div style="background:linear-gradient(135deg,#e0f2fe,#f0f9ff);border-radius:16px;border:1px solid #7dd3fc;padding:16px 20px;margin-bottom:20px;display:flex;gap:14px;align-items:flex-start;">
    <i class="ri-information-line" style="color:#0369a1;font-size:22px;flex-shrink:0;margin-top:2px;"></i>
    <div>
      <div style="font-size:15px;font-weight:800;color:#075985;margin-bottom:4px;">How registration links work</div>
      <div style="font-size:14px;color:#0369a1;line-height:1.6;">
        Generate a secure link and share it with students or parents. When they visit the link, they can register themselves — the system automatically assigns them to your school. You can set a usage limit or expiry date.
      </div>
    </div>
  </div>

  <!-- Generate form -->
  <?php /* V1.2.0 — the school's permanent registration URL. Always available,
           never expires, no usage limit. Derived from the school slug. */ ?>
  <?php if (!empty($permanentUrl)): ?>
  <div class="ds-card perm-card">
    <div class="ds-card-hd">
      <i class="ri-infinity-line" style="color:#059669;"></i>
      <h6 class="card-hd-title">Permanent Link</h6>
      <span class="perm-pill"><i class="ri-shield-check-line"></i> Always on</span>
    </div>
    <div class="card-body">
      <?php if ($permanentEnabled): ?>
        <p class="perm-note">
          Your school's permanent registration page. It never expires and has no usage limit —
          safe to put on your website, posters or social media.
        </p>
        <div class="link-url">
          <code id="perm-link"><?= esc($permanentUrl) ?></code>
          <button class="copy-btn" onclick="copyLink('perm-link')" title="Copy link"><i class="ri-file-copy-line"></i></button>
        </div>
        <div class="meta" style="margin-top:10px;">
          <span><i class="ri-infinity-line"></i>Never expires</span>
          <span><i class="ri-user-received-line"></i>Unlimited registrations</span>
          <a href="<?= esc($permanentUrl) ?>" target="_blank" rel="noopener noreferrer"
             style="color:#0369a1;text-decoration:none;font-weight:700;">
            <i class="ri-external-link-line"></i> Preview page
          </a>
        </div>
      <?php else: ?>
        <p class="perm-note" style="color:#92400e;">
          <i class="ri-information-line"></i>
          Public registration is currently turned off for your school, so this link will not open.
          Generated links below still work.
        </p>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="ds-card">
    <div class="ds-card-hd"><i class="ri-add-circle-line" style="color:#0369a1;"></i><h6 class="card-hd-title">Generate New Link</h6>
      <span class="perm-pill perm-pill-muted"><i class="ri-time-line"></i> Optional limits</span>
    </div>
    <div class="card-body">
      <form method="POST" action="<?= base_url('admin/students/reg-links/generate') ?>">
        <?= csrf_field() ?>
        <div class="r3 mb">
          <div>
            <label>Label <span style="font-size:13px;color:#000;">(optional)</span></label>
            <input type="text" name="label" placeholder="e.g. Batch 2024 — Summer">
            <p class="hint">Help you identify what this link is for</p>
          </div>
          <div>
            <label>Max Uses <span style="font-size:13px;color:#000;">(optional)</span></label>
            <input type="number" name="max_uses" min="1" placeholder="Unlimited if blank">
          </div>
          <div>
            <label>Expires On <span style="font-size:13px;color:#000;">(optional)</span></label>
            <input type="date" name="expires_at" min="<?= date('Y-m-d') ?>">
          </div>
        </div>
        <button type="submit" class="btn-gen"><i class="ri-links-line"></i> Generate Link</button>
      </form>
    </div>
  </div>

  <!-- Links list -->
  <div class="ds-card">
    <div class="ds-card-hd"><i class="ri-links-line" style="color:#0369a1;"></i><h6 class="card-hd-title">Your Links <span style="font-size:13px;font-weight:500;color:#000;">(<?= count($links) ?>)</span></h6></div>
    <?php if(empty($links)): ?>
      <div class="empty-state">
        <div style="font-size:38px;margin-bottom:12px;color:#d1d5db;"><i class="ri-links-line"></i></div>
        <h4 style="font-size:17px;font-weight:800;color:#374151;margin:0 0 6px;">No links yet</h4>
        <p style="font-size:15px;color:#000;margin:0;">Generate your first registration link above</p>
      </div>
    <?php else: ?>
      <?php foreach($links as $l):
        $isExpired = !empty($l['expires_at']) && strtotime($l['expires_at']) < time();
        $isExhausted = !empty($l['max_uses']) && $l['used_count'] >= $l['max_uses'];
        $effectiveStatus = ($l['status']==='inactive') ? 'inactive' : ($isExpired ? 'expired' : ($isExhausted ? 'expired' : 'active'));
        $regUrl = base_url('register/'.$l['token']);
      ?>
      <div class="link-row">
        <div>
          <div class="link-label"><?= esc($l['label'] ?: 'Untitled Link') ?></div>
          <div class="link-url">
            <code id="link-<?= $l['id'] ?>"><?= esc($regUrl) ?></code>
            <button class="copy-btn" onclick="copyLink('link-<?= $l['id'] ?>')" title="Copy link"><i class="ri-file-copy-line"></i></button>
          </div>
          <div class="meta">
            <span><i class="ri-user-received-line"></i><?= $l['used_count'] ?><?= $l['max_uses']?' / '.$l['max_uses']:'' ?> registered</span>
            <?php if(!empty($l['expires_at'])): ?>
              <span><i class="ri-calendar-close-line"></i>Expires <?= date('d M Y', strtotime($l['expires_at'])) ?></span>
            <?php endif; ?>
            <?php if(!empty($l['created_by_name'])): ?>
              <span><i class="ri-user-line"></i>By <?= esc($l['created_by_name']) ?></span>
            <?php endif; ?>
            <span><i class="ri-time-line"></i><?= date('d M Y', strtotime($l['created_at'])) ?></span>
          </div>
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px;">
          <span class="ds-badge ds-badge-<?= $effectiveStatus ?>"><?= ucfirst($effectiveStatus) ?></span>
          <?php if($l['status']==='active' && !$isExpired && !$isExhausted): ?>
            <form method="POST" action="<?= base_url('admin/students/reg-links/revoke/'.$l['id']) ?>" style="margin:0;">
              <?= csrf_field() ?>
              <button type="submit" style="background:#fee2e2;color:#b91c1c;border:none;border-radius:8px;padding:5px 10px;font-size:13px;font-weight:700;cursor:pointer;"
                      onclick="return confirm('Revoke this link? Students can no longer use it.')">
                <i class="ri-close-circle-line"></i> Revoke
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

</div>

<script>
function copyLink(id){
  const text=document.getElementById(id).textContent;
  navigator.clipboard.writeText(text).then(()=>{
    const b=document.querySelector(`#${id}`).closest('.link-url').querySelector('.copy-btn');
    b.innerHTML='<i class="ri-check-line"></i>';
    setTimeout(()=>b.innerHTML='<i class="ri-file-copy-line"></i>',2000);
  });
}
</script>
<?= $this->endSection() ?>
