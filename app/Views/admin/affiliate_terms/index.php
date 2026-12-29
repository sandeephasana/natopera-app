<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<?php
/**
 * V6.6.001 — School: choose which affiliate's Terms & Conditions to manage.
 * Terms are INDIVIDUAL per affiliate, so this page is only an overview — every
 * row is judged against that affiliate's OWN current version, and "Manage
 * Terms" opens that affiliate's own page.
 *
 * @var array $affiliates non-rental affiliates of this school
 * @var array $statuses   AffiliateTermsService::statusForAffiliates(), keyed by affiliate id
 */
$dt   = static fn(?string $s): string => $s ? date('M j, Y', strtotime($s)) : '—';
$who  = static fn(?array $a): string => $a ? (trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?: ($a['user_email'] ?? '')) : '';
$PILL = ['accepted' => 'ok', 'outdated' => 'warn', 'none' => 'bad', 'no_terms' => 'na'];
$counts = ['accepted' => 0, 'outdated' => 0, 'none' => 0, 'no_terms' => 0];
foreach ($affiliates as $a) { $counts[$statuses[(int) $a['id']]['state'] ?? 'no_terms']++; }
?>
<style>
.at-wrap { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:#f5f6f8; min-height:100vh; padding:24px 24px 70px; color:#1c3b4a; }
.at-wrap * { box-sizing:border-box; }
.at-head { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:18px; }
.at-head h1 { font-size:26px; font-weight:900; margin:0 0 4px; letter-spacing:-.3px; display:flex; align-items:center; gap:10px; }
.at-head h1 i { color:#0284c7; }
.at-head p { margin:0; font-size:15.5px; color:#6b7280; max-width:720px; line-height:1.5; }
.at-btn { display:inline-flex; align-items:center; gap:7px; border-radius:11px; padding:10px 16px; font-size:15px; font-weight:800; cursor:pointer; text-decoration:none; border:1.5px solid #e6e8ec; background:#fff; color:#1c3b4a; font-family:inherit; transition:.15s; }
.at-btn:hover { border-color:#0284c7; color:#0284c7; }
.at-btn.primary { background:#111111; border-color:#0284c7; color:#fff; }
.at-btn.primary:hover { background:#2b2f36; color:#fff; }
.at-alert { border-radius:12px; padding:12px 16px; margin-bottom:16px; font-size:15.5px; font-weight:600; display:flex; gap:9px; align-items:center; }
.at-alert.ok  { background:#e7f8f0; border:1px solid #b7ebd2; color:#14532d; }
.at-alert.err { background:#fdecec; border:1px solid #f5c2c2; color:#a12626; }
.at-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:18px; }
@media (max-width:900px){ .at-kpis{ grid-template-columns:repeat(2,1fr);} }
.at-kpi { background:#fff; border:1px solid #e6e8ec; border-radius:16px; padding:14px 16px; display:flex; align-items:center; gap:12px; }
.at-kpi i { width:40px; height:40px; border-radius:12px; display:grid; place-items:center; font-size:20px; }
.at-kpi b { font-size:24px; font-weight:900; display:block; line-height:1.05; }
.at-kpi span { font-size:12.5px; font-weight:800; color:#8b8f9a; text-transform:uppercase; letter-spacing:.5px; }
.at-card { background:#fff; border:1px solid #e6e8ec; border-radius:18px; box-shadow:0 6px 28px rgba(50, 98, 120,.06); overflow:hidden; }
.at-card-hd { padding:15px 20px; border-bottom:1px solid #ebedf0; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
.at-card-hd h3 { margin:0; font-size:17px; font-weight:800; display:flex; align-items:center; gap:8px; }
.at-card-hd h3 i { color:#0284c7; }
.at-scroll { overflow-x:auto; }
.at-tbl { width:100%; border-collapse:collapse; font-size:15px; min-width:760px; }
.at-tbl th { text-align:left; font-size:12.5px; text-transform:uppercase; letter-spacing:.6px; color:#8b8f9a; padding:10px 14px; border-bottom:1px solid #ebedf0; white-space:nowrap; }
.at-tbl td { padding:13px 14px; border-bottom:1px solid #f2f3f5; vertical-align:middle; }
.at-tbl tr:last-child td { border-bottom:none; }
.at-tbl tr:hover td { background:#fcfbff; }
.at-name { font-weight:800; color:#1c3b4a; text-decoration:none; font-size:15.5px; }
.at-name:hover { color:#0284c7; }
.at-sub { font-size:13px; color:#8b8f9a; margin-top:2px; }
.at-v { display:inline-block; background:#efeaff; color:#0284c7; border-radius:6px; padding:2px 8px; font-size:13px; font-weight:800; }
.pill { display:inline-flex; align-items:center; gap:6px; border-radius:20px; padding:3px 10px 3px 8px; font-size:13px; font-weight:800; white-space:nowrap; }
.pill::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; opacity:.85; }
.pill.ok { background:#e7f8f0; color:#14532d; } .pill.warn { background:#fff7e6; color:#7c4a03; } .pill.bad { background:#fdecec; color:#a12626; } .pill.na { background:#f1f5f9; color:#475569; }
.at-manage { display:inline-flex; align-items:center; gap:6px; background:#111111; color:#fff; border-radius:10px; padding:8px 13px; font-size:14px; font-weight:800; text-decoration:none; white-space:nowrap; }
.at-manage:hover { background:#0369a1; }
.at-empty { text-align:center; color:#8b8f9a; padding:40px 10px; font-size:16px; }
.at-empty i { font-size:36px; display:block; margin-bottom:8px; opacity:.6; }
</style>

<div class="at-wrap">
  <div class="at-head">
    <div>
      <h1><i class="ri-file-shield-2-line"></i> Affiliate Terms &amp; Conditions</h1>
      <p>Every affiliate has its <b>own</b> terms, its own version history and its own acceptance record. Choose an affiliate to publish or review its terms — publishing for one affiliate never affects another.</p>
    </div>
    <a data-back href="<?= base_url('admin/affiliates') ?>" class="at-btn"><i class="ri-arrow-left-line"></i> Affiliates</a>
  </div>

  <?php if (session()->getFlashdata('success')): ?><div class="at-alert ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?><div class="at-alert err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <div class="at-kpis">
    <div class="at-kpi"><i class="ri-checkbox-circle-line" style="background:#e7f8f0;color:#14532d;"></i><div><b><?= $counts['accepted'] ?></b><span>Accepted</span></div></div>
    <div class="at-kpi"><i class="ri-alert-line" style="background:#fff7e6;color:#7c4a03;"></i><div><b><?= $counts['outdated'] ?></b><span>Acceptance required</span></div></div>
    <div class="at-kpi"><i class="ri-close-circle-line" style="background:#fdecec;color:#a12626;"></i><div><b><?= $counts['none'] ?></b><span>Not accepted</span></div></div>
    <div class="at-kpi"><i class="ri-draft-line" style="background:#f1f5f9;color:#475569;"></i><div><b><?= $counts['no_terms'] ?></b><span>No terms yet</span></div></div>
  </div>

  <div class="at-card">
    <div class="at-card-hd"><h3><i class="ri-community-line"></i> Affiliates</h3><span class="at-sub"><?= count($affiliates) ?> affiliate<?= count($affiliates) === 1 ? '' : 's' ?></span></div>
    <?php if (empty($affiliates)): ?>
      <div class="at-empty"><i class="ri-community-line"></i>No affiliates registered yet.</div>
    <?php else: ?>
    <div class="at-scroll">
      <table class="at-tbl">
        <thead><tr><th>Affiliate</th><th>Its current terms</th><th>Terms status</th><th>Last acceptance</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($affiliates as $a): $id = (int) $a['id']; $s = $statuses[$id] ?? ['state' => 'no_terms', 'label' => 'No Terms Published', 'current' => null, 'accepted' => null, 'latest' => null]; $acc = $s['accepted'] ?? $s['latest']; ?>
          <tr>
            <td><a href="<?= base_url('admin/affiliates/view/' . $id) ?>" class="at-name"><?= esc($a['name'] !== '' ? $a['name'] : 'Affiliate #' . $id) ?></a><div class="at-sub"><?= ucfirst(esc($a['status'])) ?></div></td>
            <td><?php if ($s['current']): ?><span class="at-v">v<?= esc($s['current']['version']) ?></span><div class="at-sub">published <?= $dt($s['current']['created_at']) ?></div><?php else: ?><span class="at-sub">none published</span><?php endif; ?></td>
            <td><span class="pill <?= $PILL[$s['state']] ?? 'na' ?>"><?= esc($s['label']) ?></span>
              <?php if ($s['state'] === 'outdated' && $acc): ?><div class="at-sub">last accepted v<?= esc($acc['version']) ?></div><?php endif; ?></td>
            <td><?php if ($acc): ?><div style="font-weight:700;">v<?= esc($acc['version']) ?> · <?= $dt($acc['accepted_at']) ?></div><div class="at-sub"><?= esc($who($acc)) ?><?= !empty($acc['ip_address']) ? ' · IP ' . esc($acc['ip_address']) : '' ?></div><?php else: ?><span class="at-sub">—</span><?php endif; ?></td>
            <td style="text-align:right;"><a href="<?= base_url('admin/affiliate-terms/affiliate/' . $id) ?>" class="at-manage"><i class="ri-file-shield-2-line"></i> Manage Terms</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
