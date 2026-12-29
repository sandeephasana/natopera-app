<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;overflow:hidden;margin-bottom:18px;}
.card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:8px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.tbl-hd{display:grid;grid-template-columns:2fr 1fr 80px 80px 120px;align-items:center;gap:8px;padding:9px 18px;background:#f6f9fc;font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;}
.tbl-row{display:grid;grid-template-columns:2fr 1fr 80px 80px 120px;align-items:center;gap:8px;padding:12px 18px;border-top:1px solid #f1f2f4;transition:background .12s;}
.tbl-row:hover{background:#f6f9fc;}
.badge{border-radius:6px;padding:2px 8px;font-size:12px;font-weight:800;display:inline-block;}
.b-active{background:#d1fae5;color:#065f46;}
.b-suspended{background:#fee2e2;color:#b91c1c;}
.b-inactive{background:#f3f4f6;color:#000;}
.b-school{background:#e0f2fe;color:#075985;}
.b-affiliate{background:#f1f5f9;color:#1e293b;}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:#111111;margin:0 0 3px;">Support Tools</h2>
      <p style="font-size:15px;color:#000;margin:0;">Impersonate tenants, review system logs, audit trails</p>
    </div>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>
  <?php if(session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;display:flex;align-items:center;gap:8px;">
      <i class="ri-error-warning-line"></i><?= esc(session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>

  <div>
    <!-- Login As -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <i class="ri-user-shared-line" style="color:#475569;"></i>
          <h6 class="card-hd-title">Login As Tenant</h6>
          <form method="GET" style="margin-left:auto;display:flex;gap:8px;">
            <input type="text" name="q" value="<?= esc($search) ?>" placeholder="Search org…"
                   style="padding:7px 12px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:14px;font-family:inherit;width:200px;">
            <button type="submit" style="padding:7px 14px;background:#475569;color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;">Search</button>
          </form>
        </div>

        <div style="background:#fff7ed;border-bottom:1px solid #f1f2f4;padding:10px 18px;font-size:14px;color:#92400e;display:flex;align-items:center;gap:8px;">
          <i class="ri-alert-line"></i>
          <span><strong>Impersonation</strong> is session-only and audited. A banner will appear while viewing as another tenant. Always return before logging out.</span>
        </div>

        <div class="tbl-hd"><div>Organization</div><div>Type</div><div>Users</div><div>Status</div><div>Actions</div></div>
        <?php if (empty($tenants)): ?>
          <div style="padding:40px;text-align:center;color:#000;font-size:15px;"><i class="ri-inbox-line" style="font-size:34px;display:block;margin-bottom:8px;"></i>No tenants found.</div>
        <?php else: ?>
          <?php foreach($tenants as $t): ?>
          <div class="tbl-row">
            <div>
              <div style="font-size:15px;font-weight:700;color:#111111;"><?= esc($t['name']) ?></div>
              <div style="font-size:13px;color:#000;"><?= esc($t['email']) ?></div>
            </div>
            <div><span class="ds-badge b-<?= $t['type'] ?>"><?= ucfirst($t['type']) ?></span></div>
            <div style="font-size:15px;font-weight:700;"><?= $t['user_count'] ?></div>
            <div><span class="ds-badge b-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></div>
            <div>
              <form method="POST" action="<?= base_url('admin/support/login-as/'.$t['id']) ?>" onsubmit="return confirm('Login as <?= esc(addslashes($t['name'])) ?>? This is audited.')">
                <?= csrf_field() ?>
                <button type="submit" style="background:linear-gradient(135deg,#475569,#94a3b8);color:#fff;border:none;border-radius:9px;padding:5px 13px;font-size:13px;font-weight:800;cursor:pointer;">
                  <i class="ri-user-shared-line"></i> Login As
                </button>
              </form>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
