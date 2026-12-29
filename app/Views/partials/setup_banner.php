<?php
/**
 * School setup progress banner (V1.1-008).
 *
 * Include from a dashboard view:  <?= view('partials/setup_banner') ?>
 *
 * Self-contained and self-suppressing: renders nothing unless the viewer is a
 * tenant admin whose setup is below the configured threshold and who has not
 * dismissed it. Safe to include anywhere — it never throws.
 */
if (! in_array(session()->get('user_role'), ['school_admin', 'staff'], true)) {
    return;
}

$__tenantId = (int) session()->get('tenant_id');
if ($__tenantId <= 0) {
    return;
}

try {
    $__setup = new \App\Services\SetupProgressService();

    if ($__setup->isDismissed($__tenantId)) {
        return;
    }

    $__s         = $__setup->summary($__tenantId);
    $__threshold = (int) config('Registration')->setupBannerThreshold;

    // Hide once the school is past the threshold (or all required steps done).
    if ($__s['complete'] || $__s['percent'] >= $__threshold) {
        return;
    }

    $__next = null;
    foreach ($__s['items'] as $__i) {
        if (empty($__i['informational']) && $__i['status'] !== 'completed' && $__i['mandatory']) {
            $__next = $__i;
            break;
        }
    }
} catch (\Throwable $e) {
    log_message('error', 'setup_banner failed: ' . $e->getMessage());
    return;
}
?>
<style>
.sb{background:linear-gradient(135deg,#f0f9ff,#fff);border:1px solid #bae6fd;border-radius:14px;
  padding:15px 18px;margin-bottom:18px;display:flex;gap:16px;align-items:center;flex-wrap:wrap;
  font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif}
.sb-ic{flex:0 0 40px;height:40px;border-radius:12px;background:#e0f2fe;color:#0369a1;
  display:flex;align-items:center;justify-content:center;font-size:21px}
.sb-main{flex:1;min-width:200px}
.sb-t{font-size:15.5px;font-weight:800;color:#111111}
.sb-s{font-size:13.5px;color:#000;margin-top:2px}
.sb-bar{height:7px;border-radius:99px;background:#eef0f6;overflow:hidden;margin-top:8px;max-width:340px}
.sb-bar>span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#0ea5e9,#38bdf8)}
.sb-act{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.sb-btn{display:inline-flex;align-items:center;gap:6px;padding:9px 15px;border:none;border-radius:9px;cursor:pointer;
  font-family:inherit;font-size:14.5px;font-weight:800;text-decoration:none;color:#fff;
  background:linear-gradient(135deg,#111111,#2b2f36)}
.sb-btn-g{background:#fff;color:#000;border:1px solid #d9dde3}
</style>
<div class="sb">
  <div class="sb-ic"><i class="ri-rocket-2-line"></i></div>
  <div class="sb-main">
    <div class="sb-t">Finish setting up your school — <?= (int) $__s['percent'] ?>% complete</div>
    <div class="sb-s">
      <?= (int) $__s['mandatoryDone'] ?> of <?= (int) $__s['mandatoryTotal'] ?> required steps done<?php
        if ($__next) { echo ' · Next: ' . esc($__next['label']); } ?>
    </div>
    <div class="sb-bar"><span style="width:<?= (int) $__s['percent'] ?>%"></span></div>
  </div>
  <div class="sb-act">
    <?php if ($__next): ?>
      <a class="sb-btn-g sb-btn" href="<?= base_url($__next['route']) ?>" style="background:#fff;color:#0369a1;border:1px solid #bae6fd;">
        <?= esc($__next['label']) ?> <i class="ri-arrow-right-line"></i>
      </a>
    <?php endif; ?>
    <a class="sb-btn" href="<?= base_url('admin/school-setup') ?>"><i class="ri-list-check-2"></i> View checklist</a>
  </div>
</div>
