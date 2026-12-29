<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
/* ══════════════════════════════════════════════════════════════
   HR Dashboard — Bold Redesign v2
   Palette: Dark Navy bg · Teal primary · Coral accent · Gold
══════════════════════════════════════════════════════════════ */

:root {
  --teal:          #0891b2;
  --teal-light:    #06b6d4;
  --teal-pale:     #cffafe;
  --coral:         #f43f5e;
  --coral-pale:    #ffe4e6;
  --gold:          #f59e0b;
  --gold-pale:     #fef3c7;
  --indigo:        #3b82f6;
  --indigo-pale:   #eff6ff;
  --violet:        #0ea5e9;
  --violet-pale:   #f0f9ff;
  --sky:           #0ea5e9;
  --sky-pale:      #e0f2fe;
  --emerald:       #10b981;
  --emerald-pale:  #d1fae5;

  --bg:            #f4f6fb;
  --bg2:           #eef0f7;
  --card:          #ffffff;
  --border:        #e4e8f0;
  --border-soft:   #f0f3f9;

  --text-h:        #0d1b2a;
  --text-p:        #3d4f61;
  --text-muted:    #8898aa;

  --radius-xs:     8px;
  --radius-sm:     12px;
  --radius:        18px;
  --radius-lg:     24px;

  --shadow-xs:     0 1px 4px rgba(8, 145, 178,.06);
  --shadow-sm:     0 2px 12px rgba(8, 145, 178,.08);
  --shadow:        0 6px 28px rgba(8, 145, 178,.12);
  --shadow-lg:     0 16px 48px rgba(8, 145, 178,.18);
  --shadow-card:   0 2px 16px rgba(13,27,42,.07);
}

* { font-family: 'Inter', system-ui, sans-serif; box-sizing: border-box; margin: 0; padding: 0; }

/* ── ROOT ────────────────────────────────────────────────────── */
.dv2 { background: var(--bg); min-height: 100vh; padding: 22px 26px 40px; }

/* ════════════════════════════════════════════════════════════════
   HERO BANNER
════════════════════════════════════════════════════════════════ */
.hero2 {
  background: linear-gradient(135deg, #0d1b2a 0%, #0f3460 40%, #0891b2 100%);
  border-radius: var(--radius-lg);
  padding: 0;
  margin-bottom: 22px;
  box-shadow: 0 20px 60px rgba(13,27,42,.35);
  overflow: hidden;
  position: relative;
}
.hero2::before {
  content: '';
  position: absolute; top: -120px; right: -80px;
  width: 480px; height: 480px;
  background: radial-gradient(circle, rgba(6, 182, 212,.22) 0%, transparent 65%);
  border-radius: 50%;
  pointer-events: none;
}
.hero2::after {
  content: '';
  position: absolute; bottom: -80px; left: 120px;
  width: 320px; height: 320px;
  background: radial-gradient(circle, rgba(59, 130, 246,.18) 0%, transparent 65%);
  border-radius: 50%;
  pointer-events: none;
}
.hero2-inner {
  position: relative; z-index: 2;
  display: grid;
  grid-template-columns: 1fr auto;
  align-items: center;
  gap: 28px;
  padding: 32px 36px;
}
@media (max-width: 900px) { .hero2-inner { grid-template-columns: 1fr; } }

.hero2-eyebrow {
  display: inline-flex; align-items: center; gap: 6px;
  background: rgba(6, 182, 212,.18); border: 1px solid rgba(6, 182, 212,.35);
  color: #67e8f9; border-radius: 30px;
  padding: 4px 14px; font-size: 13.5px; font-weight: 700;
  letter-spacing: .4px; margin-bottom: 10px;
}
.hero2-title {
  font-size: 28px; font-weight: 900; color: #fff;
  letter-spacing: -.5px; line-height: 1.2; margin-bottom: 6px;
}
.hero2-sub {
  font-size: 15.5px; color: rgba(255,255,255,.6);
  margin-bottom: 18px; font-weight: 400;
}
.hero2-pills { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 22px; }
.hero2-pill {
  display: inline-flex; align-items: center; gap: 6px;
  background: rgba(255,255,255,.09); border: 1px solid rgba(255,255,255,.14);
  color: rgba(255,255,255,.88); border-radius: 30px;
  padding: 5px 13px; font-size: 14px; font-weight: 600;
  backdrop-filter: blur(6px); transition: background .2s;
}
.hero2-pill:hover { background: rgba(255,255,255,.16); }
.pill-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }

.hero2-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.h2-btn {
  display: inline-flex; align-items: center; gap: 7px;
  padding: 9px 18px; border-radius: 10px;
  font-size: 15px; font-weight: 700;
  text-decoration: none; transition: all .2s; border: none; cursor: pointer;
}
.h2-btn-primary {
  background: #06b6d4; color: #fff;
  box-shadow: 0 4px 18px rgba(6, 182, 212,.4);
}
.h2-btn-primary:hover { background: #2b2f36; transform: translateY(-1px); color: #fff; }
.h2-btn-ghost {
  background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18);
  color: rgba(255,255,255,.9);
}
.h2-btn-ghost:hover { background: rgba(255,255,255,.18); color: #fff; }

/* Hero right stat boxes */
.hero2-stats { display: flex; flex-direction: column; gap: 10px; }
.hero2-stat {
  background: rgba(255,255,255,.1); backdrop-filter: blur(14px);
  border: 1px solid rgba(255,255,255,.16); border-radius: 14px;
  padding: 14px 22px; min-width: 170px; text-align: center;
}
.h2s-num { font-size: 32px; font-weight: 900; color: #fff; line-height: 1; }
.h2s-lbl { font-size: 12.5px; font-weight: 700; color: rgba(255,255,255,.55); text-transform: uppercase; letter-spacing: .6px; margin-top: 4px; }

/* ── HERO BOTTOM BAR ─────────────────────────────────────────── */
.hero2-footer {
  background: rgba(0,0,0,.25); border-top: 1px solid rgba(255,255,255,.08);
  padding: 12px 36px;
  display: flex; align-items: center; gap: 28px; flex-wrap: wrap;
  position: relative; z-index: 2;
}
.hf-item {
  display: flex; align-items: center; gap: 8px;
  font-size: 14px; color: rgba(255,255,255,.65); font-weight: 500;
}
.hf-item strong { color: rgba(255,255,255,.9); }
.hf-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
.hf-sep { width: 1px; height: 16px; background: rgba(255,255,255,.12); }

/* ════════════════════════════════════════════════════════════════
   KPI STRIP
════════════════════════════════════════════════════════════════ */
.kpi2-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 14px;
  margin-bottom: 22px;
}
@media (max-width: 1400px) { .kpi2-grid { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 900px)  { .kpi2-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 560px)  { .kpi2-grid { grid-template-columns: 1fr; } }

.kpi2 {
  background: var(--card);
  border-radius: var(--radius);
  padding: 20px 20px 16px;
  border: 1px solid var(--border);
  box-shadow: var(--shadow-card);
  position: relative; overflow: hidden;
  transition: transform .25s ease, box-shadow .25s ease;
  text-decoration: none; display: block;
}
.kpi2:hover { transform: translateY(-4px); box-shadow: var(--shadow); }

/* Left accent strip */
.kpi2::before {
  content: '';
  position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
  border-radius: var(--radius) 0 0 var(--radius);
}
.kpi2.k-teal::before   { background: linear-gradient(180deg, #06b6d4, #0891b2); }
.kpi2.k-coral::before  { background: linear-gradient(180deg, #f43f5e, #e11d48); }
.kpi2.k-indigo::before { background: linear-gradient(180deg, #3b82f6, #2563eb); }
.kpi2.k-gold::before   { background: linear-gradient(180deg, #f59e0b, #d97706); }
.kpi2.k-violet::before { background: linear-gradient(180deg, #0ea5e9, #0ea5e9); }

.kpi2-icon {
  width: 44px; height: 44px; border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  font-size: 22px; flex-shrink: 0; margin-bottom: 14px;
}
.k-teal   .kpi2-icon { background: var(--teal-pale);   color: var(--teal); }
.k-coral  .kpi2-icon { background: var(--coral-pale);  color: var(--coral); }
.k-indigo .kpi2-icon { background: var(--indigo-pale); color: var(--indigo); }
.k-gold   .kpi2-icon { background: var(--gold-pale);   color: var(--gold); }
.k-violet .kpi2-icon { background: var(--violet-pale); color: var(--violet); }

.kpi2-num {
  font-size: 34px; font-weight: 900; line-height: 1;
  letter-spacing: -1.5px;
}
.k-teal   .kpi2-num { color: var(--teal); }
.k-coral  .kpi2-num { color: var(--coral); }
.k-indigo .kpi2-num { color: var(--indigo); }
.k-gold   .kpi2-num { color: var(--gold); }
.k-violet .kpi2-num { color: var(--violet); }

.kpi2-lbl  { font-size: 13px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .5px; margin-top: 4px; }
.kpi2-foot {
  display: flex; align-items: center; gap: 5px;
  margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border-soft);
  font-size: 13.5px; color: var(--text-muted);
}

/* ════════════════════════════════════════════════════════════════
   ALERT STRIP
════════════════════════════════════════════════════════════════ */
.alert2-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 8px;
  margin-bottom: 22px;
}
@media (max-width: 1400px) { .alert2-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 700px)  { .alert2-grid { grid-template-columns: 1fr; } }

.alert2 {
  background: var(--card);
  border-radius: var(--radius);
  padding: 18px 20px;
  display: flex; align-items: center; gap: 14px;
  border: 1px solid var(--border);
  box-shadow: var(--shadow-card);
  text-decoration: none; overflow: hidden; position: relative;
  transition: all .22s ease;
}
.alert2:hover { transform: translateY(-3px); box-shadow: var(--shadow); }

/* Diagonal bg accent */
.alert2::after {
  content: '';
  position: absolute; right: -24px; top: -24px;
  width: 90px; height: 90px; border-radius: 50%;
  opacity: .08;
}
.al2-gold::after   { background: var(--gold);   }
.al2-coral::after  { background: var(--coral);  }
.al2-sky::after    { background: var(--sky);    }
.al2-teal::after   { background: var(--teal);   }

.al2-icon {
  width: 48px; height: 48px; border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 24px; flex-shrink: 0;
}
.al2-gold  .al2-icon { background: var(--gold-pale);   color: var(--gold);  }
.al2-coral .al2-icon { background: var(--coral-pale);  color: var(--coral); }
.al2-sky   .al2-icon { background: var(--sky-pale);    color: var(--sky);   }
.al2-teal  .al2-icon { background: var(--teal-pale);   color: var(--teal);  }

.al2-num   { font-size: 32px; font-weight: 900; line-height: 1; }
.al2-gold  .al2-num { color: var(--gold);  }
.al2-coral .al2-num { color: var(--coral); }
.al2-sky   .al2-num { color: var(--sky);   }
.al2-teal  .al2-num { color: var(--teal);  }
.al2-lbl   { font-size: 13.5px; font-weight: 700; color: var(--text-p); text-transform: uppercase; letter-spacing: .4px; margin-top: 2px; }
.al2-sub   { font-size: 13px; color: var(--text-muted); margin-top: 1px; }

/* ════════════════════════════════════════════════════════════════
   SECTION LABELS
════════════════════════════════════════════════════════════════ */
.sec-lbl {
  font-size: 13px; font-weight: 800; text-transform: uppercase;
  letter-spacing: 1.2px; color: var(--text-muted);
  display: flex; align-items: center; gap: 8px;
  margin-bottom: 14px;
}
.sec-lbl span { flex: 1; height: 1px; background: var(--border); display: block; }

/* ════════════════════════════════════════════════════════════════
   CARD BASE
════════════════════════════════════════════════════════════════ */
.c2 {
  background: var(--card);
  border-radius: var(--radius);
  border: 1px solid var(--border);
  box-shadow: var(--shadow-card);
  overflow: hidden;
}
.c2-head {
  display: flex; align-items: center; justify-content: space-between;
  padding: 16px 20px; border-bottom: 1px solid var(--border-soft);
}
.c2-head h6 {
  font-size: 16px; font-weight: 800; color: var(--text-h); margin: 0;
  letter-spacing: -.2px;
}
.c2-head p { font-size: 14px; color: var(--text-muted); margin: 2px 0 0; }
.c2-body   { padding: 16px 20px; }

.c2-badge {
  display: inline-flex; align-items: center; gap: 5px;
  background: var(--bg); color: var(--text-p);
  border-radius: 20px; padding: 4px 12px;
  font-size: 13px; font-weight: 700; border: 1px solid var(--border);
}

/* Colored card headers */
.ch-teal   { background: linear-gradient(135deg, #0d5494, #06b6d4) }
.ch-coral  { background: linear-gradient(135deg, #e11d48, #f43f5e); }
.ch-gold   { background: linear-gradient(135deg, #d97706, #f59e0b); }
.ch-violet { background: var(--accent-grad); }
.ch-teal h6, .ch-coral h6, .ch-gold h6, .ch-violet h6 { color: #fff; }
.ch-teal p, .ch-coral p, .ch-gold p, .ch-violet p { color: rgba(255,255,255,.7); }

/* ════════════════════════════════════════════════════════════════
   CHART GRIDS
════════════════════════════════════════════════════════════════ */
.cgrid { display: grid; gap: 18px; margin-bottom: 22px; }
.cgrid-7-5  { grid-template-columns: 7fr 5fr; }
.cgrid-6-6  { grid-template-columns: 1fr 1fr; }
.cgrid-5-7  { grid-template-columns: 5fr 7fr; }
@media (max-width: 1200px) {
  .cgrid-7-5, .cgrid-6-6, .cgrid-5-7 { grid-template-columns: 1fr; }
}

/* ════════════════════════════════════════════════════════════════
   PIPELINE TILES
════════════════════════════════════════════════════════════════ */
.pipe2-grid { display: grid; grid-template-columns: repeat(5,1fr); gap: 12px; }
@media (max-width: 900px) { .pipe2-grid { grid-template-columns: repeat(3,1fr); } }
@media (max-width: 600px) { .pipe2-grid { grid-template-columns: repeat(2,1fr); } }

.pipe2-tile {
  background: var(--bg2);
  border-radius: var(--radius-sm);
  padding: 16px;
  border: 1px solid var(--border);
  transition: all .2s;
  text-decoration: none; display: block;
}
.pipe2-tile:hover { background: #fff; transform: translateY(-2px); box-shadow: var(--shadow-sm); }
.p2-num { font-size: 28px; font-weight: 900; line-height: 1; }
.p2-lbl { font-size: 13px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .4px; margin-top: 5px; }
.p2-bar { height: 5px; background: #e8edf5; border-radius: 99px; margin-top: 12px; overflow: hidden; }
.p2-fill { height: 100%; border-radius: 99px; transition: width .8s cubic-bezier(.4,0,.2,1); }
.p2-pct { font-size: 12px; color: var(--text-muted); margin-top: 4px; }

/* ════════════════════════════════════════════════════════════════
   TABLE
════════════════════════════════════════════════════════════════ */
.db2-table { width: 100%; border-collapse: collapse; }
.db2-table thead th {
  background: var(--bg); font-size: 12.5px; font-weight: 800;
  text-transform: uppercase; letter-spacing: .6px; color: var(--text-muted);
  padding: 11px 18px; border-bottom: 1px solid var(--border);
}
.db2-table tbody td {
  padding: 13px 18px; border-bottom: 1px solid var(--border-soft);
  vertical-align: middle; font-size: 15px; color: var(--text-h);
  transition: background .15s;
}
.db2-table tbody tr:last-child td { border-bottom: none; }
.db2-table tbody tr:hover td { background: #f8fafd; }

.emp-av2 {
  width: 34px; height: 34px; border-radius: 50%;
  background: linear-gradient(135deg, var(--teal-pale), #a7f3d0);
  color: var(--teal); display: flex; align-items: center; justify-content: center;
  font-size: 14px; font-weight: 800; flex-shrink: 0;
}

/* ════════════════════════════════════════════════════════════════
   MAIN GRID
════════════════════════════════════════════════════════════════ */
.main2-grid { display: grid; grid-template-columns: 8fr 4fr; gap: 18px; }
@media (max-width: 1200px) { .main2-grid { grid-template-columns: 1fr; } }

/* ════════════════════════════════════════════════════════════════
   SIDEBAR ITEMS
════════════════════════════════════════════════════════════════ */
.sb2-item {
  display: flex; align-items: center; gap: 12px;
  padding: 11px 18px; border-bottom: 1px solid var(--border-soft);
  font-size: 15px; transition: background .15s;
}
.sb2-item:last-child { border-bottom: none; }
.sb2-item:hover { background: var(--bg); }
.sb2-av {
  width: 34px; height: 34px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 14px; font-weight: 800; flex-shrink: 0;
}
.bday2-item {
  display: flex; align-items: center; gap: 12px;
  padding: 11px 18px; border-bottom: 1px solid var(--border-soft);
  transition: background .15s;
}
.bday2-item:hover { background: var(--bg); }
.bday2-item:last-child { border-bottom: none; }
.bday2-item img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 2px solid var(--teal-pale); }

.leave2-item { padding: 11px 18px; border-bottom: 1px solid var(--border-soft); transition: background .15s; }
.leave2-item:hover { background: var(--bg); }
.leave2-item:last-child { border-bottom: none; }
.leave2-name { font-size: 15px; font-weight: 700; color: var(--text-h); }
.leave2-meta { font-size: 13.5px; color: var(--text-muted); margin-top: 2px; }

.login2-item { display: flex; align-items: center; gap: 12px; padding: 11px 18px; border-bottom: 1px solid var(--border-soft); transition: background .15s; }
.login2-item:hover { background: var(--bg); }
.login2-item:last-child { border-bottom: none; }
.login2-name { font-size: 15px; font-weight: 700; color: var(--text-h); }
.login2-time { font-size: 13.5px; color: var(--text-muted); }

/* ════════════════════════════════════════════════════════════════
   BADGES
════════════════════════════════════════════════════════════════ */
.bd2 {
  display: inline-flex; align-items: center; gap: 4px;
  border-radius: 20px; padding: 3px 10px;
  font-size: 13px; font-weight: 700;
}
.bd2-teal   { background: var(--teal-pale);   color: var(--teal);   }
.bd2-coral  { background: var(--coral-pale);  color: #be123c;       }
.bd2-gold   { background: var(--gold-pale);   color: #92400e;       }
.bd2-indigo { background: var(--indigo-pale); color: var(--indigo); }
.bd2-violet { background: var(--violet-pale); color: var(--violet); }

/* ════════════════════════════════════════════════════════════════
   EMPTY STATE
════════════════════════════════════════════════════════════════ */
.db2-empty { text-align: center; padding: 32px 16px; color: var(--text-muted); }
.db2-empty i { font-size: calc(2.6rem + 2px); display: block; margin-bottom: 8px; opacity: .45; }
.db2-empty p { font-size: 14.5px; margin: 0; }

/* ════════════════════════════════════════════════════════════════
   ONLINE PULSE
════════════════════════════════════════════════════════════════ */
@keyframes pulse2 {
  0%,100% { box-shadow: 0 0 0 0 rgba(16,185,129,.45); }
  50%      { box-shadow: 0 0 0 6px rgba(16,185,129,0); }
}
.online2 { width: 8px; height: 8px; border-radius: 50%; background: #10b981; animation: pulse2 2s infinite; flex-shrink: 0; }

/* ════════════════════════════════════════════════════════════════
   VIEW ALL
════════════════════════════════════════════════════════════════ */
.va2 {
  font-size: 14px; font-weight: 700; color: var(--teal);
  text-decoration: none; display: inline-flex; align-items: center; gap: 3px;
  transition: gap .15s;
}
.va2:hover { gap: 6px; color: var(--teal); }

/* ════════════════════════════════════════════════════════════════
   AI INSIGHTS PANEL (sidebar)
════════════════════════════════════════════════════════════════ */
.ai2-card {
  background: linear-gradient(135deg, #0d1b2a 0%, #0f3460 100%);
  border: 1px solid rgba(6, 182, 212,.2);
  border-radius: var(--radius);
  overflow: hidden;
}
.ai2-head {
  padding: 16px 20px; border-bottom: 1px solid rgba(255,255,255,.08);
  display: flex; align-items: center; justify-content: space-between;
}
.ai2-head h6 { font-size: 16px; font-weight: 800; color: #fff; margin: 0; }
.ai2-head p  { font-size: 14px; color: rgba(255,255,255,.5); margin: 2px 0 0; }
.ai2-body    { padding: 16px; display: flex; flex-direction: column; gap: 9px; }
.ai2-chip {
  background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.1);
  border-radius: 10px; padding: 11px 14px;
  font-size: 14.5px; color: rgba(255,255,255,.85);
  display: flex; align-items: flex-start; gap: 8px;
}
.ai2-chip i { flex-shrink: 0; margin-top: 1px; }
.ai2-foot {
  padding: 0 16px 16px;
  display: flex; gap: 8px;
}
.ai2-foot a {
  flex: 1; text-align: center; text-decoration: none;
  border-radius: 8px; padding: 8px; font-size: 14px; font-weight: 700;
  transition: all .2s;
}
.ai2-btn-primary { background: #06b6d4; color: #fff; }
.ai2-btn-primary:hover { background: #2b2f36; color: #fff; }
.ai2-btn-ghost { background: rgba(6, 182, 212,.15); color: #67e8f9; }
.ai2-btn-ghost:hover { background: rgba(6, 182, 212,.25); color: #67e8f9; }

/* ════════════════════════════════════════════════════════════════
   utility
════════════════════════════════════════════════════════════════ */
.mb22 { margin-bottom: 22px; }

/* ════════════════════════════════════════════════════════════════
   MOBILE RESPONSIVE OVERRIDES
   Breakpoints: 992px (md) | 768px (sm) | 576px (xs) | 400px (xxs)
════════════════════════════════════════════════════════════════ */

/* ── Viewport meta safety (prevent horizontal overflow) ─── */
.dv2, .hero2, .kpi2-grid, .alert2-grid, .pipe2-grid, .cgrid, .main2-grid {
  max-width: 100%;
}

/* ── Medium screens (tablets, small laptops ≤ 992px) ─────── */
@media (max-width: 992px) {
  .dv2 { padding: 16px 16px 32px; }
  .hero2-inner { padding: 24px 24px; }
  .hero2-title { font-size: 24px; }
  .kpi2-grid { grid-template-columns: repeat(3, 1fr); gap: 12px; }
  .alert2-grid { grid-template-columns: repeat(3, 1fr); gap: 10px; }
}

/* ── Small tablets & large phones (≤ 768px) ──────────────── */
@media (max-width: 768px) {
  /* Container */
  .dv2 { padding: 12px 12px 24px; }

  /* Hero banner */
  .hero2 { border-radius: var(--radius); margin-bottom: 14px; }
  .hero2-inner {
    padding: 18px 16px;
    gap: 18px;
  }
  .hero2-eyebrow { font-size: 12.5px; padding: 3px 12px; margin-bottom: 8px; }
  .hero2-title { font-size: 21px; letter-spacing: -.3px; line-height: 1.25; margin-bottom: 4px; }
  .hero2-sub { font-size: 14px; margin-bottom: 12px; }
  .hero2-pills { gap: 6px; margin-bottom: 14px; }
  .hero2-pill { font-size: 12.5px; padding: 4px 10px; gap: 5px; }
  .pill-dot { width: 6px; height: 6px; }

  /* Hero action buttons — wrap and touch-friendly */
  .hero2-actions { gap: 6px; flex-wrap: wrap; }
  .h2-btn { padding: 9px 14px; font-size: 14px; gap: 6px; min-height: 40px; }

  /* Hero right stats — display horizontally when hero stacks */
  .hero2-stats {
    flex-direction: row;
    flex-wrap: wrap;
    gap: 8px;
  }
  .hero2-stat {
    flex: 1 1 calc(33.33% - 6px);
    min-width: calc(33.33% - 6px);
    padding: 10px 12px;
    text-align: center;
  }
  .h2s-num { font-size: 24px; }
  .h2s-lbl { font-size: 11.5px; }

  /* Hero footer bar */
  .hero2-footer { padding: 10px 16px; gap: 10px; flex-wrap: wrap; }
  .hf-sep { display: none; }
  .hf-item { font-size: 12.5px; gap: 5px; }
  .hf-dot { width: 5px; height: 5px; }

  /* KPI strip */
  .kpi2-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 14px; }
  .kpi2 { padding: 14px 14px 12px; border-radius: var(--radius-sm); }
  .kpi2-icon { width: 36px; height: 36px; font-size: 18px; border-radius: 10px; margin-bottom: 10px; }
  .kpi2-num { font-size: 28px; letter-spacing: -1px; }
  .kpi2-lbl { font-size: 11.5px; }
  .kpi2-foot { margin-top: 8px; padding-top: 8px; font-size: 12.5px; gap: 4px; }

  /* Alert strip */
  .alert2-grid { grid-template-columns: repeat(2, 1fr); gap: 8px; margin-bottom: 14px; }
  .alert2 { padding: 12px 14px; gap: 10px; border-radius: var(--radius-sm); }
  .al2-icon { width: 40px; height: 40px; border-radius: 12px; font-size: 20px; flex-shrink: 0; }
  .al2-num { font-size: 26px; }
  .al2-lbl { font-size: 12px; letter-spacing: .3px; }
  .al2-sub { font-size: 12px; }

  /* Section labels */
  .sec-lbl { font-size: 12px; letter-spacing: .8px; margin-bottom: 10px; }

  /* Card head & body */
  .c2 { border-radius: var(--radius-sm); }
  .c2-head { padding: 12px 14px; flex-wrap: wrap; gap: 6px; }
  .c2-head h6 { font-size: 15px; }
  .c2-head p { font-size: 13px; }
  .c2-body { padding: 12px 14px; }
  .c2-badge { font-size: 12px; padding: 3px 10px; white-space: nowrap; }

  /* Task pipeline */
  .pipe2-grid { grid-template-columns: repeat(2, 1fr); gap: 8px; }
  .pipe2-tile { padding: 12px; border-radius: var(--radius-xs); }
  .p2-num { font-size: 24px; }
  .p2-lbl { font-size: 12px; }
  .p2-bar { margin-top: 10px; }
  .p2-pct { font-size: 11.5px; }

  /* Chart grids — force single column */
  .cgrid { gap: 14px; margin-bottom: 14px; }
  .cgrid-7-5, .cgrid-6-6, .cgrid-5-7 { grid-template-columns: 1fr; }
  .main2-grid { grid-template-columns: 1fr; }

  /* Team chart grid (inline style override) */
  .dv2 .cgrid[style*="grid-template-columns"] {
    grid-template-columns: 1fr !important;
  }

  /* Charts — prevent horizontal overflow */
  #weeklyTrendChart,
  #workTypeChart,
  #taskPriorityChart,
  #attendanceDonut,
  #leaveTypeChart,
  #employeePerfChart {
    min-height: 200px !important;
    overflow: hidden;
    width: 100% !important;
  }
  [id^="teamChart_"] {
    overflow: hidden;
    width: 100% !important;
  }

  /* Chart ApexCharts SVG overflow fix */
  .apexcharts-canvas { overflow: hidden !important; }

  /* Tables */
  .db2-table thead th { padding: 8px 10px; font-size: 11.5px; white-space: nowrap; }
  .db2-table tbody td { padding: 9px 10px; font-size: 14px; }
  .emp-av2 { width: 28px; height: 28px; font-size: 12px; }

  /* Sidebar sidebar-like items */
  .sb2-item, .bday2-item, .leave2-item, .login2-item { padding: 9px 14px; gap: 10px; }
  .sb2-av { width: 30px; height: 30px; font-size: 13px; }
  .bday2-item img { width: 32px; height: 32px; }
  .login2-name, .leave2-name { font-size: 14.5px; }
  .leave2-meta, .login2-time { font-size: 12.5px; }

  /* Badges */
  .bd2 { font-size: 12px; padding: 2px 8px; }

  /* View-all link */
  .va2 { font-size: 13px; }

  /* Right sidebar gap */
  .main2-grid > div:last-child { gap: 14px !important; }

  /* Inline-padded pipeline card */
  .dv2 > .c2[style*="padding:22px"] { padding: 14px !important; }

  /* Utility spacing */
  .mb22 { margin-bottom: 14px; }

  /* Empty states */
  .db2-empty { padding: 24px 12px; }
  .db2-empty i { font-size: calc(2rem + 2px); }
  .db2-empty p { font-size: 14px; }

  /* AI insights card */
  .ai2-body { padding: 12px; gap: 7px; }
  .ai2-chip { padding: 9px 12px; font-size: 14px; }
  .ai2-foot { padding: 0 12px 12px; gap: 6px; }
}

/* ── Small phones (≤ 576px) ──────────────────────────────── */
@media (max-width: 576px) {
  .dv2 { padding: 10px 10px 20px; }

  /* Hero */
  .hero2-inner { padding: 16px 14px; gap: 14px; }
  .hero2-title { font-size: 19px; }
  .hero2-sub { font-size: 13.5px; margin-bottom: 10px; }
  .hero2-pill { font-size: 12px; padding: 3px 9px; }
  .h2-btn { font-size: 13.5px; padding: 8px 12px; }
  .hero2-stat { min-width: calc(50% - 4px); }
  .h2s-num { font-size: 22px; }
  .h2s-lbl { font-size: 11px; letter-spacing: .4px; }
  .hero2-footer { gap: 8px; padding: 8px 14px; }
  .hf-item { font-size: 12px; }

  /* Hide sub-text in alert cards to save space */
  .al2-sub { display: none; }

  /* KPI keep 2 cols but tighter */
  .kpi2-grid { gap: 8px; }
  .kpi2-num { font-size: 26px; }

  /* Alert grid keep 2 cols */
  .alert2-grid { gap: 6px; }

  /* Pipeline keep 2 cols */
  .pipe2-grid { gap: 6px; }

  /* Charts reduce height for less scroll */
  #weeklyTrendChart  { min-height: 180px !important; }
  #attendanceDonut   { min-height: 170px !important; }
  #leaveTypeChart    { min-height: 180px !important; }
  #taskPriorityChart { min-height: 180px !important; }
  #workTypeChart     { min-height: 190px !important; }
  #employeePerfChart { min-height: 190px !important; }

  /* Card head tighter */
  .c2-head { padding: 10px 12px; }
  .c2-body { padding: 10px 12px; }

  /* Table — hide less important columns */
  .db2-table .col-hide-xs { display: none; }
}

/* ── Extra-small phones (≤ 400px) ───────────────────────── */
@media (max-width: 400px) {
  .dv2 { padding: 8px 8px 16px; }

  /* Collapse 2-column grids to 1 on very small phones */
  .kpi2-grid  { grid-template-columns: 1fr; }
  .alert2-grid { grid-template-columns: repeat(2, 1fr); }
  .pipe2-grid { grid-template-columns: repeat(3, 1fr); }

  /* Hero stats — 3 side by side on small phones looks cramped, keep 2 */
  .hero2-stat { min-width: calc(50% - 4px); }
  .hero2-title { font-size: 18px; }
  .hero2-actions .h2-btn:nth-child(n+3) { display: none; }

  /* Chart grids */
  .cgrid { gap: 10px; }
}

/* ── Touch-friendly interactive elements ─────────────────── */
@media (max-width: 768px) {
  .h2-btn, .pipe2-tile, .alert2, .kpi2 {
    -webkit-tap-highlight-color: rgba(8, 145, 178, 0.1);
    touch-action: manipulation;
  }
  .h2-btn { min-height: 40px; }
  .pipe2-tile { min-height: 80px; }
}

/* ── Horizontal scroll prevention ───────────────────────── */
@media (max-width: 768px) {
  .hero2-pills { overflow-x: auto; -webkit-overflow-scrolling: touch; flex-wrap: wrap; }
  .hero2-actions { overflow-x: visible; }
}

/* ── Mobile layout containment & viewport overrides (preventing horizontal blowout) ── */
@media (max-width: 768px) {
  html, body {
    width: 100% !important;
    max-width: 100% !important;
    overflow-x: hidden !important;
  }
  .wrapper {
    width: 100% !important;
    max-width: 100% !important;
    overflow-x: hidden !important;
  }
  .page-content {
    width: 100% !important;
    max-width: 100% !important;
    overflow-x: hidden !important;
    padding: 0 8px !important;
    margin-left: 0 !important;
  }
  .page-container {
    width: 100% !important;
    max-width: 100% !important;
    overflow-x: hidden !important;
    padding: 0 !important;
  }
  .dv2 {
    width: 100% !important;
    max-width: 100% !important;
    overflow-x: hidden !important;
    padding: 10px 6px 20px !important;
  }
  
  /* Topbar Mobile Alignment */
  .app-topbar {
    width: 100% !important;
    max-width: 100% !important;
    margin-left: 0 !important;
    padding: 0 8px !important;
  }
  .app-topbar .topbar-menu {
    width: 100% !important;
    max-width: 100% !important;
    padding: 0 !important;
  }

  /* Grid Item safe minimum widths to prevent track blowouts by children (ApexCharts / tables) */
  .main2-grid > div,
  .cgrid > div {
    min-width: 0 !important;
    overflow: hidden !important;
  }

  /* Custom table scroll container rules */
  .table-responsive {
    display: block;
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }
  .db2-table {
    width: 100% !important;
    table-layout: auto !important;
  }
}

/* ── Hide less critical table columns on mobile for tight fit ── */
@media (max-width: 576px) {
  .col-hide-xs {
    display: none !important;
  }
}
</style>

<?php
$attendanceSummaryArr = json_decode($attendanceSummary ?? '{}', true) ?: [];
?>

<div class="dv2">

<!-- ══════════════════════ HERO ═══════════════════════════════════ -->
<div class="hero2 mb22">
    <div class="hero2-inner">
        <!-- Left -->
        <div>
            <div class="hero2-eyebrow"><i class="ri-pulse-line"></i> Live Dashboard</div>
            <h1 class="hero2-title">Welcome back, <?= htmlspecialchars(session()->get('user_name') ?? 'Admin') ?> 👋</h1>
            <p class="hero2-sub">Here's your operational snapshot for <strong style="color:rgba(255,255,255,.85);"><?= $todaysDate ?></strong></p>

            <div class="hero2-pills">
                <?php $lateCount = ($attendanceSummaryArr['Late'] ?? 0); ?>
                <?php $missingCount = count($missingReports); ?>
                <span class="hero2-pill"><span class="pill-dot" style="background:#f87171;"></span><?= $lateCount ?> late today</span>
                <?php if ($missingCount > 0): ?>
                <span class="hero2-pill"><span class="pill-dot" style="background:#fbbf24;"></span><?= $missingCount ?> missing report<?= $missingCount !== 1 ? 's' : '' ?></span>
                <?php endif; ?>
                <span class="hero2-pill"><span class="pill-dot" style="background:#34d399;"></span><?= $presentCount ?? 0 ?> / <?= $totalEmployees ?> present</span>
                <?php if (($taskStats['todo'] ?? 0) > 0): ?>
                <span class="hero2-pill"><span class="pill-dot" style="background:#60a5fa;"></span><?= $taskStats['todo'] ?> task<?= $taskStats['todo'] !== 1 ? 's' : '' ?> pending</span>
                <?php endif; ?>
            </div>

            <div class="hero2-actions">
                <a href="<?= base_url('admin/tasks/create') ?>" class="h2-btn h2-btn-primary">
                    <i class="ri-add-circle-fill"></i> Assign Task
                </a>
                <a href="<?= base_url('admin/reports') ?>" class="h2-btn h2-btn-ghost">
                    <i class="ri-file-chart-line"></i> View Reports
                </a>
                <a href="<?= base_url('admin/attendance') ?>" class="h2-btn h2-btn-ghost">
                    <i class="ri-alarm-warning-line"></i> Attendance
                </a>
                <a href="<?= base_url('admin/assigned-tasks') ?>" class="h2-btn h2-btn-ghost">
                    <i class="ri-layout-grid-line"></i> Task Board
                </a>
            </div>
        </div>

        <!-- Right stats -->
        <div class="hero2-stats">
            <div class="hero2-stat">
                <div class="h2s-num"><?= $totalEmployees ?></div>
                <div class="h2s-lbl">Total Employees</div>
            </div>
            <div class="hero2-stat">
                <div class="h2s-num"><?= $totalAssignedTasks ?? 0 ?></div>
                <div class="h2s-lbl">Assigned Tasks</div>
            </div>
            <div class="hero2-stat">
                <div class="h2s-num"><?= $totalReporters ?></div>
                <div class="h2s-lbl">Today's Reports</div>
            </div>
        </div>
    </div>

    <!-- Footer bar -->
    <div class="hero2-footer">
        <div class="hf-item"><span class="hf-dot" style="background:#34d399;"></span> <strong><?= $presentCount ?? 0 ?></strong> Present</div>
        <div class="hf-sep"></div>
        <div class="hf-item"><span class="hf-dot" style="background:#f87171;"></span> <strong><?= $attendanceSummaryArr['Late'] ?? 0 ?></strong> Late</div>
        <div class="hf-sep"></div>
        <div class="hf-item"><span class="hf-dot" style="background:#fbbf24;"></span> <strong><?= count($missingReports) ?></strong> Missing Reports</div>
        <div class="hf-sep"></div>
        <div class="hf-item"><span class="hf-dot" style="background:#60a5fa;"></span> <strong><?= $taskStats['done'] ?? 0 ?></strong> Tasks Done</div>
        <div class="hf-sep"></div>
        <div class="hf-item"><i class="ri-calendar-event-line" style="color:rgba(255,255,255,.5);font-size:15px;"></i> <?= $todaysDate ?></div>
    </div>
</div>

<?php if (!in_array(session()->get('user_role'), ['Admin', 'Team Lead'])): ?>


<!-- ══════════════════════ PRIORITY ALERTS ════════════════════════ -->
<div class="sec-lbl"><i class="ri-alert-line"></i> Priority Alerts <span></span></div>
<div class="alert2-grid mb22" >
    <a href="<?= base_url('admin/assigned-tasks') ?>" class="alert2 al2-gold">
        <div class="al2-icon"><i class="ri-hotel-bed-line"></i></div>
        <div>
            <div class="al2-num"><?= $totalAssignedTasks ?? 0 ?></div>
            <div class="al2-lbl">Assigned Tasks</div>
            <div class="al2-sub">Today Assigned Tasks</div>
        </div>
    </a>
    <a href="<?= base_url('admin/leaves') ?>" class="alert2 al2-gold">
        <div class="al2-icon"><i class="ri-hotel-bed-line"></i></div>
        <div>
            <div class="al2-num"><?= count($pendingLeaves) ?></div>
            <div class="al2-lbl">Pending Leaves</div>
            <div class="al2-sub">Awaiting your approval</div>
        </div>
    </a>
    <a href="<?= base_url('admin/overtime') ?>" class="alert2 al2-coral">
        <div class="al2-icon"><i class="ri-timer-flash-line"></i></div>
        <div>
            <div class="al2-num"><?= $pendingOT ?></div>
            <div class="al2-lbl">Pending Overtime</div>
            <div class="al2-sub">OT hours to review</div>
        </div>
    </a>
    <a href="<?= base_url('admin/wfh') ?>" class="alert2 al2-sky">
        <div class="al2-icon"><i class="ri-home-wifi-line"></i></div>
        <div>
            <div class="al2-num"><?= $pendingWFH ?></div>
            <div class="al2-lbl">WFH Requests</div>
            <div class="al2-sub">Work-from-home pending</div>
        </div>
    </a>
    <a href="<?= base_url('admin/tasks') ?>" class="alert2 al2-teal">
        <div class="al2-icon"><i class="ri-clipboard-line"></i></div>
        <div>
            <div class="al2-num"><?= $taskStats['todo'] ?? 0 ?></div>
            <div class="al2-lbl">Tasks To Do</div>
            <div class="al2-sub">Not yet started</div>
        </div>
    </a>
</div>


<!-- ══════════════════════ TASK PIPELINE ══════════════════════════ -->
<div class="sec-lbl"><i class="ri-git-branch-line"></i> Task Pipeline <span></span></div>
<div class="c2 mb22" style="padding:22px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
        <div>
            <div style="font-size:17px;font-weight:800;color:var(--text-h);">Task Pipeline</div>
            <div style="font-size:14px;color:var(--text-muted);margin-top:2px;">Status breakdown across all assigned tasks</div>
        </div>
        <a href="<?= base_url('admin/tasks') ?>" class="c2-badge text-decoration-none">
            <i class="ri-external-link-line me-1"></i>Manage
        </a>
    </div>
    <?php
        $total = max($taskStats['total'], 1);
        

        $pipeline = [
            ['label'=>'Total',          'count'=>$taskStats['total'],    'color'=>'#3b82f6', 'url'=>'admin/tasks'],
            ['label'=>'To Do',          'count'=>$taskStats['todo'],     'color'=>'#f43f5e', 'url'=>'admin/tasks?status=todo'],
            ['label'=>'Progress',       'count'=>$taskStats['progress'], 'color'=>'#0ea5e9', 'url'=>'admin/tasks?status=progress'],
            ['label'=>'On Hold',        'count'=>$taskStats['on_hold'],  'color'=>'#f59e0b', 'url'=>'admin/tasks?status=on_hold'],
            ['label'=>'Completed',      'count'=>$taskStats['done'],     'color'=>'#10b981', 'url'=>'admin/tasks?status=done'],
        ];
    ?>
    <div class="pipe2-grid">
        <?php foreach ($pipeline as $p): ?>
        <a href="<?= base_url($p['url']) ?>" class="pipe2-tile">
            <div class="p2-num" style="color:<?= $p['color'] ?>;"><?= $p['count'] ?></div>
            <div class="p2-lbl"><?= $p['label'] ?></div>
            <div class="p2-bar"><div class="p2-fill" style="width:<?= round(($p['count']/$total)*100) ?>%;background:<?= $p['color'] ?>;"></div></div>
            <div class="p2-pct"><?= round(($p['count']/$total)*100) ?>%</div>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- ══════════════════════ ANALYTICS ══════════════════════════════ -->
<div class="sec-lbl"><i class="ri-line-chart-line"></i> Analytics Overview <span></span></div>

<!-- Chart Row 1: Area + Donut -->
<div class="cgrid cgrid-7-5 mb22 main2-grid">
    <div class="c2">
        <div class="c2-head">
            <div>
                <h6><i class="ri-line-chart-line me-2" style="color:var(--teal);"></i>Work Hours Trend — Last 7 Days</h6>
                <p>Total billable hours submitted daily across all projects</p>
            </div>
            <span class="c2-badge"><i class="ri-calendar-line me-1"></i>7-day view</span>
        </div>
        <div class="c2-body">
            <div id="weeklyTrendChart" style="min-height:250px;"></div>
        </div>
    </div>

    <!-- Upcoming Birthdays -->
        <div class="c2">
            <div class="c2-head ch-teal" style="border-radius:var(--radius) var(--radius) 0 0;">
                <div>
                    <h6><i class="ri-cake-2-line me-2"></i>Upcoming Birthdays</h6>
                    <p><?= count($birthdays ?? []) ?> this month</p>
                </div>
                <a href="#" class="va2" style="color:rgba(255,255,255,.85);">View all <i class="ri-arrow-right-s-line"></i></a>
            </div>
            <?php if (empty($birthdays)): ?>
                <div class="db2-empty"><i class="ri-cake-line"></i><p>No upcoming birthdays</p></div>
            <?php else: ?>
                <div style="max-height:210px;overflow-y:auto;">
                    <?php foreach ($birthdays as $b): ?>
                    <div class="bday2-item">
                        <img src="<?= !empty($b['profile_image']) ? base_url($b['profile_image']) : base_url('assets/images/users/avatar-1.jpg') ?>" alt="">
                        <div style="flex:1;">
                            <div style="font-size:15px;font-weight:700;color:var(--text-h);"><?= htmlspecialchars($b['empName']) ?></div>
                            <div style="font-size:13.5px;color:var(--teal);font-weight:600;"><i class="ri-gift-line me-1"></i><?= date('M d', strtotime($b['empDob'])) ?></div>
                        </div>
                        <span class="bd2 bd2-teal">🎂</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    
</div>

<!-- Chart Row 2: Team-wise Top Projects + Attendance Donut -->
<?php
  $teamwiseData = json_decode($projectHoursByTeam ?? '{}', true);
  $teamCount    = count($teamwiseData);
?>

<!-- Team-wise Top Projects — full width row if >1 team, otherwise paired with donut -->
<?php if ($teamCount > 1): ?>
<div class="sec-lbl"><i class="ri-bar-chart-horizontal-line"></i> Top Projects by Team — <?= $currentMonth ?> <span></span></div>
<div class="cgrid" style="grid-template-columns: repeat(<?= min($teamCount, 2) ?>, 1fr); gap:18px; margin-bottom:22px;">
    <?php foreach ($teamwiseData as $teamName => $teamProjects): ?>
    <?php $safeId = 'teamChart_' . preg_replace('/[^a-z0-9]/i', '_', $teamName); ?>
    <div class="c2">
        <div class="c2-head">
            <div>
                <h6><i class="ri-bar-chart-horizontal-line me-2" style="color:var(--sky);"></i><?= htmlspecialchars($teamName) ?></h6>
                <p>Hours logged per project — <?= $currentMonth ?></p>
            </div>
            <span class="c2-badge" style="background:rgba(8, 145, 178,.12);color:#0891b2;">
                <i class="ri-team-line me-1"></i><?= count($teamProjects) ?> projects
            </span>
        </div>
        <div class="c2-body">
            <div id="<?= $safeId ?>" style="min-height:<?= max(200, count($teamProjects) * 42) ?>px;"></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>


<!-- Chart Row 3: Work Type + Task Priority -->
<div class="cgrid cgrid-5-7 mb22 main2-grid">
    <div class="c2">
        <div class="c2-head">
            <div>
                <h6><i class="ri-bar-chart-horizontal-line me-2" style="color:var(--violet);"></i>Work Type Distribution</h6>
                <p><?= $currentMonth ?> — Hours per work category</p>
            </div>
        </div>
        <div class="c2-body">
            <div id="workTypeChart" style="min-height:270px;"></div>
        </div>
    </div>

    <div class="c2">
        <div class="c2-head">
            <div>
                <h6><i class="ri-bar-chart-2-line me-2" style="color:var(--indigo);"></i>Task Completion by Priority</h6>
                <p>% Done vs In-Progress vs To-Do per priority</p>
            </div>
            <a href="<?= base_url('admin/tasks') ?>" class="c2-badge text-decoration-none">
                <i class="ri-external-link-line me-1"></i>Manage
            </a>
        </div>
        <div class="c2-body">
            <div id="taskPriorityChart" style="min-height:270px;"></div>
        </div>
    </div>
</div>


<!-- Attendance Donut (still full row if teams >1) -->
<div class="cgrid cgrid-6-6 mb22">
    <div class="c2">
        <div class="c2-head">
            <div>
                <h6><i class="ri-donut-chart-line me-2" style="color:var(--emerald);"></i>Attendance Punctuality</h6>
                <p><?= $currentMonth ?> — On-time vs late arrivals</p>
            </div>
        </div>
        <div class="c2-body">
            <div id="attendanceDonut" style="min-height:200px;"></div>
            <div style="display:flex;justify-content:center;gap:18px;margin-top:10px;">
                <span style="font-size:14px;color:var(--text-p);display:flex;align-items:center;gap:5px;"><span style="width:9px;height:9px;border-radius:50%;background:#10b981;display:inline-block;"></span>On Time</span>
                <span style="font-size:14px;color:var(--text-p);display:flex;align-items:center;gap:5px;"><span style="width:9px;height:9px;border-radius:50%;background:#f59e0b;display:inline-block;"></span>Grace</span>
                <span style="font-size:14px;color:var(--text-p);display:flex;align-items:center;gap:5px;"><span style="width:9px;height:9px;border-radius:50%;background:#f43f5e;display:inline-block;"></span>Late</span>
            </div>
        </div>
    </div>
    <div class="c2">
        <div class="c2-head">
            <div>
                <h6><i class="ri-pie-chart-2-line me-2" style="color:var(--violet);"></i>Leave Type Breakdown</h6>
                <p>All-time leave request distribution</p>
            </div>
        </div>
        <div class="c2-body">
            <div id="leaveTypeChart" style="min-height:230px;"></div>
        </div>
    </div>
</div>

<!-- ══════════════════════ MAIN DATA GRID ═════════════════════════ -->
<div class="sec-lbl"><i class="ri-layout-2-line"></i> Activity &amp; Insights <span></span></div>
<div class="main2-grid">

    <!-- LEFT -->
    <div>
        <!-- Reported Employees Table -->
        <div class="c2 mb22">
            <div class="c2-head">
                <div>
                    <h6>Reported Employees Today</h6>
                    <p><?= count($reports) ?> report<?= count($reports) !== 1 ? 's' : '' ?> submitted</p>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <span class="bd2 bd2-teal"><?= count($reports) ?> Reports</span>
                    <a href="<?= base_url('admin/reports') ?>" class="va2">View all <i class="ri-arrow-right-s-line"></i></a>
                </div>
            </div>
            <?php if (empty($reports)): ?>
                <div class="db2-empty"><i class="ri-file-list-3-line"></i><p>No reports submitted yet today.</p></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="db2-table">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Project</th>
                                <th>Duration</th>
                                <th class="col-hide-xs">Work Type</th>
                                <th class="col-hide-xs">Preview</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $r): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <div class="emp-av2"><?= mb_strtoupper(mb_substr($r['empName'], 0, 1)) ?></div>
                                        <span style="font-weight:700;color:var(--text-h);"><?= htmlspecialchars($r['empName']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span style="background:var(--bg);color:var(--text-p);border-radius:var(--radius-xs);padding:4px 10px;font-size:14px;font-weight:700;">
                                        <?= htmlspecialchars($r['project_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="font-weight:800;color:var(--teal);font-size:16px;">
                                        <?= floor($r['hours_worked']) ?>h <?= round(($r['hours_worked'] - floor($r['hours_worked'])) * 60) ?>m
                                    </span>
                                </td>
                                <td class="col-hide-xs"><span class="bd2 bd2-indigo"><?= htmlspecialchars($r['work_type'] ?? '-') ?></span></td>
                                <td class="col-hide-xs" style="max-width:180px;">
                                    <div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text-muted);font-size:14.5px;" title="<?= htmlspecialchars($r['task_description']) ?>">
                                        <?= htmlspecialchars($r['task_description']) ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Employee Performance Chart -->
        <div class="c2">
            <div class="c2-head">
                <div>
                    <h6>Today's Employee Performance</h6>
                    <p>Hours worked per employee</p>
                </div>
            </div>
            <div class="c2-body">
                <div id="employeePerfChart" style="min-height:270px;"></div>
            </div>
        </div>
    </div>

    <!-- RIGHT SIDEBAR -->
    <div style="display:flex;flex-direction:column;gap:18px;">

        

        <!-- Missing Reports -->
        <div class="c2">
            <div class="c2-head" style="background:#fffbeb;">
                <div>
                    <h6 style="color:#92400e;"><i class="ri-time-line me-2 text-warning"></i>Missing Reports</h6>
                    <p style="color:#b45309;"><?= count($missingReports) ?> pending</p>
                </div>
                <?php if (count($missingReports) > 0): ?>
                <span class="bd2 bd2-gold"><?= count($missingReports) ?></span>
                <?php endif; ?>
            </div>
            <?php if (empty($missingReports)): ?>
                <div class="db2-empty">
                    <i class="ri-checkbox-circle-fill" style="color:#10b981;opacity:1;font-size:calc(2.4rem + 2px);display:block;margin-bottom:8px;"></i>
                    <p style="color:#10b981;font-weight:700;">All caught up!<br><span style="color:var(--text-muted);font-weight:400;">Everyone reported today.</span></p>
                </div>
            <?php else: ?>
                <div style="max-height:200px;overflow-y:auto;">
                    <?php foreach ($missingReports as $m): ?>
                    <div class="sb2-item">
                        <div class="sb2-av" style="background:#fef3c7;color:#d97706;"><?= mb_strtoupper(mb_substr($m['empName'],0,1)) ?></div>
                        <span style="font-size:15px;font-weight:700;color:var(--text-h);flex:1;"><?= htmlspecialchars($m['empName']) ?></span>
                        <i class="ri-error-warning-line" style="color:var(--gold);font-size:18px;"></i>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

       

    </div><!-- /right sidebar -->
</div><!-- /main grid -->

<?php endif; ?>
</div><!-- /dv2 -->

<!-- ══ ApexCharts ══════════════════════════════════════════════════ -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    var PALETTE = ['#0891b2','#3b82f6','#f43f5e','#f59e0b','#3b82f6','#3b82f6','#10b981','#f97316','#38bdf8','#06b6d4'];
    var FONT    = "'Inter', system-ui, sans-serif";

    function tip(rows) {
        return '<div style="background:#fff;border:1px solid #e4e8f0;border-radius:12px;padding:14px 18px;font-family:'+FONT+';font-size:15px;box-shadow:0 8px 32px rgba(0,0,0,.12);min-width:170px;">' + rows + '</div>';
    }
    function tipRow(label, val, color) {
        return '<div style="display:flex;align-items:center;justify-content:space-between;gap:18px;margin-top:5px;">'
             + '<span style="color:#000;">' + label + '</span>'
             + '<span style="font-weight:800;color:' + (color||'#1e293b') + ';">' + val + '</span>'
             + '</div>';
    }
    function tipTitle(t) {
        return '<div style="font-weight:800;color:#0d1b2a;margin-bottom:8px;padding-bottom:8px;border-bottom:1px solid #f1f5f9;font-size:15.5px;">' + t + '</div>';
    }

    /* ── 1. Weekly Trend (Smooth Area) ─────────────────────────── */
    var weeklyData = <?= $weeklyHoursTrend ?? '[]' ?>;
    if (weeklyData.length) {
        new ApexCharts(document.querySelector('#weeklyTrendChart'), {
            series: [{ name: 'Hours', data: weeklyData.map(function(d){ return parseFloat(d.hours); }) }],
            chart:  { type: 'area', height: 250, toolbar:{ show:false }, fontFamily: FONT,
                      animations:{ enabled:true, speed:800, animateGradually:{ enabled:true, delay:80 } } },
            responsive: [{ breakpoint: 768, options: { chart: { height: 200 }, markers: { size: 4 } } }],
            stroke: { curve: 'smooth', width: 3 },
            fill:   { type: 'gradient', gradient: { shadeIntensity:1, opacityFrom:.3, opacityTo:.02, stops:[0,85,100],
                      colorStops:[{ offset:0, color:'#0891b2', opacity:.3 }, { offset:100, color:'#0891b2', opacity:.02 }] } },
            colors: ['#0891b2'],
            xaxis:  { categories: weeklyData.map(function(d){ return d.date; }),
                      axisBorder:{ show:false }, axisTicks:{ show:false },
                      labels:{ style:{ colors:'#8898aa', fontSize:'12px', fontFamily:FONT } } },
            yaxis:  { labels:{ style:{ colors:'#8898aa', fontSize:'12px', fontFamily:FONT }, formatter: function(v){ return v+'h'; } } },
            grid:   { borderColor:'#f0f3f9', strokeDashArray:5, padding:{ left:0, right:0 } },
            markers:{ size:6, colors:['#0891b2'], strokeColors:'#fff', strokeWidth:3,
                      hover:{ size:8 } },
            dataLabels:{ enabled:false },
            tooltip:{ theme:'light', x:{ show:false },
                y:{ formatter: function(v){ return parseFloat(v).toFixed(1)+'h'; } } },
            annotations:{ yaxis:[{
                y: weeklyData.reduce(function(sum,d){ return sum+parseFloat(d.hours); },0)/weeklyData.length,
                borderColor:'#a5f3fc', strokeDashArray:4,
                label:{ borderColor:'#a5f3fc', style:{ color:'#0891b2', background:'#cffafe', fontSize:'11px', fontWeight:700, fontFamily:FONT }, text:'avg' }
            }]}
        }).render();
    }

    /* ── 2. Leave Type Donut ────────────────────────────────────── */
    var leaveData = <?= $leaveTypeStats ?? '[]' ?>;
    if (leaveData.length) {
        new ApexCharts(document.querySelector('#leaveTypeChart'), {
            series: leaveData.map(function(d){ return parseInt(d.cnt); }),
            labels: leaveData.map(function(d){ return d.leave_type; }),
            chart:  { type: 'donut', height: 230, toolbar:{ show:false }, fontFamily: FONT },
            responsive: [{ breakpoint: 768, options: { chart: { height: 190 }, legend: { position: 'bottom', fontSize: '11px' } } }],
            colors: PALETTE,
            plotOptions: { pie: { donut: { size:'64%',
                labels:{ show:true,
                    name:{ show:true, fontSize:'13px', fontWeight:700, color:'#8898aa', fontFamily:FONT },
                    value:{ show:true, fontSize:'24px', fontWeight:900, color:'#0d1b2a', fontFamily:FONT,
                            formatter: function(v){ return v; } },
                    total:{ show:true, label:'Total', fontSize:'12px', fontWeight:700, color:'#8898aa', fontFamily:FONT,
                            formatter: function(w){ return w.globals.seriesTotals.reduce(function(a,b){return a+b;},0); } }
                } } } },
            legend:{ show:true, position:'bottom', fontSize:'12px', fontFamily:FONT,
                     markers:{ width:9, height:9, radius:4 },
                     itemMargin:{ horizontal:8, vertical:5 } },
            dataLabels:{ enabled:false },
            stroke:{ width:3 },
            tooltip:{ theme:'light',
                y:{ formatter: function(v, opts){
                    var total = opts.globals.seriesTotals.reduce(function(a,b){return a+b;},0);
                    return v + ' (' + Math.round(v/total*100) + '%)';
                } } }
        }).render();
    }

    /* ── 3. Team-wise Project Hours Charts (dynamic, one per team) ── */
    var teamProjectData = <?= $projectHoursByTeam ?? '{}' ?>;

    function makeTeamChartId(teamName) {
        return 'teamChart_' + teamName.replace(/[^a-z0-9]/gi, '_');
    }

    function renderTeamProjectChart(containerId, teamProjects, teamName) {
        var el = document.getElementById(containerId);
        if (!el || !teamProjects || !teamProjects.length) return;

        var chartHeight = Math.max(200, teamProjects.length * 44);
        var mobileHeight = Math.max(180, teamProjects.length * 38);
        new ApexCharts(el, {
            series: [{ name: 'Hours', data: teamProjects.map(function(d){ return parseFloat(d.hours).toFixed(1); }) }],
            chart:  { type:'bar', height: chartHeight, toolbar:{ show:false }, fontFamily: FONT, animations: { enabled:true, speed:600 } },
            responsive: [{ breakpoint: 768, options: { chart: { height: mobileHeight }, yaxis: { labels: { maxWidth: 110 } }, dataLabels: { style: { fontSize: '10px' } } } }],
            plotOptions:{ bar:{ horizontal:true, borderRadius:7, barHeight:'55%', distributed:true } },
            colors: PALETTE,
            xaxis:  {
                categories: teamProjects.map(function(d){ return d.name; }),
                labels:{ style:{ colors:'#8898aa', fontSize:'11.5px', fontFamily:FONT },
                         formatter: function(v){ return v+'h'; } }
            },
            yaxis:  { labels:{ style:{ colors:'#3d4f61', fontSize:'12px', fontWeight:700, fontFamily:FONT }, maxWidth:170 } },
            grid:   { borderColor:'#f0f3f9', strokeDashArray:4,
                      xaxis:{ lines:{ show:true } }, yaxis:{ lines:{ show:false } } },
            dataLabels:{ enabled:true, formatter: function(v){ return v+'h'; },
                         style:{ fontSize:'11px', fontWeight:800, colors:['#fff'], fontFamily:FONT }, offsetX:-8 },
            legend:{ show:false },
            tooltip:{ theme:'light', x:{ show:false },
                custom: function(opts){
                    var i = opts.dataPointIndex, d = teamProjects[i];
                    return tip( tipTitle(d.name)
                              + tipRow('Team',         teamName,                          '#3b82f6')
                              + tipRow('Hours Logged',  parseFloat(d.hours).toFixed(1)+'h','#0891b2')
                              + tipRow('Employees',     d.emp_count,                       '#0ea5e9') );
                }
            }
        }).render();
    }

    // Render a chart for every team present in the data
    if (teamProjectData && typeof teamProjectData === 'object') {
        var teams = Object.keys(teamProjectData);
        teams.forEach(function(teamName) {
            var id = makeTeamChartId(teamName);
            renderTeamProjectChart(id, teamProjectData[teamName], teamName);
        });
    }

    // Fallback: if no team data use old single chart (backward compat)
    if (!Object.keys(teamProjectData).length) {
        var projData = <?= $projectHours ?? '[]' ?>;
        if (projData.length) {
            new ApexCharts(document.querySelector('#projectHoursChart'), {
                series: [{ name: 'Hours', data: projData.map(function(d){ return parseFloat(d.hours).toFixed(1); }) }],
                chart:  { type:'bar', height:270, toolbar:{ show:false }, fontFamily: FONT },
                responsive: [{ breakpoint: 768, options: { chart: { height: 210 }, yaxis: { labels: { maxWidth: 110 } } } }],
                plotOptions:{ bar:{ horizontal:true, borderRadius:8, barHeight:'52%', distributed:true } },
                colors: PALETTE,
                xaxis:  { categories: projData.map(function(d){ return d.name; }),
                          labels:{ style:{ colors:'#8898aa', fontSize:'12px', fontFamily:FONT },
                                   formatter: function(v){ return v+'h'; } } },
                yaxis:  { labels:{ style:{ colors:'#3d4f61', fontSize:'12.5px', fontWeight:700, fontFamily:FONT }, maxWidth:160 } },
                grid:   { borderColor:'#f0f3f9', strokeDashArray:5,
                          xaxis:{ lines:{ show:true } }, yaxis:{ lines:{ show:false } } },
                dataLabels:{ enabled:true, formatter: function(v){ return v+'h'; },
                             style:{ fontSize:'11.5px', fontWeight:800, colors:['#fff'], fontFamily:FONT }, offsetX:-8 },
                legend:{ show:false },
                tooltip:{ theme:'light', x:{ show:false },
                    custom: function(opts){
                        var i = opts.dataPointIndex, d = projData[i];
                        return tip( tipTitle(d.name)
                                  + tipRow('Hours logged', parseFloat(d.hours).toFixed(1)+'h', '#0891b2')
                                  + tipRow('Employees', d.emp_count, '#0ea5e9') );
                    }
                }
            }).render();
        }
    }


    /* ── 4. Attendance Donut ────────────────────────────────────── */

    var attData   = <?= $attendanceSummary ?? '{"On Time":0,"Grace Period":0,"Late":0}' ?>;
    var attSeries = [attData['On Time']||0, attData['Grace Period']||0, attData['Late']||0];
    if (attSeries.some(function(v){ return v>0; })) {
        new ApexCharts(document.querySelector('#attendanceDonut'), {
            series: attSeries,
            labels: ['On Time','Grace Period','Late'],
            chart:  { type:'donut', height:210, toolbar:{ show:false }, fontFamily: FONT },
            responsive: [{ breakpoint: 768, options: { chart: { height: 175 } } }],
            colors: ['#10b981','#f59e0b','#f43f5e'],
            plotOptions:{ pie:{ donut:{ size:'68%',
                labels:{ show:true,
                    name:{ show:true, fontSize:'12px', fontWeight:700, color:'#8898aa', fontFamily:FONT },
                    value:{ show:true, fontSize:'22px', fontWeight:900, color:'#0d1b2a', fontFamily:FONT },
                    total:{ show:true, label:'Check-ins', fontSize:'11px', fontWeight:700, color:'#8898aa', fontFamily:FONT,
                            formatter: function(w){ return w.globals.seriesTotals.reduce(function(a,b){return a+b;},0); } }
                } } } },
            dataLabels:{ enabled:false },
            stroke:{ width:3 },
            legend:{ show:false },
            tooltip:{ theme:'light',
                y:{ formatter: function(v, opts){
                    var total = opts.globals.seriesTotals.reduce(function(a,b){return a+b;},0);
                    return v + ' (' + Math.round(v/total*100) + '%)';
                } } }
        }).render();
    }

    /* ── 5. Work Type Horizontal Bar ────────────────────────────── */
    var wtData = <?= $workTypeStats ?? '[]' ?>;
    if (wtData.length) {
        var wtTotal = wtData.reduce(function(s,d){ return s + parseFloat(d.hours); }, 0);
        new ApexCharts(document.querySelector('#workTypeChart'), {
            series: [{ name: 'Hours', data: wtData.map(function(d){ return parseFloat(d.hours).toFixed(1); }) }],
            chart:  { type:'bar', height:270, toolbar:{ show:false }, fontFamily: FONT },
            responsive: [{ breakpoint: 768, options: { chart: { height: 210 }, yaxis: { labels: { maxWidth: 110 } }, dataLabels: { style: { fontSize: '10px' } } } }],
            plotOptions:{ bar:{ horizontal:true, borderRadius:7, barHeight:'54%', distributed:true } },
            colors: PALETTE,
            xaxis:  { categories: wtData.map(function(d){ return d.work_type; }),
                      labels:{ style:{ colors:'#8898aa', fontSize:'11.5px', fontFamily:FONT },
                               formatter: function(v){ return v+'h'; } } },
            yaxis:  { labels:{ style:{ colors:'#3d4f61', fontSize:'12px', fontWeight:700, fontFamily:FONT }, maxWidth:180 } },
            grid:   { borderColor:'#f0f3f9', strokeDashArray:5,
                      xaxis:{ lines:{ show:true } }, yaxis:{ lines:{ show:false } } },
            dataLabels:{ enabled:true, formatter: function(v){ return v+'h'; },
                         style:{ fontSize:'11px', fontWeight:800, colors:['#fff'], fontFamily:FONT }, offsetX:-8 },
            legend:{ show:false },
            tooltip:{ theme:'light', x:{ show:false },
                custom: function(opts){
                    var i = opts.dataPointIndex, d = wtData[i];
                    var pct = Math.round(parseFloat(d.hours)/wtTotal*100);
                    return tip( tipTitle(d.work_type)
                              + tipRow('Hours', parseFloat(d.hours).toFixed(1)+'h', '#0ea5e9')
                              + tipRow('Reports', d.reports, '#000')
                              + tipRow('Share', pct+'%', '#0ea5e9') );
                }
            }
        }).render();
    }

    /* ── 6. Task Priority Stacked Bar ───────────────────────────── */
    var tpData       = <?= $taskPriorityStats ?? '{}' ?>;
    var tpPriorities = ['High Priority','Medium Priority','Low Priority'];
    var tpKeys       = ['high','medium','low'];
    function tpVal(key, stat) { return (tpData[key] && tpData[key][stat]) ? tpData[key][stat] : 0; }
    var tpRaw = tpKeys.map(function(k){
        return { todo: tpVal(k,'todo'), progress: tpVal(k,'progress'), done: tpVal(k,'done') };
    });

    new ApexCharts(document.querySelector('#taskPriorityChart'), {
        series: [
            { name: 'Done',        data: tpKeys.map(function(k){ return tpVal(k,'done');     }) },
            { name: 'In Progress', data: tpKeys.map(function(k){ return tpVal(k,'progress'); }) },
            { name: 'To Do',       data: tpKeys.map(function(k){ return tpVal(k,'todo');     }) },
        ],
        chart:  { type:'bar', height:270, toolbar:{ show:false }, fontFamily: FONT, stacked:true, stackType:'100%' },
        responsive: [{ breakpoint: 768, options: { chart: { height: 200 }, legend: { fontSize: '11px', itemMargin: { horizontal: 8 } }, yaxis: { labels: { style: { fontSize: '11px' } } } } }],
        plotOptions: { bar:{ horizontal:true, borderRadius:8, barHeight:'46%',
                             borderRadiusApplication:'end', borderRadiusWhenStacked:'last' } },
        colors: ['#10b981','#0ea5e9','#f43f5e'],
        xaxis:  { categories: tpPriorities,
                  labels:{ show:true, style:{ colors:'#8898aa', fontSize:'12px', fontFamily:FONT },
                           formatter: function(v){ return v+'%'; } },
                  axisBorder:{ show:false }, axisTicks:{ show:false } },
        yaxis:  { labels:{ style:{ colors:'#3d4f61', fontSize:'13px', fontWeight:800, fontFamily:FONT } } },
        grid:   { borderColor:'#f0f3f9', strokeDashArray:5,
                  xaxis:{ lines:{ show:true } }, yaxis:{ lines:{ show:false } } },
        dataLabels:{ enabled:true,
            formatter: function(v){ return v > 6 ? Math.round(v)+'%' : ''; },
            style:{ fontSize:'11.5px', fontWeight:800, colors:['#fff'], fontFamily:FONT } },
        legend: { show:true, position:'top', fontSize:'12.5px', fontFamily:FONT, horizontalAlign:'center',
                  markers:{ width:10, height:10, radius:5 }, itemMargin:{ horizontal:12 } },
        tooltip:{ theme:'light', x:{ show:false }, shared:true, intersect:false,
            custom: function(opts){
                var i = opts.dataPointIndex, raw = tpRaw[i];
                var tot = raw.todo + raw.progress + raw.done;
                var donePct = tot ? Math.round(raw.done/tot*100) : 0;
                return tip( tipTitle(tpPriorities[i] + ' — ' + tot + ' tasks')
                          + tipRow('✅ Done',        raw.done     + ' (' + donePct + '%)', '#10b981')
                          + tipRow('🔄 In Progress', raw.progress + ' tasks', '#0ea5e9')
                          + tipRow('📋 To Do',       raw.todo     + ' tasks', '#f43f5e') );
            }
        }
    }).render();

    /* ── 7. Employee Performance Bar Chart ───────────────────── */
    var perfData = <?= $employeePerfStats ?? '[]' ?>;
    if (perfData.length) {
        // Sort descending by hours worked
        perfData.sort(function(a, b) {
            return parseFloat(b.hours) - parseFloat(a.hours);
        });

        // Filter out employees with 0 hours worked if there is at least one active worker today
        var hasActiveWorkers = perfData.some(function(d) { return parseFloat(d.hours) > 0; });
        var filteredPerf = perfData;
        if (hasActiveWorkers) {
            filteredPerf = perfData.filter(function(d) { return parseFloat(d.hours) > 0; });
        }

        // Limit to top 15 to keep the chart clean and highly readable
        if (filteredPerf.length > 15) {
            filteredPerf = filteredPerf.slice(0, 15);
        }

        var isMobile = window.innerWidth <= 768;

        new ApexCharts(document.querySelector('#employeePerfChart'), {
            series: [{ name: 'Hours Worked', data: filteredPerf.map(function(d){ return parseFloat(d.hours); }) }],
            chart:  { 
                type: 'bar', 
                height: isMobile ? Math.max(220, filteredPerf.length * 36) : 270, 
                toolbar: { show: false }, 
                fontFamily: FONT 
            },
            plotOptions: { 
                bar: { 
                    horizontal: isMobile,
                    borderRadius: isMobile ? 6 : 10, 
                    columnWidth: '40%', 
                    barHeight: '60%',
                    distributed: true,
                    dataLabels: { position: isMobile ? 'inside' : 'top' } 
                } 
            },
            colors: PALETTE,
            xaxis:  { 
                categories: filteredPerf.map(function(d){ return d.name; }),
                axisBorder: { show: false }, 
                axisTicks: { show: false },
                labels: { 
                    style: { colors: '#8898aa', fontSize: isMobile ? '10px' : '11px', fontFamily: FONT }, 
                    rotate: isMobile ? 0 : -20, 
                    trim: true, 
                    maxHeight: isMobile ? 35 : 64,
                    formatter: isMobile ? function(v){ return v + 'h'; } : undefined
                } 
            },
            yaxis:  { 
                labels: { 
                    show: true,
                    style: { colors: '#8898aa', fontSize: isMobile ? '10px' : '11px', fontFamily: FONT },
                    maxWidth: isMobile ? 120 : 180,
                    formatter: isMobile ? undefined : function(v){ return v + 'h'; }
                } 
            },
            grid:   { borderColor: '#f0f3f9', strokeDashArray: 5 },
            legend: { show: false },
            dataLabels: { 
                enabled: true, 
                formatter: function(v){ return v > 0 ? v + 'h' : ''; },
                offsetX: isMobile ? -6 : 0,
                offsetY: isMobile ? 0 : -6, 
                style: { 
                    fontSize: isMobile ? '10px' : '11px', 
                    fontWeight: 800, 
                    colors: isMobile ? ['#fff'] : ['#3d4f61'], 
                    fontFamily: FONT 
                } 
            },
            tooltip: { 
                theme: 'light', 
                x: { show: false },
                custom: function(opts){
                    var i = opts.dataPointIndex, d = filteredPerf[i];
                    if (!d) return '';
                    return tip( tipTitle(d.name)
                              + tipRow('Hours worked', parseFloat(d.hours).toFixed(1)+'h', '#0891b2')
                              + tipRow('Check-in', d.check_in_time, '#000') );
                }
            }
        }).render();
    }

});
</script>

<?= $this->endSection() ?>
