<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.pg{background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px;}
@media(max-width:700px){.kpi-row{grid-template-columns:repeat(2,1fr);}}
.kpi{background:var(--card-surface);border-radius:16px;border:1px solid var(--border-default);box-shadow:var(--shadow-card);padding:14px 16px;text-align:center;}
.kpi-val{font-size:24px;font-weight:900;color:var(--text-primary);}
.kpi-lbl{font-size:12px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.7px;margin-top:3px;}

.roster-card{background:var(--card-surface);border-radius:20px;border:1px solid var(--border-default);box-shadow:var(--shadow-card);overflow:hidden;}
.roster-hd{padding:14px 20px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.roster-row{display:grid;grid-template-columns:44px 1fr auto auto;align-items:center;gap:14px;padding:12px 20px;border-bottom:1px solid var(--border-subtle);transition:background .12s;}
.roster-row:last-child{border-bottom:none;}
.roster-row:hover{background:var(--hover-surface);}
.av{width:36px;height:36px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg,var(--accent-light),var(--ic-purple));display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:800;color:var(--accent);}
.av img{width:100%;height:100%;object-fit:cover;}
.sname{font-size:15px;font-weight:700;color:var(--text-primary);}
.suid{font-size:13px;color:var(--text-secondary);}

.status-btns{display:flex;gap:5px;flex-wrap:wrap;}
.sbt{padding:5px 11px;border-radius:8px;font-size:13px;font-weight:800;border:2px solid transparent;cursor:pointer;transition:all .15s;background:var(--hover-surface);color:var(--text-secondary);}
.sbt.active-present{background:var(--bg-success);color:var(--text-success);border-color:#6ee7b7;}
.sbt.active-absent {background:var(--bg-danger); color:var(--text-danger); border-color:#fca5a5;}
.sbt.active-late   {background:var(--bg-warning);color:var(--text-warning);border-color:#fde68a;}
.sbt.active-excused{background:var(--ic-blue);   color:var(--color-info);  border-color:#bae6fd;}

.note-input{background:var(--bg-field);border:1.5px solid var(--border-field);border-radius:8px;padding:5px 10px;font-size:14px;font-family:inherit;outline:none;width:130px;color:var(--text-primary);}
.note-input:focus{border-color:var(--border-focus);}

/* Date history sidebar */
.date-chip{display:block;padding:8px 14px;border-radius:10px;font-size:14px;font-weight:700;color:var(--text-body);text-decoration:none;margin-bottom:4px;transition:background .12s;}
.date-chip:hover{background:var(--accent-light);color:var(--accent);}
.date-chip.active{background:var(--accent);color:#fff;}
</style>

<div class="pg">
  <!-- Header -->
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
    <div>
      <a href="<?= base_url('teacher/attendance') ?>" style="font-size:15px;color:var(--accent);font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:4px;margin-bottom:6px;">
        <i class="ri-arrow-left-line"></i> My Classes
      </a>
      <h2 style="font-size:24px;font-weight:900;color:var(--text-primary);margin:0 0 2px;"><?= esc($class['name']) ?></h2>
      <p style="font-size:15px;color:var(--text-secondary);margin:0;">Mark attendance · <?= date('D, M j, Y', strtotime($date)) ?></p>
    </div>
    <!-- Date picker -->
    <form method="GET">
      <div style="display:flex;align-items:center;gap:8px;">
        <label style="font-size:14px;font-weight:700;color:var(--text-body);">Date:</label>
        <input type="date" name="date" value="<?= esc($date) ?>" max="<?= date('Y-m-d') ?>"
               onchange="this.form.submit()"
               style="background:var(--bg-field);border:1.5px solid var(--border-field);border-radius:10px;padding:8px 12px;font-size:15px;font-family:inherit;color:var(--text-primary);outline:none;">
      </div>
    </form>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div style="background:var(--bg-success);border:1px solid var(--color-success);border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:var(--text-success);display:flex;align-items:center;gap:8px;">
      <i class="ri-checkbox-circle-line"></i><?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <!-- Stats for this month -->
  <div class="kpi-row">
    <div class="ds-kpi"><div class="kpi-val" style="color:var(--accent);"><?= $stats['days_marked'] ?></div><div class="kpi-lbl">Days Marked</div></div>
    <div class="ds-kpi"><div class="kpi-val" style="color:var(--color-success);"><?= $stats['present'] ?></div><div class="kpi-lbl">Present</div></div>
    <div class="ds-kpi"><div class="kpi-val" style="color:var(--color-danger);"><?= $stats['absent'] ?></div><div class="kpi-lbl">Absent</div></div>
    <div class="ds-kpi"><div class="kpi-val" style="color:var(--color-warning);"><?= $stats['late'] ?></div><div class="kpi-lbl">Late</div></div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 200px;gap:18px;" class="att-grid">

    <!-- Roster + form -->
    <div>
      <form method="POST" action="<?= base_url('teacher/attendance/save') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="class_id" value="<?= $class['id'] ?>">
        <input type="hidden" name="date"     value="<?= esc($date) ?>">

        <div class="roster-card">
          <div class="roster-hd">
            <i class="ri-group-line" style="color:var(--accent);"></i>
            <span style="font-size:16px;font-weight:800;color:var(--text-primary);"><?= count($roster) ?> Student<?= count($roster) !== 1 ? 's' : '' ?></span>
            <!-- Quick mark all -->
            <div style="margin-left:auto;display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" onclick="markAll('present')" style="padding:5px 11px;border-radius:8px;font-size:13px;font-weight:700;border:none;cursor:pointer;background:var(--bg-success);color:var(--text-success);">All Present</button>
              <button type="button" onclick="markAll('absent')"  style="padding:5px 11px;border-radius:8px;font-size:13px;font-weight:700;border:none;cursor:pointer;background:var(--bg-danger); color:var(--text-danger);">All Absent</button>
              <button type="button" onclick="markAll('late')"    style="padding:5px 11px;border-radius:8px;font-size:13px;font-weight:700;border:none;cursor:pointer;background:var(--bg-warning);color:var(--text-warning);">All Late</button>
              <button type="button" onclick="markAll('excused')" style="padding:5px 11px;border-radius:8px;font-size:13px;font-weight:700;border:none;cursor:pointer;background:var(--ic-blue);color:var(--color-info);">All Excused</button>
            </div>
          </div>

          <?php if (empty($roster)): ?>
            <div style="padding:40px;text-align:center;color:var(--text-secondary);font-size:15px;">No active students in this class.</div>
          <?php else: ?>
            <?php foreach ($roster as $s): ?>
            <div class="roster-row">
              <!-- Avatar -->
              <div class="av">
                <?php $av = $s['avatar'] ?? ''; ?>
                <?php if ($av && file_exists(FCPATH . $av)): ?>
                  <img src="<?= base_url($av) ?>" alt="">
                <?php else: ?>
                  <?= strtoupper(substr($s['student_name'], 0, 1)) ?>
                <?php endif; ?>
              </div>
              <!-- Name -->
              <div>
                <div class="sname"><?= esc($s['student_name']) ?></div>
                <?php if (!empty($s['uid'])): ?><div class="suid"><?= esc($s['uid']) ?></div><?php endif; ?>
                <input type="hidden" name="enrollment_id[<?= $s['student_id'] ?>]" value="<?= $s['enrollment_id'] ?>">
              </div>
              <!-- Status buttons -->
              <div class="status-btns" id="btns-<?= $s['student_id'] ?>">
                <?php $cur = $s['att_status'] ?? 'present';
                      foreach (['present','absent','late','excused'] as $st): ?>
                <button type="button"
                        class="sbt <?= $cur === $st ? 'active-' . $st : '' ?>"
                        onclick="setStatus(<?= $s['student_id'] ?>, '<?= $st ?>')"
                        data-status="<?= $st ?>">
                  <?= ucfirst($st) ?>
                </button>
                <?php endforeach; ?>
                <input type="hidden" name="status[<?= $s['student_id'] ?>]" id="status-<?= $s['student_id'] ?>" value="<?= esc($cur) ?>">
              </div>
              <!-- Note -->
              <input type="text" name="note[<?= $s['student_id'] ?>]"
                     class="note-input"
                     value="<?= esc($s['att_note'] ?? '') ?>"
                     placeholder="Note…">
            </div>
            <?php endforeach; ?>
            <!-- Save -->
            <div style="padding:14px 20px;border-top:1px solid var(--border-subtle);display:flex;justify-content:flex-end;">
              <button type="submit"
                      style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,var(--accent),var(--accent-2));color:#fff;border:none;border-radius:12px;padding:11px 26px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:var(--shadow-btn);">
                <i class="ri-save-line"></i> Save Attendance
              </button>
            </div>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- Past dates sidebar -->
    <div>
      <div style="background:var(--card-surface);border-radius:16px;border:1px solid var(--border-default);padding:14px;">
        <div style="font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.8px;margin-bottom:12px;">Past Records</div>
        <?php if (empty($dates)): ?>
          <p style="font-size:14px;color:var(--text-secondary);">No records yet</p>
        <?php else: ?>
          <?php foreach ($dates as $d): ?>
          <a href="?date=<?= $d['attended_date'] ?>"
             class="date-chip <?= $d['attended_date'] === $date ? 'active' : '' ?>">
            <?= date('M j, Y', strtotime($d['attended_date'])) ?>
            <span style="float:right;font-size:12px;opacity:.7;"><?= $d['count'] ?></span>
          </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>
<style>@media(max-width:860px){.att-grid{grid-template-columns:1fr!important;}}</style>

<script>
function setStatus(studentId, status) {
  document.getElementById('status-' + studentId).value = status;
  const btns = document.getElementById('btns-' + studentId).querySelectorAll('.sbt');
  btns.forEach(b => {
    b.className = 'sbt' + (b.dataset.status === status ? ' active-' + status : '');
  });
}
function markAll(status) {
  document.querySelectorAll('[id^="status-"]').forEach(input => {
    setStatus(input.id.replace('status-', ''), status);
  });
}
</script>
<?= $this->endSection() ?>
