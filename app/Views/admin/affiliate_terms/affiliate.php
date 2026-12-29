<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<?php
/**
 * V6.6.001 — School: manage ONE affiliate's Terms & Conditions and see its
 * acceptance. Everything on this page belongs to this affiliate alone: its
 * current version, its version history, its acceptance record.
 *
 * @var array  $affiliate   id, name, status, email
 * @var ?array $current     this affiliate's active nato_policies row
 * @var array  $versions    this affiliate's versions, newest first (+acceptance_count)
 * @var array  $status      AffiliateTermsService::status()
 * @var array  $history     this affiliate's acceptances, newest first
 * @var array  $accByPolicy policy_id → acceptance row (for the per-version state)
 * @var string $seed        pre-fill for the FIRST version (School Settings template)
 * @var bool   $canPublish  school_admin only
 */
$dt   = static fn(?string $s): string => $s ? date('M j, Y \a\t g:i A', strtotime($s)) : '—';
$who  = static fn(?array $a): string => $a ? (trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?: ($a['user_email'] ?? '')) : '—';
$PILL = ['accepted' => 'ok', 'outdated' => 'warn', 'none' => 'bad', 'no_terms' => 'na'];
$state = $status['state']; $acc = $status['accepted']; $latest = $status['latest'];
$affName = $affiliate['name'] !== '' ? $affiliate['name'] : 'Affiliate #' . $affiliate['id'];
$nextV   = $current ? ((int) $current['version'] + 1) : 1;
$draftTitle   = old('title') ?: ($current['title'] ?? \App\Libraries\AffiliateTermsService::DEFAULT_TITLE);
$draftContent = old('content') ?? ($current['content'] ?? $seed);
?>
<style>
.at-wrap { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:#f5f6f8; min-height:100vh; padding:24px 24px 70px; color:#1c3b4a; }
.at-wrap * { box-sizing:border-box; }
.at-back { display:inline-flex; align-items:center; gap:7px; margin-bottom:12px; font-size:16px; font-weight:600; color:#0284c7; text-decoration:none; }
.at-back:hover { text-decoration:underline; }
.at-head { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:18px; }
.at-head .eyebrow { font-size:13px; font-weight:800; color:#8b8f9a; text-transform:uppercase; letter-spacing:.6px; margin-bottom:4px; }
.at-head h1 { font-size:26px; font-weight:900; margin:0 0 4px; letter-spacing:-.3px; display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.at-head h1 i { color:#0284c7; }
.at-head p { margin:0; font-size:15.5px; color:#6b7280; }
.at-btn { display:inline-flex; align-items:center; gap:7px; border-radius:11px; padding:10px 16px; font-size:15px; font-weight:800; cursor:pointer; text-decoration:none; border:1.5px solid #e6e8ec; background:#fff; color:#1c3b4a; font-family:inherit; transition:.15s; }
.at-btn:hover { border-color:#0284c7; color:#0284c7; }
.at-btn.primary { background:#111111; border-color:#0284c7; color:#fff; box-shadow:0 4px 14px rgba(70, 160, 201,.25); }
.at-btn.primary:hover { background:#2b2f36; color:#fff; }
.at-btn:disabled { opacity:.45; cursor:not-allowed; }
.at-alert { border-radius:12px; padding:12px 16px; margin-bottom:16px; font-size:15.5px; font-weight:600; display:flex; gap:9px; align-items:center; }
.at-alert.ok  { background:#e7f8f0; border:1px solid #b7ebd2; color:#14532d; }
.at-alert.err { background:#fdecec; border:1px solid #f5c2c2; color:#a12626; }
.at-grid { display:grid; grid-template-columns:minmax(0,7fr) minmax(0,5fr); gap:18px; align-items:start; }
@media (max-width:1100px){ .at-grid{ grid-template-columns:1fr; } }
.at-card { background:#fff; border:1px solid #e6e8ec; border-radius:18px; box-shadow:0 6px 28px rgba(50, 98, 120,.06); margin-bottom:18px; overflow:hidden; }
.at-card-hd { padding:15px 20px; border-bottom:1px solid #ebedf0; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
.at-card-hd h3 { margin:0; font-size:17px; font-weight:800; display:flex; align-items:center; gap:8px; }
.at-card-hd h3 i { color:#0284c7; }
.at-card-bd { padding:18px 20px; }
.at-v { display:inline-block; background:#efeaff; color:#0284c7; border-radius:7px; padding:3px 10px; font-size:14px; font-weight:800; }
.at-meta { display:flex; gap:14px; flex-wrap:wrap; font-size:14.5px; color:#8b8f9a; margin:8px 0 14px; }
.at-meta b { color:#1c3b4a; font-weight:700; }
.doc-body { font-size:16px; line-height:1.7; color:#363a42; white-space:pre-wrap; word-wrap:break-word; border:1px solid #ebedf0; border-radius:12px; padding:16px 18px; background:#fcfbff; max-height:300px; overflow:auto; }
.at-empty { text-align:center; color:#8b8f9a; padding:24px 10px; font-size:16px; line-height:1.6; }
.at-empty i { font-size:36px; display:block; margin-bottom:8px; opacity:.6; }
label.at-lbl { display:block; font-size:13px; font-weight:800; color:#8b8f9a; text-transform:uppercase; letter-spacing:.5px; margin:0 0 6px; }
.at-input, .at-text { width:100%; padding:11px 13px; border:1.5px solid #e6e8ec; border-radius:12px; font-size:16px; font-family:inherit; outline:none; background:#fcfbff; color:#1c3b4a; margin-bottom:14px; }
.at-text { min-height:260px; resize:vertical; line-height:1.6; }
.at-input:focus, .at-text:focus { border-color:#0284c7; background:#fff; box-shadow:0 0 0 3px rgba(70, 160, 201,.12); }
.at-warn { background:#fff7e6; border:1px solid #f9dfa6; color:#7c4a03; border-radius:12px; padding:12px 14px; font-size:15px; line-height:1.55; margin-bottom:14px; }
.at-warn label { display:flex; gap:10px; align-items:flex-start; cursor:pointer; font-weight:600; }
.at-warn input { width:18px; height:18px; margin-top:1px; accent-color:#0284c7; flex:none; }
.at-dl { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:14px; }
.at-dl .k { font-size:12.5px; font-weight:800; color:#8b8f9a; text-transform:uppercase; letter-spacing:.5px; margin-bottom:4px; }
.at-dl .v { font-size:16px; font-weight:700; word-break:break-word; }
.at-dl .v small { display:block; font-size:14px; color:#8b8f9a; font-weight:600; margin-top:2px; }
.pill { display:inline-flex; align-items:center; gap:6px; border-radius:20px; padding:4px 12px 4px 9px; font-size:14px; font-weight:800; white-space:nowrap; }
.pill::before { content:''; width:7px; height:7px; border-radius:50%; background:currentColor; opacity:.85; }
.pill.ok { background:#e7f8f0; color:#14532d; } .pill.warn { background:#fff7e6; color:#7c4a03; } .pill.bad { background:#fdecec; color:#a12626; } .pill.na { background:#f1f5f9; color:#475569; }
.at-tbl { width:100%; border-collapse:collapse; font-size:15px; }
.at-tbl th { text-align:left; font-size:12.5px; text-transform:uppercase; letter-spacing:.6px; color:#8b8f9a; padding:10px 12px; border-bottom:1px solid #ebedf0; white-space:nowrap; }
.at-tbl td { padding:11px 12px; border-bottom:1px solid #f2f3f5; vertical-align:top; }
.at-tbl tr:last-child td { border-bottom:none; }
.at-link { display:inline-flex; align-items:center; gap:5px; color:#0284c7; font-weight:700; text-decoration:none; font-size:14.5px; white-space:nowrap; }
.at-link:hover { text-decoration:underline; }
.at-sub { font-size:13px; color:#8b8f9a; margin-top:2px; }
.at-scroll { overflow-x:auto; }
</style>

<div class="at-wrap">
  <a class="at-back" href="<?= base_url('admin/affiliate-terms') ?>" data-back><i class="ri-arrow-left-line"></i> Back</a>
  <div class="at-head">
    <div>
      <div class="eyebrow">Affiliate Terms &amp; Conditions</div>
      <h1><i class="ri-file-shield-2-line"></i> <?= esc($affName) ?> <span class="pill <?= $PILL[$state] ?? 'na' ?>"><?= esc($status['label']) ?></span></h1>
      <p>These terms, their versions and this acceptance record belong to <b><?= esc($affName) ?></b> only. Publishing here never affects any other affiliate.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= base_url('admin/affiliates/view/' . (int) $affiliate['id']) ?>" class="at-btn"><i class="ri-building-2-line"></i> Affiliate profile</a>
      <?php if ($canPublish): ?><a href="#publish" class="at-btn primary"><i class="ri-upload-2-line"></i> Publish <?= $current ? 'New Version' : 'First Version' ?></a><?php endif; ?>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?><div class="at-alert ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?><div class="at-alert err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <div class="at-grid">
    <!-- ── Left: current terms + publish ─────────────────────────────── -->
    <div>
      <div class="at-card">
        <div class="at-card-hd">
          <h3><i class="ri-file-text-line"></i> Current Terms</h3>
          <?php if ($current): ?><a href="<?= base_url('admin/affiliate-terms/version/' . (int) $current['id']) ?>" class="at-link"><i class="ri-external-link-line"></i> View Current Terms</a><?php endif; ?>
        </div>
        <div class="at-card-bd">
          <?php if (!$current): ?>
            <div class="at-empty"><i class="ri-draft-line"></i>No terms have been published for <?= esc($affName) ?> yet.<br>
              <?= $seed !== '' ? 'The school\'s "School–Affiliate Terms" template has been pre-filled below as a starting point — edit it freely; the published copy is independent of the template.' : 'Write the first version below.' ?></div>
          <?php else: ?>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:6px;">
              <span class="at-v">Version <?= esc($current['version']) ?></span>
              <span style="font-weight:800;font-size:17px;"><?= esc($current['title']) ?></span>
            </div>
            <div class="at-meta"><span>Published <b><?= $dt($current['created_at']) ?></b></span><span><?= count($versions) ?> version<?= count($versions) === 1 ? '' : 's' ?> in total</span></div>
            <div class="doc-body"><?= esc($current['content']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="at-card" id="publish">
        <div class="at-card-hd"><h3><i class="ri-upload-2-line"></i> Publish <?= $current ? 'New Version (v' . $nextV . ')' : 'First Version (v1)' ?> for <?= esc($affName) ?></h3></div>
        <div class="at-card-bd">
          <?php if (!$canPublish): ?>
            <div class="at-empty"><i class="ri-lock-line"></i>Only the school admin can publish terms. You can review versions and acceptance here.</div>
          <?php else: ?>
            <form method="post" action="<?= base_url('admin/affiliate-terms/affiliate/' . (int) $affiliate['id'] . '/publish') ?>">
              <?= csrf_field() ?>
              <label class="at-lbl" for="at-title">Title</label>
              <input class="at-input" id="at-title" name="title" maxlength="255" value="<?= esc($draftTitle) ?>" placeholder="Affiliate Terms & Conditions">
              <label class="at-lbl" for="at-content">Terms text<?= $current ? ' — pre-filled from v' . esc($current['version']) . '; edit and publish to create v' . $nextV : '' ?></label>
              <textarea class="at-text" id="at-content" name="content" placeholder="Paste or write the full terms of understanding between the school and this affiliate…"><?= esc($draftContent) ?></textarea>
              <div class="at-warn">
                <label><input type="checkbox" name="confirm_publish" value="1" id="at-confirm">
                  <span>I understand that publishing v<?= $nextV ?> for <b><?= esc($affName) ?></b> is permanent, that <?= $current ? 'v' . esc($current['version']) . ' and its acceptance stay on record unchanged' : 'it cannot be edited afterwards — only superseded' ?>, that <?= esc($affName) ?> will be asked to accept it, and that no other affiliate is affected.</span></label>
              </div>
              <button type="submit" class="at-btn primary" id="at-publish" disabled><i class="ri-upload-2-line"></i> Publish v<?= $nextV ?></button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- ── Right: acceptance + history ────────────────────────────────── -->
    <div>
      <div class="at-card">
        <div class="at-card-hd"><h3><i class="ri-shield-check-line"></i> Acceptance</h3><span class="pill <?= $PILL[$state] ?? 'na' ?>"><?= esc($status['label']) ?></span></div>
        <div class="at-card-bd">
          <?php if ($state === 'no_terms'): ?>
            <div class="at-empty">Nothing to accept until a version is published.</div>
          <?php else: ?>
            <div class="at-dl">
              <div><div class="k">Status</div><div class="v"><?= esc($status['label']) ?></div></div>
              <?php if ($state === 'accepted'): ?>
                <div><div class="k">Version</div><div class="v"><span class="at-v">v<?= esc($acc['version']) ?></span><small>current</small></div></div>
                <div><div class="k">Accepted</div><div class="v"><?= $dt($acc['accepted_at']) ?></div></div>
                <div><div class="k">Accepted by</div><div class="v"><?= esc($who($acc)) ?><small><?= esc($acc['user_email']) ?></small></div></div>
                <div><div class="k">IP</div><div class="v"><?= esc($acc['ip_address'] ?: '—') ?></div></div>
              <?php elseif ($state === 'outdated'): ?>
                <div><div class="k">Current version</div><div class="v"><span class="at-v">v<?= esc($current['version']) ?></span><small>awaiting acceptance</small></div></div>
                <div><div class="k">Last accepted</div><div class="v"><span class="at-v">v<?= esc($latest['version']) ?></span><small><?= $dt($latest['accepted_at']) ?></small></div></div>
                <div><div class="k">Accepted by</div><div class="v"><?= esc($who($latest)) ?><small><?= esc($latest['user_email']) ?></small></div></div>
                <div><div class="k">IP</div><div class="v"><?= esc($latest['ip_address'] ?: '—') ?></div></div>
              <?php else: ?>
                <div><div class="k">Current version</div><div class="v"><span class="at-v">v<?= esc($current['version']) ?></span><small>never accepted</small></div></div>
                <div><div class="k">Accepted</div><div class="v">—</div></div>
                <div><div class="k">Accepted by</div><div class="v">—</div></div>
                <div><div class="k">IP</div><div class="v">—</div></div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="at-card">
        <div class="at-card-hd"><h3><i class="ri-history-line"></i> Version History</h3></div>
        <?php if (empty($versions)): ?>
          <div class="at-card-bd"><div class="at-empty">Nothing published yet.</div></div>
        <?php else: ?>
        <div class="at-scroll">
          <table class="at-tbl">
            <thead><tr><th>Version</th><th>Published</th><th>Acceptance</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($versions as $v): $pa = $accByPolicy[(int) $v['id']] ?? null; $isCur = (int) $v['is_active'] === 1; ?>
              <tr>
                <td><span class="at-v">v<?= esc($v['version']) ?></span> <?= $isCur ? '<span class="pill ok" style="margin-left:4px;">current</span>' : '' ?><div class="at-sub"><?= esc($v['title']) ?></div></td>
                <td><?= $dt($v['created_at']) ?></td>
                <td>
                  <?php if ($pa): ?><span class="pill ok">Accepted</span><div class="at-sub"><?= $dt($pa['accepted_at']) ?> · <?= esc($who($pa)) ?></div>
                  <?php elseif ($isCur): ?><span class="pill warn">Required</span><div class="at-sub">not yet accepted</div>
                  <?php else: ?><span class="pill na">Superseded</span><div class="at-sub">never accepted</div><?php endif; ?>
                </td>
                <td style="text-align:right;"><a href="<?= base_url('admin/affiliate-terms/version/' . (int) $v['id']) ?>" class="at-link"><i class="ri-eye-line"></i> View</a></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <div class="at-card">
        <div class="at-card-hd"><h3><i class="ri-list-check-2"></i> Acceptance History</h3></div>
        <?php if (empty($history)): ?>
          <div class="at-card-bd"><div class="at-empty">No acceptances recorded for <?= esc($affName) ?>.</div></div>
        <?php else: ?>
        <div class="at-scroll">
          <table class="at-tbl">
            <thead><tr><th>Version</th><th>Accepted at</th><th>Accepted by</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($history as $h): ?>
              <tr>
                <td><a href="<?= base_url('admin/affiliate-terms/version/' . (int) $h['policy_id']) ?>" class="at-link"><span class="at-v">v<?= esc($h['version']) ?></span></a></td>
                <td><?= $dt($h['accepted_at']) ?></td>
                <td><?= esc($who($h)) ?><div class="at-sub"><?= esc($h['user_email']) ?></div></td>
                <td><?= esc($h['ip_address'] ?: '—') ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
// Convenience only — AffiliateTerms::publish() re-checks confirm_publish server-side.
(function(){ var c=document.getElementById('at-confirm'), b=document.getElementById('at-publish'); if(!c||!b) return;
  function s(){ b.disabled=!c.checked; } c.addEventListener('change',s); s(); })();
</script>

<?= $this->endSection() ?>
