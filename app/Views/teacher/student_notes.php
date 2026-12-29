<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.sn{background:var(--bg-primary);min-height:100vh;padding:20px 24px 55px;color:var(--text-primary);}
.grid{display:grid;grid-template-columns:1fr 340px;gap:18px;}
@media(max-width:900px){.grid{grid-template-columns:1fr;}}
.card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);overflow:hidden;margin-bottom:16px;}
.card-hd{padding:13px 18px;border-bottom:1px solid var(--border-subtle);font-size:15px;font-weight:800;display:flex;align-items:center;gap:8px;color:var(--text-primary);}
.note{padding:13px 18px;border-bottom:1px solid var(--border-subtle);}
.note:last-child{border-bottom:none;}
.badge{font-size:12px;font-weight:800;border-radius:6px;padding:1px 8px;text-transform:capitalize;}
/* note type colours */
.nt-feedback{color:var(--color-info);background:var(--ic-blue);}
.nt-review  {color:var(--color-warning);background:var(--ic-amber);}
.nt-practice{color:var(--accent-text);background:var(--accent-light);}
.nt-progress {color:var(--color-success);background:var(--ic-green);}
.nt-default  {color:var(--text-secondary);background:var(--hover-surface);}
.fld{margin-bottom:13px;}
.fld label{display:block;font-size:13.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;}
.fld input,.fld select,.fld textarea{width:100%;background:var(--bg-field);border:1px solid var(--border-field);border-radius:10px;padding:10px 12px;font-size:15px;font-family:inherit;color:var(--text-primary);box-sizing:border-box;}
.fld input:focus,.fld select:focus,.fld textarea:focus{outline:none;border-color:var(--border-focus);box-shadow:0 0 0 3px rgba(14, 165, 233,.1);}
.fld textarea{min-height:84px;resize:vertical;}
.btn-save{display:inline-flex;align-items:center;gap:6px;background:var(--accent-grad);color:#fff;border:none;border-radius:10px;padding:10px 16px;font-size:15px;font-weight:800;cursor:pointer;font-family:inherit;width:100%;justify-content:center;}
.empty{padding:28px;text-align:center;color:var(--text-secondary);font-size:15px;}
.int-badge{background:var(--hover-surface);color:var(--text-secondary);}
</style>

<div class="sn">
  <a data-back href="<?= base_url('teacher/students') ?>" style="color:var(--accent);font-size:15px;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:4px;"><i class="ri-arrow-left-line"></i> My Students</a>
  <h2 style="font-size:23px;font-weight:900;margin:8px 0 16px;">
    <?= esc(trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''))) ?> — Progress Notes
  </h2>

  <?php if (session()->getFlashdata('success')): ?>
    <div style="background:var(--bg-success);color:var(--text-success);border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div style="background:var(--bg-danger);color:var(--text-danger);border-radius:11px;padding:11px 15px;margin-bottom:14px;font-size:15px;font-weight:600;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <div class="grid">
    <div>
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-history-line" style="color:var(--accent);"></i> Notes (<?= count($notes) ?>)</div>
        <?php if (empty($notes)): ?>
          <div class="ds-empty">No notes yet. Add the first one →</div>
        <?php else:
          $ntClass = fn($t) => match($t) {
              'feedback' => 'nt-feedback', 'review' => 'nt-review',
              'practice' => 'nt-practice', 'progress'=> 'nt-progress',
              default    => 'nt-default'
          };
          foreach ($notes as $n):
        ?>
          <div class="note">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:5px;">
              <span class="ds-badge <?= $ntClass($n['note_type']) ?>"><?= esc(str_replace('_', ' ', $n['note_type'])) ?></span>
              <?php if (!empty($n['title'])): ?><span style="font-weight:800;font-size:15px;color:var(--text-primary);"><?= esc($n['title']) ?></span><?php endif; ?>
              <?php if (!empty($n['rating'])): ?><span style="color:var(--color-warning);font-size:14px;"><?= str_repeat('★', (int)$n['rating']) ?></span><?php endif; ?>
              <?php if ((int)$n['shared'] === 0): ?><span class="ds-badge int-badge">Internal</span><?php endif; ?>
              <span style="margin-left:auto;font-size:13px;color:var(--text-secondary);"><?= date('M j, Y', strtotime($n['created_at'])) ?></span>
            </div>
            <div style="font-size:15px;color:var(--text-body);line-height:1.6;"><?= nl2br(esc($n['body'])) ?></div>
            <div style="font-size:13px;color:var(--text-secondary);margin-top:5px;">by <?= esc($n['author_name'] ?: 'Teacher') ?><?= !empty($n['class_name']) ? ' · ' . esc($n['class_name']) : '' ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <div>
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-add-circle-line" style="color:var(--accent);"></i> Add Note</div>
        <form method="POST" action="<?= base_url('teacher/notes/add') ?>" style="padding:16px 18px;">
          <?= csrf_field() ?>
          <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
          <div class="fld"><label>Type</label>
            <select name="note_type">
              <?php foreach ($types as $k => $v): ?><option value="<?= $k ?>"><?= esc($v) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="fld"><label>Class (optional)</label>
            <select name="class_id"><option value="">—</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?></select>
          </div>
          <div class="fld"><label>Title (optional)</label><input type="text" name="title" placeholder="e.g. Adavu progress"></div>
          <div class="fld"><label>Note</label><textarea name="body" required placeholder="Feedback, observations, practice notes…"></textarea></div>
          <div class="fld"><label>Rating (optional)</label>
            <select name="rating"><option value="">No rating</option><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= str_repeat('★', $i) ?> (<?= $i ?>)</option><?php endfor; ?></select>
          </div>
          <label style="display:flex;align-items:center;gap:8px;font-size:15px;font-weight:600;color:var(--text-body);margin-bottom:13px;cursor:pointer;"><input type="checkbox" name="shared" checked> Share with student &amp; parent</label>
          <button class="btn-save" type="submit"><i class="ri-save-line"></i> Save Note</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Performance Review -->
  <div class="ds-card">
    <div class="ds-card-hd"><i class="ri-medal-line" style="color:var(--accent);"></i> Performance Scorecard</div>
    <div style="padding:16px 18px;">
      <?php if ($latest): ?>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:14px;background:var(--accent-light);border:1px solid var(--border-default);border-radius:12px;padding:12px 14px;">
          <div style="font-size:28px;font-weight:900;color:var(--accent);"><?= (int)round($latest['overall_pct']) ?>%</div>
          <div style="font-size:14px;color:var(--text-secondary);">
            Latest overall · <?= esc($latest['period_label']) ?> · scale 1–<?= (int)$latest['scale'] ?><br>
            <span style="color:var(--text-secondary);"><?= count($reviews) ?> review(s) on file</span>
          </div>
        </div>
      <?php endif; ?>
      <?= view('performance/_form', ['action' => base_url('teacher/review/add'), 'student' => $student, 'classes' => $classes]) ?>
    </div>
  </div>

  <!-- Goals -->
  <div class="ds-card">
    <div class="ds-card-hd">
      <span style="display:flex;align-items:center;gap:8px;"><i class="ri-flag-line" style="color:var(--color-warning);"></i> Goals (<?= count($goals) ?>)</span>
      <button onclick="document.getElementById('goal-form').classList.toggle('hidden')"
              style="display:inline-flex;align-items:center;gap:5px;background:var(--ic-amber);color:var(--color-warning);border:none;border-radius:8px;padding:5px 12px;font-size:14px;font-weight:700;cursor:pointer;">
        <i class="ri-add-line"></i> Add Goal
      </button>
    </div>
    <!-- Add goal form -->
    <div id="goal-form" class="hidden" style="padding:14px 18px;border-bottom:1px solid var(--border-subtle);">
      <form method="POST" action="<?= base_url('teacher/goals/add') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
        <div class="fld"><label>Goal Title *</label><input type="text" name="title" required placeholder="e.g. Master Adavu set 3"></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="fld"><label>Target Date</label><input type="date" name="target_date" min="<?= date('Y-m-d') ?>"></div>
          <div class="fld"><label>Class (optional)</label>
            <select name="class_id"><option value="">—</option>
              <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="fld"><label>Description (optional)</label><textarea name="description" rows="2" placeholder="What should the student achieve?"></textarea></div>
        <button class="btn-save" type="submit" style="width:auto;padding:9px 20px;"><i class="ri-flag-line"></i> Save Goal</button>
      </form>
    </div>
    <!-- Goal list -->
    <?php if (empty($goals)): ?>
      <div class="ds-empty">No goals set yet. Add the first one above.</div>
    <?php else: foreach ($goals as $g):
      $gStatus = $g['status'];
      $gColor  = match($gStatus) { 'achieved'=>'var(--color-success)', 'dropped'=>'var(--text-secondary)', default=>'var(--color-warning)' };
      $gBg     = match($gStatus) { 'achieved'=>'var(--ic-green)', 'dropped'=>'var(--hover-surface)', default=>'var(--ic-amber)' };
      $gIcon   = match($gStatus) { 'achieved'=>'ri-checkbox-circle-line', 'dropped'=>'ri-close-circle-line', default=>'ri-flag-line' };
    ?>
      <div style="padding:12px 18px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:flex-start;gap:12px;">
        <div style="width:34px;height:34px;border-radius:10px;background:<?= $gBg ?>;color:<?= $gColor ?>;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">
          <i class="<?= $gIcon ?>"></i>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-size:15px;font-weight:700;color:var(--text-primary);"><?= esc($g['title']) ?></div>
          <?php if (!empty($g['description'])): ?>
            <div style="font-size:14px;color:var(--text-body);margin-top:2px;"><?= esc($g['description']) ?></div>
          <?php endif; ?>
          <div style="font-size:13px;color:var(--text-secondary);margin-top:4px;display:flex;gap:10px;flex-wrap:wrap;">
            <?php if (!empty($g['target_date'])): ?><span><i class="ri-calendar-line"></i> <?= date('M j, Y', strtotime($g['target_date'])) ?></span><?php endif; ?>
            <?php if (!empty($g['class_name'])): ?><span><i class="ri-book-open-line"></i> <?= esc($g['class_name']) ?></span><?php endif; ?>
            <?php if ($gStatus === 'achieved' && !empty($g['achieved_at'])): ?><span style="color:var(--color-success);"><i class="ri-checkbox-circle-line"></i> Achieved <?= date('M j', strtotime($g['achieved_at'])) ?></span><?php endif; ?>
          </div>
        </div>
        <?php if ($gStatus === 'active'): ?>
        <div style="display:flex;gap:5px;flex-shrink:0;">
          <form method="POST" action="<?= base_url('teacher/goals/update/' . $g['id']) ?>">
            <?= csrf_field() ?><input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>"><input type="hidden" name="status" value="achieved">
            <button type="submit" title="Mark achieved" style="background:var(--ic-green);color:var(--color-success);border:none;border-radius:7px;padding:5px 9px;font-size:14px;cursor:pointer;"><i class="ri-checkbox-circle-line"></i></button>
          </form>
          <form method="POST" action="<?= base_url('teacher/goals/update/' . $g['id']) ?>">
            <?= csrf_field() ?><input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>"><input type="hidden" name="status" value="dropped">
            <button type="submit" title="Drop goal" style="background:var(--hover-surface);color:var(--text-secondary);border:none;border-radius:7px;padding:5px 9px;font-size:14px;cursor:pointer;"><i class="ri-close-line"></i></button>
          </form>
        </div>
        <?php endif; ?>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- Achievements -->
  <div class="ds-card">
    <div class="ds-card-hd">
      <span style="display:flex;align-items:center;gap:8px;"><i class="ri-trophy-line" style="color:var(--color-warning);"></i> Achievements (<?= count($achievements) ?>)</span>
      <button onclick="document.getElementById('achieve-form').classList.toggle('hidden')"
              style="display:inline-flex;align-items:center;gap:5px;background:var(--ic-amber);color:var(--color-warning);border:none;border-radius:8px;padding:5px 12px;font-size:14px;font-weight:700;cursor:pointer;">
        <i class="ri-add-line"></i> Award Badge
      </button>
    </div>
    <!-- Award form -->
    <div id="achieve-form" class="hidden" style="padding:14px 18px;border-bottom:1px solid var(--border-subtle);">
      <form method="POST" action="<?= base_url('teacher/achievements/add') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
        <div class="fld"><label>Achievement *</label>
          <select name="title" id="achTitle" onchange="syncAchieve(this)">
            <?php foreach (array_keys($presets) as $p): ?><option value="<?= esc($p) ?>"><?= esc($p) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div id="customAchFields" style="display:none;">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="fld"><label>Icon class</label><input type="text" name="badge_icon" id="achIcon" value="ri-award-line" placeholder="ri-trophy-line"></div>
            <div class="fld"><label>Color</label><input type="color" name="badge_color" id="achColor" value="#0ea5e9" style="height:42px;padding:4px;cursor:pointer;"></div>
          </div>
        </div>
        <div class="fld"><label>Note (optional)</label><textarea name="description" rows="2" placeholder="Why this achievement?"></textarea></div>
        <div class="fld"><label>Date</label><input type="date" name="awarded_date" value="<?= date('Y-m-d') ?>"></div>
        <button class="btn-save" type="submit" style="width:auto;padding:9px 20px;"><i class="ri-trophy-line"></i> Award Achievement</button>
      </form>
    </div>
    <!-- Achievements list -->
    <?php if (empty($achievements)): ?>
      <div class="ds-empty">No achievements yet. Award the first one above.</div>
    <?php else: ?>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;padding:16px 18px;">
        <?php foreach ($achievements as $a): ?>
        <div style="background:var(--hover-surface);border-radius:14px;border:1px solid var(--border-subtle);padding:14px;text-align:center;">
          <div style="width:44px;height:44px;border-radius:50%;background:<?= esc($a['badge_color']) ?>22;color:<?= esc($a['badge_color']) ?>;display:flex;align-items:center;justify-content:center;font-size:24px;margin:0 auto 8px;">
            <i class="<?= esc($a['badge_icon']) ?>"></i>
          </div>
          <div style="font-size:14px;font-weight:800;color:var(--text-primary);"><?= esc($a['title']) ?></div>
          <?php if (!empty($a['description'])): ?>
            <div style="font-size:13px;color:var(--text-secondary);margin-top:3px;"><?= esc($a['description']) ?></div>
          <?php endif; ?>
          <div style="font-size:12px;color:var(--text-secondary);margin-top:6px;"><?= date('M j, Y', strtotime($a['awarded_date'])) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<style>.hidden{display:none!important;}</style>
<script>
const PRESETS = <?= json_encode(array_map(fn($v) => ['icon'=>$v[0],'color'=>$v[1]], $presets), JSON_THROW_ON_ERROR) ?>;
function syncAchieve(sel) {
  const isCustom = sel.value === 'Custom';
  document.getElementById('customAchFields').style.display = isCustom ? '' : 'none';
  if (!isCustom && PRESETS[sel.value]) {
    document.getElementById('achIcon').value  = PRESETS[sel.value].icon;
    document.getElementById('achColor').value = PRESETS[sel.value].color;
  }
}
</script>
<?= $this->endSection() ?>
