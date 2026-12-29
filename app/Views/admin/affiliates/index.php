<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * Affiliates — school-side list (V6.7.000 card grid).
 *
 * One card per affiliate instead of a table: identity, contact, a KPI tile
 * strip (Students / Teachers / Classes / Outstanding), Terms & Conditions
 * status, and every action. The grid reflows from 3-up to 1-up, so nothing is
 * ever clipped or scrolled sideways. Same data source (TenantModel::getAffiliates)
 * and the same six actions as before — View, Analytics, Billing, Terms, Edit,
 * Suspend/Activate — plus quick links to the affiliate-scoped student list and
 * the billing page pre-filtered to the affiliate (existing routes).
 *
 * @var array $affiliates
 * @var array $filters
 * @var array $terms    AffiliateTermsService::statusForAffiliates(), keyed by id
 * @var array $billing  [affiliate_id => ['open_invoices'=>int,'outstanding'=>float]]
 */
$total     = count($affiliates);
$active    = count(array_filter($affiliates, fn($a) => $a['status'] === 'active'));
$suspended = count(array_filter($affiliates, fn($a) => $a['status'] === 'suspended'));
$students  = (int) array_sum(array_column($affiliates, 'student_count'));
$teachers  = (int) array_sum(array_column($affiliates, 'teacher_count'));
$classes   = (int) array_sum(array_column($affiliates, 'class_count'));
$owed      = (float) array_sum(array_map(fn($b) => $b['outstanding'], $billing ?? []));
$hasFilter = ($filters['search'] ?? '') !== '' || ($filters['status'] ?? '') !== '';
$usd       = static fn($v): string => '$' . number_format((float) $v, 2);

$initial = static function (string $name): string {
    $name = trim($name);
    return $name === '' ? '#' : mb_strtoupper(mb_substr($name, 0, 1));
};
$phone = static function (array $a): string {
    $n = trim((string) ($a['phone'] ?? ''));
    if ($n === '') return '';
    $cc = trim((string) ($a['phone_country_code'] ?? ''));
    return ($cc !== '' ? '+' . ltrim($cc, '+') . ' ' : '') . $n;
};
$who = static fn(?array $x): string => $x ? (trim(($x['first_name'] ?? '') . ' ' . ($x['last_name'] ?? '')) ?: ($x['user_email'] ?? '')) : '';
// Terms strip colours per state — presentation only; the state comes from the service.
$TERMS = [
    'accepted' => ['#e7f8f0', '#14532d', 'ri-checkbox-circle-line'],
    'outdated' => ['#fff7e6', '#7c4a03', 'ri-alert-line'],
    'none'     => ['#fdecec', '#a12626', 'ri-close-circle-line'],
    'no_terms' => ['#f1f5f9', '#475569', 'ri-draft-line'],
];
$termsOk  = count(array_filter($terms ?? [], fn($t) => $t['state'] === 'accepted'));
$termsDue = count(array_filter($terms ?? [], fn($t) => in_array($t['state'], ['outdated', 'none'], true)));
?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
:root {
  --af-bg: var(--bg-primary, #f5f6f8);
  --af-card: var(--bg-card, #fff);
  --af-card-2: var(--bg-card-2, #f8fafc);
  --af-text: var(--text-primary, #111111);
  --af-text-sec: var(--text-secondary, #6b7280);
  --af-muted: var(--text-faint, #9ca3af);
  --af-border: var(--border-color, #e5e7eb);
  --af-hover: var(--bg-hover, #f9fafb);
  --af-pink: #475569;
  --af-pink-2: #64748b;
  --af-pink-bg: var(--bg-pink, #f1f5f9);
}
.af-wrap { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background: var(--af-bg); min-height: 100vh; padding: 22px 24px 70px; color: var(--af-text); }
.af-wrap * { box-sizing: border-box; }

/* ── Header ─────────────────────────────────────────────────────────────── */
.af-header { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
.af-header h1 { font-size: 27px; font-weight: 900; margin: 0 0 3px; letter-spacing: -.4px; display: flex; align-items: center; gap: 10px; }
.af-header p { font-size: 15px; color: var(--af-text-sec); margin: 0; font-weight: 500; }
.af-header-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.af-btn { display: inline-flex; align-items: center; gap: 7px; border-radius: 12px; padding: 10px 16px; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; transition: .18s; font-family: inherit; border: 1.5px solid transparent; white-space: nowrap; line-height: 1; }
.af-btn i { font-size: 17px; }
.af-btn-primary { background: var(--accent-grad); color: #fff; box-shadow: 0 4px 16px rgba(71, 85, 105,.28); }
.af-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(71, 85, 105,.38); }
.af-btn-secondary { background: var(--af-card); color: var(--af-text); border-color: var(--af-border); }
.af-btn-secondary:hover { border-color: var(--af-pink); color: var(--af-pink); transform: translateY(-1px); }

/* ── Alerts ─────────────────────────────────────────────────────────────── */
.af-alert { border-radius: 14px; padding: 12px 16px; margin-bottom: 18px; font-size: 15px; font-weight: 700; display: flex; align-items: center; gap: 9px; border: 1px solid; }
.af-alert-ok  { background: #d1fae5; border-color: #6ee7b7; color: #065f46; }
.af-alert-err { background: #fee2e2; border-color: #fca5a5; color: #b91c1c; }

/* ── Summary KPIs ───────────────────────────────────────────────────────── */
.af-kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 18px; }
.af-kpi { background: var(--af-card); border-radius: 16px; border: 1px solid var(--af-border); padding: 14px 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 2px 10px rgba(17, 24, 39,.05); position: relative; overflow: hidden; transition: transform .2s, box-shadow .2s; }
.af-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(17, 24, 39,.09); }
.af-kpi-ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; flex: 0 0 auto; }
.af-kpi-val { font-size: 24px; font-weight: 900; line-height: 1.05; letter-spacing: -.3px; font-variant-numeric: tabular-nums; }
.af-kpi-lbl { font-size: 12.5px; font-weight: 800; color: var(--af-text-sec); text-transform: uppercase; letter-spacing: .7px; margin-top: 3px; }
.af-kpi-sub { font-size: 13px; color: var(--af-muted); font-weight: 600; margin-top: 2px; }
.af-kpi-deco { position: absolute; right: -10px; bottom: -12px; width: 60px; height: 60px; border-radius: 50%; opacity: .07; }

/* ── Toolbar ────────────────────────────────────────────────────────────── */
.af-toolbar { background: var(--af-card); border: 1px solid var(--af-border); border-radius: 16px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; padding: 12px 14px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(17, 24, 39,.04); }
.af-search { flex: 1 1 260px; position: relative; }
.af-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--af-muted); font-size: 17px; pointer-events: none; }
.af-search input { width: 100%; padding: 9px 12px 9px 36px; border: 1.5px solid var(--af-border); border-radius: 11px; font-size: 15px; font-family: inherit; outline: none; background: var(--af-card-2); color: var(--af-text); transition: .18s; }
.af-search input:focus, .af-select select:focus { border-color: var(--af-pink); background: var(--af-card); box-shadow: 0 0 0 3px rgba(71, 85, 105,.12); }
.af-select select { padding: 9px 34px 9px 12px; border: 1.5px solid var(--af-border); border-radius: 11px; font-size: 15px; font-family: inherit; outline: none; background: var(--af-card-2) url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%239a97ad' stroke-width='2.5'><path d='M6 9l6 6 6-6'/></svg>") no-repeat right 12px center; color: var(--af-text); appearance: none; -webkit-appearance: none; cursor: pointer; min-width: 150px; }
.af-btn-search { background: var(--af-pink); color: #fff; padding: 9px 16px; border-radius: 11px; }
.af-btn-search:hover { background: #334155; }
.af-btn-reset { color: var(--af-text-sec); background: transparent; border-color: transparent; padding: 9px 10px; }
.af-btn-reset:hover { color: var(--af-text); background: var(--af-card-2); }
.af-result { margin-left: auto; font-size: 14px; font-weight: 700; color: var(--af-text-sec); white-space: nowrap; }

/* ── Card grid ──────────────────────────────────────────────────────────── */
.af-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 16px; }
.af-item { background: var(--af-card); border: 1px solid var(--af-border); border-radius: 20px; box-shadow: 0 2px 12px rgba(17, 24, 39,.05); display: flex; flex-direction: column; overflow: hidden; transition: transform .18s, box-shadow .18s; }
.af-item:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(17, 24, 39,.10); }
.af-item.suspended { opacity: .82; }
.af-item-hd { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding: 16px 18px 12px; }
.af-who { display: flex; align-items: center; gap: 12px; min-width: 0; }
.af-av { width: 46px; height: 46px; border-radius: 13px; overflow: hidden; background: linear-gradient(135deg, #f1f5f9, #e2e8f0); display: grid; place-items: center; font-size: 20px; font-weight: 800; color: var(--af-pink); flex: 0 0 auto; }
.af-av img { width: 100%; height: 100%; object-fit: cover; }
.af-name { font-weight: 900; font-size: 17px; color: var(--af-text); text-decoration: none; letter-spacing: -.2px; display: block; line-height: 1.25; }
.af-name:hover { color: var(--af-pink); }
.af-meta { font-size: 13px; color: var(--af-muted); font-weight: 600; margin-top: 4px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.af-meta i { font-size: 14px; }
.af-badge { border-radius: 20px; padding: 4px 11px 4px 9px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; flex: 0 0 auto; }
.af-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .85; }
.af-badge.active    { background: #d1fae5; color: #065f46; }
.af-badge.suspended { background: #fee2e2; color: #991b1b; }
.af-badge.inactive  { background: #f1f5f9; color: #475569; }

.af-contact { display: flex; gap: 14px; flex-wrap: wrap; align-items: center; padding: 0 18px 12px; font-size: 14.5px; color: var(--af-text-sec); }
.af-contact a { color: var(--af-text); text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; min-width: 0; }
.af-contact a:hover { color: var(--af-pink); }
.af-contact i { color: var(--af-muted); font-size: 15px; }
.af-contact .warn { color: #b45309; font-weight: 700; }

/* KPI tiles inside the card */
.af-tiles { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; padding: 0 18px 12px; }
.af-tile { background: var(--af-card-2); border: 1px solid var(--af-border); border-radius: 13px; padding: 10px 8px; text-align: center; text-decoration: none; color: var(--af-text); transition: .15s; min-width: 0; }
a.af-tile:hover { border-color: currentColor; transform: translateY(-1px); }
.af-tile b { display: block; font-size: 21px; font-weight: 900; line-height: 1.05; font-variant-numeric: tabular-nums; letter-spacing: -.3px; }
.af-tile span { display: block; font-size: 11.5px; font-weight: 800; color: var(--af-muted); text-transform: uppercase; letter-spacing: .5px; margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.af-tile.students b { color: #0284c7; } .af-tile.teachers b { color:#0369a1; } .af-tile.classes b { color: #059669; }
.af-tile.money b { color: #b45309; font-size: 18px; } .af-tile.money.clear b { color: #059669; }
.af-tile.zero b { color: var(--af-muted); }

/* Terms strip */
.af-terms { margin: 0 18px 12px; border-radius: 13px; padding: 10px 12px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: 14px; }
.af-terms .l { display: flex; align-items: center; gap: 9px; min-width: 0; }
.af-terms .l i { font-size: 18px; flex: 0 0 auto; }
.af-terms .t { font-weight: 800; }
.af-terms .d { font-size: 13px; opacity: .85; margin-top: 1px; }
.af-terms a { font-weight: 800; text-decoration: none; white-space: nowrap; display: inline-flex; align-items: center; gap: 4px; }
.af-terms a:hover { text-decoration: underline; }

/* Actions */
.af-item-ft { margin-top: auto; border-top: 1px solid var(--af-border); background: var(--af-card-2); padding: 10px 14px; display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
.act-btn { display: inline-flex; align-items: center; justify-content: center; gap: 5px; height: 30px; padding: 0 10px; border-radius: 9px; font-size: 13.5px; border: none; cursor: pointer; text-decoration: none; transition: .15s; font-family: inherit; font-weight: 800; line-height: 1; white-space: nowrap; }
.act-btn i { font-size: 15.5px; }
.act-view { background: var(--af-pink-bg); color: var(--af-pink); } .act-view:hover { background: #e2e8f0; }
.act-analytics { background: #e0f2fe; color: #075985; } .act-analytics:hover { background: #bae6fd; }
.act-billing { background: #e0f2fe; color: #0369a1; } .act-billing:hover { background: #bae6fd; }
.act-terms { background: #efeaff; color: #0284c7; } .act-terms:hover { background: #bae6fd; }
.act-edit { background: #f3f4f6; color: #374151; } .act-edit:hover { background: #e5e7eb; }
.act-suspend { background: #fee2e2; color: #b91c1c; margin-left: auto; } .act-suspend:hover { background: #fecaca; }
.act-activate { background: #d1fae5; color: #065f46; margin-left: auto; } .act-activate:hover { background: #a7f3d0; }

.af-empty { background: var(--af-card); border: 1px dashed var(--af-border); border-radius: 20px; text-align: center; padding: 56px 20px; color: var(--af-text-sec); }
.af-empty i { font-size: 42px; display: block; margin-bottom: 10px; color: var(--af-muted); opacity: .7; }
.af-empty p { margin: 0 0 12px; font-size: 16px; font-weight: 600; }

@media (max-width: 1100px) { .af-kpis { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 860px)  { .af-grid { grid-template-columns: 1fr; } }
@media (max-width: 760px) {
  .af-wrap { padding: 14px 12px 60px; }
  .af-header h1 { font-size: 24px; }
  .af-header-actions { width: 100%; }
  .af-header-actions .af-btn { flex: 1 1 auto; justify-content: center; }
  .af-kpis { grid-template-columns: repeat(2, 1fr); gap: 8px; }
  .af-kpi { padding: 12px 13px; gap: 10px; border-radius: 14px; }
  .af-kpi-ic { width: 36px; height: 36px; font-size: 18px; border-radius: 10px; }
  .af-kpi-val { font-size: 20px; }
  .af-select select { min-width: 0; flex: 1; }
  .af-result { margin-left: 0; width: 100%; }
  .af-tiles { grid-template-columns: repeat(2, 1fr); }
  .act-suspend, .act-activate { margin-left: 0; }
}
</style>

<div class="af-wrap">

  <!-- ══ Header ══ -->
  <div class="af-header">
    <div>
      <h1>Affiliates</h1>
      <p>Partner studios registered under your school.</p>
    </div>
    <div class="af-header-actions">
      <a href="<?= base_url('admin/affiliate-terms') ?>" class="af-btn af-btn-secondary"><i class="ri-file-shield-2-line"></i> Affiliate Terms</a>
      <a href="<?= base_url('admin/affiliate-billing') ?>" class="af-btn af-btn-secondary"><i class="ri-bill-line"></i> Affiliate Billing</a>
      <a href="<?= base_url('admin/affiliates/create') ?>" class="af-btn af-btn-primary"><i class="ri-add-line"></i> Register Affiliate</a>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="af-alert af-alert-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="af-alert af-alert-err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- ══ Summary KPIs ══ -->
  <div class="af-kpis">
    <div class="af-kpi">
      <div class="af-kpi-ic" style="background:#f1f5f9;color:#475569;"><i class="ri-community-line"></i></div>
      <div><div class="af-kpi-val"><?= $total ?></div><div class="af-kpi-lbl">Affiliates</div><div class="af-kpi-sub"><?= $active ?> active<?= $suspended ? ' · ' . $suspended . ' suspended' : '' ?><?= $hasFilter ? ' · filtered' : '' ?></div></div>
      <div class="af-kpi-deco" style="background:#475569;"></div>
    </div>
    <div class="af-kpi">
      <div class="af-kpi-ic" style="background:#e0f2fe;color:#0284c7;"><i class="ri-user-heart-line"></i></div>
      <div><div class="af-kpi-val" style="color:#0284c7;"><?= $students ?></div><div class="af-kpi-lbl">Students</div><div class="af-kpi-sub">active across affiliates</div></div>
      <div class="af-kpi-deco" style="background:#0284c7;"></div>
    </div>
    <div class="af-kpi">
      <div class="af-kpi-ic" style="background:#e0f2fe;color:#0369a1;"><i class="ri-user-star-line"></i></div>
      <div><div class="af-kpi-val" style="color:#0369a1;"><?= $teachers ?></div><div class="af-kpi-lbl">Teachers</div><div class="af-kpi-sub"><?= $classes ?> active class<?= $classes === 1 ? '' : 'es' ?></div></div>
      <div class="af-kpi-deco" style="background:#0284c7;"></div>
    </div>
    <div class="af-kpi">
      <div class="af-kpi-ic" style="background:#fef3c7;color:#b45309;"><i class="ri-money-dollar-circle-line"></i></div>
      <div><div class="af-kpi-val" style="color:<?= $owed > 0 ? '#b45309' : '#059669' ?>;"><?= $usd($owed) ?></div><div class="af-kpi-lbl">Outstanding</div><div class="af-kpi-sub">open affiliate invoices</div></div>
      <div class="af-kpi-deco" style="background:#b45309;"></div>
    </div>
    <div class="af-kpi">
      <div class="af-kpi-ic" style="background:#efeaff;color:#0284c7;"><i class="ri-file-shield-2-line"></i></div>
      <div><div class="af-kpi-val" style="color:#0284c7;"><?= $termsOk ?><span style="font-size:15px;color:var(--af-muted);font-weight:800;"> / <?= $total ?></span></div><div class="af-kpi-lbl">Terms Accepted</div><div class="af-kpi-sub"><?= $termsDue ?> awaiting acceptance</div></div>
      <div class="af-kpi-deco" style="background:#0284c7;"></div>
    </div>
  </div>

  <!-- ══ Toolbar ══ -->
  <form method="GET" class="af-toolbar">
    <div class="af-search">
      <i class="ri-search-line"></i>
      <input type="text" name="q" value="<?= esc($filters['search'] ?? '') ?>" placeholder="Search by name or email…" aria-label="Search affiliates">
    </div>
    <div class="af-select">
      <select name="status" aria-label="Status">
        <option value="">All Statuses</option>
        <?php foreach (['active', 'inactive', 'suspended'] as $s): ?>
          <option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="af-btn af-btn-search"><i class="ri-search-line"></i> Search</button>
    <?php if ($hasFilter): ?><a href="<?= base_url('admin/affiliates') ?>" class="af-btn af-btn-reset">Reset</a><?php endif; ?>
    <div class="af-result"><?= $total ?> affiliate<?= $total === 1 ? '' : 's' ?></div>
  </form>

  <?php if (empty($affiliates)): ?>
    <div class="af-empty">
      <i class="ri-community-line"></i>
      <p><?= $hasFilter ? 'No affiliates match these filters.' : 'No affiliates registered yet.' ?></p>
      <?php if ($hasFilter): ?>
        <a href="<?= base_url('admin/affiliates') ?>" class="af-btn af-btn-secondary">Clear filters</a>
      <?php else: ?>
        <a href="<?= base_url('admin/affiliates/create') ?>" class="af-btn af-btn-primary"><i class="ri-add-line"></i> Register the first affiliate</a>
      <?php endif; ?>
    </div>
  <?php else: ?>

  <!-- ══ Card grid ══ -->
  <div class="af-grid">
    <?php foreach ($affiliates as $a): ?>
      <?php
        $id      = (int) $a['id'];
        $logo    = (string) ($a['logo'] ?? '');
        $hasLogo = $logo !== '' && is_file(FCPATH . ltrim($logo, '/'));
        $adminEm = trim((string) ($a['admin_email'] ?? ''));
        $orgEm   = trim((string) ($a['email'] ?? ''));
        $ph      = $phone($a);
        $city    = trim((string) ($a['city'] ?? ''));
        $isAct   = $a['status'] === 'active';
        $st = (int) $a['student_count']; $te = (int) $a['teacher_count']; $cl = (int) $a['class_count'];
        $b  = $billing[$id] ?? ['open_invoices' => 0, 'outstanding' => 0.0];
        $t  = $terms[$id] ?? null; $tAcc = $t ? ($t['accepted'] ?? $t['latest']) : null;
        [$tBg, $tFg, $tIc] = $TERMS[$t['state'] ?? 'no_terms'] ?? $TERMS['no_terms'];
        $name = $a['name'] !== '' ? $a['name'] : 'Affiliate #' . $id;
      ?>
      <article class="af-item <?= esc($a['status'], 'attr') ?>">
        <div class="af-item-hd">
          <div class="af-who">
            <div class="af-av"><?php if ($hasLogo): ?><img src="<?= base_url($logo) ?>" alt=""><?php else: ?><?= esc($initial($a['name'])) ?><?php endif; ?></div>
            <div style="min-width:0;">
              <a href="<?= base_url('admin/affiliates/view/' . $id) ?>" class="af-name"><?= esc($name) ?></a>
              <div class="af-meta">
                <?php if ($city !== ''): ?><span><i class="ri-map-pin-2-line"></i> <?= esc($city) ?></span><?php endif; ?>
                <?php if (!empty($a['code'])): ?><span title="Affiliate code"><?= esc($a['code']) ?></span><?php endif; ?>
                <?php if (!empty($a['created_at'])): ?><span>Joined <?= date('M Y', strtotime($a['created_at'])) ?></span><?php endif; ?>
              </div>
            </div>
          </div>
          <span class="af-badge <?= esc($a['status'], 'attr') ?>"><?= ucfirst($a['status']) ?></span>
        </div>

        <div class="af-contact">
          <?php if ($adminEm !== ''): ?>
            <a href="mailto:<?= esc($adminEm, 'attr') ?>" title="Affiliate admin login"><i class="ri-mail-line"></i> <?= esc($adminEm) ?></a>
          <?php elseif ($orgEm !== ''): ?>
            <a href="mailto:<?= esc($orgEm, 'attr') ?>"><i class="ri-mail-line"></i> <?= esc($orgEm) ?></a>
            <span class="warn">no admin login yet</span>
          <?php else: ?><span>—</span><?php endif; ?>
          <?php if ($ph !== ''): ?><span><i class="ri-phone-line"></i> <?= esc($ph) ?></span><?php endif; ?>
        </div>

        <div class="af-tiles">
          <?php // existing route: affiliate-scoped student list ?>
          <a class="af-tile students <?= $st === 0 ? 'zero' : '' ?>" href="<?= base_url('admin/affiliates/students/' . $id) ?>" title="Open this affiliate's students"><b><?= $st ?></b><span>Students</span></a>
          <div class="af-tile teachers <?= $te === 0 ? 'zero' : '' ?>"><b><?= $te ?></b><span>Teachers</span></div>
          <div class="af-tile classes <?= $cl === 0 ? 'zero' : '' ?>"><b><?= $cl ?></b><span>Classes</span></div>
          <a class="af-tile money <?= $b['outstanding'] > 0.005 ? '' : 'clear' ?>" href="<?= base_url('admin/affiliate-billing?affiliate=' . $id) ?>" title="Open this affiliate's invoices"><b><?= $usd($b['outstanding']) ?></b><span><?= $b['open_invoices'] > 0 ? $b['open_invoices'] . ' open invoice' . ($b['open_invoices'] === 1 ? '' : 's') : 'Nothing owed' ?></span></a>
        </div>

        <div class="af-terms" style="background:<?= $tBg ?>;color:<?= $tFg ?>;">
          <div class="l">
            <i class="<?= $tIc ?>"></i>
            <div>
              <div class="t">Terms: <?= esc($t['label'] ?? 'No Terms Published') ?></div>
              <div class="d">
                <?php if ($t && $t['state'] === 'accepted'): ?>v<?= esc($tAcc['version']) ?> · <?= date('m/d/Y', strtotime($tAcc['accepted_at'])) ?><?= $who($tAcc) !== '' ? ' · ' . esc($who($tAcc)) : '' ?>
                <?php elseif ($t && $t['state'] === 'outdated'): ?>v<?= esc($t['current']['version']) ?> awaiting · last accepted v<?= esc($tAcc['version']) ?>
                <?php elseif ($t && $t['state'] === 'none'): ?>v<?= esc($t['current']['version']) ?> awaiting acceptance
                <?php else: ?>nothing published for this affiliate yet<?php endif; ?>
              </div>
            </div>
          </div>
          <a href="<?= base_url('admin/affiliate-terms/affiliate/' . $id) ?>" style="color:<?= $tFg ?>;"><i class="ri-file-search-line"></i> View Terms &amp; Acceptance</a>
        </div>

        <div class="af-item-ft">
          <a href="<?= base_url('admin/affiliates/view/' . $id) ?>" class="act-btn act-view" title="View affiliate"><i class="ri-eye-line"></i> View</a>
          <a href="<?= base_url('admin/analytics/affiliate/' . $id) ?>" class="act-btn act-analytics" title="Analytics for <?= esc($name, 'attr') ?>"><i class="ri-line-chart-line"></i> Analytics</a>
          <a href="<?= base_url('admin/affiliate-billing?affiliate=' . $id) ?>" class="act-btn act-billing" title="Invoices for this affiliate"><i class="ri-bill-line"></i> Billing</a>
          <a href="<?= base_url('admin/affiliate-terms/affiliate/' . $id) ?>" class="act-btn act-terms" title="Terms &amp; Conditions for <?= esc($name, 'attr') ?>"><i class="ri-file-shield-2-line"></i> Terms</a>
          <a href="<?= base_url('admin/affiliates/edit/' . $id) ?>" class="act-btn act-edit" title="Edit affiliate"><i class="ri-edit-line"></i> Edit</a>
          <form method="POST" action="<?= base_url('admin/affiliates/suspend/' . $id) ?>" style="margin:0;display:contents;"
                onsubmit="return confirm(<?= esc(json_encode(($isAct ? 'Suspend ' : 'Activate ') . $name . '?' . ($isAct ? "\n\nTheir admins and students will lose portal access until reactivated. No data is deleted." : '')), 'attr') ?>)">
            <?= csrf_field() ?>
            <button type="submit" class="act-btn <?= $isAct ? 'act-suspend' : 'act-activate' ?>" title="<?= $isAct ? 'Suspend affiliate' : 'Activate affiliate' ?>"><i class="ri-<?= $isAct ? 'pause' : 'play' ?>-circle-line"></i> <?= $isAct ? 'Suspend' : 'Activate' ?></button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php endif; ?>
</div>
<?= $this->endSection() ?>
