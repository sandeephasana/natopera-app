<?php
/** Maps a unit status onto an existing ds-badge variant. $s = status */
$map = [
  'available'   => ['ds-badge-active',   'Available'],
  'reserved'    => ['ds-badge-pending',  'Reserved'],
  'issued'      => ['ds-badge-info',     'Issued'],
  'returned'    => ['ds-badge-paid',     'Returned'],
  'maintenance' => ['ds-badge-pending',  'Maintenance'],
  'damaged'     => ['ds-badge-overdue',  'Damaged'],
  'lost'        => ['ds-badge-overdue',  'Lost'],
  'retired'     => ['ds-badge-inactive', 'Retired'],
];
[$cls,$lbl] = $map[$s] ?? ['ds-badge', ucfirst((string)$s)];
?>
<span class="ds-badge <?= $cls ?>"><?= $lbl ?></span>
