<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
.rv{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.rv-top{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:18px;flex-wrap:wrap;}
.rv-ref{font-family:ui-monospace,monospace;font-size:14px;font-weight:700;color:#0369a1;}
.rv-title{font-size:24px;font-weight:900;color:#111111;margin-top:2px;}
.rv-sub{font-size:14.5px;color:#000;margin-top:3px;}
.grid{display:grid;grid-template-columns:2fr 1fr;gap:16px;align-items:start;}
@media(max-width:1050px){.grid{grid-template-columns:1fr;}}
.card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 2px 10px rgba(17, 24, 39,.05);margin-bottom:16px;overflow:hidden;}
.card-hd{padding:13px 18px;border-bottom:1px solid #e5e7eb;font-size:14.5px;font-weight:800;color:#111111;display:flex;align-items:center;gap:8px;}
.card-bd{padding:18px;}
dl{display:grid;grid-template-columns:max-content 1fr;gap:9px 20px;margin:0;font-size:15px;}
dt{font-weight:700;color:#000;}
dd{margin:0;color:#374151;word-break:break-word;}
.b{display:inline-block;border-radius:7px;padding:2px 9px;font-size:12.5px;font-weight:800;}
.b-pending{background:#fef3c7;color:#92400e;} .b-email_pending{background:#e0f2fe;color:#075985;}
.b-approved{background:#d1fae5;color:#065f46;} .b-rejected{background:#fee2e2;color:#b91c1c;}
.b-cancelled,.b-draft{background:#f3f4f6;color:#000;} .b-provisioned{background:#e0f2fe;color:#0369a1;}
.mono{font-family:ui-monospace,monospace;font-size:13.5px;color:#475569;}
.warn{border:1px solid #fde68a;background:#fffbeb;border-radius:11px;padding:12px 14px;margin-bottom:11px;}
.warn-t{font-size:14px;font-weight:800;color:#92400e;margin-bottom:7px;display:flex;align-items:center;gap:6px;}
.warn-i{font-size:14px;color:#78350f;padding:5px 0;border-top:1px dashed #fde68a;}
.warn-i:first-of-type{border-top:none;}
.tl{position:relative;padding-left:22px;}
.tl:before{content:'';position:absolute;left:6px;top:4px;bottom:4px;width:2px;background:#e5e7eb;}
.tl-i{position:relative;padding:0 0 15px 4px;}
.tl-d{position:absolute;left:-20px;top:3px;width:12px;height:12px;border-radius:50%;background:#fff;border:2px solid #38bdf8;}
.tl-i.security .tl-d{border-color:#94a3b8;} .tl-i.note .tl-d{border-color:#0284c7;}
.tl-i.approved .tl-d{border-color:#059669;} .tl-i.rejected .tl-d{border-color:#ef4444;}
.tl-l{font-size:14.5px;font-weight:700;color:#111111;}
.tl-x{font-size:13.5px;color:#000;margin-top:2px;line-height:1.5;}
.tl-t{font-size:12.5px;color:#94a3b8;margin-top:2px;}
.nt{border:1px solid #e5e7eb;border-radius:10px;padding:10px 13px;margin-bottom:9px;background:#f9fafb;}
.nt-h{font-size:13px;font-weight:800;color:#000;margin-bottom:4px;}
.nt-b{font-size:14.5px;color:#374151;line-height:1.55;white-space:pre-wrap;}
textarea,select,input[type=text]{width:100%;padding:10px 12px;border:1px solid #d9dde3;border-radius:10px;font-family:inherit;font-size:15px;color:#111111;}
textarea:focus,input:focus,select:focus{outline:none;border-color:#38bdf8;}
.btn{padding:10px 16px;border:none;border-radius:10px;font-family:inherit;font-size:15px;font-weight:800;cursor:pointer;color:#fff;
  background:var(--accent-grad);display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.btn-g{background:#fff;color:#000;border:1px solid #d9dde3;}
.btn-ok{background:linear-gradient(135deg,#059669,#10b981);}
.btn-no{background:#ef4444;}
.btn-w{width:100%;justify-content:center;margin-bottom:9px;}
.alert{padding:11px 15px;border-radius:10px;font-size:14.5px;font-weight:700;margin-bottom:15px;}
.a-ok{background:#d1fae5;color:#065f46;} .a-no{background:#fee2e2;color:#b91c1c;}
.note-blue{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;border-radius:10px;padding:10px 13px;font-size:13.5px;font-weight:600;margin-bottom:13px;line-height:1.5;}
</style>

<div class="rv">
  <div class="rv-top">
    <div>
      <div class="rv-ref"><?= esc($r['reference_code']) ?></div>
      <div class="rv-title"><?= esc($r['school_name']) ?></div>
      <div class="rv-sub">
        <span class="b b-<?= esc($r['status']) ?>"><?= esc($statuses[$r['status']] ?? $r['status']) ?></span>
        <?php if (!empty($r['deleted_at'])): ?><span class="b b-cancelled">Archived</span><?php endif; ?>
        &nbsp;Submitted <?= !empty($r['created_at']) ? esc(date('M j, Y \a\t g:ia', strtotime($r['created_at']))) : '—' ?>
      </div>
    </div>
    <a data-back class="btn btn-g" href="<?= base_url('admin/school-registrations') ?>"><i class="ri-arrow-left-line"></i> Back to list</a>
  </div>

  <?php if (session()->getFlashdata('success')): ?><div class="alert a-ok"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?><div class="alert a-no"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

  <div class="grid">
    <!-- ── Left column ── -->
    <div>
      <div class="card">
        <div class="card-hd"><i class="ri-government-line"></i> School Information</div>
        <div class="card-bd">
          <dl>
            <dt>School Name</dt><dd><?= esc($r['school_name']) ?></dd>
            <dt>School Type</dt><dd><?= esc($notes['school_type'] ?? '—') ?></dd>
            <dt>Website</dt>
            <dd><?php if (!empty($r['website'])): ?>
              <a href="<?= esc($r['website']) ?>" target="_blank" rel="noopener noreferrer"><?= esc($r['website']) ?></a>
            <?php else: ?>—<?php endif; ?></dd>
            <dt>Email</dt><dd><?= esc($r['email']) ?></dd>
            <dt>Phone</dt><dd><?= esc($r['phone'] ?: '—') ?></dd>
          </dl>
        </div>
      </div>

      <div class="card">
        <div class="card-hd"><i class="ri-user-3-line"></i> Primary Contact &amp; Address</div>
        <div class="card-bd">
          <dl>
            <dt>Contact</dt><dd><?= esc(trim(($r['admin_first_name'] ?? '') . ' ' . ($r['admin_last_name'] ?? ''))) ?: '—' ?></dd>
            <dt>Contact Email</dt><dd><?= esc($r['admin_email']) ?></dd>
            <dt>Address</dt><dd><?= esc($r['address'] ?: '—') ?></dd>
            <dt>City / State</dt><dd><?= esc(trim(($r['city'] ?? '') . ' ' . ($r['state'] ?? ''))) ?: '—' ?></dd>
            <dt>Zip / Country</dt><dd><?= esc(trim(($r['zipcode'] ?? '') . ' ' . ($r['country'] ?? ''))) ?: '—' ?></dd>
          </dl>
        </div>
      </div>

      <div class="card">
        <div class="card-hd"><i class="ri-fingerprint-line"></i> Registration Metadata</div>
        <div class="card-bd">
          <dl>
            <dt>IP Address</dt><dd class="mono"><?= esc($r['ip_address'] ?: '—') ?></dd>
            <dt>User Agent</dt><dd class="mono"><?= esc($r['user_agent'] ?: '—') ?></dd>
            <dt>Registration Time</dt><dd><?= !empty($r['created_at']) ? esc(date('M j, Y \a\t g:i:s a', strtotime($r['created_at']))) : '—' ?></dd>
            <dt>CAPTCHA Score</dt><dd><?= $r['captcha_score'] !== null ? esc($r['captcha_score']) : '—' ?></dd>
            <dt>Email Verified</dt>
            <dd><?php if (!empty($r['email_verified_at'])): ?>
                <span class="b b-approved">Verified</span> <?= esc(date('M j, Y', strtotime($r['email_verified_at']))) ?>
              <?php else: ?><span class="b b-pending">Not verified</span><?php endif; ?></dd>
            <dt>Terms Accepted</dt><dd><?= !empty($notes['terms_accepted']) ? 'Yes' : 'No' ?></dd>
            <dt>Marketing Consent</dt><dd><?= !empty($notes['marketing_consent']) ? 'Yes' : 'No' ?></dd>
          </dl>
        </div>
      </div>

      <?php if (!empty($duplicates)): ?>
      <div class="card">
        <div class="card-hd" style="color:#92400e;"><i class="ri-error-warning-line"></i> Duplicate Warnings</div>
        <div class="card-bd">
          <div class="note-blue">These are warnings only — they do not block approval. Review before deciding.</div>
          <?php foreach ($duplicates as $w): ?>
            <div class="warn">
              <div class="warn-t"><i class="ri-alert-line"></i> <?= esc($w['label']) ?> (<?= count($w['matches']) ?>)</div>
              <?php foreach ($w['matches'] as $m): ?>
                <div class="warn-i">
                  <?php if (isset($m['reference_code'])): ?>
                    <a href="<?= base_url('admin/school-registrations/view/' . $m['id']) ?>"><?= esc($m['reference_code']) ?></a> —
                    <?= esc($m['school_name']) ?> · <?= esc($m['email'] ?? '') ?>
                    <span class="b b-<?= esc($m['status']) ?>"><?= esc($m['status']) ?></span>
                  <?php else: ?>
                    Tenant #<?= (int) $m['id'] ?> — <?= esc($m['name']) ?> · <?= esc($m['email'] ?? '') ?>
                    <span class="b b-<?= esc($m['status']) ?>"><?= esc($m['status']) ?></span>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-hd"><i class="ri-sticky-note-line"></i> Reviewer Notes <span style="font-weight:600;color:#94a3b8;font-size:13px;">(internal only — never shown to the applicant)</span></div>
        <div class="card-bd">
          <?php if (empty($notes['reviewer_notes'])): ?>
            <p style="font-size:14.5px;color:#94a3b8;margin-bottom:14px;">No notes yet.</p>
          <?php else: foreach (array_reverse($notes['reviewer_notes']) as $n): ?>
            <div class="nt">
              <div class="nt-h"><?= esc($n['by'] ?? 'Reviewer') ?> · <?= esc(date('M j, Y g:ia', strtotime($n['at'] ?? 'now'))) ?></div>
              <div class="nt-b"><?= esc($n['note'] ?? '') ?></div>
            </div>
          <?php endforeach; endif; ?>

          <form method="post" action="<?= base_url('admin/school-registrations/note/' . $r['id']) ?>" style="margin-top:12px;">
            <?= csrf_field() ?>
            <textarea name="note" rows="3" placeholder="e.g. Called applicant, verified website, awaiting documents…"></textarea>
            <button class="btn" type="submit" style="margin-top:9px;"><i class="ri-add-line"></i> Add note</button>
          </form>
        </div>
      </div>
    </div>

    <!-- ── Right column ── -->
    <div>
      <?php if ($r['status'] === 'provisioned' || !empty($r['provisioned_tenant_id'])): ?>
        <div class="card">
          <div class="card-hd" style="color:#065f46;"><i class="ri-building-line"></i> Provisioned</div>
          <div class="card-bd">
            <dl>
              <dt>Tenant</dt>
              <dd><a href="<?= base_url('admin/schools/view/' . (int) $r['provisioned_tenant_id']) ?>">School #<?= (int) $r['provisioned_tenant_id'] ?></a></dd>
              <dt>Provisioned</dt>
              <dd><?= !empty($r['provisioned_at']) ? esc(date('M j, Y g:ia', strtotime($r['provisioned_at']))) : '—' ?></dd>
            </dl>
            <?php if (!empty($invite)): ?>
              <dl style="margin-top:10px;">
                <dt>Activation</dt>
                <dd>
                  <?php if (!empty($invite['used_at'])): ?>
                    <span class="b b-approved">Activated</span>
                    <?= esc(date('M j, Y g:ia', strtotime($invite['used_at']))) ?>
                  <?php elseif (strtotime($invite['expires_at']) < time()): ?>
                    <span class="b b-rejected">Invitation expired</span>
                  <?php else: ?>
                    <span class="b b-pending">Invitation sent</span>
                    expires <?= esc(date('M j, g:ia', strtotime($invite['expires_at']))) ?>
                  <?php endif; ?>
                </dd>
              </dl>
            <?php endif; ?>

            <?php if (empty($invite['used_at'])): ?>
              <div class="note-blue" style="margin-top:12px;">
                <i class="ri-lock-line"></i> The administrator cannot sign in until they activate via their invitation link.
              </div>
              <form method="post" action="<?= base_url('admin/school-registrations/resend-invite/' . $r['id']) ?>"
                    onsubmit="return confirm('Send a new activation invitation? Any existing link will stop working.');">
                <?= csrf_field() ?>
                <button class="btn btn-g btn-w" type="submit"><i class="ri-mail-send-line"></i> Resend invitation</button>
              </form>
            <?php else: ?>
              <div class="note-blue" style="margin-top:12px;margin-bottom:0;">
                <i class="ri-check-line"></i> The administrator has activated their account and can sign in.
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php elseif ($r['status'] === 'approved' && empty($r['deleted_at'])): ?>
        <div class="card" style="border-color:#a7f3d0;">
          <div class="card-hd" style="color:#065f46;"><i class="ri-building-line"></i> Provision School</div>
          <div class="card-bd">
            <?php if ($canProvision): ?>
              <?php if (!empty($provisionWarnings)): ?>
                <div class="warn" style="margin-bottom:12px;">
                  <div class="warn-t"><i class="ri-alert-line"></i> Review before provisioning</div>
                  <?php foreach ($provisionWarnings as $w): ?>
                    <div class="warn-i"><?= esc($w) ?></div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <p style="font-size:14.5px;color:#374151;line-height:1.6;margin-bottom:12px;">
                Creates the school tenant, its administrator account and the configured subscription in a single transaction.
              </p>
              <?php $promoSvc = new \App\Services\SignupPromotionService(); ?>
              <?php if ($promoSvc->isEligibleSubmission($r['created_at'] ?? null)): ?>
                <div style="margin-bottom:12px;padding:10px 12px;border-radius:10px;background:#fefce8;border:1px solid #fde68a;font-size:14px;color:#713f12;line-height:1.5;">
                  <i class="ri-gift-line"></i> <strong>Qualifies for <?= (int) $promoSvc->months() ?> months free.</strong>
                  Submitted before <?= esc($promoSvc->deadlineLabel()) ?>, so the free period starts at provisioning and ends <?= esc(date('M j, Y', strtotime($promoSvc->expiryFrom(date('Y-m-d H:i:s'))))) ?> if provisioned today.
                </div>
              <?php endif; ?>
              <form method="post" action="<?= base_url('admin/school-registrations/provision/' . $r['id']) ?>"
                    onsubmit="return provisionConfirm(this);">
                <?= csrf_field() ?>
                <button class="btn btn-ok btn-w" type="submit" id="provisionBtn">
                  <i class="ri-building-line"></i> Provision School
                </button>
              </form>
              <script>
                function provisionConfirm(form) {
                  if (!confirm('This will create a new School and School Administrator.\n\nThis operation cannot be automatically reversed.\n\nContinue?')) {
                    return false;
                  }
                  // Guard against double-submit (double click / impatient retry).
                  var b = document.getElementById('provisionBtn');
                  b.disabled = true;
                  b.innerHTML = 'Provisioning…';
                  return true;
                }
              </script>
            <?php else: ?>
              <div class="warn">
                <div class="warn-t"><i class="ri-close-circle-line"></i> Cannot provision</div>
                <div class="warn-i"><?= esc($provisionBlocker) ?></div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-hd"><i class="ri-settings-3-line"></i> Review Actions</div>
        <div class="card-bd">
          <div class="note-blue"><i class="ri-information-line"></i> These actions change the request status only. Creating the school is the separate <strong>Provision School</strong> step.</div>

          <?php if (empty($actions)): ?>
            <p style="font-size:14.5px;color:#94a3b8;">No actions available for this request.</p>
          <?php else: ?>

            <?php if (in_array('approve', $actions, true)): ?>
              <form method="post" action="<?= base_url('admin/school-registrations/action/' . $r['id']) ?>"
                    onsubmit="return confirm('Approve this registration? This records the decision only — the school will not be created yet.');">
                <?= csrf_field() ?><input type="hidden" name="action" value="approve">
                <button class="btn btn-ok btn-w" type="submit"><i class="ri-check-line"></i> Approve</button>
              </form>
            <?php endif; ?>

            <?php if (in_array('reject', $actions, true)): ?>
              <form method="post" action="<?= base_url('admin/school-registrations/action/' . $r['id']) ?>"
                    onsubmit="return confirm('Reject this registration?');" style="margin-bottom:9px;">
                <?= csrf_field() ?><input type="hidden" name="action" value="reject">
                <input type="text" name="reason" placeholder="Reason for rejection (required)" required style="margin-bottom:8px;">
                <button class="btn btn-no btn-w" type="submit"><i class="ri-close-line"></i> Reject</button>
              </form>
            <?php endif; ?>

            <?php if (in_array('request_info', $actions, true)): ?>
              <form method="post" action="<?= base_url('admin/school-registrations/action/' . $r['id']) ?>" style="margin-bottom:9px;">
                <?= csrf_field() ?><input type="hidden" name="action" value="request_info">
                <input type="text" name="note" placeholder="What information is needed?" required style="margin-bottom:8px;">
                <button class="btn btn-g btn-w" type="submit"><i class="ri-question-line"></i> Request more information</button>
              </form>
            <?php endif; ?>

            <?php if (in_array('archive', $actions, true)): ?>
              <form method="post" action="<?= base_url('admin/school-registrations/action/' . $r['id']) ?>"
                    onsubmit="return confirm('Archive this request? It will be removed from the active queue but fully retained.');">
                <?= csrf_field() ?><input type="hidden" name="action" value="archive">
                <button class="btn btn-g btn-w" type="submit"><i class="ri-archive-line"></i> Archive</button>
              </form>
            <?php endif; ?>

            <?php if (in_array('reopen', $actions, true)): ?>
              <form method="post" action="<?= base_url('admin/school-registrations/action/' . $r['id']) ?>">
                <?= csrf_field() ?><input type="hidden" name="action" value="reopen">
                <button class="btn btn-g btn-w" type="submit"><i class="ri-refresh-line"></i> Reopen as pending</button>
              </form>
            <?php endif; ?>

          <?php endif; ?>

          <?php if (!empty($r['rejection_reason'])): ?>
            <div class="warn" style="margin-top:12px;">
              <div class="warn-t"><i class="ri-close-circle-line"></i> Rejection reason</div>
              <div class="warn-i"><?= esc($r['rejection_reason']) ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card" id="regEmails">
        <div class="card-hd"><i class="ri-mail-send-line"></i> Emails</div>
        <div class="card-bd">
          <?php if (empty($emails)): ?>
            <p style="font-size:14.5px;color:#94a3b8;">No registration emails recorded yet.</p>
          <?php else: ?>
            <?php $tone = ['sent' => ['#d1fae5', '#065f46', 'Sent'], 'failed' => ['#fee2e2', '#b91c1c', 'Failed'],
                           'skipped' => ['#fef3c7', '#92400e', 'Not sent — email not configured'], 'pending' => ['#dbeafe', '#1e40af', 'Sending…']]; ?>
            <?php foreach ($emails as $e): $t = $tone[$e['status']] ?? ['#f3f4f6', '#374151', ucfirst($e['status'])]; ?>
              <div style="padding:9px 0;border-bottom:1px solid #f1f2f4;font-size:14.5px;">
                <div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start;">
                  <b style="color:#111111;"><?= esc($emailKinds[$e['kind']] ?? $e['kind']) ?></b>
                  <span style="white-space:nowrap;border-radius:999px;padding:2px 8px;font-size:12.5px;font-weight:800;background:<?= $t[0] ?>;color:<?= $t[1] ?>;"><?= esc($t[2]) ?></span>
                </div>
                <div style="color:#5b6172;margin-top:2px;">To <?= esc($e['recipient']) ?> · <?= esc(date('M j, Y g:i a', strtotime($e['sent_at'] ?: ($e['updated_at'] ?: $e['created_at'])))) ?><?= (int) $e['attempts'] > 1 ? ' · ' . (int) $e['attempts'] . ' attempts' : '' ?></div>
                <?php if (in_array($e['status'], ['failed', 'skipped'], true) && $e['kind'] !== 'activation'): ?>
                  <form method="post" action="<?= base_url('admin/school-registrations/email-retry/' . (int) $e['id']) ?>" style="margin:6px 0 0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-w" style="padding:5px 10px;font-size:14px;"><i class="ri-refresh-line"></i> Retry</button>
                  </form>
                <?php elseif (in_array($e['status'], ['failed', 'skipped'], true)): ?>
                  <div style="color:#92400e;margin-top:4px;">Use <b>Resend invite</b> to send a fresh activation link.</div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="card">
        <div class="card-hd"><i class="ri-time-line"></i> Timeline</div>
        <div class="card-bd">
          <?php if (empty($timeline)): ?>
            <p style="font-size:14.5px;color:#94a3b8;">No history yet.</p>
          <?php else: ?>
            <div class="tl">
              <?php foreach ($timeline as $t): ?>
                <div class="tl-i <?= esc($t['kind']) ?>">
                  <div class="tl-d"></div>
                  <div class="tl-l"><?= esc($t['label']) ?></div>
                  <?php if (!empty($t['detail'])): ?><div class="tl-x"><?= esc($t['detail']) ?></div><?php endif; ?>
                  <div class="tl-t"><?= esc(date('M j, Y g:i a', strtotime($t['at']))) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
