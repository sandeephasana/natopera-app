<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.ts{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:20px 24px 55px;color:var(--text-primary);}
.ts h2{font-size:23px;font-weight:900;margin:0 0 2px;}.ts .sub{font-size:14.5px;color:var(--text-secondary);margin-bottom:16px;}
.card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);overflow:hidden;}
.tbl{width:100%;border-collapse:collapse;min-width:680px;}
.tbl th{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.6px;padding:11px 16px;text-align:left;background:var(--table-th-bg);border-bottom:1px solid var(--border-subtle);}
.tbl td{padding:11px 16px;border-bottom:1px solid var(--border-subtle);font-size:15px;}
.tbl tr:hover td{background:var(--hover-surface);}
.av{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--ic-purple),var(--ic-blue));color:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;overflow:hidden;flex:0 0 auto;}
.pill{border-radius:7px;padding:2px 9px;font-size:13px;font-weight:800;}
.btn{display:inline-flex;align-items:center;gap:5px;border-radius:9px;padding:6px 11px;font-size:14px;font-weight:800;cursor:pointer;border:none;text-decoration:none;font-family:inherit;}
.btn-note{background:var(--accent-grad);color:#fff;}
.wrap{overflow-x:auto;}
/* modal */
.mk{position:fixed;inset:0;background:rgba(17, 17, 17,.5);z-index:1000;display:none;align-items:flex-start;justify-content:center;padding:40px 16px;overflow:auto;}
.mk.open{display:flex;}
.mk-box{background:var(--card-surface);border:1px solid var(--border-default);border-radius:18px;width:100%;max-width:480px;box-shadow:var(--shadow-modal);}
.mk-hd{padding:16px 20px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;}
.mk-hd h3{margin:0;font-size:17px;font-weight:900;}
.mk-bd{padding:18px 20px;}.fld{margin-bottom:13px;}
.fld label{display:block;font-size:13.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;}
.fld input,.fld select,.fld textarea{width:100%;background:var(--bg-field);border:1px solid var(--border-default);border-radius:10px;padding:10px 12px;font-size:15px;font-family:inherit;color:var(--text-primary);box-sizing:border-box;}
.fld textarea{min-height:84px;resize:vertical;}
.mk-ft{padding:14px 20px;border-top:1px solid var(--border-subtle);display:flex;justify-content:flex-end;gap:8px;}
</style>

<div class="ts">
  <a data-back href="<?= base_url('teacher/dashboard') ?>" style="color:var(--accent);font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Dashboard</a>
  <h2 style="margin-top:8px;">My Students &amp; Performance</h2>
  <div class="sub">Add feedback, performance reviews and practice notes for students in your classes.</div>

  <?php if(session()->getFlashdata('success')): ?><div style="background:var(--bg-success);color:var(--text-success);border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if(session()->getFlashdata('error')): ?><div style="background:var(--bg-danger);color:var(--text-danger);border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <div class="ds-card">
    <div class="wrap">
    <table class="tbl">
      <thead><tr><th>Student</th><th>Class</th><th>Attendance</th><th>Avg Rating</th><th>Notes</th><th style="text-align:right;">Action</th></tr></thead>
      <tbody>
        <?php if(empty($roster)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-secondary);padding:30px;">No students in your classes yet.</td></tr>
        <?php else: foreach($roster as $r): $pct=$r['att_pct']; $ns=$r['note_summary']; ?>
        <tr>
          <td><div style="display:flex;align-items:center;gap:10px;"><div class="av"><?php if(!empty($r['photo']) && is_file(FCPATH.$r['photo'])): ?><img src="<?= base_url($r['photo']) ?>" style="width:100%;height:100%;object-fit:cover;"><?php else: ?><?= esc(strtoupper(substr($r['student_name'],0,1))) ?><?php endif; ?></div><div><div style="font-weight:700;"><?= esc($r['student_name']) ?></div><div style="font-size:13px;color:var(--text-secondary);"><?= esc($r['uid'] ?: '') ?></div></div></div></td>
          <td style="color:var(--text-secondary);font-size:14px;"><?= esc($r['class_name']) ?></td>
          <td><?php if($pct===null): ?><span style="color:#b6bccb;">—</span><?php else: ?><span class="pill" style="background:<?= $pct>=75?'var(--bg-success);color:var(--text-success)':($pct>=50?'var(--bg-warning);color:var(--text-warning)':'var(--bg-danger);color:var(--text-danger)') ?>;"><?= $pct ?>%</span><?php endif; ?></td>
          <td><?php if($ns['avg_rating']!==null): ?><span style="color:var(--text-warning);font-weight:800;">★ <?= $ns['avg_rating'] ?></span><?php else: ?><span style="color:#b6bccb;">—</span><?php endif; ?></td>
          <td><a href="<?= base_url('teacher/students/'.$r['student_id']) ?>" style="color:var(--accent);font-weight:700;text-decoration:none;"><?= (int)$ns['notes'] ?> note<?= $ns['notes']==1?'':'s' ?></a></td>
          <td style="text-align:right;display:flex;gap:6px;justify-content:flex-end;align-items:center;">
            <a href="<?= base_url('teacher/messages?compose=1&to_id='.$r['student_id'].'&to_type=student&to_name='.urlencode($r['student_name'])) ?>"
               class="btn" style="background:var(--bg-subtle,#f3f4f6);color:var(--text-secondary,#000);" title="Message student">
               <i class="ri-message-3-line"></i>
            </a>
            <button class="btn btn-note" onclick="openNote(<?= $r['student_id'] ?>,'<?= esc($r['student_name'],'js') ?>',<?= (int)$r['class_id'] ?>)"><i class="ri-add-line"></i> Add Note</button>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<!-- Add Note modal -->
<div class="mk" id="noteModal">
  <div class="mk-box">
    <form method="POST" action="<?= base_url('teacher/notes/add') ?>">
      <?= csrf_field() ?>
      <div class="mk-hd"><h3><i class="ri-feedback-line" style="color:var(--accent);"></i> Note for <span id="noteName"></span></h3><button type="button" class="btn" style="background:var(--border-subtle);color:var(--text-secondary);" onclick="document.getElementById('noteModal').classList.remove('open')"><i class="ri-close-line"></i></button></div>
      <div class="mk-bd">
        <input type="hidden" name="student_id" id="noteSid">
        <input type="hidden" name="class_id" id="noteCid">
        <div class="fld"><label>Type</label>
          <select name="note_type"><?php foreach($types as $k=>$v): ?><option value="<?= $k ?>"><?= esc($v) ?></option><?php endforeach; ?></select>
        </div>
        <div class="fld"><label>Title (optional)</label><input type="text" name="title" placeholder="e.g. Adavu progress"></div>
        <div class="fld"><label>Note</label><textarea name="body" placeholder="Feedback, performance or practice notes…" required></textarea></div>
        <div class="fld"><label>Rating (optional, for reviews)</label>
          <select name="rating"><option value="">No rating</option><?php for($i=5;$i>=1;$i--): ?><option value="<?= $i ?>"><?= str_repeat('★',$i) ?> (<?= $i ?>)</option><?php endfor; ?></select>
        </div>
        <label style="display:flex;align-items:center;gap:8px;font-size:15px;font-weight:600;color:var(--text-body);cursor:pointer;"><input type="checkbox" name="shared" checked> Share with student &amp; parent (they'll be notified)</label>
      </div>
      <div class="mk-ft"><button type="button" class="btn" style="background:var(--border-subtle);color:var(--text-secondary);" onclick="document.getElementById('noteModal').classList.remove('open')">Cancel</button><button type="submit" class="btn btn-note">Save Note</button></div>
    </form>
  </div>
</div>

<script>
function openNote(sid,name,cid){
  document.getElementById('noteSid').value=sid;
  document.getElementById('noteCid').value=cid||'';
  document.getElementById('noteName').textContent=name;
  document.getElementById('noteModal').classList.add('open');
}
document.getElementById('noteModal').addEventListener('click',e=>{ if(e.target.id==='noteModal') e.target.classList.remove('open'); });
</script>
<?= $this->endSection() ?>
