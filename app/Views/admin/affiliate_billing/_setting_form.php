<!-- Reusable billing settings form partial (included in new + edit modals) -->
<?php // V5.7.000 — one scope id per rendered form: the settings page renders one
      // modal per affiliate, so ids and the JS below must not collide.
      $fid = 'bf-' . ($cfg['affiliate_id'] ?? 'new'); ?>
<?php
  // V6.0.001 — computed ONCE at the top: the Per Student preview sits above the
  // revenue field, so defining these alongside that field left $semLabel and
  // $bdPS undefined when the page rendered.
      // V6.0.000 — Per Student and Percentage of Revenue bill over the SEMESTER,
      // so every figure here comes from it: students, gross billed revenue and
      // the month count. Contract dates play no part for these two types.
      $calc = new \App\Services\AffiliateBillingCalculator();
      $bdPS = $calc->semesterBreakdown([
          'affiliate_id'     => $cfg['affiliate_id'] ?? 0,
          'billing_type'     => 'per_student',
          'rate_per_student' => $cfg['rate_per_student'] ?? 0,
      ]);
      $bd = $calc->semesterBreakdown([
          'affiliate_id'  => $cfg['affiliate_id'] ?? 0,
          'billing_type'  => 'percent_revenue',
          'percent_rate'  => $cfg['percent_rate'] ?? 0,
      ]);
      $rosterTotal = (int) (db_connect()->query(
          "SELECT COUNT(*) n FROM nato_students WHERE tenant_id = ? AND archived_at IS NULL",
          [$cfg['affiliate_id'] ?? 0])->getRow()->n ?? 0);
      $rosterActive = (int) (db_connect()->query(
          "SELECT COUNT(*) n FROM nato_students WHERE tenant_id = ? AND archived_at IS NULL AND status='active'",
          [$cfg['affiliate_id'] ?? 0])->getRow()->n ?? 0);
      $sem      = $bd['semester'] ?? null;
      $semLabel = $sem
          ? esc($sem['name']) . ' · ' . date('M j, Y', strtotime($sem['start_date']))
              . ' – ' . date('M j, Y', strtotime($sem['end_date']))
          : 'No active semester';
?>
<div class="bill-form" id="<?= $fid ?>">
<div class="ds-grid ds-grid-2">
  <div class="ds-field">
    <label class="ds-label">Billing Type</label>
    <select name="billing_type" class="ds-input" id="bt-<?= $cfg['affiliate_id'] ?? 'new' ?>">
      <option value="per_student" <?= ($cfg['billing_type']==='per_student') ? 'selected' : '' ?>>Per Student</option>
      <option value="fixed"       <?= ($cfg['billing_type']==='fixed') ? 'selected' : '' ?>>Fixed Amount</option>
      <option value="percent_revenue" <?= ($cfg['billing_type']==='percent_revenue') ? 'selected' : '' ?>>Percentage of Revenue</option>
      <option value="custom"      <?= ($cfg['billing_type']==='custom') ? 'selected' : '' ?>>Custom (manual invoices only)</option>
    </select>
  </div>
  <div class="ds-field">
    <label class="ds-label">Billing Cycle</label>
    <select name="billing_cycle" class="ds-input">
      <option value="monthly"   <?= ($cfg['billing_cycle']==='monthly') ? 'selected' : '' ?>>Monthly</option>
      <option value="quarterly" <?= ($cfg['billing_cycle']==='quarterly') ? 'selected' : '' ?>>Quarterly</option>
    </select>
  </div>
</div>
<div class="ds-grid ds-grid-2">
  <div class="ds-field" data-bf="rate">
    <label class="ds-label">Rate per Student ($)</label>
    <input type="number" name="rate_per_student" class="ds-input" step="0.01" min="0"
           value="<?= number_format((float)$cfg['rate_per_student'], 2, '.', '') ?>">
    <p class="ds-help">Billed per <strong>active semester student</strong> — those enrolled in the billing semester, which may be fewer than the roster.</p>
  </div>
  <div class="ds-field" data-bf="fixed">
    <label class="ds-label">Fixed / Custom Amount ($)</label>
    <input type="number" name="fixed_amount" class="ds-input" step="0.01" min="0"
           value="<?= number_format((float)$cfg['fixed_amount'], 2, '.', '') ?>">
    <p class="ds-help">Used when billing type is Fixed or Custom.</p>
  </div>
</div>

<?php // V6.0.000 — Per Student preview, straight from the semester. ?>
<div data-bf="rate" style="background:var(--abs-card-2,#f8fafc);border:1px solid var(--abs-border,#dfe2e7);
     border-radius:12px;padding:12px 14px;margin-bottom:14px;font-size:14.5px;">
  <div style="display:flex;justify-content:space-between;gap:10px;padding:3px 0;">
    <span>Current semester</span><strong><?= $semLabel ?></strong></div>
  <div style="display:flex;justify-content:space-between;gap:10px;padding:3px 0;">
    <span>Students in semester (Enrolled)</span><strong><?= (int) $bdPS['students'] ?></strong></div>
  <div style="display:flex;justify-content:space-between;gap:10px;padding:3px 0;border-top:1px solid var(--abs-border,#dfe2e7);margin-top:4px;padding-top:7px;">
    <span>Monthly invoice</span>
    <strong style="color:var(--abs-accent,#0284c7);">$<?= number_format($bdPS['monthly'], 2) ?></strong></div>
  <div style="display:flex;justify-content:space-between;gap:10px;padding:3px 0;">
    <span>Semester total (× <?= (int) $bdPS['months'] ?> months)</span>
    <strong>$<?= number_format($bdPS['semester_total'], 2) ?></strong></div>
</div>

<?php // V5.6.000 — Fixed mode + Percentage-of-Revenue inputs + contract window. ?>
<div class="ds-grid ds-grid-2">
  <div class="ds-field" data-bf="fixedmode">
    <label class="ds-label">Fixed Amount Mode</label>
    <select name="fixed_mode" class="ds-input">
      <option value="split"    <?= (($cfg['fixed_mode'] ?? 'split')==='split') ? 'selected' : '' ?>>Split across contract months</option>
      <option value="one_time" <?= (($cfg['fixed_mode'] ?? '')==='one_time') ? 'selected' : '' ?>>One-time (first month only)</option>
    </select>
    <p class="ds-help">Split divides the amount over the contract; one-time bills it once.</p>
  </div>
  <div class="ds-field" data-bf="contract">
    <label class="ds-label">Contract Length (months)</label>
    <input type="number" name="contract_months" class="ds-input" min="0" max="120"
           value="<?= (int) ($cfg['contract_months'] ?? 0) ?>">
    <p class="ds-help">Optional — the contract dates below decide this. Leave 0 to derive it from the dates.</p>
  </div>
</div>
<div class="ds-grid ds-grid-2">
  <div class="ds-field" data-bf="revenue">
    <label class="ds-label">Revenue Amount ($)</label>
    <?php
      // V5.8.000 — revenue is computed server-side from the affiliate's generated
      // student invoices (nato_orders). READ-ONLY: there is no input named
      // revenue_amount, so nothing is posted, and saveSetting() ignores the field
      // even if one is forged. This is display only.
      // V6.0.000 — Per Student and Percentage of Revenue bill over the SEMESTER,
      // so every figure here comes from it: students, gross billed revenue and
      // the month count. Contract dates play no part for these two types.
      $calc = new \App\Services\AffiliateBillingCalculator();
      $bdPS = $calc->semesterBreakdown([
          'affiliate_id'     => $cfg['affiliate_id'] ?? 0,
          'billing_type'     => 'per_student',
          'rate_per_student' => $cfg['rate_per_student'] ?? 0,
      ]);
      $bd = $calc->semesterBreakdown([
          'affiliate_id'  => $cfg['affiliate_id'] ?? 0,
          'billing_type'  => 'percent_revenue',
          'percent_rate'  => $cfg['percent_rate'] ?? 0,
      ]);
      $rosterTotal = (int) (db_connect()->query(
          "SELECT COUNT(*) n FROM nato_students WHERE tenant_id = ? AND archived_at IS NULL",
          [$cfg['affiliate_id'] ?? 0])->getRow()->n ?? 0);
      $rosterActive = (int) (db_connect()->query(
          "SELECT COUNT(*) n FROM nato_students WHERE tenant_id = ? AND archived_at IS NULL AND status='active'",
          [$cfg['affiliate_id'] ?? 0])->getRow()->n ?? 0);
      $sem      = $bd['semester'] ?? null;
      $semLabel = $sem
          ? esc($sem['name']) . ' · ' . date('M j, Y', strtotime($sem['start_date']))
              . ' – ' . date('M j, Y', strtotime($sem['end_date']))
          : 'No active semester';
    ?>
    <div class="ds-input" style="background:var(--abs-card-2,#f8fafc);display:flex;align-items:center;
                font-weight:800;cursor:not-allowed;" title="Calculated automatically — not editable">
      $<?= number_format($bd['revenue'], 2) ?>
    </div>
    <p class="ds-help">Total billed to this affiliate's students in <?= $semLabel ?>.</p>
  </div>
  <div class="ds-field" data-bf="percent">
    <label class="ds-label">Percentage (%)</label>
    <input type="number" name="percent_rate" class="ds-input" step="0.001" min="0" max="100"
           value="<?= number_format((float) ($cfg['percent_rate'] ?? 0), 1, '.', '') ?>">
    <p class="ds-help">e.g. 5 = 5% of the revenue above.</p>
  </div>
</div>

<?php // V5.8.000 — what the affiliate will actually be billed, from the figures above. ?>
<div data-bf="revenue" style="background:var(--abs-card-2,#f8fafc);border:1px solid var(--abs-border,#dfe2e7);
     border-radius:12px;padding:12px 14px;margin-bottom:14px;font-size:14.5px;">
  <div style="display:flex;justify-content:space-between;gap:10px;padding:3px 0;">
    <span>Current semester</span><strong><?= $semLabel ?></strong></div>
  <div style="display:flex;justify-content:space-between;gap:10px;padding:3px 0;">
    <span>Total billed (gross revenue)</span><strong>$<?= number_format($bd['revenue'], 2) ?></strong></div>
  <div style="display:flex;justify-content:space-between;gap:10px;padding:3px 0;">
    <span>Percentage</span><strong><?= rtrim(rtrim(number_format($bd['percent'], 3), '0'), '.') ?>%</strong></div>
  <div style="display:flex;justify-content:space-between;gap:10px;padding:3px 0;border-top:1px solid var(--abs-border,#dfe2e7);margin-top:4px;padding-top:7px;">
    <span>Semester / contract total</span><strong>$<?= number_format($bd['semester_total'], 2) ?></strong></div>
  <div style="display:flex;justify-content:space-between;gap:10px;padding:3px 0;">
    <span>Monthly invoice (÷ <?= (int) $bd['months'] ?> semester months)</span>
    <strong style="color:var(--abs-accent,#0284c7);">$<?= number_format($bd['monthly'], 2) ?></strong></div>
  <p class="ds-help" style="margin:6px 0 0;">From the semester — recalculated whenever an invoice is generated.</p>
</div>
<div class="ds-grid ds-grid-2">
  <div class="ds-field" data-bf="contract">
    <label class="ds-label">Contract Start</label>
    <input type="date" name="contract_start" class="ds-input"
           value="<?= esc($cfg['contract_start'] ?? '') ?>">
    <p class="ds-help">Invoices are only generated inside the contract window.</p>
  </div>
  <div class="ds-field" data-bf="contract">
    <label class="ds-label">Contract End</label>
    <input type="date" name="contract_end" class="ds-input"
           value="<?= esc($cfg['contract_end'] ?? '') ?>">
    <p class="ds-help">Leave blank to use the contract length only.</p>
  </div>
</div>
<div class="ds-grid ds-grid-2">
  <div class="ds-field">
    <label class="ds-label">Due Day of Next Month</label>
    <input type="number" name="due_day" class="ds-input" min="1" max="28"
           value="<?= (int)($cfg['due_day'] ?? 15) ?>">
    <p class="ds-help">e.g. 15 = 15th of next month</p>
  </div>
  <div class="ds-field">
    <label class="ds-label">Status</label>
    <select name="is_active" class="ds-input">
      <option value="1" <?= ($cfg['is_active']) ? 'selected' : '' ?>>Active</option>
      <option value="0" <?= (!$cfg['is_active']) ? 'selected' : '' ?>>Inactive</option>
    </select>
  </div>
</div>
<div class="ds-grid ds-grid-2" data-bf="auto">
  <div class="ds-field">
    <label class="ds-label">Auto Generate Invoices</label>
    <select name="auto_generate" class="ds-input">
      <option value="1" <?= ((int) ($cfg['auto_generate'] ?? 1) === 1) ? 'selected' : '' ?>>Yes — generate automatically</option>
      <option value="0" <?= ((int) ($cfg['auto_generate'] ?? 1) === 0) ? 'selected' : '' ?>>No — invoice manually only</option>
    </select>
    <p class="ds-help">When No, the recurring generator skips this affiliate entirely.</p>
  </div>
  <div class="ds-field"></div>
</div>

<div class="ds-field">
  <label class="ds-label">Notes</label>
  <textarea name="notes" class="ds-input" rows="2"><?= esc($cfg['notes'] ?? '') ?></textarea>
</div>
</div><!-- /.bill-form -->

<script>
// V5.7.000 — show only the fields that apply to the chosen billing type.
// Hiding never clears a value, so an unrelated saved figure survives a save
// (the server also ignores fields that do not apply to the selected type).
(function () {
  // V5.9.004 — scope from the SELECT outward, never by a global id lookup.
  // document.getElementById() returns the FIRST match, so when two modals shared
  // an id every affiliate after the first drove the first affiliate's form.
  // Anchoring on this script's own preceding .bill-form, then walking to its
  // <form>, keeps each modal independent even if an id were ever duplicated again.
  var forms = document.querySelectorAll('#<?= $fid ?>');
  var root  = forms.length ? forms[forms.length - 1] : null;   // the one just rendered
  if (!root) return;
  var sel = root.querySelector('select[name="billing_type"]');
  if (!sel) return;
  // Confine every later query to this form, so sibling modals are untouchable.
  var scope = sel.closest('form') || root;

  var SHOW = {
    per_student:     ['rate', 'auto'],              // semester defines the period
    percent_revenue: ['revenue', 'percent', 'auto'], // semester defines the period
    fixed:           ['fixed', 'fixedmode', 'contract', 'auto'],
    custom:          ['fixed']            // existing manual workflow only
  };

  function sync() {
    var keep = SHOW[sel.value] || [];
    scope.querySelectorAll('[data-bf]').forEach(function (el) {
      el.style.display = keep.indexOf(el.getAttribute('data-bf')) === -1 ? 'none' : '';
    });
  }
  sel.addEventListener('change', sync);
  sync();
})();
</script>
