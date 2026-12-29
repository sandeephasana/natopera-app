<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Enroll Students — V5.7.002 redesign (matches the class dashboard).
 *
 * Every enrolment still posts to admin/enrollments/store-class — the same
 * endpoint as before — so the rules, invoices and family notifications are
 * unchanged. New: % OR fixed $ discount (EnrollmentDiscount), a live
 * enrolment summary panel, and real schedule-clash flags (computed in
 * Enrollments::create from the student's other ongoing classes).
 */
$cid      = (int) $class['id'];
$total    = count($roster);
$enrolled = (int) $enrolledCount;
$left     = $total - $enrolled;
$fee      = (float) $class['class_fee'];
$cap      = (int) ($class['capacity'] ?? 0);
$team     = $team ?? [];
$days     = array_filter(explode(',', (string) ($class['schedule_day'] ?? '')));
$dayName  = ['mon'=>'Mon','tue'=>'Tue','wed'=>'Wed','thu'=>'Thu','fri'=>'Fri','sat'=>'Sat','sun'=>'Sun'];
$dayList  = implode(', ', array_map(fn ($d) => $dayName[$d] ?? ucfirst($d), array_values(array_intersect(array_keys($dayName), $days))));
$timeStr  = !empty($class['start_time']) ? date('g:i A', strtotime($class['start_time'])) . (!empty($class['end_time']) ? ' – ' . date('g:i A', strtotime($class['end_time'])) : '') : '';
$usDate   = fn ($d) => $d ? date('M j, Y', strtotime($d)) : '—';
$initials = function (string $n): string { $p = preg_split('/\s+/', trim($n)); return strtoupper(mb_substr($p[0] ?? '', 0, 1) . mb_substr(count($p) > 1 ? end($p) : '', 0, 1)) ?: '?'; };
$clashCount = count(array_filter($roster, fn ($r) => empty($r['is_enrolled']) && !empty($r['has_clash'])));
?>
<style>
.en{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:18px 24px 40px;color:var(--text-primary);}
.en-tone-blue{--t:#0284c7;--tb:#e0f2fe;} .en-tone-green{--t:#059669;--tb:#d1fae5;} .en-tone-amber{--t:#b45309;--tb:#fef3c7;}
.en-tone-red{--t:#dc2626;--tb:#fee2e2;} .en-tone-slate{--t:#475569;--tb:#f1f5f9;} .en-tone-violet{--t:#1e3a8a;--tb:#e0e7ff;}
.en-card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;box-shadow:var(--shadow-card);}
.en-pill{display:inline-flex;align-items:center;gap:5px;border-radius:999px;padding:2px 9px;font-size:12.5px;font-weight:800;background:var(--tb);color:var(--t);white-space:nowrap;}

/* header */
.en-hero{padding:12px 16px;margin-bottom:12px;}
.en-crumb{display:flex;gap:6px;align-items:center;font-size:13.5px;font-weight:700;color:var(--text-secondary);flex-wrap:wrap;margin-bottom:2px;}
.en-crumb a{color:var(--accent-text,#0369a1);text-decoration:none;display:inline-flex;align-items:center;gap:3px;}
.en-crumb a:hover{text-decoration:underline;}
.en-title{font-size:21px;font-weight:900;line-height:1.2;margin:0;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.en-meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px 14px;margin-top:10px;padding-top:10px;border-top:1px solid var(--border-subtle);font-size:14.5px;}
.en-meta > span{display:inline-flex;align-items:center;gap:5px;white-space:nowrap;}
.en-meta i{color:var(--text-secondary);font-size:15px;}
.en-team{display:inline-flex;align-items:center;}
.en-team .en-av{width:26px;height:26px;font-size:11px;border:2px solid var(--card-surface);margin-left:-6px;}
.en-team .en-av:first-child{margin-left:0;}
.en-seats{margin-left:auto;display:inline-flex;align-items:center;gap:8px;font-weight:700;}
.en-seatbar{width:110px;height:6px;border-radius:99px;background:var(--border-subtle);overflow:hidden;display:inline-block;}
.en-seatbar span{display:block;height:100%;background:var(--accent-grad);}

/* layout */
.en-grid{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:12px;align-items:start;}
@media(max-width:1100px){.en-grid{grid-template-columns:minmax(0,1fr);}}

/* list */
.en-tools{display:flex;gap:8px;flex-wrap:wrap;align-items:center;padding:12px 14px;border-bottom:1px solid var(--border-subtle);}
.en-search{position:relative;flex:1 1 220px;}
.en-search i{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--text-secondary);}
.en-search input{width:100%;padding:8px 12px 8px 33px;border:1px solid var(--border-field);border-radius:10px;font:inherit;font-size:15px;background:var(--bg-field);color:var(--text-primary);}
.en-search input:focus,.en-tools select:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(14,165,233,.15);}
.en-seg{display:inline-flex;gap:3px;padding:3px;border-radius:11px;background:var(--bg-card-3,#f1f5f9);}
.en-seg button{border:0;background:none;font:inherit;font-size:14px;font-weight:800;color:var(--text-secondary);padding:5px 11px;border-radius:8px;cursor:pointer;white-space:nowrap;}
.en-seg button small{font-size:12px;font-weight:800;opacity:.75;margin-left:3px;}
.en-seg button[aria-pressed="true"]{background:var(--card-surface);color:var(--text-primary);box-shadow:0 1px 3px rgba(15,23,42,.12);}
.en-tools select{padding:7px 10px;border:1px solid var(--border-field);border-radius:10px;font:inherit;font-size:14.5px;background:var(--bg-field);color:var(--text-primary);}
.en-listhd{display:flex;align-items:center;gap:10px;padding:8px 14px;background:var(--bg-card-2);border-bottom:1px solid var(--border-subtle);font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);}
.en-listhd label{display:inline-flex;align-items:center;gap:8px;cursor:pointer;margin:0;}
.en-list{list-style:none;margin:0;padding:0;max-height:calc(100vh - 330px);min-height:280px;overflow:auto;}
.en-row{display:flex;align-items:center;gap:12px;padding:10px 14px;border-bottom:1px solid var(--border-subtle);cursor:pointer;transition:background .12s;}
.en-row:hover{background:var(--hover-surface);}
.en-row.is-sel{background:var(--ic-purple,#eef6fd);}
.en-row.is-enr{cursor:default;}
.en-row[hidden]{display:none;}
.en-cb{width:18px;height:18px;flex:0 0 auto;accent-color:#111;cursor:pointer;}
.en-cb-sp{width:18px;flex:0 0 auto;}
.en-av{width:38px;height:38px;border-radius:50%;flex:0 0 auto;overflow:hidden;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:14px;background:var(--tb,#e0f2fe);color:var(--t,#0369a1);}
.en-av img{width:100%;height:100%;object-fit:cover;}
.en-who{flex:1;min-width:0;}
.en-name{font-size:15.5px;font-weight:800;line-height:1.25;display:flex;align-items:center;gap:6px;flex-wrap:wrap;}
.en-sub{font-size:13.5px;color:var(--text-secondary);line-height:1.35;}
.en-oc{display:flex;flex-wrap:wrap;gap:4px;margin-top:4px;}
.en-oc span{display:inline-flex;align-items:center;gap:4px;border-radius:7px;padding:1px 7px;font-size:12.5px;font-weight:700;background:var(--bg-card-3,#f1f5f9);color:var(--text-body);max-width:260px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.en-oc span.clash{background:#fee2e2;color:#b91c1c;}
.en-act{display:flex;align-items:center;gap:6px;flex:0 0 auto;}
.en-ic{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:9px;border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-secondary);text-decoration:none;font-size:16px;}
.en-ic:hover{border-color:var(--accent);color:var(--accent-text);}
.en-go{display:inline-flex;align-items:center;gap:5px;border:0;border-radius:9px;padding:7px 12px;font:inherit;font-size:14px;font-weight:800;background:var(--accent-grad);color:#fff;cursor:pointer;white-space:nowrap;}
.en-go:disabled{opacity:.6;cursor:default;}
.en-done{display:inline-flex;align-items:center;gap:4px;border-radius:9px;padding:6px 11px;font-size:14px;font-weight:800;background:#d1fae5;color:#065f46;white-space:nowrap;}
.en-empty{padding:34px 18px;text-align:center;color:var(--text-secondary);font-size:15px;}
.en-empty i{display:block;font-size:28px;opacity:.5;margin-bottom:6px;}

/* summary */
.en-side{position:sticky;top:78px;}
.en-side-hd{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px 16px;border-bottom:1px solid var(--border-subtle);}
.en-side-hd h2{margin:0;font-size:16px;font-weight:900;display:flex;align-items:center;gap:7px;}
.en-side-bd{padding:14px 16px;display:flex;flex-direction:column;gap:14px;}
.en-lbl{font-size:12px;font-weight:900;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:6px;display:block;}
.en-chips{display:flex;flex-wrap:wrap;gap:5px;max-height:150px;overflow:auto;}
.en-chip{display:inline-flex;align-items:center;gap:4px;border-radius:999px;padding:3px 4px 3px 10px;font-size:13.5px;font-weight:800;background:var(--ic-purple,#eef6fd);color:var(--accent-text,#0369a1);}
.en-chip button{border:0;background:none;color:inherit;cursor:pointer;width:20px;height:20px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:14px;padding:0;}
.en-chip button:hover{background:rgba(0,0,0,.08);}
.en-chip.clash{background:#fee2e2;color:#b91c1c;}
.en-nosel{font-size:14.5px;color:var(--text-secondary);}
.en-dtype{display:grid;grid-template-columns:1fr 1fr 1fr;gap:3px;padding:3px;border-radius:11px;background:var(--bg-card-3,#f1f5f9);margin-bottom:8px;}
.en-dtype label{margin:0;cursor:pointer;}
.en-dtype input{position:absolute;opacity:0;pointer-events:none;}
.en-dtype span{display:block;text-align:center;padding:6px 4px;border-radius:8px;font-weight:800;font-size:14px;color:var(--text-secondary);}
.en-dtype input:checked + span{background:var(--card-surface);color:var(--text-primary);box-shadow:0 1px 3px rgba(15,23,42,.12);}
.en-dtype input:focus-visible + span{outline:2px solid var(--accent);}
.en-din{display:flex;border:1px solid var(--border-field);border-radius:10px;overflow:hidden;background:var(--bg-field);}
.en-din:focus-within{border-color:var(--accent);box-shadow:0 0 0 3px rgba(14,165,233,.15);}
.en-din span{display:flex;align-items:center;padding:0 12px;font-weight:900;color:var(--text-secondary);background:var(--bg-card-2);border-right:1px solid var(--border-subtle);}
.en-din input{flex:1;min-width:0;border:0;padding:8px 10px;font:inherit;font-size:16px;font-weight:800;background:transparent;color:var(--text-primary);}
.en-din input:focus{outline:none;}
.en-err{font-size:13.5px;color:#b91c1c;font-weight:700;margin-top:5px;}
.en-calc{border:1px solid var(--border-subtle);border-radius:12px;background:var(--bg-card-2);padding:10px 12px;}
.en-calc div{display:flex;justify-content:space-between;gap:10px;font-size:14.5px;padding:3px 0;}
.en-calc div span{color:var(--text-secondary);font-weight:700;}
.en-calc div b{font-weight:900;}
.en-calc .tot{border-top:1px solid var(--border-subtle);margin-top:4px;padding-top:7px;font-size:15.5px;}
.en-warn{display:flex;gap:8px;align-items:flex-start;border-radius:10px;padding:8px 10px;font-size:13.5px;font-weight:700;background:#fef3c7;color:#78350f;}
.en-warn.red{background:#fee2e2;color:#7f1d1d;}
.en-note{font-size:13.5px;color:var(--text-secondary);display:flex;gap:6px;}
.en-submit{display:flex;align-items:center;justify-content:center;gap:7px;width:100%;border:0;border-radius:12px;padding:12px;font:inherit;font-size:16px;font-weight:900;background:var(--accent-grad);color:#fff;cursor:pointer;}
.en-submit:disabled{opacity:.45;cursor:not-allowed;}
.en-link{border:0;background:none;font:inherit;font-size:14px;font-weight:800;color:var(--accent-text,#0369a1);cursor:pointer;padding:0;}
.en-link:hover{text-decoration:underline;}
.en-toggle{display:none;}

/* confirm + toast */
.en-modal{position:fixed;inset:0;z-index:2000;background:rgba(12,13,16,.6);display:flex;align-items:center;justify-content:center;padding:20px;}
.en-modal[hidden]{display:none;}
.en-modal-bd{background:var(--card-surface);border-radius:16px;padding:20px;width:100%;max-width:420px;box-shadow:var(--shadow-modal);}
.en-modal-bd h3{margin:0 0 8px;font-size:18px;font-weight:900;}
.en-modal-bd p{margin:0 0 14px;font-size:15.5px;color:var(--text-body);}
.en-modal-act{display:flex;gap:8px;justify-content:flex-end;}
.en-btn-ghost{border:0;border-radius:10px;padding:10px 16px;font:inherit;font-size:15px;font-weight:800;background:var(--border-subtle);color:var(--text-body);cursor:pointer;}
.en-toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:2100;padding:12px 18px;border-radius:12px;font-size:15px;font-weight:800;max-width:90vw;box-shadow:0 10px 30px rgba(0,0,0,.2);}
.en-toast[hidden]{display:none;}
.en-toast.ok{background:#d1fae5;color:#065f46;} .en-toast.bad{background:#fee2e2;color:#991b1b;}

/* phone / tablet: summary becomes a bottom sheet */
@media(max-width:1100px){
  .en{padding-bottom:110px;}
  .en-side{position:fixed;left:0;right:0;bottom:0;top:auto;z-index:1050;border-radius:16px 16px 0 0;max-height:80vh;overflow:auto;box-shadow:0 -10px 30px rgba(0,0,0,.18);}
  .en-side:not(.open) .en-side-bd > :not(.en-submit-wrap){display:none;}
  .en-side:not(.open) .en-side-bd{padding:10px 14px;}
  .en-toggle{display:inline-flex;}
  .en-list{max-height:none;}
}
@media(max-width:640px){
  .en{padding:12px 12px 120px;}
  .en-seats{margin-left:0;}
  .en-row{align-items:flex-start;flex-wrap:wrap;}
  .en-act{width:100%;justify-content:flex-end;padding-left:62px;}
  .en-seg{width:100%;} .en-seg button{flex:1;}
  .en-tools select{flex:1;}
}
@media (prefers-reduced-motion: reduce){.en-row{transition:none;}}
</style>

<div class="en">
  <!-- ══════════ Header ══════════ -->
  <section class="en-card en-hero">
    <nav class="en-crumb" aria-label="Breadcrumb">
      <a data-back data-back-keep href="<?= base_url('admin/classes/view/' . $cid) ?>"><i class="ri-arrow-left-line"></i> Back to class</a>
    </nav>
    <h1 class="en-title">Enroll Students <span style="font-weight:600;color:var(--text-secondary);">in</span> <?= esc($class['name']) ?> <?= help_button('admin.enrollments.create') ?></h1>
    <div class="en-meta">
      <?php if ($dayList): ?><span><i class="ri-calendar-2-line"></i><b><?= esc($dayList) ?></b></span><?php endif; ?>
      <?php if ($timeStr): ?><span><i class="ri-time-line"></i><?= esc($timeStr) ?></span><?php endif; ?>
      <?php if (!empty($class['location_name'])): ?><span><i class="ri-map-pin-line"></i><?= esc($class['location_name']) ?></span><?php endif; ?>
      <?php if (!empty($class['start_date'])): ?><span><i class="ri-calendar-event-line"></i><?= $usDate($class['start_date']) ?> – <?= $usDate($class['end_date'] ?? null) ?></span><?php endif; ?>
      <span><i class="ri-price-tag-3-line"></i>Fee <b>$<?= number_format($fee, 2) ?></b></span>
      <?php if ($team): ?>
        <span title="<?= esc(implode(', ', array_map(fn ($t) => $t['name'] . ' (' . $t['role_label'] . ')', $team)), 'attr') ?>">
          <span class="en-team"><?php foreach (array_slice($team, 0, 4) as $t): ?><span class="en-av en-tone-violet"><?= esc($initials((string) $t['name'])) ?></span><?php endforeach; ?></span>
          <?= esc($team[0]['name']) ?><?= count($team) > 1 ? ' +' . (count($team) - 1) : '' ?>
        </span>
      <?php endif; ?>
      <span class="en-seats">
        <?php if ($cap > 0): ?>
          <span class="en-seatbar" role="progressbar" aria-label="Seats filled" aria-valuemin="0" aria-valuemax="<?= $cap ?>" aria-valuenow="<?= $enrolled ?>"><span id="enSeatFill" style="width:<?= min(100, (int) round($enrolled / $cap * 100)) ?>%"></span></span>
          <span><b data-c="enrolled"><?= $enrolled ?></b> / <?= $cap ?> seats</span>
        <?php else: ?>
          <span><b data-c="enrolled"><?= $enrolled ?></b> enrolled · no seat limit</span>
        <?php endif; ?>
      </span>
    </div>
  </section>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="en-warn red" style="margin-bottom:12px;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <?php if ($total === 0): ?>
    <div class="en-card en-empty"><i class="ri-user-follow-line"></i>No active students yet. Add students first, then enroll them here.
      <div style="margin-top:12px;"><a class="en-go" style="text-decoration:none;" href="<?= base_url('admin/students/create') ?>"><i class="ri-user-add-line"></i> Add a student</a></div></div>
  <?php else: ?>

  <div class="en-grid">
    <!-- ══════════ Student picker ══════════ -->
    <section class="en-card" aria-label="Students" style="overflow:hidden;">
      <div class="en-tools">
        <div class="en-search"><i class="ri-search-line"></i><label class="visually-hidden" for="enSearch">Search students</label>
          <input type="search" id="enSearch" placeholder="Search name, ID or parent…" autocomplete="off"></div>
        <div class="en-seg" role="group" aria-label="Show">
          <button type="button" data-show="open" aria-pressed="true">Not enrolled<small data-c="left"><?= $left ?></small></button>
          <button type="button" data-show="enrolled" aria-pressed="false">Enrolled<small data-c="enrolled2"><?= $enrolled ?></small></button>
          <button type="button" data-show="all" aria-pressed="false">All<small><?= $total ?></small></button>
        </div>
        <label class="visually-hidden" for="enStatus">Student status</label>
        <select id="enStatus"><option value="">Any status</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
        <?php if ($clashCount): ?>
          <label style="display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:800;cursor:pointer;margin:0;" title="Hide students whose other classes overlap this one"><input type="checkbox" id="enNoClash" class="en-cb"> Hide time clashes</label>
        <?php endif; ?>
      </div>
      <div class="en-listhd">
        <label><input type="checkbox" class="en-cb" id="enAll" aria-label="Select all shown students"> <span id="enShown">Students</span></label>
      </div>
      <ul class="en-list" id="enList">
        <?php foreach ($roster as $s):
          $isEnr  = !empty($s['is_enrolled']);
          $status = $isEnr ? ($s['enrollment_status'] ?: 'active') : ($s['student_status'] ?: 'active');
          $age    = student_age($s['dob'] ?? null);
          $grade  = valid_grade_level($s['grade_level'] ?? null) ? grade_label($s['grade_level']) : null;
          $oc     = $s['other_classes'] ?? [];
          $av     = $s['avatar'] ?? '';
          $sub    = array_filter([$s['uid'] ?: ($s['student_login_id'] ?? ''), $age !== null ? 'Age ' . (int) $age : null, $grade, !empty($s['parent_name']) ? 'Parent: ' . $s['parent_name'] : null]);
        ?>
        <li class="en-row<?= $isEnr ? ' is-enr' : '' ?>" data-sid="<?= (int) $s['student_id'] ?>"
            data-enrolled="<?= $isEnr ? '1' : '0' ?>" data-status="<?= esc($status, 'attr') ?>" data-clash="<?= !empty($s['has_clash']) ? '1' : '0' ?>"
            data-label="<?= esc($s['student_name'], 'attr') ?>"
            data-name="<?= esc(mb_strtolower($s['student_name'] . ' ' . ($s['uid'] ?? '') . ' ' . ($s['parent_name'] ?? '')), 'attr') ?>">
          <?php if ($isEnr): ?><span class="en-cb-sp"></span>
          <?php else: ?><input type="checkbox" class="en-cb stu-cb" value="<?= (int) $s['student_id'] ?>" aria-label="Select <?= esc($s['student_name'], 'attr') ?>"><?php endif; ?>
          <span class="en-av en-tone-blue"><?php if ($av && file_exists(FCPATH . $av)): ?><img src="<?= base_url($av) ?>" alt=""><?php else: ?><?= esc($initials((string) $s['student_name'])) ?><?php endif; ?></span>
          <div class="en-who">
            <div class="en-name"><?= esc($s['student_name']) ?>
              <?php if ($status !== 'active'): ?><span class="en-pill en-tone-slate"><?= esc(ucfirst($status)) ?></span><?php endif; ?>
              <?php if (!empty($s['has_clash']) && !$isEnr): ?><span class="en-pill en-tone-red" title="Another class this student attends overlaps this class's day and time"><i class="ri-error-warning-line"></i> Time clash</span><?php endif; ?>
            </div>
            <div class="en-sub"><?= esc(implode(' · ', $sub)) ?></div>
            <?php if ($oc): ?>
              <div class="en-oc" aria-label="Other classes">
                <?php foreach (array_slice($oc, 0, 3) as $c): ?><span class="<?= !empty($c['clash']) ? 'clash' : '' ?>" title="<?= esc(($c['class_name'] ?? '') . (!empty($c['clash']) ? ' — overlaps this class' : ''), 'attr') ?>"><i class="<?= !empty($c['clash']) ? 'ri-error-warning-line' : 'ri-time-line' ?>"></i><?= esc($c['short_label'] ?? ($c['class_name'] ?? 'Class')) ?></span><?php endforeach; ?>
                <?php if (count($oc) > 3): ?><span>+<?= count($oc) - 3 ?> more</span><?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
          <div class="en-act">
            <a class="en-ic" href="<?= base_url('admin/students/view/' . (int) $s['student_id']) ?>" title="Open profile" aria-label="Open <?= esc($s['student_name'], 'attr') ?>'s profile"><i class="ri-eye-line"></i></a>
            <?php if ($isEnr): ?><span class="en-done"><i class="ri-check-line"></i> Enrolled</span>
            <?php else: ?><button type="button" class="en-go" data-enroll="<?= (int) $s['student_id'] ?>"><i class="ri-add-line"></i> Enroll</button><?php endif; ?>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
      <div class="en-empty" id="enNone" hidden><i class="ri-search-line"></i><span id="enNoneMsg">No students match.</span></div>
    </section>

    <!-- ══════════ Summary ══════════ -->
    <aside class="en-card en-side" id="enSide" aria-label="Enrollment summary">
      <div class="en-side-hd">
        <h2><i class="ri-user-add-line"></i> <span id="enSelTitle">No one selected</span></h2>
        <button type="button" class="en-link en-toggle" id="enSideToggle" aria-expanded="false">Details <i class="ri-arrow-up-s-line"></i></button>
      </div>
      <div class="en-side-bd">
        <div>
          <div class="en-chips" id="enChips"></div>
          <div class="en-nosel" id="enNoSel">Tick students in the list, or press <b>Enroll</b> on a row to add one right away.</div>
        </div>

        <div>
          <span class="en-lbl">Discount (optional)</span>
          <div class="en-dtype" role="radiogroup" aria-label="Discount type">
            <label><input type="radio" name="enDType" value="none" checked><span>None</span></label>
            <label><input type="radio" name="enDType" value="percent"><span>% Off</span></label>
            <label><input type="radio" name="enDType" value="amount"><span>$ Off</span></label>
          </div>
          <div class="en-din" id="enDWrap" hidden><span id="enDPre">%</span><label class="visually-hidden" for="enDVal">Discount value</label><input type="number" id="enDVal" min="0" step="0.01" inputmode="decimal" value=""></div>
          <div class="en-err" id="enDErr" hidden></div>
        </div>

        <div class="en-calc" aria-live="polite">
          <div><span>Class fee</span><b>$<?= number_format($fee, 2) ?></b></div>
          <div id="enDRow" hidden><span>Discount</span><b id="enDOff" style="color:#059669;"></b></div>
          <div><span>Each student pays</span><b id="enEach">$<?= number_format($fee, 2) ?></b></div>
          <div class="tot"><span id="enTotL">Total billed</span><b id="enTot">$0.00</b></div>
        </div>

        <div class="en-warn" id="enClashWarn" hidden><i class="ri-error-warning-line"></i><span></span></div>
        <div class="en-warn red" id="enSeatWarn" hidden><i class="ri-group-line"></i><span></span></div>

        <div class="en-note"><i class="ri-mail-line"></i><span>Each family gets an enrollment email, and a class-fee invoice is created automatically.</span></div>

        <div class="en-submit-wrap" style="display:flex;flex-direction:column;gap:8px;">
          <button type="button" class="en-submit" id="enSubmit" disabled><i class="ri-user-add-line"></i> <span id="enSubmitL">Enroll students</span></button>
          <button type="button" class="en-link" id="enClear" hidden style="align-self:center;">Clear selection</button>
        </div>
      </div>
    </aside>
  </div>
  <?php endif; ?>
</div>

<div class="en-modal" id="enModal" hidden>
  <div class="en-modal-bd" role="dialog" aria-modal="true" aria-labelledby="enModalT">
    <h3 id="enModalT">Enroll students?</h3>
    <p id="enModalMsg"></p>
    <div class="en-modal-act">
      <button type="button" class="en-btn-ghost" id="enCancel">Cancel</button>
      <button type="button" class="en-go" id="enConfirm" style="padding:10px 16px;font-size:15px;"><i class="ri-user-add-line"></i> Enroll</button>
    </div>
  </div>
</div>
<div class="en-toast" id="enToast" hidden role="status" aria-live="polite"></div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
/* Enroll Students (V5.7.002) — selection, filters, discount preview. Every write
   goes to the existing admin/enrollments/store-class endpoint. */
(function () {
  var list = document.getElementById('enList');
  if (!list) return;

  var CID = <?= $cid ?>, FEE = <?= json_encode($fee) ?>, CAP = <?= $cap ?>;
  var URL_ = <?= json_encode(base_url('admin/enrollments/store-class')) ?>;
  var show = 'open';
  var $ = function (id) { return document.getElementById(id); };
  var rows = function () { return Array.prototype.slice.call(list.querySelectorAll('.en-row')); };
  var money = function (v) { return '$' + v.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  var setC = function (k, v) { document.querySelectorAll('[data-c="' + k + '"]').forEach(function (e) { e.textContent = v; }); };

  /* ── discount ── */
  function dType() { return (document.querySelector('input[name="enDType"]:checked') || {}).value || 'none'; }
  function dVal() { var v = parseFloat($('enDVal').value); return isNaN(v) ? 0 : v; }
  function dError() {
    var t = dType(), v = dVal();
    if (t === 'none') return '';
    if ($('enDVal').value !== '' && isNaN(parseFloat($('enDVal').value))) return 'Enter a number.';
    if (v < 0) return 'A discount cannot be negative.';
    if (t === 'percent' && v > 100) return 'Enter a percent from 0 to 100.';
    if (t === 'amount' && FEE > 0 && v > FEE) return 'The discount cannot be more than the class fee (' + money(FEE) + ').';
    return '';
  }
  function each() {
    var t = dType(), v = dVal();
    if (t === 'amount') return Math.max(0, Math.round((FEE - v) * 100) / 100);
    if (t === 'percent') return Math.round(FEE * (1 - Math.min(100, v) / 100) * 100) / 100;
    return FEE;
  }
  function payload() {
    var t = dType();
    return { discount: t === 'none' ? 0 : dVal(), discount_type: t === 'amount' ? 'amount' : 'percent' };
  }

  /* ── summary panel ── */
  function selected() { return rows().filter(function (r) { var c = r.querySelector('.stu-cb'); return c && c.checked; }); }
  function refresh() {
    var sel = selected(), n = sel.length, err = dError();
    rows().forEach(function (r) { var c = r.querySelector('.stu-cb'); r.classList.toggle('is-sel', !!(c && c.checked)); });

    $('enSelTitle').textContent = n ? n + ' student' + (n === 1 ? '' : 's') + ' selected' : 'No one selected';
    $('enNoSel').hidden = n > 0;
    $('enClear').hidden = n === 0;
    $('enChips').innerHTML = sel.map(function (r) {
      var nm = r.dataset.label.replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; });
      return '<span class="en-chip' + (r.dataset.clash === '1' ? ' clash' : '') + '">' + nm +
             '<button type="button" data-unsel="' + r.dataset.sid + '" aria-label="Remove ' + nm + '"><i class="ri-close-line"></i></button></span>';
    }).join('');

    var t = dType();
    $('enDWrap').hidden = t === 'none';
    $('enDPre').textContent = t === 'amount' ? '$' : '%';
    $('enDErr').hidden = !err; $('enDErr').textContent = err;
    var e = each(), off = Math.round((FEE - e) * 100) / 100;
    $('enDRow').hidden = t === 'none' || off <= 0;
    $('enDOff').textContent = '− ' + money(off) + (t === 'percent' ? ' (' + dVal() + '%)' : '');
    $('enEach').textContent = money(e);
    $('enTotL').textContent = 'Total billed' + (n ? ' (' + n + ' × ' + money(e) + ')' : '');
    $('enTot').textContent = money(e * n);

    var clashes = sel.filter(function (r) { return r.dataset.clash === '1'; }).length;
    $('enClashWarn').hidden = !clashes;
    $('enClashWarn').querySelector('span').textContent = clashes + ' selected student' + (clashes === 1 ? ' has' : 's have') + ' another class at the same time.';
    var enrolledNow = rows().filter(function (r) { return r.dataset.enrolled === '1'; }).length;
    var over = CAP > 0 ? enrolledNow + n - CAP : 0;
    $('enSeatWarn').hidden = over <= 0;
    $('enSeatWarn').querySelector('span').textContent = 'This is ' + over + ' more than the ' + CAP + ' seats in this class.';

    $('enSubmit').disabled = n === 0 || !!err;
    $('enSubmitL').textContent = n ? 'Enroll ' + n + ' student' + (n === 1 ? '' : 's') : 'Enroll students';
    if (n === 0) $('enAll').checked = false;
  }

  /* ── filters ── */
  function applyFilters() {
    var q = ($('enSearch').value || '').trim().toLowerCase(), st = $('enStatus').value;
    var noClash = $('enNoClash') ? $('enNoClash').checked : false, shown = 0;
    rows().forEach(function (r) {
      var enr = r.dataset.enrolled === '1', ok = true;
      if (show === 'open' && enr) ok = false;
      if (show === 'enrolled' && !enr) ok = false;
      if (ok && q && r.dataset.name.indexOf(q) === -1) ok = false;
      if (ok && st && r.dataset.status !== st) ok = false;
      if (ok && noClash && r.dataset.clash === '1' && !enr) ok = false;
      r.hidden = !ok; if (ok) shown++;
      if (!ok) { var c = r.querySelector('.stu-cb'); if (c) c.checked = false; } // never act on hidden students
    });
    $('enShown').textContent = shown + ' student' + (shown === 1 ? '' : 's') + ' shown';
    $('enNone').hidden = shown !== 0;
    $('enNoneMsg').textContent = show === 'open' && !q && !st ? 'Everyone is already enrolled in this class.' : 'No students match these filters.';
    refresh();
  }
  function counts() {
    var enr = rows().filter(function (r) { return r.dataset.enrolled === '1'; }).length;
    setC('enrolled', enr); setC('enrolled2', enr); setC('left', rows().length - enr);
    var f = $('enSeatFill'); if (f && CAP) f.style.width = Math.min(100, Math.round(enr / CAP * 100)) + '%';
  }

  document.querySelectorAll('.en-seg button').forEach(function (b) {
    b.addEventListener('click', function () {
      show = b.dataset.show;
      document.querySelectorAll('.en-seg button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      applyFilters();
    });
  });
  ['enSearch', 'enStatus', 'enNoClash'].forEach(function (id) { var el = $(id); if (el) { el.addEventListener('input', applyFilters); el.addEventListener('change', applyFilters); } });
  document.querySelectorAll('input[name="enDType"]').forEach(function (r) {
    r.addEventListener('change', function () { $('enDVal').value = ''; refresh(); if (dType() !== 'none') $('enDVal').focus(); });
  });
  $('enDVal').addEventListener('input', refresh);

  /* row click toggles selection (but not when clicking links/buttons) */
  list.addEventListener('click', function (e) {
    if (e.target.closest('a, button, input')) return;
    var r = e.target.closest('.en-row'); if (!r) return;
    var c = r.querySelector('.stu-cb'); if (!c) return;
    c.checked = !c.checked; refresh();
  });
  list.addEventListener('change', function (e) { if (e.target.classList.contains('stu-cb')) refresh(); });
  $('enAll').addEventListener('change', function () {
    var on = this.checked;
    rows().forEach(function (r) { if (r.hidden) return; var c = r.querySelector('.stu-cb'); if (c) c.checked = on; });
    refresh();
  });
  $('enChips').addEventListener('click', function (e) {
    var b = e.target.closest('[data-unsel]'); if (!b) return;
    var c = list.querySelector('.en-row[data-sid="' + b.dataset.unsel + '"] .stu-cb'); if (c) c.checked = false;
    refresh();
  });
  $('enClear').addEventListener('click', function () { list.querySelectorAll('.stu-cb').forEach(function (c) { c.checked = false; }); refresh(); });
  $('enSideToggle').addEventListener('click', function () {
    var open = $('enSide').classList.toggle('open');
    this.setAttribute('aria-expanded', open ? 'true' : 'false');
    this.innerHTML = open ? 'Hide <i class="ri-arrow-down-s-line"></i>' : 'Details <i class="ri-arrow-up-s-line"></i>';
  });

  /* ── enrol ── */
  var toastT;
  function say(msg, ok) { var t = $('enToast'); t.textContent = msg; t.className = 'en-toast ' + (ok ? 'ok' : 'bad'); t.hidden = false; clearTimeout(toastT); toastT = setTimeout(function () { t.hidden = true; }, 4200); }
  function markEnrolled(sid) {
    var r = list.querySelector('.en-row[data-sid="' + sid + '"]'); if (!r) return;
    r.dataset.enrolled = '1'; r.classList.add('is-enr'); r.classList.remove('is-sel');
    var c = r.querySelector('.stu-cb'); if (c) { var sp = document.createElement('span'); sp.className = 'en-cb-sp'; c.replaceWith(sp); }
    var b = r.querySelector('[data-enroll]'); if (b) { var d = document.createElement('span'); d.className = 'en-done'; d.innerHTML = '<i class="ri-check-line"></i> Enrolled'; b.replaceWith(d); }
    var cl = r.querySelector('.en-pill.en-tone-red'); if (cl) cl.remove();
  }
  function enroll(ids, btn) {
    var err = dError(); if (err) { say(err, false); return Promise.resolve(); }
    var p = payload(), fd = new FormData();
    fd.append('class_id', CID); fd.append('discount', p.discount); fd.append('discount_type', p.discount_type);
    ids.forEach(function (id) { fd.append('student_ids[]', id); });
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="ri-loader-4-line"></i> Enrolling…'; }
    return fetch(URL_, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d && d.ok) { ids.forEach(markEnrolled); say(d.message || 'Enrolled.', true); }
        else { say((d && d.message) || 'Nobody was enrolled.', false); if (btn) { btn.disabled = false; btn.innerHTML = '<i class="ri-add-line"></i> Enroll'; } }
        counts(); applyFilters();
      })
      .catch(function () { say('Could not enroll — check your connection and try again.', false); if (btn) { btn.disabled = false; btn.innerHTML = '<i class="ri-add-line"></i> Enroll'; } });
  }
  list.addEventListener('click', function (e) {
    var b = e.target.closest('[data-enroll]'); if (!b) return;
    e.preventDefault(); enroll([b.dataset.enroll], b);
  });

  var pending = null, modal = $('enModal');
  $('enSubmit').addEventListener('click', function () {
    var sel = selected(); if (!sel.length) return;
    pending = sel.map(function (r) { return r.dataset.sid; });
    var p = payload(), n = pending.length;
    $('enModalMsg').textContent = 'Enroll ' + n + ' student' + (n === 1 ? '' : 's') + ' at ' + money(each()) + ' each'
      + (p.discount > 0 ? ' (' + (p.discount_type === 'amount' ? money(p.discount) : p.discount + '%') + ' off)' : '')
      + '? Each family will get an enrollment email.';
    modal.hidden = false; $('enConfirm').focus();
  });
  function closeM() { modal.hidden = true; pending = null; }
  $('enCancel').addEventListener('click', closeM);
  modal.addEventListener('click', function (e) { if (e.target === modal) closeM(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) closeM(); });
  $('enConfirm').addEventListener('click', function () {
    if (!pending) return; var ids = pending; pending = null; modal.hidden = true;
    var go = $('enSubmit'); go.disabled = true;
    enroll(ids, null).then(refresh);
  });

  applyFilters();
})();
</script>
<?= $this->endSection() ?>
