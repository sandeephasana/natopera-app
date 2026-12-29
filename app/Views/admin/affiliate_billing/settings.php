<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
:root {
  --abs-bg: var(--bg-primary, #f5f6f8);
  --abs-card: var(--bg-card, #fff);
  --abs-card-2: var(--bg-card-2, #f8fafc);
  --abs-text: var(--text-primary, #111111);
  --abs-text-sec: var(--text-secondary, #000);
  --abs-border: var(--border-color, #e5e7eb);
  --abs-accent: var(--accent, #0ea5e9);
}
.abs-wrap { font-family: inherit; background: var(--abs-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--abs-text); }
.abs-wrap * { box-sizing: border-box; }

/* Header */
.abs-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; }
.abs-header h1 { font-size: 28px; font-weight: 900; color: var(--abs-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 10px; }
.abs-header p { font-size: 15.5px; color: var(--abs-text-sec); margin: 0; font-weight: 500; }

.abs-btn-secondary { display: inline-flex; align-items: center; gap: 8px; background: var(--abs-card); color: var(--abs-text); border: 1.5px solid var(--abs-border); border-radius: 12px; padding: 11px 18px; font-size: 15.5px; font-weight: 700; cursor: pointer; text-decoration: none; transition: 0.2s; box-shadow: 0 2px 8px rgba(0,0,0,0.02); font-family: inherit; }
.abs-btn-secondary:hover { border-color: var(--abs-accent); color: var(--abs-accent); transform: translateY(-1px); }

/* Alerts */
.abs-alert-ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.abs-alert-err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }

/* Table Container Card */
.abs-card { background: var(--abs-card); border-radius: 20px; border: 1px solid var(--abs-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 24px; }
.abs-card-hd { padding: 18px 22px; border-bottom: 1px solid var(--abs-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; background: var(--abs-card); }
.abs-card-title { font-size: 18px; font-weight: 900; color: var(--abs-text); margin: 0; display: flex; align-items: center; gap: 8px; }

.abs-scroll { overflow-x: auto; }
.abs-tbl { width: 100%; border-collapse: collapse; min-width: 750px; }
.abs-tbl th { font-size: 13px; font-weight: 800; color: var(--abs-text-sec); text-transform: uppercase; letter-spacing: 0.6px; padding: 14px 20px; border-bottom: 1px solid var(--abs-border); text-align: left; background: var(--abs-card-2); white-space: nowrap; }
.abs-tbl td { padding: 14px 20px; border-bottom: 1px solid var(--abs-border); font-size: 15.5px; color: var(--abs-text); vertical-align: middle; }
.abs-tbl tr:last-child td { border-bottom: none; }
.abs-tbl tr:hover td { background: var(--bg-hover, #fcfbfe); }

/* Badges */
.abs-badge { border-radius: 20px; padding: 4px 12px; font-size: 13px; font-weight: 800; display: inline-block; }
.b-active { background: #d1fae5; color: #065f46; }
.b-inactive { background: #f1f5f9; color: #000; }

.act-btn { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 10px; font-size: 16px; border: none; cursor: pointer; text-decoration: none; transition: 0.15s; }
.act-edit { background: #e0f2fe; color: #0369a1; }
.act-edit:hover { background: #bae6fd; }

/* Grid of Unconfigured */
.abs-unconfig-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; padding: 20px; }
@media(max-width: 900px) { .abs-unconfig-grid { grid-template-columns: repeat(2, 1fr); } }
@media(max-width: 540px) { .abs-unconfig-grid { grid-template-columns: 1fr; } }

.abs-unconfig-card { background: var(--abs-card-2); border: 1px solid var(--abs-border); border-radius: 16px; padding: 16px; }

/* Modal */
.abs-modal-bg { display: none !important; position: fixed !important; inset: 0 !important; background: rgba(15, 23, 42, 0.6) !important; backdrop-filter: blur(4px); z-index: 10000 !important; align-items: center !important; justify-content: center !important; padding: 20px !important; }
.abs-modal-bg.show { display: flex !important; }

.abs-modal { background: var(--abs-card); border-radius: 24px; padding: 28px 32px; width: 100%; max-width: 520px; box-shadow: 0 24px 80px rgba(0,0,0,0.3); border: 1px solid var(--abs-border); position: relative; font-family: inherit; }
/* V5.7.000 — the form grew past the viewport and Save became unreachable.
   Cap the modal at the screen height and scroll ONLY the field area, so the
   title and the Save/Cancel row stay visible at every window size. */
.abs-modal { display: flex; flex-direction: column; max-height: calc(100vh - 40px); }
.abs-modal > form { display: flex; flex-direction: column; min-height: 0; flex: 1; }
.abs-modal-title { flex: none; }
.abs-modal-body { overflow-y: auto; flex: 1; min-height: 0; padding-right: 4px; margin-right: -4px; }
.abs-modal-foot { flex: none; display: flex; justify-content: flex-end; gap: 10px;
  margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--abs-border); background: var(--abs-card); }
.abs-modal-title { font-size: 20px; font-weight: 900; color: var(--abs-text); margin: 0 0 16px; display: flex; align-items: center; justify-content: space-between; }

@media(min-width: 641px) {
  .abs-mobile-cards { display: none !important; }
}

@media(max-width: 640px) {
  .abs-wrap { padding: 12px 12px 60px; }
  .abs-header { margin-bottom: 14px; gap: 8px; }
  .abs-header h1 { font-size: 24px; margin-bottom: 2px; }
  .abs-header p { font-size: 14px; }

  .abs-scroll { display: none !important; }
  .abs-mobile-cards { display: flex; flex-direction: column; gap: 10px; padding: 12px; }
  .abs-m-card { background: var(--abs-card); border: 1px solid var(--abs-border); border-radius: 16px; padding: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
  .abs-m-card-hd { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
  .abs-m-title { font-size: 16.5px; font-weight: 800; color: var(--abs-text); }
  .abs-m-ft { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--abs-border); font-size: 14px; }
  
  .abs-modal { padding: 20px; }
}
</style>

<div class="abs-wrap">
  <div class="abs-header">
    <div>
      <h1>Affiliate Billing Settings<?= help_button('admin.affiliate_billing.settings') ?></h1>
      <p>Configure billing rates and fee cycles for each affiliate branch.</p>
    </div>
    <a href="<?= base_url('admin/affiliate-billing') ?>" data-back class="abs-btn-secondary">
      <i class="ri-arrow-left-line"></i> Back
    </a>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="abs-alert-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="abs-alert-err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- Configured affiliates -->
  <?php if (!empty($configured)): ?>
  <div class="abs-card">
    <div class="abs-card-hd">
      <h3 class="abs-card-title"><i class="ri-settings-3-line" style="color:var(--abs-accent);"></i> Configured Affiliates</h3>
    </div>
    
    <!-- Desktop Table View -->
    <div class="abs-scroll">
      <table class="abs-tbl">
        <thead><tr>
          <th>Affiliate</th><th>Billing Type</th><th>Rate / Amount</th><th>Cycle</th><th>Active Students</th><th>Status</th><th style="text-align:right;">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($configured as $cfg): ?>
          <tr>
            <td style="font-weight:800;color:var(--abs-text);"><?= esc($cfg['affiliate_name']) ?></td>
            <td style="font-size:14.5px;color:var(--abs-text-sec);"><?= ucfirst(str_replace('_',' ',$cfg['billing_type'])) ?></td>
            <td style="font-weight:900;color:var(--abs-text);">
              <?php if ($cfg['billing_type'] === 'per_student'): ?>
                $<?= number_format((float)$cfg['rate_per_student'], 2) ?>/student
              <?php else: ?>
                $<?= number_format((float)$cfg['fixed_amount'], 2) ?>
              <?php endif; ?>
            </td>
            <td style="font-size:14.5px;color:var(--abs-text-sec);"><?= ucfirst($cfg['billing_cycle']) ?></td>
            <td style="font-weight:800;"><?= $cfg['active_students'] ?></td>
            <td>
              <span class="abs-badge <?= $cfg['is_active'] ? 'b-active' : 'b-inactive' ?>">
                <?= $cfg['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td style="text-align:right;">
              <button type="button" class="act-btn act-edit" title="Edit" onclick="showModal('edit-<?= $cfg['affiliate_id'] ?>')"><i class="ri-edit-line"></i></button>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Mobile Cards View -->
    <div class="abs-mobile-cards">
      <?php foreach ($configured as $cfg): ?>
        <div class="abs-m-card">
          <div class="abs-m-card-hd">
            <div class="abs-m-title"><?= esc($cfg['affiliate_name']) ?></div>
            <span class="abs-badge <?= $cfg['is_active'] ? 'b-active' : 'b-inactive' ?>">
              <?= $cfg['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
          </div>
          <div style="font-size:14px;color:var(--abs-text-sec);margin-bottom:4px;">
            Type: <strong><?= ucfirst(str_replace('_',' ',$cfg['billing_type'])) ?></strong> &bull; Cycle: <strong><?= ucfirst($cfg['billing_cycle']) ?></strong>
          </div>
          <div class="abs-m-ft">
            <div>
              <div style="font-size:13px;color:var(--abs-text-sec);">Rate / Amount</div>
              <div style="font-size:17px;font-weight:900;color:var(--abs-text);">
                <?php if ($cfg['billing_type'] === 'per_student'): ?>
                  $<?= number_format((float)$cfg['rate_per_student'], 2) ?>/student
                <?php else: ?>
                  $<?= number_format((float)$cfg['fixed_amount'], 2) ?>
                <?php endif; ?>
              </div>
            </div>
            <button type="button" class="act-btn act-edit" title="Edit" onclick="showModal('edit-<?= $cfg['affiliate_id'] ?>')"><i class="ri-edit-line"></i></button>
          </div>
        </div>

      <?php endforeach; ?>
    </div>

    <?php // V6.4.002 — the Edit modals live OUTSIDE both the desktop table and the
          // mobile cards. They used to be rendered inside .abs-mobile-cards, which the
          // @media(min-width:641px) rule sets to display:none — so on any desktop
          // screen showModal('edit-N') toggled a modal whose ancestor was hidden and
          // nothing appeared. A position:fixed overlay must not sit in a hidden branch.
          foreach ($configured as $cfg): ?>
        <!-- Edit Modal -->
        <div class="abs-modal-bg" id="edit-<?= $cfg['affiliate_id'] ?>" onclick="if(event.target===this)closeModals()">
          <div class="abs-modal">
            <div class="abs-modal-title">
              <h3>Edit Billing — <?= esc($cfg['affiliate_name']) ?></h3>
              <button type="button" style="border:none;background:none;font-size:22px;cursor:pointer;" onclick="closeModals()">&times;</button>
            </div>
            <form method="post" action="<?= base_url('admin/affiliate-billing/save-setting') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="affiliate_id" value="<?= $cfg['affiliate_id'] ?>">
              <div class="abs-modal-body">
                <?php include __DIR__ . '/_setting_form.php'; ?>
              </div>
              <div class="abs-modal-foot">
                <button type="button" class="abs-btn-secondary" onclick="closeModals()">Cancel</button>
                <button type="submit" class="abs-btn-secondary" style="background:#0284c7;color:#fff;border:none;">Save</button>
              </div>
            </form>
          </div>
        </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Unconfigured affiliates -->
  <?php if (!empty($unconfigured)): ?>
  <div class="abs-card">
    <div class="abs-card-hd">
      <div>
        <h3 class="abs-card-title"><i class="ri-building-4-line" style="color:var(--abs-text-sec);"></i> Unconfigured Affiliates</h3>
        <div style="font-size:14px;color:var(--abs-text-sec);margin-top:2px;">These affiliates don't have a billing setting configured yet.</div>
      </div>
    </div>
    <div class="abs-unconfig-grid">
      <?php foreach ($unconfigured as $aff): ?>
      <div class="abs-unconfig-card">
        <h4 style="font-size:17px;font-weight:800;margin:0 0 4px;color:var(--abs-text);"><?= esc($aff['name']) ?></h4>
        <p style="font-size:14px;color:var(--abs-text-sec);margin:0 0 12px;"><?= esc($aff['email']) ?></p>
        <button type="button" class="abs-btn-secondary" style="width:100%;justify-content:center;font-size:14.5px;padding:8px 12px;"
          onclick="showModal('new-<?= $aff['id'] ?>')"><i class="ri-add-line"></i> Configure Billing</button>
      </div>

      <!-- New billing modal -->
      <div class="abs-modal-bg" id="new-<?= $aff['id'] ?>" onclick="if(event.target===this)closeModals()">
        <div class="abs-modal">
          <div class="abs-modal-title">
            <h3>Configure Billing — <?= esc($aff['name']) ?></h3>
            <button type="button" style="border:none;background:none;font-size:22px;cursor:pointer;" onclick="closeModals()">&times;</button>
          </div>
          <form method="post" action="<?= base_url('admin/affiliate-billing/save-setting') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="affiliate_id" value="<?= $aff['id'] ?>">
            <div class="abs-modal-body">
              <?php // V5.9.004 — affiliate_id MUST be present: the form partial derives its
                    // DOM scope id from it, and percentBreakdown() needs it to find
                    // this affiliate's revenue. Without it every unconfigured
                    // affiliate rendered id="bf-new" and revenue $0.
                    $cfg = ['affiliate_id'=>$aff['id'],'billing_type'=>'per_student','rate_per_student'=>0,'fixed_amount'=>0,'billing_cycle'=>'monthly','due_day'=>15,'notes'=>'','is_active'=>1,'revenue_amount'=>0,'percent_rate'=>0,'fixed_mode'=>'split','contract_months'=>0,'contract_start'=>'','contract_end'=>'']; ?>
              <?php include __DIR__ . '/_setting_form.php'; ?>
            </div>
            <div class="abs-modal-foot">
              <button type="button" class="abs-btn-secondary" onclick="closeModals()">Cancel</button>
              <button type="submit" class="abs-btn-secondary" style="background:#0284c7;color:#fff;border:none;">Save</button>
            </div>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

</div>

<script>
function showModal(id){document.getElementById(id).classList.add('show');}
function closeModals(){document.querySelectorAll('.abs-modal-bg').forEach(m=>m.classList.remove('show'));}
</script>
<?= $this->endSection() ?>
