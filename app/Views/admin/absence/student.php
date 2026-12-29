<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:18px;}
.card-hd{padding:14px 20px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.info-row{display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid #f5f6f8;font-size:15px;}
.info-row:last-child{border-bottom:none;}
.info-lbl{width:70px;flex-shrink:0;font-weight:700;color:#000;font-size:14px;}
.info-val{color:#111111;}
table{width:100%;border-collapse:collapse;}
th{font-size:12.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;padding:10px 16px;border-bottom:1px solid #f1f2f4;text-align:left;}
td{padding:11px 16px;border-bottom:1px solid #f5f6f8;font-size:15px;color:#374151;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:#f6f9fc;}
.notify-btn{display:inline-flex;align-items:center;justify-content:center;gap:4px;padding:5px 11px;border-radius:8px;font-size:13px;font-weight:700;border:none;cursor:pointer;background:#e0f2fe;color:#0369a1;transition:background 0.2s;}
.notify-btn:hover{background:#bae6fd;}
.np-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;}
.np-overlay.open{display:flex;}
.np-modal{background:#fff;border-radius:22px;padding:26px 28px;width:100%;max-width:440px;box-shadow:0 24px 80px rgba(0,0,0,.25);position:relative;}
label{display:block;font-size:13.5px;font-weight:700;color:#374151;margin-bottom:5px;}
select,textarea{width:100%;padding:9px 12px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:15px;font-family:inherit;outline:none;box-sizing:border-box;}
select:focus,textarea:focus{border-color:#0ea5e9;}
textarea{resize:vertical;min-height:85px;}
.mb{margin-bottom:13px;}

.student-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 20px;
}
.back-link {
  font-size: 15px;
  color:#0369a1;
  font-weight: 700;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-bottom: 6px;
}
.student-title {
  font-size: 24px;
  font-weight: 900;
  color: #111111;
  margin: 0;
}
.header-notify-btn {
  padding: 9px 16px;
  font-size: 14px;
}

@media (max-width: 860px) {
  .sg {
    grid-template-columns: 1fr !important;
  }
}

@media (max-width: 768px) {
  .wrapper,
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 0 !important;
  }
  .page-container {
    padding: 0 !important;
  }
  .pg {
    padding: 16px 12px 40px;
  }
  .card-body {
    padding: 16px 14px !important;
  }
  
  .student-header {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  .header-notify-btn {
    width: 100%;
    justify-content: center;
    padding: 10px !important;
  }

  /* Desktop elements hidden, mobile shown */
  .records-desktop, .notif-desktop {
    display: none;
  }
  .records-mobile, .notif-mobile {
    display: block;
    padding: 8px 14px;
  }

  /* Mobile items spacing and borders */
  .record-mobile-item, .notif-mobile-item {
    background: #fafafa;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 12px;
    margin-bottom: 10px;
  }
  .record-mobile-item:last-child, .notif-mobile-item:last-child {
    margin-bottom: 0;
  }
  .record-mobile-hd, .notif-mobile-hd {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
  }
  .record-mobile-date, .notif-mobile-date {
    font-size: 15px;
    font-weight: 700;
    color: #111111;
  }
  .record-mobile-details, .notif-mobile-details {
    font-size: 14px;
    color: #000;
    margin-bottom: 6px;
    background: #fff;
    padding: 6px 10px;
    border-radius: 8px;
    border: 1px solid #f1f2f4;
  }
  .record-mobile-details div, .notif-mobile-details div {
    margin-bottom: 2px;
  }
  .record-mobile-details div:last-child, .notif-mobile-details div:last-child {
    margin-bottom: 0;
  }
  .record-mobile-note, .notif-mobile-msg {
    font-size: 13.5px;
    color: #8b92a0;
    background: #fff;
    padding: 8px 10px;
    border-radius: 8px;
    border: 1px solid #f1f2f4;
    word-break: break-word;
    margin-top: 6px;
  }
  .record-mobile-action {
    margin-top: 8px;
    display: flex;
  }
  .record-mobile-action button {
    flex: 1;
    justify-content: center;
    padding: 8px !important;
  }
}

@media (min-width: 641px) {
  .records-desktop, .notif-desktop {
    display: block;
  }
  .records-mobile, .notif-mobile {
    display: none;
  }
}
</style>

<div class="pg">
  <div class="student-header">
    <div>
      <a href="<?= base_url('admin/absence-tracker') ?>" class="back-link">
        <i class="ri-arrow-left-line"></i> Absence Tracker
      </a>
      <h2 class="student-title"><?= esc($student['student_name']) ?></h2>
    </div>
    <button class="notify-btn header-notify-btn"
            onclick="openNotify(<?= $student['id'] ?>,null,'<?= date('Y-m-d') ?>','<?= esc($student['student_name']) ?>','<?= esc($student['parent_name']??'') ?>')">
      <i class="ri-notification-line"></i> Notify Parent
    </button>
  </div>

  <?php if(session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;display:flex;align-items:center;gap:6px;">
      <i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:280px 1fr;gap:18px;" class="sg">

    <!-- Left: student card -->
    <div>
      <div class="ds-card">
        <div class="card-body" style="padding:20px;text-align:center;">
          <?php $av=$student['avatar']??''; ?>
          <div style="width:72px;height:72px;border-radius:50%;margin:0 auto 12px;overflow:hidden;border:3px solid #e0f2fe;background:linear-gradient(135deg,#e0f2fe,#7dd3fc);display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:900;color:#0369a1;">
            <?php if($av && file_exists(FCPATH.$av)): ?><img src="<?= base_url($av) ?>" style="object-fit:cover;width:100%;height:100%;" alt="">
            <?php else: ?><?= strtoupper(substr($student['student_name'],0,1)) ?><?php endif; ?>
          </div>
          <h4 style="font-size:18px;font-weight:800;color:#111111;margin:0 0 4px;"><?= esc($student['student_name']) ?></h4>
          <?php if(!empty($student['uid'])): ?>
            <span style="background:#e0f2fe;color:#0369a1;border-radius:8px;padding:2px 10px;font-size:13px;font-weight:700;"><?= esc($student['uid']) ?></span>
          <?php endif; ?>
        </div>
        <div style="border-top:1px solid #f1f2f4;padding:14px 18px;">
          <div style="font-size:13px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.7px;margin-bottom:10px;">Parent / Guardian</div>
          <?php foreach([
            ['ri-user-line','#0ea5e9',$student['parent_name']??'—'],
            ['ri-phone-line','#059669',$student['parent_phone']??'—'],
            ['ri-mail-line','#d97706',$student['parent_email']??'—'],
          ] as [$icon,$color,$val]): ?>
          <div style="display:flex;align-items:center;gap:8px;font-size:14px;color:#374151;margin-bottom:8px;">
            <i class="<?= $icon ?>" style="color:<?= $color ?>;flex-shrink:0;"></i>
            <span style="word-break:break-word;"><?= esc($val) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Right: absence log + notification log -->
    <div>
      <!-- Absence history -->
      <div class="ds-card">
        <div class="ds-card-hd">
          <i class="ri-calendar-close-line" style="color:#ef4444;"></i>
          <h6 class="card-hd-title">Absence & Late Records</h6>
          <span style="margin-left:auto;font-size:14px;color:#000;"><?= count($absences) ?> record<?= count($absences)!=1?'s':'' ?></span>
        </div>
        <?php if(empty($absences)): ?>
          <div style="padding:32px;text-align:center;color:#000;font-size:15px;">
            <i class="ri-checkbox-circle-line" style="font-size:30px;color:#10b981;display:block;margin-bottom:8px;"></i>
            No absences on record.
          </div>
        <?php else: ?>
        
        <!-- Desktop Table -->
        <div class="records-desktop" style="overflow-x:auto;">
          <table>
            <thead>
              <tr>
                <th>Date</th><th>Class</th><th>Teacher</th><th>Status</th><th>Note</th><th>Notified</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($absences as $a): ?>
              <tr>
                <td style="font-weight:700;color:#111111;white-space:nowrap;"><?= date('d M Y', strtotime($a['attended_date'])) ?></td>
                <td style="font-size:14px;"><?= esc($a['class_name']??'—') ?></td>
                <td style="font-size:13px;color:#000;"><?= esc($a['teacher_name']??'—') ?></td>
                <td><span class="ds-badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
                <td style="font-size:13px;color:#000;"><?= esc($a['note']??'—') ?></td>
                <td>
                  <?php if(!empty($a['notified_at'])): ?>
                    <span class="ds-badge-notified"><i class="ri-check-line"></i> <?= date('d M', strtotime($a['notified_at'])) ?></span>
                  <?php else: ?>
                    <button class="notify-btn" style="padding:3px 8px;"
                            onclick="openNotify(<?= $student['id'] ?>,<?= (int)($a['class_id']??0) ?>,'<?= $a['attended_date'] ?>','<?= esc($student['student_name']) ?>','<?= esc($student['parent_name']??'') ?>')">
                      <i class="ri-notification-line"></i> Notify
                    </button>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        
        <!-- Mobile List -->
        <div class="records-mobile">
          <?php foreach($absences as $a): ?>
          <div class="record-mobile-item">
            <div class="record-mobile-hd">
              <span class="record-mobile-date"><?= date('d M Y', strtotime($a['attended_date'])) ?></span>
              <span class="ds-badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span>
            </div>
            
            <div class="record-mobile-details">
              <div><strong>Class:</strong> <?= esc($a['class_name']??'—') ?></div>
              <div><strong>Teacher:</strong> <?= esc($a['teacher_name']??'—') ?></div>
            </div>
            
            <?php if(!empty($a['note'])): ?>
              <div class="record-mobile-note">
                <strong>Note:</strong> <?= esc($a['note']) ?>
              </div>
            <?php endif; ?>
            
            <div class="record-mobile-action">
              <?php if(!empty($a['notified_at'])): ?>
                <span class="ds-badge-notified" style="width:100%;justify-content:center;display:flex;align-items:center;gap:4px;padding:8px;">
                  <i class="ri-check-line"></i> Notified <?= date('d M', strtotime($a['notified_at'])) ?>
                </span>
              <?php else: ?>
                <button class="notify-btn"
                        onclick="openNotify(<?= $student['id'] ?>,<?= (int)($a['class_id']??0) ?>,'<?= $a['attended_date'] ?>','<?= esc($student['student_name']) ?>','<?= esc($student['parent_name']??'') ?>')">
                  <i class="ri-notification-line"></i> Send Notification
                </button>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <?php endif; ?>
      </div>

      <!-- Notification log -->
      <?php if(!empty($notifLog)): ?>
      <div class="ds-card">
        <div class="ds-card-hd">
          <i class="ri-notification-line" style="color:#0369a1;"></i>
          <h6 class="card-hd-title">Notification History</h6>
        </div>
        
        <!-- Desktop Table -->
        <div class="notif-desktop" style="overflow-x:auto;">
          <table>
            <thead><tr><th>Date</th><th>Method</th><th>Class</th><th>By</th><th>Message</th></tr></thead>
            <tbody>
              <?php foreach($notifLog as $n): ?>
              <tr>
                <td style="white-space:nowrap;font-weight:700;color:#111111;"><?= date('d M Y H:i', strtotime($n['notified_at'])) ?></td>
                <td><span style="background:#e0f2fe;color:#0369a1;border-radius:6px;padding:2px 8px;font-size:12.5px;font-weight:700;"><?= ucfirst($n['method']) ?></span></td>
                <td style="font-size:14px;color:#000;"><?= esc($n['class_name']??'—') ?></td>
                <td style="font-size:14px;color:#000;"><?= esc($n['notified_by_name']??'—') ?></td>
                <td style="font-size:13px;color:#000;max-width:200px;word-break:break-word;"><?= esc(mb_substr($n['message']??'',0,80)) ?><?= strlen($n['message']??'')>80?'…':'' ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        
        <!-- Mobile List -->
        <div class="notif-mobile">
          <?php foreach($notifLog as $n): ?>
          <div class="notif-mobile-item">
            <div class="notif-mobile-hd">
              <span class="notif-mobile-date"><?= date('d M Y H:i', strtotime($n['notified_at'])) ?></span>
              <span style="background:#e0f2fe;color:#0369a1;border-radius:6px;padding:2px 8px;font-size:12.5px;font-weight:700;"><?= ucfirst($n['method']) ?></span>
            </div>
            
            <div class="notif-mobile-details">
              <div><strong>Class:</strong> <?= esc($n['class_name']??'—') ?></div>
              <div><strong>Logged By:</strong> <?= esc($n['notified_by_name']??'—') ?></div>
            </div>
            
            <?php if(!empty($n['message'])): ?>
              <div class="notif-mobile-msg">
                <?= esc($n['message']) ?>
              </div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>

      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="np-overlay" id="notify-overlay">
  <div class="np-modal">
    <button onclick="document.getElementById('notify-overlay').classList.remove('open')"
            style="position:absolute;top:14px;right:16px;background:none;border:none;font-size:24px;color:#000;cursor:pointer;">&times;</button>
    <h3 style="font-size:19px;font-weight:900;color:#111111;margin:0 0 16px;"><i class="ri-notification-line" style="color:#0369a1;"></i> Notify Parent</h3>
    <form method="POST" action="<?= base_url('admin/absence-tracker/notify') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="student_id"   id="notify-student-id">
      <input type="hidden" name="class_id"      id="notify-class-id">
      <input type="hidden" name="absence_date"  id="notify-date">
      <div class="mb">
        <label>Method</label>
        <select name="method" id="notify-method" onchange="updateTemplate()">
          <option value="manual">Manual (call / in-person)</option>
          <option value="whatsapp">WhatsApp</option>
          <option value="sms">SMS</option>
          <option value="email">Email</option>
        </select>
      </div>
      <div class="mb">
        <label>Message</label>
        <textarea name="message" id="notify-message"></textarea>
      </div>
      <button type="submit" style="width:100%;padding:11px;background:var(--accent-grad);color:#fff;border:none;border-radius:11px;font-size:16px;font-weight:800;cursor:pointer;">
        <i class="ri-save-line"></i> Log Notification
      </button>
    </form>
  </div>
</div>

<script>
const _sName = '<?= esc($student["student_name"]) ?>';
function openNotify(sid,cid,date,sname,pname){
  document.getElementById('notify-student-id').value = sid;
  document.getElementById('notify-class-id').value   = cid||'';
  document.getElementById('notify-date').value        = date;
  updateTemplate();
  document.getElementById('notify-overlay').classList.add('open');
}
function updateTemplate(){
  const m = document.getElementById('notify-method').value;
  const d = document.getElementById('notify-date').value;
  const dStr = d ? new Date(d).toLocaleDateString('en-IN',{day:'numeric',month:'short',year:'numeric'}) : '';
  const t = {
    manual:   `Spoke with parent of ${_sName} regarding absence on ${dStr}.`,
    whatsapp: `Dear Parent, we noticed ${_sName} was absent on ${dStr}. Please ensure regular attendance. – School Admin`,
    sms:      `Dear Parent, ${_sName} was absent on ${dStr}. Contact school for details.`,
    email:    `Dear Parent,\n\nWe are writing to inform you that ${_sName} was absent on ${dStr}.\n\nPlease ensure regular attendance.\n\nRegards,\nSchool Admin`,
  };
  document.getElementById('notify-message').value = t[m]||'';
}
document.getElementById('notify-overlay').addEventListener('click',function(e){if(e.target===this)this.classList.remove('open');});
</script>
<?= $this->endSection() ?>

