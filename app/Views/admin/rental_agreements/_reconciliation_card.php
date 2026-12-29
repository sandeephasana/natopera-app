<?php
/**
 * Business Case 6 — Month-End Reconciliation breakdown (V-RECON-001).
 *
 * Single partial reused by THREE call sites, so the financial breakdown is
 * written and styled exactly once:
 *   - RentalAgreements::reconciliationPreview() — mode='preview', a LIVE,
 *     never-persisted calculation, loaded into the agreement view page via
 *     fetch()+innerHTML.
 *   - RentalAgreements::reconciliationView()     — mode='finalized'|'superseded',
 *     a persisted, immutable row (financial figures reconstructed from its
 *     own frozen calculation_snapshot, never recomputed).
 *   - admin/rental_billing/portal_invoice.php    — mode='affiliate', the
 *     SAME finalized-row rendering, but with every admin control (Preview /
 *     Finalize / correction) structurally absent from this template, not
 *     merely hidden — there is nothing here for an affiliate to act on.
 *
 * @var string     $mode    'preview'|'finalized'|'superseded'|'affiliate'|'error'
 * @var array      $ag      the rental agreement row
 * @var array      $period  ['key','start','end','label']
 * @var array|null $invoice the nato_rental_payments row (present in preview mode)
 * @var array      $result  the reconcile() breakdown (live, or decoded from calculation_snapshot)
 * @var array|null $reconciliation the persisted nato_rental_reconciliations row (null in preview mode)
 * @var bool       $periodEnded
 * @var bool       $standalone  true when rendered as its own page (reconciliationView), not an AJAX fragment
 * @var string|null $message  error mode only
 */
$standalone = $standalone ?? false;
$usd = fn($v) => '$' . number_format((float) ($v ?? 0), 2);
$hrs = fn($v) => rtrim(rtrim(number_format((float) ($v ?? 0), 2), '0'), '.') . ' h';
?>
<style>
.mrec{font-family:inherit;}
.mrec-hd{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;}
.mrec-hd h4{margin:0;font-size:15px;font-weight:900;color:var(--text-primary,#111111);}
.mrec-badge{border-radius:20px;padding:3px 10px;font-size:12.5px;font-weight:800;display:inline-block;}
.mrec-badge.preview{background:#e0f2fe;color:#0369a1;}
.mrec-badge.finalized{background:#d1fae5;color:#065f46;}
.mrec-badge.superseded{background:#f3f4f6;color:#6b7280;}
.mrec-badge.affiliate{background:#d1fae5;color:#065f46;}
.mrec-err{background:#fef2f2;border:1px solid #fca5a5;color:#b91c1c;border-radius:10px;padding:10px 14px;font-size:14.5px;}
.mrec-rows{display:flex;flex-direction:column;gap:0;border:1px solid var(--border-color,#e5e7eb);border-radius:12px;overflow:hidden;margin-bottom:12px;}
.mrec-row{display:flex;justify-content:space-between;gap:10px;padding:8px 14px;font-size:14.5px;border-bottom:1px solid var(--border-color,#f1f2f4);}
.mrec-row:last-child{border-bottom:none;}
.mrec-row .lbl{color:var(--text-secondary,#555);font-weight:700;}
.mrec-row .val{font-weight:800;color:var(--text-primary,#111111);font-variant-numeric:tabular-nums;white-space:nowrap;}
.mrec-row.credit .val{color:#059669;}
.mrec-row.charge .val{color:#b45309;}
.mrec-row.total{background:var(--bg-secondary,#f9fafb);}
.mrec-row.final .val{font-size:16px;}
.mrec-row.final.up .val{color:#b45309;}
.mrec-row.final.down .val{color:#059669;}
.mrec-sub{font-size:12px;color:var(--text-secondary,#555);font-weight:600;}
.mrec-sec{margin-top:6px;}
.mrec-sec h5{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:var(--text-secondary,#555);margin:0 0 6px;}
.mrec-entry{display:flex;justify-content:space-between;gap:10px;font-size:13.5px;padding:6px 0;border-bottom:1px dashed var(--border-color,#f2f2f3);}
.mrec-entry:last-child{border-bottom:none;}
.mrec-entry .zero{color:var(--text-secondary,#555);}
.mrec-empty{font-size:13.5px;color:var(--text-secondary,#555);padding:4px 0;}
.mrec-actions{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;}
.mrec-note{font-size:12.5px;color:var(--text-secondary,#555);margin-top:8px;}
</style>
<div class="mrec">
<?php if ($mode === 'error'): ?>
    <div class="mrec-err"><i class="ri-error-warning-line"></i> <?= esc($message) ?></div>
<?php else: ?>
    <div class="mrec-hd">
        <h4><i class="ri-scales-3-line"></i> <?= esc($period['label']) ?> Reconciliation</h4>
        <span class="mrec-badge <?= esc($mode, 'attr') ?>"><?php
            echo match ($mode) {
                'preview'    => 'Live Preview — not saved',
                'finalized'  => 'Finalized',
                'superseded' => 'Superseded — see correction',
                'affiliate'  => 'Finalized',
                default      => ucfirst($mode),
            };
        ?></span>
    </div>

    <div class="mrec-rows">
        <div class="mrec-row"><span class="lbl">Original Invoice<?= !empty($invoice['invoice_number']) ? ' (' . esc($invoice['invoice_number']) . ')' : '' ?></span><span class="val"><?= $usd($result['original_amount']) ?></span></div>
        <div class="mrec-row"><span class="lbl">Original Scheduled Hours</span><span class="val"><?= $hrs($result['original_scheduled_hours']) ?></span></div>

        <div class="mrec-row"><span class="lbl">Cancelled Hours</span><span class="val"><?= $hrs($result['cancelled_hours']) ?></span></div>
        <div class="mrec-row credit"><span class="lbl">Cancellation Credit</span><span class="val">−<?= $usd($result['cancellation_credit'] ?? 0) ?></span></div>

        <div class="mrec-row"><span class="lbl">Rescheduled — Net Hours</span><span class="val"><?= ($result['rescheduled_net_hours'] ?? 0) > 0 ? '+' : '' ?><?= $hrs($result['rescheduled_net_hours']) ?></span></div>
        <?php if (($result['reschedule_charge'] ?? 0) > 0): ?><div class="mrec-row charge"><span class="lbl">Reschedule Charge</span><span class="val">+<?= $usd($result['reschedule_charge']) ?></span></div><?php endif; ?>
        <?php if (($result['reschedule_credit'] ?? 0) > 0): ?><div class="mrec-row credit"><span class="lbl">Reschedule Credit</span><span class="val">−<?= $usd($result['reschedule_credit']) ?></span></div><?php endif; ?>

        <div class="mrec-row"><span class="lbl">New Additional Hours <span class="mrec-sub">(<?= $hrs($result['already_included_additional_hours'] ?? 0) ?> already on the invoice)</span></span><span class="val"><?= $hrs($result['additional_hours_new']) ?></span></div>
        <div class="mrec-row charge"><span class="lbl">Additional Charge</span><span class="val">+<?= $usd($result['additional_charge'] ?? 0) ?></span></div>

        <div class="mrec-row total"><span class="lbl">Total Credits</span><span class="val" style="color:#059669;">−<?= $usd($result['credit_amount']) ?></span></div>
        <div class="mrec-row total"><span class="lbl">Total Charges</span><span class="val" style="color:#b45309;">+<?= $usd($result['additional_charge_amount']) ?></span></div>
        <div class="mrec-row total"><span class="lbl">Net Adjustment</span><span class="val" style="color:<?= $result['net_adjustment'] < 0 ? '#059669' : (($result['net_adjustment'] ?? 0) > 0 ? '#b45309' : 'inherit') ?>;"><?= $result['net_adjustment'] > 0 ? '+' : '' ?><?= $usd($result['net_adjustment']) ?></span></div>
        <div class="mrec-row final <?= $result['net_adjustment'] > 0 ? 'up' : ($result['net_adjustment'] < 0 ? 'down' : '') ?>"><span class="lbl">Final Amount</span><span class="val"><?= $usd($result['final_amount']) ?></span></div>
    </div>

    <?php if (!empty($result['cancelled_entries'])): ?>
    <div class="mrec-sec"><h5>Cancelled Sessions</h5>
        <?php foreach ($result['cancelled_entries'] as $e): ?>
        <div class="mrec-entry"><span><?= date('D, M d', strtotime($e['original_date'])) ?> · <?= esc($e['start']) ?> – <?= esc($e['end']) ?><?= $e['reason'] ? ' — ' . esc($e['reason']) : '' ?></span><span>−<?= $hrs($e['hours']) ?></span></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($result['rescheduled_entries'])): ?>
    <div class="mrec-sec"><h5>Rescheduled Sessions</h5>
        <?php foreach ($result['rescheduled_entries'] as $e): ?>
        <div class="mrec-entry">
            <span><?= date('D, M d', strtotime($e['original_date'])) ?> <?= esc($e['original_start']) ?>–<?= esc($e['original_end']) ?> (<?= $hrs($e['original_hours']) ?>)
                → <?= $e['makeup_date'] ? date('D, M d', strtotime($e['makeup_date'])) : '?' ?> <?= esc($e['makeup_start'] ?? '?') ?>–<?= esc($e['makeup_end'] ?? '?') ?> (<?= $hrs($e['makeup_hours']) ?>)</span>
            <span class="<?= $e['net_hours'] == 0 ? 'zero' : '' ?>"><?= $e['net_hours'] == 0 ? '$0.00' : (($e['net_hours'] > 0 ? '+' : '−') . $hrs(abs($e['net_hours']))) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($result['missed_entries'])): ?>
    <div class="mrec-sec"><h5>Missed Sessions <span class="mrec-sub">(not credited)</span></h5>
        <?php foreach ($result['missed_entries'] as $e): ?>
        <div class="mrec-entry"><span><?= date('D, M d', strtotime($e['original_date'])) ?> · <?= esc($e['start']) ?> – <?= esc($e['end']) ?></span><span class="zero">$0.00</span></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($result['additional_entries'])): ?>
    <div class="mrec-sec"><h5>Additional-Hour Requests in this Period</h5>
        <?php foreach ($result['additional_entries'] as $e): ?>
        <div class="mrec-entry"><span><?= date('D, M d', strtotime($e['date'])) ?> · <?= esc($e['start']) ?> – <?= esc($e['end']) ?></span><span><?= $hrs($e['hours']) ?></span></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (empty($result['cancelled_entries']) && empty($result['rescheduled_entries']) && empty($result['missed_entries']) && empty($result['additional_entries'])): ?>
        <div class="mrec-empty">No cancellations, reschedules, missed sessions, or additional hours were recorded for this period — the invoice stands unchanged.</div>
    <?php endif; ?>

    <?php if (in_array($mode, ['finalized', 'superseded', 'affiliate'], true) && $reconciliation): ?>
        <div class="mrec-note">
            Reconciliation #<?= (int) $reconciliation['id'] ?> · finalized <?= date('M d, Y', strtotime($reconciliation['finalized_at'])) ?>
            <?= $mode === 'superseded' ? ' · superseded — see the correction for the effective figures.' : '' ?>
        </div>
    <?php elseif ($mode === 'preview'): ?>
        <div class="mrec-note">This is a live calculation — nothing has been saved. Finalizing recalculates it again, server-side, at the moment you finalize.</div>
    <?php endif; ?>
<?php endif; ?>
</div>
