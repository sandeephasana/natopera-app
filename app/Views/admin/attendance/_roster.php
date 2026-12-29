<?php
/** Modal body for Manage Attendance — rendered by SchoolAttendance::roster() via AJAX. */
$initial = fn ($n) => strtoupper(mb_substr(trim((string) $n), 0, 1)) ?: '?';
$marked  = false;
foreach ($roster as $r) { if (!empty($r['att_id'])) { $marked = true; break; } }
$opts = ['present' => 'P', 'absent' => 'A', 'late' => 'L', 'excused' => 'E'];
?>
<style>
.att-roster{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;}
.ar-meta{display:flex;align-items:center;gap:13px;padding:4px 2px 14px;}
.ar-ic{width:44px;height:44px;border-radius:13px;background:linear-gradient(135deg,var(--ic-purple),var(--ic-blue));color:var(--accent-text);display:flex;align-items:center;justify-content:center;font-size:23px;flex:0 0 auto;}
.ar-name{font-size:18px;font-weight:800;color:var(--text-primary);}
.ar-sub{font-size:14px;color:var(--text-secondary);font-weight:600;margin-top:2px;display:flex;align-items:center;gap:5px;flex-wrap:wrap;}
.ar-count{margin-left:auto;background:var(--ic-blue);color:#0369a1;border-radius:99px;padding:5px 11px;font-size:14px;font-weight:800;white-space:nowrap;}
.ar-summary{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;}
.sm{border-radius:9px;padding:5px 11px;font-size:14px;font-weight:700;}
.sm b{font-weight:900;margin-left:3px;}
.sm-present{background:var(--bg-success);color:var(--text-success);} .sm-absent{background:var(--bg-danger);color:var(--text-danger);}
.sm-late{background:var(--bg-warning);color:var(--text-warning);} .sm-excused{background:var(--ic-purple);color:var(--accent-text);}
.ar-list{max-height:50vh;overflow:auto;margin:0 -4px;padding:0 4px;}
.ar-row{display:flex;align-items:center;gap:12px;padding:9px 4px;border-bottom:1px solid var(--border-subtle);}
.ar-row:last-child{border-bottom:none;}
.ar-ava{width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,#111111,#2b2f36);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;flex:0 0 auto;}
.ar-stu{flex:1;min-width:0;} .ar-stu .n{font-size:15.5px;font-weight:700;color:var(--text-primary);line-height:1.2;} .ar-stu .u{font-size:13px;color:var(--text-faint);}
.seg{display:inline-flex;gap:3px;background:var(--border-subtle);border-radius:10px;padding:3px;flex:0 0 auto;}
.seg label{width:32px;height:30px;display:flex;align-items:center;justify-content:center;border-radius:7px;font-size:14px;font-weight:800;color:var(--text-faint);cursor:pointer;transition:.1s;}
.seg label input{position:absolute;opacity:0;pointer-events:none;}
.seg label:hover{background:var(--card-surface);color:var(--text-primary);}
.seg-present:has(input:checked){background:#059669;color:#fff;}
.seg-absent:has(input:checked){background:#ef4444;color:#fff;}
.seg-late:has(input:checked){background:#d97706;color:#fff;}
.seg-excused:has(input:checked){background:#3b82f6;color:#fff;}
.ar-by{display:flex;align-items:center;gap:7px;flex-wrap:wrap;font-size:14px;color:var(--text-secondary);font-weight:600;background:var(--bg-card-2);border:1px solid var(--border-subtle);border-radius:10px;padding:7px 11px;margin-bottom:12px;}
.ar-by b{color:var(--text-primary);font-weight:800;}
.ar-by i{color:var(--accent);font-size:16px;}
.ar-empty{padding:30px;text-align:center;color:var(--text-faint);font-size:15px;font-weight:600;}
</style>
<div class="att-roster" data-marked="<?= $marked ? 1 : 0 ?>">
  <div class="ar-meta">
    <div class="ar-ic"><i class="ri-book-open-line"></i></div>
    <div style="min-width:0;">
      <div class="ar-name"><?= esc($class['name']) ?></div>
      <div class="ar-sub">
        <?php /* V5.9.601 — whole teaching team (substitute for this date first) */
        $team    = $team ?? [];
        $teamTxt = $team
            ? implode(' · ', array_map(static fn ($t) => $t['role'] === 'lead' ? $t['name']
                : (str_ends_with($t['name'], ')') ? substr($t['name'], 0, -1) . ', ' . $t['role'] . ')' : $t['name'] . ' (' . $t['role'] . ')'), $team))
            : ($class['teacher_name'] ?: 'No teacher'); ?>
        <span><i class="ri-user-star-line"></i> <?= esc($teamTxt) ?></span>
        <span><i class="ri-calendar-event-line"></i> <?= date('l, d M Y', strtotime($date)) ?></span>
        <?php if (!empty($class['start_time'])): ?><span><i class="ri-time-line"></i> <?= date('g:i A', strtotime($class['start_time'])) ?></span><?php endif; ?>
      </div>
    </div>
    <span class="ar-count"><?= count($roster) ?> students</span>
  </div>

  <?php $markers = $markers ?? []; if ($markers): /* V5.8.500 — who recorded this session */ ?>
  <div class="ar-by">
    <i class="ri-edit-circle-line"></i> Marked by
    <?php foreach ($markers as $i => $m): ?>
      <span><?= $i ? '· ' : '' ?><b><?= esc($m['name']) ?></b><?php if ($m['last_at']): ?> <?= date('M j, g:i A', strtotime($m['last_at'])) ?><?php endif; ?><?= count($markers) > 1 ? ' (' . $m['records'] . ')' : '' ?></span>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="ar-summary">
    <span class="sm sm-present">Present<b id="ct-present">0</b></span>
    <span class="sm sm-absent">Absent<b id="ct-absent">0</b></span>
    <span class="sm sm-late">Late<b id="ct-late">0</b></span>
    <span class="sm sm-excused">Excused<b id="ct-excused">0</b></span>
  </div>

  <form id="att-form" data-class="<?= (int) $class['id'] ?>" data-date="<?= esc($date, 'attr') ?>">
    <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
    <input type="hidden" name="date" value="<?= esc($date, 'attr') ?>">
    <div class="ar-list">
      <?php if (empty($roster)): ?>
        <div class="ar-empty">No active students enrolled in this class.</div>
      <?php else: foreach ($roster as $r): $cur = $r['att_status'] ?: 'present'; ?>
        <div class="ar-row">
          <input type="hidden" name="enrollment_id[<?= (int) $r['student_id'] ?>]" value="<?= (int) $r['enrollment_id'] ?>">
          <div class="ar-ava"><?= esc($initial($r['student_name'])) ?></div>
          <div class="ar-stu"><div class="n"><?= esc($r['student_name'] ?: 'Student') ?></div><div class="u"><?= esc($r['uid'] ?? '') ?></div></div>
          <div class="seg">
            <?php foreach ($opts as $val => $ltr): ?>
              <label class="seg-<?= $val ?>" title="<?= ucfirst($val) ?>"><input type="radio" name="status[<?= (int) $r['student_id'] ?>]" value="<?= $val ?>" onchange="attSummary()" <?= $cur === $val ? 'checked' : '' ?>><?= $ltr ?></label>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </form>
</div>
