<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
:root {
  --cert-bg: var(--bg-primary, #f5f6f8);
  --cert-card: var(--bg-card, #fff);
  --cert-card-2: var(--bg-card-2, #f8fafc);
  --cert-text: var(--text-primary, #111111);
  --cert-text-sec: var(--text-secondary, #000);
  --cert-border: var(--border-color, #e5e7eb);
  --cert-accent: var(--accent, #0ea5e9);
}
.cert-wrap { font-family: inherit; background: var(--cert-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--cert-text); }
.cert-wrap * { box-sizing: border-box; }

/* Header */
.cert-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; }
.cert-header h1 { font-size: 28px; font-weight: 900; color: var(--cert-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 10px; }
.cert-header h1 i { color: var(--cert-accent); }
.cert-header p { font-size: 15.5px; color: var(--cert-text-sec); margin: 0; font-weight: 500; }

.cert-btn-primary { display: inline-flex; align-items: center; gap: 8px; background: var(--accent-grad); color: #fff; border: none; border-radius: 12px; padding: 11px 20px; font-size: 15.5px; font-weight: 800; cursor: pointer; text-decoration: none; box-shadow: 0 4px 14px rgba(17,17,17,0.25); transition: 0.2s; font-family: inherit; }
.cert-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(17,17,17,0.35); }

/* Alerts */
.cert-alert-ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.cert-alert-err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }

/* Filter Bar */
.cert-filter-bar { background: var(--cert-card); border-radius: 18px; border: 1px solid var(--cert-border); padding: 16px 20px; margin-bottom: 24px; display: flex; gap: 12px; flex-wrap: wrap; align-items: center; box-shadow: 0 4px 14px rgba(0,0,0,0.02); }
.cert-filter-bar select, .cert-filter-bar input { padding: 10px 14px; border: 1.5px solid var(--cert-border); border-radius: 12px; font-size: 15px; font-family: inherit; outline: none; background: var(--cert-card-2); color: var(--cert-text); transition: 0.2s; }
.cert-filter-bar input[type="text"] { flex: 1; min-width: 200px; }
.cert-filter-bar select:focus, .cert-filter-bar input:focus { border-color: var(--cert-accent); background: var(--cert-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,0.1); }
.cert-filter-bar .btn-f { padding: 10px 20px; border-radius: 12px; border: none; background: var(--accent-grad); color: #fff; font-size: 15px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; font-family: inherit; box-shadow: 0 4px 12px rgba(17,17,17,0.2); }
.cert-filter-bar .btn-f:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(17,17,17,0.3); }
.cert-filter-bar .btn-c { font-size: 15px; color: var(--cert-text-sec); text-decoration: none; padding: 10px 14px; border-radius: 12px; font-weight: 700; transition: 0.2s; }
.cert-filter-bar .btn-c:hover { background: var(--cert-card-2); color: var(--cert-text); }

/* Table Container */
.cert-card { background: var(--cert-card); border-radius: 20px; border: 1px solid var(--cert-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 24px; }
.cert-scroll { overflow-x: auto; }
.cert-tbl { width: 100%; border-collapse: collapse; min-width: 800px; }
.cert-tbl th { font-size: 13px; font-weight: 800; color: var(--cert-text-sec); text-transform: uppercase; letter-spacing: 0.6px; padding: 14px 20px; border-bottom: 1px solid var(--cert-border); text-align: left; background: var(--cert-card-2); white-space: nowrap; }
.cert-tbl td { padding: 14px 20px; border-bottom: 1px solid var(--cert-border); font-size: 15.5px; color: var(--cert-text); vertical-align: middle; }
.cert-tbl tr:last-child td { border-bottom: none; }
.cert-tbl tr:hover td { background: var(--bg-hover, #fcfbfe); }

/* Badges & Action Buttons */
.cert-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 12px; border-radius: 20px; font-size: 13px; font-weight: 800; text-transform: capitalize; }
.cert-badge-completion { background: #e0f2fe; color: #0369a1; }
.cert-badge-achievement { background: #fef3c7; color: #92400e; }
.cert-badge-participation { background: #e0f2fe; color:#0369a1; }
.cert-badge-excellence { background: #d1fae5; color: #065f46; }
.cert-badge-custom { background: #f1f5f9; color: #475569; }

.cert-badge-active { background: #d1fae5; color: #065f46; }
.cert-badge-revoked { background: #fee2e2; color: #991b1b; }

.btn-action { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 10px; font-size: 14px; font-weight: 800; cursor: pointer; text-decoration: none; border: 1.5px solid transparent; font-family: inherit; transition: 0.15s; }
.btn-action-ghost { background: var(--cert-card-2); color: var(--cert-text); border-color: var(--cert-border); }
.btn-action-ghost:hover { background: var(--cert-border); color: var(--cert-text); }
.btn-action-red { background: #fee2e2; color: #991b1b; }
.btn-action-red:hover { background: #fca5a5; }

/* Empty state */
.cert-empty { text-align: center; padding: 60px 20px; color: var(--cert-text-sec); }
.cert-empty i { font-size: 46px; margin-bottom: 12px; opacity: 0.5; display: block; }
.cert-empty p { font-size: 16px; font-weight: 600; color: var(--cert-text-sec); margin: 0; }

/* Pager */
.pager { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; padding: 16px 20px; border-top: 1px solid var(--cert-border); }
.pager-info { font-size: 15px; font-weight: 600; color: var(--cert-text-sec); }
.pager-btns { display: flex; gap: 6px; flex-wrap: wrap; }
.pager-btns a, .pager-btns span { display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 12px; border-radius: 10px; font-size: 15px; font-weight: 700; text-decoration: none; border: 1.5px solid var(--cert-border); color: var(--cert-text); background: var(--cert-card); transition: all 0.15s; }
.pager-btns a:hover { background: var(--cert-card-2); border-color: var(--cert-accent); color: var(--cert-accent); transform: translateY(-1px); }
.pager-btns span.cur { background: var(--cert-accent); color: #fff; border-color: var(--cert-accent); box-shadow: 0 4px 12px rgba(17,17,17,0.25); }
.pager-btns span.disabled { color: var(--cert-text-sec); opacity: 0.5; cursor: not-allowed; background: var(--cert-card-2); }

/* Modal Overlay */
.cert-overlay { display: none !important; position: fixed !important; inset: 0 !important; background: rgba(15, 23, 42, 0.6) !important; backdrop-filter: blur(4px); z-index: 10000 !important; align-items: center !important; justify-content: center !important; padding: 20px !important; }
.cert-overlay.open { display: flex !important; }

.cert-modal { background: var(--cert-card); border-radius: 24px; padding: 28px 32px; width: 100%; max-width: 560px; max-height: 90vh; overflow-y: auto; box-shadow: 0 24px 80px rgba(0,0,0,0.3); position: relative; font-family: inherit; border: 1px solid var(--cert-border); }
.cert-modal h3 { font-size: 20px; font-weight: 900; color: var(--cert-text); margin: 0 0 20px; display: flex; align-items: center; gap: 10px; }
.cert-modal h3 i { color: var(--cert-accent); }
.cert-modal label { font-size: 13px; font-weight: 800; color: var(--cert-text-sec); text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 6px; }
.cert-modal input, .cert-modal select, .cert-modal textarea { width: 100%; padding: 11px 14px; border: 1.5px solid var(--cert-border); border-radius: 12px; font-size: 15.5px; font-family: inherit; outline: none; background: var(--cert-card-2); color: var(--cert-text); transition: 0.2s; box-sizing: border-box; }
.cert-modal input:focus, .cert-modal select:focus, .cert-modal textarea:focus { border-color: var(--cert-accent); background: var(--cert-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,0.1); }
.cert-mb { margin-bottom: 16px; }
.cert-r2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.cert-modal-x { position: absolute; top: 20px; right: 20px; background: var(--cert-card-2); border: 1px solid var(--cert-border); width: 32px; height: 32px; border-radius: 10px; font-size: 20px; color: var(--cert-text-sec); cursor: pointer; display: grid; place-items: center; transition: 0.15s; }
.cert-modal-x:hover { background: var(--cert-border); color: var(--cert-text); }

/* Custom Searchable Select */
.cert-select-trigger { width: 100%; padding: 11px 14px; border: 1.5px solid var(--cert-border); border-radius: 12px; font-size: 15.5px; background: var(--cert-card-2); color: var(--cert-text); display: flex; align-items: center; justify-content: space-between; cursor: pointer; transition: 0.2s; box-sizing: border-box; }
.cert-select-trigger:hover, .cert-select-trigger.active { border-color: var(--cert-accent); background: var(--cert-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,0.1); }
.cert-select-dropdown { display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 6px; background: var(--cert-card); border: 1px solid var(--cert-border); border-radius: 16px; box-shadow: 0 12px 36px rgba(0,0,0,0.15); z-index: 10050; overflow: hidden; }
.cert-select-dropdown.open { display: block; }
.cert-select-option { padding: 10px 14px; border-radius: 10px; cursor: pointer; transition: background 0.15s; font-size: 15px; }
.cert-select-option:hover { background: var(--cert-card-2); }
.cert-select-option.selected { background: rgba(14, 165, 233,0.1); }

@media(max-width:640px){ .cert-wrap{padding: 16px 14px 60px;} .cert-filter-bar{flex-direction:column; align-items:stretch;} .cert-r2{grid-template-columns: 1fr;} .cert-modal{padding: 20px;} }
</style>

<div class="cert-wrap">
  <div class="cert-header">
    <div>
      <h1><i class="ri-award-line"></i> Certificates<?= help_button('admin.certificates') ?></h1>
      <p>Issue, print, and track student completion &amp; achievement certificates.</p>
    </div>
    <button type="button" class="cert-btn-primary" onclick="openCertModal()">
      <i class="ri-add-line"></i> Issue Certificate
    </button>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div class="cert-alert-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if(session()->getFlashdata('error')): ?>
    <div class="cert-alert-err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <div class="cert-card">
    <!-- Filter bar -->
    <form method="get" class="cert-filter-bar">
      <input type="text" name="q" placeholder="Search student or title…" value="<?= esc($filters['search']) ?>">
      <select name="type">
        <option value="">All Types</option>
        <?php foreach(['completion'=>'Completion','achievement'=>'Achievement','participation'=>'Participation','excellence'=>'Excellence','custom'=>'Custom'] as $k=>$v): ?>
          <option value="<?= $k ?>"<?= $filters['type']===$k?' selected':'' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
      <select name="status">
        <option value="">All Status</option>
        <option value="active"<?= $filters['status']==='active'?' selected':'' ?>>Active</option>
        <option value="revoked"<?= $filters['status']==='revoked'?' selected':'' ?>>Revoked</option>
      </select>
      <select name="class">
        <option value="">All Classes</option>
        <?php foreach($classes as $cl): ?>
          <option value="<?= $cl['id'] ?>"<?= (string)$filters['class']===(string)$cl['id']?' selected':'' ?>><?= esc($cl['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn-f"><i class="ri-filter-3-line"></i> Filter</button>
      <?php if(array_filter($filters)): ?><a href="<?= base_url('admin/certificates') ?>" class="btn-c">Clear</a><?php endif; ?>
    </form>

    <?php if(empty($certs)): ?>
      <div class="cert-empty">
        <i class="ri-award-line"></i>
        <p>No certificates found.</p>
      </div>
    <?php else: ?>
    <div class="cert-scroll">
      <table class="cert-tbl">
        <thead>
          <tr>
            <th>Student</th>
            <th>Title</th>
            <th>Type</th>
            <th>Class</th>
            <th>Issued Date</th>
            <th>Issued By</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($certs as $c): ?>
          <tr>
            <td>
              <a href="<?= base_url('admin/students/view/'.$c['student_id']) ?>" style="font-weight:800;color:var(--cert-text);text-decoration:none;">
                <?= esc($c['first_name'].' '.$c['last_name']) ?>
              </a>
              <?php if(!empty($c['student_code'])): ?><div style="font-size:13.5px;color:var(--cert-text-sec);"><?= esc($c['student_code']) ?></div><?php endif; ?>
            </td>
            <td>
              <div style="font-weight:800;"><?= esc($c['title']) ?></div>
              <?php if(!empty($c['subtitle'])): ?><div style="font-size:14px;color:var(--cert-text-sec);"><?= esc($c['subtitle']) ?></div><?php endif; ?>
            </td>
            <td><span class="cert-badge cert-badge-<?= esc($c['certificate_type']) ?>"><?= esc(ucfirst($c['certificate_type'])) ?></span></td>
            <td><?= esc($c['class_name'] ?: '—') ?></td>
            <td style="white-space:nowrap;font-weight:600;"><?= date('m/d/Y', strtotime($c['issued_date'])) ?></td>
            <td style="font-size:14.5px;color:var(--cert-text-sec);"><?= esc($c['issued_by_name'] ?: '—') ?></td>
            <td><span class="cert-badge cert-badge-<?= esc($c['status']) ?>"><?= esc(ucfirst($c['status'])) ?></span></td>
            <td style="text-align:right;white-space:nowrap;">
              <a href="<?= base_url('admin/certificates/print/'.$c['id']) ?>" target="_blank" class="btn-action btn-action-ghost"><i class="ri-printer-line"></i> Print</a>
              <?php if($c['status']==='active'): ?>
              <form method="POST" action="<?= base_url('admin/certificates/revoke/'.$c['id']) ?>" style="display:inline;" onsubmit="return confirm('Revoke this certificate?')"><?= csrf_field() ?>
                <button type="submit" class="btn-action btn-action-red"><i class="ri-close-circle-line"></i> Revoke</button>
              </form>
              <?php endif; ?>
              <form method="POST" action="<?= base_url('admin/certificates/delete/'.$c['id']) ?>" style="display:inline;" onsubmit="return confirm('Delete this certificate permanently?')"><?= csrf_field() ?>
                <button type="submit" class="btn-action btn-action-red"><i class="ri-delete-bin-line"></i></button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php
      $lastPage = max(1, (int)ceil($total / $perPage));
      $from     = $total ? ($page - 1) * $perPage + 1 : 0;
      $to       = min($page * $perPage, $total);
      function certPageUrl(array $filters, int $p): string {
          $q = array_filter(['q'=>$filters['search'],'type'=>$filters['type'],'status'=>$filters['status'],'class'=>$filters['class'],'page'=>$p>1?$p:null]);
          return base_url('admin/certificates') . ($q ? '?' . http_build_query($q) : '');
      }
    ?>
    <?php if($lastPage > 1): ?>
    <div class="pager">
      <div class="pager-info">Showing <?= $from ?>–<?= $to ?> of <?= $total ?> certificates</div>
      <div class="pager-btns">
        <?= view('partials/pager_btns', ['page' => (int) $page, 'pages' => (int) $lastPage, 'url' => fn (int $p) => certPageUrl($filters, $p)]) ?>
      </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Issue Certificate Modal -->
<div class="cert-overlay" id="issue-overlay" onclick="if(event.target===this) closeCertModal()">
  <div class="cert-modal">
    <button type="button" class="cert-modal-x" onclick="closeCertModal()">&times;</button>
    <h3><i class="ri-award-line"></i> Issue Certificate</h3>
    <form method="POST" action="<?= base_url('admin/certificates/store') ?>">
      <?= csrf_field() ?>
      <div class="cert-mb" style="position:relative;">
        <label>Student *</label>
        <input type="hidden" name="student_id" id="cert-student-id" required>
        
        <div class="cert-select-trigger" id="cert-student-trigger" onclick="toggleStudentDropdown(event)">
          <span id="cert-student-display" style="color:var(--cert-text-sec);">— Select Student —</span>
          <i class="ri-arrow-down-s-line" style="font-size:20px;color:var(--cert-text-sec);"></i>
        </div>
        
        <div class="cert-select-dropdown" id="cert-student-dropdown">
          <div style="padding:10px;border-bottom:1px solid var(--cert-border);">
            <div style="position:relative;">
              <input type="text" id="cert-student-search" placeholder="Type to search student name or code..." oninput="filterStudentDropdown(this.value)" autocomplete="off" style="padding-left:34px;font-size:15px;margin:0;">
              <i class="ri-search-line" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--cert-text-sec);font-size:16px;pointer-events:none;"></i>
            </div>
          </div>
          <div id="cert-student-options-list" style="max-height:180px;overflow-y:auto;padding:6px;">
            <div class="cert-select-option" data-value="" onclick="selectStudent('', '— Select Student —', '')">— Select Student —</div>
            <?php foreach($students as $s): ?>
              <?php 
                $sName = esc($s['first_name'].' '.$s['last_name']);
                $sCode = !empty($s['student_code']) ? ' ('.esc($s['student_code']).')' : '';
                $searchKey = esc(strtolower($sName . ' ' . $sCode));
              ?>
              <div class="cert-select-option" data-value="<?= $s['id'] ?>" data-search="<?= $searchKey ?>" onclick="selectStudent('<?= $s['id'] ?>', '<?= $sName ?>', '<?= $sCode ?>')">
                <div style="font-weight:700;color:var(--cert-text);"><?= $sName ?> <span style="font-weight:500;font-size:13.5px;color:var(--cert-text-sec);"><?= $sCode ?></span></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="cert-r2">
        <div class="cert-mb">
          <label>Certificate Type *</label>
          <select name="certificate_type" required>
            <option value="completion">Completion</option>
            <option value="achievement">Achievement</option>
            <option value="participation">Participation</option>
            <option value="excellence">Excellence</option>
            <option value="custom">Custom</option>
          </select>
        </div>
        <div class="cert-mb">
          <label>Class (optional)</label>
          <select name="class_id">
            <option value="">— None —</option>
            <?php foreach($classes as $cl): ?>
              <option value="<?= $cl['id'] ?>"><?= esc($cl['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="cert-mb">
        <label>Certificate Title *</label>
        <input type="text" name="title" placeholder="e.g. Certificate of Completion — Beginner Piano" required maxlength="200">
      </div>
      <div class="cert-mb">
        <label>Subtitle / Description</label>
        <input type="text" name="subtitle" placeholder="e.g. For outstanding dedication to music" maxlength="200">
      </div>
      <div class="cert-r2">
        <div class="cert-mb">
          <label>Issue Date *</label>
          <input type="date" name="issued_date" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="cert-mb">
          <label>Expiry Date (optional)</label>
          <input type="date" name="expiry_date">
        </div>
      </div>
      <div class="cert-mb">
        <label>Notes</label>
        <textarea name="notes" rows="2" placeholder="Internal notes (not printed on certificate)"></textarea>
      </div>
      <button type="submit" class="cert-btn-primary" style="width:100%;justify-content:center;padding:12px 20px;">
        <i class="ri-award-line"></i> Issue Certificate
      </button>
    </form>
  </div>
</div>

<script>
function toggleStudentDropdown(e) {
  if (e) e.stopPropagation();
  var dropdown = document.getElementById('cert-student-dropdown');
  var trigger = document.getElementById('cert-student-trigger');
  if (!dropdown) return;
  
  var isOpen = dropdown.classList.contains('open');
  if (isOpen) {
    dropdown.classList.remove('open');
    trigger.classList.remove('active');
  } else {
    dropdown.classList.add('open');
    trigger.classList.add('active');
    var sInput = document.getElementById('cert-student-search');
    if (sInput) {
      sInput.value = '';
      filterStudentDropdown('');
      setTimeout(function() { sInput.focus(); }, 100);
    }
  }
}

function selectStudent(id, name, code) {
  var idInput = document.getElementById('cert-student-id');
  var display = document.getElementById('cert-student-display');
  var dropdown = document.getElementById('cert-student-dropdown');
  var trigger = document.getElementById('cert-student-trigger');
  
  if (idInput) idInput.value = id;
  if (display) {
    if (id) {
      display.innerHTML = '<span style="font-weight:800;color:var(--cert-text);">' + name + '</span>' + (code ? ' <span style="font-size:14px;color:var(--cert-text-sec);">' + code + '</span>' : '');
    } else {
      display.innerHTML = '— Select Student —';
    }
  }
  
  if (dropdown) dropdown.classList.remove('open');
  if (trigger) trigger.classList.remove('active');
  
  var options = document.querySelectorAll('#cert-student-options-list .cert-select-option');
  options.forEach(function(opt) {
    if (opt.getAttribute('data-value') === id) {
      opt.classList.add('selected');
    } else {
      opt.classList.remove('selected');
    }
  });
}

function filterStudentDropdown(query) {
  var q = (query || '').toLowerCase().trim();
  var options = document.querySelectorAll('#cert-student-options-list .cert-select-option');
  
  options.forEach(function(opt) {
    var searchStr = opt.getAttribute('data-search') || opt.innerText.toLowerCase();
    var val = opt.getAttribute('data-value');
    
    if (val === '' || q === '' || searchStr.indexOf(q) !== -1) {
      opt.style.display = 'block';
    } else {
      opt.style.display = 'none';
    }
  });
}

document.addEventListener('click', function(e) {
  var container = document.getElementById('cert-student-trigger');
  var dropdown = document.getElementById('cert-student-dropdown');
  if (container && dropdown && !container.contains(e.target) && !dropdown.contains(e.target)) {
    dropdown.classList.remove('open');
    container.classList.remove('active');
  }
});

function openCertModal() {
  var overlay = document.getElementById('issue-overlay');
  if (overlay) {
    overlay.classList.add('open');
    selectStudent('', '— Select Student —', '');
  }
}

function closeCertModal() {
  var overlay = document.getElementById('issue-overlay');
  if (overlay) {
    overlay.classList.remove('open');
    var dropdown = document.getElementById('cert-student-dropdown');
    var trigger = document.getElementById('cert-student-trigger');
    if (dropdown) dropdown.classList.remove('open');
    if (trigger) trigger.classList.remove('active');
  }
}
</script>

<?= $this->endSection() ?>
