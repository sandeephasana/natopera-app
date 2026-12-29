<?php
/**
 * Bulk Report Cards — E013.5 §2.
 *
 * One document, one $card rendered per student via the SAME partial the
 * single-student report card uses (performance/_card_body.php) — see that
 * file's docblock for why there is only one card design, not two.
 *
 * $cards is PerformanceModel::cards()'s return: array<student_id, card array>.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= esc($title ?? 'Student Report Cards') ?> · NATOPERA</title>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
<?= $this->include('performance/_card_css') ?>
<style>
/* One card per printed page; the shared .sheet keeps its own look untouched. */
.card-page{max-width:820px;margin:0 auto 28px;}
.card-page:not(:last-child){page-break-after:always;}
</style>
</head>
<body>
<?php if (empty($pdf)): // pdf=false path is unused by BulkReportService today, kept for parity with _export.php's toggle ?>
<?php endif; ?>
<div class="ds-toolbar">
  <button class="btn btn-print" onclick="window.print()"><i class="ri-printer-line"></i> Print / Save PDF</button>
</div>
<?php if (empty($cards)): ?>
  <div style="max-width:820px;margin:0 auto;text-align:center;color:#000;padding:40px;">No students matched.</div>
<?php else: foreach ($cards as $card): ?>
  <div class="card-page">
    <?php
      // $this->include() reuses the persistent view data bag rather than the
      // calling template's own local scope, so it never sees a loop variable
      // like this one — it would render every card with an empty $card. The
      // global view() helper takes a fresh $data array per call instead.
      echo view('performance/_card_body', ['card' => $card]);
    ?>
  </div>
<?php endforeach; endif; ?>
</body>
</html>
