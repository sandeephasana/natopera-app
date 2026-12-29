<?php
/**
 * V5.9.603 — Studio Availability card: each school location TODAY, from the one
 * occupancy engine (RentalAvailabilityService via Dashboard::studioAvailabilityPreview()).
 * Inactive locations are shown as Not available, never as free.
 *
 * @var array $studios rows: id, name, active, classes, rentals, events, now (segment|null), next (segment|null), timeline
 */
$t = static fn (string $hm) => date('g:i A', strtotime($hm));
?>
<?php if (! $studios): ?>
  <div class="sd-empty-state">
    <div class="sd-empty-icon t-teal"><i class="ri-door-open-line"></i></div>
    <div class="sd-empty-title">No studios yet</div>
    <div class="sd-empty-sub"><a href="<?= base_url('admin/locations') ?>">Add a location</a> to see its availability here.</div>
  </div>
<?php else: ?>
  <div class="sd-studio-date">Today · <?= date('l, M j') ?></div>
  <ul class="sd-studios">
    <?php foreach ($studios as $s):
        $state = ! $s['active'] ? 'off' : ($s['now'] ? 'busy' : 'free');
    ?>
      <li class="sd-studio s-<?= $state ?>">
        <div class="sd-studio-top">
          <span class="sd-studio-name"><i class="ri-map-pin-2-line"></i> <?= esc($s['name']) ?></span>
          <span class="sd-studio-st">
            <?= $state === 'off' ? 'Not available' : ($state === 'busy' ? 'In use · ' . esc($s['now']['label']) . ' until ' . $t($s['now']['end']) : 'Free now') ?>
          </span>
        </div>
        <?php if ($s['active']): ?>
          <div class="sd-studio-bar" aria-hidden="true">
            <?php foreach ($s['timeline'] as $seg):
                $a = (strtotime($seg['start']) - strtotime('06:00')) / 60;
                $b = (strtotime($seg['end']) - strtotime('06:00')) / 60;
                if ($seg['label'] === 'Available' || $b <= $a) continue;
                $cls = $seg['label'] === 'School Class' ? 'c' : ($seg['label'] === 'Event' ? 'e' : 'r'); ?>
              <i class="sb-<?= $cls ?>" style="left:<?= round($a / 960 * 100, 2) ?>%;width:<?= round(($b - $a) / 960 * 100, 2) ?>%" title="<?= esc($seg['label'] . ' ' . $t($seg['start']) . '–' . $t($seg['end']), 'attr') ?>"></i>
            <?php endforeach; ?>
          </div>
          <div class="sd-studio-meta">
            <span><b><?= (int) $s['classes'] ?></b> class<?= $s['classes'] === 1 ? '' : 'es' ?></span>
            <span><b><?= (int) $s['rentals'] ?></b> rental<?= $s['rentals'] === 1 ? '' : 's' ?></span>
            <?php if ($s['events']): ?><span><b><?= (int) $s['events'] ?></b> event<?= $s['events'] === 1 ? '' : 's' ?></span><?php endif; ?>
            <?php if (! $s['now'] && $s['next']): ?><span class="sd-studio-next">Next: <?= esc($s['next']['label']) ?> at <?= $t($s['next']['start']) ?></span><?php endif; ?>
          </div>
        <?php else: ?>
          <div class="sd-studio-meta"><span>Location is inactive — not offered for classes or rentals.</span></div>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="sd-studio-key"><span><i class="sb-c"></i> School class</span><span><i class="sb-r"></i> Rental booking</span><span><i class="sb-e"></i> Event</span><span>6 AM – 10 PM</span></div>
<?php endif; ?>
