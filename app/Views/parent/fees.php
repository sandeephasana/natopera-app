<?= $this->extend('layouts/parent') ?>
<?= $this->section('content') ?>
<?php $money = fn($n) => '$' . number_format((float)$n, 2); ?>
<style>
.fw{padding:20px 24px 55px;}
.fw h2{font-size:23px;font-weight:900;margin:0 0 16px;color:var(--text-primary);}
.combined{background:linear-gradient(135deg,#0c4a6e,#0ea5e9 60%,#38bdf8);border-radius:18px;padding:20px 24px;color:#fff;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;}
.combined .v{font-size:32px;font-weight:900;}
.cgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;margin-bottom:20px;}
.cc{background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;padding:14px 16px;box-shadow:var(--shadow-card);color:var(--text-primary);}
.card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);overflow:hidden;margin-bottom:16px;}
.card-hd{padding:13px 18px;border-bottom:1px solid var(--border-subtle);font-size:15px;font-weight:800;color:var(--text-primary);display:flex;align-items:center;gap:8px;}
.chip{display:inline-flex;align-items:center;gap:6px;background:var(--accent-light);color:var(--accent-text);border-radius:8px;padding:3px 10px;font-size:14px;font-weight:800;margin-left:8px;}
.row{display:flex;align-items:center;gap:12px;padding:11px 18px;border-top:1px solid var(--border-subtle);font-size:15px;color:var(--text-primary);}
.paybtn{display:inline-flex;align-items:center;gap:5px;background:var(--accent-grad);color:#fff;border-radius:9px;padding:6px 12px;font-size:14px;font-weight:800;text-decoration:none;}
.pill{border-radius:7px;padding:2px 9px;font-size:12.5px;font-weight:800;text-transform:capitalize;}
.empty{padding:24px;text-align:center;color:var(--text-faint,#b6bccb);font-size:15px;}
</style>

<div class="fw">
  <h2>Family Fees</h2>

  <?php if(session()->getFlashdata('success')): ?><div style="background:var(--bg-success,#ecfdf5);color:var(--text-success,#059669);border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if(session()->getFlashdata('error')): ?><div style="background:var(--bg-danger,#fef2f2);color:var(--text-danger,#dc2626);border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <div class="combined">
    <div><div style="font-size:14px;opacity:.85;font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Combined Family Balance</div><div class="v"><?= $money($family['combined']) ?></div></div>
    <div style="font-size:14.5px;opacity:.9;"><?= count($family['children']) ?> child<?= count($family['children'])==1?'':'ren' ?> · <?= esc(session()->get('tenant_name') ?: '') ?></div>
  </div>

  <!-- Child-wise outstanding -->
  <div class="cgrid">
    <?php foreach($family['children'] as $fc): ?>
    <div class="cc">
      <div style="font-size:15.5px;font-weight:800;"><?= esc($fc['name']) ?></div>
      <div style="font-size:26px;font-weight:900;color:<?= $fc['due']>0?'#ef4444':'#059669' ?>;margin:6px 0 2px;"><?= $money($fc['due']) ?></div>
      <div style="font-size:13px;color:var(--text-secondary);"><?= (int)$fc['invoices'] ?> open invoice<?= $fc['invoices']==1?'':'s' ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Pending invoices per child -->
  <?php if(empty($pending)): ?>
    <div class="ds-card"><div class="ds-empty"><i class="ri-checkbox-circle-line" style="font-size:28px;display:block;margin-bottom:8px;color:#10b981;"></i>No outstanding fees across your family. 🎉</div></div>
  <?php else: foreach($pending as $blk): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-user-line" style="color:var(--accent);"></i> <?= esc($blk['child']['name']) ?> <span class="chip"><?= count($blk['invoices']) ?> invoice<?= count($blk['invoices'])==1?'':'s' ?></span></div>
      <?php foreach($blk['invoices'] as $i): ?>
        <div class="row">
          <div style="flex:1;"><?php if (($i['invoice_type'] ?? '') === 'event_expense'): /* V2.7.001 — name the expense and its event */ ?><div style="font-weight:700;">Event Expense — <?= esc($i['expense_item'] ?? 'Event') ?></div><div style="font-size:13px;"><?= esc($i['event_name'] ?? ($i['notes'] ?? '')) ?></div><?php else: ?><div style="font-weight:700;text-transform:capitalize;"><?= str_replace('_',' ',esc($i['invoice_type'])) ?><?= !empty($i['class_name'])?' — '.esc($i['class_name']):'' ?></div><?php endif; ?><div style="font-size:13px;color:var(--text-secondary);"><?= $money($i['due_amount']) ?> due<?= !empty($i['due_date'])?' · by '.date('M j, Y',strtotime($i['due_date'])):'' ?> · <?= esc($i['bill_id'] ?: '#'.$i['id']) ?></div></div>
          <span class="pill" style="background:<?= $i['status']==='overdue'?'#fee2e2;color:#b91c1c':'#fef3c7;color:#92400e' ?>;"><?= ucfirst($i['status']) ?></span>
          <a class="paybtn" href="<?= base_url('parent/pay/'.$i['id']) ?>" style="white-space:nowrap;"><i class="ri-bank-card-line"></i> Pay<?= ($i['invoice_type'] ?? '') === 'event_expense' ? ' $'.number_format((float) $i['due_amount'], 2) : '' ?></a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; endif; ?>

  <!-- Combined payment history -->
  <div class="ds-card">
    <div class="ds-card-hd"><i class="ri-history-line" style="color:#059669;"></i> Combined Payment History</div>
    <?php if(empty($history)): ?><div class="ds-empty">No payments recorded yet.</div>
    <?php else: foreach($history as $h): ?>
      <div class="row">
        <span style="width:34px;height:34px;border-radius:10px;background:var(--bg-success,#d1fae5);color:var(--text-success,#065f46);display:flex;align-items:center;justify-content:center;font-size:17px;flex:0 0 auto;"><i class="ri-check-line"></i></span>
        <div style="flex:1;min-width:0;"><div style="font-weight:700;"><?= $money($h['amount']) ?> <span style="font-size:13px;color:var(--text-secondary);font-weight:600;">· <?= esc($h['student_name']) ?></span></div><div style="font-size:13px;color:var(--text-secondary);text-transform:capitalize;"><?= esc(str_replace('_',' ',$h['invoice_type']??'')) ?> · <?= esc($h['method']) ?> · <?= !empty($h['paid_at'])?date('M j, Y',strtotime($h['paid_at'])):'' ?></div></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
