<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;color:var(--text-primary);}
.pg-head h2{font-size:25px;font-weight:900;margin:0 0 3px;}
.pg-head p{font-size:15px;color:var(--text-secondary);margin:0 0 18px;}
.wrap{max-width:860px;margin:0 auto;}
/* stepper */
.steps{display:flex;align-items:center;gap:4px;margin-bottom:20px;overflow-x:auto;padding-bottom:4px;}
.step{display:flex;align-items:center;gap:8px;flex:0 0 auto;}
.step .dot{width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14.5px;font-weight:900;background:var(--bg-card-2);color:var(--text-secondary);border:2px solid var(--border-2);}
.step.on .dot{background:var(--accent-grad);color:#fff;border-color:transparent;}
.step.done .dot{background:var(--bg-success);color:var(--text-success);border-color:transparent;}
.step .lbl{font-size:13.5px;font-weight:800;color:var(--text-secondary);white-space:nowrap;}
.step.on .lbl{color:var(--accent-text);}
.step .bar{width:22px;height:2px;background:var(--border-2);}
.step.skip{opacity:.4;}
/* V5.8.100 phones: dots joined by flexible lines; only the current step shows its name */
@media(max-width:600px){.steps{overflow:visible;gap:2px;}.step:not(.on) .lbl{display:none;}.steps .step:has(.bar){flex:1 1 auto;min-width:10px;}.step .bar{width:100%;}}

.card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:18px;box-shadow:var(--shadow-card);padding:22px 24px;}
.card h3{font-size:18px;font-weight:900;margin:0 0 4px;}
.card .sub{font-size:14.5px;color:var(--text-secondary);margin:0 0 18px;}
.panel{display:none;} .panel.on{display:block;}

.opt-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;}
.opt{border:2px solid var(--border-2);border-radius:14px;padding:14px;cursor:pointer;transition:.12s;background:var(--bg-card);text-align:center;}
.opt:hover{border-color:#7dd3fc;}
.opt.sel{border-color:#0ea5e9;background:var(--bg-hover);}
.opt i{font-size:24px;color:#0369a1;}
.opt .t{font-size:15px;font-weight:800;margin-top:6px;}
.opt .d{font-size:12.5px;color:var(--text-secondary);margin-top:3px;line-height:1.4;}

.list{display:flex;flex-direction:column;gap:8px;max-height:340px;overflow-y:auto;}
.row{display:flex;align-items:center;gap:11px;padding:11px 13px;border:1.5px solid var(--border-2);border-radius:12px;cursor:pointer;transition:.12s;}
.row:hover{background:var(--bg-hover);}
.row.sel{border-color:#0ea5e9;background:var(--bg-hover);}
.row .rc{width:20px;height:20px;flex:0 0 auto;border-radius:6px;border:2px solid var(--border-field);display:flex;align-items:center;justify-content:center;color:#fff;}
.row.sel .rc{background:#0284c7;border-color:#0ea5e9;}
.row .rc i{font-size:15px;opacity:0;} .row.sel .rc i{opacity:1;}
.row .av{width:34px;height:34px;border-radius:9px;background:linear-gradient(135deg,#e0f2fe,#7dd3fc);color:#0369a1;display:flex;align-items:center;justify-content:center;font-weight:800;flex:0 0 auto;overflow:hidden;}
.row .av img{width:100%;height:100%;object-fit:cover;}
.row .m{flex:1;min-width:0;}
.row .n{font-size:15.5px;font-weight:800;}
.row .s{font-size:13px;color:var(--text-secondary);}
.badge{font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;border-radius:20px;padding:2px 8px;}
.b-active{background:var(--bg-success);color:var(--text-success);}
.b-upcoming{background:var(--ic-purple);color:var(--accent-text);}
.b-completed{background:var(--bg-info);color:var(--text-info);}
.b-archived{background:var(--bg-card-2);color:var(--text-secondary);}

.selbar{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;}
.mini{display:inline-flex;align-items:center;gap:5px;background:var(--bg-card-2);border:1px solid var(--border-2);border-radius:9px;padding:6px 11px;font-size:14px;font-weight:800;cursor:pointer;color:var(--text-body);}
.mini.on{background:var(--ic-purple);color:var(--accent-text);border-color:transparent;}

.summary{background:var(--bg-card-2);border-radius:14px;padding:16px;margin-bottom:14px;}
.summary .r{display:flex;justify-content:space-between;padding:6px 0;font-size:15px;border-bottom:1px solid var(--border-2);}
.summary .r:last-child{border-bottom:none;}
.summary .r .k{color:var(--text-secondary);font-weight:700;}
.summary .r .v{font-weight:800;}
.warn{background:var(--bg-warning);color:var(--text-warning);border-radius:12px;padding:12px 14px;font-size:14.5px;font-weight:700;margin-bottom:12px;display:flex;gap:8px;align-items:flex-start;}
.err{background:var(--bg-danger);color:var(--text-danger);border-radius:12px;padding:12px 14px;font-size:14.5px;font-weight:700;margin-bottom:12px;}
.chk{display:flex;align-items:center;gap:9px;background:var(--bg-warning);border-radius:11px;padding:11px 13px;margin-bottom:12px;}
.chk input{width:auto;}

.prev-row{display:flex;align-items:center;gap:9px;padding:8px 11px;border-radius:9px;font-size:14.5px;}
.prev-ok{background:var(--bg-success);color:var(--text-success);}
.prev-skip{background:var(--bg-card-2);color:var(--text-secondary);}

.nav{display:flex;justify-content:space-between;gap:10px;margin-top:20px;}
.btn{display:inline-flex;align-items:center;gap:7px;border-radius:12px;padding:11px 20px;font-size:15.5px;font-weight:800;cursor:pointer;border:none;text-decoration:none;transition:.15s;}
.btn.grad{background:var(--accent-grad);color:#fff;box-shadow:0 6px 16px rgba(17,17,17,.28);}
.btn.grad:disabled{opacity:.5;cursor:not-allowed;box-shadow:none;}
.btn.ghost{background:var(--bg-card);color:var(--text-body);border:1px solid var(--border-3);}
.hidden{display:none!important;}
.result-ic{width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:36px;margin:0 auto 14px;}
.rstat{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:16px 0;}
.rstat .b{background:var(--bg-card-2);border-radius:12px;padding:14px;text-align:center;}
.rstat .b .n{font-size:28px;font-weight:900;} .rstat .b .t{font-size:13px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;}
@media(max-width:640px){.opt-grid{grid-template-columns:1fr 1fr;}.card{padding:18px 16px;}}
</style>

<div class="pg">
  <div class="pg-head">
    <h2>Student Promotion</h2>
    <p>Move students into a new semester or class — history stays with the old enrollment.</p>
  </div>

  <div class="wrap">
    <div class="steps" id="stepper"></div>

    <div class="card">
      <!-- Step 1: Action -->
      <div class="panel on" data-step="action">
        <h3>What would you like to do?</h3>
        <p class="sub">Promote or transfer creates a new enrollment. Graduate, archive and drop simply close the current one.</p>
        <div class="opt-grid" id="actionGrid">
          <div class="opt sel" data-action="promote"><i class="ri-arrow-up-circle-line"></i><div class="t">Promote</div><div class="d">Move up to a new class</div></div>
          <div class="opt" data-action="transfer"><i class="ri-swap-line"></i><div class="t">Transfer</div><div class="d">Sideways to another class</div></div>
          <div class="opt" data-action="graduate"><i class="ri-graduation-cap-line"></i><div class="t">Graduate</div><div class="d">Completed the programme</div></div>
          <div class="opt" data-action="archive"><i class="ri-archive-line"></i><div class="t">Archive</div><div class="d">Close the enrollment</div></div>
          <div class="opt" data-action="drop"><i class="ri-user-unfollow-line"></i><div class="t">Drop</div><div class="d">Student left</div></div>
        </div>
      </div>

      <!-- Step 2: Source Semester -->
      <div class="panel" data-step="srcSem">
        <h3>Select the source semester</h3>
        <p class="sub">The term the students are currently in.</p>
        <div class="list" id="srcSemList"></div>
      </div>

      <!-- Step 3: Source Class -->
      <div class="panel" data-step="srcCls">
        <h3>Select the source class</h3>
        <p class="sub">Students currently enrolled here.</p>
        <div class="list" id="srcClsList"></div>
      </div>

      <!-- Step 4: Target Semester -->
      <div class="panel" data-step="tgtSem">
        <h3>Select the target semester</h3>
        <p class="sub">Only active or upcoming semesters can receive students.</p>
        <div class="list" id="tgtSemList"></div>
      </div>

      <!-- Step 5: Target Class -->
      <div class="panel" data-step="tgtCls">
        <h3>Select the target class</h3>
        <p class="sub">Where the students will be enrolled.</p>
        <div class="list" id="tgtClsList"></div>
      </div>

      <!-- Step 6: Students -->
      <div class="panel" data-step="students">
        <h3>Select students</h3>
        <p class="sub">Choose who to <span id="actLabel">promote</span>.</p>
        <div class="selbar">
          <span class="mini" data-method="individual"><i class="ri-user-line"></i> Individual</span>
          <span class="mini on" data-method="selected"><i class="ri-checkbox-multiple-line"></i> Selected</span>
          <span class="mini" data-method="all"><i class="ri-group-line"></i> Entire Class</span>
          <span style="margin-left:auto;font-size:14px;font-weight:800;color:var(--text-secondary);"><span id="selCount">0</span> selected</span>
        </div>
        <div class="list" id="studentList"></div>
      </div>

      <!-- Step 7: Review + Confirm -->
      <div class="panel" data-step="review">
        <h3>Review &amp; confirm</h3>
        <p class="sub">Check the summary, then confirm the promotion.</p>
        <div id="reviewBody"><div style="text-align:center;padding:20px;color:var(--text-secondary);">Loading preview…</div></div>
      </div>

      <!-- Done -->
      <div class="panel" data-step="done">
        <div id="doneBody"></div>
      </div>

      <div class="nav" id="navBar">
        <button class="btn ghost" id="backBtn"><i class="ri-arrow-left-line"></i> Back</button>
        <button class="btn grad" id="nextBtn">Next <i class="ri-arrow-right-line"></i></button>
      </div>
    </div>
  </div>
</div>

<script>
const SEMS = <?= json_encode($semesters) ?>;
const CLASSES = <?= json_encode($classes) ?>;
const CAN_OVERRIDE = <?= $canOverride ? 'true' : 'false' ?>;
const URL = {
  students: '<?= base_url('admin/promotions/students') ?>',
  preview:  '<?= base_url('admin/promotions/preview') ?>',
  execute:  '<?= base_url('admin/promotions/execute') ?>',
  history:  '<?= base_url('admin/promotions/history') ?>',
};
const CSRF = { name: '<?= csrf_token() ?>', hash: '<?= csrf_hash() ?>' };

const state = { action:'promote', srcSem:null, srcCls:null, tgtSem:null, tgtCls:null,
  students:[], method:'selected', roster:[], override:false };

const needsTarget = () => state.action === 'promote' || state.action === 'transfer';
// Ordered flow of panels; target steps are skipped for terminal actions.
function flow(){
  const base = ['action','srcSem','srcCls'];
  if (needsTarget()) base.push('tgtSem','tgtCls');
  base.push('students','review');
  return base;
}
let stepIx = 0;

const STEP_LABELS = {action:'Action',srcSem:'Source Semester',srcCls:'Source Class',tgtSem:'Target Semester',tgtCls:'Target Class',students:'Students',review:'Review'};
const lifeBadge = l => `<span class="badge b-${l}">${l}</span>`;
const esc = s => String(s==null?'':s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));

function renderStepper(){
  const f = flow();
  document.getElementById('stepper').innerHTML = f.map((s,i)=>{
    const cls = i===stepIx?'on':(i<stepIx?'done':'');
    return `<div class="step ${cls}"><span class="dot">${i<stepIx?'<i class="ri-check-line"></i>':(i+1)}</span><span class="lbl">${STEP_LABELS[s]}</span></div>`+
      (i<f.length-1?'<div class="step"><span class="bar"></span></div>':'');
  }).join('');
}
function showStep(){
  const f = flow(); const cur = f[stepIx];
  document.querySelectorAll('.panel').forEach(p=>p.classList.toggle('on', p.dataset.step===cur));
  document.getElementById('backBtn').style.visibility = stepIx===0?'hidden':'visible';
  const next = document.getElementById('nextBtn');
  next.innerHTML = cur==='review' ? '<i class="ri-check-double-line"></i> Confirm Promotion' : 'Next <i class="ri-arrow-right-line"></i>';
  renderStepper();
  if (cur==='srcSem') renderSemList('srcSemList', SEMS, 'srcSem', false);
  if (cur==='srcCls') renderClsList('srcClsList', state.srcSem, 'srcCls', false);
  if (cur==='tgtSem') renderSemList('tgtSemList', SEMS.filter(s=>s.lifecycle==='active'||s.lifecycle==='upcoming'), 'tgtSem', true);
  if (cur==='tgtCls') renderClsList('tgtClsList', state.tgtSem, 'tgtCls', true);
  if (cur==='students') loadStudents();
  if (cur==='review') loadPreview();
  validate();
}

function renderSemList(elId, list, key, targetMode){
  const el = document.getElementById(elId);
  if (!list.length){ el.innerHTML = `<div class="prev-skip prev-row">No eligible semesters.</div>`; return; }
  el.innerHTML = list.map(s=>{
    const sel = state[key]===s.id ? 'sel':'';
    return `<div class="row ${sel}" data-id="${s.id}" onclick="pick('${key}',${s.id})">
      <div class="rc"><i class="ri-check-line"></i></div>
      <div class="av"><i class="ri-calendar-2-line"></i></div>
      <div class="m"><div class="n">${esc(s.name)}</div><div class="s">${esc(s.location||'No location')} · ${esc(s.year)}</div></div>
      ${lifeBadge(s.lifecycle)}</div>`;
  }).join('');
}
function renderClsList(elId, semId, key, targetMode){
  const el = document.getElementById(elId);
  let list = CLASSES.filter(c=>c.semester_id===semId);
  if (targetMode) list = list.filter(c=>c.status==='active' && !c.archived && c.id!==state.srcCls);
  if (!list.length){ el.innerHTML = `<div class="prev-skip prev-row">No ${targetMode?'eligible target':''} classes in this semester.</div>`; return; }
  el.innerHTML = list.map(c=>{
    const sel = state[key]===c.id ? 'sel':'';
    const capTxt = c.capacity>0 ? `${c.active_count}/${c.capacity}` : `${c.active_count} enrolled`;
    return `<div class="row ${sel}" data-id="${c.id}" onclick="pick('${key}',${c.id})">
      <div class="rc"><i class="ri-check-line"></i></div>
      <div class="av"><i class="ri-book-open-line"></i></div>
      <div class="m"><div class="n">${esc(c.name)}</div><div class="s">${esc(c.teacher||'No teacher')} · ${capTxt}</div></div>
      ${c.status!=='active'?'<span class="badge b-archived">'+c.status+'</span>':''}</div>`;
  }).join('');
}
function pick(key, id){
  state[key]=id;
  if (key==='srcSem'){ state.srcCls=null; }
  if (key==='tgtSem'){ state.tgtCls=null; }
  if (key==='srcCls'){ state.students=[]; }
  showStep();
}

function loadStudents(){
  document.getElementById('actLabel').textContent = state.action;
  const el = document.getElementById('studentList');
  el.innerHTML = `<div class="prev-row prev-skip">Loading students…</div>`;
  fetch(URL.students+'?class_id='+state.srcCls).then(r=>r.json()).then(d=>{
    state.roster = d.students||[];
    if (!state.roster.length){ el.innerHTML = `<div class="prev-row prev-skip">No active students in this class.</div>`; renderStudents(); return; }
    renderStudents();
  });
}
function renderStudents(){
  const el = document.getElementById('studentList');
  if (!state.roster.length) return;
  el.innerHTML = state.roster.map(s=>{
    const sel = state.students.includes(s.student_id)?'sel':'';
    const initials = (s.name||'?').split(' ').map(x=>x[0]).slice(0,2).join('').toUpperCase();
    return `<div class="row ${sel}" onclick="toggleStudent(${s.student_id})">
      <div class="rc"><i class="ri-check-line"></i></div>
      <div class="av">${s.avatar?`<img src="<?= base_url() ?>${esc(s.avatar)}">`:esc(initials)}</div>
      <div class="m"><div class="n">${esc(s.name)}</div><div class="s">${esc(s.uid||'')}</div></div></div>`;
  }).join('');
  document.getElementById('selCount').textContent = state.students.length;
  validate();
}
function toggleStudent(id){
  if (state.method==='individual'){ state.students = state.students.includes(id)?[]:[id]; }
  else { const i=state.students.indexOf(id); if(i>=0) state.students.splice(i,1); else state.students.push(id); }
  renderStudents();
}
document.querySelectorAll('.mini[data-method]').forEach(m=>m.onclick=()=>{
  document.querySelectorAll('.mini[data-method]').forEach(x=>x.classList.remove('on'));
  m.classList.add('on'); state.method=m.dataset.method;
  if (state.method==='all') state.students = state.roster.map(s=>s.student_id);
  else if (state.method==='individual') state.students = state.students.slice(0,1);
  renderStudents();
});

document.querySelectorAll('#actionGrid .opt').forEach(o=>o.onclick=()=>{
  document.querySelectorAll('#actionGrid .opt').forEach(x=>x.classList.remove('sel'));
  o.classList.add('sel'); state.action=o.dataset.action;
  state.tgtSem=null; state.tgtCls=null;
});

function labelName(list, id){ const x=list.find(i=>i.id===id); return x?x.name:''; }
function loadPreview(){
  const body = document.getElementById('reviewBody');
  body.innerHTML = `<div style="text-align:center;padding:20px;color:var(--text-secondary);">Validating…</div>`;
  post(URL.preview, payload()).then(d=>{
    if (!d.ok){ body.innerHTML = `<div class="err"><i class="ri-error-warning-line"></i> ${esc(d.error)}</div>`; state.canConfirm=false; validate(); return; }
    const okRows = d.rows.filter(r=>r.result==='ok');
    const skipRows = d.rows.filter(r=>r.result==='skip');
    let html = `<div class="summary">
      <div class="r"><span class="k">Action</span><span class="v" style="text-transform:capitalize;">${esc(state.action)}</span></div>
      <div class="r"><span class="k">Source</span><span class="v">${esc(labelName(SEMS,state.srcSem))} · ${esc(labelName(CLASSES,state.srcCls))}</span></div>`;
    if (needsTarget()) html += `<div class="r"><span class="k">Target</span><span class="v">${esc(labelName(SEMS,state.tgtSem))} · ${esc(labelName(CLASSES,state.tgtCls))}</span></div>`;
    html += `<div class="r"><span class="k">Students selected</span><span class="v">${d.rows.length}</span></div>
      <div class="r"><span class="k">Will ${esc(state.action)}</span><span class="v" style="color:#059669;">${okRows.length}</span></div>
      <div class="r"><span class="k">Will skip</span><span class="v" style="color:var(--text-secondary);">${skipRows.length}</span></div>`;
    if (needsTarget() && d.capacity && d.capacity.capacity>0)
      html += `<div class="r"><span class="k">Target capacity</span><span class="v" style="color:${d.capacity.over?'#dc2626':'inherit'};">${d.capacity.after} / ${d.capacity.capacity}</span></div>`;
    html += `</div>`;
    (d.warnings||[]).forEach(w=> html += `<div class="warn"><i class="ri-alert-line"></i> ${esc(w)}</div>`);
    if (d.capacity && d.capacity.over){
      state.overCap = true;
      if (CAN_OVERRIDE) html += `<label class="chk"><input type="checkbox" id="ovr"> <span>Override capacity and promote anyway (authorised).</span></label>`;
      else html += `<div class="err">Target class is over capacity. Ask a school administrator to override.</div>`;
    } else state.overCap=false;
    skipRows.forEach(r=> html += `<div class="prev-row prev-skip"><i class="ri-information-line"></i> ${esc(r.name)} — ${esc(r.reason)}</div>`);
    body.innerHTML = html;
    const ovr = document.getElementById('ovr'); if (ovr) ovr.onchange=()=>{ state.override=ovr.checked; validate(); };
    state.canConfirm = okRows.length>0 && (!d.capacity || !d.capacity.over || (CAN_OVERRIDE));
    validate();
  });
}

function payload(){
  return { action:state.action, student_ids:state.students,
    source_class_id:state.srcCls||0, target_semester_id:state.tgtSem||0, target_class_id:state.tgtCls||0,
    override: !!state.override };
}
function post(url, data){
  return fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':CSRF.hash},body:JSON.stringify(data)}).then(r=>r.json());
}

function validate(){
  const f = flow(); const cur = f[stepIx]; const next = document.getElementById('nextBtn'); let ok=true;
  if (cur==='srcSem') ok = !!state.srcSem;
  if (cur==='srcCls') ok = !!state.srcCls;
  if (cur==='tgtSem') ok = !!state.tgtSem;
  if (cur==='tgtCls') ok = !!state.tgtCls;
  if (cur==='students') ok = state.students.length>0;
  if (cur==='review') ok = !!state.canConfirm && (!state.overCap || !CAN_OVERRIDE || state.override) && (!state.overCap || CAN_OVERRIDE);
  next.disabled = !ok;
}

document.getElementById('backBtn').onclick=()=>{ if(stepIx>0){ stepIx--; showStep(); } };
document.getElementById('nextBtn').onclick=()=>{
  const f = flow(); const cur = f[stepIx];
  if (cur==='review'){ confirmPromotion(); return; }
  if (stepIx < f.length-1){ stepIx++; showStep(); }
};

function confirmPromotion(){
  const next = document.getElementById('nextBtn'); next.disabled=true; next.innerHTML='<i class="ri-loader-4-line"></i> Working…';
  post(URL.execute, payload()).then(d=>{
    if (!d.ok){ alert(d.error||'Promotion failed.'); next.disabled=false; next.innerHTML='<i class="ri-check-double-line"></i> Confirm Promotion'; return; }
    document.getElementById('navBar').classList.add('hidden');
    document.querySelectorAll('.panel').forEach(p=>p.classList.remove('on'));
    document.querySelector('[data-step="done"]').classList.add('on');
    document.getElementById('stepper').classList.add('hidden');
    const ok = d.promoted>0;
    document.getElementById('doneBody').innerHTML = `
      <div class="result-ic" style="background:${ok?'var(--bg-success)':'var(--bg-warning)'};color:${ok?'var(--text-success)':'var(--text-warning)'};">
        <i class="ri-${ok?'check-double-line':'error-warning-line'}"></i></div>
      <h3 style="text-align:center;">Promotion complete</h3>
      <p class="sub" style="text-align:center;">${d.promoted} student(s) ${esc(d.action)}d successfully.</p>
      <div class="rstat">
        <div class="b"><div class="n" style="color:#059669;">${d.promoted}</div><div class="t">Promoted</div></div>
        <div class="b"><div class="n" style="color:var(--text-secondary);">${d.skipped}</div><div class="t">Skipped</div></div>
        <div class="b"><div class="n" style="color:#dc2626;">${d.failed}</div><div class="t">Failed</div></div>
      </div>
      ${(d.warnings||[]).map(w=>`<div class="warn"><i class="ri-alert-line"></i> ${esc(w)}</div>`).join('')}
      ${d.details.filter(x=>x.result!=='ok').map(r=>`<div class="prev-row prev-skip"><i class="ri-information-line"></i> ${esc(r.name)} — ${esc(r.reason)}</div>`).join('')}
      <div class="nav" style="justify-content:center;margin-top:18px;">
        <a class="btn ghost" href="<?= base_url('admin/promotions') ?>"><i class="ri-restart-line"></i> New Promotion</a>
        <a class="btn grad" href="${URL.history}"><i class="ri-history-line"></i> View History</a>
      </div>`;
  }).catch(()=>{ alert('Promotion failed.'); next.disabled=false; next.innerHTML='<i class="ri-check-double-line"></i> Confirm Promotion'; });
}

showStep();
</script>
<?= $this->endSection() ?>
