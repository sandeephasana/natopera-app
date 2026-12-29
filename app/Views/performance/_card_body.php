<?php
/**
 * One report card's sheet — E013.5.
 *
 * Extracted from performance/report_card.php so the single-student card and the
 * bulk PDF render the SAME document. Two copies of this markup would be free to
 * drift, and a parent's copy of a report card looking different from the
 * school's copy of the same card is the kind of difference nobody catches until
 * it matters.
 *
 * Expects one card array from PerformanceModel::card()/cards():
 *   student, classes, financials, attendance_pct, payment_score, latest,
 *   reviews, trend, criteria, goals, achievements
 *
 * Colours here are literal on purpose: this renders into a standalone print /
 * .xls document that never loads the app's stylesheets, so a design-system
 * token would resolve to nothing. Same reason admin/reports/_export.php does it.
 */
$s     = $card['student'] ?? [];
$lat   = $card['latest'] ?? null;
$scale = $lat['scale'] ?? 5;
$classes      = $card['classes'] ?? [];
$financials   = $card['financials'] ?? ['due' => 0];
$attendance_pct = $card['attendance_pct'] ?? null;
$payment_score  = $card['payment_score'] ?? null;
$trend        = $card['trend'] ?? [];
$criteria     = $card['criteria'] ?? [];
$goals        = $card['goals'] ?? [];
$achievements = $card['achievements'] ?? [];
$money = fn ($n) => '$' . number_format((float) $n, 0);
$name  = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''));
?>
<div class="sheet">
  <div class="hd">
    <div>
      <div style="font-size:14px;font-weight:800;letter-spacing:1px;opacity:.85;text-transform:uppercase;"><?= esc($s['school_name'] ?? 'NATOPERA') ?></div>
      <h1>Performance Report Card</h1>
      <div class="sub"><?= esc($name) ?> · <?= esc($s['uid'] ?? '') ?><?= $lat ? ' · ' . esc($lat['period_label']) : '' ?></div>
    </div>
    <div class="score-badge">
      <div class="n"><?= $lat ? (int) round($lat['overall_pct']) . '%' : '—' ?></div>
      <div class="l">Overall</div>
    </div>
  </div>
  <div class="bd">

    <div class="meta">
      <div class="m"><div class="v" style="color:<?= $attendance_pct === null ? '#000' : '#059669' ?>;"><?= $attendance_pct === null ? '—' : $attendance_pct . '%' ?></div><div class="k">Attendance</div></div>
      <div class="m"><div class="v" style="color:<?= $payment_score === null ? '#000' : '#0284c7' ?>;"><?= $payment_score === null ? '—' : $payment_score . '%' ?></div><div class="k">On-Time Payments</div></div>
      <div class="m"><div class="v" style="color:#0369a1;"><?= $lat ? (int) round($lat['overall_pct']) . '%' : '—' ?></div><div class="k">Performance</div></div>
      <div class="m"><div class="v" style="color:<?= ($financials['due'] ?? 0) > 0 ? '#ef4444' : '#059669' ?>;"><?= $money($financials['due'] ?? 0) ?></div><div class="k">Fees Due</div></div>
    </div>

    <div class="sec">
      <h3>Student &amp; Class</h3>
      <table class="idtbl">
        <tr><td>Student</td><td><?= esc($name) ?></td></tr>
        <tr><td>Student ID</td><td><?= esc($s['uid'] ?? '—') ?></td></tr>
        <tr><td>Classes</td><td><?= $classes ? esc(implode(', ', array_column($classes, 'class_name'))) : '—' ?></td></tr>
        <?php if (!empty($classes[0]['teacher_name'])): ?><tr><td>Teacher</td><td><?= esc($classes[0]['teacher_name']) ?></td></tr><?php endif; ?>
      </table>
    </div>

    <?php if ($lat && !empty($lat['scores'])): ?>
    <div class="sec">
      <h3>Performance Ratings <span style="font-weight:700;color:#000;font-size:13px;">(scale 1–<?= (int) $scale ?>)</span></h3>
      <?php foreach ($criteria as $k => $label): if (!isset($lat['scores'][$k])) continue; $v = $lat['scores'][$k]; ?>
        <div class="crit">
          <span class="cl"><?= esc($label) ?></span>
          <span class="bar"><span style="width:<?= (int) round($v / $scale * 100) ?>%;"></span></span>
          <span class="sc"><?= rtrim(rtrim(number_format($v, 1), '0'), '.') ?>/<?= (int) $scale ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($lat && !empty($lat['strengths'])): ?>
    <div class="sec"><h3>Strengths</h3><div class="txt"><?= nl2br(esc($lat['strengths'])) ?></div></div>
    <?php endif; ?>
    <?php if ($lat && !empty($lat['improvements'])): ?>
    <div class="sec"><h3>Areas for Improvement</h3><div class="txt"><?= nl2br(esc($lat['improvements'])) ?></div></div>
    <?php endif; ?>
    <?php if ($lat && !empty($lat['comments'])): ?>
    <div class="sec"><h3>Teacher Comments</h3><div class="txt"><?= nl2br(esc($lat['comments'])) ?></div><div style="font-size:13px;color:#000;margin-top:6px;">— <?= esc($lat['author_name'] ?: 'Teacher') ?></div></div>
    <?php endif; ?>

    <?php if (count($trend) > 1): ?>
    <div class="sec">
      <h3>Progress Summary</h3>
      <div style="display:flex;align-items:flex-end;gap:12px;height:120px;">
        <?php $mx = max(1, max(array_map(fn ($t) => (float) $t['overall_pct'], $trend))); foreach ($trend as $t): ?>
          <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;justify-content:flex-end;height:100%;">
            <div style="font-size:13px;font-weight:800;color:#0369a1;"><?= (int) round($t['overall_pct']) ?>%</div>
            <div style="width:100%;max-width:46px;border-radius:7px 7px 0 0;background:linear-gradient(180deg,#38bdf8,#0ea5e9);height:<?= (int) round($t['overall_pct'] / $mx * 86) ?>px;"></div>
            <div style="font-size:12px;color:#000;font-weight:700;"><?= esc($t['period_label'] ?: date('M', strtotime($t['created_at']))) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!$lat): ?>
      <div class="txt" style="text-align:center;color:#000;">No performance review has been recorded yet.</div>
    <?php endif; ?>

    <?php if (!empty($goals)): ?>
    <div class="sec">
      <h3>Goals</h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;">
        <?php foreach ($goals as $g):
          $gCol = match ($g['status']) { 'achieved' => '#059669', 'dropped' => '#9ca3af', default => '#d97706' };
          $gIco = match ($g['status']) { 'achieved' => 'ri-checkbox-circle-line', 'dropped' => 'ri-close-circle-line', default => 'ri-flag-line' };
        ?>
        <div style="background:#f6f9fc;border:1px solid #f0f1f3;border-radius:10px;padding:11px 13px;">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
            <i class="<?= $gIco ?>" style="color:<?= $gCol ?>;font-size:17px;"></i>
            <span style="font-size:14px;font-weight:800;color:#111111;"><?= esc($g['title']) ?></span>
          </div>
          <?php if (!empty($g['description'])): ?>
            <div style="font-size:13px;color:#000;margin-bottom:4px;"><?= esc($g['description']) ?></div>
          <?php endif; ?>
          <div style="font-size:12px;color:#9ca3af;">
            <?php if (!empty($g['target_date'])): ?>Due <?= date('M j, Y', strtotime($g['target_date'])) ?><?php endif; ?>
            <?php if ($g['status'] === 'achieved' && !empty($g['achieved_at'])): ?> · Achieved <?= date('M j', strtotime($g['achieved_at'])) ?><?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($achievements)): ?>
    <div class="sec">
      <h3>Achievements</h3>
      <div style="display:flex;flex-wrap:wrap;gap:12px;">
        <?php foreach ($achievements as $a): ?>
        <div style="display:flex;align-items:center;gap:10px;background:#f6f9fc;border:1px solid #f0f1f3;border-radius:12px;padding:10px 14px;min-width:200px;">
          <div style="width:38px;height:38px;border-radius:50%;background:<?= esc($a['badge_color']) ?>22;color:<?= esc($a['badge_color']) ?>;display:flex;align-items:center;justify-content:center;font-size:21px;flex-shrink:0;">
            <i class="<?= esc($a['badge_icon']) ?>"></i>
          </div>
          <div>
            <div style="font-size:14px;font-weight:800;color:#111111;"><?= esc($a['title']) ?></div>
            <?php if (!empty($a['description'])): ?><div style="font-size:13px;color:#000;"><?= esc($a['description']) ?></div><?php endif; ?>
            <div style="font-size:12px;color:#9ca3af;margin-top:2px;"><?= date('M j, Y', strtotime($a['awarded_date'])) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <div class="foot"><span>Generated <?= date('d M Y, g:i A') ?></span><span><?= esc($s['school_name'] ?? 'NATOPERA') ?></span></div>
</div>
