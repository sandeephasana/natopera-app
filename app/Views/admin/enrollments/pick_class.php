<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * V5.9.603 — "Enroll Student" without a class: pick the class first, then the
 * existing enroll page (admin/enrollments/create?class_id=…) does the enrolling.
 * Classes = ClassService::getForTenant() default list (active + upcoming).
 *
 * @var array    $classes
 * @var array    $semesters
 * @var int|null $selectedSemesterId
 */
$days = static function (?string $d): string {
    $parts = array_filter(array_map('trim', explode(',', strtolower((string) $d))));
    return $parts ? implode(', ', array_map(static fn ($x) => ucfirst($x), $parts)) : '';
};
$tfmt = static fn ($t) => $t ? date('g:i A', strtotime($t)) : '';
?>
<style>
.epx{font-family:'EB Garamond',Garamond,'Times New Roman',Georgia,serif;color:var(--text-primary);min-height:100vh;padding:20px 26px 48px;
  --e-line:rgba(14,165,233,.16);--e-soft:rgba(14,165,233,.07);--e-grad:linear-gradient(135deg,#0284c7 0%,#0ea5e9 55%,#3db1ff 100%);
  --e-card:rgba(255,255,255,.82);
  background:radial-gradient(700px 420px at 92% -6%,rgba(61,177,255,.16),transparent 70%),radial-gradient(640px 420px at 6% 2%,rgba(14,165,233,.12),transparent 70%),
    linear-gradient(180deg,#f2f8ff 0,#f0f6fc 520px,#f5f7fa 1200px);}
html[data-bs-theme=dark] .epx{--e-card:rgba(13,23,38,.74);--e-line:rgba(56,189,248,.2);--e-soft:rgba(56,189,248,.1);
  background:radial-gradient(700px 420px at 92% -6%,rgba(61,177,255,.18),transparent 70%),radial-gradient(640px 420px at 4% 4%,rgba(34,211,238,.12),transparent 70%),#07111f;}
.epx-in{max-width:1280px;margin:0 auto;}
.epx-glass{background:var(--e-card);border:1px solid var(--e-line);box-shadow:0 18px 40px -28px rgba(7,89,133,.35);
  -webkit-backdrop-filter:blur(18px) saturate(150%);backdrop-filter:blur(18px) saturate(150%);}
.epx [hidden]{display:none !important;}
.epx-back{display:inline-flex;align-items:center;gap:4px;font-size:14px;font-weight:700;color:#0284c7;text-decoration:none;margin-bottom:6px;}
html[data-bs-theme=dark] .epx-back{color:#7dd3fc;}
.epx-hero{border-radius:24px;padding:20px 24px;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;margin-bottom:14px;}
.epx-title{font-size:32px;font-weight:800;letter-spacing:-.4px;margin:0;line-height:1.1;}
.epx-title em{font-style:normal;background:var(--e-grad);-webkit-background-clip:text;background-clip:text;color:transparent;}
.epx-sub{margin:6px 0 0;font-size:15.5px;color:var(--text-secondary);}
.epx-steps{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;}
.epx-steps span{display:inline-flex;align-items:center;gap:6px;font-size:13.5px;font-weight:700;color:var(--text-secondary);padding:4px 10px;border-radius:99px;background:var(--e-soft);}
.epx-steps span.on{background:var(--e-grad);color:#fff;}
.epx-tools{display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.epx-sem,.epx-search{display:flex;align-items:center;gap:8px;height:44px;padding:0 14px;border-radius:14px;background:rgba(255,255,255,.75);border:1px solid var(--e-line);}
html[data-bs-theme=dark] .epx-sem,html[data-bs-theme=dark] .epx-search{background:rgba(255,255,255,.05);}
.epx-sem i,.epx-search i{color:#0ea5e9;}
.epx-sem select,.epx-search input{border:0;background:transparent;outline:none;color:var(--text-primary);font-family:inherit;font-size:15px;font-weight:700;min-width:0;}
.epx-sem select{max-width:300px;} .epx-search input{font-weight:500;width:240px;}
html[data-bs-theme=dark] .epx-sem select option{background:#0f1b2d;}
.epx-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px;}
.epx-card{border-radius:18px;padding:16px;display:flex;flex-direction:column;gap:10px;min-width:0;transition:transform .15s,border-color .15s;}
.epx-card:hover{transform:translateY(-2px);border-color:rgba(14,165,233,.4);}
.epx-top{display:flex;justify-content:space-between;gap:10px;align-items:flex-start;}
.epx-name{font-size:17px;font-weight:800;line-height:1.25;}
.epx-badge{flex:0 0 auto;font-size:11.5px;font-weight:800;letter-spacing:.3px;text-transform:uppercase;padding:2px 8px;border-radius:7px;}
.b-active{background:rgba(16,185,129,.13);color:#047857;} .b-upcoming{background:rgba(14,165,233,.13);color:#0369a1;}
html[data-bs-theme=dark] .b-active{color:#6ee7b7;} html[data-bs-theme=dark] .b-upcoming{color:#7dd3fc;}
.epx-meta{display:flex;flex-direction:column;gap:4px;font-size:14px;color:var(--text-secondary);}
.epx-meta i{color:#0ea5e9;margin-right:5px;}
.epx-cap{display:flex;align-items:center;gap:10px;font-size:13.5px;font-weight:700;color:var(--text-secondary);}
.epx-bar{flex:1;height:7px;border-radius:99px;background:var(--e-soft);overflow:hidden;}
.epx-bar i{display:block;height:100%;background:var(--e-grad);border-radius:99px;}
.epx-go{margin-top:auto;display:inline-flex;align-items:center;justify-content:center;gap:7px;height:42px;border-radius:12px;font-size:15px;font-weight:800;
  text-decoration:none !important;background:var(--e-grad);color:#fff !important;box-shadow:0 10px 22px -14px rgba(2,132,199,.9);}
.epx-empty{padding:46px 20px;text-align:center;color:var(--text-secondary);font-size:16px;border-radius:20px;}
.epx-empty i{display:block;font-size:36px;color:#0ea5e9;margin-bottom:8px;}
.epx-empty a{color:#0284c7;font-weight:800;}
@media (max-width:600px){
  .epx{padding:12px 10px 96px;} .epx-hero{padding:16px;border-radius:20px;} .epx-title{font-size:25px;}
  .epx-tools,.epx-sem,.epx-search{width:100%;} .epx-sem select{max-width:none;flex:1;} .epx-search input{width:auto;flex:1;}
  .epx-grid{grid-template-columns:minmax(0,1fr);}
}
</style>

<div class="epx m-keep">
 <div class="epx-in">
  <section class="epx-hero epx-glass">
    <div style="min-width:0;">
      <a data-back href="<?= base_url('school/dashboard') ?>" class="epx-back"><i class="ri-arrow-left-line"></i> Dashboard</a>
      <h1 class="epx-title">Enroll <em>Student</em></h1>
      <p class="epx-sub">Choose the class to enroll students into. The next page lists every active student, so you can tick and enroll one or several.</p>
      <div class="epx-steps"><span class="on">1 · Pick a class</span><span>2 · Choose students</span><span>3 · Enroll</span></div>
    </div>
    <form method="GET" class="epx-tools">
      <label class="epx-sem"><i class="ri-calendar-event-line"></i>
        <select name="semester_id" onchange="this.form.submit()" aria-label="Semester">
          <option value="all" <?= $selectedSemesterId === null ? 'selected' : '' ?>>All semesters</option>
          <?php foreach ($semesters as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) $selectedSemesterId ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if ($classes): ?>
      <label class="epx-search"><i class="ri-search-line"></i><input type="search" id="epxQ" placeholder="Search class, teacher or studio" aria-label="Search classes"></label>
      <?php endif; ?>
    </form>
  </section>

  <?php if (! $classes): ?>
    <div class="epx-empty epx-glass"><i class="ri-book-open-line"></i>No active or upcoming classes in this semester.<br>
      Pick another semester above, or <a href="<?= base_url('admin/classes') ?>">open Classes</a>.</div>
  <?php else: ?>
    <div class="epx-grid">
      <?php foreach ($classes as $c):
          $enr = (int) ($c['enrolled'] ?? 0);
          $cap = (int) ($c['capacity'] ?? 0);
          $q   = mb_strtolower($c['name'] . ' ' . ($c['teacher_name'] ?? '') . ' ' . ($c['location_name'] ?? '') . ' ' . ($c['semester_name'] ?? ''));
      ?>
      <div class="epx-card epx-glass" data-card data-q="<?= esc($q, 'attr') ?>">
        <div class="epx-top">
          <div class="epx-name"><?= esc($c['name']) ?></div>
          <span class="epx-badge b-<?= esc($c['lifecycle'], 'attr') ?>"><?= esc(ucfirst($c['lifecycle'])) ?></span>
        </div>
        <div class="epx-meta">
          <?php if ($days($c['schedule_day'] ?? '') || ! empty($c['start_time'])): ?>
            <span><i class="ri-time-line"></i><?= esc($days($c['schedule_day'] ?? '')) ?><?= ! empty($c['start_time']) ? ' · ' . $tfmt($c['start_time']) . (! empty($c['end_time']) ? '–' . $tfmt($c['end_time']) : '') : '' ?></span>
          <?php endif; ?>
          <span><i class="ri-user-star-line"></i><?= esc(trim((string) ($c['teacher_name'] ?? '')) ?: 'No teacher assigned') ?></span>
          <?php if (! empty($c['location_name'])): ?><span><i class="ri-map-pin-2-line"></i><?= esc($c['location_name']) ?></span><?php endif; ?>
          <?php if ($selectedSemesterId === null && ! empty($c['semester_name'])): ?><span><i class="ri-calendar-2-line"></i><?= esc($c['semester_name']) ?></span><?php endif; ?>
        </div>
        <div class="epx-cap">
          <?php if ($cap > 0): ?>
            <span class="epx-bar"><i style="width:<?= min(100, round($enr / $cap * 100)) ?>%"></i></span><span><?= $enr ?> / <?= $cap ?> enrolled</span>
          <?php else: ?>
            <span><?= $enr ?> student<?= $enr === 1 ? '' : 's' ?> enrolled</span>
          <?php endif; ?>
        </div>
        <a class="epx-go" href="<?= base_url('admin/enrollments/create?class_id=' . (int) $c['id']) ?>"><i class="ri-user-add-line"></i> Enroll students</a>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="epx-empty epx-glass" data-none hidden><i class="ri-search-line"></i>No classes match.</div>
  <?php endif; ?>
 </div>
</div>

<script>
(function () {
  const q = document.getElementById('epxQ'); if (!q) return;
  q.addEventListener('input', () => {
    const s = q.value.trim().toLowerCase(); let shown = 0;
    document.querySelectorAll('.epx [data-card]').forEach(c => { c.hidden = !!s && !(c.dataset.q || '').includes(s); if (!c.hidden) shown++; });
    const n = document.querySelector('.epx [data-none]'); if (n) n.hidden = shown > 0;
  });
})();
</script>
<?= $this->endSection() ?>
