<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.kpi-row{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:22px;}
@media(max-width:1000px){.kpi-row{grid-template-columns:repeat(3,1fr);}}
@media(max-width:600px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border-radius:16px;border:1px solid #e5e7eb;box-shadow:0 2px 10px rgba(17, 24, 39,.05);padding:16px 18px;position:relative;overflow:hidden;transition:transform .2s;}
.kpi:hover{transform:translateY(-2px);}
.kpi-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;margin-bottom:10px;}
.kpi-val{font-size:24px;font-weight:900;color:#111111;line-height:1;}
.kpi-lbl{font-size:12px;font-weight:700;color:#000;text-transform:uppercase;letter-spacing:.8px;margin-top:4px;}

.tbl-wrap{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;}
table{width:100%;border-collapse:collapse;}
th{font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.8px;padding:12px 16px;border-bottom:1px solid #f1f2f4;text-align:left;white-space:nowrap;background:#f9fafb;}
td{padding:12px 16px;border-bottom:1px solid #f5f6f8;font-size:15px;color:#374151;vertical-align:middle;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:#f6f9fc;}

.att-bar{height:6px;border-radius:99px;background:#f3f4f6;overflow:hidden;width:70px;display:inline-block;vertical-align:middle;margin-right:6px;}
.att-fill{height:100%;border-radius:99px;}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <h2 style="font-size:26px;font-weight:900;color:#111111;margin:0 0 3px;">Affiliate Reports</h2>
      <p style="font-size:15px;color:#000;margin:0;">Cross-affiliate comparison · <?= date('F Y', mktime(0,0,0,$month,1,$year)) ?></p>
    </div>
    <a href="<?= base_url('admin/affiliates') ?>" style="display:inline-flex;align-items:center;gap:6px;background:#fff;border:1.5px solid #e5e7eb;color:#374151;border-radius:12px;padding:9px 16px;font-size:15px;font-weight:700;text-decoration:none;">
      <i class="ri-community-line"></i> Manage Affiliates
    </a>
  </div>

  <?php
    $totalAff       = count($affiliates);
    $totalStudents  = array_sum(array_column($affiliates,'students'));
    $totalTeachers  = array_sum(array_column($affiliates,'teachers'));
    $totalClasses   = array_sum(array_column($affiliates,'classes'));
    $totalRevenue   = array_sum(array_column($affiliates,'revenue_month'));
    $totalFeesDue   = array_sum(array_column($affiliates,'fees_outstanding'));
  ?>

  <!-- KPIs -->
  <div class="kpi-row">
    <div class="ds-kpi"><div class="kpi-icon" style="background:#f1f5f9;color:#475569;"><i class="ri-community-line"></i></div><div class="kpi-val"><?= $totalAff ?></div><div class="kpi-lbl">Affiliates</div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#e0f2fe;color:#0284c7;"><i class="ri-user-heart-line"></i></div><div class="kpi-val"><?= $totalStudents ?></div><div class="kpi-lbl">Students</div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#e0f2fe;color:#0369a1;"><i class="ri-user-star-line"></i></div><div class="kpi-val"><?= $totalTeachers ?></div><div class="kpi-lbl">Teachers</div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#d1fae5;color:#059669;"><i class="ri-money-rupee-circle-line"></i></div><div class="kpi-val">$<?= number_format($totalRevenue,0) ?></div><div class="kpi-lbl">Revenue (<?= date('M') ?>)</div></div>
    <div class="ds-kpi"><div class="kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="ri-bill-line"></i></div><div class="kpi-val">$<?= number_format($totalFeesDue,0) ?></div><div class="kpi-lbl">Fees Outstanding</div></div>
  </div>

  <!-- Comparison table -->
  <div class="ds-tbl">
    <?php if(empty($affiliates)): ?>
      <div style="padding:48px;text-align:center;color:#000;font-size:15px;">No affiliates registered yet.</div>
    <?php else: ?>
    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>Affiliate</th>
            <th>Parent School</th>
            <th>Status</th>
            <th>Students</th>
            <th>Teachers</th>
            <th>Classes</th>
            <th>Enrollments</th>
            <th>Attendance (<?= date('M') ?>)</th>
            <th>Revenue (<?= date('M') ?>)</th>
            <th>Fees Due</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($affiliates as $a):
            $rate = (float)($a['att_rate'] ?? 0);
          ?>
          <tr>
            <td>
              <div style="font-weight:700;color:#111111;"><?= esc($a['name']) ?></div>
              <div style="font-size:13px;color:#000;">Since <?= date('M Y', strtotime($a['created_at'])) ?></div>
            </td>
            <td style="font-size:14px;color:#000;"><?= esc($a['parent_school_name'] ?? '—') ?></td>
            <td><span class="ds-badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
            <td style="font-weight:700;color:#0284c7;text-align:center;"><?= (int)$a['students'] ?></td>
            <td style="font-weight:700;color:#0369a1;text-align:center;"><?= (int)$a['teachers'] ?></td>
            <td style="font-weight:700;text-align:center;"><?= (int)$a['classes'] ?></td>
            <td style="font-weight:700;text-align:center;"><?= (int)$a['enrollments'] ?></td>
            <td>
              <?php if($rate > 0): ?>
                <div style="display:flex;align-items:center;gap:6px;">
                  <div class="att-bar"><div class="att-fill" style="width:<?= $rate ?>%;background:<?= $rate>=75?'#10b981':($rate>=50?'#f59e0b':'#ef4444') ?>;"></div></div>
                  <span style="font-size:14px;font-weight:800;color:<?= $rate>=75?'#059669':($rate>=50?'#d97706':'#ef4444') ?>;"><?= $rate ?>%</span>
                </div>
              <?php else: ?>
                <span style="color:#d1d5db;font-size:14px;">—</span>
              <?php endif; ?>
            </td>
            <td style="font-weight:700;color:#059669;">$<?= number_format($a['revenue_month'],0) ?></td>
            <td style="font-weight:700;color:<?= $a['fees_outstanding']>0?'#ef4444':'#000' ?>;">$<?= number_format($a['fees_outstanding'],0) ?></td>
            <td>
              <a href="<?= base_url('admin/affiliate-reports/'.$a['id']) ?>"
                 style="display:inline-flex;align-items:center;gap:4px;padding:5px 11px;border-radius:8px;font-size:13px;font-weight:700;background:#f1f5f9;color:#475569;text-decoration:none;">
                <i class="ri-bar-chart-line"></i> Report
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <!-- Totals row -->
        <tfoot>
          <tr style="background:#f9fafb;">
            <td colspan="3" style="font-weight:800;color:#111111;padding:12px 16px;">Platform Total</td>
            <td style="font-weight:900;color:#0284c7;text-align:center;"><?= $totalStudents ?></td>
            <td style="font-weight:900;color:#0369a1;text-align:center;"><?= $totalTeachers ?></td>
            <td style="font-weight:900;text-align:center;"><?= $totalClasses ?></td>
            <td style="font-weight:900;text-align:center;"><?= array_sum(array_column($affiliates,'enrollments')) ?></td>
            <td>—</td>
            <td style="font-weight:900;color:#059669;">$<?= number_format($totalRevenue,0) ?></td>
            <td style="font-weight:900;color:#ef4444;">$<?= number_format($totalFeesDue,0) ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
