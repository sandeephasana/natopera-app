<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;color:var(--text-primary);}

/* Day selector strip */
.day-strip{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;}
.day-btn{padding:10px 18px;border-radius:12px;font-size:15px;font-weight:700;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-body);cursor:pointer;text-decoration:none;transition:all .15s;}
.day-btn:hover{border-color:var(--color-info);color:var(--color-info);}
.day-btn.active{background:linear-gradient(135deg,#0284c7,#38bdf8);border-color:transparent;color:#fff;}

/* Studio availability grid */
.studio-block{background:var(--bg-card);border-radius:20px;border:1px solid var(--border-color);box-shadow:var(--shadow-card);overflow:hidden;margin-bottom:16px;}
.studio-hd{padding:14px 20px;display:flex;align-items:center;gap:10px;border-bottom:1px solid var(--border-2);}
.studio-hd-title{font-size:16px;font-weight:800;color:var(--text-primary);margin:0;}

/* Timeline */
.timeline-wrap{overflow-x:auto;padding:14px 18px 18px;}
.timeline{position:relative;height:60px;min-width:700px;}
.tl-hour-labels{display:flex;justify-content:space-between;margin-bottom:6px;}
.tl-hour-lbl{font-size:12px;color:var(--text-secondary);font-weight:700;white-space:nowrap;}
.tl-track{position:relative;height:36px;background:var(--bg-card-2);border-radius:8px;overflow:hidden;}
.tl-slot{position:absolute;top:4px;bottom:4px;border-radius:6px;display:flex;align-items:center;padding:0 8px;font-size:12px;font-weight:700;white-space:nowrap;overflow:hidden;cursor:default;}
.tl-slot.active{background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;}
.tl-slot.pending{background:#fde68a;color:#92400e;border:1px dashed #d97706;}

/* Free blocks */
.free-tag{display:inline-block;background:var(--bg-success);color:var(--text-success);border-radius:6px;padding:3px 10px;font-size:13px;font-weight:700;margin:2px;}
/* Location rental status (nato_locations.status): Active = available for rental, Inactive = not available */
.avail-tag{display:inline-flex;align-items:center;gap:5px;background:var(--bg-success);color:var(--text-success);border-radius:8px;padding:3px 10px;font-size:13px;font-weight:700;white-space:nowrap;}
.unavail-tag{display:inline-flex;align-items:center;gap:5px;background:var(--bg-danger);color:var(--text-danger);border-radius:8px;padding:3px 10px;font-size:13px;font-weight:700;white-space:nowrap;}
.studio-block.unavailable{border-style:dashed;background:var(--bg-card-2);}
.studio-block.unavailable .studio-hd-title{color:var(--text-secondary);}
.busy-tag{display:inline-block;background:var(--bg-info);color:var(--color-info);border-radius:6px;padding:3px 10px;font-size:13px;font-weight:700;margin:2px;}
/* Occupancy categories (what actually holds the studio at that time) */
.occ-tag{display:inline-flex;align-items:center;border-radius:6px;padding:3px 10px;font-size:13px;font-weight:700;white-space:nowrap;flex-shrink:0;}
.occ-class{background:var(--accent-light);color:var(--accent-text);}
.occ-rental{background:var(--bg-info);color:var(--color-info);}
.occ-event{background:var(--bg-warning);color:var(--text-warning);}
.occ-available{background:var(--bg-success);color:var(--text-success);}
.tl-slot.class{background:var(--accent-grad);color:#fff;}
.tl-slot.event{background:#fcd34d;color:#78350f;}
.day-date{font-size:14px;font-weight:700;color:var(--text-secondary);margin-left:8px;}
.day-note{font-size:14px;color:var(--text-secondary);margin:0 0 16px;}

.slot-detail{padding:10px 18px;border-top:1px solid var(--border-2);}
.slot-row{display:flex;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid var(--border-2);font-size:14px;}
.slot-row:last-child{border-bottom:none;}

@media (max-width: 768px) {
  .wrapper,
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 0 !important;
  }
  .page-container {
    padding: 0 !important;
  }
  .pg {
    padding: 16px 12px 40px;
  }
  .day-btn {
    padding: 8px 14px !important;
    font-size: 14px !important;
    flex: 1;
    text-align: center;
    min-width: 90px;
  }
  .studio-hd {
    padding: 12px 14px !important;
  }
  .timeline-wrap {
    padding: 12px 14px 14px !important;
  }
  .slot-detail {
    padding: 8px 14px !important;
  }
}

@media (max-width: 500px) {
  .slot-row {
    flex-direction: column;
    align-items: flex-start;
    gap: 6px !important;
    padding: 10px 0 !important;
  }
  .slot-row > div {
    width: 100% !important;
  }
  .slot-row > span {
    align-self: flex-start;
  }
}
</style>

<div class="pg">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <a href="<?= base_url('admin/rental-schedules') ?>" style="font-size:15px;color:var(--color-info);font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:4px;margin-bottom:6px;">
        <i class="ri-arrow-left-line"></i> Schedules
      </a>
      <h2 style="font-size:26px;font-weight:900;color:var(--text-primary);margin:0 0 3px;">Studio Availability</h2>
      <p style="font-size:15px;color:var(--text-secondary);margin:0;">See which studios are free and when</p>
    </div>
  </div>

  <!-- Day selector -->
  <?php $days = [0=>'Sunday',1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday']; ?>
  <div class="day-strip">
    <?php foreach($days as $d=>$name): ?>
    <a href="?day=<?= $d ?>&filter=<?= esc($filter) ?>" class="day-btn <?= $d===$day?'active':'' ?>"><?= $name ?></a>
    <?php endforeach; ?>
  </div>

  <!-- Rental-availability filter (location status: Active = available for rental) -->
  <?php $filters = ['all' => 'All', 'available' => 'Available for Rental', 'unavailable' => 'Not Available for Rental']; ?>
  <div class="day-strip" style="margin-top:-8px;" data-filter-strip>
    <?php foreach($filters as $key=>$label): ?>
    <a href="?day=<?= $day ?>&filter=<?= $key ?>" class="day-btn <?= $key===$filter?'active':'' ?>" data-filter="<?= $key ?>"><?= $label ?> (<?= (int) ($counts[$key] ?? 0) ?>)</a>
    <?php endforeach; ?>
  </div>

  <h3 style="font-size:18px;font-weight:800;color:var(--text-primary);margin:0 0 4px;">
    <i class="ri-calendar-check-line" style="color:var(--color-info);"></i> <?= $days[$day] ?>
    <span class="day-date" data-date="<?= esc($date) ?>"><?= date('D, M j, Y', strtotime($date)) ?></span>
  </h3>
  <p class="day-note">Occupancy for <?= $date === date('Y-m-d') ? 'today' : 'the coming ' . $days[$day] ?> — school classes, rental bookings and events on that date, from the school's own scheduling data.</p>

  <?php
    // Operating window drawn on the bar and used for the "Available" gaps (controller: AVAIL_DAY_START/END)
    $mins     = fn($t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
    $dayStart = $mins($window[0] ?? '06:00');
    $dayEnd   = $mins($window[1] ?? '22:00');
    $range    = $dayEnd - $dayStart;
    $fmt      = fn($time) => date('g:i A', strtotime($time));
    $unassigned = $grid[0] ?? null;   // bookings with no studio assigned (location_id NULL)
  ?>

  <?php if(empty($locations)): ?>
    <div style="background:var(--bg-card);border-radius:20px;border:2px dashed var(--border-color);padding:50px;text-align:center;color:var(--text-secondary);">
      <i class="ri-map-pin-line" style="font-size:38px;display:block;margin-bottom:10px;color:var(--text-faint);"></i>
      <p style="font-size:16px;font-weight:600;margin:0 0 6px;color:var(--text-primary);"><?= $filter === 'all' ? 'No studios yet' : 'No studios match this filter' ?></p>
      <p style="font-size:15px;margin:0;"><?= $filter === 'all' ? 'Add locations under Settings → Locations to offer them for rental.' : 'Try "All" to see every studio.' ?></p>
    </div>
  <?php endif; ?>

  <?php foreach($locations as $l): ?>
    <?php
      $locId = (int) $l['id']; $avail = !empty($l['rental_available']);
      $occ   = $occupancy[$locId] ?? ['occupied' => [], 'timeline' => []];
      $rows  = $avail ? $occ['timeline'] : $occ['occupied'];   // an inactive studio lists its occupants but is never "Available"
    ?>
    <div class="studio-block <?= $avail ? '' : 'unavailable' ?>" data-location="<?= $locId ?>" data-rental="<?= $avail ? 'available' : 'unavailable' ?>" data-lanes="<?= max(1, (int) ($occ['lanes'] ?? 1)) ?>">
      <div class="studio-hd">
        <i class="ri-home-office-line" style="color:<?= $avail ? 'var(--color-info)' : 'var(--text-faint)' ?>;font-size:20px;"></i>
        <h6 class="studio-hd-title"><?= esc($l['name']) ?></h6>
        <?php if($avail): ?>
          <span class="avail-tag"><i class="ri-checkbox-circle-line"></i> Available for rental</span>
        <?php else: ?>
          <span class="unavail-tag"><i class="ri-forbid-line"></i> Not available for rental</span>
        <?php endif; ?>
        <span style="margin-left:auto;<?= $occ['occupied'] ? 'background:var(--bg-info);color:var(--color-info);' : 'background:var(--bg-card-2);color:var(--text-secondary);' ?>border-radius:8px;padding:3px 10px;font-size:13px;font-weight:700;">
          <?= count($occ['occupied']) ?> occupied period<?= count($occ['occupied'])!=1?'s':'' ?>
        </span>
      </div>

      <?php if($occ['occupied']): ?>
      <!-- Timeline visualization: every occupant (school class / rental booking / event) on the operating window -->
      <div class="timeline-wrap">
        <div class="tl-hour-labels">
          <?php for($h=6;$h<=22;$h+=2): ?>
            <span class="tl-hour-lbl"><?= date('ga',mktime($h,0,0)) ?></span>
          <?php endfor; ?>
        </div>
        <?php $laneCount = max(1, (int) ($occ['lanes'] ?? 1)); $laneH = 36; $laneGap = 4; ?>
        <div class="tl-track" style="height:<?= $laneCount * $laneH + ($laneCount - 1) * $laneGap ?>px;">
          <?php foreach($occ['occupied'] as $o): ?>
            <?php
              $sMin  = max($mins($o['start']), $dayStart);
              $eMin  = min($mins($o['end']),   $dayEnd);
              if($eMin <= $sMin) continue;
              $left  = round(($sMin - $dayStart) / $range * 100, 2);
              $width = round(($eMin - $sMin)      / $range * 100, 2);
              if($width < 1) continue;
              // A hidden status (another affiliate's, masked to null above) must not itself leak a signal — it gets
              // the same calm/neutral style as "active" ('Booked' elsewhere in this app does too), never the
              // yellow "pending" alarm, which would tell a sibling their rival's request is still unconfirmed.
              $cls   = $o['category'] === 'rental' ? (in_array($o['status'], [null, 'active', 'approved'], true) ? 'active' : 'pending') : $o['category'];
              $top   = 4 + ((int) ($o['lane'] ?? 0)) * ($laneH + $laneGap);
            ?>
            <div class="tl-slot <?= $cls ?>"
                 style="left:<?= $left ?>%;width:<?= $width ?>%;top:<?= $top ?>px;bottom:auto;height:<?= $laneH - 8 ?>px;"
                 title="<?= esc($o['label']) ?><?= $o['detail'] !== '' ? ' — ' . esc($o['detail']) : '' ?> · <?= $fmt($o['start']) ?> to <?= $fmt($o['end']) ?>">
              <?= esc($o['detail'] !== '' ? $o['detail'] : $o['label']) ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Occupied / available ranges for the day -->
      <?php foreach($rows as $row): ?>
      <div class="slot-detail">
        <div class="slot-row" data-occ="<?= $row['category'] ?>" data-start="<?= $row['start'] ?>" data-end="<?= $row['end'] ?>">
          <div style="width:150px;flex-shrink:0;font-weight:800;color:var(--text-primary);"><?= $fmt($row['start']) ?> – <?= $fmt($row['end']) ?></div>
          <span class="occ-tag occ-<?= $row['category'] ?>"><?= $row['label'] ?></span>
          <div style="flex:1;font-size:14px;font-weight:700;color:<?= $row['category'] === 'rental' ? 'var(--color-info)' : 'var(--text-body)' ?>;"><?= esc($row['detail']) ?></div>
          <?php if(!empty($row['status'])): ?>
          <span style="<?= in_array($row['status'],['active','approved'],true)?'background:var(--bg-info);color:var(--color-info);':'background:var(--bg-warning);color:var(--text-warning);' ?>border-radius:6px;padding:2px 8px;font-size:12px;font-weight:700;">
            <?= ucfirst(str_replace('_',' ',$row['status'])) ?>
          </span>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if(!$avail): ?>
      <div class="slot-detail" style="font-size:14px;color:var(--text-secondary);">This studio is inactive in Settings → Locations, so it cannot be booked. Reactivate it to offer it for rental.</div>
      <?php endif; ?>
      <?php elseif($avail): ?>
      <div class="slot-detail"><span class="free-tag" data-free-all-day><i class="ri-checkbox-circle-line"></i> Free all day</span></div>
      <?php else: ?>
      <div class="slot-detail" style="font-size:14px;color:var(--text-secondary);">This studio is inactive in Settings → Locations, so it cannot be booked. Reactivate it to offer it for rental.</div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <!-- Bookings that carry no studio (location not assigned) -->
  <?php if($unassigned && $filter !== 'unavailable'): ?>
    <div class="studio-block" data-location="0">
      <div class="studio-hd">
        <i class="ri-question-line" style="color:var(--text-faint);font-size:20px;"></i>
        <h6 class="studio-hd-title">No studio assigned</h6>
        <span style="margin-left:auto;background:var(--bg-info);color:var(--color-info);border-radius:8px;padding:3px 10px;font-size:13px;font-weight:700;">
          <?= count($unassigned['slots'] ?? []) ?> booking<?= count($unassigned['slots']??[])!=1?'s':'' ?> on <?= $days[$day] ?>
        </span>
      </div>
      <?php foreach(($unassigned['slots']??[]) as $slot): ?>
      <div class="slot-detail">
        <div class="slot-row">
          <div style="width:110px;flex-shrink:0;font-weight:800;color:var(--text-primary);"><?= $fmt($slot['start_time']) ?> – <?= $fmt($slot['end_time']) ?></div>
          <div style="flex:1;font-weight:700;color:var(--color-info);"><?= esc($slot['affiliate_name']??'—') ?></div>
          <?php if(!empty($slot['label'])): ?><div style="font-size:14px;color:var(--text-secondary);"><?= esc($slot['label']) ?></div><?php endif; ?>
          <?php if(!empty($slot['status'])): ?>
          <span style="<?= in_array($slot['status'],['active','approved'],true)?'background:var(--bg-info);color:var(--color-info);':'background:var(--bg-warning);color:var(--text-warning);' ?>border-radius:6px;padding:2px 8px;font-size:12px;font-weight:700;">
            <?= ucfirst(str_replace('_',' ',$slot['status'])) ?>
          </span>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <div class="slot-detail" style="font-size:13px;color:var(--text-faint);">No studio yet assigned to these sessions — they are not counted against any studio above.</div>
    </div>
  <?php endif; ?>

</div>
<?= $this->endSection() ?>
