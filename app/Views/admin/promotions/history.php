<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<?php
  $ACT = [
    'promote'  => ['Promoted',   '#059669', 'var(--bg-success)', 'ri-arrow-up-circle-line'],
    'transfer' => ['Transferred','#0284c7', 'var(--bg-info)',    'ri-swap-line'],
    'graduate' => ['Graduated',  '#0ea5e9', 'var(--ic-purple)',  'ri-graduation-cap-line'],
    'archive'  => ['Archived',   '#94a3b8', 'var(--bg-card-2)',  'ri-archive-line'],
    'drop'     => ['Dropped',    '#dc2626', 'var(--bg-danger)',  'ri-user-unfollow-line'],
  ];
  $f = $filters;
?>
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;color:var(--text-primary);}
.pg-head{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;}
.pg-head h2{font-size:25px;font-weight:900;margin:0 0 3px;}
.pg-head p{font-size:15px;color:var(--text-secondary);margin:0;}
.qbtn{display:inline-flex;align-items:center;gap:7px;border-radius:12px;padding:10px 15px;font-size:15px;font-weight:800;cursor:pointer;border:none;text-decoration:none;background:var(--accent-grad);color:#fff;}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;margin-bottom:18px;}
.cnt{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:14px 16px;box-shadow:var(--shadow-card);}
.cnt .ic{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:8px;}
.cnt .n{font-size:26px;font-weight:900;} .cnt .t{font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;}
.filters{display:flex;gap:8px;flex-wrap:wrap;background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:11px 12px;margin-bottom:18px;box-shadow:var(--shadow-card);align-items:center;}
.fctl{border:1px solid var(--border-field);background:var(--bg-field);color:var(--text-primary);border-radius:10px;padding:8px 11px;font-family:inherit;font-size:14.5px;font-weight:600;outline:none;}
.tbl-wrap{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;box-shadow:var(--shadow-card);overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:760px;}
th{text-align:left;font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;padding:12px 14px;border-bottom:1px solid var(--border-2);}
td{padding:12px 14px;border-bottom:1px solid var(--border-2);font-size:14.5px;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:var(--bg-hover);}
.abadge{display:inline-flex;align-items:center;gap:5px;border-radius:20px;padding:3px 10px;font-size:12.5px;font-weight:800;}
.flow{display:flex;align-items:center;gap:6px;font-weight:700;color:var(--text-body);flex-wrap:wrap;}
.flow .a{color:var(--text-faint);}
.empty{padding:44px;text-align:center;color:var(--text-secondary);}
</style>

<div class="pg">
  <div class="pg-head">
    <div><h2>Promotion History</h2><p>Every promotion, transfer, graduation, archive and drop — with full lineage.</p></div>
    <a class="qbtn" href="<?= base_url('admin/promotions') ?>"><i class="ri-add-line"></i> New Promotion</a>
  </div>

  <div class="cards">
    <?php foreach ($ACT as $key => $a): ?>
      <div class="cnt">
        <div class="ic" style="background:<?= $a[2] ?>;color:<?= $a[1] ?>;"><i class="<?= $a[3] ?>"></i></div>
        <div class="n"><?= (int) ($counts[$key] ?? 0) ?></div>
        <div class="t"><?= $a[0] ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <form method="get" class="filters">
    <select name="action" class="fctl" onchange="this.form.submit()">
      <option value="">All actions</option>
      <?php foreach ($ACT as $key=>$a): ?><option value="<?= $key ?>" <?= $f['action']===$key?'selected':'' ?>><?= $a[0] ?></option><?php endforeach; ?>
    </select>
    <select name="semester_id" class="fctl" onchange="this.form.submit()">
      <option value="">All semesters</option>
      <?php foreach ($semesters as $s): ?><option value="<?= $s['id'] ?>" <?= (int)$f['semester_id']===(int)$s['id']?'selected':'' ?>><?= esc($s['name']) ?></option><?php endforeach; ?>
    </select>
    <input type="date" name="from" class="fctl" value="<?= esc($f['from'],'attr') ?>" onchange="this.form.submit()">
    <input type="date" name="to" class="fctl" value="<?= esc($f['to'],'attr') ?>" onchange="this.form.submit()">
    <?php if ($f['action']||$f['semester_id']||$f['from']||$f['to']): ?>
      <a class="fctl" href="<?= base_url('admin/promotions/history') ?>" style="text-decoration:none;">Clear</a>
    <?php endif; ?>
  </form>

  <div class="tbl-wrap">
    <?php if (empty($rows)): ?>
      <div class="empty"><i class="ri-history-line" style="font-size:38px;display:block;margin-bottom:10px;opacity:.4;"></i>No promotion records yet.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>Date</th><th>Student</th><th>Action</th><th>From → To</th><th>By</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $a = $ACT[$r['action']] ?? ['?','#888','var(--bg-card-2)','ri-question-line']; ?>
            <tr>
              <td style="white-space:nowrap;color:var(--text-secondary);"><?= esc(date('M j, Y g:i a', strtotime($r['created_at']))) ?></td>
              <td><strong><?= esc($r['student_name']) ?></strong><?php if($r['uid']): ?><br><span style="font-size:12.5px;color:var(--text-faint);"><?= esc($r['uid']) ?></span><?php endif; ?></td>
              <td><span class="abadge" style="background:<?= $a[2] ?>;color:<?= $a[1] ?>;"><i class="<?= $a[3] ?>"></i> <?= $a[0] ?></span></td>
              <td>
                <div class="flow">
                  <span><?= esc($r['source_class'] ?? '—') ?><?php if($r['source_semester']): ?> <span style="color:var(--text-faint);">(<?= esc($r['source_semester']) ?>)</span><?php endif; ?></span>
                  <?php if($r['target_class']): ?><i class="ri-arrow-right-line a"></i><span><?= esc($r['target_class']) ?> <span style="color:var(--text-faint);">(<?= esc($r['target_semester']) ?>)</span></span><?php endif; ?>
                </div>
              </td>
              <td style="color:var(--text-secondary);"><?= esc($r['performer_name'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
