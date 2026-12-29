<?php
/**
 * Productivity Toolbar — E013.1 §7.
 *
 * Reusable across any list screen (students, teachers, products, events). The
 * host view sets these before including it; every one is optional except
 * $ptEntity and $ptOperations:
 *
 *   $ptEntity      string  'student' | 'teacher' | 'product' | 'event'
 *   $ptOperations  array   from BulkOperationService::availableForEntity() —
 *                          already filtered by role AND feature flag, so this
 *                          component never offers an action run() would refuse.
 *   $ptArchived    bool    true when the host list is showing archived records
 *   $ptExportUrl   ?string POST target for Export Selected (null hides it)
 *   $ptImportUrl   ?string Import Wizard URL (null hides it)
 *   $ptBaseUrl     ?string list URL for Refresh / archived toggle
 *
 * E013.4 additions (both optional — omit and the controls simply don't render):
 *   $ptViewModule  ?string SavedViewService module key → shows the Saved Views bar
 *   $ptViews       array   SavedViewService::forModule() rows
 *   $ptFilters     array   the module's CURRENT filters, so "Save view" can store them
 *   $ptBatchScopes array   BatchCommunicationService::availableScopes() → Message action
 *   $ptBulkReports bool    true on the Student List when Report Cards may be
 *                          generated (BulkReportService::can('report_cards'))
 *
 * Markup only — all behaviour lives in assets/js/bulk-ops.js, and all colour
 * comes from design-system tokens.
 */
$ptEntity     = $ptEntity     ?? 'student';
$ptOperations = $ptOperations ?? [];
$ptArchived   = $ptArchived   ?? false;
$ptExportUrl  = $ptExportUrl  ?? null;
$ptImportUrl  = $ptImportUrl  ?? null;
$ptBaseUrl    = $ptBaseUrl    ?? base_url('admin/' . $ptEntity . 's');
$ptViewModule = $ptViewModule ?? null;
$ptViews      = $ptViews      ?? [];
$ptFilters    = $ptFilters    ?? [];
$ptBatchScopes= $ptBatchScopes?? [];
$ptBulkReports= $ptBulkReports?? false;
$ptScheduledOps = $ptScheduledOps ?? false;

/**
 * Operations the generic menu must NOT offer, because this toolbar cannot supply
 * what they need — better to omit them than render an item that always errors:
 *   student_update    — surfaced explicitly below as Activate / Deactivate.
 *   teacher_update /
 *   parent_update     — same shape; the entity's own list offers status actions.
 *   attendance_update — needs a class + date, which only the attendance screen has.
 */
$ptSkip = ['student_update', 'teacher_update', 'parent_update', 'attendance_update'];

// Operations that need extra input before they can run. The keys map to the
// params BulkOperationService::run() expects — no new business rules here.
$ptForms = [
    'notify'             => [['title', 'text', 'Title', true], ['body', 'textarea', 'Message', true]],
    'goal_assign'        => [['title', 'text', 'Goal title', true], ['description', 'textarea', 'Description', false], ['target_date', 'date', 'Target date', false]],
    'achievement_assign' => [['title', 'text', 'Achievement title', true], ['description', 'textarea', 'Description', false], ['awarded_date', 'date', 'Awarded date', false]],
    'product_assign'     => [['product_id', 'select-product', 'Product', true], ['quantity', 'number', 'Quantity', false], ['expected_return_date', 'date', 'Expected return (rentals)', false]],
    'event_assign'       => [['event_id', 'select-event', 'Event', true]],
    'archive'            => [['reason', 'text', 'Reason (optional)', false]],
    'restore'            => [['reason', 'text', 'Reason (optional)', false]],
];

// Plain-English consequence shown in the confirmation modal (§3).
$ptImpact = [
    'archive'            => 'Hidden from lists and search. Nothing is deleted — you can restore them at any time.',
    'restore'            => 'Returned to the normal lists and search, with their previous status.',
    'notify'             => 'Sends an in-app notification to each selected student.',
    'payment_reminder'   => 'Notifies (and emails the parent of) each selected student who has an outstanding balance. Students with nothing due are skipped.',
    'product_assign'     => 'Issues the product to each student. Purchases raise an invoice; rentals book a deposit and return date.',
    'event_assign'       => 'Adds each student as a confirmed performer and notifies them. Already-assigned students are skipped.',
    'goal_assign'        => 'Adds the goal to each student\'s record.',
    'achievement_assign' => 'Awards the achievement to each student\'s record.',
    'student_update'     => 'Changes the status of each selected student.',
];
?>
<?php // E013.4 §1 — Saved Views. Self-contained partial: it renders nothing
      // unless $ptViewModule is set, and brings its own CSS/JS. ?>
<?= $this->include('partials/saved_views') ?>

<div class="pt-bar"
     data-pt-entity="<?= esc($ptEntity) ?>"
     data-pt-run="<?= esc(base_url('admin/bulk/run')) ?>"
     data-pt-export="<?= esc($ptExportUrl ?? '') ?>"
     <?php // Pickers reuse the calendar's existing tenant-scoped endpoints. ?>
     data-pt-products="<?= esc(base_url('admin/calendar/tenant-products')) ?>"
     data-pt-events="<?= esc(base_url('admin/calendar/tenant-events')) ?>"
     <?php // E013.4 §2 — Batch Communication endpoints (empty ⇒ action hidden). ?>
     data-pt-batch-send="<?= $ptBatchScopes ? esc(base_url('admin/batch-comm/send')) : '' ?>"
     data-pt-batch-preview="<?= $ptBatchScopes ? esc(base_url('admin/batch-comm/preview')) : '' ?>"
     <?php // E013.5 §2 — Bulk Reports. Generation is a plain form POST (it streams
           // a file), so the JS only needs the base URL to build that form. ?>
     data-pt-report-base="<?= $ptBulkReports ? esc(base_url('admin/bulk-reports')) : '' ?>"
     data-pt-forms='<?= esc(json_encode($ptForms), 'attr') ?>'
     data-pt-impact='<?= esc(json_encode($ptImpact), 'attr') ?>'>

  <!-- Selection summary — hidden until something is selected -->
  <div class="pt-sel" hidden>
    <span class="pt-sel-count"><strong data-pt-count>0</strong> selected</span>
    <button type="button" class="pt-link" data-pt-select-page>Select page</button>
    <button type="button" class="pt-link" data-pt-select-all>Select all <span data-pt-total></span></button>
    <button type="button" class="pt-link pt-link-muted" data-pt-clear>Clear</button>
  </div>

  <div class="pt-actions">
    <?php if (!empty($ptOperations)): ?>
      <div class="pt-dd">
        <button type="button" class="ds-btn ds-btn-sm pt-dd-btn" data-pt-menu-btn disabled>
          <i class="ri-stack-line"></i> Bulk Actions <i class="ri-arrow-down-s-line"></i>
        </button>
        <div class="pt-dd-menu" data-pt-menu hidden>
          <?php foreach ($ptOperations as $op):
              if (in_array($op['key'], $ptSkip, true)) continue;
              // Archive/Restore are contextual: only offer the one that applies.
              if ($op['key'] === 'archive' && $ptArchived) continue;
              if ($op['key'] === 'restore' && !$ptArchived) continue;
          ?>
            <button type="button" class="pt-dd-item" data-pt-op="<?= esc($op['key']) ?>" data-pt-label="<?= esc($op['label']) ?>">
              <?= esc($op['label']) ?>
            </button>
          <?php endforeach; ?>

          <?php
            // Activate / Deactivate are student_update with a fixed status. Only
            // offer them when the service actually permits that operation.
            $ptCanStatus = $ptEntity === 'student'
                && in_array('student_update', array_column($ptOperations, 'key'), true);
          ?>
          <?php if ($ptCanStatus): ?>
            <div class="pt-dd-sep"></div>
            <button type="button" class="pt-dd-item" data-pt-op="student_update" data-pt-status="active"   data-pt-label="Activate">Activate</button>
            <button type="button" class="pt-dd-item" data-pt-op="student_update" data-pt-status="inactive" data-pt-label="Deactivate">Deactivate</button>
          <?php endif; ?>

          <?php if ($ptBatchScopes && $ptEntity === 'student'): ?>
            <div class="pt-dd-sep"></div>
            <button type="button" class="pt-dd-item" data-pt-batch="selected_students"
                    data-pt-label="Message students">Message selected students</button>
            <button type="button" class="pt-dd-item" data-pt-batch="selected_parents"
                    data-pt-label="Message parents">Message their parents</button>
          <?php elseif ($ptBatchScopes && $ptEntity === 'teacher'): ?>
            <div class="pt-dd-sep"></div>
            <button type="button" class="pt-dd-item" data-pt-batch="selected_teachers"
                    data-pt-label="Message teachers">Message selected teachers</button>
          <?php endif; ?>

          <?php if ($ptExportUrl): ?>
            <div class="pt-dd-sep"></div>
            <button type="button" class="pt-dd-item" data-pt-export-btn>Export Selected (CSV)</button>
          <?php endif; ?>

          <?php if ($ptBulkReports && $ptEntity === 'student'): ?>
            <div class="pt-dd-sep"></div>
            <button type="button" class="pt-dd-item" data-pt-report="report_cards" data-pt-format="pdf"
                    data-pt-label="Generate Report Cards">Generate Report Cards (PDF)</button>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <a href="<?= esc($ptBaseUrl . (str_contains($ptBaseUrl, '?') ? '&' : '?') . 'status=' . ($ptArchived ? 'active' : 'archived')) ?>"
       class="ds-btn ds-btn-ghost ds-btn-sm">
      <i class="<?= $ptArchived ? 'ri-arrow-go-back-line' : 'ri-inbox-archive-line' ?>"></i>
      <?= $ptArchived ? 'Back to active' : 'View archived' ?>
    </a>

    <a href="<?= esc(base_url('admin/bulk/history')) ?>" class="ds-btn ds-btn-ghost ds-btn-sm" title="Bulk operations history">
      <i class="ri-history-line"></i><span class="pt-hide-sm"> History</span>
    </a>

    <?php if ($ptImportUrl): ?>
      <a href="<?= esc($ptImportUrl) ?>" class="ds-btn ds-btn-ghost ds-btn-sm"><i class="ri-upload-2-line"></i><span class="pt-hide-sm"> Import</span></a>
    <?php endif; ?>

    <?php // E013.5 §3 — the Teacher List's automated digest (Teacher Weekly
          // Summary) lives in Scheduled Operations; link there rather than
          // reimplement a per-teacher trigger this list would have to own. ?>
    <?php if ($ptEntity === 'teacher' && $ptScheduledOps): ?>
      <a href="<?= esc(base_url('admin/scheduled-ops')) ?>" class="ds-btn ds-btn-ghost ds-btn-sm" title="Manage the Teacher Weekly Summary schedule">
        <i class="ri-time-line"></i><span class="pt-hide-sm"> Scheduled Ops</span>
      </a>
    <?php endif; ?>

    <button type="button" class="ds-btn ds-btn-ghost ds-btn-sm" data-pt-refresh title="Refresh">
      <i class="ri-refresh-line"></i>
    </button>
  </div>
</div>
