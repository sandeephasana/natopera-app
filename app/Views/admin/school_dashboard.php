<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<?php
  // EB Garamond is loaded app-wide (layouts) — no extra font link needed.
  $short = function ($n) { $n = (float) $n; return $n >= 1000000 ? '$' . round($n / 1000000, 1) . 'M' : ($n >= 1000 ? '$' . round($n / 1000) . 'K' : '$' . number_format($n, 0)); };
  $hour  = (int) date('G');
  $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
  $logo  = session()->get('tenant_logo');
  $school= session()->get('tenant_name') ?: 'Your school';
  // V5.9.603 — name of the semester the KPI section is showing ("All Time (Total)" = no semester).
  $kpiSemName = 'All Time (Total)';
  foreach (($semesters ?? []) as $s) { if ((int) $s['id'] === (int) $selectedSemesterId && $selectedSemesterId !== null) { $kpiSemName = $s['name']; } }
?>
<style>
/* ══ V3.1.000 Ultra-Compact School Command Center ══ */
.sd { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:var(--bg-primary); min-height:100vh; padding:0 0 64px; color:var(--text-primary); }
.sd *, .sd *::before, .sd *::after { box-sizing:border-box; }

/* ── Reset Lists ─────────────────────────────────────────────────────── */
.sd ul, .sd ol, .sd li {
  list-style: none !important;
  margin: 0 !important;
  padding: 0 !important;
}

/* ── §1 Hero Command Center Header ───────────────────────────────────── */
.sd-hero {
  margin: 0 0 28px;
  padding: 24px 28px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 24px;
  box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.06);
  position: relative;
  overflow: hidden;
}

.sd-hero::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 4px;
  background: linear-gradient(90deg,#7dd3fc,#0ea5e9,#0369a1);
}

.sd-hero-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
}

.sd-hero-brand {
  display: flex;
  align-items: center;
  gap: 18px;
  min-width: 0;
}

.sd-avatar-wrap {
  position: relative;
  flex: 0 0 auto;
}

.sd-avatar {
  width: 58px;
  height: 58px;
  border-radius: 18px;
  object-fit: cover;
  display: block;
  border: 2px solid var(--border-color);
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
}

.sd-avatar-fallback {
  display: grid;
  place-items: center;
  font-weight: 900;
  font-size: 24px;
  color: #fff;
  background: var(--accent-grad);
}

.sd-live-badge {
  position: absolute;
  bottom: -2px; right: -2px;
  width: 14px; height: 14px;
  border-radius: 50%;
  background: #10b981;
  border: 2px solid var(--bg-card);
}

.sd-greeting-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.sd-greeting {
  font-size: 24px;
  font-weight: 900;
  letter-spacing: -0.4px;
  margin: 0;
  color: var(--text-primary);
}

.sd-status-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 13.5px;
  font-weight: 800;
  color: #059669;
  background: #ecfdf5;
  border: 1px solid #a7f3d0;
  padding: 3px 10px;
  border-radius: 20px;
}
html[data-bs-theme="dark"] .sd-status-chip {
  background: rgba(16, 185, 129, 0.15);
  border-color: rgba(16, 185, 129, 0.3);
  color: #34d399;
}

.sd-meta-row {
  font-size: 15px;
  font-weight: 600;
  color: var(--text-secondary);
  margin-top: 4px;
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.sd-meta-row i {
  color: var(--accent);
}

.sd-meta-row .dot {
  opacity: 0.4;
}

/* Semester Selector Widget */
.sd-semester-box {
  display: flex;
  flex-direction: column;
  gap: 4px;
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  padding: 9px 16px;
  border-radius: 16px;
  min-width: 260px;
}

.sd-sem-label {
  font-size: 12px;
  font-weight: 900;
  color: var(--text-secondary);
  letter-spacing: 0.8px;
  display: flex;
  align-items: center;
  gap: 5px;
}

.sd-sem-label i {
  color: var(--accent);
}

.sd-sem-select {
  background: transparent;
  border: none;
  color: var(--text-primary);
  font-family: inherit;
  font-size: 15.5px;
  font-weight: 800;
  cursor: pointer;
  outline: none;
  padding: 2px 0;
  width: 100%;
}

/* Quick Action Hub Bar */
.sd-actions-row {
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px solid var(--border-color);
}

.sd-actions-label {
  font-size: 12.5px;
  font-weight: 900;
  color: var(--text-secondary);
  letter-spacing: 0.8px;
  margin-bottom: 10px;
  display: flex;
  align-items: center;
  gap: 6px;
}

.sd-actions-label i {
  color: #f59e0b;
}

.sd-actions-list {
  display: flex;
  align-items: center;
  gap: 10px;
  overflow-x: auto;
  padding-bottom: 4px;
  scroll-behavior: smooth;
}

.sd-actions-list::-webkit-scrollbar {
  height: 4px;
}

.sd-actions-list::-webkit-scrollbar-thumb {
  background: var(--border-color);
  border-radius: 4px;
}

.sd-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  padding: 0 16px;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 700;
  text-decoration: none;
  white-space: nowrap;
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  color: var(--text-primary);
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  flex-shrink: 0;
}

.sd-btn:hover {
  transform: translateY(-2px);
  border-color: var(--accent);
  color: var(--accent);
  box-shadow: 0 6px 16px rgba(17,17,17, 0.12);
}

.sd-btn-primary {
  background: var(--accent-grad);
  color: #ffffff !important;
  border: none;
  box-shadow: 0 4px 14px rgba(17,17,17, 0.35);
}

.sd-btn-primary:hover {
  transform: translateY(-2px) scale(1.02);
  filter: brightness(1.08);
  box-shadow: 0 8px 22px rgba(17,17,17, 0.45);
}

/* ── Shell & Scaffolding ─────────────────────────────────────────────── */
.cc-wrap { padding: 0 28px; }
.cc-sec { margin-bottom: 28px; }
.cc-sec-hd { display: flex; align-items: center; gap: 12px; margin: 0 0 16px; }
.cc-sec-hd h2 { font-size: 15.5px; font-weight: 900; text-transform: uppercase; letter-spacing: .9px;
  color: var(--text-secondary); margin: 0; display: flex; align-items: center; gap: 8px; }
.cc-sec-hd h2::before { content: ''; display: block; width: 4px; height: 14px; border-radius: 4px; background: var(--accent); }
.cc-sec-hd .line { flex: 1; height: 1px; background: var(--border-color); opacity: .8; }
.cc-sec-hd a { font-size: 14px; font-weight: 800; color: var(--accent); text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
.cc-sec-hd a:hover { text-decoration: underline; }

.cc-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px;
  box-shadow: 0 4px 20px -4px rgba(0, 0, 0, .04); overflow: hidden; display: flex; flex-direction: column;
  transition: all .25s cubic-bezier(.16, 1, .3, 1); }
.cc-card:hover { box-shadow: 0 12px 32px -4px rgba(0, 0, 0, .09); border-color: rgba(14, 165, 233, .25); }
.cc-card-hd { display: flex; align-items: center; gap: 11px; padding: 18px 22px 12px; }
.cc-card-hd h3 { font-size: 17px; font-weight: 800; margin: 0; color: var(--text-primary); letter-spacing: -.2px; }
.cc-card-hd .ic { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; font-size: 19px; flex: 0 0 auto; }
.cc-card-hd .lnk { margin-left: auto; font-size: 13.5px; font-weight: 800; color: var(--accent);
  text-decoration: none; padding: 5px 12px; border-radius: 10px; background: var(--ic-purple); transition: all .2s ease; }
.cc-card-hd .lnk:hover { background: var(--accent); color: #fff; }
.cc-card-bd { padding: 8px 22px 22px; flex: 1; }
.cc-card-bd.scroll { max-height: 340px; overflow-y: auto; }
.cc-card-bd.scroll::-webkit-scrollbar { width: 5px; }
.cc-card-bd.scroll::-webkit-scrollbar-thumb { background: var(--border-color); border-radius: 4px; }

.cc-grid { display: grid; gap: 20px; }
.g-12 { grid-template-columns: repeat(12, 1fr); }
.s-7 { grid-column: span 7; } .s-5 { grid-column: span 5; }
.s-6 { grid-column: span 6; } .s-4 { grid-column: span 4; } .s-8 { grid-column: span 8; }
@media(max-width:1100px){ .s-7,.s-5,.s-6,.s-4,.s-8 { grid-column: span 12; } }

/* ── Compact Side-by-Side Semester KPIs ─────────────────────────────── */
.sd-kpi-grid {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 12px;
}
@media(max-width: 1300px) {
  .sd-kpi-grid { grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); }
}

.sd-kpi-card {
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 18px;
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  position: relative;
  overflow: hidden;
  transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
  box-shadow: 0 4px 16px -4px rgba(0, 0, 0, 0.03);
}

/* KPI cards are anchors (V2.2.003) — keep the exact card look, no link styling. */
a.sd-kpi-card { text-decoration: none; color: inherit; cursor: pointer; }
a.sd-kpi-card:focus-visible { outline: 2px solid #0ea5e9; outline-offset: 2px; }

.sd-kpi-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 4px;
  background: transparent;
  transition: background 0.2s ease;
}

.sd-kpi-purple::before { background: #2563eb; }
.sd-kpi-blue::before   { background: #0284c7; }
.sd-kpi-green::before  { background: #16a34a; }
.sd-kpi-red::before    { background: #dc2626; }
.sd-kpi-teal::before   { background: #0891b2; }
.sd-kpi-sky::before    { background: #0ea5e9; }
.sd-kpi-amber::before  { background: #d97706; }
.sd-kpi-pink::before   { background: #475569; }

.sd-kpi-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 24px -4px rgba(0, 0, 0, 0.08);
  border-color: rgba(14, 165, 233, 0.3);
}

.sd-kpi-row {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 8px;
}

.sd-kpi-ic {
  width: 36px;
  height: 36px;
  border-radius: 11px;
  display: grid;
  place-items: center;
  font-size: 20px;
  flex: 0 0 auto;
}

.sd-kpi-val {
  font-size: 26px;
  font-weight: 900;
  line-height: 1;
  color: var(--text-primary);
  letter-spacing: -0.5px;
  white-space: nowrap;
}

.sd-kpi-lbl {
  font-size: 15px;
  font-weight: 800;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sd-kpi-sub {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-secondary);
  margin-top: 2px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* ── Today's Attention Cards Overhaul ───────────────────────────────── */
.sd-attn-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
  gap: 12px;
}

.sd-attn-card {
  display: flex;
  flex-direction: column;
  padding: 14px 16px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 18px;
  box-shadow: 0 4px 16px -4px rgba(0, 0, 0, 0.03);
  text-decoration: none !important;
  position: relative;
  overflow: hidden;
  transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}

.sd-attn-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 4px;
  background: transparent;
  transition: background 0.2s ease;
}

.sd-attn-purple::before { background: #0284c7; }
.sd-attn-blue::before   { background: #0ea5e9; }
.sd-attn-green::before  { background: #16a34a; }
.sd-attn-red::before    { background: #dc2626; }
.sd-attn-teal::before   { background: #0891b2; }
.sd-attn-amber::before  { background: #d97706; }
.sd-attn-pink::before   { background: #475569; }

.sd-attn-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 24px -4px rgba(0, 0, 0, 0.08);
  border-color: rgba(14, 165, 233, 0.3);
}

.sd-attn-row {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 8px;
}

.sd-attn-ic {
  width: 36px;
  height: 36px;
  border-radius: 11px;
  display: grid;
  place-items: center;
  font-size: 20px;
  flex: 0 0 auto;
}

.sd-attn-n {
  font-size: 26px;
  font-weight: 900;
  line-height: 1;
  color: var(--text-primary);
  letter-spacing: -0.5px;
  white-space: nowrap;
}

.sd-attn-l {
  font-size: 15px;
  font-weight: 800;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sd-attn-s {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-secondary);
  margin-top: 2px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sd-attn-card.is-zero {
  opacity: 0.55;
}

.sd-attn-card.is-zero:hover {
  opacity: 1;
}

/* ── V5.9.603 — School Resources attention card: three linked figures ── */
.sd-attn-res { display: flex; flex-direction: column; }
.sd-attn-res .sd-attn-row { display: flex; align-items: center; gap: 10px; }
.sd-res-title { color: var(--text-primary); text-decoration: none; font-weight: 800; margin: 0 !important; }
.sd-res-title:hover { text-decoration: underline; }
.sd-attn-go-l { margin-left: auto; display: inline-flex; text-decoration: none; }
.sd-res-list { display: flex; flex-direction: column; gap: 4px; margin-top: 6px; }
.sd-res-list a { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; padding: 4px 8px; border-radius: 9px;
  text-decoration: none; color: var(--text-secondary); font-size: 13px; font-weight: 600; background: rgba(245, 158, 11, .07); }
.sd-res-list a:hover { background: rgba(245, 158, 11, .16); color: var(--text-primary); }
.sd-res-list b { color: var(--text-primary); font-weight: 800; white-space: nowrap; }
.sd-res-list em { font-style: normal; font-size: 11.5px; font-weight: 800; color: #d97706; margin-left: 3px; }
html[data-bs-theme="dark"] .sd-res-list em { color: #fbbf24; }

/* ── Flex List Item (Payments, Pending Fees, Enrollments) ───────────── */
.sd-list-item {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 12px 14px;
  border-radius: 14px;
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  margin-bottom: 8px;
  transition: all 0.2s ease;
}
.sd-list-item:hover {
  border-color: var(--accent);
  transform: translateX(2px);
}
.sd-list-item:last-child {
  margin-bottom: 0;
}
.sd-ava {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  font-weight: 800;
  font-size: 16px;
  flex: 0 0 auto;
}
.sd-list-info {
  flex: 1;
  min-width: 0;
}
.sd-list-title {
  font-size: 15.5px;
  font-weight: 800;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.sd-list-sub {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-secondary);
  margin-top: 2px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.sd-list-right {
  text-align: right;
  flex: 0 0 auto;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 2px;
}
.sd-amt {
  font-size: 16px;
  font-weight: 900;
}
.sd-amt.t-pos { color: #16a34a; }
.sd-amt.t-neg { color: #dc2626; }
html[data-bs-theme="dark"] .sd-amt.t-pos { color: #4ade80; }
html[data-bs-theme="dark"] .sd-amt.t-neg { color: #f87171; }
.sd-date {
  font-size: 13px;
  font-weight: 700;
  color: var(--text-secondary);
}

/* ── Attendance Summary Cells ────────────────────────────────────────── */
.sd-att-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
  padding: 4px 0;
}
.sd-att-cell {
  background: var(--bg-card-2);
  padding: 14px 16px;
  border-radius: 16px;
  border: 1px solid var(--border-color);
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.sd-att-top {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
}
.sd-att-n {
  font-size: 26px;
  font-weight: 900;
  line-height: 1;
}
.sd-att-l {
  font-size: 14px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--text-secondary);
}
.sd-att-bar {
  height: 6px;
  border-radius: 20px;
  background: var(--border-color);
  overflow: hidden;
}
.sd-att-bar span {
  display: block;
  height: 100%;
  border-radius: 20px;
}

/* ── Timeline Schedule ───────────────────────────────────────────────── */
.sd-tl {
  display: flex;
  flex-direction: column;
  gap: 12px;
  position: relative;
}
.sd-tl::before {
  content: '';
  position: absolute;
  left: 66px;
  top: 10px;
  bottom: 10px;
  width: 2px;
  background: var(--border-color);
}
.sd-tl-row {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 12px 14px;
  border-radius: 14px;
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  position: relative;
}
.sd-tl-time {
  width: 52px;
  flex: 0 0 auto;
  text-align: right;
}
.sd-tl-h {
  display: block;
  font-size: 15.5px;
  font-weight: 900;
  color: var(--text-primary);
}
.sd-tl-e {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--text-secondary);
  margin-top: 1px;
}
.sd-tl-dot {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: var(--border-color);
  flex: 0 0 auto;
  z-index: 1;
}
.sd-tl-row.is-live .sd-tl-dot {
  background: #0284c7;
  box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.25);
}
.sd-tl-body {
  flex: 1;
  min-width: 0;
}
.sd-tl-name {
  font-size: 16px;
  font-weight: 800;
  color: var(--text-primary);
  display: flex;
  align-items: center;
  gap: 8px;
}
.sd-tl-meta {
  display: flex;
  gap: 12px;
  font-size: 14px;
  font-weight: 600;
  color: var(--text-secondary);
  margin-top: 3px;
}
.sd-tl-act {
  flex: 0 0 auto;
}

/* ── Plan Usage Section Overhaul ─────────────────────────────────────── */
.sd-plan-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 14px;
}
.sd-plan-box {
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  border-radius: 16px;
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  transition: all 0.2s ease;
}
.sd-plan-box:hover {
  border-color: var(--accent);
  transform: translateY(-2px);
}
.sd-plan-box-wide {
  grid-column: 1 / -1;
}
.sd-plan-box-hd {
  display: flex;
  align-items: center;
  gap: 10px;
}
.sd-plan-ic {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  font-size: 18px;
  flex: 0 0 auto;
}
.sd-plan-lbl {
  font-size: 15px;
  font-weight: 800;
  color: var(--text-primary);
  flex: 1;
}
.sd-plan-pct {
  font-size: 14px;
  font-weight: 800;
  color: var(--text-secondary);
  background: var(--bg-card);
  padding: 3px 8px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
}
.sd-plan-val-row {
  display: flex;
  align-items: baseline;
  gap: 6px;
  margin-top: 2px;
}
.sd-plan-cur {
  font-size: 24px;
  font-weight: 900;
  line-height: 1;
  color: var(--text-primary);
  letter-spacing: -0.4px;
}
.sd-plan-max {
  font-size: 14px;
  font-weight: 700;
  color: var(--text-secondary);
}
.sd-plan-track {
  height: 8px;
  border-radius: 20px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  overflow: hidden;
  position: relative;
}
.sd-plan-fill {
  height: 100%;
  border-radius: 20px;
  transition: width 0.6s cubic-bezier(0.16, 1, 0.3, 1);
}

/* ── Empty State Component ───────────────────────────────────────────── */
.sd-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 32px 20px;
  background: var(--bg-card-2);
  border: 1px dashed var(--border-color);
  border-radius: 18px;
  margin: 6px 0;
}
.sd-empty-state.sd-empty-sm {
  padding: 20px 14px;
}
.sd-empty-icon {
  width: 48px;
  height: 48px;
  border-radius: 16px;
  display: grid;
  place-items: center;
  font-size: 26px;
  margin-bottom: 12px;
}
.sd-empty-title {
  font-size: 16px;
  font-weight: 800;
  color: var(--text-primary);
  margin-bottom: 4px;
}
.sd-empty-sub {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-secondary);
  max-width: 280px;
}

/* ── Smart Insights Cards ────────────────────────────────────────────── */
.cc-ins-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.cc-ins-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 18px;
  border-radius: 16px;
  border: 1px solid var(--border-color);
  transition: all 0.2s ease;
}
.cc-ins-card:hover {
  transform: translateX(3px);
  border-color: var(--accent);
}
.cc-ins-icon {
  width: 36px;
  height: 36px;
  border-radius: 11px;
  display: grid;
  place-items: center;
  font-size: 20px;
  flex: 0 0 auto;
  background: rgba(255,255,255,0.65);
}
html[data-bs-theme="dark"] .cc-ins-icon {
  background: rgba(0,0,0,0.25);
}
.cc-ins-text {
  flex: 1;
  font-size: 15.5px;
  font-weight: 700;
  color: var(--text-primary);
  line-height: 1.4;
}
.cc-ins-action {
  font-size: 14px;
  font-weight: 800;
  color: var(--accent);
  text-decoration: none !important;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  white-space: nowrap;
  padding: 6px 12px;
  border-radius: 10px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  transition: all 0.2s ease;
}
.cc-ins-action:hover {
  background: var(--accent);
  color: #ffffff !important;
  border-color: var(--accent);
}

/* ── Activity Feed Cards ─────────────────────────────────────────────── */
.cc-feed-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.cc-feed-card {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 12px 14px;
  border-radius: 14px;
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  transition: all 0.2s ease;
}
.cc-feed-card:hover {
  border-color: var(--accent);
  transform: translateX(2px);
}
.cc-feed-avatar {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  font-size: 20px;
  flex: 0 0 auto;
}
.cc-feed-content {
  flex: 1;
  min-width: 0;
}
.cc-feed-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}
.cc-feed-title {
  font-size: 15.5px;
  font-weight: 800;
  color: var(--text-primary);
}
.cc-feed-time {
  font-size: 13px;
  font-weight: 700;
  color: var(--text-secondary);
}
.cc-feed-desc {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-secondary);
  margin-top: 3px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* ── People Roster Section ───────────────────────────────────────────── */
.cc-people-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  margin-bottom: 18px;
}
.cc-mini-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 14px 10px;
  border-radius: 16px;
  border: 1px solid var(--border-color);
  text-decoration: none !important;
  transition: all 0.2s ease;
}
.cc-mini-card:hover {
  transform: translateY(-2px);
  border-color: var(--accent);
  box-shadow: 0 6px 16px rgba(0,0,0,0.06);
}
.cc-mini-num {
  font-size: 26px;
  font-weight: 900;
  line-height: 1;
}
.cc-mini-label {
  font-size: 12.5px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-top: 5px;
  text-align: center;
}

.cc-section-subtitle {
  font-size: 13px;
  font-weight: 900;
  letter-spacing: 0.8px;
  color: var(--text-secondary);
  margin: 18px 0 12px;
  display: flex;
  align-items: center;
  gap: 6px;
}
.cc-section-subtitle i {
  color: var(--accent);
}

.cc-person-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border-radius: 14px;
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  margin-bottom: 8px;
}
.cc-person-avatar {
  width: 38px;
  height: 38px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  font-weight: 900;
  font-size: 15.5px;
  flex: 0 0 auto;
}
.cc-person-info {
  flex: 1;
  min-width: 0;
}
.cc-person-name {
  font-size: 15.5px;
  font-weight: 800;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.cc-person-code {
  font-size: 13.5px;
  font-weight: 600;
  color: var(--text-secondary);
  margin-top: 1px;
}
.cc-person-bday {
  font-size: 14px;
  font-weight: 800;
  color: #475569;
  display: flex;
  align-items: center;
  gap: 4px;
  background: rgba(100, 116, 139,0.1);
  padding: 4px 10px;
  border-radius: 20px;
}

/* ── Mini Calendar Widget ────────────────────────────────────────────── */
.cc-cal-container {
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  border-radius: 18px;
  padding: 16px;
  margin-bottom: 18px;
}
.cc-cal-header {
  font-size: 16px;
  font-weight: 900;
  color: var(--text-primary);
  text-align: center;
  margin-bottom: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}
.cc-cal-weekdays {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 4px;
  margin-bottom: 8px;
  text-align: center;
  font-size: 13px;
  font-weight: 800;
  color: var(--text-secondary);
}
.cc-cal-days {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 4px;
}
.cc-cal-empty {
  aspect-ratio: 1;
}
.cc-cal-day {
  aspect-ratio: 1;
  display: grid;
  place-items: center;
  font-size: 14.5px;
  font-weight: 700;
  border-radius: 10px;
  color: var(--text-primary);
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  position: relative;
  transition: all 0.15s ease;
}
.cc-cal-day.is-today {
  background: var(--accent-grad) !important;
  color: #ffffff !important;
  font-weight: 900;
  border: none;
  box-shadow: 0 4px 14px rgba(17,17,17, 0.4);
}
.cc-cal-day.has-event::after {
  content: '';
  position: absolute;
  bottom: 3px;
  width: 5px;
  height: 5px;
  border-radius: 50%;
  background: #64748b;
}

.cc-event-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  border-radius: 14px;
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  margin-bottom: 8px;
}
.cc-event-icon {
  width: 38px;
  height: 38px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  font-size: 20px;
  flex: 0 0 auto;
}
.cc-event-info {
  flex: 1;
  min-width: 0;
}
.cc-event-name {
  font-size: 15.5px;
  font-weight: 800;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.cc-event-sub {
  font-size: 13.5px;
  font-weight: 600;
  color: var(--text-secondary);
  margin-top: 1px;
}
.cc-event-date {
  font-size: 14px;
  font-weight: 800;
  color: var(--accent);
  background: var(--ic-purple);
  padding: 4px 10px;
  border-radius: 10px;
  white-space: nowrap;
}

/* ── Student Alert Rows ──────────────────────────────────────────────── */
.sd-student-row {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 12px 14px;
  border-radius: 14px;
  background: var(--bg-card-2);
  border: 1px solid var(--border-color);
  margin-bottom: 8px;
}

/* ── Chips ──────────────────────────────────────────────────────────── */
.sd-chip {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 10px;
  border-radius: 8px;
  font-size: 13.5px;
  font-weight: 800;
  text-decoration: none !important;
}

/* ── Tone Pill Color Definitions ─────────────────────────────────────── */
.t-purple { background: rgba(37, 99, 235, 0.12); color: #2563eb; }
.t-blue   { background: rgba(14, 165, 233, 0.12); color: #0284c7; }
.t-green  { background: rgba(34, 197, 94, 0.12); color: #16a34a; }
.t-amber  { background: rgba(245, 158, 11, 0.12); color: #d97706; }
.t-red    { background: rgba(239, 68, 68, 0.12); color: #dc2626; }
.t-teal   { background: rgba(6, 182, 212, 0.12); color: #0891b2; }
.t-pink   { background: rgba(100, 116, 139, 0.12); color: #475569; }
.t-muted  { background: var(--bg-card-2); color: var(--text-secondary); }

html[data-bs-theme="dark"] .t-purple { background: rgba(37, 99, 235, 0.28); color: #93c5fd; }
html[data-bs-theme="dark"] .t-blue   { background: rgba(14, 165, 233, 0.22); color: #38bdf8; }
.t-sky { background: rgba(37, 99, 235, 0.10); color: #2563eb; }
html[data-bs-theme="dark"] .t-sky { background: rgba(59, 130, 246, 0.22); color: #93c5fd; }
html[data-bs-theme="dark"] .t-green  { background: rgba(34, 197, 94, 0.22); color: #4ade80; }
html[data-bs-theme="dark"] .t-amber  { background: rgba(245, 158, 11, 0.22); color: #fbbf24; }
html[data-bs-theme="dark"] .t-red    { background: rgba(239, 68, 68, 0.22); color: #f87171; }
html[data-bs-theme="dark"] .t-teal   { background: rgba(6, 182, 212, 0.22); color: #22d3ee; }
html[data-bs-theme="dark"] .t-pink   { background: rgba(100, 116, 139, 0.22); color: #94a3b8; }

/* ── Responsive ──────────────────────────────────────────────────────── */
.sd.is-loading .cc-refreshable { opacity:.45; transition:opacity .15s; pointer-events:none; }
@media(max-width:768px){
  .sd-hero { padding: 18px 20px; }
  .cc-wrap { padding: 0 18px; }
  .sd-hero-top { flex-direction: column; align-items: flex-start; }
  .sd-semester-box { width: 100%; min-width: 0; }
  .sd-actions-list { width: 100%; }
  .sd-att-grid, .cc-people-stats, .sd-plan-grid { grid-template-columns: repeat(1, 1fr); }
}

/* ══ Phone layout (V5.7.018, pass 3) — ≤600px only; desktop = V5.9.300 sidebar-summary block below ══
   Blue gradient header band with white type, white frosted cards below, notched "See more" KPI cards. */
.sd-date-eyebrow, .sd-meta-chip, .sd-hero-sub, .sd-status-banner, .sd-kpi-more, .sd-attn-go, .sd-att-m { display: none; }
@media(max-width:600px){
  /* ── Page canvas ── */
  .saas-shell .saas-main > .page-container > #sdRoot.sd { padding-left: 0 !important; padding-right: 0 !important; }
  #sdRoot.sd { --m-band: linear-gradient(180deg, #1e3a8a 0px, #2563eb 210px, #3b82f6 330px, #93c5fd 470px, #dbeafe 600px, #eef3fa 740px);
    background: var(--m-band) top / 100% 740px no-repeat, linear-gradient(180deg, #eef3fa, #f3f6fb);
    padding-bottom: 40px; }
  html[data-bs-theme="dark"] #sdRoot.sd {
    background: linear-gradient(180deg, #0b1a3f 0px, #1e3a8a 240px, #172554 460px, #121417 700px) top / 100% 700px no-repeat, #121417; }
  .cc-wrap { padding: 0 12px; }
  .cc-wrap[style] { padding-top: 10px !important; }

  /* shared surfaces */
  .cc-card, .sd-kpi-card, .sd-attn-card, .sd-status-banner, .sd-btn:not(.sd-btn-primary) {
    background: rgba(255, 255, 255, .86);
    -webkit-backdrop-filter: blur(16px) saturate(160%); backdrop-filter: blur(16px) saturate(160%);
    border: 1px solid rgba(255, 255, 255, .95);
    box-shadow: 0 12px 30px -18px rgba(30, 58, 138, .35);
  }
  html[data-bs-theme="dark"] .sd :is(.cc-card, .sd-kpi-card, .sd-attn-card, .sd-status-banner, .sd-btn:not(.sd-btn-primary)) {
    background: rgba(28, 31, 37, .78); border-color: rgba(255, 255, 255, .08); box-shadow: 0 12px 30px -18px rgba(0, 0, 0, .7); }
  .sd-list-item, .sd-tl-row, .sd-att-cell, .cc-person-card, .cc-ins-card, .cc-feed-card, .sd-plan-box {
    background: #f6f9fd; border: 1px solid #e8eef7; }
  html[data-bs-theme="dark"] .sd :is(.sd-list-item, .sd-tl-row, .sd-att-cell, .cc-person-card, .cc-ins-card, .cc-feed-card, .sd-plan-box) {
    background: rgba(255, 255, 255, .04); border-color: rgba(255, 255, 255, .07); }
  .sd :is(.sd-kpi-card, .sd-attn-card, .cc-card, .sd-list-item, .sd-plan-box, .sd-btn):hover { transform: none; }

  /* ── Header band (the hero card dissolves into the gradient) ── */
  .sd-hero { background: transparent; border: 0; box-shadow: none; border-radius: 0; padding: 6px 2px 4px; margin: 0 0 22px; overflow: visible; }
  .sd-hero::before { display: none; }
  .sd-hero-top { flex-direction: column; align-items: stretch; gap: 14px; }
  .sd-hero-brand { display: block; width: 100%; }
  .sd-avatar-wrap { position: absolute; top: 4px; right: 2px; }
  .sd-avatar { width: 46px; height: 46px; border-radius: 50%; border: 2px solid rgba(255, 255, 255, .9); box-shadow: 0 6px 16px -6px rgba(0,0,0,.4); }
  .sd-live-badge { width: 12px; height: 12px; border-color: #2563eb; }
  .sd-hero .sd-greeting .help-page-btn:not(.help-field-btn) { position: absolute; top: 9px; right: 58px; margin: 0;
    width: 36px; height: 36px; padding: 0; justify-content: center; font-size: 18px; color: #fff;
    background: rgba(255, 255, 255, .16); border: 1px solid rgba(255, 255, 255, .35); }
  .sd-hero .sd-greeting .help-page-btn:not(.help-field-btn)::after { content: none; }
  .sd-hero-info { display: flex; flex-direction: column; min-width: 0; }
  .sd-meta-row { order: -1; align-self: flex-start; max-width: calc(100% - 112px); margin: 4px 0 0; padding: 7px 14px; gap: 6px;
    border-radius: 999px; background: rgba(255, 255, 255, .14); border: 1px solid rgba(255, 255, 255, .38);
    color: #fff; font-size: 14px; font-weight: 700; flex-wrap: nowrap; }
  .sd-meta-row i { color: #fff; }
  .sd-meta-row .dot, .sd-meta-date, .sd-meta-chip { display: none; }
  .sd-meta-school { display: flex; align-items: center; gap: 6px; min-width: 0; }
  .sd-meta-school > span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
  .sd-greeting-row { display: block; margin-top: 20px; }
  .sd-greeting-row > .sd-status-chip { display: none; }
  .sd-date-eyebrow { display: block; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: rgba(255,255,255,.75); }
  .sd-greeting { font-size: 27px; line-height: 1.15; letter-spacing: -.3px; color: #fff !important; margin-top: 3px; overflow-wrap: anywhere; }
  .sd-hero-sub { display: block; margin-top: 5px; font-size: 15.5px; font-weight: 500; color: rgba(255, 255, 255, .85); }

  .sd-semester-box { min-width: 0; width: 100%; padding: 9px 14px; border-radius: 18px; gap: 1px;
    background: rgba(255, 255, 255, .14); border: 1px solid rgba(255, 255, 255, .32);
    -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px); }
  .sd-sem-label, .sd-sem-label i { color: rgba(255, 255, 255, .8); font-size: 11px; }
  .sd-sem-select { color: #fff; font-size: 15.5px; text-overflow: ellipsis; }
  .sd-sem-select option { color: #111; }
  html[data-bs-theme="dark"] .sd .sd-semester-box .sd-sem-select { background: transparent !important; color: #fff !important; border: 0 !important; }
  html[data-bs-theme="dark"] .sd .sd-semester-box { background: rgba(255,255,255,.08); border-color: rgba(255,255,255,.18); }

  /* status banner (like "All systems look good") */
  .sd-status-banner { display: flex; align-items: center; gap: 12px; margin-top: 14px; padding: 11px 12px 11px 11px;
    border-radius: 22px; text-decoration: none !important; color: var(--text-primary); }
  .sd-status-banner-ic { width: 46px; height: 46px; border-radius: 50%; flex: 0 0 auto; display: grid; place-items: center;
    font-size: 21px; color: #fff; background: linear-gradient(145deg, #38bdf8, #2563eb); box-shadow: 0 8px 18px -8px rgba(37, 99, 235, .8); }
  .sd-status-banner.has-items .sd-status-banner-ic { background: linear-gradient(145deg, #fbbf24, #ea580c); box-shadow: 0 8px 18px -8px rgba(234, 88, 12, .7); }
  .sd-status-banner-txt { flex: 1; min-width: 0; display: flex; flex-direction: column; }
  .sd-status-banner-txt strong { font-size: 16.5px; font-weight: 800; line-height: 1.2; }
  .sd-status-banner-txt span { font-size: 13px; color: var(--text-secondary); line-height: 1.3; margin-top: 2px;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .sd-status-banner-go { font-size: 22px; color: var(--text-secondary); flex: 0 0 auto; }

  /* quick actions: white tiles on the band, primary = deep navy */
  .sd-actions-row { margin-top: 18px; padding-top: 0; border-top: 0; }
  .sd-actions-label { color: rgba(255, 255, 255, .9); font-size: 11.5px; margin-bottom: 9px; }
  .sd-actions-label i { color: #fde68a; }
  .sd-actions-list { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; overflow: visible; padding: 0; }
  .sd-btn { flex-direction: column; justify-content: flex-start; height: auto; min-height: 80px; padding: 10px 3px 9px; gap: 6px;
    border-radius: 18px; font-size: 12.5px; font-weight: 700; line-height: 1.12; white-space: normal; text-align: center; color: var(--text-primary); }
  .sd-btn i { width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; font-size: 17px; line-height: 1;
    background: #e0f2fe; color: #0369a1; }
  html[data-bs-theme="dark"] .sd .sd-btn i { background: rgba(56, 189, 248, .14); color: #7dd3fc; }
  .sd-btn-primary, .sd-btn-primary:hover { background: linear-gradient(150deg, #0f172a, #1e3a8a); color: #fff !important;
    border: 1px solid rgba(255, 255, 255, .15); box-shadow: 0 12px 24px -14px rgba(15, 23, 42, .9); filter: none; }
  .sd-btn-primary i { background: rgba(255, 255, 255, .14); color: #fff; }

  /* ── Section headings: plain title case like "Agent Performance   See All" ── */
  .cc-sec { margin-bottom: 22px; }
  .cc-sec-hd { margin: 0 2px 10px; }
  .cc-sec-hd h2 { font-size: 20px; font-weight: 800; text-transform: none; letter-spacing: -.2px; color: var(--text-primary); }
  .cc-sec-hd h2::before, .cc-sec-hd .line { display: none; }
  .cc-sec-hd { justify-content: space-between; }
  .cc-sec-hd a { font-size: 14px; font-weight: 700; color: var(--text-secondary); }
  .cc-grid { gap: 12px; }

  /* ── Today's Attention: 2-up compact tiles — icon left, count + label beside it ── */
  .sd-attn-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
  .sd-attn-card { position: relative; display: grid; grid-template-columns: auto minmax(0, 1fr); grid-template-areas: "ic n" "ic l";
    column-gap: 10px; align-items: center; padding: 9px 22px 9px 10px; border-radius: 16px; }
  .sd-attn-card::before, .sd-kpi-card::before { display: none; }
  .sd-attn-row { display: contents; }
  .sd-attn-ic { grid-area: ic; width: 34px; height: 34px; border-radius: 50%; font-size: 16px; align-self: center; }
  .sd-attn-go { display: block; position: absolute; top: 7px; right: 7px; font-size: 13px; color: var(--text-secondary); }
  .sd-attn-n { grid-area: n; font-size: 20px; line-height: 1; align-self: end; }
  .sd-attn-l { grid-area: l; font-size: 13px; font-weight: 600; color: var(--text-secondary); margin-top: 3px; align-self: start;
    line-height: 1.15; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sd-attn-s { display: none; }
  .sd-attn-card.is-zero { opacity: .55; }
  .sd-attn-grid > .sd-attn-card:last-child:nth-child(odd) { grid-column: 1 / -1; grid-template-columns: auto 1fr auto;
    grid-template-areas: "ic l n"; column-gap: 10px; padding-right: 30px; }
  .sd-attn-grid > .sd-attn-card:last-child:nth-child(odd) .sd-attn-n { align-self: center; }
  .sd-attn-grid > .sd-attn-card:last-child:nth-child(odd) .sd-attn-l { margin-top: 0; align-self: center; font-size: 14px; color: var(--text-primary); }
  .sd-attn-grid > .sd-attn-card:last-child:nth-child(odd) .sd-attn-go { top: 50%; transform: translateY(-50%); right: 10px; }
  /* V5.9.603 — School Resources card keeps its own stacked layout on phones */
  .sd-attn-grid > .sd-attn-res { display: flex !important; flex-direction: column; grid-column: 1 / -1; padding: 10px 12px; }
  .sd-attn-grid > .sd-attn-res .sd-attn-row { display: flex; }
  .sd-attn-grid > .sd-attn-res .sd-attn-go { position: static; transform: none; }
  .sd-attn-grid > .sd-attn-res .sd-res-title { font-size: 14px; color: var(--text-primary); white-space: nowrap; }
  .sd-res-list { flex-direction: row; flex-wrap: wrap; } .sd-res-list a { flex: 1 1 140px; }

  /* ── Semester KPIs: compact cards — icon left, label + value beside it, small notched "See more" tab ── */
  .sd-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
  .sd-kpi-card { display: grid; grid-template-columns: auto minmax(0, 1fr); grid-template-areas: "ic lbl" "ic val";
    column-gap: 10px; align-items: center; padding: 11px 11px 32px; border-radius: 20px; min-height: 0; }
  .sd-kpi-row { display: contents; }
  .sd-kpi-ic { grid-area: ic; width: 36px; height: 36px; border-radius: 50%; font-size: 17px; }
  .sd-kpi-lbl { grid-area: lbl; margin-top: 0; font-size: 13px; font-weight: 700; color: var(--text-secondary); align-self: end;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sd-kpi-val { grid-area: val; font-size: 22px; line-height: 1.1; margin-top: 1px; align-self: start; }
  .sd-kpi-sub { display: none; }
  .sd-kpi-more { --tab: #e6effc; display: inline-flex; align-items: center; gap: 3px; position: absolute; right: 0; bottom: 0;
    padding: 4px 11px 6px 12px; border-radius: 13px 0 0 0; background: var(--tab);
    font-size: 11.5px; font-weight: 800; color: #1d4ed8; }
  .sd-kpi-more i { font-size: 13px; }
  .sd-kpi-more::before, .sd-kpi-more::after { content: ''; position: absolute; width: 13px; height: 13px;
    background: radial-gradient(circle at 0 0, transparent 12.5px, var(--tab) 13px); }
  .sd-kpi-more::before { right: 0; top: -13px; }
  .sd-kpi-more::after { left: -13px; bottom: 0; }
  html[data-bs-theme="dark"] .sd .sd-kpi-more { --tab: rgba(59, 130, 246, .2); color: #bfdbfe; }
  /* first KPI = featured, deep blue */
  .sd-kpi-grid > .sd-kpi-card:first-child { background: linear-gradient(150deg, #1e3a8a, #2563eb); border-color: rgba(255,255,255,.2); }
  html[data-bs-theme="dark"] .sd .sd-kpi-grid > .sd-kpi-card:first-child { background: linear-gradient(150deg, #1e3a8a, #2563eb); border-color: rgba(255,255,255,.14); }
  .sd-kpi-grid > .sd-kpi-card:first-child :is(.sd-kpi-val) { color: #fff; }
  .sd-kpi-grid > .sd-kpi-card:first-child :is(.sd-kpi-lbl) { color: rgba(255,255,255,.8); }
  .sd-kpi-grid > .sd-kpi-card:first-child .sd-kpi-ic { background: rgba(255,255,255,.16); color: #fff; }
  .sd-kpi-grid > .sd-kpi-card:first-child .sd-kpi-more { --tab: rgba(255,255,255,.18); color: #fff; }
  /* odd one out spans the row: everything on one line, tab on the right */
  .sd-kpi-grid > .sd-kpi-card:last-child:nth-child(odd) { grid-column: 1 / -1; grid-template-columns: auto 1fr auto;
    grid-template-areas: "ic lbl val"; padding-bottom: 11px; padding-right: 104px; }
  .sd-kpi-grid > .sd-kpi-card:last-child:nth-child(odd) :is(.sd-kpi-lbl, .sd-kpi-val) { align-self: center; margin: 0; }
  .sd-kpi-grid > .sd-kpi-card:last-child:nth-child(odd) .sd-kpi-more { top: 0; bottom: 0; border-radius: 13px 0 0 13px; padding: 0 12px; }
  .sd-kpi-grid > .sd-kpi-card:last-child:nth-child(odd) .sd-kpi-more::before,
  .sd-kpi-grid > .sd-kpi-card:last-child:nth-child(odd) .sd-kpi-more::after { display: none; }

}
/* V5.9.300 — card internals (lists, timeline, insights, segmented bars, plan rings) are shared with desktop */
@media all {
  /* ── Content cards ── */
  .cc-card { border-radius: 24px; }
  .cc-card-hd { padding: 15px 15px 8px; gap: 10px; }
  .cc-card-hd h3 { font-size: 17.5px; }
  .cc-card-hd .ic { width: 34px; height: 34px; border-radius: 50%; font-size: 17px; }
  .cc-card-hd .lnk { font-size: 13px; padding: 5px 12px; border-radius: 999px; }
  .cc-card-bd { padding: 4px 13px 13px; }
  .cc-card-bd[style] { padding: 8px 13px 13px !important; }
  .cc-card-bd.scroll { max-height: 330px; }

  .sd-list-item { gap: 11px; padding: 10px 11px; border-radius: 16px; margin-bottom: 7px; }
  .sd-ava { width: 38px !important; height: 38px !important; border-radius: 50% !important; font-size: 14px !important; flex: 0 0 auto; }
  .sd-list-title { font-size: 15px; }
  .sd-list-sub { font-size: 12.5px; }

  .sd-tl { gap: 8px; }
  .sd-tl::before, .sd-tl-dot { display: none; }
  .sd-tl-row { display: grid; grid-template-columns: 48px minmax(0, 1fr) auto; align-items: start; gap: 10px; padding: 11px; border-radius: 16px; }
  .sd-tl-time { width: auto; text-align: left; padding-top: 1px; }
  .sd-tl-h { font-size: 15px; }
  .sd-tl-e { font-size: 12px; }
  .sd-tl-name { font-size: 15px; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .sd-tl-meta { flex-wrap: wrap; gap: 2px 10px; font-size: 12.5px; margin-top: 4px; }
  .sd-tl-meta span { white-space: nowrap; max-width: 100%; overflow: hidden; text-overflow: ellipsis; }
  .sd-tl-act .sd-chip { font-size: 12px; padding: 3px 9px; border-radius: 999px; }

  .sd-att-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 8px; }
  .sd-att-cell { padding: 11px 12px; border-radius: 16px; }
  .sd-att-n { font-size: 22px; }
  .sd-att-l { font-size: 11.5px; }
  .cc-people-stats { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; gap: 8px; }
  .cc-mini-card { padding: 10px 6px; border-radius: 16px; }
  .cc-mini-num { font-size: 20px; }
  .cc-mini-label { font-size: 10.5px; letter-spacing: .3px; line-height: 1.2; }

  .cc-ins-list, .cc-feed-list { gap: 7px; }
  .cc-ins-card, .cc-feed-card { padding: 10px 11px; gap: 10px; border-radius: 16px; margin-bottom: 7px; }
  .cc-ins-card { flex-wrap: wrap; }
  .cc-ins-icon, .cc-feed-avatar { width: 34px; height: 34px; border-radius: 50%; font-size: 16px; }
  .cc-ins-text { flex: 1 1 0; min-width: 0; font-size: 14px; line-height: 1.3; }
  .cc-ins-action { font-size: 12.5px; padding: 4px 11px; border-radius: 999px; margin-left: auto; }
  .cc-feed-title { font-size: 15px; }
  .cc-feed-desc, .cc-feed-time { font-size: 12.5px; }

  .sd-plan-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 8px; }
  .sd-plan-box { padding: 11px 12px; border-radius: 16px; gap: 6px; }
  .sd-plan-box-wide { grid-column: 1 / -1; }
  .sd-plan-box-hd { gap: 7px; }
  .sd-plan-ic { width: 30px; height: 30px; border-radius: 50%; font-size: 15px; }
  .sd-plan-lbl { font-size: 14px; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .sd-plan-pct { font-size: 11.5px; padding: 1px 7px; border-radius: 999px; }
  .sd-plan-cur { font-size: 21px; }
  .sd-plan-max { font-size: 12px; }
  /* ══ Lower sections, pass 4 — "Recent Task Runs" style lists, segmented bars, rings ══ */
  /* card header links read like "View All" */
  .cc-card-hd .lnk { background: none; color: var(--text-secondary); font-size: 14px; font-weight: 700; padding: 4px 2px; }
  .cc-card-hd .lnk::after { content: ' ›'; }
  .cc-sec-hd a { color: var(--text-secondary) !important; font-weight: 700; }

  /* list rows: no boxes, hairline dividers, round icon discs */
  .sd-list-item, .cc-ins-card, .cc-feed-card, .cc-person-card {
    background: transparent !important; border: 0 !important; border-bottom: 1px solid rgba(148, 163, 184, .22) !important;
    border-radius: 0 !important; margin: 0 !important; padding: 12px 2px !important; box-shadow: none !important; }
  :is(.sd-list-item, .cc-ins-card, .cc-feed-card, .cc-person-card):last-child,
  .cc-card-bd.scroll :is(.sd-list-item, .cc-feed-card, .cc-person-card):nth-child(5 of :is(.sd-list-item, .cc-feed-card, .cc-person-card)) { border-bottom: 0 !important; }
  .sd-ava, .cc-feed-avatar, .cc-ins-icon, .cc-person-avatar { width: 44px !important; height: 44px !important; border-radius: 50% !important; }
  .sd-list-title { font-size: 15.5px; }
  .sd-list-sub { font-size: 13px; color: var(--text-secondary); }
  .sd-list-right { text-align: right; }
  /* phones show the first five rows instead of an inner scroll box */
  .cc-card-bd.scroll { max-height: none; overflow: visible; }
  .cc-card-bd.scroll :is(.sd-list-item, .cc-feed-card, .cc-person-card):nth-child(n+6 of :is(.sd-list-item, .cc-feed-card, .cc-person-card)) { display: none; }

  /* Smart Insights: icon | sentence with the action as a link underneath */
  .cc-ins-card { display: grid !important; grid-template-columns: auto minmax(0, 1fr) auto; grid-template-areas: "ic txt go" "ic act go";
    column-gap: 12px; row-gap: 3px; align-items: center; color: var(--text-primary) !important; text-decoration: none; }
  .cc-ins-icon { grid-area: ic; font-size: 19px !important; background: rgba(148, 163, 184, .16) !important; }
  .cc-ins-card.t-danger .cc-ins-icon  { color: #dc2626; background: rgba(239, 68, 68, .12) !important; }
  .cc-ins-card.t-warning .cc-ins-icon { color: #d97706; background: rgba(245, 158, 11, .14) !important; }
  .cc-ins-card.t-success .cc-ins-icon { color: #16a34a; background: rgba(34, 197, 94, .13) !important; }
  .cc-ins-card.t-info .cc-ins-icon    { color: #0284c7; background: rgba(14, 165, 233, .13) !important; }
  .cc-ins-text { grid-area: txt; font-size: 15px !important; font-weight: 700; line-height: 1.3; color: var(--text-primary); }
  .cc-ins-action { grid-area: act; justify-self: start; background: none !important; border: 0 !important; box-shadow: none !important;
    padding: 0 !important; margin: 0 !important; font-size: 13px !important; font-weight: 700; color: var(--accent, #0284c7) !important; }
  .cc-ins-card::after { content: '›'; grid-area: go; font-size: 24px; line-height: 1; color: var(--text-secondary); }

  /* Activity feed */
  .cc-feed-card { gap: 12px !important; align-items: center; }
  .cc-feed-avatar { font-size: 19px !important; }
  .cc-feed-title { font-size: 15px; }
  .cc-feed-time { font-size: 12.5px; color: var(--text-secondary); font-weight: 600; }
  .cc-feed-desc { font-size: 13px; color: var(--text-secondary); }

  /* big stat + segmented bar (Collection Rate, Revenue Mix, Attendance Summary) */
  .cc-rate-top, .sd-seg-top, .sd-att-m-top { display: flex; align-items: baseline; flex-wrap: wrap; gap: 4px 10px; margin: 2px 2px 14px; }
  .cc-rate-v, .sd-seg-v, .sd-att-m-v { font-size: 38px; font-weight: 800; line-height: 1; letter-spacing: -.6px; color: var(--text-primary); }
  .cc-rate-l, .sd-seg-l, .sd-att-m-l { font-size: 14px; font-weight: 600; color: var(--text-secondary); }
  .cc-rate-trk { display: none; }
  .sd-seg-bar, .sd-att-m-bar { display: flex; gap: 5px; height: 46px; }
  .sd-seg-bar span, .sd-att-m-bar span { min-width: 10px; border-radius: 12px; position: relative; overflow: hidden; }
  .sd-seg-bar span::after, .sd-att-m-bar span::after { content: ''; position: absolute; inset: 0;
    background: repeating-linear-gradient(135deg, rgba(255,255,255,.18) 0 6px, transparent 6px 12px); }
  .sd-seg-bar span.is-empty { flex: 1; background: rgba(148, 163, 184, .2); }
  .sd-seg-legend, .sd-att-m-legend { display: flex; flex-wrap: wrap; gap: 8px 16px; margin: 14px 2px 2px; font-size: 13px; font-weight: 600; color: var(--text-secondary); }
  .sd-seg-legend span, .sd-att-m-legend span { display: inline-flex; align-items: center; gap: 6px; }
  .sd-seg-legend i, .sd-att-m-legend i { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }
  .sd-seg-legend b, .sd-att-m-legend b { color: var(--text-primary); font-weight: 800; }
  .sd-att-grid { display: none !important; }
  .sd-att-m { display: block; }

  /* charts: trim the empty space Apex leaves around small charts */
  #revChart, #enrollChart, #attChart, #classChart { margin: -6px -6px -12px -4px; }

  /* Plan usage: rows with a progress ring, like the reference percentage rings */
  .sd-plan-grid { display: block !important; }
  .sd-plan-box { display: grid !important; grid-template-columns: auto minmax(0, 1fr) auto; grid-template-areas: "ic lbl pct" "ic val pct";
    column-gap: 12px; row-gap: 1px; align-items: center; background: transparent !important; border: 0 !important;
    border-bottom: 1px solid rgba(148, 163, 184, .22) !important; border-radius: 0 !important; padding: 11px 2px !important; }
  .sd-plan-box-hd, .sd-plan-val-row { display: contents; }
  .sd-plan-ic { grid-area: ic; width: 44px !important; height: 44px !important; font-size: 19px !important; }
  .sd-plan-lbl { grid-area: lbl; font-size: 15px !important; }
  .sd-plan-val-row .sd-plan-cur, .sd-plan-val-row .sd-plan-max { grid-area: val; }
  .sd-plan-val-row { display: flex !important; grid-area: val; align-items: baseline; gap: 4px; margin: 0; }
  .sd-plan-cur { font-size: 17px !important; }
  .sd-plan-max { font-size: 13px !important; }
  .sd-plan-box:not(.sd-plan-box-wide) .sd-plan-track { display: none; }
  .sd-plan-box:not(.sd-plan-box-wide) .sd-plan-pct { grid-area: pct; width: 50px; height: 50px; padding: 0 !important; border: 0 !important;
    border-radius: 50% !important; display: grid; place-items: center; font-size: 12.5px !important; font-weight: 800; color: var(--text-primary);
    background: radial-gradient(closest-side, var(--m-ring-hole, #fff) 76%, transparent 78% 100%),
                conic-gradient(#2563eb calc(var(--p, 0) * 1%), rgba(148, 163, 184, .25) 0) !important; }
  html[data-bs-theme="dark"] .sd { --m-ring-hole: #1f2228; }
  .sd-plan-box-wide { grid-template-areas: "ic lbl pct" "trk trk trk"; border-bottom: 0 !important; }
  .sd-plan-box-wide .sd-plan-pct { grid-area: pct; font-size: 12px !important; border-radius: 999px !important; }
  .sd-plan-box-wide .sd-plan-track { grid-area: trk; margin-top: 10px !important; height: 8px; }
}

/* ═════ V5.8.200 — phone glass cards; the modern chart styles (.mc-*) apply at every width (V5.9.300) ═════ */
@media (max-width: 600px) {
  /* soft colour blobs down the page so the frosted cards have something to blur */
  #sdRoot.sd { background:
      radial-gradient(420px 320px at 8% 24%, rgba(56, 189, 248, .22), transparent 70%),
      radial-gradient(380px 300px at 96% 38%, rgba(37, 99, 235, .16), transparent 70%),
      radial-gradient(420px 320px at 4% 56%, rgba(14,165,233, .13), transparent 70%),
      radial-gradient(400px 320px at 98% 72%, rgba(14, 165, 233, .18), transparent 70%),
      radial-gradient(420px 320px at 10% 90%, rgba(37, 99, 235, .12), transparent 70%),
      var(--m-band) top / 100% 740px no-repeat, linear-gradient(180deg, #eef3fa, #f3f6fb) !important; }
  html[data-bs-theme="dark"] #sdRoot.sd { background:
      radial-gradient(420px 320px at 8% 26%, rgba(56, 189, 248, .10), transparent 70%),
      radial-gradient(380px 300px at 96% 44%, rgba(37, 99, 235, .14), transparent 70%),
      radial-gradient(420px 320px at 6% 66%, rgba(14,165,233, .10), transparent 70%),
      radial-gradient(400px 320px at 96% 86%, rgba(14, 165, 233, .10), transparent 70%),
      linear-gradient(180deg, #0b1a3f 0px, #1e3a8a 240px, #172554 460px, #121417 700px) top / 100% 700px no-repeat, #121417 !important; }
  /* frosted glass cards */
  .sd .cc-card { background: linear-gradient(160deg, rgba(255, 255, 255, .72), rgba(255, 255, 255, .5)) !important;
    -webkit-backdrop-filter: blur(22px) saturate(170%); backdrop-filter: blur(22px) saturate(170%);
    border: 1px solid rgba(255, 255, 255, .85) !important;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .9), 0 18px 40px -26px rgba(30, 58, 138, .55) !important; }
  html[data-bs-theme="dark"] .sd .cc-card { background: linear-gradient(160deg, rgba(40, 44, 54, .66), rgba(24, 27, 34, .5)) !important;
    border-color: rgba(255, 255, 255, .09) !important; box-shadow: inset 0 1px 0 rgba(255, 255, 255, .06), 0 18px 40px -26px rgba(0, 0, 0, .9) !important; }

}
@media all {
  /* shared bits */
  .mc-big { font-size: 34px; font-weight: 800; line-height: 1; letter-spacing: -.6px; color: var(--text-primary); }
  .mc-sub { flex: 1 1 100%; font-size: 13.5px; font-weight: 600; color: var(--text-secondary); margin-top: 4px; }
  .mc-chip { display: inline-flex; align-items: center; gap: 2px; padding: 3px 9px 3px 6px; border-radius: 999px; font-size: 12.5px; font-weight: 800; }
  .mc-chip.up { background: rgba(22, 163, 74, .12); color: #15803d; } .mc-chip.down { background: rgba(239, 68, 68, .12); color: #b91c1c; }
  html[data-bs-theme="dark"] .mc-chip.up { color: #4ade80; } html[data-bs-theme="dark"] .mc-chip.down { color: #f87171; }
  .mc-empty { padding: 26px 0; text-align: center; color: var(--text-secondary); }

  /* trend cards */
  .mc-trend-top { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; margin: 2px 2px 4px; }
  .mc-trend-plot { margin: 0 -6px -6px; }
  .mc-tip { padding: 9px 12px; border-radius: 14px; background: rgba(15, 23, 42, .88); color: #fff; backdrop-filter: blur(10px);
    display: grid; gap: 1px; font-family: 'EB Garamond', Garamond, serif; box-shadow: 0 12px 24px -12px rgba(15, 23, 42, .7); }
  .mc-tip span { font-size: 11.5px; opacity: .7; font-weight: 700; } .mc-tip b { font-size: 20px; line-height: 1.1; } .mc-tip em { font-style: normal; font-size: 11.5px; opacity: .7; }
  .sd .apexcharts-tooltip { background: transparent !important; border: 0 !important; box-shadow: none !important; }

  /* collection-rate gauge */
  #sdRate { display: none !important; }
  .mc-gauge { display: grid; gap: 18px; }
  .mc-gauge-svg { position: relative; width: min(100%, 280px); margin: 4px auto 0; }
  .mc-gauge-svg svg { display: block; width: 100%; height: auto; overflow: visible; }
  .mc-gauge-c { position: absolute; left: 22%; right: 22%; bottom: 0; text-align: center; display: grid; }
  .mc-gauge-c b { font-size: 36px; font-weight: 800; line-height: 1; letter-spacing: -.6px; color: var(--text-primary); }
  .mc-gauge-c span { font-size: 12.5px; font-weight: 700; color: var(--text-secondary); line-height: 1.2; margin-top: 4px; }
  .mc-gauge-leg { list-style: none; margin: 0; padding: 12px 0 0; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
    border-top: 1px solid rgba(148, 163, 184, .22); }
  .mc-gauge-leg li { display: grid; justify-items: center; gap: 3px; text-align: center; padding: 0 4px; border-right: 1px solid rgba(148, 163, 184, .18); }
  .mc-gauge-leg li:last-child { border-right: 0; }
  .mc-gauge-leg i { width: 18px; height: 4px; border-radius: 4px; }
  .mc-gauge-leg span { font-size: 12.5px; font-weight: 700; color: var(--text-secondary); }
  .mc-gauge-leg b { font-size: 16px; font-weight: 800; color: var(--text-primary); white-space: nowrap; }

  /* revenue-mix tiles */
  .mc-tiles-top { display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 10px; margin: 2px 2px 12px; }
  .mc-tiles-top .mc-sub { flex: 0 1 auto; margin: 0; }
  .mc-tiles { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
  .mc-tiles[data-n="3"] { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .mc-tiles[data-n="1"] { grid-template-columns: minmax(0, 1fr); }
  .mc-tile { display: grid; gap: 3px; padding: 11px 11px 12px; border-radius: 18px; background: rgba(255, 255, 255, .6);
    border: 1px solid rgba(255, 255, 255, .9); box-shadow: inset 0 1px 0 rgba(255, 255, 255, .9); text-align: center; }
  html[data-bs-theme="dark"] .mc-tile { background: rgba(255, 255, 255, .04); border-color: rgba(255, 255, 255, .07); box-shadow: none; }
  .mc-dash { justify-self: center; width: 22px; height: 4px; border-radius: 4px; margin-bottom: 4px; }
  .mc-tile-l { font-size: 12.5px; font-weight: 700; color: var(--text-secondary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .mc-tile-v { font-size: 18px; font-weight: 800; color: var(--text-primary); white-space: nowrap; }
  .mc-tile-p { font-size: 11.5px; font-weight: 600; color: var(--text-secondary); }
  .mc-tile-bar { height: 10px; border-radius: 6px; margin-top: 6px; overflow: hidden;
    background: repeating-linear-gradient(135deg, rgba(148, 163, 184, .22) 0 4px, rgba(148, 163, 184, .08) 4px 8px); }
  .mc-tile-bar i { display: block; height: 100%; border-radius: 6px; }

  /* top classes ranked list */
  .mc-rank { list-style: none; margin: 0; padding: 0; display: grid; gap: 4px; }
  .mc-rank li { display: grid; grid-template-columns: 28px minmax(0, 1fr) auto; align-items: center; gap: 10px; padding: 9px 2px;
    border-bottom: 1px solid rgba(148, 163, 184, .18); }
  .mc-rank li:last-child { border-bottom: 0; }
  .mc-rank-n { width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; font-size: 13px; font-weight: 800;
    background: rgba(37, 99, 235, .1); color: #1d4ed8; }
  .mc-rank li:first-child .mc-rank-n { background: linear-gradient(145deg, #1e3a8a, #2563eb); color: #fff; }
  html[data-bs-theme="dark"] .mc-rank-n { background: rgba(96, 165, 250, .14); color: #93c5fd; }
  .mc-rank-b { display: grid; gap: 6px; min-width: 0; }
  .mc-rank-t { font-size: 14px; font-weight: 700; color: var(--text-primary); line-height: 1.25;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .mc-rank-trk { height: 8px; border-radius: 6px; background: rgba(148, 163, 184, .18); overflow: hidden; }
  .mc-rank-trk i { display: block; height: 100%; border-radius: 6px; background: linear-gradient(90deg, #38bdf8, #2563eb); }
  .mc-rank-v { display: grid; justify-items: end; font-size: 18px; font-weight: 800; color: var(--text-primary); line-height: 1; }
  .mc-rank-v small { font-size: 10.5px; font-weight: 700; color: var(--text-secondary); margin-top: 3px; }

  /* plan-usage rings: gradient sweep */
  .sd-plan-box:not(.sd-plan-box-wide) .sd-plan-pct {
    background: radial-gradient(closest-side, var(--m-ring-hole, #fff) 72%, transparent 74% 100%),
                conic-gradient(#60a5fa 0, #2563eb calc(var(--p, 0) * 1%), rgba(148, 163, 184, .22) 0) !important; }
  .sd .sd-plan-box { --m-ring-hole: rgba(255, 255, 255, .96); }
  html[data-bs-theme="dark"] .sd .sd-plan-box { --m-ring-hole: #23262e; }
}
/* ═════ V5.9.500 — desktop/tablet "Iris" dashboard (≥601px). Phone (≤600px) keeps its own app layout above.
   Light = lavender glass (CRM / marketing references) · Dark = neon glass (ops / focus references).
   Welcome hero with orbit art · KPI cards with sparklines + trend chips · pipeline attention row ·
   aligned 12-column card grid (charts, ring, donut legend, table-style lists). ═════ */
.sd-hero-art { display: none; }
@media (max-width: 600px) {
  .sd-bento { display: contents; }
}
@media (min-width: 601px) {
  #sdRoot.sd {
    --ix-1: #0284c7; --ix-2: #0ea5e9; --ix-3: #0ea5e9; --ix-ok: #10b981; --ix-warn: #f59e0b; --ix-bad: #f43f5e;
    --ix-grad: linear-gradient(135deg, #0284c7 0%, #0ea5e9 55%, #3db1ff 100%);
    --ix-card: rgba(255, 255, 255, .78); --ix-line: rgba(14,165,233, .12); --ix-soft: rgba(14,165,233, .06);
    --ix-shadow: 0 1px 0 rgba(255, 255, 255, .9) inset, 0 18px 40px -28px rgba(7,89,133, .35);
    background:
      radial-gradient(700px 420px at 92% -6%, rgba(61,177,255, .16), transparent 70%),
      radial-gradient(640px 420px at 6% 2%, rgba(14, 165, 233, .12), transparent 70%),
      radial-gradient(760px 520px at 50% 60%, rgba(125,211,252, .08), transparent 70%),
      linear-gradient(180deg, #f2f8ff 0, #f0f6fc 520px, #f5f7fa 1200px);
  }
  html[data-bs-theme="dark"] #sdRoot.sd {
    --ix-card: rgba(13,23,38, .72); --ix-line: rgba(56,189,248, .2); --ix-soft: rgba(56,189,248, .1);
    --ix-shadow: 0 0 0 1px rgba(56,189,248, .06) inset, 0 20px 44px -26px rgba(0, 0, 0, .9), 0 0 32px -18px rgba(14,165,233, .45);
    background:
      radial-gradient(700px 420px at 92% -6%, rgba(61,177,255, .22), transparent 70%),
      radial-gradient(640px 420px at 4% 4%, rgba(34, 211, 238, .14), transparent 70%),
      radial-gradient(800px 560px at 50% 62%, rgba(2,132,199, .12), transparent 70%),
      #07111f;
  }
  .cc-wrap { padding: 0 26px; max-width: 1720px; margin: 0 auto; }
  .cc-wrap[style] { padding-top: 22px !important; }

  /* shared glass surface */
  .sd-hero, .sd-kpi-card, .sd-board .cc-card, .sd-bento #sdAttention {
    background: var(--ix-card); border: 1px solid var(--ix-line); box-shadow: var(--ix-shadow);
    -webkit-backdrop-filter: blur(18px) saturate(150%); backdrop-filter: blur(18px) saturate(150%);
  }

  /* ── welcome hero ── */
  .sd-bento { display: block; }
  .sd-bento > .cc-sec { margin-bottom: 18px; }
  .sd-bento .cc-sec-hd { display: none; }
  .sd-hero { display: grid; grid-template-columns: minmax(0, 1fr) minmax(300px, 380px);
    grid-template-areas: "brand side" "actions actions"; column-gap: 28px; row-gap: 10px;
    margin: 0 0 18px; padding: 26px 30px 22px; border-radius: 28px; overflow: hidden;
    background: radial-gradient(520px 300px at 78% 50%, rgba(61,177,255, .16), transparent 70%),
                radial-gradient(420px 260px at 0 0, rgba(14, 165, 233, .10), transparent 70%), var(--ix-card); }
  html[data-bs-theme="dark"] .sd-hero { background: radial-gradient(520px 300px at 78% 50%, rgba(61,177,255, .28), transparent 70%),
                radial-gradient(420px 260px at 0 0, rgba(34, 211, 238, .14), transparent 70%), var(--ix-card); }
  .sd-hero::before { display: none; }
  .sd-hero > * { position: relative; z-index: 1; }
  .sd-hero-art { display: block; position: absolute !important; z-index: 0 !important; right: 410px; top: 50%; width: 250px; height: 250px;
    transform: translateY(-62%); opacity: .9; pointer-events: none; }
  .sd-hero-top { display: contents; }
  .sd-hero-brand { grid-area: brand; align-self: center; display: flex; align-items: center; gap: 18px; min-width: 0; }
  .sd-avatar { width: 64px; height: 64px; border-radius: 20px; border: 2px solid #fff; box-shadow: 0 10px 24px -12px rgba(7,89,133, .5); }
  .sd-live-badge { border-color: #fff; }
  .sd-hero-info { display: flex; flex-direction: column; min-width: 0; }
  .sd-meta-row { order: -1; margin: 0 0 6px; font-size: 13.5px; font-weight: 700; color: var(--text-secondary); gap: 8px; }
  .sd-meta-row i { color: var(--ix-2); }
  .sd-meta-chip { display: none; }
  .sd-greeting-row { display: block; }
  .sd-greeting-row > .sd-status-chip { display: none; }
  .sd-greeting { font-size: 38px; line-height: 1.08; letter-spacing: -.6px; font-weight: 800; }
  .sd-greet-name { background: var(--ix-grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
  html[data-bs-theme="dark"] .sd-greet-name { background: linear-gradient(135deg, #67e8f9, #38bdf8 60%, #bae6fd); -webkit-background-clip: text; background-clip: text; }
  .sd-hero-sub { display: block; margin-top: 6px; font-size: 16px; color: var(--text-secondary); }
  /* V5.9.603 — "How To" pill (was an icon-only circle); text from help.css */
  .sd-hero .sd-greeting .help-page-btn:not(.help-field-btn) { width: auto; height: 30px; padding: 0 12px 0 9px; gap: 5px; margin-left: 10px; font-size: 15px; vertical-align: middle;
    display: inline-flex; align-items: center; justify-content: center; letter-spacing: 0; -webkit-text-fill-color: currentColor; }
  .sd-semester-box { grid-area: side; align-self: end; min-width: 0; width: 100%; padding: 9px 16px; border-radius: 16px;
    background: rgba(255, 255, 255, .7); border: 1px solid var(--ix-line); }
  html[data-bs-theme="dark"] .sd-semester-box { background: rgba(255, 255, 255, .05); }
  .sd-sem-label i { color: var(--ix-2); }
  html[data-bs-theme="dark"] .sd .sd-semester-box .sd-sem-select { background: transparent !important; color: var(--text-primary) !important; border: 0 !important; }
  .sd-status-banner { grid-area: banner; align-self: start; display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 16px;
    text-decoration: none !important; color: var(--text-primary); background: rgba(255, 255, 255, .7); border: 1px solid var(--ix-line); }
  html[data-bs-theme="dark"] .sd-status-banner { background: rgba(255, 255, 255, .05); }
  .sd-status-banner-ic { width: 40px; height: 40px; border-radius: 12px; flex: 0 0 auto; display: grid; place-items: center; font-size: 19px; color: #fff;
    background: linear-gradient(145deg, #34d399, #059669); }
  .sd-status-banner.has-items .sd-status-banner-ic { background: linear-gradient(145deg, #fb7185, #e11d48); }
  .sd-status-banner-txt { flex: 1; min-width: 0; display: flex; flex-direction: column; }
  .sd-status-banner-txt strong { font-size: 15.5px; font-weight: 800; line-height: 1.2; }
  .sd-status-banner-txt span { font-size: 13px; color: var(--text-secondary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sd-status-banner-go { font-size: 20px; color: var(--text-secondary); }

  /* quick actions = pill buttons */
  .sd-actions-row { grid-area: actions; margin-top: 14px; padding-top: 0; border-top: 0; }
  .sd-actions-label { display: none; }
  .sd-actions-list { display: flex; flex-wrap: wrap; gap: 10px; overflow: visible; padding: 0; }
  .sd-btn { height: 42px; padding: 0 16px 0 8px; gap: 9px; border-radius: 999px; font-size: 14.5px; font-weight: 700;
    background: rgba(255, 255, 255, .8); border: 1px solid var(--ix-line); color: var(--text-primary); box-shadow: 0 6px 16px -12px rgba(7,89,133, .5); }
  html[data-bs-theme="dark"] .sd-btn:not(.sd-btn-primary) { background: rgba(255, 255, 255, .06); }
  .sd-btn i { width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; font-size: 15px; background: var(--ix-soft); color: var(--ix-2); }
  html[data-bs-theme="dark"] .sd-btn i { color: #7dd3fc; }
  .sd-btn:hover { transform: translateY(-2px); color: var(--ix-2); border-color: rgba(14,165,233, .35); box-shadow: 0 10px 22px -12px rgba(7,89,133, .55); }
  .sd-btn-primary, .sd-btn-primary:hover { background: var(--ix-grad); color: #fff !important; border-color: transparent;
    box-shadow: 0 12px 26px -12px rgba(14,165,233, .8); filter: none; }
  .sd-btn-primary i { background: rgba(255, 255, 255, .2); color: #fff !important; }

  /* ── KPI cards — V5.9.502 / V5.9.623: all eight on ONE row, equal height (icon+label / value / one footer line) ── */
  .sd-kpi-grid { display: grid; grid-template-columns: repeat(8, minmax(0, 1fr)); gap: 12px; }
  .sd-kpi-card { display: grid; grid-template-columns: 34px minmax(0, 1fr); grid-template-areas: "ic lbl" "val val" "x x";
    column-gap: 10px; row-gap: 8px; align-content: start; padding: 14px 14px 13px; border-radius: 20px; min-width: 0; overflow: hidden; position: relative; }
  .sd-kpi-card::before { display: none; }
  .sd-kpi-card:hover { transform: translateY(-3px); box-shadow: var(--ix-shadow), 0 16px 30px -18px rgba(14,165,233, .45); }
  .sd-kpi-row { display: contents; }
  .sd-kpi-ic { grid-area: ic; width: 34px; height: 34px; border-radius: 11px; font-size: 17px; align-self: center; }
  .sd-kpi-lbl { grid-area: lbl; align-self: center; font-size: 13.5px; font-weight: 700; color: var(--text-secondary); white-space: normal; overflow: visible; text-overflow: clip; line-height: 1.15; }
  .sd-kpi-val { grid-area: val; font-size: 28px; font-weight: 800; letter-spacing: -.5px; line-height: 1; }
  .sd-kpi-sub { grid-area: x; font-size: 12.5px; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sd-kpi-card:has(.kx-foot) .sd-kpi-sub { display: none; }
  .sd-kpi-more { display: none; }
  .sd-kpi-card .kx-foot { grid-area: x; display: flex; align-items: center; gap: 6px; min-width: 0; height: 22px; font-size: 12.5px; font-weight: 600; color: var(--text-secondary); }
  .sd-kpi-card .kx-spark { position: absolute; right: 10px; top: 54px; width: 66px; height: 26px; overflow: hidden; pointer-events: none; opacity: .9; }
  .sd-kpi-card .kx-bar { flex: 1; min-width: 24px; height: 7px; border-radius: 99px; background: var(--ix-soft); overflow: hidden; }
  .sd-kpi-card .kx-bar i { display: block; height: 100%; border-radius: 99px; }
  .kx-chip { display: inline-flex; align-items: center; gap: 2px; padding: 2px 7px 2px 5px; border-radius: 999px; font-size: 12px; font-weight: 800; white-space: nowrap; }
  .kx-chip.up { background: rgba(16, 185, 129, .12); color: #059669; } .kx-chip.down { background: rgba(244, 63, 94, .12); color: #e11d48; }
  .kx-chip.flat { background: var(--ix-soft); color: var(--ix-2); }
  html[data-bs-theme="dark"] .kx-chip.up { color: #34d399; } html[data-bs-theme="dark"] .kx-chip.down { color: #fb7185; }
  .kx-muted { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
  /* students · paid · outstanding · attendance · active classes · upcoming classes · unpaid · class size */
  .sd-kpi-purple { order: 1; } .sd-kpi-green { order: 2; } .sd-kpi-red { order: 3; } .sd-kpi-teal { order: 4; }
  .sd-kpi-blue { order: 5; } .sd-kpi-sky { order: 6; } .sd-kpi-amber { order: 7; } .sd-kpi-pink { order: 8; }
  /* the featured first card */
  .sd-kpi-grid > .sd-kpi-card:nth-child(1) { background: var(--ix-grad); border-color: transparent; color: #fff; box-shadow: 0 20px 40px -22px rgba(14,165,233, .9); }
  .sd-kpi-grid > .sd-kpi-card:nth-child(1) :is(.sd-kpi-lbl, .sd-kpi-sub, .kx-foot) { color: rgba(255, 255, 255, .82); }
  .sd-kpi-grid > .sd-kpi-card:nth-child(1) .sd-kpi-val { color: #fff; }
  .sd-kpi-grid > .sd-kpi-card:nth-child(1) .sd-kpi-ic { background: rgba(255, 255, 255, .18); color: #fff; }
  .sd-kpi-grid > .sd-kpi-card:nth-child(1) .kx-chip { background: rgba(255, 255, 255, .2); color: #fff; }

  /* ── Today's Attention = pipeline row ── */
  .sd-bento #sdAttention { padding: 16px; border-radius: 24px; }
  .sd-bento #sdAttention::before { content: "Today's Attention"; display: block; margin: 0 4px 12px; font-size: 19px; font-weight: 800; color: var(--text-primary); }
  .sd-bento .sd-attn-grid { display: grid; grid-template-columns: repeat(8, minmax(0, 1fr)); gap: 10px; }
  .sd-attn-card { --tone: #0ea5e9; padding: 12px 12px 11px; border-radius: 16px; box-shadow: none; overflow: hidden;
    background: color-mix(in srgb, var(--tone) 7%, var(--bg-card)); border: 1px solid color-mix(in srgb, var(--tone) 20%, transparent); }
  .sd-attn-card::before { height: 3px; background: var(--tone) !important; }
  .sd-attn-red { --tone: #f43f5e; } .sd-attn-amber { --tone: #f59e0b; } .sd-attn-blue { --tone: #0ea5e9; } .sd-attn-purple { --tone: #1d4ed8; }
  .sd-attn-teal { --tone: #14b8a6; } .sd-attn-pink { --tone: #ec4899; } .sd-attn-green { --tone: #10b981; }
  .sd-attn-card:hover { transform: translateY(-2px); border-color: var(--tone); box-shadow: 0 12px 24px -16px var(--tone); }
  .sd-attn-row { margin-bottom: 8px; gap: 10px; }
  .sd-attn-ic { width: 34px; height: 34px; border-radius: 11px; font-size: 17px; }
  .sd-attn-n { font-size: 26px; }
  .sd-attn-go { display: block; margin-left: auto; font-size: 15px; color: var(--tone); }
  .sd-attn-l { font-size: 14px; }
  .sd-attn-s { font-size: 12.5px; }
  .sd-attn-card.is-zero { opacity: .6; filter: saturate(.4); }
  .sd-bento .sd-attn-grid > .sd-attn-res { grid-column: span 2; }   /* V5.9.603 */

  /* ── card grid (aligned rows) ── */
  .sd-board { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 18px; align-items: stretch; }
  .sd-board > .cc-sec, .sd-board .cc-grid { display: contents; }
  .sd-board .cc-sec-hd { display: none; }
  .sd-board .cc-card { grid-column: span 4; margin: 0; min-width: 0; border-radius: 24px; display: flex; flex-direction: column; }
  .sd-board .cc-card:hover { transform: none; border-color: rgba(14,165,233, .28); }
  .sd-board .cc-card-hd { padding: 18px 20px 10px; gap: 12px; }
  .sd-board .cc-card-hd h3 { font-size: 18px; font-weight: 800; }
  .sd-board .cc-card-hd .ic { width: 38px; height: 38px; border-radius: 12px; font-size: 19px; }
  .sd-board .cc-card-hd .lnk { font-size: 13px; font-weight: 800; padding: 6px 12px; border-radius: 999px; background: var(--ix-soft); color: var(--ix-2); }
  .sd-board .cc-card-hd .lnk::after { content: ' →'; }
  html[data-bs-theme="dark"] .sd-board .cc-card-hd .lnk { color: #7dd3fc; }
  .sd-board .cc-card-bd { padding: 4px 20px 18px; flex: 1; }
  .sd-board .cc-card-bd[style] { padding: 6px 20px 18px !important; }
  /* placement: row 1 money · row 2 operations · row 3 mix · row 4 trends · row 5 insights · row 6 people */
  .sd-board .cc-card:has(#revChart)            { order: 1;  grid-column: span 8; }
  .sd-board .cc-card:has(#payChart)            { order: 2;  grid-column: span 4; }
  .sd-board .cc-card:has(#sdSchedule)          { order: 3; }
  .sd-board .cc-card:has(#sdRecentPayments)    { order: 4; }
  .sd-board .cc-card:has(#sdPendingFees)       { order: 5; }
  .sd-board .cc-card:has(#revTypeChart)        { order: 6; }
  .sd-board .cc-card:has(#sdAttendanceSummary) { order: 7; }
  .sd-board .cc-card:has(#classChart)          { order: 8; }
  .sd-board .cc-card:has(#enrollChart)         { order: 9;  grid-column: span 6; }
  .sd-board .cc-card:has(#attChart)            { order: 10; grid-column: span 6; }
  .sd-board .cc-card:has(#sdInsights)          { order: 11; grid-column: span 7; }
  .sd-board .cc-card:has(.sd-plan-grid)        { order: 12; grid-column: span 5; }
  .sd-board:not(:has(.sd-plan-grid)) .cc-card:has(#sdInsights) { grid-column: span 12; }
  .sd-board .cc-card:has(a[href*="audit-logs"]) { order: 13; }
  .sd-board .cc-card:has(#sdPeople)            { order: 14; }
  .sd-board .cc-card:has(#sdEnrollments)       { order: 15; }
  .sd-board .cc-card:has(#revChart) .cc-card-hd > span:not(.ic) { padding: 5px 12px; border-radius: 999px; background: var(--ix-soft); }

  /* table-style lists */
  .sd-board .sd-list-item, .sd-board .cc-feed-card { padding: 11px 4px !important; border-bottom: 1px solid var(--ix-line) !important; }
  .sd-board .sd-list-item:hover { background: var(--ix-soft) !important; transform: none; }
  .sd-board .sd-ava, .sd-board .cc-feed-avatar, .sd-board .cc-person-avatar { width: 40px !important; height: 40px !important; border-radius: 13px !important; }
  .sd-board .sd-amt { font-size: 15.5px; font-weight: 800; }
  .sd-board .sd-tl-row { background: var(--ix-soft); border-color: var(--ix-line); }

  /* charts */
  .kx-head { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 10px; margin: 0 2px 4px; }
  .kx-big { font-size: 34px; font-weight: 800; letter-spacing: -.6px; line-height: 1; color: var(--text-primary); }
  .kx-sub { font-size: 13.5px; font-weight: 600; color: var(--text-secondary); }
  .kx-ring-wrap { display: grid; gap: 8px; }
  .kx-ring { margin: -8px auto -14px; width: 100%; max-width: 300px; }
  .kx-leg { list-style: none; margin: 0; padding: 12px 0 0 !important; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border-top: 1px solid var(--ix-line); }
  .kx-leg li { display: grid; justify-items: center; gap: 3px; text-align: center; border-right: 1px solid var(--ix-line); }
  .kx-leg li:last-child { border-right: 0; }
  .kx-leg span { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: var(--text-secondary); }
  .kx-leg span i { width: 8px; height: 8px; border-radius: 50%; }
  .kx-leg b { font-size: 16.5px; font-weight: 800; color: var(--text-primary); }
  .kx-donut-wrap { display: grid; grid-template-columns: minmax(0, 1fr); gap: 6px; }
  .kx-dleg { list-style: none; margin: 0; padding: 0 !important; display: grid; gap: 8px; }
  .kx-dleg li { display: grid; grid-template-columns: auto minmax(0, 1fr) auto auto; align-items: center; gap: 10px; font-size: 14px; }
  .kx-dleg i { width: 10px; height: 10px; border-radius: 50%; }
  .kx-dleg span { font-weight: 700; color: var(--text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .kx-dleg em { font-style: normal; font-weight: 800; color: var(--text-primary); }
  .kx-dleg small { font-size: 12.5px; color: var(--text-secondary); min-width: 64px; text-align: right; }
  .sd .apexcharts-tooltip { background: transparent !important; border: 0 !important; box-shadow: none !important; }
  .mc-tip { padding: 9px 12px; border-radius: 14px; background: rgba(30, 27, 75, .92); color: #fff; display: grid; gap: 1px;
    font-family: 'EB Garamond', Garamond, serif; box-shadow: 0 12px 24px -12px rgba(30, 27, 75, .7); }
  .mc-tip span { font-size: 11.5px; opacity: .7; font-weight: 700; } .mc-tip b { font-size: 19px; line-height: 1.1; } .mc-tip em { font-style: normal; font-size: 11.5px; opacity: .7; }
  .mc-rank-trk i { background: var(--ix-grad); }
  .mc-rank li:first-child .mc-rank-n { background: var(--ix-grad); }
  .sd-plan-box:not(.sd-plan-box-wide) .sd-plan-pct { background: radial-gradient(closest-side, var(--m-ring-hole, #fff) 72%, transparent 74% 100%),
    conic-gradient(#38bdf8 0, #0369a1 calc(var(--p, 0) * 1%), rgba(148, 163, 184, .22) 0) !important; }
  html[data-bs-theme="dark"] .sd .sd-plan-box { --m-ring-hole: #14162e; }
}
/* laptops */
@media (min-width: 1001px) and (max-width: 1366px) {
  .sd-hero-art { right: 360px; width: 200px; height: 200px; }
  .sd-greeting { font-size: 32px; }
  .sd-bento .sd-attn-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .sd-kpi-val { font-size: 24px; }
  .sd-kpi-card .kx-spark { width: 54px; }
}
/* V5.9.623 — eight across: keep the trend line clear of the number */
@media (min-width: 1420px) and (max-width: 1599px) {
  .sd-kpi-card .kx-spark { width: 34px; }
  .sd-kpi-card .kx-foot { font-size: 12px; gap: 5px; }
}
/* narrow laptops: eight across gets cramped → 4 + 4 */
@media (min-width: 1001px) and (max-width: 1419px) {
  .sd-kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
/* tablets */
@media (min-width: 601px) and (max-width: 1000px) {
  .sd-hero { grid-template-columns: minmax(0, 1fr); grid-template-areas: "brand" "side" "actions"; }
  .sd-hero-art { display: none; }
  .sd-greeting { font-size: 30px; }
  .sd-kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .sd-bento .sd-attn-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .sd-board { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .sd-board .cc-card:nth-child(n) { grid-column: span 1; }
  .sd-board .cc-card:is(:has(#revChart), :has(#payChart), :has(#sdInsights), :has(.sd-plan-grid)) { grid-column: 1 / -1; }
}
@media(max-width:360px){
  .sd-actions-list { gap: 6px; }
  .sd-btn { font-size: 11.5px; min-height: 76px; }
  .sd-attn-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .sd-greeting { font-size: 24px; }
}
/* ── V5.9.603 — Semester Performance: name of the selected semester ── */
.sd-kpi-sem { display: inline-flex; align-items: center; gap: 6px; font-size: 14px; font-weight: 700; color: var(--text-secondary);
  padding: 4px 11px; border-radius: 999px; background: rgba(14, 165, 233, .08); border: 1px solid rgba(14, 165, 233, .18); white-space: nowrap;
  max-width: 100%; overflow: hidden; text-overflow: ellipsis; text-transform: none; letter-spacing: 0; }
.sd-kpi-sem i { color: #0ea5e9; }
.sd-kpi-sem b { color: var(--text-primary); font-weight: 800; overflow: hidden; text-overflow: ellipsis; }
@media (min-width: 601px) {
  .sd-bento .cc-sec-hd.sd-kpi-hd { display: flex; margin: 4px 4px 12px; }
  .sd-bento .sd-kpi-hd h2 { font-size: 19px; font-weight: 800; text-transform: none; letter-spacing: 0; color: var(--text-primary); }
  .sd-bento .sd-kpi-hd h2::before { display: none; }
}
@media (max-width: 600px) { .sd-kpi-hd { flex-wrap: wrap; gap: 6px; } .sd-kpi-sem { font-size: 12.5px; } }
/* ── V5.9.603 — Today's Schedule: whole teaching team with role tags ── */
.sd-tl-tm { display: inline-flex; align-items: center; gap: 4px; }
.sd-tl-role { font-style: normal; font-size: 10.5px; font-weight: 800; letter-spacing: .3px; text-transform: uppercase; padding: 1px 5px; border-radius: 5px; }
.sd-tl-role.r-lead { background: rgba(2, 132, 199, .12); color: #0369a1; } .sd-tl-role.r-teacher { background: rgba(14, 165, 233, .12); color: #0284c7; }
.sd-tl-role.r-assistant { background: rgba(100, 116, 139, .15); color: #475569; } .sd-tl-role.r-substitute { background: rgba(245, 158, 11, .16); color: #b45309; }
html[data-bs-theme="dark"] .sd-tl-role.r-lead, html[data-bs-theme="dark"] .sd-tl-role.r-teacher { color: #7dd3fc; }
html[data-bs-theme="dark"] .sd-tl-role.r-assistant { color: #cbd5e1; } html[data-bs-theme="dark"] .sd-tl-role.r-substitute { color: #fcd34d; }

/* ── V5.9.603 — Affiliates card ── */
.sd-aff { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.sd-aff-col { min-width: 0; }
.sd-aff-hd { display: flex; align-items: center; gap: 8px; font-size: 15.5px; font-weight: 800; color: var(--text-primary); text-decoration: none; }
.sd-aff-hd i { width: 30px; height: 30px; border-radius: 10px; display: grid; place-items: center; background: rgba(14, 165, 233, .1); color: #0284c7; }
.sd-aff-hd b { margin-left: auto; font-size: 20px; }
.sd-aff-hd:hover span { text-decoration: underline; }
.sd-aff-sum { font-size: 13px; color: var(--text-secondary); margin: 4px 0 8px 38px; }
.sd-aff-sum strong { color: #e11d48; }
.sd-aff-list { display: flex; flex-direction: column; gap: 4px; }
.sd-aff-list a { display: flex; align-items: center; gap: 8px; padding: 7px 10px; border-radius: 10px; text-decoration: none; color: var(--text-primary);
  background: rgba(14, 165, 233, .05); border: 1px solid rgba(14, 165, 233, .1); font-size: 14px; }
.sd-aff-list a:hover { border-color: rgba(14, 165, 233, .35); }
.sd-aff-name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 700; }
.sd-aff-off { font-style: normal; font-size: 11px; font-weight: 800; text-transform: uppercase; padding: 1px 6px; border-radius: 5px; background: rgba(100, 116, 139, .15); color: var(--text-secondary); }
.sd-aff-owe { font-size: 13px; font-weight: 700; color: var(--text-secondary); white-space: nowrap; }
.sd-aff-owe.due { color: #e11d48; font-weight: 800; }
.sd-aff-more, .sd-aff-empty a { font-size: 13px; font-weight: 800; color: #0284c7; text-decoration: none; }
.sd-aff-more { display: inline-block; margin-top: 6px; }
.sd-aff-empty { font-size: 13.5px; color: var(--text-secondary); padding: 8px 2px; }

/* ── V5.9.603 — Studio Availability card ── */
.sd-studio-date { font-size: 13px; font-weight: 700; color: var(--text-secondary); margin-bottom: 8px; }
.sd-studios { display: flex; flex-direction: column; gap: 8px; }
.sd-studio { padding: 10px 12px; border-radius: 12px; border: 1px solid rgba(14, 165, 233, .12); background: rgba(14, 165, 233, .04); }
.sd-studio-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.sd-studio-name { font-size: 14.5px; font-weight: 800; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sd-studio-name i { color: #0ea5e9; }
.sd-studio-st { flex: 0 0 auto; font-size: 12px; font-weight: 800; padding: 2px 9px; border-radius: 99px; }
.sd-studio.s-free .sd-studio-st { background: rgba(16, 185, 129, .13); color: #047857; }
.sd-studio.s-busy .sd-studio-st { background: rgba(245, 158, 11, .15); color: #b45309; }
.sd-studio.s-off .sd-studio-st { background: rgba(100, 116, 139, .15); color: var(--text-secondary); }
.sd-studio.s-off { opacity: .7; }
html[data-bs-theme="dark"] .sd-studio.s-free .sd-studio-st { color: #6ee7b7; } html[data-bs-theme="dark"] .sd-studio.s-busy .sd-studio-st { color: #fcd34d; }
.sd-studio-bar { position: relative; height: 8px; border-radius: 99px; background: rgba(16, 185, 129, .16); margin: 8px 0 6px; overflow: hidden; }
.sd-studio-bar i { position: absolute; top: 0; bottom: 0; border-radius: 99px; }
.sb-c { background: #0ea5e9; } .sb-r { background: #f59e0b; } .sb-e { background: #ec4899; }
.sd-studio-meta { display: flex; flex-wrap: wrap; gap: 4px 12px; font-size: 12.5px; color: var(--text-secondary); }
.sd-studio-meta b { color: var(--text-primary); }
.sd-studio-next { color: #0284c7; font-weight: 700; }
.sd-studio-key { display: flex; flex-wrap: wrap; gap: 4px 14px; margin-top: 10px; font-size: 12px; color: var(--text-secondary); }
.sd-studio-key i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; vertical-align: -1px; margin-right: 4px; }
@media (max-width: 600px) { .sd-aff { grid-template-columns: minmax(0, 1fr); } }

/* ── V5.9.603 — desktop board order (owner's layout): Schedule + Smart Insights on top,
   Recent Payments in Revenue Trend's place, Top Classes in Top Pending Fees' place,
   Revenue Trend in Enrollment Trend's place, Collection Rate beside Plan Usage. ── */
@media (min-width: 1001px) {
  .sd-board .cc-card:has(#sdSchedule)          { order: 1;  grid-column: span 8; }
  .sd-board .cc-card:has(#sdInsights)          { order: 2;  grid-column: span 4; }
  .sd-board .cc-card:has(#sdRecentPayments)    { order: 3;  grid-column: span 8; }
  .sd-board .cc-card:has(#revTypeChart)        { order: 4;  grid-column: span 4; }
  .sd-board .cc-card:has(#sdPendingFees)       { order: 5;  grid-column: span 4; }
  .sd-board .cc-card:has(#classChart)          { order: 6;  grid-column: span 4; }
  .sd-board .cc-card:has(#sdAttendanceSummary) { order: 7;  grid-column: span 4; }
  .sd-board .cc-card:has(#enrollChart)         { order: 8;  grid-column: span 4; }
  .sd-board .cc-card:has(#revChart)            { order: 9;  grid-column: span 4; }
  .sd-board .cc-card:has(#attChart)            { order: 10; grid-column: span 4; }
  .sd-board .cc-card:has(.sd-plan-grid)        { order: 11; grid-column: span 8; }
  .sd-board .cc-card:has(#payChart)            { order: 12; grid-column: span 4; }
  .sd-board:not(:has(.sd-plan-grid)) .cc-card:has(#payChart) { grid-column: span 12; }
  .sd-board:not(:has(.sd-plan-grid)) .cc-card:has(#sdInsights) { grid-column: span 4; }
  .sd-board .cc-card:has(#sdAffiliates)        { order: 13; grid-column: span 6; }
  .sd-board .cc-card:has(#sdStudios)           { order: 14; grid-column: span 6; }
  .sd-board .cc-card:has(a[href*="audit-logs"]) { order: 15; }
  .sd-board .cc-card:has(#sdPeople)            { order: 16; }
  .sd-board .cc-card:has(#sdEnrollments)       { order: 17; }
  .sd-board .cc-card:has(#sdSchedule) .cc-card-bd, .sd-board .cc-card:has(#sdInsights) .cc-card-bd { max-height: 430px; overflow: auto; }
}
@media (min-width: 601px) and (max-width: 1000px) {
  .sd-board .cc-card:is(:has(#sdAffiliates), :has(#sdStudios), :has(#sdSchedule), :has(#sdRecentPayments)) { grid-column: 1 / -1; }
}

/* ══ V5.9.633 — KPI cards: motion + liquid glass, all widths.
   Only transform / opacity animate (GPU-composited); nothing under the blurred glass
   moves, so the backdrop blur is never recomputed per frame. ══ */
#sdKpis .sd-kpi-card { isolation: isolate; --gx: 60px; --gy: -90px;
  /* kxGlass holds the backdrop blur off until the card has landed: a moving blurred
     card would re-blur what is behind it on every frame */
  animation: kxIn .62s cubic-bezier(.2, .8, .2, 1) backwards, kxGlass .62s linear backwards;
  animation-delay: calc(var(--i, 0) * 55ms), calc(var(--i, 0) * 55ms);
  transition: transform .35s cubic-bezier(.2, .8, .2, 1), box-shadow .35s ease, border-color .25s ease; }
#sdKpis .sd-kpi-card:nth-child(2) { --i: 1; } #sdKpis .sd-kpi-card:nth-child(3) { --i: 2; } #sdKpis .sd-kpi-card:nth-child(4) { --i: 3; }
#sdKpis .sd-kpi-card:nth-child(5) { --i: 4; } #sdKpis .sd-kpi-card:nth-child(6) { --i: 5; } #sdKpis .sd-kpi-card:nth-child(7) { --i: 6; }
#sdKpis .sd-kpi-card:nth-child(8) { --i: 7; }
/* glass rim + specular highlight (static layer) */
#sdKpis .sd-kpi-card::before { display: block; content: ''; position: absolute; inset: 0; height: auto; border-radius: inherit; pointer-events: none; z-index: 0;
  background: linear-gradient(155deg, rgba(255, 255, 255, .6) 0%, rgba(255, 255, 255, .14) 28%, rgba(255, 255, 255, 0) 52%, rgba(255, 255, 255, .08) 100%);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, .8), inset 0 -1px 1px rgba(255, 255, 255, .2), inset 1px 0 0 rgba(255, 255, 255, .25), inset -1px 0 0 rgba(255, 255, 255, .12);
  opacity: .6; }
html[data-bs-theme="dark"] #sdKpis .sd-kpi-card::before { opacity: 1;
  background: linear-gradient(155deg, rgba(255, 255, 255, .14) 0%, rgba(255, 255, 255, .035) 30%, rgba(255, 255, 255, 0) 55%, rgba(125, 211, 252, .06) 100%);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, .16), inset 0 -1px 0 rgba(125, 211, 252, .08), inset 1px 0 0 rgba(255, 255, 255, .05); }
/* moving light: one sweep when the card arrives, then follows the pointer on hover */
#sdKpis .sd-kpi-card::after { content: ''; position: absolute; left: 0; top: 0; width: 220px; height: 220px; margin: -110px 0 0 -110px;
  border-radius: 50%; pointer-events: none; z-index: 0; opacity: 0;
  background: radial-gradient(closest-side, rgba(255, 255, 255, .42), rgba(255, 255, 255, .12) 55%, rgba(255, 255, 255, 0));
  transform: translate3d(var(--gx), var(--gy), 0); transition: opacity .4s ease;
  animation: kxSweep 1.3s cubic-bezier(.4, 0, .2, 1) 1 none; animation-delay: calc(var(--i, 0) * 55ms + .45s); }
html[data-bs-theme="dark"] #sdKpis .sd-kpi-card::after { background: radial-gradient(closest-side, rgba(186, 230, 253, .2), rgba(125, 211, 252, .06) 55%, rgba(125, 211, 252, 0)); }
#sdKpis .sd-kpi-card :is(.sd-kpi-ic, .sd-kpi-val, .sd-kpi-lbl, .sd-kpi-sub, .kx-foot) { position: relative; z-index: 1; }
#sdKpis .sd-kpi-card :is(.kx-spark, .sd-kpi-more) { z-index: 2; }
#sdKpis .sd-kpi-val { font-variant-numeric: tabular-nums; }
#sdKpis .sd-kpi-ic { animation: kxPop .55s cubic-bezier(.34, 1.56, .64, 1) backwards; animation-delay: calc(var(--i, 0) * 55ms + .18s);
  transition: transform .4s cubic-bezier(.34, 1.56, .64, 1); }
#sdKpis .kx-foot { animation: kxFade .5s ease .2s backwards; }
#sdKpis .kx-spark { animation: kxFade .9s ease .35s backwards; }
#sdKpis .kx-bar i { transform-origin: left center; animation: kxBar 1s cubic-bezier(.2, .8, .2, 1) .25s backwards; }
#sdKpis .sd-kpi-more i { transition: transform .3s cubic-bezier(.2, .8, .2, 1); }
@media (hover: hover) and (pointer: fine) {
  #sdKpis .sd-kpi-card:hover::after { opacity: 1; }
  #sdKpis .sd-kpi-card:hover .sd-kpi-ic { transform: translateY(-2px) rotate(-6deg) scale(1.07); }
  #sdKpis .sd-kpi-card:hover .sd-kpi-more i { transform: translateX(3px); }
}
@media (hover: none) { #sdKpis .sd-kpi-card:active { transform: scale(.97); transition-duration: .12s; } }

/* "See more" notched tab on desktop/tablet too (phone keeps its own, unchanged) */
@media (min-width: 601px) {
  #sdKpis .sd-kpi-card { padding-bottom: 40px; }
  #sdKpis .sd-kpi-more { --tab: rgba(14, 165, 233, .12); display: inline-flex; align-items: center; gap: 4px; position: absolute; right: 0; bottom: 0;
    padding: 5px 12px 7px 13px; border-radius: 14px 0 0 0; background: var(--tab); font-size: 12.5px; font-weight: 800; color: #0369a1; line-height: 1.2; }
  #sdKpis .sd-kpi-more i { font-size: 14px; }
  #sdKpis .sd-kpi-more::before, #sdKpis .sd-kpi-more::after { content: ''; position: absolute; width: 14px; height: 14px;
    background: radial-gradient(circle at 0 0, transparent 13.5px, var(--tab) 14px); }
  #sdKpis .sd-kpi-more::before { right: 0; top: -14px; }
  #sdKpis .sd-kpi-more::after { left: -14px; bottom: 0; }
  #sdKpis .sd-kpi-card:hover .sd-kpi-more { --tab: rgba(14, 165, 233, .2); }
  html[data-bs-theme="dark"] #sdKpis .sd-kpi-more { --tab: rgba(56, 189, 248, .16); color: #bae6fd; }
  html[data-bs-theme="dark"] #sdKpis .sd-kpi-card:hover .sd-kpi-more { --tab: rgba(56, 189, 248, .26); }
  #sdKpis .sd-kpi-grid > .sd-kpi-card:nth-child(1) .sd-kpi-more { --tab: rgba(255, 255, 255, .2); color: #fff; }
  #sdKpis .sd-kpi-grid > .sd-kpi-card:nth-child(1):hover .sd-kpi-more { --tab: rgba(255, 255, 255, .28); }
  /* stagger in the order the cards are shown on desktop */
  #sdKpis .sd-kpi-purple { --i: 0; } #sdKpis .sd-kpi-green { --i: 1; } #sdKpis .sd-kpi-red { --i: 2; } #sdKpis .sd-kpi-teal { --i: 3; }
  #sdKpis .sd-kpi-blue { --i: 4; } #sdKpis .sd-kpi-sky { --i: 5; } #sdKpis .sd-kpi-amber { --i: 6; } #sdKpis .sd-kpi-pink { --i: 7; }
}
@keyframes kxIn { from { opacity: 0; transform: translate3d(0, 16px, 0) scale(.96); } }
@keyframes kxPop { from { opacity: 0; transform: scale(.4) rotate(-20deg); } }
@keyframes kxBar { from { transform: scaleX(0); } }
@keyframes kxFade { from { opacity: 0; } }
@keyframes kxGlass { from, to { -webkit-backdrop-filter: none; backdrop-filter: none; } }
@keyframes kxSweep { 0% { opacity: 0; transform: translate3d(-80px, 30px, 0); } 35% { opacity: .9; } 100% { opacity: 0; transform: translate3d(340px, 30px, 0); } }
@media (prefers-reduced-motion: reduce) {
  #sdKpis .sd-kpi-card, #sdKpis .sd-kpi-card::after, #sdKpis .sd-kpi-ic, #sdKpis .kx-foot, #sdKpis .kx-spark, #sdKpis .kx-bar i { animation: none !important; }
  #sdKpis .sd-kpi-card:hover::after { opacity: 0; }
}

/* ══ V5.9.634 — Today's Attention: same motion + liquid glass as the KPIs (all widths),
   redesigned as an "action center" on desktop/tablet (phone keeps its compact tiles). ══ */
.sd-attn-hd, .sd-attn-act { display: none; }
#sdAttention .sd-attn-red { --tone: #f43f5e; } #sdAttention .sd-attn-amber { --tone: #f59e0b; } #sdAttention .sd-attn-blue { --tone: #0ea5e9; }
#sdAttention .sd-attn-purple { --tone: #1d4ed8; } #sdAttention .sd-attn-teal { --tone: #14b8a6; } #sdAttention .sd-attn-pink { --tone: #ec4899; }
#sdAttention .sd-attn-green { --tone: #10b981; }
#sdAttention .sd-attn-card { isolation: isolate; --gx: 60px; --gy: -90px;
  animation: kxIn .62s cubic-bezier(.2, .8, .2, 1) backwards, kxGlass .62s linear backwards;
  animation-delay: calc(var(--i, 0) * 55ms + 80ms), calc(var(--i, 0) * 55ms + 80ms);
  transition: transform .35s cubic-bezier(.2, .8, .2, 1), box-shadow .35s ease, border-color .25s ease; }
#sdAttention .sd-attn-card:nth-child(2) { --i: 1; } #sdAttention .sd-attn-card:nth-child(3) { --i: 2; } #sdAttention .sd-attn-card:nth-child(4) { --i: 3; }
#sdAttention .sd-attn-card:nth-child(5) { --i: 4; } #sdAttention .sd-attn-card:nth-child(6) { --i: 5; } #sdAttention .sd-attn-card:nth-child(7) { --i: 6; }
#sdAttention .sd-attn-card:nth-child(8) { --i: 7; }
#sdAttention .sd-attn-card::before { display: block; content: ''; position: absolute; inset: 0; height: auto; border-radius: inherit; pointer-events: none; z-index: 0;
  background: linear-gradient(155deg, rgba(255, 255, 255, .6) 0%, rgba(255, 255, 255, .14) 28%, rgba(255, 255, 255, 0) 52%, rgba(255, 255, 255, .08) 100%) !important;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, .8), inset 0 -1px 1px rgba(255, 255, 255, .2), inset 1px 0 0 rgba(255, 255, 255, .25), inset -1px 0 0 rgba(255, 255, 255, .12);
  opacity: .6; }
html[data-bs-theme="dark"] #sdAttention .sd-attn-card::before { opacity: 1;
  background: linear-gradient(155deg, rgba(255, 255, 255, .14) 0%, rgba(255, 255, 255, .035) 30%, rgba(255, 255, 255, 0) 55%, rgba(125, 211, 252, .06) 100%) !important;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, .16), inset 0 -1px 0 rgba(125, 211, 252, .08), inset 1px 0 0 rgba(255, 255, 255, .05); }
#sdAttention .sd-attn-card::after { content: ''; position: absolute; left: 0; top: 0; width: 220px; height: 220px; margin: -110px 0 0 -110px;
  border-radius: 50%; pointer-events: none; z-index: 0; opacity: 0;
  background: radial-gradient(closest-side, rgba(255, 255, 255, .42), rgba(255, 255, 255, .12) 55%, rgba(255, 255, 255, 0));
  transform: translate3d(var(--gx), var(--gy), 0); transition: opacity .4s ease;
  animation: kxSweep 1.3s cubic-bezier(.4, 0, .2, 1) 1 none; animation-delay: calc(var(--i, 0) * 55ms + .5s); }
html[data-bs-theme="dark"] #sdAttention .sd-attn-card::after { background: radial-gradient(closest-side, rgba(186, 230, 253, .2), rgba(125, 211, 252, .06) 55%, rgba(125, 211, 252, 0)); }
#sdAttention .sd-attn-card :is(.sd-attn-ic, .sd-attn-n, .sd-attn-l, .sd-attn-s, .sd-res-list) { position: relative; z-index: 1; }
#sdAttention .sd-attn-card :is(.sd-attn-go, .sd-attn-go-l, .sd-attn-act) { z-index: 2; }
#sdAttention .sd-attn-n { font-variant-numeric: tabular-nums; }
#sdAttention .sd-attn-ic { animation: kxPop .55s cubic-bezier(.34, 1.56, .64, 1) backwards; animation-delay: calc(var(--i, 0) * 55ms + .26s);
  transition: transform .4s cubic-bezier(.34, 1.56, .64, 1); }
/* live dot: something is waiting on this card */
#sdAttention .sd-attn-dot { position: absolute; top: -3px; right: -3px; width: 10px; height: 10px; border-radius: 50%;
  background: var(--tone, #0ea5e9); box-shadow: 0 0 0 2px var(--bg-card, #fff); }
#sdAttention .sd-attn-dot::after { content: ''; position: absolute; inset: 0; border-radius: 50%; background: inherit;
  animation: kxPing 2.2s cubic-bezier(0, 0, .2, 1) 1s infinite; }
#sdAttention.is-off .sd-attn-dot::after { animation-play-state: paused; }
#sdAttention .sd-attn-act i { transition: transform .3s cubic-bezier(.2, .8, .2, 1); }
@media (hover: hover) and (pointer: fine) {
  #sdAttention .sd-attn-card:hover::after { opacity: 1; }
  #sdAttention .sd-attn-card:hover .sd-attn-ic { transform: translateY(-2px) rotate(-6deg) scale(1.07); }
  #sdAttention .sd-attn-card:hover .sd-attn-act i { transform: translateX(3px); }
}
@media (hover: none) { #sdAttention .sd-attn-card:active { transform: scale(.97); transition-duration: .12s; } }
@keyframes kxPing { 0% { transform: scale(1); opacity: .75; } 80%, 100% { transform: scale(2.7); opacity: 0; } }
/* phone: the tile rule's align-items:center also centred the School Resources title row */
@media (max-width: 600px) {
  #sdAttention .sd-attn-grid > .sd-attn-res { align-items: stretch; }
  #sdAttention .sd-attn-grid > .sd-attn-res .sd-attn-go-l { margin-left: auto; }
}

@media (min-width: 601px) {
  #sdRoot .sd-bento #sdAttention { padding: 18px; border-radius: 26px; }
  #sdRoot .sd-bento #sdAttention::before { content: none; display: none; }
  /* header */
  #sdAttention .sd-attn-hd { display: flex; align-items: center; gap: 12px; margin: 0 2px 14px; }
  .sd-attn-hd-ic { width: 40px; height: 40px; flex: 0 0 auto; border-radius: 13px; display: grid; place-items: center; font-size: 19px; color: #fff;
    background: var(--ix-grad); box-shadow: 0 10px 22px -12px rgba(14, 165, 233, .9); animation: kxPop .55s cubic-bezier(.34, 1.56, .64, 1) backwards; }
  .sd-attn-hd-ic.is-clear { background: linear-gradient(135deg, #34d399, #059669); box-shadow: 0 10px 22px -12px rgba(16, 185, 129, .9); }
  .sd-attn-hd-t { min-width: 0; }
  .sd-attn-ttl { font-size: 19px; font-weight: 800; color: var(--text-primary); line-height: 1.15; }
  .sd-attn-hd-s { font-size: 13px; font-weight: 600; color: var(--text-secondary); margin-top: 1px; }
  .sd-attn-meter { margin-left: auto; display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 999px; white-space: nowrap;
    background: var(--ix-soft); border: 1px solid var(--ix-line); font-size: 13px; font-weight: 700; color: var(--text-secondary); }
  .sd-attn-meter b { color: var(--text-primary); font-weight: 800; }
  .sd-attn-meter-t { width: 84px; height: 7px; border-radius: 99px; background: rgba(148, 163, 184, .25); overflow: hidden; }
  .sd-attn-meter-t i { display: block; height: 100%; border-radius: 99px; background: linear-gradient(90deg, #34d399, #10b981);
    transform-origin: left center; animation: kxBar 1.1s cubic-bezier(.2, .8, .2, 1) .35s backwards; }
  /* cards */
  #sdAttention .sd-attn-card { padding: 14px 14px 42px; border-radius: 20px; box-shadow: var(--ix-shadow);
    background: radial-gradient(140px 110px at 100% 0, color-mix(in srgb, var(--tone) 18%, transparent), transparent 72%), var(--ix-card);
    border: 1px solid color-mix(in srgb, var(--tone) 26%, var(--ix-line));
    -webkit-backdrop-filter: blur(18px) saturate(150%); backdrop-filter: blur(18px) saturate(150%); }
  #sdAttention .sd-attn-card:hover { transform: translateY(-3px); border-color: color-mix(in srgb, var(--tone) 55%, transparent);
    box-shadow: var(--ix-shadow), 0 18px 32px -20px var(--tone); }
  #sdAttention .sd-attn-row { margin-bottom: 10px; gap: 10px; }
  #sdAttention .sd-attn-ic { width: 38px; height: 38px; border-radius: 12px; font-size: 18px; color: #fff;
    background: linear-gradient(135deg, color-mix(in srgb, var(--tone) 70%, #fff), var(--tone)); box-shadow: 0 8px 18px -10px var(--tone); }
  #sdAttention .sd-attn-n { font-size: 30px; font-weight: 800; letter-spacing: -.5px; }
  #sdAttention .sd-attn-go, #sdAttention .sd-attn-res .sd-attn-go-l { display: none; }   /* the action tab replaces the corner arrow */
  #sdAttention .sd-attn-l { font-size: 14.5px; font-weight: 800; color: var(--text-primary); white-space: normal; line-height: 1.2; }
  #sdAttention .sd-attn-s { font-size: 12.5px; margin-top: 3px; }
  /* action tab — same notch as the KPI "See more" */
  #sdAttention .sd-attn-act { --tab: color-mix(in srgb, var(--tone) 14%, transparent); display: inline-flex; align-items: center; gap: 4px;
    position: absolute; right: 0; bottom: 0; padding: 5px 12px 7px 13px; border-radius: 14px 0 0 0; background: var(--tab);
    font-size: 12.5px; font-weight: 800; line-height: 1.2; text-decoration: none; color: color-mix(in srgb, var(--tone) 72%, #0f172a); }
  html[data-bs-theme="dark"] #sdAttention .sd-attn-act { color: color-mix(in srgb, var(--tone) 55%, #fff); }
  #sdAttention .sd-attn-act i { font-size: 14px; }
  #sdAttention .sd-attn-act::before, #sdAttention .sd-attn-act::after { content: ''; position: absolute; width: 14px; height: 14px;
    background: radial-gradient(circle at 0 0, transparent 13.5px, var(--tab) 14px); }
  #sdAttention .sd-attn-act::before { right: 0; top: -14px; }
  #sdAttention .sd-attn-act::after { left: -14px; bottom: 0; }
  #sdAttention .sd-attn-card:hover .sd-attn-act { --tab: color-mix(in srgb, var(--tone) 24%, transparent); }
  /* nothing waiting = calm grey card with an "All clear" tab */
  #sdAttention .sd-attn-card.is-zero { --tone: #94a3b8; opacity: 1; filter: none; }
  #sdAttention .sd-attn-card.is-zero .sd-attn-ic { background: rgba(148, 163, 184, .16); color: var(--text-secondary); box-shadow: none; }
  #sdAttention .sd-attn-card.is-zero :is(.sd-attn-n, .sd-attn-l) { color: var(--text-secondary); }
  #sdAttention .sd-attn-card.is-zero .sd-attn-act { --tab: rgba(16, 185, 129, .12); color: #047857; }
  html[data-bs-theme="dark"] #sdAttention .sd-attn-card.is-zero .sd-attn-act { --tab: rgba(52, 211, 153, .14); color: #6ee7b7; }
  /* School Resources: three linked figures side by side (keeps the row as short as the other cards) */
  #sdAttention .sd-res-list { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; margin-top: 0; }
  #sdAttention .sd-res-list a { flex-direction: column; justify-content: flex-start; align-items: flex-start; gap: 3px; min-width: 0;
    padding: 7px 9px; border-radius: 12px; background: color-mix(in srgb, var(--tone) 9%, transparent);
    border: 1px solid color-mix(in srgb, var(--tone) 16%, transparent); transition: transform .25s ease, background-color .25s ease; }
  #sdAttention .sd-res-list a span { font-size: 12px; line-height: 1.15; }
  #sdAttention .sd-res-list b { font-size: 17px; line-height: 1.1; }
  #sdAttention .sd-res-list em { display: block; margin: 2px 0 0; font-size: 11.5px; }
  #sdAttention .sd-res-list a:hover { transform: translateY(-2px); background: color-mix(in srgb, var(--tone) 17%, transparent); }
}
@media (prefers-reduced-motion: reduce) {
  #sdAttention .sd-attn-card, #sdAttention .sd-attn-card::after, #sdAttention .sd-attn-ic, #sdAttention .sd-attn-dot::after,
  .sd-attn-hd-ic, .sd-attn-meter-t i { animation: none !important; }
  #sdAttention .sd-attn-card:hover::after { opacity: 0; }
}
</style>

<div class="sd" id="sdRoot">

  <div class="cc-wrap" style="padding-top: 24px;">

    <!-- V5.9.500 — desktop: welcome hero, attention pipeline and KPI cards (phone: display:contents) -->
    <div class="sd-bento">
    <!-- ══ §1 HERO COMMAND CENTER CARD ══ -->
    <header class="sd-hero">
      <svg class="sd-hero-art" viewBox="0 0 300 300" aria-hidden="true" focusable="false">
        <defs>
          <radialGradient id="sdArtOrb" cx="38%" cy="32%" r="70%"><stop offset="0" stop-color="#e0f2fe"/><stop offset=".42" stop-color="#38bdf8"/><stop offset="1" stop-color="#075985"/></radialGradient>
          <radialGradient id="sdArtGlow"><stop offset="0" stop-color="#3db1ff" stop-opacity=".42"/><stop offset=".6" stop-color="#0ea5e9" stop-opacity=".12"/><stop offset="1" stop-color="#0ea5e9" stop-opacity="0"/></radialGradient>
          <linearGradient id="sdArtRing" x1="0" x2="1"><stop offset="0" stop-color="#22d3ee"/><stop offset=".5" stop-color="#7dd3fc"/><stop offset="1" stop-color="#3db1ff"/></linearGradient>
        </defs>
        <circle cx="150" cy="150" r="146" fill="url(#sdArtGlow)"/>
        <ellipse cx="150" cy="150" rx="138" ry="42" fill="none" stroke="url(#sdArtRing)" stroke-width="1.8" opacity=".75" transform="rotate(-16 150 150)"/>
        <ellipse cx="150" cy="150" rx="112" ry="30" fill="none" stroke="url(#sdArtRing)" stroke-width="1.2" stroke-dasharray="3 6" opacity=".6" transform="rotate(26 150 150)"/>
        <circle cx="150" cy="150" r="64" fill="url(#sdArtOrb)"/>
        <g fill="none" stroke="#fff" stroke-opacity=".38" stroke-width="1">
          <ellipse cx="150" cy="150" rx="64" ry="22"/><ellipse cx="150" cy="150" rx="64" ry="44"/>
          <ellipse cx="150" cy="150" rx="22" ry="64"/><ellipse cx="150" cy="150" rx="44" ry="64"/>
        </g>
        <circle cx="282" cy="113" r="5" fill="#22d3ee"/><circle cx="282" cy="113" r="11" fill="#22d3ee" opacity=".2"/>
        <circle cx="46" cy="201" r="4" fill="#3db1ff"/><circle cx="46" cy="201" r="10" fill="#3db1ff" opacity=".2"/>
        <circle cx="236" cy="210" r="3" fill="#7dd3fc"/><circle cx="72" cy="88" r="2.5" fill="#7dd3fc"/>
      </svg>
      <div class="sd-hero-top">
        <div class="sd-hero-brand">
          <div class="sd-avatar-wrap">
            <?php if (!empty($logo)): ?>
              <img class="sd-avatar" src="<?= base_url(esc($logo, 'url')) ?>" alt="<?= esc($school) ?> logo">
            <?php else: ?>
              <div class="sd-avatar sd-avatar-fallback"><?= esc(strtoupper(mb_substr($school, 0, 1))) ?></div>
            <?php endif; ?>
            <span class="sd-live-badge" title="Operational"></span>
          </div>
          <div class="sd-hero-info">
            <div class="sd-greeting-row">
              <div class="sd-date-eyebrow"><?= date('l, M j') ?></div>
              <h1 class="sd-greeting"><?= $greet ?>, <span class="sd-greet-name"><?= esc($userName) ?></span><?= function_exists('help_page_key') ? help_button(help_page_key()) : '' ?></h1>
              <span class="sd-status-chip"><i class="ri-checkbox-circle-fill"></i> School Active</span>
              <div class="sd-hero-sub">Here's how your school is doing today.</div>
            </div>
            <div class="sd-meta-row">
              <span class="sd-meta-school"><i class="ri-building-line"></i> <span><?= esc($school) ?></span></span>
              <span class="dot">•</span>
              <span class="sd-meta-date"><i class="ri-calendar-line"></i> <?= date('l, F j, Y') ?></span>
              <span class="sd-meta-chip"><i class="ri-checkbox-circle-fill"></i> Active</span>
            </div>
          </div>
        </div>

        <!-- Semester Selector Box -->
        <div class="sd-semester-box">
          <div class="sd-sem-label"><i class="ri-calendar-event-fill"></i>SELECTED SEMESTER</div>
          <select id="sdSemesterSelect" class="sd-sem-select" aria-label="Filter dashboard by semester">
            <?php foreach ($semesters as $sem):
                // V5.9.000 — derived lifecycle; only running terms read as plain names.
                $lc = $semesterLifecycle[(int) $sem['id']] ?? null;
                $lcTag = $lc === 'completed' ? ' (Ended)' : ($lc === 'upcoming' ? ' (Upcoming)' : ''); ?>
              <option value="<?= (int) $sem['id'] ?>" <?= $selectedSemesterId === (int) $sem['id'] ? 'selected' : '' ?>><?= esc($sem['name'] . $lcTag) ?></option>
            <?php endforeach; ?>
            <option value="all" <?= $selectedSemesterId === null ? 'selected' : '' ?>>All Time (Total)</option>
          </select>
        </div>
      </div>

      <?php /* V5.9.606 — "N things need you today" status banner removed (owner request 2026-12-19); Today's Attention below still lists the same items. */ ?>

      <!-- Quick Action Hub Bar -->
      <div class="sd-actions-row">
        <div class="sd-actions-label"><i class="ri-flashlight-fill"></i> QUICK ACTIONS</div>
        <div class="sd-actions-list">
          <a class="sd-btn sd-btn-primary" id="sdEnrollLink" href="<?= base_url('admin/enrollments/create?semester_id=' . ($selectedSemesterId ?? 'all')) ?>"><i class="ri-user-add-line"></i> Enroll Student</a>
          <a class="sd-btn" href="<?= base_url('admin/payments') ?>"><i class="ri-bank-card-line"></i> Update Payment</a>
          <a class="sd-btn" href="<?= base_url('admin/school-attendance') ?>"><i class="ri-calendar-check-line"></i> Attendance</a>
          <a class="sd-btn" href="<?= base_url('admin/invoices/create') ?>"><i class="ri-bill-line"></i> Generate Invoice</a>
          <a class="sd-btn" href="<?= base_url('admin/reminders') ?>"><i class="ri-mail-send-line"></i> Payment Reminders</a>
          <a class="sd-btn" href="<?= base_url('admin/school-events') ?>"><i class="ri-mic-2-line"></i> Performances</a>
          <a class="sd-btn" href="<?= base_url('admin/calendar') ?>"><i class="ri-calendar-2-line"></i> School Calendar</a>
        </div>
      </div>
    </header>

    <!-- ══ §2 TODAY'S ATTENTION ══ -->
    <section class="cc-sec" aria-labelledby="sec-attn">
      <div class="cc-sec-hd"><h2 id="sec-attn">Today's Attention</h2><span class="line"></span></div>
      <div id="sdAttention" class="cc-refreshable" aria-live="polite">
        <?= view('admin/dashboard/_attention', ['attention' => $attention, 'expiringRentals' => $expiringRentals]) ?>
      </div>
    </section>

    <!-- ══ §3 SEMESTER KPIs ══ -->
    <section class="cc-sec" aria-labelledby="sec-kpi">
      <div class="cc-sec-hd sd-kpi-hd"><h2 id="sec-kpi">Semester Performance</h2>
        <span class="sd-kpi-sem" title="The KPIs below are for this semester"><i class="ri-calendar-event-line"></i> Semester: <b id="sdKpiSemName"><?= esc($kpiSemName) ?></b></span><span class="line"></span></div>
      <div id="sdKpis" class="cc-refreshable" aria-live="polite">
        <?= view('admin/dashboard/_kpis', [
              'stats' => $stats, 'totalCollected' => $totalCollected, 'attendancePct' => $attendancePct,
              'attendanceMarking' => $attendanceMarking ?? null,
              'pendingFees' => $pendingFees, 'avgClassSize' => $avgClassSize,
              'pendingFeesCount' => $pendingFeesCount,
              'selectedSemesterId' => $selectedSemesterId,
            ]) ?>
      </div>
    </section>
    </div><!-- /.sd-bento -->

    <?= view('partials/setup_banner') ?>

    <!-- V5.9.500 — desktop: aligned 12-column card grid, placement by CSS order (phone: unchanged stack) -->
    <div class="sd-board">
    <!-- ══ §4 SCHEDULE + §5 FINANCIAL ══ -->
    <section class="cc-sec">
      <div class="cc-grid g-12">
        <div class="cc-card s-7">
          <div class="cc-card-hd">
            <span class="ic t-teal" aria-hidden="true"><i class="ri-time-line"></i></span>
            <h3>Today's Schedule</h3>
            <a class="lnk" href="<?= base_url('admin/calendar') ?>">Calendar</a>
          </div>
          <div class="cc-card-bd scroll" id="sdSchedule">
            <?= view('admin/dashboard/_schedule', ['todayClasses' => $todayClasses, 'unmarkedClassIds' => $unmarkedClassIds]) ?>
          </div>
        </div>

        <div class="cc-card s-5">
          <div class="cc-card-hd">
            <span class="ic t-green" aria-hidden="true"><i class="ri-line-chart-line"></i></span>
            <h3>Collection Rate</h3>
            <a class="lnk" href="<?= base_url('admin/finance') ?>">Finance</a>
          </div>
          <div class="cc-card-bd">
            <div class="cc-rate" id="sdRate">
              <?= view('admin/dashboard/_collection_rate', ['collectionRate' => $collectionRate, 'payRaw' => $payRaw, 'collectionBilled' => $collectionBilled, 'short' => $short]) ?>
            </div>
            <div id="payChart" role="img" aria-label="Payment status breakdown"></div>
          </div>
        </div>
      </div>
    </section>

    <!-- ══ §5 FINANCIAL HEALTH ══ -->
    <section class="cc-sec" aria-labelledby="sec-fin">
      <div class="cc-sec-hd"><h2 id="sec-fin">Financial Health</h2><span class="line"></span>
        <a href="<?= base_url('admin/invoices') ?>">All invoices</a></div>
      <div class="cc-grid g-12">
        <div class="cc-card s-8">
          <div class="cc-card-hd">
            <span class="ic t-purple" aria-hidden="true"><i class="ri-funds-line"></i></span>
            <h3>Revenue Trend</h3>
            <span style="margin-left:auto;font-size:13.5px;font-weight:700;color:var(--text-secondary);">Last 3 months</span>
          </div>
          <div class="cc-card-bd"><div id="revChart" role="img" aria-label="Revenue collected over the last six months"></div></div>
        </div>
        <div class="cc-card s-4">
          <div class="cc-card-hd">
            <span class="ic t-pink" aria-hidden="true"><i class="ri-pie-chart-2-line"></i></span>
            <h3>Revenue Mix</h3>
          </div>
          <div class="cc-card-bd"><div id="revTypeChart" role="img" aria-label="Revenue split by invoice type"></div></div>
        </div>

        <div class="cc-card s-4">
          <div class="cc-card-hd">
            <span class="ic t-green" aria-hidden="true"><i class="ri-history-line"></i></span>
            <h3>Recent Payments</h3>
            <a class="lnk" href="<?= base_url('admin/payments') ?>">All</a>
          </div>
          <div class="cc-card-bd scroll" id="sdRecentPayments">
            <?= view('admin/dashboard/_recent_payments', ['recentPayments' => $recentPayments]) ?>
          </div>
        </div>
        <div class="cc-card s-4">
          <div class="cc-card-hd">
            <span class="ic t-amber" aria-hidden="true"><i class="ri-alarm-warning-line"></i></span>
            <h3>Top Due</h3>
            <a class="lnk" href="<?= base_url('admin/reminders') ?>">Remind</a>
          </div>
          <div class="cc-card-bd scroll" id="sdPendingFees">
            <?= view('admin/dashboard/_pending_fees', ['pendingFees' => $pendingFees]) ?>
          </div>
        </div>
        <div class="cc-card s-4">
          <div class="cc-card-hd">
            <span class="ic t-blue" aria-hidden="true"><i class="ri-calendar-check-line"></i></span>
            <h3>Attendance Summary</h3>
            <a class="lnk" href="<?= base_url('admin/school-attendance/summary') ?>">Open</a>
          </div>
          <div class="cc-card-bd" id="sdAttendanceSummary">
            <?= view('admin/dashboard/_attendance_summary', ['attendanceSummary' => $attendanceSummary, 'attendanceMarking' => $attendanceMarking ?? null]) ?>
          </div>
        </div>
      </div>
    </section>

    <!-- ══ §6 ACADEMICS ══ -->
    <section class="cc-sec" aria-labelledby="sec-acad">
      <div class="cc-sec-hd"><h2 id="sec-acad">Academics</h2><span class="line"></span>
        <a href="<?= base_url('admin/bi') ?>">Intelligence</a></div>
      <div class="cc-grid g-12">
        <div class="cc-card s-4">
          <div class="cc-card-hd"><span class="ic t-blue" aria-hidden="true"><i class="ri-group-line"></i></span><h3>Top Classes</h3></div>
          <div class="cc-card-bd"><div id="classChart" role="img" aria-label="Classes ranked by enrollment"></div></div>
        </div>
        <div class="cc-card s-4">
          <div class="cc-card-hd"><span class="ic t-purple" aria-hidden="true"><i class="ri-user-add-line"></i></span><h3>Enrollment Trend</h3></div>
          <div class="cc-card-bd"><div id="enrollChart" role="img" aria-label="Enrollments per month"></div></div>
        </div>
        <div class="cc-card s-4">
          <div class="cc-card-hd"><span class="ic t-teal" aria-hidden="true"><i class="ri-pulse-line"></i></span><h3>Attendance Trend</h3></div>
          <div class="cc-card-bd"><div id="attChart" role="img" aria-label="Attendance rate per month"></div></div>
        </div>

       <?php if (!empty($planUsage)):
          $pu = $planUsage; $sub = $pu['subscription'];
          $barColor = fn ($p) => $p > 90 ? 'linear-gradient(90deg, #ef4444, #f87171)' : ($p > 75 ? 'linear-gradient(90deg, #f59e0b, #fbbf24)' : 'linear-gradient(90deg, #0ea5e9, #38bdf8)');
          $items = [
            ['label' => 'Students',  'icon' => 'ri-user-heart-line',   'tone' => 'purple', 'data' => $pu['students']],
            ['label' => 'Teachers',  'icon' => 'ri-user-star-line',    'tone' => 'blue',   'data' => $pu['teachers']],
            ['label' => 'Classes',   'icon' => 'ri-presentation-line', 'tone' => 'teal',   'data' => $pu['classes']],
            ['label' => 'Locations', 'icon' => 'ri-map-pin-line',      'tone' => 'pink',   'data' => $pu['locations']],
          ];
        ?>
        <div class="cc-card s-6">
          <div class="cc-card-hd">
            <span class="ic t-purple" aria-hidden="true"><i class="ri-vip-crown-line"></i></span>
            <h3>Plan Usage — <?= esc($pu['plan_name']) ?></h3>
            <?php if (($sub['status'] ?? '') === 'expired'): ?><span class="sd-chip c-danger">Expired</span>
            <?php elseif (($sub['status'] ?? '') === 'expiring'): ?><span class="sd-chip c-warn"><?= esc($sub['label']) ?></span><?php endif; ?>
            <a class="lnk" href="<?= base_url('admin/plan-usage') ?>">Manage</a>
          </div>
          <div class="cc-card-bd" style="padding: 16px 22px 22px;">
            <div class="sd-plan-grid">
              <?php foreach ($items as $item):
                $x = $item['data'];
                $pct = $x['unlimited'] ? 0 : (int)$x['pct'];
                $maxStr = $x['unlimited'] ? 'Unlimited' : number_format((int)$x['max']);
              ?>
                <div class="sd-plan-box" style="--p:<?= $x['unlimited'] ? 100 : min(100, $pct) ?>">
                  <div class="sd-plan-box-hd">
                    <span class="sd-plan-ic t-<?= $item['tone'] ?>"><i class="<?= $item['icon'] ?>"></i></span>
                    <span class="sd-plan-lbl"><?= $item['label'] ?></span>
                    <span class="sd-plan-pct"><?= $x['unlimited'] ? '∞' : $pct . '%' ?></span>
                  </div>
                  <div class="sd-plan-val-row">
                    <span class="sd-plan-cur"><?= number_format((int)$x['current']) ?></span>
                    <span class="sd-plan-max">/ <?= $maxStr ?></span>
                  </div>
                  <div class="sd-plan-track">
                    <div class="sd-plan-fill" style="width:<?= $x['unlimited'] ? 100 : max(4, $pct) ?>%; background: <?= $x['unlimited'] ? 'linear-gradient(90deg, #10b981, #34d399)' : $barColor($pct) ?>;"></div>
                  </div>
                </div>
              <?php endforeach; ?>

              <!-- Storage Full Width Box -->
              <?php
                $st = $pu['storage'];
                $stPct = $st['unlimited'] ? 0 : (int)$st['pct'];
              ?>
              <div class="sd-plan-box sd-plan-box-wide">
                <div class="sd-plan-box-hd">
                  <span class="sd-plan-ic t-amber"><i class="ri-hard-drive-2-line"></i></span>
                  <span class="sd-plan-lbl">Storage Usage</span>
                  <span class="sd-plan-pct"><?= esc($st['label']) ?></span>
                </div>
                <div class="sd-plan-track" style="margin-top:10px;">
                  <div class="sd-plan-fill" style="width:<?= $st['unlimited'] ? 100 : max(4, $stPct) ?>%; background: <?= $st['unlimited'] ? 'linear-gradient(90deg, #10b981, #34d399)' : $barColor($stPct) ?>;"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <!-- ══ §10 SMART INSIGHTS ══ -->
        <div class="cc-card s-6">
          <div class="cc-card-hd">
            <span class="ic t-purple" aria-hidden="true"><i class="ri-lightbulb-flash-line"></i></span>
            <h3>Smart Insights</h3>
          </div>
          <div class="cc-card-bd" id="sdInsights" aria-live="polite">
            <?= view('admin/dashboard/_insights', ['insights' => $insights]) ?>
          </div>
        </div>
      </div>
    </section>

    <!-- ══ V5.9.603 — Affiliates (school + rental) + Studio Availability ══ -->
    <section class="cc-sec">
      <div class="cc-grid g-12">
        <div class="cc-card s-6">
          <div class="cc-card-hd">
            <span class="ic t-purple" aria-hidden="true"><i class="ri-community-line"></i></span>
            <h3>Affiliates</h3>
            <a class="lnk" href="<?= base_url('admin/affiliates') ?>">All</a>
          </div>
          <div class="cc-card-bd" id="sdAffiliates">
            <?= view('admin/dashboard/_affiliates', ['box' => $affiliatesBox ?? ['school' => [], 'rental' => []]]) ?>
          </div>
        </div>
        <div class="cc-card s-6">
          <div class="cc-card-hd">
            <span class="ic t-teal" aria-hidden="true"><i class="ri-door-open-line"></i></span>
            <h3>Studio Availability</h3>
            <a class="lnk" href="<?= base_url('admin/rental-schedules/availability') ?>">Studios</a>
          </div>
          <div class="cc-card-bd" id="sdStudios">
            <?= view('admin/dashboard/_studios', ['studios' => $studiosBox ?? []]) ?>
          </div>
        </div>
      </div>
    </section>
    <!-- ══ §7 ACTIVITY + §8 PEOPLE + §9 CALENDAR ══ -->
    <section class="cc-sec">
      <div class="cc-grid g-12">
        <div class="cc-card s-4">
          <div class="cc-card-hd">
            <span class="ic t-teal" aria-hidden="true"><i class="ri-pulse-line"></i></span>
            <h3>Activity Feed</h3>
            <a class="lnk" href="<?= base_url('admin/audit-logs') ?>">Audit</a>
          </div>
          <div class="cc-card-bd scroll">
            <?= view('admin/dashboard/_activity', ['activityFeed' => $activityFeed]) ?>
          </div>
        </div>

        <div class="cc-card s-4">
          <div class="cc-card-hd">
            <span class="ic t-pink" aria-hidden="true"><i class="ri-team-line"></i></span>
            <h3>Students</h3><?php /* V5.9.603 — was "People" (dashboard card only) */ ?>
            <a class="lnk" href="<?= base_url('admin/students') ?>">Students</a>
          </div>
          <div class="cc-card-bd scroll" id="sdPeople">
            <?= view('admin/dashboard/_people', [
                  'pendingStudents' => $pendingStudents, 'inactiveStudents' => $inactiveStudents,
                  'newThisMonth' => $newThisMonth, 'bdays' => $bdays,
                ]) ?>
          </div>
        </div>
        <div class="cc-card s-4">
          <div class="cc-card-hd">
            <span class="ic t-blue" aria-hidden="true"><i class="ri-user-follow-line"></i></span>
            <h3>Recent Enrollments</h3>
          </div>
          <div class="cc-card-bd scroll" id="sdEnrollments">
            <?= view('admin/dashboard/_enrollments', ['enrollments' => $enrollments]) ?>
          </div>
        </div> 
        
      </div>
    </section>
    </div><!-- /.sd-board -->

  </div>
</div>

<script>
(function () {
  if (typeof ApexCharts === 'undefined') return;

  const FONT = 'Garamond, sans-serif';
  const $m   = n => '$' + Math.round(n).toLocaleString();
  const base = { fontFamily: FONT, toolbar: { show: false },
    animations: { enabled: true, easing: 'easeinout', speed: 700, dynamicAnimation: { enabled: true, speed: 380 } } };
  const tc = 'var(--text-primary)', ts = 'var(--text-secondary)', bc = 'var(--border-2)', ac = 'var(--accent)';
  // V5.7.018 — phones get shorter charts so each card stays about one screen-third tall.
  const PHONE = window.matchMedia('(max-width: 600px)').matches;
  // V5.9.200 — the app-style charts (trend, ranked list, gauge, tiles) are used at every width.
  const APP = true;
  const PALETTE = ['#06b6d4','#06b6d4','#22c55e','#f59e0b','#ef4444','#64748b','#06b6d4'];

  const charts = {};
  const mk = (key, sel, o) => {
    const el = document.querySelector(sel);
    if (!el) return;
    if (charts[key]) charts[key].destroy();
    charts[key] = new ApexCharts(el, o);
    charts[key].render();
  };

  const donut = (key, sel, labels, series, colors, totalLabel, isMoney = false) => mk(key, sel, {
    chart: { ...base, type: 'donut', height: PHONE ? 205 : 250, background: 'transparent' },
    series, labels, colors,
    stroke: { width: 4, colors: ['var(--bg-card)'] },
    dataLabels: { enabled: false },
    legend: { position: 'bottom', fontWeight: 700, fontSize: '11.5px', labels: { colors: tc },
      markers: { width: 9, height: 9, radius: 9 }, itemMargin: { horizontal: 8, vertical: 3 } },
    plotOptions: { pie: { donut: { size: '74%', labels: { show: true,
      name:  { fontWeight: 700, color: ts, fontSize: '11.5px', offsetY: -4 },
      value: { fontWeight: 900, color: tc, fontSize: '21px', offsetY: 4, formatter: v => isMoney ? $m(v) : v },
      total: { show: true, label: totalLabel, color: ts, fontSize: '11.5px',
        formatter: w => { const s = w.globals.seriesTotals.reduce((a, b) => a + b, 0); return isMoney ? $m(s) : s; } } } } } },
    tooltip: { y: { formatter: v => isMoney ? $m(v) : v } }
  });

  // V5.7.018 — phones: a donut becomes one chunky segmented bar + legend (like the reference "Total Responses" card).
  const esc = t => String(t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const segBar = (key, sel, labels, series, colors, totalLabel, isMoney, showTotal) => {
    const el = document.querySelector(sel);
    if (!el) return;
    if (charts[key]) { charts[key].destroy(); delete charts[key]; }
    const vals = series.map(v => Math.max(0, +v || 0));
    const sum  = vals.reduce((a, b) => a + b, 0);
    const fmt  = v => isMoney ? $m(v) : Math.round(v).toLocaleString();
    let html = '<div class="sd-seg">';
    if (showTotal) html += '<div class="sd-seg-top"><span class="sd-seg-v">' + fmt(sum) + '</span><span class="sd-seg-l">' + esc(totalLabel) + '</span></div>';
    html += '<div class="sd-seg-bar">' + (sum > 0
      ? vals.map((v, i) => v > 0 ? '<span style="flex:' + v + ' 1 0;background:' + colors[i % colors.length] + '" title="' + esc(labels[i]) + '"></span>' : '').join('')
      : '<span class="is-empty"></span>') + '</div>';
    html += '<div class="sd-seg-legend">' + labels.map((l, i) =>
      '<span><i style="background:' + colors[i % colors.length] + '"></i>' + esc(l) + ' <b>' + fmt(vals[i]) + '</b></span>').join('') + '</div></div>';
    el.innerHTML = html;
  };

  const spark = (key, sel, rows, color, suffix) => mk(key, sel, {
    chart: { ...base, type: PHONE ? 'area' : 'line', height: PHONE ? 160 : 210, background: 'transparent' },
    fill: PHONE ? { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: .35, opacityTo: .02, stops: [0, 100] } } : { type: 'solid' },
    series: [{ name: suffix === '%' ? 'Attendance' : 'Enrollments', data: rows.map(r => r.value) }],
    xaxis: { categories: rows.map(r => r.label), axisBorder: { show: false }, axisTicks: { show: false },
      labels: { style: { colors: ts, fontWeight: 600, fontSize: '10px' }, rotate: 0, hideOverlappingLabels: true } },
    yaxis: { labels: { style: { colors: ts, fontWeight: 700 }, formatter: v => Math.round(v) + (suffix || '') } },
    colors: [color], stroke: { curve: 'smooth', width: 3 },
    dataLabels: { enabled: false }, grid: { borderColor: bc, strokeDashArray: 5 },
    markers: { size: 0, hover: { size: 6 } },
    tooltip: { y: { formatter: v => Math.round(v) + (suffix || '') } }
  });

  // ═════ V5.8.200 — phone-only modern charts (desktop keeps the Apex charts above) ═════
  const PH = {
    // half-donut gauge with segments, centre figure, and a legend column
    gauge(key, sel, labels, vals, colors, centerTop, centerSub, isMoney) {
      const el = document.querySelector(sel); if (!el) return;
      if (charts[key]) { charts[key].destroy(); delete charts[key]; }
      const v = vals.map(x => Math.max(0, +x || 0)), sum = v.reduce((a, b) => a + b, 0);
      const R = 80, SW = 20, cx = 100, cy = 100, cap = (SW / 2) / R, gap = 0.05;
      const pt = a => [(cx + R * Math.cos(a)).toFixed(2), (cy - R * Math.sin(a)).toFixed(2)];
      let a0 = Math.PI, arcs = '', defs = '';
      const live = v.map((x, i) => [x, i]).filter(o => o[0] > 0);
      live.forEach(([x, i], k) => {
        const span = Math.PI * x / sum;
        let s0 = a0 - (k ? gap / 2 + cap : cap * .2), s1 = a0 - span + (k < live.length - 1 ? gap / 2 + cap : cap * .2);
        if (s1 > s0) s1 = s0 - 0.001;
        const [x0, y0] = pt(s0), [x1, y1] = pt(s1);
        defs += '<pattern id="pg' + key + i + '" width="7" height="7" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="7" height="7" fill="' + colors[i] + '"/><rect width="2.6" height="7" fill="rgba(255,255,255,.22)"/></pattern>';
        arcs += '<path d="M' + x0 + ' ' + y0 + ' A' + R + ' ' + R + ' 0 0 1 ' + x1 + ' ' + y1 + '" stroke="url(#pg' + key + i + ')" stroke-width="' + SW + '" stroke-linecap="round" fill="none"/>';
        a0 -= span;
      });
      if (!sum) arcs = '<path d="M' + pt(Math.PI - cap).join(' ') + ' A' + R + ' ' + R + ' 0 0 1 ' + pt(cap).join(' ') + '" stroke="rgba(148,163,184,.25)" stroke-width="' + SW + '" stroke-linecap="round" fill="none"/>';
      const fmt = x => isMoney ? $m(x) : Math.round(x).toLocaleString();
      el.innerHTML = '<div class="mc-gauge"><div class="mc-gauge-svg"><svg viewBox="-4 -4 208 122" aria-hidden="true"><defs>' + defs + '</defs>' + arcs + '</svg>' +
        '<div class="mc-gauge-c"><b>' + esc(centerTop) + '</b><span>' + esc(centerSub) + '</span></div></div>' +
        '<ul class="mc-gauge-leg">' + labels.map((l, i) => '<li><i style="background:' + colors[i] + '"></i><span>' + esc(l) + '</span><b>' + fmt(v[i]) + '</b></li>').join('') + '</ul></div>';
    },
    // one tile per source: accent dash, label, amount, share bar
    tiles(key, sel, labels, vals, colors, totalLabel) {
      const el = document.querySelector(sel); if (!el) return;
      if (charts[key]) { charts[key].destroy(); delete charts[key]; }
      const v = vals.map(x => Math.max(0, +x || 0)), sum = v.reduce((a, b) => a + b, 0) || 1;
      el.innerHTML = '<div class="mc-tiles-top"><span class="mc-big">' + $m(v.reduce((a, b) => a + b, 0)) + '</span><span class="mc-sub">' + esc(totalLabel) + '</span></div>' +
        '<div class="mc-tiles" data-n="' + Math.min(v.length, 3) + '">' + labels.map((l, i) => {
          const pct = Math.round(100 * v[i] / sum);
          return '<div class="mc-tile"><span class="mc-dash" style="background:' + colors[i % colors.length] + '"></span><span class="mc-tile-l">' + esc(l) + '</span>' +
            '<b class="mc-tile-v">' + $m(v[i]) + '</b><span class="mc-tile-p">' + pct + '% of billed</span>' +
            '<span class="mc-tile-bar"><i style="width:' + Math.max(pct, 3) + '%;background:' + colors[i % colors.length] + '"></i></span></div>';
        }).join('') + '</div>';
    },
    // ranked list with gradient bars
    ranked(key, sel, rows) {
      const el = document.querySelector(sel); if (!el) return;
      if (charts[key]) { charts[key].destroy(); delete charts[key]; }
      const max = Math.max(1, ...rows.map(r => +r.cnt || 0));
      el.innerHTML = rows.length ? '<ol class="mc-rank">' + rows.map((r, i) =>
        '<li><span class="mc-rank-n">' + (i + 1) + '</span><div class="mc-rank-b"><span class="mc-rank-t">' + esc(r.name) + '</span>' +
        '<span class="mc-rank-trk"><i style="width:' + Math.max(4, Math.round(100 * (+r.cnt || 0) / max)) + '%"></i></span></div>' +
        '<b class="mc-rank-v">' + (+r.cnt || 0) + '<small>students</small></b></li>').join('') + '</ol>'
        : '<div class="mc-empty">No enrollments yet.</div>';
    },
    // headline + delta chip + gradient area chart with a glowing latest point
    trend(key, sel, rows, color, fmt, name, periodLabel) {
      const el = document.querySelector(sel); if (!el) return;
      const vals = rows.map(r => +(r.value ?? r.total) || 0);
      const last = vals.length ? vals[vals.length - 1] : 0, prev = vals.length > 1 ? vals[vals.length - 2] : null;
      let chip = '';
      if (prev !== null) {
        const d = last - prev, pct = prev ? Math.round(100 * d / Math.abs(prev)) : null, up = d >= 0;
        chip = '<span class="mc-chip ' + (up ? 'up' : 'down') + '"><i class="ri-arrow-' + (up ? 'right-up' : 'right-down') + '-line"></i>' + (pct === null ? fmt(Math.abs(d)) : Math.abs(pct) + '%') + '</span>';
      }
      el.innerHTML = '<div class="mc-trend-top"><span class="mc-big">' + fmt(last) + '</span>' + chip +
        '<span class="mc-sub">' + esc(periodLabel) + '</span></div><div class="mc-trend-plot"></div>';
      const plot = el.querySelector('.mc-trend-plot');
      if (charts[key]) charts[key].destroy();
      charts[key] = new ApexCharts(plot, {
        chart: { ...base, type: 'area', height: PHONE ? 150 : 175, background: 'transparent', sparkline: { enabled: false }, zoom: { enabled: false },
          dropShadow: { enabled: true, top: 8, left: 0, blur: 10, color: color, opacity: .28 } },
        series: [{ name, data: vals }],
        colors: [color], stroke: { curve: 'smooth', width: 3.2, lineCap: 'round' },
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: .42, opacityTo: 0, stops: [0, 92] } },
        dataLabels: { enabled: false },
        grid: { show: true, borderColor: 'rgba(148,163,184,.18)', strokeDashArray: 4, xaxis: { lines: { show: true } }, yaxis: { lines: { show: false } }, padding: { left: PHONE ? 16 : 30, right: 18, top: -6, bottom: -4 } },
        xaxis: { categories: rows.map(r => r.label), axisBorder: { show: false }, axisTicks: { show: false }, tooltip: { enabled: false },
          labels: { style: { colors: 'var(--text-secondary)', fontSize: '10.5px', fontWeight: 700 }, rotate: 0, hideOverlappingLabels: true } },
        yaxis: { show: false, min: 0 },
        markers: { size: 0, hover: { size: 6 }, strokeWidth: 3, strokeColors: '#fff',
          discrete: vals.length ? [{ seriesIndex: 0, dataPointIndex: vals.length - 1, fillColor: color, strokeColor: '#fff', size: 6 }] : [] },
        tooltip: { custom: ({ dataPointIndex }) => '<div class="mc-tip"><span>' + esc(rows[dataPointIndex].label) + '</span><b>' + fmt(vals[dataPointIndex]) + '</b><em>' + esc(name) + '</em></div>' }
      });
      charts[key].render();
    }
  };

  // ═════ V5.9.500 — desktop/tablet chart set (phones keep the PH set above). Same data, no new queries. ═════
  const DARK = () => document.documentElement.getAttribute('data-bs-theme') === 'dark';
  const dbase = { ...base, fontFamily: "'EB Garamond', Garamond, Georgia, serif" };
  const IX = ['#0ea5e9', '#1d4ed8', '#10b981', '#f59e0b', '#f43f5e', '#64748b'];
  const tip = (label, val, name) => '<div class="mc-tip"><span>' + esc(label) + '</span><b>' + val + '</b><em>' + esc(name) + '</em></div>';
  const mount = (key, el, o) => { if (charts[key]) charts[key].destroy(); charts[key] = new ApexCharts(el, o); charts[key].render(); };
  const chipHtml = (last, prev, fmt) => {
    if (prev === null) return '';
    const d = last - prev, pct = prev ? Math.round(100 * d / Math.abs(prev)) : null;
    const cls = d > 0 ? 'up' : (d < 0 ? 'down' : 'flat');
    const ic = d > 0 ? 'ri-arrow-right-up-line' : (d < 0 ? 'ri-arrow-right-down-line' : 'ri-subtract-line');
    return '<span class="kx-chip ' + cls + '"><i class="' + ic + '"></i>' + (pct === null ? fmt(Math.abs(d)) : Math.abs(pct) + '%') + '</span>';
  };
  const DK = {
    // headline + chip + area or column chart with a real y-axis
    trend(key, sel, rows, colors, fmt, name, periodLabel, type, height) {
      const el = document.querySelector(sel); if (!el) return;
      const vals = rows.map(r => +(r.value ?? r.total) || 0);
      const last = vals.length ? vals[vals.length - 1] : 0, prev = vals.length > 1 ? vals[vals.length - 2] : null;
      const prevLbl = rows.length > 1 ? rows[rows.length - 2].label : '';
      el.innerHTML = '<div class="kx-head"><span class="kx-big">' + fmt(last) + '</span>' + chipHtml(last, prev, fmt) +
        '<span class="kx-sub">' + esc(periodLabel) + (prevLbl ? ' · vs ' + esc(prevLbl) : '') + '</span></div><div class="kx-plot"></div>';
      const bar = type === 'bar';
      mount(key, el.querySelector('.kx-plot'), {
        chart: { ...dbase, type: bar ? 'bar' : 'area', height: height || 240, background: 'transparent', zoom: { enabled: false },
          dropShadow: bar ? { enabled: false } : { enabled: true, top: 10, left: 0, blur: 12, color: colors[0], opacity: .25 } },
        series: [{ name, data: vals }],
        colors: [colors[0]],
        stroke: bar ? { width: 0 } : { curve: 'smooth', width: 3.4, lineCap: 'round' },
        fill: { type: 'gradient', gradient: bar
          ? { type: 'vertical', shadeIntensity: 1, gradientToColors: [colors[1]], opacityFrom: 1, opacityTo: .85, stops: [0, 100] }
          : { shadeIntensity: 1, opacityFrom: .4, opacityTo: 0, stops: [0, 95] } },
        plotOptions: { bar: { columnWidth: '46%', borderRadius: 7, borderRadiusApplication: 'end' } },
        dataLabels: { enabled: false },
        grid: { borderColor: DARK() ? 'rgba(148,163,184,.14)' : 'rgba(14,165,233,.10)', strokeDashArray: 4, padding: { left: 6, right: 12, top: -8 } },
        xaxis: { categories: rows.map(r => r.label), axisBorder: { show: false }, axisTicks: { show: false }, tooltip: { enabled: false },
          labels: { style: { colors: 'var(--text-secondary)', fontSize: '11.5px', fontWeight: 700 }, rotate: 0, hideOverlappingLabels: true } },
        yaxis: { min: 0, forceNiceScale: true, labels: { style: { colors: 'var(--text-secondary)', fontSize: '11.5px', fontWeight: 700 }, formatter: v => fmt(v) } },
        markers: bar ? { size: 0 } : { size: 5, strokeWidth: 3, strokeColors: DARK() ? '#14162e' : '#fff', colors: [colors[0]], hover: { size: 7 } },
        tooltip: { custom: ({ dataPointIndex }) => tip(rows[dataPointIndex].label, fmt(vals[dataPointIndex]), name) }
      });
    },
    // collection-rate ring + paid / pending / overdue legend
    ring(key, sel, rateText, rateLabel, pay) {
      const el = document.querySelector(sel); if (!el) return;
      const pct = Math.max(0, Math.min(100, parseFloat(rateText) || 0));
      el.innerHTML = '<div class="kx-ring-wrap"><div class="kx-ring"></div><ul class="kx-leg">' +
        [['Paid', pay.paid, '#10b981'], ['Pending', pay.pending, '#f59e0b'], ['Overdue', pay.overdue, '#f43f5e']]
          .map(([l, v, c]) => '<li><span><i style="background:' + c + '"></i>' + l + '</span><b>' + $m(+v || 0) + '</b></li>').join('') + '</ul></div>';
      mount(key, el.querySelector('.kx-ring'), {
        chart: { ...dbase, type: 'radialBar', height: 270, background: 'transparent' },
        series: [pct], labels: [rateLabel || 'collected'],
        colors: ['#0ea5e9'],
        fill: { type: 'gradient', gradient: { shade: 'light', type: 'horizontal', gradientToColors: ['#0ea5e9'], stops: [0, 100] } },
        stroke: { lineCap: 'round' },
        plotOptions: { radialBar: { startAngle: -135, endAngle: 135, hollow: { size: '66%' },
          track: { background: DARK() ? 'rgba(148,163,184,.14)' : 'rgba(14,165,233,.10)', strokeWidth: '100%' },
          dataLabels: { name: { offsetY: 26, fontSize: '13px', fontWeight: 700, color: 'var(--text-secondary)' },
            value: { offsetY: -12, fontSize: '36px', fontWeight: 800, color: 'var(--text-primary)', formatter: () => rateText } } } }
      });
    },
    // donut + legend with share and amount
    donut(key, sel, labels, vals, colors, totalLabel) {
      const el = document.querySelector(sel); if (!el) return;
      const v = vals.map(x => Math.max(0, +x || 0)), sum = v.reduce((a, b) => a + b, 0);
      el.innerHTML = '<div class="kx-donut-wrap"><div class="kx-donut"></div><ul class="kx-dleg">' + labels.map((l, i) =>
        '<li><i style="background:' + colors[i % colors.length] + '"></i><span>' + esc(l) + '</span><em>' + (sum ? Math.round(100 * v[i] / sum) : 0) + '%</em><small>' + $m(v[i]) + '</small></li>').join('') + '</ul></div>';
      mount(key, el.querySelector('.kx-donut'), {
        chart: { ...dbase, type: 'donut', height: 230, background: 'transparent' },
        series: sum ? v : [1], labels: sum ? labels : ['No billing'], colors: sum ? colors : ['rgba(148,163,184,.3)'],
        stroke: { width: 3, colors: [DARK() ? '#14162e' : '#fff'] }, dataLabels: { enabled: false }, legend: { show: false },
        plotOptions: { pie: { donut: { size: '72%', labels: { show: true,
          name: { fontSize: '12.5px', fontWeight: 700, color: 'var(--text-secondary)', offsetY: 18 },
          value: { fontSize: '26px', fontWeight: 800, color: 'var(--text-primary)', offsetY: -14, formatter: x => $m(+x) },
          total: { show: true, label: totalLabel, fontSize: '12.5px', fontWeight: 700, color: 'var(--text-secondary)', formatter: () => $m(sum) } } } } },
        tooltip: { enabled: !!sum, custom: ({ seriesIndex }) => tip(labels[seriesIndex], $m(v[seriesIndex]), totalLabel) }
      });
    },
    // KPI cards: sparkline + trend chip for Students / Collected, progress bars for Outstanding / Attendance
    kpis(d) {
      const card = t => document.querySelector('#sdKpis .sd-kpi-' + t);
      const foot = (c, html) => { if (!c) return; c.querySelector('.kx-foot')?.remove(); c.insertAdjacentHTML('beforeend', '<div class="kx-foot">' + html + '</div>'); };
      const spark = (key, c, vals, color) => {
        if (!c) return; c.querySelector('.kx-spark')?.remove();
        const box = document.createElement('div'); box.className = 'kx-spark'; box.setAttribute('aria-hidden', 'true'); c.appendChild(box);
        mount(key, box, { chart: { fontFamily: dbase.fontFamily, type: 'area', height: 26, width: '100%', sparkline: { enabled: true }, animations: { enabled: false } },
          series: [{ data: vals.length ? vals : [0, 0] }], colors: [color], stroke: { curve: 'smooth', width: 2.4 },
          fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: 0 } }, tooltip: { enabled: false } });
      };
      const rev = (d.revTrend || []).map(r => +r.total || 0), enr = (d.enrollTrend || []).map(r => +r.value || 0);
      const rl = (d.revTrend || []), el = (d.enrollTrend || []);
      // Collected — this month vs last month (collected payments, same source as the Revenue chart)
      const cC = card('green');
      spark('kSparkRev', cC, rev, '#10b981');
      foot(cC, chipHtml(rev[rev.length - 1] || 0, rev.length > 1 ? rev[rev.length - 2] : null, $m) +
        '<span class="kx-muted">' + (rl.length > 1 ? 'vs ' + esc(rl[rl.length - 2].label) : 'this month') + '</span>');
      // Students — new enrollments this month (enrollment trend)
      const cS = card('purple');
      spark('kSparkEnr', cS, enr, '#ffffff');
      foot(cS, '<span class="kx-chip flat"><i class="ri-user-add-line"></i>' + (enr[enr.length - 1] || 0) + '</span><span class="kx-muted">new' +
        (el.length ? ' ' + esc(el[el.length - 1].label) : '') + '</span>');
      // Outstanding — share of everything billed that is still unpaid (pending + overdue)
      const cO = card('red'), p = d.pay || {}, billed = (+p.paid || 0) + (+p.pending || 0) + (+p.overdue || 0);
      const op = billed ? Math.round(100 * ((+p.pending || 0) + (+p.overdue || 0)) / billed) : 0;
      foot(cO, '<span class="kx-bar"><i style="width:' + Math.max(op, 2) + '%;background:linear-gradient(90deg,#fb7185,#e11d48)"></i></span><span class="kx-muted">' + op + '% of billed</span>');
      // Attendance — sessions marked (the KPI value itself)
      const cA = card('teal');
      if (cA) {
        const av = cA.querySelector('.sd-kpi-val');   // V5.9.633 — data-v = real value while the number counts up
        const ap = Math.max(0, Math.min(100, parseFloat(av ? (av.dataset.v || av.textContent) : '') || 0));
        foot(cA, '<span class="kx-bar"><i style="width:' + Math.max(ap, 2) + '%;background:linear-gradient(90deg,#22d3ee,#0ea5e9)"></i></span><span class="kx-muted">' + Math.round(ap) + '% marked</span>');
      }
    }
  };

  function renderCharts(d) {
    if (!PHONE) {   // V5.9.500 desktop/tablet set
      DK.kpis(d);
      DK.trend('rev', '#revChart', d.revTrend, ['#0ea5e9', '#3db1ff'], $m, 'Collected', 'collected this month', 'area', 270);
      PH.ranked('top', '#classChart', d.topClasses);
      DK.donut('revType', '#revTypeChart', d.revType.map(r => r.label), d.revType.map(r => r.total), IX, 'total billed');
      const rv = document.querySelector('#sdRate .cc-rate-v'), rlb = document.querySelector('#sdRate .cc-rate-l');
      DK.ring('pay', '#payChart', rv ? rv.textContent.trim() : '0%', rlb ? rlb.textContent.trim() : 'collected', d.pay);
      DK.trend('enroll', '#enrollChart', d.enrollTrend || [], ['#0ea5e9', '#38bdf8'], v => Math.round(v).toLocaleString(), 'Enrollments', 'new enrollments this month', 'bar', 230);
      DK.trend('att', '#attChart', d.attTrend || [], ['#0ea5e9', '#22d3ee'], v => Math.round(v) + '%', 'Attendance', 'present rate this month', 'area', 230);
      return;
    }
    if (APP) PH.trend('rev', '#revChart', d.revTrend, '#2563eb', $m, 'Collected', 'collected, latest month');
    else mk('rev', '#revChart', {
      chart: { ...base, type: 'area', height: PHONE ? 190 : 300, background: 'transparent' },
      series: [{ name: 'Collected', data: d.revTrend.map(r => r.total) }],
      xaxis: { categories: d.revTrend.map(r => r.label), axisBorder: { show: false }, axisTicks: { show: false },
        labels: { style: { colors: ts, fontWeight: 700 } } },
      yaxis: { labels: { formatter: v => $m(v), style: { colors: ts, fontWeight: 700 } } },
      colors: [ac], stroke: { curve: 'smooth', width: 4 },
      fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: .45, opacityTo: .04, stops: [0, 100] } },
      dataLabels: { enabled: false }, grid: { borderColor: bc, strokeDashArray: 5, padding: { left: 10, right: 10 } },
      markers: { size: 4, hover: { size: 7 }, colors: ['var(--bg-card)'], strokeColors: ac, strokeWidth: 3 },
      tooltip: { y: { formatter: v => $m(v) } }
    });

    if (APP) PH.ranked('top', '#classChart', d.topClasses);
    else mk('top', '#classChart', {
      chart: { ...base, type: 'bar', height: PHONE ? Math.max(150, d.topClasses.length * 34 + 50) : 260, background: 'transparent' },
      series: [{ name: 'Students', data: d.topClasses.map(t => t.cnt) }],
      xaxis: { categories: d.topClasses.map(t => t.name), labels: { style: { colors: ts, fontWeight: 600 } } },
      plotOptions: { bar: { horizontal: true, distributed: true, borderRadius: 6, borderRadiusApplication: 'end', barHeight: '58%' } },
      colors: PALETTE,
      dataLabels: { enabled: true, textAnchor: 'start', offsetX: 8, style: { colors: [tc], fontWeight: 900, fontSize: '11px' } },
      legend: { show: false }, grid: { borderColor: bc, yaxis: { lines: { show: false } } },
      yaxis: { labels: { style: { colors: ts, fontSize: '10.5px', fontWeight: 700 }, maxWidth: PHONE ? 120 : 150 } },
      tooltip: { y: { formatter: v => v + ' students' } }
    });

    const MIX = ['#2563eb', '#38bdf8', '#22c55e', '#f59e0b', '#ef4444', '#64748b'];
    if (APP) {
      PH.tiles('revType', '#revTypeChart', d.revType.map(r => r.label), d.revType.map(r => r.total), MIX, 'total billed');
      const rv = document.querySelector('#sdRate .cc-rate-v'), rl = document.querySelector('#sdRate .cc-rate-l');
      PH.gauge('pay', '#payChart', ['Paid', 'Pending', 'Overdue'], [d.pay.paid, d.pay.pending, d.pay.overdue],
        ['#16a34a', '#f59e0b', '#ef4444'], rv ? rv.textContent.trim() : '', 'collected', true);
      if (rl) { const cap = document.querySelector('#payChart .mc-gauge-c span'); if (cap) cap.textContent = rl.textContent.trim(); }
    } else {
    donut('revType', '#revTypeChart', d.revType.map(r => r.label), d.revType.map(r => r.total),
      PALETTE, 'Total Billed', true);
    donut('pay', '#payChart', ['Paid', 'Pending', 'Overdue'], [d.pay.paid, d.pay.pending, d.pay.overdue],
      ['#22c55e', '#f59e0b', '#ef4444'], 'Billed', true);
    }

    if (APP) {
      PH.trend('enroll', '#enrollChart', d.enrollTrend || [], '#0ea5e9', v => Math.round(v).toLocaleString(), 'Enrollments', 'enrollments, latest month');
      PH.trend('att', '#attChart', d.attTrend || [], '#06b6d4', v => Math.round(v) + '%', 'Attendance', 'attendance, latest month');
    } else {
    spark('enroll', '#enrollChart', d.enrollTrend || [], '#0ea5e9', '');
    spark('att', '#attChart', d.attTrend || [], '#06b6d4', '%');
    }
  }

  renderCharts({
    revTrend:    <?= json_encode($revTrendRaw) ?>,
    revType:     <?= json_encode($revTypeRaw) ?>,
    topClasses:  <?= json_encode($topClassesRaw) ?>,
    pay:         <?= json_encode($payRaw) ?>,
    enrollTrend: <?= json_encode($enrollTrendRaw) ?>,
    attTrend:    <?= json_encode($attTrendRaw) ?>
  });

  const sel  = document.getElementById('sdSemesterSelect');
  const root = document.getElementById('sdRoot');
  if (!sel) return;

  const SKEL = '<div class="ui-skeleton ui-skeleton-line"></div>'.repeat(3);

  sel.addEventListener('change', function () {
    root.classList.add('is-loading');
    ['sdRecentPayments','sdPendingFees','sdSchedule','sdEnrollments','sdNeedsAttention']
      .forEach(id => { const el = document.getElementById(id); if (el) el.innerHTML = SKEL; });

    fetch('<?= base_url('admin/dashboard/data') ?>?semester_id=' + encodeURIComponent(sel.value),
          { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(r => r.json())
      .then(d => {
        if (!d.ok) return;
        const put = (id, html) => { const el = document.getElementById(id); if (el && html != null) el.innerHTML = html; };
        put('sdAttention',        d.html.attention);
        put('sdKpis',             d.html.kpis);
        put('sdSchedule',         d.html.schedule);
        put('sdRecentPayments',   d.html.recentPayments);
        put('sdPendingFees',      d.html.pendingFees);
        put('sdAttendanceSummary',d.html.attendanceSummary);
        put('sdNeedsAttention',   d.html.needsAttention);
        put('sdInsights',         d.html.insights);
        put('sdCalendar',         d.html.calendar);
        put('sdPeople',           d.html.people);
        put('sdEnrollments',      d.html.enrollments);
        put('sdRate',             d.html.rate);   // V5.9.000 — was never refreshed
        // V5.9.603 — semester name in the KPI heading + Enroll Student keeps the chosen semester
        const semName = document.getElementById('sdKpiSemName');
        if (semName) semName.textContent = sel.value === 'all' ? 'All Time (Total)' : sel.options[sel.selectedIndex].text;
        const enr = document.getElementById('sdEnrollLink');
        if (enr) { const u = new URL(enr.href); u.searchParams.set('semester_id', sel.value); enr.href = u.toString(); }
        renderCharts(d.charts);
        if (window.UI && typeof window.UI.toast === 'function') {
          const label = sel.options[sel.selectedIndex].text;
          window.UI.toast('Dashboard updated — ' + label, { type: 'info', duration: 2200 });
        }
      })
      .catch(() => { if (window.UI) window.UI.toast('Could not refresh the dashboard', { type: 'err' }); })
      .finally(() => root.classList.remove('is-loading'));
  });
})();
</script>
<script>
/* V5.9.633 — KPI count-up + pointer-following glass light.
   V5.9.634 — same for the Today's Attention cards; live dots pause when off screen.
   One rAF loop per section writes all numbers (no layout reads); the exact server
   text is put back at the end. Re-runs when a semester change replaces the cards. */
(function () {
  const RM = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const HOVER = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  const DUR = 1000, STEP = 55;
  const parse = t => {
    const m = /^([^\d]*)(\d[\d,]*(?:\.\d+)?)(.*)$/.exec(t);
    if (!m) return null;
    const num = parseFloat(m[2].replace(/,/g, ''));
    if (!isFinite(num) || num <= 0) return null;
    return { pre: m[1], num, dec: (m[2].split('.')[1] || '').length, grp: m[2].indexOf(',') > -1, suf: m[3] };
  };
  const fmt = (p, v) => p.pre + v.toLocaleString('en-US', { minimumFractionDigits: p.dec, maximumFractionDigits: p.dec, useGrouping: p.grp }) + p.suf;
  const ease = t => 1 - Math.pow(1 - t, 4);

  function setup(id, cardSel, valSel, lead) {
    const box = document.getElementById(id); if (!box) return;
    function countUp() {
      if (RM) return;
      const jobs = [];
      box.querySelectorAll(cardSel).forEach((c, n) => {
        const el = c.querySelector(valSel); if (!el) return;
        const txt = el.textContent.trim(), p = parse(txt); if (!p) return;
        const i = parseFloat(getComputedStyle(c).getPropertyValue('--i')) || n;   // read phase
        jobs.push({ el, txt, p, at: i * STEP + lead });
      });
      if (!jobs.length) return;
      jobs.forEach(j => { j.el.dataset.v = j.txt; j.el.textContent = fmt(j.p, 0); });   // write phase
      box.setAttribute('aria-busy', 'true');   // screen readers wait for the final numbers
      const t0 = performance.now();
      const tick = now => {
        let live = false;
        for (const j of jobs) {
          const t = Math.min(1, Math.max(0, (now - t0 - j.at) / DUR));
          if (t < 1) { live = true; j.el.textContent = fmt(j.p, j.p.num * ease(t)); }
          else if (!j.done) { j.done = true; j.el.textContent = j.txt; }
        }
        if (live) requestAnimationFrame(tick); else box.removeAttribute('aria-busy');
      };
      requestAnimationFrame(tick);
    }
    countUp();
    // semester switch swaps the whole section → animate the new numbers
    new MutationObserver(ms => { if (ms.some(m => m.addedNodes.length)) countUp(); }).observe(box, { childList: true });
    // continuous effects (live dots) only run while the section is on screen
    if ('IntersectionObserver' in window) new IntersectionObserver(es => es.forEach(e => box.classList.toggle('is-off', !e.isIntersecting))).observe(box);

    // glass light follows the pointer (mouse/trackpad only)
    if (RM || !HOVER) return;
    let card = null, rect = null, x = 0, y = 0, raf = 0;
    box.addEventListener('pointerover', e => { const c = e.target.closest(cardSel); if (c !== card) { card = c; rect = null; } });
    box.addEventListener('pointerleave', () => { card = null; });
    window.addEventListener('scroll', () => { rect = null; }, { passive: true });
    box.addEventListener('pointermove', e => {
      if (!card) return;
      if (!rect) rect = card.getBoundingClientRect();
      x = e.clientX - rect.left; y = e.clientY - rect.top;
      if (!raf) raf = requestAnimationFrame(() => {
        raf = 0; if (!card) return;
        card.style.setProperty('--gx', x.toFixed(0) + 'px'); card.style.setProperty('--gy', y.toFixed(0) + 'px');
      });
    }, { passive: true });
  }
  setup('sdAttention', '.sd-attn-card', '.sd-attn-n', 200);
  setup('sdKpis', '.sd-kpi-card', '.sd-kpi-val', 120);
})();
</script>
<?= $this->endSection() ?>
