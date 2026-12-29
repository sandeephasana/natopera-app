<?php
/**
 * Reusable chronological timeline (V3.0.001).
 *
 * Extracted out of admin/students/view.php so Student 360, Invoice Details and
 * the Payment popup all render history identically. Styles are emitted once per
 * request via a static guard, so including this partial many times on one page
 * cannot duplicate the CSS.
 *
 * @var array $items  rows of ['ts','icon','color','title','detail','actor','amount','status']
 *                    — the shape produced by StudentProfileModel::timeline()
 *                    and App\Services\InvoiceTimelineService::forInvoice().
 * @var string|null $emptyText
 */
$items     = $items     ?? [];
$emptyText = $emptyText ?? 'No activity yet.';

static $tlCssDone = false;
if (!$tlCssDone): $tlCssDone = true; ?>
<style>
.tl-item{position:relative;padding:0 0 16px 26px;border-left:2px solid var(--border-2,#eef3f6);margin-left:7px;}
.tl-item:last-child{border-left-color:transparent;padding-bottom:0;}
.tl-dot{position:absolute;left:-9px;top:0;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;box-shadow:0 0 0 3px var(--bg-card,#fff);}
.tl-head{display:flex;align-items:baseline;gap:8px;flex-wrap:wrap;}
.tl-title{font-size:14.5px;font-weight:700;line-height:1.3;color:var(--text-primary,#111111);}
.tl-amt{font-size:14px;font-weight:800;color:var(--text-primary,#111111);}
.tl-badge{border-radius:6px;padding:1px 7px;font-size:11.5px;font-weight:800;text-transform:capitalize;}
.tl-badge.s-completed{background:var(--bg-success,#d1fae5);color:var(--text-success,#065f46);}
.tl-badge.s-pending{background:var(--bg-warning,#fef3c7);color:var(--text-warning,#92400e);}
.tl-badge.s-rejected{background:var(--bg-danger,#fee2e2);color:var(--text-danger,#b91c1c);}
.tl-time{font-size:12.5px;color:var(--text-secondary,#9099b0);margin-top:2px;}
.tl-detail{font-size:13.5px;color:var(--text-body,#4b5563);margin-top:2px;line-height:1.45;}
</style>
<?php endif; ?>

<?php if (empty($items)): ?>
  <div class="ds-empty"><?= esc($emptyText) ?></div>
<?php else: ?>
  <div class="tl" role="list">
    <?php foreach ($items as $it): ?>
      <div class="tl-item" role="listitem">
        <span class="tl-dot" style="background:<?= esc($it['color'] ?? '#000', 'attr') ?>;" aria-hidden="true">
          <i class="<?= esc($it['icon'] ?? 'ri-history-line', 'attr') ?>"></i>
        </span>
        <div class="tl-head">
          <span class="tl-title"><?= esc($it['title'] ?? '') ?></span>
          <?php if (isset($it['amount']) && $it['amount'] !== null): ?>
            <span class="tl-amt">$<?= number_format((float) $it['amount'], 2) ?></span>
          <?php endif; ?>
          <?php if (!empty($it['status'])): ?>
            <span class="tl-badge s-<?= esc($it['status'], 'attr') ?>"><?= esc($it['status']) ?></span>
          <?php endif; ?>
        </div>
        <div class="tl-time">
          <?= !empty($it['ts']) ? esc(date('d M Y, g:i A', strtotime((string) $it['ts']))) : '' ?>
          <?php if (!empty($it['actor'])): ?> · by <?= esc($it['actor']) ?><?php endif; ?>
        </div>
        <?php if (!empty($it['detail'])): ?>
          <div class="tl-detail"><?= esc($it['detail']) ?></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
