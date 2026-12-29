<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<style>
.fee-wrap { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; padding: 16px 20px 40px; }
.fkpis { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:12px; }
@media(max-width:820px){ .fkpis { grid-template-columns:repeat(2,1fr); } }
.paybar-card { background:#fff; border:1px solid #e5e7eb; border-radius:14px; box-shadow:0 2px 12px rgba(17, 24, 39,.05); padding:13px 18px; margin-bottom:16px; }
.paybar { height:9px; border-radius:20px; background:#eef0f6; overflow:hidden; margin:8px 0 0; }
.paybar > span { display:block; height:100%; background:linear-gradient(90deg,#10b981,#34d399); }
.fkpi { background:#fff; border:1px solid #e5e7eb; border-radius:14px; box-shadow:0 2px 12px rgba(17, 24, 39,.05); padding:13px 16px; display:flex; align-items:center; gap:13px; }
.fkpi .ic { width:40px; height:40px; border-radius:11px; display:flex; align-items:center; justify-content:center; font-size:20px; flex:0 0 auto; }
.fkpi .v { font-size:23px; font-weight:900; line-height:1; }
.fkpi .l { font-size:12px; font-weight:700; color:#000; text-transform:uppercase; letter-spacing:.5px; margin-top:3px; }
.e-card { background:#fff; border-radius:15px; border:1px solid #e5e7eb; box-shadow:0 2px 12px rgba(17, 24, 39,.05); overflow:hidden; margin-bottom:14px; }
.e-card-hd { padding:12px 18px; border-bottom:1px solid #f1f2f4; display:flex; align-items:center; justify-content:space-between; }
.e-card-hd-title { font-size:15px; font-weight:800; color:#111111; margin:0; display:flex; align-items:center; gap:8px; }
.tbl-row { display:grid; align-items:center; padding:9px 18px; border-bottom:1px solid #f5f6f8; gap:10px; }
.tbl-row:last-child { border-bottom:none; }
.tbl-hd { font-size:12px; font-weight:800; color:#000; text-transform:uppercase; letter-spacing:.6px; padding:8px 18px; background:#f9fafb; }
.pay-btn { display:inline-flex; align-items:center; gap:5px; background:var(--accent-grad); color:#fff; text-decoration:none; border-radius:9px; padding:7px 14px; font-size:14px; font-weight:800; }
.hd-sum { font-size:13.5px; font-weight:700; color:#000; }
.hd-sum b { color:#059669; }
/* payment timeline — month-grouped card grid (fills width, no dead space) */
.tl { padding:14px 18px 16px; }
.tl-month { display:flex; align-items:center; gap:10px; font-size:12.5px; font-weight:800; color:#000; text-transform:uppercase; letter-spacing:.7px; margin:16px 0 10px; }
.tl-month:first-child { margin-top:0; }
.tl-month::after { content:''; flex:1; height:1px; background:#eef0f6; }
.tl-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:11px; }
.tl-card { display:flex; gap:11px; align-items:flex-start; background:#f9fafb; border:1px solid #f0f1f3; border-left:3px solid #ccc; border-radius:12px; padding:10px 13px; transition:box-shadow .15s,transform .15s; }
.tl-card:hover { box-shadow:0 4px 14px rgba(17,17,17,.08); transform:translateY(-1px); }
.tl-dot { width:36px; height:36px; border-radius:11px; display:flex; align-items:center; justify-content:center; font-size:18px; flex:0 0 auto; }
.tl-body { flex:1; min-width:0; }
.tl-top { display:flex; align-items:baseline; justify-content:space-between; gap:8px; }
.tl-amt { font-size:18px; font-weight:900; color:#059669; }
.tl-date { font-size:13px; color:#000; font-weight:600; white-space:nowrap; }
.tl-sub { display:flex; align-items:center; gap:7px; margin-top:3px; flex-wrap:wrap; }
.tl-type { font-size:14.5px; font-weight:700; color:#111111; text-transform:capitalize; }
.tl-chip { display:inline-flex; align-items:center; gap:4px; font-size:12.5px; font-weight:700; text-transform:capitalize; color:#6b7185; background:#fff; border:1px solid #e5e7eb; border-radius:7px; padding:2px 8px; }
.tl-ref { font-size:13px; color:#b6bccb; font-family:ui-monospace,monospace; margin-top:6px; }

/* ═══════════════════════════════════════════════════════════════════════════
   V3.8.000 — MOBILE RESPONSIVE PASS (Student Fees page only).
   Every rule is scoped under .fee-wrap, which wraps this page and is used in
   NO other view — important because .tbl-row / .e-card are shared with several
   admin screens. Nothing here applies above 640px, so the desktop table and
   layout are untouched. Presentation only: no data, totals or links change.
   ═══════════════════════════════════════════════════════════════════════════ */
@media (max-width: 640px) {
  .fee-wrap { padding: 12px 12px 40px; overflow-x: hidden; }
  .fee-wrap * { min-width: 0; }

  /* Heading */
  .fee-wrap > div:first-child { margin-bottom: 10px !important; }
  .fee-wrap h2 { font-size: 20px; }

  /* ── Summary KPIs: 2-up, equal height, amounts never wrap ── */
  .fee-wrap .fkpis { grid-template-columns: repeat(2, 1fr); gap: 10px; }
  .fee-wrap .fkpi  { padding: 12px 12px; gap: 10px; min-height: 68px; }
  .fee-wrap .fkpi .ic { width: 34px; height: 34px; border-radius: 10px; font-size: 18px; }
  .fee-wrap .fkpi .v  { font-size: 19px; white-space: nowrap; }
  .fee-wrap .fkpi .l  { font-size: 11px; letter-spacing: .3px; }

  /* ── Payment progress ── */
  .fee-wrap .paybar-card { padding: 12px 14px; margin-bottom: 12px; }
  .fee-wrap .paybar-card > div:first-child { flex-wrap: wrap; gap: 4px; }

  /* ── Cards / sections ── */
  .fee-wrap .e-card { margin-bottom: 12px; }
  .fee-wrap .e-card-hd { padding: 11px 14px; flex-wrap: wrap; gap: 6px; }
  .fee-wrap .e-card-hd-title { font-size: 14.5px; }
  .fee-wrap .hd-sum { font-size: 13px; }

  /* ══ TABLE → CARD LIST ══
     The desktop grid columns are set inline, so they need !important to be
     unset here. Each row becomes a stacked card and every cell becomes a
     label/value line; the labels are supplied by CSS ::before so no data or
     markup is duplicated. */
  /* Higher specificity than `.fee-wrap .tbl-row` below — the header row also
     carries .tbl-row, and with equal specificity the later block would win and
     render the headings as a bogus "TYPE TYPE" card. */
  .fee-wrap .tbl-row.tbl-hd { display: none !important; }
  .fee-wrap .tbl-row {
    display: block !important; grid-template-columns: none !important;
    padding: 0; margin: 10px 12px; border: 1px solid #e5e7eb; border-radius: 12px;
    background: #fff; overflow: hidden;
  }
  .fee-wrap .tbl-row > div {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
    padding: 8px 12px; border-bottom: 1px solid #f5f6f8; text-align: left !important;
    font-size: 14.5px; min-height: 0;
  }
  .fee-wrap .tbl-row > div:last-child { border-bottom: none; }
  .fee-wrap .tbl-row > div::before {
    content: attr(data-l); flex: 0 0 84px; color: #000; font-size: 13px;
    font-weight: 800; text-transform: uppercase; letter-spacing: .4px; padding-top: 1px;
  }
  /* Long class names wrap normally instead of one word per line (req. 7). */
  .fee-wrap .tbl-row > div { overflow-wrap: anywhere; word-break: normal; }

  /* ══ PENDING FEES → SUMMARY CARD WITH MONEY BREAKDOWN ══
     v2: the first pass led with an unlabelled amount and spread "PAYABLE …
     PAID" across the card, so three money figures sat there with no stated
     relationship. Now the fee identifies itself first (type + class + due
     date), and the money is one aligned three-column strip — Payable, Paid,
     Due — each with its label directly above its value, Due emphasised as the
     amount actually owed.

     DOM order is untouched (Type, Class, Payable, Paid, Due, Status, Action);
     Payable/Paid/Due are already consecutive, so only Status and Action are
     re-ordered. Pure grid placement — no data moves, desktop unaffected. */
  .fee-wrap .tbl-row.fee-row {
    display: grid !important;
    grid-template-columns: 1fr 1fr 1fr !important;   /* beats the inline 7-col style */
    align-items: start;
    gap: 0 8px;
    padding: 13px 14px 14px;
  }
  .fee-wrap .fee-row > div { border-bottom: none; padding: 0; display: block; }
  .fee-wrap .fee-row > div::before { content: none; }

  /* 1 · identity: type (+ its due-date line) and status */
  .fee-wrap .fee-row > div:nth-child(1) {           /* Type */
    order: 1; grid-column: 1 / 3; align-self: center;
  }
  .fee-wrap .fee-row > div:nth-child(1) > div:first-child { font-size: 16.5px !important; }
  .fee-wrap .fee-row > div:nth-child(6) {           /* Status */
    order: 2; grid-column: 3; justify-self: end; align-self: center;
  }
  .fee-wrap .fee-row > div:nth-child(2) {           /* Class */
    order: 3; grid-column: 1 / -1; margin-top: 3px; line-height: 1.35;
    overflow-wrap: anywhere;
  }
  .fee-wrap .fee-row > div:nth-child(2):has(.cls-none) { display: none; }

  /* 2 · money strip: three aligned columns, label above value */
  .fee-wrap .fee-row > div:nth-child(3),
  .fee-wrap .fee-row > div:nth-child(4),
  .fee-wrap .fee-row > div:nth-child(5) {
    display: flex; flex-direction: column; gap: 2px;
    margin-top: 11px; padding: 8px 6px;
    background: #f9fafb; border-top: 1px solid #f0f1f3; border-bottom: 1px solid #f0f1f3;
    text-align: center; align-items: center;
    font-size: 16px !important; font-weight: 800 !important;
    /* Reset two inherited rules from the generic label/value row above: in a
       COLUMN flex, `space-between` pushes the value to the bottom of the cell
       and `flex:0 0 84px` on ::before becomes an 84px-TALL label. */
    justify-content: flex-start;
  }
  .fee-wrap .fee-row > div:nth-child(3)::before,
  .fee-wrap .fee-row > div:nth-child(4)::before,
  .fee-wrap .fee-row > div:nth-child(5)::before { flex: 0 0 auto; padding-top: 0; }
  .fee-wrap .fee-row > div:nth-child(3) { order: 4; grid-column: 1; border-left: 1px solid #f0f1f3; border-radius: 10px 0 0 10px; }
  .fee-wrap .fee-row > div:nth-child(4) { order: 5; grid-column: 2; }
  .fee-wrap .fee-row > div:nth-child(5) { order: 6; grid-column: 3; border-right: 1px solid #f0f1f3; border-radius: 0 10px 10px 0; }
  /* vertical rules between the three figures */
  .fee-wrap .fee-row > div:nth-child(4) { box-shadow: -1px 0 0 #f0f1f3, 1px 0 0 #f0f1f3; }
  .fee-wrap .fee-row > div:nth-child(3)::before,
  .fee-wrap .fee-row > div:nth-child(4)::before,
  .fee-wrap .fee-row > div:nth-child(5)::before {
    font-size: 11.5px; font-weight: 800; letter-spacing: .5px;
    text-transform: uppercase; color: #a2a8b8; line-height: 1;
  }
  .fee-wrap .fee-row > div:nth-child(3)::before { content: 'Payable'; }
  .fee-wrap .fee-row > div:nth-child(4)::before { content: 'Paid'; }
  .fee-wrap .fee-row > div:nth-child(5)::before { content: 'Due'; color: #ef4444; }
  /* Due is what the student actually owes — carry the emphasis. */
  .fee-wrap .fee-row > div:nth-child(5) { font-size: 19px !important; font-weight: 900 !important; background: #fff5f5; }

  /* 3 · action spans the card */
  .fee-wrap .fee-row > div:nth-child(7) {
    order: 7; grid-column: 1 / -1; margin-top: 12px; background: none; padding: 0;
  }
  .fee-wrap .fee-row .pay-btn { display: flex; justify-content: center; width: 100%; padding: 11px 14px; font-size: 15px; }
  .fee-wrap .fee-row .ds-badge-review { display: inline-flex; justify-content: center; width: 100%; padding: 9px 12px; }

  /* Re-assert the header hide LAST and at higher specificity — the header row
     also carries .tbl-row.fee-row, so the card rules above win on source order
     and would render a bogus "TYPE / STATUS / PAYABLE" card. */
  .fee-wrap .tbl-row.tbl-hd.fee-row,
  .fee-wrap .tbl-row.tbl-hd.ver-row,
  .fee-wrap .tbl-row.tbl-hd { display: none !important; }

  /* Pending Verification — 5 cells */
  .fee-wrap .ver-row > div:nth-child(1)::before { content: 'Invoice'; }
  .fee-wrap .ver-row > div:nth-child(2)::before { content: 'Method'; }
  .fee-wrap .ver-row > div:nth-child(3)::before { content: 'Amount'; }
  .fee-wrap .ver-row > div:nth-child(4)::before { content: 'Submitted'; }
  .fee-wrap .ver-row > div:nth-child(5)::before { content: 'Status'; }

  /* ── Total Due strip ── */
  .fee-wrap .fee-total { padding: 12px 14px !important; justify-content: space-between !important; }
  .fee-wrap .fee-total span:last-child { font-size: 20px; white-space: nowrap; }

  /* ── Payment history: minmax(300px) forced the grid wider than a 320px
        phone, which was the horizontal-scroll source. One column on mobile. ── */
  .fee-wrap .tl { padding: 12px 12px 14px; }
  .fee-wrap .tl-grid { grid-template-columns: 1fr; gap: 9px; }
  .fee-wrap .tl-card { padding: 10px 11px; gap: 9px; }
  .fee-wrap .tl-dot { width: 32px; height: 32px; font-size: 17px; border-radius: 10px; }
  .fee-wrap .tl-top { flex-wrap: wrap; gap: 2px 8px; }
  .fee-wrap .tl-amt { font-size: 17px; }
  .fee-wrap .tl-date { font-size: 12.5px; white-space: normal; }
  .fee-wrap .tl-month { margin: 12px 0 8px; }
}

@media (max-width: 360px) {
  .fee-wrap .fkpi .v { font-size: 17.5px; }
  .fee-wrap .fkpi .ic { width: 30px; height: 30px; font-size: 16px; }
  .fee-wrap .fkpi .l { font-size: 10.5px; }
  .fee-wrap .tbl-row > div::before { flex-basis: 72px; font-size: 12.5px; }
}
</style>

<div class="fee-wrap">

  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
    <div>
      <h2 style="font-size:22px;font-weight:900;color:#111111;margin:0 0 2px;">My Fees</h2>
      <div style="font-size:14px;color:#000;"><a href="<?= base_url('student/dashboard') ?>" style="color:#0369a1;font-weight:600;text-decoration:none;">Dashboard</a> / Fees</div>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div style="background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#065f46;"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:15px;color:#b91c1c;"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- Summary strip -->
  <div class="fkpis">
    <div class="fkpi"><div class="ic" style="background:#fee2e2;color:#ef4444;"><i class="ri-money-dollar-circle-line"></i></div><div><div class="v" style="color:#ef4444;">$<?= number_format($totalDue, 0) ?></div><div class="l">Total Outstanding</div></div></div>
    <div class="fkpi"><div class="ic" style="background:#d1fae5;color:#059669;"><i class="ri-checkbox-circle-line"></i></div><div><div class="v" style="color:#059669;">$<?= number_format($totalPaid, 0) ?></div><div class="l">Total Paid</div></div></div>
    <div class="fkpi"><div class="ic" style="background:#fef3c7;color:#d97706;"><i class="ri-file-list-3-line"></i></div><div><div class="v" style="color:#d97706;"><?= count($pending) ?></div><div class="l">Pending Invoices</div></div></div>
    <div class="fkpi"><div class="ic" style="background:#e0f2fe;color:#0284c7;"><i class="ri-calendar-event-line"></i></div><div><div class="v" style="font-size:18px;color:#0284c7;"><?= $nextDue ? date('d M', strtotime($nextDue)) : '—' ?></div><div class="l">Next Due</div></div></div>
  </div>

  <?php if ($totalBilled > 0): $pct = (int) round($totalPaid / $totalBilled * 100); ?>
  <div class="paybar-card">
    <div style="display:flex;justify-content:space-between;font-size:14.5px;font-weight:700;color:#6b7185;">
      <span><?= $pct ?>% paid this account</span>
      <span><span style="color:#059669;">$<?= number_format($totalPaid, 0) ?></span> of $<?= number_format($totalBilled, 0) ?> billed</span>
    </div>
    <div class="paybar"><span style="width:<?= $pct ?>%;"></span></div>
  </div>
  <?php endif; ?>

  <!-- Pending fees -->
  <?php if (!empty($pending)): ?>
  <div class="e-card">
    <div class="e-card-hd">
      <h6 class="e-card-hd-title"><i class="ri-alert-line" style="color:#ef4444;"></i> Due</h6>
    </div>
    <div class="tbl-row tbl-hd fee-row" style="grid-template-columns:1.2fr 1fr 80px 80px 80px 80px 140px;">
      <div>Type</div><div>Class</div><div>Payable</div><div>Paid</div><div>Due</div><div>Status</div><div></div>
    </div>
    <?php foreach ($pending as $f): ?>
    <div class="tbl-row fee-row" style="grid-template-columns:1.2fr 1fr 80px 80px 80px 80px 140px;">
      <?php
        // V2.7.001 — an event expense names its expense and event, and shows cents
        // (shares are rarely whole dollars). Every other invoice type is unchanged.
        $isEvx = ($f['invoice_type'] ?? '') === 'event_expense';
        $amt   = static fn ($n) => number_format((float) $n, $isEvx ? 2 : 0);
      ?>
      <div>
        <?php if ($isEvx): ?>
        <?php /* Expense name first: the phone layout enlarges this cell's first line. */ ?>
        <div style="font-size:15px;font-weight:700;color:#111111;"><?= esc($f['expense_item'] ?? 'Event expense') ?></div>
        <div style="font-size:12px;font-weight:800;letter-spacing:.6px;text-transform:uppercase;color:#0369a1;">Event Expense</div>
        <div style="font-size:13px;color:#374151;"><?= esc($f['event_name'] ?? ($f['notes'] ?? '')) ?></div>
        <?php else: ?>
        <div style="font-size:15px;font-weight:700;color:#111111;text-transform:capitalize;"><?= str_replace('_',' ', esc($f['invoice_type'])) ?></div>
        <?php endif; ?>
        <?php if (!empty($f['due_date'])): ?>
        <div style="font-size:13px;color:#000;">Due: <?= date('d M Y', strtotime($f['due_date'])) ?></div>
        <?php endif; ?>
      </div>
      <div style="font-size:14px;color:#000;"><?php $cn = trim((string) ($f['class_name'] ?? '')); ?><?php if ($cn !== ''): ?><?= esc($cn) ?><?php else: ?><span class="cls-none">—</span><?php endif; ?></div>
      <div style="font-size:15px;font-weight:700;color:#374151;">$<?= $amt($f['payable_amount']) ?></div>
      <div style="font-size:15px;color:#059669;font-weight:600;">$<?= $amt($f['paid_amount']) ?></div>
      <div style="font-size:15px;font-weight:800;color:#ef4444;">$<?= $amt($f['due_amount']) ?></div>
      <div><span class="ds-badge-<?= $f['status'] ?>"><?= ucfirst($f['status']) ?></span></div>
      <div style="text-align:right;">
        <?php if (in_array((int) $f['id'], $awaitingOrderIds, true)): ?>
          <span class="ds-badge-review" title="A payment is awaiting school verification"><i class="ri-time-line"></i> In review</span>
        <?php else: ?>
          <a href="<?= base_url('student/pay/' . $f['id']) ?>" class="pay-btn" style="white-space:nowrap;"><i class="ri-bank-card-line"></i> Pay<?= $isEvx ? ' $' . number_format((float) $f['due_amount'], 2) : '' ?></a>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
    <div class="fee-total" style="padding:12px 18px;background:#f6f9fc;border-top:1px solid #e5e7eb;display:flex;justify-content:flex-end;gap:8px;align-items:center;">
      <span style="font-size:14px;color:#000;font-weight:600;">Total Due:</span>
      <span style="font-size:18px;font-weight:900;color:#ef4444;">$<?= number_format($totalDue, abs($totalDue - round($totalDue)) < 0.005 ? 0 : 2) ?></span>
    </div>
  </div>
  <?php endif; ?>

  <!-- Awaiting verification -->
  <?php if (!empty($awaiting)): ?>
  <div class="e-card">
    <div class="e-card-hd">
      <h6 class="e-card-hd-title"><i class="ri-time-line" style="color:#d97706;"></i> Pending Verification</h6>
    </div>
    <div class="tbl-row tbl-hd ver-row" style="grid-template-columns:1fr 110px 90px 130px 120px;">
      <div>Invoice</div><div>Method</div><div>Amount</div><div>Submitted</div><div>Status</div>
    </div>
    <?php foreach ($awaiting as $p): ?>
    <div class="tbl-row ver-row" style="grid-template-columns:1fr 110px 90px 130px 120px;">
      <div style="font-size:15px;font-weight:700;color:#111111;text-transform:capitalize;"><?= str_replace('_',' ', esc($p['invoice_type'] ?? 'Payment')) ?><?php if (!empty($p['bill_id'])): ?> <span style="color:#000;font-weight:600;font-size:13px;">(<?= esc($p['bill_id']) ?>)</span><?php endif; ?></div>
      <div style="font-size:14px;text-transform:capitalize;color:#374151;"><?= str_replace('_',' ', esc($p['method'])) ?></div>
      <div style="font-size:15px;font-weight:800;color:#d97706;">$<?= number_format($p['amount'], 0) ?></div>
      <div style="font-size:14px;color:#000;"><?= date('d M Y', strtotime($p['paid_at'])) ?></div>
      <div><span class="ds-badge-pending_verification">Awaiting review</span></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Rejected (action needed) -->
  <?php if (!empty($rejected)): ?>
  <div class="e-card" style="border-color:#fca5a5;">
    <div class="e-card-hd">
      <h6 class="e-card-hd-title"><i class="ri-close-circle-line" style="color:#b91c1c;"></i> Rejected — Action Needed</h6>
    </div>
    <?php foreach ($rejected as $p): ?>
    <div style="padding:13px 18px;border-bottom:1px solid #f5f6f8;">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
        <div style="font-size:15px;font-weight:700;color:#111111;text-transform:capitalize;">
          $<?= number_format($p['amount'], 0) ?> · <?= str_replace('_',' ', esc($p['method'])) ?>
          <?php if (!empty($p['bill_id'])): ?><span style="color:#000;font-weight:600;font-size:13px;">(<?= esc($p['bill_id']) ?>)</span><?php endif; ?>
        </div>
        <span class="ds-badge-rejected">Rejected</span>
      </div>
      <?php if (!empty($p['review_note'])): ?>
        <div style="font-size:14px;color:#b91c1c;margin-top:5px;"><i class="ri-information-line"></i> <?= esc($p['review_note']) ?></div>
      <?php endif; ?>
      <div style="font-size:13px;color:#000;margin-top:4px;">You can re-submit a new payment from the Due section above.</div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Payment history (timeline) -->
  <?php
    // method → [icon, color, soft-bg] for the timeline node
    $payMeta = function (string $m): array {
        $m = strtolower($m);
        if (str_contains($m, 'cash'))                                              return ['ri-money-dollar-circle-line', '#059669', '#d1fae5'];
        if (in_array($m, ['card', 'stripe', 'razorpay', 'payu', 'telr'], true))    return ['ri-bank-card-line', '#0ea5e9', '#e0f2fe'];
        if (in_array($m, ['bank_transfer', 'cheque'], true))                       return ['ri-bank-line', '#0284c7', '#e0f2fe'];
        if (in_array($m, ['zelle', 'venmo', 'paypal'], true))                      return ['ri-secure-payment-line', '#d97706', '#fef3c7'];
        if (str_contains($m, 'upi'))                                               return ['ri-smartphone-line', '#475569', '#f1f5f9'];
        return ['ri-checkbox-circle-line', '#059669', '#d1fae5'];
    };
  ?>
  <div class="e-card">
    <div class="e-card-hd">
      <h6 class="e-card-hd-title"><i class="ri-history-line" style="color:#059669;"></i> Payment History</h6>
      <?php if (!empty($history)): ?>
        <span class="hd-sum"><?= count($history) ?> payment<?= count($history) === 1 ? '' : 's' ?> · <b>$<?= number_format($totalPaid, 0) ?></b> total</span>
      <?php endif; ?>
    </div>
    <?php if (empty($history)): ?>
      <p style="padding:30px;text-align:center;color:#b6bccb;font-size:15px;"><i class="ri-inbox-line" style="font-size:28px;display:block;margin-bottom:8px;opacity:.5;"></i>No payments recorded yet.</p>
    <?php else: ?>
      <div class="tl">
        <?php $curMonth = null; $open = false; foreach ($history as $p):
          $mon = date('F Y', strtotime($p['paid_at']));
          [$ic, $c, $bg] = $payMeta((string) $p['method']);
          $ref = $p['transaction_ref'] ?? ($p['bill_id'] ?? null);
          if ($mon !== $curMonth):
            if ($open) { echo '</div>'; }
            $curMonth = $mon; ?>
            <div class="tl-month"><?= esc($mon) ?></div>
            <div class="tl-grid">
            <?php $open = true;
          endif; ?>
          <div class="tl-card" style="border-left-color:<?= $c ?>;">
            <span class="tl-dot" style="background:<?= $bg ?>;color:<?= $c ?>;"><i class="<?= $ic ?>"></i></span>
            <div class="tl-body">
              <div class="tl-top">
                <span class="tl-amt">$<?= number_format($p['amount'], 0) ?></span>
                <span class="tl-date"><?= date('d M Y · g:i A', strtotime($p['paid_at'])) ?></span>
              </div>
              <div class="tl-sub">
                <span class="tl-type"><?= str_replace('_', ' ', esc($p['invoice_type'] ?? 'Payment')) ?></span>
                <span class="tl-chip"><i class="<?= $ic ?>"></i> <?= str_replace('_', ' ', esc($p['method'])) ?></span>
              </div>
              <?php if (!empty($ref)): ?>
                <div class="tl-ref"><i class="ri-hashtag"></i><?= esc($ref) ?></div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; if ($open) { echo '</div>'; } ?>
      </div>
    <?php endif; ?>
  </div>

</div>

<?= $this->endSection() ?>
