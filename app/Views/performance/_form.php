<?php
/**
 * Reusable performance-review form.
 * Vars: $action (post url), $student (id+name), $classes (for class select).
 */
$criteria = \App\Models\PerformanceModel::CRITERIA;
?>
<form method="POST" action="<?= $action ?>" class="perf-form">
  <?= csrf_field() ?>
  <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
  <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
    <div style="flex:1;min-width:150px;">
      <label class="pf-lbl">Period</label>
      <input type="text" name="period_label" placeholder="<?= date('M Y') ?>" class="pf-in">
    </div>
    <div style="flex:1;min-width:150px;">
      <label class="pf-lbl">Class (optional)</label>
      <select name="class_id" class="pf-in"><option value="">—</option><?php foreach(($classes ?? []) as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div style="width:150px;">
      <label class="pf-lbl">Scale</label>
      <select name="scale" id="pfScale" class="pf-in" onchange="pfRebuild()"><option value="5">1–5</option><option value="10">1–10</option></select>
    </div>
  </div>

  <div class="pf-grid" id="pfGrid">
    <?php foreach($criteria as $k=>$label): ?>
      <div class="pf-crit">
        <span class="pf-cl"><?= esc($label) ?></span>
        <select name="score[<?= $k ?>]" class="pf-score" data-k="<?= $k ?>"></select>
      </div>
    <?php endforeach; ?>
  </div>

  <div style="margin-top:12px;">
    <label class="pf-lbl">Strengths</label>
    <textarea name="strengths" class="pf-in" rows="2" placeholder="What the student does well…"></textarea>
  </div>
  <div style="margin-top:10px;">
    <label class="pf-lbl">Areas for Improvement</label>
    <textarea name="improvements" class="pf-in" rows="2" placeholder="Where to focus next…"></textarea>
  </div>
  <div style="margin-top:10px;">
    <label class="pf-lbl">Teacher Comments</label>
    <textarea name="comments" class="pf-in" rows="2" placeholder="Overall remarks…"></textarea>
  </div>
  <div style="margin-top:14px;text-align:right;">
    <button type="submit" class="pf-btn"><i class="ri-medal-line"></i> Save Performance Review</button>
  </div>
</form>

<style>
.perf-form .pf-lbl{display:block;font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:5px;}
.perf-form .pf-in{width:100%;border:1px solid var(--border-field);border-radius:9px;padding:9px 11px;font-size:15px;font-family:inherit;box-sizing:border-box;background:var(--bg-field);color:var(--text-primary);}
.perf-form .pf-in:focus{outline:none;border-color:var(--border-focus);box-shadow:0 0 0 3px rgba(14, 165, 233,.08);}
.pf-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:9px;}
@media(max-width:640px){.pf-grid{grid-template-columns:1fr;}}
.pf-crit{display:flex;align-items:center;justify-content:space-between;gap:10px;background:var(--hover-surface);border:1px solid var(--border-subtle);border-radius:10px;padding:8px 11px;}
.pf-cl{font-size:14.5px;font-weight:700;color:var(--text-primary);}
.pf-score{border:1px solid var(--border-field);border-radius:8px;padding:5px 8px;font-size:15px;font-weight:700;width:84px;background:var(--bg-field);color:var(--text-primary);}
.pf-btn{display:inline-flex;align-items:center;gap:6px;background:linear-gradient(135deg,#111111,#2b2f36);color:#fff;border:none;border-radius:10px;padding:10px 18px;font-size:15px;font-weight:800;cursor:pointer;font-family:inherit;}
</style>
<script>
function pfRebuild(){
  var scale = parseInt(document.getElementById('pfScale').value) || 5;
  document.querySelectorAll('.pf-score').forEach(function(sel){
    var cur = sel.value;
    var html = '<option value="">N/A</option>';
    for(var i=1;i<=scale;i++) html += '<option value="'+i+'">'+i+'</option>';
    sel.innerHTML = html;
    if(cur && parseInt(cur) <= scale) sel.value = cur;
  });
}
pfRebuild();
</script>
