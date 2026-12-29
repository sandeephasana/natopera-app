<?php
/**
 * Section 9 — Mini calendar (V2.2.000).
 */
$first     = strtotime(date('Y-m-01'));
$daysIn    = (int) date('t');
$startDow  = (int) date('w', $first);      // 0 = Sun
$today     = (int) date('j');
$eventDays = [];
foreach ($events as $e) {
    if (!empty($e['event_date']) && date('Y-m', strtotime($e['event_date'])) === date('Y-m')) {
        $eventDays[(int) date('j', strtotime($e['event_date']))] = $e['name'];
    }
}
?>
<div class="cc-cal-container">
  <div class="cc-cal-header">
    <i class="ri-calendar-event-fill" style="color:var(--accent);"></i> <?= date('F Y') ?>
  </div>
  <div class="cc-cal-table">
    <div class="cc-cal-weekdays">
      <span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span>
    </div>
    <div class="cc-cal-days">
      <?php for ($i = 0; $i < $startDow; $i++): ?><span class="cc-cal-empty"></span><?php endfor; ?>
      <?php for ($d = 1; $d <= $daysIn; $d++):
        $isToday = $d === $today;
        $hasEvt  = isset($eventDays[$d]);
      ?>
        <span class="cc-cal-day<?= $isToday ? ' is-today' : '' ?><?= $hasEvt ? ' has-event' : '' ?>"<?= $hasEvt ? ' title="' . esc($eventDays[$d], 'attr') . '"' : '' ?>>
          <?= $d ?>
        </span>
      <?php endfor; ?>
    </div>
  </div>
</div>

<div class="cc-section-subtitle"><i class="ri-calendar-todo-line"></i> UPCOMING EVENTS</div>
<?php if (empty($events)): ?>
  <div class="cc-empty-state cc-empty-sm">
    <div class="cc-empty-icon t-purple"><i class="ri-calendar-event-line"></i></div>
    <div class="cc-empty-title">No Upcoming Events</div>
  </div>
<?php else: foreach (array_slice($events, 0, 4) as $e): ?>
  <div class="cc-event-card">
    <div class="cc-event-icon t-purple"><i class="ri-mic-2-line"></i></div>
    <div class="cc-event-info">
      <div class="cc-event-name"><?= esc($e['name']) ?></div>
      <div class="cc-event-sub"><?= !empty($e['venue']) ? esc($e['venue']) : ucfirst((string) ($e['type'] ?? 'event')) ?></div>
    </div>
    <div class="cc-event-date"><?= !empty($e['event_date']) ? date('M j', strtotime($e['event_date'])) : 'TBD' ?></div>
  </div>
<?php endforeach; endif; ?>
