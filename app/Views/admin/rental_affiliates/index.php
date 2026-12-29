<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Rental Affiliates — school-side list (V7.2.000 card grid).
 *
 * One card per rental affiliate: identity + contact, a KPI tile strip
 * (Students / Classes / Booked slots / Outstanding), the current rental
 * AGREEMENT strip (rate, billing, weekly schedule hours, expiry), attention
 * chips (slot approvals, rental requests, overdue invoices, resources out) and
 * every action — View, Agreement, Billing, Schedules, Edit, Suspend/Activate.
 * Same data source as before (TenantModel::getRentalAffiliates) plus three
 * batched context lookups from the controller. Same visual language as the
 * Affiliates card grid, blue-accented for the rental domain.
 *
 * @var array $rentals
 * @var array $filters
 * @var array $agreements [affiliate_id => current agreement row + slot_count/weekly_hours_calc/days_to_end]
 * @var array $billing    [affiliate_id => ['open_invoices','outstanding','overdue']]
 * @var array $ops        [affiliate_id => ['booked','pending_slots','resources_out','pending_requests']]
 */
$agreements ??= []; $billing ??= []; $ops ??= [];
$total     = count($rentals);
$active    = count(array_filter($rentals, fn($r) => $r['status'] === 'active'));
$suspended = count(array_filter($rentals, fn($r) => $r['status'] === 'suspended'));
$inactive  = count(array_filter($rentals, fn($r) => $r['status'] === 'inactive'));
$students  = (int) array_sum(array_column($rentals, 'student_count'));
$classes   = (int) array_sum(array_column($rentals, 'class_count'));
$withAgr   = count(array_filter($rentals, fn($r) => isset($agreements[(int) $r['id']])));
$expiring  = count(array_filter($agreements, fn($a) => $a['days_to_end'] !== null && $a['days_to_end'] >= 0 && $a['days_to_end'] <= 30));
$noSched   = count(array_filter($agreements, fn($a) => (int) $a['slot_count'] === 0 && ($a['billing_type'] ?? 'hourly') === 'hourly'));
$hoursWk   = round(array_sum(array_map(fn($a) => (float) $a['weekly_hours_calc'], $agreements)), 2);
$owed      = round(array_sum(array_map(fn($b) => (float) $b['outstanding'], $billing)), 2);
$openInv   = (int) array_sum(array_map(fn($b) => (int) $b['open_invoices'], $billing));
$overdue   = (int) array_sum(array_map(fn($b) => (int) $b['overdue'], $billing));
$pendSlots = (int) array_sum(array_map(fn($o) => (int) $o['pending_slots'], $ops));
$pendReq   = (int) array_sum(array_map(fn($o) => (int) $o['pending_requests'], $ops));
$hasFilter = ($filters['search'] ?? '') !== '' || ($filters['status'] ?? '') !== '';
$usd       = static fn($v): string => '$' . number_format((float) $v, 2);
$hrs       = static fn(float $h): string => rtrim(rtrim(number_format($h, 2), '0'), '.') . ' h';
$initial   = static function (string $name): string { $name = trim($name); return $name === '' ? '#' : mb_strtoupper(mb_substr($name, 0, 1)); };
$phone     = static function (array $a): string { $n = trim((string) ($a['phone'] ?? '')); if ($n === '') return ''; $cc = trim((string) ($a['phone_country_code'] ?? '')); return ($cc !== '' ? '+' . ltrim($cc, '+') . ' ' : '') . $n; };
?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
:root {
  --ra-bg: var(--bg-primary, #f5f6f8);
  --ra-card: var(--bg-card, #fff);
  --ra-card-2: var(--bg-card-2, #f8fafc);
  --ra-text: var(--text-primary, #111111);
  --ra-text-sec: var(--text-secondary, #6b7280);
  --ra-muted: var(--text-faint, #9ca3af);
  --ra-border: var(--border-color, #e5e7eb);
  --ra-blue: #0284c7;
  --ra-blue-2: #38bdf8;
  --ra-blue-bg: #e0f2fe;
}
.ra-wrap { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background: var(--ra-bg); min-height: 100vh; padding: 22px 24px 70px; color: var(--ra-text); }
.ra-wrap * { box-sizing: border-box; }

/* ── Header ─────────────────────────────────────────────────────────────── */
.ra-header { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
.ra-header h1 { font-size: 27px; font-weight: 900; margin: 0 0 3px; letter-spacing: -.4px; display: flex; align-items: center; gap: 10px; }
.ra-header p { font-size: 15px; color: var(--ra-text-sec); margin: 0; font-weight: 500; }
.ra-header-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.ra-btn { display: inline-flex; align-items: center; gap: 7px; border-radius: 12px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; transition: .18s; font-family: inherit; border: 1.5px solid transparent; white-space: nowrap; line-height: 1; }
.ra-btn i { font-size: 17px; }
.ra-btn-primary { background: var(--accent-grad); color: #fff; box-shadow: 0 4px 16px rgba(2,132,199,.28); }
.ra-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(2,132,199,.38); }
.ra-btn-secondary { background: var(--ra-card); color: var(--ra-text); border-color: var(--ra-border); }
.ra-btn-secondary:hover { border-color: var(--ra-blue); color: var(--ra-blue); transform: translateY(-1px); }

/* ── Alerts ─────────────────────────────────────────────────────────────── */
.ra-alert { border-radius: 14px; padding: 12px 16px; margin-bottom: 18px; font-size: 15px; font-weight: 700; display: flex; align-items: center; gap: 9px; border: 1px solid; }
.ra-alert-ok  { background: #d1fae5; border-color: #6ee7b7; color: #065f46; }
.ra-alert-err { background: #fee2e2; border-color: #fca5a5; color: #b91c1c; }

/* ── Summary KPIs ───────────────────────────────────────────────────────── */
.ra-kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 18px; }
.ra-kpi { background: var(--ra-card); border-radius: 16px; border: 1px solid var(--ra-border); padding: 14px 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 2px 10px rgba(17, 24, 39,.05); position: relative; overflow: hidden; transition: transform .2s, box-shadow .2s; text-decoration: none; color: inherit; }
.ra-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(17, 24, 39,.09); }
.ra-kpi-ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; flex: 0 0 auto; }
.ra-kpi-val { font-size: 24px; font-weight: 900; line-height: 1.05; letter-spacing: -.3px; font-variant-numeric: tabular-nums; }
.ra-kpi-lbl { font-size: 12.5px; font-weight: 800; color: var(--ra-text-sec); text-transform: uppercase; letter-spacing: .7px; margin-top: 3px; }
.ra-kpi-sub { font-size: 13px; color: var(--ra-muted); font-weight: 600; margin-top: 2px; }
.ra-kpi-deco { position: absolute; right: -10px; bottom: -12px; width: 60px; height: 60px; border-radius: 50%; opacity: .07; }

/* ── Toolbar ────────────────────────────────────────────────────────────── */
.ra-toolbar { background: var(--ra-card); border: 1px solid var(--ra-border); border-radius: 16px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; padding: 12px 14px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(17, 24, 39,.04); }
.ra-search { flex: 1 1 260px; position: relative; }
.ra-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--ra-muted); font-size: 17px; pointer-events: none; }
.ra-search input { width: 100%; padding: 9px 12px 9px 36px; border: 1.5px solid var(--ra-border); border-radius: 11px; font-size: 15px; font-family: inherit; outline: none; background: var(--ra-card-2); color: var(--ra-text); transition: .18s; }
.ra-search input:focus, .ra-select select:focus { border-color: var(--ra-blue); background: var(--ra-card); box-shadow: 0 0 0 3px rgba(2,132,199,.12); }
.ra-select select { padding: 9px 34px 9px 12px; border: 1.5px solid var(--ra-border); border-radius: 11px; font-size: 15px; font-family: inherit; outline: none; background: var(--ra-card-2) url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%239a97ad' stroke-width='2.5'><path d='M6 9l6 6 6-6'/></svg>") no-repeat right 12px center; color: var(--ra-text); appearance: none; -webkit-appearance: none; cursor: pointer; min-width: 150px; }
.ra-btn-search { background: var(--ra-blue); color: #fff; padding: 9px 16px; border-radius: 11px; }
.ra-btn-search:hover { background: #2b2f36; }
.ra-btn-reset { color: var(--ra-text-sec); background: transparent; border-color: transparent; padding: 9px 10px; }
.ra-btn-reset:hover { color: var(--ra-text); background: var(--ra-card-2); }
.ra-result { margin-left: auto; font-size: 14px; font-weight: 700; color: var(--ra-text-sec); white-space: nowrap; }

/* ── Card grid ──────────────────────────────────────────────────────────── */
.ra-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 16px; }
.ra-item { background: var(--ra-card); border: 1px solid var(--ra-border); border-radius: 20px; box-shadow: 0 2px 12px rgba(17, 24, 39,.05); display: flex; flex-direction: column; overflow: hidden; transition: transform .18s, box-shadow .18s; }
.ra-item:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(17, 24, 39,.10); }
.ra-item.suspended, .ra-item.inactive { opacity: .84; }
.ra-item-hd { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding: 16px 18px 12px; }
.ra-who { display: flex; align-items: center; gap: 12px; min-width: 0; }
.ra-av { width: 46px; height: 46px; border-radius: 13px; overflow: hidden; background: linear-gradient(135deg, #e0f2fe, #bae6fd); display: grid; place-items: center; font-size: 20px; font-weight: 800; color: var(--ra-blue); flex: 0 0 auto; }
.ra-av img { width: 100%; height: 100%; object-fit: cover; }
.ra-name { font-weight: 900; font-size: 17px; color: var(--ra-text); text-decoration: none; letter-spacing: -.2px; display: block; line-height: 1.25; }
.ra-name:hover { color: var(--ra-blue); }
.ra-meta { font-size: 13px; color: var(--ra-muted); font-weight: 600; margin-top: 4px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.ra-meta i { font-size: 14px; }
.ra-badge { border-radius: 20px; padding: 4px 11px 4px 9px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; flex: 0 0 auto; }
.ra-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .85; }
.ra-badge.active    { background: #d1fae5; color: #065f46; }
.ra-badge.suspended { background: #fee2e2; color: #991b1b; }
.ra-badge.inactive  { background: #f1f5f9; color: #475569; }

.ra-contact { display: flex; gap: 14px; flex-wrap: wrap; align-items: center; padding: 0 18px 12px; font-size: 14.5px; color: var(--ra-text-sec); }
.ra-contact a { color: var(--ra-text); text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; min-width: 0; }
.ra-contact a:hover { color: var(--ra-blue); }
.ra-contact i { color: var(--ra-muted); font-size: 15px; }
.ra-contact .warn { color: #b45309; font-weight: 700; }

/* KPI tiles inside the card */
.ra-tiles { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; padding: 0 18px 12px; }
.ra-tile { background: var(--ra-card-2); border: 1px solid var(--ra-border); border-radius: 13px; padding: 10px 8px; text-align: center; text-decoration: none; color: var(--ra-text); transition: .15s; min-width: 0; }
a.ra-tile:hover { border-color: currentColor; transform: translateY(-1px); }
.ra-tile b { display: block; font-size: 21px; font-weight: 900; line-height: 1.05; font-variant-numeric: tabular-nums; letter-spacing: -.3px; }
.ra-tile span { display: block; font-size: 11.5px; font-weight: 800; color: var(--ra-muted); text-transform: uppercase; letter-spacing: .5px; margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ra-tile.students b { color:#0369a1; } .ra-tile.classes b { color: #059669; } .ra-tile.slots b { color: var(--ra-blue); }
.ra-tile.money b { color: #b45309; font-size: 18px; } .ra-tile.money.clear b { color: #059669; }
.ra-tile.zero b { color: var(--ra-muted); }

/* Agreement strip */
.ra-agr { margin: 0 18px 12px; border-radius: 13px; padding: 10px 12px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: 14px; }
.ra-agr .l { display: flex; align-items: center; gap: 9px; min-width: 0; }
.ra-agr .l i { font-size: 18px; flex: 0 0 auto; }
.ra-agr .t { font-weight: 800; }
.ra-agr .d { font-size: 13px; opacity: .85; margin-top: 1px; }
.ra-agr a { font-weight: 800; text-decoration: none; white-space: nowrap; display: inline-flex; align-items: center; gap: 4px; color: inherit; }
.ra-agr a:hover { text-decoration: underline; }
.ra-agr.ok   { background: #e7f8f0; color: #14532d; }
.ra-agr.warn { background: #fff7e6; color: #7c4a03; }
.ra-agr.none { background: #f1f5f9; color: #475569; }

/* Attention chips */
.ra-chips { display: flex; gap: 6px; flex-wrap: wrap; padding: 0 18px 12px; }
.ra-chip { display: inline-flex; align-items: center; gap: 5px; border-radius: 8px; padding: 4px 9px; font-size: 13px; font-weight: 800; text-decoration: none; color: inherit; }
.ra-chip i { font-size: 15px; }
.ra-chip.amber { background: #fef3c7; color: #92400e; } .ra-chip.red { background: #fee2e2; color: #991b1b; } .ra-chip.blue { background: var(--ra-blue-bg); color: #0369a1; } .ra-chip.grey { background: #f1f5f9; color: #475569; }
.ra-chip:hover { filter: brightness(.96); }

/* Actions */
.ra-item-ft { margin-top: auto; border-top: 1px solid var(--ra-border); background: var(--ra-card-2); padding: 10px 14px; display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
.act-btn { display: inline-flex; align-items: center; justify-content: center; gap: 5px; height: 30px; padding: 0 10px; border-radius: 9px; font-size: 13.5px; border: none; cursor: pointer; text-decoration: none; transition: .15s; font-family: inherit; font-weight: 800; line-height: 1; white-space: nowrap; }
.act-btn i { font-size: 15.5px; }
.act-view { background: var(--ra-blue-bg); color: var(--ra-blue); } .act-view:hover { background: #bae6fd; }
.act-agr { background: #e0f2fe; color: #075985; } .act-agr:hover { background: #bae6fd; }
.act-billing { background: #fef3c7; color: #92400e; } .act-billing:hover { background: #fde68a; }
.act-sched { background: #e7f8f0; color: #14532d; } .act-sched:hover { background: #bbf7d0; }
.act-edit { background: #f3f4f6; color: #374151; } .act-edit:hover { background: #e5e7eb; }
.act-suspend { background: #fee2e2; color: #b91c1c; margin-left: auto; } .act-suspend:hover { background: #fecaca; }
.act-activate { background: #d1fae5; color: #065f46; margin-left: auto; } .act-activate:hover { background: #a7f3d0; }

.ra-empty { background: var(--ra-card); border: 1px dashed var(--ra-border); border-radius: 20px; text-align: center; padding: 56px 20px; color: var(--ra-text-sec); }
.ra-empty i { font-size: 42px; display: block; margin-bottom: 10px; color: var(--ra-muted); opacity: .7; }
.ra-empty p { margin: 0 0 12px; font-size: 16px; font-weight: 600; }

@media (max-width: 1100px) { .ra-kpis { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 860px)  { .ra-grid { grid-template-columns: 1fr; } }
@media (max-width: 760px) {
  .ra-wrap { padding: 14px 12px 60px; }
  .ra-header h1 { font-size: 24px; }
  .ra-header-actions { width: 100%; }
  .ra-header-actions .ra-btn { flex: 1 1 auto; justify-content: center; }
  .ra-kpis { grid-template-columns: repeat(2, 1fr); gap: 8px; }
  .ra-kpi { padding: 12px 13px; gap: 10px; border-radius: 14px; }
  .ra-kpi-ic { width: 36px; height: 36px; font-size: 18px; border-radius: 10px; }
  .ra-kpi-val { font-size: 20px; }
  .ra-select select { min-width: 0; flex: 1; }
  .ra-result { margin-left: 0; width: 100%; }
  .ra-tiles { grid-template-columns: repeat(2, 1fr); }
  .act-suspend, .act-activate { margin-left: 0; }
}
</style>

<div class="ra-wrap">

  <!-- ══ Header ══ -->
  <div class="ra-header">
    <div>
      <h1>Rental Affiliates<?= function_exists('help_button') ? help_button('admin.rental_affiliates') : '' ?></h1>
      <p>Independent organisations renting your studio space — each with its own students, classes, agreement and billing.</p>
    </div>
    <div class="ra-header-actions">
      <a href="<?= base_url('admin/rental-agreements') ?>" class="ra-btn ra-btn-secondary"><i class="ri-file-paper-2-line"></i> Agreements</a>
      <a href="<?= base_url('admin/rental-billing') ?>" class="ra-btn ra-btn-secondary"><i class="ri-bill-line"></i> Rental Billing</a>
      <a href="<?= base_url('admin/rental-affiliates/create') ?>" class="ra-btn ra-btn-primary"><i class="ri-add-line"></i> Register Rental Affiliate</a>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="ra-alert ra-alert-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="ra-alert ra-alert-err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- ══ Summary KPIs ══ -->
  <div class="ra-kpis">
    <div class="ra-kpi">
      <div class="ra-kpi-ic" style="background:#e0f2fe;color:#0284c7;"><i class="ri-home-office-line"></i></div>
      <div><div class="ra-kpi-val"><?= $total ?></div><div class="ra-kpi-lbl">Rental Affiliates</div><div class="ra-kpi-sub"><?= $active ?> active<?= $inactive ? ' · ' . $inactive . ' inactive' : '' ?><?= $suspended ? ' · ' . $suspended . ' suspended' : '' ?><?= $hasFilter ? ' · filtered' : '' ?></div></div>
      <div class="ra-kpi-deco" style="background:#0284c7;"></div>
    </div>
    <a class="ra-kpi" href="<?= base_url('admin/rental-agreements') ?>">
      <div class="ra-kpi-ic" style="background:#e0f2fe;color:#0369a1;"><i class="ri-file-paper-2-line"></i></div>
      <div><div class="ra-kpi-val" style="color:#0369a1;"><?= $withAgr ?><span style="font-size:15px;color:var(--ra-muted);font-weight:800;"> / <?= $total ?></span></div><div class="ra-kpi-lbl">With Agreement</div><div class="ra-kpi-sub"><?= $expiring ? $expiring . ' expiring ≤30d' : ($noSched ? $noSched . ' without a weekly schedule' : ($withAgr ? 'all current' : 'none yet')) ?></div></div>
      <div class="ra-kpi-deco" style="background:#0284c7;"></div>
    </a>
    <div class="ra-kpi">
      <div class="ra-kpi-ic" style="background:#e7f8f0;color:#059669;"><i class="ri-time-line"></i></div>
      <div><div class="ra-kpi-val" style="color:#059669;"><?= $hrs($hoursWk) ?></div><div class="ra-kpi-lbl">Studio Hours / Week</div><div class="ra-kpi-sub">scheduled under agreements</div></div>
      <div class="ra-kpi-deco" style="background:#059669;"></div>
    </div>
    <a class="ra-kpi" href="<?= base_url('admin/rental-billing') ?>">
      <div class="ra-kpi-ic" style="background:#fef3c7;color:#b45309;"><i class="ri-money-dollar-circle-line"></i></div>
      <div><div class="ra-kpi-val" style="color:<?= $owed > 0.005 ? '#b45309' : '#059669' ?>;"><?= $usd($owed) ?></div><div class="ra-kpi-lbl">Outstanding</div><div class="ra-kpi-sub"><?= $openInv ?> open invoice<?= $openInv === 1 ? '' : 's' ?><?= $overdue ? ' · ' . $overdue . ' overdue' : '' ?></div></div>
      <div class="ra-kpi-deco" style="background:#b45309;"></div>
    </a>
    <div class="ra-kpi">
      <div class="ra-kpi-ic" style="background:#f1f5f9;color:#475569;"><i class="ri-user-heart-line"></i></div>
      <div><div class="ra-kpi-val" style="color:#475569;"><?= $students ?></div><div class="ra-kpi-lbl">Students</div><div class="ra-kpi-sub"><?= $classes ?> active class<?= $classes === 1 ? '' : 'es' ?><?= ($pendSlots + $pendReq) ? ' · ' . ($pendSlots + $pendReq) . ' awaiting approval' : '' ?></div></div>
      <div class="ra-kpi-deco" style="background:#475569;"></div>
    </div>
  </div>

  <!-- ══ Toolbar ══ -->
  <form method="GET" class="ra-toolbar">
    <div class="ra-search">
      <i class="ri-search-line"></i>
      <input type="text" name="q" value="<?= esc($filters['search'] ?? '') ?>" placeholder="Search by name or email…" aria-label="Search rental affiliates">
    </div>
    <div class="ra-select">
      <select name="status" aria-label="Status">
        <option value="">All Statuses</option>
        <?php foreach (['active', 'inactive', 'suspended'] as $s): ?>
          <option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="ra-btn ra-btn-search"><i class="ri-search-line"></i> Search</button>
    <?php if ($hasFilter): ?><a href="<?= base_url('admin/rental-affiliates') ?>" class="ra-btn ra-btn-reset">Reset</a><?php endif; ?>
    <div class="ra-result"><?= $total ?> rental affiliate<?= $total === 1 ? '' : 's' ?></div>
  </form>

  <?php if (empty($rentals)): ?>
    <div class="ra-empty">
      <i class="ri-home-office-line"></i>
      <p><?= $hasFilter ? 'No rental affiliates match these filters.' : 'No rental affiliates registered yet.' ?></p>
      <?php if ($hasFilter): ?>
        <a href="<?= base_url('admin/rental-affiliates') ?>" class="ra-btn ra-btn-secondary">Clear filters</a>
      <?php else: ?>
        <a href="<?= base_url('admin/rental-affiliates/create') ?>" class="ra-btn ra-btn-primary"><i class="ri-add-line"></i> Register the first rental affiliate</a>
      <?php endif; ?>
    </div>
  <?php else: ?>

  <!-- ══ Card grid ══ -->
  <div class="ra-grid">
    <?php foreach ($rentals as $r): ?>
      <?php
        $id      = (int) $r['id'];
        $logo    = (string) ($r['logo'] ?? '');
        $hasLogo = $logo !== '' && is_file(FCPATH . ltrim($logo, '/'));
        $adminEm = trim((string) ($r['admin_email'] ?? ''));
        $orgEm   = trim((string) ($r['email'] ?? ''));
        $ph      = $phone($r);
        $city    = trim((string) ($r['city'] ?? ''));
        $isAct   = $r['status'] === 'active';
        $name    = trim((string) $r['name']) !== '' ? $r['name'] : 'Rental Affiliate #' . $id;
        $st = (int) $r['student_count']; $cl = (int) $r['class_count']; $te = (int) $r['teacher_count'];
        $b  = $billing[$id] ?? ['open_invoices' => 0, 'outstanding' => 0.0, 'overdue' => 0];
        $o  = $ops[$id] ?? ['booked' => 0, 'pending_slots' => 0, 'resources_out' => 0, 'pending_requests' => 0];
        $ag = $agreements[$id] ?? null;
        // Agreement strip state — presentation only
        if (!$ag) { $agState = 'none'; $agIcon = 'ri-file-forbid-line'; $agTitle = 'No current agreement'; $agDesc = 'billing cannot start until one is created'; }
        elseif (($ag['billing_type'] ?? 'hourly') === 'hourly' && (int) $ag['slot_count'] === 0) { $agState = 'warn'; $agIcon = 'ri-alert-line'; $agTitle = 'Agreement #' . $ag['id'] . ' · no weekly schedule'; $agDesc = '$' . number_format((float) $ag['hourly_rate'], 2) . '/hr · ' . ucfirst($ag['billing_frequency']) . ' · add time slots to enable automatic invoices'; }
        elseif ($ag['days_to_end'] !== null && $ag['days_to_end'] <= 30) { $agState = 'warn'; $agIcon = 'ri-timer-flash-line'; $agTitle = 'Agreement #' . $ag['id'] . ' · expires in ' . $ag['days_to_end'] . ' day' . ($ag['days_to_end'] === 1 ? '' : 's'); $agDesc = $hrs((float) $ag['weekly_hours_calc']) . '/week · $' . number_format((float) $ag['hourly_rate'], 2) . '/hr · ' . ucfirst($ag['billing_frequency']) . ' · ends ' . date('M d, Y', strtotime($ag['agreement_end_date'])); }
        else { $agState = 'ok'; $agIcon = 'ri-checkbox-circle-line'; $agTitle = 'Agreement #' . $ag['id'] . ' · ' . (($ag['billing_type'] ?? 'hourly') === 'hourly' ? $hrs((float) $ag['weekly_hours_calc']) . '/week' : ucfirst($ag['billing_type']) . ' billing'); $agDesc = '$' . number_format((float) $ag['hourly_rate'], 2) . '/hr · ' . ucfirst($ag['billing_frequency']) . ' · ' . date('M d, Y', strtotime($ag['agreement_start_date'])) . ' → ' . ($ag['agreement_end_date'] ? date('M d, Y', strtotime($ag['agreement_end_date'])) : 'open-ended'); }
      ?>
      <article class="ra-item <?= esc($r['status'], 'attr') ?>" data-affiliate="<?= $id ?>">
        <div class="ra-item-hd">
          <div class="ra-who">
            <div class="ra-av"><?php if ($hasLogo): ?><img src="<?= base_url($logo) ?>" alt=""><?php else: ?><?= esc($initial((string) $r['name'])) ?><?php endif; ?></div>
            <div style="min-width:0;">
              <a href="<?= base_url('admin/rental-affiliates/view/' . $id) ?>" class="ra-name"><?= esc($name) ?></a>
              <div class="ra-meta">
                <?php if ($city !== ''): ?><span><i class="ri-map-pin-2-line"></i> <?= esc($city) ?></span><?php endif; ?>
                <?php if (!empty($r['parent_school_name'])): ?><span title="Rents from"><i class="ri-building-2-line"></i> <?= esc($r['parent_school_name']) ?></span><?php endif; ?>
                <?php if (!empty($r['created_at'])): ?><span>Since <?= date('M Y', strtotime($r['created_at'])) ?></span><?php endif; ?>
              </div>
            </div>
          </div>
          <span class="ra-badge <?= esc($r['status'], 'attr') ?>"><?= ucfirst($r['status']) ?></span>
        </div>

        <div class="ra-contact">
          <?php if ($adminEm !== ''): ?>
            <a href="mailto:<?= esc($adminEm, 'attr') ?>" title="Rental affiliate admin login"><i class="ri-mail-line"></i> <?= esc($adminEm) ?></a>
          <?php elseif ($orgEm !== ''): ?>
            <a href="mailto:<?= esc($orgEm, 'attr') ?>"><i class="ri-mail-line"></i> <?= esc($orgEm) ?></a>
            <span class="warn">no admin login yet</span>
          <?php else: ?><span>—</span><?php endif; ?>
          <?php if ($ph !== ''): ?><span><i class="ri-phone-line"></i> <?= esc($ph) ?></span><?php endif; ?>
          <?php if ($te > 0): ?><span title="Active teachers"><i class="ri-user-star-line"></i> <?= $te ?> teacher<?= $te === 1 ? '' : 's' ?></span><?php endif; ?>
        </div>

        <div class="ra-tiles">
          <div class="ra-tile students <?= $st === 0 ? 'zero' : '' ?>"><b><?= $st ?></b><span>Students</span></div>
          <div class="ra-tile classes <?= $cl === 0 ? 'zero' : '' ?>"><b><?= $cl ?></b><span>Classes</span></div>
          <a class="ra-tile slots <?= $o['booked'] === 0 ? 'zero' : '' ?>" href="<?= base_url('admin/rental-schedules?affiliate_id=' . $id) ?>" title="Open this affiliate's booked studio slots"><b><?= $o['booked'] ?></b><span>Booked slots</span></a>
          <a class="ra-tile money <?= $b['outstanding'] > 0.005 ? '' : 'clear' ?>" href="<?= base_url('admin/rental-billing?affiliate_id=' . $id) ?>" title="Open this affiliate's rental invoices"><b><?= $usd($b['outstanding']) ?></b><span><?= $b['open_invoices'] > 0 ? $b['open_invoices'] . ' open invoice' . ($b['open_invoices'] === 1 ? '' : 's') : 'Nothing owed' ?></span></a>
        </div>

        <div class="ra-agr <?= $agState ?>">
          <div class="l">
            <i class="<?= $agIcon ?>"></i>
            <div><div class="t"><?= esc($agTitle) ?></div><div class="d"><?= esc($agDesc) ?></div></div>
          </div>
          <?php if ($ag): ?>
            <a href="<?= base_url('admin/rental-agreements/view/' . (int) $ag['id']) ?>">Open <i class="ri-arrow-right-s-line"></i></a>
          <?php else: ?>
            <a href="<?= base_url('admin/rental-agreements?affiliate_id=' . $id) ?>">Create <i class="ri-arrow-right-s-line"></i></a>
          <?php endif; ?>
        </div>

        <?php if ($o['pending_slots'] || $o['pending_requests'] || $b['overdue'] || $o['resources_out']): ?>
        <div class="ra-chips">
          <?php if ($o['pending_slots']): ?><a class="ra-chip amber" href="<?= base_url('admin/rental-schedules?affiliate_id=' . $id . '&status=pending_approval') ?>"><i class="ri-calendar-check-line"></i> <?= $o['pending_slots'] ?> slot<?= $o['pending_slots'] === 1 ? '' : 's' ?> awaiting approval</a><?php endif; ?>
          <?php if ($o['pending_requests']): ?><a class="ra-chip amber" href="<?= base_url('admin/product-rentals') ?>"><i class="ri-archive-line"></i> <?= $o['pending_requests'] ?> rental request<?= $o['pending_requests'] === 1 ? '' : 's' ?></a><?php endif; ?>
          <?php if ($b['overdue']): ?><a class="ra-chip red" href="<?= base_url('admin/rental-billing?affiliate_id=' . $id . '&status=overdue') ?>"><i class="ri-error-warning-line"></i> <?= $b['overdue'] ?> overdue invoice<?= $b['overdue'] === 1 ? '' : 's' ?></a><?php endif; ?>
          <?php if ($o['resources_out']): ?><a class="ra-chip blue" href="<?= base_url('admin/product-rentals') ?>"><i class="ri-box-3-line"></i> <?= $o['resources_out'] ?> resource<?= $o['resources_out'] === 1 ? '' : 's' ?> out</a><?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="ra-item-ft">
          <a href="<?= base_url('admin/rental-affiliates/view/' . $id) ?>" class="act-btn act-view"><i class="ri-eye-line"></i> View</a>
          <a href="<?= $ag ? base_url('admin/rental-agreements/view/' . (int) $ag['id']) : base_url('admin/rental-agreements?affiliate_id=' . $id) ?>" class="act-btn act-agr"><i class="ri-file-paper-2-line"></i> Agreement</a>
          <a href="<?= base_url('admin/rental-billing?affiliate_id=' . $id) ?>" class="act-btn act-billing"><i class="ri-bill-line"></i> Billing</a>
          <a href="<?= base_url('admin/rental-schedules?affiliate_id=' . $id) ?>" class="act-btn act-sched"><i class="ri-calendar-schedule-line"></i> Schedules</a>
          <a href="<?= base_url('admin/rental-affiliates/edit/' . $id) ?>" class="act-btn act-edit"><i class="ri-edit-line"></i> Edit</a>
          <form method="POST" action="<?= base_url('admin/rental-affiliates/suspend/' . $id) ?>" style="margin:0;margin-left:auto;" onsubmit="return confirm('<?= $isAct ? 'Suspend' : 'Activate' ?> <?= esc($name, 'js') ?>?')">
            <?= csrf_field() ?>
            <button type="submit" class="act-btn <?= $isAct ? 'act-suspend' : 'act-activate' ?>" style="margin-left:0;"><i class="ri-<?= $isAct ? 'pause' : 'play' ?>-circle-line"></i> <?= $isAct ? 'Suspend' : 'Activate' ?></button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
