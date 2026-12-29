<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
:root {
  --fs-bg: var(--bg-primary, #f5f6f8);
  --fs-card: var(--bg-card, #fff);
  --fs-card-2: var(--bg-card-2, #f8fafc);
  --fs-text: var(--text-primary, #111111);
  --fs-text-sec: var(--text-secondary, #000);
  --fs-border: var(--border-color, #e5e7eb);
  --fs-accent: var(--accent, #0ea5e9);
}
.fs-wrap { font-family: inherit; background: var(--fs-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--fs-text); }
.fs-wrap * { box-sizing: border-box; }

/* Header */
.fs-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; }
.fs-header h1 { font-size: 28px; font-weight: 900; color: var(--fs-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 10px; }
.fs-header p { font-size: 15.5px; color: var(--fs-text-sec); margin: 0; font-weight: 500; }

.fs-btn-primary { display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, #0284c7, #38bdf8); color: #fff; border: none; border-radius: 12px; padding: 10px 18px; font-size: 15.5px; font-weight: 800; cursor: pointer; text-decoration: none; box-shadow: 0 4px 14px rgba(2,132,199,0.25); transition: 0.2s; font-family: inherit; }
.fs-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(2,132,199,0.35); }

/* Alerts */
.fs-alert-ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.fs-alert-err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }

/* KPI Row */
.fs-kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
@media(max-width: 900px) { .fs-kpi-row { grid-template-columns: repeat(2, 1fr); } }
@media(max-width: 480px) { .fs-kpi-row { grid-template-columns: 1fr; } }

.fs-kpi { background: var(--fs-card); border-radius: 18px; border: 1px solid var(--fs-border); padding: 18px 20px; box-shadow: 0 4px 14px rgba(0,0,0,0.02); transition: transform 0.2s, box-shadow 0.2s; display: flex; align-items: center; gap: 14px; }
.fs-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.06); }
.fs-kpi-ic { width: 44px; height: 44px; border-radius: 13px; display: grid; place-items: center; font-size: 22px; flex: 0 0 auto; background: rgba(14, 165, 233,0.1); color: var(--fs-accent); }
.fs-kpi-val { font-size: 26px; font-weight: 900; color: var(--fs-text); line-height: 1.1; }
.fs-kpi-lbl { font-size: 13px; font-weight: 800; color: var(--fs-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 3px; }

/* Tabs Bar */
.fs-tabs { display: flex; gap: 8px; margin-bottom: 20px; border-bottom: 1.5px solid var(--fs-border); padding-bottom: 1px; overflow-x: auto; -webkit-overflow-scrolling: touch; }
.fs-tab { padding: 11px 20px; font-size: 15.5px; font-weight: 800; color: var(--fs-text-sec); text-decoration: none; border-bottom: 3px solid transparent; margin-bottom: -2.5px; white-space: nowrap; transition: 0.2s; }
.fs-tab:hover { color: var(--fs-text); }
.fs-tab.active { color: #0284c7; border-bottom-color: #0284c7; }

/* Table Container Card */
.fs-card { background: var(--fs-card); border-radius: 20px; border: 1px solid var(--fs-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 24px; }
.fs-card-hd { padding: 18px 22px; border-bottom: 1px solid var(--fs-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; background: var(--fs-card); }
.fs-card-title { font-size: 18px; font-weight: 900; color: var(--fs-text); margin: 0; }

.fs-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
.fs-tbl { width: 100%; border-collapse: collapse; min-width: 760px; }
.fs-tbl th { font-size: 13px; font-weight: 800; color: var(--fs-text-sec); text-transform: uppercase; letter-spacing: 0.6px; padding: 14px 20px; border-bottom: 1px solid var(--fs-border); text-align: left; background: var(--fs-card-2); white-space: nowrap; }
.fs-tbl td { padding: 14px 20px; border-bottom: 1px solid var(--fs-border); font-size: 15.5px; color: var(--fs-text); vertical-align: middle; }
.fs-tbl tr:last-child td { border-bottom: none; }
.fs-tbl tr:hover td { background: var(--bg-hover, #fcfbfe); }

/* Badges */
.fs-badge { border-radius: 20px; padding: 4px 12px; font-size: 13px; font-weight: 800; display: inline-block; }
.b-active { background: #d1fae5; color: #065f46; }
.b-inactive { background: #f1f5f9; color: #000; }
.b-class { background: #e0f2fe; color: #0369a1; }
.b-merchandise { background: #fef3c7; color: #92400e; }
.b-costume { background: #f0f9ff; color: #0369a1; }
.b-other { background: #f1f5f9; color: #475569; }
.b-pct { background: #e0f2fe; color: #0369a1; }
.b-fixed { background: #dcfce7; color: #15803d; }

/* Action Buttons */
.act-btn { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 10px; font-size: 16px; border: none; cursor: pointer; text-decoration: none; transition: 0.15s; }
.act-edit { background: #e0f2fe; color: #0369a1; }
.act-edit:hover { background: #bae6fd; }
.act-toggle { background: #fef3c7; color: #92400e; }
.act-toggle:hover { background: #fde68a; }
.act-del { background: #fee2e2; color: #991b1b; }
.act-del:hover { background: #fca5a5; }

/* Empty state */
.fs-empty { text-align: center; padding: 60px 20px; color: var(--fs-text-sec); }
.fs-empty .ic { font-size: 46px; margin-bottom: 12px; opacity: 0.6; }
.fs-empty p { font-size: 16px; font-weight: 600; color: var(--fs-text-sec); margin: 0; }

/* Modal */
.fs-modal-bg { display: none !important; position: fixed !important; inset: 0 !important; background: rgba(15, 23, 42, 0.6) !important; backdrop-filter: blur(4px); z-index: 10000 !important; align-items: center !important; justify-content: center !important; padding: 20px !important; }
.fs-modal-bg.show { display: flex !important; }

.fs-modal { background: var(--fs-card); border-radius: 24px; padding: 28px 32px; width: 100%; max-width: 460px; box-shadow: 0 24px 80px rgba(0,0,0,0.3); border: 1px solid var(--fs-border); position: relative; font-family: inherit; }
.fs-modal-title { font-size: 20px; font-weight: 900; color: var(--fs-text); margin: 0 0 16px; display: flex; align-items: center; gap: 10px; }
.fs-modal label { display: block; font-size: 13px; font-weight: 800; color: var(--fs-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
.fs-modal input, .fs-modal select, .fs-modal textarea { width: 100%; padding: 11px 14px; border: 1.5px solid var(--fs-border); border-radius: 12px; font-size: 15.5px; font-family: inherit; outline: none; background: var(--fs-card-2); color: var(--fs-text); transition: 0.2s; box-sizing: border-box; margin-bottom: 16px; }
.fs-modal textarea { resize: vertical; min-height: 70px; }
.fs-modal input:focus, .fs-modal select:focus, .fs-modal textarea:focus { border-color: var(--fs-accent); background: var(--fs-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,0.1); }
.fs-modal-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.fs-modal-row { display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px; }
.fs-modal-cancel { padding: 10px 20px; border-radius: 12px; border: 1.5px solid var(--fs-border); background: var(--fs-card-2); color: var(--fs-text); font-size: 15px; font-weight: 700; cursor: pointer; transition: 0.15s; font-family: inherit; }
.fs-modal-cancel:hover { background: var(--fs-border); }
.fs-modal-save { padding: 10px 22px; border-radius: 12px; border: none; background: linear-gradient(135deg, #0284c7, #38bdf8); color: #fff; font-size: 15px; font-weight: 800; cursor: pointer; transition: 0.2s; font-family: inherit; box-shadow: 0 4px 12px rgba(2,132,199,0.25); display: inline-flex; align-items: center; gap: 6px; }

/* Mobile View Rules */
@media(min-width: 641px) {
  .fs-mobile-cards { display: none !important; }
}

@media(max-width: 640px) {
  .fs-wrap { padding: 12px 12px 60px; }
  .fs-header { margin-bottom: 14px; gap: 8px; }
  .fs-header h1 { font-size: 24px; margin-bottom: 2px; }
  .fs-header p { font-size: 14px; }
  
  .fs-kpi-row { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; margin-bottom: 14px !important; }
  .fs-kpi { padding: 10px 12px !important; gap: 8px !important; border-radius: 14px !important; }
  .fs-kpi-ic { width: 34px !important; height: 34px !important; font-size: 18px !important; border-radius: 10px !important; }
  .fs-kpi-val { font-size: 19px !important; }
  .fs-kpi-lbl { font-size: 11.5px !important; margin-top: 1px !important; }
  
  .fs-tabs { gap: 4px; margin-bottom: 14px; }
  .fs-tab { padding: 9px 14px; font-size: 14.5px; }

  .fs-card { background: transparent !important; border: none !important; box-shadow: none !important; margin-bottom: 0 !important; }
  .fs-card-hd { background: var(--fs-card) !important; border: 1px solid var(--fs-border) !important; border-radius: 16px !important; margin-bottom: 12px !important; padding: 14px 16px !important; }

  .fs-scroll { display: none !important; }
  .fs-mobile-cards { display: flex; flex-direction: column; gap: 12px; padding: 0 !important; }
  
  .fs-m-card { background: var(--fs-card); border: 1px solid var(--fs-border); border-radius: 18px; padding: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.03); }
  
  .fs-m-card-top { margin-bottom: 12px; }
  .fs-m-title { font-size: 17px; font-weight: 900; color: var(--fs-text); line-height: 1.35; margin-bottom: 6px; }
  .fs-m-tags { display: flex; flex-wrap: wrap; gap: 6px; }
  .fs-m-tag { display: inline-flex; align-items: center; gap: 4px; background: var(--fs-card-2); color: var(--fs-text-sec); border: 1px solid var(--fs-border); font-size: 13.5px; font-weight: 600; padding: 3px 9px; border-radius: 8px; }
  
  .fs-m-fee-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; padding: 12px 14px; background: var(--fs-card-2); border-radius: 14px; border: 1px solid var(--fs-border); margin-bottom: 12px; }
  .fs-m-fee-lbl { font-size: 12px; font-weight: 800; color: var(--fs-text-sec); text-transform: uppercase; letter-spacing: 0.5px; }
  .fs-m-fee-val { font-size: 17px; font-weight: 900; color: var(--fs-text); margin-top: 2px; }

  .fs-m-ft { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 10px; }
  .fs-m-students { font-size: 14.5px; color: var(--fs-text-sec); display: flex; align-items: center; gap: 5px; font-weight: 600; }
  
  .fs-m-edit-btn { display: inline-flex; align-items: center; gap: 6px; background: #e0f2fe; color: #0369a1; border-radius: 10px; padding: 7px 14px; font-size: 14.5px; font-weight: 800; text-decoration: none; transition: 0.15s; border: none; cursor: pointer; }
  .fs-m-edit-btn:hover { background: #bae6fd; }

  .fs-modal-grid { grid-template-columns: 1fr; }
  .fs-modal { padding: 20px; }
}
</style>

<div class="fs-wrap">

    <!-- Header -->
    <div class="fs-header">
        <div>
            <h1>Fee Structure<?= help_button('admin.fees') ?></h1>
            <p>Step 27 — Tuition, registration &amp; class fees, plus reusable fee items and discounts</p>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if (session()->getFlashdata('success')): ?>
    <div class="fs-alert-ok">
        <i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?>
    </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
    <div class="fs-alert-err">
        <i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?>
    </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('errors')): ?>
    <div class="fs-alert-err">
        <div>
            <?php foreach ((array) session()->getFlashdata('errors') as $e): ?>
                <div><i class="ri-error-warning-line"></i> <?= esc($e) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="fs-kpi-row">
        <div class="fs-kpi">
            <div class="fs-kpi-ic"><i class="ri-price-tag-3-line"></i></div>
            <div>
                <div class="fs-kpi-val"><?= number_format((int)$stats['fee_items']) ?></div>
                <div class="fs-kpi-lbl">Active Fee Items</div>
            </div>
        </div>
        <div class="fs-kpi">
            <div class="fs-kpi-ic"><i class="ri-coupon-3-line"></i></div>
            <div>
                <div class="fs-kpi-val"><?= number_format((int)$stats['discounts']) ?></div>
                <div class="fs-kpi-lbl">Active Discounts</div>
            </div>
        </div>
        <div class="fs-kpi">
            <div class="fs-kpi-ic"><i class="ri-book-open-line"></i></div>
            <div>
                <div class="fs-kpi-val"><?= number_format((int)$stats['classes_priced']) ?></div>
                <div class="fs-kpi-lbl">Classes Priced</div>
            </div>
        </div>
        <div class="fs-kpi">
            <div class="fs-kpi-ic"><i class="ri-money-dollar-circle-line"></i></div>
            <div>
                <div class="fs-kpi-val">$<?= number_format($stats['avg_class_fee'], 0) ?></div>
                <div class="fs-kpi-lbl">Avg Class Fee</div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="fs-tabs">
        <a href="<?= base_url('admin/fees?tab=items') ?>"     class="fs-tab <?= $tab === 'items' ? 'active' : '' ?>">Fee Items</a>
        <a href="<?= base_url('admin/fees?tab=discounts') ?>" class="fs-tab <?= $tab === 'discounts' ? 'active' : '' ?>">Discounts</a>
        <a href="<?= base_url('admin/fees?tab=classes') ?>"   class="fs-tab <?= $tab === 'classes' ? 'active' : '' ?>">Class Fees</a>
    </div>

    <!-- ════════════ FEE ITEMS ════════════ -->
    <?php if ($tab === 'items'): ?>
    <div class="fs-card">
        <div class="fs-card-hd">
            <h3 class="fs-card-title">Fee Items &amp; School Resources</h3>
            <button type="button" class="fs-btn-primary" onclick="openItemModal()"><i class="ri-add-line"></i> New Fee Item</button>
        </div>

        <!-- Desktop Table View -->
        <div class="fs-scroll">
            <?php if (empty($feeItems)): ?>
                <div class="fs-empty"><div class="ic">💰</div><p>No fee items yet. Add tuition packages, registration fees, costumes or merchandise.</p></div>
            <?php else: ?>
            <table class="fs-tbl">
                <thead><tr><th>Name</th><th>Type</th><th>Price</th><th>Description</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($feeItems as $it): ?>
                    <tr>
                        <td style="font-weight:800;color:var(--fs-text);"><?= esc($it['name']) ?></td>
                        <td><span class="fs-badge b-<?= $it['type'] ?>"><?= ucfirst($it['type']) ?></span></td>
                        <td style="font-weight:900;color:var(--fs-text);">$<?= number_format($it['price'], 2) ?></td>
                        <td style="font-size:14.5px;color:var(--fs-text-sec);max-width:260px;"><?= esc($it['description'] ?? '—') ?></td>
                        <td><span class="fs-badge <?= $it['status'] ? 'b-active' : 'b-inactive' ?>"><?= $it['status'] ? 'Active' : 'Inactive' ?></span></td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex;gap:6px;">
                                <button type="button" class="act-btn act-edit" title="Edit"
                                    onclick='openItemModal(<?= json_encode($it, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="ri-edit-line"></i></button>
                                <form method="post" action="<?= base_url('admin/fees/items/toggle/'.$it['id']) ?>" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="act-btn act-toggle" title="Toggle status"><i class="ri-toggle-line"></i></button>
                                </form>
                                <form method="post" action="<?= base_url('admin/fees/items/delete/'.$it['id']) ?>"
                                    onsubmit="return confirm('Delete this fee item?');" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="act-btn act-del" title="Delete"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Mobile Card View -->
        <div class="fs-mobile-cards">
            <?php if (empty($feeItems)): ?>
                <div class="fs-empty"><div class="ic">💰</div><p>No fee items yet.</p></div>
            <?php else: ?>
                <?php foreach ($feeItems as $it): ?>
                    <div class="fs-m-card">
                        <div class="fs-m-card-top">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:4px;">
                                <div class="fs-m-title"><?= esc($it['name']) ?></div>
                                <span class="fs-badge <?= $it['status'] ? 'b-active' : 'b-inactive' ?>"><?= $it['status'] ? 'Active' : 'Inactive' ?></span>
                            </div>
                            <div>
                                <span class="fs-badge b-<?= $it['type'] ?>"><?= ucfirst($it['type']) ?></span>
                            </div>
                        </div>
                        <?php if (!empty($it['description'])): ?>
                            <div style="font-size:14.5px;color:var(--fs-text-sec);margin-bottom:10px;line-height:1.4;"><?= esc($it['description']) ?></div>
                        <?php endif; ?>
                        <div class="fs-m-ft">
                            <div style="font-size:19px;font-weight:900;color:var(--fs-text);">$<?= number_format($it['price'], 2) ?></div>
                            <div style="display:inline-flex;gap:6px;">
                                <button type="button" class="act-btn act-edit" title="Edit"
                                    onclick='openItemModal(<?= json_encode($it, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="ri-edit-line"></i></button>
                                <form method="post" action="<?= base_url('admin/fees/items/toggle/'.$it['id']) ?>" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="act-btn act-toggle" title="Toggle status"><i class="ri-toggle-line"></i></button>
                                </form>
                                <form method="post" action="<?= base_url('admin/fees/items/delete/'.$it['id']) ?>"
                                    onsubmit="return confirm('Delete this fee item?');" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="act-btn act-del" title="Delete"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ════════════ DISCOUNTS ════════════ -->
    <?php if ($tab === 'discounts'): ?>
    <div class="fs-card">
        <div class="fs-card-hd">
            <h3 class="fs-card-title">Discount Rules</h3>
            <button type="button" class="fs-btn-primary" onclick="openDiscountModal()"><i class="ri-add-line"></i> New Discount</button>
        </div>

        <!-- Desktop Table View -->
        <div class="fs-scroll">
            <?php if (empty($discounts)): ?>
                <div class="fs-empty"><div class="ic">🏷️</div><p>No discounts yet. Create sibling, early-bird or scholarship discounts.</p></div>
            <?php else: ?>
            <table class="fs-tbl">
                <thead><tr><th>Name</th><th>Type</th><th>Value</th><th>Applies To</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($discounts as $d): ?>
                    <tr>
                        <td style="font-weight:800;color:var(--fs-text);"><?= esc($d['name']) ?></td>
                        <td><span class="fs-badge b-<?= $d['type'] === 'percentage' ? 'pct' : 'fixed' ?>"><?= ucfirst($d['type']) ?></span></td>
                        <td style="font-weight:900;color:var(--fs-text);">
                            <?= $d['type'] === 'percentage' ? rtrim(rtrim(number_format($d['value'],2),'0'),'.').'%' : '$'.number_format($d['value'],2) ?>
                        </td>
                        <td style="font-size:14.5px;color:var(--fs-text-sec);"><?= ['class_fee'=>'Class Fee','cc_fee'=>'Registration Fee','all'=>'All Fees'][$d['applies_to']] ?? $d['applies_to'] ?></td>
                        <td><span class="fs-badge <?= $d['status'] ? 'b-active' : 'b-inactive' ?>"><?= $d['status'] ? 'Active' : 'Inactive' ?></span></td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex;gap:6px;">
                                <button type="button" class="act-btn act-edit" title="Edit"
                                    onclick='openDiscountModal(<?= json_encode($d, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="ri-edit-line"></i></button>
                                <form method="post" action="<?= base_url('admin/fees/discounts/toggle/'.$d['id']) ?>" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="act-btn act-toggle" title="Toggle status"><i class="ri-toggle-line"></i></button>
                                </form>
                                <form method="post" action="<?= base_url('admin/fees/discounts/delete/'.$d['id']) ?>"
                                    onsubmit="return confirm('Delete this discount?');" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="act-btn act-del" title="Delete"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Mobile Card View -->
        <div class="fs-mobile-cards">
            <?php if (empty($discounts)): ?>
                <div class="fs-empty"><div class="ic">🏷️</div><p>No discounts yet.</p></div>
            <?php else: ?>
                <?php foreach ($discounts as $d): ?>
                    <div class="fs-m-card">
                        <div class="fs-m-card-top">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:4px;">
                                <div class="fs-m-title"><?= esc($d['name']) ?></div>
                                <span class="fs-badge <?= $d['status'] ? 'b-active' : 'b-inactive' ?>"><?= $d['status'] ? 'Active' : 'Inactive' ?></span>
                            </div>
                            <div>
                                <span class="fs-badge b-<?= $d['type'] === 'percentage' ? 'pct' : 'fixed' ?>"><?= ucfirst($d['type']) ?></span>
                            </div>
                        </div>
                        <div style="font-size:14px;color:var(--fs-text-sec);margin-bottom:10px;">
                            Applies To: <strong><?= ['class_fee'=>'Class Fee','cc_fee'=>'Registration Fee','all'=>'All Fees'][$d['applies_to']] ?? $d['applies_to'] ?></strong>
                        </div>
                        <div class="fs-m-ft">
                            <div style="font-size:19px;font-weight:900;color:var(--fs-text);">
                                <?= $d['type'] === 'percentage' ? rtrim(rtrim(number_format($d['value'],2),'0'),'.').'%' : '$'.number_format($d['value'],2) ?>
                            </div>
                            <div style="display:inline-flex;gap:6px;">
                                <button type="button" class="act-btn act-edit" title="Edit"
                                    onclick='openDiscountModal(<?= json_encode($d, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="ri-edit-line"></i></button>
                                <form method="post" action="<?= base_url('admin/fees/discounts/toggle/'.$d['id']) ?>" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="act-btn act-toggle" title="Toggle status"><i class="ri-toggle-line"></i></button>
                                </form>
                                <form method="post" action="<?= base_url('admin/fees/discounts/delete/'.$d['id']) ?>"
                                    onsubmit="return confirm('Delete this discount?');" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="act-btn act-del" title="Delete"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ════════════ CLASS FEES ════════════ -->
    <?php if ($tab === 'classes'): ?>
    <div class="fs-card">
        <div class="fs-card-hd">
            <div>
                <h3 class="fs-card-title">Per-Class Fees</h3>
                <div style="font-size:14px;color:var(--fs-text-sec);margin-top:2px;">Set on each class — edit via Classes</div>
            </div>
        </div>

        <!-- Desktop Table View -->
        <div class="fs-scroll">
            <?php if (empty($classFees)): ?>
                <div class="fs-empty"><div class="ic">📚</div><p>No classes found. Create classes first to assign fees.</p></div>
            <?php else: ?>
            <table class="fs-tbl">
                <thead><tr><th>Class</th><th>Semester</th><th>Location</th><th>Class Fee</th><th>Registration</th><th>Late Fee</th><th>Due Day</th><th>Students</th><th style="text-align:right;">Action</th></tr></thead>
                <tbody>
                <?php foreach ($classFees as $c): ?>
                    <tr>
                        <td style="font-weight:800;color:var(--fs-text);"><?= esc($c['name']) ?></td>
                        <td style="font-size:14.5px;color:var(--fs-text-sec);"><?= esc($c['semester_name'] ?? '—') ?></td>
                        <td style="font-size:14.5px;color:var(--fs-text-sec);"><?= esc($c['location_name'] ?? '—') ?></td>
                        <td style="font-weight:900;color:var(--fs-text);">$<?= number_format($c['class_fee'], 2) ?></td>
                        <td style="font-weight:700;">$<?= number_format($c['cc_fee'], 2) ?></td>
                        <td style="font-weight:700;">$<?= number_format($c['late_fee'], 2) ?></td>
                        <td style="font-size:14.5px;color:var(--fs-text-sec);"><?= $c['fee_due_day'] ? 'Day '.$c['fee_due_day'] : '—' ?></td>
                        <td style="font-weight:800;"><?= $c['active_students'] ?></td>
                        <td style="text-align:right;"><a href="<?= base_url('admin/classes/edit/'.$c['id']) ?>" class="act-btn act-edit" title="Edit Class Fee"><i class="ri-edit-line"></i> Edit</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Mobile Card View -->
        <div class="fs-mobile-cards">
            <?php if (empty($classFees)): ?>
                <div class="fs-empty"><div class="ic">📚</div><p>No classes found.</p></div>
            <?php else: ?>
                <?php foreach ($classFees as $c): ?>
                    <div class="fs-m-card">
                        <div class="fs-m-card-top">
                            <div class="fs-m-title"><?= esc($c['name']) ?></div>
                            <div class="fs-m-tags">
                                <?php if (!empty($c['semester_name'])): ?>
                                    <span class="fs-m-tag"><i class="ri-calendar-event-line"></i> <?= esc($c['semester_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($c['location_name'])): ?>
                                    <span class="fs-m-tag"><i class="ri-map-pin-line"></i> <?= esc($c['location_name']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="fs-m-fee-grid">
                            <div class="fs-m-fee-item">
                                <div class="fs-m-fee-lbl">Class Fee</div>
                                <div class="fs-m-fee-val">$<?= number_format($c['class_fee'], 2) ?></div>
                            </div>
                            <div class="fs-m-fee-item">
                                <div class="fs-m-fee-lbl">Registration</div>
                                <div class="fs-m-fee-val">$<?= number_format($c['cc_fee'], 2) ?></div>
                            </div>
                            <div class="fs-m-fee-item">
                                <div class="fs-m-fee-lbl">Late Fee</div>
                                <div class="fs-m-fee-val">$<?= number_format($c['late_fee'], 2) ?></div>
                            </div>
                            <div class="fs-m-fee-item">
                                <div class="fs-m-fee-lbl">Due Day</div>
                                <div class="fs-m-fee-val"><?= $c['fee_due_day'] ? 'Day '.$c['fee_due_day'] : '—' ?></div>
                            </div>
                        </div>
                        <div class="fs-m-ft">
                            <div class="fs-m-students"><i class="ri-user-3-line"></i> <strong><?= $c['active_students'] ?></strong> Active Students</div>
                            <a href="<?= base_url('admin/classes/edit/'.$c['id']) ?>" class="fs-m-edit-btn"><i class="ri-edit-line"></i> Edit Fee</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- Fee Item Modal -->
<div class="fs-modal-bg" id="itemModal" onclick="if(event.target===this)closeModals()">
    <div class="fs-modal">
        <h3 class="fs-modal-title" id="itemModalTitle"><i class="ri-price-tag-3-line" style="color:#0284c7;"></i> New Fee Item</h3>
        <form method="post" id="itemForm">
            <?= csrf_field() ?>
            <label>Name <span style="color:#ef4444;">*</span></label>
            <input type="text" name="name" id="item_name" required placeholder="e.g. Annual Registration Fee">
            <div class="fs-modal-grid">
                <div>
                    <label>Type <span style="color:#ef4444;">*</span></label>
                    <select name="type" id="item_type" required>
                        <option value="class">Tuition / Class</option>
                        <option value="merchandise">Merchandise</option>
                        <option value="costume">Costume</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label>Price ($) <span style="color:#ef4444;">*</span></label>
                    <input type="number" name="price" id="item_price" required min="0" step="0.01" placeholder="0.00">
                </div>
            </div>
            <label>Description</label>
            <textarea name="description" id="item_desc" placeholder="Optional details…"></textarea>
            <div class="fs-modal-row">
                <button type="button" class="fs-modal-cancel" onclick="closeModals()">Cancel</button>
                <button type="submit" class="fs-modal-save">Save Item</button>
            </div>
        </form>
    </div>
</div>

<!-- Discount Modal -->
<div class="fs-modal-bg" id="discountModal" onclick="if(event.target===this)closeModals()">
    <div class="fs-modal">
        <h3 class="fs-modal-title" id="discModalTitle"><i class="ri-coupon-3-line" style="color:#0284c7;"></i> New Discount</h3>
        <form method="post" id="discForm">
            <?= csrf_field() ?>
            <label>Name <span style="color:#ef4444;">*</span></label>
            <input type="text" name="name" id="disc_name" required placeholder="e.g. Sibling Discount">
            <div class="fs-modal-grid">
                <div>
                    <label>Type <span style="color:#ef4444;">*</span></label>
                    <select name="type" id="disc_type" required>
                        <option value="percentage">Percentage (%)</option>
                        <option value="fixed">Fixed ($)</option>
                    </select>
                </div>
                <div>
                    <label>Value <span style="color:#ef4444;">*</span></label>
                    <input type="number" name="value" id="disc_value" required min="0.01" step="0.01" placeholder="e.g. 10">
                </div>
            </div>
            <label>Applies To <span style="color:#ef4444;">*</span></label>
            <select name="applies_to" id="disc_applies" required>
                <option value="all">All Fees</option>
                <option value="class_fee">Class Fee Only</option>
                <option value="cc_fee">Registration Fee Only</option>
            </select>
            <div class="fs-modal-row">
                <button type="button" class="fs-modal-cancel" onclick="closeModals()">Cancel</button>
                <button type="submit" class="fs-modal-save">Save Discount</button>
            </div>
        </form>
    </div>
</div>

<script>
const BASE = '<?= base_url('admin/fees') ?>';
function showModal(id){document.getElementById(id).classList.add('show');}
function closeModals(){document.querySelectorAll('.fs-modal-bg').forEach(m=>m.classList.remove('show'));}

function openItemModal(item){
    const f=document.getElementById('itemForm');
    if(item){
        f.action=BASE+'/items/update/'+item.id;
        document.getElementById('itemModalTitle').innerHTML='<i class="ri-edit-line" style="color:#0284c7;"></i> Edit Fee Item';
        document.getElementById('item_name').value=item.name||'';
        document.getElementById('item_type').value=item.type||'class';
        document.getElementById('item_price').value=item.price||'';
        document.getElementById('item_desc').value=item.description||'';
    }else{
        f.reset();
        f.action=BASE+'/items/store';
        document.getElementById('itemModalTitle').innerHTML='<i class="ri-price-tag-3-line" style="color:#0284c7;"></i> New Fee Item';
    }
    showModal('itemModal');
}
function openDiscountModal(d){
    const f=document.getElementById('discForm');
    if(d){
        f.action=BASE+'/discounts/update/'+d.id;
        document.getElementById('discModalTitle').innerHTML='<i class="ri-edit-line" style="color:#0284c7;"></i> Edit Discount';
        document.getElementById('disc_name').value=d.name||'';
        document.getElementById('disc_type').value=d.type||'percentage';
        document.getElementById('disc_value').value=d.value||'';
        document.getElementById('disc_applies').value=d.applies_to||'all';
    }else{
        f.reset();
        f.action=BASE+'/discounts/store';
        document.getElementById('discModalTitle').innerHTML='<i class="ri-coupon-3-line" style="color:#0284c7;"></i> New Discount';
    }
    showModal('discountModal');
}
</script>
<?= $this->endSection() ?>
