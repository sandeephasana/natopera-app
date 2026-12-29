<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
:root {
  --rm-bg: var(--bg-primary, #f5f6f8);
  --rm-card: var(--bg-card, #fff);
  --rm-card-2: var(--bg-card-2, #f8fafc);
  --rm-text: var(--text-primary, #111111);
  --rm-text-sec: var(--text-secondary, #000);
  --rm-border: var(--border-color, #e5e7eb);
  --rm-accent: var(--accent, #0ea5e9);
}
.rm-wrap { font-family: inherit; background: var(--rm-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--rm-text); }
.rm-wrap * { box-sizing: border-box; }

/* Header */
.rm-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; }
.rm-header h1 { font-size: 28px; font-weight: 900; color: var(--rm-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 10px; }
.rm-header h1 i { color: var(--rm-accent); }
.rm-header p { font-size: 15.5px; color: var(--rm-text-sec); margin: 0; font-weight: 500; }

.rm-btn-send { display: inline-flex; align-items: center; justify-content: center; gap: 8px; background: var(--accent-grad); color: #fff; border: none; border-radius: 12px; padding: 11px 20px; font-size: 15.5px; font-weight: 800; cursor: pointer; transition: 0.2s; font-family: inherit; box-shadow: 0 4px 14px rgba(17,17,17,0.25); }
.rm-btn-send:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(17,17,17,0.35); }

/* Alerts & Notices */
.rm-alert-ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.rm-alert-err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.rm-note { background: #fffbeb; border: 1px solid #fde68a; border-radius: 14px; padding: 14px 18px; font-size: 15px; color: #92400e; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }

/* KPI Cards */
.rm-kpi-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }

.rm-kpi { background: var(--rm-card); border-radius: 18px; border: 1px solid var(--rm-border); padding: 18px 20px; box-shadow: 0 4px 14px rgba(0,0,0,0.02); transition: transform 0.2s, box-shadow 0.2s; display: flex; align-items: center; gap: 14px; }
.rm-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.06); }
.rm-kpi-ic { width: 44px; height: 44px; border-radius: 13px; display: grid; place-items: center; font-size: 22px; flex: 0 0 auto; background: rgba(14, 165, 233,0.1); color: var(--rm-accent); }
.rm-kpi.k-due .rm-kpi-ic { background: rgba(220,38,38,0.1); color: #dc2626; }
.rm-kpi.k-inv .rm-kpi-ic { background: rgba(16,185,129,0.1); color: #10b981; }

.rm-kpi-val { font-size: 26px; font-weight: 900; color: var(--rm-text); line-height: 1.1; }
.rm-kpi.k-due .rm-kpi-val { color: #dc2626; }
.rm-kpi.k-inv .rm-kpi-val { color: #10b981; }
.rm-kpi-lbl { font-size: 13px; font-weight: 800; color: var(--rm-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 3px; }

/* Table Container */
.rm-card { background: var(--rm-card); border-radius: 20px; border: 1px solid var(--rm-border); overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.03); }
.rm-scroll { overflow-x: auto; }
.rm-tbl { width: 100%; border-collapse: collapse; min-width: 700px; }
.rm-tbl th { font-size: 13px; font-weight: 800; color: var(--rm-text-sec); text-transform: uppercase; letter-spacing: 0.6px; padding: 14px 20px; border-bottom: 1px solid var(--rm-border); text-align: left; background: var(--rm-card-2); white-space: nowrap; }
.rm-tbl td { padding: 14px 20px; border-bottom: 1px solid var(--rm-border); font-size: 15.5px; color: var(--rm-text); vertical-align: middle; }
.rm-tbl tr:last-child td { border-bottom: none; }
.rm-tbl tr:hover td { background: var(--bg-hover, #fcfbfe); }

.rm-inv-pill { background: var(--rm-card-2); color: var(--rm-text-sec); border: 1px solid var(--rm-border); border-radius: 20px; padding: 3px 10px; font-size: 13.5px; font-weight: 800; display: inline-block; white-space: nowrap; }

.rm-empty { text-align: center; padding: 60px 20px; color: var(--rm-text-sec); }
.rm-empty i { font-size: 48px; margin-bottom: 12px; opacity: 0.6; color: #10b981; display: block; }
.rm-empty p { font-size: 16px; font-weight: 600; color: var(--rm-text-sec); margin: 0; }

@media(min-width: 641px) {
  .rm-mobile-cards { display: none !important; }
}

@media(max-width: 640px) {
  .rm-wrap { padding: 12px 12px 60px; }
  .rm-header { margin-bottom: 14px; gap: 10px; }
  .rm-header h1 { font-size: 24px; margin-bottom: 2px; }
  .rm-header p { font-size: 14px; }
  .rm-header form { width: 100%; }
  .rm-btn-send { width: 100%; padding: 10px 14px; font-size: 15px; }

  .rm-kpi-row { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; margin-bottom: 14px !important; }
  .rm-kpi { padding: 10px 12px !important; gap: 8px !important; border-radius: 14px !important; }
  .rm-kpi-ic { width: 34px !important; height: 34px !important; font-size: 18px !important; border-radius: 10px !important; }
  .rm-kpi-val { font-size: 19px !important; }
  .rm-kpi-lbl { font-size: 11.5px !important; margin-top: 1px !important; }

  .rm-scroll { display: none !important; }
  .rm-mobile-cards { display: flex; flex-direction: column; gap: 10px; padding: 12px; }
  .rm-m-card { background: var(--rm-card); border: 1px solid var(--rm-border); border-radius: 16px; padding: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
  .rm-m-card-hd { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
  .rm-m-student { font-size: 16.5px; font-weight: 800; color: var(--rm-text); }
  .rm-m-email { font-size: 14px; color: var(--rm-text-sec); margin-bottom: 3px; display: flex; align-items: center; gap: 5px; }
  .rm-m-ft { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--rm-border); }
}
</style>

<div class="rm-wrap">
  <div class="rm-header">
    <div>
      <h1><i class="ri-alarm-warning-line"></i> Payment Reminders<?= help_button('admin.reminders') ?></h1>
      <p>Send a reminder (in-app + email) to every student with an outstanding balance.</p>
    </div>
    <?php if (!empty($students)): ?>
    <form method="POST" action="<?= base_url('admin/reminders/send') ?>" onsubmit="return confirm('Send reminders to <?= count($students) ?> student(s) with outstanding balances?')">
      <?= csrf_field() ?>
      <button type="submit" class="rm-btn-send"><i class="ri-mail-send-line"></i> Send Reminders to All (<?= count($students) ?>)</button>
    </form>
    <?php endif; ?>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="rm-alert-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="rm-alert-err"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <?php if (!$emailReady): ?>
    <div class="rm-note"><i class="ri-information-line"></i> Brevo email isn't configured yet — reminders will still post <strong>in-app notifications</strong>. Add <code>BREVO_API_KEY</code> in <code>.env</code> to also send emails.</div>
  <?php endif; ?>

  <div class="rm-kpi-row">
    <div class="rm-kpi">
      <div class="rm-kpi-ic"><i class="ri-user-unfollow-line"></i></div>
      <div>
        <div class="rm-kpi-val"><?= number_format(count($students)) ?></div>
        <div class="rm-kpi-lbl">Students with Dues</div>
      </div>
    </div>
    <div class="rm-kpi k-due">
      <div class="rm-kpi-ic"><i class="ri-money-dollar-circle-line"></i></div>
      <div>
        <div class="rm-kpi-val">$<?= number_format($totalDue, 2) ?></div>
        <div class="rm-kpi-lbl">Total Outstanding</div>
      </div>
    </div>
    <div class="rm-kpi k-inv">
      <div class="rm-kpi-ic"><i class="ri-file-text-line"></i></div>
      <div>
        <div class="rm-kpi-val"><?= number_format((int)array_sum(array_column($students, 'invoices'))) ?></div>
        <div class="rm-kpi-lbl">Unpaid Invoices</div>
      </div>
    </div>
  </div>

  <div class="rm-card">
    <?php if (empty($students)): ?>
      <div class="rm-empty"><i class="ri-checkbox-circle-fill"></i><p>No outstanding balances. Everyone has paid! 🎉</p></div>
    <?php else: ?>
      <!-- Desktop Table View -->
      <div class="rm-scroll">
        <table class="rm-tbl">
          <thead>
            <tr>
              <th>Student</th>
              <th>Parent Email</th>
              <th>Invoices</th>
              <th style="text-align:right;">Outstanding</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $s): ?>
            <tr>
              <td style="font-weight:800;color:var(--rm-text);"><?= esc($s['student_name'] ?? '—') ?></td>
              <td style="color:var(--rm-text-sec);"><?= esc($s['parent_email'] ?? '—') ?></td>
              <td><span class="rm-inv-pill"><?= (int)$s['invoices'] ?> invoice<?= (int)$s['invoices'] !== 1 ? 's' : '' ?></span></td>
              <td style="font-weight:900;color:#dc2626;text-align:right;">$<?= number_format($s['due'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards View -->
      <div class="rm-mobile-cards">
        <?php foreach ($students as $s): ?>
          <div class="rm-m-card">
            <div class="rm-m-card-hd">
              <div class="rm-m-student"><?= esc($s['student_name'] ?? '—') ?></div>
              <span class="rm-inv-pill"><?= (int)$s['invoices'] ?> invoice<?= (int)$s['invoices'] !== 1 ? 's' : '' ?></span>
            </div>
            <?php if (!empty($s['parent_email'])): ?>
              <div class="rm-m-email"><i class="ri-user-shared-line"></i> Parent: <?= esc($s['parent_email']) ?></div>
            <?php endif; ?>
            <div class="rm-m-ft">
              <div style="font-size:14px;color:var(--rm-text-sec);">Outstanding Balance</div>
              <div style="font-size:18px;font-weight:900;color:#dc2626;">$<?= number_format($s['due'], 2) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
