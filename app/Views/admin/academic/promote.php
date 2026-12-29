<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.pg-title{font-size:22px;font-weight:900;color:#111111;margin:0;}
.pg-sub{font-size:14px;color:#000;margin:4px 0 0;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-top:18px;}
.card-hd{padding:15px 20px;border-bottom:1px solid #f1f2f4;font-size:16px;font-weight:800;color:#111111;display:flex;align-items:center;gap:8px;}
.card-body{padding:18px 20px;}
label{font-size:14px;font-weight:700;color:#374151;display:block;margin-bottom:6px;}
.inp{width:100%;padding:10px 12px;border:1.5px solid #e5e7eb;border-radius:11px;font-size:15.5px;font-family:inherit;outline:none;box-sizing:border-box;background:#fff;}
.inp:focus{border-color:#0ea5e9;}
.stu-row{display:flex;align-items:center;gap:11px;padding:11px 14px;border-bottom:1px solid #f5f6f8;}
.stu-row:last-child{border-bottom:none;}
.stu-row:hover{background:#f6f9fc;}
.avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#e0f2fe,#7dd3fc);display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:900;color:#0369a1;flex-shrink:0;}
.seg{display:flex;gap:10px;}
.seg label{flex:1;margin:0;cursor:pointer;}
.seg .opt{border:1.5px solid #e5e7eb;border-radius:12px;padding:11px;text-align:center;font-size:14.5px;font-weight:700;color:#374151;}
.seg input{display:none;}
.seg input:checked + .opt{border-color:#0ea5e9;background:#f7fafd;color:#0369a1;box-shadow:0 0 0 3px rgba(14, 165, 233,.08);}
.btn{padding:12px 22px;border:none;border-radius:12px;font-size:16px;font-weight:800;cursor:pointer;color:#fff;background:linear-gradient(135deg,#16a34a,#15803d);}
.empty{padding:36px 20px;text-align:center;color:#000;font-size:15px;}
</style>

<div class="pg">
  <div style="display:flex;align-items:center;gap:12px;">
    <a data-back href="<?= base_url('admin/academic') ?>" style="color:#0369a1;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Academic Year</a>
  </div>
  <h1 class="pg-title" style="margin-top:8px;">Promote Students<?= help_button('admin.academic.promote') ?></h1>
  <p class="pg-sub">Move or copy active students from one class into another.</p>

  <?php if (session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-top:14px;font-size:15px;color:#065f46;font-weight:600;"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-top:14px;font-size:15px;color:#b91c1c;font-weight:600;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- Step 1: choose source class -->
  <div class="ds-card">
    <div class="ds-card-hd"><i class="ri-login-box-line" style="color:#0369a1;"></i> 1 · Source Class</div>
    <div class="card-body">
      <form method="GET" action="<?= base_url('admin/academic/promote') ?>" id="srcForm">
        <select name="from" class="inp" onchange="document.getElementById('srcForm').submit()">
          <option value="">— Select the class to promote students FROM —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $fromId === (int)$c['id'] ? 'selected' : '' ?>>
              <?= esc($c['name']) ?><?= !empty($c['semester_name']) ? ' · ' . esc($c['semester_name']) : '' ?> (<?= (int)$c['enrolled_count'] ?> active)
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
  </div>

  <?php if ($fromClass): ?>
  <form method="POST" action="<?= base_url('admin/academic/promote') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="from_class_id" value="<?= (int)$fromId ?>">

    <!-- Step 2: students -->
    <div class="ds-card">
      <div class="ds-card-hd" style="justify-content:space-between;">
        <span><i class="ri-team-line" style="color:#0369a1;"></i> 2 · Students in <?= esc($fromClass['name']) ?></span>
        <?php if (!empty($students)): ?>
          <label style="margin:0;font-size:14px;display:flex;align-items:center;gap:6px;cursor:pointer;color:#0369a1;">
            <input type="checkbox" id="checkAll" checked onclick="document.querySelectorAll('.stu-cb').forEach(c=>c.checked=this.checked)"> Select all
          </label>
        <?php endif; ?>
      </div>
      <?php if (empty($students)): ?>
        <div class="ds-empty">No active students in this class.</div>
      <?php else: ?>
        <?php foreach ($students as $s): ?>
        <div class="stu-row">
          <input type="checkbox" class="stu-cb" name="student_ids[]" value="<?= (int)$s['student_id'] ?>" checked>
          <div class="avatar"><?= strtoupper(substr($s['student_name'] ?? 'S', 0, 1)) ?></div>
          <div style="flex:1;">
            <div style="font-size:15.5px;font-weight:700;color:#111111;"><?= esc($s['student_name']) ?></div>
            <div style="font-size:13.5px;color:#000;"><?= esc($s['uid'] ?? '') ?><?= !empty($s['email']) ? ' · ' . esc($s['email']) : '' ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <?php if (!empty($students)): ?>
    <!-- Step 3: target + options -->
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-logout-box-r-line" style="color:#0369a1;"></i> 3 · Promote To</div>
      <div class="card-body">
        <div>
          <label>Target class</label>
          <select name="to_class_id" class="inp" required>
            <option value="">— Select target class —</option>
            <?php foreach ($classes as $c): if ((int)$c['id'] === $fromId) continue; ?>
              <option value="<?= $c['id'] ?>"><?= esc($c['name']) ?><?= !empty($c['semester_name']) ? ' · ' . esc($c['semester_name']) : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label>Action</label>
          <div class="seg">
            <label>
              <input type="radio" name="mode" value="copy" checked onchange="toggleComplete(true)">
              <div class="opt">Copy enrollment<br><span style="font-weight:500;color:#000;">keep / complete the old one</span></div>
            </label>
            <label>
              <input type="radio" name="mode" value="move" onchange="toggleComplete(false)">
              <div class="opt">Move enrollment<br><span style="font-weight:500;color:#000;">re-point existing record</span></div>
            </label>
          </div>
        </div>

        <div id="completeWrap" style="margin-bottom:18px;">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:600;color:#374151;">
            <input type="checkbox" name="complete_old" value="1" checked>
            Mark the source enrollment as <b>&nbsp;completed</b>
          </label>
        </div>

        <button type="submit" class="btn"><i class="ri-arrow-up-circle-line"></i> Promote Selected Students</button>
      </div>
    </div>
    <?php endif; ?>
  </form>
  <?php endif; ?>
</div>

<script>
function toggleComplete(show){ document.getElementById('completeWrap').style.display = show ? 'block' : 'none'; }
</script>

<?= $this->endSection() ?>
