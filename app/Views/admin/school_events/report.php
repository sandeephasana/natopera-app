<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Event Report — one event, everything on one page: students & their costumes (buy/rent, amount,
 * paid, return), team, checklist, budget. Downloads: Excel, PDF, Print.
 */
$ev  = $r['event'];
$sm  = $r['summary'];
$id  = (int) $ev['id'];
$exp = static fn (string $f) => base_url('admin/school-events/report/' . $id . '/export/' . $f);
$money = static fn ($v) => '$' . number_format((float) $v, 2);
$fmt = static function ($v, string $type) use ($money) {
    if ($v === '' || $v === null) return '';
    if ($type === 'money') return $money($v);
    if ($type === 'date') return date('m/d/Y', strtotime((string) $v));
    return (string) $v;
};
$pill = static function (string $v): string {
    $l = strtolower($v);
    $tone = match (true) {
        in_array($l, ['paid', 'confirmed', 'done', 'free'], true), str_starts_with($l, 'returned') => 'ok',
        in_array($l, ['partially paid', 'pending', 'open', 'not returned yet', 'return requested', 'not in lineup', 'partial'], true) => 'warn',
        in_array($l, ['unpaid', 'overdue', 'cancelled', 'lost', 'damaged'], true), str_starts_with($l, 'overdue') => 'bad',
        default => 'mute',
    };
    return '<span class="rp-pill rp-' . $tone . '">' . esc($v) . '</span>';
};
$pillCols = ['status', 'pay_status', 'return_status', 'fee_status'];
$icons = ['students' => 'ri-user-star-line', 'team' => 'ri-team-line', 'checklist' => 'ri-checkbox-multiple-line', 'budget' => 'ri-money-dollar-circle-line'];
$empty = ['students' => 'No students in this event yet.', 'team' => 'No team members or organisers yet.',
          'checklist' => 'No checklist tasks yet.', 'budget' => 'No budget items yet.'];
?>
<style>
.rp{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:20px 24px 56px;color:var(--text-primary,#111111);}
.rp *{box-sizing:border-box;}
.rp-crumb{font-size:14.5px;font-weight:700;color:var(--text-secondary,#5b6172);margin-bottom:12px;display:flex;gap:6px;align-items:center;flex-wrap:wrap;}
.rp-crumb a{color:var(--text-secondary,#5b6172);text-decoration:none;}
.rp-crumb a:hover{color:#0369a1;}
.rp-card{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:16px;box-shadow:var(--shadow-card);margin-bottom:14px;}
.rp-head{padding:18px 20px;display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;}
.rp-head h1{font-size:24px;font-weight:900;margin:0 0 6px;}
.rp-head .lbl{font-size:13px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#0369a1;margin-bottom:4px;}
.rp-meta{display:flex;gap:14px;flex-wrap:wrap;font-size:15px;font-weight:600;color:var(--text-secondary,#5b6172);}
.rp-meta span{display:inline-flex;align-items:center;gap:5px;}
.rp-meta i{color:#0369a1;}
.rp-acts{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-start;}
.rp-btn{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:8px 14px;font-size:14.5px;font-weight:800;border:1.5px solid var(--border-field,#d9dde3);background:var(--bg-card,#fff);color:var(--text-primary,#111111);text-decoration:none;white-space:nowrap;}
.rp-btn:hover{border-color:#0ea5e9;color:#0369a1;}
.rp-btn.pri{background:var(--accent-grad);border-color:transparent;color:#fff;}
.rp-btn.pri:hover{color:#fff;filter:brightness(1.05);}
.rp-sum{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;margin-bottom:14px;}
.rp-tile{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e5e7eb);border-radius:14px;padding:12px 14px;}
.rp-tile .l{font-size:13px;font-weight:800;color:var(--text-secondary,#5b6172);display:flex;align-items:center;gap:6px;}
.rp-tile .l i{font-size:17px;color:#0369a1;}
.rp-tile .v{font-size:21px;font-weight:900;margin-top:4px;}
.rp-tile .s{font-size:13.5px;font-weight:600;color:var(--text-secondary,#5b6172);margin-top:2px;}
.rp-sec-hd{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 18px;border-bottom:1px solid var(--border-2,#f1f2f4);}
.rp-sec-hd h2{margin:0;font-size:17px;font-weight:900;display:flex;align-items:center;gap:8px;}
.rp-sec-hd h2 i{color:#0369a1;font-size:20px;}
.rp-sec-hd span{font-size:14px;font-weight:700;color:var(--text-secondary,#5b6172);}
.rp-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;}
table.rp-t{width:100%;border-collapse:collapse;font-variant-numeric:tabular-nums;}
table.rp-t th{background:var(--bg-card-2,#f9fafb);font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;color:var(--text-secondary,#5b6172);padding:9px 10px;text-align:left;white-space:nowrap;border-bottom:1px solid var(--border-color,#e5e7eb);}
table.rp-t td{padding:8px 10px;font-size:14.5px;border-top:1px solid var(--border-2,#f1f2f4);white-space:nowrap;}
table.rp-t tr.cont td{border-top:1px dashed var(--border-2,#f1f2f4);}
table.rp-t td.n,table.rp-t th.n{text-align:right;}
table.rp-t td.who{font-weight:800;}
table.rp-t tfoot td{font-weight:900;background:var(--bg-card-2,#f9fafb);}
.rp-sub{display:block;font-size:13px;font-weight:600;color:var(--text-secondary,#5b6172);}
.rp-pill{display:inline-block;border-radius:999px;padding:2px 9px;font-size:13px;font-weight:800;}
.rp-ok{background:#d1fae5;color:#065f46;}.rp-warn{background:#fef3c7;color:#92400e;}.rp-bad{background:#fee2e2;color:#b91c1c;}.rp-mute{background:#f3f4f6;color:#374151;}
.rp-empty{padding:22px;text-align:center;font-size:15px;color:var(--text-secondary,#5b6172);}
.rp-desc{padding:0 20px 16px;font-size:15px;color:var(--text-secondary,#5b6172);line-height:1.55;}
@media(max-width:640px){.rp{padding:14px 12px 40px;}.rp-head h1{font-size:21px;}.rp-acts{width:100%;}.rp-acts .rp-btn{flex:1;justify-content:center;}.rp-sum{grid-template-columns:1fr 1fr;}.rp-tile .v{font-size:18px;}}
</style>

<div class="rp">
  <div class="rp-crumb">
    <a href="<?= base_url('admin/school-events') ?>"><i class="ri-arrow-left-line"></i> Events</a><i class="ri-arrow-right-s-line"></i>
    <a href="<?= base_url('admin/school-events/view/' . $id) ?>"><?= esc($ev['name']) ?></a><i class="ri-arrow-right-s-line"></i><b>Report</b>
  </div>

  <div class="rp-card">
    <div class="rp-head">
      <div style="min-width:0;flex:1 1 300px;">
        <div class="lbl">Event Report</div>
        <h1><?= esc($ev['name']) ?></h1>
        <div class="rp-meta">
          <span><i class="ri-price-tag-3-line"></i> <?= esc($ev['type']) ?></span>
          <span><i class="ri-calendar-line"></i> <?= esc($ev['date']) ?></span>
          <?php if ($ev['time']): ?><span><i class="ri-time-line"></i> <?= esc($ev['time']) ?></span><?php endif; ?>
          <?php if ($ev['venue']): ?><span><i class="ri-map-pin-line"></i> <?= esc($ev['venue']) ?></span><?php endif; ?>
          <span><?= $pill($ev['status']) ?></span>
        </div>
      </div>
      <div class="rp-acts">
        <a class="rp-btn pri" href="<?= $exp('xlsx') ?>"><i class="ri-file-excel-2-line"></i> Download Excel</a>
        <a class="rp-btn" href="<?= $exp('pdf') ?>" target="_blank" rel="noopener"><i class="ri-file-pdf-2-line" style="color:#dc2626;"></i> PDF</a>
        <a class="rp-btn" href="<?= $exp('print') ?>" target="_blank" rel="noopener"><i class="ri-printer-line"></i> Print</a>
      </div>
    </div>
    <?php if ($ev['description']): ?><div class="rp-desc"><?= nl2br(esc($ev['description'])) ?></div><?php endif; ?>
  </div>

  <div class="rp-sum">
    <div class="rp-tile"><div class="l"><i class="ri-user-star-line"></i> Students</div><div class="v"><?= (int) $sm['students'] ?></div><div class="s"><?= (int) $sm['confirmed'] ?> confirmed</div></div>
    <div class="rp-tile"><div class="l"><i class="ri-shirt-line"></i> Costumes / resources</div><div class="v"><?= (int) $sm['items'] ?></div><div class="s"><?= (int) $sm['buy'] ?> buy · <?= (int) $sm['rent'] ?> rent</div></div>
    <div class="rp-tile"><div class="l"><i class="ri-hand-coin-line"></i> Costume payments</div><div class="v"><?= $money($sm['res_paid']) ?></div><div class="s">paid of <?= $money($sm['res_amount']) ?></div></div>
    <div class="rp-tile"><div class="l"><i class="ri-arrow-go-back-line"></i> Rentals not returned</div><div class="v"><?= (int) $sm['not_returned'] ?></div><div class="s">of <?= (int) $sm['rent'] ?> rented</div></div>
    <?php if ($r['has_split']): ?>
    <div class="rp-tile"><div class="l"><i class="ri-scales-3-line"></i> Event fees (split)</div><div class="v"><?= $money($sm['fee_paid']) ?></div><div class="s">paid of <?= $money($sm['fee_total']) ?> · <?= (int) $sm['fee_unpaid'] ?> not paid</div></div>
    <?php endif; ?>
    <div class="rp-tile"><div class="l"><i class="ri-team-line"></i> Team / organisers</div><div class="v"><?= (int) $sm['team'] ?></div><div class="s">people helping</div></div>
    <div class="rp-tile"><div class="l"><i class="ri-checkbox-multiple-line"></i> Checklist</div><div class="v"><?= (int) $sm['tasks_done'] ?> / <?= (int) $sm['tasks'] ?></div><div class="s">tasks done</div></div>
    <div class="rp-tile"><div class="l"><i class="ri-money-dollar-circle-line"></i> Budget</div><div class="v"><?= $money($sm['actual']) ?></div><div class="s"><?= $money($sm['estimated']) ?> estimated</div></div>
  </div>

  <?php foreach ($sections as $k => $label): $c = $cols[$k]; $rows = $r[$k];
      if ($k === 'students') {
          // on screen: type sits under the costume name, and columns empty for everyone are hidden (Excel keeps all)
          unset($c['type']);
          foreach ($c as $ck => $_) {
              if ($ck !== 'resource' && $rows && !array_filter(array_column($rows, $ck), static fn ($v) => $v !== '' && $v !== null)) unset($c[$ck]);
          }
      } ?>
  <section class="rp-card" id="<?= $k ?>">
    <div class="rp-sec-hd">
      <h2><i class="<?= $icons[$k] ?>"></i> <?= esc($label) ?></h2>
      <span><?= $k === 'students' ? (int) $sm['students'] . ' students · ' . (int) $sm['items'] . ' items' : count($rows) . ' ' . ($k === 'budget' ? 'items' : ($k === 'team' ? 'people' : 'tasks')) ?></span>
    </div>
    <?php if (!$rows): ?>
      <div class="rp-empty"><?= $empty[$k] ?></div>
    <?php else: ?>
    <div class="rp-scroll">
      <table class="rp-t">
        <thead><tr><?php foreach ($c as [$cl, $ct]): ?><th<?= in_array($ct, ['money', 'int'], true) ? ' class="n"' : '' ?>><?= esc($cl) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
          <tr<?= $k === 'students' && $row['no'] === '' ? ' class="cont"' : '' ?>>
            <?php foreach ($c as $ck => [$cl, $ct]): $v = $row[$ck] ?? ''; ?>
              <td class="<?= in_array($ct, ['money', 'int'], true) ? 'n' : '' ?><?= in_array($ck, ['student', 'name', 'item', 'task'], true) ? ' who' : '' ?>"><?php if (in_array($ck, $pillCols, true) && $v !== ''): ?><?= $pill((string) $v) ?><?php elseif ($ck === 'resource' && $v !== ''): ?><?= esc($v) ?><small class="rp-sub"><?= esc($row['type'] ?? '') ?></small><?php else: ?><?= esc($fmt($v, $ct)) ?><?php endif; ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <?php if ($k === 'budget'): $t = fn ($f) => array_sum(array_map('floatval', array_column($rows, $f))); ?>
        <tfoot><tr><td colspan="3">Total</td><td class="n"><?= $money($t('estimated')) ?></td><td class="n"><?= $money($t('actual')) ?></td><td class="n"><?= $money($t('paid')) ?></td><td class="n"><?= $money($t('balance')) ?></td><td></td></tr></tfoot>
        <?php endif; ?>
      </table>
    </div>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
