<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Rental-affiliate portal — My Agreements (read-only).
 *
 * @var array $agreements  this affiliate's agreements (getAgreements + slots, weekly_hours, display_status)
 * @var array $locNames    [location_id => name] for slots that carry a studio
 */
use App\Services\RentalAgreementBillingService as RAB;

$fmtDate = fn($d) => $d ? date('M d, Y', strtotime($d)) : null;
$statusMeta = [
    'active'     => ['Active',     'ri-checkbox-circle-line', 'success'],
    'suspended'  => ['Suspended',  'ri-pause-circle-line',    'warning'],
    'terminated' => ['Terminated', 'ri-close-circle-line',    'danger'],
    'expired'    => ['Expired',    'ri-time-line',            'muted'],
];
?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;}

.ag-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(380px,1fr));gap:16px;}
/* V5.8.000 phones: fluid single column */
@media(max-width:600px){.ag-grid{grid-template-columns:minmax(0,1fr)!important;}}

.ag-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:20px;box-shadow:var(--shadow-card);overflow:hidden;display:flex;flex-direction:column;transition:transform .15s,box-shadow .15s;}
.ag-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-card-lg);}

.ag-top{background:linear-gradient(135deg,#202328,#0c4a6e);padding:18px 20px;position:relative;overflow:hidden;color:#fff;}
.ag-top::after{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 70% 100% at 100% 0%,rgba(125, 211, 252,.28) 0,transparent 70%);}
.ag-top-row{display:flex;align-items:flex-start;gap:10px;position:relative;z-index:1;}
.ag-top-ic{width:38px;height:38px;flex:0 0 auto;border-radius:11px;background:rgba(255,255,255,.14);display:flex;align-items:center;justify-content:center;font-size:19px;}
.ag-no{font-size:18px;font-weight:900;}
.ag-school{font-size:14px;color:rgba(255,255,255,.65);margin-top:1px;}
.ag-status{margin-left:auto;display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:900;text-transform:uppercase;letter-spacing:.4px;border-radius:20px;padding:4px 11px;white-space:nowrap;}
.ag-status.success{background:rgba(16,185,129,.22);color:#6ee7b7;}
.ag-status.warning{background:rgba(245,158,11,.22);color:#fcd34d;}
.ag-status.danger{background:rgba(239,68,68,.22);color:#fca5a5;}
.ag-status.muted{background:rgba(255,255,255,.14);color:rgba(255,255,255,.75);}
.ag-term{font-size:14px;color:rgba(255,255,255,.75);margin-top:12px;position:relative;z-index:1;}
.ag-term b{color:#fff;}

.ag-body{padding:16px 20px 18px;flex:1;display:flex;flex-direction:column;gap:14px;}

.ag-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;}
.ag-stat{background:var(--bg-card-2);border-radius:12px;padding:9px 10px;text-align:center;}
.ag-stat .v{font-size:17px;font-weight:900;color:var(--text-primary);line-height:1.15;}
.ag-stat .k{font-size:11.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-top:2px;}

.ag-sec-lbl{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px;}
.ag-chips{display:flex;flex-wrap:wrap;gap:6px;}
.ag-chip{display:inline-flex;align-items:center;gap:5px;background:var(--bg-info);color:var(--color-info);border-radius:9px;padding:5px 10px;font-size:13.5px;font-weight:700;white-space:nowrap;}
.ag-studio{display:inline-flex;align-items:center;gap:5px;font-size:14.5px;font-weight:700;color:var(--text-body);}

.ag-ft{display:flex;gap:8px;padding:14px 20px;border-top:1px solid var(--border-2);background:var(--bg-card-2);margin-top:auto;}
.ag-ft a{flex:1;justify-content:center;}
</style>

<div class="pg">
    <div class="ds-page-hd">
        <div>
            <h1 class="ds-page-title">My Agreements</h1>
            <p class="ds-page-sub">Your studio rental agreements with the school</p>
        </div>
    </div>

    <?php if (empty($agreements)): ?>
        <div class="ds-empty"><i class="ri-file-paper-2-line"></i><p>No rental agreements yet. Contact your school admin.</p></div>
    <?php else: ?>
    <div class="ag-grid">
        <?php foreach ($agreements as $a):
            $studios = [];
            foreach ($a['slots'] as $s) {
                $n = $locNames[(int) ($s['location_id'] ?? 0)] ?? null;
                if ($n) { $studios[$n] = true; }
            }
            $type = $a['billing_type'] ?: 'hourly';
            $sm   = $statusMeta[$a['display_status']] ?? [ucfirst($a['display_status']), 'ri-information-line', 'muted'];
        ?>
        <div class="ag-card">
            <div class="ag-top">
                <div class="ag-top-row">
                    <div class="ag-top-ic"><i class="ri-file-paper-2-line"></i></div>
                    <div>
                        <div class="ag-no">Agreement #<?= (int) $a['id'] ?></div>
                        <div class="ag-school"><?= esc($a['school_name'] ?? '—') ?></div>
                    </div>
                    <span class="ag-status <?= $sm[2] ?>"><i class="<?= $sm[1] ?>"></i> <?= esc($sm[0]) ?></span>
                </div>
                <div class="ag-term">
                    <b><?= esc($fmtDate($a['agreement_start_date']) ?? '—') ?></b> → <b><?= esc($fmtDate($a['agreement_end_date']) ?? 'Open-ended') ?></b>
                </div>
            </div>

            <div class="ag-body">
                <div class="ag-stats">
                    <div class="ag-stat"><div class="v"><?= $a['weekly_hours'] > 0 ? esc(RAB::hoursLabel($a['weekly_hours'])) : '—' ?></div><div class="k">Per Week</div></div>
                    <div class="ag-stat"><div class="v">$<?= number_format((float) $a['hourly_rate'], 2) ?></div><div class="k"><?= $type === 'hourly' ? 'Per Hour' : esc(ucfirst($type)) ?></div></div>
                    <div class="ag-stat"><div class="v"><?= esc(ucfirst($a['billing_frequency'])) ?></div><div class="k">Billing</div></div>
                </div>

                <div>
                    <div class="ag-sec-lbl">Weekly Schedule</div>
                    <?php if ($a['slots']): ?>
                    <div class="ag-chips">
                        <?php foreach ($a['slots'] as $s): ?>
                        <span class="ag-chip"><i class="ri-time-line"></i> <?= esc(substr(RAB::DAYS[$s['day']], 0, 3)) ?> <?= esc(RAB::fmt($s['start'])) ?>–<?= esc(RAB::fmt($s['end'])) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <span class="muted" style="font-size:14px;color:var(--text-secondary);">No weekly slots yet</span>
                    <?php endif; ?>
                </div>

                <?php if ($studios): ?>
                <div class="ag-studio"><i class="ri-home-office-line" style="color:var(--accent-text);"></i> <?= esc(implode(', ', array_keys($studios))) ?></div>
                <?php endif; ?>
            </div>

            <div class="ag-ft">
                <a class="ds-btn-ghost ds-btn-sm" href="<?= base_url('admin/rental-agreements/view/' . (int) $a['id']) ?>"><i class="ri-eye-line"></i> View Details</a>
                <a class="ds-btn-ghost ds-btn-sm" href="<?= base_url('admin/rental-agreements/pdf/' . (int) $a['id']) ?>" target="_blank"><i class="ri-printer-line"></i> PDF</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
