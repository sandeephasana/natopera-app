<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Semester Setup / Details page (V2.0.010). Central place to resume the clone
 * review workflow. UI only — reads setup_status + setup_reviewed; changes nothing
 * operational. Never blocks navigation.
 */
$pct = $progress['total'] > 0 ? round($progress['reviewed'] / $progress['total'] * 100) : 0;
$reviewUrl = base_url('admin/classes?semester_id=' . $semester['id'] . '&review=1');
$dow = ['mon'=>'Mon','tue'=>'Tue','wed'=>'Wed','thu'=>'Thu','fri'=>'Fri','sat'=>'Sat','sun'=>'Sun'];
?>
<style>
.setup-wrap{max-width:920px;margin:0 auto;}
.setup-top{display:flex;align-items:center;gap:10px;margin-bottom:16px;flex-wrap:wrap;}
.setup-top h1{font-size:23px;font-weight:900;margin:0;color:var(--text-primary);}
.crumb{font-size:14.5px;color:var(--text-secondary);text-decoration:none;display:inline-flex;align-items:center;gap:5px;}
.crumb:hover{color:var(--accent-text);}
.setup-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:18px;box-shadow:var(--shadow-card);padding:22px 24px;margin-bottom:18px;}
.setup-hd{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;}
.setup-hd .lbl{font-size:14px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:var(--text-secondary);}
.setup-hd h2{font-size:19px;font-weight:900;margin:2px 0 0;color:var(--text-primary);}
.status-pill{display:inline-flex;align-items:center;gap:6px;padding:6px 13px;border-radius:99px;font-size:14.5px;font-weight:800;}
.status-pending{background:#fef3c7;color:#92400e;}
.status-complete{background:#d1fae5;color:#065f46;}
.pbar{height:10px;border-radius:99px;background:var(--bg-card-2);overflow:hidden;margin:16px 0 8px;}
.pbar span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#0ea5e9,#38bdf8);transition:width .3s;}
.pmeta{display:flex;justify-content:space-between;font-size:15px;color:var(--text-secondary);font-weight:600;}
.pmeta strong{color:var(--text-primary);}
.cta{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(90deg,#0ea5e9,#38bdf8);color:#fff;text-decoration:none;padding:11px 20px;border-radius:12px;font-weight:800;font-size:15.5px;margin-top:18px;border:none;cursor:pointer;}
.cta:hover{filter:brightness(1.05);}
.cta-ghost{background:var(--bg-card-2);color:var(--text-body);border:1px solid var(--border-3);}
.cta-ghost:hover{filter:none;background:var(--bg-card);}
.rs-overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:100;align-items:center;justify-content:center;padding:20px;}
.rs-overlay.open{display:flex;}
.rs-modal{background:var(--bg-card);border-radius:20px;padding:24px 26px;width:100%;max-width:480px;max-height:90vh;overflow:auto;box-shadow:var(--shadow-modal);color:var(--text-primary);}
.rs-modal h3{font-size:19px;font-weight:900;margin:0 0 14px;display:flex;align-items:center;gap:8px;}
.rs-modal h3 i{color:#d97706;}
.rs-modal ul{margin:8px 0 12px;padding-left:20px;font-size:15px;color:var(--text-body);line-height:1.7;}
.rs-btns{display:flex;gap:10px;justify-content:flex-end;margin-top:20px;}
.rs-btns .btn-cancel{background:var(--bg-card-2);color:var(--text-body);border:1px solid var(--border-3);padding:10px 18px;border-radius:11px;font-weight:800;font-size:15px;cursor:pointer;}
.rs-btns .btn-restart{background:#d97706;color:#fff;border:none;padding:10px 18px;border-radius:11px;font-weight:800;font-size:15px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;}
.rs-btns form{margin:0;}
.done-note{margin-top:16px;font-size:15.5px;color:#065f46;font-weight:700;display:flex;align-items:center;gap:8px;}
.sum-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-top:4px;}
.sum-cell{background:var(--bg-card-2);border:1px solid var(--border-2);border-radius:12px;padding:11px 14px;}
.sum-k{font-size:13px;font-weight:800;letter-spacing:.03em;text-transform:uppercase;color:var(--text-secondary);}
.sum-v{font-size:17px;font-weight:800;color:var(--text-primary);margin-top:3px;word-break:break-word;}
.rev-list{list-style:none;padding:0;margin:0;}
.rev-item{display:flex;align-items:center;gap:12px;padding:13px 4px;border-bottom:1px solid var(--border-2);}
.rev-item:last-child{border-bottom:none;}
.rev-nm{font-weight:700;font-size:16px;color:var(--text-primary);}
.rev-meta{font-size:14px;color:var(--text-secondary);margin-top:2px;display:flex;gap:10px;flex-wrap:wrap;}
.rev-tm{display:inline-flex;align-items:center;gap:4px;padding:1px 8px;border-radius:999px;background:rgba(61,177,255,.10);color:var(--text-primary);font-weight:600;}
.rev-tm-lead{background:rgba(61,177,255,.20);}
.rev-tm-none{background:#fef3c7;color:#92400e;}
.rev-edit{margin-left:auto;display:inline-flex;align-items:center;gap:6px;background:var(--bg-card-2);color:var(--text-body);text-decoration:none;padding:7px 13px;border-radius:9px;font-size:14.5px;font-weight:800;border:1px solid var(--border-3);}
.rev-edit:hover{background:var(--accent);color:#fff;}
.rev-del{display:inline-flex;align-items:center;gap:6px;background:none;color:#dc2626;padding:7px 12px;border-radius:9px;font:inherit;font-size:14.5px;font-weight:800;border:1px solid rgba(220,38,38,.35);cursor:pointer;white-space:nowrap;}
.rev-del:hover{background:rgba(220,38,38,.08);border-color:#dc2626;}
.rev-edit{white-space:nowrap;}
.section-h{font-size:15px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.04em;margin:0 0 6px;}
</style>

<div class="setup-wrap">
  <div class="setup-top">
    <a data-back class="crumb" href="<?= base_url('admin/semesters') ?>"><i class="ri-arrow-left-line"></i> Semesters</a>
    <span style="color:var(--text-faint);">/</span>
    <h1><?= esc($semester['name']) ?></h1>
  </div>

  <?php foreach (['success','error'] as $k): if(session($k)): ?>
    <div style="padding:11px 15px;border-radius:11px;margin-bottom:14px;font-size:15px;font-weight:600;background:<?= $k==='success'?'var(--bg-success)':'var(--bg-danger)' ?>;color:<?= $k==='success'?'var(--text-success)':'var(--text-danger)' ?>;"><?= esc(session($k)) ?></div>
  <?php endif; endforeach; ?>

  <!-- Setup Progress card -->
  <div class="setup-card">
    <div class="setup-hd">
      <div>
        <div class="lbl">Semester Setup</div>
        <h2>Review cloned classes</h2>
      </div>
      <?php if ($progress['complete']): ?>
        <span class="status-pill status-complete"><i class="ri-checkbox-circle-fill"></i> Setup Complete</span>
      <?php else: ?>
        <span class="status-pill status-pending"><i class="ri-time-line"></i> Setup Pending</span>
      <?php endif; ?>
    </div>

    <div class="pbar"><span style="width:<?= $pct ?>%;"></span></div>
    <div class="pmeta">
      <span>Classes Reviewed <strong><?= $progress['reviewed'] ?> / <?= $progress['total'] ?></strong></span>
      <span><?= $progress['remaining'] ?> remaining</span>
    </div>

    <?php if ($progress['complete']): ?>
      <div class="done-note" style="font-size:17px;font-weight:800;"><i class="ri-checkbox-circle-fill"></i> Semester Setup Complete</div>
      <p style="font-size:15px;color:var(--text-secondary);margin:4px 0 14px;">Every cloned class has been reviewed. This semester is ready to use.</p>

      <div class="sum-grid">
        <div class="sum-cell"><div class="sum-k">Semester</div><div class="sum-v"><?= esc($semester['name']) ?></div></div>
        <div class="sum-cell"><div class="sum-k">Location</div><div class="sum-v"><?= esc($locationName ?: 'All locations') ?></div></div>
        <div class="sum-cell"><div class="sum-k">Classes</div><div class="sum-v"><?= (int) ($classCount ?? 0) ?></div></div>
        <div class="sum-cell"><div class="sum-k">Students</div><div class="sum-v"><?= (int) ($studentCount ?? 0) ?></div></div>
        <div class="sum-cell"><div class="sum-k">Teachers</div><div class="sum-v"><?= (int) ($teacherCount ?? 0) ?></div></div>
        <div class="sum-cell"><div class="sum-k">Last Updated</div><div class="sum-v"><?= !empty($lastUpdated) ? esc(date('M j, Y · g:i A', strtotime($lastUpdated))) : '—' ?></div></div>
      </div>

      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px;">
        <button type="button" class="cta" onclick="document.getElementById('m-notify').classList.add('open')">
          <i class="ri-mail-send-line"></i> Notify Parents
        </button>
        <button type="button" class="cta cta-ghost" onclick="document.getElementById('m-restart').classList.add('open')">
          <i class="ri-refresh-line"></i> Restart Setup
        </button>
        <a class="cta cta-ghost" href="<?= base_url('admin/classes?semester_id=' . $semester['id']) ?>">
          <i class="ri-book-open-line"></i> View Classes
        </a>
        <a class="cta cta-ghost" href="<?= base_url('admin/semesters') ?>">
          <i class="ri-arrow-left-line"></i> Back to Semesters
        </a>
      </div>
      <p style="font-size:14px;color:var(--text-secondary);margin:12px 0 0;line-height:1.5;">
        Parents are not notified automatically. Use <strong>Notify Parents</strong> to send every enrolled student's family the finalized class information when you're ready. <strong>Restart Setup</strong> reopens the review (review flags only — no schedules, students, or financial data).
      </p>
    <?php else: ?>
      <a class="cta" href="<?= $reviewUrl ?>"><i class="ri-play-list-add-line"></i> Continue Review</a>
      <p style="font-size:14px;color:var(--text-secondary);margin:14px 0 0;line-height:1.5;">
        Cloned classes kept the previous semester's <strong>weekly schedule, teaching team, studio and fees</strong>; their dates were moved into this semester. Review and update each one, then save. Invoices are created when every class is reviewed. Historical attendance, invoices and payments were <strong>not</strong> copied.
      </p>
    <?php endif; ?>
  </div>

  <?php if (!$progress['complete'] && !empty($remaining)): ?>
  <div class="setup-card">
    <p class="section-h">Classes still to review (<?= count($remaining) ?>)</p>
    <ul class="rev-list">
      <?php $roleLbl = ['lead' => 'Class Lead', 'teacher' => 'Teacher', 'assistant' => 'Asst. Teacher']; ?>
      <?php foreach ($remaining as $c):
        $days = array_filter(array_map('trim', explode(',', (string) $c['schedule_day'])));
        $dayLbl = implode(' · ', array_map(fn($d) => $dow[$d] ?? ucfirst($d), $days));
      ?>
        <li class="rev-item">
          <div>
            <div class="rev-nm"><?= esc($c['name']) ?></div>
            <div class="rev-meta">
              <?php if($dayLbl): ?><span><i class="ri-calendar-line"></i> <?= esc($dayLbl) ?></span><?php endif; ?>
              <?php if(!empty($c['start_time'])): ?><span><i class="ri-time-line"></i> <?= date('g:i A', strtotime($c['start_time'])) ?><?= !empty($c['end_time']) ? ' – '.date('g:i A', strtotime($c['end_time'])) : '' ?></span><?php endif; ?>
              <?php foreach (($teams[(int) $c['id']] ?? []) as $tm): ?><span class="rev-tm rev-tm-<?= esc($tm['role']) ?>"><i class="ri-user-star-line"></i> <?= esc($tm['name']) ?> · <?= esc($roleLbl[$tm['role']] ?? ucfirst($tm['role'])) ?></span><?php endforeach; ?>
              <?php if (empty($teams[(int) $c['id']])): ?><span class="rev-tm rev-tm-none"><i class="ri-user-unfollow-line"></i> No teacher</span><?php endif; ?>
              <?php if(!empty($c['start_date'])): ?><span><i class="ri-calendar-range-line"></i> <?= date('M j', strtotime($c['start_date'])) ?><?= !empty($c['end_date']) ? ' → '.date('M j, Y', strtotime($c['end_date'])) : '' ?></span><?php endif; ?>
            </div>
          </div>
          <a class="rev-edit" href="<?= base_url('admin/classes/edit/' . $c['id'] . '?review_sem=' . $semester['id']) ?>"><i class="ri-edit-line"></i> Review &amp; Update</a>
          <?php if (($semester['setup_status'] ?? null) === 'pending'): $stN = (int) ($classStudents[$c['id']] ?? 0); /* V5.9.618 */ ?>
          <form method="POST" action="<?= base_url('admin/semesters/setup/' . $semester['id'] . '/delete-class/' . $c['id']) ?>" style="margin:0;"
                data-msg="<?= esc('Delete "' . $c['name'] . '"?' . ($stN > 0 ? "\n\n" . $stN . ' student' . ($stN === 1 ? '' : 's') . ' will be removed from THIS class only. Their accounts, other classes, invoices and history are not touched.' : '') . "\n\nThis cannot be undone.", 'attr') ?>"
                onsubmit="return confirm(this.dataset.msg)"><?= csrf_field() ?>
            <button type="submit" class="rev-del" title="Delete this class from the new semester" aria-label="Delete <?= esc($c['name'], 'attr') ?>"><i class="ri-delete-bin-line"></i> Delete</button>
          </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
</div>

<!-- Notify Parents confirmation (V2.0.011) -->
<div class="rs-overlay" id="m-notify" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="rs-modal">
    <h3 style="color:var(--text-primary);"><i class="ri-mail-send-line" style="color:#0369a1;"></i> Notify Parents</h3>
    <p style="font-size:15px;line-height:1.6;margin:0 0 12px;">You are about to notify parents for this semester. Parents will receive the latest class information (class, semester, teacher, location, schedule, start date and fee).</p>
    <div style="display:flex;gap:24px;margin:0 0 6px;">
      <div><div style="font-size:24px;font-weight:900;color:var(--text-primary);"><?= (int) ($classCount ?? 0) ?></div><div style="font-size:14px;color:var(--text-secondary);">Classes</div></div>
      <div><div style="font-size:24px;font-weight:900;color:var(--text-primary);"><?= (int) ($studentCount ?? 0) ?></div><div style="font-size:14px;color:var(--text-secondary);">Students</div></div>
    </div>
    <div class="rs-btns">
      <button type="button" class="btn-cancel" onclick="document.getElementById('m-notify').classList.remove('open')">Cancel</button>
      <form method="post" action="<?= base_url('admin/semesters/notify-parents/' . $semester['id']) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn-restart" style="background:#0284c7;"><i class="ri-mail-send-line"></i> Send Notifications</button>
      </form>
    </div>
  </div>
</div>

<!-- Restart Setup confirmation (V2.0.010 · Option A) -->
<div class="rs-overlay" id="m-restart" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="rs-modal">
    <h3><i class="ri-refresh-line"></i> Restart Setup</h3>
    <p style="font-size:15px;line-height:1.6;margin:0 0 6px;">This will reset the Semester Setup review progress. All cloned classes in this semester will be marked as <strong>"Needs Review"</strong> again.</p>
    <p style="font-size:15px;margin:0 0 2px;color:var(--text-secondary);">This action <strong>DOES NOT</strong> modify:</p>
    <ul>
      <li>Class schedules</li><li>Students</li><li>Attendance</li><li>Invoices</li><li>Payments</li>
      <li>School Resources</li><li>Events</li><li>Student360</li><li>Reports</li><li>Calendar</li><li>Notifications</li>
    </ul>
    <p style="font-size:15px;margin:0;color:var(--text-secondary);">Only the review progress will be reset.</p>
    <div class="rs-btns">
      <button type="button" class="btn-cancel" onclick="document.getElementById('m-restart').classList.remove('open')">Cancel</button>
      <form method="post" action="<?= base_url('admin/semesters/restart-setup/' . $semester['id']) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn-restart"><i class="ri-refresh-line"></i> Restart Setup</button>
      </form>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
