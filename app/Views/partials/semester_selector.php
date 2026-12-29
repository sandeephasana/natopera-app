<?php
/**
 * Shared semester selector (V3.2.000).
 *
 * One markup source for every semester-aware screen — Dashboard, Invoices,
 * Payments and the Reports & Analytics Center. Pair it with
 * partials/finance_semester.php for the AJAX refresh behaviour.
 *
 * @var array    $semesters           rows from SemesterService::selectorOptions()
 * @var int|null $selectedSemesterId  null = "All Semesters"
 * @var bool     $disabled            true for modules with no academic-term dimension
 * @var string   $note                explanation shown when $disabled
 */
$semesters          = $semesters          ?? [];
$selectedSemesterId = $selectedSemesterId ?? null;
$disabled           = $disabled           ?? false;
$note               = $note               ?? '';

static $fcCssDone = false;
if (!$fcCssDone): $fcCssDone = true; ?>
<style>
.fc-bar { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:18px; }
.fc-sem { display:inline-flex; align-items:center; gap:8px; }
.fc-sem label { font-size:12.5px; font-weight:800; color:var(--text-secondary); text-transform:uppercase; letter-spacing:.6px; }
.fc-sem select { background:var(--bg-field); border:1px solid var(--border-field); color:var(--text-primary);
  font-family:inherit; font-size:15px; font-weight:700; border-radius:12px; padding:9px 13px; cursor:pointer;
  outline:none; max-width:280px; transition:border-color .2s, box-shadow .2s; }
.fc-sem select:focus-visible { border-color:var(--border-focus); box-shadow:0 0 0 3px rgba(14, 165, 233,.14); }
.fc-sem select:disabled { opacity:.55; cursor:not-allowed; }
.fc-note { font-size:13.5px; font-weight:600; color:var(--text-secondary); display:inline-flex; align-items:center; gap:6px; }
.fc-loading { opacity:.45; pointer-events:none; transition:opacity .15s; }
@media(max-width:640px){ .fc-sem select { flex:1; max-width:none; } }
</style>
<?php endif; ?>

<div class="fc-bar">
  <div class="fc-sem">
    <label for="fcSemester"><i class="ri-calendar-2-line" aria-hidden="true"></i> Semester</label>
    <select id="fcSemester" aria-label="Filter this report by semester" <?= $disabled ? 'disabled' : '' ?>>
      <option value="all" <?= $selectedSemesterId === null ? 'selected' : '' ?>>All Semesters</option>
      <?php foreach ($semesters as $sem): ?>
        <option value="<?= (int) $sem['id'] ?>" <?= $selectedSemesterId === (int) $sem['id'] ? 'selected' : '' ?>><?= esc($sem['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php if ($disabled && $note !== ''): ?>
    <span class="fc-note"><i class="ri-information-line" aria-hidden="true"></i> <?= esc($note) ?></span>
  <?php endif; ?>
</div>
