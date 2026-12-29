<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<style>
.qr{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:#f5f6f8;min-height:100vh;padding:20px 24px 55px;color:#111111;}
.qr h2{font-size:24px;font-weight:900;margin:0 0 2px;}.qr .sub{font-size:14.5px;color:#000;margin-bottom:18px;}
.grid{display:grid;grid-template-columns:1fr 380px;gap:16px;}@media(max-width:920px){.grid{grid-template-columns:1fr;}}
.card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:16px;}
.card-hd{padding:14px 18px;border-bottom:1px solid #f1f2f4;font-size:15.5px;font-weight:800;display:flex;align-items:center;gap:8px;}
.card-bd{padding:16px 18px;}
.fld{margin-bottom:12px;}.fld label{display:block;font-size:13.5px;font-weight:800;color:#000;text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;}
.fld select,.fld input{width:100%;border:1px solid #d9dde3;border-radius:10px;padding:10px 12px;font-size:15px;font-family:inherit;box-sizing:border-box;}
#reader{width:100%;border-radius:12px;overflow:hidden;border:1px solid #e8eaee;}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--accent-grad);color:#fff;border:none;border-radius:10px;padding:11px 16px;font-size:15px;font-weight:800;cursor:pointer;font-family:inherit;}
.btn-ghost{background:#f3f4f6;color:#374151;}
.feed{max-height:430px;overflow:auto;}
.feed .it{display:flex;align-items:center;gap:11px;padding:11px 18px;border-top:1px solid #f5f6f8;}
.feed .av{width:34px;height:34px;border-radius:50%;background:#e0f2fe;color:#0369a1;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;overflow:hidden;flex:0 0 auto;}
.empty{padding:26px;text-align:center;color:#b6bccb;font-size:15px;}
.pill{border-radius:7px;padding:2px 9px;font-size:12.5px;font-weight:800;}
.note{background:#f7f8fa;border:1px solid #f0f1f3;border-radius:10px;padding:10px 12px;font-size:14px;color:#6b7185;}
</style>

<div class="qr">
  <h2>QR Attendance</h2>
  <div class="sub">Pick a class, point the camera at a student's QR code, and they're marked present instantly.</div>

  <div class="grid">
    <div>
      <div class="ds-card">
        <div class="ds-card-hd"><i class="ri-qr-scan-2-line" style="color:#0369a1;"></i> Scanner</div>
        <div class="ds-card-bd">
          <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <div class="fld" style="flex:1;min-width:200px;"><label>Class</label>
              <select id="cls"><option value="">Select a class…</option><?php foreach($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?></select>
            </div>
            <div class="fld" style="width:160px;"><label>Date</label><input type="date" id="dt" value="<?= date('Y-m-d') ?>"></div>
          </div>
          <div id="reader" style="display:none;margin-bottom:12px;"></div>
          <div style="display:flex;gap:8px;margin-bottom:12px;">
            <button class="btn" id="startBtn" onclick="startScan()"><i class="ri-camera-line"></i> Start Camera</button>
            <button class="btn btn-ghost" id="stopBtn" onclick="stopScan()" style="display:none;"><i class="ri-stop-line"></i> Stop</button>
          </div>
          <div class="fld"><label>Or enter code manually</label>
            <div style="display:flex;gap:8px;">
              <input type="text" id="manual" placeholder="Student code (e.g. NATY1234…)" onkeydown="if(event.key==='Enter')manualCheck()">
              <button class="btn" onclick="manualCheck()" style="white-space:nowrap;">Check in</button>
            </div>
          </div>
          <div class="note"><i class="ri-information-line"></i> Camera scanning needs HTTPS or localhost and camera permission. Students find their QR under <b>Student Portal → My QR</b>.</div>
        </div>
      </div>
    </div>

    <div>
      <div class="ds-card">
        <div class="ds-card-hd" style="justify-content:space-between;"><span><i class="ri-checkbox-circle-line" style="color:#059669;"></i> Checked in <span id="count" style="color:#059669;">(0)</span></span></div>
        <div class="feed" id="feed"><div class="ds-empty">No check-ins yet. Scan a student to begin.</div></div>
      </div>
    </div>
  </div>
</div>

<script>
const CHECKIN = '<?= base_url('admin/qr-attendance/checkin') ?>';
let scanner = null, lastText = '', lastTime = 0, count = 0, seen = {};

async function submitCode(code){
  const cls = document.getElementById('cls').value;
  if(!cls){ flash('Select a class first.', false); return; }
  const dt = document.getElementById('dt').value;
  try{
    const body = new URLSearchParams({class_id:cls, date:dt, code:code});
    const r = await fetch(CHECKIN, {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body});
    const j = await r.json();
    addRow(j);
  }catch(e){ flash('Network error.', false); }
}
function addRow(j){
  const feed = document.getElementById('feed');
  if(feed.querySelector('.empty')) feed.innerHTML='';
  if(j.ok && !j.already){ count++; document.getElementById('count').textContent='('+count+')'; }
  const row = document.createElement('div'); row.className='it';
  const col = j.ok ? (j.already?'#d97706':'#059669') : '#ef4444';
  const ic  = j.ok ? (j.already?'ri-information-line':'ri-checkbox-circle-fill') : 'ri-close-circle-fill';
  row.innerHTML = `<div class="av">${j.photo?`<img src="${j.photo}" style="width:100%;height:100%;object-fit:cover;">`:(j.name?j.name.charAt(0).toUpperCase():'?')}</div>
    <div style="flex:1;min-width:0;"><div style="font-weight:700;">${j.name||'Unknown'}</div><div style="font-size:13px;color:${col};">${j.msg}</div></div>
    <i class="${ic}" style="color:${col};font-size:20px;"></i>`;
  feed.prepend(row);
}
function flash(msg, ok){ addRow({ok:ok, name:'', msg:msg}); }

function onScanSuccess(text){
  const now = Date.now();
  if(text===lastText && now-lastTime < 2500) return;  // debounce repeat frames
  lastText = text; lastTime = now;
  submitCode(text.trim());
}
function startScan(){
  if(!document.getElementById('cls').value){ flash('Select a class first.', false); return; }
  const reader = document.getElementById('reader'); reader.style.display='block';
  scanner = new Html5Qrcode('reader');
  scanner.start({facingMode:'environment'}, {fps:10, qrbox:{width:220,height:220}}, onScanSuccess)
    .then(()=>{ document.getElementById('startBtn').style.display='none'; document.getElementById('stopBtn').style.display='inline-flex'; })
    .catch(err=>{ flash('Camera unavailable — use manual entry. ('+err+')', false); reader.style.display='none'; });
}
function stopScan(){ if(scanner){ scanner.stop().then(()=>{ scanner.clear(); document.getElementById('reader').style.display='none'; document.getElementById('startBtn').style.display='inline-flex'; document.getElementById('stopBtn').style.display='none'; }); } }
function manualCheck(){ const v=document.getElementById('manual').value.trim(); if(v){ submitCode(v); document.getElementById('manual').value=''; } }
</script>
<?= $this->endSection() ?>
