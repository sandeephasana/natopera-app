<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= $this->include("partials/finance_ui") ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;color:var(--text-primary);}
.pg-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px;}
.pg-title{font-size:22px;font-weight:900;margin:0;}
.pg-sub{font-size:14px;color:var(--text-secondary);margin:4px 0 0;}
.ds-filter-bar{background:var(--bg-card);border-radius:14px;border:1px solid var(--border-color);padding:12px 16px;margin-bottom:16px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.ds-filter-bar input{background:var(--bg-card-2);color:var(--text-primary);padding:8px 12px;border:1.5px solid var(--border-2);border-radius:9px;font-size:15px;font-family:inherit;outline:none;flex:1;min-width:200px;}
.ds-filter-bar input:focus{border-color:var(--accent);}
.ds-filter-bar .btn-f{padding:8px 18px;border-radius:9px;border:none;background:var(--accent);color:#fff;font-size:15px;font-weight:700;cursor:pointer;}

.pay-card{background:var(--bg-card);border-radius:18px;border:1px solid var(--border-color);box-shadow:var(--shadow-card);margin-bottom:16px;overflow:hidden;}
.pay-card-top{display:flex;flex-wrap:wrap;gap:16px;padding:18px 20px;}
.avatar{width:46px;height:46px;border-radius:50%;background:linear-gradient(135deg,#e0f2fe,#7dd3fc);display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:900;color:#0369a1;flex-shrink:0;}
.meta{flex:1;min-width:220px;}
.meta-name{font-size:17px;font-weight:800;color:var(--text-primary);}
.meta-sub{font-size:14px;color:var(--text-secondary);margin-top:2px;}
.kv{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:10px 18px;padding:0 20px 14px;}
.kv .k{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.6px;}
.kv .v{font-size:15.5px;font-weight:700;color:var(--text-primary);margin-top:2px;text-transform:capitalize;}
.amt{color:var(--accent-text)!important;font-size:20px!important;font-weight:900!important;}
.proofs{display:flex;gap:8px;flex-wrap:wrap;padding:0 20px 16px;}
.proof-link{display:inline-flex;align-items:center;gap:6px;border:1.5px solid var(--border-2);border-radius:10px;padding:7px 12px;font-size:14px;font-weight:700;color:var(--text-secondary);text-decoration:none;background:var(--bg-card-2);}
.proof-link:hover{border-color:var(--accent);color:var(--accent-text);}
.note{margin:0 20px 14px;background:var(--bg-warning-light);border:1px solid var(--border-warning);border-radius:10px;padding:9px 12px;font-size:14px;color:var(--text-warning);white-space:pre-line;}
.actions{display:flex;gap:8px;flex-wrap:wrap;padding:14px 20px;border-top:1px solid var(--border-2);background:var(--bg-card-2);}
.btn{display:inline-flex;align-items:center;gap:5px;border:none;border-radius:10px;padding:9px 16px;font-size:14.5px;font-weight:800;cursor:pointer;text-decoration:none;}
/* V4.4.000 — these three used the pale TINT tokens (--bg-success #d1fae5,
   --bg-danger #fee2e2) with color:#fff, i.e. white on a near-white chip:
   ~1.2:1 contrast, so the labels were effectively invisible. Approve and Reject
   are the primary/destructive actions here, so they now use solid semantic
   colours with white text at AA contrast; Request Info stays the tinted
   secondary (it was already correct: tint background + matching dark text).
   Hover/active/focus states added — there were none at all before. */
.pg .btn-approve,#rejectModal .btn-approve,#infoModal .btn-approve{background:#047857;color:#fff;}
.pg .btn-approve:hover,#rejectModal .btn-approve:hover,#infoModal .btn-approve:hover{background:#065f46;box-shadow:0 4px 12px rgba(4,120,87,.30);}
.pg .btn-reject,#rejectModal .btn-reject,#infoModal .btn-reject{background:#dc2626;color:#fff;}
.pg .btn-reject:hover,#rejectModal .btn-reject:hover,#infoModal .btn-reject:hover{background:#b91c1c;box-shadow:0 4px 12px rgba(220,38,38,.30);}
.pg .btn-info,#rejectModal .btn-info,#infoModal .btn-info{background:var(--bg-info);color:var(--text-info);}
.pg .btn-info:hover,#rejectModal .btn-info:hover,#infoModal .btn-info:hover{background:#bae6fd;color:#0c4a6e;}
.pg .btn,#rejectModal .btn,#infoModal .btn{transition:background .15s ease,box-shadow .15s ease,transform .12s ease;}
.pg .btn:hover,#rejectModal .btn:hover,#infoModal .btn:hover{transform:translateY(-1px);}
.pg .btn:active,#rejectModal .btn:active,#infoModal .btn:active{transform:translateY(0);box-shadow:none;}
.pg .btn:focus-visible,#rejectModal .btn:focus-visible,#infoModal .btn:focus-visible{outline:2px solid var(--accent,#0ea5e9);outline-offset:2px;}
.pg .btn:disabled,.pg .btn[disabled],#rejectModal .btn:disabled,#infoModal .btn:disabled{opacity:.55;cursor:not-allowed;transform:none;box-shadow:none;}
.empty{text-align:center;padding:60px 20px;background:var(--bg-card);border-radius:18px;border:1px solid var(--border-color);}
.empty .ic{font-size:50px;color:var(--border-2);margin-bottom:10px;}
.empty p{font-size:16px;color:var(--text-secondary);margin:0;}
.pill{background:var(--bg-warning-light);color:var(--text-warning);border-radius:8px;padding:3px 10px;font-size:13px;font-weight:800;}

.modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;align-items:center;justify-content:center;}
.modal-bg.show{display:flex;}
.nmodal{background:var(--bg-card);border-radius:20px;padding:26px;width:440px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.18);border:1px solid var(--border-color);}
.modal-title{font-size:18px;font-weight:900;color:var(--text-primary);margin:0 0 14px;display:flex;align-items:center;gap:8px;}
.nmodal label{display:block;font-size:14px;font-weight:700;color:var(--text-primary);margin-bottom:6px;}
.nmodal textarea{width:100%;padding:10px 13px;border:1.5px solid var(--border-2);background:var(--bg-card-2);color:var(--text-primary);border-radius:10px;font-size:15px;font-family:inherit;resize:vertical;min-height:80px;box-sizing:border-box;}
.nmodal textarea:focus{border-color:var(--accent);outline:none;}
.modal-row{display:flex;gap:10px;justify-content:flex-end;margin-top:14px;}
.modal-cancel{padding:9px 18px;border-radius:10px;border:1.5px solid var(--border-2);background:var(--bg-card-2);color:var(--text-primary);font-size:15px;font-weight:700;cursor:pointer;}
.modal-cancel:hover{background:var(--border-subtle);}

/* Pagination */
.pagination{display:flex;list-style:none;padding:0;margin:0;gap:4px;align-items:center;}
.pagination li{display:inline-flex;}
.pagination li a{display:inline-flex;align-items:center;justify-content:center;padding:6px 12px;border-radius:8px;font-size:14px;font-weight:700;color:var(--text-secondary);background:var(--bg-card-2);border:1px solid var(--border-2);text-decoration:none;}
.pagination li a:hover{background:var(--border-subtle);color:var(--text-primary);}
.pagination li.active span{background:var(--accent);color:#fff;border-color:var(--accent);}
</style>

<div class="pg">

  <div class="pg-hd">
    <div>
      <h1 class="pg-title">Manual Payment Approvals<?= help_button('admin.payment_approvals') ?></h1>
      <p class="pg-sub">Finance Verification Center — review proof &amp; approve or reject student payments</p>
    </div>
    <span class="pill"><?= count($pending) ?> pending</span>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;font-weight:600;"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;font-weight:600;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <form method="GET" class="ds-filter-bar">
    <input type="text" name="search" value="<?= esc($filters['search'] ?? '') ?>" placeholder="Search student, invoice or reference…">
    <button class="btn-f" type="submit"><i class="ri-search-line"></i> Search</button>
  </form>

  <?php if (empty($pending)): ?>
    <div class="ds-empty">
      <div class="ic"><i class="ri-checkbox-multiple-line"></i></div>
      <p>No payments awaiting verification. You're all caught up!</p>
    </div>
  <?php else: ?>
    <?php foreach ($pending as $p): ?>
    <div class="pay-card">
      <div class="pay-card-top">
        <div class="avatar"><?= strtoupper(substr($p['student_name'] ?? 'S', 0, 1)) ?></div>
        <div class="meta">
          <div class="meta-name"><?= esc($p['student_name'] ?? 'Student') ?>
            <?php if (!empty($p['student_uid'])): ?><span style="font-size:13px;color:#000;font-weight:600;">· <?= esc($p['student_uid']) ?></span><?php endif; ?>
          </div>
          <div class="meta-sub">
            Invoice <?= esc($p['bill_id'] ?? ('#' . $p['order_id'])) ?>
            <?php if (!empty($p['class_name'])): ?> · <?= esc($p['class_name']) ?><?php endif; ?>
            · submitted <?= date('d M Y, g:i A', strtotime($p['paid_at'])) ?>
          </div>
        </div>
        <div style="text-align:right;">
          <div class="v amt">$<?= number_format($p['amount'], 2) ?></div>
          <div style="font-size:13px;color:#000;"><?= ucfirst($p['payment_type']) ?> · of $<?= number_format($p['due_amount'] ?? 0, 2) ?> due</div>
        </div>
      </div>

      <div class="kv">
        <div><div class="k">Method</div><div class="v"><?= str_replace('_', ' ', esc($p['method'])) ?></div></div>
        <div><div class="k">Reference</div><div class="v" style="text-transform:none;font-family:monospace;font-size:14.5px;"><?= esc($p['transaction_ref'] ?: '—') ?></div></div>
        <div><div class="k">Invoice Type</div><div class="v"><?= str_replace('_', ' ', esc($p['invoice_type'] ?? '—')) ?></div></div>
        <div><div class="k">Proofs</div><div class="v"><?= (int) $p['proof_count'] ?> file<?= (int) $p['proof_count'] === 1 ? '' : 's' ?></div></div>
      </div>

      <?php if (!empty($p['notes'])): ?>
        <div style="margin:0 20px 12px;font-size:14.5px;color:#000;"><i class="ri-chat-1-line"></i> <?= esc($p['notes']) ?></div>
      <?php endif; ?>

      <?php if (!empty($p['review_note'])): ?>
        <div class="note"><i class="ri-information-line"></i> <?= esc($p['review_note']) ?></div>
      <?php endif; ?>

      <?php if (!empty($p['proofs'])): ?>
      <div class="proofs">
        <?php foreach ($p['proofs'] as $pr): ?>
          <a class="proof-link" href="<?= base_url('admin/payment-approvals/proof/' . $pr['id']) ?>" target="_blank">
            <i class="ri-<?= $pr['file_type'] === 'pdf' ? 'file-pdf-2-line' : 'image-line' ?>"></i>
            <?= esc(mb_strimwidth($pr['file_name'], 0, 28, '…')) ?>
          </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="actions">
        <form method="POST" action="<?= base_url('admin/payment-approvals/approve/' . $p['id']) ?>" style="margin:0;"
              onsubmit="return confirm('Approve this $<?= number_format($p['amount'], 2) ?> payment and apply it to the invoice?')">
          <?= csrf_field() ?>
          <button class="btn btn-approve" type="submit"><i class="ri-check-line"></i> Approve</button>
        </form>
        <button class="btn btn-reject" onclick="openReject(<?= $p['id'] ?>)"><i class="ri-close-line"></i> Reject</button>
        <button class="btn btn-info" onclick="openInfo(<?= $p['id'] ?>)"><i class="ri-question-line"></i> Request Info</button>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Reject modal -->
<div class="modal-bg" id="rejectModal">
  <div class="nmodal">
    <h3 class="modal-title"><i class="ri-close-circle-line" style="color:#b91c1c;"></i> Reject Payment</h3>
    <form method="POST" id="rejectForm">
      <?= csrf_field() ?>
      <label>Reason for rejection <span style="color:#ef4444;">*</span></label>
      <textarea name="reason" required placeholder="e.g. Invalid screenshot, incorrect amount, payment not received…"></textarea>
      <div class="modal-row">
        <button type="button" class="modal-cancel" onclick="closeModals()">Cancel</button>
        <button type="submit" class="btn btn-reject"><i class="ri-close-line"></i> Reject &amp; Notify</button>
      </div>
    </form>
  </div>
</div>

<!-- Request info modal -->
<div class="modal-bg" id="infoModal">
  <div class="nmodal">
    <h3 class="modal-title"><i class="ri-question-line" style="color:#0369a1;"></i> Request More Information</h3>
    <form method="POST" id="infoForm">
      <?= csrf_field() ?>
      <label>What do you need from the student?</label>
      <textarea name="message" required placeholder="e.g. Please upload a clearer screenshot showing the date and amount."></textarea>
      <div class="modal-row">
        <button type="button" class="modal-cancel" onclick="closeModals()">Cancel</button>
        <button type="submit" class="btn btn-info"><i class="ri-send-plane-line"></i> Send Request</button>
      </div>
    </form>
  </div>
</div>

<script>
const base = '<?= base_url('admin/payment-approvals') ?>';
function openReject(id){ document.getElementById('rejectForm').action = base + '/reject/' + id; document.getElementById('rejectModal').classList.add('show'); }
function openInfo(id){ document.getElementById('infoForm').action = base + '/request-info/' + id; document.getElementById('infoModal').classList.add('show'); }
function closeModals(){ document.querySelectorAll('.modal-bg').forEach(m => m.classList.remove('show')); }
document.querySelectorAll('.modal-bg').forEach(m => m.addEventListener('click', e => { if (e.target === m) closeModals(); }));
</script>

<?= $this->endSection() ?>
