<?php
/**
 * V5.9.000 — Collection Rate card body, rendered on page load AND by the
 * semester-switch AJAX refresh (it used to stay on the old semester's value).
 * Rate = InvoiceModel::getStats collection_rate (payments received ÷ billed);
 * "of $X billed" = the same total_billed. $short = compact money formatter.
 */
$short = $short ?? static function ($n) {
    $n = (float) $n;
    return $n >= 1000000 ? '$' . round($n / 1000000, 1) . 'M' : ($n >= 1000 ? '$' . round($n / 1000) . 'K' : '$' . number_format($n, 0));
};
?>
<div class="cc-rate-top">
  <span class="cc-rate-v"><?= $collectionRate === null ? '—' : $collectionRate . '%' ?></span>
  <span class="cc-rate-l"><?= $short((float) $payRaw['paid']) ?> of <?= $short((float) $collectionBilled) ?> billed</span>
</div>
<div class="cc-rate-trk"><span class="cc-rate-fill" style="width:<?= max(2, (int) ($collectionRate ?? 0)) ?>%"></span></div>
