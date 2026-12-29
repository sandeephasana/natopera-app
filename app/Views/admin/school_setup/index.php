<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/**
 * School Setup Wizard (V1.4.001).
 *
 * A guided, dependency-aware onboarding assistant. It creates no records — every
 * action links into the module page that already exists. All intelligence
 * (weighted progress, locking, next step) comes from SetupProgressService::wizard().
 */
helper('text');

/** minutes → "~12 min" / "~1 hr 20 min" */
$fmtTime = static function (int $m): string {
    if ($m <= 0) {
        return 'Done';
    }
    if ($m < 60) {
        return '~' . $m . ' min';
    }
    $h = intdiv($m, 60);
    $r = $m % 60;
    return '~' . $h . ' hr' . ($r ? ' ' . $r . ' min' : '');
};

$badge = static function (string $status): array {
    return [
        'completed'   => ['Completed', 'b-completed'],
        'in_progress' => ['In progress', 'b-in_progress'],
        'not_started' => ['Not started', 'b-not_started'],
    ][$status] ?? ['Not started', 'b-not_started'];
};

$w       = $wizard;
$next    = $w['next'] ?? null;
$byKey   = $w['byKey'];
$res     = $resources;

// Upcoming tasks = incomplete mandatory steps, in order.
$upcoming = array_slice(array_values(array_filter(
    $w['items'],
    static fn ($i) => $i['status'] !== 'completed' && ! empty($i['mandatory'])
)), 0, 5);

// Quick actions → step key (for smart enable/disable + routing).
$quick = [
    ['Create Location',   'locations',   'ri-map-pin-add-line'],
    ['Create Semester',   'semesters',   'ri-calendar-2-line'],
    ['Create Class',      'classes',     'ri-add-box-line'],
    ['Add Staff',       'teachers',    'ri-user-add-line'],
    ['Add Student',       'students',    'ri-user-follow-line'],
    ['Enroll Student',    'enrollment',  'ri-user-shared-line'],
    ['Configure Payments','payment',     'ri-bank-card-line'],
];
?>
<style>
.su{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px}
.su-hd{margin-bottom:18px}
.su-t{font-size:24px;font-weight:900;color:#111111}
.su-s{font-size:15px;color:#000;margin-top:3px;max-width:640px}
.grid{display:grid;grid-template-columns:1fr 330px;gap:16px;align-items:start}
@media(max-width:1050px){.grid{grid-template-columns:1fr}}
.card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 2px 10px rgba(17, 24, 39,.05);margin-bottom:16px;overflow:hidden}
.card-hd{padding:14px 18px;border-bottom:1px solid #e5e7eb;font-size:15px;font-weight:800;color:#111111;display:flex;align-items:center;gap:8px}
.card-bd{padding:18px}

/* Next recommended step hero */
.nrs{background:var(--accent-grad);border-radius:16px;padding:20px 22px;margin-bottom:16px;color:#fff;
  display:flex;gap:18px;align-items:center;flex-wrap:wrap;box-shadow:0 8px 24px rgba(17,17,17,.28)}
.nrs-ic{flex:0 0 52px;height:52px;border-radius:14px;background:rgba(255,255,255,.16);display:flex;align-items:center;justify-content:center;font-size:28px}
.nrs-main{flex:1;min-width:230px}
.nrs-k{font-size:13px;font-weight:800;letter-spacing:.7px;text-transform:uppercase;opacity:.8}
.nrs-t{font-size:20px;font-weight:900;margin-top:3px}
.nrs-d{font-size:14.5px;opacity:.9;margin-top:4px;line-height:1.5;max-width:520px}
.nrs-cta{display:inline-flex;align-items:center;gap:7px;padding:11px 20px;border-radius:10px;background:#fff;color:#075985;
  font-size:15.5px;font-weight:800;text-decoration:none;white-space:nowrap}
.nrs-cta:hover{background:#f0f9ff}
.nrs.done{background:linear-gradient(135deg,#047857,#10b981);box-shadow:0 8px 24px rgba(16,185,129,.28)}
.nrs.done .nrs-cta{color:#047857}

/* Progress */
.prog{padding:20px 18px;border-bottom:1px solid #e5e7eb;background:linear-gradient(135deg,#f0f9ff,#fff)}
.prog-top{display:flex;align-items:baseline;justify-content:space-between;margin-bottom:10px;flex-wrap:wrap;gap:8px}
.prog-pct{font-size:36px;font-weight:900;color:#0369a1;line-height:1}
.prog-lbl{font-size:14.5px;color:#000;font-weight:600}
.bar{height:11px;border-radius:99px;background:#eef0f6;overflow:hidden}
.bar>span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#0ea5e9,#38bdf8);transition:width .4s}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:13px}
.chip{display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:9px;background:#fff;border:1px solid #e5e7eb;
  font-size:13.5px;font-weight:700;color:#475569}
.chip i{color:#0369a1}
.done-note{margin-top:12px;font-size:14.5px;color:#059669;font-weight:800;display:flex;align-items:center;gap:6px}

/* Phase */
.ph-hd{padding:13px 18px;display:flex;align-items:center;gap:11px;border-bottom:1px solid #e5e7eb;background:#f9fafb}
.ph-n{flex:0 0 26px;height:26px;border-radius:8px;background:#e0f2fe;color:#0369a1;font-size:14px;font-weight:900;
  display:flex;align-items:center;justify-content:center}
.ph-t{font-size:15px;font-weight:800;color:#111111;flex:1}
.ph-p{font-size:13px;font-weight:700;color:#94a3b8}
.ph-p.full{color:#059669}

/* Step */
.it{display:flex;gap:13px;align-items:flex-start;padding:15px 18px;border-bottom:1px solid #f5f6f8}
.it:last-child{border-bottom:none}
.it.locked{opacity:.72}
.it-ic{flex:0 0 40px;height:40px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:20px}
.s-completed .it-ic{background:#d1fae5;color:#065f46}
.s-in_progress .it-ic{background:#fef3c7;color:#92400e}
.s-not_started .it-ic{background:#f3f4f6;color:#94a3b8}
.it.locked .it-ic{background:#eef0f6;color:#a1a5b0}
.it-main{flex:1;min-width:0}
.it-l{font-size:16px;font-weight:800;color:#111111;display:flex;align-items:center;gap:7px;flex-wrap:wrap}
.it-d{font-size:13.5px;color:#94a3b8;margin-top:2px}
.it-x{font-size:13.5px;color:#000;margin-top:4px;font-weight:700}
.b{display:inline-block;border-radius:7px;padding:2px 8px;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.4px}
.b-completed{background:#d1fae5;color:#065f46}
.b-in_progress{background:#fef3c7;color:#92400e}
.b-not_started{background:#f3f4f6;color:#000}
.b-opt{background:#e0f2fe;color:#0369a1}
.b-req{background:#fee2e2;color:#b91c1c}
.b-lock{background:#e5e7eb;color:#4b5563}
.st{display:flex;gap:7px;flex-wrap:wrap;margin-top:9px}
.st-c{display:inline-flex;flex-direction:column;padding:6px 11px;border-radius:9px;background:#f9fafb;border:1px solid #eff1f3;min-width:62px}
.st-v{font-size:17px;font-weight:900;color:#111111;line-height:1}
.st-k{font-size:11.5px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.3px;margin-top:3px}
.empty{margin-top:10px;padding:10px 12px;border-radius:10px;background:#f9fafb;border:1px dashed #d9dde3}
.empty-r{font-size:13.5px;color:#000;line-height:1.55}
.empty-a{font-size:13px;color:#0369a1;font-weight:700;margin-top:5px;display:flex;align-items:center;gap:5px}
.lockmsg{margin-top:9px;font-size:13.5px;color:#b45309;font-weight:700;display:flex;align-items:center;gap:5px}
.it-go{flex:0 0 auto;align-self:center;display:flex;flex-direction:column;gap:6px;align-items:flex-end}

.btn{display:inline-flex;align-items:center;gap:6px;padding:9px 15px;border:none;border-radius:9px;cursor:pointer;
  font-family:inherit;font-size:14.5px;font-weight:800;text-decoration:none;color:#fff;
  background:var(--accent-grad);white-space:nowrap}
.btn-g{background:#fff;color:#000;border:1px solid #d9dde3}
.btn-lock{background:#eef0f6;color:#94a3b8;cursor:not-allowed;pointer-events:none}
.btn-w{width:100%;justify-content:center}
.btn-sm{padding:7px 12px;font-size:13.5px}

/* Sidebar */
dl{display:grid;grid-template-columns:max-content 1fr;gap:9px 16px;margin:0;font-size:14.5px}
dt{font-weight:700;color:#000}
dd{margin:0;color:#374151;text-align:right}
.use{margin-top:4px}
.use-row{margin-bottom:11px}
.use-row:last-child{margin-bottom:0}
.use-top{display:flex;justify-content:space-between;font-size:13.5px;font-weight:700;color:#475569;margin-bottom:4px}
.use-bar{height:7px;border-radius:99px;background:#eef0f6;overflow:hidden}
.use-bar>span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#0ea5e9,#38bdf8)}
.use-bar>span.warn{background:linear-gradient(90deg,#f59e0b,#f97316)}
.qa{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.qa a{display:flex;align-items:center;gap:7px;padding:10px 11px;border-radius:9px;border:1px solid #e5e7eb;background:#fff;
  font-size:13.5px;font-weight:700;color:#475569;text-decoration:none}
.qa a:hover{border-color:#7dd3fc;color:#0369a1;background:#f0f9ff}
.qa a i{color:#0369a1;font-size:16px}
.qa a.disabled{opacity:.5;pointer-events:none;background:#f9fafb}
.qa a.disabled i{color:#a1a5b0}
.qa a.full{grid-column:1/-1;justify-content:center;background:var(--accent-grad);color:#fff;border:none}
.qa a.full i{color:#fff}
.sup a{display:flex;align-items:center;gap:8px;padding:9px 0;font-size:14.5px;color:#0369a1;text-decoration:none;font-weight:700;border-bottom:1px solid #f5f6f8}
.sup a:last-child{border-bottom:none}
.act{display:flex;gap:10px;padding:9px 0;border-bottom:1px solid #f5f6f8}
.act:last-child{border-bottom:none}
.act-i{flex:0 0 26px;height:26px;border-radius:8px;background:#f0f9ff;color:#0369a1;display:flex;align-items:center;justify-content:center;font-size:14px}
.act-t{font-size:13.5px;color:#374151;font-weight:600;line-height:1.4}
.act-m{font-size:12px;color:#a1a5b0;margin-top:1px}
.up{display:flex;align-items:center;gap:9px;padding:8px 0;border-bottom:1px solid #f5f6f8}
.up:last-child{border-bottom:none}
.up-n{flex:0 0 20px;height:20px;border-radius:6px;background:#e0f2fe;color:#0369a1;font-size:12px;font-weight:900;display:flex;align-items:center;justify-content:center}
.up-t{font-size:14px;font-weight:700;color:#374151;flex:1}
.up-s{font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.3px}
.up-s.lock{color:#b45309}.up-s.go{color:#0369a1}
.muted{font-size:13.5px;color:#94a3b8;text-align:center;padding:6px 0}
.alert{padding:11px 15px;border-radius:10px;font-size:14.5px;font-weight:700;margin-bottom:15px}
.a-ok{background:#d1fae5;color:#065f46}
@media(max-width:520px){.qa{grid-template-columns:1fr}.it-go{align-self:stretch}.it-go .btn{width:100%;justify-content:center}}
</style>

<div class="su">
  <div class="su-hd">
    <div class="su-t">Set up <?= esc($status['schoolName'] ?: 'your school') ?></div>
    <div class="su-s">Follow the guided steps below to get your school fully operational. The wizard tracks what's done, what's next, and what's waiting on an earlier step.</div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert a-ok"><?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>

  <!-- ── Next Recommended Step ─────────────────────────────────────── -->
  <?php if ($w['complete']): ?>
    <div class="nrs done">
      <div class="nrs-ic"><i class="ri-check-double-line"></i></div>
      <div class="nrs-main">
        <div class="nrs-k">You're all set</div>
        <div class="nrs-t">Your school is ready to run</div>
        <div class="nrs-d">Every required step is complete. Explore the optional phases below to add school resources, events and communication preferences whenever you like.</div>
      </div>
      <a class="nrs-cta" href="<?= base_url('school/dashboard') ?>">Open Dashboard <i class="ri-arrow-right-line"></i></a>
    </div>
  <?php elseif ($next): ?>
    <div class="nrs">
      <div class="nrs-ic"><i class="<?= esc($next['icon']) ?>"></i></div>
      <div class="nrs-main">
        <div class="nrs-k">Next recommended step</div>
        <div class="nrs-t"><?= esc($next['label']) ?></div>
        <div class="nrs-d"><?= esc($next['why']) ?></div>
      </div>
      <a class="nrs-cta" href="<?= base_url($next['action']) ?>">
        <i class="ri-arrow-right-line"></i> <?= $next['status'] === 'in_progress' ? 'Continue' : 'Start' ?> <?= esc($next['label']) ?>
      </a>
    </div>
  <?php endif; ?>

  <div class="grid">
    <!-- ── Main column ──────────────────────────────────────────────── -->
    <div>
      <!-- Weighted progress -->
      <div class="card">
        <div class="prog">
          <div class="prog-top">
            <div>
              <div class="prog-pct"><?= (int) $w['percent'] ?>%</div>
              <div class="prog-lbl">Weighted setup progress</div>
            </div>
            <div class="prog-lbl" style="text-align:right">
              Required steps: <?= (int) $w['mandatoryDone'] ?>/<?= (int) $w['mandatoryTotal'] ?>
            </div>
          </div>
          <div class="bar"><span style="width:<?= (int) $w['percent'] ?>%"></span></div>
          <div class="chips">
            <span class="chip"><i class="ri-checkbox-circle-line"></i> <?= (int) $w['doneCount'] ?> completed</span>
            <span class="chip"><i class="ri-time-line"></i> <?= (int) $w['remainingCount'] ?> remaining</span>
            <span class="chip"><i class="ri-hourglass-line"></i> <?= esc($fmtTime((int) $w['minutes'])) ?> left</span>
          </div>
          <?php if ($w['complete']): ?>
            <div class="done-note"><i class="ri-check-double-line"></i> All required steps are complete — your school is ready.</div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Phases -->
      <?php foreach ($w['phases'] as $ph): ?>
        <div class="card">
          <div class="ph-hd">
            <div class="ph-n"><?= (int) $ph['num'] ?></div>
            <div class="ph-t"><?= esc($ph['label']) ?></div>
            <?php if ($ph['total'] > 0): ?>
              <div class="ph-p <?= $ph['done'] === $ph['total'] ? 'full' : '' ?>">
                <?= (int) $ph['done'] ?>/<?= (int) $ph['total'] ?> done
              </div>
            <?php endif; ?>
          </div>

          <?php foreach ($ph['items'] as $it): ?>
            <?php
              $locked = ! empty($it['locked']);
              $done   = $it['status'] === 'completed';
              [$bLabel, $bClass] = $badge($it['status']);
              $info   = ! empty($it['informational']);
            ?>
            <div class="it s-<?= esc($it['status']) ?><?= $locked ? ' locked' : '' ?>">
              <div class="it-ic"><i class="<?= $locked ? 'ri-lock-2-line' : esc($it['icon']) ?>"></i></div>
              <div class="it-main">
                <div class="it-l">
                  <?= esc($it['label']) ?>
                  <?php if ($info): ?>
                    <span class="b b-opt">Optional</span>
                  <?php elseif ($locked): ?>
                    <span class="b b-lock"><i class="ri-lock-2-line"></i> Locked</span>
                  <?php else: ?>
                    <span class="b <?= $bClass ?>"><?= esc($bLabel) ?></span>
                    <?php if ($it['mandatory'] && ! $done): ?><span class="b b-req">Required</span>
                    <?php elseif (! $it['mandatory']): ?><span class="b b-opt">Optional</span><?php endif; ?>
                  <?php endif; ?>
                </div>
                <div class="it-d"><?= esc($it['desc']) ?></div>
                <div class="it-x"><?= esc($it['detail']) ?></div>

                <?php if (! empty($it['stats'])): ?>
                  <div class="st">
                    <?php foreach ($it['stats'] as $k => $v): ?>
                      <div class="st-c"><div class="st-v"><?= esc($v) ?></div><div class="st-k"><?= esc($k) ?></div></div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <?php if ($locked): ?>
                  <div class="lockmsg"><i class="ri-lock-2-line"></i> <?= esc($it['blockedReason']) ?></div>
                <?php elseif (! $done): ?>
                  <div class="empty">
                    <div class="empty-r"><?= esc($it['why']) ?></div>
                    <?php if (! empty($it['after'])): ?>
                      <div class="empty-a"><i class="ri-lock-unlock-line"></i> <?= esc($it['after']) ?></div>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>

              <div class="it-go">
                <?php if ($done): ?>
                  <a class="btn btn-g btn-sm" href="<?= base_url($it['route']) ?>">Review <i class="ri-arrow-right-line"></i></a>
                <?php elseif ($locked): ?>
                  <span class="btn btn-lock btn-sm"><i class="ri-lock-2-line"></i> Locked</span>
                <?php elseif ($info): ?>
                  <a class="btn btn-g btn-sm" href="<?= base_url($it['route']) ?>">Open <i class="ri-arrow-right-line"></i></a>
                <?php else: ?>
                  <a class="btn btn-sm" href="<?= base_url($it['action']) ?>">
                    <?= $it['status'] === 'in_progress' ? 'Continue' : 'Set up' ?> <i class="ri-arrow-right-line"></i>
                  </a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- ── Sidebar ──────────────────────────────────────────────────── -->
    <div>
      <!-- School status -->
      <div class="card">
        <div class="card-hd"><i class="ri-building-4-line"></i> School Status</div>
        <div class="card-bd">
          <dl>
            <dt>Setup</dt><dd><?= (int) $w['percent'] ?>% complete</dd>
            <dt>Plan</dt><dd><?= esc($status['planName'] ?: ($res['planName'] ?: 'No active plan')) ?></dd>
            <dt>Subscription</dt>
            <dd>
              <?php if ($status['daysLeft'] !== null): ?>
                <?= (int) $status['daysLeft'] ?> day<?= (int) $status['daysLeft'] === 1 ? '' : 's' ?> left
              <?php elseif (! empty($status['expiresAt'])): ?>
                until <?= esc(date('M j, Y', strtotime($status['expiresAt']))) ?>
              <?php else: ?>Active<?php endif; ?>
            </dd>
            <dt>Activated</dt>
            <dd><?= ! empty($status['activatedAt']) ? esc(date('M j, Y', strtotime($status['activatedAt']))) : '—' ?></dd>
            <dt>Storage</dt>
            <dd><?= $res['storageMb'] !== null ? ($res['storageMb'] >= 1024 ? round($res['storageMb'] / 1024, 1) . ' GB' : (int) $res['storageMb'] . ' MB') : '—' ?></dd>
            <dt>Users</dt><dd><?= (int) $res['users'] ?></dd>
          </dl>

          <div class="use">
            <?php
              $useRows = [
                'Students'  => $res['usage']['students'],
                'Teachers'  => $res['usage']['teachers'],
                'Locations' => $res['usage']['locations'],
                'Classes'   => $res['usage']['classes'],
              ];
            ?>
            <?php foreach ($useRows as $label => $u): ?>
              <?php
                $max = $u['max'];
                $pct = ($max && $max > 0) ? min(100, (int) round($u['used'] / $max * 100)) : 0;
                $warn = $pct >= 85;
              ?>
              <div class="use-row">
                <div class="use-top">
                  <span><?= esc($label) ?></span>
                  <span><?= (int) $u['used'] ?><?= $max ? ' / ' . (int) $max : '' ?></span>
                </div>
                <?php if ($max): ?>
                  <div class="use-bar"><span class="<?= $warn ? 'warn' : '' ?>" style="width:<?= $pct ?>%"></span></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Quick actions -->
      <div class="card">
        <div class="card-hd"><i class="ri-flashlight-line"></i> Quick Actions</div>
        <div class="card-bd">
          <div class="qa">
            <?php foreach ($quick as [$label, $key, $icon]):
              $step   = $byKey[$key] ?? null;
              $locked = $step ? ! empty($step['locked']) : false;
              $route  = $step['action'] ?? 'school/dashboard';
              $title  = $locked && $step ? esc($step['blockedReason']) : '';
            ?>
              <a class="<?= $locked ? 'disabled' : '' ?>" href="<?= base_url($route) ?>" title="<?= $title ?>">
                <i class="<?= $locked ? 'ri-lock-2-line' : esc($icon) ?>"></i> <?= esc($label) ?>
              </a>
            <?php endforeach; ?>
            <a class="full" href="<?= base_url('school/dashboard') ?>"><i class="ri-dashboard-3-line"></i> Open Dashboard</a>
          </div>
        </div>
      </div>

      <!-- Upcoming tasks -->
      <div class="card">
        <div class="card-hd"><i class="ri-task-line"></i> Upcoming Tasks</div>
        <div class="card-bd">
          <?php if ($upcoming): ?>
            <?php foreach ($upcoming as $i => $t): ?>
              <div class="up">
                <div class="up-n"><?= $i + 1 ?></div>
                <div class="up-t"><?= esc($t['label']) ?></div>
                <div class="up-s <?= ! empty($t['locked']) ? 'lock' : 'go' ?>">
                  <?= ! empty($t['locked']) ? 'Locked' : 'Ready' ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="muted"><i class="ri-check-double-line"></i> No required tasks left.</div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Recent activity -->
      <div class="card">
        <div class="card-hd"><i class="ri-history-line"></i> Recent Activity</div>
        <div class="card-bd">
          <?php if ($activity): ?>
            <?php foreach ($activity as $a): ?>
              <div class="act">
                <div class="act-i"><i class="ri-pulse-line"></i></div>
                <div>
                  <div class="act-t"><?= esc($a['description'] ?: ucwords(str_replace('_', ' ', $a['action'] ?? ''))) ?></div>
                  <div class="act-m">
                    <?= ! empty($a['actor_name']) ? esc($a['actor_name']) . ' · ' : '' ?>
                    <?= ! empty($a['created_at']) ? esc(date('M j, g:i a', strtotime($a['created_at']))) : '' ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="muted">No activity yet.</div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Support / quick links -->
      <div class="card">
        <div class="card-hd"><i class="ri-lifebuoy-line"></i> Support &amp; Links</div>
        <div class="card-bd sup">
          <a href="<?= base_url('admin/school-settings') ?>"><i class="ri-settings-3-line"></i> School settings</a>
          <a href="<?= base_url('admin/plan-usage') ?>"><i class="ri-vip-crown-line"></i> Plan &amp; usage</a>
          <a href="<?= base_url('admin/inbox') ?>"><i class="ri-mail-line"></i> Messages</a>
          <a href="<?= base_url('admin/reports-advanced') ?>"><i class="ri-bar-chart-box-line"></i> Reports</a>
        </div>
      </div>

      <!-- Skip / restore -->
      <div class="card">
        <div class="card-bd">
          <?php if ($dismissed): ?>
            <p style="font-size:14px;color:#000;line-height:1.55;margin-bottom:11px;">The setup banner is hidden on your dashboard.</p>
            <form method="post" action="<?= base_url('admin/school-setup/restore') ?>">
              <?= csrf_field() ?>
              <button class="btn btn-g btn-w" type="submit"><i class="ri-eye-line"></i> Show banner again</button>
            </form>
          <?php else: ?>
            <p style="font-size:14px;color:#000;line-height:1.55;margin-bottom:11px;">Not now? You can hide this wizard and finish setup later.</p>
            <form method="post" action="<?= base_url('admin/school-setup/dismiss') ?>">
              <?= csrf_field() ?>
              <button class="btn btn-g btn-w" type="submit"><i class="ri-close-line"></i> Skip for now</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
