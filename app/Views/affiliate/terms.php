<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<?php
/**
 * V6.6.000 — affiliate view-and-accept screen. Same .cns-* language as the
 * student consent screen (student/consent.php) so the two agreements feel like
 * one product. The document is shown IN FULL on this page — acceptance is never
 * a blind checkbox.
 *
 * @var array  $status   AffiliateTermsService::status()
 * @var array  $history
 * @var string $schoolName
 * @var string $affiliateName
 */
$state   = $status['state'];
$current = $status['current'];
$acc     = $status['accepted'];
$latest  = $status['latest'];
$dt      = static fn(?string $s): string => $s ? date('M j, Y \a\t g:i A', strtotime($s)) : '—';
$who     = static fn(?array $a): string => $a ? trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?: ($a['user_email'] ?? '') : '';
?>
<style>
.cns-wrap { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:#f5f6f8; min-height:100vh; padding:34px 22px 60px; }
.cns-card { max-width:820px; margin:0 auto 18px; background:#fff; border:1px solid #e6e8ec; border-radius:18px; padding:30px 34px; box-shadow:0 6px 28px rgba(50, 98, 120,.07); }
.cns-ico { width:52px; height:52px; border-radius:14px; display:grid; place-items:center; background:#efeaff; color:#0284c7; font-size:28px; margin-bottom:16px; }
.cns-h { font-size:24px; font-weight:800; color:#1c3b4a; margin:0 0 6px; }
.cns-sub { font-size:16px; color:#6b7280; margin:0 0 20px; line-height:1.6; }
.cns-status { display:flex; align-items:flex-start; gap:12px; border-radius:14px; padding:14px 16px; margin-bottom:20px; font-size:16px; line-height:1.55; }
.cns-status i { font-size:22px; flex:none; margin-top:1px; }
.cns-status.ok   { background:#e7f8f0; border:1px solid #b7ebd2; color:#14532d; }
.cns-status.warn { background:#fff7e6; border:1px solid #f9dfa6; color:#7c4a03; }
.cns-status.info { background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; }
.cns-status b { font-weight:800; }
.cns-meta { display:flex; gap:14px; flex-wrap:wrap; font-size:14.5px; color:#8b8f9a; margin:0 0 18px; }
.cns-meta span b { color:#1c3b4a; font-weight:700; }
.doc-body { font-size:17px; line-height:1.75; color:#363a42; white-space:pre-wrap; word-wrap:break-word; border:1px solid #ebedf0; border-radius:14px; padding:22px 24px; background:#fcfbff; max-height:520px; overflow:auto; }
.cns-item { border:1px solid #e6e8ec; border-radius:14px; padding:16px 18px; margin:22px 0 14px; transition:border-color .15s, background .15s; }
.cns-item:hover { border-color:#bae6fd; background:#fcfbff; }
.cns-row { display:flex; align-items:flex-start; gap:12px; }
.cns-row input[type=checkbox] { width:20px; height:20px; margin-top:2px; accent-color:#0284c7; flex:none; cursor:pointer; }
.cns-row label { font-size:17px; font-weight:600; color:#1c3b4a; cursor:pointer; line-height:1.45; }
.cns-note { margin:8px 0 0 32px; font-size:14.5px; color:#8b8f9a; line-height:1.5; }
.cns-btn { width:100%; margin-top:6px; padding:14px 18px; border:0; border-radius:12px; background:#111111; color:#fff; font-size:17px; font-weight:700; cursor:pointer; font-family:inherit; transition:background .15s, opacity .15s; }
.cns-btn:hover:not(:disabled) { background:#2b2f36; }
.cns-btn:disabled { opacity:.45; cursor:not-allowed; }
.cns-err { background:#fdecec; border:1px solid #f5c2c2; color:#a12626; border-radius:12px; padding:12px 14px; font-size:16px; margin-bottom:18px; }
.cns-okmsg { background:#e7f8f0; border:1px solid #b7ebd2; color:#14532d; border-radius:12px; padding:12px 14px; font-size:16px; margin-bottom:18px; }
.cns-hist { width:100%; border-collapse:collapse; font-size:15px; }
.cns-hist th { text-align:left; font-size:12.5px; text-transform:uppercase; letter-spacing:.6px; color:#8b8f9a; padding:8px 10px; border-bottom:1px solid #ebedf0; }
.cns-hist td { padding:10px; border-bottom:1px solid #f2f3f5; color:#363a42; vertical-align:top; }
.cns-hist tr:last-child td { border-bottom:none; }
.cns-hist a { color:#0284c7; font-weight:600; text-decoration:none; }
.cns-v { display:inline-block; background:#efeaff; color:#0284c7; border-radius:6px; padding:2px 8px; font-size:13px; font-weight:800; }
.cns-foot { text-align:center; font-size:15px; color:#8b8f9a; }
.cns-foot a { color:#0284c7; font-weight:600; text-decoration:none; }
@media (max-width:640px){ .cns-wrap{padding:18px 12px 40px;} .cns-card{padding:20px 16px;border-radius:14px;} .doc-body{padding:16px;} }
</style>

<div class="cns-wrap">
  <div class="cns-card">
    <div class="cns-ico"><i class="ri-file-shield-2-line"></i></div>
    <h1 class="cns-h">Terms &amp; Conditions</h1>
    <p class="cns-sub">The terms of understanding between <b><?= esc($schoolName) ?></b> and <b><?= esc($affiliateName) ?></b>.</p>

    <?php if (session()->getFlashdata('error')): ?>
      <div class="cns-err"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('success')): ?>
      <div class="cns-okmsg"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if ($state === 'no_terms'): ?>
      <div class="cns-status info"><i class="ri-information-line"></i>
        <div><b><?= esc($schoolName) ?></b> has not published affiliate terms yet. There is nothing for you to accept right now — this page will update when they do.</div>
      </div>

    <?php else: ?>

      <?php if ($state === 'accepted'): ?>
        <div class="cns-status ok"><i class="ri-checkbox-circle-line"></i>
          <div><b>Accepted.</b> Version <b>v<?= esc($current['version']) ?></b> was accepted on <b><?= $dt($acc['accepted_at']) ?></b>
            by <?= esc($who($acc)) ?><?= !empty($acc['ip_address']) ? ' (IP ' . esc($acc['ip_address']) . ')' : '' ?>. No further action is needed.</div>
        </div>
      <?php elseif ($state === 'outdated'): ?>
        <div class="cns-status warn"><i class="ri-alert-line"></i>
          <div><b>Acceptance required.</b> <?= esc($schoolName) ?> published a new version <b>v<?= esc($current['version']) ?></b> on <?= $dt($current['created_at']) ?>.
            Your previous acceptance (v<?= esc($latest['version']) ?> on <?= $dt($latest['accepted_at']) ?>) stays on record; please review and accept the new version below.</div>
        </div>
      <?php else: ?>
        <div class="cns-status warn"><i class="ri-alert-line"></i>
          <div><b>Acceptance required.</b> Please read the terms below and accept them to continue using the affiliate portal.</div>
        </div>
      <?php endif; ?>

      <div class="cns-meta">
        <span>Version <b>v<?= esc($current['version']) ?></b></span>
        <span>Published <b><?= $dt($current['created_at']) ?></b></span>
        <span>Title <b><?= esc($current['title']) ?></b></span>
      </div>

      <div class="doc-body"><?= esc($current['content']) ?></div>

      <?php if ($state !== 'accepted'): ?>
        <form method="post" action="<?= base_url('affiliate/terms/accept') ?>" id="cnsForm">
          <?= csrf_field() ?>
          <?php // staleness check only — the server always accepts the CURRENT version, never this id ?>
          <input type="hidden" name="policy_id" value="<?= (int) $current['id'] ?>">
          <div class="cns-item">
            <div class="cns-row">
              <input type="checkbox" name="accept_terms" id="accept_terms" value="1" class="cns-chk">
              <label for="accept_terms">I have read and agree to the Terms &amp; Conditions (v<?= esc($current['version']) ?>) on behalf of <?= esc($affiliateName) ?>.</label>
            </div>
            <div class="cns-note">Your name, the date and time, and your IP address will be recorded with this acceptance.</div>
          </div>
          <button type="submit" class="cns-btn" id="cnsBtn" disabled>Accept Terms &amp; Conditions</button>
        </form>
      <?php endif; ?>

    <?php endif; ?>
  </div>

  <?php if (!empty($history)): ?>
  <div class="cns-card">
    <h2 class="cns-h" style="font-size:19px;">Acceptance History</h2>
    <p class="cns-sub" style="margin-bottom:12px;">Every version this affiliate has accepted. Earlier acceptances are kept when a new version is published.</p>
    <div style="overflow-x:auto;">
      <table class="cns-hist">
        <thead><tr><th>Version</th><th>Accepted</th><th>By</th><th>IP</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
          <tr>
            <td><span class="cns-v">v<?= esc($h['version']) ?></span><?= (int) $h['is_active'] === 1 ? ' <span style="font-size:13px;color:#14532d;font-weight:700;">current</span>' : '' ?></td>
            <td><?= $dt($h['accepted_at']) ?></td>
            <td><?= esc($who($h)) ?><div style="font-size:13px;color:#8b8f9a;"><?= esc($h['user_email']) ?></div></td>
            <td><?= esc($h['ip_address'] ?: '—') ?></td>
            <td><a href="<?= base_url('affiliate/terms/version/' . (int) $h['policy_id']) ?>">View v<?= esc($h['version']) ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <div class="cns-foot"><a href="<?= base_url('affiliate/dashboard') ?>"><i class="ri-arrow-left-line"></i> Back to dashboard</a></div>
</div>

<script>
// Convenience only — the server re-validates the checkbox in Terms::accept().
(function () {
  var box = document.getElementById('accept_terms'), btn = document.getElementById('cnsBtn');
  if (!box || !btn) return;
  function sync() { btn.disabled = !box.checked; }
  box.addEventListener('change', sync); sync();
})();
</script>

<?= $this->endSection() ?>
