<?= $this->extend('layouts/parent') ?>
<?= $this->section('content') ?>
<?php
  $money  = fn($n) => '$' . number_format((float)$n, 2);
  $att    = $attendance;
  $fin    = $financials;
  $dayMap = ['mon'=>'Mon','tue'=>'Tue','wed'=>'Wed','thu'=>'Thu','fri'=>'Fri','sat'=>'Sat','sun'=>'Sun'];
  $pending = array_values(array_filter($invoices, fn($i) => in_array($i['status'], ['pending','partial','overdue'], true)));

  $msgEnabled = $messagingEnabled ?? true;

  // Build unique teacher list — only when messaging is enabled
  $teachers = [];
  if ($msgEnabled) {
      foreach ($classes as $c) {
          $tid = (int)($c['teacher_id'] ?? 0);
          if ($tid && !isset($teachers[$tid])) {
              $teachers[$tid] = $c['teacher_name'];
          }
      }
  }

  $school = ($msgEnabled && !empty($schoolAdmin)) ? $schoolAdmin : null;
?>
<style>
.cw{padding:20px 24px 60px;}
/* Hero */
.chero{background:linear-gradient(135deg,#0c4a6e,#0ea5e9 60%,#38bdf8);border-radius:18px;
       padding:20px 22px;color:#fff;display:flex;align-items:center;gap:15px;margin-bottom:12px;}
.chero .av{width:58px;height:58px;border-radius:16px;background:rgba(255,255,255,.18);
           display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:800;
           overflow:hidden;flex:0 0 auto;}
/* Quick actions */
.qa-strip{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;}
.qa-btn{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:7px 13px;
        font-size:14.5px;font-weight:800;cursor:pointer;border:none;font-family:inherit;}
.qa-msg{background:var(--accent-light);color:var(--accent-text);}
.qa-msg:hover{background:var(--accent);color:#fff;}
.qa-tab{background:var(--card-surface);border:1px solid var(--border-default);color:var(--text-secondary);}
.qa-tab:hover{background:var(--hover-surface);color:var(--text-primary);}
/* KPIs */
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:11px;margin-bottom:16px;}
@media(max-width:700px){.kpis{grid-template-columns:repeat(2,1fr);}}
/* V5.8.000 — phones: one-line scrollable strips; drop the duplicates (hero Message
   button repeats the first quick action, quick "tab" buttons repeat the tabs below). */
@media(max-width:600px){
  .chero .msg-btn{display:none;}
  .pmain .qa-strip,.pmain .tabs{flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none;-webkit-overflow-scrolling:touch;margin-left:-2px;padding:2px;}
  .qa-strip::-webkit-scrollbar,.tabs::-webkit-scrollbar{display:none;}
  .qa-strip .qa-tab{display:none;}
  .pmain .qa-btn,.pmain .tab{white-space:nowrap;flex:0 0 auto;min-height:40px;}
}
.kpi{background:var(--card-surface);border:1px solid var(--border-default);border-radius:14px;
     padding:13px 15px;box-shadow:var(--shadow-card);}
.kpi .v{font-size:22px;font-weight:900;line-height:1;color:var(--text-primary);}
.kpi .l{font-size:12px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;
        letter-spacing:.5px;margin-top:5px;}
/* Tabs */
.tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px;}
.tab{border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-secondary);
     border-radius:10px;padding:8px 14px;font-size:14.5px;font-weight:800;cursor:pointer;font-family:inherit;}
.tab.on{background:var(--accent);color:#fff;border-color:var(--accent);}
/* Note type pills for progress tab */
.nt-feedback{color:var(--color-info);background:var(--ic-blue);}
.nt-review{color:var(--color-warning);background:var(--ic-amber);}
.nt-practice{color:var(--accent-text);background:var(--accent-light);}
.nt-progress{color:var(--color-success);background:var(--ic-green);}
.nt-default{color:var(--text-secondary);background:var(--hover-surface);}
/* Performance mini-KPI stat boxes */
.pstat-green{background:var(--ic-green);border-radius:11px;padding:10px;flex:1;min-width:90px;text-align:center;}
.pstat-blue{background:var(--ic-blue);border-radius:11px;padding:10px;flex:1;min-width:90px;text-align:center;}
.pstat-purple{background:var(--accent-light);border-radius:11px;padding:10px;flex:1;min-width:90px;text-align:center;}
.pane{display:none;}.pane.on{display:block;}
/* Cards */
.card{background:var(--card-surface);border:1px solid var(--border-default);border-radius:16px;
      box-shadow:var(--shadow-card);overflow:hidden;margin-bottom:14px;}
.card-hd{padding:13px 18px;border-bottom:1px solid var(--border-subtle);font-size:15px;font-weight:800;
         color:var(--text-primary);display:flex;align-items:center;gap:8px;}
.card-hd-actions{margin-left:auto;display:flex;gap:7px;align-items:center;}
.row{display:flex;align-items:center;gap:12px;padding:11px 18px;border-top:1px solid var(--border-subtle);
     font-size:15px;color:var(--text-primary);}
.row:first-of-type{border-top:none;}
.irow{display:flex;gap:10px;padding:8px 18px;font-size:15px;color:var(--text-primary);}
.irow .k{width:120px;color:var(--text-secondary);font-weight:600;flex:0 0 auto;}
.empty{padding:22px;text-align:center;color:var(--text-faint,#b6bccb);font-size:15px;}
.empty i{font-size:30px;display:block;margin-bottom:8px;opacity:.35;}
/* Pills */
.pill{border-radius:7px;padding:2px 9px;font-size:12.5px;font-weight:800;text-transform:capitalize;}
.paybtn{display:inline-flex;align-items:center;gap:5px;background:var(--accent-grad);
        color:#fff;border-radius:9px;padding:6px 12px;font-size:14px;font-weight:800;text-decoration:none;}
.daypill{display:inline-block;border-radius:7px;padding:2px 8px;font-size:12.5px;font-weight:800;
         background:var(--accent-light);color:var(--accent-text);margin:0 3px 3px 0;}
/* Inline msg button */
.msg-btn{display:inline-flex;align-items:center;gap:4px;background:var(--accent-light);
         color:var(--accent-text);border:none;border-radius:8px;padding:4px 10px;font-size:13.5px;
         font-weight:800;cursor:pointer;font-family:inherit;}
.msg-btn:hover{background:var(--accent);color:#fff;}
/* Timeline */
.tl-row{display:flex;align-items:flex-start;gap:11px;padding:11px 18px;border-top:1px solid var(--border-subtle);}
/* Compose modal */
.cmmodal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:200;
         align-items:center;justify-content:center;padding:20px;}
.cmmodal.open{display:flex;}
.cmbox{background:var(--card-surface);border-radius:18px;padding:24px;max-width:430px;width:100%;
       box-shadow:var(--shadow-panel,0 8px 32px rgba(0,0,0,.25));}
.cmbox h3{font-size:18px;font-weight:900;margin:0 0 14px;color:var(--text-primary);}
.cmbox textarea{width:100%;border:1.5px solid var(--border-default);border-radius:10px;padding:10px 12px;
                font-family:inherit;font-size:15px;color:var(--text-primary);background:var(--card-surface);
                resize:vertical;box-sizing:border-box;min-height:90px;outline:none;}
.cmbox textarea:focus{border-color:var(--accent);}
.cmbox-foot{display:flex;justify-content:flex-end;gap:8px;margin-top:12px;}
.cm-cancel{border:1px solid var(--border-default);background:var(--card-surface);color:var(--text-secondary);
           border-radius:9px;padding:8px 16px;font-size:15px;font-weight:700;cursor:pointer;font-family:inherit;}
.cm-send{background:var(--accent-grad);color:#fff;border:none;border-radius:9px;
         padding:8px 18px;font-size:15px;font-weight:800;cursor:pointer;font-family:inherit;}
</style>

<div class="cw">
  <a href="<?= base_url('parent/dashboard') ?>" style="color:var(--accent-text);font-size:15px;font-weight:700;text-decoration:none;">
    <i class="ri-arrow-left-line"></i> Dashboard
  </a>

  <!-- Hero -->
  <div class="chero" style="margin-top:10px;">
    <div class="av">
      <?php if (!empty($student['avatar']) && is_file(FCPATH.$student['avatar'])): ?>
        <img src="<?= base_url($student['avatar']) ?>" style="width:100%;height:100%;object-fit:cover;">
      <?php else: ?>
        <?= esc(strtoupper(substr($student['first_name'] ?? 'C', 0, 1))) ?>
      <?php endif; ?>
    </div>
    <div style="flex:1;min-width:0;">
      <div style="font-size:22px;font-weight:900;"><?= esc(trim(($student['first_name']??'').' '.($student['last_name']??''))) ?></div>
      <div style="font-size:14.5px;opacity:.9;">
        <?= esc($student['uid'] ?? '') ?> &middot; <?= count($classes) ?> class<?= count($classes)==1?'':'es' ?> &middot; <?= esc(ucfirst($student['status']??'')) ?>
      </div>
    </div>
    <!-- Hero quick action: message school -->
    <?php if ($school): ?>
    <button class="msg-btn" onclick="openMsg('<?= esc($school['name'], 'attr') ?>', <?= (int)$school['id'] ?>)"
            style="background:rgba(255,255,255,.18);color:#fff;border:1px solid rgba(255,255,255,.3);">
      <i class="ri-message-3-line"></i> Message School
    </button>
    <?php endif; ?>
  </div>

  <!-- Quick Actions -->
  <div class="qa-strip">
    <?php if ($school): ?>
    <button class="qa-btn qa-msg" onclick="openMsg('<?= esc($school['name'], 'attr') ?>', <?= (int)$school['id'] ?>)">
      <i class="ri-message-3-line"></i> Message School
    </button>
    <?php endif; ?>
    <?php foreach ($teachers as $tid => $tname): ?>
    <button class="qa-btn qa-msg" onclick="openMsg('<?= esc($tname, 'attr') ?>', <?= $tid ?>)">
      <i class="ri-user-voice-line"></i> Message <?= esc($tname) ?>
    </button>
    <?php endforeach; ?>
    <button class="qa-btn qa-tab" onclick="switchTab('attendance')"><i class="ri-calendar-check-line"></i> Attendance</button>
    <button class="qa-btn qa-tab" onclick="switchTab('fees')"><i class="ri-wallet-3-line"></i> Payments</button>
    <button class="qa-btn qa-tab" onclick="switchTab('products')"><i class="ri-shopping-bag-3-line"></i> School Resources</button>
    <button class="qa-btn qa-tab" onclick="switchTab('events')"><i class="ri-mic-2-line"></i> Events</button>
  </div>

  <!-- KPIs -->
  <div class="kpis">
    <div class="ds-kpi">
      <div class="v" style="color:<?= $att['rate']!==null?'#059669':'#000' ?>;"><?= $att['rate']!==null ? $att['rate'].'%' : '—' ?></div>
      <div class="l">Attendance</div>
    </div>
    <div class="ds-kpi">
      <div class="v" style="color:var(--accent);"><?= count($classes) ?></div>
      <div class="l">Classes</div>
    </div>
    <div class="ds-kpi">
      <div class="v" style="color:<?= $fin['due']>0?'#ef4444':'#059669' ?>;"><?= $money($fin['due']) ?></div>
      <div class="l">Outstanding</div>
    </div>
    <div class="ds-kpi">
      <div class="v" style="color:#0284c7;"><?= count($products) ?></div>
      <div class="l">School Resources</div>
    </div>
  </div>

  <!-- Tabs -->
  <div class="tabs">
    <button class="tab on" data-p="profile">Profile</button>
    <button class="tab" data-p="attendance">Attendance</button>
    <button class="tab" data-p="schedule">Schedule</button>
    <button class="tab" data-p="fees">Fees &amp; Payments</button>
    <button class="tab" data-p="products">School Resources</button>
    <button class="tab" data-p="events">Events</button>
    <button class="tab" data-p="progress">Progress</button>
    <?php if (!empty($certificates)): ?><button class="tab" data-p="certificates">Certificates</button><?php endif; ?>
  </div>

  <!-- PROFILE -->
  <div class="pane on" data-p="profile">
    <div class="ds-card">
      <div class="ds-card-hd">
        <i class="ri-id-card-line" style="color:var(--accent);"></i> Student Profile
        <?php if ($school): ?>
        <div class="card-hd-actions">
          <button class="msg-btn" onclick="openMsg('<?= esc($school['name'], 'attr') ?>', <?= (int)$school['id'] ?>)">
            <i class="ri-message-3-line"></i> Message School
          </button>
        </div>
        <?php endif; ?>
      </div>
      <div class="irow"><span class="k">Name</span><span><?= esc(trim(($student['first_name']??'').' '.($student['last_name']??''))) ?></span></div>
      <div class="irow"><span class="k">Student ID</span><span><?= esc($student['uid'] ?? '—') ?></span></div>
      <div class="irow"><span class="k">Email</span><span><?= esc($student['email'] ?? '—') ?></span></div>
      <div class="irow"><span class="k">Phone</span><span><?= esc($student['phone'] ?? '—') ?></span></div>
      <div class="irow"><span class="k">DOB</span><span><?= !empty($student['dob']) ? date('M j, Y', strtotime($student['dob'])) : '—' ?></span></div>
      <div class="irow"><span class="k">Age</span><span><?= esc(age_label($student['dob'] ?? null)) ?></span></div>
      <div class="irow"><span class="k">Grade</span><span><?= esc(grade_label($student['grade_level'] ?? null)) ?></span></div>
      <div class="irow"><span class="k">Gender</span><span><?= esc(ucfirst($student['gender'] ?? '—')) ?></span></div>
      <div class="irow"><span class="k">Address</span><span><?= esc($student['address'] ?? '—') ?><?= !empty($student['city']) ? ', '.esc($student['city']) : '' ?></span></div>
    </div>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-file-list-3-line" style="color:#0284c7;"></i> Documents (<?= count($documents) ?>)</div>
      <?php if (empty($documents)): ?>
        <div class="ds-empty"><i class="ri-file-3-line"></i>No documents on file.</div>
      <?php else: foreach ($documents as $d): ?>
        <div class="row">
          <i class="ri-file-text-line" style="color:#0284c7;"></i>
          <div style="flex:1;"><?= esc($d['doc_type']) ?><?= !empty($d['bill_id']) ? ' · '.esc($d['bill_id']) : '' ?></div>
          <?php if (!empty($d['id']) && !empty($d['file_path'])): ?><a href="<?= base_url('parent/payments/proof/' . (int) $d['id']) ?>" target="_blank" title="Open" style="margin-right:8px;color:#0284c7;"><i class="ri-download-2-line"></i></a><?php endif; ?>
          <span style="font-size:13px;color:var(--text-secondary);"><?= !empty($d['uploaded_at']) ? date('M j, Y', strtotime($d['uploaded_at'])) : '' ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- ATTENDANCE -->
  <div class="pane" data-p="attendance">
    <div class="ds-card">
      <div class="ds-card-hd">
        <i class="ri-calendar-check-line" style="color:#059669;"></i>
        Attendance — <?= $att['rate'] === null ? '—' : $att['rate'] . '%' ?> (<?= $att['present']+$att['late'] ?>/<?= $att['counted'] ?? $att['total'] ?>)
        <div class="card-hd-actions">
          <?php if ($school): ?>
          <button class="msg-btn" onclick="openMsg('<?= esc($school['name'], 'attr') ?>', <?= (int)$school['id'] ?>)">
            <i class="ri-message-3-line"></i> Contact School
          </button>
          <?php endif; ?>
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;padding:14px 18px;">
        <span class="pill" style="background:var(--bg-success);color:var(--text-success);">Present <?= $att['present'] ?></span>
        <span class="pill" style="background:var(--bg-danger);color:var(--text-danger);">Absent <?= $att['absent'] ?></span>
        <span class="pill" style="background:var(--ic-amber);color:var(--text-warning);">Late <?= $att['late'] ?></span>
        <span class="pill" style="background:var(--ic-blue);color:var(--color-info);">Excused <?= $att['excused'] ?></span>
      </div>
      <?php if (empty($att['history'])): ?>
        <div class="ds-empty"><i class="ri-calendar-line"></i>No attendance recorded.</div>
      <?php else: foreach (array_slice($att['history'], 0, 20) as $h):
        $col = ['present'=>'#10b981','absent'=>'#ef4444','late'=>'#f59e0b','excused'=>'#3b82f6'][$h['status']] ?? '#9ca3af'; ?>
        <div class="row">
          <span style="width:9px;height:9px;border-radius:50%;background:<?= $col ?>;flex:0 0 auto;"></span>
          <div style="flex:1;"><?= date('M j, Y', strtotime($h['attended_date'])) ?>
            <span style="color:var(--text-secondary);font-size:13px;"> · <?= esc($h['class_name']??'') ?></span>
          </div>
          <span style="font-weight:700;text-transform:capitalize;color:<?= $col ?>;"><?= esc($h['status']) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- SCHEDULE -->
  <div class="pane" data-p="schedule">
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-calendar-line" style="color:var(--accent);"></i> Class Schedule</div>
      <?php if (empty($classes)): ?>
        <div class="ds-empty"><i class="ri-calendar-line"></i>Not enrolled in any classes.</div>
      <?php else: foreach ($classes as $c):
        $days = array_filter(array_map('trim', explode(',', $c['schedule_day'] ?? '')));
        $tid  = (int)($c['teacher_id'] ?? 0);
      ?>
        <div class="row" style="align-items:flex-start;">
          <div style="flex:1;">
            <div style="font-weight:800;font-size:15.5px;"><?= esc($c['class_name']) ?></div>
            <div style="margin:5px 0;">
              <?php foreach ($days as $d): ?><span class="daypill"><?= $dayMap[$d] ?? ucfirst($d) ?></span><?php endforeach; ?>
            </div>
            <div style="font-size:13.5px;color:var(--text-secondary);">
              <?php if (!empty($c['start_time'])): ?>
                <i class="ri-time-line"></i> <?= date('g:i A', strtotime($c['start_time'])) ?>
                <?= !empty($c['end_time']) ? ' – '.date('g:i A', strtotime($c['end_time'])) : '' ?> &nbsp;
              <?php endif; ?>
              <?php if (!empty($c['teacher_name'])): ?>
                <i class="ri-user-star-line"></i> <?= esc($c['teacher_name']) ?> &nbsp;
              <?php endif; ?>
              <?php if (!empty($c['location_name'])): ?>
                <i class="ri-map-pin-line"></i> <?= esc($c['location_name']) ?>
              <?php endif; ?>
            </div>
          </div>
          <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-end;flex:0 0 auto;">
            <span class="pill" style="background:var(--accent-light);color:var(--accent-text);"><?= $money($c['class_fee']) ?></span>
            <?php if ($tid): ?>
            <button class="msg-btn" onclick="openMsg('<?= esc($c['teacher_name'], 'attr') ?>', <?= $tid ?>)">
              <i class="ri-message-3-line"></i> Message
            </button>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- FEES -->
  <div class="pane" data-p="fees">
    <div class="ds-card">
      <div class="ds-card-hd">
        <i class="ri-wallet-3-line" style="color:#ef4444;"></i>
        Outstanding (<?= $money($fin['due']) ?>)
        <div class="card-hd-actions">
          <?php if ($school): ?>
          <button class="msg-btn" onclick="openMsg('<?= esc($school['name'], 'attr') ?>', <?= (int)$school['id'] ?>)">
            <i class="ri-message-3-line"></i> Ask School
          </button>
          <?php endif; ?>
          <a href="<?= base_url('parent/fees') ?>" style="font-size:13.5px;font-weight:700;color:var(--accent);text-decoration:none;">Family fees →</a>
        </div>
      </div>
      <?php if (empty($pending)): ?>
        <div class="ds-empty"><i class="ri-checkbox-circle-line" style="color:#10b981;"></i>Nothing due. All clear!</div>
      <?php else: foreach ($pending as $i): ?>
        <div class="row">
          <div style="flex:1;">
            <div style="font-weight:700;text-transform:capitalize;">
              <?= str_replace('_', ' ', esc($i['invoice_type'])) ?><?= !empty($i['class_name']) ? ' — '.esc($i['class_name']) : '' ?>
            </div>
            <div style="font-size:13px;color:var(--text-secondary);">
              <?= $money($i['due_amount']) ?> due<?= !empty($i['due_date']) ? ' · by '.date('M j, Y', strtotime($i['due_date'])) : '' ?>
            </div>
          </div>
          <a class="paybtn" href="<?= base_url('parent/pay/'.$i['id']) ?>"><i class="ri-bank-card-line"></i> Pay</a>
        </div>
      <?php endforeach; endif; ?>
    </div>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-history-line" style="color:#059669;"></i> Payment History</div>
      <?php if (empty($payments)): ?>
        <div class="ds-empty"><i class="ri-history-line"></i>No payments yet.</div>
      <?php else: foreach (array_slice($payments, 0, 20) as $p): ?>
        <div class="row">
          <div style="flex:1;">
            <div style="font-weight:700;"><?= $money($p['amount']) ?>
              <span style="font-size:13px;color:var(--text-secondary);font-weight:600;text-transform:capitalize;"> · <?= esc($p['method']) ?></span>
            </div>
            <div style="font-size:13px;color:var(--text-secondary);">
              <?= !empty($p['paid_at']) ? date('M j, Y', strtotime($p['paid_at'])) : '' ?> · <?= esc($p['bill_id']??'') ?>
            </div>
          </div>
          <span class="pill" style="background:<?= $p['status']==='completed'?'#d1fae5;color:#065f46':($p['status']==='rejected'?'#fee2e2;color:#b91c1c':'#fef3c7;color:#92400e') ?>;">
            <?= esc(str_replace('_', ' ', $p['status'])) ?>
          </span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- PRODUCTS -->
  <div class="pane" data-p="products">
    <div class="ds-card">
      <div class="ds-card-hd">
        <i class="ri-shopping-bag-3-line" style="color:var(--accent);"></i> School Resources (<?= count($products) ?>)
        <div class="card-hd-actions">
          <?php if ($school): ?>
          <button class="msg-btn" onclick="openMsg('<?= esc($school['name'], 'attr') ?>', <?= (int)$school['id'] ?>)">
            <i class="ri-message-3-line"></i> Ask School
          </button>
          <?php endif; ?>
        </div>
      </div>
      <?php if (empty($products)): ?>
        <div class="ds-empty"><i class="ri-shopping-bag-3-line"></i>No school resources assigned.</div>
      <?php else: foreach ($products as $pr): $isRental = $pr['kind'] === 'rental'; ?>
        <div class="row">
          <span style="width:34px;height:34px;border-radius:10px;flex:0 0 auto;display:flex;align-items:center;justify-content:center;font-size:17px;background:<?= $isRental?'#fef3c7;color:#d97706':'#dbeafe;color:#1e40af' ?>;">
            <i class="ri-<?= !empty($pr['digital_file'])?'disc-line':($isRental?'t-shirt-line':'shopping-bag-3-line') ?>"></i>
          </span>
          <div style="flex:1;min-width:0;">
            <div style="font-weight:700;"><?= esc($pr['product_name'] ?: 'Product') ?></div>
            <div style="font-size:13px;color:var(--text-secondary);">
              <?= $money($pr['amount']) ?> · <?= $isRental ? 'Rental' : 'Purchase' ?>
              <?= $isRental && !empty($pr['expected_return_date']) ? ' · return '.date('M j', strtotime($pr['expected_return_date'])) : '' ?>
            </div>
          </div>
          <span class="pill" style="background:var(--accent-light);color:var(--accent-text);"><?= esc(ucfirst($pr['disp_status'] ?? $pr['status'])) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- EVENTS -->
  <div class="pane" data-p="events">
    <?php if (!empty($rangapravesham)): foreach ($rangapravesham as $rp): ?>
    <div class="ds-card" style="border-color:#fed7aa;">
      <div class="ds-card-hd" style="color:#9a3412;"><i class="ri-vip-crown-2-line"></i> Rangapravesham — <?= esc($rp['name']) ?></div>
      <div class="irow"><span class="k">Date</span><span><?= !empty($rp['event_date']) ? date('M j, Y', strtotime($rp['event_date'])) : 'TBD' ?></span></div>
      <?php if (!empty($rp['venue'])): ?><div class="irow"><span class="k">Venue</span><span><?= esc($rp['venue']) ?></span></div><?php endif; ?>
      <div class="irow"><span class="k">Preparation</span><span><?= (int)($rp['progress']??0) ?>% complete</span></div>
    </div>
    <?php endforeach; endif; ?>
    <div class="ds-card">
      <div class="ds-card-hd">
        <i class="ri-mic-2-line" style="color:var(--color-pink);"></i> Event Participation (<?= count($events) ?>)
        <div class="card-hd-actions">
          <?php if ($school): ?>
          <button class="msg-btn" onclick="openMsg('<?= esc($school['name'], 'attr') ?>', <?= (int)$school['id'] ?>)">
            <i class="ri-message-3-line"></i> Ask School
          </button>
          <?php endif; ?>
        </div>
      </div>
      <?php if (empty($events)): ?>
        <div class="ds-empty"><i class="ri-mic-2-line"></i>Not assigned to any events.</div>
      <?php else: foreach ($events as $e): ?>
        <div class="row">
          <div style="flex:1;">
            <div style="font-weight:700;"><?= esc($e['name']) ?></div>
            <div style="font-size:13px;color:var(--text-secondary);">
              <?= esc(ucfirst($e['type'])) ?>
              <?= !empty($e['event_date']) ? ' · '.date('M j, Y', strtotime($e['event_date'])) : '' ?>
              <?= !empty($e['venue']) ? ' · '.esc($e['venue']) : '' ?>
            </div>
          </div>
          <span class="pill" style="background:var(--ic-pink);color:var(--text-pink);"><?= esc(ucfirst($e['performer_status'] ?? '')) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- PROGRESS -->
  <div class="pane" data-p="progress">
    <?php $pf = $performance ?? null; $plat = $pf['latest'] ?? null; $pscale = $plat['scale'] ?? 5; ?>
    <div class="ds-card">
      <div class="ds-card-hd" style="justify-content:space-between;">
        <span><i class="ri-medal-line" style="color:var(--accent);"></i> Performance</span>
        <a href="<?= base_url('parent/child/report-card') ?>" target="_blank"
           style="background:var(--accent-light);color:var(--accent-text);border-radius:8px;padding:5px 11px;font-size:13.5px;font-weight:800;text-decoration:none;">
          <i class="ri-file-paper-2-line"></i> Report Card
        </a>
      </div>
      <div style="display:flex;gap:10px;padding:14px 18px;flex-wrap:wrap;">
        <div class="pstat-green">
          <div style="font-size:20px;font-weight:900;color:var(--color-success);"><?= $pf['attendance_pct']===null?'—':$pf['attendance_pct'].'%' ?></div>
          <div style="font-size:11.5px;font-weight:800;color:var(--text-success);text-transform:uppercase;">Attendance</div>
        </div>
        <div class="pstat-blue">
          <div style="font-size:20px;font-weight:900;color:var(--color-info);"><?= $pf['payment_score']===null?'—':$pf['payment_score'].'%' ?></div>
          <div style="font-size:11.5px;font-weight:800;color:var(--text-info,var(--color-info));text-transform:uppercase;">On-Time Pay</div>
        </div>
        <div class="pstat-purple">
          <div style="font-size:20px;font-weight:900;color:var(--accent);"><?= $plat ? (int)round($plat['overall_pct']).'%' : '—' ?></div>
          <div style="font-size:11.5px;font-weight:800;color:var(--accent-text);text-transform:uppercase;">Performance</div>
        </div>
      </div>
      <?php if ($plat && !empty($plat['scores'])): ?>
        <div style="padding:0 18px 14px;">
          <?php foreach ($pf['criteria'] as $k => $label): if (!isset($plat['scores'][$k])) continue; $v = $plat['scores'][$k]; ?>
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
            <span style="width:150px;flex:0 0 auto;font-size:14px;font-weight:700;color:var(--text-primary);"><?= esc($label) ?></span>
            <span style="flex:1;height:8px;border-radius:20px;background:var(--border-default);overflow:hidden;">
              <span style="display:block;height:100%;width:<?= (int)round($v/$pscale*100) ?>%;background:linear-gradient(90deg,#0ea5e9,#38bdf8);"></span>
            </span>
            <span style="width:44px;text-align:right;font-weight:800;font-size:14px;color:var(--accent-text);"><?= rtrim(rtrim(number_format($v,1),'0'),'.') ?>/<?= (int)$pscale ?></span>
          </div>
          <?php endforeach; ?>
          <?php if (!empty($plat['strengths'])): ?><div style="margin-top:8px;font-size:14.5px;color:var(--text-primary);"><b style="color:#059669;">Strengths:</b> <?= esc($plat['strengths']) ?></div><?php endif; ?>
          <?php if (!empty($plat['improvements'])): ?><div style="margin-top:4px;font-size:14.5px;color:var(--text-primary);"><b style="color:#d97706;">To improve:</b> <?= esc($plat['improvements']) ?></div><?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php
      $pgGoals    = ($performance ?? [])['goals']        ?? [];
      $pgAchieves = ($performance ?? [])['achievements'] ?? [];
    ?>
    <?php if (!empty($pgGoals)): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-flag-line" style="color:#d97706;"></i> Goals</div>
      <div style="padding:10px 18px 14px;">
        <?php foreach ($pgGoals as $g):
          $gCol = match($g['status']) { 'achieved'=>'var(--color-success)','dropped'=>'var(--text-secondary)', default=>'#d97706' };
          $gIco = match($g['status']) { 'achieved'=>'ri-checkbox-circle-line','dropped'=>'ri-close-circle-line', default=>'ri-flag-line' };
        ?>
        <div style="display:flex;align-items:flex-start;gap:10px;padding:8px 0;border-bottom:1px solid var(--border-subtle);">
          <i class="<?= $gIco ?>" style="color:<?= $gCol ?>;font-size:18px;margin-top:2px;flex-shrink:0;"></i>
          <div style="flex:1;min-width:0;">
            <div style="font-size:15px;font-weight:700;color:var(--text-primary);"><?= esc($g['title']) ?></div>
            <?php if (!empty($g['description'])): ?><div style="font-size:14px;color:var(--text-secondary);"><?= esc($g['description']) ?></div><?php endif; ?>
            <div style="font-size:13px;color:var(--text-secondary);margin-top:3px;">
              <?php if (!empty($g['target_date'])): ?><span><i class="ri-calendar-line"></i> <?= date('M j, Y', strtotime($g['target_date'])) ?></span><?php endif; ?>
              <?php if ($g['status'] === 'achieved' && !empty($g['achieved_at'])): ?>&nbsp;·&nbsp;<span style="color:var(--color-success);">Achieved <?= date('M j', strtotime($g['achieved_at'])) ?></span><?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($pgAchieves)): ?>
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-trophy-line" style="color:#d97706;"></i> Achievements</div>
      <div style="display:flex;flex-wrap:wrap;gap:10px;padding:14px 18px;">
        <?php foreach ($pgAchieves as $a): ?>
        <div style="display:flex;align-items:center;gap:10px;background:var(--hover-surface);border:1px solid var(--border-subtle);border-radius:12px;padding:10px 13px;">
          <div style="width:36px;height:36px;border-radius:50%;background:<?= esc($a['badge_color']) ?>22;color:<?= esc($a['badge_color']) ?>;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">
            <i class="<?= esc($a['badge_icon']) ?>"></i>
          </div>
          <div>
            <div style="font-size:14px;font-weight:800;color:var(--text-primary);"><?= esc($a['title']) ?></div>
            <?php if (!empty($a['description'])): ?><div style="font-size:13px;color:var(--text-secondary);"><?= esc($a['description']) ?></div><?php endif; ?>
            <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;"><?= date('M j, Y', strtotime($a['awarded_date'])) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="ds-card">
      <div class="ds-card-hd">
        <i class="ri-feedback-line" style="color:var(--accent);"></i> Teacher Feedback &amp; Reviews
        <div class="card-hd-actions">
          <?php foreach ($teachers as $tid => $tname): ?>
          <button class="msg-btn" onclick="openMsg('<?= esc($tname, 'attr') ?>', <?= $tid ?>)">
            <i class="ri-message-3-line"></i> <?= count($teachers) > 1 ? esc($tname) : 'Message Teacher' ?>
          </button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if (empty($progress)): ?>
        <div class="ds-empty"><i class="ri-feedback-line"></i>No feedback shared yet.</div>
      <?php else: foreach ($progress as $n):
        $ntCls = ['feedback'=>'nt-feedback','review'=>'nt-review','practice'=>'nt-practice','progress'=>'nt-progress'][$n['note_type']] ?? 'nt-default'; ?>
        <div style="padding:12px 18px;border-top:1px solid var(--border-subtle);">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span class="pill <?= $ntCls ?>"><?= esc(str_replace('_', ' ', $n['note_type'])) ?></span>
            <?php if (!empty($n['title'])): ?><span style="font-weight:800;font-size:15px;color:var(--text-primary);"><?= esc($n['title']) ?></span><?php endif; ?>
            <?php if (!empty($n['rating'])): ?><span style="color:#f59e0b;font-size:14px;"><?= str_repeat('★', (int)$n['rating']) ?></span><?php endif; ?>
            <span style="margin-left:auto;font-size:13px;color:var(--text-secondary);"><?= date('M j, Y', strtotime($n['created_at'])) ?></span>
          </div>
          <div style="font-size:15px;color:var(--text-body,var(--text-primary));line-height:1.55;margin-top:4px;"><?= nl2br(esc($n['body'])) ?></div>
          <div style="font-size:13px;color:var(--text-secondary);margin-top:3px;">
            by <?= esc($n['author_name'] ?: 'Teacher') ?><?= !empty($n['class_name']) ? ' · '.esc($n['class_name']) : '' ?>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-history-line" style="color:#0ea5e9;"></i> Activity Timeline</div>
      <?php if (empty($timeline)): ?>
        <div class="ds-empty"><i class="ri-history-line"></i>No activity yet.</div>
      <?php else: foreach (array_slice($timeline, 0, 25) as $it): ?>
        <div class="tl-row">
          <span style="width:30px;height:30px;border-radius:9px;background:<?= esc($it['color']) ?>1a;color:<?= esc($it['color']) ?>;display:flex;align-items:center;justify-content:center;font-size:16px;flex:0 0 auto;">
            <i class="<?= esc($it['icon']) ?>"></i>
          </span>
          <div style="flex:1;">
            <div style="font-size:15px;font-weight:700;color:var(--text-primary);"><?= esc($it['title']) ?></div>
            <?php if (!empty($it['detail'])): ?><div style="font-size:13px;color:var(--text-secondary);"><?= esc($it['detail']) ?></div><?php endif; ?>
          </div>
          <span style="font-size:12.5px;color:var(--text-faint,#b0b6c8);"><?= !empty($it['ts']) ? date('M j, Y', strtotime($it['ts'])) : '' ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- CERTIFICATES -->
  <?php if (!empty($certificates)): ?>
  <div class="pane" data-p="certificates">
    <div class="ds-card">
      <div class="ds-card-hd"><i class="ri-award-line" style="color:var(--accent);"></i> Certificates &amp; Awards</div>
      <?php foreach ($certificates as $cert): ?>
      <div style="display:flex;align-items:center;gap:12px;padding:11px 18px;border-top:1px solid var(--border-subtle);">
        <div style="width:38px;height:38px;border-radius:10px;background:var(--accent-light);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
          <i class="ri-award-line" style="color:var(--accent-text);font-size:19px;"></i>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-weight:800;font-size:15px;color:var(--text-primary);"><?= esc($cert['title']) ?></div>
          <div style="font-size:13px;color:var(--text-secondary);margin-top:1px;">
            <?= esc(ucfirst($cert['certificate_type'])) ?>
            <?php if (!empty($cert['class_name'])): ?> · <?= esc($cert['class_name']) ?><?php endif; ?>
            · <?= date('M j, Y', strtotime($cert['issued_date'])) ?>
          </div>
        </div>
        <a href="<?= base_url('admin/certificates/print/'.$cert['id']) ?>" target="_blank"
           style="background:var(--accent-light);color:var(--accent-text);border-radius:8px;padding:5px 10px;font-size:13.5px;font-weight:800;text-decoration:none;white-space:nowrap;">
          <i class="ri-printer-line"></i> Print
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if ($msgEnabled): ?>
<!-- Compose Modal — only rendered when parent messaging is enabled for this tenant -->
<div class="cmmodal" id="cmModal" onclick="if(event.target===this)closeMsgModal()">
  <div class="cmbox">
    <h3 id="cmTitle">New Message</h3>
    <form method="post" action="<?= base_url('parent/messages/start') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="recipient_id" id="cmRecipientId">
      <input type="hidden" name="recipient_type" value="user">
      <textarea name="message" id="cmBody" required placeholder="Type your message…"></textarea>
      <div class="cmbox-foot">
        <button type="button" class="cm-cancel" onclick="closeMsgModal()">Cancel</button>
        <button type="submit" class="cm-send"><i class="ri-send-plane-line"></i> Send</button>
      </div>
    </form>
  </div>
</div>
<?php endif; // $msgEnabled ?>

<script>
// Tab switching with URL hash support
var validTabs = ['profile','attendance','schedule','fees','products','events','progress','certificates'];

function switchTab(p) {
  document.querySelectorAll('.cw .tab').forEach(function(x){ x.classList.toggle('on', x.dataset.p === p); });
  document.querySelectorAll('.cw .pane').forEach(function(pn){ pn.classList.toggle('on', pn.dataset.p === p); });
  history.replaceState(null, '', '#' + p);
}

document.querySelectorAll('.cw .tab').forEach(function(t){
  t.addEventListener('click', function(){ switchTab(t.dataset.p); });
});

// Init from URL hash
(function(){
  var h = location.hash.slice(1);
  if (h && validTabs.includes(h)) switchTab(h);
})();

<?php if ($msgEnabled): ?>
// Compose modal — only wired up when messaging is enabled
function openMsg(name, userId) {
  document.getElementById('cmTitle').textContent = 'Message ' + name;
  document.getElementById('cmRecipientId').value = userId;
  document.getElementById('cmBody').value = '';
  document.getElementById('cmModal').classList.add('open');
  setTimeout(function(){ document.getElementById('cmBody').focus(); }, 80);
}
function closeMsgModal() {
  document.getElementById('cmModal').classList.remove('open');
}
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeMsgModal(); });
<?php endif; ?>
</script>
<?= $this->endSection() ?>
