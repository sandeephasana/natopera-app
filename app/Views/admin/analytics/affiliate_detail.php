<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
  $m  = static fn ($n) => '$' . number_format((float) $n, 2);
  $k  = static fn ($n) => number_format((int) $n);
  $bt = static fn ($t) => \App\Services\AffiliateBillingCalculator::label($t);
  $semLabel = $semester
      ? esc($semester['name']) . ' · ' . date('M j, Y', strtotime($semester['start_date']))
          . ' – ' . date('M j, Y', strtotime($semester['end_date']))
      : 'No active semester';
  $rentalPaid    = array_sum(array_map(fn($r) => (float) $r['amount_paid'], $rentals));
  $rentalBilled  = array_sum(array_map(fn($r) => (float) $r['amount'], $rentals));
  $affBilled     = array_sum(array_map(fn($i) => (float) $i['total_amount'], $invoices));
  $affPaid       = array_sum(array_map(fn($i) => (float) $i['amount_paid'], $invoices));
?>
<style>
/* V6.1.000 — Affiliate analytics detail. Same tokens as the rest of admin. */
.ar{font-family:inherit;background:var(--bg-primary,#f5f6f8);min-height:100vh;padding:24px 26px 80px;color:var(--text-primary,#111111);}
.ar *{box-sizing:border-box;}
.ar-hd{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:20px;}
.ar-hd h1{font-size:26px;font-weight:900;margin:0 0 6px;letter-spacing:-.3px;}
.ar-meta{display:flex;gap:8px;flex-wrap:wrap;align-items:center;font-size:14.5px;color:var(--text-secondary,#6b7280);}
.ar-pill{background:#e0f2fe;color:#0369a1;border-radius:20px;padding:4px 11px;font-size:13.5px;font-weight:700;}
.ar-acts{display:flex;gap:8px;flex-wrap:wrap;}
.ar-btn{display:inline-flex;align-items:center;gap:6px;background:var(--bg-card,#fff);border:1.5px solid var(--border-color,#e5e7eb);border-radius:10px;padding:8px 14px;font-size:14.5px;font-weight:700;text-decoration:none;color:inherit;}
.ar-btn:hover{border-color:var(--accent,#0ea5e9);color:var(--accent,#0ea5e9);}
.ar-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px;}
@media(max-width:1000px){.ar-grid{grid-template-columns:repeat(2,1fr);}}
.ar-k{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:14px;padding:14px 16px;}
.ar-kv{font-size:22px;font-weight:900;line-height:1.1;letter-spacing:-.4px;}
.ar-kl{font-size:12.5px;font-weight:800;color:var(--text-secondary,#6b7280);text-transform:uppercase;letter-spacing:.5px;margin-top:4px;}
.ar-ks{font-size:12px;color:#999ea4;font-weight:600;margin-top:1px;}
.ar-cols{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;}
@media(max-width:900px){.ar-cols{grid-template-columns:1fr;}}
.ar-card{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:16px;overflow:hidden;margin-bottom:16px;}
.ar-ch{padding:13px 18px;border-bottom:1px solid var(--border-color,#e5e7eb);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;background:#fbfaff;}
.ar-ct{font-size:15.5px;font-weight:900;display:flex;align-items:center;gap:7px;margin:0;}
.ar-sc{overflow-x:auto;}
.ar-t{width:100%;border-collapse:separate;border-spacing:0;min-width:520px;}
.ar-t th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary,#6b7280);font-weight:800;padding:10px 16px;border-bottom:1.5px solid var(--border-color,#e5e7eb);white-space:nowrap;}
.ar-t td{padding:11px 16px;border-bottom:1px solid var(--border-color,#e5e7eb);font-size:14.5px;}
.ar-t tbody tr:last-child td{border-bottom:none;}
.ar-t tbody tr:hover td{background:#fbfaff;}
.ar-b{display:inline-block;padding:3px 8px;border-radius:6px;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;white-space:nowrap;}
.b-active,.b-paid{background:#dcfce7;color:#15803d;}
.b-pending,.b-partially_paid,.b-partial{background:#fef3c7;color:#92400e;}
.b-overdue,.b-inactive,.b-suspended{background:#fee2e2;color:#b91c1c;}
.b-cancelled,.b-refunded{background:#e5e7eb;color:#374151;}
.ar-row{display:flex;justify-content:space-between;gap:10px;padding:7px 18px;font-size:14.5px;border-bottom:1px solid #f5f6f8;}
.ar-row:last-child{border-bottom:none;}
.ar-row strong{font-weight:800;}
.ar-empty{padding:26px 18px;text-align:center;color:var(--text-secondary,#6b7280);font-size:14.5px;}
.ar-empty i{font-size:28px;opacity:.35;display:block;margin-bottom:7px;}
.ar-bar{display:flex;height:9px;border-radius:5px;overflow:hidden;margin:12px 18px 6px;background:#f1f2f4;}
.ar-bar i{display:block;height:100%;}
.ar-leg{display:flex;gap:14px;flex-wrap:wrap;padding:0 18px 14px;font-size:13.5px;color:var(--text-secondary,#6b7280);}
.ar-leg span{display:inline-flex;align-items:center;gap:5px;}
.ar-dot{width:9px;height:9px;border-radius:3px;display:inline-block;}
@media(max-width:640px){.ar{padding:16px 14px 60px;}}
</style>

<div class="ar">
  <div class="ar-hd">
    <div>
      <h1><?= esc($aff['name']) ?></h1>
      <div class="ar-meta">
        <span class="ar-b b-<?= esc($aff['status']) ?>"><?= ucfirst($aff['status']) ?></span>
        <?php if (!empty($aff['email'])): ?><span><i class="ri-mail-line"></i> <?= esc($aff['email']) ?></span><?php endif; ?>
        <?php if (!empty($aff['city'])): ?><span><i class="ri-map-pin-line"></i> <?= esc($aff['city']) ?></span><?php endif; ?>
        <span class="ar-pill"><?= $semLabel ?></span>
      </div>
    </div>
    <div class="ar-acts">
      <a class="ar-btn" href="<?= base_url('admin/analytics') ?>" data-back><i class="ri-arrow-left-line"></i> Back</a>
      <a class="ar-btn" href="<?= base_url('admin/affiliates/view/' . (int) $aff['id']) ?>"><i class="ri-community-line"></i> View Affiliate</a>
      <a class="ar-btn" href="<?= base_url('admin/affiliates/students/' . (int) $aff['id']) ?>"><i class="ri-user-heart-line"></i> Students</a>
      <a class="ar-btn" href="<?= base_url('admin/affiliate-billing/settings') ?>"><i class="ri-bill-line"></i> Billing</a>
     
    </div>
  </div>

  <?php // ── summary ─────────────────────────────────────────────────────── ?>
  <div class="ar-grid">
    <div class="ar-k"><div class="ar-kv" style="color:#475569;"><?= $k($students['total']) ?></div>
      <div class="ar-kl">Students</div><div class="ar-ks"><?= $k($students['active']) ?> active · <?= $k($students['inactive']) ?> inactive</div></div>
    <div class="ar-k"><div class="ar-kv" style="color:#0284c7;"><?= $k(count($classes)) ?></div>
      <div class="ar-kl">Classes</div><div class="ar-ks"><?= $semester ? 'this semester' : 'all' ?></div></div>
    <div class="ar-k"><div class="ar-kv" style="color:#0369a1;"><?= $k(count($staff)) ?></div>
      <div class="ar-kl">Staff</div><div class="ar-ks">teachers &amp; admins</div></div>
    <div class="ar-k"><div class="ar-kv" style="color:#b45309;"><?= $k($finance['overdue_count'] ?? 0) ?></div>
      <div class="ar-kl">Overdue Invoices</div><div class="ar-ks">student billing</div></div>
  </div>
  <div class="ar-grid">
    <div class="ar-k"><div class="ar-kv" style="color:#2563eb;"><?= $m($finance['total_billed']) ?></div>
      <div class="ar-kl">Student Revenue</div><div class="ar-ks">gross billed, this semester</div></div>
    <div class="ar-k"><div class="ar-kv" style="color:#0891b2;"><?= $m($rentalBilled) ?></div>
      <div class="ar-kl">Rental Revenue</div><div class="ar-ks">all periods</div></div>
    <div class="ar-k"><div class="ar-kv" style="color:#059669;"><?= $m($finance['total_collected'] + $rentalPaid) ?></div>
      <div class="ar-kl">Collected</div><div class="ar-ks">student + rental</div></div>
    <div class="ar-k"><div class="ar-kv" style="color:<?= $finance['total_due'] > 0 ? '#b91c1c' : '#059669' ?>;"><?= $m($finance['total_due']) ?></div>
      <div class="ar-kl">Outstanding</div><div class="ar-ks">still owed by students</div></div>
  </div>

  <?php // ── revenue split ──────────────────────────────────────────────── ?>
  <?php $tot = (float) $finance['total_billed'] + $rentalBilled;
        $sPc = $tot > 0 ? round((float) $finance['total_billed'] / $tot * 100) : 0; ?>
  <div class="ar-card">
    <div class="ar-ch"><h3 class="ar-ct"><i class="ri-pie-chart-2-line" style="color:#0369a1;"></i> Revenue by Source</h3>
      <span style="font-size:14.5px;font-weight:800;"><?= $m($tot) ?> total</span></div>
    <?php if ($tot > 0): ?>
      <div class="ar-bar">
        <i style="width:<?= $sPc ?>%;background:#2563eb;"></i>
        <i style="width:<?= 100 - $sPc ?>%;background:#0891b2;"></i>
      </div>
      <div class="ar-leg">
        <span><i class="ar-dot" style="background:#2563eb;"></i> Student billing <?= $m($finance['total_billed']) ?> (<?= $sPc ?>%)</span>
        <span><i class="ar-dot" style="background:#0891b2;"></i> Rental <?= $m($rentalBilled) ?> (<?= 100 - $sPc ?>%)</span>
      </div>
    <?php else: ?>
      <div class="ar-empty"><i class="ri-pie-chart-2-line"></i>No revenue recorded for this affiliate yet.</div>
    <?php endif; ?>
  </div>

  <div class="ar-cols">
    <?php // ── affiliate billing ────────────────────────────────────────── ?>
    <div class="ar-card" style="margin-bottom:0;">
      <div class="ar-ch"><h3 class="ar-ct"><i class="ri-bill-line" style="color:#059669;"></i> Affiliate Billing</h3>
        <a class="ar-btn" style="padding:5px 11px;font-size:13.5px;" href="<?= base_url('admin/affiliate-billing/settings') ?>">Configure</a></div>
      <?php if (!$setting): ?>
        <div class="ar-empty"><i class="ri-bill-line"></i>No billing configured for this affiliate.</div>
      <?php else: ?>
        <div class="ar-row"><span>Billing type</span><strong><?= esc($bt($setting['billing_type'])) ?></strong></div>
        <div class="ar-row"><span>Billing cycle</span><strong><?= ucfirst(esc($setting['billing_cycle'])) ?></strong></div>
        <?php if ($breakdown && $breakdown['ok']): ?>
          <?php if ($setting['billing_type'] === 'per_student'): ?>
            <div class="ar-row"><span>Students in semester</span><strong><?= $k($breakdown['students']) ?></strong></div>
            <div class="ar-row"><span>Rate per student</span><strong><?= $m($setting['rate_per_student']) ?></strong></div>
          <?php else: ?>
            <div class="ar-row"><span>Revenue amount</span><strong><?= $m($breakdown['revenue']) ?></strong></div>
            <div class="ar-row"><span>Percentage</span><strong><?= rtrim(rtrim(number_format($breakdown['percent'], 3), '0'), '.') ?>%</strong></div>
          <?php endif; ?>
          <div class="ar-row"><span>Semester months</span><strong><?= (int) $breakdown['months'] ?></strong></div>
          <div class="ar-row"><span>Semester total</span><strong><?= $m($breakdown['semester_total']) ?></strong></div>
          <div class="ar-row"><span>Monthly invoice</span><strong style="color:#0369a1;"><?= $m($breakdown['monthly']) ?></strong></div>
        <?php elseif ($breakdown): ?>
          <div class="ar-row"><span>Preview unavailable</span><strong><?= esc($breakdown['reason'] ?? '—') ?></strong></div>
        <?php endif; ?>
        <div class="ar-row" style="border-top:1px solid var(--border-color,#e5e7eb);"><span>Invoices generated</span><strong><?= $k(count($invoices)) ?></strong></div>
        <div class="ar-row"><span>Billed / Paid</span><strong><?= $m($affBilled) ?> / <?= $m($affPaid) ?></strong></div>
        <div class="ar-row"><span>Outstanding</span><strong style="color:<?= ($affBilled - $affPaid) > 0 ? '#b91c1c' : '#059669' ?>;"><?= $m($affBilled - $affPaid) ?></strong></div>
      <?php endif; ?>
    </div>

    <?php // ── student billing breakdown ────────────────────────────────── ?>
    <div class="ar-card" style="margin-bottom:0;">
      <div class="ar-ch"><h3 class="ar-ct"><i class="ri-money-dollar-circle-line" style="color:#2563eb;"></i> Student Billing</h3>
        <span style="font-size:13.5px;color:var(--text-secondary,#6b7280);"><?= $semester ? esc($semester['name']) : 'all invoices' ?></span></div>
      <div class="ar-row"><span>Invoices</span><strong><?= $k($finance['total_invoices']) ?></strong></div>
      <div class="ar-row"><span>Gross billed</span><strong><?= $m($finance['total_billed']) ?></strong></div>
      <div class="ar-row"><span>Collected</span><strong style="color:#059669;"><?= $m($finance['total_collected']) ?></strong></div>
      <div class="ar-row"><span>Outstanding</span><strong style="color:<?= $finance['total_due'] > 0 ? '#b91c1c' : '#059669' ?>;"><?= $m($finance['total_due']) ?></strong></div>
      <div class="ar-row"><span>Paid invoices</span><strong><?= $k($finance['paid_count']) ?></strong></div>
      <div class="ar-row"><span>Overdue</span><strong><?= $k($finance['overdue_count']) ?> · <?= $m($finance['overdue_amount']) ?></strong></div>
      <div class="ar-row"><span>Collection rate</span><strong><?= (float) $finance['collection_rate'] ?>%</strong></div>
    </div>
  </div>

  <?php // ── classes ─────────────────────────────────────────────────────── ?>
  <div class="ar-card">
    <div class="ar-ch"><h3 class="ar-ct"><i class="ri-calendar-check-line" style="color:#0284c7;"></i> Classes</h3>
      <span style="font-size:13.5px;color:var(--text-secondary,#6b7280);"><?= count($classes) ?> shown</span></div>
    <?php if (!$classes): ?>
      <div class="ar-empty"><i class="ri-calendar-line"></i>No classes found for this affiliate<?= $semester ? ' in ' . esc($semester['name']) : '' ?>.</div>
    <?php else: ?>
    <div class="ar-sc"><table class="ar-t">
      <thead><tr><th>Class</th><th>Students</th><th>Class fee</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($classes as $c): ?>
        <tr>
          <td><a href="<?= base_url('admin/classes/view/' . (int) $c['id']) ?>" style="font-weight:700;color:#0369a1;text-decoration:none;"><?= esc($c['name']) ?></a></td>
          <td><?= $k($c['students']) ?></td>
          <td><?= $m($c['class_fee']) ?></td>
          <td><span class="ar-b b-<?= esc($c['status']) ?>"><?= ucfirst($c['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </div>

  <?php // ── staff ───────────────────────────────────────────────────────── ?>
  <div class="ar-card">
    <div class="ar-ch"><h3 class="ar-ct"><i class="ri-user-star-line" style="color:#0369a1;"></i> Staff</h3>
      <span style="font-size:13.5px;color:var(--text-secondary,#6b7280);"><?= count($staff) ?> shown</span></div>
    <?php if (!$staff): ?>
      <div class="ar-empty"><i class="ri-user-line"></i>No staff found for this affiliate.</div>
    <?php else: ?>
    <div class="ar-sc"><table class="ar-t">
      <thead><tr><th>Name</th><th>Role</th><th>Classes</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($staff as $t): ?>
        <tr>
          <td style="font-weight:700;"><?= esc($t['name'] ?: '—') ?><?php if (!empty($t['email'])): ?><div style="font-size:13px;color:#999ea4;font-weight:500;"><?= esc($t['email']) ?></div><?php endif; ?></td>
          <td><?= esc($t['designation'] ?: ucfirst(str_replace('_', ' ', $t['role']))) ?></td>
          <td><?= $k($t['classes']) ?></td>
          <td><span class="ar-b b-<?= esc($t['status']) ?>"><?= ucfirst($t['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </div>

  <?php // ── affiliate billing invoices ──────────────────────────────────── ?>
  <div class="ar-card">
    <div class="ar-ch"><h3 class="ar-ct"><i class="ri-file-list-3-line" style="color:#059669;"></i> Billing History</h3></div>
    <?php if (!$invoices): ?>
      <div class="ar-empty"><i class="ri-file-list-3-line"></i>No affiliate billing invoices generated yet.</div>
    <?php else: ?>
    <div class="ar-sc"><table class="ar-t">
      <thead><tr><th>Invoice</th><th>Period</th><th>Type</th><th>Amount</th><th>Paid</th><th>Due</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($invoices as $i): ?>
        <tr>
          <td style="font-weight:700;"><?= esc($i['invoice_number']) ?></td>
          <td><?= esc(date('M Y', mktime(0, 0, 0, (int) $i['billing_month'], 1, (int) $i['billing_year']))) ?></td>
          <td><?= esc($bt($i['billing_type'])) ?></td>
          <td><?= $m($i['total_amount']) ?></td>
          <td style="color:#059669;"><?= $m($i['amount_paid']) ?></td>
          <td style="color:<?= ($i['total_amount'] - $i['amount_paid']) > 0 ? '#b91c1c' : '#059669' ?>;"><?= $m($i['total_amount'] - $i['amount_paid']) ?></td>
          <td><span class="ar-b b-<?= esc($i['status']) ?>"><?= esc(str_replace('_', ' ', $i['status'])) ?></span></td>
          <td><a class="ar-btn" style="padding:4px 10px;font-size:13px;" href="<?= base_url('admin/affiliate-billing/invoice/' . (int) $i['id']) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </div>

  

</div>
<?= $this->endSection() ?>
