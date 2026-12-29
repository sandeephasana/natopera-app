<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php use App\Services\RentalAgreementBillingService as RAB;
$totBilled = 0; $totPaid = 0;
foreach ($invoices as $i) { $totBilled += (float) $i['amount']; $totPaid += (float) $i['amount_paid']; }
$freq = $ag['billing_frequency'] === 'weekly' ? 'weekly' : 'monthly';
$isOwnerAffiliate = $role === 'affiliate_admin';
$statusMeta = [
    'active'     => ['Active',     'ri-checkbox-circle-line', '#6ee7b7'],
    'suspended'  => ['Suspended',  'ri-pause-circle-line',    '#fcd34d'],
    'terminated' => ['Terminated', 'ri-close-circle-line',    '#fca5a5'],
    'expired'    => ['Expired',    'ri-time-line',            'rgba(255,255,255,.75)'],
];
$sm = $statusMeta[$ag['status']] ?? [ucfirst($ag['status']), 'ri-information-line', '#fff'];
?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
/* V7.1.000 — Rental Agreement detail: schedule + billing history */
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}
.crumb{font-size:14px;color:var(--text-secondary);margin-bottom:10px;}.crumb a{color:var(--color-info);text-decoration:none;font-weight:700;}

/* Hero */
.ag-hero{background:linear-gradient(135deg,#202328,#0c4a6e);border-radius:22px;padding:24px 28px;margin-bottom:20px;position:relative;overflow:hidden;color:#fff;}
.ag-hero::after{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 60% 100% at 95% 0%,rgba(125, 211, 252,.30) 0,transparent 70%);}
.ag-hero-top{display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;position:relative;z-index:1;}
.ag-hero-ic{width:50px;height:50px;flex:0 0 auto;border-radius:15px;background:rgba(255,255,255,.14);display:flex;align-items:center;justify-content:center;font-size:25px;}
.ag-hero-name{font-size:22px;font-weight:900;display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.ag-hero-status{display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:900;text-transform:uppercase;letter-spacing:.4px;border-radius:20px;padding:4px 12px;background:rgba(255,255,255,.14);}
.ag-hero-sub{font-size:14.5px;color:rgba(255,255,255,.65);margin-top:3px;}
.ag-hero-acts{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap;position:relative;z-index:1;}
.ag-hero-stats{display:flex;gap:26px;flex-wrap:wrap;margin-top:20px;position:relative;z-index:1;}
.ag-hero-stats .k{font-size:12.5px;color:rgba(255,255,255,.55);text-transform:uppercase;letter-spacing:.5px;font-weight:700;}
.ag-hero-stats .v{font-size:21px;font-weight:900;margin-top:2px;}

.btn{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:9px 15px;font-size:14px;font-weight:800;cursor:pointer;text-decoration:none;border:1.5px solid rgba(255,255,255,.35);background:rgba(255,255,255,.1);color:#fff;}
.btn:hover{background:rgba(255,255,255,.18);}
.btn.p{background:#fff;color:#0c4a6e;border:none;box-shadow:0 4px 14px rgba(0,0,0,.18);}
.btn.g{background:#059669;color:#fff;border:none;}
.btn.sm{padding:5px 10px;font-size:13px;border-radius:8px;border-color:var(--border-color);background:var(--bg-card);color:var(--text-primary);}
.btn.sm:hover{background:var(--bg-hover);}
.s-active{background:var(--bg-success);color:var(--text-success);}.s-suspended{background:var(--bg-warning);color:var(--text-warning);}.s-terminated{background:var(--bg-danger);color:var(--text-danger);}.s-expired{background:var(--bg-card-2);color:var(--text-secondary);}

.two{display:grid;grid-template-columns:1.1fr .9fr;gap:16px;margin-bottom:16px;}
@media(max-width:1000px){.two{grid-template-columns:1fr;}}
.card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:20px;padding:20px 22px;box-shadow:var(--shadow-card);margin-bottom:16px;}
.card h3{margin:0 0 14px;font-size:15px;font-weight:900;color:var(--text-primary);display:flex;align-items:center;gap:8px;}
.card h3 i{color:var(--accent);font-size:18px;}
.card-sub{font-size:13.5px;font-weight:500;text-transform:none;letter-spacing:0;color:var(--text-secondary);margin-left:auto;}

.kv{display:grid;grid-template-columns:1fr 1fr;gap:14px 18px;font-size:15px;}
.kv-row{display:flex;align-items:flex-start;gap:9px;}
.kv-ic{width:28px;height:28px;flex:0 0 auto;border-radius:8px;background:var(--bg-card-2);display:flex;align-items:center;justify-content:center;font-size:15px;color:var(--accent-text);}
.kv div span{display:block;font-size:12px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.5px;font-weight:700;}
.kv div b{font-weight:800;color:var(--text-primary);}

.days{display:grid;grid-template-columns:repeat(7,1fr);gap:8px;}
@media(max-width:700px){.days{grid-template-columns:repeat(4,1fr);}}
.day{border:1.5px solid var(--border-color);border-radius:14px;padding:10px 8px;min-height:82px;background:var(--bg-card-2);}
.day.on{background:var(--bg-info);border-color:var(--color-info);}
.day .dn{font-size:12px;font-weight:900;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:5px;}
.day.on .dn{color:var(--color-info);}
.day .sl{font-size:13px;font-weight:700;color:var(--color-info);line-height:1.4;}
.day .sl small{color:var(--text-secondary);font-weight:600;}
.day .dh{font-size:12px;color:var(--text-success);font-weight:800;margin-top:5px;}

table{width:100%;border-collapse:collapse;}
th{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.7px;padding:9px 10px;border-bottom:1px solid var(--border-2);text-align:left;white-space:nowrap;}
td{padding:10px 10px;border-bottom:1px solid var(--border-2);font-size:14.5px;color:var(--text-body);vertical-align:middle;}
tbody tr:hover td{background:var(--bg-hover);}
tr:last-child td{border-bottom:none;}
.r{text-align:right;}
.pill{display:inline-flex;align-items:center;gap:4px;border-radius:7px;padding:3px 9px;font-size:12px;font-weight:800;}
.st-pending{background:var(--bg-warning);color:var(--text-warning);}.st-paid{background:var(--bg-success);color:var(--text-success);}.st-overdue{background:var(--bg-danger);color:var(--text-danger);}.st-partial{background:var(--bg-info);color:var(--color-info);}.st-cancelled{background:var(--bg-card-2);color:var(--text-secondary);}.st-none{background:var(--bg-card-2);color:var(--text-secondary);}
.st-planned{background:var(--bg-info);color:var(--color-info);}.st-additional_hours{background:var(--accent-light);color:var(--accent-text);}.st-makeup{background:var(--bg-success);color:var(--text-success);}.st-rescheduled{background:var(--bg-warning);color:var(--text-warning);}.st-missed{background:var(--bg-danger);color:var(--text-danger);}

.act-toolbar{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;flex-wrap:wrap;}
.act-nav{display:flex;align-items:center;gap:10px;background:var(--bg-card-2);border-radius:12px;padding:5px;}
.act-nav a.btn.sm,.act-nav span.btn.sm{padding:6px 10px;border:none;background:transparent;}
.act-nav a.btn.sm:hover{background:var(--bg-card);}
.act-month{font-size:15px;font-weight:800;color:var(--text-primary);min-width:120px;text-align:center;}
.act-sum{display:flex;gap:10px;flex-wrap:wrap;font-size:14px;color:var(--text-body);margin-bottom:14px;}
.act-sum span{background:var(--bg-card-2);border-radius:10px;padding:8px 12px;flex:1;min-width:150px;}
.act-sum b{display:block;color:var(--text-primary);font-size:17px;margin-top:2px;}
.muted{color:var(--text-secondary);font-size:13px;}
.note{background:var(--bg-warning);border-left:4px solid #f59e0b;border-radius:0 10px 10px 0;padding:10px 14px;font-size:14px;color:var(--text-body);line-height:1.5;margin-bottom:12px;}
.flash{border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;font-weight:600;}
.f-ok{background:var(--bg-success);border:1px solid var(--border-color);color:var(--text-success);}.f-err{background:var(--bg-danger);border:1px solid var(--border-color);color:var(--text-danger);}
.tbl-wrap{overflow-x:auto;}
</style>

<div class="pg">
    <div class="crumb"><?php if (!$isOwnerAffiliate): ?><a href="<?= base_url('admin/rental-agreements') ?>">Rental Agreements</a> › <?php endif; ?>Agreement #<?= (int) $ag['id'] ?></div>

    <!-- Hero -->
    <div class="ag-hero">
        <div class="ag-hero-top">
            <div class="ag-hero-ic"><i class="ri-file-paper-2-line"></i></div>
            <div>
                <div class="ag-hero-name"><?= esc($affiliate['name'] ?? 'Rental Affiliate') ?> <span class="ag-hero-status" style="color:<?= $sm[2] ?>;"><i class="<?= $sm[1] ?>"></i> <?= esc($sm[0]) ?></span></div>
                <div class="ag-hero-sub">Studio rental agreement with <?= esc($school['name'] ?? 'the school') ?> · <?= date('M d, Y', strtotime($ag['agreement_start_date'])) ?> → <?= $ag['agreement_end_date'] ? date('M d, Y', strtotime($ag['agreement_end_date'])) : 'open-ended' ?></div>
            </div>
            <div class="ag-hero-acts">
                <a class="btn" href="<?= base_url('admin/rental-agreements/pdf/' . (int) $ag['id']) ?>" target="_blank"><i class="ri-printer-line"></i> Print / PDF</a>
                <?php if ($canManage && !$notBillable && $slots): ?>
                <form method="post" action="<?= base_url('admin/rental-agreements/generate/' . (int) $ag['id']) ?>" onsubmit="return confirm('Generate invoices for every billing period that has started and is not invoiced yet?');"><?= csrf_field() ?>
                    <button class="btn g" type="submit"><i class="ri-bill-line"></i> Generate Due Invoices</button>
                </form>
                <?php endif; ?>
                <?php if ($canManage): ?><a class="btn p" href="<?= base_url('admin/rental-agreements?affiliate_id=' . (int) $ag['rental_affiliate_id']) ?>"><i class="ri-edit-line"></i> Edit in list</a><?php endif; ?>
            </div>
        </div>
        <div class="ag-hero-stats">
            <div><div class="k">Scheduled/Week</div><div class="v"><?= RAB::hoursLabel($weekly) ?></div></div>
            <div><div class="k">Hourly Rate · <?= $freq ?></div><div class="v">$<?= number_format((float) $ag['hourly_rate'], 2) ?></div></div>
            <div><div class="k">Billed (<?= count($invoices) ?> invoice<?= count($invoices) === 1 ? '' : 's' ?>)</div><div class="v">$<?= number_format($totBilled, 2) ?></div></div>
            <div><div class="k">Balance Due</div><div class="v" style="color:<?= $totBilled - $totPaid > 0.005 ? '#fca5a5' : '#6ee7b7' ?>;">$<?= number_format($totBilled - $totPaid, 2) ?></div></div>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?><div class="flash f-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?><div class="flash f-err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
    <?php if ($notBillable): ?><div class="note"><i class="ri-information-line"></i> Automatic billing is off for this agreement: <?= esc($notBillable) ?>.</div>
    <?php elseif (!$slots): ?><div class="note"><i class="ri-alert-line"></i> This agreement has no weekly schedule yet, so no invoices can be calculated. <?= $canManage ? 'Edit the agreement and add its time slots.' : '' ?></div><?php endif; ?>

    <div class="two">
        <div class="card">
            <h3><i class="ri-calendar-2-line"></i> Weekly Schedule <span class="card-sub"><?= count($slots) ?> slot<?= count($slots) === 1 ? '' : 's' ?> · <?= RAB::hoursLabel($weekly) ?>/week · ≈ $<?= number_format($weekly * (float) $ag['hourly_rate'], 2) ?>/week</span></h3>
            <div class="days">
                <?php foreach (RAB::DAYS as $d => $name): $ds = array_values(array_filter($slots, fn($s) => $s['day'] === $d)); $dh = array_sum(array_column($ds, 'hours')); ?>
                <div class="day <?= $ds ? 'on' : '' ?>">
                    <div class="dn"><?= substr($name, 0, 3) ?></div>
                    <?php foreach ($ds as $s): ?><div class="sl"><?= RAB::fmt($s['start']) ?> – <?= RAB::fmt($s['end']) ?> <small>(<?= rtrim(rtrim(number_format($s['hours'], 2), '0'), '.') ?>h)</small></div><?php endforeach; ?>
                    <?php if ($ds): ?><div class="dh"><?= RAB::hoursLabel($dh) ?></div><?php else: ?><div class="muted">—</div><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card">
            <h3><i class="ri-file-list-3-line"></i> Agreement</h3>
            <div class="kv">
                <div class="kv-row"><div class="kv-ic"><i class="ri-user-star-line"></i></div><div><span>Rental affiliate</span><b><?= esc($affiliate['name'] ?? '—') ?></b></div></div>
                <div class="kv-row"><div class="kv-ic"><i class="ri-government-line"></i></div><div><span>School</span><b><?= esc($school['name'] ?? '—') ?></b></div></div>
                <div class="kv-row"><div class="kv-ic"><i class="ri-calendar-event-line"></i></div><div><span>Term</span><b><?= date('M d, Y', strtotime($ag['agreement_start_date'])) ?> → <?= $ag['agreement_end_date'] ? date('M d, Y', strtotime($ag['agreement_end_date'])) : 'open-ended' ?></b></div></div>
                <div class="kv-row"><div class="kv-ic"><i class="ri-repeat-line"></i></div><div><span>Billing</span><b><?= ucfirst($freq) ?> · <?= ucfirst($ag['billing_type'] ?? 'hourly') ?></b></div></div>
                <div class="kv-row"><div class="kv-ic"><i class="ri-calendar-check-line"></i></div><div><span>Billing start</span><b><?= date('M d, Y', strtotime($ag['billing_start_date'] ?: $ag['agreement_start_date'])) ?></b></div></div>
                <div class="kv-row"><div class="kv-ic"><i class="ri-hand-coin-line"></i></div><div><span>Payment due</span><b><?= $freq === 'monthly' ? 'Day ' . (int) ($ag['due_day'] ?: 15) . ' of month' : 'End of each week' ?></b></div></div>
                <div class="kv-row"><div class="kv-ic"><i class="ri-money-dollar-circle-line"></i></div><div><span>Hourly rate</span><b>$<?= number_format((float) $ag['hourly_rate'], 2) ?></b></div></div>
                <div class="kv-row"><div class="kv-ic"><i class="ri-history-line"></i></div><div><span>Legacy hours (derived)</span><b><?= esc($ag['weekly_hours'] ?: '0') ?>/wk · <?= esc($ag['monthly_hours'] ?: '0') ?>/mo</b></div></div>
            </div>
            <?php if (!empty($ag['notes'])): ?><div class="note" style="margin:14px 0 0;"><?= nl2br(esc($ag['notes'])) ?></div><?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h3><i class="ri-bill-line"></i> Billing History <span class="card-sub">Calculated from actual scheduled days in each period · frozen on the invoice</span></h3>
        <div class="tbl-wrap">
        <table id="billingTable">
            <thead><tr><th>Period</th><th>Invoice</th><th class="r">Hours</th><th class="r">Rate</th><th class="r">Amount</th><th class="r">Paid</th><th class="r">Balance</th><th>Status</th><th>Due</th><th></th></tr></thead>
            <tbody>
            <?php $shown = 0; foreach ($preview as $p): $inv = $p['invoice']; if (!$inv && !$p['due']) continue; $shown++;
                $paid = $inv ? (float) $inv['amount_paid'] : 0; $amt = $inv ? (float) $inv['amount'] : $p['amount']; $bal = $amt - $paid;
                $status = $inv ? ($inv['status'] === 'pending' && $paid > 0.005 ? 'partial' : $inv['status']) : 'none';
            ?>
                <tr data-period="<?= esc($p['period']['key'], 'attr') ?>">
                    <td><b><?= esc($p['period']['label']) ?></b><div class="muted"><?= date('M d', strtotime($p['period']['start'])) ?> – <?= date('M d', strtotime($p['period']['end'])) ?> · <?= $p['period']['start'] === $p['period']['end'] ? '1 day' : (int) ((strtotime($p['period']['end']) - strtotime($p['period']['start'])) / 86400 + 1) . ' days' ?></div></td>
                    <td><?php if ($inv): ?><a href="<?= base_url(($isOwnerAffiliate ? 'admin/rental-billing/portal/' : 'admin/rental-billing/view/') . (int) $inv['id']) ?>" style="color:var(--color-info);font-weight:700;text-decoration:none;"><?= esc($inv['invoice_number']) ?></a><?php else: ?><span class="muted">not generated</span><?php endif; ?></td>
                    <td class="r"><?php $h = $inv ? (float) ($inv['scheduled_hours'] ?? 0) + (float) ($inv['extra_hours'] ?? 0) : $p['hours']; ?><?= number_format($h, 2) ?><?php if (($inv ? (float) ($inv['extra_hours'] ?? 0) : $p['extra_hours']) > 0): ?><div class="muted">incl. <?= number_format($inv ? (float) $inv['extra_hours'] : $p['extra_hours'], 2) ?> extra</div><?php endif; ?></td>
                    <td class="r">$<?= number_format($inv ? (float) ($inv['hourly_rate'] ?? $ag['hourly_rate']) : $p['hourly_rate'], 2) ?></td>
                    <td class="r"><b>$<?= number_format($amt, 2) ?></b></td>
                    <td class="r"><?= $inv ? '$' . number_format($paid, 2) : '—' ?></td>
                    <td class="r" style="font-weight:800;color:<?= $inv && $bal > 0.005 ? 'var(--text-danger)' : ($inv ? 'var(--text-success)' : 'inherit') ?>;"><?= $inv ? '$' . number_format($bal, 2) : '—' ?></td>
                    <td><span class="pill st-<?= esc($status, 'attr') ?>"><?= $inv ? ucfirst($status) : 'Due' ?></span></td>
                    <td class="muted"><?= $inv && $inv['due_date'] ? date('M d, Y', strtotime($inv['due_date'])) : '—' ?></td>
                    <td><?php if (!$inv && $canManage && !$notBillable && $slots && $p['hours'] > 0): ?>
                        <form method="post" action="<?= base_url('admin/rental-agreements/generate/' . (int) $ag['id']) ?>"><?= csrf_field() ?><input type="hidden" name="period_key" value="<?= esc($p['period']['key'], 'attr') ?>"><button class="btn sm g" type="submit"><i class="ri-bill-line"></i> Generate</button></form>
                    <?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$shown): ?><tr><td colspan="10" class="muted" style="text-align:center;padding:18px;">No billing periods have started yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
        <?php $future = array_values(array_filter($preview, fn($p) => !$p['invoice'] && !$p['due'])); if ($future): ?>
        <details style="margin-top:12px;"><summary class="muted" style="cursor:pointer;font-weight:700;">Upcoming periods (<?= count($future) ?>) — projected from the current schedule</summary>
            <div class="tbl-wrap"><table style="margin-top:8px;"><thead><tr><th>Period</th><th class="r">Scheduled hours</th><th class="r">Projected amount</th></tr></thead><tbody>
            <?php foreach ($future as $p): ?><tr><td><?= esc($p['period']['label']) ?> <span class="muted"><?= date('M d', strtotime($p['period']['start'])) ?> – <?= date('M d', strtotime($p['period']['end'])) ?></span></td><td class="r"><?= number_format($p['scheduled_hours'], 2) ?></td><td class="r">$<?= number_format($p['amount'], 2) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        </details>
        <?php endif; ?>
    </div>

    <div class="card">
        <?php
            $prevMonth = date('Y-m', strtotime($activityMonth . '-01 -1 month'));
            $nextMonth = date('Y-m', strtotime($activityMonth . '-01 +1 month'));
            $baseUrl   = base_url('admin/rental-agreements/view/' . (int) $ag['id']);
            // Navigation is bounded by the agreement term (no occurrences exist outside it).
            $termFrom  = $activityTerm['from'] ?? null; $termTo = $activityTerm['to'] ?? null;
            $canPrev   = !$termFrom || $prevMonth >= $termFrom;
            $canNext   = !$termTo   || $nextMonth <= $termTo;
            $outOfTerm = ($termFrom && $activityMonth < $termFrom) || ($termTo && $activityMonth > $termTo);
            $typeIcon  = ['planned' => 'ri-calendar-check-line', 'additional_hours' => 'ri-timer-flash-line', 'makeup' => 'ri-refresh-line', 'rescheduled' => 'ri-arrow-left-right-line', 'missed' => 'ri-close-circle-line'];
        ?>
        <div class="act-toolbar">
            <h3 style="margin:0;"><i class="ri-history-line"></i> Monthly Activity <span class="card-sub">Every occurrence this month — recurring sessions, reschedules/makeups and approved additional hours, combined</span></h3>
            <div class="act-nav">
                <?php if ($canPrev): ?><a class="btn sm" data-nav="prev" href="<?= $baseUrl ?>?month=<?= esc($prevMonth, 'attr') ?>"><i class="ri-arrow-left-s-line"></i></a><?php else: ?><span class="btn sm" data-nav="prev" aria-disabled="true" style="opacity:.35;pointer-events:none;"><i class="ri-arrow-left-s-line"></i></span><?php endif; ?>
                <span class="act-month"><?= date('F Y', strtotime($activityMonth . '-01')) ?></span>
                <?php if ($canNext): ?><a class="btn sm" data-nav="next" href="<?= $baseUrl ?>?month=<?= esc($nextMonth, 'attr') ?>"><i class="ri-arrow-right-s-line"></i></a><?php else: ?><span class="btn sm" data-nav="next" aria-disabled="true" style="opacity:.35;pointer-events:none;"><i class="ri-arrow-right-s-line"></i></span><?php endif; ?>
            </div>
        </div>
        <div class="act-sum">
            <span>Regular scheduled activity: <b><?= RAB::hoursLabel($activity['regular_hours']) ?></b></span>
            <span>Additional activity: <b><?= RAB::hoursLabel($activity['additional_hours']) ?></b></span>
            <span>Total actual/approved activity: <b><?= RAB::hoursLabel($activity['total_hours']) ?></b></span>
        </div>
        <div class="tbl-wrap">
        <table>
            <thead><tr><th>Date</th><th>Day</th><th>Time</th><th class="r">Hours</th><th>Type</th></tr></thead>
            <tbody>
            <?php foreach ($activity['rows'] as $r): ?>
                <tr>
                    <td><b><?= date('M d, Y', strtotime($r['date'])) ?></b></td>
                    <td><?= esc($r['day_name']) ?></td>
                    <td><?= esc($r['start']) ?> – <?= esc($r['end']) ?></td>
                    <td class="r"><?= number_format($r['hours'], 2) ?></td>
                    <td><span class="pill st-<?= esc($r['type'], 'attr') ?>"><i class="<?= $typeIcon[$r['type']] ?? 'ri-calendar-line' ?>"></i> <?= esc(ucwords(str_replace('_', ' ', $r['type']))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$activity['rows']): ?><tr><td colspan="5" class="muted" style="text-align:center;padding:18px;"><?php if ($outOfTerm): ?><span data-out-of-term>This month is outside the agreement term (<?= date('M d, Y', strtotime($ag['agreement_start_date'])) ?><?= !empty($ag['agreement_end_date']) ? ' – ' . date('M d, Y', strtotime($ag['agreement_end_date'])) : ' onward' ?>) — no activity.</span><?php else: ?>No scheduled or additional activity in <?= date('F Y', strtotime($activityMonth . '-01')) ?>.<?php endif; ?></td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

    <?php if ($canSeeReconciliation):
        $today = date('Y-m-d');
        $reconciliable = array_values(array_filter($preview, fn($p) => $p['invoice'] && $p['period']['end'] < $today));
    ?>
    <div class="card" id="reconCard">
        <h3><i class="ri-scales-3-line"></i> Month-End Reconciliation <span class="card-sub">True up a completed billing period against cancellations, reschedules and additional hours actually used</span></h3>
        <?php $creditAvail = (new \App\Models\RentalCreditLedgerModel())->remainingCreditFor((int) $ag['id']); if ($creditAvail > 0.005): ?>
            <div class="note" style="margin-bottom:12px;"><i class="ri-information-line"></i> Credit Available: $<?= number_format($creditAvail, 2) ?> — apply it against this affiliate's next invoice.</div>
        <?php endif; ?>
        <?php if (!$reconciliable): ?>
            <div class="muted" style="padding:8px 0;">No billing period has both an invoice and a completed period yet.</div>
        <?php else: ?>
        <div class="tbl-wrap">
        <table>
            <thead><tr><th>Period</th><th>Invoice</th><th class="r">Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($reconciliable as $p): $key = $p['period']['key']; $recon = $reconciliationByPeriod[$key] ?? null; ?>
                <tr data-recon-period="<?= esc($key, 'attr') ?>">
                    <td><b><?= esc($p['period']['label']) ?></b></td>
                    <td><?= esc($p['invoice']['invoice_number']) ?></td>
                    <td class="r">$<?= number_format((float) $p['invoice']['amount'], 2) ?></td>
                    <td>
                        <?php if ($recon): ?>
                            <span class="pill st-paid"><i class="ri-checkbox-circle-line"></i> Finalized</span>
                        <?php else: ?>
                            <span class="pill st-none"><i class="ri-time-line"></i> Not yet reconciled</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($recon): ?>
                            <a class="btn sm" href="<?= base_url('admin/rental-agreements/reconciliation/view/' . (int) $recon['id']) ?>"><i class="ri-eye-line"></i> View Reconciliation</a>
                        <?php else: ?>
                            <button type="button" class="btn sm" onclick="reconPreview('<?= esc($key, 'attr') ?>', this)"><i class="ri-search-eye-line"></i> Preview</button>
                            <?php if ($canFinalizeReconciliation): ?>
                            <form method="post" action="<?= base_url('admin/rental-agreements/' . (int) $ag['id'] . '/reconciliation/' . rawurlencode($key) . '/finalize') ?>" style="display:inline;" onsubmit="return confirm('Finalize reconciliation for <?= esc($p['period']['label'], 'attr') ?>? This cannot be edited afterward — a correction would need a new reconciliation.');">
                                <?= csrf_field() ?>
                                <button class="btn sm g" type="submit"><i class="ri-checkbox-circle-line"></i> Finalize Reconciliation</button>
                            </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr class="recon-detail-row" data-recon-detail="<?= esc($key, 'attr') ?>" style="display:none;"><td colspan="5" id="reconDetail-<?= esc($key, 'attr') ?>"></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<script>
const AG_ID = <?= (int) $ag['id'] ?>;
const AGR_BASE_RECON = '<?= base_url('admin/rental-agreements') ?>';
function reconPreview(periodKey, btn) {
    const row = document.getElementById('reconDetail-' + periodKey);
    const tr  = document.querySelector('tr[data-recon-detail="' + periodKey + '"]');
    if (tr.style.display !== 'none') { tr.style.display = 'none'; return; }
    row.innerHTML = '<span class="muted">Loading…</span>';
    tr.style.display = '';
    fetch(AGR_BASE_RECON + '/' + AG_ID + '/reconciliation/' + encodeURIComponent(periodKey))
        .then(r => r.text())
        .then(html => { row.innerHTML = html; })
        .catch(() => { row.innerHTML = '<span style="color:var(--text-danger);">Could not load the preview.</span>'; });
}
</script>
<?= $this->endSection() ?>
