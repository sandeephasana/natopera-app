<?php
/**
 * Single-student report card. Controller passes PerformanceModel::card()'s keys
 * spread at the top level (student, latest, classes, financials, ...) plus
 * backUrl; wrapped back into one $card array so this and the bulk PDF
 * (admin/reports/_report_cards) render the identical partial — see
 * performance/_card_body.php for why that matters.
 */
$card = [
    'student'        => $student,
    'classes'        => $classes ?? [],
    'financials'     => $financials ?? ['due' => 0],
    'attendance_pct' => $attendance_pct ?? null,
    'payment_score'  => $payment_score ?? null,
    'latest'         => $latest,
    'reviews'        => $reviews ?? [],
    'trend'          => $trend ?? [],
    'criteria'       => $criteria ?? [],
    'goals'          => $goals ?? [],
    'achievements'   => $achievements ?? [],
];
$name = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
$back = $backUrl ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Performance Report Card · <?= esc($name) ?></title>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
<?= $this->include('performance/_card_css') ?>
</head>
<body>
<div class="ds-toolbar">
  <?php if ($back): ?><a data-back href="<?= base_url($back) ?>" class="btn btn-back"><i class="ri-arrow-left-line"></i> Back</a><?php endif; ?>
  <button class="btn btn-print" onclick="window.print()"><i class="ri-printer-line"></i> Print / Save PDF</button>
</div>
<?php
  // $card is built above, not part of the controller's own data array, so
  // $this->include() (which shares the persistent view-data bag, not this
  // file's local scope) would never see it — see _report_cards.php's note.
  echo view('performance/_card_body', ['card' => $card]);
?>
</body>
</html>
