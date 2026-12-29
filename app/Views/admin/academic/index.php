<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Copy Center — V5.9.606 redesign (Iris blue glass).
 * Same two forms / same POST targets as before. New: a 3-way student choice
 * (students_mode = none | email | quiet) with a live preview of how many
 * students and parent emails are involved. Phone keeps a single column.
 */
$semPeople   = $semPeople   ?? [];
$classEmails = $classEmails ?? [];
$oldMode     = old('students_mode') ?: 'none';
?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.cc2{ --b1:#0284c7; --b2:#0ea5e9; --b3:#3db1ff; --ink:#0b1220; --mut:#475569; --line:rgba(14,165,233,.16);
  --glass:rgba(255,255,255,.78); --soft:#f0f9ff; --grad:linear-gradient(135deg,#0284c7 0%,#0ea5e9 55%,#3db1ff 100%);
  font-family:'EB Garamond',Garamond,'Times New Roman',Georgia,serif; color:var(--ink);
  padding:22px 26px 60px; min-height:100vh;
  background:radial-gradient(900px 420px at 8% -10%,rgba(61,177,255,.16),transparent 60%),
             radial-gradient(700px 380px at 100% 0%,rgba(14,165,233,.10),transparent 60%),#f5f8fc; }
[data-bs-theme=dark] .cc2{ --ink:#e8f1ff; --mut:#9fb3cc; --line:rgba(61,177,255,.18); --glass:rgba(15,23,42,.72); --soft:rgba(61,177,255,.08);
  background:radial-gradient(900px 420px at 8% -10%,rgba(61,177,255,.14),transparent 60%),#0b1120; }

/* hero */
.cc2-hero{ display:flex; align-items:flex-end; justify-content:space-between; gap:18px; flex-wrap:wrap; margin-bottom:18px; }
.cc2-eyebrow{ font-size:13px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; color:var(--b1); display:flex; gap:6px; align-items:center; }
[data-bs-theme=dark] .cc2-eyebrow{ color:var(--b3); }
.cc2-h1{ font-size:34px; font-weight:800; margin:4px 0 4px; letter-spacing:-.01em; color:var(--ink); }
.cc2-lead{ font-size:16.5px; color:var(--mut); margin:0; max-width:760px; }
.cc2-keep{ display:flex; gap:8px; flex-wrap:wrap; }
.cc2-tag{ display:inline-flex; align-items:center; gap:6px; padding:7px 13px; border-radius:99px; font-size:14px; font-weight:700;
  background:var(--glass); border:1px solid var(--line); color:var(--ink); backdrop-filter:blur(10px); }
.cc2-tag i{ color:var(--b2); }
.cc2-tag.no i{ color:#e11d48; }

/* flash */
.cc2-flash{ border-radius:14px; padding:12px 16px; margin:0 0 16px; font-size:15.5px; font-weight:700; display:flex; gap:8px; align-items:flex-start; }
.cc2-flash.ok{ background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; }
.cc2-flash.bad{ background:#fff1f2; border:1px solid #fecdd3; color:#9f1239; }

/* cards */
.cc2-grid{ display:grid; grid-template-columns:1fr 1fr; gap:20px; align-items:start; }
@media(max-width:1000px){ .cc2-grid{ grid-template-columns:1fr; } }
/* V5.9.606b — equal cards: each card is a subgrid of the same 6 rows
   (header · step 1 · step 2 · step 3 · summary · button), so every row lines
   up across Semester and Class and both cards end at the same height. */
@media(min-width:1001px){
  .cc2-grid{ grid-template-columns:minmax(0,1fr) minmax(0,1fr); grid-template-rows:repeat(6,auto); column-gap:20px; row-gap:0; }
  .cc2-card, .cc2-card .cc2-step, .cc2-card .cc2-step-main{ min-width:0; }
  .cc2-card .cc2-sum{ align-items:center; }
  .cc2-card{ grid-row:span 6; display:grid; grid-template-rows:subgrid; }
  .cc2-card > .cc2-body, .cc2-card .cc2-form{ display:contents; }
  .cc2-card .cc2-step{ padding:18px 22px 0; margin:0; }
  .cc2-card .cc2-sum{ margin:18px 22px 14px; align-self:stretch; }
  .cc2-card .cc2-btn{ margin:22px 22px; width:auto; align-self:end; }
  .cc2-card .cc2-empty{ grid-row:span 5; padding:26px 22px; }
}
#copy-class{ scroll-margin-top:90px; }
#copy-class:target{ border-color:#3DB1FF; box-shadow:0 0 0 3px rgba(61,177,255,.25); }
.cc2-card{ background:var(--glass); border:1px solid var(--line); border-radius:24px; backdrop-filter:blur(14px);
  box-shadow:0 18px 40px -24px rgba(2,132,199,.35),0 2px 8px rgba(15,23,42,.04); overflow:hidden; }
.cc2-card-hd{ display:flex; gap:14px; align-items:center; padding:20px 22px 16px; border-bottom:1px solid var(--line); }
.cc2-ic{ width:48px; height:48px; border-radius:15px; display:grid; place-items:center; font-size:24px; color:#fff; background:var(--grad);
  box-shadow:0 10px 22px -10px rgba(2,132,199,.7); flex-shrink:0; }
.cc2-ic.alt{ background:linear-gradient(135deg,#0f172a,#334155); box-shadow:0 10px 22px -10px rgba(15,23,42,.6); }
.cc2-card-hd h2{ font-size:22px; font-weight:800; margin:0; color:var(--ink); }
.cc2-card-hd p{ font-size:15px; color:var(--mut); margin:1px 0 0; }
.cc2-body{ padding:18px 22px 22px; }

/* steps */
.cc2-step{ display:flex; gap:12px; margin-bottom:18px; }
.cc2-num{ width:28px; height:28px; border-radius:50%; flex-shrink:0; display:grid; place-items:center; font-size:14px; font-weight:800;
  background:var(--soft); color:var(--b1); border:1px solid var(--line); margin-top:2px; }
[data-bs-theme=dark] .cc2-num{ color:var(--b3); }
.cc2-step-main{ flex:1; min-width:0; }
.cc2-step-t{ font-size:16px; font-weight:800; margin:2px 0 8px; color:var(--ink); }
.cc2 label.cc2-l{ font-size:14px; font-weight:700; color:var(--mut); display:block; margin:0 0 5px; }
.cc2 .inp{ width:100%; padding:11px 13px; border:1.5px solid var(--line); border-radius:13px; font-size:16px; font-family:inherit; outline:none;
  box-sizing:border-box; background:rgba(255,255,255,.9); color:var(--ink); transition:border-color .15s, box-shadow .15s; }
[data-bs-theme=dark] .cc2 .inp{ background:rgba(2,6,23,.5); }
.cc2 .inp:focus{ border-color:var(--b2); box-shadow:0 0 0 4px rgba(14,165,233,.14); }
.cc2-r2{ display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:12px; }
.cc2-err{ color:#e11d48; font-size:13.5px; margin-top:4px; font-weight:700; }
.cc2-src{ display:none; margin-top:9px; gap:7px; flex-wrap:wrap; }
.cc2-src.on{ display:flex; }
.cc2-mini{ font-size:13.5px; font-weight:700; padding:4px 10px; border-radius:99px; background:var(--soft); color:var(--b1); border:1px solid var(--line); }
[data-bs-theme=dark] .cc2-mini{ color:var(--b3); }

/* student choice */
.cc2-opts{ display:grid; gap:9px; }
.cc2-opt{ position:relative; display:flex; gap:12px; align-items:flex-start; padding:13px 14px; border-radius:15px; cursor:pointer;
  border:1.5px solid var(--line); background:rgba(255,255,255,.6); transition:border-color .15s, box-shadow .15s, background .15s; }
[data-bs-theme=dark] .cc2-opt{ background:rgba(2,6,23,.35); }
.cc2-opt:hover{ border-color:rgba(14,165,233,.45); }
.cc2-opt input{ position:absolute; opacity:0; pointer-events:none; }
.cc2-opt .oi{ width:38px; height:38px; border-radius:12px; display:grid; place-items:center; font-size:19px; flex-shrink:0;
  background:var(--soft); color:var(--b1); border:1px solid var(--line); }
.cc2-opt .ot{ display:block; font-size:16px; font-weight:800; color:var(--ink); line-height:1.25; }
.cc2-opt .od{ display:block; font-size:14px; color:var(--mut); margin-top:2px; line-height:1.35; }
.cc2-opt .ok{ margin-left:auto; width:22px; height:22px; border-radius:50%; border:2px solid var(--line); flex-shrink:0; margin-top:8px;
  display:grid; place-items:center; color:transparent; font-size:14px; }
.cc2-opt:has(input:checked){ border-color:var(--b2); background:linear-gradient(135deg,rgba(14,165,233,.10),rgba(61,177,255,.04));
  box-shadow:0 0 0 4px rgba(14,165,233,.12); }
.cc2-opt:has(input:checked) .oi{ background:var(--grad); color:#fff; border-color:transparent; }
.cc2-opt:has(input:checked) .ok{ background:var(--b2); border-color:var(--b2); color:#fff; }
.cc2-opt:has(input:focus-visible){ outline:2px solid var(--b2); outline-offset:2px; }
.cc2-opt .em{ display:inline-flex; gap:4px; align-items:center; font-size:12.5px; font-weight:800; padding:2px 8px; border-radius:99px; margin-left:6px;
  vertical-align:2px; background:#e0f2fe; color:#0369a1; }
.cc2-opt .em.off{ background:#f1f5f9; color:#475569; }
[data-bs-theme=dark] .cc2-opt .em{ background:rgba(61,177,255,.16); color:#7dd3fc; }
[data-bs-theme=dark] .cc2-opt .em.off{ background:rgba(148,163,184,.16); color:#cbd5e1; }

/* summary + button */
.cc2-sum{ display:flex; gap:10px; align-items:flex-start; padding:12px 14px; border-radius:14px; margin:4px 0 14px; font-size:15px;
  background:var(--soft); border:1px dashed rgba(14,165,233,.35); color:var(--ink); }
.cc2-sum i{ color:var(--b2); font-size:18px; margin-top:1px; }
.cc2-sum.warn{ background:#fffbeb; border-color:#fcd34d; }
.cc2-sum.warn i{ color:#d97706; }
[data-bs-theme=dark] .cc2-sum.warn{ background:rgba(245,158,11,.10); }
.cc2-btn{ width:100%; display:flex; align-items:center; justify-content:center; gap:8px; padding:14px; border:none; border-radius:15px;
  font-family:inherit; font-size:17.5px; font-weight:800; cursor:pointer; color:#fff; background:var(--grad);
  box-shadow:0 14px 28px -14px rgba(2,132,199,.8); transition:transform .12s, box-shadow .12s; }
.cc2-btn:hover{ transform:translateY(-1px); box-shadow:0 18px 30px -14px rgba(2,132,199,.9); }
.cc2-btn.dark{ background:linear-gradient(135deg,#0f172a,#1e293b); box-shadow:0 14px 28px -14px rgba(15,23,42,.7); }
[data-bs-theme=dark] .cc2-btn.dark{ background:linear-gradient(135deg,#075985,#0284c7); }
.cc2-empty{ text-align:center; color:var(--mut); font-size:16px; padding:26px 0; }

/* promote */
.cc2-promo{ display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; margin-top:20px; padding:18px 22px;
  border-radius:22px; background:var(--glass); border:1px solid var(--line); backdrop-filter:blur(14px); }
.cc2-promo .t{ font-size:18px; font-weight:800; color:var(--ink); }
.cc2-promo .s{ font-size:15px; color:var(--mut); }
.cc2-promo a{ display:inline-flex; gap:7px; align-items:center; padding:11px 20px; border-radius:13px; font-weight:800; font-size:16px;
  text-decoration:none; color:var(--ink); background:rgba(255,255,255,.85); border:1.5px solid var(--line); }
[data-bs-theme=dark] .cc2-promo a{ background:rgba(2,6,23,.5); }
.cc2-promo a:hover{ border-color:var(--b2); color:var(--b1); }

@media(max-width:600px){
  .cc2{ padding:14px 12px 90px; }
  .cc2-h1{ font-size:27px; }
  .cc2-body{ padding:16px 16px 18px; }
  .cc2-card-hd{ padding:16px; }
  .cc2-r2{ grid-template-columns:1fr; }
}
</style>

<div class="cc2">
  <div class="cc2-hero">
    <h1 class="cc2-h1">Copy Center<?= help_button('admin.academic') ?></h1>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="cc2-flash ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="cc2-flash bad"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <?php
  /** The shared 3-way student choice. */
  $studentChoice = static function (string $form, string $sel) { ?>
    <div class="cc2-opts" role="radiogroup" aria-label="Students">
      <label class="cc2-opt">
        <input type="radio" name="students_mode" value="none" <?= $sel === 'none' ? 'checked' : '' ?>>
        <span class="oi"><i class="ri-layout-grid-line"></i></span>
        <span><span class="ot">Classes only</span><span class="od">Copies all Classes & Assigned Staff only. No Students</span></span>
        <span class="ok"><i class="ri-check-line"></i></span>
      </label>
      <label class="cc2-opt">
        <input type="radio" name="students_mode" value="email" <?= $sel === 'email' ? 'checked' : '' ?>>
        <span class="oi"><i class="ri-mail-send-line"></i></span>
        <span><span class="ot">With Email <span class="em"><i class="ri-mail-line"></i>Send email</span></span>
          <span class="od">Copies All Classes , Staff & Enrolled Students. Emails are auto Sent</span></span>
        <span class="ok"><i class="ri-check-line"></i></span>
      </label>
      <label class="cc2-opt">
        <input type="radio" name="students_mode" value="quiet" <?= $sel === 'quiet' ? 'checked' : '' ?>>
        <span class="oi"><i class="ri-user-shared-line"></i></span>
        <span><span class="ot">Without Email <span class="em off"><i class="ri-mail-close-line"></i>No email</span></span>
          <span class="od">Copies All Classes, Staff and Enrolled Students. Send Emails after Edits.</span></span>
        <span class="ok"><i class="ri-check-line"></i></span>
      </label>
    </div>
  <?php }; ?>

  <div class="cc2-grid">

    <!-- Copy Semester -->
    <section class="cc2-card">
      <div class="cc2-card-hd">
        <div class="cc2-ic alt"><i class="ri-calendar-2-line"></i></div>
        <div><h2>Copy Semester</h2><p>Classes, Teachers, Locations, Fee. Option to Copy With / With Out Students</p></div>
      </div>
      <div class="cc2-body">
        <?php if (empty($semesters)): ?>
          <div class="cc2-empty">Add a semester first.</div>
        <?php else: ?>
        <form method="POST" action="<?= base_url('admin/academic/clone-semester') ?>" class="cc2-form" data-kind="semester">
          <?= csrf_field() ?>
          <div class="cc2-step"><span class="cc2-num">1</span><div class="cc2-step-main">
            <div class="cc2-step-t">Semester to copy</div>
            <select name="source_id" class="inp ui-select cc2-source" data-placeholder="Select Semester to Copy From" required>
              <option value="">— Select semester to copy —</option>
              <?php foreach ($semesters as $s): $pp = $semPeople[(int) $s['id']] ?? ['students' => 0, 'emails' => 0]; ?>
                <option value="<?= $s['id'] ?>" data-classes="<?= (int) $s['class_count'] ?>" data-students="<?= $pp['students'] ?>" data-emails="<?= $pp['emails'] ?>"
                  <?= ((int) old('source_id') ?: $source) === (int) $s['id'] ? 'selected' : '' ?>>
                  <?= esc($s['name']) ?> (<?= (int) $s['class_count'] ?> classes)
                </option>
              <?php endforeach; ?>
            </select>
            <div class="cc2-src"></div>
            <?php if (!empty($errors['source_id'])): ?><div class="cc2-err"><?= esc($errors['source_id']) ?></div><?php endif; ?>
          </div></div>

          <div class="cc2-step"><span class="cc2-num">2</span><div class="cc2-step-main">
            <div class="cc2-step-t">New semester</div>
            <label class="cc2-l" for="ccSemName">Name</label>
            <input id="ccSemName" type="text" name="name" class="inp" value="<?= esc(old('name') ?? '') ?>" placeholder="e.g. Spring 2027" required>
            <?php if (!empty($errors['name'])): ?><div class="cc2-err"><?= esc($errors['name']) ?></div><?php endif; ?>
            <div class="cc2-r2">
              <div><label class="cc2-l" for="ccSemStart">Start date</label><input id="ccSemStart" type="date" name="start_date" class="inp" value="<?= esc(old('start_date') ?? '') ?>"></div>
              <div><label class="cc2-l" for="ccSemEnd">End date</label><input id="ccSemEnd" type="date" name="end_date" class="inp" value="<?= esc(old('end_date') ?? '') ?>"></div>
            </div>
          </div></div>

          <div class="cc2-step"><span class="cc2-num">3</span><div class="cc2-step-main">
            <div class="cc2-step-t">Students with Options</div>
            <?php $studentChoice('semester', $oldMode); ?>
          </div></div>

          
          <button type="submit" class="cc2-btn dark"><i class="ri-file-copy-2-line"></i> <span class="cc2-btn-t">Copy Semester</span></button>
        </form>
        <?php endif; ?>
      </div>
    </section>

    <!-- Copy Class -->
    <section class="cc2-card" id="copy-class">
      <div class="cc2-card-hd">
        <div class="cc2-ic"><i class="ri-book-2-line"></i></div>
        <div><h2>Copy Individual Class</h2><p>Option to Copy With / With Out Students</p></div>
      </div>
      <div class="cc2-body">
        <?php if (empty($classes)): ?>
          <div class="cc2-empty">No classes to copy yet.</div>
        <?php else: ?>
        <form method="POST" action="<?= base_url('admin/academic/clone-class') ?>" class="cc2-form" data-kind="class">
          <?= csrf_field() ?>
          <div class="cc2-step"><span class="cc2-num">1</span><div class="cc2-step-main">
            <div class="cc2-step-t">Class to copy</div>
            <select name="class_id" class="inp ui-select cc2-source" data-placeholder="Select Class to Copy…" required>
              <option value="">— Select class —</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= ((int) old('class_id') ?: ($sourceClass ?? 0)) === (int) $c['id'] ? 'selected' : '' ?> data-students="<?= (int) ($classStudents[(int) $c['id']] ?? 0) ?>" data-emails="<?= (int) ($classEmails[(int) $c['id']] ?? 0) ?>"
                  data-sem="<?= esc($c['semester_name'] ?? '', 'attr') ?>"><?= esc($c['name']) ?><?= !empty($c['semester_name']) ? ' · ' . esc($c['semester_name']) : '' ?></option>
              <?php endforeach; ?>
            </select>
            <div class="cc2-src"></div>
          </div></div>

          <div class="cc2-step"><span class="cc2-num">2</span><div class="cc2-step-main">
            <div class="cc2-step-t">Where it goes</div>
            <label class="cc2-l">Target semester</label>
            <select name="target_semester_id" class="inp ui-select" data-placeholder="Search target semester…" required>
              <option value="">— Select target semester —</option>
              <?php foreach ($semesters as $s): ?>
                <option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <label class="cc2-l" for="ccClsName" style="margin-top:12px">New class name <span style="font-weight:500">(optional)</span></label>
            <input id="ccClsName" type="text" name="new_name" class="inp" placeholder="Leave blank to add &quot;(Copy)&quot;">
          </div></div>

          <div class="cc2-step"><span class="cc2-num">3</span><div class="cc2-step-main">
            <div class="cc2-step-t">Students with Options</div>
            <?php $studentChoice('class', 'none'); ?>
          </div></div>

          
          <button type="submit" class="cc2-btn"><i class="ri-file-copy-2-line"></i> <span class="cc2-btn-t">Copy Class</span></button>
        </form>
        <?php endif; ?>
      </div>
    </section>
  </div>

  <div class="cc2-promo">
    <div style="display:flex;align-items:center;gap:13px;">
      <div class="cc2-ic" style="width:44px;height:44px;font-size:22px"><i class="ri-arrow-up-circle-line"></i></div>
      <div><div class="t">Promote Students</div><div class="s">Move or copy active students from one class into another.</div></div>
    </div>
    <a href="<?= base_url('admin/academic/promote') ?>"><i class="ri-arrow-right-up-line"></i> Open Promotion Tool</a>
  </div>
</div>

<script>
(function () {
  const plural = (n, a, b) => n + ' ' + (n === 1 ? a : b);
  document.querySelectorAll('.cc2-form').forEach(function (form) {
    const kind = form.dataset.kind;
    const src  = form.querySelector('.cc2-source');
    const pills = form.querySelector('.cc2-src');
    const sum  = form.querySelector('.cc2-sum'), sumT = form.querySelector('.cc2-sum-t');
    const btnT = form.querySelector('.cc2-btn-t');
    const base = kind === 'semester' ? 'Copy Semester' : 'Copy Class';

    function info() {
      const o = src.selectedOptions[0];
      if (!o || !o.value) return null;
      return { students: +o.dataset.students || 0, emails: +o.dataset.emails || 0, classes: +o.dataset.classes || 0, sem: o.dataset.sem || '' };
    }
    function mode() { return (form.querySelector('[name=students_mode]:checked') || {}).value || 'none'; }

    function paint() {
      const d = info(), m = mode();
      pills.classList.toggle('on', !!d);
      if (d) {
        pills.innerHTML = (kind === 'semester' ? '<span class="cc2-mini">' + plural(d.classes, 'class', 'classes') + '</span>' : (d.sem ? '<span class="cc2-mini">' + d.sem.replace(/[<>&"]/g, '') + '</span>' : ''))
          + '<span class="cc2-mini">' + plural(d.students, 'active student', 'active students') + '</span>';
      }
      if (sum) sum.classList.remove('warn');   // summary box is optional (removed from the page 2026-12-20)
      let t, b = base;
      if (!d) {
        t = 'Pick a ' + (kind === 'semester' ? 'semester' : 'class') + ' to see what will be copied.';
      } else if (m === 'none') {
        t = (kind === 'semester' ? plural(d.classes, 'class', 'classes') + ' will be copied' : 'The class will be copied') + ' with no students. Nobody is emailed.';
      } else if (m === 'quiet') {
        t = plural(d.students, 'student', 'students') + ' will be enrolled in the copy. No email or notification is sent.';
        b = base + ' with Students';
      } else {
        t = plural(d.students, 'student', 'students') + ' will be enrolled, and ' + plural(d.emails, 'family', 'families') + ' with a parent email on file will get the enrollment email.';
        if (d.students > d.emails) t += ' ' + plural(d.students - d.emails, 'student has', 'students have') + ' no parent email.';
        if (kind === 'semester') t += ' Tip: the new semester opens in setup review — choose “No email” if you still plan to change classes.';
        if (sum) sum.classList.add('warn');
        b = base + ' & Email ' + plural(d.emails, 'Family', 'Families');
      }
      if (sumT) sumT.textContent = t; if (btnT) btnT.textContent = b;
    }

    src.addEventListener('change', paint);
    form.querySelectorAll('[name=students_mode]').forEach(r => r.addEventListener('change', paint));
    form.addEventListener('submit', function (e) {
      const d = info();
      if (mode() === 'email' && d && d.emails > 0
          && !confirm('This will email ' + plural(d.emails, 'family', 'families') + ' about their new class enrollment. Continue?')) {
        e.preventDefault();
      }
    });
    paint();
  });
})();
</script>

<?= $this->endSection() ?>
