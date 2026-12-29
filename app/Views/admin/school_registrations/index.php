<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.rr{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.rr-hd{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:18px;flex-wrap:wrap;}
.rr-title{font-size:23px;font-weight:900;color:#111111;}
.rr-sub{font-size:14.5px;color:#000;margin-top:3px;}
.tiles{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:20px;}
@media(max-width:1000px){.tiles{grid-template-columns:repeat(2,1fr);}}
.tile{background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 2px 10px rgba(17, 24, 39,.05);
  padding:14px 16px;text-decoration:none;display:block;transition:border-color .15s;}
.tile:hover{border-color:#38bdf8;}
.tile.on{border-color:#0ea5e9;box-shadow:0 2px 12px rgba(17,17,17,.18);}
.tile-v{font-size:24px;font-weight:900;color:#111111;line-height:1;}
.tile-l{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;margin-top:5px;}
.bar{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:14px 16px;margin-bottom:16px;
  display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;}
.fg{display:flex;flex-direction:column;gap:5px;}
.fg label{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.5px;}
.bar input,.bar select{padding:9px 12px;border:1px solid #d9dde3;border-radius:10px;font-family:inherit;font-size:15px;color:#111111;background:#fff;}
.bar input:focus,.bar select:focus{outline:none;border-color:#38bdf8;}
.btn{padding:9px 16px;border:none;border-radius:10px;font-family:inherit;font-size:15px;font-weight:800;cursor:pointer;
  color:#fff;background:var(--accent-grad);text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
.btn-g{background:#fff;color:#000;border:1px solid #d9dde3;}
.tbl{background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 2px 10px rgba(17, 24, 39,.05);overflow:hidden;}
table{width:100%;border-collapse:collapse;}
th{font-size:12px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.6px;padding:11px 14px;
  border-bottom:1px solid #e5e7eb;background:#f9fafb;text-align:left;white-space:nowrap;}
th a{color:inherit;text-decoration:none;}
th a:hover{color:#0369a1;}
td{padding:11px 14px;border-bottom:1px solid #f5f6f8;font-size:14.5px;color:#374151;vertical-align:middle;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:#f6f9fc;}
.ref{font-family:ui-monospace,monospace;font-size:13.5px;font-weight:700;color:#0369a1;text-decoration:none;}
.nm{font-weight:800;color:#111111;}
.sub{font-size:13px;color:#94a3b8;}
.b{display:inline-block;border-radius:7px;padding:2px 9px;font-size:12.5px;font-weight:800;white-space:nowrap;}
.b-pending{background:#fef3c7;color:#92400e;} .b-email_pending{background:#e0f2fe;color:#075985;}
.b-approved{background:#d1fae5;color:#065f46;} .b-rejected{background:#fee2e2;color:#b91c1c;}
.b-cancelled,.b-draft{background:#f3f4f6;color:#000;} .b-provisioned{background:#e0f2fe;color:#0369a1;}
.empty{padding:50px 20px;text-align:center;color:#000;font-size:15px;}
.empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.35;}
.pager{display:flex;gap:5px;align-items:center;padding:13px 16px;font-size:14px;color:#000;flex-wrap:wrap;}
.pg-b{min-width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;
  border:1px solid #e5e7eb;background:#fff;color:#374151;font-size:14.5px;font-weight:700;text-decoration:none;padding:0 9px;}
.pg-b.on{background:var(--accent-grad);color:#fff;border-color:transparent;}
.note{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;border-radius:10px;padding:10px 14px;font-size:14px;font-weight:600;margin-bottom:16px;}
</style>

<div class="rr">
  <div class="rr-hd">
    <div>
      <div class="rr-title">Registration Requests</div>
      <div class="rr-sub">Public school signups awaiting review · <?= (int) $total ?> matching</div>
    </div>
  </div>

  <div class="note"><i class="ri-information-line"></i> Approving a request records the decision only. Creating the school/tenant is a separate step.</div>

  <?php
    $q = fn(array $o = []) => base_url('admin/school-registrations') . '?' . http_build_query(array_merge(array_filter([
        'q' => $filters['search'], 'status' => $filters['status'], 'country' => $filters['country'],
        'from' => $filters['from'], 'to' => $filters['to'], 'sort' => $filters['sort'], 'dir' => $filters['dir'],
        'archived' => $filters['archived'],
    ], fn($v) => $v !== '' && $v !== null), $o));
  ?>

  <div class="tiles">
    <a class="tile <?= $filters['status'] === '' && !$filters['archived'] ? 'on' : '' ?>" href="<?= $q(['status' => '', 'archived' => '', 'page' => 1]) ?>">
      <div class="tile-v"><?= array_sum(array_diff_key($counts, ['archived' => 0])) ?></div><div class="tile-l">All</div></a>
    <a class="tile <?= $filters['status'] === 'pending' ? 'on' : '' ?>" href="<?= $q(['status' => 'pending', 'archived' => '', 'page' => 1]) ?>">
      <div class="tile-v"><?= (int) ($counts['pending'] ?? 0) ?></div><div class="tile-l">Pending</div></a>
    <a class="tile <?= $filters['status'] === 'approved' ? 'on' : '' ?>" href="<?= $q(['status' => 'approved', 'archived' => '', 'page' => 1]) ?>">
      <div class="tile-v"><?= (int) ($counts['approved'] ?? 0) ?></div><div class="tile-l">Approved</div></a>
    <a class="tile <?= $filters['status'] === 'rejected' ? 'on' : '' ?>" href="<?= $q(['status' => 'rejected', 'archived' => '', 'page' => 1]) ?>">
      <div class="tile-v"><?= (int) ($counts['rejected'] ?? 0) ?></div><div class="tile-l">Rejected</div></a>
    <a class="tile <?= $filters['archived'] ? 'on' : '' ?>" href="<?= $q(['archived' => 1, 'status' => '', 'page' => 1]) ?>">
      <div class="tile-v"><?= (int) ($counts['archived'] ?? 0) ?></div><div class="tile-l">Archived</div></a>
  </div>

  <form method="get" action="<?= base_url('admin/school-registrations') ?>" class="bar">
    <?php if ($filters['archived']): ?><input type="hidden" name="archived" value="1"><?php endif; ?>
    <div class="fg" style="flex:1;min-width:220px;">
      <label>Search</label>
      <input type="text" name="q" value="<?= esc($filters['search']) ?>" placeholder="Reference, school, contact, email, phone…">
    </div>
    <div class="fg">
      <label>Status</label>
      <select name="status">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $k => $lbl): ?>
          <option value="<?= esc($k) ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="fg">
      <label>Country</label>
      <select name="country">
        <option value="">All</option>
        <?php foreach ($countries as $c): ?>
          <option value="<?= esc($c) ?>" <?= strtoupper($filters['country']) === $c ? 'selected' : '' ?>><?= esc($c) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="fg"><label>From</label><input type="date" name="from" value="<?= esc($filters['from']) ?>"></div>
    <div class="fg"><label>To</label><input type="date" name="to" value="<?= esc($filters['to']) ?>"></div>
    <button class="btn" type="submit"><i class="ri-filter-3-line"></i> Filter</button>
    <a class="btn btn-g" href="<?= base_url('admin/school-registrations') ?>">Reset</a>
  </form>

  <div class="tbl">
    <?php if (empty($rows)): ?>
      <div class="empty"><i class="ri-inbox-line"></i>No registration requests match these filters.</div>
    <?php else:
      $sortLink = function (string $col, string $label) use ($filters, $q) {
          $dir = ($filters['sort'] === $col && strtolower($filters['dir']) === 'asc') ? 'desc' : 'asc';
          $arrow = $filters['sort'] === $col ? (strtolower($filters['dir']) === 'asc' ? ' ▲' : ' ▼') : '';
          return '<a href="' . $q(['sort' => $col, 'dir' => $dir, 'page' => 1]) . '">' . esc($label) . $arrow . '</a>';
      }; ?>
      <table>
        <thead><tr>
          <th>Reference</th>
          <th><?= $sortLink('school_name', 'School') ?></th>
          <th>Primary Contact</th>
          <th>Phone</th>
          <th><?= $sortLink('country', 'Country') ?></th>
          <th><?= $sortLink('status', 'Status') ?></th>
          <th><?= $sortLink('created_at', 'Submitted') ?></th>
          <th><?= $sortLink('reviewed_at', 'Reviewed') ?></th>
          <th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><a class="ref" href="<?= base_url('admin/school-registrations/view/' . $r['id']) ?>"><?= esc($r['reference_code']) ?></a></td>
            <td>
              <div class="nm"><?= esc($r['school_name']) ?></div>
              <?php if (!empty($r['website'])): ?><div class="sub"><?= esc($r['website']) ?></div><?php endif; ?>
            </td>
            <td>
              <div><?= esc(trim(($r['admin_first_name'] ?? '') . ' ' . ($r['admin_last_name'] ?? ''))) ?: '—' ?></div>
              <div class="sub"><?= esc($r['email']) ?></div>
            </td>
            <td><?= esc($r['phone'] ?: '—') ?></td>
            <td><?= esc($r['country'] ?: '—') ?></td>
            <td>
              <span class="b b-<?= esc($r['status']) ?>"><?= esc($statuses[$r['status']] ?? $r['status']) ?></span>
              <?php if (!empty($r['deleted_at'])): ?><div class="sub">archived</div><?php endif; ?>
            </td>
            <td><?= !empty($r['created_at']) ? esc(date('M j, Y g:ia', strtotime($r['created_at']))) : '—' ?></td>
            <td><?= !empty($r['reviewed_at']) ? esc(date('M j, Y', strtotime($r['reviewed_at']))) : '—' ?></td>
            <td style="text-align:right;">
              <a class="btn btn-g" style="padding:6px 12px;font-size:14px;" href="<?= base_url('admin/school-registrations/view/' . $r['id']) ?>">Review</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>

      <?php if ($pages > 1): ?>
        <div class="pager">
          <span>Page <?= (int) $page ?> of <?= (int) $pages ?> · <?= (int) $total ?> requests</span>
          <span style="flex:1;"></span>
          <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
            <a class="pg-b <?= $i === $page ? 'on' : '' ?>" href="<?= $q(['page' => $i]) ?>"><?= $i ?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
