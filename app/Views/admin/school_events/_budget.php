<?php
/**
 * Budget tab — V2.7.000 expense responsibility. Included by view.php (tab=budget).
 *
 * Uses the parent view's data: $event, $budgetTotals, $expense
 * (EventExpenseService::budgetView) and $canExpense. Every number shown here is
 * computed by that service; this file only lays it out.
 *
 * List first; every form lives in a drawer. Each line gets ONE "manage" drawer
 * (#bxDrawer<id>) whose content depends on who pays:
 *   split  → preview + Issue Student Charges, or the issued charges + Adjust
 *   school → vendor payments + Record Payment
 */
$base       = base_url('admin/school-events');
$items      = $expense['items']    ?? [];
$sum        = $expense['summary']  ?? [];
$eligible   = $expense['eligible'] ?? [];
$nElig      = count($eligible);
$canExpense = !empty($canExpense);
$bgtCats    = ['venue','costume','catering','decor','publicity','honorarium','logistics','other'];
$methods    = \App\Services\EventExpenseService::PAYMENT_METHODS;
$labels     = \App\Services\EventExpenseService::STATUS_LABELS;
$badge      = [
    'paid' => 'ds-badge-paid', 'partial' => 'ds-badge-partial', 'pending' => 'ds-badge-pending',
    'overdue' => 'ds-badge-overdue', 'not_issued' => 'ds-badge-muted',
    'unpaid' => 'ds-badge-pending', 'partially_paid' => 'ds-badge-partial',
];
$usd      = static fn ($n) => '$' . number_format((float) $n, 2);
$each     = static fn (float $min, float $max) => abs($min - $max) < 0.005 ? $usd($min) : $usd($min) . '–' . $usd($max);
$plural   = static fn (int $n, string $w) => $n . ' ' . $w . ($n === 1 ? '' : 's');
$variance = (float) $budgetTotals['estimated'] - (float) $budgetTotals['actual'];
$unissued = (float) ($sum['student_unissued'] ?? 0);

$tiles = [
    ['ri-file-list-3-line',        'purple', $usd($sum['estimated'] ?? 0),           'Estimated',           'planned spend'],
    ['ri-money-dollar-circle-line','blue',   $usd($sum['actual'] ?? 0),              'Actual',              $usd(abs($variance)) . ($variance < 0 ? ' over budget' : ' under budget')],
    ['ri-group-line',              'amber',  $usd($sum['student_recoverable'] ?? 0), 'Student Charges',     $unissued > 0 ? $usd($unissued) . ' not yet issued' : 'split among performers'],
    ['ri-building-line',           'teal',   $usd($sum['school_expense'] ?? 0),      'School Expenses',     'paid by the school'],
    ['ri-checkbox-circle-line',    'green',  $usd($sum['student_collected'] ?? 0),   'Student Collected',   'received from families'],
    ['ri-time-line',               'red',    $usd($sum['student_outstanding'] ?? 0), 'Student Outstanding', 'still owed on invoices'],
    ['ri-bank-card-line',          'green',  $usd($sum['school_paid'] ?? 0),         'School Paid',         'paid to vendors'],
    ['ri-alarm-warning-line',      'red',    $usd($sum['school_outstanding'] ?? 0),  'School Outstanding',  'still to pay vendors'],
];
?>
<style>
.bx-sub{font-size:13.5px;color:var(--text-secondary,#6b7280);margin-top:2px;}
.bx-manage{display:inline-flex;align-items:center;gap:5px;border:1.5px solid #e5e7eb;background:#fff;color:#374151;border-radius:8px;padding:5px 10px;font-size:13.5px;font-weight:800;cursor:pointer;font-family:inherit;white-space:nowrap;}
.bx-manage:hover{border-color:#0ea5e9;color:#0369a1;}
.bx-manage.is-primary{background:#111111;border-color:#0ea5e9;color:#fff;}
.bx-manage.is-warn{background:#fef3c7;border-color:#fde68a;color:#92400e;}
.bx-calc{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:12px;}
.bx-calc > div{background:var(--bg-card-2,#f9fafb);border:1px solid var(--border-color,#e5e7eb);border-radius:10px;padding:9px 11px;}
.bx-calc span{display:block;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary,#6b7280);}
.bx-calc b{display:block;font-size:17px;font-weight:900;color:var(--text-primary,#111111);margin-top:2px;}
.bx-list{border:1px solid var(--border-color,#e5e7eb);border-radius:10px;overflow:hidden;margin-bottom:14px;}
.bx-list > div{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:8px 11px;font-size:14.5px;border-bottom:1px solid var(--border-color,#f1f2f4);}
.bx-list > div:last-child{border-bottom:none;}
.bx-list small{display:block;font-size:13px;color:var(--text-secondary,#6b7280);}
.bx-radio{display:flex;gap:9px;align-items:flex-start;border:1.5px solid var(--border-field,#e5e7eb);border-radius:10px;padding:9px 11px;margin-bottom:7px;cursor:pointer;}
.bx-radio:has(input:checked){border-color:#0ea5e9;background:rgba(14, 165, 233,.05);}
.bx-radio:has(input:disabled){opacity:.65;cursor:not-allowed;}
.bx-radio input{margin-top:3px;}
.bx-radio b{display:block;font-size:15px;color:var(--text-primary,#111111);}
.bx-radio small{display:block;font-size:13.5px;color:var(--text-secondary,#6b7280);}
@media (max-width:480px){ .bx-calc{grid-template-columns:1fr;} }

/* Phones: the table's key columns (responsibility, status, actions) would sit
   off-screen, so the same rows are shown as stacked cards instead, and the
   eight summary tiles go two-up and compact rather than eight screens tall. */
.bx-cards{display:none;flex-direction:column;gap:10px;padding:12px;}
.bx-card{border:1px solid var(--border-color,#e5e7eb);border-radius:14px;padding:12px 14px;background:var(--bg-card,#fff);}
.bx-card-hd{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:10px;}
.bx-card-name{font-size:16px;font-weight:800;color:var(--text-primary,#111111);margin-bottom:4px;}
.bx-card-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;}
.bx-card-grid span{display:block;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary,#6b7280);}
.bx-card-grid b{font-size:15px;color:var(--text-primary,#111111);}
.bx-card-ft{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;border-top:1px solid var(--border-color,#f1f2f4);padding-top:10px;}
@media (max-width:640px){
  .bx-table{display:none;}
  .bx-cards{display:flex;}
  .bx-kpis{grid-template-columns:repeat(2,1fr) !important;gap:8px !important;margin-bottom:14px !important;}
  .bx-kpis .ds-kpi{padding:10px 11px;gap:8px;border-radius:13px;}
  .bx-kpis .ds-kpi-ic{width:30px;height:30px;font-size:16px;border-radius:9px;}
  .bx-kpis .ds-kpi-val{font-size:17px !important;}
  .bx-kpis .ds-kpi-lbl{font-size:11px;letter-spacing:.3px;}
  .bx-kpis .ds-kpi-sub{display:none;}
}
</style>

<script>
const BUDGET_ADD_URL     = '<?= $base ?>/budget/add/<?= (int) $event['id'] ?>';
const BUDGET_UPDATE_BASE = '<?= $base ?>/budget/update/<?= (int) $event['id'] ?>';
const BX_ELIGIBLE        = <?= $nElig ?>;
</script>

<!-- Summary -->
<div class="ds-kpi-grid bx-kpis">
    <?php foreach ($tiles as [$ic, $tone, $val, $lbl, $sub]): ?>
    <div class="ds-kpi">
        <div class="ds-kpi-ic <?= $tone ?>"><i class="<?= $ic ?>"></i></div>
        <div style="min-width:0;">
            <div class="ds-kpi-val" style="font-size:21px;"><?= esc($val) ?></div>
            <div class="ds-kpi-lbl"><?= esc($lbl) ?></div>
            <div class="ds-kpi-sub"><?= esc($sub) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php
// One pass decides what each line shows; the desktop table and the phone cards
// both render from it, so the two can never disagree.
$rows = [];
foreach ($items as $b) {
    $isSplit = ($b['responsibility'] ?? 'school') === 'split';
    $sp      = $b['split'];
    $sc      = $b['school'];

    if ($isSplit) {
        // Charges are created the moment a split line is added, so "not issued"
        // only happens for a line saved before that (or once every invoice was
        // cancelled) — hence a recovery action, not a normal step.
        $btn = !$sp['issued']
            ? ($canExpense ? ['Issue missing charges', 'ri-error-warning-line', 'is-warn'] : ['Details', 'ri-eye-line', ''])
            : ($sp['needs_adjust']
                ? ($sp['missing_only'] ? ['Issue missing charges', 'ri-error-warning-line', 'is-warn'] : ['Adjust', 'ri-refresh-line', 'is-warn'])
                : ['Charges', 'ri-group-line', '']);
        if ($sp['count'] > 0) {
            $who    = $plural((int) $sp['count'], 'Student');
            $whoSub = $sp['share_max'] > 0
                ? $each((float) $sp['share_min'], (float) $sp['share_max']) . ' each' . ($sp['issued'] ? '' : ' · not issued') : '';
        } else {
            $who    = 'Split Among Performers';
            $whoSub = 'No eligible performers yet';
        }
        $statusSub = $sp['issued'] ? 'Collected ' . $usd($sp['collected']) . ' of ' . $usd($sp['charge_total']) : 'No student charges yet';
    } else {
        if ($canExpense) {
            $btn = ($sc['balance'] > 0 || empty($sc['payments']))
                ? ['Record payment', 'ri-bank-card-line', (float) $b['actual'] > 0 ? 'is-primary' : '']
                : ['Payments', 'ri-receipt-line', ''];
        } else {
            $btn = !empty($sc['payments']) ? ['Payments', 'ri-receipt-line', ''] : null;
        }
        $who       = 'School Expense';
        $whoSub    = '';
        $statusSub = (float) $b['actual'] > 0 ? 'Paid ' . $usd($sc['paid']) . ' · Balance ' . $usd($sc['balance']) : '';
    }

    $rows[] = [
        'b'         => $b,
        'bid'       => (int) $b['id'],
        'split'     => $isSplit,
        'status'    => $isSplit ? $sp['status'] : $sc['status'],
        // Responsibility can only change while no money is attached to the line.
        'locked'    => $isSplit ? $sp['issued'] : !empty($sc['payments']),
        'adjust'    => $isSplit && $sp['needs_adjust'],
        'adjustLbl' => $isSplit && $sp['needs_adjust'] ? ($sp['missing_only'] ? 'Missing student charges' : 'Needs adjustment') : '',
        'btn'       => $btn,
        'who'       => $who,
        'whoSub'    => $whoSub,
        'statusSub' => $statusSub,
        'over'      => (float) $b['actual'] > (float) $b['estimated'],
        'search'    => strtolower($b['item'] . ' ' . $b['category'] . ' ' . ($isSplit ? 'split students' : 'school')),
    ];
}
?>

<!-- Toolbar -->
<div class="ds-toolbar">
    <input type="text" class="ds-input" id="bgtSearch" style="max-width:240px;flex:1 1 200px;" placeholder="Search budget items…" oninput="bxFilter()">
    <select class="ds-select" id="bgtCatF" style="max-width:160px;" onchange="bxFilter()">
        <option value="">All Categories</option>
        <?php foreach ($bgtCats as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach; ?>
    </select>
    <button type="button" class="ds-btn" style="margin-left:auto;" onclick="openAddBudget()"><i class="ri-add-line"></i> Add Budget / Expense</button>
</div>

<!-- List: table on desktop, cards on phones (same $rows) -->
<div class="ds-card">
    <div class="ds-card-hd"><span class="card-hd-title">Budget &amp; Expenses</span><span class="ds-card-hd-meta"><?= $plural(count($items), 'item') ?></span></div>
    <?php if (empty($rows)): ?>
        <div class="ds-empty">
            <i class="ri-money-dollar-circle-line"></i>
            No budget items yet.
            <div style="margin-top:14px;"><button type="button" class="ds-btn" onclick="openAddBudget()"><i class="ri-add-line"></i> Add Budget / Expense</button></div>
        </div>
    <?php else: ?>
    <div class="tbl-scroll bx-table">
    <table>
        <thead><tr><th>Item</th><th>Category</th><th>Estimated</th><th>Actual</th><th>Responsibility</th><th>Status</th><th></th></tr></thead>
        <tbody id="bgtBody">
        <?php foreach ($rows as $r): $b = $r['b']; $bid = $r['bid']; ?>
            <tr data-row data-search="<?= esc($r['search'], 'attr') ?>" data-status="<?= esc($b['category'], 'attr') ?>">
                <td style="font-weight:700;"><?= esc($b['item']) ?></td>
                <td><span class="cat-pill"><?= esc(ucfirst($b['category'])) ?></span></td>
                <td>$<?= number_format((float) $b['estimated'], 2) ?></td>
                <td style="font-weight:700;color:<?= $r['over'] ? '#dc2626' : '#111111' ?>;">$<?= number_format((float) $b['actual'], 2) ?></td>
                <td>
                    <div style="font-weight:700;"><?= esc($r['who']) ?></div>
                    <?php if ($r['whoSub'] !== ''): ?><div class="bx-sub"><?= esc($r['whoSub']) ?></div><?php endif; ?>
                </td>
                <td>
                    <span class="<?= $badge[$r['status']] ?? 'ds-badge-muted' ?>"><?= esc($labels[$r['status']] ?? ucfirst($r['status'])) ?></span>
                    <?php if ($r['statusSub'] !== ''): ?><div class="bx-sub"><?= esc($r['statusSub']) ?></div><?php endif; ?>
                    <?php if ($r['adjust']): ?><div class="bx-sub" style="color:#b45309;font-weight:700;"><i class="ri-error-warning-line"></i> <?= esc($r['adjustLbl']) ?></div><?php endif; ?>
                </td>
                <td style="text-align:right;white-space:nowrap;">
                    <?php if ($r['btn']): ?>
                    <button type="button" class="bx-manage <?= $r['btn'][2] ?>" onclick="openDrawer('bxDrawer<?= $bid ?>')"><i class="<?= $r['btn'][1] ?>"></i> <?= $r['btn'][0] ?></button>
                    <?php endif; ?>
                    <button type="button" class="icon-btn ib-edit" title="Edit" onclick="openEditBudget(this.dataset)"
                            data-id="<?= $bid ?>" data-item="<?= esc($b['item'], 'attr') ?>" data-category="<?= esc($b['category'], 'attr') ?>"
                            data-estimated="<?= esc((string) $b['estimated'], 'attr') ?>" data-actual="<?= esc((string) $b['actual'], 'attr') ?>"
                            data-responsibility="<?= $r['split'] ? 'split' : 'school' ?>" data-locked="<?= $r['locked'] ? 1 : 0 ?>">
                        <i class="ri-edit-line"></i>
                    </button>
                    <form method="post" action="<?= $base ?>/budget/delete/<?= (int) $event['id'] ?>/<?= $bid ?>" onsubmit="return confirm('Remove budget item?');" style="display:inline;">
                        <?= csrf_field() ?><button class="icon-btn ib-del" title="Delete"><i class="ri-delete-bin-line"></i></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <tr data-nomatch style="display:none;"><td colspan="7" class="empty-row">No items match your search.</td></tr>
        </tbody>
    </table>
    </div>

    <div class="bx-cards" id="bgtCards">
        <?php foreach ($rows as $r): $b = $r['b']; $bid = $r['bid']; ?>
        <div class="bx-card" data-row data-search="<?= esc($r['search'], 'attr') ?>" data-status="<?= esc($b['category'], 'attr') ?>">
            <div class="bx-card-hd">
                <div>
                    <div class="bx-card-name"><?= esc($b['item']) ?></div>
                    <span class="cat-pill"><?= esc(ucfirst($b['category'])) ?></span>
                </div>
                <span class="<?= $badge[$r['status']] ?? 'ds-badge-muted' ?>"><?= esc($labels[$r['status']] ?? ucfirst($r['status'])) ?></span>
            </div>
            <div class="bx-card-grid">
                <div><span>Estimated</span><b>$<?= number_format((float) $b['estimated'], 2) ?></b></div>
                <div><span>Actual</span><b style="color:<?= $r['over'] ? '#dc2626' : 'inherit' ?>;">$<?= number_format((float) $b['actual'], 2) ?></b></div>
                <div style="grid-column:1 / -1;">
                    <span>Responsibility</span>
                    <b><?= esc($r['who']) ?></b><?php if ($r['whoSub'] !== ''): ?> <small class="bx-sub" style="display:inline;">· <?= esc($r['whoSub']) ?></small><?php endif; ?>
                    <?php if ($r['statusSub'] !== ''): ?><div class="bx-sub"><?= esc($r['statusSub']) ?></div><?php endif; ?>
                    <?php if ($r['adjust']): ?><div class="bx-sub" style="color:#b45309;font-weight:700;"><i class="ri-error-warning-line"></i> <?= esc($r['adjustLbl']) ?></div><?php endif; ?>
                </div>
            </div>
            <div class="bx-card-ft">
                <?php if ($r['btn']): ?>
                <button type="button" class="bx-manage <?= $r['btn'][2] ?>" onclick="openDrawer('bxDrawer<?= $bid ?>')"><i class="<?= $r['btn'][1] ?>"></i> <?= $r['btn'][0] ?></button>
                <?php else: ?><span></span><?php endif; ?>
                <span style="display:inline-flex;gap:6px;">
                    <button type="button" class="icon-btn ib-edit" title="Edit" onclick="openEditBudget(this.dataset)"
                            data-id="<?= $bid ?>" data-item="<?= esc($b['item'], 'attr') ?>" data-category="<?= esc($b['category'], 'attr') ?>"
                            data-estimated="<?= esc((string) $b['estimated'], 'attr') ?>" data-actual="<?= esc((string) $b['actual'], 'attr') ?>"
                            data-responsibility="<?= $r['split'] ? 'split' : 'school' ?>" data-locked="<?= $r['locked'] ? 1 : 0 ?>">
                        <i class="ri-edit-line"></i>
                    </button>
                    <form method="post" action="<?= $base ?>/budget/delete/<?= (int) $event['id'] ?>/<?= $bid ?>" onsubmit="return confirm('Remove budget item?');" style="display:inline;margin:0;">
                        <?= csrf_field() ?><button class="icon-btn ib-del" title="Delete"><i class="ri-delete-bin-line"></i></button>
                    </form>
                </span>
            </div>
        </div>
        <?php endforeach; ?>
        <div class="empty-row" data-nomatch style="display:none;">No items match your search.</div>
    </div>
    <?php endif; ?>
</div>

<!-- One manage drawer per line -->
<?php foreach ($items as $b):
    $bid     = (int) $b['id'];
    $isSplit = ($b['responsibility'] ?? 'school') === 'split';
    $sp      = $b['split'];
    $sc      = $b['school'];
    $actual  = (float) $b['actual'];
?>
<div class="ev-drawer-bg" id="bxDrawer<?= $bid ?>Bg" hidden onclick="closeDrawer('bxDrawer<?= $bid ?>')"></div>
<aside class="ds-drawer" id="bxDrawer<?= $bid ?>" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1">
    <div class="ds-drawer-hd">
        <span class="ds-drawer-title"><i class="<?= $isSplit ? 'ri-group-line' : 'ri-building-line' ?>"></i> <?= esc($b['item']) ?></span>
        <button type="button" class="ds-modal-close" onclick="closeDrawer('bxDrawer<?= $bid ?>')"><i class="ri-close-line"></i></button>
    </div>
    <div class="ds-drawer-body">

    <?php if ($isSplit && !$sp['issued']): /* ── split, not yet issued ── */ ?>
        <div class="bx-calc">
            <div><span>Expense amount</span><b><?= $usd($actual) ?></b></div>
            <div><span>Eligible performers</span><b><?= $nElig ?></b></div>
            <div><span>Per student</span><b><?= $sp['preview'] ? $each((float) $sp['share_min'], (float) $sp['share_max']) : '—' ?></b></div>
        </div>
        <?php if ($sp['can_issue']): ?>
            <div class="ds-alert ds-alert-warning"><i class="ri-error-warning-line"></i> This split expense has no student charges. They are normally created automatically when the expense is added — issue them here.</div>
            <p class="ds-help" style="margin:0 0 12px;"><?= $usd($actual) ?> ÷ <?= $nElig ?> = <?= $each((float) $sp['share_min'], (float) $sp['share_max']) ?> per student<?= abs($sp['share_min'] - $sp['share_max']) >= 0.005 ? ' — odd cents are spread so the charges total exactly ' . $usd($actual) : '' ?>. No one has been charged yet.</p>
            <div class="ds-section-label" style="border-top:none;padding-top:0;margin-top:0;">Students to be charged</div>
            <div class="bx-list">
                <?php foreach ($sp['preview'] as $p): ?>
                    <div><span><?= esc($p['name']) ?></span><b><?= $usd($p['amount']) ?></b></div>
                <?php endforeach; ?>
            </div>
            <?php if ($canExpense): ?>
            <form method="post" action="<?= $base ?>/budget/issue/<?= (int) $event['id'] ?>/<?= $bid ?>"
                  onsubmit="return confirm('Issue <?= $plural($nElig, 'missing student charge') ?> totalling <?= $usd($actual) ?>? Each family is notified and can pay from their portal.');">
                <?= csrf_field() ?>
                <div class="ds-field"><label class="ds-label">Due date <span style="font-weight:400;text-transform:none;">(optional)</span></label><input type="date" class="ds-input" name="due_date"></div>
                <button type="submit" class="ds-btn" style="width:100%;justify-content:center;"><i class="ri-send-plane-line"></i> Issue Missing Student Charges</button>
            </form>
            <?php else: ?>
                <div class="ds-note">Only a School Admin can issue student charges.</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="ds-alert ds-alert-warning" style="margin-bottom:0;"><i class="ri-information-line"></i> <?= esc($sp['issue_block']) ?></div>
        <?php endif; ?>

    <?php elseif ($isSplit): /* ── split, charges issued ── */ $plan = $sp['plan']; ?>
        <div class="bx-calc">
            <div><span>Charged</span><b><?= $usd($sp['charge_total']) ?></b></div>
            <div><span>Collected</span><b style="color:#059669;"><?= $usd($sp['collected']) ?></b></div>
            <div><span>Outstanding</span><b style="color:<?= $sp['outstanding'] > 0 ? '#dc2626' : 'inherit' ?>;"><?= $usd($sp['outstanding']) ?></b></div>
        </div>
        <div class="ds-section-label" style="border-top:none;padding-top:0;margin-top:0;">Student charges</div>
        <div class="bx-list">
            <?php foreach ($sp['charges'] as $c): ?>
                <div>
                    <span>
                        <?= esc(trim((string) $c['student_name']) ?: 'Student #' . (int) $c['student_id']) ?>
                        <small><a href="<?= base_url('admin/invoices/view/' . (int) $c['order_id']) ?>" style="color:#0369a1;font-weight:700;text-decoration:none;"><?= esc($c['bill_id'] ?: '#' . (int) $c['order_id']) ?></a>
                            · paid <?= $usd($c['paid_amount']) ?><?= (int) $c['pending_verifs'] > 0 ? ' · payment awaiting verification' : '' ?></small>
                    </span>
                    <span style="text-align:right;">
                        <b><?= $usd($c['payable_amount']) ?></b><br>
                        <span class="ds-badge-<?= esc($c['order_status'], 'attr') ?>"><?= esc(ucfirst((string) $c['order_status'])) ?></span>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($plan['error'] !== null): ?>
            <div class="ds-alert ds-alert-danger"><i class="ri-error-warning-line"></i> <?= esc($plan['error']) ?></div>
        <?php elseif ($sp['missing_only']): ?>
            <div class="ds-alert ds-alert-warning"><i class="ri-error-warning-line"></i> <?= $plural(count($plan['create']), 'eligible performer') ?> <?= count($plan['create']) === 1 ? 'has' : 'have' ?> no charge for this expense. Existing charges are not affected.</div>
            <div class="ds-section-label" style="border-top:none;padding-top:0;margin-top:0;">Missing student charges</div>
            <div class="bx-list">
                <?php foreach ($plan['create'] as $x): ?>
                    <div><span><?= esc($x['name']) ?><small>New charge</small></span><b><?= $usd($x['amount']) ?></b></div>
                <?php endforeach; ?>
            </div>
            <?php if ($canExpense): ?>
            <form method="post" action="<?= $base ?>/budget/issue/<?= (int) $event['id'] ?>/<?= $bid ?>"
                  onsubmit="return confirm('Issue <?= $plural(count($plan['create']), 'missing student charge') ?>? Existing charges are not changed.');">
                <?= csrf_field() ?>
                <div class="ds-field"><label class="ds-label">Due date <span style="font-weight:400;text-transform:none;">(optional)</span></label><input type="date" class="ds-input" name="due_date"></div>
                <button type="submit" class="ds-btn" style="width:100%;justify-content:center;"><i class="ri-send-plane-line"></i> Issue Missing Student Charges</button>
            </form>
            <?php else: ?>
                <div class="ds-note">Only a School Admin can issue student charges.</div>
            <?php endif; ?>
        <?php elseif ($plan['changes']): ?>
            <div class="ds-alert ds-alert-warning"><i class="ri-error-warning-line"></i> The performers or the amount changed since these charges were issued. Nothing has been altered — review the adjustment below.</div>
            <div class="ds-section-label" style="border-top:none;padding-top:0;margin-top:0;">Recalculate / Adjust will</div>
            <div class="bx-list">
                <?php foreach ($plan['cancel'] as $x): $c = $x['charge']; ?>
                    <div>
                        <span><?= esc(trim((string) $c['student_name']) ?: 'Student #' . (int) $c['student_id']) ?>
                            <small><?= $x['reason'] === 'performer_removed' ? 'No longer performing — cancel unpaid invoice' : 'Cancel unpaid invoice and re-issue' ?></small></span>
                        <b><?= $usd($c['payable_amount']) ?> → <?= $x['new_amount'] !== null && $x['new_amount'] > 0 ? $usd($x['new_amount']) : 'none' ?></b>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($plan['create'] as $x): if ($x['replaces'] !== null) { continue; } ?>
                    <div><span><?= esc($x['name']) ?><small>New charge</small></span><b><?= $usd($x['amount']) ?></b></div>
                <?php endforeach; ?>
                <?php foreach ($plan['locked'] as $c): ?>
                    <div><span><?= esc(trim((string) $c['student_name']) ?: 'Student #' . (int) $c['student_id']) ?><small>Has payments — left unchanged</small></span><b><?= $usd($c['payable_amount']) ?></b></div>
                <?php endforeach; ?>
                <?php foreach ($plan['keep'] as $c): ?>
                    <div><span><?= esc(trim((string) $c['student_name']) ?: 'Student #' . (int) $c['student_id']) ?><small>Unchanged</small></span><b><?= $usd($c['payable_amount']) ?></b></div>
                <?php endforeach; ?>
            </div>
            <?php if ($canExpense): ?>
            <form method="post" action="<?= $base ?>/budget/adjust/<?= (int) $event['id'] ?>/<?= $bid ?>"
                  onsubmit="return confirm('Apply this adjustment? Unpaid invoices listed above are cancelled and re-issued; invoices with payments are not touched.');">
                <?= csrf_field() ?>
                <div class="ds-field"><label class="ds-label">Due date for new charges <span style="font-weight:400;text-transform:none;">(optional)</span></label><input type="date" class="ds-input" name="due_date"></div>
                <button type="submit" class="ds-btn" style="width:100%;justify-content:center;"><i class="ri-refresh-line"></i> Recalculate / Adjust Student Charges</button>
            </form>
            <?php else: ?>
                <div class="ds-note">Only a School Admin can adjust student charges.</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="ds-note"><i class="ri-checkbox-circle-line" style="color:#059669;"></i> Charges match the current performers and amount.</div>
        <?php endif; ?>

        <?php if ($plan['error'] === null && $plan['unallocated'] > 0): ?>
            <div class="ds-note" style="margin-top:10px;"><?= $usd($plan['unallocated']) ?> of this expense is not allocated: every current performer already has a charge with payments, so it cannot be redistributed automatically.</div>
        <?php endif; ?>
        <?php foreach ($plan['orphans'] as $c): ?>
            <div class="ds-note" style="margin-top:10px;"><?= esc(trim((string) $c['student_name']) ?: 'Student #' . (int) $c['student_id']) ?> has paid toward this expense but is no longer a performer. The invoice is left as it is — refund it from Invoices if required.</div>
        <?php endforeach; ?>

    <?php else: /* ── school expense ── */ ?>
        <div class="bx-calc">
            <div><span>Actual</span><b><?= $usd($actual) ?></b></div>
            <div><span>Paid</span><b style="color:#059669;"><?= $usd($sc['paid']) ?></b></div>
            <div><span>Balance</span><b style="color:<?= $sc['balance'] > 0 ? '#dc2626' : 'inherit' ?>;"><?= $usd($sc['balance']) ?></b></div>
        </div>
        <p style="margin:0 0 12px;font-size:14.5px;">School Expense · <span class="<?= $badge[$sc['status']] ?>"><?= esc($labels[$sc['status']]) ?></span></p>

        <?php if (!empty($sc['payments'])): ?>
            <div class="ds-section-label" style="border-top:none;padding-top:0;margin-top:0;">Payments recorded</div>
            <div class="bx-list">
                <?php foreach ($sc['payments'] as $p): ?>
                    <div>
                        <span>
                            <?= esc(format_date($p['paid_on'])) ?> · <?= esc($methods[$p['method']] ?? ucfirst((string) $p['method'])) ?>
                            <small><?= !empty($p['paid_to']) ? 'Paid to ' . esc($p['paid_to']) : 'Payee not recorded' ?><?= !empty($p['reference']) ? ' · Ref ' . esc($p['reference']) : '' ?></small>
                            <?php if (!empty($p['notes'])): ?><small><?= esc($p['notes']) ?></small><?php endif; ?>
                        </span>
                        <span style="display:inline-flex;align-items:center;gap:8px;">
                            <b><?= $usd($p['amount']) ?></b>
                            <?php if ($canExpense): ?>
                            <form method="post" action="<?= $base ?>/budget/pay-delete/<?= (int) $event['id'] ?>/<?= $bid ?>/<?= (int) $p['id'] ?>" onsubmit="return confirm('Remove this recorded payment of <?= $usd($p['amount']) ?>?');" style="margin:0;">
                                <?= csrf_field() ?><button class="icon-btn ib-del" title="Remove payment"><i class="ri-delete-bin-line"></i></button>
                            </form>
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!$canExpense): ?>
            <div class="ds-note">Only a School Admin can record payments.</div>
        <?php elseif ($actual <= 0): ?>
            <div class="ds-alert ds-alert-warning" style="margin-bottom:0;"><i class="ri-information-line"></i> Enter the Actual amount for this expense (Edit) before recording a payment.</div>
        <?php elseif ($sc['balance'] <= 0): ?>
            <div class="ds-note"><i class="ri-checkbox-circle-line" style="color:#059669;"></i> This expense is fully paid.</div>
        <?php else: ?>
            <div class="ds-section-label"<?= empty($sc['payments']) ? ' style="border-top:none;padding-top:0;margin-top:0;"' : '' ?>>Record payment</div>
            <form method="post" action="<?= $base ?>/budget/pay/<?= (int) $event['id'] ?>/<?= $bid ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="idem_key" value="<?= bin2hex(random_bytes(16)) ?>">
                <div class="ds-field"><label class="ds-label">Amount $</label><input type="number" class="ds-input" name="amount" min="0.01" max="<?= esc(number_format($sc['balance'], 2, '.', ''), 'attr') ?>" step="0.01" value="<?= esc(number_format($sc['balance'], 2, '.', ''), 'attr') ?>" required></div>
                <div class="ds-field"><label class="ds-label">Payment date</label><input type="date" class="ds-input" name="paid_on" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></div>
                <div class="ds-field"><label class="ds-label">Payment method</label>
                    <select class="ds-select" name="method" required>
                        <?php foreach ($methods as $k => $v): ?><option value="<?= $k ?>"><?= esc($v) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="ds-field"><label class="ds-label">Paid to</label><input type="text" class="ds-input" name="paid_to" maxlength="200" placeholder="Vendor / organiser"></div>
                <div class="ds-field"><label class="ds-label">Reference number</label><input type="text" class="ds-input" name="reference" maxlength="255" placeholder="Transaction / check #"></div>
                <div class="ds-field"><label class="ds-label">Notes</label><input type="text" class="ds-input" name="notes" maxlength="500"></div>
                <button type="submit" class="ds-btn" style="width:100%;justify-content:center;"><i class="ri-bank-card-line"></i> Record Payment</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    </div>
</aside>
<?php endforeach; ?>

<!-- Add / Edit drawer (shared; id kept as budgetDrawer for ?open=add) -->
<?php
// After a refused add the form comes back refilled (withInput), so the admin can
// correct it — e.g. save a split that has no performers as a School Expense.
$oldResp = old('responsibility') === 'split' ? 'split' : 'school';
$oldCat  = in_array(old('category'), $bgtCats, true) ? old('category') : 'other';
?>
<div class="ev-drawer-bg" id="budgetDrawerBg" hidden onclick="closeDrawer('budgetDrawer')"></div>
<aside class="ds-drawer" id="budgetDrawer" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1">
    <div class="ds-drawer-hd">
        <span class="ds-drawer-title" id="budgetDrawerTitle"><i class="ri-add-line"></i> Add Budget / Expense</span>
        <button type="button" class="ds-modal-close" onclick="closeDrawer('budgetDrawer')"><i class="ri-close-line"></i></button>
    </div>
    <div class="ds-drawer-body">
        <form method="post" id="budgetForm" action="<?= $base ?>/budget/add/<?= (int) $event['id'] ?>">
            <?= csrf_field() ?>
            <?php /* One-time token: a double submit or replay of THIS form creates nothing (see createExpense). */ ?>
            <input type="hidden" name="idem_key" value="<?= bin2hex(random_bytes(16)) ?>">
            <div class="ds-field"><label class="ds-label">Item</label><input type="text" class="ds-input" name="item" id="bgItem" maxlength="255" placeholder="e.g. Van / Auditorium rental" value="<?= esc(old('item') ?? '', 'attr') ?>" required></div>
            <div class="ds-field"><label class="ds-label">Category</label>
                <select class="ds-select" name="category" id="bgCategory"><?php foreach ($bgtCats as $c): ?><option value="<?= $c ?>" <?= $c === $oldCat ? 'selected' : '' ?>><?= ucfirst($c) ?></option><?php endforeach; ?></select>
            </div>
            <div class="ds-field"><label class="ds-label">Estimated $</label><input type="number" class="ds-input" name="estimated" id="bgEstimated" min="0" step="0.01" placeholder="0.00" value="<?= esc(old('estimated') ?? '', 'attr') ?>"></div>
            <div class="ds-field"><label class="ds-label">Actual $</label><input type="number" class="ds-input" name="actual" id="bgActual" min="0" step="0.01" placeholder="0.00" value="<?= esc(old('actual') ?? '', 'attr') ?>" oninput="bxCalc()"></div>

            <?php if ($canExpense): ?>
            <div class="ds-field">
                <label class="ds-label">Expense responsibility</label>
                <label class="bx-radio">
                    <input type="radio" name="responsibility" value="school" id="bgRespSchool" <?= $oldResp === 'school' ? 'checked' : '' ?> onchange="bxCalc()">
                    <span><b>School Expense</b><small>The school pays the vendor. No student is charged.</small></span>
                </label>
                <label class="bx-radio">
                    <input type="radio" name="responsibility" value="split" id="bgRespSplit" <?= $oldResp === 'split' ? 'checked' : '' ?> onchange="bxCalc()">
                    <span><b>Split Among Performers</b><small>The Actual amount is divided equally among this event's student performers, and each is invoiced.</small></span>
                </label>
                <p class="ds-help" id="bgRespLock" hidden>Locked: this expense already has student charges or recorded school payments.</p>
            </div>
            <div id="bgSplitBox" hidden>
                <div class="bx-calc">
                    <div><span>Expense amount</span><b id="bxAmt">$0.00</b></div>
                    <div><span>Eligible performers</span><b><?= $nElig ?></b></div>
                    <div><span>Per student</span><b id="bxPer">—</b></div>
                </div>
                <p class="ds-help" id="bxFormula" style="margin:0 0 10px;"></p>
                <div class="ds-alert ds-alert-danger" id="bxNoPerf" hidden><i class="ri-error-warning-line"></i> <?= esc(\App\Services\EventExpenseService::MSG_NO_PERFORMERS) ?> Save it as a School Expense, or add student performers on the Performers tab first.</div>
                <div class="ds-field" id="bxDueField"><label class="ds-label">Due date for the student invoices <span style="font-weight:400;text-transform:none;">(optional)</span></label><input type="date" class="ds-input" name="due_date" id="bgDue" value="<?= esc(old('due_date') ?? '', 'attr') ?>"></div>
                <div class="ds-note" id="bxNote"></div>
            </div>
            <?php endif; ?>
        </form>
    </div>
    <div class="ds-drawer-ft">
        <button type="button" class="ds-btn-ghost" onclick="closeDrawer('budgetDrawer')">Cancel</button>
        <button type="submit" form="budgetForm" class="ds-btn" id="budgetSaveBtn"><i class="ri-save-line"></i> <span id="budgetSaveLbl">Add Expense</span></button>
    </div>
</aside>

<script>
// Search + category filter for BOTH renderings of the list (table and cards).
function bxFilter() {
    var q   = (document.getElementById('bgtSearch').value || '').toLowerCase().trim();
    var cat = document.getElementById('bgtCatF').value;
    ['bgtBody', 'bgtCards'].forEach(function (id) {
        var box = document.getElementById(id); if (!box) return;
        var rows = box.querySelectorAll('[data-row]'), shown = 0;
        rows.forEach(function (r) {
            var vis = (!q || (r.dataset.search || '').indexOf(q) >= 0) && (!cat || r.dataset.status === cat);
            r.style.display = vis ? '' : 'none';
            if (vis) shown++;
        });
        var none = box.querySelector('[data-nomatch]');
        if (none) none.style.display = (shown === 0 && rows.length > 0) ? '' : 'none';
    });
}

function bxFmt(cents) { return '$' + (cents / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

// 'add' or 'edit', and whether the line being edited is ALREADY a split line.
var bxMode = 'add', bxWasSplit = false;

// Keeps the drawer honest about what Save will do. The per-student figure mirrors
// EventExpenseService::splitAmount — whole cents, leftovers spread one each.
function bxCalc() {
    var splitEl = document.getElementById('bgRespSplit');
    var split   = !!(splitEl && splitEl.checked);
    // Saving bills the performers when a split line is ADDED, or when an existing
    // School Expense is switched to Split. Editing a line that is already split
    // never creates or changes a charge.
    var willCharge = split && (bxMode === 'add' || !bxWasSplit);
    var students   = BX_ELIGIBLE + (BX_ELIGIBLE === 1 ? ' Student' : ' Students');

    document.getElementById('budgetSaveLbl').textContent = willCharge && BX_ELIGIBLE > 0
        ? (bxMode === 'add' ? 'Add Expense & Charge ' : 'Save & Charge ') + students
        : (bxMode === 'add' ? 'Add Expense' : 'Save');
    document.getElementById('budgetSaveBtn').disabled = willCharge && BX_ELIGIBLE === 0;

    var box = document.getElementById('bgSplitBox'); if (!box) return;
    box.hidden = !split;
    if (!split) return;

    var cents = Math.max(0, Math.round((parseFloat(document.getElementById('bgActual').value) || 0) * 100));
    var per = document.getElementById('bxPer'), formula = document.getElementById('bxFormula');
    document.getElementById('bxAmt').textContent = bxFmt(cents);

    if (BX_ELIGIBLE === 0) {
        per.textContent = '—';
        formula.textContent = '';
    } else if (cents === 0) {
        per.textContent = '—';
        formula.textContent = 'Enter the Actual amount to see each student’s share.';
    } else {
        var base = Math.floor(cents / BX_ELIGIBLE), extra = cents - base * BX_ELIGIBLE;
        var each = extra === 0 ? bxFmt(base) : bxFmt(base) + '–' + bxFmt(base + 1);
        per.textContent = each;
        formula.textContent = bxFmt(cents) + ' ÷ ' + BX_ELIGIBLE + ' = ' + each + '/student'
            + (extra === 0 ? '' : ' (odd cents are spread so the total is exactly ' + bxFmt(cents) + ')');
    }

    document.getElementById('bxNoPerf').hidden   = !(willCharge && BX_ELIGIBLE === 0);
    document.getElementById('bxDueField').hidden = !willCharge;
    document.getElementById('bxNote').innerHTML  = willCharge
        ? 'Saving <b>immediately</b> creates one invoice per eligible performer and notifies each family, who can pay from their portal. Guests and cancelled performers are not charged.'
        : 'Saving this edit does not create or change any student charge. Use the item’s panel on the list to issue missing charges or to recalculate.';
}

function bxSetResponsibility(value, locked) {
    var school = document.getElementById('bgRespSchool'), split = document.getElementById('bgRespSplit');
    if (school) {                                         // absent for a role without the choice
        school.checked = value !== 'split';
        split.checked  = value === 'split';
        // A disabled radio posts nothing, and the server then keeps the stored value.
        school.disabled = split.disabled = !!locked;
        document.getElementById('bgRespLock').hidden = !locked;
    }
    bxCalc();
}

function openAddBudget() {
    bxMode = 'add'; bxWasSplit = false;
    document.getElementById('budgetForm').action = BUDGET_ADD_URL;
    document.getElementById('budgetDrawerTitle').innerHTML = '<i class="ri-add-line"></i> Add Budget / Expense';
    document.getElementById('bgItem').value = '';
    document.getElementById('bgCategory').value = 'other';
    document.getElementById('bgEstimated').value = '';
    document.getElementById('bgActual').value = '';
    if (document.getElementById('bgDue')) document.getElementById('bgDue').value = '';
    bxSetResponsibility('school', false);
    openDrawer('budgetDrawer');
}
function openEditBudget(d) {
    bxMode = 'edit'; bxWasSplit = d.responsibility === 'split';
    document.getElementById('budgetForm').action = BUDGET_UPDATE_BASE + '/' + d.id;
    document.getElementById('budgetDrawerTitle').innerHTML = '<i class="ri-edit-line"></i> Edit Budget / Expense';
    document.getElementById('bgItem').value = d.item || '';
    document.getElementById('bgCategory').value = d.category || 'other';
    document.getElementById('bgEstimated').value = d.estimated || '';
    document.getElementById('bgActual').value = d.actual || '';
    if (document.getElementById('bgDue')) document.getElementById('bgDue').value = '';
    bxSetResponsibility(d.responsibility, d.locked === '1');
    openDrawer('budgetDrawer');
}

// A second click while the first submit is still in flight is the commonest
// duplicate; the one-time token is what actually guarantees nothing is doubled.
document.getElementById('budgetForm').addEventListener('submit', function () {
    var btn = document.getElementById('budgetSaveBtn');
    setTimeout(function () { btn.disabled = true; }, 0);
});

document.addEventListener('DOMContentLoaded', function () {
    bxCalc();     // reflect a refilled form (?open=add after a refused add)
    // A failed issue/adjust/payment comes back as ?manage=<line id>: reopen that
    // line's own panel. Deferred because openDrawer() is defined after this partial.
    var id = new URLSearchParams(location.search).get('manage');
    if (id && document.getElementById('bxDrawer' + id)) openDrawer('bxDrawer' + id);
});
</script>
