<?php
/**
 * Section 7 — Activity Feed (V2.2.000).
 */
$meta = static function (string $action): array {
    foreach ([
        'student'    => ['ri-user-add-line',        'purple'],
        'payment'    => ['ri-secure-payment-line',  'green'],
        'invoice'    => ['ri-bill-line',            'amber'],
        'attendance' => ['ri-calendar-check-line',  'blue'],
        'product'    => ['ri-shopping-bag-3-line',  'teal'],
        'class'      => ['ri-presentation-line',    'blue'],
        'semester'   => ['ri-calendar-2-line',      'purple'],
        'event'      => ['ri-mic-2-line',           'pink'],
        'message'    => ['ri-message-3-line',       'teal'],
        'broadcast'  => ['ri-megaphone-line',       'pink'],
        'login'      => ['ri-login-circle-line',    'muted'],
        'certificate'=> ['ri-award-line',           'amber'],
    ] as $needle => $m) {
        if (str_contains($action, $needle)) {
            return $m;
        }
    }
    return ['ri-pulse-line', 'muted'];
};
$ago = static function (?string $ts): string {
    if (!$ts) { return ''; }
    $d = time() - strtotime($ts);
    if ($d < 60)    { return 'just now'; }
    if ($d < 3600)  { return floor($d / 60) . 'm ago'; }
    if ($d < 86400) { return floor($d / 3600) . 'h ago'; }
    if ($d < 604800){ return floor($d / 86400) . 'd ago'; }
    return date('M j', strtotime($ts));
};
?>
<?php if (empty($activityFeed)): ?>
  <div class="cc-empty-state">
    <div class="cc-empty-icon t-blue"><i class="ri-pulse-line"></i></div>
    <div class="cc-empty-title">No Recent Activity</div>
    <div class="cc-empty-sub">New actions and updates will appear here live.</div>
  </div>
<?php else: ?>
  <div class="cc-feed-list">
    <?php foreach ($activityFeed as $a):
      [$icon, $tone] = $meta((string) ($a['action'] ?? ''));
      $label = ucwords(str_replace('_', ' ', (string) ($a['action'] ?? 'activity')));
    ?>
      <div class="cc-feed-card">
        <div class="cc-feed-avatar t-<?= $tone ?>"><i class="<?= $icon ?>"></i></div>
        <div class="cc-feed-content">
          <div class="cc-feed-header">
            <span class="cc-feed-title"><?= esc($label) ?></span>
            <span class="cc-feed-time"><?= esc($ago($a['created_at'] ?? null)) ?></span>
          </div>
          <div class="cc-feed-desc"><?= esc($a['description'] ?: ($a['actor_name'] ?: 'System')) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
