<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php // V5.5.000 — affiliate-scoped student list. Read-only: student management
      // actions stay on the school's own /admin/students screen. ?>
<style>
.afs-wrap{font-family:inherit;background:var(--bg-primary,#f5f6f8);min-height:100vh;padding:24px 26px 80px;color:var(--text-primary,#111111);}
.afs-wrap *{box-sizing:border-box;}
.afs-head{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:20px;}
.afs-head h1{font-size:26px;font-weight:900;margin:0 0 4px;letter-spacing:-.3px;display:flex;align-items:center;gap:10px;}
.afs-head p{font-size:15px;color:var(--text-secondary,#6b7280);margin:0;font-weight:500;}
.afs-btn{display:inline-flex;align-items:center;gap:7px;background:var(--bg-card,#fff);border:1.5px solid var(--border-color,#e5e7eb);border-radius:11px;padding:9px 16px;font-size:15px;font-weight:700;text-decoration:none;color:inherit;}
.afs-btn:hover{border-color:var(--accent,#0ea5e9);color:var(--accent,#0ea5e9);}
.afs-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center;}
.afs-inp{border:1px solid var(--border-color,#e5e7eb);border-radius:10px;padding:8px 12px;font-size:15px;font-family:inherit;background:var(--bg-card,#fff);color:inherit;min-width:200px;}
.afs-chip{padding:7px 13px;border-radius:9px;border:1px solid var(--border-color,#e5e7eb);background:var(--bg-card,#fff);font-size:14.5px;font-weight:700;color:var(--text-secondary,#6b7280);text-decoration:none;}
.afs-chip.on{background:var(--accent,#0ea5e9);border-color:var(--accent,#0ea5e9);color:#fff;}
.afs-card{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:18px;overflow:hidden;}
.afs-scroll{overflow-x:auto;}
.afs-tbl{width:100%;border-collapse:separate;border-spacing:0;min-width:760px;}
.afs-tbl th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary,#6b7280);font-weight:800;padding:12px 16px;border-bottom:1.5px solid var(--border-color,#e5e7eb);white-space:nowrap;}
.afs-tbl td{padding:13px 16px;border-bottom:1px solid var(--border-color,#e5e7eb);font-size:15px;}
.afs-tbl tbody tr:last-child td{border-bottom:none;}
.afs-nm{font-weight:700;}
.afs-sub{font-size:13.5px;color:var(--text-secondary,#6b7280);margin-top:1px;}
.afs-b{display:inline-block;padding:3px 9px;border-radius:6px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;}
.b-active{background:#dcfce7;color:#15803d;} .b-pending{background:#fef3c7;color:#92400e;}
.b-inactive{background:#e5e7eb;color:#374151;} .b-graduated{background:#dbeafe;color:#1e40af;}
.afs-empty{text-align:center;padding:50px 20px;color:var(--text-secondary,#6b7280);}
.afs-empty i{font-size:38px;opacity:.35;display:block;margin-bottom:10px;}
.afs-pg{display:flex;gap:6px;justify-content:center;padding:16px;flex-wrap:wrap;}
.afs-pg a,.afs-pg span{padding:7px 12px;border-radius:8px;font-size:14.5px;font-weight:700;text-decoration:none;border:1px solid var(--border-color,#e5e7eb);color:inherit;}
.afs-pg .cur{background:var(--accent,#0ea5e9);border-color:var(--accent,#0ea5e9);color:#fff;}
@media(max-width:640px){.afs-wrap{padding:16px 14px 60px;}}
</style>

<div class="afs-wrap">
  <div class="afs-head">
    <div>
      <h1><i class="ri-team-line" style="color:var(--accent,#0ea5e9);"></i> <?= esc($affiliate['name']) ?></h1>
      <p><?= (int) $total ?> student<?= $total == 1 ? '' : 's' ?> at this affiliate</p>
    </div>
    <a class="afs-btn" href="<?= base_url('admin/affiliates') ?>" data-back>
      <i class="ri-arrow-left-line"></i> Back
    </a>
  </div>

  <form method="GET" class="afs-bar">
    <input class="afs-inp" type="text" name="q" value="<?= esc($q) ?>" placeholder="Search name or ID…">
    <button class="afs-btn" type="submit"><i class="ri-search-line"></i> Search</button>
    <?php foreach (['' => 'All', 'active' => 'Active', 'pending' => 'Pending', 'inactive' => 'Inactive'] as $k => $lbl): ?>
      <a class="afs-chip <?= $status === $k ? 'on' : '' ?>"
         href="<?= base_url('admin/affiliates/students/' . (int) $affiliate['id']) ?><?= $k ? '?status=' . $k : '' ?>"><?= esc($lbl) ?></a>
    <?php endforeach; ?>
  </form>

  <div class="afs-card">
    <?php if (empty($students)): ?>
      <div class="afs-empty">
        <i class="ri-user-search-line"></i>
        <strong>No students found</strong><br>
        <?= $q || $status ? 'Try clearing the filters.' : 'This affiliate has no students yet.' ?>
      </div>
    <?php else: ?>
    <div class="afs-scroll">
      <table class="afs-tbl">
        <thead>
          <tr><th>Student</th><th>Login ID</th><th>Parent</th><th>Classes</th><th>Fees Due</th><th>Status</th><th>Joined</th></tr>
        </thead>
        <tbody>
        <?php foreach ($students as $s): ?>
          <tr>
            <td>
              <div class="afs-nm"><?= esc(trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''))) ?></div>
              <div class="afs-sub"><?= esc($s['uid'] ?? '—') ?></div>
            </td>
            <td class="afs-sub"><?= esc($s['student_login_id'] ?? '—') ?></td>
            <td>
              <div><?= esc($s['parent_name'] ?: '—') ?></div>
              <?php if (!empty($s['parent_email'])): ?><div class="afs-sub"><?= esc($s['parent_email']) ?></div><?php endif; ?>
            </td>
            <td><?= (int) ($s['enrolled_classes'] ?? 0) ?></td>
            <td><?= ((float) ($s['fees_due'] ?? 0)) > 0
                    ? '<span style="color:#b91c1c;font-weight:800;">$' . number_format((float) $s['fees_due'], 2) . '</span>'
                    : '<span style="color:#15803d;font-weight:700;">Nil</span>' ?></td>
            <td><span class="afs-b b-<?= esc($s['status']) ?>"><?= esc($s['status']) ?></span></td>
            <td class="afs-sub"><?= !empty($s['created_at']) ? esc(date('d M Y', strtotime($s['created_at']))) : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages > 1): ?>
      <div class="afs-pg">
        <?php $base = base_url('admin/affiliates/students/' . (int) $affiliate['id'])
                    . '?' . http_build_query(array_filter(['q' => $q, 'status' => $status])); ?>
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <?php if ($i === $page): ?><span class="cur"><?= $i ?></span>
          <?php else: ?><a href="<?= $base ?><?= $base[-1] === '?' ? '' : '&' ?>page=<?= $i ?>"><?= $i ?></a><?php endif; ?>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
