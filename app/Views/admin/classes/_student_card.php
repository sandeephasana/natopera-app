<?php
/**
 * Mobile student card (V1.2.006).
 *
 * Rendered server-side for the initial list AND returned by the enrolment
 * endpoint to refresh a single card after enrolling — defined once so the two
 * paths cannot drift.
 *
 * Expects: $s (a row from ClassManageModel::rosterForClass), $cid (class id).
 */
$pct      = $s['att_pct'];
$pctColor = $pct === null ? '#000' : ($pct >= 75 ? '#059669' : ($pct >= 50 ? '#d97706' : '#ef4444'));
$enrolled = ! empty($s['is_enrolled']);
// Reused by the enrolment screen (V1.3.004), which needs a selection checkbox
// and has no remindOne() handler on the page. Defaults keep the class hub's
// existing behaviour unchanged.
$selectable     = $selectable     ?? false;
$showRemind     = $showRemind     ?? true;
$showPendingFee = $showPendingFee ?? true;
// V5.5.003 — class hub only: per-student discount button (needs $s['discount']
// and $s['enrollment_id']). Off by default so the enrolment screen is unchanged.
$showDiscount   = ($showDiscount ?? false) && ! empty($s['enrollment_id']);
$discountPct    = (float) ($s['discount'] ?? 0);
$discountType   = \App\Libraries\EnrollmentDiscount::type($s['discount_type'] ?? null);   // V5.6.000: % or $
$discountLabel  = \App\Libraries\EnrollmentDiscount::label($discountPct, $discountType);   // "20%" / "$500"
$avatar   = $s['avatar'] ?? '';
$status   = $enrolled ? ($s['enrollment_status'] ?: 'active') : ($s['student_status'] ?: 'active');
?>
<article class="stucard" data-sid="<?= (int) $s['student_id'] ?>"
         data-enrolled="<?= $enrolled ? '1' : '0' ?>"
         data-due="<?= (float) ($s['fee_due'] ?? 0) > 0 ? '1' : '0' ?>"
         data-status="<?= esc($status, 'attr') ?>"
         data-name="<?= esc(mb_strtolower($s['student_name'] . ' ' . ($s['uid'] ?? '')), 'attr') ?>">

  <div class="stucard-top">
    <?php if ($selectable && ! $enrolled): ?>
      <label class="stucard-pick">
        <input type="checkbox" class="stu-cb stu-check" value="<?= (int) $s['student_id'] ?>"
               onclick="refreshSel()"
               aria-label="Select <?= esc($s['student_name'], 'attr') ?>">
      </label>
    <?php endif; ?>
    <div class="stucard-av">
      <?php if ($avatar && file_exists(FCPATH . $avatar)): ?>
        <img src="<?= base_url($avatar) ?>" alt="" width="44" height="44">
      <?php else: ?>
        <?= esc(strtoupper(mb_substr($s['student_name'], 0, 1))) ?>
      <?php endif; ?>
    </div>

    <div class="stucard-id">
      <div class="stucard-name">
        <?= esc($s['student_name']) ?>
        <span class="ds-badge-<?= esc($status, 'attr') ?>"><?= esc(ucfirst($status)) ?></span>
      </div>
      <div class="stucard-meta">
        <span class="stucard-uid"><?= esc($s['uid'] ?: ($s['student_login_id'] ?? '')) ?></span>
        <?php $cMeta = student_meta($s['dob'] ?? null, $s['grade_level'] ?? null); ?>
        <?php if ($cMeta !== ''): ?><span><?= esc($cMeta) ?></span><?php endif; ?>
        <?php if (! empty($s['parent_name'])): ?>
          <span class="stucard-parent">
            <i class="ri-parent-line"></i><span><?= esc($s['parent_name']) ?></span>
          </span>
        <?php endif; ?>
      </div>
      <?php /* V4.3.001 — existing commitments as compact chips (day · time ·
               studio · term), full class name on hover. Supplied pre-batched by
               the caller; only rendered when provided, so the class hub is
               unaffected. */ ?>
      <?php if (!empty($s['other_classes'])): ?>
      <div class="stucard-oc">
        <?php foreach (array_slice($s['other_classes'], 0, 3) as $c): ?>
<span class="stucard-oc-c" title="<?= esc($c['class_name'] ?? '', 'attr') ?>"><i class="ri-time-line"></i><?= esc($c['short_label'] ?? ($c['class_name'] ?? 'Class')) ?></span>
        <?php endforeach; ?>
        <?php if (count($s['other_classes']) > 3): ?><span class="stucard-oc-c" style="background:#f0f1f3;color:#6b7280;">+<?= count($s['other_classes']) - 3 ?> more</span><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="stucard-stats">
    <div class="stucard-stat">
      <span class="stucard-stat-l">Attendance</span>
      <?php if ($pct === null): ?>
        <span class="stucard-stat-v stucard-muted">No data</span>
      <?php else: ?>
        <span class="stucard-stat-v" style="color:<?= $pctColor ?>"><?= (int) $pct ?>%</span>
        <span class="stucard-bar"><span style="width:<?= (int) $pct ?>%;background:<?= $pctColor ?>"></span></span>
      <?php endif; ?>
    </div>

    <?php if ($showPendingFee): ?>
    <div class="stucard-stat">
      <span class="stucard-stat-l">Due</span>
      <?php if ((float) $s['fee_due'] > 0): ?>
        <span class="stucard-stat-v stucard-due">$<?= number_format((float) $s['fee_due'], 2) ?></span>
      <?php elseif (!empty($s['billing_pending'])): ?>
        <span class="stucard-stat-v stucard-muted">Billing Pending</span>
      <?php else: ?>
        <span class="stucard-stat-v stucard-paid">Paid</span>
      <?php endif; ?>
      <?php if ($showDiscount && $discountPct > 0): ?>
        <span class="stucard-disc-note"><?= esc($discountLabel) ?> discount</span>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="stucard-stat">
      <span class="stucard-stat-l">School Resources</span>
      <span class="stucard-stat-v"><?= (int) $s['product_count'] ?></span>
    </div>
  </div>

  <div class="stucard-act">
    <a class="stucard-view" href="<?= base_url('admin/students/view/' . (int) $s['student_id']) ?>">
      <i class="ri-eye-line"></i> View
    </a>

    <?php if ($enrolled): ?>
      <?php
      // Payment reminders are only offered for enrolled students: the fee is
      // raised against the enrolment, so there is nothing to chase otherwise.
      // remindOne() is the same handler the desktop row action uses.
      ?>
      <?php if ($showRemind): ?>
        <button type="button" class="stucard-remind" title="Send payment reminder"
                aria-label="Send payment reminder"
                onclick="remindOne(<?= (int) $s['student_id'] ?>)">
          <i class="ri-mail-send-line"></i>
        </button>
      <?php endif; ?>
      <?php if ($showDiscount): ?>
        <button type="button" class="stucard-disc<?= $discountPct > 0 ? ' has-disc' : '' ?>"
                title="Set a discount on this student's class fee"
                onclick="openDiscount(<?= (int) $s['enrollment_id'] ?>, <?= esc(json_encode($s['student_name']), 'attr') ?>, <?= esc(json_encode($discountPct), 'attr') ?>, <?= esc(json_encode($discountType), 'attr') ?>)">
          <i class="<?= $discountType === 'amount' ? 'ri-money-dollar-circle-line' : 'ri-percent-line' ?>"></i> <?= $discountPct > 0 ? esc($discountLabel) . ' off' : 'Add discount' ?>
        </button>
      <?php else: ?>
      <button type="button" class="stucard-enrolled" disabled aria-disabled="true">
        <i class="ri-check-line"></i> Enrolled
      </button>
      <?php endif; ?>
    <?php else: ?>
      <button type="button" class="stucard-enroll"
              data-enroll="<?= (int) $s['student_id'] ?>"
              data-student-name="<?= esc($s['student_name'], 'attr') ?>">
        <i class="ri-add-line"></i> Enroll
      </button>
    <?php endif; ?>
  </div>
</article>
